<?= $this->extend('layouts/lensora_home') ?>
<?= $this->section('content') ?>

<?php
$store = $storeConfig ?? config('Store');

// Normalize Optical Stop HomeController variables cleanly without requiring backend controller edits
$bestsellersList = array_values($bestsellers ?? $bestSellers ?? $featured ?? []);
$featuredList    = array_values($featured ?? $bestsellersList);
$newArrivalsList = array_values($newArrivals ?? $bestsellersList);

$allPool = [];
foreach (array_merge($bestsellersList, $featuredList, $newArrivalsList) as $row) {
    $k = (int) ($row['id'] ?? count($allPool));
    if (! isset($allPool[$k])) {
        $allPool[$k] = $row;
    }
}
$allPool = array_values($allPool);

$tabCollections = [
    'bestsellers' => array_slice($bestsellersList ?: $allPool, 0, 8),
    'new'         => array_slice($newArrivalsList ?: $allPool, 0, 8),
    'eyeglasses'  => array_slice(array_values(array_filter($allPool, static fn ($r) => ($r['category_slug'] ?? '') === 'spectacles')) ?: $allPool, 0, 8),
    'sunglasses'  => array_slice(array_values(array_filter($allPool, static fn ($r) => ($r['category_slug'] ?? '') === 'sunglasses')) ?: $allPool, 0, 8),
    'premium'     => array_slice($featuredList ?: $allPool, 0, 8),
    'men'         => array_slice(array_values(array_filter($allPool, static fn ($r) => in_array(strtolower((string) ($r['gender'] ?? '')), ['men', 'unisex'], true))) ?: $allPool, 0, 8),
    'women'       => array_slice(array_values(array_filter($allPool, static fn ($r) => in_array(strtolower((string) ($r['gender'] ?? '')), ['women', 'unisex'], true))) ?: $allPool, 0, 8),
];

$totalStores = $totalStores ?? (! empty($stores) ? count($stores) : 16);

$shapes = $shapes ?? [
    ['name' => 'Rectangle',  'hint' => 'Round & Oval Faces'],
    ['name' => 'Square',     'hint' => 'Soft & Round Faces'],
    ['name' => 'Round',      'hint' => 'Square & Diamond'],
    ['name' => 'Aviator',    'hint' => 'All Face Types'],
    ['name' => 'Cat-Eye',    'hint' => 'Diamond & Oval'],
    ['name' => 'Geometric',  'hint' => 'Bold & Architectural'],
    ['name' => 'Wayfarer',   'hint' => 'Classic Universal'],
];

$materials = $materials ?? [
    ['name' => 'Acetate',   'desc' => 'Rich Italian cellulose glow',   'img' => 'assets/lensora/images/prod-cateye-tortoise.jpg'],
    ['name' => 'Titanium',  'desc' => 'Featherlight zero-corrosion',   'img' => 'assets/lensora/images/prod-rimless-titanium.jpg'],
    ['name' => 'Stainless', 'desc' => 'Crisp architectural precision', 'img' => 'assets/lensora/images/prod-round-gold.jpg'],
    ['name' => 'TR90',      'desc' => 'Memory-flex daily durability',  'img' => 'assets/lensora/images/prod-rect-black.jpg'],
];

$brands = array_map(static function ($b) {
    return [
        'name'    => $b['name'] ?? 'Optical House',
        'slug'    => $b['slug'] ?? 'shop',
        'tagline' => $b['tagline'] ?? ($b['description'] ?? 'Precision Eyewear Craftsmanship'),
    ];
}, $brands ?? []);

$coupons = $coupons ?? [
    ['code' => $store->promoCode, 'discount_type' => 'percent', 'discount_value' => 20, 'description' => $store->promoHeadline, 'min_order' => 1500],
    ['code' => 'FIRST500',        'discount_type' => 'flat',    'discount_value' => 500, 'description' => 'Flat ₹500 Off on Complete Rx Frames + Lenses', 'min_order' => 2499],
    ['code' => 'TRYON3D',         'discount_type' => 'percent', 'discount_value' => 15, 'description' => 'Extra 15% Off Titanium & Polarized Sunglasses', 'min_order' => 1999],
];

$p0 = $allPool[0] ?? ['slug' => '', 'name' => 'Velvet Crimson Cat-Eye Frame', 'primary_image' => 'assets/lensora/images/prod-cateye-tortoise.jpg'];
$p1 = $allPool[1] ?? ['slug' => '', 'name' => 'AeroPure Titanium Rimless',    'primary_image' => 'assets/lensora/images/prod-rimless-titanium.jpg'];
$p2 = $allPool[2] ?? ['slug' => '', 'name' => 'Highway Gold Polarized Aviator','primary_image' => 'assets/lensora/images/prod-aviator-sun.jpg'];

$reviews = $reviews ?? [
    [
        'full_name'     => 'Riya Sharma',
        'rating'        => 5,
        'title'         => 'Camera Try-On made sizing effortless!',
        'comment'       => 'Used the Camera Fit and shared two frames via Family Frame Voting before ordering. Fits straight out of the box.',
        'product_slug'  => $p0['slug'] ?? '',
        'product_name'  => $p0['name'] ?? 'Atelier Frame',
        'product_image' => $p0['primary_image'] ?? 'assets/lensora/images/prod-cateye-tortoise.jpg',
    ],
    [
        'full_name'     => 'Arjun Kulkarni',
        'rating'        => 5,
        'title'         => 'Featherlight titanium all day',
        'comment'       => 'Zero nose-bridge fatigue during 9-hour coding sessions. The finish looks genuinely luxury.',
        'product_slug'  => $p1['slug'] ?? '',
        'product_name'  => $p1['name'] ?? 'Titanium Series',
        'product_image' => $p1['primary_image'] ?? 'assets/lensora/images/prod-rimless-titanium.jpg',
    ],
    [
        'full_name'     => 'Neha Menon',
        'rating'        => 5,
        'title'         => 'Crystal clear afternoon driving',
        'comment'       => 'Polarization removes harsh dashboard glare cleanly and the studio appointment for eye testing was seamless.',
        'product_slug'  => $p2['slug'] ?? '',
        'product_name'  => $p2['name'] ?? 'Polarized Aviator',
        'product_image' => $p2['primary_image'] ?? 'assets/lensora/images/prod-aviator-sun.jpg',
    ],
];

// Hero campaign slides — auto-switches to native HTML5 <video> whenever matching MP4/WebM exists
$heroSlides = [
    [
        'mp4'    => 'assets/lensora/videos/hero-titanium.mp4',
        'webm'   => 'assets/lensora/videos/hero-titanium.webm',
        'image'  => 'assets/lensora/images/hero-titanium.jpg',
        'cam'    => 'lk-cam-1',
        'alt'    => 'Titanium Pro Series',
        'corner' => 'LIGHTER,<br>STRONGER',
        'title'  => 'TITANIUM',
        'sub'    => 'PRO SERIES · 8.6G FEATHERLIGHT',
        'cta'    => 'Shop Now',
        'url'    => 'shop?material=Titanium',
    ],
    [
        'mp4'    => 'assets/lensora/videos/hero-sunglasses.mp4',
        'webm'   => 'assets/lensora/videos/hero-sunglasses.webm',
        'image'  => 'assets/lensora/images/hero-sunglasses.jpg',
        'cam'    => 'lk-cam-2',
        'alt'    => 'Solstice Polarized Sunglasses',
        'corner' => 'UV400,<br>POLARIZED',
        'title'  => 'SOLSTICE',
        'sub'    => 'COASTAL SUN EDIT',
        'cta'    => 'Explore Sunglasses',
        'url'    => 'shop?category=sunglasses',
    ],
    [
        'mp4'    => 'assets/lensora/videos/hero-eyeglasses.mp4',
        'webm'   => 'assets/lensora/videos/hero-eyeglasses.webm',
        'image'  => 'assets/lensora/images/hero-eyeglasses.jpg',
        'cam'    => 'lk-cam-3',
        'alt'    => 'Architectural Optical Eyeglasses',
        'corner' => 'FREE<br>LENSES',
        'title'  => 'OPTICAL',
        'sub'    => 'ARCHITECTURAL SERIES',
        'cta'    => 'Shop Eyeglasses',
        'url'    => 'shop?category=spectacles',
    ],
    [
        'mp4'    => 'assets/lensora/videos/hero-computer.mp4',
        'webm'   => 'assets/lensora/videos/hero-computer.webm',
        'image'  => 'assets/lensora/images/cat-computer.jpg',
        'cam'    => 'lk-cam-1',
        'alt'    => 'Blue-Shield Computer Glasses',
        'corner' => 'ZERO<br>GLARE',
        'title'  => 'BLUESHIELD',
        'sub'    => 'TR90 SCREEN PROTECTION',
        'cta'    => 'Shop Blue-Cut',
        'url'    => 'shop?category=spectacles&material=TR90',
    ],
    [
        'mp4'    => 'assets/lensora/videos/hero-tortoise.mp4',
        'webm'   => 'assets/lensora/videos/hero-tortoise.webm',
        'image'  => 'assets/lensora/images/prod-cateye-tortoise.jpg',
        'cam'    => 'lk-cam-2',
        'alt'    => 'Handcrafted Italian Acetate',
        'corner' => 'ITALIAN<br>ACETATE',
        'title'  => 'SIENNA',
        'sub'    => 'SCULPTED TORTOISE EDIT',
        'cta'    => 'Explore Cat-Eye',
        'url'    => 'shop?material=Acetate',
    ],
    [
        'mp4'    => 'assets/lensora/videos/hero-aviator.mp4',
        'webm'   => 'assets/lensora/videos/hero-aviator.webm',
        'image'  => 'assets/lensora/images/prod-aviator-sun.jpg',
        'cam'    => 'lk-cam-3',
        'alt'    => 'Double-Bridge Aviator Sunglasses',
        'corner' => 'ICONIC<br>DESIGN',
        'title'  => 'AVIATOR',
        'sub'    => 'DOUBLE-BRIDGE POLARIZED',
        'cta'    => 'Shop Aviators',
        'url'    => 'shop?shape=Aviator',
    ],
    [
        'mp4'    => 'assets/lensora/videos/hero-atelier.mp4',
        'webm'   => 'assets/lensora/videos/hero-atelier.webm',
        'image'  => 'assets/lensora/images/store-interior.jpg',
        'cam'    => 'lk-cam-1',
        'alt'    => 'Flagship Optical Boutiques',
        'corner' => 'FREE<br>EYE TEST',
        'title'  => 'ATELIER',
        'sub'    => 'VISIT OUR FLAGSHIP STUDIOS',
        'cta'    => 'Find a Store',
        'url'    => 'stores',
    ],
];

