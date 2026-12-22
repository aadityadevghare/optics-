<?php
/**
 * FILE: reset_password.php
 *
 * PURPOSE:
 * Password reset form gated by a valid, unused single-use reset token.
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
            <span class="os-eyebrow">Set New Password</span>
            <h1>Choose a New Password</h1>
            <p class="os-muted">Use at least 8 characters including letters and numbers.</p>

            <form action="<?= site_url('reset-password') ?>" method="post" class="os-form os-mt-md" novalidate>
                <?= csrf_field() ?>
                <input type="hidden" name="token" value="<?= esc($token ?? '', 'attr') ?>">

                <div class="os-form-group">
                    <label for="password" class="os-label">New Password</label>
                    <input type="password" id="password" name="password" class="os-input" required autocomplete="new-password">
                    <?php if (! empty($errors['password'])): ?>
                        <span class="os-field-error"><?= esc($errors['password']) ?></span>
                    <?php endif; ?>
                </div>

                <div class="os-form-group">
                    <label for="password_confirm" class="os-label">Confirm New Password</label>
                    <input type="password" id="password_confirm" name="password_confirm" class="os-input" required autocomplete="new-password">
                    <?php if (! empty($errors['password_confirm'])): ?>
                        <span class="os-field-error"><?= esc($errors['password_confirm']) ?></span>
                    <?php endif; ?>
                </div>

                <button type="submit" class="os-btn os-btn-primary os-btn-block os-mt-md">Update Password</button>
            </form>
        </div>
    </div>
</section>

<?= $this->endSection() ?>
