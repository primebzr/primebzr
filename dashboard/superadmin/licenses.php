<?php
/* Super Admin: sell the dashboard as an installable copy. One license = one live website. */
require __DIR__ . '/../db.php';
require_admin();
require_once PB_ROOT . '/includes/package.php';
$self = main_url() . '/dashboard/superadmin/licenses';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $act = input($_POST, 'action', 20);
    $id = (int) ($_POST['id'] ?? 0);
    if ($act === 'create') {
        $name = trim(input($_POST, 'buyer_name', 150));
        $email = trim(input($_POST, 'buyer_email', 190));
        if ($name === '') {
            flash('error', 'Please enter the buyer name.');
            safe_redirect($self);
        }
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            flash('error', 'The e-mail is not valid.');
            safe_redirect($self);
        }
        $key = pb_license_new_key();
        db_exec('INSERT INTO licenses (lic_key, buyer_name, buyer_email, buyer_phone, partner, notes, created_at, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?)', 'ssssisii',
            [$key, $name, $email, trim(input($_POST, 'buyer_phone', 40)), !empty($_POST['partner']) ? 1 : 0, trim(input($_POST, 'notes', 2000)), time(), current_user_id()]);
        $newId = (int) $conn->insert_id;
        log_activity('license_created', $key . ' ' . $name);
        flash('success', 'License ' . $key . ' made for ' . $name . '. Download the ZIP and send it to the buyer.');
        safe_redirect($self . '?open=' . $newId);
    }
    $lic = $id > 0 ? db_rows('SELECT * FROM licenses WHERE id = ?', 'i', [$id]) : [];
    if (!$lic) {
        safe_redirect($self);
    }
    $lic = $lic[0];
    if ($act === 'download') {
        $err = '';
        @set_time_limit(300);
        $zipFile = pb_package_build($lic, $err);
        if ($zipFile === '') {
            flash('error', $err);
            safe_redirect($self);
        }
        db_exec('UPDATE licenses SET downloads = downloads + 1 WHERE id = ?', 'i', [$id]);
        log_activity('license_download', $lic['lic_key']);
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        $slug = trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($lic['buyer_name'])), '-') ?: 'dashboard';
        header('Content-Type: application/zip');
        header('Content-Disposition: attachment; filename="dashboard-' . $slug . '.zip"');
        header('Content-Length: ' . filesize($zipFile));
        header('Cache-Control: no-store');
        readfile($zipFile);
        @unlink($zipFile);
        exit;
    }
    if ($act === 'block' || $act === 'unblock') {
        db_exec('UPDATE licenses SET status = ? WHERE id = ?', 'si', [$act === 'block' ? 'blocked' : 'active', $id]);
        log_activity('license_' . $act, $lic['lic_key']);
        flash('success', $act === 'block' ? 'License switched off. That dashboard pauses at its next check (within a day).' : 'License switched on again.');
    } elseif ($act === 'reset') {
        db_exec("UPDATE licenses SET domain = '', activated_at = 0 WHERE id = ?", 'i', [$id]);
        log_activity('license_reset', $lic['lic_key'] . ' ' . $lic['domain']);
        flash('success', 'Website removed. The license links to the next website where it is installed.');
    } elseif ($act === 'save') {
        db_exec('UPDATE licenses SET buyer_name = ?, buyer_email = ?, buyer_phone = ?, partner = ?, notes = ? WHERE id = ?', 'sssisi',
            [trim(input($_POST, 'buyer_name', 150)) ?: $lic['buyer_name'], trim(input($_POST, 'buyer_email', 190)), trim(input($_POST, 'buyer_phone', 40)), !empty($_POST['partner']) ? 1 : 0, trim(input($_POST, 'notes', 2000)), $id]);
        flash('success', 'Saved.');
    } elseif ($act === 'invoice') {
        $amount = max(0, (int) ($_POST['amount'] ?? 0));
        $item = trim(input($_POST, 'item', 200));
        if ($amount <= 0 || $item === '') {
            flash('error', 'Please enter what was sold and the amount.');
            safe_redirect($self . '?open=' . $id);
        }
        $inv = pb_store_invoice_create($id, $item, $amount, trim(input($_POST, 'paid_via', 40)), trim(input($_POST, 'ref', 80)), 0, trim(input($_POST, 'note', 300)));
        log_activity('invoice_made', $inv['number'] . ' ' . $lic['lic_key']);
        if (!empty($_POST['mail']) && filter_var($lic['buyer_email'], FILTER_VALIDATE_EMAIL)) {
            pb_send_mail($lic['buyer_email'], 'Invoice ' . $inv['number'], '<p>Hi ' . e(strtok((string) $lic['buyer_name'], ' ')) . ',</p><p>Thank you for your payment of ₹' . number_format($amount) . ' for ' . e($item) . '.</p><p>Invoice ' . e($inv['number']) . ': <a href="' . e(pb_store_invoice_url($inv)) . '">view / print</a></p>');
        }
        flash('success', 'Invoice ' . $inv['number'] . ' made. The buyer also sees it in their Plugin store.');
        safe_redirect($self . '?open=' . $id);
    } elseif ($act === 'grant') {
        $pid = (int) ($_POST['plugin_id'] ?? 0);
        $len = in_array($_POST['len'] ?? '', ['once', 'month', 'year'], true) ? $_POST['len'] : 'once';
        $pl = db_rows('SELECT name FROM plugins WHERE id = ?', 'i', [$pid]);
        if ($pl) {
            $exp = pb_store_grant($id, $pid, $len);
            log_activity('plugin_given', $pl[0]['name'] . ' to ' . $lic['lic_key']);
            flash('success', $pl[0]['name'] . ' given to ' . $lic['buyer_name'] . ($exp ? ' until ' . fmt_date($exp) : ' for ever') . '. It shows on their Plugins page.');
        }
    } elseif ($act === 'revoke') {
        db_exec('DELETE FROM plugin_grants WHERE license_id = ? AND plugin_id = ?', 'ii', [$id, (int) ($_POST['plugin_id'] ?? 0)]);
        flash('success', 'Plugin taken back. That copy stops using it at its next check.');
    } elseif ($act === 'delete') {
        db_exec('DELETE FROM plugin_grants WHERE license_id = ?', 'i', [$id]);
        db_exec('DELETE FROM licenses WHERE id = ?', 'i', [$id]);
        log_activity('license_deleted', $lic['lic_key'] . ' ' . $lic['buyer_name']);
        flash('success', 'License deleted. That copy stops at its next check.');
    }
    safe_redirect($self);
}

