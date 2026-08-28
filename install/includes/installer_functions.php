<?php
/**
 * Installer Helper Functions & Security Guards
 * Library Management System - Phase 8
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

define('INSTALL_ROOT', dirname(__DIR__));
define('APP_ROOT', dirname(INSTALL_ROOT));

/**
 * Global Lock Guard: Prevents the installer from running if already installed.
 * Must be invoked at the top of every installer page and endpoint.
 */
function check_install_lock() {
    $lock_file = INSTALL_ROOT . DIRECTORY_SEPARATOR . 'installed.lock';
    $config_file = APP_ROOT . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'installed.config.php';

    if (file_exists($lock_file) && file_exists($config_file)) {
        // Calculate app base url
        $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || (isset($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443)) ? "https://" : "http://";
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        $docRoot = isset($_SERVER['DOCUMENT_ROOT']) ? str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'])) : '';
        $appRoot = str_replace('\\', '/', realpath(APP_ROOT));
        $relative = str_replace($docRoot, '', $appRoot);
        $baseUrl = rtrim($protocol . $host . $relative, '/') . '/';

        $_SESSION['flash_warning'] = 'This application is already installed and locked for security.';
        header("Location: " . $baseUrl . "auth/login.php");
        exit;
    }
}

/**
 * Returns the calculated Base URL for installer assets/links.
 *
 * @return string
 */
function get_installer_base_url() {
    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || (isset($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443)) ? "https://" : "http://";
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $docRoot = isset($_SERVER['DOCUMENT_ROOT']) ? str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'])) : '';
    $appRoot = str_replace('\\', '/', realpath(APP_ROOT));
    $relative = str_replace($docRoot, '', $appRoot);
    return rtrim($protocol . $host . $relative, '/') . '/';
}

/**
 * System Diagnostics: Checks PHP version, extensions, and directory permissions.
 *
 * @return array
 */
function check_server_requirements() {
    $checks = [];
    $all_passed = true;

    // 1. PHP Version
    $php_version_pass = version_compare(PHP_VERSION, '8.0.0', '>=');
    $checks[] = [
        'category' => 'Core Runtime',
        'item'     => 'PHP Version (>= 8.0.0)',
        'current'  => 'v' . PHP_VERSION,
        'passed'   => $php_version_pass,
        'help'     => 'Your server must be running PHP 8.0.0 or later.'
    ];
    if (!$php_version_pass) $all_passed = false;

    // 2. PDO Extension
    $pdo_pass = extension_loaded('pdo');
    $checks[] = [
        'category' => 'PHP Extension',
        'item'     => 'PDO Extension',
        'current'  => $pdo_pass ? 'Enabled' : 'Disabled',
        'passed'   => $pdo_pass,
        'help'     => 'The PDO extension is required for secure database transactions.'
    ];
    if (!$pdo_pass) $all_passed = false;

    // 3. PDO MySQL Driver
    $pdo_mysql_pass = extension_loaded('pdo_mysql');
    $checks[] = [
        'category' => 'PHP Extension',
        'item'     => 'PDO MySQL Driver (pdo_mysql)',
        'current'  => $pdo_mysql_pass ? 'Enabled' : 'Disabled',
        'passed'   => $pdo_mysql_pass,
        'help'     => 'The pdo_mysql driver is required to connect to MySQL databases.'
    ];
    if (!$pdo_mysql_pass) $all_passed = false;

    // 4. Multibyte String (mbstring)
    $mbstring_pass = extension_loaded('mbstring');
    $checks[] = [
        'category' => 'PHP Extension',
        'item'     => 'Multibyte String (mbstring)',
        'current'  => $mbstring_pass ? 'Enabled' : 'Disabled',
        'passed'   => $mbstring_pass,
        'help'     => 'The mbstring extension is required for international UTF-8 characters.'
    ];
    if (!$mbstring_pass) $all_passed = false;

    // 5. Fileinfo Extension
    $fileinfo_pass = extension_loaded('fileinfo');
    $checks[] = [
        'category' => 'PHP Extension',
        'item'     => 'File Information (fileinfo)',
        'current'  => $fileinfo_pass ? 'Enabled' : 'Disabled',
        'passed'   => $fileinfo_pass,
        'help'     => 'The fileinfo extension is required for avatar upload MIME verification.'
    ];
    if (!$fileinfo_pass) $all_passed = false;

    // 6. Config Directory Write Permission
    $config_dir = APP_ROOT . DIRECTORY_SEPARATOR . 'config';
    $config_writable = is_dir($config_dir) && is_writable($config_dir);
    $checks[] = [
        'category' => 'File Permissions',
        'item'     => 'Directory: /config',
        'current'  => $config_writable ? 'Writable' : 'Not Writable',
        'passed'   => $config_writable,
        'help'     => 'Grant write permissions (CHMOD 755/775) to /config so the installer can write installed.config.php.'
    ];
    if (!$config_writable) $all_passed = false;

    // 7. Avatars Upload Directory Write Permission
    $avatar_dir = APP_ROOT . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'avatars';
    if (!is_dir($avatar_dir)) {
        @mkdir($avatar_dir, 0777, true);
    }
    $avatar_writable = is_dir($avatar_dir) && is_writable($avatar_dir);
    $checks[] = [
        'category' => 'File Permissions',
        'item'     => 'Directory: /assets/uploads/avatars',
        'current'  => $avatar_writable ? 'Writable' : 'Not Writable',
        'passed'   => $avatar_writable,
        'help'     => 'Grant write permissions to /assets/uploads/avatars for user profile images.'
    ];
    if (!$avatar_writable) $all_passed = false;

    // 8. Install Directory Write Permission
    $install_dir = INSTALL_ROOT;
    $install_writable = is_dir($install_dir) && is_writable($install_dir);
    $checks[] = [
        'category' => 'File Permissions',
        'item'     => 'Directory: /install',
        'current'  => $install_writable ? 'Writable' : 'Not Writable',
        'passed'   => $install_writable,
        'help'     => 'Grant write permissions to /install so the installer can create installed.lock.'
    ];
    if (!$install_writable) $all_passed = false;

    return [
        'all_passed' => $all_passed,
        'checks'     => $checks
    ];
}

