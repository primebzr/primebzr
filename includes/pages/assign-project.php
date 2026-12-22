<?php
/* Assign a project's survey links to vendors; shared by the dashboard and the partner panel. */
if (!defined('PB_CORE_LOADED')) {
    http_response_code(403);
    exit;
}
require_permission(['action', 'assign']);

$loginId = current_user_id();
$pid = input($_GET, 'pid', 50);

$links = [];
if ($pid !== '' && can_access_pid($pid)) {
    $stmt = $conn->prepare('SELECT id, countryName, surveyLink FROM surveylinks WHERE pid = ? AND login_id = ? ORDER BY id');
    $stmt->bind_param('si', $pid, $loginId);
    $stmt->execute();
    $links = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
}
if (!$links) {
    flash('error', 'This project has no survey links (or you have no access to it).');
    safe_redirect(app_url('all-projects'));
}

$stmt = $conn->prepare('SELECT vendor_id, name FROM vendors WHERE status = 1 AND login_id = ? ORDER BY name');
$stmt->bind_param('i', $loginId);
$stmt->execute();
$vendors = array_values(array_filter($stmt->get_result()->fetch_all(MYSQLI_ASSOC), function ($v) {
    return can_access_vendor($v['vendor_id']);
}));
$stmt->close();
$vendorNames = array_column($vendors, 'name', 'vendor_id');
$linkById = array_column($links, null, 'id');

$stmt = $conn->prepare('SELECT * FROM redirecturl WHERE pid = ? AND login_id = ? ORDER BY id DESC');
$stmt->bind_param('si', $pid, $loginId);
$stmt->execute();
$assigned = array_values(array_filter($stmt->get_result()->fetch_all(MYSQLI_ASSOC), function ($r) {
    return can_access_vendor($r['vendor_id']);
}));
$stmt->close();

