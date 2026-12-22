<?php

/**
 * FILE: HomeController.php
 *
 * PURPOSE:
 * Handles the public foundation pages for Optical Stop during Phase 1 and
 * onwards (storefront home shell, brand story, store contact info, and
 * safe system health diagnostics).
 *
 * RESPONSIBILITIES:
 * 1. Render the public Optical Stop storefront shell (`/`).
 * 2. Render the About Us page (`/about`).
 * 3. Render the Contact & Store Locator page (`/contact`).
 * 4. Provide a safe Phase 1 environment & database readiness check (`/system-health`)
 *    without disclosing credentials or sensitive configuration details.
 *
 * CONNECTED MODEL:
 * None in Phase 1 (catalog queries connect to ProductModel & CategoryModel in Phase 3).
 *
 * LOCATION:
 * app/Controllers/
 */

namespace App\Controllers;

use App\Models\CategoryModel;
use App\Models\ChatbotModel;
use App\Models\ProductModel;
use App\Models\StoreModel;
use CodeIgniter\CodeIgniter;
use Config\Database;
use Throwable;

/**
 * Public foundation controller for Optical Stop.
 */
class HomeController extends BaseController
{
    /**
     * FUNCTION: index()
     *
     * PURPOSE:
     * Displays the Optical Stop public storefront home shell with category
     * highlights, optical service pillars, and Phase 1 roadmap transparency.
     *
     * WHY IT IS REQUIRED:
     * Serves as the default entry point (`/`) of the web application.
     */
    public function index(): string
    {
        $categoryModel = new CategoryModel();
        $productModel  = new ProductModel();
        $storeModel    = new StoreModel();

        $stores = [];
        try {
            $stores = $storeModel->searchStores();
        } catch (Throwable $e) {
            $stores = [];
        }

        $aeoFaqs = [];
        try {
            $aeoFaqs = (new ChatbotModel())
                ->where('is_active', 1)
                ->orderBy('sort_order', 'ASC')
                ->findAll(6);
        } catch (Throwable $e) {
            $aeoFaqs = [];
        }

        $storeCfg = config('Store');

        $faqEntities = [];
        foreach ($aeoFaqs as $faq) {
            $q = trim(strip_tags((string) ($faq['question'] ?? '')));
            $a = str_replace('Optical Stop', $storeCfg->brandName, trim(strip_tags((string) ($faq['answer'] ?? ''))));
            if ($q !== '' && $a !== '') {
                $faqEntities[] = [
                    '@type'          => 'Question',
                    'name'           => $q,
                    'acceptedAnswer' => [
                        '@type' => 'Answer',
                        'text'  => $a,
                    ],
                ];
            }
        }

        $schemas = [
            [
                '@context'    => 'https://schema.org',
                '@type'       => 'OpticalBusiness',
                'name'        => $storeCfg->brandName,
                'slogan'      => $storeCfg->tagline,
                'url'         => site_url('/'),
                'logo'        => base_url('assets/images/optivista-icon.svg'),
                'image'       => base_url('assets/lensora/images/hero-eyeglasses.jpg'),
                'telephone'   => $storeCfg->phone,
                'email'       => $storeCfg->email,
                'priceRange'  => '₹₹',
                'address'     => [
                    '@type'           => 'PostalAddress',
                    'streetAddress'   => $storeCfg->address,
                    'addressCountry'  => 'IN',
                ],
            ],
            [
                '@context'        => 'https://schema.org',
                '@type'           => 'WebSite',
                'name'            => $storeCfg->brandName,
                'url'             => site_url('/'),
                'author'          => [
                    ['@type' => 'Person', 'name' => 'AADITYA DEVGHARE'],
                    ['@type' => 'Person', 'name' => 'SONAL TRIPATHI'],
                ],
                'creator'         => [
                    '@type' => 'Organization',
                    'name'  => $storeCfg->ideation,
                ],
                'publisher'       => [
                    '@type' => 'Organization',
                    'name'  => $storeCfg->ideation,
                ],
                'potentialAction' => [
                    '@type'       => 'SearchAction',
                    'target'      => site_url('shop') . '?q={search_term_string}',
                    'query-input' => 'required name=search_term_string',
                ],
            ],
        ];

        if (! empty($faqEntities)) {
            $schemas[] = [
                '@context'   => 'https://schema.org',
                '@type'      => 'FAQPage',
                'mainEntity' => $faqEntities,
            ];
        }

        return $this->renderView('home/index', [
            'pageTitle'       => $storeCfg->brandName . ' — Eyeglasses, Sunglasses & Optical Care | ' . $storeCfg->tagline,
            'metaDescription' => $storeCfg->brandName . ' (' . $storeCfg->tagline . '): Shop spectacles, polarized sunglasses, contact lenses, 3D try-on & book free digital eye tests across ' . (count($stores) ?: 16) . '+ studios.',
            'canonicalUrl'    => site_url('/'),
            'metaImage'       => base_url('assets/lensora/images/hero-eyeglasses.jpg'),
            'jsonLdSchemas'   => $schemas,
            'aeoFaqs'         => $aeoFaqs,
            'categories'      => $categoryModel->getActiveWithProductCounts(),
            'brands'          => $productModel->getActiveBrandsWithCounts(),
            'shapeCounts'     => $productModel->getShapeCounts(),
            'featured'        => $productModel->getHomepageSection('is_featured', 12),
            'bestSellers'     => $productModel->getHomepageSection('is_best_seller', 12),
            'newArrivals'     => $productModel->getHomepageSection('is_new_arrival', 12),
            'stores'          => $stores,
        ]);
    }

