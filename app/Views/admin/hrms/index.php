<?php
/**
 * FILE: index.php
 *
 * PURPOSE:
 * Admin Executive HRMS Console: Staff directory with photos, KYC docs count,
 * live target progress, earned incentives, ledger balances, target assignment,
 * and one-click automated monthly payroll generation.
 *
 * LOCATION:
 * app/Views/admin/hrms/
 */
$kpis      = $overview['kpis'] ?? [];
$staffList = $overview['staff'] ?? [];
$targets   = $overview['active_targets'] ?? [];
$monthYear = $overview['month_year'] ?? date('Y-m');
$errors    = session()->getFlashdata('errors') ?? [];
?>
<?= $this->extend('layouts/admin_layout') ?>

<?= $this->section('content') ?>

<!-- Top Executive KPI Cards -->
<section class="os-card-grid os-grid-4">
    <article class="os-card os-kpi-card">
        <span class="os-eyebrow">Active Workforce</span>
        <div class="os-kpi-value"><?= esc((string) ($kpis['total_staff'] ?? 0)) ?></div>
        <small class="os-muted">Registered OptiVista Store Staff</small>
    </article>
    <article class="os-card os-kpi-card">
        <span class="os-eyebrow">Sales Targets</span>
        <div class="os-kpi-value"><?= esc((string) ($kpis['achieved_targets'] ?? 0)) ?> / <?= esc((string) (($kpis['achieved_targets'] ?? 0) + ($kpis['active_targets'] ?? 0))) ?></div>
        <small class="os-muted">Achieved vs Active Goals</small>
    </article>
    <article class="os-card os-kpi-card">
        <span class="os-eyebrow">Auto Incentives</span>
        <div class="os-kpi-value"><?= esc(format_inr((float) ($kpis['total_incentives'] ?? 0), false)) ?></div>
        <small class="os-muted">Commissions + Target Bonuses</small>
    </article>
    <article class="os-card os-kpi-card">
        <span class="os-eyebrow">Payroll (<?= esc($monthYear) ?>)</span>
        <div class="os-kpi-value"><?= esc(format_inr((float) ($kpis['monthly_payroll'] ?? 0), false)) ?></div>
        <small class="os-muted">Estimated / Generated Net Outflow</small>
    </article>
</section>

<!-- Monthly Automated Payroll + Month Selector -->
<section class="os-card os-mt-md">
    <div class="os-form-row-between">
        <div>
            <span class="os-badge os-badge-teal">Automated Payroll &amp; Commission Sync</span>
            <h2 class="os-mt-sm">Generate Monthly Salary Slips &amp; Sync Targets</h2>
            <p class="os-muted">Automatically computes base salary, HRA, order commissions, achieved target bonuses, cash perks, and ledger advances for every staff member.</p>
        </div>
        <form action="<?= site_url('admin/hrms/payroll/generate') ?>" method="post" class="os-hero-cta">
            <?= csrf_field() ?>
            <input type="month" name="month_year" value="<?= esc($monthYear, 'attr') ?>" class="os-input" style="width:auto;" required>
            <button type="submit" class="os-btn os-btn-primary">Auto-Sync &amp; Generate Payroll</button>
        </form>
    </div>
</section>

