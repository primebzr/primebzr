/* PrimeBzr public site: scroll reveal, counters, sticky header, reading progress, TOC highlight. */
(function () {
    'use strict';
    var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    function each(sel, fn) { Array.prototype.forEach.call(document.querySelectorAll(sel), fn); }

    document.addEventListener('DOMContentLoaded', function () {
        // Auto-reveal common blocks.
        each('.pb-card, .pb-blog-card, .pb-price-card, .pb-level, .pb-stat, .pb-h2, .pb-cta, .accordion-item', function (el) { el.classList.add('pb-reveal'); });
        var items = document.querySelectorAll('.pb-reveal');
        if ('IntersectionObserver' in window && !reduce) {
            var io = new IntersectionObserver(function (entries) {
                entries.forEach(function (en) { if (en.isIntersecting) { en.target.classList.add('pb-in'); io.unobserve(en.target); } });
            }, { threshold: 0, rootMargin: '0px 0px -40px 0px' }); // 0: tall blocks must show too
            Array.prototype.forEach.call(items, function (el) { io.observe(el); });
        } else {
            Array.prototype.forEach.call(items, function (el) { el.classList.add('pb-in'); });
        }

        // Count-up numbers.
        function countUp(el) {
            var target = parseFloat(el.getAttribute('data-count')) || 0, suffix = el.getAttribute('data-suffix') || '', start = null;
            if (reduce) { el.textContent = target.toLocaleString('en-IN') + suffix; return; }
            function step(ts) {
                if (!start) { start = ts; }
                var p = Math.min(1, (ts - start) / 1400);
                el.textContent = Math.round(target * (1 - Math.pow(1 - p, 3))).toLocaleString('en-IN') + suffix;
                if (p < 1) { requestAnimationFrame(step); }
            }
            requestAnimationFrame(step);
        }
        if ('IntersectionObserver' in window) {
            var co = new IntersectionObserver(function (entries) {
                entries.forEach(function (en) { if (en.isIntersecting) { countUp(en.target); co.unobserve(en.target); } });
            });
            each('[data-count]', function (el) { co.observe(el); });
        }

        // Header background on scroll + reading progress.
        var header = document.querySelector('.pb-header'), bar = document.querySelector('.pb-progress-bar'), article = document.querySelector('.pb-article');
        function onScroll() {
            var y = window.scrollY || window.pageYOffset;
            if (header) { header.classList.toggle('pb-scrolled', y > 40); }
            if (bar && article) {
                var r = article.getBoundingClientRect(), total = article.offsetHeight - window.innerHeight * 0.6;
                bar.style.width = Math.max(0, Math.min(100, (-r.top / Math.max(total, 1)) * 100)) + '%';
            }
        }
        window.addEventListener('scroll', onScroll, { passive: true });
        onScroll();

        // Table of contents highlight.
        var tocLinks = document.querySelectorAll('.pb-toc a');
        if (tocLinks.length && 'IntersectionObserver' in window) {
            var map = {};
            Array.prototype.forEach.call(tocLinks, function (a) { map[a.getAttribute('href').slice(1)] = a; });
            var to = new IntersectionObserver(function (entries) {
                entries.forEach(function (en) {
                    if (en.isIntersecting && map[en.target.id]) {
                        Array.prototype.forEach.call(tocLinks, function (a) { a.classList.remove('active'); });
                        map[en.target.id].classList.add('active');
                    }
                });
            }, { rootMargin: '-100px 0px -70% 0px' });
            Object.keys(map).forEach(function (id) { var h = document.getElementById(id); if (h) { to.observe(h); } });
        }
    });
})();

/* Phone menu: open / close the drawer (button, dark background, Esc key, any link). */
(function () {
    'use strict';
    document.addEventListener('DOMContentLoaded', function () {
        var drawer = document.getElementById('pbDrawer');
        var bg = document.querySelector('.pb-drawer-bg');
        var burger = document.querySelector('.pb-burger');
        if (!drawer || !bg || !burger) { return; }
        function open() {
            bg.hidden = false;
            requestAnimationFrame(function () { bg.classList.add('show'); drawer.classList.add('open'); });
            // Bring the page being viewed into sight inside its open group.
            var here = drawer.querySelector('.pb-drawer-sub a.pb-here');
            if (here && here.scrollIntoView) { setTimeout(function () { here.scrollIntoView({ block: 'center' }); }, 360); }
            drawer.setAttribute('aria-hidden', 'false');
            burger.setAttribute('aria-expanded', 'true');
            document.body.classList.add('pb-drawer-on');
        }
        function close() {
            bg.classList.remove('show');
            drawer.classList.remove('open');
            drawer.setAttribute('aria-hidden', 'true');
            burger.setAttribute('aria-expanded', 'false');
            document.body.classList.remove('pb-drawer-on');
            setTimeout(function () { if (!drawer.classList.contains('open')) { bg.hidden = true; } }, 320);
        }
        burger.addEventListener('click', open);
        // Features / Solutions open their list in place (one at a time).
        drawer.addEventListener('click', function (e) {
            var t = e.target.closest('[data-sub]');
            if (!t) { return; }
            var sub = document.getElementById(t.getAttribute('aria-controls'));
            var on = t.getAttribute('aria-expanded') !== 'true';
            Array.prototype.forEach.call(drawer.querySelectorAll('[data-sub]'), function (o) { o.setAttribute('aria-expanded', 'false'); var s = document.getElementById(o.getAttribute('aria-controls')); if (s) { s.hidden = true; } });
            t.setAttribute('aria-expanded', on ? 'true' : 'false');
            if (sub) { sub.hidden = !on; }
        });
        document.addEventListener('click', function (e) {
            if (e.target.closest('[data-pb-drawer-close]') || (e.target.closest('.pb-drawer a') && !e.target.closest('[data-pb-install]'))) { close(); }
        });
        document.addEventListener('keydown', function (e) { if (e.key === 'Escape') { close(); } });
    });
})();
