<?php
/*
 * Super Admin: one Site Settings page for everything that runs the site -
 * general, contact & social, logos, mail / SMTP, alerts, plans & prices, payment details, SEO and the own account.
 */
require __DIR__ . '/../db.php';
require_admin();
$self = main_url() . '/dashboard/superadmin/settings';
$defaults = setting_defaults();
$tabs = [
    'general' => ['General', 'ri-settings-3-line', 'Site name, announcement, sign-ups and maintenance.'],
    'contact' => ['Contact & social', 'ri-contacts-book-line', 'How visitors reach you: shown in the footer, contact page, WhatsApp button and Google.'],
    'brand' => ['Logos & icon', 'ri-image-line', 'Logos of the website and the dashboard, and the browser / app icon.'],
    'mail' => ['Mail & SMTP', 'ri-mail-settings-line', 'How the site sends mail.'],
    'alerts' => ['Alerts', 'ri-notification-3-line', 'Who gets login, payment and security mails.'],
    'plans' => ['Plans & pricing', 'ri-vip-crown-line', 'Prices, the free trial and the limits of each plan.'],
    'payment' => ['Payment details', 'ri-bank-card-line', 'Where customers pay you.'],
    'seo' => ['SEO & tracking', 'ri-global-line', 'Analytics and search engine verification.'],
    'account' => ['My account', 'ri-user-settings-line', 'Your name, region, password and two-step login.'],
];
$contactKeys = ['company_name', 'support_email', 'support_phone', 'whatsapp_number', 'business_hours', 'business_address',
    'social_linkedin', 'social_facebook', 'social_instagram', 'social_twitter', 'social_youtube'];
