<?php
/*
 * Payment modal shared by the public pricing page and the dashboard billing page.
 * Set before including: $payCurrency (INR / USD / GBP / EUR), optional $payEmail (locks the email field).
 * $payAsPage = true shows it as a normal page section (the /pay page) instead of a popup;
 * then $payPlan picks the plan and $payPrefill fills (but does not lock) the email.
 * India pays by UPI / bank transfer; other countries by PayPal (or any payment link) / international bank transfer.
 */
if (!defined('PB_CORE_LOADED')) {
    http_response_code(403);
    exit;
}
$payCurrency = isset($payCurrency) && in_array($payCurrency, sale_currencies(), true) ? $payCurrency : 'INR';
$payEmail = isset($payEmail) ? (string) $payEmail : '';
$payAsPage = !empty($payAsPage);
$payPlan = isset($payPlan) && $payPlan === 'pro' ? 'pro' : 'basic';
$payPrefill = isset($payPrefill) ? (string) $payPrefill : '';
$isIndia = $payCurrency === 'INR';
$paypal = paypal_link_on();
$intlBank = trim((string) setting('intl_bank_details'));
// Outside India with no PayPal link and no international bank details saved: no way to pay here, so no form - only "contact us".
$payNoForeign = !$isIndia && $paypal === '' && $intlBank === '';
$payWa = preg_replace('/\D/', '', (string) setting('whatsapp_number'));
$payPrices = ['basic' => plan_price('basic', $payCurrency), 'pro' => plan_price('pro', $payCurrency)];
// Razorpay: only for a logged-in customer paying in INR, and only when the Super Admin switched it on.
$payOnline = $isIndia && $payEmail !== '' && function_exists('razorpay_on') && razorpay_on() && is_logged_in() && !is_impersonating();

