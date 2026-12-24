<?php
/**
 * Payment page: /pay?plan=basic|pro (optional &currency=INR|USD|GBP|EUR, &email=...).
 * The same payment form as the pricing popup, on its own page, so the owner can
 * send the link to a customer. With online payment on (and the customer logged in),
 * the pricing button adds go=1 and the payment window opens by itself.
 * Checkout style: only the logo and the form, nothing else to distract the customer.
 */
require_once __DIR__ . '/dashboard/db.php';

$site = (string) setting('site_name');
$cur = pricing_currency();
$pbPriceCurrency = $cur;
$plan = strtolower(input($_GET, 'plan', 10)) === 'pro' ? 'pro' : 'basic';
$prefill = strtolower(input($_GET, 'email', 190));
$prefill = filter_var($prefill, FILTER_VALIDATE_EMAIL) ? $prefill : '';

// A logged-in customer pays for their own account (email locked); the Super Admin may fill any customer's email.
$acc = is_logged_in() && empty($_SESSION['user']['partner_id']) && !is_impersonating() ? current_account() : null;
$isOwner = $acc && (int) ($acc['role'] ?? 0) === ROLE_SUPERADMIN;
$lockEmail = $acc && !$isOwner ? (string) ($acc['email'] ?? '') : '';
$onlineForGuests = $cur === 'INR' && razorpay_on() && !$acc;

