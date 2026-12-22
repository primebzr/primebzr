<?php
/* Super Admin: platform overview with KPIs, charts and live activity. */
require __DIR__ . '/../db.php';
require_admin();

$today = date('Y-m-d');
$monthStart = date('Y-m-01');

$admins = db_rows('SELECT id, name, email, plan, plan_expires, status, last_login, timestamp, company FROM loginadmin WHERE role = 2');
$planCount = ['free' => 0, 'basic' => 0, 'pro' => 0];
$newThisMonth = $activeToday = $activeWeek = 0;
$expiring = [];
foreach ($admins as $a) {
    $planCount[user_plan($a)]++;
    if ((int) $a['timestamp'] >= strtotime($monthStart)) {
        $newThisMonth++;
    }
    if ((int) $a['last_login'] >= strtotime($today)) {
        $activeToday++;
    }
    if ((int) $a['last_login'] >= time() - 7 * 86400) {
        $activeWeek++;
    }
    if ($a['plan'] !== 'free' && (int) $a['plan_expires'] > time() && (int) $a['plan_expires'] < time() + 7 * 86400) {
        $expiring[] = $a;
    }
}
// All-time totals read the whole leads table: counted in one pass, at most every 10 minutes.
$allTime = pb_cached('sa_lead_totals', 600, function () {
    $r = db_rows('SELECT COUNT(*) n, COALESCE(SUM(result = 1), 0) c, COALESCE(SUM(result > 0), 0) f FROM assign')[0];
    return ['n' => (int) $r['n'], 'c' => (int) $r['c'], 'f' => (int) $r['f']];
});
$totalLeads = $allTime['n'];
$completes = $allTime['c'];
$finished = $allTime['f'];
$leadsToday = (int) db_value('SELECT COUNT(*) FROM assign WHERE created_ts >= ?', 'i', [day_start(0)]);
$conversion = $finished ? round($completes * 100 / $finished, 1) : 0;
$liveProjects = (int) db_value("SELECT COUNT(*) FROM project WHERE status = 'live'");
$totalProjects = (int) db_value('SELECT COUNT(*) FROM project');
$revenue = (int) db_value("SELECT COALESCE(SUM(amount), 0) FROM payments WHERE status = 1 AND currency = 'INR'");
$revenueMonth = (int) db_value("SELECT COALESCE(SUM(amount), 0) FROM payments WHERE status = 1 AND currency = 'INR' AND timestamp >= ?", 's', [(string) strtotime($monthStart)]);
$pendingPayments = (int) db_value('SELECT COUNT(*) FROM payments WHERE status = 0');
$partners = (int) db_value('SELECT COUNT(*) FROM permission');
$vendors = (int) db_value('SELECT COUNT(*) FROM vendors');

// Period for the charts, leads and top admins: 7 / 30 / 90 days or a custom From - To (at most a year).
$pFrom = isset($_GET['from']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['from']) ? $_GET['from'] : '';
$pTo = isset($_GET['to']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['to']) ? $_GET['to'] : '';
$pDays = (int) ($_GET['days'] ?? 7);
if (!in_array($pDays, [7, 30, 90], true)) { $pDays = 7; }
if ($pFrom !== '' || $pTo !== '') {
    $toTs = $pTo !== '' ? strtotime($pTo) : strtotime($today);
    $fromTs = $pFrom !== '' ? strtotime($pFrom) : $toTs - 29 * 86400;
    if ($toTs > strtotime($today)) { $toTs = strtotime($today); }
    if ($fromTs > $toTs) { $t = $fromTs; $fromTs = $toTs; $toTs = $t; }
    if ($toTs - $fromTs > 365 * 86400) { $fromTs = $toTs - 365 * 86400; }
    $pDays = 0;
} else {
    $toTs = strtotime($today);
    $fromTs = strtotime("-" . ($pDays - 1) . " days", $toTs);
}
$pStart = strtotime(date('Y-m-d 00:00:00', $fromTs));
$pEnd = strtotime(date('Y-m-d 23:59:59', $toTs));
$pLabel = $pDays ? 'last ' . $pDays . ' days' : date('d M', $pStart) . ' – ' . date('d M Y', $pEnd);
$pDayList = [];
for ($t = $pStart; $t <= $pEnd; $t = strtotime('+1 day', $t)) { $pDayList[date('Y-m-d', $t)] = 0; }

