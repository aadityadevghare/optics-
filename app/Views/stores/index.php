<?php
/**
 * FILE: index.php
 *
 * PURPOSE:
 * Find a Store Near You locator (`/stores`) featuring area/city/pincode search,
 * real GPS nearest-studio sorting, interactive Google Maps (Map & Satellite 3D view),
 * Free Eye Test promo banner, scrollable studio cards, and real appointment booking.
 *
 * LOCATION:
 * app/Views/stores/
 */
$errors        = session()->getFlashdata('errors') ?? [];
$activeStoreId = ! empty($selectedStore) ? (int) $selectedStore : (int) ($stores[0]['id'] ?? 1);
$activeStore   = $stores[0] ?? null;
foreach ($stores ?? [] as $cand) {
    if ((int) $cand['id'] === $activeStoreId) {
        $activeStore = $cand;
        break;
    }
}

$mapLat = $activeStore['latitude'] ?? ($userLat ?? 19.060692);
$mapLng = $activeStore['longitude'] ?? ($userLng ?? 72.836249);
$mapSrc = 'https://maps.google.com/maps?q=' . rawurlencode((string) $mapLat . ',' . (string) $mapLng) . '&z=14&t=m&output=embed';
$dirUrl = 'https://www.google.com/maps/dir/?api=1&destination=' . rawurlencode((string) $mapLat . ',' . (string) $mapLng);
if (! empty($hasGeo) && isset($userLat, $userLng)) {
    $dirUrl .= '&origin=' . rawurlencode((string) $userLat . ',' . (string) $userLng);
}
$geoSuffix = (! empty($hasGeo) && isset($userLat, $userLng))
    ? '&lat=' . rawurlencode((string) $userLat) . '&lng=' . rawurlencode((string) $userLng)
    : '';
?>
<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>

