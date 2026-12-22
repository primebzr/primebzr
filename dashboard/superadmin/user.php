<?php
/* Super Admin: full view of one account - edit everything, see usage, data and activity, login as. */
require __DIR__ . '/../db.php';
require_admin();

$id = (int) ($_GET['id'] ?? 0);
$found = db_rows('SELECT * FROM loginadmin WHERE id = ?', 'i', [$id]);
if (!$found) {
    flash('error', 'Account not found.');
    safe_redirect(main_url() . '/dashboard/superadmin/users');
}
$u = $found[0];
$isSa = (int) $u['role'] === ROLE_SUPERADMIN;
$plan = $isSa ? 'pro' : user_plan($u);
$limits = plan_limits($plan);
$usage = plan_usage($id);
$totals = db_rows('SELECT COUNT(*) leads, COALESCE(SUM(result = 1), 0) completes, COALESCE(SUM(result = 2), 0) quotafull, COALESCE(SUM(result = 3), 0) terminates FROM assign WHERE login_id = ?', 'i', [$id])[0];
$chart = leads_by_day(30, 'login_id = ?', 'i', [$id]);
$projects = db_rows('SELECT id, pid, pname, cname, status, created_at, (SELECT COUNT(*) FROM assign a WHERE a.pid = p.pid AND a.login_id = p.login_id) leads FROM project p WHERE login_id = ? ORDER BY id DESC LIMIT 10', 'i', [$id]);
$partners = db_rows('SELECT user_id, name, status, created_at FROM permission WHERE login_id = ? ORDER BY id DESC', 'i', [$id]);
$payments = db_rows('SELECT plan, amount, currency, payment_id, status, timestamp FROM payments WHERE email = ? AND status <> 5 ORDER BY id DESC LIMIT 10', 's', [$u['email']]);
$activity = db_rows('SELECT action, details, ip, created_at, actor_id FROM activity_log WHERE user_id = ? ORDER BY id DESC LIMIT 25', 'i', [$id]);

