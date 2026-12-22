<?php
/**
 * Vendor form handler (add / update / delete).
 * Shared by dashboard/function/vendorfunction.php and partner/function/vendorfunction.php.
 */
require_login();
require_post();

$user_id = current_user_id();
$urlFields = ['successUrl' => 'Success URL', 'terminateUrl' => 'Terminate URL', 'quotafullUrl' => 'Quotafull URL', 'securityTerminateUrl' => 'Security Terminate URL'];

/* ========================= ADD VENDOR ========================= */
if (isset($_POST['add-vendor'])) {
    require_permission(['module', 'addvendors']);
    enforce_plan_limit('vendors', app_url('all-vendors'));
    $data = ['name' => input($_POST, 'name'), 'email' => input($_POST, 'email')];
    foreach ($urlFields as $field => $label) {
        $data[$field] = clean_url($_POST[$field] ?? '');
        if ($data[$field] === false) {
            flash('error', $label . ' is not a valid http(s) URL.');
            safe_redirect(app_url('add-vendor'));
        }
    }
    if ($data['name'] === '') {
        flash('error', 'Vendor name is required.');
        safe_redirect(app_url('add-vendor'));
    }
    if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
        flash('error', 'Invalid email address.');
        safe_redirect(app_url('add-vendor'));
    }

    $vendor_id = unique_numeric_id($conn, 'vendors', 'vendor_id');
    $stmt = $conn->prepare('INSERT INTO vendors (vendor_id, name, email, successUrl, terminateUrl, quotafullUrl, securityTerminateUrl, created_at, login_id)
                            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
    $stmt->bind_param('ssssssssi', $vendor_id, $data['name'], $data['email'], $data['successUrl'], $data['terminateUrl'],
        $data['quotafullUrl'], $data['securityTerminateUrl'], $created_at, $user_id);
    $stmt->execute();
    $stmt->close();
    // Pro: the owner wants to approve what partners add. The vendor stays off until then.
    if (partner_needs_approval()) {
        db_exec('UPDATE vendors SET status = 2 WHERE vendor_id = ? AND login_id = ?', 'si', [$vendor_id, $user_id]);
        log_activity('vendor_created', $data['name'] . ' (' . $vendor_id . ') · waiting for approval');
        flash('success', 'Vendor sent for approval. It can be used once the account owner approves it.');
        safe_redirect(app_url('add-vendor'));
    }
    flash('success', 'Vendor added successfully. Vendor ID: ' . $vendor_id);
    log_activity('vendor_created', $data['name'] . ' (' . $vendor_id . ')');
    safe_redirect(app_url('add-vendor'));
}

/* ========================= UPDATE VENDOR ========================= */
if (isset($_POST['update-vendor'])) {
    require_permission(['action', 'edit']);
    $vendor_id = input($_POST, 'vendor_id', 50);
    $editPage = app_url('edit-vendor?vendor_id=' . rawurlencode($vendor_id));
    if (!can_access_vendor($vendor_id)) {
        flash('error', 'You do not have access to this vendor.');
        safe_redirect(app_url('all-vendors'));
    }

    $stmt = $conn->prepare('SELECT name, email, successUrl, terminateUrl, quotafullUrl, securityTerminateUrl FROM vendors WHERE vendor_id = ? AND login_id = ?');
    $stmt->bind_param('si', $vendor_id, $user_id);
    $stmt->execute();
    $current = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if (!$current) {
        flash('error', 'Vendor not found.');
        safe_redirect(app_url('all-vendors'));
    }

    // Fields that are hidden from a partner are not posted: keep their current value.
    $data = [];
    foreach (['name', 'email'] as $field) {
        $data[$field] = array_key_exists($field, $_POST) ? input($_POST, $field) : clean_text($current[$field]);
    }
    foreach ($urlFields as $field => $label) {
        $value = array_key_exists($field, $_POST) ? $_POST[$field] : (string) $current[$field];
        $data[$field] = clean_url($value);
        if ($data[$field] === false) {
            flash('error', $label . ' is not a valid http(s) URL.');
            safe_redirect($editPage);
        }
    }
    if ($data['name'] === '' || !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
        flash('error', 'Please enter a vendor name and a valid email address.');
        safe_redirect($editPage);
    }

    $stmt = $conn->prepare('UPDATE vendors SET name = ?, email = ?, successUrl = ?, terminateUrl = ?, quotafullUrl = ?, securityTerminateUrl = ?
                            WHERE vendor_id = ? AND login_id = ?');
    $stmt->bind_param('sssssssi', $data['name'], $data['email'], $data['successUrl'], $data['terminateUrl'],
        $data['quotafullUrl'], $data['securityTerminateUrl'], $vendor_id, $user_id);
    $stmt->execute();
    $stmt->close();
    flash('success', 'Vendor updated successfully.');
    log_activity('vendor_updated', $data['name'] . ' (' . $vendor_id . ')');
    safe_redirect($editPage);
}

/* ========================= DELETE VENDOR ========================= */
if (isset($_POST['deletevendor'])) {
    require_permission(['action', 'delete']);
    $vendor_id = input($_POST, 'vendor_id', 50);
    if (!can_access_vendor($vendor_id)) {
        flash('error', 'You do not have access to this vendor.');
        safe_redirect(app_url('all-vendors'));
    }
    $stmt = $conn->prepare('DELETE FROM vendors WHERE vendor_id = ? AND login_id = ?');
    $stmt->bind_param('si', $vendor_id, $user_id);
    $stmt->execute();
    $deleted = $stmt->affected_rows > 0;
    $stmt->close();
    flash($deleted ? 'success' : 'error', $deleted ? 'Vendor deleted successfully.' : 'Vendor not found.');
    if ($deleted) {
        log_activity('vendor_deleted', 'Vendor ' . $vendor_id);
    }
    safe_redirect(app_url('all-vendors'));
}

safe_redirect(app_url('all-vendors'));
