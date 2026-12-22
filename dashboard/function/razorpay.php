<?php
/*
 * Online payment with Razorpay (India, INR). Only works when the Super Admin switched it on in Site Settings > Payment.
 *   POST action=order  plan=basic|pro           -> creates a Razorpay order, returns checkout options
 *   POST action=verify razorpay_order_id, razorpay_payment_id, razorpay_signature -> checks the signature, switches the plan on
 */
require __DIR__ . '/../db.php';
header('Content-Type: application/json; charset=utf-8');

function rzp_reply(array $data, $code = 200)
{
    http_response_code($code);
    echo json_encode($data);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || !is_logged_in() || !empty($_SESSION['user']['partner_id'])) {
    rzp_reply(['status' => 'error', 'message' => 'Please log in again.'], 403);
}
if (!razorpay_on()) {
    rzp_reply(['status' => 'error', 'message' => 'Online payment is not available right now. Please use UPI / bank transfer.']);
}
if (is_impersonating()) {
    rzp_reply(['status' => 'error', 'message' => 'The Super Admin cannot pay for a customer.']);
}
$acc = current_account();
$uid = (int) $acc['id'];
$action = input($_POST, 'action', 10);

if ($action === 'order') {
    $plan = strtolower(input($_POST, 'plan', 10));
    if (!in_array($plan, ['basic', 'pro'], true)) {
        rzp_reply(['status' => 'error', 'message' => 'Please choose a plan.']);
    }
    if (rate_limited('rzp_order:' . $uid, 20, 3600)) {
        rzp_reply(['status' => 'error', 'message' => 'Too many tries. Please wait a little.']);
    }
    $amount = (int) plan_price($plan, 'INR');
    if ($amount <= 0) {
        rzp_reply(['status' => 'error', 'message' => 'This plan has no price set.']);
    }
    list($code, $order) = razorpay_api('POST', 'orders', [
        'amount' => $amount * 100,
        'currency' => 'INR',
        'receipt' => 'pb_' . $uid . '_' . time(),
        'notes' => ['user_id' => (string) $uid, 'plan' => $plan, 'email' => (string) $acc['email']],
    ]);
    if ($code !== 200 || empty($order['id'])) {
        error_log('[PrimeBzr] Razorpay order failed: HTTP ' . $code . ' ' . json_encode($order));
        rzp_reply(['status' => 'error', 'message' => 'Could not start the payment. Please try again or use UPI / bank transfer.']);
    }
    $now = time();
    $created = legacy_now();
    $email = (string) $acc['email'];
    $country = (string) ($acc['country'] ?? 'IN');
    db_exec("INSERT INTO payments (email, plan, payment_id, created_at, timestamp, status, amount, currency, country, gateway, order_id) VALUES (?, ?, ?, ?, ?, 5, ?, 'INR', ?, 'razorpay', ?)",
        'sssssiss', [$email, $plan, $order['id'], $created, (string) $now, $amount, $country, $order['id']]);
    log_activity('payment_started', 'Razorpay ' . $order['id'] . ' · ' . ucfirst($plan) . ' · ' . fmt_money($amount, 'INR'));
    rzp_reply(['status' => 'ok', 'key' => trim((string) setting('razorpay_key_id')), 'order_id' => $order['id'], 'amount' => $amount * 100, 'currency' => 'INR',
        'name' => (string) setting('site_name'), 'description' => plan_names()[$plan] . ' plan · ' . ($plan === 'pro' ? '1 year' : '1 month'),
        'prefill' => ['name' => (string) $acc['name'], 'email' => $email, 'contact' => (string) ($acc['phone'] ?? '')]]);
}

if ($action === 'verify') {
    $orderId = input($_POST, 'razorpay_order_id', 64);
    $paymentId = input($_POST, 'razorpay_payment_id', 64);
    $signature = input($_POST, 'razorpay_signature', 128);
    $mine = db_rows("SELECT id FROM payments WHERE order_id = ? AND gateway = 'razorpay' AND email = ?", 'ss', [$orderId, (string) $acc['email']]);
    if (!$mine) {
        rzp_reply(['status' => 'error', 'message' => 'Payment not found.']);
    }
    $expected = hash_hmac('sha256', $orderId . '|' . $paymentId, trim((string) setting('razorpay_key_secret')));
    if ($signature === '' || !hash_equals($expected, $signature)) {
        log_activity('payment_bad_signature', 'Razorpay ' . $orderId);
        rzp_reply(['status' => 'error', 'message' => 'We could not verify this payment. If money was taken, contact support with the payment ID ' . $paymentId . '.']);
    }
    $exp = razorpay_activate($orderId, $paymentId);
    if ($exp === 0) {
        // Already handled by the webhook a moment earlier: still a success for the customer.
        $done = (int) db_value("SELECT status FROM payments WHERE order_id = ? AND gateway = 'razorpay'", 's', [$orderId]) === 1;
        rzp_reply($done ? ['status' => 'ok', 'message' => 'Payment received. Your plan is active.'] : ['status' => 'error', 'message' => 'Payment could not be applied. Please contact support.']);
    }
    rzp_reply(['status' => 'ok', 'message' => 'Payment received. Your plan is active until ' . fmt_date($exp) . '.']);
}

rzp_reply(['status' => 'error', 'message' => 'Unknown action.'], 400);
