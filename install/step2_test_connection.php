<?php
/**
 * Installer AJAX Endpoint - Test Database Connection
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

$host = isset($_POST['db_host']) ? trim($_POST['db_host']) : 'localhost';
$port = isset($_POST['db_port']) ? trim($_POST['db_port']) : '3306';
$name = isset($_POST['db_name']) ? trim($_POST['db_name']) : '';
$user = isset($_POST['db_user']) ? trim($_POST['db_user']) : '';
$pass = isset($_POST['db_pass']) ? (string)$_POST['db_pass'] : '';

$result = test_db_connection($host, $port, $name, $user, $pass);

if ($result['success']) {
    // Store validated database parameters temporarily in session
    $_SESSION['install_db'] = [
        'host' => $host,
        'port' => $port,
        'name' => $name,
        'user' => $user,
        'pass' => $pass
    ];
}

echo json_encode($result);
exit;
