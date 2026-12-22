<?php

/**
 * FILE: BillingController.php
 *
 * PURPOSE:
 * Manages Admin billing, counter invoice generation, order status management,
 * returns/restocks, and printable invoice rendering.
 *
 * RESPONSIBILITIES:
 * 1. Display recent invoices and store/online orders (`index()`).
 * 2. Create counter bills via product or barcode lookup with server-validated totals (`createBill()`).
 * 3. Update order statuses and process returns with atomic stock restocking (`updateOrderStatus()`).
 * 4. Render printable store invoices (`invoice()`).
 *
 * CONNECTED MODEL:
 * OrderModel.php, InvoiceModel.php, CustomerModel.php, ProductModel.php, BarcodeModel.php
 *
 * LOCATION:
 * app/Controllers/Admin/
 */

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\AuditLogModel;
use App\Models\BarcodeModel;
use App\Models\CustomerModel;
use App\Models\InvoiceModel;
use App\Models\OrderModel;
use App\Models\ProductModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;

/**
 * Admin billing, invoicing, and return processing controller.
 */
class BillingController extends BaseController
{
    private OrderModel $orderModel;

    /**
     * FUNCTION: __construct()
     *
     * PURPOSE:
     * Initializes `OrderModel`.
     *
     * WHY IT IS REQUIRED:
     * Connects Admin billing actions to transactional OrderModel methods.
     */
    public function __construct()
    {
        $this->orderModel = new OrderModel();
    }

    /**
     * FUNCTION: index()
     *
     * PURPOSE:
     * Displays the counter billing form, recent invoices, and order status list.
     *
     * WHY IT IS REQUIRED:
     * Centralizes billing and order fulfillment inside `/admin/billing`.
     */
    public function index(): string
    {
        $statusFilter = trim((string) $this->request->getGet('status'));

        return $this->renderView('admin/billing/index', [
            'pageTitle'    => 'Billing & Invoices — OPTICAL STOP',
            'panelHeading' => 'Billing, Invoices & Order Management',
            'orders'       => $this->orderModel->getAllOrdersAdmin($statusFilter ?: null),
            'invoices'     => (new InvoiceModel())->getRecentInvoices(20),
            'customers'    => (new CustomerModel())->getAdminCustomerList(),
            'products'     => (new ProductModel())->getAdminProductList(),
            'statusFilter' => $statusFilter,
        ]);
    }

