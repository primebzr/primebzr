<?php
/**
 * Builds the ZIP of a sold copy (licensed edition) for one license: only the dashboard,
 * login and partner panel, no PrimeBzr website, brand, data, passwords or keys.
 */

/** A simple PNG (no GD needed): indigo tile with three white bars. */
function pb_png_icon($size, $maskable = false)
{
    $size = (int) $size;
    $raw = '';
    $r = $maskable ? 0 : $size * 0.22;
    $pad = $maskable ? $size * 0.30 : $size * 0.24;
    $inner = $size - 2 * $pad;
    $barW = $inner / 5;
    $bars = [[0, 0.45], [2, 0.75], [4, 1.0]]; // slot, height
    $bg = [79, 70, 229];
    for ($y = 0; $y < $size; $y++) {
        $raw .= "\0";
        for ($x = 0; $x < $size; $x++) {
            $in = true;
            if ($r > 0) {
                $cx = $x < $r ? $r : ($x > $size - 1 - $r ? $size - 1 - $r : $x);
                $cy = $y < $r ? $r : ($y > $size - 1 - $r ? $size - 1 - $r : $y);
                $in = ($x - $cx) * ($x - $cx) + ($y - $cy) * ($y - $cy) <= $r * $r;
            }
            if (!$in) {
                $raw .= "\0\0\0\0";
                continue;
            }
            $white = false;
            foreach ($bars as $b) {
                $x0 = $pad + $b[0] * $barW;
                $top = $pad + $inner * (1 - $b[1]);
                if ($x >= $x0 && $x < $x0 + $barW && $y >= $top && $y < $pad + $inner) {
                    $white = true;
                    break;
                }
            }
            $raw .= $white ? "\xFF\xFF\xFF\xFF" : chr($bg[0]) . chr($bg[1]) . chr($bg[2]) . "\xFF";
        }
    }
    $chunk = function ($type, $data) {
        return pack('N', strlen($data)) . $type . $data . pack('N', crc32($type . $data));
    };
    return "\x89PNG\r\n\x1a\n" . $chunk('IHDR', pack('NNCCCCC', $size, $size, 8, 6, 0, 0, 0))
        . $chunk('IDAT', gzcompress($raw, 9)) . $chunk('IEND', '');
}

/** favicon.ico holding one 32x32 PNG. */
function pb_ico_icon()
{
    $png = pb_png_icon(32);
    return pack('vvv', 0, 1, 1) . pack('CCCCvvVV', 32, 32, 0, 0, 1, 32, strlen($png), 22) . $png;
}

/** Is this file (path relative to the project, with /) part of a sold copy? */
function pb_package_wanted($rel, $partner)
{
    $rootFiles = ['app.php', 'cron.php', 'login.php', 'report.php', 'sw.js'];
    $rootDirs = ['api', 'assets', 'dashboard', 'includes'];
    if ($partner) {
        $rootDirs[] = 'partner';
    }
    $first = strpos($rel, '/') === false ? '' : substr($rel, 0, strpos($rel, '/'));
    if ($first === '') {
        return in_array($rel, $rootFiles, true);
    }
    if (!in_array($first, $rootDirs, true)) {
        return false;
    }
    foreach (['dashboard/superadmin/', 'assets/img/', 'assets/icons/'] as $dir) {
        if (strpos($rel, $dir) === 0) {
            return false;
        }
    }
    // Uploaded files (logos, pictures of PrimeBzr): only the folder guards go along.
    if (preg_match('#^(dashboard|partner)/storage/#', $rel)) {
        return (bool) preg_match('#/(\.htaccess|index\.(html|php))$#', $rel);
    }
    $skip = [
        'api/license.php',
        'dashboard/billing.php', 'dashboard/referrals.php', 'dashboard/support.php', 'dashboard/invoice.php',
        'dashboard/add-blogs.php', 'dashboard/edit-blog.php', 'dashboard/faqs.php', 'dashboard/add-contact-details.php',
        'dashboard/register.php', 'dashboard/login/register.php', 'dashboard/login/signup-start.php',
        'dashboard/function/razorpay.php', 'dashboard/function/razorpay-webhook.php', 'dashboard/function/paymentFunction.php',
        'dashboard/function/blogfunction.php', 'dashboard/function/seofunction.php', 'dashboard/function/contactdetailsfunction.php',
        'includes/package.php',
    ];
    if (!$partner) {
        $skip = array_merge($skip, ['dashboard/add-partner.php', 'dashboard/team.php', 'dashboard/edit-partner-permission.php', 'dashboard/function/partnerFunction.php']);
    }
    if (in_array($rel, $skip, true)) {
        return false;
    }
    return !preg_match('#(^|/)(\.git|\.github|\.vscode|node_modules)(/|$)|(^|/)\.(gitignore|DS_Store)$|\.(md|log|bak|zip)$#i', $rel);
}

/**
 * Writes the ZIP for license row $lic to a temp file and returns its path ('' on failure).
 * $mode 'update': the files of a dashboard update only (no installer, license, brand icons).
 */
