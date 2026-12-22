<?php

/**
 * FILE: OrderModel.php
 *
 * PURPOSE:
 * Manages shopping carts, server-side pricing calculations, transactional
 * customer order placement, atomic stock deduction, and order tracking.
 *
 * RESPONSIBILITIES:
 * 1. Manage per-customer persistent shopping carts (`carts`, `cart_items`).
 * 2. Price optical lens add-ons and member/loyalty discounts strictly on server.
 * 3. Place orders inside InnoDB transactions with atomic stock guards (`quantity >= qty`),
 *    generating `orders`, `order_items`, `invoices`, `payments`, `stock_movements`,
 *    `warranty_records`, `lens_care_reminders`, and loyalty rewards.
 * 4. Retrieve order history and single order details with ownership verification.
 *
 * CONNECTED MODEL:
 * MembershipModel.php, LoyaltyModel.php, InvoiceModel.php
 *
 * LOCATION:
 * app/Models/
 */

namespace App\Models;

use CodeIgniter\Model;

/**
 * Customer cart and transactional order processing model.
 */
class OrderModel extends Model
{
    protected $table            = 'orders';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = true;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'order_number',
        'customer_id',
        'staff_user_id',
        'order_channel',
        'order_status',
        'payment_status',
        'payment_method',
        'fulfillment_type',
        'shipping_address_text',
        'prescription_id',
        'subtotal',
        'member_discount',
        'points_redeemed',
        'points_discount',
        'tax_amount',
        'grand_total',
        'points_earned',
        'notes',
    ];

    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
    protected $deletedField  = 'deleted_at';

    public const TAX_RATE_PERCENT      = 12.0;
    public const WHATSAPP_ORDER_NUMBER = '919808393393';

    /**
     * Ordered delivery progress stages for customer & admin tracking.
     *
     * @var list<array{key: string, label: string, sub: string}>
     */
    public const DELIVERY_STAGES = [
        ['key' => 'pending_approval', 'label' => 'WhatsApp Order Sent', 'sub' => 'Awaiting payment on +91 9808393393'],
        ['key' => 'confirmed', 'label' => 'Admin Approved', 'sub' => 'Payment verified & Tax Invoice unlocked'],
        ['key' => 'processing', 'label' => 'Lens Crafting & QC', 'sub' => 'Precision fitting & inspection'],
        ['key' => 'shipped', 'label' => 'Out for Delivery', 'sub' => 'Dispatched with courier / studio pickup ready'],
        ['key' => 'completed', 'label' => 'Delivered', 'sub' => 'Frame Passport & warranty active'],
    ];

    /**
     * Authoritative server-side lens package catalog.
     *
     * @var array<string, array{label: string, price: float}>
     */
    public const LENS_OPTIONS = [
        'frame_only'       => ['label' => 'Frame / Pack Only', 'price' => 0.00],
        'single_vision_ag' => ['label' => 'Single Vision Anti-Glare (+₹600)', 'price' => 600.00],
        'blue_light_block' => ['label' => 'Blue-Light Digital Block (+₹1,000)', 'price' => 1000.00],
    ];

    /**
     * FUNCTION: getOrCreateCartId()
     *
     * PURPOSE:
     * Retrieves or creates the persistent cart row for `$customerId`.
     *
     * WHY IT IS REQUIRED:
     * Keeps each customer's cart items isolated and persisted across sessions.
     */
    public function getOrCreateCartId(int $customerId): int
    {
        $cart = $this->db->table('carts')->where('customer_id', $customerId)->get()->getRowArray();
        if ($cart) {
            return (int) $cart['id'];
        }

        $now = date('Y-m-d H:i:s');
        $this->db->table('carts')->insert([
            'customer_id' => $customerId,
            'created_at'  => $now,
            'updated_at'  => $now,
        ]);

        return (int) $this->db->insertID();
    }

    /**
     * FUNCTION: getCartItems()
     *
     * PURPOSE:
     * Fetches cart items joined with live product pricing, stock, and primary images.
     *
     * WHY IT IS REQUIRED:
     * Displays current availability and authoritative prices in Cart and Checkout.
     *
     * @return list<array<string, mixed>>
     */
    public function getCartItems(int $customerId): array
    {
        $cart = $this->db->table('carts')->where('customer_id', $customerId)->get()->getRowArray();
        if (! $cart) {
            return [];
        }

        $rows = $this->db->table('cart_items ci')
            ->select(
                'ci.*, p.name, p.slug, p.sku, p.selling_price, p.warranty_months, '
                . 'b.name AS brand_name, c.slug AS category_slug, '
                . 'COALESCE(ps.quantity_on_hand, 0) AS stock_qty, '
                . 'pi.image_path AS primary_image'
            )
            ->join('products p', 'p.id = ci.product_id')
            ->join('brands b', 'b.id = p.brand_id')
            ->join('categories c', 'c.id = p.category_id')
            ->join('product_stock ps', 'ps.product_id = p.id', 'left')
            ->join('product_images pi', 'pi.product_id = p.id AND pi.is_primary = 1', 'left')
            ->where('ci.cart_id', (int) $cart['id'])
            ->where('p.is_active', 1)
            ->where('p.deleted_at IS NULL', null, false)
            ->orderBy('ci.id', 'DESC')
            ->get()
            ->getResultArray();

        foreach ($rows as &$row) {
            $lensMeta               = self::LENS_OPTIONS[$row['lens_option']] ?? self::LENS_OPTIONS['frame_only'];
            $row['lens_label']      = $lensMeta['label'];
            $row['lens_addon']      = (float) $lensMeta['price'];
            $row['unit_total']      = (float) $row['selling_price'] + $row['lens_addon'];
            $row['line_total']      = $row['unit_total'] * (int) $row['quantity'];
        }

        return $rows;
    }

    /**
     * FUNCTION: addToCart()
     *
     * PURPOSE:
     * Adds or increments a product in the customer's cart while enforcing stock limits.
     *
     * WHY IT IS REQUIRED:
     * Prevents adding inactive, out-of-stock, or over-stock quantities.
     *
     * @return array{ok: bool, message: string}
     */
    public function addToCart(int $customerId, int $productId, int $quantity, string $lensOption = 'frame_only'): array
    {
        if (! array_key_exists($lensOption, self::LENS_OPTIONS)) {
            $lensOption = 'frame_only';
        }
        $quantity = max(1, min(10, $quantity));

        $product = $this->db->table('products p')
            ->select('p.id, p.name, c.slug AS category_slug, COALESCE(ps.quantity_on_hand, 0) AS stock_qty')
            ->join('categories c', 'c.id = p.category_id')
            ->join('product_stock ps', 'ps.product_id = p.id', 'left')
            ->where('p.id', $productId)
            ->where('p.is_active', 1)
            ->where('p.deleted_at IS NULL', null, false)
            ->get()
            ->getRowArray();

        if (! $product) {
            return ['ok' => false, 'message' => 'Product is no longer available.'];
        }

        if ($product['category_slug'] === 'contact-lenses') {
            $lensOption = 'frame_only';
        }

        $stockQty = (int) $product['stock_qty'];
        if ($stockQty <= 0) {
            return ['ok' => false, 'message' => $product['name'] . ' is currently out of stock.'];
        }

        $cartId   = $this->getOrCreateCartId($customerId);
        $existing = $this->db->table('cart_items')
            ->where(['cart_id' => $cartId, 'product_id' => $productId, 'lens_option' => $lensOption])
            ->get()
            ->getRowArray();

        $newQty = $existing ? ((int) $existing['quantity'] + $quantity) : $quantity;
        if ($newQty > $stockQty) {
            return ['ok' => false, 'message' => 'Only ' . $stockQty . ' unit(s) available in stock for ' . $product['name'] . '.'];
        }

        $now = date('Y-m-d H:i:s');
        if ($existing) {
            $this->db->table('cart_items')
                ->where('id', (int) $existing['id'])
                ->update(['quantity' => $newQty, 'updated_at' => $now]);
        } else {
            $this->db->table('cart_items')->insert([
                'cart_id'     => $cartId,
                'product_id'  => $productId,
                'quantity'    => $newQty,
                'lens_option' => $lensOption,
                'created_at'  => $now,
                'updated_at'  => $now,
            ]);
        }

        return ['ok' => true, 'message' => 'Added ' . $product['name'] . ' to your cart.'];
    }

    /**
     * FUNCTION: updateCartItemQty()
     *
     * PURPOSE:
     * Updates quantity of an owned cart item after verifying live stock.
     *
     * WHY IT IS REQUIRED:
     * Prevents IDOR cart tampering and keeps quantities within inventory bounds.
     *
     * @return array{ok: bool, message: string}
     */
    public function updateCartItemQty(int $customerId, int $itemId, int $quantity): array
    {
        $item = $this->db->table('cart_items ci')
            ->select('ci.id, ci.product_id, COALESCE(ps.quantity_on_hand, 0) AS stock_qty, p.name')
            ->join('carts ca', 'ca.id = ci.cart_id')
            ->join('products p', 'p.id = ci.product_id')
            ->join('product_stock ps', 'ps.product_id = p.id', 'left')
            ->where('ci.id', $itemId)
            ->where('ca.customer_id', $customerId)
            ->get()
            ->getRowArray();

        if (! $item) {
            return ['ok' => false, 'message' => 'Cart item not found.'];
        }

        if ($quantity <= 0) {
            $this->db->table('cart_items')->where('id', $itemId)->delete();

            return ['ok' => true, 'message' => 'Removed item from cart.'];
        }

        if ($quantity > (int) $item['stock_qty']) {
            return ['ok' => false, 'message' => 'Only ' . $item['stock_qty'] . ' unit(s) available for ' . $item['name'] . '.'];
        }

        $this->db->table('cart_items')
            ->where('id', $itemId)
            ->update(['quantity' => $quantity, 'updated_at' => date('Y-m-d H:i:s')]);

        return ['ok' => true, 'message' => 'Cart updated.'];
    }

    /**
     * FUNCTION: removeCartItem()
     *
     * PURPOSE:
     * Deletes a cart line item owned by `$customerId`.
     *
     * WHY IT IS REQUIRED:
     * Enforces ownership checks when removing cart items.
     */
    public function removeCartItem(int $customerId, int $itemId): bool
    {
        $owned = $this->db->table('cart_items ci')
            ->select('ci.id')
            ->join('carts ca', 'ca.id = ci.cart_id')
            ->where('ci.id', $itemId)
            ->where('ca.customer_id', $customerId)
            ->get()
            ->getRowArray();

        if (! $owned) {
            return false;
        }

        $this->db->table('cart_items')->where('id', $itemId)->delete();

        return true;
    }

    /**
     * FUNCTION: calculateOrderTotals()
     *
     * PURPOSE:
     * Computes authoritative subtotal, member discount, points discount, GST tax,
     * grand total, and expected loyalty points entirely on the server.
     *
     * WHY IT IS REQUIRED:
     * Ensures prices and discounts can never be forged by client requests.
     *
     * @param list<array<string, mixed>> $items
     * @param array<string, mixed>       $membership
     *
     * @return array<string, float|int>
     */
    public function calculateOrderTotals(array $items, array $membership, int $requestedPoints = 0): array
    {
        $subtotal = 0.0;
        foreach ($items as $item) {
            $subtotal += (float) $item['line_total'];
        }

        $discountPct    = (float) ($membership['member_discount_percent'] ?? 0.0);
        $memberDiscount = round($subtotal * ($discountPct / 100.0), 2);
        $afterMember    = max(0.0, $subtotal - $memberDiscount);

        $availablePts  = (int) ($membership['points_balance'] ?? 0);
        $minRedeemPts  = (int) ($membership['min_redeem_points'] ?? 50);
        $pointValueInr = (float) ($membership['point_value_inr'] ?? 1.0);

        $pointsToRedeem = 0;
        $pointsDiscount = 0.0;

        if ($requestedPoints >= $minRedeemPts && $availablePts >= $minRedeemPts) {
            $maxAllowedByBill = (int) floor($afterMember / max(0.01, $pointValueInr));
            $pointsToRedeem   = min($requestedPoints, $availablePts, $maxAllowedByBill);
            $pointsDiscount   = round($pointsToRedeem * $pointValueInr, 2);
        }

        $taxable    = max(0.0, $afterMember - $pointsDiscount);
        $taxAmount  = round($taxable * (self::TAX_RATE_PERCENT / 100.0), 2);
        $grandTotal = round($taxable + $taxAmount, 2);

        $earnRate     = (int) ($membership['points_per_100_inr'] ?? 5);
        $pointsEarned = (int) floor($grandTotal / 100.0) * $earnRate;

        return [
            'subtotal'        => round($subtotal, 2),
            'member_discount' => $memberDiscount,
            'points_redeemed' => $pointsToRedeem,
            'points_discount' => $pointsDiscount,
            'tax_amount'      => $taxAmount,
            'grand_total'     => $grandTotal,
            'points_earned'   => $pointsEarned,
        ];
    }

    /**
     * FUNCTION: placeOrderFromCart()
     *
     * PURPOSE:
     * Executes atomic checkout inside a database transaction: validates and deducts
     * stock, creates order/items/invoice/payment, updates loyalty points, creates
     * warranty records and lens-care reminders, and clears the cart.
     *
     * WHY IT IS REQUIRED:
     * Guarantees stock consistency, prevents negative inventory, and keeps billing
     * and loyalty updates atomic.
     *
     * @param array<string, mixed> $checkoutData
     *
     * @return array{ok: bool, message: string, order_number?: string}
     */
    public function placeOrderFromCart(int $customerId, int $userId, array $checkoutData): array
    {
        $items = $this->getCartItems($customerId);
        if ($items === []) {
            return ['ok' => false, 'message' => 'Your cart is empty.'];
        }

        $membershipModel = new MembershipModel();
        $loyaltyModel    = new LoyaltyModel();
        $membership      = $membershipModel->ensureMembershipForCustomer($customerId);
        $requestedPoints = max(0, (int) ($checkoutData['redeem_points'] ?? 0));
        $totals          = $this->calculateOrderTotals($items, $membership, $requestedPoints);
        $now             = date('Y-m-d H:i:s');

        $this->db->transBegin();

        // 1. Atomic stock deduction guard for every line item
        foreach ($items as $item) {
            $qty       = (int) $item['quantity'];
            $productId = (int) $item['product_id'];

            $this->db->query(
                'UPDATE ' . $this->db->prefixTable('product_stock')
                . ' SET quantity_on_hand = quantity_on_hand - ?, last_sold_at = ?, updated_at = ?'
                . ' WHERE product_id = ? AND quantity_on_hand >= ?',
                [$qty, $now, $now, $productId, $qty]
            );

            if ($this->db->affectedRows() === 0) {
                $this->db->transRollback();

                return ['ok' => false, 'message' => 'Insufficient stock for ' . $item['name'] . '. Please adjust your cart.'];
            }

            $this->db->query(
                'UPDATE ' . $this->db->prefixTable('products') . ' SET units_sold = units_sold + ?, updated_at = ? WHERE id = ?',
                [$qty, $now, $productId]
            );
        }

        // 2. Create Order (awaiting WhatsApp payment & Admin approval)
        $paymentMethod = trim((string) ($checkoutData['payment_method'] ?? ''));
        if ($paymentMethod === '') {
            $paymentMethod = 'whatsapp_approval';
        }

        $orderNumber = 'OS-ORD-' . date('Ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));
        $this->insert([
            'order_number'          => $orderNumber,
            'customer_id'           => $customerId,
            'order_channel'         => 'online',
            'order_status'          => 'pending_approval',
            'payment_status'        => 'pending',
            'payment_method'        => $paymentMethod,
            'fulfillment_type'      => $checkoutData['fulfillment_type'],
            'shipping_address_text' => $checkoutData['shipping_address_text'] ?? null,
            'prescription_id'       => $checkoutData['prescription_id'] ?: null,
            'subtotal'              => $totals['subtotal'],
            'member_discount'       => $totals['member_discount'],
            'points_redeemed'       => $totals['points_redeemed'],
            'points_discount'       => $totals['points_discount'],
            'tax_amount'            => $totals['tax_amount'],
            'grand_total'           => $totals['grand_total'],
            'points_earned'         => $totals['points_earned'],
            'notes'                 => $checkoutData['notes'] ?: null,
        ]);
        $orderId = (int) $this->getInsertID();

        // 3. Order Items, Stock Movements & Warranties
        foreach ($items as $item) {
            $productId = (int) $item['product_id'];
            $qty       = (int) $item['quantity'];

            $this->db->table('order_items')->insert([
                'order_id'         => $orderId,
                'product_id'       => $productId,
                'product_name'     => $item['name'],
                'sku'              => $item['sku'],
                'lens_option'      => $item['lens_option'],
                'lens_addon_price' => $item['lens_addon'],
                'unit_price'       => $item['unit_total'],
                'quantity'         => $qty,
                'line_total'       => $item['line_total'],
                'created_at'       => $now,
            ]);

            $stockRow     = $this->db->table('product_stock')->where('product_id', $productId)->get()->getRowArray();
            $balanceAfter = (int) ($stockRow['quantity_on_hand'] ?? 0);

            $this->db->table('stock_movements')->insert([
                'product_id'     => $productId,
                'movement_type'  => 'sale_online',
                'quantity_delta' => -$qty,
                'balance_after'  => $balanceAfter,
                'reference_type' => 'order',
                'reference_id'   => $orderId,
                'actor_user_id'  => $userId,
                'notes'          => 'Online order ' . $orderNumber,
                'created_at'     => $now,
            ]);

            $warrantyMonths = (int) ($item['warranty_months'] ?? 0);
            if ($warrantyMonths > 0) {
                $this->db->table('warranty_records')->insert([
                    'customer_id'    => $customerId,
                    'order_id'       => $orderId,
                    'product_id'     => $productId,
                    'warranty_code'  => 'OS-WAR-' . $orderId . '-' . $productId . '-' . strtoupper(substr(bin2hex(random_bytes(2)), 0, 4)),
                    'starts_on'      => date('Y-m-d'),
                    'expires_on'     => date('Y-m-d', strtotime('+' . $warrantyMonths . ' months')),
                    'coverage_notes' => $warrantyMonths . '-month manufacturing & hinge warranty.',
                    'status'         => 'active',
                    'created_at'     => $now,
                    'updated_at'     => $now,
                ]);
                (new ProductModel())->issueFramePassport($productId, $orderId, $customerId, date('Y-m-d'), $warrantyMonths);
            }
        }

        // 4. Create Invoice & Payment record
        $invoiceNumber = 'OS-INV-' . date('Y') . '-' . str_pad((string) $orderId, 5, '0', STR_PAD_LEFT);
        $this->db->table('invoices')->insert([
            'invoice_number'   => $invoiceNumber,
            'order_id'         => $orderId,
            'customer_id'      => $customerId,
            'subtotal'         => $totals['subtotal'],
            'discount_total'   => $totals['member_discount'] + $totals['points_discount'],
            'tax_rate_percent' => self::TAX_RATE_PERCENT,
            'tax_amount'       => $totals['tax_amount'],
            'grand_total'      => $totals['grand_total'],
            'issued_at'        => $now,
            'created_at'       => $now,
            'updated_at'       => $now,
        ]);

        $this->db->table('payments')->insert([
            'order_id'       => $orderId,
            'customer_id'    => $customerId,
            'amount'         => $totals['grand_total'],
            'payment_method' => $checkoutData['payment_method'],
            'status'         => 'pending',
            'reference_code' => $checkoutData['payment_reference'] ?: null,
            'created_at'     => $now,
        ]);

        // 5. Loyalty Points Redemption (earned points credit cleanly on Admin Payment Approval)
        if ((int) $totals['points_redeemed'] > 0) {
            $redeemedOk = $loyaltyModel->redeemPoints(
                $customerId,
                (int) $membership['id'],
                (int) $totals['points_redeemed'],
                (float) $totals['points_discount'],
                $orderId,
                'Redeemed on Order ' . $orderNumber
            );
            if (! $redeemedOk) {
                $this->db->transRollback();

                return ['ok' => false, 'message' => 'Loyalty points balance changed. Please review your checkout.'];
            }
        }

        // 6. Schedule Lens Care Reminders & Notification
        $this->db->table('lens_care_reminders')->insertBatch([
            [
                'customer_id'   => $customerId,
                'order_id'      => $orderId,
                'reminder_type' => 'lens_cleaning',
                'title'         => '30-Day Lens Coating & Microfiber Check',
                'message'       => 'Clean lenses with optical spray and microfiber cloth only to protect anti-glare coating.',
                'due_date'      => date('Y-m-d', strtotime('+30 days')),
                'channel'       => 'in_app',
                'status'        => 'scheduled',
                'created_at'    => $now,
                'updated_at'    => $now,
            ],
            [
                'customer_id'   => $customerId,
                'order_id'      => $orderId,
                'reminder_type' => 'frame_adjustment',
                'title'         => '90-Day Frame Alignment & Hinge Tune-Up',
                'message'       => 'Drop by Optical Stop for a complimentary temple alignment and ultrasonic cleaning.',
                'due_date'      => date('Y-m-d', strtotime('+90 days')),
                'channel'       => 'in_app',
                'status'        => 'scheduled',
                'created_at'    => $now,
                'updated_at'    => $now,
            ],
        ]);

        $this->db->table('customer_notifications')->insert([
            'customer_id' => $customerId,
            'title'       => 'Order Submitted: ' . $orderNumber,
            'message'     => 'Send your order summary on WhatsApp (+91 9808393393). Once Admin approves payment, your Tax Invoice (' . $invoiceNumber . ') & +' . $totals['points_earned'] . ' pts unlock!',
            'category'    => 'order',
            'is_read'     => 0,
            'created_at'  => $now,
            'updated_at'  => $now,
        ]);

        // 7. Clear Cart
        $cart = $this->db->table('carts')->where('customer_id', $customerId)->get()->getRowArray();
        if ($cart) {
            $this->db->table('cart_items')->where('cart_id', (int) $cart['id'])->delete();
        }

        if ($this->db->transStatus() === false) {
            $this->db->transRollback();

            return ['ok' => false, 'message' => 'Failed to place order. Please try again.'];
        }

        $this->db->transCommit();

        try {
            (new NotificationDispatchModel())->queuePostPurchaseDraft(
                $customerId,
                $orderId,
                $orderNumber,
                $invoiceNumber,
                (float) $totals['grand_total'],
                (int) $totals['points_earned']
            );
        } catch (\Throwable $e) {
            log_message('warning', '[OrderNotificationQueue] Skipped queuing draft: {msg}', ['msg' => $e->getMessage()]);
        }

        return ['ok' => true, 'message' => 'Order ' . $orderNumber . ' placed successfully!', 'order_number' => $orderNumber];
    }

    /**
     * FUNCTION: getCustomerOrders()
     *
     * PURPOSE:
     * Fetches all orders and invoice IDs belonging strictly to `$customerId`.
     *
     * WHY IT IS REQUIRED:
     * Powers My Orders and Purchase History views.
     *
     * @return list<array<string, mixed>>
     */
    public function getCustomerOrders(int $customerId, ?int $limit = null): array
    {
        $builder = $this->db->table('orders o')
            ->select('o.*, i.id AS invoice_id, i.invoice_number')
            ->join('invoices i', 'i.order_id = o.id', 'left')
            ->where('o.customer_id', $customerId)
            ->where('o.deleted_at IS NULL', null, false)
            ->orderBy('o.id', 'DESC');

        if ($limit !== null) {
            $builder->limit($limit);
        }

        return $builder->get()->getResultArray();
    }

    /**
     * FUNCTION: findOwnedOrderDetail()
     *
     * PURPOSE:
     * Loads a single order with its items and invoice ONLY if owned by `$customerId`.
     *
     * WHY IT IS REQUIRED:
     * Prevents IDOR access to another customer's order tracking or invoice.
     *
     * @return array<string, mixed>|null
     */
    public function findOwnedOrderDetail(string $orderNumber, int $customerId): ?array
    {
        $order = $this->db->table('orders o')
            ->select('o.*, i.id AS invoice_id, i.invoice_number, i.issued_at')
            ->join('invoices i', 'i.order_id = o.id', 'left')
            ->where('o.order_number', $orderNumber)
            ->where('o.customer_id', $customerId)
            ->where('o.deleted_at IS NULL', null, false)
            ->get()
            ->getRowArray();

        if (! $order) {
            return null;
        }

        $order['items'] = $this->db->table('order_items')
            ->where('order_id', (int) $order['id'])
            ->get()
            ->getResultArray();

        $order['passports'] = (new ProductModel())->getPassportsForOrder((int) $order['id']);

        return $order;
    }

    /**
     * FUNCTION: getAdminSalesSummary()
     *
     * PURPOSE:
     * Computes live total revenue, daily sales, monthly sales, and order status
     * breakdown strictly from recorded non-cancelled orders.
     *
     * WHY IT IS REQUIRED:
     * Powers the Owner Dashboard and Sales Analytics reports with real data.
     *
     * @return array<string, float|int>
     */
    public function getAdminSalesSummary(): array
    {
        $todayStart = date('Y-m-d 00:00:00');
        $monthStart = date('Y-m-01 00:00:00');

        $totals = $this->db->table('orders')
            ->select(
                'COUNT(*) AS total_orders, '
                . "SUM(CASE WHEN order_status IN ('pending_approval','pending','confirmed','processing','shipped') THEN 1 ELSE 0 END) AS pending_orders, "
                . "SUM(CASE WHEN order_status = 'completed' THEN 1 ELSE 0 END) AS completed_orders, "
                . "COALESCE(SUM(CASE WHEN order_status NOT IN ('cancelled','returned') THEN grand_total ELSE 0 END), 0) AS total_revenue, "
                . "COALESCE(SUM(CASE WHEN order_status NOT IN ('cancelled','returned') AND created_at >= " . $this->db->escape($todayStart) . ' THEN grand_total ELSE 0 END), 0) AS daily_sales, '
                . "COALESCE(SUM(CASE WHEN order_status NOT IN ('cancelled','returned') AND created_at >= " . $this->db->escape($monthStart) . ' THEN grand_total ELSE 0 END), 0) AS monthly_sales'
            )
            ->where('deleted_at IS NULL', null, false)
            ->get()
            ->getRowArray();

        return [
            'total_orders'     => (int) ($totals['total_orders'] ?? 0),
            'pending_orders'   => (int) ($totals['pending_orders'] ?? 0),
            'completed_orders' => (int) ($totals['completed_orders'] ?? 0),
            'total_revenue'    => (float) ($totals['total_revenue'] ?? 0),
            'daily_sales'      => (float) ($totals['daily_sales'] ?? 0),
            'monthly_sales'    => (float) ($totals['monthly_sales'] ?? 0),
        ];
    }

    /**
     * FUNCTION: getAllOrdersAdmin()
     *
     * PURPOSE:
     * Lists all store and online orders joined with customer and invoice data.
     *
     * WHY IT IS REQUIRED:
     * Powers Admin Billing & Order Management tables.
     *
     * @return list<array<string, mixed>>
     */
    public function getAllOrdersAdmin(?string $status = null): array
    {
        $builder = $this->db->table('orders o')
            ->select('o.*, c.customer_code, u.full_name AS customer_name, i.id AS invoice_id, i.invoice_number')
            ->join('customers c', 'c.id = o.customer_id')
            ->join('users u', 'u.id = c.user_id')
            ->join('invoices i', 'i.order_id = o.id', 'left')
            ->where('o.deleted_at IS NULL', null, false);

        if ($status !== null && $status !== '') {
            $builder->where('o.order_status', $status);
        }

        return $builder->orderBy('o.id', 'DESC')->get()->getResultArray();
    }

    /**
     * FUNCTION: createPosSaleOrder()
     *
     * PURPOSE:
     * Transactionally generates a store counter bill/invoice from product IDs
     * and quantities, validating stock, applying optional coupon & member discounts,
     * deducting stock atomically, and awarding loyalty points.
     *
     * WHY IT IS REQUIRED:
     * Shared transactional engine for Admin Billing and Phase 6 Staff POS Sales.
     *
     * @param list<array{product_id: int, quantity: int, lens_option?: string}> $lineRequests
     * @param array<string, mixed>                                            $billingData
     *
     * @return array{ok: bool, message: string, order_number?: string, invoice_id?: int}
     */
    public function createPosSaleOrder(
        int $customerId,
        int $staffUserId,
        array $lineRequests,
        array $billingData
    ): array {
        if ($lineRequests === []) {
            return ['ok' => false, 'message' => 'Select at least one product to bill.'];
        }

        $membershipModel = new MembershipModel();
        $loyaltyModel    = new LoyaltyModel();
        $membership      = $membershipModel->ensureMembershipForCustomer($customerId);
        $now             = date('Y-m-d H:i:s');

        $this->db->transBegin();

        $subtotal    = 0.0;
        $prepared    = [];

        foreach ($lineRequests as $req) {
            $pid        = (int) $req['product_id'];
            $qty        = max(1, (int) $req['quantity']);
            $lensOption = (string) ($req['lens_option'] ?? 'frame_only');
            $lensMeta   = self::LENS_OPTIONS[$lensOption] ?? self::LENS_OPTIONS['frame_only'];

            $product = $this->db->table('products')
                ->where('id', $pid)
                ->where('is_active', 1)
                ->where('deleted_at IS NULL', null, false)
                ->get()
                ->getRowArray();

            if (! $product) {
                $this->db->transRollback();

                return ['ok' => false, 'message' => 'Selected product #' . $pid . ' is unavailable.'];
            }

            $this->db->query(
                'UPDATE ' . $this->db->prefixTable('product_stock')
                . ' SET quantity_on_hand = quantity_on_hand - ?, last_sold_at = ?, updated_at = ?'
                . ' WHERE product_id = ? AND quantity_on_hand >= ?',
                [$qty, $now, $now, $pid, $qty]
            );

            if ($this->db->affectedRows() === 0) {
                $this->db->transRollback();

                return ['ok' => false, 'message' => 'Insufficient stock for ' . $product['name'] . '.'];
            }

            $this->db->query(
                'UPDATE ' . $this->db->prefixTable('products') . ' SET units_sold = units_sold + ?, updated_at = ? WHERE id = ?',
                [$qty, $now, $pid]
            );

            $unitPrice = (float) $product['selling_price'] + (float) $lensMeta['price'];
            $lineTotal = round($unitPrice * $qty, 2);
            $subtotal += $lineTotal;

            $prepared[] = [
                'product'     => $product,
                'quantity'    => $qty,
                'lens_option' => $lensOption,
                'lens_addon'  => (float) $lensMeta['price'],
                'unit_price'  => $unitPrice,
                'line_total'  => $lineTotal,
            ];
        }

        // Member discount + optional coupon validation
        $discountPct    = (float) ($membership['member_discount_percent'] ?? 0.0);
        $memberDiscount = round($subtotal * ($discountPct / 100.0), 2);
        $couponDiscount = 0.0;
        $couponId       = null;
        $couponCode     = strtoupper(trim((string) ($billingData['coupon_code'] ?? '')));

        if ($couponCode !== '') {
            $coupon = $this->db->table('coupons')
                ->where('code', $couponCode)
                ->where('is_active', 1)
                ->where('valid_from <=', date('Y-m-d'))
                ->where('valid_until >=', date('Y-m-d'))
                ->get()
                ->getRowArray();

            if (! $coupon || (int) $coupon['times_used'] >= (int) $coupon['usage_limit']) {
                $this->db->transRollback();

                return ['ok' => false, 'message' => 'Coupon "' . $couponCode . '" is invalid, expired, or exhausted.'];
            }

            if ($subtotal < (float) $coupon['min_order_amount']) {
                $this->db->transRollback();

                return ['ok' => false, 'message' => 'Minimum bill of ' . format_inr($coupon['min_order_amount']) . ' required for coupon ' . $couponCode . '.'];
            }

            $alreadyUsed = $this->db->table('coupon_redemptions')
                ->where(['coupon_id' => (int) $coupon['id'], 'customer_id' => $customerId])
                ->countAllResults();

            if ($alreadyUsed > 0) {
                $this->db->transRollback();

                return ['ok' => false, 'message' => 'Customer has already redeemed coupon ' . $couponCode . '.'];
            }

            $couponId       = (int) $coupon['id'];
            $couponDiscount = $coupon['discount_type'] === 'fixed'
                ? min($subtotal - $memberDiscount, (float) $coupon['discount_value'])
                : round(max(0.0, $subtotal - $memberDiscount) * ((float) $coupon['discount_value'] / 100.0), 2);
        }

        $taxRateRow = $this->db->table('system_settings')->where('setting_key', 'default_gst_percent')->get()->getRowArray();
        $taxRate    = $taxRateRow ? (float) $taxRateRow['setting_value'] : self::TAX_RATE_PERCENT;
        $taxable    = max(0.0, $subtotal - $memberDiscount - $couponDiscount);
        $taxAmount  = round($taxable * ($taxRate / 100.0), 2);
        $grandTotal = round($taxable + $taxAmount, 2);
        $earnRate   = (int) ($membership['points_per_100_inr'] ?? 5);
        $ptsEarned  = (int) floor($grandTotal / 100.0) * $earnRate;

        $orderNumber = 'OS-POS-' . date('Ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));
        $this->insert([
            'order_number'          => $orderNumber,
            'customer_id'           => $customerId,
            'staff_user_id'         => $staffUserId,
            'order_channel'         => 'in_store',
            'order_status'          => 'completed',
            'payment_status'        => 'paid',
            'payment_method'        => $billingData['payment_method'] ?? 'cash',
            'fulfillment_type'      => 'store_pickup',
            'shipping_address_text' => 'Optical Stop Retail Counter',
            'subtotal'              => round($subtotal, 2),
            'member_discount'       => round($memberDiscount + $couponDiscount, 2),
            'points_redeemed'       => 0,
            'points_discount'       => 0.00,
            'tax_amount'            => $taxAmount,
            'grand_total'           => $grandTotal,
            'points_earned'         => $ptsEarned,
            'notes'                 => ! empty($billingData['notes']) ? $billingData['notes'] : null,
        ]);
        $orderId = (int) $this->getInsertID();

        foreach ($prepared as $line) {
            $prod = $line['product'];
            $pid  = (int) $prod['id'];

            $this->db->table('order_items')->insert([
                'order_id'         => $orderId,
                'product_id'       => $pid,
                'product_name'     => $prod['name'],
                'sku'              => $prod['sku'],
                'lens_option'      => $line['lens_option'],
                'lens_addon_price' => $line['lens_addon'],
                'unit_price'       => $line['unit_price'],
                'quantity'         => $line['quantity'],
                'line_total'       => $line['line_total'],
                'created_at'       => $now,
            ]);

            $stockRow = $this->db->table('product_stock')->where('product_id', $pid)->get()->getRowArray();
            $this->db->table('stock_movements')->insert([
                'product_id'     => $pid,
                'movement_type'  => 'sale_in_store',
                'quantity_delta' => -$line['quantity'],
                'balance_after'  => (int) ($stockRow['quantity_on_hand'] ?? 0),
                'reference_type' => 'order',
                'reference_id'   => $orderId,
                'actor_user_id'  => $staffUserId,
                'notes'          => 'Counter bill ' . $orderNumber,
                'created_at'     => $now,
            ]);
        }

        if ($couponId !== null) {
            $this->db->table('coupon_redemptions')->insert([
                'coupon_id'       => $couponId,
                'customer_id'     => $customerId,
                'order_id'        => $orderId,
                'discount_amount' => $couponDiscount,
                'created_at'      => $now,
            ]);
            $this->db->query('UPDATE ' . $this->db->prefixTable('coupons') . ' SET times_used = times_used + 1 WHERE id = ?', [$couponId]);
        }

        $invoiceNumber = 'OS-INV-' . date('Y') . '-' . str_pad((string) $orderId, 5, '0', STR_PAD_LEFT);
        $this->db->table('invoices')->insert([
            'invoice_number'   => $invoiceNumber,
            'order_id'         => $orderId,
            'customer_id'      => $customerId,
            'subtotal'         => round($subtotal, 2),
            'discount_total'   => round($memberDiscount + $couponDiscount, 2),
            'tax_rate_percent' => $taxRate,
            'tax_amount'       => $taxAmount,
            'grand_total'      => $grandTotal,
            'issued_at'        => $now,
            'created_at'       => $now,
            'updated_at'       => $now,
        ]);
        $invoiceId = (int) $this->db->insertID();

        $this->db->table('payments')->insert([
            'order_id'       => $orderId,
            'customer_id'    => $customerId,
            'amount'         => $grandTotal,
            'payment_method' => $billingData['payment_method'] ?? 'cash',
            'status'         => 'paid',
            'reference_code' => $billingData['payment_reference'] ?: $invoiceNumber,
            'paid_at'        => $now,
            'created_at'     => $now,
        ]);

        if ($ptsEarned > 0) {
            $loyaltyModel->awardPoints($customerId, (int) $membership['id'], $ptsEarned, 'order', $orderId, 'Earned from Counter Bill ' . $orderNumber);
        }

        if ($this->db->transStatus() === false) {
            $this->db->transRollback();

            return ['ok' => false, 'message' => 'Could not complete counter billing.'];
        }

        $this->db->transCommit();

        try {
            (new NotificationDispatchModel())->queuePostPurchaseDraft(
                $customerId,
                $orderId,
                $orderNumber,
                $invoiceNumber,
                $grandTotal,
                $ptsEarned,
                $staffUserId
            );
        } catch (\Throwable $e) {
            log_message('warning', '[PosNotificationQueue] Skipped queuing draft: {msg}', ['msg' => $e->getMessage()]);
        }

        try {
            (new HrmsModel())->recordSaleCommissionAndTargets($orderId);
        } catch (\Throwable $e) {
            log_message('warning', '[HrmsAutoCommission] Skipped POS hook: {msg}', ['msg' => $e->getMessage()]);
        }

        return [
            'ok'           => true,
            'message'      => 'Generated bill ' . $invoiceNumber . ' (' . format_inr($grandTotal) . ').',
            'order_number' => $orderNumber,
            'invoice_id'   => $invoiceId,
        ];
    }

    /**
     * FUNCTION: approveOrderPayment()
     *
     * PURPOSE:
     * Marks a customer WhatsApp order as payment-verified & Admin-approved inside
     * a database transaction, unlocks the official TAX INVOICE, credits membership
     * loyalty points once (no duplicates), and notifies the customer.
     *
     * WHY IT IS REQUIRED:
     * Implements the required WhatsApp payment -> Admin verification -> Tax Invoice unlock workflow.
     *
     * @return array{ok: bool, message: string}
     */
    public function approveOrderPayment(int $orderId, int $adminUserId, string $reference = ''): array
    {
        $order = $this->find($orderId);
        if (! $order) {
            return ['ok' => false, 'message' => 'Order not found.'];
        }
        if (in_array((string) $order['order_status'], ['cancelled', 'returned'], true)) {
            return ['ok' => false, 'message' => 'Cannot approve a cancelled or returned order.'];
        }

        $now        = date('Y-m-d H:i:s');
        $customerId = (int) $order['customer_id'];

        $this->db->transBegin();

        $nextStatus = in_array((string) $order['order_status'], ['pending_approval', 'pending'], true)
            ? 'confirmed'
            : (string) $order['order_status'];

        $this->update($orderId, [
            'order_status'   => $nextStatus,
            'payment_status' => 'paid',
        ]);

        $this->db->table('payments')
            ->where('order_id', $orderId)
            ->update([
                'status'         => 'paid',
                'paid_at'        => $now,
                'reference_code' => $reference !== '' ? $reference : ('WA-APPR-' . $order['order_number']),
            ]);

        $this->db->table('invoices')
            ->where('order_id', $orderId)
            ->update(['issued_at' => $now, 'updated_at' => $now]);

        // Credit points_earned cleanly ONLY if not already awarded for this order
        $ptsEarned = (int) ($order['points_earned'] ?? 0);
        if ($ptsEarned > 0) {
            $alreadyAwarded = $this->db->table('loyalty_transactions')
                ->where([
                    'reference_type'   => 'order',
                    'reference_id'     => $orderId,
                    'transaction_type' => 'earned',
                ])
                ->countAllResults();

            if ($alreadyAwarded === 0) {
                $membership = (new MembershipModel())->ensureMembershipForCustomer($customerId);
                (new LoyaltyModel())->awardPoints(
                    $customerId,
                    (int) $membership['id'],
                    $ptsEarned,
                    'order',
                    $orderId,
                    'Approved Order ' . $order['order_number']
                );
            }
        }

        $invoice = $this->db->table('invoices')->where('order_id', $orderId)->get()->getRowArray();
        $invNo   = $invoice['invoice_number'] ?? $order['order_number'];

        $this->db->table('customer_notifications')->insert([
            'customer_id' => $customerId,
            'title'       => 'Payment Approved — Tax Invoice Ready (' . $order['order_number'] . ')',
            'message'     => 'Admin verified your payment for ' . $order['order_number'] . '. Your official Tax Invoice (' . $invNo . ') and +' . $ptsEarned . ' loyalty pts are now active!',
            'category'    => 'order',
            'is_read'     => 0,
            'created_at'  => $now,
            'updated_at'  => $now,
        ]);

        if ($this->db->transStatus() === false) {
            $this->db->transRollback();

            return ['ok' => false, 'message' => 'Failed to approve order payment.'];
        }

        $this->db->transCommit();

        try {
            (new HrmsModel())->recordSaleCommissionAndTargets($orderId);
        } catch (\Throwable $e) {
            log_message('warning', '[HrmsAutoCommission] Skipped approval hook: {msg}', ['msg' => $e->getMessage()]);
        }

        return ['ok' => true, 'message' => 'Approved order ' . $order['order_number'] . ' — Tax Invoice ' . $invNo . ' unlocked & loyalty points credited!'];
    }

    /**
     * FUNCTION: updateOrderStatusWithRestock()
     *
     * PURPOSE:
     * Updates order status, syncs payment/points approval when moving past
     * pending_approval, and atomically restores stock on `cancelled` or `returned`.
     *
     * WHY IT IS REQUIRED:
     * Ensures delivery stages, payment approval, loyalty awards, and returns stay consistent.
     *
     * @return array{ok: bool, message: string}
     */
    public function updateOrderStatusWithRestock(int $orderId, string $newStatus, int $actorUserId): array
    {
        $order = $this->find($orderId);
        if (! $order) {
            return ['ok' => false, 'message' => 'Order not found.'];
        }

        $prevStatus     = (string) $order['order_status'];
        $restockTargets = ['cancelled', 'returned'];
        $alreadyRestock = in_array($prevStatus, $restockTargets, true);
        $needsRestock   = ! $alreadyRestock && in_array($newStatus, $restockTargets, true);

        // Moving into an active/fulfilled stage ensures payment approval & loyalty points credit once
        if (in_array($newStatus, ['confirmed', 'processing', 'shipped', 'completed'], true) && (string) $order['payment_status'] !== 'paid') {
            $this->approveOrderPayment($orderId, $actorUserId);
            $order = $this->find($orderId);
        }

        $this->db->transBegin();

        $updateData = ['order_status' => $newStatus];
        if (in_array($newStatus, ['confirmed', 'processing', 'shipped', 'completed'], true)) {
            $updateData['payment_status'] = 'paid';
        } elseif ($newStatus === 'returned') {
            $updateData['payment_status'] = 'refunded';
        }
        $this->update($orderId, $updateData);

        if ($needsRestock) {
            $items          = $this->db->table('order_items')->where('order_id', $orderId)->get()->getResultArray();
            $inventoryModel = new InventoryModel();
            foreach ($items as $item) {
                $inventoryModel->adjustStock(
                    (int) $item['product_id'],
                    'returned',
                    (int) $item['quantity'],
                    $actorUserId,
                    'Order ' . $order['order_number'] . ' marked ' . $newStatus,
                    'order',
                    $orderId
                );
            }
        }

        if ($this->db->transStatus() === false) {
            $this->db->transRollback();

            return ['ok' => false, 'message' => 'Failed to update order status.'];
        }

        $this->db->transCommit();

        return ['ok' => true, 'message' => 'Order ' . $order['order_number'] . ' updated to ' . ucwords(str_replace('_', ' ', $newStatus)) . '.'];
    }

    /**
     * FUNCTION: getDailyRevenueSeries()
     *
     * PURPOSE:
     * Builds an ordered `$days`-day daily sales & order count series from real
     * non-cancelled orders for SVG line/area chart plotting in Admin Reports & Dashboard.
     *
     * WHY IT IS REQUIRED:
     * Drives factual daily revenue trend charts without any external JS chart libraries.
     *
     * @return list<array{date: string, label: string, revenue: float, orders: int}>
     */
    public function getDailyRevenueSeries(int $days = 14): array
    {
        $days  = max(7, min(30, $days));
        $start = date('Y-m-d 00:00:00', strtotime('-' . ($days - 1) . ' days'));
        $rows  = $this->db->table('orders')
            ->select('created_at, grand_total')
            ->where("order_status NOT IN ('cancelled','returned')", null, false)
            ->where('created_at >=', $start)
            ->where('deleted_at IS NULL', null, false)
            ->get()
            ->getResultArray();

        $byDate = [];
        for ($i = $days - 1; $i >= 0; $i--) {
            $d          = date('Y-m-d', strtotime('-' . $i . ' days'));
            $byDate[$d] = [
                'date'    => $d,
                'label'   => date('d M', strtotime($d)),
                'revenue' => 0.0,
                'orders'  => 0,
            ];
        }

        foreach ($rows as $r) {
            $d = substr((string) ($r['created_at'] ?? ''), 0, 10);
            if (isset($byDate[$d])) {
                $byDate[$d]['revenue'] += (float) $r['grand_total'];
                $byDate[$d]['orders']++;
            }
        }

        return array_values($byDate);
    }

    /**
     * FUNCTION: getOrderStatusBreakdown()
     *
     * PURPOSE:
     * Aggregates exact counts of orders across approval, fulfillment, and return buckets.
     *
     * WHY IT IS REQUIRED:
     * Powers the Admin SVG Donut Chart showing order lifecycle health.
     *
     * @return array{approved_done: int, awaiting_wa: int, in_progress: int, cancelled_returned: int, total: int}
     */
    public function getOrderStatusBreakdown(): array
    {
        $rows = $this->db->table('orders')
            ->select('order_status, payment_status')
            ->where('deleted_at IS NULL', null, false)
            ->get()
            ->getResultArray();

        $stats = [
            'approved_done'      => 0,
            'awaiting_wa'        => 0,
            'in_progress'        => 0,
            'cancelled_returned' => 0,
            'total'              => count($rows),
        ];

        foreach ($rows as $row) {
            $st = (string) ($row['order_status'] ?? '');
            if (in_array($st, ['cancelled', 'returned'], true)) {
                $stats['cancelled_returned']++;
            } elseif (in_array($st, ['pending_approval', 'pending'], true) && (string) ($row['payment_status'] ?? '') !== 'paid') {
                $stats['awaiting_wa']++;
            } elseif ($st === 'completed') {
                $stats['approved_done']++;
            } else {
                $stats['in_progress']++;
            }
        }

        return $stats;
    }
}
