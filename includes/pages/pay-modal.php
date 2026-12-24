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
$paypal = (string) setting('paypal_link');
$intlBank = trim((string) setting('intl_bank_details'));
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
<?php if ($payAsPage): ?>
<div class="pb-card pb-pay-page p-0" id="payBox" style="border-radius:20px">
        <div>
            <div class="modal-header border-0 pb-0 px-3 px-md-4 pt-4">
                <div>
                    <h2 class="modal-title fs-5 fw-bold" id="payModalLabel">Activate your plan</h2>
                    <div class="small text-muted">Prices in <?= e($payCurrency) ?> · Step 1: pay · Step 2: submit the transaction ID</div>
                </div>
            </div>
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
                    <div class="row g-3">
                        <div class="col-md-6"><label for="pay_email" class="form-label">Account email</label>
                            <input type="email" class="form-control" id="pay_email" name="email" placeholder="you@company.com" required value="<?= e($payEmail !== '' ? $payEmail : $payPrefill) ?>"<?= $payEmail !== '' ? ' readonly' : '' ?>></div>
                        <div class="col-md-6"><label for="pay_plan" class="form-label">Plan</label>
                            <select class="form-select" id="pay_plan" name="plan" required>
                                <option value="basic"<?= $payPlan === 'basic' ? ' selected' : '' ?> data-pay="<?= e($paypalFor('basic')) ?>">Basic – <?= e(fmt_money($payPrices['basic'], $payCurrency)) ?> / month</option>
                                <option value="pro"<?= $payPlan === 'pro' ? ' selected' : '' ?> data-pay="<?= e($paypalFor('pro')) ?>">Pro – <?= e(fmt_money($payPrices['pro'], $payCurrency)) ?> / year</option>
                            </select></div>

                        <?php if ($payOnline): ?>
                        <div class="col-12">
                            <button type="button" class="btn btn-success btn-lg w-100 fw-semibold pb-pay-online" id="pbPayOnline"><i class="las la-bolt"></i> Pay online now · plan switches on instantly</button>
                            <div class="small text-muted text-center mt-1">UPI, cards, net banking and wallets · secured by Razorpay</div>
                            <div class="pb-pay-or"><span>or pay manually and send us the transaction ID</span></div>
                        </div>
                        <?php endif; ?>
                        <?php if ($isIndia): ?>
                        <div class="col-md-4 text-center"><img src="<?= e(main_url()) ?>/assets/images/qr.png" alt="UPI QR code" style="height:150px" class="img-fluid mb-2" loading="lazy"><div class="small text-muted">Scan with any UPI app</div></div>
                        <div class="col-md-8 small">
                            <div class="mb-2"><b>UPI ID:</b> <span class="font-monospace"><?= e(setting('upi_id')) ?></span></div>
                            <div style="white-space:pre-line"><?= e(setting('bank_details')) ?></div>
                        </div>
                        <?php else: ?>
                        <div class="col-12">
                            <?php if ($paypal !== ''): ?>
                            <a id="pay_paypal" href="<?= e($paypalFor($payPlan)) ?>" target="_blank" rel="noopener" class="btn btn-lg w-100 text-white fw-semibold mb-3" style="background:#0070ba;border-radius:12px">
                                <i class="lab la-paypal"></i> Pay with PayPal or card</a>
                            <?php endif; ?>
                            <?php if ($intlBank !== ''): ?>
                            <div class="small p-3 rounded-3" style="background:#f5f7fb"><b>International bank transfer</b><div style="white-space:pre-line" class="mt-1"><?= e($intlBank) ?></div></div>
                            <?php endif; ?>
                            <?php if ($paypal === '' && $intlBank === ''): ?>
                            <div class="alert alert-info small mb-0">Email <a href="mailto:<?= e(setting('support_email')) ?>"><?= e(setting('support_email')) ?></a> and we will send you a secure payment link in your currency.</div>
                            <?php endif; ?>
                        </div>
                        <?php endif; ?>
                        <div class="col-12"><label for="payment_id" class="form-label"><?= $isIndia ? 'UPI reference / transaction ID' : 'PayPal or bank transaction ID' ?></label>
                            <input type="text" class="form-control" id="payment_id" name="payment_id" required minlength="5" maxlength="100" placeholder="<?= $isIndia ? 'e.g. 434512345678' : 'e.g. 8AB12345CD678901E' ?>"></div>
                        <div class="col-12 small text-muted"><i class="las la-lock"></i> We activate your plan as soon as we confirm the payment, usually within a few hours. No auto-renewal.</div>
                    </div>
                </div>
                <div class="modal-footer border-0<?= $payAsPage ? ' px-3 px-md-4 pb-4' : '' ?>"><button type="submit" id="submit-payment" class="btn btn-primary btn-lg px-4">Submit payment</button></div>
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
    function syncPaypal() { if (paypal) { paypal.href = planSel.options[planSel.selectedIndex].getAttribute('data-pay'); } }
    planSel.addEventListener('change', syncPaypal);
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
