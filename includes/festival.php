<?php
/*
 * Festival look and offers: around each festival or special day the website and the dashboard get a
 * string of lights on the top bar, a picture that moves in its empty part (Santa's sleigh...), a greeting card,
 * snow or other falling decorations, a thin festive line
 * An offer % set for the day really lowers plan prices for those days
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
        'christmas' => ['#dc2626', '#16a34a', ['❄', '•', '❄', '•'], ['#60a5fa', '#93c5fd', '#818cf8', '#a5b4fc']],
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
            'pic' => preg_match('/^[A-Za-z0-9_\-.]+$/', (string) ($s['pic'] ?? '')) ? (string) $s['pic'] : '',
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

/** Picture that moves in the empty part of the top bar: the one uploaded for the day, else a built-in one. */
function pb_festival_picture_url($slug, array $cfg = null)
{
    $cfg = $cfg ?: pb_festival_cfg();
    $pic = (string) ($cfg['f'][$slug]['pic'] ?? '');
    if ($pic !== '') {
        return storage_url($pic);
    }
    $own = PB_ROOT . '/assets/img/festivals/' . $slug . '.webp';
    return is_file($own) ? main_url() . '/assets/img/festivals/' . $slug . '.webp?v=' . (int) filemtime($own) : '';
}

/** Emoji that move in the top bar when the day has no picture. */
function pb_festival_ride($slug)
{
    $r = [
        'new_year' => '🎈🎉🎈', 'sankranti' => '🪁🪁', 'lohri' => '🔥🪁', 'childrens' => '🎈🎈🎈', 'diwali' => '🪔✨🪔',
        'holi' => '🎨💦', 'independence' => '🪁🪁', 'republic' => '🎈🎈', 'easter' => '🐇🥚', 'halloween' => '🎃🦇',
        'eid' => '🌙⭐', 'friendship' => '🎈🎈', 'valentine' => '💘', 'raksha' => '🎀', 'ganesh' => '🌺🪔',
        'navratri' => '🪔🌺', 'dussehra' => '🏹🔥', 'karwa_chauth' => '🌕🪔',
    ];
    return $r[$slug] ?? '';
}

/** Offer strip above plan prices (website pricing, home, Billing) while a real offer runs. */
function pb_festival_offer_banner_html()
{
    $f = pb_festival_current(false);
    if (!$f || $f['pct'] <= 0) {
        return '';
    }
    $note = $f['txt'] !== '' ? $f['txt'] : pb_festival_default_note($f['slug']);
    $note = str_replace(['{pct}', '{till}'], [(string) $f['pct'], date('j M', strtotime($f['to']))], $note);
    return '<div class="pb-offer-strip" style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;margin:0 0 18px;padding:12px 16px;border-radius:14px;color:#fff;'
        . 'background:linear-gradient(135deg,' . e($f['theme'][0]) . ',' . e($f['theme'][1]) . ');box-shadow:0 8px 24px rgba(0,0,0,.12);font-weight:600">'
        . '<span style="font-size:24px;line-height:1">🎁</span><span style="flex:1;min-width:200px">' . e($note) . '</span>'
        . '<span style="background:rgba(255,255,255,.22);border-radius:20px;padding:3px 10px;font-size:12px;font-weight:600">Prices below already include it</span></div>';
}

/** String of twinkling lights along the top edge of the top bar. */
function pb_festival_lights_html()
{
    $bulbs = ['#facc15', '#ef4444', '#22c55e', '#3b82f6', '#ec4899', '#f97316'];
    $h = '';
    for ($i = 0; $i < 70; $i++) {
        $h .= '<span style="--c:' . $bulbs[$i % count($bulbs)] . ';--d:-' . number_format(($i % 5) * 0.3, 1) . 's"></span>';
    }
    return '<div class="pb-ladi" id="pbLadi" aria-hidden="true">' . $h . '</div>';
}

