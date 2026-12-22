<?php
/**
 * FILE: index.php
 *
 * PURPOSE:
 * Admin Reports & Analytics screen displaying daily/monthly/yearly sales,
 * category revenue breakdown, feature-by-feature section reports (Dead Stock,
 * Lost Sales, Loyalty, Services, Passports, Chatbot), and an Individual
 * Customer Master Ledger showing every customer's full activity & credits.
 *
 * LOCATION:
 * app/Views/admin/analytics/
 */
?>
<?= $this->extend('layouts/admin_layout') ?>

<?= $this->section('content') ?>

<div class="os-card-grid os-grid-4">
    <article class="os-card"><span class="os-badge os-badge-teal">Daily Sales</span><h2 class="os-mt-sm"><?= esc(format_inr($salesSummary['daily_sales'] ?? 0, false)) ?></h2></article>
    <article class="os-card"><span class="os-badge os-badge-navy">Monthly Sales</span><h2 class="os-mt-sm"><?= esc(format_inr($salesSummary['monthly_sales'] ?? 0, false)) ?></h2></article>
    <article class="os-card"><span class="os-badge os-badge-success">Yearly Revenue</span><h2 class="os-mt-sm"><?= esc(format_inr($yearlySummary['revenue'] ?? 0, false)) ?></h2><small class="os-muted"><?= esc((string) ($yearlySummary['orders'] ?? 0)) ?> orders YTD</small></article>
    <article class="os-card"><span class="os-badge os-badge-amber">Retail Stock Value</span><h2 class="os-mt-sm"><?= esc(format_inr($stockSummary['retail_valuation'] ?? 0, false)) ?></h2><small class="os-muted">Cost: <?= esc(format_inr($stockSummary['cost_valuation'] ?? 0, false)) ?></small></article>
</div>

<?= view('admin/analytics/_visual_charts', [
    'dailySeries'      => $dailySeries ?? [],
    'orderMix'         => $orderMix ?? [],
    'topProducts'      => $topProducts ?? [],
    'deadStockSummary' => $deadStockSummary ?? [],
    'showExtended'     => true,
]) ?>

<!-- Feature-by-Feature Section Reports -->
<section class="os-card os-mt-md">
    <div class="os-health-header">
        <div>
            <span class="os-badge os-badge-navy">All System Sections</span>
            <h2 class="os-mt-sm">Feature-by-Feature Operations &amp; Engagement Report</h2>
        </div>
        <a href="javascript:window.print()" class="os-btn os-btn-outline os-btn-sm os-no-print">Print Analytics Report</a>
    </div>

    <div class="os-card-grid os-grid-4 os-mt-sm">
        <div class="os-spec-pill">
            <small>WhatsApp Approval &amp; Billing</small>
            <strong><?= esc((string) ($featureSummary['awaiting_wa'] ?? 0)) ?> awaiting check</strong>
            <span class="os-muted">Completed Orders: <?= esc((string) ($salesSummary['completed_orders'] ?? 0)) ?></span>
        </div>
        <div class="os-spec-pill">
            <small>Stock Deadlock Detector</small>
            <strong><?= esc(format_inr($deadStockSummary['dead_stock_value'] ?? 0, false)) ?> blocked</strong>
            <span class="os-muted">Slow: <?= esc((string) ($deadStockSummary['slow_count'] ?? 0)) ?> &bull; Critical: <?= esc((string) ($deadStockSummary['critical_count'] ?? 0)) ?></span>
        </div>
        <div class="os-spec-pill">
            <small>Lost-Sales Recovery</small>
            <strong><?= esc((string) ($lostSalesSummary['converted_count'] ?? 0)) ?> recovered</strong>
            <span class="os-muted">Pending Follow-Ups: <?= esc((string) ($lostSalesSummary['pending_count'] ?? 0)) ?> &bull; Value: <?= esc(format_inr($lostSalesSummary['recovered_revenue'] ?? 0, false)) ?></span>
        </div>
        <div class="os-spec-pill">
            <small>Membership &amp; Loyalty Credits</small>
            <strong><?= esc((string) ($loyaltyStats['active_points'] ?? 0)) ?> pts active</strong>
            <span class="os-muted">Earned: <?= esc((string) ($loyaltyStats['total_earned'] ?? 0)) ?> &bull; Redeemed: <?= esc((string) ($loyaltyStats['total_redeemed'] ?? 0)) ?></span>
        </div>
        <div class="os-spec-pill">
            <small>Digital Style DNA &amp; Polls</small>
            <strong><?= esc((string) ($featureSummary['style_dna'] ?? 0)) ?> DNA profiles</strong>
            <span class="os-muted">Family Voting Polls: <?= esc((string) ($featureSummary['voting_links'] ?? 0)) ?></span>
        </div>
        <div class="os-spec-pill">
            <small>Frame Passports &amp; Prescriptions</small>
            <strong><?= esc((string) ($featureSummary['frame_passports'] ?? 0)) ?> Passports QR</strong>
            <span class="os-muted">Saved Rx: <?= esc((string) ($featureSummary['prescriptions'] ?? 0)) ?> &bull; Wishlists: <?= esc((string) ($featureSummary['wishlists'] ?? 0)) ?></span>
        </div>
        <div class="os-spec-pill">
            <small>Repairs &amp; Lens Care Reminders</small>
            <strong><?= esc((string) ($featureSummary['open_services'] ?? 0)) ?> open tickets</strong>
            <span class="os-muted">Total Services: <?= esc((string) ($featureSummary['service_requests'] ?? 0)) ?> &bull; Reminders: <?= esc((string) ($featureSummary['care_reminders'] ?? 0)) ?></span>
        </div>
        <div class="os-spec-pill">
            <small>Chatbot, Eye Tests &amp; Referrals</small>
            <strong><?= esc((string) ($featureSummary['chatbot_chats'] ?? 0)) ?> AI threads</strong>
            <span class="os-muted">Eye Exams: <?= esc((string) ($featureSummary['eye_appointments'] ?? 0)) ?> &bull; Referrals: <?= esc((string) ($featureSummary['referrals'] ?? 0)) ?></span>
        </div>
    </div>
