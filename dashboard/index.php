<?php
/**
 * Dashboard & Analytics Center
 * Library Management System - Phase 6
 */

require_once dirname(__DIR__) . '/includes/auth_check.php';
require_once dirname(__DIR__) . '/includes/fine_helper.php';

// Enforce login for dashboard
require_login();

$user_id   = (int)$_SESSION['user_id'];
$role_name = strtolower($_SESSION['role'] ?? 'member');
$is_staff  = in_array($role_name, ['admin', 'librarian'], true);
$db        = getDBConnection();
$today     = date('Y-m-d');

if ($is_staff) {
    // =========================================================================
    // STAFF (ADMIN & LIBRARIAN) ANALYTICS QUERIES
    // =========================================================================
    try {
        // 1. Book & Inventory Metrics
        $book_stmt = $db->query("
            SELECT 
                COUNT(id) AS total_titles,
                COALESCE(SUM(total_copies), 0) AS total_copies,
                COALESCE(SUM(available_copies), 0) AS total_available,
                COUNT(DISTINCT author) AS total_authors
            FROM books
        ");
        $book_metrics = $book_stmt->fetch();

        // 2. Categories Metric
        $cat_stmt = $db->query("SELECT COUNT(*) AS total_categories FROM categories");
        $total_categories = (int)$cat_stmt->fetch()['total_categories'];

        // 3. Member Count
        $mem_stmt = $db->query("
            SELECT COUNT(u.id) AS total_members
            FROM users u
            INNER JOIN roles r ON u.role_id = r.id
            WHERE r.role_name = 'member'
        ");
        $total_members = (int)$mem_stmt->fetch()['total_members'];

        // 4. Circulation Metrics
        $circ_stmt = $db->query("
            SELECT 
                COUNT(CASE WHEN status = 'borrowed' THEN 1 END) AS currently_borrowed,
                COUNT(CASE WHEN status = 'returned' THEN 1 END) AS total_returned,
                COUNT(CASE WHEN status = 'borrowed' AND due_date < CURRENT_DATE THEN 1 END) AS total_overdue
            FROM borrow_records
        ");
        $circ_metrics = $circ_stmt->fetch();

        // 5. Fine Financial Metrics
        $fine_stmt = $db->query("SELECT COALESCE(SUM(fine_amount), 0) AS total_fines FROM borrow_records");
        $total_fines = (float)$fine_stmt->fetch()['total_fines'];

        $pay_stmt = $db->query("SELECT COALESCE(SUM(amount_paid), 0) AS total_collected FROM fine_payments");
        $total_collected = (float)$pay_stmt->fetch()['total_collected'];

        $fine_status_data = calculate_fine_status($total_fines, $total_collected);
        $total_due_unpaid = $fine_status_data['due'];

        // 6. Chart 1: Books per Category
        $cat_chart_stmt = $db->query("
            SELECT c.category_name, COUNT(b.id) AS book_count
            FROM categories c
            LEFT JOIN books b ON c.id = b.category_id
            GROUP BY c.id, c.category_name
            ORDER BY book_count DESC, c.category_name ASC
        ");
        $category_chart_data = $cat_chart_stmt->fetchAll();

        // 7. Chart 2: Monthly Issued Loans (Last 6 Months)
        $monthly_stmt = $db->query("
            SELECT 
                DATE_FORMAT(issue_date, '%Y-%m') AS month_key,
                DATE_FORMAT(issue_date, '%b %Y') AS month_label,
                COUNT(id) AS loan_count
            FROM borrow_records
            WHERE issue_date >= DATE_SUB(CURRENT_DATE, INTERVAL 6 MONTH)
            GROUP BY month_key, month_label
            ORDER BY month_key ASC
        ");
        $monthly_loans = $monthly_stmt->fetchAll();

        // 8. Recent Activity Streams (Top 5 each)
        // 8a. Recently Added Books
        $recent_books = $db->query("
            SELECT b.id, b.title, b.author, b.accession_number, b.created_at, c.category_name
            FROM books b
            INNER JOIN categories c ON b.category_id = c.id
            ORDER BY b.id DESC
            LIMIT 5
        ")->fetchAll();

        // 8b. Recently Issued Loans
        $recent_issues = $db->query("
            SELECT br.id, br.issue_date, br.due_date, b.title AS book_title, u.full_name AS member_name
            FROM borrow_records br
            INNER JOIN books b ON br.book_id = b.id
            INNER JOIN users u ON br.member_id = u.id
            ORDER BY br.id DESC
            LIMIT 5
        ")->fetchAll();

        // 8c. Recently Returned Books
        $recent_returns = $db->query("
            SELECT br.id, br.return_date, br.fine_amount, b.title AS book_title, u.full_name AS member_name
            FROM borrow_records br
            INNER JOIN books b ON br.book_id = b.id
            INNER JOIN users u ON br.member_id = u.id
            WHERE br.status = 'returned' AND br.return_date IS NOT NULL
            ORDER BY br.return_date DESC, br.id DESC
            LIMIT 5
        ")->fetchAll();

        // 8d. Recently Registered Members
        $recent_members = $db->query("
            SELECT u.id, u.full_name, u.email, u.created_at, u.status, mp.member_code
            FROM users u
            INNER JOIN roles r ON u.role_id = r.id
            LEFT JOIN member_profiles mp ON u.id = mp.user_id
            WHERE r.role_name = 'member'
            ORDER BY u.id DESC
            LIMIT 5
        ")->fetchAll();

    } catch (PDOException $e) {
        $error_msg = 'Error compiling staff analytics: ' . $e->getMessage();
    }
} else {
    // =========================================================================
    // MEMBER PERSONAL DASHBOARD QUERIES
    // =========================================================================
    try {
        // Active loans count & overdue count
        $mem_loan_stmt = $db->prepare("
            SELECT 
                COUNT(CASE WHEN status = 'borrowed' THEN 1 END) AS active_loans,
                COUNT(CASE WHEN status = 'borrowed' AND due_date < CURRENT_DATE THEN 1 END) AS overdue_loans,
                COUNT(CASE WHEN status = 'returned' THEN 1 END) AS returned_loans
            FROM borrow_records
            WHERE member_id = :user_id
        ");
        $mem_loan_stmt->execute([':user_id' => $user_id]);
        $mem_loans_summary = $mem_loan_stmt->fetch();

        // Total Outstanding Fine Due for this member
        $mem_fine_stmt = $db->prepare("
            SELECT br.fine_amount, COALESCE(SUM(fp.amount_paid), 0) AS total_paid
            FROM borrow_records br
            LEFT JOIN fine_payments fp ON br.id = fp.borrow_id
            WHERE br.member_id = :user_id AND br.fine_amount > 0
            GROUP BY br.id
        ");
        $mem_fine_stmt->execute([':user_id' => $user_id]);
        $mem_fines = $mem_fine_stmt->fetchAll();

        $member_total_due = 0.0;
        foreach ($mem_fines as $mf) {
            $calc = calculate_fine_status($mf['fine_amount'], $mf['total_paid']);
            $member_total_due += $calc['due'];
        }

        // Top 5 Currently Borrowed Books
        $active_loans_stmt = $db->prepare("
            SELECT br.id, br.issue_date, br.due_date, b.id AS book_id, b.title, b.author, b.accession_number
            FROM borrow_records br
            INNER JOIN books b ON br.book_id = b.id
            WHERE br.member_id = :user_id AND br.status = 'borrowed'
            ORDER BY br.due_date ASC
            LIMIT 5
        ");
        $active_loans_stmt->execute([':user_id' => $user_id]);
        $my_active_books = $active_loans_stmt->fetchAll();

    } catch (PDOException $e) {
        $error_msg = 'Error loading member dashboard: ' . $e->getMessage();
    }
}

$page_title = "Dashboard";
require_once dirname(__DIR__) . '/includes/header.php';
?>

<!-- Include Chart.js via CDN (Staff Only) -->
<?php if ($is_staff): ?>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<?php endif; ?>

<!-- Page Welcome Banner -->
<div class="card border shadow-sm mb-4">
    <div class="card-body p-4">
        <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
            <div class="d-flex align-items-center gap-3">
                <img src="<?php echo get_avatar_url($_SESSION['avatar'] ?? null); ?>" 
                     alt="Avatar" 
                     class="rounded-circle border" 
                     style="width: 56px; height: 56px; object-fit: cover;">
                <div>
                    <h3 class="fw-bold text-dark mb-1">
                        Welcome back, <?php echo sanitize($_SESSION['full_name'] ?? 'User'); ?>!
                    </h3>
                    <p class="text-muted mb-0 small">
                        Logged in as <span class="badge bg-dark font-monospace text-uppercase"><?php echo sanitize($_SESSION['role'] ?? 'Member'); ?></span> 
                        &bull; Today is <?php echo date('l, F j, Y'); ?>
                    </p>
                </div>
            </div>
            <div>
                <a href="<?php echo BASE_URL; ?>profile/view_profile.php" class="btn btn-outline-secondary btn-sm">
                    <i class="bi bi-person-gear me-1"></i>My Profile
                </a>
            </div>
        </div>
    </div>
</div>

<?php if ($is_staff): ?>
    <!-- ======================================================================= -->
    <!-- SECTION 1: QUICK ACTION SHORTCUTS (STAFF)                               -->
    <!-- ======================================================================= -->
    <div class="row g-2 mb-4">
        <div class="col-6 col-md-4 col-lg-2">
            <a href="<?php echo BASE_URL; ?>books/add_book.php" class="btn btn-white border shadow-sm w-100 py-3 text-start d-flex align-items-center gap-2 text-decoration-none hover-shadow">
                <div class="p-2 rounded bg-light text-dark"><i class="bi bi-plus-circle fs-5"></i></div>
                <div>
                    <div class="fw-bold text-dark small">Add Book</div>
                    <div class="text-muted" style="font-size: 0.7rem;">Catalog item</div>
                </div>
            </a>
        </div>
        <div class="col-6 col-md-4 col-lg-2">
            <a href="<?php echo BASE_URL; ?>borrow/issue_book.php" class="btn btn-white border shadow-sm w-100 py-3 text-start d-flex align-items-center gap-2 text-decoration-none hover-shadow">
                <div class="p-2 rounded bg-light text-dark"><i class="bi bi-journal-arrow-up fs-5"></i></div>
                <div>
                    <div class="fw-bold text-dark small">Issue Book</div>
                    <div class="text-muted" style="font-size: 0.7rem;">New book loan</div>
                </div>
            </a>
        </div>
        <div class="col-6 col-md-4 col-lg-2">
            <a href="<?php echo BASE_URL; ?>borrow/return_book.php" class="btn btn-white border shadow-sm w-100 py-3 text-start d-flex align-items-center gap-2 text-decoration-none hover-shadow">
                <div class="p-2 rounded bg-light text-dark"><i class="bi bi-journal-arrow-down fs-5"></i></div>
                <div>
                    <div class="fw-bold text-dark small">Return Book</div>
                    <div class="text-muted" style="font-size: 0.7rem;">Check-in copy</div>
                </div>
            </a>
        </div>
        <div class="col-6 col-md-4 col-lg-2">
            <a href="<?php echo BASE_URL; ?>members/add_member.php" class="btn btn-white border shadow-sm w-100 py-3 text-start d-flex align-items-center gap-2 text-decoration-none hover-shadow">
                <div class="p-2 rounded bg-light text-dark"><i class="bi bi-person-plus fs-5"></i></div>
                <div>
                    <div class="fw-bold text-dark small">Add Member</div>
                    <div class="text-muted" style="font-size: 0.7rem;">New reader</div>
                </div>
            </a>
        </div>
        <div class="col-6 col-md-4 col-lg-2">
            <a href="<?php echo BASE_URL; ?>fines/list_fines.php" class="btn btn-white border shadow-sm w-100 py-3 text-start d-flex align-items-center gap-2 text-decoration-none hover-shadow">
                <div class="p-2 rounded bg-light text-dark"><i class="bi bi-cash-coin fs-5"></i></div>
                <div>
                    <div class="fw-bold text-dark small">Manage Fines</div>
                    <div class="text-muted" style="font-size: 0.7rem;">Collect dues</div>
                </div>
            </a>
        </div>
        <div class="col-6 col-md-4 col-lg-2">
            <a href="<?php echo BASE_URL; ?>reports/book_report.php" class="btn btn-white border shadow-sm w-100 py-3 text-start d-flex align-items-center gap-2 text-decoration-none hover-shadow">
                <div class="p-2 rounded bg-light text-dark"><i class="bi bi-file-earmark-bar-graph fs-5"></i></div>
                <div>
                    <div class="fw-bold text-dark small">View Reports</div>
                    <div class="text-muted" style="font-size: 0.7rem;">System exports</div>
                </div>
            </a>
        </div>
    </div>

    <!-- ======================================================================= -->
    <!-- SECTION 2: LIVE STATISTIC CARDS (10 STAFF METRICS)                      -->
    <!-- ======================================================================= -->
    <div class="row g-3 mb-4">
        <!-- Card 1: Books -->
        <div class="col-sm-6 col-lg-3">
            <div class="card border shadow-sm p-3 h-100">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="text-muted small fw-semibold text-uppercase" style="font-size: 0.7rem;">Book Inventory</span>
                    <div class="p-2 rounded bg-light text-dark"><i class="bi bi-book"></i></div>
                </div>
                <div class="h3 fw-bold text-dark mb-0"><?php echo number_format((int)$book_metrics['total_titles']); ?> <span class="fs-6 text-muted fw-normal">Titles</span></div>
                <div class="text-muted small mt-1"><?php echo number_format((int)$book_metrics['total_copies']); ?> total copies in catalog</div>
            </div>
        </div>

        <!-- Card 2: Available Copies -->
        <div class="col-sm-6 col-lg-3">
            <div class="card border shadow-sm p-3 h-100">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="text-muted small fw-semibold text-uppercase" style="font-size: 0.7rem;">Available Copies</span>
                    <div class="p-2 rounded bg-light text-success"><i class="bi bi-check-circle"></i></div>
                </div>
                <div class="h3 fw-bold text-success mb-0"><?php echo number_format((int)$book_metrics['total_available']); ?></div>
                <div class="text-muted small mt-1">Ready for checkout</div>
            </div>
        </div>

        <!-- Card 3: Currently Issued -->
        <div class="col-sm-6 col-lg-3">
            <div class="card border shadow-sm p-3 h-100">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="text-muted small fw-semibold text-uppercase" style="font-size: 0.7rem;">Active Loans</span>
                    <div class="p-2 rounded bg-light text-primary"><i class="bi bi-journal-arrow-up"></i></div>
                </div>
                <div class="h3 fw-bold text-dark mb-0"><?php echo number_format((int)$circ_metrics['currently_borrowed']); ?></div>
                <div class="text-muted small mt-1">Checked out by members</div>
            </div>
        </div>

        <!-- Card 4: Overdue Books -->
        <div class="col-sm-6 col-lg-3">
            <div class="card border shadow-sm p-3 h-100 border-danger border-opacity-25">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="text-muted small fw-semibold text-uppercase" style="font-size: 0.7rem;">Overdue Loans</span>
                    <div class="p-2 rounded bg-light text-danger"><i class="bi bi-exclamation-triangle"></i></div>
                </div>
                <div class="h3 fw-bold <?php echo ((int)$circ_metrics['total_overdue'] > 0) ? 'text-danger' : 'text-dark'; ?> mb-0">
                    <?php echo number_format((int)$circ_metrics['total_overdue']); ?>
                </div>
                <div class="text-muted small mt-1">Past due return date</div>
            </div>
        </div>

        <!-- Card 5: Total Members -->
        <div class="col-sm-6 col-lg-3">
            <div class="card border shadow-sm p-3 h-100">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="text-muted small fw-semibold text-uppercase" style="font-size: 0.7rem;">Total Members</span>
                    <div class="p-2 rounded bg-light text-dark"><i class="bi bi-people"></i></div>
                </div>
                <div class="h3 fw-bold text-dark mb-0"><?php echo number_format($total_members); ?></div>
                <div class="text-muted small mt-1">Registered reader accounts</div>
            </div>
        </div>

        <!-- Card 6: Authors & Categories -->
        <div class="col-sm-6 col-lg-3">
            <div class="card border shadow-sm p-3 h-100">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="text-muted small fw-semibold text-uppercase" style="font-size: 0.7rem;">Catalog Scope</span>
                    <div class="p-2 rounded bg-light text-dark"><i class="bi bi-tags"></i></div>
                </div>
                <div class="h3 fw-bold text-dark mb-0"><?php echo number_format($total_categories); ?> <span class="fs-6 text-muted fw-normal">Genres</span></div>
                <div class="text-muted small mt-1"><?php echo number_format((int)$book_metrics['total_authors']); ?> distinct authors</div>
            </div>
        </div>

        <!-- Card 7: Total Fines Collected -->
        <div class="col-sm-6 col-lg-3">
            <div class="card border shadow-sm p-3 h-100">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="text-muted small fw-semibold text-uppercase" style="font-size: 0.7rem;">Collected Fines</span>
                    <div class="p-2 rounded bg-light text-success"><i class="bi bi-cash-stack"></i></div>
                </div>
                <div class="h3 fw-bold text-success mb-0">$<?php echo number_format($total_collected, 2); ?></div>
                <div class="text-muted small mt-1">Total revenue recorded</div>
            </div>
        </div>

        <!-- Card 8: Total Fine Due / Unpaid -->
        <div class="col-sm-6 col-lg-3">
            <div class="card border shadow-sm p-3 h-100">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="text-muted small fw-semibold text-uppercase" style="font-size: 0.7rem;">Outstanding Fines</span>
                    <div class="p-2 rounded bg-light text-danger"><i class="bi bi-receipt"></i></div>
                </div>
                <div class="h3 fw-bold <?php echo ($total_due_unpaid > 0) ? 'text-danger' : 'text-dark'; ?> mb-0">
                    $<?php echo number_format($total_due_unpaid, 2); ?>
                </div>
                <div class="text-muted small mt-1">Unpaid member balances</div>
            </div>
        </div>
    </div>

    <!-- ======================================================================= -->
    <!-- SECTION 3: VISUAL CHARTS (CHART.JS)                                     -->
    <!-- ======================================================================= -->
    <div class="row g-3 mb-4">
        <!-- Chart 1: Books per Category -->
        <div class="col-lg-5">
            <div class="card border shadow-sm h-100">
                <div class="card-header bg-white py-3">
                    <h6 class="fw-bold mb-0 text-dark">
                        <i class="bi bi-pie-chart me-2 text-muted"></i>Books by Category
                    </h6>
                </div>
                <div class="card-body p-4 d-flex align-items-center justify-content-center" style="min-height: 280px;">
                    <canvas id="categoryChart" style="max-height: 260px; max-width: 100%;"></canvas>
                </div>
            </div>
        </div>

        <!-- Chart 2: Monthly Issued Loans Trend -->
        <div class="col-lg-7">
            <div class="card border shadow-sm h-100">
                <div class="card-header bg-white py-3">
                    <h6 class="fw-bold mb-0 text-dark">
                        <i class="bi bi-bar-chart me-2 text-muted"></i>Circulation Trends (Last 6 Months)
                    </h6>
                </div>
                <div class="card-body p-4" style="min-height: 280px;">
                    <canvas id="monthlyLoansChart" style="max-height: 260px; width: 100%;"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- ======================================================================= -->
    <!-- SECTION 4: RECENT ACTIVITY LISTS                                        -->
    <!-- ======================================================================= -->
    <div class="row g-3">
        <!-- Stream 1: Recently Issued Loans -->
        <div class="col-lg-6">
            <div class="card border shadow-sm h-100">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                    <h6 class="fw-bold mb-0 text-dark">
                        <i class="bi bi-journal-arrow-up me-2 text-muted"></i>Recently Issued Loans
                    </h6>
                    <a href="<?php echo BASE_URL; ?>borrow/list_borrowed.php" class="text-decoration-none small text-muted">View All</a>
                </div>
                <div class="card-body p-0">
                    <div class="list-group list-group-flush small">
                        <?php if (empty($recent_issues)): ?>
                            <div class="p-3 text-muted text-center">No recent borrow records.</div>
                        <?php else: ?>
                            <?php foreach ($recent_issues as $iss): ?>
                                <div class="list-group-item d-flex justify-content-between align-items-center py-2 px-3">
                                    <div>
                                        <strong class="text-dark d-block"><?php echo sanitize($iss['book_title']); ?></strong>
                                        <span class="text-muted">Issued to <?php echo sanitize($iss['member_name']); ?></span>
                                    </div>
                                    <span class="badge bg-light text-dark border"><?php echo date('M d, Y', strtotime($iss['issue_date'])); ?></span>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Stream 2: Recently Returned Books -->
        <div class="col-lg-6">
            <div class="card border shadow-sm h-100">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                    <h6 class="fw-bold mb-0 text-dark">
                        <i class="bi bi-journal-arrow-down me-2 text-muted"></i>Recently Returned Books
                    </h6>
                    <a href="<?php echo BASE_URL; ?>borrow/list_borrowed.php?status=returned" class="text-decoration-none small text-muted">View All</a>
                </div>
                <div class="card-body p-0">
                    <div class="list-group list-group-flush small">
                        <?php if (empty($recent_returns)): ?>
                            <div class="p-3 text-muted text-center">No recent returned books.</div>
                        <?php else: ?>
                            <?php foreach ($recent_returns as $ret): ?>
                                <div class="list-group-item d-flex justify-content-between align-items-center py-2 px-3">
                                    <div>
                                        <strong class="text-dark d-block"><?php echo sanitize($ret['book_title']); ?></strong>
                                        <span class="text-muted">Returned by <?php echo sanitize($ret['member_name']); ?></span>
                                    </div>
                                    <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25"><?php echo date('M d, Y', strtotime($ret['return_date'])); ?></span>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Stream 3: Recently Added Books -->
        <div class="col-lg-6">
            <div class="card border shadow-sm h-100">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                    <h6 class="fw-bold mb-0 text-dark">
                        <i class="bi bi-book me-2 text-muted"></i>Recently Added Catalog Books
                    </h6>
                    <a href="<?php echo BASE_URL; ?>books/list_books.php" class="text-decoration-none small text-muted">View All</a>
                </div>
                <div class="card-body p-0">
                    <div class="list-group list-group-flush small">
                        <?php if (empty($recent_books)): ?>
                            <div class="p-3 text-muted text-center">No books added yet.</div>
                        <?php else: ?>
                            <?php foreach ($recent_books as $bk): ?>
                                <div class="list-group-item d-flex justify-content-between align-items-center py-2 px-3">
                                    <div>
                                        <strong class="text-dark d-block"><?php echo sanitize($bk['title']); ?></strong>
                                        <span class="text-muted">By <?php echo sanitize($bk['author']); ?> &bull; <?php echo sanitize($bk['category_name']); ?></span>
                                    </div>
                                    <span class="badge bg-dark font-monospace"><?php echo sanitize($bk['accession_number']); ?></span>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Stream 4: Recently Registered Members -->
        <div class="col-lg-6">
            <div class="card border shadow-sm h-100">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                    <h6 class="fw-bold mb-0 text-dark">
                        <i class="bi bi-person-plus me-2 text-muted"></i>Recently Registered Members
                    </h6>
                    <a href="<?php echo BASE_URL; ?>members/list_members.php" class="text-decoration-none small text-muted">View All</a>
                </div>
                <div class="card-body p-0">
                    <div class="list-group list-group-flush small">
                        <?php if (empty($recent_members)): ?>
                            <div class="p-3 text-muted text-center">No registered members found.</div>
                        <?php else: ?>
                            <?php foreach ($recent_members as $rm): ?>
                                <div class="list-group-item d-flex justify-content-between align-items-center py-2 px-3">
                                    <div>
                                        <strong class="text-dark d-block"><?php echo sanitize($rm['full_name']); ?></strong>
                                        <span class="text-muted"><?php echo sanitize($rm['email']); ?></span>
                                    </div>
                                    <span class="badge bg-secondary font-monospace"><?php echo sanitize($rm['member_code'] ?? 'ID #' . $rm['id']); ?></span>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Chart.js Initialization Script -->
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // Chart 1: Books per Category Doughnut Chart
        const catLabels = <?php echo json_encode(array_column($category_chart_data, 'category_name')); ?>;
        const catCounts = <?php echo json_encode(array_map('intval', array_column($category_chart_data, 'book_count'))); ?>;

        const catCtx = document.getElementById('categoryChart');
        if (catCtx) {
            new Chart(catCtx, {
                type: 'doughnut',
                data: {
                    labels: catLabels,
                    datasets: [{
                        data: catCounts,
                        backgroundColor: [
                            '#334155', // Slate
                            '#475569', // Slate light
                            '#0f766e', // Teal
                            '#14b8a6', // Teal light
                            '#64748b', // Gray slate
                            '#94a3b8'  // Muted gray
                        ],
                        borderWidth: 2,
                        borderColor: '#ffffff'
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'bottom',
                            labels: { boxWidth: 12, padding: 12, font: { size: 11 } }
                        }
                    }
                }
            });
        }

        // Chart 2: Monthly Issued Loans Bar Chart
        const monthLabels = <?php echo json_encode(array_column($monthly_loans, 'month_label')); ?>;
        const monthCounts = <?php echo json_encode(array_map('intval', array_column($monthly_loans, 'loan_count'))); ?>;

        const monthlyCtx = document.getElementById('monthlyLoansChart');
        if (monthlyCtx) {
            new Chart(monthlyCtx, {
                type: 'bar',
                data: {
                    labels: monthLabels.length ? monthLabels : ['This Month'],
                    datasets: [{
                        label: 'Loans Issued',
                        data: monthCounts.length ? monthCounts : [<?php echo (int)$circ_metrics['currently_borrowed']; ?>],
                        backgroundColor: '#334155',
                        borderRadius: 4,
                        barThickness: 24
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: { stepSize: 1, precision: 0 }
                        },
                        x: {
                            grid: { display: false }
                        }
                    },
                    plugins: {
                        legend: { display: false }
                    }
                }
            });
        }
    });
    </script>

<?php else: ?>
    <!-- ======================================================================= -->
    <!-- MEMBER PERSONAL DASHBOARD                                               -->
    <!-- ======================================================================= -->
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card border shadow-sm p-3">
                <div class="d-flex align-items-center gap-3">
                    <div class="p-3 rounded-3 bg-light text-dark"><i class="bi bi-journal-bookmark fs-3"></i></div>
                    <div>
                        <div class="small text-muted fw-semibold">Currently Borrowed</div>
                        <div class="h3 fw-bold mb-0 text-dark"><?php echo (int)$mem_loans_summary['active_loans']; ?> Books</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card border shadow-sm p-3 <?php echo ((int)$mem_loans_summary['overdue_loans'] > 0) ? 'border-danger border-opacity-25' : ''; ?>">
                <div class="d-flex align-items-center gap-3">
                    <div class="p-3 rounded-3 bg-light <?php echo ((int)$mem_loans_summary['overdue_loans'] > 0) ? 'text-danger' : 'text-success'; ?>">
                        <i class="bi bi-clock-history fs-3"></i>
                    </div>
                    <div>
                        <div class="small text-muted fw-semibold">Overdue Loans</div>
                        <div class="h3 fw-bold mb-0 <?php echo ((int)$mem_loans_summary['overdue_loans'] > 0) ? 'text-danger' : 'text-success'; ?>">
                            <?php echo (int)$mem_loans_summary['overdue_loans']; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card border shadow-sm p-3 <?php echo ($member_total_due > 0) ? 'border-danger border-opacity-25' : ''; ?>">
                <div class="d-flex align-items-center gap-3">
                    <div class="p-3 rounded-3 bg-light <?php echo ($member_total_due > 0) ? 'text-danger' : 'text-success'; ?>">
                        <i class="bi bi-cash-stack fs-3"></i>
                    </div>
                    <div>
                        <div class="small text-muted fw-semibold">Outstanding Fine Due</div>
                        <div class="h3 fw-bold mb-0 <?php echo ($member_total_due > 0) ? 'text-danger' : 'text-success'; ?>">
                            $<?php echo number_format($member_total_due, 2); ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Active Loans Summary Table -->
    <div class="card border shadow-sm mb-4">
        <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
            <h5 class="card-title fw-bold mb-0 text-dark">
                <i class="bi bi-bookmark-check me-2 text-muted"></i>Your Active Borrowed Books
            </h5>
            <a href="<?php echo BASE_URL; ?>borrow/my_borrowed.php" class="btn btn-outline-secondary btn-sm">
                View Full Circulation History
            </a>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light text-secondary small text-uppercase" style="letter-spacing: 0.05em;">
                        <tr>
                            <th class="ps-4">Book Title</th>
                            <th>Accession No</th>
                            <th>Issue Date</th>
                            <th>Due Date</th>
                            <th class="text-center pe-4">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($my_active_books)): ?>
                            <tr>
                                <td colspan="5" class="text-center py-4 text-muted">
                                    <i class="bi bi-journal-check fs-2 text-secondary d-block mb-1"></i>
                                    You have no active book loans. <a href="<?php echo BASE_URL; ?>books/list_books.php">Browse the catalog</a> to borrow books!
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($my_active_books as $m_book): ?>
                                <?php
                                    $dueObj = new DateTime($m_book['due_date']);
                                    $todayObj = new DateTime($today);
                                    $is_late = ($todayObj > $dueObj);
                                    $diff_days = $todayObj->diff($dueObj)->days;
                                ?>
                                <tr>
                                    <td class="ps-4">
                                        <a href="<?php echo BASE_URL; ?>books/view_book.php?id=<?php echo (int)$m_book['book_id']; ?>" class="fw-bold text-dark text-decoration-none">
                                            <?php echo sanitize($m_book['title']); ?>
                                        </a>
                                        <span class="d-block text-muted small">By <?php echo sanitize($m_book['author']); ?></span>
                                    </td>
                                    <td>
                                        <span class="badge bg-light text-muted border font-monospace"><?php echo sanitize($m_book['accession_number']); ?></span>
                                    </td>
                                    <td class="text-muted small">
                                        <?php echo date('M d, Y', strtotime($m_book['issue_date'])); ?>
                                    </td>
                                    <td class="small <?php echo ($is_late) ? 'text-danger fw-bold' : 'text-dark'; ?>">
                                        <?php echo date('M d, Y', strtotime($m_book['due_date'])); ?>
                                    </td>
                                    <td class="text-center pe-4">
                                        <?php if ($is_late): ?>
                                            <span class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25 px-2 py-1">Overdue (<?php echo $diff_days; ?>d)</span>
                                        <?php else: ?>
                                            <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 px-2 py-1"><?php echo ($diff_days === 0) ? 'Due Today' : $diff_days . ' days left'; ?></span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Member Quick Shortcuts -->
    <div class="row g-3">
        <div class="col-sm-6 col-lg-3">
            <a href="<?php echo BASE_URL; ?>books/list_books.php" class="card border shadow-sm p-3 text-decoration-none text-dark h-100 hover-shadow">
                <i class="bi bi-book fs-3 text-secondary mb-2"></i>
                <h6 class="fw-bold mb-1">Browse Catalog</h6>
                <p class="small text-muted mb-0">Search library books and check availability.</p>
            </a>
        </div>
        <div class="col-sm-6 col-lg-3">
            <a href="<?php echo BASE_URL; ?>borrow/my_borrowed.php" class="card border shadow-sm p-3 text-decoration-none text-dark h-100 hover-shadow">
                <i class="bi bi-bookmark-check fs-3 text-secondary mb-2"></i>
                <h6 class="fw-bold mb-1">My Loans</h6>
                <p class="small text-muted mb-0">Review borrowed books and loan history.</p>
            </a>
        </div>
        <div class="col-sm-6 col-lg-3">
            <a href="<?php echo BASE_URL; ?>fines/my_fines.php" class="card border shadow-sm p-3 text-decoration-none text-dark h-100 hover-shadow">
                <i class="bi bi-receipt fs-3 text-secondary mb-2"></i>
                <h6 class="fw-bold mb-1">My Fines</h6>
                <p class="small text-muted mb-0">Check outstanding balances and payment history.</p>
            </a>
        </div>
        <div class="col-sm-6 col-lg-3">
            <a href="<?php echo BASE_URL; ?>profile/view_profile.php" class="card border shadow-sm p-3 text-decoration-none text-dark h-100 hover-shadow">
                <i class="bi bi-person-circle fs-3 text-secondary mb-2"></i>
                <h6 class="fw-bold mb-1">My Profile</h6>
                <p class="small text-muted mb-0">Manage contact information and avatar.</p>
            </a>
        </div>
    </div>
<?php endif; ?>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