/** The festive greeting card, line, lights, moving picture and falling decorations. $where: 'site' or 'dash'. */
function pb_festival_html($where = 'site')
{
    $f = pb_festival_current();
    if (!$f) {
        return '';
    }
    list($c1, $c2, $items, $colors) = $f['theme'];
    $emoji = '';
    foreach ($items as $it) {
        if ($it !== '●' && $it !== '❄' && $it !== '•') {
            $emoji = $it;
            break;
        }
    }
    $emoji = $emoji ?: ($f['slug'] === 'christmas' ? '🎄' : '✨');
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
    $pic = pb_festival_picture_url($f['slug']);
    $ride = $pic === '' ? pb_festival_ride($f['slug']) : '';
    $snow = $f['slug'] === 'christmas';
    $h = '<style>'
        . '.pb-fest-line{position:fixed;top:0;left:0;right:0;height:3px;z-index:2000;pointer-events:none;background:linear-gradient(90deg,var(--f1),var(--f2),#facc15,var(--f1));background-size:200% 100%;animation:pbFestSlide 6s linear infinite}'
        . '.pb-ladi{position:absolute;left:0;right:0;top:0;height:18px;display:flex;overflow:hidden;pointer-events:none;z-index:4}'
        . '.pb-ladi span{flex:none;position:relative;width:30px;height:8px;border-bottom:1.5px solid rgba(55,65,81,.55);border-radius:0 0 50% 50%}'
        . '.pb-ladi span:after{content:"";position:absolute;left:50%;bottom:-9px;margin-left:-3px;width:6px;height:9px;border-radius:50% 50% 45% 45%;background:var(--c);box-shadow:0 0 7px 1px var(--c);animation:pbFestBlink 1.3s ease-in-out infinite alternate;animation-delay:var(--d)}'
        . '.pb-santa{position:absolute;z-index:3;pointer-events:none;will-change:transform;animation:pbSantaIn 1.2s ease-out both}'
        . '.pb-santa-m{animation:pbSantaMove var(--t) ease-in-out infinite}.pb-santa-f{animation:pbSantaFace var(--t) steps(1) infinite}.pb-santa-b{animation:pbSantaBob 1.1s ease-in-out infinite alternate}'
        . '.pb-santa img{display:block;height:100%;width:auto;filter:drop-shadow(0 3px 4px rgba(0,0,0,.18))}.pb-santa-e{line-height:1;white-space:nowrap}'
        . '.pb-fest{position:fixed;left:20px;bottom:20px;z-index:1040;max-width:420px;display:flex;align-items:center;gap:10px;padding:10px 12px;border-radius:14px;color:#fff;'
        . 'background:linear-gradient(135deg,var(--f1),var(--f2));box-shadow:0 12px 32px rgba(0,0,0,.22);font:14px/1.35 system-ui,-apple-system,Segoe UI,Roboto,Arial,sans-serif;animation:pbFestIn .5s ease-out}'
        . '.pb-fs{display:none!important}.pb-fest[hidden]{display:none}.pb-fest-e{font-size:30px;line-height:1;animation:pbFestPulse 1.8s ease-in-out infinite}.pb-fest-t{flex:1;min-width:0}.pb-fest-t b{display:block;font-size:15px}.pb-fest-t span{opacity:.95;font-size:13px}'
        . '.pb-fest-b{flex:none;background:#fff;color:#111827!important;border-radius:20px;padding:6px 12px;font-weight:600;font-size:13px;text-decoration:none!important;white-space:nowrap}'
        . '.pb-fest-x{flex:none;background:rgba(255,255,255,.2);border:0;color:#fff;width:26px;height:26px;border-radius:50%;font-size:16px;line-height:26px;padding:0;cursor:pointer}'
        . '.pb-fest-fall{position:fixed;top:0;left:0;right:0;bottom:0;pointer-events:none;z-index:1039;overflow:hidden}.pb-fest-fall i{position:absolute;top:-40px;font-style:normal;text-shadow:0 0 3px rgba(59,130,246,.35);animation:pbFestFall linear infinite}'
        . '@keyframes pbFestFall{0%{transform:translate(0,0) rotate(0)}50%{transform:translate(18px,55vh) rotate(150deg)}100%{transform:translate(-6px,110vh) rotate(300deg)}}@keyframes pbFestIn{from{transform:translateY(20px);opacity:0}}'
        . '@keyframes pbFestBlink{from{opacity:.3}to{opacity:1}}@keyframes pbSantaIn{from{opacity:0;transform:translateY(-40px)}to{opacity:1;transform:none}}'
        . '@keyframes pbSantaMove{0%,100%{transform:translateX(0)}50%{transform:translateX(var(--dx))}}@keyframes pbSantaFace{0%{transform:scaleX(1)}50%{transform:scaleX(-1)}}'
        . '@keyframes pbSantaBob{from{transform:translateY(-3px) rotate(-2deg)}to{transform:translateY(3px) rotate(2deg)}}'
        . '@keyframes pbFestPulse{0%,100%{transform:scale(1)}50%{transform:scale(1.15)}}@keyframes pbFestSlide{to{background-position:200% 0}}'
        . '@media(min-width:992px){.pb-fest.pb-fest-dash{left:auto;right:20px}}'
        . '@media(max-width:991.98px){.pb-fest{left:10px;right:10px;max-width:none;bottom:calc(76px + env(safe-area-inset-bottom));gap:8px;padding:8px 10px}.pb-fest:not(.pb-fest-dash){right:84px}.pb-fl{display:none!important}.pb-fs{display:inline!important}'
        . '.pb-fest-e{font-size:24px}.pb-fest-t b{font-size:14px}.pb-fest-t span{font-size:12px}.pb-fest-b{padding:5px 10px;font-size:12px}.pb-ladi span{width:24px}}'
        . '@media(prefers-reduced-motion:reduce){.pb-fest-fall{display:none}.pb-fest,.pb-fest-e,.pb-fest-line,.pb-ladi span:after,.pb-santa,.pb-santa-m,.pb-santa-f,.pb-santa-b{animation:none!important}}'
        . '@media print{.pb-fest,.pb-fest-line,.pb-fest-fall,.pb-ladi,.pb-santa{display:none}}'
        . '</style>';
    $h .= '<div class="pb-fest-line" style="' . $vars . '"></div>';
    $h .= '<template id="pbLadiT">' . pb_festival_lights_html() . '</template>';
    $h .= '<div class="pb-fest' . ($where === 'dash' ? ' pb-fest-dash' : '') . '" id="pbFest" role="note" hidden style="' . $vars . '">'
        . '<span class="pb-fest-e" aria-hidden="true">' . $emoji . '</span>'
        . '<div class="pb-fest-t"><b>' . e($f['greeting']) . ($f['preview'] ? ' (preview)' : '') . '</b>'
        . ($offer !== '' ? '<span class="pb-fl">' . e($offer) . '</span><span class="pb-fs">' . e($f['pct'] . '% off all plans till ' . date('j M', strtotime($f['to']))) . '</span>' : '<span>Warm wishes from ' . e((string) setting('site_name')) . '</span>') . '</div>'
        . ($btn !== '' ? '<a class="pb-fest-b" href="' . e($link) . '" data-no-pjax>' . e($btn) . '</a>' : '')
        . '<button type="button" class="pb-fest-x" aria-label="Close">&times;</button></div>';
    // Lights hang along the top bar; the picture (or the day's emoji) moves to and fro in the widest empty
    // part of the top bar, never over its text; it is left out when there is no room (phones).
    $h .= '<script>(function(){var k=' . json_encode('pbFest:' . $key) . ',el=document.getElementById("pbFest"),dash=' . ($where === 'dash' ? 'true' : 'false') . ';if(!el){return;}'
        . 'var bar=document.getElementById(dash?"page-topbar":"header"),lt=document.getElementById("pbLadiT");'
        . 'if(bar&&lt&&!document.getElementById("pbLadi")){bar.appendChild(lt.content.firstElementChild.cloneNode(true));}'
        . 'var pic=' . json_encode($pic) . ',ride=' . json_encode($ride, JSON_UNESCAPED_UNICODE) . ',sa=null;'
        . 'function place(){if(!bar||(!pic&&!ride)){return;}if(sa){sa.remove();sa=null;}var br=bar.getBoundingClientRect();if(br.width<1){return;}'
        . 'var H=Math.min(br.height-14,pic?64:34),W=pic?H*1.5:H*ride.length*0.55,iv=[];'
        . 'bar.querySelectorAll("a,button,img,svg,input,span,h1,h2,h3,p,li,i,label").forEach(function(e){if(e.closest(".pb-ladi,.pb-santa")){return;}var r=e.getBoundingClientRect();'
        . 'if(r.width<2||r.height<2||r.bottom<br.top+19||r.top>br.bottom-4||r.width>br.width*0.6){return;}var cs=getComputedStyle(e);if(cs.visibility==="hidden"||cs.display==="none"){return;}iv.push([r.left-14,r.right+14]);});'
        . 'iv.sort(function(a,b){return a[0]-b[0];});var x=br.left+8,b0=0,b1=0;iv.forEach(function(v){if(v[0]-x>b1-b0){b0=x;b1=v[0];}x=Math.max(x,v[1]);});if(br.right-8-x>b1-b0){b0=x;b1=br.right-8;}'
        . 'if(b1-b0<W+10){return;}var dx=Math.max(0,b1-b0-W);sa=document.createElement("div");sa.className="pb-santa";sa.setAttribute("aria-hidden","true");'
        . 'sa.style.left=(b0-br.left)+"px";sa.style.top=((br.height-H)/2+4)+"px";sa.style.height=H+"px";'
        . 'var m=document.createElement("div"),fl=document.createElement("div"),bo=document.createElement("div");m.className="pb-santa-m";fl.className=pic?"pb-santa-f":"";bo.className="pb-santa-b";'
        . 'm.style.setProperty("--dx",dx+"px");m.style.setProperty("--t",Math.max(8,dx/28)+"s");fl.style.setProperty("--t",Math.max(8,dx/28)+"s");m.style.height=fl.style.height=bo.style.height="100%";'
        . 'if(pic){var im=new Image();im.src=pic;im.alt="";bo.appendChild(im);}else{bo.className+=" pb-santa-e";bo.style.fontSize=Math.round(H*0.8)+"px";bo.textContent=ride;}'
        . 'fl.appendChild(bo);m.appendChild(fl);sa.appendChild(m);bar.appendChild(sa);}'
        . 'var rt=null;function later(){clearTimeout(rt);rt=setTimeout(place,250);}setTimeout(place,300);window.addEventListener("load",later);window.addEventListener("resize",later);'
        . 'var st;try{st=window.localStorage;}catch(e){}'
        . 'if(!st||!st.getItem(k)){el.hidden=false;}'
        . 'var box=null;el.querySelector(".pb-fest-x").addEventListener("click",function(){el.remove();if(box){box.remove();}try{st.setItem(k,"1");}catch(e){}});'
        . 'if(window.matchMedia&&matchMedia("(prefers-reduced-motion: reduce)").matches){return;}'
        . 'var keep=' . ($snow ? 'true' : 'false') . '||!dash,s;try{s=window.sessionStorage;}catch(e){}'
        . 'if(!keep){if(s&&s.getItem(k)){return;}try{s.setItem(k,"1");}catch(e){}}'
        . 'if(!dash&&st&&st.getItem(k)&&!' . ($snow ? 'true' : 'false') . '){return;}'
        . 'var it=' . json_encode(array_values($items), JSON_UNESCAPED_UNICODE) . ',co=' . json_encode(array_values($colors)) . ';box=document.createElement("div");box.className="pb-fest-fall";box.setAttribute("aria-hidden","true");'
        . 'var n0=dash?(keep?18:14):(window.innerWidth<768?18:40);for(var i=0;i<n0;i++){var n=document.createElement("i"),j=i%it.length;n.textContent=it[j];if(co[j]){n.style.color=co[j];}'
        . 'n.style.left=(Math.random()*100)+"vw";n.style.fontSize=(it[j]==="•"?(14+Math.random()*12):(10+Math.random()*12))+"px";n.style.opacity=(.6+Math.random()*.4).toFixed(2);'
        . 'n.style.animationDuration=(keep?(9+Math.random()*9):(5+Math.random()*4))+"s";n.style.animationDelay=(keep?Math.random()*14:Math.random()*2.5)+"s";if(!keep){n.style.animationIterationCount="1";n.style.animationFillMode="forwards";}box.appendChild(n);}'
        . 'document.body.appendChild(box);if(!keep){setTimeout(function(){box.remove();},12000);}})();</script>';
    return $h;
}
