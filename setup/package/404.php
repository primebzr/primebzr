<?php
/* Page not found. */
http_response_code(404);
header('X-Robots-Tag: noindex');
$home = '/';
if (is_file(__DIR__ . '/config.php')) {
    try {
        require_once __DIR__ . '/dashboard/db.php';
        $home = main_url() . '/';
    } catch (Throwable $e) {
    }
}
?><!DOCTYPE html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Page not found</title>
<style>body{margin:0;min-height:100vh;display:flex;align-items:center;justify-content:center;font:16px/1.5 system-ui,Segoe UI,Arial,sans-serif;background:#f8fafc;color:#1f2937;text-align:center}a{color:#4f46e5;font-weight:600}</style>
</head><body><div><h1 style="font-size:64px;margin:0">404</h1><p>This page does not exist.</p><a href="<?= htmlspecialchars($home, ENT_QUOTES) ?>">Go to the start page</a></div></body></html>
