<?php
/* Super Admin: "Claude Help" - write what is wrong or what you want (with screenshots / files).
 * Claude reads the open items, fixes them, checks the live site and leaves a note here.
 * Claude's side works from the command line: php setup/claude-help.php */
require __DIR__ . '/../db.php';
require_admin();
$self = main_url() . '/dashboard/superadmin/claude-help';

$chStatuses = [
    'open' => ['Waiting', 'warning'],
    'working' => ['Claude is working', 'info'],
    'fixed' => ['Fixed - please check', 'success'],
    'closed' => ['Done', 'secondary'],
];
$chMimes = [
    'image/png' => 'png', 'image/jpeg' => 'jpg', 'image/webp' => 'webp', 'image/gif' => 'gif',
    'image/heic' => 'heic', 'image/heif' => 'heic',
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
    return (bool) preg_match('/^\d{10}_[a-f0-9]{16}\.(png|jpg|webp|gif|heic|pdf|txt|csv)$/', (string) $name);
}

/* ---- view an attachment ---- */
if (isset($_GET['file'])) {
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_write_close(); // images load in parallel instead of one by one
    }
    $name = (string) $_GET['file'];
    $path = ch_dir() . '/' . $name;
    if (!ch_file_ok($name) || !is_file($path)) {
        http_response_code(404);
        exit('File not found.');
    }
    $ext = pathinfo($name, PATHINFO_EXTENSION);
    $types = ['png' => 'image/png', 'jpg' => 'image/jpeg', 'webp' => 'image/webp', 'gif' => 'image/gif', 'heic' => 'image/heic', 'pdf' => 'application/pdf', 'txt' => 'text/plain; charset=utf-8', 'csv' => 'text/plain; charset=utf-8'];
    header('Content-Type: ' . $types[$ext]);
    header('Content-Length: ' . filesize($path));
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: private, max-age=3600');
    header('Content-Disposition: inline; filename="' . $name . '"');
    readfile($path);
    exit;
}

/** One short string that changes whenever any query is added, answered, replied to or deleted. */
function ch_version()
{
    $r = db_rows('SELECT COUNT(*) n, COALESCE(MAX(id), 0) mi, COALESCE(MAX(updated_at), 0) mu, COALESCE(MAX(created_at), 0) mc FROM claude_help');
    $r = $r ? $r[0] : ['n' => 0, 'mi' => 0, 'mu' => 0, 'mc' => 0];
    return (int) $r['n'] . '-' . (int) $r['mi'] . '-' . max((int) $r['mu'], (int) $r['mc']);
}

/* ---- auto-update check (the page asks every few seconds) ---- */
if (isset($_GET['ping'])) {
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_write_close();
    }
    header('Content-Type: application/json');
    header('Cache-Control: no-store');
    echo json_encode(['v' => ch_version()]);
    exit;
}

