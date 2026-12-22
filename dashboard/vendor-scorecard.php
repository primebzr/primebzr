<?php
/* Pro: vendors ranked by quality (completion rate and fraud signals) with cost per complete. */
require __DIR__ . '/db.php';
require_login();
include __DIR__ . '/header.php';

$uid = current_user_id();
$st = list_state([], '', 'desc', 7);
$fromTs = $st['fromTs'] ?: 0;
$toTs = $st['toTs'] ?: 2147483647;
$cpiCur = region_current()['cpi_currency'];
$sym = currency_symbol($cpiCur);
?>
<div class="page-content">
    <div class="container-fluid">
        <?php ui_title('Vendor scorecard', 'Which vendors send real, clean completes - and what each complete costs you.'); ?>
        <?php if (pro_gate('scorecard')):
            $minSec = max(5, (int) acct_pref($uid, 'fraud_min_seconds'));
            $where = 'a.login_id = ? AND a.created_ts >= ? AND a.created_ts < ?';
            $types = 'iii';
            $params = [$uid, $fromTs, $toTs];
            if ($st['q'] !== '') {
                $where .= ' AND (v.name LIKE ? OR a.vendor_id LIKE ?)';
                $types .= 'ss';
                $like = '%' . like_escape($st['q']) . '%';
                array_push($params, $like, $like);
            }
            $rows = db_rows("SELECT a.vendor_id, MAX(v.name) name, COUNT(*) n,
                    SUM(a.result = 1) c, SUM(a.result = 3) t, SUM(a.result = 2) q, SUM(a.result = 4) s, SUM(a.result = 0) p,
                    AVG(CASE WHEN a.result = 1 AND a.updated_ts > a.created_ts THEN a.updated_ts - a.created_ts END) loi,
                    SUM(CASE WHEN a.result = 1 THEN COALESCE(r.cpi, 0) ELSE 0 END) cost,
                    SUM(a.result = 1 AND a.updated_ts > 0 AND a.updated_ts - a.created_ts < ?) speed,
                    SUM(a.result > 0 AND COALESCE(a.receiver_ip, '') <> '' AND a.receiver_ip <> a.ip) ipchg
                FROM assign a FORCE INDEX (idx_assign_owner_cover)
                LEFT JOIN vendors v ON v.vendor_id = a.vendor_id AND v.login_id = a.login_id
                LEFT JOIN (SELECT project_link_id, vendor_id, MAX(CAST(cpi AS DECIMAL(10,2))) cpi FROM redirecturl WHERE login_id = ? GROUP BY project_link_id, vendor_id) r
                    ON r.project_link_id = a.project_link_id AND r.vendor_id = a.vendor_id
                WHERE $where
                GROUP BY a.vendor_id", 'ii' . $types, array_merge([$minSec, $uid], $params));

            // Score: 70 points for completion rate (compared with your best vendor), 30 for clean traffic.
            $best = 0;
            foreach ($rows as &$r) {
                $r['fin'] = (int) $r['c'] + (int) $r['t'] + (int) $r['q'] + (int) $r['s'];
                $r['conv'] = $r['fin'] > 0 ? (int) $r['c'] / $r['fin'] : 0;
                $r['flags'] = (int) $r['speed'] + (int) $r['ipchg'] + (int) $r['s'];
                $r['clean'] = (int) $r['n'] > 0 ? max(0, 1 - $r['flags'] / (int) $r['n']) : 0;
                if ($r['fin'] >= 10) {
                    $best = max($best, $r['conv']);
                }
            }
            unset($r);
            foreach ($rows as &$r) {
                $r['score'] = $r['fin'] >= 10 ? (int) round(70 * ($best > 0 ? $r['conv'] / $best : 0) + 30 * $r['clean']) : null;
                $r['cpc'] = (int) $r['c'] > 0 ? (float) $r['cost'] / (int) $r['c'] : 0;
            }
            unset($r);
            usort($rows, function ($a, $b) {
                if ($a['score'] === null || $b['score'] === null) {
                    return $a['score'] === null ? ($b['score'] === null ? $b['n'] - $a['n'] : 1) : -1;
                }
                return $b['score'] - $a['score'];
            });
            $totC = array_sum(array_column($rows, 'c'));
            $totFin = array_sum(array_column($rows, 'fin'));
            $totCost = array_sum(array_column($rows, 'cost'));
            $ranked = array_values(array_filter($rows, function ($r) { return $r['score'] !== null; }));
        ?>
        <div class="card"><div class="card-body">
            <?php list_toolbar($st, ['placeholder' => 'Vendor name or ID', 'short' => 'Vendor']); ?>
            <div class="row g-3 mb-1 pb-kpi-row">
                <div class="col-6 col-lg-3"><?php ui_kpi('Vendors with traffic', count($rows), 'ri-store-2-line', 'primary'); ?></div>
                <div class="col-6 col-lg-3"><?php ui_kpi('Completion rate', $totFin > 0 ? round($totC * 100 / $totFin, 1) : 0, 'ri-checkbox-circle-line', 'success', ['suffix' => '%', 'decimals' => 1]); ?></div>
                <div class="col-6 col-lg-3"><?php ui_kpi('Paid to vendors', $totCost, 'ri-hand-coin-line', 'warning', ['prefix' => $sym, 'decimals' => 2]); ?></div>
                <div class="col-6 col-lg-3"><?php ui_kpi('Top vendor', $ranked ? $ranked[0]['score'] : 0, 'ri-medal-line', 'info', ['suffix' => '/100', 'sub' => $ranked ? e($ranked[0]['name'] ?: $ranked[0]['vendor_id']) : 'Needs 10+ finished leads']); ?></div>
            </div>
        </div></div>

        <div class="card">
            <div class="card-header d-flex flex-wrap align-items-center gap-2">
                <h5 class="card-title mb-0 flex-grow-1">Ranking</h5>
                <span class="small text-muted"><i class="ri-information-line"></i> Score = 70 for completion rate (vs. your best vendor) + 30 for clean traffic (no speeders, IP changes or security terminates). Needs 10+ finished leads.</span>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                <table class="table align-middle mb-0 pb-table pb-table-cards pb-score-table">
                    <thead class="table-light"><tr><th>#</th><th>Vendor</th><th>Score</th><th class="text-end">Leads</th><th class="text-end">Completes</th><th class="text-end">Completion</th><th class="text-end">Terminates</th><th class="text-end">Fraud flags</th><th class="text-end">Avg. time</th><th class="text-end">Cost / complete</th></tr></thead>
                    <tbody>
                    <?php if (!$rows): ?><tr><td colspan="10" class="text-center text-muted py-5"><i class="ri-medal-line fs-1 d-block mb-2"></i>No vendor traffic in this period.<?= empty($st['dflt']) ? '' : '<div class="small mt-1"><a href="' . e(list_url(['all' => 1])) . '">Show all time</a></div>' ?></td></tr><?php endif; ?>
                    <?php $rank = 0; foreach ($rows as $r): $score = $r['score']; if ($score !== null) { $rank++; }
                        $tone = $score === null ? 'secondary' : ($score >= 75 ? 'success' : ($score >= 50 ? 'warning' : 'danger')); ?>
                        <tr>
                            <td data-label="" class="pb-score-rank"><?php if ($score === null): ?>–<?php elseif ($rank <= 3): ?><span class="pb-medal pb-medal-<?= $rank ?>"><?= $rank ?></span><?php else: ?><?= $rank ?><?php endif; ?></td>
                            <td data-label="" class="pb-score-name"><b><?= e($r['name'] ?: 'Vendor') ?></b><div class="small text-muted font-monospace"><?= e($r['vendor_id']) ?></div></td>
                            <td data-label="Score"><?php if ($score === null): ?><span class="small text-muted">Not enough data</span><?php else: ?>
                                <div class="pb-score"><b class="text-<?= $tone ?>"><?= $score ?></b><div class="pb-rank-bar"><i class="bg-<?= $tone ?>" style="width:<?= max(4, $score) ?>%"></i></div></div><?php endif; ?></td>
                            <td data-label="Leads" class="text-end"><?= number_format((int) $r['n']) ?></td>
                            <td data-label="Completes" class="text-end text-success fw-semibold"><?= number_format((int) $r['c']) ?></td>
                            <td data-label="Completion" class="text-end"><?= $r['fin'] > 0 ? round($r['conv'] * 100, 1) . '%' : '–' ?></td>
                            <td data-label="Terminates" class="text-end"><?= $r['fin'] > 0 ? round(((int) $r['t'] + (int) $r['s']) * 100 / $r['fin'], 1) . '%' : '–' ?></td>
                            <td data-label="Fraud flags" class="text-end"><?php if ($r['flags'] > 0): ?><a class="text-danger fw-semibold" href="<?= e(app_url('fraud-shield') . '?vendor_id=' . rawurlencode($r['vendor_id']) . ($st['from'] ? '&from=' . $st['from'] . '&to=' . $st['to'] : '&all=1')) ?>"><?= (int) $r['flags'] ?></a><?php else: ?><span class="text-success">0</span><?php endif; ?></td>
                            <td data-label="Avg. time" class="text-end"><?= $r['loi'] ? gmdate((int) $r['loi'] >= 3600 ? 'G\h i\m' : 'i\m s\s', (int) $r['loi']) : '–' ?></td>
                            <td data-label="Cost / complete" class="text-end"><?= (int) $r['c'] > 0 ? e($sym . number_format($r['cpc'], 2)) : '–' ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                </div>
                <p class="small text-muted mt-3 mb-0"><i class="ri-lightbulb-line"></i> Cost uses the vendor CPI you set when assigning a project. Avg. time is from entry to complete. Fraud flags: speeders (complete in under <?= (int) $minSec ?> s), IP changed during the survey, and security terminates.</p>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>
<?php include __DIR__ . '/footer.php'; ?>
