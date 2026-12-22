<?php
/**
 * FILE: _viewer_3d.php
 *
 * PURPOSE:
 * Partial template rendering Optical Stop's Volumetric WebGL 3D Studio Stage
 * (`eyewear3d.js`) with camera presets, zoom slider, and auto-orbit controls.
 *
 * LOCATION:
 * app/Views/customer/products/
 */
?>
<div class="os-mode-panel os-panel-3d">
    <div id="os-3d-stage"
         class="os-3d-stage"
         data-shape="<?= esc($product['frame_shape'] ?? 'Rectangle', 'attr') ?>"
         data-material="<?= esc($product['frame_material'] ?? 'Acetate', 'attr') ?>"
         data-color="<?= esc($product['frame_color'] ?? 'Matte Black', 'attr') ?>"
         data-rim="<?= esc($product['rim_type'] ?? 'Full-Rim', 'attr') ?>"
         data-category="<?= esc($product['category_slug'] ?? 'spectacles', 'attr') ?>"
         data-lens-mm="<?= esc((string) ($product['lens_width_mm'] ?? 52), 'attr') ?>"
         data-bridge-mm="<?= esc((string) ($product['bridge_width_mm'] ?? 18), 'attr') ?>"
         data-temple-mm="<?= esc((string) ($product['temple_length_mm'] ?? 142), 'attr') ?>">
        <span id="os-3d-badge" class="os-360-badge">Interactive 3D Studio &bull; Drag to Orbit 360&deg;</span>
        <canvas id="os-3d-canvas" class="os-3d-canvas" aria-label="Interactive 3D view of <?= esc($product['name'], 'attr') ?>"></canvas>
        <div id="os-3d-fallback" class="os-3d-fallback" hidden>
            <?php if (! empty($images[0]['image_path'])): ?>
                <img src="<?= esc(base_url($images[0]['image_path']), 'attr') ?>" alt="<?= esc($product['name'], 'attr') ?>">
            <?php endif; ?>
            <p class="os-muted"><small>WebGL 3D is unavailable in this browser — showing studio photograph.</small></p>
        </div>
    </div>

    <div class="os-turntable-bar">
        <div class="os-turntable-presets" role="group" aria-label="3D Camera Presets">
            <button type="button" class="os-rot-pill" data-os-cam="front" data-os-yaw="0" data-os-pitch="4">Front (0&deg;)</button>
            <button type="button" class="os-rot-pill" data-os-cam="3q" data-os-yaw="36" data-os-pitch="14">3/4 View</button>
            <button type="button" class="os-rot-pill" data-os-cam="side" data-os-yaw="90" data-os-pitch="6">Temple Side (90&deg;)</button>
            <button type="button" class="os-rot-pill" data-os-cam="rear" data-os-yaw="180" data-os-pitch="12">Inside / Rear (180&deg;)</button>
            <button type="button" class="os-rot-pill" data-os-cam="top" data-os-yaw="22" data-os-pitch="68">Top Bridge</button>
        </div>
        <div class="os-360-js-controls">
            <label for="os-3d-zoom" class="os-muted"><small>Zoom</small></label>
            <input type="range" id="os-3d-zoom" class="os-360-slider" min="3.2" max="8.2" step="0.1" value="5.4" aria-label="3D camera zoom">
            <div class="os-360-action-row">
                <button type="button" id="os-3d-spin-btn" class="os-btn os-btn-primary os-btn-sm is-spinning">Pause Orbit</button>
                <button type="button" id="os-3d-reset-btn" class="os-btn os-btn-outline os-btn-sm">Reset</button>
            </div>
        </div>
    </div>
</div>