$back = $self . (isset($_GET['page']) ? '?page=' . (int) $_GET['page'] : '');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $act = input($_POST, 'action', 12);
    $now = time();

    if ($act === 'create') {
        $body = input($_POST, 'body', 20000);
        if ($body === '') {
            flash('error', 'Write what is wrong or what you want.');
            safe_redirect($self);
        }
        // Title = first line, shortened.
        $first = trim((string) strtok(str_replace("\r", '', $body), "\n"));
        $title = mb_strlen($first) > 80 ? mb_substr($first, 0, 77) . '...' : $first;

        // Attachments: up to 5 files, 15 MB each (images are made smaller after upload).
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
                $name = store_upload($one, $dir, $chMimes, 15 * 1024 * 1024, $err);
                if ($name) {
                    $saved[] = ['file' => $name, 'name' => substr(preg_replace('/[^\w .()-]/u', '', (string) $orig), 0, 120)];
                } elseif ($name === false) {
                    $errors[] = e((string) $orig) . ': ' . $err;
                    $mime = class_exists('finfo') && is_file((string) $one['tmp_name']) ? (string) (new finfo(FILEINFO_MIME_TYPE))->file($one['tmp_name']) : '?';
                    error_log('[PrimeBzr] Claude Help upload failed: ' . $orig . ' (' . $mime . ', ' . (int) $one['size'] . ' bytes, error ' . (int) $one['error'] . '): ' . $err);
                }
            }
        }

        $files = json_encode($saved);
        $uid = (int) ($_SESSION['user']['id'] ?? 0);
        $stmt = $conn->prepare('INSERT INTO claude_help (title, body, page_url, priority, status, files, claude_note, created_by, created_at, updated_at) VALUES (?, ?, \'\', \'normal\', \'open\', ?, \'\', ?, ?, ?)');
        $stmt->bind_param('sssiii', $title, $body, $files, $uid, $now, $now);
        $stmt->execute();
        $newId = (int) $stmt->insert_id;
        $stmt->close();
        log_activity('claude_help_added', '#' . $newId . ' ' . $title);
        flash($errors ? 'warning' : 'success', 'Saved. Claude checks this page every few minutes, fixes it and writes back here.' . ($errors ? ' ' . implode(' ', $errors) : ''));
        safe_redirect($self);
    }

    $id = (int) ($_POST['id'] ?? 0);
    $row = $id > 0 ? db_rows('SELECT * FROM claude_help WHERE id = ?', 'i', [$id]) : [];
    if (!$row) {
        safe_redirect($back);
    }
    $row = $row[0];

    if ($act === 'close') {
        db_exec("UPDATE claude_help SET status = 'closed', updated_at = ? WHERE id = ?", 'ii', [$now, $id]);
    } elseif ($act === 'reopen' || $act === 'reply') {
        // A reply joins the same query and sends it back to Claude.
        $more = input($_POST, 'more', 5000);
        if ($more === '') {
            flash('error', 'Write your reply first.');
            safe_redirect($back);
        }
        // Keep the talk in order: Claude's last answer moves into the thread, then the reply.
        $note = trim((string) $row['claude_note']);
        $noteAt = date('d M Y, h:i A', (int) ($row['updated_at'] ?: $now));
        if (preg_match('/^\[([^\]\n]{5,40})\]\s*/', $note, $m)) { // the note already starts with its time
            $noteAt = $m[1];
            $note = trim(substr($note, strlen($m[0])));
        }
        $body = $row['body']
            . ($note !== '' ? "\n\n--- Claude " . $noteAt . " ---\n" . $note : '')
            . "\n\n--- Reply " . date('d M Y, h:i A') . " ---\n" . $more;
        db_exec("UPDATE claude_help SET status = 'open', body = ?, claude_note = '', updated_at = ? WHERE id = ?", 'sii', [$body, $now, $id]);
        log_activity('claude_help_added', '#' . $id . ' reply: ' . mb_strimwidth($more, 0, 70, '...'));
        flash('success', 'Reply sent. Claude will read it in a few minutes.');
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
    }
    safe_redirect($back);
}

/* ---------- list: newest first ---------- */
$st = list_state();
$st['per'] = 10; // each item can be long (replies, screenshots): 10 per page keeps it light on a phone
$st['offset'] = ($st['page'] - 1) * $st['per'];
$total = (int) db_value('SELECT COUNT(*) FROM claude_help');
$rows = db_rows("SELECT * FROM claude_help ORDER BY id DESC LIMIT ? OFFSET ?", 'ii', [$st['per'], $st['offset']]);

