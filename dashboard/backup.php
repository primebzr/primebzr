<?php
/* Sold copy (licensed edition): the owner downloads the whole database as one .sql file.
   The same file can be uploaded on the install page to move the data to another computer or website. */
require __DIR__ . '/db.php';
require_login();
if (!pb_licensed() || !pb_is_owner()) {
    safe_redirect(app_url(''));
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && input($_POST, 'action', 20) === 'download') {
    if (rate_limited('backup_dl_' . current_user_id(), 10, 3600)) {
        flash('error', 'Too many backups in one hour. Please wait a little.');
        safe_redirect(app_url('backup'));
    }
    log_activity('backup_downloaded');
    @set_time_limit(0);
    @ini_set('zlib.output_compression', '0');
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    $name = preg_replace('/[^a-z0-9]+/', '-', strtolower((string) setting('site_name'))) ?: 'dashboard';
    header('Content-Type: application/sql; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . trim($name, '-') . '-backup-' . date('Y-m-d-His') . '.sql"');
    header('Cache-Control: no-store');
    pb_backup_stream($conn);
    exit;
}

$tables = [];
$res = $conn->query('SELECT table_name AS t, table_rows AS r, (data_length + index_length) AS b FROM information_schema.tables WHERE table_schema = DATABASE() ORDER BY table_name');
while ($res && ($row = $res->fetch_assoc())) {
    $tables[] = $row;
}
$totalBytes = array_sum(array_map(function ($t) { return (float) $t['b']; }, $tables));
include __DIR__ . '/header.php';
?>
<div class="page-content">
    <div class="container-fluid">
        <?php ui_title('Backup', 'Download all your data as one file. Keep it safe – you can move it to another computer or website.'); ?>
        <div class="row g-3">
            <div class="col-lg-6">
                <div class="card"><div class="card-body">
                    <h5 class="fs-15 mb-2"><i class="ri-download-cloud-2-line text-primary"></i> Download a backup</h5>
                    <p class="text-muted small">One <code>.sql</code> file with every project, vendor, lead and setting. Size of the data now: about <b><?= e(number_format($totalBytes / 1048576, 1)) ?> MB</b> (the file is usually smaller).</p>
                    <form method="post">
                        <input type="hidden" name="action" value="download">
                        <button class="btn btn-primary"><i class="ri-download-2-line"></i> Download backup</button>
                    </form>
                    <hr>
                    <h6 class="fs-14">Move to a website (or another computer)</h6>
                    <ol class="small text-muted mb-0 ps-3">
                        <li>Download a backup here.</li>
                        <li>Upload the dashboard files to the new place and open <code>install.php</code>.</li>
                        <li>On the install page pick this backup file under “Bring my data”.</li>
                        <li>Upload your logo again on the Branding page (pictures are not inside the backup).</li>
                    </ol>
                </div></div>
            </div>
            <div class="col-lg-6">
                <div class="card"><div class="card-body">
                    <h6 class="fs-14 mb-2">What is inside</h6>
                    <div class="table-responsive" style="max-height:340px">
                        <table class="table table-sm small mb-0">
                            <thead><tr><th>Table</th><th class="text-end">Rows (about)</th></tr></thead>
                            <tbody><?php foreach ($tables as $t): ?><tr><td><?= e($t['t']) ?></td><td class="text-end"><?= e(number_format((float) $t['r'])) ?></td></tr><?php endforeach; ?></tbody>
                        </table>
                    </div>
                </div></div>
            </div>
        </div>
    </div>
</div>
<?php include __DIR__ . '/footer.php'; ?>
