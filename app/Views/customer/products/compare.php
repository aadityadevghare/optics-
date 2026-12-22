<?php
/**
 * FILE: compare.php
 *
 * PURPOSE:
 * Side-by-side Frame Comparison view allowing customers to compare up to 4
 * frames across price, brand, shape, material, colour, dimensions, and stock.
 *
 * LOCATION:
 * app/Views/customer/products/
 */
?>
<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>

<section class="os-section">
    <div class="os-container">
        <div class="os-health-header">
            <div>
                <span class="os-eyebrow">Side-by-Side Spec Check</span>
                <h1>Compare Optical Frames</h1>
            </div>
            <a href="<?= site_url('shop') ?>" class="os-btn os-btn-outline os-btn-sm">Browse Catalog</a>
        </div>

        <!-- Pure HTML GET Selector (Zero JS) -->
        <form action="<?= site_url('compare') ?>" method="get" class="os-card os-form os-mt-md">
            <strong>Select 2 to 4 Frames to Compare:</strong>
            <div class="os-card-grid os-grid-4">
                <?php for ($slot = 0; $slot < 4; $slot++): ?>
                    <select name="ids[]" class="os-input">
                        <option value="">-- Frame Slot <?= $slot + 1 ?> --</option>
                        <?php foreach ($allProducts ?? [] as $p): ?>
                            <option value="<?= esc((string) $p['id'], 'attr') ?>"
                                <?= isset($selectedIds[$slot]) && (int) $selectedIds[$slot] === (int) $p['id'] ? 'selected' : '' ?>>
                                <?= esc($p['name'] . ' (' . format_inr($p['selling_price'], false) . ')') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                <?php endfor; ?>
            </div>
            <div><button type="submit" class="os-btn os-btn-primary os-btn-sm">Compare Selected Frames</button></div>
        </form>

        <?php if (empty($compareProducts)): ?>
            <div class="os-card os-empty-state os-mt-md">
                <h2>No Frames Selected Yet</h2>
                <p class="os-muted">Pick frames above or click "Compare Frame" on any product page.</p>
            </div>
        <?php else: ?>
            <div class="os-card os-mt-md">
                <table class="os-table">
                    <thead>
                        <tr>
                            <th>Attribute</th>
                            <?php foreach ($compareProducts as $cp): ?>
                                <th>
                                    <a href="<?= site_url('product/' . $cp['slug']) ?>"><?= esc($cp['name']) ?></a>
                                </th>
                            <?php endforeach; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <th>Preview</th>
                            <?php foreach ($compareProducts as $cp): ?>
                                <td>
                                    <?php if (! empty($cp['primary_image'])): ?>
                                        <img src="<?= esc(base_url($cp['primary_image']), 'attr') ?>" alt="<?= esc($cp['name'], 'attr') ?>" style="height: 80px; object-fit: contain;">
                                    <?php endif; ?>
                                </td>
                            <?php endforeach; ?>
                        </tr>
                        <tr><th>Selling Price</th><?php foreach ($compareProducts as $cp): ?><td><strong><?= esc(format_inr($cp['selling_price'], false)) ?></strong></td><?php endforeach; ?></tr>
                        <tr><th>Brand</th><?php foreach ($compareProducts as $cp): ?><td><?= esc($cp['brand_name']) ?></td><?php endforeach; ?></tr>
                        <tr><th>Shape</th><?php foreach ($compareProducts as $cp): ?><td><?= esc($cp['frame_shape']) ?></td><?php endforeach; ?></tr>
                        <tr><th>Material</th><?php foreach ($compareProducts as $cp): ?><td><?= esc($cp['frame_material']) ?></td><?php endforeach; ?></tr>
                        <tr><th>Colour</th><?php foreach ($compareProducts as $cp): ?><td><?= esc($cp['frame_color']) ?></td><?php endforeach; ?></tr>
                        <tr><th>Size &amp; Rim</th><?php foreach ($compareProducts as $cp): ?><td><?= esc($cp['frame_size']) ?> &bull; <?= esc($cp['rim_type']) ?></td><?php endforeach; ?></tr>
                        <tr>
                            <th>Dimensions (mm)</th>
                            <?php foreach ($compareProducts as $cp): ?>
                                <td><?= esc((string) ($cp['lens_width_mm'] ?? '-')) ?>-<?= esc((string) ($cp['bridge_width_mm'] ?? '-')) ?>-<?= esc((string) ($cp['temple_length_mm'] ?? '-')) ?></td>
                            <?php endforeach; ?>
                        </tr>
                        <tr><th>Warranty</th><?php foreach ($compareProducts as $cp): ?><td><?= (int) $cp['warranty_months'] > 0 ? esc((string) $cp['warranty_months']) . ' Months' : 'N/A' ?></td><?php endforeach; ?></tr>
                        <tr>
                            <th>Availability</th>
                            <?php foreach ($compareProducts as $cp): ?>
                                <td>
                                    <span class="os-badge <?= (int) $cp['stock_qty'] > 0 ? 'os-badge-success' : 'os-badge-danger' ?>">
                                        <?= (int) $cp['stock_qty'] > 0 ? 'In Stock (' . (int) $cp['stock_qty'] . ')' : 'Out of Stock' ?>
                                    </span>
                                </td>
                            <?php endforeach; ?>
                        </tr>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</section>

<?= $this->endSection() ?>
