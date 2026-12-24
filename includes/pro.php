<?php
/**
 * Pro features shared by the dashboard, the survey redirect flow, the API and cron:
 * Pro gate, account preferences, e-mail alerts, auto-pause at target, fraud flags,
 * webhooks, background tick, plan grants, referrals and Razorpay.
 * Loaded by includes/core.php. PHP 7.2 compatible.
 */
if (!defined('PB_CORE_LOADED')) {
    http_response_code(403);
    exit;
}

/* ------------------------------ Pro gate ----------------------------- */

/** Every Pro-only feature: key => [name, icon, one line, menu path]. */
function pro_features()
{
    return [
        'scorecard' => ['Vendor scorecard', 'ri-medal-line', 'Rank vendors by completion rate, fraud signals and cost per complete.', 'vendor-scorecard'],
        'profit' => ['Profit view', 'ri-funds-line', 'Client CPI minus vendor CPI: the real margin of every project.', 'profit'],
        'fraud' => ['Fraud shield', 'ri-shield-flash-line', 'Flags speeders, IP changes, repeated respondents and IP clusters.', 'fraud-shield'],
        'alerts' => ['Alerts & automation', 'ri-notification-badge-line', 'E-mail alerts, a daily summary and auto-pause when a project hits target.', 'alerts'],
        'client' => ['Client links & invoices', 'ri-file-list-3-line', 'A live progress page for your client and a ready-to-print invoice.', 'client-links'],
        'team' => ['Team activity & approvals', 'ri-team-line', 'See what partners did and approve their new vendors and projects.', 'team'],
        'api' => ['API & webhooks', 'ri-code-s-slash-line', 'Connect your own tools: a read-only API and instant result webhooks.', 'developers'],
    ];
}

/** True when the account (default: the logged-in one) is on Pro (paid or trial). The Super Admin always is. */
function is_pro($userId = null)
{
    if ($userId === null) {
        return current_plan() === 'pro';
    }
    static $cache = [];
    $userId = (int) $userId;
    if (!isset($cache[$userId])) {
        $u = db_rows('SELECT role, plan, plan_expires FROM loginadmin WHERE id = ?', 'i', [$userId]);
        $cache[$userId] = $u && ((int) $u[0]['role'] === ROLE_SUPERADMIN || user_plan($u[0]) === 'pro');
    }
    return $cache[$userId];
}

/**
 * Pro pages call this first. Not on Pro: prints the upgrade card and returns false, so the page stops there.
 */
function pro_gate($key)
{
    if (is_pro()) {
        return true;
    }
    $all = pro_features();
    $f = $all[$key];
    $cur = pricing_currency();
    $year = (float) plan_price('pro', $cur);
    $day = $year / 365;
    echo '<div class="pb-pro-lock card"><div class="card-body">';
    echo '<span class="pb-pro-lock-ico"><i class="' . e($f[1]) . '"></i></span>';
    echo '<span class="pb-pro-chip"><i class="ri-vip-crown-2-fill"></i> Pro feature</span>';
    echo '<h3>' . e($f[0]) . '</h3><p class="pb-pro-lock-sub">' . e($f[2]) . '</p>';
    echo '<div class="pb-pro-lock-list">';
    foreach ($all as $k => $x) {
        echo '<div class="' . ($k === $key ? 'is-on' : '') . '"><i class="' . e($x[1]) . '"></i><span><b>' . e($x[0]) . '</b><small>' . e($x[2]) . '</small></span></div>';
    }
    echo '</div>';
    echo '<a href="' . e(app_url('billing') . '?plan=pro') . '" class="btn btn-warning btn-lg pb-shine pb-pro-lock-btn"><i class="ri-rocket-2-line"></i> Unlock with Pro</a>';
    if ($year > 0) {
        echo '<div class="small text-muted mt-2">' . e(fmt_money(round($day, $day < 10 ? 2 : 0), $cur)) . ' a day · ' . e(fmt_money($year, $cur)) . ' a year · everything unlimited</div>';
    }
    echo '</div></div>';
    return false;
}

/** Small "PRO" tag for menus and buttons. */
function pro_tag()
{
    return '<span class="pb-pro-tag">PRO</span>';
}

/* ------------------------- Account preferences ----------------------- */

function acct_pref_defaults()
{
    return [
        'alert_email' => '',          // empty = the account e-mail
        'alert_80' => '1',            // project reached 80 % of its target
        'alert_target' => '1',        // project reached its target
        'alert_vendor' => '1',        // vendor terminate rate too high today
        'vendor_term_pct' => '70',
        'daily_summary' => '1',
        'tips_mails' => '1',          // setup reminders, review / referral mails and offers (0 = unsubscribed)
        'auto_pause' => '1',          // pause the project when completes reach the target
        'fraud_min_seconds' => '60',  // a complete faster than this is a "speeder"
        'fraud_subnet_min' => '5',    // entries from one /24 network on one project
        'approve_partner' => '0',     // partners' new vendors / projects wait for approval
        'webhook_url' => '',
        'webhook_secret' => '',
        'webhook_created' => '1',     // send lead.created
        'webhook_result' => '1',      // send lead.result
        'sa_seen_security' => '0',    // Super Admin: last time Activity & Security was opened (menu number)
    ];
}

