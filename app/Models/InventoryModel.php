<?php

/**
 * FILE: InventoryModel.php
 *
 * PURPOSE:
 * Manages store inventory levels (`product_stock`), immutable stock movements
 * (`stock_movements`), optical suppliers (`suppliers`), supplier stock receipts
 * (`stock_purchases`), low-stock alerts, and inventory valuation.
 *
 * RESPONSIBILITIES:
 * 1. Compute live stock KPIs and inventory cost/retail valuation.
 * 2. Perform atomic stock adjustments (`adjustment_in`, `adjustment_out`, `damaged`, `returned`)
 *    while strictly preventing negative stock quantities.
 * 3. Record supplier stock purchases inside transactions and log movements.
 *
 * CONNECTED MODEL:
 * ProductModel.php, BarcodeModel.php
 *
 * LOCATION:
 * app/Models/
 */

namespace App\Models;

use CodeIgniter\Model;

/**
 * Inventory, supplier, and stock movement model.
 */
class InventoryModel extends Model
{
    protected $table            = 'product_stock';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $protectFields    = true;
    protected $allowedFields    = [
        'product_id',
        'quantity_on_hand',
        'reorder_level',
        'last_purchased_at',
        'last_sold_at',
    ];

    /**
     * FUNCTION: getStockSummary()
     *
     * PURPOSE:
     * Aggregates live product counts, units on hand, low/out-of-stock totals,
     * and inventory cost/retail valuation from actual database rows.
     *
     * WHY IT IS REQUIRED:
     * Feeds Admin Owner Dashboard and Inventory Valuation reports accurately.
     *
     * @return array<string, float|int>
     */
    public function getStockSummary(): array
    {
        $row = $this->db->table('products p')
            ->select(
                'COUNT(p.id) AS total_products, '
                . 'COALESCE(SUM(COALESCE(ps.quantity_on_hand, 0)), 0) AS total_units, '
                . 'SUM(CASE WHEN COALESCE(ps.quantity_on_hand, 0) <= 0 THEN 1 ELSE 0 END) AS out_of_stock_count, '
                . 'SUM(CASE WHEN COALESCE(ps.quantity_on_hand, 0) > 0 AND COALESCE(ps.quantity_on_hand, 0) <= COALESCE(ps.reorder_level, 5) THEN 1 ELSE 0 END) AS low_stock_count, '
                . 'COALESCE(SUM(COALESCE(ps.quantity_on_hand, 0) * p.cost_price), 0) AS cost_valuation, '
                . 'COALESCE(SUM(COALESCE(ps.quantity_on_hand, 0) * p.selling_price), 0) AS retail_valuation'
            )
            ->join('product_stock ps', 'ps.product_id = p.id', 'left')
            ->where('p.is_active', 1)
            ->where('p.deleted_at IS NULL', null, false)
            ->get()
            ->getRowArray();

        return [
            'total_products'     => (int) ($row['total_products'] ?? 0),
            'total_units'        => (int) ($row['total_units'] ?? 0),
            'out_of_stock_count' => (int) ($row['out_of_stock_count'] ?? 0),
            'low_stock_count'    => (int) ($row['low_stock_count'] ?? 0),
            'cost_valuation'     => (float) ($row['cost_valuation'] ?? 0),
            'retail_valuation'   => (float) ($row['retail_valuation'] ?? 0),
        ];
    }

    /**
     * FUNCTION: getInventoryList()
     *
     * PURPOSE:
     * Lists active products with current stock, reorder thresholds, cost, and barcodes.
     *
     * WHY IT IS REQUIRED:
     * Powers the Admin Inventory screen and low-stock alert filters.
     *
     * @return list<array<string, mixed>>
     */
    public function getInventoryList(?string $stockFilter = null): array
    {
        $builder = $this->db->table('products p')
            ->select(
                'p.id, p.sku, p.name, p.cost_price, p.selling_price, p.units_sold, p.is_active, '
                . 'c.name AS category_name, b.name AS brand_name, '
                . 'COALESCE(ps.quantity_on_hand, 0) AS quantity_on_hand, '
                . 'COALESCE(ps.reorder_level, 5) AS reorder_level, '
                . 'ps.last_purchased_at, ps.last_sold_at, '
                . 'pb.barcode_value'
            )
            ->join('categories c', 'c.id = p.category_id')
            ->join('brands b', 'b.id = p.brand_id')
            ->join('product_stock ps', 'ps.product_id = p.id', 'left')
            ->join('product_barcodes pb', 'pb.product_id = p.id AND pb.is_primary = 1', 'left')
            ->where('p.deleted_at IS NULL', null, false);

        if ($stockFilter === 'low') {
            $builder->where('COALESCE(ps.quantity_on_hand, 0) >', 0)
                ->where('COALESCE(ps.quantity_on_hand, 0) <= COALESCE(ps.reorder_level, 5)', null, false);
        } elseif ($stockFilter === 'out') {
            $builder->where('COALESCE(ps.quantity_on_hand, 0) <=', 0);
        }

        return $builder->orderBy('quantity_on_hand', 'ASC')->orderBy('p.name', 'ASC')->get()->getResultArray();
    }

