<?php
/**
 * Plugins and updates for sold copies (licensed edition).
 *
 *  PrimeBzr (the store):  plugins table, who owns what (plugin_grants), Razorpay plugin orders,
 *                         dashboard update packages. Every answer is RSA-signed and holds the
 *                         sha256 of each file, so a copy only installs files made by PrimeBzr.
 *  Sold copy (buyer):     Plugins page, install / update / remove, one-click dashboard update,
 *                         and a small hook system plugins use.
 *
 * A plugin is a ZIP with, at its root:
 *   plugin.json  {"slug": "my-plugin", "name": "My plugin", "version": "1.0.0",
 *                 "menu": [{"page": "index", "icon": "ri-star-line", "label": "My plugin"}]}
 *   plugin.php   runs on every dashboard request (register hooks here)
 *   pages/<page>.php  pages opened from the menu (dashboard/plugin?p=<slug>&v=<page>)
 *   assets/...   pictures, CSS, JS (the only files the browser may load directly)
 */

/* ------------------------------ Hooks --------------------------------- */

/** Runs $fn when $hook fires. Lower $priority runs first. */
function pb_on($hook, $fn, $priority = 10)
{
    $GLOBALS['pb_hooks'][$hook][(int) $priority][] = $fn;
}

/** Fires $hook; every handler gets the arguments. A broken plugin never stops the dashboard. */
function pb_fire($hook, ...$args)
{
    if (empty($GLOBALS['pb_hooks'][$hook])) {
        return;
    }
    ksort($GLOBALS['pb_hooks'][$hook]);
    foreach ($GLOBALS['pb_hooks'][$hook] as $fns) {
        foreach ($fns as $fn) {
            try {
                call_user_func_array($fn, $args);
            } catch (Throwable $e) {
                error_log('[plugin] ' . $hook . ': ' . $e->getMessage());
            }
        }
    }
}

/** Passes $value through every handler of $hook and returns the result. */
function pb_filter($hook, $value, ...$args)
{
    if (empty($GLOBALS['pb_hooks'][$hook])) {
        return $value;
    }
    ksort($GLOBALS['pb_hooks'][$hook]);
    foreach ($GLOBALS['pb_hooks'][$hook] as $fns) {
        foreach ($fns as $fn) {
            try {
                $value = call_user_func_array($fn, array_merge([$value], $args));
            } catch (Throwable $e) {
                error_log('[plugin] ' . $hook . ': ' . $e->getMessage());
            }
        }
    }
    return $value;
}

/** A plugin's own saved value (kept in settings). */
function pb_plugin_get($slug, $key, $default = '')
{
    return setting('plugin_' . $slug . '_' . $key, $default);
}

function pb_plugin_set($slug, $key, $value)
{
    setting_save('plugin_' . $slug . '_' . $key, $value);
}

/* --------------------------- Shared helpers ---------------------------- */

function pb_plugin_price_label(array $p)
{
    $price = (int) ($p['price'] ?? 0);
    $type = (string) ($p['price_type'] ?? 'free');
    if ($type === 'free' || $price <= 0) {
        return 'Free';
    }
    $money = '₹' . number_format($price);
    return $money . ($type === 'month' ? ' a month' : ($type === 'year' ? ' a year' : ' one time'));
}

function pb_slug_ok($slug)
{
    return (bool) preg_match('/^[a-z0-9][a-z0-9-]{1,39}$/', (string) $slug);
}

/** True when a ZIP entry name is safe to write (no ../, no absolute path, no drive letter). */
function pb_zip_name_ok($name)
{
    $name = (string) $name;
    return $name !== '' && strpos($name, "\0") === false && strpos($name, '\\') === false && $name[0] !== '/'
        && !preg_match('#(^|/)\.\.(/|$)#', $name) && !preg_match('#^[A-Za-z]:#', $name);
}

/* ============================ PrimeBzr: store ============================ */

function pb_store_dir($sub = '')
{
    $dir = PB_ROOT . '/private/store' . ($sub !== '' ? '/' . $sub : '');
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
        @file_put_contents(PB_ROOT . '/private/store/.htaccess', "Require all denied\nDeny from all\n");
    }
    return $dir;
}

/** The dashboard version a new ZIP gets ('' when no update was published yet). */
function pb_core_release()
{
    return (string) setting('core_release', '');
}

/**
 * Checks an uploaded plugin ZIP. Returns its plugin.json (array) or false with $error.
 */
function pb_store_check_zip($file, &$error = '')
{
    $zip = new ZipArchive();
    if ($zip->open($file) !== true) {
        $error = 'This is not a ZIP file.';
        return false;
    }
    $json = $zip->getFromName('plugin.json');
    $man = $json !== false ? json_decode($json, true) : null;
    if (!is_array($man)) {
        $zip->close();
        $error = 'plugin.json is missing at the top of the ZIP (or it is not valid JSON).';
        return false;
    }
    if ($zip->locateName('plugin.php') === false) {
        $zip->close();
        $error = 'plugin.php is missing at the top of the ZIP.';
        return false;
    }
    for ($i = 0; $i < $zip->numFiles; $i++) {
        if (!pb_zip_name_ok($zip->getNameIndex($i))) {
            $zip->close();
            $error = 'The ZIP has an unsafe file name: ' . $zip->getNameIndex($i);
            return false;
        }
    }
    $zip->close();
    if (!pb_slug_ok($man['slug'] ?? '')) {
        $error = 'plugin.json needs a "slug" (small letters, numbers and -).';
        return false;
    }
    if (!preg_match('/^\d+(\.\d+){0,3}$/', (string) ($man['version'] ?? ''))) {
        $error = 'plugin.json needs a "version" like 1.0.0.';
        return false;
    }
    return $man;
}

