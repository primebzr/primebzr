<?php
/* Pro: printable invoice for a project (completes x client CPI per country link). Save as PDF from the browser. */
require __DIR__ . '/db.php';
require_login();
if (!is_pro()) {
    safe_redirect(app_url('client-links'));
}
$uid = current_user_id();
$pid = input($_GET, 'pid', 50);
$project = db_rows('SELECT pid, pname, cname FROM project WHERE pid = ? AND login_id = ?', 'si', [$pid, $uid]);
if (!$project) {
    flash('error', 'Project not found.');
    safe_redirect(app_url('client-links'));
}
$project = $project[0];
$acc = current_account();
$cur = region_current()['cpi_currency'];

$from = list_parse_day($_GET['from'] ?? '');
$to = list_parse_day($_GET['to'] ?? '');
$fromTs = $from ?: 0;
$toTs = $to ? strtotime('+1 day', $to) : 2147483647;
$invNo = input($_GET, 'no', 40);
if ($invNo === '') {
    $invNo = 'INV-' . $project['pid'] . '-' . date('ymd');
}
$invDate = list_parse_day($_GET['date'] ?? '') ?: strtotime('today');
$billTo = input($_GET, 'bill_to', 200);
if ($billTo === '') {
    $billTo = (string) $project['cname'];
}
$billAddr = trim(mb_substr((string) ($_GET['bill_addr'] ?? ''), 0, 400));
$taxName = input($_GET, 'tax_name', 20) ?: 'Tax';
$taxPct = max(0, min(50, (float) ($_GET['tax'] ?? 0)));
$notes = trim(mb_substr((string) ($_GET['notes'] ?? ''), 0, 600));