include __DIR__ . '/../header.php';
$base = e(main_url()) . '/dashboard/superadmin';
$actions = '<a href="' . $base . '/users" class="btn btn-light btn-sm"><i class="ri-arrow-left-line"></i> All users</a>';
if (!$isSa) {
    $actions .= '<form method="post" action="' . $base . '/impersonate.php" class="d-inline" data-no-pjax><input type="hidden" name="user_id" value="' . $id . '">'
        . '<button class="btn btn-danger btn-sm"><i class="ri-login-circle-line"></i> Login as ' . e(strtok($u['name'], ' ')) . '</button></form>';
}
?>
<div class="page-content">
    <div class="container-fluid">
        <?php ui_title($u['name'], $u['email'] . ' · joined ' . ($u['timestamp'] ? fmt_date($u['timestamp']) : $u['created_at']) . ' · last login ' . time_ago($u['last_login']) . ($u['last_ip'] ? ' from ' . $u['last_ip'] : ''), $actions); ?>

        <?php if ($isSa): ?>
        <div class="alert alert-info small">This is a Super Admin account. It runs the platform and does not use plans, projects or leads, so only account details and activity are shown.</div>
        <?php else: ?>
        <div class="row">
            <div class="col-6 col-xl-3"><?php ui_kpi('Total leads', $totals['leads'], 'ri-line-chart-line', 'primary'); ?></div>
            <div class="col-6 col-xl-3"><?php ui_kpi('Completes', $totals['completes'], 'ri-checkbox-circle-line', 'success'); ?></div>
            <div class="col-6 col-xl-3"><?php ui_kpi('Quota full', $totals['quotafull'], 'ri-error-warning-line', 'warning'); ?></div>
            <div class="col-6 col-xl-3"><?php ui_kpi('Terminates', $totals['terminates'], 'ri-close-circle-line', 'danger'); ?></div>
        </div>
        <?php endif; ?>

        <div class="row">
            <div class="col-xl-5">
                <div class="card">
                    <div class="card-header d-flex align-items-center">
                        <h5 class="card-title mb-0 flex-grow-1">Account details</h5>
                        <span class="badge <?= (int) $u['status'] === 1 ? 'bg-success' : 'bg-danger' ?>"><?= (int) $u['status'] === 1 ? 'Active' : 'Blocked' ?></span>
                    </div>
                    <div class="card-body">
                        <form method="post" action="<?= $base ?>/user-action.php" class="row g-3">
                            <input type="hidden" name="action" value="update"><input type="hidden" name="id" value="<?= $id ?>">
                            <div class="col-6"><label class="form-label">Full name</label><input name="name" value="<?= e($u['name']) ?>" class="form-control" required></div>
                            <div class="col-6"><label class="form-label">Phone</label><input name="phone" value="<?= e($u['phone']) ?>" class="form-control"></div>
                            <div class="col-md-6"><label class="form-label">Email</label><input type="email" name="email" value="<?= e($u['email']) ?>" class="form-control" required></div>
                            <div class="col-md-6"><label class="form-label">Company</label><input name="company" value="<?= e($u['company']) ?>" class="form-control"></div>
                            <div class="col-6"><label class="form-label">Role</label>
                                <select name="role" class="form-select">
                                    <option value="2" <?= !$isSa ? 'selected' : '' ?>>Admin (customer)</option>
                                    <option value="1" <?= $isSa ? 'selected' : '' ?>>Super Admin</option>
                                </select></div>
                            <div class="col-6"><label class="form-label">New password</label><input name="password" class="form-control" placeholder="Leave empty to keep" autocomplete="new-password"></div>
                            <?php if ($isSa): ?>
                            <input type="hidden" name="plan" value="<?= e($u['plan']) ?>">
                            <input type="hidden" name="plan_expires" value="<?= (int) $u['plan_expires'] > 0 ? date('Y-m-d', (int) $u['plan_expires']) : '' ?>">
                            <?php else: ?>
                            <div class="col-6"><label class="form-label">Plan</label>
                                <select name="plan" class="form-select">
                                    <?php foreach (plan_names() as $k => $v): ?><option value="<?= $k ?>" <?= $u['plan'] === $k ? 'selected' : '' ?>><?= $v ?></option><?php endforeach; ?>
                                </select></div>
                            <div class="col-6"><label class="form-label">Plan valid till</label>
                                <input type="date" name="plan_expires" value="<?= (int) $u['plan_expires'] > 0 ? date('Y-m-d', (int) $u['plan_expires']) : date('Y-m-d', strtotime('+30 days')) ?>" class="form-control"></div>
                            <?php endif; ?>
                            <div class="col-12"><button class="btn btn-primary w-100"><i class="ri-save-3-line"></i> Save changes</button></div>
                        </form>
                    </div>
                </div>

                <?php if (!$isSa): ?>
                <div class="card">
                    <div class="card-header"><h5 class="card-title mb-0">Plan usage · <?= e(plan_names()[$plan]) ?></h5></div>
                    <div class="card-body">
                        <?php foreach (['projects' => 'Projects', 'vendors' => 'Vendors', 'partners' => 'Partners', 'leads_month' => 'Leads this month'] as $k => $label):
                            $lim = (int) $limits[$k]; $used = (int) $usage[$k]; $pct = $lim > 0 ? min(100, round($used * 100 / $lim)) : 0; ?>
                            <div class="mb-3">
                                <div class="d-flex justify-content-between small mb-1"><span><?= $label ?></span><span><?= number_format($used) ?> / <?= $lim > 0 ? number_format($lim) : '∞' ?></span></div>
                                <div class="progress pb-meter" style="height:6px"><div class="progress-bar bg-<?= $pct >= 90 ? 'danger' : ($pct >= 70 ? 'warning' : 'success') ?>" style="width:<?= $lim > 0 ? $pct : 100 ?>%"></div></div>
                            </div>
                        <?php endforeach; ?>
                        <div class="small text-muted">Export: <?= (int) $limits['export'] === 1 ? 'allowed' : 'not on this plan' ?></div>
                    </div>
                </div>
                <?php endif; ?>

                <?php if ($id !== current_user_id()): ?>
                <div class="card border-danger">
                    <div class="card-header bg-danger-subtle"><h5 class="card-title mb-0 text-danger">Danger zone</h5></div>
                    <div class="card-body">
                        <?php $u2fa = twofa_row('user', $id); if ($u2fa['totp_secret'] !== ''): ?>
                        <form method="post" action="<?= $base ?>/user-action.php" class="mb-3" onsubmit="return confirm('Reset two-step login? They will set up the app again at their next login.');">
                            <input type="hidden" name="action" value="twofa_reset"><input type="hidden" name="id" value="<?= $id ?>">
                            <button class="btn btn-soft-warning w-100"><i class="ri-shield-keyhole-line"></i> Reset two-step login (lost phone)</button>
                            <div class="small text-muted mt-1">On since <?= e(fmt_date((int) $u2fa['totp_on'])) ?>.</div>
                        </form>
                        <?php endif; ?>
                        <form method="post" action="<?= $base ?>/user-action.php" class="mb-3">
                            <input type="hidden" name="action" value="status"><input type="hidden" name="id" value="<?= $id ?>">
                            <input type="hidden" name="status" value="<?= (int) $u['status'] === 1 ? 0 : 1 ?>">
                            <button class="btn btn-<?= (int) $u['status'] === 1 ? 'warning' : 'success' ?> w-100"><?= (int) $u['status'] === 1 ? '<i class="ri-forbid-line"></i> Block this account' : '<i class="ri-check-line"></i> Activate this account' ?></button>
                        </form>
                        <form method="post" action="<?= $base ?>/user-action.php" onsubmit="return confirm('Delete this account and ALL its projects, vendors, partners and leads? This cannot be undone.');">
                            <input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $id ?>">
                            <label class="form-label small">Type <b><?= e($u['email']) ?></b> to delete the account with all its data</label>
                            <div class="input-group"><input name="confirm_email" class="form-control" autocomplete="off"><button class="btn btn-danger"><i class="ri-delete-bin-line"></i> Delete</button></div>
                        </form>
                    </div>
                </div>
                <?php endif; ?>
            </div>

            <div class="col-xl-7">
                <?php if (!$isSa): ?>
                <?php ui_chart('userLeads', 'Leads in the last 30 days', [
                    'chart' => ['type' => 'bar', 'stacked' => true], 'series' => $chart['series'], 'colors' => $chart['colors'],
                    'xaxis' => ['categories' => $chart['labels'], 'tickAmount' => 10], 'dataLabels' => ['enabled' => false],
                    'plotOptions' => ['bar' => ['columnWidth' => '60%', 'borderRadius' => 2]], 'legend' => ['position' => 'top'],
                ], 280); ?>

                <div class="card">
                    <div class="card-header"><h5 class="card-title mb-0">Latest projects</h5></div>
                    <div class="card-body">
                        <?php if (!$projects): ?><p class="text-muted text-center mb-0">No projects yet.</p><?php endif; ?>
                        <?php foreach ($projects as $p): ?>
                            <div class="pb-sa-proj">
                                <div class="min-w-0 flex-grow-1">
                                    <div class="fw-semibold text-truncate"><?= e($p['pname']) ?></div>
                                    <div class="small text-muted text-truncate"><code><?= e($p['pid']) ?></code><?= $p['cname'] !== '' ? ' · ' . e($p['cname']) : '' ?></div>
                                </div>
                                <div class="text-end flex-none">
                                    <span class="badge bg-<?= $p['status'] === 'live' ? 'success' : ($p['status'] === 'paused' ? 'warning' : 'secondary') ?>-subtle text-<?= $p['status'] === 'live' ? 'success' : ($p['status'] === 'paused' ? 'warning' : 'secondary') ?>"><?= e(ucfirst($p['status'])) ?></span>
                                    <div class="small fw-semibold mt-1"><?= number_format((int) $p['leads']) ?> <span class="text-muted fw-normal">leads</span></div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header"><h5 class="card-title mb-0">Partners</h5></div>
                            <div class="card-body">
                                <?php if (!$partners): ?><p class="text-muted mb-0">No partners.</p><?php endif; ?>
                                <?php foreach ($partners as $pt): ?>
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <div><b><?= e($pt['name']) ?></b><div class="small text-muted"><code><?= e($pt['user_id']) ?></code> <?= (int) $pt['status'] === 1 ? '' : '· inactive' ?></div></div>
                                        <form method="post" action="<?= $base ?>/impersonate.php" data-no-pjax><input type="hidden" name="partner_id" value="<?= e($pt['user_id']) ?>"><input type="hidden" name="back" value="user">
                                            <button class="btn btn-sm btn-soft-primary"><i class="ri-login-circle-line"></i> Open panel</button></form>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header"><h5 class="card-title mb-0">Payments</h5></div>
                            <div class="card-body">
                                <?php if (!$payments): ?><p class="text-muted mb-0">No payments.</p><?php endif; ?>
                                <?php foreach ($payments as $pay): ?>
                                    <div class="d-flex justify-content-between mb-2 small">
                                        <span><?= e(ucfirst($pay['plan'])) ?> · <?= e(fmt_money($pay['amount'], $pay['currency'] ?: 'INR')) ?><br><span class="text-muted"><?= fmt_date($pay['timestamp']) ?></span></span>
                                        <span class="badge align-self-center bg-<?= (int) $pay['status'] === 1 ? 'success' : ((int) $pay['status'] === 2 ? 'danger' : 'warning') ?>"><?= (int) $pay['status'] === 1 ? 'Approved' : ((int) $pay['status'] === 2 ? 'Rejected' : 'Pending') ?></span>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <div class="card">
                    <div class="card-header d-flex align-items-center"><h5 class="card-title mb-0 flex-grow-1">Recent activity</h5>
                        <a href="<?= $base ?>/activity?user=<?= $id ?>" class="btn btn-soft-primary btn-sm">Full log</a></div>
                    <div class="card-body pb-feed">
                        <?php if (!$activity): ?><p class="text-muted mb-0">No activity yet.</p><?php endif; ?>
                        <?php foreach ($activity as $a): ?>
                            <div class="pb-feed-item">
                                <div class="fw-semibold"><?= e(activity_label($a['action'])) ?><?= (int) $a['actor_id'] > 0 ? ' <span class="badge bg-danger-subtle text-danger">by Super Admin</span>' : '' ?></div>
                                <div class="small text-muted"><?= e(time_ago($a['created_at'])) ?> · <?= e($a['ip']) ?><?= $a['details'] !== '' ? ' · ' . e(mb_strimwidth((string) $a['details'], 0, 70, '…')) : '' ?></div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../footer.php'; ?>
