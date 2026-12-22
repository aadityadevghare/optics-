<?php
/**
 * FILE: index.php
 *
 * PURPOSE:
 * Intelligent Stock Deadlock Detector & Inventory Reorder Intelligence view
 * showing live ageing brackets, blocked capital > 120 days, SKU-level
 * recommendations, one-click promo discounts, and configurable brackets.
 *
 * LOCATION:
 * app/Views/admin/dead_stock/
 */
?>
<?= $this->extend('layouts/admin_layout') ?>

<?= $this->section('content') ?>

<div class="os-alert os-alert-warning">
    <span class="os-alert-badge">DEADLOCK INSIGHT</span>
    <p class="os-alert-text">
        <strong><?= esc(format_inr($analysis['blocked_over_120_value'] ?? 0, false)) ?></strong> worth of inventory has remained unsold for more than <strong>120 days</strong>
        (Total slow/dead stock capital &gt;60 days: <strong><?= esc(format_inr($analysis['deadlock_value'] ?? 0, false)) ?></strong> across <?= esc((string) ($analysis['deadlock_count'] ?? 0)) ?> SKU(s)).
    </p>
</div>

<!-- Ageing Brackets Breakdown -->
<div class="os-card-grid os-grid-4 os-mt-sm">
    <?php foreach ($analysis['bracket_summary'] ?? [] as $br): ?>
        <article class="os-card">
            <span class="os-badge <?= esc($br['badge_class'], 'attr') ?>"><?= esc($br['bracket_name']) ?></span>
            <h2 class="os-mt-sm"><?= esc(format_inr($br['cost_value'], false)) ?></h2>
            <p class="os-muted"><?= esc((string) $br['sku_count']) ?> SKU(s) &bull; <?= esc((string) $br['units']) ?> units</p>
        </article>
    <?php endforeach; ?>
</div>

<!-- Product-wise Stock Ageing & Actionable Recommendations -->
<section class="os-card os-mt-md">
    <h2>Inventory Ageing &amp; Corrective Actions</h2>
    <p class="os-muted">Computed directly from actual `product_stock`, purchase dates, and sales records.</p>

    <table class="os-table os-mt-sm">
        <thead>
            <tr>
                <th>Product</th>
                <th>Stock &amp; Cost Value</th>
                <th>Days Unsold</th>
                <th>Bracket</th>
                <th>Recommended Action</th>
                <th>Quick Promo</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($analysis['items'] ?? [] as $item): ?>
                <tr>
                    <td>
                        <strong><?= esc($item['name']) ?></strong><br>
                        <small class="os-muted"><code><?= esc($item['sku']) ?></code> &bull; Sold: <?= esc((string) $item['units_sold']) ?></small>
                    </td>
                    <td>
                        <strong><?= esc((string) $item['stock_qty']) ?> units</strong><br>
                        <small class="os-muted">Cost: <?= esc(format_inr($item['cost_value'], false)) ?></small>
                    </td>
                    <td><strong><?= esc((string) $item['days_in_inventory']) ?> days</strong></td>
                    <td><span class="os-badge <?= esc($item['badge_class'], 'attr') ?>"><?= esc($item['ageing_bracket']) ?></span></td>
                    <td><small><?= esc($item['recommendation']) ?></small></td>
                    <td>
                        <?php if ((int) $item['days_in_inventory'] >= 61): ?>
                            <form action="<?= site_url('admin/dead-stock/promo/' . $item['product_id']) ?>" method="post" class="os-inline-form">
                                <?= csrf_field() ?>
                                <input type="number" name="discount_percent" value="20" min="5" max="60" class="os-qty-input">
                                <button type="submit" class="os-btn os-btn-outline os-btn-sm">Apply % Off</button>
                            </form>
                        <?php else: ?>
                            <span class="os-muted"><small>Healthy</small></span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</section>

<!-- Inventory Reorder Intelligence -->
<div class="os-card-grid os-grid-2 os-mt-md">
    <section class="os-card">
        <h3>Reorder Intelligence (Fast-Moving / Low Stock)</h3>
        <?php if (empty($analysis['reorder_candidates'])): ?>
            <p class="os-muted os-mt-sm">All fast-moving SKUs are well stocked.</p>
        <?php else: ?>
            <table class="os-table os-mt-sm">
                <thead><tr><th>Product</th><th>Stock / Reorder</th><th>Sold</th><th>Guidance</th></tr></thead>
                <tbody>
                    <?php foreach ($analysis['reorder_candidates'] as $rc): ?>
                        <tr>
                            <td><strong><?= esc($rc['name']) ?></strong><br><small><code><?= esc($rc['sku']) ?></code></small></td>
                            <td><?= esc((string) $rc['stock_qty']) ?> / <?= esc((string) $rc['reorder_level']) ?></td>
                            <td><?= esc((string) $rc['units_sold']) ?></td>
                            <td><small><?= esc($rc['action']) ?></small></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </section>

    <section class="os-card">
        <h3>Excess / Halt-Reorder Alerts</h3>
        <?php if (empty($analysis['excess_candidates'])): ?>
            <p class="os-muted os-mt-sm">No excess stagnant SKUs detected.</p>
        <?php else: ?>
            <table class="os-table os-mt-sm">
                <thead><tr><th>Product</th><th>Stock</th><th>Age</th><th>Blocked Cost</th></tr></thead>
                <tbody>
                    <?php foreach ($analysis['excess_candidates'] as $ec): ?>
                        <tr>
                            <td><strong><?= esc($ec['name']) ?></strong><br><small><?= esc($ec['action']) ?></small></td>
                            <td><?= esc((string) $ec['stock_qty']) ?></td>
                            <td><?= esc((string) $ec['days_age']) ?>d</td>
                            <td><?= esc(format_inr($ec['cost_value'], false)) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </section>
</div>

<!-- Configurable Stock-Ageing Brackets -->
<section class="os-card os-mt-md">
    <h3>Configure Stock-Ageing Categories</h3>
    <div class="os-form os-mt-sm">
        <?php foreach ($analysis['rules'] ?? [] as $rule): ?>
            <form action="<?= site_url('admin/dead-stock/rule/' . $rule['id']) ?>" method="post" class="os-spec-pill">
                <?= csrf_field() ?>
                <strong><?= esc($rule['bracket_name']) ?></strong>
                <div class="os-card-grid os-grid-4 os-mt-sm">
                    <div class="os-form-group"><label class="os-label">Min Days</label><input type="number" name="min_days" class="os-input" value="<?= esc((string) $rule['min_days']) ?>"></div>
                    <div class="os-form-group"><label class="os-label">Max Days (blank = ∞)</label><input type="number" name="max_days" class="os-input" value="<?= esc((string) ($rule['max_days'] ?? '')) ?>"></div>
                    <div class="os-form-group"><label class="os-label">Action Guidance</label><input type="text" name="recommended_action" class="os-input" value="<?= esc($rule['recommended_action']) ?>"></div>
                    <div class="os-form-group os-checkbox-align"><button type="submit" class="os-btn os-btn-outline os-btn-sm">Save Bracket</button></div>
                </div>
            </form>
        <?php endforeach; ?>
    </div>
</section>

<?= $this->endSection() ?>
