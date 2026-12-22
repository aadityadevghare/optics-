<?php
/**
 * FILE: index.php
 *
 * PURPOSE:
 * Customer Personal Style DNA quiz, shareable Style DNA Card, and Intelligent
 * Product Recommendations view.
 *
 * LOCATION:
 * app/Views/customer/style_dna/
 */
$selectedShapes    = ! empty($profile['preferred_shapes']) ? array_map('trim', explode(',', (string) $profile['preferred_shapes'])) : ['Rectangle'];
$selectedColors    = ! empty($profile['preferred_colors']) ? array_map('trim', explode(',', (string) $profile['preferred_colors'])) : ['Matte Black'];
$selectedOccasions = ! empty($profile['occasions']) ? array_map('trim', explode(',', (string) $profile['occasions'])) : ['Office & Screen'];
?>
<?= $this->extend('layouts/customer_layout') ?>

<?= $this->section('content') ?>

<div class="os-card-grid os-grid-2">
    <section class="os-card">
        <h2>Build Your Personal Style DNA</h2>
        <form action="<?= site_url('customer/style-dna/save') ?>" method="post" class="os-form os-mt-sm">
            <?= csrf_field() ?>

            <div class="os-form-group">
                <label class="os-label">Preferred Frame Shapes</label>
                <div class="os-card-grid os-grid-3">
                    <?php foreach (['Rectangle', 'Round', 'Cat-Eye', 'Aviator', 'Wayfarer', 'Rimless'] as $shape): ?>
                        <label class="os-checkbox-label">
                            <input type="checkbox" name="preferred_shapes[]" value="<?= $shape ?>" <?= in_array($shape, $selectedShapes, true) ? 'checked' : '' ?>>
                            <span><?= $shape ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="os-form-group">
                <label class="os-label">Preferred Colours</label>
                <div class="os-card-grid os-grid-3">
                    <?php foreach (['Matte Black', 'Tortoise Brown', 'Gunmetal Silver', 'Brushed Gold', 'Crimson Burgundy', 'Cobalt Blue'] as $col): ?>
                        <label class="os-checkbox-label">
                            <input type="checkbox" name="preferred_colors[]" value="<?= $col ?>" <?= in_array($col, $selectedColors, true) ? 'checked' : '' ?>>
                            <span><?= $col ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="os-card-grid os-grid-3">
                <div class="os-form-group">
                    <label class="os-label">Material</label>
                    <select name="preferred_material" class="os-input">
                        <?php foreach (['Acetate', 'Titanium', 'TR90', 'Stainless Steel'] as $mat): ?>
                            <option value="<?= $mat ?>" <?= ($profile['preferred_material'] ?? '') === $mat ? 'selected' : '' ?>><?= $mat ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="os-form-group">
                    <label class="os-label">Preferred Style</label>
                    <select name="preferred_style" class="os-input">
                        <?php foreach (['Classic Heritage', 'Minimalist Executive', 'Bold Statement', 'Featherweight Active'] as $st): ?>
                            <option value="<?= $st ?>" <?= ($profile['preferred_style'] ?? '') === $st ? 'selected' : '' ?>><?= $st ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="os-form-group">
                    <label class="os-label">Max Budget (₹)</label>
                    <input type="number" name="budget_max" class="os-input" min="500" step="100" value="<?= esc((string) ($profile['budget_max'] ?? '3500')) ?>">
                </div>
            </div>

            <div class="os-form-group">
                <label class="os-label">Occasion Preferences</label>
                <div class="os-card-grid os-grid-2">
                    <?php foreach (['Office & Screen', 'Everyday Casual', 'Driving & Outdoors', 'Formal Events'] as $occ): ?>
                        <label class="os-checkbox-label">
                            <input type="checkbox" name="occasions[]" value="<?= $occ ?>" <?= in_array($occ, $selectedOccasions, true) ? 'checked' : '' ?>>
                            <span><?= $occ ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>

            <button type="submit" class="os-btn os-btn-primary">Generate My Style DNA Card</button>
        </form>
    </section>

    <section class="os-card os-digital-card">
        <span class="os-badge os-badge-teal">PERSONAL STYLE DNA CARD</span>
        <?php if (! empty($profile)): ?>
            <h2 class="os-mt-sm"><?= esc($profile['archetype_name']) ?></h2>
            <p>
                <strong>Preferred Shapes:</strong> <?= esc($profile['preferred_shapes']) ?><br>
                <strong>Material &amp; Finish:</strong> <?= esc($profile['preferred_material']) ?> &bull; <?= esc($profile['preferred_colors']) ?><br>
                <strong>Style &amp; Budget:</strong> <?= esc($profile['preferred_style']) ?> (Up to <?= esc(format_inr($profile['budget_max'], false)) ?>)<br>
                <strong>Occasions:</strong> <?= esc($profile['occasions']) ?>
            </p>
            <p>
                Shareable Card: <a href="<?= site_url('style-dna/' . $profile['share_token']) ?>" target="_blank" style="color: #99f6e4;"><code><?= site_url('style-dna/' . $profile['share_token']) ?></code></a>
            </p>
        <?php else: ?>
            <h2 class="os-mt-sm">Style DNA Not Created Yet</h2>
            <p>Select your favourite frame shapes, materials, and occasions to generate your personalized Style DNA card.</p>
        <?php endif; ?>
    </section>
</div>

<?php if (! empty($recommendations)): ?>
<section class="os-mt-md">
    <h3>Intelligent Frame Recommendations for Your Style DNA</h3>
    <div class="os-card-grid os-grid-4 os-mt-sm">
        <?php foreach ($recommendations as $rec): ?>
            <div class="os-form">
                <?= view('customer/products/_product_card', ['product' => $rec]) ?>
                <?php if (! empty($rec['reason'])): ?>
                    <small class="os-muted"><?= esc($rec['reason']) ?></small>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>

<?= $this->endSection() ?>
