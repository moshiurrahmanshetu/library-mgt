<?php
/**
 * Fine Management - List All Fines & Payment Balances
 * Library Management System - Phase 5
 */

require_once dirname(__DIR__) . '/includes/auth_check.php';
require_once dirname(__DIR__) . '/includes/fine_helper.php';

// Only Admin and Librarian can access fine management
require_role(['admin', 'librarian']);

// Search & Filter parameters
$search   = isset($_GET['search']) ? trim($_GET['search']) : '';
$status   = isset($_GET['status']) ? trim($_GET['status']) : 'all';
$page     = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$per_page = 10;
$offset   = ($page - 1) * $per_page;

$db = getDBConnection();

try {
    // 1. Fetch all matching fine records
    $sql = "
        SELECT 
            br.id AS borrow_id,
            br.book_id,
            br.member_id,
            br.issue_date,
            br.due_date,
            br.return_date,
            br.fine_amount,
            br.status AS loan_status,
            b.title AS book_title,
            b.accession_number,
            u.full_name AS member_name,
            u.email AS member_email,
            mp.member_code,
            COALESCE(SUM(fp.amount_paid), 0) AS total_paid
        FROM borrow_records br
        INNER JOIN books b ON br.book_id = b.id
        INNER JOIN users u ON br.member_id = u.id
        LEFT JOIN member_profiles mp ON u.id = mp.user_id
        LEFT JOIN fine_payments fp ON br.id = fp.borrow_id
        WHERE br.fine_amount > 0
          AND (
              ? = ''
              OR u.full_name LIKE ?
              OR mp.member_code LIKE ?
              OR b.title LIKE ?
              OR b.accession_number LIKE ?
          )
        GROUP BY br.id
        ORDER BY br.id DESC
    ";

    $stmt = $db->prepare($sql);

    $search_like = '%' . $search . '%';

    $stmt->execute([
        $search,
        $search_like,
        $search_like,
        $search_like,
        $search_like
    ]);

    $all_rows = $stmt->fetchAll(PDO::FETCH_ASSOC);


    // 2. Compute live statuses and apply status filtering
    $filtered_rows = [];
    $total_outstanding_sum = 0.0;
    $total_fines_sum = 0.0;
    $total_collected_sum = 0.0;

    foreach ($all_rows as $row) {
        $fine_info = calculate_fine_status($row['fine_amount'], $row['total_paid']);
        $row['computed'] = $fine_info;

        $total_fines_sum       += $fine_info['fine'];
        $total_collected_sum   += $fine_info['paid'];
        $total_outstanding_sum += $fine_info['due'];

        if ($status === 'all' || $fine_info['status'] === $status) {
            $filtered_rows[] = $row;
        }
    }

    $total_records = count($filtered_rows);
    $total_pages   = ceil($total_records / $per_page);
    $fines         = array_slice($filtered_rows, $offset, $per_page);

} catch (PDOException $e) {
    set_flash('error', 'Error retrieving fine records: ' . $e->getMessage());
    $fines                 = [];
    $total_records         = 0;
    $total_pages           = 0;
    $total_fines_sum       = 0;
    $total_collected_sum   = 0;
    $total_outstanding_sum = 0;
}

$page_title = "Fine Management";
require_once dirname(__DIR__) . '/includes/header.php';
?>

<!-- Page Header -->
<div class="page-header">
    <div>
        <h1 class="page-title">Fine Management</h1>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb text-muted">
                <li class="breadcrumb-item"><a href="<?php echo BASE_URL; ?>dashboard/index.php" class="text-decoration-none">Dashboard</a></li>
                <li class="breadcrumb-item active" aria-current="page">Fines & Payments</li>
            </ol>
        </nav>
    </div>
    <div>
        <a href="<?php echo BASE_URL; ?>borrow/list_borrowed.php" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i>Circulation Records
        </a>
    </div>
</div>

