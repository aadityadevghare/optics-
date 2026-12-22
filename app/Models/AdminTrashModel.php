<?php

/**
 * FILE: AdminTrashModel.php
 *
 * PURPOSE:
 * Centralized model for inspecting, restoring, and permanently purging
 * soft-deleted (`deleted_at IS NOT NULL`) and revoked/deactivated records
 * across OptiVista Admin sections.
 *
 * RESPONSIBILITIES:
 * 1. Aggregate trashed records across Products, Brands, Categories, Customers,
 *    Staff, Orders, and Coupons (`getTrashedItems()`).
 * 2. Aggregate revoked/disabled records across Users, Products, Brands, Categories,
 *    Suppliers, Barcodes, Coupons, Staff Targets, Perks, and Chatbot FAQs (`getRevokedItems()`).
 * 3. Safely restore (`restoreRecord()`) or purge (`purgeRecord()`) any supported entity.
 *
 * LOCATION:
 * app/Models/
 */

namespace App\Models;

use CodeIgniter\Model;
use Throwable;

/**
 * Centralized Admin Trash & Revoked Records model.
 */
class AdminTrashModel extends Model
{
    protected $table = 'audit_logs';

    /**
     * FUNCTION: getTrashedItems()
     *
     * PURPOSE:
     * Fetches all soft-deleted rows (`deleted_at IS NOT NULL`) across core entities.
     *
     * @return list<array<string, mixed>>
     */
    public function getTrashedItems(): array
    {
        $items = [];

        $products = $this->db->table('products p')
            ->select('p.id, p.name, p.sku, p.deleted_at, b.name AS brand_name')
            ->join('brands b', 'b.id = p.brand_id', 'left')
            ->where('p.deleted_at IS NOT NULL', null, false)
            ->orderBy('p.deleted_at', 'DESC')
            ->get()
            ->getResultArray();
        foreach ($products as $p) {
            $items[] = [
                'entity'     => 'products',
                'type_label' => 'Product',
                'id'         => (int) $p['id'],
                'title'      => $p['name'],
                'subtitle'   => 'SKU: ' . $p['sku'] . (! empty($p['brand_name']) ? ' · ' . $p['brand_name'] : ''),
                'deleted_at' => $p['deleted_at'],
            ];
        }

        $brands = $this->db->table('brands')
            ->where('deleted_at IS NOT NULL', null, false)
            ->orderBy('deleted_at', 'DESC')
            ->get()
            ->getResultArray();
        foreach ($brands as $b) {
            $items[] = [
                'entity'     => 'brands',
                'type_label' => 'Brand',
                'id'         => (int) $b['id'],
                'title'      => $b['name'],
                'subtitle'   => 'Slug: ' . $b['slug'],
                'deleted_at' => $b['deleted_at'],
            ];
        }

        $categories = $this->db->table('categories')
            ->where('deleted_at IS NOT NULL', null, false)
            ->orderBy('deleted_at', 'DESC')
            ->get()
            ->getResultArray();
        foreach ($categories as $c) {
            $items[] = [
                'entity'     => 'categories',
                'type_label' => 'Category',
                'id'         => (int) $c['id'],
                'title'      => $c['name'],
                'subtitle'   => 'Slug: ' . $c['slug'],
                'deleted_at' => $c['deleted_at'],
            ];
        }

        $customers = $this->db->table('customers c')
            ->select('c.id, c.customer_code, c.deleted_at, u.full_name, u.email')
            ->join('users u', 'u.id = c.user_id', 'left')
            ->where('c.deleted_at IS NOT NULL', null, false)
            ->orderBy('c.deleted_at', 'DESC')
            ->get()
            ->getResultArray();
        foreach ($customers as $cu) {
            $items[] = [
                'entity'     => 'customers',
                'type_label' => 'Customer',
                'id'         => (int) $cu['id'],
                'title'      => $cu['full_name'] ?: $cu['customer_code'],
                'subtitle'   => $cu['customer_code'] . (! empty($cu['email']) ? ' · ' . $cu['email'] : ''),
                'deleted_at' => $cu['deleted_at'],
            ];
        }

        $staff = $this->db->table('staff_profiles sp')
            ->select('sp.id, sp.staff_code, sp.designation, sp.deleted_at, u.full_name, u.email')
            ->join('users u', 'u.id = sp.user_id', 'left')
            ->where('sp.deleted_at IS NOT NULL', null, false)
            ->orderBy('sp.deleted_at', 'DESC')
            ->get()
            ->getResultArray();
        foreach ($staff as $st) {
            $items[] = [
                'entity'     => 'staff',
                'type_label' => 'Staff Member',
                'id'         => (int) $st['id'],
                'title'      => $st['full_name'] ?: $st['staff_code'],
                'subtitle'   => $st['staff_code'] . ' · ' . $st['designation'],
                'deleted_at' => $st['deleted_at'],
            ];
        }

        $orders = $this->db->table('orders o')
            ->select('o.id, o.order_number, o.grand_total, o.order_status, o.deleted_at, u.full_name')
            ->join('customers c', 'c.id = o.customer_id', 'left')
            ->join('users u', 'u.id = c.user_id', 'left')
            ->where('o.deleted_at IS NOT NULL', null, false)
            ->orderBy('o.deleted_at', 'DESC')
            ->get()
            ->getResultArray();
        foreach ($orders as $o) {
            $items[] = [
                'entity'     => 'orders',
                'type_label' => 'Order',
                'id'         => (int) $o['id'],
                'title'      => $o['order_number'],
                'subtitle'   => ($o['full_name'] ?: 'Customer') . ' · ₹' . number_format((float) $o['grand_total'], 2) . ' (' . $o['order_status'] . ')',
                'deleted_at' => $o['deleted_at'],
            ];
        }

        $coupons = $this->db->table('coupons')
            ->where('deleted_at IS NOT NULL', null, false)
            ->orderBy('deleted_at', 'DESC')
            ->get()
            ->getResultArray();
        foreach ($coupons as $cp) {
            $items[] = [
                'entity'     => 'coupons',
                'type_label' => 'Coupon',
                'id'         => (int) $cp['id'],
                'title'      => $cp['code'] . ' — ' . $cp['title'],
                'subtitle'   => 'Valid until ' . $cp['valid_until'],
                'deleted_at' => $cp['deleted_at'],
            ];
        }

        usort($items, static fn (array $a, array $b): int => strcmp((string) $b['deleted_at'], (string) $a['deleted_at']));

        return $items;
    }

