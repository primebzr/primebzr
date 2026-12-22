<?php
/*
 * Leads report, shared by the dashboard and the partner panel.
 * Everything runs on the server: paging, search, date range, filters and CSV export,
 * so it stays fast with millions of rows. Columns follow the partner's permissions.
 */
if (!defined('PB_CORE_LOADED')) {
    http_response_code(403);
    exit;
}
require_permission(['module', 'leads']);

$loginId = current_user_id();
$st = list_state(['date' => 'a.id', 'result' => 'a.result', 'project' => 'a.pid', 'vendor' => 'a.vendor_id'], 'date', 'desc', 7);

// Old links used ?ids=A,B,C for a list of Assign IDs: treat them as a search.
if ($st['q'] === '' && isset($_GET['ids'])) {
    $st['q'] = trim(mb_substr((string) $_GET['ids'], 0, 2000));
}
$vendorFilter = input($_GET, 'vendor_id', 50);
$projectFilter = input($_GET, 'pid', 50);
$linkFilter = (int) ($_GET['link_id'] ?? 0);
$resultFilter = isset($_GET['result']) && $_GET['result'] !== '' ? (int) $_GET['result'] : -1;

$where = ['a.login_id = ?'];
$types = 'i';
$params = [$loginId];
list_where_dates($st, 'a.created_ts', $where, $types, $params);

if ($st['q'] !== '') {
    $terms = array_values(array_unique(array_filter(array_map('trim', preg_split('/[\s,;]+/', $st['q'])), 'strlen')));
    $terms = array_slice($terms, 0, 500);
    if (count($terms) > 1) {
        // A pasted list of IDs: exact match on Assign ID or User ID.
        $marks = implode(',', array_fill(0, count($terms), '?'));
        $where[] = "(a.assign_uid IN ($marks) OR a.uid IN ($marks))";
        $types .= str_repeat('s', count($terms) * 2);
        $params = array_merge($params, $terms, $terms);
    } else {
        $like = like_escape($terms[0]) . '%';
        $where[] = '(a.assign_uid = ? OR a.uid LIKE ? OR a.pid = ? OR a.vendor_id = ? OR a.ip = ?)';
        $types .= 'sssss';
        array_push($params, $terms[0], $like, $terms[0], $terms[0], $terms[0]);
    }
}
if ($vendorFilter !== '') {
    $where[] = 'a.vendor_id = ?';
    $types .= 's';
    $params[] = $vendorFilter;
}
if ($projectFilter !== '') {
    $where[] = 'a.pid = ?';
    $types .= 's';
    $params[] = $projectFilter;
}
if ($linkFilter > 0) {
    $where[] = 'a.project_link_id = ?';
    $types .= 'i';
    $params[] = $linkFilter;
}
// A date range with no search: counts are read from the (login_id, created_ts, ...) covering index.
$ix = ($st['fromTs'] && $st['q'] === '' && $projectFilter === '' && $linkFilter <= 0) ? ' FORCE INDEX (idx_assign_owner_cover)' : '';
$resWIdx = count($where);
$resPIdx = strlen($types);
if (isset(result_meta()[$resultFilter])) {
    $where[] = 'a.result = ?';
    $types .= 'i';
    $params[] = $resultFilter;
}
foreach (['a.pid' => partner_allowed_pids(), 'a.vendor_id' => partner_allowed_vendor_ids()] as $col => $allowed) {
    if ($allowed) {
        list_where_in($col, $allowed, $where, $types, $params);
    }
}
$whereSql = implode(' AND ', $where);

// column key => [permission key, label]
$columns = [
    'project_id' => ['project_id', 'Project ID'], 'vendor_id' => ['vendor_id', 'Vendor ID'],
    'vendor_name' => ['vendor_name', 'Vendor name'], 'user_id' => ['user_id', 'User ID'],
    'assign_id' => ['assign_id', 'Assign ID'], 'total_success' => ['total_success', 'Total completes'],
    'total_terminate' => ['total_terminate', 'Total terminates'], 'total_quotafull' => ['total_quotafull', 'Total quota full'],
    'total_security_terminate' => ['total_security_terminate', 'Total security terms'],
    'survey_result' => ['survey_result', 'Result'], 'country_name' => ['country_name', 'Country'],
    'project_url' => ['project_url', 'Survey URL'], 'sender_ip' => ['ip_address', 'Sender IP'],
    'receiver_ip' => ['ip_address', 'Receiver IP'], 'created_at' => ['created_at', 'Started'],
    'updated_at' => ['created_at', 'Finished'],
];
$visible = [];
foreach ($columns as $key => $c) {
    if (checkPermission('lead', $c[0])) {
        $visible[$key] = $c[1];
    }
}
$needTotals = (bool) array_intersect(array_keys($visible), ['total_success', 'total_terminate', 'total_quotafull', 'total_security_terminate']);
$canExport = checkPermission('action', 'export') && plan_allows_export();