$urlInputs = [
    'success_url' => ['successUrl', 'Success URL'], 'terminate_url' => ['terminateUrl', 'Terminate URL'],
    'quotafull_url' => ['quotafullUrl', 'Quotafull URL'], 'security_terminate_url' => ['securityTerminateUrl', 'Security Terminate URL'],
];
$columns = [
    'vendor_id' => 'Vendor ID', 'cpi' => 'CPI', 'vendor_name' => 'Vendor name', 'country_name' => 'Country',
    'project_url' => 'Survey link', 'created_at' => 'Assigned',
];
$visible = [];
foreach ($columns as $key => $label) {
    if (checkPermission('lead', $key)) {
        $visible[$key] = $label;
    }
}
$canShare = checkPermission('action', 'share');
$canDelete = checkPermission('action', 'delete');
$canLeads = checkPermission('module', 'leads');
$handler = app_url('function/assignProjectfunction.php');
?>
<div class="page-content">
    <div class="container-fluid">
        <div class="row">
            <div class="col-12">
                <div class="page-title-box d-sm-flex align-items-center justify-content-between">
                    <h4 class="mb-sm-0">Assign Project</h4>
                    <div class="page-title-right">
                        <ol class="breadcrumb m-0">
                            <li class="breadcrumb-item"><a href="<?= e(app_url('')) ?>">Dashboard</a></li>
                            <li class="breadcrumb-item active">Assign Project</li>
                        </ol>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-xl-12">
                <div class="card">
                    <div class="card-body">
                        <div class="table-responsive">
                            <form method="post" action="<?= e($handler) ?>">
                                <input type="hidden" name="pid" value="<?= e($pid) ?>">
                                <table class="table table-bordered pb-form-grid table-nowrap align-middle mb-0">
                                    <thead>
                                        <tr><th scope="col" colspan="5">Project ID : <?= e($pid) ?></th></tr>
                                    </thead>
                                    <tbody>
                                        <tr>
                                            <td colspan="2">
                                                <label class="form-label mb-1">Vendor</label><select name="vendor_id" required class="form-select" data-search<?php if (checkPermission('module', 'addvendors')): ?> data-add-url="<?= e(app_url('add-vendor')) ?>" data-add-label="Add more vendors"<?php endif; ?>>
                                                    <option value="">Select Vendor</option>
                                                    <?php foreach ($vendors as $v): ?>
                                                        <option value="<?= e($v['vendor_id']) ?>" class="fs-5"><?= e(checkPermission('lead', 'vendor_name') ? $v['name'] : $v['vendor_id']) ?></option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </td>
                                            <td colspan="2">
                                                <label class="form-label mb-1">Survey link (country)</label><select name="project_link_id" required class="form-select">
                                                    <option value="">Select Project Link</option>
                                                    <?php foreach ($links as $l): ?>
                                                        <option value="<?= (int) $l['id'] ?>" class="fs-5"><?= e($l['countryName'] !== '' ? $l['countryName'] : ('Link #' . $l['id'])) ?></option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </td>
                                            <td><?php if (checkPermission('lead', 'cpi')): ?>CPI <input type="number" step="any" min="0" name="cpi" class="form-control"><?php endif; ?></td>
                                        </tr>
                                        <tr>
                                            <?php foreach ($urlInputs as $perm => $in): ?>
                                                <td><?php if (checkPermission('redirect', $perm)): ?><?= e($in[1]) ?> <input type="text" name="<?= e($in[0]) ?>" class="form-control"><?php endif; ?></td>
                                            <?php endforeach; ?>
                                            <td class="text-end"><button class="btn btn-success" type="submit" name="assign-project" value="1"><i class="ri-user-add-line"></i> Assign vendor</button></td>
                                        </tr>
                                    </tbody>
                                </table>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-xl-12">
                <div class="card">
                    <div class="card-body">
                        <h5 class="card-title mb-3">Vendors on this project <span class="badge bg-primary-subtle text-primary ms-1"><?= count($assigned) ?></span></h5>
                        <div class="pb-table-wrap">
                            <table class="table table-hover align-middle mb-0 pb-table pb-table-cards">
                                <thead>
                                    <tr>
                                        <th scope="col" class="pb-col-no">#</th>
                                        <?php foreach ($visible as $label): ?><th scope="col"><?= e($label) ?></th><?php endforeach; ?>
                                        <?php if ($canShare): ?><th scope="col">Vendor link</th><?php endif; ?>
                                        <?php if ($canDelete): ?><th scope="col"></th><?php endif; ?>
                                    </tr>
                                </thead>
                                <tbody>
                                <?php if (!$assigned): ?><tr><td colspan="20" class="text-center text-muted py-5"><i class="ri-user-shared-line fs-1 d-block mb-2"></i>No vendor is on this project yet. Pick a vendor above and press Add.</td></tr><?php endif; ?>
                                <?php foreach ($assigned as $i => $row):
                                    $link = $linkById[$row['project_link_id']] ?? ['countryName' => '-', 'surveyLink' => '-'];
                                    // Shareable entry link: base64("linkId,vendorId,ownerId"), always on the main site.
                                    $shareUrl = main_url() . '/dashboard/assign?p=' . rawurlencode(base64_encode($row['project_link_id'] . ',' . $row['vendor_id'] . ',' . $loginId)) . '&uid=xxxx';
                                    $reportUrl = app_url('vendor-reports?vendor_id=' . rawurlencode($row['vendor_id']) . '&link_id=' . (int) $row['project_link_id']);
                                    $cells = [
                                        'vendor_id' => $canLeads ? '<a href="' . e($reportUrl) . '">' . e($row['vendor_id']) . '</a>' : e($row['vendor_id']),
                                        'cpi' => e($row['cpi']),
                                        'vendor_name' => e($vendorNames[$row['vendor_id']] ?? '-'),
                                        'country_name' => e($link['countryName']),
                                        'project_url' => '<span class="pb-ellipsis small" title="' . e(clean_text($link['surveyLink'])) . '">' . e(clean_text($link['surveyLink'])) . '</span>',
                                        'created_at' => fmt_datetime_html($row['created_at']),
                                    ];
                                ?>
                                    <tr>
                                        <td class="text-muted pb-col-no"><?= $i + 1 ?></td>
                                        <?php foreach (array_keys($visible) as $key): ?><td><?= $cells[$key] ?></td><?php endforeach; ?>
                                        <?php if ($canShare): ?>
                                        <td>
                                            <button type="button" class="btn btn-sm btn-soft-primary copy-url text-nowrap" data-url="<?= e($shareUrl) ?>" title="Copy the link to send to this vendor">
                                                <svg xmlns="http://www.w3.org/2000/svg" width="1em" height="1em" viewBox="0 0 24 24"><g fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"><path d="M16 3H4v13"/><path d="M8 7h12v12a2 2 0 0 1-2 2h-8a2 2 0 0 1-2-2z"/></g></svg> Copy
                                            </button>
                                        </td>
                                        <?php endif; ?>
                                        <?php if ($canDelete): ?>
                                        <td class="text-end">
                                            <form method="post" action="<?= e($handler) ?>" style="display:inline-block;">
                                                <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                                                <input type="hidden" name="pid" value="<?= e($pid) ?>">
                                                <button class="btn btn-danger" type="submit" name="delete-assign-project" value="1" onclick="return confirm('Are you sure you want to delete?')">
                                                    <iconify-icon icon="material-symbols-light:delete-sharp" width="1.2em" height="1.2em" style="color: white"></iconify-icon>
                                                </button>
                                            </form>
                                        </td>
                                        <?php endif; ?>
                                    </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<script>
var vendorUrlEndpoint = <?= json_encode(app_url('function/vendorURLAjax.php')) ?>;
</script>
<script src="<?= e(APP_CONTEXT === 'partner' ? base_url() : base_url() . '/dashboard') ?>/assets/js/assign-project.js"></script>