function acct_prefs($userId, $reload = false)
{
    static $cache = [];
    $userId = (int) $userId;
    if ($reload || !isset($cache[$userId])) {
        $raw = db_value('SELECT prefs FROM loginadmin WHERE id = ?', 'i', [$userId]);
        $data = json_decode((string) $raw, true);
        $cache[$userId] = array_merge(acct_pref_defaults(), is_array($data) ? $data : []);
    }
    return $cache[$userId];
}

function acct_pref($userId, $key)
{
    $p = acct_prefs($userId);
    return isset($p[$key]) ? (string) $p[$key] : '';
}

function acct_pref_save($userId, array $values)
{
    global $conn;
    $data = acct_prefs($userId, true);
    foreach ($values as $k => $v) {
        if (array_key_exists($k, acct_pref_defaults())) {
            $data[$k] = (string) $v;
        }
    }
    $json = json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    $stmt = $conn->prepare('UPDATE loginadmin SET prefs = ? WHERE id = ?');
    $stmt->bind_param('si', $json, $userId);
    $stmt->execute();
    $stmt->close();
    acct_prefs($userId, true);
}

/** Runs an INSERT / UPDATE / DELETE and returns the affected rows. */
function db_exec($sql, $types = '', array $params = [])
{
    global $conn;
    $stmt = $conn->prepare($sql);
    if ($types !== '') {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $n = $stmt->affected_rows;
    $stmt->close();
    return $n;
}

/* -------------------------------- Alerts ------------------------------ */

/** True the first time a key is used for an account (so an alert goes out only once). */
function alert_once($userId, $key)
{
    $now = time();
    return db_exec('INSERT IGNORE INTO alert_log (user_id, akey, sent_at) VALUES (?, ?, ?)', 'isi', [(int) $userId, substr($key, 0, 120), $now]) > 0;
}

/** Sends an alert mail to the account's alert e-mail (or its login e-mail). */
function alert_mail($userId, $subject, $bodyHtml)
{
    $to = acct_pref($userId, 'alert_email');
    if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
        $to = (string) db_value('SELECT email FROM loginadmin WHERE id = ?', 'i', [(int) $userId]);
    }
    if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
        return false;
    }
    $site = e(setting('site_name'));
    $html = '<div style="font-family:Arial,sans-serif;max-width:560px;margin:auto;color:#1f2937">'
        . '<div style="font-size:18px;font-weight:bold;color:#405189;margin-bottom:12px">' . $site . '</div>'
        . $bodyHtml
        . '<p style="margin-top:20px"><a href="' . e(main_url() . '/dashboard/') . '" style="background:#405189;color:#fff;padding:10px 16px;border-radius:8px;text-decoration:none">Open dashboard</a></p>'
        . '<p style="font-size:12px;color:#6b7280;margin-top:20px">You get this because alerts are on in ' . $site . ' &gt; Alerts &amp; automation.</p></div>';
    return sendEmail($to, $subject, $html);
}

/* --------------------- After a respondent comes back -------------------- */

/** Work that must not slow down the respondent's redirect: runs after the response is sent. */
function pb_defer(callable $fn)
{
    static $queue = null;
    if ($queue === null) {
        $queue = [];
        register_shutdown_function(function () use (&$queue) {
            ignore_user_abort(true);
            @set_time_limit(60);
            // Send everything first (the output filter may still add a CSRF token to the session).
            while (ob_get_level() > 0) {
                @ob_end_flush();
            }
            @flush();
            // Then let go of the session: background jobs (mail, webhooks) can take seconds,
            // and the user's next page or image request must not wait for them.
            if (session_status() === PHP_SESSION_ACTIVE) {
                session_write_close();
            }
            // Finish the response so the browser is done; the jobs run after it.
            if (function_exists('fastcgi_finish_request')) {
                @fastcgi_finish_request();
            } elseif (function_exists('litespeed_finish_request')) {
                @litespeed_finish_request(); // Hostinger (LiteSpeed)
            }
            foreach ($queue as $job) {
                try {
                    $job();
                } catch (Throwable $e) {
                    error_log('[PrimeBzr] deferred job failed: ' . $e->getMessage());
                }
            }
        });
    }
    $queue[] = $fn;
}

