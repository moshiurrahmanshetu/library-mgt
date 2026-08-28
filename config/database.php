<?php
/**
 * Database Configuration & Connection Handler
 * Library Management System
 */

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

// Check if installation configuration and lock exist
$config_file = __DIR__ . DIRECTORY_SEPARATOR . 'installed.config.php';
$lock_file   = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'install' . DIRECTORY_SEPARATOR . 'installed.lock';

if (file_exists($config_file) && file_exists($lock_file)) {
    require_once $config_file;
} else {
    // If not running in CLI mode and not installed, redirect to the installer wizard
    if (php_sapi_name() !== 'cli' && !headers_sent()) {
        header("Location: " . BASE_URL . "install/index.php");
        exit;
    }
}

// Standard fallback defaults
if (!defined('DB_HOST'))    define('DB_HOST', 'localhost');
if (!defined('DB_PORT'))    define('DB_PORT', '3306');
if (!defined('DB_NAME'))    define('DB_NAME', 'library_management_system');
if (!defined('DB_USER'))    define('DB_USER', 'root');
if (!defined('DB_PASS'))    define('DB_PASS', '');
if (!defined('DB_CHARSET')) define('DB_CHARSET', 'utf8mb4');

/**
 * Returns a shared PDO database instance with strict error handling and prepared statements.
 *
 * @return PDO
 * @throws PDOException
 */
function getDBConnection() {
    static $pdo = null;

    if ($pdo === null) {
        $port_segment = defined('DB_PORT') && !empty(DB_PORT) ? ";port=" . DB_PORT : "";
        $dsn = "mysql:host=" . DB_HOST . $port_segment . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];

        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            die("Database Connection Error: " . htmlspecialchars($e->getMessage()));
        }
    }

    return $pdo;
}

// Global PDO reference
$pdo = getDBConnection();
