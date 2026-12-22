<?php
/**
 * Fills a LOCAL database with realistic sample data (command line only).
 *
 *   php setup/seed.php            asks for confirmation, then clears all data and seeds it
 *   php setup/seed.php --yes      no confirmation
 *
 * Every account gets the password "123". Refuses to run when config env is "production".
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
define('PB_SKIP_CSRF', true);
$_SERVER['HTTP_HOST'] = 'localhost';
require __DIR__ . '/../includes/core.php';
while (ob_get_level() > 0) {
    ob_end_flush();
}

if (is_production()) {
    fwrite(STDERR, "Refusing to seed: config.php has env = production.\n");
    exit(1);
}
$opts = getopt('', ['yes']);
if (!isset($opts['yes'])) {
    echo 'This DELETES all accounts, projects, vendors, leads, partners, payments and logs in `' . app_config('db_name') . "`. Type YES to continue: ";
    if (trim((string) fgets(STDIN)) !== 'YES') {
        echo "Cancelled.\n";
        exit(0);
    }
}

mt_srand(20261213);
$now = time();
$fmt = function ($ts) {
    return date('d-m-Y h:i:s A', $ts);
};
$pick = function (array $a) {
    return $a[mt_rand(0, count($a) - 1)];
};

/* ----------------------------- clear ----------------------------- */
foreach (['assign', 'redirecturl', 'surveylinks', 'project', 'vendors', 'permission', 'payments', 'activity_log',
          'login_attempts', 'password_resets', 'login_tokens', 'error', 'loginadmin'] as $t) {
    $conn->query("DELETE FROM `$t`");
    $conn->query("ALTER TABLE `$t` AUTO_INCREMENT = 1");
}
echo "Old data cleared.\n";