// #Trending at [Store Brand] — 7 large portrait advertising campaigns
$campaigns = [
    [
        'title'  => 'Premium Eyewear',
        'sub'    => 'Titanium Pro · Starts at ₹3,299',
        'badge'  => 'Premium Edit',
        'mp4'    => 'assets/lensora/videos/reel-titanium.mp4',
        'frames' => ['assets/lensora/images/prod-rimless-titanium.jpg', 'assets/lensora/images/hero-titanium.jpg'],
        'desc'   => 'Featherlight beta-titanium silhouettes precision-crafted for executive clarity.',
        'url'    => 'shop?material=Titanium',
    ],
    [
        'title'  => 'Flexible Frames',
        'sub'    => 'Memory TR90 & Clip-On Switch',
        'badge'  => 'All-Day Flex',
        'mp4'    => 'assets/lensora/videos/reel-flex.mp4',
        'frames' => ['assets/lensora/images/prod-switch-frames.jpg', 'assets/lensora/images/cat-computer.jpg'],
        'desc'   => 'Bend-proof TR90 frames and snap-on magnetic sun clips that move seamlessly with your day.',
        'url'    => 'shop?material=TR90',
    ],
    [
        'title'  => "Women's Collection",
        'sub'    => 'Tortoise Cat-Eye & Gold Icons',
        'badge'  => 'Editorial Look',
        'mp4'    => 'assets/lensora/videos/reel-gold.mp4',
        'frames' => ['assets/lensora/images/campaign-women-sun.jpg', 'assets/lensora/images/prod-cateye-tortoise.jpg'],
        'desc'   => 'Sculpted Italian acetate cat-eyes and satin gold wireframes for sunlit confidence.',
        'url'    => 'shop?gender=women',
    ],
    [
        'title'  => "Men's Collection",
        'sub'    => 'Matte Acetates & Polarized Shades',
        'badge'  => 'Men’s Edit',
        'mp4'    => 'assets/lensora/videos/reel-sunglasses.mp4',
        'frames' => ['assets/lensora/images/campaign-men.jpg', 'assets/lensora/images/prod-rect-black.jpg'],
        'desc'   => 'Architectural matte black rectangles, browlines, and UV400 coastal shades.',
        'url'    => 'shop?gender=men',
    ],
    [
        'title'  => 'New Arrivals',
        'sub'    => '2026 Studio Capsule Drop',
        'badge'  => 'Just Landed',
        'mp4'    => 'assets/lensora/videos/reel-new.mp4',
        'frames' => ['assets/lensora/images/campaign-computer-woman.jpg', 'assets/lensora/images/prod-round-gold.jpg'],
        'desc'   => 'Freshly released optical icons designed with zero-glare German-grade lenses.',
        'url'    => 'shop?collection=new',
    ],
    [
        'title'  => 'Buy 2 Get 2 Free',
        'sub'    => 'Duo Offer · Code ' . $store->promoCode,
        'badge'  => 'Special Offer',
        'mp4'    => 'assets/lensora/videos/reel-offer.mp4',
        'frames' => ['assets/lensora/images/prod-duo-offer.jpg', 'assets/lensora/images/prod-wayfarer-sun.jpg'],
        'desc'   => 'Pair everyday optical frames with polarized sunglasses and save big across the collection.',
        'url'    => 'shop?collection=bestsellers',
    ],
    [
        'title'  => 'Kids Vision Zone',
        'sub'    => 'Safe, Flexible & Screen-Ready',
        'badge'  => 'Junior Flex',
        'mp4'    => 'assets/lensora/videos/reel-kids.mp4',
        'frames' => ['assets/lensora/images/campaign-kids.jpg', 'assets/lensora/images/cat-computer.jpg'],
        'desc'   => 'Hypoallergenic, impact-resistant frames built for active learners aged 6–12.',
        'url'    => 'shop?gender=kids',
    ],
];

// Top Categories — Actual Eyewear Product Photograph Tiles
$topCategories = [
    ['name' => 'Eyeglasses',     'img' => 'assets/lensora/images/prod-rect-black.jpg',      'url' => 'shop?category=spectacles',     'badge' => null],
    ['name' => 'Sunglasses',     'img' => 'assets/lensora/images/prod-aviator-sun.jpg',     'url' => 'shop?category=sunglasses',     'badge' => null],
    ['name' => 'Contact Lenses', 'img' => 'assets/lensora/images/prod-contact-lenses.jpg',  'url' => 'shop?category=contact-lenses', 'badge' => null],
    ['name' => 'Switch Frames',  'img' => 'assets/lensora/images/prod-switch-frames.jpg',   'url' => 'shop?material=TR90',           'badge' => 'New'],
    ['name' => 'Kids Glasses',   'img' => 'assets/lensora/images/campaign-kids.jpg',        'url' => 'shop?gender=kids',             'badge' => null],
    ['name' => 'Sale',           'img' => 'assets/lensora/images/prod-duo-offer.jpg',       'url' => 'shop?sort=price_asc',          'badge' => 'Up to 30%'],
];

$anyHeroVideo = false;
foreach ($heroSlides as $hs) {
    if (is_file(FCPATH . $hs['mp4']) || is_file(FCPATH . $hs['webm'])) { $anyHeroVideo = true; break; }
}
?>

