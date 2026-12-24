<?php
require_once __DIR__ . '/dashboard/db.php';
require_once PB_ROOT . '/includes/blog.php';
require_once PB_ROOT . '/includes/site-ui.php';
require_once PB_ROOT . '/includes/site-content.php';

$site = (string) setting('site_name');
// Prices in the visitor's currency (same rules as the pricing page).
$cur = pricing_currency();
$pbPriceCurrency = $cur;
$prices = ['basic' => plan_price('basic', $cur), 'pro' => plan_price('pro', $cur)];
$free = plan_limits('free');
$basic = plan_limits('basic');
$trial = (int) setting('trial_days');

// Real platform numbers (shown only when they are meaningful).
$stats = pb_cached('site_stats', 3600, function () {
    return [
        'leads' => (int) db_value('SELECT COUNT(*) FROM assign'),
        'projects' => (int) db_value('SELECT COUNT(*) FROM project'),
        'vendors' => (int) db_value('SELECT COUNT(*) FROM vendors'),
    ];
});
$latest = db_rows("SELECT slug, title, image, date, editor1, excerpt, category, read_minutes FROM blogs WHERE status = 1 AND date <= ? ORDER BY date DESC, id DESC LIMIT 3", 's', [date('Y-m-d')]);

$faqs = [
    ['What is ' . $site . '?', $site . ' is survey project management software for market research: one dashboard for survey projects, vendors and redirects. You add projects and vendors, assign projects to vendors, and every respondent\'s entry and result (complete, terminate, quota full, security terminate) is tracked automatically with live reports.'],
    ['Is it really free?', 'Yes. The Free plan is free forever and includes ' . $free['projects'] . ' projects, ' . $free['vendors'] . ' vendors and ' . $free['partners'] . ' partner login. ' . ($trial > 0 ? 'New accounts also get ' . $trial . ' days of Pro features to try everything. ' : '') . 'No card is needed to sign up.'],
    ['I am new to market research. Can I use it?', 'Yes. The dashboard shows a 5-step getting-started checklist and our free guides explain every term – CPI, IR, LOI, redirects – in plain language.'],
    ['What happens if I reach a plan limit?', 'You cannot add more projects, vendors or partners until you upgrade, but your live surveys never stop. Monthly lead counts are only a soft limit with a reminder.'],
    ['Can my team, clients or vendors log in?', 'Yes. Create partner logins with exact permissions: which modules, actions and columns they see, and even which projects and vendors.'],
    ['How is my data protected?', 'Passwords are stored as one-way hashes, logins are rate-limited, forms are protected against forgery, partners only see what you allow and logins and important changes are recorded.'],
    ['How do I pay for a paid plan?', 'Pay by UPI or bank transfer and submit the transaction ID from the Billing page. The plan is activated as soon as the payment is confirmed.'],
    ['Can I cancel anytime?', 'Yes. Paid plans are not auto-renewed. When a plan ends your account moves to Free and your data stays.'],
];

$page_title = 'Survey Project & Vendor Management Software | ' . $site;
$page_description = 'Survey project management software for market research: manage projects, survey vendors, redirects and live reports in one survey management dashboard.';
$page_jsonld = [[
    '@context' => 'https://schema.org', '@type' => 'SoftwareApplication', 'name' => $site, 'applicationCategory' => 'BusinessApplication',
    'operatingSystem' => 'Web', 'url' => main_url(), 'description' => $page_description,
    'keywords' => 'survey project management software, survey vendor management software, survey management dashboard, market research project management tool, survey redirect management',
    'areaServed' => [['@type' => 'Country', 'name' => 'United Kingdom'], ['@type' => 'Country', 'name' => 'United States'], ['@type' => 'Country', 'name' => 'India']],
    'offers' => [
        ['@type' => 'Offer', 'name' => 'Free', 'price' => '0', 'priceCurrency' => $cur],
        ['@type' => 'Offer', 'name' => 'Basic (monthly)', 'price' => (string) $prices['basic'], 'priceCurrency' => $cur],
        ['@type' => 'Offer', 'name' => 'Pro (yearly)', 'price' => (string) $prices['pro'], 'priceCurrency' => $cur],
    ],
], [
    '@context' => 'https://schema.org', '@type' => 'FAQPage',
    'mainEntity' => array_map(function ($f) {
        return ['@type' => 'Question', 'name' => $f[0], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f[1]]];
    }, $faqs),
]];
include __DIR__ . '/header.php';

