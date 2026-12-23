<?php
/* Super Admin: plugins for sold copies (store) and dashboard updates. */
require __DIR__ . '/../db.php';
require_admin();
$self = main_url() . '/dashboard/superadmin/plugins';
$storageDir = __DIR__ . '/../storage';
$types = ['free' => 'Free', 'once' => 'One time', 'month' => 'Every month', 'year' => 'Every year'];

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $act = input($_POST, 'action', 20);
    $id = (int) ($_POST['id'] ?? 0);

    if ($act === 'sample') {
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        header('Content-Type: application/zip');
        header('Content-Disposition: attachment; filename="sample-plugin-hello-notes.zip"');
        echo pb_sample_plugin_zip();
        exit;
    }

    if ($act === 'publish') {
        @set_time_limit(600);
        $err = '';
        $ver = pb_store_publish_core((string) ($_POST['notes'] ?? ''), $err);
        $sent = 0;
        if ($ver !== '' && !empty($_POST['mail'])) {
            $notes = trim((string) ($_POST['notes'] ?? ''));
            $sent = pb_store_mail_buyers('A new version of your dashboard is ready', '<p>Version <b>' . e($ver) . '</b> is ready for your dashboard.' . ($notes !== '' ? ' What is new: ' . e($notes) . '.' : '') . '</p><p>Click <b>Update now</b> on the Plugin store page. Your data, logo and plugins stay.</p>');
        }
        flash($ver !== '' ? 'success' : 'error', $ver !== '' ? 'Update ' . $ver . ' published. Every sold copy now shows “Update available”.' . ($sent ? ' Mail sent to ' . $sent . ' buyer' . ($sent === 1 ? '' : 's') . '.' : '') : 'Could not publish: ' . $err);
        safe_redirect($self);
    }

    if ($act === 'save') {
        $row = $id > 0 ? db_rows('SELECT * FROM plugins WHERE id = ?', 'i', [$id]) : [];
        $row = $row ? $row[0] : null;
        $name = trim(input($_POST, 'name', 80));
        $type = array_key_exists($_POST['price_type'] ?? '', $types) ? $_POST['price_type'] : 'free';
        $price = $type === 'free' ? 0 : max(0, (int) ($_POST['price'] ?? 0));
        if ($name === '') {
            flash('error', 'Please enter a name.');
            safe_redirect($self . ($id ? '?edit=' . $id : ''));
        }
        if ($type !== 'free' && $price <= 0) {
            flash('error', 'Please enter a price, or choose Free.');
            safe_redirect($self . ($id ? '?edit=' . $id : ''));
        }
        $fields = ['name' => $name, 'summary' => trim(input($_POST, 'summary', 200)), 'description' => trim(input($_POST, 'description', 5000)),
            'price' => $price, 'price_type' => $type, 'status' => ($_POST['status'] ?? '') === 'live' ? 'live' : 'draft', 'sort_order' => (int) ($_POST['sort_order'] ?? 0)];

        // Plugin ZIP: its plugin.json gives the slug and version.
        if (!empty($_FILES['zip']['tmp_name']) && is_uploaded_file($_FILES['zip']['tmp_name'])) {
            if ((int) $_FILES['zip']['size'] > 20 * 1048576) {
                flash('error', 'The ZIP is bigger than 20 MB.');
                safe_redirect($self . ($id ? '?edit=' . $id : ''));
            }
            $err = '';
            $man = pb_store_check_zip($_FILES['zip']['tmp_name'], $err);
            if (!$man) {
                flash('error', $err);
                safe_redirect($self . ($id ? '?edit=' . $id : ''));
            }
            $other = db_value('SELECT id FROM plugins WHERE slug = ?', 's', [$man['slug']]);
            if ($other && (int) $other !== $id) {
                flash('error', 'Another plugin already uses the slug “' . $man['slug'] . '”.');
                safe_redirect($self . ($id ? '?edit=' . $id : ''));
            }
            if ($row && $row['slug'] !== $man['slug']) {
                flash('error', 'This ZIP is for “' . $man['slug'] . '”, but this plugin is “' . $row['slug'] . '”.');
                safe_redirect($self . '?edit=' . $id);
            }
            if ($row && $row['version'] !== '' && version_compare($man['version'], $row['version'], '<=')) {
                flash('error', 'The ZIP has version ' . $man['version'] . '. Raise "version" in plugin.json above ' . $row['version'] . ' so copies get the update.');
                safe_redirect($self . '?edit=' . $id);
            }
            $file = $man['slug'] . '-' . $man['version'] . '.zip';
            if (!move_uploaded_file($_FILES['zip']['tmp_name'], pb_store_dir('plugins') . '/' . $file)) {
                flash('error', 'Could not save the ZIP.');
                safe_redirect($self);
            }
            if ($row && $row['file'] !== '' && $row['file'] !== $file) {
                @unlink(pb_store_dir('plugins') . '/' . basename($row['file']));
            }
            $fields += ['slug' => $man['slug'], 'version' => (string) $man['version'], 'file' => $file,
                'sha256' => hash_file('sha256', pb_store_dir('plugins') . '/' . $file), 'size' => (int) filesize(pb_store_dir('plugins') . '/' . $file)];
        } elseif (!$row) {
            flash('error', 'Please pick the plugin ZIP.');
            safe_redirect($self);
        }
        if (!empty($_FILES['icon']['name'])) {
            $err = '';
            $icon = store_upload($_FILES['icon'], $storageDir, image_mimes(), 1024 * 1024, $err);
            if ($icon === false) {
                flash('error', 'Picture: ' . $err);
                safe_redirect($self . ($id ? '?edit=' . $id : ''));
            }
            if ($icon) {
                if ($row) {
                    delete_stored_file($storageDir, $row['icon']);
                }
                $fields['icon'] = $icon;
            }
        }
        // Screenshots: keep the ones not ticked for removal, add new ones (5 at most).
        $shots = $row ? (array) json_decode((string) $row['screenshots'], true) : [];
        $remove = array_map('strval', (array) ($_POST['remove_shot'] ?? []));
        foreach ($shots as $k => $sf) {
            if (in_array((string) $sf, $remove, true)) {
                delete_stored_file($storageDir, $sf);
                unset($shots[$k]);
            }
        }
        $shots = array_values($shots);
        if (!empty($_FILES['shots']['name']) && is_array($_FILES['shots']['name'])) {
            foreach ($_FILES['shots']['name'] as $i => $nm) {
                if ($nm === '' || count($shots) >= 5) {
                    continue;
                }
                $one = ['name' => $nm, 'type' => $_FILES['shots']['type'][$i], 'tmp_name' => $_FILES['shots']['tmp_name'][$i], 'error' => $_FILES['shots']['error'][$i], 'size' => $_FILES['shots']['size'][$i]];
                $err = '';
                $sf = store_upload($one, $storageDir, image_mimes(), 3 * 1048576, $err);
                if ($sf === false) {
                    flash('error', 'Screenshot ' . $nm . ': ' . $err);
                    safe_redirect($self . ($id ? '?edit=' . $id : ''));
                }
                if ($sf) {
                    $shots[] = $sf;
                }
            }
        }
        $fields['screenshots'] = json_encode($shots);
        if ($fields['status'] === 'live' && empty($fields['file']) && (!$row || $row['file'] === '')) {
            $fields['status'] = 'draft';
        }
        $fields['updated_at'] = time();
        if ($row) {
            $set = implode(', ', array_map(function ($k) { return "`$k` = ?"; }, array_keys($fields)));
            $typesStr = '';
            foreach ($fields as $v) {
                $typesStr .= is_int($v) ? 'i' : 's';
            }
            db_exec("UPDATE plugins SET $set WHERE id = ?", $typesStr . 'i', array_merge(array_values($fields), [$id]));
            log_activity('plugin_saved', $fields['name']);
        } else {
            $fields['created_at'] = time();
            $cols = '`' . implode('`, `', array_keys($fields)) . '`';
            $typesStr = '';
            foreach ($fields as $v) {
                $typesStr .= is_int($v) ? 'i' : 's';
            }
            db_exec("INSERT INTO plugins ($cols) VALUES (" . implode(', ', array_fill(0, count($fields), '?')) . ')', $typesStr, array_values($fields));
            log_activity('plugin_added', $fields['name']);
        }
        $sent = 0;
        if (!empty($_POST['mail']) && $fields['status'] === 'live' && (!$row || $row['status'] !== 'live' || !empty($fields['version']))) {
            $isNew = !$row || $row['status'] !== 'live';
            $sent = pb_store_mail_buyers(($isNew ? 'New plugin: ' : 'Plugin update: ') . $fields['name'],
                '<p>' . ($isNew ? 'A new plugin is in your Plugin store: ' : 'A new version is ready for ') . '<b>' . e($fields['name']) . '</b>' . ($fields['summary'] !== '' ? ' – ' . e($fields['summary']) : '') . '.</p><p>Price: ' . e(pb_plugin_price_label($fields)) . '.</p>');
        }
        flash('success', 'Plugin saved' . ($fields['status'] === 'live' ? ' and shown to every sold copy.' : ' as a draft (not shown yet).') . ($sent ? ' Mail sent to ' . $sent . ' buyer' . ($sent === 1 ? '' : 's') . '.' : ''));
        safe_redirect($self);
    }

    if ($act === 'invoice_details') {
        setting_save('invoice_name', trim(input($_POST, 'invoice_name', 150)));
        setting_save('invoice_address', trim(mb_substr((string) ($_POST['invoice_address'] ?? ''), 0, 400)));
        setting_save('invoice_gstin', strtoupper(trim(input($_POST, 'invoice_gstin', 20))));
        setting_save('invoice_gst_pct', (string) max(0, min(28, (float) ($_POST['invoice_gst_pct'] ?? 0))));
        setting_save('invoice_prefix', preg_replace('/[^A-Z0-9]/', '', strtoupper(input($_POST, 'invoice_prefix', 10))) ?: 'INV');
        flash('success', 'Invoice details saved.');
        safe_redirect($self);
    }
    if (($act === 'review_hide' || $act === 'review_show') && $id > 0) {
        db_exec('UPDATE plugin_reviews SET status = ? WHERE id = ?', 'si', [$act === 'review_hide' ? 'hidden' : 'show', $id]);
        flash('success', $act === 'review_hide' ? 'Review hidden from buyers.' : 'Review shown again.');
        safe_redirect($self);
    }
    if ($act === 'delete' && $id > 0) {
        $row = db_rows('SELECT * FROM plugins WHERE id = ?', 'i', [$id]);
        if ($row) {
            @unlink(pb_store_dir('plugins') . '/' . basename($row[0]['file']));
            delete_stored_file($storageDir, $row[0]['icon']);
            db_exec('DELETE FROM plugins WHERE id = ?', 'i', [$id]);
            db_exec('DELETE FROM plugin_grants WHERE plugin_id = ?', 'i', [$id]);
            log_activity('plugin_deleted', $row[0]['name']);
            flash('success', 'Plugin deleted. Copies that have it stop using it at their next check.');
        }
    }
    safe_redirect($self);
}

