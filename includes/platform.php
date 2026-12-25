<?php
/**
 * Platform features: settings, activity log, plans & limits, superadmin "login as",
 * SMTP mail and login alerts. Loaded by includes/core.php.
 */
if (!defined('PB_CORE_LOADED')) {
    http_response_code(403);
    exit;
}

/* ------------------------------- Roles ------------------------------ */

const ROLE_SUPERADMIN = 1;
const ROLE_ADMIN = 2;

function is_superadmin()
{
    return is_admin();
}

function role_label($role)
{
    return (int) $role === ROLE_SUPERADMIN ? 'Super Admin' : 'Admin';
}

/* ------------------------------ Settings ---------------------------- */

/** Default value of every setting the superadmin can change. */
function setting_defaults()
{
    static $d = null;
    if ($d !== null) {
        return $d;
    }
    $d = [
        'site_name'            => 'PrimeBzr',
        'support_email'        => 'connect@primebzr.com',
        'support_phone'        => '+91 73030 96921',
        'mail_from'            => (string) app_config('mail_from', 'connect@primebzr.com'),
        'mail_from_name'       => 'PrimeBzr',
        'smtp_host'            => '',
        'smtp_port'            => '587',
        'smtp_user'            => '',
        'smtp_pass'            => '',
        'smtp_secure'          => 'tls',
        'login_alert_enabled'  => '1',
        'login_alert_email'    => 'primebzr@gmail.com',
        'payment_alert_email'  => (string) app_config('admin_email', ''),
        'announcement'         => '',
        'announcement_type'    => 'info',
        'trial_days'           => '14',
        'registration_open'    => '1',
        'maintenance_mode'     => '0',
        'upi_id'               => '9354182665@kotak811',
        'bank_details'         => "A/c No.: 5913268158\nIFSC Code: KKBK0000177\nHome Branch: NEW DELHI - PALAM",
        'price_basic'          => '599',
        'price_pro'            => '6999',
        // Prices outside India (whole units). India always pays in INR (price_basic / price_pro).
        'price_basic_usd'      => '9',
        'price_pro_usd'        => '99',
        'price_basic_gbp'      => '7',
        'price_pro_gbp'        => '79',
        'price_basic_eur'      => '8',
        'price_pro_eur'        => '89',
        'paypal_link'          => '',
        'paypal_enabled'       => '0',
        'intl_bank_details'    => '',
        'whatsapp_payment_india' => '1',
        'security_alert_email' => '',
        'limits_free'          => '{"projects":5,"vendors":5,"partners":1,"leads_month":500,"export":0}',
        'limits_basic'         => '{"projects":50,"vendors":50,"partners":5,"leads_month":20000,"export":1}',
        'limits_pro'           => '{"projects":0,"vendors":0,"partners":0,"leads_month":0,"export":1}',
        'google_analytics_id'  => 'G-QV70J4XXHC',
        'google_site_verification' => '',
        'bing_site_verification' => '',
        'whatsapp_number'      => '917303096921',
        'social_facebook'      => '',
        'social_instagram'     => 'https://www.instagram.com/primebzr.in/',
        'social_linkedin'      => '',
        'social_twitter'       => '',
        'social_youtube'       => '',
        // Online payments with Razorpay (India). Off until the Super Admin switches it on; manual UPI / bank stays.
        'razorpay_enabled'     => '0',
        'razorpay_key_id'      => '',
        'razorpay_key_secret'  => '',
        'razorpay_webhook_secret' => '',
        // Referral programme: the referrer gets this many days of Pro when a referred account makes its first payment.
        // Automatic customer mails (Super Admin > Customer mails): off until the Super Admin switches them on.
        'mail_auto_setup'      => '0',
        'mail_auto_ending'     => '0',
        'mail_auto_expired'    => '0',
        'mail_auto_review'     => '0',
        'mail_auto_referral'   => '0',
        'mail_auto_signup'     => '0',
        'mail_auto_welcome'    => '0',
        'mail_auto_upgrade'    => '0',
        'mail_auto_festival'   => '0',
        'festival_dates'       => '',
        'google_review_url'    => 'https://g.page/r/Ca9Ro7C1gKvjECE/review',
        'referral_enabled'     => '1',
        'referral_days'        => '30',
    ];
    if (app_config('edition') === 'licensed') {
        // A sold copy: nothing points to PrimeBzr; the owner fills these on the Branding page.
        foreach ($d as $k => $v) {
            if (stripos((string) $v, 'primebzr') !== false) {
                $d[$k] = '';
            }
        }
        $d['site_name'] = $d['mail_from_name'] = 'Dashboard';
        $d['registration_open'] = '0';
        $d['referral_enabled'] = '0';
    }
    return $d;
}

