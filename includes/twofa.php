<?php
/**
 * Two-step login with an authenticator app (Google Authenticator, Microsoft
 * Authenticator, Authy ...). Standard TOTP: a 6-digit code that changes every 30 seconds.
 *
 * Who must use it:
 *  - superadmin (role 1): always
 *  - partners: always
 *  - customers: only when they turn it on in their profile
 *
 * Two kinds of account:
 *  - 'user'    = a row in loginadmin, found by id
 *  - 'partner' = a row in permission, found by its Partner ID (user_id)
 *
 * The login handlers call twofa_begin() instead of logging the person in;
 * the two-step page checks the code and then calls twofa_finish().
 */

/*
 * Master switch. false = nobody is asked for a code at login (superadmin,
 * partners and customers), and the profile hides the setup card.
 * Saved authenticator keys and backup codes are kept, so switching back to
 * true restores two-step login exactly as it was.
 * Switched on 23 Dec 2026 (owner asked for it).
 */
if (!defined('PB_TWOFA_ON')) {
    define('PB_TWOFA_ON', true);
}

/* ------------------------------- TOTP ------------------------------ */

function totp_base32_encode($bin)
{
    $abc = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    $bits = '';
    foreach (str_split($bin) as $c) {
        $bits .= str_pad(decbin(ord($c)), 8, '0', STR_PAD_LEFT);
    }
    $out = '';
    foreach (str_split($bits, 5) as $chunk) {
        $out .= $abc[bindec(str_pad($chunk, 5, '0'))];
    }
    return $out;
}

function totp_base32_decode($text)
{
    $abc = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    $text = strtoupper(preg_replace('/[^A-Za-z2-7]/', '', (string) $text));
    $bits = '';
    foreach (str_split($text) as $c) {
        $bits .= str_pad(decbin(strpos($abc, $c)), 5, '0', STR_PAD_LEFT);
    }
    $out = '';
    foreach (str_split($bits, 8) as $byte) {
        if (strlen($byte) === 8) {
            $out .= chr(bindec($byte));
        }
    }
    return $out;
}

/** A new random secret (32 base32 letters = 160 bits). */
function totp_new_secret()
{
    return totp_base32_encode(random_bytes(20));
}

/** The 6-digit code for a 30-second time step. */
function totp_code($secret, $step)
{
    $key = totp_base32_decode($secret);
    $msg = pack('N', 0) . pack('N', $step);
    $hash = hash_hmac('sha1', $msg, $key, true);
    $offset = ord($hash[19]) & 0x0f;
    $num = ((ord($hash[$offset]) & 0x7f) << 24) | (ord($hash[$offset + 1]) << 16)
        | (ord($hash[$offset + 2]) << 8) | ord($hash[$offset + 3]);
    return str_pad((string) ($num % 1000000), 6, '0', STR_PAD_LEFT);
}

/**
 * Checks a code. Allows one step of clock difference either way.
 * A code can be used only once: steps at or before $lastStep are refused.
 * Returns the matching step, or 0.
 */
function totp_check($secret, $code, $lastStep = 0)
{
    $code = preg_replace('/\D/', '', (string) $code);
    if ($secret === '' || strlen($code) !== 6) {
        return 0;
    }
    $now = (int) floor(time() / 30);
    for ($i = -1; $i <= 1; $i++) {
        $step = $now + $i;
        if ($step > (int) $lastStep && hash_equals(totp_code($secret, $step), $code)) {
            return $step;
        }
    }
    return 0;
}

/** otpauth:// link that authenticator apps read from the QR code. */
function totp_uri($secret, $label)
{
    $issuer = (string) setting('site_name');
    return 'otpauth://totp/' . rawurlencode($issuer . ':' . $label)
        . '?secret=' . $secret . '&issuer=' . rawurlencode($issuer) . '&digits=6&period=30';
}

/* ------------------------- Account storage ------------------------- */

function twofa_table($kind)
{
    return $kind === 'partner' ? ['permission', 'user_id', 's'] : ['loginadmin', 'id', 'i'];
}

/** The 2FA columns of one account. */
function twofa_row($kind, $key)
{
    list($table, $col, $type) = twofa_table($kind);
    $rows = db_rows("SELECT totp_secret, totp_backup, totp_last, totp_on FROM `$table` WHERE `$col` = ? LIMIT 1", $type, [$key]);
    $r = $rows ? $rows[0] : ['totp_secret' => '', 'totp_backup' => '', 'totp_last' => 0, 'totp_on' => 0];
    $r['totp_secret'] = (string) $r['totp_secret'];
    return $r;
}

