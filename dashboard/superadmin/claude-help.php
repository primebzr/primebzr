<?php
/* Super Admin: "Claude Help" - write down a problem or a change request (with screenshots / files).
 * Claude reads the open items, fixes them, checks the live site and leaves a note here.
 * Claude's side works from the command line: php setup/claude-help.php */
require __DIR__ . '/../db.php';
require_admin();
$self = main_url() . '/dashboard/superadmin/claude-help';

$chStatuses = [
    'open' => ['Open', 'warning', 'Waiting for Claude'],
    'working' => ['Claude is working', 'info', 'Claude has started on it'],
    'fixed' => ['Fixed - please check', 'success', 'Check it and close it, or reopen it'],
    'closed' => ['Closed', 'secondary', 'Done'],
];
$chPriorities = ['low' => ['Low', 'secondary'], 'normal' => ['Normal', 'primary'], 'urgent' => ['Urgent', 'danger']];
$chMimes = [
    'image/png' => 'png', 'image/jpeg' => 'jpg', 'image/webp' => 'webp', 'image/gif' => 'gif',
    'application/pdf' => 'pdf', 'text/plain' => 'txt', 'text/csv' => 'csv', 'application/csv' => 'csv',
];

/** Private folder for attachments (blocked from the web; files are only served below to the Super Admin). */
function ch_dir()
{
    $root = dirname(__DIR__, 2) . '/private';
    $dir = $root . '/claude-help';
    if (!is_dir($dir)) {
        @mkdir($dir, 0750, true);
    }
    if (!is_file($root . '/.htaccess')) {
        @file_put_contents($root . '/.htaccess', "Require all denied\n");
    }
    return $dir;
}

function ch_file_ok($name)
{
    return (bool) preg_match('/^\d{10}_[a-f0-9]{16}\.(png|jpg|webp|gif|pdf|txt|csv)$/', (string) $name);
}

/* ---- download / view an attachment ---- */
if (isset($_GET['file'])) {
    $name = (string) $_GET['file'];
    $path = ch_dir() . '/' . $name;
    if (!ch_file_ok($name) || !is_file($path)) {
        http_response_code(404);
        exit('File not found.');
    }
    $ext = pathinfo($name, PATHINFO_EXTENSION);
    $types = ['png' => 'image/png', 'jpg' => 'image/jpeg', 'webp' => 'image/webp', 'gif' => 'image/gif', 'pdf' => 'application/pdf', 'txt' => 'text/plain; charset=utf-8', 'csv' => 'text/plain; charset=utf-8'];
    header('Content-Type: ' . $types[$ext]);
    header('Content-Length: ' . filesize($path));
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: private, max-age=3600');
    header('Content-Disposition: inline; filename="' . $name . '"');
    readfile($path);
    exit;
}

