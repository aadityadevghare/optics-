<?php

/**
 * FILE: Phase7AutomationTest.php
 *
 * PURPOSE:
 * Verifies Phase 7 Intelligent Business Automation modules: Stock Deadlock
 * Detector (real DB ageing & blocked capital), Reorder Intelligence, Promo
 * Discounts, Lost-Sales Recovery, Customer Retention cohorts, and Lens Care
 * Notification Dispatch.
 *
 * LOCATION:
 * tests/feature/
 */

use App\Database\Seeds\AdminPhase5Seeder;
use App\Database\Seeds\AuthRbacSeeder;
use App\Database\Seeds\AutomationPhase7Seeder;
use App\Database\Seeds\CatalogSeeder;
use App\Database\Seeds\CustomerPhase4Seeder;
use App\Database\Seeds\StaffPhase6Seeder;
use App\Models\DeadStockModel;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;
use Config\Database;

/**
 * @internal
 */
final class Phase7AutomationTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use FeatureTestTrait;

    protected $migrate     = true;
    protected $migrateOnce = false;
    protected $refresh     = true;
    protected $namespace   = 'App';
    protected $seed        = [
        AuthRbacSeeder::class,
        CatalogSeeder::class,
        CustomerPhase4Seeder::class,
        AdminPhase5Seeder::class,
        StaffPhase6Seeder::class,
        AutomationPhase7Seeder::class,
    ];

    /**
     * @return array<string, mixed>
     */
    private function adminSession(): array
    {
        return [
            'is_logged_in'     => true,
            'user_id'          => 1,
            'user_name'        => 'Optical Stop Owner',
            'user_email'       => 'admin@opticalstop.local',
            'user_role'        => 'admin',
            'user_permissions' => ['admin.dashboard', 'admin.dead_stock', 'admin.lost_sales'],
        ];
    }

    public function testDeadlockDetectorAnalyzesRealAgedStockAndAppliesPromo(): void
    {
        $security = service('security');
        $csrfName = $security->getTokenName();
        $session  = $this->adminSession();
        $db       = Database::connect($this->DBGroup);

        $analysis = (new DeadStockModel())->analyzeInventory(true);
        // 14 * 1800 (25200) + 12 * 1500 (18000) = 43200
        $this->assertEqualsWithDelta(43200.00, (float) $analysis['blocked_over_120_value'], 0.01);
        $this->assertGreaterThanOrEqual(2, (int) $analysis['deadlock_count']);

        // Owner dashboard displays real insight
        $dash = $this->withSession($session)->get('admin/dashboard');
        $dash->assertOK();
        $dash->assertSee('₹43,200');
        $dash->assertSee('1 customer enquiries');

        // Deadlock Detector page displays brackets and aged items
        $deadPage = $this->withSession($session)->get('admin/dead-stock');
        $deadPage->assertOK();
        $deadPage->assertSee('Vintage Brass Square Frame');
        $deadPage->assertSee('Critical Dead Stock');
        $deadPage->assertSee('Nordic Amber Half-Rim Frame');

        // Apply 25% promo discount on Vintage Brass Square Frame
        $brass = $db->table('products')->where('sku', 'OS-SP-1091')->get()->getRowArray();
        $this->withSession($session)->post('admin/dead-stock/promo/' . $brass['id'], [
            $csrfName         => $security->getHash(),
            'discount_percent' => '25',
        ])->assertRedirectTo(site_url('admin/dead-stock'));

        $updated = $db->table('products')->where('id', $brass['id'])->get()->getRowArray();
        $this->assertSame(25, (int) $updated['discount_percent']);
    }

    public function testLostSalesRecoveryDispositionRetentionAndCareDispatch(): void
    {
        $security = service('security');
        $csrfName = $security->getTokenName();
        $session  = $this->adminSession();
        $db       = Database::connect($this->DBGroup);

        $page = $this->withSession($session)->get('admin/lost-sales');
        $page->assertOK();
        $page->assertSee('OS-ENQ-SAMPLE01');
        $page->assertSee('Customer Retention Dashboard');
        $page->assertSee('Complimentary Ultrasonic Frame');

        // Dispatch due care reminders -> creates in-app notification
        $beforeNotif = $db->table('customer_notifications')->countAllResults();
        $this->withSession($session)->post('admin/lost-sales/dispatch-care', [
            $csrfName => $security->getHash(),
        ])->assertRedirectTo(site_url('admin/lost-sales'));
        $this->assertGreaterThan($beforeNotif, $db->table('customer_notifications')->countAllResults());

        // Mark enquiry recovered
        $this->withSession($session)->post('admin/lost-sales/disposition/1', [
            $csrfName => $security->getHash(),
            'status'  => 'converted',
        ])->assertRedirectTo(site_url('admin/lost-sales'));

        $recSynced = $db->table('lost_sales_records')->where('enquiry_id', 1)->get()->getRowArray();
        $this->assertSame('recovered', $recSynced['recovery_status']);
        $this->assertGreaterThan(0, (float) $recSynced['recovered_amount']);
    }
}
