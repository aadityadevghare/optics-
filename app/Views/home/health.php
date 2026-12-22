<?php
/**
 * FILE: health.php
 *
 * PURPOSE:
 * Displays Phase 1 environment, storage, CodeIgniter 4, and MySQL connectivity
 * status without exposing credentials or stack traces.
 *
 * LOCATION:
 * app/Views/home/
 */
?>
<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>

<section class="os-section">
    <div class="os-container os-narrow">
        <div class="os-health-header">
            <div>
                <span class="os-eyebrow">System Diagnostics</span>
                <h1>Optical Stop System Health</h1>
            </div>
            <span class="os-badge <?= ! empty($allPassed) ? 'os-badge-success' : 'os-badge-amber' ?>">
                <?= ! empty($allPassed) ? 'All Core Checks Passed' : 'Attention Needed' ?>
            </span>
        </div>

        <div class="os-card os-mt-md">
            <table class="os-table">
                <thead>
                    <tr>
                        <th>Component</th>
                        <th>Status</th>
                        <th>Details</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($checks as $check): ?>
                        <tr>
                            <td><strong><?= esc($check['label']) ?></strong></td>
                            <td>
                                <span class="os-badge <?= $check['ok'] ? 'os-badge-success' : 'os-badge-danger' ?>">
                                    <?= esc($check['status']) ?>
                                </span>
                            </td>
                            <td><?= esc($check['detail']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div class="os-card os-mt-md">
            <h3>Environment &amp; Database Notes</h3>
            <p class="os-muted">
                If the MySQL check reports a connection failure, confirm XAMPP MySQL is running on
                <code>127.0.0.1:3306</code> and that schema <code>optical_stop_db</code> exists.
                No credentials or raw server traces are ever printed on this page.
            </p>
            <div class="os-mt-sm">
                <a href="<?= site_url('/') ?>" class="os-btn os-btn-outline">Return to Home</a>
            </div>
        </div>
    </div>
</section>

<?= $this->endSection() ?>
