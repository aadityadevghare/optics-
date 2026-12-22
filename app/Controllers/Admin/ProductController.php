<?php

/**
 * FILE: ProductController.php
 *
 * PURPOSE:
 * Manages optical products, categories, brands, specifications, pricing,
 * image uploads, and active status within the Admin Panel.
 *
 * RESPONSIBILITIES:
 * 1. List and search all products (`index()`).
 * 2. Create and edit products with validated image uploads (`create()`, `store()`, `edit()`, `update()`).
 * 3. Activate, deactivate, or soft-delete products (`toggle()`, `delete()`).
 * 4. Add new optical brands and categories (`storeBrand()`, `storeCategory()`).
 *
 * CONNECTED MODEL:
 * ProductModel.php, AuditLogModel.php
 *
 * LOCATION:
 * app/Controllers/Admin/
 */

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\AuditLogModel;
use App\Models\ProductModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;

/**
 * Admin catalog, brand, and category management controller.
 */
class ProductController extends BaseController
{
    private ProductModel $productModel;

    /**
     * FUNCTION: __construct()
     *
     * PURPOSE:
     * Initializes `ProductModel`.
     *
     * WHY IT IS REQUIRED:
     * Connects Admin product routes to ProductModel CRUD operations.
     */
    public function __construct()
    {
        $this->productModel = new ProductModel();
    }

    /**
     * FUNCTION: index()
     *
     * PURPOSE:
     * Displays the Admin product catalog, category directory, and brand directory.
     *
     * WHY IT IS REQUIRED:
     * Central screen for managing products, brands, and categories.
     */
    public function index(): string
    {
        $q    = trim((string) $this->request->getGet('q'));
        $meta = $this->productModel->getAllCategoriesAndBrands();

        return $this->renderView('admin/products/index', [
            'pageTitle'    => 'Product & Catalog Management — OPTICAL STOP',
            'panelHeading' => 'Product, Brand & Category Management',
            'products'     => $this->productModel->getAdminProductList($q),
            'categories'   => $meta['categories'],
            'brands'       => $meta['brands'],
            'searchQuery'  => $q,
        ]);
    }

    /**
     * FUNCTION: create()
     *
     * PURPOSE:
     * Renders the Add New Optical Product form.
     *
     * WHY IT IS REQUIRED:
     * Allows Admins to add new spectacles, sunglasses, or contact lenses.
     */
    public function create(): string
    {
        $meta = $this->productModel->getAllCategoriesAndBrands();

        return $this->renderView('admin/products/form', [
            'pageTitle'    => 'Add Product — OPTICAL STOP',
            'panelHeading' => 'Add New Optical Product',
            'product'      => null,
            'categories'   => $meta['categories'],
            'brands'       => $meta['brands'],
        ]);
    }

