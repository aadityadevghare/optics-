<?php

/**
 * FILE: index.php (Root cPanel / Shared Hosting Entry Point)
 *
 * PURPOSE:
 * Allows Optical Stop / OptiVista to run out of the box when deployed directly
 * into cPanel `public_html/` (or a subdirectory like `public_html/optivista/`)
 * where Apache's DocumentRoot points to the repository root rather than `public/`.
 */

if (version_compare(PHP_VERSION, '8.2.0', '<')) {
    header('HTTP/1.1 503 Service Unavailable', true, 503);
    echo '<h1>PHP 8.2+ Required</h1><p>Current PHP version: ' . htmlspecialchars(PHP_VERSION, ENT_QUOTES, 'UTF-8') . '. Switch PHP to 8.2+ in cPanel MultiPHP Manager.</p>';
    exit(1);
}

$autoload = __DIR__ . '/vendor/autoload.php';
if (! is_file($autoload)) {
    header('HTTP/1.1 503 Service Unavailable', true, 503);
    echo '<h1>Dependencies Not Installed</h1><p>Missing <code>vendor/</code> folder. Upload the complete project ZIP (including <code>vendor/</code>) or run <code>composer install --no-dev --optimize-autoloader</code>.</p>';
    exit(1);
}

require __DIR__ . '/public/index.php';
