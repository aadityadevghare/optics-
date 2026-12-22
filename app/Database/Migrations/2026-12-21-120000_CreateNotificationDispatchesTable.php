<?php

/**
 * FILE: 2026-12-21-120000_CreateNotificationDispatchesTable.php
 *
 * PURPOSE:
 * Creates the `notification_dispatches` table supporting Admin-controlled
 * multi-channel (Web, Email, WhatsApp) notification generation and manual or
 * automatic post-purchase dispatch workflows.
 *
 * RESPONSIBILITIES:
 * 1. Track post-purchase notification drafts queued after checkout / POS billing.
 * 2. Track per-channel delivery outcomes (`web_status`, `email_status`, `whatsapp_status`).
 * 3. Persist one-click `whatsapp_url` (`wa.me`) and `mailto_url` links when external gateways are standby.
 *
 * CONNECTED MODEL:
 * NotificationDispatchModel.php
 *
 * LOCATION:
 * app/Database/Migrations/
 */

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Migration for multi-channel notification dispatches.
 */
class CreateNotificationDispatchesTable extends Migration
{
    /**
     * FUNCTION: up()
     *
     * PURPOSE:
     * Creates `notification_dispatches` with customer, order, and Admin links.
     *
     * WHY IT IS REQUIRED:
     * Enables manual Admin review & dispatch of post-purchase and promotional notifications across Web, Email, and WhatsApp.
     */
    public function up(): void
    {
        $tableAttrs = ($this->db->DBDriver === 'MySQLi') ? ['ENGINE' => 'InnoDB'] : [];

        $this->forge->addField([
            'id'              => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'customer_id'     => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'order_id'        => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'null' => true],
            'category'        => ['type' => 'VARCHAR', 'constraint' => 40, 'default' => 'order'],
            'title'           => ['type' => 'VARCHAR', 'constraint' => 160],
            'message'         => ['type' => 'TEXT'],
            'send_web'        => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'send_email'      => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'send_whatsapp'   => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'web_status'      => ['type' => 'VARCHAR', 'constraint' => 24, 'default' => 'pending'],
            'email_status'    => ['type' => 'VARCHAR', 'constraint' => 24, 'default' => 'pending'],
            'whatsapp_status' => ['type' => 'VARCHAR', 'constraint' => 24, 'default' => 'pending'],
            'whatsapp_url'    => ['type' => 'TEXT', 'null' => true],
            'mailto_url'      => ['type' => 'TEXT', 'null' => true],
            'trigger_source'  => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'manual_admin'],
            'dispatch_status' => ['type' => 'VARCHAR', 'constraint' => 24, 'default' => 'pending_review'],
            'dispatched_by'   => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'null' => true],
            'dispatched_at'   => ['type' => 'DATETIME', 'null' => true],
            'created_at'      => ['type' => 'DATETIME', 'null' => true],
            'updated_at'      => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['dispatch_status', 'created_at']);
        $this->forge->addKey('customer_id');
        $this->forge->addForeignKey('customer_id', 'customers', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('order_id', 'orders', 'id', 'SET NULL', 'CASCADE');
        $this->forge->createTable('notification_dispatches', true, $tableAttrs);
    }

    /**
     * FUNCTION: down()
     *
     * PURPOSE:
     * Drops `notification_dispatches`.
     *
     * WHY IT IS REQUIRED:
     * Supports clean migration rollback.
     */
    public function down(): void
    {
        $this->forge->dropTable('notification_dispatches', true);
    }
}
