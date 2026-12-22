<?php
/**
 * FILE: index.php
 *
 * PURPOSE:
 * Personalized Customer Dashboard displaying welcome context, Digital
 * Membership Card status, loyalty points, recent/pending orders, active
 * offers, birthday rewards, recommended frames, and lens-care reminders.
 *
 * LOCATION:
 * app/Views/customer/dashboard/
 */
?>
<?= $this->extend('layouts/customer_layout') ?>

<?= $this->section('content') ?>

<div class="os-card os-membership-banner">
    <div>
        <span class="os-badge os-badge-teal"><?= esc($membership['tier_name'] ?? 'Silver Member') ?></span>
        <h2 class="os-mt-sm">Welcome back, <?= esc($customer['full_name'] ?? '') ?>!</h2>
        <p class="os-muted">
            Customer Code: <strong><?= esc($customer['customer_code'] ?? '') ?></strong> &bull;
            Membership ID: <strong><?= esc($membership['membership_number'] ?? '') ?></strong> &bull;
            Member Discount: <strong><?= esc((string) ($membership['member_discount_percent'] ?? 0)) ?>% OFF</strong>
        </p>
    </div>
    <div class="os-hero-cta">
        <a href="<?= site_url('shop') ?>" class="os-btn os-btn-primary os-btn-sm">Shop Frames</a>
        <a href="<?= site_url('customer/cart') ?>" class="os-btn os-btn-outline os-btn-sm">Cart (<?= esc((string) ($cartCount ?? 0)) ?>)</a>
        <a href="<?= site_url('customer/wishlist') ?>" class="os-btn os-btn-outline os-btn-sm">Wishlist (<?= esc((string) ($wishlistCount ?? 0)) ?>)</a>
    </div>
</div>

<!-- KPI Summary Cards -->
<div class="os-card-grid os-grid-4 os-mt-md">
    <article class="os-card">
        <span class="os-badge os-badge-teal">Loyalty Wallet</span>
        <h2 class="os-mt-sm"><?= esc((string) ($membership['points_balance'] ?? 0)) ?> pts</h2>
        <p class="os-muted">Lifetime: <?= esc((string) ($membership['lifetime_points'] ?? 0)) ?> pts</p>
        <a href="<?= site_url('customer/loyalty') ?>" class="os-btn os-btn-outline os-btn-sm os-mt-sm">View Wallet</a>
    </article>

    <article class="os-card">
        <span class="os-badge os-badge-navy">Recent Orders</span>
        <h2 class="os-mt-sm"><?= esc((string) count($recentOrders ?? [])) ?></h2>
        <p class="os-muted">Pending / Active: <strong><?= esc((string) count($pendingOrders ?? [])) ?></strong></p>
        <a href="<?= site_url('customer/orders') ?>" class="os-btn os-btn-outline os-btn-sm os-mt-sm">Order History</a>
    </article>

    <article class="os-card">
        <span class="os-badge <?= ! empty($birthdayReward['eligible']) ? 'os-badge-success' : 'os-badge-amber' ?>">Birthday Reward</span>
        <h2 class="os-mt-sm"><?= esc((string) ($birthdayReward['bonus_points'] ?? 0)) ?> pts</h2>
        <p class="os-muted"><?= esc($birthdayReward['message'] ?? '') ?></p>
        <?php if (! empty($birthdayReward['eligible'])): ?>
            <form action="<?= site_url('customer/membership/claim-birthday') ?>" method="post" class="os-mt-sm">
                <?= csrf_field() ?>
                <button type="submit" class="os-btn os-btn-primary os-btn-sm">Claim Birthday Points</button>
            </form>
        <?php endif; ?>
    </article>

    <article class="os-card">
        <span class="os-badge os-badge-amber">Lens Care</span>
        <h2 class="os-mt-sm"><?= esc((string) count($reminders ?? [])) ?></h2>
        <p class="os-muted">Upcoming lens &amp; frame care reminders</p>
        <a href="<?= site_url('customer/services') ?>" class="os-btn os-btn-outline os-btn-sm os-mt-sm">Care &amp; Repairs</a>
    </article>
</div>

<div class="os-card-grid os-grid-2 os-mt-md">
    <!-- Recent & Pending Orders -->
    <section class="os-card">
        <div class="os-health-header">
            <h3>Recent Purchases</h3>
            <a href="<?= site_url('customer/orders') ?>">View All</a>
        </div>
        <?php if (empty($recentOrders)): ?>
            <p class="os-muted os-mt-sm">You have not placed an order yet. <a href="<?= site_url('shop') ?>">Explore frames</a>.</p>
        <?php else: ?>
            <table class="os-table os-mt-sm">
                <thead>
                    <tr>
                        <th>Order #</th>
                        <th>Status</th>
                        <th>Total</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recentOrders as $ord): ?>
                        <tr>
                            <td><strong><?= esc($ord['order_number']) ?></strong></td>
                            <td><span class="os-badge os-badge-teal"><?= esc(ucfirst((string) $ord['order_status'])) ?></span></td>
                            <td><?= esc(format_inr($ord['grand_total'], false)) ?></td>
                            <td><a href="<?= site_url('customer/orders/' . $ord['order_number']) ?>">Track</a></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </section>

    <!-- Upcoming Lens Care & Notifications -->
    <section class="os-card">
        <div class="os-health-header">
            <h3>Upcoming Lens Care Reminders</h3>
            <a href="<?= site_url('customer/services') ?>">Care &amp; Alerts</a>
        </div>
        <?php if (empty($reminders)): ?>
            <p class="os-muted os-mt-sm">No care reminders scheduled yet. Reminders auto-schedule after purchases.</p>
        <?php else: ?>
            <ul class="os-status-checklist os-mt-sm">
                <?php foreach ($reminders as $rem): ?>
                    <li class="is-next">
                        <strong><?= esc($rem['title']) ?></strong> &mdash; Due <?= esc($rem['due_date']) ?><br>
                        <small class="os-muted"><?= esc($rem['message']) ?></small>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>
</div>

<!-- Active Membership Offers -->
<section class="os-card os-mt-md">
    <h3>Active Member Tier Benefits</h3>
    <div class="os-card-grid os-grid-3 os-mt-sm">
        <?php foreach ($activeOffers ?? [] as $offer): ?>
            <div class="os-spec-pill">
                <small><?= esc($offer['tier_name']) ?> (<?= esc((string) $offer['min_lifetime_points']) ?>+ pts)</small>
                <strong><?= esc((string) $offer['member_discount_percent']) ?>% Member Discount &bull; <?= esc((string) $offer['points_per_100_inr']) ?> pts/₹100</strong>
            </div>
        <?php endforeach; ?>
    </div>
</section>

<!-- Recommended Frames -->
<?php if (! empty($recommended)): ?>
<section class="os-mt-md">
    <div class="os-health-header">
        <h3>Recommended Frames for You</h3>
        <a href="<?= site_url('shop') ?>">Browse Full Store</a>
    </div>
    <div class="os-card-grid os-grid-4 os-mt-sm">
        <?php foreach ($recommended as $product): ?>
            <?= view('customer/products/_product_card', ['product' => $product]) ?>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>

<?= $this->endSection() ?>