/**
 * Validates DB parameters, connects to MySQL server, and ensures DB existence.
 *
 * @param string $host
 * @param string $port
 * @param string $name
 * @param string $user
 * @param string $pass
 * @return array ['success' => bool, 'message' => string]
 */
function test_db_connection($host, $port, $name, $user, $pass) {
    $host = trim($host);
    $port = trim($port) ?: '3306';
    $name = trim($name);
    $user = trim($user);

    if (empty($host) || empty($name) || empty($user)) {
        return ['success' => false, 'message' => 'Please fill in all required database connection fields.'];
    }

    // Validate Database name identifier safety
    if (!preg_match('/^[a-zA-Z0-9_]+$/', $name)) {
        return ['success' => false, 'message' => 'Database name may only contain alphanumeric characters and underscores.'];
    }

    try {
        // Connect to MySQL server (without specifying dbname yet)
        $dsn = "mysql:host={$host};port={$port};charset=utf8mb4";
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_TIMEOUT            => 5
        ];

        $pdo = new PDO($dsn, $user, $pass, $options);

        // Ensure database exists or create it
        $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$name}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");

        // Test connecting directly to the database
        $pdo->exec("USE `{$name}`");

        return [
            'success' => true,
            'message' => "Successfully connected to MySQL server and verified database '{$name}'."
        ];

    } catch (PDOException $e) {
        return [
            'success' => false,
            'message' => 'Database connection failed: ' . $e->getMessage()
        ];
    }
}

/**
 * Discovers, sorts, and executes all schema migration files in database/*.sql.
 *
 * @param PDO $pdo
 * @param bool $drop_existing
 * @return array
 */
function execute_sql_migrations($pdo, $drop_existing = false) {
    $db_dir = APP_ROOT . DIRECTORY_SEPARATOR . 'database';
    if (!is_dir($db_dir)) {
        return ['success' => false, 'message' => 'The /database folder was not found on the server.'];
    }

    // 1. Optionally drop existing tables
    if ($drop_existing) {
        try {
            $pdo->exec("SET FOREIGN_KEY_CHECKS = 0");
            $tables_stmt = $pdo->query("SHOW TABLES");
            $tables = $tables_stmt->fetchAll(PDO::FETCH_COLUMN);

            foreach ($tables as $table) {
                $pdo->exec("DROP TABLE IF EXISTS `{$table}`");
            }
            $pdo->exec("SET FOREIGN_KEY_CHECKS = 1");
        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Error clearing existing database tables: ' . $e->getMessage()];
        }
    }

    // 2. Scan and sort SQL migration files numerically
    $files = scandir($db_dir);
    $sql_files = [];
    foreach ($files as $file) {
        if (preg_match('/^(\d+)_.*\.sql$/', $file, $matches)) {
            $sql_files[(int)$matches[1]] = $file;
        }
    }
    ksort($sql_files, SORT_NUMERIC);

    if (empty($sql_files)) {
        return ['success' => false, 'message' => 'No SQL schema migration files found in /database.'];
    }

    $processed_files = [];

    // 3. Process each SQL file
    foreach ($sql_files as $file_name) {
        $file_path = $db_dir . DIRECTORY_SEPARATOR . $file_name;
        $sql_content = file_get_contents($file_path);

        if ($sql_content === false) {
            return [
                'success' => false,
                'files'   => $processed_files,
                'message' => "Could not read SQL file '{$file_name}'."
            ];
        }

        // Clean comments and extract statements
        $statements = split_sql_statements($sql_content);

        try {
            foreach ($statements as $stmt_sql) {
                $trimmed = trim($stmt_sql);
                if (!empty($trimmed)) {
                    $pdo->exec($trimmed);
                }
            }

            $processed_files[] = [
                'file'    => $file_name,
                'status'  => 'success',
                'queries' => count($statements)
            ];

        } catch (PDOException $e) {
            $processed_files[] = [
                'file'    => $file_name,
                'status'  => 'failed',
                'error'   => $e->getMessage()
            ];

            return [
                'success' => false,
                'files'   => $processed_files,
                'message' => "SQL error while executing '{$file_name}': " . $e->getMessage()
            ];
        }
    }

    return [
        'success' => true,
        'files'   => $processed_files,
        'message' => 'All database schema migrations were executed successfully.'
    ];
}

/**
 * Helper to split SQL script into executable individual statements.
 *
 * @param string $sql
 * @return array
 */
function split_sql_statements($sql) {
    // Strip multi-line comments
    $sql = preg_replace('!/\*.*?\*/!s', '', $sql);
    
    $lines = explode("\n", $sql);
    $clean_lines = [];
    foreach ($lines as $line) {
        $line_trim = trim($line);
        // Strip single line comments
        if (str_starts_with($line_trim, '--') || str_starts_with($line_trim, '#')) {
            continue;
        }
        $clean_lines[] = $line;
    }
    
    $clean_sql = implode("\n", $clean_lines);
    
    // Split by semicolons followed by newline or end of text
    $raw_statements = preg_split('/;\s*(\r\n|\n|$)/', $clean_sql);
    $statements = [];
    foreach ($raw_statements as $stmt) {
        $stmt = trim($stmt);
        if (!empty($stmt)) {
            $statements[] = $stmt;
        }
    }
    
    return $statements;
}
