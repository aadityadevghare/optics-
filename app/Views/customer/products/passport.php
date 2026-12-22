<?php
/**
 * FILE: passport.php
 *
 * PURPOSE:
 * Public Digital Frame Passport verification page (`/passport/{code}`) showing
 * authentic product identity, specs, purchase date, warranty status, and
 * sanitized service history WITHOUT revealing any personal customer data.
 *
 * LOCATION:
 * app/Views/customer/products/
 */
?>
<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>

<section class="os-section">
    <div class="os-container os-narrow">
        <div class="os-card">
            <div class="os-health-header">
                <div>
                    <span class="os-badge <?= ! empty($passport['is_authentic']) ? 'os-badge-success' : 'os-badge-danger' ?>">
                        <?= ! empty($passport['is_authentic']) ? 'Verified Authentic Optical Stop Frame' : 'Unverified' ?>
                    </span>
                    <h1 class="os-mt-sm">Digital Frame Passport</h1>
                    <p class="os-muted">
                        Passport Code: <code><?= esc($passport['passport_code']) ?></code> &bull;
                        Serial #: <code><?= esc($passport['serial_number']) ?></code>
                    </p>
                </div>
                <div class="os-qr-badge" aria-label="Digital Passport QR Identifier">
                    <small>QR ID</small>
                    <strong><?= esc(substr((string) $passport['passport_code'], -6)) ?></strong>
                </div>
            </div>

            <hr class="os-divider">

            <div class="os-card-grid os-grid-2">
                <div>
                    <?php if (! empty($passport['primary_image'])): ?>
                        <img src="<?= esc(base_url($passport['primary_image']), 'attr') ?>" alt="<?= esc($passport['product_name'], 'attr') ?>" style="max-height: 200px; object-fit: contain; margin: 0 auto;">
                    <?php endif; ?>
                </div>
                <div>
                    <h2><a href="<?= site_url('product/' . $passport['slug']) ?>"><?= esc($passport['product_name']) ?></a></h2>
                    <p class="os-muted"><?= esc($passport['brand_name']) ?> &bull; <?= esc($passport['category_name']) ?> &bull; Model <?= esc($passport['sku']) ?></p>

                    <table class="os-table os-mt-sm">
                        <tbody>
                            <tr><th>Frame Specs</th><td><?= esc($passport['frame_shape']) ?> / <?= esc($passport['frame_material']) ?> / <?= esc($passport['frame_color']) ?></td></tr>
                            <tr><th>Dimensions</th><td><?= esc((string) ($passport['lens_width_mm'] ?? '-')) ?>-<?= esc((string) ($passport['bridge_width_mm'] ?? '-')) ?>-<?= esc((string) ($passport['temple_length_mm'] ?? '-')) ?> mm (<?= esc($passport['frame_size']) ?>)</td></tr>
                            <tr><th>Purchase Date</th><td><?= esc($passport['purchased_on'] ?? 'Store Verified') ?></td></tr>
                            <tr><th>Warranty Valid Until</th><td><strong><?= esc($passport['warranty_expires_on'] ?? 'Consumable / No Frame Warranty') ?></strong></td></tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <h3 class="os-mt-md">Authorized Service History</h3>
            <?php if (empty($passport['service_history'])): ?>
                <p class="os-muted">No repair or servicing entries recorded for this frame yet.</p>
            <?php else: ?>
                <table class="os-table os-mt-sm">
                    <thead><tr><th>Ticket</th><th>Service Type</th><th>Status</th><th>Date</th></tr></thead>
                    <tbody>
                        <?php foreach ($passport['service_history'] as $sh): ?>
                            <tr>
                                <td><code><?= esc($sh['ticket_number']) ?></code></td>
                                <td><?= esc($sh['service_type']) ?></td>
                                <td><span class="os-badge os-badge-teal"><?= esc(ucwords(str_replace('_', ' ', (string) $sh['status']))) ?></span></td>
                                <td><?= esc($sh['created_at']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>

            <p class="os-muted os-mt-md"><small>Privacy Notice: Personal buyer details and optical prescriptions are strictly hidden on public Digital Frame Passport verification pages.</small></p>
        </div>
    </div>
</section>

<?= $this->endSection() ?>
