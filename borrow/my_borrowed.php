<?php
/**
 * Member Portal - My Borrowed Books & History
 * Library Management System - Phase 4
 */

require_once dirname(__DIR__) . '/includes/auth_check.php';

// Enforce login
require_login();

$user_id = (int)$_SESSION['user_id'];
$db = getDBConnection();
$today = date('Y-m-d');

try {
    // 1. Fetch currently borrowed active loans
    $active_stmt = $db->prepare("
        SELECT br.id, br.issue_date, br.due_date, br.fine_per_day,
               b.id AS book_id, b.title, b.author, b.accession_number, b.shelf_location, c.category_name
        FROM borrow_records br
        INNER JOIN books b ON br.book_id = b.id
        INNER JOIN categories c ON b.category_id = c.id
        WHERE br.member_id = :user_id AND br.status = 'borrowed'
        ORDER BY br.due_date ASC
    ");
    $active_stmt->execute([':user_id' => $user_id]);
    $active_loans = $active_stmt->fetchAll();

    // 2. Fetch past borrowing history
    $history_stmt = $db->prepare("
        SELECT br.id, br.issue_date, br.due_date, br.return_date, br.fine_amount,
               b.id AS book_id, b.title, b.author, b.accession_number, c.category_name
        FROM borrow_records br
        INNER JOIN books b ON br.book_id = b.id
        INNER JOIN categories c ON b.category_id = c.id
        WHERE br.member_id = :user_id AND br.status = 'returned'
        ORDER BY br.return_date DESC
    ");
    $history_stmt->execute([':user_id' => $user_id]);
    $history_loans = $history_stmt->fetchAll();

} catch (PDOException $e) {
    set_flash('error', 'Error retrieving your book loan records.');
    $active_loans = [];
    $history_loans = [];
}

$page_title = "My Borrowed Books";
require_once dirname(__DIR__) . '/includes/header.php';
?>

<!-- Page Header -->
<div class="page-header">
    <div>
        <h1 class="page-title">My Borrowed Books</h1>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb text-muted">
                <li class="breadcrumb-item"><a href="<?php echo BASE_URL; ?>dashboard/index.php" class="text-decoration-none">Dashboard</a></li>
                <li class="breadcrumb-item active" aria-current="page">My Loans</li>
            </ol>
        </nav>
    </div>
    <div>
        <a href="<?php echo BASE_URL; ?>books/list_books.php" class="btn btn-primary btn-sm px-3">
            <i class="bi bi-book me-1"></i>Browse Library Catalog
        </a>
    </div>
</div>

<!-- Section 1: Currently Borrowed Books -->
<div class="card border shadow-sm mb-4">
    <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
        <h5 class="card-title fw-bold mb-0 text-dark">
            <i class="bi bi-journal-check me-2 text-muted"></i>Currently Borrowed Books
        </h5>
        <span class="badge bg-light text-dark border"><?php echo count($active_loans); ?> Active Loan(s)</span>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light text-secondary small text-uppercase" style="letter-spacing: 0.05em;">
                    <tr>
                        <th class="ps-4" style="min-width: 220px;">Book Title & Author</th>
                        <th style="min-width: 130px;">Category</th>
                        <th style="min-width: 120px;">Shelf Location</th>
                        <th style="min-width: 120px;">Borrowed Date</th>
                        <th style="min-width: 120px;">Due Date</th>
                        <th class="text-center pe-4" style="width: 160px;">Loan Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($active_loans)): ?>
                        <tr>
                            <td colspan="6" class="text-center py-4 text-muted">
                                <i class="bi bi-bookmark-check fs-2 d-block mb-1 text-secondary"></i>
                                You currently have no borrowed books. Check the catalog to borrow books!
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($active_loans as $loan): ?>
                            <?php
                                $dueDateObj = new DateTime($loan['due_date']);
                                $todayObj   = new DateTime($today);
                                $isOverdue  = ($todayObj > $dueDateObj);
                                $dayDiff    = $todayObj->diff($dueDateObj)->days;
                            ?>
                            <tr>
                                <td class="ps-4">
                                    <a href="<?php echo BASE_URL; ?>books/view_book.php?id=<?php echo (int)$loan['book_id']; ?>" class="text-decoration-none fw-bold text-dark d-block">
                                        <?php echo sanitize($loan['title']); ?>
                                    </a>
                                    <span class="text-muted small">By <?php echo sanitize($loan['author']); ?></span>
                                    <span class="font-monospace text-secondary small ms-2">[<?php echo sanitize($loan['accession_number']); ?>]</span>
                                </td>
                                <td>
                                    <span class="badge bg-light text-dark border"><?php echo sanitize($loan['category_name']); ?></span>
                                </td>
                                <td class="text-muted small">
                                    <?php echo !empty($loan['shelf_location']) ? sanitize($loan['shelf_location']) : '—'; ?>
                                </td>
                                <td class="text-muted small">
                                    <?php echo date('M d, Y', strtotime($loan['issue_date'])); ?>
                                </td>
                                <td class="small <?php echo ($isOverdue) ? 'text-danger fw-bold' : 'text-dark'; ?>">
                                    <?php echo date('M d, Y', strtotime($loan['due_date'])); ?>
                                </td>
                                <td class="text-center pe-4">
                                    <?php if ($isOverdue): ?>
                                        <span class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25 px-2 py-1">
                                            Overdue by <?php echo $dayDiff; ?> day(s)
                                        </span>
                                    <?php else: ?>
                                        <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 px-2 py-1">
                                            <?php echo ($dayDiff === 0) ? 'Due Today' : $dayDiff . ' days left'; ?>
                                        </span>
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

<!-- Section 2: Borrowing History -->
<div class="card border shadow-sm">
    <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
        <h5 class="card-title fw-bold mb-0 text-dark">
            <i class="bi bi-clock-history me-2 text-muted"></i>Past Borrowing History
        </h5>
        <span class="badge bg-light text-dark border"><?php echo count($history_loans); ?> Returned</span>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light text-secondary small text-uppercase" style="letter-spacing: 0.05em;">
                    <tr>
                        <th class="ps-4" style="min-width: 220px;">Book Title & Author</th>
                        <th style="min-width: 130px;">Category</th>
                        <th style="min-width: 120px;">Issue Date</th>
                        <th style="min-width: 120px;">Due Date</th>
                        <th style="min-width: 120px;">Returned On</th>
                        <th class="text-end pe-4" style="width: 120px;">Fine Amount</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($history_loans)): ?>
                        <tr>
                            <td colspan="6" class="text-center py-4 text-muted">
                                <i class="bi bi-inbox fs-2 d-block mb-1 text-secondary"></i>
                                No past borrowing history on record.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($history_loans as $hist): ?>
                            <tr>
                                <td class="ps-4">
                                    <a href="<?php echo BASE_URL; ?>books/view_book.php?id=<?php echo (int)$hist['book_id']; ?>" class="text-decoration-none fw-bold text-dark d-block">
                                        <?php echo sanitize($hist['title']); ?>
                                    </a>
                                    <span class="text-muted small">By <?php echo sanitize($hist['author']); ?></span>
                                </td>
                                <td>
                                    <span class="badge bg-light text-dark border"><?php echo sanitize($hist['category_name']); ?></span>
                                </td>
                                <td class="text-muted small">
                                    <?php echo date('M d, Y', strtotime($hist['issue_date'])); ?>
                                </td>
                                <td class="text-muted small">
                                    <?php echo date('M d, Y', strtotime($hist['due_date'])); ?>
                                </td>
                                <td class="text-muted small">
                                    <?php echo date('M d, Y', strtotime($hist['return_date'])); ?>
                                </td>
                                <td class="text-end pe-4 fw-semibold <?php echo ((float)$hist['fine_amount'] > 0) ? 'text-danger' : 'text-muted'; ?>">
                                    $<?php echo number_format((float)$hist['fine_amount'], 2); ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
