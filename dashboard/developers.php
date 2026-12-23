<?php
/* Pro: API key, webhook settings, test delivery and the API reference. */
require __DIR__ . '/db.php';
require_login();

$uid = current_user_id();
$self = app_url('developers');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && is_pro()) {
    if (is_impersonating() && (isset($_POST['new_key']) || isset($_POST['revoke_key']))) {
        flash('error', 'Only the account owner can create or revoke API keys.');
        safe_redirect($self);
    }
    if (isset($_POST['new_key'])) {
        $key = 'pb_live_' . bin2hex(random_bytes(20));
        db_exec('UPDATE loginadmin SET api_key_hash = ?, api_key_hint = ? WHERE id = ?', 'ssi', [hash('sha256', $key), substr($key, -4), $uid]);
        $_SESSION['pb_new_api_key'] = $key;
        log_activity('api_key_created', '…' . substr($key, -4));
        security_alert('api_key:' . $uid, 'A new API key was created', ['Account' => (string) (current_account()['email'] ?? '')], $uid);
        safe_redirect($self . '#api');
    }
    if (isset($_POST['revoke_key'])) {
        db_exec("UPDATE loginadmin SET api_key_hash = '', api_key_hint = '' WHERE id = ?", 'i', [$uid]);
        log_activity('api_key_revoked');
        flash('success', 'API key revoked. Apps using it stop working right away.');
        safe_redirect($self . '#api');
    }
    if (isset($_POST['save_webhook']) || isset($_POST['test_webhook'])) {
        $url = trim((string) ($_POST['webhook_url'] ?? ''));
        if ($url !== '' && (!filter_var($url, FILTER_VALIDATE_URL) || !preg_match('#^https://#i', $url) || strlen($url) > 500)) {
            flash('error', 'The webhook URL must be a full https:// address.');
            safe_redirect($self . '#webhooks');
        }
        $host = $url !== '' ? strtolower((string) parse_url($url, PHP_URL_HOST)) : '';
        if ($host !== '' && (in_array($host, ['localhost', '127.0.0.1', '::1'], true) || preg_match('/^(10\.|192\.168\.|172\.(1[6-9]|2\d|3[01])\.|169\.254\.)/', $host))) {
            flash('error', 'The webhook URL must be on the public internet.');
            safe_redirect($self . '#webhooks');
        }
        $secret = acct_pref($uid, 'webhook_secret');
        if ($secret === '' || !empty($_POST['new_secret'])) {
            $secret = 'whsec_' . bin2hex(random_bytes(16));
        }
        acct_pref_save($uid, ['webhook_url' => $url, 'webhook_secret' => $secret,
            'webhook_created' => !empty($_POST['webhook_created']) ? '1' : '0', 'webhook_result' => !empty($_POST['webhook_result']) ? '1' : '0']);
        log_activity('webhook_saved', $url !== '' ? $host : 'off');
        if (isset($_POST['test_webhook']) && $url !== '') {
            $payload = json_encode(['event' => 'test', 'sent_at' => gmdate('c'), 'data' => ['message' => 'Webhook test from ' . setting('site_name')]], JSON_UNESCAPED_SLASHES);
            list($code, $err) = webhook_post($url, $secret, $payload);
            $now = time();
            db_exec('INSERT INTO webhook_queue (user_id, event, url, payload, status, attempts, next_at, last_code, last_error, created_at) VALUES (?, \'test\', ?, ?, ?, 1, 0, ?, ?, ?)',
                'isssisi', [$uid, $url, $payload, $code >= 200 && $code < 300 ? 'sent' : 'failed', $code, substr($err !== '' ? $err : 'HTTP ' . $code, 0, 255), $now]);
            flash($code >= 200 && $code < 300 ? 'success' : 'error', $code >= 200 && $code < 300 ? 'Saved. Test webhook delivered (HTTP ' . $code . ').' : 'Saved, but the test failed: ' . ($err !== '' ? $err : 'HTTP ' . $code) . '.');
        } else {
            flash('success', $url !== '' ? 'Webhook saved.' : 'Webhooks switched off.');
        }
        safe_redirect($self . '#webhooks');
    }
}

