<?php
/** Survey result callback: marks the respondent as "security-terminate" and redirects to the vendor. */
require __DIR__ . '/../db.php';
require_once PB_ROOT . '/includes/survey.php';
survey_handle_result('security-terminate');