$plugins = db_rows('SELECT p.*, (SELECT COUNT(*) FROM plugin_grants g WHERE g.plugin_id = p.id AND (g.expires_at = 0 OR g.expires_at > ?)) owners FROM plugins p ORDER BY p.sort_order, p.name', 'i', [time()]);
$edit = null;
if (!empty($_GET['edit'])) {
    foreach ($plugins as $p) {
        if ((int) $p['id'] === (int) $_GET['edit']) {
            $edit = $p;
        }
    }
}
$reviews = db_rows('SELECT r.*, p.name pname, l.buyer_name, l.lic_key FROM plugin_reviews r LEFT JOIN plugins p ON p.id = r.plugin_id LEFT JOIN licenses l ON l.id = r.license_id ORDER BY r.updated_at DESC LIMIT 30');
$sales = db_rows("SELECT o.*, p.name pname, l.buyer_name, l.lic_key FROM plugin_orders o LEFT JOIN plugins p ON p.id = o.plugin_id LEFT JOIN licenses l ON l.id = o.license_id WHERE o.status = 'paid' ORDER BY o.paid_at DESC LIMIT 20");
$release = pb_core_release();
$versions = [];
foreach (db_rows("SELECT last_version v, COUNT(*) c FROM licenses WHERE last_check_at > ? GROUP BY last_version", 'i', [time() - 30 * 86400]) as $v) {
    $versions[$v['v'] !== '' ? $v['v'] : 'unknown'] = (int) $v['c'];
}
include __DIR__ . '/../header.php';
?>
<div class="page-content">
    <div class="container-fluid">
        <?php ui_title('Plugins & updates', 'New features for sold copies. Buyers see them on their Plugins page, pay on Razorpay and install with one click.'); ?>
        <div class="row g-3">
            <div class="col-xl-5">
                <div class="card mb-3"><div class="card-body">
                    <h5 class="fs-15 mb-1"><i class="ri-upload-cloud-2-line text-primary"></i> Dashboard update</h5>
                    <p class="small text-muted">Sends the dashboard as it is on this website now to every sold copy. Their data, logo, settings and plugins stay.</p>
                    <p class="small mb-2">Latest published: <b><?= $release !== '' ? e($release) : 'nothing yet' ?></b><?= $release !== '' ? ' · ' . e(time_ago((int) setting('core_released_at'))) : '' ?></p>
                    <?php if ($versions): ?><p class="small text-muted mb-2">Copies seen in the last 30 days: <?php foreach ($versions as $v => $c): ?><span class="badge bg-light text-dark me-1"><?= e($v) ?> × <?= (int) $c ?></span><?php endforeach; ?></p><?php endif; ?>
                    <form method="post" onsubmit="this.querySelector('button').disabled=true;this.querySelector('button').innerHTML='Building… (up to a minute)';">
                        <input type="hidden" name="action" value="publish">
                        <textarea name="notes" class="form-control mb-2" rows="2" maxlength="1000" placeholder="What is new (buyers see this), e.g. Faster leads page, new export"></textarea>
                        <div class="form-check mb-2"><input class="form-check-input" type="checkbox" name="mail" value="1" id="pub_mail" checked><label class="form-check-label small" for="pub_mail">Send a short mail to every buyer</label></div>
                        <button class="btn btn-primary"><i class="ri-send-plane-line"></i> Publish update</button>
                    </form>
                </div></div>

                <div class="card"><div class="card-body">
                    <h5 class="fs-15 mb-3"><i class="ri-plug-line text-primary"></i> <?= $edit ? 'Edit ' . e($edit['name']) : 'Add a plugin' ?></h5>
                    <form method="post" enctype="multipart/form-data">
                        <input type="hidden" name="action" value="save">
                        <input type="hidden" name="id" value="<?= (int) ($edit['id'] ?? 0) ?>">
                        <div class="mb-2"><label class="form-label">Name</label><input type="text" name="name" class="form-control" maxlength="80" required value="<?= e($edit['name'] ?? '') ?>"></div>
                        <div class="mb-2"><label class="form-label">One line about it</label><input type="text" name="summary" class="form-control" maxlength="200" value="<?= e($edit['summary'] ?? '') ?>"></div>
                        <div class="mb-2"><label class="form-label">More details <span class="text-muted small">(optional)</span></label><textarea name="description" class="form-control" rows="3" maxlength="5000"><?= e($edit['description'] ?? '') ?></textarea></div>
                        <div class="row g-2 mb-2">
                            <div class="col-6"><label class="form-label">Payment</label><select name="price_type" class="form-select"><?php foreach ($types as $k => $l): ?><option value="<?= $k ?>"<?= ($edit['price_type'] ?? 'once') === $k ? ' selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select></div>
                            <div class="col-6"><label class="form-label">Price (₹)</label><input type="number" name="price" min="0" class="form-control" value="<?= (int) ($edit['price'] ?? 0) ?>"></div>
                        </div>
                        <div class="mb-2"><label class="form-label">Plugin ZIP <?= $edit ? '<span class="text-muted small">(only for a new version: v' . e($edit['version']) . ' now)</span>' : '' ?></label><input type="file" name="zip" class="form-control" accept=".zip"<?= $edit ? '' : ' required' ?>></div>
                        <div class="mb-2"><label class="form-label">Screenshots <span class="text-muted small">(up to 5, shown to buyers)</span></label>
                            <?php $pbShots = $edit ? (array) json_decode((string) $edit['screenshots'], true) : []; if ($pbShots): ?><div class="d-flex flex-wrap gap-2 mb-2"><?php foreach ($pbShots as $sf): ?><label class="border rounded p-1 small text-center" style="width:92px"><img src="<?= e(storage_url($sf)) ?>" alt="" style="width:80px;height:54px;object-fit:cover"><br><input type="checkbox" name="remove_shot[]" value="<?= e($sf) ?>"> remove</label><?php endforeach; ?></div><?php endif; ?>
                            <input type="file" name="shots[]" class="form-control" accept="image/*" multiple></div>
                        <div class="mb-2"><label class="form-label">Picture <span class="text-muted small">(square, optional)</span></label><input type="file" name="icon" class="form-control" accept="image/*"></div>
                        <div class="row g-2 mb-3">
                            <div class="col-6"><label class="form-label">Shown to buyers</label><select name="status" class="form-select"><option value="live"<?= ($edit['status'] ?? 'live') === 'live' ? ' selected' : '' ?>>Yes (live)</option><option value="draft"<?= ($edit['status'] ?? '') === 'draft' ? ' selected' : '' ?>>No (draft)</option></select></div>
                            <div class="col-6"><label class="form-label">Order</label><input type="number" name="sort_order" class="form-control" value="<?= (int) ($edit['sort_order'] ?? 0) ?>"></div>
                        </div>
                        <div class="form-check mb-2"><input class="form-check-input" type="checkbox" name="mail" value="1" id="pl_mail"><label class="form-check-label small" for="pl_mail">Mail every buyer about it (new plugin or new version)</label></div>
                        <button class="btn btn-primary"><i class="ri-save-3-line"></i> Save plugin</button>
                        <?php if ($edit): ?><a href="<?= e($self) ?>" class="btn btn-link">Cancel</a><?php endif; ?>
                    </form>
                    <hr>
                    <form method="post" class="small text-muted"><input type="hidden" name="action" value="sample">New to plugins? <button class="btn btn-link btn-sm p-0 align-baseline">Download a working sample plugin</button> (with a README for your developer).</form>
                </div></div>
            </div>
            <div class="col-xl-7">
                <div class="card mb-3"><div class="card-body">
                    <h5 class="fs-15 mb-3">Plugins</h5>
                    <?php if (!$plugins): ?><div class="p-4 text-center text-muted"><i class="ri-plug-line fs-1 d-block mb-2"></i>No plugins yet.</div><?php endif; ?>
                    <?php foreach ($plugins as $p): ?>
                        <div class="d-flex gap-3 border rounded p-2 mb-2 align-items-center">
                            <div style="width:44px;height:44px;flex:none" class="rounded bg-light d-flex align-items-center justify-content-center overflow-hidden"><?= $p['icon'] !== '' ? '<img src="' . e(storage_url($p['icon'])) . '" alt="" style="width:44px;height:44px;object-fit:cover">' : '<i class="ri-plug-line fs-4 text-primary"></i>' ?></div>
                            <div class="flex-grow-1" style="min-width:0">
                                <b><?= e($p['name']) ?></b> <span class="text-muted small">v<?= e($p['version']) ?> · <?= e($p['slug']) ?></span>
                                <?= $p['status'] === 'live' ? '<span class="badge bg-success-subtle text-success">Live</span>' : '<span class="badge bg-light text-muted">Draft</span>' ?>
                                <div class="small text-muted text-truncate"><?= e(pb_plugin_price_label($p)) ?> · <?= (int) $p['owners'] ?> owner<?= (int) $p['owners'] === 1 ? '' : 's' ?> · <?= (int) $p['downloads'] ?> download<?= (int) $p['downloads'] === 1 ? '' : 's' ?><?= $p['summary'] !== '' ? ' · ' . e($p['summary']) : '' ?></div>
                            </div>
                            <a href="<?= e($self . '?edit=' . (int) $p['id']) ?>" class="btn btn-sm btn-soft-primary"><i class="ri-edit-line"></i></a>
                            <form method="post"><input type="hidden" name="id" value="<?= (int) $p['id'] ?>"><button class="btn btn-sm btn-soft-danger" name="action" value="delete" onclick="return confirm('Delete <?= e($p['name']) ?>? Buyers lose it.');"><i class="ri-delete-bin-line"></i></button></form>
                        </div>
                    <?php endforeach; ?>
                    <p class="small text-muted mb-0 mt-2">Give a plugin by hand (cash / UPI payment): Super Admin &gt; Sell dashboard &gt; the license &gt; Plugins.</p>
                </div></div>
                <div class="card"><div class="card-body">
                    <h5 class="fs-15 mb-3">Recent plugin sales</h5>
                    <p class="small text-muted">Each paid plugin gets an invoice by itself; the buyer sees it in their Plugin store and gets it by mail.</p>
                    <?php if (!$sales): ?><p class="text-muted small mb-0">No sales yet.<?= razorpay_on() ? '' : ' Razorpay is off (Site Settings > Payment): buyers can only get plugins you give by hand.' ?></p><?php endif; ?>
                    <?php foreach ($sales as $s): ?>
                        <div class="d-flex justify-content-between small border-bottom py-1"><span><b><?= e($s['pname'] ?? '?') ?></b> · <?= e($s['buyer_name'] ?? '?') ?> <code><?= e($s['lic_key'] ?? '') ?></code></span><span>₹<?= number_format((int) $s['amount']) ?> · <?= e(fmt_datetime((int) $s['paid_at'])) ?></span></div>
                    <?php endforeach; ?>
                </div></div>
            </div>
        </div>
