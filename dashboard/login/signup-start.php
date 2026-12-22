<?php
/*
 * Saves the e-mail (and name) typed on the sign-up form before it is sent, so a sign-up left half way
 * can get one short reminder (Super Admin > Customer mails > Unfinished sign-up). Nothing else is stored.
 */
require __DIR__ . '/../db.php';
require_post();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$email = strtolower(input($_POST, 'email', 190));
$name = input($_POST, 'name', 100);
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || setting('registration_open') !== '1') {
    exit('{"ok":false}');
}
if (rate_limited('signup_start', 30, 3600)) {
    exit('{"ok":false}');
}
// Already a customer: nothing to remind.
if ((int) db_value('SELECT COUNT(*) FROM loginadmin WHERE email = ?', 's', [$email]) > 0) {
    exit('{"ok":true}');
}
$now = time();
$ip = substr(client_ip(), 0, 64);
db_exec('INSERT INTO signup_leads (email, name, ip, created_at, updated_at) VALUES (?, ?, ?, ?, ?)
    ON DUPLICATE KEY UPDATE name = IF(VALUES(name) <> \'\', VALUES(name), name), updated_at = VALUES(updated_at)', 'sssii', [$email, $name, $ip, $now, $now]);
echo '{"ok":true}';
