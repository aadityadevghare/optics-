<?php
/**
 * FILE: index.php
 *
 * PURPOSE:
 * Admin Inventory & Supplier Procurement dashboard with stock adjustments,
 * damaged/returned entries, supplier purchases, and movement audit history.
 *
 * LOCATION:
 * app/Views/admin/inventory/
 */
?>
<?= $this->extend('layouts/admin_layout') ?>

<?= $this->section('content') ?>

<div class="os-card-grid os-grid-4">
    <article class="os-card"><span class="os-badge os-badge-teal">Total Units</span><h2 class="os-mt-sm"><?= esc((string) ($summary['total_units'] ?? 0)) ?></h2></article>
    <article class="os-card"><span class="os-badge os-badge-amber">Low Stock SKUs</span><h2 class="os-mt-sm"><?= esc((string) ($summary['low_stock_count'] ?? 0)) ?></h2></article>
    <article class="os-card"><span class="os-badge os-badge-danger">Out of Stock SKUs</span><h2 class="os-mt-sm"><?= esc((string) ($summary['out_of_stock_count'] ?? 0)) ?></h2></article>
    <article class="os-card"><span class="os-badge os-badge-navy">Inventory Cost Value</span><h2 class="os-mt-sm"><?= esc(format_inr($summary['cost_valuation'] ?? 0, false)) ?></h2></article>
</div>

