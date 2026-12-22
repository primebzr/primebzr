<?php
require __DIR__ . '/../db.php';
// POST only (CSRF-protected by core), so a link/image cannot log users out.
require_post();
if (is_logged_in()) {
    log_activity('logout');
}
logout_session();
safe_redirect(base_url() . '/dashboard/login');