/** [plugin_id => expires_at] (0 = forever) of one license. */
function pb_store_grants($licenseId)
{
    $out = [];
    foreach (db_rows('SELECT plugin_id, expires_at FROM plugin_grants WHERE license_id = ?', 'i', [(int) $licenseId]) as $g) {
        $out[(int) $g['plugin_id']] = (int) $g['expires_at'];
    }
    return $out;
}

/** Gives a license a plugin: once = forever, month / year = adds that time (renewals add up). */
function pb_store_grant($licenseId, $pluginId, $type)
{
    $now = time();
    $cur = db_rows('SELECT expires_at FROM plugin_grants WHERE license_id = ? AND plugin_id = ?', 'ii', [(int) $licenseId, (int) $pluginId]);
    if ($type === 'month' || $type === 'year') {
        $from = $cur && (int) $cur[0]['expires_at'] > $now ? (int) $cur[0]['expires_at'] : $now;
        if ($cur && (int) $cur[0]['expires_at'] === 0) {
            return 0; // already owned for ever
        }
        $exp = $from + ($type === 'month' ? 30 : 365) * 86400;
    } else {
        $exp = 0;
    }
    if ($cur) {
        db_exec('UPDATE plugin_grants SET expires_at = ?, updated_at = ? WHERE license_id = ? AND plugin_id = ?', 'iiii', [$exp, $now, (int) $licenseId, (int) $pluginId]);
    } else {
        db_exec('INSERT INTO plugin_grants (license_id, plugin_id, expires_at, created_at, updated_at) VALUES (?, ?, ?, ?, ?)', 'iiiii', [(int) $licenseId, (int) $pluginId, $exp, $now, $now]);
    }
    return $exp;
}

/** Store answer for a copy: dashboard update + every live plugin with what this license owns. Signed. */
function pb_store_answer($key, $domain)
{
    $check = pb_license_answer($key, $domain);
    $payload = json_decode((string) base64_decode($check['data']), true);
    if (($payload['status'] ?? '') !== 'active') {
        return $check;
    }
    $lic = db_rows('SELECT id, partner FROM licenses WHERE lic_key = ?', 's', [$payload['key']])[0];
    $grants = pb_store_grants((int) $lic['id']);
    $now = time();
    $stats = [];
    foreach (db_rows("SELECT plugin_id, AVG(stars) a, COUNT(*) c FROM plugin_reviews WHERE status = 'show' GROUP BY plugin_id") as $x) {
        $stats[(int) $x['plugin_id']] = [round((float) $x['a'], 1), (int) $x['c']];
    }
    $latest = [];
    foreach (db_rows("SELECT r.plugin_id, r.stars, r.body, r.updated_at, l.buyer_name FROM plugin_reviews r LEFT JOIN licenses l ON l.id = r.license_id WHERE r.status = 'show' ORDER BY r.updated_at DESC LIMIT 300") as $x) {
        if (count($latest[(int) $x['plugin_id']] ?? []) < 5) {
            $latest[(int) $x['plugin_id']][] = ['stars' => (int) $x['stars'], 'text' => (string) $x['body'], 'name' => (string) strtok((string) $x['buyer_name'], ' '), 'date' => (int) $x['updated_at']];
        }
    }
    $mineRev = [];
    foreach (db_rows('SELECT plugin_id, stars, body FROM plugin_reviews WHERE license_id = ?', 'i', [(int) $lic['id']]) as $x) {
        $mineRev[(int) $x['plugin_id']] = ['stars' => (int) $x['stars'], 'text' => (string) $x['body']];
    }
    $plugins = [];
    foreach (db_rows("SELECT * FROM plugins WHERE status = 'live' AND file <> '' ORDER BY sort_order, name") as $p) {
        $shots = [];
        foreach ((array) json_decode((string) $p['screenshots'], true) as $sf) {
            $shots[] = main_url() . '/dashboard/storage/' . rawurlencode((string) $sf);
        }
        $free = $p['price_type'] === 'free' || (int) $p['price'] <= 0;
        $has = array_key_exists((int) $p['id'], $grants);
        $exp = $has ? $grants[(int) $p['id']] : 0;
        $plugins[] = [
            'slug' => $p['slug'], 'name' => $p['name'], 'summary' => $p['summary'], 'description' => (string) $p['description'],
            'icon' => $p['icon'] !== '' ? main_url() . '/dashboard/storage/' . rawurlencode($p['icon']) : '',
            'price' => (int) $p['price'], 'price_type' => $p['price_type'], 'version' => $p['version'],
            'sha256' => $p['sha256'], 'size' => (int) $p['size'],
            'owned' => $free || ($has && ($exp === 0 || $exp > $now)), 'expires' => $free ? 0 : $exp, 'was_owned' => $has,
            'screenshots' => $shots, 'rating' => $stats[(int) $p['id']][0] ?? 0, 'reviews_count' => $stats[(int) $p['id']][1] ?? 0,
            'reviews' => $latest[(int) $p['id']] ?? [], 'my_review' => $mineRev[(int) $p['id']] ?? null, 'can_review' => $free || $has,
        ];
    }
    $p = (int) $lic['partner'] === 1 ? '1' : '0';
    $core = pb_core_release() !== '' ? ['version' => pb_core_release(), 'sha256' => (string) setting('core_sha_p' . $p), 'size' => (int) setting('core_size_p' . $p), 'notes' => (string) setting('core_notes')] : null;
    $invoices = [];
    foreach (db_rows('SELECT * FROM store_invoices WHERE license_id = ? ORDER BY id DESC LIMIT 100', 'i', [(int) $lic['id']]) as $iv) {
        $invoices[] = ['number' => $iv['number'], 'date' => (int) $iv['created_at'], 'item' => $iv['item'], 'amount' => (int) $iv['amount'], 'url' => pb_store_invoice_url($iv)];
    }
    return pb_license_sign($payload + ['kind' => 'store', 'core' => $core, 'plugins' => $plugins, 'invoices' => $invoices]);
}

