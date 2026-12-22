<?php

/**
 * FILE: OrderController.php
 *
 * PURPOSE:
 * Manages the Customer Shopping Cart, Checkout, Order Placement, Order
 * Tracking, Purchase History, and Printable Digital Invoices.
 *
 * RESPONSIBILITIES:
 * 1. View, add, update, and remove persistent cart items with stock validation.
 * 2. Display server-priced checkout summary (member discount + loyalty points + GST).
 * 3. Place transactional orders and generate invoices/warranties/care reminders.
 * 4. Display customer-owned orders and digital invoices with strict IDOR protection.
 *
 * CONNECTED MODEL:
 * OrderModel.php, InvoiceModel.php, CustomerModel.php, MembershipModel.php
 *
 * LOCATION:
 * app/Controllers/Customer/
 */

namespace App\Controllers\Customer;

use App\Controllers\BaseController;
use App\Models\AuditLogModel;
use App\Models\CustomerModel;
use App\Models\InvoiceModel;
use App\Models\MembershipModel;
use App\Models\OrderModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;

/**
 * Customer cart, checkout, order tracking, and invoice controller.
 */
class OrderController extends BaseController
{
    private OrderModel $orderModel;

    /**
     * FUNCTION: __construct()
     *
     * PURPOSE:
     * Initializes `OrderModel` for cart and order operations.
     *
     * WHY IT IS REQUIRED:
     * Connects cart/checkout actions directly to transactional OrderModel methods.
     */
    public function __construct()
    {
        $this->orderModel = new OrderModel();
    }

    /**
     * FUNCTION: cart()
     *
     * PURPOSE:
     * Renders the customer's shopping cart with server-calculated totals.
     *
     * WHY IT IS REQUIRED:
     * Allows customers to review quantities, lens add-ons, and proceed to checkout.
     */
    public function cart(): string
    {
        $customer   = $this->currentCustomerRecord();
        $customerId = (int) $customer['id'];
        $items      = $this->orderModel->getCartItems($customerId);
        $membership = (new MembershipModel())->ensureMembershipForCustomer($customerId);
        $totals     = $this->orderModel->calculateOrderTotals($items, $membership, 0);

        return $this->renderView('customer/orders/cart', [
            'pageTitle'    => 'My Shopping Cart — OPTICAL STOP',
            'panelHeading' => 'Shopping Cart',
            'items'        => $items,
            'membership'   => $membership,
            'totals'       => $totals,
        ]);
    }

    /**
     * FUNCTION: addToCart()
     *
     * PURPOSE:
     * Adds an active, in-stock product to the customer's cart.
     *
     * WHY IT IS REQUIRED:
     * Handles Add-to-Cart form submissions from product detail pages.
     */
    public function addToCart(): RedirectResponse
    {
        $customer  = $this->currentCustomerRecord();
        $productId = (int) $this->request->getPost('product_id');
        $qty       = max(1, (int) ($this->request->getPost('quantity') ?: 1));
        $lensOpt   = (string) ($this->request->getPost('lens_option') ?: 'frame_only');

        $result = $this->orderModel->addToCart((int) $customer['id'], $productId, $qty, $lensOpt);
        $this->setFlash($result['ok'] ? 'success' : 'error', $result['message']);

        return redirect()->to($result['ok'] ? site_url('customer/cart') : previous_url());
    }

    /**
     * FUNCTION: updateCartItem()
     *
     * PURPOSE:
     * Updates the quantity of an owned cart item.
     *
     * WHY IT IS REQUIRED:
     * Lets customers adjust item counts with server-side stock validation.
     */
    public function updateCartItem(): RedirectResponse
    {
        $customer = $this->currentCustomerRecord();
        $itemId   = (int) $this->request->getPost('item_id');
        $qty      = (int) $this->request->getPost('quantity');

        $result = $this->orderModel->updateCartItemQty((int) $customer['id'], $itemId, $qty);
        $this->setFlash($result['ok'] ? 'success' : 'error', $result['message']);

        return redirect()->to(site_url('customer/cart'));
    }

    /**
     * FUNCTION: removeCartItem()
     *
     * PURPOSE:
     * Removes an owned cart item.
     *
     * WHY IT IS REQUIRED:
     * Lets customers clear unwanted frames before checkout.
     */
    public function removeCartItem(): RedirectResponse
    {
        $customer = $this->currentCustomerRecord();
        $itemId   = (int) $this->request->getPost('item_id');

        $removed = $this->orderModel->removeCartItem((int) $customer['id'], $itemId);
        $this->setFlash($removed ? 'info' : 'error', $removed ? 'Item removed from cart.' : 'Cart item not found.');

        return redirect()->to(site_url('customer/cart'));
    }