include __DIR__ . '/../header.php';
?>
<div class="page-content">
    <div class="container-fluid">
        <?php ui_title('Claude Help', 'Write what is wrong or what you want. Claude fixes it, checks it on the live site and writes back here.'); ?>

        <div class="card">
            <div class="card-body">
                <form method="post" enctype="multipart/form-data" action="<?= e($self) ?>">
                    <input type="hidden" name="action" value="create">
                    <textarea class="form-control mb-2" name="body" rows="4" required maxlength="20000" aria-label="What is wrong or what do you want?" placeholder="What is wrong, or what do you want? Any language is fine."></textarea>
                    <div class="d-flex flex-wrap gap-2 align-items-center">
                        <input class="form-control pb-ch-files-in" name="files[]" type="file" multiple aria-label="Screenshots or files" accept="image/*,.heic,.heif,application/pdf,text/plain,text/csv,.csv,.txt,.log">
                        <button class="btn btn-primary ms-auto"><i class="ri-send-plane-line"></i> Send</button>
                    </div>
                    <div class="form-text">Screenshots or files are optional (up to 5, max 15 MB each) and stay private.</div>
                </form>
            </div>
        </div>

        <div class="pb-ch-new alert alert-info d-flex align-items-center gap-2 py-2" id="pbChNew" hidden><i class="ri-robot-2-line"></i><span class="me-auto">Claude has an update for you.</span><button type="button" class="btn btn-sm btn-info" id="pbChNewBtn">Show it</button></div>
        <div class="card" id="pbChList" data-v="<?= e(ch_version()) ?>">
            <div class="card-body">
                <?php if (!$rows): ?><div class="p-4 text-center text-muted"><i class="ri-robot-2-line fs-1 d-block mb-2"></i>Nothing yet. Write above when something needs fixing.</div><?php endif; ?>
                <?php foreach ($rows as $r):
                    $sm = $chStatuses[$r['status']] ?? $chStatuses['open'];
                    $files = json_decode((string) $r['files'], true);
                    $files = is_array($files) ? $files : []; ?>
                    <div class="pb-ch-item">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                            <span class="badge bg-<?= e($sm[1]) ?>-subtle text-<?= e($sm[1]) ?>"><?= e($sm[0]) ?></span>
                            <span class="small text-muted"><?= e(time_ago($r['created_at'])) ?></span>
                        </div>
                        <?php // The first message, then each reply in its own bubble.
                        $parts = preg_split('/\n\n--- (Reply|Reopened|Claude) (.+?) ---\n/', (string) $r['body'], -1, PREG_SPLIT_DELIM_CAPTURE); ?>
                        <div class="pb-ch-body"><?= nl2br(e($parts[0])) ?></div>
                        <?php for ($pi = 1; $pi + 2 < count($parts); $pi += 3):
                            if ($parts[$pi] === 'Claude'): ?>
                            <div class="pb-ch-note"><div class="small fw-semibold mb-1"><i class="ri-robot-2-line"></i> Claude <span class="fw-normal text-muted">· <?= e($parts[$pi + 1]) ?></span></div><?= nl2br(e($parts[$pi + 2])) ?></div>
                            <?php else: ?>
                            <div class="pb-ch-reply"><div class="small text-muted mb-1"><i class="ri-reply-line"></i> You · <?= e($parts[$pi + 1]) ?></div><?= nl2br(e($parts[$pi + 2])) ?></div>
                        <?php endif; endfor; ?>
                        <?php if ($files): ?>
                            <div class="pb-ch-files">
                                <?php foreach ($files as $fl):
                                    if (!isset($fl['file']) || !ch_file_ok($fl['file'])) {
                                        continue;
                                    }
                                    $url = $self . '?file=' . rawurlencode($fl['file']); ?>
                                    <a href="<?= e($url) ?>" target="_blank" rel="noopener" class="pb-ch-file" title="<?= e($fl['name'] ?? $fl['file']) ?>">
                                        <?php if (preg_match('/\.(png|jpg|webp|gif)$/', $fl['file'])): ?><img src="<?= e($url) ?>" alt="<?= e($fl['name'] ?? '') ?>" loading="lazy" decoding="async"><?php else: ?><i class="ri-file-text-line"></i><span><?= e($fl['name'] ?? $fl['file']) ?></span><?php endif; ?>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                        <?php $cn = trim((string) $r['claude_note']); $cnAt = '';
                        if (preg_match('/^\[([^\]\n]{5,40})\]\s*/', $cn, $m)) {
                            $cnAt = $m[1];
                            $cn = trim(substr($cn, strlen($m[0])));
                        }
                        if ($cn !== ''): ?>
                            <div class="pb-ch-note"><div class="small fw-semibold mb-1"><i class="ri-robot-2-line"></i> Claude<?= $cnAt !== '' ? ' <span class="fw-normal text-muted">· ' . e($cnAt) . '</span>' : '' ?></div><?= nl2br(e($cn)) ?></div>
                        <?php endif; ?>
                        <form method="post" action="<?= e($back) ?>" class="pb-ch-replyform mt-2">
                            <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                            <textarea class="form-control form-control-sm mb-2" name="more" rows="2" maxlength="5000" aria-label="Reply to Claude" placeholder="<?= $r['status'] === 'fixed' ? 'Still wrong, or want something more? Write here' : 'Write a reply' ?>"></textarea>
                            <div class="d-flex flex-wrap gap-2 align-items-center">
                                <button class="btn btn-sm btn-primary" name="action" value="reply"><i class="ri-send-plane-line"></i> Send reply</button>
                                <?php if ($r['status'] === 'fixed'): ?>
                                    <button class="btn btn-sm btn-soft-success" name="action" value="close" formnovalidate><i class="ri-check-line"></i> OK, done</button>
                                <?php endif; ?>
                                <button class="btn btn-sm btn-link text-danger ms-auto" name="action" value="delete" onclick="return confirm('Delete this?');" aria-label="Delete"><i class="ri-delete-bin-line"></i></button>
                            </div>
                        </form>
                    </div>
                <?php endforeach; ?>
                <?php if ($total > 0) { list_pager($st, $total); } ?>
            </div>
        </div>
    </div>