$keyTab = ['site_name' => 'general', 'announcement' => 'general', 'mail_from' => 'mail', 'login_alert_email' => 'alerts', 'payment_alert_email' => 'alerts',
    'security_alert_email' => 'alerts', 'paypal_link' => 'payment'];

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (is_impersonating()) {
        safe_redirect(main_url() . '/dashboard');
    }
    $tab = isset($tabs[$_POST['pb_tab'] ?? '']) ? $_POST['pb_tab'] : 'general';
    // A switch was flipped: save just that one right away and answer in JSON (the page shows "Saved").
    if (!empty($_POST['pb_toggle'])) {
        header('Content-Type: application/json');
        $key = (string) ($_POST['key'] ?? '');
        $val = !empty($_POST['value']) ? '1' : '0';
        if (!in_array($key, ['login_alert_enabled', 'registration_open', 'maintenance_mode', 'whatsapp_payment_india', 'razorpay_enabled', 'paypal_enabled', 'referral_enabled'], true)) {
            echo json_encode(['status' => 'error', 'message' => 'Unknown setting.']);
            exit;
        }
        if ($key === 'razorpay_enabled' && $val === '1' && (trim((string) setting('razorpay_key_id')) === '' || trim((string) setting('razorpay_key_secret')) === '')) {
            echo json_encode(['status' => 'error', 'message' => 'Add the Razorpay Key ID and Key secret and press Save settings first. Then switch it on.']);
            exit;
        }
        if ($key === 'paypal_enabled' && $val === '1' && !preg_match('#^https://#i', trim((string) setting('paypal_link')))) {
            echo json_encode(['status' => 'error', 'message' => 'Add your PayPal link and press Save settings first. Then switch it on.']);
            exit;
        }
        if ((string) setting($key) !== $val) {
            setting_save($key, $val);
            log_activity('settings_updated', $key . ' = ' . ($val === '1' ? 'on' : 'off'));
            if (in_array($key, ['login_alert_enabled', 'maintenance_mode', 'razorpay_enabled', 'paypal_enabled'], true)) {
                security_alert('settings:' . $key, 'Important settings changed', ['Changed' => $key . ' = ' . ($val === '1' ? 'on' : 'off'), 'By' => (string) ($_SESSION['user']['email'] ?? '')]);
            }
        }
        echo json_encode(['status' => 'ok', 'value' => $val]);
        exit;
    }
    if (!empty($_POST['test_mail'])) {
        $to = input($_POST, 'test_to', 190);
        $ok = filter_var($to, FILTER_VALIDATE_EMAIL) && pb_send_mail($to, 'Test mail from ' . setting('site_name'),
            '<p>This is a test mail. If you can read it, your mail settings work.</p><p>Sent ' . date('d M Y, h:i A') . '</p>');
        flash($ok ? 'success' : 'error', $ok ? 'Test mail sent to ' . $to . '.' : 'The test mail could not be sent. Check the SMTP settings (logs/ has details).');
        safe_redirect($self . '?tab=mail');
    }

    /* ---- read and check everything first; nothing is saved when one field is wrong ---- */
    $vals = [];
    $errors = [];
    $errTab = '';
    $err = function ($msg, $t) use (&$errors, &$errTab) {
        $errors[] = $msg;
        if ($errTab === '') {
            $errTab = $t;
        }
    };
    $checkboxes = ['login_alert_enabled', 'registration_open', 'maintenance_mode', 'whatsapp_payment_india', 'razorpay_enabled', 'paypal_enabled', 'referral_enabled'];
    foreach ($defaults as $key => $def) {
        if (strpos($key, 'limits_') === 0 || in_array($key, $contactKeys, true)) {
            continue;
        }
        if (in_array($key, $checkboxes, true)) {
            $vals[$key] = !empty($_POST[$key]) ? '1' : '0';
            continue;
        }
        if (in_array($key, ['razorpay_key_secret', 'razorpay_webhook_secret'], true)) {
            $sec = trim((string) ($_POST[$key] ?? ''));
            if (!empty($_POST[$key . '_clear'])) {
                $vals[$key] = '';
            } elseif ($sec !== '') {
                $vals[$key] = substr($sec, 0, 200); // empty = keep the saved secret
            }
            continue;
        }
        if ($key === 'smtp_pass') {
            $pass = (string) ($_POST['smtp_pass'] ?? '');
            if (!empty($_POST['smtp_pass_clear'])) {
                $vals[$key] = '';
            } elseif ($pass !== '') {
                $vals[$key] = $pass; // empty = keep the saved password
            }
            continue;
        }
        if (!array_key_exists($key, $_POST)) {
            continue;
        }
        $val = input($_POST, $key, in_array($key, ['bank_details', 'intl_bank_details', 'announcement'], true) ? 2000 : 255);
        if (in_array($key, ['mail_from', 'login_alert_email', 'payment_alert_email', 'security_alert_email'], true) && $val !== '' && !filter_var($val, FILTER_VALIDATE_EMAIL)) {
            $err('Enter a valid email in "' . ucfirst(str_replace('_', ' ', $key)) . '".', $keyTab[$key]);
        }
        if (in_array($key, ['price_basic', 'price_pro', 'price_basic_usd', 'price_pro_usd', 'price_basic_gbp', 'price_pro_gbp', 'price_basic_eur', 'price_pro_eur', 'trial_days', 'smtp_port'], true)) {
            $val = (string) max(0, (int) $val);
        }
        if ($key === 'referral_days') {
            $val = (string) max(1, min(365, (int) $val));
        }
        if ($key === 'razorpay_key_id' && $val !== '' && !preg_match('/^rzp_(test|live)_[A-Za-z0-9]+$/', $val)) {
            $err('The Razorpay Key ID looks like rzp_live_... or rzp_test_...', 'payment');
        }
        if ($key === 'paypal_link' && $val !== '' && !preg_match('#^https://#i', $val)) {
            $err('The PayPal link must start with https://', 'payment');
        }
        if ($key === 'site_name' && $val === '') {
            $err('Enter the site name.', 'general');
        }
        if ($key === 'smtp_secure' && !in_array($val, ['tls', 'ssl', 'none'], true)) {
            $val = 'tls';
        }
        if ($key === 'announcement_type' && !in_array($val, ['info', 'success', 'warning', 'danger'], true)) {
            $val = 'info';
        }
        $vals[$key] = $val;
    }

    // Razorpay can only be switched on with a Key ID and Key secret.
    if (($vals['razorpay_enabled'] ?? '0') === '1') {
        $rk = $vals['razorpay_key_id'] ?? setting('razorpay_key_id');
        $rs = $vals['razorpay_key_secret'] ?? setting('razorpay_key_secret');
        if (trim((string) $rk) === '' || trim((string) $rs) === '') {
            $err('Add the Razorpay Key ID and Key secret before switching online payments on.', 'payment');
        }
    }

    // PayPal can only be switched on with a link.
    if (($vals['paypal_enabled'] ?? '0') === '1' && !preg_match('#^https://#i', trim((string) ($vals['paypal_link'] ?? setting('paypal_link'))))) {
        $err('Add your PayPal link before switching PayPal on.', 'payment');
    }

    // Contact & social
    if (array_key_exists('support_email', $_POST)) {
        $c = [
            'company_name' => input($_POST, 'company_name', 120),
            'support_email' => input($_POST, 'support_email', 190),
            'support_phone' => input($_POST, 'support_phone', 30),
            'whatsapp_number' => preg_replace('/\D/', '', input($_POST, 'whatsapp_number', 30)),
            'business_hours' => input($_POST, 'business_hours', 120),
            'business_address' => input($_POST, 'business_address', 500),
        ];
        foreach (['social_linkedin', 'social_facebook', 'social_instagram', 'social_twitter', 'social_youtube'] as $k) {
            $c[$k] = input($_POST, $k, 255);
        }
        if ($c['support_email'] === '' || !filter_var($c['support_email'], FILTER_VALIDATE_EMAIL)) {
            $err('Enter a valid support email.', 'contact');
        }
        if ($c['support_phone'] !== '' && !preg_match('/^\+?[0-9 ()-]{7,20}$/', $c['support_phone'])) {
            $err('The phone number can only have digits, spaces, + and -.', 'contact');
        }
        if ($c['whatsapp_number'] !== '' && (strlen($c['whatsapp_number']) < 10 || strlen($c['whatsapp_number']) > 15)) {
            $err('The WhatsApp number needs the country code, e.g. 917303096921.', 'contact');
        }
        foreach ($c as $k => $v) {
            if (strpos($k, 'social_') === 0 && $v !== '' && !preg_match('#^https://[^\s]+$#i', $v)) {
                $err('Social links must start with https://', 'contact');
                break;
            }
        }
        $vals = array_merge($vals, $c);
    }

    // Plan limits
    $limits = [];
    foreach (array_keys(plan_names()) as $plan) {
        if (!isset($_POST['limits'][$plan]) || !is_array($_POST['limits'][$plan])) {
            continue;
        }
        $in = $_POST['limits'][$plan];
        $lim = [];
        foreach (['projects', 'vendors', 'partners', 'leads_month'] as $k) {
            $lim[$k] = max(0, (int) ($in[$k] ?? 0));
        }
        $lim['export'] = !empty($in['export']) ? 1 : 0;
        $limits['limits_' . $plan] = json_encode($lim);
    }

    if ($errors) {
        $keep = [];
        foreach ($vals as $k => $v) {
            if (!in_array($k, ['smtp_pass', 'razorpay_key_secret', 'razorpay_webhook_secret'], true)) {
                $keep[$k] = $v;
            }
        }
        $_SESSION['set_old'] = $keep;
        flash('error', implode(' ', array_unique($errors)));
        safe_redirect($self . '?tab=' . ($errTab ?: $tab));
    }

    /* ---- logos (only the ones picked) ---- */
    $storageDir = __DIR__ . '/../storage';
    $cd = $conn->query('SELECT headerlogo, footerlogo, favicon FROM contactdetails WHERE id = 1')->fetch_assoc();
    $logoChanged = [];
    if ($cd) {
        $mimes = image_mimes() + ['image/x-icon' => 'ico', 'image/vnd.microsoft.icon' => 'ico'];
        foreach (['headerlogo', 'footerlogo', 'favicon'] as $field) {
            if (empty($_FILES[$field]['name'])) {
                continue;
            }
            $upErr = '';
            $new = store_upload($_FILES[$field], $storageDir, $mimes, 1024 * 1024, $upErr);
            if ($new === false) {
                flash('error', ['headerlogo' => 'Logo', 'footerlogo' => 'Footer logo', 'favicon' => 'Icon'][$field] . ': ' . $upErr);
                safe_redirect($self . '?tab=brand');
            }
            if ($new) {
                delete_stored_file($storageDir, $cd[$field]);
                $stmt = $conn->prepare("UPDATE contactdetails SET $field = ? WHERE id = 1");
                $stmt->bind_param('s', $new);
                $stmt->execute();
                $stmt->close();
                $logoChanged[] = $field;
                if ($field === 'favicon') {
                    // A new icon also becomes the browser tab icon and the phone app icon.
                    build_app_icons($storageDir . '/' . basename($new));
                }
            }
        }
    }

    /* ---- save what changed ---- */
    $changed = [];
    foreach ($vals + $limits as $key => $val) {
        // Line endings from the browser (\r\n) never count as a change.
        if (str_replace("\r\n", "\n", (string) setting($key)) !== str_replace("\r\n", "\n", (string) $val)) {
            setting_save($key, $val);
            $changed[] = $key;
        }
    }
    $all = array_merge($changed, $logoChanged);
    if ($all) {
        log_activity('settings_updated', implode(', ', $all));
        // Settings that move money, alerts or contact details elsewhere deserve an alert.
        $sensitive = array_intersect($changed, ['upi_id', 'bank_details', 'intl_bank_details', 'paypal_link', 'payment_alert_email', 'login_alert_email', 'security_alert_email',
            'login_alert_enabled', 'smtp_host', 'smtp_user', 'smtp_pass', 'whatsapp_number', 'support_email', 'support_phone', 'maintenance_mode',
            'razorpay_enabled', 'razorpay_key_id', 'razorpay_key_secret', 'razorpay_webhook_secret', 'paypal_enabled']);
        if ($sensitive) {
            security_alert('settings:' . implode(',', $sensitive), 'Important settings changed', ['Changed' => implode(', ', $sensitive), 'By' => (string) ($_SESSION['user']['email'] ?? '')]);
        }
    }
    flash('success', $all ? 'Settings saved (' . count($all) . ' changed). The website shows them now.' : 'Nothing changed.');
    safe_redirect($self . '?tab=' . $tab);
}

