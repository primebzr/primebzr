<?php
require __DIR__ . '/../db.php';
require_post();

$partnerId = input($_POST, 'partner_id', 64);
if ($partnerId === '') {
    exit('<p class="alert alert-danger">Partner ID empty!</p>');
}
if (rate_limited('partner-login', 10, 900, false)) {
    security_alert('partner-lockout:' . client_ip(), 'Partner login blocked after many wrong Partner IDs', ['Last ID tried' => mb_substr($partnerId, 0, 12) . '…'], 0);
    exit('<p class="alert alert-danger">Too many login attempts. Please try again in 15 minutes.</p>');
}

$stmt = $conn->prepare('SELECT p.user_id, p.login_id, u.name, u.role, u.email
    FROM permission p JOIN loginadmin u ON u.id = p.login_id AND u.status = 1
    WHERE p.user_id = ? AND p.status = 1 LIMIT 1');
$stmt->bind_param('s', $partnerId);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$row || !hash_equals((string) $row['user_id'], $partnerId)) {
    rate_limited('partner-login', 10, 900);
    exit('<p class="alert alert-danger">Wrong or inactive Partner ID.</p>');
}

rate_limit_clear('partner-login');
$sessionUser = [
    'id'         => (int) $row['login_id'],
    'name'       => $row['name'],
    'role'       => 2, // partners never get admin rights
    'email'      => $row['email'],
    'partner_id' => $row['user_id'],
];
// Partners always use two-step login (a Partner ID alone is not enough).
if (twofa_begin('partner', $row['user_id'], 2, $sessionUser, 'Partner', base_url())) {
    echo '<p class="alert alert-success">Partner ID found. One more step…</p>';
    echo '<script>window.location.href = ' . json_encode(twofa_page_url()) . ';</script>';
    exit;
}
login_session_start($sessionUser);
twofa_keep_after_login('partner', $row['user_id']); // no need to log in again on this browser
record_login($_SESSION['user'], 'Partner');
echo '<p class="alert alert-success">Welcome!</p>';
echo '<script>window.location.href = ' . json_encode(base_url()) . ';</script>';
