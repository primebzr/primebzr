<?php
/*
 * Public website header: SEO meta, Open Graph, JSON-LD, analytics and the top menu.
 * Pages may set before including: $page_name (seo row), $page_title, $page_description,
 * $page_keywords, $page_image, $og_type, $page_jsonld (array of JSON-LD objects), $page_noindex.
 */
require_once __DIR__ . '/dashboard/db.php';

// Maintenance mode: visitors see a short notice; logged-in Super Admin still sees the site.
if (setting('maintenance_mode') === '1' && !is_superadmin()) {
    http_response_code(503);
    header('Retry-After: 3600');
    echo '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>'
        . e(setting('site_name')) . ' - back soon</title><meta name="robots" content="noindex"><style>body{margin:0;min-height:100vh;display:flex;align-items:center;justify-content:center;font-family:system-ui,Arial,sans-serif;background:linear-gradient(135deg,#0057fc,#7527eb);color:#fff;text-align:center;padding:24px}h1{font-size:2.2rem;margin:0 0 .5rem}p{opacity:.85}a{color:#fff}</style></head><body><div><h1>We will be back shortly</h1><p>'
        . e(setting('site_name')) . ' is getting an upgrade. Your dashboards and survey links keep working.</p><p><a href="' . e(main_url()) . '/dashboard/login">Go to dashboard login</a></p></div></body></html>';
    exit;
}

$contact = ['favicon' => '', 'headerlogo' => '', 'footerlogo' => ''];
$pbRes = $conn->query('SELECT * FROM contactdetails LIMIT 1');
if ($pbRow = $pbRes->fetch_assoc()) {
    $contact = $pbRow;
}
$seo = [];
if (!empty($page_name)) {
    $pbStmt = $conn->prepare('SELECT title, description, keywords, canonical FROM seo WHERE page_name = ? LIMIT 1');
    $pbStmt->bind_param('s', $page_name);
    $pbStmt->execute();
    $seo = $pbStmt->get_result()->fetch_assoc() ?: [];
    $pbStmt->close();
}
$pbSite = (string) setting('site_name');
$pbTitle = !empty($seo['title']) ? $seo['title'] : (isset($page_title) ? $page_title : $pbSite . ' – Survey Project & Vendor Management Dashboard (Free Plan)');
$pbDescription = !empty($seo['description']) ? $seo['description'] : (isset($page_description) ? $page_description
    : 'Run survey projects, vendors, redirects and live reports from one dashboard. Free plan for beginners, powerful tools for agencies. Start free – no card needed.');
// Google shows about 160 characters of a description: cut longer ones at a word, so the snippet ends cleanly.
$pbDescription = trim(preg_replace('/\s+/', ' ', (string) $pbDescription));
if (mb_strlen($pbDescription) > 160) {
    $pbCut = mb_substr($pbDescription, 0, 157);
    $pbSpace = mb_strrpos($pbCut, ' ');
    $pbDescription = preg_replace('/[\s,.;:&\x{2013}\x{2014}-]+$/u', '', mb_substr($pbCut, 0, $pbSpace > 100 ? $pbSpace : 157)) . '…';
}
$pbKeywords = !empty($seo['keywords']) ? $seo['keywords'] : (isset($page_keywords) ? $page_keywords
    : 'survey dashboard, survey project management, vendor management, survey redirects, panel management software, fieldwork tool, market research software india');
