<?php
/* Super Admin: every partner login on the platform. */
require __DIR__ . '/../db.php';
require_admin();

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && !is_impersonating()) {
    $pid = input($_POST, 'partner_id', 64);
    $status = (int) ($_POST['status'] ?? 0) === 1 ? 1 : 0;
    $row = db_rows('SELECT login_id, name FROM permission WHERE user_id = ?', 's', [$pid]);
    if ($row && isset($_POST['twofa_reset'])) {
        twofa_clear('partner', $pid);
        log_activity('twofa_reset', 'Two-step login reset for partner ' . $row[0]['name'] . ' (by superadmin)', (int) $row[0]['login_id']);
        flash('success', 'Two-step login reset. The partner sets up the app again at the next login.');
    } elseif ($row) {
        $stmt = $conn->prepare('UPDATE permission SET status = ? WHERE user_id = ?');
        $stmt->bind_param('is', $status, $pid);
        $stmt->execute();
        $stmt->close();
        log_activity('partner_status', $row[0]['name'] . ' → ' . ($status ? 'active' : 'inactive'), (int) $row[0]['login_id']);
        flash('success', 'Partner ' . ($status ? 'activated' : 'deactivated') . '.');
    }
    safe_redirect(main_url() . '/dashboard/superadmin/partners');
}

$st = list_state();
$total = (int) db_value('SELECT COUNT(*) FROM permission');
$rows = db_rows('SELECT p.*, u.name owner, u.email owner_email,
    (SELECT MAX(l.created_at) FROM activity_log l WHERE l.partner_id = p.user_id) last_seen,
    (SELECT COUNT(*) FROM activity_log l WHERE l.partner_id = p.user_id AND l.action = \'partner_login\') logins
    FROM permission p LEFT JOIN loginadmin u ON u.id = p.login_id ORDER BY p.id DESC LIMIT ? OFFSET ?', 'ii', [$st['per'], $st['offset']]);
$schema = partner_permission_schema();

include __DIR__ . '/../header.php';
?>
<div class="page-content">
    <div class="container-fluid">
        <?php ui_title('All Partners', count($rows) . ' partner logins created by admins. Open any partner panel in one click.'); ?>
        <div class="card">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 pb-table pb-table-cards">
                        <thead class="table-light"><tr><th>Partner</th><th>Partner ID</th><th>Owner (admin)</th><th>Access</th><th class="text-center">Logins</th><th>Last seen</th><th>Status</th><th>Two-step</th><th class="text-end">Actions</th></tr></thead>
                        <tbody>
                        <?php if (!$rows): ?><tr><td colspan="9" class="text-center text-muted py-4">No partners yet.</td></tr><?php endif; ?>
                        <?php foreach ($rows as $p):
                            $perms = normalize_partner_permissions(json_decode((string) $p['section_name'], true));
                            $sections = count($perms['module'] ?? []); ?>
                            <tr>
                                <td class="fw-semibold"><?= e($p['name']) ?></td>
                                <td><code><?= e($p['user_id']) ?></code></td>
                                <td><a href="user?id=<?= (int) $p['login_id'] ?>" class="text-reset"><?= e($p['owner']) ?></a><div class="small text-muted"><?= e($p['owner_email']) ?></div></td>
                                <td><span class="badge bg-info-subtle text-info"><?= $sections ?> / <?= count($schema['module']) ?> modules</span></td>
                                <td class="text-center"><?= (int) $p['logins'] ?></td>
                                <td class="small"><?= e(time_ago($p['last_seen'])) ?></td>
                                <td><?= (int) $p['status'] === 1 ? '<span class="badge bg-success-subtle text-success">Active</span>' : '<span class="badge bg-danger-subtle text-danger">Inactive</span>' ?></td>
                                <td><?php if (!PB_TWOFA_ON): ?><span class="badge bg-light text-muted" title="Two-step login is switched off for now">Off for now</span>
                                    <?php elseif ((string) $p['totp_secret'] !== ''): ?><span class="badge bg-success-subtle text-success"><i class="ri-shield-check-line"></i> On</span>
                                    <form method="post" class="d-inline" onsubmit="return confirm('Reset two-step login for this partner?');"><input type="hidden" name="partner_id" value="<?= e($p['user_id']) ?>"><button name="twofa_reset" value="1" class="btn btn-link btn-sm p-0 ms-1">Reset</button></form>
                                    <?php else: ?><span class="badge bg-light text-muted">Next login</span><?php endif; ?></td>
                                <td class="text-end text-nowrap">
                                    <form method="post" class="d-inline"><input type="hidden" name="partner_id" value="<?= e($p['user_id']) ?>"><input type="hidden" name="status" value="<?= (int) $p['status'] === 1 ? 0 : 1 ?>">
                                        <button class="btn btn-sm btn-soft-<?= (int) $p['status'] === 1 ? 'warning' : 'success' ?>"><?= (int) $p['status'] === 1 ? 'Deactivate' : 'Activate' ?></button></form>
                                    <form method="post" action="impersonate.php" class="d-inline" data-no-pjax><input type="hidden" name="partner_id" value="<?= e($p['user_id']) ?>"><input type="hidden" name="back" value="partners">
                                        <button class="btn btn-sm btn-soft-primary"><i class="ri-login-circle-line"></i> Open panel</button></form>
                                </td>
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
<?php include __DIR__ . '/../footer.php'; ?>