    /**
     * FUNCTION: about()
     *
     * PURPOSE:
     * Displays the Optical Stop store story, optical craftsmanship standards,
     * and business automation overview.
     *
     * WHY IT IS REQUIRED:
     * Fulfills the public About Us page requirement in the storefront navigation.
     */
    public function about(): string
    {
        return $this->renderView('home/about', [
            'pageTitle'       => 'About Us — OptiVista',
            'metaDescription' => 'Learn about OptiVista optical craftsmanship, Style DNA frame discovery, Digital Frame Passports, and clinical optometrist privacy commitments.',
            'canonicalUrl'    => site_url('about'),
            'jsonLdSchemas'   => [[
                '@context'    => 'https://schema.org',
                '@type'       => 'AboutPage',
                'name'        => 'About OptiVista',
                'url'         => site_url('about'),
                'description' => 'Precision eyewear retail, optometrist eye exams, and unified optical studio operations.',
            ]],
        ]);
    }

    /**
     * FUNCTION: contact()
     *
     * PURPOSE:
     * Displays store hours, location details, and customer support channels.
     *
     * WHY IT IS REQUIRED:
     * Provides customers with store contact information and escalation paths.
     */
    public function contact(): string
    {
        $storeCfg = config('Store');

        return $this->renderView('home/contact', [
            'pageTitle'       => 'Contact & Store Visit — OptiVista',
            'metaDescription' => 'Visit OptiVista retail studios or reach our optical care team on WhatsApp (+91 9808393393), phone (' . $storeCfg->phone . '), or live Optical Assistant.',
            'canonicalUrl'    => site_url('contact'),
            'jsonLdSchemas'   => [[
                '@context'  => 'https://schema.org',
                '@type'     => 'ContactPage',
                'name'      => 'Contact OptiVista',
                'url'       => site_url('contact'),
                'telephone' => $storeCfg->phone,
                'email'     => $storeCfg->email,
            ]],
        ]);
    }

    /**
     * FUNCTION: health()
     *
     * PURPOSE:
     * Runs a read-only Phase 1 verification check on PHP runtime, CodeIgniter,
     * writable folders, and MySQL connectivity without revealing secrets.
     *
     * WHY IT IS REQUIRED:
     * Lets developers verify local XAMPP + CodeIgniter 4 + MySQL setup
     * safely before proceeding to Phase 2.
     */
    public function health(): string
    {
        $dbStatus  = 'Not Connected';
        $dbMessage = 'Unable to reach MySQL server.';
        $dbOk      = false;

        try {
            $db = Database::connect();
            $db->initialize();

            if ($db->connID !== false && $db->connID !== null) {
                $driver = $db->DBDriver ?? '';
                if (stripos($driver, 'SQLite') !== false) {
                    $activeDb = (string) ($db->database ?? 'sqlite');
                } else {
                    $query    = $db->query('SELECT DATABASE() AS active_db');
                    $row      = $query ? $query->getRowArray() : null;
                    $activeDb = $row['active_db'] ?? 'unknown';
                }
                $dbOk      = true;
                $dbStatus  = 'Connected';
                $dbMessage = 'Connected to schema `' . $activeDb . '`.';
            }
        } catch (Throwable $e) {
            log_message('error', '[SystemHealth] Database connection check failed: {msg}', ['msg' => $e->getMessage()]);
            $dbStatus  = 'Connection Failed';
            $dbMessage = 'Check XAMPP MySQL service and database name `optical_stop_db` in .env (details logged privately).';
        }

        $checks = [
            [
                'label'  => 'PHP Runtime',
                'status' => version_compare(PHP_VERSION, '8.2.0', '>=') ? 'Pass' : 'Warning',
                'ok'     => version_compare(PHP_VERSION, '8.2.0', '>='),
                'detail' => 'PHP ' . PHP_VERSION . (extension_loaded('intl') ? ' (ext-intl loaded)' : ' (ext-intl fallback active)'),
            ],
            [
                'label'  => 'CodeIgniter 4 Core',
                'status' => 'Pass',
                'ok'     => true,
                'detail' => 'CodeIgniter v' . CodeIgniter::CI_VERSION . ' (' . ENVIRONMENT . ' mode)',
            ],
            [
                'label'  => 'Writable Storage',
                'status' => (is_writable(WRITEPATH . 'logs') && is_writable(WRITEPATH . 'session')) ? 'Pass' : 'Fail',
                'ok'     => is_writable(WRITEPATH . 'logs') && is_writable(WRITEPATH . 'session'),
                'detail' => 'Session, cache, and log directories writable',
            ],
            [
                'label'  => 'MySQL Database (`optical_stop_db`)',
                'status' => $dbStatus,
                'ok'     => $dbOk,
                'detail' => $dbMessage,
            ],
        ];

        return $this->renderView('home/health', [
            'pageTitle'       => 'System Health Check — OptiVista',
            'metaDescription' => 'Internal runtime and database diagnostics for OptiVista.',
            'metaRobots'      => 'noindex, nofollow',
            'checks'          => $checks,
            'allPassed'       => ! in_array(false, array_column($checks, 'ok'), true),
        ]);
    }
}
