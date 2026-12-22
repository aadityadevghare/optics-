<?php
/**
 * FILE: index.php
 *
 * PURPOSE:
 * Admin Lost-Sales Recovery System, Consent-Verified WhatsApp Business API
 * Follow-Up Readiness, Customer Retention Dashboard, and Automated Lens Care
 * & Birthday Alert Center.
 *
 * LOCATION:
 * app/Views/admin/lost_sales/
 */
?>
<?= $this->extend('layouts/admin_layout') ?>

<?= $this->section('content') ?>

<div class="os-alert os-alert-info">
    <span class="os-alert-badge">RECOVERY INSIGHT</span>
    <p class="os-alert-text">
        <strong><?= esc((string) ($recovery['pending_count'] ?? 0)) ?> customer enquiries</strong> are pending follow-up
        (Estimated pipeline value: <strong><?= esc(format_inr($recovery['at_risk_value'] ?? 0, false)) ?></strong>).
    </p>
</div>

<div class="os-card-grid os-grid-4 os-mt-sm">
    <article class="os-card"><span class="os-badge os-badge-amber">Pending Follow-Up</span><h2 class="os-mt-sm"><?= esc((string) ($recovery['pending_count'] ?? 0)) ?></h2><small class="os-muted">Value: <?= esc(format_inr($recovery['at_risk_value'] ?? 0, false)) ?></small></article>
    <article class="os-card"><span class="os-badge os-badge-success">Recovered Sales</span><h2 class="os-mt-sm"><?= esc((string) ($recovery['recovered_count'] ?? 0)) ?></h2><small class="os-muted">Revenue: <?= esc(format_inr($recovery['recovered_value'] ?? 0, false)) ?></small></article>
    <article class="os-card"><span class="os-badge os-badge-danger">Closed Lost</span><h2 class="os-mt-sm"><?= esc((string) ($recovery['lost_count'] ?? 0)) ?></h2><small class="os-muted">Recovery Rate: <strong><?= esc((string) ($recovery['recovery_rate'] ?? 0)) ?>%</strong></small></article>
    <article class="os-card">
        <span class="os-badge <?= ! empty($recovery['whatsapp_enabled']) ? 'os-badge-success' : 'os-badge-navy' ?>">WhatsApp Business</span>
        <h2 class="os-mt-sm"><?= ! empty($recovery['whatsapp_enabled']) ? 'Live' : 'Standby' ?></h2>
        <small class="os-muted">Only consented enquiries prepare templates</small>
    </article>
</div>

<!-- Walk-In Enquiries & Recovery Disposition -->
<section class="os-card os-mt-md">
    <h2>Walk-In Enquiry Recovery Pipeline</h2>
    <?php if (empty($recovery['enquiries'])): ?>
        <p class="os-muted os-mt-sm">No walk-in enquiries recorded yet.</p>
    <?php else: ?>
        <table class="os-table os-mt-sm">
            <thead>
                <tr>
                    <th>Enquiry &amp; Customer</th>
                    <th>Liked Frames &amp; Value</th>
                    <th>Consent &amp; WhatsApp Template</th>
                    <th>Disposition</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($recovery['enquiries'] as $enq): ?>
                    <tr>
                        <td>
                            <strong><?= esc($enq['enquiry_number']) ?></strong><br>
                            <?= esc($enq['customer_name']) ?><br>
                            <small class="os-muted"><?= esc($enq['customer_phone'] ?? '-') ?></small>
                        </td>
                        <td>
                            <?php foreach ($enq['liked_frames'] ?? [] as $lf): ?>
                                <span class="os-badge os-badge-navy"><?= esc($lf['name']) ?></span>
                            <?php endforeach; ?>
                            <div class="os-mt-sm"><small>Est. Value: <strong><?= esc(format_inr($enq['estimated_value'], false)) ?></strong></small></div>
                        </td>
                        <td>
                            <?php if (! empty($enq['consent_given']) && ! empty($enq['whatsapp_consent'])): ?>
                                <span class="os-badge os-badge-success">WhatsApp Consented</span>
                                <p class="os-muted"><small><?= esc($enq['whatsapp_preview']) ?></small></p>
                            <?php elseif (! empty($enq['consent_given'])): ?>
                                <span class="os-badge os-badge-teal">Phone/Email Consented</span>
                                <p class="os-muted"><small>WhatsApp opt-in not enabled; follow up via phone/email only.</small></p>
                            <?php else: ?>
                                <span class="os-badge os-badge-danger">No Follow-Up Consent</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="os-badge os-badge-amber"><?= esc(ucwords(str_replace('_', ' ', (string) $enq['status']))) ?></span>
                            <?php if ($enq['status'] === 'follow_up_pending' || $enq['status'] === 'open'): ?>
                                <form action="<?= site_url('admin/lost-sales/disposition/' . $enq['id']) ?>" method="post" class="os-form os-mt-sm">
                                    <?= csrf_field() ?>
                                    <select name="status" class="os-input">
                                        <option value="converted">Recovered (Purchased)</option>
                                        <option value="lost">Revoke / Close Lost</option>
                                    </select>
                                    <input type="text" name="order_number" class="os-input" placeholder="Order # (Optional)">
                                    <button type="submit" class="os-btn os-btn-outline os-btn-sm">Save Disposition</button>
                                </form>
                            <?php endif; ?>
                            <form action="<?= site_url('admin/lost-sales/delete/' . $enq['id']) ?>" method="post" class="os-inline-form os-mt-sm">
                                <?= csrf_field() ?>
                                <button type="submit" class="os-btn os-btn-danger os-btn-sm">Trash Enquiry</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</section>

