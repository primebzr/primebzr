<?php
/*
 * One sign-in page with three tabs: Log in (customers and Super Admin), Create account, Partner.
 * Used by /dashboard/login, /dashboard/register and /partner/login. Set $authTab before including.
 * Each tab posts to its own panel. A fresh token is fetched first, so every tab works from any of the three URLs.
 */
if (!defined('PB_CORE_LOADED')) {
    http_response_code(403);
    exit;
}
$authTab = isset($authTab) && in_array($authTab, ['login', 'register', 'partner'], true) ? $authTab : 'login';
$site = (string) setting('site_name');
$regOpen = setting('registration_open') !== '0';
$trial = (int) setting('trial_days');
// Referral: ?ref=CODE is remembered for 30 days, so the sign-up still counts if they come back later.
$refCode = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) ($_GET['ref'] ?? '')));
if ($refCode !== '' && strlen($refCode) <= 16 && !headers_sent()) {
    setcookie('pb_ref', $refCode, time() + 30 * 86400, '/', '', request_is_https(), true);
} else {
    $refCode = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', substr((string) ($_COOKIE['pb_ref'] ?? ''), 0, 16)));
}
$sameOrigin = function ($a, $b) {
    $pa = parse_url($a);
    $pb = parse_url($b);
    return ($pa['scheme'] ?? '') === ($pb['scheme'] ?? '') && ($pa['host'] ?? '') === ($pb['host'] ?? '') && ($pa['port'] ?? '') === ($pb['port'] ?? '');
};
$partnerInline = $sameOrigin(main_url(), partner_url());
$urls = [
    'login' => main_url() . '/dashboard/login/', // the folder URL: /dashboard/login redirects here
    'register' => main_url() . '/dashboard/register',
    'partner' => partner_url() . '/login',
];
$titles = ['login' => 'Log in', 'register' => 'Create your free account', 'partner' => 'Partner log in'];
$descs = [
    'login' => 'Log in to your ' . $site . ' dashboard to manage survey projects, vendors, redirects and leads.',
    'register' => 'Create a free ' . $site . ' account in 30 seconds. Manage survey projects, vendors and redirects. No card needed.',
    'partner' => 'Partner log in for ' . $site . ': see the projects, vendors and leads shared with you.',
];
$kws = [
    'login' => $site . ' login, survey dashboard login, survey project management, vendor management, survey redirects',
    'register' => 'free survey dashboard, ' . $site . ' sign up, survey project management software, vendor management tool, survey redirect tracking',
    'partner' => $site . ' partner login, survey partner dashboard',
];
// The site's own logo (Site Settings / Branding); a sold copy without a logo shows its name instead.
$pbLogoFile = (string) db_value('SELECT headerlogo FROM contactdetails WHERE id = 1');
$logo = $pbLogoFile !== '' && is_file(PB_ROOT . '/dashboard/storage/' . basename($pbLogoFile)) ? storage_url($pbLogoFile) : '';
// A sold copy has no public sign-up, and the Partner tab only when partners are part of it.
$showRegister = !pb_licensed();
$showPartner = pb_partner_enabled();
if (!$showRegister && $authTab === 'register') {
    $authTab = 'login';
}
$pbAppBase = app_base();
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title><?= e($titles[$authTab]) ?> | <?= e($site) ?></title>
    <meta name="description" content="<?= e($descs[$authTab]) ?>">
    <meta name="keywords" content="<?= e($kws[$authTab]) ?>">
    <link rel="canonical" href="<?= e($urls[$authTab]) ?>">
    <meta name="robots" content="<?= $authTab === 'partner' || pb_licensed() ? 'noindex, follow' : 'index, follow' ?>">
    <meta property="og:title" content="<?= e($titles[$authTab] . ' | ' . $site) ?>">
    <meta property="og:description" content="<?= e($descs[$authTab]) ?>">
    <meta property="og:url" content="<?= e($urls[$authTab]) ?>">
    <meta property="og:type" content="website">
    <?php $pbShare = pb_share_image(); ?>
    <meta property="og:site_name" content="<?= e($site) ?>">
    <meta property="og:image" content="<?= e($pbShare[0]) ?>">
    <meta property="og:image:type" content="image/jpeg">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta property="og:image:alt" content="<?= e($site) ?> – survey projects, vendors and redirects in one dashboard">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="<?= e($titles[$authTab] . ' | ' . $site) ?>">
    <meta name="twitter:description" content="<?= e($descs[$authTab]) ?>">
    <meta name="twitter:image" content="<?= e($pbShare[0]) ?>">
    <link rel="icon" type="image/png" sizes="32x32" href="<?= e(main_url()) ?>/assets/icons/favicon-32.png?v=<?= (int) @filemtime(PB_ROOT . '/assets/icons/favicon-32.png') ?>">
    <link rel="icon" type="image/png" sizes="96x96" href="<?= e(main_url()) ?>/assets/icons/favicon-96.png?v=<?= (int) @filemtime(PB_ROOT . '/assets/icons/favicon-96.png') ?>">
    <link rel="icon" type="image/png" sizes="192x192" href="<?= e(main_url()) ?>/assets/icons/favicon-192.png?v=<?= (int) @filemtime(PB_ROOT . '/assets/icons/favicon-96.png') ?>">
    <link rel="apple-touch-icon" href="<?= e(main_url()) ?>/assets/icons/apple-touch-icon.png?v=<?= (int) @filemtime(PB_ROOT . '/assets/icons/favicon-32.png') ?>">
    <link rel="manifest" href="<?= e(app_base()) ?>/manifest.json">
    <meta name="theme-color" content="#0057fc">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-title" content="<?= e($site) ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(main_url()) ?>/dashboard/login/auth.css?v=<?= (int) @filemtime(PB_ROOT . '/dashboard/login/auth.css') ?>">
    <?php $pbGa = preg_replace('/[^A-Za-z0-9-]/', '', (string) setting('google_analytics_id')); if ($pbGa !== ''): ?>
    <script async src="https://www.googletagmanager.com/gtag/js?id=<?= e($pbGa) ?>"></script>
    <script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}gtag('js',new Date());gtag('config',<?= json_encode($pbGa) ?>);</script>
    <?php endif; ?>