<!-- Overview Metric Cards -->
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card border shadow-sm p-3">
            <div class="d-flex align-items-center gap-3">
                <div class="p-3 rounded-3 bg-light text-dark">
                    <i class="bi bi-cash-coin fs-4"></i>
                </div>
                <div>
                    <div class="small text-muted fw-semibold">Total Fines Incurred</div>
                    <div class="h4 fw-bold mb-0 text-dark">$<?php echo number_format($total_fines_sum, 2); ?></div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card border shadow-sm p-3">
            <div class="d-flex align-items-center gap-3">
                <div class="p-3 rounded-3 bg-light text-success">
                    <i class="bi bi-check2-circle fs-4"></i>
                </div>
                <div>
                    <div class="small text-muted fw-semibold">Total Collected (Paid)</div>
                    <div class="h4 fw-bold mb-0 text-success">$<?php echo number_format($total_collected_sum, 2); ?></div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card border shadow-sm p-3">
            <div class="d-flex align-items-center gap-3">
                <div class="p-3 rounded-3 bg-light text-danger">
                    <i class="bi bi-exclamation-circle fs-4"></i>
                </div>
                <div>
                    <div class="small text-muted fw-semibold">Total Outstanding Due</div>
                    <div class="h4 fw-bold mb-0 text-danger">$<?php echo number_format($total_outstanding_sum, 2); ?></div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Search & Filter Card -->
<div class="card border shadow-sm mb-4">
    <div class="card-body p-3">
        <form method="GET" action="<?php echo BASE_URL; ?>fines/list_fines.php" class="row g-2 align-items-center">
            <div class="col-md-5">
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-light text-muted"><i class="bi bi-search"></i></span>
                    <input type="text" name="search" class="form-control" placeholder="Search by member name/code or book title/accession..." value="<?php echo sanitize($search); ?>">
                </div>
            </div>

            <div class="col-md-4 col-lg-3">
                <select name="status" class="form-select form-select-sm">
                    <option value="all" <?php echo ($status === 'all') ? 'selected' : ''; ?>>All Payment Statuses</option>
                    <option value="unpaid" <?php echo ($status === 'unpaid') ? 'selected' : ''; ?>>Unpaid Fines ($0 Paid)</option>
                    <option value="partial" <?php echo ($status === 'partial') ? 'selected' : ''; ?>>Partially Paid Fines</option>
                    <option value="paid" <?php echo ($status === 'paid') ? 'selected' : ''; ?>>Fully Settled (Paid)</option>
                </select>
            </div>

            <div class="col-auto">
                <button type="submit" class="btn btn-secondary btn-sm px-3">Filter</button>
                <?php if (!empty($search) || $status !== 'all'): ?>
                    <a href="<?php echo BASE_URL; ?>fines/list_fines.php" class="btn btn-outline-secondary btn-sm ms-1">Reset</a>
                <?php endif; ?>
            </div>

            <div class="col text-md-end text-muted small mt-2 mt-md-0">
                Found <strong><?php echo $total_records; ?></strong> fine record(s)
            </div>
        </form>
    </div>
</div>

