<?php
$user  = $currentUser ?? null;
$role  = $currentRole ?? ($user['role'] ?? 'customer');
$store = $storeConfig ?? config('Store');

/* Interactive 3-column pastel-header mega menus mapped to Optical Stop catalog routes */
$megaMenus = [
    'eyeglasses' => [
        'label' => 'Eyeglasses',
        'url'   => 'shop?category=spectacles',
        'cols'  => [
            [
                'theme' => 'cream', 'title' => 'MEN', 'sub' => 'Eyeglasses', 'perk' => 'with FREE lenses',
                'thumb' => 'assets/lensora/images/hero-sunglasses.jpg',
                'rows'  => [
                    ['img' => 'assets/lensora/images/prod-rect-black.jpg',        'name' => 'Classic Eyeglasses', 'price' => 'Starts at ₹1,299', 'url' => 'shop?category=spectacles&gender=men'],
                    ['img' => 'assets/lensora/images/prod-clubmaster.jpg',        'name' => 'Premium Eyeglasses', 'price' => 'Starts at ₹2,199', 'url' => 'shop?category=spectacles&gender=men&sort=price_desc'],
                    ['img' => 'assets/lensora/images/cat-computer.jpg',           'name' => 'Blue-Light / Screen', 'price' => 'Starts at ₹1,499', 'url' => 'shop?category=spectacles&material=TR90'],
                    ['img' => 'assets/lensora/images/prod-rimless-titanium.jpg',  'name' => 'Titanium Air', 'price' => 'Starts at ₹3,499', 'url' => 'shop?category=spectacles&material=Titanium'],
                ],
            ],
            [
                'theme' => 'ice', 'title' => 'WOMEN', 'sub' => 'Eyeglasses', 'perk' => 'with FREE lenses',
                'thumb' => 'assets/lensora/images/hero-eyeglasses.jpg',
                'rows'  => [
                    ['img' => 'assets/lensora/images/prod-round-gold.jpg',        'name' => 'Minimalist Round', 'price' => 'Starts at ₹1,299', 'url' => 'shop?category=spectacles&gender=women&shape=Round'],
                    ['img' => 'assets/lensora/images/prod-cateye-tortoise.jpg',   'name' => 'Cat-Eye Acetate', 'price' => 'Starts at ₹1,999', 'url' => 'shop?category=spectacles&gender=women&shape=Cat-Eye'],
                    ['img' => 'assets/lensora/images/cat-computer.jpg',           'name' => 'Zero-Power Screen', 'price' => 'Starts at ₹1,299', 'url' => 'shop?category=spectacles&gender=women'],
                    ['img' => 'assets/lensora/images/prod-rimless-titanium.jpg',  'name' => 'Featherlight Rimless', 'price' => 'Starts at ₹3,299', 'url' => 'shop?category=spectacles&material=Titanium'],
                ],
            ],
            [
                'theme' => 'lav', 'title' => 'KIDS', 'sub' => 'Eyeglasses', 'perk' => 'with FREE lenses',
                'thumb' => 'assets/lensora/images/prod-round-gold.jpg',
                'rows'  => [
                    ['img' => 'assets/lensora/images/prod-round-gold.jpg', 'name' => 'Flexible TR90 Kids', 'price' => 'Starts at ₹999', 'url' => 'shop?gender=kids'],
                    ['img' => 'assets/lensora/images/cat-computer.jpg',    'name' => 'Junior Blue-Light', 'price' => 'Starts at ₹999', 'url' => 'shop?gender=kids&material=TR90'],
                ],
            ],
        ],
    ],
    'sunglasses' => [
        'label' => 'Sunglasses',
        'url'   => 'shop?category=sunglasses',
        'cols'  => [
            [
                'theme' => 'cream', 'title' => 'MEN', 'sub' => 'Sunglasses', 'perk' => 'with FREE lenses',
                'thumb' => 'assets/lensora/images/hero-sunglasses.jpg',
                'rows'  => [
                    ['img' => 'assets/lensora/images/prod-aviator-sun.jpg',  'name' => 'Classic Sunglasses', 'price' => 'Starts at ₹1,999', 'url' => 'shop?category=sunglasses&gender=men'],
                    ['img' => 'assets/lensora/images/prod-wayfarer-sun.jpg', 'name' => 'Polarized Square', 'price' => 'Starts at ₹2,199', 'url' => 'shop?category=sunglasses&shape=Wayfarer'],
                    ['img' => 'assets/lensora/images/prod-aviator-sun.jpg',  'name' => 'Sale Exclusive', 'price' => 'Starts at ₹1,499', 'url' => 'shop?category=sunglasses&sort=price_asc'],
                ],
            ],
            [
                'theme' => 'ice', 'title' => 'WOMEN', 'sub' => 'Sunglasses', 'perk' => 'with FREE lenses',
                'thumb' => 'assets/lensora/images/prod-cateye-tortoise.jpg',
                'rows'  => [
                    ['img' => 'assets/lensora/images/prod-aviator-sun.jpg',     'name' => 'Classic Aviators', 'price' => 'Starts at ₹1,999', 'url' => 'shop?category=sunglasses&shape=Aviator'],
                    ['img' => 'assets/lensora/images/prod-wayfarer-sun.jpg',    'name' => 'Power Sunglasses', 'price' => 'Starts at ₹2,499', 'url' => 'shop?category=sunglasses&gender=unisex'],
                    ['img' => 'assets/lensora/images/prod-cateye-tortoise.jpg', 'name' => 'Sale Exclusive', 'price' => 'Starts at ₹1,499', 'url' => 'shop?category=sunglasses&sort=price_asc'],
                ],
            ],
            [
                'theme' => 'lav', 'title' => 'KIDS', 'sub' => 'Sunglasses', 'perk' => 'with FREE lenses',
                'thumb' => 'assets/lensora/images/prod-round-gold.jpg',
                'rows'  => [
                    ['img' => 'assets/lensora/images/prod-wayfarer-sun.jpg', 'name' => 'Kids Sunglasses', 'price' => 'Starts at ₹899', 'url' => 'shop?category=sunglasses&gender=kids'],
                ],
            ],
        ],
    ],
    'contacts' => [
        'label' => 'Contacts',
        'url'   => 'shop?category=contact-lenses',
        'cols'  => [
            [
                'theme' => 'ice', 'title' => 'CLEAR', 'sub' => 'Contacts', 'perk' => '10% OFF with Rewards',
                'thumb' => 'assets/lensora/images/prod-contact-lenses.jpg',
                'rows'  => [
                    ['img' => 'assets/lensora/images/prod-contact-lenses.jpg', 'name' => 'Distance Power (-ve)', 'price' => 'Starts at ₹699', 'url' => 'shop?category=contact-lenses'],
                    ['img' => 'assets/lensora/images/prod-contact-lenses.jpg', 'name' => 'Toric / Cylindrical', 'price' => 'Starts at ₹1,499', 'url' => 'shop?category=contact-lenses&q=Toric'],
                    ['img' => 'assets/lensora/images/prod-contact-lenses.jpg', 'name' => 'Multi-Focal Hydrogel', 'price' => 'Starts at ₹1,899', 'url' => 'shop?category=contact-lenses'],
                ],
            ],
            [
                'theme' => 'lav', 'title' => 'COLOR', 'sub' => 'Contacts', 'perk' => '10% OFF with Rewards',
                'thumb' => 'assets/lensora/images/cat-computer.jpg',
                'rows'  => [
                    ['img' => 'assets/lensora/images/cat-computer.jpg',    'name' => 'Daily Disposable', 'price' => 'Starts at ₹999', 'url' => 'shop?category=contact-lenses'],
                    ['img' => 'assets/lensora/images/prod-round-gold.jpg', 'name' => 'All Powers', 'price' => 'Starts at ₹999', 'url' => 'shop?category=contact-lenses'],
                ],
            ],
            [
                'theme' => 'ice', 'title' => 'Care', 'sub' => '& Comfort', 'perk' => 'Hydration Tech',
                'thumb' => 'assets/lensora/images/hero-titanium.jpg',
                'rows'  => [
                    ['img' => 'assets/lensora/images/hero-titanium.jpg', 'name' => 'Moisture Hydrogel', 'price' => 'Starts at ₹699', 'url' => 'shop?category=contact-lenses'],
                    ['img' => 'assets/lensora/images/cat-computer.jpg',  'name' => 'Compare Lenses', 'price' => 'Side-by-Side', 'url' => 'compare'],
                ],
            ],
        ],
    ],
];