function setting($key, $default = null)
{
    static $cache = null;
    global $conn;
    if ($cache === null) {
        $cache = [];
        try {
            $res = $conn->query('SELECT k, v FROM settings');
            while ($row = $res->fetch_row()) {
                $cache[$row[0]] = $row[1];
            }
        } catch (Throwable $e) {
            $cache = [];
        }
    }
    if (array_key_exists($key, $cache) && $cache[$key] !== null) {
        return $cache[$key];
    }
    $defaults = setting_defaults();
    return $default !== null ? $default : ($defaults[$key] ?? '');
}

function setting_save($key, $value)
{
    global $conn;
    $value = (string) $value;
    $stmt = $conn->prepare('INSERT INTO settings (k, v) VALUES (?, ?) ON DUPLICATE KEY UPDATE v = VALUES(v)');
    $stmt->bind_param('ss', $key, $value);
    $stmt->execute();
    $stmt->close();
}

/**
 * Small cache (pb_cache table): runs $fn at most once every $ttl seconds and keeps the result.
 * For slow numbers that do not need to be exact to the second (site totals, all-time counts).
 */
function pb_cached($key, $ttl, callable $fn)
{
    global $conn;
    $key = substr((string) $key, 0, 120);
    try {
        $stmt = $conn->prepare('SELECT v, t FROM pb_cache WHERE k = ?');
        $stmt->bind_param('s', $key);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_row();
        $stmt->close();
        if ($row && (time() - (int) $row[1]) < $ttl) {
            $val = json_decode($row[0], true);
            if ($val !== null || $row[0] === 'null') {
                return $val;
            }
        }
    } catch (Throwable $e) {
        return $fn();
    }
    $value = $fn();
    try {
        $json = json_encode($value);
        $now = time();
        $stmt = $conn->prepare('INSERT INTO pb_cache (k, v, t) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE v = VALUES(v), t = VALUES(t)');
        $stmt->bind_param('ssi', $key, $json, $now);
        $stmt->execute();
        $stmt->close();
    } catch (Throwable $e) {
    }
    return $value;
}

/** Forgets cached values whose key starts with $prefix. */
function pb_cache_forget($prefix)
{
    try {
        db_exec('DELETE FROM pb_cache WHERE k LIKE ?', 's', [addcslashes($prefix, '%_\\') . '%']);
    } catch (Throwable $e) {
    }
}

/* ---------------------------- Activity log -------------------------- */

/**
 * Records an action. $userId = whose account it concerns (defaults to the logged-in account).
 * When the superadmin works inside someone else's account, actor_id holds the superadmin.
 */
function log_activity($action, $details = '', $userId = null)
{
    global $conn;
    try {
        $uid = $userId !== null ? (int) $userId : current_user_id();
        $actor = (int) ($_SESSION['impersonator']['id'] ?? ($uid === current_user_id() ? 0 : current_user_id()));
        $partner = (string) ($_SESSION['user']['partner_id'] ?? '');
        $ip = client_ip();
        $ua = substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? 'cli'), 0, 255);
        $details = is_array($details) ? json_encode($details, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) : (string) $details;
        $now = time();
        $stmt = $conn->prepare('INSERT INTO activity_log (user_id, actor_id, partner_id, action, details, ip, user_agent, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
        $stmt->bind_param('iisssssi', $uid, $actor, $partner, $action, $details, $ip, $ua, $now);
        $stmt->execute();
        $stmt->close();
    } catch (Throwable $e) {
        error_log('[PrimeBzr] activity log failed: ' . $e->getMessage());
    }
}

