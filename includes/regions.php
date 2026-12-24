<?php
/*
 * Country settings: currency, date format, 12/24 hour clock and time zone.
 *
 * Every account has its own country, time zone, date format and currency.
 * apply_region() is called once per request. It makes PHP date() and the
 * MySQL connection use the account's time zone, so every date on screen
 * is local to that customer.
 *
 * The old text column assign.created_at is always written in India time
 * (legacy_now()) so older and newer rows stay consistent.
 */

/** Country code => [name, currency, date format, clock (12|24), default time zone]. */
function region_list()
{
    return [
        'IN' => ['India', 'INR', 'd-m-Y', '12', 'Asia/Kolkata'],
        'US' => ['United States', 'USD', 'm/d/Y', '12', 'America/New_York'],
        'GB' => ['United Kingdom', 'GBP', 'd/m/Y', '24', 'Europe/London'],
        'CA' => ['Canada', 'CAD', 'Y-m-d', '12', 'America/Toronto'],
        'AU' => ['Australia', 'AUD', 'd/m/Y', '12', 'Australia/Sydney'],
        'NZ' => ['New Zealand', 'NZD', 'd/m/Y', '12', 'Pacific/Auckland'],
        'IE' => ['Ireland', 'EUR', 'd/m/Y', '24', 'Europe/Dublin'],
        'DE' => ['Germany', 'EUR', 'd.m.Y', '24', 'Europe/Berlin'],
        'FR' => ['France', 'EUR', 'd/m/Y', '24', 'Europe/Paris'],
        'ES' => ['Spain', 'EUR', 'd/m/Y', '24', 'Europe/Madrid'],
        'IT' => ['Italy', 'EUR', 'd/m/Y', '24', 'Europe/Rome'],
        'NL' => ['Netherlands', 'EUR', 'd-m-Y', '24', 'Europe/Amsterdam'],
        'SE' => ['Sweden', 'SEK', 'Y-m-d', '24', 'Europe/Stockholm'],
        'CH' => ['Switzerland', 'CHF', 'd.m.Y', '24', 'Europe/Zurich'],
        'PL' => ['Poland', 'PLN', 'd.m.Y', '24', 'Europe/Warsaw'],
        'AE' => ['United Arab Emirates', 'AED', 'd/m/Y', '12', 'Asia/Dubai'],
        'SA' => ['Saudi Arabia', 'SAR', 'd/m/Y', '12', 'Asia/Riyadh'],
        'SG' => ['Singapore', 'SGD', 'd/m/Y', '12', 'Asia/Singapore'],
        'MY' => ['Malaysia', 'MYR', 'd/m/Y', '12', 'Asia/Kuala_Lumpur'],
        'PH' => ['Philippines', 'PHP', 'm/d/Y', '12', 'Asia/Manila'],
        'PK' => ['Pakistan', 'PKR', 'd-m-Y', '12', 'Asia/Karachi'],
        'BD' => ['Bangladesh', 'BDT', 'd-m-Y', '12', 'Asia/Dhaka'],
        'LK' => ['Sri Lanka', 'LKR', 'd-m-Y', '12', 'Asia/Colombo'],
        'NP' => ['Nepal', 'NPR', 'd-m-Y', '12', 'Asia/Kathmandu'],
        'ZA' => ['South Africa', 'ZAR', 'Y/m/d', '24', 'Africa/Johannesburg'],
        'NG' => ['Nigeria', 'NGN', 'd/m/Y', '12', 'Africa/Lagos'],
        'KE' => ['Kenya', 'KES', 'd/m/Y', '12', 'Africa/Nairobi'],
        'BR' => ['Brazil', 'BRL', 'd/m/Y', '24', 'America/Sao_Paulo'],
        'MX' => ['Mexico', 'MXN', 'd/m/Y', '24', 'America/Mexico_City'],
        'JP' => ['Japan', 'JPY', 'Y/m/d', '24', 'Asia/Tokyo'],
        'CN' => ['China', 'CNY', 'Y-m-d', '24', 'Asia/Shanghai'],
        'HK' => ['Hong Kong', 'HKD', 'd/m/Y', '12', 'Asia/Hong_Kong'],
        'KR' => ['South Korea', 'KRW', 'Y-m-d', '24', 'Asia/Seoul'],
    ];
}

