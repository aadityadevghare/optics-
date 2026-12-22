<?php
/**
 * FILE: index.php
 *
 * PURPOSE:
 * Staff Repairs, Warranty Lookup, and Scheduled Lens Care Reminders desk.
 *
 * LOCATION:
 * app/Views/staff/services/
 */
?>
<?= $this->extend('layouts/staff_layout') ?>

<?= $this->section('content') ?>

<section class="os-card">
    <h2>Customer Repair &amp; Service Tickets</h2>
    <?php if (empty($tickets)): ?>
        <p class="os-muted os-mt-sm">No repair tickets submitted yet.</p>
    <?php else: ?>
        <table class="os-table os-mt-sm">
            <thead><tr><th>Ticket #</th><th>Customer</th><th>Service &amp; Issue</th><th>Update Status</th></tr></thead>
            <tbody>
                <?php foreach ($tickets as $t): ?>
                    <tr>
                        <td><strong><?= esc($t['ticket_number']) ?></strong><br><small class="os-muted"><?= esc($t['order_number'] ?? 'Store Visit') ?></small></td>
                        <td><?= esc($t['customer_name']) ?></td>
                        <td><strong><?= esc($t['service_type']) ?></strong><br><small class="os-muted"><?= esc($t['issue_description']) ?></small></td>
                        <td>
                            <form action="<?= site_url('staff/services/update/' . $t['id']) ?>" method="post" class="os-form">
                                <?= csrf_field() ?>
                                <div class="os-card-grid os-grid-2">
                                    <select name="status" class="os-input">
                                        <?php foreach (['pending', 'assigned', 'in_progress', 'completed'] as $sOpt): ?>
                                            <option value="<?= $sOpt ?>" <?= $t['status'] === $sOpt ? 'selected' : '' ?>><?= ucwords(str_replace('_', ' ', $sOpt)) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button type="submit" class="os-btn os-btn-outline os-btn-sm">Save</button>
                                </div>
                                <input type="text" name="resolution_notes" class="os-input" value="<?= esc($t['resolution_notes'] ?? '') ?>" placeholder="Service notes">
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</section>

<div class="os-card-grid os-grid-2 os-mt-md">
    <section class="os-card">
        <h3>Warranty Assistance Lookup</h3>
        <form action="<?= site_url('staff/services') ?>" method="get" class="os-header-search os-mt-sm">
            <input type="search" name="warranty_q" value="<?= esc($warrantyQuery ?? '') ?>" placeholder="Warranty code, order #, customer code...">
            <button type="submit" class="os-btn os-btn-outline os-btn-sm">Lookup</button>
        </form>
        <table class="os-table os-mt-sm">
            <thead><tr><th>Warranty Code</th><th>Customer</th><th>Expires</th></tr></thead>
            <tbody>
                <?php foreach ($warranties ?? [] as $w): ?>
                    <tr>
                        <td><code><?= esc($w['warranty_code']) ?></code><br><small><?= esc($w['product_name']) ?></small></td>
                        <td><?= esc($w['customer_name']) ?></td>
                        <td><?= esc($w['expires_on']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </section>

    <section class="os-card">
        <h3>Customer Lens Care Reminders</h3>
        <table class="os-table os-mt-sm">
            <thead><tr><th>Customer</th><th>Reminder</th><th>Action</th></tr></thead>
            <tbody>
                <?php foreach ($reminders ?? [] as $rem): ?>
                    <tr>
                        <td><?= esc($rem['customer_name']) ?><br><small class="os-muted"><?= esc($rem['due_date']) ?></small></td>
                        <td><strong><?= esc($rem['title']) ?></strong><br><small><?= esc($rem['status']) ?></small></td>
                        <td>
                            <?php if ($rem['status'] === 'scheduled'): ?>
                                <form action="<?= site_url('staff/reminders/complete/' . $rem['id']) ?>" method="post">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="os-btn os-btn-outline os-btn-sm">Mark Assisted</button>
                                </form>
                            <?php else: ?>
                                <span class="os-badge os-badge-success">Completed</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </section>
</div>

<?= $this->endSection() ?>
