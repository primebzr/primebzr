<?php
/**
 * Built-in guides: parses setup/blogs/*.txt and inserts / updates them in the blogs table (by slug).
 * Used by setup/seed-blogs.php and by the automatic update in includes/core.php. Nothing is deleted.
 * Optional headers per article: "date: YYYY-MM-DD" (a future date schedules it: it stays hidden until then)
 * and "image: screens/<name>.webp" (a real dashboard screenshot from assets/img/screens).
 */
if (!defined('PB_CORE_LOADED')) {
    http_response_code(403);
    exit;
}

function guide_slugify($text)
{
    $text = strtolower(trim($text));
    $text = preg_replace('/[^a-z0-9]+/', '-', $text);
    return trim($text, '-');
}

/** Inline markdown: escape, then **bold**, *italic*, [text](url). */
function guide_inline($text)
{
    $text = e($text);
    $text = preg_replace('/`([^`]+)`/', '<code>$1</code>', $text);
    $text = preg_replace('/\*\*(.+?)\*\*/', '<strong>$1</strong>', $text);
    $text = preg_replace('/(?<![\w*])\*(?!\s)(.+?)(?<!\s)\*(?![\w*])/', '<em>$1</em>', $text);
    $text = preg_replace_callback('/\[([^\]]+)\]\(([^)\s]+)\)/', function ($m) {
        $url = html_entity_decode($m[2], ENT_QUOTES, 'UTF-8');
        if ($url !== '' && $url[0] === '/') {
            return '<a href="{{site}}' . e($url) . '">' . $m[1] . '</a>';
        }
        if (preg_match('#^https://#i', $url)) {
            return '<a href="' . e($url) . '" target="_blank" rel="noopener">' . $m[1] . '</a>';
        }
        return $m[1];
    }, $text);
    return $text;
}

/** Converts the article body to HTML. */
function guide_html($md)
{
    $lines = preg_split('/\R/', trim($md));
    $html = '';
    $list = '';
    $para = [];
    $flushPara = function () use (&$para, &$html) {
        if ($para) {
            $html .= '<p>' . guide_inline(implode(' ', $para)) . "</p>\n";
            $para = [];
        }
    };
    $flushList = function () use (&$list, &$html) {
        if ($list !== '') {
            $html .= '</' . $list . ">\n";
            $list = '';
        }
    };
    foreach ($lines as $line) {
        $t = trim($line);
        if ($t === '') {
            $flushPara();
            $flushList();
            continue;
        }
        if (preg_match('/^(#{2,3})\s+(.+)$/', $t, $m)) {
            $flushPara();
            $flushList();
            $tag = strlen($m[1]) === 2 ? 'h2' : 'h3';
            $html .= "<$tag id=\"" . guide_slugify($m[2]) . '">' . guide_inline($m[2]) . "</$tag>\n";
            continue;
        }
        if (preg_match('/^Q:\s*(.+)$/', $t, $m)) {
            $flushPara();
            $flushList();
            $html .= '<h3 class="faq-q">' . guide_inline($m[1]) . "</h3>\n";
            continue;
        }
        if (preg_match('/^A:\s*(.+)$/', $t, $m)) {
            $flushPara();
            $flushList();
            $html .= '<p class="faq-a">' . guide_inline($m[1]) . "</p>\n";
            continue;
        }
        if (preg_match('/^(-|\d+\.)\s+(.+)$/', $t, $m)) {
            $flushPara();
            $type = $m[1] === '-' ? 'ul' : 'ol';
            if ($list !== $type) {
                $flushList();
                $html .= "<$type>\n";
                $list = $type;
            }
            $html .= '<li>' . guide_inline($m[2]) . "</li>\n";
            continue;
        }
        if (preg_match('/^>\s*(.+)$/', $t, $m)) {
            $flushPara();
            $flushList();
            $html .= '<blockquote><p>' . guide_inline($m[1]) . "</p></blockquote>\n";
            continue;
        }
        $flushList();
        $para[] = $t;
    }
    $flushPara();
    $flushList();
    return $html;
}

/** Parses one .txt file into articles. */
function guide_parse_file($file)
{
    $raw = str_replace("\r\n", "\n", file_get_contents($file));
    $chunks = preg_split('/^=== /m', $raw);
    $out = [];
    foreach ($chunks as $chunk) {
        if (trim($chunk) === '') {
            continue;
        }
        list($head, $body) = array_pad(explode("\n---\n", $chunk, 2), 2, '');
        $headLines = explode("\n", trim($head));
        $a = ['title' => trim(array_shift($headLines)), 'cat' => '', 'kw' => '', 'desc' => '', 'slug' => '', 'date' => '', 'image' => ''];
        foreach ($headLines as $hl) {
            if (preg_match('/^(\w+):\s*(.*)$/', trim($hl), $m)) {
                $a[$m[1]] = trim($m[2]);
            }
        }
        $body = trim($body);
        if ($a['title'] === '' || $body === '') {
            error_log("[PrimeBzr] Skipped an incomplete guide in " . basename($file));
            continue;
        }
        // Lead = first paragraph.
        $parts = preg_split('/\n\s*\n/', $body, 2);
        $a['lead'] = trim($parts[0]);
        $a['body'] = trim($parts[1] ?? '');
        $a['slug'] = $a['slug'] !== '' ? $a['slug'] : guide_slugify($a['title']);
        $words = str_word_count(strip_tags($body));
        $a['minutes'] = max(2, (int) round($words / 200));
        $out[] = $a;
    }
    return $out;
}

