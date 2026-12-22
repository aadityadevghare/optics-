<?php
/**
 * FILE: index.php
 *
 * PURPOSE:
 * Admin Product Catalog, Brands, and Categories management view.
 *
 * LOCATION:
 * app/Views/admin/products/
 */
?>
<?= $this->extend('layouts/admin_layout') ?>

<?= $this->section('content') ?>

<div class="os-card">
    <div class="os-health-header">
        <form action="<?= site_url('admin/products') ?>" method="get" class="os-header-search">
            <input type="search" name="q" value="<?= esc($searchQuery ?? '') ?>" placeholder="Search SKU, name, brand, barcode...">
            <button type="submit" class="os-btn os-btn-outline os-btn-sm">Search</button>
        </form>
        <a href="<?= site_url('admin/products/create') ?>" class="os-btn os-btn-primary os-btn-sm">+ Add New Product</a>
    </div>

    <table class="os-table os-mt-md">
        <thead>
            <tr>
                <th>SKU / Barcode</th>
                <th>Product</th>
                <th>Category &amp; Brand</th>
                <th>Price / Cost</th>
                <th>Stock</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($products ?? [] as $prod): ?>
                <tr>
                    <td>
                        <code><?= esc($prod['sku']) ?></code><br>
                        <small class="os-muted"><?= esc($prod['barcode_value'] ?? 'No barcode') ?></small>
                    </td>
                    <td>
                        <strong><?= esc($prod['name']) ?></strong><br>
                        <small class="os-muted"><?= esc($prod['frame_shape']) ?> &bull; <?= esc($prod['frame_material']) ?></small>
                    </td>
                    <td><?= esc($prod['category_name']) ?><br><small class="os-muted"><?= esc($prod['brand_name']) ?></small></td>
                    <td><?= esc(format_inr($prod['selling_price'], false)) ?><br><small class="os-muted">Cost: <?= esc(format_inr($prod['cost_price'], false)) ?></small></td>
                    <td><strong><?= esc((string) $prod['stock_qty']) ?></strong></td>
                    <td>
                        <span class="os-badge <?= (int) $prod['is_active'] === 1 ? 'os-badge-success' : 'os-badge-danger' ?>">
                            <?= (int) $prod['is_active'] === 1 ? 'Active' : 'Inactive' ?>
                        </span>
                    </td>
                    <td>
                        <a href="<?= site_url('admin/products/edit/' . $prod['id']) ?>" class="os-btn os-btn-outline os-btn-sm">Edit</a>
                        <form action="<?= site_url('admin/products/toggle/' . $prod['id']) ?>" method="post" class="os-inline-form">
                            <?= csrf_field() ?>
                            <button type="submit" class="os-btn os-btn-outline os-btn-sm">
                                <?= (int) $prod['is_active'] === 1 ? 'Deactivate' : 'Activate' ?>
                            </button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<div class="os-card-grid os-grid-2 os-mt-md">
    <section class="os-card">
        <h3>Add Optical Brand</h3>
        <form action="<?= site_url('admin/brands/store') ?>" method="post" class="os-form os-mt-sm">
            <?= csrf_field() ?>
            <div class="os-card-grid os-grid-2">
                <input type="text" name="name" class="os-input" placeholder="Brand Name *" required>
                <input type="text" name="country" class="os-input" placeholder="Country (e.g. Italy)">
            </div>
            <input type="text" name="description" class="os-input" placeholder="Short brand description">
            <button type="submit" class="os-btn os-btn-outline os-btn-sm">Add Brand</button>
        </form>
    </section>

    <section class="os-card">
        <h3>Add Category</h3>
        <form action="<?= site_url('admin/categories/store') ?>" method="post" class="os-form os-mt-sm">
            <?= csrf_field() ?>
            <div class="os-card-grid os-grid-2">
                <input type="text" name="name" class="os-input" placeholder="Category Name *" required>
                <input type="number" name="display_order" class="os-input" placeholder="Order (e.g. 4)" value="4">
            </div>
            <input type="text" name="description" class="os-input" placeholder="Short category description">
            <button type="submit" class="os-btn os-btn-outline os-btn-sm">Add Category</button>
        </form>
    </section>
</div>

<?= $this->endSection() ?>
