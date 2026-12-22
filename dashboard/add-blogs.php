<?php
require __DIR__ . '/db.php';
require_admin();
include __DIR__ . '/header.php';

$blogAction = base_url() . '/dashboard/function/blogfunction.php';
$page = max(1, (int) ($_GET['page'] ?? 1));
// Tabs: all / live (published, date reached) / scheduled (published, future date) / hidden.
$today = date('Y-m-d');
$show = (string) ($_GET['show'] ?? '');
$shows = [
    '' => ['All', '1=1', 'id DESC'],
    'live' => ['Live', "status = 1 AND (date = '' OR date <= ?)", "date DESC, id DESC"],
    'scheduled' => ['Scheduled', "status = 1 AND date > ?", "date ASC, id ASC"],
    'hidden' => ['Hidden', 'status <> 1', 'id DESC'],
];
if (!isset($shows[$show])) {
    $show = '';
}
$counts = [];
foreach ($shows as $k => $def) {
    $counts[$k] = (int) db_value('SELECT COUNT(*) FROM blogs WHERE ' . $def[1], strpos($def[1], '?') !== false ? 's' : '', strpos($def[1], '?') !== false ? [$today] : []);
}
$total = $counts[$show];
$pagination = paginate($page, 10, $total);
$where = $shows[$show][1];
$params = strpos($where, '?') !== false ? [$today] : [];
$blogs = db_rows('SELECT id, title, image, image2, date, created_at, status FROM blogs WHERE ' . $where . ' ORDER BY ' . $shows[$show][2] . ' LIMIT ?, ?',
    str_repeat('s', count($params)) . 'ii', array_merge($params, [$pagination['offset'], $pagination['limit']]));
