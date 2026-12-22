<?php
/**
 * FILE: index.php
 *
 * PURPOSE:
 * Staff Customer Search and Walk-In Customer Registration view.
 *
 * LOCATION:
 * app/Views/staff/customers/
 */
$errors = session()->getFlashdata('errors') ?? [];
?>
<?= $this->extend('layouts/staff_layout') ?>

<?= $this->section('content') ?>

<div class="os-card-grid os-grid-2">
    <section class="os-card">
        <h2>Register Walk-In Customer</h2>
        <p class="os-muted">Onboards a store visitor with a Customer Code and Digital Membership Card.</p>
        <form action="<?= site_url('staff/customers/register') ?>" method="post" class="os-form os-mt-sm" novalidate>
            <?= csrf_field() ?>
            <div class="os-card-grid os-grid-2">
                <div class="os-form-group"><label class="os-label">Full Name *</label><input type="text" name="full_name" class="os-input" value="<?= esc(old('full_name')) ?>" required></div>
                <div class="os-form-group"><label class="os-label">Mobile Number *</label><input type="tel" name="phone" class="os-input" value="<?= esc(old('phone')) ?>" required></div>
            </div>
            <div class="os-card-grid os-grid-2">
                <div class="os-form-group"><label class="os-label">Email *</label><input type="email" name="email" class="os-input" value="<?= esc(old('email')) ?>" required></div>
                <div class="os-form-group"><label class="os-label">Date of Birth</label><input type="date" name="date_of_birth" class="os-input" value="<?= esc(old('date_of_birth')) ?>"></div>
            </div>
            <div class="os-card-grid os-grid-2">
                <div class="os-form-group">
                    <label class="os-label">Fit Preference</label>
                    <select name="gender" class="os-input">
                        <option value="">Optional</option>
                        <option value="female">Women</option>
                        <option value="male">Men</option>
                        <option value="other">Unisex</option>
                    </select>
                </div>
                <div class="os-form-group">
                    <label class="os-label">Preferred Contact</label>
                    <select name="preferred_contact" class="os-input">
                        <option value="phone">Phone</option>
                        <option value="whatsapp">WhatsApp</option>
                        <option value="email">Email</option>
                    </select>
                </div>
            </div>
            <label class="os-checkbox-label"><input type="checkbox" name="whatsapp_consent" value="1"><span>Customer consents to WhatsApp care &amp; order updates</span></label>
            <?php if (! empty($errors)): ?><span class="os-field-error"><?= esc(implode(' ', $errors)) ?></span><?php endif; ?>
            <button type="submit" class="os-btn os-btn-primary">Register Customer</button>
        </form>
    </section>

    <section class="os-card">
        <h2>Quick Customer Lookup</h2>
        <form action="<?= site_url('staff/customers') ?>" method="get" class="os-header-search os-mt-sm">
            <input type="search" name="q" value="<?= esc($searchQuery ?? '') ?>" placeholder="Name, phone, email, OS-CUS-...">
            <button type="submit" class="os-btn os-btn-outline os-btn-sm">Find</button>
        </form>

        <table class="os-table os-mt-md">
            <thead><tr><th>Code</th><th>Customer</th><th>Phone</th><th>Membership</th></tr></thead>
            <tbody>
                <?php foreach ($customers ?? [] as $c): ?>
                    <tr>
                        <td><code><?= esc($c['customer_code']) ?></code></td>
                        <td><strong><?= esc($c['full_name']) ?></strong><br><small class="os-muted"><?= esc($c['email']) ?></small></td>
                        <td><?= esc($c['phone'] ?? '-') ?></td>
                        <td><?= esc($c['tier_name'] ?? 'Silver') ?> (<?= esc((string) ($c['points_balance'] ?? 0)) ?> pts)</td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </section>
</div>

<?= $this->endSection() ?>
