<?php
/* Pro: what partners did, and approval of the vendors / projects they add. */
require __DIR__ . '/db.php';
require_login();

$uid = current_user_id();
$self = app_url('team');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && is_pro()) {
    if (isset($_POST['save_rule'])) {
        acct_pref_save($uid, ['approve_partner' => !empty($_POST['approve_partner']) ? '1' : '0']);
        log_activity('approval_rule', acct_pref($uid, 'approve_partner') === '1' ? 'on' : 'off');
        flash('success', acct_pref($uid, 'approve_partner') === '1' ? 'From now on, vendors and projects added by partners wait for your approval.' : 'Partners\' vendors and projects go live right away again.');
        safe_redirect($self);
    }
    $kind = input($_POST, 'kind', 10);
    $id = input($_POST, 'id', 50);
    $ok = isset($_POST['approve']);
    if ($kind === 'vendor') {
        $n = $ok ? db_exec('UPDATE vendors SET status = 1 WHERE vendor_id = ? AND login_id = ? AND status = 2', 'si', [$id, $uid])
                 : db_exec('UPDATE vendors SET status = 0 WHERE vendor_id = ? AND login_id = ? AND status = 2', 'si', [$id, $uid]);
        if ($n) {
            log_activity($ok ? 'vendor_approved' : 'vendor_rejected', $id);
        }
        flash($n ? 'success' : 'error', $n ? ($ok ? 'Vendor approved. It can be used now.' : 'Vendor rejected. It stays switched off.') : 'Already handled.');
    } elseif ($kind === 'project') {
        $n = db_exec("UPDATE project SET status = ? WHERE pid = ? AND login_id = ? AND status = 'pending'", 'ssi', [$ok ? 'live' : 'closed', $id, $uid]);
        if ($n) {
            log_activity($ok ? 'project_approved' : 'project_rejected', 'PID ' . $id);
        }
        flash($n ? 'success' : 'error', $n ? ($ok ? 'Project approved and live.' : 'Project rejected and closed.') : 'Already handled.');
    }
    safe_redirect($self);
}