    /**
     * FUNCTION: checkout()
     *
     * PURPOSE:
     * Displays address selection, prescription attachment, loyalty redemption,
     * and payment options prior to placing an order.
     *
     * WHY IT IS REQUIRED:
     * Collects validated delivery and prescription choices for order creation.
     */
    public function checkout(): string|RedirectResponse
    {
        $customer   = $this->currentCustomerRecord();
        $customerId = (int) $customer['id'];
        $items      = $this->orderModel->getCartItems($customerId);

        if ($items === []) {
            $this->setFlash('warning', 'Your cart is empty. Browse eyewear to add frames before checkout.');

            return redirect()->to(site_url('shop'));
        }

        $customerModel = new CustomerModel();
        $membership    = (new MembershipModel())->ensureMembershipForCustomer($customerId);
        $totals        = $this->orderModel->calculateOrderTotals($items, $membership, 0);

        return $this->renderView('customer/orders/checkout', [
            'pageTitle'     => 'Checkout — OPTICAL STOP',
            'panelHeading'  => 'Order Checkout',
            'customer'      => $customer,
            'items'         => $items,
            'membership'    => $membership,
            'totals'        => $totals,
            'addresses'     => $customerModel->getAddresses($customerId),
            'prescriptions' => $customerModel->getPrescriptions($customerId),
        ]);
    }

    /**
     * FUNCTION: placeOrder()
     *
     * PURPOSE:
     * Validates checkout inputs, optionally saves a new address, checks owned
     * prescription IDs, and invokes transactional order placement.
     *
     * WHY IT IS REQUIRED:
     * Enforces server-side price, stock, and ownership checks during order creation.
     */
    public function placeOrder(): RedirectResponse
    {
        $customer   = $this->currentCustomerRecord();
        $customerId = (int) $customer['id'];
        $userId     = (int) $this->session->get('user_id');

        $rules = [
            'fulfillment_type' => 'required|in_list[delivery,store_pickup]',
            'payment_method'   => 'permit_empty|max_length[40]',
            'redeem_points'    => 'permit_empty|is_natural',
            'prescription_id'  => 'permit_empty|is_natural',
        ];

        $fulfillment = (string) $this->request->getPost('fulfillment_type');
        $addressId   = (int) $this->request->getPost('address_id');

        if ($fulfillment === 'delivery' && $addressId <= 0) {
            $rules['recipient_name'] = 'required|min_length[2]|max_length[120]';
            $rules['phone']          = 'required|regex_match[/^[0-9+\-\s]{10,20}$/]';
            $rules['address_line1']  = 'required|min_length[5]|max_length[255]';
            $rules['city']           = 'required|min_length[2]|max_length[80]';
            $rules['state']          = 'required|min_length[2]|max_length[80]';
            $rules['postal_code']    = 'required|min_length[4]|max_length[20]';
        }

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $customerModel = new CustomerModel();
        $shippingText  = 'Store Pickup — Optical Stop Retail Studio';

        if ($fulfillment === 'delivery') {
            if ($addressId > 0) {
                $addr = $customerModel->findOwnedAddress($addressId, $customerId);
                if ($addr === null) {
                    $this->setFlash('error', 'Selected shipping address was not found.');

                    return redirect()->back()->withInput();
                }
            } else {
                $newAddressId = $customerModel->addAddress($customerId, [
                    'label'          => 'Delivery',
                    'recipient_name' => trim((string) $this->request->getPost('recipient_name')),
                    'phone'          => trim((string) $this->request->getPost('phone')),
                    'address_line1'  => trim((string) $this->request->getPost('address_line1')),
                    'address_line2'  => trim((string) $this->request->getPost('address_line2')),
                    'city'           => trim((string) $this->request->getPost('city')),
                    'state'          => trim((string) $this->request->getPost('state')),
                    'postal_code'    => trim((string) $this->request->getPost('postal_code')),
                    'is_default'     => 1,
                ]);
                $addr = $customerModel->findOwnedAddress($newAddressId, $customerId);
            }

            $shippingText = $addr['recipient_name'] . ' (' . $addr['phone'] . "), "
                . $addr['address_line1']
                . (! empty($addr['address_line2']) ? ', ' . $addr['address_line2'] : '')
                . ', ' . $addr['city'] . ', ' . $addr['state'] . ' - ' . $addr['postal_code'];
        }

        // Validate prescription ownership if attached
        $prescriptionId = (int) $this->request->getPost('prescription_id');
        if ($prescriptionId > 0 && $customerModel->findOwnedPrescription($prescriptionId, $customerId) === null) {
            $this->setFlash('error', 'Selected prescription record could not be verified.');

            return redirect()->back()->withInput();
        }

        $result = $this->orderModel->placeOrderFromCart($customerId, $userId, [
            'fulfillment_type'      => $fulfillment,
            'payment_method'        => 'whatsapp_approval',
            'payment_reference'     => '',
            'shipping_address_text' => $shippingText,
            'prescription_id'       => $prescriptionId > 0 ? $prescriptionId : null,
            'redeem_points'         => (int) ($this->request->getPost('redeem_points') ?: 0),
            'notes'                 => trim((string) $this->request->getPost('notes')),
        ]);

        if (! $result['ok']) {
            $this->setFlash('error', $result['message']);

            return redirect()->back()->withInput();
        }

        (new AuditLogModel())->logEvent(
            $userId,
            'order_placed',
            'order',
            null,
            'Customer placed WhatsApp order ' . $result['order_number'],
            $this->request->getIPAddress(),
            $this->request->getUserAgent()->getAgentString()
        );

        $this->setFlash('success', $result['message'] . ' Send order details on WhatsApp (+91 9808393393) for Admin payment approval.');

        return redirect()->to(site_url('customer/orders/' . $result['order_number'] . '?wa=1'));
    }

