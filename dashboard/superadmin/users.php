<?php
/* Super Admin: every account on the platform, with search, filters and quick actions. */
require __DIR__ . '/../db.php';
require_admin();

$q = input($_GET, 'q', 100);
$planFilter = input($_GET, 'plan', 10);
$statusFilter = input($_GET, 'status', 10);

$st = list_state(['newest' => 'u.id', 'name' => 'u.name', 'login' => 'u.last_login'], 'newest');
$now = time();
// Same rule as user_plan(): a paid plan that has expired counts as free.
$planSql = "CASE WHEN u.role = 1 THEN 'pro' WHEN u.plan IN ('basic', 'pro') AND u.plan_expires >= $now THEN u.plan ELSE 'free' END";
$w = ['1 = 1'];
$types = '';
$params = [];
if ($q !== '') {
    $like = '%' . like_escape($q) . '%';
    $w[] = '(u.name LIKE ? OR u.email LIKE ? OR u.company LIKE ? OR u.phone LIKE ?)';
    $types .= 'ssss';
    array_push($params, $like, $like, $like, $like);
}
if (isset(plan_names()[$planFilter])) {
    $w[] = "$planSql = ?";
    $types .= 's';
    $params[] = $planFilter;
}
if ($statusFilter === '0' || $statusFilter === '1') {
    $w[] = 'u.status = ?';
    $types .= 'i';
    $params[] = (int) $statusFilter;
}
$whereSql = implode(' AND ', $w);
$allCount = (int) db_value('SELECT COUNT(*) FROM loginadmin');
$total = (int) db_value("SELECT COUNT(*) FROM loginadmin u WHERE $whereSql", $types, $params);
$list = db_rows("SELECT u.id, u.name, u.email, u.role, u.status, u.plan, u.plan_expires, u.company, u.phone, u.last_login, u.timestamp, u.country,
        $planSql active_plan FROM loginadmin u WHERE $whereSql ORDER BY u.role ASC, {$st['orderSql']}, u.id DESC LIMIT ? OFFSET ?",
    $types . 'ii', array_merge($params, [$st['per'], $st['offset']]));

