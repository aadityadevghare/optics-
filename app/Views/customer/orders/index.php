<?php
/**
 * FILE: index.php
 *
 * PURPOSE:
 * Customer Orders & Purchase History table with tracking and Digital Invoice links.
 *
 * LOCATION:
 * app/Views/customer/orders/
 */
?>
<?= $this->extend('layouts/customer_layout') ?>

<?= $this->section('content') ?>

<section class="os-card">
    <div class="os-health-header">
        <div>
            <h2>My Orders &amp; Purchase History</h2>
            <p class="os-muted">Track status updates and open itemized Digital Invoices.</p>
        </div>
        <a href="<?= site_url('shop') ?>" class="os-btn os-btn-primary os-btn-sm">Shop More Frames</a>
    </div>

    <?php if (empty($orders)): ?>
        <div class="os-empty-state">
            <h3>No Orders Placed Yet</h3>
            <p class="os-muted">When you complete an order online or at the store counter, it will appear here.</p>
            <a href="<?= site_url('shop') ?>" class="os-btn os-btn-outline os-mt-sm">Explore Catalog</a>
        </div>
    <?php else: ?>
        <table class="os-table os-mt-md">
            <thead>
                <tr>
                    <th>Order #</th>
                    <th>Date</th>
                    <th>Fulfillment</th>
                    <th>Status</th>
                    <th>Total</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($orders as $ord): ?>
                    <tr>
                        <td><strong><?= esc($ord['order_number']) ?></strong></td>
                        <td><?= esc(date('d M Y, H:i', strtotime((string) $ord['created_at']))) ?></td>
                        <td><?= esc(ucwords(str_replace('_', ' ', (string) $ord['fulfillment_type']))) ?></td>
                        <td><span class="os-badge os-badge-teal"><?= esc(ucfirst((string) $ord['order_status'])) ?></span></td>
                        <td><strong><?= esc(format_inr($ord['grand_total'])) ?></strong></td>
                        <td>
                            <a href="<?= site_url('customer/orders/' . $ord['order_number']) ?>" class="os-btn os-btn-outline os-btn-sm">Track</a>
                            <?php if (! empty($ord['invoice_id'])): ?>
                                <a href="<?= site_url('customer/invoices/' . $ord['invoice_id']) ?>" class="os-btn os-btn-outline os-btn-sm">Invoice</a>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</section>

<?= $this->endSection() ?>
