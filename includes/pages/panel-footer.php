<?php
/* Shared footer of the owner dashboard and the partner panel. */
if (!defined("PB_CORE_LOADED")) {
    http_response_code(403);
    exit;
}
$pbAssets = APP_CONTEXT === "partner" ? base_url() : base_url() . "/dashboard";
?>
<?php
// Bottom navigation for phones: the main pages one tap away.
$pbNavPath = rtrim((string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH), '/');
$pbPlatform = APP_CONTEXT !== 'partner' && is_superadmin() && !is_impersonating();
if ($pbPlatform) {
    // The Super Admin runs the platform: their own pages, not a customer's workspace.
    $pbNav = [
        ['superadmin/', 'ri-dashboard-3-line', 'Overview', true],
        ['superadmin/users', 'ri-team-line', 'Customers', true],
        ['superadmin/payments', 'ri-bank-card-line', 'Payments', true, sa_attention_counts()['payments']],
        ['superadmin/support', 'ri-customer-service-2-line', 'Support', true, support_open_count()],
    ];
} else {
    $pbNav = [['', 'ri-home-5-line', 'Home', true]];
    $pbNav[] = ['all-projects', 'ri-folder-chart-line', 'Projects', checkPermission('module', 'projects')];
    $pbNav[] = ['vendor-reports', 'ri-line-chart-line', 'Leads', checkPermission('module', 'leads')];
    $pbNav[] = ['all-vendors', 'ri-store-2-line', 'Vendors', checkPermission('module', 'vendors')];
}
?>
<nav class="pb-bottom-nav d-md-none" aria-label="Quick menu">
    <?php foreach ($pbNav as $n): if (!$n[3]) { continue; }
        $href = app_url($n[0]);
        $on = $pbNavPath === rtrim((string) parse_url($href, PHP_URL_PATH), '/') || ($n[0] !== '' && substr($n[0], -1) !== '/' && substr($pbNavPath, -strlen($n[0])) === $n[0]);
        $badge = (int) ($n[4] ?? 0); ?>
        <a href="<?= e($href) ?>" class="<?= $on ? 'active' : '' ?>"<?= $on ? ' aria-current="page"' : '' ?>><i class="<?= $n[1] ?>"></i><span><?= e($n[2]) ?></span><?= $badge ? '<b class="pb-bn-badge">' . ($badge > 99 ? '99+' : $badge) . '</b>' : '' ?></a>
    <?php endforeach; ?>
    <?php $pbMore = 0;
    if ($pbPlatform) {
        $pbAc = sa_attention_counts();
        $pbMore = $pbAc['enquiries'] + $pbAc['mails'] + $pbAc['security'] + $pbAc['claude'];
    } ?>
    <a href="#" onclick="document.getElementById('topnav-hamburger-icon').click();return false;"><i class="ri-apps-2-line"></i><span>More</span><?= $pbMore ? '<b class="pb-bn-badge">' . ($pbMore > 99 ? '99+' : $pbMore) . '</b>' : '' ?></a>