// Usage counts only for the accounts on this page (fast even with thousands of accounts).
$ids = array_map('intval', array_column($list, 'id'));
$usage = [];
if ($ids) {
    $in = implode(',', $ids);
    foreach (['projects' => 'project', 'vendors' => 'vendors', 'partners' => 'permission'] as $key => $table) {
        foreach (db_rows("SELECT login_id, COUNT(*) c FROM `$table` WHERE login_id IN ($in) GROUP BY login_id") as $r) {
            $usage[(int) $r['login_id']][$key] = (int) $r['c'];
        }
    }
    // Lead totals can be millions of rows: counted again at most every 10 minutes.
    $leadCounts = pb_cached('sa_user_leads:' . md5($in), 600, function () use ($in) {
        $out = [];
        foreach (db_rows("SELECT login_id, COUNT(*) c FROM assign WHERE login_id IN ($in) GROUP BY login_id") as $r) {
            $out[(string) (int) $r['login_id']] = (int) $r['c'];
        }
        return $out;
    });
    foreach ($leadCounts as $uid => $c) {
        $usage[(int) $uid]['leads'] = (int) $c;
    }
}
foreach ($list as $i => $r) {
    foreach (['projects', 'vendors', 'partners', 'leads'] as $key) {
        $list[$i][$key] = $usage[(int) $r['id']][$key] ?? 0;
    }
}
$rows = $list;
include __DIR__ . '/../header.php';
$base = e(main_url()) . '/dashboard/superadmin';
?>
<div class="page-content">
    <div class="container-fluid">
        <?php ui_title('Users & Accounts', number_format($allCount) . ' accounts on the platform. Open any account to edit it or log in as that user.',
            '<button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#newUser"><i class="ri-user-add-line"></i> New account</button>'); ?>

        <div class="card">
            <div class="card-body">
                <form class="row g-2 mb-3" method="get">
                    <div class="col-md-5"><input type="search" name="q" value="<?= e($q) ?>" class="form-control" placeholder="Search name, email, company or phone"></div>
                    <div class="col-6 col-md-3">
                        <select name="plan" class="form-select">
                            <option value="">All plans</option>
                            <?php foreach (plan_names() as $k => $v): ?><option value="<?= $k ?>" <?= $planFilter === $k ? 'selected' : '' ?>><?= $v ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-6 col-md-2">
                        <select name="status" class="form-select">
                            <option value="">Any status</option>
                            <option value="1" <?= $statusFilter === '1' ? 'selected' : '' ?>>Active</option>
                            <option value="0" <?= $statusFilter === '0' ? 'selected' : '' ?>>Blocked</option>
                        </select>
                    </div>
                    <div class="col-md-2 d-grid"><button class="btn btn-soft-primary"><i class="ri-filter-3-line"></i> Filter</button></div>
                    <input type="hidden" name="per" value="<?= (int) $st['per'] ?>">
                </form>

                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 pb-table pb-table-cards pb-sa-users">
                        <thead class="table-light">
                        <tr><th>Account</th><th>Role</th><th>Plan</th><th class="text-center">Projects</th><th class="text-center">Vendors</th><th class="text-center">Partners</th><th class="text-end">Leads</th><th>Last login</th><th>Status</th><th class="text-end">Actions</th></tr>
                        </thead>
                        <tbody>
                        <?php if (!$list): ?><tr><td colspan="10" class="text-center text-muted py-4">No account matches your filters.</td></tr><?php endif; ?>
                        <?php foreach ($list as $u): $isSa = (int) $u['role'] === ROLE_SUPERADMIN; ?>
                            <tr<?= $isSa ? ' class="sa-is-super"' : '' ?>>
                                <td class="sa-acct" data-label="">
                                    <a href="<?= $base ?>/user?id=<?= (int) $u['id'] ?>" class="fw-semibold text-reset"><?= e($u['name']) ?></a>
                                    <div class="small text-muted"><?= e($u['email']) ?><?= $u['company'] !== '' ? ' · ' . e($u['company']) : '' ?></div>
                                </td>
                                <td class="sa-role"><span class="badge <?= $isSa ? 'bg-danger' : 'bg-info-subtle text-info' ?>"><?= e(role_label($u['role'])) ?></span></td>
                                <td class="sa-plan">
                                    <?php if ($isSa): ?><span class="small text-muted">Runs the platform</span><?php else: ?>
                                    <span class="badge bg-<?= $u['active_plan'] === 'pro' ? 'success' : ($u['active_plan'] === 'basic' ? 'primary' : 'secondary') ?>"><?= e(plan_names()[$u['active_plan']]) ?></span>
                                    <?php if ($u['active_plan'] !== 'free'): ?><div class="small text-muted text-nowrap">till <?= fmt_date($u['plan_expires']) ?></div><?php endif; ?>
                                    <?php endif; ?>
                                </td>
                                <?php // A Super Admin has no projects, vendors, partners or leads of its own. ?>
                                <td class="text-center sa-num"><?= $isSa ? '<span class="text-muted">—</span>' : (int) $u['projects'] ?></td>
                                <td class="text-center sa-num"><?= $isSa ? '<span class="text-muted">—</span>' : (int) $u['vendors'] ?></td>
                                <td class="text-center sa-num"><?= $isSa ? '<span class="text-muted">—</span>' : (int) $u['partners'] ?></td>
                                <td class="text-end sa-num"><?= $isSa ? '<span class="text-muted">—</span>' : number_format((int) $u['leads']) ?></td>
                                <td class="small sa-login text-nowrap"><?= e(time_ago($u['last_login'])) ?></td>
                                <td class="sa-status" data-label=""><?= (int) $u['status'] === 1 ? '<span class="badge bg-success-subtle text-success">Active</span>' : '<span class="badge bg-danger-subtle text-danger">Blocked</span>' ?></td>
                                <td class="text-end text-nowrap sa-act" data-label="">
                                    <a href="<?= $base ?>/user?id=<?= (int) $u['id'] ?>" class="btn btn-sm btn-soft-secondary" title="View & edit"><i class="ri-edit-2-line"></i></a>
                                    <?php if (!$isSa): ?>
                                    <form method="post" action="<?= $base ?>/impersonate.php" class="d-inline" data-no-pjax>
                                        <input type="hidden" name="user_id" value="<?= (int) $u['id'] ?>">
                                        <button class="btn btn-sm btn-soft-danger" title="Login as this user"><i class="ri-login-circle-line"></i> Login as</button>
                                    </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php list_pager($st, $total); ?>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="newUser" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content" method="post" action="<?= $base ?>/user-action.php">
            <input type="hidden" name="action" value="create">
            <div class="modal-header"><h5 class="modal-title">Create an account</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body row g-3">
                <div class="col-md-6"><label class="form-label">Full name</label><input name="name" class="form-control" required maxlength="100"></div>
                <div class="col-md-6"><label class="form-label">Email</label><input type="email" name="email" class="form-control" required maxlength="190"></div>
                <div class="col-md-6"><label class="form-label">Password</label><input name="password" class="form-control" required maxlength="100"></div>
                <div class="col-md-6"><label class="form-label">Role</label>
                    <select name="role" class="form-select"><option value="2">Admin (customer)</option><option value="1">Super Admin</option></select></div>
                <div class="col-md-6"><label class="form-label">Plan</label>
                    <select name="plan" class="form-select"><?php foreach (plan_names() as $k => $v): ?><option value="<?= $k ?>"><?= $v ?></option><?php endforeach; ?></select></div>
                <div class="col-md-6"><label class="form-label">Plan days</label><input type="number" name="plan_days" value="30" min="0" max="3650" class="form-control"></div>
                <div class="col-md-6"><label class="form-label">Company</label><input name="company" class="form-control" maxlength="150"></div>
                <div class="col-md-6"><label class="form-label">Phone</label><input name="phone" class="form-control" maxlength="30"></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary">Create account</button></div>
        </form>
    </div>
</div>
<?php include __DIR__ . '/../footer.php'; ?>
