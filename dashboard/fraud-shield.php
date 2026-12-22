<?php
/* Pro: suspicious leads (speeders, IP changes, repeated respondents, IP clusters) with one-tap clean-up. */
require __DIR__ . '/db.php';
require_login();

$uid = current_user_id();
$self = app_url('fraud-shield');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && is_pro()) {
    $back = $self . (isset($_POST['back']) && is_string($_POST['back']) && preg_match('/^\?[A-Za-z0-9_\-=&%.]*$/', $_POST['back']) ? $_POST['back'] : '');
    if (isset($_POST['save_rules'])) {
        acct_pref_save($uid, [
            'fraud_min_seconds' => max(5, min(3600, (int) ($_POST['fraud_min_seconds'] ?? 60))),
            'fraud_subnet_min' => max(2, min(100, (int) ($_POST['fraud_subnet_min'] ?? 5))),
        ]);
        log_activity('fraud_rules', 'Speeder under ' . acct_pref($uid, 'fraud_min_seconds') . ' s, cluster ' . acct_pref($uid, 'fraud_subnet_min'));
        flash('success', 'Fraud rules saved.');
        safe_redirect($back);
    }
    if (isset($_POST['mark_security'])) {
        $ids = array_slice(array_filter(array_map('intval', (array) ($_POST['ids'] ?? []))), 0, 500);
        if (!$ids) {
            flash('error', 'Tick at least one lead.');
            safe_redirect($back);
        }
        $marks = implode(',', array_fill(0, count($ids), '?'));
        $n = db_exec("UPDATE assign SET result = 4 WHERE login_id = ? AND result IN (0, 1, 2, 3) AND id IN ($marks)", 'i' . str_repeat('i', count($ids)), array_merge([$uid], $ids));
        log_activity('fraud_marked', $n . ' lead(s) marked as security terminate');
        flash('success', $n . ' lead' . ($n === 1 ? '' : 's') . ' marked as security terminate. Reports and exports show the new result.');
        safe_redirect($back);
    }
}

