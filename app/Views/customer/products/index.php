<?php
/**
 * FILE: index.php
 *
 * PURPOSE:
 * Optical Stop storefront catalog listing with pure-HTML/CSS multi-attribute
 * filtering (category, collection, brand, shape, material, colour, gender,
 * age group, price range, availability, keyword search, and sorting).
 *
 * LOCATION:
 * app/Views/customer/products/
 */
?>
<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>

<section class="os-section">
    <div class="os-container">
        <div class="os-catalog-head">
            <div>
                <span class="os-eyebrow">Optical Stop Collection</span>
                <h1>Browse Spectacles, Sunglasses &amp; Contact Lenses</h1>
                <p class="os-muted">
                    Showing <strong><?= esc((string) count($products)) ?></strong> matching product(s)
                    <?php if (! empty($filters['q'])): ?>
                        for search <strong>"<?= esc($filters['q']) ?>"</strong>
                    <?php endif; ?>
                </p>
            </div>
            <a href="<?= site_url('shop') ?>" class="os-btn os-btn-outline os-btn-sm">Reset All Filters</a>
        </div>

        <div class="os-catalog-layout os-mt-md">
            <!-- Left Filter Sidebar (Pure HTML GET Form, Zero JS) -->
            <aside class="os-card os-filter-sidebar" aria-label="Product Filters">
                <h2>Filter Eyewear</h2>
                <form action="<?= site_url('shop') ?>" method="get" class="os-form os-mt-sm">
                    <div class="os-form-group">
                        <label for="f_q" class="os-label">Keyword / SKU</label>
                        <input type="text" id="f_q" name="q" class="os-input"
                               value="<?= esc($filters['q'] ?? '') ?>" placeholder="Frame name, brand, SKU...">
                    </div>

                    <div class="os-form-group">
                        <label for="f_category" class="os-label">Category</label>
                        <select id="f_category" name="category" class="os-input">
                            <option value="">All Categories</option>
                            <?php foreach ($filterOptions['categories'] ?? [] as $cat): ?>
                                <option value="<?= esc($cat['slug'], 'attr') ?>" <?= ($filters['category'] ?? '') === $cat['slug'] ? 'selected' : '' ?>>
                                    <?= esc($cat['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="os-form-group">
                        <label for="f_collection" class="os-label">Collection</label>
                        <select id="f_collection" name="collection" class="os-input">
                            <option value="">All Collections</option>
                            <option value="featured" <?= ($filters['collection'] ?? '') === 'featured' ? 'selected' : '' ?>>Featured</option>
                            <option value="bestsellers" <?= ($filters['collection'] ?? '') === 'bestsellers' ? 'selected' : '' ?>>Best Sellers</option>
                            <option value="new" <?= ($filters['collection'] ?? '') === 'new' ? 'selected' : '' ?>>New Arrivals</option>
                        </select>
                    </div>

                    <div class="os-form-group">
                        <label for="f_brand" class="os-label">Brand</label>
                        <select id="f_brand" name="brand" class="os-input">
                            <option value="">All Brands</option>
                            <?php foreach ($filterOptions['brands'] ?? [] as $brand): ?>
                                <option value="<?= esc($brand['slug'], 'attr') ?>" <?= ($filters['brand'] ?? '') === $brand['slug'] ? 'selected' : '' ?>>
                                    <?= esc($brand['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="os-form-group">
                        <label for="f_shape" class="os-label">Frame Shape</label>
                        <select id="f_shape" name="shape" class="os-input">
                            <option value="">All Shapes</option>
                            <?php foreach ($filterOptions['shapes'] ?? [] as $shape): ?>
                                <option value="<?= esc($shape, 'attr') ?>" <?= ($filters['shape'] ?? '') === $shape ? 'selected' : '' ?>>
                                    <?= esc($shape) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="os-form-group">
                        <label for="f_material" class="os-label">Frame Material</label>
                        <select id="f_material" name="material" class="os-input">
                            <option value="">All Materials</option>
                            <?php foreach ($filterOptions['materials'] ?? [] as $material): ?>
                                <option value="<?= esc($material, 'attr') ?>" <?= ($filters['material'] ?? '') === $material ? 'selected' : '' ?>>
                                    <?= esc($material) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="os-form-group">
                        <label for="f_color" class="os-label">Colour</label>
                        <select id="f_color" name="color" class="os-input">
                            <option value="">All Colours</option>
                            <?php foreach ($filterOptions['colors'] ?? [] as $color): ?>
                                <option value="<?= esc($color, 'attr') ?>" <?= ($filters['color'] ?? '') === $color ? 'selected' : '' ?>>
                                    <?= esc($color) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="os-card-grid os-grid-2">
                        <div class="os-form-group">
                            <label for="f_gender" class="os-label">Gender</label>
                            <select id="f_gender" name="gender" class="os-input">
                                <option value="">Any</option>
                                <?php foreach ($filterOptions['genders'] ?? [] as $g): ?>
                                    <option value="<?= esc($g, 'attr') ?>" <?= ($filters['gender'] ?? '') === $g ? 'selected' : '' ?>>
                                        <?= esc(ucfirst($g)) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="os-form-group">
                            <label for="f_age" class="os-label">Age Group</label>
                            <select id="f_age" name="age_group" class="os-input">
                                <option value="">Any</option>
                                <?php foreach ($filterOptions['age_groups'] ?? [] as $age): ?>
                                    <option value="<?= esc($age, 'attr') ?>" <?= ($filters['age_group'] ?? '') === $age ? 'selected' : '' ?>>
                                        <?= esc(ucfirst($age)) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="os-card-grid os-grid-2">
                        <div class="os-form-group">
                            <label for="f_min" class="os-label">Min Price (₹)</label>
                            <input type="number" id="f_min" name="min_price" class="os-input" min="0" step="100"
                                   value="<?= esc($filters['min_price'] ?? '') ?>" placeholder="500">
                        </div>
                        <div class="os-form-group">
                            <label for="f_max" class="os-label">Max Price (₹)</label>
                            <input type="number" id="f_max" name="max_price" class="os-input" min="0" step="100"
                                   value="<?= esc($filters['max_price'] ?? '') ?>" placeholder="5000">
                        </div>
                    </div>

                    <div class="os-form-group">
                        <label for="f_sort" class="os-label">Sort By</label>
                        <select id="f_sort" name="sort" class="os-input">
                            <option value="featured" <?= ($filters['sort'] ?? '') === 'featured' ? 'selected' : '' ?>>Featured</option>
                            <option value="bestselling" <?= ($filters['sort'] ?? '') === 'bestselling' ? 'selected' : '' ?>>Best Selling</option>
                            <option value="newest" <?= ($filters['sort'] ?? '') === 'newest' ? 'selected' : '' ?>>Newest Arrivals</option>
                            <option value="price_asc" <?= ($filters['sort'] ?? '') === 'price_asc' ? 'selected' : '' ?>>Price: Low to High</option>
                            <option value="price_desc" <?= ($filters['sort'] ?? '') === 'price_desc' ? 'selected' : '' ?>>Price: High to Low</option>
                        </select>
                    </div>

                    <label class="os-checkbox-label">
                        <input type="checkbox" name="in_stock" value="1" <?= ! empty($filters['in_stock']) ? 'checked' : '' ?>>
                        <span>In-stock items only</span>
                    </label>

                    <button type="submit" class="os-btn os-btn-primary os-btn-block">Apply Filters</button>
                </form>
            </aside>

            <!-- Product Grid -->
            <div>
                <?php if (empty($products)): ?>
                    <div class="os-card os-empty-state">
                        <h2>No Matching Optical Products</h2>
                        <p class="os-muted">Try clearing one or more filters or broadening your price range.</p>
                        <a href="<?= site_url('shop') ?>" class="os-btn os-btn-primary os-mt-sm">Show All Products</a>
                    </div>
                <?php else: ?>
                    <div class="os-card-grid os-grid-3">
                        <?php foreach ($products as $product): ?>
                            <?= view('customer/products/_product_card', ['product' => $product]) ?>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<?= $this->endSection() ?>
