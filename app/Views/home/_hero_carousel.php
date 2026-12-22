<?php
/**
 * FILE: _hero_carousel.php
 *
 * PURPOSE:
 * Renders Optical Stop's Nordic-luxury pearl & ice-blue Hero Carousel with
 * rounded Oceanic Petrol announcement bar, serene frosted 4-pillar Trust Glass
 * Bar, and horizontal Story Rail.
 *
 * LOCATION:
 * app/Views/home/
 */
?>
<!-- Rounded Oceanic Petrol Promo Bar -->
<div class="os-ticker-shell">
    <div class="os-container">
        <div class="os-ticker-bar" aria-label="Optical Stop Highlights">
            <div class="os-ticker-track">
                <?php for ($loop = 0; $loop < 2; $loop++): ?>
                    <div class="os-ticker-group" <?= $loop === 1 ? 'aria-hidden="true"' : '' ?>>
                        <span class="os-ticker-item"><span class="os-ticker-dot"></span> Order Bonus &mdash; Save &#8377;500 with <strong>FIRST500</strong></span>
                        <span class="os-ticker-item"><span class="os-ticker-dot"></span> Free Eye Test Across 16+ Optical Stop Studios</span>
                        <span class="os-ticker-item"><span class="os-ticker-dot"></span> Extra 10% Off Your Order &mdash; Code <strong>OPTICAL10</strong></span>
                        <span class="os-ticker-item"><span class="os-ticker-dot"></span> Live Camera Face-Fit &amp; 360&deg; Studio View</span>
                        <span class="os-ticker-item"><span class="os-ticker-dot"></span> 12&ndash;24 Month Authenticity Warranty via Frame Passport</span>
                    </div>
                <?php endfor; ?>
            </div>
        </div>
    </div>
</div>