/** Human text for an activity action code. */
function activity_label($action)
{
    $labels = [
        'login' => 'Logged in', 'logout' => 'Logged out', 'login_failed' => 'Failed login', 'security_alert' => 'Security alert', 'support_ticket' => 'Asked a support question', 'support_reply' => 'Support replied', 'export' => 'Exported data',
        'twofa_on'          => 'Two-step login turned on',
        'twofa_off'         => 'Two-step login turned off',
        'twofa_reset'       => 'Two-step login reset',
        'twofa_backup_used' => 'Backup code used',
        'register' => 'Created an account', 'password_reset' => 'Reset password', 'password_changed' => 'Changed password',
        'profile_updated' => 'Updated profile', 'project_created' => 'Created a project', 'project_updated' => 'Updated a project',
        'project_deleted' => 'Deleted a project', 'project_status' => 'Changed project status', 'vendor_created' => 'Added a vendor',
        'vendor_updated' => 'Updated a vendor', 'vendor_deleted' => 'Deleted a vendor', 'project_assigned' => 'Assigned a project to a vendor',
        'assignment_removed' => 'Removed a vendor assignment', 'partner_created' => 'Created a partner', 'partner_updated' => 'Updated a partner',
        'partner_deleted' => 'Deleted a partner', 'partner_login' => 'Partner logged in', 'payment_submitted' => 'Submitted a payment',
        'payment_approved' => 'Payment approved', 'payment_rejected' => 'Payment rejected', 'plan_changed' => 'Plan changed',
        'impersonate_start' => 'Super Admin opened this account', 'impersonate_end' => 'Super Admin left this account',
        'user_updated' => 'Account updated by Super Admin', 'user_created' => 'Account created by Super Admin',
        'user_deleted' => 'Account deleted by Super Admin', 'settings_updated' => 'Changed site settings',
        'blog_created' => 'Published a blog', 'blog_updated' => 'Updated a blog', 'blog_deleted' => 'Deleted a blog',
        'limit_reached' => 'Hit a plan limit', 'impersonate_partner' => 'Super Admin opened a partner panel',
        'user_status' => 'Account status changed by Super Admin', 'partner_status' => 'Partner status changed',
    ];
    return $labels[$action] ?? ucwords(str_replace('_', ' ', (string) $action));
}

/* --------------------------- Plans & limits ------------------------- */

function plan_names()
{
    return ['free' => 'Free', 'basic' => 'Basic', 'pro' => 'Pro'];
}

/** Active plan of a user row (falls back to free once a paid plan / trial expires). */
function user_plan(array $user)
{
    $plan = strtolower((string) ($user['plan'] ?? 'free'));
    if ($plan !== 'free' && (int) ($user['plan_expires'] ?? 0) < time()) {
        return 'free';
    }
    return isset(plan_names()[$plan]) ? $plan : 'free';
}

/** Limits of a plan; 0 means unlimited. */
function plan_limits($plan)
{
    $defaults = ['projects' => 5, 'vendors' => 5, 'partners' => 1, 'leads_month' => 500, 'export' => 0];
    $data = json_decode((string) setting('limits_' . $plan), true);
    return is_array($data) ? array_merge($defaults, array_map('intval', $data)) : $defaults;
}

/** The account row of the dashboard owner (cached per request). */
function current_account()
{
    static $row = false;
    global $conn;
    if ($row === false) {
        $id = current_user_id();
        $stmt = $conn->prepare('SELECT id, name, email, role, status, plan, plan_expires, phone, company, created_at, timestamp, last_login, country, timezone, date_format, time_format, currency, cpi_currency FROM loginadmin WHERE id = ?');
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc() ?: [];
        $stmt->close();
    }
    return $row;
}

function current_plan()
{
    $acc = current_account();
    if ((int) ($acc['role'] ?? 0) === ROLE_SUPERADMIN) {
        return 'pro';
    }
    return user_plan($acc);
}

/** Usage counters of an account for the plan widget. */
function plan_usage($userId)
{
    global $conn;
    $usage = [];
    $queries = [
        'projects' => 'SELECT COUNT(*) FROM project WHERE login_id = ?',
        'vendors' => 'SELECT COUNT(*) FROM vendors WHERE login_id = ?',
        'partners' => 'SELECT COUNT(*) FROM permission WHERE login_id = ?',
        'leads_month' => 'SELECT COUNT(*) FROM assign FORCE INDEX (idx_assign_owner_cover) WHERE login_id = ? AND created_ts >= ' . (int) strtotime(date('Y-m-01 00:00:00')),
    ];
    foreach ($queries as $key => $sql) {
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('i', $userId);
        $stmt->execute();
        $usage[$key] = (int) $stmt->get_result()->fetch_row()[0];
        $stmt->close();
    }
    return $usage;
}

/**
 * Stops the action when the owner's plan limit for $type (projects, vendors, partners) is reached.
 * Monthly leads are never blocked (live surveys must keep working) - they only show upgrade nudges.
 */
