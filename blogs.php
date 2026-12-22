<?php
require_once __DIR__ . '/dashboard/db.php';
require_once PB_ROOT . '/includes/blog.php';

$category = input($_GET, 'category', 60);
$catSlug = input($_GET, 'cat', 80);
$q = input($_GET, 'q', 80);
$page = max(1, (int) ($_GET['page'] ?? 1));
$today = date('Y-m-d');
$cats = db_rows("SELECT category, COUNT(*) c FROM blogs WHERE status = 1 AND category <> '' AND (date = '' OR date <= ?) GROUP BY category ORDER BY c DESC", 's', [date('Y-m-d')]);

// Clean URL /blog/category/<slug>: find the category name for the slug.
if ($catSlug !== '') {
    foreach ($cats as $c) {
        if (blog_cat_slug($c['category']) === $catSlug) {
            $category = $c['category'];
        }
    }
    if ($category === '') {
        http_response_code(404);
        include __DIR__ . '/404.php';
        exit;
    }
}

// Old URLs (/blogs?category=X&page=N) move to the clean ones with a permanent redirect.
// Searches (?q=) stay on the query string because they are not indexed.
$pbReqPath = (string) strtok($_SERVER['REQUEST_URI'] ?? '', '?');
if ($q === '' && preg_match('#/blogs(\.php)?/?$#', $pbReqPath)) {
    header('Location: ' . blog_list_url($category, $page), true, 301);
    exit;
}

$where = 'status = 1 AND (date = \'\' OR date <= ?)';
$types = 's';
$params = [$today];
if ($category !== '') {
    $where .= ' AND category = ?';
    $types .= 's';
    $params[] = $category;
}
if ($q !== '') {
    $where .= ' AND (title LIKE ? OR excerpt LIKE ? OR keywords LIKE ?)';
    $like = '%' . $q . '%';
    $types .= 'sss';
    array_push($params, $like, $like, $like);
}
$total = (int) db_value("SELECT COUNT(*) FROM blogs WHERE $where", $types, $params);
$pagination = paginate($page, 12, $total);
$blogs = db_rows("SELECT slug, title, image, date, editor1, excerpt, category, read_minutes FROM blogs WHERE $where ORDER BY date DESC, id DESC LIMIT ?, ?",
    $types . 'ii', array_merge($params, [$pagination['offset'], $pagination['limit']]));

$page_canonical = blog_list_url($category, $page);
$page_name = $category === '' && $q === '' && $page === 1 ? 'Blogs' : '';
$page_title = ($category !== '' ? $category . ' Guides' : 'Survey Operations Guides & Blog') . ($page > 1 ? ' – Page ' . $page : '') . ' | ' . setting('site_name');
$page_description = $category !== ''
    ? 'Practical ' . strtolower($category) . ' guides for survey panels, fieldwork teams and research agencies.'
    : 'Free guides on survey projects, vendors, redirects, data quality and growing a fieldwork business – from beginner basics to expert operations.';
$page_noindex = $q !== '';
$page_jsonld = [[
    '@context' => 'https://schema.org', '@type' => 'CollectionPage', 'name' => $page_title, 'url' => $page_canonical,
    'mainEntity' => ['@type' => 'ItemList', 'itemListElement' => array_map(function ($b, $i) {
        return ['@type' => 'ListItem', 'position' => $i + 1, 'url' => blog_url($b['slug']), 'name' => clean_text($b['title'])];
    }, $blogs, array_keys($blogs))],
]];
include __DIR__ . '/header.php';

