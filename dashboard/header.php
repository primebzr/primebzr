<?php
include_once __DIR__ . '/db.php';

// Must be logged in as a dashboard user (partners use the partner panel).
if (!is_logged_in() || !empty($_SESSION['user']['partner_id'])) {
    safe_redirect(base_url() . '/dashboard/login');
}
// Background work (daily summaries, webhook retries) at most every 5 minutes, after the page is sent.
if (function_exists('pro_tick')) { pb_defer(function () { pro_tick(); }); }

// Bind the session to the browser: a stolen cookie used from another browser is rejected.
if (($_SESSION['user_agent'] ?? '') !== ($_SERVER['HTTP_USER_AGENT'] ?? '')) {
    logout_session();
    safe_redirect(base_url() . '/dashboard/login');
}

// Rotate the session id every 5 minutes.
if (time() - (int) ($_SESSION['last_regenerate'] ?? 0) > 300) {
    session_regenerate_id(true);
    $_SESSION['last_regenerate'] = time();
}

// Block scrapers / site copiers.
$pbAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';
foreach (['HTTrack', 'Wget', 'curl', 'SiteSucker', 'WebCopier', 'Scrapy', 'Bot', 'spider', 'crawler',
          'Archive.org', 'facebookexternalhit', 'ia_archiver', 'Screaming Frog', 'Netcraft', 'Nutch', 'Grapeshot'] as $pbBlocked) {
    if ($pbAgent === '' || strpos($pbAgent, $pbBlocked) !== false) {
        http_response_code(403);
        exit('Access forbidden.');
    }
}

// A CSV download (?export=csv) only needs the checks above, not the page layout.
if (!empty($pbExportOnly)) {
    return;
}

