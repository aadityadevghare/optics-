<?php
/**
 * FILE: public_poll.php
 *
 * PURPOSE:
 * Public Family Frame Voting page (`/vote/{token}`) where friends and family
 * inspect candidate frames (including the customer's Virtual Try-On snapshots
 * when attached), click through to frame details, and cast a vote.
 *
 * LOCATION:
 * app/Views/customer/frame_voting/
 */
$pollUrl   = site_url('vote/' . $poll['share_token']);
$shareText = 'Help choose my next eyewear at Optical Stop! Vote here (' . $poll['title'] . '): ' . $pollUrl;
$waShare   = 'https://wa.me/?text=' . rawurlencode($shareText);
$mailShare = 'mailto:?subject=' . rawurlencode('Vote on frames — Optical Stop') . '&body=' . rawurlencode($shareText);
?>
<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>

<section class="os-section">
    <div class="os-container">
        <div class="os-health-header">
            <div>
                <span class="os-eyebrow">Family Frame Voting</span>
                <h1><?= esc($poll['title']) ?></h1>
                <p class="os-muted">
                    Total Votes: <strong><?= esc((string) $poll['total_votes']) ?></strong> &bull;
                    Valid Until: <?= esc($poll['expires_at']) ?>
                </p>
            </div>
            <div class="os-hero-cta">
                <?php if (! empty($poll['is_expired'])): ?>
                    <span class="os-badge os-badge-danger">Poll Expired</span>
                <?php else: ?>
                    <span class="os-badge os-badge-success">Voting Open</span>
                <?php endif; ?>
                <a href="<?= esc($waShare, 'attr') ?>" target="_blank" rel="noopener" class="os-btn os-btn-outline os-btn-sm">Share on WhatsApp</a>
                <a href="<?= esc($mailShare, 'attr') ?>" class="os-btn os-btn-outline os-btn-sm">Share via Email</a>
            </div>
        </div>

        <?php if (! empty($poll['is_expired'])): ?>
            <div class="os-card os-empty-state os-mt-md">
                <h2>This Voting Link Has Expired</h2>
                <p class="os-muted">Final vote results are shown below.</p>
            </div>
        <?php endif; ?>

        <form action="<?= site_url('vote/' . $poll['share_token']) ?>" method="post" class="os-mt-md">
            <?= csrf_field() ?>

            <div class="os-card-grid os-grid-3">
                <?php foreach ($poll['items'] ?? [] as $idx => $item): ?>
                    <article class="os-card os-product-card">
                        <a href="<?= site_url('product/' . $item['slug']) ?>" class="os-product-thumb">
                            <?php if (! empty($item['tryon_image_path'])): ?>
                                <img src="<?= esc(base_url($item['tryon_image_path']), 'attr') ?>" alt="<?= esc($item['name'] . ' — Tried On', 'attr') ?>">
                                <span class="os-discount-pill">Virtual Try-On Look</span>
                            <?php elseif (! empty($item['primary_image'])): ?>
                                <img src="<?= esc(base_url($item['primary_image']), 'attr') ?>" alt="<?= esc($item['name'], 'attr') ?>">
                            <?php endif; ?>
                        </a>

                        <?php if (! empty($item['tryon_image_path']) && ! empty($item['primary_image'])): ?>
                            <div class="os-form-row-between">
                                <small class="os-muted">Frame Reference:</small>
                                <a href="<?= site_url('product/' . $item['slug']) ?>">
                                    <img src="<?= esc(base_url($item['primary_image']), 'attr') ?>" alt="<?= esc($item['name'], 'attr') ?>" style="height: 36px; border-radius: 6px; border: 1px solid #e2e8f0;">
                                </a>
                            </div>
                        <?php endif; ?>

                        <h3><a href="<?= site_url('product/' . $item['slug']) ?>"><?= esc($item['name']) ?></a></h3>
                        <p class="os-product-specs-mini"><?= esc($item['brand_name']) ?> &bull; <?= esc($item['frame_shape']) ?> &bull; <?= esc($item['frame_color']) ?></p>
                        <strong><?= esc(format_inr($item['selling_price'], false)) ?></strong>

                        <div>
                            <div class="os-form-row-between"><small>Current Votes</small><small><?= esc((string) $item['vote_count']) ?> (<?= esc((string) $item['vote_percent']) ?>%)</small></div>
                            <div class="os-bar-track"><div class="os-bar-fill" style="width: <?= esc((string) $item['vote_percent'], 'attr') ?>%;"></div></div>
                        </div>

                        <?php if (empty($poll['is_expired'])): ?>
                            <label class="os-checkbox-label os-mt-sm">
                                <input type="radio" name="product_id" value="<?= esc((string) $item['id'], 'attr') ?>" <?= $idx === 0 ? 'checked' : '' ?>>
                                <span><strong>Vote for this frame</strong></span>
                            </label>
                        <?php endif; ?>
                    </article>
                <?php endforeach; ?>
            </div>

            <?php if (empty($poll['is_expired'])): ?>
                <div class="os-card os-form os-mt-md os-narrow">
                    <h3>Submit Your Vote</h3>
                    <div class="os-card-grid os-grid-2">
                        <input type="text" name="voter_name" class="os-input" placeholder="Your Name (e.g. Mom / Priya)">
                        <input type="text" name="voter_comment" class="os-input" placeholder="Quick comment (e.g. Suits your face!)">
                    </div>
                    <button type="submit" class="os-btn os-btn-primary">Cast My Vote</button>
                </div>
            <?php endif; ?>
        </form>
    </div>
</section>

<?= $this->endSection() ?>
