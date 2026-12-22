<?php
/**
 * FILE: _optivista_logo.php
 *
 * PURPOSE:
 * Shared vector logo partial rendering the OptiVista "OV" monogram, browline arc,
 * sparkle star, wordmark, and "SEE MORE. LIVE BETTER." tagline consistently across
 * storefront headers, panel sidebars, and footers.
 *
 * VARIABLES:
 * - $logoTheme : 'light' (navy on white/pearl) | 'dark' (white on navy/midnight)
 * - $logoMode  : 'full' (OV icon + OptiVista wordmark + subtitle) | 'badge' (rounded square icon + text)
 * - $logoSub   : Optional subtitle override (defaults to Store::$tagline)
 *
 * LOCATION:
 * app/Views/components/
 */
$store     = $storeConfig ?? config('Store');
$logoTheme = $logoTheme ?? 'light';
$logoMode  = $logoMode ?? 'full';
$logoSub   = $logoSub ?? $store->tagline;
$isDark    = $logoTheme === 'dark';
$uid       = $logoUid ?? substr(md5($logoTheme . $logoMode . (string) $logoSub), 0, 6);
?>
<span class="ov-logo-lockup <?= $isDark ? 'is-dark' : 'is-light' ?>">
    <?php if ($logoMode === 'badge'): ?>
        <span class="ov-app-badge" aria-hidden="true">
            <svg viewBox="0 0 120 120" fill="none" xmlns="http://www.w3.org/2000/svg">
                <defs>
                    <radialGradient id="ovB<?= $uid ?>" cx="35%" cy="22%" r="82%">
                        <stop offset="0%" stop-color="#1d65c8"/>
                        <stop offset="55%" stop-color="#092458"/>
                        <stop offset="100%" stop-color="#030b1c"/>
                    </radialGradient>
                    <linearGradient id="ovBA<?= $uid ?>" x1="18" y1="45" x2="98" y2="28" gradientUnits="userSpaceOnUse">
                        <stop offset="0%" stop-color="#9ad4ff"/>
                        <stop offset="100%" stop-color="#2b7df0"/>
                    </linearGradient>
                </defs>
                <rect x="2" y="2" width="116" height="116" rx="28" fill="url(#ovB<?= $uid ?>)"/>
                <path d="M18 47 C38 24, 68 23, 88 37 C72 30, 44 31, 20 48 Z" fill="url(#ovBA<?= $uid ?>)"/>
                <path d="M97 23 L99.4 29.6 L106 32 L99.4 34.4 L97 41 L94.6 34.4 L88 32 L94.6 29.6 Z" fill="#9cd7ff"/>
                <ellipse cx="42" cy="67" rx="23" ry="17" stroke="#ffffff" stroke-width="6.8"/>
                <path d="M56 54 L67 84 L96 42" stroke="#ffffff" stroke-width="6.8" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
        </span>
    <?php else: ?>
        <svg class="ov-monogram-svg" viewBox="0 0 116 74" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
            <defs>
                <linearGradient id="ovArc<?= $uid ?>" x1="10" y1="26" x2="92" y2="12" gradientUnits="userSpaceOnUse">
                    <?php if ($isDark): ?>
                        <stop offset="0%" stop-color="#9cd7ff"/>
                        <stop offset="100%" stop-color="#3586f5"/>
                    <?php else: ?>
                        <stop offset="0%" stop-color="#2575e8"/>
                        <stop offset="100%" stop-color="#0b2e66"/>
                    <?php endif; ?>
                </linearGradient>
            </defs>
            <!-- Sweeping Browline Arc -->
            <path d="M8 27 C28 4, 62 2, 86 17 C67 10, 36 12, 11 29 Z" fill="url(#ovArc<?= $uid ?>)"/>
            <!-- 4-Point Star Sparkle -->
            <path d="M96 4 L98.6 11.4 L106 14 L98.6 16.6 L96 24 L93.4 16.6 L86 14 L93.4 11.4 Z" fill="<?= $isDark ? '#8ed0ff' : '#1b64d4' ?>"/>
            <!-- Stylised OV Mark -->
            <ellipse cx="33" cy="48" rx="24" ry="18" stroke="<?= $isDark ? '#ffffff' : '#081d42' ?>" stroke-width="6"/>
            <path d="M47 35 L59 65 L93 23" stroke="<?= $isDark ? '#ffffff' : '#081d42' ?>" stroke-width="6" stroke-linecap="round" stroke-linejoin="round"/>
        </svg>
    <?php endif; ?>
    <span class="ov-wordmark-stack">
        <span class="ov-wordmark">OptiVista</span>
        <small class="ov-tagline"><?= esc($logoSub) ?></small>
    </span>
</span>
