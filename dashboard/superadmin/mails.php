<?php
/* Super Admin: every mail the site sends (log + resend), automatic customer mails, and mails written by hand. */
require __DIR__ . '/../db.php';
require_admin();
$self = main_url() . '/dashboard/superadmin/mails';
$me = current_user_id();
$types = mail_types();
$auto = mail_auto_types();
$tab = input($_GET, 'tab', 10);
if (!in_array($tab, ['log', 'auto', 'write'], true)) {
    $tab = 'log';
}

/* ---------- Mail body in a sandboxed frame (view / preview) ---------- */
if (isset($_GET['view']) || isset($_GET['preview'])) {
    header('Content-Type: text/html; charset=utf-8');
    header("Content-Security-Policy: sandbox; default-src 'none'; img-src * data:; style-src 'unsafe-inline'");
    header('X-Robots-Tag: noindex');
    if (isset($_GET['view'])) {
        $row = db_rows('SELECT mtype, body FROM mail_log WHERE id = ?', 'i', [(int) $_GET['view']]);
        if (!$row) {
            exit('<p style="font-family:Arial">This mail is not in the log any more.</p>');
        }
        exit($row[0]['body'] !== '' ? $row[0]['body'] : '<p style="font-family:Arial;color:#555">The text of this mail is not stored because it carried a private one-time link (for example a password reset).</p>');
    }
    $type = input($_GET, 'preview', 30);
    $email = trim((string) ($_GET['email'] ?? ''));
    $u = $email !== '' ? db_rows("SELECT id, name, email, plan, plan_expires, CAST(timestamp AS UNSIGNED) AS joined, last_login FROM loginadmin WHERE email = ? AND role = 2 LIMIT 1", 's', [$email])
        : db_rows("SELECT id, name, email, plan, plan_expires, CAST(timestamp AS UNSIGNED) AS joined, last_login FROM loginadmin WHERE role = 2 AND status = 1 ORDER BY last_login DESC LIMIT 1");
    if (!$u) {
        exit('<p style="font-family:Arial">No customer to show a preview for.</p>');
    }
    $u = $u[0];
    if ($type === 'setup') {
        // The real mail is skipped for accounts that finished setup; the preview still shows its design.
        $built = mail_build('setup', $u) ?: ['', mail_layout('Finish setting up in about 10 minutes', '<p>This customer has already finished the setup steps, so this mail would not go to them.</p>', 'Open my dashboard', main_url() . '/dashboard/', (int) $u['id'], true)];
    } else {
        $built = mail_build($type, $u);
    }
    exit($built ? '<p style="font-family:Arial;font-size:13px;color:#6b7280;margin:8px 12px">Preview for ' . e($u['email']) . ' · Subject: <b>' . e($built[0]) . '</b></p>' . $built[1]
        : '<p style="font-family:Arial">This mail does not apply right now (for example the review link or the referral programme is off).</p>');
}

