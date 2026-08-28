<?php
/**
 * Book Management - Delete Book Handler
 * Library Management System - Phase 2
 */

require_once dirname(__DIR__) . '/includes/auth_check.php';

// Only Admin and Librarian can delete books
require_role(['admin', 'librarian']);

// POST-only action
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: " . BASE_URL . "books/list_books.php");
    exit;
}

$book_id = isset($_POST['id']) ? (int)$_POST['id'] : 0;

if ($book_id <= 0) {
    set_flash('error', 'Invalid book ID specified for deletion.');
    header("Location: " . BASE_URL . "books/list_books.php");
    exit;
}

try {
    $db = getDBConnection();

    // Check if book exists
    $stmt = $db->prepare("SELECT id, title, total_copies, available_copies FROM books WHERE id = :id LIMIT 1");
    $stmt->execute([':id' => $book_id]);
    $book = $stmt->fetch();

    if (!$book) {
        set_flash('error', 'Book not found in the catalog.');
        header("Location: " . BASE_URL . "books/list_books.php");
        exit;
    }

    // Check if any copies are currently issued
    $issued_copies = (int)$book['total_copies'] - (int)$book['available_copies'];
    if ($issued_copies > 0) {
        set_flash('error', "Cannot delete book '" . sanitize($book['title']) . "' because {$issued_copies} copy(ies) are currently issued/borrowed.");
        header("Location: " . BASE_URL . "books/list_books.php");
        exit;
    }

    // =========================================================================
    // TODO (Phase 4): Integrate with borrow_records table
    // When circulation/borrow records table is added in Phase 4, ensure no active
    // unreturned records exist before allowing hard delete:
    // $borrow_check = $db->prepare("SELECT COUNT(*) FROM borrow_records WHERE book_id = :id AND status = 'issued'");
    // =========================================================================

    // Delete the book record
    $delete_stmt = $db->prepare("DELETE FROM books WHERE id = :id");
    $delete_stmt->execute([':id' => $book_id]);

    set_flash('success', "Book '" . sanitize($book['title']) . "' has been removed from the catalog.");
    header("Location: " . BASE_URL . "books/list_books.php");
    exit;

} catch (PDOException $e) {
    set_flash('error', 'A database error occurred while trying to delete the book.');
    header("Location: " . BASE_URL . "books/list_books.php");
    exit;
}
