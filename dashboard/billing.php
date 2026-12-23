<?php
/* Admin: what the plan gives you (value), usage, plan comparison and payment submission. */
require __DIR__ . '/db.php';
require_login();
$acc = current_account();
$plan = current_plan();
$usage = plan_usage(current_user_id());
$daysLeft = plan_days_left();
$payments = db_rows('SELECT plan, amount, currency, payment_id, status, timestamp FROM payments WHERE email = ? AND status <> 5 ORDER BY id DESC', 's', [$acc['email'] ?? '']);
$pending = array_filter($payments, function ($p) { return (int) $p['status'] === 0; });
$features = [
    'projects' => ['Projects', 'ri-folder-chart-line'], 'vendors' => ['Vendors', 'ri-store-2-line'],
    'partners' => ['Partner / team logins', 'ri-team-line'], 'leads_month' => ['Tracked leads this month', 'ri-line-chart-line'],
];
$cur = pricing_currency();
$prices = ['free' => 0, 'basic' => plan_price('basic', $cur), 'pro' => plan_price('pro', $cur)];
$period = ['free' => 'forever', 'basic' => '/ month', 'pro' => '/ year'];
$yearCost = ['free' => 0, 'basic' => $prices['basic'] * 12, 'pro' => $prices['pro']];
$level = ['free' => 0, 'basic' => 1, 'pro' => 2];
$tagline = ['free' => 'Try it out and run small panels', 'basic' => 'For growing panel companies', 'pro' => 'Everything unlimited, for agencies'];
$wantPlan = input($_GET, 'plan', 10);
$money = function ($v) use ($cur) { return fmt_money(round($v, $v < 10 ? 2 : 0), $cur); };

