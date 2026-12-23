<?php
/*
 * Support inbox: customers ask questions from their dashboard, the Super Admin answers
 * every question in one place (Super Admin > Support inbox). Each new message sends an email.
 *
 * Status: open (waiting for us), answered (waiting for the customer), closed.
 */

function support_categories()
{
    return ['general' => 'General question', 'billing' => 'Plan & payment', 'technical' => 'Technical problem',
        'feature' => 'Feature request', 'account' => 'Account & login'];
}

function support_status_meta()
{
    return ['open' => ['Waiting for reply', 'warning'], 'answered' => ['Answered', 'success'], 'closed' => ['Closed', 'secondary']];
}

/**
 * Everything waiting for the Super Admin, for the menu numbers:
 * payments to approve, new website enquiries, mails that failed this week,
 * security alerts since the Activity page was last opened, and open Claude Help queries.
 */
function sa_attention_counts()
{
    static $c = null;
    if ($c !== null) {
        return $c;
    }
    $c = ['payments' => 0, 'enquiries' => 0, 'mails' => 0, 'security' => 0, 'claude' => 0];
    $q = function ($sql, $types = '', array $args = []) {
        try {
            return (int) db_value($sql, $types, $args);
        } catch (Throwable $e) {
            return 0;
        }
    };
    $c['payments'] = $q('SELECT COUNT(*) FROM payments WHERE status = 0');
    $c['enquiries'] = $q("SELECT COUNT(*) FROM website_enquiries WHERE status = 'new'");
    $c['mails'] = $q("SELECT COUNT(*) FROM mail_log WHERE status = 'failed' AND created_at >= ?", 'i', [time() - 7 * 86400]);
    $seen = function_exists('acct_pref') ? (int) acct_pref(current_user_id(), 'sa_seen_security') : 0;
    $c['security'] = $q("SELECT COUNT(*) FROM activity_log WHERE action = 'security_alert' AND created_at > ?", 'i', [max($seen, time() - 7 * 86400)]);
    $c['claude'] = $q("SELECT COUNT(*) FROM claude_help WHERE status IN ('open', 'working')");
    return $c;
}

/** Open tickets waiting for the Super Admin (for the menu badge). */
function support_open_count()
{
    static $n = null;
    if ($n === null) {
        try {
            $n = (int) db_value("SELECT COUNT(*) FROM support_tickets WHERE status = 'open'");
        } catch (Throwable $e) {
            $n = 0;
        }
    }
    return $n;
}

/** Adds a message to a ticket and updates its status. */
function support_add_message($ticketId, $userId, $isStaff, $body)
{
    global $conn;
    $now = time();
    $staff = $isStaff ? 1 : 0;
    $stmt = $conn->prepare('INSERT INTO support_messages (ticket_id, user_id, is_staff, body, created_at) VALUES (?, ?, ?, ?, ?)');
    $stmt->bind_param('iiisi', $ticketId, $userId, $staff, $body, $now);
    $stmt->execute();
    $stmt->close();
    $status = $isStaff ? 'answered' : 'open';
    $by = $isStaff ? 'staff' : 'customer';
    $stmt = $conn->prepare('UPDATE support_tickets SET status = ?, last_by = ?, updated_at = ? WHERE id = ?');
    $stmt->bind_param('ssii', $status, $by, $now, $ticketId);
    $stmt->execute();
    $stmt->close();
}

/** Emails the other side about a new message. */
function support_notify($ticketId, $toStaff, $body)
{
    $t = db_rows('SELECT t.id, t.subject, u.name, u.email FROM support_tickets t JOIN loginadmin u ON u.id = t.user_id WHERE t.id = ?', 'i', [(int) $ticketId]);
    if (!$t) {
        return;
    }
    $t = $t[0];
    $site = (string) setting('site_name');
    $excerpt = nl2br(e(mb_strimwidth($body, 0, 1500, '…')));
    if ($toStaff) {
        $link = main_url() . '/dashboard/superadmin/support?id=' . (int) $t['id'];
        $html = '<h3 style="font-family:Arial">Support question #' . (int) $t['id'] . ': ' . e($t['subject']) . '</h3>'
            . '<p style="font-family:Arial;color:#555">From ' . e($t['name']) . ' (' . e($t['email']) . ')</p>'
            . '<div style="font-family:Arial;font-size:14px;border-left:4px solid #0057fc;padding:8px 14px;background:#f5f7fc">' . $excerpt . '</div>'
            . '<p style="font-family:Arial"><a href="' . e($link) . '">Answer in the Support inbox</a></p>';
        $subject = '[Support #' . (int) $t['id'] . '] ' . $t['subject'];
    } else {
        $to = (string) $t['email'];
        $link = main_url() . '/dashboard/support?id=' . (int) $t['id'];
        $html = '<h3 style="font-family:Arial">We replied to your question</h3>'
            . '<p style="font-family:Arial;color:#555">' . e($t['subject']) . '</p>'
            . '<div style="font-family:Arial;font-size:14px;border-left:4px solid #0ab39c;padding:8px 14px;background:#f3fbf8">' . $excerpt . '</div>'
            . '<p style="font-family:Arial"><a href="' . e($link) . '">Open the conversation</a> – ' . e($site) . ' support</p>';
        $subject = 'Re: ' . $t['subject'] . ' [#' . (int) $t['id'] . ']';
    }
    if ($toStaff) {
        pb_staff_mail($subject, $html);
    } elseif (filter_var($to, FILTER_VALIDATE_EMAIL)) {
        sendEmail($to, $subject, $html);
    }
}

/** Prints the conversation of a ticket. */
function support_thread($ticketId, $viewerIsStaff)
{
    $msgs = db_rows('SELECT m.*, u.name FROM support_messages m LEFT JOIN loginadmin u ON u.id = m.user_id WHERE m.ticket_id = ? ORDER BY m.id', 'i', [(int) $ticketId]);
    echo '<div class="pb-thread">';
    foreach ($msgs as $m) {
        $mine = (int) $m['is_staff'] === ($viewerIsStaff ? 1 : 0);
        $who = (int) $m['is_staff'] ? setting('site_name') . ' support' : ($m['name'] ?: 'Customer');
        echo '<div class="pb-bubble' . ($mine ? ' mine' : '') . ((int) $m['is_staff'] ? ' staff' : '') . '">'
            . '<div class="pb-bubble-head"><b>' . e($who) . '</b><span title="' . e(fmt_datetime($m['created_at'])) . '">' . e(time_ago($m['created_at'])) . '</span></div>'
            . '<div class="pb-bubble-body">' . nl2br(e($m['body'])) . '</div></div>';
    }
    echo '</div>';
}
