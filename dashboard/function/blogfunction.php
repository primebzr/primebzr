<?php
/* Blog management (admin only). */
require __DIR__ . '/../db.php';
require_admin();
require_post();

$storageDir = __DIR__ . '/../storage';
$listPage = base_url() . '/dashboard/add-blogs';

function blog_slugify($string)
{
    $slug = strtolower((string) $string);
    $slug = preg_replace('/[^a-z0-9\s-]/', '', $slug);
    $slug = preg_replace('/[\s-]+/', '-', $slug);
    $slug = trim($slug, '-');
    return $slug !== '' ? $slug : 'blog';
}

/** Unique slug; $exceptId lets a blog keep its own slug on update. */
function blog_unique_slug(mysqli $conn, $base, $exceptId = 0)
{
    $slug = $base;
    $i = 1;
    $stmt = $conn->prepare('SELECT COUNT(*) FROM blogs WHERE slug = ? AND id <> ?');
    while (true) {
        $stmt->bind_param('si', $slug, $exceptId);
        $stmt->execute();
        $count = (int) $stmt->get_result()->fetch_row()[0];
        if ($count === 0) {
            break;
        }
        $slug = $base . '-' . $i++;
    }
    $stmt->close();
    return $slug;
}

function blog_date($value)
{
    $value = trim((string) $value);
    if ($value === '') {
        return '';
    }
    $ts = strtotime($value);
    return $ts ? date('Y-m-d', $ts) : '';
}

/** Category, keywords, summary and reading time from the posted form. */
function blog_extra_fields($html)
{
    $category = input($_POST, 'category', 60);
    $keywords = input($_POST, 'keywords', 255);
    $excerpt = input($_POST, 'excerpt', 320);
    if ($excerpt === '') {
        $plain = trim(preg_replace('/\s+/', ' ', clean_text(strip_tags($html))));
        $excerpt = mb_substr($plain, 0, 158);
    }
    $minutes = max(1, (int) round(str_word_count(strip_tags($html)) / 200));
    return [$category, $keywords, $excerpt, $minutes];
}

/* ---------- import the built-in guides (setup/blogs/*.txt) ---------- */
if (isset($_POST['import-guides'])) {
    require_once PB_ROOT . '/includes/guides.php';
    @set_time_limit(120);
    $r = import_guides();
    log_activity('blog_updated', 'Imported built-in guides: ' . $r['added'] . ' new, ' . $r['updated'] . ' updated');
    flash('success', 'Guides imported: ' . $r['added'] . ' new, ' . $r['updated'] . ' updated.');
    safe_redirect($listPage);
}

