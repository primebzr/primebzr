<?php
/* Sold copy (licensed edition): the owner's own brand, mail settings and license state. */
require __DIR__ . '/db.php';
require_login();
if (!pb_licensed() || !empty($_SESSION['user']['partner_id'])) {
    safe_redirect(app_url(''));
}
$self = app_url('branding');
$storageDir = __DIR__ . '/storage';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $act = input($_POST, 'action', 20);
    if ($act === 'brand') {
        $name = trim(input($_POST, 'site_name', 60));
        if ($name === '') {
            flash('error', 'Please enter a name.');
            safe_redirect($self);
        }
        setting_save('site_name', $name);
        setting_save('mail_from_name', $name);
        foreach (['support_email', 'login_alert_email', 'security_alert_email'] as $k) {
            $v = trim((string) ($_POST[$k] ?? ''));
            setting_save($k, filter_var($v, FILTER_VALIDATE_EMAIL) ? $v : '');
        }
        $mimes = image_mimes() + ['image/x-icon' => 'ico', 'image/vnd.microsoft.icon' => 'ico'];
        $cd = db_rows('SELECT headerlogo, footerlogo, favicon FROM contactdetails WHERE id = 1');
        $cd = $cd ? $cd[0] : ['headerlogo' => '', 'footerlogo' => '', 'favicon' => ''];
        foreach (['headerlogo' => 'Logo', 'favicon' => 'App icon'] as $field => $label) {
            if (empty($_FILES[$field]['name'])) {
                continue;
            }
            $err = '';
            $new = store_upload($_FILES[$field], $storageDir, $mimes, 1024 * 1024, $err);
            if ($new === false) {
                flash('error', $label . ': ' . $err);
                safe_redirect($self);
            }
            if ($new) {
                delete_stored_file($storageDir, $cd[$field]);
                db_exec("UPDATE contactdetails SET $field = ? WHERE id = 1", 's', [$new]);
                if ($field === 'headerlogo') {
                    db_exec('UPDATE contactdetails SET footerlogo = ?, mobilelogo = ? WHERE id = 1', 'ss', [$new, $new]);
                }
                if ($field === 'favicon') {
                    // Browser tab icon and phone app icon.
                    $src = $storageDir . '/' . basename($new);
                    if (!build_app_icons($src) && strtolower(pathinfo($src, PATHINFO_EXTENSION)) === 'png') {
                        // No GD on this server: use the PNG as it is (browsers resize it).
                        foreach (['icon-192', 'icon-512', 'maskable-192', 'maskable-512', 'apple-touch-icon', 'favicon-32', 'favicon-96', 'favicon-192'] as $ic) {
                            @copy($src, PB_ROOT . '/assets/icons/' . $ic . '.png');
                        }
                    }
                }
            }
        }
        db_exec('UPDATE contactdetails SET companyname = ?, emailid = ? WHERE id = 1', 'ss', [$name, (string) setting('support_email')]);
        // The installed app (PWA) shows this name.
        $mf = PB_ROOT . '/manifest.json';
        $m = is_file($mf) ? json_decode((string) file_get_contents($mf), true) : null;
        if (is_array($m)) {
            $m['name'] = $name;
            $m['short_name'] = mb_strlen($name) > 12 ? mb_substr(explode(' ', $name)[0], 0, 12) : $name;
            $m['description'] = $name . ' – survey projects, vendors and leads.';
            @file_put_contents($mf, json_encode($m, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
        }
        log_activity('branding_saved');
        flash('success', 'Branding saved.');
    } elseif ($act === 'mail') {
        setting_save('mail_from', filter_var(trim((string) ($_POST['mail_from'] ?? '')), FILTER_VALIDATE_EMAIL) ?: '');
        setting_save('smtp_host', trim(input($_POST, 'smtp_host', 120)));
        setting_save('smtp_port', (string) max(1, min(65535, (int) ($_POST['smtp_port'] ?? 587))));
        setting_save('smtp_user', trim(input($_POST, 'smtp_user', 190)));
        if ((string) ($_POST['smtp_pass'] ?? '') !== '') {
            setting_save('smtp_pass', (string) $_POST['smtp_pass']);
        }
        setting_save('smtp_secure', in_array($_POST['smtp_secure'] ?? '', ['tls', 'ssl', 'none'], true) ? $_POST['smtp_secure'] : 'tls');
        log_activity('mail_settings_saved');
        if (!empty($_POST['send_test'])) {
            $to = (string) db_value('SELECT email FROM loginadmin WHERE id = ?', 'i', [current_user_id()]);
            $ok = pb_send_mail($to, 'Test mail from ' . setting('site_name'), '<p>Your mail settings work.</p>');
            flash($ok ? 'success' : 'error', $ok ? 'Saved. A test mail went to ' . $to . '.' : 'Saved, but the test mail failed: ' . rtrim($GLOBALS['pb_mail_error'] ?: 'check the settings', '.') . '.');
        } else {
            flash('success', 'Mail settings saved.');
        }
    }
    safe_redirect($self);
}

$cd = db_rows('SELECT headerlogo, favicon FROM contactdetails WHERE id = 1');
$cd = $cd ? $cd[0] : ['headerlogo' => '', 'favicon' => ''];
$lic = pb_license_state();
$info = pb_license_info();
include __DIR__ . '/header.php';
?>
<div class="page-content">
    <div class="container-fluid">
        <?php ui_title('Branding', 'Your own name, logo and e-mail settings. Your customers and partners only see your brand.'); ?>
        <div class="row g-3">
            <div class="col-lg-7">
                <div class="card mb-3"><div class="card-body">
                    <h5 class="fs-15 mb-3">Name and logo</h5>
                    <form method="post" enctype="multipart/form-data">
                        <input type="hidden" name="action" value="brand">
                        <div class="mb-3"><label class="form-label">Name of your dashboard</label><input type="text" name="site_name" class="form-control" maxlength="60" required value="<?= e(setting('site_name')) ?>"></div>
                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label">Logo <span class="text-muted small">(PNG/JPG/WebP, wide)</span></label>
                                <?php if ($cd['headerlogo'] !== '' && is_file(__DIR__ . '/storage/' . basename($cd['headerlogo']))): ?><div class="border rounded p-2 mb-2 text-center bg-light"><img src="<?= e(storage_url($cd['headerlogo'])) ?>" alt="" style="max-height:48px;max-width:100%"></div><?php endif; ?>
                                <input type="file" name="headerlogo" class="form-control" accept="image/*">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">App icon <span class="text-muted small">(square, 512×512)</span></label>
                                <div class="border rounded p-2 mb-2 text-center bg-light"><img src="<?= e(main_url()) ?>/assets/icons/icon-192.png?v=<?= (int) @filemtime(PB_ROOT . '/assets/icons/icon-192.png') ?>" alt="" style="height:48px"></div>
                                <input type="file" name="favicon" class="form-control" accept="image/*">
                            </div>
                        </div>
                        <div class="row g-3 mb-3">
                            <div class="col-md-4"><label class="form-label">Support e-mail</label><input type="email" name="support_email" class="form-control" value="<?= e(setting('support_email')) ?>"></div>
                            <div class="col-md-4"><label class="form-label">Login alerts to</label><input type="email" name="login_alert_email" class="form-control" value="<?= e(setting('login_alert_email')) ?>"></div>
                            <div class="col-md-4"><label class="form-label">Security alerts to</label><input type="email" name="security_alert_email" class="form-control" value="<?= e(setting('security_alert_email')) ?>"></div>
                        </div>
                        <button class="btn btn-primary"><i class="ri-save-3-line"></i> Save branding</button>
                    </form>
                </div></div>

                <div class="card mb-3"><div class="card-body">
                    <h5 class="fs-15 mb-1">E-mail sending</h5>
                    <p class="small text-muted">Used for password resets, alerts and project mails. Get these details from your e-mail or hosting provider.</p>
                    <form method="post" class="row g-2">
                        <input type="hidden" name="action" value="mail">
                        <div class="col-md-6"><label class="form-label small mb-1">From e-mail</label><input type="email" name="mail_from" class="form-control" value="<?= e(setting('mail_from')) ?>" placeholder="no-reply@yourdomain.com"></div>
                        <div class="col-md-6"><label class="form-label small mb-1">SMTP server</label><input type="text" name="smtp_host" class="form-control" value="<?= e(setting('smtp_host')) ?>" placeholder="smtp.yourdomain.com"></div>
                        <div class="col-md-3"><label class="form-label small mb-1">Port</label><input type="number" name="smtp_port" class="form-control" value="<?= e(setting('smtp_port')) ?>"></div>
                        <div class="col-md-3"><label class="form-label small mb-1">Security</label><select name="smtp_secure" class="form-select"><?php foreach (['tls' => 'TLS', 'ssl' => 'SSL', 'none' => 'None'] as $k => $l): ?><option value="<?= $k ?>"<?= setting('smtp_secure') === $k ? ' selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select></div>
                        <div class="col-md-6"><label class="form-label small mb-1">SMTP user</label><input type="text" name="smtp_user" class="form-control" value="<?= e(setting('smtp_user')) ?>" autocomplete="off"></div>
                        <div class="col-md-6"><label class="form-label small mb-1">SMTP password</label><input type="password" name="smtp_pass" class="form-control" placeholder="<?= setting('smtp_pass') !== '' ? '•••••••• (saved – leave empty to keep)' : '' ?>" autocomplete="new-password"></div>
                        <div class="col-12 d-flex flex-wrap gap-2 mt-2">
                            <button class="btn btn-primary"><i class="ri-save-3-line"></i> Save</button>
                            <button class="btn btn-soft-primary" name="send_test" value="1"><i class="ri-mail-send-line"></i> Save and send a test mail to me</button>
                        </div>
                    </form>
                </div></div>
            </div>
            <div class="col-lg-5">
                <div class="card mb-3"><div class="card-body">
                    <h5 class="fs-15 mb-2">License</h5>
                    <p class="mb-2"><?= $lic['ok'] ? '<span class="badge bg-success-subtle text-success"><i class="ri-check-line"></i> Active</span>' : '<span class="badge bg-danger-subtle text-danger">Not valid</span>' ?></p>
                    <p class="small mb-1"><span class="text-muted">License key:</span> <code><?= e((string) ($info['key'] ?? '')) ?></code></p>
                    <p class="small mb-1"><span class="text-muted">Licensed to:</span> <?= e((string) ($info['buyer'] ?? '')) ?></p>
                    <p class="small mb-1"><span class="text-muted">This website:</span> <?= e(pb_license_host() ?: 'this computer') ?></p>
                    <p class="small text-muted mb-0"><?= e($lic['message']) ?></p>
                </div></div>
            </div>
        </div>
    </div>
</div>
<?php include __DIR__ . '/footer.php'; ?>
