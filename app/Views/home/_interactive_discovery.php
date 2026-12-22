<?php
/**
 * FILE: _interactive_discovery.php
 *
 * PURPOSE:
 * Interactive pure-CSS Lenskart-style Lifestyle Mood Switcher and Real-Time
 * Face-Shape Fit Assistant allowing customers to discover frames based on
 * their daily routine and facial proportions.
 *
 * LOCATION:
 * app/Views/home/
 */
?>
<!-- Lifestyle Mood Switcher -->
<section class="os-section os-section-alt os-reveal">
    <div class="os-container">
        <div class="os-section-head">
            <span class="os-eyebrow">Built Around Your Day</span>
            <h2>Choose Eyewear by How You Live</h2>
            <p>Switch effortlessly between workdays, sunny drives, statement styling, and active kids.</p>
        </div>

        <input type="radio" name="os_mood" id="os_mood_work" class="os-mood-radio os-mood-r1" checked>
        <input type="radio" name="os_mood" id="os_mood_sun" class="os-mood-radio os-mood-r2">
        <input type="radio" name="os_mood" id="os_mood_statement" class="os-mood-radio os-mood-r3">
        <input type="radio" name="os_mood" id="os_mood_kids" class="os-mood-radio os-mood-r4">

        <div class="os-mood-tabs" role="tablist" aria-label="Lifestyle Eyewear Moods">
            <label for="os_mood_work" class="os-mood-tab" role="tab">9-to-6 Screen Comfort</label>
            <label for="os_mood_sun" class="os-mood-tab" role="tab">Weekend Drives &amp; Sun</label>
            <label for="os_mood_statement" class="os-mood-tab" role="tab">Bold Studio Statements</label>
            <label for="os_mood_kids" class="os-mood-tab" role="tab">Play-Proof Kids Frames</label>
        </div>

        <div class="os-mood-panels">
            <!-- Work -->
            <div class="os-mood-panel os-mood-p1">
                <div>
                    <span class="os-badge os-badge-teal">Screen-Ready Ergonomics</span>
                    <h3 class="os-mt-sm">Weightless Clarity Without Nose-Bridge Fatigue</h3>
                    <p class="os-muted">
                        Spending 8+ hours on laptops? Choose featherlight 11g Beta-Titanium rimless or balanced
                        Italian cellulose acetate frames paired with anti-reflective blue-light filtering lenses.
                    </p>
                    <div class="os-hero-cta os-mt-sm">
                        <a href="<?= site_url('product/aeropure-titanium-rimless-frame') ?>" class="os-btn os-btn-primary os-btn-sm">Try AeroPure Titanium</a>
                        <a href="<?= site_url('product/obsidian-rectangle-acetate-frame') ?>" class="os-btn os-btn-outline os-btn-sm">View Obsidian Rectangle</a>
                    </div>
                </div>
                <div class="os-mood-visual">
                    <img src="<?= base_url('assets/images/products/rimless-titanium-front.jpg') ?>" alt="AeroPure Titanium Rimless Frame for workwear">
                </div>
            </div>

            <!-- Sun -->
            <div class="os-mood-panel os-mood-p2">
                <div>
                    <span class="os-badge os-badge-amber">TAC Polarized UV400</span>
                    <h3 class="os-mt-sm">Glare-Free Highway Vision &amp; Resort Shielding</h3>
                    <p class="os-muted">
                        Block harsh dashboard glare and midday reflections while keeping true-to-life road colour contrast.
                        Available in classic gold teardrop aviators and oversized resort silhouettes.
                    </p>
                    <div class="os-hero-cta os-mt-sm">
                        <a href="<?= site_url('product/highway-gold-polarized-aviator') ?>" class="os-btn os-btn-primary os-btn-sm">Try Gold Aviator</a>
                        <a href="<?= site_url('shop?category=sunglasses') ?>" class="os-btn os-btn-outline os-btn-sm">Explore All Sunglasses</a>
                    </div>
                </div>
                <div class="os-mood-visual">
                    <img src="<?= base_url('assets/images/products/sun-aviator-front.jpg') ?>" alt="Highway Gold Polarized Aviator Sunglasses">
                </div>
            </div>

            <!-- Statement -->
            <div class="os-mood-panel os-mood-p3">
                <div>
                    <span class="os-badge os-badge-navy">Hand-Finished Acetate</span>
                    <h3 class="os-mt-sm">Expressive Cat-Eye &amp; Heritage Keyhole Tortoise</h3>
                    <p class="os-muted">
                        Warm burgundy curves and vintage tortoise warmth elevate everyday outfits &mdash; test two
                        favourites side-by-side and send a Family Frame Vote link before deciding!
                    </p>
                    <div class="os-hero-cta os-mt-sm">
                        <a href="<?= site_url('product/velvet-crimson-cat-eye-frame') ?>" class="os-btn os-btn-primary os-btn-sm">Try Velvet Cat-Eye</a>
                        <a href="<?= site_url('product/heritage-tortoise-round-eyeglasses') ?>" class="os-btn os-btn-outline os-btn-sm">Try Tortoise Round</a>
                    </div>
                </div>
                <div class="os-mood-visual">
                    <img src="<?= base_url('assets/images/products/cateye-crimson-front.jpg') ?>" alt="Velvet Crimson Cat-Eye Frame">
                </div>
            </div>

            <!-- Kids -->
            <div class="os-mood-panel os-mood-p4">
                <div>
                    <span class="os-badge os-badge-success">Flexible Swiss TR90</span>
                    <h3 class="os-mt-sm">Kid-Tested Frames Built for Classrooms &amp; Playgrounds</h3>
                    <p class="os-muted">
                        Soft ear-grip temples and bend-resistant memory polymers keep young wearers comfortable all day
                        with narrowed 45-16-128 mm proportions that never slip.
                    </p>
                    <div class="os-hero-cta os-mt-sm">
                        <a href="<?= site_url('product/junior-flex-tr90-active-frame') ?>" class="os-btn os-btn-primary os-btn-sm">View Junior Flex TR90</a>
                        <a href="<?= site_url('shop?gender=kids') ?>" class="os-btn os-btn-outline os-btn-sm">Shop Kids Collection</a>
                    </div>
                </div>
                <div class="os-mood-visual">
                    <img src="<?= base_url('assets/images/products/kids-flex-front.jpg') ?>" alt="Junior Flex TR90 Kids Frame">
                </div>
            </div>
        </div>

        <!-- Interactive Face-Shape Fit Finder -->
        <div class="os-fit-finder-card os-mt-md">
            <div>
                <span class="os-eyebrow">Interactive Optician Fit Assistant</span>
                <h2>Tap Your Face Shape for Instant Frame Recommendations</h2>
                <p class="os-muted">Pick the silhouette closest to yours to see which geometry balances your features best.</p>
            </div>

            <input type="radio" name="os_face_shape" id="os_face_oval" class="os-face-radio os-face-r1" checked>
            <input type="radio" name="os_face_shape" id="os_face_round" class="os-face-radio os-face-r2">
            <input type="radio" name="os_face_shape" id="os_face_square" class="os-face-radio os-face-r3">
            <input type="radio" name="os_face_shape" id="os_face_heart" class="os-face-radio os-face-r4">

            <div class="os-face-grid" role="group" aria-label="Select Your Face Shape">
                <label for="os_face_oval" class="os-face-pill">
                    <span class="os-face-icon os-face-oval" aria-hidden="true"></span>
                    <strong>Oval Face</strong>
                    <small>Balanced proportions</small>
                </label>
                <label for="os_face_round" class="os-face-pill">
                    <span class="os-face-icon os-face-round" aria-hidden="true"></span>
                    <strong>Round Face</strong>
                    <small>Soft cheeks &amp; curves</small>
                </label>
                <label for="os_face_square" class="os-face-pill">
                    <span class="os-face-icon os-face-square" aria-hidden="true"></span>
                    <strong>Square Face</strong>
                    <small>Strong jawline</small>
                </label>
                <label for="os_face_heart" class="os-face-pill">
                    <span class="os-face-icon os-face-heart" aria-hidden="true"></span>
                    <strong>Heart Face</strong>
                    <small>Wider brow, slim chin</small>
                </label>
            </div>

            <div class="os-face-results">
                <div class="os-face-result os-face-res-1">
                    <div>
                        <strong>Recommended for Oval Faces: Almost Any Balanced Frame!</strong>
                        <p class="os-muted" style="margin:0.2rem 0 0;">Try crisp <strong>Rectangle</strong>, sporty <strong>Aviators</strong>, or sculpted <strong>Cat-Eye</strong> silhouettes matching your cheekbone width.</p>
                    </div>
                    <a href="<?= site_url('shop?shape=Rectangle') ?>" class="os-btn os-btn-primary os-btn-sm">Shop Rectangle Frames &rarr;</a>
                </div>
                <div class="os-face-result os-face-res-2">
                    <div>
                        <strong>Recommended for Round Faces: Angular Rectangle &amp; Wayfarer</strong>
                        <p class="os-muted" style="margin:0.2rem 0 0;">Crisp geometric corners add definition and visually lengthen soft facial contours.</p>
                    </div>
                    <a href="<?= site_url('shop?shape=Wayfarer') ?>" class="os-btn os-btn-primary os-btn-sm">Shop Angular Frames &rarr;</a>
                </div>
                <div class="os-face-result os-face-res-3">
                    <div>
                        <strong>Recommended for Square Faces: Heritage Round &amp; Soft Rimless</strong>
                        <p class="os-muted" style="margin:0.2rem 0 0;">Curved rims and keyhole bridges soften strong jawlines for effortless warmth.</p>
                    </div>
                    <a href="<?= site_url('shop?shape=Round') ?>" class="os-btn os-btn-primary os-btn-sm">Shop Round Frames &rarr;</a>
                </div>
                <div class="os-face-result os-face-res-4">
                    <div>
                        <strong>Recommended for Heart Faces: Cat-Eye &amp; Featherlight Titanium</strong>
                        <p class="os-muted" style="margin:0.2rem 0 0;">Lighter lower rims and uplifted outer corners harmonize a wider brow effortlessly.</p>
                    </div>
                    <a href="<?= site_url('shop?shape=Cat-Eye') ?>" class="os-btn os-btn-primary os-btn-sm">Shop Cat-Eye &amp; Rimless &rarr;</a>
                </div>
            </div>
        </div>
    </div>
</section>
