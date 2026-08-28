<?php
/**
 * Circulation Management - List All Borrow Records
 * Library Management System - Phase 4
 */

require_once dirname(__DIR__) . '/includes/auth_check.php';
require_once dirname(__DIR__) . '/includes/fine_helper.php';

// Only Admin and Librarian can view complete circulation history
require_role(['admin', 'librarian']);

// Search & Filter parameters
$search   = isset($_GET['search']) ? trim($_GET['search']) : '';
$status   = isset($_GET['status']) ? trim($_GET['status']) : 'all';
$page     = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$per_page = 10;
$offset   = ($page - 1) * $per_page;

$db = getDBConnection();

// Build Dynamic Query
$where_clauses = [];
$params = [];

if (!empty($search)) {
    $where_clauses[] = "(u.full_name LIKE :s1 OR mp.member_code LIKE :s2 OR b.title LIKE :s3 OR b.accession_number LIKE :s4)";
    $term = '%' . $search . '%';
    $params[':s1'] = $term;
    $params[':s2'] = $term;
    $params[':s3'] = $term;
    $params[':s4'] = $term;
}

if ($status === 'borrowed') {
    $where_clauses[] = "(br.status = 'borrowed' AND br.due_date >= CURRENT_DATE)";
} elseif ($status === 'overdue') {
    $where_clauses[] = "(br.status = 'borrowed' AND br.due_date < CURRENT_DATE)";
} elseif ($status === 'returned') {
    $where_clauses[] = "br.status = 'returned'";
}

$where_sql = !empty($where_clauses) ? 'WHERE ' . implode(' AND ', $where_clauses) : '';

try {
    // Count total matching records for pagination
    $count_sql = "
        SELECT COUNT(*) AS total
        FROM borrow_records br
        INNER JOIN books b ON br.book_id = b.id
        INNER JOIN users u ON br.member_id = u.id
        LEFT JOIN member_profiles mp ON u.id = mp.user_id
        {$where_sql}
    ";
    $count_stmt = $db->prepare($count_sql);
    foreach ($params as $key => $val) {
        $count_stmt->bindValue($key, $val);
    }
    $count_stmt->execute();
    $total_records = (int)$count_stmt->fetch()['total'];
    $total_pages = ceil($total_records / $per_page);

    // Fetch paginated circulation rows
    $data_sql = "
        SELECT br.id, br.book_id, br.member_id, br.issue_date, br.due_date, br.return_date,
               br.fine_amount, br.fine_per_day, br.status,
               b.title AS book_title, b.accession_number,
               u.full_name AS member_name, mp.member_code,
               issuer.full_name AS issuer_name,
               COALESCE(fp.total_paid, 0) AS total_paid
        FROM borrow_records br
        INNER JOIN books b ON br.book_id = b.id
        INNER JOIN users u ON br.member_id = u.id
        LEFT JOIN member_profiles mp ON u.id = mp.user_id
        INNER JOIN users issuer ON br.issued_by = issuer.id
        LEFT JOIN (
            SELECT borrow_id, SUM(amount_paid) AS total_paid
            FROM fine_payments
            GROUP BY borrow_id
        ) fp ON br.id = fp.borrow_id
        {$where_sql}
        ORDER BY br.id DESC
        LIMIT :limit OFFSET :offset
    ";

    $data_stmt = $db->prepare($data_sql);
    foreach ($params as $key => $val) {
        $data_stmt->bindValue($key, $val);
    }
    $data_stmt->bindValue(':limit', (int)$per_page, PDO::PARAM_INT);
    $data_stmt->bindValue(':offset', (int)$offset, PDO::PARAM_INT);
    $data_stmt->execute();
    $records = $data_stmt->fetchAll();

} catch (PDOException $e) {
    set_flash('error', 'Error retrieving circulation records.');
    $records = [];
    $total_records = 0;
    $total_pages = 0;
}

$today = date('Y-m-d');
$page_title = "Circulation Records";
require_once dirname(__DIR__) . '/includes/header.php';
?>

