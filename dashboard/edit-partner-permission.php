<?php
include __DIR__ . '/header.php';

$partnerId = input($_GET, 'user_id', 64);
$loginId = current_user_id();
$stmt = $conn->prepare('SELECT user_id, name, section_name FROM permission WHERE user_id = ? AND login_id = ? LIMIT 1');
$stmt->bind_param('si', $partnerId, $loginId);
$stmt->execute();
$partner = $stmt->get_result()->fetch_assoc();
$stmt->close();
if (!$partner) {
    flash('error', 'Partner not found!');
    safe_redirect(base_url() . '/dashboard/add-partner');
}
$permissionData = normalize_partner_permissions(json_decode((string) $partner['section_name'], true));
?>
<div class="page-content">
    <div class="container-fluid">
        <div class="row">
            <div class="col-12">
                <div class="page-title-box d-sm-flex align-items-center justify-content-between">
                    <h4 class="mb-sm-0">Edit Partner <?= e($partner['user_id']) ?></h4>
                    <div class="page-title-right">
                        <ol class="breadcrumb m-0">
                            <li class="breadcrumb-item"><a href="<?= e(base_url()) ?>/dashboard">Dashboard</a></li>
                            <li class="breadcrumb-item"><a href="<?= e(base_url()) ?>/dashboard/add-partner">Partner</a></li>
                            <li class="breadcrumb-item active">Edit</li>
                        </ol>
                    </div>
                </div>
            </div>
        </div>
        <?php require PB_ROOT . '/includes/pages/partner-permission-form.php'; ?>
    </div>
</div>
<?php include __DIR__ . '/footer.php'; ?>
