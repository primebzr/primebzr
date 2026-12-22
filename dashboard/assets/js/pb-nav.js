/*
 * In-page navigation for the dashboard and the partner panel.
 *
 * Links, filters, page numbers and forms inside the panel load in the background and only the
 * main content area is replaced: the sidebar, top bar and scripts stay, so pages open fast and
 * smoothly. A progress bar shows while loading and the clicked button shows a spinner.
 * Anything unusual (other site, file download, export, log in / log out, errors) falls back to a
 * normal page load, so nothing can break. Add data-no-pjax to a link or form to opt out.
 */
(function () {
    'use strict';
    if (!window.fetch || !window.DOMParser || !window.history || !history.pushState) { return; }
    var me = document.currentScript;
    var root = (me && me.getAttribute('data-root')) || '/';
    var skip = /(\/login|\/logout|\/register|impersonate|\/sso|\.(csv|xlsx?|pdf|zip|png|jpe?g|webp|svg)(\?|$))/i;
    var busy = null;

    /* ---------- Progress bar ---------- */
    var bar = document.createElement('div');
    bar.className = 'pb-progress';
    bar.innerHTML = '<i></i>';
    document.addEventListener('DOMContentLoaded', function () { document.body.appendChild(bar); });
    var timer = null;
    function start() {
        clearTimeout(timer);
        var r = document.querySelector('[data-pb-region]');
        if (r) { r.classList.add('pb-region-busy'); }
        bar.classList.remove('done');
        bar.classList.add('on');
        document.documentElement.classList.add('pb-busy');
        document.dispatchEvent(new Event('pb:busy'));
    }
    function stop() {
        var r = document.querySelector('[data-pb-region]');
        if (r) { r.classList.remove('pb-region-busy'); }
        bar.classList.add('done');
        document.documentElement.classList.remove('pb-busy');
        document.dispatchEvent(new Event('pb:idle'));
        timer = setTimeout(function () { bar.classList.remove('on', 'done'); }, 400);
    }

    function inApp(url) {
        return url.origin === location.origin && url.pathname.indexOf(root) === 0 && !skip.test(url.pathname + url.search)
            && !url.searchParams.has('export');
    }

    /* Runs the <script> tags of new content; "on page ready" handlers run right away. */
    function runScripts(container) {
        var add = document.addEventListener, wadd = window.addEventListener;
        document.addEventListener = function (type, fn, opt) {
            if (type === 'DOMContentLoaded') { setTimeout(fn, 0); return; }
            return add.call(document, type, fn, opt);
        };
        window.addEventListener = function (type, fn, opt) {
            if (type === 'load') { setTimeout(fn, 0); return; }
            return wadd.call(window, type, fn, opt);
        };
        try {
            Array.prototype.forEach.call(container.querySelectorAll('script'), function (old) {
                var s = document.createElement('script');
                Array.prototype.forEach.call(old.attributes, function (a) { s.setAttribute(a.name, a.value); });
                s.text = old.text;
                old.parentNode.replaceChild(s, old);
            });
        } finally {
            document.addEventListener = add;
            window.addEventListener = wadd;
        }
    }

    /* Same list page (filters, sorting, page numbers, status change): only the list part is replaced, scroll stays put. */
    function swapRegion(doc, url, push, opts) {
        var region = document.querySelector('[data-pb-region]'), next = doc.querySelector('[data-pb-region]');
        var target = new URL(url, location.href);
        if (!region || !next || target.pathname !== location.pathname || region.getAttribute('data-pb-region') !== next.getAttribute('data-pb-region')) { return false; }
        region.innerHTML = next.innerHTML;
        Array.prototype.forEach.call(doc.querySelectorAll('.pb-flash'), function (f) { region.appendChild(document.importNode(f, true)); });
        var meta = doc.querySelector('meta[name="csrf-token"]'), cur = document.querySelector('meta[name="csrf-token"]');
        if (meta && cur) { cur.setAttribute('content', meta.getAttribute('content')); }
        if (push === 'push') { history.pushState({ pb: 1 }, '', url); } else if (push === 'replace') { history.replaceState({ pb: 1 }, '', url); }
        runScripts(region);
        if (opts && opts.toRegion) {
            var top = region.getBoundingClientRect().top;
            if (top < 0) { window.scrollTo({ top: window.pageYOffset + top - 70, behavior: 'smooth' }); }
        }
        document.dispatchEvent(new CustomEvent('pb:load', { detail: { root: region, url: url, region: true } }));
        return true;
    }

    function swap(html, url, push, opts) {
        var doc = new DOMParser().parseFromString(html, 'text/html');
        // Same page again (an action, a tab, a filter): no jump to the top and no page animation,
        // so it feels like the change happened in place.
        var same = new URL(url, location.href).pathname === location.pathname;
        var keepY = window.pageYOffset;
        if (same && push === 'push' && new URL(url, location.href).href === location.href) { push = 'replace'; }
        if (swapRegion(doc, url, push, opts)) { return true; }
        var next = doc.querySelector('.main-content'), main = document.querySelector('.main-content');
        if (!next || !main) { return false; }
        // Charts and rich text editors are tied to the old page.
        (window.pbCharts || []).forEach(function (c) { try { c.destroy(); } catch (e) {} });
        window.pbCharts = [];
        if (window.CKEDITOR) {
            Object.keys(CKEDITOR.instances).forEach(function (k) { try { CKEDITOR.instances[k].destroy(true); } catch (e) {} });
        }
        main.innerHTML = next.innerHTML;
        document.title = doc.title;
        var nav = document.getElementById('navbar-nav'), nextNav = doc.getElementById('navbar-nav');
        if (nav && nextNav) { nav.innerHTML = nextNav.innerHTML; }
        var meta = doc.querySelector('meta[name="csrf-token"]'), cur = document.querySelector('meta[name="csrf-token"]');
        if (meta && cur) { cur.setAttribute('content', meta.getAttribute('content')); }
        if (push === 'push') { history.pushState({ pb: 1 }, '', url); } else if (push === 'replace') { history.replaceState({ pb: 1 }, '', url); }
        document.body.classList.remove('vertical-sidebar-enable');
        runScripts(main);
        if (window.feather) { try { feather.replace(); } catch (e) {} }
        if (same) {
            main.classList.remove('pb-enter');
            var maxY = Math.max(0, document.documentElement.scrollHeight - window.innerHeight);
            window.scrollTo(0, Math.min(keepY, maxY));
            if (opts && opts.toRegion) {
                var pg = main.querySelector('.pb-blog-tabs, [data-pb-region], .table-responsive');
                if (pg && pg.getBoundingClientRect().top < 0) { window.scrollTo(0, window.pageYOffset + pg.getBoundingClientRect().top - 80); }
            }
        } else {
            main.classList.remove('pb-enter');
            void main.offsetWidth;
            main.classList.add('pb-enter');
            if (!location.hash) { window.scrollTo({ top: 0, behavior: 'instant' in document.documentElement.style ? 'instant' : 'auto' }); }
        }
        document.dispatchEvent(new CustomEvent('pb:load', { detail: { root: main, url: url } }));
        return true;
    }

    function go(url, opts) {
        opts = opts || {};
        if (busy) { busy.abort(); }
        var ctrl = window.AbortController ? new AbortController() : null;
        busy = ctrl;
        start();
        return fetch(url, {
            method: opts.method || 'GET',
            body: opts.body || undefined,
            credentials: 'same-origin',
            headers: { 'X-Requested-With': 'pb-nav' },
            signal: ctrl ? ctrl.signal : undefined
        }).then(function (r) {
            var type = r.headers.get('Content-Type') || '';
            if (type.indexOf('text/html') === -1) { throw { fallback: r.url || url }; }
            return r.text().then(function (html) { return { html: html, url: r.url || url }; });
        }).then(function (res) {
            busy = null;
            var finalUrl = new URL(res.url, location.href);
            if (!inApp(finalUrl) || !swap(res.html, res.url, opts.push === false ? 'replace' : 'push', opts)) {
                location.href = res.url;
                return;
            }
            stop();
        }).catch(function (err) {
            if (err && err.name === 'AbortError') { return; }
            busy = null;
            stop();
            if (opts.method === 'POST') {
                // Never send a form twice: just reload the page the server sent us to.
                location.href = (err && err.fallback) || location.href;
            } else {
                location.href = (err && err.fallback) || url;
            }
        });
    }

    /* ---------- Links ---------- */
    document.addEventListener('click', function (e) {
        if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) { return; }
        var a = e.target.closest ? e.target.closest('a[href]') : null;
        if (!a || a.hasAttribute('data-no-pjax') || a.hasAttribute('download') || (a.target && a.target !== '_self')
            || a.hasAttribute('data-bs-toggle') || a.closest('[data-no-pjax]')) { return; }
        var href = a.getAttribute('href');
        if (!href || href.charAt(0) === '#' || /^(mailto|tel|javascript|whatsapp):/i.test(href)) { return; }
        var url = new URL(a.href, location.href);
        if (!inApp(url)) { return; }
        if (url.pathname === location.pathname && url.search === location.search && url.hash) { return; }
        e.preventDefault();
        a.classList.add('pb-clicked');
        go(url.href, { toRegion: !!a.closest('.pb-pager') }).then(function () { a.classList.remove('pb-clicked'); });
    });

    /* ---------- Forms ---------- */
    document.addEventListener('submit', function (e) {
        var form = e.target;
        if (e.defaultPrevented || !form || form.hasAttribute('data-no-pjax') || (form.target && form.target !== '_self')) { return; }
        var submitter = e.submitter || null;
        var action = new URL((submitter && submitter.getAttribute('formaction')) || form.getAttribute('action') || location.href, location.href);
        if (!inApp(action)) { return; }
        var method = ((submitter && submitter.getAttribute('formmethod')) || form.getAttribute('method') || 'GET').toUpperCase();
        if (window.CKEDITOR) { Object.keys(CKEDITOR.instances).forEach(function (k) { try { CKEDITOR.instances[k].updateElement(); } catch (x) {} }); }
        var data = new FormData(form);
        if (submitter && submitter.name && !data.has(submitter.name)) { data.append(submitter.name, submitter.value || ''); }
        e.preventDefault();
        if (submitter && submitter.tagName === 'BUTTON') {
            submitter.classList.add('pb-btn-loading');
            submitter.disabled = true;
        }
        var reset = function () { if (submitter) { submitter.classList.remove('pb-btn-loading'); submitter.disabled = false; } };
        if (method === 'GET') {
            var params = new URLSearchParams();
            data.forEach(function (v, k) { if (typeof v === 'string' && v !== '') { params.append(k, v); } });
            action.search = params.toString();
            go(action.href).then(reset);
        } else {
            go(action.href, { method: 'POST', body: data }).then(reset);
        }
    });

    window.addEventListener('popstate', function () { go(location.href, { push: false }); });
    history.replaceState({ pb: 1 }, '', location.href);
})();