</div>
<script>
(function () {
    // Checks every 15 s whether Claude changed something; updates the list by itself.
    // While you are typing a reply it only shows a button, so nothing you wrote is lost.
    var pingUrl = <?= json_encode($self . '?ping=1') ?>, busy = false, timer = null;
    function list() { return document.getElementById('pbChList'); }
    function typing(l) {
        var a = document.activeElement;
        if (a && /^(TEXTAREA|INPUT)$/.test(a.tagName) && a.value !== '') { return true; }
        var tx = document.querySelectorAll('.page-content textarea');
        for (var i = 0; i < tx.length; i++) { if (tx[i].value.trim() !== '') { return true; } }
        return false;
    }
    function load() {
        var l = list();
        if (!l || busy) { return; }
        busy = true;
        fetch(location.href, { credentials: 'same-origin', cache: 'no-store' }).then(function (r) { return r.text(); }).then(function (html) {
            var d = new DOMParser().parseFromString(html, 'text/html'), n = d.getElementById('pbChList');
            if (n && list()) { list().replaceWith(n); }
            var nb = document.getElementById('pbChNew');
            if (nb) { nb.hidden = true; }
        }).catch(function () {}).then(function () { busy = false; });
    }
    function check() {
        var l = list();
        if (!l) { clearInterval(timer); return; }
        if (document.hidden || busy) { return; }
        fetch(pingUrl, { credentials: 'same-origin', cache: 'no-store' }).then(function (r) { return r.json(); }).then(function (j) {
            var l2 = list();
            if (!l2 || !j || !j.v || j.v === l2.getAttribute('data-v')) { return; }
            if (typing(l2)) { var nb = document.getElementById('pbChNew'); if (nb) { nb.hidden = false; } return; }
            load();
        }).catch(function () {});
    }
    var btn = document.getElementById('pbChNewBtn');
    if (btn) { btn.addEventListener('click', load); }
    timer = setInterval(check, 15000);
    document.addEventListener('visibilitychange', function () { if (!document.hidden) { check(); } });
})();
</script>
<?php include __DIR__ . '/../footer.php'; ?>
