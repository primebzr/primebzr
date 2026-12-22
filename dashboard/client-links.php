<?php
/* Pro: a live progress link per project for the client, and a ready invoice. */
require __DIR__ . '/db.php';
require_login();

$uid = current_user_id();
$self = app_url('client-links');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && is_pro()) {
    $pid = input($_POST, 'pid', 50);
    $owns = (int) db_value('SELECT COUNT(*) FROM project WHERE pid = ? AND login_id = ?', 'si', [$pid, $uid]) > 0;
    if (!$owns) {
        flash('error', 'Project not found.');
        safe_redirect($self);
    }
    if (isset($_POST['make_link'])) {
        $token = bin2hex(random_bytes(16));
        db_exec('UPDATE project SET share_token = ? WHERE pid = ? AND login_id = ?', 'ssi', [$token, $pid, $uid]);
        log_activity('client_link_created', 'PID ' . $pid);
        flash('success', 'Client link ready. Copy it and send it to your client.');
    } elseif (isset($_POST['revoke_link'])) {
        db_exec("UPDATE project SET share_token = '' WHERE pid = ? AND login_id = ?", 'si', [$pid, $uid]);
        log_activity('client_link_revoked', 'PID ' . $pid);
        flash('success', 'Link switched off. The old link no longer opens.');
    }
    safe_redirect($self . (isset($_POST['q']) && $_POST['q'] !== '' ? '?q=' . rawurlencode(input($_POST, 'q', 100)) : ''));
}

