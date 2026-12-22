<?php
/**
 * FILE: admin_layout.php
 *
 * PURPOSE:
 * Dedicated layout for the Admin / Owner Panel providing structured sidebar
 * navigation across catalog, inventory, barcodes, Stock Deadlock Detector,
 * Lost-Sales Recovery, billing, staff, analytics, and chatbot FAQ management.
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
    <title><?= esc($pageTitle ?? 'Admin Panel — OptiVista') ?></title>
    <meta name="author" content="AADITYA DEVGHARE, SONAL TRIPATHI">
    <meta name="ideation" content="DRISHYA SOLUTION">
    <meta name="robots" content="noindex, nofollow">
    <link rel="icon" type="image/svg+xml" href="<?= base_url('assets/images/optivista-icon.svg') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/main.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/admin.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/dashboard.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/responsive.css') ?>">
</head>
<body class="os-body os-panel-body os-admin-panel">

    <div class="os-panel-shell">
        <aside class="os-sidebar os-sidebar-admin" aria-label="Admin Navigation">
            <div class="os-sidebar-brand">
                <a href="<?= site_url('/') ?>" class="os-brand os-brand-light">
                    <?= view('components/_optivista_logo', ['logoTheme' => 'dark', 'logoMode' => 'badge', 'logoSub' => 'Owner & Admin', 'logoUid' => 'admlay']) ?>
                </a>
            </div>

            <nav class="os-sidebar-nav">
                <span class="os-nav-section-label">Executive</span>
                <a href="<?= site_url('admin/dashboard') ?>" class="os-sidebar-link <?= ($activeRoute ?? '') === 'admin/dashboard' ? 'is-active' : '' ?>">Owner Dashboard</a>
                <a href="<?= site_url('admin/analytics') ?>" class="os-sidebar-link <?= str_starts_with($activeRoute ?? '', 'admin/analytics') ? 'is-active' : '' ?>">Reports &amp; Analytics</a>

                <span class="os-nav-section-label">Catalog &amp; Stock</span>
                <a href="<?= site_url('admin/products') ?>" class="os-sidebar-link <?= str_starts_with($activeRoute ?? '', 'admin/products') ? 'is-active' : '' ?>">Products &amp; Brands</a>
                <a href="<?= site_url('admin/inventory') ?>" class="os-sidebar-link <?= str_starts_with($activeRoute ?? '', 'admin/inventory') ? 'is-active' : '' ?>">Inventory &amp; Purchases</a>
                <a href="<?= site_url('admin/barcodes') ?>" class="os-sidebar-link <?= str_starts_with($activeRoute ?? '', 'admin/barcodes') ? 'is-active' : '' ?>">Barcode Management</a>
                <a href="<?= site_url('admin/dead-stock') ?>" class="os-sidebar-link <?= str_starts_with($activeRoute ?? '', 'admin/dead-stock') ? 'is-active' : '' ?>">Stock Deadlock Detector</a>

                <span class="os-nav-section-label">Revenue &amp; CRM</span>
                <a href="<?= site_url('admin/billing') ?>" class="os-sidebar-link <?= str_starts_with($activeRoute ?? '', 'admin/billing') ? 'is-active' : '' ?>">Billing &amp; Invoices</a>
                <a href="<?= site_url('admin/lost-sales') ?>" class="os-sidebar-link <?= str_starts_with($activeRoute ?? '', 'admin/lost-sales') ? 'is-active' : '' ?>">Lost-Sales &amp; Retention</a>
                <a href="<?= site_url('admin/customers') ?>" class="os-sidebar-link <?= str_starts_with($activeRoute ?? '', 'admin/customers') ? 'is-active' : '' ?>">Customers CRM</a>
                <a href="<?= site_url('admin/membership') ?>" class="os-sidebar-link <?= str_starts_with($activeRoute ?? '', 'admin/membership') ? 'is-active' : '' ?>">Membership &amp; Offers</a>

                <span class="os-nav-section-label">Operations &amp; AI</span>
                <a href="<?= site_url('admin/staff') ?>" class="os-sidebar-link <?= str_starts_with($activeRoute ?? '', 'admin/staff') ? 'is-active' : '' ?>">Staff, Perms &amp; Repairs</a>
                <a href="<?= site_url('admin/hrms') ?>" class="os-sidebar-link <?= str_starts_with($activeRoute ?? '', 'admin/hrms') ? 'is-active' : '' ?>">HRMS, Targets &amp; Payroll</a>
                <a href="<?= site_url('admin/notifications') ?>" class="os-sidebar-link <?= str_starts_with($activeRoute ?? '', 'admin/notifications') ? 'is-active' : '' ?>">Notification Center</a>
                <a href="<?= site_url('admin/chatbot') ?>" class="os-sidebar-link <?= str_starts_with($activeRoute ?? '', 'admin/chatbot') ? 'is-active' : '' ?>">AI Chatbot Knowledge</a>
                <a href="<?= site_url('admin/trash') ?>" class="os-sidebar-link <?= str_starts_with($activeRoute ?? '', 'admin/trash') ? 'is-active' : '' ?>">Trash &amp; Revoked Bin</a>
            </nav>

            <div class="os-sidebar-footer">
                <a href="<?= site_url('/') ?>" class="os-btn os-btn-outline-light os-btn-block">View Storefront</a>
                <form action="<?= site_url('logout') ?>" method="post" class="os-mt-sm">
                    <?= csrf_field() ?>
                    <button type="submit" class="os-btn os-btn-primary os-btn-block">Sign Out</button>
                </form>
            </div>
        </aside>

        <div class="os-panel-main">
            <header class="os-panel-topbar">
                <div>
                    <h1 class="os-topbar-title"><?= esc($panelHeading ?? 'Admin Management Console') ?></h1>
                </div>
                <div class="os-topbar-meta">
                    <span class="os-badge os-badge-navy">Owner / Admin</span>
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