// Value of the current plan this month.
$leadsMonth = (int) $usage['leads_month'];
$monthCost = $plan === 'pro' ? $prices['pro'] / 12 : ($plan === 'basic' ? $prices['basic'] : 0);
$perLead = $leadsMonth > 0 && $monthCost > 0 ? $monthCost / $leadsMonth : 0;
$perDay = $yearCost[$plan] / 365;
$freeLim = plan_limits('free');
$overFree = (int) $freeLim['leads_month'] > 0 ? $leadsMonth / (int) $freeLim['leads_month'] : 0;
$proSaves = $yearCost['basic'] - $yearCost['pro']; // Pro for a year vs 12 months of Basic
$renewSoon = $plan !== 'free' && $daysLeft !== null && $daysLeft <= 30;
include __DIR__ . '/header.php';
?>
<div class="page-content">
    <div class="container-fluid">
        <?php ui_title('Plan & Billing', 'What your plan gives you, how much you use and how to grow.'); ?>

        <?php if ($pending): ?>
            <div class="alert alert-warning d-flex gap-2 align-items-center"><i class="ri-time-line fs-5"></i><div>We received your payment and are checking it. Your plan is switched on as soon as it is confirmed.</div></div>
        <?php endif; ?>

        <!-- Value of the current plan -->
        <div class="pb-bill-hero pb-bill-<?= e($plan) ?>">
            <div class="pb-bill-hero-main">
                <div class="pb-bill-kicker"><i class="ri-vip-crown-2-line"></i> Your plan</div>
                <h2><?= e(plan_names()[$plan]) ?> <?php if ($daysLeft !== null): ?><span class="pb-bill-days<?= $daysLeft <= 7 ? ' warn' : '' ?>"><?= (int) $daysLeft ?> days left</span><?php endif; ?></h2>
                <?php if ($plan === 'free'): ?>
                    <p>Free forever. Upgrade when you need more projects, vendors, partner logins or Excel export – your surveys never stop because of a plan.</p>
                    <button class="btn btn-light btn-lg pb-bill-cta" data-bs-toggle="modal" data-bs-target="#payModal" data-plan="pro"><i class="ri-rocket-2-line"></i> Upgrade to Pro · <?= e($money($perDay ?: $yearCost['pro'] / 365)) ?> a day</button>
                <?php else: ?>
                    <p>Active till <b><?= e(fmt_date($acc['plan_expires'])) ?></b>. That is about <b><?= e($money($perDay)) ?> a day</b> for <?= $plan === 'pro' ? 'unlimited projects, vendors, team logins and leads' : 'your whole survey operation' ?>.</p>
                    <?php if ($renewSoon): ?>
                        <button class="btn btn-light btn-lg pb-bill-cta" data-bs-toggle="modal" data-bs-target="#payModal" data-plan="<?= e($plan) ?>"><i class="ri-refresh-line"></i> Renew <?= e(plan_names()[$plan]) ?></button>
                    <?php elseif ($plan === 'basic'): ?>
                        <button class="btn btn-light btn-lg pb-bill-cta" data-bs-toggle="modal" data-bs-target="#payModal" data-plan="pro"><i class="ri-arrow-up-circle-line"></i> Go unlimited with Pro</button>
                    <?php else: ?>
                        <div class="pb-bill-ok"><i class="ri-shield-check-line"></i> You have the full product. Nothing is locked.</div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
            <div class="pb-bill-value">
                <div class="pb-bill-vt">
                    <span>Leads tracked this month</span>
                    <b data-count="<?= $leadsMonth ?>"><?= number_format($leadsMonth) ?></b>
                    <small><?= $plan !== 'free' && $overFree > 1 ? e(number_format($overFree, 1)) . '× the Free plan limit' : 'complete, terminate, quota full, security' ?></small>
                </div>
                <div class="pb-bill-vt">
                    <span><?= $perLead > 0 ? 'Cost per tracked lead' : 'Cost per day' ?></span>
                    <b><?= e($perLead > 0 ? $money($perLead) : ($plan === 'free' ? $money(0) : $money($perDay))) ?></b>
                    <small><?= $perLead > 0 ? 'plan price ÷ leads this month' : ($plan === 'free' ? 'you pay nothing' : 'plan price ÷ 365') ?></small>
                </div>
                <div class="pb-bill-vt">
                    <span>Running now</span>
                    <b><?= number_format((int) $usage['projects']) ?> <em>projects</em></b>
                    <small><?= number_format((int) $usage['vendors']) ?> vendors · <?= number_format((int) $usage['partners']) ?> team logins</small>
                </div>
            </div>
        </div>

        <div class="row">
            <!-- Usage -->
            <div class="col-xl-4">
                <div class="card">
                    <div class="card-header d-flex align-items-center"><h5 class="card-title mb-0 flex-grow-1">Usage</h5><span class="badge bg-primary-subtle text-primary"><?= e(plan_names()[$plan]) ?></span></div>
                    <div class="card-body">
                        <?php foreach ($features as $k => $f): $lim = (int) plan_limits($plan)[$k]; $used = (int) $usage[$k]; $pct = $lim > 0 ? min(100, round($used * 100 / $lim)) : 0; ?>
                            <div class="pb-bill-use">
                                <span class="pb-bill-use-ico"><i class="<?= $f[1] ?>"></i></span>
                                <div class="flex-grow-1 min-w-0">
                                    <div class="d-flex justify-content-between align-items-baseline gap-2"><span class="small fw-semibold"><?= e($f[0]) ?></span>
                                        <span class="small"><b><?= number_format($used) ?></b> <span class="text-muted">/ <?= $lim > 0 ? number_format($lim) : 'Unlimited' ?></span></span></div>
                                    <?php if ($lim > 0): ?>
                                        <div class="progress pb-meter mt-1" style="height:6px"><div class="progress-bar bg-<?= $pct >= 90 ? 'danger' : ($pct >= 70 ? 'warning' : 'primary') ?>" style="width:<?= max(2, $pct) ?>%"></div></div>
                                        <?php if ($pct >= 80): ?><div class="small text-<?= $pct >= 100 ? 'danger' : 'warning' ?> mt-1"><?= $pct >= 100 ? 'Limit reached.' : 'Almost at the limit.' ?> <a href="#plans" class="fw-semibold">See plans</a></div><?php endif; ?>
                                    <?php else: ?>
                                        <div class="pb-bill-unl mt-1"><i class="ri-infinity-line"></i> No limit on your plan</div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <!-- Plans -->
            <div class="col-xl-8" id="plans">
                <?= pb_festival_offer_banner_html() ?>
                <?php if ($proSaves > 0 && $plan !== 'pro'): ?>
                    <div class="pb-bill-save"><i class="ri-price-tag-3-line"></i> <div><b>Pro for a year costs less than 12 months of Basic.</b> You save <?= e($money($proSaves)) ?> and get everything unlimited.</div></div>
                <?php endif; ?>
                <div class="row g-3">
                    <?php foreach (plan_names() as $key => $name): $lim = plan_limits($key); $isCurrent = $key === $plan; $lower = $level[$key] < $level[$plan]; $popular = $key === 'pro'; ?>
                        <div class="col-md-4<?= $isCurrent ? ' pb-plan-cur-col' : '' ?>">
                            <div class="card h-100 pb-price pb-plan<?= $popular ? ' pb-price-popular' : '' ?><?= $isCurrent ? ' is-current' : '' ?><?= $lower ? ' is-lower' : '' ?><?= $wantPlan === $key ? ' border-primary' : '' ?>">
                                <?php if ($isCurrent): ?><div class="pb-plan-flag"><i class="ri-check-line"></i> Your plan</div><?php elseif ($popular): ?><div class="pb-ribbon">Best value</div><?php endif; ?>
                                <div class="card-body p-4 d-flex flex-column">
                                    <h5 class="mb-1"><?= e($name) ?></h5>
                                    <div class="small text-muted mb-3"><?= e($tagline[$key]) ?></div>
                                    <div class="mb-1"><span class="h2 mb-0"><?= pb_festival_old_price_html($key, $cur) ?><?= e(fmt_money($prices[$key], $cur)) ?></span> <span class="text-muted"><?= $period[$key] ?></span></div>
                                    <?= pb_festival_save_html($key, $cur, false) ?>
                                    <div class="small text-muted mb-3"><?= $key === 'free' ? 'No card, no time limit' : e('≈ ' . $money($yearCost[$key] / 365) . ' a day' . ($key === 'pro' ? ' · ' . $money($yearCost['pro'] / 12) . ' a month' : '')) ?></div>
                                    <ul class="list-unstyled small mb-4 pb-plan-list">
                                        <?php foreach ($features as $f => $fi): ?>
                                            <li><i class="ri-checkbox-circle-fill text-success"></i><span><b><?= (int) $lim[$f] > 0 ? number_format($lim[$f]) : 'Unlimited' ?></b> <?= e(strtolower(str_replace(' this month', ' per month', $fi[0]))) ?></span></li>
                                        <?php endforeach; ?>
                                        <li class="<?= (int) $lim['export'] ? '' : 'off' ?>"><i class="<?= (int) $lim['export'] ? 'ri-checkbox-circle-fill text-success' : 'ri-close-circle-line' ?>"></i><span>Excel / CSV / PDF export</span></li>
                                        <li><i class="ri-checkbox-circle-fill text-success"></i><span>Redirects, live reports &amp; charts</span></li>
                                        <li class="<?= $key === 'free' ? 'off' : '' ?>"><i class="<?= $key === 'free' ? 'ri-close-circle-line' : 'ri-checkbox-circle-fill text-success' ?>"></i><span><?= $key === 'pro' ? 'Priority support' : 'Email support' ?></span></li>
                                    </ul>
                                    <div class="mt-auto">
                                    <?php if ($isCurrent): ?>
                                        <?php if ($renewSoon): ?>
                                            <button class="btn btn-success w-100" data-bs-toggle="modal" data-bs-target="#payModal" data-plan="<?= e($key) ?>"><i class="ri-refresh-line"></i> Renew <?= e($name) ?></button>
                                        <?php else: ?>
                                            <div class="pb-plan-active"><i class="ri-checkbox-circle-line"></i> Active<?= $daysLeft !== null ? ' · ' . (int) $daysLeft . ' days left' : '' ?></div>
                                        <?php endif; ?>
                                    <?php elseif ($lower): ?>
                                        <div class="pb-plan-incl"><i class="ri-check-double-line"></i> Included in your <?= e(plan_names()[$plan]) ?> plan</div>
                                    <?php else: ?>
                                        <button class="btn <?= $popular ? 'btn-primary pb-shine' : 'btn-soft-primary' ?> w-100" data-bs-toggle="modal" data-bs-target="#payModal" data-plan="<?= $key ?>"><i class="ri-arrow-up-circle-line"></i> Upgrade to <?= e($name) ?></button>
                                    <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                <p class="small text-muted mt-3 mb-4"><i class="ri-information-line"></i> Plans are not renewed automatically. When a plan ends the account moves to Free – nothing is deleted and live surveys keep running.</p>

                <div class="card">
                    <div class="card-header"><h5 class="card-title mb-0">Payment history</h5></div>
                    <div class="card-body">
                        <?php if (!$payments): ?><p class="text-muted mb-0">No payments yet.</p><?php else: ?>
                        <div class="pb-table-wrap"><table class="table align-middle mb-0 pb-table pb-table-cards">
                            <thead class="table-light"><tr><th>Date</th><th>Plan</th><th class="text-end">Amount</th><th>Payment ID</th><th>Status</th></tr></thead>
                            <tbody>
                            <?php foreach ($payments as $p): $st = (int) $p['status']; ?>
                                <tr><td><?= fmt_date($p['timestamp']) ?></td><td><?= e(ucfirst($p['plan'])) ?></td><td class="text-end"><?= e(fmt_money($p['amount'], $p['currency'] ?: 'INR')) ?></td>
                                    <td><code><?= e($p['payment_id']) ?></code></td>
                                    <td><span class="badge bg-<?= $st === 1 ? 'success' : ($st === 2 ? 'danger' : 'warning') ?>"><?= $st === 1 ? 'Paid' : ($st === 2 ? 'Rejected' : 'Being checked') ?></span></td></tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table></div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php $payCurrency = $cur; $payEmail = (string) ($acc['email'] ?? ''); include PB_ROOT . '/includes/pages/pay-modal.php'; ?>
<?php include __DIR__ . '/footer.php'; ?>