/** Target of a project = sum of the targets of its survey links (0 = no target). */
function project_target($pid, $userId)
{
    return (int) db_value('SELECT COALESCE(SUM(target), 0) FROM surveylinks WHERE pid = ? AND login_id = ?', 'si', [(string) $pid, (int) $userId]);
}

/** A lead was created (respondent entered). Queues the webhook. */
function pro_after_entry($assignId)
{
    $row = pro_lead_row($assignId);
    if (!$row || !is_pro((int) $row['login_id'])) {
        return;
    }
    $uid = (int) $row['login_id'];
    if (acct_pref($uid, 'webhook_url') !== '' && acct_pref($uid, 'webhook_created') === '1') {
        webhook_queue($uid, 'lead.created', pro_lead_payload($row));
        pb_defer(function () use ($uid) { webhook_deliver_due(3, $uid); });
    }
}

/** A result came back (complete, terminate, quota full, security). Auto-pause, alerts and webhook. */
function pro_after_result($assignId)
{
    $row = pro_lead_row($assignId);
    if (!$row || !is_pro((int) $row['login_id'])) {
        return;
    }
    $uid = (int) $row['login_id'];
    if (acct_pref($uid, 'webhook_url') !== '' && acct_pref($uid, 'webhook_result') === '1') {
        webhook_queue($uid, 'lead.result', pro_lead_payload($row));
    }
    pb_defer(function () use ($row, $uid) {
        pro_check_targets($row);
        pro_check_vendor_rate($row);
        webhook_deliver_due(3, $uid);
    });
}