function enforce_plan_limit($type, $backUrl)
{
    $plan = current_plan();
    $limit = plan_limits($plan)[$type] ?? 0;
    if ($limit <= 0) {
        return;
    }
    $used = plan_usage(current_user_id())[$type] ?? 0;
    if ($used >= $limit) {
        log_activity('limit_reached', $type . ' (' . $limit . ')');
        flash('error', 'Your ' . plan_names()[$plan] . ' plan allows ' . $limit . ' ' . $type . '. Upgrade your plan to add more.');
        safe_redirect($backUrl);
    }
}

function plan_allows_export()
{
    return (int) (plan_limits(current_plan())['export'] ?? 0) === 1;
}

/** Days left on a paid plan / trial, or null for free. */
function plan_days_left()
{
    $acc = current_account();
    if (current_plan() === 'free' || (int) ($acc['role'] ?? 0) === ROLE_SUPERADMIN) {
        return null;
    }
    return max(0, (int) ceil(((int) $acc['plan_expires'] - time()) / 86400));
}

/** Kept for the old handlers: plan limits are now enforced per action. */
function checkPlanStatus()
{
    return true;
}

/* --------------------- Superadmin "login as" ----------------------- */

function is_impersonating()
{
    return !empty($_SESSION['impersonator']['id']);
}

function impersonate_start(array $target)
{
    $admin = $_SESSION['user'];
    log_activity('impersonate_start', 'Opened by ' . ($admin['email'] ?? ''), (int) $target['id']);
    session_regenerate_id(true);
    $_SESSION['impersonator'] = $admin;
    $_SESSION['user'] = [
        'id' => (int) $target['id'], 'name' => $target['name'], 'role' => (int) $target['role'], 'email' => $target['email'],
    ];
    unset($_SESSION['cached_permissions']);
}

function impersonate_stop()
{
    if (!is_impersonating()) {
        return;
    }
    $targetId = current_user_id();
    $admin = $_SESSION['impersonator'];
    unset($_SESSION['impersonator']);
    session_regenerate_id(true);
    $_SESSION['user'] = $admin;
    log_activity('impersonate_end', '', $targetId);
}

/* -------------------------------- Mail ------------------------------ */

/** Sends one HTML mail through SMTP (settings) or PHP mail(). */
/**
 * Mail for the site owner (website enquiries, support questions): goes to the support
 * address and also to the alerts address (e.g. the owner's Gmail), each address once.
 */
function pb_staff_mail($subject, $html)
{
    $sent = [];
    foreach ([setting('support_email'), setting('login_alert_email')] as $to) {
        $to = trim((string) $to);
        if (filter_var($to, FILTER_VALIDATE_EMAIL) && !in_array(strtolower($to), $sent, true)) {
            $sent[] = strtolower($to);
            sendEmail($to, $subject, $html);
        }
    }
    return count($sent) > 0;
}

/** Sends one mail and writes it to the mail log (Super Admin > Customer mails). */
function pb_send_mail($to, $subject, $html)
{
    $ctx = function_exists('mail_context') ? mail_context() : null;
    $GLOBALS['pb_mail_error'] = '';
    $ok = pb_send_mail_now($to, $subject, $html);
    $err = $ok ? '' : ((string) $GLOBALS['pb_mail_error'] !== '' ? (string) $GLOBALS['pb_mail_error'] : 'Not sent');
    if (is_array($ctx) && !empty($ctx['log_id'])) {
        // A queued mail: update its row instead of adding a new one.
        db_exec('UPDATE mail_log SET status = ?, error = ?, created_at = ? WHERE id = ?', 'ssii', [$ok ? 'sent' : 'failed', mb_substr($err, 0, 255), time(), (int) $ctx['log_id']]);
    } elseif (function_exists('mail_log_add') && filter_var($to, FILTER_VALIDATE_EMAIL)) {
        mail_log_add($to, $subject, $html, $ok, $ctx, $err);
    }
    return $ok;
}

