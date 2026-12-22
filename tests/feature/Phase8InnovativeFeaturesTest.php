<?php

/**
 * FILE: Phase8InnovativeFeaturesTest.php
 *
 * PURPOSE:
 * Verifies Phase 8 advanced customer experience modules: Frame Comparison,
 * Family Frame Voting (expiry & duplicate-vote blocking), Personal Style DNA
 * & Intelligent Recommendations, Digital Frame Passport privacy, and VTO hooks.
 *
 * LOCATION:
 * tests/feature/
 */

use App\Database\Seeds\AuthRbacSeeder;
use App\Database\Seeds\CatalogSeeder;
use App\Database\Seeds\CustomerFeaturesPhase8Seeder;
use App\Database\Seeds\CustomerPhase4Seeder;
use App\Models\FrameVotingModel;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;
use Config\Database;

/**
 * @internal
 */
final class Phase8InnovativeFeaturesTest extends CIUnitTestCase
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
        CustomerFeaturesPhase8Seeder::class,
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

    public function testFrameComparisonAndVirtualTryOnReadinessAttributes(): void
    {
        $detail = $this->get('product/obsidian-rectangle-acetate-frame');
        $detail->assertOK();
        $detail->assertSee('360°');
        $detail->assertSee('data-vto-ready="true"');

        $cmp = $this->get('compare?ids[]=1&ids[]=4');
        $cmp->assertOK();
        $cmp->assertSee('Obsidian Rectangle Acetate Frame');
        $cmp->assertSee('AeroPure Titanium Rimless Frame');
        $cmp->assertSee('52-18-142');
    }

    public function testFamilyFrameVotingEnforcesDuplicateAndExpiryRestrictions(): void
    {
        $security = service('security');
        $csrfName = $security->getTokenName();
        $session  = $this->customerSession();
        $db       = Database::connect($this->DBGroup);

        // Customer saves a 3D Virtual Try-On snapshot and creates poll
        $tinyPng = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';
        $this->withSession($session)->post('customer/frame-voting/save-tryon', [
            $csrfName          => $security->getHash(),
            'product_id'       => '1',
            'tryon_image_data' => $tinyPng,
        ])->assertRedirectTo(site_url('customer/frame-voting'));

        $this->withSession($session)->post('customer/frame-voting/create', [
            $csrfName       => $security->getHash(),
            'title'         => 'Office Glasses Poll',
            'valid_days'    => '5',
            'product_ids'   => ['1', '4'],
            'attach_tryons' => '1',
        ])->assertRedirectTo(site_url('customer/frame-voting'));

        $snapRow = $db->table('customer_tryon_snapshots')->where('customer_id', 1)->get()->getRowArray();
        $this->assertNotNull($snapRow, 'Try-On snapshot row was not saved');

        $pollRow = $db->table('frame_voting_links')->where('customer_id', 1)->orderBy('id', 'DESC')->get()->getRowArray();
        $this->assertNotNull($pollRow);
        $token = $pollRow['share_token'];

        $itemRows = $db->table('frame_voting_items')->where('voting_link_id', (int) $pollRow['id'])->get()->getResultArray();
        $this->assertNotEmpty($itemRows[0]['tryon_image_path'] ?? '', 'tryon_image_path empty: ' . json_encode($itemRows));

        // Public visitor opens poll, sees Try-On Look & Easy Share links
        $pub = $this->get('vote/' . $token);
        $pub->assertOK();
        $pub->assertSee('Office Glasses Poll');
        $pub->assertSee('Virtual Try-On Look');
        $pub->assertSee('https://wa.me/');
        $pub->assertSee('Share via Email');

        // Visitor casts vote via model with fixed fingerprint (tests cookie+IP deduplication)
        $votingModel = new FrameVotingModel();
        $firstVote   = $votingModel->castVote($token, 4, 'visitor-cookie-abc|127.0.0.1', 'Mom', 'Love the titanium!');
        $this->assertTrue($firstVote['ok']);

        // Second vote with same fingerprint is rejected
        $dupVote = $votingModel->castVote($token, 1, 'visitor-cookie-abc|127.0.0.1', 'Mom', 'Changed mind');
        $this->assertFalse($dupVote['ok']);
        $this->assertSame(1, $db->table('frame_votes')->where('voting_link_id', $pollRow['id'])->countAllResults());

        // Expired poll blocks voting
        $db->table('frame_voting_links')->where('id', $pollRow['id'])->update(['expires_at' => date('Y-m-d H:i:s', strtotime('-1 hour'))]);
        $expVote = $votingModel->castVote($token, 1, 'other-visitor|127.0.0.2', 'Dad', 'Late vote');
        $this->assertFalse($expVote['ok']);
    }

    public function testStyleDnaGeneratesRecommendationsAndSafePublicShareCard(): void
    {
        $security = service('security');
        $csrfName = $security->getTokenName();
        $session  = $this->customerSession();
        $db       = Database::connect($this->DBGroup);

        $this->withSession($session)->post('customer/style-dna/save', [
            $csrfName            => $security->getHash(),
            'preferred_shapes'   => ['Rimless'],
            'preferred_colors'   => ['Gunmetal Silver'],
            'preferred_material' => 'Titanium',
            'preferred_style'    => 'Minimalist Executive',
            'budget_max'         => '5000',
            'occasions'          => ['Office & Screen'],
        ])->assertRedirectTo(site_url('customer/style-dna'));

        $dnaPage = $this->withSession($session)->get('customer/style-dna');
        $dnaPage->assertOK();
        $dnaPage->assertSee('The Precision Minimalist');
        $dnaPage->assertSee('AeroPure Titanium Rimless Frame');

        $profile = $db->table('style_profiles')->where('customer_id', 1)->get()->getRowArray();
        $pubCard = $this->get('style-dna/' . $profile['share_token']);
        $pubCard->assertOK();
        $pubCard->assertSee('The Precision Minimalist');
        $pubCard->assertDontSee('customer@opticalstop.local');
    }

    public function testDigitalFramePassportIsPublicAndProtectsPersonalData(): void
    {
        $passport = $this->get('passport/OS-PAS-DEMO-1001');
        $passport->assertOK();
        $passport->assertSee('Verified Authentic Optical Stop Frame');
        $passport->assertSee('Obsidian Rectangle Acetate Frame');
        $passport->assertSee('SN-OS-1001-8842');
        $passport->assertDontSee('customer@opticalstop.local');
        $passport->assertDontSee('9800000003');
    }
}
