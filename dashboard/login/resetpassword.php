<?php
require __DIR__ . '/../db.php';

$email = strtolower(input($_REQUEST, 'email'));
$token = input($_REQUEST, 'token', 128);
$forgot = base_url() . '/dashboard/login/forgot-password';

/** True when the e-mail/token pair is a reset request younger than 1 hour. */
function reset_token_valid($email, $token)
{
    global $conn;
    if ($email === '' || !preg_match('/^[a-f0-9]{64}$/', $token)) {
        return false;
    }
    $hash = hash('sha256', $token);
    $since = date('Y-m-d H:i:s', time() - 3600);
    $stmt = $conn->prepare('SELECT id FROM password_resets WHERE email = ? AND token = ? AND created_at >= ? LIMIT 1');
    $stmt->bind_param('sss', $email, $hash, $since);
    $stmt->execute();
    $ok = (bool) $stmt->get_result()->fetch_row();
    $stmt->close();
    return $ok;
}

if (!reset_token_valid($email, $token)) {
    flash('error', 'This password reset link is invalid or has expired. Please request a new one.');
    safe_redirect($forgot);
}

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $password = (string) ($_POST['password'] ?? '');
    $confirm = (string) ($_POST['confirm_password'] ?? '');
    $err = password_strength_error($password);
    if ($err === '' && $password !== $confirm) {
        $err = 'Passwords do not match.';
    }
    if ($err !== '') {
        flash('error', $err);
    } else {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare('UPDATE loginadmin SET password = ? WHERE email = ?');
        $stmt->bind_param('ss', $hash, $email);
        $stmt->execute();
        $stmt->close();

        $stmt = $conn->prepare('DELETE FROM password_resets WHERE email = ?');
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $stmt->close();

        log_activity('password_reset', $email, 0);
        flash('success', 'Your password has been reset successfully. Please log in.');
        safe_redirect(base_url() . '/dashboard/login');
    }
}
$pageTitle = 'Reset Password';
include __DIR__ . '/layout-top.php';
?>
                <h1 class="pb-simple-title">Choose a new password</h1>
                <p class="pb-simple-sub">Use at least 8 characters. A mix of words and numbers is safest.</p>
                <form class="form-signin" method="post">
                    <input type="hidden" name="email" value="<?= e($email) ?>">
                    <input type="hidden" name="token" value="<?= e($token) ?>">
                    <input type="password" name="password" class="form-control mb-3" placeholder="New password (min 8 characters)" minlength="8" maxlength="72" required autocomplete="new-password">
                    <input type="password" name="confirm_password" class="form-control mb-3" placeholder="Type the new password again" minlength="8" maxlength="72" required autocomplete="new-password">
                    <button class="btn btn-block mb-3 btn-dark" type="submit">Save new password</button>
                </form>
<?php include __DIR__ . '/layout-bottom.php'; ?>
