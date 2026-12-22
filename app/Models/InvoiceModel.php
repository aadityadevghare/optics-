<?php

/**
 * FILE: InvoiceModel.php
 *
 * PURPOSE:
 * Retrieves digital invoice details (`invoices`) with line items and strict
 * customer ownership validation.
 *
 * RESPONSIBILITIES:
 * 1. Fetch itemized invoice payloads for customer digital invoice downloads/printing.
 * 2. Prevent unauthorized viewing of another customer's invoice.
 *
 * CONNECTED MODEL:
 * OrderModel.php, CustomerModel.php
 *
 * LOCATION:
 * app/Models/
 */

namespace App\Models;

use CodeIgniter\Model;

/**
 * Digital invoice model.
 */
class InvoiceModel extends Model
{
    protected $table            = 'invoices';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $protectFields    = true;
    protected $allowedFields    = [
        'invoice_number',
        'order_id',
        'customer_id',
        'subtotal',
        'discount_total',
        'tax_rate_percent',
        'tax_amount',
        'grand_total',
        'issued_at',
    ];

    /**
     * FUNCTION: findOwnedInvoiceDetail()
     *
     * PURPOSE:
     * Fetches an invoice joined with order, customer, and order items strictly
     * when `$customerId` owns the invoice.
     *
     * WHY IT IS REQUIRED:
     * Prevents IDOR access to sensitive purchase invoices.
     *
     * @return array<string, mixed>|null
     */
    public function findOwnedInvoiceDetail(int $invoiceId, int $customerId): ?array
    {
        $invoice = $this->db->table('invoices i')
            ->select(
                'i.*, o.order_number, o.payment_method, o.payment_status, '
                . 'o.fulfillment_type, o.shipping_address_text, o.member_discount, '
                . 'o.points_redeemed, o.points_discount, o.points_earned, '
                . 'c.customer_code, u.full_name, u.email, u.phone'
            )
            ->join('orders o', 'o.id = i.order_id')
            ->join('customers c', 'c.id = i.customer_id')
            ->join('users u', 'u.id = c.user_id')
            ->where('i.id', $invoiceId)
            ->where('i.customer_id', $customerId)
            ->get()
            ->getRowArray();

        if (! $invoice) {
            return null;
        }

        $invoice['items'] = $this->db->table('order_items')
            ->where('order_id', (int) $invoice['order_id'])
            ->get()
            ->getResultArray();

        return $invoice;
    }

    /**
     * FUNCTION: findAdminInvoiceDetail()
     *
     * PURPOSE:
     * Fetches any invoice with full customer, order, and line items for Admin/Staff printing.
     *
     * WHY IT IS REQUIRED:
     * Allows authorized Admin and Staff desks to print/view store invoices.
     *
     * @return array<string, mixed>|null
     */
    public function findAdminInvoiceDetail(int $invoiceId): ?array
    {
        $invoice = $this->db->table('invoices i')
            ->select(
                'i.*, o.order_number, o.payment_method, o.payment_status, '
                . 'o.fulfillment_type, o.shipping_address_text, o.member_discount, '
                . 'o.points_redeemed, o.points_discount, o.points_earned, '
                . 'c.customer_code, u.full_name, u.email, u.phone'
            )
            ->join('orders o', 'o.id = i.order_id')
            ->join('customers c', 'c.id = i.customer_id')
            ->join('users u', 'u.id = c.user_id')
            ->where('i.id', $invoiceId)
            ->get()
            ->getRowArray();

        if (! $invoice) {
            return null;
        }

        $invoice['items'] = $this->db->table('order_items')
            ->where('order_id', (int) $invoice['order_id'])
            ->get()
            ->getResultArray();

        return $invoice;
    }

    /**
     * FUNCTION: getRecentInvoices()
     *
     * PURPOSE:
     * Lists recent invoices joined with customer and order status for Admin Billing.
     *
     * WHY IT IS REQUIRED:
     * Powers the Admin Invoice History table.
     *
     * @return list<array<string, mixed>>
     */
    public function getRecentInvoices(int $limit = 30): array
    {
        return $this->db->table('invoices i')
            ->select('i.*, o.order_number, o.order_status, o.payment_method, c.customer_code, u.full_name AS customer_name')
            ->join('orders o', 'o.id = i.order_id')
            ->join('customers c', 'c.id = i.customer_id')
            ->join('users u', 'u.id = c.user_id')
            ->orderBy('i.id', 'DESC')
            ->limit($limit)
            ->get()
            ->getResultArray();
    }
}
