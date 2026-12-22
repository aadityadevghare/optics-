<?php

/**
 * FILE: 2026-12-21-121500_AddTryOnSnapshotsSupport.php
 *
 * PURPOSE:
 * Adds storage for saved customer 3D Virtual Try-On snapshots
 * (`customer_tryon_snapshots`) and links optional try-on snapshot photos onto
 * `frame_voting_items` (`tryon_image_path`) so friends & family can view how
 * shortlisted frames look on the customer before voting.
 *
 * CONNECTED MODEL:
 * FrameVotingModel.php
 *
 * LOCATION:
 * app/Database/Migrations/
 */

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Migration adding Virtual Try-On snapshot support for Family Frame Voting.
 */
class AddTryOnSnapshotsSupport extends Migration
{
    /**
     * FUNCTION: up()
     *
     * PURPOSE:
     * Creates `customer_tryon_snapshots` and adds `tryon_image_path` to `frame_voting_items`.
     *
     * WHY IT IS REQUIRED:
     * Enables saving Virtual Try-On photos securely and attaching them to Family Frame Voting polls.
     */
    public function up(): void
    {
        $tableAttrs = ($this->db->DBDriver === 'MySQLi') ? ['ENGINE' => 'InnoDB'] : [];

        $this->forge->addField([
            'id'          => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'customer_id' => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'product_id'  => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'image_path'  => ['type' => 'VARCHAR', 'constraint' => 255],
            'created_at'  => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['customer_id', 'product_id']);
        $this->forge->addForeignKey('customer_id', 'customers', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('product_id', 'products', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('customer_tryon_snapshots', true, $tableAttrs);

        if (! $this->db->fieldExists('tryon_image_path', 'frame_voting_items')) {
            $this->forge->addColumn('frame_voting_items', [
                'tryon_image_path' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true, 'after' => 'product_id'],
            ]);
        }
    }

    /**
     * FUNCTION: down()
     *
     * PURPOSE:
     * Reverts try-on snapshot column and table cleanly.
     *
     * WHY IT IS REQUIRED:
     * Supports clean migration rollback.
     */
    public function down(): void
    {
        if ($this->db->fieldExists('tryon_image_path', 'frame_voting_items')) {
            $this->forge->dropColumn('frame_voting_items', 'tryon_image_path');
        }
        $this->forge->dropTable('customer_tryon_snapshots', true);
    }
}
