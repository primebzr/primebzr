<?php
/*
 * Festival look and offers: around each festival or special day the website and the dashboard get a
 * cap on the logo, something flying by (Santa's sleigh, kites...), a greeting card, a thin festive line
 * and falling decorations. An offer % set for the day really lowers plan prices for those days
 * (plan_price uses it). Super Admin > Festivals & offers. Not used in sold copies.
 */

/**
 * Festivals (shared with the festival mail) plus special days that only change the look.
 * slug => [name, 'MM-DD' fixed, '' (date set every year) or 'sunN-MM' (Nth Sunday of the month), greeting].
 */
function pb_festival_list()
{
    $list = [];
    foreach (mail_festivals() as $slug => $f) {
        $list[$slug] = [$f[0], $f[1], $f[3] ?? ('Happy ' . $f[0])];
    }
    return $list + [
        'lohri' => ['Lohri', '01-13', 'Happy Lohri'],
        'sankranti' => ['Makar Sankranti', '01-14', 'Happy Makar Sankranti'],
        'valentine' => ["Valentine's Day", '02-14', "Happy Valentine's Day"],
        'womens_day' => ["Women's Day", '03-08', "Happy Women's Day"],
        'mothers_day' => ["Mother's Day", 'sun2-05', "Happy Mother's Day"],
        'fathers_day' => ["Father's Day", 'sun3-06', "Happy Father's Day"],
        'friendship' => ['Friendship Day', 'sun1-08', 'Happy Friendship Day'],
        'teachers' => ["Teachers' Day", '09-05', "Happy Teachers' Day"],
        'gandhi' => ['Gandhi Jayanti', '10-02', 'Remembering Bapu on Gandhi Jayanti'],
        'navratri' => ['Navratri', '', 'Happy Navratri'],
        'childrens' => ["Children's Day", '11-14', "Happy Children's Day"],
        'guru_nanak' => ['Guru Nanak Jayanti', '', 'Happy Gurpurab'],
        'easter' => ['Easter', 'easter', 'Happy Easter'],
        'halloween' => ['Halloween', '10-31', 'Happy Halloween'],
        'phool_dei' => ['Phool Dei', '', 'Phool Dei ki shubhkamnayein'],
        'harela' => ['Harela', '', 'Happy Harela'],
        'egas' => ['Egas Bagwal', '', 'Egas Bagwal ki shubhkamnayein'],
        'baisakhi' => ['Baisakhi', '', 'Happy Baisakhi'],
        'shivratri' => ['Maha Shivratri', '', 'Happy Maha Shivratri'],
        'ram_navami' => ['Ram Navami', '', 'Happy Ram Navami'],
        'buddha' => ['Buddha Purnima', '', 'Happy Buddha Purnima'],
        'janmashtami' => ['Janmashtami', '', 'Happy Janmashtami'],
        'karwa_chauth' => ['Karwa Chauth', '', 'Happy Karwa Chauth'],
        'bhai_dooj' => ['Bhai Dooj', '', 'Happy Bhai Dooj'],
    ];
}

