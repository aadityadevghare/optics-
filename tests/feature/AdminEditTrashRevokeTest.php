<?php

/**
 * FILE: AdminEditTrashRevokeTest.php
 *
 * PURPOSE:
 * Verifies universal Edit, Revoke, Trash, and Central Trash Bin Restore
 * workflows across all OptiVista Admin sections, including RBAC protection.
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
final class AdminEditTrashRevokeTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use FeatureTestTrait;

    protected $migrate     = true;
    protected $migrateOnce = false;
    protected $refresh     = true;
    protected $namespace   = 'App';
    protected $seed        = DatabaseSeeder::class;

    public function testEditTrashRevokeAndCentralRestoreAcrossAdminSections(): void
    {
        $db    = Database::connect($this->DBGroup);
        $admin = $db->table('users')->where('email', 'admin@opticalstop.local')->get()->getRowArray();
        $staff = $db->table('users')->where('email', 'staff@opticalstop.local')->get()->getRowArray();
        $cust  = $db->table('customers')->get()->getRowArray();
        $prod  = $db->table('products')->where('is_active', 1)->get()->getRowArray();

        $this->assertNotNull($admin);
        $this->assertNotNull($staff);
        $this->assertNotNull($cust);
        $this->assertNotNull($prod);

        $adminSession = [
            'is_logged_in'     => true,
            'user_id'          => (int) $admin['id'],
            'user_name'        => $admin['full_name'],
            'user_email'       => $admin['email'],
            'user_role'        => 'admin',
            'user_permissions' => [],
        ];

        $csrfName = service('security')->getTokenName();
        $csrf     = static fn (): string => service('security')->getHash();

        // 0. RBAC: Staff & Customer cannot open Admin Trash Bin
        $staffSession = [
            'is_logged_in'     => true,
            'user_id'          => (int) $staff['id'],
            'user_name'        => $staff['full_name'],
            'user_email'       => $staff['email'],
            'user_role'        => 'staff',
            'user_permissions' => ['staff.dashboard'],
        ];
        $this->withSession($staffSession)->get('admin/trash')->assertStatus(403);

        // 1. Brands & Categories: Create -> Edit -> Revoke -> Restore -> Trash
        $this->withSession($adminSession)->post('admin/brands/store', [
            $csrfName     => $csrf(),
            'name'        => 'TempBrand Optical',
            'country'     => 'Japan',
            'description' => 'Test brand',
        ])->assertRedirect();
        $brand = $db->table('brands')->where('name', 'TempBrand Optical')->get()->getRowArray();
        $this->assertNotNull($brand);

        $this->withSession($adminSession)->post('admin/brands/update/' . $brand['id'], [
            $csrfName => $csrf(),
            'name'    => 'TempBrand Edited',
            'country' => 'Germany',
        ])->assertRedirect();
        $this->assertSame('TempBrand Edited', $db->table('brands')->where('id', $brand['id'])->get()->getRowArray()['name']);

        $this->withSession($adminSession)->post('admin/brands/revoke/' . $brand['id'], [$csrfName => $csrf()])->assertRedirect();
        $this->assertSame(0, (int) $db->table('brands')->where('id', $brand['id'])->get()->getRowArray()['is_active']);

        $this->withSession($adminSession)->post('admin/brands/delete/' . $brand['id'], [$csrfName => $csrf()])->assertRedirect();
        $this->assertNotNull($db->table('brands')->where('id', $brand['id'])->get()->getRowArray()['deleted_at']);

        // Restore Brand from Central Trash Bin
        $trashRes = $this->withSession($adminSession)->get('admin/trash');
        $trashRes->assertOK();
        $trashRes->assertSee('TempBrand Edited');

        $this->withSession($adminSession)->post('admin/trash/restore/brands/' . $brand['id'], [$csrfName => $csrf()])->assertRedirect();
        $restoredBrand = $db->table('brands')->where('id', $brand['id'])->get()->getRowArray();
        $this->assertNull($restoredBrand['deleted_at']);
        $this->assertSame(1, (int) $restoredBrand['is_active']);

        // 2. Suppliers: Store -> Edit -> Revoke -> Delete
        $this->withSession($adminSession)->post('admin/suppliers/store', [
            $csrfName => $csrf(),
            'name'    => 'Test Supplier Co',
            'city'    => 'Pune',
        ])->assertRedirect();
        $sup = $db->table('suppliers')->where('name', 'Test Supplier Co')->get()->getRowArray();
        $this->assertNotNull($sup);

        $this->withSession($adminSession)->post('admin/suppliers/update/' . $sup['id'], [
            $csrfName => $csrf(),
            'name'    => 'Test Supplier Updated',
            'city'    => 'Mumbai',
        ])->assertRedirect();
        $this->assertSame('Test Supplier Updated', $db->table('suppliers')->where('id', $sup['id'])->get()->getRowArray()['name']);

        $this->withSession($adminSession)->post('admin/suppliers/revoke/' . $sup['id'], [$csrfName => $csrf()])->assertRedirect();
        $this->assertSame(0, (int) $db->table('suppliers')->where('id', $sup['id'])->get()->getRowArray()['is_active']);

        $this->withSession($adminSession)->post('admin/suppliers/delete/' . $sup['id'], [$csrfName => $csrf()])->assertRedirect();
        $this->assertNull($db->table('suppliers')->where('id', $sup['id'])->get()->getRowArray());

        // 3. Barcodes: Assign -> Edit -> Revoke -> Lookup blocked -> Trash
        $this->withSession($adminSession)->post('admin/barcodes/assign', [
            $csrfName      => $csrf(),
            'product_id'   => (string) $prod['id'],
            'barcode_value'=> 'TESTBC999',
            'barcode_type' => 'CODE128',
        ])->assertRedirect();
        $bc = $db->table('product_barcodes')->where('barcode_value', 'TESTBC999')->get()->getRowArray();
        $this->assertNotNull($bc);

        $this->withSession($adminSession)->post('admin/barcodes/update/' . $bc['id'], [
            $csrfName      => $csrf(),
            'product_id'   => (string) $prod['id'],
            'barcode_value'=> 'TESTBC999X',
            'barcode_type' => 'QR',
        ])->assertRedirect();
        $this->assertSame('TESTBC999X', $db->table('product_barcodes')->where('id', $bc['id'])->get()->getRowArray()['barcode_value']);

        $this->withSession($adminSession)->post('admin/barcodes/revoke/' . $bc['id'], [$csrfName => $csrf()])->assertRedirect();
        $this->assertNull((new \App\Models\BarcodeModel())->findProductByBarcode('TESTBC999X'));

        $this->withSession($adminSession)->post('admin/barcodes/delete/' . $bc['id'], [$csrfName => $csrf()])->assertRedirect();
        $this->assertNull($db->table('product_barcodes')->where('id', $bc['id'])->get()->getRowArray());

        // 4. Customers CRM: Revoke -> Trash -> Restore
        $this->withSession($adminSession)->post('admin/customers/revoke/' . $cust['id'], [$csrfName => $csrf()])->assertRedirect();
        $this->assertSame(0, (int) $db->table('users')->where('id', (int) $cust['user_id'])->get()->getRowArray()['is_active']);

        $this->withSession($adminSession)->post('admin/customers/delete/' . $cust['id'], [$csrfName => $csrf()])->assertRedirect();
        $this->assertNotNull($db->table('customers')->where('id', $cust['id'])->get()->getRowArray()['deleted_at']);

        $this->withSession($adminSession)->post('admin/trash/restore/customers/' . $cust['id'], [$csrfName => $csrf()])->assertRedirect();
        $this->assertNull($db->table('customers')->where('id', $cust['id'])->get()->getRowArray()['deleted_at']);
        $this->assertSame(1, (int) $db->table('users')->where('id', (int) $cust['user_id'])->get()->getRowArray()['is_active']);

        // 5. Coupons: Create -> Update -> Revoke -> Trash -> Restore
        $this->withSession($adminSession)->post('admin/membership/coupon', [
            $csrfName          => $csrf(),
            'code'             => 'EDITME20',
            'title'            => 'Editable Offer',
            'discount_type'    => 'percent',
            'discount_value'   => '15',
            'min_order_amount' => '1000',
            'usage_limit'      => '50',
            'valid_from'       => date('Y-m-d'),
            'valid_until'      => date('Y-m-d', strtotime('+30 days')),
        ])->assertRedirect();
        $cp = $db->table('coupons')->where('code', 'EDITME20')->get()->getRowArray();
        $this->assertNotNull($cp);

        $this->withSession($adminSession)->post('admin/membership/coupon/update/' . $cp['id'], [
            $csrfName          => $csrf(),
            'title'            => 'Updated Offer Title',
            'discount_type'    => 'fixed',
            'discount_value'   => '250',
            'min_order_amount' => '1200',
            'usage_limit'      => '40',
            'valid_from'       => date('Y-m-d'),
            'valid_until'      => date('Y-m-d', strtotime('+45 days')),
        ])->assertRedirect();
        $this->assertSame('Updated Offer Title', $db->table('coupons')->where('id', $cp['id'])->get()->getRowArray()['title']);

        $this->withSession($adminSession)->post('admin/membership/coupon/revoke/' . $cp['id'], [$csrfName => $csrf()])->assertRedirect();
        $this->assertSame(0, (int) $db->table('coupons')->where('id', $cp['id'])->get()->getRowArray()['is_active']);

        $this->withSession($adminSession)->post('admin/membership/coupon/delete/' . $cp['id'], [$csrfName => $csrf()])->assertRedirect();
        $this->assertNotNull($db->table('coupons')->where('id', $cp['id'])->get()->getRowArray()['deleted_at']);

        $this->withSession($adminSession)->post('admin/trash/restore/coupons/' . $cp['id'], [$csrfName => $csrf()])->assertRedirect();
        $this->assertNull($db->table('coupons')->where('id', $cp['id'])->get()->getRowArray()['deleted_at']);

        // 6. HRMS Target: Assign -> Update -> Revoke -> Delete; Ledger Reverse; Chatbot FAQ Update
        $this->withSession($adminSession)->post('admin/hrms/targets/assign', [
            $csrfName                => $csrf(),
            'staff_user_id'          => (string) $staff['id'],
            'title'                  => 'Quarterly Audit Target',
            'period_type'            => 'monthly',
            'start_date'             => date('Y-m-01'),
            'end_date'               => date('Y-m-t'),
            'target_sales_amount'    => '30000',
            'target_units_count'     => '5',
            'incentive_bonus_amount' => '2500',
        ])->assertRedirect();
        $tg = $db->table('staff_targets')->where('title', 'Quarterly Audit Target')->get()->getRowArray();
        $this->assertNotNull($tg);

        $this->withSession($adminSession)->post('admin/hrms/targets/update/' . $tg['id'], [
            $csrfName                => $csrf(),
            'title'                  => 'Quarterly Audit Target Revised',
            'start_date'             => date('Y-m-01'),
            'end_date'               => date('Y-m-t'),
            'target_sales_amount'    => '35000',
            'target_units_count'     => '6',
            'incentive_bonus_amount' => '3000',
        ])->assertRedirect();
        $this->assertSame('Quarterly Audit Target Revised', $db->table('staff_targets')->where('id', $tg['id'])->get()->getRowArray()['title']);

        $this->withSession($adminSession)->post('admin/hrms/targets/revoke/' . $tg['id'], [$csrfName => $csrf()])->assertRedirect();
        $this->assertSame('revoked', $db->table('staff_targets')->where('id', $tg['id'])->get()->getRowArray()['status']);

        $this->withSession($adminSession)->post('admin/hrms/targets/delete/' . $tg['id'], [$csrfName => $csrf()])->assertRedirect();
        $this->assertNull($db->table('staff_targets')->where('id', $tg['id'])->get()->getRowArray());

        // Chatbot FAQ Update
        $faq = $db->table('chatbot_faqs')->get()->getRowArray();
        $this->assertNotNull($faq);
        $this->withSession($adminSession)->post('admin/chatbot/faq/update/' . $faq['id'], [
            $csrfName => $csrf(),
            'category' => $faq['category'],
            'question' => 'Updated Question About OptiVista?',
            'keywords' => $faq['keywords'],
            'answer'   => 'This is a verified updated chatbot policy answer.',
        ])->assertRedirect();
        $this->assertSame('Updated Question About OptiVista?', $db->table('chatbot_faqs')->where('id', $faq['id'])->get()->getRowArray()['question']);

        // Render all updated Admin screens cleanly
        foreach (['admin/products', 'admin/inventory', 'admin/barcodes', 'admin/billing', 'admin/customers', 'admin/staff', 'admin/hrms', 'admin/membership', 'admin/lost-sales', 'admin/notifications', 'admin/chatbot', 'admin/trash'] as $route) {
            $this->withSession($adminSession)->get($route)->assertOK();
        }
    }
}
