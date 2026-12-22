<?php
/**
 * FILE: sales_slip.php
 *
 * PURPOSE:
 * Printable Staff Sales & Commission Statement Slip listing every counter/assigned
 * bill, invoice number, customer, sale total, and auto-calculated commission.
 *
 * LOCATION:
 * app/Views/admin/hrms/
 */
$layout = ! empty($isStaffView) ? 'layouts/staff_layout' : 'layouts/admin_layout';
$st     = $statement['staff'];
$sum    = $statement['summary'];
$bills  = $statement['bills'];
$store  = config('Store');
?>
<?= $this->extend($layout) ?>

<?= $this->section('content') ?>

<section class="os-card">
    <div class="os-form-row-between os-no-print" style="margin-bottom:1rem;">
        <a href="<?= ! empty($isStaffView) ? site_url('staff/hrms') : site_url('admin/hrms/staff/' . $st['user_id']) ?>" class="os-btn os-btn-outline os-btn-sm">&larr; Back to HRMS</a>
        <div class="os-hero-cta">
            <form action="<?= ! empty($isStaffView) ? site_url('staff/hrms/sales-slip') : site_url('admin/hrms/sales-slip/' . $st['user_id']) ?>" method="get" class="os-inline-form" style="gap:0.4rem;">
                <input type="month" name="month" value="<?= esc($statement['month_year'] !== 'All Time' ? $statement['month_year'] : '', 'attr') ?>" class="os-input" style="width:auto;padding:0.35rem 0.6rem;">
                <button type="submit" class="os-btn os-btn-outline os-btn-sm">Filter Month</button>
            </form>
            <button type="button" onclick="window.print()" class="os-btn os-btn-primary os-btn-sm">Print Sales Slip</button>
        </div>
    </div>

    <div class="os-form-row-between" style="border-bottom:2px solid var(--os-navy);padding-bottom:0.85rem;">
        <div>
            <h2 style="margin:0;"><?= esc($store->brandName) ?> &mdash; STAFF SALES &amp; COMMISSION SLIP</h2>
            <small class="os-muted"><?= esc($st['full_name']) ?> (<?= esc($st['staff_code']) ?>) &bull; <?= esc($st['designation']) ?> &bull; <?= esc($st['studio_branch'] ?? 'Main Studio') ?></small>
        </div>
        <div style="text-align:right;">
            <div><strong>Period:</strong> <?= esc($statement['month_year']) ?></div>
            <div><strong>Commission Rate:</strong> <?= esc((string) ($sum['commission_rate'] ?? 2.5)) ?>%</div>
        </div>
    </div>

    <div class="os-card-grid os-grid-3 os-mt-md">
        <div class="os-mini-stat"><small class="os-muted">Total Completed Bills</small><strong><?= esc((string) ($sum['bills_count'] ?? 0)) ?></strong></div>
        <div class="os-mini-stat"><small class="os-muted">Total Gross Sales</small><strong><?= esc(format_inr((float) ($sum['total_sales'] ?? 0))) ?></strong></div>
        <div class="os-mini-stat"><small class="os-muted">Total Commission Earned</small><strong><?= esc(format_inr((float) ($sum['total_commission'] ?? 0))) ?></strong></div>
    </div>

    <?php if (empty($bills)): ?>
        <p class="os-muted os-mt-md">No completed sales bills found for this period.</p>
    <?php else: ?>
        <table class="os-table os-mt-md">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Order #</th>
                    <th>Invoice #</th>
                    <th>Customer</th>
                    <th>Payment</th>
                    <th>Bill Total</th>
                    <th>Commission</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($bills as $b): ?>
                    <tr>
                        <td><?= esc(date('d M Y', strtotime((string) $b['created_at']))) ?></td>
                        <td><strong><?= esc($b['order_number']) ?></strong></td>
                        <td><?= esc($b['invoice_number'] ?? '-') ?></td>
                        <td><?= esc($b['customer_name'] ?? 'Walk-in') ?></td>
                        <td><?= esc(strtoupper((string) ($b['payment_method'] ?? 'CASH'))) ?></td>
                        <td><?= esc(format_inr((float) $b['grand_total'])) ?></td>
                        <td><strong><?= esc(format_inr((float) $b['commission_amount'])) ?></strong></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</section>

<?= $this->endSection() ?>
