<?php

/**
 * FILE: AdminPhase5Seeder.php
 *
 * PURPOSE:
 * Idempotently populates initial product barcodes, optical suppliers,
 * promotional coupons, and default store system settings.
 *
 * RESPONSIBILITIES:
 * 1. Generate primary barcodes for all seeded catalog products lacking one.
 * 2. Seed optical frame suppliers and active promotional coupons.
 * 3. Seed baseline `system_settings` (store info and tax rate).
 *
 * CONNECTED MODEL:
 * BarcodeModel.php, InventoryModel.php, MembershipModel.php
 *
 * LOCATION:
 * app/Database/Seeds/
 */

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

/**
 * Idempotent Phase 5 seeder for barcodes, suppliers, coupons, and settings.
 */
class AdminPhase5Seeder extends Seeder
{
    /**
     * FUNCTION: run()
     *
     * PURPOSE:
     * Seeds Admin operations reference data safely.
     *
     * WHY IT IS REQUIRED:
     * Enables immediate barcode lookup, supplier procurement, and coupon testing.
     */
    public function run(): void
    {
        $now = date('Y-m-d H:i:s');

        // 1. Primary barcodes for seeded products
        $products = $this->db->table('products')->select('id')->orderBy('id', 'ASC')->get()->getResultArray();
        foreach ($products as $prod) {
            $pid    = (int) $prod['id'];
            $exists = $this->db->table('product_barcodes')->where('product_id', $pid)->countAllResults();
            if ($exists === 0) {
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

        // 2. Suppliers
        $suppliers = [
            ['name' => 'LuxCraft Eyewear Distributors', 'contact_person' => 'Vikram Mehta', 'phone' => '9820011223', 'email' => 'orders@luxcraft.example', 'city' => 'Mumbai'],
            ['name' => 'VisionLine Titanium & Lenses', 'contact_person' => 'Sneha Rao', 'phone' => '9845099887', 'email' => 'supply@visionline.example', 'city' => 'Bengaluru'],
        ];
        foreach ($suppliers as $sup) {
            $exists = $this->db->table('suppliers')->where('name', $sup['name'])->countAllResults();
            if ($exists === 0) {
                $sup['is_active']  = 1;
                $sup['created_at'] = $now;
                $sup['updated_at'] = $now;
                $this->db->table('suppliers')->insert($sup);
            }
        }

        // 3. Coupons
        $coupons = [
            [
                'code'             => 'OPTICAL10',
                'title'            => 'Storewide 10% Optical Welcome Offer',
                'discount_type'    => 'percent',
                'discount_value'   => 10.00,
                'min_order_amount' => 1000.00,
                'usage_limit'      => 200,
                'valid_from'       => date('Y-m-d', strtotime('-7 days')),
                'valid_until'      => date('Y-m-d', strtotime('+180 days')),
            ],
            [
                'code'             => 'FRAME300',
                'title'            => 'Flat ₹300 Off Premium Frames',
                'discount_type'    => 'fixed',
                'discount_value'   => 300.00,
                'min_order_amount' => 2000.00,
                'usage_limit'      => 100,
                'valid_from'       => date('Y-m-d', strtotime('-7 days')),
                'valid_until'      => date('Y-m-d', strtotime('+90 days')),
            ],
        ];
        foreach ($coupons as $c) {
            $exists = $this->db->table('coupons')->where('code', $c['code'])->countAllResults();
            if ($exists === 0) {
                $c['times_used'] = 0;
                $c['is_active']  = 1;
                $c['created_at'] = $now;
                $c['updated_at'] = $now;
                $this->db->table('coupons')->insert($c);
            }
        }

        // 4. System Settings
        $settings = [
            'store_name'          => 'Optical Stop Retail Studio',
            'store_phone'         => '+91 80 4123 8900',
            'store_address'       => '100 Feet Road, Indiranagar, Bengaluru',
            'store_hours'         => '10:00 AM - 8:30 PM (Mon - Sun)',
            'default_gst_percent' => '12',
        ];
        foreach ($settings as $key => $val) {
            $exists = $this->db->table('system_settings')->where('setting_key', $key)->countAllResults();
            if ($exists === 0) {
                $this->db->table('system_settings')->insert([
                    'setting_key'   => $key,
                    'setting_value' => $val,
                    'updated_at'    => $now,
                ]);
            }
        }
    }
}
