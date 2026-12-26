<?php
/**
 * PrimeBzr application core.
 *
 * Loaded by dashboard/db.php and partner/db.php on every request. Provides:
 *  - configuration loading (config.php)
 *  - error handling / logging
 *  - hardened sessions and security headers
 *  - automatic CSRF protection for every POST request
 *  - database connection ($conn)
 *  - escaping, validation, upload and HTML-sanitising helpers
 *
 * Compatible with PHP 7.2+.
 */

if (defined('PB_CORE_LOADED')) {
    return;
}
define('PB_CORE_LOADED', true);
defined('PB_ROOT') || define('PB_ROOT', dirname(__DIR__));
if (!defined('APP_CONTEXT')) {
    define('APP_CONTEXT', 'main'); // 'main' or 'partner'
}

/* ------------------------------------------------------------------ */
/* Configuration                                                       */
/* ------------------------------------------------------------------ */

function app_config($key = null, $default = null)
{
    static $config = null;
    if ($config === null) {
        $file = PB_ROOT . '/config.php';
        if (!is_file($file)) {
            http_response_code(500);
            exit('Configuration missing: copy config.sample.php to config.php (or run run.bat).');
        }
        $config = require $file;
        if (!is_array($config)) {
            $config = [];
        }
    }
    if ($key === null) {
        return $config;
    }
    return array_key_exists($key, $config) ? $config[$key] : $default;
}

function is_production()
{
    return app_config('env', 'production') !== 'local';
}

/* ------------------------------------------------------------------ */
/* Errors                                                              */
/* ------------------------------------------------------------------ */

date_default_timezone_set('Asia/Kolkata');
error_reporting(E_ALL);
ini_set('display_errors', is_production() ? '0' : '1');
ini_set('log_errors', '1');
if (is_dir(PB_ROOT . '/logs') && is_writable(PB_ROOT . '/logs')) {
    ini_set('error_log', PB_ROOT . '/logs/php-error.log');
}

