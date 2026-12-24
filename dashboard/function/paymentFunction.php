<?php
/*
 * AJAX (pricing and billing pages): records a payment for manual confirmation.
 * The owner always gets an email. Indian customers also get a WhatsApp link to send the details.
 */
require __DIR__ . '/../db.php';
header('Content-Type: application/json; charset=utf-8');

function payment_reply($status, $message)
{
    echo json_encode(['status' => $status, 'message' => $message]);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    payment_reply('error', 'Invalid request method.');
}

$email = strtolower(input($_POST, 'email', 190));
$plan = strtolower(input($_POST, 'plan', 20));
$paymentId = input($_POST, 'payment_id', 100);
$currency = strtoupper(input($_POST, 'currency', 3));
if (!in_array($currency, sale_currencies(), true)) {
    $currency = 'INR';
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    payment_reply('error', 'Please enter a valid email address.');
}
if (!in_array($plan, ['basic', 'pro'], true)) {
    payment_reply('error', 'Please select a valid plan.');
}
if (!preg_match('/^[A-Za-z0-9_\-]{5,100}$/', $paymentId)) {
    payment_reply('error', 'Please enter a valid payment ID.');
}
if (rate_limited('payment', 10, 3600)) {
    payment_reply('error', 'Too many requests. Please try again later.');
}

$stmt = $conn->prepare('SELECT COUNT(*) FROM payments WHERE payment_id = ?');
$stmt->bind_param('s', $paymentId);
$stmt->execute();
$dup = (int) $stmt->get_result()->fetch_row()[0] > 0;
$stmt->close();
if ($dup) {
    payment_reply('error', 'This payment ID has already been submitted.');
}

// status 0 = waiting for confirmation; the Super Admin approves it in Super Admin > Payments.
$timestamp = (string) time();
$created_at = legacy_now();
$status = 0;
$amount = plan_price($plan, $currency);
$owner = db_rows('SELECT id, name, country FROM loginadmin WHERE email = ?', 's', [$email]);
// Country: the account's country if the email has an account. Rupee payments (UPI / Indian bank) are from India.
// Otherwise a guess from the request (the browser language, e.g. "en-US" on many Indian phones, is only a guess).
$country = $owner && $owner[0]['country'] !== '' ? $owner[0]['country'] : ($currency === 'INR' ? 'IN' : detect_country());
$stmt = $conn->prepare('INSERT INTO payments (email, plan, payment_id, created_at, timestamp, status, amount, currency, country) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
$stmt->bind_param('sssssiiss', $email, $plan, $paymentId, $created_at, $timestamp, $status, $amount, $currency, $country);
$stmt->execute();
$stmt->close();

$money = fmt_money($amount, $currency);
log_activity('payment_submitted', ucfirst($plan) . ' · ' . $money . ' · ' . $paymentId, $owner ? (int) $owner[0]['id'] : 0);

$admin = (string) (setting('payment_alert_email') ?: setting('login_alert_email'));
if (filter_var($admin, FILTER_VALIDATE_EMAIL)) {
    $msg = '<h3>New Payment Received</h3>'
        . '<table border="1" cellpadding="10" cellspacing="0" style="border-collapse: collapse; font-family: Arial, sans-serif;">'
        . '<tr><td><strong>Email</strong></td><td>' . e($email) . '</td></tr>'
        . '<tr><td><strong>Plan</strong></td><td>' . e($plan) . '</td></tr>'
        . '<tr><td><strong>Amount</strong></td><td>' . e($money) . '</td></tr>'
        . '<tr><td><strong>Country</strong></td><td>' . e($country !== '' ? region_of($country)[0] . ' (' . $country . ')' : 'Unknown') . '</td></tr>'
        . '<tr><td><strong>Account</strong></td><td>' . ($owner ? e($owner[0]['name']) : 'No account with this email yet') . '</td></tr>'
        . '<tr><td><strong>Payment ID</strong></td><td>' . e($paymentId) . '</td></tr>'
        . '<tr><td><strong>Time</strong></td><td>' . e(date('Y-m-d H:i:s')) . '</td></tr></table>'
        . '<p>Approve it in Super Admin &gt; Payments: ' . e(main_url() . '/dashboard/superadmin/payments') . '</p>';
    sendEmail($admin, 'New payment: ' . $money . ' ' . ucfirst($plan) . ' from ' . $email, $msg);
}

$reply = ['status' => 'success', 'message' => 'Payment submitted! Your plan is activated as soon as we confirm the payment (usually within a few hours).'];
// India: offer WhatsApp as well (the customer presses send; the email above is always sent).
$wa = preg_replace('/\D/', '', (string) setting('whatsapp_number'));
if ($currency === 'INR' && $wa !== '' && setting('whatsapp_payment_india') === '1') {
    $text = "Hi, I have paid for the " . ucfirst($plan) . " plan.\nAmount: " . $money . "\nTransaction ID: " . $paymentId . "\nAccount email: " . $email;
    $reply['whatsapp'] = 'https://wa.me/' . $wa . '?text=' . rawurlencode($text);
}
echo json_encode($reply);
exit;
