<?php
/* Project list, shared by the dashboard and the partner panel (columns follow partner permissions). */
if (!defined('PB_CORE_LOADED')) {
    http_response_code(403);
    exit;
}
require_permission(['module', 'projects']);

$loginId = current_user_id();
$allowedPids = partner_allowed_pids();
$allowedVendors = partner_allowed_vendor_ids();

$types = 'i';
$params = [$loginId];
$assignJoin = 'LEFT JOIN assign a ON a.project_link_id = sl.id AND a.login_id = ?';
$types .= 'i';
$params[] = $loginId;
if ($allowedVendors) {
    $assignJoin .= ' AND a.vendor_id IN (' . implode(',', array_fill(0, count($allowedVendors), '?')) . ')';
    $types .= str_repeat('s', count($allowedVendors));
    $params = array_merge($params, $allowedVendors);
}
$where = 'WHERE p.login_id = ?';
$types .= 'i';
$params[] = $loginId;
if ($allowedPids) {
    $where .= ' AND p.pid IN (' . implode(',', array_fill(0, count($allowedPids), '?')) . ') AND sl.id IS NOT NULL';
    $types .= str_repeat('s', count($allowedPids));
    $params = array_merge($params, $allowedPids);
} elseif ($allowedVendors) {
    // Only projects that were assigned to one of the allowed vendors.
    $where .= ' AND EXISTS (SELECT 1 FROM assign a2 WHERE a2.project_link_id = sl.id AND a2.login_id = ? AND a2.vendor_id IN ('
        . implode(',', array_fill(0, count($allowedVendors), '?')) . '))';
    $types .= 'i' . str_repeat('s', count($allowedVendors));
    $params = array_merge($params, [$loginId], $allowedVendors);
}

/* ---- Step 1: which projects match (search, status, date) – one page of project ids ---- */
$st = list_state(['newest' => 'p.id', 'name' => 'p.pname', 'client' => 'p.cname', 'status' => 'p.status'], 'newest', 'desc', 7);
$statusFilter = in_array($_GET['status'] ?? '', ['live', 'paused', 'closed'], true) ? $_GET['status'] : '';
$pw = ['p.login_id = ?'];
$pTypes = 'i';
$pParams = [$loginId];
list_where_dates($st, 'p.created_ts', $pw, $pTypes, $pParams);
if ($st['q'] !== '') {
    $like = '%' . like_escape($st['q']) . '%';
    $pw[] = '(p.pid = ? OR p.pname LIKE ? OR p.cname LIKE ?)';
    $pTypes .= 'sss';
    array_push($pParams, $st['q'], $like, $like);
}
$statusWIdx = count($pw);
$statusPIdx = strlen($pTypes);
if ($statusFilter !== '') {
    $pw[] = "COALESCE(NULLIF(p.status, ''), 'live') = ?";
    $pTypes .= 's';
    $pParams[] = $statusFilter;
}
if ($allowedPids) {
    list_where_in('p.pid', $allowedPids, $pw, $pTypes, $pParams);
} elseif ($allowedVendors) {
    $pw[] = 'EXISTS (SELECT 1 FROM assign a2 WHERE a2.pid = p.pid AND a2.login_id = ? AND a2.vendor_id IN ('
        . implode(',', array_fill(0, count($allowedVendors), '?')) . '))';
    $pTypes .= 'i' . str_repeat('s', count($allowedVendors));
    $pParams = array_merge($pParams, [$loginId], $allowedVendors);
}
$pWhere = implode(' AND ', $pw);
// Counts per status for the tabs (same filters, any status).
$cw = $pw; $cTypes = $pTypes; $cParams = $pParams;
if ($statusFilter !== '') {
    array_splice($cw, $statusWIdx, 1);
    $cTypes = substr($cTypes, 0, $statusPIdx) . substr($cTypes, $statusPIdx + 1);
    array_splice($cParams, $statusPIdx, 1);
}
$statusCounts = ['' => 0, 'live' => 0, 'paused' => 0, 'closed' => 0];
foreach (db_rows("SELECT COALESCE(NULLIF(p.status, ''), 'live') s, COUNT(*) c FROM project p WHERE " . implode(' AND ', $cw) . ' GROUP BY s', $cTypes, $cParams) as $r) {
    if (isset($statusCounts[$r['s']])) { $statusCounts[$r['s']] = (int) $r['c']; }
    $statusCounts[''] += (int) $r['c'];
}
$total = (int) db_value("SELECT COUNT(*) FROM project p WHERE $pWhere", $pTypes, $pParams);
$canExport = checkPermission('action', 'export') && plan_allows_export();
if ($st['from'] === '' || $st['to'] === '') {
    list($pbMin, $pbMax) = list_date_span('project p', 'p.created_ts', $pWhere, $pTypes, $pParams);
    list_auto_dates($st, $pbMin, $pbMax);
}

