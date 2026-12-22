<?php
/* Blog helpers for the public site: cover style per category, card markup, link resolving. */
if (!defined('PB_CORE_LOADED')) {
    http_response_code(403);
    exit;
}

/** [gradient from, gradient to, line-awesome icon] for a category. */
function blog_category_style($category)
{
    $map = [
        'Market Research Basics' => ['#0057fc', '#3b82f6', 'la-graduation-cap'],
        'Survey Operations'      => ['#7527eb', '#a855f7', 'la-cogs'],
        'Vendor Management'      => ['#0ea5e9', '#0057fc', 'la-handshake'],
        'Data Quality & Fraud'   => ['#ef4444', '#f97316', 'la-shield-alt'],
        'Panel & Sampling'       => ['#10b981', '#0d9488', 'la-users'],
        'Growth & Business'      => ['#f59e0b', '#ef4444', 'la-chart-line'],
        'PrimeBzr Guides'        => ['#0f1b3d', '#0057fc', 'la-rocket'],
        'Careers & Skills'       => ['#8b5cf6', '#ec4899', 'la-user-graduate'],
        'Survey Design'          => ['#14b8a6', '#6366f1', 'la-clipboard-list'],
    ];
    return $map[$category] ?? ['#0057fc', '#7527eb', 'la-lightbulb'];
}

function blog_url($slug)
{
    return main_url() . '/blog/' . rawurlencode($slug);
}

/** "Data Quality & Fraud" -> "data-quality-fraud" (used in /blog/category/<slug>). */
function blog_cat_slug($category)
{
    return trim(preg_replace('/[^a-z0-9]+/', '-', strtolower((string) $category)), '-');
}

/** Clean list URL: /blog, /blog/page/2, /blog/category/<slug>, /blog/category/<slug>/page/2. */
function blog_list_url($category = '', $page = 1)
{
    $url = main_url() . '/blog';
    if ($category !== '') {
        $url .= '/category/' . blog_cat_slug($category);
    }
    if ($page > 1) {
        $url .= '/page/' . (int) $page;
    }
    return $url;
}

/** Stored article HTML -> safe HTML with {{site}} links resolved. */
function blog_render($html)
{
    $html = (string) $html;
    // Older posts were saved HTML-escaped by the editor; new ones are stored as HTML.
    if (strpos($html, '<') === false && strpos($html, '&lt;') !== false) {
        $html = htmlspecialchars_decode($html);
    }
    $html = str_replace('{{site}}', e(main_url()), $html);
    return sanitize_html($html);
}

function blog_excerpt(array $row, $words = 24)
{
    $text = !empty($row['excerpt']) ? $row['excerpt'] : clean_text(strip_tags(clean_text($row['editor1'] ?? '')));
    $parts = preg_split('/\s+/', trim((string) $text), -1, PREG_SPLIT_NO_EMPTY);
    return implode(' ', array_slice($parts, 0, $words)) . (count($parts) > $words ? '…' : '');
}

/** Cover block: uploaded image if any, otherwise a gradient with the category icon and title. */
function blog_cover(array $row, $showTitle = true)
{
    $style = blog_category_style($row['category'] ?? '');
    $out = '<div class="pb-cover" style="--c1:' . $style[0] . ';--c2:' . $style[1] . '">';
    if (!empty($row['image'])) {
        $out .= '<img src="' . e(storage_url($row['image'])) . '" alt="' . e(clean_text($row['title'])) . '" loading="lazy">';
    } else {
        $out .= '<i class="las ' . $style[2] . ' pb-cover-icon" aria-hidden="true"></i>';
        if ($showTitle) {
            $out .= '<span class="pb-cover-title">' . e(clean_text($row['title'])) . '</span>';
        }
    }
    return $out . '</div>';
}

/** Card used on the blog list, homepage and related posts. */
function blog_card(array $row, $headingTag = 'h2')
{
    $url = blog_url($row['slug']);
    $title = clean_text($row['title']);
    $date = !empty($row['date']) && strtotime($row['date']) ? date('d M Y', strtotime($row['date'])) : '';
    $mins = (int) ($row['read_minutes'] ?? 0);
    echo '<article class="pb-blog-card"><a href="' . e($url) . '" tabindex="-1" aria-hidden="true">' . blog_cover($row) . '</a><div class="pb-blog-body">';
    echo '<div class="pb-meta mb-2">' . (!empty($row['category']) ? '<span class="text-primary fw-semibold">' . e($row['category']) . '</span>' : '')
        . ($date !== '' ? '<span>' . e($date) . '</span>' : '') . ($mins ? '<span>' . $mins . ' min read</span>' : '') . '</div>';
    echo '<' . $headingTag . '><a href="' . e($url) . '">' . e($title) . '</a></' . $headingTag . '>';
    echo '<p>' . e(blog_excerpt($row)) . '</p>';
    echo '<a href="' . e($url) . '" class="fw-semibold">Read guide <i class="las la-long-arrow-alt-right"></i></a></div></article>';
}
