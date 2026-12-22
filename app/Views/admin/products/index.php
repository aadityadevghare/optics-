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
                        <div class="os-action-row">
                            <a href="<?= site_url('admin/products/edit/' . $prod['id']) ?>" class="os-btn os-btn-outline os-btn-sm">Edit</a>
                            <form action="<?= site_url('admin/products/toggle/' . $prod['id']) ?>" method="post" class="os-inline-form">
                                <?= csrf_field() ?>
                                <button type="submit" class="os-btn os-btn-warn os-btn-sm">
                                    <?= (int) $prod['is_active'] === 1 ? 'Revoke' : 'Activate' ?>
                                </button>
                            </form>
                            <form action="<?= site_url('admin/products/delete/' . $prod['id']) ?>" method="post" class="os-inline-form">
                                <?= csrf_field() ?>
                                <button type="submit" class="os-btn os-btn-danger os-btn-sm">Trash</button>
                            </form>
                        </div>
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

        <h4 class="os-mt-md">Manage Brands</h4>
        <table class="os-table os-mt-sm">
            <thead><tr><th>Brand</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
                <?php foreach ($brands ?? [] as $br): ?>
                    <tr>
                        <td><strong><?= esc($br['name']) ?></strong><br><small class="os-muted"><?= esc($br['country'] ?? '-') ?></small></td>
                        <td><span class="os-badge <?= (int) ($br['is_active'] ?? 1) === 1 ? 'os-badge-success' : 'os-badge-danger' ?>"><?= (int) ($br['is_active'] ?? 1) === 1 ? 'Active' : 'Revoked' ?></span></td>
                        <td>
                            <div class="os-action-row">
                                <details class="os-inline-edit">
                                    <summary class="os-btn os-btn-outline os-btn-sm">Edit</summary>
                                    <form action="<?= site_url('admin/brands/update/' . $br['id']) ?>" method="post" class="os-form os-inline-edit-panel">
                                        <?= csrf_field() ?>
                                        <input type="text" name="name" class="os-input" value="<?= esc($br['name'], 'attr') ?>" required>
                                        <input type="text" name="country" class="os-input" value="<?= esc((string) ($br['country'] ?? ''), 'attr') ?>" placeholder="Country">
                                        <input type="text" name="description" class="os-input" value="<?= esc((string) ($br['description'] ?? ''), 'attr') ?>" placeholder="Description">
                                        <button type="submit" class="os-btn os-btn-primary os-btn-sm">Save Brand</button>
                                    </form>
                                </details>
                                <form action="<?= site_url('admin/brands/revoke/' . $br['id']) ?>" method="post" class="os-inline-form">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="os-btn os-btn-warn os-btn-sm"><?= (int) ($br['is_active'] ?? 1) === 1 ? 'Revoke' : 'Activate' ?></button>
                                </form>
                                <form action="<?= site_url('admin/brands/delete/' . $br['id']) ?>" method="post" class="os-inline-form">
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

        <h4 class="os-mt-md">Manage Categories</h4>
        <table class="os-table os-mt-sm">
            <thead><tr><th>Category</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
                <?php foreach ($categories ?? [] as $cat): ?>
                    <tr>
                        <td><strong><?= esc($cat['name']) ?></strong><br><small class="os-muted">Order: <?= esc((string) ($cat['display_order'] ?? 0)) ?></small></td>
                        <td><span class="os-badge <?= (int) ($cat['is_active'] ?? 1) === 1 ? 'os-badge-success' : 'os-badge-danger' ?>"><?= (int) ($cat['is_active'] ?? 1) === 1 ? 'Active' : 'Revoked' ?></span></td>
                        <td>
                            <div class="os-action-row">
                                <details class="os-inline-edit">
                                    <summary class="os-btn os-btn-outline os-btn-sm">Edit</summary>
                                    <form action="<?= site_url('admin/categories/update/' . $cat['id']) ?>" method="post" class="os-form os-inline-edit-panel">
                                        <?= csrf_field() ?>
                                        <input type="text" name="name" class="os-input" value="<?= esc($cat['name'], 'attr') ?>" required>
                                        <input type="number" name="display_order" class="os-input" value="<?= esc((string) ($cat['display_order'] ?? 0), 'attr') ?>">
                                        <input type="text" name="description" class="os-input" value="<?= esc((string) ($cat['description'] ?? ''), 'attr') ?>" placeholder="Description">
                                        <button type="submit" class="os-btn os-btn-primary os-btn-sm">Save Category</button>
                                    </form>
                                </details>
                                <form action="<?= site_url('admin/categories/revoke/' . $cat['id']) ?>" method="post" class="os-inline-form">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="os-btn os-btn-warn os-btn-sm"><?= (int) ($cat['is_active'] ?? 1) === 1 ? 'Revoke' : 'Activate' ?></button>
                                </form>
                                <form action="<?= site_url('admin/categories/delete/' . $cat['id']) ?>" method="post" class="os-inline-form">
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
</div>

<?= $this->endSection() ?>