$back = $self . '?' . http_build_query(array_intersect_key($_GET, ['status' => 1, 'q' => 1, 'page' => 1]));

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $act = input($_POST, 'action', 12);
    $now = time();

    if ($act === 'create') {
        $title = input($_POST, 'title', 160);
        $body = input($_POST, 'body', 20000);
        $pageUrl = input($_POST, 'page_url', 255);
        $priority = input($_POST, 'priority', 10);
        if (!isset($chPriorities[$priority])) {
            $priority = 'normal';
        }
        if ($pageUrl !== '' && !preg_match('#^https?://#i', $pageUrl)) {
            $pageUrl = '';
        }
        if ($title === '' || $body === '') {
            flash('error', 'Write a short title and what you need.');
            $_SESSION['ch_old'] = ['title' => $title, 'body' => $body, 'page_url' => $pageUrl, 'priority' => $priority];
            safe_redirect($back);
        }

        // Attachments: up to 5 files, 5 MB each.
        $saved = [];
        $errors = [];
        $f = $_FILES['files'] ?? null;
        if (is_array($f) && isset($f['name']) && is_array($f['name'])) {
            $dir = ch_dir();
            $count = 0;
            foreach ($f['name'] as $i => $orig) {
                if ((int) $f['error'][$i] === UPLOAD_ERR_NO_FILE) {
                    continue;
                }
                if (++$count > 5) {
                    $errors[] = 'Only 5 files per query - the rest were skipped.';
                    break;
                }
                $one = ['name' => $orig, 'type' => $f['type'][$i], 'tmp_name' => $f['tmp_name'][$i], 'error' => $f['error'][$i], 'size' => $f['size'][$i]];
                $err = '';
                $name = store_upload($one, $dir, $chMimes, 5 * 1024 * 1024, $err);
                if ($name) {
                    $saved[] = ['file' => $name, 'name' => substr(preg_replace('/[^\w .()-]/u', '', (string) $orig), 0, 120)];
                } elseif ($name === false) {
                    $errors[] = e((string) $orig) . ': ' . $err;
                }
            }
        }

        $files = json_encode($saved);
        $uid = (int) ($_SESSION['user']['id'] ?? 0);
        $stmt = $conn->prepare('INSERT INTO claude_help (title, body, page_url, priority, status, files, claude_note, created_by, created_at, updated_at) VALUES (?, ?, ?, ?, \'open\', ?, \'\', ?, ?, ?)');
        $stmt->bind_param('sssssiii', $title, $body, $pageUrl, $priority, $files, $uid, $now, $now);
        $stmt->execute();
        $newId = (int) $stmt->insert_id;
        $stmt->close();
        log_activity('claude_help_added', '#' . $newId . ' ' . $title);
        flash($errors ? 'warning' : 'success', 'Query #' . $newId . ' saved. Ask Claude to "check Claude Help" and it will be fixed and checked.' . ($errors ? ' ' . implode(' ', $errors) : ''));
        safe_redirect($self . '?status=open');
    }

    $id = (int) ($_POST['id'] ?? 0);
    $row = $id > 0 ? db_rows('SELECT * FROM claude_help WHERE id = ?', 'i', [$id]) : [];
    if (!$row) {
        flash('error', 'That query no longer exists.');
        safe_redirect($back);
    }
    $row = $row[0];

    if ($act === 'close') {
        db_exec("UPDATE claude_help SET status = 'closed', updated_at = ? WHERE id = ?", 'ii', [$now, $id]);
        flash('success', 'Query #' . $id . ' closed.');
    } elseif ($act === 'reopen') {
        $more = input($_POST, 'more', 5000);
        $body = $row['body'] . ($more !== '' ? "\n\n--- Reopened " . date('d M Y, h:i A') . " ---\n" . $more : '');
        db_exec("UPDATE claude_help SET status = 'open', body = ?, updated_at = ? WHERE id = ?", 'sii', [$body, $now, $id]);
        flash('success', 'Query #' . $id . ' is open again.');
    } elseif ($act === 'delete') {
        $files = json_decode((string) $row['files'], true);
        if (is_array($files)) {
            foreach ($files as $fl) {
                if (isset($fl['file']) && ch_file_ok($fl['file'])) {
                    @unlink(ch_dir() . '/' . $fl['file']);
                }
            }
        }
        db_exec('DELETE FROM claude_help WHERE id = ?', 'i', [$id]);
        flash('success', 'Query #' . $id . ' deleted.');
    }
    safe_redirect($back);
}

/* ---------- list ---------- */
$status = input($_GET, 'status', 10);
if ($status !== 'all' && !isset($chStatuses[$status])) {
    $status = 'open';
}
$st = list_state();
$where = ['1=1'];
$types = '';
$params = [];
if ($status === 'open') {
    $where[] = "status IN ('open', 'working')";
} elseif ($status !== 'all') {
    $where[] = 'status = ?';
    $types .= 's';
    $params[] = $status;
}
if ($st['q'] !== '') {
    $where[] = '(title LIKE ? OR body LIKE ? OR claude_note LIKE ?)';
    $like = '%' . $st['q'] . '%';
    $types .= 'sss';
    array_push($params, $like, $like, $like);
}
$whereSql = implode(' AND ', $where);
$total = (int) db_value("SELECT COUNT(*) FROM claude_help WHERE $whereSql", $types, $params);
$rows = db_rows("SELECT * FROM claude_help WHERE $whereSql ORDER BY FIELD(priority, 'urgent', 'normal', 'low'), id DESC LIMIT ? OFFSET ?", $types . 'ii', array_merge($params, [$st['per'], $st['offset']]));
$counts = ['open' => 0, 'working' => 0, 'fixed' => 0, 'closed' => 0];
foreach (db_rows('SELECT status, COUNT(*) c FROM claude_help GROUP BY status') as $c) {
    $counts[$c['status']] = (int) $c['c'];
}
$old = $_SESSION['ch_old'] ?? [];
unset($_SESSION['ch_old']);
$tabs = ['open' => ['Open', $counts['open'] + $counts['working']], 'fixed' => ['Fixed - check', $counts['fixed']], 'closed' => ['Closed', $counts['closed']], 'all' => ['All', array_sum($counts)]];