function pro_lead_row($assignId)
{
    $r = db_rows('SELECT a.id, a.pid, a.project_link_id, a.vendor_id, a.uid, a.assign_uid, a.result, a.ip, a.receiver_ip, a.created_ts, a.updated_ts, a.login_id,
            p.pname, p.cname, p.status, s.countryName, v.name vname
        FROM assign a
        LEFT JOIN project p ON p.pid = a.pid AND p.login_id = a.login_id
        LEFT JOIN surveylinks s ON s.id = a.project_link_id
        LEFT JOIN vendors v ON v.vendor_id = a.vendor_id AND v.login_id = a.login_id
        WHERE a.id = ?', 'i', [(int) $assignId]);
    return $r ? $r[0] : null;
}

function pro_lead_payload(array $row)
{
    $names = [0 => 'in_progress', 1 => 'complete', 2 => 'quota_full', 3 => 'terminate', 4 => 'security_terminate'];
    return [
        'lead_id' => (int) $row['id'],
        'project_id' => (string) $row['pid'],
        'project_name' => (string) $row['pname'],
        'country' => (string) $row['countryName'],
        'vendor_id' => (string) $row['vendor_id'],
        'vendor_name' => (string) $row['vname'],
        'respondent_id' => (string) $row['uid'],
        'result' => $names[(int) $row['result']] ?? 'unknown',
        'ip' => (string) $row['ip'],
        'started_at' => (int) $row['created_ts'] > 0 ? gmdate('c', (int) $row['created_ts']) : null,
        'finished_at' => (int) $row['updated_ts'] > 0 ? gmdate('c', (int) $row['updated_ts']) : null,
        'seconds_in_survey' => (int) $row['updated_ts'] > 0 && (int) $row['created_ts'] > 0 ? (int) $row['updated_ts'] - (int) $row['created_ts'] : null,
    ];
}

/** 80 % alert, target alert and auto-pause. */
function pro_check_targets(array $row)
{
    if ((int) $row['result'] !== 1) {
        return;
    }
    $uid = (int) $row['login_id'];
    $pid = (string) $row['pid'];
    $target = project_target($pid, $uid);
    if ($target <= 0) {
        return;
    }
    $done = (int) db_value('SELECT COUNT(*) FROM assign WHERE pid = ? AND login_id = ? AND result = 1', 'si', [$pid, $uid]);
    $name = e($row['pname'] !== null && $row['pname'] !== '' ? $row['pname'] : $pid);
    if ($done >= $target) {
        $paused = false;
        if (acct_pref($uid, 'auto_pause') === '1' && ($row['status'] ?? 'live') === 'live') {
            $paused = db_exec("UPDATE project SET status = 'paused' WHERE pid = ? AND login_id = ? AND status = 'live'", 'si', [$pid, $uid]) > 0;
            if ($paused) {
                log_activity('project_auto_paused', 'PID ' . $pid . ' · ' . $done . '/' . $target . ' completes', $uid);
            }
        }
        if (acct_pref($uid, 'alert_target') === '1' && alert_once($uid, 'p100:' . $pid)) {
            alert_mail($uid, 'Target reached: ' . html_entity_decode($name) . ' (' . $done . '/' . $target . ')',
                '<h2 style="margin:0 0 8px">Target reached 🎯</h2><p><b>' . $name . '</b> (PID ' . e($pid) . ') has <b>' . $done . '</b> completes of a target of <b>' . $target . '</b>.</p>'
                . ($paused ? '<p>We <b>paused</b> the project, so new respondents go back to vendors as quota full. Set it live again in All Projects if the client wants more.</p>'
                    : '<p>The project is still taking respondents. Pause it in All Projects if the client needs no more.</p>'));
        }
    } elseif ($done >= 0.8 * $target && acct_pref($uid, 'alert_80') === '1' && alert_once($uid, 'p80:' . $pid)) {
        alert_mail($uid, '80% done: ' . html_entity_decode($name) . ' (' . $done . '/' . $target . ')',
            '<h2 style="margin:0 0 8px">80% of the target is done</h2><p><b>' . $name . '</b> (PID ' . e($pid) . ') has <b>' . $done . '</b> of <b>' . $target . '</b> completes. Time to slow vendors down or ask the client for more quota.</p>');
    }
}

/** Vendor terminate rate today above the account's limit (at least 20 finished leads). */
function pro_check_vendor_rate(array $row)
{
    if ((int) $row['result'] !== 3 && (int) $row['result'] !== 4) {
        return;
    }
    $uid = (int) $row['login_id'];
    if (acct_pref($uid, 'alert_vendor') !== '1') {
        return;
    }
    $since = time() - 86400;
    $r = db_rows('SELECT SUM(result > 0) fin, SUM(result IN (3, 4)) bad FROM assign WHERE login_id = ? AND vendor_id = ? AND created_ts >= ?', 'isi', [$uid, (string) $row['vendor_id'], $since]);
    $fin = (int) ($r[0]['fin'] ?? 0);
    $bad = (int) ($r[0]['bad'] ?? 0);
    $limit = max(10, min(100, (int) acct_pref($uid, 'vendor_term_pct')));
    if ($fin < 20 || $bad * 100 < $limit * $fin) {
        return;
    }
    if (!alert_once($uid, 'vterm:' . $row['vendor_id'] . ':' . date('Ymd'))) {
        return;
    }
    $vname = e($row['vname'] ?: $row['vendor_id']);
    alert_mail($uid, 'Vendor alert: ' . html_entity_decode($vname) . ' terminate rate ' . round($bad * 100 / $fin) . '%',
        '<h2 style="margin:0 0 8px">Vendor quality alert</h2><p>In the last 24 hours <b>' . $vname . '</b> sent <b>' . $fin . '</b> finished respondents and <b>' . $bad . '</b> (' . round($bad * 100 / $fin) . '%) were terminates or security terminates. Your alert level is ' . $limit . '%.</p><p>Check the vendor in Vendor scorecard and Fraud shield.</p>');
}

/* -------------------------------- Webhooks ---------------------------- */

function webhook_queue($userId, $event, array $data)
{
    $url = acct_pref($userId, 'webhook_url');
    if ($url === '') {
        return;
    }
    $payload = json_encode(['event' => $event, 'sent_at' => gmdate('c'), 'data' => $data], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    $now = time();
    db_exec('INSERT INTO webhook_queue (user_id, event, url, payload, status, attempts, next_at, created_at) VALUES (?, ?, ?, ?, \'pending\', 0, ?, ?)',
        'isssii', [(int) $userId, $event, $url, $payload, $now, $now]);
}

/** POSTs one webhook. Returns [http code, error]. */
function webhook_post($url, $secret, $payload)
{
    if (!function_exists('curl_init')) {
        return [0, 'cURL is not available on this server'];
    }
    $sig = 'sha256=' . hash_hmac('sha256', $payload, (string) $secret);
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $payload,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 5,
        CURLOPT_CONNECTTIMEOUT => 3,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_PROTOCOLS => CURLPROTO_HTTPS | CURLPROTO_HTTP,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'User-Agent: ' . (pb_licensed() ? 'Dashboard' : 'PrimeBzr') . '-Webhooks/1.0', (pb_licensed() ? 'X-Webhook-Signature: ' : 'X-PrimeBzr-Signature: ') . $sig],
    ]);
    curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err = curl_error($ch);
    curl_close($ch);
    return [$code, $err];
}