<!-- 1. HERO SECTION — Full-Width Campaign Slider (Real Video Auto-Support + Animated Motion Stage) -->
<section class="lk-hero">
    <div id="heroCarousel" class="carousel slide carousel-fade">
        <canvas id="heroMotionCanvas" aria-hidden="true"></canvas>
        <div class="lk-light-sweep" aria-hidden="true"></div>

        <div class="carousel-indicators">
            <?php foreach ($heroSlides as $i => $s): ?>
                <button type="button" data-bs-target="#heroCarousel" data-bs-slide-to="<?= $i ?>"
                        class="<?= $i === 0 ? 'active' : '' ?>" aria-label="Campaign Slide <?= $i + 1 ?>"></button>
            <?php endforeach; ?>
        </div>

        <div class="carousel-inner">
            <?php foreach ($heroSlides as $i => $s): ?>
                <?php
                $hasMp4  = is_file(FCPATH . $s['mp4']);
                $hasWebm = is_file(FCPATH . $s['webm']);
                ?>
                <div class="carousel-item <?= $i === 0 ? 'active' : '' ?>">
                    <div class="lk-hero-slide">
                        <div class="lk-hero-motion-layer">
                            <?php if ($hasMp4 || $hasWebm): ?>
                                <video class="lk-hero-video" autoplay muted loop playsinline
                                       preload="<?= $i === 0 ? 'auto' : 'none' ?>"
                                       poster="<?= base_url($s['image']) ?>">
                                    <?php if ($hasWebm): ?><source src="<?= base_url($s['webm']) ?>" type="video/webm"><?php endif; ?>
                                    <?php if ($hasMp4): ?><source src="<?= base_url($s['mp4']) ?>" type="video/mp4"><?php endif; ?>
                                </video>
                            <?php else: ?>
                                <img src="<?= base_url($s['image']) ?>" alt="<?= esc($s['alt']) ?>" class="lk-cam-img <?= $s['cam'] ?>">
                            <?php endif; ?>
                        </div>
                        <div class="lk-hero-overlay">
                            <div class="lk-hero-corner-tag d-none d-md-block"><?= $s['corner'] ?></div>
                            <div class="container-xl-custom">
                                <div class="lk-hero-giant hero-animate-1"><?= esc($s['title']) ?></div>
                                <div class="lk-hero-sub-italic hero-animate-2"><?= esc($s['sub']) ?></div>
                                <div class="hero-animate-3 d-flex flex-wrap gap-3 align-items-center">
                                    <a href="<?= site_url($s['url']) ?>" class="lk-hero-pill-btn"><?= esc($s['cta']) ?> <i class="bi bi-arrow-right"></i></a>
                                    <a href="<?= site_url('shop') ?>" class="text-white text-decoration-none small fw-semibold d-inline-flex align-items-center gap-2 opacity-75">
                                        <i class="bi bi-camera fs-5"></i> Try-On Studio
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <button class="carousel-control-prev" type="button" data-bs-target="#heroCarousel" data-bs-slide="prev" style="width:58px;z-index:8" aria-label="Previous campaign">
            <i class="bi bi-chevron-left lk-hero-arrow"></i>
        </button>
        <button class="carousel-control-next" type="button" data-bs-target="#heroCarousel" data-bs-slide="next" style="width:58px;z-index:8" aria-label="Next campaign">
            <i class="bi bi-chevron-right lk-hero-arrow"></i>
        </button>

        <div class="lk-cinema-controls">
            <span class="lk-hero-counter d-none d-sm-inline-block" id="heroSlideCounter">01 / <?= str_pad((string) count($heroSlides), 2, '0', STR_PAD_LEFT) ?></span>
            <button type="button" class="lk-cinema-pill" id="heroCinemaToggle" aria-label="Pause or play campaign slider">
                <span class="lk-live-dot"></span><i class="bi bi-pause-fill"></i> <?= $anyHeroVideo ? 'Video' : 'Motion' ?>
            </button>
        </div>
        <div class="lk-hero-progress-track">
            <div class="lk-hero-progress-fill" id="heroProgressFill"></div>
        </div>
    </div>
</section>

<!-- 2. INFINITE CAMPAIGN ANNOUNCEMENT MARQUEE -->
<div class="lk-marquee-strip" aria-label="Store highlights">
    <div class="lk-marquee-track">
        <?php for ($loop = 0; $loop < 2; $loop++): ?>
            <div class="lk-marquee-group" <?= $loop === 1 ? 'aria-hidden="true"' : '' ?>>
                <span class="lk-marquee-item"><i class="bi bi-stars"></i> Titanium Pro Series · 8.6g Featherlight</span>
                <span class="lk-marquee-item"><i class="bi bi-eye"></i> Free 12-Step Digital Eye Tests</span>
                <span class="lk-marquee-item"><i class="bi bi-brightness-high"></i> UV400 Polarized Sunglasses</span>
                <span class="lk-marquee-item"><i class="bi bi-tag-fill"></i> Code <?= esc($store->promoCode) ?> · <?= esc($store->promoHeadline) ?></span>
                <span class="lk-marquee-item"><i class="bi bi-arrow-repeat"></i> <?= (int) $store->returnDays ?>-Day Easy Returns</span>
                <span class="lk-marquee-item"><i class="bi bi-shield-check"></i> <?= esc($store->warrantyText) ?></span>
            </div>
        <?php endfor; ?>
    </div>
</div>

<!-- 3. #Trending at [Store Brand] — Horizontal Scrollable Portrait Campaign Carousel -->
<section class="lk-trending-section">
    <div class="container-xl-custom">
        <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3 reveal">
            <div>
                <h2 class="lk-trending-heading mb-1">#Trending at <?= esc($store->brandName) ?></h2>
                <p class="small text-muted mb-0">Seasonal advertising campaigns — scroll horizontally or click any story to preview &amp; shop.</p>
            </div>
            <a href="<?= site_url('shop') ?>" class="section-link">View All Campaigns <i class="bi bi-arrow-right"></i></a>
        </div>

        <div class="lk-carousel-shell">
            <button type="button" class="lk-track-arrow prev" data-track-prev="trendingCampaignTrack" aria-label="Scroll left">
                <i class="bi bi-chevron-left"></i>
            </button>
            <div class="lk-campaign-track" id="trendingCampaignTrack">
                <?php foreach ($campaigns as $ci => $c): ?>
                    <?php $hasVid = is_file(FCPATH . $c['mp4']); ?>
                    <div class="lk-campaign-slide">
                        <article class="lk-reel-card" data-reel-card
                                 data-reel-title="<?= esc($c['title']) ?>"
                                 data-reel-badge="<?= esc($c['badge']) ?>"
                                 data-reel-price="<?= esc($c['sub']) ?>"
                                 data-reel-desc="<?= esc($c['desc']) ?>"
                                 data-reel-url="<?= esc($c['url']) ?>">
                            <div class="lk-reel-progress" aria-hidden="true">
                                <?php foreach ($c['frames'] as $fi => $fr): ?>
                                    <div class="lk-reel-seg <?= $fi === 0 ? 'active' : '' ?>"><div class="lk-reel-seg-fill"></div></div>
                                <?php endforeach; ?>
                            </div>
                            <div class="lk-reel-hud">
                                <span class="lk-reel-tag"><span class="lk-live-dot"></span> <?= esc($c['badge']) ?></span>
                                <button type="button" class="lk-reel-toggle" data-reel-toggle aria-label="Pause or play campaign">
                                    <i class="bi bi-pause-fill"></i>
                                </button>
                            </div>
                            <?php if ($hasVid): ?>
                                <video class="lk-reel-video" autoplay muted loop playsinline preload="none" poster="<?= base_url($c['frames'][0]) ?>">
                                    <source src="<?= base_url($c['mp4']) ?>" type="video/mp4">
                                </video>
                            <?php else: ?>
                                <div class="lk-reel-frames">
                                    <?php foreach ($c['frames'] as $fi => $fr): ?>
                                        <img src="<?= base_url($fr) ?>" alt="<?= esc($c['title']) ?>"
                                             loading="lazy"
                                             class="lk-reel-frame <?= $fi % 2 ? 'alt-pan' : '' ?> <?= $fi === 0 ? 'active' : '' ?>">
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                            <div class="lk-reel-overlay">
                                <h4 class="text-white fw-bold mb-0"><?= esc($c['title']) ?></h4>
                                <div class="small text-white-50"><?= esc($c['sub']) ?></div>
                                <span class="lk-reel-watch-btn"><i class="bi bi-arrow-right-circle-fill"></i> Shop Now</span>
                            </div>
                        </article>
                    </div>
                <?php endforeach; ?>
            </div>
            <button type="button" class="lk-track-arrow next" data-track-next="trendingCampaignTrack" aria-label="Scroll right">
                <i class="bi bi-chevron-right"></i>
            </button>
        </div>
    </div>
</section>

<!-- Campaign Lightbox Preview Modal -->
<div class="modal fade" id="reelLightboxModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 rounded-4 overflow-hidden shadow-lg" style="background:#080d20;color:#fff">
            <div class="row g-0 align-items-center">
                <div class="col-md-6">
                    <div class="lk-lightbox-stage" id="reelLbStage"></div>
                </div>
                <div class="col-md-6 p-4 p-lg-5 position-relative">
                    <button type="button" class="btn-close btn-close-white position-absolute top-0 end-0 m-3" data-bs-dismiss="modal" aria-label="Close"></button>
                    <span class="badge mb-3" style="background:#11daac;color:#080d20" id="reelLbTag">CAMPAIGN</span>
                    <h3 class="font-serif text-white fw-semibold mb-2" id="reelLbTitle">Featured Look</h3>
                    <div class="fs-5 fw-bold text-info mb-3" id="reelLbPrice"></div>
                    <p class="small text-white-50 mb-4" id="reelLbDesc"></p>
                    <div class="d-flex flex-wrap gap-2">
                        <a href="<?= site_url('shop') ?>" id="reelLbCta" class="btn-lens-light">Shop This Look <i class="bi bi-arrow-right"></i></a>
                        <a href="<?= site_url('shop') ?>" class="btn btn-outline-light rounded-pill px-4 fw-semibold">Try On</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- 4. TOP CATEGORIES — Actual Product Photograph Tiles -->
<section class="section-block-sm">
    <div class="container-xl-custom">
        <div class="d-flex justify-content-between align-items-end mb-4 reveal">
            <div>
                <span class="section-eyebrow">Shop Fast</span>
                <h2 class="section-title mb-0">Top Categories</h2>
            </div>
            <a href="<?= site_url('shop') ?>" class="section-link">All Categories <i class="bi bi-arrow-right"></i></a>
        </div>
        <div class="lk-topcat-grid">
            <?php foreach ($topCategories as $i => $tc): ?>
                <a href="<?= site_url($tc['url']) ?>" class="lk-topcat-card reveal delay-<?= ($i % 5) + 1 ?>">
                    <div class="lk-topcat-thumb">
                        <img src="<?= base_url($tc['img']) ?>" alt="<?= esc($tc['name']) ?>" loading="lazy">
                        <?php if (! empty($tc['badge'])): ?>
                            <span class="lk-topcat-badge"><?= esc($tc['badge']) ?></span>
                        <?php endif; ?>
                    </div>
                    <span class="lk-topcat-name"><?= esc($tc['name']) ?></span>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- 5. VIEW COLLECTIONS — Full-Width + Two-Column Editorial Campaigns -->
