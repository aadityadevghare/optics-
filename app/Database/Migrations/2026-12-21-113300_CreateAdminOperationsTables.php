<?php

/**
 * FILE: 2026-12-21-113300_CreateAdminOperationsTables.php
 *
 * PURPOSE:
 * Creates Admin operations tables for barcodes, suppliers, stock purchases,
 * promotional coupons, coupon redemptions, and system settings.
 *
 * RESPONSIBILITIES:
 * 1. Create `product_barcodes` for unique USB barcode lookup & stock ops.
 * 2. Create `suppliers` and `stock_purchases` for supplier procurement tracking.
 * 3. Create `coupons` and `coupon_redemptions` to enforce offer validity and single-use rules.
 * 4. Create `system_settings` for store-wide tax and business configuration.
 *
 * CONNECTED MODEL:
 * BarcodeModel.php, InventoryModel.php, MembershipModel.php
 *
 * LOCATION:
 * app/Database/Migrations/
 */

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Phase 5 migration for barcodes, suppliers, purchases, coupons, and settings.
 */
class CreateAdminOperationsTables extends Migration
{
    /**
     * FUNCTION: up()
     *
     * PURPOSE:
     * Creates `product_barcodes`, `suppliers`, `stock_purchases`, `coupons`,
     * `coupon_redemptions`, and `system_settings`.
     *
     * WHY IT IS REQUIRED:
     * Enables Admin barcode, supplier procurement, offer campaigns, and settings management.
     */
    public function up(): void
    {
        $tableAttrs = ($this->db->DBDriver === 'MySQLi') ? ['ENGINE' => 'InnoDB'] : [];

        // 1. product_barcodes
        $this->forge->addField([
            'id'            => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'product_id'    => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'barcode_value' => ['type' => 'VARCHAR', 'constraint' => 64],
            'barcode_type'  => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'CODE128'],
            'is_primary'    => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_at'    => ['type' => 'DATETIME', 'null' => true],
            'updated_at'    => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('barcode_value');
        $this->forge->addKey('product_id');
        $this->forge->addForeignKey('product_id', 'products', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('product_barcodes', true, $tableAttrs);

        // 2. suppliers
        $this->forge->addField([
            'id'             => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
            'name'           => ['type' => 'VARCHAR', 'constraint' => 140],
            'contact_person' => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
            'phone'          => ['type' => 'VARCHAR', 'constraint' => 25, 'null' => true],
            'email'          => ['type' => 'VARCHAR', 'constraint' => 160, 'null' => true],
            'city'           => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => true],
            'is_active'      => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_at'     => ['type' => 'DATETIME', 'null' => true],
            'updated_at'     => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->createTable('suppliers', true, $tableAttrs);

        // 3. stock_purchases
        $this->forge->addField([
            'id'               => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'purchase_number'  => ['type' => 'VARCHAR', 'constraint' => 40],
            'supplier_id'      => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'product_id'       => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'quantity'         => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'unit_cost'        => ['type' => 'DECIMAL', 'constraint' => '10,2'],
            'total_cost'       => ['type' => 'DECIMAL', 'constraint' => '12,2'],
            'purchased_at'     => ['type' => 'DATETIME'],
            'recorded_by_id'   => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'null' => true],
            'notes'            => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'created_at'       => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('purchase_number');
        $this->forge->addKey('supplier_id');
        $this->forge->addKey('product_id');
        $this->forge->addForeignKey('supplier_id', 'suppliers', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->addForeignKey('product_id', 'products', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('stock_purchases', true, $tableAttrs);

        // 4. coupons
        $this->forge->addField([
            'id'               => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
            'code'             => ['type' => 'VARCHAR', 'constraint' => 40],
            'title'            => ['type' => 'VARCHAR', 'constraint' => 120],
            'discount_type'    => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'percent'],
            'discount_value'   => ['type' => 'DECIMAL', 'constraint' => '10,2'],
            'min_order_amount' => ['type' => 'DECIMAL', 'constraint' => '10,2', 'default' => '0.00'],
            'usage_limit'      => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'default' => 100],
            'times_used'       => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'default' => 0],
            'valid_from'       => ['type' => 'DATE'],
            'valid_until'      => ['type' => 'DATE'],
            'is_active'        => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_at'       => ['type' => 'DATETIME', 'null' => true],
            'updated_at'       => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('code');
        $this->forge->createTable('coupons', true, $tableAttrs);

        // 5. coupon_redemptions
        $this->forge->addField([
            'id'              => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'coupon_id'       => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'customer_id'     => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'order_id'        => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'discount_amount' => ['type' => 'DECIMAL', 'constraint' => '10,2'],
            'created_at'      => ['type' => 'DATETIME'],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['coupon_id', 'customer_id']);
        $this->forge->addForeignKey('coupon_id', 'coupons', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('customer_id', 'customers', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('coupon_redemptions', true, $tableAttrs);

        // 6. system_settings
        $this->forge->addField([
            'id'            => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
            'setting_key'   => ['type' => 'VARCHAR', 'constraint' => 80],
            'setting_value' => ['type' => 'TEXT', 'null' => true],
            'updated_at'    => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('setting_key');
        $this->forge->createTable('system_settings', true, $tableAttrs);
    }

    /**
     * FUNCTION: down()
     *
     * PURPOSE:
     * Drops Admin operations tables in reverse foreign-key order.
     *
     * WHY IT IS REQUIRED:
     * Supports clean migration rollbacks during development.
     */
    public function down(): void
    {
        $this->forge->dropTable('system_settings', true);
        $this->forge->dropTable('coupon_redemptions', true);
        $this->forge->dropTable('coupons', true);
        $this->forge->dropTable('stock_purchases', true);
        $this->forge->dropTable('suppliers', true);
        $this->forge->dropTable('product_barcodes', true);
    }
}
