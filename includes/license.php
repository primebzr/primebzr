<?php
/*
 * Licensed (sold) copies of the dashboard.
 *
 * - PrimeBzr itself runs as the "saas" edition: it issues licenses (Super Admin > Licenses), builds the
 *   ZIP a buyer installs, and answers license checks at /api/license.
 * - A sold copy runs as the "licensed" edition (config.php 'edition' => 'licensed', license.json next to it):
 *   it checks its license with PrimeBzr once a day. Answers are signed with PrimeBzr's private key, so a
 *   copy cannot fake them. Localhost always works (for trying it out); a live site needs the domain that
 *   the license is tied to. Offline for up to 7 days is fine.
 */

/** 'saas' (PrimeBzr) or 'licensed' (a sold copy). */
function pb_edition()
{
    return app_config('edition', 'saas') === 'licensed' ? 'licensed' : 'saas';
}

function pb_licensed()
{
    return pb_edition() === 'licensed';
}

/** license.json of a sold copy: key, buyer, partner (bool), server, public_key. */
function pb_license_info()
{
    static $info = null;
    if ($info === null) {
        $file = PB_ROOT . '/license.json';
        $data = is_file($file) ? json_decode((string) file_get_contents($file), true) : null;
        $info = is_array($data) ? $data : [];
    }
    return $info;
}

/** Whether the partner panel is part of this copy. */
function pb_partner_enabled()
{
    if (!pb_licensed()) {
        return true;
    }
    return !empty(pb_license_info()['partner']) && is_dir(PB_ROOT . '/partner');
}

/** The host name a request came to (lower case, no port, no www.). */
function pb_license_host($host = null)
{
    $host = strtolower((string) ($host === null ? ($_SERVER['HTTP_HOST'] ?? '') : $host));
    $host = preg_replace('/:\d+$/', '', trim($host));
    $host = preg_replace('/^\[|\]$/', '', $host);
    return preg_replace('/^www\./', '', $host);
}

/** Local addresses (own computer / office network): a license is not needed there. */
function pb_license_is_local($host)
{
    $host = pb_license_host($host);
    if ($host === '' || $host === 'localhost' || $host === '::1' || preg_match('/\.(localhost|local|test)$/', $host)) {
        return true;
    }
    if (filter_var($host, FILTER_VALIDATE_IP)) {
        return !filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE);
    }
    return false;
}

/** Asks the license server about a key; returns ['payload' => array, 'raw' => string, 'sig' => string] or null when it cannot be reached. */
function pb_license_call($key, $domain, $server = '')
{
    $server = rtrim($server !== '' ? $server : (string) (pb_license_info()['server'] ?? 'https://primebzr.com'), '/');
    $body = http_build_query(['key' => (string) $key, 'domain' => pb_license_host($domain), 'version' => function_exists('pb_core_version') ? pb_core_version() : (defined('PB_SCHEMA_VERSION') ? PB_SCHEMA_VERSION : '0')]);
    $resp = false;
    if (function_exists('curl_init')) {
        $ch = curl_init($server . '/api/license.php');
        curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => $body, CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 6, CURLOPT_CONNECTTIMEOUT => 4, CURLOPT_USERAGENT => 'PB-License/1']);
        $resp = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($code !== 200) {
            $resp = false;
        }
    } else {
        $ctx = stream_context_create(['http' => ['method' => 'POST', 'timeout' => 6, 'header' => "Content-Type: application/x-www-form-urlencoded\r\nUser-Agent: PB-License/1\r\n", 'content' => $body]]);
        $resp = @file_get_contents($server . '/api/license.php', false, $ctx);
    }
    $j = is_string($resp) ? json_decode($resp, true) : null;
    if (!is_array($j) || !isset($j['data'], $j['sig'])) {
        return null;
    }
    $payload = json_decode((string) base64_decode((string) $j['data']), true);
    if (!is_array($payload)) {
        return null;
    }
    return ['payload' => $payload, 'raw' => (string) $j['data'], 'sig' => (string) $j['sig']];
}

/** True when $sig is PrimeBzr's signature of $raw. */
function pb_license_sig_ok($raw, $sig, $publicKey = '')
{
    $pub = $publicKey !== '' ? $publicKey : (string) (pb_license_info()['public_key'] ?? '');
    if ($pub === '' || !function_exists('openssl_verify')) {
        return false;
    }
    return openssl_verify((string) $raw, (string) base64_decode($sig), $pub, OPENSSL_ALGO_SHA256) === 1;
}

