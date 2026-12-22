<?php

/**
 * FILE: Phase5AdminPanelTest.php
 *
 * PURPOSE:
 * Comprehensive feature & security tests for Phase 5 Admin Panel modules:
 * Owner Dashboard, Product/Brand/Category CRUD, Inventory & Negative-Stock
 * prevention, Supplier Purchases, Barcode Lookup & Scan Adjust, Counter Billing
 * with single-use Coupon validation & Return Restock, Staff/Permission creation,
 * Membership Rules, and Analytics.
 *
 * LOCATION:
 * tests/feature/
 */

use App\Database\Seeds\AdminPhase5Seeder;
use App\Database\Seeds\AuthRbacSeeder;
use App\Database\Seeds\CatalogSeeder;
use App\Database\Seeds\CustomerPhase4Seeder;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;
use Config\Database;

/**
 * @internal
 */
final class Phase5AdminPanelTest extends CIUnitTestCase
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
            'user_permissions' => ['admin.dashboard', 'admin.products', 'admin.inventory', 'admin.barcodes', 'admin.billing', 'admin.customers', 'admin.staff', 'admin.membership', 'admin.analytics'],
        ];
    }

    public function testAdminDashboardAndAnalyticsRenderRealMetrics(): void
    {
        $dash = $this->withSession($this->adminSession())->get('admin/dashboard');
        $dash->assertOK();
        $dash->assertSee('Total Revenue');
        $dash->assertSee('Inventory Health');
        $dash->assertSee('Best-Selling Frames');

        $analytics = $this->withSession($this->adminSession())->get('admin/analytics');
        $analytics->assertOK();
        $analytics->assertSee('Daily Sales');
        $analytics->assertSee('Retail Stock Value');
    }

    public function testProductCreationInventoryNegativeGuardAndSupplierPurchase(): void
    {
        $security = service('security');
        $csrfName = $security->getTokenName();
        $session  = $this->adminSession();
        $db       = Database::connect($this->DBGroup);

        // 1. Create product
        $this->withSession($session)->post('admin/products/store', [
            $csrfName       => $security->getHash(),
            'category_id'   => 1,
            'brand_id'      => 1,
            'sku'           => 'OS-TEST-9001',
            'name'          => 'Test Titanium Frame',
            'cost_price'    => '1200.00',
            'mrp'           => '2990.00',
            'selling_price' => '2490.00',
            'initial_stock' => 5,
            'reorder_level' => 2,
        ])->assertRedirectTo(site_url('admin/products'));

        $prod = $db->table('products')->where('sku', 'OS-TEST-9001')->get()->getRowArray();
        $this->assertNotNull($prod);

        // Auto-generated barcode exists
        $barcode = $db->table('product_barcodes')->where('product_id', $prod['id'])->get()->getRowArray();
        $this->assertNotNull($barcode);

        // 2. Reject negative stock adjustment (5 - 10 < 0)
        $this->withSession($session)->post('admin/inventory/adjust', [
            $csrfName       => $security->getHash(),
            'product_id'    => $prod['id'],
            'movement_type' => 'adjustment_out',
            'quantity'      => 10,
            'notes'         => 'Invalid over-deduction',
        ])->assertRedirectTo(site_url('admin/inventory'));

        $stockAfterFail = $db->table('product_stock')->where('product_id', $prod['id'])->get()->getRowArray();
        $this->assertSame(5, (int) $stockAfterFail['quantity_on_hand']);

        // 3. Supplier purchase (+10 units)
        $this->withSession($session)->post('admin/purchases/store', [
            $csrfName     => $security->getHash(),
            'supplier_id' => 1,
            'product_id'  => $prod['id'],
            'quantity'    => 10,
            'unit_cost'   => '1150.00',
            'notes'       => 'Restock batch',
        ])->assertRedirectTo(site_url('admin/inventory'));

        $stockAfterPurchase = $db->table('product_stock')->where('product_id', $prod['id'])->get()->getRowArray();
        $this->assertSame(15, (int) $stockAfterPurchase['quantity_on_hand']);
    }

    public function testBarcodeLookupBillingWithCouponAndReturnRestock(): void
    {
        $security = service('security');
        $csrfName = $security->getTokenName();
        $session  = $this->adminSession();
        $db       = Database::connect($this->DBGroup);

        // 1. Barcode lookup
        $lookup = $this->withSession($session)->get('admin/barcodes?code=OS8900000001');
        $lookup->assertOK();
        $lookup->assertSee('Obsidian Rectangle Acetate Frame');

        // 2. Counter billing using barcode + OPTICAL10 coupon (product #1 starts with 18 stock)
        $bill = $this->withSession($session)->post('admin/billing/create', [
            $csrfName        => $security->getHash(),
            'customer_id'    => 1,
            'barcode_value'  => 'OS8900000001',
            'product_id'     => 0,
            'quantity'       => 2,
            'lens_option'    => 'frame_only',
            'payment_method' => 'cash',
            'coupon_code'    => 'OPTICAL10',
        ]);
        $bill->assertRedirect();

        $stockAfterSale = $db->table('product_stock')->where('product_id', 1)->get()->getRowArray();
        $this->assertSame(16, (int) $stockAfterSale['quantity_on_hand']);

        // 3. Duplicate coupon reuse by same customer blocked
        $dupBill = $this->withSession($session)->post('admin/billing/create', [
            $csrfName        => $security->getHash(),
            'customer_id'    => 1,
            'barcode_value'  => 'OS8900000001',
            'product_id'     => 0,
            'quantity'       => 1,
            'lens_option'    => 'frame_only',
            'payment_method' => 'cash',
            'coupon_code'    => 'OPTICAL10',
        ]);
        $dupBill->assertRedirect();
        $stockUnchanged = $db->table('product_stock')->where('product_id', 1)->get()->getRowArray();
        $this->assertSame(16, (int) $stockUnchanged['quantity_on_hand']);

        // 4. Mark order returned -> restores 2 units back to 18
        $order = $db->table('orders')->where('customer_id', 1)->get()->getRowArray();
        $this->withSession($session)->post('admin/orders/status/' . $order['id'], [
            $csrfName      => $security->getHash(),
            'order_status' => 'returned',
        ])->assertRedirectTo(site_url('admin/billing'));

        $stockRestored = $db->table('product_stock')->where('product_id', 1)->get()->getRowArray();
        $this->assertSame(18, (int) $stockRestored['quantity_on_hand']);
    }

    public function testAdminCreatesStaffWithPermissionsAndManagesMembership(): void
    {
        $security = service('security');
        $csrfName = $security->getTokenName();
        $session  = $this->adminSession();
        $db       = Database::connect($this->DBGroup);

        // Create staff with subset of permissions
        $staffPerm = $db->table('permissions')->where('slug', 'staff.dashboard')->get()->getRowArray();
        $this->withSession($session)->post('admin/staff/store', [
            $csrfName     => $security->getHash(),
            'full_name'   => 'Meera Floor Lead',
            'email'       => 'meera.staff@example.com',
            'phone'       => '9811122233',
            'designation' => 'Optician',
            'department'  => 'Sales',
            'password'    => 'StaffPass123',
            'permissions' => [(string) $staffPerm['id']],
        ])->assertRedirectTo(site_url('admin/staff'));

        $this->withSession($session)->get('admin/staff')->assertSee('Meera Floor Lead');
        $this->withSession($session)->get('admin/customers')->assertSee('Riya Sharma');
        $this->withSession($session)->get('admin/membership')->assertSee('OPTICAL10');
    }
}
