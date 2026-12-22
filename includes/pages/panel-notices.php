<?php
/* Floating notices shown on every panel page: superadmin "viewing as" bar, announcement, plan reminders. */
if (!defined('PB_CORE_LOADED')) {
    http_response_code(403);
    exit;
}
$pbNotices = [];
$pbAnnouncement = trim((string) setting('announcement'));
if ($pbAnnouncement !== '') {
    $pbType = in_array(setting('announcement_type'), ['info', 'success', 'warning', 'danger'], true) ? setting('announcement_type') : 'info';
    $pbNotices[] = ['ann-' . substr(md5($pbAnnouncement), 0, 8), $pbType, '<i class="ri-megaphone-line me-1"></i>' . e($pbAnnouncement)];
}
if (APP_CONTEXT !== 'partner' && !is_superadmin()) {
    $pbDays = plan_days_left();
    $pbPlan = current_plan();
    $pbAcc = current_account();
    $pbBilling = e(main_url() . '/dashboard/billing');
    if ($pbDays !== null && $pbDays <= 5) {
        $pbNotices[] = ['plan-days-' . $pbDays, 'warning', '<b>' . e(plan_names()[$pbPlan]) . ' plan ends in ' . $pbDays . ' day' . ($pbDays === 1 ? '' : 's') . '.</b> Renew to keep unlimited projects. <a href="' . $pbBilling . '" class="fw-semibold">Renew now →</a>'];
    } elseif ($pbPlan === 'free') {
        $pbLimits = plan_limits('free');
        $pbUsage = plan_usage(current_user_id());
        foreach (['projects' => 'projects', 'vendors' => 'vendors', 'leads_month' => 'leads this month'] as $pbKey => $pbLabel) {
            if ($pbLimits[$pbKey] > 0 && $pbUsage[$pbKey] >= 0.8 * $pbLimits[$pbKey]) {
                $pbNotices[] = ['limit-' . $pbKey, 'info', 'You have used <b>' . $pbUsage[$pbKey] . ' of ' . $pbLimits[$pbKey] . '</b> ' . $pbLabel . ' on the Free plan. <a href="' . $pbBilling . '" class="fw-semibold">Upgrade →</a>'];
                break;
            }
        }
    }
}
?>
<?php if ($pbNotices): ?>
<div class="pb-notices">
    <?php foreach ($pbNotices as $pbN): ?>
        <div class="alert alert-<?= e($pbN[1]) ?> alert-dismissible pb-notice mb-2" data-key="<?= e($pbN[0]) ?>">
            <?= $pbN[2] ?>
            <button type="button" class="btn-close" aria-label="Close"></button>
        </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>
<?php
// Super Admin looking inside a customer's dashboard or a partner panel: one clear bar, always a tap away from going back.
$pbViewWho = '';
if (APP_CONTEXT !== 'partner' && is_impersonating()) {
    $pbViewWho = '<b>' . e($_SESSION['user']['name'] ?? '') . '</b><span class="pb-imp-sub"> · ' . e($_SESSION['user']['email'] ?? '') . '</span>';
    $pbViewKind = 'customer dashboard';
    $pbViewAction = main_url() . '/dashboard/superadmin/impersonate.php';
    $pbViewField = '<input type="hidden" name="stop" value="1">';
} elseif (APP_CONTEXT === 'partner' && !empty($_SESSION['user']['opened_by'])) {
    $pbViewWho = '<b>' . e(($_SESSION['user']['partner_name'] ?? '') !== '' ? $_SESSION['user']['partner_name'] : ($_SESSION['user']['partner_id'] ?? '')) . '</b><span class="pb-imp-sub"> · partner of ' . e($_SESSION['user']['name'] ?? '') . '</span>';
    $pbViewKind = 'partner panel';
    $pbViewAction = base_url() . '/login/logout.php';
    $pbViewField = '<input type="hidden" name="logout" value="1">';
}
if ($pbViewWho !== ''): ?>
<div class="pb-impersonate" role="status">
    <span class="pb-imp-ico"><i class="ri-spy-line"></i></span>
    <span class="pb-imp-txt"><span class="pb-imp-kind">Super Admin view · <?= e($pbViewKind) ?></span><span class="pb-imp-who"><?= $pbViewWho ?></span></span>
    <form method="post" action="<?= e($pbViewAction) ?>" class="m-0" data-no-pjax>
        <?= $pbViewField ?>
        <button type="submit" class="btn btn-sm"><i class="ri-arrow-go-back-line"></i> <span class="d-none d-sm-inline">Return to </span>Super Admin</button>
    </form>
</div>
<script>document.body.classList.add('pb-viewing');</script>
<?php endif; ?>
