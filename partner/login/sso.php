<?php
/* One-time login link created by the Super Admin ("login as partner"). Valid for 60 seconds. */
require __DIR__ . '/../db.php';

$token = (string) ($_GET['token'] ?? '');
if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
    safe_redirect(partner_url() . '/login');
}
$hash = hash('sha256', $token);
$stmt = $conn->prepare('SELECT partner_id, actor_id, expires_at FROM login_tokens WHERE token_hash = ?');
$stmt->bind_param('s', $hash);
$stmt->execute();
$tok = $stmt->get_result()->fetch_assoc();
$stmt->close();
// Single use: delete immediately.
$stmt = $conn->prepare('DELETE FROM login_tokens WHERE token_hash = ?');
$stmt->bind_param('s', $hash);
$stmt->execute();
$stmt->close();

if (!$tok || (int) $tok['expires_at'] < time()) {
    flash('error', 'This login link has expired. Open it again from the Super Admin panel.');
    safe_redirect(partner_url() . '/login');
}

$stmt = $conn->prepare('SELECT p.user_id, p.login_id, p.name partner_name, u.name, u.email FROM permission p JOIN loginadmin u ON u.id = p.login_id WHERE p.user_id = ?');
$stmt->bind_param('s', $tok['partner_id']);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();
$stmt->close();
if (!$row) {
    safe_redirect(partner_url() . '/login');
}

login_session_start([
    'id'         => (int) $row['login_id'],
    'name'       => $row['name'],
    'role'       => 2,
    'email'      => $row['email'],
    'partner_id' => $row['user_id'],
    'opened_by'  => (int) $tok['actor_id'],
    'partner_name' => (string) $row['partner_name'],
]);
// Where "Return to Super Admin" goes: the page the Super Admin came from.
$_SESSION['pb_sa_back'] = main_url() . '/dashboard/superadmin/' . (($_GET['back'] ?? '') === 'user' ? 'user?id=' . (int) $row['login_id'] : 'partners');
safe_redirect(partner_url());
