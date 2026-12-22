<?php
/**
 * FILE: checkout.php
 *
 * PURPOSE:
 * Customer Checkout page collecting delivery address or studio pickup,
 * protected prescription attachment, loyalty points redemption, and confirming
 * orders directly to Optical Stop's WhatsApp order desk (+91 9808393393)
 * for payment verification and Admin Tax Invoice issuance.
 *
 * LOCATION:
 * app/Views/customer/orders/
 */
$errors = session()->getFlashdata('errors') ?? [];
?>
<?= $this->extend('layouts/customer_layout') ?>

<?= $this->section('content') ?>

<form action="<?= site_url('customer/orders/place') ?>" method="post" class="os-detail-grid" novalidate>
    <?= csrf_field() ?>

    <section class="os-card os-form">
        <h2>Delivery &amp; Prescription Options</h2>

        <div class="os-form-group">
            <label for="fulfillment_type" class="os-label">Fulfillment Method</label>
            <select id="fulfillment_type" name="fulfillment_type" class="os-input">
                <option value="delivery" <?= old('fulfillment_type', 'delivery') === 'delivery' ? 'selected' : '' ?>>Home Delivery</option>
                <option value="store_pickup" <?= old('fulfillment_type') === 'store_pickup' ? 'selected' : '' ?>>Store Pickup &amp; Fitting (Optical Stop Studio)</option>
            </select>
        </div>

        <?php if (! empty($addresses)): ?>
            <div class="os-form-group">
                <label for="address_id" class="os-label">Saved Delivery Address (or fill below for a new one)</label>
                <select id="address_id" name="address_id" class="os-input">
                    <option value="">-- Enter New Delivery Address Below --</option>
                    <?php foreach ($addresses as $addr): ?>
                        <option value="<?= esc((string) $addr['id'], 'attr') ?>" <?= (string) old('address_id') === (string) $addr['id'] ? 'selected' : '' ?>>
                            <?= esc($addr['label'] . ': ' . $addr['recipient_name'] . ', ' . $addr['address_line1'] . ', ' . $addr['city']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        <?php endif; ?>

        <div class="os-card-grid os-grid-2">
            <div class="os-form-group">
                <label for="recipient_name" class="os-label">Recipient Name</label>
                <input type="text" id="recipient_name" name="recipient_name" class="os-input"
                       value="<?= esc(old('recipient_name', $customer['full_name'] ?? '')) ?>">
                <?php if (! empty($errors['recipient_name'])): ?><span class="os-field-error"><?= esc($errors['recipient_name']) ?></span><?php endif; ?>
            </div>
            <div class="os-form-group">
                <label for="phone" class="os-label">Contact Phone</label>
                <input type="tel" id="phone" name="phone" class="os-input"
                       value="<?= esc(old('phone', $customer['phone'] ?? '')) ?>">
                <?php if (! empty($errors['phone'])): ?><span class="os-field-error"><?= esc($errors['phone']) ?></span><?php endif; ?>
            </div>
        </div>

        <div class="os-form-group">
            <label for="address_line1" class="os-label">Address Line 1</label>
            <input type="text" id="address_line1" name="address_line1" class="os-input" value="<?= esc(old('address_line1')) ?>" placeholder="House / Flat / Street">
            <?php if (! empty($errors['address_line1'])): ?><span class="os-field-error"><?= esc($errors['address_line1']) ?></span><?php endif; ?>
        </div>

        <div class="os-form-group">
            <label for="address_line2" class="os-label">Address Line 2 (Optional)</label>
            <input type="text" id="address_line2" name="address_line2" class="os-input" value="<?= esc(old('address_line2')) ?>" placeholder="Landmark / Area">
        </div>

        <div class="os-card-grid os-grid-3">
            <div class="os-form-group">
                <label for="city" class="os-label">City</label>
                <input type="text" id="city" name="city" class="os-input" value="<?= esc(old('city')) ?>">
                <?php if (! empty($errors['city'])): ?><span class="os-field-error"><?= esc($errors['city']) ?></span><?php endif; ?>
            </div>
            <div class="os-form-group">
                <label for="state" class="os-label">State</label>
                <input type="text" id="state" name="state" class="os-input" value="<?= esc(old('state')) ?>">
                <?php if (! empty($errors['state'])): ?><span class="os-field-error"><?= esc($errors['state']) ?></span><?php endif; ?>
            </div>
            <div class="os-form-group">
                <label for="postal_code" class="os-label">PIN / Postal Code</label>
                <input type="text" id="postal_code" name="postal_code" class="os-input" value="<?= esc(old('postal_code')) ?>">
                <?php if (! empty($errors['postal_code'])): ?><span class="os-field-error"><?= esc($errors['postal_code']) ?></span><?php endif; ?>
            </div>
        </div>

        <div class="os-form-group">
            <label for="prescription_id" class="os-label">Attach Saved Eye Prescription (Optional)</label>
            <select id="prescription_id" name="prescription_id" class="os-input">
                <option value="">No prescription attached / Frame only</option>
                <?php foreach ($prescriptions as $rx): ?>
                    <option value="<?= esc((string) $rx['id'], 'attr') ?>">
                        <?= esc($rx['patient_name'] . ' (' . $rx['prescription_type'] . ') — ' . ($rx['prescribed_date'] ?: 'Saved Rx')) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="os-info-strip">
            <strong>WhatsApp Order Verification (+91 9808393393):</strong>
            No web card or payment details are collected here. Placing your order forwards your complete itemized
            order directly to Optical Stop on <strong>WhatsApp (+91 9808393393)</strong> and sends it to Main Admin.
            Once Admin confirms payment, your official GST <strong>TAX INVOICE</strong> and loyalty points unlock automatically.
        </div>

        <div class="os-form-group">
            <label for="notes" class="os-label">Order / Fitting Notes</label>
            <input type="text" id="notes" name="notes" class="os-input" value="<?= esc(old('notes')) ?>" placeholder="e.g. Call before delivery or adjust temple curve">
        </div>
    </section>

    <aside class="os-card os-form">
        <h2>Final Order Summary</h2>
        <ul class="os-status-checklist">
            <?php foreach ($items as $item): ?>
                <li>
                    <strong><?= esc($item['name']) ?></strong> &times; <?= esc((string) $item['quantity']) ?><br>
                    <small class="os-muted"><?= esc($item['lens_label']) ?> &mdash; <?= esc(format_inr($item['line_total'])) ?></small>
                </li>
            <?php endforeach; ?>
        </ul>

        <div class="os-form-group os-mt-sm">
            <label for="redeem_points" class="os-label">
                Redeem Loyalty Points (Available: <?= esc((string) ($membership['points_balance'] ?? 0)) ?> pts, Min: <?= esc((string) ($membership['min_redeem_points'] ?? 50)) ?>)
            </label>
            <input type="number" id="redeem_points" name="redeem_points" class="os-input" min="0"
                   max="<?= esc((string) ($membership['points_balance'] ?? 0), 'attr') ?>" value="<?= esc(old('redeem_points', '0')) ?>">
        </div>

        <table class="os-table">
            <tbody>
                <tr><th>Subtotal</th><td><?= esc(format_inr($totals['subtotal'])) ?></td></tr>
                <tr><th>Member Discount</th><td>-<?= esc(format_inr($totals['member_discount'])) ?></td></tr>
                <tr><th>GST (12% — CGST 6% + SGST 6%)</th><td><?= esc(format_inr($totals['tax_amount'])) ?></td></tr>
                <tr><th>Estimated Payable</th><td><strong><?= esc(format_inr($totals['grand_total'])) ?></strong></td></tr>
            </tbody>
        </table>
        <p class="os-muted"><small>Final loyalty discount &amp; GST are computed securely on the server when you submit.</small></p>

        <button type="submit" class="os-btn os-btn-primary os-btn-block">Confirm Order &amp; Send on WhatsApp &rarr;</button>
        <a href="<?= site_url('customer/cart') ?>" class="os-btn os-btn-outline os-btn-block">Back to Cart</a>
    </aside>
</form>

<?= $this->endSection() ?>
