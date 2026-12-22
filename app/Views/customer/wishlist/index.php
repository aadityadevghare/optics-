<?php
/**
 * FILE: index.php
 *
 * PURPOSE:
 * Customer Saved Frames & Wishlist grid with quick Add-to-Cart and Remove forms.
 *
 * LOCATION:
 * app/Views/customer/wishlist/
 */
?>
<?= $this->extend('layouts/customer_layout') ?>

<?= $this->section('content') ?>

<?php if (empty($items)): ?>
    <div class="os-card os-empty-state">
        <h2>Your Wishlist Is Empty</h2>
        <p class="os-muted">Save frames you like while browsing so you can compare or order them later.</p>
        <a href="<?= site_url('shop') ?>" class="os-btn os-btn-primary os-mt-sm">Browse Eyewear</a>
    </div>
<?php else: ?>
    <div class="os-card-grid os-grid-3">
        <?php foreach ($items as $item): ?>
            <div class="os-form">
                <?= view('customer/products/_product_card', ['product' => $item]) ?>
                <div class="os-hero-cta">
                    <?php if ((int) ($item['stock_qty'] ?? 0) > 0): ?>
                        <form action="<?= site_url('customer/cart/add') ?>" method="post" class="os-inline-form">
                            <?= csrf_field() ?>
                            <input type="hidden" name="product_id" value="<?= esc((string) $item['id'], 'attr') ?>">
                            <button type="submit" class="os-btn os-btn-primary os-btn-sm">Move to Cart</button>
                        </form>
                    <?php endif; ?>
                    <form action="<?= site_url('customer/wishlist/remove') ?>" method="post" class="os-inline-form">
                        <?= csrf_field() ?>
                        <input type="hidden" name="product_id" value="<?= esc((string) $item['id'], 'attr') ?>">
                        <button type="submit" class="os-btn os-btn-outline os-btn-sm">Remove</button>
                    </form>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?= $this->endSection() ?>