<section class="section-block pt-4">
    <div class="container-xl-custom">
        <div class="d-flex justify-content-between align-items-end mb-4 reveal">
            <div>
                <span class="section-eyebrow">Signature Edits</span>
                <h2 class="section-title mb-0">View Collections</h2>
            </div>
            <a href="<?= site_url('shop') ?>" class="section-link">Explore All <i class="bi bi-arrow-right"></i></a>
        </div>

        <!-- Full-Width Flagship Sunglasses Banner -->
        <a href="<?= site_url('shop?category=sunglasses') ?>" class="lk-col-hero-banner mb-4 reveal">
            <img src="<?= base_url('assets/lensora/images/hero-sunglasses.jpg') ?>" alt="Solstice Polarized Sunglasses Campaign" data-parallax="0.05" loading="lazy">
            <div class="lk-col-hero-overlay">
                <span class="hero-eyebrow mb-3" style="width:fit-content"><i class="bi bi-brightness-high"></i> Seasonal Sun Campaign</span>
                <h3 class="display-6 font-serif text-white fw-semibold mb-2">Solstice Polarized Sunglasses</h3>
                <p class="text-white-50 mb-4" style="max-width:460px">UV400 anti-glare optics framed in coastal acetate, beta-titanium, and brushed stainless steel.</p>
                <span class="btn-lens-light" style="width:fit-content">Shop Sunglasses <i class="bi bi-arrow-right"></i></span>
            </div>
        </a>

        <!-- Two-Column Men's & Women's Editorial Campaigns -->
        <div class="row g-4 mb-4">
            <div class="col-md-6 reveal delay-1">
                <a href="<?= site_url('shop?gender=men') ?>" class="lk-col-split-card">
                    <img src="<?= base_url('assets/lensora/images/campaign-men.jpg') ?>" alt="Men's Eyewear Collection" loading="lazy">
                    <div class="lk-col-split-overlay">
                        <span class="material-pill">Men’s Eyewear</span>
                        <h3 class="font-serif text-white fw-semibold mb-1">Sharp Architectural Frames</h3>
                        <p class="small text-white-50 mb-3">Matte rectangles, browline clubmasters &amp; polarized squares.</p>
                        <span class="btn-lens-light btn-sm" style="width:fit-content">Shop Men <i class="bi bi-arrow-right"></i></span>
                    </div>
                </a>
            </div>
            <div class="col-md-6 reveal delay-2">
                <a href="<?= site_url('shop?gender=women') ?>" class="lk-col-split-card">
                    <img src="<?= base_url('assets/lensora/images/campaign-women-sun.jpg') ?>" alt="Women's Eyewear Collection" loading="lazy">
                    <div class="lk-col-split-overlay">
                        <span class="material-pill">Women’s Eyewear</span>
                        <h3 class="font-serif text-white fw-semibold mb-1">Sculpted Cat-Eyes &amp; Gold</h3>
                        <p class="small text-white-50 mb-3">Italian tortoiseshell acetate &amp; ultra-light round silhouettes.</p>
                        <span class="btn-lens-light btn-sm" style="width:fit-content">Shop Women <i class="bi bi-arrow-right"></i></span>
                    </div>
                </a>
            </div>
        </div>
    </div>
</section>

