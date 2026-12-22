<?php
/**
 * FILE: loyalty.php
 *
 * PURPOSE:
 * Customer Loyalty Points Wallet showing earned/redeemed totals, ledger
 * transactions, and order redemption history.
 *
 * LOCATION:
 * app/Views/customer/membership/
 */
?>
<?= $this->extend('layouts/customer_layout') ?>

<?= $this->section('content') ?>

<div class="os-card-grid os-grid-3">
    <article class="os-card">
        <span class="os-badge os-badge-teal">Available Points</span>
        <h2 class="os-mt-sm"><?= esc((string) ($membership['points_balance'] ?? 0)) ?> pts</h2>
        <p class="os-muted">1 pt = <?= esc(format_inr($membership['point_value_inr'] ?? 1)) ?> at checkout (min <?= esc((string) ($membership['min_redeem_points'] ?? 50)) ?> pts)</p>
    </article>
    <article class="os-card">
        <span class="os-badge os-badge-success">Total Earned</span>
        <h2 class="os-mt-sm"><?= esc((string) $earnedTotal) ?> pts</h2>
        <p class="os-muted">Lifetime earned across purchases &amp; rewards</p>
    </article>
    <article class="os-card">
        <span class="os-badge os-badge-navy">Total Redeemed</span>
        <h2 class="os-mt-sm"><?= esc((string) $redeemedTotal) ?> pts</h2>
        <p class="os-muted">Points applied toward eyewear orders</p>
    </article>
</div>

<section class="os-card os-mt-md">
    <h2>Reward Points Ledger</h2>
    <?php if (empty($transactions)): ?>
        <p class="os-muted os-mt-sm">No loyalty transactions recorded yet.</p>
    <?php else: ?>
        <table class="os-table os-mt-sm">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Type</th>
                    <th>Points</th>
                    <th>Balance After</th>
                    <th>Description</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($transactions as $txn): ?>
                    <tr>
                        <td><?= esc($txn['created_at']) ?></td>
                        <td><span class="os-badge <?= (int) $txn['points'] >= 0 ? 'os-badge-success' : 'os-badge-amber' ?>"><?= esc(ucfirst((string) $txn['transaction_type'])) ?></span></td>
                        <td><strong><?= (int) $txn['points'] >= 0 ? '+' . esc((string) $txn['points']) : esc((string) $txn['points']) ?></strong></td>
                        <td><?= esc((string) $txn['balance_after']) ?></td>
                        <td><?= esc($txn['description']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</section>

<?= $this->endSection() ?>
