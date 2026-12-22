<?php
/* Old page: plans no longer lock the dashboard (expired plans fall back to Free). */
require_once __DIR__ . '/dashboard/db.php';
header('Location: ' . main_url() . '/pricing', true, 301);
exit;
