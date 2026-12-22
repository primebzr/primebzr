<?php
/**
 * SEO meta form for one public page. Expects $seoPageName (string).
 */
if (!defined('PB_CORE_LOADED')) {
    http_response_code(403);
    exit;
}
$seoRow = ['title' => '', 'description' => '', 'keywords' => '', 'canonical' => ''];
if ($seoPageName !== '') {
    $seoStmt = $conn->prepare('SELECT title, description, keywords, canonical FROM seo WHERE page_name = ? LIMIT 1');
    $seoStmt->bind_param('s', $seoPageName);
    $seoStmt->execute();
    $found = $seoStmt->get_result()->fetch_assoc();
    $seoStmt->close();
    if ($found) {
        $seoRow = $found;
    }
}
?>
<div class="row">
    <div class="col-xxl-12">
        <div class="card">
            <div class="card-header align-items-center d-flex">
                <h4 class="card-title mb-0 flex-grow-1">Page SEO Content</h4>
            </div>
            <div class="card-body">
                <form action="<?= e(base_url()) ?>/dashboard/function/seofunction.php" method="post">
                    <input type="hidden" name="page_name" value="<?= e($seoPageName) ?>">
                    <div class="mb-3">
                        <label class="form-label" for="seoTitle">Title</label>
                        <input type="text" class="form-control" id="seoTitle" name="title" maxlength="255" value="<?= e($seoRow['title']) ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="seoCanonical">Canonical Link</label>
                        <input type="url" class="form-control" id="seoCanonical" name="canonical" maxlength="255" value="<?= e($seoRow['canonical']) ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="seoKeywords">Keywords</label>
                        <input type="text" class="form-control" id="seoKeywords" name="keywords" value="<?= e($seoRow['keywords']) ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="seoDescription">Meta Description</label>
                        <textarea class="form-control" id="seoDescription" rows="3" name="description"><?= e($seoRow['description']) ?></textarea>
                    </div>
                    <div class="text-end">
                        <button type="submit" name="update-seo" value="1" class="btn btn-success">Update</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
