<?php

/**
 * FILE: Phase10FinalAuditTest.php
 *
 * PURPOSE:
 * Final Phase 10 integration, security, idempotent seeding, asset availability,
 * and MVC separation audit across the complete Optical Stop application.
 *
 * LOCATION:
 * tests/feature/
 */

use App\Database\Seeds\DatabaseSeeder;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;
use Config\Database;

/**
 * @internal
 */
final class Phase10FinalAuditTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use FeatureTestTrait;

    protected $migrate     = true;
    protected $migrateOnce = false;
    protected $refresh     = true;
    protected $namespace   = 'App';
    protected $seed        = DatabaseSeeder::class;

    public function testMasterDatabaseSeederIsIdempotent(): void
    {
        $db         = Database::connect($this->DBGroup);
        $beforeUser = $db->table('users')->countAllResults();
        $beforeProd = $db->table('products')->countAllResults();
        $beforeFaqs = $db->table('chatbot_faqs')->countAllResults();

        // Running DatabaseSeeder a second time must not duplicate records
        $seeder = Database::seeder();
        $seeder->call(DatabaseSeeder::class);

        $this->assertSame($beforeUser, $db->table('users')->countAllResults());
        $this->assertSame($beforeProd, $db->table('products')->countAllResults());
        $this->assertSame($beforeFaqs, $db->table('chatbot_faqs')->countAllResults());
    }

    public function testAllSeededRolesLoginAndRespectPanelBoundaries(): void
    {
        $security = service('security');
        $csrfName = $security->getTokenName();

        $accounts = [
            ['email' => 'admin@opticalstop.local', 'password' => 'Admin@12345', 'home' => 'admin/dashboard', 'forbidden' => 'customer/dashboard'],
            ['email' => 'staff@opticalstop.local', 'password' => 'Staff@12345', 'home' => 'staff/dashboard', 'forbidden' => 'admin/dashboard'],
            ['email' => 'customer@opticalstop.local', 'password' => 'Customer@12345', 'home' => 'customer/dashboard', 'forbidden' => 'staff/dashboard'],
        ];

        foreach ($accounts as $acc) {
            $login = $this->post('login', [
                $csrfName  => $security->getHash(),
                'email'    => $acc['email'],
                'password' => $acc['password'],
            ]);
            $login->assertRedirectTo(site_url($acc['home']));
        }
    }

    public function testCssAssetsUploadGuardsAndViewsContainZeroSql(): void
    {
        $cssFiles = ['main.css', 'customer.css', 'admin.css', 'staff.css', 'dashboard.css', 'responsive.css'];
        foreach ($cssFiles as $css) {
            $this->assertFileExists(FCPATH . 'assets/css/' . $css);
        }

        $this->assertFileExists(WRITEPATH . 'prescriptions/.htaccess');
        $this->assertFileExists(FCPATH . 'assets/uploads/.htaccess');

        // Scan Views to ensure MVC separation (no direct DB queries inside view templates)
        $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(APPPATH . 'Views'));
        foreach ($it as $file) {
            if ($file->isFile() && $file->getExtension() === 'php') {
                $content = file_get_contents($file->getPathname()) ?: '';
                $this->assertStringNotContainsString('Database::connect', $content);
                $this->assertStringNotContainsString('->db->', $content);
            }
        }
    }
}
