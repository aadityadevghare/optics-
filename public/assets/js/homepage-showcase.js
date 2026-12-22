/**
 * FILE: homepage-showcase.js
 *
 * PURPOSE:
 * Lightweight progressive enhancement for Optical Stop's homepage interactive
 * movables: top scroll-progress hairline, auto-gliding hero banner controls
 * (with pause on hover), mouse grab-and-glide horizontal sliders + prev/next
 * arrows, and gentle scroll-reveal transitions.
 * All features remain 100% functional via pure HTML/CSS fallbacks without JS.
 *
 * LOCATION:
 * public/assets/js/
 */
(function () {
    "use strict";

    // 1. Top Kinetic Scroll Progress Hairline
    var progressBar = document.getElementById("os-scroll-progress");
    if (progressBar) {
        var updateProgress = function () {
            var doc = document.documentElement;
            var maxScroll = (doc.scrollHeight - window.innerHeight) || 1;
            var pct = Math.min(100, Math.max(0, (window.scrollY / maxScroll) * 100));
            progressBar.style.width = pct.toFixed(1) + "%";
        };
        window.addEventListener("scroll", updateProgress, { passive: true });
        updateProgress();
    }

    // 2. Hero Banner Carousel Auto-Glide + Arrow Controls
    var heroRadios = document.querySelectorAll('input[name="os_hero_slide"]');
    var heroWrap = document.querySelector(".os-hero-carousel");
    var heroPrev = document.getElementById("os-hero-prev");
    var heroNext = document.getElementById("os-hero-next");
    var heroPaused = false;

    function getActiveHeroIdx() {
        for (var i = 0; i < heroRadios.length; i++) {
            if (heroRadios[i].checked) return i;
        }
        return 0;
    }

    function setHeroSlide(idx) {
        if (!heroRadios.length) return;
        var next = (idx + heroRadios.length) % heroRadios.length;
        heroRadios[next].checked = true;
    }

    if (heroRadios.length > 1) {
        if (heroPrev) {
            heroPrev.addEventListener("click", function () {
                setHeroSlide(getActiveHeroIdx() - 1);
            });
        }
        if (heroNext) {
            heroNext.addEventListener("click", function () {
                setHeroSlide(getActiveHeroIdx() + 1);
            });
        }
        if (heroWrap) {
            heroWrap.addEventListener("mouseenter", function () { heroPaused = true; });
            heroWrap.addEventListener("mouseleave", function () { heroPaused = false; });
            heroWrap.addEventListener("focusin", function () { heroPaused = true; });
            heroWrap.addEventListener("focusout", function () { heroPaused = false; });
        }

        var reducedMotion = window.matchMedia && window.matchMedia("(prefers-reduced-motion: reduce)").matches;
        if (!reducedMotion) {
            setInterval(function () {
                if (!heroPaused && !document.hidden) {
                    setHeroSlide(getActiveHeroIdx() + 1);
                }
            }, 6200);
        }
    }

    // 2b. Celebrity Campaign Reel Auto-Advance (Pauses on hover)
    var reelRadios = document.querySelectorAll('input[name="os_celeb_reel"]');
    var reelBox = document.querySelector(".os-reel-viewport");
    var reelPaused = false;
    if (reelRadios.length > 1) {
        if (reelBox) {
            reelBox.addEventListener("mouseenter", function () { reelPaused = true; });
            reelBox.addEventListener("mouseleave", function () { reelPaused = false; });
        }
        var rm = window.matchMedia && window.matchMedia("(prefers-reduced-motion: reduce)").matches;
        if (!rm) {
            setInterval(function () {
                if (reelPaused || document.hidden) return;
                var cur = 0;
                for (var i = 0; i < reelRadios.length; i++) {
                    if (reelRadios[i].checked) { cur = i; break; }
                }
                reelRadios[(cur + 1) % reelRadios.length].checked = true;
            }, 7000);
        }
    }

    // 3. Horizontal Product Carousels & Story Rail: Prev/Next Arrows + Mouse Grab-to-Scroll
    function enableDragScroll(track) {
        var down = false;
        var moved = false;
        var startX = 0;
        var origScroll = 0;

        track.addEventListener("mousedown", function (e) {
            if (e.button !== 0) return;
            down = true;
            moved = false;
            startX = e.pageX - track.offsetLeft;
            origScroll = track.scrollLeft;
            track.classList.add("is-grabbing");
        });

        window.addEventListener("mousemove", function (e) {
            if (!down) return;
            var x = e.pageX - track.offsetLeft;
            var delta = x - startX;
            if (Math.abs(delta) > 5) moved = true;
            track.scrollLeft = origScroll - delta * 1.15;
        });

        window.addEventListener("mouseup", function () {
            if (!down) return;
            down = false;
            track.classList.remove("is-grabbing");
            if (moved) {
                var blockClick = function (ev) {
                    ev.preventDefault();
                    ev.stopPropagation();
                };
                track.addEventListener("click", blockClick, true);
                setTimeout(function () { track.removeEventListener("click", blockClick, true); }, 60);
            }
        });
    }

    var carousels = document.querySelectorAll("[data-os-carousel]");
    for (var c = 0; c < carousels.length; c++) {
        (function (wrap) {
            var track = wrap.querySelector(".os-carousel-track");
            var prevBtn = wrap.querySelector("[data-os-scroll='prev']");
            var nextBtn = wrap.querySelector("[data-os-scroll='next']");
            if (!track) return;

            enableDragScroll(track);

            function scrollStep(dir) {
                var card = track.querySelector(".os-product-card, .os-brand-card");
                var step = card ? (card.offsetWidth + 20) * 2 : 520;
                track.scrollBy({ left: dir * step, behavior: "smooth" });
            }

            if (prevBtn) prevBtn.addEventListener("click", function () { scrollStep(-1); });
            if (nextBtn) nextBtn.addEventListener("click", function () { scrollStep(1); });
        })(carousels[c]);
    }

    var storyRail = document.querySelector(".os-story-rail");
    if (storyRail) {
        enableDragScroll(storyRail);
    }

    // 4. Subtle Intersection Reveal for Storefront Sections
    var revealEls = document.querySelectorAll(".os-reveal");
    if (revealEls.length && "IntersectionObserver" in window) {
        var obs = new IntersectionObserver(function (entries) {
            for (var e = 0; e < entries.length; e++) {
                if (entries[e].isIntersecting) {
                    entries[e].target.classList.add("is-visible");
                    obs.unobserve(entries[e].target);
                }
            }
        }, { threshold: 0.08 });

        for (var r = 0; r < revealEls.length; r++) {
            obs.observe(revealEls[r]);
        }
    } else {
        for (var f = 0; f < revealEls.length; f++) {
            revealEls[f].classList.add("is-visible");
        }
    }
})();
