<?php
/**
 * PrimeBzr database setup / migration tool (command line only).
 *
 *   php setup/migrate.php                     create DB if needed, load schema into an empty DB, apply migrations
 *   php setup/migrate.php --import=dump.sql   load a full SQL dump into an EMPTY database instead of the schema
 *   php setup/migrate.php --create-admin      also create an admin account (asks for e-mail + password)
 *
 * Safe to run many times: existing data is never dropped.
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

date_default_timezone_set('Asia/Kolkata');
$root = dirname(__DIR__);
$configFile = $root . '/config.php';
if (!is_file($configFile)) {
    fwrite(STDERR, "config.php not found. Copy config.sample.php to config.php first.\n");
    exit(1);
}
$cfg = require $configFile;

$opts = getopt('', ['import::', 'create-admin']);
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

function out($msg)
{
    echo $msg, PHP_EOL;
}

function ask($question, $hidden = false)
{
    echo $question;
    if ($hidden && strncasecmp(PHP_OS, 'WIN', 3) !== 0) {
        system('stty -echo');
        $v = trim((string) fgets(STDIN));
        system('stty echo');
        echo PHP_EOL;
        return $v;
    }
    return trim((string) fgets(STDIN));
}

function run_sql_file(mysqli $db, $file)
{
    $sql = file_get_contents($file);
    if ($sql === false) {
        throw new RuntimeException("Cannot read $file");
    }
    // Strip a leading UTF-8 BOM.
    $sql = preg_replace('/^\xEF\xBB\xBF/', '', $sql);
    $db->multi_query($sql);
    do {
        if ($res = $db->store_result()) {
            $res->free();
        }
    } while ($db->more_results() && $db->next_result());
}

try {
    $db = new mysqli($cfg['db_host'] ?? 'localhost', $cfg['db_user'] ?? 'root', $cfg['db_pass'] ?? '', '', (int) ($cfg['db_port'] ?? 3306));
    $db->set_charset('utf8mb4');
} catch (mysqli_sql_exception $e) {
    fwrite(STDERR, 'Cannot connect to MySQL: ' . $e->getMessage() . PHP_EOL . "Is MySQL running? Check db_host/db_user/db_pass in config.php\n");
    exit(1);
}

$dbName = $cfg['db_name'] ?? 'polldesk';
if (!preg_match('/^[A-Za-z0-9_]+$/', $dbName)) {
    fwrite(STDERR, "Invalid db_name in config.php (letters, digits and _ only).\n");
    exit(1);
}

$db->query("CREATE DATABASE IF NOT EXISTS `$dbName` CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci");
$db->select_db($dbName);
out("Database `$dbName` ready.");

$tables = (int) $db->query('SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE()')->fetch_row()[0];

if ($tables === 0) {
    $file = __DIR__ . '/schema.sql';
    if (!empty($opts['import'])) {
        $file = $opts['import'];
        if (!is_file($file)) {
            fwrite(STDERR, "Import file not found: $file\n");
            exit(1);
        }
    }
    out('Loading ' . basename($file) . ' ...');
    run_sql_file($db, $file);
    out('Data loaded.');
} elseif (!empty($opts['import'])) {
    out("Database already has $tables tables - skipping import (it only runs on an empty database).");
}

/* ------------------------------ Migrations ------------------------------ */
require_once $root . '/includes/migrations.php';
pb_migrate($db, 'out');

out('Migrations applied.');

/* ------------------------------ Admin user ------------------------------ */

$adminCount = (int) $db->query('SELECT COUNT(*) FROM loginadmin WHERE role = 1')->fetch_row()[0];
if (isset($opts['create-admin']) || $adminCount === 0) {
    if ($adminCount === 0) {
        out('No admin account exists yet. Create one now (Enter to skip).');
    }
    $email = ask('Admin e-mail: ');
    if ($email !== '') {
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            fwrite(STDERR, "Invalid e-mail, admin not created.\n");
        } else {
            $pass = ask('Admin password (min 8 chars): ', true);
            if (strlen($pass) < 8) {
                fwrite(STDERR, "Password too short, admin not created.\n");
            } else {
                $hash = password_hash($pass, PASSWORD_DEFAULT);
                $name = 'Admin';
                $created = date('d-m-Y h:i:s A');
                $ts = (string) time();
                $stmt = $db->prepare('INSERT INTO loginadmin (name, email, password, role, status, created_at, timestamp) VALUES (?, ?, ?, 1, 1, ?, ?)
                                      ON DUPLICATE KEY UPDATE password = VALUES(password), role = 1, status = 1');
                $stmt->bind_param('sssss', $name, $email, $hash, $created, $ts);
                $stmt->execute();
                out("Admin account ready: $email");
            }
        }
    }
}

out('Setup complete.');