<div class="os-card-grid os-grid-2 os-mt-md">
    <section class="os-card">
        <h3>Stock Adjustment / Damage / Return</h3>
        <form action="<?= site_url('admin/inventory/adjust') ?>" method="post" class="os-form os-mt-sm">
            <?= csrf_field() ?>
            <select name="product_id" class="os-input" required>
                <?php foreach ($inventory ?? [] as $item): ?>
                    <option value="<?= esc((string) $item['id'], 'attr') ?>"><?= esc($item['sku'] . ' — ' . $item['name'] . ' (Qty: ' . $item['quantity_on_hand'] . ')') ?></option>
                <?php endforeach; ?>
            </select>
            <div class="os-card-grid os-grid-2">
                <select name="movement_type" class="os-input">
                    <option value="adjustment_in">Stock Increase (+)</option>
                    <option value="adjustment_out">Stock Reduction (-)</option>
                    <option value="damaged">Damaged / Defective (-)</option>
                    <option value="returned">Customer Return (+)</option>
                </select>
                <input type="number" name="quantity" class="os-input" min="1" value="1" required>
            </div>
            <input type="text" name="notes" class="os-input" placeholder="Reason / Reference note">
            <button type="submit" class="os-btn os-btn-primary os-btn-sm">Apply Adjustment</button>
        </form>
    </section>

    <section class="os-card">
        <h3>Record Supplier Stock Purchase</h3>
        <form action="<?= site_url('admin/purchases/store') ?>" method="post" class="os-form os-mt-sm">
            <?= csrf_field() ?>
            <div class="os-card-grid os-grid-2">
                <select name="supplier_id" class="os-input" required>
                    <?php foreach ($suppliers ?? [] as $sup): ?>
                        <option value="<?= esc((string) $sup['id'], 'attr') ?>"><?= esc($sup['name']) ?></option>
                    <?php endforeach; ?>
                </select>
                <select name="product_id" class="os-input" required>
                    <?php foreach ($inventory ?? [] as $item): ?>
                        <option value="<?= esc((string) $item['id'], 'attr') ?>"><?= esc($item['sku'] . ' — ' . $item['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="os-card-grid os-grid-2">
                <input type="number" name="quantity" class="os-input" min="1" value="5" placeholder="Qty" required>
                <input type="number" step="0.01" name="unit_cost" class="os-input" placeholder="Unit Cost (₹)" required>
            </div>
            <input type="text" name="notes" class="os-input" placeholder="Supplier invoice / batch note">
            <button type="submit" class="os-btn os-btn-outline os-btn-sm">Receive Stock Purchase</button>
        </form>
    </section>
</div>

<section class="os-card os-mt-md">
    <div class="os-health-header">
        <h3>Current Inventory Levels</h3>
        <div class="os-hero-cta">
            <a href="<?= site_url('admin/inventory') ?>" class="os-btn os-btn-outline os-btn-sm">All</a>
            <a href="<?= site_url('admin/inventory?filter=low') ?>" class="os-btn os-btn-outline os-btn-sm">Low Stock</a>
            <a href="<?= site_url('admin/inventory?filter=out') ?>" class="os-btn os-btn-outline os-btn-sm">Out of Stock</a>
        </div>
    </div>
    <table class="os-table os-mt-sm">
        <thead><tr><th>SKU</th><th>Product</th><th>Barcode</th><th>On Hand</th><th>Reorder</th><th>Cost</th></tr></thead>
        <tbody>
            <?php foreach ($inventory ?? [] as $row): ?>
                <tr>
                    <td><code><?= esc($row['sku']) ?></code></td>
                    <td><strong><?= esc($row['name']) ?></strong></td>
                    <td><code><?= esc($row['barcode_value'] ?? '-') ?></code></td>
                    <td><strong><?= esc((string) $row['quantity_on_hand']) ?></strong></td>
                    <td><?= esc((string) $row['reorder_level']) ?></td>
                    <td><?= esc(format_inr($row['cost_price'], false)) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</section>

<div class="os-card-grid os-grid-2 os-mt-md">
    <section class="os-card">
        <h3>Recent Stock Movements</h3>
        <table class="os-table os-mt-sm">
            <thead><tr><th>Product</th><th>Type</th><th>Delta</th><th>Balance</th></tr></thead>
            <tbody>
                <?php foreach ($movements ?? [] as $m): ?>
                    <tr>
                        <td><?= esc($m['product_name']) ?></td>
                        <td><span class="os-badge os-badge-navy"><?= esc($m['movement_type']) ?></span></td>
                        <td><?= (int) $m['quantity_delta'] > 0 ? '+' . esc((string) $m['quantity_delta']) : esc((string) $m['quantity_delta']) ?></td>
                        <td><?= esc((string) $m['balance_after']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </section>

    <section class="os-card">
        <h3>Add New Optical Supplier</h3>
        <form action="<?= site_url('admin/suppliers/store') ?>" method="post" class="os-form os-mt-sm">
            <?= csrf_field() ?>
            <input type="text" name="name" class="os-input" placeholder="Supplier Company Name *" required>
            <div class="os-card-grid os-grid-2">
                <input type="text" name="contact_person" class="os-input" placeholder="Contact Person">
                <input type="text" name="phone" class="os-input" placeholder="Phone">
            </div>
            <div class="os-card-grid os-grid-2">
                <input type="email" name="email" class="os-input" placeholder="Email">
                <input type="text" name="city" class="os-input" placeholder="City">
            </div>
            <button type="submit" class="os-btn os-btn-outline os-btn-sm">Save Supplier</button>
        </form>
    </section>
</div>

<section class="os-card os-mt-md">
    <h3>Registered Optical Suppliers</h3>
    <?php if (empty($suppliers)): ?>
        <p class="os-muted os-mt-sm">No suppliers recorded yet.</p>
    <?php else: ?>
        <table class="os-table os-mt-sm">
            <thead><tr><th>Supplier</th><th>Contact</th><th>City</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
                <?php foreach ($suppliers as $sup): ?>
                    <tr>
                        <td><strong><?= esc($sup['name']) ?></strong><br><small class="os-muted"><?= esc($sup['contact_person'] ?: '-') ?></small></td>
                        <td><?= esc($sup['phone'] ?: '-') ?><br><small class="os-muted"><?= esc($sup['email'] ?: '-') ?></small></td>
                        <td><?= esc($sup['city'] ?: '-') ?></td>
                        <td><span class="os-badge <?= (int) ($sup['is_active'] ?? 1) === 1 ? 'os-badge-success' : 'os-badge-danger' ?>"><?= (int) ($sup['is_active'] ?? 1) === 1 ? 'Active' : 'Revoked' ?></span></td>
                        <td>
                            <div class="os-action-row">
                                <details class="os-inline-edit">
                                    <summary class="os-btn os-btn-outline os-btn-sm">Edit</summary>
                                    <form action="<?= site_url('admin/suppliers/update/' . $sup['id']) ?>" method="post" class="os-form os-inline-edit-panel">
                                        <?= csrf_field() ?>
                                        <input type="text" name="name" class="os-input" value="<?= esc($sup['name'], 'attr') ?>" required>
                                        <input type="text" name="contact_person" class="os-input" value="<?= esc((string) ($sup['contact_person'] ?? ''), 'attr') ?>" placeholder="Contact">
                                        <input type="text" name="phone" class="os-input" value="<?= esc((string) ($sup['phone'] ?? ''), 'attr') ?>" placeholder="Phone">
                                        <input type="email" name="email" class="os-input" value="<?= esc((string) ($sup['email'] ?? ''), 'attr') ?>" placeholder="Email">
                                        <input type="text" name="city" class="os-input" value="<?= esc((string) ($sup['city'] ?? ''), 'attr') ?>" placeholder="City">
                                        <button type="submit" class="os-btn os-btn-primary os-btn-sm">Save Supplier</button>
                                    </form>
                                </details>
                                <form action="<?= site_url('admin/suppliers/revoke/' . $sup['id']) ?>" method="post" class="os-inline-form">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="os-btn os-btn-warn os-btn-sm"><?= (int) ($sup['is_active'] ?? 1) === 1 ? 'Revoke' : 'Activate' ?></button>
                                </form>
                                <form action="<?= site_url('admin/suppliers/delete/' . $sup['id']) ?>" method="post" class="os-inline-form">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="os-btn os-btn-danger os-btn-sm">Trash</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</section>

<?= $this->endSection() ?>
