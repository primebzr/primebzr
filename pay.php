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
body{background:#f4f6fb}
.pb-checkout-head{display:flex;align-items:center;justify-content:space-between;gap:12px;max-width:760px;margin:0 auto;padding:18px 16px 6px}
.pb-checkout-head img{height:38px;width:auto}
.pb-checkout-head span{font-size:.85rem;color:#16a34a;font-weight:600;white-space:nowrap}
.pb-checkout-foot{text-align:center;font-size:.8rem;color:#6b7280;padding:18px 16px 26px}
.pb-checkout-foot a{color:#6b7280}
.pb-pay-wrap{max-width:760px;margin:0 auto;padding:8px 16px 0}
.pb-pay-top{display:flex;flex-wrap:wrap;align-items:center;justify-content:flex-end;gap:10px;margin:6px 0 14px}
.pb-pay-top h1{font-size:clamp(1.4rem,3.4vw,1.9rem);margin:0;font-weight:800}
.pb-pay-top .pb-cur-switch{margin:0}
/* Compact checkout: all three steps and the Submit button fit on one screen (phone and desktop). */
.pb-checkout-head,.pb-pay-wrap{max-width:1040px}
.pb-checkout-head{padding:12px 16px 4px}
.pb-pay-page .modal-body{padding:18px 24px 0}
.pb-pay-page .pb-pay-step{margin:14px 0 8px}
.pb-pay-page .pb-pay-step:first-child{margin-top:0}
.pb-pay-page .pb-pay-plan{padding:10px 14px}
.pb-pay-page .pb-pay-box{padding:14px;gap:16px}
.pb-pay-page .pb-pay-qr img{height:120px}
.pb-pay-page .form-label{margin-bottom:4px;font-size:.88rem}
.pb-pay-page .form-control-lg{font-size:1rem;padding:.6rem .9rem}
.pb-pay-page .pb-pay-submit{padding:16px 0 20px}
.pb-pay-more{margin-top:8px}
.pb-pay-more summary{cursor:pointer;color:#405189;font-weight:600;font-size:.85rem}
@media(min-width:768px){
.pb-pay-page .pb-pay-cols{display:grid;grid-template-columns:1.3fr 1fr;gap:28px;align-items:start}
.pb-pay-page .pb-pay-col+.pb-pay-col{border-left:1px solid #eef0f6;padding-left:28px}
}
@media(max-width:575px){
.pb-checkout-head{padding:10px 12px 2px}.pb-checkout-head img{height:30px}
.pb-pay-wrap{padding:2px 10px 0}.pb-pay-top{margin:0 0 6px}
.pb-pay-page .modal-body{padding:12px 12px 0}
.pb-pay-page .pb-pay-step{margin:10px 0 5px;font-size:.95rem}
.pb-pay-page .pb-pay-plan{padding:8px 10px}
.pb-pay-page .pb-pay-tick{top:9px;right:9px}
.pb-pay-page .pb-pay-note{display:none}
.pb-pay-page .pb-pay-box{flex-direction:row;align-items:center;padding:10px;gap:12px}
.pb-pay-page .pb-pay-qr{align-self:center;padding:4px}
.pb-pay-page .pb-pay-qr img{height:88px;margin:0}
.pb-pay-page .pb-pay-qr small{display:none}
.pb-pay-page .pb-pay-upi{font-size:.88rem}
.pb-pay-page .row.g-3{--bs-gutter-y:.55rem}
.pb-pay-page .pb-pay-submit{padding:12px 0 14px}
.pb-pay-page .pb-pay-submit .small{font-size:.72rem}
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
        ?>
    </div>
</main>
<script>
// Desktop has room: show the bank details open. Phones keep them folded so Submit stays on screen.
(function () { var d = document.getElementById('pbPayBankMore'); if (d && window.matchMedia('(min-width: 768px)').matches) { d.open = true; } })();
</script>
<?php include __DIR__ . '/footer.php'; ?>
