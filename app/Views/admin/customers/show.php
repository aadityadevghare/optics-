<?php
/**
 * FILE: show.php
 *
 * PURPOSE:
 * Admin Customer 360 CRM view displaying profile editor, membership wallet,
 * purchase history, loyalty ledger, and service requests.
 *
 * LOCATION:
 * app/Views/admin/customers/
 */
?>
<?= $this->extend('layouts/admin_layout') ?>

<?= $this->section('content') ?>

<div class="os-card-grid os-grid-2">
    <section class="os-card">
        <h3>Edit Customer Information (<?= esc($customer['customer_code']) ?>)</h3>
        <form action="<?= site_url('admin/customers/update/' . $customer['id']) ?>" method="post" class="os-form os-mt-sm">
            <?= csrf_field() ?>
            <div class="os-form-group"><label class="os-label">Full Name *</label><input type="text" name="full_name" class="os-input" value="<?= esc($customer['full_name']) ?>" required></div>
            <div class="os-form-group"><label class="os-label">Phone</label><input type="text" name="phone" class="os-input" value="<?= esc($customer['phone'] ?? '') ?>"></div>
            <div class="os-form-group">
                <label class="os-label">Preferred Channel</label>
                <select name="preferred_contact" class="os-input">
                    <?php foreach (['email', 'phone', 'whatsapp'] as $ch): ?>
                        <option value="<?= $ch ?>" <?= ($customer['preferred_contact'] ?? '') === $ch ? 'selected' : '' ?>><?= ucfirst($ch) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <label class="os-checkbox-label"><input type="checkbox" name="is_active" value="1" <?= (int) $customer['is_active'] === 1 ? 'checked' : '' ?>><span>Account Active</span></label>
            <button type="submit" class="os-btn os-btn-primary os-btn-sm">Update Customer</button>
        </form>
    </section>

    <section class="os-card">
        <span class="os-badge os-badge-teal"><?= esc($membership['tier_name'] ?? '') ?></span>
        <h3 class="os-mt-sm">Membership &amp; Points Summary</h3>
        <p class="os-muted">
            Card: <strong><?= esc($membership['membership_number'] ?? '') ?></strong><br>
            Available Points: <strong><?= esc((string) ($membership['points_balance'] ?? 0)) ?> pts</strong><br>
            Lifetime Points: <strong><?= esc((string) ($membership['lifetime_points'] ?? 0)) ?> pts</strong>
        </p>

        <h4 class="os-mt-md">Recent Orders (<?= esc((string) count($orders ?? [])) ?>)</h4>
        <?php if (empty($orders)): ?>
            <p class="os-muted">No orders yet.</p>
        <?php else: ?>
            <ul class="os-status-checklist">
                <?php foreach ($orders as $ord): ?>
                    <li><strong><?= esc($ord['order_number']) ?></strong> &mdash; <?= esc(format_inr($ord['grand_total'])) ?> (<?= esc(ucfirst((string) $ord['order_status'])) ?>)</li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>
</div>

<div class="os-card-grid os-grid-2 os-mt-md">
    <section class="os-card">
        <h3>Loyalty Activity</h3>
        <?php if (empty($transactions)): ?>
            <p class="os-muted">No loyalty transactions.</p>
        <?php else: ?>
            <table class="os-table os-mt-sm">
                <thead><tr><th>Date</th><th>Points</th><th>Description</th></tr></thead>
                <tbody>
                    <?php foreach ($transactions as $t): ?>
                        <tr><td><?= esc($t['created_at']) ?></td><td><?= esc((string) $t['points']) ?></td><td><?= esc($t['description']) ?></td></tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </section>

    <section class="os-card">
        <h3>Service &amp; Repair Requests</h3>
        <?php if (empty($services)): ?>
            <p class="os-muted">No service requests.</p>
        <?php else: ?>
            <table class="os-table os-mt-sm">
                <thead><tr><th>Ticket</th><th>Type</th><th>Status</th></tr></thead>
                <tbody>
                    <?php foreach ($services as $s): ?>
                        <tr><td><?= esc($s['ticket_number']) ?></td><td><?= esc($s['service_type']) ?></td><td><?= esc($s['status']) ?></td></tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </section>
</div>

<?= $this->endSection() ?>