include __DIR__ . '/header.php';
$st = list_state([], '', 'desc');
?>
<div class="page-content">
    <div class="container-fluid">
        <?php ui_title('Client links & invoices', 'Send your client a live progress page instead of daily screenshots, and bill them in one click.'); ?>
        <?php if (pro_gate('client')):
            $where = 'p.login_id = ?';
            $types = 'i';
            $params = [$uid];
            if ($st['q'] !== '') {
                $where .= ' AND (p.pname LIKE ? OR p.cname LIKE ? OR p.pid LIKE ?)';
                $types .= 'sss';
                $like = '%' . like_escape($st['q']) . '%';
                array_push($params, $like, $like, $like);
            }
            $total = (int) db_value("SELECT COUNT(*) FROM project p WHERE $where", $types, $params);
            $rows = db_rows("SELECT p.pid, p.pname, p.cname, p.status, p.share_token,
                    (SELECT COALESCE(SUM(target), 0) FROM surveylinks s WHERE s.pid = p.pid AND s.login_id = p.login_id) target,
                    (SELECT COUNT(*) FROM assign a WHERE a.pid = p.pid AND a.login_id = p.login_id AND a.result = 1) done
                FROM project p WHERE $where ORDER BY (p.share_token <> '') DESC, p.id DESC LIMIT ? OFFSET ?", $types . 'ii', array_merge($params, [$st['per'], $st['offset']]));
        ?>
        <div class="card">
            <div class="card-body">
                <?php list_toolbar($st, ['placeholder' => 'Project ID, name or client', 'short' => 'Project, client', 'dates' => false]); ?>
                <div class="table-responsive">
                <table class="table align-middle mb-0 pb-table pb-table-cards pb-cl-table">
                    <thead class="table-light"><tr><th>Project</th><th style="min-width:150px">Progress</th><th>Client link</th><th class="text-end">Invoice</th></tr></thead>
                    <tbody>
                    <?php if (!$rows): ?><tr><td colspan="4" class="text-center text-muted py-5"><i class="ri-folder-open-line fs-1 d-block mb-2"></i>No projects yet.</td></tr><?php endif; ?>
                    <?php foreach ($rows as $r): $t = (int) $r['target']; $d = (int) $r['done']; $pct = $t > 0 ? min(100, (int) round($d * 100 / $t)) : 0; ?>
                        <tr>
                            <td data-label="" class="fw-semibold"><?= e($r['pname'] ?: 'Project') ?><div class="small text-muted"><?= e($r['pid']) ?><?= $r['cname'] ? ' · ' . e($r['cname']) : '' ?></div></td>
                            <td data-label="Progress"><div class="d-flex justify-content-between gap-2 small"><span><?= number_format($d) ?> / <?= $t > 0 ? number_format($t) : '–' ?></span><span class="text-muted ms-2"><?= $t > 0 ? $pct . '%' : '' ?></span></div><div class="pb-rank-bar mt-1"><i class="bg-<?= $pct >= 100 ? 'success' : 'primary' ?>" style="width:<?= max(3, $pct) ?>%"></i></div></td>
                            <td data-label="Client link">
                                <?php if ($r['share_token'] !== ''): $url = share_url($r['share_token']); ?>
                                    <div class="pb-cl-link">
                                        <input type="text" class="form-control form-control-sm font-monospace" value="<?= e($url) ?>" readonly onclick="this.select()" aria-label="Client link">
                                        <button type="button" class="btn btn-sm btn-soft-primary" data-copy="<?= e($url) ?>" title="Copy"><i class="ri-file-copy-line"></i></button>
                                        <a class="btn btn-sm btn-soft-success" href="https://wa.me/?text=<?= e(rawurlencode('Live progress of ' . ($r['pname'] ?: $r['pid']) . ': ' . $url)) ?>" target="_blank" rel="noopener" title="Share on WhatsApp" data-no-pjax><i class="ri-whatsapp-line"></i></a>
                                        <a class="btn btn-sm btn-light" href="<?= e($url) ?>" target="_blank" rel="noopener" title="Open" data-no-pjax><i class="ri-external-link-line"></i></a>
                                        <form method="post" class="d-inline m-0" onsubmit="return confirm('Switch this link off? Your client will no longer be able to open it.')"><input type="hidden" name="pid" value="<?= e($r['pid']) ?>"><input type="hidden" name="q" value="<?= e($st['q']) ?>"><button type="submit" name="revoke_link" value="1" class="btn btn-sm btn-soft-danger" title="Switch off"><i class="ri-link-unlink"></i></button></form>
                                    </div>
                                <?php else: ?>
                                    <form method="post" class="m-0"><input type="hidden" name="pid" value="<?= e($r['pid']) ?>"><input type="hidden" name="q" value="<?= e($st['q']) ?>"><button type="submit" name="make_link" value="1" class="btn btn-sm btn-primary"><i class="ri-link"></i> Create client link</button></form>
                                <?php endif; ?>
                            </td>
                            <td data-label="Invoice" class="text-end"><a class="btn btn-sm btn-soft-secondary" href="<?= e(app_url('invoice') . '?pid=' . rawurlencode($r['pid'])) ?>" target="_blank" rel="noopener" data-no-pjax><i class="ri-bill-line"></i> Invoice</a></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                </div>
                <?php list_pager($st, $total); ?>
                <p class="small text-muted mt-3 mb-0"><i class="ri-eye-off-line"></i> The client page shows only the project name, target, completes, progress by country and by day. Never vendors, CPI, IPs or respondent IDs.</p>
            </div>
        </div>
        <script>
        if (!window.pbCopyBound) window.pbCopyBound = 1, document.addEventListener('click', function (e) {
            var b = e.target.closest && e.target.closest('[data-copy]');
            if (!b) { return; }
            var t = b.getAttribute('data-copy');
            (navigator.clipboard ? navigator.clipboard.writeText(t) : Promise.reject()).then(function () {
                b.innerHTML = '<i class="ri-check-line"></i>'; setTimeout(function () { b.innerHTML = '<i class="ri-file-copy-line"></i>'; }, 1500);
            }, function () { var i = b.parentNode.querySelector('input'); if (i) { i.select(); document.execCommand('copy'); } });
        });
        </script>
        <?php endif; ?>
    </div>
</div>
<?php include __DIR__ . '/footer.php'; ?>
