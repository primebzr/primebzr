<?php
/* Contact page: email / phone / WhatsApp and a message form (saved for the Super Admin and emailed). */
require_once __DIR__ . '/dashboard/db.php';
require_once PB_ROOT . '/includes/site-ui.php';

$site = (string) setting('site_name');
$topics = ['general' => 'General question', 'pricing' => 'Plans & pricing', 'setup' => 'Help setting up', 'partnership' => 'Partnership', 'other' => 'Something else'];
$errors = [];
$old = ['name' => '', 'email' => '', 'company' => '', 'phone' => '', 'topic' => 'general', 'message' => ''];

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    foreach (['name' => 120, 'email' => 190, 'company' => 190, 'phone' => 40, 'topic' => 40] as $k => $max) {
        $old[$k] = clean_text(input($_POST, $k, $max));
    }
    $old['message'] = trim(str_replace("\r\n", "\n", (string) ($_POST['message'] ?? '')));
    $old['message'] = mb_substr(preg_replace('/[^\P{C}\n]/u', '', $old['message']), 0, 3000);
    $old['email'] = strtolower($old['email']);
    if (!isset($topics[$old['topic']])) {
        $old['topic'] = 'general';
    }
    // Bots fill the hidden field or submit within a moment of loading the page.
    $isBot = (string) ($_POST['website'] ?? '') !== '' || (time() - (int) ($_POST['t'] ?? 0)) < 3;
    if (mb_strlen($old['name']) < 2) {
        $errors['name'] = 'Please enter your name.';
    }
    if ($old['phone'] !== '' && !preg_match('/^\+?[0-9 ()-]{7,20}$/', $old['phone'])) {
        $errors['phone'] = 'Use digits only, with the country code if outside India (e.g. +91 98765 43210).';
    }
    if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Please enter a valid email address.';
    }
    if (mb_strlen($old['message']) < 10) {
        $errors['message'] = 'Please write a little more (at least 10 characters).';
    }
    if (!$errors && !$isBot && rate_limited('contact-form', 5, 3600)) {
        $errors['form'] = 'You have sent several messages already. Please try again in an hour or email us directly.';
    }
    if (!$errors) {
        $isSpam = false;
        if (!$isBot) {
            $now = time();
            $ip = client_ip();
            // sales spam (SEO / marketing offers...): kept as "spam" for the Super Admin to look at, nobody is mailed.
            // The sender sees the same thank-you, so they do not try again in another way.
            $isSpam = spam_score($old['name'], $old['email'] . ' ' . $old['company'], $old['message']) >= 3;
            $status = $isSpam ? 'spam' : 'new';
            $stmt = $conn->prepare('INSERT INTO website_enquiries (name, email, company, phone, topic, message, ip, status, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
            $stmt->bind_param('ssssssssi', $old['name'], $old['email'], $old['company'], $old['phone'], $old['topic'], $old['message'], $ip, $status, $now);
            $stmt->execute();
            $stmt->close();
        }
        if (!$isBot && !$isSpam) {
            $rows = '';
            foreach (['Name' => $old['name'], 'Email' => $old['email'], 'Company' => $old['company'], 'Phone' => $old['phone'], 'Topic' => $topics[$old['topic']]] as $k => $v) {
                $rows .= '<tr><td style="padding:4px 12px 4px 0;color:#667085">' . e($k) . '</td><td style="padding:4px 0"><b>' . e($v !== '' ? $v : '-') . '</b></td></tr>';
            }
            @pb_staff_mail('New website enquiry: ' . $topics[$old['topic']] . ' – ' . $old['name'],
                '<p>A new message was sent from the contact page of ' . e($site) . '.</p><table>' . $rows . '</table><p style="white-space:pre-wrap;background:#f4f7ff;padding:12px;border-radius:8px">' . e($old['message']) . '</p>'
                . '<p>Reply to: <a href="mailto:' . e($old['email']) . '">' . e($old['email']) . '</a></p>');
        }
        $_SESSION['contact_sent'] = $old['name'];
        safe_redirect(main_url() . '/contact#form');
    }
}
$sent = $_SESSION['contact_sent'] ?? '';
unset($_SESSION['contact_sent']);

