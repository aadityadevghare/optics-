<?php

/**
 * FILE: CustomerFeaturesPhase8Seeder.php
 *
 * PURPOSE:
 * Idempotently populates sample Digital Frame Passport and Personal Style DNA
 * records for Phase 8 verification in development environments.
 *
 * RESPONSIBILITIES:
 * 1. Seed a verifiable Digital Frame Passport (`OS-PAS-DEMO-1001`) without personal data.
 * 2. Seed an initial Style DNA profile for the dev customer account.
 *
 * CONNECTED MODEL:
 * ProductModel.php, StyleDNAModel.php
 *
 * LOCATION:
 * app/Database/Seeds/
 */

namespace App\Database\Seeds;

use App\Models\StyleDNAModel;
use CodeIgniter\Database\Seeder;

/**
 * Idempotent Phase 8 seeder for Digital Frame Passport and Style DNA.
 */
class CustomerFeaturesPhase8Seeder extends Seeder
{
    /**
     * FUNCTION: run()
     *
     * PURPOSE:
     * Seeds a sample Frame Passport and Style DNA card safely.
     *
     * WHY IT IS REQUIRED:
     * Enables immediate testing of `/passport/OS-PAS-DEMO-1001` and Style DNA.
     */
    public function run(): void
    {
        $now = date('Y-m-d H:i:s');

        $product = $this->db->table('products')->where('sku', 'OS-SP-1001')->get()->getRowArray();
        if ($product && $this->db->table('frame_passports')->where('passport_code', 'OS-PAS-DEMO-1001')->countAllResults() === 0) {
            $this->db->table('frame_passports')->insert([
                'passport_code'       => 'OS-PAS-DEMO-1001',
                'product_id'          => (int) $product['id'],
                'order_id'            => null,
                'customer_id'         => null,
                'serial_number'       => 'SN-OS-1001-8842',
                'purchased_on'        => date('Y-m-d', strtotime('-15 days')),
                'warranty_expires_on' => date('Y-m-d', strtotime('+350 days')),
                'is_authentic'        => 1,
                'created_at'          => $now,
                'updated_at'          => $now,
            ]);
        }

        if (ENVIRONMENT === 'production') {
            return;
        }

        $customer = $this->db->table('customers c')
            ->select('c.id')
            ->join('users u', 'u.id = c.user_id')
            ->where('u.email', 'customer@opticalstop.local')
            ->get()
            ->getRowArray();

        if ($customer && $this->db->table('style_profiles')->where('customer_id', (int) $customer['id'])->countAllResults() === 0) {
            (new StyleDNAModel())->saveProfileAndRecommend((int) $customer['id'], [
                'preferred_shapes'   => ['Rectangle', 'Round'],
                'preferred_colors'   => ['Matte Black', 'Tortoise Brown'],
                'preferred_material' => 'Acetate',
                'budget_max'         => 3500,
                'preferred_style'    => 'Classic Heritage',
                'occasions'          => ['Office & Screen', 'Everyday Casual'],
            ]);
        }
    }
}
