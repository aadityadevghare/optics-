<?php
/**
 * FILE: about.php
 *
 * PURPOSE:
 * Public About Us page describing Optical Stop's retail mission, optical care
 * standards, and unified store automation architecture.
 *
 * LOCATION:
 * app/Views/home/
 */
?>
<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>

<section class="os-section">
    <div class="os-container os-narrow">
        <span class="os-eyebrow">About Optical Stop</span>
        <h1>Crafted for Modern Optical Stores &amp; Discerning Wearers</h1>
        <p class="os-lead">
            Optical Stop bridges the gap between online eyewear convenience and personalized
            in-store optician service. Every frame, prescription record, warranty claim, and
            loyalty reward lives in one unified system.
        </p>

        <div class="os-card-grid os-grid-2">
            <article class="os-card">
                <h3>Customer-First Discovery</h3>
                <p>
                    From Personal Style DNA profiling to private Family Frame Voting links and
                    QR-verified Digital Frame Passports, shoppers buy with confidence.
                </p>
            </article>
            <article class="os-card">
                <h3>Data-Driven Store Operations</h3>
                <p>
                    Built-in Stock Deadlock Detection and Lost-Sales Recovery help store owners
                    unlock capital trapped in slow-moving frames and follow up with undecided visitors.
                </p>
            </article>
        </div>

        <div class="os-card os-mt-md">
            <h3>Clinical &amp; Privacy Commitment</h3>
            <p>
                Customer prescription records are strictly access-controlled and never exposed
                on public QR verification pages or unauthenticated chatbot responses. Digital tools
                support frame selection and after-sales care and do not substitute for a licensed
                optometrist examination.
            </p>
        </div>
    </div>
</section>

<?= $this->endSection() ?>
