/**
 * Storefront UI Runtime (Sticky Header, Scroll Reveals, Instant Quick View, Home Tabs, Swatches)
 */
window.LENSORA = window.LENSORA || {};

(function (L) {
    'use strict';

    L.baseUrl = (document.querySelector('meta[name="base-url"]')?.content || '').replace(/\/$/, '');
    L.csrfName = document.querySelector('meta[name="csrf-name"]')?.content || 'csrf_test_name';
    L.csrfHash = document.querySelector('meta[name="csrf-hash"]')?.content || '';

    L.url = (path) => `${L.baseUrl}/${String(path || '').replace(/^\/+/, '')}`;

    L.escapeHtml = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
    }[c]));

    L.formatINR = (num) => '₹' + Number(num || 0).toLocaleString('en-IN', { maximumFractionDigits: 0 });

    L.toast = (message, type = 'default', icon = null) => {
        let container = document.getElementById('lensToastContainer');
        if (!container) {
            container = document.createElement('div');
            container.id = 'lensToastContainer';
            container.className = 'lens-toast-container';
            document.body.appendChild(container);
        }
        const el = document.createElement('div');
        el.className = `lens-toast ${type === 'success' ? 'toast-success' : type === 'error' ? 'toast-error' : ''}`;
        const ic = icon || (type === 'success' ? 'bi-check-circle-fill text-info' : type === 'error' ? 'bi-exclamation-circle-fill' : 'bi-info-circle-fill');
        el.innerHTML = `<i class="bi ${ic}"></i><span>${L.escapeHtml(message)}</span>`;
        container.appendChild(el);
        setTimeout(() => {
            el.classList.add('toast-out');
            setTimeout(() => el.remove(), 260);
        }, 3100);
    };

    function initStickyHeader() {
        const header = document.querySelector('.site-header');
        if (!header) return;
        const onScroll = () => header.classList.toggle('scrolled', window.scrollY > 12);
        window.addEventListener('scroll', onScroll, { passive: true });
        onScroll();
    }

    function initScrollReveals() {
        const els = document.querySelectorAll('.reveal');
        if (!els.length) return;
        if (!('IntersectionObserver' in window)) {
            els.forEach(e => e.classList.add('is-visible'));
            return;
        }
        document.documentElement.classList.add('lk-anim-ready');
        const obs = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-visible');
                    obs.unobserve(entry.target);
                }
            });
        }, { threshold: 0.05, rootMargin: '0px 0px 80px 0px' });
        els.forEach(e => obs.observe(e));
        setTimeout(() => {
            els.forEach(e => e.classList.add('is-visible'));
        }, 1200);
    }

    function initQuickView() {
        const modalEl = document.getElementById('quickViewModal');
        const bodyEl = document.getElementById('quickViewModalBody');
        if (!modalEl || !bodyEl || typeof bootstrap === 'undefined') return;

        document.addEventListener('click', (e) => {
            const btn = e.target.closest('[data-quick-view]');
            if (!btn) return;
            e.preventDefault();
            e.stopPropagation();

            const p = {
                id: btn.dataset.quickView,
                name: btn.dataset.qvName || 'Optical Frame',
                brand: btn.dataset.qvBrand || 'OPTICAL STOP',
                slug: btn.dataset.qvSlug || '',
                image: btn.dataset.qvImg || '',
                shape: btn.dataset.qvShape || 'Classic',
                material: btn.dataset.qvMaterial || 'Acetate',
                size: btn.dataset.qvSize || 'Medium',
                desc: btn.dataset.qvDesc || '',
                sale: Number(btn.dataset.qvSale || 0),
                mrp: Number(btn.dataset.qvMrp || 0),
                discount: parseInt(btn.dataset.qvDiscount || '0', 10),
                cartUrl: btn.dataset.qvCartUrl || '#',
                isCustomer: btn.dataset.qvCustomer === '1',
            };

            const discountBadge = p.discount > 0 ? `<span class="prod-badge prod-badge-discount ms-2">${p.discount}% OFF</span>` : '';
            const mrpHtml = p.mrp > p.sale ? `<span class="text-muted text-decoration-line-through">${L.formatINR(p.mrp)}</span>` : '';
            const actionHtml = p.isCustomer
                ? `<form action="${L.escapeHtml(p.cartUrl)}" method="post" class="flex-grow-1 d-flex m-0">
                       <input type="hidden" name="${L.escapeHtml(L.csrfName)}" value="${L.escapeHtml(L.csrfHash)}">
                       <input type="hidden" name="product_id" value="${L.escapeHtml(p.id)}">
                       <input type="hidden" name="quantity" value="1">
                       <input type="hidden" name="lens_option" value="frame_only">
                       <button type="submit" class="btn-lens-primary w-100"><i class="bi bi-bag-plus"></i> Add to Bag</button>
                   </form>`
                : `<a href="${L.url('product/' + p.slug)}" class="btn-lens-primary flex-grow-1 justify-content-center"><i class="bi bi-camera"></i> Try On &amp; View</a>`;

            bodyEl.innerHTML = `
                <div class="row g-4 align-items-center p-2">
                    <div class="col-md-6">
                        <div class="rounded-4 overflow-hidden bg-light border">
                            <img src="${L.escapeHtml(p.image)}" alt="${L.escapeHtml(p.name)}" class="w-100" style="aspect-ratio:4/3;object-fit:cover;">
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="product-brand-line">${L.escapeHtml(p.brand)}</div>
                        <h3 class="h4 fw-bold mb-2">${L.escapeHtml(p.name)}</h3>
                        <div class="d-flex align-items-center gap-2 mb-3">
                            <span class="badge bg-warning text-dark"><i class="bi bi-star-fill me-1"></i>4.9</span>
                            <span class="small text-muted">${L.escapeHtml(p.shape)} · ${L.escapeHtml(p.material)} · ${L.escapeHtml(p.size)}</span>
                        </div>
                        <div class="d-flex align-items-baseline gap-2 mb-3">
                            <span class="h3 fw-extrabold mb-0" style="color:var(--brand-navy)">${L.formatINR(p.sale)}</span>
                            ${mrpHtml}
                            ${discountBadge}
                        </div>
                        <p class="text-muted small mb-4">${L.escapeHtml(p.desc)}</p>
                        <div class="d-flex flex-wrap gap-2">
                            ${actionHtml}
                            <a href="${L.url('product/' + p.slug)}" class="btn-lens-outline">Full Details</a>
                        </div>
                    </div>
                </div>
            `;

            bootstrap.Modal.getOrCreateInstance(modalEl).show();
        });
    }

    function initHomeTabs() {
        const tabs = document.querySelectorAll('[data-home-tab]');
        const panes = document.querySelectorAll('[data-home-pane]');
        if (!tabs.length || !panes.length) return;

        tabs.forEach(btn => {
            btn.addEventListener('click', () => {
                const target = btn.dataset.homeTab;
                tabs.forEach(t => t.classList.remove('active'));
                btn.classList.add('active');
                panes.forEach(pane => {
                    pane.classList.toggle('d-none', pane.dataset.homePane !== target);
                });
            });
        });
    }

    function initSwatches() {
        document.addEventListener('click', (e) => {
            const dot = e.target.closest('.swatch-dot[data-swatch-img]');
            if (!dot) return;
            e.preventDefault();
            e.stopPropagation();
            const card = dot.closest('.product-card');
            if (!card) return;
            card.querySelectorAll('.swatch-dot').forEach(d => d.classList.remove('active'));
            dot.classList.add('active');
            const img = card.querySelector('.product-card-media img');
            if (img && dot.dataset.swatchImg) img.src = dot.dataset.swatchImg;
        });
    }

    document.addEventListener('DOMContentLoaded', () => {
        initStickyHeader();
        initScrollReveals();
        initQuickView();
        initHomeTabs();
        initSwatches();
    });
})(window.LENSORA);