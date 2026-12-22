<?php
/**
 * FILE: index.php
 *
 * PURPOSE:
 * Staff Operations Dashboard displaying personal sales KPIs, assigned tasks,
 * pending follow-up queue, due lens-care reminders, and granted permissions.
 *
 * LOCATION:
 * app/Views/staff/dashboard/
 */
?>
<?= $this->extend('layouts/staff_layout') ?>

<?= $this->section('content') ?>

<div class="os-card-grid os-grid-4">
    <article class="os-card">
        <span class="os-badge os-badge-amber">Staff Profile</span>
        <h2 class="os-mt-sm"><?= esc($staffProfile['staff_code'] ?? '') ?></h2>
        <p class="os-muted"><?= esc($staffProfile['full_name'] ?? '') ?> &bull; <?= esc($staffProfile['designation'] ?? '') ?></p>
    </article>

    <article class="os-card">
        <span class="os-badge os-badge-teal">My Counter Sales</span>
        <h2 class="os-mt-sm"><?= esc(format_inr($salesSummary['total_sales'] ?? 0, false)) ?></h2>
        <p class="os-muted">Today: <?= esc(format_inr($salesSummary['today_sales'] ?? 0, false)) ?> &bull; Bills: <?= esc((string) ($salesSummary['total_bills'] ?? 0)) ?></p>
    </article>

    <article class="os-card">
        <span class="os-badge os-badge-navy">Assigned Tasks</span>
        <h2 class="os-mt-sm"><?= esc((string) count($tasks ?? [])) ?></h2>
        <p class="os-muted">Counter &amp; shelf tasks assigned to you</p>
    </article>

    <article class="os-card">
        <span class="os-badge os-badge-danger">Pending Follow-Ups</span>
        <h2 class="os-mt-sm"><?= esc((string) count($pendingFollowups ?? [])) ?></h2>
        <p class="os-muted">Walk-in enquiries awaiting follow-up</p>
    </article>
</div>

<div class="os-card-grid os-grid-2 os-mt-md">
    <!-- Assigned Tasks -->
    <section class="os-card">
        <h3>My Assigned Tasks</h3>
        <?php if (empty($tasks)): ?>
            <p class="os-muted os-mt-sm">No tasks assigned right now.</p>
        <?php else: ?>
            <div class="os-form os-mt-sm">
                <?php foreach ($tasks as $task): ?>
                    <div class="os-spec-pill">
                        <div class="os-health-header">
                            <strong><?= esc($task['title']) ?></strong>
                            <span class="os-badge <?= $task['status'] === 'completed' ? 'os-badge-success' : 'os-badge-amber' ?>"><?= esc(ucwords(str_replace('_', ' ', (string) $task['status']))) ?></span>
                        </div>
                        <small class="os-muted"><?= esc($task['description'] ?? '') ?> (Due: <?= esc($task['due_date'] ?: 'Today') ?>)</small>
                        <form action="<?= site_url('staff/tasks/update/' . $task['id']) ?>" method="post" class="os-inline-form os-mt-sm">
                            <?= csrf_field() ?>
                            <select name="status" class="os-input">
                                <option value="pending" <?= $task['status'] === 'pending' ? 'selected' : '' ?>>Pending</option>
                                <option value="in_progress" <?= $task['status'] === 'in_progress' ? 'selected' : '' ?>>In Progress</option>
                                <option value="completed" <?= $task['status'] === 'completed' ? 'selected' : '' ?>>Completed</option>
                            </select>
                            <button type="submit" class="os-btn os-btn-outline os-btn-sm">Update</button>
                        </form>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <!-- Quick Counter Shortcuts & Permissions -->
    <section class="os-card os-form">
        <h3>Quick Floor Actions</h3>
        <div class="os-hero-cta">
            <a href="<?= site_url('staff/barcode') ?>" class="os-btn os-btn-primary os-btn-sm">Barcode Lookup</a>
            <a href="<?= site_url('staff/sales') ?>" class="os-btn os-btn-outline os-btn-sm">New Counter Bill</a>
            <a href="<?= site_url('staff/customers') ?>" class="os-btn os-btn-outline os-btn-sm">Register Walk-In</a>
            <a href="<?= site_url('staff/enquiries') ?>" class="os-btn os-btn-outline os-btn-sm">Log Enquiry</a>
        </div>

        <h4 class="os-mt-sm">Permitted Modules</h4>
        <ul class="os-status-checklist">
            <?php foreach ($assignedPermissions ?? [] as $perm): ?>
                <li class="is-done"><strong><?= esc($perm['name']) ?></strong> &mdash; <small class="os-muted"><?= esc($perm['slug']) ?></small></li>
            <?php endforeach; ?>
        </ul>
    </section>
</div>

<?= $this->endSection() ?>