/** Saves 2FA columns. $fields: column => value (only the four 2FA columns). */
function twofa_save($kind, $key, array $fields)
{
    global $conn;
    list($table, $col, $type) = twofa_table($kind);
    $allowed = ['totp_secret' => 's', 'totp_backup' => 's', 'totp_last' => 'i', 'totp_on' => 'i'];
    $sets = [];
    $types = '';
    $vals = [];
    foreach ($fields as $name => $value) {
        if (isset($allowed[$name])) {
            $sets[] = "`$name` = ?";
            $types .= $allowed[$name];
            $vals[] = $value;
        }
    }
    if (!$sets) {
        return;
    }
    $types .= $type;
    $vals[] = $key;
    $stmt = $conn->prepare("UPDATE `$table` SET " . implode(', ', $sets) . " WHERE `$col` = ?");
    $stmt->bind_param($types, ...$vals);
    $stmt->execute();
    $stmt->close();
}

/** Turns 2FA off (or resets it, so the next login sets it up again). */
function twofa_clear($kind, $key)
{
    twofa_save($kind, $key, ['totp_secret' => '', 'totp_backup' => '', 'totp_last' => 0, 'totp_on' => 0]);
}

/** Makes 8 one-time backup codes. Returns [plain codes, JSON of their hashes]. */
function twofa_new_backup_codes()
{
    $plain = [];
    $hashes = [];
    for ($i = 0; $i < 8; $i++) {
        $c = strtolower(substr(totp_base32_encode(random_bytes(5)), 0, 8));
        $c = substr($c, 0, 4) . '-' . substr($c, 4);
        $plain[] = $c;
        $hashes[] = hash('sha256', $c);
    }
    return [$plain, json_encode($hashes)];
}

/** Uses a backup code (each works once). Returns true when it was valid. */
function twofa_use_backup($kind, $key, $code)
{
    $code = strtolower(preg_replace('/[^A-Za-z2-7]/', '', (string) $code));
    if (strlen($code) !== 8) {
        return false;
    }
    $code = substr($code, 0, 4) . '-' . substr($code, 4);
    $row = twofa_row($kind, $key);
    $list = json_decode((string) $row['totp_backup'], true);
    if (!is_array($list)) {
        return false;
    }
    $h = hash('sha256', $code);
    foreach ($list as $i => $stored) {
        if (hash_equals((string) $stored, $h)) {
            unset($list[$i]);
            twofa_save($kind, $key, ['totp_backup' => json_encode(array_values($list))]);
            return true;
        }
    }
    return false;
}

function twofa_backup_left(array $row)
{
    $list = json_decode((string) ($row['totp_backup'] ?? ''), true);
    return is_array($list) ? count($list) : 0;
}

/** Does this account have to pass two-step login? */
function twofa_required($kind, $role, array $row)
{
    if (!PB_TWOFA_ON) {
        return false;
    }
    return $kind === 'partner' || (int) $role === 1 || $row['totp_secret'] !== '';
}

/* --------------------- "Trust this device" cookie -------------------- */

function twofa_cookie_name($kind)
{
    return 'pb_trust_' . ($kind === 'partner' ? 'p' : 'u');
}

/** The cookie is signed with the account's secret, so a 2FA reset ends all trusted devices. */
function twofa_trust_sign($kind, $key, $until, $secret)
{
    return hash_hmac('sha256', $kind . '|' . $key . '|' . $until, $secret . '|' . app_config('db_pass', '') . '|pb-trust');
}

function twofa_is_trusted($kind, $key, $secret)
{
    $raw = (string) ($_COOKIE[twofa_cookie_name($kind)] ?? '');
    $parts = explode('.', $raw);
    if ($secret === '' || count($parts) !== 2 || !ctype_digit($parts[0]) || (int) $parts[0] < time()) {
        return false;
    }
    return hash_equals(twofa_trust_sign($kind, $key, (int) $parts[0], $secret), $parts[1]);
}

function twofa_trust_device($kind, $key, $secret, $days = 30)
{
    $until = time() + $days * 86400;
    $value = $until . '.' . twofa_trust_sign($kind, $key, $until, $secret);
    $path = (string) parse_url(base_url(), PHP_URL_PATH);
    // Plain header so it also works on PHP 7.2 (no options array in setcookie).
    header('Set-Cookie: ' . twofa_cookie_name($kind) . '=' . $value . '; Max-Age=' . ($days * 86400)
        . '; Path=' . ($path === '' ? '/' : $path) . '; HttpOnly; SameSite=Lax' . (request_is_https() ? '; Secure' : ''), false);
}

