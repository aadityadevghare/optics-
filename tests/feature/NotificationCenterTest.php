<?php

/**
 * FILE: NotificationCenterTest.php
 *
 * PURPOSE:
 * Verifies the Admin Multi-Channel Notification Center (`/admin/notifications`),
 * manual post-purchase queuing after orders, multi-channel dispatch across Web,
 * Email (`mailto:`), and WhatsApp (`wa.me`), and Admin mode toggling.
 *
 * LOCATION:
 * tests/feature/
 */

use App\Database\Seeds\AdminPhase5Seeder;
use App\Database\Seeds\AuthRbacSeeder;
use App\Database\Seeds\CatalogSeeder;
use App\Models\OrderModel;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;
use Config\Database;

/**
 * @internal
 */
final class NotificationCenterTest extends CIUnitTestCase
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
        AdminPhase5Seeder::class,
    ];

    public function testPostPurchaseManualQueueAndAdminMultiChannelDispatch(): void
    {
        $db       = Database::connect($this->DBGroup);
        $security = service('security');
        $csrfName = $security->getTokenName();

        $customer = $db->table('customers')->get()->getRowArray();
        $product  = $db->table('products')->where('sku', 'OS-SP-1001')->get()->getRowArray();
        $this->assertNotNull($customer);
        $this->assertNotNull($product);

        // 1. Complete a POS sale (default mode = manual review queue)
        $orderRes = (new OrderModel())->createPosSaleOrder(
            (int) $customer['id'],
            1,
            [['product_id' => (int) $product['id'], 'quantity' => 1, 'lens_option' => 'frame_only']],
            ['payment_method' => 'cash', 'payment_reference' => 'CASH-TEST', 'notes' => 'POS counter test']
        );
        $this->assertTrue($orderRes['ok']);

        $draft = $db->table('notification_dispatches')
            ->where('customer_id', (int) $customer['id'])
            ->where('dispatch_status', 'pending_review')
            ->orderBy('id', 'DESC')
            ->get()
            ->getRowArray();
        $this->assertNotNull($draft);
        $this->assertStringContainsString($orderRes['order_number'], (string) $draft['title']);

        // 2. Admin visits /admin/notifications and sees pending draft
        $adminSession = [
            'is_logged_in'     => true,
            'user_id'          => 1,
            'user_name'        => 'Optical Stop Owner',
            'user_email'       => 'admin@opticalstop.local',
            'user_role'        => 'admin',
            'user_permissions' => ['*'],
        ];

        $page = $this->withSession($adminSession)->get('admin/notifications');
        $page->assertOK();
        $page->assertSee('Multi-Channel Notification Center');
        $page->assertSee($orderRes['order_number']);

        // 3. Admin approves and dispatches draft across Web, Email, and WhatsApp
        $this->withSession($adminSession)->post('admin/notifications/dispatch-draft/' . $draft['id'], [
            $csrfName       => $security->getHash(),
            'title'         => 'Order Ready: ' . $orderRes['order_number'],
            'message'       => 'Your frame is fitted and ready for pickup!',
            'send_web'      => '1',
            'send_email'    => '1',
            'send_whatsapp' => '1',
        ])->assertRedirectTo(site_url('admin/notifications'));

        $dispatched = $db->table('notification_dispatches')->where('id', (int) $draft['id'])->get()->getRowArray();
        $this->assertSame('dispatched', $dispatched['dispatch_status']);
        $this->assertSame('sent', $dispatched['web_status']);
        $this->assertSame('manual_ready', $dispatched['email_status']);
        $this->assertSame('manual_ready', $dispatched['whatsapp_status']);
        $this->assertStringContainsString('https://wa.me/', (string) $dispatched['whatsapp_url']);
        $this->assertStringContainsString('mailto:', (string) $dispatched['mailto_url']);

        $webRow = $db->table('customer_notifications')
            ->where('customer_id', (int) $customer['id'])
            ->where('title', 'Order Ready: ' . $orderRes['order_number'])
            ->get()
            ->getRowArray();
        $this->assertNotNull($webRow);

        // 4. Admin sends a custom manual notification + toggles workflow mode
        $this->withSession($adminSession)->post('admin/notifications/send', [
            $csrfName       => $security->getHash(),
            'customer_id'   => $customer['id'],
            'category'      => 'care',
            'title'         => 'Complimentary Lens Alignment Check',
            'message'       => 'Drop by Optical Stop this weekend for complimentary ultrasonic cleaning.',
            'send_web'      => '1',
            'send_whatsapp' => '1',
        ])->assertRedirectTo(site_url('admin/notifications'));

        $this->withSession($adminSession)->post('admin/notifications/mode', [
            $csrfName            => $security->getHash(),
            'post_purchase_mode' => 'auto',
        ])->assertRedirectTo(site_url('admin/notifications'));

        $modeRow = $db->table('system_settings')->where('setting_key', 'post_purchase_notification_mode')->get()->getRowArray();
        $this->assertSame('auto', $modeRow['setting_value']);
    }
}