</head>
<body class="pb-auth">
<main class="pb-auth-grid">
    <section class="pb-auth-brand" aria-hidden="true">
        <div class="pb-auth-brand-inner">
            <a href="<?= e(main_url()) ?>/" class="pb-auth-logo-light"><img src="<?= e(main_url()) ?>/assets/icons/icon-192.png" alt=""><span><?= e($site) ?></span></a>
            <h2>Run every survey project from one simple dashboard.</h2>
            <ul>
                <li><span>✓</span> Unique vendor links and automatic redirects</li>
                <li><span>✓</span> Live leads, completes and quality per vendor</li>
                <li><span>✓</span> Partner logins with exact permissions</li>
                <li><span>✓</span> Works on phone and laptop, installs like an app</li>
            </ul>
            <div class="pb-auth-mock">
                <div class="row1"><i></i><i></i><i></i></div>
                <div class="bars"><b style="height:40%"></b><b style="height:65%"></b><b style="height:50%"></b><b style="height:80%"></b><b style="height:60%"></b><b style="height:95%"></b><b style="height:75%"></b></div>
            </div>
        </div>
        <span class="blob b1"></span><span class="blob b2"></span>
    </section>

    <section class="pb-auth-main">
        <div class="pb-auth-card">
            <a href="<?= e(main_url()) ?>/" class="pb-auth-logo"><?php if ($logo !== ''): ?><img src="<?= e($logo) ?>" alt="<?= e($site) ?>" width="150" height="58"><?php else: ?><b style="font-size:24px;color:#0f1b3d"><?= e($site) ?></b><?php endif; ?></a>

            <h1 class="visually-hidden">Log in, create an account or partner log in to <?= e($site) ?></h1>
            <div class="pb-tabs" role="tablist" aria-label="Sign in options">
                <button type="button" role="tab" id="t-login" aria-controls="p-login" data-tab="login">Log in</button>
                <?php if ($showRegister): ?><button type="button" role="tab" id="t-register" aria-controls="p-register" data-tab="register">Create account</button><?php endif; ?>
                <?php if ($showPartner): ?><button type="button" role="tab" id="t-partner" aria-controls="p-partner" data-tab="partner">Partner</button><?php endif; ?>
                <span class="pb-tab-ink" aria-hidden="true"></span>
            </div>

            <?= flash_html() ?>
            <div class="pb-msg" id="pbMsg" role="status" aria-live="polite"></div>

            <div class="pb-panels">
                <!-- Log in -->
                <form class="pb-panel" id="p-login" role="tabpanel" aria-labelledby="t-login" method="post" novalidate
                      data-url="<?= e(main_url()) ?>/dashboard/login/loginfunction.php" data-token="<?= e(main_url()) ?>/dashboard/login/token.php">
                    <h2>Welcome back</h2>
                    <p class="sub">Log in to your dashboard.</p>
                    <label class="pb-field"><span>Email</span><input type="email" name="email" required autocomplete="username" maxlength="190" placeholder="you@company.com"></label>
                    <label class="pb-field"><span>Password</span>
                        <div class="pb-pass"><input type="password" name="password" required autocomplete="current-password" maxlength="72" placeholder="Your password">
                            <button type="button" class="pb-eye" aria-label="Show password">Show</button></div></label>
                    <div class="pb-row"><span></span><a href="<?= e(main_url()) ?>/dashboard/login/forgot-password">Forgot password?</a></div>
                    <button type="submit" class="pb-btn"><span>Log in</span></button>
                    <?php if ($showRegister): ?><p class="pb-alt">New here? <a href="<?= e($urls['register']) ?>" data-go="register">Create a free account</a></p><?php endif; ?>
                </form>

                <!-- Create account -->
                <?php if ($showRegister): ?>
                <form class="pb-panel" id="p-register" role="tabpanel" aria-labelledby="t-register" method="post" novalidate
                      data-url="<?= e(main_url()) ?>/dashboard/login/register.php" data-token="<?= e(main_url()) ?>/dashboard/login/token.php">
                    <h2>Start free</h2>
                    <p class="sub"><?= $trial > 0 ? 'Free forever plan + ' . $trial . ' days of Pro. No card needed.' : 'Free forever plan. No card needed.' ?></p>
                    <?php if (!$regOpen): ?>
                        <div class="pb-note">New sign-ups are paused right now. Please contact <a href="mailto:<?= e(setting('support_email')) ?>"><?= e(setting('support_email')) ?></a>.</div>
                    <?php else: ?>
                    <?php if ($refCode !== '' && setting('referral_enabled') === '1'): ?><input type="hidden" name="ref" value="<?= e($refCode) ?>"><div class="pb-note" style="margin-bottom:10px">🎁 You were invited by a <?= e($site) ?> user.</div><?php endif; ?>
                    <label class="pb-field"><span>Your name</span><input type="text" name="name" required maxlength="100" autocomplete="name" placeholder="Full name"></label>
                    <label class="pb-field"><span>Work email</span><input type="email" name="email" required maxlength="190" autocomplete="email" placeholder="you@company.com" value="<?= e(filter_var((string) ($_GET['email'] ?? ''), FILTER_VALIDATE_EMAIL) ?: '') ?>"></label>
                    <label class="pb-field"><span>Password</span>
                        <div class="pb-pass"><input type="password" name="password" required minlength="8" maxlength="72" autocomplete="new-password" placeholder="At least 8 characters" id="regPass">
                            <button type="button" class="pb-eye" aria-label="Show password">Show</button></div>
                        <div class="pb-meter" aria-hidden="true"><i id="regMeter"></i></div></label>
                    <label class="pb-field"><span>Confirm password</span><input type="password" name="confirm_password" required minlength="8" maxlength="72" autocomplete="new-password" placeholder="Type it again"></label>
                    <input type="hidden" name="tz" class="js-tz"><input type="hidden" name="lang" class="js-lang">
                    <button type="submit" class="pb-btn"><span>Create free account</span></button>
                    <p class="pb-terms">By creating an account you agree to the <a href="<?= e(main_url()) ?>/terms-and-conditions">Terms</a> and <a href="<?= e(main_url()) ?>/privacy-policy">Privacy Policy</a>. If you stop half way, we may send one reminder to the e-mail you typed.</p>
                    <?php endif; ?>
                    <p class="pb-alt">Already have an account? <a href="<?= e($urls['login']) ?>" data-go="login">Log in</a></p>
                </form>

                <?php endif; ?>

                <!-- Partner -->
                <?php if ($showPartner): ?>
                <form class="pb-panel" id="p-partner" role="tabpanel" aria-labelledby="t-partner" method="post" novalidate
                      data-url="<?= e(partner_url()) ?>/login/loginfunction.php" data-token="<?= e(partner_url()) ?>/login/token.php"<?= $partnerInline ? '' : ' data-external="' . e($urls['partner']) . '"' ?>>
                    <h2>Partner log in</h2>
                    <p class="sub">For team members, clients and vendors invited by a <?= e($site) ?> customer.</p>
                    <label class="pb-field"><span>Partner ID</span><input type="text" name="partner_id" required maxlength="64" autocomplete="off" placeholder="The ID you received"></label>
                    <button type="submit" class="pb-btn"><span>Log in as partner</span></button>
                    <p class="pb-alt">No Partner ID? Ask the account owner who invited you.</p>
                </form>
                <?php endif; ?>
            </div>

            <div class="pb-auth-foot">
                <button type="button" class="pb-install" data-pb-install hidden>📱 Install the app</button>
                <a href="<?= e(main_url()) ?>/">← Back to website</a>
            </div>
        </div>
    </section>
