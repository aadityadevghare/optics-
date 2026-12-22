<?= $this->extend('layouts/admin_layout') ?>

<?= $this->section('content') ?>

<section class="os-card">
    <div class="os-health-header">
        <div>
            <span class="os-badge os-badge-navy">Data Lifecycle &amp; Access Control</span>
            <h2 class="os-mt-sm">Central Trash Bin &amp; Revoked Records</h2>
            <p class="os-muted">Restore any trashed item (Products, Brands, Categories, Customers, Staff, Orders, Coupons) or re-enable revoked access &amp; deactivated entities.</p>
        </div>
        <div class="os-card-grid os-grid-2" style="gap:0.75rem;">
            <div class="os-spec-pill"><small>In Trash Bin</small><strong><?= esc((string) count($trashedItems ?? [])) ?></strong></div>
            <div class="os-spec-pill"><small>Revoked / Inactive</small><strong><?= esc((string) count($revokedItems ?? [])) ?></strong></div>
        </div>
    </div>
</section>

<!-- Soft-Deleted Records (Trash Bin) -->
<section class="os-card os-mt-md">
    <h3>Trashed Records (Soft-Deleted)</h3>
    <?php if (empty($trashedItems)): ?>
        <p class="os-muted os-mt-sm">Trash bin is empty. Any record moved to Trash from Products, Brands, Categories, Customers, Staff, Orders, or Coupons appears here.</p>
    <?php else: ?>
        <table class="os-table os-mt-sm">
            <thead><tr><th>Type</th><th>Record</th><th>Details</th><th>Trashed At</th><th>Actions</th></tr></thead>
            <tbody>
                <?php foreach ($trashedItems as $item): ?>
                    <tr>
                        <td><span class="os-badge os-badge-danger"><?= esc($item['type_label']) ?></span></td>
                        <td><strong><?= esc($item['title']) ?></strong></td>
                        <td><small class="os-muted"><?= esc($item['subtitle']) ?></small></td>
                        <td><small><?= esc((string) $item['deleted_at']) ?></small></td>
                        <td>
                            <div class="os-action-row">
                                <form action="<?= site_url('admin/trash/restore/' . $item['entity'] . '/' . $item['id']) ?>" method="post" class="os-inline-form">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="os-btn os-btn-primary os-btn-sm">Restore</button>
                                </form>
                                <form action="<?= site_url('admin/trash/purge/' . $item['entity'] . '/' . $item['id']) ?>" method="post" class="os-inline-form">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="os-btn os-btn-danger os-btn-sm">Purge</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</section>

<!-- Revoked / Disabled Access & Offerings -->
<section class="os-card os-mt-md">
    <h3>Revoked Access &amp; Deactivated Entities</h3>
    <?php if (empty($revokedItems)): ?>
        <p class="os-muted os-mt-sm">No revoked logins, coupons, suppliers, barcodes, or deactivated offerings right now.</p>
    <?php else: ?>
        <table class="os-table os-mt-sm">
            <thead><tr><th>Type</th><th>Record</th><th>Details</th><th>Updated</th><th>Action</th></tr></thead>
            <tbody>
                <?php foreach ($revokedItems as $item): ?>
                    <tr>
                        <td><span class="os-badge os-badge-amber"><?= esc($item['type_label']) ?></span></td>
                        <td><strong><?= esc($item['title']) ?></strong></td>
                        <td><small class="os-muted"><?= esc($item['subtitle']) ?></small></td>
                        <td><small><?= esc((string) ($item['updated_at'] ?? '-')) ?></small></td>
                        <td>
                            <form action="<?= site_url('admin/trash/restore/' . $item['entity'] . '/' . $item['id']) ?>" method="post" class="os-inline-form">
                                <?= csrf_field() ?>
                                <button type="submit" class="os-btn os-btn-outline os-btn-sm">Re-activate</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</section>

<?= $this->endSection() ?>