/**
 * State of this copy's license: ['ok' => bool, 'reason' => code, 'message' => text].
 * Reasons: local, active, invalid, blocked, wrong_domain, offline, no_key.
 */
function pb_license_state($forceCheck = false)
{
    $host = pb_license_host();
    if (pb_license_is_local($host)) {
        return ['ok' => true, 'reason' => 'local', 'message' => 'Running on this computer: no license check needed.'];
    }
    $key = (string) (pb_license_info()['key'] ?? '');
    if ($key === '') {
        return ['ok' => false, 'reason' => 'no_key', 'message' => 'This copy has no license key.'];
    }
    $now = time();
    $cached = json_decode((string) setting('lic_token'), true);
    $payload = null;
    if (is_array($cached) && pb_license_sig_ok($cached['raw'] ?? '', $cached['sig'] ?? '')) {
        $payload = json_decode((string) base64_decode((string) $cached['raw']), true);
    }
    $fresh = is_array($payload) && ($payload['key'] ?? '') === $key && ($payload['asked_domain'] ?? '') === $host && $now - (int) ($payload['ts'] ?? 0) < 86400;
    if (!$fresh || $forceCheck) {
        // Ask the server at most every 10 minutes (unless forced from the "check again" button).
        $lastTry = (int) setting('lic_try_at');
        if ($forceCheck || $now - $lastTry > 600) {
            setting_save('lic_try_at', (string) $now);
            $r = pb_license_call($key, $host);
            if ($r && pb_license_sig_ok($r['raw'], $r['sig'])) {
                setting_save('lic_token', json_encode(['raw' => $r['raw'], 'sig' => $r['sig']]));
                $payload = $r['payload'];
            }
        }
    }
    if (!is_array($payload) || ($payload['key'] ?? '') !== $key || ($payload['asked_domain'] ?? '') !== $host) {
        return ['ok' => false, 'reason' => 'offline', 'message' => 'The license could not be checked (no answer from the license server).'];
    }
    $age = $now - (int) ($payload['ts'] ?? 0);
    $status = (string) ($payload['status'] ?? 'invalid');
    if ($status === 'active') {
        if ($age > 7 * 86400) {
            return ['ok' => false, 'reason' => 'offline', 'message' => 'The license has not been checked for more than 7 days. Please connect this server to the internet.'];
        }
        return ['ok' => true, 'reason' => 'active', 'message' => 'License active for ' . $host . '.'];
    }
    $messages = [
        'blocked' => 'This license has been switched off by the provider.',
        'wrong_domain' => 'This license is registered for another website (' . (string) ($payload['domain'] ?? '') . ').',
        'invalid' => 'This license key is not valid.',
    ];
    return ['ok' => false, 'reason' => $status, 'message' => $messages[$status] ?? 'The license is not valid.'];
}

/** Stops dashboard / partner pages of a sold copy whose license is not valid (survey links keep working). */
function pb_license_guard()
{
    if (!pb_licensed() || PHP_SAPI === 'cli' || defined('PB_INSTALLING')) {
        return;
    }
    $path = (string) parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH);
    // Respondent links (entry and result pages) never stop, so live fieldwork is not hurt.
    if (preg_match('#/dashboard/(assign|result)(\.php|/|$)#', $path) || preg_match('#/(r|s)/#', $path)) {
        return;
    }
    $force = ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && isset($_POST['pb_license_recheck']);
    $state = pb_license_state($force);
    if ($state['ok']) {
        return;
    }
    http_response_code(403);
    header('Content-Type: text/html; charset=utf-8');
    header('Cache-Control: no-store');
    $site = e(setting('site_name'));
    $key = e((string) (pb_license_info()['key'] ?? ''));
    echo '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex"><title>License – ' . $site . '</title>'
        . '<style>body{font-family:Arial,Helvetica,sans-serif;background:#f3f6fb;color:#1f2937;margin:0;padding:40px 16px}.b{max-width:520px;margin:auto;background:#fff;border-radius:12px;padding:28px;box-shadow:0 4px 20px rgba(0,0,0,.06)}h1{font-size:20px;margin:0 0 10px}code{background:#f3f6fb;padding:2px 6px;border-radius:4px}button{background:#0057fc;color:#fff;border:0;border-radius:8px;padding:10px 18px;font-weight:bold;cursor:pointer}</style></head><body><div class="b">'
        . '<h1>This dashboard is paused</h1><p>' . e($state['message']) . '</p>'
        . '<p style="font-size:13px;color:#6b7280">Website: <code>' . e(pb_license_host()) . '</code><br>License: <code>' . $key . '</code></p>'
        . '<p style="font-size:13px;color:#6b7280">Survey links keep working. Please contact the company you bought this dashboard from.</p>'
        . '<form method="post"><input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '"><button name="pb_license_recheck" value="1">Check again</button></form>'
        . '</div></body></html>';
    exit;
}

