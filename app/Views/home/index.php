<?php
/**
 * FILE: index.php
 *
 * PURPOSE:
 * Optical Stop luxury, Nordic pearl & oceanic-petrol storefront homepage powered
 * dynamically by live database categories, 10 eyewear brands, 22+ frames & lenses,
 * full-bleed Celebrity Lookbook motion campaign reels ("display fully, info on scroll"),
 * 4-tile editorial category cards, eye-exam studio card, marble-pedestal showcase,
 * scrollable product carousels, lifestyle mood tabs, face-shape fit finder,
 * wearer stories, and nearby optical studio locator.
 *
 * LOCATION:
 * app/Views/home/
 */

$categoryCardMeta = [
    'spectacles'     => ['img' => 'assets/images/cat-spectacles.jpg', 'sub' => 'See Clearly'],
    'sunglasses'     => ['img' => 'assets/images/cat-sunglasses.jpg', 'sub' => 'Shine Brighter'],
    'contact-lenses' => ['img' => 'assets/images/cat-contact-lenses.jpg', 'sub' => 'See Better'],
];

$brandTaglines = [
    'john-jacobs'           => 'Hand-Finished Italian Acetate & Studio Craft',
    'vincent-chase'         => 'Modern Everyday Silhouettes & Rich Pigments',
    'airflex-optics'        => 'Weightless Japanese Beta-Titanium & TR90',
    'solis-polar'           => 'High-Contrast TAC Polarized UV400 Optics',
    'aquasight'             => 'Breathable Silicone Hydrogel Hydration Tech',
    'lenskraft-atelier'     => 'Parisian Beveled Acetate & Sculpted Cat-Eyes',
    'persol-craft-heritage' => 'Heritage Keyhole Bridges & Mineral Sun Optics',
    'titanium-zero-tokyo'   => 'Sub-10g Zero-Gravity Rimless Craftsmanship',
    'rove-meridian'         => 'Crystal Champagne Acetate & Urban Clarity',
    'clearvue-clinical'     => 'Swiss Blue-Block & Extended-Wear Hydrogel',
];
?>
<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>

<?= $this->include('home/_hero_carousel') ?>

<?= $this->include('home/_celeb_ads_showcase') ?>

<!-- 4-Tile Editorial Category Row + Clinical Eye Examination Card + Pedestals Showcase -->
<section class="os-section os-reveal">
    <div class="os-container">
        <div class="os-quad-cat-grid">
            <?php foreach ($categories ?? [] as $cat): ?>
                <?php $meta = $categoryCardMeta[$cat['slug']] ?? ['img' => 'assets/images/cat-spectacles.jpg', 'sub' => 'Explore Collection']; ?>
                <a href="<?= site_url('shop?category=' . urlencode((string) $cat['slug'])) ?>" class="os-quad-cat-card">
                    <img src="<?= esc(base_url($meta['img']), 'attr') ?>" alt="<?= esc($cat['name'], 'attr') ?>">
                    <div class="os-quad-cat-scrim">
                        <div>
                            <h3><?= esc($cat['name']) ?></h3>
                            <span><?= esc($meta['sub']) ?> &rarr;</span>
                        </div>
                        <span class="os-quad-arrow-btn" aria-hidden="true">&rarr;</span>
                    </div>
                </a>
            <?php endforeach; ?>

            <a href="<?= site_url('shop?category=spectacles&material=Titanium') ?>" class="os-quad-cat-card">
                <img src="<?= base_url('assets/images/cat-progressive-lens.jpg') ?>" alt="Progressive Lenses">
                <div class="os-quad-cat-scrim">
                    <div>
                        <h3>Progressive</h3>
                        <span>See All Near &amp; Far &rarr;</span>
                    </div>
                    <span class="os-quad-arrow-btn" aria-hidden="true">&rarr;</span>
                </div>
            </a>
        </div>

        <!-- Book an Eye Examination Editorial Banner -->
        <div class="os-exam-feature-card os-mt-md">
            <img src="<?= base_url('assets/images/banner-eye-exam.jpg') ?>" alt="Licensed optometrist adjusting optical phoropter" class="os-editorial-bg">
            <div class="os-editorial-copy">
                <h2>Book an Eye Examination</h2>
                <p>Take the first step towards sharper, relaxed vision across 16+ studios.</p>
                <a href="<?= site_url('stores#book-appointment') ?>" class="os-btn os-btn-primary">Book Appointment &rarr;</a>
            </div>
        </div>

        <!-- FEATURED COLLECTION: Frames for every you. -->
        <div class="os-pedestal-showcase os-mt-md">
            <img src="<?= base_url('assets/images/featured-pedestals.jpg') ?>" alt="Curated Optical Stop frames on white marble pedestals" class="os-editorial-bg">
            <div class="os-editorial-copy">
                <span class="os-eyebrow">Featured Collection</span>
                <h2>Frames for every <em>you.</em></h2>
                <p>From timeless Italian tortoise classics to crystal-clear contemporary silhouettes.</p>
                <a href="<?= site_url('shop?collection=featured') ?>" class="os-btn os-btn-outline">Shop Collection &rarr;</a>
            </div>
        </div>
    </div>
