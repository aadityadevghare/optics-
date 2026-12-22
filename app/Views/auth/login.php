<?php
/**
 * FILE: login.php
 *
 * PURPOSE:
 * Unified sign-in view for Optical Stop Customer, Staff, and Admin accounts.
 * Includes CSRF protection, validation feedback, and password reset links.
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
        <div class="os-card os-auth-card">
            <span class="os-eyebrow">Secure Account Access</span>
            <h1>Sign In to Optical Stop</h1>
            <p class="os-muted">Enter your registered email and password to access your Customer, Staff, or Admin panel.</p>

            <form action="<?= site_url('login') ?>" method="post" class="os-form os-mt-md" novalidate>
                <?= csrf_field() ?>

                <div class="os-form-group">
                    <label for="email" class="os-label">Email Address</label>
                    <input
                        type="email"
                        id="email"
                        name="email"
                        class="os-input"
                        value="<?= esc(old('email')) ?>"
                        placeholder="you@example.com"
                        required
                        autocomplete="email"
                    >
                    <?php if (! empty($errors['email'])): ?>
                        <span class="os-field-error"><?= esc($errors['email']) ?></span>
                    <?php endif; ?>
                </div>

                <div class="os-form-group">
                    <label for="password" class="os-label">Password</label>
                    <input
                        type="password"
                        id="password"
                        name="password"
                        class="os-input"
                        placeholder="Enter your password"
                        required
                        autocomplete="current-password"
                    >
                    <?php if (! empty($errors['password'])): ?>
                        <span class="os-field-error"><?= esc($errors['password']) ?></span>
                    <?php endif; ?>
                </div>

                <div class="os-form-row-between">
                    <a href="<?= site_url('forgot-password') ?>">Forgot your password?</a>
                    <a href="<?= site_url('register') ?>">Create customer account</a>
                </div>

                <button type="submit" class="os-btn os-btn-primary os-btn-block os-mt-md">Sign In</button>
            </form>

            <?php if (ENVIRONMENT === 'development'): ?>
                <div class="os-dev-box os-mt-md">
                    <strong>Development Seed Accounts (Non-Production Only)</strong>
                    <ul>
                        <li><strong>Admin / Owner:</strong> <code>admin@opticalstop.local</code> / <code>Admin@12345</code></li>
                        <li><strong>Staff:</strong> <code>staff@opticalstop.local</code> / <code>Staff@12345</code></li>
                        <li><strong>Customer:</strong> <code>customer@opticalstop.local</code> / <code>Customer@12345</code></li>
                    </ul>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<?= $this->endSection() ?>
