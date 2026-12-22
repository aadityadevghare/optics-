<?php
/**
 * FILE: _flash.php
 *
 * PURPOSE:
 * Renders centralized one-time session alert banners (`success`, `error`,
 * `warning`, `info`) across all Optical Stop layouts.
 *
 * LOCATION:
 * app/Views/layouts/
 */
$alerts = [
    'success' => $flashSuccess ?? null,
    'error'   => $flashError ?? null,
    'warning' => $flashWarning ?? null,
    'info'    => $flashInfo ?? null,
];
?>
<?php foreach ($alerts as $type => $message): ?>
    <?php if (! empty($message)): ?>
        <div class="os-alert os-alert-<?= esc($type, 'attr') ?>" role="alert">
            <span class="os-alert-badge"><?= esc(strtoupper($type)) ?></span>
            <p class="os-alert-text"><?= esc($message) ?></p>
        </div>
    <?php endif; ?>
<?php endforeach; ?>
