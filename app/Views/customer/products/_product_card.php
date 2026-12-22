<?php
/**
 * FILE: _product_card.php
 *
 * PURPOSE:
 * Reusable product card partial shared by the public homepage carousels,
 * `/shop` catalog listing, and related products grid, showing color swatch,
 * exact frame sizing, popularity tag, and 3D/Try-On readiness.
 *
 * LOCATION:
 * app/Views/customer/products/
 */
$stockQty     = (int) ($product['stock_qty'] ?? 0);
$reorderLevel = (int) ($product['reorder_level'] ?? 5);

if ($stockQty <= 0) {
    $stockLabel = 'Out of Stock';
    $stockClass = 'os-badge-danger';
} elseif ($stockQty <= $reorderLevel) {
    $stockLabel = 'Low Stock (' . $stockQty . ' left)';
    $stockClass = 'os-badge-amber';
} else {
    $stockLabel = 'In Stock';
    $stockClass = 'os-badge-success';
}

$colorLower = strtolower((string) ($product['frame_color'] ?? ''));
$swatchHex  = match (true) {
    str_contains($colorLower, 'rose gold') => '#d49a89',
    str_contains($colorLower, 'gold')      => '#c99b3b',
    str_contains($colorLower, 'emerald')   => '#0f5c43',
    str_contains($colorLower, 'tortoise')  => '#78350f',
    str_contains($colorLower, 'crimson')   => '#881337',
    str_contains($colorLower, 'plum')      => '#581c87',
    str_contains($colorLower, 'blue'), str_contains($colorLower, 'cobalt') => '#1d4ed8',
    str_contains($colorLower, 'silver'), str_contains($colorLower, 'gunmetal') => '#64748b',
    str_contains($colorLower, 'crystal'), str_contains($colorLower, 'clear') => '#e0f2fe',
    default                                => '#1e293b',
};

$detailUrl = site_url('product/' . $product['slug']);
$imgUrl    = ! empty($product['primary_image']) ? base_url($product['primary_image']) : '';
$unitsSold = (int) ($product['units_sold'] ?? 0);
$mmSpec    = ! empty($product['temple_length_mm'])
    ? ((int) ($product['lens_width_mm'] ?? 52)) . '-' . ((int) ($product['bridge_width_mm'] ?? 18)) . '-' . ((int) $product['temple_length_mm']) . ' mm'
    : 'Pack Sizing';
?>
<article class="os-card os-product-card">
    <a href="<?= $detailUrl ?>" class="os-product-thumb">
        <?php if ($imgUrl !== ''): ?>
            <img src="<?= esc($imgUrl, 'attr') ?>" alt="<?= esc($product['name'], 'attr') ?>">
        <?php else: ?>
            <div class="os-thumb-placeholder">OPTICAL STOP</div>
        <?php endif; ?>

        <?php if ((int) ($product['discount_percent'] ?? 0) > 0): ?>
            <span class="os-discount-pill"><?= esc((string) $product['discount_percent']) ?>% OFF</span>
        <?php endif; ?>

        <?php if ($unitsSold >= 35): ?>
            <span class="os-popular-pill"><?= esc((string) $unitsSold) ?>+ chosen</span>
        <?php endif; ?>

        <?php if (($product['category_slug'] ?? '') !== 'contact-lenses'): ?>
            <span class="os-badge-tryon-tag">Camera Fit</span>
            <span class="os-badge-360-tag">360&deg; 3D</span>
        <?php else: ?>
            <span class="os-badge-tryon-tag">Lens Try-On</span>
        <?php endif; ?>
    </a>

    <div class="os-product-body">
        <div class="os-product-meta-row">
            <span class="os-brand-chip"><?= esc($product['brand_name'] ?? '') ?></span>
            <span class="os-badge <?= esc($stockClass, 'attr') ?>"><?= esc($stockLabel) ?></span>
        </div>

        <h3 class="os-product-title">
            <a href="<?= $detailUrl ?>"><?= esc($product['name']) ?></a>
        </h3>

        <p class="os-product-specs-mini">
            <span class="os-swatch-dot" style="background-color: <?= esc($swatchHex, 'attr') ?>;" aria-hidden="true"></span>
            <?= esc($product['frame_shape'] ?? '') ?> &bull;
            <?= esc($product['frame_material'] ?? '') ?> &bull;
            <?= esc($mmSpec) ?>
        </p>

        <div class="os-product-footer">
            <div class="os-price-stack">
                <strong class="os-price-now"><?= esc(format_inr($product['selling_price'] ?? 0, false)) ?></strong>
                <?php if ((float) ($product['mrp'] ?? 0) > (float) ($product['selling_price'] ?? 0)): ?>
                    <span class="os-price-mrp"><?= esc(format_inr($product['mrp'], false)) ?></span>
                <?php endif; ?>
            </div>
            <a href="<?= $detailUrl ?>" class="os-btn os-btn-outline os-btn-sm">Try / View</a>
        </div>
    </div>
</article>
