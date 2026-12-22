<?php
/**
 * FILE: show.php
 *
 * PURPOSE:
 * Complete Individual Staff HRMS Dossier: profile photo upload, salary/bank/PAN
 * profile editor, private KYC document vault, target tracker, automatic incentives,
 * double-entry financial ledger, perks manager, sales slip link, and monthly salary slips.
 *
 * LOCATION:
 * app/Views/admin/hrms/
 */
$st          = $dossier['profile'];
$uid         = (int) $st['user_id'];
$documents   = $dossier['documents'] ?? [];
$targets     = $dossier['targets'] ?? [];
$incentives  = $dossier['incentives'] ?? [];
$perks       = $dossier['perks'] ?? [];
$ledger      = $dossier['ledger'] ?? [];
$slips       = $dossier['salary_slips'] ?? [];
$salesSum    = $dossier['sales_summary'] ?? [];
$recentBills = $dossier['recent_bills'] ?? [];
$ini         = strtoupper(substr((string) ($st['full_name'] ?? 'S'), 0, 2));
?>
<?= $this->extend('layouts/admin_layout') ?>

<?= $this->section('content') ?>

<!-- Top Dossier Identity Header -->
<section class="os-card">
    <div class="os-form-row-between">
        <div class="os-hrms-person" style="gap:1rem;">
            <?php if (! empty($st['avatar_path'])): ?>
                <img src="<?= esc(base_url($st['avatar_path']), 'attr') ?>" alt="<?= esc($st['full_name'], 'attr') ?>" class="os-hrms-avatar-lg">
            <?php else: ?>
                <span class="os-hrms-avatar-lg-fallback"><?= esc($ini) ?></span>
            <?php endif; ?>
            <div>
                <div class="os-hero-cta" style="gap:0.4rem;">
                    <span class="os-badge os-badge-navy"><?= esc($st['staff_code']) ?></span>
                    <span class="os-badge <?= ! empty($st['is_active']) ? 'os-badge-success' : 'os-badge-danger' ?>"><?= ! empty($st['is_active']) ? 'Active' : 'Disabled' ?></span>
                    <span class="os-badge os-badge-teal"><?= esc($st['studio_branch'] ?? 'Main Studio') ?></span>
                </div>
                <h2 class="os-mt-sm" style="margin-bottom:0.2rem;"><?= esc($st['full_name']) ?> &mdash; <?= esc($st['designation']) ?></h2>
                <p class="os-muted" style="margin:0;">
                    <?= esc($st['department']) ?> &bull; <?= esc($st['email']) ?> &bull; <?= esc($st['phone'] ?: 'No phone') ?>
                    &bull; Joined: <?= esc($st['joined_at'] ?: 'N/A') ?>
                </p>
            </div>
        </div>

        <div class="os-hero-cta">
            <form action="<?= site_url('admin/hrms/staff/' . $uid . '/sync') ?>" method="post" class="os-inline-form">
                <?= csrf_field() ?>
                <button type="submit" class="os-btn os-btn-outline os-btn-sm">Sync Commissions &amp; Targets</button>
            </form>
            <a href="<?= site_url('admin/hrms/sales-slip/' . $uid) ?>" class="os-btn os-btn-outline os-btn-sm">Sales Slip</a>
            <form action="<?= site_url('admin/hrms/payroll/generate') ?>" method="post" class="os-inline-form">
                <?= csrf_field() ?>
                <input type="hidden" name="staff_user_id" value="<?= $uid ?>">
                <input type="hidden" name="month_year" value="<?= date('Y-m') ?>">
                <button type="submit" class="os-btn os-btn-primary os-btn-sm">Generate <?= date('M Y') ?> Salary Slip</button>
            </form>
            <a href="<?= site_url('admin/hrms') ?>" class="os-btn os-btn-outline os-btn-sm">&larr; All Staff HRMS</a>
        </div>
    </div>

    <div class="os-card-grid os-grid-4 os-mt-md">
        <div class="os-mini-stat">
            <small class="os-muted">Total Sales / Bills</small>
            <strong><?= esc(format_inr((float) ($salesSum['total_sales'] ?? 0), false)) ?> (<?= esc((string) ($salesSum['bills_count'] ?? 0)) ?>)</strong>
        </div>
        <div class="os-mini-stat">
            <small class="os-muted">Auto Commission Earned</small>
            <strong><?= esc(format_inr((float) ($salesSum['total_commission'] ?? 0), false)) ?> (<?= esc((string) ($st['commission_rate_pct'] ?? 2.5)) ?>%)</strong>
        </div>
        <div class="os-mini-stat">
            <small class="os-muted">Monthly Fixed (Base + HRA)</small>
            <strong><?= esc(format_inr((float) ($st['base_salary'] ?? 0) + (float) ($st['hra_allowance'] ?? 0), false)) ?></strong>
        </div>
        <div class="os-mini-stat">
            <small class="os-muted">Current Ledger Balance</small>
            <strong><?= esc(format_inr((float) ($dossier['ledger_balance'] ?? 0), false)) ?></strong>
        </div>
    </div>