/** Look of each day: [colour 1, colour 2, falling / hanging items, colours for the items or []]. */
function pb_festival_themes()
{
    return [
        'new_year' => ['#4f46e5', '#db2777', ['🎉', '✨', '🎊'], []],
        'republic' => ['#ff9933', '#138808', ['●', '●', '●'], ['#ff9933', '#1e3a8a', '#138808']],
        'holi' => ['#ec4899', '#8b5cf6', ['●', '●', '●', '●', '●'], ['#ec4899', '#8b5cf6', '#facc15', '#22c55e', '#3b82f6']],
        'eid' => ['#059669', '#ca8a04', ['🌙', '⭐', '✨'], []],
        'independence' => ['#ff9933', '#138808', ['●', '●', '●'], ['#ff9933', '#1e3a8a', '#138808']],
        'raksha' => ['#f97316', '#db2777', ['🎀', '✨', '💛'], []],
        'ganesh' => ['#f97316', '#dc2626', ['🌺', '🌼', '🪔'], []],
        'dussehra' => ['#dc2626', '#f59e0b', ['🏹', '🔥', '✨'], []],
        'diwali' => ['#f59e0b', '#b91c1c', ['🪔', '✨', '🌟'], []],
        'christmas' => ['#dc2626', '#16a34a', ['❄', '❄', '🎄', '⭐'], ['#93c5fd', '#bfdbfe', '', '']],
        'lohri' => ['#f59e0b', '#ea580c', ['🔥', '🪁', '✨'], []],
        'sankranti' => ['#f59e0b', '#0ea5e9', ['🪁', '☀', '✨'], ['', '#f59e0b', '']],
        'valentine' => ['#e11d48', '#db2777', ['❤', '💖', '🌹'], ['#e11d48', '', '']],
        'womens_day' => ['#9333ea', '#db2777', ['🌸', '💜', '✨'], []],
        'mothers_day' => ['#db2777', '#f472b6', ['💐', '🌷', '💖'], []],
        'fathers_day' => ['#2563eb', '#0f766e', ['⭐', '💙', '✨'], []],
        'friendship' => ['#f59e0b', '#ec4899', ['🌻', '💛', '🤝'], []],
        'teachers' => ['#0ea5e9', '#6366f1', ['📚', '✏️', '🍎'], []],
        'gandhi' => ['#ff9933', '#138808', ['🕊️', '●', '●'], ['', '#ff9933', '#138808']],
        'navratri' => ['#dc2626', '#f59e0b', ['🌺', '🪔', '✨'], []],
        'childrens' => ['#22c55e', '#3b82f6', ['🎈', '🎨', '⭐'], []],
        'guru_nanak' => ['#f59e0b', '#1e3a8a', ['🪔', '✨', '🙏'], []],
        'easter' => ['#a855f7', '#f59e0b', ['🐣', '🌷', '🥚'], []],
        'halloween' => ['#f97316', '#1f2937', ['🎃', '🦇', '👻'], []],
        'phool_dei' => ['#f59e0b', '#ec4899', ['🌼', '🌸', '🌺'], []],
        'harela' => ['#16a34a', '#84cc16', ['🌱', '🌿', '🍃'], []],
        'egas' => ['#f59e0b', '#b91c1c', ['🪔', '🔥', '✨'], []],
        'baisakhi' => ['#f59e0b', '#16a34a', ['🌾', '🥁', '✨'], []],
        'shivratri' => ['#1e40af', '#64748b', ['🔱', '🌙', '✨'], []],
        'ram_navami' => ['#f97316', '#facc15', ['🏹', '🌼', '✨'], []],
        'buddha' => ['#f59e0b', '#0ea5e9', ['🪷', '🌕', '✨'], []],
        'janmashtami' => ['#1d4ed8', '#facc15', ['🦚', '🌼', '✨'], []],
        'karwa_chauth' => ['#dc2626', '#f59e0b', ['🌕', '🪔', '💖'], []],
        'bhai_dooj' => ['#f97316', '#db2777', ['🪔', '💛', '✨'], []],
    ];
}

/** Days shown before / after each day when nothing is saved. */
function pb_festival_default_days($slug)
{
    $d = [
        'diwali' => [4, 1], 'christmas' => [3, 1], 'new_year' => [1, 1], 'holi' => [2, 1], 'eid' => [1, 2], 'navratri' => [0, 8],
        'valentine' => [1, 0], 'womens_day' => [0, 0], 'mothers_day' => [0, 0], 'fathers_day' => [0, 0], 'friendship' => [0, 0],
        'teachers' => [0, 0], 'gandhi' => [0, 0], 'childrens' => [0, 0], 'lohri' => [0, 0], 'sankranti' => [0, 1],
        'easter' => [1, 1], 'halloween' => [1, 0], 'phool_dei' => [0, 0], 'egas' => [0, 0], 'baisakhi' => [0, 0],
        'shivratri' => [0, 0], 'ram_navami' => [0, 0], 'buddha' => [0, 0], 'janmashtami' => [1, 0], 'karwa_chauth' => [0, 0], 'bhai_dooj' => [0, 0], 'harela' => [0, 1],
    ];
    return $d[$slug] ?? [1, 1];
}

