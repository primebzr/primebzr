<?php
require_once __DIR__ . '/dashboard/db.php';
require_once PB_ROOT . '/includes/blog.php';
require_once PB_ROOT . '/includes/site-ui.php';
require_once PB_ROOT . '/includes/site-content.php';

$slug = input($_GET, 'slug', 255);
$blog = null;
if ($slug !== '') {
    // Scheduled posts (date in the future) stay hidden until their day.
    $rows = db_rows("SELECT * FROM blogs WHERE status = 1 AND slug = ? AND (date = '' OR date <= ?) ORDER BY id DESC LIMIT 1", 'ss', [$slug, date('Y-m-d')]);
    $blog = $rows ? $rows[0] : null;
}
if (!$blog) {
    http_response_code(404);
    include __DIR__ . '/404.php';
    exit;
}

$title = clean_text($blog['title']);
$blogUrl = blog_url($blog['slug']);
$lead = blog_render($blog['editor1']);
$body = blog_render($blog['editor2']);
// Link the guide to the product: first mentions go to feature pages, and the best matches get cards below.
$body = site_link_features($body, 4);
$pbAllFeatures = site_features();
$pbBlogFeatures = [];
foreach (array_keys(site_features_in($blog['title'] . ' ' . $blog['title'] . ' ' . $blog['editor1'] . ' ' . $blog['editor2'], 3)) as $pbSlug) {
    $pbF = $pbAllFeatures[$pbSlug];
    $pbBlogFeatures[] = [$pbF['icon'], $pbF['name'], $pbF['short'], main_url() . '/features/' . $pbSlug];
}
if (count($pbBlogFeatures) < 3) {
    foreach (['survey-redirects', 'vendor-management', 'live-reports'] as $pbSlug) {
        $pbF = $pbAllFeatures[$pbSlug];
        $pbCard = [$pbF['icon'], $pbF['name'], $pbF['short'], main_url() . '/features/' . $pbSlug];
        if (count($pbBlogFeatures) < 3 && !in_array($pbCard, $pbBlogFeatures, true)) {
            $pbBlogFeatures[] = $pbCard;
        }
    }
}
$published = !empty($blog['date']) && strtotime($blog['date']) ? date('Y-m-d', strtotime($blog['date'])) : date('Y-m-d');
$style = blog_category_style($blog['category']);

// Table of contents from the h2 headings (they carry ids from the importer).
preg_match_all('#<h2 id="([^"]+)">(.*?)</h2>#s', $body, $m, PREG_SET_ORDER);
$toc = array_filter($m, function ($h) { return $h[1] !== 'faq'; });

// FAQ pairs for FAQPage schema.
preg_match_all('#<h3 class="faq-q">(.*?)</h3>\s*<p class="faq-a">(.*?)</p>#s', $body, $fq, PREG_SET_ORDER);
$faq = array_map(function ($x) {
    return ['@type' => 'Question', 'name' => clean_text(strip_tags($x[1])), 'acceptedAnswer' => ['@type' => 'Answer', 'text' => clean_text(strip_tags($x[2]))]];
}, $fq);

