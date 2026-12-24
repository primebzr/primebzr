<?php
/**
 * Two-step login page (dashboard and partner panel).
 * First time: set up the authenticator app, then save the backup codes.
 * After that: enter the 6-digit code from the app (or a backup code).
 */
if (!defined('PB_CORE_LOADED')) {
    http_response_code(403);
    exit;
}

$isPartnerPanel = APP_CONTEXT === 'partner';
$loginUrl = $isPartnerPanel ? base_url() . '/login' : base_url() . '/dashboard/login';

if (isset($_GET['cancel'])) {
    unset($_SESSION['pb_2fa'], $_SESSION['pb_2fa_secret'], $_SESSION['pb_2fa_codes']);
    safe_redirect($loginUrl);
}
$p = twofa_pending();
if (!$p) {
    flash('error', 'Your login took too long. Please log in again.');
    safe_redirect($loginUrl);
}

$kind = $p['kind'];
$key = $p['key'];
$role = (int) ($p['user']['role'] ?? 2);
$ownerId = (int) ($p['user']['id'] ?? 0);
$lockKey = '2fa:' . $kind . ':' . $key;
$isPost = ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
$error = '';

/* ---- Last step after setup: backup codes were shown, now log in ---- */
if (!empty($_SESSION['pb_2fa_codes']) && $isPost && isset($_POST['finish'])) {
    safe_redirect(twofa_finish());
}

/* ---- Check the code ---- */
if ($isPost && empty($_SESSION['pb_2fa_codes'])) {
    if (rate_limited($lockKey, 5, 900, false)) {
        security_alert('2fa-lockout:' . $kind . ':' . $key, 'Two-step login blocked after many wrong codes',
            ['Account' => twofa_label($p), 'Panel' => $p['panel']], $ownerId);
        unset($_SESSION['pb_2fa'], $_SESSION['pb_2fa_secret']);
        flash('error', 'Too many wrong codes. Please wait 15 minutes and log in again.');
        safe_redirect($loginUrl);
    }
    $code = input($_POST, 'code', 20);
    $trust = !empty($_POST['trust']);

    if ($p['enroll']) {
        $secret = (string) ($_SESSION['pb_2fa_secret'] ?? '');
        $step = totp_check($secret, $code, 0);
        if ($step > 0 && twofa_row($kind, $key)['totp_secret'] === '') {
            list($plain, $hashes) = twofa_new_backup_codes();
            twofa_save($kind, $key, ['totp_secret' => $secret, 'totp_backup' => $hashes, 'totp_last' => $step, 'totp_on' => time()]);
            rate_limit_clear($lockKey);
            log_activity('twofa_on', 'Two-step login set up for ' . twofa_label($p), $ownerId);
            if ($kind === 'user' && $role === 1) {
                security_alert('2fa-setup:' . $key, 'Superadmin set up two-step login on a phone', ['Account' => twofa_label($p)], $ownerId);
            }
            twofa_keep_login($kind, $key, $secret); // stay logged in on this browser until Logout
            if ($trust) {
                twofa_trust_device($kind, $key, $secret);
            }
            unset($_SESSION['pb_2fa_secret']);
            $_SESSION['pb_2fa_codes'] = $plain;
            safe_redirect(twofa_page_url());
        }
    } else {
        $row = twofa_row($kind, $key);
        $step = totp_check($row['totp_secret'], $code, (int) $row['totp_last']);
        $usedBackup = false;
        if ($step > 0) {
            twofa_save($kind, $key, ['totp_last' => $step]);
        } elseif (twofa_use_backup($kind, $key, $code)) {
            $usedBackup = true;
        }
        if ($step > 0 || $usedBackup) {
            rate_limit_clear($lockKey);
            twofa_keep_login($kind, $key, $row['totp_secret']); // stay logged in on this browser until Logout
            if ($trust) {
                twofa_trust_device($kind, $key, $row['totp_secret']);
            }
            if ($usedBackup) {
                $left = twofa_backup_left(twofa_row($kind, $key));
                log_activity('twofa_backup_used', twofa_label($p) . ' used a backup code (' . $left . ' left)', $ownerId);
                flash('warning', 'You used a backup code. ' . $left . ' left.' . ($left <= 2 && !$isPartnerPanel ? ' Make new ones in Profile → Two-step login.' : ''));
            }
            safe_redirect(twofa_finish());
        }
    }
    rate_limited($lockKey, 5, 900); // count this wrong try
    $error = 'That code is not right. Use the newest code in the app (it changes every 30 seconds).';
}

if ($p['enroll'] && empty($_SESSION['pb_2fa_secret']) && empty($_SESSION['pb_2fa_codes'])) {
    $_SESSION['pb_2fa_secret'] = totp_new_secret();
}

if ($kind === 'partner') {
    $lostHelp = 'Lost your phone? Ask the account owner to reset two-step login for your Partner ID (Partners page).';
} elseif ($role === 1) {
    $lostHelp = 'Lost your phone? Type one of your backup codes above. No codes left? Run <code>php setup/reset-2fa.php your@email</code> on the server.';
} else {
    $lostHelp = 'Lost your phone? Type one of your backup codes above, or contact support.';
}

