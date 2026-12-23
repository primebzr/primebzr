<?php
/**
 * License check for sold copies of the dashboard (PrimeBzr only).
 *   POST /api/license.php  key=PBZ-....  domain=example.com  version=...  [action=check|store|download what=core|plugin slug=...]
 * Answer: {"data": base64(json), "sig": base64(RSA-SHA256 signature)} - the copy checks the signature.
 */
define('PB_SKIP_CSRF', true);
require_once dirname(__DIR__) . '/dashboard/db.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex');

if (pb_licensed() || ($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    http_response_code(404);
    exit('{"error":"not found"}');
}
if (rate_limited('license_api', 120, 3600)) {
    http_response_code(429);
    exit('{"error":"too many requests"}');
}
try {
    $key = (string) ($_POST['key'] ?? '');
    $domain = (string) ($_POST['domain'] ?? '');
    $action = (string) ($_POST['action'] ?? 'check');
    $ver = substr(preg_replace('/[^0-9.]/', '', (string) ($_POST['version'] ?? '')), 0, 20);
    if ($ver !== '' && $key !== '') {
        db_exec('UPDATE licenses SET last_version = ? WHERE lic_key = ?', 'ss', [$ver, strtoupper(trim($key))]);
    }
    if ($action === 'store') {
        // Dashboard update + plugin list with what this license owns (signed).
        echo json_encode(pb_store_answer($key, $domain));
    } elseif ($action === 'review') {
        if (rate_limited('store_review', 20, 3600)) {
            http_response_code(429);
            exit('{"error":"too many reviews"}');
        }
        $err = pb_store_review($key, $domain, (string) ($_POST['slug'] ?? ''), (int) ($_POST['stars'] ?? 5), (string) ($_POST['text'] ?? ''));
        echo json_encode($err === '' ? ['ok' => true] : ['ok' => false, 'error' => $err]);
    } elseif ($action === 'download') {
        if (rate_limited('store_dl', 60, 3600)) {
            http_response_code(429);
            exit('{"error":"too many downloads"}');
        }
        $err = pb_store_download($key, $domain, (string) ($_POST['what'] ?? '') === 'core' ? 'core' : 'plugin', (string) ($_POST['slug'] ?? ''));
        http_response_code(403);
        echo json_encode(['error' => $err]);
    } else {
        echo json_encode(pb_license_answer($key, $domain));
    }
} catch (Throwable $e) {
    error_log('[PrimeBzr] license api: ' . $e->getMessage());
    http_response_code(500);
    echo '{"error":"server"}';
}
