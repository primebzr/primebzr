<?php
/* The FAQ now lives on the public website (one place to keep up to date). */
require __DIR__ . '/db.php';
header('Location: ' . main_url() . '/faq', true, 301);
exit;
