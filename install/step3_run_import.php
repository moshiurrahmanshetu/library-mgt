<?php
/**
 * Installer AJAX Endpoint - Execute Database Schema Import
 * Library Management System - Phase 8
 */

require_once __DIR__ . '/includes/installer_functions.php';

// Enforce global lock guard
check_install_lock();

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
    exit;
}

if (empty($_SESSION['install_db'])) {
    echo json_encode(['success' => false, 'message' => 'Database session configuration missing. Please return to Step 2.']);
    exit;
}

$db_cfg = $_SESSION['install_db'];
$drop_existing = isset($_POST['drop_existing']) && $_POST['drop_existing'] === '1';

try {
    $dsn = "mysql:host={$db_cfg['host']};port={$db_cfg['port']};dbname={$db_cfg['name']};charset=utf8mb4";
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false
    ];
    $pdo = new PDO($dsn, $db_cfg['user'], $db_cfg['pass'], $options);

    $result = execute_sql_migrations($pdo, $drop_existing);
    echo json_encode($result);
    exit;

} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Failed to connect to database for import: ' . $e->getMessage()
    ]);
    exit;
}
