<?php
/* Returns a fresh form token for this panel's session (used by the combined login page). */
require __DIR__ . '/../db.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
echo json_encode(['token' => csrf_token()]);
