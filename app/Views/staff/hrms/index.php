<?php
/**
 * FILE: index.php
 *
 * PURPOSE:
 * Staff Self-Service HRMS portal (`/staff/hrms`) allowing employees to view their
 * own HR profile, photo, live target progress bars, automatic incentives, unlocked
 * perks, ledger passbook, Sales Slip, and printable monthly Salary Slips.
 *
 * LOCATION:
 * app/Views/staff/hrms/
 */
$st          = $dossier['profile'];
$targets     = $dossier['targets'] ?? [];
$incentives  = $dossier['incentives'] ?? [];
$perks       = $dossier['perks'] ?? [];
$ledger      = $dossier['ledger'] ?? [];
$slips       = $dossier['salary_slips'] ?? [];
$salesSum    = $dossier['sales_summary'] ?? [];
$ini         = strtoupper(substr((string) ($st['full_name'] ?? 'S'), 0, 2));
?>
<?= $this->extend('layouts/staff_layout') ?>

<?= $this->section('content') ?>

<section class="os-card">
    <div class="os-form-row-between">
        <div class="os-hrms-person" style="gap:1rem;">
            <?php if (! empty($st['avatar_path'])): ?>
                <img src="<?= esc(base_url($st['avatar_path']), 'attr') ?>" alt="<?= esc($st['full_name'], 'attr') ?>" class="os-hrms-avatar-lg">
            <?php else: ?>
                <span class="os-hrms-avatar-lg-fallback"><?= esc($ini) ?></span>
            <?php endif; ?>
            <div>
                <span class="os-badge os-badge-navy"><?= esc($st['staff_code']) ?></span>
                <span class="os-badge os-badge-teal"><?= esc($st['studio_branch'] ?? 'Main Studio') ?></span>
                <h2 class="os-mt-sm" style="margin-bottom:0.2rem;"><?= esc($st['full_name']) ?> &mdash; <?= esc($st['designation']) ?></h2>
                <p class="os-muted" style="margin:0;"><?= esc($st['department']) ?> &bull; Commission Rate: <strong><?= esc((string) ($st['commission_rate_pct'] ?? 2.5)) ?>%</strong></p>
            </div>
        </div>
        <a href="<?= site_url('staff/hrms/sales-slip') ?>" class="os-btn os-btn-primary os-btn-sm">View My Sales &amp; Commission Slip</a>
    </div>

    <div class="os-card-grid os-grid-4 os-mt-md">
        <div class="os-mini-stat"><small class="os-muted">My Total Sales</small><strong><?= esc(format_inr((float) ($salesSum['total_sales'] ?? 0), false)) ?></strong></div>
        <div class="os-mini-stat"><small class="os-muted">Auto Commissions Earned</small><strong><?= esc(format_inr((float) ($salesSum['total_commission'] ?? 0), false)) ?></strong></div>
        <div class="os-mini-stat"><small class="os-muted">Fixed Pay (Base + HRA)</small><strong><?= esc(format_inr((float) ($st['base_salary'] ?? 0) + (float) ($st['hra_allowance'] ?? 0), false)) ?></strong></div>
        <div class="os-mini-stat"><small class="os-muted">My Ledger Balance</small><strong><?= esc(format_inr((float) ($dossier['ledger_balance'] ?? 0), false)) ?></strong></div>
    </div>
</section>