<!-- Fines Ledger Table -->
<div class="card border shadow-sm">
    <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
        <h5 class="card-title fw-bold mb-0 text-dark">
            <i class="bi bi-cash-stack me-2 text-muted"></i>Fine Assessment & Settlement Ledger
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
                        <th class="ps-4" style="width: 70px;">Loan #</th>
                        <th style="min-width: 200px;">Member</th>
                        <th style="min-width: 220px;">Book Title</th>
                        <th style="min-width: 120px;">Returned Date</th>
                        <th class="text-end" style="width: 100px;">Fine</th>
                        <th class="text-end" style="width: 100px;">Paid</th>
                        <th class="text-end" style="width: 100px;">Due</th>
                        <th class="text-center" style="width: 110px;">Status</th>
                        <th class="text-end pe-4" style="width: 170px;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($fines)): ?>
                        <tr>
                            <td colspan="9" class="text-center py-5 text-muted">
                                <i class="bi bi-shield-check fs-1 d-block mb-2 text-success"></i>
                                <?php if (!empty($search) || $status !== 'all'): ?>
                                    No fine records matched your search/filter criteria.
                                <?php else: ?>
                                    No overdue fine records found in the library database.
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($fines as $fine_row): ?>
                            <?php $info = $fine_row['computed']; ?>
                            <tr>
                                <td class="ps-4 text-muted fw-semibold">#<?php echo (int)$fine_row['borrow_id']; ?></td>
                                <td>
                                    <a href="<?php echo BASE_URL; ?>members/view_member.php?id=<?php echo (int)$fine_row['member_id']; ?>" class="text-decoration-none fw-bold text-dark d-block">
                                        <?php echo sanitize($fine_row['member_name']); ?>
                                    </a>
                                    <span class="badge bg-light text-muted border font-monospace"><?php echo sanitize($fine_row['member_code'] ?? 'ID #' . $fine_row['member_id']); ?></span>
                                </td>
                                <td>
                                    <a href="<?php echo BASE_URL; ?>books/view_book.php?id=<?php echo (int)$fine_row['book_id']; ?>" class="text-decoration-none fw-bold text-dark d-block">
                                        <?php echo sanitize($fine_row['book_title']); ?>
                                    </a>
                                    <span class="text-muted small font-monospace"><?php echo sanitize($fine_row['accession_number']); ?></span>
                                </td>
                                <td class="text-muted small">
                                    <?php echo !empty($fine_row['return_date']) ? date('M d, Y', strtotime($fine_row['return_date'])) : '<span class="text-danger">Unreturned</span>'; ?>
                                </td>
                                <td class="text-end fw-bold text-dark">
                                    $<?php echo number_format($info['fine'], 2); ?>
                                </td>
                                <td class="text-end text-success fw-semibold">
                                    $<?php echo number_format($info['paid'], 2); ?>
                                </td>
                                <td class="text-end fw-bold <?php echo ($info['due'] > 0) ? 'text-danger' : 'text-muted'; ?>">
                                    $<?php echo number_format($info['due'], 2); ?>
                                </td>
                                <td class="text-center">
                                    <?php echo render_fine_status_badge($info['status']); ?>
                                </td>
                                <td class="text-end pe-4">
                                    <div class="btn-group btn-group-sm">
                                        <a href="<?php echo BASE_URL; ?>fines/view_fine.php?borrow_id=<?php echo (int)$fine_row['borrow_id']; ?>" class="btn btn-outline-primary" title="View Payment History">
                                            <i class="bi bi-receipt me-1"></i>History
                                        </a>
                                        <?php if ($info['due'] > 0): ?>
                                            <a href="<?php echo BASE_URL; ?>fines/record_payment.php?borrow_id=<?php echo (int)$fine_row['borrow_id']; ?>" class="btn btn-primary" title="Record Payment">
                                                <i class="bi bi-cash me-1"></i>Pay
                                            </a>
                                        <?php else: ?>
                                            <button class="btn btn-outline-secondary" disabled title="Settled">
                                                <i class="bi bi-check-all"></i>
                                            </button>
                                        <?php endif; ?>
                                    </div>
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
            <nav aria-label="Fines pagination">
                <ul class="pagination pagination-sm mb-0">
                    <li class="page-item <?php echo ($page <= 1) ? 'disabled' : ''; ?>">
                        <a class="page-link" href="<?php echo BASE_URL; ?>fines/list_fines.php?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo urlencode($status); ?>">
                            &laquo; Prev
                        </a>
                    </li>

                    <?php for ($p = 1; $p <= $total_pages; $p++): ?>
                        <li class="page-item <?php echo ($p === $page) ? 'active' : ''; ?>">
                            <a class="page-link" href="<?php echo BASE_URL; ?>fines/list_fines.php?page=<?php echo $p; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo urlencode($status); ?>">
                                <?php echo $p; ?>
                            </a>
                        </li>
                    <?php endfor; ?>

                    <li class="page-item <?php echo ($page >= $total_pages) ? 'disabled' : ''; ?>">
                        <a class="page-link" href="<?php echo BASE_URL; ?>fines/list_fines.php?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo urlencode($status); ?>">
                            Next &raquo;
                        </a>
                    </li>
                </ul>
            </nav>
        </div>
    <?php endif; ?>
</div>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