/** Streams a plugin or dashboard update file to a copy allowed to have it. Returns an error text otherwise. */
function pb_store_download($key, $domain, $what, $slug)
{
    $check = pb_license_answer($key, $domain);
    $payload = json_decode((string) base64_decode($check['data']), true);
    if (($payload['status'] ?? '') !== 'active') {
        return 'license ' . ($payload['status'] ?? 'invalid');
    }
    $lic = db_rows('SELECT id, partner, lic_key FROM licenses WHERE lic_key = ?', 's', [$payload['key']])[0];
    if ($what === 'core') {
        if (pb_core_release() === '') {
            return 'no update';
        }
        $file = pb_store_dir('updates') . '/core-' . pb_core_release() . '-p' . ((int) $lic['partner'] === 1 ? '1' : '0') . '.zip';
        $name = 'update-' . pb_core_release() . '.zip';
    } else {
        $p = pb_slug_ok($slug) ? db_rows("SELECT * FROM plugins WHERE slug = ? AND status = 'live'", 's', [$slug]) : [];
        if (!$p) {
            return 'no such plugin';
        }
        $p = $p[0];
        $grants = pb_store_grants((int) $lic['id']);
        $free = $p['price_type'] === 'free' || (int) $p['price'] <= 0;
        $exp = $grants[(int) $p['id']] ?? -1;
        if (!$free && !($exp === 0 || $exp > time())) {
            return 'not bought';
        }
        $file = pb_store_dir('plugins') . '/' . basename($p['file']);
        $name = $p['slug'] . '-' . $p['version'] . '.zip';
        db_exec('UPDATE plugins SET downloads = downloads + 1 WHERE id = ?', 'i', [(int) $p['id']]);
    }
    if (!is_file($file)) {
        return 'file missing';
    }
    log_activity('store_download', $lic['lic_key'] . ' ' . $what . ' ' . $slug);
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    header('Content-Type: application/zip');
    header('Content-Disposition: attachment; filename="' . $name . '"');
    header('Content-Length: ' . filesize($file));
    readfile($file);
    exit;
}

/** Builds the dashboard update ZIPs (with and without partner panel) and makes them the latest version. */
function pb_store_publish_core($notes, &$error = '')
{
    require_once PB_ROOT . '/includes/package.php';
    $ver = date('Y.m.d.Hi');
    $dir = pb_store_dir('updates');
    foreach (['1', '0'] as $p) {
        $tmp = pb_package_build(['lic_key' => '', 'buyer_name' => '', 'partner' => (int) $p], $error, 'update', $ver);
        if ($tmp === '') {
            return '';
        }
        $dest = $dir . '/core-' . $ver . '-p' . $p . '.zip';
        if (!@rename($tmp, $dest)) {
            @copy($tmp, $dest);
            @unlink($tmp);
        }
        setting_save('core_sha_p' . $p, hash_file('sha256', $dest));
        setting_save('core_size_p' . $p, (string) filesize($dest));
    }
    $old = pb_core_release();
    setting_save('core_release', $ver);
    setting_save('core_notes', mb_substr(trim((string) $notes), 0, 1000));
    setting_save('core_released_at', (string) time());
    // Keep only the newest two versions.
    foreach (glob($dir . '/core-*.zip') ?: [] as $f) {
        if (strpos(basename($f), 'core-' . $ver . '-') !== 0 && ($old === '' || strpos(basename($f), 'core-' . $old . '-') !== 0)) {
            @unlink($f);
        }
    }
    log_activity('core_update_published', $ver);
    return $ver;
}

