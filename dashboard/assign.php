<?php
/**
 * Public survey entry link shared with vendors:
 *   /dashboard/assign?p=<base64("surveyLinkId,vendorId,ownerId")>&uid=<respondent id>
 * Records the respondent and redirects to the client's survey.
 */
require __DIR__ . '/db.php';
require_once PB_ROOT . '/includes/survey.php';

function assign_fail($why)
{
    error('assign.php', $why);
    safe_redirect(main_url() . '/404');
}

$uid = input($_GET, 'uid', 255);
$encoded = (string) ($_GET['p'] ?? '');
if ($uid === '' || $encoded === '') {
    assign_fail('Missing p or uid');
}

$decoded = base64_decode($encoded, true);
$parts = $decoded === false ? [] : explode(',', $decoded);
if (count($parts) !== 3 || !ctype_digit($parts[0]) || !ctype_digit($parts[1]) || !ctype_digit($parts[2])) {
    assign_fail('Invalid p parameter');
}
list($project_link_id, $vendor_id, $login_id) = [(int) $parts[0], $parts[1], (int) $parts[2]];
$ip = client_ip();

// Owner must be active and the link must be assigned to this vendor.
$stmt = $conn->prepare('SELECT r.pid, r.successUrl, r.quotafullUrl, r.terminateUrl, r.securityTerminateUrl, s.surveyLink, s.target, p.status
                        FROM redirecturl r
                        JOIN loginadmin u ON u.id = r.login_id AND u.status = 1
                        JOIN surveylinks s ON s.id = r.project_link_id AND s.login_id = r.login_id
                        LEFT JOIN project p ON p.pid = r.pid AND p.login_id = r.login_id
                        WHERE r.project_link_id = ? AND r.vendor_id = ? AND r.login_id = ?
                        LIMIT 1');
$stmt->bind_param('isi', $project_link_id, $vendor_id, $login_id);
$stmt->execute();
$project = $stmt->get_result()->fetch_assoc();
$stmt->close();
if (!$project) {
    assign_fail("Project not found. PLID: $project_link_id, VID: $vendor_id, LoginID: $login_id");
}
$pid = $project['pid'];

// Paused / closed projects take no new respondents: send them back as quota full.
if (($project['status'] ?? 'live') !== 'live' && $project['status'] !== null) {
    safe_redirect(survey_vendor_redirect($project, 'quotafull', $uid));
}

// Same IP already took this project: send them to the vendor page matching their earlier result.
$stmt = $conn->prepare('SELECT result FROM assign WHERE pid = ? AND ip = ? AND login_id = ? ORDER BY id DESC LIMIT 1');
$stmt->bind_param('ssi', $pid, $ip, $login_id);
$stmt->execute();
$previous = $stmt->get_result()->fetch_assoc();
$stmt->close();
if ($previous) {
    $type = survey_result_type((int) $previous['result']) ?: 'terminate';
    safe_redirect(survey_vendor_redirect($project, $type, $uid));
}

// Target reached -> quota full.
$target = (int) $project['target'];
if ($target > 0) {
    $stmt = $conn->prepare('SELECT COUNT(*) FROM assign WHERE project_link_id = ? AND login_id = ?');
    $stmt->bind_param('ii', $project_link_id, $login_id);
    $stmt->execute();
    $assigned = (int) $stmt->get_result()->fetch_row()[0];
    $stmt->close();
    if ($assigned >= $target) {
        safe_redirect(survey_vendor_redirect($project, 'quotafull', $uid));
    }
}

$surveyLink = clean_url($project['surveyLink']);
if (!$surveyLink) {
    assign_fail("Invalid survey link for PID: $pid");
}

$assign_uid = random_assign_uid();
$now = legacy_now();
$empty = '';
$zero = 0;
$nowTs = time();
$stmt = $conn->prepare('INSERT INTO assign (pid, project_link_id, vendor_id, uid, assign_uid, result, ip, created_at, updated_at, login_id, created_ts)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
$stmt->bind_param('sisssisssii', $pid, $project_link_id, $vendor_id, $uid, $assign_uid, $zero, $ip, $now, $empty, $login_id, $nowTs);
$stmt->execute();
$newLeadId = (int) $stmt->insert_id;
$stmt->close();
if ($newLeadId > 0 && function_exists('pro_after_entry')) {
    try {
        pro_after_entry($newLeadId);
    } catch (Throwable $e) {
        error_log('[PrimeBzr] pro_after_entry: ' . $e->getMessage());
    }
}

safe_redirect(str_replace('{uid}', rawurlencode($assign_uid), $surveyLink));