$page_name = 'Pay';
$page_title = 'Pay for your plan | ' . $site;
$page_description = 'Activate the ' . $site . ' Basic or Pro plan: pay by ' . ($cur === 'INR' ? 'UPI or bank transfer' : 'PayPal, card or bank transfer') . ' and submit the transaction ID.';
$page_noindex = true;
$page_checkout = true; // Only the logo and the payment form: no menu, footer or pop-ups.
include __DIR__ . '/header.php';
?>
<style>
body{background:radial-gradient(900px 420px at 50% -120px,#dfe5ff 0%,rgba(223,229,255,0) 70%),radial-gradient(600px 300px at 100% 30%,#efe9ff 0%,rgba(239,233,255,0) 70%),#f4f6fb;background-attachment:fixed}
/* Card: calm and still (no hover lift), soft shadow and a thin brand line on top. */
.pb-pay-page.pb-card,.pb-pay-page.pb-card:hover{transform:none;transition:none;position:relative;overflow:hidden;border:1px solid #e6e9f5;box-shadow:0 24px 60px rgba(64,81,137,.13),0 2px 6px rgba(15,27,61,.04)}
.pb-pay-page.pb-card::before{content:"";position:absolute;left:0;right:0;top:0;height:4px;background:linear-gradient(90deg,#405189,#6a5cff,#22c55e)}
.pb-pay-page .pb-wz-tab.active{border-image:linear-gradient(90deg,#405189,#6a5cff) 1}
.pb-pay-page .pb-wz-tab.active span{background:linear-gradient(135deg,#405189,#6a5cff);box-shadow:0 4px 10px rgba(106,92,255,.35)}
.pb-pay-page .pb-pay-plan.active{border-color:#5b5fd6;background:linear-gradient(180deg,#f7f7ff,#eef0ff);box-shadow:0 10px 24px rgba(91,95,214,.16)}
.pb-pay-page .pb-pay-plan.active .pb-pay-tick{background:linear-gradient(135deg,#405189,#6a5cff);border-color:transparent}
.pb-pay-page .pb-pay-amount{background:#e9f9ef;color:#15803d;padding:3px 12px;border-radius:999px;font-size:1.05rem}
.pb-pay-page .btn-primary{background:linear-gradient(135deg,#405189,#5b5fd6);border:0;box-shadow:0 10px 22px rgba(64,81,137,.28)}
.pb-pay-page .btn-primary:hover,.pb-pay-page .btn-primary:focus{background:linear-gradient(135deg,#34437a,#4d50c4);transform:none}
.pb-pay-page .btn-light{background:#f1f3fa;border:1px solid #e3e7f3}
.pb-pay-page .pb-pay-box{background:linear-gradient(180deg,#fafbff,#f4f6fd);border-color:#e7eaf6}
.pb-pay-page .form-control-lg{border-radius:12px;border-color:#dfe3ef}
.pb-pay-page .form-control-lg:focus{border-color:#6a5cff;box-shadow:0 0 0 4px rgba(106,92,255,.12)}
.pb-pay-how{list-style:none;padding:0;margin:18px 0 0;display:grid;grid-template-columns:repeat(3,1fr);gap:10px}
.pb-pay-how li{display:flex;gap:10px;align-items:flex-start;background:#f7f8fd;border:1px solid #eceff8;border-radius:14px;padding:12px}
.pb-pay-how span{width:34px;height:34px;flex:none;border-radius:10px;background:#eef0ff;color:#5b5fd6;display:inline-flex;align-items:center;justify-content:center;font-size:1.2rem}
.pb-pay-how b{display:block;font-size:.86rem;color:#0f1b3d;line-height:1.25}
.pb-pay-how small{display:block;font-size:.76rem;color:#6b7280;margin-top:2px}
@media(max-width:575px){.pb-pay-how{grid-template-columns:1fr;gap:6px;margin-top:14px}.pb-pay-how li{padding:8px 10px;align-items:center}.pb-pay-how span{width:30px;height:30px;font-size:1.05rem}}
.pb-pay-trust{display:flex;flex-wrap:wrap;justify-content:center;gap:8px 18px;margin:18px auto 0;font-size:.82rem;color:#5b6178}
.pb-pay-trust span{display:inline-flex;align-items:center;gap:6px}
.pb-pay-trust i{font-size:1.05rem;color:#405189}
html{scrollbar-gutter:stable;overflow-y:scroll}
/* Steps keep one height on computers, so the card never jumps between Plan / Pay / Details. */
@media(min-width:768px){
.pb-pay-page .pb-pay-cols{display:grid}
.pb-pay-page .pb-pay-col{display:contents}
.pb-pay-page .pb-wz-tabs{grid-area:1/1}
.pb-pay-page .pb-wz-pane{display:block;grid-area:2/1;visibility:hidden}
.pb-pay-page .pb-wz-pane.active{visibility:visible}
.pb-pay-page .pb-wz-pane[data-wz="1"],.pb-pay-page .pb-wz-pane[data-wz="3"]{display:flex;flex-direction:column}
.pb-pay-page .pb-wz-pane .pb-wz-next,.pb-pay-page .pb-wz-pane .pb-pay-submit{margin-top:auto}
.pb-pay-page .pb-wz-pane .pb-wz-next{margin-bottom:0}
}
.pb-checkout-head{display:flex;align-items:center;justify-content:space-between;gap:12px;max-width:760px;margin:0 auto;padding:18px 16px 6px}
.pb-checkout-head img{height:38px;width:auto}
.pb-checkout-head span{font-size:.85rem;color:#16a34a;font-weight:600;white-space:nowrap}
.pb-checkout-foot{text-align:center;font-size:.8rem;color:#6b7280;padding:18px 16px 26px}
.pb-checkout-foot a{color:#6b7280}
.pb-pay-wrap{max-width:760px;margin:0 auto;padding:8px 16px 0}
.pb-pay-top{display:flex;flex-wrap:wrap;align-items:center;justify-content:flex-end;gap:10px;margin:6px 0 14px}
.pb-pay-top h1{font-size:clamp(1.4rem,3.4vw,1.9rem);margin:0;font-weight:800}
.pb-pay-top .pb-cur-switch{margin:0}
/* Checkout: plan, pay (tabs: one way to pay at a time) and details on one screen. */
.pb-checkout-head,.pb-pay-wrap{max-width:620px}
.pb-checkout-head{padding:14px 16px 10px}
.pb-checkout-head img{height:36px;width:auto;display:block}
.pb-pay-page .modal-body{padding:22px 26px 0}
.pb-pay-page .pb-pay-step{margin:20px 0 10px}
.pb-pay-page .pb-pay-step:first-child{margin-top:0}
.pb-pay-page .pb-pay-plan{padding:12px 16px}
.pb-pay-page .pb-pay-panes{padding:16px;min-height:212px}
.pb-pay-page .pb-pay-qr img{height:150px}
.pb-pay-page .form-label{margin-bottom:5px;font-size:.9rem}
.pb-pay-page .form-control-lg{font-size:1rem;padding:.65rem .9rem}
.pb-pay-page .pb-pay-submit{padding:0 0 22px}
.pb-pay-page .pb-wz-pane[data-wz="1"],.pb-pay-page .pb-wz-pane[data-wz="2"]{padding-bottom:22px}
@media(max-width:575px){
.pb-checkout-head{padding:12px 14px 10px}.pb-checkout-head img{height:30px}
.pb-pay-wrap{padding:0 10px}.pb-pay-top{margin:0 0 8px}
.pb-pay-page .modal-body{padding:16px 14px 0}
.pb-pay-page .pb-pay-step{margin:16px 0 8px;font-size:.98rem}
.pb-pay-page .pb-pay-plan{padding:10px 12px}
.pb-pay-page .pb-pay-tick{top:10px;right:10px}
.pb-pay-page .pb-pay-note{display:none}
.pb-pay-page .pb-pay-panes{padding:14px;min-height:0}
.pb-pay-page .pb-pay-qr img{height:130px}
.pb-pay-page .pb-pay-tab{font-size:.85rem;padding:8px 4px}
.pb-pay-page .row.g-3{--bs-gutter-y:.75rem}
.pb-pay-page .pb-pay-submit{padding:0 0 18px}
.pb-pay-page .pb-wz-pane[data-wz="1"],.pb-pay-page .pb-wz-pane[data-wz="2"]{padding-bottom:18px}
.pb-pay-page .pb-wz-tab{font-size:.9rem}
.pb-pay-page .pb-pay-submit .small{font-size:.75rem}
.pb-pay-page .pb-pay-info .btn{padding:.4rem .85rem;font-size:.9rem}
.pb-pay-page .pb-pay-abroad{font-size:.85rem!important;line-height:1.4}
.pb-pay-top .pb-cur-switch a{padding:5px 12px;font-size:.85rem}
}
</style>
<main id="main" class="site-main">
    <div class="pb-pay-wrap">
        <h1 class="visually-hidden">Payment</h1>
        <?php
            // Other currencies only when there is a way to pay from abroad (PayPal link or international bank details).
            $curTabs = ['INR' => '₹ INR', 'USD' => '$ USD', 'GBP' => '£ GBP', 'EUR' => '€ EUR'];
            if (paypal_link_on() === '' && trim((string) setting('intl_bank_details')) === '') {
                $curTabs = array_intersect_key($curTabs, ['INR' => 1, $cur => 1]);
            }
            if (count($curTabs) > 1): ?>
        <div class="pb-pay-top">
            <div class="pb-cur-switch" role="group" aria-label="Currency">
                <?php foreach ($curTabs as $cc => $cl):
                    $q = ['plan' => $plan, 'currency' => $cc] + ($prefill !== '' ? ['email' => $prefill] : []); ?>
                    <a href="?<?= e(http_build_query($q)) ?>" rel="nofollow" class="<?= $cc === $cur ? 'active' : '' ?>"><?= $cl ?></a>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>
        <?php if ($onlineForGuests): ?>
            <p class="small mb-3"><i class="las la-bolt text-success"></i> Have an account? <a href="<?= e(main_url()) ?>/dashboard/billing?plan=<?= $plan ?>">Log in and pay online</a> (UPI, card, net banking).</p>
        <?php endif; ?>
        <?php
        $payCurrency = $cur;
        $payEmail = $lockEmail;
        $payAsPage = true;
        $payPlan = $plan;
        $payPrefill = $prefill;
        include PB_ROOT . '/includes/pages/pay-modal.php';
        $payTrustWa = preg_replace('/\D/', '', (string) setting('whatsapp_number'));
        ?>
        <div class="pb-pay-trust">
            <span><i class="las la-shield-alt"></i> Secure payment</span>
            <span><i class="las la-bolt"></i> Plan switched on within a few hours</span>
            <?php if ($payTrustWa !== ''): ?><a href="https://wa.me/<?= e($payTrustWa) ?>" target="_blank" rel="noopener" class="text-reset text-decoration-none"><span><i class="lab la-whatsapp"></i> Help on WhatsApp</span></a><?php endif; ?>
        </div>
    </div>
</main>
<?php include __DIR__ . '/footer.php'; ?>