<div class="os-card-grid os-grid-2 os-mt-md">
    <section class="os-card">
        <h3>My Assigned Targets &amp; Rewards</h3>
        <?php if (empty($targets)): ?>
            <p class="os-muted os-mt-sm">No targets assigned right now.</p>
        <?php else: ?>
            <div class="os-form os-mt-sm">
                <?php foreach ($targets as $tg): ?>
                    <div style="border:1px solid var(--os-border);border-radius:12px;padding:0.9rem;">
                        <div class="os-form-row-between">
                            <strong><?= esc($tg['title']) ?></strong>
                            <span class="os-badge <?= $tg['status'] === 'achieved' ? 'os-badge-success' : 'os-badge-teal' ?>"><?= esc(ucfirst((string) $tg['status'])) ?> (<?= esc((string) $tg['achievement_pct']) ?>%)</span>
                        </div>
                        <div class="os-bar-track" style="margin:0.5rem 0;">
                            <div class="os-bar-fill" style="width:<?= min(100, max(0, (float) $tg['achievement_pct'])) ?>%;"></div>
                        </div>
                        <small class="os-muted">
                            Achieved: <?= esc(format_inr((float) $tg['achieved_amount'], false)) ?> / <?= esc(format_inr((float) $tg['target_sales_amount'], false)) ?>
                            &bull; Bonus: <strong><?= esc(format_inr((float) $tg['incentive_bonus_amount'], false)) ?></strong>
                            <?php if (! empty($tg['perk_reward'])): ?><br>Unlockable Perk: <?= esc($tg['perk_reward']) ?><?php endif; ?>
                        </small>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <section class="os-card">
        <h3>My Perks &amp; Benefits</h3>
        <?php if (empty($perks)): ?>
            <p class="os-muted os-mt-sm">No active perks yet.</p>
        <?php else: ?>
            <table class="os-table os-mt-sm">
                <thead><tr><th>Perk / Benefit</th><th>Value</th><th>Status</th></tr></thead>
                <tbody>
                    <?php foreach ($perks as $pk): ?>
                        <tr>
                            <td><strong><?= esc($pk['perk_name']) ?></strong><br><small class="os-muted"><?= esc($pk['notes'] ?? '') ?></small></td>
                            <td><?= (float) $pk['monetary_value'] > 0 ? esc(format_inr((float) $pk['monetary_value'], false)) : '<span class="os-muted">Benefit</span>' ?></td>
                            <td><span class="os-badge <?= $pk['status'] === 'unlocked' || $pk['status'] === 'active' ? 'os-badge-success' : 'os-badge-navy' ?>"><?= esc(ucfirst((string) $pk['status'])) ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </section>
</div>

<div class="os-card-grid os-grid-2 os-mt-md">
    <section class="os-card">
        <h3>My Salary Slips</h3>
        <?php if (empty($slips)): ?>
            <p class="os-muted os-mt-sm">No monthly salary slips generated yet.</p>
        <?php else: ?>
            <table class="os-table os-mt-sm">
                <thead><tr><th>Slip #</th><th>Month</th><th>Net Payable</th><th>Status</th><th>Action</th></tr></thead>
                <tbody>
                    <?php foreach ($slips as $sl): ?>
                        <tr>
                            <td><strong><?= esc($sl['slip_number']) ?></strong></td>
                            <td><?= esc($sl['month_year']) ?></td>
                            <td><strong><?= esc(format_inr((float) $sl['net_payable'])) ?></strong></td>
                            <td><span class="os-badge <?= $sl['payment_status'] === 'paid' ? 'os-badge-success' : 'os-badge-amber' ?>"><?= esc(ucfirst((string) $sl['payment_status'])) ?></span></td>
                            <td><a href="<?= site_url('staff/hrms/salary-slip/' . $sl['id']) ?>" class="os-btn os-btn-outline os-btn-sm">View Payslip</a></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </section>

    <section class="os-card">
        <h3>My Incentives &amp; Financial Ledger</h3>
        <?php if (empty($ledger)): ?>
            <p class="os-muted os-mt-sm">No ledger entries yet.</p>
        <?php else: ?>
            <table class="os-table os-mt-sm">
                <thead><tr><th>Date</th><th>Description</th><th>Amount</th><th>Balance</th></tr></thead>
                <tbody>
                    <?php foreach (array_slice($ledger, 0, 10) as $le): ?>
                        <tr>
                            <td><?= esc($le['entry_date']) ?></td>
                            <td><small><?= esc($le['description']) ?></small></td>
                            <td><span class="os-badge <?= $le['direction'] === 'credit' ? 'os-badge-success' : 'os-badge-danger' ?>"><?= $le['direction'] === 'credit' ? '+' : '-' ?><?= esc(format_inr((float) $le['amount'], false)) ?></span></td>
                            <td><strong><?= esc(format_inr((float) $le['balance_after'])) ?></strong></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </section>
</div>

<?= $this->endSection() ?>
