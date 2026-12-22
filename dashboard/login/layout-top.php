<?php
/**
 * Shared top part of the simple account pages (forgot / reset password).
 * Expects: $pageTitle, optional $pageDescription.
 */
if (!defined('PB_CORE_LOADED')) {
    http_response_code(403);
    exit;
}
$pageDescription = isset($pageDescription) ? $pageDescription
    : 'Manage survey projects, vendors, redirects and live reports in one dashboard. Start free – no card needed.';
$pbAppBase = app_base();
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title><?= e($pageTitle) ?> | <?= e(setting('site_name')) ?></title>
    <meta property="og:site_name" content="<?= e(setting('site_name')) ?>">
    <meta property="og:title" content="<?= e($pageTitle . ' | ' . setting('site_name')) ?>">
    <meta property="og:type" content="website">
    <meta property="og:image" content="<?= e(pb_share_image()[0]) ?>">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="description" content="<?= e($pageDescription) ?>">
    <meta name="robots" content="noindex, follow">
    <link rel="icon" type="image/png" sizes="32x32" href="<?= e(main_url()) ?>/assets/icons/favicon-32.png?v=<?= (int) @filemtime(PB_ROOT . '/assets/icons/favicon-32.png') ?>">
    <link rel="icon" type="image/png" sizes="96x96" href="<?= e(main_url()) ?>/assets/icons/favicon-96.png?v=<?= (int) @filemtime(PB_ROOT . '/assets/icons/favicon-96.png') ?>">
    <link rel="icon" type="image/png" sizes="192x192" href="<?= e(main_url()) ?>/assets/icons/favicon-192.png?v=<?= (int) @filemtime(PB_ROOT . '/assets/icons/favicon-96.png') ?>">
    <link rel="apple-touch-icon" href="<?= e(main_url()) ?>/assets/icons/apple-touch-icon.png?v=<?= (int) @filemtime(PB_ROOT . '/assets/icons/favicon-32.png') ?>">
    <link rel="manifest" href="<?= e(app_base()) ?>/manifest.json">
    <meta name="theme-color" content="#0057fc">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(main_url()) ?>/assets/libs/line-awesome/css/line-awesome.min.css">
    <link rel="stylesheet" href="<?= e(main_url()) ?>/dashboard/login/auth.css?v=<?= (int) @filemtime(PB_ROOT . '/dashboard/login/auth.css') ?>">
</head>
<body class="pb-auth">
<div class="pb-simple">
    <div class="pb-auth-card">
        <a href="<?= e(main_url()) ?>/" class="pb-auth-logo"><img src="<?= e(storage_url('1744216590_67f6a20e04e5a.png')) ?>" alt="<?= e(setting('site_name')) ?>" width="150" height="58"></a>
        <?= flash_html() ?>
        <div id="messagedisplay" class="pb-msg"></div>
