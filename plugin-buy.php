<?php
/**
 * Buy a plugin for a sold copy of the dashboard (PrimeBzr only).
 * The copy's Plugins page links here: /plugin-buy?key=PBZ-...&slug=...&back=<their plugins page>
 *   POST action=order  -> Razorpay order    POST action=verify -> checks the signature, gives the plugin
 */
require_once __DIR__ . '/dashboard/db.php';
header('X-Robots-Tag: noindex, nofollow');
if (pb_licensed()) {
    http_response_code(404);
    exit;
}

$key = strtoupper(trim((string) ($_REQUEST['key'] ?? '')));
$slug = (string) ($_REQUEST['slug'] ?? '');
$back = (string) ($_REQUEST['back'] ?? '');
if (!preg_match('#^https?://[^\s"<>]+$#i', $back)) {
    $back = '';
}
$lic = preg_match('/^PBZ-[A-Z0-9-]{4,30}$/', $key) ? db_rows("SELECT * FROM licenses WHERE lic_key = ? AND status = 'active'", 's', [$key]) : [];
$lic = $lic ? $lic[0] : null;
$plugin = $lic && pb_slug_ok($slug) ? db_rows("SELECT * FROM plugins WHERE slug = ? AND status = 'live'", 's', [$slug]) : [];
$plugin = $plugin ? $plugin[0] : null;
$paid = $plugin && $plugin['price_type'] !== 'free' && (int) $plugin['price'] > 0;
$grant = $lic && $plugin ? db_rows('SELECT expires_at FROM plugin_grants WHERE license_id = ? AND plugin_id = ?', 'ii', [(int) $lic['id'], (int) $plugin['id']]) : [];
$ownedForever = $grant && (int) $grant[0]['expires_at'] === 0;

function pbuy_reply(array $d)
{
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($d);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (!$lic || !$plugin || !$paid) {
        pbuy_reply(['status' => 'error', 'message' => 'This plugin cannot be bought here.']);
    }
    if (!razorpay_on()) {
        pbuy_reply(['status' => 'error', 'message' => 'Online payment is off right now. Please contact us to buy this plugin.']);
    }
    $act = input($_POST, 'action', 10);
    if ($act === 'order') {
        if ($ownedForever) {
            pbuy_reply(['status' => 'error', 'message' => 'You already own this plugin.']);
        }
        if (rate_limited('pbuy_order', 20, 3600)) {
            pbuy_reply(['status' => 'error', 'message' => 'Too many tries. Please wait a little.']);
        }
        $amount = (int) $plugin['price'];
        list($code, $order) = razorpay_api('POST', 'orders', [
            'amount' => $amount * 100, 'currency' => 'INR', 'receipt' => 'plg_' . (int) $lic['id'] . '_' . time(),
            'notes' => ['license' => $lic['lic_key'], 'plugin' => $plugin['slug']],
        ]);
        if ($code !== 200 || empty($order['id'])) {
            error_log('[PrimeBzr] Razorpay plugin order failed: HTTP ' . $code . ' ' . json_encode($order));
            pbuy_reply(['status' => 'error', 'message' => 'Could not start the payment. Please try again.']);
        }
        db_exec("INSERT INTO plugin_orders (license_id, plugin_id, order_id, amount, price_type, status, created_at) VALUES (?, ?, ?, ?, ?, 'started', ?)",
            'iisisi', [(int) $lic['id'], (int) $plugin['id'], $order['id'], $amount, $plugin['price_type'], time()]);
        pbuy_reply(['status' => 'ok', 'key' => trim((string) setting('razorpay_key_id')), 'order_id' => $order['id'], 'amount' => $amount * 100, 'currency' => 'INR',
            'name' => (string) setting('site_name'), 'description' => $plugin['name'] . ' · ' . pb_plugin_price_label($plugin),
            'prefill' => ['name' => (string) $lic['buyer_name'], 'email' => (string) $lic['buyer_email'], 'contact' => (string) $lic['buyer_phone']]]);
    }
    if ($act === 'verify') {
        $orderId = input($_POST, 'razorpay_order_id', 64);
        $paymentId = input($_POST, 'razorpay_payment_id', 64);
        $sig = input($_POST, 'razorpay_signature', 128);
        $mine = db_value('SELECT id FROM plugin_orders WHERE order_id = ? AND license_id = ?', 'si', [$orderId, (int) $lic['id']]);
        $expected = hash_hmac('sha256', $orderId . '|' . $paymentId, trim((string) setting('razorpay_key_secret')));
        if (!$mine || $sig === '' || !hash_equals($expected, $sig)) {
            log_activity('payment_bad_signature', 'Plugin order ' . $orderId);
            pbuy_reply(['status' => 'error', 'message' => 'We could not verify this payment. If money was taken, send us the payment ID ' . $paymentId . '.']);
        }
        plugin_order_activate($orderId, $paymentId); // null when the webhook was a moment faster: still fine
        $ok = db_value('SELECT status FROM plugin_orders WHERE order_id = ?', 's', [$orderId]) === 'paid';
        pbuy_reply($ok ? ['status' => 'ok', 'message' => 'Payment received. Go back to your dashboard and click Install.'] : ['status' => 'error', 'message' => 'Payment could not be applied. Please contact us.']);
    }
    pbuy_reply(['status' => 'error', 'message' => 'Unknown action.']);
}

