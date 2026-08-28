<?php
/**
 * Process User Login Submissions
 * Library Management System - Phase 1
 */

require_once dirname(__DIR__) . '/includes/auth_check.php';

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: " . BASE_URL . "auth/login.php");
    exit;
}

$email = isset($_POST['email']) ? trim($_POST['email']) : '';
$password = isset($_POST['password']) ? $_POST['password'] : '';

// Preserve old email on validation failure
$_SESSION['old_email'] = $email;

// Server-side validation
if (empty($email) || empty($password)) {
    set_flash('error', 'Please enter both your email address and password.');
    header("Location: " . BASE_URL . "auth/login.php");
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    set_flash('error', 'Please provide a valid email address.');
    header("Location: " . BASE_URL . "auth/login.php");
    exit;
}

try {
    $db = getDBConnection();
    
    // Fetch user and joined role information using prepared statement
    $stmt = $db->prepare("
        SELECT u.id, u.role_id, u.full_name, u.email, u.phone, u.password, u.avatar, u.status, r.role_name
        FROM users u
        INNER JOIN roles r ON u.role_id = r.id
        WHERE u.email = :email
        LIMIT 1
    ");
    $stmt->execute([':email' => $email]);
    $user = $stmt->fetch();

    // Verify user existence and password hash
    if (!$user || !password_verify($password, $user['password'])) {
        set_flash('error', 'Invalid email or password.');
        header("Location: " . BASE_URL . "auth/login.php");
        exit;
    }

    // Check account status
    if ($user['status'] === 'inactive') {
        set_flash('warning', 'Your account is currently inactive. Please contact the administrator.');
        header("Location: " . BASE_URL . "auth/login.php");
        exit;
    }

    if ($user['status'] === 'blocked') {
        set_flash('error', 'Your account has been suspended. Please contact library administration.');
        header("Location: " . BASE_URL . "auth/login.php");
        exit;
    }

    // Login successful - prevent session fixation by regenerating session ID
    session_regenerate_id(true);

    // Clean up temporary session data
    unset($_SESSION['old_email']);

    // Fetch granted RBAC permissions for this user's role (Phase 7)
    $perm_stmt = $db->prepare("
        SELECT p.permission_key
        FROM permissions p
        INNER JOIN role_permissions rp ON p.id = rp.permission_id
        WHERE rp.role_id = :role_id
    ");
    $perm_stmt->execute([':role_id' => $user['role_id']]);
    $permissions = $perm_stmt->fetchAll(PDO::FETCH_COLUMN);

    // Populate active session
    $_SESSION['user_id']     = (int)$user['id'];
    $_SESSION['role_id']     = (int)$user['role_id'];
    $_SESSION['full_name']   = $user['full_name'];
    $_SESSION['email']       = $user['email'];
    $_SESSION['phone']       = $user['phone'];
    $_SESSION['role']        = $user['role_name'];
    $_SESSION['avatar']      = $user['avatar'];
    $_SESSION['permissions'] = $permissions ?: [];

    set_flash('success', 'Welcome back, ' . htmlspecialchars($user['full_name']) . '!');
    header("Location: " . BASE_URL . "dashboard/index.php");
    exit;

} catch (PDOException $e) {
    // In production error logging, provide generic message to user
    set_flash('error', 'A system error occurred during sign in. Please try again later.');
    header("Location: " . BASE_URL . "auth/login.php");
    exit;
}
