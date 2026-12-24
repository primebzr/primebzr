<?php
require __DIR__ . '/../db.php';
require_post();

/* ========================= LOGIN (AJAX) ========================= */
if (isset($_POST['email'], $_POST['password']) && !isset($_POST['forgot-password'])) {
    $email = strtolower(input($_POST, 'email'));
    $password = (string) ($_POST['password'] ?? '');

    if ($email === '' || $password === '') {
        exit('<p class="alert alert-danger">Email or password empty!</p>');
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        exit('<p class="alert alert-danger">Invalid email address</p>');
    }
    // Max 5 failed attempts per 15 minutes per IP + e-mail, and 30 per IP.
    if (rate_limited('login:' . $email, 5, 900, false) || rate_limited('login-ip', 30, 900, false)) {
        security_alert('lockout:' . client_ip(), 'Login blocked after many wrong passwords', ['Email tried' => $email], 0);
        exit('<p class="alert alert-danger">Too many login attempts. Please try again in 15 minutes.</p>');
    }

    $stmt = $conn->prepare('SELECT id, name, email, password, role FROM loginadmin WHERE email = ? AND status = 1 LIMIT 1');
    $stmt->bind_param('s', $email);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    $needsRehash = false;
    if ($row && password_check($password, $row['password'], $needsRehash)) {
        if ($needsRehash) {
            // Upgrade legacy plain-text password to a secure hash.
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $id = (int) $row['id'];
            $up = $conn->prepare('UPDATE loginadmin SET password = ? WHERE id = ?');
            $up->bind_param('si', $hash, $id);
            $up->execute();
            $up->close();
        }
        rate_limit_clear('login:' . $email);
        $sessionUser = [
            'id'    => (int) $row['id'],
            'name'  => $row['name'],
            'role'  => (int) $row['role'],
            'email' => $row['email'],
        ];
        // Superadmin (and customers who turned it on) must also enter a code from their authenticator app.
        if (twofa_begin('user', (int) $row['id'], (int) $row['role'], $sessionUser, 'Dashboard', base_url() . '/dashboard')) {
            echo '<p class="alert alert-success">Password is correct. One more step…</p>';
            echo '<script>window.location.href = ' . json_encode(twofa_page_url()) . ';</script>';
            exit;
        }
        login_session_start($sessionUser);
        twofa_keep_after_login('user', (int) $row['id']); // no need to log in again on this browser
        record_login($_SESSION['user'], 'Dashboard');
        echo '<p class="alert alert-success">Welcome!</p>';
        echo '<script>window.location.href = ' . json_encode(base_url() . '/dashboard') . ';</script>';
        exit;
    }

    rate_limited('login:' . $email, 5, 900);
    if ($row) {
        log_activity('login_failed', 'Wrong password', (int) $row['id']);
    }
    rate_limited('login-ip', 30, 900);
    exit('<p class="alert alert-danger">Wrong email ID or password.</p>');
}

/* ========================= FORGOT PASSWORD ========================= */
if (isset($_POST['forgot-password'])) {
    $email = strtolower(input($_POST, 'email'));
    $back = base_url() . '/dashboard/login/forgot-password';

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        flash('error', 'Please enter a valid email address.');
        safe_redirect($back);
    }
    if (rate_limited('forgot', 5, 3600)) {
        flash('error', 'Too many requests. Please try again later.');
        safe_redirect($back);
    }

    // Same answer whether or not the account exists (no account enumeration).
    flash('success', 'If an account exists for this email, a password reset link has been sent.');

    $stmt = $conn->prepare("SELECT id FROM loginadmin WHERE email = ? AND status = 1 LIMIT 1");
    $stmt->bind_param('s', $email);
    $stmt->execute();
    $exists = (bool) $stmt->get_result()->fetch_row();
    $stmt->close();

    if ($exists) {
        $token = bin2hex(random_bytes(32));
        $tokenHash = hash('sha256', $token);
        $now = date('Y-m-d H:i:s');

        $stmt = $conn->prepare('DELETE FROM password_resets WHERE email = ?');
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $stmt->close();

        $stmt = $conn->prepare('INSERT INTO password_resets (email, token, created_at) VALUES (?, ?, ?)');
        $stmt->bind_param('sss', $email, $tokenHash, $now);
        $stmt->execute();
        $stmt->close();

        $link = e(base_url() . '/dashboard/login/resetpassword?email=' . rawurlencode($email) . '&token=' . $token);
        $message = '<!DOCTYPE html><html><head><meta charset="UTF-8"></head>
<body style="font-family: Arial, sans-serif; background-color: #f4f4f4; color: #333; margin: 0; padding: 0;">
  <div style="max-width: 600px; margin: 40px auto; background: #fff; border-radius: 8px; overflow: hidden;">
    <div style="background: #007070; color: #fff; text-align: center; padding: 20px; font-size: 24px; font-weight: bold;">Password Reset Request</div>
    <div style="padding: 30px; line-height: 1.6;">
      <h2 style="color: #007070; font-size: 20px;">Hello,</h2>
      <p>We received a request to reset your password. Click the button below to choose a new one. The link is valid for 1 hour.</p>
      <p style="text-align: center;"><a href="' . $link . '" style="display: inline-block; background: #007070; color: #fff; padding: 12px 20px; border-radius: 4px; text-decoration: none; font-weight: bold;">Reset Password</a></p>
      <p>If you did not request a password reset, you can safely ignore this email.</p>
    </div>
    <div style="background: #f4f4f4; color: #666; text-align: center; padding: 15px; font-size: 14px;">
      <p>If the button does not work, copy this link into your browser:</p>
      <p><a href="' . $link . '" style="color: #007070;">' . $link . '</a></p>
      <p>Thank you,<br>The ' . e(setting('site_name')) . ' team</p>
    </div>
  </div>
</body></html>';
        sendEmail($email, 'Password Reset Link', $message);
    }
    safe_redirect($back);
}

safe_redirect(base_url() . '/dashboard/login');
