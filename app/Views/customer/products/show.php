<?php
/**
 * FILE: show.php
 *
 * PURPOSE:
 * Detailed product page (`/product/{slug}`) featuring pure-CSS multi-angle
 * gallery switching, full optical measurements, live stock status, warranty
 * details, and related eyewear suggestions.
 *
 * LOCATION:
 * app/Views/customer/products/
 */
$images       = $product['images'] ?? [];
$stockQty     = (int) ($product['stock_qty'] ?? 0);
$reorderLevel = (int) ($product['reorder_level'] ?? 5);

if ($stockQty <= 0) {
    $stockBadge = ['label' => 'Currently Out of Stock', 'class' => 'os-badge-danger'];
} elseif ($stockQty <= $reorderLevel) {
    $stockBadge = ['label' => 'Low Stock — Only ' . $stockQty . ' left', 'class' => 'os-badge-amber'];
} else {
    $stockBadge = ['label' => 'In Stock (' . $stockQty . ' available)', 'class' => 'os-badge-success'];
}
?>
<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>

<section class="os-section">
    <div class="os-container">
        <nav class="os-breadcrumbs" aria-label="Breadcrumb">
            <a href="<?= site_url('/') ?>">Home</a>
            <span>/</span>
            <a href="<?= site_url('shop?category=' . urlencode((string) $product['category_slug'])) ?>">
                <?= esc($product['category_name']) ?>
            </a>
            <span>/</span>
            <span><?= esc($product['name']) ?></span>
        </nav>

        <div class="os-detail-grid os-mt-md">
            <!-- Left: Interactive 3D Volumetric Viewer, 3D Camera Try-On & Studio Photos -->
            <div class="os-card os-gallery-card">
                <div class="os-viewer-modes">
                    <input type="radio" name="os_viewer_mode" id="os_mode_3d" class="os-mode-radio os-mode-3d" checked>
                    <input type="radio" name="os_viewer_mode" id="os_mode_vto" class="os-mode-radio os-mode-vto">
                    <input type="radio" name="os_viewer_mode" id="os_mode_photos" class="os-mode-radio os-mode-photos">

                    <div class="os-mode-tabs os-mode-tabs-3" role="tablist" aria-label="Product Viewer Mode">
                        <label for="os_mode_3d" class="os-mode-tab" role="tab">3D Interactive Model</label>
                        <label for="os_mode_vto" class="os-mode-tab" role="tab">3D Camera Try-On</label>
                        <label for="os_mode_photos" class="os-mode-tab" role="tab">Studio Photos (<?= esc((string) count($images)) ?>)</label>
                    </div>

                    <!-- Mode 1: Real Volumetric WebGL 3D Viewer -->
                    <?= view('customer/products/_viewer_3d', ['product' => $product, 'images' => $images]) ?>

                    <!-- Mode 2: Live 3D Camera / Selfie Virtual Try-On + PNG Download -->
                    <?= view('customer/products/_virtual_tryon', ['product' => $product, 'currentRole' => $currentRole ?? 'guest']) ?>

                    <!-- Mode 3: Photorealistic Studio Photos & Technical Blueprints -->
                    <div class="os-mode-panel os-panel-photos">
                        <?php if (! empty($images)): ?>
                            <div class="os-gallery-css">
                                <?php foreach ($images as $idx => $img): ?>
                                    <input
                                        type="radio"
                                        name="os_gallery_angle"
                                        id="os_angle_<?= $idx ?>"
                                        class="os-gallery-radio"
                                        <?= $idx === 0 ? 'checked' : '' ?>
                                    >
                                <?php endforeach; ?>

                                <div class="os-gallery-stage">
                                    <?php foreach ($images as $idx => $img): ?>
                                        <figure class="os-gallery-slide os-slide-<?= $idx ?>">
                                            <img src="<?= esc(base_url($img['image_path']), 'attr') ?>"
                                                 alt="<?= esc($product['name'] . ' — ' . $img['angle_label'], 'attr') ?>">
                                            <figcaption class="os-angle-caption"><?= esc($img['angle_label']) ?></figcaption>
                                        </figure>
                                    <?php endforeach; ?>
                                </div>

                                <div class="os-gallery-thumbs">
                                    <?php foreach ($images as $idx => $img): ?>
                                        <label for="os_angle_<?= $idx ?>" class="os-thumb-btn">
                                            <img src="<?= esc(base_url($img['image_path']), 'attr') ?>"
                                                 alt="<?= esc($img['angle_label'], 'attr') ?>">
                                            <span><?= esc($img['angle_label']) ?></span>
                                        </label>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php else: ?>
                            <div class="os-thumb-placeholder">No product imagery uploaded yet.</div>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="os-info-strip os-mt-md"
                     data-vto-ready="true"
                     data-vto-sku="<?= esc($product['sku'], 'attr') ?>"
                     data-vto-image="<?= esc(! empty($images[0]['image_path']) ? base_url($images[0]['image_path']) : '', 'attr') ?>">
                    <strong>Fit &amp; Styling Guide:</strong>
                    <strong><?= esc($product['frame_size']) ?></strong> frame size
                    (<?= esc((string) ($product['lens_width_mm'] ?? '-')) ?>-<?= esc((string) ($product['bridge_width_mm'] ?? '-')) ?>-<?= esc((string) ($product['temple_length_mm'] ?? '-')) ?> mm).
                    Rotate freely in 3D or switch to <strong>3D Camera Try-On</strong> to preview the fit, download a photo, and share it with family.
                </div>
            </div>

            <!-- Right: Specifications & Availability -->
            <div class="os-card">
                <div class="os-product-meta-row">
                    <span class="os-brand-chip"><?= esc($product['brand_name']) ?> &bull; SKU: <?= esc($product['sku']) ?></span>
                    <span class="os-badge <?= esc($stockBadge['class'], 'attr') ?>"><?= esc($stockBadge['label']) ?></span>
                </div>

                <h1 class="os-mt-sm"><?= esc($product['name']) ?></h1>
                <p class="os-lead"><?= esc($product['short_description'] ?? '') ?></p>

                <div class="os-detail-pricing">
                    <strong class="os-price-lg"><?= esc(format_inr($product['selling_price'] ?? 0, false)) ?></strong>
                    <?php if ((float) ($product['mrp'] ?? 0) > (float) ($product['selling_price'] ?? 0)): ?>
                        <span class="os-price-mrp"><?= esc(format_inr($product['mrp'], false)) ?></span>
                    <?php endif; ?>
                    <?php if ((int) ($product['discount_percent'] ?? 0) > 0): ?>
                        <span class="os-badge os-badge-teal"><?= esc((string) $product['discount_percent']) ?>% OFF</span>
                    <?php endif; ?>
                </div>

                <div class="os-spec-pills os-mt-md">
                    <div class="os-spec-pill">
                        <small>Shape</small>
                        <strong><?= esc($product['frame_shape']) ?></strong>
                    </div>
                    <div class="os-spec-pill">
                        <small>Material</small>
                        <strong><?= esc($product['frame_material']) ?></strong>
                    </div>
                    <div class="os-spec-pill">
                        <small>Frame Size Guide</small>
                        <div class="os-size-pills" aria-label="Frame Size Guide">
                            <?php
                                $activeSizeMap = ['Narrow' => 'S', 'Medium' => 'M', 'Wide' => 'L', 'Standard' => 'M'];
                                $activeSizeKey = $activeSizeMap[$product['frame_size'] ?? 'Medium'] ?? 'M';
                            ?>
                            <?php foreach (['S', 'M', 'L', 'XL'] as $sz): ?>
                                <span class="os-size-box <?= $sz === $activeSizeKey ? 'is-selected' : '' ?>"><?= $sz ?></span>
                            <?php endforeach; ?>
                            <strong style="margin-left:0.35rem; font-size:0.84rem;"><?= esc($product['frame_size']) ?></strong>
                        </div>
                    </div>
                    <div class="os-spec-pill">
                        <small>Dimensions</small>
                        <strong>
                            <?= esc((string) ($product['lens_width_mm'] ?? '-')) ?>-<?= esc((string) ($product['bridge_width_mm'] ?? '-')) ?>-<?= esc((string) ($product['temple_length_mm'] ?? '-')) ?> mm
                        </strong>
                    </div>
                </div>

                <div class="os-trust-mini-row os-mt-sm">
                    <span>14 Days Exchange</span>
                    <span>&bull;</span>
                    <span>Easy Returns</span>
                    <span>&bull;</span>
                    <span><?= esc((string) ((int) ($product['warranty_months'] ?? 12) > 0 ? $product['warranty_months'] . ' Months Warranty' : 'Sealed Clinical Pack')) ?></span>
                </div>

                <div class="os-mt-md">
                    <?php if (($currentRole ?? 'guest') === 'customer'): ?>
                        <?php if ($stockQty > 0): ?>
                            <form action="<?= site_url('customer/cart/add') ?>" method="post" class="os-form">
                                <?= csrf_field() ?>
                                <input type="hidden" name="product_id" value="<?= esc((string) $product['id'], 'attr') ?>">

                                <div class="os-card-grid os-grid-2">
                                    <?php if (($product['category_slug'] ?? '') !== 'contact-lenses'): ?>
                                        <div class="os-form-group">
                                            <label for="lens_option" class="os-label">Lens Package</label>
                                            <select id="lens_option" name="lens_option" class="os-input">
                                                <?php foreach (\App\Models\OrderModel::LENS_OPTIONS as $optKey => $optMeta): ?>
                                                    <option value="<?= esc($optKey, 'attr') ?>"><?= esc($optMeta['label']) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                    <?php endif; ?>

                                    <div class="os-form-group">
                                        <label for="quantity" class="os-label">Quantity</label>
                                        <input type="number" id="quantity" name="quantity" class="os-input" value="1" min="1" max="<?= esc((string) min(10, $stockQty), 'attr') ?>">
                                    </div>
                                </div>

                                <div class="os-hero-cta">
                                    <button type="submit" class="os-btn os-btn-primary">Add to Cart</button>
                                </div>
                            </form>
                        <?php else: ?>
                            <span class="os-btn os-btn-muted">Currently Out of Stock</span>
                        <?php endif; ?>

                        <div class="os-mt-sm">
                            <?php if (! empty($inWishlist)): ?>
                                <form action="<?= site_url('customer/wishlist/remove') ?>" method="post" class="os-inline-form">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="product_id" value="<?= esc((string) $product['id'], 'attr') ?>">
                                    <button type="submit" class="os-btn os-btn-outline os-btn-sm">Saved in Wishlist (Remove)</button>
                                </form>
                            <?php else: ?>
                                <form action="<?= site_url('customer/wishlist/add') ?>" method="post" class="os-inline-form">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="product_id" value="<?= esc((string) $product['id'], 'attr') ?>">
                                    <button type="submit" class="os-btn os-btn-outline os-btn-sm">Save to Wishlist</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    <?php else: ?>
                        <div class="os-dev-box">
                            <a href="<?= site_url('login') ?>"><strong>Sign in as a Customer</strong></a> to add this frame to your cart,
                            select lens packages, or save to your wishlist.
                        </div>
                    <?php endif; ?>

                    <form action="<?= site_url('compare/toggle') ?>" method="post" class="os-inline-form os-mt-sm">
                        <?= csrf_field() ?>
                        <input type="hidden" name="product_id" value="<?= esc((string) $product['id'], 'attr') ?>">
                        <button type="submit" class="os-btn os-btn-outline os-btn-sm">
                            <?= ! empty($inCompare) ? 'In Comparison (View)' : '+ Compare Frame' ?>
                        </button>
                    </form>
                </div>

                <div class="os-mt-md">
                    <h3>Product Description</h3>
                    <p class="os-muted"><?= esc($product['description'] ?? '') ?></p>
                </div>

                <h3 class="os-mt-md">Optical Specifications</h3>
                <table class="os-table os-mt-sm">
                    <tbody>
                        <tr><th>Category</th><td><?= esc($product['category_name']) ?></td></tr>
                        <tr><th>Brand</th><td><?= esc($product['brand_name']) ?></td></tr>
                        <tr><th>Frame Colour</th><td><?= esc($product['frame_color']) ?></td></tr>
                        <tr><th>Rim Type</th><td><?= esc($product['rim_type']) ?></td></tr>
                        <tr><th>Gender / Age Group</th><td><?= esc(ucfirst((string) $product['gender'])) ?> / <?= esc(ucfirst((string) $product['age_group'])) ?></td></tr>
                        <tr>
                            <th>Warranty</th>
                            <td><?= (int) $product['warranty_months'] > 0 ? esc((string) $product['warranty_months']) . ' Months Manufacturer &amp; Store Warranty' : 'Sealed Consumable Pack' ?></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <?php if (! empty($relatedProducts)): ?>
            <div class="os-mt-md os-section">
                <div class="os-section-head">
                    <h2>Similar <?= esc($product['category_name']) ?></h2>
                    <p>Explore more options in the same optical category.</p>
                </div>
                <div class="os-card-grid os-grid-3">
                    <?php foreach ($relatedProducts as $rel): ?>
                        <?= view('customer/products/_product_card', ['product' => $rel]) ?>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</section>

<script src="<?= base_url('assets/js/eyewear3d.js') ?>" defer></script>
<script src="<?= base_url('assets/js/virtual-tryon.js') ?>" defer></script>

<?= $this->endSection() ?>
