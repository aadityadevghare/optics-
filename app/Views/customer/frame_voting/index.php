<?php
/**
 * FILE: index.php
 *
 * PURPOSE:
 * Customer Family Frame Voting manager allowing customers to shortlist 2–4
 * frames, attach saved Virtual Try-On snapshots, generate expiring shareable
 * links, share easily via WhatsApp / Email, and review live family vote tallies.
 *
 * LOCATION:
 * app/Views/customer/frame_voting/
 */
$errors = session()->getFlashdata('errors') ?? [];
?>
<?= $this->extend('layouts/customer_layout') ?>

<?= $this->section('content') ?>

<div class="os-card-grid os-grid-2">
    <section class="os-card">
        <span class="os-badge os-badge-teal">Share With Family</span>
        <h2 class="os-mt-sm">Create Family Frame Poll</h2>
        <p class="os-muted">Pick 2 to 4 frames, include your Virtual Try-On photos, and share a private voting link with friends and family.</p>

        <form action="<?= site_url('customer/frame-voting/create') ?>" method="post" class="os-form os-mt-sm" novalidate>
            <?= csrf_field() ?>
            <div class="os-card-grid os-grid-2">
                <div class="os-form-group">
                    <label class="os-label">Poll Title *</label>
                    <input type="text" name="title" class="os-input" value="<?= esc(old('title', 'Which frame suits me best?')) ?>" required>
                    <?php if (! empty($errors['title'])): ?><span class="os-field-error"><?= esc($errors['title']) ?></span><?php endif; ?>
                </div>
                <div class="os-form-group">
                    <label class="os-label">Expires After (Days, 1–14) *</label>
                    <input type="number" name="valid_days" class="os-input" min="1" max="14" value="<?= esc(old('valid_days', '7')) ?>" required>
                </div>
            </div>

            <div class="os-form-group">
                <label class="os-label">Select 2 to 4 Frames *</label>
                <div class="os-card-grid os-grid-2">
                    <?php foreach (array_slice($products ?? [], 0, 12) as $prod): ?>
                        <?php $hasTryOn = ! empty($tryonSnapshots[(int) $prod['id']]); ?>
                        <label class="os-checkbox-label">
                            <input type="checkbox" name="product_ids[]" value="<?= esc((string) $prod['id'], 'attr') ?>">
                            <span>
                                <?= esc($prod['name']) ?> (<?= esc(format_inr($prod['selling_price'], false)) ?>)
                                <?php if ($hasTryOn): ?>
                                    <span class="os-badge os-badge-success">Try-On Saved</span>
                                <?php endif; ?>
                            </span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>

            <label class="os-checkbox-label">
                <input type="hidden" name="attach_tryons" value="0">
                <input type="checkbox" name="attach_tryons" value="1" checked>
                <span>Automatically attach my saved Virtual Try-On photos to matching poll frames</span>
            </label>

            <button type="submit" class="os-btn os-btn-primary">Generate Shareable Voting Link</button>
        </form>

        <!-- Saved Try-On Previews + Manual Upload Option -->
        <div class="os-mt-md">
            <h3>Saved Try-On Snapshots (<?= esc((string) count($tryonSnapshots ?? [])) ?>)</h3>
            <?php if (! empty($tryonSnapshots)): ?>
                <div class="os-hero-cta os-mt-sm">
                    <?php foreach ($tryonSnapshots as $snap): ?>
                        <img src="<?= esc(base_url($snap['image_path']), 'attr') ?>" alt="Saved Virtual Try-On" style="height: 76px; border-radius: 8px; border: 1px solid #cbd5e1;">
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p class="os-muted"><small>Try any frame via <strong>3D Camera Try-On</strong> on its product page and click <em>Save for Family Vote</em>, or upload a try-on photo below.</small></p>
            <?php endif; ?>

            <form action="<?= site_url('customer/frame-voting/save-tryon') ?>" method="post" enctype="multipart/form-data" class="os-form os-mt-sm">
                <?= csrf_field() ?>
                <div class="os-card-grid os-grid-2">
                    <select name="product_id" class="os-input" required>
                        <option value="">-- Frame for Try-On Photo --</option>
                        <?php foreach ($products ?? [] as $prod): ?>
                            <option value="<?= esc((string) $prod['id'], 'attr') ?>"><?= esc($prod['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <input type="file" name="tryon_file" accept="image/jpeg,image/png" class="os-input" required>
                </div>
                <button type="submit" class="os-btn os-btn-outline os-btn-sm">Upload Try-On Snapshot</button>
            </form>
        </div>
    </section>

    <section class="os-card">
        <h2>My Voting Polls &amp; Easy Sharing</h2>
        <?php if (empty($polls)): ?>
            <p class="os-muted os-mt-sm">You haven't created any family voting polls yet.</p>
        <?php else: ?>
            <div class="os-form os-mt-sm">
                <?php foreach ($polls as $poll): ?>
                    <?php
                        $pollUrl   = site_url('vote/' . $poll['share_token']);
                        $shareText = 'Help me choose my next eyewear at Optical Stop! Vote here (' . $poll['title'] . '): ' . $pollUrl;
                        $waShare   = 'https://wa.me/?text=' . rawurlencode($shareText);
                        $mailShare = 'mailto:?subject=' . rawurlencode('Vote on my new frames — Optical Stop') . '&body=' . rawurlencode($shareText);
                    ?>
                    <article class="os-spec-pill">
                        <div class="os-health-header">
                            <strong><?= esc($poll['title']) ?></strong>
                            <span class="os-badge <?= ! empty($poll['is_expired']) ? 'os-badge-danger' : 'os-badge-success' ?>">
                                <?= ! empty($poll['is_expired']) ? 'Expired' : esc((string) $poll['total_votes']) . ' Vote(s)' ?>
                            </span>
                        </div>
                        <small class="os-muted">
                            Expires: <?= esc($poll['expires_at']) ?><br>
                            Share URL: <a href="<?= esc($pollUrl, 'attr') ?>" target="_blank"><code><?= esc($pollUrl) ?></code></a>
                        </small>

                        <div class="os-hero-cta os-mt-sm">
                            <a href="<?= esc($waShare, 'attr') ?>" target="_blank" rel="noopener" class="os-btn os-btn-primary os-btn-sm">Share on WhatsApp</a>
                            <a href="<?= esc($mailShare, 'attr') ?>" class="os-btn os-btn-outline os-btn-sm">Share via Email</a>
                            <a href="<?= esc($pollUrl, 'attr') ?>" target="_blank" class="os-btn os-btn-outline os-btn-sm">Open Poll</a>
                        </div>

                        <div class="os-form os-mt-sm">
                            <?php foreach ($poll['items'] ?? [] as $item): ?>
                                <div>
                                    <div class="os-form-row-between">
                                        <span>
                                            <?= esc($item['name']) ?>
                                            <?php if (! empty($item['tryon_image_path'])): ?>
                                                <span class="os-badge os-badge-teal">With Try-On Photo</span>
                                            <?php endif; ?>
                                        </span>
                                        <strong><?= esc((string) $item['vote_count']) ?> (<?= esc((string) $item['vote_percent']) ?>%)</strong>
                                    </div>
                                    <div class="os-bar-track"><div class="os-bar-fill" style="width: <?= esc((string) $item['vote_percent'], 'attr') ?>%;"></div></div>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <?php if (! empty($poll['votes'])): ?>
                            <div class="os-mt-sm">
                                <small><strong>Family Notes:</strong></small>
                                <?php foreach (array_slice($poll['votes'], 0, 3) as $v): ?>
                                    <div><small class="os-muted">&bull; <strong><?= esc($v['voter_name']) ?>:</strong> <?= esc($v['voter_comment'] ?: 'Voted!') ?></small></div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
</div>

<?= $this->endSection() ?>