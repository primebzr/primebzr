<?php
/**
 * Claude Help - command line side (used by Claude over SSH). Not reachable from the web.
 *
 *   php setup/claude-help.php list            open + working queries, oldest first, with full details
 *   php setup/claude-help.php list all        every query
 *   php setup/claude-help.php count           number of open queries (0 = nothing to do)
 *   php setup/claude-help.php show ID         one query in full
 *   php setup/claude-help.php status ID working|fixed|open|closed ["note for the Super Admin"]
 *   php setup/claude-help.php activity        important activity of the last 24 hours
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require dirname(__DIR__) . '/dashboard/db.php';

$args = array_slice($argv, 1);
$cmd = $args[0] ?? 'list';
$dir = dirname(__DIR__) . '/private/claude-help';

function ch_print(array $r, $dir)
{
    echo str_repeat('=', 70), "\n";
    echo '#', $r['id'], '  [', strtoupper($r['status']), '] [', $r['priority'], ']  ', $r['title'], "\n";
    echo 'Added: ', date('Y-m-d H:i', (int) $r['created_at']), $r['page_url'] !== '' ? '   Page: ' . $r['page_url'] : '', "\n\n";
    echo $r['body'], "\n";
    $files = json_decode((string) $r['files'], true);
    if (is_array($files) && $files) {
        echo "\nFiles:\n";
        foreach ($files as $f) {
            echo '  ', $dir, '/', $f['file'], '   (', $f['name'] ?? '', ")\n";
        }
    }
    if (trim((string) $r['claude_note']) !== '') {
        echo "\nClaude note:\n", $r['claude_note'], "\n";
    }
}

if ($cmd === 'count') {
    echo (int) db_value("SELECT COUNT(*) FROM claude_help WHERE status IN ('open', 'working')"), "\n";
    exit;
}

if ($cmd === 'list') {
    $all = ($args[1] ?? '') === 'all';
    $rows = db_rows('SELECT * FROM claude_help ' . ($all ? '' : "WHERE status IN ('open', 'working') ") . "ORDER BY FIELD(priority, 'urgent', 'normal', 'low'), id");
    if (!$rows) {
        echo "No open queries.\n";
    }
    foreach ($rows as $r) {
        ch_print($r, $dir);
    }
    exit;
}

if ($cmd === 'show') {
    $r = db_rows('SELECT * FROM claude_help WHERE id = ?', 'i', [(int) ($args[1] ?? 0)]);
    if (!$r) {
        fwrite(STDERR, "Not found.\n");
        exit(1);
    }
    ch_print($r[0], $dir);
    exit;
}

if ($cmd === 'status') {
    $id = (int) ($args[1] ?? 0);
    $st = (string) ($args[2] ?? '');
    $note = trim((string) ($args[3] ?? ''));
    if ($id <= 0 || !in_array($st, ['open', 'working', 'fixed', 'closed'], true)) {
        fwrite(STDERR, "Usage: status ID working|fixed|open|closed [\"note\"]\n");
        exit(1);
    }
    $r = db_rows('SELECT claude_note FROM claude_help WHERE id = ?', 'i', [$id]);
    if (!$r) {
        fwrite(STDERR, "Not found.\n");
        exit(1);
    }
    $now = time();
    $newNote = (string) $r[0]['claude_note'];
    if ($note !== '') {
        $newNote = ($newNote !== '' ? $newNote . "\n\n" : '') . '[' . date('d M Y, h:i A') . '] ' . $note;
    }
    db_exec('UPDATE claude_help SET status = ?, claude_note = ?, updated_at = ?, fixed_at = IF(? = \'fixed\', ?, fixed_at) WHERE id = ?', 'ssisii', [$st, $newNote, $now, $st, $now, $id]);
    echo "#$id -> $st\n";
    exit;
}

if ($cmd === 'activity') {
    $since = time() - 86400;
    echo 'Open Claude Help queries: ', (int) db_value("SELECT COUNT(*) FROM claude_help WHERE status IN ('open', 'working')"), "\n";
    echo 'Payments to approve:      ', (int) db_value('SELECT COUNT(*) FROM payments WHERE status = 0'), "\n";
    echo 'New enquiries:            ', (int) db_value("SELECT COUNT(*) FROM website_enquiries WHERE status = 'new'"), "\n";
    $cron = (int) setting('cron_last_at', '0');
    echo 'Cron last run:            ', $cron ? date('Y-m-d H:i', $cron) . ' (' . round((time() - $cron) / 60) . ' min ago)' : 'never', "\n\n";
    foreach (db_rows("SELECT a.action, a.details, a.created_at, l.email FROM activity_log a LEFT JOIN loginadmin l ON l.id = a.user_id
        WHERE a.created_at >= ? AND a.action IN ('register', 'payment_approved', 'plan_changed', 'security_alert', 'login_failed', 'twofa_off', 'twofa_reset', 'user_deleted', 'settings_updated', 'support_ticket', 'referral_joined', 'project_auto_paused', 'claude_help_added')
        ORDER BY a.id DESC LIMIT 30", 'i', [$since]) as $a) {
        echo date('H:i', (int) $a['created_at']), '  ', str_pad($a['action'], 20), ' ', (string) $a['email'], '  ', mb_substr((string) $a['details'], 0, 100), "\n";
    }
    exit;
}

fwrite(STDERR, "Unknown command. See the top of this file.\n");
exit(1);
