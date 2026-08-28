<?php
/**
 * Root Application Router
 * Library Management System
 */

$configFile = __DIR__ . '/config/installed.config.php';
$lockFile   = __DIR__ . '/install/installed.lock';

// If either the config file or lock file is missing, the application is not installed
if (!file_exists($configFile) || !file_exists($lockFile)) {
    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || (isset($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443)) ? "https://" : "http://";
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $docRoot = isset($_SERVER['DOCUMENT_ROOT']) ? str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'])) : '';
    $appRoot = str_replace('\\', '/', realpath(__DIR__));
    $relative = str_replace($docRoot, '', $appRoot);
    $baseUrl = rtrim($protocol . $host . $relative, '/') . '/';

    header("Location: " . $baseUrl . "install/index.php");
    exit;
}

require_once __DIR__ . '/includes/auth_check.php';

if (is_logged_in()) {
    header("Location: " . BASE_URL . "dashboard/index.php");
} else {
    header("Location: " . BASE_URL . "auth/login.php");
}
exit;