$title = $plugin ? $plugin['name'] : 'Plugin';
?><!DOCTYPE html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow">
<title>Buy <?= e($title) ?></title>
<style>
*{box-sizing:border-box}body{margin:0;min-height:100vh;display:flex;align-items:center;justify-content:center;font:16px/1.5 system-ui,-apple-system,Segoe UI,Roboto,Arial,sans-serif;background:linear-gradient(135deg,#eef2ff,#f8fafc);color:#1f2937;padding:20px}
.c{background:#fff;border-radius:16px;box-shadow:0 8px 30px rgba(0,0,0,.07);padding:32px;max-width:460px;width:100%}
.i{width:64px;height:64px;border-radius:14px;background:#eef2ff;display:flex;align-items:center;justify-content:center;overflow:hidden;margin-bottom:14px;font-size:30px}
.i img{width:64px;height:64px;object-fit:cover}h1{font-size:22px;margin:0 0 6px}p{color:#6b7280;margin:0 0 14px}.pr{font-size:26px;font-weight:700;color:#111827;margin:8px 0 18px}
.b{display:block;width:100%;text-align:center;background:#4f46e5;color:#fff;border:0;border-radius:10px;padding:14px;font:600 16px system-ui,sans-serif;cursor:pointer;text-decoration:none}
.b[disabled]{opacity:.6}.s{background:#eef2ff;color:#4338ca;margin-top:10px}.m{margin-top:14px;padding:10px 12px;border-radius:8px;display:none}.ok{background:#ecfdf5;color:#065f46}.er{background:#fef2f2;color:#991b1b}
</style></head><body><div class="c">
<?php if (!$lic || !$plugin): ?>
    <h1>Link not valid</h1><p>This buy link is not valid (or the license is switched off). Please open it again from the Plugins page of your dashboard.</p>
<?php else: ?>
    <div class="i"><?= $plugin['icon'] !== '' ? '<img src="' . e(storage_url($plugin['icon'])) . '" alt="">' : '🧩' ?></div>
    <h1><?= e($plugin['name']) ?></h1>
    <p><?= e($plugin['summary']) ?></p>
    <?php if ((string) $plugin['description'] !== ''): ?><p style="font-size:14px"><?= nl2br(e($plugin['description'])) ?></p><?php endif; ?>
    <div class="pr"><?= e(pb_plugin_price_label($plugin)) ?></div>
    <p style="font-size:13px">For license <b><?= e($lic['lic_key']) ?></b> (<?= e($lic['buyer_name']) ?><?= $lic['domain'] !== '' ? ', ' . e($lic['domain']) : '' ?>).
    <?php if ($grant && (int) $grant[0]['expires_at'] > time()): ?><br>Active until <?= e(fmt_date((int) $grant[0]['expires_at'])) ?>. Paying now adds more time.<?php endif; ?></p>
    <?php if (!$paid || $ownedForever): ?>
        <div class="m ok" style="display:block"><?= $ownedForever ? 'You already own this plugin.' : 'This plugin is free.' ?> Go back to your dashboard and click Install.</div>
    <?php elseif (!razorpay_on()): ?>
        <div class="m er" style="display:block">Online payment is off right now. Please contact <?= e(setting('support_email')) ?> to buy this plugin.</div>
    <?php else: ?>
        <button class="b" id="pay">Pay <?= e('₹' . number_format((int) $plugin['price'])) ?></button>
    <?php endif; ?>
    <div class="m" id="msg"></div>
    <?php if ($back !== ''): ?><a class="b s" href="<?= e($back) ?>">Back to my dashboard</a><?php endif; ?>
<?php endif; ?>
</div>
<?php if ($lic && $plugin && $paid && !$ownedForever && razorpay_on()): ?>
<script src="https://checkout.razorpay.com/v1/checkout.js"></script>
<script>
(function () {
    var btn = document.getElementById('pay'), msg = document.getElementById('msg');
    var base = {key: <?= json_encode($key) ?>, slug: <?= json_encode($slug) ?>};
    function say(t, ok) { msg.textContent = t; msg.className = 'm ' + (ok ? 'ok' : 'er'); msg.style.display = 'block'; }
    function post(data) {
        var fd = new FormData(); Object.keys(base).forEach(function (k) { fd.append(k, base[k]); }); Object.keys(data).forEach(function (k) { fd.append(k, data[k]); });
        return fetch(location.pathname, {method: 'POST', body: fd, credentials: 'same-origin'}).then(function (r) { return r.json(); });
    }
    btn.addEventListener('click', function () {
        btn.disabled = true;
        post({action: 'order'}).then(function (o) {
            if (o.status !== 'ok') { say(o.message); btn.disabled = false; return; }
            var rz = new Razorpay({key: o.key, order_id: o.order_id, amount: o.amount, currency: o.currency, name: o.name, description: o.description, prefill: o.prefill,
                handler: function (r) {
                    say('Checking the payment…', true);
                    post({action: 'verify', razorpay_order_id: r.razorpay_order_id, razorpay_payment_id: r.razorpay_payment_id, razorpay_signature: r.razorpay_signature})
                        .then(function (v) { say(v.message, v.status === 'ok'); if (v.status === 'ok') { btn.style.display = 'none'; } else { btn.disabled = false; } });
                },
                modal: {ondismiss: function () { btn.disabled = false; }}});
            rz.open();
        }).catch(function () { say('Network problem. Please try again.'); btn.disabled = false; });
    });
})();
</script>
<?php endif; ?>
</body></html>
