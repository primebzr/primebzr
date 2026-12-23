<?php
/* Super Admin: activity logs of every account. */
require __DIR__ . '/../db.php';
require_admin();
acct_pref_save(current_user_id(), ['sa_seen_security' => time()]); // the security number in the menu starts again from 0
include __DIR__ . '/../header.php';
$saAll = true;
require PB_ROOT . '/includes/pages/activity-log.php';
include __DIR__ . '/../footer.php';
