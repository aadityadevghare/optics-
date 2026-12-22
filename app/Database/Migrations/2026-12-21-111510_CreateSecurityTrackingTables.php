<?php

/**
 * FILE: 2026-12-21-111510_CreateSecurityTrackingTables.php
 *
 * PURPOSE:
 * Creates security tracking tables for login attempt throttling, single-use
 * password reset tokens, and immutable administrative/security audit logs.
 *
 * RESPONSIBILITIES:
 * 1. Create `login_attempts` to mitigate brute-force login attacks.
 * 2. Create `password_resets` storing hashed, expiring single-use tokens.
 * 3. Create `audit_logs` recording authentication and sensitive Admin actions.
 *
 * CONNECTED MODEL:
 * UserModel.php, AuditLogModel.php
 *
 * LOCATION:
 * app/Database/Migrations/
 */

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Phase 2 migration for login throttling, password reset tokens, and audit logs.
 */
class CreateSecurityTrackingTables extends Migration
{
    /**
     * FUNCTION: up()
     *
     * PURPOSE:
     * Creates `login_attempts`, `password_resets`, and `audit_logs`.
     *
     * WHY IT IS REQUIRED:
     * Enforces server-side authentication security and accountability.
     */
    public function up(): void
    {
        $tableAttrs = ($this->db->DBDriver === 'MySQLi') ? ['ENGINE' => 'InnoDB'] : [];

        // 1. login_attempts
        $this->forge->addField([
            'id' => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'identifier' => ['type' => 'VARCHAR', 'constraint' => 160],
            'ip_address' => ['type' => 'VARCHAR', 'constraint' => 45],
            'success' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'attempted_at' => ['type' => 'DATETIME'],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['identifier', 'attempted_at']);
        $this->forge->addKey(['ip_address', 'attempted_at']);
        $this->forge->createTable('login_attempts', true, $tableAttrs);

        // 2. password_resets
        $this->forge->addField([
            'id' => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'user_id' => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'email' => ['type' => 'VARCHAR', 'constraint' => 160],
            'token_hash' => ['type' => 'VARCHAR', 'constraint' => 64],
            'expires_at' => ['type' => 'DATETIME'],
            'used_at' => ['type' => 'DATETIME', 'null' => true],
            'created_at' => ['type' => 'DATETIME'],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('token_hash');
        $this->forge->addKey('email');
        $this->forge->addForeignKey('user_id', 'users', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('password_resets', true, $tableAttrs);

        // 3. audit_logs
        $this->forge->addField([
            'id' => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'user_id' => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'null' => true],
            'action' => ['type' => 'VARCHAR', 'constraint' => 80],
            'entity_type' => ['type' => 'VARCHAR', 'constraint' => 60, 'null' => true],
            'entity_id' => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'null' => true],
            'details' => ['type' => 'TEXT', 'null' => true],
            'ip_address' => ['type' => 'VARCHAR', 'constraint' => 45, 'null' => true],
            'user_agent' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'created_at' => ['type' => 'DATETIME'],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('user_id');
        $this->forge->addKey('action');
        $this->forge->addKey('created_at');
        $this->forge->addForeignKey('user_id', 'users', 'id', 'SET NULL', 'CASCADE');
        $this->forge->createTable('audit_logs', true, $tableAttrs);
    }

    /**
     * FUNCTION: down()
     *
     * PURPOSE:
     * Drops security tracking tables cleanly in reverse order.
     *
     * WHY IT IS REQUIRED:
     * Supports clean migration rollbacks during development.
     */
    public function down(): void
    {
        $this->forge->dropTable('audit_logs', true);
        $this->forge->dropTable('password_resets', true);
        $this->forge->dropTable('login_attempts', true);
    }
}