    /**
     * FUNCTION: createBill()
     *
     * PURPOSE:
     * Processes a counter sale from selected product or scanned barcode, validating
     * stock, coupon rules, tax, and loyalty points strictly on the server.
     *
     * WHY IT IS REQUIRED:
     * Guarantees accurate billing totals and atomic inventory deduction.
     */
    public function createBill(): RedirectResponse
    {
        $rules = [
            'customer_id'    => 'required|is_natural_no_zero',
            'quantity'       => 'required|is_natural_no_zero',
            'payment_method' => 'required|in_list[cash,card_pos,upi_reference]',
            'lens_option'    => 'required|in_list[frame_only,single_vision_ag,blue_light_block]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $productId   = (int) $this->request->getPost('product_id');
        $barcodeCode = trim((string) $this->request->getPost('barcode_value'));

        if ($barcodeCode !== '') {
            $byCode = (new BarcodeModel())->findProductByBarcode($barcodeCode);
            if ($byCode === null) {
                $this->setFlash('error', 'No active product matches barcode "' . $barcodeCode . '".');

                return redirect()->back()->withInput();
            }
            $productId = (int) $byCode['id'];
        }

        if ($productId <= 0) {
            $this->setFlash('error', 'Select a product or scan a valid barcode.');

            return redirect()->back()->withInput();
        }

        $actorId = (int) $this->session->get('user_id');
        $res     = $this->orderModel->createPosSaleOrder(
            (int) $this->request->getPost('customer_id'),
            $actorId,
            [[
                'product_id'  => $productId,
                'quantity'    => (int) $this->request->getPost('quantity'),
                'lens_option' => (string) $this->request->getPost('lens_option'),
            ]],
            [
                'payment_method'    => (string) $this->request->getPost('payment_method'),
                'payment_reference' => trim((string) $this->request->getPost('payment_reference')),
                'coupon_code'       => trim((string) $this->request->getPost('coupon_code')),
                'notes'             => trim((string) $this->request->getPost('notes')),
            ]
        );

        if (! $res['ok']) {
            $this->setFlash('error', $res['message']);

            return redirect()->back()->withInput();
        }

        (new AuditLogModel())->logEvent(
            $actorId,
            'admin_bill_created',
            'order',
            null,
            $res['message'],
            $this->request->getIPAddress(),
            $this->request->getUserAgent()->getAgentString()
        );

        $this->setFlash('success', $res['message']);

        return redirect()->to(site_url('admin/billing/invoice/' . $res['invoice_id']));
    }

    /**
     * FUNCTION: approveOrderPayment()
     *
     * PURPOSE:
     * Verifies WhatsApp payment receipt for a customer order, unlocks the official
     * TAX INVOICE, credits membership loyalty points, and advances order status.
     *
     * WHY IT IS REQUIRED:
     * Implements the required Owner payment verification gate before issuing Tax Invoices.
     */
    public function approveOrderPayment(int $orderId): RedirectResponse
    {
        $actorId = (int) $this->session->get('user_id');
        $ref     = trim((string) $this->request->getPost('payment_reference'));
        $res     = $this->orderModel->approveOrderPayment($orderId, $actorId, $ref);

        if ($res['ok']) {
            (new AuditLogModel())->logEvent(
                $actorId,
                'order_payment_approved',
                'order',
                $orderId,
                $res['message'],
                $this->request->getIPAddress(),
                $this->request->getUserAgent()->getAgentString()
            );
        }

        $this->setFlash($res['ok'] ? 'success' : 'error', $res['message']);

        return redirect()->to(site_url('admin/billing'));
    }

    /**
     * FUNCTION: updateOrderStatus()
     *
     * PURPOSE:
     * Updates an order's fulfillment/delivery status or processes a return/cancellation
     * with atomic stock restoration.
     *
     * WHY IT IS REQUIRED:
     * Allows Admins to advance delivery tracking and process customer returns accurately.
     */
    public function updateOrderStatus(int $orderId): RedirectResponse
    {
        $newStatus = (string) $this->request->getPost('order_status');
        $allowed   = ['pending_approval', 'pending', 'confirmed', 'processing', 'shipped', 'completed', 'cancelled', 'returned'];

        if (! in_array($newStatus, $allowed, true)) {
            $this->setFlash('error', 'Invalid order status.');

            return redirect()->back();
        }

        $actorId = (int) $this->session->get('user_id');
        $res     = $this->orderModel->updateOrderStatusWithRestock($orderId, $newStatus, $actorId);

        if ($res['ok']) {
            (new AuditLogModel())->logEvent(
                $actorId,
                'order_status_updated',
                'order',
                $orderId,
                $res['message'],
                $this->request->getIPAddress(),
                $this->request->getUserAgent()->getAgentString()
            );
        }

        $this->setFlash($res['ok'] ? 'success' : 'error', $res['message']);

        return redirect()->to(site_url('admin/billing'));
    }

    /**
     * FUNCTION: invoice()
     *
     * PURPOSE:
     * Renders a printable Digital Invoice for Admin review/printing.
     *
     * WHY IT IS REQUIRED:
     * Allows store Admins to print customer bills from the Admin Billing console.
     */
    public function invoice(int $invoiceId): string
    {
        $invoice = (new InvoiceModel())->findAdminInvoiceDetail($invoiceId);
        if ($invoice === null) {
            throw PageNotFoundException::forPageNotFound('Invoice not found.');
        }

        return $this->renderView('customer/orders/invoice', [
            'pageTitle' => 'Invoice ' . $invoice['invoice_number'] . ' — OPTICAL STOP',
            'invoice'   => $invoice,
            'backUrl'   => site_url('admin/billing'),
        ]);
    }

    /**
     * FUNCTION: revokeOrder()
     *
     * PURPOSE:
     * Revokes/cancels an order and atomically restores all purchased stock units.
     */
    public function revokeOrder(int $orderId): RedirectResponse
    {
        $actorId = (int) $this->session->get('user_id');
        $res     = $this->orderModel->updateOrderStatusWithRestock($orderId, 'cancelled', $actorId);

        if ($res['ok']) {
            (new AuditLogModel())->logEvent(
                $actorId,
                'order_revoked',
                'order',
                $orderId,
                'Revoked / cancelled order with stock restock',
                $this->request->getIPAddress(),
                $this->request->getUserAgent()->getAgentString()
            );
        }

        $this->setFlash($res['ok'] ? 'info' : 'error', $res['ok'] ? 'Order revoked (cancelled & stock restored).' : $res['message']);

        return redirect()->to(site_url('admin/billing'));
    }

    /**
     * FUNCTION: deleteOrder()
     *
     * PURPOSE:
     * Safely cancels & restocks an order if still active, then soft-deletes it to Trash Bin.
     */
    public function deleteOrder(int $orderId): RedirectResponse
    {
        $order = $this->orderModel->find($orderId);
        if (! $order) {
            $this->setFlash('error', 'Order not found.');

            return redirect()->to(site_url('admin/billing'));
        }

        $actorId = (int) $this->session->get('user_id');
        if (! in_array((string) $order['order_status'], ['cancelled', 'returned'], true)) {
            $this->orderModel->updateOrderStatusWithRestock($orderId, 'cancelled', $actorId);
        }

        $this->orderModel->delete($orderId);

        (new AuditLogModel())->logEvent(
            $actorId,
            'order_trashed',
            'order',
            $orderId,
            'Moved order ' . $order['order_number'] . ' to Trash Bin',
            $this->request->getIPAddress(),
            $this->request->getUserAgent()->getAgentString()
        );

        $this->setFlash('info', 'Order ' . $order['order_number'] . ' moved to Trash.');

        return redirect()->to(site_url('admin/billing'));
    }
}
