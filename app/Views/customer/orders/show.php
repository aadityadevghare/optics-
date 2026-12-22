<?php
/**
 * FILE: show.php
 *
 * PURPOSE:
 * Detailed Order Tracking view displaying WhatsApp order confirmation
 * redirect (+91 9808393393), live 5-step delivery timeline, Admin payment
 * approval status, unlocked Tax Invoice access, and Digital Frame Passports.
 *
 * LOCATION:
 * app/Views/customer/orders/
 */
$status       = (string) ($order['order_status'] ?? 'pending_approval');
$paymentState = (string) ($order['payment_status'] ?? 'pending');
$isPaid       = $paymentState === 'paid';
$isAborted    = in_array($status, ['cancelled', 'returned'], true);
$stages       = \App\Models\OrderModel::DELIVERY_STAGES;
$stageKeys    = array_column($stages, 'key');
$currentIdx   = array_search($status === 'pending' ? 'pending_approval' : $status, $stageKeys, true);
if ($currentIdx === false) {
    $currentIdx = 0;
}
?>
<?= $this->extend('layouts/customer_layout') ?>

<?= $this->section('content') ?>

<div class="os-card">
    <div class="os-health-header">
        <div>
            <span class="os-badge <?= $isPaid ? 'os-badge-success' : ($isAborted ? 'os-badge-danger' : 'os-badge-amber') ?>">
                <?= esc(ucwords(str_replace('_', ' ', $status))) ?>
            </span>
            <h2 class="os-mt-sm">Order <?= esc($order['order_number']) ?></h2>
            <p class="os-muted">
                Placed on <?= esc(date('d M Y, H:i', strtotime((string) $order['created_at']))) ?> &bull;
                Payment: <strong><?= $isPaid ? 'Verified & Approved by Admin' : 'Awaiting WhatsApp Payment & Admin Approval' ?></strong>
            </p>
        </div>
        <div class="os-hero-cta">
            <?php if ($isPaid && ! empty($order['invoice_id'])): ?>
                <a href="<?= site_url('customer/invoices/' . $order['invoice_id']) ?>" class="os-btn os-btn-primary os-btn-sm">View Official TAX INVOICE</a>
            <?php endif; ?>
            <?php if (! empty($whatsappUrl)): ?>
                <a href="<?= esc($whatsappUrl, 'attr') ?>" target="_blank" rel="noopener" class="os-btn os-btn-outline os-btn-sm">Send Order on WhatsApp (+91 9808393393)</a>
            <?php endif; ?>
            <a href="<?= site_url('customer/orders') ?>" class="os-btn os-btn-outline os-btn-sm">All Orders</a>
        </div>
    </div>

    <?php if (! $isPaid && ! $isAborted && ! empty($whatsappUrl)): ?>
        <div class="os-info-strip os-mt-md">
            <div>
                <strong>Step 1 Complete! Complete Payment via WhatsApp (+91 9808393393):</strong>
                Your full order details have been recorded for Admin verification. Click below to send your order summary
                to Optical Stop on WhatsApp. Once payment is verified &amp; approved by Main Admin, your official
                <strong>TAX INVOICE</strong> and loyalty points unlock automatically.
            </div>
            <div class="os-hero-cta os-mt-sm">
                <a id="os-wa-order-launch" href="<?= esc($whatsappUrl, 'attr') ?>" target="_blank" rel="noopener" class="os-btn os-btn-primary os-btn-sm">
                    Open WhatsApp (+91 9808393393) &amp; Send Order &rarr;
                </a>
            </div>
        </div>
        <?php if (! empty($autoOpenWa)): ?>
            <script>
                (function () {
                    var waLink = document.getElementById("os-wa-order-launch");
                    if (waLink) {
                        window.open(waLink.href, "_blank", "noopener");
                    }
                })();
            </script>
        <?php endif; ?>
    <?php endif; ?>

    <!-- Live 5-Step Delivery Progress Tracker -->
    <div class="os-mt-md">
        <h3>Delivery &amp; Approval Tracking</h3>
        <?php if ($isAborted): ?>
            <div class="os-alert os-alert-warning os-mt-sm">
                <p class="os-alert-text">This order is currently marked <strong><?= esc(ucfirst($status)) ?></strong>.</p>
            </div>
        <?php else: ?>
            <div class="os-track-steps os-mt-sm">
                <?php foreach ($stages as $idx => $st): ?>
                    <?php
                        $stepState = $idx < $currentIdx ? 'is-done' : ($idx === $currentIdx ? 'is-current' : 'is-upcoming');
                    ?>
                    <div class="os-track-step <?= $stepState ?>">
                        <span class="os-track-dot"><?= $idx < $currentIdx ? '✓' : ($idx + 1) ?></span>
                        <strong><?= esc($st['label']) ?></strong>
                        <small><?= esc($st['sub']) ?></small>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <div class="os-card-grid os-grid-2 os-mt-md">
        <div class="os-spec-pill">
            <small>Fulfillment &amp; Delivery Details</small>
            <strong><?= esc(ucwords(str_replace('_', ' ', (string) $order['fulfillment_type']))) ?></strong>
            <span class="os-muted"><?= esc($order['shipping_address_text'] ?? 'Store Counter') ?></span>
        </div>
        <div class="os-spec-pill">
            <small>Membership Loyalty Impact</small>
            <strong>+<?= esc((string) $order['points_earned']) ?> pts <?= $isPaid ? 'credited' : '(credits on Admin approval)' ?></strong>
            <span class="os-muted">Points redeemed on this order: <?= esc((string) $order['points_redeemed']) ?> pts</span>
        </div>
    </div>

    <h3 class="os-mt-md">Ordered Items</h3>
    <table class="os-table os-mt-sm">
        <thead>
            <tr>
                <th>Item</th>
                <th>SKU</th>
                <th>Unit Total</th>
                <th>Qty</th>
                <th>Line Total</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($order['items'] ?? [] as $item): ?>
                <tr>
                    <td>
                        <strong><?= esc($item['product_name']) ?></strong><br>
                        <small class="os-muted">Lens: <?= esc(\App\Models\OrderModel::LENS_OPTIONS[$item['lens_option']]['label'] ?? $item['lens_option']) ?></small>
                    </td>
                    <td><code><?= esc($item['sku']) ?></code></td>
                    <td><?= esc(format_inr($item['unit_price'])) ?></td>
                    <td><?= esc((string) $item['quantity']) ?></td>
                    <td><strong><?= esc(format_inr($item['line_total'])) ?></strong></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <table class="os-table os-mt-md">
        <tbody>
            <tr><th>Subtotal</th><td><?= esc(format_inr($order['subtotal'])) ?></td></tr>
            <tr><th>Member Discount</th><td>-<?= esc(format_inr($order['member_discount'])) ?></td></tr>
            <tr><th>Loyalty Points Discount</th><td>-<?= esc(format_inr($order['points_discount'])) ?></td></tr>
            <tr><th>GST (12% &mdash; CGST 6% + SGST 6%)</th><td><?= esc(format_inr($order['tax_amount'])) ?></td></tr>
            <tr><th>Grand Total</th><td><strong><?= esc(format_inr($order['grand_total'])) ?></strong></td></tr>
        </tbody>
    </table>

    <?php if (! empty($order['passports'])): ?>
        <div class="os-mt-md">
            <h3>Digital Frame Passports</h3>
            <ul class="os-status-checklist os-mt-sm">
                <?php foreach ($order['passports'] as $pas): ?>
                    <li class="is-done">
                        <strong><?= esc($pas['product_name']) ?></strong> &mdash;
                        <code><?= esc($pas['passport_code']) ?></code>
                        <a href="<?= site_url('passport/' . $pas['passport_code']) ?>" target="_blank" class="os-btn os-btn-outline os-btn-sm">Open Passport</a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>
</div>

<?= $this->endSection() ?>