$related = db_rows('SELECT slug, title, image, date, editor1, excerpt, category, read_minutes FROM blogs
    WHERE status = 1 AND id <> ? AND category = ? AND date <= ? ORDER BY RAND() LIMIT 3', 'iss', [(int) $blog['id'], (string) $blog['category'], date('Y-m-d')]);
if (count($related) < 3) {
    $related = array_merge($related, db_rows('SELECT slug, title, image, date, editor1, excerpt, category, read_minutes FROM blogs
        WHERE status = 1 AND id <> ? AND category <> ? AND date <= ? ORDER BY date DESC LIMIT ' . (3 - count($related)), 'iss', [(int) $blog['id'], (string) $blog['category'], date('Y-m-d')]));
}

$page_name = $blog['title'];
$page_title = mb_strlen($title) > 52 ? $title : $title . ' | ' . setting('site_name'); // keep titles short for Google
$page_description = blog_excerpt($blog, 40);
$page_keywords = $blog['keywords'] !== '' ? $blog['keywords'] : null;
$og_type = 'article';
$page_image = pb_share_image((string) $blog['image']); // a JPG card even when the post image is WebP
$page_jsonld = [[
    '@context' => 'https://schema.org', '@type' => 'BlogPosting', 'headline' => mb_substr($title, 0, 110), 'description' => $page_description,
    'datePublished' => $published, 'dateModified' => $published, 'mainEntityOfPage' => $blogUrl, 'url' => $blogUrl,
    'articleSection' => $blog['category'] ?: 'Guides', 'keywords' => $blog['keywords'],
    'author' => ['@type' => 'Organization', 'name' => setting('site_name') . ' Team', 'url' => main_url()],
    'publisher' => ['@type' => 'Organization', 'name' => setting('site_name'), 'url' => main_url()],
] + (!empty($blog['image']) ? ['image' => storage_url($blog['image'])] : []), [
    '@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => [
        ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => main_url() . '/'],
        ['@type' => 'ListItem', 'position' => 2, 'name' => 'Guides', 'item' => blog_list_url()],
        ['@type' => 'ListItem', 'position' => 3, 'name' => $title, 'item' => $blogUrl],
    ],
]];
if ($faq) {
    $page_jsonld[] = ['@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => $faq];
}
include __DIR__ . '/header.php';
?>
<div class="pb-progress-bar" aria-hidden="true"></div>
<main id="main" class="site-main">
    <section class="pb-hero-site" style="padding-bottom:40px">
        <span class="pb-blob b1"></span><span class="pb-blob b2"></span>
        <div class="container position-relative">
            <nav aria-label="breadcrumb" class="mb-3">
                <ol class="breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="<?= e(main_url()) ?>">Home</a></li>
                    <li class="breadcrumb-item"><a href="<?= e(blog_list_url()) ?>">Guides</a></li>
                    <?php if ($blog['category'] !== ''): ?><li class="breadcrumb-item"><a href="<?= e(blog_list_url($blog['category'])) ?>"><?= e($blog['category']) ?></a></li><?php endif; ?>
                </ol>
            </nav>
            <div class="row align-items-center g-4">
                <div class="col-lg-8">
                    <?php if ($blog['category'] !== ''): ?><span class="pb-pill mb-3" style="color:<?= e($style[0]) ?>"><i class="las <?= e($style[2]) ?>"></i> <?= e($blog['category']) ?></span><?php endif; ?>
                    <h1 class="mb-3" style="font-size:clamp(1.8rem,3.6vw,2.8rem)"><?= e($title) ?></h1>
                    <div class="pb-meta" style="font-size:.95rem">
                        <span><i class="las la-calendar"></i> <?= e(date('d F Y', strtotime($published))) ?></span>
                        <?php if ((int) $blog['read_minutes'] > 0): ?><span><i class="las la-clock"></i> <?= (int) $blog['read_minutes'] ?> min read</span><?php endif; ?>
                        <span><i class="las la-user-edit"></i> <?= e(setting('site_name')) ?> Team</span>
                    </div>
                </div>
                <?php if (!empty($blog['image'])): ?>
                <div class="col-lg-4"><div class="rounded-4 overflow-hidden shadow"><?= blog_cover($blog, false) ?></div></div>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <section class="pb-section pt-4">
        <div class="container">
            <div class="row g-4 g-lg-5">
                <div class="col-lg-8">
                    <article class="pb-article">
                        <div class="fs-5 mb-4" style="color:#344054"><?= $lead ?></div>
                        <?php if (!empty($blog['image2'])): ?><img src="<?= e(storage_url($blog['image2'])) ?>" alt="<?= e($title) ?>" class="img-fluid rounded-4 mb-4" loading="lazy"><?php endif; ?>
                        <?= $body ?>
                    </article>

                    <div class="pb-blog-feats mt-5">
                        <div class="d-flex align-items-end justify-content-between flex-wrap gap-2 mb-3">
                            <h2 class="h4 mb-0">Do this in <?= e(setting('site_name')) ?></h2>
                            <a href="<?= e(main_url()) ?>/features" class="pb-more small">All features <i class="las la-long-arrow-alt-right"></i></a>
                        </div>
                        <?php site_link_cards($pbBlogFeatures, 'col-md-4'); ?>
                    </div>

                    <div class="pb-cta mt-5">
                        <div class="row align-items-center g-3 position-relative">
                            <div class="col-md-8">
                                <h2 class="h3 mb-2">Run your surveys the easy way</h2>
                                <p class="mb-0">Unique vendor links, automatic redirects and live reports – free for your first <?= (int) plan_limits('free')['projects'] ?: 5 ?> projects.</p>
                            </div>
                            <div class="col-md-4 text-md-end"><a href="<?= e(main_url()) ?>/dashboard/register" class="button pb-btn-white">Start free</a></div>
                        </div>
                    </div>

                    <div class="d-flex align-items-center gap-2 mt-4 pb-share">
                        <span class="fw-semibold me-2">Share:</span>
                        <a href="https://www.linkedin.com/sharing/share-offsite/?url=<?= e(rawurlencode($blogUrl)) ?>" target="_blank" rel="noopener" aria-label="Share on LinkedIn"><i class="lab la-linkedin-in"></i></a>
                        <a href="https://wa.me/?text=<?= e(rawurlencode($title . ' ' . $blogUrl)) ?>" target="_blank" rel="noopener" aria-label="Share on WhatsApp"><i class="lab la-whatsapp"></i></a>
                        <a href="https://twitter.com/intent/tweet?url=<?= e(rawurlencode($blogUrl)) ?>&amp;text=<?= e(rawurlencode($title)) ?>" target="_blank" rel="noopener" aria-label="Share on X"><i class="lab la-twitter"></i></a>
                        <a href="https://www.facebook.com/sharer/sharer.php?u=<?= e(rawurlencode($blogUrl)) ?>" target="_blank" rel="noopener" aria-label="Share on Facebook"><i class="lab la-facebook-f"></i></a>
                    </div>
                </div>
                <aside class="col-lg-4">
                    <?php if (count($toc) >= 2): ?>
                    <nav class="pb-toc mb-4" aria-label="Contents">
                        <div class="fw-bold mb-2">In this guide</div>
                        <?php foreach ($toc as $h): ?><a href="#<?= e($h[1]) ?>"><?= e(clean_text(strip_tags($h[2]))) ?></a><?php endforeach; ?>
                        <hr>
                        <div class="fw-bold mb-2">Related features</div>
                        <?php foreach ($pbBlogFeatures as $pbC): ?><a href="<?= e($pbC[3]) ?>"><i class="las <?= e($pbC[0]) ?> me-1"></i><?= e($pbC[1]) ?></a><?php endforeach; ?>
                        <hr>
                        <a href="<?= e(main_url()) ?>/dashboard/register" class="btn btn-primary w-100 text-white text-center">Try it free</a>
                    </nav>
                    <?php else: ?>
                    <div class="pb-toc mb-4">
                        <div class="fw-bold mb-1">New to <?= e(setting('site_name')) ?>?</div>
                        <p class="small text-muted mb-3">Unique vendor links, automatic redirects and live reports. Free for your first <?= (int) plan_limits('free')['projects'] ?: 5 ?> projects.</p>
                        <a href="<?= e(main_url()) ?>/dashboard/register" class="btn btn-primary w-100 text-white text-center mb-3">Try it free</a>
                        <div class="fw-bold mb-2">Related features</div>
                        <?php foreach ($pbBlogFeatures as $pbC): ?><a href="<?= e($pbC[3]) ?>"><i class="las <?= e($pbC[0]) ?> me-1"></i><?= e($pbC[1]) ?></a><?php endforeach; ?>
                        <hr>
                        <div class="fw-bold mb-2">Explore guides</div>
                        <?php foreach (db_rows("SELECT category, COUNT(*) c FROM blogs WHERE status = 1 AND category <> '' AND (date = '' OR date <= ?) GROUP BY category ORDER BY c DESC LIMIT 8", 's', [date('Y-m-d')]) as $pbCat): ?>
                            <a href="<?= e(blog_list_url($pbCat['category'])) ?>"><?= e($pbCat['category']) ?> <span class="text-muted small">(<?= (int) $pbCat['c'] ?>)</span></a>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                </aside>
            </div>

            <?php if ($related): ?>
            <div class="mt-5 pt-3">
                <h2 class="pb-h2 mb-4">Keep learning</h2>
                <div class="row g-4">
                    <?php foreach ($related as $r): ?><div class="col-lg-4 col-md-6"><?php blog_card($r, 'h3'); ?></div><?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </section>
</main>
<?php include __DIR__ . '/footer.php'; ?>
