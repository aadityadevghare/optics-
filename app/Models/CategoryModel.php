<?php

/**
 * FILE: CategoryModel.php
 *
 * PURPOSE:
 * Handles optical product category queries (`categories`) including active
 * category listings and active product counts per category.
 *
 * RESPONSIBILITIES:
 * 1. Fetch active optical categories sorted by display order.
 * 2. Compute active product totals per category for storefront navigation and filters.
 *
 * CONNECTED MODEL:
 * ProductModel.php
 *
 * LOCATION:
 * app/Models/
 */

namespace App\Models;

use CodeIgniter\Model;

/**
 * Optical category model.
 */
class CategoryModel extends Model
{
    protected $table            = 'categories';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = true;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'name',
        'slug',
        'description',
        'display_order',
        'is_active',
    ];

    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
    protected $deletedField  = 'deleted_at';

    /**
     * FUNCTION: getActiveWithProductCounts()
     *
     * PURPOSE:
     * Retrieves all active categories together with the count of active products.
     *
     * WHY IT IS REQUIRED:
     * Powers the homepage category showcase and shop filter sidebar cleanly.
     *
     * @return list<array<string, mixed>>
     */
    public function getActiveWithProductCounts(): array
    {
        return $this->db->table('categories c')
            ->select('c.*, COUNT(p.id) AS product_count')
            ->join('products p', 'p.category_id = c.id AND p.is_active = 1 AND p.deleted_at IS NULL', 'left')
            ->where('c.is_active', 1)
            ->where('c.deleted_at IS NULL', null, false)
            ->groupBy('c.id')
            ->orderBy('c.display_order', 'ASC')
            ->orderBy('c.name', 'ASC')
            ->get()
            ->getResultArray();
    }
}