<!-- 6. NEARBY STORES & SERVICES BENTO ROW -->
<section class="lk-bento-row">
    <div class="container-xl-custom">
        <h2 class="lk-trending-heading mb-4 reveal">Nearby Stores &amp; Services</h2>
        <div class="row g-3 g-md-4">
            <!-- Card 1: Visit Your Nearest Store -->
            <div class="col-6 col-lg-3 reveal delay-1">
                <a href="<?= site_url('stores') ?>" class="lk-bento-card">
                    <div>
                        <span class="lk-bento-pill"><i class="bi bi-eyeglasses"></i> Try in store</span>
                        <div class="lk-bento-title">Visit Your<br>Nearest Store</div>
                    </div>
                    <div class="lk-bento-visual">
                        <img src="<?= base_url('assets/lensora/images/bento-store-3d.jpg') ?>" alt="3D Optical Storefront" class="lk-bento-cutout" loading="lazy">
                    </div>
                    <span class="lk-bento-arrow"><i class="bi bi-arrow-right"></i></span>
                </a>
            </div>

            <!-- Card 2: Experience Our Try-On Studio -->
            <?php
            $customTryonImg = is_file(FCPATH . 'assets/lensora/images/bento-tryon-3d.png')
                ? 'assets/lensora/images/bento-tryon-3d.png'
                : (is_file(FCPATH . 'assets/lensora/images/bento-tryon-3d.jpg') ? 'assets/lensora/images/bento-tryon-3d.jpg' : null);
            ?>
            <div class="col-6 col-lg-3 reveal delay-2">
                <a href="<?= site_url('shop') ?>" class="lk-bento-card">
                    <div>
                        <span class="lk-bento-pill"><i class="bi bi-bounding-box-circles"></i> Frame Try On</span>
                        <div class="lk-bento-title">Experience Our<br>Try-On Studio</div>
                    </div>
                    <div class="lk-bento-tryon-wrap">
                        <?php if ($customTryonImg): ?>
                            <img src="<?= base_url($customTryonImg) ?>" alt="Try-On Studio Avatar" class="lk-tryon-avatar-img" loading="lazy">
                        <?php else: ?>
                            <div class="lk-tryon-scan-frame" aria-hidden="true">
                                <span class="lk-tryon-scan-corner tl"></span>
                                <span class="lk-tryon-scan-corner tr"></span>
                                <span class="lk-tryon-scan-corner bl"></span>
                                <span class="lk-tryon-scan-corner br"></span>
                                <span class="lk-tryon-scan-line"></span>
                            </div>
                            <svg class="lk-tryon-avatar-img" viewBox="0 0 280 280" fill="none" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="Try-On Avatar Preview">
                                <defs>
                                    <radialGradient id="skin3d" cx="50%" cy="38%" r="58%"><stop offset="0%" stop-color="#FFE6D0"/><stop offset="55%" stop-color="#F3C09A"/><stop offset="88%" stop-color="#DA956D"/><stop offset="100%" stop-color="#C27852"/></radialGradient>
                                    <radialGradient id="neck3d" cx="50%" cy="20%" r="75%"><stop offset="0%" stop-color="#D68D66"/><stop offset="50%" stop-color="#EBB18B"/><stop offset="100%" stop-color="#F5C9A8"/></radialGradient>
                                    <radialGradient id="cheekGlow" cx="50%" cy="50%" r="50%"><stop offset="0%" stop-color="#EC7D72" stop-opacity="0.40"/><stop offset="100%" stop-color="#EC7D72" stop-opacity="0"/></radialGradient>
                                    <linearGradient id="hairBase" x1="25%" y1="0%" x2="75%" y2="100%"><stop offset="0%" stop-color="#6B4431"/><stop offset="45%" stop-color="#3E2316"/><stop offset="100%" stop-color="#1E0E08"/></linearGradient>
                                    <linearGradient id="hairWaveHi" x1="0%" y1="0%" x2="100%" y2="100%"><stop offset="0%" stop-color="#C98F6E" stop-opacity="0.65"/><stop offset="60%" stop-color="#7B4E37" stop-opacity="0.22"/><stop offset="100%" stop-color="#2D160D" stop-opacity="0"/></linearGradient>
                                    <linearGradient id="topTerra" x1="0%" y1="0%" x2="0%" y2="100%"><stop offset="0%" stop-color="#B07358"/><stop offset="100%" stop-color="#87523B"/></linearGradient>
                                    <linearGradient id="glassTint" x1="0%" y1="0%" x2="100%" y2="100%"><stop offset="0%" stop-color="#C9B3EC" stop-opacity="0.34"/><stop offset="60%" stop-color="#6D578F" stop-opacity="0.14"/><stop offset="100%" stop-color="#FFFFFF" stop-opacity="0.44"/></linearGradient>
                                    <radialGradient id="iris3d" cx="42%" cy="38%" r="58%"><stop offset="0%" stop-color="#7C4E38"/><stop offset="60%" stop-color="#361A10"/><stop offset="100%" stop-color="#140704"/></radialGradient>
                                    <filter id="softDrop" x="-15%" y="-15%" width="130%" height="130%">
                                        <feDropShadow dx="0" dy="6" stdDeviation="6" flood-color="#1e1233" flood-opacity="0.18"/>
                                    </filter>
                                </defs>
                                <path d="M52 132 C34 86, 62 20, 140 18 C218 20, 246 86, 224 132 C238 156, 234 190, 222 210 C230 232, 226 258, 220 280 L60 280 C54 258, 50 232, 58 210 C46 190, 42 156, 52 132 Z" fill="url(#hairBase)" filter="url(#softDrop)"/>
                                <path d="M56 122 C46 146, 54 176, 68 192 C58 168, 60 144, 70 122 Z" fill="url(#hairWaveHi)"/>
                                <path d="M224 122 C234 146, 226 176, 212 192 C222 168, 220 144, 210 122 Z" fill="url(#hairWaveHi)"/>
                                <path d="M68 208 C60 232, 66 258, 76 278 C78 254, 78 232, 84 214 Z" fill="url(#hairWaveHi)"/>
                                <path d="M212 208 C220 232, 214 258, 204 278 C202 254, 202 232, 196 214 Z" fill="url(#hairWaveHi)"/>
                                <path d="M68 280 C74 250, 94 238, 114 236 L166 236 C186 238, 206 250, 212 280 Z" fill="url(#topTerra)"/>
                                <path d="M112 236 Q140 264 168 236 L168 280 L112 280 Z" fill="url(#neck3d)"/>
                                <path d="M124 198 L156 198 L161 242 Q140 256 119 242 Z" fill="url(#neck3d)"/>
                                <ellipse cx="140" cy="204" rx="21" ry="8" fill="#B56E4B" fill-opacity="0.38"/>
                                <ellipse cx="86" cy="144" rx="9" ry="14" fill="#E3A580"/>
                                <ellipse cx="194" cy="144" rx="9" ry="14" fill="#E3A580"/>
                                <path d="M88 122 C88 76, 110 62, 140 62 C170 62, 192 76, 192 122 C192 162, 170 201, 140 204 C110 201, 88 162, 88 122 Z" fill="url(#skin3d)"/>
                                <ellipse cx="106" cy="155" rx="17" ry="11" fill="url(#cheekGlow)"/>
                                <ellipse cx="174" cy="155" rx="17" ry="11" fill="url(#cheekGlow)"/>
                                <ellipse cx="116" cy="134" rx="15" ry="13.5" fill="#FFFFFF"/>
                                <ellipse cx="164" cy="134" rx="15" ry="13.5" fill="#FFFFFF"/>
                                <circle cx="117" cy="134.5" r="9.6" fill="url(#iris3d)"/><circle cx="163" cy="134.5" r="9.6" fill="url(#iris3d)"/>
                                <circle cx="117" cy="134.5" r="4.6" fill="#0F0503"/><circle cx="163" cy="134.5" r="4.6" fill="#0F0503"/>
                                <circle cx="113" cy="130" r="3.1" fill="#FFFFFF"/><circle cx="159" cy="130" r="3.1" fill="#FFFFFF"/>
                                <circle cx="121" cy="138" r="1.2" fill="#FFFFFF" fill-opacity="0.75"/><circle cx="167" cy="138" r="1.2" fill="#FFFFFF" fill-opacity="0.75"/>
                                <path d="M100 128 Q116 116 132 127" stroke="#22110A" stroke-width="3.4" stroke-linecap="round"/>
                                <path d="M148 127 Q164 116 180 128" stroke="#22110A" stroke-width="3.4" stroke-linecap="round"/>
                                <path d="M101 110 Q117 103 132 108" stroke="#3B2114" stroke-width="3.2" stroke-linecap="round"/>
                                <path d="M148 108 Q163 103 179 110" stroke="#3B2114" stroke-width="3.2" stroke-linecap="round"/>
                                <ellipse cx="140" cy="154" rx="5.5" ry="3.8" fill="#E39D77" fill-opacity="0.55"/>
                                <ellipse cx="139" cy="153" rx="2.5" ry="1.8" fill="#FFEADF" fill-opacity="0.8"/>
                                <path d="M126 177 Q140 185 154 177" stroke="#BA675E" stroke-width="2.8" stroke-linecap="round" fill="none"/>
                                <path d="M132 183 Q140 186 148 183" stroke="#D98B80" stroke-width="1.6" stroke-linecap="round" fill="none"/>
                                <path d="M84 118 Q110 112 134 123 Q135 155 113 157 Q89 156 84 118 Z" fill="url(#glassTint)" stroke="#19142B" stroke-width="4.4" stroke-linejoin="round"/>
                                <path d="M196 118 Q170 112 146 123 Q145 155 167 157 Q191 156 196 118 Z" fill="url(#glassTint)" stroke="#19142B" stroke-width="4.4" stroke-linejoin="round"/>
                                <path d="M94 122 L106 148" stroke="#FFFFFF" stroke-width="3.2" stroke-opacity="0.42" stroke-linecap="round"/>
                                <path d="M156 122 L168 148" stroke="#FFFFFF" stroke-width="3.2" stroke-opacity="0.42" stroke-linecap="round"/>
                                <path d="M133 127 Q140 121 147 127" stroke="#19142B" stroke-width="4.2" stroke-linecap="round"/>
                                <path d="M140 42 C110 42, 74 64, 70 116 C82 94, 102 78, 122 70 C131 66, 137 60, 140 54 C143 60, 149 66, 158 70 C178 78, 198 94, 210 116 C206 64, 170 42, 140 42 Z" fill="url(#hairBase)"/>
                                <path d="M136 46 C112 50, 92 66, 84 86 C98 70, 116 58, 136 52 Z" fill="url(#hairWaveHi)"/>
                                <path d="M144 46 C168 50, 188 66, 196 86 C182 70, 164 58, 144 52 Z" fill="url(#hairWaveHi)"/>
                            </svg>
                        <?php endif; ?>
                    </div>
                    <span class="lk-bento-arrow"><i class="bi bi-arrow-right"></i></span>
                </a>
            </div>

            <!-- Card 3: Get to know your Glasses -->
            <div class="col-6 col-lg-3 reveal delay-3">
                <a href="<?= site_url('chatbot') ?>" class="lk-bento-card">
                    <div>
                        <span class="lk-bento-pill"><i class="bi bi-bag-heart"></i> Buying guide</span>
                        <div class="lk-bento-title">Get to know<br>your Glasses</div>
                    </div>
                    <div class="lk-bento-visual justify-content-center" style="margin:0">
                        <div class="lk-bento-phone">
                            <span class="lk-phone-island" aria-hidden="true"></span>
                            <svg viewBox="0 0 210 175" fill="none" xmlns="http://www.w3.org/2000/svg" class="w-100 mt-1">
                                <!-- Top Callout Labels -->
                                <text x="16" y="16" font-size="6.5" font-weight="700" fill="#2d3156">FRAME FRONT</text>
                                <text x="86" y="25" font-size="6.5" font-weight="700" fill="#2d3156">NOSE BRIDGE</text>
                                <text x="158" y="18" font-size="6.5" font-weight="700" fill="#2d3156">TEMPLES</text>
                                <!-- 3D Isometric Eyeglasses Diagram -->
                                <path d="M40 52 L106 34 L168 38" stroke="#64748b" stroke-width="1" stroke-dasharray="2 2"/>
                                <path d="M168 38 L192 52 C196 55, 198 62, 192 67 L170 50" stroke="#e11d48" stroke-width="3.2" stroke-linecap="round" fill="none"/>
                                <path d="M48 56 L78 44 L104 34 C109 32, 114 34, 114 40 L94 58" stroke="#e11d48" stroke-width="3" stroke-linecap="round" fill="none"/>
                                <!-- Left & Right Isometric Lenses -->
                                <path d="M36 56 L74 62 C76 78, 66 88, 48 86 C36 84, 32 72, 36 56 Z" fill="rgba(56,189,248,0.22)" stroke="#1e293b" stroke-width="3" stroke-linejoin="round"/>
                                <path d="M90 64 L132 70 C134 86, 122 96, 102 94 C88 92, 84 80, 90 64 Z" fill="rgba(56,189,248,0.22)" stroke="#1e293b" stroke-width="3" stroke-linejoin="round"/>
                                <!-- Bridge & Nose Pads -->
                                <path d="M74 64 Q82 59 90 65" stroke="#1e293b" stroke-width="3" stroke-linecap="round"/>
                                <ellipse cx="75" cy="72" rx="3" ry="5" fill="#facc15" stroke="#854d0e" stroke-width="1"/>
                                <ellipse cx="89" cy="74" rx="3" ry="5" fill="#facc15" stroke="#854d0e" stroke-width="1"/>
                                <!-- Pointer Lines Bottom -->
                                <line x1="78" y1="80" x2="78" y2="104" stroke="#64748b" stroke-width="1"/>
                                <text x="64" y="112" font-size="6.5" font-weight="700" fill="#2d3156">NOSE PADS</text>
                                <text x="150" y="96" font-size="6.5" font-weight="700" fill="#2d3156">HINGES</text>
                                <!-- Bottom Clean Front View -->
                                <rect x="48" y="124" width="46" height="24" rx="6" stroke="#38bdf8" stroke-width="3" fill="rgba(255,255,255,0.6)"/>
                                <rect x="116" y="124" width="46" height="24" rx="6" stroke="#38bdf8" stroke-width="3" fill="rgba(255,255,255,0.6)"/>
                                <path d="M94 132 Q105 126 116 132" stroke="#38bdf8" stroke-width="3"/>
                                <text x="105" y="164" text-anchor="middle" font-size="8" font-weight="800" letter-spacing="0.06em" fill="#000042">FRAME FRONT</text>
                            </svg>
                        </div>
                    </div>
                    <span class="lk-bento-arrow"><i class="bi bi-arrow-right"></i></span>
                </a>
            </div>

            <!-- Card 4: Connect with your Experts -->
            <div class="col-6 col-lg-3 reveal delay-4">
                <a href="<?= site_url('contact') ?>" class="lk-bento-card">
                    <div>
                        <span class="lk-bento-pill"><i class="bi bi-whatsapp"></i> <?= esc($store->whatsapp) ?></span>
                        <div class="lk-bento-title">Connect with<br>your Experts</div>
                    </div>
                    <div class="lk-bento-visual">
                        <img src="<?= base_url('assets/lensora/images/bento-expert.jpg') ?>" alt="Optical Care Expert" class="lk-bento-cutout" loading="lazy">
                    </div>
                    <span class="lk-bento-arrow"><i class="bi bi-arrow-right"></i></span>
                </a>
            </div>
        </div>
    </div>
