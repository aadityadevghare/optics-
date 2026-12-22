<?php
/**
 * FILE: cart.php
 *
 * PURPOSE:
 * Customer Shopping Cart view displaying line items, lens add-ons, quantity
 * controls, and server-calculated subtotal/member discount/GST estimates.
 *
 * LOCATION:
 * app/Views/customer/orders/
 */
?>
<?= $this->extend('layouts/customer_layout') ?>

<?= $this->section('content') ?>

<?php if (empty($items)): ?>
    <div class="os-card os-empty-state">
        <h2>Your Shopping Cart Is Empty</h2>
        <p class="os-muted">Explore spectacles, sunglasses, and contact lenses to get started.</p>
        <a href="<?= site_url('shop') ?>" class="os-btn os-btn-primary os-mt-sm">Browse Eyewear</a>
    </div>
<?php else: ?>
    <div class="os-detail-grid">
        <section class="os-card">
            <h2>Cart Items (<?= esc((string) count($items)) ?>)</h2>
            <table class="os-table os-mt-sm">
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>Unit Price</th>
                        <th>Qty</th>
                        <th>Line Total</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($items as $item): ?>
                        <tr>
                            <td>
                                <a href="<?= site_url('product/' . $item['slug']) ?>"><strong><?= esc($item['name']) ?></strong></a><br>
                                <small class="os-muted"><?= esc($item['brand_name']) ?> &bull; <?= esc($item['lens_label']) ?></small>
                            </td>
                            <td><?= esc(format_inr($item['unit_total'], false)) ?></td>
                            <td>
                                <form action="<?= site_url('customer/cart/update') ?>" method="post" class="os-inline-form">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="item_id" value="<?= esc((string) $item['id'], 'attr') ?>">
                                    <input type="number" name="quantity" value="<?= esc((string) $item['quantity'], 'attr') ?>" min="1" max="<?= esc((string) min(10, (int) $item['stock_qty']), 'attr') ?>" class="os-qty-input">
                                    <button type="submit" class="os-btn os-btn-outline os-btn-sm">Set</button>
                                </form>
                            </td>
                            <td><strong><?= esc(format_inr($item['line_total'], false)) ?></strong></td>
                            <td>
                                <form action="<?= site_url('customer/cart/remove') ?>" method="post" class="os-inline-form">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="item_id" value="<?= esc((string) $item['id'], 'attr') ?>">
                                    <button type="submit" class="os-btn os-btn-outline os-btn-sm">Remove</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </section>

        <aside class="os-card">
            <span class="os-badge os-badge-teal"><?= esc($membership['tier_name'] ?? 'Member') ?></span>
            <h2 class="os-mt-sm">Order Summary</h2>
            <table class="os-table os-mt-sm">
                <tbody>
                    <tr><th>Subtotal</th><td><?= esc(format_inr($totals['subtotal'])) ?></td></tr>
                    <tr><th>Member Discount (<?= esc((string) ($membership['member_discount_percent'] ?? 0)) ?>%)</th><td>-<?= esc(format_inr($totals['member_discount'])) ?></td></tr>
                    <tr><th>GST (12%)</th><td><?= esc(format_inr($totals['tax_amount'])) ?></td></tr>
                    <tr><th>Estimated Total</th><td><strong><?= esc(format_inr($totals['grand_total'])) ?></strong></td></tr>
                    <tr><th>Points You Will Earn</th><td><strong>+<?= esc((string) $totals['points_earned']) ?> pts</strong></td></tr>
                </tbody>
            </table>

            <a href="<?= site_url('customer/checkout') ?>" class="os-btn os-btn-primary os-btn-block os-mt-md">Proceed to Checkout</a>
            <a href="<?= site_url('shop') ?>" class="os-btn os-btn-outline os-btn-block os-mt-sm">Continue Shopping</a>
        </aside>
    </div>
<?php endif; ?>

<?= $this->endSection() ?>
