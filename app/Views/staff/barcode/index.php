<?php
/**
 * FILE: index.php
 *
 * PURPOSE:
 * Staff USB HID Barcode Lookup & Stock Availability view.
 *
 * LOCATION:
 * app/Views/staff/barcode/
 */
?>
<?= $this->extend('layouts/staff_layout') ?>

<?= $this->section('content') ?>

<div class="os-card-grid os-grid-2">
    <section class="os-card">
        <span class="os-badge os-badge-amber">USB Keyboard Scanner</span>
        <h2 class="os-mt-sm">Scan Barcode for Price &amp; Stock</h2>
        <form action="<?= site_url('staff/barcode') ?>" method="get" class="os-header-search os-mt-sm">
            <input type="text" name="code" value="<?= esc($scanCode ?? '') ?>" placeholder="Scan barcode e.g. OS8900000001" autofocus>
            <button type="submit" class="os-btn os-btn-primary os-btn-sm">Check</button>
        </form>

        <?php if (! empty($scanCode)): ?>
            <?php if (! empty($scannedItem)): ?>
                <div class="os-spec-pill os-mt-md">
                    <small><?= esc($scannedItem['barcode_value']) ?> &bull; <?= esc($scannedItem['brand_name']) ?></small>
                    <strong><?= esc($scannedItem['name']) ?> (<?= esc($scannedItem['sku']) ?>)</strong>
                    <span>Selling Price: <strong><?= esc(format_inr($scannedItem['selling_price'], false)) ?></strong> &bull; Available Stock: <strong><?= esc((string) $scannedItem['stock_qty']) ?> units</strong></span>
                    <small class="os-muted"><?= esc($scannedItem['frame_shape']) ?> / <?= esc($scannedItem['frame_material']) ?> / <?= esc($scannedItem['frame_color']) ?></small>
                </div>
            <?php else: ?>
                <p class="os-field-error os-mt-sm">No product found for barcode "<?= esc($scanCode) ?>".</p>
            <?php endif; ?>
        <?php endif; ?>
    </section>

    <section class="os-card">
        <h2>Search Catalog Stock</h2>
        <form action="<?= site_url('staff/barcode') ?>" method="get" class="os-header-search os-mt-sm">
            <input type="search" name="q" value="<?= esc($searchQuery ?? '') ?>" placeholder="Product name, SKU, brand...">
            <button type="submit" class="os-btn os-btn-outline os-btn-sm">Search</button>
        </form>
        <table class="os-table os-mt-md">
            <thead><tr><th>SKU / Barcode</th><th>Product</th><th>Price</th><th>Stock</th></tr></thead>
            <tbody>
                <?php foreach ($products ?? [] as $p): ?>
                    <tr>
                        <td><code><?= esc($p['sku']) ?></code><br><small><?= esc($p['barcode_value'] ?? '-') ?></small></td>
                        <td><?= esc($p['name']) ?></td>
                        <td><?= esc(format_inr($p['selling_price'], false)) ?></td>
                        <td><span class="os-badge <?= (int) $p['stock_qty'] > 0 ? 'os-badge-success' : 'os-badge-danger' ?>"><?= esc((string) $p['stock_qty']) ?></span></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </section>
</div>

<?= $this->endSection() ?>