include __DIR__ . '/header.php';
?>
<div class="page-content">
    <div class="container-fluid">
        <?php ui_title('Team & approvals', 'Everything your partners do, in one feed - and nothing they add goes live without you, if you want.'); ?>
        <?php if (pro_gate('team')):
            $pv = db_rows('SELECT vendor_id, name, email, created_at FROM vendors WHERE login_id = ? AND status = 2 ORDER BY id DESC', 'i', [$uid]);
            $pp = db_rows("SELECT pid, pname, cname, created_ts FROM project WHERE login_id = ? AND status = 'pending' ORDER BY id DESC", 'i', [$uid]);
            $partners = [];
            foreach (db_rows('SELECT user_id, name FROM permission WHERE login_id = ?', 'i', [$uid]) as $p) { $partners[$p['user_id']] = $p['name'] !== '' ? $p['name'] : 'Partner'; }
            $feed = db_rows("SELECT partner_id, action, details, created_at FROM activity_log WHERE user_id = ? AND partner_id <> '' ORDER BY id DESC LIMIT 60", 'i', [$uid]);
            $week = db_rows("SELECT partner_id, COUNT(*) n, MAX(created_at) last FROM activity_log WHERE user_id = ? AND partner_id <> '' AND created_at >= ? GROUP BY partner_id ORDER BY n DESC", 'ii', [$uid, time() - 7 * 86400]);
            $ruleOn = acct_pref($uid, 'approve_partner') === '1';
        ?>
        <div class="row">
            <div class="col-xl-7">
                <div class="card">
                    <div class="card-body">
                        <form method="post" class="pb-al-row m-0 p-0 border-0">
                            <div class="pb-al-text"><b>Partners need my approval</b><small>New vendors and projects added by partners stay off until you approve them here. Vendors you or your team already use are not affected.</small></div>
                            <input type="hidden" name="save_rule" value="1">
                            <div class="form-check form-switch form-switch-lg m-0"><input class="form-check-input" type="checkbox" role="switch" name="approve_partner" value="1" aria-label="Partners need my approval" <?= $ruleOn ? 'checked' : '' ?> onchange="this.form.requestSubmit ? this.form.requestSubmit() : this.form.submit()"></div>
                        </form>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header d-flex align-items-center"><h5 class="card-title mb-0 flex-grow-1">Waiting for approval</h5><span class="badge bg-<?= count($pv) + count($pp) ? 'danger' : 'success' ?>-subtle text-<?= count($pv) + count($pp) ? 'danger' : 'success' ?>"><?= count($pv) + count($pp) ?></span></div>
                    <div class="card-body">
                        <?php if (!$pv && !$pp): ?><p class="text-muted mb-0"><i class="ri-checkbox-circle-line text-success"></i> Nothing waiting. <?= $ruleOn ? 'New items from partners will show up here.' : 'Turn the switch on to review what partners add.' ?></p><?php endif; ?>
                        <?php foreach ($pp as $p): ?>
                            <div class="pb-appr">
                                <span class="pb-appr-ico bg-primary-subtle text-primary"><i class="ri-folder-add-line"></i></span>
                                <div class="flex-grow-1 min-w-0"><b>Project: <?= e($p['pname']) ?></b><div class="small text-muted"><?= e($p['pid']) ?><?= $p['cname'] ? ' · ' . e($p['cname']) : '' ?> · <?= e(time_ago((int) $p['created_ts'])) ?></div></div>
                                <form method="post" class="d-flex gap-2 m-0"><input type="hidden" name="kind" value="project"><input type="hidden" name="id" value="<?= e($p['pid']) ?>">
                                    <a class="btn btn-sm btn-light" href="<?= e(app_url('edit-project') . '?pid=' . rawurlencode($p['pid'])) ?>">View</a>
                                    <button type="submit" name="reject" value="1" class="btn btn-sm btn-soft-danger">Reject</button>
                                    <button type="submit" name="approve" value="1" class="btn btn-sm btn-success"><i class="ri-check-line"></i> Approve</button></form>
                            </div>
                        <?php endforeach; ?>
                        <?php foreach ($pv as $v): ?>
                            <div class="pb-appr">
                                <span class="pb-appr-ico bg-warning-subtle text-warning"><i class="ri-store-2-line"></i></span>
                                <div class="flex-grow-1 min-w-0"><b>Vendor: <?= e($v['name']) ?></b><div class="small text-muted"><?= e($v['email']) ?> · <?= e($v['vendor_id']) ?></div></div>
                                <form method="post" class="d-flex gap-2 m-0"><input type="hidden" name="kind" value="vendor"><input type="hidden" name="id" value="<?= e($v['vendor_id']) ?>">
                                    <button type="submit" name="reject" value="1" class="btn btn-sm btn-soft-danger">Reject</button>
                                    <button type="submit" name="approve" value="1" class="btn btn-sm btn-success"><i class="ri-check-line"></i> Approve</button></form>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            <div class="col-xl-5">
                <div class="card">
                    <div class="card-header"><h5 class="card-title mb-0">This week</h5></div>
                    <div class="card-body">
                        <?php if (!$week): ?><p class="text-muted small mb-0">No partner activity in the last 7 days.</p><?php endif; ?>
                        <?php foreach ($week as $w): ?>
                            <div class="d-flex align-items-center gap-2 mb-2"><span class="avatar-xs rounded-circle bg-primary-subtle text-primary d-grid" style="width:30px;height:30px;place-items:center;font-weight:700"><?= e(mb_strtoupper(mb_substr($partners[$w['partner_id']] ?? 'P', 0, 1))) ?></span>
                                <div class="flex-grow-1"><b class="small"><?= e($partners[$w['partner_id']] ?? $w['partner_id']) ?></b><div class="small text-muted">last seen <?= e(time_ago((int) $w['last'])) ?></div></div><span class="badge bg-light text-dark"><?= (int) $w['n'] ?> actions</span></div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <div class="card">
                    <div class="card-header"><h5 class="card-title mb-0">Partner activity</h5></div>
                    <div class="card-body pb-team-feed">
                        <?php if (!$feed): ?><p class="text-muted small mb-0">Nothing yet. When partners log in, add or change things, it shows here.</p><?php endif; ?>
                        <?php foreach ($feed as $f): ?>
                            <div class="pb-team-item"><i class="ri-checkbox-blank-circle-fill"></i><div><b><?= e($partners[$f['partner_id']] ?? 'Partner') ?></b> · <?= e(activity_label($f['action'])) ?><?php if ((string) $f['details'] !== ''): ?><div class="small text-muted text-break"><?= e(mb_substr((string) $f['details'], 0, 120)) ?></div><?php endif; ?><div class="small text-muted"><?= e(fmt_datetime((int) $f['created_at'])) ?></div></div></div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>
<?php include __DIR__ . '/footer.php'; ?>
