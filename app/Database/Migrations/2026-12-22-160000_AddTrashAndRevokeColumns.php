<?php

/**
 * FILE: 2026-12-22-160000_AddTrashAndRevokeColumns.php
 *
 * PURPOSE:
 * Adds `is_active` to `product_barcodes` (allowing instant barcode revocation)
 * and `deleted_at` to `coupons` (supporting soft-delete & Trash Bin restore).
 *
 * LOCATION:
 * app/Database/Migrations/
 */

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Migration for coupon soft-deletes and barcode active revocation flags.
 */
class AddTrashAndRevokeColumns extends Migration
{
    public function up(): void
    {
        if (! $this->db->fieldExists('is_active', 'product_barcodes')) {
            $this->forge->addColumn('product_barcodes', [
                'is_active' => [
                    'type'       => 'TINYINT',
                    'constraint' => 1,
                    'default'    => 1,
                    'after'      => 'is_primary',
                ],
            ]);
        }

        if (! $this->db->fieldExists('deleted_at', 'coupons')) {
            $this->forge->addColumn('coupons', [
                'deleted_at' => [
                    'type'  => 'DATETIME',
                    'null'  => true,
                    'after' => 'updated_at',
                ],
            ]);
        }
    }

    public function down(): void
    {
        if ($this->db->fieldExists('is_active', 'product_barcodes')) {
            $this->forge->dropColumn('product_barcodes', 'is_active');
        }

        if ($this->db->fieldExists('deleted_at', 'coupons')) {
            $this->forge->dropColumn('coupons', 'deleted_at');
        }
    }
}
