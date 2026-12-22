<?php
/* Vendor list, shared by the dashboard and the partner panel. */
if (!defined('PB_CORE_LOADED')) {
    http_response_code(403);
    exit;
}
require_permission(['module', 'vendors']);

$loginId = current_user_id();
$allowedVendors = partner_allowed_vendor_ids();
$st = list_state(['newest' => 'v.id', 'name' => 'v.name', 'leads' => 'leads', 'completes' => 'completes'], 'newest', 'desc', 7);
$w = ['v.status = 1', 'v.login_id = ?'];
$types = 'i';
$params = [$loginId];
if ($allowedVendors) {
    list_where_in('v.vendor_id', $allowedVendors, $w, $types, $params);
}
if ($st['q'] !== '') {
    $like = '%' . like_escape($st['q']) . '%';
    $w[] = '(v.vendor_id = ? OR v.name LIKE ? OR v.email LIKE ?)';
    $types .= 'sss';
    array_push($params, $st['q'], $like, $like);
}
$whereSql = implode(' AND ', $w);
$total = (int) db_value("SELECT COUNT(*) FROM vendors v WHERE $whereSql", $types, $params);
$canExport = checkPermission('action', 'export') && plan_allows_export();

// Lead counts per vendor; the date range (if any) limits which leads are counted.
$aTypes = 'i';
$aParams = [$loginId];
$aw = [];
list_where_dates($st, 'a.created_ts', $aw, $aTypes, $aParams);
$aCond = $aw ? ' AND ' . implode(' AND ', $aw) : '';
$selectSql = "SELECT v.*, COALESCE(c.leads, 0) leads, COALESCE(c.completes, 0) completes, COALESCE(c.terms, 0) terms FROM vendors v
    LEFT JOIN (SELECT a.vendor_id, COUNT(*) leads, SUM(a.result = 1) completes, SUM(a.result IN (3, 4)) terms FROM assign a FORCE INDEX (idx_assign_owner_cover)
               WHERE a.login_id = ?$aCond GROUP BY a.vendor_id) c ON c.vendor_id = v.vendor_id
    WHERE $whereSql";
$allTypes = $aTypes . $types;
$allParams = array_merge($aParams, $params);

if (($_GET['export'] ?? '') === 'csv') {
    if (!$canExport) {
        http_response_code(403);
        exit('Export is not available on this plan or for this login.');
    }
    export_guard_stop(export_guard($st, $total, true, 100000, 100000));
    log_activity('export', 'Vendors CSV, ' . $total . ' vendors');
    $out = csv_start('vendors-' . date('Y-m-d') . '.csv', ['Vendor ID', 'Name', 'Email', 'Leads', 'Completes', 'Terminates', 'Success URL', 'Terminate URL', 'Quota full URL', 'Security terminate URL', 'Created']);
    foreach (db_rows($selectSql . ' ORDER BY v.id DESC', $allTypes, $allParams) as $r) {
        csv_row($out, [$r['vendor_id'], $r['name'], $r['email'], $r['leads'], $r['completes'], $r['terms'], clean_text($r['successUrl']),
            clean_text($r['terminateUrl']), clean_text($r['quotafullUrl']), clean_text($r['securityTerminateUrl'] ?? ''), fmt_datetime($r['created_at'])]);
    }
    fclose($out);
    exit;
}
if ($st['from'] === '' || $st['to'] === '') {
    $sw = array_merge(['a.login_id = ?'], $aw);
    $sTypes = $aTypes;
    $sParams = $aParams;
    if ($allowedVendors) {
        list_where_in('a.vendor_id', $allowedVendors, $sw, $sTypes, $sParams);
    }
    list($pbMin, $pbMax) = list_date_span('assign a', 'a.created_ts', implode(' AND ', $sw), $sTypes, $sParams);
    list_auto_dates($st, $pbMin, $pbMax);
}
$vendors = db_rows($selectSql . ' ORDER BY ' . $st['orderSql'] . ', v.id DESC LIMIT ? OFFSET ?', $allTypes . 'ii', array_merge($allParams, [$st['per'], $st['offset']]));

