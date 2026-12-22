<?php
/**
 * FILE: index.php
 *
 * PURPOSE:
 * Admin Customer Directory & CRM search view.
 *
 * LOCATION:
 * app/Views/admin/customers/
 */
?>
<?= $this->extend('layouts/admin_layout') ?>

<?= $this->section('content') ?>

<section class="os-card">
    <div class="os-health-header">
        <form action="<?= site_url('admin/customers') ?>" method="get" class="os-header-search">
            <input type="search" name="q" value="<?= esc($searchQuery ?? '') ?>" placeholder="Search name, email, phone, code...">
            <button type="submit" class="os-btn os-btn-outline os-btn-sm">Search</button>
        </form>
        <span class="os-badge os-badge-navy"><?= esc((string) count($customers ?? [])) ?> Customers</span>
    </div>

    <table class="os-table os-mt-md">
        <thead>
            <tr>
                <th>Code</th>
                <th>Customer</th>
                <th>Membership</th>
                <th>Orders</th>
                <th>Total Spend</th>
                <th>Status</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($customers ?? [] as $c): ?>
                <tr>
                    <td><code><?= esc($c['customer_code']) ?></code></td>
                    <td><strong><?= esc($c['full_name']) ?></strong><br><small class="os-muted"><?= esc($c['email']) ?> &bull; <?= esc($c['phone'] ?? '-') ?></small></td>
                    <td><?= esc($c['tier_name'] ?? 'Unassigned') ?><br><small class="os-muted"><?= esc((string) ($c['points_balance'] ?? 0)) ?> pts</small></td>
                    <td><?= esc((string) ($c['order_count'] ?? 0)) ?></td>
                    <td><strong><?= esc(format_inr($c['total_spend'] ?? 0, false)) ?></strong></td>
                    <td><span class="os-badge <?= (int) $c['is_active'] === 1 ? 'os-badge-success' : 'os-badge-danger' ?>"><?= (int) $c['is_active'] === 1 ? 'Active' : 'Revoked' ?></span></td>
                    <td>
                        <div class="os-action-row">
                            <a href="<?= site_url('admin/customers/' . $c['id']) ?>" class="os-btn os-btn-outline os-btn-sm">Edit / CRM</a>
                            <form action="<?= site_url('admin/customers/revoke/' . $c['id']) ?>" method="post" class="os-inline-form">
                                <?= csrf_field() ?>
                                <button type="submit" class="os-btn os-btn-warn os-btn-sm"><?= (int) $c['is_active'] === 1 ? 'Revoke' : 'Restore Access' ?></button>
                            </form>
                            <form action="<?= site_url('admin/customers/delete/' . $c['id']) ?>" method="post" class="os-inline-form">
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