$nextUp = db_value("SELECT MIN(date) FROM blogs WHERE status = 1 AND date > ?", 's', [$today]);
$lastUp = db_value("SELECT MAX(date) FROM blogs WHERE status = 1 AND date > ?", 's', [$today]);
$pgUrl = function ($p) use ($show) {
    $q = array_filter(['show' => $show, 'page' => $p > 1 ? $p : null]);
    return $q ? '?' . http_build_query($q) : '?';
};
?>
<div class="page-content">
    <div class="container-fluid">
        <?php ui_title('Blogs & SEO', 'Write guides for the website and set the SEO of the blog page.', '<a href="' . e(main_url()) . '/blogs" target="_blank" rel="noopener" class="btn btn-soft-primary btn-sm" data-no-pjax><i class="ri-external-link-line"></i> View blog</a>'); ?>

        <?php $seoPageName = 'Blogs'; require PB_ROOT . '/includes/pages/seo-form.php'; ?>

        <div class="card">
            <div class="card-body d-flex flex-wrap align-items-center gap-3">
                <div class="flex-grow-1">
                    <h5 class="mb-1"><i class="ri-book-open-line text-primary"></i> Built-in SEO guides</h5>
                    <div class="text-muted small">105+ ready-made guides live in <code>setup/blogs/*.txt</code>. They are imported automatically after an update; use this button to re-import now. Existing guides are updated by URL, nothing is deleted.</div>
                </div>
                <form method="post" action="<?= e($blogAction) ?>"><button class="btn btn-soft-primary" name="import-guides" value="1"><i class="ri-download-2-line"></i> Import / update guides</button></form>
                <a href="<?= e(main_url()) ?>/sitemap.xml" target="_blank" class="btn btn-light"><i class="ri-map-2-line"></i> Sitemap</a>
            </div>
        </div>

        <div class="card">
            <div class="card-header d-flex align-items-center gap-2">
                <h5 class="card-title mb-0 flex-grow-1"><i class="ri-quill-pen-line text-primary"></i> Write a new blog</h5>
                <button type="button" class="btn btn-sm btn-soft-primary" data-bs-toggle="collapse" data-bs-target="#pbNewBlog" aria-expanded="false"><i class="ri-add-line"></i> New blog</button>
            </div>
            <div class="collapse" id="pbNewBlog">
                <div class="card-body">
                    <form action="<?= e($blogAction) ?>" method="post" enctype="multipart/form-data" class="row g-3" data-no-pjax>
                        <div class="col-md-8"><label class="form-label" for="bl_title">Title <span class="text-danger">*</span></label><input type="text" id="bl_title" name="title" class="form-control" maxlength="255" required></div>
                        <div class="col-md-4"><label class="form-label" for="bl_date">Date</label><input type="date" id="bl_date" name="date" class="form-control"></div>
                        <div class="col-6"><label class="form-label" for="bl_cat">Category</label><input type="text" id="bl_cat" name="category" list="blogCats" class="form-control" maxlength="60" placeholder="e.g. Survey Operations"><datalist id="blogCats"><?php foreach (['Market Research Basics', 'Survey Operations', 'Vendor Management', 'Data Quality & Fraud', 'Panel & Sampling', 'Growth & Business', 'PrimeBzr Guides', 'Careers & Skills', 'Survey Design'] as $pbC): ?><option value="<?= e($pbC) ?>"><?php endforeach; ?></datalist></div>
                        <div class="col-6"><label class="form-label" for="bl_kw">SEO keywords</label><input type="text" id="bl_kw" name="keywords" class="form-control" maxlength="255" placeholder="comma separated"></div>
                        <div class="col-12"><label class="form-label" for="bl_ex">Meta description / summary <span class="text-muted fw-normal">(about 160 characters)</span></label><textarea id="bl_ex" name="excerpt" class="form-control" rows="2" maxlength="320"></textarea></div>
                        <div class="col-md-6"><label class="form-label" for="bl_img1">Cover image</label><input type="file" id="bl_img1" name="image" class="form-control" accept="image/jpeg,image/png,image/gif,image/webp"></div>
                        <div class="col-md-6"><label class="form-label" for="bl_img2">Second image</label><input type="file" id="bl_img2" name="image2" class="form-control" accept="image/jpeg,image/png,image/gif,image/webp"></div>
                        <div class="col-12"><label class="form-label">Short description</label><textarea style="visibility: hidden;" id="editor1" name="editor1"></textarea></div>
                        <div class="col-12"><label class="form-label">Full article</label><textarea style="visibility: hidden;" id="editor2" name="editor2"></textarea></div>
                        <div class="col-12 text-end"><button type="submit" name="insert-blog" value="1" class="btn btn-success px-4"><i class="ri-add-circle-line"></i> Add blog</button></div>
                    </form>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header d-flex align-items-center"><h5 class="card-title mb-0 flex-grow-1"><i class="ri-article-line text-primary"></i> All blogs</h5><span class="badge bg-primary-subtle text-primary"><?= number_format($counts['']) ?></span></div>
            <div class="card-body">
                <div class="pb-chipbar pb-blog-tabs" role="tablist" aria-label="Show blogs">
                    <?php foreach ($shows as $k => $def): ?>
                        <a href="<?= e($k === '' ? '?' : '?show=' . $k) ?>" class="btn btn-sm rounded-pill <?= $show === $k ? 'btn-primary' : 'btn-soft-secondary' ?>" role="tab" aria-selected="<?= $show === $k ? 'true' : 'false' ?>"><?= e($def[0]) ?> <span class="ms-1 opacity-75"><?= number_format($counts[$k]) ?></span></a>
                    <?php endforeach; ?>
                </div>
                <?php if ($counts['scheduled'] > 0): ?>
                    <div class="alert alert-info py-2 small mb-3"><i class="ri-calendar-schedule-line"></i> <b><?= number_format($counts['scheduled']) ?></b> posts are scheduled. Next one goes live on <b><?= e(date('d M Y', strtotime($nextUp))) ?></b>, the last on <b><?= e(date('d M Y', strtotime($lastUp))) ?></b>. Each post appears on the website by itself on its date.</div>
                <?php endif; ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 pb-table pb-table-cards pb-blog-list">
                        <thead class="table-light"><tr><th>Blog</th><th>Date</th><th>Added</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
                        <tbody>
                        <?php if (!$blogs): ?><tr><td colspan="5" class="text-center text-muted py-4"><?= $show === '' ? 'No blogs yet.' : 'Nothing here.' ?></td></tr><?php endif; ?>
                        <?php foreach ($blogs as $row): ?>
                            <tr>
                                <td data-label="" class="pb-blog-main">
                                    <div class="d-flex align-items-center gap-2 min-w-0">
                                        <span class="pb-blog-thumb"><?php if ($row['image'] !== ''): ?><img src="<?= e(storage_url($row['image'])) ?>" alt="" loading="lazy"><?php else: ?><i class="ri-image-line"></i><?php endif; ?></span>
                                        <span class="fw-semibold pb-blog-title"><?= e($row['title']) ?></span>
                                    </div>
                                </td>
                                <?php $pbFuture = $row['date'] !== '' && $row['date'] > $today; ?>
                                <td data-label="Date" class="text-nowrap"><?= $row['date'] !== '' ? e(date('d M Y', strtotime($row['date']))) : '<span class="text-muted">—</span>' ?></td>
                                <td data-label="Added" class="small text-muted"><?= e(fmt_datetime($row['created_at'])) ?></td>
                                <td data-label="Status">
                                    <form method="post" action="<?= e($blogAction) ?>" class="m-0">
                                        <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                                        <?php if ((int) $row['status'] === 1): ?>
                                            <?php if ($pbFuture): ?>
                                                <button type="submit" name="status-btn" value="1" class="btn btn-sm btn-soft-info rounded-pill" title="Goes live by itself on <?= e(date('d M Y', strtotime($row['date']))) ?>. Tap to hide"><i class="ri-calendar-schedule-line"></i> Scheduled</button>
                                                <div class="small text-muted mt-1">Live on <?= e(date('d M', strtotime($row['date']))) ?></div>
                                            <?php else: ?>
                                                <button type="submit" name="status-btn" value="1" class="btn btn-sm btn-soft-success rounded-pill" title="On the website. Tap to hide"><i class="ri-eye-line"></i> Live</button>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <button type="submit" name="status-btn" value="1" class="btn btn-sm btn-soft-secondary rounded-pill" title="Not on the website. Tap to publish"><i class="ri-eye-off-line"></i> Hidden</button>
                                        <?php endif; ?>
                                    </form>
                                </td>
                                <td data-label="" class="text-end text-nowrap pb-blog-act">
                                    <a href="<?= e(base_url()) ?>/dashboard/edit-blog?id=<?= (int) $row['id'] ?>" class="btn btn-sm btn-soft-primary"><i class="ri-edit-line"></i> Edit</a>
                                    <form method="post" action="<?= e($blogAction) ?>" class="d-inline m-0">
                                        <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                                        <button class="btn btn-sm btn-soft-danger" type="submit" name="blog-delete" value="1" onclick="return confirm('Delete this blog?')"><i class="ri-delete-bin-line"></i><span class="d-none d-sm-inline"> Delete</span></button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php if ($pagination['total_pages'] > 1):
                    $pbPg = $pagination['current_page']; $pbTp = $pagination['total_pages']; ?>
                <nav class="mt-3 pb-pager"><ul class="pagination pagination-sm justify-content-center justify-content-md-end flex-wrap mb-0">
                    <li class="page-item<?= $pagination['has_prev'] ? '' : ' disabled' ?>"><a class="page-link" href="<?= e($pgUrl($pbPg - 1)) ?>" aria-label="Previous"><i class="ri-arrow-left-s-line"></i></a></li>
                    <?php $pbLast = 0; for ($p = 1; $p <= $pbTp; $p++):
                        if ($p !== 1 && $p !== $pbTp && abs($p - $pbPg) > 1) { continue; }
                        if ($pbLast && $p - $pbLast > 1): ?><li class="page-item disabled"><span class="page-link">…</span></li><?php endif; $pbLast = $p; ?>
                        <li class="page-item <?= $p === $pbPg ? 'active' : '' ?>"><a class="page-link" href="<?= e($pgUrl($p)) ?>"><?= $p ?></a></li>
                    <?php endfor; ?>
                    <li class="page-item<?= $pagination['has_next'] ? '' : ' disabled' ?>"><a class="page-link" href="<?= e($pgUrl($pbPg + 1)) ?>" aria-label="Next"><i class="ri-arrow-right-s-line"></i></a></li>
                </ul></nav>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<?php include __DIR__ . '/footer.php'; ?>
