<?php

/**
 * FILE: 2026-12-21-111500_CreateAuthRbacTables.php
 *
 * PURPOSE:
 * Creates the foundational authentication, role-based access control (RBAC),
 * customer base profile, and staff base profile tables in `optical_stop_db`.
 *
 * RESPONSIBILITIES:
 * 1. Create `roles`, `permissions`, and `role_permissions`.
 * 2. Create `users` with secure password hash storage, status flags, and soft deletes.
 * 3. Create `user_permissions` for granular per-staff permission overrides.
 * 4. Create `customers` and `staff_profiles` linked via unique foreign keys to `users`.
 *
 * CONNECTED MODEL:
 * UserModel.php, CustomerModel.php, StaffModel.php
 *
 * LOCATION:
 * app/Database/Migrations/
 */

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Phase 2 migration for users, roles, permissions, customers, and staff profiles.
 */
class CreateAuthRbacTables extends Migration
{
    /**
     * FUNCTION: up()
     *
     * PURPOSE:
     * Creates authentication and RBAC tables with InnoDB foreign key constraints.
     *
     * WHY IT IS REQUIRED:
     * Establishes centralized user identity and role separation across Customer,
     * Staff, and Admin panels.
     */
    public function up(): void
    {
        $tableAttrs = ($this->db->DBDriver === 'MySQLi') ? ['ENGINE' => 'InnoDB'] : [];

        // 1. roles
        $this->forge->addField([
            'id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
            'name' => ['type' => 'VARCHAR', 'constraint' => 50],
            'slug' => ['type' => 'VARCHAR', 'constraint' => 30],
            'description' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('slug');
        $this->forge->createTable('roles', true, $tableAttrs);

        // 2. permissions
        $this->forge->addField([
            'id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
            'name' => ['type' => 'VARCHAR', 'constraint' => 100],
            'slug' => ['type' => 'VARCHAR', 'constraint' => 80],
            'module' => ['type' => 'VARCHAR', 'constraint' => 50],
            'description' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('slug');
        $this->forge->addKey('module');
        $this->forge->createTable('permissions', true, $tableAttrs);

        // 3. role_permissions
        $this->forge->addField([
            'id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
            'role_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'permission_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['role_id', 'permission_id']);
        $this->forge->addForeignKey('role_id', 'roles', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('permission_id', 'permissions', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('role_permissions', true, $tableAttrs);

        // 4. users
        $this->forge->addField([
            'id' => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'role_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'full_name' => ['type' => 'VARCHAR', 'constraint' => 120],
            'email' => ['type' => 'VARCHAR', 'constraint' => 160],
            'phone' => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true],
            'password_hash' => ['type' => 'VARCHAR', 'constraint' => 255],
            'is_active' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'email_verified_at' => ['type' => 'DATETIME', 'null' => true],
            'phone_verified_at' => ['type' => 'DATETIME', 'null' => true],
            'email_verification_token_hash' => ['type' => 'VARCHAR', 'constraint' => 64, 'null' => true],
            'last_login_at' => ['type' => 'DATETIME', 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
            'deleted_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('email');
        $this->forge->addKey('phone');
        $this->forge->addKey('role_id');
        $this->forge->addForeignKey('role_id', 'roles', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->createTable('users', true, $tableAttrs);

        // 5. user_permissions (per-staff granular overrides)
        $this->forge->addField([
            'id' => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'user_id' => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'permission_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'is_granted' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['user_id', 'permission_id']);
        $this->forge->addForeignKey('user_id', 'users', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('permission_id', 'permissions', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('user_permissions', true, $tableAttrs);

        // 6. customers
        $this->forge->addField([
            'id' => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'user_id' => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'customer_code' => ['type' => 'VARCHAR', 'constraint' => 30],
            'date_of_birth' => ['type' => 'DATE', 'null' => true],
            'gender' => ['type' => 'ENUM', 'constraint' => ['male', 'female', 'other', 'prefer_not_to_say'], 'null' => true],
            'preferred_contact' => ['type' => 'ENUM', 'constraint' => ['email', 'phone', 'whatsapp'], 'default' => 'email'],
            'whatsapp_consent' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
            'deleted_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('user_id');
        $this->forge->addUniqueKey('customer_code');
        $this->forge->addForeignKey('user_id', 'users', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('customers', true, $tableAttrs);

        // 7. staff_profiles
        $this->forge->addField([
            'id' => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'user_id' => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'staff_code' => ['type' => 'VARCHAR', 'constraint' => 30],
            'designation' => ['type' => 'VARCHAR', 'constraint' => 80, 'default' => 'Optical Associate'],
            'department' => ['type' => 'VARCHAR', 'constraint' => 80, 'default' => 'Retail Floor'],
            'is_on_duty' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'joined_at' => ['type' => 'DATE', 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
            'deleted_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('user_id');
        $this->forge->addUniqueKey('staff_code');
        $this->forge->addForeignKey('user_id', 'users', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('staff_profiles', true, $tableAttrs);
    }

    /**
     * FUNCTION: down()
     *
     * PURPOSE:
     * Safely rolls back all authentication and RBAC tables in reverse FK order.
     *
     * WHY IT IS REQUIRED:
     * Supports clean migration rollbacks during development and testing.
     */
    public function down(): void
    {
        $this->forge->dropTable('staff_profiles', true);
        $this->forge->dropTable('customers', true);
        $this->forge->dropTable('user_permissions', true);
        $this->forge->dropTable('users', true);
        $this->forge->dropTable('role_permissions', true);
        $this->forge->dropTable('permissions', true);
        $this->forge->dropTable('roles', true);
    }
}
