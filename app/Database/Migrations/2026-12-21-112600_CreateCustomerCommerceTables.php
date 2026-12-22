<?php

/**
 * FILE: 2026-12-21-112600_CreateCustomerCommerceTables.php
 *
 * PURPOSE:
 * Creates normalized Customer e-commerce, prescription, notification, cart,
 * order, invoice, payment, and stock movement tables in `optical_stop_db`.
 *
 * RESPONSIBILITIES:
 * 1. Create `customer_addresses`, `customer_prescriptions`, `customer_notifications`, `wishlists`.
 * 2. Create `carts`, `cart_items`, `orders`, `order_items`, `invoices`, `payments`.
 * 3. Create `stock_movements` for immutable inventory audit trails on order placement.
 *
 * CONNECTED MODEL:
 * CustomerModel.php, OrderModel.php, InvoiceModel.php
 *
 * LOCATION:
 * app/Database/Migrations/
 */

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Phase 4 migration for customer commerce, prescriptions, and invoicing.
 */
class CreateCustomerCommerceTables extends Migration
{
    /**
     * FUNCTION: up()
     *
     * PURPOSE:
     * Creates all customer commerce, prescription, and order tables.
     *
     * WHY IT IS REQUIRED:
     * Supports cart, checkout, invoicing, prescriptions, wishlists, and stock tracking.
     */
    public function up(): void
    {
        $tableAttrs = ($this->db->DBDriver === 'MySQLi') ? ['ENGINE' => 'InnoDB'] : [];

        // 1. customer_addresses
        $this->forge->addField([
            'id'           => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'customer_id'  => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'label'        => ['type' => 'VARCHAR', 'constraint' => 50, 'default' => 'Home'],
            'recipient_name' => ['type' => 'VARCHAR', 'constraint' => 120],
            'phone'        => ['type' => 'VARCHAR', 'constraint' => 20],
            'address_line1' => ['type' => 'VARCHAR', 'constraint' => 255],
            'address_line2' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'city'         => ['type' => 'VARCHAR', 'constraint' => 80],
            'state'        => ['type' => 'VARCHAR', 'constraint' => 80],
            'postal_code'  => ['type' => 'VARCHAR', 'constraint' => 20],
            'is_default'   => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'created_at'   => ['type' => 'DATETIME', 'null' => true],
            'updated_at'   => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('customer_id');
        $this->forge->addForeignKey('customer_id', 'customers', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('customer_addresses', true, $tableAttrs);

        // 2. customer_prescriptions
        $this->forge->addField([
            'id'               => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'customer_id'      => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'patient_name'     => ['type' => 'VARCHAR', 'constraint' => 120],
            'prescription_type' => ['type' => 'VARCHAR', 'constraint' => 40, 'default' => 'Single Vision'],
            'right_sph'        => ['type' => 'VARCHAR', 'constraint' => 15, 'null' => true],
            'right_cyl'        => ['type' => 'VARCHAR', 'constraint' => 15, 'null' => true],
            'right_axis'       => ['type' => 'VARCHAR', 'constraint' => 15, 'null' => true],
            'right_add'        => ['type' => 'VARCHAR', 'constraint' => 15, 'null' => true],
            'left_sph'         => ['type' => 'VARCHAR', 'constraint' => 15, 'null' => true],
            'left_cyl'         => ['type' => 'VARCHAR', 'constraint' => 15, 'null' => true],
            'left_axis'        => ['type' => 'VARCHAR', 'constraint' => 15, 'null' => true],
            'left_add'         => ['type' => 'VARCHAR', 'constraint' => 15, 'null' => true],
            'pd_mm'            => ['type' => 'VARCHAR', 'constraint' => 15, 'null' => true],
            'prescribed_by'    => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
            'prescribed_date'  => ['type' => 'DATE', 'null' => true],
            'expiry_date'      => ['type' => 'DATE', 'null' => true],
            'document_path'    => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'document_original_name' => ['type' => 'VARCHAR', 'constraint' => 180, 'null' => true],
            'notes'            => ['type' => 'TEXT', 'null' => true],
            'created_at'       => ['type' => 'DATETIME', 'null' => true],
            'updated_at'       => ['type' => 'DATETIME', 'null' => true],
            'deleted_at'       => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('customer_id');
        $this->forge->addForeignKey('customer_id', 'customers', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('customer_prescriptions', true, $tableAttrs);

        // 3. customer_notifications
        $this->forge->addField([
            'id'          => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'customer_id' => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'title'       => ['type' => 'VARCHAR', 'constraint' => 140],
            'message'     => ['type' => 'TEXT'],
            'category'    => ['type' => 'VARCHAR', 'constraint' => 40, 'default' => 'general'],
            'is_read'     => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'created_at'  => ['type' => 'DATETIME', 'null' => true],
            'updated_at'  => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['customer_id', 'is_read']);
        $this->forge->addForeignKey('customer_id', 'customers', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('customer_notifications', true, $tableAttrs);

        // 4. wishlists
        $this->forge->addField([
            'id'          => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'customer_id' => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'product_id'  => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'created_at'  => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['customer_id', 'product_id']);
        $this->forge->addForeignKey('customer_id', 'customers', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('product_id', 'products', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('wishlists', true, $tableAttrs);

        // 5. carts
        $this->forge->addField([
            'id'          => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'customer_id' => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'created_at'  => ['type' => 'DATETIME', 'null' => true],
            'updated_at'  => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('customer_id');
        $this->forge->addForeignKey('customer_id', 'customers', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('carts', true, $tableAttrs);

        // 6. cart_items
        $this->forge->addField([
            'id'           => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'cart_id'      => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'product_id'   => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'quantity'     => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'default' => 1],
            'lens_option'  => ['type' => 'VARCHAR', 'constraint' => 40, 'default' => 'frame_only'],
            'created_at'   => ['type' => 'DATETIME', 'null' => true],
            'updated_at'   => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['cart_id', 'product_id', 'lens_option']);
        $this->forge->addForeignKey('cart_id', 'carts', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('product_id', 'products', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('cart_items', true, $tableAttrs);

        // 7. orders
        $this->forge->addField([
            'id'                    => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'order_number'          => ['type' => 'VARCHAR', 'constraint' => 40],
            'customer_id'           => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'staff_user_id'         => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'null' => true],
            'order_channel'         => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'online'],
            'order_status'          => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'pending'],
            'payment_status'        => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'pending'],
            'payment_method'        => ['type' => 'VARCHAR', 'constraint' => 40, 'default' => 'pay_at_store'],
            'fulfillment_type'      => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'delivery'],
            'shipping_address_text' => ['type' => 'TEXT', 'null' => true],
            'prescription_id'       => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'null' => true],
            'subtotal'              => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => '0.00'],
            'member_discount'       => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => '0.00'],
            'points_redeemed'       => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'default' => 0],
            'points_discount'       => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => '0.00'],
            'tax_amount'            => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => '0.00'],
            'grand_total'           => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => '0.00'],
            'points_earned'         => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'default' => 0],
            'notes'                 => ['type' => 'TEXT', 'null' => true],
            'created_at'            => ['type' => 'DATETIME', 'null' => true],
            'updated_at'            => ['type' => 'DATETIME', 'null' => true],
            'deleted_at'            => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('order_number');
        $this->forge->addKey('customer_id');
        $this->forge->addKey('order_status');
        $this->forge->addForeignKey('customer_id', 'customers', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->createTable('orders', true, $tableAttrs);

        // 8. order_items
        $this->forge->addField([
            'id'                => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'order_id'          => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'product_id'        => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'product_name'      => ['type' => 'VARCHAR', 'constraint' => 160],
            'sku'               => ['type' => 'VARCHAR', 'constraint' => 50],
            'lens_option'       => ['type' => 'VARCHAR', 'constraint' => 40, 'default' => 'frame_only'],
            'lens_addon_price'  => ['type' => 'DECIMAL', 'constraint' => '10,2', 'default' => '0.00'],
            'unit_price'        => ['type' => 'DECIMAL', 'constraint' => '10,2', 'default' => '0.00'],
            'quantity'          => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'line_total'        => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => '0.00'],
            'created_at'        => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('order_id');
        $this->forge->addForeignKey('order_id', 'orders', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('product_id', 'products', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->createTable('order_items', true, $tableAttrs);

        // 9. invoices
        $this->forge->addField([
            'id'              => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'invoice_number'  => ['type' => 'VARCHAR', 'constraint' => 40],
            'order_id'        => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'customer_id'     => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'subtotal'        => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => '0.00'],
            'discount_total'  => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => '0.00'],
            'tax_rate_percent' => ['type' => 'DECIMAL', 'constraint' => '5,2', 'default' => '12.00'],
            'tax_amount'      => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => '0.00'],
            'grand_total'     => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => '0.00'],
            'issued_at'       => ['type' => 'DATETIME'],
            'created_at'      => ['type' => 'DATETIME', 'null' => true],
            'updated_at'      => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('invoice_number');
        $this->forge->addUniqueKey('order_id');
        $this->forge->addKey('customer_id');
        $this->forge->addForeignKey('order_id', 'orders', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('customer_id', 'customers', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->createTable('invoices', true, $tableAttrs);

        // 10. payments
        $this->forge->addField([
            'id'             => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'order_id'       => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'customer_id'    => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'amount'         => ['type' => 'DECIMAL', 'constraint' => '12,2'],
            'payment_method' => ['type' => 'VARCHAR', 'constraint' => 40],
            'status'         => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'pending'],
            'reference_code' => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => true],
            'paid_at'        => ['type' => 'DATETIME', 'null' => true],
            'created_at'     => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('order_id');
        $this->forge->addForeignKey('order_id', 'orders', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('customer_id', 'customers', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->createTable('payments', true, $tableAttrs);

        // 11. stock_movements
        $this->forge->addField([
            'id'             => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'product_id'     => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'movement_type'  => ['type' => 'VARCHAR', 'constraint' => 40],
            'quantity_delta' => ['type' => 'INT', 'constraint' => 10],
            'balance_after'  => ['type' => 'INT', 'constraint' => 10],
            'reference_type' => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true],
            'reference_id'   => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'null' => true],
            'actor_user_id'  => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'null' => true],
            'notes'          => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'created_at'     => ['type' => 'DATETIME'],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('product_id');
        $this->forge->addForeignKey('product_id', 'products', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('stock_movements', true, $tableAttrs);
    }

    /**
     * FUNCTION: down()
     *
     * PURPOSE:
     * Drops customer commerce tables in reverse dependency order.
     *
     * WHY IT IS REQUIRED:
     * Supports clean migration rollbacks during development.
     */
    public function down(): void
    {
        $this->forge->dropTable('stock_movements', true);
        $this->forge->dropTable('payments', true);
        $this->forge->dropTable('invoices', true);
        $this->forge->dropTable('order_items', true);
        $this->forge->dropTable('orders', true);
        $this->forge->dropTable('cart_items', true);
        $this->forge->dropTable('carts', true);
        $this->forge->dropTable('wishlists', true);
        $this->forge->dropTable('customer_notifications', true);
        $this->forge->dropTable('customer_prescriptions', true);
        $this->forge->dropTable('customer_addresses', true);
    }
}