// Canonical = live site URL + the path of this request (without the install sub-folder twice).
$pbBasePath = rtrim((string) parse_url(main_url(), PHP_URL_PATH), '/');
$pbPath = (string) strtok($_SERVER['REQUEST_URI'] ?? '/', '?');
if ($pbBasePath !== '' && strpos($pbPath, $pbBasePath) === 0) {
    $pbPath = substr($pbPath, strlen($pbBasePath));
}
$pbCanonical = main_url() . ($pbPath === '' ? '/' : $pbPath);
if (!empty($seo['canonical']) && parse_url($seo['canonical'], PHP_URL_HOST) === parse_url(main_url(), PHP_URL_HOST)) {
    $pbCanonical = $seo['canonical'];
}
// A page can set its own canonical (the blog list does, for its clean URLs).
if (!empty($page_canonical)) {
    $pbCanonical = $page_canonical;
}
$pbFavicon = main_url() . '/assets/icons/favicon-32.png?v=' . (int) @filemtime(PB_ROOT . '/assets/icons/favicon-32.png');
$pbShare = isset($page_image) ? (is_array($page_image) ? $page_image : [$page_image, 0, 0]) : pb_share_image();
$pbImage = $pbShare[0];
$pbOgType = isset($og_type) ? $og_type : 'website';
$pbGa = preg_replace('/[^A-Za-z0-9-]/', '', (string) setting('google_analytics_id'));
$pbSocial = array_values(array_filter([setting('social_facebook'), setting('social_instagram'), setting('social_linkedin'), setting('social_twitter'), setting('social_youtube')]));

