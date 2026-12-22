<?php
/**
 * FILE: public_card.php
 *
 * PURPOSE:
 * Public shareable Personal Style DNA card (`/style-dna/{token}`) displaying
 * style archetype and eyewear preferences without exposing private PII.
 *
 * LOCATION:
 * app/Views/customer/style_dna/
 */
?>
<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>

<section class="os-section">
    <div class="os-container os-narrow">
        <div class="os-card os-digital-card">
            <span class="os-badge os-badge-teal">OPTICAL STOP STYLE DNA</span>
            <h1 class="os-mt-sm"><?= esc($profile['display_first_name']) ?>'s Eyewear Identity: <?= esc($profile['archetype_name']) ?></h1>
            <p class="os-mt-sm">
                <strong>Shapes:</strong> <?= esc($profile['preferred_shapes']) ?><br>
                <strong>Colours:</strong> <?= esc($profile['preferred_colors']) ?><br>
                <strong>Material:</strong> <?= esc($profile['preferred_material']) ?><br>
                <strong>Style Mood:</strong> <?= esc($profile['preferred_style']) ?><br>
                <strong>Occasions:</strong> <?= esc($profile['occasions']) ?>
            </p>
            <a href="<?= site_url('shop') ?>" class="os-btn os-btn-outline-light os-btn-sm os-mt-sm">Explore Matching Frames</a>
        </div>
    </div>
</section>

<?= $this->endSection() ?>
