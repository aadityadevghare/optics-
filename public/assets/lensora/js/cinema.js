/**
 * LENSORA Cinema Motion Controller
 * Drives:
 *  - Hero cinema timeline progress bar & Play/Pause (supports native <video> + Ken Burns)
 *  - Ambient specular bokeh particles on #heroMotionCanvas
 *  - #Trending at LENSORA autoplaying Watch & Shop reel cards + Lightbox modal
 *  - Subtle scroll-linked parallax on [data-parallax] elements
 */
(function (L) {
    'use strict';

    const prefersReduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    /* ------------------------------------------------------------------
       1. Hero Cinema Controller (Progress Bar + Play/Pause + Videos)
       ------------------------------------------------------------------ */
    function initHeroCinema() {
        const heroSection = document.querySelector('.lk-hero');
        const carouselEl  = document.getElementById('heroCarousel');
        const fillEl      = document.getElementById('heroProgressFill');
        const toggleBtn   = document.getElementById('heroCinemaToggle');
        if (!heroSection || !carouselEl) return;

        const DURATION = 6000;
        let paused = false;
        let elapsed = 0;
        let lastTs = performance.now();

        const bsCarousel = bootstrap.Carousel.getOrCreateInstance(carouselEl, {
            interval: false, // Driven manually by our smooth progress timeline
            ride: false,
            wrap: true
        });

        function syncVideos() {
            carouselEl.querySelectorAll('video').forEach(v => {
                const isActive = v.closest('.carousel-item')?.classList.contains('active');
                if (isActive && !paused) {
                    v.play().catch(() => {});
                } else {
                    v.pause();
                }
            });
        }

        function setPaused(next) {
            paused = next;
            heroSection.classList.toggle('is-paused', paused);
            if (toggleBtn) {
                toggleBtn.innerHTML = paused
                    ? '<span class="lk-live-dot"></span><i class="bi bi-play-fill"></i> Play'
                    : '<span class="lk-live-dot"></span><i class="bi bi-pause-fill"></i> Cinema';
            }
            syncVideos();
        }

        toggleBtn?.addEventListener('click', () => setPaused(!paused));

        const counterEl = document.getElementById('heroSlideCounter');
        const totalSlides = carouselEl.querySelectorAll('.carousel-item').length;

        carouselEl.addEventListener('slid.bs.carousel', (e) => {
            elapsed = 0;
            if (fillEl) fillEl.style.width = '0%';
            syncVideos();
            if (counterEl && typeof e.to === 'number') {
                counterEl.textContent = `${String(e.to + 1).padStart(2, '0')} / ${String(totalSlides).padStart(2, '0')}`;
            }
        });

        function tick(now) {
            const dt = now - lastTs;
            lastTs = now;
            if (!paused && !document.hidden) {
                elapsed += dt;
                if (fillEl) {
                    fillEl.style.width = Math.min(100, (elapsed / DURATION) * 100) + '%';
                }
                if (elapsed >= DURATION) {
                    elapsed = 0;
                    bsCarousel.next();
                }
            }
            requestAnimationFrame(tick);
        }

        syncVideos();
        if (!prefersReduced) requestAnimationFrame(tick);
    }

    /* ------------------------------------------------------------------
       2. Subtle Ambient Optical Bokeh Canvas over Hero
       ------------------------------------------------------------------ */
    function initHeroBokeh() {
        const canvas = document.getElementById('heroMotionCanvas');
        if (!canvas || prefersReduced) return;
        const ctx = canvas.getContext('2d');
        if (!ctx) return;

        let w = 0, h = 0;
        const dots = Array.from({ length: 28 }, (_, i) => ({
            x: Math.random(),
            y: Math.random(),
            r: 1.4 + Math.random() * 4.2,
            vx: (Math.random() - 0.5) * 0.00022,
            vy: -0.00018 - Math.random() * 0.00028,
            alpha: 0.08 + Math.random() * 0.24,
            hue: i % 3 === 0 ? '17, 218, 172' : '255, 255, 255'
        }));

        function resize() {
            const rect = canvas.parentElement.getBoundingClientRect();
            w = canvas.width = Math.max(1, rect.width);
            h = canvas.height = Math.max(1, rect.height);
        }
        resize();
        window.addEventListener('resize', resize, { passive: true });

        function render() {
            ctx.clearRect(0, 0, w, h);
            if (!document.querySelector('.lk-hero')?.classList.contains('is-paused')) {
                dots.forEach(d => {
                    d.x += d.vx;
                    d.y += d.vy;
                    if (d.y < -0.05) { d.y = 1.05; d.x = Math.random(); }
                    if (d.x < -0.05) d.x = 1.05;
                    if (d.x > 1.05)  d.x = -0.05;
                    ctx.beginPath();
                    ctx.arc(d.x * w, d.y * h, d.r, 0, Math.PI * 2);
                    ctx.fillStyle = `rgba(${d.hue}, ${d.alpha})`;
                    ctx.fill();
                });
            }
            requestAnimationFrame(render);
        }
        requestAnimationFrame(render);
    }

    /* ------------------------------------------------------------------
       3. #Trending at LENSORA — Live Autoplaying Reel Cards + Lightbox
       ------------------------------------------------------------------ */
    function initTrendingReels() {
        const cards = document.querySelectorAll('[data-reel-card]');
        if (!cards.length) return;

        const lightboxEl = document.getElementById('reelLightboxModal');
        const lbTitle    = document.getElementById('reelLbTitle');
        const lbTag      = document.getElementById('reelLbTag');
        const lbDesc     = document.getElementById('reelLbDesc');
        const lbPrice    = document.getElementById('reelLbPrice');
        const lbCta      = document.getElementById('reelLbCta');
        const lbStage    = document.getElementById('reelLbStage');
        let lbTimer      = null;

        cards.forEach((card, cardIdx) => {
            const frames = card.querySelectorAll('.lk-reel-frame');
            const segs   = card.querySelectorAll('.lk-reel-seg');
            const toggle = card.querySelector('[data-reel-toggle]');
            const video  = card.querySelector('video');
            let idx = 0;
            let paused = false;

            function showFrame(nextIdx) {
                idx = nextIdx % frames.length;
                frames.forEach((f, i) => {
                    f.classList.remove('active');
                    if (i === idx) {
                        void f.offsetWidth; // restart Ken Burns smoothly
                        f.classList.add('active');
                    }
                });
                segs.forEach((s, i) => {
                    s.classList.remove('active', 'done');
                    if (i < idx) s.classList.add('done');
                    if (i === idx) {
                        void s.offsetWidth;
                        s.classList.add('active');
                    }
                });
            }

            if (frames.length > 1 && !prefersReduced && !video) {
                // Stagger start times so all 4 reels move dynamically at different beats
                setTimeout(() => {
                    setInterval(() => {
                        if (!paused && !document.hidden) showFrame(idx + 1);
                    }, 4200);
                }, cardIdx * 950);
            }

            toggle?.addEventListener('click', (e) => {
                e.preventDefault();
                e.stopPropagation();
                paused = !paused;
                card.classList.toggle('is-paused', paused);
                toggle.innerHTML = paused ? '<i class="bi bi-play-fill"></i>' : '<i class="bi bi-pause-fill"></i>';
                if (video) {
                    paused ? video.pause() : video.play().catch(() => {});
                }
            });

            // Open Watch & Shop Lightbox when clicking reel body
            card.addEventListener('click', (e) => {
                if (e.target.closest('[data-reel-toggle]')) return;
                if (!lightboxEl || !lbStage) return;

                if (lbTimer) { clearInterval(lbTimer); lbTimer = null; }
                const srcs = Array.from(frames).map(f => f.getAttribute('src'));

                if (lbTitle) lbTitle.textContent = card.dataset.reelTitle || 'Featured Look';
                if (lbTag)   lbTag.textContent   = card.dataset.reelBadge || 'LIVE REEL';
                if (lbDesc)  lbDesc.textContent  = card.dataset.reelDesc || '';
                if (lbPrice) lbPrice.textContent = card.dataset.reelPrice || '';
                if (lbCta)   lbCta.setAttribute('href', L.url(card.dataset.reelUrl || 'shop'));

                if (video) {
                    lbStage.innerHTML = `<video src="${video.getAttribute('src')}" autoplay muted loop playsinline controls></video>`;
                } else if (srcs.length) {
                    lbStage.innerHTML = srcs.map((s, i) =>
                        `<img src="${s}" class="lk-reel-frame ${i % 2 ? 'alt-pan' : ''} ${i === 0 ? 'active' : ''}" alt="">`
                    ).join('');
                    let lbIdx = 0;
                    const lbImgs = lbStage.querySelectorAll('img');
                    if (lbImgs.length > 1) {
                        lbTimer = setInterval(() => {
                            lbIdx = (lbIdx + 1) % lbImgs.length;
                            lbImgs.forEach((im, i) => {
                                im.classList.remove('active');
                                if (i === lbIdx) { void im.offsetWidth; im.classList.add('active'); }
                            });
                        }, 3600);
                    }
                }

                bootstrap.Modal.getOrCreateInstance(lightboxEl).show();
            });
        });

        lightboxEl?.addEventListener('hidden.bs.modal', () => {
            if (lbTimer) { clearInterval(lbTimer); lbTimer = null; }
            if (lbStage) lbStage.innerHTML = '';
        });
    }

    /* ------------------------------------------------------------------
       4. Subtle Scroll-Linked Parallax Depth
       ------------------------------------------------------------------ */
    function initParallax() {
        const els = document.querySelectorAll('[data-parallax]');
        if (!els.length || prefersReduced) return;

        let ticking = false;
        function update() {
            const vh = window.innerHeight;
            els.forEach(el => {
                const r = el.getBoundingClientRect();
                if (r.bottom < 0 || r.top > vh) return;
                const speed = parseFloat(el.dataset.parallax) || 0.08;
                const offset = ((r.top + r.height / 2) - vh / 2) * speed;
                el.style.transform = `translate3d(0, ${offset.toFixed(1)}px, 0) scale(1.06)`;
            });
            ticking = false;
        }
        window.addEventListener('scroll', () => {
            if (!ticking) {
                requestAnimationFrame(update);
                ticking = true;
            }
        }, { passive: true });
        update();
    }

    /* ------------------------------------------------------------------
       5. Horizontal Campaign Track Arrows + Coupon Copy-to-Clipboard
       ------------------------------------------------------------------ */
    function initTrackControls() {
        document.querySelectorAll('[data-track-prev], [data-track-next]').forEach(btn => {
            btn.addEventListener('click', () => {
                const targetId = btn.dataset.trackPrev || btn.dataset.trackNext;
                const track = document.getElementById(targetId);
                if (!track) return;
                const dir = btn.hasAttribute('data-track-next') ? 1 : -1;
                const step = Math.max(280, Math.round(track.clientWidth * 0.72));
                track.scrollBy({ left: dir * step, behavior: 'smooth' });
            });
        });

        document.querySelectorAll('[data-copy-code]').forEach(chip => {
            chip.addEventListener('click', async () => {
                const code = chip.dataset.copyCode;
                try {
                    await navigator.clipboard.writeText(code);
                    L.toast(`Promo code ${code} copied!`, 'success', 'bi-tag-fill text-info');
                } catch {
                    L.toast(`Use code: ${code} at checkout`, 'default', 'bi-tag-fill');
                }
            });
        });
    }

    document.addEventListener('DOMContentLoaded', () => {
        initHeroCinema();
        initHeroBokeh();
        initTrendingReels();
        initParallax();
        initTrackControls();
    });
})(window.LENSORA);