    /**
     * FUNCTION: getRevokedItems()
     *
     * PURPOSE:
     * Lists non-deleted records whose access or active availability was revoked (`is_active = 0` or `status = 'revoked'`).
     *
     * @return list<array<string, mixed>>
     */
    public function getRevokedItems(): array
    {
        $items = [];

        $users = $this->db->table('users u')
            ->select('u.id, u.full_name, u.email, u.updated_at, r.slug AS role_slug')
            ->join('roles r', 'r.id = u.role_id', 'left')
            ->where('u.is_active', 0)
            ->where('u.deleted_at IS NULL', null, false)
            ->get()
            ->getResultArray();
        foreach ($users as $u) {
            $items[] = [
                'entity'     => 'user_access',
                'type_label' => ucfirst((string) ($u['role_slug'] ?? 'User')) . ' Access',
                'id'         => (int) $u['id'],
                'title'      => $u['full_name'],
                'subtitle'   => $u['email'] . ' · Login Revoked',
                'updated_at' => $u['updated_at'],
            ];
        }

        foreach ($this->db->table('products')->where('is_active', 0)->where('deleted_at IS NULL', null, false)->get()->getResultArray() as $p) {
            $items[] = [
                'entity'     => 'product_active',
                'type_label' => 'Product Inactive',
                'id'         => (int) $p['id'],
                'title'      => $p['name'],
                'subtitle'   => 'SKU: ' . $p['sku'],
                'updated_at' => $p['updated_at'],
            ];
        }

        foreach ($this->db->table('brands')->where('is_active', 0)->where('deleted_at IS NULL', null, false)->get()->getResultArray() as $b) {
            $items[] = [
                'entity'     => 'brand_active',
                'type_label' => 'Brand Revoked',
                'id'         => (int) $b['id'],
                'title'      => $b['name'],
                'subtitle'   => 'Slug: ' . $b['slug'],
                'updated_at' => $b['updated_at'],
            ];
        }

        foreach ($this->db->table('categories')->where('is_active', 0)->where('deleted_at IS NULL', null, false)->get()->getResultArray() as $c) {
            $items[] = [
                'entity'     => 'category_active',
                'type_label' => 'Category Revoked',
                'id'         => (int) $c['id'],
                'title'      => $c['name'],
                'subtitle'   => 'Slug: ' . $c['slug'],
                'updated_at' => $c['updated_at'],
            ];
        }

        foreach ($this->db->table('suppliers')->where('is_active', 0)->get()->getResultArray() as $s) {
            $items[] = [
                'entity'     => 'supplier_active',
                'type_label' => 'Supplier Revoked',
                'id'         => (int) $s['id'],
                'title'      => $s['name'],
                'subtitle'   => $s['city'] ?: ($s['phone'] ?: 'Vendor'),
                'updated_at' => $s['updated_at'],
            ];
        }

        foreach ($this->db->table('product_barcodes')->where('is_active', 0)->get()->getResultArray() as $pb) {
            $items[] = [
                'entity'     => 'barcode_active',
                'type_label' => 'Barcode Revoked',
                'id'         => (int) $pb['id'],
                'title'      => $pb['barcode_value'],
                'subtitle'   => $pb['barcode_type'] . ' · Product #' . $pb['product_id'],
                'updated_at' => $pb['updated_at'],
            ];
        }

        foreach ($this->db->table('coupons')->where('is_active', 0)->where('deleted_at IS NULL', null, false)->get()->getResultArray() as $cp) {
            $items[] = [
                'entity'     => 'coupon_active',
                'type_label' => 'Coupon Revoked',
                'id'         => (int) $cp['id'],
                'title'      => $cp['code'] . ' — ' . $cp['title'],
                'subtitle'   => 'Valid until ' . $cp['valid_until'],
                'updated_at' => $cp['updated_at'],
            ];
        }

        foreach ($this->db->table('chatbot_faqs')->where('is_active', 0)->get()->getResultArray() as $fq) {
            $items[] = [
                'entity'     => 'faq_active',
                'type_label' => 'Chatbot FAQ Disabled',
                'id'         => (int) $fq['id'],
                'title'      => $fq['question'],
                'subtitle'   => 'Category: ' . $fq['category'],
                'updated_at' => $fq['updated_at'],
            ];
        }

        foreach ($this->db->table('staff_targets')->where('status', 'revoked')->get()->getResultArray() as $tg) {
            $items[] = [
                'entity'     => 'staff_target_status',
                'type_label' => 'Staff Target Revoked',
                'id'         => (int) $tg['id'],
                'title'      => $tg['title'],
                'subtitle'   => $tg['start_date'] . ' to ' . $tg['end_date'],
                'updated_at' => $tg['updated_at'],
            ];
        }

        foreach ($this->db->table('staff_perks')->where('status', 'revoked')->get()->getResultArray() as $pk) {
            $items[] = [
                'entity'     => 'staff_perk_status',
                'type_label' => 'Staff Perk Revoked',
                'id'         => (int) $pk['id'],
                'title'      => $pk['perk_name'],
                'subtitle'   => ucfirst((string) $pk['perk_category']),
                'updated_at' => $pk['updated_at'],
            ];
        }

        return $items;
    }

