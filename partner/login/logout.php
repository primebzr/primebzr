<?php
require __DIR__ . '/../db.php';
require_post();
$saBack = '';
if (is_logged_in() && !empty($_SESSION['user']['opened_by'])) {
    // The Super Admin was only looking inside this partner panel: close it and go back.
    $saBack = (string) ($_SESSION['pb_sa_back'] ?? (main_url() . '/dashboard/superadmin/partners'));
    log_activity('impersonate_end', 'Partner ' . ($_SESSION['user']['partner_id'] ?? ''));
} elseif (is_logged_in()) {
    log_activity('logout', 'Partner panel');
}
logout_session();
if ($saBack !== '') {
    safe_redirect($saBack);
}
safe_redirect(base_url() . '/login');