</nav>
<script>(function () { var n = document.querySelector('.pb-bottom-nav'); document.body.classList.add('pb-has-bottom-nav'); function m() { document.documentElement.style.setProperty('--pb-bn-h', (n ? n.offsetHeight : 0) + 'px'); } m(); window.addEventListener('resize', m); })();</script>
<?php
foreach (['success' => 'success', 'error' => 'error'] as $pbKey => $pbIcon) {
    if (!empty($_SESSION[$pbKey])) {
        echo '<div class="pb-flash" hidden data-icon="' . $pbIcon . '" data-msg="' . e(clean_text($_SESSION[$pbKey])) . '"></div>';
        unset($_SESSION[$pbKey]);
    }
}
?>
<footer class="footer pb-footer">
    <div class="container-fluid d-flex flex-wrap align-items-center justify-content-between gap-2">
        <div><span class="fw-semibold"><?= e(setting('site_name')) ?></span> <span class="text-muted">&copy; <?= date('Y') ?></span></div>
        <nav class="pb-footer-links">
            <?php if ($pbPlatform): ?>
            <a href="<?= e(app_url('superadmin/support')) ?>"><i class="ri-customer-service-2-line"></i> Support inbox</a>
            <a href="<?= e(main_url()) ?>/" target="_blank" rel="noopener" data-no-pjax><i class="ri-global-line"></i> Website</a>
            <?php elseif (APP_CONTEXT !== 'partner' && !pb_licensed()): ?>
            <a href="<?= e(app_url('support')) ?>"><i class="ri-customer-service-2-line"></i> Help &amp; Support</a>
            <a href="<?= e(main_url()) ?>/faq" target="_blank" rel="noopener" data-no-pjax><i class="ri-question-line"></i> FAQ</a>
            <?php endif; ?>
            <?php if (!pb_licensed()): ?>
            <a href="<?= e(main_url()) ?>/privacy-policy" target="_blank" rel="noopener" data-no-pjax>Privacy</a>
            <a href="<?= e(main_url()) ?>/terms-and-conditions" target="_blank" rel="noopener" data-no-pjax>Terms</a>
            <?php endif; ?>
        </nav>
    </div>
</footer>
</div>
<!-- end main content-->

</div>
<!-- END layout-wrapper -->

<!--start back-to-top-->
<button onclick="topFunction()" class="btn btn-danger btn-icon d-none" id="back-to-top" hidden aria-hidden="true">
    <i class="ri-arrow-up-line"></i>
</button>
<!--end back-to-top-->

<!--preloader-->
<div id="preloader">
    <div id="status">
        <div class="spinner-border text-primary avatar-sm" role="status">
            <span class="visually-hidden">Loading...</span>
        </div>
    </div>
</div>

<div id="removeNotificationModal" hidden></div>

<!-- JAVASCRIPT -->
<script src="<?= e($pbAssets) ?>/assets/libs/bootstrap/js/bootstrap.bundle.min.js"></script>
<script src="<?= e($pbAssets) ?>/assets/libs/simplebar/simplebar.min.js"></script>
<script src="<?= e($pbAssets) ?>/assets/libs/node-waves/waves.min.js"></script>
<script src="<?= e($pbAssets) ?>/assets/libs/feather-icons/feather.min.js"></script>
<script src="<?= e($pbAssets) ?>/assets/js/pages/plugins/lord-icon-2.1.0.js"></script>

<!--datatable js-->
<script src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.11.5/js/dataTables.bootstrap5.min.js"></script>
<script src="https://cdn.datatables.net/responsive/2.2.9/js/dataTables.responsive.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.2.2/js/dataTables.buttons.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.2.2/js/buttons.print.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.2.2/js/buttons.html5.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.1.3/jszip.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.1.71/pdfmake.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.1.71/vfs_fonts.js"></script>

<!-- App js -->
<script src="<?= e($pbAssets) ?>/assets/js/app.js"></script>
<script src="https://code.iconify.design/iconify-icon/1.0.7/iconify-icon.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/apexcharts@3.54.1/dist/apexcharts.min.js"></script>
<script src="<?= e(main_url()) ?>/dashboard/assets/js/pb-ui.js?v=<?= (int) @filemtime(PB_ROOT . '/dashboard/assets/js/pb-ui.js') ?>"></script>
<script src="<?= e(main_url()) ?>/assets/js/pb-loader.js?v=<?= (int) @filemtime(PB_ROOT . '/assets/js/pb-loader.js') ?>" data-icon="<?= e(main_url()) ?>/assets/icons/icon-192.png" data-name="<?= e(setting('site_name')) ?>"></script>
<script src="<?= e(main_url()) ?>/dashboard/assets/js/pb-date.js?v=<?= (int) @filemtime(PB_ROOT . '/dashboard/assets/js/pb-date.js') ?>"></script>
<script src="<?= e(main_url()) ?>/dashboard/assets/js/pb-select.js?v=<?= (int) @filemtime(PB_ROOT . '/dashboard/assets/js/pb-select.js') ?>"></script>
<?php $pbAppBase = app_base(); ?>
<script src="<?= e(main_url()) ?>/assets/js/pb-pwa.js?v=<?= (int) @filemtime(PB_ROOT . '/assets/js/pb-pwa.js') ?>" data-sw="<?= e($pbAppBase) ?>/sw.js" data-scope="<?= e($pbAppBase) ?>/"
    data-name="<?= e(setting('site_name')) ?>" data-icon="<?= e(main_url()) ?>/assets/icons/icon-192.png" data-banner="1"></script>