/* ---------- page ---------- */
$s = [];
foreach ($defaults as $k => $v) {
    $s[$k] = (string) setting($k);
}
foreach ($contactKeys as $k) {
    $s[$k] = (string) setting($k, $k === 'company_name' ? setting('site_name') : null);
}
$old = $_SESSION['set_old'] ?? [];
unset($_SESSION['set_old']);
foreach ($old as $k => $v) {
    if (isset($s[$k])) {
        $s[$k] = (string) $v;
    }
}
$activeTab = isset($tabs[$_GET['tab'] ?? '']) ? $_GET['tab'] : 'general';
$cd = $conn->query('SELECT headerlogo, footerlogo, favicon FROM contactdetails WHERE id = 1')->fetch_assoc() ?: [];

/** Small form field helper for this page. */
function sf($key, $label, $s, $type = 'text', $help = '', $col = 'col-md-6', $extra = '')
{
    if ($type === 'number' && !preg_match('/(^| )col-[0-9]/', $col)) {
        $col = 'col-6 ' . $col; // short number fields: two per row on phones
    }
    echo '<div class="' . $col . '"><label class="form-label" for="f_' . $key . '">' . $label . '</label>';
    if ($type === 'textarea') {
        echo '<textarea class="form-control" rows="3" id="f_' . $key . '" name="' . $key . '"' . $extra . '>' . e_textarea($s[$key]) . '</textarea>';
    } else {
        echo '<input class="form-control" type="' . $type . '" id="f_' . $key . '" name="' . $key . '" value="' . e($s[$key]) . '"' . $extra . '>';
    }
    if ($help !== '') {
        echo '<div class="form-text">' . $help . '</div>';
    }
    echo '</div>';
}

function sw($key, $label, $s, $help = '')
{
    echo '<div class="col-md-6"><div class="pb-set-switch"><div class="form-check form-switch form-switch-lg m-0"><input class="form-check-input" type="checkbox" id="f_' . $key . '" name="' . $key . '" value="1"' . ($s[$key] === '1' ? ' checked' : '') . '>'
        . '<label class="form-check-label" for="f_' . $key . '">' . e($label) . '</label></div>' . ($help !== '' ? '<div class="form-text mt-1">' . $help . '</div>' : '') . '</div></div>';
}

function pane_head($tabs, $id)
{
    echo '<div class="pb-set-head"><span class="pb-set-ico"><i class="' . $tabs[$id][1] . '"></i></span><div><h5 class="mb-0">' . e($tabs[$id][0]) . '</h5><p class="text-muted small mb-0">' . e($tabs[$id][2]) . '</p></div></div>';
}