$hlogo = $fav = $cp = '';
$pbResult = $conn->query('SELECT headerlogo, favicon, contactperson FROM contactdetails LIMIT 1');
if ($pbRow = $pbResult->fetch_assoc()) {
    $hlogo = $pbRow['headerlogo'];
    $fav = $pbRow['favicon'];
    $cp = $pbRow['contactperson'];
}
$pbUserName = $_SESSION['user']['name'] ?? '';
?>
<!doctype html>
<html lang="en" data-layout="vertical" data-topbar="light" data-sidebar="dark" data-sidebar-size="lg"
    data-sidebar-image="none" data-preloader="disable">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, viewport-fit=cover">
    <title>Dashboard | Manage Projects, Vendors &amp; Results</title>
    <meta name="description" content="Manage survey projects, vendors, redirects and live reports in one dashboard. Start free – no card needed.">
    <meta name="keywords" content="survey dashboard, free survey tool, manage vendors, online survey system, project tracking, Prime Bzr, vendor management, survey software, survey data analysis">
    <meta name="author" content="Prime Bzr">
    <meta name="robots" content="noindex, nofollow">

    <meta property="og:title" content="<?= e(setting('site_name')) ?> | Dashboard">
    <meta property="og:description" content="Manage surveys, vendors, and results easily with our free dashboard. Perfect for marketers, researchers &amp; businesses.">
    <meta property="og:image" content="<?= e(pb_share_image()[0]) ?>">
    <meta property="og:url" content="<?= e(base_url()) ?>">
    <meta property="og:type" content="website">

    <link rel="icon" type="image/png" sizes="32x32" href="<?= e(main_url()) ?>/assets/icons/favicon-32.png?v=<?= (int) @filemtime(PB_ROOT . '/assets/icons/favicon-32.png') ?>">
    <link rel="icon" type="image/png" sizes="96x96" href="<?= e(main_url()) ?>/assets/icons/favicon-96.png?v=<?= (int) @filemtime(PB_ROOT . '/assets/icons/favicon-96.png') ?>">
    <link rel="icon" type="image/png" sizes="192x192" href="<?= e(main_url()) ?>/assets/icons/favicon-192.png?v=<?= (int) @filemtime(PB_ROOT . '/assets/icons/favicon-96.png') ?>">
    <link rel="apple-touch-icon" href="<?= e(main_url()) ?>/assets/icons/apple-touch-icon.png?v=<?= (int) @filemtime(PB_ROOT . '/assets/icons/favicon-32.png') ?>">
    <link rel="manifest" href="<?= e(app_base()) ?>/manifest.json">
    <meta name="theme-color" content="#0057fc">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="apple-mobile-web-app-title" content="<?= e(setting('site_name')) ?>">

    <!-- DataTables CSS -->
    <link rel="stylesheet" href="https://cdn.datatables.net/1.11.5/css/dataTables.bootstrap5.min.css" />
    <link rel="stylesheet" href="https://cdn.datatables.net/responsive/2.2.9/css/responsive.bootstrap.min.css" />
    <link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.2.2/css/buttons.dataTables.min.css">

    <script>/* The theme the user picked (light / dark) stays until they switch it back. */
    (function () { try {
        var h = document.documentElement, t = localStorage.getItem('pb-theme') === 'dark' ? 'dark' : 'light';
        h.setAttribute('data-bs-theme', t); sessionStorage.setItem('data-bs-theme', t);
        // layout.js reloads the page when this saved copy differs from the <html> attributes (even in key order),
        // so store an exact copy of them, in the same order, after the theme is set.
        if (sessionStorage.getItem('defaultAttribute')) {
            var a = {};
            Array.prototype.forEach.call(h.attributes, function (x) { a[x.nodeName] = x.nodeValue; });
            sessionStorage.setItem('defaultAttribute', JSON.stringify(a));
        }
        document.addEventListener('click', function (e) {
            if (e.target.closest && e.target.closest('.light-dark-mode')) {
                setTimeout(function () { localStorage.setItem('pb-theme', h.getAttribute('data-bs-theme') === 'dark' ? 'dark' : 'light'); }, 0);
            }
        }, true);
    } catch (e) {} })();</script>
    <script src="<?= base_url() ?>/dashboard/assets/js/layout.js"></script>
    <link href="<?= base_url() ?>/dashboard/assets/css/bootstrap.min.css" rel="stylesheet" type="text/css" />
    <link href="<?= base_url() ?>/dashboard/assets/css/icons.min.css" rel="stylesheet" type="text/css" />
    <link href="<?= base_url() ?>/dashboard/assets/css/app.min.css" rel="stylesheet" type="text/css" />
    <link href="<?= base_url() ?>/dashboard/assets/css/custom.min.css" rel="stylesheet" type="text/css" />
    <link rel="stylesheet" href="<?= base_url() ?>/dashboard/assets/css/style.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js" integrity="sha256-/xUj+3OJU5yExlq6GSYGSHk7tPXikynS7ogEvDej/m4=" crossorigin="anonymous"></script>
    <link rel="stylesheet" href="<?= e(main_url()) ?>/dashboard/assets/css/pb-ui.css?v=<?= (int) @filemtime(PB_ROOT . '/dashboard/assets/css/pb-ui.css') ?>">
</head>