    /**
     * FUNCTION: adjustStock()
     *
     * PURPOSE:
     * Atomically increases or decreases stock for `$productId` while blocking
     * negative stock quantities and logging an immutable `stock_movements` entry.
     *
     * WHY IT IS REQUIRED:
     * Enforces business logic integrity on manual adjustments, damages, and returns.
     *
     * @return array{ok: bool, message: string, balance_after?: int}
     */
    public function adjustStock(
        int $productId,
        string $movementType,
        int $quantityDelta,
        int $actorUserId,
        string $notes = '',
        ?string $referenceType = null,
        ?int $referenceId = null
    ): array {
        if ($quantityDelta === 0) {
            return ['ok' => false, 'message' => 'Quantity change cannot be zero.'];
        }

        $now      = date('Y-m-d H:i:s');
        $stockRow = $this->db->table('product_stock')->where('product_id', $productId)->get()->getRowArray();

        if (! $stockRow) {
            if ($quantityDelta < 0) {
                return ['ok' => false, 'message' => 'Cannot reduce stock below zero.'];
            }
            $this->db->table('product_stock')->insert([
                'product_id'       => $productId,
                'quantity_on_hand' => $quantityDelta,
                'reorder_level'    => 5,
                'created_at'       => $now,
                'updated_at'       => $now,
            ]);
            $balanceAfter = $quantityDelta;
        } else {
            $this->db->query(
                'UPDATE ' . $this->db->prefixTable('product_stock')
                . ' SET quantity_on_hand = quantity_on_hand + ?, updated_at = ?'
                . ' WHERE product_id = ? AND (quantity_on_hand + ?) >= 0',
                [$quantityDelta, $now, $productId, $quantityDelta]
            );

            if ($this->db->affectedRows() === 0) {
                return ['ok' => false, 'message' => 'Adjustment rejected: stock cannot become negative.'];
            }

            $updated      = $this->db->table('product_stock')->where('product_id', $productId)->get()->getRowArray();
            $balanceAfter = (int) ($updated['quantity_on_hand'] ?? 0);
        }

        $this->db->table('stock_movements')->insert([
            'product_id'     => $productId,
            'movement_type'  => $movementType,
            'quantity_delta' => $quantityDelta,
            'balance_after'  => $balanceAfter,
            'reference_type' => $referenceType,
            'reference_id'   => $referenceId,
            'actor_user_id'  => $actorUserId,
            'notes'          => $notes ?: null,
            'created_at'     => $now,
        ]);

        return ['ok' => true, 'message' => 'Stock updated. New balance: ' . $balanceAfter . '.', 'balance_after' => $balanceAfter];
    }

    /**
     * FUNCTION: getRecentMovements()
     *
     * PURPOSE:
     * Lists recent stock movements joined with product name, SKU, and actor email.
     *
     * WHY IT IS REQUIRED:
     * Gives the Admin full audit visibility over every unit received, sold, or damaged.
     *
     * @return list<array<string, mixed>>
     */
    public function getRecentMovements(int $limit = 30): array
    {
        return $this->db->table('stock_movements sm')
            ->select('sm.*, p.name AS product_name, p.sku, u.full_name AS actor_name')
            ->join('products p', 'p.id = sm.product_id')
            ->join('users u', 'u.id = sm.actor_user_id', 'left')
            ->orderBy('sm.id', 'DESC')
            ->limit($limit)
            ->get()
            ->getResultArray();
    }

    /**
     * FUNCTION: getSuppliers()
     *
     * PURPOSE:
     * Lists active optical eyewear suppliers.
     *
     * WHY IT IS REQUIRED:
     * Populates supplier procurement dropdowns and supplier directory.
     *
     * @return list<array<string, mixed>>
     */
    public function getSuppliers(): array
    {
        return $this->db->table('suppliers')->orderBy('name', 'ASC')->get()->getResultArray();
    }

    /**
     * FUNCTION: createSupplier()
     *
     * PURPOSE:
     * Registers a new eyewear supplier record.
     *
     * WHY IT IS REQUIRED:
     * Enables recording stock purchases against verified suppliers.
     *
     * @param array<string, mixed> $data
     */
    public function createSupplier(array $data): int
    {
        $now = date('Y-m-d H:i:s');
        $this->db->table('suppliers')->insert([
            'name'           => $data['name'],
            'contact_person' => $data['contact_person'] ?: null,
            'phone'          => $data['phone'] ?: null,
            'email'          => $data['email'] ?: null,
            'city'           => $data['city'] ?: null,
            'is_active'      => 1,
            'created_at'     => $now,
            'updated_at'     => $now,
        ]);

        return (int) $this->db->insertID();
    }

    /**
     * FUNCTION: updateSupplier()
     *
     * PURPOSE:
     * Updates an existing optical supplier's contact and city information.
     *
     * @param array<string, mixed> $data
     */
    public function updateSupplier(int $supplierId, array $data): bool
    {
        return (bool) $this->db->table('suppliers')->where('id', $supplierId)->update([
            'name'           => $data['name'],
            'contact_person' => $data['contact_person'] ?: null,
            'phone'          => $data['phone'] ?: null,
            'email'          => $data['email'] ?: null,
            'city'           => $data['city'] ?: null,
            'updated_at'     => date('Y-m-d H:i:s'),
        ]);
    }

