<?php
/* One solution page: /solutions/<slug> (see .htaccess). */
require_once __DIR__ . '/dashboard/db.php';
require_once PB_ROOT . '/includes/site-ui.php';
require_once PB_ROOT . '/includes/site-content.php';

$solutions = site_solutions();
$features = site_features();
$slug = strtolower(input($_GET, 'slug', 60));
if (!isset($solutions[$slug])) {
    http_response_code(404);
    include __DIR__ . '/404.php';
    exit;
}
$s = $solutions[$slug];
$site = (string) setting('site_name');
$url = main_url() . '/solutions/' . $slug;
$page_title = $s['title'] . ' | ' . $site;
$page_description = $s['desc'];
$page_canonical = $url;
if (site_shot_exists($s['shots'][0])) {
    $page_image = pb_share_image($s['shots'][0]);
}
$crumbs = [['Solutions', main_url() . '/solutions'], [$s['name'], $url]];
$faqs = [];
foreach ($s['features'] as $fs) {
    $faqs = array_merge($faqs, array_slice($features[$fs]['faqs'], 0, 2));
}
$page_jsonld = [site_breadcrumb_ld($crumbs), site_faq_ld($faqs)];
include __DIR__ . '/header.php';
?>
<main id="main" class="site-main">
    <?php site_hero('For ' . strtolower($s['name']), $s['h1'], $s['lead'], $crumbs); ?>

    <section class="pb-section pt-4">
        <div class="container"><?php site_shot($s['shots'][0], $s['shots'][1], $s['alt'], true); ?></div>
    </section>

    <section class="pb-section alt">
        <div class="container">
            <div class="text-center mb-5"><div class="pb-eyebrow mb-2">Before and after</div><h2 class="pb-h2 mb-0">What changes for your team</h2></div>
            <div class="row g-4">
                <div class="col-lg-6"><div class="pb-pain"><h3>Without <?= e($site) ?></h3><ul>
                    <?php foreach ($s['pains'] as $p): ?><li><i class="las la-times-circle"></i><span><?= e($p) ?></span></li><?php endforeach; ?>
                </ul></div></div>
                <div class="col-lg-6"><div class="pb-gain"><h3>With <?= e($site) ?></h3><ul>
                    <?php foreach ($s['gains'] as $g): ?><li><i class="las la-check-circle"></i><span><?= e($g[1]) ?></span></li><?php endforeach; ?>
                </ul></div></div>
            </div>
        </div>
    </section>

    <?php $i = 0; foreach ($s['features'] as $fs): $f = $features[$fs]; $i++; ?>
    <section class="pb-section <?= $i % 2 ? '' : 'alt' ?>">
        <div class="container">
            <div class="pb-feature-row <?= $i % 2 ? 'flip' : '' ?>">
                <div class="pb-feature-text">
                    <div class="pb-eyebrow mb-2"><i class="las <?= e($f['icon']) ?>"></i> <?= e($f['name']) ?></div>
                    <h2 class="mb-3"><?= strip_tags($f['h1'], '<span>') ?></h2>
                    <p><?= e($f['desc']) ?></p>
                    <ul class="pb-ticks"><?php foreach (array_slice($f['points'], 0, 3) as $pt): ?><li><b><?= e($pt[1]) ?>.</b> <?= e($pt[2]) ?></li><?php endforeach; ?></ul>
                    <a href="<?= e(main_url() . '/features/' . $fs) ?>" class="fw-semibold">Learn more about <?= e(strtolower($f['name'])) ?> <i class="las la-long-arrow-alt-right"></i></a>
                </div>
                <div><?php site_shot($f['shots'][0], $f['shots'][1], $f['alt']); ?></div>
            </div>
        </div>
    </section>
    <?php endforeach; ?>

    <?php site_faq($faqs, 'solFaq'); ?>

    <section class="pb-section alt">
        <div class="container">
            <div class="text-center mb-5"><h2 class="pb-h2 mb-0">Also made for</h2></div>
            <?php site_link_cards(array_values(array_map(function ($k) use ($solutions) {
                return [$solutions[$k]['icon'], $solutions[$k]['name'], $solutions[$k]['desc'], main_url() . '/solutions/' . $k];
            }, array_values(array_diff(array_keys($solutions), [$slug])))), 'col-md-4'); ?>
        </div>
    </section>

    <?php site_cta(); ?>
</main>
<?php include __DIR__ . '/footer.php'; ?>