$st = list_state();
$where = '1=1';
$types = '';
$params = [];
if ($st['q'] !== '') {
    $where = '(lic_key LIKE ? OR buyer_name LIKE ? OR buyer_email LIKE ? OR domain LIKE ?)';
    $like = '%' . $st['q'] . '%';
    $types = 'ssss';
    $params = [$like, $like, $like, $like];
}
$total = (int) db_value("SELECT COUNT(*) FROM licenses WHERE $where", $types, $params);
$rows = db_rows("SELECT * FROM licenses WHERE $where ORDER BY id DESC LIMIT ? OFFSET ?", $types . 'ii', array_merge($params, [$st['per'], $st['offset']]));
$open = (int) ($_GET['open'] ?? 0);
$invBy = [];
if ($rows) {
    foreach (db_rows('SELECT * FROM store_invoices WHERE license_id IN (' . implode(',', array_map(function ($r) { return (int) $r['id']; }, $rows)) . ') ORDER BY id DESC') as $iv) {
        $invBy[(int) $iv['license_id']][] = $iv;
    }
}
$allPlugins = db_rows('SELECT id, name, price_type FROM plugins ORDER BY name');
$ownedBy = [];
if ($rows) {
    $ids = implode(',', array_map(function ($r) { return (int) $r['id']; }, $rows));
    foreach (db_rows("SELECT g.license_id, g.plugin_id, g.expires_at, p.name FROM plugin_grants g JOIN plugins p ON p.id = g.plugin_id WHERE g.license_id IN ($ids) ORDER BY p.name") as $g) {
        $ownedBy[(int) $g['license_id']][] = $g;
    }
}
include __DIR__ . '/../header.php';
?>
<div class="page-content">
    <div class="container-fluid">
        <?php ui_title('Sell dashboard', 'Make a license, download its ZIP and send it to the buyer. It runs with their own name and logo, on their computer or on one website.'); ?>
        <div class="row g-3">
            <div class="col-xl-4">
                <div class="card"><div class="card-body">
                    <h5 class="fs-15 mb-3"><i class="ri-key-2-line text-primary"></i> New license</h5>
                    <form method="post">
                        <input type="hidden" name="action" value="create">
                        <div class="mb-2"><label class="form-label">Buyer name</label><input type="text" name="buyer_name" class="form-control" maxlength="150" required></div>
                        <div class="mb-2"><label class="form-label">E-mail <span class="text-muted small">(optional)</span></label><input type="email" name="buyer_email" class="form-control" maxlength="190"></div>
                        <div class="mb-2"><label class="form-label">Phone <span class="text-muted small">(optional)</span></label><input type="text" name="buyer_phone" class="form-control" maxlength="40"></div>
                        <div class="form-check form-switch mb-2"><input class="form-check-input" type="checkbox" role="switch" name="partner" value="1" id="lic_partner" checked><label class="form-check-label" for="lic_partner">With partner panel</label></div>
                        <div class="mb-3"><label class="form-label">Note <span class="text-muted small">(price, payment, only you see it)</span></label><textarea name="notes" class="form-control" rows="2" maxlength="2000"></textarea></div>
                        <button class="btn btn-primary w-100"><i class="ri-add-line"></i> Make license</button>
                    </form>
                    <hr>
                    <p class="small text-muted mb-0"><b>How it works:</b> the buyer unzips it and runs <code>setup.bat</code> (own computer) or opens <code>install.php</code> on their website. On a computer it always works. On the internet it links to the first website and checks once a day; survey links never stop.</p>
                </div></div>
            </div>
            <div class="col-xl-8">
                <div class="card"><div class="card-body">
                    <?php list_toolbar($st, ['placeholder' => 'Key, buyer, e-mail or website', 'short' => 'Key, buyer, website', 'dates' => false]); ?>
                    <?php if (!$rows): ?><div class="p-4 text-center text-muted"><i class="ri-key-2-line fs-1 d-block mb-2"></i>No licenses yet.</div><?php endif; ?>
                    <?php foreach ($rows as $r):
                        $seen = (int) $r['last_check_at']; ?>
                        <div class="border rounded p-3 mb-2<?= $open === (int) $r['id'] ? ' border-primary' : '' ?>">
                            <div class="d-flex flex-wrap justify-content-between gap-2">
                                <div>
                                    <b><?= e($r['buyer_name']) ?></b>
                                    <?= $r['status'] === 'active' ? '<span class="badge bg-success-subtle text-success ms-1">Active</span>' : '<span class="badge bg-danger-subtle text-danger ms-1">Switched off</span>' ?>
                                    <?= (int) $r['partner'] ? '<span class="badge bg-info-subtle text-info">Partner panel</span>' : '<span class="badge bg-light text-muted">No partner panel</span>' ?>
                                    <div class="small text-muted"><code><?= e($r['lic_key']) ?></code><?= $r['buyer_email'] !== '' ? ' · ' . e($r['buyer_email']) : '' ?><?= $r['buyer_phone'] !== '' ? ' · ' . e($r['buyer_phone']) : '' ?></div>
                                </div>
                                <div class="small text-end">
                                    <div><i class="ri-global-line"></i> <?= $r['domain'] !== '' ? '<b>' . e($r['domain']) . '</b>' : '<span class="text-muted">No website yet</span>' ?></div>
                                    <div class="text-muted"><?= $seen ? 'Last check ' . e(time_ago($seen)) . ($r['last_domain'] !== '' && $r['last_domain'] !== $r['domain'] ? ' from ' . e($r['last_domain']) : '') : 'Never checked' ?> · <?= (int) $r['downloads'] ?> download<?= (int) $r['downloads'] === 1 ? '' : 's' ?></div>
                                </div>
                            </div>
                            <div class="small mt-1"><i class="ri-plug-line text-muted"></i> <?= $r['last_version'] !== '' ? '<span class="text-muted">Version ' . e($r['last_version']) . ' ·</span> ' : '' ?>
                                <?php if (empty($ownedBy[(int) $r['id']])): ?><span class="text-muted">No paid plugins</span><?php endif; ?>
                                <?php foreach ($ownedBy[(int) $r['id']] ?? [] as $g): $gone = (int) $g['expires_at'] > 0 && (int) $g['expires_at'] < time(); ?>
                                    <form method="post" class="d-inline"><input type="hidden" name="id" value="<?= (int) $r['id'] ?>"><input type="hidden" name="plugin_id" value="<?= (int) $g['plugin_id'] ?>"><span class="badge <?= $gone ? 'bg-danger-subtle text-danger' : 'bg-primary-subtle text-primary' ?>"><?= e($g['name']) ?> · <?= (int) $g['expires_at'] === 0 ? 'for ever' : ($gone ? 'ended ' : 'until ') . e(fmt_date((int) $g['expires_at'])) ?> <button class="btn btn-link p-0 text-reset" name="action" value="revoke" title="Take back" onclick="return confirm('Take this plugin back?');" style="font-size:inherit">×</button></span></form>
                                <?php endforeach; ?>
                            </div>
                            <?php if (!empty($invBy[(int) $r['id']])): ?><div class="small mt-1"><i class="ri-bill-line text-muted"></i> <?php foreach ($invBy[(int) $r['id']] as $iv): ?><a class="badge bg-light text-dark text-decoration-none me-1" href="<?= e(pb_store_invoice_url($iv)) ?>" target="_blank" rel="noopener" data-no-pjax><?= e($iv['number']) ?> · ₹<?= number_format((int) $iv['amount']) ?></a><?php endforeach; ?></div><?php endif; ?>
                            <?php if ((string) $r['notes'] !== ''): ?><div class="small mt-1 text-muted"><i class="ri-sticky-note-line"></i> <?= nl2br(e($r['notes'])) ?></div><?php endif; ?>
                            <div class="d-flex flex-wrap gap-2 mt-2">
                                <form method="post"><input type="hidden" name="id" value="<?= (int) $r['id'] ?>"><button class="btn btn-sm btn-primary" name="action" value="download"><i class="ri-download-2-line"></i> Download ZIP</button></form>
                                <form method="post" class="d-flex flex-wrap gap-2">
                                    <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                                    <?php if ($r['domain'] !== ''): ?><button class="btn btn-sm btn-soft-warning" name="action" value="reset" onclick="return confirm('Remove the website <?= e($r['domain']) ?> from this license? It then links to the next website where it is installed.');"><i class="ri-refresh-line"></i> Reset website</button><?php endif; ?>
                                    <?php if ($r['status'] === 'active'): ?><button class="btn btn-sm btn-soft-danger" name="action" value="block" onclick="return confirm('Switch this license off? That dashboard pauses (survey links keep working).');"><i class="ri-forbid-line"></i> Switch off</button>
                                    <?php else: ?><button class="btn btn-sm btn-soft-success" name="action" value="unblock"><i class="ri-check-line"></i> Switch on</button><?php endif; ?>
                                </form>
                                <button class="btn btn-sm btn-soft-secondary" type="button" data-bs-toggle="collapse" data-bs-target="#lic-edit-<?= (int) $r['id'] ?>"><i class="ri-edit-line"></i> Edit / invoice</button>
                            </div>
                            <div class="collapse mt-2" id="lic-edit-<?= (int) $r['id'] ?>">
                                <form method="post" class="row g-2 mb-2 pb-2 border-bottom">
                                    <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                                    <div class="col-12 small fw-semibold">Make an invoice</div>
                                    <div class="col-md-5"><input type="text" name="item" class="form-control form-control-sm" maxlength="200" value="Dashboard license (white-label)<?= (int) $r['partner'] ? ' with partner panel' : '' ?>" placeholder="What was sold"></div>
                                    <div class="col-md-2 col-6"><input type="number" name="amount" min="1" class="form-control form-control-sm" placeholder="₹ amount"></div>
                                    <div class="col-md-2 col-6"><select name="paid_via" class="form-select form-select-sm"><option>UPI</option><option>Bank transfer</option><option>Cash</option><option>Razorpay</option><option>Cheque</option></select></div>
                                    <div class="col-md-3"><input type="text" name="ref" class="form-control form-control-sm" maxlength="80" placeholder="Payment ref (optional)"></div>
                                    <div class="col-md-9"><input type="text" name="note" class="form-control form-control-sm" maxlength="300" placeholder="Note on the invoice (optional)"></div>
                                    <div class="col-md-3 d-flex gap-2 align-items-center"><label class="small text-nowrap"><input type="checkbox" name="mail" value="1" checked> Mail it</label><button class="btn btn-sm btn-primary" name="action" value="invoice">Make invoice</button></div>
                                </form>
                                <form method="post" class="row g-2">
                                    <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                                    <div class="col-md-4"><input type="text" name="buyer_name" class="form-control form-control-sm" value="<?= e($r['buyer_name']) ?>" placeholder="Buyer name"></div>
                                    <div class="col-md-4"><input type="email" name="buyer_email" class="form-control form-control-sm" value="<?= e($r['buyer_email']) ?>" placeholder="E-mail"></div>
                                    <div class="col-md-4"><input type="text" name="buyer_phone" class="form-control form-control-sm" value="<?= e($r['buyer_phone']) ?>" placeholder="Phone"></div>
                                    <div class="col-12"><textarea name="notes" class="form-control form-control-sm" rows="2" placeholder="Note"><?= e((string) $r['notes']) ?></textarea></div>
                                    <div class="col-12 d-flex flex-wrap align-items-center gap-3">
                                        <div class="form-check form-switch mb-0"><input class="form-check-input" type="checkbox" name="partner" value="1" id="lp<?= (int) $r['id'] ?>"<?= (int) $r['partner'] ? ' checked' : '' ?>><label class="form-check-label small" for="lp<?= (int) $r['id'] ?>">Partner panel (for the next ZIP download)</label></div>
                                        <button class="btn btn-sm btn-primary" name="action" value="save">Save</button>
                                        <?php if ($allPlugins): ?><span class="d-inline-flex gap-1 align-items-center"><select name="plugin_id" class="form-select form-select-sm" style="width:auto"><?php foreach ($allPlugins as $ap): ?><option value="<?= (int) $ap['id'] ?>"><?= e($ap['name']) ?></option><?php endforeach; ?></select><select name="len" class="form-select form-select-sm" style="width:auto"><option value="once">for ever</option><option value="month">+1 month</option><option value="year">+1 year</option></select><button class="btn btn-sm btn-soft-primary text-nowrap" name="action" value="grant">Give plugin</button></span><?php endif; ?>
                                        <button class="btn btn-sm btn-link text-danger ms-auto" name="action" value="delete" onclick="return confirm('Delete this license? That copy stops at its next check.');">Delete license</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                    <?php list_pager($st, $total); ?>
                </div></div>
            </div>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../footer.php'; ?>
