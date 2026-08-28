<?php
/**
 * User Administration - Delete User Account Handler
 * Library Management System - Phase 7
 */

require_once dirname(__DIR__) . '/includes/auth_check.php';

// Strict Admin-Only Access Control
require_role(['admin']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    set_flash('error', 'Invalid request method.');
    header("Location: " . BASE_URL . "users/list_users.php");
    exit;
}

$user_id = isset($_POST['user_id']) ? (int)$_POST['user_id'] : 0;
$current_admin_id = (int)$_SESSION['user_id'];

if ($user_id <= 0) {
    set_flash('error', 'Invalid user account specified for deletion.');
    header("Location: " . BASE_URL . "users/list_users.php");
    exit;
}

// Safety Guard 1: Cannot delete currently logged-in admin's own account
if ($user_id === $current_admin_id) {
    set_flash('error', 'Security Violation: You cannot delete your own active administrator account.');
    header("Location: " . BASE_URL . "users/list_users.php");
    exit;
}

$db = getDBConnection();

try {
    // Fetch target user and role information
    $stmt = $db->prepare("
        SELECT u.id, u.full_name, u.role_id, r.role_name
        FROM users u
        INNER JOIN roles r ON u.role_id = r.id
        WHERE u.id = :id
        LIMIT 1
    ");
    $stmt->execute([':id' => $user_id]);
    $target_user = $stmt->fetch();

    if (!$target_user) {
        set_flash('error', 'User account not found.');
        header("Location: " . BASE_URL . "users/list_users.php");
        exit;
    }

    // Safety Guard 2: If target user is an Admin, ensure they are not the last remaining admin
    if (strtolower($target_user['role_name']) === 'admin') {
        $admin_role_stmt = $db->query("SELECT id FROM roles WHERE LOWER(role_name) = 'admin' LIMIT 1");
        $admin_role_id = (int)$admin_role_stmt->fetch()['id'];

        $count_stmt = $db->prepare("SELECT COUNT(*) AS total FROM users WHERE role_id = :role_id");
        $count_stmt->execute([':role_id' => $admin_role_id]);
        $total_admins = (int)$count_stmt->fetch()['total'];

        if ($total_admins <= 1) {
            set_flash('error', 'Operation Blocked: Cannot delete the last remaining administrator account in the system.');
            header("Location: " . BASE_URL . "users/list_users.php");
            exit;
        }
    }

    // Check if target user has active borrow records
    $active_borrow_stmt = $db->prepare("SELECT COUNT(*) AS total FROM borrow_records WHERE member_id = :id AND status = 'borrowed'");
    $active_borrow_stmt->execute([':id' => $user_id]);
    $active_borrows = (int)$active_borrow_stmt->fetch()['total'];

    if ($active_borrows > 0) {
        set_flash('error', "Cannot delete user '{$target_user['full_name']}' because they currently have {$active_borrows} unreturned borrowed book(s).");
        header("Location: " . BASE_URL . "users/list_users.php");
        exit;
    }

    // Execute deletion
    $del_stmt = $db->prepare("DELETE FROM users WHERE id = :id");
    $del_stmt->execute([':id' => $user_id]);

    set_flash('success', "User account '{$target_user['full_name']}' was successfully deleted.");
    header("Location: " . BASE_URL . "users/list_users.php");
    exit;

} catch (PDOException $e) {
    set_flash('error', 'Database error deleting user: ' . $e->getMessage());
    header("Location: " . BASE_URL . "users/list_users.php");
    exit;
}
