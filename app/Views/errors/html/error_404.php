<?php
/**
 * FILE: error_404.php
 *
 * PURPOSE:
 * Custom 404 Page Not Found view for Optical Stop without revealing internal paths.
 *
 * LOCATION:
 * app/Views/errors/html/
 */
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>404 Page Not Found — OPTICAL STOP</title>
    <link rel="stylesheet" href="<?= base_url('assets/css/main.css') ?>">
</head>
<body class="os-body os-error-body">
    <main class="os-error-card">
        <span class="os-badge os-badge-navy">404</span>
        <h1>Page Not Found</h1>
        <p>The page you requested could not be found or has moved.</p>
        <a href="<?= site_url('/') ?>" class="os-btn os-btn-primary">Back to Optical Stop</a>
    </main>
</body>
</html>
