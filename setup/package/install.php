<?php
/**
 * Install page of the dashboard (open it once in the browser: http://your-site/install.php).
 * Creates the database tables, your owner login and activates the license for this website.
 * It locks itself after a good install.
 */
define('PB_INSTALLING', true);
define('PB_SKIP_CSRF', true);
define('PB_ROOT_DIR', __DIR__);
error_reporting(E_ALL);
ini_set('display_errors', '0');
@set_time_limit(0);
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$lockFile = __DIR__ . '/private/installed.lock';
$info = is_file(__DIR__ . '/license.json') ? (json_decode((string) file_get_contents(__DIR__ . '/license.json'), true) ?: []) : [];
$licKey = (string) ($info['key'] ?? '');

function h($s)
{
    return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
}

function inst_url()
{
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    $dir = rtrim(str_replace('\\', '/', dirname((string) ($_SERVER['SCRIPT_NAME'] ?? '/install.php'))), '/');
    return ($https ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . $dir;
}

function inst_page($title, $body)
{
    echo '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex"><title>' . h($title) . '</title>'
        . '<style>*{box-sizing:border-box}body{margin:0;font:15px/1.5 system-ui,-apple-system,Segoe UI,Roboto,Arial,sans-serif;background:#f3f5f9;color:#1f2937}'
        . '.w{max-width:640px;margin:32px auto;padding:0 16px}.c{background:#fff;border-radius:12px;box-shadow:0 2px 12px rgba(0,0,0,.06);padding:24px;margin-bottom:16px}'
        . 'h1{font-size:22px;margin:0 0 4px}h2{font-size:16px;margin:0 0 12px}p.m{color:#6b7280;margin:0 0 16px}label{display:block;font-weight:600;font-size:13px;margin:10px 0 4px}'
        . 'input{width:100%;padding:10px 12px;border:1px solid #d1d5db;border-radius:8px;font:inherit}input:focus{outline:2px solid #6366f1;border-color:#6366f1}'
        . '.g{display:grid;grid-template-columns:1fr 1fr;gap:0 12px}@media(max-width:560px){.g{grid-template-columns:1fr}}'
        . '.b{display:inline-block;background:#4f46e5;color:#fff;border:0;border-radius:8px;padding:12px 22px;font:600 15px system-ui,sans-serif;cursor:pointer;text-decoration:none}'
        . '.e{background:#fef2f2;color:#991b1b;border:1px solid #fecaca;border-radius:8px;padding:10px 14px;margin-bottom:16px}.ok{background:#ecfdf5;color:#065f46;border:1px solid #a7f3d0;border-radius:8px;padding:10px 14px}'
        . 'small{color:#6b7280}code{background:#f3f4f6;padding:2px 6px;border-radius:4px}details summary{cursor:pointer;font-weight:600}</style></head><body><div class="w">' . $body . '</div></body></html>';
    exit;
}

if (is_file($lockFile)) {
    inst_page('Already installed', '<div class="c"><h1>Already installed</h1><p class="m">This dashboard is ready.</p><a class="b" href="' . h(inst_url()) . '/dashboard/login/">Open the login page</a></div>');
}
foreach (['mysqli', 'json', 'openssl'] as $ext) {
    if (!extension_loaded($ext)) {
        inst_page('Missing PHP part', '<div class="c"><h1>PHP needs the “' . h($ext) . '” extension</h1><p class="m">Turn it on in your hosting panel (PHP settings) and open this page again.</p></div>');
    }
}
if (version_compare(PHP_VERSION, '7.2', '<')) {
    inst_page('PHP too old', '<div class="c"><h1>PHP 7.2 or newer is needed</h1><p class="m">This server has PHP ' . h(PHP_VERSION) . '. Pick a newer PHP in your hosting panel.</p></div>');
}

session_start();
if (empty($_SESSION['inst_token'])) {
    $_SESSION['inst_token'] = bin2hex(random_bytes(16));
}
$host = strtolower(preg_replace('/:\d+$/', '', (string) ($_SERVER['HTTP_HOST'] ?? '')));
$isLocal = $host === '' || $host === 'localhost' || $host === '127.0.0.1' || $host === '::1' || $host === '[::1]' || preg_match('/\.(localhost|local|test)$/', $host)
    || (filter_var($host, FILTER_VALIDATE_IP) && !filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE));

