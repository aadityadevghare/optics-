<?php

/**
 * FILE: SeoAeoTest.php
 *
 * PURPOSE:
 * Verifies technical SEO and Answer Engine Optimization (AEO) across OptiVista:
 * XML Sitemap, llms.txt, canonical URLs, Open Graph tags, noindex directives
 * on private/auth routes, semantic H1 tags, and Schema.org JSON-LD graphs.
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
final class SeoAeoTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use FeatureTestTrait;

    protected $migrate     = true;
    protected $migrateOnce = false;
    protected $refresh     = true;
    protected $namespace   = 'App';
    protected $seed        = DatabaseSeeder::class;

    public function testSitemapAndLlmsEndpointsReturnLiveCatalogData(): void
    {
        $sitemap = $this->get('sitemap.xml');
        $sitemap->assertOK();
        $xml = (string) $sitemap->response()->getBody();
        $this->assertStringContainsString('<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">', $xml);
        $this->assertStringContainsString('/shop</loc>', $xml);
        $this->assertStringContainsString('/stores</loc>', $xml);
        $this->assertStringContainsString('/product/', $xml);

        $llms = $this->get('llms.txt');
        $llms->assertOK();
        $txt = (string) $llms->response()->getBody();
        $this->assertStringContainsString('OptiVista', $txt);
        $this->assertStringContainsString('SEE MORE. LIVE BETTER.', $txt);
        $this->assertStringContainsString('Studio Locations', $txt);
        $this->assertStringContainsString('Eyewear Catalog', $txt);
    }

    public function testPublicPagesEmitSeoMetaCanonicalOpenGraphAndJsonLd(): void
    {
        $home = $this->get('/');
        $home->assertOK();
        $homeHtml = (string) $home->response()->getBody();
        $this->assertStringContainsString('<h1', $homeHtml);
        $this->assertStringContainsString('name="description"', $homeHtml);
        $this->assertStringContainsString('AADITYA DEVGHARE, SONAL TRIPATHI', $homeHtml);
        $this->assertStringContainsString('DRISHYA SOLUTION', $homeHtml);
        $this->assertStringContainsString('rel="canonical"', $homeHtml);
        $this->assertStringContainsString('property="og:title"', $homeHtml);
        $this->assertStringContainsString('application/ld+json', $homeHtml);
        $this->assertStringContainsString('OpticalBusiness', $homeHtml);
        $this->assertStringContainsString('SearchAction', $homeHtml);

        $stores = $this->get('stores');
        $stores->assertOK();
        $storesHtml = (string) $stores->response()->getBody();
        $this->assertStringContainsString('Optician', $storesHtml);
        $this->assertStringContainsString('rel="canonical"', $storesHtml);

        $db   = Database::connect($this->DBGroup);
        $prod = $db->table('products')->where('is_active', 1)->get()->getRowArray();
        $this->assertNotNull($prod);

        $productPage = $this->get('product/' . $prod['slug']);
        $productPage->assertOK();
        $prodHtml = (string) $productPage->response()->getBody();
        $this->assertStringContainsString('property="og:type" content="product"', $prodHtml);
        $this->assertStringContainsString('"@type":"Product"', $prodHtml);
        $this->assertStringContainsString('"priceCurrency":"INR"', $prodHtml);
        $this->assertStringContainsString('BreadcrumbList', $prodHtml);

        $login = $this->get('login');
        $login->assertOK();
        $loginHtml = (string) $login->response()->getBody();
        $this->assertStringContainsString('noindex', $loginHtml);
        $this->assertStringContainsString('nofollow', $loginHtml);
    }
}
