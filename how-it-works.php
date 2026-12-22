<?php
/* How it works: the full respondent flow, the links involved and the setup steps. */
require_once __DIR__ . '/dashboard/db.php';
require_once PB_ROOT . '/includes/site-ui.php';
require_once PB_ROOT . '/includes/site-content.php';

$site = (string) setting('site_name');
$page_name = 'How it works';
$page_title = 'How ' . $site . ' Works – Survey Entry Links, Redirects & Live Tracking Explained';
$page_description = 'See how ' . $site . ' connects your vendors and your client\'s survey: unique entry links, automatic redirects for complete, terminate, quota full and security terminate, and live reports.';
$crumbs = [['How it works', main_url() . '/how-it-works']];
$steps = [
    ['Add your vendors', 'Save each vendor once with their complete, terminate, quota full and security terminate URLs. Put {uid} where the vendor expects their respondent ID.', 'desktop-vendors', 'Vendor list'],
    ['Create a project', 'Add the client\'s survey link for each country with CPI, target and optimistic quota. Put {uid} where the survey expects the respondent ID.', 'desktop-addproject', 'Add project form'],
    ['Assign the project to vendors', 'Pick a vendor and a survey link. The vendor gets a unique entry link that ends in uid=xxxx – copy it and send it to them.', 'desktop-assign', 'Assigning a project to vendors'],
    ['Give your client the redirect URLs', 'Copy your four PrimeBzr redirect URLs from the dashboard home and give them to the client to add to the end of the survey.', 'desktop-home', 'Dashboard home'],
    ['Watch results live', 'Every entry and every result appears in the Leads report, the charts and the vendor totals at once. Export when you need a file.', 'desktop-leads', 'Leads report'],
];
$faqs = [
    ['Do I need to install anything on the client\'s survey?', 'No. The client only adds your four redirect URLs at the end of the survey and passes the respondent ID ({uid}) along.'],
    ['Which survey platforms does it work with?', 'Any survey platform that can send respondents to an end-of-survey URL with an ID in it – which covers practically all online survey tools.'],
    ['What does a respondent see?', 'Nothing extra. They click the vendor\'s link, land on the client\'s survey and, at the end, are sent back to the vendor. PrimeBzr works in the background in a split second.'],
    ['How long does setup take?', 'Most people set up their first vendor and project in about 10 minutes. The dashboard shows a getting-started checklist.'],
];
$page_jsonld = [site_breadcrumb_ld($crumbs), [
    '@context' => 'https://schema.org', '@type' => 'HowTo', 'name' => 'How to run a survey project with ' . $site,
    'description' => $page_description, 'totalTime' => 'PT10M',
    'step' => array_map(function ($s, $i) {
        return ['@type' => 'HowToStep', 'position' => $i + 1, 'name' => $s[0], 'text' => $s[1]];
    }, $steps, array_keys($steps)),
], site_faq_ld($faqs)];
include __DIR__ . '/header.php';
?>
<main id="main" class="site-main">
    <?php site_hero('How it works', 'From vendor link to complete, <span class="pb-grad-text">tracked automatically</span>', $site . ' sits between your sample vendors and your client\'s survey. It sends each respondent to the right survey, records how they finished and sends them back to the right vendor.', $crumbs); ?>

    <section class="pb-section pt-4">
        <div class="container">
            <div class="text-center mb-5"><div class="pb-eyebrow mb-2">The respondent's journey</div><h2 class="pb-h2 mb-0">What happens in the background</h2></div>
            <div class="pb-flow">
                <div class="pb-flow-step"><i class="las la-store"></i><b>Vendor</b><span>sends a respondent to their PrimeBzr entry link</span></div>
                <div class="pb-flow-step"><i class="las la-shield-alt"></i><b><?= e($site) ?> checks</b><span>project live? target free? not a repeat IP?</span></div>
                <div class="pb-flow-step"><i class="las la-poll"></i><b>Client survey</b><span>the respondent answers the survey</span></div>
                <div class="pb-flow-step"><i class="las la-flag-checkered"></i><b><?= e($site) ?> records</b><span>complete, terminate, quota full or security</span></div>
                <div class="pb-flow-step"><i class="las la-undo"></i><b>Back to vendor</b><span>on the vendor's matching page, with their ID</span></div>
            </div>
            <div class="row g-4 mt-4">
                <div class="col-lg-6">
                    <h3 class="h5 fw-bold">The vendor's entry link</h3>
                    <p class="text-muted">Created when you assign a project. The vendor replaces <b>xxxx</b> with their respondent ID.</p>
                    <code class="pb-code"><?= e(main_url()) ?>/dashboard/assign?p=<b>…</b>&amp;uid=<b>xxxx</b></code>
                </div>
                <div class="col-lg-6">
                    <h3 class="h5 fw-bold">Your redirect URLs for the client</h3>
                    <p class="text-muted">One per status. The client replaces <b>xxxx</b> with the ID PrimeBzr passed to the survey.</p>
                    <code class="pb-code"><?= e(main_url()) ?>/dashboard/result/<b>success</b>?uid=<b>xxxx</b><br><?= e(main_url()) ?>/dashboard/result/<b>terminate</b>?uid=<b>xxxx</b><br><?= e(main_url()) ?>/dashboard/result/<b>quotafull</b>?uid=<b>xxxx</b><br><?= e(main_url()) ?>/dashboard/result/<b>security-terminate</b>?uid=<b>xxxx</b></code>
                </div>
            </div>
        </div>
    </section>

    <section class="pb-section alt">
        <div class="container">
            <div class="text-center mb-5"><div class="pb-eyebrow mb-2">Setup</div><h2 class="pb-h2 mb-3">Live in five steps</h2><p class="pb-sub">Every screenshot below is the real dashboard.</p></div>
            <?php foreach ($steps as $i => $s): ?>
                <div class="pb-feature-row <?= $i % 2 ? 'flip' : '' ?> <?= $i ? 'mt-5 pt-lg-4' : '' ?>">
                    <div class="pb-feature-text">
                        <div class="pb-eyebrow mb-2">Step <?= $i + 1 ?></div>
                        <h2 class="mb-3"><?= e($s[0]) ?></h2>
                        <p><?= e($s[1]) ?></p>
                    </div>
                    <div><?php site_shot($s[2], null, $s[3]); ?></div>
                </div>
            <?php endforeach; ?>
        </div>
    </section>

    <section class="pb-section">
        <div class="container">
            <div class="pb-feature-row">
                <div class="pb-feature-text">
                    <div class="pb-eyebrow mb-2">On the go</div>
                    <h2 class="mb-3">Check everything from your phone</h2>
                    <p>Install the dashboard on your phone from the login page. Projects, leads, filters and vendors are all made for small screens.</p>
                    <ul class="pb-ticks"><li>Bottom menu with Home, Projects, Leads and Vendors</li><li>Filters behind one button</li><li>Pause a project in one tap</li></ul>
                    <a href="<?= e(main_url()) ?>/features/mobile-app" class="fw-semibold">About the mobile app <i class="las la-long-arrow-alt-right"></i></a>
                </div>
                <div class="row g-3 justify-content-center">
                    <div class="col-6"><?php site_phone('mobile-projects', 'Project list'); ?></div>
                    <div class="col-6"><?php site_phone('mobile-filters', 'Leads filters'); ?></div>
                </div>
            </div>
        </div>
    </section>

    <?php site_faq($faqs, 'howFaq'); ?>
    <?php site_cta('Set up your first project in about 10 minutes'); ?>
</main>
<?php include __DIR__ . '/footer.php'; ?>