set_exception_handler(function ($e) {
    error_log('[PrimeBzr] Uncaught ' . get_class($e) . ': ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
    if (!headers_sent()) {
        http_response_code(500);
    }
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    if (is_production()) {
        echo 'Something went wrong. Please try again later.';
    } else {
        echo '<pre>' . htmlspecialchars((string) $e, ENT_QUOTES, 'UTF-8') . '</pre>';
    }
    exit;
});

/* ------------------------------------------------------------------ */
/* URLs                                                                */
/* ------------------------------------------------------------------ */

function request_is_https()
{
    if (!empty($_SERVER['HTTPS']) && strtolower($_SERVER['HTTPS']) !== 'off') {
        return true;
    }
    if (isset($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443) {
        return true;
    }
    return isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower($_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https';
}

/** Detects the public URL of a directory from the current request. */
function detect_url_for_dir($dir)
{
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    if (!preg_match('/^[a-z0-9.\-:\[\]]+$/i', $host)) {
        $host = 'localhost';
    }
    $scheme = request_is_https() ? 'https' : 'http';
    $docRoot = isset($_SERVER['DOCUMENT_ROOT']) ? realpath($_SERVER['DOCUMENT_ROOT']) : false;
    $dir = realpath($dir);
    $path = '';
    if ($docRoot && $dir) {
        $docRoot = rtrim(str_replace('\\', '/', $docRoot), '/');
        $dir = rtrim(str_replace('\\', '/', $dir), '/');
        if (stripos($dir, $docRoot) === 0) {
            $path = substr($dir, strlen($docRoot));
        }
    }
    $path = implode('/', array_map('rawurlencode', explode('/', $path)));
    return $scheme . '://' . $host . rtrim($path, '/');
}

/** Public URL of the main website (no trailing slash). */
function main_url()
{
    static $url = null;
    if ($url === null) {
        $url = rtrim((string) app_config('base_url', ''), '/');
        if ($url === '') {
            $url = detect_url_for_dir(PB_ROOT);
        }
    }
    return $url;
}

/** Public URL of the partner panel (no trailing slash). */
function partner_url()
{
    static $url = null;
    if ($url === null) {
        $url = rtrim((string) app_config('partner_url', ''), '/');
        if ($url === '') {
            $url = main_url() . '/partner';
        }
    }
    return $url;
}

/**
 * Base address of the phone app (PWA). The website, dashboard and partner panel are
 * ONE app with one manifest and one service worker, so people install it only once.
 * (Only if the partner panel was moved to another domain does it get its own.)
 */
function app_base()
{
    $main = main_url();
    return (APP_CONTEXT === 'partner' && strpos(partner_url() . '/', $main . '/') !== 0) ? partner_url() : $main;
}

if (!function_exists('base_url')) {
    /** Base URL of the current application (main site or partner panel). */
    function base_url()
    {
        return APP_CONTEXT === 'partner' ? partner_url() : main_url();
    }
}

/** URL of a page inside the current panel (dashboard or partner). */
function app_url($path = '')
{
    $path = ltrim((string) $path, '/');
    return APP_CONTEXT === 'partner' ? partner_url() . '/' . $path : main_url() . '/dashboard/' . $path;
}

/** URL of an uploaded file (logos, blog images). Always served from the main site. */
function storage_url($file)
{
    $file = (string) $file;
    if (preg_match('#^screens/([a-z0-9-]+\.webp)$#', $file, $m)) {
        return main_url() . '/assets/img/screens/' . $m[1]; // built-in dashboard screenshot (blog images)
    }
    return main_url() . '/dashboard/storage/' . rawurlencode(basename($file));
}

/* ------------------------------------------------------------------ */
/* Security headers                                                    */
/* ------------------------------------------------------------------ */

if (!headers_sent()) {
    header_remove('X-Powered-By');
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
    header("Content-Security-Policy: frame-ancestors 'self'; object-src 'none'; base-uri 'self'");
    if (request_is_https()) {
        header('Strict-Transport-Security: max-age=31536000');
    }
}

// Same folder typed with other capital letters (e.g. /primebzr_9_may_2025 on a phone):
// Windows still opens it, but the app (service worker) and cookies need the exact path.
if (PHP_SAPI !== 'cli' && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
    $pbBase = (string) parse_url(main_url(), PHP_URL_PATH);
    $pbUri = (string) ($_SERVER['REQUEST_URI'] ?? '');
    if ($pbBase !== '' && strncasecmp($pbUri, $pbBase, strlen($pbBase)) === 0 && strncmp($pbUri, $pbBase, strlen($pbBase)) !== 0) {
        header('Location: ' . $pbBase . substr($pbUri, strlen($pbBase)), true, 301);
        exit;
    }
}

/* ------------------------------------------------------------------ */
/* Session                                                             */
/* ------------------------------------------------------------------ */

if (session_status() === PHP_SESSION_NONE) {
    // Separate cookie for the partner panel so a partner session can never
    // be used on the owner dashboard (matters when both share one host).
    session_name(APP_CONTEXT === 'partner' ? 'PBPARTNERSESS' : 'PHPSESSID');
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.cookie_httponly', '1');
    if (PHP_VERSION_ID >= 70300) {
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'secure'   => request_is_https(),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    } else {
        session_set_cookie_params(0, '/; samesite=Lax', '', request_is_https(), true);
    }
    session_start();
}

// Idle timeout for logged-in users.
$pbIdle = (int) app_config('session_idle_timeout', 7200);
if (!empty($_SESSION['user']['id']) && $pbIdle > 0) {
    if (isset($_SESSION['last_activity']) && time() - $_SESSION['last_activity'] > $pbIdle) {
        $_SESSION = [];
        session_regenerate_id(true);
    }
}
$_SESSION['last_activity'] = time();
unset($pbIdle);

/** Call right after a successful login: prevents session fixation. */
function login_session_start(array $user)
{
    session_regenerate_id(true);
    unset($_SESSION['cached_permissions']);
    $_SESSION['user'] = $user;
    $_SESSION['user_agent'] = $_SERVER['HTTP_USER_AGENT'] ?? '';
    $_SESSION['last_regenerate'] = time();
    $_SESSION['last_activity'] = time();
}

/** $forget = false keeps the "keep me logged in" cookie (used when only the session is reset). */
function logout_session($forget = true)
{
    if ($forget && function_exists('twofa_keep_clear')) {
        twofa_keep_clear(APP_CONTEXT === 'partner' ? 'partner' : 'user');
    }
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

/* ------------------------------------------------------------------ */
/* CSRF                                                                */
/* ------------------------------------------------------------------ */

function csrf_token()
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field()
{
    return '<input type="hidden" name="csrf_token" value="' . csrf_token() . '">';
}

function csrf_is_valid()
{
    $sent = $_POST['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    return is_string($sent) && $sent !== '' && !empty($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $sent);
}

/**
 * Output filter: adds the CSRF token to every POST form, a <meta> tag in <head>
 * and a tiny script that sends the token with jQuery AJAX and fetch() requests.
 */
function pb_output_filter($html)
{
    if ($html === '' || stripos($html, '<') === false) {
        return $html;
    }
    foreach (headers_list() as $h) {
        if (stripos($h, 'Content-Type:') === 0 && stripos($h, 'text/html') === false) {
            return $html;
        }
    }
    $token = csrf_token();
    $html = preg_replace_callback('/<form\b[^>]*>/i', function ($m) use ($token) {
        if (!preg_match('/\bmethod\s*=\s*["\']?post/i', $m[0])) {
            return $m[0];
        }
        return $m[0] . '<input type="hidden" name="csrf_token" value="' . $token . '">';
    }, $html);
    if (stripos($html, '</head>') !== false && stripos($html, 'name="csrf-token"') === false) {
        $html = preg_replace('/<\/head>/i', '<meta name="csrf-token" content="' . $token . '">' . "\n</head>", $html, 1);
    }
    if (stripos($html, '</body>') !== false) {
        $js = '<script>(function(){var t=' . json_encode($token) . ';'
            . 'function s(){if(window.jQuery&&jQuery.ajaxSetup){jQuery.ajaxSetup({headers:{"X-CSRF-Token":t}});}}s();'
            . 'document.addEventListener("DOMContentLoaded",s);'
            . 'if(window.fetch){var f=window.fetch;window.fetch=function(u,o){o=o||{};var h=new Headers(o.headers||{});'
            . 'if(!h.has("X-CSRF-Token")){h.set("X-CSRF-Token",t);}o.headers=h;return f.call(this,u,o);};}})();</script>';
        $pos = strripos($html, '</body>');
        $html = substr($html, 0, $pos) . $js . substr($html, $pos);
    }
    return $html;
}
ob_start('pb_output_filter');

// Every POST must carry a valid token.
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && !defined('PB_SKIP_CSRF') && !csrf_is_valid()) {
    http_response_code(403);
    $isAjax = strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest';
    if ($isAjax || stripos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false) {
        header('Content-Type: application/json');
        echo json_encode(['status' => 'error', 'message' => 'Session expired. Please refresh the page and try again.']);
    } else {
        echo 'Session expired or invalid request. Please go back, refresh the page and try again.';
    }
    exit;
}

/* ------------------------------------------------------------------ */
/* Database                                                            */
/* ------------------------------------------------------------------ */

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
try {
    $conn = new mysqli(
        app_config('db_host', 'localhost'),
        app_config('db_user', 'root'),
        app_config('db_pass', ''),
        app_config('db_name', 'polldesk'),
        (int) app_config('db_port', 3306)
    );
    $conn->set_charset('utf8mb4');
} catch (mysqli_sql_exception $e) {
    error_log('[PrimeBzr] DB connection failed: ' . $e->getMessage());
    http_response_code(503);
    exit(is_production() ? 'Service temporarily unavailable.' : 'Database connection failed: ' . htmlspecialchars($e->getMessage()));
}

// Legacy global used by many pages for timestamps.
$created_at = date('d-m-Y h:i:s A');

/* ------------------------------------------------------------------ */
/* Helpers                                                             */
/* ------------------------------------------------------------------ */

/** HTML-escape for output. Existing entities (legacy encoded data) are kept as-is. */
function e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false);
}

/** Full escape (always double-encodes). Use for HTML source shown inside <textarea>. */
function e_textarea($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', true);
}

/** Decodes legacy HTML-encoded values (old code stored htmlspecialchars() output). */
function clean_text($value)
{
    return html_entity_decode((string) $value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
}

/** Trimmed plain-text input from an array (usually $_POST). */
function input($source, $key, $maxLen = 255)
{
    $v = $source[$key] ?? '';
    if (!is_string($v)) {
        return '';
    }
    $v = trim($v);
    if (function_exists('mb_substr')) {
        return mb_substr($v, 0, $maxLen, 'UTF-8');
    }
    return substr($v, 0, $maxLen);
}

/** Returns a cleaned http(s) URL, '' for empty input, or false when invalid. Supports {uid} placeholders. */
function clean_url($url)
{
    $url = trim(clean_text($url));
    if ($url === '') {
        return '';
    }
    $test = str_replace('{uid}', 'uid', $url);
    $scheme = strtolower((string) parse_url($test, PHP_URL_SCHEME));
    if (!in_array($scheme, ['http', 'https'], true) || filter_var($test, FILTER_VALIDATE_URL) === false) {
        return false;
    }
    return $url;
}

/** Safe redirect: only to http(s) URLs or relative paths. */
function safe_redirect($url)
{
    $url = str_replace(["\r", "\n"], '', (string) $url);
    if (!preg_match('#^https?://#i', $url) && !preg_match('#^/?[a-z0-9_\-./?=&%]*$#i', $url)) {
        $url = base_url();
    }
    $url = pb_return_url($url);
    header('Location: ' . $url);
    exit;
}

/**
 * After a POST action the dashboard sends _pb_back (the page the form was on, e.g. /dashboard/add-blogs?page=23).
 * If the handler sends the user back to that same page without a query, keep the query, so page 23 stays
 * page 23 and filters stay set. Other redirects (another page, or a target with its own query) are unchanged.
 */
function pb_return_url($url)
{
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST' || empty($_POST['_pb_back']) || !is_string($_POST['_pb_back'])) {
        return $url;
    }
    $back = (string) $_POST['_pb_back'];
    if (strlen($back) > 1500 || !preg_match('#^/(?!/)[A-Za-z0-9_\-./%]*\?[A-Za-z0-9_\-.~=&%+,:\[\]]+$#', $back)) {
        return $url; // no query to keep, or not a plain path on this site
    }
    $t = parse_url($url);
    if ($t === false || isset($t['query'])) {
        return $url;
    }
    $bPath = (string) parse_url($back, PHP_URL_PATH);
    $tPath = isset($t['path']) ? (string) $t['path'] : '/';
    if (rtrim($bPath, '/') !== rtrim($tPath, '/')) {
        return $url;
    }
    $origin = isset($t['host']) ? (isset($t['scheme']) ? $t['scheme'] : 'https') . '://' . $t['host'] . (isset($t['port']) ? ':' . $t['port'] : '') : '';
    return $origin . $back . (isset($t['fragment']) ? '#' . $t['fragment'] : '');
}

/** Sends the user back to the referring page of this site (or home). */
function redirect()
{
    $ref = $_SERVER['HTTP_REFERER'] ?? '';
    $host = parse_url(base_url(), PHP_URL_HOST);
    if ($ref !== '' && parse_url($ref, PHP_URL_HOST) === $host) {
        safe_redirect($ref);
    }
    safe_redirect(base_url());
}

function client_ip()
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : '0.0.0.0';
}

function flash($type, $message)
{
    $_SESSION[$type === 'success' ? 'success' : 'error'] = $message;
}

/** Bootstrap alert for flash messages (used on login pages). */
function flash_html()
{
    $out = '';
    foreach (['success' => 'success', 'error' => 'danger'] as $key => $class) {
        if (!empty($_SESSION[$key])) {
            $out .= '<p class="alert alert-' . $class . '"><strong>' . e($_SESSION[$key]) . '</strong></p>';
            unset($_SESSION[$key]);
        }
    }
    return $out;
}

function is_logged_in()
{
    return !empty($_SESSION['user']['id']);
}

function is_admin()
{
    return is_logged_in() && (int) ($_SESSION['user']['role'] ?? 0) === 1;
}

function current_user_id()
{
    return (int) ($_SESSION['user']['id'] ?? 0);
}

/** For form handlers: stop unless logged in. */
function require_login($loginUrl = null)
{
    if (!is_logged_in()) {
        $isAjax = strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest';
        if ($isAjax) {
            http_response_code(401);
            header('Content-Type: application/json');
            echo json_encode(['status' => 'error', 'message' => 'Please login again.']);
            exit;
        }
        safe_redirect($loginUrl ?: base_url() . (APP_CONTEXT === 'partner' ? '/login' : '/dashboard/login'));
    }
}

function require_admin()
{
    require_login();
    if (!is_admin()) {
        flash('error', 'You do not have permission to access that page.');
        safe_redirect(main_url() . '/dashboard');
    }
}

function require_post()
{
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
        safe_redirect(base_url());
    }
}

