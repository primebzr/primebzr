<?php
/**
 * Payment page: /pay?plan=basic|pro (optional &currency=INR|USD|GBP|EUR, &email=...).
 * The same payment form as the pricing popup, on its own page, so the owner can
 * send the link to a customer. With online payment on (and the customer logged in),
 * the pricing button adds go=1 and the payment window opens by itself.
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
include __DIR__ . '/header.php';
?>
<style>.pb-pay-page .modal-body{padding:14px 24px 0}.pb-pay-page .modal-footer{padding:16px 24px 24px}.pb-pay-page .modal-header{padding:24px 24px 0}@media(max-width:575px){.pb-pay-page .modal-body{padding:12px 16px 0}.pb-pay-page .modal-footer{padding:14px 16px 18px}.pb-pay-page .modal-header{padding:18px 16px 0}}</style>
<main id="main" class="site-main">
    <section class="pb-hero-site" style="padding-bottom:30px">
        <span class="pb-blob b1"></span><span class="pb-blob b2"></span>
        <div class="container position-relative text-center">
            <span class="pb-pill mb-3"><span class="pb-dot"></span> No auto-renewal · No hidden fees</span>
            <h1 class="mb-2" style="font-size:clamp(1.8rem,4vw,2.6rem)">Pay for <span class="pb-grad-text" id="pbPayPlanName"><?= $plan === 'pro' ? 'Pro' : 'Basic' ?></span></h1>
            <p class="lead mx-auto mb-3">Pay, then send us the transaction ID. Your plan is switched on as soon as we confirm the payment.</p>
            <div class="pb-cur-switch" role="group" aria-label="Currency">
                <?php foreach (['INR' => '₹ INR', 'USD' => '$ USD', 'GBP' => '£ GBP', 'EUR' => '€ EUR'] as $cc => $cl):
                    $q = ['plan' => $plan, 'currency' => $cc] + ($prefill !== '' ? ['email' => $prefill] : []); ?>
                    <a href="?<?= e(http_build_query($q)) ?>" rel="nofollow" class="<?= $cc === $cur ? 'active' : '' ?>"><?= $cl ?></a>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <section class="pb-section pt-3">
        <div class="container" style="max-width:860px">
            <?= function_exists('pb_festival_offer_banner_html') ? pb_festival_offer_banner_html() : '' ?>
            <?php if ($onlineForGuests): ?>
                <div class="alert alert-success small d-flex flex-wrap align-items-center gap-2 mb-3">
                    <i class="las la-bolt fs-5"></i><span class="flex-grow-1">Already have an account? Log in and pay online: UPI, card or net banking, and the plan switches on instantly.</span>
                    <a class="btn btn-sm btn-success" href="<?= e(main_url()) ?>/dashboard/billing?plan=<?= $plan ?>">Log in and pay online</a>
                </div>
            <?php endif; ?>
            <?php
            $payCurrency = $cur;
            $payEmail = $lockEmail;
            $payAsPage = true;
            $payPlan = $plan;
            $payPrefill = $prefill;
            include PB_ROOT . '/includes/pages/pay-modal.php';
            ?>
            <div class="pb-card p-3 mt-3 d-flex flex-wrap align-items-center gap-2 small" id="pbPayShare">
                <i class="las la-share-alt fs-5 text-primary"></i>
                <span class="flex-grow-1"><b>Share this payment page:</b> <span class="text-muted">send this link to the person who will pay.</span></span>
                <input type="text" class="form-control form-control-sm" id="pbPayLink" readonly style="max-width:360px" aria-label="Payment link">
                <button type="button" class="btn btn-sm btn-outline-primary" id="pbPayCopy"><i class="las la-copy"></i> Copy link</button>
            </div>
            <p class="text-center small text-muted mt-3 mb-0"><a href="<?= e(main_url()) ?>/pricing">Compare plans</a> · Questions? <a href="<?= e(main_url()) ?>/contact">Contact us</a></p>
        </div>
    </section>
</main>
<script>
document.addEventListener('DOMContentLoaded', function () {
    // The share link follows the chosen plan, currency and (when typed) the email.
    var base = <?= json_encode(main_url() . '/pay') ?>, cur = <?= json_encode($cur) ?>;
    var plan = document.getElementById('pay_plan'), mail = document.getElementById('pay_email'), out = document.getElementById('pbPayLink');
    function build() {
        var q = 'plan=' + plan.value + '&currency=' + cur;
        var m = (mail.value || '').trim();
        if (!mail.readOnly && /^[^@\s]+@[^@\s]+\.[^@\s]+$/.test(m)) { q += '&email=' + encodeURIComponent(m); }
        out.value = base + '?' + q;
        document.getElementById('pbPayPlanName').textContent = plan.value === 'pro' ? 'Pro' : 'Basic';
    }
    plan.addEventListener('change', build); mail.addEventListener('input', build); build();
    document.getElementById('pbPayCopy').addEventListener('click', function () {
        var b = this;
        out.select();
        (navigator.clipboard ? navigator.clipboard.writeText(out.value) : Promise.reject()).catch(function () { document.execCommand('copy'); });
        b.innerHTML = '<i class="las la-check"></i> Copied';
        setTimeout(function () { b.innerHTML = '<i class="las la-copy"></i> Copy link'; }, 2000);
    });
});
</script>
<?php include __DIR__ . '/footer.php'; ?>