/** Offer % used until the Super Admin saves their own: bigger festivals get more. */
function pb_festival_default_pct($slug)
{
    $p = [
        'diwali' => 15, 'new_year' => 15, 'holi' => 15, 'christmas' => 15,
        'dussehra' => 12, 'navratri' => 12, 'eid' => 12, 'independence' => 12, 'republic' => 12, 'raksha' => 12,
        'valentine' => 5, 'womens_day' => 5, 'mothers_day' => 5, 'fathers_day' => 5, 'friendship' => 5, 'teachers' => 5,
        'gandhi' => 5, 'childrens' => 5, 'halloween' => 5,
    ];
    return $p[$slug] ?? 10;
}

/** Saved settings: ['on' => bool, 'f' => [slug => ['b' => days before, 'a' => days after, 'pct' => offer %, 'txt' => offer note]]]. */
function pb_festival_cfg()
{
    $c = json_decode((string) setting('festival_cfg'), true);
    $c = is_array($c) ? $c : [];
    $out = ['on' => !isset($c['on']) || !empty($c['on']), 'f' => []];
    // Settings saved before the default offers (no 'v' yet): an offer of 0 takes the default.
    $old = (int) ($c['v'] ?? 0) < 2;
    foreach (array_keys(pb_festival_list()) as $slug) {
        $s = isset($c['f'][$slug]) && is_array($c['f'][$slug]) ? $c['f'][$slug] : [];
        list($b, $a) = pb_festival_default_days($slug);
        $out['f'][$slug] = [
            'b' => max(0, min(15, (int) ($s['b'] ?? $b))),
            'a' => max(0, min(15, (int) ($s['a'] ?? $a))),
            'pct' => max(0, min(90, (int) (!isset($s['pct']) || ($old && (int) $s['pct'] === 0) ? pb_festival_default_pct($slug) : $s['pct']))),
            'txt' => mb_substr((string) ($s['txt'] ?? ''), 0, 80),
        ];
    }
    return $out;
}

/**
 * Dates of the days that move every year: the ones saved on the Festivals page (shared with the
 * festival mail), else the 2027 dates from the Indian calendar (panchang / government holiday lists).
 */
function pb_festival_dates()
{
    return array_merge([
        'holi' => '2027-03-22', 'eid' => '2027-03-10', 'raksha' => '2027-08-17', 'ganesh' => '2027-09-04',
        'dussehra' => '2027-10-09', 'diwali' => '2027-10-29', 'navratri' => '2027-09-30', 'karwa_chauth' => '2027-10-18',
        'phool_dei' => '2027-03-15', 'harela' => '2027-07-16', 'egas' => '2027-11-10', 'baisakhi' => '2027-04-14',
        'shivratri' => '2027-03-06', 'ram_navami' => '2027-04-15', 'buddha' => '2027-05-20', 'janmashtami' => '2027-08-25',
        'bhai_dooj' => '2027-10-31', 'guru_nanak' => '2027-11-14',
    ], array_filter(mail_festival_saved(), function ($d) {
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $d) && $d >= '2027-01-01';
    }));
}

/** Date (Y-m-d) of a 'MM-DD' or 'sunN-MM' rule in a year. */
function pb_festival_rule_date($rule, $year)
{
    if ($rule === 'easter') {
        // Gregorian Easter Sunday (Meeus / Butcher).
        $a = $year % 19; $b = intdiv($year, 100); $c = $year % 100; $d = intdiv($b, 4); $e = $b % 4;
        $f = intdiv($b + 8, 25); $g = intdiv($b - $f + 1, 3); $h = (19 * $a + $b - $d - $g + 15) % 30;
        $i = intdiv($c, 4); $k = $c % 4; $l = (32 + 2 * $e + 2 * $i - $h - $k) % 7; $m = intdiv($a + 11 * $h + 22 * $l, 451);
        $month = intdiv($h + $l - 7 * $m + 114, 31);
        $day = (($h + $l - 7 * $m + 114) % 31) + 1;
        return sprintf('%04d-%02d-%02d', $year, $month, $day);
    }
    if (preg_match('/^sun(\d)-(\d{2})$/', $rule, $m)) {
        $first = strtotime($year . '-' . $m[2] . '-01 12:00');
        $toSun = (7 - (int) date('w', $first)) % 7;
        return date('Y-m-d', $first + ($toSun + 7 * ((int) $m[1] - 1)) * 86400);
    }
    return $year . '-' . $rule;
}