$dashUrl = match ($role) {
    'admin' => 'admin/dashboard',
    'staff' => 'staff/dashboard',
    default => 'customer/dashboard',
};
?>

<!-- Tier 1: Ultra-thin Dark Announcement Bar -->
<div class="lk-topbar d-none d-lg-flex align-items-center">
    <div class="container-xl-custom d-flex justify-content-between align-items-center">
        <div><?= esc($store->announcementLeft) ?></div>
        <div>
            <a href="<?= site_url('contact') ?>"><?= esc($store->tollFreeLabel) ?></a>
        </div>
    </div>
</div>

<!-- Tier 2: Single Clean Unified Header Bar -->
<header class="lk-header site-header">
    <div class="container-xl-custom">
        <div class="lk-navbar">
            <!-- Mobile Menu + Brand Mark -->
            <div class="d-flex align-items-center gap-2">
                <button class="btn btn-light border d-lg-none rounded-circle p-2 lh-1" type="button" data-bs-toggle="offcanvas" data-bs-target="#mobileNavDrawer" aria-label="Menu">
                    <i class="bi bi-list fs-5"></i>
                </button>
                <a href="<?= site_url('/') ?>" class="lk-logo" aria-label="<?= esc($store->brandName) ?> Home" title="<?= esc($store->brandName . ' — ' . $store->tagline) ?>">
                    <svg viewBox="0 0 64 32" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <circle cx="17" cy="16" r="10.5" stroke="#080d20" stroke-width="4.4"/>
                        <circle cx="47" cy="16" r="10.5" stroke="#000042" stroke-width="4.4"/>
                        <path d="M27 13 C30 8.5, 34 8.5, 37 13" stroke="#080d20" stroke-width="4" stroke-linecap="round"/>
                        <circle cx="17" cy="16" r="2.8" fill="#00bac6"/>
                        <circle cx="47" cy="16" r="2.8" fill="#00bac6"/>
                    </svg>
                    <span class="fw-extrabold d-none d-xl-inline" style="color:#080d20;font-size:15px;letter-spacing:0.08em"><?= esc($store->brandName) ?></span>
                </a>
            </div>

            <!-- Single-Row Uppercase Nav Links + 3-Column Thumbnail Mega Menus -->
            <nav class="d-none d-lg-flex align-items-center" aria-label="Primary navigation">
                <ul class="lk-nav-list">
                    <li class="lk-nav-item">
                        <a href="<?= site_url('shop?collection=new') ?>" class="lk-nav-link">New Arrivals</a>
                    </li>
                    <?php foreach ($megaMenus as $mm): ?>
                        <li class="lk-nav-item">
                            <a href="<?= site_url($mm['url']) ?>" class="lk-nav-link"><?= esc($mm['label']) ?></a>
                            <div class="lk-mega-panel">
                                <div class="container-xl-custom">
                                    <div class="row g-4">
                                        <?php foreach ($mm['cols'] as $col): ?>
                                            <div class="col-lg-4">
                                                <div class="lk-mega-col-head <?= esc($col['theme']) ?>">
                                                    <div>
                                                        <div class="lk-mega-col-title"><?= esc($col['title']) ?> <span><?= esc($col['sub']) ?></span></div>
                                                        <div class="lk-mega-col-perk"><i class="bi bi-patch-check-fill"></i> <?= esc($col['perk']) ?></div>
                                                    </div>
                                                    <img src="<?= base_url($col['thumb']) ?>" alt="<?= esc($col['title'] . ' ' . $col['sub']) ?>" class="lk-mega-col-thumb">
                                                </div>
                                                <?php foreach ($col['rows'] as $row): ?>
                                                    <a href="<?= site_url($row['url']) ?>" class="lk-mega-row">
                                                        <img src="<?= base_url($row['img']) ?>" alt="<?= esc($row['name']) ?>" class="lk-mega-row-img">
                                                        <div>
                                                            <div class="lk-mega-row-name"><?= esc($row['name']) ?></div>
                                                            <div class="lk-mega-row-price"><?= esc($row['price']) ?></div>
                                                        </div>
                                                        <i class="bi bi-chevron-right lk-mega-row-chev"></i>
                                                    </a>
                                                <?php endforeach; ?>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            </div>
                        </li>
                    <?php endforeach; ?>
                    <li class="lk-nav-item">
                        <a href="<?= site_url('shop?category=spectacles&material=Titanium') ?>" class="lk-nav-link">Progressive</a>
                    </li>
                    <li class="lk-nav-item">
                        <a href="<?= site_url('compare') ?>" class="lk-nav-link">Compare</a>
                    </li>
                    <li class="lk-nav-item">
                        <a href="<?= site_url('stores') ?>" class="lk-nav-link">Stores</a>
                    </li>
                </ul>
            </nav>

            <!-- Inline Search Bar with Rotating Placeholders -->
            <div class="lk-search-wrap header-search-wrap d-none d-md-block">
                <form action="<?= site_url('shop') ?>" method="get" autocomplete="off">
                    <i class="bi bi-search lk-search-icon"></i>
                    <input type="text" name="q" id="globalSearchInput" value="<?= esc($_GET['q'] ?? '') ?>"
                           class="lk-search-input" placeholder='Search "metal eyeglasses"'>
                </form>
            </div>

            <!-- Right Icons (Wishlist, Bag, Profile Circle) -->
            <div class="lk-actions">
                <a href="<?= site_url($user ? 'customer/wishlist' : 'login') ?>" class="lk-icon-btn" title="Wishlist" aria-label="Wishlist">
                    <i class="bi bi-heart"></i>
                </a>
                <a href="<?= site_url($user ? 'customer/cart' : 'login') ?>" class="lk-icon-btn" title="Shopping Bag" aria-label="Bag">
                    <i class="bi bi-bag"></i>
                </a>
                <?php if ($user): ?>
                    <div class="dropdown">
                        <button class="lk-icon-btn profile-pill" data-bs-toggle="dropdown" aria-expanded="false" title="<?= esc($user['name'] ?? 'Account') ?>">
                            <i class="bi bi-person-fill"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow border-0 rounded-4 mt-2">
                            <li class="px-3 py-2 border-bottom">
                                <div class="fw-bold small"><?= esc($user['name'] ?? 'Member') ?></div>
                                <div class="text-muted" style="font-size:11px"><?= esc(ucfirst($role)) ?></div>
                            </li>
                            <li><a class="dropdown-item" href="<?= site_url($dashUrl) ?>"><i class="bi bi-speedometer2 me-2"></i>My Dashboard</a></li>
                            <?php if ($role === 'customer'): ?>
                                <li><a class="dropdown-item" href="<?= site_url('customer/orders') ?>"><i class="bi bi-box-seam me-2"></i>My Orders</a></li>
                                <li><a class="dropdown-item" href="<?= site_url('customer/prescriptions') ?>"><i class="bi bi-file-medical me-2"></i>Prescriptions</a></li>
                                <li><a class="dropdown-item" href="<?= site_url('customer/style-dna') ?>"><i class="bi bi-stars me-2"></i>Style DNA</a></li>
                            <?php endif; ?>
                            <li><hr class="dropdown-divider"></li>
                            <li>
                                <form action="<?= site_url('logout') ?>" method="post" class="m-0">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="dropdown-item text-danger"><i class="bi bi-box-arrow-right me-2"></i>Sign Out</button>
                                </form>
                            </li>
                        </ul>
                    </div>
                <?php else: ?>
                    <a href="<?= site_url('login') ?>" class="lk-icon-btn profile-pill" title="Sign In" aria-label="Sign In">
                        <i class="bi bi-person-fill"></i>
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Mobile Search Strip -->
    <div class="d-md-none px-3 pb-2 bg-white border-top">
        <form action="<?= site_url('shop') ?>" method="get" class="position-relative mt-2">
            <i class="bi bi-search lk-search-icon"></i>
            <input type="text" name="q" class="lk-search-input" placeholder='Search "metal eyeglasses"'>
        </form>
    </div>
