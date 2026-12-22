<?php
/* Save SEO meta data for a public page (admin only). */
require __DIR__ . '/../db.php';
require_admin();
require_post();

if (isset($_POST['update-seo'])) {
    $pageName = input($_POST, 'page_name', 255);
    $title = input($_POST, 'title', 255);
    $keywords = input($_POST, 'keywords', 2000);
    $description = input($_POST, 'description', 2000);
    $canonical = input($_POST, 'canonical', 255);

    if ($pageName === '') {
        flash('error', 'Page name is missing.');
        redirect();
    }
    if ($canonical !== '') {
        $canonical = clean_url($canonical);
        if ($canonical === false) {
            flash('error', 'Canonical link must be a valid http(s) URL.');
            redirect();
        }
    }

    $stmt = $conn->prepare('SELECT id FROM seo WHERE page_name = ? LIMIT 1');
    $stmt->bind_param('s', $pageName);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($row) {
        $id = (int) $row['id'];
        $stmt = $conn->prepare('UPDATE seo SET title = ?, canonical = ?, keywords = ?, description = ?, created_at = ? WHERE id = ?');
        $stmt->bind_param('sssssi', $title, $canonical, $keywords, $description, $created_at, $id);
    } else {
        $stmt = $conn->prepare('INSERT INTO seo (page_name, title, canonical, keywords, description, created_at) VALUES (?, ?, ?, ?, ?, ?)');
        $stmt->bind_param('ssssss', $pageName, $title, $canonical, $keywords, $description, $created_at);
    }
    $stmt->execute();
    $stmt->close();
    flash('success', 'SEO details saved successfully');
    redirect();
}

safe_redirect(base_url() . '/dashboard');
