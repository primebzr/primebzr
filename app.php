<?php
/**
 * Start page of the phone app (manifest start_url). Opens the right place:
 * logged in -> dashboard, last used the partner panel -> partner panel, else -> sign in.
 */
require __DIR__ . '/dashboard/db.php';
header('X-Robots-Tag: noindex');
if (is_logged_in()) {
    safe_redirect(main_url() . '/dashboard/');
}
if (($_COOKIE['pb_panel'] ?? '') === 'partner') {
    safe_redirect(partner_url() . '/');
}
safe_redirect(main_url() . '/dashboard/login/');
