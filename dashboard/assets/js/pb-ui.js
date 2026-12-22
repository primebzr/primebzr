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

/* After an action (a POST form: update, status, delete ...), come back to the same page and place,
 * and briefly highlight the row that changed.
 * - Every POST form carries _pb_back (this page's path + query); the server's safe_redirect() uses it
 *   when the handler sends you back to this page without a query, so page 23 stays page 23.
 * - The scroll position and the row (found by its hidden id field) are remembered for a few seconds. */
(function () {
    var KEY = 'pbReturn';
    var SKIP = /^(_pb_back|csrf_token|_token|action|token)$/;
    function rowOf(el) { return el.closest('tr, .pb-ch-item, .list-group-item, .pb-row, li, .card') || el; }
    document.addEventListener('submit', function (e) {
        var form = e.target;
        if (!form || form.tagName !== 'FORM' || (form.getAttribute('method') || 'get').toLowerCase() !== 'post') { return; }
        try { if (new URL(form.action, location.href).origin !== location.origin) { return; } } catch (x) { return; }
        var back = form.querySelector('input[name="_pb_back"]');
        if (!back) {
            back = document.createElement('input');
            back.type = 'hidden';
            back.name = '_pb_back';
            form.appendChild(back);
        }
        back.value = location.pathname + location.search;
        var idName = '', idVal = '';
        Array.prototype.some.call(form.querySelectorAll('input[type="hidden"][name]'), function (i) {
            if (SKIP.test(i.name) || !/^[A-Za-z0-9_.:-]{1,64}$/.test(i.value)) { return false; }
            idName = i.name; idVal = i.value; return true;
        });
        try {
            sessionStorage.setItem(KEY, JSON.stringify({ p: location.pathname, y: window.pageYOffset, n: idName, v: idVal, t: Date.now() }));
        } catch (x) {}
    }, true); // capture: runs before the page loader reads the form

    function restore() {
        var s;
        try { s = JSON.parse(sessionStorage.getItem(KEY) || 'null'); sessionStorage.removeItem(KEY); } catch (x) { return; }
        if (!s || Date.now() - s.t > 20000 || s.p !== location.pathname || location.hash) { return; }
        var row = null;
        if (s.n && s.v) {
            var inp = null;
            Array.prototype.some.call(document.querySelectorAll('form input[type="hidden"][name]'), function (i) {
                if (i.name === s.n && i.value === s.v) { inp = i; return true; }
                return false;
            });
            if (inp) { row = rowOf(inp); }
        }
        var jump = function () {
            if (!row) { window.scrollTo(0, s.y); return; }
            var r = row.getBoundingClientRect();
            if (r.top < 70 || r.bottom > window.innerHeight - 70) {
                window.scrollTo(0, Math.max(0, window.pageYOffset + r.top - window.innerHeight / 3));
            }
        };
        jump();
        setTimeout(jump, 0); // again after any scroll the page loader does
        if (row) {
            row.classList.add('pb-row-flash');
            setTimeout(function () { row.classList.remove('pb-row-flash'); }, 2600);
        }
    }
    if (document.readyState !== 'loading') { restore(); } else { document.addEventListener('DOMContentLoaded', restore); }
    document.addEventListener('pb:load', restore);
})();
