<?php
/**
 * FILE: staff_layout.php
 *
 * PURPOSE:
 * Dedicated layout for the Staff Panel optimized for fast in-store workflows:
 * barcode lookup, customer search/registration, POS billing, enquiry logging,
 * follow-up tasks, and repair updates.
 *
 * LOCATION:
 * app/Views/layouts/
 */
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($pageTitle ?? 'Staff Operations — OptiVista') ?></title>
    <meta name="author" content="AADITYA DEVGHARE, SONAL TRIPATHI">
    <meta name="ideation" content="DRISHYA SOLUTION">
    <meta name="robots" content="noindex, nofollow">
    <link rel="icon" type="image/svg+xml" href="<?= base_url('assets/images/optivista-icon.svg') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/main.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/staff.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/dashboard.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/responsive.css') ?>">
</head>
<body class="os-body os-panel-body os-staff-panel">

    <div class="os-panel-shell">
        <aside class="os-sidebar os-sidebar-staff" aria-label="Staff Navigation">
            <div class="os-sidebar-brand">
                <a href="<?= site_url('/') ?>" class="os-brand">
                    <?= view('components/_optivista_logo', ['logoTheme' => 'light', 'logoMode' => 'badge', 'logoSub' => 'Staff Desk', 'logoUid' => 'stflay']) ?>
                </a>
            </div>

            <?php $perms = (array) (session()->get('user_permissions') ?? []); ?>
            <nav class="os-sidebar-nav">
                <span class="os-nav-section-label">Daily Counter</span>
                <?php if (in_array('staff.dashboard', $perms, true)): ?>
                    <a href="<?= site_url('staff/dashboard') ?>" class="os-sidebar-link <?= ($activeRoute ?? '') === 'staff/dashboard' ? 'is-active' : '' ?>">Staff Dashboard</a>
                    <a href="<?= site_url('staff/hrms') ?>" class="os-sidebar-link <?= str_starts_with($activeRoute ?? '', 'staff/hrms') ? 'is-active' : '' ?>">My Targets, Perks &amp; Pay</a>
                <?php endif; ?>
                <?php if (in_array('staff.barcode', $perms, true)): ?>
                    <a href="<?= site_url('staff/barcode') ?>" class="os-sidebar-link <?= str_starts_with($activeRoute ?? '', 'staff/barcode') ? 'is-active' : '' ?>">Barcode Lookup</a>
                <?php endif; ?>
                <?php if (in_array('staff.sales', $perms, true)): ?>
                    <a href="<?= site_url('staff/sales') ?>" class="os-sidebar-link <?= str_starts_with($activeRoute ?? '', 'staff/sales') ? 'is-active' : '' ?>">Sales &amp; Billing</a>
                <?php endif; ?>

                <span class="os-nav-section-label">Customers &amp; Care</span>
                <?php if (in_array('staff.customers', $perms, true)): ?>
                    <a href="<?= site_url('staff/customers') ?>" class="os-sidebar-link <?= str_starts_with($activeRoute ?? '', 'staff/customers') ? 'is-active' : '' ?>">Customer Search &amp; Reg</a>
                <?php endif; ?>
                <?php if (in_array('staff.enquiries', $perms, true)): ?>
                    <a href="<?= site_url('staff/enquiries') ?>" class="os-sidebar-link <?= str_starts_with($activeRoute ?? '', 'staff/enquiries') ? 'is-active' : '' ?>">Enquiries &amp; Follow-ups</a>
                <?php endif; ?>
                <?php if (in_array('staff.services', $perms, true)): ?>
                    <a href="<?= site_url('staff/services') ?>" class="os-sidebar-link <?= str_starts_with($activeRoute ?? '', 'staff/services') ? 'is-active' : '' ?>">Repairs, Warranty &amp; Care</a>
                <?php endif; ?>
            </nav>

            <div class="os-sidebar-footer">
                <a href="<?= site_url('/') ?>" class="os-btn os-btn-outline os-btn-block">Storefront</a>
                <form action="<?= site_url('logout') ?>" method="post" class="os-mt-sm">
                    <?= csrf_field() ?>
                    <button type="submit" class="os-btn os-btn-primary os-btn-block">Sign Out</button>
                </form>
            </div>
        </aside>

        <div class="os-panel-main">
            <header class="os-panel-topbar">
                <div>
                    <h1 class="os-topbar-title"><?= esc($panelHeading ?? 'Staff Operations Desk') ?></h1>
                </div>
                <div class="os-topbar-meta">
                    <span class="os-badge os-badge-amber">Store Staff</span>
                    <?php if (! empty($currentUser)): ?>
                        <span class="os-user-pill"><?= esc($currentUser['name']) ?></span>
                    <?php endif; ?>
                </div>
            </header>

            <main class="os-panel-content">
                <?= $this->include('layouts/_flash') ?>
                <?= $this->renderSection('content') ?>
            </main>
        </div>
    </div>

</body>
</html>
