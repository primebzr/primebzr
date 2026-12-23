<?php
/* Terms & Conditions of the PrimeBzr service. Written to match how plans, trials and payments really work. */
require_once __DIR__ . '/dashboard/db.php';
$site = e(setting('site_name'));
$mail = e(setting('support_email'));
$trial = (int) setting('trial_days');
$legalSlug = 'terms-and-conditions';
$legalTitle = 'Terms & Conditions';
$legalLead = 'The rules for using ' . setting('site_name') . ': your account, plans and payments, fair use and what each side is responsible for.';
$legalUpdated = '2026-12-23';
$legalSections = [
    ['agree', 'Agreeing to these terms', "<p>By creating an account or using {$site}, you agree to these terms and to our <a href=\"" . e(main_url()) . "/privacy-policy\">Privacy Policy</a>. If you use {$site} for a company, you confirm that you may accept these terms for it.</p>"],
    ['service', 'The service', "<p>{$site} is an online dashboard for survey project and vendor management: projects and survey links, vendor entry and redirect links, live result counts, reports, CSV export and partner logins. We may improve, change or add features over time.</p>"],
    ['account', 'Your account', '<ul><li>Give correct details and keep your password private. You are responsible for what happens under your login and under the partner logins you create.</li><li>Tell us straight away at <a href="mailto:' . $mail . '">' . $mail . '</a> if you think someone else used your account.</li><li>One person or company per account. Do not share one login among many people; use partner logins instead.</li></ul>'],
    ['plans', 'Plans, trial and payments', '<ul><li>' . ($trial > 0 ? 'New accounts get a free Pro trial of ' . $trial . ' days. When it ends, the account moves to the Free plan automatically; nothing is charged.' : 'New accounts start on the Free plan.') . '</li>'
        . '<li>Paid plans are paid in advance for the period shown on the <a href="' . e(main_url()) . '/pricing">pricing page</a> (Basic per month, Pro per year). Prices may change for future periods, never for a period you already paid.</li>'
        . '<li>You pay by UPI, bank transfer, PayPal / card or the payment link shown in the dashboard and submit the transaction ID. The plan starts once we confirm the payment.</li>'
        . '<li>Seasonal offers: on some festivals and special days plan prices are lower for a few days. The lower price is shown on the pricing and billing pages and applies to payments made while the offer runs; it is not given back for earlier or later payments.</li>'
        . '<li>Plans do not renew automatically. When a plan ends, the account moves to the Free plan and your data stays; renew any time to get the paid limits back.</li>'
        . '<li>Plan limits (projects, vendors, partner logins, export) are shown in the dashboard. Live survey links keep working even above a limit.</li></ul>'
        . '<p>Refunds follow our <a href="' . e(main_url()) . '/return-policy">Refund Policy</a>.</p>'],
    ['use', 'Fair and legal use', '<p>Do not use the service to:</p><ul><li>break any law, or collect respondent data you have no right to collect;</li><li>send spam, malware or fraudulent traffic through survey links;</li><li>try to break into other accounts, overload the service or copy the software;</li><li>resell access to the dashboard itself without our written permission.</li></ul>'],
    ['data', 'Your data', "<p>You own the projects, vendors and respondent records in your account. You give us permission to store and process them only to provide the service. You can export your data on plans that include export, and ask us to delete your account at any time. See the <a href=\"" . e(main_url()) . "/privacy-policy\">Privacy Policy</a> for details.</p>"],
    ['availability', 'Availability', '<p>We work to keep the service running all the time, but we cannot promise it will never be interrupted, for example during maintenance or problems at our hosting provider. Keep your own copies of important data using export.</p>'],
    ['liability', 'Limits of responsibility', "<p>{$site} is provided as it is. We are not responsible for indirect losses such as lost profit, lost projects or client penalties. Our total responsibility for any claim is limited to the amount you paid us for the service in the three months before the claim.</p><p>You are responsible for the survey links, redirect URLs and vendor settings you enter, and for checking counts before you invoice clients or pay vendors.</p>"],
    ['end', 'Ending the service', '<p>You can stop using the service and ask us to delete your account at any time. We may suspend or close an account that breaks these terms; where possible we will warn you first and give you a chance to export your data.</p>'],
    ['changes', 'Changes to these terms', '<p>We may update these terms. The date at the top shows the latest version. For important changes we will tell logged-in customers in the dashboard. Using the service after a change means you accept the new terms.</p>'],
    ['contact', 'Contact', "<p>Questions about these terms: <a href=\"mailto:{$mail}\">{$mail}</a>" . (setting('support_phone') ? ' or ' . e(setting('support_phone')) : '') . '.</p>'],
];
require PB_ROOT . '/includes/pages/legal.php';
