<?php
/* Customer: ask the PrimeBzr team a question and follow the conversation. */
require __DIR__ . '/db.php';
require_login();
require_once PB_ROOT . '/includes/support.php';

$me = current_user_id();
$self = app_url('support');
$viewId = (int) ($_GET['id'] ?? 0);

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (isset($_POST['new_ticket'])) {
        $subject = input($_POST, 'subject', 190);
        $category = input($_POST, 'category', 30);
        $body = trim(mb_substr((string) ($_POST['body'] ?? ''), 0, 5000));
        if ($subject === '' || mb_strlen($body) < 10) {
            flash('error', 'Please add a short subject and describe your question (at least 10 characters).');
            safe_redirect($self);
        }
        if (!isset(support_categories()[$category])) {
            $category = 'general';
        }
        if (rate_limited('support:' . $me, 10, 3600)) {
            flash('error', 'You sent many questions in the last hour. Please wait a little.');
            safe_redirect($self);
        }
        $now = time();
        $stmt = $conn->prepare("INSERT INTO support_tickets (user_id, subject, category, status, last_by, created_at, updated_at) VALUES (?, ?, ?, 'open', 'customer', ?, ?)");
        $stmt->bind_param('issii', $me, $subject, $category, $now, $now);
        $stmt->execute();
        $tid = (int) $stmt->insert_id;
        $stmt->close();
        support_add_message($tid, $me, false, $body);
        support_notify($tid, true, $body);
        log_activity('support_ticket', '#' . $tid . ' ' . $subject);
        flash('success', 'Thanks! We got your question and usually reply within a few hours. You will also get our answer by email.');
        safe_redirect($self . '?id=' . $tid);
    }
    $tid = (int) ($_POST['ticket_id'] ?? 0);
    $own = db_rows('SELECT id, status FROM support_tickets WHERE id = ? AND user_id = ?', 'ii', [$tid, $me]);
    if (!$own) {
        safe_redirect($self);
    }
    if (isset($_POST['reply'])) {
        $body = trim(mb_substr((string) ($_POST['body'] ?? ''), 0, 5000));
        if ($body !== '') {
            support_add_message($tid, $me, false, $body);
            support_notify($tid, true, $body);
            flash('success', 'Reply sent.');
        }
    } elseif (isset($_POST['close'])) {
        $conn->query("UPDATE support_tickets SET status = 'closed', updated_at = " . time() . ' WHERE id = ' . $tid);
        flash('success', 'Question closed. Glad we could help!');
    }
    safe_redirect($self . '?id=' . $tid);
}

$tickets = db_rows('SELECT * FROM support_tickets WHERE user_id = ? ORDER BY updated_at DESC LIMIT 100', 'i', [$me]);
$ticket = null;
if ($viewId) {
    $r = db_rows('SELECT * FROM support_tickets WHERE id = ? AND user_id = ?', 'ii', [$viewId, $me]);
    $ticket = $r ? $r[0] : null;
}
$wa = preg_replace('/\D/', '', (string) setting('whatsapp_number'));
include __DIR__ . '/header.php';
?>
<div class="page-content">
    <div class="container-fluid">
        <?php ui_title('Help & Support', 'Ask us anything. Every question gets a personal answer, usually within a few hours.',
            '<button class="btn btn-primary" data-bs-toggle="collapse" data-bs-target="#newQ"><i class="ri-question-answer-line"></i> Ask a question</button>'); ?>

        <div class="collapse<?= !$tickets && !$ticket ? ' show' : '' ?>" id="newQ">
            <div class="card">
                <div class="card-body">
                    <form method="post" class="row g-3">
                        <div class="col-md-8"><label class="form-label">Subject</label><input name="subject" class="form-control" maxlength="190" required placeholder="e.g. Redirect is not working for one vendor"></div>
                        <div class="col-md-4"><label class="form-label">Topic</label><select name="category" class="form-select">
                            <?php foreach (support_categories() as $k => $v): ?><option value="<?= $k ?>"><?= e($v) ?></option><?php endforeach; ?></select></div>
                        <div class="col-12"><label class="form-label">Your question</label><textarea name="body" class="form-control" rows="5" required minlength="10" maxlength="5000"
                            placeholder="Tell us what you tried and what happened. Add the project ID or vendor ID if it is about a project."></textarea></div>
                        <div class="col-12 d-flex flex-wrap align-items-center gap-2">
                            <button class="btn btn-primary" name="new_ticket" value="1"><i class="ri-send-plane-2-line"></i> Send question</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="<?= $ticket ? 'col-xl-4' : 'col-12' ?>">
                <div class="card">
                    <div class="card-header"><h5 class="card-title mb-0">Your questions</h5></div>
                    <div class="list-group list-group-flush">
                        <?php if (!$tickets): ?><div class="p-4 text-center text-muted"><i class="ri-chat-smile-2-line fs-1 d-block mb-2"></i>No questions yet. We are happy to help.</div><?php endif; ?>
                        <?php foreach ($tickets as $t): $sm = support_status_meta()[$t['status']] ?? ['Open', 'warning']; ?>
                            <a href="<?= e($self . '?id=' . (int) $t['id']) ?>" class="list-group-item list-group-item-action<?= $ticket && (int) $ticket['id'] === (int) $t['id'] ? ' active' : '' ?>">
                                <div class="d-flex justify-content-between gap-2"><span class="fw-semibold text-truncate"><?= e($t['subject']) ?></span><span class="small opacity-75 text-nowrap"><?= e(time_ago($t['updated_at'])) ?></span></div>
                                <span class="badge bg-<?= $sm[1] ?>-subtle text-<?= $sm[1] ?>"><?= e($t['status'] === 'open' ? 'Waiting for our reply' : ($t['status'] === 'answered' ? 'We replied' : 'Closed')) ?></span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            <?php if ($ticket): $sm = support_status_meta()[$ticket['status']] ?? ['Open', 'warning']; ?>
            <div class="col-xl-8">
                <div class="card">
                    <div class="card-header d-flex flex-wrap align-items-center gap-2">
                        <h5 class="card-title mb-0 flex-grow-1">#<?= (int) $ticket['id'] ?> · <?= e($ticket['subject']) ?></h5>
                        <span class="badge bg-<?= $sm[1] ?>-subtle text-<?= $sm[1] ?>"><?= e($sm[0]) ?></span>
                    </div>
                    <div class="card-body">
                        <?php support_thread($ticket['id'], false); ?>
                        <?php if ($ticket['status'] !== 'closed'): ?>
                        <form method="post" class="mt-3">
                            <input type="hidden" name="ticket_id" value="<?= (int) $ticket['id'] ?>">
                            <textarea name="body" class="form-control mb-2" rows="3" maxlength="5000" placeholder="Write a reply…" required></textarea>
                            <div class="d-flex gap-2 justify-content-between">
                                <button class="btn btn-light" name="close" value="1" formnovalidate><i class="ri-check-double-line"></i> My problem is solved</button>
                                <button class="btn btn-primary" name="reply" value="1"><i class="ri-send-plane-2-line"></i> Send reply</button>
                            </div>
                        </form>
                        <?php else: ?>
                            <p class="text-muted mt-3 mb-0">This question is closed. Need more help? <a href="#newQ" data-bs-toggle="collapse">Ask a new question</a>.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php include __DIR__ . '/footer.php'; ?>
