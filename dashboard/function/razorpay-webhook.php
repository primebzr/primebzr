<?php
/*
 * Razorpay webhook (backup for the checkout callback, e.g. when the customer closes the tab right after paying).
 * In the Razorpay dashboard: Settings > Webhooks > URL = this file, events "payment.captured" and "order.paid",
 * and the same secret as Site Settings > Payment > Razorpay webhook secret.
 */
define('PB_SKIP_CSRF', true); // Razorpay signs the request instead
require __DIR__ . '/../db.php';
header('Content-Type: application/json; charset=utf-8');

$body = (string) file_get_contents('php://input');
$sig = (string) ($_SERVER['HTTP_X_RAZORPAY_SIGNATURE'] ?? '');
$secret = trim((string) setting('razorpay_webhook_secret'));
if (setting('razorpay_enabled') !== '1' || $secret === '' || $sig === '' || !hash_equals(hash_hmac('sha256', $body, $secret), $sig)) {
    http_response_code(400);
    echo json_encode(['ok' => false]);
    exit;
}
$data = json_decode($body, true);
$event = (string) ($data['event'] ?? '');
$pay = $data['payload']['payment']['entity'] ?? [];
$orderId = (string) ($pay['order_id'] ?? ($data['payload']['order']['entity']['id'] ?? ''));
$paymentId = (string) ($pay['id'] ?? '');
if (in_array($event, ['payment.captured', 'order.paid'], true) && $orderId !== '' && $paymentId !== '') {
    if (!razorpay_activate($orderId, $paymentId)) {
        plugin_order_activate($orderId, $paymentId); // a plugin bought for a sold copy
    }
}
echo json_encode(['ok' => true]);
