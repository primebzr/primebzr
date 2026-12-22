<?php
/**
 * Assign / unassign a project survey link to a vendor.
 * Shared by dashboard/function/assignProjectfunction.php and partner/function/assignProjectfunction.php.
 */
require_login();
require_post();

$user_id = current_user_id();
$pid = input($_POST, 'pid', 50);
$backPage = app_url('assign-project?pid=' . rawurlencode($pid));

if (APP_CONTEXT === 'partner') {
    checkPlanStatus();
}
if ($pid === '' || !can_access_pid($pid)) {
    flash('error', 'Project not found.');
    safe_redirect(app_url('all-projects'));
}

/* ========================= ASSIGN ========================= */
if (isset($_POST['assign-project'])) {
    require_permission(['action', 'assign']);
    $project_link_id = (int) ($_POST['project_link_id'] ?? 0);
    $vendor_id = input($_POST, 'vendor_id', 50);
    $cpi = input($_POST, 'cpi', 50);
    $cpiValue = is_numeric($cpi) ? $cpi : '0';

    $urls = [];
    foreach (['successUrl', 'terminateUrl', 'quotafullUrl', 'securityTerminateUrl'] as $field) {
        $urls[$field] = clean_url($_POST[$field] ?? '');
        if ($urls[$field] === false) {
            flash('error', 'One of the redirect URLs is not a valid http(s) URL.');
            safe_redirect($backPage);
        }
    }

    // Survey link must belong to this project and user; vendor must belong to this user.
    $stmt = $conn->prepare('SELECT id FROM surveylinks WHERE id = ? AND pid = ? AND login_id = ?');
    $stmt->bind_param('isi', $project_link_id, $pid, $user_id);
    $stmt->execute();
    $linkOk = (bool) $stmt->get_result()->fetch_row();
    $stmt->close();

    $stmt = $conn->prepare('SELECT successUrl, terminateUrl, quotafullUrl, securityTerminateUrl FROM vendors WHERE vendor_id = ? AND login_id = ? AND status = 1');
    $stmt->bind_param('si', $vendor_id, $user_id);
    $stmt->execute();
    $vendorRow = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    $vendorOk = (bool) $vendorRow;
    // URL fields hidden from a partner are not posted: use the vendor defaults.
    foreach ($urls as $field => $value) {
        if ($vendorRow && !array_key_exists($field, $_POST)) {
            $urls[$field] = (string) clean_url((string) $vendorRow[$field]);
        }
    }

    if (!$linkOk || !$vendorOk || !can_access_vendor($vendor_id)) {
        flash('error', 'Please select a valid vendor and survey link.');
        safe_redirect($backPage);
    }

    $stmt = $conn->prepare('SELECT id FROM redirecturl WHERE project_link_id = ? AND vendor_id = ? AND pid = ? AND login_id = ?');
    $stmt->bind_param('issi', $project_link_id, $vendor_id, $pid, $user_id);
    $stmt->execute();
    $exists = (bool) $stmt->get_result()->fetch_row();
    $stmt->close();
    if ($exists) {
        flash('error', 'Project already assigned to vendor!');
        safe_redirect($backPage);
    }

    $stmt = $conn->prepare('INSERT INTO redirecturl (pid, project_link_id, cpi, vendor_id, successUrl, terminateUrl, quotafullUrl, securityTerminateUrl, created_at, login_id)
                            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
    $stmt->bind_param('sisssssssi', $pid, $project_link_id, $cpiValue, $vendor_id, $urls['successUrl'], $urls['terminateUrl'],
        $urls['quotafullUrl'], $urls['securityTerminateUrl'], $created_at, $user_id);
    $stmt->execute();
    $stmt->close();
    flash('success', 'Project assigned successfully!');
    log_activity('project_assigned', 'PID ' . $pid . ' to vendor ' . $vendor_id);
    safe_redirect($backPage);
}

/* ========================= UNASSIGN ========================= */
if (isset($_POST['delete-assign-project'])) {
    require_permission(['action', 'delete']);
    $id = (int) ($_POST['id'] ?? 0);
    $allowedVendors = partner_allowed_vendor_ids();
    if ($allowedVendors !== null) {
        $stmt = $conn->prepare('SELECT vendor_id FROM redirecturl WHERE id = ? AND login_id = ?');
        $stmt->bind_param('ii', $id, $user_id);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if (!$row || !can_access_vendor($row['vendor_id'])) {
            flash('error', 'You do not have access to this assignment.');
            safe_redirect($backPage);
        }
    }
    $stmt = $conn->prepare('DELETE FROM redirecturl WHERE id = ? AND pid = ? AND login_id = ?');
    $stmt->bind_param('isi', $id, $pid, $user_id);
    $stmt->execute();
    $stmt->close();
    flash('success', 'Project unassigned successfully!');
    log_activity('assignment_removed', 'PID ' . $pid);
    safe_redirect($backPage);
}

safe_redirect($backPage);