    /**
     * FUNCTION: toggleSupplierActive()
     *
     * PURPOSE:
     * Revokes or re-activates a supplier account.
     */
    public function toggleSupplierActive(int $supplierId): ?int
    {
        $row = $this->db->table('suppliers')->where('id', $supplierId)->get()->getRowArray();
        if (! $row) {
            return null;
        }
        $next = ((int) $row['is_active'] === 1) ? 0 : 1;
        $this->db->table('suppliers')->where('id', $supplierId)->update([
            'is_active'  => $next,
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        return $next;
    }

    /**
     * FUNCTION: deleteSupplier()
     *
     * PURPOSE:
     * Deletes a supplier without historical purchase receipts, otherwise rejects cleanly.
     *
     * @return array{ok: bool, message: string}
     */
    public function deleteSupplier(int $supplierId): array
    {
        $row = $this->db->table('suppliers')->where('id', $supplierId)->get()->getRowArray();
        if (! $row) {
            return ['ok' => false, 'message' => 'Supplier not found.'];
        }
        $linked = $this->db->table('stock_purchases')->where('supplier_id', $supplierId)->countAllResults();
        if ($linked > 0) {
            return ['ok' => false, 'message' => 'Cannot delete supplier "' . $row['name'] . '" because ' . $linked . ' purchase receipt(s) reference it. Use Revoke instead.'];
        }
        $this->db->table('suppliers')->where('id', $supplierId)->delete();

        return ['ok' => true, 'message' => 'Supplier "' . $row['name'] . '" deleted.'];
    }

    /**
     * FUNCTION: getRecentPurchases()
     *
     * PURPOSE:
     * Lists supplier stock purchase receipts joined with supplier and product names.
     *
     * WHY IT IS REQUIRED:
     * Tracks incoming procurement costs and dates (also supporting Stock Deadlock ageing).
     *
     * @return list<array<string, mixed>>
     */
    public function getRecentPurchases(int $limit = 25): array
    {
        return $this->db->table('stock_purchases sp')
            ->select('sp.*, s.name AS supplier_name, p.name AS product_name, p.sku')
            ->join('suppliers s', 's.id = sp.supplier_id')
            ->join('products p', 'p.id = sp.product_id')
            ->orderBy('sp.id', 'DESC')
            ->limit($limit)
            ->get()
            ->getResultArray();
    }

    /**
     * FUNCTION: recordSupplierPurchase()
     *
     * PURPOSE:
     * Transactionally records a supplier stock receipt, increases inventory, updates
     * `last_purchased_at` and `cost_price`, and logs `purchase_received` movement.
     *
     * WHY IT IS REQUIRED:
     * Keeps procurement records, inventory counts, and stock valuation synchronized.
     *
     * @param array<string, mixed> $data
     *
     * @return array{ok: bool, message: string}
     */
    public function recordSupplierPurchase(array $data, int $actorUserId): array
    {
        $productId  = (int) $data['product_id'];
        $supplierId = (int) $data['supplier_id'];
        $qty        = (int) $data['quantity'];
        $unitCost   = round((float) $data['unit_cost'], 2);

        if ($qty <= 0 || $unitCost < 0) {
            return ['ok' => false, 'message' => 'Quantity must be positive and unit cost valid.'];
        }

        $now            = date('Y-m-d H:i:s');
        $purchaseNumber = 'OS-PUR-' . date('Ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(2)), 0, 4));
        $totalCost      = round($qty * $unitCost, 2);

        $this->db->transBegin();

        $this->db->table('stock_purchases')->insert([
            'purchase_number' => $purchaseNumber,
            'supplier_id'     => $supplierId,
            'product_id'      => $productId,
            'quantity'        => $qty,
            'unit_cost'       => $unitCost,
            'total_cost'      => $totalCost,
            'purchased_at'    => $now,
            'recorded_by_id'  => $actorUserId,
            'notes'           => $data['notes'] ?: null,
            'created_at'      => $now,
        ]);
        $purchaseId = (int) $this->db->insertID();

        $adj = $this->adjustStock(
            $productId,
            'purchase_received',
            $qty,
            $actorUserId,
            'Supplier receipt ' . $purchaseNumber,
            'stock_purchase',
            $purchaseId
        );

        if (! $adj['ok']) {
            $this->db->transRollback();

            return $adj;
        }

        $this->db->table('product_stock')->where('product_id', $productId)->update([
            'last_purchased_at' => $now,
            'updated_at'        => $now,
        ]);

        $this->db->table('products')->where('id', $productId)->update([
            'cost_price' => $unitCost,
            'updated_at' => $now,
        ]);

        if ($this->db->transStatus() === false) {
            $this->db->transRollback();

            return ['ok' => false, 'message' => 'Failed to record supplier purchase.'];
        }

        $this->db->transCommit();

        return ['ok' => true, 'message' => 'Recorded purchase ' . $purchaseNumber . ' (+' . $qty . ' units).'];
    }
}