// Leads in the period, by day and result.
$series = [];
foreach (result_meta() as $code => $m) { $series[$code] = $pDayList; }
foreach (db_rows('SELECT DATE(FROM_UNIXTIME(created_ts)) d, result r, COUNT(*) c FROM assign WHERE created_ts BETWEEN ? AND ? GROUP BY d, r', 'ii', [$pStart, $pEnd]) as $r) {
    if (isset($series[(int) $r['r']][$r['d']])) { $series[(int) $r['r']][$r['d']] = (int) $r['c']; }
}
$leadChart = ['series' => [], 'colors' => array_column(array_values(result_meta()), 2)];
$pLeads = $pCompletes = $pFinished = 0;
foreach (result_meta() as $code => $m) {
    $leadChart['series'][] = ['name' => $m[0], 'data' => array_values($series[$code])];
    $pLeads += array_sum($series[$code]);
    if ((int) $code === 1) { $pCompletes = array_sum($series[$code]); }
    if ((int) $code > 0) { $pFinished += array_sum($series[$code]); }
}
$pRate = $pFinished ? round($pCompletes * 100 / $pFinished, 1) : 0;
$pLabels = array_map(function ($d) { return date('d M', strtotime($d)); }, array_keys($pDayList));

$signups = $pDayList;
$pSignups = 0;
foreach ($admins as $a) {
    $day = date('Y-m-d', (int) $a['timestamp']);
    if (isset($signups[$day])) { $signups[$day]++; $pSignups++; }
}
$months = [];
for ($i = 5; $i >= 0; $i--) {
    $months[date('Y-m', strtotime(date('Y-m-01') . " -$i months"))] = 0;
}
foreach (db_rows("SELECT amount, timestamp FROM payments WHERE status = 1 AND currency = 'INR'") as $p) {
    $m = date('Y-m', (int) $p['timestamp']);
    if (isset($months[$m])) {
        $months[$m] += (int) $p['amount'];
    }
}
// Per-account totals for the period come from the (created_ts, result, login_id) index alone.
$top = db_rows("SELECT u.id, u.name, u.email, u.company, u.plan, u.plan_expires, COALESCE(a.leads, 0) leads, COALESCE(a.completes, 0) completes
    FROM loginadmin u LEFT JOIN (SELECT login_id, COUNT(*) leads, SUM(result = 1) completes FROM assign FORCE INDEX (idx_assign_time_cov)
        WHERE created_ts BETWEEN ? AND ? GROUP BY login_id) a ON a.login_id = u.id
    WHERE u.role = 2 ORDER BY leads DESC, u.id DESC LIMIT 8", 'ii', [$pStart, $pEnd]);
// Security in the last 7 days.
$secSince = time() - 7 * 86400;
$sec = db_rows("SELECT COALESCE(SUM(action = 'login_failed'), 0) failed, COALESCE(SUM(action = 'security_alert'), 0) alerts,
    COUNT(DISTINCT CASE WHEN action = 'login_failed' THEN ip END) ips FROM activity_log WHERE created_at >= ? AND action IN ('login_failed', 'security_alert')", 'i', [$secSince])[0];
$secFeed = db_rows("SELECT l.*, u.name, u.email FROM activity_log l LEFT JOIN loginadmin u ON u.id = l.user_id WHERE l.action IN ('login_failed', 'security_alert') ORDER BY l.id DESC LIMIT 6");
// Who signed in: Super Admin, customers and partner logins, newest first.
$logins = db_rows("SELECT l.id, l.action, l.ip, l.user_agent, l.created_at, l.partner_id, l.user_id, u.name, u.email, u.role, pm.name pname
    FROM activity_log l LEFT JOIN loginadmin u ON u.id = l.user_id LEFT JOIN permission pm ON l.partner_id <> '' AND pm.user_id = l.partner_id
    WHERE l.action IN ('login', 'partner_login') ORDER BY l.id DESC LIMIT 10");
$onlineNow = (int) db_value("SELECT COUNT(DISTINCT CONCAT(user_id, '-', partner_id)) FROM activity_log WHERE action IN ('login', 'partner_login') AND created_at >= ?", 'i', [time() - 3600]);
// Live activity: everything except log-ins (shown above) and security events (own card).
$feed = db_rows("SELECT l.*, u.name, u.email FROM activity_log l LEFT JOIN loginadmin u ON u.id = l.user_id WHERE l.action NOT IN ('login', 'partner_login', 'login_failed', 'security_alert') ORDER BY l.id DESC LIMIT 15");
$recent = array_slice(array_reverse($admins), 0, 6);
usort($recent, function ($a, $b) {
    return (int) $b['timestamp'] - (int) $a['timestamp'];
});
$saUrl = function (array $q) { return base_url() . '/dashboard/superadmin/' . ($q ? '?' . http_build_query($q) : ''); };
$saDevice = function ($ua) {
    $ua = (string) $ua;
    if ($ua === 'cli') { return ['ri-terminal-line', 'System']; }
    $mob = stripos($ua, 'mobile') !== false;
    $br = stripos($ua, 'edg') !== false ? 'Edge' : (stripos($ua, 'chrome') !== false ? 'Chrome' : (stripos($ua, 'firefox') !== false ? 'Firefox' : (stripos($ua, 'safari') !== false ? 'Safari' : 'Browser')));
    return [$mob ? 'ri-smartphone-line' : 'ri-computer-line', ($mob ? 'Phone' : 'Desktop') . ' · ' . $br];
};

include __DIR__ . '/../header.php';
?>
<div class="page-content">
    <div class="container-fluid">
        <?php ui_title('Platform Overview', 'Everything happening on ' . setting('site_name') . ' right now',
            '<span class="badge bg-success-subtle text-success fs-12"><span class="pb-live-dot me-1"></span> Live</span>'
            . '<a href="' . e(base_url()) . '/dashboard/superadmin/users" class="btn btn-primary btn-sm"><i class="ri-team-line"></i> Manage admins</a>'); ?>

        <!-- Period filter -->
        <form method="get" class="pb-sa-period card" data-pb-region-skip>
            <div class="pb-sa-period-in">
                <div class="pb-sa-chips">
                    <span class="pb-sa-plabel"><i class="ri-calendar-2-line"></i> Period</span>
                    <?php foreach ([7, 30, 90] as $d): ?>
                        <a class="btn btn-sm rounded-pill <?= $pDays === $d ? 'btn-primary' : 'btn-soft-secondary' ?>" href="<?= e($saUrl($d === 7 ? [] : ['days' => $d])) ?>"><?= $d ?> days</a>
                    <?php endforeach; ?>
                </div>
                <div class="pb-sa-range">
                    <input type="date" name="from" class="form-control form-control-sm" value="<?= e(date('Y-m-d', $pStart)) ?>" max="<?= e($today) ?>" placeholder="From" aria-label="From">
                    <span class="text-muted">–</span>
                    <input type="date" name="to" class="form-control form-control-sm" value="<?= e(date('Y-m-d', min($pEnd, time()))) ?>" max="<?= e($today) ?>" placeholder="To" aria-label="To">
                    <button class="btn btn-sm btn-primary"><i class="ri-filter-3-line"></i><span class="d-none d-sm-inline"> Apply</span></button>
                </div>
            </div>
        </form>

        <?php
        $saStats = [
            [
                ['Customers', count($admins), 0, '', 'ri-team-line', 'primary', '+' . $newThisMonth . ' this month', base_url() . '/dashboard/superadmin/users'],
                ['Active today', $activeToday, 0, '', 'ri-pulse-line', 'success', $activeWeek . ' in 7 days', ''],
                ['Revenue', $revenue, 0, '₹', 'ri-wallet-3-line', 'warning', '₹' . number_format($revenueMonth) . ' this month', base_url() . '/dashboard/superadmin/payments'],
                ['Pending pay', $pendingPayments, 0, '', 'ri-time-line', $pendingPayments ? 'danger' : 'secondary', $pendingPayments ? 'Needs approval' : 'All caught up', base_url() . '/dashboard/superadmin/payments?status=0'],
            ],
            [
                ['Leads', $pLeads, 0, '', 'ri-line-chart-line', 'info', number_format($totalLeads) . ' all time', ''],
                ['Completes', $pCompletes, 0, '', 'ri-checkbox-circle-line', 'success', $pRate . '% rate', ''],
                ['Sign-ups', $pSignups, 0, '', 'ri-user-add-line', 'primary', $pLabel, ''],
                ['Live projects', $liveProjects, 0, '', 'ri-folder-chart-line', 'warning', $vendors . ' vendors · ' . $partners . ' partners', ''],
            ],
        ];
        foreach ($saStats as $rowI => $row): ?>
        <?php if ($rowI === 1): ?><div class="pb-sa-sub"><i class="ri-time-line"></i> <?= e(ucfirst($pLabel)) ?></div><?php endif; ?>
        <div class="card pb-stats">
            <?php foreach ($row as $st): $tag = $st[7] ? 'a' : 'div'; ?>
            <<?= $tag ?> class="pb-stat-cell<?= $st[7] ? ' pb-stat-link' : '' ?>"<?= $st[7] ? ' href="' . e($st[7]) . '"' : '' ?>>
                <div class="pb-stat-head"><span class="pb-stat-ico pb-soft-<?= $st[5] ?>"><i class="<?= $st[4] ?>"></i></span><span class="pb-stat-label"><?= e($st[0]) ?></span></div>
                <div class="pb-stat-value text-<?= $st[5] === 'secondary' ? 'body' : $st[5] ?>" data-count="<?= e((string) (0 + $st[1])) ?>" data-prefix="<?= e($st[3]) ?>"><?= e($st[3] . number_format((float) $st[1])) ?></div>
                <div class="pb-stat-sub"><?= e($st[6]) ?></div>
            </<?= $tag ?>>
            <?php endforeach; ?>
        </div>
        <?php endforeach; ?>

        <!-- Charts: side by side on big screens, tabs on phones -->
        <div class="pb-ct-tabs d-md-none" role="tablist" aria-label="Charts" data-group="sa">
            <button type="button" class="active" data-ct="0"><i class="ri-line-chart-line"></i> Leads</button>
            <button type="button" data-ct="1"><i class="ri-donut-chart-line"></i> Plans</button>
            <button type="button" data-ct="2"><i class="ri-user-add-line"></i> Sign-ups</button>
            <button type="button" data-ct="3"><i class="ri-wallet-3-line"></i> Revenue</button>
        </div>
        <div class="row pb-ct-wrap">
            <div class="col-xl-8 pb-ct on" data-ct="0" data-group="sa">
                <?php ui_chart('saLeads', 'Leads across the platform · ' . $pLabel, [
                    'chart' => ['type' => 'area', 'stacked' => true], 'series' => $leadChart['series'], 'colors' => $leadChart['colors'],
                    'xaxis' => ['categories' => $pLabels, 'tickAmount' => min(10, max(1, count($pLabels) - 1))], 'dataLabels' => ['enabled' => false],
                    'stroke' => ['curve' => 'smooth', 'width' => 2], 'fill' => ['type' => 'gradient', 'gradient' => ['opacityFrom' => .45, 'opacityTo' => .05]],
                    'legend' => ['position' => 'top'], 'yaxis' => ['min' => 0, 'forceNiceScale' => true, 'decimalsInFloat' => 0],
                ], 300); ?>
            </div>
            <div class="col-xl-4 pb-ct" data-ct="1" data-group="sa">
                <?php ui_chart('saPlans', 'Customers by plan', [
                    'chart' => ['type' => 'donut'], 'series' => array_values($planCount), 'labels' => array_values(plan_names()),
                    'colors' => ['#878a99', '#405189', '#0ab39c'], 'legend' => ['position' => 'bottom'],
                    'plotOptions' => ['pie' => ['donut' => ['size' => '68%', 'labels' => ['show' => true, 'total' => ['show' => true, 'label' => 'Customers']]]]],
                ], 300); ?>
            </div>
        </div>
        <div class="row pb-ct-wrap">
            <div class="col-xl-6 pb-ct" data-ct="2" data-group="sa">
                <?php ui_chart('saSignups', 'New sign-ups · ' . $pLabel, [
                    'chart' => ['type' => 'bar'], 'series' => [['name' => 'Sign-ups', 'data' => array_values($signups)]],
                    'xaxis' => ['categories' => $pLabels, 'tickAmount' => min(10, max(1, count($pLabels) - 1))],
                    'colors' => ['#6a5ae0'], 'plotOptions' => ['bar' => ['borderRadius' => 4, 'columnWidth' => '55%']], 'dataLabels' => ['enabled' => false],
                    'yaxis' => ['min' => 0, 'forceNiceScale' => true, 'decimalsInFloat' => 0, 'tickAmount' => max(1, min(5, max(array_values($signups) ?: [1])))],
                    'noData' => ['text' => 'No sign-ups in this period'],
                ], 260); ?>
            </div>
            <div class="col-xl-6 pb-ct" data-ct="3" data-group="sa">
                <?php ui_chart('saRevenue', 'Revenue by month (₹) · last 6 months', [
                    'chart' => ['type' => 'bar'], 'series' => [['name' => 'Revenue', 'data' => array_values($months)]],
                    'xaxis' => ['categories' => array_map(function ($x) { return date('M y', strtotime($x . '-01')); }, array_keys($months))],
                    'colors' => ['#0ab39c'], 'plotOptions' => ['bar' => ['borderRadius' => 6, 'columnWidth' => '45%']], 'dataLabels' => ['enabled' => false],
                    'yaxis' => ['min' => 0, 'forceNiceScale' => true, 'decimalsInFloat' => 0],
                ], 260); ?>
            </div>
        </div>

        <!-- Who signed in, security, live activity: three columns on big screens, tabs on phones -->
        <div class="pb-ct-tabs d-xl-none" role="tablist" aria-label="Activity" data-group="act">
            <button type="button" class="active" data-ct="0"><i class="ri-login-circle-line"></i> Sign-ins</button>
            <button type="button" data-ct="1"><i class="ri-shield-check-line"></i> Security<?php if ($sec['alerts'] || $sec['failed']): ?> <span class="badge bg-danger rounded-pill"><?= (int) ($sec['alerts'] + $sec['failed']) ?></span><?php endif; ?></button>
            <button type="button" data-ct="2"><i class="ri-pulse-line"></i> Activity</button>
        </div>
        <div class="row pb-ct-wrap pb-ct-xl">
            <div class="col-xl-4 pb-ct on" data-ct="0" data-group="act">
                <div class="card pb-sa-box">
                    <div class="card-header d-flex align-items-center gap-2">
                        <h5 class="card-title mb-0 flex-grow-1"><i class="ri-login-circle-line text-primary"></i> Recent sign-ins</h5>
                        <span class="badge bg-success-subtle text-success"><?= $onlineNow ?> in the last hour</span>
                    </div>
                    <div class="card-body p-0 pb-sa-scroll">
                        <?php if (!$logins): ?><p class="text-muted p-3 mb-0">No sign-ins yet.</p><?php endif; ?>
                        <?php foreach ($logins as $lg):
                            $isPartner = $lg['action'] === 'partner_login';
                            $who = $isPartner ? ($lg['pname'] ?: 'Partner ' . $lg['partner_id']) : ($lg['name'] ?: 'User #' . $lg['user_id']);
                            $roleTxt = $isPartner ? 'Partner' : ((int) $lg['role'] === 1 ? 'Super Admin' : 'Customer');
                            $roleTone = $isPartner ? 'info' : ((int) $lg['role'] === 1 ? 'danger' : 'primary');
                            $dev = $saDevice($lg['user_agent']);
                            $sub = $isPartner ? 'of ' . ($lg['name'] ?: '—') : (string) $lg['email']; ?>
                        <div class="pb-login-row">
                            <span class="pb-login-av pb-soft-<?= $roleTone ?>"><?= e(mb_strtoupper(mb_substr(trim($who), 0, 1))) ?></span>
                            <div class="flex-grow-1 min-w-0">
                                <div class="d-flex align-items-center gap-2 min-w-0">
                                    <?php if ($lg['user_id'] && !$isPartner && (int) $lg['role'] !== 1): ?><a class="fw-semibold text-reset text-truncate" href="<?= e(base_url()) ?>/dashboard/superadmin/user?id=<?= (int) $lg['user_id'] ?>"><?= e($who) ?></a><?php else: ?><span class="fw-semibold text-truncate"><?= e($who) ?></span><?php endif; ?>
                                    <span class="badge bg-<?= $roleTone ?>-subtle text-<?= $roleTone ?> flex-none"><?= e($roleTxt) ?></span>
                                </div>
                                <div class="small text-muted text-truncate"><?= e($sub) ?></div>
                                <div class="pb-login-meta"><span><i class="<?= $dev[0] ?>"></i> <?= e($dev[1]) ?></span><span class="font-monospace"><?= e($lg['ip']) ?></span></div>
                            </div>
                            <span class="small text-muted text-nowrap" title="<?= e(fmt_datetime($lg['created_at'], true)) ?>"><?= e(time_ago($lg['created_at'])) ?></span>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="card-footer text-center py-2"><a href="<?= e(base_url()) ?>/dashboard/superadmin/activity?action=login" class="small fw-semibold">All sign-ins <i class="ri-arrow-right-s-line"></i></a></div>
                </div>
            </div>
            <div class="col-xl-4 pb-ct" data-ct="1" data-group="act">
                <div class="card pb-sa-box pb-security-card <?= $sec['alerts'] ? 'border-danger' : '' ?>">
                    <div class="card-header d-flex align-items-center">
                        <h5 class="card-title mb-0 flex-grow-1"><i class="ri-shield-check-line text-<?= $sec['alerts'] ? 'danger' : 'success' ?>"></i> Security · 7 days</h5>
                    </div>
                    <div class="pb-sec-stats">
                        <div><b class="text-<?= $sec['alerts'] ? 'danger' : 'success' ?>"><?= number_format($sec['alerts']) ?></b><span>Alerts</span></div>
                        <div><b class="text-warning"><?= number_format($sec['failed']) ?></b><span>Wrong passwords</span></div>
                        <div><b><?= number_format($sec['ips']) ?></b><span>IPs</span></div>
                    </div>
                    <div class="card-body pt-2 pb-sa-scroll">
                        <p class="small text-muted mb-2"><?= $sec['alerts'] ? 'Check these events. If a login was not you, change your password now.' : 'All quiet. Alerts are emailed to ' . e(setting('security_alert_email') ?: setting('login_alert_email')) . '.' ?></p>
                        <?php if (!$secFeed): ?><p class="text-muted mb-0">No failed logins or alerts.</p><?php endif; ?>
                        <?php foreach ($secFeed as $ev): ?>
                            <?php $evText = (string) $ev['details'];
                            $evWho = $ev['name'] ? $ev['name'] . ($ev['email'] ? ' (' . $ev['email'] . ')' : '') : ''; ?>
                            <div class="pb-sec-ev">
                                <div class="d-flex align-items-center justify-content-between gap-2">
                                    <span class="badge bg-<?= $ev['action'] === 'security_alert' ? 'danger' : 'warning' ?>-subtle text-<?= $ev['action'] === 'security_alert' ? 'danger' : 'warning' ?>"><?= e(activity_label($ev['action'])) ?></span>
                                    <span class="small text-muted text-nowrap"><?= e(time_ago($ev['created_at'])) ?> · <span class="font-monospace"><?= e($ev['ip']) ?></span></span>
                                </div>
                                <?php if ($evWho !== ''): ?><div class="small fw-semibold mt-1"><?= e($evWho) ?></div><?php endif; ?>
                                <div class="small text-muted"><?= e(mb_strimwidth($evText, 0, 120, '…')) ?></div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="card-footer text-center py-2"><a href="<?= e(base_url()) ?>/dashboard/superadmin/activity?action=security_alert" class="small fw-semibold">All security events <i class="ri-arrow-right-s-line"></i></a></div>
                </div>
            </div>
            <div class="col-xl-4 pb-ct" data-ct="2" data-group="act">
                <div class="card pb-sa-box">
                    <div class="card-header d-flex align-items-center"><h5 class="card-title mb-0 flex-grow-1"><i class="ri-pulse-line text-success"></i> Live activity</h5></div>
                    <div class="card-body pb-feed pb-sa-scroll">
                        <?php foreach ($feed as $f): ?>
                            <div class="pb-feed-item">
                                <div class="fw-semibold"><?= e($f['name'] ?: 'Partner / guest') ?> <span class="fw-normal text-muted">· <?= e(activity_label($f['action'])) ?></span></div>
                                <div class="small text-muted"><?= e(time_ago($f['created_at'])) ?><?= $f['details'] !== '' ? ' · ' . e(mb_strimwidth((string) $f['details'], 0, 50, '…')) : '' ?></div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="card-footer text-center py-2"><a href="<?= e(base_url()) ?>/dashboard/superadmin/activity" class="small fw-semibold">All logs <i class="ri-arrow-right-s-line"></i></a></div>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-xl-8">
                <div class="card">
                    <div class="card-header d-flex align-items-center"><h5 class="card-title mb-0 flex-grow-1">Top customers by leads <span class="text-muted fw-normal small">· <?= e($pLabel) ?></span></h5>
                        <a href="<?= e(base_url()) ?>/dashboard/superadmin/users" class="btn btn-soft-primary btn-sm">View all</a></div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0 pb-table pb-table-cards pb-sa-top">
                                <thead class="table-light"><tr><th>Customer</th><th>Plan</th><th class="text-end">Leads</th><th class="text-end">Completes</th><th></th></tr></thead>
                                <tbody>
                                <?php foreach ($top as $t): $plan = user_plan($t); ?>
                                    <tr>
                                        <td class="sa-acct" data-label=""><div class="fw-semibold"><?= e($t['name']) ?></div><div class="small text-muted"><?= e($t['company'] ?: $t['email']) ?></div></td>
                                        <td class="sa-plan"><span class="badge bg-<?= $plan === 'pro' ? 'success' : ($plan === 'basic' ? 'primary' : 'secondary') ?>"><?= e(plan_names()[$plan]) ?></span></td>
                                        <td class="text-end sa-num"><?= number_format((int) $t['leads']) ?></td>
                                        <td class="text-end sa-num"><?= number_format((int) $t['completes']) ?></td>
                                        <td class="text-end sa-act" data-label=""><a class="btn btn-sm btn-soft-primary" href="<?= e(base_url()) ?>/dashboard/superadmin/user?id=<?= (int) $t['id'] ?>">Open</a></td>
                                    </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-xl-4">
                <div class="card">
                    <div class="card-header"><h5 class="card-title mb-0">Newest customers</h5></div>
                    <div class="card-body py-2">
                        <?php foreach ($recent as $r): ?>
                            <a class="pb-mini-row text-reset" href="<?= e(base_url()) ?>/dashboard/superadmin/user?id=<?= (int) $r['id'] ?>">
                                <span class="min-w-0"><b class="d-block text-truncate"><?= e($r['name']) ?></b><span class="text-muted small d-block text-truncate"><?= e($r['email']) ?></span></span>
                                <span class="small text-muted text-nowrap"><?= e(time_ago($r['timestamp'])) ?></span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
                <div class="card">
                    <div class="card-header"><h5 class="card-title mb-0">Plans ending in 7 days</h5></div>
                    <div class="card-body py-2">
                        <?php if (!$expiring): ?>
                            <p class="text-muted mb-0 py-2">No plan ends this week.</p>
                        <?php else: foreach ($expiring as $x): ?>
                            <a class="pb-mini-row text-reset" href="<?= e(base_url()) ?>/dashboard/superadmin/user?id=<?= (int) $x['id'] ?>">
                                <span><b><?= e($x['name']) ?></b> · <?= e(plan_names()[user_plan($x)]) ?></span>
                                <span class="badge bg-warning-subtle text-warning"><?= (int) ceil(((int) $x['plan_expires'] - time()) / 86400) ?> days left</span>
                            </a>
                        <?php endforeach; endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../footer.php'; ?>
