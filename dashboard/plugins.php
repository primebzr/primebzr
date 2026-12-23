<?php
/* Sold copy (licensed edition): plugin store, installed plugins and the dashboard update. */
require __DIR__ . '/db.php';
require_login();
if (!pb_licensed() || !pb_is_owner()) {
    safe_redirect(app_url(''));
}
$self = app_url('plugins');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    @set_time_limit(600);
    $act = input($_POST, 'action', 20);
    $slug = (string) ($_POST['slug'] ?? '');
    if ($act === 'refresh') {
        flash(pb_store_info(true) ? 'success' : 'error', pb_store_info() ? 'Up to date.' : 'The store could not be reached. ' . ($GLOBALS['pb_store_error'] ?? ''));
    } elseif ($act === 'core') {
        $err = pb_core_update();
        flash($err === '' ? 'success' : 'error', $err === '' ? 'Dashboard updated to version ' . pb_core_version() . '.' : $err);
    } elseif (pb_slug_ok($slug)) {
        $list = pb_plugins_installed();
        if ($act === 'install') {
            $err = pb_plugin_install($slug);
            flash($err === '' ? 'success' : 'error', $err === '' ? 'Plugin installed. You find it in the menu.' : $err);
        } elseif (($act === 'off' || $act === 'on') && isset($list[$slug])) {
            $list[$slug]['active'] = $act === 'on' ? 1 : 0;
            pb_plugins_save($list);
            flash('success', $act === 'on' ? 'Plugin switched on.' : 'Plugin switched off.');
        } elseif ($act === 'remove') {
            pb_plugin_remove($slug);
            flash('success', 'Plugin removed. Its saved values stay, in case you install it again.');
        }
    }
    safe_redirect($self);
}

