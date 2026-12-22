<?php
/* Dynamic XML sitemap (served at /sitemap.xml). */
require_once __DIR__ . '/dashboard/db.php';
header('Content-Type: application/xml; charset=utf-8');
header('X-Robots-Tag: noindex');

$base = main_url();
$today = date('Y-m-d');
$urls = [
    [$base . '/', $today, 'daily', '1.0'],
    [$base . '/pricing', $today, 'weekly', '0.9'],
    [$base . '/blog', $today, 'daily', '0.9'],
    [$base . '/features', $today, 'weekly', '0.9'],
    [$base . '/solutions', $today, 'weekly', '0.8'],
    [$base . '/how-it-works', $today, 'monthly', '0.8'],
    [$base . '/why-primebzr', $today, 'monthly', '0.7'],
    [$base . '/glossary', $today, 'monthly', '0.7'],
    [$base . '/faq', $today, 'monthly', '0.7'],
    [$base . '/about', $today, 'monthly', '0.6'],
    [$base . '/contact', $today, 'monthly', '0.6'],
    [$base . '/security', $today, 'monthly', '0.6'],
    [$base . '/dashboard/register', $today, 'monthly', '0.8'],
    [$base . '/dashboard/login/', $today, 'monthly', '0.5'],
    [$base . '/privacy-policy', '', 'yearly', '0.3'],
    [$base . '/terms-and-conditions', '', 'yearly', '0.3'],
    [$base . '/return-policy', '', 'yearly', '0.3'],
];
require_once PB_ROOT . '/includes/site-content.php';
foreach (array_keys(site_features()) as $slug) {
    $urls[] = [$base . '/features/' . $slug, $today, 'monthly', '0.8'];
}
foreach (array_keys(site_solutions()) as $slug) {
    $urls[] = [$base . '/solutions/' . $slug, $today, 'monthly', '0.8'];
}
foreach (db_rows("SELECT DISTINCT category FROM blogs WHERE status = 1 AND category <> '' AND (date = '' OR date <= ?)", 's', [$today]) as $c) {
    $urls[] = [$base . '/blog/category/' . trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($c['category'])), '-'), $today, 'weekly', '0.6'];
}
foreach (db_rows('SELECT slug, date FROM blogs WHERE status = 1 AND date <= ? ORDER BY date DESC', 's', [$today]) as $b) {
    $urls[] = [$base . '/blog/' . rawurlencode($b['slug']), strtotime($b['date']) ? date('Y-m-d', strtotime($b['date'])) : '', 'monthly', '0.7'];
}

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
foreach ($urls as $u) {
    echo '  <url><loc>' . htmlspecialchars($u[0], ENT_XML1) . '</loc>' . ($u[1] !== '' ? '<lastmod>' . $u[1] . '</lastmod>' : '')
        . '<changefreq>' . $u[2] . '</changefreq><priority>' . $u[3] . "</priority></url>\n";
}
echo '</urlset>' . "\n";