/** Generates a time based numeric id that is not yet used in $table.$column. */
function unique_numeric_id($conn, $table, $column)
{
    $id = time();
    $stmt = $conn->prepare("SELECT 1 FROM `$table` WHERE `$column` = ? LIMIT 1");
    for ($i = 0; $i < 1000; $i++, $id++) {
        $s = (string) $id;
        $stmt->bind_param('s', $s);
        $stmt->execute();
        $stmt->store_result();
        if ($stmt->num_rows === 0) {
            $stmt->close();
            return $s;
        }
    }
    $stmt->close();
    return (string) (time() . random_int(1000, 9999));
}

/** Unpredictable numeric id for survey respondents (assign_uid). */
function random_assign_uid()
{
    return time() . str_pad((string) random_int(0, 99999999), 8, '0', STR_PAD_LEFT);
}

/* ---------------------------- Passwords ---------------------------- */

function password_is_hashed($stored)
{
    $info = password_get_info((string) $stored);
    return !empty($info['algo']);
}

/**
 * Verifies a password. Legacy plain-text passwords are accepted once and
 * $needsRehash is set so the caller can store a proper hash.
 */
function password_check($plain, $stored, &$needsRehash = false)
{
    $needsRehash = false;
    if (password_is_hashed($stored)) {
        $ok = password_verify($plain, $stored);
        $needsRehash = $ok && password_needs_rehash($stored, PASSWORD_DEFAULT);
        return $ok;
    }
    // Legacy plain-text password. The old login trimmed and HTML-encoded the
    // input before comparing, so accept those variants too.
    $stored = (string) $stored;
    $ok = false;
    if ($stored !== '') {
        $trimmed = trim((string) $plain);
        foreach ([(string) $plain, $trimmed, htmlspecialchars($trimmed)] as $candidate) {
            if (hash_equals($stored, $candidate)) {
                $ok = true;
                break;
            }
        }
    }
    $needsRehash = $ok;
    return $ok;
}