function pb_send_mail_now($to, $subject, $html)
{
    if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
        return false;
    }
    $subject = str_replace(["\r", "\n"], ' ', (string) $subject);
    $from = (string) setting('mail_from');
    if (!filter_var($from, FILTER_VALIDATE_EMAIL)) {
        $from = app_config('edition') === 'licensed' ? 'no-reply@' . preg_replace('/^www\./', '', preg_replace('/:\d+$/', '', (string) ($_SERVER['HTTP_HOST'] ?? 'localhost'))) : 'connect@primebzr.com';
    }
    $fromName = str_replace(["\r", "\n", '"'], '', (string) setting('mail_from_name'));
    // Every mail says clearly which site sent it (the same inbox also gets mails from other sites).
    $site = trim(str_replace(["\r", "\n", '"'], '', (string) setting('site_name')));
    if ($site === '') {
        $site = 'PrimeBzr';
    }
    if ($fromName === '') {
        $fromName = $site;
    }
    if (stripos($subject, $site) === false) {
        $subject = '[' . $site . '] ' . $subject;
    }
    $host = trim((string) setting('smtp_host'));
    if ($host === '') {
        $headers = "From: \"$fromName\" <$from>\r\nReply-To: $from\r\nMIME-Version: 1.0\r\nContent-Type: text/html; charset=UTF-8\r\n";
        $ok = @mail($to, $subject, $html, $headers);
        if (!$ok) {
            $GLOBALS['pb_mail_error'] = 'The server could not send the mail (PHP mail). Check the SMTP settings.';
        }
        return $ok;
    }
    return pb_smtp_send($host, (int) setting('smtp_port'), (string) setting('smtp_secure'), (string) setting('smtp_user'),
        (string) setting('smtp_pass'), $from, $fromName, $to, $subject, $html);
}

function pb_smtp_send($host, $port, $secure, $user, $pass, $from, $fromName, $to, $subject, $html)
{
    $remote = ($secure === 'ssl' ? 'ssl://' : '') . $host . ':' . ($port ?: 587);
    $fp = @stream_socket_client($remote, $errno, $errstr, 15);
    if (!$fp) {
        error_log("[PrimeBzr] SMTP connect failed: $errstr");
        $GLOBALS['pb_mail_error'] = 'SMTP connect failed: ' . $errstr;
        return false;
    }
    stream_set_timeout($fp, 15);
    $read = function () use ($fp) {
        $data = '';
        while (($line = fgets($fp, 515)) !== false) {
            $data .= $line;
            if (isset($line[3]) && $line[3] === ' ') {
                break;
            }
        }
        return $data;
    };
    $cmd = function ($line, $expect) use ($fp, $read) {
        if ($line !== null) {
            fwrite($fp, $line . "\r\n");
        }
        $resp = $read();
        if (strpos($resp, (string) $expect) !== 0) {
            throw new RuntimeException('SMTP: ' . trim($resp));
        }
        return $resp;
    };
    try {
        $cmd(null, 220);
        $cmd('EHLO primebzr', 250);
        if ($secure === 'tls') {
            $cmd('STARTTLS', 220);
            stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT);
            $cmd('EHLO primebzr', 250);
        }
        if ($user !== '') {
            $cmd('AUTH LOGIN', 334);
            $cmd(base64_encode($user), 334);
            $cmd(base64_encode($pass), 235);
        }
        $cmd("MAIL FROM:<$from>", 250);
        $cmd("RCPT TO:<$to>", 250);
        $cmd('DATA', 354);
        $headers = 'From: =?UTF-8?B?' . base64_encode($fromName) . "?= <$from>\r\nTo: <$to>\r\nSubject: =?UTF-8?B?" . base64_encode($subject)
            . "?=\r\nDate: " . date('r') . "\r\nMIME-Version: 1.0\r\nContent-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n";
        $cmd($headers . "\r\n" . chunk_split(base64_encode($html)) . "\r\n.", 250);
        $cmd('QUIT', 221);
        fclose($fp);
        return true;
    } catch (Throwable $e) {
        error_log('[PrimeBzr] ' . $e->getMessage());
        $GLOBALS['pb_mail_error'] = $e->getMessage();
        fclose($fp);
        return false;
    }
}

/** Tells the superadmin who logged in (never includes passwords). */
function send_login_alert(array $user, $panel)
{
    if (setting('login_alert_enabled') !== '1') {
        return;
    }
    $to = (string) setting('login_alert_email');
    if (!filter_var($to, FILTER_VALIDATE_EMAIL) || strcasecmp($to, (string) ($user['email'] ?? '')) === 0) {
        return;
    }
    $rows = [
        'Panel' => $panel, 'Name' => $user['name'] ?? '', 'Email' => $user['email'] ?? '',
        'Partner ID' => $user['partner_id'] ?? '', 'Time' => date('d M Y, h:i A'), 'IP' => client_ip(),
        'Browser' => substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 200),
    ];
    $html = '<h3 style="font-family:Arial">New login on ' . e(setting('site_name')) . '</h3><table cellpadding="8" style="border-collapse:collapse;font-family:Arial;font-size:14px">';
    foreach ($rows as $k => $v) {
        if ($v !== '') {
            $html .= '<tr><td style="border:1px solid #ddd"><b>' . e($k) . '</b></td><td style="border:1px solid #ddd">' . e($v) . '</td></tr>';
        }
    }
    $html .= '</table>';
    sendEmail($to, 'Login: ' . ($user['email'] ?? $user['partner_id'] ?? ''), $html);
}

