<?php
/**
 * Category Management - Delete Category Handler
 * Library Management System - Phase 2
 */

require_once dirname(__DIR__) . '/includes/auth_check.php';

// Only Admin and Librarian can delete categories
require_role(['admin', 'librarian']);

// POST-only action
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: " . BASE_URL . "categories/list_categories.php");
    exit;
}

$category_id = isset($_POST['id']) ? (int)$_POST['id'] : 0;

if ($category_id <= 0) {
    set_flash('error', 'Invalid category ID provided for deletion.');
    header("Location: " . BASE_URL . "categories/list_categories.php");
    exit;
}

try {
    $db = getDBConnection();

    // Check if category exists
    $stmt = $db->prepare("SELECT id, category_name FROM categories WHERE id = :id LIMIT 1");
    $stmt->execute([':id' => $category_id]);
    $category = $stmt->fetch();

    if (!$category) {
        set_flash('error', 'Category not found.');
        header("Location: " . BASE_URL . "categories/list_categories.php");
        exit;
    }

    // Check if any books are associated with this category
    $book_check = $db->prepare("SELECT COUNT(*) AS book_count FROM books WHERE category_id = :id");
    $book_check->execute([':id' => $category_id]);
    $result = $book_check->fetch();
    $book_count = $result ? (int)$result['book_count'] : 0;

    if ($book_count > 0) {
        set_flash('error', "Cannot delete category '" . sanitize($category['category_name']) . "' because it contains {$book_count} linked book(s). Please reassign or delete these books first.");
        header("Location: " . BASE_URL . "categories/list_categories.php");
        exit;
    }

    // Delete category
    $delete_stmt = $db->prepare("DELETE FROM categories WHERE id = :id");
    $delete_stmt->execute([':id' => $category_id]);

    set_flash('success', "Category '" . sanitize($category['category_name']) . "' has been deleted successfully.");
    header("Location: " . BASE_URL . "categories/list_categories.php");
    exit;

} catch (PDOException $e) {
    set_flash('error', 'A database error occurred while trying to delete the category.');
    header("Location: " . BASE_URL . "categories/list_categories.php");
    exit;
}
