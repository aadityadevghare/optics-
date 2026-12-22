<?php
/**
 * FILE: session_expired.php
 *
 * PURPOSE:
 * Custom Session Expired view prompting the user to sign in again safely.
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
    <title>Session Expired — OPTICAL STOP</title>
    <link rel="stylesheet" href="<?= base_url('assets/css/main.css') ?>">
</head>
<body class="os-body os-error-body">
    <main class="os-error-card">
        <span class="os-badge os-badge-amber">Session</span>
        <h1>Your Session Has Expired</h1>
        <p>For your security, inactive sessions expire automatically. Please return to the storefront.</p>
        <a href="<?= site_url('/') ?>" class="os-btn os-btn-primary">Go to Storefront</a>
    </main>
</body>
</html>
