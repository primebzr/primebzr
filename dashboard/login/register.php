<?php
/* AJAX handler for the registration form (dashboard/register). */
require __DIR__ . '/../db.php';
require_post();

$name = input($_POST, 'name', 100);
$email = strtolower(input($_POST, 'email', 190));
$password = (string) ($_POST['password'] ?? '');
$confirm = (string) ($_POST['confirm_password'] ?? '');

if ($name === '' || $email === '' || $password === '' || $confirm === '') {
    exit('<p class="alert alert-danger">All fields are required.</p>');
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    exit('<p class="alert alert-danger">Invalid email format.</p>');
}
$err = password_strength_error($password);
if ($err !== '') {
    exit('<p class="alert alert-danger">' . e($err) . '</p>');
}
if ($password !== $confirm) {
    exit('<p class="alert alert-danger">Passwords do not match.</p>');
}
if (setting('registration_open') !== '1') {
    exit('<p class="alert alert-danger">New registrations are closed at the moment. Please contact support.</p>');
}
if (rate_limited('register', 5, 3600)) {
    exit('<p class="alert alert-danger">Too many registrations from your network. Please try again later.</p>');
}

$stmt = $conn->prepare('SELECT id FROM loginadmin WHERE email = ? LIMIT 1');
$stmt->bind_param('s', $email);
$stmt->execute();
$exists = (bool) $stmt->get_result()->fetch_row();
$stmt->close();

if ($exists) {
    exit('<p class="alert alert-danger">Email is already registered. <a href="' . e(base_url()) . '/dashboard/login">Log in</a></p>');
}

$hash = password_hash($password, PASSWORD_DEFAULT);
$status = 1;
$role = 2;
$timestamp = (string) time();
// New accounts start with a free Pro trial, then continue on the Free plan.
$trialDays = max(0, (int) setting('trial_days'));
$plan = $trialDays > 0 ? 'pro' : 'free';
$planExpires = $trialDays > 0 ? time() + $trialDays * 86400 : 0;
// Guess the new account's country and time zone (the user can change both on the profile page).
// The phone's time zone is the best hint (many Indian phones use the en-US language),
// then the browser language, then the server's guess, else United States.
$tz = (string) ($_POST['tz'] ?? '');
if ($tz === 'Asia/Calcutta') {
    $tz = 'Asia/Kolkata';
}
$country = '';
foreach (region_list() as $code => $r) {
    if ($tz !== '' && $r[4] === $tz) {
        $country = $code;
        break;
    }
}
if ($country === '' && preg_match('/-([A-Za-z]{2})$/', (string) ($_POST['lang'] ?? ''), $m) && isset(region_list()[strtoupper($m[1])])) {
    $country = strtoupper($m[1]);
}
if ($country === '') {
    $country = detect_country();
}
if (!isset(region_list()[$country])) {
    $country = 'US';
}
$reg = region_of($country);
if (!valid_timezone($tz)) {
    $tz = $reg[4];
}
$regCurrency = $reg[1];
$stmt = $conn->prepare('INSERT INTO loginadmin (name, email, password, role, status, created_at, timestamp, plan, plan_expires, country, timezone, currency) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
$stmt->bind_param('sssiisssisss', $name, $email, $hash, $role, $status, $created_at, $timestamp, $plan, $planExpires, $country, $tz, $regCurrency);
$stmt->execute();
$newId = (int) $stmt->insert_id;
$stmt->close();
log_activity('register', $email, $newId);
// The sign-up was finished: no "you did not finish" reminder for this address.
try {
    db_exec('UPDATE signup_leads SET completed_at = ? WHERE email = ?', 'is', [time(), $email]);
} catch (Throwable $e) {
}
$refCode = (string) ($_POST['ref'] ?? ($_COOKIE['pb_ref'] ?? ''));
if ($refCode !== '' && $newId > 0) {
    referral_attach($newId, substr($refCode, 0, 16), $email);
}

// Log the new user in straight away: fewer steps means more people start using the product.
login_session_start(['id' => $newId, 'name' => $name, 'role' => (int) $role, 'email' => $email]);
twofa_keep_after_login('user', $newId);
record_login($_SESSION['user'], 'Dashboard');
echo '<p class="alert alert-success">Account created! Opening your dashboard…</p>';
echo '<script>window.location.href = ' . json_encode(base_url() . '/dashboard/?welcome=1') . ';</script>';
