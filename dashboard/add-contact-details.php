<?php
/* Logo & contact details moved into Site Settings (one page for everything that runs the site). */
require __DIR__ . '/db.php';
require_admin();
header('Location: ' . main_url() . '/dashboard/superadmin/settings?tab=contact', true, 301);
exit;
