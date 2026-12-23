<?php
/* Opens a page of a running plugin: /dashboard/plugin?p=<slug>&v=<page>  (owner only). */
require __DIR__ . '/db.php';
require_login();
$slug = (string) ($_GET['p'] ?? '');
$view = (string) ($_GET['v'] ?? 'index');
$file = PB_ROOT . '/plugins/' . $slug . '/pages/' . $view . '.php';
if (!pb_licensed() || !pb_is_owner() || !pb_slug_ok($slug) || !preg_match('/^[a-z0-9-]{1,40}$/', $view)
    || empty($GLOBALS['pb_plugins_running'][$slug]) || !is_file($file)) {
    http_response_code(404);
    safe_redirect(app_url('plugins'));
}
$pageTitle = (string) (pb_plugins_installed()[$slug]['name'] ?? 'Plugin');
// The page runs first, so it can save a form and redirect; its output goes inside the dashboard layout.
ob_start();
try {
    (function () use ($file, &$pageTitle) {
        include $file;
    })();
} catch (Throwable $e) {
    error_log('[plugin] ' . $slug . '/' . $view . ': ' . $e->getMessage());
    echo '<div class="alert alert-danger">This plugin page has a problem. Please contact the plugin maker.</div>';
}
$pbPluginHtml = ob_get_clean();
include __DIR__ . '/header.php';
?>
<div class="page-content">
    <div class="container-fluid">
        <?php ui_title($pageTitle); ?>
        <?= $pbPluginHtml ?>
    </div>
</div>
<?php include __DIR__ . '/footer.php'; ?>
