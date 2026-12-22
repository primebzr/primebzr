<?php
/**
 * AJAX: returns a vendor's default redirect URLs (used on the assign-project page).
 */
header('Content-Type: application/json');
require_login();

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || !isset($_POST['vendor_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request.']);
    exit;
}

$vendorId = input($_POST, 'vendor_id', 50);
$userId = current_user_id();
if (!can_access_vendor($vendorId)) {
    echo json_encode(['status' => 'error', 'message' => 'Vendor not found.']);
    exit;
}

$stmt = $conn->prepare('SELECT successUrl, terminateUrl, quotafullUrl, securityTerminateUrl FROM vendors WHERE vendor_id = ? AND status = 1 AND login_id = ?');
$stmt->bind_param('si', $vendorId, $userId);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$row) {
    echo json_encode(['status' => 'error', 'message' => 'Vendor not found.']);
    exit;
}

$out = ['status' => 'success'];
$perms = ['successUrl' => 'success_url', 'terminateUrl' => 'terminate_url', 'quotafullUrl' => 'quotafull_url', 'securityTerminateUrl' => 'security_terminate_url'];
foreach ($perms as $field => $perm) {
    // Partners only receive the URLs they are allowed to see.
    $out[$field] = checkPermission('redirect', $perm) ? clean_text($row[$field] ?? '') : '';
}
echo json_encode($out);