<!-- Staff HRMS Directory -->
<section class="os-card os-mt-md">
    <div class="os-health-header">
        <div>
            <h2>Staff Dossiers, Photos, Targets &amp; Payroll</h2>
            <p class="os-muted">Open any employee dossier to manage images, KYC docs, ledger entries, perks, sales slips, and salary slips.</p>
        </div>
        <a href="<?= site_url('admin/staff') ?>" class="os-btn os-btn-outline os-btn-sm">+ Add New Staff</a>
    </div>

    <div style="overflow-x:auto;">
        <table class="os-table os-mt-sm">
            <thead>
                <tr>
                    <th>Staff Member</th>
                    <th>Branch &amp; Role</th>
                    <th>Sales &amp; Bills</th>
                    <th>Active Target</th>
                    <th>Incentives / Ledger</th>
                    <th>Docs / Perks</th>
                    <th><?= esc($monthYear) ?> Salary Slip</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($staffList as $st): ?>
                    <?php
                    $tg   = $st['latest_target'] ?? null;
                    $slip = $st['current_slip'] ?? null;
                    $pct  = $tg ? (float) ($tg['achievement_pct'] ?? 0) : 0.0;
                    $ini  = strtoupper(substr((string) ($st['full_name'] ?? 'S'), 0, 2));
                    ?>
                    <tr>
                        <td>
                            <div class="os-hrms-person">
                                <?php if (! empty($st['avatar_path'])): ?>
                                    <img src="<?= esc(base_url($st['avatar_path']), 'attr') ?>" alt="<?= esc($st['full_name'], 'attr') ?>" class="os-hrms-avatar">
                                <?php else: ?>
                                    <span class="os-hrms-avatar-fallback"><?= esc($ini) ?></span>
                                <?php endif; ?>
                                <div>
                                    <strong><?= esc($st['full_name']) ?></strong><br>
                                    <small class="os-muted"><code><?= esc($st['staff_code']) ?></code> &bull; <?= esc($st['email']) ?></small>
                                </div>
                            </div>
                        </td>
                        <td>
                            <strong><?= esc($st['designation']) ?></strong><br>
                            <small class="os-muted"><?= esc($st['studio_branch'] ?? 'Main Studio') ?></small>
                        </td>
                        <td>
                            <strong><?= esc(format_inr((float) ($st['sales_total'] ?? 0), false)) ?></strong><br>
                            <small class="os-muted"><?= esc((string) ($st['orders_handled'] ?? 0)) ?> bills (<?= esc((string) ($st['commission_rate_pct'] ?? 2.5)) ?>% comm.)</small>
                        </td>
                        <td style="min-width:155px;">
                            <?php if ($tg): ?>
                                <div class="os-form-row-between" style="font-size:0.78rem;">
                                    <span><?= esc(format_inr((float) $tg['achieved_amount'], false)) ?> / <?= esc(format_inr((float) $tg['target_sales_amount'], false)) ?></span>
                                    <strong><?= esc((string) round($pct)) ?>%</strong>
                                </div>
                                <div class="os-bar-track" style="margin-top:4px;">
                                    <div class="os-bar-fill" style="width:<?= min(100, max(0, $pct)) ?>%;"></div>
                                </div>
                                <small class="os-badge <?= $tg['status'] === 'achieved' ? 'os-badge-success' : 'os-badge-teal' ?>" style="margin-top:4px;">
                                    <?= esc(ucfirst((string) $tg['status'])) ?>
                                </small>
                            <?php else: ?>
                                <span class="os-muted"><small>No target assigned</small></span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <strong><?= esc(format_inr((float) ($st['incentive_total'] ?? 0), false)) ?></strong> <small class="os-muted">earned</small><br>
                            <small>Ledger Bal: <strong><?= esc(format_inr((float) ($st['ledger_balance'] ?? 0), false)) ?></strong></small>
                        </td>
                        <td>
                            <span class="os-badge os-badge-navy"><?= esc((string) ($st['docs_count'] ?? 0)) ?> Docs</span>
                            <span class="os-badge os-badge-teal"><?= esc((string) ($st['perks_count'] ?? 0)) ?> Perks</span>
                        </td>
                        <td>
                            <?php if ($slip): ?>
                                <strong><?= esc(format_inr((float) $slip['net_payable'], false)) ?></strong><br>
                                <a href="<?= site_url('admin/hrms/salary-slip/' . $slip['id']) ?>" class="os-badge <?= $slip['payment_status'] === 'paid' ? 'os-badge-success' : 'os-badge-amber' ?>">
                                    <?= esc($slip['slip_number']) ?> (<?= esc(ucfirst((string) $slip['payment_status'])) ?>)
                                </a>
                            <?php else: ?>
                                <span class="os-muted"><small>Not generated</small></span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="os-hero-cta" style="gap:0.35rem;">
                                <a href="<?= site_url('admin/hrms/staff/' . $st['user_id']) ?>" class="os-btn os-btn-primary os-btn-sm">Open Dossier</a>
                                <a href="<?= site_url('admin/hrms/sales-slip/' . $st['user_id']) ?>" class="os-btn os-btn-outline os-btn-sm">Sales Slip</a>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<!-- Assign Target Form + Recent Targets Leaderboard -->
