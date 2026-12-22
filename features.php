<?php
/* Features overview: every feature with a real screenshot and a link to its own page. */
require_once __DIR__ . '/dashboard/db.php';
require_once PB_ROOT . '/includes/site-ui.php';
require_once PB_ROOT . '/includes/site-content.php';

$site = (string) setting('site_name');
$features = site_features();
$page_name = 'Features';
$page_title = 'Features – Survey Redirects, Vendors, Live Reports & Team Access | ' . $site;
$page_description = 'Everything ' . $site . ' does: survey redirect tracking, vendor management, multi-country projects, live reports, exports, duplicate protection, team and client logins, a phone app, and on Pro a vendor scorecard, profit view, fraud shield, alerts, client progress links and an API.';
$page_keywords = 'survey redirect software, survey vendor management, panel management features, survey project tracking, survey quota management';
$crumbs = [['Features', main_url() . '/features']];
$page_jsonld = [site_breadcrumb_ld($crumbs), [
    '@context' => 'https://schema.org', '@type' => 'ItemList', 'name' => $site . ' features',
    'itemListElement' => array_values(array_map(function ($slug, $f) {
        static $i = 0;
        $i++;
        return ['@type' => 'ListItem', 'position' => $i, 'name' => $f['name'], 'url' => main_url() . '/features/' . $slug];
    }, array_keys($features), $features)),
]];
include __DIR__ . '/header.php';
?>
<main id="main" class="site-main">
    <?php site_hero('Features', 'Everything a survey project needs, <span class="pb-grad-text">in one dashboard</span>', 'Projects, vendors, redirects, live results, exports and team access – built for panel companies, research agencies and survey project managers. Every picture on this page is the real ' . $site . ' dashboard.', $crumbs); ?>

    <section class="pb-section pt-4">
        <div class="container">
            <?php site_shot('desktop-leads', 'mobile-leads', 'The ' . $site . ' leads report', true); ?>
        </div>
    </section>

    <?php $i = 0; foreach ($features as $slug => $f): $i++; ?>
    <section class="pb-section <?= $i % 2 ? 'alt' : '' ?>" id="<?= e($slug) ?>">
        <div class="container">
            <div class="pb-feature-row <?= $i % 2 ? '' : 'flip' ?>">
                <div class="pb-feature-text">
                    <div class="pb-eyebrow mb-2"><i class="las <?= e($f['icon']) ?>"></i> <?= e($f['name']) ?></div>
                    <h2 class="mb-3"><?= strip_tags($f['h1'], '<span>') ?></h2>
                    <p><?= e($f['desc']) ?></p>
                    <ul class="pb-ticks">
                        <?php foreach (array_slice($f['points'], 0, 4) as $pt): ?><li><b><?= e($pt[1]) ?>.</b> <?= e($pt[2]) ?></li><?php endforeach; ?>
                    </ul>
                    <a href="<?= e(main_url() . '/features/' . $slug) ?>" class="button pb-btn-ghost"><span>More about <?= e(strtolower($f['name'])) ?></span> <i class="las la-long-arrow-alt-right"></i></a>
                </div>
                <div><?php site_shot($f['shots'][0], $f['shots'][1], $f['alt']); ?></div>
            </div>
        </div>
    </section>
    <?php endforeach; ?>

    <section class="pb-section">
        <div class="container">
            <div class="text-center mb-5">
                <div class="pb-eyebrow mb-2">Who uses it</div>
                <h2 class="pb-h2 mb-3">Made for the people who run fieldwork</h2>
            </div>
            <?php site_link_cards(array_map(function ($slug, $s) {
                return [$s['icon'], $s['name'], $s['desc'], main_url() . '/solutions/' . $slug];
            }, array_keys(site_solutions()), site_solutions())); ?>
        </div>
    </section>

    <?php site_cta(); ?>
</main>
<?php include __DIR__ . '/footer.php'; ?>