$pbLd = [[
    '@context' => 'https://schema.org', '@type' => 'Organization', 'name' => $pbSite, 'url' => main_url(),
    'logo' => storage_url($contact['headerlogo']), 'email' => setting('support_email'), 'telephone' => setting('support_phone'),
    'sameAs' => $pbSocial,
    // Main markets: the UK and the USA first, then India.
    'areaServed' => [['@type' => 'Country', 'name' => 'United Kingdom'], ['@type' => 'Country', 'name' => 'United States'], ['@type' => 'Country', 'name' => 'India']],
], [
    '@context' => 'https://schema.org', '@type' => 'WebSite', 'name' => $pbSite, 'url' => main_url(),
]];
if (!empty($page_jsonld) && is_array($page_jsonld)) {
    $pbLd = array_merge($pbLd, $page_jsonld);
}
$pbPhone = (string) setting('support_phone');
require_once PB_ROOT . '/includes/site-content.php';
// The page being viewed, to mark the matching menu item (and open its group on phones).
$pbHere = rtrim((string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH), '/');
$pbIsHere = function ($url, $prefix = false) use ($pbHere) {
    $path = rtrim((string) parse_url((string) $url, PHP_URL_PATH), '/');
    return $path !== '' && ($pbHere === $path || ($prefix && strpos($pbHere . '/', $path . '/') === 0));
};
$pbNav = [
    ['Features', main_url() . '/features'], ['Solutions', main_url() . '/solutions'], ['How it works', main_url() . '/how-it-works'],
    ['Pricing', main_url() . '/pricing'], ['Guides & Blog', main_url() . '/blog'],
];
// Drop-down menus (desktop) and sub-links (phone menu): [icon, title, short text, url].
$pbSub = ['Features' => [], 'Solutions' => []];
foreach (site_features() as $pbSlug => $pbF) {
    $pbSub['Features'][] = [$pbF['icon'], $pbF['name'], $pbF['short'], main_url() . '/features/' . $pbSlug];
}
foreach (site_solutions() as $pbSlug => $pbS) {
    $pbSub['Solutions'][] = [$pbS['icon'], $pbS['name'], $pbS['desc'], main_url() . '/solutions/' . $pbSlug];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pbTitle) ?></title>
    <meta name="description" content="<?= e($pbDescription) ?>">
    <meta name="keywords" content="<?= e($pbKeywords) ?>">
    <?php if (isset($pbPriceCurrency)) { echo pricing_currency_fix_script($pbPriceCurrency); } ?>
    <link rel="canonical" href="<?= e($pbCanonical) ?>">
    <meta name="author" content="<?= e($pbSite) ?>">
    <meta name="robots" content="<?= !empty($page_noindex) ? 'noindex, follow' : 'index, follow, max-image-preview:large' ?>">
    <meta name="theme-color" content="#0057fc">
    <?php if (setting('google_site_verification') !== ''): ?><meta name="google-site-verification" content="<?= e(setting('google_site_verification')) ?>"><?php endif; ?>
    <?php if (setting('bing_site_verification') !== ''): ?><meta name="msvalidate.01" content="<?= e(setting('bing_site_verification')) ?>"><?php endif; ?>

    <meta property="og:site_name" content="<?= e($pbSite) ?>">
    <meta property="og:title" content="<?= e($pbTitle) ?>">
    <meta property="og:description" content="<?= e($pbDescription) ?>">
    <meta property="og:image" content="<?= e($pbImage) ?>">
    <meta property="og:image:secure_url" content="<?= e($pbImage) ?>">
    <?php if ($pbShare[1] > 0): ?><meta property="og:image:type" content="image/jpeg">
    <meta property="og:image:width" content="<?= (int) $pbShare[1] ?>">
    <meta property="og:image:height" content="<?= (int) $pbShare[2] ?>"><?php endif; ?>
    <meta property="og:image:alt" content="<?= e($pbTitle) ?>">
    <meta property="og:url" content="<?= e($pbCanonical) ?>">
    <meta property="og:type" content="<?= e($pbOgType) ?>">
    <meta property="og:locale" content="en_GB">
    <meta property="og:locale:alternate" content="en_US">
    <meta property="og:locale:alternate" content="en_IN">

    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="<?= e($pbTitle) ?>">
    <meta name="twitter:description" content="<?= e($pbDescription) ?>">
    <meta name="twitter:image" content="<?= e($pbImage) ?>">
    <meta name="twitter:image:alt" content="<?= e($pbTitle) ?>">

    <link rel="icon" type="image/png" sizes="32x32" href="<?= e($pbFavicon) ?>">
    <link rel="icon" type="image/png" sizes="96x96" href="<?= e(main_url()) ?>/assets/icons/favicon-96.png?v=<?= (int) @filemtime(PB_ROOT . '/assets/icons/favicon-96.png') ?>">
    <link rel="icon" type="image/png" sizes="192x192" href="<?= e(main_url()) ?>/assets/icons/favicon-192.png?v=<?= (int) @filemtime(PB_ROOT . '/assets/icons/favicon-96.png') ?>">
    <link rel="apple-touch-icon" sizes="180x180" href="<?= e(main_url()) ?>/assets/icons/apple-touch-icon.png?v=<?= (int) @filemtime(PB_ROOT . '/assets/icons/favicon-32.png') ?>">
    <?php // No manifest on the public website: the app is installed from the login page and the dashboard only. ?>
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="apple-mobile-web-app-title" content="<?= e($pbSite) ?>">
    <link rel="alternate" type="application/rss+xml" title="<?= e($pbSite) ?> Guides" href="<?= e(main_url()) ?>/feed.xml">

    <link rel="preconnect" href="https://fonts.googleapis.com/">
    <link rel="preconnect" href="https://fonts.gstatic.com/" crossorigin>
    <link rel="stylesheet" href="<?= e(base_url()) ?>/assets/libs/line-awesome/css/line-awesome.min.css">
    <link rel="stylesheet" href="<?= e(base_url()) ?>/assets/libs/bootstrap/css/bootstrap.min.css">
    <link rel="stylesheet" href="<?= e(base_url()) ?>/assets/css/style.css">
    <link rel="stylesheet" href="<?= e(base_url()) ?>/assets/css/pb-site.css?v=<?= (int) @filemtime(__DIR__ . '/assets/css/pb-site.css') ?>">

    <?php foreach ($pbLd as $pbItem): ?>
    <script type="application/ld+json"><?= json_encode($pbItem, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?></script>
    <?php endforeach; ?>

    <?php if ($pbGa !== ''): ?>
    <script async src="https://www.googletagmanager.com/gtag/js?id=<?= e($pbGa) ?>"></script>
    <script>
      window.dataLayer = window.dataLayer || [];
      function gtag(){dataLayer.push(arguments);}
      gtag('js', new Date());
      gtag('config', <?= json_encode($pbGa) ?>);
    </script>
    <?php endif; ?>
</head>

    <body>
        <div id="wrapper">
            <?php if (!empty($page_checkout)): // Checkout pages (/pay): only the logo, no menu, so the customer is not pulled away from paying. ?>
            <header class="pb-checkout-head">
                <a href="<?= e(main_url()) ?>" title="<?= e($pbSite) ?>"><img src="<?= e(storage_url($contact['headerlogo'])) ?>" alt="<?= e($pbSite) ?> logo" height="38"></a>
                <span><i class="las la-lock"></i> Secure payment</span>
            </header>
            <?php else: ?>
            <header id="header" class="site-header is-transparent pb-header">
                <div class="container-fluid">
                    <div class="row flex-align-c inner">
                        <div class="col-lg-3 col-6">
                            <div class="header-left flex flex-align-c">
                                <div class="canvas-menu">
                                    <button type="button" class="pb-burger" aria-label="Open menu" aria-controls="pbDrawer" aria-expanded="false"><span></span><span></span><span></span></button>
                                </div>
                                <div class="logo">
                                    <a href="<?= e(main_url()) ?>" title="<?= e($pbSite) ?> home">
                                        <img src="<?= e(storage_url($contact['headerlogo'])) ?>" alt="<?= e($pbSite) ?> logo">
                                    </a>
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-6 col-0 text-center">
                            <div class="header-center">
                                <nav class="main-menu" aria-label="Main menu">
                                    <div class="menu-action">
                                        <span class="item menu-back"><i class="las la-arrow-left"></i></span>
                                        <span class="item menu-close"><i class="las la-times"></i></span>
                                    </div>
                                    <ul>
                                        <?php foreach ($pbNav as $pbLink): ?>
                                            <?php if (!empty($pbSub[$pbLink[0]])): ?>
                                            <li class="pb-nav-drop<?= $pbIsHere($pbLink[1], true) ? ' pb-here' : '' ?>"><a href="<?= e($pbLink[1]) ?>"><?= e($pbLink[0]) ?> <i class="las la-angle-down small"></i></a>
                                                <div class="pb-drop">
                                                    <?php foreach ($pbSub[$pbLink[0]] as $pbI): ?><a href="<?= e($pbI[3]) ?>"><i class="las <?= e($pbI[0]) ?>"></i><span><b><?= e($pbI[1]) ?></b><small><?= e(mb_strimwidth($pbI[2], 0, 80, '…')) ?></small></span></a><?php endforeach; ?>
                                                    <a class="pb-drop-all" href="<?= e($pbLink[1]) ?>">All <?= e(strtolower($pbLink[0])) ?> <i class="las la-long-arrow-alt-right"></i></a>
                                                </div>
                                            </li>
                                            <?php else: ?>
                                            <li<?= $pbIsHere($pbLink[1], true) ? ' class="pb-here"' : '' ?>><a href="<?= e($pbLink[1]) ?>"<?= $pbIsHere($pbLink[1]) ? ' aria-current="page"' : '' ?>><?= e($pbLink[0]) ?></a></li>
                                            <?php endif; ?>
                                        <?php endforeach; ?>
                                    </ul>
                                </nav>
                            </div>
                        </div>
                        <div class="col-lg-3 col-6">
                            <div class="header-right flex flex-align-c flex-content-e">
                                <div class="buttons d-flex gap-2">
                                    <?php // One button: logged-in people go to their dashboard, others to the sign-in page (log in / create account / partner). ?>
                                    <a href="<?= e(main_url()) ?>/dashboard/<?= is_logged_in() && empty($_SESSION['user']['partner_id']) ? '' : 'login' ?>" class="button fullfield pb-btn-glow pb-account-btn"><i class="las la-user-circle"></i><span>My account</span></a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </header>

            <?php
            // Phone menu (slides in from the left). Replaces the theme's mobile menu.
            $pbIcons = ['Features' => 'la-th-large', 'Solutions' => 'la-users', 'How it works' => 'la-route', 'Pricing' => 'la-tag', 'Guides & Blog' => 'la-book-open', 'FAQ' => 'la-question-circle', 'Contact' => 'la-envelope'];
            $pbWaNum = preg_replace('/\D/', '', (string) setting('whatsapp_number'));
            ?>
            <div class="pb-drawer-bg" data-pb-drawer-close hidden></div>
            <aside class="pb-drawer" id="pbDrawer" aria-label="Menu" aria-hidden="true">
                <div class="pb-drawer-top">
                    <img src="<?= e(storage_url($contact['headerlogo'])) ?>" alt="<?= e($pbSite) ?>" height="36">
                    <button type="button" class="pb-drawer-x" data-pb-drawer-close aria-label="Close menu"><i class="las la-times"></i></button>
                </div>
                <nav class="pb-drawer-links">
                    <?php foreach (array_merge($pbNav, [['FAQ', main_url() . '/faq'], ['Contact', main_url() . '/contact']]) as $pbLink): ?>
                        <?php if (!empty($pbSub[$pbLink[0]])): $pbSubId = 'pbSub' . preg_replace('/\W/', '', $pbLink[0]); $pbOpen = $pbIsHere($pbLink[1], true); ?>
                        <button type="button" class="pb-drawer-item<?= $pbOpen ? ' pb-here' : '' ?>" data-sub aria-expanded="<?= $pbOpen ? 'true' : 'false' ?>" aria-controls="<?= e($pbSubId) ?>"><i class="las <?= e($pbIcons[$pbLink[0]] ?? 'la-angle-right') ?>"></i><span><?= e($pbLink[0]) ?></span><i class="las la-angle-down pb-go"></i></button>
                        <div class="pb-drawer-sub" id="<?= e($pbSubId) ?>"<?= $pbOpen ? '' : ' hidden' ?>>
                            <?php foreach ($pbSub[$pbLink[0]] as $pbI): $pbCur = $pbIsHere($pbI[3]); ?><a href="<?= e($pbI[3]) ?>"<?= $pbCur ? ' class="pb-here" aria-current="page"' : '' ?>><i class="las <?= e($pbI[0]) ?>"></i><?= e($pbI[1]) ?></a><?php endforeach; ?>
                            <a href="<?= e($pbLink[1]) ?>" class="pb-drawer-all<?= $pbIsHere($pbLink[1]) ? ' pb-here' : '' ?>"<?= $pbIsHere($pbLink[1]) ? ' aria-current="page"' : '' ?>>All <?= e(strtolower($pbLink[0])) ?> <i class="las la-long-arrow-alt-right"></i></a>
                        </div>
                        <?php else: ?>
                        <a href="<?= e($pbLink[1]) ?>" class="pb-drawer-item<?= $pbIsHere($pbLink[1], true) ? ' pb-here' : '' ?>"<?= $pbIsHere($pbLink[1]) ? ' aria-current="page"' : '' ?>><i class="las <?= e($pbIcons[$pbLink[0]] ?? 'la-angle-right') ?>"></i><span><?= e($pbLink[0]) ?></span></a>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </nav>
                <div class="pb-drawer-foot">
                    <a href="<?= e(main_url()) ?>/app" class="pb-drawer-btn"><i class="las la-user-circle"></i> My account</a>
                    <?php if ($pbWaNum !== ''): ?><a href="https://wa.me/<?= e($pbWaNum) ?>" class="pb-drawer-btn wa" target="_blank" rel="noopener"><i class="lab la-whatsapp"></i> Chat on WhatsApp</a><?php endif; ?>
                </div>
            </aside>
            <?php endif; ?>
