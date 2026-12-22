<?php
/**
 * FILE: salary_slip.php
 *
 * PURPOSE:
 * Official Printable Corporate Monthly Salary Slip (`OptiVista`) detailing fixed pay,
 * automated sales commissions, achieved target bonuses, perks value, deductions,
 * bank payout coordinates, and net salary payable.
 *
 * LOCATION:
 * app/Views/admin/hrms/
 */
$layout = ! empty($isStaffView) ? 'layouts/staff_layout' : 'layouts/admin_layout';
$store  = config('Store');
?>
<?= $this->extend($layout) ?>

<?= $this->section('content') ?>

<section class="os-card os-narrow" style="margin:0 auto;">
    <div class="os-form-row-between os-no-print" style="margin-bottom:1.25rem;">
        <a href="<?= ! empty($isStaffView) ? site_url('staff/hrms') : site_url('admin/hrms/staff/' . $slip['staff_user_id']) ?>" class="os-btn os-btn-outline os-btn-sm">&larr; Back to HRMS</a>
        <div class="os-hero-cta">
            <?php if (empty($isStaffView) && $slip['payment_status'] !== 'paid'): ?>
                <form action="<?= site_url('admin/hrms/salary-slip/' . $slip['id'] . '/pay') ?>" method="post" class="os-inline-form" style="gap:0.4rem;">
                    <?= csrf_field() ?>
                    <select name="payment_mode" class="os-input" style="width:auto;padding:0.36rem 0.6rem;">
                        <option value="bank_transfer">Bank Transfer / NEFT</option>
                        <option value="upi">UPI</option>
                        <option value="cash">Cash</option>
                    </select>
                    <input type="text" name="payment_reference" class="os-input" style="width:150px;padding:0.36rem 0.6rem;" placeholder="Ref / UTR #" value="NEFT-<?= date('Ymd') ?>">
                    <button type="submit" class="os-btn os-btn-primary os-btn-sm">Mark Paid &amp; Settle Ledger</button>
                </form>
            <?php endif; ?>
            <button type="button" onclick="window.print()" class="os-btn os-btn-outline os-btn-sm">Print / Save PDF</button>
        </div>
    </div>

    <div class="os-payslip-sheet">
        <div class="os-form-row-between" style="border-bottom:2px solid var(--os-navy);padding-bottom:1rem;">
            <div>
                <h2 style="margin:0;letter-spacing:0.04em;"><?= esc($store->brandName) ?> &mdash; PAYSLIP</h2>
                <small class="os-muted"><?= esc($store->legalName) ?> &bull; <?= esc($store->address) ?></small>
            </div>
            <div style="text-align:right;">
                <div><strong>Slip #:</strong> <?= esc($slip['slip_number']) ?></div>
                <div><strong>Pay Period:</strong> <?= esc(date('F Y', strtotime($slip['month_year'] . '-01'))) ?></div>
                <span class="os-badge <?= $slip['payment_status'] === 'paid' ? 'os-badge-success' : 'os-badge-amber' ?>">
                    <?= esc(strtoupper((string) $slip['payment_status'])) ?>
                </span>
            </div>
        </div>

        <div class="os-card-grid os-grid-2 os-mt-md" style="background:#f8fafc;padding:1rem;border-radius:10px;border:1px solid var(--os-border);">
            <div>
                <div><strong>Employee:</strong> <?= esc($slip['full_name']) ?> (<?= esc($slip['staff_code']) ?>)</div>
                <div><strong>Designation:</strong> <?= esc($slip['designation']) ?> &bull; <?= esc($slip['department']) ?></div>
                <div><strong>Studio Branch:</strong> <?= esc($slip['studio_branch'] ?? 'Main Studio') ?></div>
                <div><strong>Joined On:</strong> <?= esc($slip['joined_at'] ?: 'N/A') ?></div>
            </div>
            <div>
                <div><strong>Bank:</strong> <?= esc($slip['bank_name'] ?: 'N/A') ?></div>
                <div><strong>Account #:</strong> <?= esc($slip['bank_account_no'] ?: 'N/A') ?></div>
                <div><strong>IFSC / PAN:</strong> <?= esc(($slip['bank_ifsc'] ?: '-') . ' / ' . ($slip['pan_number'] ?: '-')) ?></div>
                <div><strong>Month Sales:</strong> <?= esc(format_inr((float) $slip['total_sales_amount'])) ?> (<?= esc((string) $slip['bills_count']) ?> bills)</div>
            </div>
        </div>

        <div class="os-card-grid os-grid-2 os-mt-md">
            <div>
                <h4>Earnings</h4>
                <table class="os-table">
                    <tbody>
                        <tr><td>Basic Salary</td><td style="text-align:right;"><strong><?= esc(format_inr((float) $slip['base_salary'])) ?></strong></td></tr>
                        <tr><td>House Rent Allowance (HRA)</td><td style="text-align:right;"><strong><?= esc(format_inr((float) $slip['hra_allowance'])) ?></strong></td></tr>
                        <tr><td>Auto Sales Commissions</td><td style="text-align:right;"><strong><?= esc(format_inr((float) $slip['commission_earned'])) ?></strong></td></tr>
                        <tr><td>Target &amp; Spot Bonuses</td><td style="text-align:right;"><strong><?= esc(format_inr((float) $slip['target_bonus_earned'])) ?></strong></td></tr>
                        <tr><td>Active Monetary Perks</td><td style="text-align:right;"><strong><?= esc(format_inr((float) $slip['perks_cash_value'])) ?></strong></td></tr>
                        <tr style="background:#eef4f9;"><th>Gross Earnings</th><th style="text-align:right;"><?= esc(format_inr((float) $slip['gross_earnings'])) ?></th></tr>
                    </tbody>
                </table>
            </div>

            <div>
                <h4>Deductions &amp; Net Settlement</h4>
                <table class="os-table">
                    <tbody>
                        <tr><td>Salary Advances / Ledger Debits</td><td style="text-align:right;"><strong><?= esc(format_inr((float) $slip['deductions_amount'])) ?></strong></td></tr>
                        <tr><td>Tax / Statutory</td><td style="text-align:right;"><strong><?= esc(format_inr(0)) ?></strong></td></tr>
                        <tr style="background:#eef4f9;"><th>Total Deductions</th><th style="text-align:right;"><?= esc(format_inr((float) $slip['deductions_amount'])) ?></th></tr>
                        <tr style="background:var(--os-navy);color:#ffffff;">
                            <th style="color:#ffffff;background:transparent;">NET SALARY PAYABLE</th>
                            <th style="color:#ffffff;background:transparent;text-align:right;font-size:1.05rem;"><?= esc(format_inr((float) $slip['net_payable'])) ?></th>
                        </tr>
                    </tbody>
                </table>

                <?php if ($slip['payment_status'] === 'paid'): ?>
                    <p class="os-muted os-mt-sm"><small>Settled via <strong><?= esc(strtoupper((string) ($slip['payment_mode'] ?? 'NEFT'))) ?></strong> (Ref: <?= esc($slip['payment_reference'] ?? '-') ?>) on <?= esc((string) ($slip['paid_at'] ?? '')) ?>.</small></p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<?= $this->endSection() ?>
