<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

ini_set('default_charset', 'UTF-8');

define('APP_NAME', 'Nhóm 4 web premium');
define('BASE_PATH', dirname(__DIR__));

$docRoot = str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: '');
$projectRoot = str_replace('\\', '/', realpath(BASE_PATH) ?: '');
if ($docRoot && $projectRoot && str_starts_with($projectRoot, $docRoot)) {
    define('BASE_URL', rtrim(substr($projectRoot, strlen($docRoot)), '/') ?: '');
} else {
    define('BASE_URL', '/nhom4-premium');
}

require_once BASE_PATH . '/config/database.php';
require_once BASE_PATH . '/includes/functions.php';
require_once BASE_PATH . '/includes/auth.php';
require_once BASE_PATH . '/includes/cart.php';
