<?php
/**
 * FILE: register.php
 *
 * PURPOSE:
 * Self-service Customer registration form with server-side validation,
 * password strength guidance, and explicit WhatsApp follow-up consent.
 *
 * LOCATION:
 * app/Views/auth/
 */
$errors = session()->getFlashdata('errors') ?? [];
?>
<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>

<section class="os-section os-auth-section">
    <div class="os-container os-auth-wrapper">
        <div class="os-card os-auth-card os-auth-card-wide">
            <span class="os-eyebrow">New Customer Onboarding</span>
            <h1>Create Your Optical Stop Account</h1>
            <p class="os-muted">Track prescriptions safely, save favourite frames, earn loyalty rewards, and manage repairs.</p>

            <form action="<?= site_url('register') ?>" method="post" class="os-form os-mt-md" novalidate>
                <?= csrf_field() ?>

                <div class="os-card-grid os-grid-2">
                    <div class="os-form-group">
                        <label for="full_name" class="os-label">Full Name *</label>
                        <input
                            type="text"
                            id="full_name"
                            name="full_name"
                            class="os-input"
                            value="<?= esc(old('full_name')) ?>"
                            placeholder="e.g. Riya Sharma"
                            required
                        >
                        <?php if (! empty($errors['full_name'])): ?>
                            <span class="os-field-error"><?= esc($errors['full_name']) ?></span>
                        <?php endif; ?>
                    </div>

                    <div class="os-form-group">
                        <label for="email" class="os-label">Email Address *</label>
                        <input
                            type="email"
                            id="email"
                            name="email"
                            class="os-input"
                            value="<?= esc(old('email')) ?>"
                            placeholder="you@example.com"
                            required
                        >
                        <?php if (! empty($errors['email'])): ?>
                            <span class="os-field-error"><?= esc($errors['email']) ?></span>
                        <?php endif; ?>
                    </div>

                    <div class="os-form-group">
                        <label for="phone" class="os-label">Mobile Number</label>
                        <input
                            type="tel"
                            id="phone"
                            name="phone"
                            class="os-input"
                            value="<?= esc(old('phone')) ?>"
                            placeholder="10-digit mobile number"
                        >
                        <?php if (! empty($errors['phone'])): ?>
                            <span class="os-field-error"><?= esc($errors['phone']) ?></span>
                        <?php endif; ?>
                    </div>

                    <div class="os-form-group">
                        <label for="date_of_birth" class="os-label">Date of Birth (for Birthday Rewards)</label>
                        <input
                            type="date"
                            id="date_of_birth"
                            name="date_of_birth"
                            class="os-input"
                            value="<?= esc(old('date_of_birth')) ?>"
                        >
                        <?php if (! empty($errors['date_of_birth'])): ?>
                            <span class="os-field-error"><?= esc($errors['date_of_birth']) ?></span>
                        <?php endif; ?>
                    </div>

                    <div class="os-form-group">
                        <label for="gender" class="os-label">Frame Fit Preference</label>
                        <select id="gender" name="gender" class="os-input">
                            <option value="">Select (Optional)</option>
                            <option value="female" <?= old('gender') === 'female' ? 'selected' : '' ?>>Women</option>
                            <option value="male" <?= old('gender') === 'male' ? 'selected' : '' ?>>Men</option>
                            <option value="other" <?= old('gender') === 'other' ? 'selected' : '' ?>>Unisex / Other</option>
                            <option value="prefer_not_to_say" <?= old('gender') === 'prefer_not_to_say' ? 'selected' : '' ?>>Prefer not to say</option>
                        </select>
                        <?php if (! empty($errors['gender'])): ?>
                            <span class="os-field-error"><?= esc($errors['gender']) ?></span>
                        <?php endif; ?>
                    </div>

                    <div class="os-form-group os-checkbox-align">
                        <label class="os-checkbox-label">
                            <input type="checkbox" name="whatsapp_consent" value="1" <?= old('whatsapp_consent') ? 'checked' : '' ?>>
                            <span>Opt in to lens-care &amp; order updates via WhatsApp (optional)</span>
                        </label>
                    </div>

                    <div class="os-form-group">
                        <label for="password" class="os-label">Password * (min 8 chars, letter + number)</label>
                        <input
                            type="password"
                            id="password"
                            name="password"
                            class="os-input"
                            required
                            autocomplete="new-password"
                        >
                        <?php if (! empty($errors['password'])): ?>
                            <span class="os-field-error"><?= esc($errors['password']) ?></span>
                        <?php endif; ?>
                    </div>

                    <div class="os-form-group">
                        <label for="password_confirm" class="os-label">Confirm Password *</label>
                        <input
                            type="password"
                            id="password_confirm"
                            name="password_confirm"
                            class="os-input"
                            required
                            autocomplete="new-password"
                        >
                        <?php if (! empty($errors['password_confirm'])): ?>
                            <span class="os-field-error"><?= esc($errors['password_confirm']) ?></span>
                        <?php endif; ?>
                    </div>
                </div>

                <button type="submit" class="os-btn os-btn-primary os-btn-block os-mt-md">Create Customer Account</button>

                <p class="os-muted os-mt-sm os-text-center">
                    Already registered? <a href="<?= site_url('login') ?>">Sign in here</a>.
                </p>
            </form>
        </div>
    </div>
</section>

<?= $this->endSection() ?>