function password_strength_error($password)
{
    if (strlen($password) < 8) {
        return 'Password must be at least 8 characters long.';
    }
    if (strlen($password) > 72) {
        return 'Password must be at most 72 characters long.';
    }
    return '';
}

/* --------------------------- Spam check ----------------------------- */

/**
 * Score of how much a contact-form message looks like sales spam (SEO / marketing / link offers, crypto, loans...).
 * 0 = looks fine. 3 or more = treat as spam: it is kept (status "spam") but nobody is mailed.
 * Real customers asking about the product almost never hit these words together.
 */
function spam_score($name, $email, $message)
{
    $t = mb_strtolower($name . ' ' . $email . ' ' . $message);
    $score = 0;
    // strong signs: one is almost enough
    $strong = ['backlink', 'guest post', 'link building', 'domain authority', 'first page of google', 'top of google', 'rank your website', 'ranking on google',
        'google ranking', 'seo services', 'seo expert', 'seo package', 'local seo', 'ai search optimization', 'organic traffic', 'organic inquiries',
        'organic leads', 'increase your traffic', 'white label', 'lead generation', 'crypto', 'bitcoin', 'forex', 'casino', 'betting',
        'loan offer', 'viagra', 'cialis', 'work report', 'closing the loop', 'reply "stop"', 'reply stop', 'unsubscribe', 'opt out', 'de-index', 'penalized by google',
        'website redesign', 'redesign your website', 'mobile app development', 'virtual assistant', 'social media marketing', 'digital marketing agency', 'ppc campaign'];
    foreach ($strong as $w) {
        if (strpos($t, $w) !== false) {
            $score += 2;
        }
    }
    // weaker signs
    $weak = ['pricing, information', 'share you pricing', 'our agency', 'our team of experts', 'boost your', 'marketing', 'portfolio', 'can i send you',
        'following up', 'one last time', 'affordable price'];
    foreach ($weak as $w) {
        if (strpos($t, $w) !== false) {
            $score += 1;
        }
    }
    // short words: only as whole words (so "seoul" or "geology" do not count)
    if (preg_match('/\bseo\b/', $t)) {
        $score += 1;
    }
    if (preg_match('/\b(aeo|geo)\b.{0,40}\b(aeo|geo|seo)\b/', $t)) {
        $score += 2;
    }
    // "Hi http://site.com," - a message addressed to our web address, not to a person
    if (preg_match('~^\s*(hi|hello|dear|hey)\s+(https?://|www\.)~i', $message)) {
        $score += 3;
    }
    // many links
    $links = preg_match_all('~https?://|www\.~i', $message);
    if ($links >= 2) {
        $score += $links;
    }
    // "include / submit your site in Google's search index" offers, and odd link-only addresses (domainindex.live)
    if (preg_match('/search index|search results|search engines?\b|submit (your|[a-z0-9.-]+\.[a-z]{2,}) (site |website )?(here|to)|indexing|domainindex/', $t)) {
        $score += 3;
    }
    if (preg_match('/\b[a-z0-9-]+\.(live|xyz|top|click|online|site|icu|buzz|shop|store|info)\b/', $message ? mb_strtolower($message) : '')) {
        $score += 1;
    }
    // an email address that copies our name on another domain (e.g. domains@search-primebzr.com)
    if (preg_match('/@[^@\s]*primebzr[^@\s]*$/', mb_strtolower(trim($email))) && !preg_match('/@primebzr\.com$/', mb_strtolower(trim($email)))) {
        $score += 3;
    }
    // Cyrillic / CJK text on an English / Hindi site
    if (preg_match('/[\x{0400}-\x{04FF}\x{4E00}-\x{9FFF}]/u', $message)) {
        $score += 3;
    }
    return $score;
}

/* --------------------------- Rate limiting -------------------------- */

/**
 * Records an attempt and returns true when $key exceeded $max attempts in $window seconds.
 * Uses the login_attempts table (see setup/migrations.sql). Fails open if it is missing.
 */