</main>

<script>
(function () {
    'use strict';
    var urls = <?= json_encode($urls) ?>;
    var tabs = document.querySelectorAll('.pb-tabs [data-tab]');
    var ink = document.querySelector('.pb-tab-ink');
    var msg = document.getElementById('pbMsg');
    var titles = <?= json_encode($titles) ?>;
    var site = <?= json_encode($site) ?>;

    function show(name, push) {
        Array.prototype.forEach.call(tabs, function (t) {
            var on = t.getAttribute('data-tab') === name;
            t.setAttribute('aria-selected', on ? 'true' : 'false');
            t.tabIndex = on ? 0 : -1;
            if (on && ink) { ink.style.width = t.offsetWidth + 'px'; ink.style.transform = 'translateX(' + t.offsetLeft + 'px)'; }
        });
        Array.prototype.forEach.call(document.querySelectorAll('.pb-panel'), function (p) {
            p.classList.toggle('active', p.id === 'p-' + name);
        });
        msg.innerHTML = '';
        document.title = titles[name] + ' | ' + site;
        if (push && window.history && history.replaceState) { history.replaceState(null, '', urls[name]); }
        var first = document.querySelector('#p-' + name + ' input:not([type=hidden])');
        if (first && window.innerWidth > 768) { setTimeout(function () { first.focus(); }, 180); }
    }
    Array.prototype.forEach.call(tabs, function (t) {
        t.addEventListener('click', function () { show(t.getAttribute('data-tab'), true); });
        t.addEventListener('keydown', function (e) {
            var list = Array.prototype.slice.call(tabs), i = list.indexOf(t);
            if (e.key === 'ArrowRight') { list[(i + 1) % list.length].click(); list[(i + 1) % list.length].focus(); }
            if (e.key === 'ArrowLeft') { list[(i + list.length - 1) % list.length].click(); list[(i + list.length - 1) % list.length].focus(); }
        });
    });
    Array.prototype.forEach.call(document.querySelectorAll('[data-go]'), function (a) {
        a.addEventListener('click', function (e) { e.preventDefault(); show(a.getAttribute('data-go'), true); });
    });
    window.addEventListener('resize', function () {
        var cur = document.querySelector('.pb-tabs [aria-selected=true]');
        if (cur && ink) { ink.style.width = cur.offsetWidth + 'px'; ink.style.transform = 'translateX(' + cur.offsetLeft + 'px)'; }
    });

    // Show / hide password.
    Array.prototype.forEach.call(document.querySelectorAll('.pb-eye'), function (b) {
        b.addEventListener('click', function () {
            var i = b.previousElementSibling, hidden = i.type === 'password';
            i.type = hidden ? 'text' : 'password';
            b.textContent = hidden ? 'Hide' : 'Show';
        });
    });

    // Password strength.
    var rp = document.getElementById('regPass'), meter = document.getElementById('regMeter');
    if (rp && meter) {
        rp.addEventListener('input', function () {
            var v = rp.value, s = 0;
            if (v.length >= 8) { s++; } if (v.length >= 12) { s++; }
            if (/[A-Z]/.test(v) && /[a-z]/.test(v)) { s++; } if (/\d/.test(v)) { s++; } if (/[^A-Za-z0-9]/.test(v)) { s++; }
            meter.style.width = (s * 20) + '%';
            meter.style.background = s <= 2 ? '#f06548' : (s <= 3 ? '#f7b84b' : '#0ab39c');
        });
    }

    // Time zone and language for the new account's region settings.
    try { Array.prototype.forEach.call(document.querySelectorAll('.js-tz'), function (i) { i.value = Intl.DateTimeFormat().resolvedOptions().timeZone || ''; }); } catch (e) {}
    Array.prototype.forEach.call(document.querySelectorAll('.js-lang'), function (i) { i.value = navigator.language || ''; });

    // Run the answer from the server: show the message, follow a redirect.
    function answer(html) {
        var box = document.createElement('div');
        box.innerHTML = html;
        var go = html.match(/window\.location\.href\s*=\s*("(?:[^"\\]|\\.)*")/);
        Array.prototype.forEach.call(box.querySelectorAll('script'), function (s) { s.remove(); });
        msg.innerHTML = box.innerHTML;
        if (go) { setTimeout(function () { location.href = JSON.parse(go[1]); }, 350); return true; }
        return false;
    }

    Array.prototype.forEach.call(document.querySelectorAll('.pb-panel'), function (form) {
        form.addEventListener('submit', function (e) {
            e.preventDefault();
            if (form.getAttribute('data-external')) { location.href = form.getAttribute('data-external'); return; }
            if (!form.reportValidity()) { return; }
            var btn = form.querySelector('.pb-btn');
            btn.classList.add('loading');
            btn.disabled = true;
            msg.innerHTML = '';
            var done = function (redirecting) { if (!redirecting) { btn.classList.remove('loading'); btn.disabled = false; } };
            fetch(form.getAttribute('data-token'), { credentials: 'same-origin', cache: 'no-store' })
                .then(function (r) { return r.json(); })
                .then(function (t) {
                    var data = new FormData(form);
                    data.set('csrf_token', t.token);
                    return fetch(form.getAttribute('data-url'), { method: 'POST', body: data, credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-Token': t.token } });
                })
                .then(function (r) { return r.text(); })
                .then(function (html) {
                    // Some answers are JSON ({status, message}).
                    if (/^\s*\{/.test(html)) { try { var j = JSON.parse(html); html = '<p class="alert alert-' + (j.status === 'success' ? 'success' : 'danger') + '">' + String(j.message).replace(/</g, '&lt;') + '</p>'; } catch (x) {} }
                    done(answer(html));
                })
                .catch(function () { msg.innerHTML = '<p class="alert alert-danger">Could not connect. Please check your internet and try again.</p>'; done(false); });
        });
    });

    // Sign-up form: the e-mail is saved as soon as it is typed, so a sign-up left half way can get one reminder.
    (function () {
        var form = document.getElementById('p-register');
        if (!form || !form.elements.email) { return; }
        var last = '';
        var save = function () {
            var em = String(form.elements.email.value || '').trim().toLowerCase();
            if (!/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(em) || em === last) { return; }
            last = em;
            fetch(form.getAttribute('data-token'), { credentials: 'same-origin', cache: 'no-store' })
                .then(function (r) { return r.json(); })
                .then(function (t) {
                    var d = new FormData();
                    d.set('email', em);
                    d.set('name', form.elements.name ? form.elements.name.value : '');
                    d.set('csrf_token', t.token);
                    return fetch(<?= json_encode(main_url() . '/dashboard/login/signup-start.php') ?>, { method: 'POST', body: d, credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-Token': t.token } });
                })
                .catch(function () {});
        };
        form.elements.email.addEventListener('change', save);
        form.elements.email.addEventListener('blur', save);
        if (form.elements.password) { form.elements.password.addEventListener('focus', save); }
    })();

    show(<?= json_encode($authTab) ?>, false);
    document.documentElement.classList.add('ready');
})();
</script>
<script src="<?= e(main_url()) ?>/assets/js/pb-pwa.js?v=<?= (int) @filemtime(PB_ROOT . '/assets/js/pb-pwa.js') ?>" data-sw="<?= e($pbAppBase) ?>/sw.js" data-scope="<?= e($pbAppBase) ?>/" data-name="<?= e($site) ?>"></script>
</body>
</html>
