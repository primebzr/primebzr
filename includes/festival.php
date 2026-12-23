<?php
/*
 * Festival look and offers: around each festival (dates from Customer mails / Festivals page) the website
 * and the dashboard get a small greeting card, a thin festive line and a short burst of falling emoji.
 * An offer % set for the festival really lowers plan prices for those days (plan_price uses it).
 * Super Admin > Festivals & offers. Not used in sold copies.
 */

/** Look of each festival: [colour 1, colour 2, falling items, colours for the items or []]. */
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
        'diwali' => ['#f59e0b', '#b91c1c', ['🪔', '✨', '🎆'], []],
        'christmas' => ['#dc2626', '#16a34a', ['❄', '❄', '🎄', '⭐'], ['#93c5fd', '#bfdbfe', '', '']],
    ];
}

/** Days shown before / after each festival when nothing is saved. */
function pb_festival_default_days($slug)
{
    $d = ['diwali' => [4, 1], 'christmas' => [3, 1], 'new_year' => [1, 1], 'holi' => [2, 1], 'eid' => [1, 2]];
    return $d[$slug] ?? [1, 1];
}

/** Saved settings: ['on' => bool, 'f' => [slug => ['b' => days before, 'a' => days after, 'pct' => offer %, 'txt' => offer note]]]. */
function pb_festival_cfg()
{
    $c = json_decode((string) setting('festival_cfg'), true);
    $c = is_array($c) ? $c : [];
    $out = ['on' => !isset($c['on']) || !empty($c['on']), 'f' => []];
    foreach (array_keys(mail_festivals()) as $slug) {
        $s = isset($c['f'][$slug]) && is_array($c['f'][$slug]) ? $c['f'][$slug] : [];
        list($b, $a) = pb_festival_default_days($slug);
        $out['f'][$slug] = [
            'b' => max(0, min(15, (int) ($s['b'] ?? $b))),
            'a' => max(0, min(15, (int) ($s['a'] ?? $a))),
            'pct' => max(0, min(90, (int) ($s['pct'] ?? 0))),
            'txt' => mb_substr((string) ($s['txt'] ?? ''), 0, 80),
        ];
    }
    return $out;
}

/** The festival's show window around today: ['date' => Y-m-d, 'from' => Y-m-d, 'to' => Y-m-d] (this, last or next year). */
function pb_festival_window($slug, array $cfg = null)
{
    $cfg = $cfg ?: pb_festival_cfg();
    $f = mail_festivals()[$slug] ?? null;
    if (!$f) {
        return null;
    }
    $set = $cfg['f'][$slug];
    $y = (int) date('Y');
    $dates = $f[1] !== '' ? [($y - 1) . '-' . $f[1], $y . '-' . $f[1], ($y + 1) . '-' . $f[1]] : [(string) (mail_festival_saved()[$slug] ?? '')];
    $today = date('Y-m-d');
    $best = null;
    foreach ($dates as $d) {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $d)) {
            continue;
        }
        $t = strtotime($d . ' 12:00');
        $w = ['date' => $d, 'from' => date('Y-m-d', $t - $set['b'] * 86400), 'to' => date('Y-m-d', $t + $set['a'] * 86400)];
        if ($w['to'] >= $today && (!$best || $w['from'] < $best['from'])) {
            $best = $w; // the window that is running now or comes next
        }
    }
    return $best;
}

/**
 * The festival shown today, or null: ['slug', 'name', 'greeting', 'theme', 'pct', 'txt', 'to', 'preview'].
 * The Super Admin can see any festival with ?fest_preview=<slug> (look only, prices never change for a preview).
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
    $fests = mail_festivals();
    $themes = pb_festival_themes();
    $pick = '';
    $preview = false;
    $pv = (string) ($_GET['fest_preview'] ?? '');
    if ($allowPreview && $pv !== '' && isset($fests[$pv], $themes[$pv]) && function_exists('is_superadmin') && is_superadmin()) {
        $pick = $pv;
        $preview = true;
    } elseif ($cfg['on']) {
        $today = date('Y-m-d');
        $bestGap = PHP_INT_MAX;
        foreach (array_keys($fests) as $slug) {
            $w = pb_festival_window($slug, $cfg);
            if ($w && $w['from'] <= $today && $today <= $w['to'] && isset($themes[$slug])) {
                $gap = abs(strtotime($w['date']) - strtotime($today));
                if ($gap < $bestGap) {
                    $pick = $slug;
                    $bestGap = $gap;
                }
            }
        }
    }
    if ($pick === '') {
        return null;
    }
    $f = $fests[$pick];
    $w = pb_festival_window($pick, $cfg);
    $cache[$key] = [
        'slug' => $pick, 'name' => $f[0], 'greeting' => $f[3] ?? ('Happy ' . $f[0]),
        'theme' => $themes[$pick], 'pct' => $cfg['f'][$pick]['pct'], 'txt' => $cfg['f'][$pick]['txt'],
        'to' => $w ? $w['to'] : date('Y-m-d'), 'preview' => $preview,
    ];
    return $cache[$key];
}

/** Festival offer % running today (never from a preview), 0 when none. */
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

