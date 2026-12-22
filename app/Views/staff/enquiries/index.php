<?php
/**
 * FILE: index.php
 *
 * PURPOSE:
 * Staff Walk-In Customer Enquiries, Liked Frames Recording, and Follow-Up Outcome Queue.
 *
 * LOCATION:
 * app/Views/staff/enquiries/
 */
$errors = session()->getFlashdata('errors') ?? [];
?>
<?= $this->extend('layouts/staff_layout') ?>

<?= $this->section('content') ?>

<div class="os-card-grid os-grid-2">
    <section class="os-card">
        <h2>Record Walk-In Customer Enquiry</h2>
        <p class="os-muted">Capture liked frames and schedule follow-ups only with explicit customer consent.</p>
        <form action="<?= site_url('staff/enquiries/store') ?>" method="post" class="os-form os-mt-sm" novalidate>
            <?= csrf_field() ?>

            <div class="os-card-grid os-grid-2">
                <div class="os-form-group">
                    <label class="os-label">Customer *</label>
                    <select name="customer_id" class="os-input" required>
                        <?php foreach ($customers ?? [] as $cust): ?>
                            <option value="<?= esc((string) $cust['id'], 'attr') ?>"><?= esc($cust['customer_code'] . ' — ' . $cust['full_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="os-form-group">
                    <label class="os-label">Budget Range</label>
                    <input type="text" name="budget_range" class="os-input" placeholder="e.g. ₹2,000 – ₹3,500">
                </div>
            </div>

            <div class="os-form-group">
                <label class="os-label">Frames Customer Liked (Select one or more)</label>
                <div class="os-card-grid os-grid-2">
                    <?php foreach (array_slice($products ?? [], 0, 8) as $prod): ?>
                        <label class="os-checkbox-label">
                            <input type="checkbox" name="liked_products[]" value="<?= esc((string) $prod['id'], 'attr') ?>">
                            <span><?= esc($prod['name']) ?> (<?= esc(format_inr($prod['selling_price'], false)) ?>)</span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="os-card-grid os-grid-2">
                <div class="os-form-group"><label class="os-label">Follow-Up Date *</label><input type="date" name="followup_date" class="os-input" value="<?= date('Y-m-d', strtotime('+2 days')) ?>" required></div>
                <div class="os-form-group">
                    <label class="os-label">Follow-Up Channel *</label>
                    <select name="followup_channel" class="os-input">
                        <option value="phone">Phone Call</option>
                        <option value="whatsapp">WhatsApp (Consented)</option>
                        <option value="email">Email</option>
                        <option value="in_store">In-Store Appointment</option>
                    </select>
                </div>
            </div>

            <input type="text" name="notes" class="os-input" placeholder="Enquiry notes (e.g. wants progressive lens quote)">
            <input type="text" name="frame_notes" class="os-input" placeholder="Frame fit preference notes">

            <label class="os-checkbox-label">
                <input type="checkbox" name="consent_given" value="1" required>
                <span><strong>Customer Consent Confirmed:</strong> Visitor agreed to receive follow-up regarding liked frames.</span>
            </label>
            <?php if (! empty($errors['consent_given'])): ?><span class="os-field-error"><?= esc($errors['consent_given']) ?></span><?php endif; ?>

            <button type="submit" class="os-btn os-btn-primary">Save Enquiry &amp; Schedule Follow-Up</button>
        </form>
    </section>

    <section class="os-card">
        <h2>Follow-Up Tasks Queue</h2>
        <?php if (empty($followups)): ?>
            <p class="os-muted os-mt-sm">No follow-ups scheduled.</p>
        <?php else: ?>
            <div class="os-form os-mt-sm">
                <?php foreach ($followups as $fu): ?>
                    <div class="os-spec-pill">
                        <div class="os-health-header">
                            <strong><?= esc($fu['enquiry_number']) ?> &mdash; <?= esc($fu['customer_name']) ?></strong>
                            <span class="os-badge <?= $fu['outcome'] === 'pending' ? 'os-badge-amber' : 'os-badge-teal' ?>"><?= esc(ucwords(str_replace('_', ' ', (string) $fu['outcome']))) ?></span>
                        </div>
                        <small class="os-muted">Scheduled: <?= esc($fu['scheduled_for']) ?> via <?= esc(ucfirst((string) $fu['channel'])) ?> &bull; Phone: <?= esc($fu['customer_phone'] ?? '-') ?></small>
                        <form action="<?= site_url('staff/followups/update/' . $fu['id']) ?>" method="post" class="os-form os-mt-sm">
                            <?= csrf_field() ?>
                            <div class="os-card-grid os-grid-2">
                                <select name="outcome" class="os-input">
                                    <?php foreach (['pending', 'contacted', 'interested', 'converted_to_sale', 'closed_lost'] as $outOpt): ?>
                                        <option value="<?= $outOpt ?>" <?= $fu['outcome'] === $outOpt ? 'selected' : '' ?>><?= ucwords(str_replace('_', ' ', $outOpt)) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <button type="submit" class="os-btn os-btn-outline os-btn-sm">Save Outcome</button>
                            </div>
                            <input type="text" name="notes" class="os-input" value="<?= esc($fu['notes'] ?? '') ?>" placeholder="Follow-up call outcome notes">
                        </form>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
</div>

<section class="os-card os-mt-md">
    <h3>Recorded Walk-In Enquiries &amp; Liked Frames</h3>
    <table class="os-table os-mt-sm">
        <thead><tr><th>Enquiry #</th><th>Customer</th><th>Liked Frames</th><th>Budget</th><th>Status</th></tr></thead>
        <tbody>
            <?php foreach ($enquiries ?? [] as $enq): ?>
                <tr>
                    <td><strong><?= esc($enq['enquiry_number']) ?></strong></td>
                    <td><?= esc($enq['customer_name']) ?></td>
                    <td>
                        <?php foreach ($enq['liked_frames'] ?? [] as $lf): ?>
                            <span class="os-badge os-badge-navy"><?= esc($lf['name']) ?></span>
                        <?php endforeach; ?>
                    </td>
                    <td><?= esc($enq['budget_range'] ?? '-') ?></td>
                    <td><span class="os-badge os-badge-amber"><?= esc(ucwords(str_replace('_', ' ', (string) $enq['status']))) ?></span></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</section>

<?= $this->endSection() ?>
