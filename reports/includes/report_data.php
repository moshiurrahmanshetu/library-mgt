<?php
/**
 * Centralized Report Data Provider
 * Library Management System - Phase 6
 */

require_once dirname(dirname(__DIR__)) . '/includes/fine_helper.php';

/**
 * Validates a YYYY-MM-DD date string.
 *
 * @param string $date
 * @return bool
 */
function is_valid_report_date($date) {
    if (empty($date)) return false;
    $d = DateTime::createFromFormat('Y-m-d', $date);
    return $d && $d->format('Y-m-d') === $date;
}

/**
 * Fetch report metadata and dataset.
 *
 * @param string $type
 * @param string|null $from_date
 * @param string|null $to_date
 * @param PDO $db
 * @return array ['title' => string, 'headers' => array, 'rows' => array]
 */
function get_report_dataset($type, $from_date, $to_date, $db) {
    $valid_from = is_valid_report_date($from_date) ? $from_date : null;
    $valid_to   = is_valid_report_date($to_date) ? $to_date : null;
    $today      = date('Y-m-d');

    switch ($type) {
        // ----------------------------------------------------------------------
        // 1. Book Inventory Report
        // ----------------------------------------------------------------------
        case 'book_report':
            $where = [];
            $params = [];
            if ($valid_from) {
                $where[] = "DATE(b.created_at) >= :from_date";
                $params[':from_date'] = $valid_from;
            }
            if ($valid_to) {
                $where[] = "DATE(b.created_at) <= :to_date";
                $params[':to_date'] = $valid_to;
            }
            $where_sql = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

            $stmt = $db->prepare("
                SELECT b.accession_number, b.title, b.author, c.category_name,
                       b.total_copies, b.available_copies, b.shelf_location, b.status,
                       DATE(b.created_at) AS date_added
                FROM books b
                INNER JOIN categories c ON b.category_id = c.id
                {$where_sql}
                ORDER BY b.id DESC
            ");
            $stmt->execute($params);
            $raw_rows = $stmt->fetchAll();

            $formatted_rows = array_map(function($r) {
                return [
                    $r['accession_number'],
                    $r['title'],
                    $r['author'],
                    $r['category_name'],
                    $r['total_copies'],
                    $r['available_copies'],
                    $r['shelf_location'] ?: '—',
                    ucfirst($r['status']),
                    date('M d, Y', strtotime($r['date_added']))
                ];
            }, $raw_rows);

            return [
                'title'   => 'Book Inventory & Catalog Report',
                'headers' => ['Accession No', 'Book Title', 'Author', 'Category', 'Total Copies', 'Available', 'Shelf', 'Status', 'Date Added'],
                'raw'     => $raw_rows,
                'rows'    => $formatted_rows
            ];

        // ----------------------------------------------------------------------
        // 2. Issued Books Report
        // ----------------------------------------------------------------------
        case 'issued_book_report':
            $where = [];
            $params = [];
            if ($valid_from) {
                $where[] = "br.issue_date >= :from_date";
                $params[':from_date'] = $valid_from;
            }
            if ($valid_to) {
                $where[] = "br.issue_date <= :to_date";
                $params[':to_date'] = $valid_to;
            }
            $where_sql = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

            $stmt = $db->prepare("
                SELECT br.id, b.title AS book_title, b.accession_number,
                       u.full_name AS member_name, mp.member_code,
                       issuer.full_name AS issuer_name,
                       br.issue_date, br.due_date, br.return_date, br.status
                FROM borrow_records br
                INNER JOIN books b ON br.book_id = b.id
                INNER JOIN users u ON br.member_id = u.id
                LEFT JOIN member_profiles mp ON u.id = mp.user_id
                INNER JOIN users issuer ON br.issued_by = issuer.id
                {$where_sql}
                ORDER BY br.issue_date DESC, br.id DESC
            ");
            $stmt->execute($params);
            $raw_rows = $stmt->fetchAll();

            $formatted_rows = array_map(function($r) use ($today) {
                $is_overdue = ($r['status'] === 'borrowed' && $r['due_date'] < $today);
                $status_label = ($r['status'] === 'returned') ? 'Returned' : ($is_overdue ? 'Overdue' : 'Borrowed');

                return [
                    '#' . $r['id'],
                    $r['book_title'] . ' [' . $r['accession_number'] . ']',
                    $r['member_name'] . ' (' . ($r['member_code'] ?: 'ID #' . $r['id']) . ')',
                    $r['issuer_name'],
                    date('M d, Y', strtotime($r['issue_date'])),
                    date('M d, Y', strtotime($r['due_date'])),
                    $status_label
                ];
            }, $raw_rows);

            return [
                'title'   => 'Issued Book Loans Report',
                'headers' => ['Loan #', 'Book Title & Accession', 'Borrower (Member)', 'Issued By', 'Issue Date', 'Due Date', 'Status'],
                'raw'     => $raw_rows,
                'rows'    => $formatted_rows
            ];

        // ----------------------------------------------------------------------
        // 3. Returned Books Report
        // ----------------------------------------------------------------------
        case 'returned_book_report':
            $where = ["br.status = 'returned'", "br.return_date IS NOT NULL"];
            $params = [];
            if ($valid_from) {
                $where[] = "br.return_date >= :from_date";
                $params[':from_date'] = $valid_from;
            }
            if ($valid_to) {
                $where[] = "br.return_date <= :to_date";
                $params[':to_date'] = $valid_to;
            }
            $where_sql = 'WHERE ' . implode(' AND ', $where);

            $stmt = $db->prepare("
                SELECT br.id, b.title AS book_title, b.accession_number,
                       u.full_name AS member_name, mp.member_code,
                       br.issue_date, br.due_date, br.return_date, br.fine_amount
                FROM borrow_records br
                INNER JOIN books b ON br.book_id = b.id
                INNER JOIN users u ON br.member_id = u.id
                LEFT JOIN member_profiles mp ON u.id = mp.user_id
                {$where_sql}
                ORDER BY br.return_date DESC, br.id DESC
            ");
            $stmt->execute($params);
            $raw_rows = $stmt->fetchAll();

            $formatted_rows = array_map(function($r) {
                $dueObj = new DateTime($r['due_date']);
                $retObj = new DateTime($r['return_date']);
                $late_days = ($retObj > $dueObj) ? $retObj->diff($dueObj)->days : 0;

                return [
                    '#' . $r['id'],
                    $r['book_title'],
                    $r['member_name'] . ' (' . ($r['member_code'] ?: 'ID #' . $r['id']) . ')',
                    date('M d, Y', strtotime($r['issue_date'])),
                    date('M d, Y', strtotime($r['due_date'])),
                    date('M d, Y', strtotime($r['return_date'])),
                    $late_days > 0 ? $late_days . ' day(s)' : 'On Time',
                    '$' . number_format((float)$r['fine_amount'], 2)
                ];
            }, $raw_rows);

            return [
                'title'   => 'Returned Books & Late Submissions Report',
                'headers' => ['Loan #', 'Book Title', 'Borrower (Member)', 'Issue Date', 'Due Date', 'Returned Date', 'Late Days', 'Fine Incurred'],
                'raw'     => $raw_rows,
                'rows'    => $formatted_rows
            ];

        // ----------------------------------------------------------------------
        // 4. Overdue Books Report
        // ----------------------------------------------------------------------
        case 'overdue_book_report':
            $where = ["br.status = 'borrowed'", "br.due_date < CURRENT_DATE"];
            $params = [];
            if ($valid_from) {
                $where[] = "br.due_date >= :from_date";
                $params[':from_date'] = $valid_from;
            }
            if ($valid_to) {
                $where[] = "br.due_date <= :to_date";
                $params[':to_date'] = $valid_to;
            }
            $where_sql = 'WHERE ' . implode(' AND ', $where);

            $stmt = $db->prepare("
                SELECT br.id, b.title AS book_title, b.accession_number,
                       u.full_name AS member_name, u.email AS member_email, u.phone AS member_phone, mp.member_code,
                       br.issue_date, br.due_date, br.fine_per_day
                FROM borrow_records br
                INNER JOIN books b ON br.book_id = b.id
                INNER JOIN users u ON br.member_id = u.id
                LEFT JOIN member_profiles mp ON u.id = mp.user_id
                {$where_sql}
                ORDER BY br.due_date ASC
            ");
            $stmt->execute($params);
            $raw_rows = $stmt->fetchAll();

            $formatted_rows = array_map(function($r) use ($today) {
                $dueObj = new DateTime($r['due_date']);
                $todayObj = new DateTime($today);
                $late_days = $todayObj->diff($dueObj)->days;
                $est_fine = $late_days * (float)$r['fine_per_day'];

                return [
                    '#' . $r['id'],
                    $r['book_title'] . ' [' . $r['accession_number'] . ']',
                    $r['member_name'] . ' (' . ($r['member_code'] ?: 'ID #' . $r['id']) . ')',
                    $r['member_email'] . ($r['member_phone'] ? ' | ' . $r['member_phone'] : ''),
                    date('M d, Y', strtotime($r['issue_date'])),
                    date('M d, Y', strtotime($r['due_date'])),
                    $late_days . ' day(s)',
                    '$' . number_format($est_fine, 2)
                ];
            }, $raw_rows);

            return [
                'title'   => 'Overdue Books & Delinquency Report',
                'headers' => ['Loan #', 'Book Title & Accession', 'Member Name', 'Contact Info', 'Issue Date', 'Due Date', 'Days Overdue', 'Estimated Fine'],
                'raw'     => $raw_rows,
                'rows'    => $formatted_rows
            ];

        // ----------------------------------------------------------------------
        // 5. Fine & Payments Financial Report
        // ----------------------------------------------------------------------
        case 'fine_report':
            $where = ["br.fine_amount > 0"];
            $params = [];
            if ($valid_from) {
                $where[] = "COALESCE(br.return_date, br.issue_date) >= :from_date";
                $params[':from_date'] = $valid_from;
            }
            if ($valid_to) {
                $where[] = "COALESCE(br.return_date, br.issue_date) <= :to_date";
                $params[':to_date'] = $valid_to;
            }
            $where_sql = 'WHERE ' . implode(' AND ', $where);

            $stmt = $db->prepare("
                SELECT br.id AS borrow_id, b.title AS book_title, b.accession_number,
                       u.full_name AS member_name, mp.member_code,
                       br.issue_date, br.due_date, br.return_date, br.fine_amount,
                       COALESCE(SUM(fp.amount_paid), 0) AS total_paid
                FROM borrow_records br
                INNER JOIN books b ON br.book_id = b.id
                INNER JOIN users u ON br.member_id = u.id
                LEFT JOIN member_profiles mp ON u.id = mp.user_id
                LEFT JOIN fine_payments fp ON br.id = fp.borrow_id
                {$where_sql}
                GROUP BY br.id
                ORDER BY br.id DESC
            ");
            $stmt->execute($params);
            $raw_rows = $stmt->fetchAll();

            $formatted_rows = array_map(function($r) {
                $calc = calculate_fine_status($r['fine_amount'], $r['total_paid']);

                return [
                    '#' . $r['borrow_id'],
                    $r['book_title'],
                    $r['member_name'] . ' (' . ($r['member_code'] ?: 'ID #' . $r['borrow_id']) . ')',
                    !empty($r['return_date']) ? date('M d, Y', strtotime($r['return_date'])) : 'Unreturned',
                    '$' . number_format($calc['fine'], 2),
                    '$' . number_format($calc['paid'], 2),
                    '$' . number_format($calc['due'], 2),
                    $calc['label']
                ];
            }, $raw_rows);

            return [
                'title'   => 'Fine Assessments & Payments Financial Report',
                'headers' => ['Loan #', 'Book Title', 'Borrower (Member)', 'Returned Date', 'Total Fine', 'Amount Paid', 'Balance Due', 'Payment Status'],
                'raw'     => $raw_rows,
                'rows'    => $formatted_rows
            ];

        // ----------------------------------------------------------------------
        // 6. Member Registry Report
        // ----------------------------------------------------------------------
        case 'member_report':
        default:
            $where = ["r.role_name = 'member'"];
            $params = [];
            if ($valid_from) {
                $where[] = "DATE(COALESCE(mp.membership_date, u.created_at)) >= :from_date";
                $params[':from_date'] = $valid_from;
            }
            if ($valid_to) {
                $where[] = "DATE(COALESCE(mp.membership_date, u.created_at)) <= :to_date";
                $params[':to_date'] = $valid_to;
            }
            $where_sql = 'WHERE ' . implode(' AND ', $where);

            $stmt = $db->prepare("
                SELECT u.id, u.full_name, u.email, u.phone, u.status,
                       COALESCE(mp.member_code, CONCAT('ID #', u.id)) AS member_code,
                       COALESCE(mp.membership_date, u.created_at) AS reg_date,
                       COUNT(br.id) AS total_borrows
                FROM users u
                INNER JOIN roles r ON u.role_id = r.id
                LEFT JOIN member_profiles mp ON u.id = mp.user_id
                LEFT JOIN borrow_records br ON u.id = br.member_id
                {$where_sql}
                GROUP BY u.id
                ORDER BY u.id DESC
            ");
            $stmt->execute($params);
            $raw_rows = $stmt->fetchAll();

            $formatted_rows = array_map(function($r) {
                return [
                    $r['member_code'],
                    $r['full_name'],
                    $r['email'],
                    $r['phone'] ?: '—',
                    ucfirst($r['status']),
                    date('M d, Y', strtotime($r['reg_date'])),
                    $r['total_borrows'] . ' book(s)'
                ];
            }, $raw_rows);

            return [
                'title'   => 'Member Registry & Borrowing Activity Report',
                'headers' => ['Member Code', 'Full Name', 'Email Address', 'Phone Number', 'Status', 'Registered Date', 'Lifetime Loans'],
                'raw'     => $raw_rows,
                'rows'    => $formatted_rows
            ];
    }
}