<!-- Page Header -->
<div class="page-header">
    <div>
        <h1 class="page-title">Circulation Records</h1>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb text-muted">
                <li class="breadcrumb-item"><a href="<?php echo BASE_URL; ?>dashboard/index.php" class="text-decoration-none">Dashboard</a></li>
                <li class="breadcrumb-item active" aria-current="page">Circulation</li>
            </ol>
        </nav>
    </div>
    <div class="d-flex gap-2">
        <a href="<?php echo BASE_URL; ?>borrow/issue_book.php" class="btn btn-primary btn-sm px-3">
            <i class="bi bi-journal-arrow-up me-1"></i>Issue Book
        </a>
        <a href="<?php echo BASE_URL; ?>borrow/return_book.php" class="btn btn-outline-secondary btn-sm px-3">
            <i class="bi bi-journal-arrow-down me-1"></i>Return Book
        </a>
    </div>
</div>

<!-- Search & Status Filter Card -->
<div class="card border shadow-sm mb-4">
    <div class="card-body p-3">
        <form method="GET" action="<?php echo BASE_URL; ?>borrow/list_borrowed.php" class="row g-2 align-items-center">
            <div class="col-md-5">
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-light text-muted"><i class="bi bi-search"></i></span>
                    <input type="text" name="search" class="form-control" placeholder="Search by member name/code or book title/accession..." value="<?php echo sanitize($search); ?>">
                </div>
            </div>

            <div class="col-md-4 col-lg-3">
                <select name="status" class="form-select form-select-sm">
                    <option value="all" <?php echo ($status === 'all') ? 'selected' : ''; ?>>All Loan Statuses</option>
                    <option value="borrowed" <?php echo ($status === 'borrowed') ? 'selected' : ''; ?>>Currently Borrowed (On Time)</option>
                    <option value="overdue" <?php echo ($status === 'overdue') ? 'selected' : ''; ?>>Currently Overdue</option>
                    <option value="returned" <?php echo ($status === 'returned') ? 'selected' : ''; ?>>Returned Books</option>
                </select>
            </div>

            <div class="col-auto">
                <button type="submit" class="btn btn-secondary btn-sm px-3">Filter</button>
                <?php if (!empty($search) || $status !== 'all'): ?>
                    <a href="<?php echo BASE_URL; ?>borrow/list_borrowed.php" class="btn btn-outline-secondary btn-sm ms-1">Reset</a>
                <?php endif; ?>
            </div>

            <div class="col text-md-end text-muted small mt-2 mt-md-0">
                Found <strong><?php echo $total_records; ?></strong> record(s)
            </div>
        </form>
    </div>
</div>

