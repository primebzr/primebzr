<?php
/**
 * Read-only REST API for Pro accounts.
 *   GET /api/v1/?r=projects | vendors | me | leads&from=YYYY-MM-DD&to=YYYY-MM-DD&page=1
 *   Header: Authorization: Bearer pb_live_...
 */
require_once dirname(__DIR__, 2) . '/dashboard/db.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex');

function api_out($code, array $data)
{
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    api_out(405, ['error' => 'Only GET is supported.']);
}
$auth = (string) ($_SERVER['HTTP_AUTHORIZATION'] ?? ($_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? ''));
if ($auth === '' && function_exists('apache_request_headers')) {
    foreach (apache_request_headers() as $k => $v) {
        if (strcasecmp($k, 'Authorization') === 0) {
            $auth = (string) $v;
        }
    }
}
if ($auth === '' && !empty($_SERVER['HTTP_X_API_KEY'])) {
    $auth = 'Bearer ' . $_SERVER['HTTP_X_API_KEY']; // fallback header for hosts that drop Authorization
}
$key = preg_match('/^Bearer\s+(pb_live_[a-f0-9]{40})$/i', trim($auth), $m) ? $m[1] : '';
if ($key === '') {
    api_out(401, ['error' => 'Send your API key as "Authorization: Bearer pb_live_...". Create one in Dashboard > API & webhooks.']);
}
if (rate_limited('api_ip:' . client_ip(), 600, 60)) {
    api_out(429, ['error' => 'Too many requests. Slow down.']);
}
$user = db_rows('SELECT id, name, email, role, status, plan, plan_expires, company, timezone FROM loginadmin WHERE api_key_hash = ? AND api_key_hash <> \'\'', 's', [hash('sha256', $key)]);
if (!$user || (int) $user[0]['status'] !== 1) {
    api_out(401, ['error' => 'Invalid or revoked API key.']);
}
$user = $user[0];
$uid = (int) $user['id'];
if (!is_pro($uid)) {
    api_out(402, ['error' => 'The API is part of the Pro plan. Upgrade in Dashboard > Plan & Billing.']);
}
if (rate_limited('api:' . $uid, 120, 60)) {
    api_out(429, ['error' => 'Rate limit: 120 requests a minute.']);
}
if (valid_timezone((string) $user['timezone'])) {
    date_default_timezone_set($user['timezone']);
}

$route = (string) ($_GET['r'] ?? '');
$iso = function ($ts) { return (int) $ts > 0 ? gmdate('c', (int) $ts) : null; };

if ($route === 'me') {
    api_out(200, ['id' => $uid, 'name' => $user['name'], 'email' => $user['email'], 'company' => $user['company'],
        'plan' => user_plan($user), 'plan_expires' => $iso($user['plan_expires'])]);
}

if ($route === 'vendors') {
    $rows = db_rows('SELECT vendor_id, name, email, status FROM vendors WHERE login_id = ? ORDER BY id DESC', 'i', [$uid]);
    $out = [];
    foreach ($rows as $r) {
        $out[] = ['vendor_id' => $r['vendor_id'], 'name' => $r['name'], 'email' => $r['email'], 'status' => ['0' => 'inactive', '1' => 'active', '2' => 'waiting_approval'][(string) $r['status']] ?? 'inactive'];
    }
    api_out(200, ['count' => count($out), 'vendors' => $out]);
}

if ($route === 'projects') {
    $rows = db_rows('SELECT p.pid, p.pname, p.cname, p.status, p.created_ts,
            (SELECT COUNT(*) FROM assign a WHERE a.pid = p.pid AND a.login_id = p.login_id) leads,
            (SELECT COUNT(*) FROM assign a WHERE a.pid = p.pid AND a.login_id = p.login_id AND a.result = 1) completes
        FROM project p WHERE p.login_id = ? ORDER BY p.id DESC LIMIT 1000', 'i', [$uid]);
    $links = [];
    foreach (db_rows('SELECT id, pid, countryName, target, cpi FROM surveylinks WHERE login_id = ?', 'i', [$uid]) as $l) {
        $links[$l['pid']][] = ['link_id' => (int) $l['id'], 'country' => $l['countryName'], 'target' => (int) $l['target'], 'cpi' => (float) $l['cpi']];
    }
    $out = [];
    foreach ($rows as $r) {
        $t = 0;
        foreach ($links[$r['pid']] ?? [] as $l) { $t += $l['target']; }
        $out[] = ['project_id' => $r['pid'], 'name' => $r['pname'], 'client' => $r['cname'], 'status' => $r['status'] ?: 'live',
            'created_at' => $iso($r['created_ts']), 'target' => $t, 'leads' => (int) $r['leads'], 'completes' => (int) $r['completes'], 'links' => $links[$r['pid']] ?? []];
    }
    api_out(200, ['count' => count($out), 'projects' => $out]);
}

if ($route === 'leads') {
    $from = list_parse_day($_GET['from'] ?? '');
    $to = list_parse_day($_GET['to'] ?? '');
    if (!$from || !$to || $to < $from) {
        api_out(400, ['error' => 'from and to are required (YYYY-MM-DD), to on or after from.']);
    }
    if (($to - $from) / 86400 > 92) {
        api_out(400, ['error' => 'At most 92 days per request.']);
    }
    $page = max(1, (int) ($_GET['page'] ?? 1));
    $per = 500;
    $toEnd = strtotime('+1 day', $to);
    $where = 'a.login_id = ? AND a.created_ts >= ? AND a.created_ts < ?';
    $types = 'iii';
    $params = [$uid, $from, $toEnd];
    if (isset($_GET['project_id']) && $_GET['project_id'] !== '') {
        $where .= ' AND a.pid = ?';
        $types .= 's';
        $params[] = input($_GET, 'project_id', 50);
    }
    $total = (int) db_value("SELECT COUNT(*) FROM assign a WHERE $where", $types, $params);
    $rows = db_rows("SELECT a.id, a.pid, a.vendor_id, a.uid, a.result, a.ip, a.created_ts, a.updated_ts, s.countryName
        FROM assign a LEFT JOIN surveylinks s ON s.id = a.project_link_id
        WHERE $where ORDER BY a.id LIMIT $per OFFSET " . (($page - 1) * $per), $types, $params);
    $names = [0 => 'in_progress', 1 => 'complete', 2 => 'quota_full', 3 => 'terminate', 4 => 'security_terminate'];
    $out = [];
    foreach ($rows as $r) {
        $out[] = ['lead_id' => (int) $r['id'], 'project_id' => $r['pid'], 'country' => $r['countryName'], 'vendor_id' => $r['vendor_id'],
            'respondent_id' => $r['uid'], 'result' => $names[(int) $r['result']] ?? 'unknown', 'ip' => $r['ip'],
            'started_at' => $iso($r['created_ts']), 'finished_at' => $iso($r['updated_ts'])];
    }
    api_out(200, ['page' => $page, 'per_page' => $per, 'total' => $total, 'has_more' => $page * $per < $total, 'leads' => $out]);
}

api_out(404, ['error' => 'Unknown route. Use r=projects, vendors, leads or me.']);