/** Currency code => symbol. */
function currency_symbols()
{
    return ['INR' => '₹', 'USD' => '$', 'GBP' => '£', 'EUR' => '€', 'CAD' => 'CA$', 'AUD' => 'A$', 'NZD' => 'NZ$',
        'SEK' => 'kr ', 'CHF' => 'CHF ', 'PLN' => 'zł ', 'AED' => 'AED ', 'SAR' => 'SAR ', 'SGD' => 'S$', 'MYR' => 'RM ',
        'PHP' => '₱', 'PKR' => 'Rs ', 'BDT' => '৳', 'LKR' => 'Rs ', 'NPR' => 'Rs ', 'ZAR' => 'R ', 'NGN' => '₦', 'KES' => 'KSh ',
        'BRL' => 'R$', 'MXN' => 'MX$', 'JPY' => '¥', 'CNY' => '¥', 'HKD' => 'HK$', 'KRW' => '₩'];
}

/** Date formats people can pick on their profile. */
function date_format_choices()
{
    return ['d-m-Y' => '31-12-2026', 'd/m/Y' => '31/12/2026', 'd.m.Y' => '31.12.2026', 'm/d/Y' => '12/31/2026',
        'Y-m-d' => '2026-12-31', 'Y/m/d' => '2026/12/31', 'd M Y' => '31 Dec 2026', 'M d, Y' => 'Dec 31, 2026'];
}

function currency_symbol($code)
{
    $s = currency_symbols();
    return $s[strtoupper((string) $code)] ?? (strtoupper((string) $code) . ' ');
}

/** "$1,234.50" style text. Whole numbers drop the decimals. */
function fmt_money($amount, $currency = 'USD', $decimals = null)
{
    $amount = (float) $amount;
    if ($decimals === null) {
        $decimals = (floor($amount) == $amount || in_array(strtoupper($currency), ['JPY', 'KRW'], true)) ? 0 : 2;
    }
    return currency_symbol($currency) . number_format($amount, $decimals);
}

/** Region of a country code, falling back to the United States. */
function region_of($country)
{
    $list = region_list();
    $country = strtoupper((string) $country);
    return isset($list[$country]) ? $list[$country] : $list['US'];
}

function valid_timezone($tz)
{
    return is_string($tz) && $tz !== '' && in_array($tz, timezone_identifiers_list(), true);
}

/** Settings used for the current request (filled by apply_region()). */
function region_current(array $set = null)
{
    static $current = null;
    if ($set !== null) {
        $current = $set;
    }
    if ($current === null) {
        $r = region_of('IN');
        $current = ['country' => 'IN', 'timezone' => $r[4], 'date_format' => $r[2], 'time_format' => $r[3], 'currency' => $r[1], 'cpi_currency' => 'USD'];
    }
    return $current;
}

/** Builds the full settings of an account row, filling blanks from its country. */
function region_for_account(array $acc)
{
    $country = strtoupper((string) ($acc['country'] ?? '')) ?: 'IN';
    $r = region_of($country);
    $tz = valid_timezone($acc['timezone'] ?? '') ? $acc['timezone'] : $r[4];
    $df = isset(date_format_choices()[$acc['date_format'] ?? '']) ? $acc['date_format'] : $r[2];
    $tf = in_array($acc['time_format'] ?? '', ['12', '24'], true) ? $acc['time_format'] : $r[3];
    $cur = isset(currency_symbols()[$acc['currency'] ?? '']) ? $acc['currency'] : $r[1];
    $cpi = isset(currency_symbols()[$acc['cpi_currency'] ?? '']) ? $acc['cpi_currency'] : 'USD';
    return ['country' => $country, 'timezone' => $tz, 'date_format' => $df, 'time_format' => $tf, 'currency' => $cur, 'cpi_currency' => $cpi];
}

/** Makes PHP and MySQL use the logged-in account's time zone for this request. */
function apply_region(array $acc)
{
    global $conn;
    $reg = region_for_account($acc);
    region_current($reg);
    date_default_timezone_set($reg['timezone']);
    if ($conn instanceof mysqli) {
        $conn->query("SET time_zone = '" . tz_offset() . "'");
    }
    return $reg;
}

/** Current UTC offset of the active time zone, like "+05:30". */
function tz_offset($ts = null)
{
    $sec = (int) date('Z', $ts === null ? time() : (int) $ts);
    $sign = $sec < 0 ? '-' : '+';
    $sec = abs($sec);
    return sprintf('%s%02d:%02d', $sign, intdiv($sec, 3600), intdiv($sec % 3600, 60));
}