/* ---- Step 2: survey links + result counts for the given project ids ---- */
$detailRows = function (array $ids) use ($types, $params, $where, $assignJoin, $conn, $st) {
    if (!$ids) {
        return [];
    }
    $sql = "SELECT p.id, p.pid, p.pname, p.cname, p.editor1, p.created_at, p.created_ts, p.status,
           sl.id AS survey_link_id, sl.cpi, sl.target, sl.quotas, sl.countryName,
           COALESCE(SUM(a.result = 1), 0) AS success_count,
           COALESCE(SUM(a.result = 2), 0) AS quotafull_count,
           COALESCE(SUM(a.result = 3), 0) AS terminate_count,
           COALESCE(SUM(a.result = 4), 0) AS security_terminate_count
    FROM project p
    LEFT JOIN surveylinks sl ON sl.pid = p.pid AND sl.login_id = ?
    $assignJoin
    $where AND p.id IN (" . implode(',', array_map('intval', $ids)) . ")
    GROUP BY p.id, p.pid, p.pname, p.cname, p.editor1, p.created_at, p.created_ts, p.status, sl.id, sl.cpi, sl.target, sl.quotas, sl.countryName
    ORDER BY FIELD(p.id, " . implode(',', array_map('intval', $ids)) . "), sl.id";
    return db_rows($sql, $types, $params);
};

$columns = [
    'project_id' => 'Project ID', 'project_name' => 'Project name', 'cpi' => 'CPI', 'client_name' => 'Client',
    'target' => 'Target', 'optimistic_quotas' => 'Quota', 'country_name' => 'Country',
    'total_success' => 'Completes', 'total_terminate' => 'Terminates', 'total_security_terminate' => 'Security terms',
    'total_quotafull' => 'Quota full', 'description' => 'Description', 'created_at' => 'Created',
];
$visible = [];
foreach ($columns as $key => $label) {
    if (checkPermission('lead', $key)) {
        $visible[$key] = $label;
    }
}

/* ---- CSV export of every matching project ---- */
if (($_GET['export'] ?? '') === 'csv') {
    if (!$canExport) {
        http_response_code(403);
        exit('Export is not available on this plan or for this login.');
    }
    export_guard_stop(export_guard($st, $total, true, 100000, 100000));
    log_activity('export', 'Projects CSV, ' . $total . ' projects');
    $out = csv_start('projects-' . date('Y-m-d') . '.csv', array_merge(['Status'], array_values($visible), ['Survey link ID']));
    $lastId = PHP_INT_MAX;
    do {
        $ids = array_map('intval', array_column(db_rows("SELECT p.id FROM project p WHERE $pWhere AND p.id < ? ORDER BY p.id DESC LIMIT 500", $pTypes . 'i', array_merge($pParams, [$lastId])), 'id'));
        foreach ($detailRows($ids) as $r) {
            $plain = trim(preg_replace('/\s+/', ' ', strip_tags(htmlspecialchars_decode((string) $r['editor1']))));
            $vals = ['project_id' => $r['pid'], 'project_name' => $r['pname'], 'cpi' => $r['cpi'], 'client_name' => $r['cname'],
                'target' => $r['target'], 'optimistic_quotas' => $r['quotas'], 'country_name' => $r['countryName'],
                'total_success' => $r['success_count'], 'total_terminate' => $r['terminate_count'],
                'total_security_terminate' => $r['security_terminate_count'], 'total_quotafull' => $r['quotafull_count'],
                'description' => $plain, 'created_at' => fmt_datetime($r['created_ts'] ?: $r['created_at'])];
            csv_row($out, array_merge([$r['status'] ?: 'live'], array_map(function ($k) use ($vals) { return $vals[$k]; }, array_keys($visible)), [$r['survey_link_id']]));
        }
        $lastId = $ids ? min($ids) : 0;
        flush();
    } while (count($ids) === 500);
    fclose($out);
    exit;
}

