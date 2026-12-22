<?php
/**
 * FILE: index.php
 *
 * PURPOSE:
 * Customer Membership Card, tier rules, birthday reward claim, and referral
 * invitation view.
 *
 * LOCATION:
 * app/Views/customer/membership/
 */
$errors = session()->getFlashdata('errors') ?? [];
?>
<?= $this->extend('layouts/customer_layout') ?>

<?= $this->section('content') ?>

<div class="os-card-grid os-grid-2">
    <!-- Digital Membership Card -->
    <section class="os-card os-digital-card">
        <span class="os-badge os-badge-teal">DIGITAL MEMBERSHIP CARD</span>
        <h2 class="os-mt-sm"><?= esc($membership['tier_name'] ?? 'Silver') ?></h2>
        <p class="os-card-number"><?= esc($membership['membership_number'] ?? '') ?></p>
        <p>
            Member: <strong><?= esc($customer['full_name'] ?? '') ?></strong><br>
            Available Balance: <strong><?= esc((string) ($membership['points_balance'] ?? 0)) ?> Points</strong> &bull;
            Member Discount: <strong><?= esc((string) ($membership['member_discount_percent'] ?? 0)) ?>% OFF</strong><br>
            Referral Code: <code><?= esc($membership['referral_code'] ?? '') ?></code>
        </p>
        <a href="<?= site_url('customer/loyalty') ?>" class="os-btn os-btn-outline-light os-btn-sm">Open Points Wallet</a>
    </section>

    <!-- Birthday Reward & Referral Invite -->
    <section class="os-card os-form">
        <div>
            <span class="os-badge <?= ! empty($birthdayReward['eligible']) ? 'os-badge-success' : 'os-badge-amber' ?>">Birthday Benefit</span>
            <h3 class="os-mt-sm">Annual Birthday Bonus (<?= esc((string) ($birthdayReward['bonus_points'] ?? 0)) ?> pts)</h3>
            <p class="os-muted"><?= esc($birthdayReward['message'] ?? '') ?></p>
            <?php if (! empty($birthdayReward['eligible'])): ?>
                <form action="<?= site_url('customer/membership/claim-birthday') ?>" method="post">
                    <?= csrf_field() ?>
                    <button type="submit" class="os-btn os-btn-primary os-btn-sm">Claim Birthday Points</button>
                </form>
            <?php endif; ?>
        </div>

        <hr class="os-divider">

        <div>
            <h3>Refer a Friend (+<?= esc((string) ($membership['referral_bonus_points'] ?? 100)) ?> pts policy)</h3>
            <form action="<?= site_url('customer/membership/refer') ?>" method="post" class="os-form os-mt-sm" novalidate>
                <?= csrf_field() ?>
                <div class="os-form-group">
                    <label for="referred_email" class="os-label">Friend's Email Address</label>
                    <input type="email" id="referred_email" name="referred_email" class="os-input" value="<?= esc(old('referred_email')) ?>" placeholder="friend@example.com" required>
                    <?php if (! empty($errors['referred_email'])): ?><span class="os-field-error"><?= esc($errors['referred_email']) ?></span><?php endif; ?>
                </div>
                <button type="submit" class="os-btn os-btn-outline os-btn-sm">Record Referral Invite</button>
            </form>
        </div>
    </section>
</div>

<!-- Membership Tiers -->
<section class="os-card os-mt-md">
    <h2>Optical Stop Membership Tiers &amp; Rules</h2>
    <table class="os-table os-mt-sm">
        <thead>
            <tr>
                <th>Tier</th>
                <th>Qualification</th>
                <th>Member Discount</th>
                <th>Points / ₹100</th>
                <th>Birthday Bonus</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($rewardRules ?? [] as $rule): ?>
                <tr>
                    <td><strong><?= esc($rule['tier_name']) ?></strong></td>
                    <td><?= esc((string) $rule['min_lifetime_points']) ?>+ lifetime pts</td>
                    <td><?= esc((string) $rule['member_discount_percent']) ?>%</td>
                    <td><?= esc((string) $rule['points_per_100_inr']) ?> pts</td>
                    <td><?= esc((string) $rule['birthday_bonus_points']) ?> pts</td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</section>

<?php if (! empty($referrals)): ?>
<section class="os-card os-mt-md">
    <h3>Your Referral Invitations</h3>
    <table class="os-table os-mt-sm">
        <thead><tr><th>Email</th><th>Status</th><th>Date</th></tr></thead>
        <tbody>
            <?php foreach ($referrals as $ref): ?>
                <tr>
                    <td><?= esc($ref['referred_email']) ?></td>
                    <td><span class="os-badge os-badge-navy"><?= esc(ucfirst((string) $ref['status'])) ?></span></td>
                    <td><?= esc($ref['created_at']) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</section>
<?php endif; ?>

<?= $this->endSection() ?>
