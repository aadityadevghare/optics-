<?php
/**
 * FILE: _mega_nav.php
 *
 * PURPOSE:
 * Renders Optical Stop's single-row category header with rich 2-column hover
 * mega-menus across New Arrivals, Eyeglasses (Men/Women), Sunglasses (Men/Women),
 * Contacts (Daily/Toric), Progressive, Offers/Best, and Stores.
 *
 * LOCATION:
 * app/Views/layouts/
 */
?>
<nav class="os-main-nav os-mega-nav" aria-label="Primary Optical Categories">
    <!-- 1. NEW ARRIVALS -->
    <div class="os-mega-item">
        <a href="<?= site_url('shop?collection=new') ?>" class="os-mega-trigger">NEW ARRIVALS</a>
        <div class="os-mega-panel os-mega-panel-wide" role="menu">
            <div class="os-mega-cols-2">
                <div>
                    <div class="os-mega-banner os-mega-banner-slate">
                        <div>
                            <strong>Fresh Atelier Drops</strong>
                            <small>Latest seasonal acetate, titanium &amp; sun silhouettes</small>
                        </div>
                        <span class="os-badge os-badge-teal">Just Added</span>
                    </div>
                    <a href="<?= site_url('product/heritage-tortoise-round-eyeglasses') ?>" class="os-mega-row">
                        <img src="<?= base_url('assets/images/products/round-tortoise-front.jpg') ?>" alt="Heritage Tortoise Round">
                        <span><strong>Heritage Tortoise Round</strong><small>Starts at &#8377;1,990</small></span>
                        <span class="os-mega-chev">&rsaquo;</span>
                    </a>
                    <a href="<?= site_url('product/velvet-crimson-cat-eye-frame') ?>" class="os-mega-row">
                        <img src="<?= base_url('assets/images/products/cateye-crimson-front.jpg') ?>" alt="Velvet Crimson Cat-Eye">
                        <span><strong>Velvet Crimson Cat-Eye</strong><small>Starts at &#8377;2,290</small></span>
                        <span class="os-mega-chev">&rsaquo;</span>
                    </a>
                    <a href="<?= site_url('product/riviera-oversized-cat-eye-sun') ?>" class="os-mega-row">
                        <img src="<?= base_url('assets/images/products/sun-oversized-front.jpg') ?>" alt="Riviera Oversized Sun">
                        <span><strong>Riviera Oversized Cat-Eye Sun</strong><small>Starts at &#8377;2,990</small></span>
                        <span class="os-mega-chev">&rsaquo;</span>
                    </a>
                </div>
                <div>
                    <div class="os-mega-banner os-mega-banner-teal">
                        <div>
                            <strong>Best Sellers &amp; All Eyewear</strong>
                            <small>Customer favourites &amp; top-rated optical essentials</small>
                        </div>
                    </div>
                    <a href="<?= site_url('shop?collection=bestsellers') ?>" class="os-mega-row">
                        <img src="<?= base_url('assets/images/products/rect-obsidian-front.jpg') ?>" alt="Best Sellers">
                        <span><strong>Best Selling Frames</strong><small>Top rated across India</small></span>
                        <span class="os-mega-chev">&rsaquo;</span>
                    </a>
                    <a href="<?= site_url('shop?collection=featured') ?>" class="os-mega-row">
                        <img src="<?= base_url('assets/images/products/rimless-titanium-front.jpg') ?>" alt="Featured Selection">
                        <span><strong>Editor&rsquo;s Featured Collection</strong><small>Curated studio craftsmanship</small></span>
                        <span class="os-mega-chev">&rsaquo;</span>
                    </a>
                    <a href="<?= site_url('shop') ?>" class="os-mega-row">
                        <img src="<?= base_url('assets/images/cat-spectacles.jpg') ?>" alt="All Eyewear">
                        <span><strong>Shop All Eyewear</strong><small>Browse full catalog &amp; filters</small></span>
                        <span class="os-mega-chev">&rsaquo;</span>
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- 2. EYEGLASSES (MEN & WOMEN 2-COLUMN MEGA MENU) -->
    <div class="os-mega-item">
        <a href="<?= site_url('shop?category=spectacles') ?>" class="os-mega-trigger">EYEGLASSES</a>
        <div class="os-mega-panel os-mega-panel-wide" role="menu">
            <div class="os-mega-cols-2">
                <div>
                    <a href="<?= site_url('shop?category=spectacles&gender=men') ?>" class="os-mega-banner os-mega-banner-blue">
                        <div>
                            <strong>MEN Eyeglasses</strong>
                            <small>with Anti-Glare Ready &bull; Classic &amp; Titanium</small>
                        </div>
                        <img src="<?= base_url('assets/images/products/rect-obsidian-front.jpg') ?>" alt="Men Eyeglasses" class="os-mega-banner-thumb">
                    </a>
                    <a href="<?= site_url('shop?category=spectacles&material=Acetate') ?>" class="os-mega-row">
                        <img src="<?= base_url('assets/images/products/rect-obsidian-front.jpg') ?>" alt="Premium Acetate">
                        <span><strong>Premium Eyeglasses</strong><small>Starts at &#8377;2,790</small></span>
                        <span class="os-mega-chev">&rsaquo;</span>
                    </a>
                    <a href="<?= site_url('shop?category=spectacles&material=Titanium') ?>" class="os-mega-row">
                        <img src="<?= base_url('assets/images/products/rimless-titanium-front.jpg') ?>" alt="Titanium Frames">
                        <span><strong>Featherlight Titanium</strong><small>Starts at &#8377;4,190</small></span>
                        <span class="os-mega-chev">&rsaquo;</span>
                    </a>
                    <a href="<?= site_url('shop?category=spectacles&gender=kids') ?>" class="os-mega-row">
                        <img src="<?= base_url('assets/images/products/kids-flex-front.jpg') ?>" alt="Kids Flex TR90">
                        <span><strong>Kids Flexible TR90</strong><small>Starts at &#8377;1,390</small></span>
                        <span class="os-mega-chev">&rsaquo;</span>
                    </a>
                </div>

                <div>
                    <a href="<?= site_url('shop?category=spectacles&gender=women') ?>" class="os-mega-banner os-mega-banner-rose">
                        <div>
                            <strong>WOMEN Eyeglasses</strong>
                            <small>Cat-Eye, Round &amp; Ultra-Slim Silhouette</small>
                        </div>
                        <img src="<?= base_url('assets/images/products/cateye-crimson-front.jpg') ?>" alt="Women Eyeglasses" class="os-mega-banner-thumb">
                    </a>
                    <a href="<?= site_url('shop?category=spectacles&shape=Cat-Eye') ?>" class="os-mega-row">
                        <img src="<?= base_url('assets/images/products/cateye-crimson-front.jpg') ?>" alt="Cat-Eye Eyeglasses">
                        <span><strong>Boutique Cat-Eye</strong><small>Starts at &#8377;2,290</small></span>
                        <span class="os-mega-chev">&rsaquo;</span>
                    </a>
                    <a href="<?= site_url('shop?category=spectacles&shape=Round') ?>" class="os-mega-row">
                        <img src="<?= base_url('assets/images/products/round-tortoise-front.jpg') ?>" alt="Round Eyeglasses">
                        <span><strong>Classic Round Acetate</strong><small>Starts at &#8377;1,990</small></span>
                        <span class="os-mega-chev">&rsaquo;</span>
                    </a>
                    <a href="<?= site_url('shop?category=spectacles&collection=bestsellers') ?>" class="os-mega-row">
                        <img src="<?= base_url('assets/images/products/rimless-titanium-front.jpg') ?>" alt="Best Sellers">
                        <span><strong>Sale &amp; Best Sellers</strong><small>Up to 20% OFF + OPTICAL10</small></span>
                        <span class="os-mega-chev">&rsaquo;</span>
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- 3. SUNGLASSES (MEN & WOMEN 2-COLUMN MEGA MENU) -->
    <div class="os-mega-item">
        <a href="<?= site_url('shop?category=sunglasses') ?>" class="os-mega-trigger">SUNGLASSES</a>
        <div class="os-mega-panel os-mega-panel-wide" role="menu">
            <div class="os-mega-cols-2">
                <div>
                    <a href="<?= site_url('shop?category=sunglasses&gender=men') ?>" class="os-mega-banner os-mega-banner-amber">
                        <div>
                            <strong>MEN Sunglasses</strong>
                            <small>with Polarized UV400 Lenses</small>
                        </div>
                        <img src="<?= base_url('assets/images/products/sun-aviator-front.jpg') ?>" alt="Men Sunglasses" class="os-mega-banner-thumb">
                    </a>
                    <a href="<?= site_url('shop?category=sunglasses&shape=Aviator') ?>" class="os-mega-row">
                        <img src="<?= base_url('assets/images/products/sun-aviator-front.jpg') ?>" alt="Polarized Aviator">
                        <span><strong>Highway Polarized Aviators</strong><small>Starts at &#8377;2,590</small></span>
                        <span class="os-mega-chev">&rsaquo;</span>
                    </a>
                    <a href="<?= site_url('shop?category=sunglasses&shape=Wayfarer') ?>" class="os-mega-row">
                        <img src="<?= base_url('assets/images/products/sun-wayfarer-front.jpg') ?>" alt="Classic Wayfarer">
                        <span><strong>Power-Ready Wayfarers</strong><small>Starts at &#8377;2,190</small></span>
                        <span class="os-mega-chev">&rsaquo;</span>
                    </a>
                </div>

                <div>
                    <a href="<?= site_url('shop?category=sunglasses&gender=women') ?>" class="os-mega-banner os-mega-banner-amber">
                        <div>
                            <strong>WOMEN Sunglasses</strong>
                            <small>Full UV400 Sun Shielding</small>
                        </div>
                        <img src="<?= base_url('assets/images/products/sun-oversized-front.jpg') ?>" alt="Women Sunglasses" class="os-mega-banner-thumb">
                    </a>
                    <a href="<?= site_url('shop?category=sunglasses&shape=Cat-Eye') ?>" class="os-mega-row">
                        <img src="<?= base_url('assets/images/products/sun-oversized-front.jpg') ?>" alt="Oversized Cat-Eye Sun">
                        <span><strong>Riviera Oversized Sun</strong><small>Starts at &#8377;2,990</small></span>
                        <span class="os-mega-chev">&rsaquo;</span>
                    </a>
                    <a href="<?= site_url('shop?category=sunglasses&collection=featured') ?>" class="os-mega-row">
                        <img src="<?= base_url('assets/images/cat-sunglasses.jpg') ?>" alt="Featured Sunglasses">
                        <span><strong>Sale Exclusive Sun</strong><small>Save up to 21% OFF</small></span>
                        <span class="os-mega-chev">&rsaquo;</span>
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- 4. CONTACTS (CLEAR & MONTHLY 2-COLUMN MEGA MENU) -->
    <div class="os-mega-item">
        <a href="<?= site_url('shop?category=contact-lenses') ?>" class="os-mega-trigger">CONTACTS</a>
        <div class="os-mega-panel os-mega-panel-wide" role="menu">
            <div class="os-mega-cols-2">
                <div>
                    <a href="<?= site_url('shop?category=contact-lenses') ?>" class="os-mega-banner os-mega-banner-blue">
                        <div>
                            <strong>CLEAR Contacts</strong>
                            <small>Up to 12% OFF with Member Tier</small>
                        </div>
                        <img src="<?= base_url('assets/images/products/cl-hydro-daily-front.jpg') ?>" alt="Clear Contacts" class="os-mega-banner-thumb">
                    </a>
                    <a href="<?= site_url('product/hydroclear-daily-disposable-30-pack') ?>" class="os-mega-row">
                        <img src="<?= base_url('assets/images/products/cl-hydro-daily-front.jpg') ?>" alt="Daily Disposable">
                        <span><strong>Daily Disposable (30 Pack)</strong><small>Starts at &#8377;1,250</small></span>
                        <span class="os-mega-chev">&rsaquo;</span>
                    </a>
                    <a href="<?= site_url('product/aquatoric-monthly-astigmatism-6-pack') ?>" class="os-mega-row">
                        <img src="<?= base_url('assets/images/products/cl-toric-monthly-front.jpg') ?>" alt="Toric Contact Lenses">
                        <span><strong>Toric / Astigmatism (6 Pack)</strong><small>Starts at &#8377;1,850</small></span>
                        <span class="os-mega-chev">&rsaquo;</span>
                    </a>
                </div>
                <div>
                    <div class="os-mega-banner os-mega-banner-slate">
                        <div>
                            <strong>COLOR &amp; SPECIALTY Lenses</strong>
                            <small>Breathable silicone hydrogel comfort</small>
                        </div>
                        <img src="<?= base_url('assets/images/cat-contact-lenses.jpg') ?>" alt="Contact Lens Packs" class="os-mega-banner-thumb">
                    </div>
                    <a href="<?= site_url('shop?category=contact-lenses') ?>" class="os-mega-row">
                        <img src="<?= base_url('assets/images/cat-contact-lenses.jpg') ?>" alt="All Powers">
                        <span><strong>All Contact Powers</strong><small>Starts at &#8377;1,250</small></span>
                        <span class="os-mega-chev">&rsaquo;</span>
                    </a>
                    <a href="<?= site_url('stores#book-appointment') ?>" class="os-mega-row">
                        <img src="<?= base_url('assets/images/hero-eyewear.jpg') ?>" alt="Contact Lens Fitting">
                        <span><strong>Free Studio Eye Exam</strong><small>Book optometrist lens fit</small></span>
                        <span class="os-mega-chev">&rsaquo;</span>
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- 5. PROGRESSIVE & BLUE-LIGHT -->
    <div class="os-mega-item">
        <a href="<?= site_url('shop?category=spectacles&sort=bestselling') ?>" class="os-mega-trigger">PROGRESSIVE</a>
        <div class="os-mega-panel os-mega-panel-compact" role="menu">
            <div class="os-mega-banner os-mega-banner-slate">
                <div>
                    <strong>Custom Lens Packages</strong>
                    <small>Anti-glare, digital blue-light &amp; multifocal fit</small>
                </div>
            </div>
            <a href="<?= site_url('shop?category=spectacles&material=Titanium') ?>" class="os-mega-row">
                <img src="<?= base_url('assets/images/products/rimless-titanium-front.jpg') ?>" alt="Lightweight Progressive Ready">
                <span><strong>Ultralight Progressive Frames</strong><small>11g Titanium comfort</small></span>
                <span class="os-mega-chev">&rsaquo;</span>
            </a>
            <a href="<?= site_url('shop?category=spectacles') ?>" class="os-mega-row">
                <img src="<?= base_url('assets/images/products/rect-obsidian-front.jpg') ?>" alt="Blue-Light Computer">
                <span><strong>Blue-Light Digital Block</strong><small>Custom coating (+&#8377;1,000)</small></span>
                <span class="os-mega-chev">&rsaquo;</span>
            </a>
            <a href="<?= site_url('stores#book-appointment') ?>" class="os-mega-row">
                <img src="<?= base_url('assets/images/cat-spectacles.jpg') ?>" alt="Book Progressive Fit">
                <span><strong>Book Optometrist PD Fit</strong><small>Complimentary studio check</small></span>
                <span class="os-mega-chev">&rsaquo;</span>
            </a>
        </div>
    </div>

    <!-- 6. OFFERS & BEST -->
    <div class="os-mega-item">
        <a href="<?= site_url('shop?collection=bestsellers') ?>" class="os-mega-trigger">OFFERS</a>
        <div class="os-mega-panel os-mega-panel-compact" role="menu">
            <div class="os-mega-banner os-mega-banner-teal">
                <div>
                    <strong>Offers, Best Sellers &amp; Discovery</strong>
                    <small>Use code OPTICAL10 or FIRST500 at checkout</small>
                </div>
            </div>
            <a href="<?= site_url('shop?collection=bestsellers') ?>" class="os-mega-row">
                <img src="<?= base_url('assets/images/products/sun-aviator-front.jpg') ?>" alt="Best Sellers">
                <span><strong>Best Sellers Spotlight</strong><small>Most chosen frames &amp; lenses</small></span>
                <span class="os-mega-chev">&rsaquo;</span>
            </a>
            <a href="<?= site_url('compare') ?>" class="os-mega-row">
                <img src="<?= base_url('assets/images/products/round-tortoise-front.jpg') ?>" alt="Compare Frames">
                <span><strong>Compare Frames Side-by-Side</strong><small>Measurements &amp; specs</small></span>
                <span class="os-mega-chev">&rsaquo;</span>
            </a>
            <a href="<?= site_url(($currentRole ?? '') === 'customer' ? 'customer/style-dna' : 'register') ?>" class="os-mega-row">
                <img src="<?= base_url('assets/images/products/cateye-crimson-front.jpg') ?>" alt="Style DNA">
                <span><strong>Personal Style DNA</strong><small>Tailored recommendations</small></span>
                <span class="os-mega-chev">&rsaquo;</span>
            </a>
            <a href="<?= site_url('shop') ?>" class="os-mega-row">
                <img src="<?= base_url('assets/images/hero-eyewear.jpg') ?>" alt="All Eyewear">
                <span><strong>All Eyewear Catalog</strong><small>Filter by brand, shape &amp; budget</small></span>
                <span class="os-mega-chev">&rsaquo;</span>
            </a>
        </div>
    </div>

    <!-- 7. STORES & EYE TEST APPOINTMENT -->
    <div class="os-mega-item">
        <a href="<?= site_url('stores') ?>" class="os-mega-trigger <?= ($activeRoute ?? '') === 'stores' ? 'is-active' : '' ?>">STORES</a>
        <div class="os-mega-panel os-mega-panel-compact" role="menu">
            <div class="os-mega-banner os-mega-banner-slate">
                <div>
                    <strong>Optical Stop Studios Near You</strong>
                    <small>4 Bengaluru locations &bull; Free Optometrist Exam</small>
                </div>
            </div>
            <a href="<?= site_url('stores') ?>" class="os-mega-row">
                <img src="<?= base_url('assets/images/hero-eyewear.jpg') ?>" alt="Find Nearby Store">
                <span><strong>Find a Store Near You</strong><small>Area search, map &amp; hours</small></span>
                <span class="os-mega-chev">&rsaquo;</span>
            </a>
            <a href="<?= site_url('stores#book-appointment') ?>" class="os-mega-row">
                <img src="<?= base_url('assets/images/cat-spectacles.jpg') ?>" alt="Book Free Eye Test">
                <span><strong>Book Your Free Eye Test</strong><small>Instant confirmation code</small></span>
                <span class="os-mega-chev">&rsaquo;</span>
            </a>
            <a href="<?= site_url('chatbot') ?>" class="os-mega-row">
                <img src="<?= base_url('assets/images/cat-sunglasses.jpg') ?>" alt="Optical Assistant">
                <span><strong>Ask Optical Assistant</strong><small>Multilingual voice &amp; chat</small></span>
                <span class="os-mega-chev">&rsaquo;</span>
            </a>
        </div>
    </div>
</nav>