$email = (string) setting('support_email');
$phone = (string) setting('support_phone');
$wa = preg_replace('/\D/', '', (string) setting('whatsapp_number'));
$hours = (string) setting('business_hours', '');
$addr = (string) setting('business_address', '');
$page_name = 'Contact';
$page_title = 'Contact ' . $site . ' – Questions, Demos & Help Setting Up';
$page_description = 'Talk to the ' . $site . ' team about plans, pricing, setting up your first survey project or a partnership. Email, phone, WhatsApp or the contact form.';
$crumbs = [['Contact', main_url() . '/contact']];
$page_jsonld = [site_breadcrumb_ld($crumbs), [
    '@context' => 'https://schema.org', '@type' => 'ContactPage', 'name' => $page_title, 'url' => main_url() . '/contact',
    'mainEntity' => ['@type' => 'Organization', 'name' => $site, 'url' => main_url(), 'contactPoint' => [array_filter([
        '@type' => 'ContactPoint', 'contactType' => 'customer support', 'email' => $email, 'telephone' => $phone, 'availableLanguage' => ['English', 'Hindi'],
    ])]] + ($addr !== '' ? ['address' => ['@type' => 'PostalAddress', 'streetAddress' => $addr]] : []),
]];
include __DIR__ . '/header.php';
$fieldErr = function ($k) use ($errors) {
    return '<div class="pb-ferr" id="err_' . e($k) . '" aria-live="polite">' . (isset($errors[$k]) ? '<i class="las la-exclamation-circle"></i> ' . e($errors[$k]) : '') . '</div>';
};
?>
<main id="main" class="site-main">
    <?php site_hero('Contact', 'Let\'s talk about <span class="pb-grad-text">your survey projects</span>', 'Questions about plans, help with your first project or an idea for a partnership – write to us and a real person replies.', $crumbs, false); ?>

    <section class="pb-section pt-4" id="form">
        <div class="container">
            <div class="row g-4 g-lg-5">
                <div class="col-lg-5">
                    <h2 class="h4 fw-bold mb-3">Reach us directly</h2>
                    <?php if ($email !== ''): ?><a class="pb-contact-card" href="mailto:<?= e($email) ?>"><i class="las la-envelope"></i><div><b>Email</b><small><?= e($email) ?></small></div></a><?php endif; ?>
                    <?php if ($phone !== ''): ?><a class="pb-contact-card" href="tel:<?= e(preg_replace('/[^0-9+]/', '', $phone)) ?>"><i class="las la-phone"></i><div><b>Phone</b><small><?= e($phone) ?></small></div></a><?php endif; ?>
                    <?php if ($wa !== ''): ?><a class="pb-contact-card" href="https://wa.me/<?= e($wa) ?>?text=<?= rawurlencode('Hi, I have a question about ' . $site . '.') ?>" target="_blank" rel="noopener"><i class="lab la-whatsapp"></i><div><b>WhatsApp</b><small>Chat with us</small></div></a><?php endif; ?>
                    <?php if ($hours !== ''): ?><div class="pb-contact-card"><i class="las la-clock"></i><div><b>Working hours</b><small><?= e($hours) ?></small></div></div><?php endif; ?>
                    <?php if ($addr !== ''): ?><div class="pb-contact-card"><i class="las la-map-marker"></i><div><b>Office</b><small><?= nl2br(e($addr)) ?></small></div></div><?php endif; ?>
                    <div class="pb-card mt-4 h-auto">
                        <h3 class="h6 fw-bold mb-2"><i class="las la-user-check"></i> Already a customer?</h3>
                        <p class="small mb-2">Open <b>Help &amp; Support</b> in your dashboard. Your question arrives with your account details and you can follow the reply there.</p>
                        <a href="<?= e(main_url()) ?>/dashboard/support" class="small fw-semibold">Go to Help &amp; Support <i class="las la-long-arrow-alt-right"></i></a>
                    </div>
                    <p class="small text-muted mt-3 mb-0">Looking for quick answers? See the <a href="<?= e(main_url()) ?>/faq">FAQ</a> or the <a href="<?= e(main_url()) ?>/glossary">glossary</a>.</p>
                </div>
                <div class="col-lg-7">
                    <div class="pb-card">
                        <?php if ($sent !== ''): ?>
                            <div class="text-center py-4">
                                <div class="pb-icon mx-auto"><i class="las la-check"></i></div>
                                <h2 class="h4 fw-bold">Thank you, <?= e($sent) ?>!</h2>
                                <p class="mb-3">Your message has reached our team. We reply by email, usually within one working day.</p>
                                <a href="<?= e(main_url()) ?>/features" class="button pb-btn-ghost"><span>Explore the features meanwhile</span></a>
                            </div>
                        <?php else: ?>
                            <h2 class="h4 fw-bold mb-1">Send us a message</h2>
                            <p class="text-muted small mb-4">We reply by email, usually within one working day.</p>
                            <?php if (isset($errors['form'])): ?><div class="pb-form-alert"><i class="las la-exclamation-triangle"></i><div><?= e($errors['form']) ?></div></div><?php endif; ?>
                            <?php $fieldErrs = array_diff_key($errors, ['form' => 1]); ?>
                            <div class="pb-form-alert<?= $fieldErrs ? '' : ' d-none' ?>" id="formErrors" role="alert" tabindex="-1"><i class="las la-exclamation-circle"></i><div><b>Please check <span data-n><?= count($fieldErrs) ?></span> <span data-w><?= count($fieldErrs) === 1 ? 'field' : 'fields' ?></span> below.</b><ul class="mb-0"><?php foreach ($fieldErrs as $fe): ?><li><?= e($fe) ?></li><?php endforeach; ?></ul></div></div>
                            <form method="post" action="<?= e(main_url()) ?>/contact#form" class="pb-form row g-3" id="contactForm" novalidate>
                                <input type="hidden" name="t" value="<?= time() ?>">
                                <div class="pb-hp" aria-hidden="true"><label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
                                <div class="col-md-6 pb-field"><label class="form-label" for="c_name">Your name <span class="pb-req">*</span></label><input id="c_name" name="name" class="form-control<?= isset($errors['name']) ? ' is-invalid' : '' ?>" value="<?= e($old['name']) ?>" maxlength="120" required minlength="2" autocomplete="name" placeholder="e.g. Priya Sharma" aria-describedby="err_name"><?= $fieldErr('name') ?></div>
                                <div class="col-md-6 pb-field"><label class="form-label" for="c_email">Work email <span class="pb-req">*</span></label><input id="c_email" type="email" name="email" class="form-control<?= isset($errors['email']) ? ' is-invalid' : '' ?>" value="<?= e($old['email']) ?>" maxlength="190" required autocomplete="email" inputmode="email" placeholder="you@company.com" aria-describedby="err_email"><?= $fieldErr('email') ?></div>
                                <div class="col-md-6 pb-field"><label class="form-label" for="c_company">Company <span class="pb-opt">optional</span></label><input id="c_company" name="company" class="form-control" value="<?= e($old['company']) ?>" maxlength="190" autocomplete="organization" placeholder="Your company"></div>
                                <div class="col-md-6 pb-field"><label class="form-label" for="c_phone">Phone / WhatsApp <span class="pb-opt">optional</span></label><input id="c_phone" type="tel" name="phone" class="form-control<?= isset($errors['phone']) ? ' is-invalid' : '' ?>" value="<?= e($old['phone']) ?>" maxlength="40" autocomplete="tel" inputmode="tel" placeholder="+91 98765 43210" aria-describedby="err_phone"><?= $fieldErr('phone') ?></div>
                                <div class="col-12 pb-field"><label class="form-label" for="c_topic">What is it about?</label><select id="c_topic" name="topic" class="form-select">
                                    <?php foreach ($topics as $k => $v): ?><option value="<?= e($k) ?>"<?= $old['topic'] === $k ? ' selected' : '' ?>><?= e($v) ?></option><?php endforeach; ?>
                                </select></div>
                                <div class="col-12 pb-field"><label class="form-label d-flex justify-content-between" for="c_msg"><span>Message <span class="pb-req">*</span></span><span class="pb-count" id="msgCount">0 / 3000</span></label><textarea id="c_msg" name="message" rows="5" class="form-control<?= isset($errors['message']) ? ' is-invalid' : '' ?>" maxlength="3000" required minlength="10" placeholder="Tell us about your projects, vendors or question" aria-describedby="err_message"><?= e_textarea($old['message']) ?></textarea><?= $fieldErr('message') ?></div>
                                <div class="col-12 d-flex flex-wrap align-items-center gap-3">
                                    <button type="submit" class="button fullfield pb-btn-glow border-0" id="contactSend"><i class="las la-paper-plane"></i> <span>Send message</span></button>
                                    <span class="small text-muted">We use your details only to reply. See our <a href="<?= e(main_url()) ?>/privacy-policy">privacy policy</a>.</span>
                                </div>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </section>