<div class="os-card-grid os-grid-2 os-mt-md">
    <section class="os-card">
        <span class="os-badge os-badge-teal">Automated Target Engine</span>
        <h2 class="os-mt-sm">Assign New Sales Target &amp; Auto-Incentive</h2>
        <p class="os-muted">When the employee reaches 100% of the revenue or bill count target, the bonus incentive and perk unlock automatically on their next sale.</p>

        <?php if (! empty($errors)): ?><div class="os-alert os-alert-error"><p class="os-alert-text"><?= esc(implode(' ', $errors)) ?></p></div><?php endif; ?>

        <form action="<?= site_url('admin/hrms/targets/assign') ?>" method="post" class="os-form os-mt-sm">
            <?= csrf_field() ?>
            <div class="os-card-grid os-grid-2">
                <div class="os-form-group">
                    <label class="os-label">Staff Member *</label>
                    <select name="staff_user_id" class="os-input" required>
                        <?php foreach ($staffList as $st): ?>
                            <option value="<?= esc((string) $st['user_id'], 'attr') ?>"><?= esc($st['full_name'] . ' (' . $st['staff_code'] . ')') ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="os-form-group">
                    <label class="os-label">Target Title *</label>
                    <input type="text" name="title" class="os-input" value="<?= esc(date('F Y') . ' Titanium Sprint', 'attr') ?>" required>
                </div>
            </div>

            <div class="os-card-grid os-grid-3">
                <div class="os-form-group">
                    <label class="os-label">Period *</label>
                    <select name="period_type" class="os-input">
                        <option value="monthly">Monthly</option>
                        <option value="weekly">Weekly</option>
                        <option value="quarterly">Quarterly</option>
                    </select>
                </div>
                <div class="os-form-group">
                    <label class="os-label">Start Date *</label>
                    <input type="date" name="start_date" class="os-input" value="<?= date('Y-m-01') ?>" required>
                </div>
                <div class="os-form-group">
                    <label class="os-label">End Date *</label>
                    <input type="date" name="end_date" class="os-input" value="<?= date('Y-m-t') ?>" required>
                </div>
            </div>

            <div class="os-card-grid os-grid-3">
                <div class="os-form-group">
                    <label class="os-label">Sales Target (&#8377;) *</label>
                    <input type="number" step="100" min="0" name="target_sales_amount" class="os-input" value="50000" required>
                </div>
                <div class="os-form-group">
                    <label class="os-label">Orders/Bills Goal *</label>
                    <input type="number" min="0" name="target_units_count" class="os-input" value="10" required>
                </div>
                <div class="os-form-group">
                    <label class="os-label">Completion Bonus (&#8377;) *</label>
                    <input type="number" step="100" min="0" name="incentive_bonus_amount" class="os-input" value="5000" required>
                </div>
            </div>

            <div class="os-form-group">
                <label class="os-label">Auto-Unlocked Perk Upon 100% Completion</label>
                <input type="text" name="perk_reward" class="os-input" value="2 Paid Wellness Leaves + ₹1,500 Eyewear Voucher">
            </div>

            <button type="submit" class="os-btn os-btn-primary">Assign Target &amp; Enable Auto-Bonus</button>
        </form>
    </section>

    <section class="os-card">
        <h2>Target Completion Leaderboard</h2>
        <?php if (empty($targets)): ?>
            <p class="os-muted os-mt-sm">No targets assigned yet.</p>
        <?php else: ?>
            <table class="os-table os-mt-sm">
                <thead><tr><th>Staff &amp; Goal</th><th>Progress</th><th>Bonus &amp; Perk</th><th>Status</th></tr></thead>
                <tbody>
                    <?php foreach ($targets as $tg): ?>
                        <tr>
                            <td>
                                <strong><?= esc($tg['full_name']) ?></strong><br>
                                <small class="os-muted"><?= esc($tg['title']) ?> (<?= esc($tg['start_date']) ?> &ndash; <?= esc($tg['end_date']) ?>)</small>
                            </td>
                            <td>
                                <strong><?= esc(format_inr((float) $tg['achieved_amount'], false)) ?></strong> / <?= esc(format_inr((float) $tg['target_sales_amount'], false)) ?><br>
                                <small class="os-muted"><?= esc((string) $tg['achieved_units']) ?>/<?= esc((string) $tg['target_units_count']) ?> bills (<?= esc((string) $tg['achievement_pct']) ?>%)</small>
                            </td>
                            <td>
                                <strong><?= esc(format_inr((float) $tg['incentive_bonus_amount'], false)) ?></strong>
                                <?php if (! empty($tg['perk_reward'])): ?>
                                    <br><small class="os-muted"><?= esc($tg['perk_reward']) ?></small>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="os-badge <?= $tg['status'] === 'achieved' ? 'os-badge-success' : ($tg['status'] === 'missed' ? 'os-badge-danger' : 'os-badge-teal') ?>">
                                    <?= esc(ucfirst((string) $tg['status'])) ?>
                                </span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </section>
</div>

<?= $this->endSection() ?>
