<?php
include_once __DIR__ . '/db.php';

// Must be logged in as a partner.
if (!is_logged_in() || empty($_SESSION['user']['partner_id'])) {
    safe_redirect(base_url() . '/login');
}

// Bind the session to the browser.
if (($_SESSION['user_agent'] ?? '') !== ($_SERVER['HTTP_USER_AGENT'] ?? '')) {
    logout_session();
    safe_redirect(base_url() . '/login');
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

// Loads (and re-checks) the partner permissions; logs out a disabled partner.
partner_permissions();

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
$pbMenu = [
    ['projects', 'all-projects', 'All Projects'],
    ['addprojects', 'add-project', 'Add Project'],
    ['vendors', 'all-vendors', 'My Vendors'],
    ['addvendors', 'add-vendor', 'Add Vendor'],
    ['leads', 'vendor-reports', 'Leads'],
];
?>
<!doctype html>
<html lang="en" data-layout="vertical" data-topbar="light" data-sidebar="dark" data-sidebar-size="lg"
    data-sidebar-image="none" data-preloader="disable">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, viewport-fit=cover">
    <title>Partner Dashboard | Manage Projects, Vendors &amp; Results</title>
    <meta name="robots" content="noindex, nofollow">
    <link rel="icon" type="image/png" sizes="32x32" href="<?= e(main_url()) ?>/assets/icons/favicon-32.png?v=<?= (int) @filemtime(PB_ROOT . '/assets/icons/favicon-32.png') ?>">
    <link rel="icon" type="image/png" sizes="96x96" href="<?= e(main_url()) ?>/assets/icons/favicon-96.png?v=<?= (int) @filemtime(PB_ROOT . '/assets/icons/favicon-96.png') ?>">
    <link rel="icon" type="image/png" sizes="192x192" href="<?= e(main_url()) ?>/assets/icons/favicon-192.png?v=<?= (int) @filemtime(PB_ROOT . '/assets/icons/favicon-96.png') ?>">
    <link rel="apple-touch-icon" href="<?= e(base_url()) ?>/assets/icons/apple-touch-icon.png?v=<?= (int) @filemtime(PB_ROOT . '/assets/icons/favicon-32.png') ?>">
    <link rel="manifest" href="<?= e(app_base()) ?>/manifest.json">
    <meta name="theme-color" content="#0057fc">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="apple-mobile-web-app-title" content="<?= e(setting('site_name')) ?>">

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
    <script src="<?= e(base_url()) ?>/assets/js/layout.js"></script>
    <link href="<?= e(base_url()) ?>/assets/css/bootstrap.min.css" rel="stylesheet" type="text/css" />
    <link href="<?= e(base_url()) ?>/assets/css/icons.min.css" rel="stylesheet" type="text/css" />
    <link href="<?= e(base_url()) ?>/assets/css/app.min.css" rel="stylesheet" type="text/css" />
    <link href="<?= e(base_url()) ?>/assets/css/custom.min.css" rel="stylesheet" type="text/css" />
    <link rel="stylesheet" href="<?= e(base_url()) ?>/assets/css/style.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js" integrity="sha256-/xUj+3OJU5yExlq6GSYGSHk7tPXikynS7ogEvDej/m4=" crossorigin="anonymous"></script>
    <link rel="stylesheet" href="<?= e(main_url()) ?>/dashboard/assets/css/pb-ui.css?v=<?= (int) @filemtime(PB_ROOT . '/dashboard/assets/css/pb-ui.css') ?>">
</head>

<body>
    <div id="layout-wrapper">

        <header id="page-topbar">
            <div class="layout-width">
                <div class="navbar-header">
                    <div class="d-flex">
                        <button type="button" class="btn btn-sm px-3 fs-16 header-item vertical-menu-btn topnav-hamburger shadow-none" id="topnav-hamburger-icon">
                            <i class="ri-menu-2-line pb-burger-ico" aria-hidden="true"></i><span class="hamburger-icon d-none" aria-hidden="true"></span><span class="visually-hidden">Menu</span>
                        </button>
                        <a href="<?= e(app_url('')) ?>" class="pb-m-logo d-md-none" aria-label="Home"><img src="<?= e(storage_url($hlogo)) ?>" alt="<?= e(setting('site_name')) ?>"></a>
                    </div>

                    <div class="d-flex align-items-center">
                        <div class="ms-1 header-item">
                            <button type="button" class="btn btn-sm btn-soft-primary rounded-pill pb-install-chip d-none" data-pb-install hidden title="Install this panel as an app">
                                <i class="ri-download-2-line"></i><span class="d-none d-md-inline ms-1">Install app</span></button>
                        </div>
                        <div class="ms-1 header-item d-none d-sm-flex">
                            <button type="button" class="btn btn-icon btn-topbar btn-ghost-secondary rounded-circle shadow-none" data-toggle="fullscreen">
                                <i class='bx bx-fullscreen fs-22'></i>
                            </button>
                        </div>
                        <div class="ms-1 header-item d-none d-sm-flex">
                            <button type="button" class="btn btn-icon btn-topbar btn-ghost-secondary rounded-circle light-dark-mode shadow-none">
                                <i class='bx bx-moon fs-22'></i>
                            </button>
                        </div>

                        <div class="dropdown ms-sm-3 header-item topbar-user">
                            <button type="button" class="btn shadow-none" id="page-header-user-dropdown" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                <span class="d-flex align-items-center">
                                    <span class="pb-avatar pb-avatar-sm header-profile-user"><?= e(strtoupper(mb_substr((string) ($pbUserName ?: "U"), 0, 1))) ?></span>
                                    <span class="text-start ms-xl-2">
                                        <span class="d-none d-xl-inline-block ms-1 fw-medium user-name-text"><?= e($pbUserName) ?></span>
                                        <span class="d-none d-xl-block ms-1 fs-12 user-name-sub-text">Partner</span>
                                    </span>
                                </span>
                            </button>
                            <div class="dropdown-menu dropdown-menu-end">
                                <h6 class="dropdown-header">Welcome <?= e($pbUserName) ?>!</h6>
                                <div class="dropdown-divider"></div>
                                <form method="POST" action="<?= e(base_url()) ?>/login/logout.php">
                                    <button type="submit" name="logout" class="dropdown-item"><i class="mdi mdi-logout text-muted fs-16 align-middle me-1"></i> <span class="align-middle">Logout</span></button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </header>

        <div class="app-menu navbar-menu">
            <div class="navbar-brand-box bg-white">
                <?php foreach (['logo-dark', 'logo-light'] as $pbLogoClass): ?>
                <a href="<?= e(base_url()) ?>/" class="logo <?= $pbLogoClass ?>">
                    <span class="logo-sm"><img src="<?= e(storage_url($hlogo)) ?>" alt="logo" style="max-width: 100%; max-height: 100%; object-fit: contain;"></span>
                    <span class="logo-lg"><img src="<?= e(storage_url($hlogo)) ?>" alt="logo" style="max-width: 100%; max-height: 100%; object-fit: contain;"></span>
                </a>
                <?php endforeach; ?>
                <button type="button" class="btn btn-sm p-0 fs-20 header-item float-end btn-vertical-sm-hover" id="vertical-hover">
                    <i class="ri-record-circle-line"></i>
                </button>
            </div>
            <div id="scrollbar">
                <div class="container-fluid">
                    <div id="two-column-menu"></div>
                    <ul class="navbar-nav" id="navbar-nav">
                        <?php
                        // Flat menu: every page the partner may open is one tap away.
                        $pbIcons = ['projects' => 'ri-folder-chart-line', 'addprojects' => 'ri-add-circle-line', 'vendors' => 'ri-store-2-line',
                            'addvendors' => 'ri-user-add-line', 'leads' => 'ri-line-chart-line'];
                        $pbCurrent = trim((string) parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH), '/');
                        $pbHomePath = trim((string) parse_url(base_url(), PHP_URL_PATH), '/');
                        ?>
                        <li class="menu-title"><span>Workspace</span></li>
                        <li class="nav-item">
                            <a class="nav-link menu-link<?= $pbCurrent === $pbHomePath ? ' active' : '' ?>" href="<?= e(base_url()) ?>/">
                                <i class="ri-home-5-line"></i> <span>Home</span>
                            </a>
                        </li>
                        <?php foreach ($pbMenu as $pbItem): if (checkPermission('module', $pbItem[0])):
                            $pbActive = substr($pbCurrent, -strlen($pbItem[1])) === $pbItem[1]; ?>
                        <li class="nav-item">
                            <a class="nav-link menu-link<?= $pbActive ? ' active' : '' ?>" href="<?= e(base_url() . '/' . $pbItem[1]) ?>">
                                <i class="<?= e($pbIcons[$pbItem[0]] ?? 'ri-arrow-right-s-line') ?>"></i> <span><?= e($pbItem[2]) ?></span>
                            </a>
                        </li>
                        <?php endif; endforeach; ?>
                        <li class="nav-item">
                            <form method="POST" action="<?= e(base_url()) ?>/login/logout.php" class="mt-4 mb-4 mx-3 pb-logout">
                                <button type="submit" name="logout" value="1" class="btn btn-danger w-100"><i class="ri-logout-box-r-line"></i> <span class="pb-lo-txt">Log out</span></button>
                            </form>
                        </li>
                    </ul>
                </div>
            </div>
            <div class="sidebar-background"></div>
        </div>
        <div class="vertical-overlay"></div>

        <div class="main-content">
<?php require PB_ROOT . '/includes/pages/panel-notices.php'; ?>
