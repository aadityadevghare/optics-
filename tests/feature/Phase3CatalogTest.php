<?php

/**
 * FILE: Phase3CatalogTest.php
 *
 * PURPOSE:
 * Verifies Phase 3 public optical catalog functionality: homepage DB sections,
 * `/shop` multi-attribute filtering, keyword search, sorting, empty states,
 * and `/product/{slug}` detail pages with stock status and multi-angle images.
 *
 * LOCATION:
 * tests/feature/
 */

use App\Database\Seeds\CatalogSeeder;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;

/**
 * @internal
 */
final class Phase3CatalogTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use FeatureTestTrait;

    protected $migrate     = true;
    protected $migrateOnce = false;
    protected $refresh     = true;
    protected $namespace   = 'App';
    protected $seed        = CatalogSeeder::class;

    public function testHomepageDisplaysSeededCategoriesAndCollections(): void
    {
        $result = $this->get('/');
        $result->assertOK();
        $result->assertSee('Spectacles');
        $result->assertSee('Sunglasses');
        $result->assertSee('Contact Lenses');
        $result->assertSee('Featured Masterpieces');
        $result->assertSee('Signature Best Sellers');
        $result->assertSee('New Arrivals');
        $result->assertSee('Prestigious Eyewear Houses');
        $result->assertSee('John Jacobs');
        $result->assertSee('Obsidian Rectangle Acetate Frame');
        $result->assertSee('os-chatbot-drawer');
    }

    public function testShopListingSupportsFiltersSearchAndEmptyState(): void
    {
        // All 10 seeded products
        $all = $this->get('shop');
        $all->assertOK();
        $all->assertSee('10', 'strong');
        $all->assertSee('matching product(s)');

        // Category + gender filter
        $kids = $this->get('shop?category=spectacles&gender=kids');
        $kids->assertOK();
        $kids->assertSee('Junior Flex TR90 Active Frame');
        $kids->assertDontSee('Highway Gold Polarized Aviator');

        // Keyword search
        $search = $this->get('shop?q=Titanium');
        $search->assertOK();
        $search->assertSee('AeroPure Titanium Rimless Frame');

        // In-stock filter excludes out-of-stock Coastal Slate Polarized Wayfarer
        $inStock = $this->get('shop?category=sunglasses&in_stock=1');
        $inStock->assertOK();
        $inStock->assertSee('Highway Gold Polarized Aviator');
        $inStock->assertDontSee('Coastal Slate Polarized Wayfarer');

        // Empty state
        $empty = $this->get('shop?q=NonExistentFrame999');
        $empty->assertOK();
        $empty->assertSee('No Matching Optical Products');
    }

    public function testProductDetailPageDisplaysSpecsAvailabilityAndAngles(): void
    {
        $detail = $this->get('product/obsidian-rectangle-acetate-frame');
        $detail->assertOK();
        $detail->assertSee('Obsidian Rectangle Acetate Frame');
        $detail->assertSee('OS-SP-1001');
        $detail->assertSee('John Jacobs');
        $detail->assertSee('52-18-142 mm');
        $detail->assertSee('In Stock (18 available)');
        $detail->assertSee('3D Interactive Model');
        $detail->assertSee('3D Camera Try-On');
        $detail->assertSee('os-3d-canvas');
        $detail->assertSee('os-vto-download-btn');
        $detail->assertSee('Fit &amp; Styling Guide:');
        $detail->assertDontSee('SDK integration ready');
        $detail->assertSee('eyewear3d.js');
        $detail->assertSee('virtual-tryon.js');
        $detail->assertSee('Inside / Rear (180');
        $detail->assertSee('0° Front Studio');
        $detail->assertSee('Bridge &amp; Hinge Macro');
        $detail->assertSee('45° Fit Blueprint');
        $detail->assertSee('90° Temple Blueprint');
        $detail->assertSee('rect-obsidian-front.jpg');

        $outOfStock = $this->get('product/coastal-slate-polarized-wayfarer');
        $outOfStock->assertOK();
        $outOfStock->assertSee('Currently Out of Stock');
    }

    public function testUnknownProductSlugThrowsNotFound(): void
    {
        $this->expectException(PageNotFoundException::class);
        $this->get('product/does-not-exist-frame');
    }
}