/** PayPal.me links accept the amount at the end, e.g. paypal.me/name/9USD. */
$paypalFor = function ($plan) use ($paypal, $payCurrency, $payPrices) {
    if ($paypal === '') {
        return '';
    }
    if (stripos($paypal, 'paypal.me/') !== false) {
        return rtrim($paypal, '/') . '/' . $payPrices[$plan] . $payCurrency;
    }
    return $paypal;
};
?>
<style>
.pb-pay-step{display:flex;align-items:center;gap:10px;font-weight:700;font-size:1rem;color:#0f1b3d;margin:22px 0 12px}
.pb-pay-step:first-child{margin-top:4px}
.pb-pay-step>span{width:26px;height:26px;border-radius:50%;background:#eef1ff;color:#405189;display:inline-flex;align-items:center;justify-content:center;font-size:.8rem;flex:none}
.pb-pay-amount{margin-left:auto;font-size:1.15rem;color:#16a34a}
.pb-pay-plans{display:grid;grid-template-columns:1fr 1fr;gap:12px}
.pb-pay-plan{position:relative;text-align:left;background:#fff;border:2px solid #e5e8f0;border-radius:16px;padding:16px 18px;display:flex;flex-direction:column;gap:2px;transition:border-color .2s,box-shadow .2s,background .2s;cursor:pointer}
.pb-pay-plan:hover{border-color:#b9c2f0}
.pb-pay-plan.active{border-color:#405189;background:#f6f7ff;box-shadow:0 6px 18px rgba(64,81,137,.12)}
.pb-pay-name{font-weight:700;font-size:1.05rem;color:#0f1b3d}
.pb-pay-price{font-weight:800;font-size:1.35rem;color:#0f1b3d}.pb-pay-price small{font-size:.8rem;font-weight:500;color:#6b7280}
.pb-pay-note{font-size:.78rem;color:#6b7280}
.pb-pay-tick{position:absolute;top:14px;right:14px;width:22px;height:22px;border-radius:50%;border:2px solid #d5d9e4;display:flex;align-items:center;justify-content:center;color:transparent;font-size:.8rem}
.pb-pay-plan.active .pb-pay-tick{background:#405189;border-color:#405189;color:#fff}
.pb-pay-box{display:flex;gap:22px;align-items:center;background:#f7f8fc;border:1px solid #eceef5;border-radius:16px;padding:18px}
.pb-pay-qr{flex:none;text-align:center;background:#fff;border-radius:12px;padding:8px;box-shadow:0 2px 10px rgba(15,27,61,.06)}
.pb-pay-qr img{height:150px;width:auto;display:block;margin:0 auto 4px}.pb-pay-qr small{color:#6b7280;font-size:.75rem}
.pb-pay-info{flex:1;min-width:0}
.pb-pay-label{font-size:.72rem;text-transform:uppercase;letter-spacing:.05em;color:#6b7280;font-weight:700;margin-bottom:4px}
.pb-pay-upi{display:flex;align-items:center;gap:8px;flex-wrap:wrap;font-size:1.02rem;font-weight:600;color:#0f1b3d;word-break:break-all}
.pb-pay-copy{border:1px solid #d5d9e4;background:#fff;border-radius:8px;font-size:.78rem;padding:3px 10px;color:#405189;font-weight:600}
.pb-pay-bank{white-space:pre-line;font-size:.88rem;color:#374151;line-height:1.55}
.pb-pay-tabs{display:flex;gap:4px;background:#eef1f8;border-radius:12px;padding:4px;margin-bottom:10px}
.pb-pay-tab{flex:1;border:0;background:transparent;border-radius:9px;padding:9px 6px;font-weight:600;font-size:.9rem;color:#5b6178;display:inline-flex;align-items:center;justify-content:center;gap:6px;white-space:nowrap}
.pb-pay-tab i{font-size:1.15rem}
.pb-pay-tab.active{background:#fff;color:#0f1b3d;box-shadow:0 2px 8px rgba(15,27,61,.1)}
.pb-pay-panes{display:block}
.pb-pay-pane{display:none}.pb-pay-pane.active{display:block}
.pb-pay-pane[data-pay-pane=qr].active{display:flex;flex-direction:column;align-items:center;text-align:center}
.pb-pay-hint{font-size:.82rem;color:#6b7280;margin:10px 0 0;line-height:1.45}
.pb-pay-upiapp{border-radius:12px;padding:.65rem 1rem}
.pb-wz-tabs{display:flex;gap:6px;margin-bottom:18px;border-bottom:1px solid #eef0f6}
.pb-wz-tab{flex:1;border:0;background:transparent;padding:10px 4px 12px;font-weight:600;font-size:.95rem;color:#8a90a6;border-bottom:3px solid transparent;margin-bottom:-1px;display:inline-flex;align-items:center;justify-content:center;gap:8px}
.pb-wz-tab span{width:24px;height:24px;border-radius:50%;background:#eef1f8;color:#5b6178;display:inline-flex;align-items:center;justify-content:center;font-size:.78rem}
.pb-wz-tab.active{color:#0f1b3d;border-bottom-color:#405189}.pb-wz-tab.active span{background:#405189;color:#fff}
.pb-wz-tab.done span{background:#16a34a;color:#fff}
.pb-wz-pane{display:none}.pb-wz-pane.active{display:block}
.pb-wz-next{margin-top:18px}
.pb-wz-nav{display:flex;gap:10px;margin-top:18px}
.pb-wz-pane .pb-pay-step>span{display:none}
.pb-wz-pane .pb-pay-step:first-child{margin-top:0}
@media(max-width:575px){.pb-pay-plans{gap:8px}.pb-pay-plan{padding:12px}.pb-pay-price{font-size:1.1rem}.pb-pay-note{font-size:.7rem}.pb-pay-box{flex-direction:column;align-items:stretch;padding:14px}.pb-pay-qr{align-self:center}}
</style>
<?php if ($payAsPage): ?>
<div class="pb-card pb-pay-page p-0" id="payBox" style="border-radius:20px">
        <div>
<?php else: ?>
<div class="modal fade" id="payModal" tabindex="-1" aria-labelledby="payModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content pb-pay-modal" style="border-radius:20px">
            <div class="modal-header border-0 pb-0">
                <div>
                    <h2 class="modal-title fs-5 fw-bold" id="payModalLabel">Activate your plan</h2>
                    <div class="small text-muted">Prices in <?= e($payCurrency) ?> · Step 1: pay · Step 2: submit the transaction ID</div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
<?php endif; ?>
            <form id="payment-form" method="post" novalidate>
                <input type="hidden" name="currency" value="<?= e($payCurrency) ?>">
                <div class="modal-body">
                    <div class="pb-pay-cols"><div class="pb-pay-col">
                    <?php if ($payAsPage): // Page: the three steps are tabs, one at a time. ?>
                    <div class="pb-wz-tabs" role="tablist" aria-label="Payment steps">
                        <button type="button" role="tab" class="pb-wz-tab active" data-wz-go="1" aria-selected="true"><span>1</span> Plan</button>
                        <button type="button" role="tab" class="pb-wz-tab" data-wz-go="2" aria-selected="false"><span>2</span> Pay</button>
                        <button type="button" role="tab" class="pb-wz-tab" data-wz-go="3" aria-selected="false"><span>3</span> Details</button>
                    </div>
                    <div class="pb-wz-pane active" data-wz="1" role="tabpanel">
                    <?php endif; ?>
                    <div class="pb-pay-step"><span>1</span> Choose your plan</div>
                    <select class="d-none" id="pay_plan" name="plan" required aria-label="Plan">
                        <option value="basic"<?= $payPlan === 'basic' ? ' selected' : '' ?> data-pay="<?= e($paypalFor('basic')) ?>" data-amount="<?= e(fmt_money($payPrices['basic'], $payCurrency)) ?>" data-raw="<?= (int) $payPrices['basic'] ?>">Basic – <?= e(fmt_money($payPrices['basic'], $payCurrency)) ?> / month</option>
                        <option value="pro"<?= $payPlan === 'pro' ? ' selected' : '' ?> data-pay="<?= e($paypalFor('pro')) ?>" data-amount="<?= e(fmt_money($payPrices['pro'], $payCurrency)) ?>" data-raw="<?= (int) $payPrices['pro'] ?>">Pro – <?= e(fmt_money($payPrices['pro'], $payCurrency)) ?> / year</option>
                    </select>
                    <div class="pb-pay-plans" role="radiogroup" aria-label="Plan">
                        <?php foreach (['basic' => ['Basic', 'month', 'Billed monthly'], 'pro' => ['Pro', 'year', 'Billed yearly · best value']] as $pk => $pv): ?>
                        <button type="button" class="pb-pay-plan<?= $payPlan === $pk ? ' active' : '' ?>" data-plan="<?= $pk ?>" role="radio" aria-checked="<?= $payPlan === $pk ? 'true' : 'false' ?>">
                            <span class="pb-pay-tick"><i class="las la-check"></i></span>
                            <span class="pb-pay-name"><?= $pv[0] ?></span>
                            <span class="pb-pay-price"><?= e(fmt_money($payPrices[$pk], $payCurrency)) ?><small> / <?= $pv[1] ?></small></span>
                            <span class="pb-pay-note"><?= $pv[2] ?></span>
                        </button>
                        <?php endforeach; ?>
                    </div>

                    <?php if ($payAsPage): ?>
                    <button type="button" class="btn btn-primary btn-lg w-100 fw-semibold pb-wz-next" data-wz-go="2">Continue to pay <span class="pb-wz-amt"><?= e(fmt_money($payPrices[$payPlan], $payCurrency)) ?></span> <i class="las la-arrow-right"></i></button>
                    </div>
                    <div class="pb-wz-pane" data-wz="2" role="tabpanel">
                    <?php endif; ?>
                    <?php if ($payOnline): ?>
                    <div class="mt-3">
                        <button type="button" class="btn btn-success btn-lg w-100 fw-semibold pb-pay-online" id="pbPayOnline"><i class="las la-bolt"></i> Pay online now · plan switches on instantly</button>
                        <div class="small text-muted text-center mt-1">UPI, cards, net banking and wallets · secured by Razorpay</div>
                        <div class="pb-pay-or"><span>or pay manually and send us the transaction ID</span></div>
                    </div>
                    <?php endif; ?>

                    <div class="pb-pay-step"><span>2</span> Pay <b class="pb-pay-amount" id="pbPayAmount"><?= e(fmt_money($payPrices[$payPlan], $payCurrency)) ?></b></div>
                    <?php if ($isIndia):
                        $payUpiId = trim((string) setting('upi_id'));
                        $payBankTxt = trim((string) setting('bank_details'));
                        $payUpiLink = function ($amt) use ($payUpiId) {
                            return 'upi://pay?' . http_build_query(['pa' => $payUpiId, 'pn' => (string) setting('site_name'), 'am' => $amt, 'cu' => 'INR', 'tn' => 'PrimeBzr plan'], '', '&', PHP_QUERY_RFC3986);
                        }; ?>
                    <div class="pb-pay-tabs" role="tablist" aria-label="How to pay">
                        <button type="button" role="tab" class="pb-pay-tab active" data-pay-tab="qr" aria-selected="true"><i class="las la-qrcode"></i> Scan QR</button>
                        <button type="button" role="tab" class="pb-pay-tab" data-pay-tab="upi" aria-selected="false"><i class="las la-mobile"></i> UPI ID</button>
                        <?php if ($payBankTxt !== ''): ?><button type="button" role="tab" class="pb-pay-tab" data-pay-tab="bank" aria-selected="false"><i class="las la-university"></i> Bank</button><?php endif; ?>
                    </div>
                    <div class="pb-pay-box pb-pay-panes">
                        <div class="pb-pay-pane active" data-pay-pane="qr" role="tabpanel">
                            <div class="pb-pay-qr"><img src="<?= e(main_url()) ?>/assets/images/qr.png" alt="UPI QR code" loading="lazy"></div>
                            <p class="pb-pay-hint">Open GPay, PhonePe, Paytm or any UPI app and scan this code.</p>
                        </div>
                        <div class="pb-pay-pane" data-pay-pane="upi" role="tabpanel">
                            <div class="pb-pay-label">UPI ID</div>
                            <div class="pb-pay-upi"><span class="font-monospace" id="pbUpiId"><?= e($payUpiId) ?></span>
                                <button type="button" class="pb-pay-copy" data-copy="pbUpiId"><i class="las la-copy"></i> Copy</button></div>
                            <a class="btn btn-success fw-semibold w-100 mt-3 pb-pay-upiapp" id="pbUpiApp" href="<?= e($payUpiLink($payPrices[$payPlan])) ?>"><i class="las la-wallet"></i> Pay with UPI app</a>
                            <p class="pb-pay-hint">Opens your UPI app with the amount filled in. Or copy the UPI ID and pay from any app.</p>
                        </div>
                        <?php if ($payBankTxt !== ''): ?>
                        <div class="pb-pay-pane" data-pay-pane="bank" role="tabpanel">
                            <div class="pb-pay-label d-flex align-items-center">Bank transfer (NEFT / IMPS)
                                <button type="button" class="pb-pay-copy ms-auto" data-copy="pbBankTxt"><i class="las la-copy"></i> Copy</button></div>
                            <div class="pb-pay-bank" id="pbBankTxt"><?= e($payBankTxt) ?></div>
                        </div>
                        <?php endif; ?>
                    </div>
                    <?php else: ?>
                    <div class="pb-pay-box">
                        <div class="pb-pay-info w-100">
                            <?php if ($paypal !== ''): ?>
                            <a id="pay_paypal" href="<?= e($paypalFor($payPlan)) ?>" target="_blank" rel="noopener" class="btn btn-lg w-100 text-white fw-semibold mb-3" style="background:#0070ba;border-radius:12px">
                                <i class="lab la-paypal"></i> Pay with PayPal or card</a>
                            <?php endif; ?>
                            <?php if ($intlBank !== ''): ?>
                            <div class="pb-pay-label">International bank transfer</div>
                            <div class="pb-pay-bank"><?= e($intlBank) ?></div>
                            <?php endif; ?>
                            <?php if ($paypal === '' && $intlBank === ''): ?>
                            <div class="pb-pay-label">Paying from outside India?</div>
                            <p class="mb-2 pb-pay-abroad" style="font-size:.92rem">Message us for a secure payment link in your currency. After paying, enter the transaction ID below.</p>
                            <div class="d-flex flex-wrap gap-2">
                                <?php if ($payWa !== ''): ?><a class="btn btn-success fw-semibold" target="_blank" rel="noopener" href="https://wa.me/<?= e($payWa) ?>?text=<?= rawurlencode('Hi, I want to pay for a PrimeBzr plan in ' . $payCurrency . '. Please send me a payment link.') ?>"><i class="lab la-whatsapp"></i> WhatsApp us</a><?php endif; ?>
                                <a class="btn btn-outline-primary fw-semibold" href="mailto:<?= e(setting('support_email')) ?>?subject=<?= rawurlencode('Payment link for a PrimeBzr plan (' . $payCurrency . ')') ?>"><i class="las la-envelope"></i> <?= $payAsPage ? 'Email us' : 'Email ' . e(setting('support_email')) ?></a>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                    <?php if ($payAsPage): ?>
                    <div class="pb-wz-nav">
                        <button type="button" class="btn btn-light btn-lg fw-semibold" data-wz-go="1"><i class="las la-arrow-left"></i> Back</button>
                        <button type="button" class="btn btn-primary btn-lg fw-semibold flex-grow-1" data-wz-go="3"><?= $payNoForeign ? 'Next: send details' : 'I have paid' ?> <i class="las la-arrow-right"></i></button>
                    </div>
                    </div>
                    <?php endif; ?>

                    </div><div class="pb-pay-col">
                    <?php if ($payAsPage): ?><div class="pb-wz-pane" data-wz="3" role="tabpanel"><?php endif; ?>
                    <div class="pb-pay-step"><span>3</span> Send us the details</div>
                    <div class="row g-3">
                        <div class="<?= $payAsPage ? 'col-12' : 'col-md-6' ?>"><label for="pay_email" class="form-label">Account email</label>
                            <input type="email" class="form-control form-control-lg" id="pay_email" name="email" placeholder="you@company.com" required value="<?= e($payEmail !== '' ? $payEmail : $payPrefill) ?>"<?= $payEmail !== '' ? ' readonly' : '' ?>></div>
                        <div class="<?= $payAsPage ? 'col-12' : 'col-md-6' ?>"><label for="payment_id" class="form-label"><?= $isIndia ? 'UPI reference / transaction ID' : ($payNoForeign ? 'Payment / transaction ID' : 'PayPal or bank transaction ID') ?></label>
                            <input type="text" class="form-control form-control-lg" id="payment_id" name="payment_id" required minlength="5" maxlength="100" placeholder="<?= $isIndia ? 'e.g. 434512345678' : 'e.g. 8AB12345CD678901E' ?>"></div>
                    </div>
                    <?php if ($payAsPage): ?>
                    <div class="pb-pay-submit">
                        <div class="pb-wz-nav">
                            <button type="button" class="btn btn-light btn-lg fw-semibold" data-wz-go="2"><i class="las la-arrow-left"></i> Back</button>
                            <button type="submit" id="submit-payment" class="btn btn-primary btn-lg fw-semibold flex-grow-1">Submit payment</button>
                        </div>
                        <div class="small text-muted text-center mt-2"><i class="las la-lock"></i> We switch on your plan once we confirm the payment, usually within a few hours. No auto-renewal.</div>
                    </div>
                    </div>
                    <?php endif; ?>
                    </div></div>
                </div>
                <?php if (!$payAsPage): ?>
                <div class="modal-footer border-0 d-block">
                    <button type="submit" id="submit-payment" class="btn btn-primary btn-lg w-100 fw-semibold">Submit payment</button>
                    <div class="small text-muted text-center mt-2"><i class="las la-lock"></i> We switch on your plan as soon as we confirm the payment, usually within a few hours. No auto-renewal.</div>
                </div>
                <?php endif; ?>
            </form>
        </div>
<?php if (!$payAsPage): ?>
    </div>
<?php endif; ?>
</div>
<script>
// SweetAlert is loaded only when the payment window opens (the pricing page stays light).
function pbSwalLoad() {
    var s = document.querySelector('script[data-pb-swal]');
    if (!s && !window.Swal) {
        s = document.createElement('script');
        s.src = 'https://cdn.jsdelivr.net/npm/sweetalert2@11';
        s.setAttribute('data-pb-swal', '1');
        s.onload = function () { s.setAttribute('data-done', '1'); };
        document.head.appendChild(s);
    }
    return s;
}
function pbSwal(o) {
    if (window.Swal) { return Swal.fire(o); }
    var s = pbSwalLoad();
    return new Promise(function (done) {
        var fallback = function () {
            var msg = (o.title ? o.title + '\n' : '') + (o.text || '');
            if (o.showCancelButton) { done({ isConfirmed: window.confirm(msg + '\n\n' + (o.confirmButtonText || 'OK') + '?') }); } else { window.alert(msg); done({ isConfirmed: true }); }
        };
        if (s.getAttribute('data-done')) { return window.Swal ? done(Swal.fire(o)) : fallback(); }
        s.addEventListener('load', function () { done(Swal.fire(o)); });
        s.addEventListener('error', fallback);
    });
}
document.addEventListener('DOMContentLoaded', function () {
    var modal = document.getElementById('payModal'), form = document.getElementById('payment-form');
    var asPage = !modal && !!document.getElementById('payBox');
    var closeBox = function () { if (modal) { bootstrap.Modal.getOrCreateInstance(modal).hide(); } };
    if (modal) { modal.addEventListener('show.bs.modal', pbSwalLoad); } else { pbSwalLoad(); }
    var planSel = document.getElementById('pay_plan'), paypal = document.getElementById('pay_paypal');
    var tiles = document.querySelectorAll('.pb-pay-plan'), amount = document.getElementById('pbPayAmount');
    function syncPaypal() {
        var opt = planSel.options[planSel.selectedIndex];
        if (paypal) { paypal.href = opt.getAttribute('data-pay'); }
        if (amount) { amount.textContent = opt.getAttribute('data-amount'); }
        var upiApp = document.getElementById('pbUpiApp');
        Array.prototype.forEach.call(document.querySelectorAll('.pb-wz-amt'), function (x) { x.textContent = opt.getAttribute('data-amount'); });
        if (upiApp) { upiApp.href = upiApp.href.replace(/([?&]am=)[^&]*/, '$1' + opt.getAttribute('data-raw')); }
        Array.prototype.forEach.call(tiles, function (t) { var on = t.getAttribute('data-plan') === planSel.value; t.classList.toggle('active', on); t.setAttribute('aria-checked', on ? 'true' : 'false'); });
    }
    planSel.addEventListener('change', syncPaypal);
    // Page: the three steps are tabs (Plan / Pay / Details).
    function wzGo(n) {
        Array.prototype.forEach.call(document.querySelectorAll('.pb-wz-tab'), function (t) { var on = t.getAttribute('data-wz-go') === n; t.classList.toggle('active', on); t.classList.toggle('done', +t.getAttribute('data-wz-go') < +n); t.setAttribute('aria-selected', on ? 'true' : 'false'); });
        Array.prototype.forEach.call(document.querySelectorAll('.pb-wz-pane'), function (p) { p.classList.toggle('active', p.getAttribute('data-wz') === n); });
        var box = document.getElementById('payBox');
        if (box && box.getBoundingClientRect().top < 0) { box.scrollIntoView({ behavior: 'smooth' }); }
        if (n === '3') { var em = document.getElementById('pay_email'); var f = em && !em.readOnly && em.value === '' ? em : document.getElementById('payment_id'); if (f) { setTimeout(function () { f.focus(); }, 50); } }
    }
    Array.prototype.forEach.call(document.querySelectorAll('[data-wz-go]'), function (b) { b.addEventListener('click', function () { wzGo(b.getAttribute('data-wz-go')); }); });
    // Pay tabs: phones start on "UPI ID" (one tap opens the UPI app), computers on "Scan QR".
    var payTabs = document.querySelectorAll('.pb-pay-tab');
    function payTab(name) {
        Array.prototype.forEach.call(payTabs, function (t) { var on = t.getAttribute('data-pay-tab') === name; t.classList.toggle('active', on); t.setAttribute('aria-selected', on ? 'true' : 'false'); });
        Array.prototype.forEach.call(document.querySelectorAll('.pb-pay-pane'), function (p) { p.classList.toggle('active', p.getAttribute('data-pay-pane') === name); });
    }
    Array.prototype.forEach.call(payTabs, function (t) { t.addEventListener('click', function () { payTab(t.getAttribute('data-pay-tab')); }); });
    if (payTabs.length && window.matchMedia('(max-width: 767px)').matches) { payTab('upi'); }
    Array.prototype.forEach.call(tiles, function (t) {
        t.addEventListener('click', function () { planSel.value = t.getAttribute('data-plan'); planSel.dispatchEvent(new Event('change')); });
    });
    Array.prototype.forEach.call(document.querySelectorAll('.pb-pay-copy'), function (b) {
        b.addEventListener('click', function () {
            var txt = document.getElementById(b.getAttribute('data-copy')).textContent.trim();
            var ok = function () { b.innerHTML = '<i class="las la-check"></i> Copied'; setTimeout(function () { b.innerHTML = '<i class="las la-copy"></i> Copy'; }, 2000); };
            if (navigator.clipboard) { navigator.clipboard.writeText(txt).then(ok, ok); } else { ok(); }
        });
    });
    var online = document.getElementById('pbPayOnline');
    if (online) {
        var post = function (data) {
            var fd = new FormData(); Object.keys(data).forEach(function (k) { fd.append(k, data[k]); });
            return fetch(<?= json_encode(main_url() . '/dashboard/function/razorpay.php') ?>, { method: 'POST', body: fd, credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' } }).then(function (r) { return r.json(); });
        };
        var loadRzp = function () {
            return new Promise(function (ok, bad) {
                if (window.Razorpay) { ok(); return; }
                var s = document.createElement('script'); s.src = 'https://checkout.razorpay.com/v1/checkout.js'; s.onload = ok; s.onerror = bad; document.head.appendChild(s);
            });
        };
        online.addEventListener('click', function () {
            online.disabled = true;
            post({ action: 'order', plan: planSel.value }).then(function (o) {
                if (o.status !== 'ok') { throw new Error(o.message || 'Could not start the payment.'); }
                return loadRzp().then(function () {
                    var rzp = new window.Razorpay({ key: o.key, order_id: o.order_id, amount: o.amount, currency: o.currency, name: o.name, description: o.description, prefill: o.prefill,
                        theme: { color: '#405189' },
                        modal: { ondismiss: function () { online.disabled = false; } },
                        handler: function (res) {
                            post({ action: 'verify', razorpay_order_id: res.razorpay_order_id, razorpay_payment_id: res.razorpay_payment_id, razorpay_signature: res.razorpay_signature })
                                .then(function (v) {
                                    online.disabled = false;
                                    closeBox();
                                    pbSwal({ icon: v.status === 'ok' ? 'success' : 'error', title: v.status === 'ok' ? 'Thank you!' : 'Please check', text: v.message })
                                        .then(function () { if (v.status === 'ok') { location.reload(); } });
                                });
                        } });
                    rzp.on('payment.failed', function (r) { online.disabled = false; pbSwal({ icon: 'error', title: 'Payment failed', text: (r.error && r.error.description) || 'Please try again.' }); });
                    rzp.open();
                });
            }).catch(function (e) { online.disabled = false; pbSwal({ icon: 'error', title: 'Please check', text: e.message || 'Could not load the payment window. Check your internet and try again.' }); });
        });
    }
    if (modal) {
        modal.addEventListener('show.bs.modal', function (ev) {
            var p = ev.relatedTarget && ev.relatedTarget.getAttribute('data-plan');
            if (p) { planSel.value = p; syncPaypal(); }
        });
    }
    // The /pay page: opened from the pricing button (go=1) with online payment on, the payment window opens by itself.
    if (asPage && online && /[?&]go=1/.test(location.search)) { online.click(); }
    if (modal && /[?&]plan=(basic|pro)/.test(location.search)) {
        planSel.value = location.search.match(/[?&]plan=(basic|pro)/)[1]; syncPaypal();
        bootstrap.Modal.getOrCreateInstance(modal).show();
    }
    form.addEventListener('submit', function (e) {
        e.preventDefault();
        if (form.reportValidity && !form.reportValidity()) { return; }
        var btn = document.getElementById('submit-payment');
        btn.disabled = true;
        var token = document.querySelector('meta[name="csrf-token"]');
        var data = new FormData(form);
        if (token && !data.get('csrf_token')) { data.append('csrf_token', token.content); }
        fetch(<?= json_encode(main_url() . '/dashboard/function/paymentFunction.php') ?>, { method: 'POST', body: data, credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then(function (r) { return r.json(); })
            .then(function (r) {
                btn.disabled = false;
                if (r.status !== 'success') { pbSwal({ icon: 'error', title: 'Please check', text: r.message }); return; }
                form.querySelector('[name="payment_id"]').value = '';
                closeBox();
                if (r.whatsapp) {
                    // Opened from a click so phones never block it.
                    pbSwal({ icon: 'success', title: 'Payment submitted', text: r.message + ' For the fastest activation, send the details to us on WhatsApp.',
                        showCancelButton: true, confirmButtonText: 'Send on WhatsApp', cancelButtonText: 'Done', confirmButtonColor: '#25d366' })
                        .then(function (x) { if (x.isConfirmed) { window.open(r.whatsapp, '_blank', 'noopener'); } });
                } else {
                    pbSwal({ icon: 'success', title: 'Payment submitted', text: r.message });
                }
            })
            .catch(function () { btn.disabled = false; pbSwal({ icon: 'error', title: 'Error', text: 'Something went wrong. Please try again.' }); });
    });
});
</script>
