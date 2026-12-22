/* PrimeBzr loading screen + tap feedback, for the website and the dashboard.
   Shows the PrimeBzr mark when a page takes longer than a moment to open, so a tap always visibly "does something". */
(function () {
    'use strict';
    if (window.PBLoader) { return; }
    var me = document.currentScript;
    var icon = (me && me.getAttribute('data-icon')) || '';
    var name = (me && me.getAttribute('data-name')) || 'PrimeBzr';
    var css = ''
        + '.pb-ld{position:fixed;inset:0;z-index:3000;display:flex;align-items:center;justify-content:center;background:rgba(246,248,252,.62);-webkit-backdrop-filter:blur(3px);backdrop-filter:blur(3px);opacity:0;visibility:hidden;transition:opacity .2s ease,visibility .2s}'
        + '[data-bs-theme=dark] .pb-ld{background:rgba(20,22,26,.62)}'
        + '.pb-ld.on{opacity:1;visibility:visible}'
        + '.pb-ld-box{display:flex;flex-direction:column;align-items:center;gap:12px;transform:scale(.92);transition:transform .25s cubic-bezier(.2,.9,.3,1.3)}'
        + '.pb-ld.on .pb-ld-box{transform:none}'
        + '.pb-ld-ring{position:relative;width:84px;height:84px;border-radius:50%;display:flex;align-items:center;justify-content:center;background:#fff;box-shadow:0 14px 40px rgba(0,60,180,.22)}'
        + '[data-bs-theme=dark] .pb-ld-ring{background:#23262b}'
        + '.pb-ld-ring::before{content:"";position:absolute;inset:-4px;border-radius:50%;padding:4px;background:conic-gradient(from 0deg,#0057fc,#7527eb,#0ab39c,rgba(0,87,252,0) 75%);-webkit-mask:linear-gradient(#000 0 0) content-box,linear-gradient(#000 0 0);-webkit-mask-composite:xor;mask-composite:exclude;animation:pbLdSpin .9s linear infinite}'
        + '.pb-ld-ring img{width:46px;height:46px;border-radius:12px;animation:pbLdPulse 1.4s ease-in-out infinite}'
        + '.pb-ld-ring b{font:800 22px/1 system-ui,sans-serif;background:linear-gradient(135deg,#0057fc,#7527eb);-webkit-background-clip:text;background-clip:text;color:transparent}'
        + '.pb-ld-txt{font:600 13px/1 system-ui,-apple-system,"Segoe UI",sans-serif;color:#405189;letter-spacing:.02em}'
        + '[data-bs-theme=dark] .pb-ld-txt{color:#a5b4fc}'
        + '.pb-ld-txt i{display:inline-block;width:4px;height:4px;margin-left:3px;border-radius:50%;background:currentColor;animation:pbLdDot 1.2s infinite}'
        + '.pb-ld-txt i:nth-child(2){animation-delay:.2s}.pb-ld-txt i:nth-child(3){animation-delay:.4s}'
        + '@keyframes pbLdSpin{to{transform:rotate(360deg)}}'
        + '@keyframes pbLdPulse{50%{transform:scale(.9)}}'
        + '@keyframes pbLdDot{0%,80%,100%{opacity:.2}40%{opacity:1}}'
        + 'a,button,.btn,[role=button],label,summary{touch-action:manipulation;-webkit-tap-highlight-color:rgba(0,87,252,.12)}'
        + '.pb-tap{transform:scale(.97)!important;opacity:.85;transition:transform .08s ease,opacity .08s ease!important}'
        + '@media (prefers-reduced-motion:reduce){.pb-ld-ring::before,.pb-ld-ring img,.pb-ld-txt i{animation-duration:3s}}';
    var st = document.createElement('style');
    st.textContent = css;
    (document.head || document.documentElement).appendChild(st);

    var el = document.createElement('div');
    el.className = 'pb-ld';
    el.setAttribute('role', 'status');
    el.setAttribute('aria-live', 'polite');
    el.innerHTML = '<div class="pb-ld-box"><div class="pb-ld-ring">' + (icon ? '<img src="' + icon + '" alt="">' : '<b>PB</b>')
        + '</div><div class="pb-ld-txt">Loading ' + name + '<i></i><i></i><i></i></div></div>';
    function mount() { if (!el.parentNode && document.body) { document.body.appendChild(el); } }
    if (document.body) { mount(); } else { document.addEventListener('DOMContentLoaded', mount); }

    var timer = null, safety = null;
    function show(delay) {
        mount();
        clearTimeout(timer);
        timer = setTimeout(function () {
            el.classList.add('on');
            clearTimeout(safety);
            safety = setTimeout(hide, 15000); // never get stuck
        }, delay == null ? 250 : delay);
    }
    function hide() {
        clearTimeout(timer);
        clearTimeout(safety);
        el.classList.remove('on');
    }
    window.PBLoader = { show: show, hide: hide };

    // In-page navigation in the dashboard (pb-nav.js) tells us when it is busy.
    document.addEventListener('pb:busy', function () { show(300); });
    document.addEventListener('pb:idle', hide);

    // Normal page loads: links and forms the in-page navigation did not take over.
    window.addEventListener('click', function (e) {
        if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) { return; }
        var a = e.target.closest ? e.target.closest('a[href]') : null;
        if (!a || a.hasAttribute('download') || (a.target && a.target !== '_self') || a.hasAttribute('data-bs-toggle') || a.hasAttribute('data-no-loader')) { return; }
        var href = a.getAttribute('href') || '';
        if (!href || href.charAt(0) === '#' || /^(mailto|tel|javascript|whatsapp|sms):/i.test(href)) { return; }
        var url;
        try { url = new URL(a.href, location.href); } catch (x) { return; }
        if (url.origin !== location.origin) { return; }
        if (url.pathname === location.pathname && url.search === location.search) { return; }
        if (/\.(csv|xlsx?|pdf|zip|png|jpe?g|webp|svg)(\?|$)/i.test(url.pathname) || url.searchParams.has('export')) { return; }
        show(200);
    });
    window.addEventListener('submit', function (e) {
        var f = e.target;
        if (e.defaultPrevented || !f || (f.target && f.target !== '_self') || f.hasAttribute('data-no-loader')) { return; }
        var act = f.getAttribute('action') || '';
        if (/export=/.test(act)) { return; }
        show(350);
    });
    window.addEventListener('pageshow', hide);
    window.addEventListener('pagehide', function () { clearTimeout(timer); });

    // Tap feedback: the pressed button/link shrinks a little straight away.
    var tapped = null;
    document.addEventListener('pointerdown', function (e) {
        if (e.pointerType === 'mouse') { return; }
        var t = e.target.closest ? e.target.closest('a[href],button,.btn,[role=button]') : null;
        if (!t || t.disabled) { return; }
        tapped = t;
        t.classList.add('pb-tap');
    }, { passive: true });
    function untap() { if (tapped) { var t = tapped; tapped = null; setTimeout(function () { t.classList.remove('pb-tap'); }, 90); } }
    document.addEventListener('pointerup', untap, { passive: true });
    document.addEventListener('pointercancel', untap, { passive: true });
})();
