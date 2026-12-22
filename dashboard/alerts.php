<?php
/* Pro: e-mail alerts, the daily summary and auto-pause when a project reaches its target. */
require __DIR__ . '/db.php';
require_login();

$uid = current_user_id();
$self = app_url('alerts');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && is_pro()) {
    $email = input($_POST, 'alert_email', 190);
    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        flash('error', 'Enter a valid alert e-mail, or leave it empty to use your login e-mail.');
        safe_redirect($self);
    }
    $vals = ['alert_email' => $email, 'vendor_term_pct' => max(10, min(100, (int) ($_POST['vendor_term_pct'] ?? 70)))];
    foreach (['alert_80', 'alert_target', 'auto_pause', 'alert_vendor', 'daily_summary'] as $k) {
        $vals[$k] = !empty($_POST[$k]) ? '1' : '0';
    }
    acct_pref_save($uid, $vals);
    log_activity('alerts_saved', implode(', ', array_keys(array_filter($vals, function ($v) { return $v === '1'; }))));
    if (!empty($_POST['send_test'])) {
        $ok = alert_mail($uid, 'Test alert from ' . setting('site_name'), '<h2 style="margin:0 0 8px">Alerts work ✅</h2><p>This is how your project and vendor alerts will look.</p>');
        flash($ok ? 'success' : 'error', $ok ? 'Saved. A test alert is on its way.' : 'Saved, but the test mail could not be sent. Please tell support.');
    } else {
        flash('success', 'Alert settings saved.');
    }
    safe_redirect($self);
}

include __DIR__ . '/header.php';
$acc = current_account();

/** One switch row. */
function al_switch($key, $title, $help, $uid, $extra = '')
{
    $on = acct_pref($uid, $key) === '1';
    echo '<div class="pb-al-row"><div class="pb-al-text"><b>' . e($title) . '</b><small>' . $help . '</small>' . $extra . '</div>'
        . '<div class="form-check form-switch form-switch-lg m-0"><input class="form-check-input" type="checkbox" role="switch" name="' . e($key) . '" value="1" id="al_' . e($key) . '"' . ($on ? ' checked' : '') . ' aria-label="' . e($title) . '"></div></div>';
}
?>
<div class="page-content">
    <div class="container-fluid">
        <?php ui_title('Alerts & automation', 'Let the dashboard watch your projects and vendors, and tell you when something needs you.'); ?>
        <?php if (pro_gate('alerts')):
            $recent = db_rows('SELECT akey, sent_at FROM alert_log WHERE user_id = ? ORDER BY sent_at DESC LIMIT 12', 'i', [$uid]);
            $pnames = [];
            foreach (db_rows('SELECT pid, pname FROM project WHERE login_id = ?', 'i', [$uid]) as $p) { $pnames[$p['pid']] = $p['pname']; }
        ?>
        <form method="post" class="row">
            <div class="col-xl-8">
                <div class="card">
                    <div class="card-header"><h5 class="card-title mb-0"><i class="ri-folder-chart-line text-primary"></i> Projects</h5></div>
                    <div class="card-body pb-al-list">
                        <?php al_switch('auto_pause', 'Auto-pause at target', 'When completes reach the project target, the project is paused and new respondents go back to vendors as quota full. No over-quota completes you cannot bill.', $uid); ?>
                        <?php al_switch('alert_80', '80% reached', 'Mail when a project has 80% of its target, so you can slow vendors down or ask the client for more quota.', $uid); ?>
                        <?php al_switch('alert_target', 'Target reached', 'Mail when a project reaches its target.', $uid); ?>
                    </div>
                </div>
                <div class="card">
                    <div class="card-header"><h5 class="card-title mb-0"><i class="ri-store-2-line text-primary"></i> Vendors</h5></div>
                    <div class="card-body pb-al-list">
                        <?php al_switch('alert_vendor', 'Bad vendor traffic', 'Mail (once a day per vendor) when a vendor\'s terminates and security terminates in the last 24 hours go above your level. Needs at least 20 finished respondents.', $uid,
                            '<div class="d-flex align-items-center gap-2 mt-2"><label class="small text-muted m-0" for="al_pct">Alert level</label><input type="number" min="10" max="100" class="form-control form-control-sm" style="width:84px" id="al_pct" name="vendor_term_pct" value="' . (int) acct_pref($uid, 'vendor_term_pct') . '"><span class="small text-muted">% terminates</span></div>'); ?>
                    </div>
                </div>
                <div class="card">
                    <div class="card-header"><h5 class="card-title mb-0"><i class="ri-mail-line text-primary"></i> Daily summary &amp; where alerts go</h5></div>
                    <div class="card-body pb-al-list">
                        <?php al_switch('daily_summary', 'Daily summary', 'One mail every evening (after 7 pm your time) with today\'s leads, completes, terminates and top projects.', $uid); ?>
                        <div class="pt-3">
                            <label class="form-label" for="al_email">Send alerts to</label>
                            <input type="email" class="form-control" id="al_email" name="alert_email" maxlength="190" value="<?= e(acct_pref($uid, 'alert_email')) ?>" placeholder="<?= e($acc['email'] ?? '') ?>">
                            <div class="form-text">Empty = your login e-mail (<?= e($acc['email'] ?? '') ?>).</div>
                        </div>
                    </div>
                </div>
                <div class="d-flex flex-wrap gap-2 mb-4">
                    <button type="submit" class="btn btn-primary"><i class="ri-save-3-line"></i> Save</button>
                    <button type="submit" name="send_test" value="1" class="btn btn-soft-primary"><i class="ri-send-plane-line"></i> Save and send a test alert</button>
                </div>
            </div>
            <div class="col-xl-4">
                <div class="card">
                    <div class="card-header"><h5 class="card-title mb-0">Recently sent</h5></div>
                    <div class="card-body">
                        <?php if (!$recent): ?><p class="text-muted small mb-0">No alerts yet. They show up here once they go out.</p><?php endif; ?>
                        <?php foreach ($recent as $a):
                            $parts = explode(':', $a['akey']);
                            $label = ['p80' => '80% reached', 'p100' => 'Target reached', 'vterm' => 'Vendor alert', 'daily' => 'Daily summary'][$parts[0]] ?? $parts[0];
                            $what = $parts[0] === 'p80' || $parts[0] === 'p100' ? ($pnames[$parts[1] ?? ''] ?? ($parts[1] ?? '')) : ($parts[0] === 'daily' ? ($parts[1] ?? '') : ($parts[1] ?? '')); ?>
                            <div class="d-flex gap-2 mb-3"><i class="ri-notification-3-line text-primary"></i><div class="small"><b><?= e($label) ?></b><div class="text-muted"><?= e($what) ?> · <?= e(time_ago((int) $a['sent_at'])) ?></div></div></div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <div class="pb-set-box small"><i class="ri-whatsapp-line text-success"></i> WhatsApp alerts need a WhatsApp Business API provider. Until one is connected, alerts come by e-mail. Turn on e-mail notifications on your phone to see them right away.</div>
            </div>
        </form>
        <?php endif; ?>
    </div>
</div>
<?php include __DIR__ . '/footer.php'; ?>