<script>
    // Export blocked by the size / date limits: say what to do, and open the filters.
    document.addEventListener('click', function (ev) {
        var b = ev.target.closest('[data-pb-export-msg]');
        if (!b) { return; }
        Swal.fire({ icon: 'info', title: 'Choose a date range', text: b.getAttribute('data-pb-export-msg'), confirmButtonText: 'Pick dates', confirmButtonColor: '#405189' })
            .then(function (r) {
                if (!r.isConfirmed) { return; }
                var f = document.querySelector('.pb-toolbar');
                if (!f) { return; }
                f.classList.add('open');
                var d = f.querySelector('input.pb-dp[data-name=from]') || f.querySelector('input[name=from]');
                if (d) { d.scrollIntoView({ block: 'center', behavior: 'smooth' }); setTimeout(function () { try { if (window.PBDate && d.classList.contains('pb-dp')) { PBDate.open(d); } else { d.focus(); d.showPicker && d.showPicker(); } } catch (e) {} }, 350); }
            });
    });
    // Export button on server-side lists when the plan or login has no export.
    document.addEventListener('click', function (ev) {
        var b = ev.target.closest('[data-pb-export-locked]');
        if (!b) { return; }
        <?php if (APP_CONTEXT === 'partner'): ?>
        Swal.fire({ icon: 'info', title: 'Export is not enabled', text: 'Ask the account owner to allow export for your login and to use a plan with export.' });
        <?php else: ?>
        Swal.fire({ icon: 'info', title: 'Unlock CSV / Excel export', text: 'Download any date range in one click. Export is included in the Basic and Pro plans.', showCancelButton: true, confirmButtonText: 'See plans' })
            .then(function (r) { if (r.isConfirmed) { location.href = <?= json_encode(app_url('billing')) ?>; } });
        <?php endif; ?>
    });
    function pbInitTables() {
        if (!$('#buttons-datatables').length) {
            return;
        }
        if ($.fn.DataTable.isDataTable('#buttons-datatables')) {
            $('#buttons-datatables').DataTable().destroy();
        }
        $('#buttons-datatables').DataTable({
            "lengthMenu": [[10, 25, 50, 100, 500], [10, 25, 50, 100, 500]],
            <?php $pbCanExport = checkPermission("action", "export"); $pbPlanExport = plan_allows_export(); ?>
            "buttons": <?php if ($pbCanExport && !$pbPlanExport): ?>[{
                text: '<i class="ri-lock-2-line"></i> Export (upgrade)',
                className: 'btn-soft-warning',
                action: function () {
                    <?php if (APP_CONTEXT === 'partner'): ?>
                    Swal.fire({ icon: 'info', title: 'Export is a paid feature', text: 'Ask the account owner to upgrade the plan to unlock Excel, PDF and print export.' });
                    <?php else: ?>
                    Swal.fire({ icon: 'info', title: 'Unlock Excel, PDF & Print export', text: 'Export is included in the Basic and Pro plans.', showCancelButton: true, confirmButtonText: 'See plans' })
                        .then(function (r) { if (r.isConfirmed) { location.href = <?= json_encode(app_url('billing')) ?>; } });
                    <?php endif; ?>
                }
            }]<?php else: ?><?= $pbCanExport ? "[" : "[]" ?><?php endif; ?><?php if ($pbCanExport && $pbPlanExport): ?>
                'copy',
                'excel',
                {
                    extend: 'pdfHtml5',
                    title: 'Data Export',
                    orientation: 'landscape',
                    pageSize: 'A3',
                    customize: function (doc) {
                        doc.styles.tableHeader = { bold: true, fontSize: 12, color: 'black', alignment: 'center' };
                        doc.defaultStyle.fontSize = 10;
                    }
                },
                'print'
            ]<?php endif; ?>
        }).buttons().container().appendTo('#buttons-datatables_wrapper .col-md-6:eq(0)');
        $('.dataTables_length').addClass('col-md-6').css('float', 'right');
        $('.dataTables_length label').css({ 'font-weight': '600', 'margin-top': '5px' });
    }
    $(pbInitTables);
    document.addEventListener('pb:load', pbInitTables);
