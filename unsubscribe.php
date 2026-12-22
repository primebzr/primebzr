<?php
/* Stop tips, reminders and offers for one account (link at the bottom of those mails). Plan and account mails still go. */
require_once __DIR__ . '/dashboard/db.php';
require_once PB_ROOT . '/includes/site-ui.php';

$site = (string) setting('site_name');
$uid = (int) ($_GET['u'] ?? 0);
$token = (string) ($_GET['t'] ?? '');
$valid = mail_unsub_valid($uid, $token);
$done = false;
// A button (POST) does the change, so mail scanners that open links cannot unsubscribe anyone.
if ($valid && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $on = ($_POST['action'] ?? '') === 'on';
    acct_pref_save($uid, ['tips_mails' => $on ? '1' : '0']);
    log_activity('mail_tips_' . ($on ? 'on' : 'off'), '', $uid);
    $done = true;
}
$isOff = $valid && acct_pref($uid, 'tips_mails') === '0';

$page_title = 'E-mail preferences | ' . $site;
$page_description = 'Choose whether ' . $site . ' sends you tips, reminders and offers.';
$page_noindex = true;
include __DIR__ . '/header.php';
?>
<main id="main" class="site-main">
    <section class="pb-hero-inner">
        <div class="container" style="max-width:640px">
            <div class="pb-card text-center h-auto">
                <?php if (!$valid): ?>
                    <h1 class="h3 fw-bold mb-2">This link does not work</h1>
                    <p class="text-muted mb-0">Please use the link from the latest mail, or write to <a href="mailto:<?= e(setting('support_email')) ?>"><?= e(setting('support_email')) ?></a> and we will do it for you.</p>
                <?php elseif ($isOff): ?>
                    <h1 class="h3 fw-bold mb-2"><?= $done ? 'Done – no more tips and offers' : 'Tips and offers are off' ?></h1>
                    <p class="text-muted">You will not get setup tips, review or referral mails and offers from <?= e($site) ?>. Mails about your plan, payments and account still reach you.</p>
                    <form method="post"><button class="btn btn-outline-primary" name="action" value="on">Turn them back on</button></form>
                <?php else: ?>
                    <h1 class="h3 fw-bold mb-2"><?= $done ? 'Tips and offers are on again' : 'Stop tips and offers?' ?></h1>
                    <p class="text-muted">We send setup tips, a review request, referral invites and the odd offer. Mails about your plan, payments and account always reach you.</p>
                    <form method="post"><button class="btn btn-primary" name="action" value="off">Stop these mails</button></form>
                <?php endif; ?>
            </div>
        </div>
    </section>
</main>
<?php include __DIR__ . '/footer.php'; ?>