<!-- Circulation Records Table -->
<div class="card border shadow-sm">
    <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
        <h5 class="card-title fw-bold mb-0 text-dark">
            <i class="bi bi-arrow-left-right me-2 text-muted"></i>Book Loans & Returns History
        </h5>
        <?php if ($total_pages > 1): ?>
            <span class="text-muted small">Page <?php echo $page; ?> of <?php echo $total_pages; ?></span>
        <?php endif; ?>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light text-secondary small text-uppercase" style="letter-spacing: 0.05em;">
                    <tr>
                        <th class="ps-4" style="width: 70px;">#</th>
                        <th style="min-width: 200px;">Member</th>
                        <th style="min-width: 220px;">Book Title</th>
                        <th style="min-width: 120px;">Issue Date</th>
                        <th style="min-width: 120px;">Due Date</th>
                        <th style="min-width: 120px;">Return Date</th>
                        <th class="text-center" style="width: 130px;">Loan Status</th>
                        <th class="text-end" style="width: 100px;">Fine</th>
                        <th class="text-center" style="width: 110px;">Payment Status</th>
                        <th class="text-end pe-4" style="width: 100px;">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($records)): ?>
                        <tr>
                            <td colspan="10" class="text-center py-5 text-muted">
                                <i class="bi bi-inbox fs-1 d-block mb-2 text-secondary"></i>
                                <?php if (!empty($search) || $status !== 'all'): ?>
                                    No circulation records matched your search/filter criteria.
                                <?php else: ?>
                                    No book loan records in the system yet.
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($records as $r): ?>
                            <?php
                                // Compute dynamic status
                                $is_returned = ($r['status'] === 'returned');
                                $is_overdue  = (!$is_returned && $r['due_date'] < $today);
                                
                                if ($is_returned) {
                                    $status_badge = '<span class="badge bg-secondary bg-opacity-10 text-secondary border border-secondary border-opacity-25 px-2 py-1">Returned</span>';
                                } elseif ($is_overdue) {
                                    $dueDateObj = new DateTime($r['due_date']);
                                    $todayObj   = new DateTime($today);
                                    $lateDays   = $todayObj->diff($dueDateObj)->days;
                                    $status_badge = '<span class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25 px-2 py-1">Overdue (' . $lateDays . 'd)</span>';
                                } else {
                                    $status_badge = '<span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 px-2 py-1">Borrowed</span>';
                                }

                                $fine_status = calculate_fine_status($r['fine_amount'], $r['total_paid']);
                            ?>
                            <tr>
                                <td class="ps-4 text-muted fw-semibold"><?php echo (int)$r['id']; ?></td>
                                <td>
                                    <a href="<?php echo BASE_URL; ?>members/view_member.php?id=<?php echo (int)$r['member_id']; ?>" class="text-decoration-none fw-bold text-dark d-block">
                                        <?php echo sanitize($r['member_name']); ?>
                                    </a>
                                    <span class="badge bg-light text-muted border font-monospace"><?php echo sanitize($r['member_code'] ?? 'ID #' . $r['member_id']); ?></span>
                                </td>
                                <td>
                                    <a href="<?php echo BASE_URL; ?>books/view_book.php?id=<?php echo (int)$r['book_id']; ?>" class="text-decoration-none fw-bold text-dark d-block">
                                        <?php echo sanitize($r['book_title']); ?>
                                    </a>
                                    <span class="text-muted small font-monospace"><?php echo sanitize($r['accession_number']); ?></span>
                                </td>
                                <td class="text-muted small">
                                    <?php echo date('M d, Y', strtotime($r['issue_date'])); ?>
                                    <span class="d-block text-secondary" style="font-size: 0.7rem;">By <?php echo sanitize($r['issuer_name']); ?></span>
                                </td>
                                <td class="small <?php echo ($is_overdue) ? 'text-danger fw-bold' : 'text-muted'; ?>">
                                    <?php echo date('M d, Y', strtotime($r['due_date'])); ?>
                                </td>
                                <td class="text-muted small">
                                    <?php echo !empty($r['return_date']) ? date('M d, Y', strtotime($r['return_date'])) : '<span class="text-secondary fst-italic">—</span>'; ?>
                                </td>
                                <td class="text-center">
                                    <?php echo $status_badge; ?>
                                </td>
                                <td class="text-end fw-semibold <?php echo ((float)$r['fine_amount'] > 0) ? 'text-danger' : 'text-muted'; ?>">
                                    $<?php echo number_format((float)$r['fine_amount'], 2); ?>
                                </td>
                                <td class="text-center">
                                    <?php echo render_fine_status_badge($fine_status['status']); ?>
                                </td>
                                <td class="text-end pe-4">
                                    <?php if (!$is_returned): ?>
                                        <a href="<?php echo BASE_URL; ?>borrow/return_book.php?record_id=<?php echo (int)$r['id']; ?>" class="btn btn-outline-primary btn-sm" title="Process Return">
                                            Return
                                        </a>
                                    <?php else: ?>
                                        <span class="text-muted small"><i class="bi bi-check-all text-secondary"></i></span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Pagination Controls -->
    <?php if ($total_pages > 1): ?>
        <div class="card-footer bg-white d-flex justify-content-between align-items-center py-3">
            <div class="text-muted small">
                Showing <?php echo min($total_records, $offset + 1); ?> to <?php echo min($total_records, $offset + $per_page); ?> of <?php echo $total_records; ?> records
            </div>
            <nav aria-label="Circulation pagination">
                <ul class="pagination pagination-sm mb-0">
                    <li class="page-item <?php echo ($page <= 1) ? 'disabled' : ''; ?>">
                        <a class="page-link" href="<?php echo BASE_URL; ?>borrow/list_borrowed.php?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo urlencode($status); ?>">
                            &laquo; Prev
                        </a>
                    </li>

                    <?php for ($p = 1; $p <= $total_pages; $p++): ?>
                        <li class="page-item <?php echo ($p === $page) ? 'active' : ''; ?>">
                            <a class="page-link" href="<?php echo BASE_URL; ?>borrow/list_borrowed.php?page=<?php echo $p; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo urlencode($status); ?>">
                                <?php echo $p; ?>
                            </a>
                        </li>
                    <?php endfor; ?>

                    <li class="page-item <?php echo ($page >= $total_pages) ? 'disabled' : ''; ?>">
                        <a class="page-link" href="<?php echo BASE_URL; ?>borrow/list_borrowed.php?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo urlencode($status); ?>">
                            Next &raquo;
                        </a>
                    </li>
                </ul>
            </nav>
        </div>
    <?php endif; ?>
</div>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
