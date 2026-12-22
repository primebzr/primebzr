<?php
/* Public, read-only progress page of one project for the agency's client: /report?t=<token>. Pro only. */
require_once __DIR__ . '/dashboard/db.php';
header('X-Robots-Tag: noindex, nofollow');
$token = (string) ($_GET['t'] ?? '');
$project = null;
if (preg_match('/^[a-f0-9]{32}$/', $token)) {
    $r = db_rows("SELECT p.pid, p.pname, p.cname, p.status, p.login_id, u.company, u.name, u.timezone FROM project p JOIN loginadmin u ON u.id = p.login_id AND u.status = 1 WHERE p.share_token = ?", 's', [$token]);
    if ($r && is_pro((int) $r[0]['login_id'])) {
        $project = $r[0];
    }
}
if (!$project) {
    http_response_code(404);
}
$site = setting('site_name');
if ($project) {
    $uid = (int) $project['login_id'];
    $pid = (string) $project['pid'];
    $tz = valid_timezone((string) $project['timezone']) ? $project['timezone'] : 'Asia/Kolkata';
    date_default_timezone_set($tz);
    $links = db_rows('SELECT s.id, s.countryName, s.target, SUM(a.result = 1) c, SUM(a.result = 0) live
        FROM surveylinks s LEFT JOIN assign a ON a.project_link_id = s.id AND a.login_id = s.login_id
        WHERE s.pid = ? AND s.login_id = ? GROUP BY s.id, s.countryName, s.target ORDER BY s.id', 'si', [$pid, $uid]);
    $target = 0;
    $done = 0;
    foreach ($links as $l) { $target += (int) $l['target']; $done += (int) $l['c']; }
    $pct = $target > 0 ? min(100, (int) round($done * 100 / $target)) : 0;
    $days = [];
    for ($i = 13; $i >= 0; $i--) { $days[date('Y-m-d', strtotime("-$i days"))] = 0; }
    $since = strtotime(array_keys($days)[0] . ' 00:00:00');
    foreach (db_rows('SELECT created_ts FROM assign WHERE pid = ? AND login_id = ? AND result = 1 AND created_ts >= ?', 'sii', [$pid, $uid, $since]) as $x) {
        $d = date('Y-m-d', (int) $x['created_ts']);
        if (isset($days[$d])) { $days[$d]++; }
    }
    $maxDay = max(1, max($days));
    $today = $days[date('Y-m-d')];
    $last = (int) db_value('SELECT MAX(updated_ts) FROM assign WHERE pid = ? AND login_id = ? AND result = 1', 'si', [$pid, $uid]);
    $agency = trim((string) $project['company']) !== '' ? $project['company'] : $project['name'];
    $statusText = ['live' => ['Live', '#0ab39c'], 'paused' => ['Paused', '#f7b84b'], 'closed' => ['Closed', '#878a99'], 'pending' => ['Starting soon', '#299cdb']][$project['status']] ?? ['Live', '#0ab39c'];
}
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<meta http-equiv="refresh" content="300">
<title><?= $project ? e($project['pname']) . ' · Live progress' : 'Link not available' ?></title>
<style>
*{box-sizing:border-box}body{margin:0;font-family:Inter,Segoe UI,Arial,sans-serif;background:#f3f5fa;color:#1f2937}
.wrap{max-width:900px;margin:0 auto;padding:24px 16px 40px}
.head{background:linear-gradient(135deg,#405189,#6559cc);color:#fff;border-radius:18px;padding:24px;display:flex;flex-wrap:wrap;gap:16px;justify-content:space-between;align-items:center}
.head h1{margin:6px 0 4px;font-size:24px}.head .sub{opacity:.85;font-size:14px}.pill{display:inline-flex;align-items:center;gap:6px;background:rgba(255,255,255,.16);padding:4px 10px;border-radius:999px;font-size:12px;font-weight:600}
.dot{width:8px;height:8px;border-radius:50%;display:inline-block}
.ring{--p:0;width:120px;height:120px;border-radius:50%;background:conic-gradient(#fde047 calc(var(--p)*1%),rgba(255,255,255,.18) 0);display:grid;place-items:center}
.ring div{width:94px;height:94px;border-radius:50%;background:#4b55a8;display:grid;place-items:center;text-align:center;font-weight:700;font-size:22px;line-height:1.1}.ring small{display:block;font-size:11px;font-weight:500;opacity:.8}
.cards{display:grid;grid-template-columns:repeat(3,1fr);gap:12px;margin:16px 0}
.card{background:#fff;border-radius:14px;padding:16px;box-shadow:0 2px 10px rgba(0,0,0,.04)}.k{font-size:12px;color:#6b7280;text-transform:uppercase;letter-spacing:.4px}.v{font-size:26px;font-weight:700;margin-top:4px}
h2{font-size:16px;margin:0 0 12px}
.row{display:flex;justify-content:space-between;font-size:14px;margin-bottom:4px}.bar{height:8px;border-radius:8px;background:#eef0f6;overflow:hidden;margin-bottom:14px}.bar i{display:block;height:100%;background:#405189;border-radius:8px}
.chart{display:flex;align-items:flex-end;gap:6px;height:150px;padding-top:10px}.chart div{flex:1;display:flex;flex-direction:column;align-items:center;gap:4px;height:100%;justify-content:flex-end}
.chart b{width:100%;background:linear-gradient(#6559cc,#405189);border-radius:6px 6px 2px 2px;min-height:2px}.chart span{font-size:10px;color:#6b7280}.chart em{font-size:10px;font-style:normal;color:#374151}
.foot{text-align:center;color:#9ca3af;font-size:12px;margin-top:18px}
.none{max-width:460px;margin:80px auto;background:#fff;border-radius:16px;padding:32px;text-align:center;box-shadow:0 4px 16px rgba(0,0,0,.06)}
@media (max-width:600px){.cards{grid-template-columns:1fr 1fr}.cards .card:last-child{grid-column:1/-1}.head h1{font-size:20px}.ring{width:96px;height:96px}.ring div{width:76px;height:76px;font-size:18px}.chart span{display:none}}
</style>
</head>
<body>
<?php if (!$project): ?>
<div class="none"><h1 style="font-size:20px;margin:0 0 8px">This link is not available</h1><p style="color:#6b7280;margin:0">The link was switched off or is wrong. Please ask the agency that shared it for a new one.</p></div>
<?php else: ?>
<div class="wrap">
    <div class="head">
        <div>
            <span class="pill"><span class="dot" style="background:<?= e($statusText[1]) ?>"></span><?= e($statusText[0]) ?></span>
            <h1><?= e($project['pname']) ?></h1>
            <div class="sub"><?= $project['cname'] !== '' ? 'For ' . e($project['cname']) . ' · ' : '' ?>by <?= e($agency) ?></div>
        </div>
        <div class="ring" style="--p:<?= $pct ?>"><div><?= $target > 0 ? $pct . '%' : number_format($done) ?><small><?= $target > 0 ? 'of target' : 'completes' ?></small></div></div>
    </div>
    <div class="cards">
        <div class="card"><div class="k">Completes</div><div class="v"><?= number_format($done) ?></div></div>
        <div class="card"><div class="k">Target</div><div class="v"><?= $target > 0 ? number_format($target) : '–' ?></div></div>
        <div class="card"><div class="k">Today</div><div class="v"><?= number_format($today) ?></div></div>
    </div>
    <div class="card" style="margin-bottom:12px">
        <h2>Progress by country</h2>
        <?php foreach ($links as $l): $t = (int) $l['target']; $c = (int) $l['c']; $p = $t > 0 ? min(100, (int) round($c * 100 / $t)) : 0; ?>
            <div class="row"><span><?= e($l['countryName'] !== '' ? $l['countryName'] : 'Survey link') ?></span><span><b><?= number_format($c) ?></b><?= $t > 0 ? ' / ' . number_format($t) : '' ?></span></div>
            <div class="bar"><i style="width:<?= max(2, $p) ?>%"></i></div>
        <?php endforeach; ?>
    </div>
    <div class="card">
        <h2>Completes per day (last 14 days)</h2>
        <div class="chart">
            <?php foreach ($days as $d => $n): ?>
                <div title="<?= e(date('d M', strtotime($d))) ?>: <?= $n ?>"><em><?= $n ?: '' ?></em><b style="height:<?= max(2, (int) round($n * 100 / $maxDay)) ?>%"></b><span><?= e(date('d', strtotime($d))) ?></span></div>
            <?php endforeach; ?>
        </div>
    </div>
    <div class="foot">Updated <?= e(date('d M Y, h:i A')) ?><?= $last ? ' · last complete ' . e(date('d M, h:i A', $last)) : '' ?> · refreshes every 5 minutes · powered by <?= e($site) ?></div>
</div>
<?php endif; ?>
</body>
</html>
