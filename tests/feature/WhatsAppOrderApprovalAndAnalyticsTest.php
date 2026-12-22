<?php

/**
 * FILE: WhatsAppOrderApprovalAndAnalyticsTest.php
 *
 * PURPOSE:
 * Verifies the WhatsApp (+91 9808393393) checkout redirect flow, Admin payment
 * verification & official TAX INVOICE unlock (without duplicate loyalty points),
 * 5-step delivery tracking, Admin Membership credit/referral awards, and
 * individual customer ledger records inside Admin Reports & Analytics.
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
final class WhatsAppOrderApprovalAndAnalyticsTest extends CIUnitTestCase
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

    private function adminSession(): array
    {
        return [
            'is_logged_in'     => true,
            'user_id'          => 1,
            'user_name'        => 'Optical Stop Owner',
            'user_email'       => 'admin@opticalstop.local',
            'user_role'        => 'admin',
            'user_permissions' => ['*'],
        ];
    }

    public function testWhatsAppCheckoutAdminApprovalTaxInvoiceAndTracking(): void
    {
        $security = service('security');
        $csrfName = $security->getTokenName();
        $custSess = $this->customerSession();
        $admSess  = $this->adminSession();
        $db       = Database::connect($this->DBGroup);

        // Checkout page must not offer online payment methods and must reference WhatsApp +91 9808393393
        $this->withSession($custSess)->post('customer/cart/add', [
            $csrfName    => $security->getHash(),
            'product_id' => 1,
            'quantity'   => 1,
        ])->assertRedirectTo(site_url('customer/cart'));

        $checkout = $this->withSession($custSess)->get('customer/checkout');
        $checkout->assertOK();
        $checkout->assertSee('+91 9808393393');
        $checkout->assertDontSee('Pay at Store Desk');

        // Place order without payment_method dropdown
        $place = $this->withSession($custSess)->post('customer/orders/place', [
            $csrfName          => $security->getHash(),
            'fulfillment_type' => 'delivery',
            'recipient_name'   => 'Riya Sharma',
            'phone'            => '9800000003',
            'address_line1'    => '42 Charkop Sector 3',
            'city'             => 'Mumbai',
            'state'            => 'Maharashtra',
            'postal_code'      => '400067',
        ]);
        $place->assertRedirect();

        $order = $db->table('orders')->where('customer_id', 1)->orderBy('id', 'DESC')->get()->getRowArray();
        $this->assertNotNull($order);
        $this->assertSame('pending_approval', $order['order_status']);
        $this->assertSame('pending', $order['payment_status']);
        $this->assertSame('whatsapp_approval', $order['payment_method']);

        // Points must NOT be credited before Admin payment approval (starts at 120 from seed)
        $memBefore = $db->table('memberships')->where('customer_id', 1)->get()->getRowArray();
        $this->assertSame(120, (int) $memBefore['points_balance']);

        // Order tracking shows WhatsApp button and delivery tracker
        $track = $this->withSession($custSess)->get('customer/orders/' . $order['order_number']);
        $track->assertOK();
        $track->assertSee('https://wa.me/919808393393?text=');
        $track->assertSee('WhatsApp Order Sent');
        $track->assertSee('Admin Approved');

        // Admin approves payment -> unlocks TAX INVOICE & credits points ONCE
        $this->withSession($admSess)->post('admin/orders/approve/' . $order['id'], [
            $csrfName           => $security->getHash(),
            'payment_reference' => 'WA-UTR-9988',
        ])->assertRedirectTo(site_url('admin/billing'));

        // Repeating approval must NOT double-credit loyalty points
        $this->withSession($admSess)->post('admin/orders/approve/' . $order['id'], [
            $csrfName => $security->getHash(),
        ])->assertRedirectTo(site_url('admin/billing'));

        $orderAfter = $db->table('orders')->where('id', $order['id'])->get()->getRowArray();
        $this->assertSame('confirmed', $orderAfter['order_status']);
        $this->assertSame('paid', $orderAfter['payment_status']);

        $memAfter = $db->table('memberships')->where('customer_id', 1)->get()->getRowArray();
        $this->assertSame(120 + (int) $orderAfter['points_earned'], (int) $memAfter['points_balance']);

        // Official TAX INVOICE matches required statutory sections & Amount In Words
        $invoice = $db->table('invoices')->where('order_id', $order['id'])->get()->getRowArray();
        $invPage = $this->withSession($custSess)->get('customer/invoices/' . $invoice['id']);
        $invPage->assertOK();
        $invPage->assertSee('TAX INVOICE');
        $invPage->assertSee('OPTICAL STOP');
        $invPage->assertSee('27AADCO1801A1ZM');
        $invPage->assertSee('Amount In Words:');
        $invPage->assertSee('CGST');
        $invPage->assertSee('SGST');
        $invPage->assertSee('Authorised Signatory');
    }

    public function testAdminMembershipCreditAndIndividualCustomerAnalyticsLedger(): void
    {
        $security = service('security');
        $csrfName = $security->getTokenName();
        $admSess  = $this->adminSession();
        $custSess = $this->customerSession();
        $db       = Database::connect($this->DBGroup);

        // Credit 150 loyalty points via Admin Membership
        $this->withSession($admSess)->post('admin/membership/credit', [
            $csrfName     => $security->getHash(),
            'customer_id' => 1,
            'points'      => 150,
            'reason'      => 'Studio Goodwill Bonus',
        ])->assertRedirectTo(site_url('admin/membership'));

        $mem = $db->table('memberships')->where('customer_id', 1)->get()->getRowArray();
        $this->assertSame(270, (int) $mem['points_balance']);

        // Customer Dashboard reflects updated balance immediately
        $this->withSession($custSess)->get('customer/dashboard')->assertSee('270 pts');

        // Admin Reports & Analytics displays Individual Customer Ledger, Feature Summaries & SVG Graphs
        $analytics = $this->withSession($admSess)->get('admin/analytics');
        $analytics->assertOK();
        $analytics->assertSee('14-Day Daily Sales Trend');
        $analytics->assertSee('Order Status Breakdown');
        $analytics->assertSee('Top Selling Eyewear &amp; Lenses');
        $analytics->assertSee('Feature-by-Feature Operations');
        $analytics->assertSee('Individual Customer Full Ledger');
        $analytics->assertSee('Riya Sharma');
        $analytics->assertSee('270 pts');
    }
}