    /**
     * FUNCTION: restoreRecord()
     *
     * PURPOSE:
     * Restores a soft-deleted record (`deleted_at = NULL`) or re-activates a revoked record.
     *
     * @return array{ok: bool, message: string}
     */
    public function restoreRecord(string $entity, int $id): array
    {
        $now = date('Y-m-d H:i:s');

        switch ($entity) {
            case 'products':
                $this->db->table('products')->where('id', $id)->update(['deleted_at' => null, 'is_active' => 1, 'updated_at' => $now]);
                return ['ok' => true, 'message' => 'Product #' . $id . ' restored & activated.'];

            case 'brands':
                $this->db->table('brands')->where('id', $id)->update(['deleted_at' => null, 'is_active' => 1, 'updated_at' => $now]);
                return ['ok' => true, 'message' => 'Brand #' . $id . ' restored & activated.'];

            case 'categories':
                $this->db->table('categories')->where('id', $id)->update(['deleted_at' => null, 'is_active' => 1, 'updated_at' => $now]);
                return ['ok' => true, 'message' => 'Category #' . $id . ' restored & activated.'];

            case 'customers':
                $row = $this->db->table('customers')->where('id', $id)->get()->getRowArray();
                if (! $row) {
                    return ['ok' => false, 'message' => 'Customer not found in trash.'];
                }
                $this->db->table('customers')->where('id', $id)->update(['deleted_at' => null, 'updated_at' => $now]);
                $this->db->table('users')->where('id', (int) $row['user_id'])->update(['deleted_at' => null, 'is_active' => 1, 'updated_at' => $now]);
                return ['ok' => true, 'message' => 'Customer #' . $id . ' & account login restored.'];

            case 'staff':
                $row = $this->db->table('staff_profiles')->where('id', $id)->get()->getRowArray();
                if (! $row) {
                    return ['ok' => false, 'message' => 'Staff profile not found in trash.'];
                }
                $this->db->table('staff_profiles')->where('id', $id)->update(['deleted_at' => null, 'is_on_duty' => 1, 'updated_at' => $now]);
                $this->db->table('users')->where('id', (int) $row['user_id'])->update(['deleted_at' => null, 'is_active' => 1, 'updated_at' => $now]);
                return ['ok' => true, 'message' => 'Staff member #' . $id . ' & login restored.'];

            case 'orders':
                $this->db->table('orders')->where('id', $id)->update(['deleted_at' => null, 'updated_at' => $now]);
                return ['ok' => true, 'message' => 'Order #' . $id . ' restored from trash.'];

            case 'coupons':
                $this->db->table('coupons')->where('id', $id)->update(['deleted_at' => null, 'is_active' => 1, 'updated_at' => $now]);
                return ['ok' => true, 'message' => 'Coupon #' . $id . ' restored & activated.'];

            case 'user_access':
                $this->db->table('users')->where('id', $id)->update(['is_active' => 1, 'updated_at' => $now]);
                return ['ok' => true, 'message' => 'User #' . $id . ' login access restored.'];

            case 'product_active':
                $this->db->table('products')->where('id', $id)->update(['is_active' => 1, 'updated_at' => $now]);
                return ['ok' => true, 'message' => 'Product #' . $id . ' re-activated.'];

            case 'brand_active':
                $this->db->table('brands')->where('id', $id)->update(['is_active' => 1, 'updated_at' => $now]);
                return ['ok' => true, 'message' => 'Brand #' . $id . ' re-activated.'];

            case 'category_active':
                $this->db->table('categories')->where('id', $id)->update(['is_active' => 1, 'updated_at' => $now]);
                return ['ok' => true, 'message' => 'Category #' . $id . ' re-activated.'];

            case 'supplier_active':
                $this->db->table('suppliers')->where('id', $id)->update(['is_active' => 1, 'updated_at' => $now]);
                return ['ok' => true, 'message' => 'Supplier #' . $id . ' re-activated.'];

            case 'barcode_active':
                $this->db->table('product_barcodes')->where('id', $id)->update(['is_active' => 1, 'updated_at' => $now]);
                return ['ok' => true, 'message' => 'Barcode #' . $id . ' re-activated.'];

            case 'coupon_active':
                $this->db->table('coupons')->where('id', $id)->update(['is_active' => 1, 'updated_at' => $now]);
                return ['ok' => true, 'message' => 'Coupon #' . $id . ' re-activated.'];

            case 'faq_active':
                $this->db->table('chatbot_faqs')->where('id', $id)->update(['is_active' => 1, 'updated_at' => $now]);
                return ['ok' => true, 'message' => 'Chatbot FAQ #' . $id . ' re-enabled.'];

            case 'staff_target_status':
                $this->db->table('staff_targets')->where('id', $id)->update(['status' => 'active', 'updated_at' => $now]);
                return ['ok' => true, 'message' => 'Staff Target #' . $id . ' re-activated.'];

            case 'staff_perk_status':
                $this->db->table('staff_perks')->where('id', $id)->update(['status' => 'active', 'updated_at' => $now]);
                return ['ok' => true, 'message' => 'Staff Perk #' . $id . ' re-activated.'];
        }

        return ['ok' => false, 'message' => 'Unsupported entity type for restore.'];
    }