/** Sends due webhooks (optionally of one account). Failed ones retry 5 times with growing gaps. */
function webhook_deliver_due($limit = 20, $userId = 0)
{
    $now = time();
    $rows = $userId > 0
        ? db_rows("SELECT * FROM webhook_queue WHERE status = 'pending' AND next_at <= ? AND user_id = ? ORDER BY id LIMIT " . (int) $limit, 'ii', [$now, (int) $userId])
        : db_rows("SELECT * FROM webhook_queue WHERE status = 'pending' AND next_at <= ? ORDER BY id LIMIT " . (int) $limit, 'i', [$now]);
    foreach ($rows as $w) {
        // Claim it first, so two requests never send the same webhook.
        if (db_exec("UPDATE webhook_queue SET next_at = ? WHERE id = ? AND status = 'pending' AND next_at = ?", 'iii', [$now + 120, (int) $w['id'], (int) $w['next_at']]) === 0) {
            continue;
        }
        list($code, $err) = webhook_post($w['url'], acct_pref((int) $w['user_id'], 'webhook_secret'), $w['payload']);
        $attempts = (int) $w['attempts'] + 1;
        if ($code >= 200 && $code < 300) {
            db_exec("UPDATE webhook_queue SET status = 'sent', attempts = ?, last_code = ?, last_error = '' WHERE id = ?", 'iii', [$attempts, $code, (int) $w['id']]);
        } else {
            $status = $attempts >= 6 ? 'failed' : 'pending';
            $next = $now + [60, 300, 1800, 7200, 21600, 43200][min(5, $attempts - 1)];
            $msg = substr($err !== '' ? $err : 'HTTP ' . $code, 0, 255);
            db_exec('UPDATE webhook_queue SET status = ?, attempts = ?, next_at = ?, last_code = ?, last_error = ? WHERE id = ?', 'siiisi', [$status, $attempts, $next, $code, $msg, (int) $w['id']]);
        }
    }
}

/* ------------------------- Background tick (cron) ---------------------- */

/**
 * Daily summaries and webhook retries. Runs from cron.php, or at most every 5 minutes after a dashboard page
 * (so it works on shared hosting without a cron job).
 */
function pro_tick($force = false)
{
    if (!$force) {
        $last = (int) setting('pro_tick_at', '0');
        if ($last > time() - 300) {
            return;
        }
    }
    setting_save('pro_tick_at', (string) time());
    webhook_deliver_due(30);
    pro_daily_summaries(25);
    if (function_exists('mail_queue_run')) {
        try {
            mail_queue_run(20);
            mail_auto_run(10);
            // The mail log keeps 180 days.
            db_exec('DELETE FROM mail_log WHERE created_at < ?', 'i', [time() - 180 * 86400]);
        } catch (Throwable $e) {
            error_log('[PrimeBzr] mails: ' . $e->getMessage());
        }
    }
    // Keep the queue small: sent webhooks older than 30 days go.
    db_exec("DELETE FROM webhook_queue WHERE status = 'sent' AND created_at < ?", 'i', [time() - 30 * 86400]);
    // Cached numbers older than a day are never read again.
    try {
        db_exec('DELETE FROM pb_cache WHERE t < ?', 'i', [time() - 86400]);
    } catch (Throwable $e) {
    }
}

