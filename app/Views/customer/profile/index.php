<?php
/**
 * FILE: index.php
 *
 * PURPOSE:
 * Customer Profile & Change Password view allowing authenticated customers to
 * update only their own personal details and password.
 *
 * LOCATION:
 * app/Views/customer/profile/
 */
$profileErrors  = session()->getFlashdata('errors') ?? [];
$passwordErrors = session()->getFlashdata('password_errors') ?? [];
?>
<?= $this->extend('layouts/customer_layout') ?>

<?= $this->section('content') ?>

<div class="os-card-grid os-grid-2">
    <section class="os-card">
        <span class="os-badge os-badge-teal">Personal Details</span>
        <h2 class="os-mt-sm">Profile Information</h2>
        <p class="os-muted">Customer Code: <strong><?= esc($customer['customer_code'] ?? '') ?></strong></p>

        <form action="<?= site_url('customer/profile/update') ?>" method="post" class="os-form os-mt-md" novalidate>
            <?= csrf_field() ?>

            <div class="os-form-group">
                <label for="full_name" class="os-label">Full Name *</label>
                <input type="text" id="full_name" name="full_name" class="os-input"
                       value="<?= esc(old('full_name', $customer['full_name'] ?? '')) ?>" required>
                <?php if (! empty($profileErrors['full_name'])): ?>
                    <span class="os-field-error"><?= esc($profileErrors['full_name']) ?></span>
                <?php endif; ?>
            </div>

            <div class="os-form-group">
                <label class="os-label">Registered Email</label>
                <input type="email" class="os-input" value="<?= esc($customer['email'] ?? '') ?>" disabled>
            </div>

            <div class="os-form-group">
                <label for="phone" class="os-label">Mobile Number</label>
                <input type="tel" id="phone" name="phone" class="os-input"
                       value="<?= esc(old('phone', $customer['phone'] ?? '')) ?>">
                <?php if (! empty($profileErrors['phone'])): ?>
                    <span class="os-field-error"><?= esc($profileErrors['phone']) ?></span>
                <?php endif; ?>
            </div>

            <div class="os-form-group">
                <label for="date_of_birth" class="os-label">Date of Birth</label>
                <input type="date" id="date_of_birth" name="date_of_birth" class="os-input"
                       value="<?= esc(old('date_of_birth', $customer['date_of_birth'] ?? '')) ?>">
            </div>

            <div class="os-form-group">
                <label for="gender" class="os-label">Frame Fit Preference</label>
                <?php $selectedGender = old('gender', $customer['gender'] ?? ''); ?>
                <select id="gender" name="gender" class="os-input">
                    <option value="">Select (Optional)</option>
                    <option value="female" <?= $selectedGender === 'female' ? 'selected' : '' ?>>Women</option>
                    <option value="male" <?= $selectedGender === 'male' ? 'selected' : '' ?>>Men</option>
                    <option value="other" <?= $selectedGender === 'other' ? 'selected' : '' ?>>Unisex / Other</option>
                    <option value="prefer_not_to_say" <?= $selectedGender === 'prefer_not_to_say' ? 'selected' : '' ?>>Prefer not to say</option>
                </select>
            </div>

            <div class="os-form-group">
                <label for="preferred_contact" class="os-label">Preferred Contact Channel</label>
                <?php $pref = old('preferred_contact', $customer['preferred_contact'] ?? 'email'); ?>
                <select id="preferred_contact" name="preferred_contact" class="os-input">
                    <option value="email" <?= $pref === 'email' ? 'selected' : '' ?>>Email</option>
                    <option value="phone" <?= $pref === 'phone' ? 'selected' : '' ?>>Phone Call</option>
                    <option value="whatsapp" <?= $pref === 'whatsapp' ? 'selected' : '' ?>>WhatsApp</option>
                </select>
            </div>

            <div class="os-form-group">
                <label class="os-checkbox-label">
                    <input type="checkbox" name="whatsapp_consent" value="1"
                        <?= old('whatsapp_consent', ! empty($customer['whatsapp_consent']) ? '1' : '') ? 'checked' : '' ?>>
                    <span>Consent to receive service &amp; lens-care reminders via WhatsApp</span>
                </label>
            </div>

            <button type="submit" class="os-btn os-btn-primary os-mt-sm">Save Profile</button>
        </form>
    </section>

    <section class="os-card">
        <span class="os-badge os-badge-navy">Password Security</span>
        <h2 class="os-mt-sm">Change Password</h2>
        <p class="os-muted">Enter your current password before choosing a new password.</p>

        <form action="<?= site_url('customer/profile/change-password') ?>" method="post" class="os-form os-mt-md" novalidate>
            <?= csrf_field() ?>

            <div class="os-form-group">
                <label for="current_password" class="os-label">Current Password *</label>
                <input type="password" id="current_password" name="current_password" class="os-input" required>
                <?php if (! empty($passwordErrors['current_password'])): ?>
                    <span class="os-field-error"><?= esc($passwordErrors['current_password']) ?></span>
                <?php endif; ?>
            </div>

            <div class="os-form-group">
                <label for="new_password" class="os-label">New Password * (min 8 chars, letter + number)</label>
                <input type="password" id="new_password" name="new_password" class="os-input" required>
                <?php if (! empty($passwordErrors['new_password'])): ?>
                    <span class="os-field-error"><?= esc($passwordErrors['new_password']) ?></span>
                <?php endif; ?>
            </div>

            <div class="os-form-group">
                <label for="confirm_password" class="os-label">Confirm New Password *</label>
                <input type="password" id="confirm_password" name="confirm_password" class="os-input" required>
                <?php if (! empty($passwordErrors['confirm_password'])): ?>
                    <span class="os-field-error"><?= esc($passwordErrors['confirm_password']) ?></span>
                <?php endif; ?>
            </div>

            <button type="submit" class="os-btn os-btn-outline os-mt-sm">Update Password</button>
        </form>
    </section>
</div>

<?= $this->endSection() ?>