$pageTitle = 'Two-step login';
$pageFooterHtml = '<a href="' . e(twofa_page_url()) . '?cancel=1" class="d-block text-center mt-3 small">Cancel and go back to log in</a>';
if ($isPartnerPanel) {
    require PB_ROOT . '/dashboard/login/layout-top.php';
} else {
    require PB_ROOT . '/dashboard/login/layout-top.php';
}
?>
<div class="pb-2fa">
<?php if (!empty($_SESSION['pb_2fa_codes'])): ?>
    <div class="pb-2fa-icon ok"><i class="las la-check"></i></div>
    <h1 class="pb-2fa-title">Two-step login is on</h1>
    <p class="pb-2fa-sub">Save these <b>backup codes</b> somewhere safe. If you lose your phone, each code lets you log in once.</p>
    <div class="pb-2fa-codes" id="pb2faCodes"><?php foreach ($_SESSION['pb_2fa_codes'] as $c): ?><code><?= e($c) ?></code><?php endforeach; ?></div>
    <div class="pb-2fa-row">
        <button type="button" class="pb-2fa-btn ghost" id="pb2faCopy"><i class="las la-copy"></i> Copy</button>
        <button type="button" class="pb-2fa-btn ghost" id="pb2faSave"><i class="las la-download"></i> Download</button>
    </div>
    <form method="post" action="<?= e(twofa_page_url()) ?>">
        <label class="pb-2fa-check"><input type="checkbox" required> I have saved my backup codes</label>
        <button type="submit" name="finish" value="1" class="pb-2fa-btn">Continue to my account</button>
    </form>
<?php else: ?>
    <div class="pb-2fa-icon"><i class="las la-shield-alt"></i></div>
    <h1 class="pb-2fa-title"><?= $p['enroll'] ? 'Set up two-step login' : 'Enter your code' ?></h1>
    <p class="pb-2fa-sub">
        <?= $p['enroll']
            ? 'This keeps your account safe even if someone learns your ' . ($kind === 'partner' ? 'Partner ID' : 'password') . '. It takes one minute and is needed only once.'
            : 'Open your authenticator app and type the 6-digit code for <b>' . e(setting('site_name')) . '</b>.' ?>
    </p>
    <?php if ($p['enroll']) { echo twofa_setup_html($_SESSION['pb_2fa_secret'], twofa_label($p)); } ?>
    <?php if ($error !== ''): ?><p class="alert alert-danger pb-2fa-error"><?= e($error) ?></p><?php endif; ?>
    <form method="post" action="<?= e(twofa_page_url()) ?>" class="pb-2fa-form" autocomplete="off">
        <label for="pb2faCode" class="pb-2fa-label"><?= $p['enroll'] ? '3. Type the 6-digit code the app shows' : '6-digit code' ?></label>
        <input id="pb2faCode" name="code" class="pb-2fa-input" required autofocus
            inputmode="<?= $p['enroll'] ? 'numeric' : 'text' ?>" autocomplete="one-time-code"
            pattern="<?= $p['enroll'] ? '[0-9 ]{6,7}' : '[0-9 ]{6,7}|[A-Za-z2-7]{4}-?[A-Za-z2-7]{4}' ?>" maxlength="9" placeholder="123 456">
        <label class="pb-2fa-check"><input type="checkbox" name="trust" value="1" checked> Don't ask for a code on this device for 30 days</label>
        <button type="submit" class="pb-2fa-btn"><?= $p['enroll'] ? 'Turn on and log in' : 'Log in' ?></button>
    </form>
    <?php if (!$p['enroll']): ?><p class="pb-2fa-help"><?= $lostHelp ?></p><?php endif; ?>
<?php endif; ?>
</div>
<?php
$pageScript = <<<'JS'
(function () {
    var input = document.getElementById('pb2faCode');
    if (input) {
        // Log in by itself once 6 digits are typed or pasted.
        input.addEventListener('input', function () {
            var digits = input.value.replace(/\D/g, '');
            if (/^\d{6}$/.test(digits) && /^[\d ]+$/.test(input.value)) { input.form.requestSubmit ? input.form.requestSubmit() : input.form.submit(); }
        });
    }
    var codes = document.getElementById('pb2faCodes');
    if (codes) {
        var text = Array.prototype.map.call(codes.querySelectorAll('code'), function (c) { return c.textContent; }).join('\n');
        document.getElementById('pb2faCopy').addEventListener('click', function () {
            if (navigator.clipboard) { navigator.clipboard.writeText(text); }
            this.innerHTML = '<i class="las la-check"></i> Copied';
        });
        document.getElementById('pb2faSave').addEventListener('click', function () {
            var a = document.createElement('a');
            a.href = URL.createObjectURL(new Blob(['Backup codes for ' + document.title + '\nEach code works once.\n\n' + text + '\n'], { type: 'text/plain' }));
            a.download = 'backup-codes.txt';
            a.click();
        });
    }
})();
JS;
require PB_ROOT . '/dashboard/login/layout-bottom.php';
