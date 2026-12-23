<?php
/* Public FAQ: every common question in groups, with FAQPage structured data. */
require_once __DIR__ . '/dashboard/db.php';
require_once PB_ROOT . '/includes/site-ui.php';

$site = (string) setting('site_name');
$free = plan_limits('free');
$trial = (int) setting('trial_days');
$cur = pricing_currency();
$groups = [
    'About ' . $site => [
        ['What is ' . $site . '?', $site . ' is an online dashboard for survey project and vendor management. You add projects and vendors, assign projects to vendors, and every respondent\'s entry and result (complete, terminate, quota full, security terminate) is tracked automatically with live reports.'],
        ['Who is it for?', 'Panel companies and sample suppliers, market research agencies, survey project managers and fieldwork teams, and freelancers starting their first projects.'],
        ['Do I need technical skills?', 'No. You copy links from the dashboard and paste them where they are needed. The dashboard shows a getting-started checklist and our guides explain every step.'],
        ['Does it work with my survey platform?', 'Yes, with any survey platform that can send respondents to an end-of-survey URL that contains an ID.'],
        ['Is there a phone app?', 'Yes. Open the login page or dashboard on your phone and tap Install app (on iPhone: Share › Add to Home Screen). No app store needed.'],
    ],
    'Account & login' => [
        ['How do I create an account?', 'Click Start free, enter your name, email and a password. No card is needed and you land in your dashboard straight away.'],
        ['I forgot my password. What do I do?', 'On the login page click Forgot password, enter your email and open the reset link we send you.'],
        ['How does a partner (team member or client) log in?', 'You create the partner in your dashboard and share their Partner ID. They open the partner login page and sign in with that ID. You can switch a partner off at any time.'],
        ['Can I use ' . $site . ' on my phone?', 'Yes. The dashboard works in any phone browser and can be installed like an app from the dashboard menu (on iPhone: Share › Add to Home Screen).'],
    ],
    'Plans & payments' => [
        ['Is the Free plan really free?', 'Yes, free forever with no card. It includes ' . (int) $free['projects'] . ' projects, ' . (int) $free['vendors'] . ' vendors and ' . (int) $free['partners'] . ' partner login.' . ($trial > 0 ? ' New accounts also get ' . $trial . ' days of Pro to try everything.' : '')],
        ['How do I pay?', $cur === 'INR' ? 'Pay by UPI or bank transfer, then submit the transaction ID on the pricing page or the Billing page in your dashboard. The plan is switched on after the payment is confirmed.' : 'Pay with PayPal, card or an international bank transfer, then submit the transaction ID on the pricing page or the Billing page. The plan is switched on after the payment is confirmed.'],
        ['Which currencies can I pay in?', 'Indian Rupees (INR), US Dollars (USD), British Pounds (GBP) and Euros (EUR).'],
        ['Do you run offers or discounts?', 'Yes. On some festivals and special days (for example Christmas, New Year and Diwali) Basic and Pro prices drop for a few days. The pricing page then shows the offer, the old price struck through and when it ends.'],
        ['Can I get an invoice for my payment?', 'Yes. Every confirmed plan payment has an invoice. Ask from Help & Support in your dashboard and we email it to you.'],
        setting('referral_enabled') === '1' ? ['Do you have a refer and earn programme?', 'Yes. Copy your link from Refer & earn in your dashboard. When someone joins with it and buys a plan, you get ' . max(1, min(365, (int) setting('referral_days'))) . ' free days added to your plan.'] : null,
        ['Is my plan renewed automatically?', 'No. Paid plans are not auto-renewed. When a plan ends, the account moves to Free and nothing is deleted.'],
        ['Will my surveys stop if I reach a limit?', 'No. Live surveys keep running. Limits only stop you from adding new projects, vendors or partners until you upgrade.'],
    ],
    'Projects, vendors & redirects' => [
        ['What are the four redirect statuses?', 'Complete, terminate (screened out), quota full (the respondent\'s group is full) and security terminate (failed a quality check).'],
        ['Does each vendor get its own link?', 'Yes. Assigning a project to a vendor creates a unique entry link for that vendor.'],
        ['Can one project have several countries?', 'Yes. Add a survey link per country, each with its own CPI, target and optimistic quota.'],
        ['What happens when I pause or close a project?', 'New respondents are not sent to the client survey. They go straight back to the vendor\'s quota full page.'],
        ['Does ' . $site . ' stop duplicate respondents?', 'It stops repeat entries from the same IP on the same project before they reach the client survey.'],
    ],
    'Using the dashboard' => [
        ['How do I add a project?', 'Open Add Project, fill in the client and project name, then add one survey link per country with its CPI, target and optimistic quota. Save, and the project appears in All Projects.'],
        ['How do I send a project to a vendor?', 'In All Projects click Assign on the project, choose the vendor and the country link, check the vendor\'s four redirect URLs and click Assign vendor. You get a unique entry link to send to that vendor.'],
        ['Where are my redirect URLs for the client?', 'On your dashboard Home, in the card Your redirect URLs. Give these four links to your client for the end of their survey; each one carries the respondent ID back as uid.'],
        ['Where do I see results per vendor?', 'Open Leads. Filter by project, vendor, result or date, and see every respondent with the result, IPs and times. My Vendors shows completes and quality per vendor.'],
        ['Can I edit or delete a project later?', 'Yes. Use the edit and delete buttons on each project in All Projects. You can also switch a project between Live, Paused and Closed.'],
        ['How do I get help inside the dashboard?', 'Open Help & Support in the menu and send a message with the project or vendor ID. The reply arrives in the same place and by email.'],
    ],
    'Team, clients & data' => [
        ['Can my team or clients log in?', 'Yes. Create partner logins and choose exactly which pages, actions, columns, projects and vendors they can see.'],
        ['Can I export my data?', 'Yes, as CSV (opens in Excel) in date ranges of up to 92 days. Tables can also be exported to Excel, PDF or printed. Export is part of the paid plans.'],
        ['How is my data protected?', 'Passwords are stored as one-way hashes, logins are rate-limited, every form is protected against forgery and partners only see what you allow. Read more on our security page.'],
        ['Can I delete my account?', 'Yes. Contact us from the dashboard and we delete the account and its data.'],
    ],
];
foreach ($groups as $gk => $g) {
    $groups[$gk] = array_values(array_filter($g));
}
$all = [];
foreach ($groups as $g) {
    $all = array_merge($all, $g);
}
$page_name = 'FAQ';
$page_title = 'FAQ – Plans, Payments, Redirects, Vendors & Security | ' . $site;
$page_description = 'Answers about ' . $site . ': what it is, the Free plan, payments in INR, USD, GBP and EUR, survey redirects, vendor links, partner logins, exports and data security.';
$crumbs = [['FAQ', main_url() . '/faq']];
$page_jsonld = [site_breadcrumb_ld($crumbs), site_faq_ld($all)];
include __DIR__ . '/header.php';
?>
<main id="main" class="site-main">
    <?php site_hero('Help', 'Frequently asked <span class="pb-grad-text">questions</span>', 'Everything people ask before and after they start with ' . $site . '. Cannot find your answer? Write to us – a real person replies.', $crumbs, false); ?>

    <section class="pb-section pt-4">
        <div class="container" style="max-width:960px">
            <nav class="pb-az mb-5" aria-label="FAQ topics">
                <?php $gi = 0; foreach (array_keys($groups) as $g): ?><a href="#faq-<?= $gi++ ?>"><?= e($g) ?></a><?php endforeach; ?>
            </nav>
            <?php $gi = 0; foreach ($groups as $g => $items): ?>
                <h2 class="pb-h2 h3 mb-3 mt-5" id="faq-<?= $gi ?>" style="scroll-margin-top:110px"><?= e($g) ?></h2>
                <div class="accordion pb-faq" id="faqAcc<?= $gi ?>">
                    <?php foreach ($items as $i => $f): $cid = 'f' . $gi . '_' . $i; ?>
                        <div class="accordion-item">
                            <h3 class="accordion-header"><button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#<?= $cid ?>" aria-expanded="false" aria-controls="<?= $cid ?>"><?= e($f[0]) ?></button></h3>
                            <div id="<?= $cid ?>" class="accordion-collapse collapse" data-bs-parent="#faqAcc<?= $gi ?>"><div class="accordion-body text-muted"><?= e($f[1]) ?></div></div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php $gi++; endforeach; ?>

            <div class="pb-card text-center mt-5">
                <h2 class="h4 fw-bold mb-2">Still have a question?</h2>
                <p class="mb-3">Customers can open a ticket from Help &amp; Support in the dashboard. Everyone else can write to us here.</p>
                <a href="<?= e(main_url()) ?>/contact" class="button fullfield pb-btn-glow"><span>Contact us</span></a>
            </div>
        </div>
    </section>
</main>
<?php include __DIR__ . '/footer.php'; ?>