    /**
     * FUNCTION: index()
     *
     * PURPOSE:
     * Lists all orders and purchase history for the signed-in customer.
     *
     * WHY IT IS REQUIRED:
     * Powers the My Orders & Purchase History view (`/customer/orders`).
     */
    public function index(): string
    {
        $customer = $this->currentCustomerRecord();
        $orders   = $this->orderModel->getCustomerOrders((int) $customer['id']);

        return $this->renderView('customer/orders/index', [
            'pageTitle'    => 'My Orders & History — OPTICAL STOP',
            'panelHeading' => 'My Orders & Purchase History',
            'orders'       => $orders,
        ]);
    }

    /**
     * FUNCTION: show()
     *
     * PURPOSE:
     * Displays detailed order tracking and line items for an owned order number.
     *
     * WHY IT IS REQUIRED:
     * Enforces IDOR ownership validation before revealing order details.
     */
    public function show(string $orderNumber): string
    {
        $customer = $this->currentCustomerRecord();
        $order    = $this->orderModel->findOwnedOrderDetail($orderNumber, (int) $customer['id']);

        if ($order === null) {
            throw PageNotFoundException::forPageNotFound('Order not found.');
        }

        $whatsappUrl = optical_whatsapp_order_url(
            $order,
            (string) ($customer['full_name'] ?? ''),
            (string) ($customer['phone'] ?? '')
        );

        return $this->renderView('customer/orders/show', [
            'pageTitle'    => 'Order ' . $order['order_number'] . ' — OPTICAL STOP',
            'panelHeading' => 'Order Tracking: ' . $order['order_number'],
            'order'        => $order,
            'whatsappUrl'  => $whatsappUrl,
            'autoOpenWa'   => $this->request->getGet('wa') === '1' && (string) ($order['payment_status'] ?? '') !== 'paid',
        ]);
    }

    /**
     * FUNCTION: invoice()
     *
     * PURPOSE:
     * Renders a printable Digital Invoice owned strictly by the signed-in customer.
     *
     * WHY IT IS REQUIRED:
     * Allows customers to view/print invoices while blocking cross-customer IDOR.
     */
    public function invoice(int $invoiceId): string
    {
        $customer = $this->currentCustomerRecord();
        $invoice  = (new InvoiceModel())->findOwnedInvoiceDetail($invoiceId, (int) $customer['id']);

        if ($invoice === null) {
            throw PageNotFoundException::forPageNotFound('Invoice not found.');
        }

        return $this->renderView('customer/orders/invoice', [
            'pageTitle' => 'Invoice ' . $invoice['invoice_number'] . ' — OPTICAL STOP',
            'invoice'   => $invoice,
        ]);
    }
}
