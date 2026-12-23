<?php
/* Invoice of any sale (a sold dashboard, a plugin or anything else), PrimeBzr only: /store-invoice?n=<number>&t=<token>. Print / save as PDF. */
require_once __DIR__ . '/dashboard/db.php';
header('X-Robots-Tag: noindex, nofollow');
$n = (string) ($_GET['n'] ?? '');
$t = (string) ($_GET['t'] ?? '');
$inv = !pb_licensed() && preg_match('/^[a-f0-9]{32}$/', $t) ? db_rows('SELECT * FROM store_invoices WHERE number = ?', 's', [$n]) : [];
if (!$inv || !hash_equals($inv[0]['token'], $t)) {
    http_response_code(404);
    exit('Invoice not found.');
}
$inv = $inv[0];
$lic = (int) $inv['license_id'] > 0 ? db_rows('SELECT * FROM licenses WHERE id = ?', 'i', [(int) $inv['license_id']]) : [];
$lic = $lic ? $lic[0] : ['buyer_name' => '', 'buyer_email' => '', 'buyer_phone' => '', 'domain' => '', 'lic_key' => ''];
// The customer: what was typed on the invoice, else the license buyer (older invoices).
$billName = (string) ($inv['bill_name'] ?? '') !== '' ? $inv['bill_name'] : $lic['buyer_name'];
$billInfo = array_filter([
    (string) ($inv['bill_email'] ?? '') !== '' ? $inv['bill_email'] : $lic['buyer_email'],
    (string) ($inv['bill_phone'] ?? '') !== '' ? $inv['bill_phone'] : $lic['buyer_phone'],
    $lic['domain'],
]);
$billAddr = (string) ($inv['bill_address'] ?? '');
$billGstin = (string) ($inv['bill_gstin'] ?? '');
$items = json_decode((string) ($inv['items_json'] ?? ''), true);
if (!is_array($items) || !$items) {
    $items = [[$inv['item'], 1, (float) $inv['amount']]];
}
$total = 0.0;
foreach ($items as $it) {
    $total += (float) $it[1] * (float) $it[2];
}
$total = round($total, 2);
$unpaid = ($inv['status'] ?? 'paid') === 'unpaid';
$cd = db_rows('SELECT companyname, address1, address2, emailid, callnumber FROM contactdetails WHERE id = 1');
$cd = $cd ? $cd[0] : [];
$seller = (string) (setting('invoice_name') ?: ($cd['companyname'] ?? setting('site_name')));
$addr = (string) (setting('invoice_address') ?: trim(($cd['address1'] ?? '') . "\n" . ($cd['address2'] ?? '')));
$gstin = (string) setting('invoice_gstin');
$pct = max(0, min(28, (float) setting('invoice_gst_pct')));
// Prices include GST: show the split.
$base = $pct > 0 ? round($total / (1 + $pct / 100), 2) : $total;
$tax = round($total - $base, 2);
$cur = (string) ($inv['currency'] ?? '') ?: 'INR';
$m = function ($v) use ($cur) { return fmt_money((float) $v, $cur, 2); };
$q = function ($v) { return rtrim(rtrim(number_format((float) $v, 2), '0'), '.'); };
?><!DOCTYPE html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow">
<title>Invoice <?= e($inv['number']) ?></title>
<style>
*{box-sizing:border-box}body{margin:0;background:#f3f4f6;font:14px/1.5 system-ui,-apple-system,Segoe UI,Roboto,Arial,sans-serif;color:#111827}
.p{max-width:800px;margin:24px auto;background:#fff;padding:40px;border-radius:10px;box-shadow:0 2px 12px rgba(0,0,0,.06)}
.top{display:flex;justify-content:space-between;gap:20px;flex-wrap:wrap;border-bottom:2px solid #4f46e5;padding-bottom:18px;margin-bottom:18px}
h1{margin:0;font-size:26px;color:#4f46e5}.mut{color:#6b7280}.r{text-align:right}
.st{display:inline-block;margin-left:8px;padding:2px 10px;border-radius:20px;font-size:12px;font-weight:700;vertical-align:middle}.st.ok{background:#dcfce7;color:#166534}.st.no{background:#fee2e2;color:#991b1b}
.tw{overflow-x:auto}table{width:100%;border-collapse:collapse;margin:18px 0}th,td{padding:10px;border-bottom:1px solid #e5e7eb;text-align:left}th{background:#f9fafb;font-size:12px;text-transform:uppercase;color:#6b7280}
.tot td{border:0;padding:4px 10px}.big td{font-size:17px;font-weight:700;border-top:2px solid #111827}
.bar{max-width:800px;margin:16px auto 0;display:flex;gap:8px;justify-content:flex-end}.bar button{background:#4f46e5;color:#fff;border:0;border-radius:8px;padding:10px 18px;font:600 14px system-ui;cursor:pointer}
@media print{body{background:#fff}.p{box-shadow:none;margin:0;padding:20px}.bar{display:none}}
@media(max-width:600px){.p{padding:20px;margin:0;border-radius:0}th,td{padding:8px 6px}}
</style></head><body>
<div class="bar"><button onclick="window.print()">Print / Save as PDF</button></div>
<div class="p">
    <div class="top">
        <div><h1>Invoice <span class="st <?= $unpaid ? 'no' : 'ok' ?>"><?= $unpaid ? 'UNPAID' : 'PAID' ?></span></h1><div class="mut"><?= e($inv['number']) ?><br>Date: <?= e(date('d M Y', (int) ($inv['invoice_date'] ?: $inv['created_at']))) ?></div></div>
        <div class="r"><b><?= e($seller) ?></b><br><span class="mut"><?= nl2br(e($addr)) ?><?= $gstin !== '' ? '<br>GSTIN: ' . e($gstin) : '' ?><?= !empty($cd['emailid']) ? '<br>' . e($cd['emailid']) : '' ?></span></div>
    </div>
    <div><span class="mut">Bill to</span><br><b><?= e($billName) ?></b><br><span class="mut"><?= $billAddr !== '' ? nl2br(e($billAddr)) . '<br>' : '' ?><?= e(implode(' · ', $billInfo)) ?><?= $billGstin !== '' ? '<br>GSTIN: ' . e($billGstin) : '' ?><?= $lic['lic_key'] !== '' ? '<br>License ' . e($lic['lic_key']) : '' ?></span></div>
    <div class="tw"><table>
        <thead><tr><th>Item</th><th class="r">Qty</th><th class="r">Rate</th><th class="r">Amount</th></tr></thead>
        <tbody>
        <?php foreach ($items as $it): ?>
            <tr><td><?= e($it[0]) ?></td><td class="r"><?= e($q($it[1])) ?></td><td class="r"><?= $m($it[2]) ?></td><td class="r"><?= $m((float) $it[1] * (float) $it[2]) ?></td></tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
    <table class="tot">
        <?php if ($pct > 0): ?><tr><td class="r mut">Taxable value</td><td class="r" style="width:160px"><?= $m($base) ?></td></tr><tr><td class="r mut">GST <?= e($q($pct)) ?>%</td><td class="r"><?= $m($tax) ?></td></tr><?php endif; ?>
        <tr class="big"><td class="r"><?= $unpaid ? 'Total due' : 'Total paid' ?></td><td class="r" style="width:160px"><?= $m($total) ?></td></tr>
    </table>
    <?php if ($inv['note'] !== ''): ?><p><?= nl2br(e($inv['note'])) ?></p><?php endif; ?>
    <p class="mut"><?= $unpaid ? 'Payment pending.' : 'Paid via ' . e($inv['paid_via'] ?: '—') . ($inv['ref'] !== '' ? ' · Ref ' . e($inv['ref']) : '') . '.' ?> Thank you for your business.</p>
</div>
</body></html>
