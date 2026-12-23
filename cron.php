<?php
/*
 * Background jobs: webhook retries and daily summaries.
 * Optional - the dashboard also runs them every few minutes. For exact timing add a cron job (every 5 minutes):
 *   php /path/to/cron.php          or   curl -s "https://your-site/cron.php?key=CRON_KEY"
 * The key is shown in Super Admin > Site Settings > Alerts.
 */
require_once __DIR__ . '/dashboard/db.php';
header('Content-Type: text/plain; charset=utf-8');
header('X-Robots-Tag: noindex');
if (PHP_SAPI !== 'cli') {
    $key = (string) setting('cron_key', '');
    if ($key === '' || !hash_equals($key, (string) ($_GET['key'] ?? ''))) {
        http_response_code(403);
        exit("Forbidden\n");
    }
}
@set_time_limit(120);
setting_save('cron_last_at', (string) time()); // shown on Super Admin > Claude Help
pro_tick(true);
pb_fire('cron'); // plugins of a sold copy
echo "OK " . date('c') . "\n";