</script>

<script src="<?= e($pbAssets) ?>/ckeditor/ckeditor.js"></script>
<script>
    function pbInitEditors() {
        ['editor1', 'editor2'].forEach(function (id) {
            if (window.CKEDITOR && CKEDITOR.instances[id]) { CKEDITOR.instances[id].destroy(true); }
            if (document.getElementById(id) && window.CKEDITOR) { CKEDITOR.replace(id); }
        });
    }
    pbInitEditors();
    document.addEventListener('pb:load', pbInitEditors);
</script>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
/* Flash messages (after saving, deleting, …): shown on page load and after in-page navigation. */
function pbShowFlash(root) {
    Array.prototype.forEach.call((root || document).querySelectorAll('.pb-flash'), function (el) {
        var ok = el.getAttribute('data-icon') === 'success';
        if (window.Swal) {
            Swal.fire({ icon: ok ? 'success' : 'error', title: ok ? 'Done' : 'Please check', text: el.getAttribute('data-msg'), confirmButtonColor: ok ? '#405189' : '#d33',
                timer: ok ? 2600 : undefined, timerProgressBar: ok, showConfirmButton: !ok });
        }
        el.remove();
    });
}
document.addEventListener('DOMContentLoaded', function () { pbShowFlash(); });
document.addEventListener('pb:load', function (e) { pbShowFlash(e.detail.root); });
document.addEventListener('pb:load', function () { document.documentElement.classList.remove('pb-sel-lock'); if (window.innerWidth < 768) { document.body.classList.remove('vertical-sidebar-enable'); } });
</script>
<script src="<?= e(main_url()) ?>/dashboard/assets/js/pb-nav.js?v=<?= (int) @filemtime(PB_ROOT . '/dashboard/assets/js/pb-nav.js') ?>" data-root="<?= e(rtrim((string) parse_url(app_url(''), PHP_URL_PATH), '/')) ?>/"></script>
<?= strpos((string) ($_SERVER['SCRIPT_NAME'] ?? ''), '/partner/') === false && function_exists('pb_festival_html') ? pb_festival_html('dash') : '' ?>
<script>/* Links and forms of this site open in the same tab (no pile of tabs); other sites still open in a new tab. Ctrl/Cmd/Shift-click still opens a new tab. */(function(){function same(u){try{return new URL(u,location.href).origin===location.origin;}catch(e){return false;}}document.addEventListener("click",function(e){var a=e.target&&e.target.closest?e.target.closest("a[target=_blank]"):null;if(!a||e.ctrlKey||e.metaKey||e.shiftKey||e.button!==0||a.hasAttribute("download")||!same(a.href)){return;}a.removeAttribute("target");},true);document.addEventListener("submit",function(e){var f=e.target,b=e.submitter;if(b&&b.getAttribute("formtarget")==="_blank"&&same(b.formAction||f.action)){b.removeAttribute("formtarget");}if(f.getAttribute("target")==="_blank"&&same(f.action)){f.removeAttribute("target");}},true);})();</script>
</body>

</html>
