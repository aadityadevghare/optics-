<?php
/**
 * FILE: customer_layout.php
 *
 * PURPOSE:
 * Dedicated layout for the Customer Panel (authenticated customer dashboard,
 * orders, prescriptions, wishlist, membership wallet, Family Frame Voting,
 * Personal Style DNA, and repair tracking).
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
    <title><?= esc($pageTitle ?? 'Customer Panel — OptiVista') ?></title>
    <meta name="author" content="AADITYA DEVGHARE, SONAL TRIPATHI">
    <meta name="ideation" content="DRISHYA SOLUTION">
    <meta name="robots" content="noindex, nofollow">
    <link rel="icon" type="image/svg+xml" href="<?= base_url('assets/images/optivista-icon.svg') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/main.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/customer.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/dashboard.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/responsive.css') ?>">
</head>
<body class="os-body os-panel-body os-customer-panel">

    <div class="os-panel-shell">
        <aside class="os-sidebar os-sidebar-customer" aria-label="Customer Navigation">
            <div class="os-sidebar-brand">
                <a href="<?= site_url('/') ?>" class="os-brand">
                    <?= view('components/_optivista_logo', ['logoTheme' => 'light', 'logoMode' => 'badge', 'logoSub' => 'Customer Account', 'logoUid' => 'custlay']) ?>
                </a>
            </div>

            <nav class="os-sidebar-nav">
                <span class="os-nav-section-label">Overview</span>
                <a href="<?= site_url('customer/dashboard') ?>" class="os-sidebar-link <?= ($activeRoute ?? '') === 'customer/dashboard' ? 'is-active' : '' ?>">Dashboard</a>
                <a href="<?= site_url('customer/profile') ?>" class="os-sidebar-link <?= ($activeRoute ?? '') === 'customer/profile' ? 'is-active' : '' ?>">My Profile &amp; Security</a>

                <span class="os-nav-section-label">Shopping &amp; Care</span>
                <a href="<?= site_url('shop') ?>" class="os-sidebar-link">Browse Eyewear</a>
                <a href="<?= site_url('customer/cart') ?>" class="os-sidebar-link <?= str_starts_with($activeRoute ?? '', 'customer/cart') || ($activeRoute ?? '') === 'customer/checkout' ? 'is-active' : '' ?>">Shopping Cart</a>
                <a href="<?= site_url('customer/orders') ?>" class="os-sidebar-link <?= str_starts_with($activeRoute ?? '', 'customer/orders') || str_starts_with($activeRoute ?? '', 'customer/invoices') ? 'is-active' : '' ?>">My Orders &amp; Invoices</a>
                <a href="<?= site_url('customer/prescriptions') ?>" class="os-sidebar-link <?= str_starts_with($activeRoute ?? '', 'customer/prescriptions') ? 'is-active' : '' ?>">My Prescriptions</a>
                <a href="<?= site_url('customer/wishlist') ?>" class="os-sidebar-link <?= str_starts_with($activeRoute ?? '', 'customer/wishlist') ? 'is-active' : '' ?>">Wishlist &amp; Saved</a>
                <a href="<?= site_url('customer/services') ?>" class="os-sidebar-link <?= str_starts_with($activeRoute ?? '', 'customer/services') ? 'is-active' : '' ?>">Repairs, Warranty &amp; Care</a>

                <span class="os-nav-section-label">Loyalty &amp; Style</span>
                <a href="<?= site_url('customer/membership') ?>" class="os-sidebar-link <?= str_starts_with($activeRoute ?? '', 'customer/membership') ? 'is-active' : '' ?>">Membership &amp; Offers</a>
                <a href="<?= site_url('customer/loyalty') ?>" class="os-sidebar-link <?= str_starts_with($activeRoute ?? '', 'customer/loyalty') ? 'is-active' : '' ?>">Loyalty Points Wallet</a>
                <a href="<?= site_url('customer/frame-voting') ?>" class="os-sidebar-link <?= str_starts_with($activeRoute ?? '', 'customer/frame-voting') ? 'is-active' : '' ?>">Family Frame Voting</a>
                <a href="<?= site_url('customer/style-dna') ?>" class="os-sidebar-link <?= str_starts_with($activeRoute ?? '', 'customer/style-dna') ? 'is-active' : '' ?>">Personal Style DNA</a>
            </nav>

            <div class="os-sidebar-footer">
                <a href="<?= site_url('/') ?>" class="os-btn os-btn-outline os-btn-block">Back to Storefront</a>
                <form action="<?= site_url('logout') ?>" method="post" class="os-mt-sm">
                    <?= csrf_field() ?>
                    <button type="submit" class="os-btn os-btn-primary os-btn-block">Sign Out</button>
                </form>
            </div>
        </aside>

        <div class="os-panel-main">
            <header class="os-panel-topbar">
                <div>
                    <h1 class="os-topbar-title"><?= esc($panelHeading ?? 'Customer Portal') ?></h1>
                </div>
                <div class="os-topbar-meta">
                    <span class="os-badge os-badge-teal">Customer Panel</span>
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
