<?php
/* Edit (or view) one vendor, shared by the dashboard and the partner panel. */
if (!defined('PB_CORE_LOADED')) {
    http_response_code(403);
    exit;
}
require_permission(['action', 'edit'], ['action', 'view']);

$loginId = current_user_id();
$vendorId = input($_GET, 'vendor_id', 50);
$stmt = $conn->prepare('SELECT * FROM vendors WHERE vendor_id = ? AND login_id = ?');
$stmt->bind_param('si', $vendorId, $loginId);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$row || !can_access_vendor($row['vendor_id'])) {
    flash('error', 'Vendor not found!');
    safe_redirect(app_url('all-vendors'));
}
$canEdit = checkPermission('action', 'edit');
$ro = $canEdit ? '' : ' readonly';
$fields = [
    ['lead', 'vendor_name', 'name', 'Vendor Name', 'text', 2, $row['name']],
    ['lead', 'mail', 'email', 'Email', 'email', 2, $row['email']],
    ['redirect', 'success_url', 'successUrl', 'Success URL', 'text', 1, clean_text($row['successUrl'])],
    ['redirect', 'terminate_url', 'terminateUrl', 'Terminate URL', 'text', 1, clean_text($row['terminateUrl'])],
    ['redirect', 'quotafull_url', 'quotafullUrl', 'Quotafull URL', 'text', 1, clean_text($row['quotafullUrl'])],
    ['redirect', 'security_terminate_url', 'securityTerminateUrl', 'Security Terminate URL', 'text', 1, clean_text($row['securityTerminateUrl'] ?? '')],
];
?>
<div class="page-content">
    <div class="container-fluid">
        <div class="row">
            <div class="col-12">
                <div class="page-title-box d-sm-flex align-items-center justify-content-between">
                    <h4 class="mb-sm-0"><?= $canEdit ? 'Edit' : 'View' ?> Vendor</h4>
                    <div class="page-title-right">
                        <ol class="breadcrumb m-0">
                            <li class="breadcrumb-item"><a href="<?= e(app_url('')) ?>">Dashboard</a></li>
                            <li class="breadcrumb-item active"><?= $canEdit ? 'Edit' : 'View' ?> Vendor</li>
                        </ol>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-xl-12">
                <div class="card">
                    <div class="card-body">
                        <form action="<?= e(app_url('function/vendorfunction.php')) ?>" method="post">
                            <input type="hidden" name="vendor_id" value="<?= e($row['vendor_id']) ?>">
                            <div class="row">
                            <?php foreach ($fields as $f): if (!checkPermission($f[0], $f[1])) { continue; } ?>
                                <div class="col-6 col-lg-<?= $f[5] === 2 ? 6 : 3 ?> mb-3">
                                    <label class="form-label" for="<?= e($f[2]) ?>"><?= e($f[3]) ?></label>
                                    <input type="<?= e($f[4]) ?>" name="<?= e($f[2]) ?>" id="<?= e($f[2]) ?>" class="form-control" maxlength="2000"
                                        value="<?= e($f[6]) ?>"<?= in_array($f[2], ['name', 'email'], true) ? ' required' : '' ?><?= $ro ?>>
                                </div>
                            <?php endforeach; ?>
                            </div>
                            <?php if ($canEdit): ?>
                            <div class="text-end">
                                <button type="submit" name="update-vendor" value="1" class="btn btn-success">Update Vendor</button>
                            </div>
                            <?php endif; ?>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
