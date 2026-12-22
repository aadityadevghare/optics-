<?php
/**
 * FILE: _seo_head.php
 *
 * PURPOSE:
 * Centralized SEO & AEO metadata partial emitting meta description, author &
 * ideation credits, robots directives, canonical link, Open Graph, Twitter Card,
 * `llms.txt` discovery, and JSON-LD structured data schemas across layouts.
 *
 * LOCATION:
 * app/Views/components/
 */
$store        = $storeConfig ?? config('Store');
$seoTitle     = (string) ($pageTitle ?? ($store->brandName . ' — ' . $store->tagline));
$seoDesc      = trim((string) ($metaDescription ?? ($store->brandName . ' (' . $store->tagline . ') — Handcrafted prescription spectacles, polarized sunglasses, contact lenses, 3D try-on, and complimentary optometrist eye tests across 16+ studios.')));
$seoRobots    = trim((string) ($metaRobots ?? 'index, follow, max-image-preview:large, max-snippet:-1'));
$seoCanonical = trim((string) ($canonicalUrl ?? current_url()));
$seoOgType    = trim((string) ($ogType ?? 'website'));
$seoImage     = trim((string) ($metaImage ?? base_url('assets/lensora/images/hero-eyeglasses.jpg')));
$seoAuthors   = (string) ($store->authors ?? 'AADITYA DEVGHARE, SONAL TRIPATHI');
$seoIdeation  = (string) ($store->ideation ?? 'DRISHYA SOLUTION');
$seoSchemas   = is_array($jsonLdSchemas ?? null) ? $jsonLdSchemas : [];
?>
    <meta name="description" content="<?= esc($seoDesc) ?>">
    <meta name="author" content="<?= esc($seoAuthors) ?>">
    <meta name="ideation" content="<?= esc($seoIdeation) ?>">
    <meta name="creator" content="<?= esc($seoIdeation) ?>">
    <meta name="publisher" content="<?= esc($seoIdeation) ?>">
    <meta name="robots" content="<?= esc($seoRobots) ?>">
    <link rel="canonical" href="<?= esc($seoCanonical) ?>">
    <link rel="alternate" type="text/plain" title="<?= esc($store->brandName . ' LLMs Summary') ?>" href="<?= esc(site_url('llms.txt')) ?>">

    <!-- Open Graph -->
    <meta property="og:site_name" content="<?= esc($store->brandName) ?>">
    <meta property="og:type" content="<?= esc($seoOgType) ?>">
    <meta property="og:title" content="<?= esc($seoTitle) ?>">
    <meta property="og:description" content="<?= esc($seoDesc) ?>">
    <meta property="og:url" content="<?= esc($seoCanonical) ?>">
    <meta property="og:image" content="<?= esc($seoImage) ?>">
    <meta property="og:locale" content="en_IN">

    <!-- Twitter Card -->
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="<?= esc($seoTitle) ?>">
    <meta name="twitter:description" content="<?= esc($seoDesc) ?>">
    <meta name="twitter:image" content="<?= esc($seoImage) ?>">

<?php foreach ($seoSchemas as $schema): ?>
<?php if (is_array($schema) && ! empty($schema)): ?>
    <script type="application/ld+json"><?= json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
<?php endif; ?>
<?php endforeach; ?>
