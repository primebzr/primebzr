<?php
/*
 * Shared layout of the legal pages (privacy, terms, refunds).
 * Set before including: $legalTitle, $legalLead, $legalUpdated (Y-m-d), $legalSections = [[id, title, html], ...], $legalSlug.
 */
if (!defined('PB_CORE_LOADED')) {
    http_response_code(403);
    exit;
}
require_once PB_ROOT . '/includes/site-ui.php';
$crumbs = [[$legalTitle, main_url() . '/' . $legalSlug]];
$page_name = $legalTitle;
$page_title = $legalTitle . ' – ' . setting('site_name');
$page_description = $legalLead;
$page_jsonld = [site_breadcrumb_ld($crumbs)];
include PB_ROOT . '/header.php';
$pbLegalLinks = ['privacy-policy' => 'Privacy Policy', 'terms-and-conditions' => 'Terms & Conditions', 'return-policy' => 'Refund Policy'];
?>
<main id="main" class="site-main">
    <?php site_hero('Legal', e($legalTitle), $legalLead, $crumbs, false); ?>
    <section class="pb-section pt-4">
        <div class="container">
            <div class="row g-4">
                <aside class="col-lg-3 d-none d-lg-block">
                    <div class="pb-legal-toc">
                        <div class="pb-legal-toc-h">On this page</div>
                        <?php foreach ($legalSections as $i => $sec): ?><a href="#<?= e($sec[0]) ?>"><span><?= $i + 1 ?></span><?= e($sec[1]) ?></a><?php endforeach; ?>
                        <div class="pb-legal-toc-h mt-4">Other policies</div>
                        <?php foreach ($pbLegalLinks as $slug => $name): if ($slug === $legalSlug) { continue; } ?><a href="<?= e(main_url() . '/' . $slug) ?>"><i class="las la-file-alt"></i><?= e($name) ?></a><?php endforeach; ?>
                    </div>
                </aside>
                <div class="col-lg-9">
                    <article class="pb-legal">
                        <p class="pb-legal-date"><i class="las la-calendar"></i> Last updated: <?= e(date('d M Y', strtotime($legalUpdated))) ?></p>
                        <?php foreach ($legalSections as $i => $sec): ?>
                        <section id="<?= e($sec[0]) ?>">
                            <h2><span><?= $i + 1 ?></span><?= e($sec[1]) ?></h2>
                            <?= $sec[2] ?>
                        </section>
                        <?php endforeach; ?>
                    </article>
                </div>
            </div>
        </div>
    </section>
</main>
<?php include PB_ROOT . '/footer.php'; ?>