// Page links: clean URLs, or ?q=...&page=N while searching.
$qs = function ($extra) use ($category, $q) {
    if ($q === '') {
        return blog_list_url($category, (int) ($extra['page'] ?? 1));
    }
    return main_url() . '/blog?' . http_build_query(array_merge(array_filter(['category' => $category, 'q' => $q]), $extra));
};
?>
<main id="main" class="site-main">
    <section class="pb-hero-site" style="padding-bottom:50px">
        <span class="pb-blob b1"></span><span class="pb-blob b2"></span>
        <div class="container position-relative text-center">
            <span class="pb-pill mb-3"><span class="pb-dot"></span> <?= number_format($total) ?> free guides</span>
            <h1 class="mb-3"><?= $category !== '' ? e($category) : 'Learn survey operations, <span class="pb-grad-text">beginner to expert</span>' ?></h1>
            <p class="lead mx-auto">Step-by-step guides on survey projects, vendors, redirects, data quality and growing your fieldwork business.</p>
            <form class="d-flex justify-content-center mt-4" method="get" action="<?= e(main_url()) ?>/blog" role="search">
                <?php if ($category !== ''): ?><input type="hidden" name="category" value="<?= e($category) ?>"><?php endif; ?>
                <div class="input-group" style="max-width:520px">
                    <input type="search" name="q" value="<?= e($q) ?>" class="form-control form-control-lg" placeholder="Search guides, e.g. CPI, redirects, fraud" aria-label="Search guides">
                    <button class="btn btn-primary px-4"><i class="las la-search"></i></button>
                </div>
            </form>
        </div>
    </section>

    <section class="pb-section pt-4">
        <div class="container">
            <div class="text-center mb-4">
                <a class="pb-chip <?= $category === '' ? 'active' : '' ?>" href="<?= e(blog_list_url()) ?>">All</a>
                <?php foreach ($cats as $c): ?>
                    <a class="pb-chip <?= $category === $c['category'] ? 'active' : '' ?>" href="<?= e(blog_list_url($c['category'])) ?>"><?= e($c['category']) ?> <span class="opacity-75">(<?= (int) $c['c'] ?>)</span></a>
                <?php endforeach; ?>
            </div>

            <?php if (!$blogs): ?>
                <p class="text-center text-muted py-5">No guides found<?= $q !== '' ? ' for “' . e($q) . '”' : '' ?>. <a href="<?= e(blog_list_url()) ?>">See all guides</a></p>
            <?php endif; ?>
            <div class="row g-4">
                <?php foreach ($blogs as $row): ?>
                    <div class="col-lg-4 col-md-6"><?php blog_card($row); ?></div>
                <?php endforeach; ?>
            </div>

            <?php if ($pagination['total_pages'] > 1): ?>
            <nav class="mt-5" aria-label="Guide pages">
                <ul class="pagination pb-pages">
                    <?php $pbCur = (int) $pagination['current_page']; $pbTot = (int) $pagination['total_pages']; ?>
                    <li class="page-item<?= $pagination['has_prev'] ? '' : ' disabled' ?>"><a class="page-link" href="<?= e($qs(['page' => max(1, $pbCur - 1)])) ?>" rel="prev" aria-label="Previous page"><i class="las la-angle-left"></i></a></li>
                    <?php $pbPrev = 0; for ($p = 1; $p <= $pbTot; $p++): if ($p !== 1 && $p !== $pbTot && abs($p - $pbCur) > 1) { continue; } ?>
                        <?php if ($p - $pbPrev > 1): ?><li class="page-item disabled"><span class="page-link">…</span></li><?php endif; $pbPrev = $p; ?>
                        <li class="page-item<?= $p === $pbCur ? ' active' : '' ?>"><a class="page-link" href="<?= e($qs(['page' => $p])) ?>"<?= $p === $pbCur ? ' aria-current="page"' : '' ?>><?= $p ?></a></li>
                    <?php endfor; ?>
                    <li class="page-item<?= $pagination['has_next'] ? '' : ' disabled' ?>"><a class="page-link" href="<?= e($qs(['page' => min($pbTot, $pbCur + 1)])) ?>" rel="next" aria-label="Next page"><i class="las la-angle-right"></i></a></li>
                </ul>
            </nav>
            <?php endif; ?>

            <div class="pb-cta text-center mt-5">
                <h2 class="mb-2">Put these guides into practice</h2>
                <p class="mb-4">Run your next survey project in <?= e(setting('site_name')) ?> – free plan, no card needed.</p>
                <a href="<?= e(main_url()) ?>/dashboard/register" class="button pb-btn-white">Start free</a>
            </div>
        </div>
    </section>
</main>
<?php include __DIR__ . '/footer.php'; ?>
