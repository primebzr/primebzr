<?php
/** Add Vendor page body (dashboard + partner). Header/footer are included by the entry file. */
require_permission(['module', 'addvendors']);
?>
<div class="page-content">
    <div class="container-fluid">

        <div class="row">
            <div class="col-12">
                <div class="page-title-box d-sm-flex align-items-center justify-content-between">
                    <h4 class="mb-sm-0">Add Vendor</h4>
                    <div class="page-title-right">
                        <ol class="breadcrumb m-0">
                            <li class="breadcrumb-item"><a href="<?= e(app_url('')) ?>">Dashboard</a></li>
                            <li class="breadcrumb-item active">Add Vendor</li>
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
                                <form action="<?= e(app_url('function/vendorfunction.php')) ?>" method="post">
                                    <table class="table table-bordered pb-form-grid table-nowrap align-middle mb-0">
                                        <tbody>
                                            <tr>
                                                <td colspan="2"> Vendor Name <input type="text" name="name" class="form-control" maxlength="255" required></td>
                                                <td colspan="2"> Email <input type="email" name="email" class="form-control" maxlength="255" required></td>
                                            </tr>
                                            <tr>
                                                <td> Success URL <input type="text" name="successUrl" class="form-control" placeholder="https://...{uid}"></td>
                                                <td> Terminate URL <input type="text" name="terminateUrl" class="form-control" placeholder="https://...{uid}"></td>
                                                <td> Quotafull URL <input type="text" name="quotafullUrl" class="form-control" placeholder="https://...{uid}"></td>
                                                <td> Security Terminate URL <input type="text" name="securityTerminateUrl" class="form-control" placeholder="https://...{uid}"></td>
                                            </tr>
                                            <tr>
                                                <td class="text-end" colspan="4"><button type="submit" name="add-vendor" class="btn btn-success">Add Vendor</button></td>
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