/**
 * Security alert: logs it and emails the Super Admin (security alert email, else the login alert email).
 * The same $key sends at most one email per 30 minutes, so an attack never floods the inbox.
 */
function security_alert($key, $title, array $details = [], $userId = null)
{
    global $conn;
    $summary = $title . ($details ? ' · ' . implode(' · ', array_map(function ($k, $v) {
        return $k . ': ' . $v;
    }, array_keys($details), $details)) : '');
    try {
        $id = hash('sha256', 'alert|' . $key);
        $since = time() - 1800;
        $stmt = $conn->prepare('SELECT COUNT(*) FROM login_attempts WHERE attempt_key = ? AND attempted_at > ?');
        $stmt->bind_param('si', $id, $since);
        $stmt->execute();
        $sent = (int) $stmt->get_result()->fetch_row()[0];
        $stmt->close();
        if ($sent > 0) {
            return; // already reported in the last 30 minutes
        }
        $now = time();
        $stmt = $conn->prepare('INSERT INTO login_attempts (attempt_key, attempted_at) VALUES (?, ?)');
        $stmt->bind_param('si', $id, $now);
        $stmt->execute();
        $stmt->close();
    } catch (Throwable $e) {
        error_log('[PrimeBzr] security alert throttle: ' . $e->getMessage());
    }

    log_activity('security_alert', mb_substr($summary, 0, 480), $userId === null ? current_user_id() : (int) $userId);
    $to = (string) (setting('security_alert_email') ?: setting('login_alert_email'));
    if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
        return;
    }
    $rows = array_merge($details, ['Time' => date('d M Y, h:i A T'), 'IP' => client_ip(),
        'Browser' => substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 200)]);
    $html = '<h3 style="font-family:Arial;color:#c0392b">Security alert: ' . e($title) . '</h3>'
        . '<table cellpadding="8" style="border-collapse:collapse;font-family:Arial;font-size:14px">';
    foreach ($rows as $k => $v) {
        $html .= '<tr><td style="border:1px solid #ddd"><b>' . e($k) . '</b></td><td style="border:1px solid #ddd">' . e($v) . '</td></tr>';
    }
    $html .= '</table><p style="font-family:Arial;font-size:13px">If this was not you or your team, open Super Admin &gt; Activity and change your password: '
        . e(main_url() . '/dashboard/superadmin/activity') . '</p>';
    sendEmail($to, '[Security] ' . $title . ' – ' . setting('site_name'), $html);
}

/** Updates last login info and writes the log / alert after a successful login. */
function record_login(array $user, $panel)
{
    // Remember the last panel, so the phone app opens it next time (see app.php).
    if (!headers_sent()) {
        $path = (string) parse_url(main_url(), PHP_URL_PATH);
        header('Set-Cookie: pb_panel=' . ($panel === 'Partner' ? 'partner' : 'dashboard') . '; Max-Age=31536000; Path=' . ($path === '' ? '/' : $path)
            . '; HttpOnly; SameSite=Lax' . (request_is_https() ? '; Secure' : ''), false);
    }
    global $conn;
    $id = (int) $user['id'];
    if ($panel === 'Dashboard') {
        $now = time();
        $ip = client_ip();
        // A Super Admin login from a new IP address is a security event.
        if ((int) ($user['role'] ?? 0) === ROLE_SUPERADMIN) {
            $lastIp = (string) db_value('SELECT last_ip FROM loginadmin WHERE id = ?', 'i', [$id]);
            if ($lastIp !== '' && $lastIp !== $ip) {
                security_alert('sa-newip:' . $id . ':' . $ip, 'Super Admin login from a new IP address', ['Account' => (string) ($user['email'] ?? ''), 'Previous IP' => $lastIp], $id);
            }
        }
        $stmt = $conn->prepare('UPDATE loginadmin SET last_login = ?, last_ip = ? WHERE id = ?');
        $stmt->bind_param('isi', $now, $ip, $id);
        $stmt->execute();
        $stmt->close();
    }
    log_activity($panel === 'Partner' ? 'partner_login' : 'login', $panel, $id);
    send_login_alert($user, $panel);
}