</section>

<!-- 7. BEST SELLERS & TABBED CATALOG -->
<section class="section-block" style="background:linear-gradient(180deg,#fff 0%,#f7f9fc 100%)">
    <div class="container-xl-custom">
        <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-end gap-3 mb-4 reveal">
            <div>
                <span class="section-eyebrow">Customer Favorites</span>
                <h2 class="section-title mb-0">Best Sellers &amp; Collections</h2>
            </div>
            <div class="collection-tabs">
                <button type="button" class="collection-tab-btn active" data-home-tab="bestsellers">Best Sellers</button>
                <button type="button" class="collection-tab-btn" data-home-tab="new">New Arrivals</button>
                <button type="button" class="collection-tab-btn" data-home-tab="eyeglasses">Eyeglasses</button>
                <button type="button" class="collection-tab-btn" data-home-tab="sunglasses">Sunglasses</button>
                <button type="button" class="collection-tab-btn" data-home-tab="premium">Featured</button>
                <button type="button" class="collection-tab-btn" data-home-tab="men">Men</button>
                <button type="button" class="collection-tab-btn" data-home-tab="women">Women</button>
            </div>
        </div>
        <?php foreach ($tabCollections as $tabKey => $tabItems): ?>
            <div class="row g-3 g-md-4 <?= $tabKey === 'bestsellers' ? '' : 'd-none' ?>" data-home-pane="<?= esc($tabKey) ?>">
                <?php foreach ($tabItems as $p): ?>
                    <div class="col-6 col-md-4 col-lg-3">
                        <?= view('components/lensora/product_card', ['p' => $p]) ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endforeach; ?>
    </div>
</section>

<!-- 8. SHOP BY GENDER -->
<section class="section-block">
    <div class="container-xl-custom">
        <div class="text-center mb-4 reveal">
            <span class="section-eyebrow">Tailored Proportions</span>
            <h2 class="section-title mb-0">Shop by Gender</h2>
        </div>
        <div class="row g-3 g-md-4">
            <div class="col-6 col-lg-3 reveal delay-1">
                <a href="<?= site_url('shop?gender=men') ?>" class="lk-gender-card">
                    <img src="<?= base_url('assets/lensora/images/campaign-men.jpg') ?>" alt="Men's Eyewear" loading="lazy">
                    <div class="lk-gender-overlay"><h4 class="text-white fw-bold mb-0">Men</h4><span class="small text-white-50">Explore →</span></div>
                </a>
            </div>
            <div class="col-6 col-lg-3 reveal delay-2">
                <a href="<?= site_url('shop?gender=women') ?>" class="lk-gender-card">
                    <img src="<?= base_url('assets/lensora/images/campaign-women-sun.jpg') ?>" alt="Women's Eyewear" loading="lazy">
                    <div class="lk-gender-overlay"><h4 class="text-white fw-bold mb-0">Women</h4><span class="small text-white-50">Explore →</span></div>
                </a>
            </div>
            <div class="col-6 col-lg-3 reveal delay-3">
                <a href="<?= site_url('shop?gender=unisex') ?>" class="lk-gender-card">
                    <img src="<?= base_url('assets/lensora/images/hero-sunglasses.jpg') ?>" alt="Unisex Eyewear" loading="lazy">
                    <div class="lk-gender-overlay"><h4 class="text-white fw-bold mb-0">Unisex</h4><span class="small text-white-50">Explore →</span></div>
                </a>
            </div>
            <div class="col-6 col-lg-3 reveal delay-4">
                <a href="<?= site_url('shop?gender=kids') ?>" class="lk-gender-card">
                    <img src="<?= base_url('assets/lensora/images/campaign-kids.jpg') ?>" alt="Kids Eyewear" loading="lazy">
                    <div class="lk-gender-overlay"><h4 class="text-white fw-bold mb-0">Kids</h4><span class="small text-white-50">Explore →</span></div>
                </a>
            </div>
        </div>
    </div>
</section>

<!-- 9. SHOP BY FRAME SHAPE -->
<section class="section-block" style="background:var(--bg-surface)">
    <div class="container-xl-custom">
        <div class="text-center mb-4 reveal">
            <span class="section-eyebrow">Find Your Silhouette</span>
            <h2 class="section-title mb-1">Shop by Frame Shape</h2>
        </div>
        <div class="row g-3 justify-content-center row-cols-2 row-cols-sm-3 row-cols-md-4 row-cols-lg-7">
            <?php
            $svgs = [
                'Rectangle'  => '<svg viewBox="0 0 110 38" fill="none"><rect x="4" y="6" width="44" height="24" rx="5" stroke="currentColor" stroke-width="3"/><rect x="62" y="6" width="44" height="24" rx="5" stroke="currentColor" stroke-width="3"/><path d="M48 15 Q55 10 62 15" stroke="currentColor" stroke-width="3"/></svg>',
                'Square'     => '<svg viewBox="0 0 110 38" fill="none"><rect x="6" y="3" width="40" height="32" rx="6" stroke="currentColor" stroke-width="3"/><rect x="64" y="3" width="40" height="32" rx="6" stroke="currentColor" stroke-width="3"/><path d="M46 14 Q55 9 64 14" stroke="currentColor" stroke-width="3"/></svg>',
                'Round'      => '<svg viewBox="0 0 110 38" fill="none"><circle cx="28" cy="19" r="15" stroke="currentColor" stroke-width="3"/><circle cx="82" cy="19" r="15" stroke="currentColor" stroke-width="3"/><path d="M43 17 Q55 11 67 17" stroke="currentColor" stroke-width="3"/></svg>',
                'Aviator'    => '<svg viewBox="0 0 110 40" fill="none"><path d="M6 10 C6 5 46 4 47 14 C48 30 35 36 22 34 C9 32 5 22 6 10Z" stroke="currentColor" stroke-width="2.6"/><path d="M104 10 C104 5 64 4 63 14 C62 30 75 36 88 34 C101 32 105 22 104 10Z" stroke="currentColor" stroke-width="2.6"/><line x1="42" y1="8" x2="68" y2="8" stroke="currentColor" stroke-width="2.4"/><path d="M47 16 Q55 12 63 16" stroke="currentColor" stroke-width="2.4"/></svg>',
                'Cat-Eye'    => '<svg viewBox="0 0 110 38" fill="none"><path d="M3 6 Q26 6 48 14 Q48 31 27 32 Q7 32 3 6Z" stroke="currentColor" stroke-width="3"/><path d="M107 6 Q84 6 62 14 Q62 31 83 32 Q103 32 107 6Z" stroke="currentColor" stroke-width="3"/><path d="M48 16 Q55 11 62 16" stroke="currentColor" stroke-width="3"/></svg>',
                'Cat Eye'    => '<svg viewBox="0 0 110 38" fill="none"><path d="M3 6 Q26 6 48 14 Q48 31 27 32 Q7 32 3 6Z" stroke="currentColor" stroke-width="3"/><path d="M107 6 Q84 6 62 14 Q62 31 83 32 Q103 32 107 6Z" stroke="currentColor" stroke-width="3"/><path d="M48 16 Q55 11 62 16" stroke="currentColor" stroke-width="3"/></svg>',
                'Geometric'  => '<svg viewBox="0 0 110 38" fill="none"><polygon points="15,6 39,6 49,19 39,32 15,32 5,19" stroke="currentColor" stroke-width="2.8" stroke-linejoin="round"/><polygon points="71,6 95,6 105,19 95,32 71,32 61,19" stroke="currentColor" stroke-width="2.8" stroke-linejoin="round"/><path d="M49 17 Q55 12 61 17" stroke="currentColor" stroke-width="2.8"/></svg>',
                'Wayfarer'   => '<svg viewBox="0 0 110 38" fill="none"><path d="M5 10 Q27 4 48 12" stroke="currentColor" stroke-width="5.5" stroke-linecap="round"/><path d="M105 10 Q83 4 62 12" stroke="currentColor" stroke-width="5.5" stroke-linecap="round"/><rect x="6" y="10" width="41" height="22" rx="9" stroke="currentColor" stroke-width="2"/><rect x="63" y="10" width="41" height="22" rx="9" stroke="currentColor" stroke-width="2"/><line x1="47" y1="14" x2="63" y2="14" stroke="currentColor" stroke-width="2.5"/></svg>',
                'Clubmaster' => '<svg viewBox="0 0 110 38" fill="none"><path d="M5 10 Q27 4 48 12" stroke="currentColor" stroke-width="5.5" stroke-linecap="round"/><path d="M105 10 Q83 4 62 12" stroke="currentColor" stroke-width="5.5" stroke-linecap="round"/><rect x="6" y="10" width="41" height="22" rx="9" stroke="currentColor" stroke-width="2"/><rect x="63" y="10" width="41" height="22" rx="9" stroke="currentColor" stroke-width="2"/><line x1="47" y1="14" x2="63" y2="14" stroke="currentColor" stroke-width="2.5"/></svg>',
            ];
            foreach ($shapes as $i => $sh): ?>
                <div class="col reveal delay-<?= ($i % 5) + 1 ?>">
                    <a href="<?= site_url('shop?shape=' . urlencode($sh['name'])) ?>" class="shape-card">
                        <?= $svgs[$sh['name']] ?? $svgs['Rectangle'] ?>
                        <div class="shape-card-name"><?= esc($sh['name']) ?></div>
                        <div class="shape-card-hint"><?= esc($sh['hint']) ?></div>
                    </a>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- 10. COMPUTER GLASSES & CONTACT LENSES DUAL SHOWCASE -->
