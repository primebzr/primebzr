<?php
/**
 * Building blocks for the public marketing pages: page hero with breadcrumb,
 * real dashboard screenshots in device frames, FAQ accordion and the closing call to action.
 * Every page sets $page_jsonld before header.php; site_breadcrumb_ld() and site_faq_ld() build those parts.
 */
if (!defined('PB_CORE_LOADED')) {
    http_response_code(403);
    exit;
}

/** Absolute URL of a dashboard screenshot in assets/img/screens (cache-busted). */
function site_shot_url($name)
{
    $file = PB_ROOT . '/assets/img/screens/' . $name . '.webp';
    return main_url() . '/assets/img/screens/' . rawurlencode($name) . '.webp?v=' . (int) @filemtime($file);
}

/** True when a screenshot file exists (pages never show a broken image). */
function site_shot_exists($name)
{
    return is_file(PB_ROOT . '/assets/img/screens/' . $name . '.webp');
}

/**
 * A real dashboard screenshot: desktop in a browser frame and, optionally, the phone view on top of it.
 * $alt describes what the picture shows (used for SEO and screen readers).
 */
function site_shot($desktop, $mobile, $alt, $eager = false)
{
    $load = $eager ? 'eager" fetchpriority="high' : 'lazy';
    echo '<figure class="pb-shot' . ($mobile ? ' has-phone' : '') . '">';
    if ($desktop && site_shot_exists($desktop)) {
        echo '<div class="pb-browser"><div class="pb-browser-bar"><i></i><i></i><i></i><span>primebzr.com/dashboard</span></div>'
            . '<img src="' . e(site_shot_url($desktop)) . '" width="1440" height="900" loading="' . $load . '" decoding="async" alt="' . e($alt . ' – desktop view') . '"></div>';
    }
    if ($mobile && site_shot_exists($mobile)) {
        echo '<div class="pb-phone"><img src="' . e(site_shot_url($mobile)) . '" width="780" height="1688" loading="' . $load . '" decoding="async" alt="' . e($alt . ' – phone view') . '"></div>';
    }
    echo '</figure>';
}

/** Only the phone screenshot in a phone frame. */
function site_phone($mobile, $alt)
{
    if (!site_shot_exists($mobile)) {
        return;
    }
    echo '<figure class="pb-phone pb-phone-solo"><img src="' . e(site_shot_url($mobile)) . '" width="780" height="1688" loading="lazy" decoding="async" alt="' . e($alt . ' – phone view') . '"></figure>';
}

/** BreadcrumbList JSON-LD. $crumbs = [[label, url], ...] without Home. */
function site_breadcrumb_ld(array $crumbs)
{
    $items = [['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => main_url() . '/']];
    foreach ($crumbs as $i => $c) {
        $items[] = ['@type' => 'ListItem', 'position' => $i + 2, 'name' => $c[0], 'item' => $c[1]];
    }
    return ['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => $items];
}

/** FAQPage JSON-LD from [[question, answer], ...]. */
function site_faq_ld(array $faqs)
{
    return [
        '@context' => 'https://schema.org', '@type' => 'FAQPage',
        'mainEntity' => array_map(function ($f) {
            return ['@type' => 'Question', 'name' => $f[0], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f[1]]];
        }, $faqs),
    ];
}

/**
 * Page hero: breadcrumb, eyebrow, H1 (may contain <span class="pb-grad-text">), lead text and buttons.
 * $h1 is trusted HTML written in our own page files.
 */
function site_hero($eyebrow, $h1, $lead, array $crumbs = [], $buttons = true)
{
    echo '<section class="pb-hero-site pb-hero-inner"><span class="pb-blob b1"></span><span class="pb-blob b2"></span><div class="container position-relative">';
    if ($crumbs) {
        echo '<nav aria-label="Breadcrumb" class="pb-crumbs"><a href="' . e(main_url()) . '/">Home</a>';
        $last = count($crumbs) - 1;
        foreach ($crumbs as $i => $c) {
            echo '<i class="las la-angle-right"></i>' . ($i === $last ? '<span aria-current="page">' . e($c[0]) . '</span>' : '<a href="' . e($c[1]) . '">' . e($c[0]) . '</a>');
        }
        echo '</nav>';
    }
    if ($eyebrow !== '') {
        echo '<div class="pb-eyebrow mb-2">' . e($eyebrow) . '</div>';
    }
    echo '<h1 class="mb-3">' . $h1 . '</h1><p class="lead mb-4">' . e($lead) . '</p>';
    if ($buttons) {
        echo '<div class="d-flex flex-wrap gap-3"><a href="' . e(main_url()) . '/dashboard/register" class="button fullfield pb-btn-glow"><i class="las la-rocket"></i> <span>Start free</span></a>'
            . '<a href="' . e(main_url()) . '/pricing" class="button pb-btn-ghost"><span>See pricing</span></a></div>';
    }
    echo '</div></section>';
}

/** FAQ accordion (Bootstrap collapse). */
function site_faq(array $faqs, $id = 'pageFaq', $title = 'Questions, answered')
{
    if (!$faqs) {
        return;
    }
    echo '<section class="pb-section" id="faqs"><div class="container" style="max-width:900px"><div class="text-center mb-5"><div class="pb-eyebrow mb-2">FAQ</div><h2 class="pb-h2 mb-0">' . e($title) . '</h2></div>'
        . '<div class="accordion pb-faq" id="' . e($id) . '">';
    foreach ($faqs as $i => $f) {
        $hid = $id . 'h' . $i;
        $cid = $id . 'c' . $i;
        echo '<div class="accordion-item"><h3 class="accordion-header" id="' . $hid . '"><button class="accordion-button' . ($i ? ' collapsed' : '') . '" type="button" data-bs-toggle="collapse" data-bs-target="#' . $cid . '" aria-expanded="' . ($i ? 'false' : 'true') . '" aria-controls="' . $cid . '">' . e($f[0]) . '</button></h3>'
            . '<div id="' . $cid . '" class="accordion-collapse collapse' . ($i ? '' : ' show') . '" aria-labelledby="' . $hid . '" data-bs-parent="#' . e($id) . '"><div class="accordion-body text-muted">' . e($f[1]) . '</div></div></div>';
    }
    echo '</div></div></section>';
}

/** Closing call to action. */
function site_cta($title = 'Run your next survey project without spreadsheet chaos', $text = 'Create your free account in one minute. No card, no setup fee.')
{
    echo '<section class="pb-section pt-0"><div class="container"><div class="pb-cta text-center"><h2 class="mb-3">' . e($title) . '</h2><p class="mb-4">' . e($text) . '</p>'
        . '<div class="d-flex flex-wrap gap-3 justify-content-center"><a href="' . e(main_url()) . '/dashboard/register" class="button pb-btn-white">Start free now</a>'
        . '<a href="' . e(main_url()) . '/contact" class="button pb-btn-outline-white">Talk to us</a></div></div></div></section>';
}

/** Small cards linking to other pages ([[icon, title, text, url], ...]). */
function site_link_cards(array $cards, $cols = 'col-md-6 col-lg-3')
{
    echo '<div class="row g-3 g-md-4">';
    foreach ($cards as $c) {
        echo '<div class="' . $cols . '"><a class="pb-card pb-link-card" href="' . e($c[3]) . '"><div class="pb-icon"><i class="las ' . e($c[0]) . '"></i></div><h3>' . e($c[1]) . '</h3><p>' . e($c[2]) . '</p><span class="pb-more">Learn more <i class="las la-long-arrow-alt-right"></i></span></a></div>';
    }
    echo '</div>';
}