<!-- Customer Retention Dashboard & Care Automation -->
<div class="os-card-grid os-grid-2 os-mt-md">
    <section class="os-card">
        <h3>Customer Retention Dashboard</h3>
        <div class="os-card-grid os-grid-3 os-mt-sm">
            <div class="os-spec-pill"><small>Repeat Buyers (2+)</small><strong><?= esc((string) count($retention['repeat_customers'] ?? [])) ?></strong></div>
            <div class="os-spec-pill"><small>Inactive (90+ Days)</small><strong><?= esc((string) count($retention['inactive_customers'] ?? [])) ?></strong></div>
            <div class="os-spec-pill"><small>Birth-Month Customers</small><strong><?= esc((string) count($retention['birthday_customers'] ?? [])) ?></strong></div>
        </div>

        <h4 class="os-mt-md">Birthday Month Rewards Watch (<?= date('F') ?>)</h4>
        <?php if (empty($retention['birthday_customers'])): ?>
            <p class="os-muted">No registered customers have birthdays this month.</p>
        <?php else: ?>
            <table class="os-table os-mt-sm">
                <thead><tr><th>Customer</th><th>DOB</th><th>Reward Status</th></tr></thead>
                <tbody>
                    <?php foreach ($retention['birthday_customers'] as $bc): ?>
                        <tr>
                            <td><?= esc($bc['full_name']) ?> (<?= esc($bc['customer_code']) ?>)</td>
                            <td><?= esc($bc['date_of_birth']) ?></td>
                            <td>
                                <span class="os-badge <?= ! empty($bc['birthday_claimed']) ? 'os-badge-success' : 'os-badge-amber' ?>">
                                    <?= ! empty($bc['birthday_claimed']) ? 'Claimed' : 'Eligible (Unclaimed)' ?>
                                </span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </section>

    <section class="os-card">
        <div class="os-health-header">
            <div>
                <h3>Due Lens Care Reminders</h3>
                <p class="os-muted">Reminders due within 14 days</p>
            </div>
            <form action="<?= site_url('admin/lost-sales/dispatch-care') ?>" method="post">
                <?= csrf_field() ?>
                <button type="submit" class="os-btn os-btn-primary os-btn-sm">Send In-App Alerts</button>
            </form>
        </div>

        <?php if (empty($retention['due_reminders'])): ?>
            <p class="os-muted os-mt-sm">No due lens-care reminders pending notification.</p>
        <?php else: ?>
            <table class="os-table os-mt-sm">
                <thead><tr><th>Customer</th><th>Reminder</th><th>Due Date</th></tr></thead>
                <tbody>
                    <?php foreach ($retention['due_reminders'] as $dr): ?>
                        <tr>
                            <td><?= esc($dr['customer_name']) ?></td>
                            <td><?= esc($dr['title']) ?></td>
                            <td><?= esc($dr['due_date']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </section>
</div>

<?= $this->endSection() ?>
