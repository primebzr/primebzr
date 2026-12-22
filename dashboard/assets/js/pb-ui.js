/* PrimeBzr panel UI: reveal-on-scroll, animated counters, notice dismissal. No dependencies. */
(function () {
    'use strict';
    var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    function countUp(el) {
        var target = parseFloat(el.getAttribute('data-count')) || 0;
        var decimals = parseInt(el.getAttribute('data-decimals') || '0', 10);
        var prefix = el.getAttribute('data-prefix') || '';
        var suffix = el.getAttribute('data-suffix') || '';
        var fmt = function (v) { return prefix + v.toLocaleString('en-IN', { minimumFractionDigits: decimals, maximumFractionDigits: decimals }) + suffix; };
        if (reduce) { el.textContent = fmt(target); return; }
        var start = null, dur = 1100;
        function step(ts) {
            if (!start) { start = ts; }
            var p = Math.min(1, (ts - start) / dur);
            el.textContent = fmt(target * (1 - Math.pow(1 - p, 3)));
            if (p < 1) { requestAnimationFrame(step); }
        }
        requestAnimationFrame(step);
    }

    document.addEventListener('DOMContentLoaded', function () {
        var items = document.querySelectorAll('.page-content .card, .pb-reveal-me');
        Array.prototype.forEach.call(items, function (el, i) {
            el.classList.add('pb-reveal');
            el.style.animationDelay = Math.min(i, 12) * 60 + 'ms';
        });
        var counters = document.querySelectorAll('[data-count]');
        if ('IntersectionObserver' in window && !reduce) {
            var io = new IntersectionObserver(function (entries) {
                entries.forEach(function (en) {
                    if (!en.isIntersecting) { return; }
                    en.target.classList.add('pb-in');
                    io.unobserve(en.target);
                });
            }, { threshold: 0 }); // 0 = as soon as any part shows (a very tall card never reaches a % of the screen)
            Array.prototype.forEach.call(items, function (el) { io.observe(el); });
            var co = new IntersectionObserver(function (entries) {
                entries.forEach(function (en) {
                    if (en.isIntersecting) { countUp(en.target); co.unobserve(en.target); }
                });
            });
            Array.prototype.forEach.call(counters, function (el) { co.observe(el); });
        } else {
            Array.prototype.forEach.call(items, function (el) { el.classList.add('pb-in'); });
            Array.prototype.forEach.call(counters, countUp);
        }

        // Copy-to-clipboard buttons.
        document.addEventListener('click', function (ev) {
            var b = ev.target.closest ? ev.target.closest('.pb-copy') : null;
            if (!b) { return; }
            var text = b.getAttribute('data-copy') || '';
            var done = function () {
                var old = b.innerHTML;
                b.classList.add('copied');
                b.innerHTML = '<i class="ri-check-line"></i> Copied';
                setTimeout(function () { b.classList.remove('copied'); b.innerHTML = old; }, 1500);
            };
            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(text).then(done);
            } else {
                var t = document.createElement('textarea');
                t.value = text; document.body.appendChild(t); t.select();
                try { document.execCommand('copy'); done(); } catch (e) {}
                t.remove();
            }
        });
    });
})();

/* Card tables: give every cell the label of its column (used on small screens). */
(function () {
    function label(root) {
        Array.prototype.forEach.call((root || document).querySelectorAll('table.pb-table-cards'), function (t) {
            var heads = Array.prototype.map.call(t.querySelectorAll('thead th'), function (th) { return th.textContent.trim(); });
            Array.prototype.forEach.call(t.querySelectorAll('tbody tr'), function (tr) {
                Array.prototype.forEach.call(tr.children, function (td, i) {
                    if (!td.hasAttribute('data-label') && !td.hasAttribute('colspan')) { td.setAttribute('data-label', heads[i] || ''); }
                });
            });
        });
    }
    document.addEventListener('DOMContentLoaded', function () { label(); });
    document.addEventListener('pb:load', function (e) { label(e.detail && e.detail.root); });
})();

/* Notices: closing one hides it for good on this device, on every page (also after in-page navigation). */
(function () {
    function store(k, v) { try { if (v) { localStorage.setItem(k, '1'); } return localStorage.getItem(k); } catch (e) { return null; } }
    function hideClosed() {
        Array.prototype.forEach.call(document.querySelectorAll('.pb-notice[data-key]'), function (n) {
            if (store('pbNotice:' + n.getAttribute('data-key'))) { n.remove(); }
        });
    }
    document.addEventListener('click', function (ev) {
        var btn = ev.target.closest ? ev.target.closest('.pb-notice .btn-close') : null;
        if (!btn) { return; }
        ev.preventDefault();
        var n = btn.closest('.pb-notice');
        store('pbNotice:' + n.getAttribute('data-key'), true);
        n.style.transition = 'opacity .25s, transform .25s';
        n.style.opacity = '0';
        n.style.transform = 'translateY(8px)';
        setTimeout(function () { n.remove(); }, 250);
    });
    if (document.readyState !== 'loading') { hideClosed(); } else { document.addEventListener('DOMContentLoaded', hideClosed); }
    document.addEventListener('pb:load', hideClosed);

    // Grouped chart / panel tabs: <div class="pb-ct-tabs" data-group="x"> toggles .pb-ct[data-group="x"].
    document.addEventListener('click', function (ev) {
        var b = ev.target.closest('.pb-ct-tabs[data-group] button[data-ct]');
        if (!b) { return; }
        var tabs = b.closest('.pb-ct-tabs'), g = tabs.getAttribute('data-group'), n = b.getAttribute('data-ct');
        Array.prototype.forEach.call(tabs.querySelectorAll('button'), function (x) { x.classList.toggle('active', x === b); x.setAttribute('aria-selected', x === b ? 'true' : 'false'); });
        Array.prototype.forEach.call(document.querySelectorAll('.pb-ct[data-group="' + g + '"]'), function (c) { c.classList.toggle('on', c.getAttribute('data-ct') === n); });
        setTimeout(function () { window.dispatchEvent(new Event('resize')); }, 30);
    });

    // Phones: shorter search placeholders so the hint fits.
    var mqPhone = window.matchMedia('(max-width: 575.98px)');
    function shortPh(root) {
        Array.prototype.forEach.call((root || document).querySelectorAll('input[data-ph-short]'), function (i) {
            if (!i.hasAttribute('data-ph-long')) { i.setAttribute('data-ph-long', i.placeholder); }
            i.placeholder = mqPhone.matches ? i.getAttribute('data-ph-short') : i.getAttribute('data-ph-long');
        });
    }
    if (document.readyState !== 'loading') { shortPh(); } else { document.addEventListener('DOMContentLoaded', function () { shortPh(); }); }
    document.addEventListener('pb:load', function (e) { shortPh(e.detail && e.detail.root); });
    if (mqPhone.addEventListener) { mqPhone.addEventListener('change', function () { shortPh(); }); }
})();
