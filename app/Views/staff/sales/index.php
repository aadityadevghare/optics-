<?php
/**
 * FILE: index.php
 *
 * PURPOSE:
 * Staff Counter Sales, Billing, Order Fulfillment Updates, and Personal Sales Summary.
 *
 * LOCATION:
 * app/Views/staff/sales/
 */
?>
<?= $this->extend('layouts/staff_layout') ?>

<?= $this->section('content') ?>

<div class="os-card-grid os-grid-3">
    <article class="os-card"><span class="os-badge os-badge-teal">My Bills Processed</span><h2 class="os-mt-sm"><?= esc((string) ($salesSummary['total_bills'] ?? 0)) ?></h2></article>
    <article class="os-card"><span class="os-badge os-badge-amber">My Today's Sales</span><h2 class="os-mt-sm"><?= esc(format_inr($salesSummary['today_sales'] ?? 0, false)) ?></h2></article>
    <article class="os-card"><span class="os-badge os-badge-navy">My Total Counter Sales</span><h2 class="os-mt-sm"><?= esc(format_inr($salesSummary['total_sales'] ?? 0, false)) ?></h2></article>
</div>

<div class="os-card-grid os-grid-2 os-mt-md">
    <section class="os-card">
        <h2>Process Counter Sale / Bill</h2>
        <form action="<?= site_url('staff/sales/bill') ?>" method="post" class="os-form os-mt-sm">
            <?= csrf_field() ?>
            <div class="os-form-group">
                <label class="os-label">Customer *</label>
                <select name="customer_id" class="os-input" required>
                    <?php foreach ($customers ?? [] as $cust): ?>
                        <option value="<?= esc((string) $cust['id'], 'attr') ?>"><?= esc($cust['customer_code'] . ' — ' . $cust['full_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="os-card-grid os-grid-2">
                <input type="text" name="barcode_value" class="os-input" placeholder="Scan Barcode (e.g. OS8900000001)">
                <select name="product_id" class="os-input">
                    <option value="0">-- Or Select Product --</option>
                    <?php foreach ($products ?? [] as $prod): ?>
                        <?php if ((int) $prod['is_active'] === 1): ?>
                            <option value="<?= esc((string) $prod['id'], 'attr') ?>"><?= esc($prod['sku'] . ' — ' . $prod['name'] . ' (' . format_inr($prod['selling_price'], false) . ')') ?></option>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="os-card-grid os-grid-3">
                <input type="number" name="quantity" class="os-input" value="1" min="1" required>
                <select name="lens_option" class="os-input">
                    <?php foreach (\App\Models\OrderModel::LENS_OPTIONS as $key => $meta): ?>
                        <option value="<?= esc($key, 'attr') ?>"><?= esc($meta['label']) ?></option>
                    <?php endforeach; ?>
                </select>
                <select name="payment_method" class="os-input">
                    <option value="cash">Cash</option>
                    <option value="card_pos">Card POS</option>
                    <option value="upi_reference">UPI</option>
                </select>
            </div>
            <div class="os-card-grid os-grid-2">
                <input type="text" name="coupon_code" class="os-input" placeholder="Coupon Code (Optional)">
                <input type="text" name="payment_reference" class="os-input" placeholder="Payment Ref">
            </div>
            <input type="text" name="notes" class="os-input" placeholder="Counter note">
            <button type="submit" class="os-btn os-btn-primary">Complete Sale &amp; Issue Invoice</button>
        </form>
    </section>

    <section class="os-card">
        <h2>My Recent Counter Bills</h2>
        <?php if (empty($mySales)): ?>
            <p class="os-muted os-mt-sm">No counter sales processed yet.</p>
        <?php else: ?>
            <table class="os-table os-mt-sm">
                <thead><tr><th>Order / Invoice</th><th>Customer</th><th>Total</th><th>Print</th></tr></thead>
                <tbody>
                    <?php foreach ($mySales as $sale): ?>
                        <tr>
                            <td><strong><?= esc($sale['order_number']) ?></strong><br><small><?= esc($sale['invoice_number'] ?? '') ?></small></td>
                            <td><?= esc($sale['customer_name']) ?></td>
                            <td><?= esc(format_inr($sale['grand_total'])) ?></td>
                            <td>
                                <?php if (! empty($sale['invoice_id'])): ?>
                                    <a href="<?= site_url('staff/sales/invoice/' . $sale['invoice_id']) ?>" class="os-btn os-btn-outline os-btn-sm">Invoice</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </section>
</div>

<?php if (! empty($pendingOrders)): ?>
<section class="os-card os-mt-md">
    <h3>Active Orders Ready for Store Processing</h3>
    <table class="os-table os-mt-sm">
        <thead><tr><th>Order #</th><th>Customer</th><th>Total</th><th>Update Status</th></tr></thead>
        <tbody>
            <?php foreach ($pendingOrders as $ord): ?>
                <tr>
                    <td><strong><?= esc($ord['order_number']) ?></strong></td>
                    <td><?= esc($ord['customer_name']) ?></td>
                    <td><?= esc(format_inr($ord['grand_total'])) ?></td>
                    <td>
                        <form action="<?= site_url('staff/sales/order-status/' . $ord['id']) ?>" method="post" class="os-inline-form">
                            <?= csrf_field() ?>
                            <select name="order_status" class="os-input">
                                <option value="confirmed" <?= $ord['order_status'] === 'confirmed' ? 'selected' : '' ?>>Confirmed</option>
                                <option value="processing" <?= $ord['order_status'] === 'processing' ? 'selected' : '' ?>>Processing</option>
                                <option value="completed" <?= $ord['order_status'] === 'completed' ? 'selected' : '' ?>>Completed</option>
                            </select>
                            <button type="submit" class="os-btn os-btn-outline os-btn-sm">Update</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</section>
<?php endif; ?>

<?= $this->endSection() ?>
