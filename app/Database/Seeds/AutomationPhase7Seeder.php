<?php

/**
 * FILE: AutomationPhase7Seeder.php
 *
 * PURPOSE:
 * Idempotently populates configurable stock-ageing bracket rules (`stock_ageing_rules`)
 * and realistic ageing inventory samples for testing the Stock Deadlock Detector.
 *
 * RESPONSIBILITIES:
 * 1. Seed the 5 configurable stock-ageing brackets (Fresh through Critical Dead Stock).
 * 2. Seed 2 slow/aged sample products in non-production environments with historical
 *    `last_purchased_at` dates so Deadlock Detector insights reflect real aged stock.
 *
 * CONNECTED MODEL:
 * DeadStockModel.php, LostSalesModel.php
 *
 * LOCATION:
 * app/Database/Seeds/
 */

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

/**
 * Idempotent Phase 7 seeder for stock ageing rules and aged inventory samples.
 */
class AutomationPhase7Seeder extends Seeder
{
    /**
     * FUNCTION: run()
     *
     * PURPOSE:
     * Seeds configurable ageing rules and dev ageing stock records safely.
     *
     * WHY IT IS REQUIRED:
     * Enables immediate testing of Deadlock Detector brackets and recommendations.
     */
    public function run(): void
    {
        $now = date('Y-m-d H:i:s');

        $rules = [
            [
                'bracket_name'       => 'Fresh Stock',
                'slug'               => 'fresh',
                'min_days'           => 0,
                'max_days'           => 30,
                'badge_class'        => 'os-badge-success',
                'recommended_action' => 'Monitor sell-through normally; keep standard display placement.',
                'sort_order'         => 1,
            ],
            [
                'bracket_name'       => 'Normal Stock',
                'slug'               => 'normal',
                'min_days'           => 31,
                'max_days'           => 60,
                'badge_class'        => 'os-badge-teal',
                'recommended_action' => 'Feature in store tray and recommend during routine styling.',
                'sort_order'         => 2,
            ],
            [
                'bracket_name'       => 'Slow Moving',
                'slug'               => 'slow_moving',
                'min_days'           => 61,
                'max_days'           => 90,
                'badge_class'        => 'os-badge-amber',
                'recommended_action' => 'Bundle with anti-glare lenses or highlight with a modest promotional offer.',
                'sort_order'         => 3,
            ],
            [
                'bracket_name'       => 'Dead Stock Risk',
                'slug'               => 'dead_stock_risk',
                'min_days'           => 91,
                'max_days'           => 180,
                'badge_class'        => 'os-badge-amber',
                'recommended_action' => 'Apply 15–20% promotional discount, halt reorders, and pitch to walk-in enquiries.',
                'sort_order'         => 4,
            ],
            [
                'bracket_name'       => 'Critical Dead Stock',
                'slug'               => 'critical_dead_stock',
                'min_days'           => 181,
                'max_days'           => null,
                'badge_class'        => 'os-badge-danger',
                'recommended_action' => 'Run clearance bundle offer (25%+ discount) and consider discontinuing SKU.',
                'sort_order'         => 5,
            ],
        ];

        foreach ($rules as $rule) {
            $exists = $this->db->table('stock_ageing_rules')->where('slug', $rule['slug'])->countAllResults();
            if ($exists === 0) {
                $rule['created_at'] = $now;
                $rule['updated_at'] = $now;
                $this->db->table('stock_ageing_rules')->insert($rule);
            }
        }

        if (ENVIRONMENT === 'production') {
            return;
        }

        $catRow   = $this->db->table('categories')->where('slug', 'spectacles')->get()->getRowArray();
        $brandRow = $this->db->table('brands')->orderBy('id', 'ASC')->get()->getRowArray();
        if (! $catRow || ! $brandRow) {
            return;
        }

        $agedItems = [
            [
                'sku'           => 'OS-SP-1091',
                'name'          => 'Vintage Brass Square Frame',
                'slug'          => 'vintage-brass-square-frame',
                'shape'         => 'Square',
                'material'      => 'Stainless Steel',
                'color'         => 'Antique Brass',
                'cost_price'    => 1800.00,
                'mrp'           => 3990.00,
                'selling_price' => 3290.00,
                'stock'         => 14,
                'days_ago'      => 195,
                'img'           => 'assets/images/products/rect-obsidian-front.jpg',
            ],
            [
                'sku'           => 'OS-SP-1092',
                'name'          => 'Nordic Amber Half-Rim Frame',
                'slug'          => 'nordic-amber-half-rim-frame',
                'shape'         => 'Rectangle',
                'material'      => 'Acetate',
                'color'         => 'Amber Tortoise',
                'cost_price'    => 1500.00,
                'mrp'           => 3490.00,
                'selling_price' => 2890.00,
                'stock'         => 12,
                'days_ago'      => 135,
                'img'           => 'assets/images/products/round-tortoise-front.jpg',
            ],
        ];

        foreach ($agedItems as $item) {
            $existing = $this->db->table('products')->where('sku', $item['sku'])->get()->getRowArray();
            if ($existing) {
                $this->db->table('product_images')
                    ->where('product_id', (int) $existing['id'])
                    ->like('image_path', '-front.svg', 'before')
                    ->update(['image_path' => $item['img'], 'updated_at' => $now]);

                continue;
            }

            $purchaseDate = date('Y-m-d H:i:s', strtotime('-' . $item['days_ago'] . ' days'));
            $this->db->table('products')->insert([
                'category_id'       => (int) $catRow['id'],
                'brand_id'          => (int) $brandRow['id'],
                'sku'               => $item['sku'],
                'name'              => $item['name'],
                'slug'              => $item['slug'],
                'short_description' => 'Classic optical frame monitored for inventory ageing.',
                'description'       => 'Balanced metal and acetate styling from our seasonal optical collection.',
                'frame_shape'       => $item['shape'],
                'frame_material'    => $item['material'],
                'frame_color'       => $item['color'],
                'frame_size'        => 'Medium',
                'lens_width_mm'     => 52,
                'bridge_width_mm'   => 18,
                'temple_length_mm'  => 140,
                'rim_type'          => 'Full-Rim',
                'gender'            => 'unisex',
                'age_group'         => 'adults',
                'cost_price'        => $item['cost_price'],
                'mrp'               => $item['mrp'],
                'selling_price'     => $item['selling_price'],
                'discount_percent'  => 15,
                'warranty_months'   => 12,
                'is_featured'       => 0,
                'is_best_seller'    => 0,
                'is_new_arrival'    => 0,
                'is_active'         => 1,
                'units_sold'        => 0,
                'created_at'        => $purchaseDate,
                'updated_at'        => $now,
            ]);
            $pid = (int) $this->db->insertID();

            $this->db->table('product_stock')->insert([
                'product_id'        => $pid,
                'quantity_on_hand'  => $item['stock'],
                'reorder_level'     => 4,
                'last_purchased_at' => $purchaseDate,
                'last_sold_at'      => null,
                'created_at'        => $purchaseDate,
                'updated_at'        => $now,
            ]);

            $this->db->table('product_images')->insert([
                'product_id'  => $pid,
                'image_path'  => $item['img'],
                'angle_label' => 'Front View',
                'is_primary'  => 1,
                'sort_order'  => 1,
                'created_at'  => $now,
                'updated_at'  => $now,
            ]);

            $this->db->table('product_barcodes')->insert([
                'product_id'    => $pid,
                'barcode_value' => 'OS890' . str_pad((string) $pid, 7, '0', STR_PAD_LEFT),
                'barcode_type'  => 'CODE128',
                'is_primary'    => 1,
                'created_at'    => $now,
                'updated_at'    => $now,
            ]);
        }
    }
}
