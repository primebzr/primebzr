<?php
/**
 * Imports the built-in guides in setup/blogs/*.txt into the blogs table (insert or update by slug).
 *
 *   php setup/seed-blogs.php            import / update all articles
 *   php setup/seed-blogs.php --dry-run  only list what would be imported
 *
 * The website also runs this automatically once after the guide files change (see includes/core.php),
 * and the Super Admin can run it from Blogs & SEO. Nothing is ever deleted.
 *
 * Article format (one file can hold many articles):
 *   === Article title
 *   cat: Category
 *   kw: keyword one, keyword two
 *   desc: Meta description (max ~160 chars)
 *   ---
 *   First paragraph = lead (shown under the title and in lists).
 *
 *   ## Heading
 *   Paragraph text with **bold**, `code` and [links](/pricing).
 *   - bullet
 *   1. numbered
 *   Q: FAQ question
 *   A: FAQ answer
 *
 * Links starting with "/" are stored as {{site}}/... and resolved to the live site URL when shown.
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only');
}
define('PB_SKIP_CSRF', true);
require __DIR__ . '/../includes/core.php';
require_once PB_ROOT . '/includes/guides.php';

if (in_array('--dry-run', $argv, true)) {
    $n = 0;
    foreach (guide_files() as $f) {
        foreach (guide_parse_file($f) as $a) {
            $n++;
            echo ' - [' . $a['cat'] . '] ' . $a['title'] . ' (' . $a['minutes'] . " min)\n";
        }
    }
    echo "$n articles in " . count(guide_files()) . " files.\n";
    exit(0);
}
$r = import_guides();
echo "Guides imported: {$r['added']} new, {$r['updated']} updated ({$r['total']} total).\n";