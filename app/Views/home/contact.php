<?php
/**
 * FILE: contact.php
 *
 * PURPOSE:
 * Public Contact & Store Visit page providing store timings, support channels,
 * and escalation guidance.
 *
 * LOCATION:
 * app/Views/home/
 */
?>
<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>

<section class="os-section">
    <div class="os-container os-narrow">
        <span class="os-eyebrow">Visit &amp; Support</span>
        <h1>Optical Stop Flagship Store &amp; Support</h1>
        <p class="os-lead">
            Need frame fitting, nose-pad adjustments, warranty verification, or prescription assistance?
            Visit our store desk or reach our optical care team during business hours.
        </p>

        <div class="os-card-grid os-grid-2">
            <article class="os-card">
                <h3>Store Hours &amp; Address</h3>
                <p><strong>Optical Stop Retail Studio</strong><br>10:00 AM &ndash; 8:30 PM (Monday &ndash; Sunday)</p>
                <p class="os-muted">In-store optician assistance and USB barcode express billing available daily.</p>
            </article>
            <article class="os-card">
                <h3>Customer Care &amp; Escalation</h3>
                <p>
                    Reach our optical specialists directly on <strong>WhatsApp (+91 9808393393)</strong>, chat 24/7
                    with the <strong>Optical Assistant</strong>, or <a href="<?= site_url('stores#book-appointment') ?>">book a free eye test</a>
                    across 16+ Optical Stop studios.
                </p>
            </article>
        </div>
    </div>
</section>

<?= $this->endSection() ?>