function pb_package_build(array $lic, &$error = '', $mode = 'full', $version = '')
{
    $full = $mode !== 'update';
    if ($version === '') {
        $version = function_exists('pb_core_release') && pb_core_release() !== '' ? pb_core_release() : '0';
    }
    if (!class_exists('ZipArchive')) {
        $error = 'The PHP zip extension is missing on this server.';
        return '';
    }
    $partner = (int) $lic['partner'] === 1;
    $tmp = tempnam(sys_get_temp_dir(), 'pbzip');
    $zip = new ZipArchive();
    if ($tmp === false || $zip->open($tmp, ZipArchive::OVERWRITE) !== true) {
        $error = 'Cannot create the ZIP file.';
        return '';
    }
    $root = str_replace('\\', '/', realpath(PB_ROOT));
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS));
    foreach ($it as $file) {
        if (!$file->isFile()) {
            continue;
        }
        $rel = ltrim(substr(str_replace('\\', '/', $file->getPathname()), strlen($root)), '/');
        if (pb_package_wanted($rel, $partner)) {
            $zip->addFile($file->getPathname(), $rel);
        }
    }

    // Install files.
    foreach ($full ? ['install.php', 'index.php', '404.php'] : ['index.php', '404.php'] as $f) {
        $zip->addFile(PB_ROOT . '/setup/package/' . $f, $f);
    }
    $zip->addFromString('version.json', json_encode(['core' => $version]));
    // Windows files need CRLF line ends (cmd.exe misreads a .bat with LF only).
    foreach ($full ? ['setup.bat', 'README.txt'] : [] as $f) {
        $zip->addFromString($f, str_replace("\n", "\r\n", str_replace("\r\n", "\n", (string) file_get_contents(PB_ROOT . '/setup/package/' . $f))));
    }
    $zip->addFile(PB_ROOT . '/setup/package/local-url.php', 'setup/local-url.php');
    $zip->addFile(PB_ROOT . '/setup/router.php', 'setup/router.php');
    $deny = "Require all denied\n";
    foreach (['setup', 'logs', 'private'] as $d) {
        $zip->addFromString($d . '/.htaccess', is_file(PB_ROOT . '/' . $d . '/.htaccess') ? (string) file_get_contents(PB_ROOT . '/' . $d . '/.htaccess') : $deny);
    }
    // Tables only: none of the PrimeBzr rows (contact details, SEO, blogs).
    $schema = (string) file_get_contents(PB_ROOT . '/setup/schema.sql');
    $schema = preg_replace('/INSERT IGNORE INTO `[a-z_]+`.*?\);\r?\n(?=\s*(?:\r?\n|INSERT|ALTER|--|$))/s', '', $schema);
    $zip->addFromString('setup/schema.sql', $schema);

    // License of this copy.
    $full && $zip->addFromString('license.json', json_encode([
        'key' => $lic['lic_key'],
        'buyer' => $lic['buyer_name'],
        'partner' => $partner,
        'server' => rtrim(main_url(), '/'),
        'public_key' => pb_license_public_key(),
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));

    // Web server rules without the primebzr.com redirect.
    $ht = (string) file_get_contents(PB_ROOT . '/.htaccess');
    $ht = preg_replace('/\n    # --- 2\. One address.*?\[R=301,L\]\n/s', "\n", $ht);
    $zip->addFromString('.htaccess', $ht);
    $zip->addFromString('offline.html', str_replace('PrimeBzr', 'Dashboard', (string) file_get_contents(PB_ROOT . '/offline.html')));
    if (!$full) {
        if (!$zip->close()) {
            $error = 'Cannot finish the ZIP file.';
            @unlink($tmp);
            return '';
        }
        return $tmp;
    }
    $zip->addFromString('robots.txt', "User-agent: *\nDisallow: /\n");

    // Neutral app name and icons (the owner sets their own on the Branding page).
    $m = json_decode((string) file_get_contents(PB_ROOT . '/manifest.json'), true) ?: [];
    $m['name'] = 'Dashboard';
    $m['short_name'] = 'Dashboard';
    $m['description'] = 'Survey projects, vendors and leads.';
    $m['theme_color'] = '#4f46e5';
    if (!$partner && !empty($m['shortcuts'])) {
        $m['shortcuts'] = array_values(array_filter($m['shortcuts'], function ($s) {
            return strpos((string) ($s['url'] ?? ''), 'partner/') !== 0;
        }));
    }
    $zip->addFromString('manifest.json', json_encode($m, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    foreach (['icon-192.png' => [192, false], 'icon-512.png' => [512, false], 'maskable-192.png' => [192, true], 'maskable-512.png' => [512, true],
        'apple-touch-icon.png' => [180, true], 'favicon-32.png' => [32, false], 'favicon-96.png' => [96, false], 'favicon-192.png' => [192, false]] as $name => $o) {
        $zip->addFromString('assets/icons/' . $name, pb_png_icon($o[0], $o[1]));
    }
    $zip->addFromString('favicon.ico', pb_ico_icon());

    if (!$zip->close()) {
        $error = 'Cannot finish the ZIP file.';
        @unlink($tmp);
        return '';
    }
    return $tmp;
}
