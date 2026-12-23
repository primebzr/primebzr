<?php
/**
 * The three plan cards (Free, Basic, Pro) with all features.
 * Used by the home page and the pricing page, so both always show the same thing.
 * Set $pbPayModal = true where the pay window is on the page (pricing).
 */
if (!defined('PB_CORE_LOADED')) {
    http_response_code(403);
    exit;
}
$cur = isset($cur) ? $cur : pricing_currency();
$prices = ['free' => 0, 'basic' => plan_price('basic', $cur), 'pro' => plan_price('pro', $cur)];
$limits = ['free' => plan_limits('free'), 'basic' => plan_limits('basic'), 'pro' => plan_limits('pro')];
$fmt = function ($n, $word) {
    if ((int) $n === 1) {
        $word = preg_replace('/s$/', '', $word); // "1 partner login", not "1 partner logins"
    }
    return (int) $n > 0 ? number_format((int) $n) . ' ' . $word : 'Unlimited ' . $word;
};
$plans = [
    'free' => ['Free', 'For beginners and freelancers', 'forever', false],
    'basic' => ['Basic', 'For growing fieldwork teams', 'per month', false],
    'pro' => ['Pro', 'For agencies at full speed', 'per year', true],
];
?>
            <?= function_exists('pb_festival_offer_banner_html') ? pb_festival_offer_banner_html() : '' ?>
            <div class="row g-4 justify-content-center">
                <?php foreach ($plans as $key => $p): $l = $limits[$key]; ?>
                <div class="col-lg-4 col-md-6">
                    <div class="pb-price-card <?= $p[3] ? 'popular' : '' ?>">
                        <?php if ($p[3]): $save = $prices['basic'] > 0 ? (int) round(100 - $prices['pro'] * 100 / ($prices['basic'] * 12)) : 0; ?><span class="badge-pop">Best value<?= $save >= 5 ? ' · save ' . $save . '%' : '' ?></span><?php endif; ?>
                        <h2 class="h4 fw-bold mb-1"><?= e($p[0]) ?></h2>
                        <div class="text-muted mb-3"><?= e($p[1]) ?></div>
                        <div class="amount"><?= pb_festival_old_price_html($key, $cur) ?><?= e(fmt_money($prices[$key], $cur)) ?></div>
                        <div class="per"><?= e($p[2]) ?></div>
                        <?= function_exists('pb_festival_save_html') ? pb_festival_save_html($key, $cur) : '' ?>
                        <ul>
                            <li><i class="las la-check"></i><?= e($fmt($l['projects'], 'projects')) ?></li>
                            <li><i class="las la-check"></i><?= e($fmt($l['vendors'], 'vendors')) ?></li>
                            <li><i class="las la-check"></i><?= e($fmt($l['partners'], 'partner logins')) ?></li>
                            <li><i class="las la-check"></i><?= e($fmt($l['leads_month'], 'tracked leads / month')) ?></li>
                            <li><i class="las la-check"></i>Redirects, reports & live charts</li>
                            <li class="<?= (int) $l['export'] ? '' : 'off' ?>"><i class="las <?= (int) $l['export'] ? 'la-check' : 'la-times' ?>"></i>Excel / PDF / print export</li>
                            <li class="<?= $key === 'free' ? 'off' : '' ?>"><i class="las <?= $key === 'free' ? 'la-times' : 'la-check' ?>"></i><?= $key === 'pro' ? 'Priority support' : 'Email support' ?></li>
                            <li class="<?= $key === 'pro' ? '' : 'off' ?>"><i class="las <?= $key === 'pro' ? 'la-check' : 'la-times' ?>"></i>Vendor scorecard, profit view &amp; fraud shield</li>
                            <li class="<?= $key === 'pro' ? '' : 'off' ?>"><i class="las <?= $key === 'pro' ? 'la-check' : 'la-times' ?>"></i>Alerts, daily summary &amp; auto-pause at target</li>
                            <li class="<?= $key === 'pro' ? '' : 'off' ?>"><i class="las <?= $key === 'pro' ? 'la-check' : 'la-times' ?>"></i>Client progress links &amp; invoices</li>
                            <li class="<?= $key === 'pro' ? '' : 'off' ?>"><i class="las <?= $key === 'pro' ? 'la-check' : 'la-times' ?>"></i>Partner approvals, API &amp; webhooks</li>
                        </ul>
                        <?php if ($key === 'free'): ?>
                            <a href="<?= e(main_url()) ?>/dashboard/register" class="button pb-btn-ghost w-100 justify-content-center">Start free</a>
                        <?php else: ?>
                            <?php if (!empty($pbPayModal)): ?>
                            <button type="button" class="button <?= $p[3] ? 'fullfield pb-btn-glow' : 'pb-btn-ghost' ?> w-100 justify-content-center" data-bs-toggle="modal" data-bs-target="#payModal" data-plan="<?= $key ?>">Choose <?= e($p[0]) ?></button>
                            <?php else: ?>
                            <a href="<?= e(main_url()) ?>/pricing?plan=<?= $key ?>" class="button <?= $p[3] ? 'fullfield pb-btn-glow' : 'pb-btn-ghost' ?> w-100 justify-content-center">Choose <?= e($p[0]) ?></a>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
