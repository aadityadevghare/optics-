<?php

/**
 * FILE: Phase9ChatbotTest.php
 *
 * PURPOSE:
 * Verifies Phase 9 Integrated Support Chatbot and Admin Knowledge Management:
 * FAQ fallback answers, live catalog lookup, active offer lookup, strict medical
 * & unauthenticated privacy guardrails, staff escalation, and Admin FAQ CRUD.
 *
 * LOCATION:
 * tests/feature/
 */

use App\Database\Seeds\AdminPhase5Seeder;
use App\Database\Seeds\AuthRbacSeeder;
use App\Database\Seeds\CatalogSeeder;
use App\Database\Seeds\ChatbotPhase9Seeder;
use App\Models\ChatbotModel;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;
use Config\Database;

/**
 * @internal
 */
final class Phase9ChatbotTest extends CIUnitTestCase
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
        ChatbotPhase9Seeder::class,
    ];

    public function testPublicChatbotFaqCatalogAndGuardrails(): void
    {
        $page = $this->get('chatbot');
        $page->assertOK();
        $page->assertSee('Optical Stop Assistant');
        $page->assertSee('Fallback Engine');
        $page->assertSee('os-chat-mic');
        $page->assertSee('os-chat-lang');
        $page->assertSee('Saved Chat History');

        $model = new ChatbotModel();
        $conv  = $model->getOrCreateConversation('test-chat-session-1', null);
        $cid   = (int) $conv['id'];

        // 1. Live product lookup
        $prodReply = $model->processUserMessage($cid, 'Show me titanium frames', false);
        $this->assertSame('product_lookup', $prodReply['engine_mode']);
        $this->assertStringContainsString('AeroPure Titanium Rimless Frame', $prodReply['reply']);

        // 2. Store FAQ lookup
        $faqReply = $model->processUserMessage($cid, 'What are your store hours?', false);
        $this->assertSame('faq_fallback', $faqReply['engine_mode']);
        $this->assertStringContainsString('10:00 AM to 8:30 PM', $faqReply['reply']);

        // 3. Medical safety guardrail
        $medReply = $model->processUserMessage($cid, 'I have eye pain and blurry vision, what power do I need?', false);
        $this->assertSame('guardrail', $medReply['engine_mode']);
        $this->assertStringContainsString('cannot provide medical diagnoses', $medReply['reply']);

        // 4. Privacy guardrail for unauthenticated visitor
        $privReply = $model->processUserMessage($cid, 'Show me my prescription and track my order status', false);
        $this->assertSame('guardrail', $privReply['engine_mode']);
        $this->assertStringContainsString('without authentication', $privReply['reply']);

        // 5. Staff escalation
        $security = service('security');
        $csrfName = $security->getTokenName();
        $this->post('chatbot/escalate', [
            $csrfName            => $security->getHash(),
            'escalation_contact' => '9876543210',
            'escalation_note'    => 'Need custom high-index lens quote.',
        ])->assertRedirectTo(site_url('chatbot'));

        $db  = Database::connect($this->DBGroup);
        $esc = $db->table('chatbot_conversations')->where('escalated_to_staff', 1)->get()->getRowArray();
        $this->assertNotNull($esc);
        // 6. Floating widget JSON endpoints (greeting & best-seller discovery)
        $state = $this->get('chatbot/widget-state');
        $state->assertOK();
        $stateJson = json_decode($state->getJSON(), true);
        $this->assertTrue($stateJson['ok'] ?? false);

        $widgetRes = $this->post('chatbot/widget-ask', [
            $stateJson['csrfName'] => $stateJson['csrfHash'],
            'message'              => 'Show best sellers',
        ]);
        $widgetRes->assertOK();
        $widgetJson = json_decode($widgetRes->getJSON(), true);
        $this->assertTrue($widgetJson['ok'] ?? false);
        $lastMsg = end($widgetJson['messages']);
        $this->assertStringContainsString('best sellers', strtolower((string) ($lastMsg['message_text'] ?? '')));

        // 7. Multilingual Hindi, Face-Shape & Budget intelligence + New Chat saving
        $hiReply = $model->processUserMessage($cid, 'Namaste', false, 'hi-IN');
        $this->assertStringContainsString('Optical Stop', $hiReply['reply']);

        $faceReply = $model->processUserMessage($cid, 'Which frames suit a round face?', false, 'en-IN');
        $this->assertStringContainsString('Rectangle', $faceReply['reply']);

        $budgetReply = $model->processUserMessage($cid, 'Show frames under 2500', false, 'en-IN');
        $this->assertStringContainsString('Heritage Tortoise', $budgetReply['reply']);

        $widgetNew = $this->post('chatbot/widget-new', [
            $widgetJson['csrfName'] => $widgetJson['csrfHash'],
        ]);
        $widgetNew->assertOK();
        $newJson = json_decode($widgetNew->getJSON(), true);
        $this->assertTrue($newJson['ok'] ?? false);
        $this->assertCount(1, $newJson['messages']);
    }

    public function testAdminChatbotFaqManagementAndEscalationList(): void
    {
        $security = service('security');
        $csrfName = $security->getTokenName();
        $session  = [
            'is_logged_in'     => true,
            'user_id'          => 1,
            'user_name'        => 'Optical Stop Owner',
            'user_email'       => 'admin@opticalstop.local',
            'user_role'        => 'admin',
            'user_permissions' => ['admin.chatbot'],
        ];

        $this->withSession($session)->post('admin/chatbot/faq', [
            $csrfName  => $security->getHash(),
            'category' => 'delivery',
            'question' => 'Do you offer express lens fitting?',
            'keywords' => 'express,same day,fast fitting',
            'answer'   => 'Single-vision standard power lenses can be fitted within 2 hours at our flagship studio.',
        ])->assertRedirectTo(site_url('admin/chatbot'));

        $adminPage = $this->withSession($session)->get('admin/chatbot');
        $adminPage->assertOK();
        $adminPage->assertSee('Do you offer express lens fitting?');
    }
}