include __DIR__ . '/header.php';
$st = list_state([], '', 'desc', 7);
$fromTs = $st['fromTs'] ?: 0;
$toTs = $st['toTs'] ?: 2147483647;
$vendorFilter = input($_GET, 'vendor_id', 50);
?>
<div class="page-content">
    <div class="container-fluid">
        <?php ui_title('Fraud shield', 'Catch bad traffic before your client does: speeders, IP changes, repeated respondents and IP clusters.'); ?>
        <?php if (pro_gate('fraud')):
            $rows = fraud_rows($uid, $fromTs, $toTs, 1000);
            if (count($rows) < 1000) {
                // Every flagged lead is already here: add the totals up instead of running the heavy query twice.
                $sum = ['n' => count($rows), 'speed' => 0, 'ipchg' => 0, 'dup' => 0, 'subnet' => 0];
                foreach ($rows as $fr) {
                    foreach (['speed', 'ipchg', 'dup', 'subnet'] as $fk) {
                        $sum[$fk] += (int) $fr[$fk];
                    }
                }
            } else {
                // Very many flags: the full count is heavy, so it is kept for 5 minutes.
                $sum = pb_cached('fraud_sum:' . $uid . ':' . $fromTs . ':' . $toTs . ':' . acct_pref($uid, 'fraud_min_seconds') . ':' . acct_pref($uid, 'fraud_subnet_min'), 300, function () use ($uid, $fromTs, $toTs) {
                    return fraud_rows($uid, $fromTs, $toTs, 0, 0, true);
                });
            }
            if ($vendorFilter !== '') {
                $rows = array_values(array_filter($rows, function ($r) use ($vendorFilter) { return (string) $r['vendor_id'] === $vendorFilter; }));
            }
            if ($st['q'] !== '') {
                $q = strtolower($st['q']);
                $rows = array_values(array_filter($rows, function ($r) use ($q) { return strpos(strtolower($r['uid'] . ' ' . $r['ip'] . ' ' . $r['receiver_ip']), $q) !== false; }));
            }
            $total = count($rows);
            $rows = array_slice($rows, $st['offset'], $st['per']);
            $names = [];
            foreach (db_rows('SELECT vendor_id, name FROM vendors WHERE login_id = ?', 'i', [$uid]) as $v) { $names[$v['vendor_id']] = $v['name']; }
            $projects = [];
            foreach (db_rows('SELECT pid, pname FROM project WHERE login_id = ?', 'i', [$uid]) as $p) { $projects[$p['pid']] = $p['pname']; }
            $allLeads = (int) db_value('SELECT COUNT(*) FROM assign FORCE INDEX (idx_assign_owner_cover) WHERE login_id = ? AND created_ts >= ? AND created_ts < ?', 'iii', [$uid, $fromTs, $toTs]);
            $meta = result_meta();
            $vendorOpts = '<div class="col-6 col-md-auto"><label class="form-label small text-muted mb-1">Vendor</label><select name="vendor_id" class="form-select pb-sel-md" data-search><option value="">All vendors</option>';
            foreach ($names as $vid => $vn) { $vendorOpts .= '<option value="' . e($vid) . '"' . ((string) $vid === $vendorFilter ? ' selected' : '') . '>' . e($vn) . '</option>'; }
            $vendorOpts .= '</select></div>';
            $backQs = '?' . http_build_query(array_intersect_key($_GET, array_flip(['from', 'to', 'all', 'vendor_id', 'page', 'per'])));
        ?>
        <div class="row g-3 pb-kpi-row">
            <div class="col-6 col-lg-3"><?php ui_kpi('Flagged leads', (int) $sum['n'], 'ri-alarm-warning-line', (int) $sum['n'] > 0 ? 'danger' : 'success', ['sub' => $allLeads > 0 ? round((int) $sum['n'] * 100 / $allLeads, 1) . '% of ' . number_format($allLeads) . ' leads' : 'No leads in this period']); ?></div>
            <div class="col-6 col-lg-3"><?php ui_kpi('Speeders', (int) $sum['speed'], 'ri-timer-flash-line', 'warning', ['sub' => 'Complete in under ' . (int) acct_pref($uid, 'fraud_min_seconds') . ' s']); ?></div>
            <div class="col-6 col-lg-3"><?php ui_kpi('IP changed', (int) $sum['ipchg'], 'ri-route-line', 'info', ['sub' => 'Different IP at the end']); ?></div>
            <div class="col-6 col-lg-3"><?php ui_kpi('Repeats & clusters', (int) $sum['dup'] + (int) $sum['subnet'], 'ri-group-line', 'primary', ['sub' => 'Same ID again or many from one network']); ?></div>
        </div>

        <div class="card">
            <div class="card-body">
                <?php list_toolbar($st, ['placeholder' => 'Respondent ID or IP', 'short' => 'ID or IP', 'filters' => $vendorOpts, 'own' => ['vendor_id' => true]]); ?>
                <form method="post" id="pbFraudForm">
                    <input type="hidden" name="back" value="<?= e($backQs) ?>">
                    <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                        <label class="form-check m-0"><input type="checkbox" class="form-check-input" id="pbFraudAll"> <span class="small">Select all on this page</span></label>
                        <button type="submit" name="mark_security" value="1" class="btn btn-sm btn-danger ms-auto" onclick="return confirm('Mark the ticked leads as security terminate?')"><i class="ri-shield-cross-line"></i> Mark as security terminate</button>
                    </div>
                    <div class="table-responsive">
                    <table class="table align-middle mb-0 pb-table pb-table-cards">
                        <thead class="table-light"><tr><th style="width:32px"></th><th>Respondent</th><th>Project</th><th>Vendor</th><th>Result</th><th>Why flagged</th><th>Time in survey</th><th>When</th></tr></thead>
                        <tbody>
                        <?php if (!$rows): ?><tr><td colspan="8" class="text-center text-muted py-5"><i class="ri-shield-check-line fs-1 d-block mb-2 text-success"></i>Nothing suspicious in this period.<?= empty($st['dflt']) ? '' : '<div class="small mt-1"><a href="' . e(list_url(['all' => 1])) . '">Check all time</a></div>' ?></td></tr><?php endif; ?>
                        <?php foreach ($rows as $r): $res = (int) $r['result']; $secs = (int) $r['updated_ts'] > 0 ? (int) $r['updated_ts'] - (int) $r['created_ts'] : null; ?>
                            <tr>
                                <td data-label=""><?php if ($res !== 4): ?><input type="checkbox" class="form-check-input pb-fraud-box" name="ids[]" value="<?= (int) $r['id'] ?>"><?php endif; ?></td>
                                <td data-label="Respondent"><span class="font-monospace small"><?= e($r['uid']) ?></span><div class="small text-muted"><?= e($r['ip']) ?><?= $r['ipchg'] ? ' → ' . e($r['receiver_ip']) : '' ?></div></td>
                                <td data-label="Project"><?= e($projects[$r['pid']] ?? $r['pid']) ?><div class="small text-muted"><?= e($r['pid']) ?></div></td>
                                <td data-label="Vendor"><?= e($names[$r['vendor_id']] ?? $r['vendor_id']) ?></td>
                                <td data-label="Result"><span class="badge bg-<?= e($meta[$res][1] ?? 'secondary') ?>-subtle text-<?= e($meta[$res][1] ?? 'secondary') ?>"><?= e($meta[$res][0] ?? 'In progress') ?></span></td>
                                <td data-label="Why flagged" class="pb-fraud-why">
                                    <?php if ($r['speed']): ?><span class="badge bg-warning-subtle text-warning">Speeder</span><?php endif; ?>
                                    <?php if ($r['ipchg']): ?><span class="badge bg-info-subtle text-info">IP changed</span><?php endif; ?>
                                    <?php if ($r['dup']): ?><span class="badge bg-danger-subtle text-danger">Repeated ID</span><?php endif; ?>
                                    <?php if ($r['subnet']): ?><span class="badge bg-primary-subtle text-primary">IP cluster</span><?php endif; ?>
                                </td>
                                <td data-label="Time in survey"><?= $secs !== null ? ($secs < 60 ? $secs . ' s' : floor($secs / 60) . ' m ' . ($secs % 60) . ' s') : '–' ?></td>
                                <td data-label="When" class="small text-muted"><?= e(fmt_datetime((int) $r['created_ts'])) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                    </div>
                </form>
                <?php list_pager($st, $total); ?>
            </div>
        </div>

        <div class="card">
            <div class="card-header"><h5 class="card-title mb-0"><i class="ri-settings-3-line text-primary"></i> Rules</h5></div>
            <div class="card-body">
                <form method="post" class="row g-3 align-items-end">
                    <input type="hidden" name="back" value="<?= e($backQs) ?>">
                    <div class="col-6 col-md-3"><label class="form-label" for="fr_min">Speeder: complete faster than (seconds)</label><input type="number" min="5" max="3600" class="form-control" id="fr_min" name="fraud_min_seconds" value="<?= (int) acct_pref($uid, 'fraud_min_seconds') ?>"></div>
                    <div class="col-6 col-md-3"><label class="form-label" for="fr_net">IP cluster: entries from one network on one project</label><input type="number" min="2" max="100" class="form-control" id="fr_net" name="fraud_subnet_min" value="<?= (int) acct_pref($uid, 'fraud_subnet_min') ?>"></div>
                    <div class="col-12 col-md-auto"><button type="submit" name="save_rules" value="1" class="btn btn-primary">Save rules</button></div>
                    <div class="col-12 small text-muted">Flags never block anyone by themselves. You decide what to mark as security terminate. The same IP is already stopped from taking a project twice.</div>
                </form>
            </div>
        </div>
        <script>
        (function () {
            var all = document.getElementById('pbFraudAll');
            if (all) { all.addEventListener('change', function () { Array.prototype.forEach.call(document.querySelectorAll('.pb-fraud-box'), function (b) { b.checked = all.checked; }); }); }
        })();
        </script>
        <?php endif; ?>
    </div>
</div>
<?php include __DIR__ . '/footer.php'; ?>
