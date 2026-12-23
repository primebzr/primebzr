<?php
/**
 * Database migrations shared by setup/migrate.php (CLI) and the automatic update in includes/core.php.
 * Every step checks first, so running it again changes nothing.
 */

if (!function_exists('column_exists')) {
function column_exists(mysqli $db, $table, $column)
{
    $stmt = $db->prepare('SELECT 1 FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?');
    $stmt->bind_param('ss', $table, $column);
    $stmt->execute();
    $stmt->store_result();
    $ok = $stmt->num_rows > 0;
    $stmt->close();
    return $ok;
}

function index_exists(mysqli $db, $table, $index)
{
    $stmt = $db->prepare('SELECT 1 FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = ? AND index_name = ?');
    $stmt->bind_param('ss', $table, $index);
    $stmt->execute();
    $stmt->store_result();
    $ok = $stmt->num_rows > 0;
    $stmt->close();
    return $ok;
}
}

/** Applies all migrations. $out receives progress messages. */
function pb_migrate(mysqli $db, $out)
{
    // 0. Tables that exist in schema.sql but are missing in this database (older installs).
    $schema = (string) file_get_contents(dirname(__DIR__) . '/setup/schema.sql');
    if (preg_match_all('/CREATE TABLE IF NOT EXISTS `([a-z_]+)` \(.*?\) ENGINE=[^;]+;/s', $schema, $creates, PREG_SET_ORDER)) {
        foreach ($creates as $c) {
            $table = $c[1];
            $stmt = $db->prepare('SELECT 1 FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ?');
            $stmt->bind_param('s', $table);
            $stmt->execute();
            $stmt->store_result();
            $exists = $stmt->num_rows > 0;
            $stmt->close();
            if ($exists) {
                continue;
            }
            $db->query($c[0]);
            $q = preg_quote($table, '/');
            if (preg_match_all('/ALTER TABLE `' . $q . '`\s+(?:ADD|MODIFY)[^;]+;/s', $schema, $alters)) {
                foreach ($alters[0] as $sql) {
                    $db->query($sql);
                }
            }
            if (preg_match('/INSERT IGNORE INTO `' . $q . '`.*?\);\r?\n(?=\s*(?:\r?\n|INSERT|ALTER|--|$))/s', $schema, $ins)) {
                $db->query($ins[0]);
            }
            $out("Created missing table $table.");
        }
    }

    // 0b. Columns that exist in schema.sql but are missing in this database (older installs).
    foreach ($creates ?? [] as $c) {
        $table = $c[1];
        if (!preg_match_all('/^\s*`([A-Za-z_]+)`\s+([^\r\n]+?),?\r?$/m', $c[0], $cols, PREG_SET_ORDER)) {
            continue;
        }
        foreach ($cols as $col) {
            list(, $name, $definition) = $col;
            if (column_exists($db, $table, $name)) {
                continue;
            }
            $definition = rtrim($definition, ',');
            // NOT NULL columns get an empty default so existing rows stay valid.
            if (stripos($definition, 'NOT NULL') !== false && stripos($definition, 'DEFAULT') === false && !preg_match('/^(text|longtext|mediumtext)/i', $definition)) {
                $definition .= preg_match('/^(int|tinyint|bigint|decimal|float|double)/i', $definition) ? ' DEFAULT 0' : " DEFAULT ''";
            }
            if (preg_match('/^(text|longtext|mediumtext)/i', $definition)) {
                $definition = preg_replace('/NOT NULL/i', 'NULL', $definition);
            }
            $db->query("ALTER TABLE `$table` ADD COLUMN `$name` $definition");
            $out("Added column $table.$name.");
            // Old installs stored the registration time in a misspelled column.
            if ($table === 'loginadmin' && $name === 'timestamp' && column_exists($db, 'loginadmin', 'timestemp')) {
                $db->query('UPDATE loginadmin SET `timestamp` = `timestemp` WHERE `timestamp` = \'\'');
            }
        }
    }

    // 0c. Extra legacy columns (not in schema.sql) must not block inserts: make them nullable.
    foreach ($creates ?? [] as $c) {
        $table = $c[1];
        $stmt = $db->prepare("SELECT column_name, column_type FROM information_schema.columns
            WHERE table_schema = DATABASE() AND table_name = ? AND is_nullable = 'NO' AND column_default IS NULL AND extra NOT LIKE '%auto_increment%'");
        $stmt->bind_param('s', $table);
        $stmt->execute();
        foreach ($stmt->get_result()->fetch_all(MYSQLI_NUM) as $legacy) {
            if (strpos($c[0], '`' . $legacy[0] . '`') === false) {
                $db->query("ALTER TABLE `$table` MODIFY `{$legacy[0]}` {$legacy[1]} NULL");
                $out("Made legacy column $table.{$legacy[0]} nullable.");
            }
        }
        $stmt->close();
    }

    // 1. Login / reset rate limiting.
    $db->query('CREATE TABLE IF NOT EXISTS `login_attempts` (
        `id` int(11) NOT NULL AUTO_INCREMENT,
        `attempt_key` char(64) NOT NULL,
        `attempted_at` int(11) NOT NULL,
        PRIMARY KEY (`id`),
        KEY `attempt_key_time` (`attempt_key`, `attempted_at`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci');

    // 2. Indexes used by the survey redirect flow and reports.
    $indexes = [
        ['assign', 'idx_assign_link', '(`project_link_id`, `login_id`)'],
        ['assign', 'idx_assign_pid_ip', '(`pid`(32), `ip`(64), `login_id`)'],
        ['assign', 'idx_assign_vendor', '(`vendor_id`(32), `login_id`)'],
        ['surveylinks', 'idx_surveylinks_pid', '(`pid`(32), `login_id`)'],
        ['redirecturl', 'idx_redirect_link', '(`project_link_id`, `vendor_id`(32), `login_id`)'],
        ['password_resets', 'idx_reset_email', '(`email`(191))'],
        ['project', 'idx_project_owner', '(`login_id`, `id`)'],
        ['vendors', 'idx_vendor_owner', '(`login_id`, `id`)'],
        ['permission', 'idx_permission_owner', '(`login_id`)'],
        ['redirecturl', 'idx_redirect_owner', '(`login_id`, `vendor_id`(32))'],
        ['payments', 'idx_payment_email', '(`email`(191))'],
        ['payments', 'idx_payment_status', '(`status`, `id`)'],
        ['loginadmin', 'idx_user_role', '(`role`, `id`)'],
    ];
    foreach ($indexes as $ix) {
        list($table, $name, $cols) = $ix;
        if (!index_exists($db, $table, $name)) {
            $db->query("ALTER TABLE `$table` ADD INDEX `$name` $cols");
            $out("Added index $name on $table.");
        }
    }

    // 3. Site settings editable by the superadmin (key / value).
    $db->query('CREATE TABLE IF NOT EXISTS `settings` (
        `k` varchar(100) NOT NULL,
        `v` mediumtext NULL,
        PRIMARY KEY (`k`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci');

    // 4. Activity log (who did what, when, from where).
    $db->query('CREATE TABLE IF NOT EXISTS `activity_log` (
        `id` int(11) NOT NULL AUTO_INCREMENT,
        `user_id` int(11) NOT NULL DEFAULT 0,
        `actor_id` int(11) NOT NULL DEFAULT 0,
        `partner_id` varchar(64) NOT NULL DEFAULT \'\',
        `action` varchar(100) NOT NULL,
        `details` text NULL,
        `ip` varchar(64) NOT NULL DEFAULT \'\',
        `user_agent` varchar(255) NOT NULL DEFAULT \'\',
        `created_at` int(11) NOT NULL,
        PRIMARY KEY (`id`),
        KEY `idx_activity_user` (`user_id`, `created_at`),
        KEY `idx_activity_time` (`created_at`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci');

    // 5. One-time login tokens (superadmin "login as" into the partner panel).
    $db->query('CREATE TABLE IF NOT EXISTS `login_tokens` (
        `token_hash` char(64) NOT NULL,
        `partner_id` varchar(64) NOT NULL,
        `actor_id` int(11) NOT NULL,
        `expires_at` int(11) NOT NULL,
        PRIMARY KEY (`token_hash`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci');

    // Support inbox: customer questions and the replies.
    $db->query('CREATE TABLE IF NOT EXISTS `support_tickets` (
        `id` int(11) NOT NULL AUTO_INCREMENT,
        `user_id` int(11) NOT NULL,
        `subject` varchar(190) NOT NULL,
        `category` varchar(30) NOT NULL DEFAULT \'general\',
        `status` varchar(12) NOT NULL DEFAULT \'open\',
        `last_by` varchar(10) NOT NULL DEFAULT \'customer\',
        `created_at` int(11) NOT NULL,
        `updated_at` int(11) NOT NULL,
        PRIMARY KEY (`id`),
        KEY `idx_ticket_user` (`user_id`, `updated_at`),
        KEY `idx_ticket_status` (`status`, `updated_at`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci');
    $db->query('CREATE TABLE IF NOT EXISTS `support_messages` (
        `id` int(11) NOT NULL AUTO_INCREMENT,
        `ticket_id` int(11) NOT NULL,
        `user_id` int(11) NOT NULL,
        `is_staff` tinyint(1) NOT NULL DEFAULT 0,
        `body` text NOT NULL,
        `created_at` int(11) NOT NULL,
        PRIMARY KEY (`id`),
        KEY `idx_msg_ticket` (`ticket_id`, `id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci');

    // Messages sent from the public contact page.
    $db->query('CREATE TABLE IF NOT EXISTS `website_enquiries` (
        `id` int(11) NOT NULL AUTO_INCREMENT,
        `name` varchar(120) NOT NULL,
        `email` varchar(190) NOT NULL,
        `company` varchar(190) NOT NULL DEFAULT \'\',
        `phone` varchar(40) NOT NULL DEFAULT \'\',
        `topic` varchar(40) NOT NULL DEFAULT \'general\',
        `message` text NOT NULL,
        `ip` varchar(64) NOT NULL DEFAULT \'\',
        `status` varchar(12) NOT NULL DEFAULT \'new\',
        `created_at` int(11) NOT NULL,
        PRIMARY KEY (`id`),
        KEY `idx_enq_status` (`status`, `created_at`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci');

    // Super Admin "Claude Help": problems / change requests for Claude to fix.
    $db->query('CREATE TABLE IF NOT EXISTS `claude_help` (
        `id` int(11) NOT NULL AUTO_INCREMENT,
        `title` varchar(160) NOT NULL,
        `body` text NOT NULL,
        `page_url` varchar(255) NOT NULL DEFAULT \'\',
        `priority` varchar(10) NOT NULL DEFAULT \'normal\',
        `status` varchar(12) NOT NULL DEFAULT \'open\',
        `files` text NULL,
        `claude_note` text NULL,
        `created_by` int(11) NOT NULL DEFAULT 0,
        `created_at` int(11) NOT NULL,
        `updated_at` int(11) NOT NULL DEFAULT 0,
        `fixed_at` int(11) NOT NULL DEFAULT 0,
        PRIMARY KEY (`id`),
        KEY `idx_ch_status` (`status`, `id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci');

    // 6. Plans, profile and login info on accounts; status on projects.
    $newColumns = [
        ['loginadmin', 'plan', "varchar(20) NOT NULL DEFAULT 'free'"],
        ['loginadmin', 'plan_expires', 'int(11) NOT NULL DEFAULT 0'],
        ['loginadmin', 'phone', "varchar(30) NOT NULL DEFAULT ''"],
        ['loginadmin', 'company', "varchar(255) NOT NULL DEFAULT ''"],
        ['loginadmin', 'last_login', 'int(11) NOT NULL DEFAULT 0'],
        ['loginadmin', 'last_ip', "varchar(64) NOT NULL DEFAULT ''"],
        ['project', 'status', "varchar(20) NOT NULL DEFAULT 'live'"],
        ['payments', 'amount', 'int(11) NOT NULL DEFAULT 0'],
        ['blogs', 'category', "varchar(60) NOT NULL DEFAULT ''"],
        ['blogs', 'excerpt', "varchar(320) NOT NULL DEFAULT ''"],
        ['blogs', 'keywords', "varchar(255) NOT NULL DEFAULT ''"],
        ['blogs', 'read_minutes', 'int(11) NOT NULL DEFAULT 0'],
        // Numeric times (unix seconds) so reports can filter by date using an index.
        ['assign', 'created_ts', 'int(11) NOT NULL DEFAULT 0'],
        ['assign', 'updated_ts', 'int(11) NOT NULL DEFAULT 0'],
        ['project', 'created_ts', 'int(11) NOT NULL DEFAULT 0'],
        // Regional settings of an account (country, time zone, formats, currencies).
        ['loginadmin', 'country', "char(2) NOT NULL DEFAULT ''"],
        ['loginadmin', 'timezone', "varchar(64) NOT NULL DEFAULT ''"],
        ['loginadmin', 'date_format', "varchar(20) NOT NULL DEFAULT ''"],
        ['loginadmin', 'time_format', "varchar(4) NOT NULL DEFAULT ''"],
        ['loginadmin', 'currency', "char(3) NOT NULL DEFAULT ''"],
        ['loginadmin', 'cpi_currency', "char(3) NOT NULL DEFAULT 'USD'"],
        ['payments', 'currency', "char(3) NOT NULL DEFAULT 'INR'"],
        ['payments', 'country', "char(2) NOT NULL DEFAULT ''"],
        // Two-step login (authenticator app): secret, hashed backup codes, last used time step, date turned on.
        ['loginadmin', 'totp_secret', "varchar(64) NOT NULL DEFAULT ''"],
        ['loginadmin', 'totp_backup', "text NULL"],
        ['loginadmin', 'totp_last', "int NOT NULL DEFAULT 0"],
        ['loginadmin', 'totp_on', "int NOT NULL DEFAULT 0"],
        // Two-step login (authenticator app): secret, hashed backup codes, last used time step, date turned on.
        ['permission', 'totp_secret', "varchar(64) NOT NULL DEFAULT ''"],
        ['permission', 'totp_backup', "text NULL"],
        ['permission', 'totp_last', "int NOT NULL DEFAULT 0"],
        ['permission', 'totp_on', "int NOT NULL DEFAULT 0"],
        // Pro features: account preferences (JSON), referral code, API key, client share links, online payments.
        ['loginadmin', 'prefs', 'text NULL'],
        ['loginadmin', 'ref_code', "varchar(16) NOT NULL DEFAULT ''"],
        ['loginadmin', 'referred_by', 'int(11) NOT NULL DEFAULT 0'],
        ['loginadmin', 'api_key_hash', "char(64) NOT NULL DEFAULT ''"],
        ['loginadmin', 'api_key_hint', "varchar(16) NOT NULL DEFAULT ''"],
        ['project', 'share_token', "varchar(40) NOT NULL DEFAULT ''"],
        ['payments', 'gateway', "varchar(20) NOT NULL DEFAULT ''"],
        ['payments', 'order_id', "varchar(64) NOT NULL DEFAULT ''"],
    ];
    foreach ($newColumns as $nc) {
        list($table, $name, $definition) = $nc;
        if (!column_exists($db, $table, $name)) {
            $db->query("ALTER TABLE `$table` ADD COLUMN `$name` $definition");
            $out("Added column $table.$name.");
            if ($table === 'loginadmin' && $name === 'plan') {
                // Existing confirmed payments keep their plan until it expires.
                $res = $db->query('SELECT email, plan, timestamp FROM payments WHERE status = 1 ORDER BY id');
                while ($p = $res->fetch_assoc()) {
                    $len = strtolower($p['plan']) === 'pro' ? 365 : 30;
                    $exp = (int) $p['timestamp'] + $len * 86400;
                    if ($exp > time()) {
                        $stmt = $db->prepare('UPDATE loginadmin SET plan = ?, plan_expires = GREATEST(plan_expires, ?) WHERE email = ?');
                        $plan = strtolower($p['plan']);
                        $stmt->bind_param('sis', $plan, $exp, $p['email']);
                        $stmt->execute();
                        $stmt->close();
                    }
                }
            }
        }
    }
    if (!index_exists($db, 'loginadmin', 'email')) {
        try {
            $db->query('ALTER TABLE `loginadmin` ADD UNIQUE KEY `email` (`email`)');
            $out('Added unique index on loginadmin.email.');
        } catch (mysqli_sql_exception $e) {
            $out('Note: duplicate e-mails in loginadmin, unique index not added.');
        }
    }

    // Pro features: webhook deliveries, one-time alerts, referrals.
    $db->query('CREATE TABLE IF NOT EXISTS `webhook_queue` (
        `id` int(11) NOT NULL AUTO_INCREMENT,
        `user_id` int(11) NOT NULL,
        `event` varchar(40) NOT NULL,
        `url` varchar(500) NOT NULL,
        `payload` text NOT NULL,
        `status` varchar(10) NOT NULL DEFAULT \'pending\',
        `attempts` int(11) NOT NULL DEFAULT 0,
        `next_at` int(11) NOT NULL DEFAULT 0,
        `last_code` int(11) NOT NULL DEFAULT 0,
        `last_error` varchar(255) NOT NULL DEFAULT \'\',
        `created_at` int(11) NOT NULL,
        PRIMARY KEY (`id`),
        KEY `idx_wh_due` (`status`, `next_at`),
        KEY `idx_wh_user` (`user_id`, `id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci');
    $db->query('CREATE TABLE IF NOT EXISTS `alert_log` (
        `user_id` int(11) NOT NULL,
        `akey` varchar(120) NOT NULL,
        `sent_at` int(11) NOT NULL,
        PRIMARY KEY (`user_id`, `akey`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci');
    $db->query('CREATE TABLE IF NOT EXISTS `mail_log` (
        `id` int(11) NOT NULL AUTO_INCREMENT,
        `created_at` int(11) NOT NULL,
        `to_email` varchar(255) NOT NULL,
        `user_id` int(11) NOT NULL DEFAULT 0,
        `mtype` varchar(30) NOT NULL DEFAULT \'other\',
        `subject` varchar(255) NOT NULL DEFAULT \'\',
        `body` mediumtext NOT NULL,
        `status` varchar(10) NOT NULL DEFAULT \'sent\',
        `error` varchar(255) NOT NULL DEFAULT \'\',
        `resent_of` int(11) NOT NULL DEFAULT 0,
        `sent_by` int(11) NOT NULL DEFAULT 0,
        PRIMARY KEY (`id`),
        KEY `idx_mail_time` (`created_at`),
        KEY `idx_mail_type` (`mtype`, `created_at`),
        KEY `idx_mail_status` (`status`, `id`),
        KEY `idx_mail_to` (`to_email`(64))
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci');
    $db->query('CREATE TABLE IF NOT EXISTS `referrals` (
        `id` int(11) NOT NULL AUTO_INCREMENT,
        `referrer_id` int(11) NOT NULL,
        `referred_id` int(11) NOT NULL,
        `status` varchar(12) NOT NULL DEFAULT \'joined\',
        `reward_days` int(11) NOT NULL DEFAULT 0,
        `created_at` int(11) NOT NULL,
        `rewarded_at` int(11) NOT NULL DEFAULT 0,
        PRIMARY KEY (`id`),
        UNIQUE KEY `uq_ref_referred` (`referred_id`),
        KEY `idx_ref_referrer` (`referrer_id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci');
    foreach ([['loginadmin', 'idx_user_apikey', '(`api_key_hash`)'], ['loginadmin', 'idx_user_refcode', '(`ref_code`)'], ['project', 'idx_project_share', '(`share_token`)'], ['payments', 'idx_payment_order', '(`order_id`)']] as $ix) {
        if (column_exists($db, $ix[0], trim(explode('`', $ix[2])[1])) && !index_exists($db, $ix[0], $ix[1])) {
            $db->query("ALTER TABLE `{$ix[0]}` ADD INDEX `{$ix[1]}` {$ix[2]}");
            $out("Added index {$ix[1]} on {$ix[0]}.");
        }
    }

    // One collation for every table, so joins between tables (payments <-> loginadmin etc.) never fail.
    $res = $db->query("SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_TYPE = 'BASE TABLE' AND TABLE_COLLATION <> 'utf8mb4_general_ci'");
    foreach ($res->fetch_all() as $t) {
        $db->query('ALTER TABLE `' . str_replace('`', '', $t[0]) . '` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci');
        $out('Converted ' . $t[0] . ' to utf8mb4_general_ci.');
    }

    // Fill the numeric times of older rows (legacy text dates are India time), in batches.
    $db->query("SET time_zone = '+05:30'");
    do {
        $db->query("UPDATE assign SET created_ts = COALESCE(UNIX_TIMESTAMP(STR_TO_DATE(created_at, '%d-%m-%Y %r')), 0)
            WHERE created_ts = 0 AND created_at <> '' LIMIT 20000");
        $done = $db->affected_rows;
    } while ($done > 0 && $done === 20000);
    $db->query("UPDATE assign SET updated_ts = COALESCE(UNIX_TIMESTAMP(STR_TO_DATE(updated_at, '%d-%m-%Y %r')), 0)
        WHERE updated_ts = 0 AND updated_at <> '' AND result > 0");
    $db->query("UPDATE project SET created_ts = COALESCE(UNIX_TIMESTAMP(STR_TO_DATE(created_at, '%d-%m-%Y %r')), 0)
        WHERE created_ts = 0 AND created_at <> ''");
    $db->query("SET time_zone = SYSTEM");
    foreach ([
        // Covering indexes: dashboard counts and charts are answered from the index alone (fast with millions of leads).
        ['assign', 'idx_assign_owner_cover', '(`login_id`, `created_ts`, `result`, `project_link_id`, `vendor_id`, `pid`)'],
        ['assign', 'idx_assign_owner_res2', '(`login_id`, `result`, `created_ts`, `project_link_id`)'],
        ['assign', 'idx_assign_owner_pid', '(`login_id`, `pid`, `result`, `vendor_id`)'],
        ['assign', 'idx_assign_time_cov', '(`created_ts`, `result`, `login_id`)'],
    ] as $ix) {
        if (!index_exists($db, $ix[0], $ix[1])) {
            $db->query("ALTER TABLE `{$ix[0]}` ADD INDEX `{$ix[1]}` {$ix[2]}");
            $out("Added index {$ix[1]} on {$ix[0]}.");
        }
    }
    // Older, narrower indexes that the covering ones above replace.
    foreach (['idx_assign_owner_time', 'idx_assign_owner_result', 'idx_assign_time', 'idx_assign_time_res'] as $old) {
        if (index_exists($db, 'assign', $old) && index_exists($db, 'assign', 'idx_assign_owner_cover') && index_exists($db, 'assign', 'idx_assign_owner_res2') && index_exists($db, 'assign', 'idx_assign_time_cov')) {
            $db->query("ALTER TABLE `assign` DROP INDEX `$old`");
            $out("Removed old index $old.");
        }
    }
    // Sold copies of the dashboard (Super Admin > Licenses) and the website each one is tied to.
    $db->query('CREATE TABLE IF NOT EXISTS `licenses` (
        `id` int(11) NOT NULL AUTO_INCREMENT,
        `lic_key` varchar(32) NOT NULL,
        `buyer_name` varchar(150) NOT NULL DEFAULT \'\',
        `buyer_email` varchar(190) NOT NULL DEFAULT \'\',
        `buyer_phone` varchar(40) NOT NULL DEFAULT \'\',
        `domain` varchar(190) NOT NULL DEFAULT \'\',
        `partner` tinyint(1) NOT NULL DEFAULT 1,
        `status` varchar(10) NOT NULL DEFAULT \'active\',
        `notes` text NULL,
        `created_at` int(11) NOT NULL,
        `created_by` int(11) NOT NULL DEFAULT 0,
        `activated_at` int(11) NOT NULL DEFAULT 0,
        `last_check_at` int(11) NOT NULL DEFAULT 0,
        `last_domain` varchar(190) NOT NULL DEFAULT \'\',
        `last_ip` varchar(64) NOT NULL DEFAULT \'\',
        `downloads` int(11) NOT NULL DEFAULT 0,
        PRIMARY KEY (`id`),
        UNIQUE KEY `uq_lic_key` (`lic_key`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci');
    if (!column_exists($db, 'licenses', 'last_version')) {
        $db->query("ALTER TABLE `licenses` ADD `last_version` varchar(20) NOT NULL DEFAULT ''");
        $out('Added licenses.last_version.');
    }
    // Plugin store for sold copies: the plugins, who owns which (forever or until a date) and Razorpay orders.
    $db->query('CREATE TABLE IF NOT EXISTS `plugins` (
        `id` int(11) NOT NULL AUTO_INCREMENT,
        `slug` varchar(40) NOT NULL,
        `name` varchar(80) NOT NULL,
        `summary` varchar(200) NOT NULL DEFAULT \'\',
        `description` text NULL,
        `icon` varchar(120) NOT NULL DEFAULT \'\',
        `price` int(11) NOT NULL DEFAULT 0,
        `price_type` varchar(10) NOT NULL DEFAULT \'free\',
        `version` varchar(20) NOT NULL DEFAULT \'\',
        `file` varchar(120) NOT NULL DEFAULT \'\',
        `sha256` char(64) NOT NULL DEFAULT \'\',
        `size` int(11) NOT NULL DEFAULT 0,
        `status` varchar(10) NOT NULL DEFAULT \'draft\',
        `sort_order` int(11) NOT NULL DEFAULT 0,
        `downloads` int(11) NOT NULL DEFAULT 0,
        `created_at` int(11) NOT NULL,
        `updated_at` int(11) NOT NULL DEFAULT 0,
        PRIMARY KEY (`id`),
        UNIQUE KEY `uq_plugin_slug` (`slug`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci');
    $db->query('CREATE TABLE IF NOT EXISTS `plugin_grants` (
        `id` int(11) NOT NULL AUTO_INCREMENT,
        `license_id` int(11) NOT NULL,
        `plugin_id` int(11) NOT NULL,
        `expires_at` int(11) NOT NULL DEFAULT 0,
        `created_at` int(11) NOT NULL,
        `updated_at` int(11) NOT NULL DEFAULT 0,
        PRIMARY KEY (`id`),
        UNIQUE KEY `uq_grant` (`license_id`, `plugin_id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci');
    $db->query('CREATE TABLE IF NOT EXISTS `plugin_orders` (
        `id` int(11) NOT NULL AUTO_INCREMENT,
        `license_id` int(11) NOT NULL,
        `plugin_id` int(11) NOT NULL,
        `order_id` varchar(64) NOT NULL,
        `payment_id` varchar(64) NOT NULL DEFAULT \'\',
        `amount` int(11) NOT NULL DEFAULT 0,
        `price_type` varchar(10) NOT NULL DEFAULT \'once\',
        `status` varchar(10) NOT NULL DEFAULT \'started\',
        `created_at` int(11) NOT NULL,
        `paid_at` int(11) NOT NULL DEFAULT 0,
        PRIMARY KEY (`id`),
        UNIQUE KEY `uq_plugin_order` (`order_id`),
        KEY `idx_po_license` (`license_id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci');
    // Plugin store extras: screenshots, buyer reviews and invoices of store sales.
    if (!column_exists($db, 'plugins', 'screenshots')) {
        $db->query('ALTER TABLE `plugins` ADD `screenshots` text NULL');
        $out('Added plugins.screenshots.');
    }
    $db->query('CREATE TABLE IF NOT EXISTS `plugin_reviews` (
        `id` int(11) NOT NULL AUTO_INCREMENT,
        `license_id` int(11) NOT NULL,
        `plugin_id` int(11) NOT NULL,
        `stars` tinyint(1) NOT NULL DEFAULT 5,
        `body` text NULL,
        `status` varchar(10) NOT NULL DEFAULT \'show\',
        `created_at` int(11) NOT NULL,
        `updated_at` int(11) NOT NULL DEFAULT 0,
        PRIMARY KEY (`id`),
        UNIQUE KEY `uq_review` (`license_id`, `plugin_id`),
        KEY `idx_review_plugin` (`plugin_id`, `status`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci');
    $db->query('CREATE TABLE IF NOT EXISTS `store_invoices` (
        `id` int(11) NOT NULL AUTO_INCREMENT,
        `number` varchar(30) NOT NULL DEFAULT \'\',
        `license_id` int(11) NOT NULL,
        `plugin_order_id` int(11) NOT NULL DEFAULT 0,
        `item` varchar(200) NOT NULL,
        `amount` int(11) NOT NULL DEFAULT 0,
        `paid_via` varchar(40) NOT NULL DEFAULT \'\',
        `ref` varchar(80) NOT NULL DEFAULT \'\',
        `note` varchar(300) NOT NULL DEFAULT \'\',
        `token` char(32) NOT NULL,
        `created_at` int(11) NOT NULL,
        `created_by` int(11) NOT NULL DEFAULT 0,
        PRIMARY KEY (`id`),
        KEY `idx_inv_license` (`license_id`),
        KEY `idx_inv_number` (`number`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci');
    // Invoices for any sale (Super Admin > Invoices): who it is for, several lines, date, paid or not.
    foreach ([
        'user_id' => 'int(11) NOT NULL DEFAULT 0',
        'bill_name' => "varchar(150) NOT NULL DEFAULT ''",
        'bill_email' => "varchar(190) NOT NULL DEFAULT ''",
        'bill_phone' => "varchar(40) NOT NULL DEFAULT ''",
        'bill_address' => "varchar(400) NOT NULL DEFAULT ''",
        'bill_gstin' => "varchar(20) NOT NULL DEFAULT ''",
        'items_json' => 'text NULL',
        'invoice_date' => 'int(11) NOT NULL DEFAULT 0',
        'status' => "varchar(10) NOT NULL DEFAULT 'paid'",
        'payment_id' => 'int(11) NOT NULL DEFAULT 0',
        'currency' => "char(3) NOT NULL DEFAULT 'INR'",
        'mailed_at' => 'int(11) NOT NULL DEFAULT 0',
    ] as $col => $def) {
        if (!column_exists($db, 'store_invoices', $col)) {
            $db->query("ALTER TABLE `store_invoices` ADD `$col` $def");
            $out("Added store_invoices.$col.");
        }
    }
    // E-mails typed on the sign-up form, so a half-finished sign-up can get one reminder.
    $db->query('CREATE TABLE IF NOT EXISTS `signup_leads` (
        `id` int(11) NOT NULL AUTO_INCREMENT,
        `email` varchar(190) NOT NULL,
        `name` varchar(100) NOT NULL DEFAULT \'\',
        `ip` varchar(64) NOT NULL DEFAULT \'\',
        `created_at` int(11) NOT NULL,
        `updated_at` int(11) NOT NULL,
        `completed_at` int(11) NOT NULL DEFAULT 0,
        `mailed_at` int(11) NOT NULL DEFAULT 0,
        PRIMARY KEY (`id`),
        UNIQUE KEY `uq_signup_email` (`email`),
        KEY `idx_signup_due` (`completed_at`, `mailed_at`, `created_at`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci');
    $db->query('CREATE TABLE IF NOT EXISTS `pb_cache` (
        `k` varchar(120) NOT NULL,
        `v` mediumtext NOT NULL,
        `t` int(11) NOT NULL,
        PRIMARY KEY (`k`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci');
    // Favicon pointing at a file that no longer exists: use the brand favicon (growth chart) if it is there.
    $fav = $db->query('SELECT favicon FROM contactdetails WHERE id = 1');
    $favRow = $fav ? $fav->fetch_assoc() : null;
    $brandFav = '1744216079_67f6a00fb790d.png';
    if ($favRow && !is_file(PB_ROOT . '/dashboard/storage/' . basename((string) $favRow['favicon'])) && is_file(PB_ROOT . '/dashboard/storage/' . $brandFav)) {
        $db->query("UPDATE contactdetails SET favicon = '$brandFav' WHERE id = 1");
        $out('Favicon fixed (the old file was missing).');
    }
    // Existing accounts default to India (where all current customers are).
    $db->query("UPDATE loginadmin SET country = 'IN', timezone = 'Asia/Kolkata', currency = 'INR' WHERE country = ''");
    // The old "Blogs" SEO row pointed its canonical at /blog (a 404); the list page is /blogs.
    $db->query("UPDATE seo SET canonical = '' WHERE canonical REGEXP '/blog/?$'");
}