/** Sends the daily summary to Pro accounts after 7 pm their time (once a day). */
function pro_daily_summaries($max = 25)
{
    $now = time();
    $rows = db_rows("SELECT id, name, email, timezone, prefs, role, plan, plan_expires FROM loginadmin
        WHERE status = 1 AND role = 2 AND plan = 'pro' AND plan_expires > ? ORDER BY id", 'i', [$now]);
    $sent = 0;
    foreach ($rows as $u) {
        $uid = (int) $u['id'];
        if (acct_pref($uid, 'daily_summary') !== '1') {
            continue;
        }
        $tz = valid_timezone((string) $u['timezone']) ? $u['timezone'] : 'Asia/Kolkata';
        $local = new DateTime('now', new DateTimeZone($tz));
        if ((int) $local->format('G') < 19) {
            continue;
        }
        $day = $local->format('Y-m-d');
        if (!alert_once($uid, 'daily:' . $day)) {
            continue;
        }
        $start = (new DateTime($day . ' 00:00:00', new DateTimeZone($tz)))->getTimestamp();
        $k = db_rows('SELECT COUNT(*) n, COALESCE(SUM(result = 1), 0) c, COALESCE(SUM(result = 3), 0) t, COALESCE(SUM(result = 2), 0) q, COALESCE(SUM(result = 4), 0) s FROM assign FORCE INDEX (idx_assign_owner_cover) WHERE login_id = ? AND created_ts >= ?', 'ii', [$uid, $start])[0];
        $top = db_rows('SELECT a.pid, p.pname, SUM(a.result = 1) c, COUNT(*) n FROM assign a FORCE INDEX (idx_assign_owner_cover) LEFT JOIN project p ON p.pid = a.pid AND p.login_id = a.login_id
            WHERE a.login_id = ? AND a.created_ts >= ? GROUP BY a.pid, p.pname ORDER BY c DESC, n DESC LIMIT 5', 'ii', [$uid, $start]);
        $list = '';
        foreach ($top as $t) {
            $list .= '<tr><td style="padding:6px 8px;border-bottom:1px solid #eee">' . e($t['pname'] ?: $t['pid']) . '</td><td style="padding:6px 8px;border-bottom:1px solid #eee;text-align:right">' . (int) $t['c'] . ' / ' . (int) $t['n'] . '</td></tr>';
        }
        $fin = (int) $k['c'] + (int) $k['t'] + (int) $k['q'] + (int) $k['s'];
        $html = '<h2 style="margin:0 0 6px">Today at a glance · ' . e($local->format('d M Y')) . '</h2>'
            . '<p style="margin:0 0 12px;color:#6b7280">Hi ' . e(strtok((string) $u['name'], ' ')) . ', here is what happened today.</p>'
            . '<table style="width:100%;border-collapse:collapse;margin-bottom:12px"><tr>'
            . '<td style="padding:10px;background:#eef2ff;border-radius:8px;text-align:center"><div style="font-size:22px;font-weight:bold">' . (int) $k['n'] . '</div><div style="font-size:12px">Leads</div></td><td style="width:8px"></td>'
            . '<td style="padding:10px;background:#ecfdf5;border-radius:8px;text-align:center"><div style="font-size:22px;font-weight:bold;color:#059669">' . (int) $k['c'] . '</div><div style="font-size:12px">Completes</div></td><td style="width:8px"></td>'
            . '<td style="padding:10px;background:#fef2f2;border-radius:8px;text-align:center"><div style="font-size:22px;font-weight:bold;color:#dc2626">' . (int) $k['t'] . '</div><div style="font-size:12px">Terminates</div></td><td style="width:8px"></td>'
            . '<td style="padding:10px;background:#fffbeb;border-radius:8px;text-align:center"><div style="font-size:22px;font-weight:bold;color:#d97706">' . ($fin > 0 ? round((int) $k['c'] * 100 / $fin) : 0) . '%</div><div style="font-size:12px">Completion rate</div></td>'
            . '</tr></table>'
            . ($list !== '' ? '<p style="margin:0 0 6px;font-weight:bold">Top projects (completes / leads)</p><table style="width:100%;border-collapse:collapse">' . $list . '</table>' : '<p>No leads today.</p>');
        alert_mail($uid, 'Daily summary: ' . (int) $k['c'] . ' completes from ' . (int) $k['n'] . ' leads', $html);
        if (++$sent >= $max) {
            break;
        }
    }
}

/* ----------------------------- Fraud signals --------------------------- */

/**
 * Flagged leads of an account in a time range. Each row gets flags: speed, ipchg, dup, subnet.
 */
function fraud_rows($userId, $fromTs, $toTs, $limit = 500, $offset = 0, $countOnly = false)
{
    $minSec = max(5, (int) acct_pref($userId, 'fraud_min_seconds'));
    $subnetMin = max(2, (int) acct_pref($userId, 'fraud_subnet_min'));
    $sql = 'FROM (SELECT a.id, a.pid, a.vendor_id, a.uid, a.result, a.ip, a.receiver_ip, a.created_ts, a.updated_ts, a.project_link_id,
            (a.result = 1 AND a.updated_ts > 0 AND a.updated_ts - a.created_ts < ?) speed,
            (a.result > 0 AND COALESCE(a.receiver_ip, \'\') <> \'\' AND a.receiver_ip <> a.ip) ipchg,
            (d.uid IS NOT NULL) dup,
            (n.net IS NOT NULL) subnet
        FROM assign a FORCE INDEX (idx_assign_owner_cover)
        LEFT JOIN (SELECT pid, vendor_id, uid FROM assign FORCE INDEX (idx_assign_owner_cover) WHERE login_id = ? AND created_ts >= ? AND created_ts < ? GROUP BY pid, vendor_id, uid HAVING COUNT(*) > 1) d
            ON d.pid = a.pid AND d.vendor_id = a.vendor_id AND d.uid = a.uid
        LEFT JOIN (SELECT pid, SUBSTRING_INDEX(ip, \'.\', 3) net FROM assign FORCE INDEX (idx_assign_owner_cover) WHERE login_id = ? AND created_ts >= ? AND created_ts < ? AND ip LIKE \'%.%.%.%\'
                   GROUP BY pid, net HAVING COUNT(*) >= ?) n
            ON n.pid = a.pid AND n.net = SUBSTRING_INDEX(a.ip, \'.\', 3)
        WHERE a.login_id = ? AND a.created_ts >= ? AND a.created_ts < ?) f
        WHERE f.speed OR f.ipchg OR f.dup OR f.subnet';
    $types = 'iiiiiiiiiii';
    $params = [$minSec, $userId, $fromTs, $toTs, $userId, $fromTs, $toTs, $subnetMin, $userId, $fromTs, $toTs];
    if ($countOnly) {
        return db_rows('SELECT COUNT(*) n, COALESCE(SUM(speed), 0) speed, COALESCE(SUM(ipchg), 0) ipchg, COALESCE(SUM(dup), 0) dup, COALESCE(SUM(subnet), 0) subnet ' . $sql, $types, $params)[0];
    }
    return db_rows('SELECT f.* ' . $sql . ' ORDER BY f.id DESC LIMIT ' . (int) $limit . ' OFFSET ' . (int) $offset, $types, $params);
}

/* ------------------------- Plans, referrals, Razorpay ------------------- */

/** Extends (or starts) a plan and returns the new expiry. Used by Super Admin approvals and Razorpay. */
function grant_plan($userId, $plan, $days)
{
    global $conn;
    $row = db_rows('SELECT plan, plan_expires FROM loginadmin WHERE id = ?', 'i', [(int) $userId]);
    if (!$row) {
        return 0;
    }
    $from = ($row[0]['plan'] === $plan && (int) $row[0]['plan_expires'] > time()) ? (int) $row[0]['plan_expires'] : time();
    $exp = $from + (int) $days * 86400;
    $stmt = $conn->prepare('UPDATE loginadmin SET plan = ?, plan_expires = ? WHERE id = ?');
    $stmt->bind_param('sii', $plan, $exp, $userId);
    $stmt->execute();
    $stmt->close();
    log_activity('plan_changed', plan_names()[$plan] . ' till ' . fmt_date($exp), (int) $userId);
    return $exp;
}

function plan_days_for($plan)
{
    return $plan === 'pro' ? 365 : 30;
}

/** The account's referral code (made on first use). */
function referral_code($userId)
{
    $code = (string) db_value('SELECT ref_code FROM loginadmin WHERE id = ?', 'i', [(int) $userId]);
    if ($code !== '') {
        return $code;
    }
    do {
        $code = strtoupper(substr(bin2hex(random_bytes(5)), 0, 8));
    } while ((int) db_value('SELECT COUNT(*) FROM loginadmin WHERE ref_code = ?', 's', [$code]) > 0);
    db_exec('UPDATE loginadmin SET ref_code = ? WHERE id = ?', 'si', [$code, (int) $userId]);
    return $code;
}

function referral_link($userId)
{
    return main_url() . '/dashboard/register?ref=' . rawurlencode(referral_code($userId));
}

/** Called right after a sign-up: links the new account to the person who referred it. */
function referral_attach($newUserId, $code, $email)
{
    $code = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) $code));
    if ($code === '' || setting('referral_enabled') !== '1') {
        return;
    }
    $ref = db_rows('SELECT id, email FROM loginadmin WHERE ref_code = ? AND status = 1', 's', [$code]);
    if (!$ref || (int) $ref[0]['id'] === (int) $newUserId || strcasecmp($ref[0]['email'], (string) $email) === 0) {
        return;
    }
    $now = time();
    db_exec('UPDATE loginadmin SET referred_by = ? WHERE id = ? AND referred_by = 0', 'ii', [(int) $ref[0]['id'], (int) $newUserId]);
    db_exec('INSERT IGNORE INTO referrals (referrer_id, referred_id, status, created_at) VALUES (?, ?, \'joined\', ?)', 'iii', [(int) $ref[0]['id'], (int) $newUserId, $now]);
    log_activity('referral_joined', (string) $email, (int) $ref[0]['id']);
}

/** First confirmed payment of a referred account: the referrer gets free Pro days (or more days on the paid plan they have). */
function referral_reward($payerId)
{
    if (setting('referral_enabled') !== '1') {
        return;
    }
    $r = db_rows("SELECT id, referrer_id FROM referrals WHERE referred_id = ? AND status = 'joined'", 'i', [(int) $payerId]);
    if (!$r) {
        return;
    }
    $days = max(1, min(365, (int) setting('referral_days')));
    $now = time();
    if (db_exec("UPDATE referrals SET status = 'rewarded', reward_days = ?, rewarded_at = ? WHERE id = ? AND status = 'joined'", 'iii', [$days, $now, (int) $r[0]['id']]) === 0) {
        return;
    }
    $referrer = db_rows('SELECT id, email, name, plan, plan_expires FROM loginadmin WHERE id = ?', 'i', [(int) $r[0]['referrer_id']]);
    if (!$referrer) {
        return;
    }
    $cur = user_plan($referrer[0]);
    $plan = $cur === 'basic' ? 'basic' : 'pro';
    $exp = grant_plan((int) $referrer[0]['id'], $plan, $days);
    log_activity('referral_reward', $days . ' days of ' . plan_names()[$plan], (int) $referrer[0]['id']);
    pb_send_mail($referrer[0]['email'], 'You earned ' . $days . ' free days of ' . plan_names()[$plan] . '!',
        '<p>Hi ' . e(strtok((string) $referrer[0]['name'], ' ')) . ',</p><p>Someone you invited just upgraded. As a thank you, your <b>' . e(plan_names()[$plan]) . '</b> plan now runs until <b>' . e(fmt_date($exp)) . '</b>.</p><p>Keep sharing your link from Refer &amp; earn in your dashboard.</p>');
}

/** The PayPal link for customers outside India, or '' while PayPal is switched off or has no link. */
function paypal_link_on()
{
    $link = trim((string) setting('paypal_link'));
    return setting('paypal_enabled') === '1' && preg_match('#^https://#i', $link) ? $link : '';
}

function razorpay_on()
{
    return setting('razorpay_enabled') === '1' && trim((string) setting('razorpay_key_id')) !== '' && trim((string) setting('razorpay_key_secret')) !== '';
}

/** Calls the Razorpay REST API. Returns [http code, decoded body]. */
function razorpay_api($method, $path, array $body = null)
{
    if (!function_exists('curl_init')) {
        return [0, ['error' => ['description' => 'cURL is not available on this server']]];
    }
    $ch = curl_init('https://api.razorpay.com/v1/' . ltrim($path, '/'));
    $opts = [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 15,
        CURLOPT_USERPWD => trim((string) setting('razorpay_key_id')) . ':' . trim((string) setting('razorpay_key_secret')),
        CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
        CURLOPT_CUSTOMREQUEST => $method,
    ];
    if ($body !== null) {
        $opts[CURLOPT_POSTFIELDS] = json_encode($body);
    }
    curl_setopt_array($ch, $opts);
    $res = curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    $data = json_decode((string) $res, true);
    return [$code, is_array($data) ? $data : []];
}

/**
 * Marks a Razorpay order as paid and switches the plan on (once). Used by the checkout callback and the webhook.
 * Returns the new expiry, or 0 when the order was unknown or already handled.
 */
function razorpay_activate($orderId, $paymentId)
{
    $pay = db_rows("SELECT * FROM payments WHERE order_id = ? AND gateway = 'razorpay'", 's', [(string) $orderId]);
    // status 5 = online payment started (not paid yet); it only counts once verified.
    if (!$pay || (int) $pay[0]['status'] !== 5) {
        return 0;
    }
    $pay = $pay[0];
    if (db_exec("UPDATE payments SET status = 1, payment_id = ? WHERE id = ? AND status = 5", 'si', [(string) $paymentId, (int) $pay['id']]) === 0) {
        return 0;
    }
    $user = db_rows('SELECT id, name FROM loginadmin WHERE email = ?', 's', [$pay['email']]);
    if (!$user) {
        return 0;
    }
    $uid = (int) $user[0]['id'];
    $plan = in_array($pay['plan'], ['basic', 'pro'], true) ? $pay['plan'] : 'basic';
    $exp = grant_plan($uid, $plan, plan_days_for($plan));
    log_activity('payment_online', 'Razorpay ' . $paymentId . ' · ' . fmt_money($pay['amount'], $pay['currency'] ?: 'INR'), $uid);
    referral_reward($uid);
    mail_context(['type' => 'payment', 'user_id' => $uid]);
    pb_send_mail($pay['email'], 'Your ' . plan_names()[$plan] . ' plan is active', mail_plan_active_html($user[0]['name'] ?? '', $plan, $exp, (string) $paymentId));
    $admin = (string) (setting('payment_alert_email') ?: setting('login_alert_email'));
    if (filter_var($admin, FILTER_VALIDATE_EMAIL)) {
        pb_send_mail($admin, 'Online payment: ' . fmt_money($pay['amount'], $pay['currency'] ?: 'INR') . ' ' . ucfirst($plan) . ' from ' . $pay['email'],
            '<p>Razorpay payment <b>' . e($paymentId) . '</b> (order ' . e($orderId) . ') was verified and the plan was switched on automatically.</p>');
    }
    return $exp;
}

/* ------------------------------ Client links --------------------------- */

function share_url($token)
{
    return main_url() . '/report?t=' . rawurlencode((string) $token);
}

/* --------------------------- Partner approvals ------------------------- */

/** True when something a partner adds must wait for the owner's approval. */
function partner_needs_approval()
{
    return APP_CONTEXT === 'partner' && is_pro(current_user_id()) && acct_pref(current_user_id(), 'approve_partner') === '1';
}

function pending_approvals_count($userId)
{
    return (int) db_value("SELECT (SELECT COUNT(*) FROM vendors WHERE login_id = ? AND status = 2) + (SELECT COUNT(*) FROM project WHERE login_id = ? AND status = 'pending')", 'ii', [(int) $userId, (int) $userId]);
}