/* ------------- "Keep me logged in" cookie (same 30 days) ------------- */
/* Every login keeps the person logged in on that browser; each visit    */
/* adds 30 more days. The cookie is signed with the 2FA secret (and, for   */
/* customers, the password hash), so a 2FA reset or a new password ends    */
/* it. Logout removes it.                                                   */

function twofa_keep_name($kind)
{
    return 'pb_keep_' . ($kind === 'partner' ? 'p' : 'u');
}

function twofa_keep_sign($kind, $key, $until, $secret, $extra)
{
    return hash_hmac('sha256', 'keep|' . $kind . '|' . $key . '|' . $until, $secret . '|' . $extra . '|' . app_config('db_pass', '') . '|pb-keep');
}

function twofa_keep_cookie($kind, $value, $maxAge)
{
    if (headers_sent()) {
        return;
    }
    $path = (string) parse_url(base_url(), PHP_URL_PATH);
    header('Set-Cookie: ' . twofa_keep_name($kind) . '=' . $value . '; Max-Age=' . (int) $maxAge
        . '; Path=' . ($path === '' ? '/' : $path) . '; HttpOnly; SameSite=Lax' . (request_is_https() ? '; Secure' : ''), false);
}

/** Password hash for a customer account ('' for partners), part of the signature. */
function twofa_keep_extra($kind, $key)
{
    return $kind === 'partner' ? '' : (string) db_value('SELECT password FROM loginadmin WHERE id = ?', 'i', [(int) $key]);
}

function twofa_keep_login($kind, $key, $secret, $days = 30)
{
    $until = time() + $days * 86400;
    $id = rtrim(strtr(base64_encode((string) $key), '+/', '-_'), '=');
    twofa_keep_cookie($kind, $id . '.' . $until . '.' . twofa_keep_sign($kind, $key, $until, $secret, twofa_keep_extra($kind, $key)), $days * 86400);
}

/** After any successful login: stay logged in on this browser for 30 days (until Logout). */
function twofa_keep_after_login($kind, $key)
{
    twofa_keep_login($kind, $key, (string) twofa_row($kind, $key)['totp_secret']);
}

function twofa_keep_clear($kind)
{
    if (isset($_COOKIE[twofa_keep_name($kind)])) {
        twofa_keep_cookie($kind, '', 0);
        unset($_COOKIE[twofa_keep_name($kind)]);
    }
}