    /**
     * FUNCTION: store()
     *
     * PURPOSE:
     * Validates inputs and image upload, then creates the product, stock, and barcode.
     *
     * WHY IT IS REQUIRED:
     * Guarantees every new catalog product starts with valid pricing, stock, and barcode.
     */
    public function store(): RedirectResponse
    {
        $rules = [
            'category_id'   => 'required|is_natural_no_zero',
            'brand_id'      => 'required|is_natural_no_zero',
            'sku'           => 'required|min_length[3]|max_length[50]|is_unique[products.sku]',
            'name'          => 'required|min_length[3]|max_length[160]',
            'cost_price'    => 'required|decimal|greater_than_equal_to[0]',
            'mrp'           => 'required|decimal|greater_than_equal_to[0]',
            'selling_price' => 'required|decimal|greater_than[0]',
            'initial_stock' => 'required|is_natural',
            'reorder_level' => 'required|is_natural_no_zero',
            'product_image' => 'permit_empty|max_size[product_image,2048]|ext_in[product_image,jpg,jpeg,png,webp]|mime_in[product_image,image/jpeg,image/png,image/webp]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $imagePath = $this->handleProductImageUpload();
        $data      = $this->extractProductPayload();
        $data['sku']  = strtoupper(trim((string) $this->request->getPost('sku')));
        $data['slug'] = $this->uniqueSlug($data['name']);

        $productId = $this->productModel->createAdminProduct(
            $data,
            (int) $this->request->getPost('initial_stock'),
            (int) $this->request->getPost('reorder_level'),
            $imagePath,
            (int) $this->session->get('user_id')
        );

        if ($productId <= 0) {
            $this->setFlash('error', 'Could not create product. Please try again.');

            return redirect()->back()->withInput();
        }

        (new AuditLogModel())->logEvent(
            (int) $this->session->get('user_id'),
            'product_created',
            'product',
            $productId,
            'Created product ' . $data['sku'] . ' (' . $data['name'] . ')',
            $this->request->getIPAddress(),
            $this->request->getUserAgent()->getAgentString()
        );

        $this->setFlash('success', 'Product "' . $data['name'] . '" created with barcode and stock record.');

        return redirect()->to(site_url('admin/products'));
    }

    /**
     * FUNCTION: edit()
     *
     * PURPOSE:
     * Renders the Edit Product form for an existing catalog item.
     *
     * WHY IT IS REQUIRED:
     * Lets Admins update specifications, pricing, discounts, and images.
     */
    public function edit(int $productId): string
    {
        $product = $this->productModel->find($productId);
        if (! $product) {
            throw PageNotFoundException::forPageNotFound('Product not found.');
        }

        $meta = $this->productModel->getAllCategoriesAndBrands();

        return $this->renderView('admin/products/form', [
            'pageTitle'    => 'Edit ' . $product['name'] . ' — OPTICAL STOP',
            'panelHeading' => 'Edit Product: ' . $product['name'],
            'product'      => $product,
            'categories'   => $meta['categories'],
            'brands'       => $meta['brands'],
        ]);
    }

    /**
     * FUNCTION: update()
     *
     * PURPOSE:
     * Validates and saves edits to an existing product.
     *
     * WHY IT IS REQUIRED:
     * Maintains accurate product specifications, prices, and collection flags.
     */
    public function update(int $productId): RedirectResponse
    {
        $product = $this->productModel->find($productId);
        if (! $product) {
            throw PageNotFoundException::forPageNotFound('Product not found.');
        }

        $rules = [
            'category_id'   => 'required|is_natural_no_zero',
            'brand_id'      => 'required|is_natural_no_zero',
            'name'          => 'required|min_length[3]|max_length[160]',
            'cost_price'    => 'required|decimal|greater_than_equal_to[0]',
            'mrp'           => 'required|decimal|greater_than_equal_to[0]',
            'selling_price' => 'required|decimal|greater_than[0]',
            'product_image' => 'permit_empty|max_size[product_image,2048]|ext_in[product_image,jpg,jpeg,png,webp]|mime_in[product_image,image/jpeg,image/png,image/webp]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $data      = $this->extractProductPayload();
        $imagePath = $this->handleProductImageUpload();

        $this->productModel->update($productId, $data);
        if ($imagePath !== null) {
            $this->productModel->attachPrimaryImage($productId, $imagePath);
        }

        (new AuditLogModel())->logEvent(
            (int) $this->session->get('user_id'),
            'product_updated',
            'product',
            $productId,
            'Updated product ' . $product['sku'],
            $this->request->getIPAddress(),
            $this->request->getUserAgent()->getAgentString()
        );

        $this->setFlash('success', 'Product updated successfully.');

        return redirect()->to(site_url('admin/products'));
    }

    /**
     * FUNCTION: toggle()
     *
     * PURPOSE:
     * Activates or deactivates a product without deleting historical order links.
     *
     * WHY IT IS REQUIRED:
     * Safely hides discontinued frames from the public storefront.
     */
    public function toggle(int $productId): RedirectResponse
    {
        $product = $this->productModel->find($productId);
        if ($product) {
            $newState = ((int) $product['is_active'] === 1) ? 0 : 1;
            $this->productModel->update($productId, ['is_active' => $newState]);

            (new AuditLogModel())->logEvent(
                (int) $this->session->get('user_id'),
                $newState === 1 ? 'product_activated' : 'product_deactivated',
                'product',
                $productId,
                'Toggled active state for ' . $product['sku'],
                $this->request->getIPAddress(),
                $this->request->getUserAgent()->getAgentString()
            );
            $this->setFlash('info', 'Product status updated.');
        }

        return redirect()->to(site_url('admin/products'));
    }

    /**
     * FUNCTION: delete()
     *
     * PURPOSE:
     * Soft-deletes a product record.
     *
     * WHY IT IS REQUIRED:
     * Preserves historical order and invoice referential integrity.
     */
    public function delete(int $productId): RedirectResponse
    {
        $product = $this->productModel->find($productId);
        if ($product) {
            $this->productModel->delete($productId);
            (new AuditLogModel())->logEvent(
                (int) $this->session->get('user_id'),
                'product_deleted',
                'product',
                $productId,
                'Soft-deleted product ' . $product['sku'],
                $this->request->getIPAddress(),
                $this->request->getUserAgent()->getAgentString()
            );
            $this->setFlash('info', 'Product "' . $product['name'] . '" archived.');
        }

        return redirect()->to(site_url('admin/products'));
    }

    /**
     * FUNCTION: storeBrand()
     *
     * PURPOSE:
     * Creates a new optical brand from the Admin Catalog screen.
     *
     * WHY IT IS REQUIRED:
     * Lets Admins manage eyewear brands dynamically.
     */
    public function storeBrand(): RedirectResponse
    {
        if (! $this->validate(['name' => 'required|min_length[2]|max_length[80]'])) {
            return redirect()->back()->with('errors', $this->validator->getErrors());
        }

        $name = trim((string) $this->request->getPost('name'));
        $slug = url_title($name, '-', true);
        $this->productModel->createBrand([
            'name'        => $name,
            'slug'        => $slug . '-' . substr(bin2hex(random_bytes(2)), 0, 3),
            'country'     => trim((string) $this->request->getPost('country')),
            'description' => trim((string) $this->request->getPost('description')),
        ]);

        $this->setFlash('success', 'Brand "' . $name . '" added.');

        return redirect()->to(site_url('admin/products'));
    }

    /**
     * FUNCTION: storeCategory()
     *
     * PURPOSE:
     * Creates a new optical category from the Admin Catalog screen.
     *
     * WHY IT IS REQUIRED:
     * Lets Admins organize storefront categories dynamically.
     */
    public function storeCategory(): RedirectResponse
    {
        if (! $this->validate(['name' => 'required|min_length[2]|max_length[80]'])) {
            return redirect()->back()->with('errors', $this->validator->getErrors());
        }

        $name = trim((string) $this->request->getPost('name'));
        $slug = url_title($name, '-', true);
        $this->productModel->createCategory([
            'name'          => $name,
            'slug'          => $slug . '-' . substr(bin2hex(random_bytes(2)), 0, 3),
            'description'   => trim((string) $this->request->getPost('description')),
            'display_order' => (int) ($this->request->getPost('display_order') ?: 10),
        ]);

        $this->setFlash('success', 'Category "' . $name . '" added.');

        return redirect()->to(site_url('admin/products'));
    }

    /**
     * FUNCTION: updateBrand()
     *
     * PURPOSE:
     * Updates an existing eyewear brand from the Admin Catalog management table.
     */
    public function updateBrand(int $brandId): RedirectResponse
    {
        if (! $this->validate(['name' => 'required|min_length[2]|max_length[80]'])) {
            return redirect()->back()->with('errors', $this->validator->getErrors());
        }

        $name = trim((string) $this->request->getPost('name'));
        $this->productModel->updateBrand($brandId, [
            'name'        => $name,
            'country'     => trim((string) $this->request->getPost('country')),
            'description' => trim((string) $this->request->getPost('description')),
        ]);

        (new AuditLogModel())->logEvent(
            (int) $this->session->get('user_id'),
            'brand_updated',
            'brand',
            $brandId,
            'Updated brand ' . $name,
            $this->request->getIPAddress(),
            $this->request->getUserAgent()->getAgentString()
        );

        $this->setFlash('success', 'Brand "' . $name . '" updated.');

        return redirect()->to(site_url('admin/products'));
    }

    /**
     * FUNCTION: revokeBrand()
     *
     * PURPOSE:
     * Revokes or re-activates a brand's storefront availability.
     */
    public function revokeBrand(int $brandId): RedirectResponse
    {
        $next = $this->productModel->toggleBrandActive($brandId);
        if ($next === null) {
            $this->setFlash('error', 'Brand not found.');

            return redirect()->to(site_url('admin/products'));
        }

        (new AuditLogModel())->logEvent(
            (int) $this->session->get('user_id'),
            $next === 1 ? 'brand_activated' : 'brand_revoked',
            'brand',
            $brandId,
            'Set brand active=' . $next,
            $this->request->getIPAddress(),
            $this->request->getUserAgent()->getAgentString()
        );

        $this->setFlash('info', $next === 1 ? 'Brand activated.' : 'Brand revoked (hidden from storefront).');

        return redirect()->to(site_url('admin/products'));
    }

    /**
     * FUNCTION: deleteBrand()
     *
     * PURPOSE:
     * Moves a brand to Trash (`deleted_at`) if no active products reference it.
     */
    public function deleteBrand(int $brandId): RedirectResponse
    {
        $res = $this->productModel->deleteBrand($brandId);
        if ($res['ok']) {
            (new AuditLogModel())->logEvent(
                (int) $this->session->get('user_id'),
                'brand_trashed',
                'brand',
                $brandId,
                $res['message'],
                $this->request->getIPAddress(),
                $this->request->getUserAgent()->getAgentString()
            );
        }

        $this->setFlash($res['ok'] ? 'info' : 'error', $res['message']);

        return redirect()->to(site_url('admin/products'));
    }

    /**
     * FUNCTION: updateCategory()
     *
     * PURPOSE:
     * Updates an existing category's name, order, and description.
     */
    public function updateCategory(int $categoryId): RedirectResponse
    {
        if (! $this->validate(['name' => 'required|min_length[2]|max_length[80]'])) {
            return redirect()->back()->with('errors', $this->validator->getErrors());
        }

        $name = trim((string) $this->request->getPost('name'));
        $this->productModel->updateCategory($categoryId, [
            'name'          => $name,
            'description'   => trim((string) $this->request->getPost('description')),
            'display_order' => (int) ($this->request->getPost('display_order') ?: 10),
        ]);

        (new AuditLogModel())->logEvent(
            (int) $this->session->get('user_id'),
            'category_updated',
            'category',
            $categoryId,
            'Updated category ' . $name,
            $this->request->getIPAddress(),
            $this->request->getUserAgent()->getAgentString()
        );

        $this->setFlash('success', 'Category "' . $name . '" updated.');

        return redirect()->to(site_url('admin/products'));
    }

    /**
     * FUNCTION: revokeCategory()
     *
     * PURPOSE:
     * Revokes or re-activates a category's storefront availability.
     */
    public function revokeCategory(int $categoryId): RedirectResponse
    {
        $next = $this->productModel->toggleCategoryActive($categoryId);
        if ($next === null) {
            $this->setFlash('error', 'Category not found.');

            return redirect()->to(site_url('admin/products'));
        }

        (new AuditLogModel())->logEvent(
            (int) $this->session->get('user_id'),
            $next === 1 ? 'category_activated' : 'category_revoked',
            'category',
            $categoryId,
            'Set category active=' . $next,
            $this->request->getIPAddress(),
            $this->request->getUserAgent()->getAgentString()
        );

        $this->setFlash('info', $next === 1 ? 'Category activated.' : 'Category revoked (hidden from storefront).');

        return redirect()->to(site_url('admin/products'));
    }

    /**
     * FUNCTION: deleteCategory()
     *
     * PURPOSE:
     * Moves a category to Trash (`deleted_at`) if no active products reference it.
     */
    public function deleteCategory(int $categoryId): RedirectResponse
    {
        $res = $this->productModel->deleteCategory($categoryId);
        if ($res['ok']) {
            (new AuditLogModel())->logEvent(
                (int) $this->session->get('user_id'),
                'category_trashed',
                'category',
                $categoryId,
                $res['message'],
                $this->request->getIPAddress(),
                $this->request->getUserAgent()->getAgentString()
            );
        }

        $this->setFlash($res['ok'] ? 'info' : 'error', $res['message']);

        return redirect()->to(site_url('admin/products'));
    }

    /**
     * @return array<string, mixed>
     */
    private function extractProductPayload(): array
    {
        $mrp          = (float) $this->request->getPost('mrp');
        $sellingPrice = (float) $this->request->getPost('selling_price');
        $discountPct  = ($mrp > $sellingPrice && $mrp > 0) ? (int) round((($mrp - $sellingPrice) / $mrp) * 100) : 0;

        return [
            'category_id'       => (int) $this->request->getPost('category_id'),
            'brand_id'          => (int) $this->request->getPost('brand_id'),
            'name'              => trim((string) $this->request->getPost('name')),
            'short_description' => trim((string) $this->request->getPost('short_description')),
            'description'       => trim((string) $this->request->getPost('description')),
            'frame_shape'       => trim((string) ($this->request->getPost('frame_shape') ?: 'Rectangle')),
            'frame_material'    => trim((string) ($this->request->getPost('frame_material') ?: 'Acetate')),
            'frame_color'       => trim((string) ($this->request->getPost('frame_color') ?: 'Matte Black')),
            'frame_size'        => trim((string) ($this->request->getPost('frame_size') ?: 'Medium')),
            'lens_width_mm'     => $this->request->getPost('lens_width_mm') ? (int) $this->request->getPost('lens_width_mm') : null,
            'bridge_width_mm'   => $this->request->getPost('bridge_width_mm') ? (int) $this->request->getPost('bridge_width_mm') : null,
            'temple_length_mm'  => $this->request->getPost('temple_length_mm') ? (int) $this->request->getPost('temple_length_mm') : null,
            'rim_type'          => trim((string) ($this->request->getPost('rim_type') ?: 'Full-Rim')),
            'gender'            => trim((string) ($this->request->getPost('gender') ?: 'unisex')),
            'age_group'         => trim((string) ($this->request->getPost('age_group') ?: 'adults')),
            'cost_price'        => round((float) $this->request->getPost('cost_price'), 2),
            'mrp'               => round($mrp, 2),
            'selling_price'     => round($sellingPrice, 2),
            'discount_percent'  => $discountPct,
            'warranty_months'   => (int) ($this->request->getPost('warranty_months') ?: 12),
            'is_featured'       => $this->request->getPost('is_featured') ? 1 : 0,
            'is_best_seller'    => $this->request->getPost('is_best_seller') ? 1 : 0,
            'is_new_arrival'    => $this->request->getPost('is_new_arrival') ? 1 : 0,
            'is_active'         => $this->request->getPost('is_active', FILTER_DEFAULT) !== null ? ($this->request->getPost('is_active') ? 1 : 0) : 1,
        ];
    }

    private function handleProductImageUpload(): ?string
    {
        $file = $this->request->getFile('product_image');
        if ($file === null || $file->getError() === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        if (! $file->isValid() || $file->hasMoved()) {
            return null;
        }

        $uploadDir = FCPATH . 'assets' . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'products';
        if (! is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        $newName = $file->getRandomName();
        $file->move($uploadDir, $newName);

        return 'assets/uploads/products/' . $newName;
    }

    private function uniqueSlug(string $name): string
    {
        $base = url_title($name, '-', true);

        return $base . '-' . substr(bin2hex(random_bytes(2)), 0, 4);
    }
}
