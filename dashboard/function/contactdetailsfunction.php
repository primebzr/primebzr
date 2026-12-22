<?php
/* Company contact details and logos (admin only). */
require __DIR__ . '/../db.php';
require_admin();
require_post();

$storageDir = __DIR__ . '/../storage';
$back = main_url() . '/dashboard/superadmin/settings?tab=' . (isset($_POST['logo-update']) ? 'brand' : 'contact');

$stmt = $conn->prepare('SELECT * FROM contactdetails WHERE id = 1');
$stmt->execute();
$current = $stmt->get_result()->fetch_assoc();
$stmt->close();
if (!$current) {
    // Make sure the single settings row exists.
    $conn->query("INSERT INTO contactdetails (id, headerlogo, footerlogo, favicon, mobilelogo, companyname, contactperson, whatsappnumber, callnumber, emailid, googlelink, fblink, twitterlink, instalink, youtubelink, linkedinlink, address1, address2, disclaimer, brochure, created_at) VALUES (1, '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '')");
    $current = $conn->query('SELECT * FROM contactdetails WHERE id = 1')->fetch_assoc();
}

/* ---------- contact details shown on the website (stored in settings, one source for the whole site) ---------- */
if (isset($_POST['update-contactdetails'])) {
    if (is_impersonating()) {
        safe_redirect(main_url() . '/dashboard');
    }
    $in = [
        'company_name' => input($_POST, 'company_name', 120),
        'support_email' => input($_POST, 'support_email', 190),
        'support_phone' => input($_POST, 'support_phone', 30),
        'whatsapp_number' => preg_replace('/\D/', '', input($_POST, 'whatsapp_number', 30)),
        'business_hours' => input($_POST, 'business_hours', 120),
        'business_address' => input($_POST, 'business_address', 500),
    ];
    foreach (['social_linkedin', 'social_facebook', 'social_instagram', 'social_twitter', 'social_youtube'] as $k) {
        $in[$k] = input($_POST, $k, 255);
    }
    $errors = [];
    if ($in['support_email'] === '' || !filter_var($in['support_email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Enter a valid support email.';
    }
    if ($in['support_phone'] !== '' && !preg_match('/^\+?[0-9 ()-]{7,20}$/', $in['support_phone'])) {
        $errors[] = 'The phone number can only have digits, spaces, + and -.';
    }
    if ($in['whatsapp_number'] !== '' && (strlen($in['whatsapp_number']) < 10 || strlen($in['whatsapp_number']) > 15)) {
        $errors[] = 'The WhatsApp number needs the country code, e.g. 917303096921.';
    }
    foreach ($in as $k => $v) {
        if (strpos($k, 'social_') === 0 && $v !== '' && !preg_match('#^https://[^\s]+$#i', $v)) {
            $errors[] = 'Social links must start with https://';
            break;
        }
    }
    if ($errors) {
        $_SESSION['cd_old'] = $in;
        flash('error', implode(' ', $errors));
        safe_redirect($back);
    }
    $changed = [];
    foreach ($in as $k => $v) {
        if ((string) setting($k) !== $v) {
            setting_save($k, $v);
            $changed[] = $k;
        }
    }
    if ($changed) {
        log_activity('settings_updated', 'Contact details: ' . implode(', ', $changed));
        $sensitive = array_intersect($changed, ['support_email', 'whatsapp_number', 'support_phone']);
        if ($sensitive) {
            security_alert('settings:' . implode(',', $sensitive), 'Contact details changed', ['Changed' => implode(', ', $sensitive), 'By' => (string) ($_SESSION['user']['email'] ?? '')]);
        }
    }
    flash('success', $changed ? 'Contact details saved. The website shows them now.' : 'Nothing changed.');
    safe_redirect($back);
}

/* ---------- logos ---------- */
if (isset($_POST['logo-update'])) {
    $mimes = image_mimes() + ['image/x-icon' => 'ico', 'image/vnd.microsoft.icon' => 'ico'];
    $logos = ['mobilelogo' => (string) $current['mobilelogo']];
    foreach (['headerlogo', 'footerlogo', 'favicon'] as $field) {
        $logos[$field] = $current[$field];
        $err = '';
        $new = store_upload($_FILES[$field] ?? null, $storageDir, $mimes, 1024 * 1024, $err);
        if ($new === false) {
            flash('error', ucfirst($field) . ': ' . $err);
            safe_redirect($back);
        }
        if ($new) {
            delete_stored_file($storageDir, $logos[$field]);
            $logos[$field] = $new;
        }
    }
    $stmt = $conn->prepare('UPDATE contactdetails SET headerlogo = ?, footerlogo = ?, favicon = ?, mobilelogo = ? WHERE id = 1');
    $stmt->bind_param('ssss', $logos['headerlogo'], $logos['footerlogo'], $logos['favicon'], $logos['mobilelogo']);
    $stmt->execute();
    $stmt->close();
    // A new favicon also becomes the browser tab icon and the phone app icon.
    if ($logos['favicon'] !== $current['favicon'] && $logos['favicon'] !== '') {
        build_app_icons($storageDir . '/' . basename($logos['favicon']));
    }
    flash('success', 'Logos updated successfully.');
    safe_redirect($back);
}

flash('error', 'Invalid request');
safe_redirect($back);
