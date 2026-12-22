<?php
/* AJAX: the owner's projects created between two dates (for the partner PID picker). */
require __DIR__ . '/../db.php';
require_login();
require_post();
header('Content-Type: application/json; charset=utf-8');

$from = strtotime((string) ($_POST['from_date'] ?? ''));
$to = strtotime((string) ($_POST['to_date'] ?? ''));
if (!$from || !$to) {
    echo json_encode(['error' => 'Please provide both From and To dates']);
    exit;
}
$fromDate = date('Y-m-d', min($from, $to));
$toDate = date('Y-m-d', max($from, $to));
$loginId = current_user_id();

$stmt = $conn->prepare("SELECT pid, pname, countryName FROM project
    WHERE login_id = ? AND STR_TO_DATE(SUBSTRING_INDEX(created_at, ' ', 1), '%d-%m-%Y') BETWEEN ? AND ?
    ORDER BY id DESC LIMIT 1000");
$stmt->bind_param('iss', $loginId, $fromDate, $toDate);
$stmt->execute();
$rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

if (!$rows) {
    echo json_encode(['error' => 'No records found for selected date range']);
    exit;
}
foreach ($rows as &$r) {
    $r = ['pid' => (string) $r['pid'], 'pname' => clean_text($r['pname']), 'countryName' => clean_text($r['countryName'])];
}
unset($r);
echo json_encode($rows);