/** No session but a good "keep me logged in" cookie: log the person back in. */
function twofa_keep_restore()
{
    if (is_logged_in()) {
        return;
    }
    $kind = APP_CONTEXT === 'partner' ? 'partner' : 'user';
    $raw = (string) ($_COOKIE[twofa_keep_name($kind)] ?? '');
    if ($raw === '') {
        return;
    }
    $parts = explode('.', $raw);
    if (count($parts) !== 3 || !ctype_digit($parts[1]) || (int) $parts[1] < time()) {
        twofa_keep_clear($kind);
        return;
    }
    $key = (string) base64_decode(strtr($parts[0], '-_', '+/'));
    if ($key === '' || ($kind === 'user' && !ctype_digit($key))) {
        twofa_keep_clear($kind);
        return;
    }
    $row = twofa_row($kind, $kind === 'user' ? (int) $key : $key);
    $sign = twofa_keep_sign($kind, $key, (int) $parts[1], $row['totp_secret'], twofa_keep_extra($kind, $key));
    if (!hash_equals($sign, $parts[2])) {
        twofa_keep_clear($kind);
        return;
    }
    if ($kind === 'user') {
        $u = db_rows('SELECT id, name, email, role FROM loginadmin WHERE id = ? AND status = 1 LIMIT 1', 'i', [(int) $key]);
        $user = $u ? ['id' => (int) $u[0]['id'], 'name' => $u[0]['name'], 'role' => (int) $u[0]['role'], 'email' => $u[0]['email']] : null;
    } else {
        $u = db_rows('SELECT p.user_id, p.login_id, u.name, u.email FROM permission p
            JOIN loginadmin u ON u.id = p.login_id AND u.status = 1 WHERE p.user_id = ? AND p.status = 1 LIMIT 1', 's', [$key]);
        $user = $u && hash_equals((string) $u[0]['user_id'], $key)
            ? ['id' => (int) $u[0]['login_id'], 'name' => $u[0]['name'], 'role' => 2, 'email' => $u[0]['email'], 'partner_id' => $u[0]['user_id']]
            : null;
    }
    // An account that must use two-step login but has not set it up yet never comes back by cookie.
    if (!$user || ($row['totp_secret'] === '' && twofa_required($kind, $user['role'], $row))) {
        twofa_keep_clear($kind);
        return;
    }
    login_session_start($user);
    twofa_keep_login($kind, $key, $row['totp_secret']); // every visit adds 30 more days
    record_login($_SESSION['user'], $kind === 'partner' ? 'Partner' : 'Dashboard');
}

/* --------------------------- Login steps ---------------------------- */

/** URL of the two-step page for the current panel. */
function twofa_page_url()
{
    return APP_CONTEXT === 'partner' ? base_url() . '/login/two-step' : base_url() . '/dashboard/login/two-step';
}

/**
 * Called by a login handler after the password / Partner ID was right.
 * Returns true when two-step login is needed (the caller then sends the
 * person to twofa_page_url()); false when they can be logged in right away.
 */
function twofa_begin($kind, $key, $role, array $sessionUser, $panel, $redirect)
{
    $row = twofa_row($kind, $key);
    if (!twofa_required($kind, $role, $row)) {
        return false;
    }
    if (twofa_is_trusted($kind, $key, $row['totp_secret'])) {
        return false; // the caller logs in and sets the keep-me-logged-in cookie
    }
    session_regenerate_id(true);
    $_SESSION['pb_2fa'] = [
        'kind' => $kind, 'key' => $key, 'user' => $sessionUser, 'panel' => $panel,
        'redirect' => $redirect, 'started' => time(), 'enroll' => $row['totp_secret'] === '',
    ];
    return true;
}

/** The waiting login (10 minutes to finish), or null. */
function twofa_pending()
{
    $p = $_SESSION['pb_2fa'] ?? null;
    if (!is_array($p) || (int) $p['started'] < time() - 600) {
        unset($_SESSION['pb_2fa']);
        return null;
    }
    return $p;
}

/** Logs the person in after a good code. Returns the URL to go to. */
function twofa_finish()
{
    $p = $_SESSION['pb_2fa'];
    unset($_SESSION['pb_2fa'], $_SESSION['pb_2fa_secret'], $_SESSION['pb_2fa_codes']);
    login_session_start($p['user']);
    record_login($_SESSION['user'], $p['panel']);
    return $p['redirect'];
}

/** Account label shown in the authenticator app. */
function twofa_label(array $p)
{
    return $p['kind'] === 'partner' ? 'Partner ' . $p['user']['partner_id'] : (string) $p['user']['email'];
}

/**
 * HTML for setting up the app: QR code, the key to type in, and an
 * "open in app" link for phones. Needs assets/libs/qrcode/qrcode.js.
 */
function twofa_setup_html($secret, $label)
{
    $uri = totp_uri($secret, $label);
    ob_start(); ?>
    <div class="pb-2fa-setup">
        <ol class="pb-2fa-steps">
            <li>Install an authenticator app on your phone: <b>Google Authenticator</b>, <b>Microsoft Authenticator</b> or <b>Authy</b> (free).</li>
            <li>In the app tap <b>+</b> and scan this QR code.</li>
        </ol>
        <div class="pb-2fa-qr" data-uri="<?= e($uri) ?>" role="img" aria-label="QR code for your authenticator app"></div>
        <p class="pb-2fa-key-label">Can't scan? Type this key in the app:</p>
        <code class="pb-2fa-key"><?= e(trim(chunk_split($secret, 4, ' '))) ?></code>
        <a class="pb-2fa-open" href="<?= e($uri) ?>">On this phone? Open in authenticator app</a>
    </div>
    <script src="<?= e(main_url()) ?>/assets/libs/qrcode/qrcode.js"></script>
    <script>
    (function () {
        // Draw the QR code once the library has loaded (it may load after this script).
        var tries = 0;
        function draw() {
            if (typeof qrcode !== 'function') {
                if (tries++ < 60) { setTimeout(draw, 100); }
                return;
            }
            document.querySelectorAll('.pb-2fa-qr:not(.done)').forEach(function (box) {
                var qr = qrcode(0, 'M');
                qr.addData(box.getAttribute('data-uri'));
                qr.make();
                box.innerHTML = qr.createSvgTag({ cellSize: 5, margin: 2, scalable: true });
                box.classList.add('done');
            });
        }
        draw();
    })();
    </script>
    <?php
    return ob_get_clean();
}
