<?php
/* Super Admin: every customer question in one inbox. Reply, close or open the customer's account. */
require __DIR__ . '/../db.php';
require_admin();
require_once PB_ROOT . '/includes/support.php';

$self = main_url() . '/dashboard/superadmin/support';
$viewId = (int) ($_GET['id'] ?? 0);

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && !is_impersonating()) {
    $tid = (int) ($_POST['ticket_id'] ?? 0);
    $t = db_rows('SELECT id, user_id, subject FROM support_tickets WHERE id = ?', 'i', [$tid]);
    if (!$t) {
        safe_redirect($self);
    }
    if (isset($_POST['reply'])) {
        $body = trim(mb_substr((string) ($_POST['body'] ?? ''), 0, 5000));
        if ($body !== '') {
            support_add_message($tid, current_user_id(), true, $body);
            support_notify($tid, false, $body);
            log_activity('support_reply', '#' . $tid . ' ' . $t[0]['subject'], (int) $t[0]['user_id']);
            if (!empty($_POST['close_after'])) {
                $conn->query("UPDATE support_tickets SET status = 'closed' WHERE id = " . $tid);
            }
            flash('success', 'Reply sent and emailed to the customer.');
        }
    } elseif (isset($_POST['set_status'])) {
        $status = in_array($_POST['set_status'], ['open', 'closed'], true) ? $_POST['set_status'] : 'closed';
        $stmt = $conn->prepare('UPDATE support_tickets SET status = ?, updated_at = ? WHERE id = ?');
        $now = time();
        $stmt->bind_param('sii', $status, $now, $tid);
        $stmt->execute();
        $stmt->close();
        flash('success', $status === 'closed' ? 'Question closed.' : 'Question reopened.');
    }
    $next = $_POST['next'] ?? '';
    safe_redirect($next === 'list' ? $self : $self . '?id=' . $tid);
}

