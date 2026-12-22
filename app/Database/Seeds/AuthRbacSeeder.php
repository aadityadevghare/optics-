<?php

/**
 * FILE: AuthRbacSeeder.php
 *
 * PURPOSE:
 * Populates default roles (`admin`, `staff`, `customer`), granular system
 * permissions, role-permission mappings, and development-only sample accounts.
 *
 * RESPONSIBILITIES:
 * 1. Insert the 3 core roles and granular optical retail permissions idempotently.
 * 2. Map default permissions to Admin, Staff, and Customer roles.
 * 3. Create sample Admin, Staff, and Customer accounts ONLY in non-production
 *    environments using secure `password_hash()` credentials.
 *
 * CONNECTED MODEL:
 * Uses Query Builder directly during CLI/test seeding.
 *
 * LOCATION:
 * app/Database/Seeds/
 */

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

/**
 * Idempotent Phase 2 seeder for roles, permissions, and dev accounts.
 */
class AuthRbacSeeder extends Seeder
{
    /**
     * FUNCTION: run()
     *
     * PURPOSE:
     * Seeds RBAC definitions and development accounts safely.
     *
     * WHY IT IS REQUIRED:
     * Ensures roles/permissions exist immediately after migration and provides
     * verifiable demo logins for local testing without hardcoding passwords in views.
     */
    public function run(): void
    {
        $now = date('Y-m-d H:i:s');

        // 1. Seed Roles
        $roles = [
            ['name' => 'Administrator / Owner', 'slug' => 'admin', 'description' => 'Full owner-level store, inventory, staff, and analytics access.'],
            ['name' => 'Store Staff', 'slug' => 'staff', 'description' => 'Counter sales, barcode lookup, customer enquiries, and repair updates.'],
            ['name' => 'Customer', 'slug' => 'customer', 'description' => 'Online optical shopping, prescriptions, loyalty wallet, and services.'],
        ];

        $roleIds = [];
        foreach ($roles as $role) {
            $existing = $this->db->table('roles')->where('slug', $role['slug'])->get()->getRowArray();
            if ($existing) {
                $roleIds[$role['slug']] = (int) $existing['id'];
            } else {
                $role['created_at'] = $now;
                $role['updated_at'] = $now;
                $this->db->table('roles')->insert($role);
                $roleIds[$role['slug']] = (int) $this->db->insertID();
            }
        }

        // 2. Seed Granular Permissions
        $permissions = [
            ['name' => 'Access Admin Panel', 'slug' => 'admin.dashboard', 'module' => 'admin', 'description' => 'View owner dashboard and store KPIs'],
            ['name' => 'Manage Products & Brands', 'slug' => 'admin.products', 'module' => 'admin', 'description' => 'Create, edit, and deactivate products'],
            ['name' => 'Manage Inventory', 'slug' => 'admin.inventory', 'module' => 'admin', 'description' => 'Adjust stock and supplier purchases'],
            ['name' => 'Manage Barcodes', 'slug' => 'admin.barcodes', 'module' => 'admin', 'description' => 'Generate and map product barcodes'],
            ['name' => 'Manage Billing & Invoices', 'slug' => 'admin.billing', 'module' => 'admin', 'description' => 'Create bills, configure tax, and manage returns'],
            ['name' => 'Manage Customers', 'slug' => 'admin.customers', 'module' => 'admin', 'description' => 'View and manage customer profiles and loyalty'],
            ['name' => 'Manage Staff & Permissions', 'slug' => 'admin.staff', 'module' => 'admin', 'description' => 'Create staff accounts and assign permissions'],
            ['name' => 'Manage Membership & Offers', 'slug' => 'admin.membership', 'module' => 'admin', 'description' => 'Configure loyalty rules, coupons, and birthday offers'],
            ['name' => 'View Business Analytics', 'slug' => 'admin.analytics', 'module' => 'admin', 'description' => 'View revenue, retention, and sales reports'],
            ['name' => 'Manage Stock Deadlock Detector', 'slug' => 'admin.dead_stock', 'module' => 'admin', 'description' => 'Analyze slow-moving and dead stock'],
            ['name' => 'Manage Lost-Sales Recovery', 'slug' => 'admin.lost_sales', 'module' => 'admin', 'description' => 'Track lost walk-in enquiries and recoveries'],
            ['name' => 'Manage AI Chatbot Knowledge', 'slug' => 'admin.chatbot', 'module' => 'admin', 'description' => 'Maintain FAQs and store knowledge base'],

            ['name' => 'Access Staff Panel', 'slug' => 'staff.dashboard', 'module' => 'staff', 'description' => 'Access daily staff operations desk'],
            ['name' => 'Staff Customer Lookup & Reg', 'slug' => 'staff.customers', 'module' => 'staff', 'description' => 'Search and register walk-in customers'],
            ['name' => 'Staff Barcode Lookup', 'slug' => 'staff.barcode', 'module' => 'staff', 'description' => 'Lookup stock and prices via barcode'],
            ['name' => 'Staff Sales & Billing', 'slug' => 'staff.sales', 'module' => 'staff', 'description' => 'Process counter sales and invoices'],
            ['name' => 'Staff Enquiries & Follow-ups', 'slug' => 'staff.enquiries', 'module' => 'staff', 'description' => 'Record frame enquiries and follow-up outcomes'],
            ['name' => 'Staff Repairs & Warranty', 'slug' => 'staff.services', 'module' => 'staff', 'description' => 'Update repair tickets and warranty claims'],

            ['name' => 'Access Customer Portal', 'slug' => 'customer.portal', 'module' => 'customer', 'description' => 'Access personal dashboard, orders, prescriptions, and loyalty'],
        ];

        $permissionIds = [];
        foreach ($permissions as $perm) {
            $existing = $this->db->table('permissions')->where('slug', $perm['slug'])->get()->getRowArray();
            if ($existing) {
                $permissionIds[$perm['slug']] = (int) $existing['id'];
            } else {
                $perm['created_at'] = $now;
                $perm['updated_at'] = $now;
                $this->db->table('permissions')->insert($perm);
                $permissionIds[$perm['slug']] = (int) $this->db->insertID();
            }
        }

        // 3. Map Permissions to Roles
        $roleMap = [
            'admin'    => array_keys($permissionIds),
            'staff'    => ['staff.dashboard', 'staff.customers', 'staff.barcode', 'staff.sales', 'staff.enquiries', 'staff.services'],
            'customer' => ['customer.portal'],
        ];

        foreach ($roleMap as $roleSlug => $permSlugs) {
            $roleId = $roleIds[$roleSlug];
            foreach ($permSlugs as $permSlug) {
                $permId = $permissionIds[$permSlug];
                $exists = $this->db->table('role_permissions')
                    ->where(['role_id' => $roleId, 'permission_id' => $permId])
                    ->countAllResults();

                if ($exists === 0) {
                    $this->db->table('role_permissions')->insert([
                        'role_id'       => $roleId,
                        'permission_id' => $permId,
                        'created_at'    => $now,
                    ]);
                }
            }
        }

        // 4. Development / Testing Sample Accounts ONLY
        if (ENVIRONMENT === 'production') {
            return;
        }

        $demoUsers = [
            [
                'role'     => 'admin',
                'name'     => 'Optical Stop Owner',
                'email'    => 'admin@opticalstop.local',
                'phone'    => '9800000001',
                'password' => 'Admin@12345',
            ],
            [
                'role'     => 'staff',
                'name'     => 'Aarav Optician',
                'email'    => 'staff@opticalstop.local',
                'phone'    => '9800000002',
                'password' => 'Staff@12345',
                'staff'    => ['staff_code' => 'OS-STF-0001', 'designation' => 'Senior Optician', 'department' => 'Retail Floor'],
            ],
            [
                'role'     => 'customer',
                'name'     => 'Riya Sharma',
                'email'    => 'customer@opticalstop.local',
                'phone'    => '9800000003',
                'password' => 'Customer@12345',
                'customer' => ['customer_code' => 'OS-CUS-0001', 'date_of_birth' => '1996-05-14', 'gender' => 'female'],
            ],
        ];

        foreach ($demoUsers as $demo) {
            $existingUser = $this->db->table('users')->where('email', $demo['email'])->get()->getRowArray();
            if ($existingUser) {
                continue;
            }

            $this->db->table('users')->insert([
                'role_id'           => $roleIds[$demo['role']],
                'full_name'         => $demo['name'],
                'email'             => $demo['email'],
                'phone'             => $demo['phone'],
                'password_hash'     => password_hash($demo['password'], PASSWORD_DEFAULT),
                'is_active'         => 1,
                'email_verified_at' => $now,
                'created_at'        => $now,
                'updated_at'        => $now,
            ]);
            $userId = (int) $this->db->insertID();

            if (isset($demo['staff'])) {
                $this->db->table('staff_profiles')->insert([
                    'user_id'     => $userId,
                    'staff_code'  => $demo['staff']['staff_code'],
                    'designation' => $demo['staff']['designation'],
                    'department'  => $demo['staff']['department'],
                    'is_on_duty'  => 1,
                    'joined_at'   => date('Y-m-d'),
                    'created_at'  => $now,
                    'updated_at'  => $now,
                ]);
            }

            if (isset($demo['customer'])) {
                $this->db->table('customers')->insert([
                    'user_id'       => $userId,
                    'customer_code' => $demo['customer']['customer_code'],
                    'date_of_birth' => $demo['customer']['date_of_birth'],
                    'gender'        => $demo['customer']['gender'],
                    'created_at'    => $now,
                    'updated_at'    => $now,
                ]);
            }
        }
    }
}
