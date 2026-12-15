/* assets/js/motion.js  (M3)
   Animations + the "add to cart" button for the home page, catalogue, shops, header and footer.
   Pairs with assets/css/motion.css. Plain JavaScript, no libraries.

   What lives here:
     1. toast()              little pop-up messages
     2. add to cart          any <form data-cart-form> is sent with fetch() (no page reload),
                             the button animates, the item flies to the cart, the badge updates
     3. quantity stepper     the - / + buttons on the product page
     4. click ripple         on buttons, category tiles and page links
     5. scroll reveal        cards and sections fade up as they come into view
     6. count-up numbers     the numbers in the home page stats strip
     7. small extras         navbar shadow, hero parallax, back-to-top, page fade on navigation
*/
(() => {
    'use strict';

    const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const $  = (sel, root = document) => root.querySelector(sel);
    const $$ = (sel, root = document) => Array.from(root.querySelectorAll(sel));
    const wait = ms => new Promise(resolve => setTimeout(resolve, ms));

    // ------------------------------------------------------------------ 1. Toasts
    function toast(message, { type = 'success', link = null, linkText = 'View cart' } = {}) {
        const stack = $('#toast-stack');
        if (!stack) return;
        const el = document.createElement('div');
        el.className = 'sr-toast' + (type === 'error' ? ' error' : '');
        const icon = document.createElement('span');
        icon.className = 't-icon';
        icon.setAttribute('aria-hidden', 'true');
        icon.textContent = type === 'error' ? '!' : '✓';
        const text = document.createElement('span');
        text.className = 't-text';
        text.textContent = message;              // textContent, so nothing from the server can inject HTML
        el.append(icon, text);
        if (link) {
            const a = document.createElement('a');
            a.href = link;
            a.textContent = linkText;
            el.append(a);
        }
        stack.append(el);
        while (stack.children.length > 3) stack.firstElementChild.remove();   // never pile up
        const close = () => {
            if (!el.isConnected) return;
            el.classList.add('out');
            setTimeout(() => el.remove(), 300);
        };
        el.addEventListener('click', e => { if (!e.target.closest('a')) close(); });
        setTimeout(close, 4500);
    }

    // ------------------------------------------------------------------ 2. Add to cart
    const cartLink = () => {
        const link = $('[data-cart-link]');
        return link && link.offsetParent !== null ? link : ($('.navbar-toggler') || link);
    };

    function setBadge(count) {
        $$('[data-cart-badge]').forEach(badge => {
            badge.textContent = count;
            badge.hidden = count <= 0;
            badge.setAttribute('aria-label', count + (count === 1 ? ' item' : ' items') + ' in cart');
            if (!reduce) {
                badge.classList.remove('bump');
                void badge.offsetWidth;          // restart the animation
                badge.classList.add('bump');
            }
        });
        const link = $('[data-cart-link]');
        if (link && !reduce) {
            link.classList.remove('bump');
            void link.offsetWidth;
            link.classList.add('bump');
        }
    }

    // A small picture of the product flies to the cart in a curve.
    function flyToCart(from) {
        const target = cartLink();
        if (reduce || !from || !target || !target.getBoundingClientRect || !from.animate) return;
        const a = from.getBoundingClientRect();
        const b = target.getBoundingClientRect();
        if (!a.width || !b.width) return;
        const start = { x: a.left + a.width / 2, y: a.top + a.height / 2 };
        const end   = { x: b.left + b.width / 2, y: b.top + b.height / 2 };
        const dot = document.createElement('div');
        dot.className = 'fly-dot';
        const img = from.querySelector('img');
        if (img && img.currentSrc) {
            const copy = document.createElement('img');
            copy.src = img.currentSrc;
            copy.alt = '';
            dot.append(copy);
        } else {
            dot.textContent = from.querySelector('span')?.textContent.trim() || '🛒';   // the product's emoji
        }
        dot.style.left = start.x + 'px';
        dot.style.top = start.y + 'px';
        document.body.append(dot);
        const dx = end.x - start.x, dy = end.y - start.y;
        const lift = Math.min(160, Math.abs(dy) * 0.35 + 70);     // how high the curve arcs
        const anim = dot.animate([
            { transform: 'translate(0,0) scale(1)', opacity: 1 },
            { transform: `translate(${dx * 0.5}px,${dy * 0.5 - lift}px) scale(.8)`, opacity: 1, offset: 0.55 },
            { transform: `translate(${dx}px,${dy}px) scale(.18)`, opacity: .35 }
        ], { duration: 800, easing: 'cubic-bezier(.45,.05,.55,.95)' });
        anim.onfinish = () => dot.remove();
    }

    // Tiny burst of coloured dots from the button.
    function burst(button) {
        if (reduce || !button.animate) return;
        const r = button.getBoundingClientRect();
        const colours = ['#c27a43', '#214b3b', '#e6c88f', '#8bb08a'];
        for (let i = 0; i < 10; i++) {
            const p = document.createElement('i');
            p.className = 'burst-dot';
            p.style.left = r.left + r.width / 2 + 'px';
            p.style.top = r.top + r.height / 2 + 'px';
            p.style.background = colours[i % colours.length];
            document.body.append(p);
            const angle = (Math.PI * 2 * i) / 10 + Math.random() * 0.5;
            const dist = 38 + Math.random() * 34;
            p.animate([
                { transform: 'translate(0,0) scale(1)', opacity: 1 },
                { transform: `translate(${Math.cos(angle) * dist}px,${Math.sin(angle) * dist}px) scale(0)`, opacity: 0 }
            ], { duration: 650, easing: 'ease-out' }).onfinish = () => p.remove();
        }
    }

    function buttonState(button, state, label) {
        const text = $('.btn-label', button) || button;
        if (!button.dataset.label) button.dataset.label = text.textContent;
        button.classList.remove('is-loading', 'is-done', 'is-error');
        if (state === 'idle') {
            text.textContent = button.dataset.label;
            button.disabled = false;
            return;
        }
        button.classList.add('is-' + state);
        text.textContent = label;
        button.disabled = state === 'loading';
    }

    document.addEventListener('submit', async event => {
        const form = event.target.closest('form[data-cart-form]');
        if (!form || !window.fetch) return;            // no JS or no fetch: the form posts normally
        event.preventDefault();
        const button = $('button[type="submit"]', form);
        if (!button || button.disabled) return;
        const name = form.dataset.name || 'Item';
        const art = form.closest('.product-card')?.querySelector('.product-art') || $('.detail-art') || button;

        buttonState(button, 'loading', 'Adding…');
        const started = performance.now();
        const body = new FormData(form);
        body.set('ajax', '1');
        let data = null;
        try {
            // getAttribute, because the form has an input named "action", which hides form.action
            const response = await fetch(form.getAttribute('action'), {
                method: 'POST', body, credentials: 'same-origin', headers: { Accept: 'application/json' }
            });
            data = await response.json();
        } catch (error) {
            data = null;
        }
        // A fast server would hide the spinner instantly, so show it for at least 350ms
        await wait(Math.max(0, 350 - (performance.now() - started)));
        if (data && data.ok) {
            buttonState(button, 'done', 'Added ✓');
            flyToCart(art);
            burst(button);
            setTimeout(() => setBadge(data.count), reduce ? 0 : 620);   // badge pops when the dot lands
            toast(name + ' is in your cart.', { link: data.cartUrl });
            await wait(1700);
            buttonState(button, 'idle');
        } else {
            buttonState(button, 'error', 'Try again');
            toast((data && data.message) || 'Could not reach the shop. Check your connection and try again.', { type: 'error' });
            await wait(1600);
            buttonState(button, 'idle');
        }
    });

    // ------------------------------------------------------------------ 3. Quantity stepper
    document.addEventListener('click', event => {
        const step = event.target.closest('.qty-btn[data-step]');
        if (!step) return;
        const input = $('input', step.closest('.qty-stepper'));
        const min = Number(input.min) || 1;
        const max = Number(input.max) || 99;
        const next = Math.min(max, Math.max(min, (Number(input.value) || min) + Number(step.dataset.step)));
        input.value = next;
        input.classList.remove('pop');
        void input.offsetWidth;
        input.classList.add('pop');
        syncStepper(input);
    });
    function syncStepper(input) {
        const box = input.closest('.qty-stepper');
        if (!box) return;
        const v = Number(input.value) || 1;
        $('[data-step="-1"]', box).disabled = v <= (Number(input.min) || 1);
        $('[data-step="1"]', box).disabled = v >= (Number(input.max) || 99);
    }
    $$('.qty-stepper input').forEach(input => {
        syncStepper(input);
        input.addEventListener('input', () => syncStepper(input));
    });

    // ------------------------------------------------------------------ 4. Click ripple
    document.addEventListener('pointerdown', event => {
        if (reduce || event.button > 0) return;
        const host = event.target.closest('.btn, .category-tile, .page-link');
        if (!host || host.disabled) return;
        const r = host.getBoundingClientRect();
        const size = Math.max(r.width, r.height) * 2;
        const dot = document.createElement('span');
        dot.className = 'ripple';
        dot.style.cssText = `width:${size}px;height:${size}px;left:${event.clientX - r.left - size / 2}px;top:${event.clientY - r.top - size / 2}px`;
        host.append(dot);
        setTimeout(() => dot.remove(), 700);
    });

    // ------------------------------------------------------------------ 5. Scroll reveal
    const REVEAL = '.section-heading, .category-tile, .product-card, .seller-banner, .stats-strip .stat, ' +
        '.filter-panel, .catalog-heading, .detail-art, .detail-description, .empty-state, ' +
        'main > h1, main > .eyebrow, .site-footer .col-md-6, .site-footer .col-6';
    let revealer = null;
    if (!reduce && 'IntersectionObserver' in window) {
        revealer = new IntersectionObserver(entries => {
            let n = 0;
            entries.filter(e => e.isIntersecting).forEach(entry => {
                const el = entry.target;
                revealer.unobserve(el);
                el.style.setProperty('--d', Math.min(n++, 8) * 70 + 'ms');   // cards in the same row arrive one by one
                requestAnimationFrame(() => el.classList.add('in'));
                const clean = () => {                    // hand control back to hover effects afterwards
                    el.classList.remove('reveal', 'in');
                    el.style.removeProperty('--d');
                };
                el.addEventListener('transitionend', e => { if (e.target === el && e.propertyName === 'opacity') clean(); }, { once: true });
                setTimeout(clean, 1800);
            });
        }, { threshold: 0.12, rootMargin: '0px 0px -40px 0px' });
    }
    function watch(root) {
        if (!revealer) return;
        const list = root.matches?.(REVEAL) ? [root] : [];
        list.push(...$$(REVEAL, root));
        list.forEach(el => {
            if (el.classList.contains('reveal') || el.closest('.hero-section')) return;
            el.classList.add('reveal');
            revealer.observe(el);
        });
    }
    watch(document);
    const results = $('#catalogue-results');            // cards that arrive later through the filter API
    if (results && revealer) {
        new MutationObserver(mutations => mutations.forEach(m => m.addedNodes.forEach(node => {
            if (node.nodeType === 1) watch(node);
        }))).observe(results, { childList: true });
    }

    // ------------------------------------------------------------------ 6. Count-up numbers
    $$('.stat strong').forEach(el => {
        const target = Number(el.textContent.replace(/[^\d]/g, ''));
        if (reduce || !target || !('IntersectionObserver' in window)) return;
        el.textContent = '0';
        new IntersectionObserver((entries, obs) => {
            if (!entries[0].isIntersecting) return;
            obs.disconnect();
            const t0 = performance.now(), dur = 1300;
            const tick = now => {
                const p = Math.min(1, (now - t0) / dur);
                el.textContent = Math.round(target * (1 - Math.pow(1 - p, 3))).toLocaleString();
                if (p < 1) requestAnimationFrame(tick);
            };
            requestAnimationFrame(tick);
        }, { threshold: 0.6 }).observe(el);
    });

    // ------------------------------------------------------------------ 7. Small extras
    const nav = $('.site-nav');
    const toTop = $('.to-top');
    let ticking = false;
    function onScroll() {
        if (ticking) return;
        ticking = true;
        requestAnimationFrame(() => {
            const y = window.scrollY;
            nav?.classList.toggle('is-scrolled', y > 8);
            toTop?.classList.toggle('show', y > 500);
            ticking = false;
        });
    }
    window.addEventListener('scroll', onScroll, { passive: true });
    onScroll();
    toTop?.addEventListener('click', () => window.scrollTo({ top: 0, behavior: reduce ? 'auto' : 'smooth' }));

    // Hero emoji drift a little with the mouse
    const hero = $('.hero-art');
    if (hero && !reduce && window.matchMedia('(pointer: fine)').matches) {
        $$('span', hero).forEach((span, i) => {
            const depth = (i + 1) * 7;
            hero.addEventListener('pointermove', e => {
                const r = hero.getBoundingClientRect();
                span.style.setProperty('--px', ((e.clientX - r.left) / r.width - 0.5) * depth + 'px');
                span.style.setProperty('--py', ((e.clientY - r.top) / r.height - 0.5) * depth + 'px');
            });
        });
        hero.addEventListener('pointerleave', () => $$('span', hero).forEach(s => { s.style.setProperty('--px', '0px'); s.style.setProperty('--py', '0px'); }));
    }

    // Messages left by the server (for example after the guest cart is merged at login)
    $$('[data-flash]').forEach(el => setTimeout(() => toast(el.dataset.flash, { link: el.dataset.flashLink }), 500));

    // Page fades out when you click a normal link inside the site
    window.addEventListener('pageshow', () => document.body.classList.remove('is-leaving'));
    if (!reduce) {
        document.addEventListener('click', event => {
            const a = event.target.closest('a[href]');
            if (!a || event.defaultPrevented || event.button || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
            if (a.target || a.hasAttribute('download') || a.dataset.page || a.closest('[data-bs-toggle]') || a.dataset.bsToggle) return;
            const url = new URL(a.href, location.href);
            if (url.origin !== location.origin || (url.pathname === location.pathname && url.search === location.search)) return;
            event.preventDefault();
            document.body.classList.add('is-leaving');
            setTimeout(() => { location.href = url.href; }, 160);
        });
    }
})();