/** Marks a Razorpay plugin order paid and gives the plugin (once). Returns the plugin row or null. */
function plugin_order_activate($orderId, $paymentId)
{
    $o = db_rows("SELECT * FROM plugin_orders WHERE order_id = ? AND status = 'started'", 's', [(string) $orderId]);
    if (!$o) {
        return null;
    }
    $o = $o[0];
    if (db_exec("UPDATE plugin_orders SET status = 'paid', payment_id = ?, paid_at = ? WHERE id = ? AND status = 'started'", 'sii', [(string) $paymentId, time(), (int) $o['id']]) === 0) {
        return null;
    }
    $p = db_rows('SELECT * FROM plugins WHERE id = ?', 'i', [(int) $o['plugin_id']]);
    $l = db_rows('SELECT * FROM licenses WHERE id = ?', 'i', [(int) $o['license_id']]);
    if (!$p || !$l) {
        return null;
    }
    $exp = pb_store_grant((int) $o['license_id'], (int) $o['plugin_id'], (string) $o['price_type']);
    $span = ['month' => '1 month', 'year' => '1 year'][(string) $o['price_type']] ?? 'one time';
    $inv = pb_store_invoice_create((int) $o['license_id'], 'Plugin: ' . $p[0]['name'] . ' (' . $span . ')', (int) $o['amount'], 'Razorpay', (string) $paymentId, (int) $o['id']);
    if (filter_var($l[0]['buyer_email'], FILTER_VALIDATE_EMAIL)) {
        pb_send_mail($l[0]['buyer_email'], 'Payment received: ' . $p[0]['name'],
            '<p>Thank you! <b>' . e($p[0]['name']) . '</b> is now yours' . ($exp ? ' until ' . e(fmt_date($exp)) : '') . '. Open your dashboard &gt; Plugin store and click Install.</p>'
            . '<p>Invoice ' . e($inv['number']) . ': <a href="' . e(pb_store_invoice_url($inv)) . '">view / print</a></p>');
    }
    log_activity('plugin_sold', $p[0]['name'] . ' · ' . $l[0]['lic_key'] . ' · ₹' . (int) $o['amount'] . ' · ' . $paymentId);
    $admin = (string) (setting('payment_alert_email') ?: setting('login_alert_email'));
    if (filter_var($admin, FILTER_VALIDATE_EMAIL)) {
        pb_send_mail($admin, 'Plugin sold: ' . $p[0]['name'] . ' ₹' . (int) $o['amount'] . ' to ' . $l[0]['buyer_name'],
            '<p><b>' . e($l[0]['buyer_name']) . '</b> (' . e($l[0]['lic_key']) . ', ' . e($l[0]['domain'] ?: 'no website yet') . ') bought <b>' . e($p[0]['name']) . '</b>.</p><p>Razorpay payment ' . e($paymentId) . '. It is switched on for them automatically.</p>');
    }
    return $p[0];
}

/* ============================ Sold copy (buyer) ============================ */

function pb_core_version()
{
    $v = is_file(PB_ROOT . '/version.json') ? json_decode((string) file_get_contents(PB_ROOT . '/version.json'), true) : null;
    return (string) ($v['core'] ?? '0');
}

/** POSTs to the store. $saveTo: write the body to this file (downloads). Returns the body / true, or false. */
function pb_store_call($action, array $extra = [], $saveTo = '')
{
    $info = pb_license_info();
    $server = rtrim((string) ($info['server'] ?? ''), '/');
    if ($server === '' || !function_exists('curl_init')) {
        return false;
    }
    $post = http_build_query(['action' => $action, 'key' => (string) ($info['key'] ?? ''), 'domain' => pb_license_host(), 'version' => pb_core_version()] + $extra);
    $ch = curl_init($server . '/api/license.php');
    $opts = [CURLOPT_POST => true, CURLOPT_POSTFIELDS => $post, CURLOPT_TIMEOUT => $saveTo !== '' ? 300 : 15, CURLOPT_CONNECTTIMEOUT => 8,
        CURLOPT_USERAGENT => 'Mozilla/5.0 (dashboard store)', CURLOPT_FOLLOWLOCATION => false];
    $fh = null;
    if ($saveTo !== '') {
        $fh = fopen($saveTo, 'wb');
        $opts[CURLOPT_FILE] = $fh;
    } else {
        $opts[CURLOPT_RETURNTRANSFER] = true;
    }
    curl_setopt_array($ch, $opts);
    $res = curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $type = (string) curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
    curl_close($ch);
    if ($fh) {
        fclose($fh);
        if ($code !== 200 || stripos($type, 'zip') === false) {
            $GLOBALS['pb_store_error'] = trim(substr((string) @file_get_contents($saveTo), 0, 200));
            @unlink($saveTo);
            return false;
        }
        return true;
    }
    return $code === 200 ? (string) $res : false;
}

/**
 * The signed store list (dashboard update + plugins) for this copy. Cached; asks the store at most
 * once a day by itself, or now with $force. Returns the payload array or null.
 */
function pb_store_info($force = false)
{
    $host = pb_license_host();
    $key = (string) (pb_license_info()['key'] ?? '');
    $read = function ($tok) use ($host, $key) {
        if (!is_array($tok) || !pb_license_sig_ok($tok['raw'] ?? '', $tok['sig'] ?? '')) {
            return null;
        }
        $p = json_decode((string) base64_decode((string) $tok['raw']), true);
        return is_array($p) && ($p['kind'] ?? '') === 'store' && ($p['key'] ?? '') === $key && ($p['asked_domain'] ?? '') === $host ? $p : null;
    };
    $payload = $read(json_decode((string) setting('store_token'), true));
    $stale = !$payload || time() - (int) ($payload['ts'] ?? 0) > 86400;
    if ($force || ($stale && time() - (int) setting('store_try_at') > 600)) {
        setting_save('store_try_at', (string) time());
        $body = pb_store_call('store');
        $j = $body !== false ? json_decode($body, true) : null;
        if (is_array($j) && isset($j['data'], $j['sig'])) {
            $fresh = $read(['raw' => $j['data'], 'sig' => $j['sig']]);
            if ($fresh) {
                setting_save('store_token', json_encode(['raw' => $j['data'], 'sig' => $j['sig']]));
                $payload = $fresh;
            } else {
                $p = json_decode((string) base64_decode((string) $j['data']), true);
                $GLOBALS['pb_store_error'] = 'The store said: license ' . (string) ($p['status'] ?? 'not valid') . '.';
            }
        }
    }
    return $payload;
}

/** {slug: {version, active, name, menu}} of the plugins installed in this copy. */
function pb_plugins_installed()
{
    $j = json_decode((string) setting('plugins_installed'), true);
    return is_array($j) ? $j : [];
}

