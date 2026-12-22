<?php
/**
 * FILE: _virtual_tryon.php
 *
 * PURPOSE:
 * Clean, Lenskart-style 3D & Contact Lens Camera Virtual Try-On interface (`virtual-tryon.js`)
 * featuring live webcam / selfie portrait fitting, smooth low-CPU face tracking,
 * dedicated iris-calibrated Contact Lens AR tints for contact-lens products,
 * `Erase Frame` / `Remove Lens` toggle, `- / +` sizing bar, and `Take Photo`
 * composite PNG download + Family Frame Voting save.
 *
 * LOCATION:
 * app/Views/customer/products/
 */
$isContactLens = (($product['category_slug'] ?? '') === 'contact-lenses')
    || stripos((string) ($product['frame_shape'] ?? ''), 'contact') !== false;

$colorLower = strtolower((string) ($product['frame_color'] ?? ''));
$defaultTint = match (true) {
    str_contains($colorLower, 'blue'), str_contains($colorLower, 'aqua')    => 'blue',
    str_contains($colorLower, 'green'), str_contains($colorLower, 'emerald') => 'green',
    str_contains($colorLower, 'hazel'), str_contains($colorLower, 'amber'), str_contains($colorLower, 'brown') => 'hazel',
    str_contains($colorLower, 'grey'), str_contains($colorLower, 'gray')     => 'grey',
    default => 'clear',
};
?>
<div class="os-mode-panel os-panel-vto">
    <div id="os-vto-stage"
         class="os-vto-stage <?= $isContactLens ? 'is-contact-mode' : '' ?>"
         data-product-name="<?= esc($product['name'], 'attr') ?>"
         data-slug="<?= esc($product['slug'], 'attr') ?>"
         data-shape="<?= esc($product['frame_shape'] ?? 'Rectangle', 'attr') ?>"
         data-material="<?= esc($product['frame_material'] ?? 'Acetate', 'attr') ?>"
         data-color="<?= esc($product['frame_color'] ?? 'Matte Black', 'attr') ?>"
         data-rim="<?= esc($product['rim_type'] ?? 'Full-Rim', 'attr') ?>"
         data-category="<?= esc($product['category_slug'] ?? 'spectacles', 'attr') ?>"
         data-is-contact="<?= $isContactLens ? '1' : '0' ?>"
         data-lens-tint="<?= esc($defaultTint, 'attr') ?>"
         data-lens-mm="<?= esc((string) ($product['lens_width_mm'] ?? 52), 'attr') ?>"
         data-bridge-mm="<?= esc((string) ($product['bridge_width_mm'] ?? 18), 'attr') ?>"
         data-temple-mm="<?= esc((string) ($product['temple_length_mm'] ?? 142), 'attr') ?>">
        <span id="os-vto-badge" class="os-360-badge"><?= $isContactLens ? 'Lens Try-On' : '3D Try-On' ?></span>

        <button type="button" id="os-vto-erase-btn" class="os-vto-erase-btn" hidden>
            <?= $isContactLens ? 'Remove Lens' : 'Erase Frame' ?>
        </button>

        <div id="os-vto-start-overlay" class="os-vto-start-overlay">
            <button type="button" id="os-vto-start-cam" class="os-btn os-btn-primary">
                <?= $isContactLens ? 'Start Contact Lens Try-On' : 'Start 3D Camera Try-On' ?>
            </button>
            <label class="os-vto-upload-link">
                or upload a selfie photo
                <input type="file" id="os-vto-photo-input" accept="image/*" hidden>
            </label>
        </div>

        <div id="os-vto-noface-alert" class="os-vto-noface-alert" hidden>
            <strong>No Face Detected</strong>
            <span><?= $isContactLens ? 'Look directly into the camera with good lighting to align lenses.' : 'Center your face in front of the camera to fit frames.' ?></span>
        </div>

        <div class="os-vto-guide" aria-hidden="true"></div>
        <video id="os-vto-video" class="os-vto-video" autoplay playsinline muted hidden></video>
        <canvas id="os-vto-bg-canvas" class="os-vto-bg-canvas" hidden></canvas>
        <canvas id="os-vto-3d-canvas" class="os-vto-3d-canvas" aria-label="<?= $isContactLens ? 'Contact lens camera preview overlay' : '3D Virtual try-on frame overlay' ?>"></canvas>
    </div>

    <?php if ($isContactLens): ?>
        <div id="os-lens-tint-bar" class="os-lens-tint-bar" role="group" aria-label="Contact Lens Shade Preview">
            <span class="os-muted"><small><strong>Try Lens Shade:</strong></small></span>
            <?php
            $tints = [
                'clear' => ['label' => 'Aqua Clear',    'hex' => '#38bdf8'],
                'blue'  => ['label' => 'Ocean Blue',    'hex' => '#2563eb'],
                'green' => ['label' => 'Emerald Hazel', 'hex' => '#059669'],
                'hazel' => ['label' => 'Honey Amber',   'hex' => '#d97706'],
                'grey'  => ['label' => 'Misty Grey',    'hex' => '#64748b'],
            ];
            foreach ($tints as $tKey => $tMeta): ?>
                <button type="button"
                        class="os-lens-swatch <?= $defaultTint === $tKey ? 'is-active' : '' ?>"
                        data-lens-tint="<?= esc($tKey, 'attr') ?>">
                    <span class="os-lens-swatch-dot" style="background: <?= esc($tMeta['hex'], 'attr') ?>;"></span>
                    <?= esc($tMeta['label']) ?>
                </button>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <!-- Clean Single-Row Bottom Bar Matching Lenskart -->
    <div class="os-vto-minimal-bar">
        <div class="os-vto-zoom-inline">
            <button type="button" id="os-vto-zoom-out" class="os-rot-pill" aria-label="<?= $isContactLens ? 'Decrease lens diameter' : 'Decrease frame size' ?>">&minus;</button>
            <input type="range" id="os-vto-scale" min="0.72" max="1.38" step="0.01" value="1.00" aria-label="<?= $isContactLens ? 'Adjust contact lens iris fit' : 'Adjust frame fit size' ?>">
            <button type="button" id="os-vto-zoom-in" class="os-rot-pill" aria-label="<?= $isContactLens ? 'Increase lens diameter' : 'Increase frame size' ?>">+</button>
        </div>
        <div class="os-hero-cta">
            <button type="button" id="os-vto-stop-cam" class="os-btn os-btn-outline os-btn-sm" hidden>Stop</button>
            <button type="button" id="os-vto-download-btn" class="os-btn os-btn-outline os-btn-sm">Take Photo</button>
        </div>
    </div>

    <small id="os-vto-status" class="os-muted" style="display:block; margin-top:0.4rem;">
        <?php if ($isContactLens): ?>
            Click <strong>Start Contact Lens Try-On</strong> — natural hydrogel lenses align automatically to both eyes.
        <?php else: ?>
            Click <strong>Start 3D Camera Try-On</strong> — frames follow your head &amp; resize smoothly to your face.
        <?php endif; ?>
    </small>

    <div id="os-vto-capture-wrap" class="os-vto-capture-wrap os-mt-sm" hidden>
        <div class="os-form-row-between">
            <small><strong>Captured Try-On Snapshot</strong></small>
            <div class="os-hero-cta">
                <a id="os-vto-save-png-link" class="os-btn os-btn-primary os-btn-sm" download="optical-stop-tryon-<?= esc($product['slug'], 'attr') ?>.png">Download PNG</a>
                <?php if (($currentRole ?? 'guest') === 'customer'): ?>
                    <button type="button" id="os-vto-save-family-btn" class="os-btn os-btn-outline os-btn-sm">Save for Family Vote</button>
                <?php endif; ?>
            </div>
        </div>
        <img id="os-vto-capture-img" alt="Captured Virtual Try-On snapshot">
    </div>

    <?php if (($currentRole ?? 'guest') === 'customer'): ?>
        <form id="os-vto-family-form" action="<?= site_url('customer/frame-voting/save-tryon') ?>" method="post" hidden>
            <?= csrf_field() ?>
            <input type="hidden" name="product_id" value="<?= esc((string) $product['id'], 'attr') ?>">
            <input type="hidden" id="os-vto-image-data" name="tryon_image_data" value="">
        </form>
    <?php endif; ?>
</div>