<section class="section-block">
    <div class="container-xl-custom">
        <div class="row g-4">
            <div class="col-md-6 reveal delay-1">
                <a href="<?= site_url('shop?category=spectacles&material=TR90') ?>" class="lk-col-split-card" style="height:340px">
                    <img src="<?= base_url('assets/lensora/images/cat-computer.jpg') ?>" alt="Computer Blue-Light Glasses" loading="lazy">
                    <div class="lk-col-split-overlay">
                        <span class="material-pill">Digital Eye Comfort</span>
                        <h3 class="font-serif text-white fw-semibold mb-1">Computer Glasses</h3>
                        <p class="small text-white-50 mb-3">Zero-power anti-glare blue-cut defense for 10+ hour workdays.</p>
                        <span class="btn-lens-light btn-sm" style="width:fit-content">Shop Blue-Cut <i class="bi bi-arrow-right"></i></span>
                    </div>
                </a>
            </div>
            <div class="col-md-6 reveal delay-2">
                <a href="<?= site_url('shop?category=contact-lenses') ?>" class="lk-col-split-card" style="height:340px">
                    <img src="<?= base_url('assets/lensora/images/prod-contact-lenses.jpg') ?>" alt="Breathable Contact Lenses" loading="lazy">
                    <div class="lk-col-split-overlay">
                        <span class="material-pill">All-Day Hydration</span>
                        <h3 class="font-serif text-white fw-semibold mb-1">Contact Lenses</h3>
                        <p class="small text-white-50 mb-3">Breathable silicone hydrogel dailies, monthlies &amp; solutions.</p>
                        <span class="btn-lens-light btn-sm" style="width:fit-content">Shop Contacts <i class="bi bi-arrow-right"></i></span>
                    </div>
                </a>
            </div>
        </div>
    </div>
</section>

<!-- 10B. CONTACT LENS — 6-Card Brand Showcase -->
<?php
$contactBrands = [
    ['img' => 'assets/lensora/images/cl-moody.jpg',    'logo' => '<span style="font-size:21px;font-weight:800;letter-spacing:-0.03em">m<span style="letter-spacing:-0.08em">oo</span>dy</span>', 'alt' => 'Moody Contact Lenses', 'q' => ''],
    ['img' => 'assets/lensora/images/cl-heylens.jpg',  'logo' => '<span style="font-size:18px;font-weight:700;letter-spacing:0.22em">HEYLENS</span>', 'alt' => 'HEYLENS Contact Lenses', 'q' => ''],
    ['img' => 'assets/lensora/images/cl-freshkon.jpg', 'logo' => '<span class="font-serif" style="font-size:21px;font-weight:500;color:#1d4e78">FreshKon</span>', 'alt' => 'FreshKon Alluring Eyes', 'q' => ''],
    ['img' => 'assets/lensora/images/cl-alcon.jpg',    'logo' => '<span style="font-size:21px;font-weight:800;color:#004c97;letter-spacing:-0.02em">Alcon</span>', 'alt' => 'Alcon Dailies Total 1 & Air Optix', 'q' => ''],
    ['img' => 'assets/lensora/images/cl-acuvue.jpg',   'logo' => '<span style="font-size:19px;font-weight:700;color:#005aa7;letter-spacing:0.06em">ACUVUE</span>', 'alt' => 'Acuvue Oasys Max 1-Day', 'q' => ''],
    ['img' => 'assets/lensora/images/cl-bausch.jpg',   'logo' => '<span style="font-size:16px;font-weight:800;color:#007a78;letter-spacing:0.04em">BAUSCH + LOMB</span>', 'alt' => 'Bausch + Lomb Biotrue & Ultra', 'q' => ''],
];
?>
<section class="section-block pt-2">
    <div class="container-xl-custom">
        <div class="d-flex justify-content-between align-items-end mb-4 reveal">
            <h2 class="lk-trending-heading mb-0">Contact Lens</h2>
            <a href="<?= site_url('shop?category=contact-lenses') ?>" class="section-link">Explore All Lenses <i class="bi bi-arrow-right"></i></a>
        </div>
        <div class="row g-3 g-md-4">
            <?php foreach ($contactBrands as $ci => $cb): ?>
                <div class="col-12 col-sm-6 col-lg-4 reveal delay-<?= ($ci % 3) + 1 ?>">
                    <a href="<?= site_url('shop?category=contact-lenses' . $cb['q']) ?>" class="lk-cl-card">
                        <div class="lk-cl-media">
                            <img src="<?= base_url($cb['img']) ?>" alt="<?= esc($cb['alt']) ?>" loading="lazy">
                        </div>
                        <div class="lk-cl-footer">
                            <span class="lk-cl-brand-mark"><?= $cb['logo'] ?></span>
                            <span class="lk-cl-shop-btn">Shop <i class="bi bi-chevron-right" style="font-size:11px"></i></span>
                        </div>
                    </a>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- 11. SHOP BY MATERIAL -->
<section class="section-block pt-2">
    <div class="container-xl-custom">
        <div class="d-flex justify-content-between align-items-end mb-4 reveal">
            <div>
                <span class="section-eyebrow">Optical Craft</span>
                <h2 class="section-title mb-0">Shop by Material</h2>
            </div>
            <a href="<?= site_url('shop') ?>" class="section-link">View All <i class="bi bi-arrow-right"></i></a>
        </div>
        <div class="row g-3 g-md-4">
            <?php foreach ($materials as $i => $m): ?>
                <div class="col-6 col-lg-3 reveal delay-<?= $i + 1 ?>">
                    <a href="<?= site_url('shop?material=' . urlencode($m['name'])) ?>" class="material-card">
                        <img src="<?= base_url($m['img']) ?>" alt="<?= esc($m['name']) ?>" loading="lazy">
                        <div class="material-card-overlay">
                            <span class="material-pill">Signature Craft</span>
                            <h4 class="text-white fw-bold mb-1"><?= esc($m['name']) ?></h4>
                            <p class="small text-white-50 mb-0"><?= esc($m['desc']) ?></p>
                        </div>
                    </a>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- 12. PREMIUM BRANDS -->
<?php if (! empty($brands)): ?>
<section class="section-block-sm" style="background:var(--lk-bento-bg)">
    <div class="container-xl-custom py-3">
        <div class="text-center mb-4 reveal">
            <span class="section-eyebrow">Signature Houses</span>
            <h2 class="section-title mb-0">Premium Brands</h2>
        </div>
        <div class="lk-brand-marquee">
            <div class="lk-brand-marquee-track">
                <?php for ($bl = 0; $bl < 2; $bl++): ?>
                    <div class="lk-brand-marquee-group" <?= $bl === 1 ? 'aria-hidden="true"' : '' ?>>
                        <?php foreach ($brands as $br): ?>
                            <a href="<?= site_url('shop?brand=' . urlencode($br['slug'])) ?>" class="lk-brand-pill-card">
                                <div class="brand-monogram"><?= esc($br['name']) ?></div>
                                <div class="brand-tagline"><?= esc($br['tagline']) ?></div>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php endfor; ?>
            </div>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- 13. EXCLUSIVE OFFERS (Luxury Optical Pass Cards with One-Click Copy) -->