</section>

<!-- Complete Individual Customer Report (Every Customer Record Shown Individually) -->
<section class="os-card os-mt-md">
    <div class="os-health-header">
        <div>
            <span class="os-badge os-badge-teal"><?= count($customerLedger ?? []) ?> Individual Records</span>
            <h2 class="os-mt-sm">Individual Customer Full Ledger (All Features &amp; Credits)</h2>
            <p class="os-muted">Single-view record per customer showing purchases, membership tier, loyalty credits, rewards, prescriptions, Style DNA, voting polls, enquiries, and repairs.</p>
        </div>
        <form action="<?= site_url('admin/analytics') ?>" method="get" class="os-inline-form os-no-print">
            <input type="search" name="customer_q" class="os-input" value="<?= esc($customerQuery ?? '') ?>" placeholder="Filter customer name, code, phone...">
            <button type="submit" class="os-btn os-btn-outline os-btn-sm">Filter</button>
        </form>
    </div>

    <?php if (empty($customerLedger)): ?>
        <p class="os-muted os-mt-sm">No matching customer records found.</p>
    <?php else: ?>
        <div style="overflow-x: auto;">
            <table class="os-table os-mt-sm">
                <thead>
                    <tr>
                        <th>Customer</th>
                        <th>Membership &amp; Tier</th>
                        <th>Loyalty Credits</th>
                        <th>Rewards</th>
                        <th>Orders &amp; Spend</th>
                        <th>Rx / Wishlist</th>
                        <th>Style DNA / Polls / QR</th>
                        <th>Enquiries / Repairs</th>
                        <th class="os-no-print">Record</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($customerLedger as $row): ?>
                        <tr>
                            <td>
                                <strong><?= esc($row['full_name']) ?></strong><br>
                                <small class="os-muted"><code><?= esc($row['customer_code']) ?></code> &bull; <?= esc($row['phone'] ?: $row['email']) ?></small>
                            </td>
                            <td>
                                <strong><?= esc($row['tier_name'] ?? 'Silver') ?></strong><br>
                                <small class="os-muted"><?= esc($row['membership_number'] ?? 'Pending') ?></small>
                            </td>
                            <td>
                                <strong><?= esc((string) ($row['points_balance'] ?? 0)) ?> pts</strong> balance<br>
                                <small class="os-muted">+<?= esc((string) ($row['lifetime_points'] ?? 0)) ?> earned &bull; -<?= esc((string) ($row['points_redeemed'] ?? 0)) ?> used</small>
                            </td>
                            <td>
                                <small>Birthday Claims: <strong><?= esc((string) ($row['birthday_claims'] ?? 0)) ?></strong></small><br>
                                <small>Referrals Sent: <strong><?= esc((string) ($row['referrals_count'] ?? 0)) ?></strong></small>
                            </td>
                            <td>
                                <strong><?= esc(format_inr($row['total_spend'] ?? 0, false)) ?></strong><br>
                                <small class="os-muted"><?= esc((string) ($row['orders_count'] ?? 0)) ?> orders (<?= esc((string) ($row['paid_orders'] ?? 0)) ?> paid, <?= esc((string) ($row['awaiting_orders'] ?? 0)) ?> pending)</small>
                            </td>
                            <td>
                                <small>Rx: <strong><?= esc((string) ($row['prescriptions_count'] ?? 0)) ?></strong></small><br>
                                <small>Saved: <strong><?= esc((string) ($row['wishlist_count'] ?? 0)) ?></strong></small>
                            </td>
                            <td>
                                <small>DNA: <strong><?= ((int) ($row['style_dna_count'] ?? 0)) > 0 ? 'Set' : '—' ?></strong> &bull; Polls: <strong><?= esc((string) ($row['voting_polls_count'] ?? 0)) ?></strong></small><br>
                                <small>Passports: <strong><?= esc((string) ($row['passports_count'] ?? 0)) ?></strong></small>
                            </td>
                            <td>
                                <small>Enquiries: <strong><?= esc((string) ($row['enquiries_count'] ?? 0)) ?></strong></small><br>
                                <small>Repairs: <strong><?= esc((string) ($row['service_count'] ?? 0)) ?></strong></small>
                            </td>
                            <td class="os-no-print">
                                <a href="<?= site_url('admin/customers/' . $row['id']) ?>" class="os-btn os-btn-outline os-btn-sm">Inspect</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<div class="os-card-grid os-grid-2 os-mt-md">
    <section class="os-card">
        <h3>Revenue by Optical Category</h3>
        <?php if (empty($categorySales)): ?>
            <p class="os-muted os-mt-sm">No completed category sales recorded yet.</p>
        <?php else: ?>
            <?php
                $maxCat = 1.0;
                foreach ($categorySales as $cs) {
                    $maxCat = max($maxCat, (float) $cs['revenue']);
                }
            ?>
            <div class="os-form os-mt-sm">
                <?php foreach ($categorySales as $cs): ?>
                    <?php $w = (int) round(((float) $cs['revenue'] / $maxCat) * 100); ?>
                    <div>
                        <div class="os-form-row-between">
                            <strong><?= esc($cs['category_name']) ?> (<?= esc((string) $cs['units']) ?> units)</strong>
                            <span><?= esc(format_inr($cs['revenue'], false)) ?></span>
                        </div>
                        <div class="os-bar-track os-mt-sm"><div class="os-bar-fill" style="width: <?= esc((string) $w, 'attr') ?>%;"></div></div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <section class="os-card">
        <h3>Customer Growth &amp; Loyalty Totals</h3>
        <table class="os-table os-mt-sm">
            <tbody>
                <tr><th>Total Customers</th><td><?= esc((string) ($customerStats['total_customers'] ?? 0)) ?></td></tr>
                <tr><th>New Customers (Last 30 Days)</th><td><?= esc((string) ($customerStats['new_customers_30d'] ?? 0)) ?></td></tr>
                <tr><th>Active Memberships</th><td><?= esc((string) ($loyaltyStats['total_members'] ?? 0)) ?></td></tr>
                <tr><th>Active Points Wallet Total</th><td><?= esc((string) ($loyaltyStats['active_points'] ?? 0)) ?> pts</td></tr>
                <tr><th>Total Points Earned</th><td><?= esc((string) ($loyaltyStats['total_earned'] ?? 0)) ?> pts</td></tr>
                <tr><th>Total Points Redeemed</th><td><?= esc((string) ($loyaltyStats['total_redeemed'] ?? 0)) ?> pts</td></tr>
            </tbody>
        </table>
    </section>
