<?php
/**
 * License check for sold copies of the dashboard (PrimeBzr only).
 *   POST /api/license   key=PBZ-....  domain=example.com  version=...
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
    echo json_encode(pb_license_answer((string) ($_POST['key'] ?? ''), (string) ($_POST['domain'] ?? '')));
} catch (Throwable $e) {
    error_log('[PrimeBzr] license api: ' . $e->getMessage());
    http_response_code(500);
    echo '{"error":"server"}';
}
