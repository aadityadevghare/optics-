<?php
/**
 * FILE: index.php
 *
 * PURPOSE:
 * Admin Billing, Pending WhatsApp Order Approvals, Counter Invoice Generation,
 * Delivery Status Updates, Returns, and Invoice History console.
 *
 * LOCATION:
 * app/Views/admin/billing/
 */
$pendingApprovals = array_values(array_filter(
    $orders ?? [],
    static fn (array $o): bool => ($o['payment_status'] ?? '') !== 'paid' && ! in_array($o['order_status'] ?? '', ['cancelled', 'returned'], true)
));
?>
<?= $this->extend('layouts/admin_layout') ?>

<?= $this->section('content') ?>

<!-- Pending WhatsApp Payment Approval Queue -->
<section class="os-card" style="margin-bottom: 1.25rem; border-left: 4px solid var(--os-amber);">
    <div class="os-health-header">
        <div>
            <span class="os-badge os-badge-amber">WhatsApp Desk (+91 9808393393) &bull; <?= count($pendingApprovals) ?> Pending</span>
            <h2 class="os-mt-sm">Customer Orders Awaiting Payment Verification &amp; Approval</h2>
            <p class="os-muted">Verify WhatsApp payment confirmation for these customer orders to unlock their official GST Tax Invoice and credit loyalty points.</p>
        </div>
    </div>

    <?php if (empty($pendingApprovals)): ?>
        <p class="os-muted os-mt-sm">All submitted customer orders have been verified and approved.</p>
    <?php else: ?>
        <table class="os-table os-mt-sm">
            <thead><tr><th>Order #</th><th>Customer</th><th>Fulfillment</th><th>Total</th><th>Status</th><th>Verify &amp; Approve</th></tr></thead>
            <tbody>
                <?php foreach ($pendingApprovals as $pOrd): ?>
                    <tr>
                        <td><strong><?= esc($pOrd['order_number']) ?></strong><br><small class="os-muted"><?= esc(date('d M, H:i', strtotime((string) $pOrd['created_at']))) ?></small></td>
                        <td><?= esc($pOrd['customer_name']) ?><br><small class="os-muted"><?= esc($pOrd['customer_code']) ?></small></td>
                        <td><?= esc(ucwords(str_replace('_', ' ', (string) $pOrd['fulfillment_type']))) ?></td>
                        <td><strong><?= esc(format_inr($pOrd['grand_total'])) ?></strong></td>
                        <td><span class="os-badge os-badge-amber"><?= esc(ucwords(str_replace('_', ' ', (string) $pOrd['order_status']))) ?></span></td>
                        <td>
                            <form action="<?= site_url('admin/orders/approve/' . $pOrd['id']) ?>" method="post" class="os-inline-form">
                                <?= csrf_field() ?>
                                <input type="text" name="payment_reference" class="os-input" placeholder="WA / UPI Ref (optional)" style="max-width: 155px;">
                                <button type="submit" class="os-btn os-btn-primary os-btn-sm">Approve Payment &amp; Issue Tax Invoice</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</section>

