<?php
/* Activity logs are for the Super Admin only; customers are sent to the full log in the superadmin panel or home. */
require __DIR__ . '/db.php';
require_login();
if (is_superadmin()) {
    safe_redirect(base_url() . '/dashboard/superadmin/activity' . (!empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : ''));
}
safe_redirect(base_url() . '/dashboard/');
