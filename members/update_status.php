<?php
/**
 * Member Management - Update Member Status Handler
 * Library Management System - Phase 3
 */

require_once dirname(__DIR__) . '/includes/auth_check.php';

// Only Admin and Librarian can update member status
require_role(['admin', 'librarian']);

// POST-only action
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: " . BASE_URL . "members/list_members.php");
    exit;
}

$user_id    = isset($_POST['user_id']) ? (int)$_POST['user_id'] : 0;
$new_status = isset($_POST['status']) ? trim($_POST['status']) : '';
$return_url = isset($_POST['return_url']) ? trim($_POST['return_url']) : '';

if ($user_id <= 0 || !in_array($new_status, ['active', 'inactive', 'blocked'], true)) {
    set_flash('error', 'Invalid parameters provided for status update.');
    header("Location: " . BASE_URL . "members/list_members.php");
    exit;
}

try {
    $db = getDBConnection();

    // Verify member existence and role
    $stmt = $db->prepare("
        SELECT u.id, u.full_name, r.role_name 
        FROM users u
        INNER JOIN roles r ON u.role_id = r.id
        WHERE u.id = :id AND r.role_name = 'member'
        LIMIT 1
    ");
    $stmt->execute([':id' => $user_id]);
    $member = $stmt->fetch();

    if (!$member) {
        set_flash('error', 'Member account not found or cannot be modified.');
        header("Location: " . BASE_URL . "members/list_members.php");
        exit;
    }

    // Update status in `users` table
    $update_stmt = $db->prepare("UPDATE users SET status = :status WHERE id = :id");
    $update_stmt->execute([
        ':status' => $new_status,
        ':id'     => $user_id
    ]);

    set_flash('success', "Status for member '" . sanitize($member['full_name']) . "' has been updated to '" . ucfirst(sanitize($new_status)) . "'.");

    if (!empty($return_url) && !preg_match('#^https?://#i', $return_url)) {
        header("Location: " . BASE_URL . ltrim($return_url, '/'));
    } else {
        header("Location: " . BASE_URL . "members/list_members.php");
    }
    exit;

} catch (PDOException $e) {
    set_flash('error', 'A database error occurred while updating member status.');
    header("Location: " . BASE_URL . "members/list_members.php");
    exit;
}