/** Now as the legacy text stored in created_at columns (always India time). */
function legacy_now($ts = null)
{
    $d = new DateTime('@' . ($ts === null ? time() : (int) $ts));
    $d->setTimezone(new DateTimeZone('Asia/Kolkata'));
    return $d->format('d-m-Y h:i:s A');
}

/** Turns a unix time or a legacy India-time text date into a unix time (0 if unknown). */
function to_ts($value)
{
    if ($value === null || $value === '') {
        return 0;
    }
    if (is_int($value) || ctype_digit((string) $value)) {
        return (int) $value;
    }
    $d = DateTime::createFromFormat('d-m-Y h:i:s A', (string) $value, new DateTimeZone('Asia/Kolkata'));
    if ($d) {
        return $d->getTimestamp();
    }
    $t = strtotime((string) $value);
    return $t ? $t : 0;
}

/** Date in the account's format, e.g. 12/31/2026. */
function fmt_date($value)
{
    $ts = to_ts($value);
    return $ts ? date(region_current()['date_format'], $ts) : '';
}

/** Time in the account's clock, e.g. 2:05 PM or 14:05. */
function fmt_time($value, $seconds = false)
{
    $ts = to_ts($value);
    if (!$ts) {
        return '';
    }
    $is24 = region_current()['time_format'] === '24';
    return date($is24 ? ($seconds ? 'H:i:s' : 'H:i') : ($seconds ? 'h:i:s A' : 'h:i A'), $ts);
}

/** Date and time in the account's format. */
function fmt_datetime($value, $seconds = false)
{
    $ts = to_ts($value);
    return $ts ? fmt_date($ts) . ' ' . fmt_time($ts, $seconds) : '';
}

/** Date and time on two lines, for narrow table cells. Returns HTML. */
function fmt_datetime_html($value)
{
    $ts = to_ts($value);
    return $ts ? '<span class="d-inline-block"><span class="text-nowrap">' . e(fmt_date($ts)) . '</span><br><small class="text-muted text-nowrap">' . e(fmt_time($ts)) . '</small></span>' : '';
}

/** Unix time of local midnight $daysAgo days back (0 = today). */
function day_start($daysAgo = 0)
{
    return $daysAgo ? strtotime("-$daysAgo days", strtotime('today')) : strtotime('today');
}

/** Unix time of the first second of this month (local). */
function month_start()
{
    return strtotime(date('Y-m-01 00:00:00'));
}

/** Money for a CPI amount in the account's CPI currency. */
function fmt_cpi($amount)
{
    return fmt_money($amount, region_current()['cpi_currency']);
}

/**
 * Best guess of a visitor's country: Cloudflare header first, then the browser language
 * (en-GB => GB). Returns '' when unknown.
 */
function detect_country()
{
    $cf = strtoupper((string) ($_SERVER['HTTP_CF_IPCOUNTRY'] ?? ''));
    if (preg_match('/^[A-Z]{2}$/', $cf) && $cf !== 'XX' && $cf !== 'T1') {
        return $cf;
    }
    $lang = (string) ($_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? '');
    if (preg_match('/^[a-z]{2,3}-([A-Z]{2})/i', $lang, $m)) {
        return strtoupper($m[1]);
    }
    return '';
}

/** Currency for a country, for prices on the public site. */
function country_currency($country)
{
    $list = region_list();
    $country = strtoupper((string) $country);
    return isset($list[$country]) ? $list[$country][1] : 'USD';
}

/** <option> list of countries. */
function country_options($selected)
{
    $out = '';
    $list = region_list();
    uasort($list, function ($a, $b) { return strcmp($a[0], $b[0]); });
    foreach ($list as $code => $r) {
        $out .= '<option value="' . $code . '"' . ($code === $selected ? ' selected' : '') . '>' . e($r[0]) . '</option>';
    }
    return $out;
}

/* ------------------------------------------------------------------ */
/* Selling prices: INR for India, GBP for the UK, EUR for euro        */
/* countries and USD for everyone else.                                */
/* ------------------------------------------------------------------ */

/** Currencies the plans are sold in. */
function sale_currencies()
{
    return ['INR', 'USD', 'GBP', 'EUR'];
}

