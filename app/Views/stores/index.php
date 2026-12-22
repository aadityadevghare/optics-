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
                <span class="os-eyebrow">Optical Stop Retail Studios</span>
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

        <div class="os-locator-grid os-mt-md">
            <!-- Left Column: Free Eye Test Banner + Nearest Studio Cards -->
            <div class="os-locator-left">
                <div class="os-eye-test-banner">
                    <span class="os-badge os-badge-teal">Complimentary In-Studio Service</span>
                    <h2>BOOK YOUR FREE EYE TEST</h2>
                    <p>Available at all Optical Stop retail studios. Licensed optometrist digital refraction &amp; frame fitting &mdash; no purchase necessary.</p>
                    <a href="#book-appointment" class="os-btn os-btn-outline-light">Book an Appointment</a>
                </div>

                <div class="os-health-header os-mt-md">
                    <h3><?= esc((string) count($stores ?? [])) ?> Studio(s) Available</h3>
                    <?php if (! empty($hasGeo)): ?>
                        <span class="os-badge os-badge-success">Sorted Nearest to Your Location</span>
                    <?php elseif (! empty($searchArea)): ?>
                        <a href="<?= site_url('stores') ?>" class="os-btn os-btn-outline os-btn-sm">Show All Cities</a>
                    <?php endif; ?>
                </div>

                <?php if (empty($stores)): ?>
                    <div class="os-card os-empty-state os-mt-sm">
                        <h3>No Studios Matched &ldquo;<?= esc($searchArea ?? '') ?>&rdquo;</h3>
                        <p class="os-muted">Try Mumbai, Thane, Vasai, Pune, Bengaluru, Hyderabad, Delhi, or Chennai.</p>
                        <a href="<?= site_url('stores') ?>" class="os-btn os-btn-outline os-btn-sm">View All Studios</a>
                    </div>
                <?php else: ?>
                    <div class="os-store-list os-store-list-scroll os-mt-sm">
                        <?php foreach ($stores as $st): ?>
                            <?php $isPicked = (int) $st['id'] === $activeStoreId; ?>
                            <article class="os-card os-store-card <?= $isPicked ? 'is-selected' : '' ?>">
                                <div class="os-form-row-between">
                                    <div class="os-hero-cta">
                                        <span class="os-badge <?= ! empty($st['is_open_now']) ? 'os-badge-success' : 'os-badge-amber' ?>">
                                            <?= ! empty($st['is_open_now']) ? '&bull; Open Now' : 'Closed' ?>
                                        </span>
                                        <?php if (isset($st['distance_km']) && $st['distance_km'] !== null): ?>
                                            <span class="os-badge os-badge-navy"><?= esc((string) $st['distance_km']) ?> km away</span>
                                        <?php endif; ?>
                                    </div>
                                    <span class="os-store-rating">&#9733; <?= esc((string) $st['rating']) ?> <small class="os-muted">(<?= esc((string) $st['review_count']) ?>)</small></span>
                                </div>

                                <h3 class="os-mt-sm"><?= esc($st['name']) ?></h3>
                                <p class="os-muted"><small><?= esc($st['address']) ?></small></p>
                                <p class="os-muted"><small><strong>Hours:</strong> <?= esc($st['hours']) ?> &bull; <strong>Phone:</strong> <?= esc($st['phone']) ?></small></p>
                                <p><small class="os-badge os-badge-teal"><?= esc($st['services']) ?></small></p>

                                <div class="os-hero-cta os-mt-sm">
                                    <button type="button"
                                            class="os-btn os-btn-outline os-btn-sm os-focus-map-btn"
                                            data-store-id="<?= esc((string) $st['id'], 'attr') ?>"
                                            data-lat="<?= esc((string) $st['latitude'], 'attr') ?>"
                                            data-lng="<?= esc((string) $st['longitude'], 'attr') ?>"
                                            data-name="<?= esc($st['name'], 'attr') ?>">
                                        View on Map
                                    </button>
                                    <a href="<?= site_url('stores?store=' . $st['id'] . $geoSuffix) ?>#book-appointment" class="os-btn os-btn-primary os-btn-sm">Book Eye Test Here</a>
                                    <a href="tel:<?= esc(preg_replace('/\s+/', '', (string) $st['phone']), 'attr') ?>" class="os-btn os-btn-outline os-btn-sm">Call</a>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Right Column: Real Interactive Google Map / Satellite 3D View + Appointment Form -->
            <div class="os-locator-right">
                <div class="os-card os-map-card">
                    <div class="os-form-row-between">
                        <div>
                            <h3 id="os-map-title"><?= esc($activeStore['name'] ?? 'Optical Stop Studio Map') ?></h3>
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

                    <div class="os-gmap-wrap os-mt-sm">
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

                <section id="book-appointment" class="os-card os-mt-md">
                    <span class="os-badge os-badge-teal">Instant Reservation</span>
                    <h2 class="os-mt-sm">Book Your Free Eye Test Appointment</h2>
                    <p class="os-muted">Select your preferred Optical Stop studio and time slot for a complimentary optometrist check.</p>

                    <form action="<?= site_url('stores/book-appointment') ?>" method="post" class="os-form os-mt-sm" novalidate>
                        <?= csrf_field() ?>

                        <div class="os-form-group">
                            <label class="os-label" for="apt_store">Preferred Studio Location *</label>
                            <select id="apt_store" name="store_id" class="os-input" required>
                                <?php foreach ($stores ?? [] as $st): ?>
                                    <option value="<?= esc((string) $st['id'], 'attr') ?>" <?= (int) $st['id'] === $activeStoreId ? 'selected' : '' ?>>
                                        <?= esc($st['name']) ?> (<?= esc($st['pincode']) ?>)<?= isset($st['distance_km']) ? ' — ' . $st['distance_km'] . ' km' : '' ?>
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
    </div>
</section>

<script src="<?= base_url('assets/js/store-locator.js') ?>" defer></script>

<?= $this->endSection() ?>
