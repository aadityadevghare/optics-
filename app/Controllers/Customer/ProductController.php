<?php

/**
 * FILE: ProductController.php
 *
 * PURPOSE:
 * Handles public optical catalog browsing, multi-attribute frame/lens
 * filtering, keyword search, and detailed product pages.
 *
 * RESPONSIBILITIES:
 * 1. Parse and sanitize GET search/filter parameters for `/shop`.
 * 2. Fetch matching products and dynamic filter options via `ProductModel`.
 * 3. Render individual product detail pages (`/product/{slug}`) with specs,
 *    stock availability, and multi-angle imagery.
 *
 * CONNECTED MODEL:
 * ProductModel.php, CategoryModel.php
 *
 * LOCATION:
 * app/Controllers/Customer/
 */

namespace App\Controllers\Customer;

use App\Controllers\BaseController;
use App\Models\CustomerModel;
use App\Models\ProductModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;

/**
 * Public storefront catalog and product detail controller.
 */
class ProductController extends BaseController
{
    private ProductModel $productModel;

    /**
     * FUNCTION: __construct()
     *
     * PURPOSE:
     * Initializes `ProductModel` for catalog queries.
     *
     * WHY IT IS REQUIRED:
     * Connects catalog controller actions directly to ProductModel.
     */
    public function __construct()
    {
        $this->productModel = new ProductModel();
    }

    /**
     * FUNCTION: index()
     *
     * PURPOSE:
     * Displays the filtered optical product catalog (`/shop` or `/products`).
     *
     * WHY IT IS REQUIRED:
     * Enables customers to search and filter eyewear by category, brand, price,
     * shape, material, color, gender, age group, and availability.
     */
    public function index(): string
    {
        $filters = [
            'category'   => trim((string) $this->request->getGet('category')),
            'brand'      => trim((string) $this->request->getGet('brand')),
            'shape'      => trim((string) $this->request->getGet('shape')),
            'material'   => trim((string) $this->request->getGet('material')),
            'color'      => trim((string) $this->request->getGet('color')),
            'gender'     => trim((string) $this->request->getGet('gender')),
            'age_group'  => trim((string) $this->request->getGet('age_group')),
            'min_price'  => trim((string) $this->request->getGet('min_price')),
            'max_price'  => trim((string) $this->request->getGet('max_price')),
            'collection' => trim((string) $this->request->getGet('collection')),
            'in_stock'   => $this->request->getGet('in_stock') ? '1' : '',
            'q'          => trim((string) $this->request->getGet('q')),
            'sort'       => trim((string) ($this->request->getGet('sort') ?: 'featured')),
        ];

        $products      = $this->productModel->getFilteredCatalog($filters);
        $filterOptions = $this->productModel->getFilterOptions();
        $catTitle      = $filters['category'] !== '' ? ucwords(str_replace('-', ' ', $filters['category'])) : 'Eyewear & Lenses';
        $canonical     = $filters['category'] !== ''
            ? site_url('shop?category=' . rawurlencode($filters['category']))
            : site_url('shop');

        return $this->renderView('customer/products/index', [
            'pageTitle'       => 'Shop ' . $catTitle . ' — OptiVista',
            'metaDescription' => 'Explore ' . count($products) . ' handcrafted ' . strtolower($catTitle) . ' at OptiVista. Filter by shape, titanium or acetate material, brand, color & INR price with virtual 3D try-on.',
            'canonicalUrl'    => $canonical,
            'jsonLdSchemas'   => [[
                '@context'       => 'https://schema.org',
                '@type'          => 'CollectionPage',
                'name'           => 'Shop ' . $catTitle . ' — OptiVista',
                'url'            => $canonical,
                'numberOfItems'  => count($products),
            ]],
            'filters'         => $filters,
            'products'        => $products,
            'filterOptions'   => $filterOptions,
            'searchQuery'     => $filters['q'],
        ]);
    }

    /**
     * FUNCTION: show()
     *
     * PURPOSE:
     * Loads and displays the detailed specification and multi-angle preview
     * page for a single optical product (`/product/{slug}`).
     *
     * WHY IT IS REQUIRED:
     * Every optical product requires its own dedicated detail page showing frame
     * measurements, materials, pricing, availability, and warranty details.
     */
    public function show(string $slug): string
    {
        $product = $this->productModel->findDetailBySlug($slug);
        if ($product === null) {
            throw PageNotFoundException::forPageNotFound('The requested optical product could not be found.');
        }

        $related = $this->productModel->getRelatedProducts(
            (int) $product['category_id'],
            (int) $product['id'],
            3
        );

        $inWishlist = false;
        $customer   = $this->currentCustomerRecord();
        if ($customer !== null) {
            $inWishlist = (new CustomerModel())->isInWishlist((int) $customer['id'], (int) $product['id']);
        }

        $productUrl = site_url('product/' . $product['slug']);
        $imgUrl     = ! empty($product['primary_image'])
            ? base_url((string) $product['primary_image'])
            : base_url('assets/lensora/images/hero-eyeglasses.jpg');
        $inStock    = ((int) ($product['stock_qty'] ?? ($product['available_stock'] ?? 0))) > 0;
        $descText   = trim((string) ($product['short_description'] ?: ($product['description'] ?? '')));
        if ($descText === '') {
            $descText = $product['name'] . ' by ' . ($product['brand_name'] ?? 'OptiVista') . ' in ' . ($product['frame_shape'] ?? 'Classic') . ' ' . ($product['frame_material'] ?? 'Optical') . '.';
        }

        $productSchemas = [
            [
                '@context'    => 'https://schema.org',
                '@type'       => 'Product',
                'name'        => $product['name'],
                'sku'         => $product['sku'] ?? ('OV-' . $product['id']),
                'description' => $descText,
                'image'       => [$imgUrl],
                'brand'       => [
                    '@type' => 'Brand',
                    'name'  => $product['brand_name'] ?? 'OptiVista',
                ],
                'material'    => $product['frame_material'] ?? null,
                'color'       => $product['frame_color'] ?? null,
                'category'    => $product['category_name'] ?? 'Eyewear',
                'offers'      => [
                    '@type'         => 'Offer',
                    'url'           => $productUrl,
                    'priceCurrency' => 'INR',
                    'price'         => number_format((float) ($product['selling_price'] ?? 0), 2, '.', ''),
                    'availability'  => $inStock ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
                    'itemCondition' => 'https://schema.org/NewCondition',
                ],
            ],
            [
                '@context'        => 'https://schema.org',
                '@type'           => 'BreadcrumbList',
                'itemListElement' => [
                    ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => site_url('/')],
                    ['@type' => 'ListItem', 'position' => 2, 'name' => 'Shop', 'item' => site_url('shop')],
                    ['@type' => 'ListItem', 'position' => 3, 'name' => $product['name'], 'item' => $productUrl],
                ],
            ],
        ];

