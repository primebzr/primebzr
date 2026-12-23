<?php
/* Super Admin: invoices for anything sold, to anyone (a dashboard customer, a license buyer or any other person). */
require __DIR__ . '/../db.php';
require_admin();
$self = main_url() . '/dashboard/superadmin/invoices';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $act = input($_POST, 'action', 20);
    $id = (int) ($_POST['id'] ?? 0);
    if ($act === 'create') {
        $items = [];
        foreach ((array) ($_POST['desc'] ?? []) as $i => $desc) {
            $items[] = [(string) $desc, (float) ($_POST['qty'][$i] ?? 1), (float) ($_POST['rate'][$i] ?? 0)];
        }
        $who = (string) ($_POST['who'] ?? '');
        $userId = preg_match('/^u:(\d+)$/', $who, $mm) ? (int) $mm[1] : 0;
        $licId = preg_match('/^l:(\d+)$/', $who, $mm) ? (int) $mm[1] : 0;
        $name = trim(input($_POST, 'bill_name', 150));
        $email = trim(input($_POST, 'bill_email', 190));
        $date = strtotime((string) ($_POST['invoice_date'] ?? '')) ?: time();
        $hasItem = false;
        foreach ($items as $it) {
            if (trim($it[0]) !== '' && $it[1] > 0 && $it[2] > 0) {
                $hasItem = true;
            }
        }
        if ($name === '' || !$hasItem) {
            flash('error', 'Please enter the customer name and at least one item with its price.');
            safe_redirect($self);
        }
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            flash('error', 'The e-mail is not valid.');
            safe_redirect($self);
        }
        $inv = pb_invoice_create([
            'license_id' => $licId, 'user_id' => $userId, 'items' => $items, 'date' => $date,
            'bill_name' => $name, 'bill_email' => $email, 'bill_phone' => input($_POST, 'bill_phone', 40),
            'bill_address' => mb_substr((string) ($_POST['bill_address'] ?? ''), 0, 400), 'bill_gstin' => input($_POST, 'bill_gstin', 20),
            'paid_via' => input($_POST, 'paid_via', 40), 'ref' => input($_POST, 'ref', 80), 'note' => input($_POST, 'note', 300),
            'status' => ($_POST['status'] ?? '') === 'unpaid' ? 'unpaid' : 'paid',
        ]);
        log_activity('invoice_made', $inv['number'] . ' ' . $name);
        $note = '';
        if (!empty($_POST['mail']) && $inv['bill_email'] !== '') {
            $note = pb_invoice_mail($inv) ? ' Mailed to ' . $inv['bill_email'] . '.' : ' The mail could not be sent (see Customer mails).';
        }
        flash('success', 'Invoice ' . $inv['number'] . ' made.' . $note);
        safe_redirect($self . '?open=' . (int) $inv['id']);
    }
    // Plan payments: their invoice is made on first use, then mailed or opened.
    if ($act === 'pay_mail' || $act === 'pay_view') {
        $inv = pb_payment_invoice($id);
        if (!$inv) {
            flash('error', 'This payment is not approved yet.');
            safe_redirect($self . '#plan-payments');
        }
        if ($act === 'pay_view') {
            safe_redirect(pb_store_invoice_url($inv));
        }
        $ok = pb_invoice_mail($inv);
        flash($ok ? 'success' : 'error', 'Invoice ' . $inv['number'] . ($ok ? ' mailed to ' . $inv['bill_email'] . '.' : (filter_var($inv['bill_email'], FILTER_VALIDATE_EMAIL) ? ' could not be mailed (see Customer mails).' : ': no valid e-mail.')));
        safe_redirect($self . '#plan-payments');
    }
    if ($act === 'pay_mail_all') {
        @set_time_limit(300);
        $sent = 0;
        $failed = 0;
        foreach (db_rows('SELECT p.id FROM payments p LEFT JOIN store_invoices i ON i.payment_id = p.id WHERE p.status = 1 AND (i.id IS NULL OR i.mailed_at = 0) ORDER BY p.id DESC LIMIT 30') as $row) {
            $inv = pb_payment_invoice((int) $row['id']);
            if ($inv && pb_invoice_mail($inv)) {
                $sent++;
            } else {
                $failed++;
            }
        }
        log_activity('invoice_mailed', $sent . ' plan payment invoices');
        flash($failed && !$sent ? 'error' : 'success', $sent . ' invoice' . ($sent === 1 ? '' : 's') . ' mailed.' . ($failed ? ' ' . $failed . ' could not be sent (see Customer mails).' : '') . ' Up to 30 go per click.');
        safe_redirect($self . '#plan-payments');
    }
    $inv = $id > 0 ? db_rows('SELECT * FROM store_invoices WHERE id = ?', 'i', [$id]) : [];
    if (!$inv) {
        safe_redirect($self);
    }
    $inv = $inv[0];
    if ($act === 'mail') {
        $ok = pb_invoice_mail($inv);
        flash($ok ? 'success' : 'error', $ok ? 'Invoice ' . $inv['number'] . ' mailed to ' . $inv['bill_email'] . '.' : (filter_var($inv['bill_email'], FILTER_VALIDATE_EMAIL) ? 'Invoice ' . $inv['number'] . ' could not be mailed (see Customer mails).' : 'This invoice has no e-mail address.'));
    } elseif ($act === 'paid' || $act === 'unpaid') {
        db_exec('UPDATE store_invoices SET status = ? WHERE id = ?', 'si', [$act, $id]);
        flash('success', 'Invoice ' . $inv['number'] . ' marked ' . $act . '.');
    } elseif ($act === 'delete') {
        db_exec('DELETE FROM store_invoices WHERE id = ?', 'i', [$id]);
        log_activity('invoice_deleted', $inv['number']);
        flash('success', 'Invoice ' . $inv['number'] . ' deleted.');
    }
    safe_redirect($self);
}

