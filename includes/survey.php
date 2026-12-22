<?php
/**
 * Survey redirect helpers shared by dashboard/assign.php and dashboard/result/*.php.
 *
 * Result codes stored in assign.result:
 *   0 = in progress, 1 = success, 2 = quotafull, 3 = terminate, 4 = security terminate
 */

function survey_types()
{
    return [
        1 => ['type' => 'success',            'column' => 'successUrl'],
        2 => ['type' => 'quotafull',          'column' => 'quotafullUrl'],
        3 => ['type' => 'terminate',          'column' => 'terminateUrl'],
        4 => ['type' => 'security-terminate', 'column' => 'securityTerminateUrl'],
    ];
}

function survey_result_type($code)
{
    $types = survey_types();
    return isset($types[$code]) ? $types[$code]['type'] : null;
}

function survey_result_code($type)
{
    foreach (survey_types() as $code => $t) {
        if ($t['type'] === $type) {
            return $code;
        }
    }
    return null;
}

/**
 * URL to send a respondent to for a result: the vendor's redirect URL (with
 * {uid} replaced by the vendor's own respondent id) or our status page.
 */
function survey_vendor_redirect(array $redirectRow, $type, $vendorUid, $pid = '')
{
    $code = survey_result_code($type);
    $column = survey_types()[$code]['column'];
    $url = clean_url($redirectRow[$column] ?? '');
    if ($url) {
        return str_replace('{uid}', rawurlencode((string) $vendorUid), $url);
    }
    $query = ['uid' => (string) $vendorUid];
    if ((string) $pid !== '') {
        $query['pid'] = (string) $pid;
    }
    return main_url() . '/dashboard/result/' . $type . '1?' . http_build_query($query);
}

/**
 * Handles a result callback from the client's survey: /dashboard/result/<type>?uid=<assign_uid>
 * The result is recorded only once (while still "in progress").
 */
function survey_handle_result($type)
{
    global $conn;
    $code = survey_result_code($type);
    $assignUid = input($_GET, 'uid', 255);
    if ($code === null || $assignUid === '') {
        safe_redirect(main_url() . '/404');
    }

    $stmt = $conn->prepare('SELECT a.id, a.uid, a.pid, r.successUrl, r.quotafullUrl, r.terminateUrl, r.securityTerminateUrl
                            FROM assign a
                            LEFT JOIN redirecturl r
                                ON r.project_link_id = a.project_link_id AND r.vendor_id = a.vendor_id AND r.login_id = a.login_id
                            WHERE a.assign_uid = ?
                            ORDER BY r.id DESC
                            LIMIT 1');
    $stmt->bind_param('s', $assignUid);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$row) {
        // Unknown id: just show the status page.
        safe_redirect(main_url() . '/dashboard/result/' . $type . '1?' . http_build_query(['uid' => $assignUid]));
    }

    $ip = client_ip();
    $now = legacy_now();
    $id = (int) $row['id'];
    $nowTs = time();
    $stmt = $conn->prepare('UPDATE assign SET result = ?, receiver_ip = ?, updated_at = ?, updated_ts = ? WHERE id = ? AND result = 0');
    $stmt->bind_param('issii', $code, $ip, $now, $nowTs, $id);
    $stmt->execute();
    $changed = $stmt->affected_rows > 0;
    $stmt->close();
    // Pro: auto-pause at target, alerts and webhooks (after the respondent is redirected).
    if ($changed && function_exists('pro_after_result')) {
        try {
            pro_after_result($id);
        } catch (Throwable $e) {
            error_log('[PrimeBzr] pro_after_result: ' . $e->getMessage());
        }
    }

    safe_redirect(survey_vendor_redirect($row, $type, $row['uid'], $row['pid']));
}

/** Renders the public status page shown when a vendor has no redirect URL. */
function survey_status_page($type)
{
    $pages = [
        'success'            => ['Success', '#4CAF50', 'Your survey with User ID: %s has been successfully submitted.'],
        'quotafull'          => ['Quotafull', '#0d6efd', 'Unfortunately, User ID: %s quota has been reached. No further submissions are allowed.'],
        'terminate'          => ['Terminated', '#dc3545', 'Unfortunately, your survey with User ID: %s has been terminated and cannot be completed.'],
        'security-terminate' => ['Security Terminate', '#0DCAF0', 'Unfortunately, this submission is flagged as Security Terminate for User ID: %s.'],
    ];
    list($label, $color, $message) = $pages[$type];
    $uid = input($_GET, 'uid', 255);
    $pid = input($_GET, 'pid', 50);
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Survey Status</title>
    <style>
        body { font-family: Arial, sans-serif; background-color: #f4f4f4; margin: 0; padding: 0; }
        .container { width: 80%; margin: 50px auto; padding: 20px; background-color: #fff; box-shadow: 0 4px 8px rgba(0,0,0,.1); border-radius: 8px; }
        h1 { text-align: center; font-size: 28px; color: #333; }
        p { font-size: 16px; color: #555; text-align: center; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { padding: 12px 15px; text-align: center; border: 1px solid #ddd; word-break: break-all; }
        th { background-color: <?= $color ?>; color: #fff; font-size: 16px; }
        .status { color: <?= $color ?>; font-weight: bold; }
    </style>
</head>
<body>
    <div class="container">
        <h1>Survey Status</h1>
        <p><?= sprintf($message, e($uid)) ?></p>
        <table>
            <thead>
                <tr><th>UID</th><th>PID</th><th>IP Address</th><th>Status</th></tr>
            </thead>
            <tbody>
                <tr>
                    <td><?= e($uid) ?></td>
                    <td><?= e($pid) ?></td>
                    <td><?= e(client_ip()) ?></td>
                    <td><span class="status"><?= e($label) ?></span></td>
                </tr>
            </tbody>
        </table>
    </div>
</body>
</html>
    <?php
    exit;
}
