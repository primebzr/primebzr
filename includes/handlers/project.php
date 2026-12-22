<?php
/**
 * Project form handler (add / update / delete project, delete survey link).
 * Shared by dashboard/function/projectfunction.php and partner/function/projectfunction.php.
 */
require_login();
require_post();

$user_id = current_user_id();

/** Reads the survey-link rows posted by the add/edit project forms. Returns [rows, error]. */
function posted_survey_links()
{
    $links = $_POST['surveyLink'] ?? [];
    if (!is_array($links)) {
        return [[], ''];
    }
    $ids = is_array($_POST['link_id'] ?? null) ? $_POST['link_id'] : [];
    $rows = [];
    foreach (array_values($links) as $i => $link) {
        $link = is_string($link) ? trim($link) : '';
        if ($link === '') {
            continue;
        }
        $url = clean_url($link);
        if ($url === false) {
            return [[], 'Survey link "' . $link . '" is not a valid http(s) URL.'];
        }
        $rows[] = [
            'id'      => (int) ($ids[$i] ?? 0),
            'link'    => $url,
            'target'  => max(0, (int) ($_POST['target'][$i] ?? 0)),
            'quotas'  => max(0, (int) ($_POST['quotas'][$i] ?? 0)),
            'country' => input($_POST['countryName'] ?? [], $i, 255),
            'cpi'     => input($_POST['cpi'] ?? [], $i, 50),
        ];
    }
    return [$rows, ''];
}

function back_to($page)
{
    safe_redirect(app_url($page));
}

/* ========================= ADD PROJECT ========================= */
if (isset($_POST['add-project']) || isset($_POST['add-project-mail'])) {
    require_permission(['module', 'addprojects']);
    enforce_plan_limit('projects', app_url('all-projects'));
    $sendMail = isset($_POST['add-project-mail']) && checkPermission('lead', 'mail');

    $clientName  = input($_POST, 'cname');
    $projectName = input($_POST, 'pname');
    $description = sanitize_html($_POST['editor1'] ?? '');

    if ($clientName === '' || $projectName === '') {
        flash('error', 'Please fill the required fields!');
        back_to('add-project');
    }
    list($links, $err) = posted_survey_links();
    if ($err !== '') {
        flash('error', $err);
        back_to('add-project');
    }
    if ($sendMail && trim(strip_tags($description)) === '') {
        flash('error', 'Write a description to send by mail.');
        back_to('add-project');
    }

    $pid = unique_numeric_id($conn, 'project', 'pid');
    $conn->begin_transaction();
    try {
        $nowTs = time();
        $stmt = $conn->prepare('INSERT INTO project (pid, cname, pname, editor1, created_at, login_id, created_ts) VALUES (?, ?, ?, ?, ?, ?, ?)');
        $stmt->bind_param('sssssii', $pid, $clientName, $projectName, $description, $created_at, $user_id, $nowTs);
        $stmt->execute();
        $stmt->close();

        $stmt = $conn->prepare('INSERT INTO surveylinks (pid, surveyLink, target, quotas, countryName, cpi, login_id) VALUES (?, ?, ?, ?, ?, ?, ?)');
        foreach ($links as $l) {
            $stmt->bind_param('ssiissi', $pid, $l['link'], $l['target'], $l['quotas'], $l['country'], $l['cpi'], $user_id);
            $stmt->execute();
        }
        $stmt->close();
        $conn->commit();
        if (partner_needs_approval()) {
            // Pro: waits for the owner's approval; takes no respondents until then.
            db_exec("UPDATE project SET status = 'pending' WHERE pid = ? AND login_id = ?", 'si', [$pid, $user_id]);
            flash('success', 'Project sent for approval (Project ID: ' . $pid . '). It goes live once the account owner approves it.');
            log_activity('project_created', $projectName . ' (PID ' . $pid . ') · waiting for approval');
        } else {
            flash('success', 'Project added successfully! Project ID: ' . $pid);
            log_activity('project_created', $projectName . ' (PID ' . $pid . ')');
        }
    } catch (Exception $e) {
        $conn->rollback();
        error('projectfunction', $e->getMessage());
        flash('error', 'Could not save the project. Please try again.');
        back_to('add-project');
    }

    if ($sendMail && !partner_needs_approval()) {
        $stmt = $conn->prepare('SELECT vendor_id, email FROM vendors WHERE login_id = ? AND status = 1');
        $stmt->bind_param('i', $user_id);
        $stmt->execute();
        $res = $stmt->get_result();
        while ($row = $res->fetch_assoc()) {
            if (can_access_vendor($row['vendor_id'])) {
                sendEmail($row['email'], 'Project | ' . $pid, $description);
            }
        }
        $stmt->close();
    }
    back_to('add-project');
}

