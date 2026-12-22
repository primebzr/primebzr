<?php
/* Privacy Policy: what PrimeBzr stores, why, and the choices people have. Written to match what the product really does. */
require_once __DIR__ . '/dashboard/db.php';
$site = e(setting('site_name'));
$mail = e(setting('support_email'));
$hasGa = trim((string) setting('google_analytics_id')) !== '';
$legalSlug = 'privacy-policy';
$legalTitle = 'Privacy Policy';
$legalLead = 'What ' . setting('site_name') . ' collects, why we need it, who can see it and how you can get it changed or deleted.';
$legalUpdated = '2026-12-22';
$legalSections = [
    ['who', 'Who we are', "<p>{$site} is an online dashboard that survey companies use to manage survey projects, sample vendors, redirect links and the results of each respondent. This policy covers our website and the {$site} dashboard, including partner logins.</p>
        <p>Questions about privacy go to <a href=\"mailto:{$mail}\">{$mail}</a>.</p>"],
    ['collect', 'What we collect', '<h3>When you create an account</h3><ul><li>Your name, email address and password (stored only as a secure hash, never in plain text).</li><li>Optional details you add: company name, phone number, country, time zone, date format and currency.</li></ul>
        <h3>When you use the dashboard</h3><ul><li>The projects, survey links, vendors, partner logins and notes you create.</li><li>A log of important actions (for example log in, export, settings change) with the time, IP address and browser, so you and we can see who did what.</li></ul>
        <h3>When respondents pass through a survey link</h3><ul><li>The respondent ID your vendor sends, the result (complete, terminate, quota full or security terminate), the time, and the IP address on entry and on return.</li><li>We do not ask respondents for their name, email or survey answers. Survey answers stay with the survey platform your client uses.</li></ul>
        <h3>When you pay or contact us</h3><ul><li>Payment details you submit for a plan: amount, currency, transaction / UTR ID and the date. Payments are made by UPI, bank transfer or a payment link; we never see or store your card or bank password.</li><li>Messages you send through the contact form, support tickets or WhatsApp.</li></ul>'],
    ['use', 'How we use it', '<ul><li>To run your account: show your projects, count results, build reports and exports.</li><li>To keep accounts safe: login alerts, blocking repeated wrong passwords, and spotting duplicate or suspicious respondents.</li><li>To handle payments and switch plans on.</li><li>To answer your questions and send service messages (for example a plan about to end).</li><li>To improve the product using overall usage, not individual survey data.</li></ul>
        <p>We do not sell, rent or trade personal data, and we do not use your survey data for advertising.</p>'],
    ['roles', 'Your data and your respondents\' data', '<p>The projects, vendors and respondent records in your account belong to you. We process them only to provide the service to you. You are responsible for having the right to collect respondent IDs and IP addresses for your projects and for telling respondents about it where the law requires.</p>
        <p>People you give a partner login can see only what you switch on for them. Our team looks inside an account only when you ask for help or when needed to keep the service secure; every such visit is recorded in the activity log.</p>'],
    ['share', 'Who we share it with', '<ul><li><b>Hosting and email providers</b> that store our database and send our mails, only so the service can run.</li>' . ($hasGa ? '<li><b>Google Analytics</b> on the public website, to count visits and see which pages are useful.</li>' : '') . '<li><b>Authorities</b>, only when the law requires it.</li></ul><p>Nobody else gets your data.</p>'],
    ['cookies', 'Cookies and local storage', '<ul><li>A session cookie keeps you logged in. It is removed when you log out or close the browser.</li><li>Your browser remembers small choices such as dark mode and dismissed notices. They never leave your device.</li>' . ($hasGa ? '<li>Google Analytics sets its own cookies on the public website. You can block them in your browser settings.</li>' : '') . '</ul>'],
    ['security', 'How we protect it', '<p>Passwords are hashed, every form is protected against cross-site requests, logins are rate-limited, and important changes send a security alert. No system is perfectly secure, so please use a strong password and keep it private.</p>'],
    ['keep', 'How long we keep it', '<p>We keep your data while your account is open. If your paid plan ends, your account moves to the Free plan and your data stays. When you ask us to delete your account, we delete it together with its projects, vendors, partner logins and respondent records.</p>'],
    ['rights', 'Your choices and rights', "<ul><li>See and correct your details at any time in your profile.</li><li>Export your projects, vendors and leads as CSV on plans that include export.</li><li>Ask for a copy of your data or for your account to be deleted by writing to <a href=\"mailto:{$mail}\">{$mail}</a> from your account email.</li></ul>"],
    ['changes', 'Changes to this policy', '<p>If we change this policy, we update the date at the top. For important changes we will also tell logged-in customers in the dashboard.</p>'],
    ['contact', 'Contact', "<p>Email <a href=\"mailto:{$mail}\">{$mail}</a>" . (setting('support_phone') ? ' or call ' . e(setting('support_phone')) : '') . '. You can also reach us from the <a href="' . e(main_url()) . '/contact">contact page</a>.</p>'],
];
require PB_ROOT . '/includes/pages/legal.php';