include __DIR__ . '/header.php';
$acc = current_account();
$newKey = (string) ($_SESSION['pb_new_api_key'] ?? '');
unset($_SESSION['pb_new_api_key']);
$apiBase = main_url() . '/api/v1/';
?>
<div class="page-content">
    <div class="container-fluid">
        <?php ui_title('API & webhooks', 'Connect ' . setting('site_name') . ' to your own tools: pull projects and leads, and get every result the moment it happens.'); ?>
        <?php if (pro_gate('api')):
            $hint = (string) db_value('SELECT api_key_hint FROM loginadmin WHERE id = ?', 'i', [$uid]);
            $deliveries = db_rows('SELECT event, status, attempts, last_code, last_error, created_at FROM webhook_queue WHERE user_id = ? ORDER BY id DESC LIMIT 15', 'i', [$uid]);
        ?>
        <div class="row">
            <div class="col-xl-6">
                <div class="card" id="api">
                    <div class="card-header"><h5 class="card-title mb-0"><i class="ri-key-2-line text-primary"></i> API key</h5></div>
                    <div class="card-body">
                        <?php if ($newKey !== ''): ?>
                            <div class="alert alert-success"><b>Your new API key.</b> Copy it now - it is shown only once.
                                <div class="pb-cl-link mt-2"><input class="form-control form-control-sm font-monospace" value="<?= e($newKey) ?>" readonly onclick="this.select()" aria-label="API key"><button type="button" class="btn btn-sm btn-success" onclick="var i=this.previousElementSibling;i.select();(navigator.clipboard?navigator.clipboard.writeText(i.value):Promise.reject()).catch(function(){document.execCommand('copy')});this.textContent='Copied'">Copy</button></div></div>
                        <?php endif; ?>
                        <?php if ($hint !== ''): ?>
                            <p class="mb-3">Active key: <code>pb_live_…<?= e($hint) ?></code></p>
                            <div class="d-flex flex-wrap gap-2">
                                <form method="post" class="m-0" onsubmit="return confirm('Make a new key? The current key stops working.')"><button type="submit" name="new_key" value="1" class="btn btn-soft-primary"><i class="ri-refresh-line"></i> Replace key</button></form>
                                <form method="post" class="m-0" onsubmit="return confirm('Revoke the key? Apps using it stop working.')"><button type="submit" name="revoke_key" value="1" class="btn btn-soft-danger"><i class="ri-close-circle-line"></i> Revoke</button></form>
                            </div>
                        <?php else: ?>
                            <p class="text-muted">No key yet. A key gives read-only access to your projects, vendors and leads.</p>
                            <form method="post" class="m-0"><button type="submit" name="new_key" value="1" class="btn btn-primary"><i class="ri-key-line"></i> Create API key</button></form>
                        <?php endif; ?>
                        <p class="small text-muted mt-3 mb-0"><i class="ri-lock-line"></i> Keep the key secret, like a password. 120 requests a minute.</p>
                    </div>
                </div>

                <div class="card" id="webhooks">
                    <div class="card-header"><h5 class="card-title mb-0"><i class="ri-flashlight-line text-primary"></i> Webhooks</h5></div>
                    <div class="card-body">
                        <form method="post" class="row g-3">
                            <div class="col-12"><label class="form-label" for="wh_url">Send events to (https URL)</label>
                                <input type="url" class="form-control" id="wh_url" name="webhook_url" maxlength="500" value="<?= e(acct_pref($uid, 'webhook_url')) ?>" placeholder="https://your-app.com/webhook">
                                <div class="form-text">Empty = webhooks off. We POST JSON and retry up to 5 times if your server does not answer 2xx.</div></div>
                            <div class="col-12 d-flex flex-wrap gap-3">
                                <label class="form-check m-0"><input type="checkbox" class="form-check-input" name="webhook_created" value="1" <?= acct_pref($uid, 'webhook_created') === '1' ? 'checked' : '' ?>> <code>lead.created</code> <span class="small text-muted">respondent started</span></label>
                                <label class="form-check m-0"><input type="checkbox" class="form-check-input" name="webhook_result" value="1" <?= acct_pref($uid, 'webhook_result') === '1' ? 'checked' : '' ?>> <code>lead.result</code> <span class="small text-muted">complete / terminate / quota full / security</span></label>
                            </div>
                            <?php if (acct_pref($uid, 'webhook_secret') !== ''): ?>
                            <div class="col-12"><label class="form-label">Signing secret</label>
                                <div class="pb-cl-link"><input class="form-control form-control-sm font-monospace" value="<?= e(acct_pref($uid, 'webhook_secret')) ?>" readonly onclick="this.select()" aria-label="Signing secret"><label class="form-check m-0 small text-nowrap"><input type="checkbox" class="form-check-input" name="new_secret" value="1"> New secret</label></div>
                                <div class="form-text">Check <code><?= pb_licensed() ? 'X-Webhook-Signature' : 'X-PrimeBzr-Signature' ?>: sha256=HMAC_SHA256(body, secret)</code> to be sure a call came from us.</div></div>
                            <?php endif; ?>
                            <div class="col-12 d-flex flex-wrap gap-2">
                                <button type="submit" name="save_webhook" value="1" class="btn btn-primary">Save</button>
                                <button type="submit" name="test_webhook" value="1" class="btn btn-soft-primary"><i class="ri-send-plane-line"></i> Save and send a test</button>
                            </div>
                        </form>
                        <?php if ($deliveries): ?>
                            <h6 class="mt-4 mb-2">Recent deliveries</h6>
                            <div class="table-responsive"><table class="table table-sm align-middle mb-0 pb-table">
                                <thead class="table-light"><tr><th>Event</th><th>Status</th><th>Tries</th><th>When</th></tr></thead><tbody>
                                <?php foreach ($deliveries as $d): $tone = $d['status'] === 'sent' ? 'success' : ($d['status'] === 'failed' ? 'danger' : 'warning'); ?>
                                    <tr><td><code><?= e($d['event']) ?></code></td><td><span class="badge bg-<?= $tone ?>-subtle text-<?= $tone ?>"><?= e(ucfirst($d['status'])) ?></span> <span class="small text-muted"><?= (int) $d['last_code'] ?: '' ?> <?= $d['status'] !== 'sent' ? e($d['last_error']) : '' ?></span></td><td><?= (int) $d['attempts'] ?></td><td class="small text-muted"><?= e(time_ago((int) $d['created_at'])) ?></td></tr>
                                <?php endforeach; ?>
                            </tbody></table></div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="col-xl-6">
                <div class="card">
                    <div class="card-header"><h5 class="card-title mb-0"><i class="ri-book-open-line text-primary"></i> API reference</h5></div>
                    <div class="card-body pb-api-doc">
                        <p class="small text-muted">Base URL <code><?= e($apiBase) ?></code> · send <code>Authorization: Bearer YOUR_KEY</code> · answers are JSON.</p>
                        <?php foreach ([
                            ['projects', 'Your projects with target, completes and survey links.', ''],
                            ['vendors', 'Your vendors.', ''],
                            ['leads', 'Leads (respondents) in a date range, 500 per page. from / to are required, at most 92 days apart.', '&from=' . date('Y-m-d', strtotime('-6 days')) . '&to=' . date('Y-m-d') . '&page=1'],
                            ['me', 'Your account and plan.', ''],
                        ] as $ep): ?>
                            <div class="pb-api-ep"><span class="badge bg-success">GET</span> <code>?r=<?= e($ep[0]) ?><?= e($ep[2]) ?></code><div class="small text-muted mt-1"><?= e($ep[1]) ?></div></div>
                        <?php endforeach; ?>
                        <h6 class="mt-3">Example</h6>
                        <pre class="pb-code"><code>curl -H "Authorization: Bearer pb_live_xxx" \
  "<?= e($apiBase) ?>?r=leads&amp;from=<?= date('Y-m-d', strtotime('-6 days')) ?>&amp;to=<?= date('Y-m-d') ?>"</code></pre>
                        <h6 class="mt-3">Webhook body</h6>
                        <pre class="pb-code"><code>{
  "event": "lead.result",
  "sent_at": "<?= gmdate('Y-m-d\TH:i:s\Z') ?>",
  "data": {
    "lead_id": 1024, "project_id": "1774118063",
    "project_name": "…", "country": "India",
    "vendor_id": "1774008948", "vendor_name": "…",
    "respondent_id": "abc123", "result": "complete",
    "started_at": "…", "finished_at": "…",
    "seconds_in_survey": 612
  }
}</code></pre>
                        <p class="small text-muted mb-0">Results: <code>in_progress</code>, <code>complete</code>, <code>terminate</code>, <code>quota_full</code>, <code>security_terminate</code>.</p>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>
<?php include __DIR__ . '/footer.php'; ?>
