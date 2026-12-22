<?php

/**
 * FILE: ProductModel.php
 *
 * PURPOSE:
 * Handles all catalog reads, multi-attribute filtering, keyword search,
 * homepage highlights, product detail retrieval, and multi-angle image queries.
 *
 * RESPONSIBILITIES:
 * 1. Query filtered products by category, brand, price, shape, material, color,
 *    gender, age group, collection flag, and search keyword.
 * 2. Supply distinct filter options directly from active catalog records.
 * 3. Fetch complete product detail records with category, brand, stock, and images.
 * 4. Retrieve related frames for product detail cross-discovery.
 *
 * CONNECTED MODEL:
 * CategoryModel.php
 *
 * LOCATION:
 * app/Models/
 */

namespace App\Models;

use CodeIgniter\Database\BaseBuilder;
use CodeIgniter\Model;

/**
 * Optical catalog product model.
 */
class ProductModel extends Model
{
    protected $table            = 'products';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = true;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'category_id',
        'brand_id',
        'sku',
        'name',
        'slug',
        'short_description',
        'description',
        'frame_shape',
        'frame_material',
        'frame_color',
        'frame_size',
        'lens_width_mm',
        'bridge_width_mm',
        'temple_length_mm',
        'rim_type',
        'gender',
        'age_group',
        'cost_price',
        'mrp',
        'selling_price',
        'discount_percent',
        'warranty_months',
        'is_featured',
        'is_best_seller',
        'is_new_arrival',
        'is_active',
        'units_sold',
    ];

    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
    protected $deletedField  = 'deleted_at';

    /**
     * FUNCTION: baseCatalogBuilder()
     *
     * PURPOSE:
     * Constructs the shared base query joining category, brand, stock, and primary image.
     *
     * WHY IT IS REQUIRED:
     * Keeps all catalog listing queries DRY and guarantees consistent availability fields.
     */
    private function baseCatalogBuilder(): BaseBuilder
    {
        return $this->db->table('products p')
            ->select(
                'p.*, c.name AS category_name, c.slug AS category_slug, '
                . 'b.name AS brand_name, b.slug AS brand_slug, '
                . 'COALESCE(ps.quantity_on_hand, 0) AS stock_qty, '
                . 'COALESCE(ps.reorder_level, 5) AS reorder_level, '
                . 'pi.image_path AS primary_image'
            )
            ->join('categories c', 'c.id = p.category_id')
            ->join('brands b', 'b.id = p.brand_id')
            ->join('product_stock ps', 'ps.product_id = p.id', 'left')
            ->join('product_images pi', 'pi.product_id = p.id AND pi.is_primary = 1', 'left')
            ->where('p.is_active', 1)
            ->where('p.deleted_at IS NULL', null, false)
            ->where('c.is_active', 1)
            ->where('b.is_active', 1);
    }

    /**
     * FUNCTION: getHomepageSection()
     *
     * PURPOSE:
     * Fetches up to `$limit` active products for a homepage flag (`is_featured`,
     * `is_best_seller`, or `is_new_arrival`).
     *
     * WHY IT IS REQUIRED:
     * Drives the Featured, Best Sellers, and New Arrivals storefront sections from DB.
     *
     * @return list<array<string, mixed>>
     */
    public function getHomepageSection(string $flagColumn, int $limit = 4): array
    {
        $allowedFlags = ['is_featured', 'is_best_seller', 'is_new_arrival'];
        if (! in_array($flagColumn, $allowedFlags, true)) {
            $flagColumn = 'is_featured';
        }

        return $this->baseCatalogBuilder()
            ->where('p.' . $flagColumn, 1)
            ->orderBy('p.units_sold', 'DESC')
            ->orderBy('p.id', 'DESC')
            ->limit($limit)
            ->get()
            ->getResultArray();
    }

    /**
     * FUNCTION: getFilteredCatalog()
     *
     * PURPOSE:
     * Executes parameterized multi-attribute search and filtering across the catalog.
     *
     * WHY IT IS REQUIRED:
     * Powers the Lenskart-style `/shop` catalog page with category, brand, price,
     * shape, material, color, gender, age-group, keyword, and sorting controls.
     *
     * @param array<string, mixed> $filters
     *
     * @return list<array<string, mixed>>
     */
    public function getFilteredCatalog(array $filters): array
    {
        $builder = $this->baseCatalogBuilder();

        if (! empty($filters['category'])) {
            $builder->where('c.slug', $filters['category']);
        }
        if (! empty($filters['brand'])) {
            $builder->where('b.slug', $filters['brand']);
        }
        if (! empty($filters['shape'])) {
            $builder->where('p.frame_shape', $filters['shape']);
        }
        if (! empty($filters['material'])) {
            $builder->where('p.frame_material', $filters['material']);
        }
        if (! empty($filters['color'])) {
            $builder->where('p.frame_color', $filters['color']);
        }
        if (! empty($filters['gender'])) {
            $builder->where('p.gender', $filters['gender']);
        }
        if (! empty($filters['age_group'])) {
            $builder->where('p.age_group', $filters['age_group']);
        }
        if ($filters['min_price'] !== '' && $filters['min_price'] !== null) {
            $builder->where('p.selling_price >=', (float) $filters['min_price']);
        }
        if ($filters['max_price'] !== '' && $filters['max_price'] !== null) {
            $builder->where('p.selling_price <=', (float) $filters['max_price']);
        }
        if (! empty($filters['in_stock'])) {
            $builder->where('COALESCE(ps.quantity_on_hand, 0) >', 0);
        }

        if (! empty($filters['collection'])) {
            match ($filters['collection']) {
                'featured'    => $builder->where('p.is_featured', 1),
                'bestsellers' => $builder->where('p.is_best_seller', 1),
                'new'         => $builder->where('p.is_new_arrival', 1),
                default       => null,
            };
        }

        if (! empty($filters['q'])) {
            $term = trim((string) $filters['q']);
            $builder->groupStart()
                ->like('p.name', $term)
                ->orLike('p.sku', $term)
                ->orLike('b.name', $term)
                ->orLike('p.frame_shape', $term)
                ->orLike('p.frame_material', $term)
                ->orLike('p.frame_color', $term)
                ->orLike('p.short_description', $term)
                ->groupEnd();
        }

        match ($filters['sort'] ?? 'featured') {
            'price_asc'   => $builder->orderBy('p.selling_price', 'ASC'),
            'price_desc'  => $builder->orderBy('p.selling_price', 'DESC'),
            'bestselling' => $builder->orderBy('p.units_sold', 'DESC'),
            'newest'      => $builder->orderBy('p.id', 'DESC'),
            default       => $builder->orderBy('p.is_featured', 'DESC')->orderBy('p.id', 'DESC'),
        };

        return $builder->get()->getResultArray();
    }

    /**
     * FUNCTION: getFilterOptions()
     *
     * PURPOSE:
     * Fetches active categories, brands, and distinct frame attributes for filter dropdowns.
     *
     * WHY IT IS REQUIRED:
     * Keeps sidebar filter options synchronized with real database catalog inventory.
     *
     * @return array<string, list<mixed>>
     */
    public function getFilterOptions(): array
    {
        $categories = $this->db->table('categories')
            ->select('name, slug')
            ->where('is_active', 1)
            ->where('deleted_at IS NULL', null, false)
            ->orderBy('display_order', 'ASC')
            ->get()
            ->getResultArray();

        $brands = $this->db->table('brands')
            ->select('name, slug')
            ->where('is_active', 1)
            ->where('deleted_at IS NULL', null, false)
            ->orderBy('name', 'ASC')
            ->get()
            ->getResultArray();

        $distinct = function (string $column): array {
            $rows = $this->db->table('products')
                ->distinct()
                ->select($column)
                ->where('is_active', 1)
                ->where('deleted_at IS NULL', null, false)
                ->orderBy($column, 'ASC')
                ->get()
                ->getResultArray();

            return array_values(array_filter(array_column($rows, $column)));
        };

        return [
            'categories' => $categories,
            'brands'     => $brands,
            'shapes'     => $distinct('frame_shape'),
            'materials'  => $distinct('frame_material'),
            'colors'     => $distinct('frame_color'),
            'genders'    => $distinct('gender'),
            'age_groups' => $distinct('age_group'),
        ];
    }

    /**
     * FUNCTION: findDetailBySlug()
     *
     * PURPOSE:
     * Loads a single active product by slug along with brand, category, stock,
     * and all ordered angle images.
     *
     * WHY IT IS REQUIRED:
     * Powers the `/product/{slug}` detail view and multi-angle 360° preview gallery.
     *
     * @return array<string, mixed>|null
     */
    public function findDetailBySlug(string $slug): ?array
    {
        $product = $this->baseCatalogBuilder()
            ->where('p.slug', $slug)
            ->get()
            ->getRowArray();

        if (! $product) {
            return null;
        }

        $product['images'] = $this->db->table('product_images')
            ->where('product_id', (int) $product['id'])
            ->orderBy('is_primary', 'DESC')
            ->orderBy('sort_order', 'ASC')
            ->get()
            ->getResultArray();

        return $product;
    }

    /**
     * FUNCTION: getRelatedProducts()
     *
     * PURPOSE:
     * Returns up to `$limit` active products from the same category excluding the current item.
     *
     * WHY IT IS REQUIRED:
     * Supports product discovery on product detail pages.
     *
     * @return list<array<string, mixed>>
     */
    public function getRelatedProducts(int $categoryId, int $excludeProductId, int $limit = 3): array
    {
        return $this->baseCatalogBuilder()
            ->where('p.category_id', $categoryId)
            ->where('p.id !=', $excludeProductId)
            ->orderBy('p.is_best_seller', 'DESC')
            ->limit($limit)
            ->get()
            ->getResultArray();
    }

    /**
     * FUNCTION: getAdminProductList()
     *
     * PURPOSE:
     * Lists all non-deleted products (active and inactive) with brand, category,
     * stock, and primary barcode for Admin management.
     *
     * WHY IT IS REQUIRED:
     * Allows Admins to view, edit, deactivate, and reactivate any catalog item.
     *
     * @return list<array<string, mixed>>
     */
    public function getAdminProductList(?string $search = null): array
    {
        $builder = $this->db->table('products p')
            ->select(
                'p.*, c.name AS category_name, b.name AS brand_name, '
                . 'COALESCE(ps.quantity_on_hand, 0) AS stock_qty, '
                . 'COALESCE(ps.reorder_level, 5) AS reorder_level, '
                . 'pb.barcode_value'
            )
            ->join('categories c', 'c.id = p.category_id')
            ->join('brands b', 'b.id = p.brand_id')
            ->join('product_stock ps', 'ps.product_id = p.id', 'left')
            ->join('product_barcodes pb', 'pb.product_id = p.id AND pb.is_primary = 1', 'left')
            ->where('p.deleted_at IS NULL', null, false);

        if ($search !== null && trim($search) !== '') {
            $term = trim($search);
            $builder->groupStart()
                ->like('p.name', $term)
                ->orLike('p.sku', $term)
                ->orLike('b.name', $term)
                ->orLike('pb.barcode_value', $term)
                ->groupEnd();
        }

        return $builder->orderBy('p.id', 'DESC')->get()->getResultArray();
    }

    /**
     * FUNCTION: getAllCategoriesAndBrands()
     *
     * PURPOSE:
     * Returns all categories and brands for Admin forms and management tables.
     *
     * WHY IT IS REQUIRED:
     * Powers Admin product creation forms and brand/category directories.
     *
     * @return array{categories: list<array<string, mixed>>, brands: list<array<string, mixed>>}
     */
    public function getAllCategoriesAndBrands(): array
    {
        $categories = $this->db->table('categories')
            ->where('deleted_at IS NULL', null, false)
            ->orderBy('display_order', 'ASC')
            ->get()
            ->getResultArray();

        $brands = $this->db->table('brands')
            ->where('deleted_at IS NULL', null, false)
            ->orderBy('name', 'ASC')
            ->get()
            ->getResultArray();

        return ['categories' => $categories, 'brands' => $brands];
    }

    /**
     * FUNCTION: createAdminProduct()
     *
     * PURPOSE:
     * Transactionally creates a product, initializes `product_stock`, generates
     * a primary `product_barcodes` entry, and attaches an optional primary image.
     *
     * WHY IT IS REQUIRED:
     * Ensures every Admin-created product immediately has valid inventory and barcode records.
     *
     * @param array<string, mixed> $data
     */
    public function createAdminProduct(array $data, int $initialStock, int $reorderLevel, ?string $imagePath, int $actorUserId): int
    {
        $now = date('Y-m-d H:i:s');
        $this->db->transBegin();

        $this->insert($data);
        $productId = (int) $this->getInsertID();

        $this->db->table('product_stock')->insert([
            'product_id'        => $productId,
            'quantity_on_hand'  => max(0, $initialStock),
            'reorder_level'     => max(1, $reorderLevel),
            'last_purchased_at' => $now,
            'created_at'        => $now,
            'updated_at'        => $now,
        ]);

        if ($initialStock > 0) {
            $this->db->table('stock_movements')->insert([
                'product_id'     => $productId,
                'movement_type'  => 'initial_stock',
                'quantity_delta' => $initialStock,
                'balance_after'  => $initialStock,
                'reference_type' => 'product',
                'reference_id'   => $productId,
                'actor_user_id'  => $actorUserId,
                'notes'          => 'Initial product stock on creation',
                'created_at'     => $now,
            ]);
        }

        (new BarcodeModel())->assignBarcode($productId);

        if ($imagePath !== null) {
            $this->db->table('product_images')->insert([
                'product_id'  => $productId,
                'image_path'  => $imagePath,
                'angle_label' => 'Front View',
                'is_primary'  => 1,
                'sort_order'  => 1,
                'created_at'  => $now,
                'updated_at'  => $now,
            ]);
        }

        if ($this->db->transStatus() === false) {
            $this->db->transRollback();

            return 0;
        }

        $this->db->transCommit();

        return $productId;
    }

    /**
     * FUNCTION: attachPrimaryImage()
     *
     * PURPOSE:
     * Updates or inserts the primary image for an edited product.
     *
     * WHY IT IS REQUIRED:
     * Keeps image updates clean without leaving multiple primary flags.
     */
    public function attachPrimaryImage(int $productId, string $imagePath): void
    {
        $now = date('Y-m-d H:i:s');
        $this->db->table('product_images')
            ->where('product_id', $productId)
            ->update(['is_primary' => 0]);

        $this->db->table('product_images')->insert([
            'product_id'  => $productId,
            'image_path'  => $imagePath,
            'angle_label' => 'Front View',
            'is_primary'  => 1,
            'sort_order'  => 1,
            'created_at'  => $now,
            'updated_at'  => $now,
        ]);
    }

    /**
     * FUNCTION: createBrand()
     *
     * PURPOSE:
     * Inserts a new optical brand record.
     *
     * WHY IT IS REQUIRED:
     * Allows Admins to expand supported optical eyewear brands.
     *
     * @param array<string, mixed> $data
     */
    public function createBrand(array $data): int
    {
        $now = date('Y-m-d H:i:s');
        $this->db->table('brands')->insert([
            'name'        => $data['name'],
            'slug'        => $data['slug'],
            'country'     => $data['country'] ?: null,
            'description' => $data['description'] ?: null,
            'is_active'   => 1,
            'created_at'  => $now,
            'updated_at'  => $now,
        ]);

        return (int) $this->db->insertID();
    }

    /**
     * FUNCTION: createCategory()
     *
     * PURPOSE:
     * Inserts a new optical category record.
     *
     * WHY IT IS REQUIRED:
     * Allows Admins to manage storefront and catalog product categories.
     *
     * @param array<string, mixed> $data
     */
    public function createCategory(array $data): int
    {
        $now = date('Y-m-d H:i:s');
        $this->db->table('categories')->insert([
            'name'          => $data['name'],
            'slug'          => $data['slug'],
            'description'   => $data['description'] ?: null,
            'display_order' => (int) ($data['display_order'] ?? 0),
            'is_active'     => 1,
            'created_at'    => $now,
            'updated_at'    => $now,
        ]);

        return (int) $this->db->insertID();
    }

    /**
     * FUNCTION: updateBrand()
     *
     * PURPOSE:
     * Updates an existing optical brand's name, country, and description.
     */
    public function updateBrand(int $brandId, array $data): bool
    {
        return (bool) $this->db->table('brands')->where('id', $brandId)->update([
            'name'        => $data['name'],
            'country'     => $data['country'] ?: null,
            'description' => $data['description'] ?: null,
            'updated_at'  => date('Y-m-d H:i:s'),
        ]);
    }

    /**
     * FUNCTION: toggleBrandActive()
     *
     * PURPOSE:
     * Revokes or restores active availability of a brand.
     */
    public function toggleBrandActive(int $brandId): ?int
    {
        $row = $this->db->table('brands')->where('id', $brandId)->where('deleted_at IS NULL', null, false)->get()->getRowArray();
        if (! $row) {
            return null;
        }
        $next = ((int) $row['is_active'] === 1) ? 0 : 1;
        $this->db->table('brands')->where('id', $brandId)->update([
            'is_active'  => $next,
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        return $next;
    }

    /**
     * FUNCTION: deleteBrand()
     *
     * PURPOSE:
     * Soft-deletes a brand into the Trash Bin (`deleted_at`) unless active products depend on it.
     *
     * @return array{ok: bool, message: string}
     */
    public function deleteBrand(int $brandId): array
    {
        $row = $this->db->table('brands')->where('id', $brandId)->where('deleted_at IS NULL', null, false)->get()->getRowArray();
        if (! $row) {
            return ['ok' => false, 'message' => 'Brand not found.'];
        }
        $linked = $this->db->table('products')->where('brand_id', $brandId)->where('deleted_at IS NULL', null, false)->countAllResults();
        if ($linked > 0) {
            return ['ok' => false, 'message' => 'Cannot trash brand "' . $row['name'] . '" while ' . $linked . ' product(s) are assigned to it. Reassign or trash those products first, or use Revoke.'];
        }
        $now = date('Y-m-d H:i:s');
        $this->db->table('brands')->where('id', $brandId)->update(['is_active' => 0, 'deleted_at' => $now, 'updated_at' => $now]);

        return ['ok' => true, 'message' => 'Brand "' . $row['name'] . '" moved to Trash.'];
    }

    /**
     * FUNCTION: updateCategory()
     *
     * PURPOSE:
     * Updates an existing category's name, order, and description.
     */
    public function updateCategory(int $categoryId, array $data): bool
    {
        return (bool) $this->db->table('categories')->where('id', $categoryId)->update([
            'name'          => $data['name'],
            'description'   => $data['description'] ?: null,
            'display_order' => (int) ($data['display_order'] ?? 0),
            'updated_at'    => date('Y-m-d H:i:s'),
        ]);
    }

    /**
     * FUNCTION: toggleCategoryActive()
     *
     * PURPOSE:
     * Revokes or restores active availability of a category.
     */
    public function toggleCategoryActive(int $categoryId): ?int
    {
        $row = $this->db->table('categories')->where('id', $categoryId)->where('deleted_at IS NULL', null, false)->get()->getRowArray();
        if (! $row) {
            return null;
        }
        $next = ((int) $row['is_active'] === 1) ? 0 : 1;
        $this->db->table('categories')->where('id', $categoryId)->update([
            'is_active'  => $next,
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        return $next;
    }

    /**
     * FUNCTION: deleteCategory()
     *
     * PURPOSE:
     * Soft-deletes a category into the Trash Bin unless active products depend on it.
     *
     * @return array{ok: bool, message: string}
     */
    public function deleteCategory(int $categoryId): array
    {
        $row = $this->db->table('categories')->where('id', $categoryId)->where('deleted_at IS NULL', null, false)->get()->getRowArray();
        if (! $row) {
            return ['ok' => false, 'message' => 'Category not found.'];
        }
        $linked = $this->db->table('products')->where('category_id', $categoryId)->where('deleted_at IS NULL', null, false)->countAllResults();
        if ($linked > 0) {
            return ['ok' => false, 'message' => 'Cannot trash category "' . $row['name'] . '" while ' . $linked . ' product(s) belong to it. Use Revoke or reassign products first.'];
        }
        $now = date('Y-m-d H:i:s');
        $this->db->table('categories')->where('id', $categoryId)->update(['is_active' => 0, 'deleted_at' => $now, 'updated_at' => $now]);

        return ['ok' => true, 'message' => 'Category "' . $row['name'] . '" moved to Trash.'];
    }

    /**
     * FUNCTION: getProductsByIdsForCompare()
     *
     * PURPOSE:
     * Fetches up to 4 active products by ID for side-by-side Frame Comparison.
     *
     * WHY IT IS REQUIRED:
     * Lets customers compare price, brand, shape, material, color, and dimensions.
     *
     * @param list<int> $productIds
     *
     * @return list<array<string, mixed>>
     */
    public function getProductsByIdsForCompare(array $productIds): array
    {
        $cleanIds = array_slice(array_values(array_unique(array_filter(array_map('intval', $productIds), static fn (int $id): bool => $id > 0))), 0, 4);
        if ($cleanIds === []) {
            return [];
        }

        return $this->baseCatalogBuilder()
            ->whereIn('p.id', $cleanIds)
            ->get()
            ->getResultArray();
    }

    /**
     * FUNCTION: issueFramePassport()
     *
     * PURPOSE:
     * Generates a unique Digital Frame Passport record for a purchased product.
     *
     * WHY IT IS REQUIRED:
     * Gives every eligible optical frame a verifiable QR identity & warranty link.
     */
    public function issueFramePassport(
        int $productId,
        ?int $orderId,
        ?int $customerId,
        ?string $purchasedOn,
        int $warrantyMonths
    ): string {
        $now          = date('Y-m-d H:i:s');
        $passportCode = 'OS-PAS-' . date('Ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));
        $serial       = 'SN-' . $productId . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));
        $expiresOn    = $warrantyMonths > 0 ? date('Y-m-d', strtotime('+' . $warrantyMonths . ' months')) : null;

        $this->db->table('frame_passports')->insert([
            'passport_code'       => $passportCode,
            'product_id'          => $productId,
            'order_id'            => $orderId,
            'customer_id'         => $customerId,
            'serial_number'       => $serial,
            'purchased_on'        => $purchasedOn ?: date('Y-m-d'),
            'warranty_expires_on' => $expiresOn,
            'is_authentic'        => 1,
            'created_at'          => $now,
            'updated_at'          => $now,
        ]);

        return $passportCode;
    }

    /**
     * FUNCTION: findPublicPassport()
     *
     * PURPOSE:
     * Loads product identity, warranty coverage, and sanitized service history
     * for a Digital Frame Passport code WITHOUT exposing any private customer PII.
     *
     * WHY IT IS REQUIRED:
     * Protects customer privacy on public QR / barcode verification pages.
     *
     * @return array<string, mixed>|null
     */
    public function findPublicPassport(string $passportCode): ?array
    {
        $row = $this->db->table('frame_passports fp')
            ->select(
                'fp.passport_code, fp.serial_number, fp.purchased_on, fp.warranty_expires_on, fp.is_authentic, fp.order_id, '
                . 'p.name AS product_name, p.sku, p.slug, p.frame_shape, p.frame_material, p.frame_color, '
                . 'p.frame_size, p.lens_width_mm, p.bridge_width_mm, p.temple_length_mm, p.rim_type, p.warranty_months, '
                . 'b.name AS brand_name, c.name AS category_name, pi.image_path AS primary_image'
            )
            ->join('products p', 'p.id = fp.product_id')
            ->join('brands b', 'b.id = p.brand_id')
            ->join('categories c', 'c.id = p.category_id')
            ->join('product_images pi', 'pi.product_id = p.id AND pi.is_primary = 1', 'left')
            ->where('fp.passport_code', trim($passportCode))
            ->get()
            ->getRowArray();

        if (! $row) {
            return null;
        }

        // Only authorized sanitized service summary (no customer name/email/notes)
        $row['service_history'] = [];
        if (! empty($row['order_id'])) {
            $row['service_history'] = $this->db->table('service_requests')
                ->select('ticket_number, service_type, status, created_at')
                ->where('order_id', (int) $row['order_id'])
                ->orderBy('id', 'DESC')
                ->get()
                ->getResultArray();
        }
        unset($row['order_id']);

        return $row;
    }

    /**
     * FUNCTION: getPassportsForOrder()
     *
     * PURPOSE:
     * Fetches Digital Frame Passports generated for a specific customer order.
     *
     * WHY IT IS REQUIRED:
     * Allows customers to open or share their frame passports from Order Details.
     *
     * @return list<array<string, mixed>>
     */
    public function getPassportsForOrder(int $orderId): array
    {
        return $this->db->table('frame_passports fp')
            ->select('fp.passport_code, fp.serial_number, p.name AS product_name')
            ->join('products p', 'p.id = fp.product_id')
            ->where('fp.order_id', $orderId)
            ->get()
            ->getResultArray();
    }

    /**
     * FUNCTION: getActiveBrandsWithCounts()
     *
     * PURPOSE:
     * Fetches active eyewear brands with live active product counts and a primary
     * product showcase image for the homepage brand section.
     *
     * WHY IT IS REQUIRED:
     * Powers the curated optical brands showcase cleanly from the centralized database.
     *
     * @return list<array<string, mixed>>
     */
    public function getActiveBrandsWithCounts(): array
    {
        $brands = $this->db->table('brands b')
            ->select('b.*, COUNT(p.id) AS product_count')
            ->join('products p', 'p.brand_id = b.id AND p.is_active = 1 AND p.deleted_at IS NULL', 'left')
            ->where('b.is_active', 1)
            ->where('b.deleted_at IS NULL', null, false)
            ->groupBy('b.id')
            ->orderBy('product_count', 'DESC')
            ->orderBy('b.name', 'ASC')
            ->get()
            ->getResultArray();

        foreach ($brands as &$brand) {
            $sample = $this->db->table('products p')
                ->select('pi.image_path')
                ->join('product_images pi', 'pi.product_id = p.id AND pi.is_primary = 1', 'left')
                ->where('p.brand_id', (int) $brand['id'])
                ->where('p.is_active', 1)
                ->where('p.deleted_at IS NULL', null, false)
                ->orderBy('p.is_best_seller', 'DESC')
                ->orderBy('p.units_sold', 'DESC')
                ->limit(1)
                ->get()
                ->getRowArray();

            $brand['sample_image'] = $sample['image_path'] ?? null;
        }
        unset($brand);

        return $brands;
    }

    /**
     * FUNCTION: getShapeCounts()
     *
     * PURPOSE:
     * Returns active frame shapes with product counts (excluding contact lenses).
     *
     * WHY IT IS REQUIRED:
     * Drives the homepage visual "Explore by Frame Shape" selector dynamically.
     *
     * @return list<array<string, mixed>>
     */
    public function getShapeCounts(): array
    {
        return $this->db->table('products p')
            ->select('p.frame_shape, COUNT(p.id) AS product_count')
            ->where('p.is_active', 1)
            ->where('p.deleted_at IS NULL', null, false)
            ->where('p.frame_shape !=', 'Contact Lens')
            ->groupBy('p.frame_shape')
            ->orderBy('product_count', 'DESC')
            ->orderBy('p.frame_shape', 'ASC')
            ->get()
            ->getResultArray();
    }
}
