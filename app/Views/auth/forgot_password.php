<?php
/**
 * FILE: forgot_password.php
 *
 * PURPOSE:
 * Forgot-password request view generating a secure time-limited reset token.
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
            <span class="os-eyebrow">Account Recovery</span>
            <h1>Forgot Your Password?</h1>
            <p class="os-muted">
                Enter your registered email address to request a single-use password reset link (valid for 30 minutes).
            </p>

            <form action="<?= site_url('forgot-password') ?>" method="post" class="os-form os-mt-md" novalidate>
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
                    >
                    <?php if (! empty($errors['email'])): ?>
                        <span class="os-field-error"><?= esc($errors['email']) ?></span>
                    <?php endif; ?>
                </div>

                <button type="submit" class="os-btn os-btn-primary os-btn-block os-mt-md">Request Reset Link</button>

                <p class="os-muted os-mt-sm os-text-center">
                    <a href="<?= site_url('login') ?>">Return to Sign In</a>
                </p>
            </form>
        </div>
    </div>
</section>

<?= $this->endSection() ?>
