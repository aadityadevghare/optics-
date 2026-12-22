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

        return $this->renderView('customer/products/index', [
            'pageTitle'     => 'Shop Eyewear & Lenses — OPTICAL STOP',
            'filters'       => $filters,
            'products'      => $products,
            'filterOptions' => $filterOptions,
            'searchQuery'   => $filters['q'],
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

        return $this->renderView('customer/products/show', [
            'pageTitle'       => $product['name'] . ' — OPTICAL STOP',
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
            'pageTitle'       => 'Compare Eyewear Frames — OPTICAL STOP',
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
            'pageTitle' => 'Digital Frame Passport ' . $passport['passport_code'] . ' — OPTICAL STOP',
            'passport'  => $passport,
        ]);
    }
}
