<?php
/**
 * AJAX Live Search Endpoint for Circulation Operations
 * Library Management System - Phase 4
 */

require_once dirname(__DIR__) . '/includes/auth_check.php';

// Only Admin and Librarian can perform search queries
if (!is_logged_in() || !in_array(strtolower($_SESSION['role'] ?? ''), ['admin', 'librarian'], true)) {
    header('Content-Type: application/json');
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

header('Content-Type: application/json; charset=utf-8');

$action = isset($_GET['action']) ? trim($_GET['action']) : '';
$term   = isset($_GET['q']) ? trim($_GET['q']) : '';

$db = getDBConnection();

try {
    // --------------------------------------------------------------------------
    // 1. Search Active Members
    // --------------------------------------------------------------------------
    if ($action === 'search_members') {
        $stmt = $db->prepare("
            SELECT u.id, u.full_name, u.email, u.phone, u.avatar, mp.member_code
            FROM users u
            INNER JOIN roles r ON u.role_id = r.id
            LEFT JOIN member_profiles mp ON u.id = mp.user_id
            WHERE r.role_name = 'member'
              AND u.status = 'active'
              AND (u.full_name LIKE :term OR u.email LIKE :term OR u.phone LIKE :term OR mp.member_code LIKE :term)
            ORDER BY u.full_name ASC
            LIMIT 10
        ");
        $stmt->execute([':term' => '%' . $term . '%']);
        $members = $stmt->fetchAll();

        echo json_encode(['success' => true, 'data' => $members]);
        exit;
    }

    // --------------------------------------------------------------------------
    // 2. Search Available Books (available_copies > 0)
    // --------------------------------------------------------------------------
    if ($action === 'search_books') {
        $stmt = $db->prepare("
            SELECT b.id, b.accession_number, b.isbn, b.title, b.author,
                   b.shelf_location, b.available_copies, b.total_copies, c.category_name
            FROM books b
            INNER JOIN categories c ON b.category_id = c.id
            WHERE b.available_copies > 0
              AND b.status = 'available'
              AND (b.title LIKE :term OR b.author LIKE :term OR b.isbn LIKE :term OR b.accession_number LIKE :term)
            ORDER BY b.title ASC
            LIMIT 10
        ");
        $stmt->execute([':term' => '%' . $term . '%']);
        $books = $stmt->fetchAll();

        echo json_encode(['success' => true, 'data' => $books]);
        exit;
    }

    // --------------------------------------------------------------------------
    // 3. Search Active Borrow Records (status = 'borrowed')
    // --------------------------------------------------------------------------
    if ($action === 'search_borrows') {
        $stmt = $db->prepare("
            SELECT br.id, br.book_id, br.member_id, br.issue_date, br.due_date, br.fine_per_day,
                   b.title AS book_title, b.accession_number,
                   u.full_name AS member_name, u.email AS member_email, mp.member_code
            FROM borrow_records br
            INNER JOIN books b ON br.book_id = b.id
            INNER JOIN users u ON br.member_id = u.id
            LEFT JOIN member_profiles mp ON u.id = mp.user_id
            WHERE br.status = 'borrowed'
              AND (u.full_name LIKE :term OR mp.member_code LIKE :term OR b.title LIKE :term OR b.accession_number LIKE :term OR br.id = :exact_id)
            ORDER BY br.due_date ASC
            LIMIT 10
        ");
        $exact_id = is_numeric($term) ? (int)$term : 0;
        $stmt->execute([':term' => '%' . $term . '%', ':exact_id' => $exact_id]);
        $borrows = $stmt->fetchAll();

        $today = new DateTime();
        $formatted_borrows = array_map(function($record) use ($today) {
            $dueDate = new DateTime($record['due_date']);
            $isOverdue = ($today > $dueDate);
            $lateDays = $isOverdue ? $today->diff($dueDate)->days : 0;
            $estimatedFine = $lateDays * (float)$record['fine_per_day'];

            $record['is_overdue'] = $isOverdue;
            $record['late_days'] = $lateDays;
            $record['estimated_fine'] = number_format($estimatedFine, 2);
            return $record;
        }, $borrows);

        echo json_encode(['success' => true, 'data' => $formatted_borrows]);
        exit;
    }

    echo json_encode(['success' => false, 'message' => 'Invalid search action specified.']);
    exit;

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database query failure.']);
    exit;
}