/** The day's show window that runs now or comes next: ['date', 'from', 'to'] (all Y-m-d), or null when no date is set. */
function pb_festival_window($slug, array $cfg = null)
{
    $cfg = $cfg ?: pb_festival_cfg();
    $f = pb_festival_list()[$slug] ?? null;
    if (!$f) {
        return null;
    }
    $set = $cfg['f'][$slug];
    $y = (int) date('Y');
    $dates = $f[1] !== '' ? [pb_festival_rule_date($f[1], $y - 1), pb_festival_rule_date($f[1], $y), pb_festival_rule_date($f[1], $y + 1)]
        : [(string) (pb_festival_dates()[$slug] ?? '')];
    $today = date('Y-m-d');
    $best = null;
    foreach ($dates as $d) {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $d)) {
            continue;
        }
        $t = strtotime($d . ' 12:00');
        $w = ['date' => $d, 'from' => date('Y-m-d', $t - $set['b'] * 86400), 'to' => date('Y-m-d', $t + $set['a'] * 86400)];
        if ($w['to'] >= $today && (!$best || $w['from'] < $best['from'])) {
            $best = $w;
        }
    }
    return $best;
}

/**
 * The day shown today, or null: ['slug', 'name', 'greeting', 'theme', 'pct', 'txt', 'to', 'preview'].
 * The Super Admin can see any day with ?fest_preview=<slug> (look only, prices never change for a preview).
 */
function pb_festival_current($allowPreview = true)
{
    static $cache = [];
    $key = $allowPreview ? 1 : 0;
    if (array_key_exists($key, $cache)) {
        return $cache[$key];
    }
    $cache[$key] = null;
    if ((function_exists('pb_licensed') && pb_licensed()) || !function_exists('mail_festivals')) {
        return null;
    }
    $cfg = pb_festival_cfg();
    $list = pb_festival_list();
    $themes = pb_festival_themes();
    $pick = '';
    $preview = false;
    $pv = (string) ($_GET['fest_preview'] ?? '');
    if ($allowPreview && $pv !== '' && isset($list[$pv], $themes[$pv]) && function_exists('is_superadmin') && is_superadmin()) {
        $pick = $pv;
        $preview = true;
    } elseif ($cfg['on']) {
        $today = date('Y-m-d');
        $bestGap = PHP_INT_MAX;
        foreach (array_keys($list) as $slug) {
            $w = pb_festival_window($slug, $cfg);
            if ($w && $w['from'] <= $today && $today <= $w['to'] && isset($themes[$slug])) {
                $gap = abs(strtotime($w['date']) - strtotime($today));
                // Nearest day wins; on the same day the one with the bigger offer.
                if ($gap < $bestGap || ($gap === $bestGap && $cfg['f'][$slug]['pct'] > $cfg['f'][$pick]['pct'])) {
                    $pick = $slug;
                    $bestGap = $gap;
                }
            }
        }
    }
    if ($pick === '') {
        return null;
    }
    $w = pb_festival_window($pick, $cfg);
    $cache[$key] = [
        'slug' => $pick, 'name' => $list[$pick][0], 'greeting' => $list[$pick][2],
        'theme' => $themes[$pick], 'pct' => $cfg['f'][$pick]['pct'], 'txt' => $cfg['f'][$pick]['txt'],
        'to' => $w ? $w['to'] : date('Y-m-d'), 'preview' => $preview,
    ];
    return $cache[$key];
}

/** Offer % running today (never from a preview), 0 when none. */
function pb_festival_offer_pct()
{
    $f = pb_festival_current(false);
    return $f ? (int) $f['pct'] : 0;
}

