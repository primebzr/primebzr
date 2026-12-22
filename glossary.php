<?php
/* Survey industry glossary: short definitions with links to the matching feature. */
require_once __DIR__ . '/dashboard/db.php';
require_once PB_ROOT . '/includes/site-ui.php';
require_once PB_ROOT . '/includes/site-content.php';

$site = (string) setting('site_name');
$terms = site_glossary();
$features = site_features();
ksort($terms, SORT_NATURAL | SORT_FLAG_CASE);
$page_name = 'Glossary';
$page_title = 'Survey Glossary – CPI, IR, LOI, Complete, Terminate, Quota Full & More | ' . $site;
$page_description = 'Plain-language definitions of market research and survey fieldwork terms: complete, terminate, quota full, security terminate, CPI, IR, LOI, redirects, RID and more.';
$page_keywords = 'survey glossary, what is CPI in surveys, what is IR incidence rate, LOI meaning, quota full meaning, terminate meaning survey, survey redirect meaning';
$crumbs = [['Glossary', main_url() . '/glossary']];
$page_jsonld = [site_breadcrumb_ld($crumbs), [
    '@context' => 'https://schema.org', '@type' => 'DefinedTermSet', 'name' => 'Survey and fieldwork glossary', 'url' => main_url() . '/glossary',
    'hasDefinedTerm' => array_map(function ($t, $d) {
        return ['@type' => 'DefinedTerm', 'name' => $t, 'description' => $d[0], 'url' => main_url() . '/glossary#' . site_term_slug($t)];
    }, array_keys($terms), $terms),
]];
$letters = [];
foreach (array_keys($terms) as $t) {
    $letters[strtoupper($t[0])] = $letters[strtoupper($t[0])] ?? site_term_slug($t);
}
include __DIR__ . '/header.php';
?>
<main id="main" class="site-main">
    <?php site_hero('Glossary', 'Survey terms, <span class="pb-grad-text">in plain language</span>', 'New to fieldwork? These are the words you will hear every day – what they mean and where you see them in ' . $site . '.', $crumbs, false); ?>

    <section class="pb-section pt-4">
        <div class="container">
            <nav class="pb-az mb-5" aria-label="Jump to letter">
                <?php foreach ($letters as $l => $anchor): ?><a href="#<?= e($anchor) ?>"><?= e($l) ?></a><?php endforeach; ?>
            </nav>
            <div class="row g-3 g-md-4">
                <?php foreach ($terms as $t => $d): ?>
                    <div class="col-md-6 col-lg-4">
                        <article class="pb-term" id="<?= e(site_term_slug($t)) ?>">
                            <h2><?= e($t) ?></h2>
                            <div class="pb-def"><?= e($d[0]) ?></div>
                            <p><?= e($d[1]) ?></p>
                            <?php if ($d[2] !== '' && isset($features[$d[2]])): ?><a class="small fw-semibold" href="<?= e(main_url() . '/features/' . $d[2]) ?>">In <?= e($site) ?>: <?= e($features[$d[2]]['name']) ?> <i class="las la-long-arrow-alt-right"></i></a><?php endif; ?>
                        </article>
                    </div>
                <?php endforeach; ?>
            </div>
            <p class="text-center text-muted mt-5 mb-0">Want to go deeper? <a href="<?= e(main_url()) ?>/blog">Read our free guides</a>.</p>
        </div>
    </section>

    <?php site_cta('Put these terms to work on a real project', 'The Free plan is free forever. No card needed.'); ?>
</main>
<?php include __DIR__ . '/footer.php'; ?>
