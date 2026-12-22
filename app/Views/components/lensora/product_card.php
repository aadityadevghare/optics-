<?php
/**
 * Adapter Product Card — works seamlessly with Optical Stop's ProductModel rows
 * (`selling_price`, `mrp`, `discount_percent`, `primary_image`, `brand_name`, etc.)
 */
$mrp         = (float) ($p['mrp'] ?? $p['price'] ?? 0);
$salePrice   = (float) ($p['selling_price'] ?? $p['sale_price'] ?? $mrp);
$discountPct = (int) ($p['discount_percent'] ?? $p['discount_pct'] ?? 0);
if ($discountPct === 0 && $mrp > $salePrice && $mrp > 0) {
    $discountPct = (int) round((($mrp - $salePrice) / $mrp) * 100);
}

$img      = ! empty($p['primary_image']) ? $p['primary_image'] : 'assets/lensora/images/prod-rect-black.jpg';
$hoverImg = ! empty($p['hover_image']) ? $p['hover_image'] : null;
$slug     = (string) ($p['slug'] ?? '');
$name     = (string) ($p['name'] ?? 'Eyewear Frame');
$brand    = (string) ($p['brand_name'] ?? 'OPTICAL STOP');
$shape    = (string) ($p['frame_shape'] ?? 'Classic');
$material = (string) ($p['frame_material'] ?? 'Acetate');
$size     = (string) ($p['frame_size'] ?? 'Medium');
$shortDesc = (string) ($p['short_description'] ?? $p['short_desc'] ?? 'Precision optical silhouette crafted for everyday comfort.');
$unitsSold = (int) ($p['units_sold'] ?? 0);

$badgeLabel = '';
$badgeCls   = 'prod-badge-new';
if (! empty($p['is_best_seller']) || strtolower((string) ($p['badge'] ?? '')) === 'best seller') {
    $badgeLabel = 'Best Seller';
    $badgeCls   = 'prod-badge-bestseller';
} elseif (! empty($p['is_new_arrival']) || strtolower((string) ($p['badge'] ?? '')) === 'trending') {
    $badgeLabel = 'New Drop';
    $badgeCls   = 'prod-badge-new';
} elseif (! empty($p['is_featured'])) {
    $badgeLabel = 'Featured';
    $badgeCls   = 'prod-badge-trending';
}

$colorLower = strtolower((string) ($p['frame_color'] ?? ''));
$swatchHex  = match (true) {
    str_contains($colorLower, 'rose gold') => '#d49a89',
    str_contains($colorLower, 'gold')      => '#c99b3b',
    str_contains($colorLower, 'emerald')   => '#0f5c43',
    str_contains($colorLower, 'tortoise')  => '#78350f',
    str_contains($colorLower, 'crimson')   => '#881337',
    str_contains($colorLower, 'plum')      => '#581c87',
    str_contains($colorLower, 'blue'), str_contains($colorLower, 'cobalt') => '#1d4ed8',
    str_contains($colorLower, 'silver'), str_contains($colorLower, 'gunmetal') => '#64748b',
    str_contains($colorLower, 'crystal'), str_contains($colorLower, 'clear') => '#bae6fd',
    default                                => '#1e293b',
};

