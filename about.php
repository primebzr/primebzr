<?php
/* About: what PrimeBzr is, why it exists and how we work. Facts only – no invented numbers or people. */
require_once __DIR__ . '/dashboard/db.php';
require_once PB_ROOT . '/includes/site-ui.php';
require_once PB_ROOT . '/includes/site-content.php';

$site = (string) setting('site_name');
$page_name = 'About';
$page_title = 'About ' . $site . ' – Survey Operations Software Made Simple';
$page_description = $site . ' is a survey project and vendor management dashboard. Learn why we built it, who it is for and how we keep it simple, fair and secure.';
$crumbs = [['About', main_url() . '/about']];
$page_jsonld = [site_breadcrumb_ld($crumbs), [
    '@context' => 'https://schema.org', '@type' => 'AboutPage', 'name' => $page_title, 'url' => main_url() . '/about', 'description' => $page_description,
]];
// Real platform numbers, shown only when they are meaningful.
$stats = pb_cached('site_stats', 3600, function () {
    return [
        'leads' => (int) db_value('SELECT COUNT(*) FROM assign'),
        'projects' => (int) db_value('SELECT COUNT(*) FROM project'),
        'vendors' => (int) db_value('SELECT COUNT(*) FROM vendors'),
    ];
});
include __DIR__ . '/header.php';
?>
<main id="main" class="site-main">
    <?php site_hero('About us', 'Survey operations, <span class="pb-grad-text">without the spreadsheet chaos</span>', $site . ' is a dashboard for the people who run survey fieldwork: the ones who connect sample vendors to client surveys and keep every link, redirect and count in order.', $crumbs); ?>

    <section class="pb-section pt-4">
        <div class="container">
            <div class="pb-feature-row">
                <div class="pb-feature-text">
                    <div class="pb-eyebrow mb-2">Why we built it</div>
                    <h2 class="mb-3">Fieldwork should not depend on copy and paste</h2>
                    <p>Running a survey project usually means dozens of links: an entry link for every vendor, four redirect URLs for every status, a survey link for every country. Most teams keep them in spreadsheets and chat messages, and count completes by hand.</p>
                    <p>One wrong link sends respondents to the wrong place. One late count means over-quota completes nobody pays for. We built <?= e($site) ?> so the links are created for you, every result is counted automatically and everyone sees the same live numbers.</p>
                </div>
                <div><?php site_shot('desktop-projects', 'mobile-home', $site . ' project list and phone app'); ?></div>
            </div>
        </div>
    </section>

    <?php if ($stats['leads'] >= 10000): ?>
    <section class="pb-section alt py-5">
        <div class="container">
            <div class="row text-center g-4">
                <div class="col-4 pb-stat"><b data-count="<?= $stats['leads'] ?>" data-suffix="+"><?= number_format($stats['leads']) ?>+</b><span>respondents tracked</span></div>
                <div class="col-4 pb-stat"><b data-count="<?= $stats['projects'] ?>" data-suffix="+"><?= number_format($stats['projects']) ?>+</b><span>survey projects managed</span></div>
                <div class="col-4 pb-stat"><b data-count="<?= $stats['vendors'] ?>" data-suffix="+"><?= number_format($stats['vendors']) ?>+</b><span>vendors connected</span></div>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <section class="pb-section">
        <div class="container">
            <div class="text-center mb-5"><div class="pb-eyebrow mb-2">How we work</div><h2 class="pb-h2 mb-0">What we promise</h2></div>
            <div class="row g-3 g-md-4">
                <?php foreach ([
                    ['la-gift', 'A real free plan', 'Free forever, with real projects and vendors – not a 7-day demo.'],
                    ['la-play-circle', 'Your surveys never stop', 'Plan limits never block live traffic. A plan that ends moves you to Free; nothing is deleted.'],
                    ['la-hand-holding-usd', 'Fair, local pricing', 'Pay in INR, USD, GBP or EUR. No auto-renewal, no hidden fees.'],
                    ['la-user-lock', 'Your data stays yours', 'Partners see only what you allow. Vendor IDs never reach your client.'],
                    ['la-graduation-cap', 'Beginners welcome', 'A getting-started checklist, free guides and a glossary in plain language.'],
                    ['la-headset', 'People, not bots', 'Questions from the dashboard reach our team and are answered by email.'],
                ] as $v): ?>
                    <div class="col-md-6 col-lg-4"><div class="pb-point"><i class="las <?= $v[0] ?>"></i><div><h3><?= e($v[1]) ?></h3><p><?= e($v[2]) ?></p></div></div></div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <section class="pb-section alt">
        <div class="container">
            <div class="text-center mb-5"><div class="pb-eyebrow mb-2">Who it is for</div><h2 class="pb-h2 mb-0">Teams that use <?= e($site) ?></h2></div>
            <?php site_link_cards(array_map(function ($slug, $s) {
                return [$s['icon'], $s['name'], $s['desc'], main_url() . '/solutions/' . $slug];
            }, array_keys(site_solutions()), site_solutions())); ?>
        </div>
    </section>

    <?php site_cta('See it with your own projects', 'Create a free account in one minute or write to us with your questions.'); ?>
</main>
<?php include __DIR__ . '/footer.php'; ?>
