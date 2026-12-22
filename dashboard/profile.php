<?php
/* Admin: own profile and password. */
require __DIR__ . '/db.php';
require_login();
$id = current_user_id();
$pbSaAccount = is_superadmin() && !is_impersonating();
$self = $pbSaAccount ? main_url() . '/dashboard/superadmin/settings?tab=account' : app_url('profile');
if ($pbSaAccount && ($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    safe_redirect($self);
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    /* ---- Two-step login (not while a superadmin is viewing someone else's account) ---- */
    if (PB_TWOFA_ON && !is_impersonating() && isset($_POST['twofa'])) {
        $do = input($_POST, 'twofa', 10);
        $me = db_rows('SELECT email, role FROM loginadmin WHERE id = ?', 'i', [$id])[0];
        $row = twofa_row('user', $id);
        $code = input($_POST, 'code', 20);
        $lock = '2fa-profile:' . $id;
        if ($do === 'start') {
            $_SESSION['pb_2fa_setup'] = totp_new_secret();
            safe_redirect($self . '#two-step');
        }
        if ($do === 'cancel') {
            unset($_SESSION['pb_2fa_setup']);
            safe_redirect($self . '#two-step');
        }
        if (rate_limited($lock, 5, 900, false)) {
            flash('error', 'Too many wrong codes. Please try again in 15 minutes.');
            safe_redirect($self . '#two-step');
        }
        if ($do === 'enable') {
            // New phone or first setup: the code must come from the new key.
            $secret = (string) ($_SESSION['pb_2fa_setup'] ?? '');
            $step = totp_check($secret, $code, 0);
            if ($step > 0) {
                list($plain, $hashes) = twofa_new_backup_codes();
                twofa_save('user', $id, ['totp_secret' => $secret, 'totp_backup' => $hashes, 'totp_last' => $step, 'totp_on' => time()]);
                unset($_SESSION['pb_2fa_setup']);
                rate_limit_clear($lock);
                $_SESSION['pb_2fa_show'] = $plain;
                log_activity('twofa_on', 'Two-step login set up in profile');
                if ((int) $me['role'] === 1) {
                    security_alert('2fa-setup:' . $id, 'Superadmin linked two-step login to a new phone', ['Account' => $me['email']], $id);
                }
                flash('success', 'Two-step login is on. Save your new backup codes.');
                safe_redirect($self . '#two-step');
            }
        } elseif ($row['totp_secret'] !== '') {
            // Other actions need a code from the phone that is linked now.
            $step = totp_check($row['totp_secret'], $code, (int) $row['totp_last']);
            if ($step > 0) {
                twofa_save('user', $id, ['totp_last' => $step]);
                rate_limit_clear($lock);
                if ($do === 'codes') {
                    list($plain, $hashes) = twofa_new_backup_codes();
                    twofa_save('user', $id, ['totp_backup' => $hashes]);
                    $_SESSION['pb_2fa_show'] = $plain;
                    flash('success', 'New backup codes made. The old ones no longer work.');
                } elseif ($do === 'move') {
                    $_SESSION['pb_2fa_setup'] = totp_new_secret();
                    flash('success', 'Now scan the new QR code with the app on your new phone.');
                } elseif ($do === 'off' && (int) $me['role'] !== 1) {
                    twofa_clear('user', $id);
                    log_activity('twofa_off', 'Two-step login turned off');
                    flash('success', 'Two-step login is off.');
                }
                safe_redirect($self . '#two-step');
            }
        }
        rate_limited($lock, 5, 900); // count this wrong try
        flash('error', 'That code is not right. Use the newest code in your authenticator app.');
        safe_redirect($self . '#two-step');
    }
    if (isset($_POST['save_profile'])) {
        $name = input($_POST, 'name', 100);
        $cur = db_rows('SELECT company, phone FROM loginadmin WHERE id = ?', 'i', [$id])[0];
        // Fields not on the form (Super Admin) keep their saved value.
        $company = array_key_exists('company', $_POST) ? input($_POST, 'company', 150) : (string) $cur['company'];
        $phone = array_key_exists('phone', $_POST) ? input($_POST, 'phone', 30) : (string) $cur['phone'];
        if ($name === '') {
            flash('error', 'Please enter your name.');
            safe_redirect($self);
        }
        $stmt = $conn->prepare('UPDATE loginadmin SET name = ?, company = ?, phone = ? WHERE id = ?');
        $stmt->bind_param('sssi', $name, $company, $phone, $id);
        $stmt->execute();
        $stmt->close();
        $_SESSION['user']['name'] = $name;
        log_activity('profile_updated', 'name, company, phone');
        flash('success', 'Profile saved.');
        safe_redirect($self);
    }
    if (isset($_POST['save_region'])) {
        $country = strtoupper(input($_POST, 'country', 2));
        $region = region_list()[$country] ?? null;
        $tz = (string) ($_POST['timezone'] ?? '');
        $df = (string) ($_POST['date_format'] ?? '');
        $tf = (string) ($_POST['time_format'] ?? '');
        $cur = strtoupper((string) ($_POST['currency'] ?? ''));
        $cpiCur = strtoupper((string) ($_POST['cpi_currency'] ?? ''));
        if (!$region || !valid_timezone($tz) || !isset(date_format_choices()[$df]) || !in_array($tf, ['12', '24'], true)
            || !isset(currency_symbols()[$cur]) || !isset(currency_symbols()[$cpiCur])) {
            flash('error', 'Please check the region settings.');
            safe_redirect($self);
        }
        $stmt = $conn->prepare('UPDATE loginadmin SET country = ?, timezone = ?, date_format = ?, time_format = ?, currency = ?, cpi_currency = ? WHERE id = ?');
        $stmt->bind_param('ssssssi', $country, $tz, $df, $tf, $cur, $cpiCur, $id);
        $stmt->execute();
        $stmt->close();
        log_activity('profile_updated', "region $country, $tz, $df, {$tf}h, $cur, CPI in $cpiCur");
        flash('success', 'Region settings saved. Dates and money now use your settings.');
        safe_redirect($self);
    }
    if (isset($_POST['change_password'])) {
        $current = (string) ($_POST['current_password'] ?? '');
        $new = (string) ($_POST['new_password'] ?? '');
        $confirm = (string) ($_POST['confirm_password'] ?? '');
        $row = db_rows('SELECT password FROM loginadmin WHERE id = ?', 'i', [$id]);
        // The Super Admin working inside this account may set a password without knowing the old one.
        if (!is_impersonating() && (!$row || !password_check($current, $row[0]['password']))) {
            flash('error', 'Your current password is not correct.');
            safe_redirect($self);
        }
        $err = password_strength_error($new);
        if ($err) {
            flash('error', $err);
            safe_redirect($self);
        }
        if ($new !== $confirm) {
            flash('error', 'The new passwords do not match.');
            safe_redirect($self);
        }
        $hash = password_hash($new, PASSWORD_DEFAULT);
        $stmt = $conn->prepare('UPDATE loginadmin SET password = ? WHERE id = ?');
        $stmt->bind_param('si', $hash, $id);
        $stmt->execute();
        $stmt->close();
        log_activity('password_changed');
        if (is_superadmin()) {
            security_alert('sa-pass:' . $id, 'A Super Admin password was changed', ['Account' => (string) ($_SESSION['user']['email'] ?? '')], $id);
        }
        flash('success', 'Password changed.');
        safe_redirect($self);
    }
    safe_redirect($self);
}

$acc = db_rows('SELECT name, email, company, phone, created_at, timestamp, last_login, last_ip, role FROM loginadmin WHERE id = ?', 'i', [$id])[0];
include __DIR__ . '/header.php';
?>
<div class="page-content">
    <div class="container-fluid">
        <?php ui_title('My Profile', 'Your details, region, password and two-step login.'); ?>
        <div class="row">
            <div class="col-xl-4">
                <div class="card text-center">
                    <div class="card-body p-4">
                        <div class="pb-avatar mx-auto mb-3"><?= e(strtoupper(mb_substr($acc['name'] ?: $acc['email'], 0, 1))) ?></div>
                        <h5 class="mb-1"><?= e($acc['name']) ?></h5>
                        <p class="text-muted mb-2"><?= e($acc['email']) ?></p>
                        <span class="badge bg-primary-subtle text-primary"><?= e(role_label($acc['role'])) ?></span>
                        <span class="badge bg-success-subtle text-success"><?= e(plan_names()[current_plan()]) ?> plan</span>
                        <hr>
                        <div class="small text-muted text-start">
                            <div class="d-flex justify-content-between mb-1"><span>Member since</span><span><?= $acc['timestamp'] ? fmt_date($acc['timestamp']) : e($acc['created_at']) ?></span></div>
                            <div class="d-flex justify-content-between"><span>Last login</span><span><?= e(time_ago($acc['last_login'])) ?></span></div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-xl-8">
<?php $pbAccAction = $self; require PB_ROOT . '/includes/pages/account-forms.php'; ?>
            </div>
        </div>
    </div>
</div>
<?php include __DIR__ . '/footer.php'; ?>
