<?php
/* One feature page: /features/<slug> (see .htaccess). */
require_once __DIR__ . '/dashboard/db.php';
require_once PB_ROOT . '/includes/site-ui.php';
require_once PB_ROOT . '/includes/site-content.php';

$features = site_features();
$slug = strtolower(input($_GET, 'slug', 60));
if (!isset($features[$slug])) {
    http_response_code(404);
    include __DIR__ . '/404.php';
    exit;
}
$f = $features[$slug];
$site = (string) setting('site_name');
$url = main_url() . '/features/' . $slug;
$page_title = $f['title'] . ' | ' . $site;
$page_description = isset($f['meta']) ? $f['meta'] : $f['desc'];
$page_canonical = $url;
if (site_shot_exists($f['shots'][0])) {
    $page_image = pb_share_image($f['shots'][0]);
}
$crumbs = [['Features', main_url() . '/features'], [$f['name'], $url]];
$page_jsonld = [site_breadcrumb_ld($crumbs), site_faq_ld($f['faqs'])];
include __DIR__ . '/header.php';
?>
<main id="main" class="site-main">
    <?php site_hero($f['name'], $f['h1'], $f['desc'], $crumbs); ?>

    <section class="pb-section pt-4">
        <div class="container"><?php site_shot($f['shots'][0], $f['shots'][1], $f['alt'], true); ?></div>
    </section>

    <section class="pb-section alt">
        <div class="container">
            <div class="text-center mb-5">
                <div class="pb-eyebrow mb-2">What you get</div>
                <h2 class="pb-h2 mb-0"><?= e($f['name']) ?> in <?= e($site) ?></h2>
            </div>
            <div class="row g-3 g-md-4">
                <?php foreach ($f['points'] as $pt): ?>
                    <div class="col-md-6 col-lg-4"><div class="pb-point"><i class="las <?= e($pt[0]) ?>"></i><div><h3><?= e($pt[1]) ?></h3><p><?= e($pt[2]) ?></p></div></div></div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <?php if (!empty($f['steps'])): ?>
    <section class="pb-section">
        <div class="container">
            <div class="text-center mb-5"><div class="pb-eyebrow mb-2">How to set it up</div><h2 class="pb-h2 mb-0">Ready in <?= count($f['steps']) ?> steps</h2></div>
            <div class="row g-3 g-md-4 pb-steps">
                <?php foreach ($f['steps'] as $s): ?>
                    <div class="col-md-4"><div class="pb-card pb-step-card"><h3><?= e($s[0]) ?></h3><p><?= e($s[1]) ?></p></div></div>
                <?php endforeach; ?>
            </div>
            <p class="text-center mt-4 mb-0"><a href="<?= e(main_url()) ?>/how-it-works" class="fw-semibold">See the full flow, step by step <i class="las la-long-arrow-alt-right"></i></a></p>
        </div>
    </section>
    <?php endif; ?>

    <?php site_faq($f['faqs'], 'featFaq', 'Questions about ' . strtolower($f['name'])); ?>

    <section class="pb-section alt">
        <div class="container">
            <div class="text-center mb-5"><div class="pb-eyebrow mb-2">Works together with</div><h2 class="pb-h2 mb-0">Related features</h2></div>
            <?php site_link_cards(array_map(function ($r) use ($features) {
                return [$features[$r]['icon'], $features[$r]['name'], $features[$r]['short'], main_url() . '/features/' . $r];
            }, $f['related']), 'col-md-4'); ?>
        </div>
    </section>

    <?php site_cta(); ?>
</main>
<?php include __DIR__ . '/footer.php'; ?>
