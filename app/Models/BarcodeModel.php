<?php

/**
 * FILE: BarcodeModel.php
 *
 * PURPOSE:
 * Manages unique product barcode mappings (`product_barcodes`), barcode
 * generation, USB HID keyboard scanner lookups, and barcode-driven stock updates.
 *
 * RESPONSIBILITIES:
 * 1. Generate unique Optical Stop barcode identifiers (`OS890XXXXXXX`).
 * 2. Associate barcode IDs with products and enforce uniqueness.
 * 3. Look up full product + stock records by scanned barcode value.
 * 4. Apply atomic stock updates from barcode scan operations.
 *
 * CONNECTED MODEL:
 * ProductModel.php, InventoryModel.php
 *
 * LOCATION:
 * app/Models/
 */

namespace App\Models;

use CodeIgniter\Model;

/**
 * Product barcode registry and lookup model.
 */
class BarcodeModel extends Model
{
    protected $table            = 'product_barcodes';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $protectFields    = true;
    protected $allowedFields    = [
        'product_id',
        'barcode_value',
        'barcode_type',
        'is_primary',
        'is_active',
    ];

    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    /**
     * FUNCTION: getAllWithProducts()
     *
     * PURPOSE:
     * Lists all barcode records joined with product SKU, name, price, and stock.
     *
     * WHY IT IS REQUIRED:
     * Displays the barcode registry on Admin and Staff barcode screens.
     *
     * @return list<array<string, mixed>>
     */
    public function getAllWithProducts(?string $search = null): array
    {
        $builder = $this->db->table('product_barcodes pb')
            ->select(
                'pb.*, p.sku, p.name AS product_name, p.selling_price, p.is_active, '
                . 'b.name AS brand_name, COALESCE(ps.quantity_on_hand, 0) AS stock_qty'
            )
            ->join('products p', 'p.id = pb.product_id')
            ->join('brands b', 'b.id = p.brand_id')
            ->join('product_stock ps', 'ps.product_id = p.id', 'left')
            ->where('p.deleted_at IS NULL', null, false);

        if ($search !== null && trim($search) !== '') {
            $term = trim($search);
            $builder->groupStart()
                ->like('pb.barcode_value', $term)
                ->orLike('p.sku', $term)
                ->orLike('p.name', $term)
                ->groupEnd();
        }

        return $builder->orderBy('pb.id', 'DESC')->get()->getResultArray();
    }

    /**
     * FUNCTION: findProductByBarcode()
     *
     * PURPOSE:
     * Resolves an exact scanned barcode string (or SKU fallback) to full product & stock details.
     *
     * WHY IT IS REQUIRED:
     * Supports instant USB HID barcode scanner lookup in Admin and Staff panels.
     *
     * @return array<string, mixed>|null
     */
    public function findProductByBarcode(string $barcodeValue): ?array
    {
        $code = trim($barcodeValue);
        if ($code === '') {
            return null;
        }

        $row = $this->db->table('product_barcodes pb')
            ->select(
                'pb.barcode_value, pb.barcode_type, p.*, '
                . 'c.name AS category_name, b.name AS brand_name, '
                . 'COALESCE(ps.quantity_on_hand, 0) AS stock_qty, '
                . 'COALESCE(ps.reorder_level, 5) AS reorder_level'
            )
            ->join('products p', 'p.id = pb.product_id')
            ->join('categories c', 'c.id = p.category_id')
            ->join('brands b', 'b.id = p.brand_id')
            ->join('product_stock ps', 'ps.product_id = p.id', 'left')
            ->where('pb.barcode_value', $code)
            ->where('pb.is_active', 1)
            ->where('p.deleted_at IS NULL', null, false)
            ->get()
            ->getRowArray();

        return $row ?: null;
    }

    /**
     * FUNCTION: generateUniqueBarcodeValue()
     *
     * PURPOSE:
     * Creates a collision-free CODE128-compatible barcode string for a product.
     *
     * WHY IT IS REQUIRED:
     * Lets Admins auto-generate standard Optical Stop barcodes with one click.
     */
    public function generateUniqueBarcodeValue(int $productId): string
    {
        $candidate = 'OS890' . str_pad((string) $productId, 7, '0', STR_PAD_LEFT);
        $suffix    = 1;

        while ($this->where('barcode_value', $candidate)->countAllResults() > 0) {
            $candidate = 'OS890' . str_pad((string) $productId, 5, '0', STR_PAD_LEFT) . str_pad((string) $suffix, 2, '0', STR_PAD_LEFT);
            $suffix++;
        }

        return $candidate;
    }

    /**
     * FUNCTION: assignBarcode()
     *
     * PURPOSE:
     * Associates a new unique barcode ID with a product.
     *
     * WHY IT IS REQUIRED:
     * Prevents duplicate barcode assignments across different optical products.
     *
     * @return array{ok: bool, message: string, barcode_value?: string}
     */
    public function assignBarcode(int $productId, ?string $barcodeValue = null, string $type = 'CODE128'): array
    {
        $code = $barcodeValue !== null && trim($barcodeValue) !== ''
            ? strtoupper(trim($barcodeValue))
            : $this->generateUniqueBarcodeValue($productId);

        if ($this->where('barcode_value', $code)->countAllResults() > 0) {
            return ['ok' => false, 'message' => 'Barcode "' . $code . '" is already assigned to another product.'];
        }

        $hasPrimary = $this->where(['product_id' => $productId, 'is_primary' => 1])->countAllResults() > 0;

        $this->insert([
            'product_id'    => $productId,
            'barcode_value' => $code,
            'barcode_type'  => $type,
            'is_primary'    => $hasPrimary ? 0 : 1,
        ]);

        return ['ok' => true, 'message' => 'Assigned barcode ' . $code . '.', 'barcode_value' => $code];
    }

    /**
     * FUNCTION: adjustStockByBarcode()
     *
     * PURPOSE:
     * Looks up a product by barcode and applies an atomic stock adjustment.
     *
     * WHY IT IS REQUIRED:
     * Allows USB barcode scan-to-receive or scan-to-adjust inventory workflows.
     *
     * @return array{ok: bool, message: string, product?: array<string, mixed>}
     */
    public function adjustStockByBarcode(
        string $barcodeValue,
        int $quantityDelta,
        string $movementType,
        int $actorUserId,
        string $notes = ''
    ): array {
        $product = $this->findProductByBarcode($barcodeValue);
        if ($product === null) {
            return ['ok' => false, 'message' => 'No product found matching barcode "' . trim($barcodeValue) . '".'];
        }

        $res = (new InventoryModel())->adjustStock(
            (int) $product['id'],
            $movementType,
            $quantityDelta,
            $actorUserId,
            $notes !== '' ? $notes : ('Barcode scan (' . trim($barcodeValue) . ')'),
            'barcode',
            null
        );

        $res['product'] = $this->findProductByBarcode($barcodeValue);

        return $res;
    }
}