// Customers to pick from: dashboard customers and license buyers.
$users = db_rows('SELECT id, name, email, phone, company FROM loginadmin WHERE role <> 1 ORDER BY name LIMIT 3000');
$lics = db_rows('SELECT id, buyer_name, buyer_email, buyer_phone, lic_key, partner FROM licenses ORDER BY buyer_name LIMIT 3000');
$pre = isset($_GET['l']) ? 'l:' . (int) $_GET['l'] : (isset($_GET['u']) ? 'u:' . (int) $_GET['u'] : '');
$preItem = '';
if (strpos($pre, 'l:') === 0) {
    foreach ($lics as $l) {
        if ('l:' . $l['id'] === $pre) {
            $preItem = 'Dashboard license (white-label)' . ((int) $l['partner'] ? ' with partner panel' : '');
        }
    }
}

$st = list_state();
$where = '1';
$types = '';
$params = [];
if ($st['q'] !== '') {
    $where = '(number LIKE ? OR bill_name LIKE ? OR bill_email LIKE ? OR item LIKE ?)';
    $like = '%' . $st['q'] . '%';
    $types = 'ssss';
    $params = [$like, $like, $like, $like];
}
$total = (int) db_value("SELECT COUNT(*) FROM store_invoices WHERE $where", $types, $params);
$rows = db_rows("SELECT i.*, l.buyer_name FROM store_invoices i LEFT JOIN licenses l ON l.id = i.license_id WHERE $where ORDER BY i.id DESC LIMIT ? OFFSET ?", $types . 'ii', array_merge($params, [$st['per'], $st['offset']]));
$sum = db_rows("SELECT status, SUM(amount) s, COUNT(*) c FROM store_invoices GROUP BY status");
$sums = ['paid' => [0, 0], 'unpaid' => [0, 0]];
foreach ($sum as $s) {
    $sums[$s['status'] === 'unpaid' ? 'unpaid' : 'paid'] = [(int) $s['s'], (int) $s['c']];
}
$open = (int) ($_GET['open'] ?? 0);
// Approved plan payments (new plans and renewals), each with its ready invoice.
$pAll = !empty($_GET['pall']);
$payTotal = (int) db_value('SELECT COUNT(*) FROM payments WHERE status = 1');
$payNotMailed = (int) db_value('SELECT COUNT(*) FROM payments p LEFT JOIN store_invoices i ON i.payment_id = p.id WHERE p.status = 1 AND (i.id IS NULL OR i.mailed_at = 0)');
$pays = db_rows('SELECT p.id, p.email, p.plan, p.amount, p.currency, p.payment_id, p.timestamp, p.created_at, u.name, i.id inv_id, i.number, i.token, i.mailed_at,
        (SELECT COUNT(*) FROM payments p2 WHERE p2.email = p.email AND p2.status = 1 AND p2.id < p.id) earlier
    FROM payments p LEFT JOIN loginadmin u ON u.email = p.email LEFT JOIN store_invoices i ON i.payment_id = p.id
    WHERE p.status = 1 ORDER BY p.id DESC LIMIT ' . ($pAll ? 2000 : 30));
include __DIR__ . '/../header.php';
?>
<div class="page-content">
    <div class="container-fluid">
        <?php ui_title('Invoices', 'Make an invoice for anything a customer bought: a plan, a dashboard, a plugin, setup work or anything else. Print it, save it as PDF or mail it.'); ?>
        <div class="row g-3">
            <div class="col-xl-5">
                <div class="card"><div class="card-body">
                    <h5 class="fs-15 mb-3"><i class="ri-bill-line text-primary"></i> New invoice</h5>
                    <form method="post" id="invForm">
                        <input type="hidden" name="action" value="create">
                        <div class="mb-2"><label class="form-label">Customer</label>
                            <select name="who" id="invWho" class="form-select" data-search>
                                <option value="">Someone else (type below)</option>
                                <?php if ($users): ?><optgroup label="Dashboard customers"><?php foreach ($users as $u): ?>
                                    <option value="u:<?= (int) $u['id'] ?>" data-name="<?= e($u['name']) ?>" data-email="<?= e($u['email']) ?>" data-phone="<?= e((string) $u['phone']) ?>" data-company="<?= e((string) $u['company']) ?>"<?= $pre === 'u:' . $u['id'] ? ' selected' : '' ?>><?= e($u['name'] . ' · ' . $u['email']) ?></option>
                                <?php endforeach; ?></optgroup><?php endif; ?>
                                <?php if ($lics): ?><optgroup label="Dashboard buyers (licenses)"><?php foreach ($lics as $l): ?>
                                    <option value="l:<?= (int) $l['id'] ?>" data-name="<?= e($l['buyer_name']) ?>" data-email="<?= e($l['buyer_email']) ?>" data-phone="<?= e($l['buyer_phone']) ?>"<?= $pre === 'l:' . $l['id'] ? ' selected' : '' ?>><?= e($l['buyer_name'] . ' · ' . $l['lic_key']) ?></option>
                                <?php endforeach; ?></optgroup><?php endif; ?>
                            </select>
                        </div>
                        <div class="row g-2 mb-2">
                            <div class="col-md-6"><input type="text" name="bill_name" id="bName" class="form-control" maxlength="150" placeholder="Name or company" required></div>
                            <div class="col-md-6"><input type="email" name="bill_email" id="bEmail" class="form-control" maxlength="190" placeholder="E-mail (optional)"></div>
                            <div class="col-md-6"><input type="text" name="bill_phone" id="bPhone" class="form-control" maxlength="40" placeholder="Phone (optional)"></div>
                            <div class="col-md-6"><input type="text" name="bill_gstin" class="form-control" maxlength="20" placeholder="Customer GSTIN (optional)"></div>
                            <div class="col-12"><textarea name="bill_address" id="bAddr" class="form-control" rows="2" maxlength="400" placeholder="Customer address (optional)"></textarea></div>
                        </div>
                        <label class="form-label mb-1">Items <span class="text-muted small">(price includes GST)</span></label>
                        <div id="invItems">
                            <div class="row g-1 mb-1 inv-row">
                                <div class="col-12 col-md-6"><input type="text" name="desc[]" class="form-control form-control-sm" maxlength="200" placeholder="What was sold" value="<?= e($preItem) ?>"></div>
                                <div class="col-3 col-md-2"><input type="number" name="qty[]" class="form-control form-control-sm" min="0.01" step="0.01" value="1" title="Qty"></div>
                                <div class="col-7 col-md-3"><input type="number" name="rate[]" class="form-control form-control-sm" min="0" step="0.01" placeholder="₹ price"></div>
                                <div class="col-2 col-md-1"><button type="button" class="btn btn-sm btn-light w-100 inv-del" title="Remove">×</button></div>
                            </div>
                        </div>
                        <div class="d-flex justify-content-between align-items-center mb-3"><button type="button" class="btn btn-sm btn-soft-primary" id="invAdd"><i class="ri-add-line"></i> Add item</button><b>Total: ₹<span id="invTotal">0</span></b></div>
                        <div class="row g-2 mb-2">
                            <div class="col-6"><label class="form-label small mb-1">Invoice date</label><input type="date" name="invoice_date" class="form-control" value="<?= e(date('Y-m-d')) ?>"></div>
                            <div class="col-6"><label class="form-label small mb-1">Status</label><select name="status" class="form-select"><option value="paid">Paid</option><option value="unpaid">Not paid yet</option></select></div>
                            <div class="col-6"><select name="paid_via" class="form-select"><option>UPI</option><option>Bank transfer</option><option>Cash</option><option>Razorpay</option><option>Cheque</option><option>Card</option></select></div>
                            <div class="col-6"><input type="text" name="ref" class="form-control" maxlength="80" placeholder="Payment ref (optional)"></div>
                            <div class="col-12"><input type="text" name="note" class="form-control" maxlength="300" placeholder="Note on the invoice (optional)"></div>
                        </div>
                        <div class="d-flex align-items-center gap-3"><label class="small"><input type="checkbox" name="mail" value="1" checked> Mail it to the customer</label><button class="btn btn-primary ms-auto"><i class="ri-bill-line"></i> Make invoice</button></div>
                    </form>
                    <hr>
                    <p class="small text-muted mb-0">Your company name, address, GSTIN and GST % come from <a href="<?= e(main_url()) ?>/dashboard/superadmin/plugins">Plugins &amp; updates › Invoice details</a>. Plugin payments make their invoice by themselves; plan payments have theirs ready below.</p>
                </div></div>
            </div>
            <div class="col-xl-7">
                <div class="row g-2 mb-2">
                    <div class="col-6"><div class="card mb-0"><div class="card-body py-2"><div class="small text-muted">Paid · <?= $sums['paid'][1] ?></div><div class="fs-5 fw-semibold text-success"><?= e(fmt_money($sums['paid'][0], 'INR')) ?></div></div></div></div>
                    <div class="col-6"><div class="card mb-0"><div class="card-body py-2"><div class="small text-muted">Not paid yet · <?= $sums['unpaid'][1] ?></div><div class="fs-5 fw-semibold text-danger"><?= e(fmt_money($sums['unpaid'][0], 'INR')) ?></div></div></div></div>
                </div>
                <div class="card"><div class="card-body">
                    <?php list_toolbar($st, ['placeholder' => 'Number, customer, e-mail or item', 'short' => 'Number, customer', 'dates' => false]); ?>
                    <?php if (!$rows): ?><div class="p-4 text-center text-muted"><i class="ri-bill-line fs-1 d-block mb-2"></i>No invoices yet.</div><?php endif; ?>
                    <?php foreach ($rows as $r):
                        $who = $r['bill_name'] !== '' ? $r['bill_name'] : (string) $r['buyer_name']; ?>
                        <div class="border rounded p-2 mb-2 d-flex flex-wrap gap-2 align-items-center<?= $open === (int) $r['id'] ? ' border-primary' : '' ?>">
                            <div class="flex-grow-1" style="min-width:0">
                                <a class="fw-semibold" href="<?= e(pb_store_invoice_url($r)) ?>" target="_blank" rel="noopener" data-no-pjax><?= e($r['number']) ?></a>
                                <?= $r['status'] === 'unpaid' ? '<span class="badge bg-danger-subtle text-danger">Not paid</span>' : '<span class="badge bg-success-subtle text-success">Paid</span>' ?>
                                <span class="text-muted small">· <?= e(fmt_date((int) ($r['invoice_date'] ?: $r['created_at']))) ?></span>
                                <div class="small text-truncate"><b><?= e($who) ?></b> <span class="text-muted">· <?= e($r['item']) ?></span></div>
                            </div>
                            <div class="fw-semibold text-nowrap"><?= e(fmt_money((int) $r['amount'], (string) ($r['currency'] ?? '') ?: 'INR')) ?></div>
                            <form method="post" class="d-flex gap-1">
                                <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                                <a class="btn btn-sm btn-soft-secondary" href="<?= e(pb_store_invoice_url($r)) ?>" target="_blank" rel="noopener" data-no-pjax title="View / print"><i class="ri-printer-line"></i></a>
                                <?php if (filter_var($r['bill_email'] ?: '', FILTER_VALIDATE_EMAIL)): ?><button class="btn btn-sm btn-soft-primary" name="action" value="mail" title="Mail again"><i class="ri-mail-send-line"></i></button><?php endif; ?>
                                <?php if ($r['status'] === 'unpaid'): ?><button class="btn btn-sm btn-soft-success" name="action" value="paid" title="Mark paid"><i class="ri-check-line"></i></button>
                                <?php else: ?><button class="btn btn-sm btn-soft-warning" name="action" value="unpaid" title="Mark not paid"><i class="ri-time-line"></i></button><?php endif; ?>
                                <button class="btn btn-sm btn-soft-danger" name="action" value="delete" title="Delete" onclick="return confirm('Delete invoice <?= e($r['number']) ?>?');"><i class="ri-delete-bin-line"></i></button>
                            </form>
                        </div>
                    <?php endforeach; ?>
                    <?php list_pager($st, $total); ?>
                </div></div>
            </div>
        </div>
        <div class="card mt-3" id="plan-payments"><div class="card-body">
            <div class="d-flex flex-wrap gap-2 align-items-center mb-3">
                <div class="flex-grow-1">
                    <h5 class="fs-15 mb-0"><i class="ri-vip-crown-line text-warning"></i> Plan payments</h5>
                    <div class="small text-muted">Everyone who bought or renewed a plan. The invoice is ready: one click mails it to the customer.</div>
                </div>
                <?php if ($payNotMailed): ?><form method="post"><button class="btn btn-primary btn-sm" name="action" value="pay_mail_all" onclick="return confirm('Mail the invoice to <?= min(30, $payNotMailed) ?> customer<?= $payNotMailed === 1 ? '' : 's' ?> who did not get one yet?');"><i class="ri-mail-send-line"></i> Mail all not sent (<?= $payNotMailed ?>)</button></form><?php endif; ?>
            </div>
            <?php if (!$pays): ?><div class="p-3 text-center text-muted small">No approved plan payments yet. They show here as soon as a payment is approved.</div><?php endif; ?>
            <?php foreach ($pays as $py):
                $ts = (int) $py['timestamp'];
                $pname = (plan_names()[$py['plan']] ?? ucfirst((string) $py['plan'])); ?>
                <div class="border rounded p-2 mb-2 d-flex flex-wrap gap-2 align-items-center">
                    <div class="flex-grow-1" style="min-width:0">
                        <b><?= e($py['name'] ?: $py['email']) ?></b>
                        <span class="badge bg-primary-subtle text-primary"><?= e($pname) ?></span>
                        <?= (int) $py['earlier'] ? '<span class="badge bg-info-subtle text-info">Renewal</span>' : '<span class="badge bg-light text-muted">New</span>' ?>
                        <div class="small text-muted text-truncate"><?= e($py['email']) ?> · <?= e($ts ? fmt_date($ts) : (string) $py['created_at']) ?> · <?= e((string) $py['payment_id']) ?></div>
                    </div>
                    <div class="fw-semibold text-nowrap"><?= e(fmt_money((int) $py['amount'], (string) $py['currency'] ?: 'INR')) ?></div>
                    <div class="small text-nowrap"><?php if ($py['inv_id']): ?><?= e($py['number']) ?> · <?= (int) $py['mailed_at'] ? '<span class="text-success"><i class="ri-check-line"></i> mailed ' . e(time_ago((int) $py['mailed_at'])) . '</span>' : '<span class="text-muted">not mailed</span>' ?><?php else: ?><span class="text-muted">not mailed</span><?php endif; ?></div>
                    <form method="post" class="d-flex gap-1">
                        <input type="hidden" name="id" value="<?= (int) $py['id'] ?>">
                        <button class="btn btn-sm btn-soft-secondary" name="action" value="pay_view" formtarget="_blank" title="View / print"><i class="ri-printer-line"></i></button>
                        <button class="btn btn-sm <?= (int) $py['mailed_at'] ? 'btn-soft-primary' : 'btn-primary' ?>" name="action" value="pay_mail"><i class="ri-mail-send-line"></i> <?= (int) $py['mailed_at'] ? 'Mail again' : 'Mail invoice' ?></button>
                    </form>
                </div>
            <?php endforeach; ?>
            <?php if (!$pAll && $payTotal > count($pays)): ?><a class="small" href="?pall=1#plan-payments">Show all <?= $payTotal ?> payments</a><?php endif; ?>
        </div></div>
    </div>
</div>
<script>
(function () {
    var box = document.getElementById('invItems'), tot = document.getElementById('invTotal'), who = document.getElementById('invWho');
    if (!box) { return; }
    function sum() {
        var t = 0;
        box.querySelectorAll('.inv-row').forEach(function (r) {
            t += (parseFloat(r.querySelector('[name="qty[]"]').value) || 0) * (parseFloat(r.querySelector('[name="rate[]"]').value) || 0);
        });
        tot.textContent = t.toLocaleString('en-IN', {maximumFractionDigits: 2});
    }
    document.getElementById('invAdd').addEventListener('click', function () {
        var r = box.querySelector('.inv-row').cloneNode(true);
        r.querySelectorAll('input').forEach(function (i) { i.value = i.name === 'qty[]' ? '1' : ''; });
        box.appendChild(r);
        r.querySelector('input').focus();
    });
    box.addEventListener('click', function (ev) {
        var b = ev.target.closest('.inv-del');
        if (!b) { return; }
        var rows = box.querySelectorAll('.inv-row');
        if (rows.length > 1) { b.closest('.inv-row').remove(); } else { rows[0].querySelectorAll('input').forEach(function (i) { i.value = i.name === 'qty[]' ? '1' : ''; }); }
        sum();
    });
    box.addEventListener('input', sum);
    function fill() {
        var o = who.options[who.selectedIndex];
        if (!o || !o.value) { return; }
        document.getElementById('bName').value = o.getAttribute('data-name') || '';
        document.getElementById('bAddr').value = o.getAttribute('data-company') || '';
        document.getElementById('bEmail').value = o.getAttribute('data-email') || '';
        document.getElementById('bPhone').value = o.getAttribute('data-phone') || '';
    }
    who.addEventListener('change', fill);
    fill();
    sum();
})();
</script>
<?php include __DIR__ . '/../footer.php'; ?>
