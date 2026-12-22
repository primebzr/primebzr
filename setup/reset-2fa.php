<?php
/**
 * Emergency: turn off two-step login for an account that lost its phone
 * and all backup codes. Run on the server (command line only):
 *
 *   php setup/reset-2fa.php someone@example.com
 *
 * The account sets up the authenticator app again at its next login.
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Command line only.');
}
$email = strtolower(trim((string) ($argv[1] ?? '')));
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    exit("Usage: php setup/reset-2fa.php email@example.com\n");
}
define('APP_CONTEXT', 'main');
require __DIR__ . '/../includes/core.php';
$rows = db_rows('SELECT id FROM loginadmin WHERE email = ? LIMIT 1', 's', [$email]);
if (!$rows) {
    exit("No account with that email.\n");
}
twofa_clear('user', (int) $rows[0]['id']);
log_activity('twofa_reset', 'Two-step login reset from the server command line', (int) $rows[0]['id']);
echo "Done. $email will set up two-step login again at the next login.\n";
