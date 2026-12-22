<?php
/** Add Project page body (dashboard + partner). Header/footer are included by the entry file. */
require_permission(['module', 'addprojects']);
?>
<div class="page-content">
    <div class="container-fluid">

        <div class="row">
            <div class="col-12">
                <div class="page-title-box d-sm-flex align-items-center justify-content-between">
                    <h4 class="mb-sm-0">Add Project</h4>
                    <div class="page-title-right">
                        <ol class="breadcrumb m-0">
                            <li class="breadcrumb-item"><a href="<?= e(app_url('')) ?>">Dashboard</a></li>
                            <li class="breadcrumb-item active">Add Project</li>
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
                                    <table class="table table-bordered pb-form-grid table-nowrap align-middle mb-0">
                                        <tbody>
                                            <tr>
                                                <td colspan="3"> Client Name <input type="text" name="cname" class="form-control" maxlength="255" required></td>
                                                <td colspan="3"> Project Name <input type="text" name="pname" class="form-control" maxlength="255" required></td>
                                            </tr>
                                            <tr>
                                                <td> Target <input type="number" min="0" name="target[]" class="form-control"></td>
                                                <td> Optimistic quotas <input type="number" min="0" name="quotas[]" class="form-control"></td>
                                                <td> CPI <input type="number" step="any" min="0" name="cpi[]" class="form-control" required></td>
                                                <td> Country Name <input type="text" name="countryName[]" class="form-control" required></td>
                                                <td>
                                                    <button type="button" class="btn btn-primary" id="addMoreLink">
                                                        <iconify-icon icon="subway:add"></iconify-icon> Add More
                                                    </button>
                                                </td>
                                            </tr>
                                            <tr>
                                                <td colspan="6">
                                                    Survey Link <small class="text-muted">(use {uid} where the respondent id should go)</small>
                                                    <input type="text" name="surveyLink[]" class="form-control" placeholder="https://example.com/survey?id={uid}">
                                                </td>
                                            </tr>
                                        </tbody>
                                        <tbody id="addLinkRow"></tbody>
                                        <tbody>
                                            <tr>
                                                <td colspan="6"> Description <textarea style="visibility: hidden;" id="editor1" name="editor1"></textarea></td>
                                            </tr>
                                            <tr>
                                                <td class="text-end" colspan="6">
                                                    <button type="submit" name="add-project" class="btn btn-success">Save Project</button>
                                                    <?php if (checkPermission('lead', 'mail')): ?>
                                                        <button type="submit" name="add-project-mail" class="btn btn-primary">Save &amp; Mail</button>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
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
document.addEventListener('DOMContentLoaded', function () {
    $('#addMoreLink').on('click', function () {
        $('#addLinkRow').append(
            '<tr class="added-row">' +
                '<td> Target <input type="number" min="0" name="target[]" class="form-control" required></td>' +
                '<td> Optimistic quotas <input type="number" min="0" name="quotas[]" class="form-control" required></td>' +
                '<td> CPI <input type="number" step="any" min="0" name="cpi[]" class="form-control" required></td>' +
                '<td> Country Name <input type="text" name="countryName[]" class="form-control" required></td>' +
                '<td><button type="button" class="btn btn-danger removeRow"><iconify-icon icon="fa-solid:trash"></iconify-icon></button></td>' +
            '</tr>' +
            '<tr class="added-row"><td colspan="6"> Survey Link <input type="text" name="surveyLink[]" class="form-control"></td></tr>'
        );
    });
    $(document).on('click', '.removeRow', function () {
        $(this).closest('tr').next('tr').remove();
        $(this).closest('tr').remove();
    });
});
</script>