/* ------------------------------- Actions ------------------------------- */
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $act = input($_POST, 'action', 20);
    // "Someone else" in the customer list: use the e-mail typed below it.
    if (($_POST['email'] ?? '') === '__other') {
        $_POST['email'] = trim((string) ($_POST['other_email'] ?? ''));
    }
    $otherName = trim(mb_substr((string) ($_POST['other_name'] ?? ''), 0, 100));
    $back = $self . '?' . http_build_query(array_intersect_key($_GET, array_flip(['tab', 'type', 'status', 'q', 'from', 'to', 'all', 'page', 'per'])));
    if ($act === 'resend') {
        $id = (int) ($_POST['id'] ?? 0);
        $row = db_rows('SELECT * FROM mail_log WHERE id = ?', 'i', [$id]);
        if (!$row || $row[0]['body'] === '' || mail_is_private($row[0]['mtype'])) {
            flash('error', 'This mail cannot be sent again (its text is not stored).');
        } else {
            $r = $row[0];
            $to = trim((string) ($_POST['to'] ?? '')) ?: $r['to_email'];
            if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
                flash('error', 'That e-mail address does not look right.');
            } else {
                mail_context(['type' => $r['mtype'], 'user_id' => (int) $r['user_id'], 'resent_of' => $id, 'by' => $me]);
                $ok = pb_send_mail($to, $r['subject'], $r['body']);
                log_activity('mail_resend', '#' . $id . ' to ' . $to);
                flash($ok ? 'success' : 'error', $ok ? 'Sent again to ' . $to . '.' : 'Could not send it: ' . rtrim($GLOBALS['pb_mail_error'] ?: 'check the mail settings', '.') . '.');
            }
        }
    } elseif ($act === 'retry_failed') {
        $n = db_exec("UPDATE mail_log SET status = 'queued', error = '' WHERE status = 'failed' AND body <> '' AND created_at >= ?", 'i', [time() - 7 * 86400]);
        flash('success', $n . ' failed mail' . ($n === 1 ? '' : 's') . ' will be tried again in the next few minutes.');
    } elseif ($act === 'cancel_queue') {
        $n = db_exec("DELETE FROM mail_log WHERE status = 'queued'");
        log_activity('mail_queue_cancel', $n . ' mails');
        flash('success', $n . ' waiting mail' . ($n === 1 ? '' : 's') . ' cancelled.');
    } elseif ($act === 'send_queue') {
        $n = mail_queue_run(20);
        flash('success', $n . ' mail' . ($n === 1 ? '' : 's') . ' sent from the queue.');
    } elseif ($act === 'save_auto') {
        foreach ($auto as $t => $info) {
            setting_save($info[0], !empty($_POST['on'][$t]) ? '1' : '0');
        }
        $url = trim((string) ($_POST['google_review_url'] ?? ''));
        setting_save('google_review_url', preg_match('#^https://#i', $url) ? $url : '');
        $fest = mail_festival_saved();
        foreach ((array) ($_POST['fest'] ?? []) as $slug => $d) {
            if (isset(mail_festivals()[$slug]) && mail_festivals()[$slug][1] === '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $d)) {
                $fest[$slug] = (string) $d;
            }
        }
        setting_save('festival_dates', json_encode($fest));
        log_activity('mail_auto_settings');
        flash('success', 'Automatic mails saved.');
    } elseif ($act === 'run_auto') {
        $t = input($_POST, 'type', 20);
        $n = isset($auto[$t]) ? mail_auto_run(20, $t) : 0;
        flash('success', $n . ' ' . ($types[$t][0] ?? '') . ' mail' . ($n === 1 ? '' : 's') . ' sent.');
    } elseif ($act === 'auto_one') {
        $t = input($_POST, 'type', 20);
        $email = trim((string) ($_POST['email'] ?? ''));
        $u = db_rows("SELECT id, name, email, plan, plan_expires, CAST(timestamp AS UNSIGNED) AS joined, last_login FROM loginadmin WHERE email = ? AND role = 2 LIMIT 1", 's', [$email]);
        $guest = !$u;
        if ($guest) {
            $u = mail_guest_rows($email, $otherName);
        }
        if (!isset($auto[$t]) || $t === 'signup' || !$u) {
            flash('error', 'Pick a customer or type a valid e-mail address.');
        } elseif ($guest && !in_array($t, ['review', 'festival'], true)) {
            flash('error', 'This mail talks about their account, so it only goes to a customer. To someone else you can send the Review or Festival mail here, or write your own mail in "Write a mail".');
        } else {
            $ok = mail_send_to_user($t, $u[0], $me);
            flash($ok ? 'success' : 'error', $ok ? 'Sent to ' . $email . '.' : 'Not sent: this mail does not apply to that customer right now, or sending failed (see the log).');
        }
    } elseif ($act === 'compose' || $act === 'compose_test') {
        $m = [
            'audience' => input($_POST, 'audience', 10),
            'email' => trim((string) ($_POST['email'] ?? '')),
            'name' => $otherName,
            'kind' => input($_POST, 'kind', 10) === 'notice' ? 'notice' : 'broadcast',
            'subject' => trim((string) ($_POST['subject'] ?? '')),
            'message' => trim((string) ($_POST['message'] ?? '')),
            'btn_text' => trim((string) ($_POST['btn_text'] ?? '')),
            'btn_url' => trim((string) ($_POST['btn_url'] ?? '')),
        ];
        $_SESSION['pb_mail_draft'] = $m;
        $back = $self . '?tab=write';
        if (!isset(mail_audiences()[$m['audience']]) || $m['subject'] === '' || $m['message'] === '') {
            flash('error', 'Pick who gets it and write a subject and a message.');
        } elseif ($m['btn_url'] !== '' && !preg_match('#^https?://#i', $m['btn_url'])) {
            flash('error', 'The button link must start with https://');
        } elseif ($act === 'compose_test') {
            $meRow = db_rows('SELECT id, name, email, plan, plan_expires, CAST(timestamp AS UNSIGNED) AS joined, last_login FROM loginadmin WHERE id = ?', 'i', [$me]);
            $sample = mail_audience_rows($m['audience'], $m['email'], $m['name']);
            $u = $sample ? $sample[0] : $meRow[0];
            list($subject, $html) = mail_compose_build($m, $u);
            mail_context(['type' => 'test', 'user_id' => $me, 'by' => $me]);
            $ok = pb_send_mail($meRow[0]['email'], '[Test] ' . $subject, $html);
            flash($ok ? 'success' : 'error', $ok ? 'Test sent to ' . $meRow[0]['email'] . ' (filled in for ' . $u['email'] . ').' : 'Test not sent: ' . rtrim($GLOBALS['pb_mail_error'] ?: 'check the mail settings', '.') . '.');
        } elseif (input($_POST, 'tested', 3) !== 'yes') {
            flash('error', 'Tick "I checked the test mail" before sending to customers.');
        } else {
            $n = mail_queue_compose($m, $me);
            log_activity('mail_compose', $n . ' x ' . $m['subject']);
            if ($n > 0) {
                unset($_SESSION['pb_mail_draft']);
                mail_queue_run(20);
            }
            flash($n > 0 ? 'success' : 'error', $n > 0 ? $n . ' mail' . ($n === 1 ? '' : 's') . ' on the way. The first 20 went now; the rest go 20 every 5 minutes.' : 'Nobody matches that choice (or they all turned offers off).');
            $back = $self . '?tab=log&all=1';
        }
    }
    safe_redirect($back);
}

