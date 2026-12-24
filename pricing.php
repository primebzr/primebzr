<?php
require_once __DIR__ . '/dashboard/db.php';

$site = (string) setting('site_name');
// Old links (pricing?plan=basic) now open the payment page.
if (in_array($_GET['plan'] ?? '', ['basic', 'pro'], true)) {
    safe_redirect(main_url() . '/pay?' . http_build_query(['plan' => $_GET['plan'], 'currency' => pricing_currency()]));
}
// Prices in the visitor's currency (INR, USD, GBP or EUR); the visitor can switch.
$cur = pricing_currency();
$pbPriceCurrency = $cur;
$prices = ['free' => 0, 'basic' => plan_price('basic', $cur), 'pro' => plan_price('pro', $cur)];
$limits = ['free' => plan_limits('free'), 'basic' => plan_limits('basic'), 'pro' => plan_limits('pro')];
$trial = (int) setting('trial_days');
$fmt = function ($n, $word) {
    return (int) $n > 0 ? number_format((int) $n) . ' ' . $word : 'Unlimited ' . $word;
};
$faqs = [
    ['Is the Free plan really free forever?', 'Yes. No card, no time limit. You only upgrade when you need more projects, vendors, partners or export.'],
    ['What happens when my plan ends?', 'Paid plans are not auto-renewed. When a plan ends, your account moves to Free. Nothing is deleted.'],
    ['Will my surveys stop if I cross a limit?', 'No. Live surveys keep running. Plan limits only stop you from adding new projects, vendors or partners.'],
    ['How do I pay?', $cur === 'INR'
        ? 'Pay by UPI or bank transfer, then submit the transaction ID here or on the Billing page in your dashboard. We activate the plan after confirming the payment.'
        : 'Pay with PayPal, card or an international bank transfer, then submit the transaction ID here or on the Billing page in your dashboard. We activate the plan after confirming the payment.'],
    ['Which currencies can I pay in?', 'Indian Rupees (INR), US Dollars (USD), British Pounds (GBP) and Euros (EUR). Prices are shown in your local currency automatically, and you can switch at the top of this page.'],
    ['Can I switch plans later?', 'Yes, upgrade or switch at any time from the Billing page.'],
];
$page_name = 'Pricing';
$page_title = 'Pricing – Free, Basic & Pro Plans | ' . $site;
$page_description = 'Simple pricing for survey project management: Free forever plan, Basic at ' . fmt_money($prices['basic'], $cur) . '/month and Pro at ' . fmt_money($prices['pro'], $cur) . '/year. Pay in INR, USD, GBP or EUR. No hidden fees.';
// Only paid plans go in the Product offers: Google wants a price above zero there. The Free plan is in the FAQ and on the page.
$offers = [];
foreach (sale_currencies() as $oc) {
    foreach (['basic' => 'Basic', 'pro' => 'Pro'] as $ok => $on) {
        if (plan_price($ok, $oc) > 0) {
            $offers[] = ['@type' => 'Offer', 'name' => $on . ' (' . $oc . ')', 'price' => (string) plan_price($ok, $oc), 'priceCurrency' => $oc, 'availability' => 'https://schema.org/InStock', 'url' => main_url() . '/pricing?currency=' . $oc];
        }
    }
}
$page_jsonld = [[
    '@context' => 'https://schema.org', '@type' => 'Product', 'name' => $site . ' Survey Dashboard', 'description' => $page_description,
    'image' => pb_share_image('')[0], 'url' => main_url() . '/pricing',
    'brand' => ['@type' => 'Brand', 'name' => $site],
    'offers' => $offers,
], [
    '@context' => 'https://schema.org', '@type' => 'FAQPage',
    'mainEntity' => array_map(function ($f) {
        return ['@type' => 'Question', 'name' => $f[0], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f[1]]];
    }, $faqs),
]];
include __DIR__ . '/header.php';
$plans = [
    'free' => ['Free', 'For beginners and freelancers', 'forever', false],
    'basic' => ['Basic', 'For growing fieldwork teams', 'per month', false],
    'pro' => ['Pro', 'For agencies at full speed', 'per year', true],
];
?>
<main id="main" class="site-main">
    <section class="pb-hero-site text-center" style="padding-bottom:40px">
        <span class="pb-blob b1"></span><span class="pb-blob b2"></span>
        <div class="container position-relative">
            <span class="pb-pill mb-3"><span class="pb-dot"></span> No hidden fees · Cancel anytime</span>
            <h1 class="mb-3">Simple pricing that <span class="pb-grad-text">grows with you</span></h1>
            <p class="lead mx-auto">Start free and learn on real projects. Upgrade only when your panel grows.<?= $trial > 0 ? ' Every new account gets ' . $trial . ' days of Pro free.' : '' ?></p>
            <div class="pb-cur-switch mt-3" role="group" aria-label="Currency">
                <?php foreach (['INR' => '₹ INR', 'USD' => '$ USD', 'GBP' => '£ GBP', 'EUR' => '€ EUR'] as $cc => $cl): ?>
                    <a href="?currency=<?= $cc ?>" rel="nofollow" class="<?= $cc === $cur ? 'active' : '' ?>"><?= $cl ?></a>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <section class="pb-section pt-4">
        <div class="container">
            <?php include PB_ROOT . '/includes/pages/price-cards.php'; ?>

            <div class="mt-5 pt-4">
                <h2 class="pb-h2 text-center mb-4">Compare plans</h2>
                <div class="table-responsive pb-card p-0">
                    <table class="table pb-compare mb-0 text-center">
                        <thead><tr><th class="text-start">Feature</th><th>Free</th><th>Basic</th><th>Pro</th></tr></thead>
                        <tbody>
                            <?php foreach (['projects' => 'Projects', 'vendors' => 'Vendors', 'partners' => 'Partner / team / client logins', 'leads_month' => 'Tracked leads per month'] as $k => $label): ?>
                                <tr><td class="text-start"><?= e($label) ?></td><?php foreach (['free', 'basic', 'pro'] as $pk): ?><td><?= (int) $limits[$pk][$k] > 0 ? number_format((int) $limits[$pk][$k]) : '<span class="pb-inf" title="Unlimited">∞</span>' ?></td><?php endforeach; ?></tr>
                            <?php endforeach; ?>
                            <?php foreach ([
                                'Unique vendor entry links' => [1, 1, 1], 'Automatic redirects (4 statuses)' => [1, 1, 1], 'Duplicate IP protection' => [1, 1, 1],
                                'Live charts & dashboard' => [1, 1, 1], 'Project pause / close' => [1, 1, 1], 'Phone app (install from the dashboard)' => [1, 1, 1],
                                'Partner permissions by project / vendor' => [1, 1, 1],
                                'Excel / PDF / print export' => [(int) $limits['free']['export'], (int) $limits['basic']['export'], (int) $limits['pro']['export']],
                                'Priority support' => [0, 0, 1],
                            ] as $label => $has): ?>
                                <tr><td class="text-start"><?= e($label) ?></td><?php foreach ($has as $h): ?><td><?= $h ? '<i class="las la-check-circle text-success fs-4"></i>' : '<i class="las la-minus text-muted"></i>' ?></td><?php endforeach; ?></tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="mt-5 pt-4" style="max-width:900px;margin:0 auto">
                <h2 class="pb-h2 text-center mb-4">Pricing questions</h2>
                <div class="accordion pb-faq" id="priceFaq">
                    <?php foreach ($faqs as $i => $f): ?>
                        <div class="accordion-item">
                            <h3 class="accordion-header"><button class="accordion-button <?= $i ? 'collapsed' : '' ?>" type="button" data-bs-toggle="collapse" data-bs-target="#pf<?= $i ?>"><?= e($f[0]) ?></button></h3>
                            <div id="pf<?= $i ?>" class="accordion-collapse collapse <?= $i ? '' : 'show' ?>" data-bs-parent="#priceFaq"><div class="accordion-body text-muted"><?= e($f[1]) ?></div></div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </section>
</main>

<?php include __DIR__ . '/footer.php'; ?>
