<?php
/* RSS feed of the latest guides (served at /feed.xml). */
require_once __DIR__ . '/dashboard/db.php';
require_once PB_ROOT . '/includes/blog.php';
header('Content-Type: application/rss+xml; charset=utf-8');

$site = (string) setting('site_name');
$items = db_rows('SELECT slug, title, date, excerpt, editor1, category FROM blogs WHERE status = 1 AND date <= ? ORDER BY date DESC, id DESC LIMIT 30', 's', [date('Y-m-d')]);
$x = function ($s) { return htmlspecialchars((string) $s, ENT_XML1 | ENT_QUOTES, 'UTF-8'); };

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<rss version="2.0" xmlns:atom="http://www.w3.org/2005/Atom"><channel>' . "\n";
echo '<title>' . $x($site . ' Guides') . '</title><link>' . $x(main_url() . '/blog') . '</link>';
echo '<atom:link href="' . $x(main_url() . '/feed.xml') . '" rel="self" type="application/rss+xml"/>';
echo '<description>' . $x('Survey operations guides from ' . $site) . '</description><language>en-in</language>' . "\n";
foreach ($items as $i) {
    $url = blog_url($i['slug']);
    echo '<item><title>' . $x(clean_text($i['title'])) . '</title><link>' . $x($url) . '</link><guid>' . $x($url) . '</guid>'
        . '<pubDate>' . date(DATE_RSS, strtotime($i['date']) ?: time()) . '</pubDate>'
        . ($i['category'] !== '' ? '<category>' . $x($i['category']) . '</category>' : '')
        . '<description>' . $x(blog_excerpt($i, 50)) . "</description></item>\n";
}
echo '</channel></rss>' . "\n";
