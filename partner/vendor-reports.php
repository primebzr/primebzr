<?php
$pbExportOnly = ($_GET['export'] ?? '') === 'csv';
include __DIR__ . '/header.php';
require PB_ROOT . '/includes/pages/vendor-reports.php';
include __DIR__ . '/footer.php';