/* ---------- important activity (works on its own, without Claude) ---------- */
$since = time() - 7 * 86400;
$imp = [
    'register' => ['ri-user-add-line', 'success', 'New sign-up'],
    'payment_submitted' => ['ri-bank-card-line', 'warning', 'Payment submitted'],
    'payment_approved' => ['ri-bank-card-line', 'success', 'Payment approved'],
    'plan_changed' => ['ri-vip-crown-line', 'primary', 'Plan changed'],
    'referral_joined' => ['ri-gift-line', 'primary', 'Referral sign-up'],
    'support_ticket' => ['ri-customer-service-2-line', 'info', 'Support ticket'],
    'security_alert' => ['ri-shield-flash-line', 'danger', 'Security alert'],
    'login_failed' => ['ri-lock-line', 'danger', 'Failed login'],
    'twofa_off' => ['ri-shield-keyhole-line', 'danger', '2FA switched off'],
    'twofa_reset' => ['ri-shield-keyhole-line', 'warning', '2FA reset'],
    'user_deleted' => ['ri-user-unfollow-line', 'warning', 'Account deleted'],
    'settings_updated' => ['ri-settings-4-line', 'secondary', 'Site settings changed'],
    'project_auto_paused' => ['ri-pause-circle-line', 'info', 'Project auto-paused'],
    'claude_help_added' => ['ri-robot-2-line', 'primary', 'Claude Help query'],
];
$keys = array_keys($imp);
$ph = implode(',', array_fill(0, count($keys), '?'));
$events = db_rows("SELECT a.action, a.details, a.created_at, a.ip, l.email FROM activity_log a LEFT JOIN loginadmin l ON l.id = a.user_id
    WHERE a.created_at >= ? AND a.action IN ($ph) ORDER BY a.id DESC LIMIT 6", 'i' . str_repeat('s', count($keys)), array_merge([$since], $keys));
$evCount = [];
foreach (db_rows("SELECT action, COUNT(*) c FROM activity_log WHERE created_at >= ? AND action IN ('register', 'security_alert', 'login_failed') GROUP BY action", 'i', [$since]) as $c) {
    $evCount[$c['action']] = (int) $c['c'];
}
$pendingPay = (int) db_value('SELECT COUNT(*) FROM payments WHERE status = 0');
$openSupport = function_exists('support_open_count') ? (int) support_open_count() : 0;
$newEnq = (int) db_value("SELECT COUNT(*) FROM website_enquiries WHERE status = 'new'");

// PHP errors in the last 24 hours (from the end of the error log).
$errCount = 0;
$errLast = [];
$logFile = dirname(__DIR__, 2) . '/logs/php-error.log';
if (is_file($logFile) && filesize($logFile) > 0) {
    $fh = fopen($logFile, 'rb');
    fseek($fh, max(0, filesize($logFile) - 65536));
    $tail = (string) stream_get_contents($fh);
    fclose($fh);
    foreach (explode("\n", $tail) as $line) {
        if (!preg_match('/^\[([^\]]+)\]\s*(.+)$/', trim($line), $m)) {
            continue;
        }
        $ts = strtotime(preg_replace('/\s+[A-Za-z_\/]+$/', '', $m[1]));
        if ($ts && $ts >= time() - 86400 && preg_match('/(Fatal|Parse error|Uncaught|Warning|DB connection failed|Exception)/i', $m[2])) {
            $errCount++;
            $errLast[] = [$ts, $m[2]];
        }
    }
    $errLast = array_slice(array_reverse($errLast), 0, 3);
}

// Cron: last run of cron.php (set by cron.php itself).
$cronAt = (int) setting('cron_last_at', '0');
$cronOk = $cronAt > time() - 20 * 60;

include __DIR__ . '/../header.php';
?>
<div class="page-content">
    <div class="container-fluid">
        <?php ui_title('Claude Help', 'Write down a problem or a change you want, add screenshots or files. Claude fixes it, checks it on the live site and leaves a note here.'); ?>

        <div class="card">
            <div class="card-header"><h5 class="card-title mb-0"><i class="ri-pulse-line"></i> Important activity <span class="small text-muted fw-normal">· last 7 days</span></h5></div>
            <div class="card-body">
                <div class="pb-ch-chips">
                    <a href="<?= e(main_url() . '/dashboard/superadmin/payments') ?>" class="pb-ch-chip <?= $pendingPay ? 'is-warn' : '' ?>"><i class="ri-bank-card-line"></i><b><?= number_format($pendingPay) ?></b> payments to approve</a>
                    <a href="<?= e(main_url() . '/dashboard/superadmin/support') ?>" class="pb-ch-chip <?= $openSupport ? 'is-warn' : '' ?>"><i class="ri-customer-service-2-line"></i><b><?= number_format($openSupport) ?></b> open support tickets</a>
                    <a href="<?= e(main_url() . '/dashboard/superadmin/enquiries') ?>" class="pb-ch-chip <?= $newEnq ? 'is-warn' : '' ?>"><i class="ri-mail-unread-line"></i><b><?= number_format($newEnq) ?></b> new enquiries</a>
                    <a href="<?= e(main_url() . '/dashboard/superadmin/users') ?>" class="pb-ch-chip"><i class="ri-user-add-line"></i><b><?= number_format($evCount['register'] ?? 0) ?></b> new sign-ups</a>
                    <a href="<?= e(main_url() . '/dashboard/superadmin/activity') ?>" class="pb-ch-chip <?= (($evCount['security_alert'] ?? 0) + ($evCount['login_failed'] ?? 0)) ? 'is-bad' : '' ?>"><i class="ri-shield-flash-line"></i><b><?= number_format(($evCount['security_alert'] ?? 0) + ($evCount['login_failed'] ?? 0)) ?></b> security events</a>
                    <span class="pb-ch-chip <?= $errCount ? 'is-bad' : 'is-good' ?>"><i class="ri-bug-line"></i><b><?= number_format($errCount) ?></b> PHP errors (24 h)</span>
                    <span class="pb-ch-chip <?= $cronOk ? 'is-good' : 'is-bad' ?>" title="<?= $cronAt ? 'Last run ' . e(fmt_datetime($cronAt)) : 'Never ran' ?>"><i class="ri-timer-line"></i><?= $cronOk ? 'Cron running · ' . e(time_ago($cronAt)) : ($cronAt ? 'Cron stopped · last ' . e(time_ago($cronAt)) : 'Cron not set up') ?></span>
                </div>
                <?php if ($errLast): ?>
                    <div class="pb-ch-errs">
                        <?php foreach ($errLast as $er): ?><div><span class="text-muted"><?= e(fmt_datetime($er[0])) ?></span> <?= e(mb_substr($er[1], 0, 220)) ?></div><?php endforeach; ?>
                    </div>
                <?php endif; ?>
                <?php if ($events): ?>
                    <div class="pb-ch-events">
                        <?php foreach ($events as $ev):
                            $m = $imp[$ev['action']] ?? ['ri-information-line', 'secondary', $ev['action']]; ?>
                            <div class="pb-ch-ev">
                                <span class="pb-ch-ev-ic bg-<?= e($m[1]) ?>-subtle text-<?= e($m[1]) ?>"><i class="<?= e($m[0]) ?>"></i></span>
                                <div class="flex-grow-1 min-w-0"><div class="fw-semibold"><?= e($m[2]) ?><?= $ev['email'] ? ' <span class="text-muted fw-normal">· ' . e($ev['email']) . '</span>' : '' ?></div>
                                    <?php if ((string) $ev['details'] !== ''): ?><div class="small text-muted text-truncate"><?= e(mb_substr((string) $ev['details'], 0, 160)) ?></div><?php endif; ?></div>
                                <div class="small text-muted text-nowrap"><?= e(time_ago($ev['created_at'])) ?></div>
                            </div>
                        <?php endforeach; ?>
                        <a class="small d-inline-block mt-2" href="<?= e(main_url() . '/dashboard/superadmin/activity') ?>">See all activity <i class="ri-arrow-right-line"></i></a>
                    </div>
                <?php else: ?>
                    <div class="small text-muted mt-2">No important events in the last 7 days.</div>
                <?php endif; ?>
            </div>
        </div>

        <div class="card pb-ch-new">
            <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                <h5 class="card-title mb-0"><i class="ri-add-circle-line"></i> New query</h5>
                <span class="small text-muted"><i class="ri-information-line"></i> After saving, tell Claude: <b>"Claude Help check karo"</b></span>
            </div>
            <div class="card-body">
                <form method="post" enctype="multipart/form-data" action="<?= e($self) ?>" class="row g-3">
                    <input type="hidden" name="action" value="create">
                    <div class="col-md-8"><label class="form-label" for="ch_title">Title</label>
                        <input class="form-control" id="ch_title" name="title" required maxlength="160" value="<?= e($old['title'] ?? '') ?>" placeholder="e.g. Export button not working on the Leads page"></div>
                    <div class="col-md-4"><label class="form-label" for="ch_pri">Priority</label>
                        <select class="form-select" id="ch_pri" name="priority">
                            <?php foreach ($chPriorities as $k => $p): ?><option value="<?= e($k) ?>" <?= ($old['priority'] ?? 'normal') === $k ? 'selected' : '' ?>><?= e($p[0]) ?></option><?php endforeach; ?>
                        </select></div>
                    <div class="col-12"><label class="form-label" for="ch_body">What is wrong, or what do you want?</label>
                        <textarea class="form-control" id="ch_body" name="body" rows="5" required maxlength="20000" placeholder="What did you do, what happened, and what should happen instead? Hindi, Hinglish or English - all fine."><?= e($old['body'] ?? '') ?></textarea></div>
                    <div class="col-md-6"><label class="form-label" for="ch_url">Page link <span class="text-muted fw-normal">(optional)</span></label>
                        <input class="form-control" id="ch_url" name="page_url" type="url" maxlength="255" value="<?= e($old['page_url'] ?? '') ?>" placeholder="https://primebzr.com/dashboard/..."></div>
                    <div class="col-md-6"><label class="form-label" for="ch_files">Screenshots / files <span class="text-muted fw-normal">(optional, up to 5)</span></label>
                        <input class="form-control" id="ch_files" name="files[]" type="file" multiple accept="image/png,image/jpeg,image/webp,image/gif,application/pdf,text/plain,text/csv,.csv,.txt,.log">
                        <div class="form-text">Images, PDF, TXT or CSV - max 5 MB each. Files stay private.</div></div>
                    <div class="col-12"><button class="btn btn-primary"><i class="ri-send-plane-line"></i> Save query</button></div>
                </form>
            </div>
        </div>

        <div class="d-flex flex-wrap gap-2 mb-3 pb-scroll-x">
            <?php foreach ($tabs as $k => $t): ?>
                <a href="<?= e($self . '?status=' . $k) ?>" class="btn btn-sm rounded-pill <?= $status === $k ? 'btn-primary' : 'btn-soft-secondary' ?>"><?= e($t[0]) ?> <span class="badge bg-white text-dark ms-1"><?= number_format($t[1]) ?></span></a>
            <?php endforeach; ?>
        </div>

        <div class="card">
            <div class="card-body">
                <?php list_toolbar($st, ['placeholder' => 'Search title, details or Claude\'s note', 'short' => 'Search', 'dates' => false, 'own' => ['status' => true],
                    'filters' => '<input type="hidden" name="status" value="' . e($status) . '">']); ?>
                <?php if (!$rows): ?><div class="p-4 text-center text-muted"><i class="ri-robot-2-line fs-1 d-block mb-2"></i><?= $status === 'open' ? 'Nothing waiting. Add a query above when something needs fixing.' : 'Nothing here.' ?></div><?php endif; ?>
                <?php foreach ($rows as $r):
                    $sm = $chStatuses[$r['status']] ?? $chStatuses['open'];
                    $pm = $chPriorities[$r['priority']] ?? $chPriorities['normal'];
                    $files = json_decode((string) $r['files'], true);
                    $files = is_array($files) ? $files : []; ?>
                    <div class="pb-ch-item">
                        <div class="d-flex flex-wrap justify-content-between gap-2 mb-1">
                            <div class="fw-semibold">#<?= (int) $r['id'] ?> · <?= e($r['title']) ?></div>
                            <div class="small text-muted text-nowrap"><?= e(time_ago($r['created_at'])) ?> · <?= e(fmt_datetime($r['created_at'])) ?></div>
                        </div>
                        <span class="badge bg-<?= e($sm[1]) ?>-subtle text-<?= e($sm[1]) ?>" title="<?= e($sm[2]) ?>"><?= e($sm[0]) ?></span>
                        <?php if ($r['priority'] !== 'normal'): ?><span class="badge bg-<?= e($pm[1]) ?>-subtle text-<?= e($pm[1]) ?>"><?= e($pm[0]) ?></span><?php endif; ?>
                        <?php if ($r['page_url'] !== ''): ?><a class="small ms-1 text-break" href="<?= e($r['page_url']) ?>" target="_blank" rel="noopener"><i class="ri-external-link-line"></i> <?= e($r['page_url']) ?></a><?php endif; ?>
                        <div class="pb-ch-body"><?= nl2br(e($r['body'])) ?></div>
                        <?php if ($files): ?>
                            <div class="pb-ch-files">
                                <?php foreach ($files as $fl):
                                    if (!isset($fl['file']) || !ch_file_ok($fl['file'])) {
                                        continue;
                                    }
                                    $url = $self . '?file=' . rawurlencode($fl['file']);
                                    $isImg = preg_match('/\.(png|jpg|webp|gif)$/', $fl['file']); ?>
                                    <a href="<?= e($url) ?>" target="_blank" rel="noopener" class="pb-ch-file" title="<?= e($fl['name'] ?? $fl['file']) ?>">
                                        <?php if ($isImg): ?><img src="<?= e($url) ?>" alt="<?= e($fl['name'] ?? '') ?>" loading="lazy"><?php else: ?><i class="ri-file-text-line"></i><span><?= e($fl['name'] ?? $fl['file']) ?></span><?php endif; ?>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                        <?php if (trim((string) $r['claude_note']) !== ''): ?>
                            <div class="pb-ch-note"><div class="small fw-semibold mb-1"><i class="ri-robot-2-line"></i> Claude<?= (int) $r['fixed_at'] > 0 ? ' · fixed ' . e(fmt_datetime($r['fixed_at'])) : '' ?></div><?= nl2br(e($r['claude_note'])) ?></div>
                        <?php endif; ?>
                        <form method="post" action="<?= e($back) ?>" class="d-flex flex-wrap gap-2 align-items-center mt-2">
                            <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                            <?php if ($r['status'] === 'fixed'): ?>
                                <button class="btn btn-sm btn-success" name="action" value="close"><i class="ri-check-double-line"></i> Works - close it</button>
                            <?php endif; ?>
                            <?php if (in_array($r['status'], ['fixed', 'closed'], true)): ?>
                                <input class="form-control form-control-sm pb-ch-more" name="more" maxlength="5000" placeholder="Still wrong? Say what (optional)">
                                <button class="btn btn-sm btn-soft-warning" name="action" value="reopen"><i class="ri-restart-line"></i> Reopen</button>
                            <?php elseif ($r['status'] === 'open'): ?>
                                <button class="btn btn-sm btn-soft-secondary" name="action" value="close">Close</button>
                            <?php endif; ?>
                            <button class="btn btn-sm btn-soft-danger ms-auto" name="action" value="delete" onclick="return confirm('Delete query #<?= (int) $r['id'] ?> and its files?');"><i class="ri-delete-bin-line"></i></button>
                        </form>
                    </div>
                <?php endforeach; ?>
                <?php list_pager($st, $total); ?>
            </div>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../footer.php'; ?>