$lines = db_rows('SELECT s.id, s.countryName, CAST(s.cpi AS DECIMAL(10,2)) cpi, COUNT(a.id) c
    FROM surveylinks s
    LEFT JOIN assign a ON a.project_link_id = s.id AND a.login_id = s.login_id AND a.result = 1 AND a.created_ts >= ? AND a.created_ts < ?
    WHERE s.pid = ? AND s.login_id = ?
    GROUP BY s.id, s.countryName, s.cpi ORDER BY s.id', 'iisi', [$fromTs, $toTs, $pid, $uid]);
$sub = 0;
foreach ($lines as &$l) {
    $l['amount'] = (float) $l['cpi'] * (int) $l['c'];
    $sub += $l['amount'];
}
unset($l);
$tax = round($sub * $taxPct / 100, 2);
$total = $sub + $tax;
$m = function ($v) use ($cur) { return fmt_money($v, $cur, 2); };
$sellerName = trim((string) ($acc['company'] ?? '')) !== '' ? $acc['company'] : ($acc['name'] ?? '');
log_activity('invoice_viewed', 'PID ' . $pid);
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?= e($invNo) ?> · <?= e($project['pname']) ?></title>
<style>
*{box-sizing:border-box}body{margin:0;font-family:Inter,Segoe UI,Arial,sans-serif;background:#eef1f6;color:#1f2937;font-size:14px}
.bar{max-width:860px;margin:16px auto 0;background:#fff;border-radius:14px;padding:14px 16px;box-shadow:0 4px 16px rgba(0,0,0,.06)}
.bar form{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:10px}.bar label{font-size:12px;color:#6b7280;display:block}
.bar input,.bar textarea{width:100%;padding:8px 10px;border:1px solid #d1d5db;border-radius:8px;font:inherit}.bar textarea{resize:vertical}
.bar .wide{grid-column:span 2}.bar .full{grid-column:1/-1}.bar .acts{display:flex;gap:8px;justify-content:flex-end;grid-column:1/-1}
.btn{border:0;border-radius:9px;padding:9px 16px;font-weight:600;cursor:pointer;font:inherit;font-weight:600}.btn-p{background:#405189;color:#fff}.btn-l{background:#eef1f6;color:#1f2937;text-decoration:none}
.sheet{max-width:860px;margin:16px auto 40px;background:#fff;border-radius:14px;padding:44px 48px;box-shadow:0 4px 16px rgba(0,0,0,.06)}
.top{display:flex;justify-content:space-between;gap:24px;align-items:flex-start;border-bottom:2px solid #405189;padding-bottom:18px}
h1{margin:0;font-size:28px;letter-spacing:1px;color:#405189}.muted{color:#6b7280}.small{font-size:12px}
.meta{text-align:right}.meta b{display:inline-block;min-width:90px}
.parties{display:grid;grid-template-columns:1fr 1fr;gap:24px;margin:22px 0}.parties h4{margin:0 0 6px;font-size:12px;text-transform:uppercase;letter-spacing:.5px;color:#6b7280}
table{width:100%;border-collapse:collapse}th{background:#f3f5fa;text-align:left;font-size:12px;text-transform:uppercase;letter-spacing:.4px;color:#4b5563;padding:10px}
td{padding:10px;border-bottom:1px solid #eef0f4}.r{text-align:right}
.tot{margin-left:auto;width:300px;margin-top:14px}.tot td{border:0;padding:6px 10px}.tot .g td{border-top:2px solid #1f2937;font-size:17px;font-weight:700}
.notes{margin-top:26px;padding:14px;background:#f8fafc;border-radius:10px;white-space:pre-line}
@media (max-width:640px){.bar form{grid-template-columns:1fr 1fr}.sheet{padding:22px 18px}.parties{grid-template-columns:1fr}.top{flex-direction:column}.meta{text-align:left}}
@media print{body{background:#fff}.bar{display:none}.sheet{box-shadow:none;margin:0;max-width:none;border-radius:0;padding:0}@page{margin:16mm}}
</style>
</head>
<body>
<div class="bar">
    <form method="get">
        <input type="hidden" name="pid" value="<?= e($pid) ?>">
        <div><label>Invoice no.</label><input name="no" value="<?= e($invNo) ?>"></div>
        <div><label>Invoice date</label><input type="date" name="date" value="<?= e(date('Y-m-d', $invDate)) ?>"></div>
        <div><label>Completes from</label><input type="date" name="from" value="<?= $from ? e(date('Y-m-d', $from)) : '' ?>"></div>
        <div><label>Completes to</label><input type="date" name="to" value="<?= $to ? e(date('Y-m-d', $to)) : '' ?>"></div>
        <div class="wide"><label>Bill to</label><input name="bill_to" value="<?= e($billTo) ?>"></div>
        <div><label>Tax name</label><input name="tax_name" value="<?= e($taxName) ?>" placeholder="GST / VAT"></div>
        <div><label>Tax %</label><input type="number" step="0.01" min="0" max="50" name="tax" value="<?= e((string) $taxPct) ?>"></div>
        <div class="wide"><label>Client address (optional)</label><textarea name="bill_addr" rows="2"><?= e_textarea($billAddr) ?></textarea></div>
        <div class="wide"><label>Notes / payment details (optional)</label><textarea name="notes" rows="2"><?= e_textarea($notes) ?></textarea></div>
        <div class="acts"><a class="btn btn-l" href="<?= e(app_url('client-links')) ?>">Back</a><button class="btn btn-l" type="submit">Update</button><button class="btn btn-p" type="button" onclick="window.print()">Print / Save as PDF</button></div>
    </form>
</div>
<div class="sheet">
    <div class="top">
        <div>
            <h1>INVOICE</h1>
            <div style="margin-top:10px;font-weight:700;font-size:16px"><?= e($sellerName) ?></div>
            <div class="muted"><?= e($acc['email'] ?? '') ?><?= !empty($acc['phone']) ? ' · ' . e($acc['phone']) : '' ?></div>
        </div>
        <div class="meta">
            <div><b>Invoice no.</b> <?= e($invNo) ?></div>
            <div><b>Date</b> <?= e(fmt_date($invDate)) ?></div>
            <div><b>Project</b> <?= e($project['pid']) ?></div>
            <?php if ($from || $to): ?><div><b>Period</b> <?= $from ? e(fmt_date($from)) : '…' ?> – <?= $to ? e(fmt_date($to)) : 'today' ?></div><?php endif; ?>
        </div>
    </div>
    <div class="parties">
        <div><h4>Bill to</h4><div style="font-weight:600"><?= e($billTo) ?></div><?php if ($billAddr !== ''): ?><div class="muted" style="white-space:pre-line"><?= e($billAddr) ?></div><?php endif; ?></div>
        <div><h4>For</h4><div style="font-weight:600"><?= e($project['pname']) ?></div><div class="muted">Completed survey interviews</div></div>
    </div>
    <table>
        <thead><tr><th>Description</th><th class="r">Completes</th><th class="r">Rate (CPI)</th><th class="r">Amount</th></tr></thead>
        <tbody>
        <?php foreach ($lines as $l): ?>
            <tr><td><?= e($project['pname']) ?><?= $l['countryName'] !== '' ? ' · ' . e($l['countryName']) : '' ?></td><td class="r"><?= number_format((int) $l['c']) ?></td><td class="r"><?= e($m($l['cpi'])) ?></td><td class="r"><?= e($m($l['amount'])) ?></td></tr>
        <?php endforeach; ?>
        <?php if (!$lines): ?><tr><td colspan="4" class="muted">No survey links on this project.</td></tr><?php endif; ?>
        </tbody>
    </table>
    <table class="tot">
        <tr><td>Subtotal</td><td class="r"><?= e($m($sub)) ?></td></tr>
        <?php if ($taxPct > 0): ?><tr><td><?= e($taxName) ?> (<?= e((string) $taxPct) ?>%)</td><td class="r"><?= e($m($tax)) ?></td></tr><?php endif; ?>
        <tr class="g"><td>Total</td><td class="r"><?= e($m($total)) ?></td></tr>
    </table>
    <?php if ($notes !== ''): ?><div class="notes"><?= e($notes) ?></div><?php endif; ?>
    <p class="small muted" style="margin-top:30px">Counts are completes recorded for this project<?= $from || $to ? ' in the period above' : '' ?>. Generated with <?= e(setting('site_name')) ?>.</p>
</div>
</body>
</html>