$logos = [
    'headerlogo' => ['Website & dashboard logo', 'Top of the website and the dashboard. PNG or SVG, wide, about 300 × 80 px.', 'ri-layout-top-line'],
    'footerlogo' => ['Footer logo', 'Bottom of the website (dark background). A light version works best.', 'ri-layout-bottom-line'],
    'favicon' => ['Icon (browser tab & app)', 'Square PNG, at least 512 × 512 px.', 'ri-apps-2-line'],
];
$socials = [
    'social_linkedin' => ['LinkedIn', 'ri-linkedin-box-fill', 'https://www.linkedin.com/company/…'],
    'social_facebook' => ['Facebook', 'ri-facebook-circle-fill', 'https://www.facebook.com/…'],
    'social_instagram' => ['Instagram', 'ri-instagram-line', 'https://www.instagram.com/…'],
    'social_twitter' => ['X (Twitter)', 'ri-twitter-x-line', 'https://x.com/…'],
    'social_youtube' => ['YouTube', 'ri-youtube-fill', 'https://www.youtube.com/@…'],
];
$id = current_user_id();
$acc = db_rows('SELECT name, email, company, phone, created_at, timestamp, last_login, last_ip, role FROM loginadmin WHERE id = ?', 'i', [$id])[0];

include __DIR__ . '/../header.php';
?>
<div class="page-content">
    <div class="container-fluid">
        <?php ui_title('Site Settings', 'Everything that runs the site, in one place.',
            '<a href="' . e(main_url()) . '/" target="_blank" rel="noopener" class="btn btn-soft-primary btn-sm" data-no-pjax><i class="ri-external-link-line"></i> View website</a>'); ?>
        <div class="row pb-set">
            <div class="col-lg-3">
                <div class="card pb-set-navcard"><div class="card-body p-2">
                    <div class="nav flex-column nav-pills pb-set-nav" role="tablist">
                        <?php foreach ($tabs as $tid => $t): ?>
                            <a class="nav-link<?= $tid === $activeTab ? ' active' : '' ?>" href="?tab=<?= $tid ?>" data-set-tab="<?= $tid ?>" role="tab"><i class="<?= $t[1] ?>"></i><span><?= e($t[0]) ?></span></a>
                        <?php endforeach; ?>
                    </div>
                </div></div>
                <div class="card d-none d-lg-block"><div class="card-body small">
                    <div class="fw-semibold mb-1">Site URLs</div>
                    <div class="text-muted">Website: <code class="text-break"><?= e(main_url()) ?></code><br>Partner panel: <code class="text-break"><?= e(partner_url()) ?></code></div>
                    <div class="form-text">URLs and the database password live in <code>config.php</code> on the server, so a typo here can never lock you out.</div>
                </div></div>
            </div>
            <div class="col-lg-9">
                <form method="post" enctype="multipart/form-data" autocomplete="off" id="pbSetForm" novalidate data-no-pjax>
                    <input type="hidden" name="pb_tab" value="<?= e($activeTab) ?>">

                    <div class="pb-set-pane" data-pane="general"><div class="card"><div class="card-body">
                        <?php pane_head($tabs, 'general'); ?>
                        <div class="row g-3">
                            <?php sf('site_name', 'Site name', $s, 'text', 'Shown in titles, mails and the dashboard.', 'col-md-6', ' required maxlength="80"'); ?>
                            <div class="col-md-6"><label class="form-label" for="f_announcement_type">Banner colour</label><select name="announcement_type" id="f_announcement_type" class="form-select">
                                <?php foreach (['info' => 'Blue (info)', 'success' => 'Green', 'warning' => 'Yellow', 'danger' => 'Red'] as $k => $v): ?><option value="<?= $k ?>" <?= $s['announcement_type'] === $k ? 'selected' : '' ?>><?= $v ?></option><?php endforeach; ?>
                            </select></div>
                            <?php sf('announcement', 'Announcement for all dashboards', $s, 'textarea', 'Shown as a banner on every admin and partner dashboard. Leave empty to hide.', 'col-12');
                            sw('registration_open', 'New sign-ups allowed', $s, 'Turn off to stop new accounts on the sign-up page.');
                            sw('maintenance_mode', 'Maintenance mode (public website)', $s, 'Visitors see a "back soon" page. Dashboards and survey links keep working.'); ?>
                            <div class="col-12 d-lg-none small text-muted border-top pt-3">Website: <code class="text-break"><?= e(main_url()) ?></code><br>Partner panel: <code class="text-break"><?= e(partner_url()) ?></code><div class="form-text">These URLs live in <code>config.php</code> on the server.</div></div>
                        </div>
                    </div></div></div>

                    <div class="pb-set-pane" data-pane="contact"><div class="card"><div class="card-body">
                        <?php pane_head($tabs, 'contact'); ?>
                        <div class="row g-3">
                            <?php sf('company_name', 'Company / legal name', $s, 'text', 'Used in the footer copyright and search results.', 'col-md-6', ' maxlength="120" placeholder="' . e(setting('site_name')) . '"');
                            sf('support_email', 'Support email <span class="text-danger">*</span>', $s, 'email', 'Website enquiries are sent here too.', 'col-md-6', ' required maxlength="190" placeholder="support@yourdomain.com"');
                            sf('support_phone', 'Phone', $s, 'tel', 'As people should dial it. Empty = hidden.', 'col-md-6', ' maxlength="30" placeholder="+91 73030 96921"'); ?>
                            <div class="col-md-6"><label class="form-label" for="f_whatsapp_number">WhatsApp number</label>
                                <div class="input-group"><span class="input-group-text"><i class="ri-whatsapp-line text-success"></i></span>
                                    <input type="tel" class="form-control" id="f_whatsapp_number" name="whatsapp_number" value="<?= e($s['whatsapp_number']) ?>" maxlength="20" placeholder="917303096921" inputmode="numeric"></div>
                                <div class="form-text">Country code + number, digits only. Empty = no WhatsApp button.</div></div>
                            <?php sf('business_hours', 'Working hours', $s, 'text', '', 'col-md-6', ' maxlength="120" placeholder="Mon – Sat, 10 AM – 7 PM IST"');
                            sf('business_address', 'Office address', $s, 'textarea', 'Optional. Empty = no address on the website.', 'col-md-6', ' rows="2" maxlength="500" placeholder="Street, city, state, PIN, country"'); ?>
                        </div>
                        <h6 class="pb-set-sub">Social pages <span class="text-muted fw-normal small">· only filled ones are shown</span></h6>
                        <div class="row g-3">
                            <?php foreach ($socials as $k => $sInfo): ?>
                            <div class="col-md-6"><label class="form-label" for="f_<?= e($k) ?>"><?= e($sInfo[0]) ?></label>
                                <div class="input-group"><span class="input-group-text"><i class="<?= e($sInfo[1]) ?>"></i></span>
                                    <input type="url" class="form-control" id="f_<?= e($k) ?>" name="<?= e($k) ?>" value="<?= e($s[$k]) ?>" maxlength="255" placeholder="<?= e($sInfo[2]) ?>"></div></div>
                            <?php endforeach; ?>
                        </div>
                    </div></div></div>

                    <div class="pb-set-pane" data-pane="brand"><div class="card"><div class="card-body">
                        <?php pane_head($tabs, 'brand'); ?>
                        <?php foreach ($logos as $field => $info): ?>
                        <div class="pb-logo-row">
                            <div class="pb-logo-prev<?= $field === 'footerlogo' ? ' dark' : '' ?>">
                                <?php if (!empty($cd[$field])): ?><img src="<?= e(storage_url($cd[$field])) ?>" alt="<?= e($info[0]) ?>"><?php else: ?><i class="<?= e($info[2]) ?>"></i><?php endif; ?>
                            </div>
                            <div class="flex-grow-1 min-w-0">
                                <label class="form-label mb-1" for="lg_<?= e($field) ?>"><?= e($info[0]) ?></label>
                                <div class="small text-muted mb-2"><?= e($info[1]) ?></div>
                                <input type="file" id="lg_<?= e($field) ?>" name="<?= e($field) ?>" class="form-control form-control-sm" accept="image/png,image/jpeg,image/webp,image/svg+xml<?= $field === 'favicon' ? ',image/x-icon' : '' ?>">
                            </div>
                        </div>
                        <?php endforeach; ?>
                        <div class="form-text">Pick a file only for the logo you want to change (max 1 MB each), then press Save.</div>
                    </div></div></div>

                    <div class="pb-set-pane" data-pane="mail"><div class="card"><div class="card-body">
                        <?php pane_head($tabs, 'mail'); ?>
                        <div class="row g-3">
                            <?php sf('mail_from', 'From email', $s, 'email');
                            sf('mail_from_name', 'From name', $s);
                            sf('smtp_host', 'SMTP host', $s, 'text', 'e.g. smtp.gmail.com or smtp.hostinger.com. Empty = the server\'s PHP mail().');
                            sf('smtp_port', 'SMTP port', $s, 'number', '587 for TLS, 465 for SSL'); ?>
                            <div class="col-6 col-md-6"><label class="form-label" for="f_smtp_secure">Encryption</label><select name="smtp_secure" id="f_smtp_secure" class="form-select">
                                <?php foreach (['tls' => 'TLS (STARTTLS)', 'ssl' => 'SSL', 'none' => 'None'] as $k => $v): ?><option value="<?= $k ?>" <?= $s['smtp_secure'] === $k ? 'selected' : '' ?>><?= $v ?></option><?php endforeach; ?>
                            </select></div>
                            <?php sf('smtp_user', 'SMTP username', $s); ?>
                            <div class="col-md-6"><label class="form-label">SMTP password</label>
                                <input type="password" name="smtp_pass" class="form-control" placeholder="<?= $s['smtp_pass'] !== '' ? '•••••••• saved - type to replace' : 'Not set' ?>" autocomplete="new-password">
                                <?php if ($s['smtp_pass'] !== ''): ?><div class="form-check mt-1"><input class="form-check-input" type="checkbox" name="smtp_pass_clear" value="1" id="spc"><label class="form-check-label small" for="spc">Remove saved password</label></div><?php endif; ?>
                                <div class="form-text">For Gmail use an App Password, not your normal password.</div></div>
                            <div class="col-12"><div class="pb-set-box"><label class="form-label">Send a test mail</label>
                                <div class="input-group"><input type="email" name="test_to" class="form-control" value="<?= e($s['login_alert_email']) ?>">
                                <button class="btn btn-soft-primary" name="test_mail" value="1" formnovalidate><i class="ri-send-plane-line"></i> Send test</button></div>
                                <div class="form-text">Save your SMTP settings first, then send the test.</div></div></div>
                        </div>
                    </div></div></div>

                    <div class="pb-set-pane" data-pane="alerts"><div class="card"><div class="card-body">
                        <?php pane_head($tabs, 'alerts'); ?>
                        <div class="row g-3">
                            <?php sw('login_alert_enabled', 'Email me when anyone logs in', $s, 'Admin and partner logins: name, email, time, IP and browser - never passwords.');
                            sf('login_alert_email', 'Login alert email', $s, 'email');
                            sf('payment_alert_email', 'New payment alert email', $s, 'email', 'A mail when a customer submits a payment. Empty = login alert email.');
                            sf('security_alert_email', 'Security alert email', $s, 'email', 'Blocked logins, Super Admin logins from a new IP, password / role changes and payment detail changes. Empty = login alert email.'); ?>
                            <?php $pbCronKey = setting('cron_key', ''); if ($pbCronKey === '') { $pbCronKey = bin2hex(random_bytes(12)); setting_save('cron_key', $pbCronKey); } ?>
                            <div class="col-12"><div class="pb-set-box small"><b><i class="ri-time-line"></i> Background jobs</b> (Pro daily summaries, alerts, webhook retries) run by themselves every few minutes while people use the dashboard. For exact timing add a cron job every 5 minutes:<div class="mt-1"><code class="user-select-all text-break">curl -s "<?= e(main_url() . '/cron.php?key=' . $pbCronKey) ?>"</code></div></div></div>
                        </div>
                    </div></div></div>

                    <div class="pb-set-pane" data-pane="plans"><div class="card"><div class="card-body">
                        <?php pane_head($tabs, 'plans'); ?>
                        <div class="row g-3 mb-3">
                            <?php sf('price_basic', 'Basic (₹ / month)', $s, 'number', '', 'col-md-4');
                            sf('price_pro', 'Pro (₹ / year)', $s, 'number', '', 'col-md-4');
                            sf('trial_days', 'Free Pro trial (days)', $s, 'number', 'After the trial the account moves to Free. 0 = start on Free.', 'col-md-4');
                            sw('referral_enabled', 'Refer & earn is on', $s, 'Every customer gets a referral link in the dashboard.');
                            sf('referral_days', 'Reward per paying referral (days)', $s, 'number', 'Added to the referrer\'s plan when a referred account pays for the first time.', 'col-12 col-md-6');
                            sf('price_basic_usd', 'Basic ($ / mo)', $s, 'number', 'USA & others', 'col-md-2');
                            sf('price_pro_usd', 'Pro ($ / yr)', $s, 'number', '', 'col-md-2');
                            sf('price_basic_gbp', 'Basic (£ / mo)', $s, 'number', 'UK', 'col-md-2');
                            sf('price_pro_gbp', 'Pro (£ / yr)', $s, 'number', '', 'col-md-2');
                            sf('price_basic_eur', 'Basic (€ / mo)', $s, 'number', 'Euro countries', 'col-md-2');
                            sf('price_pro_eur', 'Pro (€ / yr)', $s, 'number', '', 'col-md-2'); ?>
                        </div>
                        <div class="table-responsive">
                            <table class="table align-middle mb-2 pb-set-limits">
                                <thead><tr><th>Limit <span class="fw-normal text-muted">(0 = unlimited)</span></th><?php foreach (plan_names() as $p): ?><th><?= $p ?></th><?php endforeach; ?></tr></thead>
                                <tbody>
                                <?php foreach (['projects' => 'Projects', 'vendors' => 'Vendors', 'partners' => 'Partner logins', 'leads_month' => 'Leads / month (soft)'] as $k => $label): ?>
                                    <tr><td><?= $label ?></td>
                                        <?php foreach (array_keys(plan_names()) as $p): ?><td><input type="number" min="0" class="form-control form-control-sm" name="limits[<?= $p ?>][<?= $k ?>]" value="<?= (int) plan_limits($p)[$k] ?>"></td><?php endforeach; ?></tr>
                                <?php endforeach; ?>
                                <tr><td>CSV export</td>
                                    <?php foreach (array_keys(plan_names()) as $p): ?><td><div class="form-check form-switch"><input class="form-check-input" type="checkbox" name="limits[<?= $p ?>][export]" value="1" <?= (int) plan_limits($p)['export'] === 1 ? 'checked' : '' ?>></div></td><?php endforeach; ?></tr>
                                </tbody>
                            </table>
                        </div>
                        <div class="form-text">Leads are never blocked - live surveys keep running. Over the limit, the customer only sees an upgrade reminder.</div>
                    </div></div></div>

                    <div class="pb-set-pane" data-pane="payment"><div class="card"><div class="card-body">
                        <?php pane_head($tabs, 'payment'); ?>
                        <?php
                        $pbWaNo = preg_replace('/\D/', '', (string) $s['whatsapp_number']);
                        $pbChip = function ($on, $onText, $offText) {
                            return '<span class="pb-pay-chip ' . ($on ? 'is-on' : '') . '">' . ($on ? $onText : $offText) . '</span>';
                        };
                        $rzpLive = razorpay_on();
                        ?>

                        <div class="pb-pay-sec">
                            <div class="pb-pay-sec-head"><span class="pb-pay-sec-ico"><i class="ri-qr-code-line"></i></span><div><h6>India · UPI and bank transfer</h6><p>Shown on the payment page for customers paying in ₹ INR.</p></div><?= $pbChip(trim($s['upi_id']) !== '', 'Ready', 'Add a UPI ID') ?></div>
                            <div class="row g-3">
                                <?php sf('upi_id', 'UPI ID', $s, 'text', 'e.g. 9876543210@upi');
                                sf('bank_details', 'Bank details', $s, 'textarea', 'One item per line, e.g. A/c No., IFSC, branch.'); ?>
                            </div>
                        </div>

                        <div class="pb-pay-sec">
                            <div class="pb-pay-sec-head"><span class="pb-pay-sec-ico wa"><i class="ri-whatsapp-line"></i></span><div><h6>"Send on WhatsApp" button after paying</h6><p>Only for customers paying in ₹ INR.</p></div><?= $pbChip($s['whatsapp_payment_india'] === '1' && $pbWaNo !== '', 'On', 'Off') ?></div>
                            <div class="pb-pay-explain">
                                <b>What it does:</b> after a customer submits a payment, the "Payment submitted" message shows a green <b>Send on WhatsApp</b> button.
                                It opens WhatsApp with a ready message to <b><?= $pbWaNo !== '' ? '+' . e($pbWaNo) : 'your WhatsApp number' ?></b>: plan, amount, transaction ID and account email.
                                So you see the payment on your phone straight away. <b>Off:</b> no button, the customer only sees "Payment submitted". The payment email to you is sent either way.
                                <?php if ($pbWaNo === ''): ?><div class="text-danger mt-1">No WhatsApp number yet: add it in <a href="?tab=contact" data-set-tab="contact">Contact &amp; social</a>, otherwise the button never shows.</div><?php else: ?><div class="mt-1">Number: change it in <a href="?tab=contact" data-set-tab="contact">Contact &amp; social</a>.</div><?php endif; ?>
                            </div>
                            <div class="row g-3"><?php sw('whatsapp_payment_india', 'Show the "Send on WhatsApp" button', $s); ?></div>
                        </div>

                        <div class="pb-pay-sec">
                            <div class="pb-pay-sec-head"><span class="pb-pay-sec-ico"><i class="ri-flashlight-line"></i></span><div><h6>Online payments · Razorpay (India)</h6><p>Customers pay by UPI, card or net banking and the plan switches on by itself. Manual UPI / bank transfer stays available.</p></div><?= $pbChip($rzpLive, 'Active', 'Inactive') ?></div>
                            <div class="row g-3">
                                <?php sw('razorpay_enabled', 'Razorpay online payments active', $s, 'Switch on only after adding the keys below. Use test keys (rzp_test_...) first.');
                                sf('razorpay_key_id', 'Key ID', $s, 'text', 'Razorpay Dashboard &gt; Account &amp; Settings &gt; API keys.', 'col-md-6', ' autocomplete="off" placeholder="rzp_live_..."'); ?>
                                <div class="col-md-6"><label class="form-label" for="f_razorpay_key_secret">Key secret</label><input class="form-control" type="password" id="f_razorpay_key_secret" name="razorpay_key_secret" autocomplete="new-password" placeholder="<?= setting('razorpay_key_secret') !== '' ? '•••••••• saved - leave empty to keep' : 'Paste the key secret' ?>">
                                    <?php if (setting('razorpay_key_secret') !== ''): ?><label class="form-check small mt-1"><input type="checkbox" class="form-check-input" name="razorpay_key_secret_clear" value="1"> Remove the saved secret</label><?php endif; ?></div>
                                <div class="col-md-6"><label class="form-label" for="f_razorpay_webhook_secret">Webhook secret <span class="text-muted fw-normal">(recommended)</span></label><input class="form-control" type="password" id="f_razorpay_webhook_secret" name="razorpay_webhook_secret" autocomplete="new-password" placeholder="<?= setting('razorpay_webhook_secret') !== '' ? '•••••••• saved - leave empty to keep' : 'Any long random text' ?>">
                                    <?php if (setting('razorpay_webhook_secret') !== ''): ?><label class="form-check small mt-1"><input type="checkbox" class="form-check-input" name="razorpay_webhook_secret_clear" value="1"> Remove the saved secret</label><?php endif; ?></div>
                                <div class="col-12"><label class="form-label">Webhook URL (paste in Razorpay)</label><input class="form-control font-monospace" readonly value="<?= e(main_url() . '/dashboard/function/razorpay-webhook.php') ?>" onclick="this.select()"><div class="form-text">Events: payment.captured and order.paid. It switches the plan on even if the customer closes the tab.</div></div>
                            </div>
                        </div>
                        <div class="pb-pay-sec">
                            <div class="pb-pay-sec-head"><span class="pb-pay-sec-ico"><i class="ri-paypal-line"></i></span><div><h6>PayPal (customers outside India)</h6><p>For prices in $ USD, £ GBP and € EUR. The customer pays with your PayPal link, then sends you the PayPal transaction ID.</p></div><?= $pbChip(paypal_link_on() !== '', 'Active', 'Inactive') ?></div>
                            <div class="pb-pay-explain">
                                <b>How it works:</b> the payment page shows a <b>Pay with PayPal</b> button with the right amount. After paying, the customer enters the PayPal transaction ID and you approve it in Super Admin &gt; Payments.
                                <b>Off:</b> customers outside India see only "WhatsApp us" and "Email us". Create your link at paypal.me (looks like https://paypal.me/yourname).
                            </div>
                            <div class="row g-3">
                                <?php sw('paypal_enabled', 'PayPal payments active', $s, 'Switch on only after saving your PayPal link below.');
                                sf('paypal_link', 'PayPal link', $s, 'text', 'e.g. https://paypal.me/yourname', 'col-md-8', ' autocomplete="off" placeholder="https://paypal.me/..."'); ?>
                            </div>
                        </div>
                        <div class="form-text"><i class="ri-information-line"></i> Every payment is saved in Super Admin &gt; Payments and mailed to the payment alert email.</div>
                    </div></div></div>

                    <div class="pb-set-pane" data-pane="seo"><div class="card"><div class="card-body">
                        <?php pane_head($tabs, 'seo'); ?>
                        <div class="row g-3">
                            <?php sf('google_analytics_id', 'Google Analytics ID', $s, 'text', 'e.g. G-XXXXXXX');
                            sf('google_site_verification', 'Google Search Console code', $s, 'text', 'Only the content="" value of the meta tag.');
                            sf('bing_site_verification', 'Bing Webmaster code', $s); ?>
                            <div class="col-12"><div class="alert alert-info mb-0 small">Sitemap: <a href="<?= e(main_url()) ?>/sitemap.xml" target="_blank" rel="noopener" data-no-pjax><?= e(main_url()) ?>/sitemap.xml</a> - submit it once in Google Search Console. Page titles and descriptions are in <a href="<?= e(base_url()) ?>/dashboard/add-blogs">Blogs &amp; SEO</a>.</div></div>
                        </div>
                    </div></div></div>

                    <div class="card pb-set-save"><div class="card-body d-flex align-items-center justify-content-between gap-2">
                        <span class="small text-muted d-none d-sm-inline" id="pbSetHint"><i class="ri-information-line"></i> Switches save by themselves. This button saves the other fields on every tab.</span><span class="small fw-semibold text-warning" id="pbSetDirty" hidden><i class="ri-error-warning-line"></i> Changes not saved yet</span>
                        <button class="btn btn-primary px-4 ms-auto"><i class="ri-save-3-line"></i> Save settings</button>
                    </div></div>
                </form>

                <div class="pb-set-pane" data-pane="account">
                    <div class="card"><div class="card-body pb-2"><?php pane_head($tabs, 'account'); ?></div></div>
                    <?php $pbAccShort = true; $pbAccAction = main_url() . '/dashboard/profile'; require PB_ROOT . '/includes/pages/account-forms.php'; ?>
                </div>
            </div>
        </div>
    </div>
</div>
<script>
(function () {
    var root = document.querySelector('.pb-set');
    if (!root) { return; }
    var form = document.getElementById('pbSetForm');
    function show(id) {
        if (!root.querySelector('.pb-set-pane[data-pane="' + id + '"]')) { id = 'general'; }
        Array.prototype.forEach.call(root.querySelectorAll('.pb-set-pane'), function (p) { p.hidden = p.getAttribute('data-pane') !== id; });
        Array.prototype.forEach.call(root.querySelectorAll('[data-set-tab]'), function (a) {
            var on = a.getAttribute('data-set-tab') === id;
            a.classList.toggle('active', on);
            if (on && window.innerWidth < 992) { var n = a.parentNode; n.scrollTo({ left: a.offsetLeft - (n.clientWidth - a.offsetWidth) / 2, behavior: 'smooth' }); }
        });
        root.querySelector('.pb-set-save').hidden = id === 'account';
        form.elements.pb_tab.value = id;
        try { history.replaceState(history.state, '', location.pathname + '?tab=' + id + location.hash); } catch (e) {}
    }
    root.querySelector('.pb-set-nav').addEventListener('click', function (e) {
        var a = e.target.closest('[data-set-tab]');
        if (!a) { return; }
        e.preventDefault();
        e.stopPropagation();
        show(a.getAttribute('data-set-tab'));
    });
    // A wrong field on a hidden tab: open that tab and point at the field.
    form.addEventListener('submit', function (e) {
        if (e.submitter && e.submitter.name === 'test_mail') { return; }
        if (!form.checkValidity()) {
            e.preventDefault();
            e.stopImmediatePropagation();
            var bad = form.querySelector(':invalid');
            if (bad) { var p = bad.closest('.pb-set-pane'); if (p) { show(p.getAttribute('data-pane')); } setTimeout(function () { bad.reportValidity(); bad.focus(); }, 30); }
        }
    }, true);
    // Switches save by themselves, with a short "Saved" message.
    var toast = document.createElement('div');
    toast.className = 'pb-set-toast';
    toast.setAttribute('role', 'status');
    document.body.appendChild(toast);
    var toastTimer = 0;
    function say(ok, msg) {
        toast.className = 'pb-set-toast show ' + (ok ? 'ok' : 'bad');
        toast.innerHTML = '<i class="' + (ok ? 'ri-checkbox-circle-fill' : 'ri-error-warning-fill') + '"></i><span></span>';
        toast.querySelector('span').textContent = msg;
        clearTimeout(toastTimer);
        toastTimer = setTimeout(function () { toast.className = 'pb-set-toast ' + (ok ? 'ok' : 'bad'); }, ok ? 2600 : 5000);
    }
    var chips = { whatsapp_payment_india: ['On', 'Off'], razorpay_enabled: ['Active', 'Inactive'], paypal_enabled: ['Active', 'Inactive'] };
    Array.prototype.forEach.call(form.querySelectorAll('.pb-set-switch input[type=checkbox]'), function (inp) {
        inp.addEventListener('change', function () {
            var on = inp.checked, label = (inp.parentNode.querySelector('label') || {}).textContent || inp.name;
            var tok = document.querySelector('meta[name="csrf-token"]');
            var fd = new FormData();
            fd.append('pb_toggle', '1'); fd.append('key', inp.name); fd.append('value', on ? '1' : '0');
            if (tok) { fd.append('csrf_token', tok.content); }
            inp.disabled = true;
            fetch(location.pathname, { method: 'POST', body: fd, credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                .then(function (r) { return r.json(); })
                .then(function (r) {
                    inp.disabled = false;
                    if (r.status !== 'ok') { inp.checked = !on; say(false, r.message || 'Not saved. Please try again.'); return; }
                    say(true, 'Saved: "' + label.trim() + '" is ' + (on ? 'ON' : 'OFF') + '.');
                    var chip = chips[inp.name] && inp.closest('.pb-pay-sec') && inp.closest('.pb-pay-sec').querySelector('.pb-pay-chip');
                    if (chip) { chip.textContent = chips[inp.name][on ? 0 : 1]; chip.classList.toggle('is-on', on); }
                })
                .catch(function () { inp.disabled = false; inp.checked = !on; say(false, 'Not saved: no connection. Please try again.'); });
        });
    });
    // Changed something? Say so on the save bar, and warn before leaving without saving.
    var dirty = false, saving = false;
    function markDirty(e) {
        if (dirty || (e && e.target && e.target.closest && e.target.closest('.pb-set-switch'))) { return; }
        dirty = true;
        document.getElementById('pbSetDirty').hidden = false;
        document.getElementById('pbSetHint').classList.add('d-none');
        root.querySelector('.pb-set-save').classList.add('is-dirty');
    }
    form.addEventListener('input', markDirty);
    form.addEventListener('change', markDirty);
    form.addEventListener('submit', function () { saving = true; });
    window.addEventListener('beforeunload', function (e) { if (dirty && !saving) { e.preventDefault(); e.returnValue = ''; } });
    show(<?= json_encode($activeTab) ?>);
})();
</script>
<?php include __DIR__ . '/../footer.php'; ?>
