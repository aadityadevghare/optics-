<?php

/**
 * FILE: SeoController.php
 *
 * PURPOSE:
 * Generates dynamic Search Engine Optimization (`sitemap.xml`) and Answer Engine
 * Optimization (`llms.txt`) feeds strictly from live MySQL catalog, studio,
 * and approved FAQ records.
 *
 * RESPONSIBILITIES:
 * 1. Serve a standards-compliant XML Sitemap listing all indexable public pages
 *    and active product detail pages (`/sitemap.xml`).
 * 2. Serve an AI-crawler-friendly `llms.txt` summary grounded in live OptiVista
 *    store config, studio locations, catalog items, and FAQs (`/llms.txt`).
 *
 * CONNECTED MODEL:
 * ProductModel.php, StoreModel.php, ChatbotModel.php
 *
 * LOCATION:
 * app/Controllers/
 */

namespace App\Controllers;

use App\Models\ChatbotModel;
use App\Models\ProductModel;
use App\Models\StoreModel;
use CodeIgniter\HTTP\ResponseInterface;
use Throwable;

/**
 * Dynamic XML Sitemap and AI Answer Engine (`llms.txt`) controller.
 */
class SeoController extends BaseController
{
    /**
     * FUNCTION: sitemap()
     *
     * PURPOSE:
     * Generates `/sitemap.xml` dynamically for search engine crawlers.
     *
     * WHY IT IS REQUIRED:
     * Ensures every active optical product page and public store/info route is
     * discoverable with accurate `lastmod` timestamps.
     */
    public function sitemap(): ResponseInterface
    {
        $productModel = new ProductModel();
        $products     = [];

        try {
            $products = $productModel->where('is_active', 1)
                ->select('slug, updated_at, created_at')
                ->orderBy('id', 'ASC')
                ->findAll();
        } catch (Throwable $e) {
            log_message('error', '[SeoController::sitemap] Failed to load products: {msg}', ['msg' => $e->getMessage()]);
        }

        $today      = date('Y-m-d');
        $staticUrls = [
            ['loc' => site_url('/'),        'changefreq' => 'daily',   'priority' => '1.0', 'lastmod' => $today],
            ['loc' => site_url('shop'),     'changefreq' => 'daily',   'priority' => '0.9', 'lastmod' => $today],
            ['loc' => site_url('stores'),   'changefreq' => 'weekly',  'priority' => '0.9', 'lastmod' => $today],
            ['loc' => site_url('compare'),  'changefreq' => 'weekly',  'priority' => '0.7', 'lastmod' => $today],
            ['loc' => site_url('chatbot'),  'changefreq' => 'weekly',  'priority' => '0.7', 'lastmod' => $today],
            ['loc' => site_url('about'),    'changefreq' => 'monthly', 'priority' => '0.6', 'lastmod' => $today],
            ['loc' => site_url('contact'),  'changefreq' => 'monthly', 'priority' => '0.6', 'lastmod' => $today],
        ];

        $xml = ['<?xml version="1.0" encoding="UTF-8"?>', '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'];

        foreach ($staticUrls as $item) {
            $xml[] = '  <url>';
            $xml[] = '    <loc>' . htmlspecialchars((string) $item['loc'], ENT_XML1, 'UTF-8') . '</loc>';
            $xml[] = '    <lastmod>' . $item['lastmod'] . '</lastmod>';
            $xml[] = '    <changefreq>' . $item['changefreq'] . '</changefreq>';
            $xml[] = '    <priority>' . $item['priority'] . '</priority>';
            $xml[] = '  </url>';
        }

        foreach ($products as $prod) {
            $slug    = trim((string) ($prod['slug'] ?? ''));
            $rawDate = (string) ($prod['updated_at'] ?: ($prod['created_at'] ?? ''));
            $lastmod = $rawDate !== '' ? date('Y-m-d', strtotime($rawDate)) : $today;
            if ($slug === '') {
                continue;
            }
            $xml[] = '  <url>';
            $xml[] = '    <loc>' . htmlspecialchars(site_url('product/' . $slug), ENT_XML1, 'UTF-8') . '</loc>';
            $xml[] = '    <lastmod>' . $lastmod . '</lastmod>';
            $xml[] = '    <changefreq>weekly</changefreq>';
            $xml[] = '    <priority>0.8</priority>';
            $xml[] = '  </url>';
        }

        $xml[] = '</urlset>';

        return $this->response
            ->setStatusCode(200)
            ->setContentType('application/xml', 'UTF-8')
            ->setBody(implode("\n", $xml) . "\n");
    }

