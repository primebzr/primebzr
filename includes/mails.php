<?php
/*
 * Mail log and customer mails.
 * - Every mail sent through pb_send_mail() is written to mail_log (who, what, sent or failed), so the
 *   Super Admin can read it and send it again from Super Admin > Customer mails.
 * - Automatic customer mails (setup reminder, plan ending / ended, review request, referral invite)
 *   go out from pro_tick(), once per account and event (alert_log keeps track).
 */

/** Kind of mail => [label, icon, colour]. */
function mail_types()
{
    return [
        'setup' => ['Setup reminder', 'ri-list-check-2', 'info'],
        'ending' => ['Plan ending soon', 'ri-time-line', 'warning'],
        'expired' => ['Plan ended', 'ri-calendar-close-line', 'danger'],
        'review' => ['Review request', 'ri-star-smile-line', 'success'],
        'referral' => ['Referral invite', 'ri-gift-line', 'primary'],
        'referral_reward' => ['Referral reward', 'ri-gift-2-line', 'primary'],
        'payment' => ['Payment & plan', 'ri-bank-card-line', 'success'],
        'password' => ['Password reset', 'ri-lock-password-line', 'secondary'],
        'alert' => ['Project alerts', 'ri-notification-3-line', 'info'],
        'project' => ['Project to vendor', 'ri-folder-chart-line', 'info'],
        'support' => ['Support reply', 'ri-customer-service-2-line', 'info'],
        'staff' => ['To the PrimeBzr team', 'ri-shield-user-line', 'secondary'],
        'security' => ['Login & security', 'ri-shield-check-line', 'secondary'],
        'test' => ['Test mail', 'ri-flask-line', 'secondary'],
        'broadcast' => ['Offer & announcement', 'ri-megaphone-line', 'primary'],
        'notice' => ['Important notice', 'ri-information-line', 'warning'],
        'personal' => ['Message to one customer', 'ri-user-voice-line', 'info'],
        'other' => ['Other', 'ri-mail-line', 'secondary'],
    ];
}

/** The automatic mails: type => [setting key, when it goes]. */
function mail_auto_types()
{
    return [
        'setup' => ['mail_auto_setup', 'New accounts that have not added a vendor, created a project or assigned it yet: 1 day and 4 days after sign-up (accounts up to 14 days old).'],
        'ending' => ['mail_auto_ending', 'Paid plan or free trial ends in 3 days or less: a reminder to renew.'],
        'expired' => ['mail_auto_expired', 'Paid plan or trial ended in the last 3 days: the account is on Free now, with a renew button.'],
        'review' => ['mail_auto_review', 'Active accounts (logged in within 30 days) at least 14 days old with at least one complete: asks for a Google review, once.'],
        'referral' => ['mail_auto_referral', 'Active accounts at least 21 days old with a project: invites them to refer a friend, once. Only while the referral programme is on.'],
    ];
}

/** Mails whose content must never be stored or sent again (one-time private links). */
function mail_is_private($type)
{
    return $type === 'password';
}

/** Sets the kind (and a few details) of the next mail pb_send_mail() sends. */
function mail_context(array $ctx = null)
{
    static $current = null;
    if ($ctx !== null) {
        $current = $ctx;
        return null;
    }
    $c = $current;
    $current = null;
    return $c;
}

/** Best guess at the kind of a mail from its subject and recipient. */
function mail_guess_type($to, $subject)
{
    $s = (string) $subject;
    $rules = [
        ['Password Reset', 'password'], ['[Security]', 'security'], ['Login: ', 'security'], ['Project | ', 'project'],
        ['plan is active', 'payment'], ['New payment:', 'staff'], ['Online payment:', 'staff'], ['Test mail', 'test'],
        ['Test alert', 'test'], ['You earned', 'referral_reward'], ['Daily summary', 'alert'], ['Target reached', 'alert'],
        ['80% done', 'alert'], ['Vendor alert', 'alert'],
    ];
    foreach ($rules as $r) {
        if (stripos($s, $r[0]) !== false) {
            return $r[1];
        }
    }
    $staff = array_map('strtolower', [(string) setting('support_email'), (string) setting('login_alert_email'), (string) setting('security_alert_email')]);
    if (in_array(strtolower((string) $to), $staff, true)) {
        return 'staff';
    }
    if (strpos($s, 'Re: ') === 0 && strpos($s, '[#') !== false) {
        return 'support';
    }
    return 'other';
}