<body>

    <!-- Begin page -->
    <div id="layout-wrapper">

        <header id="page-topbar">
            <div class="layout-width">
                <div class="navbar-header">
                    <div class="d-flex">
                        <button type="button"
                            class="btn btn-sm px-3 fs-16 header-item vertical-menu-btn topnav-hamburger shadow-none"
                            id="topnav-hamburger-icon">
                            <i class="ri-menu-2-line pb-burger-ico" aria-hidden="true"></i><span class="hamburger-icon d-none" aria-hidden="true"></span><span class="visually-hidden">Menu</span>
                        </button>
                        <a href="<?= e(base_url()) ?>/dashboard" class="pb-m-logo d-md-none" aria-label="Home"><?= brand_logo_img($hlogo, false, false) ?></a>
                    </div>

                    <div class="d-flex align-items-center">

                        <?php if (!is_superadmin() && current_plan() === 'free'): ?>
                        <a href="<?= e(main_url()) ?>/dashboard/billing?plan=pro" class="pb-free-pill ms-1" title="You are on the Free plan"><i class="ri-vip-crown-2-fill"></i> <span>Free · Upgrade</span></a>
                        <?php endif; ?>
                        <div class="ms-1 header-item">
                            <button type="button" class="btn btn-sm btn-soft-primary rounded-pill pb-install-chip d-none" data-pb-install hidden title="Install this panel as an app">
                                <i class="ri-download-2-line"></i><span class="d-none d-md-inline ms-1">Install app</span></button>
                        </div>
                        <div class="ms-1 header-item d-none d-sm-flex">
                            <button type="button"
                                class="btn btn-icon btn-topbar btn-ghost-secondary rounded-circle shadow-none"
                                data-toggle="fullscreen">
                                <i class='bx bx-fullscreen fs-22'></i>
                            </button>
                        </div>

                        <div class="ms-1 header-item d-none d-sm-flex">
                            <button type="button"
                                class="btn btn-icon btn-topbar btn-ghost-secondary rounded-circle light-dark-mode shadow-none">
                                <i class='bx bx-moon fs-22'></i>
                            </button>
                        </div>

                        <div class="dropdown ms-sm-3 header-item topbar-user">
                            <button type="button" class="btn shadow-none" id="page-header-user-dropdown"
                                data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                <span class="d-flex align-items-center">
                                    <span class="pb-avatar pb-avatar-sm header-profile-user"><?= e(strtoupper(mb_substr((string) ($pbUserName ?: "U"), 0, 1))) ?></span>
                                    <span class="text-start ms-xl-2">
                                        <span class="d-none d-xl-inline-block ms-1 fw-medium user-name-text"><?= e($pbUserName) ?></span>
                                        <span class="d-none d-xl-block ms-1 fs-12 user-name-sub-text"><?= e(role_label($_SESSION['user']['role'] ?? 2)) ?><?= is_impersonating() ? ' (viewing)' : '' ?></span>
                                    </span>
                                </span>
                            </button>
                            <div class="dropdown-menu dropdown-menu-end">
                                <h6 class="dropdown-header">Welcome <?= e($pbUserName) ?>!</h6>
                                <div class="dropdown-divider"></div>
                                <a class="dropdown-item" href="<?= e(is_superadmin() && !is_impersonating() ? base_url() . '/dashboard/superadmin/settings?tab=account' : base_url() . '/dashboard/profile') ?>"><i
                                        class="ri-user-settings-line text-muted fs-16 align-middle me-1"></i> <span
                                        class="align-middle">My account &amp; password</span></a>
                                <form method="POST" action="<?= base_url() ?>/dashboard/login/logout.php">
                                    <button type="submit" name="logout" class="dropdown-item"> <i
                                            class="mdi mdi-logout text-muted fs-16 align-middle me-1"></i> <span
                                            class="align-middle" data-key="t-logout">Logout</span></button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </header>

        <!-- ========== App Menu ========== -->
        <div class="app-menu navbar-menu">
            <!-- LOGO -->
            <div class="navbar-brand-box bg-white">
                <a href="<?= base_url() ?>/dashboard" class="logo logo-dark">
                    <span class="logo-sm">
                        <?= brand_logo_img($hlogo, true) ?>
                    </span>
                    <span class="logo-lg">
                        <?= brand_logo_img($hlogo) ?>
                    </span>
                </a>
                <a href="<?= base_url() ?>/dashboard" class="logo logo-light">
                    <span class="logo-sm">
                        <?= brand_logo_img($hlogo, true) ?>
                    </span>
                    <span class="logo-lg">
                        <?= brand_logo_img($hlogo) ?>
                    </span>
                </a>
                <button type="button" class="btn btn-sm p-0 fs-20 header-item float-end btn-vertical-sm-hover"
                    id="vertical-hover">
                    <i class="ri-record-circle-line"></i>
                </button>
            </div>
            <div id="scrollbar">
                <div class="container-fluid">

                    <div id="two-column-menu"></div>
                    <ul class="navbar-nav" id="navbar-nav">
                    <?php
                    // The Super Admin runs the platform and the website, so they get only those tools.
                    // To see or fix a customer's projects, use "Login as" on the Customers page.
                    $pbIsPlatformAdmin = is_superadmin() && !is_impersonating();
                    if ($pbIsPlatformAdmin) {
                        $pbMenuSections = [
                            'Platform' => [
                                ['superadmin/', 'ri-dashboard-3-line', 'Overview'],
                                ['superadmin/users', 'ri-team-line', 'Customers'],
                                ['superadmin/support', 'ri-customer-service-2-line', 'Support inbox', support_open_count()],
                                ['superadmin/enquiries', 'ri-mail-unread-line', 'Website enquiries', (int) db_value("SELECT COUNT(*) FROM website_enquiries WHERE status = 'new'")],
                                ['superadmin/mails', 'ri-mail-send-line', 'Customer mails', (int) db_value("SELECT COUNT(*) FROM mail_log WHERE status = 'failed' AND created_at >= ?", 'i', [time() - 7 * 86400])],
                                ['superadmin/payments', 'ri-bank-card-line', 'Payments & Plans', (int) db_value('SELECT COUNT(*) FROM payments WHERE status = 0')],
                                ['superadmin/partners', 'ri-user-shared-line', 'Partner logins'],
                                ['superadmin/licenses', 'ri-key-2-line', 'Sell dashboard'],
                                ['superadmin/invoices', 'ri-bill-line', 'Invoices'],
                                ['superadmin/plugins', 'ri-plug-line', 'Plugins & updates'],
                                ['superadmin/activity', 'ri-shield-check-line', 'Activity & Security'],
                                ['superadmin/claude-help', 'ri-robot-2-line', 'Claude Help', (int) db_value("SELECT COUNT(*) FROM claude_help WHERE status IN ('open', 'working')")],
                            ],
                            'Website' => [
                                ['superadmin/settings', 'ri-settings-4-line', 'Site Settings'],
                                ['add-blogs', 'ri-article-line', 'Blogs & SEO'],
                                ['superadmin/festivals', 'ri-gift-line', 'Festivals & offers'],
                            ],
                        ];
                    } else {
                        $pbMenuSections = [
                            'Workspace' => [
                                ['', 'ri-home-5-line', 'Home'],
                                ['all-projects', 'ri-folder-chart-line', 'All Projects'],
                                ['add-project', 'ri-add-circle-line', 'Add Project'],
                                ['all-vendors', 'ri-store-2-line', 'My Vendors'],
                                ['add-vendor', 'ri-user-add-line', 'Add Vendor'],
                                ['vendor-reports', 'ri-line-chart-line', 'Leads'],
                                ['add-partner', 'ri-user-shared-2-line', 'Add Partner'],
                            ],
                            // Pro tools: everyone sees them; Free accounts get the upgrade card inside.
                            'Grow' => [
                                ['vendor-scorecard', 'ri-medal-line', 'Vendor scorecard', 0, 1],
                                ['profit', 'ri-funds-line', 'Profit view', 0, 1],
                                ['fraud-shield', 'ri-shield-flash-line', 'Fraud shield', 0, 1],
                                ['client-links', 'ri-file-list-3-line', 'Client links & invoices', 0, 1],
                                ['alerts', 'ri-notification-badge-line', 'Alerts & automation', 0, 1],
                                ['team', 'ri-team-line', 'Team & approvals', is_pro() ? pending_approvals_count(current_user_id()) : 0, 1],
                                ['developers', 'ri-code-s-slash-line', 'API & webhooks', 0, 1],
                            ],
                            'Account' => [
                                ['billing', 'ri-vip-crown-2-line', 'Plan & Billing'],
                                ['profile', 'ri-user-settings-line', 'Profile & Password'],
                                ['support', 'ri-customer-service-2-line', 'Help & Support'],
                            ],
                        ];
                        if (pb_licensed()) {
                            // A sold copy: no plans, billing or PrimeBzr support; the owner sets their own brand and takes backups.
                            $pbMenuSections['Account'] = [
                                ['profile', 'ri-user-settings-line', 'Profile & Password'],
                                ['branding', 'ri-palette-line', 'Branding'],
                                ['backup', 'ri-database-2-line', 'Backup'],
                            ];
                            if (pb_is_owner()) {
                                // Plugins page, then the pages of the plugins that are running.
                                $pbMenuSections['Plugins'] = array_merge([['plugins', 'ri-store-2-line', 'Plugin store']], pb_plugin_menu());
                            }
                            if (!pb_partner_enabled()) {
                                $pbMenuSections['Workspace'] = array_values(array_filter($pbMenuSections['Workspace'], function ($i) { return $i[0] !== 'add-partner'; }));
                                $pbMenuSections['Grow'] = array_values(array_filter($pbMenuSections['Grow'], function ($i) { return $i[0] !== 'team'; }));
                            }
                        } elseif (setting('referral_enabled') === '1') {
                            array_splice($pbMenuSections['Account'], 1, 0, [['referrals', 'ri-gift-line', 'Refer & earn']]);
                        }
                    }
                    $pbCurrent = trim(str_replace('.php', '', (string) parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH)), '/');
                    foreach ($pbMenuSections as $pbSection => $pbItems): ?>
                        <li class="menu-title"><span><?= e($pbSection) ?></span></li>
                        <?php foreach ($pbItems as $pbItem):
                            $pbHref = base_url() . '/dashboard/' . $pbItem[0];
                            $pbPath = trim('dashboard/' . $pbItem[0], '/');
                            $pbActive = substr($pbCurrent, -strlen($pbPath)) === $pbPath; ?>
                        <li class="nav-item">
                            <a class="nav-link menu-link<?= $pbActive ? ' active' : '' ?>" href="<?= e($pbHref) ?>">
                                <i class="<?= e($pbItem[1]) ?>"></i> <span><?= e($pbItem[2]) ?></span><?php if (!empty($pbItem[4]) && !is_pro()): ?> <span class="pb-pro-tag ms-auto">PRO</span><?php endif; ?><?php if (!empty($pbItem[3])): ?> <span class="badge bg-danger rounded-pill ms-auto"><?= (int) $pbItem[3] ?></span><?php endif; ?>
                            </a>
                        </li>
                        <?php endforeach; ?>
                    <?php endforeach; ?>
                        <?php if ($pbIsPlatformAdmin): ?>
                        <li class="nav-item">
                            <a class="nav-link menu-link" href="<?= e(main_url()) ?>/" target="_blank" rel="noopener" data-no-pjax>
                                <i class="ri-global-line"></i> <span>View website</span>
                            </a>
                        </li>
                        <?php endif; ?>
                        <?php if (!is_superadmin() && current_plan() === 'free'): ?>
                        <li class="nav-item pb-side-up-li">
                            <a href="<?= e(main_url()) ?>/dashboard/billing?plan=pro" class="pb-side-up">
                                <span class="pb-side-up-ico"><i class="ri-vip-crown-2-fill"></i></span>
                                <span class="pb-side-up-txt"><b>You are on Free</b><small>Go Pro: no limits, CSV export</small></span>
                                <span class="pb-side-up-btn">Upgrade</span>
                            </a>
                        </li>
                        <?php endif; ?>
                        <li class="nav-item">
                            <form method="POST" action="<?= e(base_url()) ?>/dashboard/login/logout.php" class="mt-4 mb-4 mx-3 pb-logout">
                                <button type="submit" name="logout" value="1" class="btn btn-danger w-100"><i class="ri-logout-box-r-line"></i> <span class="pb-lo-txt">Log out</span></button>
                            </form>
                        </li>
                    </ul>
                </div>
                <!-- Sidebar -->
            </div>

            <div class="sidebar-background"></div>
        </div>
        <!-- Left Sidebar End -->
        <!-- Vertical Overlay-->
        <div class="vertical-overlay"></div>

        <!-- ============================================================== -->
        <!-- Start right Content here -->
        <!-- ============================================================== -->
        <div class="main-content">
<?php require PB_ROOT . '/includes/pages/panel-notices.php'; ?>