$columns = [
    ['lead', 'vendor_id', 'Vendor ID'], ['lead', 'vendor_name', 'Vendor name'], ['lead', 'mail', 'Email'],
    ['redirect', 'success_url', 'Success URL'], ['redirect', 'terminate_url', 'Terminate URL'],
    ['redirect', 'quotafull_url', 'Quotafull URL'], ['redirect', 'security_terminate_url', 'Security Terminate URL'],
    ['lead', 'created_at', 'Created'],
];
$visible = [];
foreach ($columns as $c) {
    if (checkPermission($c[0], $c[1])) {
        $visible[$c[1]] = $c[2];
    }
}
// The four redirect URLs are shown together in one column, so the table fits the screen.
$urlKeys = ['success_url' => 'Complete', 'terminate_url' => 'Terminate', 'quotafull_url' => 'Quota full', 'security_terminate_url' => 'Security'];
$shown = [];
foreach ($visible as $k => $label) {
    if (isset($urlKeys[$k])) {
        $shown['redirects'] = 'Redirect URLs';
    } else {
        $shown[$k] = $label;
    }
}
$canEdit = checkPermission('action', 'view') || checkPermission('action', 'edit');
$canDelete = checkPermission('action', 'delete');
$canLeads = checkPermission('module', 'leads');
?>
<div class="page-content">
    <div class="container-fluid">
        <?php ui_title('Vendors', 'Panels and suppliers that send you respondents, with their lead quality.', checkPermission('module', 'addvendors') ? '<a href="' . e(app_url('add-vendor')) . '" class="btn btn-success"><i class="ri-add-line"></i> Add vendor</a>' : ''); ?>

        <div class="row" data-pb-region="vendors">
            <div class="col-xl-12">
                <div class="card pb-list-card">
                    <div class="card-body">
                        <?php list_toolbar($st, ['placeholder' => 'Vendor ID, name or email', 'short' => 'Vendor ID, name, email', 'export' => list_url(['export' => 'csv', 'page' => null]), 'exportLocked' => !$canExport, 'total' => $total, 'exportGuard' => export_guard($st, $total, true, 100000, 100000)]); ?>
                        <p class="small text-muted mb-2"><i class="ri-information-line"></i> Lead counts follow the date range above<?= empty($st['auto']) ? (empty($st['dflt']) ? '' : ' (last 7 days)') : ' (all time)' ?>.</p>
                        <div class="pb-table-wrap">
                            <table class="table table-hover align-middle mb-0 pb-table pb-table-cards">
                                <thead class="table-light">
                                    <tr>
                                        <th scope="col">#</th>
                                        <?php foreach ($shown as $key => $label): ?><?= $key === 'vendor_name' ? list_th($label, 'name', $st) : ($key === 'created_at' ? list_th($label, 'newest', $st) : '<th scope="col">' . e($label) . '</th>') ?><?php endforeach; ?>
                                        <?= list_th('Leads', 'leads', $st, 'text-end') ?><?= list_th('Completes', 'completes', $st, 'text-end') ?><th scope="col" class="text-end">Quality</th>
                                        <?php if ($canEdit || $canDelete): ?><th scope="col"></th><?php endif; ?>
                                    </tr>
                                </thead>
                                <tbody>
                                <?php if (!$vendors): ?><tr><td colspan="20" class="text-center text-muted py-5"><i class="ri-team-line fs-1 d-block mb-2"></i>No vendors match these filters.<?= empty($st['dflt']) ? '' : '<div class="small mt-1">Showing the last 7 days. <a href="' . e(list_url(['all' => 1, 'page' => null])) . '">Show all time</a></div>' ?></td></tr><?php endif; ?>
                                <?php foreach ($vendors as $i => $row):
                                    $vid = rawurlencode($row['vendor_id']);
                                    $cells = [
                                        'vendor_id' => $canLeads
                                            ? '<a href="' . e(app_url('vendor-reports?vendor_id=' . $vid)) . '">' . e($row['vendor_id']) . '</a>'
                                            : e($row['vendor_id']),
                                        'vendor_name' => e($row['name']),
                                        'mail' => e($row['email']),
                                        'success_url' => e(clean_text($row['successUrl'])),
                                        'terminate_url' => e(clean_text($row['terminateUrl'])),
                                        'quotafull_url' => e(clean_text($row['quotafullUrl'])),
                                        'security_terminate_url' => e(clean_text($row['securityTerminateUrl'] ?? '')),
                                        'created_at' => fmt_datetime_html($row['created_at']),
                                    ];
                                ?>
                                    <tr>
                                        <td class="text-muted pb-col-no"><?= number_format($st['offset'] + $i + 1) ?></td>
                                        <?php foreach ($shown as $key => $label): ?><td data-label="<?= e($label) ?>"><?php
                                            if ($key === 'redirects') {
                                                echo '<div class="pb-chips pb-chips-2">';
                                                foreach ($urlKeys as $uk => $ul) {
                                                    if (isset($visible[$uk])) {
                                                        $url = html_entity_decode($cells[$uk], ENT_QUOTES, 'UTF-8');
                                                        echo $url === '' ? '<span class="badge bg-light text-muted">' . e($ul) . ': none</span>'
                                                            : '<button type="button" class="badge bg-primary-subtle text-primary border-0 pb-copy" data-copy="' . e($url) . '" title="' . e($url) . ' (click to copy)"><i class="ri-file-copy-line"></i> ' . e($ul) . '</button>';
                                                    }
                                                }
                                                echo '</div>';
                                            } else {
                                                echo $cells[$key];
                                            }
                                        ?></td><?php endforeach; ?>
                                        <?php $fin = (int) $row['completes'] + (int) $row['terms']; $q = $fin ? round($row['completes'] * 100 / $fin) : null; ?>
                                        <td class="text-end" data-label="Leads"><?= number_format($row['leads']) ?></td><td class="text-end fw-semibold text-success" data-label="Completes"><?= number_format($row['completes']) ?></td>
                                        <td class="text-end" data-label="Quality"><?php if ($q === null): ?><span class="text-muted">–</span><?php else: ?><span class="badge bg-<?= $q >= 50 ? 'success' : ($q >= 30 ? 'warning' : 'danger') ?>-subtle text-<?= $q >= 50 ? 'success' : ($q >= 30 ? 'warning' : 'danger') ?>" title="<?= $q ?>% of finished leads were completes"><?= $q ?>%</span><?php endif; ?></td>
                                        <?php if ($canEdit || $canDelete): ?>
                                        <td>
                                            <div class="d-flex gap-1">
                                                <?php if ($canEdit): ?>
                                                <a href="<?= e(app_url('edit-vendor?vendor_id=' . $vid)) ?>" class="btn btn-success"><iconify-icon icon="lucide:edit" width="1.2em" height="1.2em" style="color: white"></iconify-icon></a>
                                                <?php endif; ?>
                                                <?php if ($canDelete): ?>
                                                <form method="post" action="<?= e(app_url('function/vendorfunction.php')) ?>">
                                                    <input type="hidden" name="vendor_id" value="<?= e($row['vendor_id']) ?>">
                                                    <button class="btn btn-danger" type="submit" name="deletevendor" value="1" onclick="return confirm('Are you sure you want to delete?')">
                                                        <iconify-icon icon="material-symbols-light:delete-sharp" width="1.2em" height="1.2em" style="color: white"></iconify-icon>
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
