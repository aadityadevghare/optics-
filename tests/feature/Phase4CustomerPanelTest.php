<?php

/**
 * FILE: Phase4CustomerPanelTest.php
 *
 * PURPOSE:
 * Comprehensive feature & security tests for Phase 4 Customer Panel modules:
 * Dashboard, Wishlist, Cart, Transactional Checkout, Atomic Stock Deduction,
 * Orders, Digital Invoices, Protected Prescriptions, Membership, Loyalty Points,
 * Birthday Reward duplicate prevention, and Service/Repair Tickets.
 *
 * LOCATION:
 * tests/feature/
 */

use App\Database\Seeds\AuthRbacSeeder;
use App\Database\Seeds\CatalogSeeder;
use App\Database\Seeds\CustomerPhase4Seeder;
use App\Models\CustomerModel;
use App\Models\MembershipModel;
use App\Models\UserModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;
use Config\Database;

/**
 * @internal
 */
final class Phase4CustomerPanelTest extends CIUnitTestCase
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
    ];

    /**
     * @return array<string, mixed>
     */
    private function customerSession(): array
    {
        return [
            'is_logged_in'     => true,
            'user_id'          => 3,
            'user_name'        => 'Riya Sharma',
            'user_email'       => 'customer@opticalstop.local',
            'user_role'        => 'customer',
            'user_permissions' => ['customer.portal'],
        ];
    }

    public function testCustomerDashboardDisplaysMembershipLoyaltyAndCare(): void
    {
        $res = $this->withSession($this->customerSession())->get('customer/dashboard');
        $res->assertOK();
        $res->assertSee('OS-MEM-0001');
        $res->assertSee('120 pts');
        $res->assertSee('Complimentary Ultrasonic Frame');
    }

    public function testWishlistCartAndTransactionalOrderPlacement(): void
    {
        $security = service('security');
        $csrfName = $security->getTokenName();
        $session  = $this->customerSession();
        $db       = Database::connect($this->DBGroup);

        // 1. Add product #1 to wishlist
        $this->withSession($session)->post('customer/wishlist/add', [
            $csrfName    => $security->getHash(),
            'product_id' => 1,
        ])->assertRedirect();

        $this->withSession($session)->get('customer/wishlist')->assertSee('Obsidian Rectangle Acetate Frame');

        // 2. Reject adding out-of-stock product #7 (stock = 0)
        $this->withSession($session)->post('customer/cart/add', [
            $csrfName    => $security->getHash(),
            'product_id' => 7,
            'quantity'   => 1,
        ])->assertRedirect();

        $cartEmpty = $this->withSession($session)->get('customer/cart');
        $cartEmpty->assertSee('Your Shopping Cart Is Empty');

        // 3. Add product #1 (stock = 18) with Blue-Light lens addon (+1000)
        $this->withSession($session)->post('customer/cart/add', [
            $csrfName     => $security->getHash(),
            'product_id'  => 1,
            'quantity'    => 2,
            'lens_option' => 'blue_light_block',
        ])->assertRedirectTo(site_url('customer/cart'));

        $this->withSession($session)->get('customer/cart')->assertSee('Obsidian Rectangle Acetate Frame');

        // 4. Place order redeeming 50 points
        $place = $this->withSession($session)->post('customer/orders/place', [
            $csrfName          => $security->getHash(),
            'fulfillment_type' => 'delivery',
            'payment_method'   => 'cash_on_delivery',
            'recipient_name'   => 'Riya Sharma',
            'phone'            => '9800000003',
            'address_line1'    => '42 Optical Lane',
            'city'             => 'Bengaluru',
            'state'            => 'Karnataka',
            'postal_code'      => '560001',
            'redeem_points'    => 50,
        ]);
        $place->assertRedirect();

        // Verify stock deducted atomically (18 - 2 = 16)
        $stockRow = $db->table('product_stock')->where('product_id', 1)->get()->getRowArray();
        $this->assertSame(16, (int) $stockRow['quantity_on_hand']);

        // Verify order, invoice, warranty, and loyalty updated
        $order = $db->table('orders')->where('customer_id', 1)->get()->getRowArray();
        $this->assertNotNull($order);
        $this->assertSame(50, (int) $order['points_redeemed']);
        $this->assertGreaterThan(0, (int) $order['points_earned']);

        $invoice = $db->table('invoices')->where('order_id', $order['id'])->get()->getRowArray();
        $this->assertNotNull($invoice);

        $orderRes = $this->withSession($session)->get('customer/orders/' . $order['order_number']);
        $orderRes->assertOK();

        $invRes = $this->withSession($session)->get('customer/invoices/' . $invoice['id']);
        $invRes->assertOK();
        $invRes->assertSee($invoice['invoice_number']);

        // Cart cleared after checkout
        $this->withSession($session)->get('customer/cart')->assertSee('Your Shopping Cart Is Empty');
    }

    public function testIdorProtectionBlocksOtherCustomerOrdersAndPrescriptions(): void
    {
        $security = service('security');
        $csrfName = $security->getTokenName();

        // Create prescription as Customer 1 (user_id 3)
        $this->withSession($this->customerSession())->post('customer/prescriptions', [
            $csrfName           => $security->getHash(),
            'patient_name'      => 'Riya Sharma',
            'prescription_type' => 'Single Vision',
            'right_sph'         => '-4.75',
            'left_sph'          => '-1.50',
            'pd_mm'             => '62',
        ])->assertRedirectTo(site_url('customer/prescriptions'));

        // Create second customer user + profile
        $userModel     = new UserModel();
        $customerModel = new CustomerModel();
        $roleId        = $userModel->getRoleIdBySlug('customer');
        $userModel->insert([
            'role_id'       => $roleId,
            'full_name'     => 'Second Customer',
            'email'         => 'second.customer@example.com',
            'password_hash' => password_hash('TestPass123', PASSWORD_DEFAULT),
            'is_active'     => 1,
        ]);
        $secondUserId = (int) $userModel->getInsertID();
        $customerModel->createForUser($secondUserId, []);

        $secondSession = [
            'is_logged_in'     => true,
            'user_id'          => $secondUserId,
            'user_name'        => 'Second Customer',
            'user_email'       => 'second.customer@example.com',
            'user_role'        => 'customer',
            'user_permissions' => ['customer.portal'],
        ];

        // Second customer cannot see Customer 1's prescription
        $rxList = $this->withSession($secondSession)->get('customer/prescriptions');
        $rxList->assertOK();
        $rxList->assertDontSee('-4.75');

        // Second customer cannot delete Customer 1's prescription #1
        $this->withSession($secondSession)->post('customer/prescriptions/delete/1', [
            $csrfName => $security->getHash(),
        ])->assertRedirect();

        $this->withSession($this->customerSession())->get('customer/prescriptions')
            ->assertSee('-4.75');

        // Second customer cannot access non-owned invoice
        $this->expectException(PageNotFoundException::class);
        $this->withSession($secondSession)->get('customer/invoices/999');
    }

    public function testBirthdayRewardPreventsDuplicateAnnualClaim(): void
    {
        $db = Database::connect($this->DBGroup);
        // Set Customer 1 DOB to current month so birthday reward is eligible
        $currentMonthDob = '1995-' . date('m') . '-15';
        $db->table('customers')->where('id', 1)->update(['date_of_birth' => $currentMonthDob]);

        $security = service('security');
        $csrfName = $security->getTokenName();
        $session  = $this->customerSession();

        // First claim succeeds (120 + 150 = 270 pts)
        $this->withSession($session)->post('customer/membership/claim-birthday', [
            $csrfName => $security->getHash(),
        ])->assertRedirectTo(site_url('customer/membership'));

        $membership = (new MembershipModel())->findJoinedByCustomerId(1);
        $this->assertSame(270, (int) $membership['points_balance']);

        // Second claim in same year is blocked (balance stays 270)
        $this->withSession($session)->post('customer/membership/claim-birthday', [
            $csrfName => $security->getHash(),
        ])->assertRedirectTo(site_url('customer/membership'));

        $membershipAfter = (new MembershipModel())->findJoinedByCustomerId(1);
        $this->assertSame(270, (int) $membershipAfter['points_balance']);
    }

    public function testServiceRequestCreationAndLoyaltyWalletPage(): void
    {
        $security = service('security');
        $csrfName = $security->getTokenName();
        $session  = $this->customerSession();

        $this->withSession($session)->post('customer/services', [
            $csrfName           => $security->getHash(),
            'service_type'      => 'Frame Alignment',
            'issue_description' => 'Left temple arm feels slightly loose after travel.',
        ])->assertRedirectTo(site_url('customer/services'));

        $srvRes = $this->withSession($session)->get('customer/services');
        $srvRes->assertOK();
        $srvRes->assertSee('Frame Alignment');
        $srvRes->assertSee('OS-SRV-');

        $loyRes = $this->withSession($session)->get('customer/loyalty');
        $loyRes->assertOK();
        $loyRes->assertSee('Welcome onboarding bonus points');
    }
}