<div class="os-card-grid os-grid-2">
    <section class="os-card">
        <span class="os-badge os-badge-teal">Server-Validated Counter Billing</span>
        <h2 class="os-mt-sm">Generate Store Bill / Tax Invoice</h2>

        <form action="<?= site_url('admin/billing/create') ?>" method="post" class="os-form os-mt-sm" novalidate>
            <?= csrf_field() ?>

            <div class="os-form-group">
                <label class="os-label">Customer *</label>
                <select name="customer_id" class="os-input" required>
                    <?php foreach ($customers ?? [] as $cust): ?>
                        <option value="<?= esc((string) $cust['id'], 'attr') ?>"><?= esc($cust['customer_code'] . ' — ' . $cust['full_name'] . ' (' . ($cust['phone'] ?: $cust['email']) . ')') ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="os-card-grid os-grid-2">
                <div class="os-form-group">
                    <label class="os-label">Scan Barcode (Overrides Select)</label>
                    <input type="text" name="barcode_value" class="os-input" placeholder="e.g. OS8900000001">
                </div>
                <div class="os-form-group">
                    <label class="os-label">Or Select Product</label>
                    <select name="product_id" class="os-input">
                        <option value="0">-- Choose Frame / Lens --</option>
                        <?php foreach ($products ?? [] as $prod): ?>
                            <?php if ((int) $prod['is_active'] === 1): ?>
                                <option value="<?= esc((string) $prod['id'], 'attr') ?>"><?= esc($prod['sku'] . ' — ' . $prod['name'] . ' (' . format_inr($prod['selling_price'], false) . ')') ?></option>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="os-card-grid os-grid-3">
                <div class="os-form-group">
                    <label class="os-label">Quantity *</label>
                    <input type="number" name="quantity" class="os-input" value="1" min="1" required>
                </div>
                <div class="os-form-group">
                    <label class="os-label">Lens Package</label>
                    <select name="lens_option" class="os-input">
                        <?php foreach (\App\Models\OrderModel::LENS_OPTIONS as $key => $meta): ?>
                            <option value="<?= esc($key, 'attr') ?>"><?= esc($meta['label']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="os-form-group">
                    <label class="os-label">Payment Method *</label>
                    <select name="payment_method" class="os-input">
                        <option value="cash">Cash</option>
                        <option value="card_pos">Card POS</option>
                        <option value="upi_reference">UPI</option>
                    </select>
                </div>
            </div>

            <div class="os-card-grid os-grid-2">
                <input type="text" name="coupon_code" class="os-input" placeholder="Coupon Code (e.g. OPTICAL10)">
                <input type="text" name="payment_reference" class="os-input" placeholder="Payment Ref / Last 4 digits">
            </div>
            <input type="text" name="notes" class="os-input" placeholder="Optional counter billing note">

            <button type="submit" class="os-btn os-btn-primary">Generate Bill &amp; Invoice</button>
        </form>
    </section>

    <section class="os-card">
        <h2>Recent Tax Invoices</h2>
        <?php if (empty($invoices)): ?>
            <p class="os-muted os-mt-sm">No invoices issued yet.</p>
        <?php else: ?>
            <table class="os-table os-mt-sm">
                <thead><tr><th>Invoice #</th><th>Customer</th><th>Total</th><th>Action</th></tr></thead>
                <tbody>
                    <?php foreach ($invoices as $inv): ?>
                        <tr>
                            <td><strong><?= esc($inv['invoice_number']) ?></strong><br><small class="os-muted"><?= esc($inv['order_number']) ?></small></td>
                            <td><?= esc($inv['customer_name']) ?></td>
                            <td><strong><?= esc(format_inr($inv['grand_total'])) ?></strong></td>
                            <td><a href="<?= site_url('admin/billing/invoice/' . $inv['id']) ?>" class="os-btn os-btn-outline os-btn-sm">View / Print</a></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </section>
</div>

<section class="os-card os-mt-md">
    <div class="os-health-header">
        <h3>All Store &amp; Online Orders &amp; Delivery Tracking</h3>
        <div class="os-hero-cta">
            <a href="<?= site_url('admin/notifications') ?>" class="os-btn os-btn-primary os-btn-sm">Notification Center (Web/Email/WA)</a>
            <a href="<?= site_url('admin/billing') ?>" class="os-btn os-btn-outline os-btn-sm">All</a>
            <a href="<?= site_url('admin/billing?status=pending_approval') ?>" class="os-btn os-btn-outline os-btn-sm">Pending Approval</a>
            <a href="<?= site_url('admin/billing?status=confirmed') ?>" class="os-btn os-btn-outline os-btn-sm">Approved</a>
            <a href="<?= site_url('admin/billing?status=shipped') ?>" class="os-btn os-btn-outline os-btn-sm">Shipped</a>
            <a href="<?= site_url('admin/billing?status=completed') ?>" class="os-btn os-btn-outline os-btn-sm">Delivered</a>
            <a href="<?= site_url('admin/billing?status=returned') ?>" class="os-btn os-btn-outline os-btn-sm">Returned</a>
        </div>
    </div>

    <table class="os-table os-mt-sm">
        <thead><tr><th>Order #</th><th>Channel</th><th>Customer</th><th>Total</th><th>Status &amp; Payment</th><th>Update Delivery / Return</th></tr></thead>
        <tbody>
            <?php foreach ($orders ?? [] as $ord): ?>
                <tr>
                    <td>
                        <strong><?= esc($ord['order_number']) ?></strong>
                        <?php if (! empty($ord['invoice_id'])): ?>
                            <br><a href="<?= site_url('admin/billing/invoice/' . $ord['invoice_id']) ?>"><small><?= esc($ord['invoice_number']) ?></small></a>
                        <?php endif; ?>
                    </td>
                    <td><?= esc(ucwords(str_replace('_', ' ', (string) $ord['order_channel']))) ?></td>
                    <td><?= esc($ord['customer_name']) ?></td>
                    <td><?= esc(format_inr($ord['grand_total'])) ?></td>
                    <td>
                        <span class="os-badge <?= ($ord['payment_status'] ?? '') === 'paid' ? 'os-badge-success' : 'os-badge-amber' ?>">
                            <?= esc(ucwords(str_replace('_', ' ', (string) $ord['order_status']))) ?>
                        </span>
                        <br><small class="os-muted"><?= esc(ucfirst((string) $ord['payment_status'])) ?></small>
                    </td>
                    <td>
                        <div class="os-action-row">
                            <form action="<?= site_url('admin/orders/status/' . $ord['id']) ?>" method="post" class="os-inline-form">
                                <?= csrf_field() ?>
                                <select name="order_status" class="os-input">
                                    <?php foreach (['pending_approval' => 'Pending Approval', 'confirmed' => 'Approved / Confirmed', 'processing' => 'Lens Crafting & QC', 'shipped' => 'Out for Delivery', 'completed' => 'Delivered', 'cancelled' => 'Cancelled', 'returned' => 'Returned'] as $st => $stLabel): ?>
                                        <option value="<?= $st ?>" <?= $ord['order_status'] === $st ? 'selected' : '' ?>><?= $stLabel ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <button type="submit" class="os-btn os-btn-outline os-btn-sm">Save</button>
                            </form>
                            <?php if (! in_array($ord['order_status'], ['cancelled', 'returned'], true)): ?>
                                <form action="<?= site_url('admin/orders/revoke/' . $ord['id']) ?>" method="post" class="os-inline-form">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="os-btn os-btn-warn os-btn-sm">Revoke</button>
                                </form>
                            <?php endif; ?>
                            <form action="<?= site_url('admin/orders/delete/' . $ord['id']) ?>" method="post" class="os-inline-form">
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

<?= $this->endSection() ?>
