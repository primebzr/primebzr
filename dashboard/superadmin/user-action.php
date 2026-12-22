<?php
/* Super Admin: create / update / block / delete any account. POST only. */
require __DIR__ . '/../db.php';
require_post();
require_admin();
if (is_impersonating()) {
    safe_redirect(main_url() . '/dashboard');
}

$base = main_url() . '/dashboard/superadmin';
$action = input($_POST, 'action', 20);
$id = (int) ($_POST['id'] ?? 0);
$me = current_user_id();

/** Reads + validates the shared account fields. */
function sa_user_fields()
{
    $f = [
        'name' => input($_POST, 'name', 100),
        'email' => strtolower(input($_POST, 'email', 190)),
        'role' => (int) ($_POST['role'] ?? ROLE_ADMIN) === ROLE_SUPERADMIN ? ROLE_SUPERADMIN : ROLE_ADMIN,
        'plan' => input($_POST, 'plan', 10),
        'company' => input($_POST, 'company', 150),
        'phone' => input($_POST, 'phone', 30),
        'password' => (string) ($_POST['password'] ?? ''),
    ];
    if (!isset(plan_names()[$f['plan']])) {
        $f['plan'] = 'free';
    }
    if ($f['name'] === '' || !filter_var($f['email'], FILTER_VALIDATE_EMAIL)) {
        return 'Name and a valid email are required.';
    }
    if (strlen($f['password']) > 100) {
        return 'Password is too long.';
    }
    return $f;
}

function sa_email_taken($email, $exceptId)
{
    return (int) db_value('SELECT COUNT(*) FROM loginadmin WHERE email = ? AND id <> ?', 'si', [$email, $exceptId]) > 0;
}

function sa_plan_expiry($plan)
{
    if ($plan === 'free') {
        return 0;
    }
    $exp = trim((string) ($_POST['plan_expires'] ?? ''));
    if ($exp !== '' && strtotime($exp . ' 23:59:59')) {
        return strtotime($exp . ' 23:59:59');
    }
    $days = max(1, min(3650, (int) ($_POST['plan_days'] ?? 30)));
    return time() + $days * 86400;
}

