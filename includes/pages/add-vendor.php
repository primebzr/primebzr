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

        <?php if (APP_CONTEXT !== 'partner'): ?>
        <div class="row">
            <div class="col-xl-12">
                <div class="card border-info-subtle" id="pbOwnTraffic">
                    <div class="card-body">
                        <h5 class="card-title mb-1"><i class="ri-lightbulb-line text-info"></i> No vendor? Running the survey with your own traffic</h5>
                        <p class="text-muted mb-3">If you send people to the survey yourself (WhatsApp, email, social media, your own panel), make yourself a vendor.</p>
                        <ol class="mb-0 ps-3" style="line-height:1.7">
                            <li><b>Add yourself as a vendor.</b> Use a name like <b>Direct (own traffic)</b> and your own email. <b>Leave all 4 URL boxes empty.</b> Do not put this site's URLs there. With empty boxes, people see a simple result page (Success, Terminated or Quota full) at the end of the survey.</li>
                            <li><b>Assign the project to this vendor.</b> Go to <b>All Projects</b> and click the assign button of the project. Set the vendor CPI to <b>0</b>, because you do not pay anyone for this traffic.</li>
                            <li><b>Copy the entry link</b> with the <b>Copy</b> button. At the end of the link, change <code>uid=xxxx</code> to any word, for example <code>uid=direct</code>. Share this link with people.</li>
                            <li><b>That's it.</b> Every person gets their own entry, and a second entry from the same IP is blocked. In the client's survey, keep the end links the same as always. Reports show this traffic under the Direct vendor.</li>
                        </ol>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>

    </div>
</div>
