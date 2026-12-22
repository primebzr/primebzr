<?php
/* Comparison with the usual way of working (spreadsheets + chat). Fair, factual, no competitor names. */
require_once __DIR__ . '/dashboard/db.php';
require_once PB_ROOT . '/includes/site-ui.php';

$site = (string) setting('site_name');
$page_name = 'Why PrimeBzr';
$page_title = $site . ' vs Spreadsheets – Why Survey Teams Switch to a Dashboard';
$page_description = 'Compare running survey projects in spreadsheets and chat messages with ' . $site . ': automatic redirects, live counts, vendor quality, targets and team access.';
$crumbs = [['Why ' . $site, main_url() . '/why-primebzr']];
$rows = [
    ['Vendor entry links', 'Built and typed by hand for every vendor', 'Created automatically when you assign a project'],
    ['Redirect URLs', 'Different links per vendor passed to the client', 'One set of URLs for the client; vendors get their pages back'],
    ['Counting completes', 'Ask vendors and clients, add up by hand', 'Counted live for every project, link and vendor'],
    ['Stopping at target', 'Someone has to notice and message everyone', 'New respondents go back as quota full automatically'],
    ['Pausing a project', 'Message every vendor and wait', 'One click; traffic stops at once'],
    ['Repeat respondents', 'Found later, if at all', 'Repeat IPs stopped before they reach the survey'],
    ['Vendor quality', 'Guesswork', 'Completes and quality % per vendor and date range'],
    ['Client access', 'Send updated sheets by email', 'Read-only login limited to their projects'],
    ['Reconciliation', 'Search IDs one by one', 'Paste many IDs at once'],
    ['On your phone', 'Hard to read sheets', 'Installable app with cards and filters'],
];
$page_jsonld = [site_breadcrumb_ld($crumbs)];
include __DIR__ . '/header.php';
?>
<main id="main" class="site-main">
    <?php site_hero('Why ' . $site, 'Spreadsheets were never built <span class="pb-grad-text">for fieldwork</span>', 'Most survey teams start with a sheet and a chat group. It works – until the third vendor, the second country or the first over-quota invoice. Here is what changes when you switch.', $crumbs); ?>

    <section class="pb-section pt-4">
        <div class="container" style="max-width:1080px">
            <div class="table-responsive pb-card p-0">
                <table class="table pb-vs mb-0">
                    <thead><tr><th scope="col">Task</th><th scope="col"><i class="las la-table"></i> Spreadsheet + chat</th><th scope="col"><i class="las la-check-circle text-success"></i> <?= e($site) ?></th></tr></thead>
                    <tbody>
                    <?php foreach ($rows as $r): ?>
                        <tr><td><?= e($r[0]) ?></td><td class="text-muted"><i class="las la-times no"></i> <?= e($r[1]) ?></td><td><i class="las la-check yes"></i> <?= e($r[2]) ?></td></tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    <section class="pb-section alt">
        <div class="container">
            <div class="pb-feature-row">
                <div class="pb-feature-text">
                    <div class="pb-eyebrow mb-2">One screen</div>
                    <h2 class="mb-3">Every result, every vendor, live</h2>
                    <p>Instead of a sheet that is out of date the moment you save it, everyone on your team looks at the same live numbers – on a laptop or on a phone.</p>
                    <ul class="pb-ticks"><li>Result tiles you can click to filter</li><li>Completion rate and estimated earnings</li><li>Search or paste many respondent IDs</li></ul>
                    <a href="<?= e(main_url()) ?>/features/live-reports" class="fw-semibold">See live reports <i class="las la-long-arrow-alt-right"></i></a>
                </div>
                <div><?php site_shot('desktop-leads', 'mobile-leads', 'Live leads report'); ?></div>
            </div>
        </div>
    </section>

    <section class="pb-section">
        <div class="container" style="max-width:860px">
            <div class="pb-card">
                <h2 class="h4 fw-bold mb-3">When a spreadsheet is still enough</h2>
                <p class="mb-0 text-muted">If you run one small project with one vendor, a sheet can work. As soon as you have several vendors, countries or team members – or a client asking for live numbers – a dashboard saves time and prevents costly mistakes. The Free plan lets you try it on a real project with no risk.</p>
            </div>
        </div>
    </section>

    <?php site_cta('Move your next project out of the spreadsheet'); ?>
</main>
<?php include __DIR__ . '/footer.php'; ?>
