<?php
/* Log in page (tab 1 of the combined sign-in page). */
require __DIR__ . '/../db.php';

if (is_logged_in() && empty($_SESSION['user']['partner_id'])) {
    safe_redirect(base_url() . '/dashboard');
}
$authTab = 'login';
require PB_ROOT . '/includes/pages/auth.php';
