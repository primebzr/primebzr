<?php
$pbExportOnly = ($_GET['export'] ?? '') === 'csv';
include __DIR__ . '/header.php';
require PB_ROOT . '/includes/pages/all-vendors.php';
include __DIR__ . '/footer.php';
