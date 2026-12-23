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
        'diwali' => [4, 2], 'christmas' => [3, 1], 'new_year' => [2, 1], 'holi' => [3, 1], 'eid' => [2, 2], 'navratri' => [0, 6],
        'dussehra' => [2, 1], 'independence' => [2, 1], 'republic' => [2, 1], 'raksha' => [2, 1],
        'valentine' => [2, 0], 'sankranti' => [1, 1], 'halloween' => [2, 0], 'janmashtami' => [1, 1], 'harela' => [1, 1],
    ];
    return $d[$slug] ?? [1, 1];
}

/** Every day runs at least 3 and at most 7 days in all (days before + the day + days after). */
function pb_festival_fit_days($b, $a)
{
    $b = max(0, min(6, (int) $b));
    $a = max(0, min(6, (int) $a));
    while ($b + $a + 1 < 3) {
        if ($b <= $a) { $b++; } else { $a++; }
    }
    while ($b + $a + 1 > 7) {
        if ($b >= $a) { $b--; } else { $a--; }
    }
    return [$b, $a];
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
        // Settings saved before the 3-7 day rule (v < 3) take the new default days.
        list($b, $a) = (int) ($c['v'] ?? 0) >= 3 ? pb_festival_fit_days($s['b'] ?? $b, $s['a'] ?? $a) : pb_festival_fit_days($b, $a);
        $out['f'][$slug] = [
            'b' => $b,
            'a' => $a,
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

/** The day the price notes show: the previewed one for the Super Admin's preview, else the running one. */
function pb_festival_shown()
{
    $p = pb_festival_current(true);
    return $p && $p['preview'] ? $p : pb_festival_current(false);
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

/** The day's own emoji (the first of its decorations that is not a plain dot or snowflake). */
function pb_festival_emoji(array $f)
{
    foreach ($f['theme'][2] as $it) {
        if ($it !== '●' && $it !== '❄' && $it !== '•') {
            return $it;
        }
    }
    return $f['slug'] === 'christmas' ? '🎄' : '✨';
}

/** Under a plan price while an offer runs: '% OFF' tag on the card ($tag) and 'Christmas price · you save X'. */
function pb_festival_save_html($plan, $cur, $tag = true)
{
    $f = pb_festival_shown();
    if (!$f || $f['pct'] <= 0 || $plan === 'free') {
        return '';
    }
    $full = plan_price_full($plan, $cur);
    $save = $f['preview'] ? $full - (int) round($full * (100 - (int) $f['pct']) / 100) : $full - plan_price($plan, $cur);
    if ($save <= 0) {
        return '';
    }
    $bg = 'linear-gradient(135deg,' . e($f['theme'][0]) . ',' . e($f['theme'][1]) . ')';
    return ($tag ? '<span class="pb-fest-tag" style="position:absolute;top:16px;right:16px;z-index:2;background:' . $bg . ';color:#fff;font-size:12px;font-weight:800;padding:5px 11px;border-radius:999px;box-shadow:0 6px 14px rgba(0,0,0,.15);white-space:nowrap">' . pb_festival_emoji($f) . ' ' . (int) $f['pct'] . '% OFF</span>' : '')
        . '<div class="pb-fest-save" style="display:inline-block;margin:6px 0 4px;padding:4px 11px;border-radius:999px;font-size:12.5px;font-weight:700;color:#fff;background:' . $bg . '">' . e($f['name'] . ' price · you save ' . fmt_money($save, $cur) . ' · till ' . date('j M', strtotime($f['to']))) . '</div>';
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

/** Short happy messages for the header gift box: the day's own first, then ones that fit any day. */
function pb_festival_gift_msgs($slug)
{
    $own = [
        'christmas' => [
            'Every survey you close on time is a gift your client remembers. Merry Christmas! 🎄',
            'Santa checks his list twice. Your live reports check every lead for you, so you can enjoy the holidays.',
            'This Christmas, give yourself the gift of clean data and calm deadlines.',
            'Small steps every day make big projects. You are doing great. Merry Christmas! 🎅',
            'Wrap up the year strong: one dashboard for every project, vendor and redirect.',
        ],
        'new_year' => [
            'New year, new projects, bigger wins. You have got this! 🎉',
            'Start the year organised: every project, vendor and lead in one place.',
            'This year, spend less time on spreadsheets and more time growing your business.',
            'Cheers to more completes and fewer headaches in the year ahead! 🥂',
        ],
        'diwali' => [
            'May your projects shine as bright as the diyas tonight. Happy Diwali! 🪔',
            'Light up your business: clear numbers, happy clients, steady growth.',
            'Shubh Diwali! Wishing you new clients and record completes this season.',
        ],
        'holi' => [
            'Add colour to your reports this Holi. Happy Holi! 🎨',
            'Let every colour of Holi bring a new success to your team.',
        ],
        'eid' => [
            'Eid Mubarak! May this day bring peace, joy and growth to your team. 🌙',
            'Celebrate with family today. Your dashboard keeps counting for you.',
        ],
        'independence' => ['Freedom from spreadsheet chaos feels good. Happy Independence Day! 🇮🇳', 'Build something your country is proud of, one project at a time.'],
        'republic' => ['Happy Republic Day! Run your work with rules that keep everyone fair. 🇮🇳', 'Strong systems make strong teams. Happy Republic Day!'],
        'navratri' => ['Nine nights of energy: may your work move with the same rhythm. Happy Navratri! 🪔'],
        'dussehra' => ['Good wins over bad. May clean data win over messy sheets. Happy Dussehra! 🏹'],
        'raksha' => ['A promise to protect: just like the Fraud Shield protects your projects. Happy Raksha Bandhan!'],
        'valentine' => ['Love what you do and it shows in every report. Happy Valentine\'s Day! ❤️'],
        'friendship' => ['Good vendors are good friends. Happy Friendship Day! 🤝'],
        'womens_day' => ['To every woman leading a team or a project: thank you. Happy Women\'s Day! 💐'],
        'mothers_day' => ['Happy Mother\'s Day to every mom who also runs a business! 💐'],
        'fathers_day' => ['Happy Father\'s Day to every dad building something great! 👔'],
        'teachers' => ['Every great team has a great teacher behind it. Happy Teachers\' Day! 📚'],
        'halloween' => ['No scary numbers here: just clear reports. Happy Halloween! 🎃'],
    ];
    $any = [
        'Today is a good day to start a new project. 🚀',
        'Celebrate today: you are building something that grows every day.',
        'Happy clients start with clear numbers. You are on the right track! ✨',
        'Take a moment to celebrate how far your team has come.',
    ];
    return array_merge($own[$slug] ?? [], $any);
}

/** URL of one of a day's decoration pictures (assets/img/festivals/{slug}-{name}.webp), '' when there is none. */
function pb_festival_art($slug, $name)
{
    $file = PB_ROOT . '/assets/img/festivals/' . $slug . '-' . $name . '.webp';
    return is_file($file) ? main_url() . '/assets/img/festivals/' . $slug . '-' . $name . '.webp?v=' . (int) filemtime($file) : '';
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
    $f = pb_festival_shown();
    if (!$f || $f['pct'] <= 0) {
        return '';
    }
    $note = $f['txt'] !== '' ? $f['txt'] : pb_festival_default_note($f['slug']);
    $note = str_replace(['{pct}', '{till}'], [(string) $f['pct'], date('j M', strtotime($f['to']))], $note);
    return '<div class="pb-offer-strip" style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;margin:0 0 18px;padding:12px 16px;border-radius:14px;color:#fff;'
        . 'background:linear-gradient(135deg,' . e($f['theme'][0]) . ',' . e($f['theme'][1]) . ');box-shadow:0 8px 24px rgba(0,0,0,.12);font-weight:600">'
        . (($wr = pb_festival_art($f['slug'], 'wreath')) !== '' ? '<img src="' . e($wr) . '" alt="" width="52" height="46" style="width:52px;height:auto;margin:-8px 0;filter:drop-shadow(0 3px 5px rgba(0,0,0,.25))">' : '<span style="font-size:24px;line-height:1">🎁</span>')
        . '<span style="flex:1;min-width:200px">' . e($note) . '<span style="display:block;font-size:13px;opacity:.95">⏳ Hurry, ends in <b data-pb-end="' . (strtotime($f['to'] . ' 23:59:59') * 1000) . '" style="font-variant-numeric:tabular-nums"></b></span></span>'
        . '<span style="background:rgba(255,255,255,.22);border-radius:20px;padding:3px 10px;font-size:12px;font-weight:600">' . ($f['preview'] ? 'Preview only · real prices are not changed' : 'Prices below already include it') . '</span></div>';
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

/** Cap put on the logo for some days ('' = none): a Santa cap at Christmas, a party cap at New Year. */
function pb_festival_hat_html($slug)
{
    if ($slug === 'christmas') {
        return '<svg viewBox="0 0 64 50" aria-hidden="true"><path d="M8 40C12 20 28 6 48 8c-4 6-6 14-4 24z" style="fill:#dc2626!important"/>'
            . '<path d="M48 8c4 2 6 6 6 10" style="stroke:#dc2626!important;fill:none!important" stroke-width="7" stroke-linecap="round"/>'
            . '<rect x="2" y="36" width="46" height="11" rx="5.5" style="fill:#fff!important" stroke="#e5e7eb"/><circle cx="55" cy="22" r="6.5" style="fill:#fff!important" stroke="#e5e7eb"/></svg>';
    }
    if ($slug === 'new_year' || $slug === 'childrens') {
        return '<svg class="pb-cone" viewBox="0 0 40 50" aria-hidden="true"><path d="M20 6L35 46H5z" style="fill:#4f46e5!important"/>'
            . '<path d="M14 22h12l2.5 7h-17zM9.5 34h21l2.5 7h-26z" style="fill:#facc15!important"/><circle cx="20" cy="6" r="5" style="fill:#db2777!important"/></svg>';
    }
    return '';
}

/** The festive greeting card, welcome popup, line, lights, logo cap, moving picture and falling decorations. $where: 'site' or 'dash'. */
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
        $btn = $isAdmin ? 'Settings' : ($offer !== '' ? 'Grab offer' : '');
    } else {
        $link = main_url() . '/pricing';
        $btn = $offer !== '' ? 'Grab offer' : '';
    }
    $key = $f['slug'] . '-' . $f['to'] . ($f['preview'] ? '-p' : '');
    $vars = '--f1:' . e($c1) . ';--f2:' . e($c2);
    $pic = pb_festival_picture_url($f['slug']);
    $cfgNow = pb_festival_cfg();
    $ban = (string) ($cfgNow['f'][$f['slug']]['pic'] ?? '') === '' ? pb_festival_art($f['slug'], 'banner') : '';
    $art = [];
    foreach (['garland', 'tree', 'reindeer', 'snowman', 'stocking'] as $an) {
        $art[$an] = pb_festival_art($f['slug'], $an);
    }
    $ride = $pic === '' ? pb_festival_ride($f['slug']) : '';
    $snow = $f['slug'] === 'christmas';
    $endMs = strtotime($f['to'] . ' 23:59:59') * 1000;
    $hat = pb_festival_hat_html($f['slug']);
    $site = (string) setting('site_name');
    // The welcome popup: once per day for visitors and customers (not for the Super Admin, except in a preview).
    $pop = $f['preview'] || !($where === 'dash' && $isAdmin);
    $h = '<style>'
        . '.pb-fest-line{position:fixed;top:0;left:0;right:0;height:3px;z-index:2000;pointer-events:none;background:linear-gradient(90deg,var(--f1),var(--f2),#facc15,var(--f1));background-size:200% 100%;animation:pbFestSlide 6s linear infinite}'
        . '.pb-ladi{position:absolute;left:0;right:0;top:0;height:18px;display:flex;overflow:hidden;pointer-events:none;z-index:4}'
        . '.pb-ladi span{flex:none;position:relative;width:30px;height:8px;border-bottom:1.5px solid rgba(55,65,81,.55);border-radius:0 0 50% 50%}'
        . '.pb-ladi span:after{content:"";position:absolute;left:50%;bottom:-9px;margin-left:-3px;width:6px;height:9px;border-radius:50% 50% 45% 45%;background:var(--c);box-shadow:0 0 7px 1px var(--c);animation:pbFestBlink 1.3s ease-in-out infinite alternate;animation-delay:var(--d)}'
        . '.pb-santa{position:absolute;z-index:3;pointer-events:none;will-change:transform;animation:pbSantaIn 1.2s ease-out both}'
        . '.pb-santa-m{animation:pbSantaMove var(--t) ease-in-out infinite}.pb-santa-f{animation:pbSantaFace var(--t) steps(1) infinite}.pb-santa-b{animation:pbSantaBob 1.1s ease-in-out infinite alternate}'
        . '.pb-santa img{display:block;height:100%;width:auto;filter:drop-shadow(0 3px 4px rgba(0,0,0,.18))}.pb-santa-e{line-height:1;white-space:nowrap}.pb-santa-under{transition:opacity .35s}.pb-santa-hide .pb-santa-under{opacity:0}'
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
        . '@media(prefers-reduced-motion:reduce){.pb-fest-fall{display:none}.pb-fest,.pb-fest-e,.pb-fest-line,.pb-santa,.pb-santa-b{animation:none!important}.pb-ladi span:after{animation:pbFestBlink 1.3s ease-in-out infinite alternate!important;animation-delay:var(--d)!important}.pb-santa-m{animation:pbSantaMove var(--t) ease-in-out infinite!important}.pb-santa-f{animation:pbSantaFace var(--t) steps(1) infinite!important}}'
        . '.pb-hat-host{position:relative!important}.pb-hat{position:absolute;z-index:6;pointer-events:none;transform:rotate(-16deg);transform-origin:50% 100%;filter:drop-shadow(0 2px 2px rgba(0,0,0,.2))}.pb-hat svg{display:block;width:100%;height:auto}'
        . '.pb-fest-cd{display:block;font-weight:700;margin-top:2px}.pb-fest-cd b{font-variant-numeric:tabular-nums}'
        . '.pb-pulse{animation:pbPulseBtn 1.6s ease-in-out infinite}@keyframes pbPulseBtn{0%,100%{box-shadow:0 0 0 0 rgba(255,255,255,.7)}50%{box-shadow:0 0 0 7px rgba(255,255,255,0)}}'
        . '.pb-fpop{position:fixed;top:0;left:0;right:0;bottom:0;z-index:2100;display:flex;align-items:center;justify-content:center;padding:16px;background:rgba(15,23,42,.55);backdrop-filter:blur(3px);animation:pbFadeIn .3s ease-out}'
        . '.pb-fpop[hidden]{display:none}.pb-fpop-c{position:relative;width:100%;max-width:440px;background:#fff;border-radius:22px;overflow:hidden;text-align:center;box-shadow:0 30px 80px rgba(0,0,0,.35);animation:pbPopIn .45s cubic-bezier(.2,1.4,.4,1);font:15px/1.5 system-ui,-apple-system,Segoe UI,Roboto,Arial,sans-serif;color:#1f2937}'
        . '.pb-fpop-top{background:linear-gradient(135deg,var(--f1),var(--f2));color:#fff;padding:22px 20px 18px;position:relative}.pb-fpop-top img{height:120px;width:auto;max-width:100%;display:block;margin:-6px auto 6px;filter:drop-shadow(0 6px 10px rgba(0,0,0,.25));animation:pbSantaBob 1.2s ease-in-out infinite alternate}'
        . '.pb-fpop-e{font-size:58px;line-height:1;margin-bottom:6px;animation:pbFestPulse 1.8s ease-in-out infinite}.pb-fpop h3{margin:0;font-size:27px;font-weight:800;color:#fff;letter-spacing:-.3px}.pb-fpop-top p{margin:6px 0 0;opacity:.95;font-size:14.5px}'
        . '.pb-fpop-body{padding:18px 22px 22px}.pb-fpop-big{font-size:46px;font-weight:900;line-height:1;background:linear-gradient(135deg,var(--f1),var(--f2));-webkit-background-clip:text;background-clip:text;color:transparent}'
        . '.pb-fpop-sub{font-weight:600;color:#374151;margin:4px 0 12px}.pb-cd-chips{display:flex;justify-content:center;gap:8px;margin:0 0 16px}.pb-cd-chips span{min-width:56px;padding:7px 4px;border-radius:12px;background:#f3f4f6;font-size:11px;color:#6b7280;text-transform:uppercase}'
        . '.pb-cd-chips b{display:block;font-size:21px;color:#111827;font-variant-numeric:tabular-nums}.pb-fpop-b{display:inline-flex;align-items:center;gap:8px;border:0;border-radius:30px;padding:13px 26px;font-weight:800;font-size:16px;color:#fff!important;text-decoration:none!important;'
        . 'background:linear-gradient(135deg,var(--f1),var(--f2));box-shadow:0 10px 24px rgba(0,0,0,.2);cursor:pointer;animation:pbPulseCta 1.6s ease-in-out infinite}.pb-fpop-l{display:block;margin:10px auto 0;background:none;border:0;color:#6b7280;font-size:13px;cursor:pointer}'
        . '.pb-fpop-x{position:absolute;top:10px;right:10px;width:32px;height:32px;border-radius:50%;border:0;background:rgba(255,255,255,.25);color:#fff;font-size:20px;line-height:32px;padding:0;cursor:pointer;z-index:2}'
        . '.pb-fpop-conf{position:absolute;top:0;left:0;right:0;bottom:0;pointer-events:none;overflow:hidden}.pb-fpop-conf i{position:absolute;top:-12px;width:8px;height:12px;border-radius:2px;animation:pbConf 2.6s ease-in forwards}'
        . '@keyframes pbConf{to{transform:translateY(560px) rotate(540deg);opacity:.2}}@keyframes pbPulseCta{0%,100%{transform:scale(1)}50%{transform:scale(1.05)}}@keyframes pbFadeIn{from{opacity:0}}@keyframes pbPopIn{from{transform:scale(.7);opacity:0}}'
        . '@media(prefers-reduced-motion:reduce){.pb-fpop,.pb-fpop-c,.pb-fpop-b,.pb-fpop-e,.pb-fpop-top img,.pb-pulse{animation:none!important}.pb-fpop-conf{display:none}}'
        . '.pb-orn{position:absolute;top:0;left:0;right:0;bottom:0;pointer-events:none;z-index:0}.pb-orn-i{position:absolute;width:2px;background:linear-gradient(rgba(107,114,128,.55),rgba(107,114,128,.25));transform-origin:top center;animation:pbSwing 3.4s ease-in-out infinite alternate}'
        . '.pb-orn-i i{position:absolute;left:50%;top:100%;width:var(--s);height:var(--s);margin-left:calc(var(--s) / -2);border-radius:50%;background:radial-gradient(circle at 35% 30%,#fff 0,var(--c) 32%,var(--c) 60%,rgba(0,0,0,.35) 100%);box-shadow:0 5px 12px rgba(0,0,0,.16)}'
        . '.pb-orn-i i:before{content:"";position:absolute;left:50%;top:-4px;width:8px;height:6px;margin-left:-4px;background:#d4a017;border-radius:2px}.pb-orn-i b{position:absolute;left:50%;top:100%;transform:translateX(-50%);font-size:var(--s);line-height:1;font-weight:400}'
        . '@keyframes pbSwing{from{transform:rotate(5deg)}to{transform:rotate(-5deg)}}'
        . '.pb-fpop-top img.pb-fpop-ban{width:calc(100% + 40px);max-width:none;height:auto;aspect-ratio:5/2;object-fit:cover;margin:-22px -20px 12px;filter:none;animation:none}'
        . '.pb-fband.has-gar{margin-top:64px;padding-top:76px}.pb-fband-gar{position:absolute;left:50%;top:-58px;width:min(520px,94%);transform:translateX(-50%);pointer-events:none;filter:drop-shadow(0 6px 8px rgba(0,0,0,.2))}'
        . '.pb-fband-st{position:absolute;bottom:0;height:118px;width:auto;pointer-events:none;filter:drop-shadow(0 4px 6px rgba(0,0,0,.25))}.pb-orn img{position:absolute;bottom:6px;height:auto;filter:drop-shadow(0 6px 8px rgba(0,0,0,.18))}'
        . '.pb-header.pb-has-ladi{border-top:9px solid transparent}.pb-has-ladi .pb-ladi{top:-9px}.pb-gift-bit{position:absolute;left:50%;top:50%;width:7px;height:7px;margin:-3px;border-radius:2px;pointer-events:none;animation:pbGiftBit .75s ease-out forwards}@keyframes pbGiftBit{0%{transform:translate(0,0) scale(1.2);opacity:1}100%{transform:translate(var(--dx),var(--dy)) rotate(260deg) scale(.4);opacity:0}}.pb-gift-boom .pb-gift{animation:pbGiftBoom .5s ease-out}@keyframes pbGiftBoom{0%{transform:scale(1)}35%{transform:scale(1.5) rotate(-12deg)}60%{transform:scale(.85)}100%{transform:scale(1)}}.pb-gift-boom .pb-gift-pop{animation:pbPopIn .35s .25s cubic-bezier(.2,1.4,.4,1) both}@media(max-width:575px){.site-header.pb-header.pb-has-ladi{padding-top:4px!important;padding-bottom:6px!important}.pb-gift-w:not(.pb-gift-fl){margin-right:0}.pb-gift-w:not(.pb-gift-fl) .pb-gift{width:32px;height:32px;line-height:32px;font-size:18px}}.pb-gift-w{position:relative;display:inline-flex;align-items:center;margin-right:6px;z-index:5}.pb-gift{width:40px;height:40px;border-radius:50%;border:0;padding:0;font-size:22px;line-height:40px;cursor:pointer;'
        . 'background:radial-gradient(circle,rgba(250,204,21,.35),rgba(250,204,21,0) 70%);animation:pbGiftGlow 1.8s ease-in-out infinite,pbGiftWiggle 3.2s ease-in-out infinite}'
        . '.pb-gift:focus-visible{outline:2px solid var(--f1);outline-offset:2px}@keyframes pbGiftGlow{0%,100%{box-shadow:0 0 0 0 rgba(250,204,21,.55),0 0 8px 2px rgba(250,204,21,.45)}50%{box-shadow:0 0 0 8px rgba(250,204,21,0),0 0 18px 6px rgba(250,204,21,.7)}}'
        . '@keyframes pbGiftWiggle{0%,80%,100%{transform:rotate(0) scale(1)}84%{transform:rotate(-14deg) scale(1.12)}88%{transform:rotate(12deg) scale(1.12)}92%{transform:rotate(-8deg)}96%{transform:rotate(5deg)}}'
        . '.pb-gift-pop{position:absolute;top:calc(100% + 10px);right:-8px;width:290px;max-width:calc(100vw - 24px);background:#fff;color:#1f2937;border-radius:16px;padding:14px 16px 14px;box-shadow:0 18px 44px rgba(0,0,0,.22);text-align:left;font:14px/1.5 system-ui,-apple-system,Segoe UI,Roboto,Arial,sans-serif;border-top:4px solid var(--f1);animation:pbPopIn .3s cubic-bezier(.2,1.4,.4,1)}'
        . '.pb-gift-pop:before{content:"";position:absolute;top:-10px;right:22px;border:6px solid transparent;border-bottom-color:var(--f1)}.pb-gift-pop b{display:block;font-size:15px;margin:0 22px 4px 0;color:#111827}.pb-gift-m{display:block;color:#374151}'
        . '.pb-gift-o{display:block;margin-top:8px;font-weight:700;color:var(--f1)}.pb-gift-b{display:inline-block;margin-top:8px;padding:6px 14px;border-radius:999px;color:#fff!important;font-weight:700;font-size:13px;text-decoration:none!important;background:linear-gradient(135deg,var(--f1),var(--f2))}'
        . '.pb-gift-w.pb-gift-fl{position:fixed;right:22px;bottom:calc(150px + env(safe-area-inset-bottom));margin:0;z-index:1040}.pb-gift-fl .pb-gift{width:46px;height:46px;line-height:46px;font-size:24px;background:#fff radial-gradient(circle,rgba(250,204,21,.35),rgba(250,204,21,0) 70%)}.pb-gift-fl .pb-gift-pop{top:auto;bottom:calc(100% + 10px);right:0}.pb-gift-fl .pb-gift-pop:before{display:none}.pb-gift-x{position:absolute;top:6px;right:8px;border:0;background:none;font-size:20px;line-height:1;color:#9ca3af;cursor:pointer;padding:2px}'
        . '.pb-fest-fall.pb-bar-snow{position:absolute;z-index:-1}.pb-bar-snow i{top:-14px;animation-name:pbBarSnow}@keyframes pbBarSnow{from{transform:translate(0,0) rotate(0)}to{transform:translate(12px,var(--bh)) rotate(160deg)}}'
        . '@media(prefers-reduced-motion:reduce){.pb-gift{animation:pbGiftGlow 1.8s ease-in-out infinite!important}}'
        . '.pb-celeb-w{position:relative;z-index:2;margin:0 0 18px}.pb-celeb{display:inline-flex;align-items:center;flex-wrap:wrap;gap:6px 10px;padding:7px 8px 7px 12px;border-radius:999px;background:#fff;border:2px solid transparent;background-image:linear-gradient(#fff,#fff),linear-gradient(90deg,var(--f1),var(--f2),#facc15);background-origin:border-box;background-clip:padding-box,border-box;box-shadow:0 8px 24px rgba(15,27,61,.1);font-size:14px;color:#111827;line-height:1.3}'
        . '.pb-celeb-e{font-size:20px;line-height:1;animation:pbSantaBob 1.1s ease-in-out infinite alternate}.pb-celeb-o{color:var(--f1);font-weight:800}.pb-celeb-cd{font-size:12.5px;color:#6b7280;font-variant-numeric:tabular-nums}.pb-celeb-cd b{color:#b91c1c}'
        . '.pb-celeb a{background:linear-gradient(135deg,var(--f1),var(--f2));color:#fff!important;font-weight:700;font-size:13px;padding:6px 14px;border-radius:999px;text-decoration:none!important;white-space:nowrap}'
        . '@media(max-width:575px){.pb-celeb{border-radius:16px;font-size:13px;padding:8px 10px}.pb-celeb-cd{width:100%}}'
        . '.pb-eb-e{display:inline-block;margin-right:7px;letter-spacing:0;animation:pbSantaBob 1.1s ease-in-out infinite alternate}'
        . '.pb-fest-on .pb-card{background-image:linear-gradient(90deg,var(--f1),var(--f2));background-size:100% 3px;background-repeat:no-repeat;background-position:top}'
        . '.pb-fband{position:relative;background:linear-gradient(135deg,var(--f1),var(--f2));color:#fff;padding:24px 0}.pb-fband:before{content:"";position:absolute;top:0;left:0;right:0;bottom:0;background:radial-gradient(circle at 12% 30%,rgba(255,255,255,.18) 0 2px,transparent 3px),radial-gradient(circle at 70% 70%,rgba(255,255,255,.14) 0 2px,transparent 3px);background-size:90px 70px;pointer-events:none}'
        . '.pb-fband-in{position:relative;display:flex;align-items:center;justify-content:center;gap:14px 20px;flex-wrap:wrap}.pb-fband-e{font-size:42px;line-height:1}.pb-fband-t b{display:block;font-size:20px;font-weight:800}.pb-fband-t span{font-size:14px;opacity:.95}'
        . '.pb-fband-cd{background:rgba(255,255,255,.2);border-radius:20px;padding:6px 13px;font-size:13px;font-weight:600;font-variant-numeric:tabular-nums;white-space:nowrap}'
        . '.pb-fband-b{display:inline-block;background:#fff;color:#111827!important;font-weight:800;border-radius:30px;padding:10px 22px;text-decoration:none!important;box-shadow:0 8px 20px rgba(0,0,0,.18);white-space:nowrap}'
        . '@media(max-width:767px){.pb-fband-in{flex-direction:column;text-align:center;gap:10px}.pb-fband-t b{font-size:18px}.pb-fband.has-gar{margin-top:44px;padding-top:54px}.pb-fband-gar{top:-40px}}'
        . '@media(prefers-reduced-motion:reduce){.pb-orn-i,.pb-eb-e,.pb-celeb-e{animation:none!important}}'
        . '@media print{.pb-fest,.pb-fest-line,.pb-fest-fall,.pb-ladi,.pb-santa,.pb-fpop,.pb-hat,.pb-orn,.pb-fband,.pb-eb-e,.pb-celeb-w,.pb-gift-w{display:none}}'
        . '</style>';
    $h .= '<div class="pb-fest-line" style="' . $vars . '"></div>';
    $h .= '<template id="pbLadiT">' . pb_festival_lights_html() . '</template>';
    $giftLink = $where === 'dash' ? main_url() . '/dashboard/billing' : main_url() . '/pricing';
    // The gift box is for the public website only.
    if ($where === 'site') $h .= '<template id="pbGiftT"><span class="pb-gift-w" style="' . $vars . '"><button type="button" class="pb-gift" aria-label="Open your festival gift" aria-expanded="false" title="A little gift for you">🎁</button>'
        . '<span class="pb-gift-pop" role="status" hidden><button type="button" class="pb-gift-x" aria-label="Close">&times;</button><b>' . e($f['greeting']) . '!</b><span class="pb-gift-m"></span>'
        . ($offer !== '' && !($where === 'dash' && $isAdmin) ? '<span class="pb-gift-o">🎁 Your gift: ' . (int) $f['pct'] . '% off every plan till ' . e(date('j M', strtotime($f['to']))) . '</span><a class="pb-gift-b" href="' . e($giftLink) . '" data-no-pjax>Grab it now</a>' : '')
        . '</span></span></template>';
    if ($where === 'site') {
        $h .= '<template id="pbCelebT"><div class="pb-celeb-w" id="pbCeleb"><div class="pb-celeb" style="' . $vars . '"><span class="pb-celeb-e" aria-hidden="true">' . $emoji . '</span>'
            . '<b>We are celebrating ' . e($f['name']) . '!</b>'
            . ($offer !== '' ? '<span class="pb-celeb-o">' . (int) $f['pct'] . '% off every plan</span><span class="pb-celeb-cd">ends in <b data-pb-end="' . $endMs . '"></b></span><a href="' . e(main_url() . '/pricing') . '">Grab offer →</a>' : '<span>Warm wishes from ' . e($site) . '</span>')
            . '</div></div></template>';
        $h .= '<template id="pbBandT"><div class="pb-fband" id="pbBand" style="' . $vars . '"><div class="container"><div class="pb-fband-in">'
            . '<span class="pb-fband-e" aria-hidden="true">' . $emoji . '</span>'
            . '<div class="pb-fband-t"><b>' . e($f['greeting']) . ' from all of us at ' . e($site) . '!</b>'
            . '<span>' . ($offer !== '' ? e($f['pct'] . '% off every plan, only till ' . date('j M', strtotime($f['to'])) . '. Thank you for being with us!') : 'Wishing you and your team joy, success and many good projects.') . '</span></div>'
            . ($offer !== '' ? '<span class="pb-fband-cd">⏳ Ends in <b data-pb-end="' . $endMs . '"></b></span><a class="pb-fband-b" href="' . e(main_url() . '/pricing') . '">🎁 Grab the offer</a>' : '')
            . '</div></div></div></template>';
    }
    if ($hat !== '') {
        $h .= '<template id="pbHatT"><span class="pb-hat" aria-hidden="true">' . $hat . '</span></template>';
    }
    if ($pop) {
        $ctaLink = $where === 'dash' ? main_url() . '/dashboard/billing' : main_url() . '/pricing';
        $h .= '<div class="pb-fpop" id="pbFPop" hidden role="dialog" aria-modal="true" aria-labelledby="pbFPopT" style="' . $vars . '"><div class="pb-fpop-c">'
            . '<button type="button" class="pb-fpop-x" aria-label="Close">&times;</button><div class="pb-fpop-conf"></div>'
            . '<div class="pb-fpop-top">' . ($ban !== '' ? '<img class="pb-fpop-ban" src="' . e($ban) . '" alt="">' : ($pic !== '' ? '<img src="' . e($pic) . '" alt="">' : '<div class="pb-fpop-e">' . $emoji . '</div>'))
            . '<h3 id="pbFPopT">' . e($f['greeting']) . '!' . ($f['preview'] ? ' <small style="font-size:12px;opacity:.8">(preview)</small>' : '') . '</h3>'
            . '<p>Thank you for being part of the ' . e($site) . ' family. We are so happy to celebrate with you!</p></div>'
            . '<div class="pb-fpop-body">';
        if ($offer !== '') {
            $h .= '<div class="pb-fpop-big">' . (int) $f['pct'] . '% OFF</div>'
                . '<div class="pb-fpop-sub">' . ($f['txt'] !== '' ? e($offer) : 'on every plan · only till ' . e(date('j M', strtotime($f['to'])))) . '</div>'
                . '<div style="font-size:13px;color:#b91c1c;font-weight:700;margin-bottom:8px">⏳ Hurry, the offer ends in</div>'
                . '<div class="pb-cd-chips" data-pb-chips="' . $endMs . '"></div>'
                . '<a class="pb-fpop-b" href="' . e($ctaLink) . '" data-no-pjax>🎁 Grab the offer now</a>'
                . '<button type="button" class="pb-fpop-l">Maybe later</button>';
        } else {
            $h .= '<div class="pb-fpop-sub" style="margin-top:4px">Wishing you and your team joy, success and many good projects.</div>'
                . '<button type="button" class="pb-fpop-b pb-fpop-ok">Thank you! 🙏</button>';
        }
        $h .= '</div></div></div>';
    }
    $h .= '<div class="pb-fest' . ($where === 'dash' ? ' pb-fest-dash' : '') . '" id="pbFest" role="note" hidden style="' . $vars . '">'
        . '<span class="pb-fest-e" aria-hidden="true">' . $emoji . '</span>'
        . '<div class="pb-fest-t"><b>' . e($f['greeting']) . ($f['preview'] ? ' (preview)' : '') . '</b>'
        . ($offer !== '' ? '<span class="pb-fl">' . e($offer) . '</span><span class="pb-fs">' . e($f['pct'] . '% off all plans till ' . date('j M', strtotime($f['to']))) . '</span><span class="pb-fest-cd">⏳ Ends in <b data-pb-end="' . $endMs . '"></b></span>' : '<span>Warm wishes from ' . e((string) setting('site_name')) . '</span>') . '</div>'
        . ($btn !== '' ? '<a class="pb-fest-b' . ($offer !== '' && !($where === 'dash' && $isAdmin) ? ' pb-pulse' : '') . '" href="' . e($link) . '" data-no-pjax>' . e($btn) . '</a>' : '')
        . '<button type="button" class="pb-fest-x" aria-label="Close">&times;</button></div>';
    // Lights hang along the top bar; the picture (or the day's emoji) moves to and fro in the widest empty
    // part of the top bar, never over its text; it is left out when there is no room (phones).
    $h .= '<script>(function(){var k=' . json_encode('pbFest:' . $key) . ',el=document.getElementById("pbFest"),dash=' . ($where === 'dash' ? 'true' : 'false') . ';if(!el){return;}'
        . 'var bar=document.getElementById(dash?"page-topbar":"header"),lt=document.getElementById("pbLadiT");'
        . 'if(bar&&lt&&!document.getElementById("pbLadi")){bar.appendChild(lt.content.firstElementChild.cloneNode(true));if(!dash){bar.classList.add("pb-has-ladi");}}'
        . 'var pic=' . json_encode($pic) . ',ride=' . json_encode($ride, JSON_UNESCAPED_UNICODE) . ',sa=null;'
        . 'function place(){if(!bar||(!pic&&!ride)){return;}var br=bar.getBoundingClientRect();if(br.width<1){return;}if(sa&&!dash&&sa.__w===Math.round(br.width)){sa.style.top=(bar.clientHeight+2)+"px";return;}if(sa){sa.remove();sa=null;}'
        . 'var ph=window.innerWidth<576,H=Math.min(br.height-(ph?20:26),pic?(ph?34:64):(ph?24:34)),W=pic?H*1.5:H*ride.length*0.55,iv=[];'
        . 'bar.querySelectorAll("a,button,img,svg,input,span,h1,h2,h3,p,li,i,label").forEach(function(e){if(e.closest(".pb-ladi,.pb-santa,.pb-fest-fall,.pb-hat,.pb-gift-pop")){return;}var r=e.getBoundingClientRect();'
        . 'if(r.width<2||r.height<2||r.bottom<br.top+19||r.top>br.bottom-4||r.width>br.width*0.6){return;}var cs=getComputedStyle(e);if(cs.visibility==="hidden"||cs.display==="none"){return;}iv.push([r.left-(ph?5:14),r.right+(ph?5:14)]);});'
        . 'iv.sort(function(a,b){return a[0]-b[0];});var x=br.left+8,b0=0,b1=0;iv.forEach(function(v){if(v[0]-x>b1-b0){b0=x;b1=v[0];}x=Math.max(x,v[1]);});if(br.right-8-x>b1-b0){b0=x;b1=br.right-8;}'
        . 'if(!dash){H=ph?30:36;W=pic?H*1.5:H*ride.length*0.55;b0=br.left+(ph?6:16);b1=br.right-(ph?6:16);}if(ph&&b1-b0<W+4){var k2=(b1-b0-4)/W;if(H*k2>=16){H*=k2;W*=k2;}}if(b1-b0<W+(ph?4:10)){return;}var dx=Math.max(0,b1-b0-W);sa=document.createElement("div");sa.className="pb-santa";sa.__w=Math.round(br.width);if(window.__pbSantaOnce){sa.style.animation="none";}window.__pbSantaOnce=1;sa.setAttribute("aria-hidden","true");'
        . 'sa.style.left=(b0-br.left)+"px";sa.style.top=(dash?(18+(br.height-18-H)/2):(bar.clientHeight+2))+"px";if(!dash){sa.className+=" pb-santa-under";}sa.style.height=H+"px";'
        . 'var m=document.createElement("div"),fl=document.createElement("div"),bo=document.createElement("div");m.className="pb-santa-m";fl.className=pic?"pb-santa-f":"";bo.className="pb-santa-b";'
        . 'm.style.setProperty("--dx",dx+"px");m.style.setProperty("--t",Math.max(8,dx/(dash?28:(ph?25:24)))+"s");fl.style.setProperty("--t",Math.max(8,dx/(dash?28:(ph?25:24)))+"s");m.style.height=fl.style.height=bo.style.height="100%";'
        . 'if(pic){var im=new Image();im.src=pic;im.alt="";bo.appendChild(im);}else{bo.className+=" pb-santa-e";bo.style.fontSize=Math.round(H*0.8)+"px";bo.textContent=ride;}'
        . 'fl.appendChild(bo);m.appendChild(fl);sa.appendChild(m);bar.appendChild(sa);}'
        . 'var rt=null;function later(){clearTimeout(rt);rt=setTimeout(place,250);}setTimeout(place,300);window.addEventListener("load",later);window.addEventListener("resize",later);var bh0=bar?bar.offsetHeight:0;if(window.ResizeObserver&&bar&&!dash){new ResizeObserver(function(){if(sa){sa.style.top=(bar.clientHeight+2)+"px";}}).observe(bar,{box:"border-box"});}window.addEventListener("scroll",function(){if(bar&&bar.offsetHeight!==bh0){bh0=bar.offsetHeight;later();}},{passive:true});'
        . 'var st;try{st=window.localStorage;}catch(e){}'
        . 'if(!st||!st.getItem(k)){el.hidden=false;}'
        . 'var ht=document.getElementById("pbHatT");if(ht){document.querySelectorAll(dash?".navbar-brand-box .logo-lg,.navbar-brand-box .logo-sm,.pb-m-logo":"#header .logo a").forEach(function(h){if(h.querySelector(".pb-hat")){return;}'
        . 'var im=h.querySelector("img");if(!im){return;}h.classList.add("pb-hat-host");if(getComputedStyle(h).display==="inline"){h.style.display="inline-block";}var c=ht.content.firstElementChild.cloneNode(true);h.appendChild(c);'
        . 'var cone=!!c.querySelector(".pb-cone");if(cone){c.style.transform="rotate(-12deg)";}var fit=function(){var ih=im.offsetHeight;if(!ih){return;}var w=Math.max(22,Math.min(40,ih*0.72));c.style.width=w+"px";if(cone){w=Math.max(13,Math.min(26,ih*(dash?0.5:0.44)));c.style.width=w+"px";c.style.left=(im.offsetLeft+ih*0.02)+"px";c.style.top=(im.offsetTop+ih*0.41-w*1.2)+"px";return;}if(!dash){w=Math.max(20,Math.min(34,ih*0.66));c.style.width=w+"px";c.style.left=(im.offsetLeft-w*0.12)+"px";c.style.top=(im.offsetTop+ih*0.43-w*0.74)+"px";return;}c.style.left=(im.offsetLeft-w*0.28)+"px";var room=im.getBoundingClientRect().top-8;c.style.top=(im.offsetTop-Math.min(w*0.58,Math.max(0,room)))+"px";};fit();im.addEventListener("load",fit);window.addEventListener("load",fit);window.addEventListener("resize",fit);var ih0=im.offsetHeight;window.addEventListener("scroll",function(){if(im.offsetHeight!==ih0){ih0=im.offsetHeight;fit();}},{passive:true});if(window.ResizeObserver){new ResizeObserver(fit).observe(im);}});}'
        . 'function two(n){return (n<10?"0":"")+n;}function cd(){var now=Date.now();'
        . 'document.querySelectorAll("[data-pb-end]").forEach(function(b){var l=Math.max(0,+b.getAttribute("data-pb-end")-now),d=Math.floor(l/864e5),hh=Math.floor(l/36e5)%24,mm=Math.floor(l/6e4)%60,ss=Math.floor(l/1e3)%60;b.textContent=l<=0?"today":(d?d+"d ":"")+two(hh)+"h "+two(mm)+"m "+two(ss)+"s";});'
        . 'document.querySelectorAll("[data-pb-chips]").forEach(function(b){var l=Math.max(0,+b.getAttribute("data-pb-chips")-now),v=[Math.floor(l/864e5),Math.floor(l/36e5)%24,Math.floor(l/6e4)%60,Math.floor(l/1e3)%60],n=["days","hours","mins","secs"],o="";v.forEach(function(x,i){o+="<span><b>"+two(x)+"</b>"+n[i]+"</span>";});b.innerHTML=o;});}'
        . 'cd();setInterval(cd,1000);'
        . 'var pp=document.getElementById("pbFPop"),pk="pbFPop:"+k;if(pp&&(' . ($f['preview'] ? 'true' : 'false') . '||!st||!st.getItem(pk))){setTimeout(function(){var ae=document.activeElement;if(ae&&/^(INPUT|TEXTAREA|SELECT)$/.test(ae.tagName)){return;}pp.hidden=false;try{st.setItem(pk,"1");}catch(e){}'
        . 'if(!(window.matchMedia&&matchMedia("(prefers-reduced-motion: reduce)").matches)){var cf=pp.querySelector(".pb-fpop-conf"),cc=["#facc15","#ef4444","#22c55e","#3b82f6","#ec4899",' . json_encode($c1) . ',' . json_encode($c2) . '];for(var i=0;i<36;i++){var q=document.createElement("i");q.style.left=(Math.random()*100)+"%";q.style.background=cc[i%cc.length];q.style.animationDelay=(Math.random()*.9)+"s";cf.appendChild(q);}}'
        . 'var b=pp.querySelector(".pb-fpop-b");if(b){b.focus();}},' . ($f['preview'] ? 600 : 1800) . ');'
        . 'var shut=function(){pp.hidden=true;};pp.querySelectorAll(".pb-fpop-x,.pb-fpop-l,.pb-fpop-ok").forEach(function(x){x.addEventListener("click",shut);});pp.addEventListener("click",function(e){if(e.target===pp){shut();}});document.addEventListener("keydown",function(e){if(e.key==="Escape"){shut();}});}'
        . 'var box=null;el.querySelector(".pb-fest-x").addEventListener("click",function(){el.remove();if(box){box.remove();}try{st.setItem(k,"1");}catch(e){}});'
        . 'if(!dash){var cs0=[' . json_encode($c1) . ',' . json_encode($c2) . ',"#facc15"].concat(' . json_encode(array_values($colors)) . '),em=' . json_encode($emoji, JSON_UNESCAPED_UNICODE) . ';document.body.classList.add("pb-fest-on");document.body.style.setProperty("--f1",cs0[0]);document.body.style.setProperty("--f2",cs0[1]);'
        . 'document.querySelectorAll(".pb-eyebrow").forEach(function(e){if(e.querySelector(".pb-eb-e")){return;}var x=document.createElement("span");x.className="pb-eb-e";x.setAttribute("aria-hidden","true");x.textContent=em;e.insertBefore(x,e.firstChild);});'
        . 'var cl=document.getElementById("pbCelebT"),hc=document.querySelector(".pb-hero-site .container");if(cl&&hc&&!document.getElementById("pbCeleb")){hc.insertBefore(cl.content.firstElementChild.cloneNode(true),hc.firstChild);}'
        . 'var ft=document.getElementById("footer"),bt=document.getElementById("pbBandT");if(ft&&bt&&!document.getElementById("pbBand")){ft.parentNode.insertBefore(bt.content.firstElementChild.cloneNode(true),ft);}'
        . 'var art=' . json_encode($art) . ',bd=document.getElementById("pbBand");function artImg(u,c){var m=new Image();m.src=u;m.alt="";m.className=c;m.setAttribute("aria-hidden","true");return m;}'
        . 'if(bd&&art.garland&&!bd.querySelector(".pb-fband-gar")){bd.classList.add("has-gar");bd.appendChild(artImg(art.garland,"pb-fband-gar"));}'
        . 'function bst(){if(!bd){return;}bd.querySelectorAll(".pb-fband-st").forEach(function(x){x.remove();});var inr=bd.querySelector(".pb-fband-in"),r=inr.getBoundingClientRect(),br=bd.getBoundingClientRect(),kids=inr.children,lo=r.right,hi=r.left;'
        . 'for(var q=0;q<kids.length;q++){var kr=kids[q].getBoundingClientRect();lo=Math.min(lo,kr.left);hi=Math.max(hi,kr.right);}'
        . '[["snowman","left",lo-br.left],["reindeer","right",br.right-hi]].forEach(function(s){if(art[s[0]]&&s[2]>=140){var m=artImg(art[s[0]],"pb-fband-st");m.style[s[1]]=Math.max(8,(s[2]-120)/2)+"px";bd.appendChild(m);}});}'
        . 'setTimeout(bst,250);window.addEventListener("load",bst);'
        . 'var hero=document.querySelector(".pb-hero-site"),xmas=' . ($snow ? 'true' : 'false') . ';function orn(){if(!hero){return;}var o=hero.querySelector(".pb-orn");if(o){o.remove();}var hr=hero.getBoundingClientRect(),cn=hero.querySelector(".container");if(!cn||hr.width<1){return;}'
        . 'var cr=cn.getBoundingClientRect(),hb=document.getElementById("header"),y0=hb?Math.max(0,hb.getBoundingClientRect().bottom-hr.top):0,tt=hr.bottom;cn.querySelectorAll("h1,h2,p,a,.pb-eyebrow,span,img").forEach(function(e){var r=e.getBoundingClientRect();if(r.height>1&&r.top<tt){tt=r.top;}});'
        . 'var g=cr.left-hr.left+4,side=g>=60,maxL=side?190:(tt-hr.top)-y0-26;if(maxL<26){return;}o=document.createElement("div");o.className="pb-orn";o.setAttribute("aria-hidden","true");'
        . 'var pos=side?[[.22,.55],[.55,1],[.85,.7]]:[[0,.6],[1,1]],n=0;[0,1].forEach(function(r){pos.forEach(function(p){var w=side?g-26:44,x=8+p[0]*w,L=Math.max(18,maxL*p[1]),sz=side?(14+((n*7)%10)):12,q=document.createElement("span");q.className="pb-orn-i";'
        . 'q.style.top=y0+"px";q.style.height=L+"px";q.style[r?"right":"left"]=x+"px";q.style.setProperty("--s",sz+"px");q.style.setProperty("--c",cs0[n%cs0.length]);q.style.animationDelay=(-n*0.7)+"s";'
        . 'var d=document.createElement(xmas&&n%3===1?"b":"i");if(d.tagName==="B"){d.textContent="⭐";}q.appendChild(d);o.appendChild(q);n++;});});if(side&&g>=110){[["tree","left",170],["reindeer","right",120]].forEach(function(s){if(!art[s[0]]){return;}var m=artImg(art[s[0]],"");m.style[s[1]]="8px";m.style.maxWidth=(g-20)+"px";m.style.maxHeight=s[2]+"px";m.style.width="auto";o.appendChild(m);});}hero.insertBefore(o,hero.firstChild);}'
        . 'setTimeout(orn,200);var ot=null;window.addEventListener("load",function(){setTimeout(orn,50);});window.addEventListener("resize",function(){clearTimeout(ot);ot=setTimeout(function(){orn();bst();},250);});}'
        . 'var gt=document.getElementById("pbGiftT"),gh=dash?(document.querySelector("#page-topbar .topbar-user")||{}).parentElement:document.querySelector("#header .header-right .buttons");'
        . 'if(gt&&(gh||!dash)&&!document.querySelector(".pb-gift-w")){var gw=gt.content.firstElementChild.cloneNode(true),gfl=!dash&&!gh;if(gfl){gw.classList.add("pb-gift-fl");document.body.appendChild(gw);}else{gh.insertBefore(gw,gh.firstChild);}var gb=gw.querySelector(".pb-gift"),gp=gw.querySelector(".pb-gift-pop"),gm=gw.querySelector(".pb-gift-m"),ms=' . json_encode(pb_festival_gift_msgs($f['slug']), JSON_UNESCAPED_UNICODE) . ',gk="pbGiftN:"+k;'
        . 'var gshut=function(){gp.hidden=true;gb.setAttribute("aria-expanded","false");};var boom=function(){if(window.matchMedia&&matchMedia("(prefers-reduced-motion: reduce)").matches){return;}gw.classList.remove("pb-gift-boom");void gw.offsetWidth;gw.classList.add("pb-gift-boom");gb.textContent="🎉";var cc=["#facc15","#ef4444","#22c55e","#3b82f6","#ec4899","#f97316"];for(var i=0;i<18;i++){var q=document.createElement("i"),a=i/18*Math.PI*2,d=38+Math.random()*34;q.className="pb-gift-bit";q.style.background=cc[i%cc.length];q.style.setProperty("--dx",Math.cos(a)*d+"px");q.style.setProperty("--dy",Math.sin(a)*d+"px");gw.appendChild(q);setTimeout(q.remove.bind(q),800);}setTimeout(function(){gb.textContent="🎁";gw.classList.remove("pb-gift-boom");},1400);};'
        . 'gb.addEventListener("click",function(ev){ev.stopPropagation();if(!gp.hidden){gshut();return;}var n=-1;try{n=parseInt(st.getItem(gk),10);}catch(e){}n=isNaN(n)||n<0?Math.floor(Math.random()*ms.length):(n+1)%ms.length;try{st.setItem(gk,String(n));}catch(e){}'
        . 'gm.textContent=ms[n];boom();gp.style.right="";gp.hidden=false;gb.setAttribute("aria-expanded","true");if(gfl){return;}var w=gp.offsetWidth,wr=gw.getBoundingClientRect(),vw=document.documentElement.clientWidth,R=-8;if(wr.right-R>vw-8){R=wr.right-vw+8;}if(wr.right-R-w<8){R=wr.right-w-8;}gp.style.right=R+"px";});'
        . 'gw.querySelector(".pb-gift-x").addEventListener("click",function(ev){ev.stopPropagation();gshut();});gp.addEventListener("click",function(ev){ev.stopPropagation();});document.addEventListener("click",gshut);document.addEventListener("keydown",function(ev){if(ev.key==="Escape"){gshut();}});setTimeout(place,350);}'
        . 'if(window.matchMedia&&matchMedia("(prefers-reduced-motion: reduce)").matches){return;}'
        . 'if(!bar){return;}'
        . 'if(!dash&&st&&st.getItem(k)&&!' . ($snow ? 'true' : 'false') . '){return;}'
        . 'var it=' . json_encode(array_values($items), JSON_UNESCAPED_UNICODE) . ',co=' . json_encode(array_values($colors)) . ';box=document.createElement("div");box.className="pb-fest-fall pb-bar-snow";box.setAttribute("aria-hidden","true");box.style.setProperty("--bh",(bar.offsetHeight+22)+"px");'
        . 'var n0=window.innerWidth<768?10:(dash?16:22);for(var i=0;i<n0;i++){var n=document.createElement("i"),j=i%it.length;n.textContent=it[j];if(co[j]){n.style.color=co[j];}'
        . 'n.style.left=(Math.random()*100)+"%";n.style.fontSize=(it[j]==="•"?(8+Math.random()*6):(8+Math.random()*6))+"px";n.style.opacity=(.45+Math.random()*.35).toFixed(2);'
        . 'n.style.animationDuration=(4+Math.random()*4)+"s";n.style.animationDelay=(-Math.random()*8)+"s";box.appendChild(n);}'
        . 'bar.appendChild(box);window.addEventListener("resize",function(){if(box){box.style.setProperty("--bh",(bar.offsetHeight+22)+"px");}});})();</script>';
    if ($f['preview']) {
        // Same address without ?fest_preview= : leaving the preview.
        $uri = (string) ($_SERVER['REQUEST_URI'] ?? '/');
        $path = (string) strtok($uri, '?');
        $q = [];
        parse_str((string) parse_url($uri, PHP_URL_QUERY), $q);
        unset($q['fest_preview']);
        $exit = $path . ($q ? '?' . http_build_query($q) : '');
        $h .= '<style>.pb-pv-bar{position:fixed;left:50%;bottom:22px;transform:translateX(-50%);z-index:100000;display:flex;align-items:center;gap:10px;max-width:calc(100% - 20px);padding:8px 8px 8px 16px;border-radius:999px;background:#0f172a;color:#fff;font:600 14px/1.3 system-ui,-apple-system,Segoe UI,Roboto,sans-serif;box-shadow:0 10px 30px rgba(0,0,0,.35)}'
            . '.pb-pv-bar span{white-space:nowrap;overflow:hidden;text-overflow:ellipsis}.pb-pv-bar small{display:block;font-weight:400;opacity:.75;font-size:12px}'
            . '.pb-pv-bar a{flex:none;background:#fff;color:#0f172a!important;text-decoration:none!important;border-radius:999px;padding:8px 14px;font-weight:700;font-size:13px}.pb-pv-bar a:hover{background:#e2e8f0}'
            . '@media(max-width:991px){.pb-pv-bar{bottom:calc(86px + env(safe-area-inset-bottom,0px))}}@media print{.pb-pv-bar{display:none}}</style>'
            . '<div class="pb-pv-bar" role="status"><span>👀 Preview: ' . e($f['name']) . '<small>Only you see this</small></span>'
            . '<a href="' . e($exit) . '" data-no-pjax>✕ Exit preview</a></div>';
    }
    return $h;
}