/* ---------- insert ---------- */
if (isset($_POST['insert-blog'])) {
    $title = input($_POST, 'title', 255);
    if ($title === '') {
        flash('error', 'Title is required.');
        safe_redirect($listPage);
    }
    $date = blog_date($_POST['date'] ?? '') ?: date('Y-m-d');
    $editor1 = sanitize_html($_POST['editor1'] ?? '');
    $editor2 = sanitize_html($_POST['editor2'] ?? '');
    $slug = blog_unique_slug($conn, blog_slugify($title));

    $err = '';
    $image = store_upload($_FILES['image'] ?? null, $storageDir, image_mimes(), 2 * 1024 * 1024, $err);
    if ($image === false) {
        flash('error', 'Image: ' . $err);
        safe_redirect($listPage);
    }
    $image2 = store_upload($_FILES['image2'] ?? null, $storageDir, image_mimes(), 2 * 1024 * 1024, $err);
    if ($image2 === false) {
        if ($image) {
            delete_stored_file($storageDir, $image);
        }
        flash('error', 'Image 2: ' . $err);
        safe_redirect($listPage);
    }
    $image = (string) $image;
    $image2 = (string) $image2;

    list($category, $keywords, $excerpt, $minutes) = blog_extra_fields($editor1 . ' ' . $editor2);
    $stmt = $conn->prepare('INSERT INTO blogs (title, slug, editor1, editor2, image, image2, date, created_at, category, keywords, excerpt, read_minutes) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
    $stmt->bind_param('sssssssssssi', $title, $slug, $editor1, $editor2, $image, $image2, $date, $created_at, $category, $keywords, $excerpt, $minutes);
    $stmt->execute();
    $stmt->close();
    log_activity('blog_created', $title);
    flash('success', 'New blog created successfully');
    safe_redirect($listPage);
}

/* ---------- delete ---------- */
if (isset($_POST['blog-delete'])) {
    $id = (int) ($_POST['id'] ?? 0);
    $stmt = $conn->prepare('SELECT image, image2 FROM blogs WHERE id = ?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($row) {
        delete_stored_file($storageDir, $row['image']);
        delete_stored_file($storageDir, $row['image2']);
        $stmt = $conn->prepare('DELETE FROM blogs WHERE id = ?');
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $stmt->close();
        log_activity('blog_deleted', 'Blog #' . $id);
        flash('success', 'Blog deleted successfully');
    } else {
        flash('error', 'Blog not found.');
    }
    safe_redirect($listPage);
}

/* ---------- update ---------- */
if (isset($_POST['update-blog'])) {
    $id = (int) ($_POST['id'] ?? 0);
    $editPage = base_url() . '/dashboard/edit-blog?id=' . $id;

    $stmt = $conn->prepare('SELECT image, image2, date FROM blogs WHERE id = ?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $current = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if (!$current) {
        flash('error', 'Blog not found.');
        safe_redirect($listPage);
    }

    $title = input($_POST, 'title', 255);
    if ($title === '') {
        flash('error', 'Title is required.');
        safe_redirect($editPage);
    }
    $date = blog_date($_POST['date'] ?? '');
    if ($date === '') {
        $date = $current['date'];
    }
    $editor1 = sanitize_html($_POST['editor1'] ?? '');
    $editor2 = sanitize_html($_POST['editor2'] ?? '');
    $slug = blog_unique_slug($conn, blog_slugify($title), $id);

    $images = ['image' => $current['image'], 'image2' => $current['image2']];
    foreach (array_keys($images) as $field) {
        $err = '';
        $new = store_upload($_FILES[$field] ?? null, $storageDir, image_mimes(), 2 * 1024 * 1024, $err);
        if ($new === false) {
            flash('error', ucfirst($field) . ': ' . $err);
            safe_redirect($editPage);
        }
        if ($new) {
            delete_stored_file($storageDir, $images[$field]);
            $images[$field] = $new;
        }
    }

    list($category, $keywords, $excerpt, $minutes) = blog_extra_fields($editor1 . ' ' . $editor2);
    $stmt = $conn->prepare('UPDATE blogs SET title = ?, slug = ?, editor1 = ?, editor2 = ?, image = ?, image2 = ?, date = ?, category = ?, keywords = ?, excerpt = ?, read_minutes = ? WHERE id = ?');
    $stmt->bind_param('ssssssssssii', $title, $slug, $editor1, $editor2, $images['image'], $images['image2'], $date, $category, $keywords, $excerpt, $minutes, $id);
    $stmt->execute();
    $stmt->close();
    log_activity('blog_updated', $title);
    flash('success', 'Blog updated successfully');
    safe_redirect($editPage);
}

/* ---------- status toggle ---------- */
if (isset($_POST['status-btn'])) {
    $id = (int) ($_POST['id'] ?? 0);
    $stmt = $conn->prepare('UPDATE blogs SET status = IF(status = 1, 0, 1) WHERE id = ?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $ok = $stmt->affected_rows > 0;
    $stmt->close();
    flash($ok ? 'success' : 'error', $ok ? 'Status updated successfully.' : 'No record found with the given ID.');
    safe_redirect($listPage);
}

safe_redirect($listPage);
