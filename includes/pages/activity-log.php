<?php
/*
 * Activity log table. Superadmin ($saAll = true) sees every account; admins see their own account.
 * Filters: user, action, q (search), from, to. 50 per page.
 */
if (!defined('PB_CORE_LOADED')) {
    http_response_code(403);
    exit;
}
$saAll = !empty($saAll);
$where = ['1=1'];
$types = '';
$params = [];
$userFilter = $saAll ? (int) ($_GET['user'] ?? 0) : current_user_id();
if ($userFilter > 0) {
    $where[] = 'l.user_id = ?';
    $types .= 'i';
    $params[] = $userFilter;
}
$actionFilter = input($_GET, 'action', 40);
if ($actionFilter !== '') {
    $where[] = 'l.action = ?';
    $types .= 's';
    $params[] = $actionFilter;
}
$q = input($_GET, 'q', 100);
if ($q !== '') {
    $where[] = '(l.details LIKE ? OR l.ip LIKE ? OR u.email LIKE ? OR u.name LIKE ?)';
    $like = '%' . $q . '%';
    $types .= 'ssss';
    array_push($params, $like, $like, $like, $like);
}
// No dates picked: the last 7 days ("All time" sends all=1).
$actDates = ['from' => input($_GET, 'from', 10), 'to' => input($_GET, 'to', 10)];
if ($actDates['from'] === '' && $actDates['to'] === '' && empty($_GET['all'])) {
    $actDates = ['from' => date('Y-m-d', strtotime('-6 days')), 'to' => date('Y-m-d')];
}
foreach (['from' => '>=', 'to' => '<='] as $key => $op) {
    $val = $actDates[$key];
    if ($val !== '' && ($t = strtotime($val . ($key === 'to' ? ' 23:59:59' : ' 00:00:00')))) {
        $where[] = "l.created_at $op ?";
        $types .= 'i';
        $params[] = $t;
    }
}
$whereSql = implode(' AND ', $where);
$total = (int) db_value("SELECT COUNT(*) FROM activity_log l LEFT JOIN loginadmin u ON u.id = l.user_id WHERE $whereSql", $types, $params);
$perPage = 50;
$page = max(1, (int) ($_GET['page'] ?? 1));
$pages = max(1, (int) ceil($total / $perPage));
$page = min($page, $pages);
$offset = ($page - 1) * $perPage;
$rows = db_rows("SELECT l.*, u.name, u.email, a.name actor_name FROM activity_log l LEFT JOIN loginadmin u ON u.id = l.user_id
    LEFT JOIN loginadmin a ON a.id = l.actor_id WHERE $whereSql ORDER BY l.id DESC LIMIT $perPage OFFSET $offset", $types, $params);
$actionList = db_rows('SELECT DISTINCT action FROM activity_log' . ($saAll ? '' : ' WHERE user_id = ' . current_user_id()) . ' ORDER BY action');

// Chart: activity per day (last 14 days) for the same account scope.
$days = ui_days(14);
$scope = $userFilter > 0 ? 'user_id = ' . (int) $userFilter . ' AND ' : '';
foreach (db_rows("SELECT FROM_UNIXTIME(created_at, '%Y-%m-%d') d, COUNT(*) c FROM activity_log WHERE $scope created_at >= ? GROUP BY d", 'i', [strtotime('-13 days 00:00')]) as $r) {
    if (isset($days[$r['d']])) {
        $days[$r['d']] = (int) $r['c'];
    }
}
$users = $saAll ? db_rows('SELECT id, name, email FROM loginadmin ORDER BY name') : [];
$qs = $_GET;
?>
<div class="page-content">
    <div class="container-fluid">
        <?php ui_title($saAll ? 'Activity Logs' : 'My Activity', $saAll ? 'Every login, change and action across the platform.' : 'Everything that happened in your account - logins, changes and partner access.'); ?>

        <?php ui_chart('actChart', 'Activity in the last 14 days', [
            'chart' => ['type' => 'area', 'sparkline' => ['enabled' => false]], 'series' => [['name' => 'Events', 'data' => array_values($days)]],
            'xaxis' => ['categories' => array_map(function ($d) { return date('d M', strtotime($d)); }, array_keys($days)), 'tickAmount' => 7],
            'colors' => ['#405189'], 'dataLabels' => ['enabled' => false], 'stroke' => ['curve' => 'smooth', 'width' => 3],
            'fill' => ['type' => 'gradient', 'gradient' => ['opacityFrom' => .4, 'opacityTo' => .02]],
        ], 200); ?>

        <div class="card">
            <div class="card-body">
                <?php $actFrom = $actDates['from']; $actTo = $actDates['to'];
                $actOn = ($saAll && $userFilter ? 1 : 0) + ($actionFilter !== '' ? 1 : 0) + (input($_GET, 'from', 10) !== '' ? 1 : 0) + (input($_GET, 'to', 10) !== '' ? 1 : 0);
                $actSubmit = 'this.form.requestSubmit ? this.form.requestSubmit() : this.form.submit()'; ?>
                <form class="pb-toolbar row g-2 align-items-end mb-3" method="get" role="search">
                    <div class="col col-md"><label class="form-label small text-muted mb-1 d-none d-md-block">Search</label><div class="position-relative">
                        <i class="ri-search-line pb-toolbar-icon"></i><input type="search" name="q" value="<?= e($q) ?>" class="form-control ps-5" placeholder="Search details or IP" enterkeyhint="search"></div></div>
                    <div class="col-auto d-md-none"><button type="button" class="btn btn-light pb-tb-toggle" aria-expanded="false" onclick="var f=this.closest('form');f.classList.toggle('open');this.setAttribute('aria-expanded',f.classList.contains('open'))"><i class="ri-equalizer-line"></i> Filters<?= $actOn ? ' <span class="badge bg-primary rounded-pill">' . $actOn . '</span>' : '' ?></button></div>
                    <div class="pb-tb-more">
                        <?php if ($saAll): ?>
                        <div class="col-12 col-md-auto"><label class="form-label small text-muted mb-1">Account</label><select name="user" class="form-select" data-search onchange="<?= $actSubmit ?>"><option value="0">All accounts</option>
                            <?php foreach ($users as $us): ?><option value="<?= (int) $us['id'] ?>" <?= $userFilter === (int) $us['id'] ? 'selected' : '' ?>><?= e($us['name'] . ' · ' . $us['email']) ?></option><?php endforeach; ?>
                        </select></div>
                        <?php endif; ?>
                        <div class="col-12 col-md-auto"><label class="form-label small text-muted mb-1">Action</label><select name="action" class="form-select" onchange="<?= $actSubmit ?>"><option value="">All actions</option>
                            <?php foreach ($actionList as $ac): ?><option value="<?= e($ac['action']) ?>" <?= $actionFilter === $ac['action'] ? 'selected' : '' ?>><?= e(activity_label($ac['action'])) ?></option><?php endforeach; ?>
                        </select></div>
                        <div class="col-6 col-md-auto"><label class="form-label small text-muted mb-1">From</label><input type="date" name="from" value="<?= e($actFrom) ?>" class="form-control" max="<?= date('Y-m-d') ?>"></div>
                        <div class="col-6 col-md-auto"><label class="form-label small text-muted mb-1">To</label><input type="date" name="to" value="<?= e($actTo) ?>" class="form-control" max="<?= date('Y-m-d') ?>"></div>
                        <div class="col-12 col-md-auto d-flex gap-2"><button class="btn btn-primary flex-grow-1"><i class="ri-filter-3-line"></i> Apply</button>
                            <a href="<?= e(strtok((string) ($_SERVER['REQUEST_URI'] ?? ''), '?')) ?>" class="btn btn-light" title="Last 7 days"><i class="ri-refresh-line"></i></a>
                            <a href="<?= e(strtok((string) ($_SERVER['REQUEST_URI'] ?? ''), '?') . '?all=1') ?>" class="btn <?= empty($_GET['all']) ? 'btn-light' : 'btn-soft-primary' ?> text-nowrap" title="Show every entry">All time</a></div>
                    </div>
                </form>

                <div class="pb-table-wrap">
                    <table class="table table-sm table-hover align-middle mb-0 pb-table pb-table-cards pb-act-table">
                        <thead class="table-light"><tr><th>When</th><?php if ($saAll): ?><th>Account</th><?php endif; ?><th>Action</th><th>Details</th><th>IP</th><th>Device</th></tr></thead>
                        <tbody>
                        <?php if (!$rows): ?><tr><td colspan="6" class="text-center text-muted py-4">Nothing logged for these filters.</td></tr><?php endif; ?>
                        <?php foreach ($rows as $r):
                            $ua = (string) $r['user_agent'];
                            $device = $ua === 'cli' ? 'System' : ((stripos($ua, 'mobile') !== false ? 'Mobile' : 'Desktop') . ' · '
                                . (stripos($ua, 'edg') !== false ? 'Edge' : (stripos($ua, 'chrome') !== false ? 'Chrome' : (stripos($ua, 'firefox') !== false ? 'Firefox' : (stripos($ua, 'safari') !== false ? 'Safari' : 'Other'))))); ?>
                            <tr>
                                <td class="small text-nowrap act-when" data-label="" title="<?= e(fmt_datetime($r['created_at'], true)) ?>"><div><?= e(fmt_datetime($r['created_at'])) ?><div class="text-muted"><?= e(time_ago($r['created_at'])) ?></div></div></td>
                                <?php if ($saAll): ?><td class="act-acct" data-label=""><?php if ($r['user_id']): ?><a class="text-reset fw-semibold" href="user?id=<?= (int) $r['user_id'] ?>"><?= e($r['name'] ?: '#' . $r['user_id']) ?></a><div class="small text-muted"><?= e($r['email']) ?></div><?php else: ?>—<?php endif; ?></td><?php endif; ?>
                                <td class="act-action" data-label=""><div class="fw-semibold"><?= e(activity_label($r['action'])) ?>
                                    <?php if ((int) $r['actor_id'] > 0): ?><span class="badge bg-danger-subtle text-danger">by <?= e($saAll ? ($r['actor_name'] ?: 'Super Admin') : 'Support team') ?></span><?php endif; ?>
                                    <?php if ($r['partner_id'] !== ''): ?><span class="badge bg-info-subtle text-info">partner <?= e($r['partner_id']) ?></span><?php endif; ?></div></td>
                                <td class="small act-det" data-label=""><?= e(mb_strimwidth((string) $r['details'], 0, 90, '…')) ?></td>
                                <td class="small act-ip" data-label=""><code><?= e($r['ip']) ?></code></td>
                                <td class="small text-muted act-dev" data-label=""><?= e($device) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <?php if ($pages > 1): ?>
                <div class="d-flex justify-content-between align-items-center mt-3">
                    <span class="small text-muted"><?= number_format($total) ?> events · page <?= $page ?> of <?= $pages ?></span>
                    <div class="btn-group">
                        <?php $qs['page'] = max(1, $page - 1); ?><a class="btn btn-sm btn-light <?= $page <= 1 ? 'disabled' : '' ?>" href="?<?= e(http_build_query($qs)) ?>">‹ Newer</a>
                        <?php $qs['page'] = min($pages, $page + 1); ?><a class="btn btn-sm btn-light <?= $page >= $pages ? 'disabled' : '' ?>" href="?<?= e(http_build_query($qs)) ?>">Older ›</a>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