/** A plan price after the running festival offer. */
function pb_festival_price($price)
{
    $pct = pb_festival_offer_pct();
    return $pct > 0 && $price > 0 ? (int) round($price * (100 - $pct) / 100) : (int) $price;
}

/** "<s>old price</s> " before a price while an offer runs, else ''. */
function pb_festival_old_price_html($plan, $cur)
{
    if (pb_festival_offer_pct() <= 0 || $plan === 'free') {
        return '';
    }
    $full = plan_price_full($plan, $cur);
    return $full > 0 ? '<s class="pb-fest-old" style="opacity:.55;font-size:.6em;font-weight:500;margin-right:6px">' . e(fmt_money($full, $cur)) . '</s>' : '';
}

/** Offer note used when none is saved; {pct} and {till} fill themselves. */
function pb_festival_default_note($slug)
{
    $n = [
        'new_year' => 'New Year offer: {pct}% off all plans till {till}',
        'christmas' => 'Christmas sale: {pct}% off all plans till {till}',
        'diwali' => 'Diwali Dhamaka: {pct}% off all plans till {till}',
        'holi' => 'Holi rang offer: {pct}% off all plans till {till}',
        'dussehra' => 'Dussehra offer: {pct}% off all plans till {till}',
        'navratri' => 'Navratri special: {pct}% off all plans till {till}',
        'eid' => 'Eid special: {pct}% off all plans till {till}',
        'republic' => 'Republic Day offer: {pct}% off all plans till {till}',
        'independence' => 'Freedom offer: {pct}% off all plans till {till}',
        'raksha' => 'Rakhi special: {pct}% off all plans till {till}',
        'ganesh' => 'Ganpati Bappa offer: {pct}% off all plans till {till}',
        'valentine' => "Valentine's treat: {pct}% off all plans till {till}",
        'womens_day' => "Women's Day special: {pct}% off all plans today",
        'mothers_day' => "Mother's Day special: {pct}% off all plans today",
        'fathers_day' => "Father's Day special: {pct}% off all plans today",
        'friendship' => 'Friendship Day offer: {pct}% off all plans today',
        'teachers' => "Teachers' Day offer: {pct}% off all plans today",
        'childrens' => "Children's Day offer: {pct}% off all plans today",
        'halloween' => 'Spooky Halloween deal: {pct}% off all plans till {till}',
        'easter' => 'Easter offer: {pct}% off all plans till {till}',
    ];
    $name = pb_festival_list()[$slug][0] ?? 'Festival';
    return $n[$slug] ?? ($name . ' offer: {pct}% off all plans till {till}');
}

/** Small picture put on the logo: a Santa cap, a party cap, or the day's own sign. */
function pb_festival_hat_html($slug, $emoji)
{
    if ($slug === 'christmas') {
        return '<svg viewBox="0 0 64 50" width="38" height="30" aria-hidden="true"><path d="M8 40C12 20 28 6 48 8c-4 6-6 14-4 24z" style="fill:#dc2626!important"/>'
            . '<path d="M48 8c4 2 6 6 6 10" style="stroke:#dc2626!important;fill:none!important" stroke-width="7" stroke-linecap="round"/>'
            . '<rect x="2" y="36" width="46" height="11" rx="5.5" style="fill:#fff!important" stroke="#e5e7eb"/><circle cx="55" cy="22" r="6.5" style="fill:#fff!important" stroke="#e5e7eb"/></svg>';
    }
    if ($slug === 'new_year' || $slug === 'childrens') {
        return '<svg viewBox="0 0 40 50" width="26" height="32" aria-hidden="true"><path d="M20 6L35 46H5z" style="fill:#4f46e5!important"/>'
            . '<path d="M14 22h12l2.5 7h-17zM9.5 34h21l2.5 7h-26z" style="fill:#facc15!important"/><circle cx="20" cy="6" r="5" style="fill:#db2777!important"/></svg>';
    }
    return '<span style="font-size:22px;line-height:1">' . $emoji . '</span>';
}