$selectSql = 'SELECT a.id, a.vendor_id, a.uid, a.result, a.pid, a.project_link_id, a.ip, a.receiver_ip, a.created_at, a.created_ts, a.updated_ts, a.assign_uid,
               v.name AS vendor_name, s.surveyLink, s.countryName
        FROM assign a
        LEFT JOIN vendors v ON v.vendor_id = a.vendor_id AND v.login_id = a.login_id
        LEFT JOIN surveylinks s ON s.id = a.project_link_id AND s.login_id = a.login_id
        WHERE ' . $whereSql;

/** Result totals per vendor + project, only for the pairs given. */
function leads_pair_totals($loginId, array $pairs)
{
    $out = [];
    if (!$pairs) {
        return $out;
    }
    $cond = [];
    $types = 'i';
    $params = [$loginId];
    foreach (array_slice($pairs, 0, 300) as $p) {
        $cond[] = '(vendor_id = ? AND pid = ?)';
        $types .= 'ss';
        $params[] = $p[0];
        $params[] = $p[1];
    }
    foreach (db_rows('SELECT vendor_id, pid, SUM(result = 1) s, SUM(result = 2) q, SUM(result = 3) t, SUM(result = 4) st FROM assign FORCE INDEX (idx_assign_owner_pid)
        WHERE login_id = ? AND result IN (1, 2, 3, 4) AND (' . implode(' OR ', $cond) . ') GROUP BY vendor_id, pid', $types, $params) as $c) {
        $out[$c['vendor_id'] . '_' . $c['pid']] = $c;
    }
    return $out;
}

/** Plain-text values of one row for the visible columns. */
function leads_row_cells(array $row, array $c)
{
    $res = result_meta()[(int) $row['result']] ?? ['Unknown'];
    return [
        'project_id' => $row['pid'],
        'vendor_id' => $row['vendor_id'],
        'vendor_name' => $row['vendor_name'] ?? '',
        'user_id' => $row['uid'],
        'assign_id' => $row['assign_uid'],
        'total_success' => (int) $c['s'],
        'total_terminate' => (int) $c['t'],
        'total_quotafull' => (int) $c['q'],
        'total_security_terminate' => (int) $c['st'],
        'survey_result' => $res[0],
        'country_name' => $row['countryName'] ?? '',
        'project_url' => clean_text($row['surveyLink'] ?? ''),
        'sender_ip' => $row['ip'],
        'receiver_ip' => $row['receiver_ip'] ?? '',
        'created_at' => fmt_datetime($row['created_ts'] ?: $row['created_at'], true),
        'updated_at' => (int) $row['updated_ts'] > 0 ? fmt_datetime($row['updated_ts'], true) : '',
    ];
}

/* ---------- CSV export: streams every matching row in chunks ---------- */
if (($_GET['export'] ?? '') === 'csv') {
    if (!$canExport) {
        http_response_code(403);
        exit('Export is not available on this plan or for this login.');
    }
    $total = (int) db_value("SELECT COUNT(*) FROM assign a$ix WHERE $whereSql", $types, $params);
    export_guard_stop(export_guard($st, $total, true));
    log_activity('export', 'Leads CSV, ' . $total . ' rows' . ($st['from'] ? ', ' . $st['from'] . ' to ' . ($st['to'] ?: 'today') : ''));
    $out = csv_start('leads-' . ($st['from'] ?: 'all') . '-to-' . ($st['to'] ?: date('Y-m-d')) . '.csv', array_values($visible));
    $lastId = PHP_INT_MAX;
    do {
        $rows = db_rows($selectSql . ' AND a.id < ? ORDER BY a.id DESC LIMIT 2000', $types . 'i', array_merge($params, [$lastId]));
        $pairs = [];
        if ($needTotals) {
            foreach ($rows as $r) {
                $pairs[$r['vendor_id'] . '_' . $r['pid']] = [$r['vendor_id'], $r['pid']];
            }
        }
        $totals = $needTotals ? leads_pair_totals($loginId, array_values($pairs)) : [];
        foreach ($rows as $r) {
            $cells = leads_row_cells($r, $totals[$r['vendor_id'] . '_' . $r['pid']] ?? ['s' => 0, 'q' => 0, 't' => 0, 'st' => 0]);
            csv_row($out, array_map(function ($k) use ($cells) { return $cells[$k]; }, array_keys($visible)));
            $lastId = (int) $r['id'];
        }
        flush();
    } while (count($rows) === 2000);
    fclose($out);
    exit;
}

/* ---------- Page ---------- */
$total = (int) db_value("SELECT COUNT(*) FROM assign a$ix WHERE $whereSql", $types, $params);
$rows = db_rows($selectSql . ' ORDER BY ' . $st['orderSql'] . ($st['sort'] !== 'date' ? ', a.id DESC' : '') . ' LIMIT ? OFFSET ?',
    $types . 'ii', array_merge($params, [$st['per'], $st['offset']]));
$pairs = [];
foreach ($rows as $r) {
    $pairs[$r['vendor_id'] . '_' . $r['pid']] = [$r['vendor_id'], $r['pid']];
}
$totals = $needTotals ? leads_pair_totals($loginId, array_values($pairs)) : [];

// Summary by result: same filters but any result, so the other results never drop to zero when one is picked.
$mw = $where; $mTypes = $types; $mParams = $params;
if (isset(result_meta()[$resultFilter])) {
    array_splice($mw, $resWIdx, 1);
    $mTypes = substr($mTypes, 0, $resPIdx) . substr($mTypes, $resPIdx + 1);
    array_splice($mParams, $resPIdx, 1);
}
$mWhereSql = implode(' AND ', $mw);
$mix = [];
foreach (db_rows("SELECT a.result r, COUNT(*) c FROM assign a$ix WHERE $mWhereSql GROUP BY a.result", $mTypes, $mParams) as $m) {
    $mix[(int) $m['r']] = (int) $m['c'];
}

$badge = function ($code) {
    $m = result_meta()[(int) $code] ?? ['Unknown', 'secondary'];
    return '<span class="badge bg-' . $m[1] . '-subtle text-' . $m[1] . ' pb-result-badge">' . e($m[0]) . '</span>';
};
$resultSelect = '<div class="col-6 col-md-auto"><label class="form-label small text-muted mb-1">Result</label><select name="result" class="form-select"><option value="">All results</option>';
foreach (result_meta() as $code => $m) {
    $resultSelect .= '<option value="' . $code . '"' . ($resultFilter === $code ? ' selected' : '') . '>' . e($m[0]) . '</option>';
}
$resultSelect .= '</select></div>';

// Project / vendor pickers (only what this login may see).
$pAllowed = partner_allowed_pids();
$vAllowed = partner_allowed_vendor_ids();
$pW = 'login_id = ?'; $pT = 'i'; $pP = [$loginId];
if ($pAllowed) { $pW .= ' AND pid IN (' . implode(',', array_fill(0, count($pAllowed), '?')) . ')'; $pT .= str_repeat('s', count($pAllowed)); $pP = array_merge($pP, $pAllowed); }
$projOptions = db_rows("SELECT pid, pname FROM project WHERE $pW ORDER BY id DESC LIMIT 300", $pT, $pP);
$vW = 'login_id = ?'; $vT = 'i'; $vP = [$loginId];
if ($vAllowed) { $vW .= ' AND vendor_id IN (' . implode(',', array_fill(0, count($vAllowed), '?')) . ')'; $vT .= str_repeat('s', count($vAllowed)); $vP = array_merge($vP, $vAllowed); }
$vendOptions = db_rows("SELECT vendor_id, name FROM vendors WHERE $vW ORDER BY name LIMIT 500", $vT, $vP);
$pickProject = '<div class="col-6 col-md-auto"><label class="form-label small text-muted mb-1">Project</label><select name="pid" class="form-select pb-sel-md" data-search' . (checkPermission('module', 'addprojects') ? ' data-add-url="' . e(app_url('add-project')) . '" data-add-label="Add a new project"' : '') . '><option value="">All projects</option>';
$projName = '';
foreach ($projOptions as $o) {
    if ((string) $o['pid'] === $projectFilter) { $projName = (string) $o['pname']; }
    $pickProject .= '<option value="' . e($o['pid']) . '"' . ((string) $o['pid'] === $projectFilter ? ' selected' : '') . '>' . e($o['pid'] . ' · ' . $o['pname']) . '</option>';
}
$pickProject .= '</select></div>';
$pickVendor = '<div class="col-6 col-md-auto"><label class="form-label small text-muted mb-1">Vendor</label><select name="vendor_id" class="form-select pb-sel-md" data-search' . (checkPermission('module', 'addvendors') ? ' data-add-url="' . e(app_url('add-vendor')) . '" data-add-label="Add more vendors"' : '') . '><option value="">All vendors</option>';
$vendName = '';
foreach ($vendOptions as $o) {
    if ((string) $o['vendor_id'] === $vendorFilter) { $vendName = (string) $o['name']; }
    $pickVendor .= '<option value="' . e($o['vendor_id']) . '"' . ((string) $o['vendor_id'] === $vendorFilter ? ' selected' : '') . '>' . e(($o['name'] !== '' ? $o['name'] : $o['vendor_id'])) . '</option>';
}
$pickVendor .= '</select></div>';
if (!checkPermission('lead', 'vendor_name') && !checkPermission('lead', 'vendor_id')) { $pickVendor = ''; }

// Overview numbers for the filtered rows.
$sumAll = array_sum($mix);
$finished = $sumAll - ($mix[0] ?? 0);
$rate = $finished > 0 ? round(($mix[1] ?? 0) * 100 / $finished, 1) : 0;
$showCpi = checkPermission('lead', 'cpi');
$earn = $showCpi ? (float) db_value("SELECT COALESCE(SUM(CAST(s.cpi AS DECIMAL(10,2))), 0) FROM assign a JOIN surveylinks s ON s.id = a.project_link_id WHERE $mWhereSql AND a.result = 1", $mTypes, $mParams) : 0;
$canOpen = checkPermission('action', 'view') || checkPermission('action', 'edit');
$filterIcon = function ($change, $title) {
    return ' <a class="pb-fil" href="' . e(list_url(array_merge($change, ['page' => null]))) . '" title="' . e($title) . '"><i class="ri-filter-3-line"></i></a>';
};

// No dates picked: From / To show the first and last day of the leads on screen (and the export uses them).
if ($st['from'] === '' || $st['to'] === '') {
    list($pbMin, $pbMax) = list_date_span('assign a', 'a.created_ts', $whereSql, $types, $params);
    list_auto_dates($st, $pbMin, $pbMax);
}

// Filters in use, each removable with one tap.
$chips = [];
if ($st['q'] !== '') { $chips[] = ['ri-search-line', '“' . mb_strimwidth($st['q'], 0, 24, '…') . '”', ['q' => null]]; }
if ($projectFilter !== '') { $chips[] = ['ri-folder-chart-line', $projectFilter . ($projName !== '' ? ' · ' . mb_strimwidth($projName, 0, 28, '…') : ''), ['pid' => null]]; }
if ($vendorFilter !== '') { $chips[] = ['ri-store-2-line', $vendName !== '' ? $vendName : $vendorFilter, ['vendor_id' => null]]; }
if ($linkFilter) { $chips[] = ['ri-links-line', 'Survey link #' . $linkFilter, ['link_id' => null]]; }
if (isset(result_meta()[$resultFilter])) { $chips[] = ['ri-checkbox-circle-line', result_meta()[$resultFilter][0], ['result' => null]]; }
if (empty($st['auto']) && empty($st['dflt']) && ($st['from'] || $st['to'])) { $chips[] = ['ri-calendar-line', ($st['from'] ? fmt_date(strtotime($st['from'])) : '…') . ' → ' . ($st['to'] ? fmt_date(strtotime($st['to'])) : 'today'), ['from' => null, 'to' => null]]; }
?>

<div class="page-content pb-leads-page">
    <div class="container-fluid">
        <?php ui_title('Leads', 'Every respondent, with the result. Pick a project, vendor, result or dates - everything updates here.'); ?>

        <div data-pb-region="leads">
        <div class="card pb-ov">
            <div class="card-body">
                <div class="pb-ov-top">
                    <div class="pb-ov-kpi"><span>Total leads</span><b><?= number_format($sumAll) ?></b></div>
                    <div class="pb-ov-kpi"><span>Completion rate</span><b class="text-success"><?= $rate ?>%</b></div>
                    <?php if ($showCpi): ?><div class="pb-ov-kpi"><span>Earnings (est.)</span><b class="text-warning"><?= e(currency_symbol(region_current()['cpi_currency']) . number_format($earn, 2)) ?></b></div><?php endif; ?>
                </div>
                <div class="pb-ov-bar" aria-hidden="true">
                    <?php foreach (result_meta() as $code => $m): $n = $mix[$code] ?? 0; if (!$n) { continue; } ?><i style="width:<?= round($n * 100 / max(1, $sumAll), 2) ?>%;background:<?= e($m[2]) ?>" title="<?= e($m[0]) ?>"></i><?php endforeach; ?>
                </div>
                <div class="pb-ov-mix">
                    <?php foreach (result_meta() as $code => $m): $n = $mix[$code] ?? 0; $on = $resultFilter === $code; ?>
                    <a class="pb-ov-res<?= $on ? ' on' : '' ?>" style="--c:<?= e($m[2]) ?>" href="<?= e(list_url(['result' => $on ? null : $code, 'page' => null])) ?>" title="<?= $on ? 'Show all results' : 'Show only ' . e($m[0]) ?>">
                        <span class="pb-ov-dot"></span><span class="pb-ov-name"><?= e($m[0]) ?></span>
                        <b><?= number_format($n) ?></b><small><?= $sumAll ? round($n * 100 / $sumAll, 1) : 0 ?>%</small>
                    </a>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <div class="card pb-list-card">
            <div class="card-body">
                <?php list_toolbar($st, [
                    'placeholder' => 'Search IDs or IP (paste many IDs at once)', 'short' => 'IDs or IP (paste many)',
                    'filters' => $pickProject . $pickVendor . $resultSelect,
                    'export' => list_url(['export' => 'csv', 'page' => null]),
                    'exportLocked' => !$canExport,
                    'exportGuard' => export_guard($st, $total, true),
                    'total' => $total,
                    'own' => ['result' => true, 'pid' => true, 'vendor_id' => true],
                ]); ?>
                <?php if ($chips): ?>
                <div class="pb-chipbar">
                    <span class="small text-muted me-1">Showing:</span>
                    <?php foreach ($chips as $c): ?><a class="pb-fchip" href="<?= e(list_url(array_merge($c[2], ['page' => null]))) ?>" title="Remove"><i class="<?= $c[0] ?>"></i> <?= e($c[1]) ?> <i class="ri-close-line"></i></a><?php endforeach; ?>
                    <?php if (count($chips) > 1): ?><a class="small fw-semibold ms-1" href="<?= e(strtok((string) ($_SERVER['REQUEST_URI'] ?? ''), '?')) ?>">Clear all</a><?php endif; ?>
                </div>
                <?php endif; ?>
                <?php
                // On screen, related columns are shown together so the table fits without sideways scrolling.
                // (The CSV export keeps every column separate.)
                $groups = [
                    'project' => ['Project', ['project_id', 'country_name'], 'project'],
                    'vendor' => ['Vendor', ['vendor_name', 'vendor_id'], 'vendor'],
                    'ids' => ['Respondent', ['user_id', 'assign_id'], null],
                    'result' => ['Result', ['survey_result'], 'result'],
                    'totals' => ['Vendor totals', ['total_success', 'total_terminate', 'total_quotafull', 'total_security_terminate'], null],
                    'url' => ['Survey URL', ['project_url'], null],
                    'ips' => ['IP in / out', ['sender_ip', 'receiver_ip'], null],
                    'time' => ['Started / finished', ['created_at', 'updated_at'], 'date'],
                ];
                foreach ($groups as $g => $def) {
                    if (!array_intersect($def[1], array_keys($visible))) {
                        unset($groups[$g]);
                    }
                }
                $has = function ($k) use ($visible) { return isset($visible[$k]); };
                $dash = '<span class="text-muted">–</span>';
                ?>
                <div class="pb-table-wrap">
                    <table class="table table-hover align-middle mb-0 pb-table pb-table-cards pb-leads-table">
                        <thead class="table-light">
                            <tr>
                                <th scope="col" class="pb-col-no">#</th>
                                <?php foreach ($groups as $g => $def): ?>
                                    <?= $def[2] ? list_th($def[0], $def[2], $st) : '<th scope="col">' . e($def[0]) . '</th>' ?>
                                <?php endforeach; ?>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if (!$rows): ?>
                            <tr class="pb-empty"><td colspan="<?= count($groups) + 1 ?>" class="text-center text-muted py-5"><i class="ri-inbox-line fs-1 d-block mb-2"></i>No leads match these filters.<?= empty($st['dflt']) ? '' : '<div class="small mt-1">Showing the last 7 days. <a href="' . e(list_url(['all' => 1, 'page' => null])) . '">Show all time</a></div>' ?></td></tr>
                        <?php endif; ?>
                        <?php foreach ($rows as $i => $row):
                            $c = leads_row_cells($row, $totals[$row['vendor_id'] . '_' . $row['pid']] ?? ['s' => 0, 'q' => 0, 't' => 0, 'st' => 0]); ?>
                            <tr>
                                <td class="text-muted pb-col-no"><?= number_format($st['offset'] + $i + 1) ?></td>
                                <?php foreach ($groups as $g => $def): ?>
                                <td data-label="<?= e($def[0]) ?>" class="pb-g-<?= e($g) ?>"><?php
                                    if ($g === 'project') {
                                        echo '<div>';
                                        if ($has('project_id')) {
                                            echo '<span class="text-nowrap">' . ($canOpen ? '<a class="fw-semibold" href="' . e(app_url('edit-project?pid=' . rawurlencode($row['pid']))) . '" title="Open project details">' . e($c['project_id']) . '</a>' : '<span class="fw-semibold">' . e($c['project_id']) . '</span>')
                                                . ($projectFilter === '' ? $filterIcon(['pid' => $row['pid']], 'Show only leads of this project') : '') . '</span>';
                                        }
                                        if ($has('country_name') && $c['country_name'] !== '') {
                                            echo '<div class="small text-muted"><i class="ri-map-pin-line"></i> ' . e($c['country_name']) . '</div>';
                                        }
                                        echo '</div>';
                                    } elseif ($g === 'vendor') {
                                        echo '<div>';
                                        echo $has('vendor_name') ? '<div class="fw-medium">' . ($c['vendor_name'] !== '' ? e($c['vendor_name']) : $dash) . '</div>' : '';
                                        if ($has('vendor_id')) {
                                            $vl = $canOpen && checkPermission('module', 'vendors') ? '<a href="' . e(app_url('edit-vendor?vendor_id=' . rawurlencode($row['vendor_id']))) . '" title="Open vendor details">' . e($c['vendor_id']) . '</a>' : e($c['vendor_id']);
                                            echo '<div class="small text-nowrap">' . $vl . ($vendorFilter === '' ? $filterIcon(['vendor_id' => $row['vendor_id']], 'Show only leads of this vendor') : '') . '</div>';
                                        }
                                        echo '</div>';
                                    } elseif ($g === 'ids') {
                                        echo '<div>';
                                        if ($has('user_id')) { echo '<div class="font-monospace small text-break" title="User ID">' . e($c['user_id']) . '</div>'; }
                                        if ($has('assign_id')) { echo '<div class="font-monospace small text-muted text-break" title="Assign ID">' . e($c['assign_id']) . '</div>'; }
                                        echo '</div>';
                                    } elseif ($g === 'result') {
                                        echo $badge($row['result']);
                                    } elseif ($g === 'totals') {
                                        echo '<div class="pb-chips">';
                                        foreach (['total_success' => ['C', 'success', 'Completes'], 'total_terminate' => ['T', 'danger', 'Terminates'], 'total_quotafull' => ['Q', 'warning', 'Quota full'], 'total_security_terminate' => ['S', 'info', 'Security terms']] as $k => $m) {
                                            if ($has($k)) { echo '<span class="badge bg-' . $m[1] . '-subtle text-' . $m[1] . '" title="' . $m[2] . '">' . $m[0] . ' ' . (int) $c[$k] . '</span>'; }
                                        }
                                        echo '</div>';
                                    } elseif ($g === 'url') {
                                        echo $c['project_url'] !== '' ? '<span class="pb-ellipsis" title="' . e($c['project_url']) . '">' . e($c['project_url']) . '</span>' : $dash;
                                    } elseif ($g === 'ips') {
                                        echo '<div><div class="small">' . ($c['sender_ip'] !== '' ? e($c['sender_ip']) : $dash) . '</div><div class="small text-muted">' . ($c['receiver_ip'] !== '' ? e($c['receiver_ip']) : '–') . '</div></div>';
                                    } elseif ($g === 'time') {
                                        echo '<div><div class="small text-nowrap">' . e($c['created_at']) . '</div>';
                                        if ($has('updated_at')) { echo '<div class="small text-muted text-nowrap">' . ($c['updated_at'] !== '' ? e($c['updated_at']) : 'not finished') . '</div>'; }
                                        echo '</div>';
                                    }
                                ?></td>
                                <?php endforeach; ?>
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
</div>
