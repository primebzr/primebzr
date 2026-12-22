<?php
/* Refund Policy of the PrimeBzr plans (a software subscription: nothing physical is shipped). */
require_once __DIR__ . '/dashboard/db.php';
$site = e(setting('site_name'));
$mail = e(setting('support_email'));
$trial = (int) setting('trial_days');
$wa = preg_replace('/\D/', '', (string) setting('whatsapp_number'));
$legalSlug = 'return-policy';
$legalTitle = 'Refund Policy';
$legalLead = 'How refunds work for ' . setting('site_name') . ' plans: try everything free first, and get your money back when something went wrong on our side.';
$legalUpdated = '2026-12-22';
$legalSections = [
    ['try', 'Try before you pay', '<p>' . ($trial > 0 ? 'Every new account gets a free ' . $trial . '-day Pro trial with every feature, and ' : 'Every account ') . 'can keep using the Free plan for as long as it likes. Please use this to check that ' . $site . ' fits your work before you buy a paid plan.</p>'],
    ['when', 'When you get a refund', '<p>Write to us within <b>7 days</b> of your payment and we refund the full amount when:</p><ul><li>you paid twice for the same plan, or paid more than the price shown;</li><li>you paid, but we could not switch your plan on;</li><li>a fault on our side stopped you from using the paid features and we could not fix it within a reasonable time.</li></ul>'],
    ['not', 'When we do not refund', '<ul><li>You changed your mind after the plan was switched on and used.</li><li>You bought a longer plan than needed (for example a year of Pro) and stopped using it part-way.</li><li>The account was closed for breaking our <a href="' . e(main_url()) . '/terms-and-conditions">Terms &amp; Conditions</a>.</li><li>Problems caused by the survey platform, the vendors or the links you entered.</li></ul><p>Plans never renew automatically, so you are never charged again without choosing to pay.</p>'],
    ['how', 'How to ask', "<ol><li>Email <a href=\"mailto:{$mail}\">{$mail}</a> from your account email" . ($wa !== '' ? ' or message us on <a href="https://wa.me/' . e($wa) . '" target="_blank" rel="noopener">WhatsApp</a>' : '') . '.</li><li>Include the transaction / UTR ID and a short note of what went wrong (a screenshot helps).</li><li>We check the payment and reply to tell you whether the refund is approved.</li></ol>'],
    ['time', 'How long it takes', '<p>Approved refunds are sent within <b>5–7 working days</b> to the same UPI ID, bank account or payment method you paid from. Your bank may take a few more days to show it.</p>'],
    ['after', 'What happens to your account', '<p>After a refund the account moves to the Free plan. Your projects, vendors and leads stay; only the paid limits are removed.</p>'],
    ['contact', 'Contact', "<p>Refund questions: <a href=\"mailto:{$mail}\">{$mail}</a>" . (setting('support_phone') ? ' or ' . e(setting('support_phone')) : '') . '.</p>'],
];
require PB_ROOT . '/includes/pages/legal.php';
