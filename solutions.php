<?php
/* Solutions overview: who PrimeBzr is for. */
require_once __DIR__ . '/dashboard/db.php';
require_once PB_ROOT . '/includes/site-ui.php';
require_once PB_ROOT . '/includes/site-content.php';

$site = (string) setting('site_name');
$solutions = site_solutions();
$page_name = 'Solutions';
$page_title = 'Solutions for Panel Companies, Research Agencies & Survey Project Managers | ' . $site;
$page_description = $site . ' helps panel companies, market research agencies, fieldwork project managers and freelancers run survey projects, vendors and redirects from one dashboard.';
$crumbs = [['Solutions', main_url() . '/solutions']];
$page_jsonld = [site_breadcrumb_ld($crumbs)];
include __DIR__ . '/header.php';
?>
<main id="main" class="site-main">
    <?php site_hero('Solutions', 'One dashboard, <span class="pb-grad-text">every survey team</span>', 'Whether you sell sample, buy it or manage the fieldwork in between – ' . $site . ' keeps projects, vendors and results in one place.', $crumbs); ?>

    <?php $i = 0; foreach ($solutions as $slug => $s): $i++; ?>
    <section class="pb-section <?= $i % 2 ? '' : 'alt' ?>">
        <div class="container">
            <div class="pb-feature-row <?= $i % 2 ? '' : 'flip' ?>">
                <div class="pb-feature-text">
                    <div class="pb-eyebrow mb-2"><i class="las <?= e($s['icon']) ?>"></i> For <?= e(strtolower($s['name'])) ?></div>
                    <h2 class="mb-3"><?= strip_tags($s['h1'], '<span>') ?></h2>
                    <p><?= e($s['lead']) ?></p>
                    <ul class="pb-ticks"><?php foreach (array_slice($s['gains'], 0, 3) as $g): ?><li><?= e($g[1]) ?></li><?php endforeach; ?></ul>
                    <a href="<?= e(main_url() . '/solutions/' . $slug) ?>" class="button pb-btn-ghost"><span>See how it helps</span> <i class="las la-long-arrow-alt-right"></i></a>
                </div>
                <div><?php site_shot($s['shots'][0], $s['shots'][1], $s['alt'], $i === 1); ?></div>
            </div>
        </div>
    </section>
    <?php endforeach; ?>

    <?php site_cta('Start with the plan that fits your team', 'Free forever for small teams. Upgrade when you grow – nothing is deleted if a plan ends.'); ?>
</main>
<?php include __DIR__ . '/footer.php'; ?>
