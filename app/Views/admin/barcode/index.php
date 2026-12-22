<?php
/**
 * FILE: index.php
 *
 * PURPOSE:
 * Admin Barcode Registry, USB HID Keyboard Scanner Lookup, Barcode Generator,
 * and Scan-to-Adjust Inventory view.
 *
 * LOCATION:
 * app/Views/admin/barcode/
 */
?>
<?= $this->extend('layouts/admin_layout') ?>

<?= $this->section('content') ?>

<div class="os-card-grid os-grid-2">
    <!-- USB Barcode Lookup -->
    <section class="os-card">
        <span class="os-badge os-badge-teal">USB HID Scanner Ready</span>
        <h2 class="os-mt-sm">Scan or Enter Barcode ID</h2>
        <p class="os-muted">Focus this box and scan with a USB barcode reader (emulates keyboard + Enter). Camera scanning remains an optional future JS integration.</p>

        <form action="<?= site_url('admin/barcodes') ?>" method="get" class="os-header-search os-mt-sm">
            <input type="text" name="code" value="<?= esc($scanCode ?? '') ?>" placeholder="Scan e.g. OS8900000001" autofocus>
            <button type="submit" class="os-btn os-btn-primary os-btn-sm">Lookup</button>
        </form>

        <?php if (! empty($scanCode)): ?>
            <?php if (! empty($scannedItem)): ?>
                <div class="os-spec-pill os-mt-md">
                    <small>Match Found: <?= esc($scannedItem['barcode_value']) ?></small>
                    <strong><?= esc($scannedItem['name']) ?> (<?= esc($scannedItem['sku']) ?>)</strong>
                    <span class="os-muted">Price: <?= esc(format_inr($scannedItem['selling_price'], false)) ?> &bull; Stock: <strong><?= esc((string) $scannedItem['stock_qty']) ?> units</strong></span>
                </div>

                <form action="<?= site_url('admin/barcodes/adjust') ?>" method="post" class="os-form os-mt-sm">
                    <?= csrf_field() ?>
                    <input type="hidden" name="barcode_value" value="<?= esc($scannedItem['barcode_value'], 'attr') ?>">
                    <div class="os-card-grid os-grid-3">
                        <select name="direction" class="os-input">
                            <option value="in">Stock In (+)</option>
                            <option value="out">Stock Out (-)</option>
                        </select>
                        <input type="number" name="quantity" class="os-input" min="1" value="1" required>
                        <button type="submit" class="os-btn os-btn-outline os-btn-sm">Update Stock</button>
                    </div>
                    <input type="text" name="notes" class="os-input" placeholder="Optional scan adjustment note">
                </form>
            <?php else: ?>
                <p class="os-field-error os-mt-sm">No product found for barcode "<?= esc($scanCode) ?>".</p>
            <?php endif; ?>
        <?php endif; ?>
    </section>

    <!-- Assign / Generate New Barcode -->
    <section class="os-card">
        <h2>Generate or Assign Barcode</h2>
        <form action="<?= site_url('admin/barcodes/assign') ?>" method="post" class="os-form os-mt-sm">
            <?= csrf_field() ?>
            <div class="os-form-group">
                <label class="os-label">Select Product *</label>
                <select name="product_id" class="os-input" required>
                    <?php foreach ($products ?? [] as $prod): ?>
                        <option value="<?= esc((string) $prod['id'], 'attr') ?>"><?= esc($prod['sku'] . ' — ' . $prod['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="os-card-grid os-grid-2">
                <div class="os-form-group">
                    <label class="os-label">Custom Barcode (leave blank to auto-generate)</label>
                    <input type="text" name="barcode_value" class="os-input" placeholder="Auto-generate CODE128">
                </div>
                <div class="os-form-group">
                    <label class="os-label">Format</label>
                    <select name="barcode_type" class="os-input">
                        <option value="CODE128">CODE128</option>
                        <option value="EAN13">EAN13</option>
                    </select>
                </div>
            </div>
            <button type="submit" class="os-btn os-btn-primary os-btn-sm">Assign Barcode</button>
        </form>
    </section>
</div>

<section class="os-card os-mt-md">
    <h3>Registered Product Barcodes</h3>
    <table class="os-table os-mt-sm">
        <thead><tr><th>Barcode</th><th>Type</th><th>SKU &amp; Product</th><th>Price</th><th>Stock</th><th>Status</th><th>Actions</th></tr></thead>
        <tbody>
            <?php foreach ($barcodes ?? [] as $b): ?>
                <tr>
                    <td><code><?= esc($b['barcode_value']) ?></code></td>
                    <td><?= esc($b['barcode_type']) ?></td>
                    <td><code><?= esc($b['sku']) ?></code> &bull; <?= esc($b['product_name']) ?></td>
                    <td><?= esc(format_inr($b['selling_price'], false)) ?></td>
                    <td><?= esc((string) $b['stock_qty']) ?></td>
                    <td><span class="os-badge <?= (int) ($b['is_active'] ?? 1) === 1 ? 'os-badge-success' : 'os-badge-danger' ?>"><?= (int) ($b['is_active'] ?? 1) === 1 ? 'Active' : 'Revoked' ?></span></td>
                    <td>
                        <div class="os-action-row">
                            <details class="os-inline-edit">
                                <summary class="os-btn os-btn-outline os-btn-sm">Edit</summary>
                                <form action="<?= site_url('admin/barcodes/update/' . $b['id']) ?>" method="post" class="os-form os-inline-edit-panel">
                                    <?= csrf_field() ?>
                                    <input type="text" name="barcode_value" class="os-input" value="<?= esc($b['barcode_value'], 'attr') ?>" required>
                                    <select name="barcode_type" class="os-input">
                                        <?php foreach (['CODE128', 'EAN13', 'QR'] as $bt): ?>
                                            <option value="<?= $bt ?>" <?= $b['barcode_type'] === $bt ? 'selected' : '' ?>><?= $bt ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <select name="product_id" class="os-input">
                                        <?php foreach ($products ?? [] as $pr): ?>
                                            <option value="<?= esc((string) $pr['id'], 'attr') ?>" <?= (int) $b['product_id'] === (int) $pr['id'] ? 'selected' : '' ?>><?= esc($pr['sku'] . ' — ' . $pr['name']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button type="submit" class="os-btn os-btn-primary os-btn-sm">Save</button>
                                </form>
                            </details>
                            <form action="<?= site_url('admin/barcodes/revoke/' . $b['id']) ?>" method="post" class="os-inline-form">
                                <?= csrf_field() ?>
                                <button type="submit" class="os-btn os-btn-warn os-btn-sm"><?= (int) ($b['is_active'] ?? 1) === 1 ? 'Revoke' : 'Activate' ?></button>
                            </form>
                            <form action="<?= site_url('admin/barcodes/delete/' . $b['id']) ?>" method="post" class="os-inline-form">
                                <?= csrf_field() ?>
                                <button type="submit" class="os-btn os-btn-danger os-btn-sm">Trash</button>
                            </form>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</section>

<?= $this->endSection() ?>