$features = [
    ['la-link', 'Survey vendor management', 'Assign a project and each vendor gets its own entry link. Every respondent is counted to the right source.', 'vendor-management'],
    ['la-exchange-alt', 'Survey redirect management', 'Complete, terminate, quota full and security terminate are recorded and forwarded to each vendor with their original ID.', 'survey-redirects'],
    ['la-globe-asia', 'Multi-country projects', 'One project, many survey links – each with its own country, CPI, target and optimistic quota.', 'project-management'],
    ['la-chart-area', 'Live charts & reports', 'Leads today, completion rate, earnings estimate, best traffic hours and vendor quality at a glance.', 'live-reports'],
    ['la-user-shield', 'Duplicate protection', 'Repeat entries from the same IP on a project are stopped before they reach your client\'s survey.', 'duplicate-protection'],
    ['la-users-cog', 'Team & client access', 'Partner logins with fine-grained permissions – limit by module, action, column, project or vendor.', 'team-permissions'],
    ['la-pause-circle', 'Pause or close in one click', 'Stop traffic instantly. New respondents go straight back to the vendor as quota full.', 'project-management'],
    ['la-mobile-alt', 'Phone app', 'Install the dashboard on your phone: leads, projects and vendors made for small screens.', 'mobile-app'],
];
?>
<main id="main" class="site-main">
    <section class="pb-hero-site" id="home">
        <span class="pb-blob b1"></span><span class="pb-blob b2"></span>
        <div class="container position-relative">
            <div class="row align-items-center g-4 g-lg-5">
                <div class="col-lg-6">
                    <span class="pb-pill mb-4 pb-reveal pb-in"><span class="pb-dot"></span> Free forever plan · No card needed</span>
                    <h1 class="mb-4">Survey project management software for <span class="pb-grad-text">market research</span></h1>
                    <p class="lead mb-4">Run every survey project from one simple survey management dashboard: projects, vendors, redirects and live results in one place. Easy enough for your first survey, powerful enough for an agency running hundreds.</p>
                    <div class="d-flex flex-wrap gap-3 mb-4">
                        <a href="<?= e(main_url()) ?>/dashboard/register" class="button fullfield pb-btn-glow"><i class="las la-rocket"></i> <span>Start free</span></a>
                        <a href="<?= e(main_url()) ?>/how-it-works" class="button pb-btn-ghost"><span>See how it works</span></a>
                    </div>
                    <div class="d-flex flex-wrap gap-4 small text-muted">
                        <span><i class="las la-check-circle text-success"></i> Set up in 10 minutes</span>
                        <span><i class="las la-check-circle text-success"></i> <?= (int) $free['projects'] ?> projects free</span>
                        <?php if ($trial > 0): ?><span><i class="las la-check-circle text-success"></i> <?= $trial ?>-day Pro trial</span><?php endif; ?>
                    </div>
                </div>
                <div class="col-lg-6">
                    <?php site_shot('desktop-leads', 'mobile-home', 'The ' . $site . ' survey dashboard', true); ?>
                </div>
            </div>
        </div>
    </section>

    <?php if ($stats['leads'] >= 10000): // platform totals appear only once they are big enough to mean something ?>
    <section class="pb-section py-5">
        <div class="container">
            <div class="row text-center g-4">
                <div class="col-4 pb-stat"><b data-count="<?= $stats['leads'] ?>" data-suffix="+"><?= number_format($stats['leads']) ?>+</b><span>respondents tracked</span></div>
                <div class="col-4 pb-stat"><b data-count="<?= $stats['projects'] ?>" data-suffix="+"><?= number_format($stats['projects']) ?>+</b><span>survey projects managed</span></div>
                <div class="col-4 pb-stat"><b data-count="<?= $stats['vendors'] ?>" data-suffix="+"><?= number_format($stats['vendors']) ?>+</b><span>vendors connected</span></div>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <section class="pb-section alt" id="features">
        <div class="container">
            <div class="text-center mb-5">
                <div class="pb-eyebrow mb-2">Features</div>
                <h2 class="pb-h2 mb-3">Everything a survey project needs. Nothing it doesn't.</h2>
                <p class="pb-sub">Survey vendor management, redirects and reports without spreadsheets. Stop copying links and chasing vendors for numbers. <?= e($site) ?> does the tracking so you can focus on clients.</p>
            </div>
            <div class="row g-3 g-md-4 pb-grid-2">
                <?php foreach ($features as $i => $f): ?>
                    <div class="col-6 col-lg-3">
                        <a class="pb-card pb-link-card" data-delay="<?= $i % 4 ?>" href="<?= e(main_url() . '/features/' . $f[3]) ?>">
                            <div class="pb-icon"><i class="las <?= $f[0] ?>"></i></div>
                            <h3><?= e($f[1]) ?></h3>
                            <p><?= e($f[2]) ?></p>
                        </a>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <section class="pb-section">
        <div class="container">
            <div class="text-center mb-5">
                <div class="pb-eyebrow mb-2">Take a look inside</div>
                <h2 class="pb-h2 mb-3">The survey management dashboard – on a laptop and on a phone</h2>
                <p class="pb-sub">No mock-ups. These are screenshots of <?= e($site) ?> with sample data.</p>
            </div>
            <ul class="nav pb-shot-tabs justify-content-center mb-4" role="tablist">
                <?php $pbTabs = [['leads', 'Leads report', 'desktop-leads', 'mobile-leads'], ['projects', 'Projects', 'desktop-projects', 'mobile-projects'], ['vendors', 'Vendors', 'desktop-vendors', 'mobile-vendors'], ['access', 'Team access', 'desktop-permissions', null], ['assign', 'Assign & links', 'desktop-assign', null]];
                foreach ($pbTabs as $ti => $t): ?>
                    <li class="nav-item" role="presentation"><button class="nav-link<?= $ti ? '' : ' active' ?>" data-bs-toggle="tab" data-bs-target="#shot-<?= $t[0] ?>" type="button" role="tab" aria-controls="shot-<?= $t[0] ?>" aria-selected="<?= $ti ? 'false' : 'true' ?>"><?= e($t[1]) ?></button></li>
                <?php endforeach; ?>
            </ul>
            <div class="tab-content">
                <?php foreach ($pbTabs as $ti => $t): ?>
                    <div class="tab-pane fade<?= $ti ? '' : ' show active' ?>" id="shot-<?= $t[0] ?>" role="tabpanel"><?php site_shot($t[2], $t[3], $t[1] . ' in ' . $site); ?></div>
                <?php endforeach; ?>
            </div>
            <p class="text-center mt-4 mb-0"><a href="<?= e(main_url()) ?>/features" class="fw-semibold">Explore every feature <i class="las la-long-arrow-alt-right"></i></a></p>
        </div>
    </section>

    <section class="pb-section alt">
        <div class="container">
            <div class="text-center mb-5">
                <div class="pb-eyebrow mb-2">Who it is for</div>
                <h2 class="pb-h2 mb-3">A market research project management tool for the people who run fieldwork</h2>
            </div>
            <?php site_link_cards(array_map(function ($slug, $s) {
                return [$s['icon'], $s['name'], $s['desc'], main_url() . '/solutions/' . $slug];
            }, array_keys(site_solutions()), site_solutions())); ?>
        </div>
    </section>

    <section class="pb-section">
        <div class="container">
            <div class="text-center mb-5">
                <div class="pb-eyebrow mb-2">For every level</div>
                <h2 class="pb-h2 mb-3">From your first survey to your hundredth client</h2>
                <p class="pb-sub">Start simple, unlock more as you grow. The same dashboard works at every stage.</p>
            </div>
            <div class="row g-4">
                <div class="col-lg-4"><div class="pb-level l1">
                    <div class="small text-uppercase fw-bold opacity-75 mb-1">Beginner</div>
                    <h3 class="mb-3">Learn while you work</h3>
                    <ul><li>Getting-started checklist inside the dashboard</li><li>Plain-language guides on CPI, IR, redirects</li><li>Copy-ready redirect links</li><li>Free plan to practise on real projects</li></ul>
                </div></div>
                <div class="col-lg-4"><div class="pb-level l2">
                    <div class="small text-uppercase fw-bold opacity-75 mb-1">Growing team</div>
                    <h3 class="mb-3">Organise and delegate</h3>
                    <ul><li>Team logins with permissions</li><li>Vendor performance and quality table</li><li>Excel, PDF and print export</li><li>Dashboard app on every phone</li></ul>
                </div></div>
                <div class="col-lg-4"><div class="pb-level l3">
                    <div class="small text-uppercase fw-bold opacity-75 mb-1">Agency / Expert</div>
                    <h3 class="mb-3">Scale without chaos</h3>
                    <ul><li><?php $pro = plan_limits('pro'); echo ((int) $pro['projects'] === 0 && (int) $pro['vendors'] === 0 && (int) $pro['partners'] === 0) ? 'Unlimited projects, vendors and partners' : 'More projects, vendors and partners'; ?></li><li>Vendor scorecard, profit view and fraud shield (Pro)</li><li>Live progress links for clients</li><li>Multi-country links with separate CPIs</li></ul>
                </div></div>
            </div>
        </div>
    </section>

    <section class="pb-section alt" id="how">
        <div class="container">
            <div class="text-center mb-5">
                <div class="pb-eyebrow mb-2">How it works</div>
                <h2 class="pb-h2 mb-3">Live in four steps</h2>
            </div>
            <div class="row g-3 g-md-4 pb-steps pb-grid-2">
                <?php foreach ([
                    ['Add your vendors', 'Save each vendor once with their complete, terminate, quota full and security URLs.'],
                    ['Create a project', 'Add the client\'s survey links with country, CPI and target.'],
                    ['Assign & share', 'Assign the project to vendors – each gets a unique entry link. Give your redirect URLs to the client.'],
                    ['Watch results live', 'Every entry and result is recorded. Charts, reports and exports update instantly.'],
                ] as $i => $s): ?>
                    <div class="col-6 col-lg-3"><div class="pb-card pb-step-card" data-delay="<?= $i ?>"><h3><?= e($s[0]) ?></h3><p><?= e($s[1]) ?></p></div></div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <section class="pb-section">
        <div class="container">
            <div class="text-center mb-5">
                <div class="pb-eyebrow mb-2">Pricing</div>
                <h2 class="pb-h2 mb-3">Start free. Upgrade when you grow.</h2>
            </div>
            <?php include PB_ROOT . '/includes/pages/price-cards.php'; ?>
        </div>
    </section>

    <?php if ($latest): ?>
    <section class="pb-section alt">
        <div class="container">
            <div class="d-flex flex-wrap justify-content-between align-items-end mb-4 gap-3">
                <div><div class="pb-eyebrow mb-2">Free guides</div><h2 class="pb-h2 mb-0">Learn survey operations</h2></div>
                <a href="<?= e(main_url()) ?>/blog" class="fw-semibold">Browse all guides <i class="las la-long-arrow-alt-right"></i></a>
            </div>
            <div class="row g-4">
                <?php foreach ($latest as $b): ?><div class="col-lg-4 col-md-6"><?php blog_card($b, 'h3'); ?></div><?php endforeach; ?>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <section class="pb-section" id="faqs">
        <div class="container" style="max-width:900px">
            <div class="text-center mb-5">
                <div class="pb-eyebrow mb-2">FAQ</div>
                <h2 class="pb-h2 mb-3">Questions, answered</h2>
                <p class="pb-sub">Still unsure? <a href="mailto:<?= e(setting('support_email')) ?>">Email us</a> – we are happy to help.</p>
            </div>
            <div class="accordion pb-faq" id="faqAcc">
                <?php foreach ($faqs as $i => $f): ?>
                    <div class="accordion-item">
                        <h3 class="accordion-header" id="fh<?= $i ?>">
                            <button class="accordion-button <?= $i ? 'collapsed' : '' ?>" type="button" data-bs-toggle="collapse" data-bs-target="#fc<?= $i ?>" aria-expanded="<?= $i ? 'false' : 'true' ?>" aria-controls="fc<?= $i ?>"><?= e($f[0]) ?></button>
                        </h3>
                        <div id="fc<?= $i ?>" class="accordion-collapse collapse <?= $i ? '' : 'show' ?>" aria-labelledby="fh<?= $i ?>" data-bs-parent="#faqAcc">
                            <div class="accordion-body text-muted"><?= e($f[1]) ?></div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <section class="pb-section pt-0">
        <div class="container">
            <div class="pb-cta text-center">
                <h2 class="mb-3">Your next survey project, without the spreadsheet chaos</h2>
                <p class="mb-4">Create your free account in one minute. No card, no setup fee.</p>
                <a href="<?= e(main_url()) ?>/dashboard/register" class="button pb-btn-white">Start free now</a>
            </div>
        </div>
    </section>
</main>
<?php include __DIR__ . '/footer.php'; ?>