function rate_limited($key, $max, $window, $record = true)
{
    global $conn;
    $id = hash('sha256', $key . '|' . client_ip());
    try {
        $since = time() - $window;
        $stmt = $conn->prepare('SELECT COUNT(*) FROM login_attempts WHERE attempt_key = ? AND attempted_at > ?');
        $stmt->bind_param('si', $id, $since);
        $stmt->execute();
        $stmt->bind_result($count);
        $stmt->fetch();
        $stmt->close();
        if ($record) {
            $now = time();
            $stmt = $conn->prepare('INSERT INTO login_attempts (attempt_key, attempted_at) VALUES (?, ?)');
            $stmt->bind_param('si', $id, $now);
            $stmt->execute();
            $stmt->close();
            if (random_int(1, 50) === 1) {
                $old = time() - 86400;
                $conn->query('DELETE FROM login_attempts WHERE attempted_at < ' . (int) $old);
            }
        }
        return $count >= $max;
    } catch (Exception $e) {
        error_log('[PrimeBzr] rate limit unavailable: ' . $e->getMessage());
        return false;
    }
}

function rate_limit_clear($key)
{
    global $conn;
    $id = hash('sha256', $key . '|' . client_ip());
    try {
        $stmt = $conn->prepare('DELETE FROM login_attempts WHERE attempt_key = ?');
        $stmt->bind_param('s', $id);
        $stmt->execute();
        $stmt->close();
    } catch (Exception $e) {
        // ignore
    }
}

/* ------------------------------ Uploads ----------------------------- */

/**
 * Validates and stores an uploaded file under $dir with a random name.
 * Returns the new file name, null when no file was sent, or false on error ($error is set).
 * The extension is derived from the real file content, never from the client.
 */
function store_upload($file, $dir, array $allowedMimes, $maxBytes, &$error = '')
{
    $error = '';
    if (!is_array($file) || !isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
        $error = 'File upload failed.';
        return false;
    }
    if ($file['size'] > $maxBytes) {
        $error = 'File is too large (max ' . round($maxBytes / 1024) . ' KB).';
        return false;
    }
    $mime = '';
    if (class_exists('finfo')) {
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = (string) $finfo->file($file['tmp_name']);
    }
    if (!isset($allowedMimes[$mime])) {
        $error = 'This file type is not allowed.';
        return false;
    }
    if (in_array($mime, ['image/png', 'image/jpeg', 'image/gif', 'image/webp'], true) && @getimagesize($file['tmp_name']) === false) {
        $error = 'The uploaded image is not valid.';
        return false;
    }
    $name = time() . '_' . bin2hex(random_bytes(8)) . '.' . $allowedMimes[$mime];
    if (!is_dir($dir) || !move_uploaded_file($file['tmp_name'], rtrim($dir, '/\\') . '/' . $name)) {
        $error = 'Could not save the uploaded file.';
        return false;
    }
    if (strpos($mime, 'image/') === 0) {
        compress_image(rtrim($dir, '/\\') . '/' . $name, $mime);
    }
    return $name;
}

/**
 * Makes an uploaded image smaller: big images are resized to at most $maxSide
 * pixels, then saved again with good quality. The new file is kept only when it
 * is smaller (or was resized). Needs the GD extension; without it nothing changes.
 * GIFs are skipped so animations keep working. Photo info (EXIF) is removed.
 */
function compress_image($path, $mime, $maxSide = 1600)
{
    if (!function_exists('imagecreatetruecolor') || !is_file($path)) {
        return false;
    }
    $info = @getimagesize($path);
    if (!$info || $info[0] < 1 || $info[1] < 1 || $info[0] * $info[1] > 40000000) {
        return false; // Not an image, or too big to open safely in memory.
    }
    if ($mime === 'image/jpeg' && function_exists('imagecreatefromjpeg')) {
        $img = @imagecreatefromjpeg($path);
    } elseif ($mime === 'image/png' && function_exists('imagecreatefrompng')) {
        $img = @imagecreatefrompng($path);
    } elseif ($mime === 'image/webp' && function_exists('imagecreatefromwebp') && function_exists('imagewebp')) {
        $img = @imagecreatefromwebp($path);
    } else {
        return false;
    }
    if (!$img) {
        return false;
    }
    // Phone photos: turn the picture the right way up before EXIF is dropped.
    if ($mime === 'image/jpeg' && function_exists('exif_read_data')) {
        $exif = @exif_read_data($path);
        $turn = ['3' => 180, '6' => -90, '8' => 90];
        $o = isset($exif['Orientation']) ? (string) $exif['Orientation'] : '';
        if (isset($turn[$o])) {
            $rotated = imagerotate($img, $turn[$o], 0);
            if ($rotated) {
                imagedestroy($img);
                $img = $rotated;
            }
        }
    }
    $w = imagesx($img);
    $h = imagesy($img);
    $scale = min(1, $maxSide / max($w, $h));
    $resized = $scale < 1;
    if ($resized) {
        $nw = max(1, (int) round($w * $scale));
        $nh = max(1, (int) round($h * $scale));
        $out = imagecreatetruecolor($nw, $nh);
        if ($mime !== 'image/jpeg') { // Keep transparent parts transparent.
            imagealphablending($out, false);
            imagesavealpha($out, true);
            imagefill($out, 0, 0, imagecolorallocatealpha($out, 0, 0, 0, 127));
        }
        imagecopyresampled($out, $img, 0, 0, 0, 0, $nw, $nh, $w, $h);
        imagedestroy($img);
        $img = $out;
    } elseif ($mime !== 'image/jpeg') {
        imagesavealpha($img, true);
    }
    $tmp = $path . '.tmp';
    if ($mime === 'image/jpeg') {
        imageinterlace($img, true); // Progressive JPEG: shows sooner on slow phones.
        $ok = imagejpeg($img, $tmp, 82);
    } elseif ($mime === 'image/png') {
        $ok = imagepng($img, $tmp, 9);
    } else {
        $ok = imagewebp($img, $tmp, 80);
    }
    imagedestroy($img);
    clearstatcache();
    if ($ok && is_file($tmp) && ($resized || filesize($tmp) < filesize($path))) {
        return @rename($tmp, $path) || (@copy($tmp, $path) && @unlink($tmp));
    }
    @unlink($tmp);
    return false;
}