/* ------------------------- License server (PrimeBzr) ------------------------- */

/** Folder of PrimeBzr's signing key (never in git, never served). */
function pb_license_key_dir()
{
    return PB_ROOT . '/private/license';
}

/** PrimeBzr's private signing key (made once). */
function pb_license_private_key()
{
    $file = pb_license_key_dir() . '/private.pem';
    if (!is_file($file)) {
        if (!is_dir(pb_license_key_dir())) {
            @mkdir(pb_license_key_dir(), 0700, true);
        }
        $opt = ['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA];
        // Windows (XAMPP) needs the path of openssl.cnf.
        foreach ([(string) getenv('OPENSSL_CONF'), dirname(PHP_BINARY) . '/extras/ssl/openssl.cnf', 'C:/xampp/php/extras/ssl/openssl.cnf', 'C:/xampp/apache/conf/openssl.cnf'] as $cnf) {
            if (DIRECTORY_SEPARATOR === '\\' && $cnf !== '' && is_file($cnf)) {
                $opt['config'] = $cnf;
                break;
            }
        }
        $res = openssl_pkey_new($opt);
        if (!$res) {
            throw new RuntimeException('Could not make the license signing key (OpenSSL).');
        }
        openssl_pkey_export($res, $pem, null, $opt);
        file_put_contents($file, $pem, LOCK_EX);
        @chmod($file, 0600);
        @file_put_contents(pb_license_key_dir() . '/.htaccess', "Require all denied\nDeny from all\n");
    }
    return (string) file_get_contents($file);
}

function pb_license_public_key()
{
    $priv = openssl_pkey_get_private(pb_license_private_key());
    $det = openssl_pkey_get_details($priv);
    return (string) $det['key'];
}

/** Signed answer for a copy: ['data' => base64 json, 'sig' => base64]. */
function pb_license_sign(array $payload)
{
    $raw = base64_encode(json_encode($payload));
    openssl_sign($raw, $sig, openssl_pkey_get_private(pb_license_private_key()), OPENSSL_ALGO_SHA256);
    return ['data' => $raw, 'sig' => base64_encode($sig)];
}

/** New license key like PBZ-7K2M-QX4D-9TFA. */
function pb_license_new_key()
{
    $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    do {
        $k = 'PBZ';
        for ($g = 0; $g < 3; $g++) {
            $k .= '-';
            for ($i = 0; $i < 4; $i++) {
                $k .= $chars[random_int(0, strlen($chars) - 1)];
            }
        }
    } while ((int) db_value('SELECT COUNT(*) FROM licenses WHERE lic_key = ?', 's', [$k]) > 0);
    return $k;
}

/** Answers one license check (used by /api/license). */
function pb_license_answer($key, $domain)
{
    $key = strtoupper(trim((string) $key));
    $domain = pb_license_host($domain);
    $now = time();
    $base = ['key' => $key, 'asked_domain' => $domain, 'ts' => $now];
    $row = $key !== '' ? db_rows('SELECT * FROM licenses WHERE lic_key = ?', 's', [$key]) : [];
    if (!$row) {
        return pb_license_sign($base + ['status' => 'invalid']);
    }
    $l = $row[0];
    db_exec('UPDATE licenses SET last_check_at = ?, last_ip = ?, last_domain = ? WHERE id = ?', 'issi', [$now, substr(client_ip(), 0, 64), substr($domain, 0, 190), (int) $l['id']]);
    if ($l['status'] !== 'active') {
        return pb_license_sign($base + ['status' => 'blocked', 'domain' => (string) $l['domain']]);
    }
    if ($domain === '' || pb_license_is_local($domain)) {
        return pb_license_sign($base + ['status' => 'active', 'domain' => (string) $l['domain'], 'partner' => (int) $l['partner']]);
    }
    if ((string) $l['domain'] === '') {
        // First live install: the license is tied to this website from now on.
        db_exec("UPDATE licenses SET domain = ?, activated_at = ? WHERE id = ? AND domain = ''", 'sii', [$domain, $now, (int) $l['id']]);
        log_activity('license_activated', $key . ' on ' . $domain);
        $l['domain'] = $domain;
    }
    if ((string) $l['domain'] !== $domain) {
        return pb_license_sign($base + ['status' => 'wrong_domain', 'domain' => (string) $l['domain']]);
    }
    return pb_license_sign($base + ['status' => 'active', 'domain' => $domain, 'partner' => (int) $l['partner']]);
}

/* ---------- Owner, backup and restore (sold copy) ---------- */

/** The person who installed the sold copy (saved at install). Falls back to the first customer account. */
function pb_is_owner()
{
    $uid = (int) current_user_id();
    if ($uid <= 0 || !empty($_SESSION['user']['partner_id'])) {
        return false;
    }
    $owner = (int) setting('license_owner');
    if ($owner <= 0) {
        $owner = (int) db_value('SELECT MIN(id) FROM loginadmin WHERE role = 2');
    }
    return $uid === $owner;
}

/**
 * Write the whole database as SQL to the output (or to $fh). One statement per line, so the
 * file can be read back line by line without loading it all. Big tables are read unbuffered.
 */
function pb_backup_stream(mysqli $db, $fh = null)
{
    $out = function ($s) use ($fh) {
        if ($fh) {
            fwrite($fh, $s);
        } else {
            echo $s;
        }
    };
    $out("-- Dashboard backup " . date('Y-m-d H:i:s') . "\n");
    $out("SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\nSET SQL_MODE='NO_AUTO_VALUE_ON_ZERO';\n");
    $skipData = ['pb_cache' => 1, 'rate_limits' => 1];
    $tables = [];
    $res = $db->query('SHOW FULL TABLES WHERE Table_type = \'BASE TABLE\'');
    while ($res && ($r = $res->fetch_row())) {
        $tables[] = $r[0];
    }
    foreach ($tables as $t) {
        $q = '`' . str_replace('`', '``', $t) . '`';
        $c = $db->query("SHOW CREATE TABLE $q")->fetch_row();
        $create = preg_replace('/\s*\n\s*/', ' ', $c[1]);
        $out("DROP TABLE IF EXISTS $q;\n$create;\n");
        if (isset($skipData[$t])) {
            continue;
        }
        $rs = $db->query("SELECT * FROM $q", MYSQLI_USE_RESULT);
        if (!$rs) {
            continue;
        }
        $rows = [];
        while ($row = $rs->fetch_row()) {
            $vals = [];
            foreach ($row as $v) {
                $vals[] = $v === null ? 'NULL' : "'" . $db->real_escape_string($v) . "'";
            }
            $rows[] = '(' . implode(',', $vals) . ')';
            if (count($rows) >= 200) {
                $out("INSERT INTO $q VALUES " . implode(',', $rows) . ";\n");
                $rows = [];
            }
        }
        if ($rows) {
            $out("INSERT INTO $q VALUES " . implode(',', $rows) . ";\n");
        }
        $rs->free();
    }
    $out("SET FOREIGN_KEY_CHECKS=1;\n-- end of backup\n");
}

/** Load a backup made by pb_backup_stream. Returns '' when fine, else the error. */
function pb_backup_import(mysqli $db, $file)
{
    $fh = @fopen($file, 'rb');
    if (!$fh) {
        return 'Cannot read the backup file.';
    }
    $first = (string) fgets($fh);
    if (strpos($first, '-- Dashboard backup') !== 0) {
        fclose($fh);
        return 'This is not a backup file from this dashboard.';
    }
    $sawEnd = false;
    $buf = '';
    while (($line = fgets($fh)) !== false) {
        if ($buf === '' && strncmp($line, '--', 2) === 0) {
            if (strpos($line, '-- end of backup') === 0) {
                $sawEnd = true;
            }
            continue;
        }
        $buf .= $line;
        if (substr(rtrim($line, "\r\n"), -1) !== ';') {
            continue;
        }
        try {
            if (!$db->query(rtrim($buf, "\r\n;"))) {
                fclose($fh);
                return 'The backup could not be loaded: ' . $db->error;
            }
        } catch (Exception $e) {
            fclose($fh);
            return 'The backup could not be loaded: ' . $e->getMessage();
        }
        $buf = '';
    }
    fclose($fh);
    return $sawEnd ? '' : 'The backup file is not complete (it may have been cut while downloading).';
}