switch ($action) {
    case 'create':
        $f = sa_user_fields();
        if (!is_array($f)) {
            flash('error', $f);
            safe_redirect($base . '/users');
        }
        if ($f['password'] === '') {
            flash('error', 'Please set a password.');
            safe_redirect($base . '/users');
        }
        if (sa_email_taken($f['email'], 0)) {
            flash('error', 'An account with this email already exists.');
            safe_redirect($base . '/users');
        }
        $hash = password_hash($f['password'], PASSWORD_DEFAULT);
        $exp = sa_plan_expiry($f['plan']);
        $created = legacy_now();
        $ts = (string) time();
        $stmt = $conn->prepare('INSERT INTO loginadmin (name, email, password, role, status, created_at, timestamp, plan, plan_expires, company, phone) VALUES (?, ?, ?, ?, 1, ?, ?, ?, ?, ?, ?)');
        $stmt->bind_param('sssisssiss', $f['name'], $f['email'], $hash, $f['role'], $created, $ts, $f['plan'], $exp, $f['company'], $f['phone']);
        $stmt->execute();
        $newId = (int) $stmt->insert_id;
        $stmt->close();
        log_activity('user_created', $f['email'] . ' (' . role_label($f['role']) . ', ' . plan_names()[$f['plan']] . ')', $newId);
        if ($f['role'] === ROLE_SUPERADMIN) {
            security_alert('promote:' . $newId, 'A new Super Admin account was created', ['Account' => $f['email'], 'By' => (string) ($_SESSION['user']['email'] ?? '')], $newId);
        }
        flash('success', 'Account created for ' . $f['name'] . '.');
        safe_redirect($base . '/user?id=' . $newId);
        break;

    case 'update':
        $f = sa_user_fields();
        $back = $base . '/user?id=' . $id;
        if (!is_array($f)) {
            flash('error', $f);
            safe_redirect($back);
        }
        $old = db_rows('SELECT * FROM loginadmin WHERE id = ?', 'i', [$id]);
        if (!$old) {
            flash('error', 'Account not found.');
            safe_redirect($base . '/users');
        }
        $old = $old[0];
        if ($id === $me && $f['role'] !== ROLE_SUPERADMIN) {
            flash('error', 'You cannot remove your own Super Admin role.');
            safe_redirect($back);
        }
        if (sa_email_taken($f['email'], $id)) {
            flash('error', 'Another account already uses this email.');
            safe_redirect($back);
        }
        $exp = sa_plan_expiry($f['plan']);
        $stmt = $conn->prepare('UPDATE loginadmin SET name = ?, email = ?, role = ?, plan = ?, plan_expires = ?, company = ?, phone = ? WHERE id = ?');
        $stmt->bind_param('ssisissi', $f['name'], $f['email'], $f['role'], $f['plan'], $exp, $f['company'], $f['phone'], $id);
        $stmt->execute();
        $stmt->close();
        $changes = [];
        foreach (['name', 'email', 'company', 'phone'] as $k) {
            if ((string) $old[$k] !== $f[$k]) {
                $changes[] = $k;
            }
        }
        if ((int) $old['role'] !== $f['role']) {
            $changes[] = 'role → ' . role_label($f['role']);
            if ($f['role'] === ROLE_SUPERADMIN) {
                security_alert('promote:' . $id, 'An account was given Super Admin power', ['Account' => $f['email'], 'By' => (string) ($_SESSION['user']['email'] ?? '')], $id);
            }
        }
        if ($old['plan'] !== $f['plan'] || abs((int) $old['plan_expires'] - $exp) > 86400) {
            $changes[] = 'plan → ' . plan_names()[$f['plan']] . ($exp ? ' till ' . fmt_date($exp) : '');
            log_activity('plan_changed', plan_names()[$f['plan']] . ($exp ? ' till ' . fmt_date($exp) : ''), $id);
        }
        if ($f['password'] !== '') {
            $hash = password_hash($f['password'], PASSWORD_DEFAULT);
            $stmt = $conn->prepare('UPDATE loginadmin SET password = ? WHERE id = ?');
            $stmt->bind_param('si', $hash, $id);
            $stmt->execute();
            $stmt->close();
            $changes[] = 'password';
            if ($f['role'] === ROLE_SUPERADMIN) {
                security_alert('sa-pass:' . $id, 'A Super Admin password was changed', ['Account' => $f['email'], 'By' => (string) ($_SESSION['user']['email'] ?? '')], $id);
            }
        }
        log_activity('user_updated', $changes ? implode(', ', $changes) : 'no changes', $id);
        if ($id === $me) {
            $_SESSION['user']['name'] = $f['name'];
            $_SESSION['user']['email'] = $f['email'];
        }
        flash('success', 'Account saved.');
        safe_redirect($back);
        break;

    case 'twofa_reset':
        // Lost phone: clear the app link. Superadmin accounts set it up again at their next login.
        twofa_clear('user', $id);
        log_activity('twofa_reset', 'Two-step login reset by superadmin', $id);
        flash('success', 'Two-step login reset.');
        safe_redirect($base . '/user?id=' . $id);
        break;

    case 'status':
        if ($id === $me) {
            flash('error', 'You cannot block your own account.');
            safe_redirect($base . '/user?id=' . $id);
        }
        $status = (int) ($_POST['status'] ?? 0) === 1 ? 1 : 0;
        $stmt = $conn->prepare('UPDATE loginadmin SET status = ? WHERE id = ?');
        $stmt->bind_param('ii', $status, $id);
        $stmt->execute();
        $stmt->close();
        log_activity('user_status', $status ? 'Activated' : 'Blocked', $id);
        flash('success', $status ? 'Account activated.' : 'Account blocked. The user can no longer log in.');
        safe_redirect($base . '/user?id=' . $id);
        break;

    case 'delete':
        if ($id === $me) {
            flash('error', 'You cannot delete your own account.');
            safe_redirect($base . '/user?id=' . $id);
        }
        $row = db_rows('SELECT email FROM loginadmin WHERE id = ?', 'i', [$id]);
        if (!$row) {
            safe_redirect($base . '/users');
        }
        if (input($_POST, 'confirm_email', 190) !== $row[0]['email']) {
            flash('error', 'Type the account email exactly to confirm deletion.');
            safe_redirect($base . '/user?id=' . $id);
        }
        $conn->begin_transaction();
        foreach (['assign', 'redirecturl', 'surveylinks', 'project', 'vendors', 'permission'] as $table) {
            $stmt = $conn->prepare("DELETE FROM `$table` WHERE login_id = ?");
            $stmt->bind_param('i', $id);
            $stmt->execute();
            $stmt->close();
        }
        $stmt = $conn->prepare('DELETE FROM loginadmin WHERE id = ?');
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $stmt->close();
        $conn->commit();
        log_activity('user_deleted', $row[0]['email'], $me);
        flash('success', 'Account ' . $row[0]['email'] . ' and all its data were deleted.');
        safe_redirect($base . '/users');
        break;
}

safe_redirect($base . '/users');