/** The festive card, line and falling emoji. $where: 'site' or 'dash'. */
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
        $offer = $f['txt'] !== '' ? $f['txt'] : $f['pct'] . '% off all plans till ' . date('j M', strtotime($f['to']));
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
    $h = '<style>'
        . '.pb-fest-line{position:fixed;top:0;left:0;right:0;height:3px;z-index:2000;pointer-events:none;background:linear-gradient(90deg,var(--f1),var(--f2),var(--f1))}'
        . '.pb-fest{position:fixed;left:20px;bottom:20px;z-index:1040;max-width:400px;display:flex;align-items:center;gap:10px;padding:10px 12px;border-radius:14px;color:#fff;'
        . 'background:linear-gradient(135deg,var(--f1),var(--f2));box-shadow:0 12px 32px rgba(0,0,0,.22);font:14px/1.35 system-ui,-apple-system,Segoe UI,Roboto,Arial,sans-serif;animation:pbFestIn .5s ease-out}'
        . '.pb-fest-e{font-size:28px;line-height:1}.pb-fest-t{flex:1;min-width:0}.pb-fest-t b{display:block;font-size:15px}.pb-fest-t span{opacity:.95;font-size:13px}'
        . '.pb-fest-b{flex:none;background:#fff;color:#111827!important;border-radius:20px;padding:6px 12px;font-weight:600;font-size:13px;text-decoration:none!important;white-space:nowrap}'
        . '.pb-fest-x{flex:none;background:rgba(255,255,255,.2);border:0;color:#fff;width:26px;height:26px;border-radius:50%;font-size:16px;line-height:26px;padding:0;cursor:pointer}'
        . '.pb-fest[hidden]{display:none}.pb-fest-fall{position:fixed;top:0;left:0;right:0;bottom:0;pointer-events:none;z-index:1039;overflow:hidden}.pb-fest-fall i{position:absolute;top:-40px;font-style:normal;animation:pbFestFall linear forwards}'
        . '@keyframes pbFestFall{to{transform:translateY(110vh) rotate(260deg);opacity:.2}}@keyframes pbFestIn{from{transform:translateY(20px);opacity:0}}'
        . '@media(min-width:992px){.pb-fest.pb-fest-dash{left:auto;right:20px}}@media(max-width:991.98px){.pb-fest{left:10px;right:10px;max-width:none;bottom:calc(76px + env(safe-area-inset-bottom))}}'
        . '@media(prefers-reduced-motion:reduce){.pb-fest-fall{display:none}.pb-fest{animation:none}}@media print{.pb-fest,.pb-fest-line,.pb-fest-fall{display:none}}'
        . '</style>';
    $h .= '<div class="pb-fest-line" style="--f1:' . e($c1) . ';--f2:' . e($c2) . '"></div>';
    $h .= '<div class="pb-fest' . ($where === 'dash' ? ' pb-fest-dash' : '') . '" id="pbFest" role="note" hidden style="--f1:' . e($c1) . ';--f2:' . e($c2) . '">'
        . '<span class="pb-fest-e" aria-hidden="true">' . $emoji . '</span>'
        . '<div class="pb-fest-t"><b>' . e($f['greeting']) . ($f['preview'] ? ' (preview)' : '') . '</b>'
        . ($offer !== '' ? '<span>' . e($offer) . '</span>' : '<span>Warm wishes from ' . e((string) setting('site_name')) . '</span>') . '</div>'
        . ($btn !== '' ? '<a class="pb-fest-b" href="' . e($link) . '" data-no-pjax>' . e($btn) . '</a>' : '')
        . '<button type="button" class="pb-fest-x" aria-label="Close">&times;</button></div>';
    $h .= '<script>(function(){var k=' . json_encode('pbFest:' . $key) . ',el=document.getElementById("pbFest");if(!el){return;}'
        . 'var st;try{st=window.localStorage;}catch(e){}'
        . 'if(!st||!st.getItem(k)){el.hidden=false;}'
        . 'el.querySelector(".pb-fest-x").addEventListener("click",function(){el.remove();try{st.setItem(k,"1");}catch(e){}});'
        . 'var s;try{s=window.sessionStorage;}catch(e){}if(s&&s.getItem(k)){return;}try{s.setItem(k,"1");}catch(e){}'
        . 'if(window.matchMedia&&matchMedia("(prefers-reduced-motion: reduce)").matches){return;}'
        . 'var it=' . json_encode(array_values($items), JSON_UNESCAPED_UNICODE) . ',co=' . json_encode(array_values($colors)) . ',box=document.createElement("div");box.className="pb-fest-fall";box.setAttribute("aria-hidden","true");'
        . 'for(var i=0;i<' . ($where === 'dash' ? 14 : 22) . ';i++){var n=document.createElement("i"),j=i%it.length;n.textContent=it[j];if(co[j]){n.style.color=co[j];}'
        . 'n.style.left=(Math.random()*100)+"vw";n.style.fontSize=(12+Math.random()*16)+"px";n.style.animationDuration=(5+Math.random()*4)+"s";n.style.animationDelay=(Math.random()*2.5)+"s";box.appendChild(n);}'
        . 'document.body.appendChild(box);setTimeout(function(){box.remove();},12000);})();</script>';
    return $h;
}
