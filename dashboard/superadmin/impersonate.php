<?php
/*
 * Super Admin "login as".
 *  POST stop=1            -> return to the superadmin account
 *  POST user_id=N         -> open an admin's dashboard as that admin
 *  POST partner_id=XXXX   -> open the partner panel as that partner (one-time token)
 */
require __DIR__ . '/../db.php';
require_post();
require_login();

if (!empty($_POST['stop'])) {
    $back = current_user_id();
    impersonate_stop();
    flash('success', 'You are back in your Super Admin account.');
    safe_redirect(main_url() . '/dashboard/superadmin/user?id=' . $back);
}

if (!is_admin() || is_impersonating()) {
    flash('error', 'Only the Super Admin can do that.');
    safe_redirect(main_url() . '/dashboard');
}

$userId = (int) ($_POST['user_id'] ?? 0);
if ($userId > 0) {
    $stmt = $conn->prepare('SELECT id, name, email, role FROM loginadmin WHERE id = ? AND role = ?');
    $role = ROLE_ADMIN;
    $stmt->bind_param('ii', $userId, $role);
    $stmt->execute();
    $target = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if (!$target) {
        flash('error', 'Admin account not found.');
        safe_redirect(main_url() . '/dashboard/superadmin/users');
    }
    impersonate_start($target);
    flash('success', 'You are now viewing the dashboard of ' . $target['name'] . '. Use the red bar to return.');
    safe_redirect(main_url() . '/dashboard');
}

$partnerId = input($_POST, 'partner_id', 64);
if ($partnerId !== '') {
    $back = input($_POST, 'back', 10) === 'user' ? 'user' : 'partners';
    $stmt = $conn->prepare('SELECT user_id, login_id, name FROM permission WHERE user_id = ?');
    $stmt->bind_param('s', $partnerId);
    $stmt->execute();
    $partner = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if (!$partner) {
        flash('error', 'Partner not found.');
        safe_redirect(main_url() . '/dashboard/superadmin/partners');
    }
    $conn->query('DELETE FROM login_tokens WHERE expires_at < ' . time());
    $token = bin2hex(random_bytes(32));
    $hash = hash('sha256', $token);
    $actor = current_user_id();
    $expires = time() + 60;
    $stmt = $conn->prepare('INSERT INTO login_tokens (token_hash, partner_id, actor_id, expires_at) VALUES (?, ?, ?, ?)');
    $stmt->bind_param('ssii', $hash, $partner['user_id'], $actor, $expires);
    $stmt->execute();
    $stmt->close();
    log_activity('impersonate_partner', 'Partner ' . $partner['name'] . ' (' . $partner['user_id'] . ')', (int) $partner['login_id']);
    safe_redirect(partner_url() . '/login/sso.php?token=' . $token . '&back=' . $back);
}

safe_redirect(main_url() . '/dashboard/superadmin/users');
