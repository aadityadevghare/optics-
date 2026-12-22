<?php

/**
 * FILE: DatabaseSeeder.php
 *
 * PURPOSE:
 * Master seeder orchestrating all Optical Stop seeders in dependency order so
 * a fresh database can be populated with a single `php spark db:seed DatabaseSeeder` command.
 *
 * RESPONSIBILITIES:
 * 1. Run RBAC, catalog, membership/rules, barcodes/coupons/settings, staff tasks,
 *    ageing brackets, sample Frame Passport, and chatbot FAQs idempotently.
 *
 * CONNECTED MODEL:
 * Delegates to all phase seeders in app/Database/Seeds/.
 *
 * LOCATION:
 * app/Database/Seeds/
 */

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

/**
 * Master Optical Stop database seeder.
 */
class DatabaseSeeder extends Seeder
{
    /**
     * FUNCTION: run()
     *
     * PURPOSE:
     * Executes every module seeder in strict foreign-key dependency order.
     *
     * WHY IT IS REQUIRED:
     * Simplifies one-command XAMPP installation and automated test setup.
     */
    public function run(): void
    {
        $this->call(AuthRbacSeeder::class);
        $this->call(CatalogSeeder::class);
        $this->call(ExpandedStorefrontSeeder::class);
        $this->call(CustomerPhase4Seeder::class);
        $this->call(AdminPhase5Seeder::class);
        $this->call(StaffPhase6Seeder::class);
        $this->call(AutomationPhase7Seeder::class);
        $this->call(CustomerFeaturesPhase8Seeder::class);
        $this->call(ChatbotPhase9Seeder::class);
        $this->call(HrmsSeeder::class);
    }
}