function pb_plugins_save(array $list)
{
    setting_save('plugins_installed', json_encode($list, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
}

/** May this copy run the plugin now (bought, subscription not ended)? */
function pb_plugin_allowed($slug, $info = null)
{
    $info = $info ?: pb_store_info();
    foreach ((array) ($info['plugins'] ?? []) as $p) {
        if ($p['slug'] === $slug) {
            return !empty($p['owned']) && ((int) $p['expires'] === 0 || (int) $p['expires'] > time());
        }
    }
    return false;
}

/**
 * Extracts $zipFile into $dest. $skip: function(name) => true to leave a file out. Returns '' or the error.
 * Two steps, so a full disk or a missing write right changes nothing: first every file is written next to
 * its place as "<name>.pbnew", then they are moved in (copied over when a file is in use, e.g. on Windows).
 */
function pb_safe_extract($zipFile, $dest, $skip = null)
{
    $zip = new ZipArchive();
    if ($zip->open($zipFile) !== true) {
        return 'The downloaded file is not a ZIP.';
    }
    for ($i = 0; $i < $zip->numFiles; $i++) {
        if (!pb_zip_name_ok($zip->getNameIndex($i))) {
            $zip->close();
            return 'Unsafe file name in the package.';
        }
    }
    $staged = [];
    $fail = '';
    for ($i = 0; $i < $zip->numFiles; $i++) {
        $name = $zip->getNameIndex($i);
        if (substr($name, -1) === '/' || ($skip && $skip($name))) {
            continue;
        }
        $target = $dest . '/' . $name;
        if (!is_dir(dirname($target)) && !@mkdir(dirname($target), 0755, true)) {
            $fail = 'Cannot make the folder ' . dirname($name) . ' (no write access).';
            break;
        }
        $data = $zip->getFromIndex($i);
        if ($data === false || @file_put_contents($target . '.pbnew', $data) === false) {
            $fail = 'Cannot write ' . $name . ' (no write access or the disk is full).';
            break;
        }
        $staged[$target] = $name;
    }
    $zip->close();
    if ($fail !== '') {
        foreach ($staged as $target => $name) {
            @unlink($target . '.pbnew');
        }
        return $fail . ' Nothing was changed.';
    }
    $bad = [];
    foreach ($staged as $target => $name) {
        if (@rename($target . '.pbnew', $target)) {
            continue;
        }
        if (@copy($target . '.pbnew', $target)) {
            @unlink($target . '.pbnew');
            continue;
        }
        @unlink($target . '.pbnew');
        $bad[] = $name;
    }
    if (function_exists('opcache_reset')) {
        @opcache_reset();
    }
    return $bad ? 'Some files could not be replaced: ' . implode(', ', array_slice($bad, 0, 5)) . '. Please try again.' : '';
}

/** Downloads and checks one store file against the signed sha256. Returns the temp file or '' with $error. */
function pb_store_fetch($what, $slug, $sha, &$error = '')
{
    $tmp = tempnam(sys_get_temp_dir(), 'pbst');
    if (!pb_store_call('download', ['what' => $what, 'slug' => $slug], $tmp)) {
        $error = 'Download failed' . (!empty($GLOBALS['pb_store_error']) ? ': ' . $GLOBALS['pb_store_error'] : '.');
        @unlink($tmp);
        return '';
    }
    if ($sha === '' || !hash_equals((string) $sha, hash_file('sha256', $tmp))) {
        $error = 'The downloaded file did not match the signed version. Nothing was changed.';
        @unlink($tmp);
        return '';
    }
    return $tmp;
}

/** Installs (or updates) a plugin from the store. Returns '' or the error. */
function pb_plugin_install($slug)
{
    $info = pb_store_info(true);
    $p = null;
    foreach ((array) ($info['plugins'] ?? []) as $x) {
        if ($x['slug'] === $slug) {
            $p = $x;
        }
    }
    if (!$p) {
        return 'This plugin is not in the store.';
    }
    if (empty($p['owned'])) {
        return 'Please buy this plugin first.';
    }
    $err = '';
    $tmp = pb_store_fetch('plugin', $slug, (string) $p['sha256'], $err);
    if ($tmp === '') {
        return $err;
    }
    $base = PB_ROOT . '/plugins';
    if (!is_dir($base)) {
        @mkdir($base, 0755, true);
    }
    $new = $base . '/.new-' . $slug;
    pb_rmdir($new);
    $err = pb_safe_extract($tmp, $new);
    @unlink($tmp);
    if ($err !== '') {
        pb_rmdir($new);
        return $err;
    }
    $man = json_decode((string) @file_get_contents($new . '/plugin.json'), true) ?: [];
    pb_rmdir($base . '/' . $slug);
    if (!@rename($new, $base . '/' . $slug)) {
        return 'Cannot move the plugin into place (no write access).';
    }
    $list = pb_plugins_installed();
    $menu = [];
    foreach ((array) ($man['menu'] ?? []) as $m) {
        if (preg_match('/^[a-z0-9-]{1,40}$/', (string) ($m['page'] ?? ''))) {
            $menu[] = ['page' => $m['page'], 'icon' => preg_replace('/[^a-z0-9 -]/', '', (string) ($m['icon'] ?? 'ri-plug-line')), 'label' => mb_substr((string) ($m['label'] ?? $p['name']), 0, 40)];
        }
    }
    $list[$slug] = ['version' => (string) $p['version'], 'active' => 1, 'name' => (string) $p['name'], 'menu' => $menu];
    pb_plugins_save($list);
    log_activity('plugin_installed', $slug . ' ' . $p['version']);
    return '';
}

function pb_plugin_remove($slug)
{
    $list = pb_plugins_installed();
    unset($list[$slug]);
    pb_plugins_save($list);
    if (pb_slug_ok($slug)) {
        pb_rmdir(PB_ROOT . '/plugins/' . $slug);
    }
    log_activity('plugin_removed', $slug);
}

/** Installs the newest dashboard version over this copy (your data, logo, settings and plugins stay). */
function pb_core_update()
{
    $info = pb_store_info(true);
    $core = $info['core'] ?? null;
    if (!$core || version_compare((string) $core['version'], pb_core_version(), '<=')) {
        return 'You already have the newest version.';
    }
    $err = '';
    $tmp = pb_store_fetch('core', '', (string) $core['sha256'], $err);
    if ($tmp === '') {
        return $err;
    }
    $keep = '#^(config\.php|license\.json|manifest\.json|favicon\.ico|robots\.txt|install\.php|assets/icons/|private/|logs/|plugins/|dashboard/storage/|partner/storage/)#';
    $err = pb_safe_extract($tmp, PB_ROOT, function ($name) use ($keep) {
        return (bool) preg_match($keep, $name);
    });
    @unlink($tmp);
    if ($err !== '') {
        return $err;
    }
    log_activity('core_updated', (string) $core['version']);
    return '';
}

function pb_rmdir($dir)
{
    if (!is_dir($dir)) {
        return;
    }
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
    foreach ($it as $f) {
        $f->isDir() && !$f->isLink() ? @rmdir($f->getPathname()) : @unlink($f->getPathname());
    }
    @rmdir($dir);
}

/** Loads the plugins this copy has bought and switched on (each plugin.php registers its hooks). */
function pb_plugins_boot()
{
    if (!pb_licensed() || defined('PB_INSTALLING')) {
        return;
    }
    $list = pb_plugins_installed();
    if (!$list) {
        return;
    }
    $info = pb_store_info();
    foreach ($list as $slug => $p) {
        $file = PB_ROOT . '/plugins/' . $slug . '/plugin.php';
        if (empty($p['active']) || !pb_slug_ok($slug) || !is_file($file) || !pb_plugin_allowed($slug, $info)) {
            continue;
        }
        $GLOBALS['pb_plugins_running'][$slug] = true;
        try {
            (function () use ($file) {
                include $file;
            })();
        } catch (Throwable $e) {
            error_log('[plugin] ' . $slug . ' failed to load: ' . $e->getMessage());
        }
    }
    pb_fire('init');
}

/** Menu items of running plugins, for the dashboard menu. */
function pb_plugin_menu()
{
    $items = [];
    foreach (pb_plugins_installed() as $slug => $p) {
        if (empty($GLOBALS['pb_plugins_running'][$slug])) {
            continue;
        }
        foreach ((array) ($p['menu'] ?? []) as $m) {
            $items[] = ['plugin?p=' . rawurlencode($slug) . '&v=' . rawurlencode($m['page']), $m['icon'] ?: 'ri-plug-line', $m['label']];
        }
    }
    return $items;
}

/** A small working example plugin (ZIP bytes), for the Super Admin to start from. */
function pb_sample_plugin_zip()
{
    $files = [
        'plugin.json' => json_encode(['slug' => 'hello-notes', 'name' => 'Hello notes', 'version' => '1.0.0',
            'menu' => [['page' => 'index', 'icon' => 'ri-sticky-note-line', 'label' => 'Notes']]], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES),
        'plugin.php' => "<?php\n/* Runs on every dashboard page. Register hooks here. */\npb_on('home_widgets', function () {\n    \$note = (string) pb_plugin_get('hello-notes', 'note');\n    echo '<div class=\"card\"><div class=\"card-body\"><h6 class=\"mb-1\"><i class=\"ri-sticky-note-line\"></i> Note</h6><p class=\"mb-0 text-muted\">'\n        . (\$note !== '' ? nl2br(e(\$note)) : 'No note yet. Open Notes in the menu.') . '</p></div></div>';\n});\n\n// Runs every 5 minutes with cron.php\npb_on('cron', function () {\n});\n",
        'pages/index.php' => "<?php\n/* dashboard/plugin?p=hello-notes&v=index - runs before the page header, so it can save and redirect. */\nif ((\$_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {\n    pb_plugin_set('hello-notes', 'note', mb_substr((string) (\$_POST['note'] ?? ''), 0, 2000));\n    flash('success', 'Note saved.');\n    safe_redirect(app_url('plugin') . '?p=hello-notes&v=index');\n}\n\$pageTitle = 'Notes';\n?>\n<div class=\"card\"><div class=\"card-body\">\n    <form method=\"post\">\n        <label class=\"form-label\">A note for the home page</label>\n        <textarea name=\"note\" class=\"form-control mb-2\" rows=\"4\"><?= e((string) pb_plugin_get('hello-notes', 'note')) ?></textarea>\n        <button class=\"btn btn-primary\">Save</button>\n    </form>\n</div></div>\n",
        'README.txt' => "HOW A PLUGIN WORKS\n==================\nplugin.json   slug (small letters, numbers, -), name, version, menu items (page, icon, label)\nplugin.php    runs on every dashboard page. Use:\n                pb_on('init', fn)          after all plugins loaded\n                pb_on('home_widgets', fn)  echo a card on the dashboard home\n                pb_on('cron', fn)          every 5 minutes (cron.php)\n                pb_plugin_get / pb_plugin_set(slug, key, value)  saved values\n              and every dashboard helper: db_rows, db_value, db_exec, e, flash, safe_redirect, app_url, current_user_id ...\npages/X.php   a page at dashboard/plugin?p=SLUG&v=X (logged-in owner only). Set \$pageTitle. It runs\n              before the page header, so it can handle a form and redirect.\nassets/       pictures, CSS and JS: main_url() . '/plugins/SLUG/assets/...'\n              (every other file of the plugin is blocked from the browser)\nNew version: raise \"version\" in plugin.json and upload the ZIP again on Super Admin > Plugins.\nCode must run on PHP 7.2 and newer.\n",
    ];
    $tmp = tempnam(sys_get_temp_dir(), 'pbsm');
    $zip = new ZipArchive();
    $zip->open($tmp, ZipArchive::OVERWRITE);
    foreach ($files as $n => $c) {
        $zip->addFromString($n, $c);
    }
    $zip->close();
    $data = (string) file_get_contents($tmp);
    @unlink($tmp);
    return $data;
}

/* ===================== PrimeBzr: invoices, reviews, buyer mails ===================== */

/**
 * Makes an invoice for any sale. $d: license_id, user_id, order_id, bill_name, bill_email, bill_phone,
 * bill_address, bill_gstin, items [[description, qty, rate], ...], paid_via, ref, note, date (timestamp),
 * status (paid / unpaid). Returns the invoice row.
 */
function pb_invoice_create(array $d)
{
    $items = [];
    $total = 0.0;
    foreach ((array) ($d['items'] ?? []) as $it) {
        $desc = mb_substr(trim((string) ($it[0] ?? '')), 0, 200);
        $qty = max(0, round((float) ($it[1] ?? 1), 2));
        $rate = max(0, round((float) ($it[2] ?? 0), 2));
        if ($desc === '' || $qty <= 0) {
            continue;
        }
        $items[] = [$desc, $qty, $rate];
        $total += $qty * $rate;
    }
    $token = bin2hex(random_bytes(16));
    $s = function ($k, $len) use ($d) {
        return mb_substr(trim((string) ($d[$k] ?? '')), 0, $len);
    };
    db_exec('INSERT INTO store_invoices (license_id, user_id, plugin_order_id, item, amount, paid_via, ref, note, token, created_at, created_by, bill_name, bill_email, bill_phone, bill_address, bill_gstin, items_json, invoice_date, status)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', 'iiisissssiissssssis', [
        (int) ($d['license_id'] ?? 0), (int) ($d['user_id'] ?? 0), (int) ($d['order_id'] ?? 0),
        $items ? mb_substr($items[0][0] . (count($items) > 1 ? ' + ' . (count($items) - 1) . ' more' : ''), 0, 200) : '',
        (int) round($total), $s('paid_via', 40), $s('ref', 80), $s('note', 300), $token, time(), (int) current_user_id(),
        $s('bill_name', 150), $s('bill_email', 190), $s('bill_phone', 40), $s('bill_address', 400), strtoupper($s('bill_gstin', 20)),
        json_encode($items, JSON_UNESCAPED_UNICODE), (int) ($d['date'] ?? 0) ?: time(), ($d['status'] ?? 'paid') === 'unpaid' ? 'unpaid' : 'paid',
    ]);
    global $conn;
    $id = (int) $conn->insert_id;
    db_exec('UPDATE store_invoices SET number = ?, payment_id = ?, currency = ? WHERE id = ?', 'sisi', [(string) (setting('invoice_prefix') ?: 'INV') . '-' . date('Y') . '-' . sprintf('%04d', $id),
        (int) ($d['payment_id'] ?? 0), strtoupper(substr((string) ($d['currency'] ?? '') ?: 'INR', 0, 3)), $id]);
    return db_rows('SELECT * FROM store_invoices WHERE id = ?', 'i', [$id])[0];
}

/** Invoice for a sold copy (dashboard or plugin): the buyer of the license is the customer. */
function pb_store_invoice_create($licenseId, $item, $amount, $via, $ref = '', $orderId = 0, $note = '')
{
    $l = db_rows('SELECT * FROM licenses WHERE id = ?', 'i', [(int) $licenseId]);
    $l = $l ? $l[0] : [];
    return pb_invoice_create(['license_id' => $licenseId, 'order_id' => $orderId, 'items' => [[$item, 1, $amount]], 'paid_via' => $via, 'ref' => $ref, 'note' => $note,
        'bill_name' => $l['buyer_name'] ?? '', 'bill_email' => $l['buyer_email'] ?? '', 'bill_phone' => $l['buyer_phone'] ?? '']);
}

/** Mails an invoice link to its customer. */
function pb_invoice_mail(array $inv)
{
    if (!filter_var($inv['bill_email'], FILTER_VALIDATE_EMAIL)) {
        return false;
    }
    $paid = $inv['status'] !== 'unpaid';
    $ok = pb_send_mail($inv['bill_email'], 'Invoice ' . $inv['number'] . ' from ' . (setting('invoice_name') ?: setting('site_name')),
        '<p>Hi ' . e(strtok((string) $inv['bill_name'], ' ') ?: 'there') . ',</p><p>' . ($paid ? 'Thank you for your payment of' : 'Here is your invoice for') . ' <b>' . e(fmt_money((int) $inv['amount'], (string) ($inv['currency'] ?? '') ?: 'INR')) . '</b>.</p>'
        . '<p><a href="' . e(pb_store_invoice_url($inv)) . '">View / print invoice ' . e($inv['number']) . '</a></p>');
    if ($ok) {
        db_exec('UPDATE store_invoices SET mailed_at = ? WHERE id = ?', 'ii', [time(), (int) $inv['id']]);
    }
    return $ok;
}

/** Invoice of an approved plan payment (payments row): the one already made, else a new one. */
function pb_payment_invoice($paymentId)
{
    $inv = db_rows('SELECT * FROM store_invoices WHERE payment_id = ? ORDER BY id LIMIT 1', 'i', [(int) $paymentId]);
    if ($inv) {
        return $inv[0];
    }
    $pay = db_rows('SELECT * FROM payments WHERE id = ? AND status = 1', 'i', [(int) $paymentId]);
    if (!$pay) {
        return null;
    }
    $pay = $pay[0];
    $u = db_rows('SELECT id, name, phone, company FROM loginadmin WHERE email = ?', 's', [$pay['email']]);
    $u = $u ? $u[0] : ['id' => 0, 'name' => '', 'phone' => '', 'company' => ''];
    $plan = (string) $pay['plan'];
    $days = function_exists('plan_days_for') ? (int) plan_days_for($plan) : ($plan === 'pro' ? 365 : 30);
    $renew = (int) db_value('SELECT COUNT(*) FROM payments WHERE email = ? AND status = 1 AND id < ?', 'si', [$pay['email'], (int) $pay['id']]) > 0;
    $name = (plan_names()[$plan] ?? ucfirst($plan)) . ' plan ' . ($renew ? 'renewal' : 'subscription') . ' (' . ($days >= 365 ? round($days / 365) . ' year' : $days . ' days') . ')';
    $ts = (int) $pay['timestamp'] ?: time();
    return pb_invoice_create([
        'user_id' => (int) $u['id'], 'payment_id' => (int) $pay['id'], 'currency' => (string) $pay['currency'],
        'items' => [[$name, 1, (int) $pay['amount']]], 'date' => $ts,
        'bill_name' => $u['name'] !== '' ? $u['name'] : $pay['email'], 'bill_email' => $pay['email'], 'bill_phone' => (string) $u['phone'],
        'bill_address' => (string) $u['company'],
        'paid_via' => $pay['gateway'] !== '' ? ucfirst($pay['gateway']) : 'UPI', 'ref' => (string) $pay['payment_id'],
    ]);
}

function pb_store_invoice_url(array $inv)
{
    return main_url() . '/store-invoice?n=' . rawurlencode($inv['number']) . '&t=' . $inv['token'];
}

/** Saves (or changes) a buyer's review of a plugin they own. Returns '' or the error. */
function pb_store_review($key, $domain, $slug, $stars, $body)
{
    $check = pb_license_answer($key, $domain);
    $payload = json_decode((string) base64_decode($check['data']), true);
    if (($payload['status'] ?? '') !== 'active') {
        return 'license not valid';
    }
    $lic = db_rows('SELECT id FROM licenses WHERE lic_key = ?', 's', [$payload['key']])[0];
    $p = pb_slug_ok($slug) ? db_rows("SELECT * FROM plugins WHERE slug = ? AND status = 'live'", 's', [$slug]) : [];
    if (!$p) {
        return 'no such plugin';
    }
    $p = $p[0];
    $free = $p['price_type'] === 'free' || (int) $p['price'] <= 0;
    if (!$free && !array_key_exists((int) $p['id'], pb_store_grants((int) $lic['id']))) {
        return 'Only buyers of this plugin can review it.';
    }
    $stars = max(1, min(5, (int) $stars));
    $body = mb_substr(trim(strip_tags((string) $body)), 0, 1000);
    $now = time();
    $cur = db_value('SELECT id FROM plugin_reviews WHERE license_id = ? AND plugin_id = ?', 'ii', [(int) $lic['id'], (int) $p['id']]);
    if ($cur) {
        db_exec('UPDATE plugin_reviews SET stars = ?, body = ?, updated_at = ? WHERE id = ?', 'isii', [$stars, $body, $now, (int) $cur]);
    } else {
        db_exec("INSERT INTO plugin_reviews (license_id, plugin_id, stars, body, status, created_at, updated_at) VALUES (?, ?, ?, ?, 'show', ?, ?)", 'iiisii', [(int) $lic['id'], (int) $p['id'], $stars, $body, $now, $now]);
        log_activity('plugin_review', $p['name'] . ' ' . $stars . '★');
    }
    return '';
}

/** Short mail to every active sold copy with a buyer e-mail. Returns how many were sent. */
function pb_store_mail_buyers($subject, $html)
{
    $n = 0;
    foreach (db_rows("SELECT buyer_name, buyer_email FROM licenses WHERE status = 'active' AND buyer_email <> '' ORDER BY id LIMIT 500") as $l) {
        if (!filter_var($l['buyer_email'], FILTER_VALIDATE_EMAIL)) {
            continue;
        }
        $hi = '<p>Hi ' . e(strtok((string) $l['buyer_name'], ' ') ?: 'there') . ',</p>';
        if (pb_send_mail($l['buyer_email'], $subject, $hi . $html . '<p style="color:#6b7280;font-size:13px">Open your dashboard &gt; Plugin store.</p>')) {
            $n++;
        }
    }
    return $n;
}
