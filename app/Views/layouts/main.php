<?php
/**
 * FILE: main.php
 *
 * PURPOSE:
 * Primary public storefront layout for Optical Stop (header, Lenskart-inspired
 * category navigation, search bar shell, flash alerts, main content slot,
 * footer, and non-blocking chatbot dock shell).
 *
 * LOCATION:
 * app/Views/layouts/
 */
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($pageTitle ?? 'OPTICAL STOP — Smart Optical Retail') ?></title>
    <link rel="stylesheet" href="<?= base_url('assets/css/main.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/customer.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/responsive.css') ?>">
</head>
<body class="os-body os-public-body">

    <!-- Top Kinetic Scroll Progress Bar -->
    <div id="os-scroll-progress" class="os-scroll-progress" aria-hidden="true"></div>

    <!-- Main Storefront Header -->
    <header class="os-header">
        <div class="os-container os-header-inner">
            <a href="<?= site_url('/') ?>" class="os-brand" aria-label="Optical Stop Home">
                <span class="os-brand-mark" aria-hidden="true">OO</span>
                <span class="os-brand-text">
                    <strong>OPTICAL STOP</strong>
                    <small>Atelier Eyewear &amp; Care</small>
                </span>
            </a>

            <!-- Pure-CSS Mobile Navigation Toggle -->
            <input type="checkbox" id="os-nav-toggle" class="os-nav-checkbox" aria-label="Toggle navigation menu">
            <label for="os-nav-toggle" class="os-nav-toggle-btn">Menu</label>

            <?= $this->include('layouts/_mega_nav') ?>

            <form action="<?= site_url('shop') ?>" method="get" class="os-header-search" role="search">
                <input type="search" name="q" value="<?= esc($searchQuery ?? '') ?>" placeholder="Search frames, brands, SKU..." aria-label="Search optical products">
                <button type="submit" class="os-btn os-btn-outline os-btn-sm">Search</button>
            </form>

            <div class="os-header-actions">
                <?php if (! empty($currentUser)): ?>
                    <?php
                        $dashPath = match ($currentRole ?? 'guest') {
                            'admin'    => 'admin/dashboard',
                            'staff'    => 'staff/dashboard',
                            'customer' => 'customer/dashboard',
                            default    => '/',
                        };
                    ?>
                    <a href="<?= site_url($dashPath) ?>" class="os-btn os-btn-outline os-btn-sm">
                        <?= esc($currentUser['name']) ?> (<?= esc(ucfirst($currentRole ?? 'user')) ?>)
                    </a>
                    <?php if (($currentRole ?? '') === 'customer'): ?>
                        <a href="<?= site_url('customer/cart') ?>" class="os-btn os-btn-outline os-btn-sm">Cart</a>
                    <?php endif; ?>
                    <form action="<?= site_url('logout') ?>" method="post" class="os-inline-form">
                        <?= csrf_field() ?>
                        <button type="submit" class="os-btn os-btn-primary os-btn-sm">Sign Out</button>
                    </form>
                <?php else: ?>
                    <a href="<?= site_url('login') ?>" class="os-btn os-btn-outline os-btn-sm">Sign In</a>
                    <a href="<?= site_url('register') ?>" class="os-btn os-btn-primary os-btn-sm">Register</a>
                <?php endif; ?>
            </div>
        </div>
    </header>

    <!-- Main Page Content -->
    <main class="os-main-content">
        <div class="os-container">
            <?= $this->include('layouts/_flash') ?>
        </div>
        <?= $this->renderSection('content') ?>
    </main>

    <!-- Storefront Footer -->
    <footer class="os-footer">
        <div class="os-container os-footer-grid">
            <div class="os-footer-col">
                <div class="os-brand os-brand-footer">
                    <span class="os-brand-mark" aria-hidden="true">OO</span>
                    <span class="os-brand-text">
                        <strong>OPTICAL STOP</strong>
                        <small>Atelier Eyewear &amp; Care</small>
                    </span>
                </div>
                <p class="os-footer-desc">
                    Smart optical retail studio uniting curated eyewear craftsmanship, prescription
                    care, Style DNA profiling, and Digital Frame Passports.
                </p>
            </div>
            <div class="os-footer-col">
                <h4>Eyewear Collections</h4>
                <ul>
                    <li><a href="<?= site_url('shop') ?>">All Eyewear</a></li>
                    <li><a href="<?= site_url('shop?category=spectacles') ?>">Spectacles</a></li>
                    <li><a href="<?= site_url('shop?category=sunglasses') ?>">Sunglasses</a></li>
                    <li><a href="<?= site_url('shop?category=contact-lenses') ?>">Contact Lenses</a></li>
                    <li><a href="<?= site_url('compare') ?>">Side-by-Side Comparison</a></li>
                </ul>
            </div>
            <div class="os-footer-col">
                <h4>Customer Experience</h4>
                <ul>
                    <li><a href="<?= site_url('customer/style-dna') ?>">Personal Style DNA</a></li>
                    <li><a href="<?= site_url('customer/frame-voting') ?>">Family Frame Voting</a></li>
                    <li><a href="<?= site_url('chatbot') ?>">Optical Assistant</a></li>
                    <li><a href="<?= site_url('contact') ?>">Store Locator &amp; Eye Check</a></li>
                    <li><a href="<?= site_url('about') ?>">Our Craftsmanship</a></li>
                </ul>
            </div>
            <div class="os-footer-col">
                <h4>Optical Care Notice</h4>
                <p class="os-footer-desc">
                    Online discovery tools assist with frame fit, measurements, and service tracking.
                    They do not replace an in-person licensed optometrist eye examination.
                </p>
            </div>
        </div>
        <div class="os-footer-bottom">
            <div class="os-container os-footer-bottom-inner">
                <span>&copy; <?= date('Y') ?> Optical Stop. Precision Eyewear &amp; Smart Retail Studio.</span>
                <span><a href="<?= site_url('system-health') ?>">Diagnostics</a> &bull; <a href="<?= site_url('contact') ?>">100 Feet Road, Indiranagar</a></span>
            </div>
        </div>
    </footer>

    <!-- Floating Optical Assistant Drawer (Pure-CSS Toggle + Optional JS Live Enhancement) -->
    <aside class="os-chatbot-dock" aria-label="Customer Support Chatbot">
        <input type="checkbox" id="os-chatbot-toggle" class="os-chatbot-checkbox" aria-label="Toggle Optical Assistant">

        <div id="os-chatbot-drawer"
             class="os-chatbot-drawer"
             role="dialog"
             aria-label="Optical Stop Assistant"
             data-state-url="<?= esc(site_url('chatbot/widget-state'), 'attr') ?>"
             data-ask-url="<?= esc(site_url('chatbot/widget-ask'), 'attr') ?>"
             data-new-url="<?= esc(site_url('chatbot/widget-new'), 'attr') ?>">
            <div class="os-widget-head">
                <div>
                    <strong>Optical Stop Assistant</strong>
                    <small id="os-widget-mode">Multilingual &amp; Voice Ready</small>
                </div>
                <div class="os-widget-head-actions">
                    <button type="button" id="os-widget-new" class="os-widget-expand" title="Start a new chat">+ New</button>
                    <a href="<?= site_url('chatbot') ?>" class="os-widget-expand" title="View full chat & saved history">History</a>
                    <label for="os-chatbot-toggle" class="os-widget-close" aria-label="Close Optical Assistant">&times;</label>
                </div>
            </div>

            <div class="os-widget-langbar">
                <select id="os-widget-lang" class="os-widget-lang-select" aria-label="Select voice and response language">
                    <option value="en-IN">English / Auto</option>
                    <option value="hi-IN">हिन्दी (Hindi)</option>
                    <option value="mr-IN">मराठी (Marathi)</option>
                    <option value="ta-IN">தமிழ் (Tamil)</option>
                    <option value="bn-IN">বাংলা (Bengali)</option>
                    <option value="es-ES">Español</option>
                    <option value="fr-FR">Français</option>
                    <option value="de-DE">Deutsch</option>
                    <option value="ar-SA">العربية</option>
                    <option value="ja-JP">日本語</option>
                </select>
                <button type="button" id="os-widget-speak" class="os-widget-tool-btn" title="Read last reply aloud">🔊</button>
            </div>

            <div id="os-widget-messages" class="os-widget-messages" aria-live="polite">
                <div class="os-widget-msg os-widget-msg-assistant">
                    <strong>Optical Assistant</strong>
                    <p>Welcome to Optical Stop! Ask anything by text or voice (🎙️) in any language — history saves automatically.</p>
                </div>
            </div>

            <div class="os-widget-chips">
                <button type="button" class="os-widget-chip" data-os-quick-ask="Show me titanium frames">Titanium frames</button>
                <button type="button" class="os-widget-chip" data-os-quick-ask="Show best sellers">Best sellers</button>
                <button type="button" class="os-widget-chip" data-os-quick-ask="Which frames fit an oval face?">Face fit guide</button>
                <button type="button" class="os-widget-chip" data-os-quick-ask="What are your active offers?">Offers</button>
            </div>

            <form id="os-widget-form" action="<?= site_url('chatbot/ask') ?>" method="post" class="os-widget-form">
                <?= csrf_field() ?>
                <input type="hidden" id="os-widget-lang-hidden" name="language" value="en-IN">
                <button type="button" id="os-widget-mic" class="os-widget-mic-btn" title="Voice to Text (Any Language)" aria-label="Speak your question">🎙️</button>
                <input type="text" id="os-widget-input" name="message" class="os-widget-input" placeholder="Ask or tap 🎙️ to speak..." required autocomplete="off">
                <button type="submit" class="os-btn os-btn-primary os-btn-sm">Send</button>
            </form>
            <div id="os-widget-voice-status" class="os-widget-voice-status" hidden></div>
        </div>

        <label for="os-chatbot-toggle" class="os-chatbot-pill" role="button" tabindex="0">
            <span class="os-dot-standby" aria-hidden="true"></span>
            <span>Optical Assistant &mdash; Ask a Question</span>
        </label>
    </aside>

    <script src="<?= base_url('assets/js/homepage-showcase.js') ?>" defer></script>
    <script src="<?= base_url('assets/js/chatbot-widget.js') ?>" defer></script>

</body>
</html>