// Opening this page asks the store again when the last check is older than 5 minutes.
$info = pb_store_info(time() - (int) setting('store_try_at') > 300);
$installed = pb_plugins_installed();
$store = (array) ($info['plugins'] ?? []);
$core = $info['core'] ?? null;
$mine = pb_core_version();
$hasUpdate = $core && version_compare((string) $core['version'], $mine, '>');
$bySlug = [];
foreach ($store as $p) {
    $bySlug[$p['slug']] = $p;
}
// Installed but no longer offered (deleted from the store): still listed so it can be removed.
foreach ($installed as $s => $p) {
    if (!isset($bySlug[$s])) {
        $bySlug[$s] = ['slug' => $s, 'name' => $p['name'] ?? $s, 'summary' => 'No longer in the store.', 'description' => '', 'icon' => '', 'price' => 0, 'price_type' => 'free', 'version' => $p['version'] ?? '', 'owned' => false, 'expires' => 0, 'was_owned' => true, 'gone' => true];
    }
}
$licInfo = pb_license_info();
$buyBase = rtrim((string) ($licInfo['server'] ?? ''), '/') . '/plugin-buy?key=' . rawurlencode((string) ($licInfo['key'] ?? '')) . '&back=' . rawurlencode($self);
$writable = is_writable(PB_ROOT) && (!is_dir(PB_ROOT . '/plugins') || is_writable(PB_ROOT . '/plugins'));
include __DIR__ . '/header.php';
?>
<div class="page-content">
    <div class="container-fluid">
        <?php ui_title('Plugins', 'Add new features to your dashboard. Bought plugins install with one click.',
            '<form method="post" class="d-inline"><input type="hidden" name="action" value="refresh"><button class="btn btn-soft-primary btn-sm"><i class="ri-refresh-line"></i> Check again</button></form>'); ?>

        <?php if (!$writable): ?><div class="alert alert-warning small"><i class="ri-error-warning-line"></i> The web server cannot write to the dashboard folder, so installs and updates will fail. Ask your hosting to give PHP write access.</div><?php endif; ?>
        <?php if (!$info): ?><div class="alert alert-warning small"><i class="ri-wifi-off-line"></i> The store could not be reached. Check the internet connection, then click “Check again”. <?= e((string) ($GLOBALS['pb_store_error'] ?? '')) ?></div><?php endif; ?>

        <div class="card mb-3"><div class="card-body d-flex flex-wrap gap-3 align-items-center">
            <div class="flex-grow-1">
                <h5 class="fs-15 mb-1"><i class="ri-download-cloud-2-line text-primary"></i> Dashboard version <?= e($mine !== '0' ? $mine : 'first') ?></h5>
                <?php if ($hasUpdate): ?>
                    <div class="small"><span class="badge bg-success">Update available: <?= e($core['version']) ?></span> <?= ($core['notes'] ?? '') !== '' ? e($core['notes']) : '' ?></div>
                    <div class="small text-muted mt-1">Your projects, leads, logo, settings and plugins stay. Taking a <a href="<?= e(app_url('backup')) ?>">backup</a> first is a good idea.</div>
                <?php else: ?>
                    <div class="small text-muted"><?= $info ? 'You have the newest version.' : 'Checking for updates needs the internet.' ?></div>
                <?php endif; ?>
            </div>
            <?php if ($hasUpdate): ?>
                <form method="post" onsubmit="if(!confirm('Install the update now? It takes about a minute.'))return false;this.querySelector('button').disabled=true;this.querySelector('button').innerHTML='Updating…';">
                    <input type="hidden" name="action" value="core"><button class="btn btn-success"><i class="ri-download-2-line"></i> Update now</button>
                </form>
            <?php endif; ?>
        </div></div>

        <?php if (!$bySlug && $info): ?><div class="card"><div class="card-body text-center text-muted p-5"><i class="ri-plug-line fs-1 d-block mb-2"></i>No plugins yet. New ones show up here.</div></div><?php endif; ?>
        <div class="row g-3">
            <?php foreach ($bySlug as $p):
                $inst = $installed[$p['slug']] ?? null;
                $owned = !empty($p['owned']);
                $ended = !$owned && !empty($p['was_owned']) && empty($p['gone']);
                $newer = $inst && $owned && version_compare((string) $p['version'], (string) $inst['version'], '>'); ?>
            <div class="col-md-6 col-xl-4">
                <div class="card h-100"><div class="card-body d-flex flex-column">
                    <div class="d-flex gap-3 mb-2">
                        <div style="width:52px;height:52px;flex:none" class="rounded bg-primary-subtle d-flex align-items-center justify-content-center overflow-hidden"><?= $p['icon'] !== '' ? '<img src="' . e($p['icon']) . '" alt="" style="width:52px;height:52px;object-fit:cover">' : '<i class="ri-plug-line fs-3 text-primary"></i>' ?></div>
                        <div style="min-width:0">
                            <h6 class="mb-0"><?= e($p['name']) ?></h6>
                            <div class="small text-muted"><?= e(pb_plugin_price_label($p)) ?><?= $p['version'] !== '' ? ' · v' . e($p['version']) : '' ?></div>
                            <div class="mt-1">
                                <?php if ($inst): ?><span class="badge <?= !empty($inst['active']) ? 'bg-success-subtle text-success' : 'bg-light text-muted' ?>"><?= !empty($inst['active']) ? 'Installed' : 'Switched off' ?></span><?php endif; ?>
                                <?php if ($owned && (int) $p['expires'] > 0): ?><span class="badge bg-info-subtle text-info">Until <?= e(fmt_date((int) $p['expires'])) ?></span><?php endif; ?>
                                <?php if ($ended): ?><span class="badge bg-danger-subtle text-danger">Ended – renew to use it</span><?php endif; ?>
                                <?php if ($newer): ?><span class="badge bg-warning-subtle text-warning">Update <?= e($p['version']) ?></span><?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <p class="small text-muted mb-2"><?= e($p['summary']) ?></p>
                    <?php if ((string) $p['description'] !== ''): ?><details class="small mb-2"><summary class="text-primary">More</summary><div class="text-muted mt-1"><?= nl2br(e($p['description'])) ?></div></details><?php endif; ?>
                    <div class="mt-auto d-flex flex-wrap gap-2">
                        <?php if (!$owned && empty($p['gone'])): ?>
                            <a class="btn btn-primary btn-sm" href="<?= e($buyBase . '&slug=' . rawurlencode($p['slug'])) ?>" target="_blank" rel="noopener" data-no-pjax><i class="ri-shopping-cart-2-line"></i> <?= $ended ? 'Renew' : 'Buy' ?></a>
                        <?php endif; ?>
                        <form method="post" class="d-flex flex-wrap gap-2">
                            <input type="hidden" name="slug" value="<?= e($p['slug']) ?>">
                            <?php if ($owned && (!$inst || $newer)): ?><button class="btn btn-success btn-sm" name="action" value="install"><i class="ri-download-2-line"></i> <?= $inst ? 'Update' : 'Install' ?></button><?php endif; ?>
                            <?php if ($owned && (int) $p['expires'] > 0 && empty($p['gone'])): ?><a class="btn btn-soft-primary btn-sm" href="<?= e($buyBase . '&slug=' . rawurlencode($p['slug'])) ?>" target="_blank" rel="noopener" data-no-pjax>Add time</a><?php endif; ?>
                            <?php if ($inst): ?>
                                <button class="btn btn-soft-secondary btn-sm" name="action" value="<?= !empty($inst['active']) ? 'off' : 'on' ?>"><?= !empty($inst['active']) ? 'Switch off' : 'Switch on' ?></button>
                                <button class="btn btn-soft-danger btn-sm" name="action" value="remove" onclick="return confirm('Remove this plugin?');"><i class="ri-delete-bin-line"></i></button>
                            <?php endif; ?>
                        </form>
                    </div>
                    <?php if (!$owned && empty($p['gone'])): ?><div class="small text-muted mt-2">After paying, come back and click “Check again”.</div><?php endif; ?>
                </div></div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>
<?php include __DIR__ . '/footer.php'; ?>
