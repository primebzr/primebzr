<?php
include __DIR__ . '/header.php';

$loginId = current_user_id();
$partner = null;
$permissionData = [];
$stmt = $conn->prepare('SELECT id, user_id, name, status, created_at, totp_secret, totp_on FROM permission WHERE login_id = ? ORDER BY id DESC LIMIT 500');
$stmt->bind_param('i', $loginId);
$stmt->execute();
$partners = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
$action = base_url() . '/dashboard/function/partnerFunction.php';
?>
<div class="page-content">
    <div class="container-fluid">
        <?php ui_title('Add Partner', 'Give a teammate or client their own login that shows only what you switch on.'); ?>

        <?php require PB_ROOT . '/includes/pages/partner-permission-form.php'; ?>

        <div class="card">
            <div class="card-header d-flex align-items-center gap-2"><h5 class="card-title mb-0 flex-grow-1"><i class="ri-user-shared-2-line text-primary"></i> Your partners</h5><span class="badge bg-primary-subtle text-primary"><?= count($partners) ?></span></div>
            <div class="card-body">
                <div class="pb-set-box small mb-3"><i class="ri-login-circle-line text-primary"></i> Partners log in at <a href="<?= e(partner_url()) ?>/login" target="_blank" rel="noopener" class="text-break" data-no-pjax><?= e(partner_url()) ?>/login</a> with their Partner ID<?= PB_TWOFA_ON ? ' and a code from an authenticator app' : '' ?>.</div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 pb-table pb-table-cards pb-partner-list">
                        <thead class="table-light"><tr><th>Partner</th><th>Partner ID</th><th>Created</th><th>Status</th><th>Two-step</th><th class="text-end">Actions</th></tr></thead>
                        <tbody>
                        <?php if (!$partners): ?><tr><td colspan="6" class="text-center text-muted py-4">No partners yet. Fill the form above to make the first one.</td></tr><?php endif; ?>
                        <?php foreach ($partners as $row): ?>
                            <tr>
                                <td data-label="" class="fw-semibold pb-pl-name"><?= e($row['name'] !== '' ? $row['name'] : 'Partner') ?></td>
                                <td data-label="Partner ID"><code class="user-select-all"><?= e($row['user_id']) ?></code></td>
                                <td data-label="Created" class="small text-muted"><?= e(fmt_datetime($row['created_at'])) ?></td>
                                <td data-label="Status">
                                    <form method="post" action="<?= e($action) ?>" class="m-0">
                                        <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                                        <?php if ((int) $row['status'] === 1): ?>
                                            <button type="submit" name="status-btn" value="1" class="btn btn-sm btn-soft-success rounded-pill" title="Tap to switch off"><i class="ri-checkbox-circle-line"></i> Active</button>
                                        <?php else: ?>
                                            <button type="submit" name="status-btn" value="1" class="btn btn-sm btn-soft-danger rounded-pill" title="Tap to switch on"><i class="ri-forbid-line"></i> Inactive</button>
                                        <?php endif; ?>
                                    </form>
                                </td>
                                <td data-label="Two-step">
                                    <?php if (!PB_TWOFA_ON): ?>
                                        <span class="badge bg-light text-muted" title="Two-step login is switched off for now.">Off for now</span>
                                    <?php elseif ((string) $row['totp_secret'] !== ''): ?>
                                        <span class="badge bg-success-subtle text-success"><i class="ri-shield-check-line"></i> On</span>
                                        <form method="post" action="<?= e($action) ?>" class="d-inline" onsubmit="return confirm('Reset two-step login? Use this when the partner lost or changed their phone. They set up the app again at their next login.');">
                                            <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                                            <button type="submit" name="twofa-reset" value="1" class="btn btn-link btn-sm p-0 ms-1">Reset</button>
                                        </form>
                                    <?php else: ?>
                                        <span class="badge bg-light text-muted" title="The partner sets up an authenticator app at their next login.">At next login</span>
                                    <?php endif; ?>
                                </td>
                                <td data-label="" class="text-end text-nowrap pb-blog-act">
                                    <a href="<?= e(base_url()) ?>/dashboard/edit-partner-permission?user_id=<?= e(rawurlencode($row['user_id'])) ?>" class="btn btn-sm btn-soft-primary"><i class="ri-edit-line"></i> Edit access</a>
                                    <form method="post" action="<?= e($action) ?>" class="d-inline m-0" onsubmit="return confirm('Delete this partner login?')">
                                        <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                                        <button class="btn btn-sm btn-soft-danger" type="submit" name="permission-delete" value="1"><i class="ri-delete-bin-line"></i><span class="d-none d-sm-inline"> Delete</span></button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
<?php include __DIR__ . '/footer.php'; ?>
