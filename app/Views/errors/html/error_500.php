<?php
/**
 * FILE: error_500.php
 *
 * PURPOSE:
 * Custom 500 Internal Server Error view ensuring technical stack traces are never
 * shown to end users.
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
    <title>500 Server Error — OPTICAL STOP</title>
    <link rel="stylesheet" href="<?= base_url('assets/css/main.css') ?>">
</head>
<body class="os-body os-error-body">
    <main class="os-error-card">
        <span class="os-badge os-badge-danger">500</span>
        <h1>Something Went Wrong</h1>
        <p>An unexpected error occurred. The issue has been logged privately for our team.</p>
        <a href="<?= site_url('/') ?>" class="os-btn os-btn-primary">Back to Optical Stop</a>
    </main>
</body>
</html>
