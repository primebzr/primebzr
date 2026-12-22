<?php
/* Super Admin: approve / reject payments and grant plans manually. */
require __DIR__ . '/../db.php';
require_admin();
$self = main_url() . '/dashboard/superadmin/payments';

/** Extends (or starts) a plan on an account and returns the new expiry. */
function sa_grant_plan($userId, $plan, $days)
{
    return grant_plan($userId, $plan, $days);
}

function sa_plan_days($plan)
{
    return $plan === 'pro' ? 365 : 30;
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (is_impersonating()) {
        safe_redirect(main_url() . '/dashboard');
    }
    $action = input($_POST, 'action', 20);
    if ($action === 'grant') {
        $email = strtolower(input($_POST, 'email', 190));
        $plan = input($_POST, 'plan', 10);
        $days = max(1, min(3650, (int) ($_POST['days'] ?? 30)));
        $user = db_rows('SELECT id FROM loginadmin WHERE email = ?', 's', [$email]);
        if (!$user || !isset(plan_names()[$plan]) || $plan === 'free') {
            flash('error', 'Account not found or invalid plan.');
            safe_redirect($self);
        }
        $exp = sa_grant_plan((int) $user[0]['id'], $plan, $days);
        flash('success', plan_names()[$plan] . ' granted to ' . $email . ' till ' . fmt_date($exp) . '.');
        safe_redirect($self);
    }

    $pid = (int) ($_POST['id'] ?? 0);
    $pay = db_rows('SELECT * FROM payments WHERE id = ?', 'i', [$pid]);
    if (!$pay || (int) $pay[0]['status'] !== 0) {
        flash('error', 'This payment was already processed.');
        safe_redirect($self);
    }
    $pay = $pay[0];
    $user = db_rows('SELECT id FROM loginadmin WHERE email = ?', 's', [$pay['email']]);
    $uid = $user ? (int) $user[0]['id'] : 0;
    if ($action === 'approve') {
        if (!$uid) {
            flash('error', 'No account uses ' . $pay['email'] . '. Create the account first, then approve.');
            safe_redirect($self);
        }
        $plan = isset(plan_names()[$pay['plan']]) && $pay['plan'] !== 'free' ? $pay['plan'] : 'basic';
        $exp = sa_grant_plan($uid, $plan, sa_plan_days($plan));
        $conn->query('UPDATE payments SET status = 1 WHERE id = ' . $pid);
        log_activity('payment_approved', $pay['payment_id'] . ' · ' . fmt_money($pay['amount'], $pay['currency'] ?: 'INR'), $uid);
        referral_reward($uid);
        pb_send_mail($pay['email'], 'Your ' . plan_names()[$plan] . ' plan is active',
            '<p>Hi,</p><p>We received your payment <b>' . e($pay['payment_id']) . '</b>. Your <b>' . e(plan_names()[$plan]) . '</b> plan is active until <b>' . fmt_date($exp) . '</b>.</p><p>Thank you for choosing ' . e(setting('site_name')) . '!</p>');
        flash('success', 'Payment approved. ' . plan_names()[$plan] . ' active till ' . fmt_date($exp) . '.');
    } elseif ($action === 'reject') {
        $conn->query('UPDATE payments SET status = 2 WHERE id = ' . $pid);
        log_activity('payment_rejected', $pay['payment_id'], $uid);
        flash('success', 'Payment marked as rejected.');
    }
    safe_redirect($self);
}

$filter = input($_GET, 'status', 2);
$where = $filter !== '' ? 'WHERE p.status = ' . (int) $filter : '';
$ls = list_state([], '', 'desc', 7);
$payQ = $ls['q'];
$pw = $filter !== '' ? ['p.status = ' . (int) $filter] : ['p.status <> 5']; // 5 = online payment started but not paid
$pTypes = '';
$pParams = [];
if ($payQ !== '') {
    $like = '%' . like_escape($payQ) . '%';
    $pw[] = '(p.email LIKE ? OR p.payment_id LIKE ?)';
    $pTypes = 'ss';
    $pParams = [$like, $like];
}
list_where_dates($ls, 'p.timestamp', $pw, $pTypes, $pParams);
$where = 'WHERE ' . implode(' AND ', $pw);
$total = (int) db_value("SELECT COUNT(*) FROM payments p $where", $pTypes, $pParams);
if ($ls['from'] === '' || $ls['to'] === '') {
    list($pbMin, $pbMax) = list_date_span('payments p', 'p.timestamp', implode(' AND ', $pw), $pTypes, $pParams);
    list_auto_dates($ls, $pbMin, $pbMax);
}
$rows = db_rows("SELECT p.*, u.id uid, u.name FROM payments p LEFT JOIN loginadmin u ON u.email = p.email $where ORDER BY p.status = 0 DESC, p.id DESC LIMIT ? OFFSET ?",
    $pTypes . 'ii', array_merge($pParams, [$ls['per'], $ls['offset']]));
