<?php
/**
 * FILE: error_db.php
 *
 * PURPOSE:
 * Custom Database Connection Error view that hides hostnames, usernames, and SQL details.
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
    <title>Service Temporarily Unavailable — OPTICAL STOP</title>
    <link rel="stylesheet" href="<?= base_url('assets/css/main.css') ?>">
</head>
<body class="os-body os-error-body">
    <main class="os-error-card">
        <span class="os-badge os-badge-amber">Database</span>
        <h1>Service Temporarily Unavailable</h1>
        <p>We are unable to reach the data store right now. Please try again shortly.</p>
        <a href="<?= site_url('/') ?>" class="os-btn os-btn-primary">Retry Home</a>
    </main>
</body>
</html>
