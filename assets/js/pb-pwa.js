/*
 * PrimeBzr app install (PWA) for the site, the dashboard and the partner panel.
 *
 * <script src=".../pb-pwa.js" data-sw="https://site/sw.js" data-scope="https://site/" data-name="PrimeBzr" data-banner="1" defer></script>
 *
 * - Registers the service worker given in data-sw.
 * - Shows every element with [data-pb-install] when the app can be installed, and installs on click.
 * - iPhone / iPad have no install prompt, so a short "Share > Add to Home Screen" guide is shown instead.
 * - data-banner="1" shows a small install banner on phones once (again after 14 days if closed).
 */
(function () {
    'use strict';
    var me = document.currentScript;
    if (!me) { return; }
    var swUrl = me.getAttribute('data-sw');
    var scope = me.getAttribute('data-scope') || undefined;
    var appName = me.getAttribute('data-name') || 'PrimeBzr';
    var wantBanner = me.getAttribute('data-banner') === '1';
    var icon = me.getAttribute('data-icon') || '';

    if ('serviceWorker' in navigator && swUrl) {
        window.addEventListener('load', function () {
            navigator.serviceWorker.register(swUrl, scope ? { scope: scope } : undefined).catch(function () {});
            // One app for everything: remove older workers that had their own smaller scope (e.g. /partner/).
            if (scope && navigator.serviceWorker.getRegistrations) {
                navigator.serviceWorker.getRegistrations().then(function (list) {
                    list.forEach(function (r) { if (r.scope !== scope && r.scope.indexOf(scope) === 0) { r.unregister(); } });
                }).catch(function () {});
            }
        });
    }

    var deferred = null;
    var ua = navigator.userAgent || '';
    var isIOS = /iphone|ipad|ipod/i.test(ua) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
    var isSafari = /safari/i.test(ua) && !/crios|fxios|edgios|chrome|android/i.test(ua);
    var installed = (window.matchMedia && window.matchMedia('(display-mode: standalone)').matches) || window.navigator.standalone === true;
    var isPhone = window.matchMedia && window.matchMedia('(max-width: 768px)').matches;
    // Lets CSS change things when the page runs inside the installed app.
    if (installed) { document.documentElement.classList.add('pb-standalone'); }

    function css() {
        if (document.getElementById('pb-pwa-css')) { return; }
        var s = document.createElement('style');
        s.id = 'pb-pwa-css';
        s.textContent =
            '.pb-pwa-sheet{position:fixed;inset:0;z-index:2000;background:rgba(15,27,61,.45);display:flex;align-items:flex-end;justify-content:center;animation:pbPwaFade .2s ease}' +
            '.pb-pwa-box{background:#fff;color:#0f1b3d;width:100%;max-width:440px;border-radius:22px 22px 0 0;padding:22px 22px calc(22px + env(safe-area-inset-bottom));box-shadow:0 -10px 40px rgba(0,0,0,.2);animation:pbPwaUp .3s cubic-bezier(.2,.8,.2,1);font-family:inherit}' +
            '@media(min-width:600px){.pb-pwa-sheet{align-items:center}.pb-pwa-box{border-radius:22px}}' +
            '.pb-pwa-box h3{font-size:18px;font-weight:700;margin:0 0 6px}.pb-pwa-box p{color:#5b6178;font-size:14px;margin:0 0 14px;line-height:1.5}' +
            '.pb-pwa-steps{list-style:none;padding:0;margin:0 0 16px}.pb-pwa-steps li{display:flex;align-items:center;gap:10px;padding:8px 0;font-size:15px}' +
            '.pb-pwa-steps b{display:inline-flex;width:26px;height:26px;border-radius:50%;background:#eef3ff;color:#0057fc;align-items:center;justify-content:center;font-size:13px;flex:none}' +
            '.pb-pwa-btn{display:block;width:100%;border:0;border-radius:12px;padding:12px;font-weight:600;font-size:15px;cursor:pointer;background:#0057fc;color:#fff}' +
            '.pb-pwa-btn.ghost{background:#f1f3f9;color:#0f1b3d;margin-top:8px}' +
            '.pb-pwa-banner{position:fixed;left:12px;right:12px;bottom:calc(12px + env(safe-area-inset-bottom));z-index:1990;background:#0f1b3d;color:#fff;border-radius:16px;padding:12px 14px;display:flex;align-items:center;gap:12px;box-shadow:0 12px 30px rgba(0,0,0,.3);animation:pbPwaUp .4s cubic-bezier(.2,.8,.2,1)}' +
            '.pb-pwa-banner img{width:40px;height:40px;border-radius:10px;flex:none}.pb-pwa-banner .t{flex:1;font-size:14px;line-height:1.3}.pb-pwa-banner .t small{display:block;opacity:.7;font-size:12px}' +
            '.pb-pwa-banner button{border:0;border-radius:10px;padding:8px 14px;font-weight:600;cursor:pointer}.pb-pwa-banner .go{background:#25d366;color:#fff}.pb-pwa-banner .x{background:transparent;color:#fff;opacity:.7;padding:8px}' +
            'body.pb-has-bottom-nav .pb-pwa-banner{bottom:calc(76px + env(safe-area-inset-bottom))}' +
            '@keyframes pbPwaUp{from{transform:translateY(30px);opacity:0}to{transform:none;opacity:1}}@keyframes pbPwaFade{from{opacity:0}to{opacity:1}}' +
            '@media (prefers-reduced-motion:reduce){.pb-pwa-sheet,.pb-pwa-box,.pb-pwa-banner{animation:none}}';
        document.head.appendChild(s);
    }

    function sheet(title, html) {
        css();
        var wrap = document.createElement('div');
        wrap.className = 'pb-pwa-sheet';
        wrap.setAttribute('role', 'dialog');
        wrap.setAttribute('aria-modal', 'true');
        wrap.innerHTML = '<div class="pb-pwa-box"><h3></h3>' + html + '<button type="button" class="pb-pwa-btn ghost">Close</button></div>';
        wrap.querySelector('h3').textContent = title;
        function close() { wrap.remove(); }
        wrap.addEventListener('click', function (e) { if (e.target === wrap || e.target.classList.contains('ghost')) { close(); } });
        document.body.appendChild(wrap);
    }

    function iosGuide() {
        sheet('Install ' + appName, '<p>Add the app to your Home Screen. It opens full screen, like any other app.</p>' +
            '<ul class="pb-pwa-steps">' +
            '<li><b>1</b><span>Tap the <strong>Share</strong> button <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#0057fc" stroke-width="2" style="vertical-align:-3px"><path d="M12 3v12M7 8l5-5 5 5"/><path d="M5 12v7a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2v-7"/></svg> in Safari</span></li>' +
            '<li><b>2</b><span>Choose <strong>Add to Home Screen</strong></span></li>' +
            '<li><b>3</b><span>Tap <strong>Add</strong></span></li></ul>' +
            (isSafari ? '' : '<p><strong>Tip:</strong> on iPhone this works in Safari. Open this page in Safari first.</p>'));
    }

    function otherGuide() {
        sheet('Install ' + appName, '<p>Open your browser menu (⋮ or ⋯) and choose <strong>Install app</strong> or <strong>Add to Home screen</strong>.</p>');
    }

    function install() {
        if (deferred) {
            deferred.prompt();
            deferred.userChoice.then(function () { deferred = null; toggle(false); hideBanner(); });
        } else if (isIOS) {
            iosGuide();
        } else {
            otherGuide();
        }
    }

    function toggle(on) {
        Array.prototype.forEach.call(document.querySelectorAll('[data-pb-install]'), function (b) {
            b.hidden = !on;
            b.classList.toggle('d-none', !on);
        });
    }

    var banner = null;
    function hideBanner() { if (banner) { banner.remove(); banner = null; } }
    function maybeBanner() {
        if (!wantBanner || !isPhone || installed || banner) { return; }
        try {
            var until = parseInt(localStorage.getItem('pbPwaBannerUntil') || '0', 10);
            if (until > Date.now()) { return; }
        } catch (e) { /* private mode */ }
        css();
        banner = document.createElement('div');
        banner.className = 'pb-pwa-banner';
        banner.innerHTML = (icon ? '<img alt="" src="' + icon + '">' : '') +
            '<div class="t"><strong>Install the ' + appName.replace(/</g, '') + ' app</strong><small>Faster, full screen, one tap from your home screen</small></div>' +
            '<button type="button" class="go">Install</button><button type="button" class="x" aria-label="Close">✕</button>';
        banner.querySelector('.go').addEventListener('click', install);
        banner.querySelector('.x').addEventListener('click', function () {
            try { localStorage.setItem('pbPwaBannerUntil', String(Date.now() + 14 * 86400000)); } catch (e) { /* ignore */ }
            hideBanner();
        });
        document.body.appendChild(banner);
    }

    window.addEventListener('beforeinstallprompt', function (e) {
        e.preventDefault();
        deferred = e;
        toggle(true);
        setTimeout(maybeBanner, 8000);
    });
    window.addEventListener('appinstalled', function () { installed = true; toggle(false); hideBanner(); });

    document.addEventListener('DOMContentLoaded', function () {
        toggle(false);
        if (installed) { return; }
        if (isIOS) {
            toggle(true);
            setTimeout(maybeBanner, 8000);
        }
        document.addEventListener('click', function (e) {
            var b = e.target.closest && e.target.closest('[data-pb-install]');
            if (b) { e.preventDefault(); install(); }
        });
    });
})();