</section>

<!-- Most Loved Best Sellers (Horizontal Scroll-Snap Carousel) -->
<?php if (! empty($bestSellers)): ?>
<section class="os-section os-section-alt os-reveal" data-os-carousel>
    <div class="os-container">
        <div class="os-health-header os-section-head">
            <div>
                <span class="os-eyebrow">Trending Across All Stores</span>
                <h2 class="os-serif-display">Signature Best Sellers</h2>
                <p>Our highest-rated frames and daily contact lenses loved by everyday wearers.</p>
            </div>
            <div class="os-carousel-head-controls">
                <button type="button" class="os-carousel-nav-btn" data-os-scroll="prev" aria-label="Scroll best sellers left">&lsaquo;</button>
                <button type="button" class="os-carousel-nav-btn" data-os-scroll="next" aria-label="Scroll best sellers right">&rsaquo;</button>
                <a href="<?= site_url('shop?collection=bestsellers') ?>" class="os-btn os-btn-outline os-btn-sm">View All</a>
            </div>
        </div>
        <div class="os-carousel-track">
            <?php foreach ($bestSellers as $product): ?>
                <?= view('customer/products/_product_card', ['product' => $product]) ?>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- Curated Optical Brands (10 Luxury Houses) -->
<?php if (! empty($brands)): ?>
<section class="os-section os-reveal">
    <div class="os-container">
        <div class="os-health-header os-section-head">
            <div>
                <span class="os-eyebrow">World-Class Craftsmanship &bull; <?= count($brands) ?> Eyewear Houses</span>
                <h2 class="os-serif-display">Prestigious Eyewear Houses</h2>
                <p>Explore our expanded global optical houses curated for material durability, lightness, and precision clarity.</p>
            </div>
            <a href="<?= site_url('shop') ?>" class="os-btn os-btn-outline os-btn-sm">Explore All Brands</a>
        </div>
        <div class="os-brand-showcase-grid">
            <?php foreach ($brands as $brand): ?>
                <a href="<?= site_url('shop?brand=' . urlencode((string) $brand['slug'])) ?>" class="os-card os-brand-card">
                    <div class="os-brand-card-top">
                        <span class="os-badge os-badge-navy"><?= esc($brand['country'] ?: 'Global') ?></span>
                        <span class="os-brand-count"><?= esc((string) ($brand['product_count'] ?? 0)) ?> Styles</span>
                    </div>
                    <div class="os-brand-thumb">
                        <?php if (! empty($brand['sample_image'])): ?>
                            <img src="<?= esc(base_url($brand['sample_image']), 'attr') ?>" alt="<?= esc($brand['name'], 'attr') ?>">
                        <?php endif; ?>
                    </div>
                    <h3><?= esc($brand['name']) ?></h3>
                    <p><?= esc($brandTaglines[$brand['slug']] ?? ($brand['description'] ?? 'Precision optical collection')) ?></p>
                    <span class="os-category-arrow">Shop <?= esc($brand['name']) ?> &rarr;</span>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<?= $this->include('home/_interactive_discovery') ?>

<!-- Explore by Frame Silhouette -->
<?php if (! empty($shapeCounts)): ?>
<section class="os-section os-section-compact os-reveal">
    <div class="os-container">
        <div class="os-health-header os-section-head">
            <div>
                <span class="os-eyebrow">Precision Face Geometry</span>
                <h2 class="os-serif-display">Find Your Ideal Frame Silhouette</h2>
                <p>Filter immediately by architectural frame shape tailored to your proportions.</p>
            </div>
            <a href="<?= site_url('shop') ?>" class="os-btn os-btn-outline os-btn-sm">View All Shapes</a>
        </div>
        <div class="os-shape-grid">
            <?php foreach ($shapeCounts as $shapeRow): ?>
                <?php $shapeName = (string) ($shapeRow['frame_shape'] ?? ''); ?>
                <a href="<?= site_url('shop?shape=' . urlencode($shapeName)) ?>" class="os-shape-pill-card">
                    <span class="os-shape-glyph os-shape-<?= esc(strtolower(str_replace(' ', '-', $shapeName)), 'attr') ?>" aria-hidden="true"></span>
                    <strong><?= esc($shapeName) ?></strong>
                    <small><?= esc((string) ($shapeRow['product_count'] ?? 0)) ?> available</small>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- Editor's Featured Masterpieces (Horizontal Scroll-Snap Carousel) -->
