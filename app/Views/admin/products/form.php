<?php
/**
 * FILE: form.php
 *
 * PURPOSE:
 * Add / Edit Optical Product form supporting full frame dimensions, pricing,
 * collections, initial stock, and validated image uploads.
 *
 * LOCATION:
 * app/Views/admin/products/
 */
$isEdit = ! empty($product);
$errors = session()->getFlashdata('errors') ?? [];
$action = $isEdit ? site_url('admin/products/update/' . $product['id']) : site_url('admin/products/store');
?>
<?= $this->extend('layouts/admin_layout') ?>

<?= $this->section('content') ?>

<section class="os-card">
    <form action="<?= $action ?>" method="post" enctype="multipart/form-data" class="os-form" novalidate>
        <?= csrf_field() ?>

        <div class="os-card-grid os-grid-3">
            <div class="os-form-group">
                <label class="os-label">Category *</label>
                <select name="category_id" class="os-input" required>
                    <?php foreach ($categories ?? [] as $cat): ?>
                        <option value="<?= esc((string) $cat['id'], 'attr') ?>" <?= (string) old('category_id', $product['category_id'] ?? '') === (string) $cat['id'] ? 'selected' : '' ?>>
                            <?= esc($cat['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="os-form-group">
                <label class="os-label">Brand *</label>
                <select name="brand_id" class="os-input" required>
                    <?php foreach ($brands ?? [] as $brand): ?>
                        <option value="<?= esc((string) $brand['id'], 'attr') ?>" <?= (string) old('brand_id', $product['brand_id'] ?? '') === (string) $brand['id'] ? 'selected' : '' ?>>
                            <?= esc($brand['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="os-form-group">
                <label class="os-label">SKU *</label>
                <input type="text" name="sku" class="os-input" value="<?= esc(old('sku', $product['sku'] ?? '')) ?>" <?= $isEdit ? 'disabled' : 'required' ?> placeholder="e.g. OS-SP-1099">
                <?php if (! empty($errors['sku'])): ?><span class="os-field-error"><?= esc($errors['sku']) ?></span><?php endif; ?>
            </div>
        </div>

        <div class="os-card-grid os-grid-2">
            <div class="os-form-group">
                <label class="os-label">Product Name *</label>
                <input type="text" name="name" class="os-input" value="<?= esc(old('name', $product['name'] ?? '')) ?>" required>
                <?php if (! empty($errors['name'])): ?><span class="os-field-error"><?= esc($errors['name']) ?></span><?php endif; ?>
            </div>
            <div class="os-form-group">
                <label class="os-label">Short Description</label>
                <input type="text" name="short_description" class="os-input" value="<?= esc(old('short_description', $product['short_description'] ?? '')) ?>">
            </div>
        </div>

        <div class="os-form-group">
            <label class="os-label">Full Description</label>
            <textarea name="description" rows="2" class="os-input"><?= esc(old('description', $product['description'] ?? '')) ?></textarea>
        </div>

        <div class="os-card-grid os-grid-4">
            <div class="os-form-group"><label class="os-label">Shape</label><input type="text" name="frame_shape" class="os-input" value="<?= esc(old('frame_shape', $product['frame_shape'] ?? 'Rectangle')) ?>"></div>
            <div class="os-form-group"><label class="os-label">Material</label><input type="text" name="frame_material" class="os-input" value="<?= esc(old('frame_material', $product['frame_material'] ?? 'Acetate')) ?>"></div>
            <div class="os-form-group"><label class="os-label">Colour</label><input type="text" name="frame_color" class="os-input" value="<?= esc(old('frame_color', $product['frame_color'] ?? 'Matte Black')) ?>"></div>
            <div class="os-form-group"><label class="os-label">Size</label><input type="text" name="frame_size" class="os-input" value="<?= esc(old('frame_size', $product['frame_size'] ?? 'Medium')) ?>"></div>
        </div>

        <div class="os-card-grid os-grid-4">
            <div class="os-form-group"><label class="os-label">Lens Width (mm)</label><input type="number" name="lens_width_mm" class="os-input" value="<?= esc(old('lens_width_mm', $product['lens_width_mm'] ?? '52')) ?>"></div>
            <div class="os-form-group"><label class="os-label">Bridge (mm)</label><input type="number" name="bridge_width_mm" class="os-input" value="<?= esc(old('bridge_width_mm', $product['bridge_width_mm'] ?? '18')) ?>"></div>
            <div class="os-form-group"><label class="os-label">Temple (mm)</label><input type="number" name="temple_length_mm" class="os-input" value="<?= esc(old('temple_length_mm', $product['temple_length_mm'] ?? '142')) ?>"></div>
            <div class="os-form-group"><label class="os-label">Gender</label>
                <?php $g = old('gender', $product['gender'] ?? 'unisex'); ?>
                <select name="gender" class="os-input">
                    <option value="unisex" <?= $g === 'unisex' ? 'selected' : '' ?>>Unisex</option>
                    <option value="men" <?= $g === 'men' ? 'selected' : '' ?>>Men</option>
                    <option value="women" <?= $g === 'women' ? 'selected' : '' ?>>Women</option>
                    <option value="kids" <?= $g === 'kids' ? 'selected' : '' ?>>Kids</option>
                </select>
            </div>
        </div>

        <div class="os-card-grid os-grid-4">
            <div class="os-form-group"><label class="os-label">Cost Price (₹) *</label><input type="number" step="0.01" name="cost_price" class="os-input" value="<?= esc(old('cost_price', $product['cost_price'] ?? '1000.00')) ?>" required></div>
            <div class="os-form-group"><label class="os-label">MRP (₹) *</label><input type="number" step="0.01" name="mrp" class="os-input" value="<?= esc(old('mrp', $product['mrp'] ?? '2500.00')) ?>" required></div>
            <div class="os-form-group"><label class="os-label">Selling Price (₹) *</label><input type="number" step="0.01" name="selling_price" class="os-input" value="<?= esc(old('selling_price', $product['selling_price'] ?? '1990.00')) ?>" required></div>
            <div class="os-form-group"><label class="os-label">Warranty (Months)</label><input type="number" name="warranty_months" class="os-input" value="<?= esc(old('warranty_months', $product['warranty_months'] ?? '12')) ?>"></div>
        </div>

        <?php if (! $isEdit): ?>
            <div class="os-card-grid os-grid-2">
                <div class="os-form-group"><label class="os-label">Initial Stock Qty *</label><input type="number" name="initial_stock" class="os-input" value="<?= esc(old('initial_stock', '10')) ?>" min="0" required></div>
                <div class="os-form-group"><label class="os-label">Low-Stock Alert Level *</label><input type="number" name="reorder_level" class="os-input" value="<?= esc(old('reorder_level', '5')) ?>" min="1" required></div>
            </div>
        <?php endif; ?>

        <div class="os-form-group">
            <label class="os-label">Product Primary Image (JPG / PNG / WEBP, max 2 MB)</label>
            <input type="file" name="product_image" class="os-input" accept=".jpg,.jpeg,.png,.webp">
            <?php if (! empty($errors['product_image'])): ?><span class="os-field-error"><?= esc($errors['product_image']) ?></span><?php endif; ?>
        </div>

        <div class="os-hero-cta">
            <label class="os-checkbox-label"><input type="checkbox" name="is_featured" value="1" <?= ! empty($product['is_featured']) ? 'checked' : '' ?>><span>Featured</span></label>
            <label class="os-checkbox-label"><input type="checkbox" name="is_best_seller" value="1" <?= ! empty($product['is_best_seller']) ? 'checked' : '' ?>><span>Best Seller</span></label>
            <label class="os-checkbox-label"><input type="checkbox" name="is_new_arrival" value="1" <?= ! empty($product['is_new_arrival']) ? 'checked' : '' ?>><span>New Arrival</span></label>
        </div>

        <div class="os-hero-cta os-mt-sm">
            <button type="submit" class="os-btn os-btn-primary"><?= $isEdit ? 'Save Changes' : 'Create Product' ?></button>
            <a href="<?= site_url('admin/products') ?>" class="os-btn os-btn-outline">Cancel</a>
        </div>
    </form>
</section>

<?= $this->endSection() ?>
