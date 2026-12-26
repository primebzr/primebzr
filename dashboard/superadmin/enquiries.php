<?php
/* Super Admin: messages sent from the public contact page. */
require __DIR__ . '/../db.php';
require_admin();
$self = main_url() . '/dashboard/superadmin/enquiries';
$topics = ['general' => 'General question', 'pricing' => 'Plans & pricing', 'setup' => 'Help setting up', 'partnership' => 'Partnership', 'other' => 'Something else'];

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $id = (int) ($_POST['id'] ?? 0);
    $act = input($_POST, 'action', 10);
    if ($id > 0 && in_array($act, ['done', 'new', 'spam', 'delete'], true)) {
        if ($act === 'delete') {
            $stmt = $conn->prepare('DELETE FROM website_enquiries WHERE id = ?');
            $stmt->bind_param('i', $id);
        } else {
            $stmt = $conn->prepare('UPDATE website_enquiries SET status = ? WHERE id = ?');
            $stmt->bind_param('si', $act, $id);
        }
        $stmt->execute();
        $stmt->close();
        flash('success', $act === 'delete' ? 'Enquiry deleted.' : ($act === 'done' ? 'Marked as answered.' : ($act === 'spam' ? 'Moved to spam.' : 'Marked as new.')));
    }
    safe_redirect($self . '?' . http_build_query(array_intersect_key($_GET, ['status' => 1, 'q' => 1, 'page' => 1])));
}

$status = input($_GET, 'status', 10);
if (!in_array($status, ['new', 'done', 'spam', 'all'], true)) {
    $status = 'new';
}
$st = list_state();
$where = ['1=1'];
$types = '';
$params = [];
if ($status === 'all') {
    $where[] = "status <> 'spam'";
} else {
    $where[] = 'status = ?';
    $types .= 's';
    $params[] = $status;
}
if ($st['q'] !== '') {
    $where[] = '(name LIKE ? OR email LIKE ? OR company LIKE ? OR message LIKE ?)';
    $like = '%' . $st['q'] . '%';
    $types .= 'ssss';
    array_push($params, $like, $like, $like, $like);
}
$whereSql = implode(' AND ', $where);
$total = (int) db_value("SELECT COUNT(*) FROM website_enquiries WHERE $whereSql", $types, $params);
$rows = db_rows("SELECT * FROM website_enquiries WHERE $whereSql ORDER BY id DESC LIMIT ? OFFSET ?", $types . 'ii', array_merge($params, [$st['per'], $st['offset']]));
$counts = ['new' => 0, 'done' => 0, 'spam' => 0];
foreach (db_rows('SELECT status, COUNT(*) c FROM website_enquiries GROUP BY status') as $c) {
    $counts[$c['status']] = (int) $c['c'];
}
include __DIR__ . '/../header.php';
?>
<div class="page-content">
    <div class="container-fluid">
        <?php ui_title('Website enquiries', 'Messages from the contact page of the website. Reply by email, then mark them as answered. Sales spam (SEO, marketing offers...) goes to Spam on its own and is not mailed to you.'); ?>

        <div class="d-flex flex-wrap gap-2 mb-3 pb-scroll-x">
            <?php foreach (['new' => 'New', 'done' => 'Answered', 'spam' => 'Spam', 'all' => 'All'] as $k => $label):
                $n = $k === 'all' ? array_sum($counts) - $counts['spam'] : ($counts[$k] ?? 0); ?>
                <a href="<?= e($self . '?status=' . $k) ?>" class="btn btn-sm rounded-pill <?= $status === $k ? 'btn-primary' : 'btn-soft-secondary' ?>"><?= e($label) ?> <span class="badge bg-white text-dark ms-1"><?= number_format($n) ?></span></a>
            <?php endforeach; ?>
        </div>

        <div class="card">
            <div class="card-body">
                <?php list_toolbar($st, ['placeholder' => 'Name, email, company or message', 'short' => 'Name, email, company', 'dates' => false, 'own' => ['status' => true],
                    'filters' => '<input type="hidden" name="status" value="' . e($status) . '">']); ?>
                <?php if (!$rows): ?><div class="p-4 text-center text-muted"><i class="ri-mail-open-line fs-1 d-block mb-2"></i><?= $status === 'new' ? 'No new enquiries.' : 'Nothing here.' ?></div><?php endif; ?>
                <?php foreach ($rows as $r): ?>
                    <div class="pb-enq">
                        <div class="d-flex flex-wrap justify-content-between gap-2 mb-1">
                            <div><b><?= e($r['name']) ?></b> <span class="text-muted">· <a href="mailto:<?= e($r['email']) ?>?subject=<?= rawurlencode('Re: your message to ' . setting('site_name')) ?>"><?= e($r['email']) ?></a></span>
                                <?= $r['company'] !== '' ? '<span class="text-muted"> · ' . e($r['company']) . '</span>' : '' ?><?= $r['phone'] !== '' ? '<span class="text-muted"> · ' . e($r['phone']) . '</span>' : '' ?></div>
                            <div class="small text-muted text-nowrap"><?= e(time_ago($r['created_at'])) ?> · <?= e(fmt_datetime($r['created_at'])) ?></div>
                        </div>
                        <span class="badge bg-info-subtle text-info"><?= e($topics[$r['topic']] ?? 'General question') ?></span>
                        <?= $r['status'] === 'new' ? '<span class="badge bg-warning-subtle text-warning">New</span>' : ($r['status'] === 'spam' ? '<span class="badge bg-danger-subtle text-danger">Spam</span>' : '<span class="badge bg-success-subtle text-success">Answered</span>') ?>
                        <div class="pb-enq-msg"><?= nl2br(e($r['message'])) ?></div>
                        <div class="d-flex flex-wrap gap-2">
                            <a class="btn btn-sm btn-primary" href="mailto:<?= e($r['email']) ?>?subject=<?= rawurlencode('Re: your message to ' . setting('site_name')) ?>"><i class="ri-reply-line"></i> Reply by email</a>
                            <form method="post" action="<?= e($self . '?' . http_build_query(array_intersect_key($_GET, ['status' => 1, 'q' => 1, 'page' => 1]))) ?>" class="d-inline-flex gap-2">
                                <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                                <?php if ($r['status'] === 'new'): ?><button class="btn btn-sm btn-soft-success" name="action" value="done"><i class="ri-check-line"></i> Mark answered</button>
                                <button class="btn btn-sm btn-soft-warning" name="action" value="spam"><i class="ri-spam-2-line"></i> Spam</button>
                                <?php elseif ($r['status'] === 'spam'): ?><button class="btn btn-sm btn-soft-secondary" name="action" value="new"><i class="ri-inbox-unarchive-line"></i> Not spam</button>
                                <?php else: ?><button class="btn btn-sm btn-soft-secondary" name="action" value="new">Mark as new</button><?php endif; ?>
                                <button class="btn btn-sm btn-soft-danger" name="action" value="delete" onclick="return confirm('Delete this enquiry?');"><i class="ri-delete-bin-line"></i></button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
                <?php list_pager($st, $total); ?>
            </div>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../footer.php'; ?>
