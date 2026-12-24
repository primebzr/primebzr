<?php
/* My account forms (details, region, password, two-step login). Used by the profile page and the Super Admin's Site Settings.
   Needs $acc, $id and $pbAccAction (the profile page, which saves them). $pbAccShort hides company and phone. */
if (!defined('PB_CORE_LOADED')) {
    http_response_code(403);
    exit;
}
$pbAccShort = !empty($pbAccShort);
?>
                <div class="card">
                    <div class="card-header"><h5 class="card-title mb-0">Personal details</h5></div>
                    <div class="card-body">
                        <form method="post" action="<?= e($pbAccAction) ?>" class="row g-3">
                            <div class="<?= $pbAccShort ? 'col-md-6' : 'col-6' ?>"><label class="form-label">Full name</label><input name="name" class="form-control" value="<?= e($acc['name']) ?>" required maxlength="100"></div>
                            <?php if (!$pbAccShort): ?>
                            <div class="col-6"><label class="form-label">Phone</label><input name="phone" class="form-control" value="<?= e($acc['phone']) ?>" maxlength="30"></div>
                            <div class="col-md-6"><label class="form-label">Company</label><input name="company" class="form-control" value="<?= e($acc['company']) ?>" maxlength="150"></div>
                            <?php endif; ?>
                            <div class="col-md-6"><label class="form-label">Login email</label><input class="form-control" value="<?= e($acc['email']) ?>" disabled>
                                <div class="form-text"><?= $pbAccShort ? 'Change it from Customers &gt; your account.' : 'To change your login email, contact ' . e(setting('support_email')) . '.' ?></div></div>
                            <div class="col-12 text-end"><button class="btn btn-primary" name="save_profile" value="1"><i class="ri-save-3-line"></i> Save details</button></div>
                        </form>
                    </div>
                </div>
                <?php $reg = region_current(); ?>
                <div class="card">
                    <div class="card-header d-flex align-items-center"><h5 class="card-title mb-0 flex-grow-1">Region, time and currency</h5>
                        <button type="button" class="btn btn-sm btn-soft-primary" id="pbDetectRegion"><i class="ri-map-pin-user-line"></i> Detect from this device</button></div>
                    <div class="card-body">
                        <style>
                        .pb-reg-now{display:flex;flex-wrap:wrap;align-items:center;gap:6px 14px;background:#f3f6ff;border:1px solid #e1e7fb;border-radius:12px;padding:12px 16px;margin-bottom:18px}
                        .pb-reg-now i{font-size:1.5rem;color:#405189}
                        .pb-reg-now b{font-size:1.15rem;color:#0f1b3d}
                        .pb-reg-now span{color:#6b7280;font-size:.85rem}
                        .pb-reg-group{font-size:.72rem;font-weight:700;letter-spacing:.06em;text-transform:uppercase;color:#6b7280;margin:4px 0 -4px}
                        .pb-reg-form .form-label{font-weight:600;margin-bottom:6px}
                        .pb-reg-form .form-text{margin-top:6px}
                        [data-bs-theme=dark] .pb-reg-now{background:rgba(64,81,137,.18);border-color:rgba(255,255,255,.08)}
                        [data-bs-theme=dark] .pb-reg-now b{color:#e9ecef}
                        </style>
                        <?php $pbNow = time(); ?>
                        <div class="pb-reg-now"><i class="ri-time-line"></i><div><b id="pbRegPreview"><?= e(fmt_datetime($pbNow)) ?></b><br><span>Your time now · <?= e($reg['timezone']) ?> (UTC<?= e(tz_offset()) ?>) · all dates, times and reports use these settings</span></div></div>
                        <form method="post" action="<?= e($pbAccAction) ?>" class="row g-3 pb-reg-form" id="pbRegionForm">
                            <div class="col-12 pb-reg-group">Place and time</div>
                            <div class="col-md-6"><label class="form-label" for="pbCountry">Country</label>
                                <select name="country" class="form-select" id="pbCountry"><?= country_options($reg['country']) ?></select></div>
                            <div class="col-md-6"><label class="form-label" for="pbTimezone">Time zone</label>
                                <select name="timezone" class="form-select" id="pbTimezone">
                                    <?php foreach (timezone_identifiers_list() as $tz): ?><option<?= $tz === $reg['timezone'] ? ' selected' : '' ?>><?= e($tz) ?></option><?php endforeach; ?>
                                </select></div>
                            <div class="col-md-6"><label class="form-label" for="pbDateFormat">Date format</label>
                                <select name="date_format" class="form-select" id="pbDateFormat">
                                    <?php foreach (date_format_choices() as $k => $ex): ?><option value="<?= e($k) ?>"<?= $k === $reg['date_format'] ? ' selected' : '' ?>><?= e(date($k, $pbNow)) ?></option><?php endforeach; ?>
                                </select>
                                <div class="form-text">Shown with today's date.</div></div>
                            <div class="col-md-6"><label class="form-label" for="pbClock">Clock</label>
                                <select name="time_format" class="form-select" id="pbClock">
                                    <option value="12"<?= $reg['time_format'] === '12' ? ' selected' : '' ?>>12 hour (<?= e(date('g:i A', $pbNow)) ?>)</option>
                                    <option value="24"<?= $reg['time_format'] === '24' ? ' selected' : '' ?>>24 hour (<?= e(date('H:i', $pbNow)) ?>)</option>
                                </select>
                                <div class="form-text">Shown with the time now.</div></div>
                            <div class="col-12 pb-reg-group mt-4">Money</div>
                            <div class="col-md-6"><label class="form-label" for="pbCurrency">Billing currency</label>
                                <select name="currency" class="form-select" id="pbCurrency"><?php $pbSaleCur = in_array($reg['currency'], sale_currencies(), true) ? $reg['currency'] : sale_currency_for($reg['country']); foreach (sale_currencies() as $c): ?><option value="<?= e($c) ?>"<?= $c === $pbSaleCur ? ' selected' : '' ?>><?= e(trim(currency_symbol($c)) . ' ' . $c) ?></option><?php endforeach; ?></select>
                                <div class="form-text">The currency of your <?= e(setting('site_name')) ?> plan prices and invoices.</div></div>
                            <div class="col-md-6"><label class="form-label" for="pbCpiCurrency">CPI currency</label>
                                <select name="cpi_currency" class="form-select" id="pbCpiCurrency"><?php foreach (currency_symbols() as $c => $sym): ?><option value="<?= e($c) ?>"<?= $c === $reg['cpi_currency'] ? ' selected' : '' ?>><?= e(trim($sym) === $c ? $c : trim($sym) . ' ' . $c) ?></option><?php endforeach; ?></select>
                                <div class="form-text">What your clients pay you per complete in your projects (most panels use USD).</div></div>
                            <div class="col-12 text-end mt-4"><button class="btn btn-primary" name="save_region" value="1"><i class="ri-earth-line"></i> Save region</button></div>
                        </form>
                    </div>
                </div>
                <script>
                (function () {
                    var regions = <?= json_encode(array_map(function ($r) { return ['cur' => $r[1], 'df' => $r[2], 'clock' => $r[3], 'tz' => $r[4]]; }, region_list())) ?>;
                    var euro = <?= json_encode(['AT', 'BE', 'CY', 'DE', 'EE', 'ES', 'FI', 'FR', 'GR', 'HR', 'IE', 'IT', 'LT', 'LU', 'LV', 'MT', 'NL', 'PT', 'SI', 'SK']) ?>;
                    function saleCur(c) { return c === 'IN' ? 'INR' : (c === 'GB' ? 'GBP' : (euro.indexOf(c) >= 0 ? 'EUR' : 'USD')); }
                    function set(id, v) { var el = document.getElementById(id); if (el && v) { el.value = v; } }
                    document.getElementById('pbCountry').addEventListener('change', function () {
                        var r = regions[this.value]; if (!r) { return; }
                        set('pbCurrency', saleCur(this.value)); set('pbDateFormat', r.df); set('pbClock', r.clock); set('pbTimezone', r.tz);
                    });
                    var mon = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
                    function preview() {
                        var out = document.getElementById('pbRegPreview'); if (!out) { return; }
                        try {
                            var tz = document.getElementById('pbTimezone').value;
                            var p = {}; new Intl.DateTimeFormat('en-GB', { timeZone: tz, year: 'numeric', month: '2-digit', day: '2-digit', hour: '2-digit', minute: '2-digit', hourCycle: 'h23' }).formatToParts(new Date()).forEach(function (x) { p[x.type] = x.value; });
                            var df = document.getElementById('pbDateFormat').value, d = '';
                            for (var i = 0; i < df.length; i++) { var c = df[i]; d += c === 'd' ? p.day : c === 'm' ? p.month : c === 'Y' ? p.year : c === 'M' ? mon[+p.month - 1] : c; }
                            var h = +p.hour, t = document.getElementById('pbClock').value === '24' ? p.hour + ':' + p.minute : ((h % 12) || 12) + ':' + p.minute + ' ' + (h < 12 ? 'AM' : 'PM');
                            out.textContent = d + ' ' + t;
                        } catch (e) {}
                    }
                    ['pbTimezone', 'pbDateFormat', 'pbClock', 'pbCountry'].forEach(function (id) { var el = document.getElementById(id); if (el) { el.addEventListener('change', function () { setTimeout(preview, 0); }); } });
                    document.getElementById('pbDetectRegion').addEventListener('click', function () {
                        setTimeout(preview, 0);
                        // The phone's time zone tells the country best; the browser language only if that fails.
                        var tz = ''; try { tz = Intl.DateTimeFormat().resolvedOptions().timeZone || ''; } catch (e) {}
                        if (tz === 'Asia/Calcutta') { tz = 'Asia/Kolkata'; }
                        var code = '';
                        Object.keys(regions).forEach(function (k) { if (!code && regions[k].tz === tz) { code = k; } });
                        if (!code) { var m = (navigator.language || '').match(/-([A-Za-z]{2})$/); if (m && regions[m[1].toUpperCase()]) { code = m[1].toUpperCase(); } }
                        if (code) { set('pbCountry', code); document.getElementById('pbCountry').dispatchEvent(new Event('change')); }
                        set('pbTimezone', tz);
                        this.innerHTML = '<i class="ri-check-line"></i> Detected – press Save region';
                    });
                })();
                </script>
                <div class="card">
                    <div class="card-header"><h5 class="card-title mb-0">Change password</h5></div>
                    <div class="card-body">
                        <form method="post" action="<?= e($pbAccAction) ?>" class="row g-3" autocomplete="off">
                            <?php if (!is_impersonating()): ?>
                            <div class="col-md-4"><label class="form-label">Current password</label><input type="password" name="current_password" class="form-control" required autocomplete="current-password"></div>
                            <?php endif; ?>
                            <div class="col-6 col-md-4"><label class="form-label">New password</label><input type="password" name="new_password" class="form-control" required autocomplete="new-password"></div>
                            <div class="col-6 col-md-4"><label class="form-label">Confirm password</label><input type="password" name="confirm_password" class="form-control" required autocomplete="new-password"></div>
                            <div class="col-12 text-end"><button class="btn btn-warning" name="change_password" value="1"><i class="ri-lock-password-line"></i> Change password</button></div>
                        </form>
                    </div>
                </div>

                <?php if (PB_TWOFA_ON && !is_impersonating()):
                    $tf = twofa_row('user', $id);
                    $tfSetup = (string) ($_SESSION['pb_2fa_setup'] ?? '');
                    $tfShow = $_SESSION['pb_2fa_show'] ?? null;
                    unset($_SESSION['pb_2fa_show']);
                    $tfMust = (int) $acc['role'] === 1; ?>
                <div class="card" id="two-step">
                    <div class="card-header d-flex align-items-center gap-2"><h5 class="card-title mb-0 flex-grow-1"><i class="ri-shield-keyhole-line"></i> Two-step login</h5>
                        <?= $tf['totp_secret'] !== '' ? '<span class="badge bg-success-subtle text-success">On</span>' : '<span class="badge bg-light text-muted">Off</span>' ?></div>
                    <div class="card-body">
                        <?php if ($tfShow): ?>
                            <div class="alert alert-warning mb-3"><b>Save these backup codes now.</b> They are shown only once. Each one lets you log in once if you lose your phone.</div>
                            <div class="pb-2fa-codes mb-3"><?php foreach ($tfShow as $c): ?><code><?= e($c) ?></code><?php endforeach; ?></div>
                        <?php endif; ?>

                        <?php if ($tfSetup !== ''): ?>
                            <div class="row g-4 align-items-center">
                                <div class="col-lg-6"><?= twofa_setup_html($tfSetup, (string) $acc['email']) ?></div>
                                <div class="col-lg-6">
                                    <form method="post" action="<?= e($pbAccAction) ?>" class="mb-2" autocomplete="off">
                                        <label class="form-label fw-semibold">3. Type the 6-digit code the app shows</label>
                                        <div class="input-group"><input name="code" class="form-control form-control-lg text-center" inputmode="numeric" autocomplete="one-time-code" maxlength="7" required placeholder="123 456">
                                        <button class="btn btn-primary" name="twofa" value="enable">Turn on</button></div>
                                    </form>
                                    <form method="post" action="<?= e($pbAccAction) ?>"><button class="btn btn-link px-0" name="twofa" value="cancel">Cancel</button></form>
                                </div>
                            </div>
                        <?php elseif ($tf['totp_secret'] === ''): ?>
                            <p class="text-muted mb-3">Log in with your password <b>and</b> a code from an app on your phone (Google Authenticator, Microsoft Authenticator or Authy). Even if someone steals your password, they cannot get in.</p>
                            <form method="post" action="<?= e($pbAccAction) ?>"><button class="btn btn-primary" name="twofa" value="start"><i class="ri-shield-check-line"></i> Set up two-step login</button></form>
                        <?php else: ?>
                            <p class="text-muted mb-3">On since <?= e(fmt_date((int) $tf['totp_on'])) ?> · <?= twofa_backup_left($tf) ?> backup codes left.<?= $tfMust ? ' Superadmin accounts always use two-step login.' : '' ?></p>
                            <form method="post" action="<?= e($pbAccAction) ?>" class="row g-2 align-items-end" autocomplete="off">
                                <div class="col-sm-4"><label class="form-label">Code from your app</label><input name="code" class="form-control text-center" inputmode="numeric" autocomplete="one-time-code" maxlength="7" required placeholder="123 456"></div>
                                <div class="col-sm-8 d-flex flex-wrap gap-2">
                                    <button class="btn btn-soft-primary" name="twofa" value="codes"><i class="ri-key-2-line"></i> New backup codes</button>
                                    <button class="btn btn-soft-secondary" name="twofa" value="move"><i class="ri-smartphone-line"></i> Move to a new phone</button>
                                    <?php if (!$tfMust): ?><button class="btn btn-soft-danger" name="twofa" value="off" onclick="return confirm('Turn off two-step login?');">Turn off</button><?php endif; ?>
                                </div>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endif; ?>
