<?php
/**
 * FILE: error_403.php
 *
 * PURPOSE:
 * Custom 403 Access Denied view shown when a user lacks role or ownership permission.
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
    <title>403 Access Denied — OPTICAL STOP</title>
    <link rel="stylesheet" href="<?= base_url('assets/css/main.css') ?>">
</head>
<body class="os-body os-error-body">
    <main class="os-error-card">
        <span class="os-badge os-badge-danger">403</span>
        <h1>Access Denied</h1>
        <p>You do not have permission to view this page or resource.</p>
        <a href="<?= site_url('/') ?>" class="os-btn os-btn-primary">Return Home</a>
    </main>
</body>
</html>
