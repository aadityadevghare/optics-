<?php
/**
 * FILE: index.php
 *
 * PURPOSE:
 * Intelligent Owner Dashboard showing live revenue, daily/monthly sales,
 * customer growth, inventory status, best-selling & slow-moving frames,
 * loyalty statistics, staff performance, and security audit logs.
 *
 * LOCATION:
 * app/Views/admin/dashboard/
 */
?>
<?= $this->extend('layouts/admin_layout') ?>

<?= $this->section('content') ?>

<!-- Phase 7 Automated Business Intelligence Alerts -->
<div class="os-card-grid os-grid-2">
    <div class="os-alert os-alert-warning">
        <span class="os-alert-badge">DEADLOCK</span>
        <p class="os-alert-text">
            <strong><?= esc(format_inr($deadlockAnalysis['blocked_over_120_value'] ?? 0, false)) ?></strong> worth of inventory has remained unsold for more than 120 days.
            <a href="<?= site_url('admin/dead-stock') ?>">Review Deadlock Detector &rarr;</a>
        </p>
    </div>
    <div class="os-alert os-alert-info">
        <span class="os-alert-badge">FOLLOW-UPS</span>
        <p class="os-alert-text">
            <strong><?= esc((string) ($lostSalesSummary['pending_count'] ?? 0)) ?> customer enquiries</strong> are pending follow-up.
            <a href="<?= site_url('admin/lost-sales') ?>">Open Lost-Sales Recovery &rarr;</a>
        </p>
    </div>
</div>

<!-- Top Executive KPI Grid -->
<div class="os-card-grid os-grid-4">
    <article class="os-card">
        <span class="os-badge os-badge-teal">Total Revenue</span>
        <h2 class="os-mt-sm"><?= esc(format_inr($salesSummary['total_revenue'] ?? 0, false)) ?></h2>
        <p class="os-muted">Today: <?= esc(format_inr($salesSummary['daily_sales'] ?? 0, false)) ?> &bull; Month: <?= esc(format_inr($salesSummary['monthly_sales'] ?? 0, false)) ?></p>
    </article>

    <article class="os-card">
        <span class="os-badge os-badge-navy">Orders</span>
        <h2 class="os-mt-sm"><?= esc((string) ($salesSummary['total_orders'] ?? 0)) ?></h2>
        <p class="os-muted">Pending: <strong><?= esc((string) ($salesSummary['pending_orders'] ?? 0)) ?></strong> &bull; Completed: <strong><?= esc((string) ($salesSummary['completed_orders'] ?? 0)) ?></strong></p>
    </article>

    <article class="os-card">
        <span class="os-badge os-badge-amber">Inventory Health</span>
        <h2 class="os-mt-sm"><?= esc((string) ($stockSummary['total_units'] ?? 0)) ?> units</h2>
        <p class="os-muted"><?= esc((string) ($stockSummary['total_products'] ?? 0)) ?> SKUs &bull; Low: <strong><?= esc((string) ($stockSummary['low_stock_count'] ?? 0)) ?></strong> &bull; Out: <strong><?= esc((string) ($stockSummary['out_of_stock_count'] ?? 0)) ?></strong></p>
    </article>

    <article class="os-card">
        <span class="os-badge os-badge-success">Customers &amp; Loyalty</span>
        <h2 class="os-mt-sm"><?= esc((string) ($customerStats['total_customers'] ?? 0)) ?></h2>
        <p class="os-muted">New (30d): <strong><?= esc((string) ($customerStats['new_customers_30d'] ?? 0)) ?></strong> &bull; Active Pts: <strong><?= esc((string) ($loyaltyStats['active_points'] ?? 0)) ?></strong></p>
    </article>
</div>

<?= view('admin/analytics/_visual_charts', [
    'dailySeries'  => $dailySeries ?? [],
    'orderMix'     => $orderMix ?? [],
    'showExtended' => false,
]) ?>

<div class="os-card-grid os-grid-2 os-mt-md">
    <!-- Best-Selling Frames (Pure CSS Bar Visual) -->
    <section class="os-card">
        <div class="os-health-header">
            <h3>Best-Selling Frames</h3>
            <a href="<?= site_url('admin/analytics') ?>">Full Reports</a>
        </div>
        <?php
            $maxSold = 1;
            foreach ($bestSellers ?? [] as $bs) {
                $maxSold = max($maxSold, (int) $bs['units_sold']);
            }
        ?>
        <div class="os-form os-mt-sm">
            <?php foreach ($bestSellers ?? [] as $item): ?>
                <?php $pct = (int) round(((int) $item['units_sold'] / $maxSold) * 100); ?>
                <div>
                    <div class="os-form-row-between">
                        <strong><?= esc($item['name']) ?></strong>
                        <span><?= esc((string) $item['units_sold']) ?> sold (Stock: <?= esc((string) $item['stock_qty']) ?>)</span>
                    </div>
                    <div class="os-bar-track os-mt-sm">
                        <div class="os-bar-fill" style="width: <?= esc((string) $pct, 'attr') ?>%;"></div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- Slow-Moving Inventory Preview -->
    <section class="os-card">
        <div class="os-health-header">
            <h3>Slow-Moving Stock Watch</h3>
            <a href="<?= site_url('admin/inventory') ?>">Manage Stock</a>
        </div>
        <table class="os-table os-mt-sm">
            <thead><tr><th>Product</th><th>Sold</th><th>Stock</th><th>Blocked Cost</th></tr></thead>
            <tbody>
                <?php foreach ($slowMovers ?? [] as $sm): ?>
                    <tr>
                        <td><?= esc($sm['name']) ?></td>
                        <td><?= esc((string) $sm['units_sold']) ?></td>
                        <td><?= esc((string) $sm['stock_qty']) ?></td>
                        <td><?= esc(format_inr((float) $sm['cost_price'] * (int) $sm['stock_qty'], false)) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </section>
</div>

<div class="os-card-grid os-grid-2 os-mt-md">
    <!-- Staff Performance -->
    <section class="os-card">
        <div class="os-health-header">
            <h3>Staff Counter Performance</h3>
            <a href="<?= site_url('admin/staff') ?>">Manage Staff</a>
        </div>
        <table class="os-table os-mt-sm">
            <thead><tr><th>Staff</th><th>Designation</th><th>Bills</th><th>Sales</th></tr></thead>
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

    <!-- Security Audit Log -->
    <section class="os-card">
        <h3>Recent Audit &amp; Security Events</h3>
        <table class="os-table os-mt-sm">
            <thead><tr><th>Action</th><th>User</th><th>Details</th></tr></thead>
            <tbody>
                <?php foreach ($recentLogs ?? [] as $log): ?>
                    <tr>
                        <td><span class="os-badge os-badge-navy"><?= esc($log['action']) ?></span></td>
                        <td><?= esc($log['email'] ?? 'Guest') ?></td>
                        <td><small><?= esc($log['details'] ?? '') ?></small></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </section>
</div>

<?= $this->endSection() ?>
