<?php

/**
 * FILE: SalesController.php
 *
 * PURPOSE:
 * Handles Staff counter sales processing, billing, order fulfillment updates,
 * personal sales history, and printable invoices, gated by `staff.sales`.
 *
 * RESPONSIBILITIES:
 * 1. Enforce `staff.sales` permission on every action.
 * 2. Process counter sales using barcode or product selection (`createBill()`).
 * 3. Update active pickup/delivery order statuses (`updateOrderStatus()`).
 * 4. Display personal sales summary and printable invoices (`invoice()`).
 *
 * CONNECTED MODEL:
 * OrderModel.php, InvoiceModel.php, CustomerModel.php, ProductModel.php,
 * BarcodeModel.php, StaffModel.php
 *
 * LOCATION:
 * app/Controllers/Staff/
 */

namespace App\Controllers\Staff;

use App\Controllers\BaseController;
use App\Models\AuditLogModel;
use App\Models\BarcodeModel;
use App\Models\CustomerModel;
use App\Models\InvoiceModel;
use App\Models\OrderModel;
use App\Models\ProductModel;
use App\Models\StaffModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Staff counter POS billing and order processing controller.
 */
class SalesController extends BaseController
{
    private OrderModel $orderModel;

    /**
     * FUNCTION: __construct()
     *
     * PURPOSE:
     * Initializes `OrderModel`.
     *
     * WHY IT IS REQUIRED:
     * Reuses transactional OrderModel billing logic without duplicating code.
     */
    public function __construct()
    {
        $this->orderModel = new OrderModel();
    }

    /**
     * FUNCTION: index()
     *
     * PURPOSE:
     * Renders counter billing form, personal sales summary, and active orders.
     *
     * WHY IT IS REQUIRED:
     * Centralizes fast counter checkout and order updates for store staff.
     */
    public function index(): string|ResponseInterface
    {
        if ($denied = $this->enforcePermission('staff.sales')) {
            return $denied;
        }

        $staffUserId = (int) $this->session->get('user_id');
        $staffModel  = new StaffModel();

        return $this->renderView('staff/sales/index', [
            'pageTitle'     => 'Sales & Counter Billing — OPTICAL STOP',
            'panelHeading'  => 'Counter Sales & Billing',
            'salesSummary'  => $staffModel->getPersonalSalesSummary($staffUserId),
            'mySales'       => $staffModel->getStaffRecentSales($staffUserId, 15),
            'pendingOrders' => $this->orderModel->getAllOrdersAdmin('confirmed'),
            'customers'     => (new CustomerModel())->getAdminCustomerList(),
            'products'      => (new ProductModel())->getAdminProductList(),
        ]);
    }

    /**
     * FUNCTION: createBill()
     *
     * PURPOSE:
     * Validates counter sale inputs and creates a bill/invoice via `OrderModel::createPosSaleOrder()`.
     *
     * WHY IT IS REQUIRED:
     * Enforces server-side pricing, coupon validity, and atomic stock deduction.
     */
    public function createBill(): RedirectResponse|ResponseInterface
    {
        if ($denied = $this->enforcePermission('staff.sales')) {
            return $denied;
        }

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

        $staffUserId = (int) $this->session->get('user_id');
        $res         = $this->orderModel->createPosSaleOrder(
            (int) $this->request->getPost('customer_id'),
            $staffUserId,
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
            $staffUserId,
            'staff_bill_created',
            'order',
            null,
            $res['message'],
            $this->request->getIPAddress(),
            $this->request->getUserAgent()->getAgentString()
        );

        $this->setFlash('success', $res['message']);

        return redirect()->to(site_url('staff/sales/invoice/' . $res['invoice_id']));
    }

    /**
     * FUNCTION: updateOrderStatus()
     *
     * PURPOSE:
     * Updates active order fulfillment status (`processing`, `completed`).
     *
     * WHY IT IS REQUIRED:
     * Lets floor staff mark store pickup or lens-fitting orders ready/completed
     * while reserving returns/cancellations for Admin oversight.
     */
    public function updateOrderStatus(int $orderId): RedirectResponse|ResponseInterface
    {
        if ($denied = $this->enforcePermission('staff.sales')) {
            return $denied;
        }

        $status = (string) $this->request->getPost('order_status');
        if (! in_array($status, ['confirmed', 'processing', 'shipped', 'completed'], true)) {
            $this->setFlash('error', 'Staff can update orders to Confirmed, Processing, Shipped, or Completed.');

            return redirect()->back();
        }

        $res = $this->orderModel->updateOrderStatusWithRestock($orderId, $status, (int) $this->session->get('user_id'));
        $this->setFlash($res['ok'] ? 'success' : 'error', $res['message']);

        return redirect()->to(site_url('staff/sales'));
    }

    /**
     * FUNCTION: invoice()
     *
     * PURPOSE:
     * Displays printable counter invoice for staff.
     *
     * WHY IT IS REQUIRED:
     * Allows counter staff to print bills immediately after billing.
     */
    public function invoice(int $invoiceId): string|ResponseInterface
    {
        if ($denied = $this->enforcePermission('staff.sales')) {
            return $denied;
        }

        $invoice = (new InvoiceModel())->findAdminInvoiceDetail($invoiceId);
        if ($invoice === null) {
            throw PageNotFoundException::forPageNotFound('Invoice not found.');
        }

        return $this->renderView('customer/orders/invoice', [
            'pageTitle' => 'Invoice ' . $invoice['invoice_number'] . ' — OPTICAL STOP',
            'invoice'   => $invoice,
            'backUrl'   => site_url('staff/sales'),
        ]);
    }
}
