<?php

/**
 * FILE: 2026-12-21-112610_CreateMembershipAndServiceTables.php
 *
 * PURPOSE:
 * Creates Membership, Loyalty Wallet, Birthday Rewards, Referrals, Service/Repair
 * Tracking, Warranty Records, and Lens Care Reminder tables in `optical_stop_db`.
 *
 * RESPONSIBILITIES:
 * 1. Create `reward_rules`, `memberships`, `loyalty_transactions`, `reward_redemptions`,
 *    `referrals`, and `birthday_rewards`.
 * 2. Create `service_requests`, `warranty_records`, and `lens_care_reminders`.
 *
 * CONNECTED MODEL:
 * MembershipModel.php, LoyaltyModel.php, ServiceModel.php
 *
 * LOCATION:
 * app/Database/Migrations/
 */

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Phase 4 migration for loyalty, membership, warranty, and lens care reminders.
 */
class CreateMembershipAndServiceTables extends Migration
{
    /**
     * FUNCTION: up()
     *
     * PURPOSE:
     * Creates membership, loyalty, repair, warranty, and reminder tables.
     *
     * WHY IT IS REQUIRED:
     * Enables points earning/redemption, birthday reward protection, and after-sales care.
     */
    public function up(): void
    {
        $tableAttrs = ($this->db->DBDriver === 'MySQLi') ? ['ENGINE' => 'InnoDB'] : [];

        // 1. reward_rules
        $this->forge->addField([
            'id'                        => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
            'tier_name'                 => ['type' => 'VARCHAR', 'constraint' => 50],
            'tier_slug'                 => ['type' => 'VARCHAR', 'constraint' => 40],
            'min_lifetime_points'       => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'default' => 0],
            'points_per_100_inr'        => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'default' => 5],
            'point_value_inr'           => ['type' => 'DECIMAL', 'constraint' => '6,2', 'default' => '1.00'],
            'min_redeem_points'         => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'default' => 50],
            'member_discount_percent'   => ['type' => 'DECIMAL', 'constraint' => '5,2', 'default' => '5.00'],
            'birthday_bonus_points'     => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'default' => 150],
            'referral_bonus_points'     => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'default' => 100],
            'is_active'                 => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_at'                => ['type' => 'DATETIME', 'null' => true],
            'updated_at'                => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('tier_slug');
        $this->forge->createTable('reward_rules', true, $tableAttrs);

        // 2. memberships
        $this->forge->addField([
            'id'                 => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'customer_id'        => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'membership_number'  => ['type' => 'VARCHAR', 'constraint' => 40],
            'reward_rule_id'     => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'points_balance'     => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'default' => 0],
            'lifetime_points'    => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'default' => 0],
            'referral_code'      => ['type' => 'VARCHAR', 'constraint' => 30],
            'status'             => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'active'],
            'joined_at'          => ['type' => 'DATETIME'],
            'created_at'         => ['type' => 'DATETIME', 'null' => true],
            'updated_at'         => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('customer_id');
        $this->forge->addUniqueKey('membership_number');
        $this->forge->addUniqueKey('referral_code');
        $this->forge->addForeignKey('customer_id', 'customers', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('reward_rule_id', 'reward_rules', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->createTable('memberships', true, $tableAttrs);

        // 3. loyalty_transactions
        $this->forge->addField([
            'id'               => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'customer_id'      => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'membership_id'    => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'transaction_type' => ['type' => 'VARCHAR', 'constraint' => 30],
            'points'           => ['type' => 'INT', 'constraint' => 10],
            'balance_after'    => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'reference_type'   => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true],
            'reference_id'     => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'null' => true],
            'description'      => ['type' => 'VARCHAR', 'constraint' => 255],
            'created_at'       => ['type' => 'DATETIME'],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('customer_id');
        $this->forge->addForeignKey('customer_id', 'customers', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('membership_id', 'memberships', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('loyalty_transactions', true, $tableAttrs);

        // 4. reward_redemptions
        $this->forge->addField([
            'id'             => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'customer_id'    => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'order_id'       => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'null' => true],
            'points_used'    => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'discount_value' => ['type' => 'DECIMAL', 'constraint' => '10,2'],
            'created_at'     => ['type' => 'DATETIME'],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('customer_id');
        $this->forge->addForeignKey('customer_id', 'customers', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('reward_redemptions', true, $tableAttrs);

        // 5. referrals
        $this->forge->addField([
            'id'                   => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'referrer_customer_id' => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'referred_email'       => ['type' => 'VARCHAR', 'constraint' => 160],
            'referred_customer_id' => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'null' => true],
            'status'               => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'invited'],
            'bonus_awarded'        => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'default' => 0],
            'created_at'           => ['type' => 'DATETIME'],
            'updated_at'           => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['referrer_customer_id', 'referred_email']);
        $this->forge->addForeignKey('referrer_customer_id', 'customers', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('referrals', true, $tableAttrs);

        // 6. birthday_rewards (unique per customer + year prevents duplicate claims)
        $this->forge->addField([
            'id'            => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'customer_id'   => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'reward_year'   => ['type' => 'SMALLINT', 'constraint' => 5, 'unsigned' => true],
            'bonus_points'  => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'claimed_at'    => ['type' => 'DATETIME'],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['customer_id', 'reward_year']);
        $this->forge->addForeignKey('customer_id', 'customers', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('birthday_rewards', true, $tableAttrs);

        // 7. service_requests
        $this->forge->addField([
            'id'                => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'ticket_number'     => ['type' => 'VARCHAR', 'constraint' => 40],
            'customer_id'       => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'order_id'          => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'null' => true],
            'product_id'        => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'null' => true],
            'assigned_staff_id' => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'null' => true],
            'service_type'      => ['type' => 'VARCHAR', 'constraint' => 50],
            'issue_description' => ['type' => 'TEXT'],
            'status'            => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'pending'],
            'resolution_notes'  => ['type' => 'TEXT', 'null' => true],
            'created_at'        => ['type' => 'DATETIME', 'null' => true],
            'updated_at'        => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('ticket_number');
        $this->forge->addKey('customer_id');
        $this->forge->addForeignKey('customer_id', 'customers', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('service_requests', true, $tableAttrs);

        // 8. warranty_records
        $this->forge->addField([
            'id'              => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'customer_id'     => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'order_id'        => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'product_id'      => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'warranty_code'   => ['type' => 'VARCHAR', 'constraint' => 50],
            'starts_on'       => ['type' => 'DATE'],
            'expires_on'      => ['type' => 'DATE'],
            'coverage_notes'  => ['type' => 'VARCHAR', 'constraint' => 255],
            'status'          => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'active'],
            'created_at'      => ['type' => 'DATETIME', 'null' => true],
            'updated_at'      => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('warranty_code');
        $this->forge->addKey('customer_id');
        $this->forge->addForeignKey('customer_id', 'customers', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('order_id', 'orders', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('product_id', 'products', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->createTable('warranty_records', true, $tableAttrs);

        // 9. lens_care_reminders
        $this->forge->addField([
            'id'             => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'customer_id'    => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'order_id'       => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'null' => true],
            'reminder_type'  => ['type' => 'VARCHAR', 'constraint' => 50],
            'title'          => ['type' => 'VARCHAR', 'constraint' => 140],
            'message'        => ['type' => 'VARCHAR', 'constraint' => 255],
            'due_date'       => ['type' => 'DATE'],
            'channel'        => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'in_app'],
            'status'         => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'scheduled'],
            'created_at'     => ['type' => 'DATETIME', 'null' => true],
            'updated_at'     => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['customer_id', 'due_date']);
        $this->forge->addForeignKey('customer_id', 'customers', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('lens_care_reminders', true, $tableAttrs);
    }

    /**
     * FUNCTION: down()
     *
     * PURPOSE:
     * Drops membership and service tables safely.
     *
     * WHY IT IS REQUIRED:
     * Supports clean migration rollbacks during development.
     */
    public function down(): void
    {
        $this->forge->dropTable('lens_care_reminders', true);
        $this->forge->dropTable('warranty_records', true);
        $this->forge->dropTable('service_requests', true);
        $this->forge->dropTable('birthday_rewards', true);
        $this->forge->dropTable('referrals', true);
        $this->forge->dropTable('reward_redemptions', true);
        $this->forge->dropTable('loyalty_transactions', true);
        $this->forge->dropTable('memberships', true);
        $this->forge->dropTable('reward_rules', true);
    }
}
