<?php

/**
 * FILE: 2026-12-22-140000_CreateHrmsTables.php
 *
 * PURPOSE:
 * Upgrades OptiVista's Staff module into a complete automated HRMS suite:
 * extends `staff_profiles` with HR, bank, photo, and compensation fields,
 * and creates `staff_documents`, `staff_targets`, `staff_incentives`,
 * `staff_perks`, `staff_ledger_entries`, and `staff_salary_slips`.
 *
 * CONNECTED MODEL:
 * HrmsModel.php, StaffModel.php, OrderModel.php
 *
 * LOCATION:
 * app/Database/Migrations/
 */

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Migration creating complete HRMS, payroll, targets, incentives, perks, and ledger schema.
 */
class CreateHrmsTables extends Migration
{
    /**
     * FUNCTION: up()
     *
     * PURPOSE:
     * Adds HR profile columns and creates normalized HRMS tables with FK constraints.
     *
     * WHY IT IS REQUIRED:
     * Powers automated staff targets, commission incentives, financial ledgers,
     * KYC document vaults, perks, sales slips, and salary slips.
     */
    public function up(): void
    {
        $tableAttrs = ($this->db->DBDriver === 'MySQLi') ? ['ENGINE' => 'InnoDB'] : [];

        $profileCols = [
            'avatar_path'         => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'studio_branch'       => ['type' => 'VARCHAR', 'constraint' => 120, 'default' => 'Indiranagar Flagship'],
            'employment_type'     => ['type' => 'VARCHAR', 'constraint' => 40, 'default' => 'full_time'],
            'base_salary'         => ['type' => 'DECIMAL', 'constraint' => '10,2', 'default' => 28000.00],
            'hra_allowance'       => ['type' => 'DECIMAL', 'constraint' => '10,2', 'default' => 6000.00],
            'commission_rate_pct' => ['type' => 'DECIMAL', 'constraint' => '5,2', 'default' => 2.50],
            'bank_name'           => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
            'bank_account_no'     => ['type' => 'VARCHAR', 'constraint' => 60, 'null' => true],
            'bank_ifsc'           => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
            'pan_number'          => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
            'emergency_contact'   => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
            'date_of_birth'       => ['type' => 'DATE', 'null' => true],
        ];

        foreach ($profileCols as $col => $def) {
            if (! $this->db->fieldExists($col, 'staff_profiles')) {
                $this->forge->addColumn('staff_profiles', [$col => $def]);
            }
        }

        // 1. staff_documents
        $this->forge->addField([
            'id'                  => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'staff_user_id'       => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'doc_type'            => ['type' => 'VARCHAR', 'constraint' => 60],
            'doc_title'           => ['type' => 'VARCHAR', 'constraint' => 160],
            'doc_number'          => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => true],
            'file_path'           => ['type' => 'VARCHAR', 'constraint' => 255],
            'mime_type'           => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => true],
            'is_verified'         => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'uploaded_by_user_id' => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'null' => true],
            'created_at'          => ['type' => 'DATETIME', 'null' => true],
            'updated_at'          => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('staff_user_id');
        $this->forge->addForeignKey('staff_user_id', 'users', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('staff_documents', true, $tableAttrs);

        // 2. staff_targets
        $this->forge->addField([
            'id'                    => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'staff_user_id'         => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'assigned_by_user_id'   => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'null' => true],
            'title'                 => ['type' => 'VARCHAR', 'constraint' => 160],
            'period_type'           => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'monthly'],
            'start_date'            => ['type' => 'DATE'],
            'end_date'              => ['type' => 'DATE'],
            'target_sales_amount'   => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 0.00],
            'target_units_count'    => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
            'achieved_amount'       => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 0.00],
            'achieved_units'        => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
            'achievement_pct'       => ['type' => 'DECIMAL', 'constraint' => '6,2', 'default' => 0.00],
            'incentive_bonus_amount'=> ['type' => 'DECIMAL', 'constraint' => '10,2', 'default' => 0.00],
            'commission_percent'    => ['type' => 'DECIMAL', 'constraint' => '5,2', 'default' => 2.50],
            'perk_reward'           => ['type' => 'VARCHAR', 'constraint' => 200, 'null' => true],
            'status'                => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'active'],
            'incentive_awarded'     => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'achieved_at'           => ['type' => 'DATETIME', 'null' => true],
            'created_at'            => ['type' => 'DATETIME', 'null' => true],
            'updated_at'            => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['staff_user_id', 'status']);
        $this->forge->addForeignKey('staff_user_id', 'users', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('staff_targets', true, $tableAttrs);

        // 3. staff_incentives
        $this->forge->addField([
            'id'             => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'staff_user_id'  => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'incentive_type' => ['type' => 'VARCHAR', 'constraint' => 40],
            'amount'         => ['type' => 'DECIMAL', 'constraint' => '10,2'],
            'reference_type' => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true],
            'reference_id'   => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'null' => true],
            'notes'          => ['type' => 'VARCHAR', 'constraint' => 255],
            'status'         => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'credited'],
            'earned_on'      => ['type' => 'DATE'],
            'created_at'     => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['staff_user_id', 'earned_on']);
        $this->forge->addKey(['reference_type', 'reference_id']);
        $this->forge->addForeignKey('staff_user_id', 'users', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('staff_incentives', true, $tableAttrs);

        // 4. staff_perks
        $this->forge->addField([
            'id'                  => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'staff_user_id'       => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'perk_name'           => ['type' => 'VARCHAR', 'constraint' => 140],
            'perk_category'       => ['type' => 'VARCHAR', 'constraint' => 50, 'default' => 'benefit'],
            'monetary_value'      => ['type' => 'DECIMAL', 'constraint' => '10,2', 'default' => 0.00],
            'unlock_target_id'    => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'null' => true],
            'status'              => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'active'],
            'notes'               => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'granted_by_user_id'  => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'null' => true],
            'granted_at'          => ['type' => 'DATETIME', 'null' => true],
            'created_at'          => ['type' => 'DATETIME', 'null' => true],
            'updated_at'          => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('staff_user_id');
        $this->forge->addForeignKey('staff_user_id', 'users', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('staff_perks', true, $tableAttrs);

        // 5. staff_ledger_entries
        $this->forge->addField([
            'id'                 => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'staff_user_id'      => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'entry_type'         => ['type' => 'VARCHAR', 'constraint' => 50],
            'direction'          => ['type' => 'VARCHAR', 'constraint' => 12],
            'amount'             => ['type' => 'DECIMAL', 'constraint' => '12,2'],
            'balance_after'      => ['type' => 'DECIMAL', 'constraint' => '12,2'],
            'reference_type'     => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true],
            'reference_id'       => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'null' => true],
            'description'        => ['type' => 'VARCHAR', 'constraint' => 255],
            'entry_date'         => ['type' => 'DATE'],
            'created_by_user_id' => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'null' => true],
            'created_at'         => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['staff_user_id', 'entry_date']);
        $this->forge->addForeignKey('staff_user_id', 'users', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('staff_ledger_entries', true, $tableAttrs);

        // 6. staff_salary_slips
        $this->forge->addField([
            'id'                   => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'slip_number'          => ['type' => 'VARCHAR', 'constraint' => 50],
            'staff_user_id'        => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'month_year'           => ['type' => 'VARCHAR', 'constraint' => 7],
            'base_salary'          => ['type' => 'DECIMAL', 'constraint' => '10,2', 'default' => 0.00],
            'hra_allowance'        => ['type' => 'DECIMAL', 'constraint' => '10,2', 'default' => 0.00],
            'total_sales_amount'   => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 0.00],
            'bills_count'          => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
            'commission_earned'    => ['type' => 'DECIMAL', 'constraint' => '10,2', 'default' => 0.00],
            'target_bonus_earned'  => ['type' => 'DECIMAL', 'constraint' => '10,2', 'default' => 0.00],
            'perks_cash_value'     => ['type' => 'DECIMAL', 'constraint' => '10,2', 'default' => 0.00],
            'deductions_amount'    => ['type' => 'DECIMAL', 'constraint' => '10,2', 'default' => 0.00],
            'gross_earnings'       => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 0.00],
            'net_payable'          => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 0.00],
            'payment_status'       => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'generated'],
            'payment_mode'         => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true],
            'payment_reference'    => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'paid_at'              => ['type' => 'DATETIME', 'null' => true],
            'generated_by_user_id' => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'null' => true],
            'created_at'           => ['type' => 'DATETIME', 'null' => true],
            'updated_at'           => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('slip_number');
        $this->forge->addUniqueKey(['staff_user_id', 'month_year']);
        $this->forge->addForeignKey('staff_user_id', 'users', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('staff_salary_slips', true, $tableAttrs);
    }

    /**
     * FUNCTION: down()
     *
     * PURPOSE:
     * Reverts all HRMS tables and extended `staff_profiles` columns cleanly.
     */
    public function down(): void
    {
        $this->forge->dropTable('staff_salary_slips', true);
        $this->forge->dropTable('staff_ledger_entries', true);
        $this->forge->dropTable('staff_perks', true);
        $this->forge->dropTable('staff_incentives', true);
        $this->forge->dropTable('staff_targets', true);
        $this->forge->dropTable('staff_documents', true);

        foreach ([
            'avatar_path', 'studio_branch', 'employment_type', 'base_salary',
            'hra_allowance', 'commission_rate_pct', 'bank_name', 'bank_account_no',
            'bank_ifsc', 'pan_number', 'emergency_contact', 'date_of_birth',
        ] as $col) {
            if ($this->db->fieldExists($col, 'staff_profiles')) {
                $this->forge->dropColumn('staff_profiles', $col);
            }
        }
    }
}
