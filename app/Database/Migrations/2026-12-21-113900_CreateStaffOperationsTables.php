<?php

/**
 * FILE: 2026-12-21-113900_CreateStaffOperationsTables.php
 *
 * PURPOSE:
 * Creates Staff operations and walk-in enquiry tracking tables:
 * `assigned_tasks`, `customer_enquiries`, `enquiry_liked_frames`, and `customer_followups`.
 *
 * RESPONSIBILITIES:
 * 1. Track daily tasks assigned to store staff.
 * 2. Record walk-in customer enquiries with explicit consent and liked frames.
 * 3. Track scheduled follow-up tasks and outcomes (feeding Phase 7 Lost-Sales Recovery).
 *
 * CONNECTED MODEL:
 * StaffModel.php, EnquiryModel.php, FollowupModel.php
 *
 * LOCATION:
 * app/Database/Migrations/
 */

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Phase 6 migration for staff tasks, walk-in enquiries, frame preferences, and follow-ups.
 */
class CreateStaffOperationsTables extends Migration
{
    /**
     * FUNCTION: up()
     *
     * PURPOSE:
     * Creates `assigned_tasks`, `customer_enquiries`, `enquiry_liked_frames`, and `customer_followups`.
     *
     * WHY IT IS REQUIRED:
     * Supports Staff counter operations and walk-in customer recovery workflows.
     */
    public function up(): void
    {
        $tableAttrs = ($this->db->DBDriver === 'MySQLi') ? ['ENGINE' => 'InnoDB'] : [];

        // 1. assigned_tasks
        $this->forge->addField([
            'id'                  => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'staff_user_id'       => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'assigned_by_user_id' => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'null' => true],
            'title'               => ['type' => 'VARCHAR', 'constraint' => 140],
            'description'         => ['type' => 'TEXT', 'null' => true],
            'priority'            => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'normal'],
            'due_date'            => ['type' => 'DATE', 'null' => true],
            'status'              => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'pending'],
            'created_at'          => ['type' => 'DATETIME', 'null' => true],
            'updated_at'          => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('staff_user_id');
        $this->forge->addForeignKey('staff_user_id', 'users', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('assigned_tasks', true, $tableAttrs);

        // 2. customer_enquiries
        $this->forge->addField([
            'id'                 => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'enquiry_number'     => ['type' => 'VARCHAR', 'constraint' => 40],
            'customer_id'        => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'staff_user_id'      => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'consent_given'      => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'budget_range'       => ['type' => 'VARCHAR', 'constraint' => 60, 'null' => true],
            'notes'              => ['type' => 'TEXT', 'null' => true],
            'status'             => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'follow_up_pending'],
            'converted_order_id' => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'null' => true],
            'created_at'         => ['type' => 'DATETIME', 'null' => true],
            'updated_at'         => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('enquiry_number');
        $this->forge->addKey('customer_id');
        $this->forge->addKey('status');
        $this->forge->addForeignKey('customer_id', 'customers', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('staff_user_id', 'users', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->createTable('customer_enquiries', true, $tableAttrs);

        // 3. enquiry_liked_frames
        $this->forge->addField([
            'id'               => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'enquiry_id'       => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'product_id'       => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'preference_notes' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'created_at'       => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['enquiry_id', 'product_id']);
        $this->forge->addForeignKey('enquiry_id', 'customer_enquiries', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('product_id', 'products', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('enquiry_liked_frames', true, $tableAttrs);

        // 4. customer_followups
        $this->forge->addField([
            'id'            => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'enquiry_id'    => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'staff_user_id' => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'scheduled_for' => ['type' => 'DATE'],
            'channel'       => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'phone'],
            'outcome'       => ['type' => 'VARCHAR', 'constraint' => 40, 'default' => 'pending'],
            'notes'         => ['type' => 'TEXT', 'null' => true],
            'completed_at'  => ['type' => 'DATETIME', 'null' => true],
            'created_at'    => ['type' => 'DATETIME', 'null' => true],
            'updated_at'    => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('enquiry_id');
        $this->forge->addKey('outcome');
        $this->forge->addForeignKey('enquiry_id', 'customer_enquiries', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('staff_user_id', 'users', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->createTable('customer_followups', true, $tableAttrs);
    }

    /**
     * FUNCTION: down()
     *
     * PURPOSE:
     * Drops staff operation tables cleanly in reverse order.
     *
     * WHY IT IS REQUIRED:
     * Supports clean migration rollbacks during development.
     */
    public function down(): void
    {
        $this->forge->dropTable('customer_followups', true);
        $this->forge->dropTable('enquiry_liked_frames', true);
        $this->forge->dropTable('customer_enquiries', true);
        $this->forge->dropTable('assigned_tasks', true);
    }
}
