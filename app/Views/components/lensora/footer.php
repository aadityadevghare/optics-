<?php $store = $storeConfig ?? config('Store'); ?>
<footer class="site-footer">
    <div class="container-xl-custom">
        <div class="row g-4 g-lg-5">
            <div class="col-lg-4">
                <div class="d-flex align-items-center gap-2 mb-3">
                    <svg width="42" height="24" viewBox="0 0 64 32" fill="none">
                        <circle cx="17" cy="16" r="11" stroke="#FFFFFF" stroke-width="4.2"/>
                        <circle cx="47" cy="16" r="11" stroke="#11DAAC" stroke-width="4.2"/>
                        <path d="M27.5 13 C30 9.5, 34 9.5, 36.5 13" stroke="#FFFFFF" stroke-width="3.6" stroke-linecap="round"/>
                    </svg>
                    <span class="fw-extrabold fs-4 text-white" style="letter-spacing:0.06em"><?= esc($store->brandName) ?></span>
                </div>
                <p class="small mb-4" style="max-width:340px;color:rgba(255,255,255,0.72)">
                    Precision optical craftsmanship meets modern architectural design. Every pair is backed by German-grade lens coatings, <?= (int) $store->returnDays ?>-day hassle-free returns, and a <?= esc($store->warrantyText) ?>.
                </p>
                <div class="footer-social d-flex gap-2">
                    <a href="<?= site_url('contact') ?>" aria-label="Instagram"><i class="bi bi-instagram"></i></a>
                    <a href="<?= site_url('contact') ?>" aria-label="Facebook"><i class="bi bi-facebook"></i></a>
                    <a href="<?= site_url('contact') ?>" aria-label="YouTube"><i class="bi bi-youtube"></i></a>
                    <a href="<?= site_url('contact') ?>" aria-label="LinkedIn"><i class="bi bi-linkedin"></i></a>
                </div>
            </div>

            <div class="col-6 col-md-3 col-lg-2">
                <h6 class="footer-heading">Shop</h6>
                <ul class="footer-links">
                    <li><a href="<?= site_url('shop?category=spectacles') ?>">Eyeglasses</a></li>
                    <li><a href="<?= site_url('shop?category=sunglasses') ?>">Sunglasses</a></li>
                    <li><a href="<?= site_url('shop?category=spectacles&material=Titanium') ?>">Computer &amp; Titanium</a></li>
                    <li><a href="<?= site_url('shop?gender=kids') ?>">Kids Eyewear</a></li>
                    <li><a href="<?= site_url('shop?category=contact-lenses') ?>">Contact Lenses</a></li>
                    <li><a href="<?= site_url('compare') ?>">Frame Comparison</a></li>
                </ul>
            </div>

            <div class="col-6 col-md-3 col-lg-2">
                <h6 class="footer-heading">Services</h6>
                <ul class="footer-links">
                    <li><a href="<?= site_url('stores') ?>">Find a Store</a></li>
                    <li><a href="<?= site_url('stores#book-appointment') ?>">Free Eye Test</a></li>
                    <li><a href="<?= site_url('customer/style-dna') ?>">Personal Style DNA</a></li>
                    <li><a href="<?= site_url('customer/frame-voting') ?>">Family Frame Voting</a></li>
                    <li><a href="<?= site_url('customer/prescriptions') ?>">Upload Prescription</a></li>
                </ul>
            </div>

            <div class="col-6 col-md-3 col-lg-2">
                <h6 class="footer-heading">Company</h6>
                <ul class="footer-links">
                    <li><a href="<?= site_url('about') ?>">About Us</a></li>
                    <li><a href="<?= site_url('chatbot') ?>">Optical Assistant</a></li>
                    <li><a href="<?= site_url('contact') ?>">Contact Support</a></li>
                    <li><a href="<?= site_url('system-health') ?>">System Status</a></li>
                </ul>
            </div>

            <div class="col-6 col-md-3 col-lg-2">
                <h6 class="footer-heading">Portals</h6>
                <ul class="footer-links">
                    <li><a href="<?= site_url('login') ?>">Sign In</a></li>
                    <li><a href="<?= site_url('register') ?>">Create Account</a></li>
                    <li><a href="<?= site_url('customer/orders') ?>">Track Order</a></li>
                    <li><a href="<?= site_url('customer/dashboard') ?>">Customer Portal</a></li>
                </ul>
                <div class="mt-3 small" style="color:rgba(255,255,255,0.62)">
                    <i class="bi bi-telephone me-1 text-info"></i> <?= esc($store->phone) ?><br>
                    <i class="bi bi-envelope me-1 text-info"></i> <?= esc($store->email) ?>
                </div>
            </div>
        </div>

        <div class="footer-bottom d-flex flex-column flex-md-row justify-content-between align-items-center gap-2">
            <div>&copy; <?= date('Y') ?> <?= esc($store->legalName) ?> All rights reserved.</div>
            <div class="d-flex align-items-center gap-3">
                <span><i class="bi bi-shield-check text-info me-1"></i>100% Authentic Optics</span>
                <span><i class="bi bi-arrow-repeat text-info me-1"></i><?= (int) $store->returnDays ?>-Day Easy Returns</span>
                <span><i class="bi bi-award text-info me-1"></i><?= esc($store->warrantyText) ?></span>
            </div>
        </div>
    </div>
</footer>