    /**
     * FUNCTION: purgeRecord()
     *
     * PURPOSE:
     * Permanently deletes a soft-deleted record where database foreign keys allow.
     *
     * @return array{ok: bool, message: string}
     */
    public function purgeRecord(string $entity, int $id): array
    {
        $tableMap = [
            'products'   => 'products',
            'brands'     => 'brands',
            'categories' => 'categories',
            'customers'  => 'customers',
            'staff'      => 'staff_profiles',
            'orders'     => 'orders',
            'coupons'    => 'coupons',
        ];

        if (! isset($tableMap[$entity])) {
            return ['ok' => false, 'message' => 'Permanent purge is only supported for trashed records.'];
        }

        $table = $tableMap[$entity];
        $row   = $this->db->table($table)->where('id', $id)->where('deleted_at IS NOT NULL', null, false)->get()->getRowArray();
        if (! $row) {
            return ['ok' => false, 'message' => 'Record is not in trash.'];
        }

        try {
            $this->db->table($table)->where('id', $id)->delete();

            return ['ok' => true, 'message' => ucfirst($entity) . ' #' . $id . ' permanently purged.'];
        } catch (Throwable $e) {
            log_message('warning', 'Trash purge blocked for ' . $entity . '#' . $id . ': ' . $e->getMessage());

            return [
                'ok'      => false,
                'message' => 'Cannot permanently purge ' . $entity . ' #' . $id . ' because linked billing/order history exists. Keep it safely archived in Trash or Restore it.',
            ];
        }
    }
}