<?php if (! empty($featured)): ?>
<section class="os-section os-section-alt os-reveal" data-os-carousel>
    <div class="os-container">
        <div class="os-health-header os-section-head">
            <div>
                <span class="os-eyebrow">Atelier Selection</span>
                <h2 class="os-serif-display">Featured Masterpieces</h2>
                <p>Architecturally balanced frames handpicked by our resident opticians.</p>
            </div>
            <div class="os-carousel-head-controls">
                <button type="button" class="os-carousel-nav-btn" data-os-scroll="prev" aria-label="Scroll featured frames left">&lsaquo;</button>
                <button type="button" class="os-carousel-nav-btn" data-os-scroll="next" aria-label="Scroll featured frames right">&rsaquo;</button>
                <a href="<?= site_url('shop?collection=featured') ?>" class="os-btn os-btn-outline os-btn-sm">View Collection</a>
            </div>
        </div>
        <div class="os-carousel-track">
            <?php foreach ($featured as $product): ?>
                <?= view('customer/products/_product_card', ['product' => $product]) ?>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- Humanized Wearer Stories & Resident Optician Care -->
<section class="os-section os-reveal">
    <div class="os-container">
        <div class="os-health-header os-section-head">
            <div>
                <span class="os-eyebrow">Real People &bull; Real Confidence</span>
                <h2 class="os-serif-display">Loved by Everyday Wearers Across India</h2>
                <p>Honest feedback from customers who tried frames on camera, polled family, and visited our studios.</p>
            </div>
            <a href="<?= site_url('stores#book-appointment') ?>" class="os-btn os-btn-outline os-btn-sm">Meet Our Opticians</a>
        </div>
        <div class="os-card-grid os-grid-3">
            <article class="os-card os-wearer-card">
                <div class="os-wearer-head">
                    <span class="os-wearer-avatar" aria-hidden="true">RS</span>
                    <div>
                        <strong>Riya Sharma &bull; Bengaluru</strong>
                        <small class="os-muted" style="display:block;">Velvet Crimson Cat-Eye Frame</small>
                    </div>
                </div>
                <p class="os-wearer-quote">&ldquo;Used the live Camera Try-On and shared two snapshots with my sister through Family Frame Voting before buying. Zero second-guessing!&rdquo;</p>
                <span class="os-badge os-badge-teal" style="align-self:flex-start;">Verified Studio Member</span>
            </article>

            <article class="os-card os-wearer-card">
                <div class="os-wearer-head">
                    <span class="os-wearer-avatar" aria-hidden="true">AK</span>
                    <div>
                        <strong>Arjun Kulkarni &bull; Pune</strong>
                        <small class="os-muted" style="display:block;">AeroPure Titanium Rimless</small>
                    </div>
                </div>
                <p class="os-wearer-quote">&ldquo;At 11 grams I genuinely forget I am wearing glasses during 9-hour coding days. Walked into the studio for free nose-pad tuning too.&rdquo;</p>
                <span class="os-badge os-badge-navy" style="align-self:flex-start;">Gold Loyalty Tier</span>
            </article>

            <article class="os-card os-wearer-card">
                <div class="os-wearer-head">
                    <span class="os-wearer-avatar" aria-hidden="true">NM</span>
                    <div>
                        <strong>Neha Menon &bull; Kochi</strong>
                        <small class="os-muted" style="display:block;">Highway Gold Polarized Aviator</small>
                    </div>
                </div>
                <p class="os-wearer-quote">&ldquo;My afternoon drives feel effortless now with zero windshield glare, and the QR Frame Passport keeps my 12-month warranty handy.&rdquo;</p>
                <span class="os-badge os-badge-success" style="align-self:flex-start;">Passport Verified</span>
            </article>
        </div>
    </div>
</section>