    /**
     * FUNCTION: llmsTxt()
     *
     * PURPOSE:
     * Generates `/llms.txt` for AI search & answer engines (ChatGPT Search,
     * Gemini, Perplexity, Claude) summarizing OptiVista's catalog, stores,
     * policies, and approved FAQ answers.
     *
     * WHY IT IS REQUIRED:
     * Provides clean, structured Markdown facts to improve Answer Engine Optimization
     * without hallucinated specs or exposing private user/customer data.
     */
    public function llmsTxt(): ResponseInterface
    {
        $store        = config('Store');
        $productModel = new ProductModel();
        $storeModel   = new StoreModel();
        $chatbotModel = new ChatbotModel();

        $products = [];
        $studios  = [];
        $faqs     = [];

        try {
            $products = $productModel->getFilteredCatalog([
                'min_price' => '',
                'max_price' => '',
                'sort'      => 'featured',
            ]);
        } catch (Throwable $e) {
            log_message('error', '[SeoController::llmsTxt] Products load warning: {msg}', ['msg' => $e->getMessage()]);
        }

        try {
            $studios = $storeModel->searchStores('');
        } catch (Throwable $e) {
            log_message('error', '[SeoController::llmsTxt] Studios load warning: {msg}', ['msg' => $e->getMessage()]);
        }

        try {
            $faqs = $chatbotModel->where('is_active', 1)->orderBy('sort_order', 'ASC')->findAll(15);
        } catch (Throwable $e) {
            log_message('error', '[SeoController::llmsTxt] FAQs load warning: {msg}', ['msg' => $e->getMessage()]);
        }

        $lines = [
            '# ' . $store->brandName . ' — ' . $store->tagline,
            '',
            '> Precision eyewear retail, digital optometry appointments, 3D frame previews, and personalized vision care across India.',
            '',
            '## Store Policies & Support',
            '- Brand: ' . $store->brandName . ' (' . $store->legalName . ')',
            '- Authors: ' . $store->authors,
            '- Ideation: ' . $store->ideation,
            '- Returns & Exchange: ' . $store->returnDays . '-day easy exchange & return policy',
            '- ' . $store->warrantyText,
            '- Free Shipping: Orders above ' . $store->currencySymbol . $store->freeShippingMin,
            '- Phone: ' . $store->phone . ' | WhatsApp Orders: +91 9808393393 | Email: ' . $store->email,
            '- Note: Online frame discovery tools do not replace an in-person licensed optometrist eye exam.',
            '',
            '## Key Public Pages',
            '- [Storefront Home](' . site_url('/') . '): Eyewear collections, celebrity lookbook, and free eye test booking.',
            '- [Shop All Eyewear](' . site_url('shop') . '): Filter spectacles, sunglasses, and contact lenses by brand, shape, material, color, and price.',
            '- [Store Locator & Free Eye Test](' . site_url('stores') . '): Find nearby OptiVista studios and reserve a complimentary optometrist check.',
            '- [Compare Optical Frames](' . site_url('compare') . '): Side-by-side frame specification comparison.',
            '- [OptiVista Assistant](' . site_url('chatbot') . '): Multilingual & voice-enabled optical support assistant.',
            '- [XML Sitemap](' . site_url('sitemap.xml') . ')',
            '',
            '## Studio Locations (' . count($studios) . ' Active)',
        ];

        foreach ($studios as $st) {
            $name = str_replace('Optical Stop', $store->brandName, (string) ($st['name'] ?? ''));
            $lines[] = '- **' . $name . '** (' . ($st['city'] ?? '') . ' ' . ($st['pincode'] ?? '') . '): ' . ($st['address'] ?? '') . ' | Hours: ' . ($st['hours'] ?? '') . ' | Phone: ' . ($st['phone'] ?? '');
        }

        $lines[] = '';
        $lines[] = '## Eyewear Catalog (' . count($products) . ' Active Products)';
        foreach (array_slice($products, 0, 30) as $p) {
            $price = number_format((float) ($p['selling_price'] ?? 0), 0, '.', '');
            $stock = ((int) ($p['stock_qty'] ?? ($p['available_stock'] ?? 0)) > 0) ? 'In Stock' : 'Out of Stock';
            $lines[] = '- [' . ($p['name'] ?? '') . '](' . site_url('product/' . ($p['slug'] ?? '')) . '): ' . ($p['brand_name'] ?? '') . ' | ' . ($p['frame_shape'] ?? '') . ' ' . ($p['frame_material'] ?? '') . ' | INR ' . $price . ' | ' . $stock;
        }

        if (! empty($faqs)) {
            $lines[] = '';
            $lines[] = '## Frequently Asked Questions (Verified Store Answers)';
            foreach ($faqs as $faq) {
                $q = trim(strip_tags((string) ($faq['question'] ?? '')));
                $a = str_replace('Optical Stop', $store->brandName, trim(strip_tags((string) ($faq['answer'] ?? ''))));
                if ($q !== '' && $a !== '') {
                    $lines[] = '- **' . $q . '** ' . $a;
                }
            }
        }

        return $this->response
            ->setStatusCode(200)
            ->setContentType('text/plain', 'UTF-8')
            ->setBody(implode("\n", $lines) . "\n");
    }
}
