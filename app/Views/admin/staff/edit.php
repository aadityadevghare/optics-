<?php
/**
 * FILE: edit.php
 *
 * PURPOSE:
 * Edit Staff profile, active status, and granular per-staff RBAC permissions.
 *
 * LOCATION:
 * app/Views/admin/staff/
 */
?>
<?= $this->extend('layouts/admin_layout') ?>

<?= $this->section('content') ?>

<section class="os-card os-narrow">
    <h2>Edit Staff Member: <?= esc($staff['staff_code']) ?></h2>
    <form action="<?= site_url('admin/staff/update/' . $staff['user_id']) ?>" method="post" class="os-form os-mt-sm">
        <?= csrf_field() ?>

        <div class="os-card-grid os-grid-2">
            <div class="os-form-group"><label class="os-label">Full Name *</label><input type="text" name="full_name" class="os-input" value="<?= esc($staff['full_name']) ?>" required></div>
            <div class="os-form-group"><label class="os-label">Phone</label><input type="text" name="phone" class="os-input" value="<?= esc($staff['phone'] ?? '') ?>"></div>
        </div>

        <div class="os-card-grid os-grid-2">
            <div class="os-form-group"><label class="os-label">Designation *</label><input type="text" name="designation" class="os-input" value="<?= esc($staff['designation']) ?>" required></div>
            <div class="os-form-group"><label class="os-label">Department *</label><input type="text" name="department" class="os-input" value="<?= esc($staff['department']) ?>" required></div>
        </div>

        <div class="os-hero-cta">
            <label class="os-checkbox-label"><input type="checkbox" name="is_active" value="1" <?= ! empty($userAccount['is_active']) ? 'checked' : '' ?>><span>Account Active (can log in)</span></label>
            <label class="os-checkbox-label"><input type="checkbox" name="is_on_duty" value="1" <?= ! empty($staff['is_on_duty']) ? 'checked' : '' ?>><span>Currently On Duty</span></label>
        </div>

        <hr class="os-divider">
        <h3>Granular Staff Permissions</h3>
        <div class="os-card-grid os-grid-2">
            <?php foreach ($permissions ?? [] as $perm): ?>
                <label class="os-checkbox-label">
                    <input type="checkbox" name="permissions[]" value="<?= esc((string) $perm['id'], 'attr') ?>"
                        <?= in_array((int) $perm['id'], $grantedIds ?? [], true) ? 'checked' : '' ?>>
                    <span><strong><?= esc($perm['name']) ?></strong><br><small class="os-muted"><?= esc($perm['description'] ?? '') ?></small></span>
                </label>
            <?php endforeach; ?>
        </div>

        <div class="os-hero-cta os-mt-md">
            <button type="submit" class="os-btn os-btn-primary">Save Staff &amp; Permissions</button>
            <a href="<?= site_url('admin/staff') ?>" class="os-btn os-btn-outline">Cancel</a>
        </div>
    </form>
</section>

<?= $this->endSection() ?>