</section>

<!-- HR Profile, Photo, Salary Rules & Bank/PAN + Private KYC Document Vault -->
<div class="os-card-grid os-grid-2 os-mt-md">
    <section class="os-card">
        <h3>Staff Image, Salary Structure &amp; Banking KYC</h3>
        <form action="<?= site_url('admin/hrms/staff/' . $uid . '/profile') ?>" method="post" enctype="multipart/form-data" class="os-form os-mt-sm">
            <?= csrf_field() ?>

            <div class="os-form-group">
                <label class="os-label">Upload Staff Profile Photo (JPG, PNG, WEBP &le; 2MB)</label>
                <input type="file" name="staff_photo" accept="image/jpeg,image/png,image/webp" class="os-input">
            </div>

            <div class="os-card-grid os-grid-2">
                <div class="os-form-group">
                    <label class="os-label">Designation *</label>
                    <input type="text" name="designation" class="os-input" value="<?= esc($st['designation'], 'attr') ?>" required>
                </div>
                <div class="os-form-group">
                    <label class="os-label">Department *</label>
                    <input type="text" name="department" class="os-input" value="<?= esc($st['department'], 'attr') ?>" required>
                </div>
            </div>

            <div class="os-card-grid os-grid-2">
                <div class="os-form-group">
                    <label class="os-label">Studio Branch *</label>
                    <input type="text" name="studio_branch" class="os-input" value="<?= esc($st['studio_branch'] ?? 'Indiranagar Flagship', 'attr') ?>" required>
                </div>
                <div class="os-form-group">
                    <label class="os-label">Employment Type</label>
                    <select name="employment_type" class="os-input">
                        <?php foreach (['full_time' => 'Full Time', 'part_time' => 'Part Time', 'contract' => 'Contract'] as $k => $lbl): ?>
                            <option value="<?= $k ?>" <?= ($st['employment_type'] ?? 'full_time') === $k ? 'selected' : '' ?>><?= $lbl ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="os-card-grid os-grid-3">
                <div class="os-form-group">
                    <label class="os-label">Base Salary (&#8377;)</label>
                    <input type="number" step="0.01" name="base_salary" class="os-input" value="<?= esc((string) ($st['base_salary'] ?? 28000), 'attr') ?>" required>
                </div>
                <div class="os-form-group">
                    <label class="os-label">HRA Allowance (&#8377;)</label>
                    <input type="number" step="0.01" name="hra_allowance" class="os-input" value="<?= esc((string) ($st['hra_allowance'] ?? 6000), 'attr') ?>" required>
                </div>
                <div class="os-form-group">
                    <label class="os-label">Commission %</label>
                    <input type="number" step="0.1" name="commission_rate_pct" class="os-input" value="<?= esc((string) ($st['commission_rate_pct'] ?? 2.5), 'attr') ?>" required>
                </div>
            </div>

            <div class="os-card-grid os-grid-3">
                <div class="os-form-group">
                    <label class="os-label">Bank Name</label>
                    <input type="text" name="bank_name" class="os-input" value="<?= esc($st['bank_name'] ?? '', 'attr') ?>">
                </div>
                <div class="os-form-group">
                    <label class="os-label">Account Number</label>
                    <input type="text" name="bank_account_no" class="os-input" value="<?= esc($st['bank_account_no'] ?? '', 'attr') ?>">
                </div>
                <div class="os-form-group">
                    <label class="os-label">IFSC Code</label>
                    <input type="text" name="bank_ifsc" class="os-input" value="<?= esc($st['bank_ifsc'] ?? '', 'attr') ?>">
                </div>
            </div>

            <div class="os-card-grid os-grid-3">
                <div class="os-form-group">
                    <label class="os-label">PAN Number</label>
                    <input type="text" name="pan_number" class="os-input" value="<?= esc($st['pan_number'] ?? '', 'attr') ?>">
                </div>
                <div class="os-form-group">
                    <label class="os-label">Emergency Contact</label>
                    <input type="text" name="emergency_contact" class="os-input" value="<?= esc($st['emergency_contact'] ?? '', 'attr') ?>">
                </div>
                <div class="os-form-group">
                    <label class="os-label">Date of Birth</label>
                    <input type="date" name="date_of_birth" class="os-input" value="<?= esc($st['date_of_birth'] ?? '', 'attr') ?>">
                </div>
            </div>

            <button type="submit" class="os-btn os-btn-primary">Save HR Profile &amp; Photo</button>
        </form>
    </section>

    <section class="os-card">
        <h3>Private Staff Documents Vault (KYC / Letters / Licenses)</h3>
        <form action="<?= site_url('admin/hrms/staff/' . $uid . '/document') ?>" method="post" enctype="multipart/form-data" class="os-form os-mt-sm">
            <?= csrf_field() ?>
            <div class="os-card-grid os-grid-2">
                <select name="doc_type" class="os-input" required>
                    <option value="Aadhaar / ID Proof">Aadhaar / ID Proof</option>
                    <option value="PAN Card">PAN Card</option>
                    <option value="Appointment Letter">Appointment Letter</option>
                    <option value="Optometry Certificate">Optometry Certificate / License</option>
                    <option value="Bank Passbook">Bank Passbook / Cancelled Cheque</option>
                    <option value="Experience Letter">Experience Letter</option>
                </select>
                <input type="text" name="doc_title" class="os-input" placeholder="Document Title *" required>
            </div>
            <div class="os-card-grid os-grid-2">
                <input type="text" name="doc_number" class="os-input" placeholder="Document / Reg. Number">
                <input type="file" name="document_file" accept=".pdf,.jpg,.jpeg,.png,.webp" class="os-input" required>
            </div>
            <div class="os-form-row-between">
                <label class="os-checkbox-label"><input type="checkbox" name="is_verified" value="1" checked><span>Mark KYC Verified immediately</span></label>
                <button type="submit" class="os-btn os-btn-primary os-btn-sm">Upload to Vault</button>
            </div>
        </form>

        <hr class="os-divider">
        <?php if (empty($documents)): ?>
            <p class="os-muted">No documents uploaded for this employee yet.</p>
        <?php else: ?>
            <table class="os-table">
                <thead><tr><th>Document</th><th>Type &amp; No.</th><th>Status</th><th>Actions</th></tr></thead>
                <tbody>
                    <?php foreach ($documents as $doc): ?>
                        <tr>
                            <td><strong><?= esc($doc['doc_title']) ?></strong><br><small class="os-muted"><?= esc(date('d M Y', strtotime((string) $doc['created_at']))) ?></small></td>
                            <td><?= esc($doc['doc_type']) ?><br><small class="os-muted"><?= esc($doc['doc_number'] ?: '-') ?></small></td>
                            <td>
                                <span class="os-badge <?= ! empty($doc['is_verified']) ? 'os-badge-success' : 'os-badge-amber' ?>">
                                    <?= ! empty($doc['is_verified']) ? 'Verified' : 'Pending' ?>
                                </span>
                            </td>
                            <td>
                                <div class="os-action-row">
                                    <a href="<?= site_url('admin/hrms/document/download/' . $doc['id']) ?>" class="os-btn os-btn-outline os-btn-sm">Download</a>
                                    <form action="<?= site_url('admin/hrms/document/verify/' . $doc['id']) ?>" method="post" class="os-inline-form">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="os-btn os-btn-warn os-btn-sm"><?= ! empty($doc['is_verified']) ? 'Revoke Verify' : 'Verify' ?></button>
                                    </form>
                                    <form action="<?= site_url('admin/hrms/document/delete/' . $doc['id']) ?>" method="post" class="os-inline-form">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="os-btn os-btn-danger os-btn-sm">Trash</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </section>
</div>

<!-- Targets & Automatic Incentives -->
<div class="os-card-grid os-grid-2 os-mt-md">
    <section class="os-card">
        <h3>Assigned Sales Targets</h3>
        <?php if (empty($targets)): ?>
            <p class="os-muted os-mt-sm">No targets assigned yet.</p>
        <?php else: ?>
            <div class="os-form os-mt-sm">
                <?php foreach ($targets as $tg): ?>
                    <div class="p-3" style="border:1px solid var(--os-border);border-radius:12px;padding:0.9rem;">
                        <div class="os-form-row-between">
                            <strong><?= esc($tg['title']) ?></strong>
                            <span class="os-badge <?= $tg['status'] === 'achieved' ? 'os-badge-success' : ($tg['status'] === 'missed' ? 'os-badge-danger' : 'os-badge-teal') ?>">
                                <?= esc(ucfirst((string) $tg['status'])) ?> (<?= esc((string) $tg['achievement_pct']) ?>%)
                            </span>
                        </div>
                        <div class="os-bar-track" style="margin:0.5rem 0;">
                            <div class="os-bar-fill" style="width:<?= min(100, max(0, (float) $tg['achievement_pct'])) ?>%;"></div>
                        </div>
                        <small class="os-muted">
                            Sales: <strong><?= esc(format_inr((float) $tg['achieved_amount'], false)) ?></strong> / <?= esc(format_inr((float) $tg['target_sales_amount'], false)) ?>
                            &bull; Bills: <strong><?= esc((string) $tg['achieved_units']) ?></strong> / <?= esc((string) $tg['target_units_count']) ?>
                            &bull; Bonus: <strong><?= esc(format_inr((float) $tg['incentive_bonus_amount'], false)) ?></strong>
                            <?php if (! empty($tg['perk_reward'])): ?>
                                <br>Perk Reward: <?= esc($tg['perk_reward']) ?>
                            <?php endif; ?>
                        </small>
                        <div class="os-action-row os-mt-sm">
                            <details class="os-inline-edit">
                                <summary class="os-btn os-btn-outline os-btn-sm">Edit</summary>
                                <form action="<?= site_url('admin/hrms/targets/update/' . $tg['id']) ?>" method="post" class="os-form os-inline-edit-panel">
                                    <?= csrf_field() ?>
                                    <input type="text" name="title" class="os-input" value="<?= esc($tg['title'], 'attr') ?>" required>
                                    <div class="os-card-grid os-grid-2">
                                        <input type="date" name="start_date" class="os-input" value="<?= esc($tg['start_date'], 'attr') ?>" required>
                                        <input type="date" name="end_date" class="os-input" value="<?= esc($tg['end_date'], 'attr') ?>" required>
                                    </div>
                                    <div class="os-card-grid os-grid-3">
                                        <input type="number" step="100" name="target_sales_amount" class="os-input" value="<?= esc((string) $tg['target_sales_amount'], 'attr') ?>" required>
                                        <input type="number" name="target_units_count" class="os-input" value="<?= esc((string) $tg['target_units_count'], 'attr') ?>" required>
                                        <input type="number" step="100" name="incentive_bonus_amount" class="os-input" value="<?= esc((string) $tg['incentive_bonus_amount'], 'attr') ?>" required>
                                    </div>
                                    <input type="text" name="perk_reward" class="os-input" value="<?= esc((string) ($tg['perk_reward'] ?? ''), 'attr') ?>" placeholder="Perk reward">
                                    <button type="submit" class="os-btn os-btn-primary os-btn-sm">Save Target</button>
                                </form>
                            </details>
                            <form action="<?= site_url('admin/hrms/targets/revoke/' . $tg['id']) ?>" method="post" class="os-inline-form">
                                <?= csrf_field() ?>
                                <button type="submit" class="os-btn os-btn-warn os-btn-sm"><?= $tg['status'] === 'revoked' ? 'Activate' : 'Revoke' ?></button>
                            </form>
                            <form action="<?= site_url('admin/hrms/targets/delete/' . $tg['id']) ?>" method="post" class="os-inline-form">
                                <?= csrf_field() ?>
                                <button type="submit" class="os-btn os-btn-danger os-btn-sm">Trash</button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <hr class="os-divider">
        <h4>Assign Quick Target</h4>
        <form action="<?= site_url('admin/hrms/targets/assign') ?>" method="post" class="os-form os-mt-sm">
            <?= csrf_field() ?>
            <input type="hidden" name="staff_user_id" value="<?= $uid ?>">
            <input type="hidden" name="redirect_to" value="staff">
            <div class="os-card-grid os-grid-2">
                <input type="text" name="title" class="os-input" value="<?= esc(date('F Y') . ' Milestone Target', 'attr') ?>" required>
                <select name="period_type" class="os-input">
                    <option value="monthly">Monthly</option>
                    <option value="weekly">Weekly</option>
                    <option value="quarterly">Quarterly</option>
                </select>
            </div>
            <div class="os-card-grid os-grid-2">
                <input type="date" name="start_date" class="os-input" value="<?= date('Y-m-01') ?>" required>
                <input type="date" name="end_date" class="os-input" value="<?= date('Y-m-t') ?>" required>
            </div>
            <div class="os-card-grid os-grid-3">
                <input type="number" step="100" name="target_sales_amount" class="os-input" placeholder="Sales ₹ *" value="50000" required>
                <input type="number" name="target_units_count" class="os-input" placeholder="Bills *" value="10" required>
                <input type="number" step="100" name="incentive_bonus_amount" class="os-input" placeholder="Bonus ₹ *" value="5000" required>
            </div>
            <input type="text" name="perk_reward" class="os-input" placeholder="Auto-unlocked perk reward" value="2 Paid Leaves + Eyewear Voucher">
            <button type="submit" class="os-btn os-btn-primary os-btn-sm">Assign Target</button>
        </form>
    </section>

    <section class="os-card">
        <h3>Incentives Ledger (Commissions &amp; Bonuses)</h3>
        <form action="<?= site_url('admin/hrms/staff/' . $uid . '/bonus') ?>" method="post" class="os-form os-mt-sm">
            <?= csrf_field() ?>
            <div class="os-card-grid os-grid-3">
                <input type="number" step="50" min="1" name="amount" class="os-input" placeholder="Spot Bonus ₹ *" required>
                <input type="text" name="notes" class="os-input" placeholder="Reason (e.g. Best Customer Review) *" required>
                <button type="submit" class="os-btn os-btn-primary os-btn-sm">Award Bonus</button>
            </div>
        </form>

        <?php if (empty($incentives)): ?>
            <p class="os-muted os-mt-sm">No incentives credited yet. Commissions credit automatically when counter bills are placed.</p>
        <?php else: ?>
            <table class="os-table os-mt-sm">
                <thead><tr><th>Date</th><th>Type</th><th>Amount</th><th>Details</th></tr></thead>
                <tbody>
                    <?php foreach (array_slice($incentives, 0, 12) as $inc): ?>
                        <tr>
                            <td><?= esc($inc['earned_on']) ?></td>
                            <td><span class="os-badge os-badge-teal"><?= esc(ucwords(str_replace('_', ' ', (string) $inc['incentive_type']))) ?></span></td>
                            <td><strong><?= esc(format_inr((float) $inc['amount'])) ?></strong></td>
                            <td><small class="os-muted"><?= esc($inc['notes']) ?></small></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </section>
</div>

<!-- Staff Financial Ledger & Perks -->
<div class="os-card-grid os-grid-2 os-mt-md">
    <section class="os-card">
        <h3>Staff Financial Ledger (Passbook)</h3>
        <form action="<?= site_url('admin/hrms/staff/' . $uid . '/ledger') ?>" method="post" class="os-form os-mt-sm">
            <?= csrf_field() ?>
            <div class="os-card-grid os-grid-3">
                <select name="entry_type" class="os-input">
                    <option value="allowance_credit">Allowance Credit</option>
                    <option value="advance_deduction">Salary Advance (Debit)</option>
                    <option value="penalty_deduction">Deduction (Debit)</option>
                    <option value="payout_settlement">Cash/UPI Payout (Debit)</option>
                    <option value="adjustment">Adjustment</option>
                </select>
                <select name="direction" class="os-input">
                    <option value="credit">Credit (+)</option>
                    <option value="debit">Debit (-)</option>
                </select>
                <input type="number" step="0.01" min="1" name="amount" class="os-input" placeholder="Amount ₹ *" required>
            </div>
            <div class="os-card-grid os-grid-3">
                <input type="date" name="entry_date" class="os-input" value="<?= date('Y-m-d') ?>" required>
                <input type="text" name="description" class="os-input" placeholder="Ledger description *" required>
                <button type="submit" class="os-btn os-btn-primary os-btn-sm">Post Entry</button>
            </div>
        </form>

        <?php if (empty($ledger)): ?>
            <p class="os-muted os-mt-sm">No ledger transactions recorded yet.</p>
        <?php else: ?>
            <table class="os-table os-mt-sm">
                <thead><tr><th>Date</th><th>Description</th><th>Amount</th><th>Balance</th><th>Action</th></tr></thead>
                <tbody>
                    <?php foreach (array_slice($ledger, 0, 15) as $le): ?>
                        <tr>
                            <td><?= esc($le['entry_date']) ?></td>
                            <td><small><?= esc($le['description']) ?></small></td>
                            <td>
                                <span class="os-badge <?= $le['direction'] === 'credit' ? 'os-badge-success' : 'os-badge-danger' ?>">
                                    <?= $le['direction'] === 'credit' ? '+' : '-' ?><?= esc(format_inr((float) $le['amount'], false)) ?>
                                </span>
                            </td>
                            <td><strong><?= esc(format_inr((float) $le['balance_after'])) ?></strong></td>
                            <td>
                                <form action="<?= site_url('admin/hrms/ledger/reverse/' . $le['id']) ?>" method="post" class="os-inline-form">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="os-btn os-btn-warn os-btn-sm">Reverse</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </section>

    <section class="os-card">
        <h3>Perks, Benefits &amp; Target Rewards</h3>
        <form action="<?= site_url('admin/hrms/staff/' . $uid . '/perk') ?>" method="post" class="os-form os-mt-sm">
            <?= csrf_field() ?>
            <div class="os-card-grid os-grid-2">
                <input type="text" name="perk_name" class="os-input" placeholder="Perk Name (e.g. Travel Allowance) *" required>
                <select name="perk_category" class="os-input">
                    <option value="benefit">Monthly Allowance / Benefit</option>
                    <option value="eyewear_benefit">Eyewear Store Credit</option>
                    <option value="health">Health / Insurance</option>
                    <option value="leave">Paid Leave Credit</option>
                    <option value="target_reward">Target Reward</option>
                </select>
            </div>
            <div class="os-card-grid os-grid-3">
                <input type="number" step="50" min="0" name="monetary_value" class="os-input" placeholder="Cash Value ₹ (0 if non-cash)" value="1000" required>
                <input type="text" name="notes" class="os-input" placeholder="Notes">
                <button type="submit" class="os-btn os-btn-primary os-btn-sm">Grant Perk</button>
            </div>
        </form>

        <?php if (empty($perks)): ?>
            <p class="os-muted os-mt-sm">No perks granted yet.</p>
        <?php else: ?>
            <table class="os-table os-mt-sm">
                <thead><tr><th>Perk</th><th>Value</th><th>Status</th><th>Action</th></tr></thead>
                <tbody>
                    <?php foreach ($perks as $pk): ?>
                        <tr>
                            <td><strong><?= esc($pk['perk_name']) ?></strong><br><small class="os-muted"><?= esc($pk['notes'] ?? '') ?></small></td>
                            <td><?= (float) $pk['monetary_value'] > 0 ? esc(format_inr((float) $pk['monetary_value'], false)) : '<span class="os-muted">Non-cash</span>' ?></td>
                            <td><span class="os-badge <?= $pk['status'] === 'unlocked' || $pk['status'] === 'active' ? 'os-badge-success' : 'os-badge-navy' ?>"><?= esc(ucfirst((string) $pk['status'])) ?></span></td>
                            <td>
                                <div class="os-action-row">
                                    <?php if ($pk['status'] !== 'claimed'): ?>
                                        <form action="<?= site_url('admin/hrms/perk/' . $pk['id'] . '/status/' . $uid) ?>" method="post" class="os-inline-form">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="status" value="claimed">
                                            <button type="submit" class="os-btn os-btn-outline os-btn-sm">Mark Claimed</button>
                                        </form>
                                    <?php endif; ?>
                                    <form action="<?= site_url('admin/hrms/perk/' . $pk['id'] . '/status/' . $uid) ?>" method="post" class="os-inline-form">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="status" value="<?= $pk['status'] === 'revoked' ? 'active' : 'revoked' ?>">
                                        <button type="submit" class="os-btn os-btn-warn os-btn-sm"><?= $pk['status'] === 'revoked' ? 'Activate' : 'Revoke' ?></button>
                                    </form>
                                    <form action="<?= site_url('admin/hrms/perk/' . $pk['id'] . '/delete/' . $uid) ?>" method="post" class="os-inline-form">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="os-btn os-btn-danger os-btn-sm">Trash</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </section>
</div>

<!-- Salary Slips & Recent Sales Bills -->
<div class="os-card-grid os-grid-2 os-mt-md">
    <section class="os-card">
        <h3>Monthly Salary Slips</h3>
        <?php if (empty($slips)): ?>
            <p class="os-muted os-mt-sm">No salary slips generated yet. Click "Generate Salary Slip" above.</p>
        <?php else: ?>
            <table class="os-table os-mt-sm">
                <thead><tr><th>Slip # &amp; Month</th><th>Gross</th><th>Net Payable</th><th>Status</th><th>Action</th></tr></thead>
                <tbody>
                    <?php foreach ($slips as $sl): ?>
                        <tr>
                            <td><strong><?= esc($sl['slip_number']) ?></strong><br><small class="os-muted"><?= esc($sl['month_year']) ?></small></td>
                            <td><?= esc(format_inr((float) $sl['gross_earnings'], false)) ?></td>
                            <td><strong><?= esc(format_inr((float) $sl['net_payable'])) ?></strong></td>
                            <td><span class="os-badge <?= $sl['payment_status'] === 'paid' ? 'os-badge-success' : 'os-badge-amber' ?>"><?= esc(ucfirst((string) $sl['payment_status'])) ?></span></td>
                            <td>
                                <div class="os-action-row">
                                    <a href="<?= site_url('admin/hrms/salary-slip/' . $sl['id']) ?>" class="os-btn os-btn-outline os-btn-sm">Open Slip</a>
                                    <?php if ($sl['payment_status'] !== 'paid'): ?>
                                        <form action="<?= site_url('admin/hrms/salary-slip/' . $sl['id'] . '/delete') ?>" method="post" class="os-inline-form">
                                            <?= csrf_field() ?>
                                            <button type="submit" class="os-btn os-btn-danger os-btn-sm">Trash Draft</button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </section>

    <section class="os-card">
        <div class="os-form-row-between">
            <h3>Recent Sales &amp; Commission Bills</h3>
            <a href="<?= site_url('admin/hrms/sales-slip/' . $uid) ?>" class="os-btn os-btn-outline os-btn-sm">Full Sales Slip &rarr;</a>
        </div>
        <?php if (empty($recentBills)): ?>
            <p class="os-muted os-mt-sm">No counter sales attributed yet.</p>
        <?php else: ?>
            <table class="os-table os-mt-sm">
                <thead><tr><th>Order / Invoice</th><th>Customer</th><th>Sale Amt</th><th>Commission</th></tr></thead>
                <tbody>
                    <?php foreach (array_slice($recentBills, 0, 8) as $bill): ?>
                        <tr>
                            <td><strong><?= esc($bill['order_number']) ?></strong><br><small class="os-muted"><?= esc($bill['invoice_number'] ?? '') ?></small></td>
                            <td><?= esc($bill['customer_name'] ?? 'Walk-in') ?></td>
                            <td><?= esc(format_inr((float) $bill['grand_total'])) ?></td>
                            <td><strong><?= esc(format_inr((float) ($bill['commission_amount'] ?? 0))) ?></strong></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </section>
</div>

<?= $this->endSection() ?>
