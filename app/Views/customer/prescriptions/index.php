<?php
/**
 * FILE: index.php
 *
 * PURPOSE:
 * Protected Customer Prescriptions view allowing only the signed-in customer
 * to store, view, download, and remove their own eye prescriptions.
 *
 * LOCATION:
 * app/Views/customer/prescriptions/
 */
$errors = session()->getFlashdata('errors') ?? [];
?>
<?= $this->extend('layouts/customer_layout') ?>

<?= $this->section('content') ?>

<div class="os-card-grid os-grid-2">
    <section class="os-card">
        <span class="os-badge os-badge-teal">Private Vault</span>
        <h2 class="os-mt-sm">Add Eye Prescription</h2>
        <p class="os-muted">Prescription records and uploaded documents are stored privately outside the public web root.</p>

        <form action="<?= site_url('customer/prescriptions') ?>" method="post" enctype="multipart/form-data" class="os-form os-mt-md" novalidate>
            <?= csrf_field() ?>

            <div class="os-card-grid os-grid-2">
                <div class="os-form-group">
                    <label for="patient_name" class="os-label">Patient / Wearer Name *</label>
                    <input type="text" id="patient_name" name="patient_name" class="os-input" value="<?= esc(old('patient_name', $currentUser['name'] ?? '')) ?>" required>
                    <?php if (! empty($errors['patient_name'])): ?><span class="os-field-error"><?= esc($errors['patient_name']) ?></span><?php endif; ?>
                </div>

                <div class="os-form-group">
                    <label for="prescription_type" class="os-label">Prescription Type *</label>
                    <select id="prescription_type" name="prescription_type" class="os-input">
                        <?php foreach (['Single Vision', 'Bifocal', 'Progressive', 'Reading', 'Contact Lens'] as $type): ?>
                            <option value="<?= esc($type, 'attr') ?>"><?= esc($type) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="os-card-grid os-grid-4">
                <div class="os-form-group"><label class="os-label">Right SPH</label><input type="text" name="right_sph" class="os-input" placeholder="-1.25" value="<?= esc(old('right_sph')) ?>"></div>
                <div class="os-form-group"><label class="os-label">Right CYL</label><input type="text" name="right_cyl" class="os-input" placeholder="-0.50" value="<?= esc(old('right_cyl')) ?>"></div>
                <div class="os-form-group"><label class="os-label">Right AXIS</label><input type="text" name="right_axis" class="os-input" placeholder="90" value="<?= esc(old('right_axis')) ?>"></div>
                <div class="os-form-group"><label class="os-label">Right ADD</label><input type="text" name="right_add" class="os-input" placeholder="+1.50" value="<?= esc(old('right_add')) ?>"></div>
            </div>

            <div class="os-card-grid os-grid-4">
                <div class="os-form-group"><label class="os-label">Left SPH</label><input type="text" name="left_sph" class="os-input" placeholder="-1.50" value="<?= esc(old('left_sph')) ?>"></div>
                <div class="os-form-group"><label class="os-label">Left CYL</label><input type="text" name="left_cyl" class="os-input" placeholder="-0.25" value="<?= esc(old('left_cyl')) ?>"></div>
                <div class="os-form-group"><label class="os-label">Left AXIS</label><input type="text" name="left_axis" class="os-input" placeholder="85" value="<?= esc(old('left_axis')) ?>"></div>
                <div class="os-form-group"><label class="os-label">Left ADD</label><input type="text" name="left_add" class="os-input" placeholder="+1.50" value="<?= esc(old('left_add')) ?>"></div>
            </div>

            <div class="os-card-grid os-grid-3">
                <div class="os-form-group"><label class="os-label">PD (mm)</label><input type="text" name="pd_mm" class="os-input" placeholder="63" value="<?= esc(old('pd_mm')) ?>"></div>
                <div class="os-form-group"><label class="os-label">Optometrist / Doctor</label><input type="text" name="prescribed_by" class="os-input" value="<?= esc(old('prescribed_by')) ?>"></div>
                <div class="os-form-group"><label class="os-label">Test Date</label><input type="date" name="prescribed_date" class="os-input" value="<?= esc(old('prescribed_date')) ?>"></div>
            </div>

            <div class="os-form-group">
                <label for="document" class="os-label">Upload Prescription Copy (PDF / JPG / PNG, max 2 MB)</label>
                <input type="file" id="document" name="document" class="os-input" accept=".pdf,.jpg,.jpeg,.png">
                <?php if (! empty($errors['document'])): ?><span class="os-field-error"><?= esc($errors['document']) ?></span><?php endif; ?>
            </div>

            <div class="os-form-group">
                <label class="os-label">Notes</label>
                <input type="text" name="notes" class="os-input" value="<?= esc(old('notes')) ?>" placeholder="e.g. Recommended anti-reflective coating">
            </div>

            <button type="submit" class="os-btn os-btn-primary">Save Prescription</button>
        </form>
    </section>

    <section class="os-card">
        <h2>Saved Prescriptions (<?= esc((string) count($prescriptions ?? [])) ?>)</h2>
        <?php if (empty($prescriptions)): ?>
            <p class="os-muted os-mt-sm">No prescriptions saved yet.</p>
        <?php else: ?>
            <div class="os-form os-mt-sm">
                <?php foreach ($prescriptions as $rx): ?>
                    <article class="os-spec-pill">
                        <div class="os-health-header">
                            <strong><?= esc($rx['patient_name']) ?> &mdash; <?= esc($rx['prescription_type']) ?></strong>
                            <small class="os-muted"><?= esc($rx['prescribed_date'] ?: 'No date') ?></small>
                        </div>
                        <p class="os-muted">
                            <strong>OD (R):</strong> SPH <?= esc($rx['right_sph'] ?: '-') ?> | CYL <?= esc($rx['right_cyl'] ?: '-') ?> | AXIS <?= esc($rx['right_axis'] ?: '-') ?><br>
                            <strong>OS (L):</strong> SPH <?= esc($rx['left_sph'] ?: '-') ?> | CYL <?= esc($rx['left_cyl'] ?: '-') ?> | AXIS <?= esc($rx['left_axis'] ?: '-') ?> | PD: <?= esc($rx['pd_mm'] ?: '-') ?> mm
                        </p>
                        <div class="os-hero-cta">
                            <?php if (! empty($rx['document_path'])): ?>
                                <a href="<?= site_url('customer/prescriptions/download/' . $rx['id']) ?>" class="os-btn os-btn-outline os-btn-sm">Download File</a>
                            <?php endif; ?>
                            <form action="<?= site_url('customer/prescriptions/delete/' . $rx['id']) ?>" method="post" class="os-inline-form">
                                <?= csrf_field() ?>
                                <button type="submit" class="os-btn os-btn-outline os-btn-sm">Remove</button>
                            </form>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
</div>

<?= $this->endSection() ?>