$sum = db_rows("SELECT COALESCE(SUM(status = 1), 0) ok, COALESCE(SUM(status = 0), 0) pending, COALESCE(SUM(CASE WHEN status = 1 AND currency = 'INR' THEN amount END), 0) revenue,
    COALESCE(SUM(CASE WHEN status = 0 AND currency = 'INR' THEN amount END), 0) pending_amount FROM payments")[0];

include __DIR__ . '/../header.php';
?>
<div class="page-content">
    <div class="container-fluid">
        <?php ui_title('Payments & Plans', 'Approve UPI / bank payments and give plans by hand.',
            '<button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#grant"><i class="ri-vip-crown-line"></i> Grant a plan</button>'); ?>
        <div class="row">
            <div class="col-6 col-md-3"><?php ui_kpi('Revenue collected', $sum['revenue'], 'ri-wallet-3-line', 'success', ['prefix' => '₹']); ?></div>
            <div class="col-6 col-md-3"><?php ui_kpi('Approved payments', $sum['ok'], 'ri-check-double-line', 'primary'); ?></div>
            <div class="col-6 col-md-3"><?php ui_kpi('Waiting for approval', $sum['pending'], 'ri-time-line', 'warning'); ?></div>
            <div class="col-6 col-md-3"><?php ui_kpi('Pending amount', $sum['pending_amount'], 'ri-hourglass-line', 'danger', ['prefix' => '₹']); ?></div>
        </div>
        <div class="card">
            <div class="card-header d-flex gap-2 flex-wrap">
                <?php foreach (['' => 'All', '0' => 'Pending', '1' => 'Approved', '2' => 'Rejected'] as $k => $v): ?>
                    <a href="?status=<?= $k ?>" class="btn btn-sm <?= $filter === (string) $k ? 'btn-primary' : 'btn-soft-secondary' ?>"><?= $v ?></a>
                <?php endforeach; ?>
            </div>
            <div class="card-body">
                <?php list_toolbar($ls, ["placeholder" => "Email or payment / transaction ID", "short" => "Email or txn ID"]); ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 pb-table pb-table-cards">
                        <thead class="table-light"><tr><th>Date</th><th>Account</th><th>Plan</th><th class="text-end">Amount</th><th>Payment ID</th><th>Status</th><th class="text-end">Action</th></tr></thead>
                        <tbody>
                        <?php if (!$rows): ?><tr><td colspan="7" class="text-center text-muted py-4">No payments here.</td></tr><?php endif; ?>
                        <?php foreach ($rows as $p): $st = (int) $p['status']; ?>
                            <tr>
                                <td class="small"><?= fmt_datetime_html($p['timestamp']) ?></td>
                                <td><?php if ($p['uid']): ?><a class="fw-semibold text-reset" href="user?id=<?= (int) $p['uid'] ?>"><?= e($p['name']) ?></a><?php else: ?><span class="text-danger">No account</span><?php endif; ?>
                                    <div class="small text-muted"><?= e($p['email']) ?></div></td>
                                <td><?= e(ucfirst($p['plan'])) ?></td>
                                <td class="text-end"><?= e(fmt_money($p['amount'], $p['currency'] ?: 'INR')) ?><?php if ($p['country'] !== '' && $p['country'] !== null): ?><div class="small text-muted"><?= e($p['country']) ?></div><?php endif; ?></td>
                                <td><code><?= e($p['payment_id']) ?></code><?php if (($p['gateway'] ?? '') === 'razorpay'): ?> <span class="badge bg-success-subtle text-success">Razorpay · auto</span><?php endif; ?></td>
                                <td><span class="badge bg-<?= $st === 1 ? 'success' : ($st === 2 ? 'danger' : 'warning') ?>"><?= $st === 1 ? 'Approved' : ($st === 2 ? 'Rejected' : 'Pending') ?></span></td>
                                <td class="text-end text-nowrap">
                                    <?php if ($st === 0): ?>
                                        <form method="post" class="d-inline"><input type="hidden" name="id" value="<?= (int) $p['id'] ?>"><input type="hidden" name="action" value="approve">
                                            <button class="btn btn-sm btn-success"><i class="ri-check-line"></i> Approve</button></form>
                                        <form method="post" class="d-inline" onsubmit="return confirm('Reject this payment?')"><input type="hidden" name="id" value="<?= (int) $p['id'] ?>"><input type="hidden" name="action" value="reject">
                                            <button class="btn btn-sm btn-soft-danger">Reject</button></form>
                                    <?php else: ?><span class="text-muted">—</span><?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php list_pager($ls, $total); ?>
            </div>
        </div>
    </div>
</div>
<div class="modal fade" id="grant" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content" method="post">
            <input type="hidden" name="action" value="grant">
            <div class="modal-header"><h5 class="modal-title">Grant or extend a plan</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body row g-3">
                <div class="col-12"><label class="form-label">Account email</label><input type="email" name="email" class="form-control" required></div>
                <div class="col-6"><label class="form-label">Plan</label><select name="plan" class="form-select"><option value="basic">Basic</option><option value="pro">Pro</option></select></div>
                <div class="col-6"><label class="form-label">Days</label><input type="number" name="days" value="30" min="1" max="3650" class="form-control"></div>
                <p class="small text-muted mb-0">If the account already has this plan, the days are added to its current end date.</p>
            </div>
            <div class="modal-footer"><button class="btn btn-primary">Grant plan</button></div>
        </form>
    </div>
</div>
<?php include __DIR__ . '/../footer.php'; ?>