<div class="row g-3 mb-3 mt-1">
    <div class="col-xl-5"><div class="card h-100"><div class="card-body">
        <h5 class="fs-15 mb-1"><i class="ri-bill-line text-primary"></i> Invoice details</h5>
        <p class="small text-muted">Printed on every invoice of a dashboard or plugin sale. Prices include GST.</p>
        <form method="post" class="row g-2">
            <input type="hidden" name="action" value="invoice_details">
            <div class="col-12"><input type="text" name="invoice_name" class="form-control" maxlength="150" placeholder="Company name" value="<?= e(setting('invoice_name')) ?>"></div>
            <div class="col-12"><textarea name="invoice_address" class="form-control" rows="2" maxlength="400" placeholder="Address"><?= e(setting('invoice_address')) ?></textarea></div>
            <div class="col-6"><input type="text" name="invoice_gstin" class="form-control" maxlength="20" placeholder="GSTIN (optional)" value="<?= e(setting('invoice_gstin')) ?>"></div>
            <div class="col-3"><input type="number" step="0.01" min="0" max="28" name="invoice_gst_pct" class="form-control" placeholder="GST %" value="<?= e(setting('invoice_gst_pct')) ?>" title="GST %"></div>
            <div class="col-3"><input type="text" name="invoice_prefix" class="form-control" maxlength="10" placeholder="INV" value="<?= e(setting('invoice_prefix')) ?>" title="Invoice number starts with"></div>
            <div class="col-12"><button class="btn btn-primary btn-sm">Save</button></div>
        </form>
    </div></div></div>
    <div class="col-xl-7"><div class="card h-100"><div class="card-body">
        <h5 class="fs-15 mb-3"><i class="ri-star-line text-warning"></i> Reviews by buyers</h5>
        <?php if (!$reviews): ?><p class="small text-muted mb-0">No reviews yet. Buyers can rate a plugin they have, from their Plugin store.</p><?php endif; ?>
        <?php foreach ($reviews as $rv): ?>
            <div class="d-flex gap-2 border-bottom py-2 small">
                <div class="flex-grow-1" style="min-width:0"><span class="text-warning"><?= str_repeat('★', (int) $rv['stars']) ?><span class="text-muted"><?= str_repeat('☆', 5 - (int) $rv['stars']) ?></span></span> <b><?= e($rv['pname'] ?? '?') ?></b> · <?= e($rv['buyer_name'] ?? '?') ?> <span class="text-muted">· <?= e(time_ago((int) $rv['updated_at'])) ?></span>
                    <?= $rv['status'] !== 'show' ? '<span class="badge bg-light text-muted">Hidden</span>' : '' ?><div class="text-muted"><?= nl2br(e((string) $rv['body'])) ?></div></div>
                <form method="post"><input type="hidden" name="id" value="<?= (int) $rv['id'] ?>"><button class="btn btn-sm btn-soft-secondary" name="action" value="<?= $rv['status'] === 'show' ? 'review_hide' : 'review_show' ?>"><?= $rv['status'] === 'show' ? 'Hide' : 'Show' ?></button></form>
            </div>
        <?php endforeach; ?>
    </div></div></div>
</div>
    </div>
</div>
<?php include __DIR__ . '/../footer.php'; ?>