</header>

<!-- Mobile Offcanvas Navigation Drawer -->
<div class="offcanvas offcanvas-start" tabindex="-1" id="mobileNavDrawer">
    <div class="offcanvas-header" style="background:var(--lk-topbar);color:#fff">
        <h5 class="offcanvas-title fw-bold mb-0"><?= esc($store->brandName) ?></h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas"></button>
    </div>
    <div class="offcanvas-body p-0">
        <div class="list-group list-group-flush">
            <a href="<?= site_url('shop?collection=new') ?>" class="list-group-item list-group-item-action fw-semibold py-3">New Arrivals</a>
            <a href="<?= site_url('shop?category=spectacles') ?>" class="list-group-item list-group-item-action fw-semibold py-3">Eyeglasses</a>
            <a href="<?= site_url('shop?category=sunglasses') ?>" class="list-group-item list-group-item-action fw-semibold py-3">Sunglasses</a>
            <a href="<?= site_url('shop?category=contact-lenses') ?>" class="list-group-item list-group-item-action fw-semibold py-3">Contacts</a>
            <a href="<?= site_url('shop?gender=kids') ?>" class="list-group-item list-group-item-action fw-semibold py-3">Kids Eyewear</a>
            <a href="<?= site_url('compare') ?>" class="list-group-item list-group-item-action fw-semibold py-3">Compare Frames</a>
            <a href="<?= site_url('stores') ?>" class="list-group-item list-group-item-action fw-semibold py-3">Stores &amp; Eye Test</a>
            <a href="<?= site_url('login') ?>" class="list-group-item list-group-item-action small text-muted py-2">Sign In / Portals</a>
        </div>
    </div>
</div>

<script>
// Rotating search placeholders
(function(){
    const el = document.getElementById('globalSearchInput');
    if (!el) return;
    const phrases = [
        'Search "metal eyeglasses"',
        'Search "titanium pro series"',
        'Search "polarized aviators"',
        'Search "blue-light screen shield"',
        'Search "cat-eye tortoiseshell"'
    ];
    let idx = 0;
    setInterval(() => {
        if (document.activeElement === el || el.value) return;
        idx = (idx + 1) % phrases.length;
        el.setAttribute('placeholder', phrases[idx]);
    }, 3200);
})();
</script>