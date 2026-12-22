<?php

/**
 * FILE: 2026-12-21-114400_CreateBusinessAutomationTables.php
 *
 * PURPOSE:
 * Creates business automation tables for Intelligent Stock Deadlock Detection,
 * Lost-Sales Recovery, and Intelligent Product Recommendations.
 *
 * RESPONSIBILITIES:
 * 1. Create `stock_ageing_rules` for Admin-configurable ageing brackets.
 * 2. Create `stock_ageing_records` for real inventory ageing snapshots.
 * 3. Create `lost_sales_records` for walk-in enquiry recovery analytics.
 * 4. Create `product_recommendations` for preference/budget frame suggestions.
 *
 * CONNECTED MODEL:
 * DeadStockModel.php, LostSalesModel.php
 *
 * LOCATION:
 * app/Database/Migrations/
 */

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Phase 7 migration for stock deadlock detection, lost-sales recovery, and recommendations.
 */
class CreateBusinessAutomationTables extends Migration
{
    /**
     * FUNCTION: up()
     *
     * PURPOSE:
     * Creates `stock_ageing_rules`, `stock_ageing_records`, `lost_sales_records`,
     * and `product_recommendations`.
     *
     * WHY IT IS REQUIRED:
     * Stores configurable thresholds, inventory ageing analyses, and lost-sale recoveries.
     */
    public function up(): void
    {
        $tableAttrs = ($this->db->DBDriver === 'MySQLi') ? ['ENGINE' => 'InnoDB'] : [];

        // 1. stock_ageing_rules
        $this->forge->addField([
            'id'                 => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
            'bracket_name'       => ['type' => 'VARCHAR', 'constraint' => 60],
            'slug'               => ['type' => 'VARCHAR', 'constraint' => 40],
            'min_days'           => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'max_days'           => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true],
            'badge_class'        => ['type' => 'VARCHAR', 'constraint' => 40, 'default' => 'os-badge-navy'],
            'recommended_action' => ['type' => 'VARCHAR', 'constraint' => 255],
            'sort_order'         => ['type' => 'INT', 'constraint' => 5, 'default' => 0],
            'created_at'         => ['type' => 'DATETIME', 'null' => true],
            'updated_at'         => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('slug');
        $this->forge->createTable('stock_ageing_rules', true, $tableAttrs);

        // 2. stock_ageing_records
        $this->forge->addField([
            'id'                => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'product_id'        => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'stock_qty'         => ['type' => 'INT', 'constraint' => 10, 'default' => 0],
            'cost_value'        => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => '0.00'],
            'retail_value'      => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => '0.00'],
            'days_in_inventory' => ['type' => 'INT', 'constraint' => 10, 'default' => 0],
            'last_sold_at'      => ['type' => 'DATETIME', 'null' => true],
            'units_sold'        => ['type' => 'INT', 'constraint' => 10, 'default' => 0],
            'ageing_bracket'    => ['type' => 'VARCHAR', 'constraint' => 60],
            'recommendation'    => ['type' => 'VARCHAR', 'constraint' => 255],
            'analyzed_at'       => ['type' => 'DATETIME'],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('product_id');
        $this->forge->addForeignKey('product_id', 'products', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('stock_ageing_records', true, $tableAttrs);

        // 3. lost_sales_records
        $this->forge->addField([
            'id'                     => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'enquiry_id'             => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'customer_id'            => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'estimated_value'        => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => '0.00'],
            'recovery_status'        => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'pending'],
            'recovered_order_id'     => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'null' => true],
            'recovered_amount'       => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => '0.00'],
            'whatsapp_ready_message' => ['type' => 'TEXT', 'null' => true],
            'recorded_at'            => ['type' => 'DATETIME'],
            'updated_at'             => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('enquiry_id');
        $this->forge->addKey('recovery_status');
        $this->forge->addForeignKey('enquiry_id', 'customer_enquiries', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('customer_id', 'customers', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('lost_sales_records', true, $tableAttrs);

        // 4. product_recommendations
        $this->forge->addField([
            'id'          => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'customer_id' => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'product_id'  => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'reason'      => ['type' => 'VARCHAR', 'constraint' => 160],
            'score'       => ['type' => 'INT', 'constraint' => 5, 'default' => 0],
            'created_at'  => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['customer_id', 'product_id']);
        $this->forge->addForeignKey('customer_id', 'customers', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('product_id', 'products', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('product_recommendations', true, $tableAttrs);
    }

    /**
     * FUNCTION: down()
     *
     * PURPOSE:
     * Drops Phase 7 automation tables safely.
     *
     * WHY IT IS REQUIRED:
     * Supports clean migration rollbacks during development.
     */
    public function down(): void
    {
        $this->forge->dropTable('product_recommendations', true);
        $this->forge->dropTable('lost_sales_records', true);
        $this->forge->dropTable('stock_ageing_records', true);
        $this->forge->dropTable('stock_ageing_rules', true);
    }
}
