<?php
/* Front page of this dashboard: the name, a short line and the login buttons. */
require __DIR__ . '/dashboard/db.php';
if (is_logged_in()) {
    safe_redirect(main_url() . '/dashboard/');
}
$name = (string) setting('site_name');
$cd = db_rows('SELECT headerlogo, favicon FROM contactdetails WHERE id = 1');
$logo = ($cd && $cd[0]['headerlogo'] !== '' && is_file(__DIR__ . '/dashboard/storage/' . basename($cd[0]['headerlogo']))) ? storage_url($cd[0]['headerlogo']) : '';
header('X-Robots-Tag: noindex');
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title><?= e($name) ?></title>
<link rel="icon" href="<?= e(main_url()) ?>/assets/icons/icon-192.png">
<link rel="manifest" href="<?= e(main_url()) ?>/manifest.json">
<style>
*{box-sizing:border-box}body{margin:0;min-height:100vh;display:flex;align-items:center;justify-content:center;font:16px/1.5 system-ui,-apple-system,Segoe UI,Roboto,Arial,sans-serif;background:linear-gradient(135deg,#eef2ff,#f8fafc);color:#1f2937;padding:20px}
.c{background:#fff;border-radius:16px;box-shadow:0 8px 30px rgba(0,0,0,.07);padding:40px 32px;max-width:440px;width:100%;text-align:center}
.c img{max-height:56px;max-width:100%;margin-bottom:12px}h1{font-size:26px;margin:0 0 8px}p{color:#6b7280;margin:0 0 24px}
a.b{display:block;padding:13px;border-radius:10px;font-weight:600;text-decoration:none;margin-top:10px}a.p{background:#4f46e5;color:#fff}a.s{background:#eef2ff;color:#4338ca}
</style>
</head>
<body>
<div class="c">
    <?php if ($logo): ?><img src="<?= e($logo) ?>" alt="<?= e($name) ?>"><?php else: ?><h1><?= e($name) ?></h1><?php endif; ?>
    <p>Survey projects, vendors and leads in one place.</p>
    <a class="b p" href="<?= e(main_url()) ?>/dashboard/login/">Log in</a>
    <?php if (pb_partner_enabled()): ?><a class="b s" href="<?= e(partner_url()) ?>/login">Partner login</a><?php endif; ?>
</div>
</body>
</html>
