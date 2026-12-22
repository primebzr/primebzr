<?php
/* Partner log in page (tab 3 of the combined sign-in page). */
require __DIR__ . '/../db.php';

if (is_logged_in() && !empty($_SESSION['user']['partner_id'])) {
    safe_redirect(base_url());
}
$authTab = 'partner';
require PB_ROOT . '/includes/pages/auth.php';