</div>

<div class="os-card-grid os-grid-2 os-mt-md">
    <section class="os-card">
        <h3>Product Movement Summary</h3>
        <table class="os-table os-mt-sm">
            <thead><tr><th>SKU</th><th>Product</th><th>Units Sold</th><th>Stock Left</th></tr></thead>
            <tbody>
                <?php foreach ($topProducts ?? [] as $tp): ?>
                    <tr>
                        <td><code><?= esc($tp['sku']) ?></code></td>
                        <td><?= esc($tp['name']) ?></td>
                        <td><strong><?= esc((string) $tp['units_sold']) ?></strong></td>
                        <td><?= esc((string) $tp['stock_qty']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </section>

    <section class="os-card">
        <h3>Staff Sales Report</h3>
        <table class="os-table os-mt-sm">
            <thead><tr><th>Staff</th><th>Designation</th><th>Orders</th><th>Revenue</th></tr></thead>
            <tbody>
                <?php foreach ($staffPerf ?? [] as $st): ?>
                    <tr>
                        <td><strong><?= esc($st['full_name']) ?></strong></td>
                        <td><?= esc($st['designation']) ?></td>
                        <td><?= esc((string) $st['orders_handled']) ?></td>
                        <td><?= esc(format_inr($st['sales_total'], false)) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </section>
</div>

<?= $this->endSection() ?>