<!-- Pearl Mist & Ice-Blue 3-Slide Interactive Hero Carousel -->
<section class="os-hero-carousel" aria-label="Featured Storefront Campaigns">
    <div class="os-ambient-orb os-ambient-orb-1" aria-hidden="true"></div>
    <div class="os-ambient-orb os-ambient-orb-2" aria-hidden="true"></div>
    <div class="os-container">
        <input type="radio" name="os_hero_slide" id="os_hero_r1" class="os-hero-radio os-hero-r1" checked>
        <input type="radio" name="os_hero_slide" id="os_hero_r2" class="os-hero-radio os-hero-r2">
        <input type="radio" name="os_hero_slide" id="os_hero_r3" class="os-hero-radio os-hero-r3">

        <div class="os-hero-slides">
            <!-- Slide 1: Nordic Beta-Titanium & Crystal Ribbon Showcase -->
            <div class="os-hero-slide os-hero-s1">
                <div class="os-hero-grid">
                    <div class="os-hero-copy">
                        <span class="os-eyebrow">Workday Comfort &bull; Japanese Beta-Titanium</span>
                        <h1>Precision Eyewear, Tailored for Your Vision.</h1>
                        <p class="os-lead">
                            11 grams of zero-pressure clarity crafted with hypoallergenic silicone nose pads
                            and flexible memory hinges &mdash; backed by live camera fit and digital eye care.
                        </p>
                        <div class="os-hero-cta">
                            <a href="<?= site_url('product/aeropure-titanium-rimless-frame') ?>" class="os-btn os-btn-primary">Inspect 11g Titanium &rarr;</a>
                            <a href="<?= site_url('shop?category=spectacles') ?>" class="os-btn os-btn-outline">All Eyeglasses &rarr;</a>
                        </div>
                    </div>

                    <div class="os-hero-visual">
                        <figure class="os-hero-seamless-img">
                            <span class="os-hero-floating-chip"><span class="os-live-pulse" aria-hidden="true"></span>Camera Auto-Fit &amp; 3D Ready</span>
                            <img src="<?= base_url('assets/images/hero-titanium-ribbon.jpg') ?>"
                                 alt="Featherlight Japanese beta-titanium rectangular eyeglasses floating among crystal glass ribbons">
                        </figure>
                    </div>
                </div>
            </div>

            <!-- Slide 2: Humanized Lifestyle Atelier Portrait -->
            <div class="os-hero-slide os-hero-s2">
                <div class="os-hero-grid">
                    <div class="os-hero-copy">
                        <span class="os-eyebrow">Atelier Studio Portraits &bull; Hand-Finished Acetate</span>
                        <h1>Designed Around Real Faces, Built for Every <em>Moment.</em></h1>
                        <p class="os-lead">
                            Try frames live on camera with automatic face-size adjustment, build your
                            Personal Style DNA, and vote with family before placing your order.
                        </p>
                        <div class="os-hero-cta">
                            <a href="<?= site_url('shop') ?>" class="os-btn os-btn-primary">Explore All Eyewear &rarr;</a>
                            <a href="<?= site_url(($currentRole ?? '') === 'customer' ? 'customer/style-dna' : 'register') ?>" class="os-btn os-btn-outline">Build Style DNA &rarr;</a>
                        </div>
                    </div>

                    <div class="os-hero-visual">
                        <figure class="os-hero-seamless-img">
                            <span class="os-hero-floating-chip"><span class="os-live-pulse" aria-hidden="true"></span>Curated Studio Craftsmanship</span>
                            <img src="<?= base_url('assets/images/hero-lifestyle.jpg') ?>"
                                 alt="Confident Optical Stop wearers in black acetate eyeglasses and sculpted cat-eye sunglasses">
                        </figure>
                    </div>
                </div>
            </div>

            <!-- Slide 3: Polarized UV400 Sunlight Clarity -->
            <div class="os-hero-slide os-hero-s3">
                <div class="os-hero-grid">
                    <div class="os-hero-copy">
                        <span class="os-eyebrow">Polarized UV400 Edit &bull; Solis Polar &amp; John Jacobs</span>
                        <h1>Effortless Glare Control Under Bright Open <em>Skies.</em></h1>
                        <p class="os-lead">
                            Multi-layer TAC polarized sun lenses engineered for crisp driving contrast and
                            comfortable periorbital UV400 protection.
                        </p>
                        <div class="os-hero-cta">
                            <a href="<?= site_url('shop?category=sunglasses') ?>" class="os-btn os-btn-primary">Shop Sunglasses &rarr;</a>
                            <a href="<?= site_url('product/highway-gold-polarized-aviator') ?>" class="os-btn os-btn-outline">Try Gold Aviator &rarr;</a>
                        </div>
                    </div>

                    <div class="os-hero-visual">
                        <figure class="os-hero-seamless-img">
                            <span class="os-hero-floating-chip"><span class="os-live-pulse" aria-hidden="true"></span>100% UV400 Polarized</span>
                            <img src="<?= base_url('assets/images/cat-sunglasses.jpg') ?>"
                                 alt="Polarized UV400 aviators and sculpted resort cat-eye sunglasses">
                        </figure>
                    </div>
                </div>
            </div>
        </div>

        <!-- Minimal Slide Navigation Dots & Arrows -->
        <div class="os-hero-nav" role="group" aria-label="Hero Campaign Slides" style="justify-content:flex-start;">
            <label for="os_hero_r1" class="os-hero-dot os-hero-dot-1" title="Titanium Ribbon Edit"></label>
            <label for="os_hero_r2" class="os-hero-dot os-hero-dot-2" title="Atelier Studio Portraits"></label>
            <label for="os_hero_r3" class="os-hero-dot os-hero-dot-3" title="Polarized Sunglasses"></label>
            <button type="button" id="os-hero-prev" class="os-hero-arrow-btn" aria-label="Previous campaign slide" style="margin-left:0.4rem;">&lsaquo;</button>
            <button type="button" id="os-hero-next" class="os-hero-arrow-btn" aria-label="Next campaign slide">&rsaquo;</button>
        </div>
    </div>
</section>

