<?php
/*
 * Home page shared by the dashboard (admin) and the partner panel.
 * Partners only see numbers for the projects / vendors they are allowed to see.
 */
if (!defined('PB_CORE_LOADED')) {
    http_response_code(403);
    exit;
}
$loginId = current_user_id();
$isPartner = APP_CONTEXT === 'partner';
$canReports = checkPermission('module', 'reports');
$showCpi = checkPermission('lead', 'cpi');

// Scope for assign rows (alias a) - partners are limited to their projects / vendors.
$scope = 'a.login_id = ?';
$scopeTypes = 'i';
$scopeParams = [$loginId];
$allowedPids = partner_allowed_pids();
$allowedVendors = partner_allowed_vendor_ids();
if ($allowedPids) {
    $scope .= ' AND a.pid IN (' . implode(',', array_fill(0, count($allowedPids), '?')) . ')';
    $scopeTypes .= str_repeat('s', count($allowedPids));
    $scopeParams = array_merge($scopeParams, $allowedPids);
}
if ($allowedVendors) {
    $scope .= ' AND a.vendor_id IN (' . implode(',', array_fill(0, count($allowedVendors), '?')) . ')';
    $scopeTypes .= str_repeat('s', count($allowedVendors));
    $scopeParams = array_merge($scopeParams, $allowedVendors);
}
$projScope = 'p.login_id = ?';
$projTypes = 'i';
$projParams = [$loginId];
if ($allowedPids) {
    $projScope .= ' AND p.pid IN (' . implode(',', array_fill(0, count($allowedPids), '?')) . ')';
    $projTypes .= str_repeat('s', count($allowedPids));
    $projParams = array_merge($projParams, $allowedPids);
}

