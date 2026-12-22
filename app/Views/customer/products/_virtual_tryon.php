<?php
/**
 * FILE: _virtual_tryon.php
 *
 * PURPOSE:
 * Clean, Lenskart-style minimal 3D Camera Virtual Try-On interface (`virtual-tryon.js`)
 * featuring a full-focus webcam/selfie stage, floating `Erase Frame` toggle,
 * strict "No Face Detected" guard, smooth live face tracking & sizing, inline
 * `- / +` frame size bar, and `Take Photo` capture (with PNG download & Family Vote).
 *
 * LOCATION:
 * app/Views/customer/products/
 */
?>
<div class="os-mode-panel os-panel-vto">
    <div id="os-vto-stage"
         class="os-vto-stage"
         data-product-name="<?= esc($product['name'], 'attr') ?>"
         data-slug="<?= esc($product['slug'], 'attr') ?>"
         data-shape="<?= esc($product['frame_shape'] ?? 'Rectangle', 'attr') ?>"
         data-material="<?= esc($product['frame_material'] ?? 'Acetate', 'attr') ?>"
         data-color="<?= esc($product['frame_color'] ?? 'Matte Black', 'attr') ?>"
         data-rim="<?= esc($product['rim_type'] ?? 'Full-Rim', 'attr') ?>"
         data-category="<?= esc($product['category_slug'] ?? 'spectacles', 'attr') ?>"
         data-lens-mm="<?= esc((string) ($product['lens_width_mm'] ?? 52), 'attr') ?>"
         data-bridge-mm="<?= esc((string) ($product['bridge_width_mm'] ?? 18), 'attr') ?>"
         data-temple-mm="<?= esc((string) ($product['temple_length_mm'] ?? 142), 'attr') ?>">
        <span id="os-vto-badge" class="os-360-badge">3D Try-On</span>

        <button type="button" id="os-vto-erase-btn" class="os-vto-erase-btn" hidden>
            Erase Frame
        </button>

        <div id="os-vto-start-overlay" class="os-vto-start-overlay">
            <button type="button" id="os-vto-start-cam" class="os-btn os-btn-primary">Start 3D Camera Try-On</button>
            <label class="os-vto-upload-link">
                or upload a selfie photo
                <input type="file" id="os-vto-photo-input" accept="image/*" hidden>
            </label>
        </div>

        <div id="os-vto-noface-alert" class="os-vto-noface-alert" hidden>
            <strong>No Face Detected</strong>
            <span>Center your face in front of the camera to fit frames.</span>
        </div>

        <div class="os-vto-guide" aria-hidden="true"></div>
        <video id="os-vto-video" class="os-vto-video" autoplay playsinline muted hidden></video>
        <canvas id="os-vto-bg-canvas" class="os-vto-bg-canvas" hidden></canvas>
        <canvas id="os-vto-3d-canvas" class="os-vto-3d-canvas" aria-label="3D Virtual try-on frame overlay"></canvas>
    </div>

    <!-- Clean Single-Row Bottom Bar Matching Lenskart -->
    <div class="os-vto-minimal-bar">
        <div class="os-vto-zoom-inline">
            <button type="button" id="os-vto-zoom-out" class="os-rot-pill" aria-label="Decrease frame size">&minus;</button>
            <input type="range" id="os-vto-scale" min="0.72" max="1.38" step="0.01" value="1.00" aria-label="Adjust frame fit size">
            <button type="button" id="os-vto-zoom-in" class="os-rot-pill" aria-label="Increase frame size">+</button>
        </div>
        <div class="os-hero-cta">
            <button type="button" id="os-vto-stop-cam" class="os-btn os-btn-outline os-btn-sm" hidden>Stop</button>
            <button type="button" id="os-vto-download-btn" class="os-btn os-btn-outline os-btn-sm">Take Photo</button>
        </div>
    </div>

    <small id="os-vto-status" class="os-muted" style="display:block; margin-top:0.4rem;">
        Click <strong>Start 3D Camera Try-On</strong> — frames follow your head &amp; resize automatically to your face.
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