// Inbox list (server-side search and paging).
$st = list_state();
$statusFilter = array_key_exists($_GET['status'] ?? 'open', support_status_meta() + ['all' => 1]) ? ($_GET['status'] ?? 'open') : 'open';
$w = ['1 = 1'];
$types = '';
$params = [];
if ($statusFilter !== 'all') {
    $w[] = 't.status = ?';
    $types .= 's';
    $params[] = $statusFilter;
}
if ($st['q'] !== '') {
    $like = '%' . like_escape($st['q']) . '%';
    $w[] = '(t.subject LIKE ? OR u.email LIKE ? OR u.name LIKE ? OR t.id = ?)';
    $types .= 'sssi';
    array_push($params, $like, $like, $like, (int) $st['q']);
}
$where = implode(' AND ', $w);
$total = (int) db_value("SELECT COUNT(*) FROM support_tickets t JOIN loginadmin u ON u.id = t.user_id WHERE $where", $types, $params);
$rows = db_rows("SELECT t.*, u.name, u.email, u.company,
        (SELECT COUNT(*) FROM support_messages m WHERE m.ticket_id = t.id) msgs
    FROM support_tickets t JOIN loginadmin u ON u.id = t.user_id WHERE $where
    ORDER BY (t.status = 'open') DESC, t.updated_at DESC LIMIT ? OFFSET ?", $types . 'ii', array_merge($params, [$st['per'], $st['offset']]));
$counts = [];
foreach (db_rows('SELECT status, COUNT(*) c FROM support_tickets GROUP BY status') as $c) {
    $counts[$c['status']] = (int) $c['c'];
}
$ticket = null;
if ($viewId) {
    $r = db_rows('SELECT t.*, u.name, u.email, u.company, u.plan, u.plan_expires, u.phone FROM support_tickets t JOIN loginadmin u ON u.id = t.user_id WHERE t.id = ?', 'i', [$viewId]);
    $ticket = $r ? $r[0] : null;
}
$cats = support_categories();
include __DIR__ . '/../header.php';
?>
<div class="page-content">
    <div class="container-fluid">
        <?php ui_title('Support inbox', 'Every question from your customers. Answer here; the customer gets your reply by email.'); ?>

        <div class="d-flex flex-wrap gap-2 mb-3 pb-scroll-x">
            <?php foreach (['open' => 'Waiting for reply', 'answered' => 'Answered', 'closed' => 'Closed', 'all' => 'All'] as $k => $label):
                $n = $k === 'all' ? array_sum($counts) : ($counts[$k] ?? 0); ?>
                <a href="<?= e($self . '?status=' . $k) ?>" class="btn btn-sm rounded-pill <?= $statusFilter === $k ? 'btn-primary' : 'btn-soft-secondary' ?>"><?= $k === 'open' ? 'Waiting<span class="d-none d-sm-inline"> for reply</span>' : e($label) ?> <span class="badge bg-white text-dark ms-1"><?= number_format($n) ?></span></a>
            <?php endforeach; ?>
        </div>

        <div class="row">
            <div class="<?= $ticket ? 'col-xl-5' : 'col-12' ?>">
                <div class="card">
                    <div class="card-body">
                        <?php list_toolbar($st, ['placeholder' => 'Subject, customer name or email, ticket number', 'short' => 'Subject, name, email', 'dates' => false, 'own' => ['status' => true],
                            'filters' => '<input type="hidden" name="status" value="' . e($statusFilter) . '">']); ?>
                        <div class="list-group pb-inbox">
                            <?php if (!$rows): ?><div class="p-4 text-center text-muted"><i class="ri-inbox-line fs-1 d-block mb-2"></i><?= $statusFilter === 'open' ? 'All caught up. No question is waiting.' : 'Nothing here.' ?></div><?php endif; ?>
                            <?php foreach ($rows as $r): $sm = support_status_meta()[$r['status']] ?? ['Open', 'warning']; ?>
                            <a href="<?= e($self . '?id=' . (int) $r['id'] . '&status=' . $statusFilter) ?>" class="list-group-item list-group-item-action<?= $ticket && (int) $ticket['id'] === (int) $r['id'] ? ' active' : '' ?>">
                                <div class="d-flex justify-content-between gap-2">
                                    <span class="fw-semibold text-truncate">#<?= (int) $r['id'] ?> · <?= e($r['subject']) ?></span>
                                    <span class="small opacity-75 text-nowrap"><?= e(time_ago($r['updated_at'])) ?></span>
                                </div>
                                <div class="small opacity-75 text-truncate"><?= e($r['name'] ?: $r['email']) ?><?= $r['company'] ? ' · ' . e($r['company']) : '' ?> · <?= e($cats[$r['category']] ?? 'General') ?> · <?= (int) $r['msgs'] ?> messages</div>
                                <span class="badge bg-<?= $sm[1] ?>-subtle text-<?= $sm[1] ?> mt-1"><?= e($sm[0]) ?></span>
                            </a>
                            <?php endforeach; ?>
                        </div>
                        <?php list_pager($st, $total); ?>
                    </div>
                </div>
            </div>

            <?php if ($ticket): $sm = support_status_meta()[$ticket['status']] ?? ['Open', 'warning']; ?>
            <div class="col-xl-7">
                <div class="card">
                    <div class="card-header d-flex flex-wrap align-items-center gap-2">
                        <div class="flex-grow-1">
                            <h5 class="card-title mb-1">#<?= (int) $ticket['id'] ?> · <?= e($ticket['subject']) ?></h5>
                            <div class="small text-muted"><?= e($ticket['name']) ?> · <a href="mailto:<?= e($ticket['email']) ?>" data-no-pjax><?= e($ticket['email']) ?></a><?= $ticket['phone'] ? ' · ' . e($ticket['phone']) : '' ?> · <?= e(plan_names()[user_plan($ticket)] ?? 'Free') ?> plan</div>
                        </div>
                        <span class="badge bg-<?= $sm[1] ?>-subtle text-<?= $sm[1] ?>"><?= e($sm[0]) ?></span>
                        <a class="btn btn-sm btn-soft-primary" href="<?= e(main_url() . '/dashboard/superadmin/user?id=' . (int) $ticket['user_id']) ?>"><i class="ri-user-line"></i> Account</a>
                        <form method="post" action="<?= e(main_url()) ?>/dashboard/superadmin/impersonate.php" class="d-inline" data-no-pjax>
                            <input type="hidden" name="user_id" value="<?= (int) $ticket['user_id'] ?>">
                            <button class="btn btn-sm btn-soft-warning"><i class="ri-login-circle-line"></i> Login as</button>
                        </form>
                    </div>
                    <div class="card-body">
                        <?php support_thread($ticket['id'], true); ?>
                        <form method="post" class="mt-3">
                            <input type="hidden" name="ticket_id" value="<?= (int) $ticket['id'] ?>">
                            <textarea name="body" class="form-control mb-2" rows="4" maxlength="5000" required placeholder="Write your answer… The customer gets it by email."></textarea>
                            <div class="d-flex flex-wrap gap-2 justify-content-between align-items-center">
                                <div class="form-check"><input class="form-check-input" type="checkbox" name="close_after" value="1" id="closeAfter"><label class="form-check-label" for="closeAfter">Close after sending</label></div>
                                <div class="d-flex gap-2">
                                    <button class="btn btn-light" name="set_status" value="<?= $ticket['status'] === 'closed' ? 'open' : 'closed' ?>" formnovalidate><?= $ticket['status'] === 'closed' ? 'Reopen' : 'Close' ?></button>
                                    <button class="btn btn-primary" name="reply" value="1"><i class="ri-send-plane-2-line"></i> Send answer</button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../footer.php'; ?>