/** What flies across the screen now and then: Santa's sleigh, kites, balloons... ('' = nothing). */
function pb_festival_ride($slug)
{
    $r = [
        'christmas' => '🦌🦌🛷🎅', 'new_year' => '🎈🎈🎉🎈', 'sankranti' => '🪁 🪁   🪁', 'lohri' => '🪁 🪁',
        'childrens' => '🎈🎈🎈', 'diwali' => '🚀✨', 'holi' => '💦🎨💦', 'independence' => '🪁 🪁 🪁', 'republic' => '🎈🎈🎈',
        'easter' => '🐇🥚', 'halloween' => '🧹🦇🦇', 'eid' => '🌙⭐', 'friendship' => '🎈🎈', 'valentine' => '💘',
    ];
    return $r[$slug] ?? '';
}

/** The festive greeting card, line, logo cap, flying ride and falling decorations. $where: 'site' or 'dash'. */
function pb_festival_html($where = 'site')
{
    $f = pb_festival_current();
    if (!$f) {
        return '';
    }
    list($c1, $c2, $items, $colors) = $f['theme'];
    $emoji = '';
    foreach ($items as $it) {
        if ($it !== '●' && $it !== '❄') {
            $emoji = $it;
            break;
        }
    }
    $emoji = $emoji ?: '✨';
    $offer = '';
    if ($f['pct'] > 0) {
        $note = $f['txt'] !== '' ? $f['txt'] : pb_festival_default_note($f['slug']);
        $offer = str_replace(['{pct}', '{till}'], [(string) $f['pct'], date('j M', strtotime($f['to']))], $note);
    }
    $isAdmin = function_exists('is_superadmin') && is_superadmin();
    if ($where === 'dash') {
        $link = $isAdmin ? main_url() . '/dashboard/superadmin/festivals' : main_url() . '/dashboard/billing';
        $btn = $isAdmin ? 'Settings' : ($offer !== '' ? 'Get offer' : '');
    } else {
        $link = main_url() . '/pricing';
        $btn = $offer !== '' ? 'See plans' : '';
    }
    $key = $f['slug'] . '-' . $f['to'] . ($f['preview'] ? '-p' : '');
    $vars = '--f1:' . e($c1) . ';--f2:' . e($c2);
    $ride = pb_festival_ride($f['slug']);
    $h = '<style>'
        . '.pb-fest-line{position:fixed;top:0;left:0;right:0;height:4px;z-index:2000;pointer-events:none;background:linear-gradient(90deg,var(--f1),var(--f2),#facc15,var(--f1));background-size:200% 100%;animation:pbFestSlide 6s linear infinite}'
        . '.pb-hat-host{position:relative!important}.pb-hat{position:absolute;left:-14px;top:-16px;z-index:3;pointer-events:none;transform:rotate(-18deg);transform-origin:60% 90%;animation:pbHatWiggle 3s ease-in-out infinite;filter:drop-shadow(0 2px 2px rgba(0,0,0,.18))}'
        . '.pb-hat svg{display:block}.logo-sm .pb-hat{left:-6px;top:-14px;transform:rotate(-18deg) scale(.7)}'
        . '.pb-ride{position:fixed;left:0;top:var(--rt,110px);z-index:1038;pointer-events:none;font-size:34px;white-space:nowrap;line-height:1;will-change:transform;animation:pbRide 13s linear forwards}'
        . '.pb-ride i{display:inline-block;font-style:normal;white-space:pre;animation:pbRideBob 1s ease-in-out infinite alternate}.pb-ride i:nth-child(even){animation-delay:.5s}'
        . '.pb-fest{position:fixed;left:20px;bottom:20px;z-index:1040;max-width:420px;display:flex;align-items:center;gap:10px;padding:10px 12px;border-radius:14px;color:#fff;'
        . 'background:linear-gradient(135deg,var(--f1),var(--f2));box-shadow:0 12px 32px rgba(0,0,0,.22);font:14px/1.35 system-ui,-apple-system,Segoe UI,Roboto,Arial,sans-serif;animation:pbFestIn .5s ease-out}'
        . '.pb-fs{display:none!important}.pb-fest[hidden]{display:none}.pb-fest-e{font-size:30px;line-height:1;animation:pbFestPulse 1.8s ease-in-out infinite}.pb-fest-t{flex:1;min-width:0}.pb-fest-t b{display:block;font-size:15px}.pb-fest-t span{opacity:.95;font-size:13px}'
        . '.pb-fest-b{flex:none;background:#fff;color:#111827!important;border-radius:20px;padding:6px 12px;font-weight:600;font-size:13px;text-decoration:none!important;white-space:nowrap}'
        . '.pb-fest-x{flex:none;background:rgba(255,255,255,.2);border:0;color:#fff;width:26px;height:26px;border-radius:50%;font-size:16px;line-height:26px;padding:0;cursor:pointer}'
        . '.pb-fest-fall{position:fixed;top:0;left:0;right:0;bottom:0;pointer-events:none;z-index:1039;overflow:hidden}.pb-fest-fall i{position:absolute;top:-40px;font-style:normal;animation:pbFestFall linear infinite}'
        . '@keyframes pbFestFall{0%{transform:translateY(0) rotate(0)}100%{transform:translateY(110vh) rotate(300deg)}}@keyframes pbFestIn{from{transform:translateY(20px);opacity:0}}'
        . '@keyframes pbHatWiggle{0%,100%{transform:rotate(-18deg)}50%{transform:rotate(-8deg)}}@keyframes pbRideBob{from{transform:translateY(-4px)}to{transform:translateY(4px)}}'
        . '@keyframes pbRide{from{transform:translateX(105vw)}to{transform:translateX(-120%)}}'
        . '@keyframes pbFestPulse{0%,100%{transform:scale(1)}50%{transform:scale(1.15)}}@keyframes pbFestSlide{to{background-position:200% 0}}'
        . '@media(min-width:992px){.pb-fest.pb-fest-dash{left:auto;right:20px}}'
        . '@media(max-width:991.98px){.pb-fest{left:10px;right:10px;max-width:none;bottom:calc(76px + env(safe-area-inset-bottom))}.pb-fest:not(.pb-fest-dash){right:84px}.pb-fl{display:none!important}.pb-fs{display:inline!important}.pb-fest{gap:8px;padding:8px 10px}.pb-fest-e{font-size:24px}.pb-fest-t b{font-size:14px}.pb-fest-t span{font-size:12px}.pb-fest-b{padding:5px 10px;font-size:12px}.pb-ride{font-size:26px}.pb-hat{left:-10px;top:-13px}.pb-hat svg{width:30px;height:24px}}'
        . '@media(prefers-reduced-motion:reduce){.pb-fest-fall,.pb-ride{display:none}.pb-fest,.pb-fest-e,.pb-hat,.pb-fest-line{animation:none!important}}'
        . '@media print{.pb-fest,.pb-fest-line,.pb-fest-fall,.pb-ride,.pb-hat{display:none}}'
        . '</style>';
    $h .= '<div class="pb-fest-line" style="' . $vars . '"></div>';
    $h .= '<template id="pbHatT"><span class="pb-hat" aria-hidden="true">' . pb_festival_hat_html($f['slug'], $emoji) . '</span></template>';
    $h .= '<div class="pb-fest' . ($where === 'dash' ? ' pb-fest-dash' : '') . '" id="pbFest" role="note" hidden style="' . $vars . '">'
        . '<span class="pb-fest-e" aria-hidden="true">' . $emoji . '</span>'
        . '<div class="pb-fest-t"><b>' . e($f['greeting']) . ($f['preview'] ? ' (preview)' : '') . '</b>'
        . ($offer !== '' ? '<span class="pb-fl">' . e($offer) . '</span><span class="pb-fs">' . e($f['pct'] . '% off all plans till ' . date('j M', strtotime($f['to']))) . '</span>' : '<span>Warm wishes from ' . e((string) setting('site_name')) . '</span>') . '</div>'
        . ($btn !== '' ? '<a class="pb-fest-b" href="' . e($link) . '" data-no-pjax>' . e($btn) . '</a>' : '')
        . '<button type="button" class="pb-fest-x" aria-label="Close">&times;</button></div>';
    // Cap on every logo; the card can be closed; on the website decorations keep falling gently and the
    // ride flies by every 35 s; on the dashboard one burst and one ride per visit.
    $rideChars = $ride === '' ? [] : preg_split('//u', $ride, -1, PREG_SPLIT_NO_EMPTY);
    $h .= '<script>(function(){var k=' . json_encode('pbFest:' . $key) . ',el=document.getElementById("pbFest"),dash=' . ($where === 'dash' ? 'true' : 'false') . ';if(!el){return;}'
        . 'var t=document.getElementById("pbHatT");'
        . 'if(t){document.querySelectorAll(dash?".navbar-brand-box .logo-lg,.navbar-brand-box .logo-sm,.pb-m-logo":"#header .logo a").forEach(function(h){if(h.querySelector(".pb-hat")){return;}h.classList.add("pb-hat-host");if(getComputedStyle(h).display==="inline"){h.style.display="inline-block";}var ht=t.content.firstElementChild.cloneNode(true);h.appendChild(ht);var im=h.querySelector("img");if(im){var fit=function(){if(im.offsetHeight){ht.style.top=(im.offsetTop-15)+"px";ht.style.left=(im.offsetLeft-14)+"px";}};fit();im.addEventListener("load",fit);window.addEventListener("load",fit);}});}'
        . 'var st;try{st=window.localStorage;}catch(e){}'
        . 'if(!st||!st.getItem(k)){el.hidden=false;}'
        . 'var box=null;el.querySelector(".pb-fest-x").addEventListener("click",function(){el.remove();if(box){box.remove();}try{st.setItem(k,"1");}catch(e){}});'
        . 'if(window.matchMedia&&matchMedia("(prefers-reduced-motion: reduce)").matches){return;}'
        . 'var rc=' . json_encode($rideChars, JSON_UNESCAPED_UNICODE) . ';'
        . 'function ride(){if(!rc.length||document.hidden){return;}var r=document.createElement("div");r.className="pb-ride";r.setAttribute("aria-hidden","true");'
        . 'var bar=document.getElementById(dash?"page-topbar":"header");r.style.setProperty("--rt",((bar?bar.getBoundingClientRect().bottom:70)+10+Math.random()*60)+"px");'
        . 'rc.forEach(function(c){var i=document.createElement("i");i.textContent=c;r.appendChild(i);});document.body.appendChild(r);setTimeout(function(){r.remove();},13500);}'
        . 'var s;try{s=window.sessionStorage;}catch(e){}'
        . 'if(dash&&s&&s.getItem(k)){return;}if(dash){try{s.setItem(k,"1");}catch(e){}}'
        . 'setTimeout(ride,1500);if(!dash){setInterval(ride,35000);}'
        . 'if(!dash&&st&&st.getItem(k)){return;}'
        . 'var it=' . json_encode(array_values($items), JSON_UNESCAPED_UNICODE) . ',co=' . json_encode(array_values($colors)) . ';box=document.createElement("div");box.className="pb-fest-fall";box.setAttribute("aria-hidden","true");'
        . 'var n0=dash?14:(window.innerWidth<768?10:16);for(var i=0;i<n0;i++){var n=document.createElement("i"),j=i%it.length;n.textContent=it[j];if(co[j]){n.style.color=co[j];}'
        . 'n.style.left=(Math.random()*100)+"vw";n.style.fontSize=(12+Math.random()*14)+"px";n.style.opacity=(.55+Math.random()*.4).toFixed(2);'
        . 'n.style.animationDuration=(dash?(5+Math.random()*4):(9+Math.random()*9))+"s";n.style.animationDelay=(dash?Math.random()*2.5:Math.random()*14)+"s";if(dash){n.style.animationIterationCount="1";n.style.animationFillMode="forwards";}box.appendChild(n);}'
        . 'document.body.appendChild(box);if(dash){setTimeout(function(){box.remove();},12000);}})();</script>';
    return $h;
}
