<?php
/* Pro: revenue (client CPI) minus vendor cost (vendor CPI) for every project. */
require __DIR__ . '/db.php';
require_login();
include __DIR__ . '/header.php';

$uid = current_user_id();
$st = list_state([], '', 'desc', 7);
$fromTs = $st['fromTs'] ?: 0;
$toTs = $st['toTs'] ?: 2147483647;
$sym = currency_symbol(region_current()['cpi_currency']);
$money = function ($v) use ($sym) {
    return ($v < 0 ? '-' : '') . $sym . number_format(abs((float) $v), 2);
};
?>
<div class="page-content">
    <div class="container-fluid">
        <?php ui_title('Profit view', 'What each project really earns: client CPI minus what you pay vendors, for every complete.'); ?>
        <?php if (pro_gate('profit')):
            $where = 'a.login_id = ? AND a.result = 1 AND a.created_ts >= ? AND a.created_ts < ?';
            $types = 'iii';
            $params = [$uid, $fromTs, $toTs];
            if ($st['q'] !== '') {
                $where .= ' AND (p.pname LIKE ? OR p.cname LIKE ? OR a.pid LIKE ?)';
                $types .= 'sss';
                $like = '%' . like_escape($st['q']) . '%';
                array_push($params, $like, $like, $like);
            }
            $rows = db_rows("SELECT a.pid, MAX(p.pname) pname, MAX(p.cname) cname, MAX(p.status) status, COUNT(*) c,
                    SUM(CAST(s.cpi AS DECIMAL(10,2))) revenue, SUM(COALESCE(r.cpi, 0)) cost, SUM(r.cpi IS NULL OR r.cpi = 0) nocost
                FROM assign a
                JOIN surveylinks s ON s.id = a.project_link_id
                LEFT JOIN project p ON p.pid = a.pid AND p.login_id = a.login_id
                LEFT JOIN (SELECT project_link_id, vendor_id, MAX(CAST(cpi AS DECIMAL(10,2))) cpi FROM redirecturl WHERE login_id = ? GROUP BY project_link_id, vendor_id) r
                    ON r.project_link_id = a.project_link_id AND r.vendor_id = a.vendor_id
                WHERE $where
                GROUP BY a.pid
                ORDER BY SUM(CAST(s.cpi AS DECIMAL(10,2))) - SUM(COALESCE(r.cpi, 0)) DESC", 'i' . $types, array_merge([$uid], $params));
            $rev = array_sum(array_column($rows, 'revenue'));
            $cost = array_sum(array_column($rows, 'cost'));
            $profit = $rev - $cost;
            $margin = $rev > 0 ? $profit * 100 / $rev : 0;
            $noCost = array_sum(array_column($rows, 'nocost'));
            $byVendor = db_rows("SELECT a.vendor_id, MAX(v.name) name, COUNT(*) c, SUM(CAST(s.cpi AS DECIMAL(10,2))) revenue, SUM(COALESCE(r.cpi, 0)) cost
                FROM assign a
                JOIN surveylinks s ON s.id = a.project_link_id
                LEFT JOIN project p ON p.pid = a.pid AND p.login_id = a.login_id
                LEFT JOIN vendors v ON v.vendor_id = a.vendor_id AND v.login_id = a.login_id
                LEFT JOIN (SELECT project_link_id, vendor_id, MAX(CAST(cpi AS DECIMAL(10,2))) cpi FROM redirecturl WHERE login_id = ? GROUP BY project_link_id, vendor_id) r
                    ON r.project_link_id = a.project_link_id AND r.vendor_id = a.vendor_id
                WHERE $where GROUP BY a.vendor_id ORDER BY SUM(CAST(s.cpi AS DECIMAL(10,2))) - SUM(COALESCE(r.cpi, 0)) DESC LIMIT 8", 'i' . $types, array_merge([$uid], $params));
        ?>
        <div class="card"><div class="card-body">
            <?php list_toolbar($st, ['placeholder' => 'Project ID, name or client', 'short' => 'Project, client']); ?>
            <div class="row g-3 pb-kpi-row">
                <div class="col-6 col-lg-3"><?php ui_kpi('Revenue', $rev, 'ri-money-dollar-circle-line', 'primary', ['prefix' => $sym, 'decimals' => 2, 'sub' => number_format(array_sum(array_column($rows, 'c'))) . ' completes']); ?></div>
                <div class="col-6 col-lg-3"><?php ui_kpi('Vendor cost', $cost, 'ri-hand-coin-line', 'warning', ['prefix' => $sym, 'decimals' => 2]); ?></div>
                <div class="col-6 col-lg-3"><?php ui_kpi('Profit', $profit, 'ri-funds-line', $profit >= 0 ? 'success' : 'danger', ['prefix' => $sym, 'decimals' => 2]); ?></div>
                <div class="col-6 col-lg-3"><?php ui_kpi('Margin', $margin, 'ri-percent-line', 'info', ['suffix' => '%', 'decimals' => 1]); ?></div>
            </div>
            <?php if ($noCost > 0): ?>
                <div class="alert alert-warning small mt-3 mb-0"><i class="ri-error-warning-line"></i> <?= number_format($noCost) ?> completes have no vendor CPI, so their cost counts as 0. Set the vendor CPI when you assign a project to a vendor for a true profit.</div>
            <?php endif; ?>
        </div></div>

        <div class="row">
            <div class="col-xl-8">
                <div class="card">
                    <div class="card-header"><h5 class="card-title mb-0">By project</h5></div>
                    <div class="card-body">
                        <div class="table-responsive">
                        <table class="table align-middle mb-0 pb-table pb-table-cards">
                            <thead class="table-light"><tr><th>Project</th><th class="text-end">Completes</th><th class="text-end">Revenue</th><th class="text-end">Vendor cost</th><th class="text-end">Profit</th><th style="min-width:120px">Margin</th></tr></thead>
                            <tbody>
                            <?php if (!$rows): ?><tr><td colspan="6" class="text-center text-muted py-5"><i class="ri-funds-line fs-1 d-block mb-2"></i>No completes in this period.<?= empty($st['dflt']) ? '' : '<div class="small mt-1"><a href="' . e(list_url(['all' => 1])) . '">Show all time</a></div>' ?></td></tr><?php endif; ?>
                            <?php foreach ($rows as $r): $p = (float) $r['revenue'] - (float) $r['cost']; $m = (float) $r['revenue'] > 0 ? $p * 100 / (float) $r['revenue'] : 0;
                                $tone = $m >= 30 ? 'success' : ($m >= 10 ? 'warning' : 'danger'); ?>
                                <tr>
                                    <td data-label="" class="fw-semibold"><?= e($r['pname'] ?: 'Project') ?><div class="small text-muted"><?= e($r['pid']) ?><?= $r['cname'] ? ' · ' . e($r['cname']) : '' ?></div></td>
                                    <td data-label="Completes" class="text-end"><?= number_format((int) $r['c']) ?></td>
                                    <td data-label="Revenue" class="text-end"><?= e($money($r['revenue'])) ?></td>
                                    <td data-label="Vendor cost" class="text-end"><?= e($money($r['cost'])) ?></td>
                                    <td data-label="Profit" class="text-end fw-semibold text-<?= $p >= 0 ? 'success' : 'danger' ?>"><?= e($money($p)) ?></td>
                                    <td data-label="Margin"><div class="d-flex align-items-center gap-2"><b class="text-<?= $tone ?>" style="min-width:48px"><?= round($m, 1) ?>%</b><div class="pb-rank-bar flex-grow-1"><i class="bg-<?= $tone ?>" style="width:<?= max(3, min(100, (int) round($m))) ?>%"></i></div></div></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-xl-4">
                <div class="card">
                    <div class="card-header"><h5 class="card-title mb-0">Most profitable vendors</h5></div>
                    <div class="card-body">
                        <?php if (!$byVendor): ?><p class="text-muted small mb-0">No data yet.</p><?php endif; ?>
                        <?php $maxP = 0; foreach ($byVendor as $v) { $maxP = max($maxP, (float) $v['revenue'] - (float) $v['cost']); }
                        foreach ($byVendor as $v): $p = (float) $v['revenue'] - (float) $v['cost']; ?>
                            <div class="mb-3">
                                <div class="d-flex justify-content-between small"><span class="fw-semibold text-truncate me-2"><?= e($v['name'] ?: $v['vendor_id']) ?></span><span class="text-<?= $p >= 0 ? 'success' : 'danger' ?> fw-semibold"><?= e($money($p)) ?></span></div>
                                <div class="pb-rank-bar mt-1"><i class="bg-<?= $p >= 0 ? 'success' : 'danger' ?>" style="width:<?= $maxP > 0 ? max(3, (int) round(max(0, $p) * 100 / $maxP)) : 3 ?>%"></i></div>
                                <div class="small text-muted"><?= number_format((int) $v['c']) ?> completes</div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>
<?php include __DIR__ . '/footer.php'; ?>
