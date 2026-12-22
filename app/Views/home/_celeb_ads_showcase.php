<?php
/**
 * FILE: _celeb_ads_showcase.php
 *
 * PURPOSE:
 * Full-width Celebrity Lookbook & Editorial Motion Ad Reel section displaying
 * glamorous star campaign photography at full scale with gentle Ken Burns motion,
 * interactive reel switcher pills, an animated scroll-for-details prompt, and
 * expandable/below-scroll worn-frame optical specifications.
 *
 * LOCATION:
 * app/Views/home/
 */
?>
<section class="os-celeb-showcase" id="os-star-lookbook" aria-label="Star Icon Lookbook Campaigns">
    <input type="radio" name="os_celeb_reel" id="os_reel_1" class="os-reel-radio os-reel-r1" checked>
    <input type="radio" name="os_celeb_reel" id="os_reel_2" class="os-reel-radio os-reel-r2">
    <input type="radio" name="os_celeb_reel" id="os_reel_3" class="os-reel-radio os-reel-r3">

    <!-- Full-Display Motion Campaign Billboard -->
    <div class="os-reel-viewport">
        <!-- Reel 1: Studio Power Duo -->
        <article class="os-reel-slide os-reel-s1">
            <img src="<?= base_url('assets/images/ads/celeb-campaign-1.jpg') ?>"
                 alt="Celebrity duo campaign wearing crystal obsidian acetate and tortoise frames"
                 class="os-reel-media">
            <div class="os-reel-scrim"></div>
            <div class="os-container os-reel-overlay">
                <div class="os-reel-copy">
                    <span class="os-reel-pill"><span class="os-live-pulse" aria-hidden="true"></span>Star Campaign Reel 01 &bull; Atelier Icon Edit</span>
                    <h2 class="os-serif-display">Screen Presence, Sculpted in Italian <em>Acetate.</em></h2>
                    <p>Full-frame flagship campaign featuring tailored dark rectangles &amp; heritage tortoise silhouettes.</p>
                </div>
                <div class="os-reel-actions">
                    <a href="<?= site_url('product/lumen-crystal-champagne-square') ?>" class="os-btn os-btn-primary">Shop Featured Look &rarr;</a>
                    <a href="#os-lookbook-details" class="os-scroll-cue">Scroll for Frame Details &darr;</a>
                </div>
            </div>
        </article>

        <!-- Reel 2: Runway Emerald Cat-Eye -->
        <article class="os-reel-slide os-reel-s2">
            <img src="<?= base_url('assets/images/ads/celeb-campaign-2.jpg') ?>"
                 alt="Fashion star campaign wearing deep emerald tortoise sculpted cat-eye spectacles"
                 class="os-reel-media">
            <div class="os-reel-scrim"></div>
            <div class="os-container os-reel-overlay">
                <div class="os-reel-copy">
                    <span class="os-reel-pill"><span class="os-live-pulse" aria-hidden="true"></span>Star Campaign Reel 02 &bull; Lenskraft Atelier</span>
                    <h2 class="os-serif-display">Parisian Brow Geometry in Emerald <em>Tortoise.</em></h2>
                    <p>Designed for studio lights, evening statements, and effortless digital blue-light comfort.</p>
                </div>
                <div class="os-reel-actions">
                    <a href="<?= site_url('product/verona-emerald-sculpted-cat-eye') ?>" class="os-btn os-btn-primary">Inspect Verona Cat-Eye &rarr;</a>
                    <a href="#os-lookbook-details" class="os-scroll-cue">Scroll for Frame Details &darr;</a>
                </div>
            </div>
        </article>

        <!-- Reel 3: Riviera Polarized Aviators -->
        <article class="os-reel-slide os-reel-s3">
            <img src="<?= base_url('assets/images/ads/celeb-campaign-3.jpg') ?>"
                 alt="Resort cinema star campaign wearing champagne rose-gold polarized aviator sunglasses"
                 class="os-reel-media">
            <div class="os-reel-scrim"></div>
            <div class="os-container os-reel-overlay">
                <div class="os-reel-copy">
                    <span class="os-reel-pill"><span class="os-live-pulse" aria-hidden="true"></span>Star Campaign Reel 03 &bull; Persol Craft Sun</span>
                    <h2 class="os-serif-display">Golden Hour Contrast with UV400 <em>Clarity.</em></h2>
                    <p>Double-bridge champagne titanium aviators engineered to eliminate harsh coastal and road glare.</p>
                </div>
                <div class="os-reel-actions">
                    <a href="<?= site_url('product/amalfi-champagne-gold-sun-aviator') ?>" class="os-btn os-btn-primary">Try Gold Aviator &rarr;</a>
                    <a href="#os-lookbook-details" class="os-scroll-cue">Scroll for Frame Details &darr;</a>
                </div>
            </div>
        </article>

        <!-- Interactive Reel Selector Bar -->
        <div class="os-reel-switcher" role="group" aria-label="Switch Star Campaign Ad">
            <label for="os_reel_1" class="os-reel-tab os-reel-tab-1">01 &bull; Atelier Duo</label>
            <label for="os_reel_2" class="os-reel-tab os-reel-tab-2">02 &bull; Emerald Cat-Eye</label>
            <label for="os_reel_3" class="os-reel-tab os-reel-tab-3">03 &bull; Sun Aviators</label>
        </div>
    </div>

    <!-- Scroll-Revealed Info Strip ("After Scroll Give Info") -->
    <div id="os-lookbook-details" class="os-lookbook-info-band">
        <div class="os-container">
            <div class="os-lookbook-info-grid">
                <article class="os-lookbook-spec-card">
                    <span class="os-badge os-badge-navy">Worn in Reel 01</span>
                    <h3>Mayfair Matte Indigo &amp; Heritage Tortoise</h3>
                    <p>Hand-tumbled Italian cellulose acetate with 5-barrel steel hinges, balanced 53-17-142 mm proportions, and zero-glare lens readiness.</p>
                    <a href="<?= site_url('product/mayfair-matte-indigo-rectangle') ?>" class="os-category-arrow">View Specs &amp; Try On &rarr;</a>
                </article>
                <article class="os-lookbook-spec-card">
                    <span class="os-badge os-badge-teal">Worn in Reel 02</span>
                    <h3>Verona Emerald Sculpted Cat-Eye</h3>
                    <p>Lightweight 51-17-140 mm lifted silhouette pairing rich botanical emerald marbling with anti-fatigue blue-light optics.</p>
                    <a href="<?= site_url('product/verona-emerald-sculpted-cat-eye') ?>" class="os-category-arrow">View Specs &amp; Try On &rarr;</a>
                </article>
                <article class="os-lookbook-spec-card">
                    <span class="os-badge os-badge-amber">Worn in Reel 03</span>
                    <h3>Amalfi Champagne Gold Sun Aviator</h3>
                    <p>TAC polarized UV400 filtration inside a sleek stainless steel double bridge (58-14-145 mm) crafted for crisp open-sky visibility.</p>
                    <a href="<?= site_url('product/amalfi-champagne-gold-sun-aviator') ?>" class="os-category-arrow">View Specs &amp; Try On &rarr;</a>
                </article>
            </div>
        </div>
    </div>
</section>
