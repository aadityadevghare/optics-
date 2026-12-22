<?php
/**
 * FILE: index.php
 *
 * PURPOSE:
 * Admin Membership Tiers, Loyalty Reward Policy Editor, and Promotional
 * Coupon Campaigns management view.
 *
 * LOCATION:
 * app/Views/admin/membership/
 */
?>
<?= $this->extend('layouts/admin_layout') ?>

<?= $this->section('content') ?>

<div class="os-card-grid os-grid-4">
    <article class="os-card"><span class="os-badge os-badge-teal">Members</span><h2 class="os-mt-sm"><?= esc((string) ($loyaltyStats['total_members'] ?? 0)) ?></h2></article>
    <article class="os-card"><span class="os-badge os-badge-navy">Active Wallet Pts</span><h2 class="os-mt-sm"><?= esc((string) ($loyaltyStats['active_points'] ?? 0)) ?></h2></article>
    <article class="os-card"><span class="os-badge os-badge-success">Total Earned Pts</span><h2 class="os-mt-sm"><?= esc((string) ($loyaltyStats['total_earned'] ?? 0)) ?></h2></article>
    <article class="os-card"><span class="os-badge os-badge-amber">Total Redeemed Pts</span><h2 class="os-mt-sm"><?= esc((string) ($loyaltyStats['total_redeemed'] ?? 0)) ?></h2></article>
</div>

<section class="os-card os-mt-md">
    <h2>Configure Membership Tier Reward Rules</h2>
    <div class="os-form os-mt-sm">
        <?php foreach ($rules ?? [] as $rule): ?>
            <form action="<?= site_url('admin/membership/rule/' . $rule['id']) ?>" method="post" class="os-spec-pill">
                <?= csrf_field() ?>
                <strong><?= esc($rule['tier_name']) ?> (<?= esc((string) $rule['min_lifetime_points']) ?>+ lifetime pts)</strong>
                <div class="os-card-grid os-grid-4 os-mt-sm">
                    <div class="os-form-group"><label class="os-label">Pts / ₹100</label><input type="number" name="points_per_100_inr" class="os-input" value="<?= esc((string) $rule['points_per_100_inr']) ?>"></div>
                    <div class="os-form-group"><label class="os-label">Pt Value (₹)</label><input type="number" step="0.01" name="point_value_inr" class="os-input" value="<?= esc((string) $rule['point_value_inr']) ?>"></div>
                    <div class="os-form-group"><label class="os-label">Min Redeem</label><input type="number" name="min_redeem_points" class="os-input" value="<?= esc((string) $rule['min_redeem_points']) ?>"></div>
                    <div class="os-form-group"><label class="os-label">Discount %</label><input type="number" step="0.01" name="member_discount_percent" class="os-input" value="<?= esc((string) $rule['member_discount_percent']) ?>"></div>
                    <div class="os-form-group"><label class="os-label">Birthday Pts</label><input type="number" name="birthday_bonus_points" class="os-input" value="<?= esc((string) $rule['birthday_bonus_points']) ?>"></div>
                    <div class="os-form-group"><label class="os-label">Referral Pts</label><input type="number" name="referral_bonus_points" class="os-input" value="<?= esc((string) $rule['referral_bonus_points']) ?>"></div>
                    <div class="os-form-group os-checkbox-align"><button type="submit" class="os-btn os-btn-outline os-btn-sm">Save Rule</button></div>
                </div>
            </form>
        <?php endforeach; ?>
    </div>
</section>

