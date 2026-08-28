<?php
/**
 * Role Administration - Delete Role Handler
 * Library Management System - Phase 7
 */

require_once dirname(__DIR__) . '/includes/auth_check.php';

// Strict Admin-Only Access Control
require_role(['admin']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    set_flash('error', 'Invalid request method.');
    header("Location: " . BASE_URL . "roles/list_roles.php");
    exit;
}

$role_id = isset($_POST['role_id']) ? (int)$_POST['role_id'] : 0;

if ($role_id <= 0) {
    set_flash('error', 'Invalid role specified for deletion.');
    header("Location: " . BASE_URL . "roles/list_roles.php");
    exit;
}

$db = getDBConnection();
$core_roles = ['admin', 'librarian', 'member'];

try {
    // Fetch role details
    $stmt = $db->prepare("SELECT id, role_name FROM roles WHERE id = :id LIMIT 1");
    $stmt->execute([':id' => $role_id]);
    $role = $stmt->fetch();

    if (!$role) {
        set_flash('error', 'Role record not found.');
        header("Location: " . BASE_URL . "roles/list_roles.php");
        exit;
    }

    $role_name_clean = strtolower($role['role_name']);

    // Safety Guard 1: Core System Roles cannot be deleted
    if (in_array($role_name_clean, $core_roles, true)) {
        set_flash('error', "Security Restriction: The core system role '{$role['role_name']}' cannot be deleted as it is integral to application authorization.");
        header("Location: " . BASE_URL . "roles/list_roles.php");
        exit;
    }

    // Safety Guard 2: Cannot delete a role that currently has assigned users
    $user_count_stmt = $db->prepare("SELECT COUNT(*) AS total FROM users WHERE role_id = :role_id");
    $user_count_stmt->execute([':role_id' => $role_id]);
    $assigned_users = (int)$user_count_stmt->fetch()['total'];

    if ($assigned_users > 0) {
        set_flash('error', "Cannot delete role '{$role['role_name']}' because {$assigned_users} user account(s) are currently assigned to this role. Please reassign those users first.");
        header("Location: " . BASE_URL . "roles/list_roles.php");
        exit;
    }

    // Execute deletion (FK ON DELETE CASCADE will automatically clean up role_permissions pivot rows)
    $del_stmt = $db->prepare("DELETE FROM roles WHERE id = :id");
    $del_stmt->execute([':id' => $role_id]);

    set_flash('success', "Role '{$role['role_name']}' and its associated permission mappings were successfully deleted.");
    header("Location: " . BASE_URL . "roles/list_roles.php");
    exit;

} catch (PDOException $e) {
    set_flash('error', 'Database error deleting role: ' . $e->getMessage());
    header("Location: " . BASE_URL . "roles/list_roles.php");
    exit;
}
