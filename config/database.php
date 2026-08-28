<?php
/**
 * Database Configuration & Connection Handler
 * Library Management System - Phase 1
 */

// Prevent direct access issues by defining base constants if not already defined
if (!defined('DB_HOST')) define('DB_HOST', 'localhost');
if (!defined('DB_NAME')) define('DB_NAME', 'library_management_system');
if (!defined('DB_USER')) define('DB_USER', 'root');
if (!defined('DB_PASS')) define('DB_PASS', '');
if (!defined('DB_CHARSET')) define('DB_CHARSET', 'utf8mb4');

// Root physical path
if (!defined('ROOT_PATH')) {
    define('ROOT_PATH', dirname(__DIR__) . DIRECTORY_SEPARATOR);
}

// Dynamic BASE_URL calculation for consistent asset/link routing
if (!defined('BASE_URL')) {
    if (isset($_SERVER['HTTP_HOST'])) {
        $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || (isset($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443)) ? "https://" : "http://";
        $host = $_SERVER['HTTP_HOST'];
        
        $docRoot = isset($_SERVER['DOCUMENT_ROOT']) ? str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'])) : '';
        $appRoot = str_replace('\\', '/', realpath(dirname(__DIR__)));
        
        $relative = str_replace($docRoot, '', $appRoot);
        $baseUrl = rtrim($protocol . $host . $relative, '/') . '/';
        define('BASE_URL', $baseUrl);
    } else {
        define('BASE_URL', '/');
    }
}

/**
 * Returns a shared PDO database instance with strict error handling and prepared statements.
 *
 * @return PDO
 * @throws PDOException
 */
function getDBConnection() {
    static $pdo = null;

    if ($pdo === null) {
        $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];

        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            // In development, display error; in production, log and show friendly message
            die("Database Connection Error: " . htmlspecialchars($e->getMessage()));
        }
    }

    return $pdo;
}

// Global PDO reference for convenience
$pdo = getDBConnection();