$isCustomer = (($currentRole ?? '') === 'customer');
?>
<article class="product-card">
    <div class="product-card-media <?= $hoverImg ? 'has-hover-img' : '' ?>">
        <a href="<?= site_url('product/' . $slug) ?>" class="d-block w-100 h-100 position-relative">
            <img src="<?= base_url($img) ?>" alt="<?= esc($name) ?>" class="prod-img-primary" loading="lazy">
            <?php if ($hoverImg): ?>
                <img src="<?= base_url($hoverImg) ?>" alt="<?= esc($name) ?> alternate view" class="prod-img-hover" loading="lazy">
            <?php endif; ?>
        </a>

        <?php if ($badgeLabel !== ''): ?>
            <div class="product-badge-group">
                <span class="prod-badge <?= $badgeCls ?>"><?= esc($badgeLabel) ?></span>
            </div>
        <?php endif; ?>

        <?php if ($isCustomer): ?>
            <form action="<?= site_url('customer/wishlist/add') ?>" method="post" class="m-0">
                <?= csrf_field() ?>
                <input type="hidden" name="product_id" value="<?= (int) ($p['id'] ?? 0) ?>">
                <button type="submit" class="product-wishlist-btn" title="Save to wishlist" aria-label="Save to wishlist">
                    <i class="bi bi-heart"></i>
                </button>
            </form>
        <?php else: ?>
            <a href="<?= site_url('login') ?>" class="product-wishlist-btn" title="Sign in to save" aria-label="Wishlist">
                <i class="bi bi-heart"></i>
            </a>
        <?php endif; ?>

        <div class="product-rating-pill">
            <i class="bi bi-star-fill text-warning"></i>
            <span><?= esc($unitsSold >= 30 ? '4.9' : '4.8') ?></span>
            <?php if ($unitsSold > 0): ?>
                <span class="text-muted fw-normal">(<?= $unitsSold ?>+)</span>
            <?php endif; ?>
        </div>

        <div class="product-hover-actions">
            <button type="button" class="product-hover-btn"
                    data-quick-view="<?= (int) ($p['id'] ?? 0) ?>"
                    data-qv-name="<?= esc($name) ?>"
                    data-qv-brand="<?= esc($brand) ?>"
                    data-qv-slug="<?= esc($slug) ?>"
                    data-qv-img="<?= esc(base_url($img)) ?>"
                    data-qv-shape="<?= esc($shape) ?>"
                    data-qv-material="<?= esc($material) ?>"
                    data-qv-size="<?= esc($size) ?>"
                    data-qv-desc="<?= esc($shortDesc) ?>"
                    data-qv-sale="<?= (int) round($salePrice) ?>"
                    data-qv-mrp="<?= (int) round($mrp) ?>"
                    data-qv-discount="<?= $discountPct ?>"
                    data-qv-cart-url="<?= esc($isCustomer ? site_url('customer/cart/add') : site_url('product/' . $slug)) ?>"
                    data-qv-customer="<?= $isCustomer ? '1' : '0' ?>">
                <i class="bi bi-eye"></i> Quick View
            </button>
            <?php if ($isCustomer): ?>
                <form action="<?= site_url('customer/cart/add') ?>" method="post" class="flex-grow-1 d-flex m-0">
                    <?= csrf_field() ?>
                    <input type="hidden" name="product_id" value="<?= (int) ($p['id'] ?? 0) ?>">
                    <input type="hidden" name="quantity" value="1">
                    <input type="hidden" name="lens_option" value="frame_only">
                    <button type="submit" class="product-hover-btn btn-add w-100">
                        <i class="bi bi-bag-plus"></i> Add
                    </button>
                </form>
            <?php else: ?>
                <a href="<?= site_url('product/' . $slug) ?>" class="product-hover-btn btn-add">
                    <i class="bi bi-eye"></i> View
                </a>
            <?php endif; ?>
        </div>
    </div>

    <div class="product-card-body">
        <div class="product-brand-line"><?= esc($brand) ?></div>
        <a href="<?= site_url('product/' . $slug) ?>" class="product-title"><?= esc($name) ?></a>
        <div class="product-meta"><?= esc($shape) ?> &middot; <?= esc($material) ?> &middot; <?= esc($size) ?></div>

        <div class="product-swatches">
            <span class="swatch-dot active" style="background-color: <?= esc($swatchHex) ?>" title="<?= esc($p['frame_color'] ?? 'Standard') ?>"></span>
        </div>

        <div class="product-price-row">
            <span class="price-current">₹<?= number_format($salePrice, 0) ?></span>
            <?php if ($mrp > $salePrice): ?>
                <span class="price-mrp">₹<?= number_format($mrp, 0) ?></span>
                <?php if ($discountPct > 0): ?>
                    <span class="price-off"><?= $discountPct ?>% OFF</span>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</article>