// Time limits in the account's own time zone (whole numbers, safe to put in SQL).
$t0 = day_start(0);
$t1 = day_start(1);
$t6 = day_start(6);
$t29 = day_start(29);
$tm = month_start();
$tFrom = min($t1, $tm);
if ($canReports) {
    // One pass over the last 30 days (or since the month start) grouped by day, hour and result:
    // the KPIs, the daily chart, the result mix and the hours chart all come from these few rows.
    // It is answered from the covering (login_id, created_ts, result, ...) index, so it stays fast with millions of leads.
    $from = min($t29, $tm, $t1);
    $dh = db_rows("SELECT DATE(FROM_UNIXTIME(a.created_ts)) d, HOUR(FROM_UNIXTIME(a.created_ts)) h, a.result r, COUNT(*) c
        FROM assign a FORCE INDEX (idx_assign_owner_cover) WHERE $scope AND a.created_ts >= $from GROUP BY d, h, r", $scopeTypes, $scopeParams);
    $dToday = date('Y-m-d', $t0);
    $dYest = date('Y-m-d', $t1);
    $dMonth = date('Y-m-d', $tm);
    $d29 = date('Y-m-d', $t29);
    $d6 = date('Y-m-d', $t6);
    $k = ['today' => 0, 'yesterday' => 0, 'month' => 0, 'month_complete' => 0, 'month_finished' => 0];
    $mix = [];
    $hours = array_fill(0, 24, 0);
    $byDay = [];
    foreach ($dh as $r) {
        $d = $r['d'];
        $res = (int) $r['r'];
        $c = (int) $r['c'];
        if ($d === $dToday) {
            $k['today'] += $c;
        } elseif ($d === $dYest) {
            $k['yesterday'] += $c;
        }
        if ($d >= $dMonth) {
            $k['month'] += $c;
            $k['month_complete'] += $res === 1 ? $c : 0;
            $k['month_finished'] += $res > 0 ? $c : 0;
        }
        if ($d >= $d29) {
            $mix[$res] = ($mix[$res] ?? 0) + $c;
            $byDay[] = ['d' => $d, 'r' => $res, 'c' => $c];
        }
        if ($d >= $d6) {
            $hours[(int) $r['h']] += $c;
        }
    }
    // The all-time total is only a headline number: counted again at most every 10 minutes.
    $k['total'] = (int) pb_cached('lead_total:' . $loginId . ':' . md5($scopeTypes . json_encode($scopeParams)), 600, function () use ($scope, $scopeTypes, $scopeParams) {
        return (int) db_value("SELECT COUNT(*) FROM assign a WHERE $scope", $scopeTypes, $scopeParams);
    });
    $earnMonth = (float) db_value("SELECT COALESCE(SUM(CAST(sl.cpi AS DECIMAL(10,2))), 0) FROM assign a JOIN surveylinks sl ON sl.id = a.project_link_id
        WHERE $scope AND a.result = 1 AND a.created_ts >= $tm", $scopeTypes, $scopeParams);
    $proj = db_rows("SELECT COUNT(*) total, COALESCE(SUM(p.status = 'live'), 0) live FROM project p WHERE $projScope", $projTypes, $projParams)[0];
    $vendorCount = $allowedVendors ? count($allowedVendors) : (int) db_value('SELECT COUNT(*) FROM vendors WHERE login_id = ?', 'i', [$loginId]);
    $conv = $k['month_finished'] > 0 ? round($k['month_complete'] * 100 / $k['month_finished'], 1) : 0;
    $trend = $k['yesterday'] > 0 ? round(($k['today'] - $k['yesterday']) * 100 / $k['yesterday']) : null;

    $chart = leads_by_day_rows(30, $byDay);
    $mixLabels = $mixData = $mixColors = [];
    foreach (result_meta() as $code => $m) {
        $mixLabels[] = $m[0];
        $mixData[] = $mix[$code] ?? 0;
        $mixColors[] = $m[2];
    }
    // Top projects and vendors from one grouped pass (project x vendor), added up here; names are read for the top rows only.
    $pv = db_rows("SELECT a.pid, a.vendor_id, COUNT(*) leads, SUM(a.result = 1) completes, SUM(a.result IN (3, 4)) terms
        FROM assign a FORCE INDEX (idx_assign_owner_cover) WHERE $scope AND a.created_ts >= $t29 GROUP BY a.pid, a.vendor_id", $scopeTypes, $scopeParams);
    $pAgg = $vAgg = [];
    foreach ($pv as $r) {
        $p = (string) $r['pid'];
        $v = (string) $r['vendor_id'];
        if (!isset($pAgg[$p])) {
            $pAgg[$p] = ['pid' => $p, 'pname' => null, 'leads' => 0, 'completes' => 0];
        }
        if (!isset($vAgg[$v])) {
            $vAgg[$v] = ['vendor_id' => $v, 'name' => null, 'leads' => 0, 'completes' => 0, 'terms' => 0];
        }
        $pAgg[$p]['leads'] += (int) $r['leads'];
        $pAgg[$p]['completes'] += (int) $r['completes'];
        $vAgg[$v]['leads'] += (int) $r['leads'];
        $vAgg[$v]['completes'] += (int) $r['completes'];
        $vAgg[$v]['terms'] += (int) $r['terms'];
    }
    $byBest = function ($x, $y) {
        return $y['completes'] <=> $x['completes'] ?: $y['leads'] <=> $x['leads'];
    };
    usort($pAgg, $byBest);
    usort($vAgg, $byBest);
    $topProjects = array_slice($pAgg, 0, 6);
    $topVendors = array_slice($vAgg, 0, 6);
    if ($topProjects) {
        $ids = array_column($topProjects, 'pid');
        $names = [];
        foreach (db_rows('SELECT pid, pname FROM project WHERE login_id = ? AND pid IN (' . implode(',', array_fill(0, count($ids), '?')) . ')', 'i' . str_repeat('s', count($ids)), array_merge([$loginId], $ids)) as $n) {
            $names[(string) $n['pid']] = $n['pname'];
        }
        foreach ($topProjects as &$tp) {
            $tp['pname'] = $names[$tp['pid']] ?? null;
        }
        unset($tp);
    }
    if ($topVendors) {
        $ids = array_column($topVendors, 'vendor_id');
        $names = [];
        foreach (db_rows('SELECT vendor_id, name FROM vendors WHERE login_id = ? AND vendor_id IN (' . implode(',', array_fill(0, count($ids), '?')) . ')', 'i' . str_repeat('s', count($ids)), array_merge([$loginId], $ids)) as $n) {
            $names[(string) $n['vendor_id']] = $n['name'];
        }
        foreach ($topVendors as &$tv) {
            $tv['name'] = $names[$tv['vendor_id']] ?? null;
        }
        unset($tv);
    }
    $recent = db_rows("SELECT a.pid, a.vendor_id, a.result, a.created_at, a.created_ts, a.updated_at FROM assign a FORCE INDEX (idx_assign_owner_cover) WHERE $scope ORDER BY a.created_ts DESC LIMIT 8", $scopeTypes, $scopeParams);
}

// Admin only: plan usage + getting started checklist.
$acc = current_account();
$showPlan = !$isPartner && (int) ($acc['role'] ?? 0) !== ROLE_SUPERADMIN;
if (!$isPartner) {
    $usage = plan_usage($loginId);
    $plan = current_plan();
    $limits = plan_limits($plan);
    $daysLeft = plan_days_left();
    $assigned = (int) db_value('SELECT COUNT(*) FROM redirecturl WHERE login_id = ?', 'i', [$loginId]);
    $completes = (int) db_value('SELECT 1 FROM assign WHERE login_id = ? AND result = 1 LIMIT 1', 'i', [$loginId]);
    $steps = [
        ['Add your first vendor', $usage['vendors'] > 0, app_url('add-vendor')],
        ['Create a project with a survey link', $usage['projects'] > 0, app_url('add-project')],
        ['Assign the project to a vendor', $assigned > 0, app_url('all-projects')],
        ['Get your first complete', $completes > 0, app_url('vendor-reports')],
        ['Invite a partner / team member', $usage['partners'] > 0, app_url('add-partner')],
    ];
    $stepsDone = count(array_filter($steps, function ($s) { return $s[1]; }));
}

$resultBase = main_url() . '/dashboard/result/';
$resultTypes = ['success' => 'success_url', 'quotafull' => 'quotafull_url', 'terminate' => 'terminate_url', 'security-terminate' => 'security_terminate_url'];
$shownTypes = array_filter($resultTypes, function ($perm) {
    return checkPermission('redirect', $perm);
});
$hour = (int) date('G');
$greet = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');
$firstName = strtok((string) ($_SESSION['user']['name'] ?? ''), ' ');
?>
<?php
$pbQuick = [];
if (checkPermission('module', 'addprojects')) { $pbQuick[] = [app_url('add-project'), 'ri-add-circle-line', 'New project']; }
if (checkPermission('module', 'addvendors')) { $pbQuick[] = [app_url('add-vendor'), 'ri-store-2-line', 'Add vendor']; }
if (checkPermission('module', 'projects')) { $pbQuick[] = [app_url('all-projects'), 'ri-folder-chart-line', 'Projects']; }
if (checkPermission('module', 'leads')) { $pbQuick[] = [app_url('vendor-reports'), 'ri-bar-chart-2-line', 'Leads']; }
if (!$isPartner && is_superadmin() && !is_impersonating()) { $pbQuick[] = [main_url() . '/dashboard/superadmin/', 'ri-shield-star-line', 'Platform']; }
?>
<div class="page-content pb-home">
    <div class="container-fluid">
        <div class="pb-hero">
            <div class="pb-hero-text">
                <div class="pb-hero-date"><?= date('l, d M Y') ?></div>
                <h3 class="pb-hero-title"><?= e($greet) ?>, <?= e($firstName) ?> 👋</h3>
                <p class="pb-hero-sub">
                    <?php if ($canReports): ?>
                        <span class="pb-live-dot"></span> <b><?= number_format($k['today']) ?></b> leads today<?php if ($trend !== null): ?> <span class="pb-trend <?= $trend >= 0 ? 'up' : 'down' ?>"><?= $trend >= 0 ? '▲ ' . $trend : '▼ ' . abs($trend) ?>%</span><?php endif; ?>
                        · <b><?= (int) $proj['live'] ?></b> live project<?= $proj['live'] == 1 ? '' : 's' ?>
                    <?php else: ?>
                        Welcome to your <?= $isPartner ? 'partner ' : '' ?>workspace.
                    <?php endif; ?>
                </p>
            </div>
            <?php if ($pbQuick): ?>
            <div class="pb-quick">
                <?php foreach ($pbQuick as $q): ?>
                    <a href="<?= e($q[0]) ?>" class="pb-quick-item"><span><i class="<?= $q[1] ?>"></i></span><b><?= e($q[2]) ?></b></a>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>

        <?php if ($showPlan && $plan === 'free'):
            $pbCur = pricing_currency();
            $pbProYear = (float) plan_price('pro', $pbCur);
            $pbProDay = $pbProYear / 365;
            $pbFreeHit = 0;
            foreach (['projects', 'vendors', 'partners', 'leads_month'] as $pbK) {
                if ((int) $limits[$pbK] > 0 && (int) $usage[$pbK] >= (int) $limits[$pbK]) { $pbFreeHit++; }
            } ?>
        <div class="pb-free">
            <div class="pb-free-main">
                <span class="pb-free-tag"><i class="ri-lock-2-line"></i> Free plan</span>
                <h3 class="pb-free-title"><?= $pbFreeHit ? 'You have hit the Free limit. Your panel is held back.' : 'You are running your panel with the brakes on.' ?></h3>
                <p class="pb-free-sub">Free is for trying <?= e(setting('site_name')) ?>. Pro removes every limit, so you can add every client project, every vendor and your whole team, and send reports as CSV.</p>
                <ul class="pb-free-lose">
                    <li><i class="ri-close-circle-fill"></i> Only <?= (int) $limits['projects'] ?> projects and <?= (int) $limits['vendors'] ?> vendors</li>
                    <li><i class="ri-close-circle-fill"></i> <?= (int) $limits['partners'] ?> partner login only</li>
                    <li><i class="ri-close-circle-fill"></i> <?= (int) $limits['export'] === 1 ? number_format((int) $limits['leads_month']) . ' tracked leads a month' : 'No CSV export for your clients' ?></li>
                </ul>
                <div class="pb-free-cta">
                    <a href="<?= e(app_url('billing') . '?plan=pro') ?>" class="btn btn-warning btn-lg pb-shine"><i class="ri-rocket-2-line"></i> Upgrade to Pro</a>
                    <?php if ($pbProYear > 0): ?><span class="pb-free-price">Only <b><?= e(fmt_money(round($pbProDay, $pbProDay < 10 ? 2 : 0), $pbCur)) ?></b> a day · <?= e(fmt_money($pbProYear, $pbCur)) ?> / year</span><?php endif; ?>
                </div>
            </div>
            <div class="pb-free-meters">
                <div class="pb-free-mhead">Your Free limits</div>
                <?php foreach (['projects' => 'Projects', 'vendors' => 'Vendors', 'partners' => 'Partner logins', 'leads_month' => 'Leads this month'] as $pbK => $pbL):
                    $pbLim = (int) $limits[$pbK]; $pbUsed = (int) $usage[$pbK]; $pbPct = $pbLim > 0 ? min(100, round($pbUsed * 100 / $pbLim)) : 0; ?>
                    <div class="pb-free-m">
                        <div class="d-flex justify-content-between"><span><?= $pbL ?></span><b class="<?= $pbPct >= 100 ? 'text-danger' : '' ?>"><?= number_format($pbUsed) ?> / <?= $pbLim > 0 ? number_format($pbLim) : '∞' ?></b></div>
                        <div class="pb-free-bar"><i class="<?= $pbPct >= 100 ? 'full' : ($pbPct >= 70 ? 'warn' : '') ?>" style="width:<?= max(4, $pbPct) ?>%"></i></div>
                    </div>
                <?php endforeach; ?>
                <div class="pb-free-pro"><i class="ri-vip-crown-2-fill"></i> With Pro: unlimited, CSV export, vendor scorecard, profit view, fraud shield, alerts, client links &amp; API</div>
            </div>
        </div>
        <?php endif; ?>

        <?php if (!$isPartner && $stepsDone < count($steps)): ?>
        <div class="card pb-onboard">
            <div class="card-body">
                <div class="d-flex align-items-center mb-2">
                    <div class="flex-grow-1"><h5 class="mb-0">Get started</h5><div class="small text-muted">5 quick steps, about 10 minutes.</div></div>
                    <span class="badge bg-success-subtle text-success"><?= $stepsDone ?>/<?= count($steps) ?> done</span>
                </div>
                <div class="progress pb-meter mb-3" style="height:5px"><div class="progress-bar bg-success" style="width:<?= round($stepsDone * 100 / count($steps)) ?>%"></div></div>
                <div class="pb-steps">
                    <?php foreach ($steps as $i => $s): ?>
                        <a href="<?= e($s[2]) ?>" class="pb-step <?= $s[1] ? 'done' : '' ?>">
                            <span class="pb-step-dot"><?= $s[1] ? '<i class="ri-check-line"></i>' : $i + 1 ?></span>
                            <span><?= e($s[0]) ?></span>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <?php if ($canReports):
            $cpiSym = currency_symbol(region_current()['cpi_currency']);
            $pbStats = [
                ['Leads today', $k['today'], 0, '', 'ri-flashlight-line', 'primary', number_format($k['yesterday']) . ' yesterday'],
                ['This month', $k['month'], 0, '', 'ri-line-chart-line', 'info', number_format($k['total']) . ' all time'],
                ['Completes', $k['month_complete'], 0, '', 'ri-checkbox-circle-line', 'success', $conv . '% rate'],
            ];
            $pbStats[] = $showCpi
                ? ['Earnings', $earnMonth, 2, $cpiSym, 'ri-money-dollar-circle-line', 'warning', 'this month (est.)']
                : ['Live projects', $proj['live'], 0, '', 'ri-folder-chart-line', 'warning', $proj['total'] . ' in total'];
        ?>
        <div class="card pb-stats">
            <?php foreach ($pbStats as $s): ?>
            <div class="pb-stat-cell">
                <div class="pb-stat-head"><span class="pb-stat-ico pb-soft-<?= $s[5] ?>"><i class="<?= $s[4] ?>"></i></span><span class="pb-stat-label"><?= e($s[0]) ?></span></div>
                <div class="pb-stat-value text-<?= $s[5] ?>" data-count="<?= e((string) (0 + $s[1])) ?>" data-decimals="<?= (int) $s[2] ?>" data-prefix="<?= e($s[3]) ?>"><?= e($s[3] . number_format((float) $s[1], $s[2])) ?></div>
                <div class="pb-stat-sub"><?= e($s[6]) ?></div>
            </div>
            <?php endforeach; ?>
        </div>

        <?php if (!empty($GLOBALS['pb_hooks']['home_widgets'])): ?>
        <div class="pb-plugin-widgets d-grid gap-3 mb-3" style="grid-template-columns:repeat(auto-fit,minmax(260px,1fr))"><?php pb_fire('home_widgets'); ?></div>
        <?php endif; ?>
        <div class="pb-ct-tabs d-md-none" role="tablist" aria-label="Charts">
            <button type="button" class="active" data-ct="0"><i class="ri-line-chart-line"></i> Trend</button>
            <button type="button" data-ct="1"><i class="ri-donut-chart-line"></i> Mix</button>
            <button type="button" data-ct="2"><i class="ri-bar-chart-horizontal-line"></i> Projects</button>
            <button type="button" data-ct="3"><i class="ri-time-line"></i> Hours</button>
        </div>
        <div class="row pb-ct-wrap">
            <div class="col-xl-8 pb-ct on" data-ct="0">
                <?php ui_chart('homeLeads', 'Leads - last 30 days', [
                    'chart' => ['type' => 'area', 'stacked' => true], 'series' => $chart['series'], 'colors' => $chart['colors'],
                    'xaxis' => ['categories' => $chart['labels'], 'tickAmount' => 10], 'dataLabels' => ['enabled' => false],
                    'stroke' => ['curve' => 'smooth', 'width' => 2], 'legend' => ['position' => 'top'],
                    'fill' => ['type' => 'gradient', 'gradient' => ['opacityFrom' => .45, 'opacityTo' => .05]],
                ], 320); ?>
            </div>
            <div class="col-xl-4 pb-ct" data-ct="1">
                <?php ui_chart('homeMix', 'Result mix - 30 days', [
                    'chart' => ['type' => 'donut'], 'series' => $mixData, 'labels' => $mixLabels, 'colors' => $mixColors,
                    'legend' => ['position' => 'bottom'],
                    'plotOptions' => ['pie' => ['donut' => ['size' => '66%', 'labels' => ['show' => true, 'total' => ['show' => true, 'label' => 'Leads']]]]],
                ], 320); ?>
            </div>
        </div>

        <div class="row pb-ct-wrap">
            <div class="col-xl-6 pb-ct" data-ct="2">
                <?php ui_chart('homeProjects', 'Top projects by completes (30 days)', [
                    'chart' => ['type' => 'bar'], 'series' => [
                        ['name' => 'Completes', 'data' => array_map('intval', array_column($topProjects, 'completes'))],
                        ['name' => 'All leads', 'data' => array_map('intval', array_column($topProjects, 'leads'))]],
                    'xaxis' => ['categories' => array_map(function ($p) { return $p['pname'] ?: $p['pid']; }, $topProjects)],
                    'colors' => ['#0ab39c', '#d4daf4'], 'plotOptions' => ['bar' => ['horizontal' => true, 'borderRadius' => 4, 'barHeight' => '70%']],
                    'dataLabels' => ['enabled' => false], 'legend' => ['position' => 'top'],
                ], 300); ?>
            </div>
            <div class="col-xl-6 pb-ct" data-ct="3">
                <?php ui_chart('homeHours', 'Best hours for traffic (last 7 days)', [
                    'chart' => ['type' => 'bar'], 'series' => [['name' => 'Leads', 'data' => $hours]],
                    'xaxis' => ['categories' => array_map(function ($h) { return date('ga', mktime($h, 0, 0)); }, range(0, 23)), 'tickAmount' => 12],
                    'colors' => ['#6a5ae0'], 'plotOptions' => ['bar' => ['borderRadius' => 3, 'columnWidth' => '60%']], 'dataLabels' => ['enabled' => false],
                    'yaxis' => array_sum($hours) > 0 ? ['min' => 0, 'forceNiceScale' => true, 'decimalsInFloat' => 0] : ['min' => 0, 'max' => 5, 'tickAmount' => 5, 'decimalsInFloat' => 0],
                    'noData' => ['text' => 'No leads in the last 7 days'],
                ], 300); ?>
            </div>
        </div>

        <div class="row">
            <div class="col-xl-7">
                <div class="card">
                    <div class="card-header d-flex align-items-center"><h5 class="card-title mb-0 flex-grow-1">Top vendors <span class="text-muted fw-normal small">· 30 days</span></h5>
                        <?php if (checkPermission('module', 'vendors')): ?><a href="<?= e(app_url('all-vendors')) ?>" class="small fw-semibold">All <i class="ri-arrow-right-s-line"></i></a><?php endif; ?></div>
                    <div class="card-body pb-rank">
                        <?php if (!$topVendors): ?><p class="text-muted mb-0 small">No traffic in the last 30 days.</p><?php endif; ?>
                        <?php foreach ($topVendors as $i => $v): $q = $v['leads'] > 0 ? round($v['completes'] * 100 / $v['leads']) : 0; $tone = $q >= 40 ? 'success' : ($q >= 20 ? 'warning' : 'danger'); ?>
                            <div class="pb-rank-item">
                                <span class="pb-rank-no"><?= $i + 1 ?></span>
                                <div class="pb-rank-main">
                                    <div class="pb-rank-name"><?= e($v['name'] ?: $v['vendor_id']) ?></div>
                                    <div class="pb-rank-bar"><i class="bg-<?= $tone ?>" style="width:<?= $q ?>%"></i></div>
                                </div>
                                <div class="pb-rank-num"><b><?= number_format((int) $v['completes']) ?></b><small><?= number_format((int) $v['leads']) ?> leads</small></div>
                                <span class="badge bg-<?= $tone ?>-subtle text-<?= $tone ?> pb-rank-q"><?= $q ?>%</span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            <div class="col-xl-5">
                <div class="card">
                    <div class="card-header d-flex align-items-center"><h5 class="card-title mb-0 flex-grow-1">Latest respondents</h5><span class="pb-live-dot"></span></div>
                    <div class="card-body pb-feed">
                        <?php if (!$recent): ?><p class="text-muted mb-0 small">No respondents yet. Assign a project to a vendor and share the link.</p><?php endif; ?>
                        <?php $meta = result_meta(); foreach ($recent as $r): $m = $meta[(int) $r['result']] ?? $meta[0]; ?>
                            <div class="pb-feed-item">
                                <div class="min-w-0"><div class="pb-feed-title"><?= e($r['pid']) ?> <span>via <?= e($r['vendor_id']) ?></span></div>
                                    <div class="pb-feed-time" title="<?= e(fmt_datetime($r['created_ts'] ?: $r['created_at'])) ?>"><?= $r['created_ts'] ? e(time_ago($r['created_ts'])) . ' · ' : '' ?><?= e(fmt_datetime($r['created_ts'] ?: $r['created_at'])) ?></div></div>
                                <span class="badge bg-<?= $m[1] ?>-subtle text-<?= $m[1] ?>"><?= e($m[0]) ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <div class="row">
            <?php if ($showPlan): ?>
            <div class="col-xl-5">
                <div class="card pb-plan-card">
                    <div class="card-header d-flex align-items-center">
                        <h5 class="card-title mb-0 flex-grow-1"><i class="ri-vip-crown-2-line text-warning"></i> <?= e(plan_names()[$plan]) ?> plan</h5>
                        <?php if ($daysLeft !== null): ?><span class="badge bg-<?= $daysLeft <= 5 ? 'danger' : 'success' ?>-subtle text-<?= $daysLeft <= 5 ? 'danger' : 'success' ?>"><?= $daysLeft ?> days left</span><?php endif; ?>
                    </div>
                    <div class="card-body">
                        <div class="pb-usage">
                        <?php foreach (['projects' => 'Projects', 'vendors' => 'Vendors', 'partners' => 'Partners', 'leads_month' => 'Leads / month'] as $key => $label):
                            $lim = (int) $limits[$key]; $used = (int) $usage[$key]; $pct = $lim > 0 ? min(100, round($used * 100 / $lim)) : 0; ?>
                            <div class="pb-usage-item">
                                <div class="pb-usage-label"><?= $label ?></div>
                                <div class="pb-usage-val"><?= number_format($used) ?> <small>/ <?= $lim > 0 ? number_format($lim) : '∞' ?></small></div>
                                <div class="pb-rank-bar"><i class="bg-<?= $lim <= 0 ? 'success' : ($pct >= 90 ? 'danger' : ($pct >= 70 ? 'warning' : 'primary')) ?>" style="width:<?= $lim > 0 ? max(3, $pct) : 12 ?>%"></i></div>
                            </div>
                        <?php endforeach; ?>
                        </div>
                        <?php if (pb_licensed()): ?>
                        <?php elseif ($plan !== 'pro'): ?>
                            <a href="<?= e(app_url('billing')) ?>" class="btn btn-primary btn-sm w-100 mt-3 pb-shine"><i class="ri-rocket-line"></i> Upgrade for unlimited</a>
                        <?php else: ?>
                            <a href="<?= e(app_url('billing')) ?>" class="btn btn-soft-primary btn-sm w-100 mt-3">Manage plan & billing</a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <?php if ($shownTypes): ?>
            <div class="<?= $showPlan ? 'col-xl-7' : 'col-12' ?>">
                <div class="card">
                    <div class="card-header"><h5 class="card-title mb-0">Your redirect URLs</h5><div class="small text-muted">Give these to the survey client. Replace xxxx with the respondent id.</div></div>
                    <div class="card-body pb-links">
                        <?php $pbLinkTone = ['success' => 'success', 'quotafull' => 'warning', 'terminate' => 'danger', 'security-terminate' => 'info'];
                        foreach ($shownTypes as $type => $perm): $url = $resultBase . $type . '?uid=xxxx'; ?>
                            <div class="pb-link-row">
                                <span class="badge bg-<?= $pbLinkTone[$type] ?>-subtle text-<?= $pbLinkTone[$type] ?>"><?= e(ucwords(str_replace('-', ' ', $type))) ?></span>
                                <code class="pb-link-url" title="<?= e($url) ?>"><?= e($url) ?></code>
                                <button type="button" class="btn btn-sm btn-soft-primary pb-copy" data-copy="<?= e($url) ?>" title="Copy"><i class="ri-file-copy-line"></i><span class="d-none d-sm-inline"> Copy</span></button>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>
<script>
(function () {
    function setup(root) {
        var tabs = (root || document).querySelector('.pb-ct-tabs');
        if (!tabs || tabs.getAttribute('data-ready')) { return; }
        tabs.setAttribute('data-ready', '1');
        tabs.addEventListener('click', function (ev) {
            var b = ev.target.closest('button[data-ct]');
            if (!b) { return; }
            var n = b.getAttribute('data-ct');
            Array.prototype.forEach.call(tabs.querySelectorAll('button'), function (x) { x.classList.toggle('active', x === b); });
            Array.prototype.forEach.call(document.querySelectorAll('.pb-ct'), function (c) { c.classList.toggle('on', c.getAttribute('data-ct') === n); });
            setTimeout(function () { window.dispatchEvent(new Event('resize')); }, 30);
        });
    }
    setup();
    document.addEventListener('pb:load', function (e) { setup(e.detail && e.detail.root); });
})();
</script>
