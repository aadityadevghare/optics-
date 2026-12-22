<?php

/**
 * FILE: 2026-12-21-114800_CreateInnovativeCustomerTables.php
 *
 * PURPOSE:
 * Creates database tables for Optical Stop's Phase 8 innovative customer
 * features: Family Frame Voting, Personal Style DNA, and Digital Frame Passports.
 *
 * RESPONSIBILITIES:
 * 1. Create `frame_voting_links`, `frame_voting_items`, and `frame_votes`.
 * 2. Create `style_profiles` for shareable Personal Style DNA cards.
 * 3. Create `frame_passports` for QR-verified Digital Frame Passports.
 *
 * CONNECTED MODEL:
 * FrameVotingModel.php, StyleDNAModel.php, ProductModel.php
 *
 * LOCATION:
 * app/Database/Migrations/
 */

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Phase 8 migration for Family Frame Voting, Style DNA, and Digital Frame Passports.
 */
class CreateInnovativeCustomerTables extends Migration
{
    /**
     * FUNCTION: up()
     *
     * PURPOSE:
     * Creates voting, style profile, and frame passport tables.
     *
     * WHY IT IS REQUIRED:
     * Persists shareable voting polls, Style DNA profiles, and authentic frame identities.
     */
    public function up(): void
    {
        $tableAttrs = ($this->db->DBDriver === 'MySQLi') ? ['ENGINE' => 'InnoDB'] : [];

        // 1. frame_voting_links
        $this->forge->addField([
            'id'          => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'customer_id' => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'share_token' => ['type' => 'VARCHAR', 'constraint' => 40],
            'title'       => ['type' => 'VARCHAR', 'constraint' => 140],
            'expires_at'  => ['type' => 'DATETIME'],
            'is_active'   => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_at'  => ['type' => 'DATETIME', 'null' => true],
            'updated_at'  => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('share_token');
        $this->forge->addKey('customer_id');
        $this->forge->addForeignKey('customer_id', 'customers', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('frame_voting_links', true, $tableAttrs);

        // 2. frame_voting_items
        $this->forge->addField([
            'id'             => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'voting_link_id' => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'product_id'     => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'created_at'     => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['voting_link_id', 'product_id']);
        $this->forge->addForeignKey('voting_link_id', 'frame_voting_links', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('product_id', 'products', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('frame_voting_items', true, $tableAttrs);

        // 3. frame_votes (unique voter_fingerprint_hash per poll blocks duplicate votes)
        $this->forge->addField([
            'id'                     => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'voting_link_id'         => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'product_id'             => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'voter_name'             => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => true],
            'voter_comment'          => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'voter_fingerprint_hash' => ['type' => 'VARCHAR', 'constraint' => 64],
            'created_at'             => ['type' => 'DATETIME'],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['voting_link_id', 'voter_fingerprint_hash']);
        $this->forge->addKey('product_id');
        $this->forge->addForeignKey('voting_link_id', 'frame_voting_links', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('product_id', 'products', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('frame_votes', true, $tableAttrs);

        // 4. style_profiles
        $this->forge->addField([
            'id'                 => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'customer_id'        => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'share_token'        => ['type' => 'VARCHAR', 'constraint' => 40],
            'archetype_name'     => ['type' => 'VARCHAR', 'constraint' => 100],
            'preferred_shapes'   => ['type' => 'VARCHAR', 'constraint' => 180],
            'preferred_colors'   => ['type' => 'VARCHAR', 'constraint' => 180],
            'preferred_material' => ['type' => 'VARCHAR', 'constraint' => 80],
            'budget_max'         => ['type' => 'DECIMAL', 'constraint' => '10,2', 'default' => '3500.00'],
            'preferred_style'    => ['type' => 'VARCHAR', 'constraint' => 80],
            'occasions'          => ['type' => 'VARCHAR', 'constraint' => 180],
            'created_at'         => ['type' => 'DATETIME', 'null' => true],
            'updated_at'         => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('customer_id');
        $this->forge->addUniqueKey('share_token');
        $this->forge->addForeignKey('customer_id', 'customers', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('style_profiles', true, $tableAttrs);

        // 5. frame_passports
        $this->forge->addField([
            'id'                  => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'passport_code'       => ['type' => 'VARCHAR', 'constraint' => 50],
            'product_id'          => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'order_id'            => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'null' => true],
            'customer_id'         => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'null' => true],
            'serial_number'       => ['type' => 'VARCHAR', 'constraint' => 60],
            'purchased_on'        => ['type' => 'DATE', 'null' => true],
            'warranty_expires_on' => ['type' => 'DATE', 'null' => true],
            'is_authentic'        => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_at'          => ['type' => 'DATETIME', 'null' => true],
            'updated_at'          => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('passport_code');
        $this->forge->addKey('product_id');
        $this->forge->addKey('order_id');
        $this->forge->addForeignKey('product_id', 'products', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->createTable('frame_passports', true, $tableAttrs);
    }

    /**
     * FUNCTION: down()
     *
     * PURPOSE:
     * Drops Phase 8 tables in reverse dependency order.
     *
     * WHY IT IS REQUIRED:
     * Supports clean migration rollbacks during development.
     */
    public function down(): void
    {
        $this->forge->dropTable('frame_passports', true);
        $this->forge->dropTable('style_profiles', true);
        $this->forge->dropTable('frame_votes', true);
        $this->forge->dropTable('frame_voting_items', true);
        $this->forge->dropTable('frame_voting_links', true);
    }
}
