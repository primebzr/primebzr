<?php
/** Status page shown when the vendor has no "success" redirect URL. */
require __DIR__ . '/../db.php';
require_once PB_ROOT . '/includes/survey.php';
survey_status_page('success');
