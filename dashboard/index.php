<?php
require_once __DIR__ . '/db.php';
// The Super Admin's home is the platform overview, not a customer workspace.
if (is_logged_in() && empty($_SESSION['user']['partner_id']) && is_superadmin() && !is_impersonating()) {
    safe_redirect(base_url() . '/dashboard/superadmin/');
}
include __DIR__ . '/header.php';
require PB_ROOT . '/includes/pages/home.php';
include __DIR__ . '/footer.php';
