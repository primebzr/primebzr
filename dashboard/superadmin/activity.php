<?php
/* Super Admin: activity logs of every account. */
require __DIR__ . '/../db.php';
require_admin();
include __DIR__ . '/../header.php';
$saAll = true;
require PB_ROOT . '/includes/pages/activity-log.php';
include __DIR__ . '/../footer.php';