<section class="os-section os-section-compact">
    <div class="os-container">
        <!-- Header Bar -->
        <div class="os-locator-bar">
            <div>
                <span class="os-eyebrow">OptiVista Retail Studios</span>
                <h1>Find a Store Near You</h1>
            </div>

            <form action="<?= site_url('stores') ?>" method="get" class="os-locator-search-form">
                <input type="search" name="q" value="<?= esc($searchArea ?? '', 'attr') ?>" class="os-input" placeholder="Search City, Area or Pincode (e.g. Mumbai, Pune, 400050)">
                <button type="submit" class="os-btn os-btn-primary os-btn-sm">Find Studios</button>
                <button type="button" id="os-use-location-btn" class="os-btn os-btn-outline os-btn-sm" data-base-url="<?= esc(site_url('stores'), 'attr') ?>">
                    &#128205; Use My Current Location
                </button>
            </form>
        </div>

        <!-- Top Row: Interactive Map (Left) + Shops With Photos Beside Map (Right, Equal Height) -->
        <div class="os-locator-grid os-mt-md">
            <!-- Left Column: Real Interactive Google Map / Satellite 3D View -->
            <div class="os-locator-left os-locator-col-stretch">
                <div class="os-card os-map-card os-locator-pane">
                    <div class="os-form-row-between">
                        <div>
                            <h3 id="os-map-title"><?= esc(str_replace('Optical Stop', 'OptiVista', (string) ($activeStore['name'] ?? 'OptiVista Studio Map'))) ?></h3>
                            <small id="os-map-subtitle" class="os-muted"><?= esc($activeStore['address'] ?? 'Interactive Google Map & Satellite View') ?></small>
                        </div>
                        <div class="os-map-controls" role="group" aria-label="Map view modes">
                            <button type="button" id="os-map-mode-road" class="os-btn os-btn-primary os-btn-sm">Map</button>
                            <button type="button" id="os-map-mode-sat" class="os-btn os-btn-outline os-btn-sm">Satellite (3D)</button>
                            <?php if (! empty($hasGeo) && isset($userLat, $userLng)): ?>
                                <button type="button" id="os-map-mode-me" class="os-btn os-btn-outline os-btn-sm"
                                        data-ulat="<?= esc((string) $userLat, 'attr') ?>"
                                        data-ulng="<?= esc((string) $userLng, 'attr') ?>">
                                    My Location
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="os-gmap-wrap os-gmap-wrap-fill os-mt-sm">
                        <iframe
                            id="os-gmap-iframe"
                            class="os-gmap-iframe"
                            src="<?= esc($mapSrc, 'attr') ?>"
                            loading="lazy"
                            referrerpolicy="no-referrer-when-downgrade"
                            allowfullscreen
                            data-lat="<?= esc((string) $mapLat, 'attr') ?>"
                            data-lng="<?= esc((string) $mapLng, 'attr') ?>"
                            title="Google Map of <?= esc($activeStore['name'] ?? 'Optical Stop Studio', 'attr') ?>">
                        </iframe>
                    </div>

                    <div class="os-form-row-between os-mt-sm">
                        <small class="os-muted">Use + / &minus; zoom or hold Ctrl/Cmd + drag inside Satellite view to tilt in 3D.</small>
                        <a id="os-gmap-directions" href="<?= esc($dirUrl, 'attr') ?>" target="_blank" rel="noopener" class="os-btn os-btn-outline os-btn-sm">
                            Directions in Google Maps &rarr;
                        </a>
                    </div>
                </div>
            </div>

            <!-- Right Column: Optical Shops With Photos Beside Map -->
            <div class="os-locator-right os-locator-col-stretch">
                <div class="os-card os-shops-card os-locator-pane">
                    <div class="os-health-header">
                        <div>
                            <h3 style="margin:0;"><?= esc((string) count($stores ?? [])) ?> Studio(s) Available</h3>
                            <small class="os-muted">Click View on Map or Book Eye Test Here on any studio.</small>
                        </div>
                        <?php if (! empty($hasGeo)): ?>
                            <span class="os-badge os-badge-success">Sorted Nearest to Your Location</span>
                        <?php elseif (! empty($searchArea)): ?>
                            <a href="<?= site_url('stores') ?>" class="os-btn os-btn-outline os-btn-sm">Show All Cities</a>
                        <?php endif; ?>
                    </div>

                    <?php if (empty($stores)): ?>
                        <div class="os-empty-state os-mt-sm">
                            <h3>No Studios Matched &ldquo;<?= esc($searchArea ?? '') ?>&rdquo;</h3>
                            <p class="os-muted">Try Mumbai, Thane, Vasai, Pune, Bengaluru, Hyderabad, Delhi, or Chennai.</p>
                            <a href="<?= site_url('stores') ?>" class="os-btn os-btn-outline os-btn-sm">View All Studios</a>
                        </div>
                    <?php else: ?>
                        <div class="os-store-list os-shops-scroll os-mt-sm">
                            <?php
                            $showroomPhotos = [
                                'assets/images/stores/indiranagar-flagship.jpg',
                                'assets/images/stores/mumbai-bandra-studio.jpg',
                                'assets/images/stores/delhi-connaught-place.jpg',
                            ];
                            ?>
                            <?php foreach ($stores as $idx => $st): ?>
                                <?php
                                $isPicked    = (int) $st['id'] === $activeStoreId;
                                $stImgPath   = $showroomPhotos[$idx % count($showroomPhotos)];
                                $displayName = str_replace('Optical Stop', 'OptiVista', (string) $st['name']);
                                ?>
                                <article class="os-boutique-card os-boutique-card-compact <?= $isPicked ? 'is-selected' : '' ?>">
                                    <div class="os-boutique-photo">
                                        <img src="<?= esc(base_url($stImgPath), 'attr') ?>" alt="<?= esc($displayName, 'attr') ?>" loading="lazy">
                                    </div>
                                    <div class="os-boutique-body">
                                        <div class="os-form-row-between">
                                            <div class="os-hero-cta" style="gap: 0.35rem;">
                                                <?php if (! empty($st['city'])): ?>
                                                    <span class="os-boutique-city-pill"><?= esc($st['city']) ?></span>
                                                <?php endif; ?>
                                                <span class="os-badge <?= ! empty($st['is_open_now']) ? 'os-badge-success' : 'os-badge-amber' ?>">
                                                    <?= ! empty($st['is_open_now']) ? '&bull; Open Now' : 'Closed' ?>
                                                </span>
                                                <?php if (isset($st['distance_km']) && $st['distance_km'] !== null): ?>
                                                    <span class="os-badge os-badge-navy"><?= esc((string) $st['distance_km']) ?> km away</span>
                                                <?php endif; ?>
                                            </div>
                                            <span class="os-store-rating">&#9733; <?= esc((string) $st['rating']) ?> <small class="os-muted">(<?= esc((string) $st['review_count']) ?>)</small></span>
                                        </div>

                                        <h3 class="os-boutique-title"><?= esc($displayName) ?></h3>
                                        <p class="os-boutique-address"><?= esc($st['address']) ?></p>

                                        <ul class="os-boutique-meta">
                                            <li>
                                                <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
                                                <span><?= esc($st['hours']) ?></span>
                                            </li>
                                            <li>
                                                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6A19.79 19.79 0 0 1 2.12 4.18 2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.12.96.36 1.9.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.91.34 1.85.58 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
                                                <span><?= esc($st['phone']) ?></span>
                                            </li>
                                        </ul>

                                        <div class="os-hero-cta os-mt-sm">
                                            <button type="button"
                                                    class="os-btn os-btn-outline os-btn-sm os-focus-map-btn"
                                                    data-store-id="<?= esc((string) $st['id'], 'attr') ?>"
                                                    data-lat="<?= esc((string) $st['latitude'], 'attr') ?>"
                                                    data-lng="<?= esc((string) $st['longitude'], 'attr') ?>"
                                                    data-name="<?= esc($displayName, 'attr') ?>">
                                                View on Map
                                            </button>
                                            <a href="<?= site_url('stores?store=' . $st['id'] . $geoSuffix) ?>#book-appointment" class="os-btn os-btn-primary os-btn-sm">Book Eye Test Here</a>
                                            <a href="tel:<?= esc(preg_replace('/\s+/', '', (string) $st['phone']), 'attr') ?>" class="os-btn os-btn-outline os-btn-sm">Call</a>
                                        </div>
                                    </div>
                                </article>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Bottom Row: Book Free Eye Test Banner + Appointment Form Directly Below Map & Shops -->
        <div class="os-booking-row os-mt-md">
            <div class="os-eye-test-banner">
                <span class="os-badge os-badge-teal" style="width:fit-content;">Complimentary In-Studio Service</span>
                <h2>BOOK YOUR FREE EYE TEST</h2>
                <p>Available at all OptiVista retail studios. Licensed optometrist digital refraction, prescription accuracy check, and 3D frame fitting &mdash; zero obligation.</p>
                <ul class="os-booking-perks">
                    <li>12-Step Digital Optometrist Refraction</li>
                    <li>Instant Frame &amp; Lens Consultation</li>
                    <li>Zero Consultation Fee Across All Studios</li>
                </ul>
                <a href="#apt_name" class="os-btn os-btn-outline-light" style="width:fit-content;">Reserve Your Slot &rarr;</a>
            </div>

            <section id="book-appointment" class="os-card">
                <span class="os-badge os-badge-teal">Instant Reservation</span>
                <h2 class="os-mt-sm">Book Your Free Eye Test Appointment</h2>
                <p class="os-muted">Select your preferred OptiVista studio and time slot for a complimentary optometrist check.</p>

                <form action="<?= site_url('stores/book-appointment') ?>" method="post" class="os-form os-mt-sm" novalidate>
                    <?= csrf_field() ?>

                    <div class="os-form-group">
                        <label class="os-label" for="apt_store">Preferred Studio Location *</label>
                        <select id="apt_store" name="store_id" class="os-input" required>
                            <?php foreach ($stores ?? [] as $st): ?>
                                <option value="<?= esc((string) $st['id'], 'attr') ?>" <?= (int) $st['id'] === $activeStoreId ? 'selected' : '' ?>>
                                    <?= esc(str_replace('Optical Stop', 'OptiVista', (string) $st['name'])) ?> (<?= esc($st['pincode']) ?>)<?= isset($st['distance_km']) ? ' — ' . $st['distance_km'] . ' km' : '' ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="os-card-grid os-grid-2">
                        <div class="os-form-group">
                            <label class="os-label" for="apt_name">Your Full Name *</label>
                            <input type="text" id="apt_name" name="visitor_name" class="os-input" value="<?= esc(old('visitor_name', $currentUser['name'] ?? ''), 'attr') ?>" required>
                            <?php if (! empty($errors['visitor_name'])): ?><span class="os-field-error"><?= esc($errors['visitor_name']) ?></span><?php endif; ?>
                        </div>
                        <div class="os-form-group">
                            <label class="os-label" for="apt_phone">Mobile / WhatsApp Number *</label>
                            <input type="tel" id="apt_phone" name="visitor_phone" class="os-input" value="<?= esc(old('visitor_phone'), 'attr') ?>" placeholder="+91 98..." required>
                            <?php if (! empty($errors['visitor_phone'])): ?><span class="os-field-error"><?= esc($errors['visitor_phone']) ?></span><?php endif; ?>
                        </div>
                    </div>

                    <div class="os-card-grid os-grid-2">
                        <div class="os-form-group">
                            <label class="os-label" for="apt_date">Appointment Date *</label>
                            <input type="date" id="apt_date" name="appointment_date" class="os-input" min="<?= date('Y-m-d') ?>" value="<?= esc(old('appointment_date', date('Y-m-d', strtotime('+1 day'))), 'attr') ?>" required>
                        </div>
                        <div class="os-form-group">
                            <label class="os-label" for="apt_slot">Preferred Time Slot *</label>
                            <select id="apt_slot" name="time_slot" class="os-input">
                                <?php foreach (['10:30 AM – 11:30 AM', '12:00 PM – 1:00 PM', '2:30 PM – 3:30 PM', '4:30 PM – 5:30 PM', '6:30 PM – 7:30 PM'] as $slot): ?>
                                    <option value="<?= esc($slot, 'attr') ?>" <?= old('time_slot') === $slot ? 'selected' : '' ?>><?= esc($slot) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="os-card-grid os-grid-2">
                        <div class="os-form-group">
                            <label class="os-label" for="apt_service">Appointment Service *</label>
                            <select id="apt_service" name="service_type" class="os-input">
                                <option value="Free Optometrist Eye Test">Free Optometrist Eye Test</option>
                                <option value="Contact Lens Trial & Fitting">Contact Lens Trial &amp; Fitting</option>
                                <option value="Frame Styling & Ultrasonic Care">Frame Styling &amp; Ultrasonic Care</option>
                                <option value="Progressive / Bifocal Measurement">Progressive / Bifocal Measurement</option>
                            </select>
                        </div>
                        <div class="os-form-group">
                            <label class="os-label" for="apt_email">Email (Optional)</label>
                            <input type="email" id="apt_email" name="visitor_email" class="os-input" value="<?= esc(old('visitor_email', $currentUser['email'] ?? ''), 'attr') ?>">
                        </div>
                    </div>

                    <button type="submit" class="os-btn os-btn-primary">Confirm Free Eye Test Appointment</button>
                </form>
            </section>
        </div>
    </div>
</section>

<script src="<?= base_url('assets/js/store-locator.js') ?>" defer></script>

<?= $this->endSection() ?>