<!-- 4-Pillar Frosted Trust Glass Strip -->
<div class="os-trust-bar-wrap">
    <div class="os-container">
        <div class="os-trust-glass-bar" aria-label="Optical Stop Care Pillars">
            <div class="os-trust-pill">
                <span class="os-trust-icon" aria-hidden="true">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/></svg>
                </span>
                <div>
                    <strong>Trusted Eye Care</strong>
                    <small>Expert Guidance</small>
                </div>
            </div>
            <div class="os-trust-pill">
                <span class="os-trust-icon" aria-hidden="true">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7-11-7-11-7z"/><circle cx="12" cy="12" r="3"/></svg>
                </span>
                <div>
                    <strong>Advanced Eye Tests</strong>
                    <small>State-of-the-Art</small>
                </div>
            </div>
            <div class="os-trust-pill">
                <span class="os-trust-icon" aria-hidden="true">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M6 3h12l4 6-10 12L2 9z"/></svg>
                </span>
                <div>
                    <strong>Premium Eyewear</strong>
                    <small>Designer Brands</small>
                </div>
            </div>
            <div class="os-trust-pill">
                <span class="os-trust-icon" aria-hidden="true">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M3 18v-6a9 9 0 0 1 18 0v6"/><path d="M21 19a2 2 0 0 1-2 2h-1a2 2 0 0 1-2-2v-3a2 2 0 0 1 2-2h3zM3 19a2 2 0 0 0 2 2h1a2 2 0 0 0 2-2v-3a2 2 0 0 0-2-2H3z"/></svg>
                </span>
                <div>
                    <strong>Dedicated Support</strong>
                    <small>Always Here</small>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Horizontal Quick-Story Rail -->
<section class="os-story-section" aria-label="Quick Eyewear Stories">
    <div class="os-container">
        <div class="os-story-rail">
            <a href="<?= site_url('shop?category=spectacles&gender=men') ?>" class="os-story-item">
                <div class="os-story-ring"><img src="<?= base_url('assets/images/products/rect-obsidian-front.jpg') ?>" alt="Men Eyeglasses"></div>
                <span>Men&rsquo;s Frames</span>
                <small class="os-story-tag">Classic &amp; Pro</small>
            </a>
            <a href="<?= site_url('shop?category=spectacles&gender=women') ?>" class="os-story-item">
                <div class="os-story-ring"><img src="<?= base_url('assets/images/products/cateye-crimson-front.jpg') ?>" alt="Women Eyeglasses"></div>
                <span>Women&rsquo;s Edit</span>
                <small class="os-story-tag">Cat-Eye &amp; Chic</small>
            </a>
            <a href="<?= site_url('shop?category=spectacles&gender=kids') ?>" class="os-story-item">
                <div class="os-story-ring"><img src="<?= base_url('assets/images/products/kids-flex-front.jpg') ?>" alt="Kids Flexible Eyewear"></div>
                <span>Kids Flex TR90</span>
                <small class="os-story-tag">Bend-Proof</small>
            </a>
            <a href="<?= site_url('shop?category=sunglasses') ?>" class="os-story-item">
                <div class="os-story-ring"><img src="<?= base_url('assets/images/products/sun-aviator-front.jpg') ?>" alt="Polarized Sunglasses"></div>
                <span>Sunglasses</span>
                <small class="os-story-tag">UV400 Polarized</small>
            </a>
            <a href="<?= site_url('shop?category=contact-lenses') ?>" class="os-story-item">
                <div class="os-story-ring"><img src="<?= base_url('assets/images/products/cl-hydro-daily-front.jpg') ?>" alt="Contact Lenses"></div>
                <span>Contact Lenses</span>
                <small class="os-story-tag">Daily &amp; Toric</small>
            </a>
            <a href="<?= site_url('shop?material=Titanium') ?>" class="os-story-item">
                <div class="os-story-ring"><img src="<?= base_url('assets/images/products/rimless-titanium-front.jpg') ?>" alt="Ultralight Titanium"></div>
                <span>Titanium 11g</span>
                <small class="os-story-tag">Featherlight</small>
            </a>
            <a href="<?= site_url('shop?collection=bestsellers') ?>" class="os-story-item">
                <div class="os-story-ring"><img src="<?= base_url('assets/images/products/round-tortoise-front.jpg') ?>" alt="Best Sellers"></div>
                <span>Best Sellers</span>
                <small class="os-story-tag">Most Loved</small>
            </a>
            <a href="<?= site_url('shop?max_price=2000') ?>" class="os-story-item">
                <div class="os-story-ring"><img src="<?= base_url('assets/images/cat-spectacles.jpg') ?>" alt="Frames Under 2000"></div>
                <span>Under &#8377;2,000</span>
                <small class="os-story-tag">Great Value</small>
            </a>
        </div>
    </div>
</section>