/* ---------------------------- accounts --------------------------- */
$hash = password_hash('123', PASSWORD_DEFAULT);
$accounts = [
    // email, name, role, plan, days left (0 = free / expired), company, phone, joined days ago
    ['superadmin@gmail.com', 'Bhanu Prasad', ROLE_SUPERADMIN, 'pro', 3650, 'PrimeBzr Pvt. Ltd.', '+91 73030 96921', 400],
    ['admin@gmail.com', 'Rohit Mehra', ROLE_ADMIN, 'pro', 287, 'Insightora Research Pvt. Ltd.', '+91 98110 42317', 150],
    ['ananya.kapoor@gmail.com', 'Ananya Kapoor', ROLE_ADMIN, 'basic', 19, 'FieldPulse Analytics', '+91 99587 21460', 95],
    ['neha.joshi@gmail.com', 'Neha Joshi', ROLE_ADMIN, 'pro', 9, 'OpinionCraft Solutions', '+91 97170 55832', 5],
    ['vikram.singh@gmail.com', 'Vikram Singh', ROLE_ADMIN, 'free', 0, 'Quantix Data Labs', '+91 88600 13975', 60],
    ['arjun.reddy@gmail.com', 'Arjun Reddy', ROLE_ADMIN, 'free', 0, 'SampleMatrix Global', '+91 90002 64718', 32],
    ['sana.qureshi@gmail.com', 'Sana Qureshi', ROLE_ADMIN, 'basic', 24, 'Northstar Field Services', '+91 98990 31264', 70],
    ['karan.malhotra@gmail.com', 'Karan Malhotra', ROLE_ADMIN, 'free', 0, 'PollSphere Research', '+91 70420 88315', 12],
];
$users = [];
$stmt = $conn->prepare('INSERT INTO loginadmin (name, email, password, role, status, created_at, timestamp, plan, plan_expires, phone, company, last_login, last_ip)
                        VALUES (?, ?, ?, ?, 1, ?, ?, ?, ?, ?, ?, ?, ?)');
foreach ($accounts as $a) {
    list($email, $name, $role, $plan, $days, $company, $phone, $joined) = $a;
    $joinedTs = $now - $joined * 86400 - mt_rand(0, 40000);
    $created = $fmt($joinedTs);
    $ts = (string) $joinedTs;
    $expires = $days > 0 ? $now + $days * 86400 : 0;
    $lastLogin = $now - mt_rand(600, 4 * 86400);
    $ip = mt_rand(103, 117) . '.' . mt_rand(10, 250) . '.' . mt_rand(1, 250) . '.' . mt_rand(2, 250);
    $stmt->bind_param('sssisssissis', $name, $email, $hash, $role, $created, $ts, $plan, $expires, $phone, $company, $lastLogin, $ip);
    $stmt->execute();
    $users[$email] = ['id' => (int) $stmt->insert_id, 'name' => $name, 'joined' => $joinedTs, 'plan' => $plan, 'days' => $days];
}
$stmt->close();
echo count($users) . " accounts created (password 123).\n";

/* ---------------------------- vendors ---------------------------- */
$vendorPool = [
    ['PanelNest Media', 'ops@panelnest.co', 'panel.panelnest.co'],
    ['SurveyBridge Networks', 'supply@surveybridge.net', 'r.surveybridge.net'],
    ['OpinionHive', 'projects@opinionhive.in', 'go.opinionhive.in'],
    ['RespondX Panels', 'pm@respondx.io', 'track.respondx.io'],
    ['InsightLoop Sample', 'sample@insightloop.co', 'link.insightloop.co'],
    ['GlobalVoice Panel', 'ops@globalvoicepanel.com', 'redirect.globalvoicepanel.com'],
    ['QuickPoll Partners', 'team@quickpollpartners.com', 'cb.quickpollpartners.com'],
    ['Samplify Asia', 'delivery@samplifyasia.com', 'api.samplifyasia.com'],
    ['TrueSample India', 'projects@truesampleindia.in', 'r.truesampleindia.in'],
    ['MetroPanel Research', 'supply@metropanel.in', 'end.metropanel.in'],
];
$projectPool = [
    ['Consumer Banking Satisfaction Q4', 'Kestrel Insights'], ['EV Purchase Intent Study 2026', 'Northbeam Consulting'],
    ['HCP – Type 2 Diabetes Treatment Patterns', 'Meridian Health Analytics'], ['Smartphone Usage & Brand Perception', 'BluePeak Research'],
    ['OTT Streaming Habits Tracker', 'Vantage Strategy Partners'], ['IT Decision Makers – Cloud Security Spend', 'Ardent Market Research'],
    ['Quick Commerce Grocery Shopping', 'Kestrel Insights'], ['Auto Insurance Renewal Drivers', 'Northbeam Consulting'],
    ['Gen Z Fashion & Apparel Preferences', 'BluePeak Research'], ['Small Business Digital Payments', 'Meridian Health Analytics'],
    ['Holiday Travel Booking Behaviour', 'Vantage Strategy Partners'], ['Shampoo Concept Test – Wave 2', 'Ardent Market Research'],
    ['Mobile Gaming Habits & Spend', 'BluePeak Research'], ['Parents – Online Learning Platforms', 'Kestrel Insights'],
    ['Food Delivery App Satisfaction', 'Northbeam Consulting'], ['Home Buyer Sentiment Index', 'Vantage Strategy Partners'],
    ['HCP – Oncology Biosimilars Awareness', 'Meridian Health Analytics'], ['B2B SaaS Procurement Journey', 'Ardent Market Research'],
    ['Credit Card Rewards Preferences', 'Kestrel Insights'], ['Smart Home Devices Adoption', 'BluePeak Research'],
    ['Health Insurance Claim Experience', 'Northbeam Consulting'], ['Quick Service Restaurant Brand Tracker', 'Vantage Strategy Partners'],
];
$countries = ['India', 'United States', 'United Kingdom', 'Canada', 'Australia', 'Germany', 'UAE', 'Singapore'];
$surveyHosts = ['survey.kestrelinsights.com', 'surveys.northbeamconsulting.com', 'take.bluepeakresearch.com',
                'research.meridianhealthanalytics.com', 'study.vantagestrategy.co', 'go.ardentmr.com'];
$descriptions = [
    '<p><b>Target:</b> Adults 18-55, decision makers for the category.</p><p>LOI 12 minutes, IR 35%. Please send balanced traffic across age groups and do not send respondents who took part in the last 30 days.</p>',
    '<p><b>Target:</b> Gen pop, nationally representative.</p><p>LOI 8 minutes, IR 60%. Soft quotas on age and gender; mobile traffic welcome.</p>',
    '<p><b>Target:</b> Doctors (endocrinologists and GPs) with 3+ years of practice.</p><p>LOI 20 minutes, IR 15%. Verified HCP panel only.</p>',
    '<p><b>Target:</b> IT managers and above in companies with 250+ employees.</p><p>LOI 15 minutes, IR 20%. B2B verified sample only, no students.</p>',
    '<p><b>Target:</b> Urban online shoppers who ordered in the last month.</p><p>LOI 10 minutes, IR 45%. Please pace traffic evenly over the field period.</p>',
];

$code = function ($len) {
    $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $out = '';
    for ($i = 0; $i < $len; $i++) {
        $out .= $chars[mt_rand(0, strlen($chars) - 1)];
    }
    return $out;
};
$idCounter = 1774000000;
$nextId = function () use (&$idCounter) {
    $idCounter += mt_rand(3, 9000);
    return (string) $idCounter;
};

// How much data each account gets: vendors, projects, average leads per assignment.
$volume = [
    'admin@gmail.com' => [8, 18, 95], 'ananya.kapoor@gmail.com' => [6, 10, 60], 'neha.joshi@gmail.com' => [4, 5, 35],
    'vikram.singh@gmail.com' => [3, 4, 25], 'arjun.reddy@gmail.com' => [2, 3, 15], 'sana.qureshi@gmail.com' => [5, 8, 45],
    'karan.malhotra@gmail.com' => [2, 2, 8],
];

$vStmt = $conn->prepare('INSERT INTO vendors (vendor_id, name, email, successUrl, terminateUrl, quotafullUrl, securityTerminateUrl, status, created_at, login_id) VALUES (?, ?, ?, ?, ?, ?, ?, 1, ?, ?)');
$pStmt = $conn->prepare('INSERT INTO project (pid, cpi, cname, pname, target, quotas, countryName, editor1, created_at, login_id, status, created_ts) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
$sStmt = $conn->prepare('INSERT INTO surveylinks (pid, surveyLink, countryName, cpi, target, quotas, login_id) VALUES (?, ?, ?, ?, ?, ?, ?)');
$rStmt = $conn->prepare('INSERT INTO redirecturl (pid, project_link_id, cpi, vendor_id, successUrl, terminateUrl, quotafullUrl, securityTerminateUrl, created_at, login_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
$aStmt = $conn->prepare('INSERT INTO assign (pid, project_link_id, vendor_id, uid, assign_uid, result, ip, receiver_ip, created_at, updated_at, login_id, created_ts, updated_ts) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');

$totals = ['vendors' => 0, 'projects' => 0, 'links' => 0, 'assignments' => 0, 'leads' => 0];
$conn->begin_transaction();
foreach ($volume as $email => $vol) {
    list($vendorCount, $projectCount, $leadAvg) = $vol;
    $u = $users[$email];
    $age = max(3, (int) (($now - $u['joined']) / 86400));

    $myVendors = [];
    $pool = $vendorPool;
    shuffle($pool);
    foreach (array_slice($pool, 0, $vendorCount) as $v) {
        $vid = $nextId();
        $host = $v[2];
        $succ = "https://$host/complete?rid={uid}&status=1";
        $term = "https://$host/complete?rid={uid}&status=2";
        $quota = "https://$host/complete?rid={uid}&status=3";
        $sec = "https://$host/complete?rid={uid}&status=4";
        $created = $fmt($u['joined'] + mt_rand(0, min($age, 20)) * 86400);
        $vStmt->bind_param('ssssssssi', $vid, $v[0], $v[1], $succ, $term, $quota, $sec, $created, $u['id']);
        $vStmt->execute();
        $myVendors[] = ['id' => $vid, 'succ' => $succ, 'term' => $term, 'quota' => $quota, 'sec' => $sec];
        $totals['vendors']++;
    }

    $projects = $projectPool;
    shuffle($projects);
    foreach (array_slice($projects, 0, $projectCount) as $pi => $p) {
        $pid = $nextId();
        $startDay = mt_rand(1, min($age, 85));
        $startTs = $now - $startDay * 86400 - mt_rand(0, 30000);
        $cpi = number_format(mt_rand(80, 650) / 100, 2, '.', '');
        $target = $pick([100, 150, 200, 250, 300, 400, 500]);
        $quotas = (int) round($target * 1.1);
        $status = $startDay > 45 ? $pick(['closed', 'closed', 'live']) : ($pi % 7 === 3 ? 'paused' : 'live');
        $linkCountries = array_slice($countries, mt_rand(0, 3), mt_rand(1, 3));
        $countryList = implode(', ', $linkCountries);
        $desc = $pick($descriptions);
        $created = $fmt($startTs);
        $pStmt->bind_param('ssssiisssisi', $pid, $cpi, $p[1], $p[0], $target, $quotas, $countryList, $desc, $created, $u['id'], $status, $startTs);
        $totals['projects']++;
        $pStmt->execute();

        $host = $pick($surveyHosts);
        foreach ($linkCountries as $country) {
            $link = "https://$host/s/" . $code(8) . '?src=pbz&rid={uid}';
            $lt = (int) round($target / count($linkCountries));
            $lq = (int) round($lt * 1.1);
            $sStmt->bind_param('ssssiii', $pid, $link, $country, $cpi, $lt, $lq, $u['id']);
            $sStmt->execute();
            $linkId = (int) $sStmt->insert_id;
            $totals['links']++;

            $assigned = $myVendors;
            shuffle($assigned);
            foreach (array_slice($assigned, 0, mt_rand(1, min(3, count($assigned)))) as $v) {
                $vcpi = number_format(max(0.5, (float) $cpi - mt_rand(10, 60) / 100), 2, '.', '');
                $rCreated = $fmt($startTs + mt_rand(600, 7200));
                $rStmt->bind_param('sisssssssi', $pid, $linkId, $vcpi, $v['id'], $v['succ'], $v['term'], $v['quota'], $v['sec'], $rCreated, $u['id']);
                $rStmt->execute();
                $totals['assignments']++;

                $leads = max(3, (int) round($leadAvg * mt_rand(50, 150) / 100 / count($linkCountries)));
                $fieldDays = max(1, min($startDay, $status === 'closed' ? mt_rand(5, 15) : $startDay));
                for ($i = 0; $i < $leads; $i++) {
                    // Later days get a bit more traffic.
                    $dayOffset = (int) floor(pow(mt_rand(0, 1000) / 1000, 0.7) * $fieldDays);
                    $ts = $startTs + $dayOffset * 86400 + mt_rand(0, 86399);
                    if ($ts > $now) {
                        $ts = $now - mt_rand(60, 20000);
                    }
                    $r = mt_rand(1, 100);
                    $result = $r <= 38 ? 1 : ($r <= 70 ? 3 : ($r <= 84 ? 2 : ($r <= 90 ? 4 : 0)));
                    if ($ts < $now - 86400 && $result === 0) {
                        $result = 3;
                    }
                    $uid = strtoupper(substr(md5($v['id'] . $i . $linkId), 0, 3)) . '-' . $code(10);
                    $assignUid = $ts . sprintf('%08d', mt_rand(0, 99999999));
                    $ip = mt_rand(1, 223) . '.' . mt_rand(0, 255) . '.' . mt_rand(0, 255) . '.' . mt_rand(1, 254);
                    $rip = $result === 0 ? null : $ip;
                    $c = $fmt($ts);
                    $updTs = $result === 0 ? 0 : $ts + mt_rand(240, 1500);
                    $upd = $result === 0 ? $c : $fmt($updTs);
                    $aStmt->bind_param('sisssissssiii', $pid, $linkId, $v['id'], $uid, $assignUid, $result, $ip, $rip, $c, $upd, $u['id'], $ts, $updTs);
                    $aStmt->execute();
                    $totals['leads']++;
                }
            }
        }
    }
}
$conn->commit();
echo "Vendors {$totals['vendors']}, projects {$totals['projects']}, survey links {$totals['links']}, assignments {$totals['assignments']}, leads {$totals['leads']}.\n";

/* ---------------------------- partners --------------------------- */
$partners = [
    ['admin@gmail.com', 'Pooja (Project Manager)', ['module' => ['reports' => 'show', 'vendors' => 'show', 'addvendors' => 'show', 'projects' => 'show', 'addprojects' => 'show', 'leads' => 'show', 'redirects' => 'show'],
        'action' => ['assign' => 'show', 'view' => 'show', 'edit' => 'show', 'delete' => 'show', 'export' => 'show', 'share' => 'show'],
        'lead' => array_fill_keys(partner_permission_schema()['lead'], 'show'), 'redirect' => array_fill_keys(partner_permission_schema()['redirect'], 'show')]],
    ['admin@gmail.com', 'Client – Kestrel Insights (view only)', ['module' => ['projects' => 'show', 'leads' => 'show', 'reports' => 'show'],
        'action' => ['view' => 'show'],
        'lead' => array_fill_keys(['project_id', 'project_name', 'target', 'country_name', 'total_success', 'total_terminate', 'total_quotafull', 'survey_result', 'created_at'], 'show')]],
    ['ananya.kapoor@gmail.com', 'Field Executive', ['module' => ['projects' => 'show', 'vendors' => 'show', 'leads' => 'show'],
        'action' => ['assign' => 'show', 'view' => 'show', 'share' => 'show'],
        'lead' => array_fill_keys(['project_id', 'project_name', 'vendor_id', 'vendor_name', 'total_success', 'total_terminate', 'survey_result', 'country_name', 'created_at'], 'show')]],
];
$partnerIds = [];
$stmt = $conn->prepare('INSERT INTO permission (user_id, name, section_name, status, created_at, login_id) VALUES (?, ?, ?, 1, ?, ?)');
foreach ($partners as $p) {
    $pidHex = bin2hex(random_bytes(8));
    $json = json_encode(normalize_partner_permissions($p[2]), JSON_UNESCAPED_SLASHES);
    $created = $fmt($now - mt_rand(5, 40) * 86400);
    $stmt->bind_param('ssssi', $pidHex, $p[1], $json, $created, $users[$p[0]]['id']);
    $stmt->execute();
    $partnerIds[] = [$p[0], $p[1], $pidHex];
}
$stmt->close();

/* ---------------------------- payments --------------------------- */
$payments = [
    ['admin@gmail.com', 'pro', 6999, 78, 1], ['ananya.kapoor@gmail.com', 'basic', 599, 72, 1], ['ananya.kapoor@gmail.com', 'basic', 599, 41, 1],
    ['ananya.kapoor@gmail.com', 'basic', 599, 11, 1], ['sana.qureshi@gmail.com', 'basic', 599, 6, 1], ['vikram.singh@gmail.com', 'basic', 599, 0, 0],
    ['arjun.reddy@gmail.com', 'pro', 6999, 0, 0],
];
$stmt = $conn->prepare('INSERT INTO payments (email, plan, payment_id, created_at, timestamp, status, amount) VALUES (?, ?, ?, ?, ?, ?, ?)');
foreach ($payments as $p) {
    $ts = $now - $p[3] * 86400 - mt_rand(0, 40000);
    $txn = 'UPI' . date('ymd', $ts) . mt_rand(100000, 999999) . mt_rand(1000, 9999);
    $c = $fmt($ts);
    $tss = (string) $ts;
    $stmt->bind_param('sssssii', $p[0], $p[1], $txn, $c, $tss, $p[4], $p[2]);
    $stmt->execute();
}
$stmt->close();

/* ------------------------- activity log -------------------------- */
$agents = ['Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/131.0 Safari/537.36',
           'Mozilla/5.0 (Macintosh; Intel Mac OS X 14_5) AppleWebKit/605.1.15 Version/17.5 Safari/605.1.15',
           'Mozilla/5.0 (Linux; Android 14; SM-S918B) AppleWebKit/537.36 Chrome/131.0 Mobile Safari/537.36'];
$actions = ['login', 'login', 'login', 'project_created', 'project_updated', 'vendor_created', 'project_assigned', 'partner_created', 'logout', 'project_status'];
$stmt = $conn->prepare('INSERT INTO activity_log (user_id, actor_id, partner_id, action, details, ip, user_agent, created_at) VALUES (?, 0, \'\', ?, ?, ?, ?, ?)');
$logCount = 0;
foreach ($users as $email => $u) {
    $events = $email === 'superadmin@gmail.com' ? 25 : mt_rand(15, 60);
    for ($i = 0; $i < $events; $i++) {
        $ts = $now - mt_rand(60, 30 * 86400);
        $act = $pick($actions);
        $details = $act === 'login' ? 'Dashboard' : ($act === 'logout' ? '' : 'PID ' . mt_rand(1774000000, 1779000000));
        $ip = '103.' . mt_rand(10, 250) . '.' . mt_rand(1, 250) . '.' . mt_rand(2, 250);
        $ua = $pick($agents);
        $stmt->bind_param('issssi', $u['id'], $act, $details, $ip, $ua, $ts);
        $stmt->execute();
        $logCount++;
    }
    $ts = $u['joined'];
    $act = 'register';
    $details = $email;
    $ip = '103.21.' . mt_rand(1, 250) . '.' . mt_rand(2, 250);
    $ua = $agents[0];
    $stmt->bind_param('issssi', $u['id'], $act, $details, $ip, $ua, $ts);
    $stmt->execute();
}
$stmt->close();
echo "Partners " . count($partnerIds) . ", payments " . count($payments) . ", activity entries $logCount.\n";

echo "\n=== Logins (password for every account: 123) ===\n";
foreach ($accounts as $a) {
    printf("  %-28s %-12s %s\n", $a[0], role_label($a[2]), plan_names()[$a[3]]);
}
echo "\n=== Partner IDs (login at /partner/login) ===\n";
foreach ($partnerIds as $p) {
    printf("  %s  -> %s (%s)\n", $p[2], $p[1], $p[0]);
}