$v = [
    'db_host' => 'localhost', 'db_port' => '3306', 'db_name' => '', 'db_user' => $isLocal ? 'root' : '', 'db_pass' => '',
    'site_name' => '', 'admin_name' => (string) ($info['buyer'] ?? ''), 'admin_email' => '', 'admin_pass' => '',
];
if ($isLocal) {
    $v['db_name'] = 'dashboard';
}
$errors = [];

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    foreach ($v as $k => $_) {
        $v[$k] = trim((string) ($_POST[$k] ?? ''));
    }
    $v['db_pass'] = (string) ($_POST['db_pass'] ?? '');
    $v['admin_pass'] = (string) ($_POST['admin_pass'] ?? '');
    $hasBackup = !empty($_FILES['backup']['tmp_name']) && is_uploaded_file($_FILES['backup']['tmp_name']);

    if (!hash_equals($_SESSION['inst_token'], (string) ($_POST['t'] ?? ''))) {
        $errors[] = 'The page was open too long. Please try again.';
    }
    if ($licKey === '') {
        $errors[] = 'license.json is missing. Please use the full ZIP you received.';
    }
    if (!preg_match('/^[A-Za-z0-9_\-]{1,64}$/', $v['db_name'])) {
        $errors[] = 'Database name: only letters, numbers, - and _.';
    }
    if ($v['db_user'] === '') {
        $errors[] = 'Please enter the database user.';
    }
    if (!$hasBackup) {
        if ($v['site_name'] === '') {
            $errors[] = 'Please enter the name of your dashboard.';
        }
        if (!filter_var($v['admin_email'], FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Please enter a valid login e-mail.';
        }
        if (strlen($v['admin_pass']) < 8) {
            $errors[] = 'The password needs at least 8 characters.';
        }
    } elseif (!empty($_FILES['backup']['error'])) {
        $errors[] = 'The backup file could not be uploaded (it may be bigger than this server allows: ' . h(ini_get('upload_max_filesize')) . ').';
    }

    $db = null;
    if (!$errors) {
        try {
            $db = new mysqli($v['db_host'], $v['db_user'], $v['db_pass'], '', (int) $v['db_port'] ?: 3306);
            $db->set_charset('utf8mb4');
            try {
                $db->query('CREATE DATABASE IF NOT EXISTS `' . $v['db_name'] . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci');
            } catch (Exception $e) {
                // Shared hosting: the database is made in the hosting panel; that is fine.
            }
            $db->select_db($v['db_name']);
            $stmt = $db->prepare('SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = ?');
            $stmt->bind_param('s', $v['db_name']);
            $stmt->execute();
            $n = (int) $stmt->get_result()->fetch_row()[0];
            $stmt->close();
            if ($n > 0) {
                $errors[] = 'The database “' . $v['db_name'] . '” is not empty. Please use a new, empty database.';
            }
        } catch (Exception $e) {
            $errors[] = 'Cannot connect to the database: ' . $e->getMessage();
        }
    }

    // A live website must have a valid license for this domain before anything is written.
    $licToken = null;
    if (!$errors && !$isLocal) {
        define('PB_ROOT', __DIR__);
        require_once __DIR__ . '/includes/license.php';
        $r = pb_license_call($licKey, pb_license_host());
        if (!$r || !pb_license_sig_ok($r['raw'], $r['sig'])) {
            $errors[] = 'The license server did not answer. Check that this server can reach the internet and try again.';
        } elseif (($r['payload']['status'] ?? '') !== 'active') {
            $st = (string) ($r['payload']['status'] ?? '');
            $errors[] = $st === 'wrong_domain'
                ? 'This license is already used on ' . h((string) ($r['payload']['domain'] ?? 'another website')) . '. Ask your provider to move it to ' . h(pb_license_host()) . '.'
                : ($st === 'blocked' ? 'This license has been switched off. Please contact your provider.' : 'The license key is not valid.');
        } else {
            $licToken = json_encode(['raw' => $r['raw'], 'sig' => $r['sig']]);
        }
    }

    if (!$errors) {
        if ($hasBackup) {
            if (!function_exists('pb_backup_import')) {
                if (!defined('PB_ROOT')) {
                    define('PB_ROOT', __DIR__);
                }
                require_once __DIR__ . '/includes/license.php';
            }
            $err = pb_backup_import($db, $_FILES['backup']['tmp_name']);
            if ($err !== '') {
                $errors[] = $err;
                try {
                    $res = $db->query('SHOW TABLES');
                    $db->query('SET FOREIGN_KEY_CHECKS=0');
                    while ($t = $res->fetch_row()) {
                        $db->query('DROP TABLE IF EXISTS `' . str_replace('`', '``', $t[0]) . '`');
                    }
                } catch (Exception $e) {
                }
            }
        }
    }

    if (!$errors) {
        $config = [
            'env' => 'production',
            'db_host' => $v['db_host'],
            'db_port' => (int) $v['db_port'] ?: 3306,
            'db_user' => $v['db_user'],
            'db_pass' => $v['db_pass'],
            'db_name' => $v['db_name'],
            'base_url' => '',
            'partner_url' => '',
            'mail_from' => '',
            'admin_email' => '',
            'session_idle_timeout' => 7200,
            'edition' => 'licensed',
        ];
        $php = "<?php\n/* Settings of this dashboard (written by install.php). Keep this file private. */\nreturn " . var_export($config, true) . ";\n";
        if (@file_put_contents(__DIR__ . '/config.php', $php) === false) {
            $errors[] = 'Cannot write config.php. Give the web server write access to this folder and try again.';
        }
    }

    if (!$errors) {
        $_SERVER['REQUEST_METHOD'] = 'GET'; // the dashboard core should not treat this as a form post
        require __DIR__ . '/dashboard/db.php'; // connects and creates every table (automatic update)
        if (setting('schema_version', '') !== PB_SCHEMA_VERSION) {
            require_once __DIR__ . '/includes/migrations.php';
            pb_migrate($conn, function ($m) {
            });
            setting_save('schema_version', PB_SCHEMA_VERSION);
        }
        $now = date('d-m-Y h:i:s A');
        if ($hasBackup) {
            // The old login keeps working. A new password can be set for an existing e-mail.
            if (filter_var($v['admin_email'], FILTER_VALIDATE_EMAIL) && strlen($v['admin_pass']) >= 8) {
                $hash = password_hash($v['admin_pass'], PASSWORD_DEFAULT);
                db_exec('UPDATE loginadmin SET password = ? WHERE email = ?', 'ss', [$hash, $v['admin_email']]);
            }
            $ownerEmail = (string) db_value('SELECT email FROM loginadmin WHERE id = ?', 'i', [(int) setting('license_owner')]);
        } else {
            $hash = password_hash($v['admin_pass'], PASSWORD_DEFAULT);
            db_exec('INSERT INTO loginadmin (name, email, password, role, status, created_at, timestamp, plan, plan_expires) VALUES (?, ?, ?, 2, 1, ?, ?, \'pro\', 2147483000)',
                'sssss', [$v['admin_name'] !== '' ? $v['admin_name'] : $v['site_name'], $v['admin_email'], $hash, $now, (string) time()]);
            $ownerId = (int) $conn->insert_id;
            db_exec("INSERT IGNORE INTO contactdetails (id, headerlogo, footerlogo, favicon, mobilelogo, companyname, contactperson, whatsappnumber, callnumber, emailid, googlelink, fblink, twitterlink, instalink, youtubelink, linkedinlink, address1, address2, disclaimer, brochure, created_at)
                VALUES (1, '', '', '', '', ?, ?, '', '', ?, '', '', '', '', '', '', '', '', '', '', ?)", 'ssss', [$v['site_name'], $v['admin_name'], $v['admin_email'], $now]);
            foreach ([
                'site_name' => $v['site_name'], 'mail_from_name' => $v['site_name'], 'support_email' => $v['admin_email'],
                'login_alert_email' => $v['admin_email'], 'security_alert_email' => $v['admin_email'],
                'registration_open' => '0', 'referral_enabled' => '0', 'trial_days' => '0', 'license_owner' => (string) $ownerId,
            ] as $k => $val) {
                setting_save($k, $val);
            }
            $ownerEmail = $v['admin_email'];
        }
        setting_save('lic_token', $licToken ?: '');
        setting_save('lic_try_at', '0');
        @mkdir(__DIR__ . '/private', 0755, true);
        @file_put_contents($lockFile, date('c') . "\n");
        @unlink(__FILE__);
        inst_page('Installed', '<div class="c"><h1>Your dashboard is ready</h1><p class="ok">Installed. Log in with <b>' . h($ownerEmail) . '</b>.</p>'
            . '<p class="m" style="margin-top:12px">Next: open <b>Branding</b> in the menu to add your logo and e-mail settings.</p>'
            . '<a class="b" href="' . h(inst_url()) . '/dashboard/login/">Open the login page</a></div>');
    }
}

$err = $errors ? '<div class="e">' . implode('<br>', array_map('h', $errors)) . '</div>' : '';
$f = function ($name, $label, $type = 'text', $extra = '') use ($v) {
    return '<label for="' . $name . '">' . $label . '</label><input id="' . $name . '" type="' . $type . '" name="' . $name . '" value="' . ($type === 'password' ? '' : h($v[$name])) . '" ' . $extra . '>';
};
inst_page('Install your dashboard', '<div class="c"><h1>Install your dashboard</h1><p class="m">' . ($isLocal
        ? 'You are installing on this computer. You can move it to your website later with a backup.'
        : 'Installing on <b>' . h($host) . '</b>. Your license will be linked to this website.') . '</p>' . $err
    . '<form method="post" enctype="multipart/form-data"><input type="hidden" name="t" value="' . h($_SESSION['inst_token']) . '">'
    . '<h2>1. Database</h2><small>' . ($isLocal ? 'XAMPP: user <code>root</code>, no password. The database is made for you.' : 'Make an empty MySQL database in your hosting panel and enter its details.') . '</small>'
    . '<div class="g"><div>' . $f('db_host', 'Server') . '</div><div>' . $f('db_port', 'Port', 'number') . '</div>'
    . '<div>' . $f('db_name', 'Database name', 'text', 'required') . '</div><div>' . $f('db_user', 'User', 'text', 'required autocomplete="off"') . '</div></div>'
    . $f('db_pass', 'Password', 'password', 'autocomplete="new-password"')
    . '<h2 style="margin-top:22px">2. Your dashboard</h2>'
    . $f('site_name', 'Name of your dashboard (shown to your team and partners)', 'text', 'maxlength="60"')
    . '<div class="g"><div>' . $f('admin_name', 'Your name') . '</div><div>' . $f('admin_email', 'Login e-mail', 'email', 'autocomplete="username"') . '</div></div>'
    . $f('admin_pass', 'Login password (8+ characters)', 'password', 'autocomplete="new-password" minlength="8"')
    . '<details style="margin-top:18px"><summary>Bring my data (backup file)</summary><small>Pick a backup downloaded from the Backup page of your other copy. Your old logins keep working; the name and login fields above are then not needed.</small>'
    . '<input type="file" name="backup" accept=".sql" style="margin-top:8px"></details>'
    . '<p style="margin:18px 0 4px"><small>License key: <code>' . h($licKey ?: 'missing') . '</code></small></p>'
    . '<button class="b" type="submit" style="margin-top:12px">Install</button></form></div>');
