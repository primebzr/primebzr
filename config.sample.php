<?php
/**
 * PrimeBzr configuration template.
 *
 * Copy this file to config.php and fill in your values
 * (run.bat does this automatically for a local setup).
 * config.php is git-ignored and blocked from the web by .htaccess.
 */
return [
    // 'local' shows PHP errors on screen, 'production' hides them and only logs.
    'env'         => 'production',

    // Database
    'db_host'     => 'localhost',
    'db_port'     => 3306,
    'db_user'     => 'root',
    'db_pass'     => '',
    'db_name'     => 'polldesk',

    // Public URL of the main site, without trailing slash.
    // Leave empty to auto-detect (works for local / sub-folder installs).
    // Production: 'https://primebzr.com'
    'base_url'    => '',

    // Public URL of the partner panel, without trailing slash.
    // Leave empty to use <base_url>/partner.
    // Recommended: leave it empty. The partner panel then lives at https://primebzr.com/partner
    // (one domain = one SSL certificate, shared SEO and simpler cookies).
    'partner_url' => '',

    // E-mail settings (PHP mail()).
    'mail_from'   => 'connect@primebzr.com',
    // Receives "new payment submitted" notifications. Leave empty to disable.
    'admin_email' => '',

    // Session lifetime in seconds of inactivity before automatic logout.
    'session_idle_timeout' => 7200,
];