/**
 * Builds every app icon from one picture (the favicon from "Logo & Contact Details"):
 * browser tab icon, favicon.ico, phone home-screen icon and the install (PWA) icons.
 * Square icons get a white background so they look right on any phone.
 * Needs GD; returns false when the picture cannot be read (for example an .ico file).
 */
function build_app_icons($src)
{
    if (!function_exists('imagecreatetruecolor') || !is_file($src)) {
        return false;
    }
    $img = @imagecreatefromstring((string) file_get_contents($src));
    if (!$img) {
        return false;
    }
    $w = imagesx($img);
    $h = imagesy($img);
    // $fill = how much of the square the picture may use; $white = white or see-through background.
    $make = function ($size, $fill, $white) use ($img, $w, $h) {
        $out = imagecreatetruecolor($size, $size);
        imagealphablending($out, false);
        imagesavealpha($out, true);
        imagefill($out, 0, 0, $white ? imagecolorallocate($out, 255, 255, 255) : imagecolorallocatealpha($out, 0, 0, 0, 127));
        imagealphablending($out, true);
        $ratio = min($size * $fill / $w, $size * $fill / $h);
        $nw = max(1, (int) round($w * $ratio));
        $nh = max(1, (int) round($h * $ratio));
        imagecopyresampled($out, $img, (int) (($size - $nw) / 2), (int) (($size - $nh) / 2), 0, 0, $nw, $nh, $w, $h);
        return $out;
    };
    $icons = [
        'favicon-32.png' => [32, 0.96, false], 'favicon-96.png' => [96, 0.96, false], 'favicon-192.png' => [192, 0.96, false],
        'apple-touch-icon.png' => [180, 0.7, true],
        'icon-192.png' => [192, 0.7, true], 'icon-512.png' => [512, 0.7, true],
        'maskable-192.png' => [192, 0.56, true], 'maskable-512.png' => [512, 0.56, true],
    ];
    foreach ([PB_ROOT . '/assets/icons'] as $dir) {
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        foreach ($icons as $name => $spec) {
            $im = $make($spec[0], $spec[1], $spec[2]);
            imagepng($im, $dir . '/' . $name, 9);
            imagedestroy($im);
        }
    }
    // favicon.ico in the site root (browsers ask for it by themselves): 16, 32 and 48 px PNGs inside.
    $entries = '';
    $data = '';
    $sizes = [16, 32, 48];
    $offset = 6 + 16 * count($sizes);
    foreach ($sizes as $size) {
        $im = $make($size, 0.96, false);
        ob_start();
        imagepng($im, null, 9);
        $png = ob_get_clean();
        imagedestroy($im);
        $entries .= pack('CCCCvvVV', $size, $size, 0, 0, 1, 32, strlen($png), $offset);
        $data .= $png;
        $offset += strlen($png);
    }
    @file_put_contents(PB_ROOT . '/favicon.ico', pack('vvv', 0, 1, count($sizes)) . $entries . $data);
    imagedestroy($img);
    return true;
}

function image_mimes()
{
    return ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif', 'image/webp' => 'webp'];
}

/** Deletes a file that was stored by store_upload(), refusing anything outside $dir. */
function delete_stored_file($dir, $name)
{
    $name = basename((string) $name);
    if ($name === '' || $name === '.' || $name === '..' || !preg_match('/^[A-Za-z0-9_\-.]+$/', $name)) {
        return;
    }
    $path = rtrim($dir, '/\\') . '/' . $name;
    if (is_file($path)) {
        @unlink($path);
    }
}

/* --------------------------- HTML sanitiser ------------------------- */

/**
 * Cleans rich-text (CKEditor) HTML: removes scripts, event handlers,
 * javascript: URLs and dangerous tags while keeping normal formatting.
 */