/** Files of the built-in guides. */
function guide_files()
{
    $files = glob(PB_ROOT . '/setup/blogs/*.txt') ?: [];
    sort($files);
    return $files;
}

/** Fingerprint of the guide files (changes when an article is edited or added). */
function guides_hash()
{
    $h = '';
    foreach (guide_files() as $f) {
        $h .= basename($f) . filesize($f) . filemtime($f);
    }
    return md5($h);
}

/** Imports all guides. Returns ['added' => n, 'updated' => n]. */
function import_guides()
{
    global $conn;
    $articles = [];
    foreach (guide_files() as $f) {
        foreach (guide_parse_file($f) as $a) {
            $articles[$a['slug']] = $a;
        }
    }
    // Publish dates: spread back from today, oldest first, about one article every two days.
    $n = count($articles);
    $i = 0;
    $added = $updated = 0;
    foreach ($articles as $slug => $a) {
        $date = date('Y-m-d', strtotime('-' . (($n - 1 - $i) * 2) . ' days'));
        $i++;
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $a['date'])) {
            $date = $a['date']; // fixed or scheduled publish date
        }
        $image = preg_match('#^screens/[a-z0-9-]+\.webp$#', $a['image']) && is_file(PB_ROOT . '/assets/img/' . $a['image']) ? $a['image'] : '';
        $lead = '<p>' . guide_inline($a['lead']) . '</p>';
        $body = guide_html($a['body']);
        $excerpt = mb_substr($a['desc'] !== '' ? $a['desc'] : strip_tags($lead), 0, 320);
        $existing = db_rows('SELECT id, date, image FROM blogs WHERE slug = ?', 's', [$slug]);
        if ($existing) {
            // A dated article keeps its schedule in step with the file; a built-in screenshot fills an empty image.
            if ($a['date'] !== '' && $existing[0]['date'] !== $date) {
                db_exec('UPDATE blogs SET date = ? WHERE id = ?', 'si', [$date, (int) $existing[0]['id']]);
            }
            if ($image !== '' && (string) $existing[0]['image'] === '') {
                db_exec('UPDATE blogs SET image = ? WHERE id = ?', 'si', [$image, (int) $existing[0]['id']]);
            }
            $stmt = $conn->prepare('UPDATE blogs SET title = ?, editor1 = ?, editor2 = ?, category = ?, excerpt = ?, keywords = ?, read_minutes = ?, status = 1 WHERE id = ?');
            $id = (int) $existing[0]['id'];
            $stmt->bind_param('ssssssii', $a['title'], $lead, $body, $a['cat'], $excerpt, $a['kw'], $a['minutes'], $id);
            $stmt->execute();
            $stmt->close();
            $updated++;
        } else {
            $empty = '';
            $created = legacy_now();
            $stmt = $conn->prepare('INSERT INTO blogs (slug, title, image, image2, editor1, editor2, date, status, created_at, category, excerpt, keywords, read_minutes)
                VALUES (?, ?, ?, ?, ?, ?, ?, 1, ?, ?, ?, ?, ?)');
            $stmt->bind_param('sssssssssssi', $slug, $a['title'], $image, $empty, $lead, $body, $date, $created, $a['cat'], $excerpt, $a['kw'], $a['minutes']);
            $stmt->execute();
            $stmt->close();
            $added++;
        }
        // SEO row (page_name = title, as blog-detail.php looks it up).
        $metaTitle = mb_strlen($a['title']) <= 52 ? $a['title'] . ' | PrimeBzr' : $a['title'];
        $seo = db_rows('SELECT id FROM seo WHERE page_name = ?', 's', [$a['title']]);
        if ($seo) {
            $stmt = $conn->prepare('UPDATE seo SET title = ?, description = ?, keywords = ? WHERE id = ?');
            $sid = (int) $seo[0]['id'];
            $stmt->bind_param('sssi', $metaTitle, $excerpt, $a['kw'], $sid);
        } else {
            $stmt = $conn->prepare("INSERT INTO seo (page_name, title, description, keywords, canonical, created_at) VALUES (?, ?, ?, ?, '', ?)");
            $created = legacy_now();
            $stmt->bind_param('sssss', $a['title'], $metaTitle, $excerpt, $a['kw'], $created);
        }
        $stmt->execute();
        $stmt->close();
    }

    // Blog list page meta.
    $listTitle = 'Survey Operations Guides & Blog – Beginner to Expert | ' . setting('site_name');
    $listDesc = 'Free guides on survey projects, vendors, redirects, data quality and growing a fieldwork business – from beginner basics to expert operations.';
    $listKw = 'survey operations guide, market research blog, fieldwork tips, survey vendor management, panel business india';
    if (db_rows("SELECT id FROM seo WHERE page_name = 'Blogs'")) {
        $stmt = $conn->prepare("UPDATE seo SET title = ?, description = ?, keywords = ?, canonical = '' WHERE page_name = 'Blogs'");
        $stmt->bind_param('sss', $listTitle, $listDesc, $listKw);
    } else {
        $created = legacy_now();
        $stmt = $conn->prepare("INSERT INTO seo (page_name, title, description, keywords, canonical, created_at) VALUES ('Blogs', ?, ?, ?, '', ?)");
        $stmt->bind_param('ssss', $listTitle, $listDesc, $listKw, $created);
    }
    $stmt->execute();
    $stmt->close();
    setting_save('guides_hash', guides_hash());
    return ['added' => $added, 'updated' => $updated, 'total' => count($articles)];
}
