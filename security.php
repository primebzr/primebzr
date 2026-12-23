<?php
/* Security & data: only measures the product really has. Update this page when they change. */
require_once __DIR__ . '/dashboard/db.php';
require_once PB_ROOT . '/includes/site-ui.php';

$site = (string) setting('site_name');
$page_name = 'Security';
$page_title = 'Security & Data Protection | ' . $site;
$page_description = 'How ' . $site . ' protects your account and survey data: hashed passwords, rate-limited logins, login alerts, partner permissions and private vendor IDs.';
$crumbs = [['Security', main_url() . '/security']];
$page_jsonld = [site_breadcrumb_ld($crumbs)];
$items = [
    ['la-key', 'Passwords are never stored', 'Passwords are saved only as one-way hashes. Nobody at ' . $site . ' can read your password, and it is never sent by email.'],
    ['la-hourglass-half', 'Rate-limited logins', 'Repeated wrong passwords are slowed down and blocked for a while, which stops password-guessing attacks.'],
    ['la-bell', 'Security alerts', 'Blocked logins and unusual admin logins raise security alerts that our team watches.'],
    ['la-shield-alt', 'Forgery protection', 'Every form and action in the dashboard carries a secret token, so other websites cannot act in your name.'],
    ['la-user-shield', 'Least-privilege partner access', 'Team, client and vendor logins see only the pages, columns, projects and vendors you switch on.'],
    ['la-user-secret', 'Private vendor IDs', 'Your client\'s survey receives a ' . $site . ' respondent ID, never the vendor\'s own ID.'],
    ['la-fingerprint', 'Repeat-entry check', 'Repeat entries from the same IP on a project are stopped before they reach the client survey.'],
    ['la-history', 'Activity records', 'Logins and important changes are recorded with time, IP and device, so problems can be traced.'],
    PB_TWOFA_ON ? ['la-mobile-alt', 'Two-step login', 'Turn on two-step login in your profile and sign in with a 6-digit code from an authenticator app. Team and vendor logins use it too.'] : null,
    ['la-lock', 'Encrypted connection', 'The website and dashboard are served over HTTPS, so data between your browser and us is encrypted.'],
];
$items = array_values(array_filter($items));
include __DIR__ . '/header.php';
?>
<main id="main" class="site-main">
    <?php site_hero('Security', 'Your data, <span class="pb-grad-text">protected by default</span>', 'Survey projects carry client links, vendor IDs and prices. These are the measures that protect them in ' . $site . '.', $crumbs, false); ?>

    <section class="pb-section pt-4">
        <div class="container">
            <div class="row g-3 g-md-4">
                <?php foreach ($items as $it): ?>
                    <div class="col-md-6 col-lg-4"><div class="pb-point"><i class="las <?= $it[0] ?>"></i><div><h3><?= e($it[1]) ?></h3><p><?= e($it[2]) ?></p></div></div></div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <section class="pb-section alt">
        <div class="container">
            <div class="pb-feature-row">
                <div class="pb-feature-text">
                    <div class="pb-eyebrow mb-2">You decide who sees what</div>
                    <h2 class="mb-3">Partner permissions, down to the column</h2>
                    <p>Give your project manager full access, your client a read-only view of their own projects, and a vendor only their own respondents – each with a separate login you can switch off at any time.</p>
                    <a href="<?= e(main_url()) ?>/features/team-permissions" class="fw-semibold">How partner permissions work <i class="las la-long-arrow-alt-right"></i></a>
                </div>
                <div><?php site_shot('desktop-permissions', null, 'Partner permission settings'); ?></div>
            </div>
        </div>
    </section>

    <section class="pb-section">
        <div class="container" style="max-width:860px">
            <div class="pb-card">
                <h2 class="h4 fw-bold">Found a security problem?</h2>
                <p class="mb-2">Please tell us privately at <a href="mailto:<?= e(setting('support_email')) ?>"><?= e(setting('support_email')) ?></a> with the steps to reproduce it. We look at every report and reply.</p>
                <p class="mb-0 text-muted small">See also our <a href="<?= e(main_url()) ?>/privacy-policy">privacy policy</a> and <a href="<?= e(main_url()) ?>/terms-and-conditions">terms</a>.</p>
            </div>
        </div>
    </section>
    <?php site_cta(); ?>
</main>
<?php include __DIR__ . '/footer.php'; ?>