<div class="os-card-grid os-grid-2 os-mt-md">
    <section class="os-card">
        <h3>Create Promotional Coupon</h3>
        <form action="<?= site_url('admin/membership/coupon') ?>" method="post" class="os-form os-mt-sm">
            <?= csrf_field() ?>
            <div class="os-card-grid os-grid-2">
                <input type="text" name="code" class="os-input" placeholder="Code e.g. SUMMER15 *" required>
                <input type="text" name="title" class="os-input" placeholder="Campaign Title *" required>
            </div>
            <div class="os-card-grid os-grid-3">
                <select name="discount_type" class="os-input">
                    <option value="percent">Percent (%)</option>
                    <option value="fixed">Fixed (₹)</option>
                </select>
                <input type="number" step="0.01" name="discount_value" class="os-input" placeholder="Value *" required>
                <input type="number" step="0.01" name="min_order_amount" class="os-input" value="1000" placeholder="Min Order ₹ *" required>
            </div>
            <div class="os-card-grid os-grid-3">
                <input type="number" name="usage_limit" class="os-input" value="100" placeholder="Usage Limit *" required>
                <input type="date" name="valid_from" class="os-input" value="<?= date('Y-m-d') ?>" required>
                <input type="date" name="valid_until" class="os-input" value="<?= date('Y-m-d', strtotime('+60 days')) ?>" required>
            </div>
            <button type="submit" class="os-btn os-btn-primary os-btn-sm">Create Coupon</button>
        </form>
    </section>

    <section class="os-card">
        <h3>Active &amp; Scheduled Coupons</h3>
        <table class="os-table os-mt-sm">
            <thead><tr><th>Code</th><th>Offer</th><th>Usage &amp; Status</th><th>Valid Until</th><th>Actions</th></tr></thead>
            <tbody>
                <?php foreach ($coupons ?? [] as $c): ?>
                    <tr>
                        <td><code><?= esc($c['code']) ?></code></td>
                        <td><?= esc($c['title']) ?><br><small class="os-muted"><?= $c['discount_type'] === 'percent' ? esc((string) $c['discount_value']) . '%' : esc(format_inr($c['discount_value'], false)) ?> off</small></td>
                        <td>
                            <?= esc((string) $c['times_used']) ?> / <?= esc((string) $c['usage_limit']) ?><br>
                            <span class="os-badge <?= (int) ($c['is_active'] ?? 1) === 1 ? 'os-badge-success' : 'os-badge-danger' ?>"><?= (int) ($c['is_active'] ?? 1) === 1 ? 'Active' : 'Revoked' ?></span>
                        </td>
                        <td><?= esc($c['valid_until']) ?></td>
                        <td>
                            <div class="os-action-row">
                                <details class="os-inline-edit">
                                    <summary class="os-btn os-btn-outline os-btn-sm">Edit</summary>
                                    <form action="<?= site_url('admin/membership/coupon/update/' . $c['id']) ?>" method="post" class="os-form os-inline-edit-panel">
                                        <?= csrf_field() ?>
                                        <input type="text" name="title" class="os-input" value="<?= esc($c['title'], 'attr') ?>" required>
                                        <div class="os-card-grid os-grid-2">
                                            <select name="discount_type" class="os-input">
                                                <option value="percent" <?= $c['discount_type'] === 'percent' ? 'selected' : '' ?>>Percent (%)</option>
                                                <option value="fixed" <?= $c['discount_type'] === 'fixed' ? 'selected' : '' ?>>Fixed (₹)</option>
                                            </select>
                                            <input type="number" step="0.01" name="discount_value" class="os-input" value="<?= esc((string) $c['discount_value'], 'attr') ?>" required>
                                        </div>
                                        <div class="os-card-grid os-grid-2">
                                            <input type="number" step="0.01" name="min_order_amount" class="os-input" value="<?= esc((string) $c['min_order_amount'], 'attr') ?>" required>
                                            <input type="number" name="usage_limit" class="os-input" value="<?= esc((string) $c['usage_limit'], 'attr') ?>" required>
                                        </div>
                                        <div class="os-card-grid os-grid-2">
                                            <input type="date" name="valid_from" class="os-input" value="<?= esc($c['valid_from'], 'attr') ?>" required>
                                            <input type="date" name="valid_until" class="os-input" value="<?= esc($c['valid_until'], 'attr') ?>" required>
                                        </div>
                                        <button type="submit" class="os-btn os-btn-primary os-btn-sm">Save Coupon</button>
                                    </form>
                                </details>
                                <form action="<?= site_url('admin/membership/coupon/revoke/' . $c['id']) ?>" method="post" class="os-inline-form">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="os-btn os-btn-warn os-btn-sm"><?= (int) ($c['is_active'] ?? 1) === 1 ? 'Revoke' : 'Activate' ?></button>
                                </form>
                                <form action="<?= site_url('admin/membership/coupon/delete/' . $c['id']) ?>" method="post" class="os-inline-form">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="os-btn os-btn-danger os-btn-sm">Trash</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </section>
