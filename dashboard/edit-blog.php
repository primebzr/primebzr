<?php
require __DIR__ . '/db.php';
require_admin();
include __DIR__ . '/header.php';

$id = (int) ($_GET['id'] ?? 0);
$stmt = $conn->prepare('SELECT * FROM blogs WHERE id = ?');
$stmt->bind_param('i', $id);
$stmt->execute();
$blog = $stmt->get_result()->fetch_assoc();
$stmt->close();
if (!$blog) {
    flash('error', 'Blog not found.');
    safe_redirect(base_url() . '/dashboard/add-blogs');
}
?>
<div class="page-content">
    <div class="container-fluid">
        <div class="row">
            <div class="col-12">
                <div class="page-title-box d-sm-flex align-items-center justify-content-between">
                    <h4 class="mb-sm-0">Edit Blog</h4>
                    <div class="page-title-right">
                        <ol class="breadcrumb m-0">
                            <li class="breadcrumb-item"><a href="<?= e(base_url()) ?>/dashboard">Dashboard</a></li>
                            <li class="breadcrumb-item"><a href="<?= e(base_url()) ?>/dashboard/add-blogs">Blogs</a></li>
                            <li class="breadcrumb-item active">Edit Blog</li>
                        </ol>
                    </div>
                </div>
            </div>
        </div>

        <?php $seoPageName = $blog['title']; require PB_ROOT . '/includes/pages/seo-form.php'; ?>

        <div class="row">
            <div class="col-xl-12">
                <div class="card">
                    <div class="card-body">
                        <form action="<?= e(base_url()) ?>/dashboard/function/blogfunction.php" method="post" enctype="multipart/form-data">
                            <input type="hidden" name="id" value="<?= (int) $blog['id'] ?>">
                            <div class="table-responsive">
                                <table class="table table-bordered pb-form-grid table-nowrap align-middle mb-0">
                                    <tbody>
                                        <tr>
                                            <td>Title <input type="text" name="title" value="<?= e($blog['title']) ?>" class="form-control" maxlength="255" required></td>
                                            <td>Date <input type="date" name="date" value="<?= e($blog['date']) ?>" class="form-control"></td>
                                        </tr><tr>
                                            <td>Category <input type="text" name="category" list="blogCats" value="<?= e($blog['category'] ?? '') ?>" class="form-control" maxlength="60"><datalist id="blogCats"><?php foreach (['Market Research Basics', 'Survey Operations', 'Vendor Management', 'Data Quality & Fraud', 'Panel & Sampling', 'Growth & Business', 'PrimeBzr Guides', 'Careers & Skills', 'Survey Design'] as $pbC): ?><option value="<?= e($pbC) ?>"><?php endforeach; ?></datalist></td>
                                            <td>SEO keywords <input type="text" name="keywords" value="<?= e($blog['keywords'] ?? '') ?>" class="form-control" maxlength="255"></td>
                                        </tr><tr>
                                            <td colspan="2">Meta description / summary <textarea name="excerpt" class="form-control" rows="2" maxlength="320"><?= e_textarea($blog['excerpt'] ?? '') ?></textarea></td>
                                        </tr>
                                        <tr>
                                            <td>Upload Image :-
                                                <?php if ($blog['image'] !== ''): ?><img src="<?= e(storage_url($blog['image'])) ?>" alt="Image" width="40"><?php else: ?>No image<?php endif; ?>
                                                <input type="file" name="image" class="form-control" accept="image/jpeg,image/png,image/gif,image/webp">
                                            </td>
                                            <td>Upload Image2 :-
                                                <?php if ($blog['image2'] !== ''): ?><img src="<?= e(storage_url($blog['image2'])) ?>" alt="Image" width="40"><?php else: ?>No image<?php endif; ?>
                                                <input type="file" name="image2" class="form-control" accept="image/jpeg,image/png,image/gif,image/webp">
                                            </td>
                                        </tr>
                                        <tr>
                                            <td colspan="2">Short Description <textarea style="visibility: hidden;" id="editor1" name="editor1"><?= e_textarea($blog['editor1']) ?></textarea></td>
                                        </tr>
                                        <tr>
                                            <td colspan="2">Other Description <textarea style="visibility: hidden;" id="editor2" name="editor2"><?= e_textarea($blog['editor2']) ?></textarea></td>
                                        </tr>
                                        <tr>
                                            <td class="text-end" colspan="2"><button type="submit" name="update-blog" value="1" class="btn btn-success">Update</button></td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php include __DIR__ . '/footer.php'; ?>
