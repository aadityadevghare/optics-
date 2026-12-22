<?php

/**
 * FILE: 2026-12-21-112200_CreateCatalogTables.php
 *
 * PURPOSE:
 * Creates normalized catalog and stock foundation tables (`categories`, `brands`,
 * `products`, `product_images`, `product_stock`) for Optical Stop.
 *
 * RESPONSIBILITIES:
 * 1. Store optical product categories and brands with soft-delete support.
 * 2. Store detailed frame/lens attributes (shape, material, dimensions, pricing).
 * 3. Store multi-angle product images and live inventory counts (`product_stock`).
 *
 * CONNECTED MODEL:
 * CategoryModel.php, ProductModel.php
 *
 * LOCATION:
 * app/Database/Migrations/
 */

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Phase 3 migration for optical product catalog and stock tables.
 */
class CreateCatalogTables extends Migration
{
    /**
     * FUNCTION: up()
     *
     * PURPOSE:
     * Creates `categories`, `brands`, `products`, `product_images`, and `product_stock`.
     *
     * WHY IT IS REQUIRED:
     * Enables real database-backed optical catalog browsing, filtering, and availability.
     */
    public function up(): void
    {
        $tableAttrs = ($this->db->DBDriver === 'MySQLi') ? ['ENGINE' => 'InnoDB'] : [];

        // 1. categories
        $this->forge->addField([
            'id'            => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
            'name'          => ['type' => 'VARCHAR', 'constraint' => 80],
            'slug'          => ['type' => 'VARCHAR', 'constraint' => 80],
            'description'   => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'display_order' => ['type' => 'INT', 'constraint' => 5, 'default' => 0],
            'is_active'     => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_at'    => ['type' => 'DATETIME', 'null' => true],
            'updated_at'    => ['type' => 'DATETIME', 'null' => true],
            'deleted_at'    => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('slug');
        $this->forge->createTable('categories', true, $tableAttrs);

        // 2. brands
        $this->forge->addField([
            'id'          => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
            'name'        => ['type' => 'VARCHAR', 'constraint' => 80],
            'slug'        => ['type' => 'VARCHAR', 'constraint' => 80],
            'country'     => ['type' => 'VARCHAR', 'constraint' => 60, 'null' => true],
            'description' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'is_active'   => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_at'  => ['type' => 'DATETIME', 'null' => true],
            'updated_at'  => ['type' => 'DATETIME', 'null' => true],
            'deleted_at'  => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('slug');
        $this->forge->createTable('brands', true, $tableAttrs);

        // 3. products
        $this->forge->addField([
            'id'                => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'category_id'       => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'brand_id'          => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'sku'               => ['type' => 'VARCHAR', 'constraint' => 50],
            'name'              => ['type' => 'VARCHAR', 'constraint' => 160],
            'slug'              => ['type' => 'VARCHAR', 'constraint' => 180],
            'short_description' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'description'       => ['type' => 'TEXT', 'null' => true],
            'frame_shape'       => ['type' => 'VARCHAR', 'constraint' => 50, 'default' => 'Rectangle'],
            'frame_material'    => ['type' => 'VARCHAR', 'constraint' => 60, 'default' => 'Acetate'],
            'frame_color'       => ['type' => 'VARCHAR', 'constraint' => 50, 'default' => 'Matte Black'],
            'frame_size'        => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'Medium'],
            'lens_width_mm'     => ['type' => 'SMALLINT', 'constraint' => 5, 'unsigned' => true, 'null' => true],
            'bridge_width_mm'   => ['type' => 'SMALLINT', 'constraint' => 5, 'unsigned' => true, 'null' => true],
            'temple_length_mm'  => ['type' => 'SMALLINT', 'constraint' => 5, 'unsigned' => true, 'null' => true],
            'rim_type'          => ['type' => 'VARCHAR', 'constraint' => 40, 'default' => 'Full-Rim'],
            'gender'            => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'unisex'],
            'age_group'         => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'adults'],
            'cost_price'        => ['type' => 'DECIMAL', 'constraint' => '10,2', 'default' => '0.00'],
            'mrp'               => ['type' => 'DECIMAL', 'constraint' => '10,2', 'default' => '0.00'],
            'selling_price'     => ['type' => 'DECIMAL', 'constraint' => '10,2', 'default' => '0.00'],
            'discount_percent'  => ['type' => 'TINYINT', 'constraint' => 3, 'unsigned' => true, 'default' => 0],
            'warranty_months'   => ['type' => 'SMALLINT', 'constraint' => 5, 'unsigned' => true, 'default' => 12],
            'is_featured'       => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'is_best_seller'    => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'is_new_arrival'    => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'is_active'         => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'units_sold'        => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'default' => 0],
            'created_at'        => ['type' => 'DATETIME', 'null' => true],
            'updated_at'        => ['type' => 'DATETIME', 'null' => true],
            'deleted_at'        => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('sku');
        $this->forge->addUniqueKey('slug');
        $this->forge->addKey('category_id');
        $this->forge->addKey('brand_id');
        $this->forge->addKey('frame_shape');
        $this->forge->addKey('frame_material');
        $this->forge->addKey('gender');
        $this->forge->addKey('selling_price');
        $this->forge->addForeignKey('category_id', 'categories', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->addForeignKey('brand_id', 'brands', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->createTable('products', true, $tableAttrs);

        // 4. product_images
        $this->forge->addField([
            'id'          => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'product_id'  => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'image_path'  => ['type' => 'VARCHAR', 'constraint' => 255],
            'angle_label' => ['type' => 'VARCHAR', 'constraint' => 40, 'default' => 'front'],
            'is_primary'  => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'sort_order'  => ['type' => 'INT', 'constraint' => 5, 'default' => 0],
            'created_at'  => ['type' => 'DATETIME', 'null' => true],
            'updated_at'  => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('product_id');
        $this->forge->addForeignKey('product_id', 'products', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('product_images', true, $tableAttrs);

        // 5. product_stock
        $this->forge->addField([
            'id'                => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'product_id'        => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'quantity_on_hand'  => ['type' => 'INT', 'constraint' => 10, 'default' => 0],
            'reorder_level'     => ['type' => 'INT', 'constraint' => 10, 'default' => 5],
            'last_purchased_at' => ['type' => 'DATETIME', 'null' => true],
            'last_sold_at'      => ['type' => 'DATETIME', 'null' => true],
            'created_at'        => ['type' => 'DATETIME', 'null' => true],
            'updated_at'        => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('product_id');
        $this->forge->addForeignKey('product_id', 'products', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('product_stock', true, $tableAttrs);
    }

    /**
     * FUNCTION: down()
     *
     * PURPOSE:
     * Drops catalog tables safely in reverse foreign-key order.
     *
     * WHY IT IS REQUIRED:
     * Enables clean migration rollbacks during development.
     */
    public function down(): void
    {
        $this->forge->dropTable('product_stock', true);
        $this->forge->dropTable('product_images', true);
        $this->forge->dropTable('products', true);
        $this->forge->dropTable('brands', true);
        $this->forge->dropTable('categories', true);
    }
}