<?php if (! empty($coupons)): ?>
<section class="section-block">
    <div class="container-xl-custom">
        <div class="text-center mb-4 reveal">
            <span class="section-eyebrow">Member Perks</span>
            <h2 class="section-title mb-1">Exclusive Offers</h2>
            <p class="section-subtitle">Tap any code to copy instantly and apply at checkout.</p>
        </div>
        <div class="row g-3 g-md-4">
            <?php foreach ($coupons as $ci => $cp): ?>
                <div class="col-md-4 reveal delay-<?= $ci + 1 ?>">
                    <div class="lk-offer-card theme-<?= $ci % 3 ?>">
                        <span class="lk-offer-tag">
                            <i class="bi bi-stars"></i>
                            <?= $cp['discount_type'] === 'percent' ? (int) $cp['discount_value'] . '% Instant Off' : 'Flat ₹' . number_format((float) $cp['discount_value']) . ' Off' ?>
                        </span>
                        <h4 class="text-white fw-bold mb-2"><?= esc($cp['description']) ?></h4>
                        <p class="small text-white-50 mb-0">Valid on orders above ₹<?= number_format((float) $cp['min_order']) ?></p>
                        <div class="lk-offer-divider"></div>
                        <div class="mt-auto">
                            <button type="button" class="lk-code-chip" data-copy-code="<?= esc($cp['code']) ?>" title="Click to copy promo code">
                                <span><i class="bi bi-tag-fill me-2 text-info"></i><?= esc($cp['code']) ?></span>
                                <span class="small fw-semibold opacity-75">COPY <i class="bi bi-copy ms-1"></i></span>
                            </button>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- 14. CUSTOMER REVIEWS (Luxury Editorial Social Proof) -->
<?php if (! empty($reviews)): ?>
<section class="lk-reviews-band">
    <div class="container-xl-custom">
        <div class="text-center mb-5 reveal">
            <div class="lk-reviews-summary">
                <span class="text-warning"><i class="bi bi-star-fill"></i> 4.9 / 5.0</span>
                <span class="text-muted">·</span>
                <span>Trusted by Verified Optical Buyers</span>
            </div>
            <h2 class="section-title font-serif mb-1">What Our Customers Say</h2>
            <p class="section-subtitle">Real feedback on frame fit, optical clarity, and everyday comfort.</p>
        </div>
        <div class="row g-4">
            <?php foreach (array_slice($reviews, 0, 3) as $ri => $rv): ?>
                <div class="col-md-4 reveal delay-<?= $ri + 1 ?>">
                    <article class="lk-review-card">
                        <span class="lk-review-quote-mark" aria-hidden="true">“</span>
                        <div class="d-flex align-items-center gap-3 mb-3">
                            <span class="lk-review-avatar"><?= esc(strtoupper(substr($rv['full_name'], 0, 1))) ?></span>
                            <div>
                                <div class="fw-bold" style="color:var(--lk-navy)"><?= esc($rv['full_name']) ?></div>
                                <div class="small text-success fw-semibold" style="font-size:11.5px">
                                    <i class="bi bi-patch-check-fill me-1"></i>Verified Buyer
                                </div>
                            </div>
                        </div>

                        <div class="lk-review-stars" aria-label="<?= (int) $rv['rating'] ?> out of 5 stars">
                            <?php for ($st = 1; $st <= 5; $st++): ?>
                                <i class="bi <?= $st <= (int) $rv['rating'] ? 'bi-star-fill' : 'bi-star' ?>"></i>
                            <?php endfor; ?>
                        </div>

                        <?php if (! empty($rv['title'])): ?>
                            <h5 class="fw-bold mb-2" style="font-size:16px;color:var(--lk-navy)"><?= esc($rv['title']) ?></h5>
                        <?php endif; ?>
                        <p class="text-secondary small mb-4" style="line-height:1.65">“<?= esc($rv['comment']) ?>”</p>

                        <?php $rvUrl = ! empty($rv['product_slug']) ? site_url('product/' . $rv['product_slug']) : site_url('shop'); ?>
                        <a href="<?= $rvUrl ?>" class="lk-review-product-pill">
                            <img src="<?= base_url($rv['product_image']) ?>" alt="<?= esc($rv['product_name']) ?>" class="rounded-3 bg-white border" style="width:48px;height:36px;object-fit:cover">
                            <span class="text-truncate flex-grow-1"><?= esc($rv['product_name']) ?></span>
                            <i class="bi bi-arrow-right-short fs-5"></i>
                        </a>
                    </article>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- 15A. FULL-BLEED FREE EYE TEST CLINICAL SHOWCASE -->
<section class="lk-eyetest-band reveal">
    <div class="lk-eyetest-photo">
        <img src="<?= base_url('assets/lensora/images/banner-free-eye-test.jpg') ?>" alt="Free Digital Eye Check-Up" loading="lazy">
    </div>
    <div class="lk-eyetest-fade" aria-hidden="true"></div>
    <div class="container-xl-custom position-relative" style="z-index:2">
        <div class="lk-eyetest-content">
            <span class="lk-eyetest-badge"><i class="bi bi-eye-fill"></i> 12-Step Digital Exam</span>
            <h2 class="lk-eyetest-title"><em>FREE</em> EYE TEST</h2>
            <p class="text-secondary fs-5 mb-3" style="max-width:410px;line-height:1.45">
                Visit your nearest studio for a precision eye check-up by certified optometrists.
            </p>
            <div class="lk-eyetest-perks">
                <span><i class="bi bi-check-circle-fill"></i> 100% Complimentary</span>
                <span><i class="bi bi-check-circle-fill"></i> 15-Min Precision Scan</span>
                <span><i class="bi bi-check-circle-fill"></i> Zero Obligation</span>
            </div>
            <a href="<?= site_url('stores#book-appointment') ?>" class="lk-eyetest-btn">
                Book Free Eye Test <i class="bi bi-arrow-right"></i>
            </a>
        </div>
    </div>
</section>

<!-- 15B. FIND NEARBY STORES & BOOK FREE EYE TEST -->
<section class="section-block">
    <div class="container-xl-custom">
        <div class="store-exp-banner reveal">
            <div class="row g-0 align-items-stretch">
                <div class="col-lg-6 p-4 p-md-5 d-flex flex-column justify-content-center">
                    <span class="hero-eyebrow mb-3" style="width:fit-content"><i class="bi bi-geo-alt-fill"></i> Omnichannel Optical Care</span>
                    <h2 class="font-serif text-white display-6 fw-semibold mb-3">Find a Nearby Store or Book an Eye Test</h2>
                    <p class="text-white-50 mb-4">Experience precision digital eye examinations, try on our entire collection in person across <?= (int) $totalStores ?> flagship studios, or book an optometrist home visit.</p>
                    <div class="d-flex flex-wrap gap-3">
                        <a href="<?= site_url('stores') ?>" class="btn-lens-light">Find Nearby Stores <i class="bi bi-arrow-right"></i></a>
                        <a href="<?= site_url('stores#book-appointment') ?>" class="btn btn-outline-light rounded-pill px-4 fw-semibold">Book Free Eye Test</a>
                    </div>
                </div>
                <div class="col-lg-6 overflow-hidden">
                    <img src="<?= base_url('assets/lensora/images/store-interior.jpg') ?>" alt="Flagship Optical Store Interior"
                         class="w-100 h-100" data-parallax="0.06" style="object-fit:cover;min-height:330px" loading="lazy">
                </div>
            </div>
        </div>
    </div>
</section>

<!-- 16. FULL-BLEED BUY 1 GET 1 FREE CAMPAIGN BANNER (Final Closer Banner) -->
<section class="pt-2 pb-0">
    <div class="lk-bogo-banner reveal">
        <div class="lk-bogo-photo">
            <img src="<?= base_url('assets/lensora/images/banner-bogo-gold.jpg') ?>" alt="Buy 1 Get 1 Free Eyewear Campaign" loading="lazy">
        </div>
        <div class="lk-bogo-fade" aria-hidden="true"></div>
        <div class="container-xl-custom position-relative" style="z-index:2">
            <div class="lk-bogo-content">
                <div class="lk-bogo-headline">BUY 1 GET 1 FREE</div>
                <div class="lk-bogo-sub">Now Made Flexible</div>
                <div class="lk-bogo-divider" aria-hidden="true"></div>
                <div class="lk-bogo-gold-text">BUY ONE NOW<br>GET SECOND LATER</div>
                <a href="<?= site_url('shop?collection=bestsellers') ?>" class="lk-bogo-btn">Shop Now</a>
            </div>
        </div>
        <span class="lk-bogo-tnc">*T&amp;C Apply</span>
    </div>
</section>

<?= $this->endSection() ?>