/* -------------------------------- Data -------------------------------- */
$now = time();
$kpi = db_rows("SELECT COALESCE(SUM(status = 'sent' AND created_at >= ?), 0) sent, COALESCE(SUM(status = 'failed' AND created_at >= ?), 0) failed,
    COALESCE(SUM(status IN ('queued', 'sending')), 0) queued FROM mail_log", 'ii', [$now - 7 * 86400, $now - 7 * 86400])[0];
$autoSent = [];
foreach (db_rows("SELECT mtype, COUNT(*) c FROM mail_log WHERE created_at >= ? AND status = 'sent' GROUP BY mtype", 'i', [$now - 30 * 86400]) as $r) {
    $autoSent[$r['mtype']] = (int) $r['c'];
}

if ($tab === 'log') {
    $st = list_state([], '', 'desc', 7);
    $fType = input($_GET, 'type', 30);
    $fStatus = input($_GET, 'status', 10);
    $where = ['1=1'];
    $wt = '';
    $wp = [];
    if (isset($types[$fType])) {
        $where[] = 'm.mtype = ?';
        $wt .= 's';
        $wp[] = $fType;
    }
    if (in_array($fStatus, ['sent', 'failed', 'queued'], true)) {
        $where[] = $fStatus === 'queued' ? "m.status IN ('queued', 'sending')" : 'm.status = ?';
        if ($fStatus !== 'queued') {
            $wt .= 's';
            $wp[] = $fStatus;
        }
    }
    if ($st['q'] !== '') {
        $where[] = '(m.to_email LIKE ? OR m.subject LIKE ?)';
        $like = '%' . like_escape($st['q']) . '%';
        $wt .= 'ss';
        array_push($wp, $like, $like);
    }
    list_where_dates($st, 'm.created_at', $where, $wt, $wp);
    $ws = implode(' AND ', $where);
    $total = (int) db_value("SELECT COUNT(*) FROM mail_log m WHERE $ws", $wt, $wp);
    $rows = db_rows("SELECT m.id, m.created_at, m.to_email, m.user_id, m.mtype, m.subject, m.status, m.error, m.resent_of, m.sent_by, (m.body <> '') has_body, u.name
        FROM mail_log m LEFT JOIN loginadmin u ON u.id = m.user_id WHERE $ws ORDER BY m.id DESC LIMIT ? OFFSET ?", $wt . 'ii', array_merge($wp, [$st['per'], $st['offset']]));
    $typeOpts = '<option value="">All kinds</option>';
    foreach ($types as $k => $t) {
        $typeOpts .= '<option value="' . e($k) . '"' . ($fType === $k ? ' selected' : '') . '>' . e($t[0]) . '</option>';
    }
    $statusOpts = '';
    foreach (['' => 'Any status', 'sent' => 'Sent', 'failed' => 'Failed', 'queued' => 'Waiting'] as $k => $l) {
        $statusOpts .= '<option value="' . e($k) . '"' . ($fStatus === $k ? ' selected' : '') . '>' . e($l) . '</option>';
    }
}
if ($tab === 'auto') {
    $due = [];
    foreach ($auto as $t => $info) {
        $due[$t] = count(mail_due($t, 500));
    }
}
$draft = $_SESSION['pb_mail_draft'] ?? ['audience' => 'all', 'email' => '', 'kind' => 'broadcast', 'subject' => '', 'message' => '', 'btn_text' => '', 'btn_url' => ''];
$customers = $tab === 'write' || $tab === 'auto' ? db_rows("SELECT email, name FROM loginadmin WHERE role = 2 AND status = 1 AND email LIKE '%@%' ORDER BY name") : [];
$audCounts = [];
if ($tab === 'write') {
    foreach (array_keys(mail_audiences()) as $a) {
        $audCounts[$a] = $a === 'one' ? 1 : count(mail_audience_rows($a));
    }
}
$badge = function ($type) use ($types) {
    $t = $types[$type] ?? $types['other'];
    return '<span class="badge bg-' . $t[2] . '-subtle text-' . $t[2] . ' text-wrap text-start"><i class="' . $t[1] . '"></i> ' . e($t[0]) . '</span>';
};
include __DIR__ . '/../header.php';
?>
<div class="page-content pb-mails">
    <div class="container-fluid">
        <?php ui_title('Customer mails', 'Every mail the site sends, the automatic reminders, and mails you write to customers.'); ?>

        <div class="row g-3 mb-3">
            <?php foreach ([['Sent · 7 days', $kpi['sent'], 'success', 'ri-mail-check-line', 'sent'], ['Failed · 7 days', $kpi['failed'], 'danger', 'ri-mail-close-line', 'failed'], ['Waiting to go', $kpi['queued'], 'warning', 'ri-time-line', 'queued']] as $k): ?>
                <div class="col-4"><a class="card mb-0 text-reset" href="<?= e($self . '?tab=log&status=' . $k[4] . ($k[4] === 'queued' ? '&all=1' : '')) ?>"><div class="card-body py-3">
                    <div class="text-muted small"><i class="<?= $k[3] ?> text-<?= $k[2] ?>"></i> <?= e($k[0]) ?></div>
                    <div class="fs-4 fw-bold text-<?= $k[2] ?>"><?= number_format((int) $k[1]) ?></div>
                </div></a></div>
            <?php endforeach; ?>
        </div>

        <div class="d-flex flex-wrap gap-2 mb-3 pb-scroll-x">
            <?php foreach (['log' => ['Mail log', 'ri-inbox-archive-line'], 'auto' => ['Automatic mails', 'ri-robot-line'], 'write' => ['Write a mail', 'ri-quill-pen-line']] as $k => $t): ?>
                <a href="<?= e($self . '?tab=' . $k) ?>" class="btn btn-sm rounded-pill <?= $tab === $k ? 'btn-primary' : 'btn-soft-secondary' ?>"><i class="<?= $t[1] ?>"></i> <?= e($t[0]) ?></a>
            <?php endforeach; ?>
        </div>

        <?php if ($tab === 'log'): ?>
        <div class="card">
            <div class="card-body">
                <?php list_toolbar($st, ['placeholder' => 'E-mail address or subject', 'short' => 'E-mail, subject', 'own' => ['type' => true, 'status' => true],
                    'filters' => '<div class="col-6 col-md-auto"><label class="form-label small text-muted mb-1">Kind</label><select name="type" class="form-select">' . $typeOpts . '</select></div>'
                        . '<div class="col-6 col-md-auto"><label class="form-label small text-muted mb-1">Status</label><select name="status" class="form-select">' . $statusOpts . '</select></div>',
                    'resetKeep' => ['tab' => 'log']]); ?>
                <?php if ((int) $kpi['failed'] > 0 || (int) $kpi['queued'] > 0): ?>
                <form method="post" class="d-flex flex-wrap gap-2 mb-3">
                    <?php if ((int) $kpi['failed'] > 0): ?><button class="btn btn-sm btn-soft-danger" name="action" value="retry_failed"><i class="ri-restart-line"></i> Try failed mails again (<?= (int) $kpi['failed'] ?>)</button><?php endif; ?>
                    <?php if ((int) $kpi['queued'] > 0): ?>
                        <button class="btn btn-sm btn-soft-warning" name="action" value="send_queue"><i class="ri-send-plane-line"></i> Send next 20 now</button>
                        <button class="btn btn-sm btn-soft-secondary" name="action" value="cancel_queue" onclick="return confirm('Cancel all <?= (int) $kpi['queued'] ?> mails that are still waiting?');"><i class="ri-close-circle-line"></i> Cancel waiting mails</button>
                    <?php endif; ?>
                </form>
                <?php endif; ?>
                <div class="table-responsive">
                <table class="table align-middle mb-0 pb-table pb-table-cards">
                    <thead class="table-light"><tr><th>When</th><th>To</th><th>Kind</th><th>Subject</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
                    <tbody>
                    <?php if (!$rows): ?><tr><td colspan="6" class="text-center text-muted py-5"><i class="ri-mail-line fs-1 d-block mb-2"></i>No mails match these filters.<?= !$st['from'] && !$st['to'] ? '' : ' <a href="' . e(list_url(['from' => null, 'to' => null, 'all' => 1, 'page' => null])) . '">Show all time</a>' ?></td></tr><?php endif; ?>
                    <?php foreach ($rows as $r): ?>
                        <tr>
                            <td data-label="When" class="text-nowrap small"><?= e(fmt_datetime((int) $r['created_at'])) ?><div class="text-muted"><?= e(time_ago((int) $r['created_at'])) ?></div></td>
                            <td data-label="To" class="small"><?= $r['name'] ? '<b>' . e($r['name']) . '</b><br>' : '' ?><span class="text-muted"><?= e($r['to_email']) ?></span></td>
                            <td data-label="Kind"><?= $badge($r['mtype']) ?></td>
                            <td data-label="Subject" class="small" style="min-width:200px"><?= e($r['subject']) ?><?= (int) $r['resent_of'] > 0 ? ' <span class="badge bg-light text-muted">sent again</span>' : '' ?><?= (int) $r['sent_by'] > 0 ? ' <span class="badge bg-light text-muted">by Super Admin</span>' : '' ?></td>
                            <td data-label="Status">
                                <?php if ($r['status'] === 'sent'): ?><span class="badge bg-success-subtle text-success"><i class="ri-check-line"></i> Sent</span>
                                <?php elseif ($r['status'] === 'failed'): ?><span class="badge bg-danger-subtle text-danger" title="<?= e($r['error']) ?>"><i class="ri-error-warning-line"></i> Failed</span><div class="small text-danger mt-1" style="max-width:220px"><?= e($r['error']) ?></div>
                                <?php else: ?><span class="badge bg-warning-subtle text-warning"><i class="ri-time-line"></i> Waiting</span><?php endif; ?>
                            </td>
                            <td data-label="Actions" class="text-end text-nowrap">
                                <button type="button" class="btn btn-sm btn-soft-primary" data-pb-mail-view="<?= e($self . '?view=' . (int) $r['id']) ?>" data-pb-mail-title="<?= e($r['subject']) ?>"><i class="ri-eye-line"></i> View</button>
                                <?php if ((int) $r['has_body'] && !mail_is_private($r['mtype']) && $r['status'] !== 'queued' && $r['status'] !== 'sending'): ?>
                                <form method="post" class="d-inline" onsubmit="return confirm('Send this mail again to <?= e($r['to_email']) ?>?');">
                                    <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                                    <button class="btn btn-sm btn-soft-success" name="action" value="resend"><i class="ri-send-plane-line"></i> Resend</button>
                                </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                </div>
                <?php list_pager($st, $total); ?>
                <p class="small text-muted mb-0 mt-3"><i class="ri-information-line"></i> The log starts on the day this page was added and keeps 180 days. Password reset mails are listed, but their text is not kept, so they cannot be sent again.</p>
            </div>
        </div>
        <?php endif; ?>

        <?php if ($tab === 'auto'): ?>
        <form method="post">
            <input type="hidden" name="action" value="save_auto">
            <div class="row g-3">
                <?php foreach ($auto as $t => $info): $on = setting($info[0]) === '1'; ?>
                <div class="col-md-6 col-xl-4">
                    <div class="card h-100 mb-0"><div class="card-body d-flex flex-column">
                        <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                            <h5 class="mb-0 fs-15"><?= $badge($t) ?></h5>
                            <div class="form-check form-switch mb-0"><input class="form-check-input" type="checkbox" role="switch" name="on[<?= e($t) ?>]" value="1" id="mail-on-<?= e($t) ?>" <?= $on ? 'checked' : '' ?>><label class="form-check-label small" for="mail-on-<?= e($t) ?>"><?= $on ? 'On' : 'Off' ?></label></div>
                        </div>
                        <p class="small text-muted mb-1"><?= e($info[1]) ?></p>
                        <p class="small mb-2"><i class="ri-repeat-line text-primary"></i> <b>How often:</b> <?= e($info[2]) ?></p>
                        <?php if ($t === 'festival'): ?>
                            <div class="small mb-2">
                                <?php foreach (mail_festivals() as $slug => $fv): $fd = mail_festival_date($slug); ?>
                                <div class="d-flex align-items-center justify-content-between gap-2 py-1 border-bottom">
                                    <span><?= e($fv[0]) ?></span>
                                    <?php if ($fv[1] !== ''): ?><span class="text-muted"><?= e(date('d M Y', strtotime($fd))) ?></span>
                                    <?php else: ?><input type="date" name="fest[<?= e($slug) ?>]" value="<?= e($fd) ?>" class="form-control form-control-sm<?= $fd !== '' && $fd < date('Y-m-d') ? ' is-invalid' : '' ?>" style="max-width:150px" title="<?= $fd !== '' && $fd < date('Y-m-d') ? 'This date has passed: set next year\'s date' : 'Date changes every year' ?>"><?php endif; ?>
                                </div>
                                <?php endforeach; ?>
                                <div class="text-muted mt-1">Holi, Eid, Raksha Bandhan, Ganesh Chaturthi, Dussehra and Diwali move every year: please check these dates once a year (red = date has passed).</div>
                            </div>
                        <?php endif; ?>
                        <?php if ($t === 'review'): ?>
                            <label class="form-label small mb-1">Google review link</label>
                            <input type="url" name="google_review_url" class="form-control form-control-sm mb-2" value="<?= e(setting('google_review_url')) ?>" placeholder="https://g.page/r/.../review">
                        <?php endif; ?>
                        <?php if ($t === 'referral' && setting('referral_enabled') !== '1'): ?><p class="small text-warning mb-2"><i class="ri-error-warning-line"></i> The referral programme is off in Site Settings, so this mail waits.</p><?php endif; ?>
                        <div class="d-flex gap-3 small mb-3 mt-auto">
                            <span><b><?= number_format($due[$t]) ?></b> <span class="text-muted">due now</span></span>
                            <span><b><?= number_format($autoSent[$t] ?? 0) ?></b> <span class="text-muted">sent · 30 days</span></span>
                        </div>
                        <div class="d-flex flex-wrap gap-2">
                            <button type="button" class="btn btn-sm btn-soft-primary" data-pb-mail-view="<?= e($self . '?preview=' . $t) ?>" data-pb-mail-title="<?= e($types[$t][0]) ?> – preview"><i class="ri-eye-line"></i> Preview</button>
                            <?php if ($due[$t] > 0): ?><button class="btn btn-sm btn-soft-success" name="action" value="run_auto" formnovalidate onclick="this.form.elements.type.value='<?= e($t) ?>';return confirm('Send this mail now to <?= (int) min(20, $due[$t]) ?> customer(s)?');"><i class="ri-send-plane-line"></i> Send to due now</button><?php endif; ?>
                            <a class="btn btn-sm btn-soft-secondary" href="<?= e($self . '?tab=log&all=1&type=' . $t) ?>"><i class="ri-history-line"></i> History</a>
                        </div>
                    </div></div>
                </div>
                <?php endforeach; ?>
            </div>
            <input type="hidden" name="type" value="">
            <div class="d-flex flex-wrap align-items-center gap-3 mt-3">
                <button class="btn btn-primary"><i class="ri-save-3-line"></i> Save</button>
                <span class="small text-muted">Switched-on mails go out by themselves: the site checks every 5 minutes and sends at most 10 per check. How often each one goes is written on its card. Tips, offers and greetings carry a "Stop these mails" link.</span>
            </div>
        </form>

        <div class="card mt-3"><div class="card-body">
            <h5 class="fs-15 mb-1">Send one of these to a customer now</h5>
            <p class="small text-muted">For example the renew reminder after a call, or the review request to a happy customer. It goes even if they got it before.</p>
            <form method="post" class="row g-2 align-items-end">
                <input type="hidden" name="action" value="auto_one">
                <div class="col-md-4"><label class="form-label small mb-1">Mail</label><select name="type" class="form-select"><?php foreach ($auto as $t => $info): if ($t === 'signup') { continue; } ?><option value="<?= e($t) ?>"><?= e($types[$t][0]) ?></option><?php endforeach; ?></select></div>
                <div class="col-md-5"><label class="form-label small mb-1">Customer</label><select name="email" class="form-select" data-search required><option value="">Pick a customer…</option><option value="__other">+ Someone else (type an e-mail)</option><?php foreach ($customers as $cu): ?><option value="<?= e($cu['email']) ?>"><?= e(trim($cu['name']) !== '' ? $cu['name'] . ' – ' . $cu['email'] : $cu['email']) ?></option><?php endforeach; ?></select><div class="pb-mail-other row g-2 mt-0" hidden><div class="col-sm-7"><input type="email" name="other_email" class="form-control" placeholder="anyone@company.com" value=""></div><div class="col-sm-5"><input type="text" name="other_name" class="form-control" maxlength="100" placeholder="Name (optional)" value=""></div></div></div>
                <div class="col-md-3"><button class="btn btn-success w-100"><i class="ri-send-plane-line"></i> Send</button></div>
            </form>
        </div></div>
        <?php endif; ?>

        <?php if ($tab === 'write'): ?>
        <div class="row g-3">
            <div class="col-lg-7">
                <div class="card mb-0"><div class="card-body">
                    <form method="post" id="pb-mail-compose">
                        <div class="row g-2 mb-2">
                            <div class="col-md-7">
                                <label class="form-label small mb-1">Who gets it</label>
                                <select name="audience" class="form-select" id="pb-mail-aud">
                                    <?php foreach (mail_audiences() as $k => $l): ?><option value="<?= e($k) ?>"<?= $draft['audience'] === $k ? ' selected' : '' ?>><?= e($l) ?><?= $k !== 'one' ? ' (' . (int) $audCounts[$k] . ')' : '' ?></option><?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-5">
                                <label class="form-label small mb-1">Kind</label>
                                <select name="kind" class="form-select">
                                    <option value="broadcast"<?= $draft['kind'] !== 'notice' ? ' selected' : '' ?>>Offer / news / greeting</option>
                                    <option value="notice"<?= $draft['kind'] === 'notice' ? ' selected' : '' ?>>Important notice (goes to all)</option>
                                </select>
                            </div>
                            <div class="col-12" id="pb-mail-one"<?= $draft['audience'] === 'one' ? '' : ' hidden' ?>>
                                <label class="form-label small mb-1">Customer or any e-mail</label>
                                <select name="email" class="form-select" data-search><?php $draftOther = $draft['email'] !== '' && !in_array($draft['email'], array_column($customers, 'email'), true); ?><option value="">Pick a customer…</option><option value="__other"<?= $draftOther ? ' selected' : '' ?>>+ Someone else (type an e-mail)</option><?php foreach ($customers as $cu): ?><option value="<?= e($cu['email']) ?>"<?= $draft['email'] === $cu['email'] ? ' selected' : '' ?>><?= e(trim($cu['name']) !== '' ? $cu['name'] . ' – ' . $cu['email'] : $cu['email']) ?></option><?php endforeach; ?></select><div class="pb-mail-other row g-2 mt-0"<?= $draftOther ? '' : ' hidden' ?>><div class="col-sm-7"><input type="email" name="other_email" class="form-control" placeholder="anyone@company.com" value="<?= $draftOther ? e($draft['email']) : '' ?>"></div><div class="col-sm-5"><input type="text" name="other_name" class="form-control" maxlength="100" placeholder="Name (optional)" value="<?= e($draft['name'] ?? '') ?>"></div></div>
                            </div>
                        </div>
                        <label class="form-label small mb-1">Subject</label>
                        <input type="text" name="subject" class="form-control mb-2" maxlength="200" required value="<?= e($draft['subject']) ?>" placeholder="Diwali offer: 20% off the Pro plan">
                        <label class="form-label small mb-1">Message</label>
                        <textarea name="message" class="form-control mb-1" rows="9" required placeholder="Hi {first_name},&#10;&#10;Write your message here. Leave an empty line between paragraphs."><?= e($draft['message']) ?></textarea>
                        <p class="small text-muted mb-2">Fill-ins: <code>{first_name}</code> <code>{name}</code> <code>{plan}</code> <code>{days_left}</code> <code>{email}</code></p>
                        <div class="row g-2 mb-3">
                            <div class="col-md-5"><label class="form-label small mb-1">Button text <span class="text-muted">(optional)</span></label><input type="text" name="btn_text" class="form-control" maxlength="40" value="<?= e($draft['btn_text']) ?>" placeholder="See plans"></div>
                            <div class="col-md-7"><label class="form-label small mb-1">Button link</label><input type="url" name="btn_url" class="form-control" value="<?= e($draft['btn_url']) ?>" placeholder="<?= e(main_url()) ?>/pricing"></div>
                        </div>
                        <div class="d-flex flex-wrap gap-2 align-items-center">
                            <button class="btn btn-soft-primary" name="action" value="compose_test"><i class="ri-flask-line"></i> Send a test to me</button>
                            <div class="form-check mb-0"><input class="form-check-input" type="checkbox" name="tested" value="yes" id="pb-mail-ok"><label class="form-check-label small" for="pb-mail-ok">I checked the test mail</label></div>
                            <button class="btn btn-primary ms-auto" name="action" value="compose" onclick="return confirm('Send this mail to the customers you picked?');"><i class="ri-send-plane-2-line"></i> Send to customers</button>
                        </div>
                    </form>
                </div></div>
            </div>
            <div class="col-lg-5">
                <div class="card mb-0"><div class="card-body small">
                    <h5 class="fs-15">Good to know</h5>
                    <ul class="ps-3 mb-0 text-muted">
                        <li class="mb-1"><b>Offer / news / greeting</b> mails carry a "Stop these mails" link and skip customers who used it.</li>
                        <li class="mb-1"><b>Important notice</b> goes to everyone you picked – use it only for real service news (downtime, price change, new terms).</li>
                        <li class="mb-1">Mails go 20 at a time every 5 minutes, so a big list takes a while and your mail account is not blocked for spam.</li>
                        <li class="mb-1">Every mail shows up in the <b>Mail log</b>, where you can see whether it was sent and send it again.</li>
                        <li>Ideas: festival greetings, a new feature, a plan offer, "your trial ends soon" for a group, or a personal note to one customer about their project.</li>
                    </ul>
                </div></div>
            </div>
        </div>
        <?php endif; ?>

    </div>
</div>

<div class="modal fade" id="pbMailView" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header"><h5 class="modal-title fs-15 text-truncate" id="pbMailViewTitle">Mail</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
            <div class="modal-body p-0"><iframe id="pbMailFrame" title="Mail" sandbox="" style="width:100%;height:70vh;border:0;background:#f3f6fb"></iframe></div>
        </div>
    </div>
</div>
<script>
(function () {
    if (window.pbMailBound) { return; }
    window.pbMailBound = true;
    document.addEventListener('click', function (e) {
        var b = e.target.closest('[data-pb-mail-view]');
        if (!b) { return; }
        var m = document.getElementById('pbMailView');
        document.getElementById('pbMailFrame').src = b.getAttribute('data-pb-mail-view');
        document.getElementById('pbMailViewTitle').textContent = b.getAttribute('data-pb-mail-title') || 'Mail';
        bootstrap.Modal.getOrCreateInstance(m).show();
    });
    document.addEventListener('change', function (e) {
        if (e.target && e.target.matches('.pb-mails select[name=email]')) {
            var box = e.target.form ? e.target.form.querySelector('.pb-mail-other') : null;
            if (box) {
                box.hidden = e.target.value !== '__other';
                if (!box.hidden) { box.querySelector('input').focus(); }
            }
        }
        if (e.target && e.target.id === 'pb-mail-aud') {
            document.getElementById('pb-mail-one').hidden = e.target.value !== 'one';
        }
        if (e.target && e.target.matches('.pb-mails .form-switch input')) {
            var l = e.target.parentNode.querySelector('label');
            if (l) { l.textContent = e.target.checked ? 'On' : 'Off'; }
        }
    });
})();
</script>
<?php include __DIR__ . '/../footer.php'; ?>