/** Sale currency for a country code. */
function sale_currency_for($country)
{
    $country = strtoupper((string) $country);
    if ($country === 'IN') {
        return 'INR';
    }
    if ($country === 'GB') {
        return 'GBP';
    }
    $euro = ['AT', 'BE', 'CY', 'DE', 'EE', 'ES', 'FI', 'FR', 'GR', 'HR', 'IE', 'IT', 'LT', 'LU', 'LV', 'MT', 'NL', 'PT', 'SI', 'SK'];
    return in_array($country, $euro, true) ? 'EUR' : 'USD';
}

/**
 * The currency to show prices in: the visitor's own choice (cookie), else the logged-in
 * account's country, else a guess from the visitor's country, else INR (home market).
 */
function pricing_currency()
{
    $pick = strtoupper((string) ($_GET['currency'] ?? ''));
    if (in_array($pick, sale_currencies(), true)) {
        if (!headers_sent()) {
            // Plain header so it also works on PHP 7.2 (no options array in setcookie).
            header('Set-Cookie: pb_cur=' . $pick . '; Max-Age=31536000; Path=/; SameSite=Lax' . (request_is_https() ? '; Secure' : ''), false);
        }
        return $pick;
    }
    $cookie = strtoupper((string) ($_COOKIE['pb_cur'] ?? ''));
    if (in_array($cookie, sale_currencies(), true)) {
        return $cookie;
    }
    if (function_exists('current_user_id') && current_user_id() > 0) {
        // The account's "Billing currency" (profile page) when plans are sold in it, else its country.
        $reg = region_current();
        $own = strtoupper((string) ($reg['currency'] ?? ''));
        return in_array($own, sale_currencies(), true) ? $own : sale_currency_for($reg['country']);
    }
    // Only a guess from here on (browser language or default). Cloudflare's country is reliable;
    // otherwise the page checks the visitor's time zone in the browser (pricing_currency_fix_script).
    $country = detect_country();
    $GLOBALS['pb_cur_guess'] = !preg_match('/^[A-Z]{2}$/', strtoupper((string) ($_SERVER['HTTP_CF_IPCOUNTRY'] ?? '')));
    return $country !== '' ? sale_currency_for($country) : 'INR';
}

/**
 * Small script for pages with prices: when the currency was only guessed,
 * the browser's time zone picks the right one (India -> INR, UK -> GBP,
 * euro countries -> EUR, others -> USD) and reloads once with a cookie.
 * Many people in India use an "en-US" browser, so the language alone shows $.
 */
function pricing_currency_fix_script($cur)
{
    if (empty($GLOBALS['pb_cur_guess'])) {
        return '';
    }
    return '<script>(function(){try{var tz=(Intl.DateTimeFormat().resolvedOptions().timeZone||"");'
        . 'var c=/^Asia\/(Kolkata|Calcutta)$/.test(tz)?"INR":/^Europe\/(London|Belfast|Guernsey|Jersey|Isle_of_Man)$/.test(tz)?"GBP":'
        . '/^(Europe\/(Berlin|Paris|Madrid|Rome|Amsterdam|Brussels|Vienna|Dublin|Lisbon|Helsinki|Athens|Luxembourg|Monaco|Malta|Bratislava|Ljubljana|Tallinn|Riga|Vilnius|Zagreb|Nicosia|Busingen|Vatican|San_Marino|Andorra)|Atlantic\/(Madeira|Canary|Azores))$/.test(tz)?"EUR":"USD";'
        . 'if(c!==' . json_encode((string) $cur) . '&&!/(^|; )pb_cur=/.test(document.cookie)){document.cookie="pb_cur="+c+"; path=/; max-age=31536000; samesite=lax";location.reload();}}catch(e){}})();</script>';
}

/** Price of a plan in a sale currency (whole units), after a running festival offer. */
function plan_price($plan, $currency)
{
    $p = plan_price_full($plan, $currency);
    return function_exists('pb_festival_price') ? pb_festival_price($p) : $p;
}

/** Normal price of a plan in a sale currency (whole units), without any offer. */
function plan_price_full($plan, $currency)
{
    $currency = strtoupper((string) $currency);
    if ($plan === 'free') {
        return 0;
    }
    if ($currency === 'INR') {
        return (int) setting('price_' . $plan);
    }
    return (int) setting('price_' . $plan . '_' . strtolower($currency));
}