/** Writes one mail to the log. Never breaks sending if the table is missing. */
function mail_log_add($to, $subject, $html, $ok, $ctx, $error)
{
    global $conn;
    if (!($conn instanceof mysqli)) {
        return 0;
    }
    try {
        $type = is_array($ctx) && !empty($ctx['type']) ? (string) $ctx['type'] : mail_guess_type($to, $subject);
        $body = mail_is_private($type) ? '' : (string) $html;
        if (strlen($body) > 500000) {
            $body = substr($body, 0, 500000);
        }
        $uid = is_array($ctx) && !empty($ctx['user_id']) ? (int) $ctx['user_id']
            : (int) db_value('SELECT id FROM loginadmin WHERE email = ? ORDER BY id LIMIT 1', 's', [(string) $to]);
        $resentOf = is_array($ctx) ? (int) ($ctx['resent_of'] ?? 0) : 0;
        $by = is_array($ctx) ? (int) ($ctx['by'] ?? 0) : 0;
        $stmt = $conn->prepare('INSERT INTO mail_log (created_at, to_email, user_id, mtype, subject, body, status, error, resent_of, sent_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
        $now = time();
        $status = $ok ? 'sent' : 'failed';
        $to = substr((string) $to, 0, 255);
        $subject = mb_substr((string) $subject, 0, 255);
        $error = mb_substr((string) $error, 0, 255);
        $stmt->bind_param('isisssssii', $now, $to, $uid, $type, $subject, $body, $status, $error, $resentOf, $by);
        $stmt->execute();
        $id = (int) $stmt->insert_id;
        $stmt->close();
        return $id;
    } catch (Throwable $e) {
        return 0;
    }
}

/* ------------------------------ Mail design ------------------------------ */

/** Link that turns off tips and reminders (not plan or account mails) for one account. */
function mail_unsub_url($userId)
{
    $t = substr(hash_hmac('sha256', 'unsub|' . (int) $userId, (string) app_config('db_pass', '') . '|pb-unsub'), 0, 32);
    return main_url() . '/unsubscribe?u=' . (int) $userId . '&t=' . $t;
}

function mail_unsub_valid($userId, $token)
{
    $want = substr(hash_hmac('sha256', 'unsub|' . (int) $userId, (string) app_config('db_pass', '') . '|pb-unsub'), 0, 32);
    return (int) $userId > 0 && hash_equals($want, (string) $token);
}

/** Branded mail: logo, heading, text, one button and a short footer. */
function mail_layout($heading, $bodyHtml, $btnText, $btnUrl, $userId = 0, $tips = false)
{
    $site = e(setting('site_name'));
    $logo = (string) db_value('SELECT headerlogo FROM contactdetails WHERE id = 1');
    $logoHtml = $logo !== '' ? '<img src="' . e(storage_url($logo)) . '" alt="' . $site . '" height="34" style="height:34px;width:auto;border:0">' : '<b style="font-size:20px;color:#0f1b3d">' . $site . '</b>';
    $btn = $btnText !== '' ? '<p style="margin:24px 0"><a href="' . e($btnUrl) . '" style="background:#0057fc;color:#ffffff;padding:12px 22px;border-radius:8px;text-decoration:none;font-weight:bold;display:inline-block">' . e($btnText) . '</a></p>' : '';
    $foot = $tips && $userId > 0
        ? 'You get tips and reminders because you have a ' . $site . ' account. <a href="' . e(mail_unsub_url($userId)) . '" style="color:#6b7280">Stop these mails</a>.'
        : 'You get this mail because you have a ' . $site . ' account.';
    return '<div style="background:#f3f6fb;padding:24px 12px;font-family:Arial,Helvetica,sans-serif">'
        . '<div style="max-width:560px;margin:auto;background:#ffffff;border-radius:12px;padding:28px;color:#1f2937;font-size:15px;line-height:1.6">'
        . '<div style="margin-bottom:18px">' . $logoHtml . '</div>'
        . '<h2 style="margin:0 0 12px;font-size:20px;color:#0f1b3d">' . $heading . '</h2>'
        . $bodyHtml . $btn
        . '<p style="margin:0">– The ' . $site . ' team<br><a href="mailto:' . e(setting('support_email')) . '" style="color:#0057fc">' . e(setting('support_email')) . '</a></p>'
        . '</div><p style="max-width:560px;margin:12px auto 0;font-size:12px;color:#6b7280;text-align:center">' . $foot . '</p></div>';
}

/** Whether the account still wants tips and reminders. */
function mail_tips_on($userId)
{
    return acct_pref($userId, 'tips_mails') !== '0';
}

/** True when the account has paid at least once (else a plan end is a trial end). */
function mail_has_paid($email)
{
    return (int) db_value('SELECT COUNT(*) FROM payments WHERE email = ? AND status = 1', 's', [(string) $email]) > 0;
}

/** Subject and HTML of an automatic mail for one account, or null if it does not apply. */
function mail_build($type, array $u)
{
    $site = (string) setting('site_name');
    $uid = (int) $u['id'];
    $first = strtok(trim((string) $u['name']), ' ') ?: 'there';
    $hi = '<p>Hi ' . e($first) . ',</p>';
    $dash = main_url() . '/dashboard/';
    $planName = plan_names()[strtolower((string) $u['plan'])] ?? 'Pro';
    switch ($type) {
        case 'setup':
            $usage = plan_usage($uid);
            $assigned = (int) db_value('SELECT COUNT(*) FROM redirecturl WHERE login_id = ?', 'i', [$uid]);
            $steps = [
                ['Add your first vendor', $usage['vendors'] > 0, 'add-vendor'],
                ['Create a project with a survey link', $usage['projects'] > 0, 'add-project'],
                ['Assign the project to a vendor', $assigned > 0, 'all-projects'],
            ];
            $left = array_filter($steps, function ($s) { return !$s[1]; });
            if (!$left) {
                return null;
            }
            $list = '';
            foreach ($steps as $s) {
                $list .= '<li style="margin:4px 0">' . ($s[1] ? '<s style="color:#6b7280">' . e($s[0]) . '</s> ✅' : '<a href="' . e($dash . $s[2]) . '" style="color:#0057fc">' . e($s[0]) . '</a>') . '</li>';
            }
            return ['Your ' . $site . ' account is ready – ' . count($left) . ' quick step' . (count($left) > 1 ? 's' : '') . ' left',
                mail_layout('Finish setting up in about 10 minutes', $hi
                    . '<p>Thanks for creating your ' . e($site) . ' account. You are a few steps away from tracking every complete, terminate and quota full in one place:</p>'
                    . '<ol style="padding-left:20px">' . $list . '</ol>'
                    . '<p>Stuck somewhere? Just reply to this mail and we will help you set it up.</p>',
                    'Open my dashboard', $dash, $uid, true)];
        case 'ending':
            $days = max(0, (int) ceil(((int) $u['plan_expires'] - time()) / 86400));
            $trial = !mail_has_paid($u['email']);
            $when = $days <= 0 ? 'today' : ($days === 1 ? 'tomorrow' : 'in ' . $days . ' days');
            $what = $trial ? 'free ' . $planName . ' trial' : $planName . ' plan';
            return ['Your ' . $what . ' ends ' . $when,
                mail_layout('Your ' . e($what) . ' ends ' . e($when), $hi
                    . '<p>Your ' . e($site) . ' ' . e($what) . ' ends on <b>' . e(fmt_date((int) $u['plan_expires'])) . '</b>.</p>'
                    . '<p>After that your account moves to the Free plan. Nothing is deleted and live surveys keep running, but Free limits apply to new projects, vendors and partners.</p>'
                    . '<p>' . ($trial ? 'Choose a plan to keep everything you use today.' : 'Renew now to keep your plan without a break.') . '</p>',
                    $trial ? 'Choose a plan' : 'Renew my plan', $dash . 'billing', $uid, false)];
        case 'expired':
            $trial = !mail_has_paid($u['email']);
            $what = $trial ? 'free ' . $planName . ' trial' : $planName . ' plan';
            return ['Your ' . $what . ' has ended – you are on Free now',
                mail_layout('Your ' . e($what) . ' has ended', $hi
                    . '<p>Your ' . e($site) . ' ' . e($what) . ' ended on <b>' . e(fmt_date((int) $u['plan_expires'])) . '</b>, so the account is on the Free plan now.</p>'
                    . '<p>Your projects, vendors and reports are all still there and live surveys keep running. Upgrade any time to get your limits back.</p>',
                    $trial ? 'See plans' : 'Renew my plan', $dash . 'billing', $uid, false)];
        case 'review':
            $url = trim((string) setting('google_review_url'));
            if ($url === '') {
                return null;
            }
            $completes = (int) db_value('SELECT COUNT(*) FROM assign WHERE login_id = ? AND result = 1', 'i', [$uid]);
            return ['Quick favour: how is ' . $site . ' working for you?',
                mail_layout('Could you spare one minute?', $hi
                    . '<p>You have been using ' . e($site) . ' for a while' . ($completes > 0 ? ' and tracked <b>' . number_format($completes) . ' completes</b> with it' : '') . '. Thank you!</p>'
                    . '<p>If it makes your survey work easier, a short Google review would help other panel and research teams find us. It takes about a minute.</p>'
                    . '<p>Something not working well? Reply to this mail instead – we read every message.</p>',
                    'Write a Google review', $url, $uid, true)];
        case 'referral':
            if (setting('referral_enabled') !== '1') {
                return null;
            }
            $days = (int) setting('referral_days');
            $link = referral_link($uid);
            return ['Know another survey team? Get ' . $days . ' days of Pro free',
                mail_layout('Share ' . e($site) . ', get ' . $days . ' days of Pro', $hi
                    . '<p>Know a panel company, fieldwork team or researcher who still tracks surveys in spreadsheets? Send them your invite link.</p>'
                    . '<p>When an account you invited makes its first payment, you get <b>' . $days . ' days of Pro</b> free.</p>'
                    . '<p style="background:#f3f6fb;border-radius:8px;padding:10px 12px;word-break:break-all">Your link: <a href="' . e($link) . '" style="color:#0057fc">' . e($link) . '</a></p>',
                    'See my invites', $dash . 'referrals', $uid, true)];
    }
    return null;
}

/* ---------------------------- Automatic mails ---------------------------- */

/** Accounts an automatic mail is due for now: list of [user row, alert key]. */
function mail_due($type, $limit = 50)
{
    $now = time();
    $base = "SELECT id, name, email, plan, plan_expires, CAST(timestamp AS UNSIGNED) AS joined, last_login FROM loginadmin
        WHERE role = 2 AND status = 1 AND email LIKE '%@%'";
    $out = [];
    $sent = function ($uid, $key) {
        return (int) db_value('SELECT COUNT(*) FROM alert_log WHERE user_id = ? AND akey = ?', 'is', [(int) $uid, $key]) > 0;
    };
    switch ($type) {
        case 'setup':
            $rows = db_rows($base . ' AND CAST(timestamp AS UNSIGNED) BETWEEN ? AND ?
                AND (NOT EXISTS (SELECT 1 FROM vendors v WHERE v.login_id = loginadmin.id) OR NOT EXISTS (SELECT 1 FROM project p WHERE p.login_id = loginadmin.id)
                     OR NOT EXISTS (SELECT 1 FROM redirecturl r WHERE r.login_id = loginadmin.id)) ORDER BY id', 'ii', [$now - 14 * 86400, $now - 86400]);
            foreach ($rows as $u) {
                $age = $now - (int) $u['joined'];
                $key = $age >= 4 * 86400 ? 'mail:setup2' : 'mail:setup1';
                if (!$sent($u['id'], $key) && !$sent($u['id'], 'mail:setup2') && mail_tips_on($u['id'])) {
                    // The second reminder waits at least 2 days after the first.
                    $first = (int) db_value("SELECT sent_at FROM alert_log WHERE user_id = ? AND akey = 'mail:setup1'", 'i', [(int) $u['id']]);
                    if ($key === 'mail:setup2' && $first > $now - 2 * 86400) {
                        continue;
                    }
                    $out[] = [$u, $key];
                }
            }
            break;
        case 'ending':
            $rows = db_rows($base . " AND plan IN ('basic', 'pro') AND plan_expires BETWEEN ? AND ? ORDER BY plan_expires", 'ii', [$now, $now + 3 * 86400]);
            foreach ($rows as $u) {
                $key = 'mail:ending:' . (int) $u['plan_expires'];
                if (!$sent($u['id'], $key)) {
                    $out[] = [$u, $key];
                }
            }
            break;
        case 'expired':
            $rows = db_rows($base . " AND plan IN ('basic', 'pro') AND plan_expires BETWEEN ? AND ? ORDER BY plan_expires", 'ii', [$now - 3 * 86400, $now - 1]);
            foreach ($rows as $u) {
                $key = 'mail:expired:' . (int) $u['plan_expires'];
                if (!$sent($u['id'], $key)) {
                    $out[] = [$u, $key];
                }
            }
            break;
        case 'review':
            $rows = db_rows($base . ' AND CAST(timestamp AS UNSIGNED) <= ? AND last_login >= ?
                AND EXISTS (SELECT 1 FROM assign a WHERE a.login_id = loginadmin.id AND a.result = 1) ORDER BY id', 'ii', [$now - 14 * 86400, $now - 30 * 86400]);
            foreach ($rows as $u) {
                if (!$sent($u['id'], 'mail:review') && mail_tips_on($u['id'])) {
                    $out[] = [$u, 'mail:review'];
                }
            }
            break;
        case 'referral':
            if (setting('referral_enabled') !== '1') {
                break;
            }
            $rows = db_rows($base . ' AND CAST(timestamp AS UNSIGNED) <= ? AND last_login >= ?
                AND EXISTS (SELECT 1 FROM project p WHERE p.login_id = loginadmin.id) ORDER BY id', 'ii', [$now - 21 * 86400, $now - 30 * 86400]);
            foreach ($rows as $u) {
                if (!$sent($u['id'], 'mail:referral') && mail_tips_on($u['id'])) {
                    $out[] = [$u, 'mail:referral'];
                }
            }
            break;
    }
    return array_slice($out, 0, $limit);
}

/** Builds and sends one customer mail; returns true when it went out. */
function mail_send_to_user($type, array $u, $by = 0)
{
    $built = mail_build($type, $u);
    if (!$built) {
        return false;
    }
    mail_context(['type' => $type, 'user_id' => (int) $u['id'], 'by' => (int) $by]);
    return pb_send_mail((string) $u['email'], $built[0], $built[1]);
}

/** Sends the due automatic mails (switched on in Super Admin > Customer mails), at most $max per run. */
function mail_auto_run($max = 20, $only = '')
{
    $sent = 0;
    foreach (mail_auto_types() as $type => $info) {
        if (($only !== '' && $only !== $type) || ($only === '' && setting($info[0]) !== '1')) {
            continue;
        }
        foreach (mail_due($type, $max - $sent) as $d) {
            if ($sent >= $max) {
                break 2;
            }
            if (alert_once((int) $d[0]['id'], $d[1])) {
                mail_send_to_user($type, $d[0]);
                $sent++;
            }
        }
    }
    return $sent;
}

/* --------------------- Mails written by the Super Admin --------------------- */

/** Who a written mail can go to: key => label. */
function mail_audiences()
{
    return [
        'all' => 'All customers (admins)',
        'free' => 'Customers on the Free plan',
        'trial' => 'Customers in a free trial',
        'paid' => 'Customers on a paid plan',
        'ending' => 'Paid plan or trial ends in the next 14 days',
        'inactive' => 'No login in the last 30 days',
        'one' => 'One customer (by e-mail)',
    ];
}

/** Customer rows for an audience. */
function mail_audience_rows($aud, $email = '')
{
    $now = time();
    $base = "SELECT id, name, email, plan, plan_expires, CAST(timestamp AS UNSIGNED) AS joined, last_login FROM loginadmin WHERE role = 2 AND status = 1 AND email LIKE '%@%'";
    switch ($aud) {
        case 'one':
            return db_rows($base . ' AND email = ? LIMIT 1', 's', [trim((string) $email)]);
        case 'free':
            return db_rows($base . " AND (plan = 'free' OR plan_expires < ?) ORDER BY id", 'i', [$now]);
        case 'trial':
        case 'paid':
            $rows = db_rows($base . " AND plan IN ('basic', 'pro') AND plan_expires >= ? ORDER BY id", 'i', [$now]);
            return array_values(array_filter($rows, function ($u) use ($aud) {
                return mail_has_paid($u['email']) === ($aud === 'paid');
            }));
        case 'ending':
            return db_rows($base . " AND plan IN ('basic', 'pro') AND plan_expires BETWEEN ? AND ? ORDER BY plan_expires", 'ii', [$now, $now + 14 * 86400]);
        case 'inactive':
            return db_rows($base . ' AND last_login < ? ORDER BY id', 'i', [$now - 30 * 86400]);
    }
    return db_rows($base . ' ORDER BY id');
}

/** Fills {name}, {first_name}, {email}, {plan}, {days_left} for one customer. */
function mail_fill($text, array $u)
{
    $plan = user_plan($u);
    $days = $plan === 'free' ? '0' : (string) max(0, (int) ceil(((int) $u['plan_expires'] - time()) / 86400));
    return strtr((string) $text, [
        '{name}' => trim((string) $u['name']) ?: 'there',
        '{first_name}' => strtok(trim((string) $u['name']), ' ') ?: 'there',
        '{email}' => (string) $u['email'],
        '{plan}' => plan_names()[$plan] ?? 'Free',
        '{days_left}' => $days,
    ]);
}

/** Subject and HTML of a written mail for one customer. Plain text: blank lines make paragraphs. */
function mail_compose_build(array $m, array $u)
{
    $subject = mail_fill($m['subject'], $u);
    $paras = '';
    foreach (preg_split('/\R{2,}/', trim(mail_fill($m['message'], $u))) as $p) {
        $paras .= '<p>' . nl2br(e(trim($p))) . '</p>';
    }
    $btnUrl = trim((string) ($m['btn_url'] ?? ''));
    if ($btnUrl !== '' && !preg_match('#^https?://#i', $btnUrl)) {
        $btnUrl = '';
    }
    $tips = ($m['kind'] ?? 'broadcast') === 'broadcast';
    return [$subject, mail_layout(e($subject), $paras, $btnUrl !== '' ? (string) ($m['btn_text'] ?: 'Open') : '', $btnUrl, (int) $u['id'], $tips)];
}

/**
 * Puts a written mail in the queue for every customer of the audience; cron sends it (20 every 5 minutes).
 * Offers and announcements skip customers who turned tips off; important notices and personal mails go to all.
 */
function mail_queue_compose(array $m, $by)
{
    global $conn;
    $rows = mail_audience_rows($m['audience'], $m['email'] ?? '');
    $kind = $m['audience'] === 'one' ? 'personal' : (($m['kind'] ?? '') === 'notice' ? 'notice' : 'broadcast');
    $m['kind'] = $kind;
    $n = 0;
    $now = time();
    $stmt = $conn->prepare("INSERT INTO mail_log (created_at, to_email, user_id, mtype, subject, body, status, error, resent_of, sent_by) VALUES (?, ?, ?, ?, ?, ?, 'queued', '', 0, ?)");
    foreach ($rows as $u) {
        if ($kind === 'broadcast' && !mail_tips_on($u['id'])) {
            continue;
        }
        list($subject, $html) = mail_compose_build($m, $u);
        $to = (string) $u['email'];
        $uid = (int) $u['id'];
        $subject = mb_substr($subject, 0, 255);
        $stmt->bind_param('isisssi', $now, $to, $uid, $kind, $subject, $html, $by);
        $stmt->execute();
        $n++;
    }
    $stmt->close();
    return $n;
}

/** Sends queued mails (oldest first). */
function mail_queue_run($max = 20)
{
    $rows = db_rows("SELECT id, to_email, subject, body FROM mail_log WHERE status = 'queued' ORDER BY id LIMIT " . (int) $max);
    foreach ($rows as $r) {
        // Claim the row first, so two runs never send the same mail.
        if (db_exec("UPDATE mail_log SET status = 'sending' WHERE id = ? AND status = 'queued'", 'i', [(int) $r['id']]) < 1) {
            continue;
        }
        mail_context(['log_id' => (int) $r['id']]);
        pb_send_mail($r['to_email'], $r['subject'], $r['body']);
    }
    return count($rows);
}