</main>
<script>
(function () {
    var f = document.getElementById('contactForm');
    if (!f) { return; }
    var box = document.getElementById('formErrors'), btn = document.getElementById('contactSend');
    var msg = f.querySelector('#c_msg'), cnt = document.getElementById('msgCount');
    var rules = {
        name: function (v) { return v.trim().length >= 2 ? '' : 'Please enter your name.'; },
        email: function (v) { v = v.trim(); return !v ? 'Please enter your email address.' : (/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(v) ? '' : 'This email does not look right. Example: you@company.com'); },
        phone: function (v) { v = v.trim(); return !v || /^\+?[0-9 ()-]{7,20}$/.test(v) ? '' : 'Use digits only, with the country code if outside India (e.g. +91 98765 43210).'; },
        message: function (v) { var n = v.trim().length; return n >= 10 ? '' : (n ? 'Please write a little more (' + (10 - n) + ' more characters).' : 'Please write your message.'); }
    };
    function show(name, text) {
        var el = f.elements[name], err = document.getElementById('err_' + name);
        if (!el || !err) { return; }
        el.classList.toggle('is-invalid', !!text);
        el.classList.toggle('is-valid', !text && el.value.trim() !== '');
        el.setAttribute('aria-invalid', text ? 'true' : 'false');
        err.innerHTML = text ? '<i class="las la-exclamation-circle"></i> ' + text : '';
    }
    function check(name) { var m = rules[name](f.elements[name].value); show(name, m); return m; }
    Object.keys(rules).forEach(function (name) {
        var el = f.elements[name];
        el.addEventListener('blur', function () { if (el.value.trim() !== '' || el.classList.contains('is-invalid')) { check(name); } });
        el.addEventListener('input', function () { if (el.classList.contains('is-invalid') || el.classList.contains('is-valid')) { check(name); } });
    });
    function count() { var n = msg.value.length; cnt.textContent = n + ' / 3000'; cnt.classList.toggle('warn', n > 2700); }
    msg.addEventListener('input', count); count();
    f.addEventListener('submit', function (e) {
        var bad = [];
        Object.keys(rules).forEach(function (name) { var m = check(name); if (m) { bad.push([name, m]); } });
        if (bad.length) {
            e.preventDefault();
            box.querySelector('[data-n]').textContent = bad.length;
            box.querySelector('[data-w]').textContent = bad.length === 1 ? 'field' : 'fields';
            box.querySelector('ul').innerHTML = bad.map(function (b) { return '<li><a href="#c_' + (b[0] === 'message' ? 'msg' : b[0]) + '">' + b[1] + '</a></li>'; }).join('');
            box.classList.remove('d-none');
            box.classList.remove('pb-shake'); void box.offsetWidth; box.classList.add('pb-shake');
            var first = f.elements[bad[0][0]];
            first.focus({ preventScroll: true });
            first.scrollIntoView({ behavior: 'smooth', block: 'center' });
            return;
        }
        box.classList.add('d-none');
        btn.disabled = true;
        btn.classList.add('is-sending');
        btn.querySelector('span').textContent = 'Sending…';
    });
    box.addEventListener('click', function (e) {
        var a = e.target.closest('a[href^="#c_"]');
        if (!a) { return; }
        e.preventDefault();
        var t = document.querySelector(a.getAttribute('href'));
        t.focus({ preventScroll: true }); t.scrollIntoView({ behavior: 'smooth', block: 'center' });
    });
    <?php if ($errors): ?>setTimeout(function () { var b = document.getElementById('formErrors'); if (b && !b.classList.contains('d-none')) { b.scrollIntoView({ block: 'center' }); } var i = f.querySelector('.is-invalid'); if (i) { i.focus({ preventScroll: true }); } }, 200);<?php endif; ?>
})();
</script>
<?php include __DIR__ . '/footer.php'; ?>