        return $this->renderView('customer/products/show', [
            'pageTitle'       => $product['name'] . ' — OptiVista',
            'metaDescription' => $descText . ' Price: ' . format_inr((float) ($product['selling_price'] ?? 0), false) . '. Try virtually in 3D at OptiVista.',
            'canonicalUrl'    => $productUrl,
            'ogType'          => 'product',
            'metaImage'       => $imgUrl,
            'jsonLdSchemas'   => $productSchemas,
            'product'         => $product,
            'relatedProducts' => $related,
            'inWishlist'      => $inWishlist,
            'inCompare'       => in_array((int) $product['id'], (array) ($this->session->get('compare_ids') ?? []), true),
        ]);
    }

    /**
     * FUNCTION: compare()
     *
     * PURPOSE:
     * Displays up to 4 selected frames side-by-side across price, brand, shape,
     * material, colour, dimensions, warranty, and stock availability.
     *
     * WHY IT IS REQUIRED:
     * Fulfills the public Frame Comparison experience in pure PHP/HTML/CSS.
     */
    public function compare(): string
    {
        $queryIds = $this->request->getGet('ids');
        if (is_array($queryIds)) {
            $ids = array_map('intval', $queryIds);
        } elseif (is_string($queryIds) && trim($queryIds) !== '') {
            $ids = array_map('intval', explode(',', $queryIds));
        } else {
            $ids = (array) ($this->session->get('compare_ids') ?? []);
        }

        $compareProducts = $this->productModel->getProductsByIdsForCompare($ids);
        $allProducts     = $this->productModel->getFilteredCatalog([
            'min_price' => '',
            'max_price' => '',
            'sort'      => 'featured',
        ]);

        return $this->renderView('customer/products/compare', [
            'pageTitle'       => 'Compare Eyewear Frames — OptiVista',
            'metaDescription' => 'Compare up to 4 optical frames side-by-side across price, brand, frame shape, titanium/acetate material, dimensions, and stock at OptiVista.',
            'canonicalUrl'    => site_url('compare'),
            'compareProducts' => $compareProducts,
            'allProducts'     => $allProducts,
            'selectedIds'     => array_column($compareProducts, 'id'),
        ]);
    }

    /**
     * FUNCTION: toggleCompare()
     *
     * PURPOSE:
     * Adds or removes a frame ID from the session-backed comparison tray (max 4).
     *
     * WHY IT IS REQUIRED:
     * Allows shoppers to pick frames from catalog/detail pages without JavaScript.
     */
    public function toggleCompare(): RedirectResponse
    {
        $productId = (int) $this->request->getPost('product_id');
        $ids       = array_map('intval', (array) ($this->session->get('compare_ids') ?? []));

        if (in_array($productId, $ids, true)) {
            $ids = array_values(array_diff($ids, [$productId]));
            $this->setFlash('info', 'Removed frame from comparison.');
        } elseif ($productId > 0) {
            if (count($ids) >= 4) {
                array_shift($ids);
            }
            $ids[] = $productId;
            $this->setFlash('success', 'Added frame to side-by-side comparison.');
        }

        $this->session->set('compare_ids', $ids);

        return redirect()->to(site_url('compare'));
    }

    /**
     * FUNCTION: passport()
     *
     * PURPOSE:
     * Displays the public Digital Frame Passport verification page (`/passport/{code}`)
     * showing frame authenticity, model specs, purchase date, warranty, and
     * sanitized service history WITHOUT exposing private customer info.
     *
     * WHY IT IS REQUIRED:
     * Prevents PII leakage on public QR/barcode verification pages.
     */
    public function passport(string $passportCode): string
    {
        $passport = $this->productModel->findPublicPassport($passportCode);
        if ($passport === null) {
            throw PageNotFoundException::forPageNotFound('Digital Frame Passport not found.');
        }

        return $this->renderView('customer/products/passport', [
            'pageTitle'    => 'Digital Frame Passport ' . $passport['passport_code'] . ' — OptiVista',
            'metaRobots'   => 'noindex, follow',
            'canonicalUrl' => site_url('passport/' . $passport['passport_code']),
            'passport'     => $passport,
        ]);
    }
}