</div>

<div class="os-card-grid os-grid-2 os-mt-md">
    <section class="os-card">
        <h3>Credit Customer Membership Points</h3>
        <p class="os-muted"><small>Grant audited loyalty points (tiers auto-upgrade &amp; points sync immediately across Customer Dashboard and Reports).</small></p>
        <form action="<?= site_url('admin/membership/credit') ?>" method="post" class="os-form os-mt-sm">
            <?= csrf_field() ?>
            <div class="os-form-group">
                <label class="os-label">Customer *</label>
                <select name="customer_id" class="os-input" required>
                    <?php foreach ($customers ?? [] as $cust): ?>
                        <option value="<?= esc((string) $cust['id'], 'attr') ?>">
                            <?= esc($cust['customer_code'] . ' — ' . $cust['full_name'] . ' (' . ($cust['tier_name'] ?? 'Silver') . ', ' . ($cust['points_balance'] ?? 0) . ' pts)') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="os-card-grid os-grid-2">
                <input type="number" name="points" class="os-input" min="1" max="10000" value="100" placeholder="Bonus Points *" required>
                <input type="text" name="reason" class="os-input" placeholder="Reason e.g. Goodwill / Birthday Bonus *" required>
            </div>
            <button type="submit" class="os-btn os-btn-primary os-btn-sm">Credit Loyalty Points</button>
        </form>
    </section>

    <section class="os-card">
        <h3>Referral Programme Invites</h3>
        <?php if (empty($referrals)): ?>
            <p class="os-muted os-mt-sm">No referral invites recorded yet.</p>
        <?php else: ?>
            <table class="os-table os-mt-sm">
                <thead><tr><th>Referrer</th><th>Invited Email</th><th>Status</th><th>Action</th></tr></thead>
                <tbody>
                    <?php foreach ($referrals as $rf): ?>
                        <tr>
                            <td><?= esc($rf['referrer_name']) ?><br><small class="os-muted"><?= esc($rf['customer_code']) ?></small></td>
                            <td><?= esc($rf['referred_email']) ?></td>
                            <td>
                                <span class="os-badge <?= $rf['status'] === 'completed' ? 'os-badge-success' : 'os-badge-amber' ?>">
                                    <?= esc(ucfirst((string) $rf['status'])) ?>
                                </span>
                                <?php if ((int) $rf['bonus_awarded'] > 0): ?>
                                    <br><small class="os-muted">+<?= esc((string) $rf['bonus_awarded']) ?> pts</small>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($rf['status'] !== 'completed' && $rf['status'] !== 'revoked'): ?>
                                    <div class="os-action-row">
                                        <form action="<?= site_url('admin/membership/referral/complete/' . $rf['id']) ?>" method="post" class="os-inline-form">
                                            <?= csrf_field() ?>
                                            <button type="submit" class="os-btn os-btn-outline os-btn-sm">Approve &amp; Award Pts</button>
                                        </form>
                                        <form action="<?= site_url('admin/membership/referral/revoke/' . $rf['id']) ?>" method="post" class="os-inline-form">
                                            <?= csrf_field() ?>
                                            <button type="submit" class="os-btn os-btn-warn os-btn-sm">Revoke</button>
                                        </form>
                                    </div>
                                <?php else: ?>
                                    <small class="os-muted"><?= $rf['status'] === 'revoked' ? 'Revoked' : 'Awarded' ?></small>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </section>
</div>

<?= $this->endSection() ?>
