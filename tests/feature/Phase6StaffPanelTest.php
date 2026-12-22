<?php

/**
 * FILE: Phase6StaffPanelTest.php
 *
 * PURPOSE:
 * Comprehensive feature and permission-security tests for Phase 6 Staff Panel:
 * Dashboard & Assigned Tasks, Walk-In Registration & Search, Barcode Lookup,
 * Counter Sales, Consented Enquiries & Follow-ups, Repairs/Care, and granular
 * `user_permissions` enforcement (HTTP 403 when revoked).
 *
 * LOCATION:
 * tests/feature/
 */

use App\Database\Seeds\AdminPhase5Seeder;
use App\Database\Seeds\AuthRbacSeeder;
use App\Database\Seeds\CatalogSeeder;
use App\Database\Seeds\CustomerPhase4Seeder;
use App\Database\Seeds\StaffPhase6Seeder;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;
use Config\Database;

/**
 * @internal
 */
final class Phase6StaffPanelTest extends CIUnitTestCase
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
    ];

    /**
     * @param list<string> $permissions
     *
     * @return array<string, mixed>
     */
    private function staffSession(array $permissions = ['staff.dashboard', 'staff.customers', 'staff.barcode', 'staff.sales', 'staff.enquiries', 'staff.services']): array
    {
        return [
            'is_logged_in'     => true,
            'user_id'          => 2,
            'user_name'        => 'Aarav Optician',
            'user_email'       => 'staff@opticalstop.local',
            'user_role'        => 'staff',
            'user_permissions' => $permissions,
        ];
    }

    public function testStaffDashboardTasksBarcodeAndCustomerRegistration(): void
    {
        $security = service('security');
        $csrfName = $security->getTokenName();
        $session  = $this->staffSession();

        // 1. Staff dashboard & task completion
        $dash = $this->withSession($session)->get('staff/dashboard');
        $dash->assertOK();
        $dash->assertSee('Verify Morning Spectacles Rack Barcodes');

        $this->withSession($session)->post('staff/tasks/update/1', [
            $csrfName => $security->getHash(),
            'status'  => 'completed',
        ])->assertRedirectTo(site_url('staff/dashboard'));

        // 2. Barcode lookup
        $lookup = $this->withSession($session)->get('staff/barcode?code=OS8900000001');
        $lookup->assertOK();
        $lookup->assertSee('Obsidian Rectangle Acetate Frame');

        // 3. Walk-in customer registration
        $this->withSession($session)->post('staff/customers/register', [
            $csrfName   => $security->getHash(),
            'full_name' => 'WalkIn Guest',
            'email'     => 'walkin.guest@example.com',
            'phone'     => '9876501234',
        ])->assertRedirect();

        $search = $this->withSession($session)->get('staff/customers?q=walkin.guest@example.com');
        $search->assertOK();
        $search->assertSee('WalkIn Guest');
    }

    public function testStaffCounterSalesAndConsentMandatoryEnquiries(): void
    {
        $security = service('security');
        $csrfName = $security->getTokenName();
        $session  = $this->staffSession();
        $db       = Database::connect($this->DBGroup);

        // 1. Counter sale via barcode
        $bill = $this->withSession($session)->post('staff/sales/bill', [
            $csrfName        => $security->getHash(),
            'customer_id'    => 1,
            'barcode_value'  => 'OS8900000001',
            'product_id'     => 0,
            'quantity'       => 1,
            'lens_option'    => 'frame_only',
            'payment_method' => 'cash',
        ]);
        $bill->assertRedirect();

        $order = $db->table('orders')->where('staff_user_id', 2)->get()->getRowArray();
        $this->assertNotNull($order);

        // 2. Enquiry without consent is rejected (no new enquiry created)
        $beforeCount = $db->table('customer_enquiries')->countAllResults();
        $this->withSession($session)->post('staff/enquiries/store', [
            $csrfName          => $security->getHash(),
            'customer_id'      => 1,
            'followup_date'    => date('Y-m-d', strtotime('+1 day')),
            'followup_channel' => 'phone',
        ])->assertRedirect();
        $this->assertSame($beforeCount, $db->table('customer_enquiries')->countAllResults());

        // 3. Consented enquiry with liked frames succeeds & follow-up converts
        $this->withSession($session)->post('staff/enquiries/store', [
            $csrfName          => $security->getHash(),
            'customer_id'      => 1,
            'consent_given'    => '1',
            'budget_range'     => '₹2,500',
            'liked_products'   => ['1', '2'],
            'followup_date'    => date('Y-m-d', strtotime('+2 days')),
            'followup_channel' => 'whatsapp',
            'notes'            => 'Customer consented for frame quote',
        ])->assertRedirectTo(site_url('staff/enquiries'));

        $this->assertSame($beforeCount + 1, $db->table('customer_enquiries')->countAllResults());

        $this->withSession($session)->post('staff/followups/update/1', [
            $csrfName => $security->getHash(),
            'outcome' => 'converted_to_sale',
            'notes'   => 'Customer returned and purchased',
        ])->assertRedirectTo(site_url('staff/enquiries'));

        $enq = $db->table('customer_enquiries')->where('id', 1)->get()->getRowArray();
        $this->assertSame('converted', $enq['status']);
    }

    public function testRevokedStaffPermissionBlocksRouteWith403(): void
    {
        $db = Database::connect($this->DBGroup);
        // Revoke staff.sales from staff user #2 in DB (AuthFilter syncs permissions from DB)
        $salesPerm = $db->table('permissions')->where('slug', 'staff.sales')->get()->getRowArray();
        $db->table('user_permissions')->insert([
            'user_id'       => 2,
            'permission_id' => (int) $salesPerm['id'],
            'is_granted'    => 0,
            'created_at'    => date('Y-m-d H:i:s'),
            'updated_at'    => date('Y-m-d H:i:s'),
        ]);

        $session = $this->staffSession();
        // Dashboard still allowed (200)
        $this->withSession($session)->get('staff/dashboard')->assertOK();
        // Sales blocked by server-side enforcePermission() -> 403
        $this->withSession($session)->get('staff/sales')->assertStatus(403);
    }
}