$pageIds = array_map('intval', array_column(db_rows("SELECT p.id FROM project p WHERE $pWhere ORDER BY {$st['orderSql']}, p.id DESC LIMIT ? OFFSET ?",
    $pTypes . 'ii', array_merge($pParams, [$st['per'], $st['offset']])), 'id'));
$rows = $detailRows($pageIds);
$canAssign = checkPermission('action', 'assign');
$canEdit = checkPermission('action', 'view') || checkPermission('action', 'edit');
$canDelete = checkPermission('action', 'delete');

/* Columns are grouped so the table fits a laptop screen: Project (name, ID, client, brief), Setup, Results, Created. */
$pbHas = function ($k) use ($visible) { return isset($visible[$k]); };
$pbAny = function (array $keys) use ($pbHas) { foreach ($keys as $k) { if ($pbHas($k)) { return true; } } return false; };
$pbGroups = [
    'project' => ['label' => 'Project', 'sort' => $pbHas('project_name') ? 'name' : '', 'class' => 'pb-col-project', 'show' => $pbAny(['project_id', 'project_name', 'client_name', 'description'])],
    'setup' => ['label' => 'Setup', 'sort' => '', 'class' => 'pb-col-setup', 'show' => $pbAny(['cpi', 'target', 'optimistic_quotas', 'country_name'])],
    'results' => ['label' => 'Results', 'sort' => '', 'class' => 'pb-col-results', 'show' => $pbAny(['total_success', 'total_terminate', 'total_quotafull', 'total_security_terminate'])],
    'created' => ['label' => 'Created', 'sort' => $pbHas('created_at') ? 'newest' : '', 'class' => 'text-nowrap pb-col-created', 'show' => $pbHas('created_at')],
];
$pbCell = function ($g, array $row, array $cells) use ($pbHas) {
    $out = '';
    if ($g === 'project') {
        if ($pbHas('project_name')) { $out .= '<div class="fw-semibold">' . $cells['project_name'] . '</div>'; }
        $meta = [];
        if ($pbHas('project_id')) { $meta[] = '<span class="font-monospace" title="Project ID">' . $cells['project_id'] . '</span>'; }
        if ($pbHas('client_name') && $cells['client_name'] !== '') { $meta[] = '<span title="Client">' . $cells['client_name'] . '</span>'; }
        if ($meta) { $out .= '<div class="small text-muted">' . implode(' · ', $meta) . '</div>'; }
        if ($pbHas('description') && $cells['description'] !== '') { $out .= '<div>' . $cells['description'] . '</div>'; }
    } elseif ($g === 'setup') {
        $out .= '<div class="pb-kv">';
        foreach (['cpi' => 'CPI', 'target' => 'Target', 'optimistic_quotas' => 'Quota'] as $k => $l) {
            if ($pbHas($k)) { $out .= '<span><small>' . $l . '</small> <b>' . $cells[$k] . '</b></span>'; }
        }
        $out .= '</div>';
        if ($pbHas('country_name') && $cells['country_name'] !== '') { $out .= '<div class="small text-muted"><i class="ri-map-pin-line"></i> ' . $cells['country_name'] . '</div>'; }
    } elseif ($g === 'results') {
        $out .= '<div class="pb-chips">';
        foreach (['total_success' => ['C', 'success', 'Completes'], 'total_terminate' => ['T', 'danger', 'Terminates'], 'total_quotafull' => ['Q', 'warning', 'Quota full'], 'total_security_terminate' => ['S', 'info', 'Security terms']] as $k => $m) {
            if ($pbHas($k)) { $out .= '<span class="badge bg-' . $m[1] . '-subtle text-' . $m[1] . '" title="' . $m[2] . '">' . $m[0] . ' ' . number_format($cells[$k]) . '</span>'; }
        }
        $out .= '</div>';
        $tgt = (int) ($row['target'] ?? 0);
        if ($pbHas('total_success') && $pbHas('target') && $tgt > 0) {
            $done = (int) $row['success_count'];
            $pct = min(100, round($done * 100 / $tgt));
            $out .= '<div class="pb-goal" title="Completes against target"><div class="pb-rank-bar"><i class="bg-' . ($pct >= 100 ? 'success' : 'primary') . '" style="width:' . max(2, $pct) . '%"></i></div>'
                . '<small>' . number_format($done) . ' / ' . number_format($tgt) . ($pct >= 100 ? ' <i class="ri-check-double-line text-success"></i>' : '') . '</small></div>';
        }
    } elseif ($g === 'created') {
        $out .= $cells['created_at'];
    }
    return '<div class="pb-cell">' . $out . '</div>';
};
?>
<div class="page-content">
    <div class="container-fluid">
        <?php ui_title('Projects', 'All your surveys with live counts. Change status, assign vendors and export.', checkPermission('module', 'addprojects') ? '<a href="' . e(app_url('add-project')) . '" class="btn btn-success"><i class="ri-add-line"></i> Add project</a>' : ''); ?>

        <div data-pb-region="projects">
        <div class="pb-stabs" role="tablist">
            <?php foreach (['' => ['All', 'ri-apps-line'], 'live' => ['Live', 'ri-play-circle-line'], 'paused' => ['Paused', 'ri-pause-circle-line'], 'closed' => ['Closed', 'ri-stop-circle-line']] as $sv => $sl): ?>
                <a href="<?= e(list_url(['status' => $sv === '' ? null : $sv, 'page' => null])) ?>" class="pb-stab pb-stab-<?= $sv === '' ? 'all' : $sv ?><?= $statusFilter === $sv ? ' on' : '' ?>" role="tab" aria-selected="<?= $statusFilter === $sv ? 'true' : 'false' ?>">
                    <i class="<?= $sl[1] ?>"></i> <?= $sl[0] ?> <b><?= number_format($statusCounts[$sv]) ?></b></a>
            <?php endforeach; ?>
        </div>
        <div class="row">
            <div class="col-xl-12">
                <div class="card pb-list-card">
                    <div class="card-body">
                        <?php list_toolbar($st, ['placeholder' => 'Project ID, project name or client', 'short' => 'Project ID, name, client', 'filters' => '', 'resetKeep' => $statusFilter !== '' ? ['status' => $statusFilter] : null,
                            'export' => list_url(['export' => 'csv', 'page' => null]), 'exportLocked' => !$canExport, 'total' => $total, 'exportGuard' => export_guard($st, $total, true, 100000, 100000)]); ?>
                        <div class="pb-table-wrap">
                            <table class="table table-hover align-middle mb-0 pb-table pb-table-cards pb-proj-table">
                                <thead class="table-light">
                                    <tr>
                                        <th scope="col">#</th>
                                        <?= list_th('Status', 'status', $st) ?>
                                        <?php foreach ($pbGroups as $g => $gm): if (!$gm['show']) { continue; } ?><?= $gm['sort'] ? list_th($gm['label'], $gm['sort'], $st, $gm['class']) : '<th scope="col" class="' . $gm['class'] . '">' . e($gm['label']) . '</th>' ?><?php endforeach; ?>
                                        <?php if ($canAssign): ?><th scope="col">Assign</th><?php endif; ?>
                                        <?php if ($canEdit || $canDelete): ?><th scope="col"></th><?php endif; ?>
                                    </tr>
                                </thead>
                                <tbody>
                                <?php if (!$rows): ?><tr><td colspan="20" class="text-center text-muted py-5"><i class="ri-folder-open-line fs-1 d-block mb-2"></i>No projects match these filters.<?= empty($st['dflt']) ? '' : '<div class="small mt-1">Showing the last 7 days. <a href="' . e(list_url(['all' => 1, 'page' => null])) . '">Show all time</a></div>' ?></td></tr><?php endif; ?>
                                <?php $pbNo = []; foreach ($rows as $i => $row): if (!isset($pbNo[$row['id']])) { $pbNo[$row['id']] = $st['offset'] + count($pbNo) + 1; }
                                    $pidUrl = rawurlencode($row['pid']);
                                    $cells = [
                                        'project_id' => e($row['pid']),
                                        'project_name' => e($row['pname']),
                                        'cpi' => e($row['cpi'] ?? '—'),
                                        'client_name' => e($row['cname']),
                                        'target' => e($row['target'] ?? 0),
                                        'optimistic_quotas' => e($row['quotas'] ?? 0),
                                        'country_name' => e($row['countryName'] ?? ''),
                                        'total_success' => (int) $row['success_count'],
                                        'total_terminate' => (int) $row['terminate_count'],
                                        'total_security_terminate' => (int) $row['security_terminate_count'],
                                        'total_quotafull' => (int) $row['quotafull_count'],
                                        'created_at' => fmt_datetime_html($row['created_ts'] ?: $row['created_at']),
                                    ];
                                    if (isset($visible['description'])) {
                                        $fullHtml = sanitize_html(htmlspecialchars_decode((string) $row['editor1']));
                                        $plain = trim(preg_replace('/\s+/', ' ', strip_tags($fullHtml)));
                                        $words = $plain === '' ? [] : explode(' ', $plain);
                                        // Long descriptions open in a popup, so the table never jumps.
                                        $cells['description'] = $plain === '' ? ''
                                            : '<button type="button" class="btn btn-link btn-sm p-0 pb-desc-open" data-title="' . e($row['pname']) . '" title="' . e(implode(' ', array_slice($words, 0, 20))) . '"><i class="ri-file-text-line"></i> Brief</button><template>' . $fullHtml . '</template>';
                                    }
                                ?>
                                    <tr>
                                        <td class="text-muted pb-col-no"><?= number_format($pbNo[$row['id']]) ?></td>
                                        <td class="pb-a-status">
                                            <?php $pst = $row['status'] ?: 'live'; $stColor = ['live' => 'success', 'paused' => 'warning', 'closed' => 'secondary', 'pending' => 'info'][$pst] ?? 'secondary'; ?>
                                            <?php if ($pst !== 'pending' && $canEdit && checkPermission('action', 'edit')): ?>
                                            <form method="post" action="<?= e(app_url('function/projectfunction.php')) ?>" class="pb-status-form">
                                                <input type="hidden" name="pid" value="<?= e($row['pid']) ?>"><input type="hidden" name="setProjectStatus" value="1">
                                                <select name="status" class="form-select form-select-sm border-<?= $stColor ?> text-<?= $stColor ?> fw-semibold" onchange="this.form.requestSubmit ? this.form.requestSubmit() : this.form.submit()" style="min-width:96px">
                                                    <?php foreach (['live' => 'Live', 'paused' => 'Paused', 'closed' => 'Closed'] as $sv => $sl): ?><option value="<?= $sv ?>" <?= $pst === $sv ? 'selected' : '' ?>><?= $sl ?></option><?php endforeach; ?>
                                                </select>
                                            </form>
                                            <?php else: ?><span class="badge bg-<?= $stColor ?>"><?= e($pst === 'pending' ? 'Awaiting approval' : ucfirst($pst)) ?></span><?php endif; ?>
                                        </td>
                                        <?php foreach ($pbGroups as $g => $gm): if (!$gm['show']) { continue; } ?><td data-label="<?= e($gm['label']) ?>" class="<?= $gm['class'] ?>"><?= $pbCell($g, $row, $cells) ?></td><?php endforeach; ?>
                                        <?php if ($canAssign): ?>
                                        <td class="pb-a-assign">
                                            <a href="<?= e(app_url('assign-project?pid=' . $pidUrl)) ?>" class="btn btn-primary">
                                                <iconify-icon icon="clarity:assign-user-solid" width="1.2em" style="color:white"></iconify-icon>
                                            </a>
                                        </td>
                                        <?php endif; ?>
                                        <?php if ($canEdit || $canDelete): ?>
                                        <td class="pb-a-actions">
                                            <div class="d-flex gap-1">
                                                <?php if ($canEdit): ?>
                                                <a href="<?= e(app_url('edit-project?pid=' . $pidUrl)) ?>" class="btn btn-success">
                                                    <iconify-icon icon="lucide:edit" width="1.2em" style="color:white"></iconify-icon>
                                                </a>
                                                <?php endif; ?>
                                                <?php if ($canDelete): ?>
                                                <form method="post" action="<?= e(app_url('function/projectfunction.php')) ?>">
                                                    <input type="hidden" name="pid" value="<?= e($row['pid']) ?>">
                                                    <button class="btn btn-danger" type="submit" name="deleteProject" value="1"
                                                        onclick="return confirm('Are you sure you want to delete this project and all its survey links?')">
                                                        <iconify-icon icon="material-symbols-light:delete-sharp" width="1.2em" style="color:white"></iconify-icon>
                                                    </button>
                                                </form>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                        <?php endif; ?>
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
    </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {
    $(document).on('click', '.pb-desc-open', function () {
        var html = this.nextElementSibling ? this.nextElementSibling.innerHTML : '';
        Swal.fire({ title: this.getAttribute('data-title'), html: '<div class="text-start" style="max-height:60vh;overflow:auto">' + html + '</div>', width: 700, confirmButtonText: 'Close' });
    });
});
</script>