function sanitize_html($html)
{
    $html = trim((string) $html);
    if ($html === '' || !class_exists('DOMDocument')) {
        return $html === '' ? '' : strip_tags($html, '<p><br><b><strong><i><em><u><ul><ol><li><a><h1><h2><h3><h4><h5><h6><blockquote><table><thead><tbody><tr><td><th><img><span><div>');
    }
    $blocked = ['script', 'style', 'iframe', 'frame', 'frameset', 'object', 'embed', 'applet', 'form',
        'input', 'button', 'textarea', 'select', 'option', 'meta', 'link', 'base', 'svg', 'math', 'template', 'noscript'];
    $doc = new DOMDocument();
    $prev = libxml_use_internal_errors(true);
    $doc->loadHTML('<?xml encoding="UTF-8"><div id="pb-root">' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
    libxml_clear_errors();
    libxml_use_internal_errors($prev);

    $xpath = new DOMXPath($doc);
    foreach ($blocked as $tag) {
        foreach (iterator_to_array($doc->getElementsByTagName($tag)) as $node) {
            $node->parentNode->removeChild($node);
        }
    }
    foreach (iterator_to_array($xpath->query('//comment()')) as $node) {
        $node->parentNode->removeChild($node);
    }
    foreach (iterator_to_array($xpath->query('//*[@*]')) as $el) {
        foreach (iterator_to_array($el->attributes) as $attr) {
            $name = strtolower($attr->name);
            $value = trim(preg_replace('/[\x00-\x20]+/', '', html_entity_decode($attr->value, ENT_QUOTES, 'UTF-8')));
            if (strpos($name, 'on') === 0 || $name === 'formaction' || $name === 'srcdoc') {
                $el->removeAttribute($attr->name);
                continue;
            }
            if (in_array($name, ['href', 'src', 'action', 'background', 'poster', 'xlink:href'], true)) {
                $lower = strtolower($value);
                $okData = $name === 'src' && preg_match('#^data:image/(png|jpe?g|gif|webp);#', $lower);
                if (preg_match('#^(javascript|vbscript|data|file):#', $lower) && !$okData) {
                    $el->removeAttribute($attr->name);
                }
            }
            if ($name === 'style' && preg_match('/expression\s*\(|javascript:|behavior\s*:|url\s*\(\s*["\']?\s*javascript/i', $attr->value)) {
                $el->removeAttribute($attr->name);
            }
        }
        if (strtolower($el->nodeName) === 'a' && strtolower($el->getAttribute('target')) === '_blank') {
            $el->setAttribute('rel', 'noopener noreferrer');
        }
    }
    $root = $doc->getElementById('pb-root');
    $out = '';
    if ($root) {
        foreach ($root->childNodes as $child) {
            $out .= $doc->saveHTML($child);
        }
    }
    return $out;
}

/* ------------------------ Partner permissions ----------------------- */

/**
 * Permission JSON of the logged-in partner (re-read from the database on every
 * request so disabling a partner takes effect immediately). Owners get null.
 */
function partner_permissions()
{
    static $perm = null;
    global $conn;
    if (APP_CONTEXT !== 'partner') {
        return null;
    }
    if ($perm !== null) {
        return $perm;
    }
    $partnerId = (string) ($_SESSION['user']['partner_id'] ?? '');
    $ownerId = current_user_id();
    $perm = [];
    if ($partnerId === '' || $ownerId === 0) {
        return $perm;
    }
    $stmt = $conn->prepare('SELECT section_name, status FROM permission WHERE user_id = ? AND login_id = ? LIMIT 1');
    $stmt->bind_param('si', $partnerId, $ownerId);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if (!$row || (int) $row['status'] !== 1) {
        logout_session();
        safe_redirect(partner_url() . '/login');
    }
    $perm = normalize_partner_permissions(json_decode((string) $row['section_name'], true));
    $_SESSION['cached_permissions'] = $perm;
    return $perm;
}

/** Everything a partner permission set can contain (used by the editor form and the save handler). */
function partner_permission_schema()
{
    return [
        'module' => ['reports', 'vendors', 'addvendors', 'projects', 'addprojects', 'leads', 'redirects'],
        'action' => ['assign', 'view', 'edit', 'delete', 'export', 'share'],
        'lead' => ['project_id', 'project_name', 'cpi', 'client_name', 'target', 'optimistic_quotas', 'description',
            'vendor_id', 'vendor_name', 'user_id', 'assign_id', 'total_success', 'total_terminate', 'total_quotafull',
            'total_security_terminate', 'survey_result', 'country_name', 'project_url', 'ip_address', 'created_at', 'mail'],
        'redirect' => ['success_url', 'terminate_url', 'quotafull_url', 'security_terminate_url'],
    ];
}

/** Keeps only known permission keys (lower-case) plus the pid / vendor id lists. */
function normalize_partner_permissions($data)
{
    $out = [];
    if (!is_array($data)) {
        return $out;
    }
    foreach (partner_permission_schema() as $group => $keys) {
        $given = isset($data[$group]) && is_array($data[$group]) ? array_change_key_case($data[$group], CASE_LOWER) : [];
        foreach ($keys as $k) {
            if (isset($given[$k]) && $given[$k] === 'show') {
                $out[$group][$k] = 'show';
            }
        }
    }
    foreach (['pids', 'vendor_ids'] as $list) {
        if (!empty($data[$list]) && is_array($data[$list])) {
            $ids = [];
            foreach ($data[$list] as $id) {
                if (is_scalar($id) && preg_match('/^[A-Za-z0-9_-]{1,64}$/', (string) $id)) {
                    $ids[] = (string) $id;
                }
            }
            if ($ids) {
                $out[$list] = array_values(array_unique($ids));
            }
        }
    }
    return $out;
}

if (!function_exists('checkPermission')) {
    /**
     * checkPermission('module', 'projects'), checkPermission('action', 'edit'),
     * checkPermission('lead', 'cpi'), checkPermission('pids', '123') ...
     * Always true for dashboard owners.
     */
    function checkPermission($key, $subKey = null)
    {
        if (APP_CONTEXT !== 'partner') {
            return true;
        }
        $permissions = partner_permissions();
        $key = strtolower((string) $key);
        if ($subKey === null) {
            return isset($permissions['module'][$key]) && $permissions['module'][$key] === 'show';
        }
        $subKey = strtolower((string) $subKey);
        if (!isset($permissions[$key])) {
            return false;
        }
        $value = $permissions[$key];
        if (is_array($value) && isset($value[0]) && in_array($subKey, array_map('strval', $value), true)) {
            return true;
        }
        return is_array($value) && isset($value[$subKey]) && $value[$subKey] === 'show';
    }
}

/** Stops the request when the partner lacks one of the given permissions ([key, sub] pairs, any match passes). */
function require_permission(...$pairs)
{
    foreach ($pairs as $pair) {
        if (checkPermission($pair[0], $pair[1] ?? null)) {
            return;
        }
    }
    flash('error', 'You do not have permission for this action.');
    safe_redirect(app_url(''));
}

/** Project ids a partner is limited to, or null when not limited. */
function partner_allowed_pids()
{
    $p = partner_permissions();
    return ($p !== null && !empty($p['pids']) && is_array($p['pids'])) ? array_map('strval', $p['pids']) : null;
}

/** Vendor ids a partner is limited to, or null when not limited. */
function partner_allowed_vendor_ids()
{
    $p = partner_permissions();
    return ($p !== null && !empty($p['vendor_ids']) && is_array($p['vendor_ids'])) ? array_map('strval', $p['vendor_ids']) : null;
}

function can_access_pid($pid)
{
    $allowed = partner_allowed_pids();
    return $allowed === null || in_array((string) $pid, $allowed, true);
}

function can_access_vendor($vendorId)
{
    $allowed = partner_allowed_vendor_ids();
    return $allowed === null || in_array((string) $vendorId, $allowed, true);
}

/* ----------------------------- Plan status -------------------------- */


/* ------------------------------ Logging ----------------------------- */

if (!function_exists('error')) {
    /** Stores an application error in the `error` table. */
    function error($page_name, $error_info)
    {
        global $conn;
        try {
            $when = legacy_now();
            $stmt = $conn->prepare('INSERT INTO error (page, error, created_at) VALUES (?, ?, ?)');
            $page_name = substr((string) $page_name, 0, 255);
            $error_info = substr((string) $error_info, 0, 2000);
            $stmt->bind_param('sss', $page_name, $error_info, $when);
            $stmt->execute();
            $stmt->close();
        } catch (Exception $e) {
            error_log('[PrimeBzr] ' . $page_name . ': ' . $error_info);
        }
    }
}

if (!function_exists('paginate')) {
    function paginate($page = 1, $limit = 10, $total_items = 0)
    {
        $page = max(1, (int) $page);
        $limit = max(1, (int) $limit);
        $total_pages = $total_items > 0 ? (int) ceil($total_items / $limit) : 0;
        return [
            'limit'        => $limit,
            'offset'       => ($page - 1) * $limit,
            'current_page' => $page,
            'total_items'  => (int) $total_items,
            'total_pages'  => $total_pages,
            'has_next'     => $page < $total_pages,
            'has_prev'     => $page > 1,
        ];
    }
}

/* ------------------------------- E-mail ----------------------------- */

if (!function_exists('sendEmail')) {
    function sendEmail($to, $subject, $message)
    {
        if (!pb_send_mail($to, $subject, $message)) {
            error_log('[PrimeBzr] Failed to send email to ' . $to . ' (' . $subject . ')');
            return false;
        }
        return true;
    }
}

require __DIR__ . '/platform.php';
require __DIR__ . '/regions.php';
require __DIR__ . '/ui.php';
require __DIR__ . '/lists.php';
require __DIR__ . '/support.php';
require __DIR__ . '/twofa.php';
require __DIR__ . '/pro.php';
require __DIR__ . '/mails.php';
require_once __DIR__ . '/license.php';
require_once __DIR__ . '/plugins.php';
require_once __DIR__ . '/festival.php';

/* ------------------------------------------------------------------ */
/* Automatic update: after new files are uploaded, the first request  */
/* applies database migrations and imports the built-in guides once.  */
/* No SSH needed on shared hosting. Bump PB_SCHEMA_VERSION on change. */
/* ------------------------------------------------------------------ */
define('PB_SCHEMA_VERSION', '2026.12.23j');
if (isset($conn) && $conn instanceof mysqli && setting('schema_version', '') !== PB_SCHEMA_VERSION) {
    try {
        $pbLock = (int) $conn->query("SELECT GET_LOCK('primebzr_migrate', 20)")->fetch_row()[0];
        if ($pbLock === 1) {
            require_once __DIR__ . '/migrations.php';
            pb_migrate($conn, function ($msg) {
                error_log('[PrimeBzr] migrate: ' . $msg);
            });
            setting_save('schema_version', PB_SCHEMA_VERSION);
            $conn->query("SELECT RELEASE_LOCK('primebzr_migrate')");
        }
    } catch (Throwable $e) {
        error_log('[PrimeBzr] automatic migration failed: ' . $e->getMessage());
    }
}
if (isset($conn) && $conn instanceof mysqli && PHP_SAPI !== 'cli' && is_dir(PB_ROOT . '/setup/blogs')) {
    try {
        require_once __DIR__ . '/guides.php';
        if (setting('guides_hash', '') !== guides_hash()) {
            $pbLock = (int) $conn->query("SELECT GET_LOCK('primebzr_guides', 0)")->fetch_row()[0];
            if ($pbLock === 1) {
                setting_save('guides_hash', guides_hash()); // first, so a slow import never runs twice
                @set_time_limit(120);
                import_guides();
                $conn->query("SELECT RELEASE_LOCK('primebzr_guides')");
            }
        }
    } catch (Throwable $e) {
        error_log('[PrimeBzr] automatic guide import failed: ' . $e->getMessage());
    }
}

/* Logged out by the browser or the idle timer, but "keep me logged in" was ticked: log back in
   (before the region setup below, so the first page already shows the account's own time). */
if (isset($conn) && $conn instanceof mysqli && PHP_SAPI !== 'cli') {
    twofa_keep_restore();
}

/* Show every date in the logged-in account's own time zone and format. */
if (isset($conn) && $conn instanceof mysqli && current_user_id() > 0) {
    try {
        apply_region(current_account());
    } catch (Throwable $e) {
        error_log('[PrimeBzr] region setup failed: ' . $e->getMessage());
    }
}

/* A sold copy (licensed edition) stops its dashboard when the license is not valid for this website. */
if (isset($conn) && $conn instanceof mysqli) {
    pb_license_guard();
    pb_plugins_boot();
}


/**
 * Picture for link previews (WhatsApp, Facebook, LinkedIn, X ...): always a 1200x630 JPG,
 * which every app shows. $src may be a screenshot name ("desktop-fraud"), a stored blog image
 * ("screens/desktop-fraud.webp" or "1797_x.jpg") or empty for the PrimeBzr card.
 * Returns [url, width, height]; width/height are 0 when unknown.
 */
function pb_share_image($src = '')
{
    $src = (string) $src;
    $dir = PB_ROOT . '/assets/img/share/';
    $url = function ($name) use ($dir) {
        return main_url() . '/assets/img/share/' . $name . '?v=' . (int) @filemtime($dir . $name);
    };
    if (preg_match('#^(?:screens/)?(desktop-[a-z0-9-]+)(?:\.webp)?$#', $src, $m) && is_file($dir . $m[1] . '.jpg')) {
        return [$url($m[1] . '.jpg'), 1200, 630];
    }
    if ($src !== '' && preg_match('/\.(jpe?g|png)$/i', $src) && strpos($src, 'screens/') !== 0) {
        return [storage_url($src), 0, 0]; // a JPG/PNG uploaded with a blog
    }
    return [$url('default.jpg'), 1200, 630];
}
