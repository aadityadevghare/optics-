<?php

/**
 * FILE: Phase1FoundationTest.php
 *
 * PURPOSE:
 * Verifies Phase 1 foundation routes, layouts, custom error views, security
 * settings (`autoRoute = false`, global CSRF), and `format_inr()` helper.
 *
 * LOCATION:
 * tests/feature/
 */

use App\Database\Seeds\CatalogSeeder;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;
use Config\Filters;
use Config\Routing;

/**
 * @internal
 */
final class Phase1FoundationTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use FeatureTestTrait;

    protected $migrate   = true;
    protected $namespace = 'App';
    protected $seed      = CatalogSeeder::class;

    public function testPublicHomeRouteRendersStorefrontShell(): void
    {
        $result = $this->get('/');

        $result->assertOK();
        $result->assertSee('OPTICAL STOP');
        $result->assertSee('Precision Eyewear, Tailored for Your Vision.');
        $result->assertDontSee('Optical Stop Platform Status');
        $result->assertSee('NEW ARRIVALS');
        $result->assertSee('EYEGLASSES');
        $result->assertSee('SUNGLASSES');
        $result->assertSee('CONTACTS');
        $result->assertSee('MEN Eyeglasses');
        $result->assertSee('WOMEN Eyeglasses');
        $result->assertSee('Find a Store Near You');
        $result->assertSee('BOOK YOUR FREE EYE TEST');
        $result->assertSee('All Eyewear');
    }

    public function testAboutAndContactRoutesRender(): void
    {
        $about = $this->get('about');
        $about->assertOK();
        $about->assertSee('About Optical Stop');

        $contact = $this->get('contact');
        $contact->assertOK();
        $contact->assertSee('Optical Stop Flagship Store');
    }

    public function testSystemHealthRouteRendersWithoutSecrets(): void
    {
        $health = $this->get('system-health');
        $health->assertOK();
        $health->assertSee('Optical Stop System Health');
        $health->assertSee('PHP Runtime');
        $health->assertSee('CodeIgniter 4 Core');
        $health->assertDontSee('encryption.key');
    }

    public function testUnknownRouteReturnsNotFoundWithAutoRouteDisabled(): void
    {
        $routing = new Routing();
        $this->assertFalse($routing->autoRoute);

        $this->expectException(\CodeIgniter\Exceptions\PageNotFoundException::class);
        $this->get('HomeController/index');
    }

    public function testCustomErrorViewsRenderCleanly(): void
    {
        foreach (['error_404', 'error_403', 'error_500', 'error_db', 'session_expired'] as $errorView) {
            $html = view('errors/html/' . $errorView);
            $this->assertStringContainsString('OPTICAL STOP', $html);
        }
    }

    public function testGlobalCsrfAndSecureHeadersAreEnabled(): void
    {
        $filters = new Filters();
        $this->assertContains('csrf', $filters->globals['before']);
        $this->assertContains('secureheaders', $filters->globals['after']);
    }

    public function testCurrencyHelperFormatsInr(): void
    {
        $this->assertSame('₹1,250.00', format_inr(1250));
        $this->assertSame('₹999', format_inr(999, false));
    }

    public function testAllPanelLayoutsRenderCleanly(): void
    {
        foreach (['layouts/main', 'layouts/customer_layout', 'layouts/admin_layout', 'layouts/staff_layout'] as $layout) {
            $output = view($layout, ['pageTitle' => 'Test Layout']);
            $this->assertStringContainsString('OPTICAL STOP', $output);
        }
    }
}