/* ========================= UPDATE PROJECT ========================= */
if (isset($_POST['update-project']) || isset($_POST['update-project-mail'])) {
    require_permission(['action', 'edit']);
    $pid         = input($_POST, 'pid', 50);
    $clientName  = input($_POST, 'cname');
    $projectName = input($_POST, 'pname');
    $description = sanitize_html($_POST['editor1'] ?? '');
    $editPage    = 'edit-project?pid=' . rawurlencode($pid);

    if ($pid === '' || $clientName === '' || $projectName === '') {
        flash('error', 'Please fill the required fields!');
        back_to($editPage);
    }
    if (!can_access_pid($pid)) {
        flash('error', 'You do not have access to this project.');
        back_to('all-projects');
    }
    list($links, $err) = posted_survey_links();
    if ($err !== '') {
        flash('error', $err);
        back_to($editPage);
    }

    $conn->begin_transaction();
    try {
        $stmt = $conn->prepare('UPDATE project SET cname = ?, pname = ?, editor1 = ? WHERE pid = ? AND login_id = ?');
        $stmt->bind_param('ssssi', $clientName, $projectName, $description, $pid, $user_id);
        $stmt->execute();
        $stmt->close();

        $upd = $conn->prepare('UPDATE surveylinks SET surveyLink = ?, countryName = ?, cpi = ?, target = ?, quotas = ? WHERE id = ? AND pid = ? AND login_id = ?');
        $ins = $conn->prepare('INSERT INTO surveylinks (pid, surveyLink, target, quotas, countryName, cpi, login_id) VALUES (?, ?, ?, ?, ?, ?, ?)');
        foreach ($links as $l) {
            if ($l['id'] > 0) {
                $upd->bind_param('sssiiisi', $l['link'], $l['country'], $l['cpi'], $l['target'], $l['quotas'], $l['id'], $pid, $user_id);
                $upd->execute();
            } else {
                $ins->bind_param('ssiissi', $pid, $l['link'], $l['target'], $l['quotas'], $l['country'], $l['cpi'], $user_id);
                $ins->execute();
            }
        }
        $upd->close();
        $ins->close();
        $conn->commit();
        flash('success', 'Project updated successfully!');
        log_activity('project_updated', $projectName . ' (PID ' . $pid . ')');
    } catch (Exception $e) {
        $conn->rollback();
        error('projectfunction', $e->getMessage());
        flash('error', 'Could not update the project. Please try again.');
        back_to($editPage);
    }

    if (isset($_POST['update-project-mail']) && checkPermission('lead', 'mail')) {
        if (trim(strip_tags($description)) === '') {
            flash('error', 'Write a description to send by mail.');
            back_to($editPage);
        }
        $vendorIds = is_array($_POST['vendor_id'] ?? null) ? $_POST['vendor_id'] : [];
        $stmt = $conn->prepare('SELECT email FROM vendors WHERE vendor_id = ? AND login_id = ?');
        foreach ($vendorIds as $vendorId) {
            $vendorId = (string) $vendorId;
            if (!can_access_vendor($vendorId)) {
                continue;
            }
            $stmt->bind_param('si', $vendorId, $user_id);
            $stmt->execute();
            if ($row = $stmt->get_result()->fetch_assoc()) {
                sendEmail($row['email'], 'Project | ' . $pid, $description);
            }
        }
        $stmt->close();
    }
    back_to($editPage);
}

/* ========================= DELETE SURVEY LINK (AJAX) ========================= */
if (isset($_POST['deleteSurveyLink_id'])) {
    header('Content-Type: application/json');
    if (!checkPermission('action', 'delete') && !checkPermission('action', 'edit')) {
        echo json_encode(['status' => 'error', 'message' => 'Permission denied.']);
        exit;
    }
    $id = (int) $_POST['deleteSurveyLink_id'];
    $stmt = $conn->prepare('SELECT pid FROM surveylinks WHERE id = ? AND login_id = ?');
    $stmt->bind_param('ii', $id, $user_id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if (!$row || !can_access_pid($row['pid'])) {
        echo json_encode(['status' => 'error', 'message' => 'Survey link not found.']);
        exit;
    }
    $stmt = $conn->prepare('DELETE FROM surveylinks WHERE id = ? AND login_id = ?');
    $stmt->bind_param('ii', $id, $user_id);
    $stmt->execute();
    $stmt->close();
    echo json_encode(['status' => 'success']);
    exit;
}

/* ========================= DELETE PROJECT ========================= */
if (isset($_POST['deleteProject'])) {
    require_permission(['action', 'delete']);
    $pid = input($_POST, 'pid', 50);
    if ($pid === '' || !can_access_pid($pid)) {
        flash('error', 'Project not found.');
        back_to('all-projects');
    }
    $conn->begin_transaction();
    try {
        foreach (['DELETE FROM surveylinks WHERE pid = ? AND login_id = ?', 'DELETE FROM project WHERE pid = ? AND login_id = ?'] as $sql) {
            $stmt = $conn->prepare($sql);
            $stmt->bind_param('si', $pid, $user_id);
            $stmt->execute();
            $stmt->close();
        }
        $conn->commit();
        flash('success', 'Project deleted successfully!');
        log_activity('project_deleted', 'PID ' . $pid);
    } catch (Exception $e) {
        $conn->rollback();
        error('projectfunction', $e->getMessage());
        flash('error', 'Could not delete the project.');
    }
    back_to('all-projects');
}

/* ========================= PROJECT STATUS (live / paused / closed) ========================= */
if (isset($_POST['setProjectStatus'])) {
    require_permission(['action', 'edit']);
    $pid = input($_POST, 'pid', 50);
    $status = input($_POST, 'status', 10);
    if ($pid === '' || !can_access_pid($pid) || !in_array($status, ['live', 'paused', 'closed'], true)) {
        flash('error', 'Project not found.');
        back_to('all-projects');
    }
    if ((string) db_value('SELECT status FROM project WHERE pid = ? AND login_id = ?', 'si', [$pid, $user_id]) === 'pending') {
        flash('error', 'This project is waiting for approval in Team & approvals.');
        back_to('all-projects');
    }
    $stmt = $conn->prepare('UPDATE project SET status = ? WHERE pid = ? AND login_id = ?');
    $stmt->bind_param('ssi', $status, $pid, $user_id);
    $stmt->execute();
    $stmt->close();
    log_activity('project_status', 'PID ' . $pid . ' → ' . $status);
    flash('success', 'Project ' . $pid . ' is now ' . $status . ($status === 'live' ? '.' : '. New respondents are sent back to the vendor as quota full.'));
    back_to('all-projects');
}

back_to('all-projects');
