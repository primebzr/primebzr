<?php
/** Edit Project page body (dashboard + partner). Header/footer are included by the entry file. */
require_permission(['action', 'edit'], ['action', 'view']);
$canEdit = checkPermission('action', 'edit');
$loginId = current_user_id();
$pid = input($_GET, 'pid', 50);

$project = null;
if ($pid !== '' && can_access_pid($pid)) {
    $stmt = $conn->prepare('SELECT * FROM project WHERE pid = ? AND login_id = ?');
    $stmt->bind_param('si', $pid, $loginId);
    $stmt->execute();
    $project = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}
if (!$project) {
    flash('error', 'Project not found!');
    echo '<script>window.location.href = ' . json_encode(app_url('all-projects')) . ';</script>';
    return;
}

$stmt = $conn->prepare('SELECT * FROM surveylinks WHERE pid = ? AND login_id = ? ORDER BY id');
$stmt->bind_param('si', $pid, $loginId);
$stmt->execute();
$surveyLinks = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Vendors this project is assigned to (for "Send Update Mail").
$stmt = $conn->prepare('SELECT DISTINCT v.vendor_id, v.name FROM redirecturl r
                        JOIN vendors v ON v.vendor_id = r.vendor_id AND v.login_id = r.login_id
                        WHERE r.pid = ? AND r.login_id = ?');
$stmt->bind_param('si', $pid, $loginId);
$stmt->execute();
$assignedVendors = array_filter($stmt->get_result()->fetch_all(MYSQLI_ASSOC), function ($v) {
    return can_access_vendor($v['vendor_id']);
});
$stmt->close();
$ro = $canEdit ? '' : ' readonly';
?>
<div class="page-content">
    <div class="container-fluid">

        <div class="row">
            <div class="col-12">
                <div class="page-title-box d-sm-flex align-items-center justify-content-between">
                    <h4 class="mb-sm-0"><?= $canEdit ? 'Edit' : 'View' ?> Project</h4>
                    <div class="page-title-right">
                        <ol class="breadcrumb m-0">
                            <li class="breadcrumb-item"><a href="<?= e(app_url('')) ?>">Dashboard</a></li>
                            <li class="breadcrumb-item active"><?= $canEdit ? 'Edit' : 'View' ?> Project</li>
                        </ol>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-xl-12">
                <div class="card">
                    <div class="card-body">
                        <div class="live-preview">
                            <div class="table-responsive">
                                <form action="<?= e(app_url('function/projectfunction.php')) ?>" method="post">
                                    <input type="hidden" name="pid" value="<?= e($project['pid']) ?>">
                                    <table class="table table-bordered pb-form-grid table-nowrap align-middle mb-0">
                                        <tbody>
                                            <tr>
                                                <td colspan="2"> Client Name <input type="text" name="cname" class="form-control" maxlength="255" value="<?= e($project['cname']) ?>"<?= $ro ?>></td>
                                                <td colspan="3"> Project Name <input type="text" name="pname" class="form-control" maxlength="255" value="<?= e($project['pname']) ?>"<?= $ro ?>></td>
                                            </tr>
                                        </tbody>

                                        <?php foreach ($surveyLinks as $link): ?>
                                            <tbody id="row_<?= (int) $link['id'] ?>">
                                                <tr>
                                                    <td> Target <input type="number" min="0" name="target[]" class="form-control" value="<?= e($link['target']) ?>"<?= $ro ?>></td>
                                                    <td> Optimistic quotas <input type="number" min="0" name="quotas[]" class="form-control" value="<?= e($link['quotas']) ?>"<?= $ro ?>></td>
                                                    <td> CPI <input type="text" name="cpi[]" class="form-control" value="<?= e($link['cpi']) ?>" required<?= $ro ?>></td>
                                                    <td colspan="2"> Country Name <input type="text" name="countryName[]" class="form-control" value="<?= e($link['countryName']) ?>" required<?= $ro ?>></td>
                                                </tr>
                                                <tr>
                                                    <td colspan="5">
                                                        Survey Link
                                                        <?php if ($canEdit): ?>
                                                            <a href="javascript:void(0);" onclick="deleteSurveyLink(<?= (int) $link['id'] ?>)" title="Delete survey link">
                                                                <svg xmlns="http://www.w3.org/2000/svg" width="1.2em" height="1.2em" viewBox="0 0 24 24"><path fill="red" d="M9.808 17h1V8h-1zm3.384 0h1V8h-1zM6 20V6H5V5h4v-.77h6V5h4v1h-1v14z"></path></svg>
                                                            </a>
                                                        <?php endif; ?>
                                                        <input type="hidden" name="link_id[]" value="<?= (int) $link['id'] ?>">
                                                        <input type="text" name="surveyLink[]" class="form-control" value="<?= e(clean_text($link['surveyLink'])) ?>"<?= $ro ?>>
                                                    </td>
                                                </tr>
                                            </tbody>
                                        <?php endforeach; ?>

                                        <tbody id="addLinkRow"></tbody>
                                        <tbody>
                                            <?php if ($canEdit): ?>
                                                <tr>
                                                    <td colspan="5" class="text-end">
                                                        <button type="button" class="btn btn-primary" id="addMoreLink">
                                                            <iconify-icon icon="subway:add"></iconify-icon> Add More
                                                        </button>
                                                    </td>
                                                </tr>
                                            <?php endif; ?>
                                            <tr>
                                                <td colspan="5"> Description <textarea style="visibility: hidden;" id="editor1" name="editor1"><?= e_textarea($project['editor1']) ?></textarea></td>
                                            </tr>
                                            <?php if ($canEdit): ?>
                                                <tr>
                                                    <td class="text-end" colspan="5">
                                                        <button type="submit" name="update-project" class="btn btn-success">Update Project</button>
                                                        <?php if (checkPermission('lead', 'mail')): ?>
                                                            <button type="button" class="btn btn-primary" onclick="document.getElementById('vendor-list').style.display='block'">Send Update Mail</button>
                                                        <?php endif; ?>
                                                    </td>
                                                </tr>
                                                <tr>
                                                    <td class="text-end" colspan="5">
                                                        <div id="vendor-list" style="display: none;">
                                                            <h3>Select Vendor(s):</h3>
                                                            <?php if (!$assignedVendors): ?>
                                                                <p class="text-muted">This project is not assigned to any vendor yet.</p>
                                                            <?php endif; ?>
                                                            <?php foreach ($assignedVendors as $v): ?>
                                                                <div style="margin: 30px;">
                                                                    <label>
                                                                        <input type="checkbox" name="vendor_id[]" value="<?= e($v['vendor_id']) ?>" class="vendor-checkbox" onchange="toggleSubmitButton()">
                                                                        <?= e($v['name']) ?>
                                                                    </label>
                                                                </div>
                                                            <?php endforeach; ?>
                                                            <button type="submit" name="update-project-mail" id="submit-button" class="btn btn-success" style="display: none;">Submit</button>
                                                        </div>
                                                    </td>
                                                </tr>
                                            <?php endif; ?>
                                        </tbody>
                                    </table>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    </div>
</div>

<script>
var projectFunctionUrl = <?= json_encode(app_url('function/projectfunction.php')) ?>;

document.addEventListener('DOMContentLoaded', function () {
    $('#addMoreLink').on('click', function () {
        $('#addLinkRow').append(
            '<tr class="added-row">' +
                '<td> Target <input type="number" min="0" name="target[]" class="form-control" required></td>' +
                '<td> Optimistic quotas <input type="number" min="0" name="quotas[]" class="form-control" required></td>' +
                '<td> CPI <input type="text" name="cpi[]" class="form-control" required></td>' +
                '<td> Country Name <input type="text" name="countryName[]" class="form-control" required></td>' +
                '<td><button type="button" class="btn btn-danger removeRow"><iconify-icon icon="fa-solid:trash"></iconify-icon></button></td>' +
            '</tr>' +
            '<tr class="added-row"><td colspan="5"> Survey Link <input type="hidden" name="link_id[]" value="0">' +
                '<input type="text" name="surveyLink[]" class="form-control"></td></tr>'
        );
    });
    $(document).on('click', '.removeRow', function () {
        $(this).closest('tr').next('tr').remove();
        $(this).closest('tr').remove();
    });
});

function toggleSubmitButton() {
    var anyChecked = document.querySelectorAll('.vendor-checkbox:checked').length > 0;
    document.getElementById('submit-button').style.display = anyChecked ? 'inline-block' : 'none';
}

function deleteSurveyLink(id) {
    if (!confirm('Are you sure you want to delete this survey link?')) {
        return;
    }
    $.ajax({
        url: projectFunctionUrl,
        type: 'POST',
        dataType: 'json',
        data: { deleteSurveyLink_id: id },
        success: function (res) {
            if (res.status === 'success') {
                $('#row_' + id).remove();
                alert('Survey link deleted successfully!');
            } else {
                alert('Error: ' + res.message);
            }
        },
        error: function () {
            alert('Something went wrong!');
        }
    });
}
</script>
