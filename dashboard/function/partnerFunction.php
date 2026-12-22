<?php
/* Partner (collaborator) access management for the logged-in owner. */
require __DIR__ . '/../db.php';
require_login();
require_post();

$loginId = current_user_id();
$listPage = base_url() . '/dashboard/add-partner';

/** Permission JSON from the posted form, limited to the owner's own projects / vendors. */
function posted_permissions(mysqli $conn, $loginId)
{
    $perm = normalize_partner_permissions($_POST);
    foreach (['pids' => ['project', 'pid'], 'vendor_ids' => ['vendors', 'vendor_id']] as $list => $src) {
        if (empty($perm[$list])) {
            continue;
        }
        $marks = implode(',', array_fill(0, count($perm[$list]), '?'));
        $stmt = $conn->prepare("SELECT {$src[1]} FROM {$src[0]} WHERE login_id = ? AND {$src[1]} IN ($marks)");
        $params = array_merge([$loginId], $perm[$list]);
        $stmt->bind_param('i' . str_repeat('s', count($perm[$list])), ...$params);
        $stmt->execute();
        $owned = array_map('strval', array_column($stmt->get_result()->fetch_all(MYSQLI_ASSOC), $src[1]));
        $stmt->close();
        $perm[$list] = array_values(array_intersect($perm[$list], $owned));
        if (!$perm[$list]) {
            unset($perm[$list]);
        }
    }
    return json_encode($perm, JSON_UNESCAPED_SLASHES);
}

/* ---------- create ---------- */
if (isset($_POST['insert_permission'])) {
    enforce_plan_limit('partners', $listPage);
    $json = posted_permissions($conn, $loginId);
    $name = input($_POST, 'partner_name', 255);
    $stmt = $conn->prepare('SELECT COUNT(*) FROM permission WHERE user_id = ?');
    do {
        $partnerId = bin2hex(random_bytes(8));
        $stmt->bind_param('s', $partnerId);
        $stmt->execute();
        $exists = (int) $stmt->get_result()->fetch_row()[0] > 0;
    } while ($exists);
    $stmt->close();

    $stmt = $conn->prepare('INSERT INTO permission (user_id, name, login_id, section_name, created_at) VALUES (?, ?, ?, ?, ?)');
    $stmt->bind_param('ssiss', $partnerId, $name, $loginId, $json, $created_at);
    $stmt->execute();
    $stmt->close();
    flash('success', 'Partner created. Partner ID: ' . $partnerId);
    log_activity('partner_created', $partnerId);
    safe_redirect($listPage);
}

/* ---------- update ---------- */
if (isset($_POST['update_permission'])) {
    $partnerId = input($_POST, 'user_id', 64);
    $json = posted_permissions($conn, $loginId);
    $name = input($_POST, 'partner_name', 255);
    $stmt = $conn->prepare('UPDATE permission SET section_name = ?, name = ? WHERE user_id = ? AND login_id = ?');
    $stmt->bind_param('sssi', $json, $name, $partnerId, $loginId);
    $stmt->execute();
    $stmt->close();

    $stmt = $conn->prepare('SELECT COUNT(*) FROM permission WHERE user_id = ? AND login_id = ?');
    $stmt->bind_param('si', $partnerId, $loginId);
    $stmt->execute();
    $found = (int) $stmt->get_result()->fetch_row()[0] > 0;
    $stmt->close();
    flash($found ? 'success' : 'error', $found ? 'Permission updated successfully.' : 'Partner not found.');
    if ($found) {
        log_activity('partner_updated', $partnerId);
    }
    safe_redirect($listPage);
}

/* ---------- delete ---------- */
if (isset($_POST['permission-delete'])) {
    $id = (int) ($_POST['id'] ?? 0);
    $stmt = $conn->prepare('DELETE FROM permission WHERE id = ? AND login_id = ?');
    $stmt->bind_param('ii', $id, $loginId);
    $stmt->execute();
    $ok = $stmt->affected_rows > 0;
    $stmt->close();
    flash($ok ? 'success' : 'error', $ok ? 'Partner deleted successfully' : 'Partner not found.');
    if ($ok) {
        log_activity('partner_deleted', 'Partner #' . $id);
    }
    safe_redirect($listPage);
}

/* ---------- two-step login reset (partner lost or changed phone) ---------- */
if (isset($_POST['twofa-reset'])) {
    $id = (int) ($_POST['id'] ?? 0);
    $rows = db_rows('SELECT user_id, name FROM permission WHERE id = ? AND login_id = ?', 'ii', [$id, $loginId]);
    if ($rows) {
        twofa_clear('partner', $rows[0]['user_id']);
        log_activity('twofa_reset', 'Two-step login reset for partner ' . $rows[0]['name']);
        flash('success', 'Two-step login reset. ' . $rows[0]['name'] . ' sets up the app again at the next login.');
    } else {
        flash('error', 'Partner not found.');
    }
    safe_redirect($listPage);
}

/* ---------- status toggle ---------- */
if (isset($_POST['status-btn'])) {
    $id = (int) ($_POST['id'] ?? 0);
    $stmt = $conn->prepare('UPDATE permission SET status = IF(status = 1, 0, 1) WHERE id = ? AND login_id = ?');
    $stmt->bind_param('ii', $id, $loginId);
    $stmt->execute();
    $ok = $stmt->affected_rows > 0;
    $stmt->close();
    flash($ok ? 'success' : 'error', $ok ? 'Status updated successfully' : 'Partner not found.');
    safe_redirect($listPage);
}

safe_redirect($listPage);
