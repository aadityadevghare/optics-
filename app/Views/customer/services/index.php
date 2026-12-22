<?php
/**
 * FILE: index.php
 *
 * PURPOSE:
 * Customer Service Requests, Repair Tracking, Active Warranties, Lens Care
 * Reminders, and Notifications center.
 *
 * LOCATION:
 * app/Views/customer/services/
 */
$errors = session()->getFlashdata('errors') ?? [];
?>
<?= $this->extend('layouts/customer_layout') ?>

<?= $this->section('content') ?>

<div class="os-card-grid os-grid-2">
    <!-- Submit New Service / Repair Ticket -->
    <section class="os-card">
        <h2>Request Frame Service or Repair</h2>
        <form action="<?= site_url('customer/services') ?>" method="post" class="os-form os-mt-sm" novalidate>
            <?= csrf_field() ?>

            <div class="os-form-group">
                <label for="service_type" class="os-label">Service Type *</label>
                <select id="service_type" name="service_type" class="os-input">
                    <?php foreach (['Frame Alignment', 'Nose Pad Replacement', 'Hinge Repair', 'Lens Replacement', 'Warranty Claim', 'Ultrasonic Cleaning'] as $st): ?>
                        <option value="<?= esc($st, 'attr') ?>"><?= esc($st) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="os-form-group">
                <label for="order_number" class="os-label">Related Order # (Optional)</label>
                <select id="order_number" name="order_number" class="os-input">
                    <option value="">General / In-Store Frame</option>
                    <?php foreach ($orders ?? [] as $ord): ?>
                        <option value="<?= esc($ord['order_number'], 'attr') ?>"><?= esc($ord['order_number']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="os-form-group">
                <label for="issue_description" class="os-label">Describe Issue / Request *</label>
                <textarea id="issue_description" name="issue_description" rows="3" class="os-input" required><?= esc(old('issue_description')) ?></textarea>
                <?php if (! empty($errors['issue_description'])): ?><span class="os-field-error"><?= esc($errors['issue_description']) ?></span><?php endif; ?>
            </div>

            <button type="submit" class="os-btn os-btn-primary">Submit Service Request</button>
        </form>
    </section>

    <!-- Notifications & Lens Care Reminders -->
    <section class="os-card os-form">
        <div>
            <h3>Notifications</h3>
            <?php if (empty($notifications)): ?>
                <p class="os-muted">No notifications.</p>
            <?php else: ?>
                <ul class="os-status-checklist">
                    <?php foreach ($notifications as $note): ?>
                        <li class="<?= empty($note['is_read']) ? 'is-next' : '' ?>">
                            <strong><?= esc($note['title']) ?></strong><br>
                            <small class="os-muted"><?= esc($note['message']) ?></small>
                            <?php if (empty($note['is_read'])): ?>
                                <form action="<?= site_url('customer/notifications/read/' . $note['id']) ?>" method="post" class="os-mt-sm">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="os-btn os-btn-outline os-btn-sm">Mark Read</button>
                                </form>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>

        <div>
            <h3>Scheduled Lens Care Reminders</h3>
            <?php if (empty($reminders)): ?>
                <p class="os-muted">No scheduled care reminders.</p>
            <?php else: ?>
                <ul class="os-status-checklist">
                    <?php foreach ($reminders as $rem): ?>
                        <li>
                            <strong><?= esc($rem['title']) ?></strong> (Due <?= esc($rem['due_date']) ?>)<br>
                            <small class="os-muted"><?= esc($rem['message']) ?></small>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    </section>
</div>

<!-- Repair Tracking Table -->
<section class="os-card os-mt-md">
    <h2>Repair &amp; Service Tracking</h2>
    <?php if (empty($requests)): ?>
        <p class="os-muted os-mt-sm">No service tickets submitted yet.</p>
    <?php else: ?>
        <table class="os-table os-mt-sm">
            <thead><tr><th>Ticket #</th><th>Type</th><th>Order</th><th>Status</th><th>Description</th></tr></thead>
            <tbody>
                <?php foreach ($requests as $req): ?>
                    <tr>
                        <td><strong><?= esc($req['ticket_number']) ?></strong></td>
                        <td><?= esc($req['service_type']) ?></td>
                        <td><?= esc($req['order_number'] ?? '-') ?></td>
                        <td><span class="os-badge os-badge-amber"><?= esc(ucwords(str_replace('_', ' ', (string) $req['status']))) ?></span></td>
                        <td><?= esc($req['issue_description']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</section>

<!-- Active Warranties -->
<section class="os-card os-mt-md">
    <h2>My Product Warranties</h2>
    <?php if (empty($warranties)): ?>
        <p class="os-muted os-mt-sm">Warranties appear automatically when eligible frames are purchased.</p>
    <?php else: ?>
        <table class="os-table os-mt-sm">
            <thead><tr><th>Warranty Code</th><th>Product</th><th>Order #</th><th>Valid Until</th><th>Status</th></tr></thead>
            <tbody>
                <?php foreach ($warranties as $w): ?>
                    <tr>
                        <td><code><?= esc($w['warranty_code']) ?></code></td>
                        <td><?= esc($w['product_name']) ?></td>
                        <td><?= esc($w['order_number']) ?></td>
                        <td><?= esc($w['expires_on']) ?></td>
                        <td><span class="os-badge os-badge-success"><?= esc(ucfirst((string) $w['status'])) ?></span></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</section>

<?= $this->endSection() ?>