<!-- Intelligent Optical Stop Experience -->
<section class="os-section os-innovation-band os-reveal">
    <div class="os-container">
        <div class="os-section-head">
            <span class="os-eyebrow os-eyebrow-light">Beyond Ordinary Eyewear Stores</span>
            <h2>The Optical Stop Intelligent Experience</h2>
            <p>Smarter tools designed to remove every guesswork step from choosing eyewear.</p>
        </div>
        <div class="os-card-grid os-grid-4">
            <article class="os-innovation-card">
                <span class="os-innovation-num">01</span>
                <h3>3D &amp; Camera Face Fit</h3>
                <p>Inspect frames from every studio angle in WebGL 3D, or launch Camera Try-On that automatically resizes to your face.</p>
                <a href="<?= site_url('shop') ?>">Try Any Frame &rarr;</a>
            </article>
            <article class="os-innovation-card">
                <span class="os-innovation-num">02</span>
                <h3>Personal Style DNA</h3>
                <p>Save your ideal silhouette, material, budget, and occasion preferences into a shareable optical profile.</p>
                <a href="<?= site_url(($currentRole ?? '') === 'customer' ? 'customer/style-dna' : 'register') ?>">Create Style DNA &rarr;</a>
            </article>
            <article class="os-innovation-card">
                <span class="os-innovation-num">03</span>
                <h3>Family Frame Voting</h3>
                <p>Shortlist your top candidates and share a private voting link with friends and family before checking out.</p>
                <a href="<?= site_url(($currentRole ?? '') === 'customer' ? 'customer/frame-voting' : 'register') ?>">Launch a Poll &rarr;</a>
            </article>
            <article class="os-innovation-card">
                <span class="os-innovation-num">04</span>
                <h3>Digital Frame Passport</h3>
                <p>Every purchased frame receives a QR-verifiable authenticity record, warranty timeline, and lens-care log.</p>
                <a href="<?= site_url('compare') ?>">Compare &amp; Verify &rarr;</a>
            </article>
        </div>
    </div>
</section>

<!-- New Arrivals (Horizontal Scroll-Snap Carousel) -->
<?php if (! empty($newArrivals)): ?>
<section class="os-section os-section-alt os-reveal" data-os-carousel>
    <div class="os-container">
        <div class="os-health-header os-section-head">
            <div>
                <span class="os-eyebrow">Latest Atelier Releases</span>
                <h2 class="os-serif-display">New Arrivals</h2>
                <p>Fresh seasonal colourways, sculpted rims, and ultra-flexible frames just added.</p>
            </div>
            <div class="os-carousel-head-controls">
                <button type="button" class="os-carousel-nav-btn" data-os-scroll="prev" aria-label="Scroll new arrivals left">&lsaquo;</button>
                <button type="button" class="os-carousel-nav-btn" data-os-scroll="next" aria-label="Scroll new arrivals right">&rsaquo;</button>
                <a href="<?= site_url('shop?collection=new') ?>" class="os-btn os-btn-outline os-btn-sm">View New Arrivals</a>
            </div>
        </div>
        <div class="os-carousel-track">
            <?php foreach ($newArrivals as $product): ?>
                <?= view('customer/products/_product_card', ['product' => $product]) ?>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- Store Visit, Nearby Locator & Free Eye Test Appointment -->
<section class="os-section os-reveal">
    <div class="os-container">
        <div class="os-locator-bar">
            <div>
                <span class="os-eyebrow">In-Person Eye Care Studios</span>
                <h2 class="os-serif-display">Find a Store Near You</h2>
            </div>
            <form action="<?= site_url('stores') ?>" method="get" class="os-locator-search-form">
                <input type="search" name="q" class="os-input" placeholder="Search Area or City (e.g. Mumbai, Bengaluru, Indiranagar)">
                <button type="submit" class="os-btn os-btn-primary os-btn-sm">Find Nearby Store</button>
                <a href="<?= site_url('stores#book-appointment') ?>" class="os-btn os-btn-outline os-btn-sm">Book Free Eye Test</a>
            </form>
        </div>

        <div class="os-locator-grid os-mt-md">
            <div class="os-eye-test-banner">
                <span class="os-badge os-badge-teal">Free Eye Exam &bull; Zero Obligation</span>
                <h2>BOOK YOUR FREE EYE TEST</h2>
                <p>Available across all Optical Stop retail studios. Licensed optometrist refraction, 3D frame fitting &amp; ultrasonic cleaning.</p>
                <div class="os-hero-cta">
                    <a href="<?= site_url('stores#book-appointment') ?>" class="os-btn os-btn-outline-light">Book an Appointment</a>
                    <a href="<?= site_url('chatbot') ?>" class="os-btn os-btn-primary os-btn-sm">Ask Optical Assistant</a>
                </div>
            </div>

            <div class="os-card-grid os-grid-2">
                <?php foreach (array_slice($stores ?? [], 0, 4) as $st): ?>
                    <article class="os-card os-store-card">
                        <div class="os-form-row-between">
                            <span class="os-badge os-badge-success">&bull; Open Now</span>
                            <span class="os-store-rating">&#9733; <?= esc((string) $st['rating']) ?></span>
                        </div>
                        <h3 class="os-mt-sm"><?= esc($st['area']) ?> Studio</h3>
                        <p class="os-muted"><small><?= esc($st['address']) ?></small></p>
                        <div class="os-form-row-between os-mt-sm">
                            <small class="os-muted"><?= esc($st['hours']) ?></small>
                            <a href="<?= site_url('stores?store=' . $st['id']) ?>#book-appointment" class="os-category-arrow">Book Here &rarr;</a>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</section>

<?= $this->endSection() ?>
