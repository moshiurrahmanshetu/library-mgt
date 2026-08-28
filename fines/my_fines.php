<?php
/**
 * Member Portal - My Fines & Settlement History
 * Library Management System - Phase 5
 */

require_once dirname(__DIR__) . '/includes/auth_check.php';
require_once dirname(__DIR__) . '/includes/fine_helper.php';

// Enforce Member Authentication
require_login();

$user_id = (int)$_SESSION['user_id'];
$db = getDBConnection();

try {
    // Fetch all fine records for current logged-in member
    $stmt = $db->prepare("
        SELECT br.id AS borrow_id, br.book_id, br.issue_date, br.due_date, br.return_date,
               br.fine_amount,
               b.title AS book_title, b.author, b.accession_number, c.category_name,
               COALESCE(SUM(fp.amount_paid), 0) AS total_paid
        FROM borrow_records br
        INNER JOIN books b ON br.book_id = b.id
        INNER JOIN categories c ON b.category_id = c.id
        LEFT JOIN fine_payments fp ON br.id = fp.borrow_id
        WHERE br.member_id = :user_id AND br.fine_amount > 0
        GROUP BY br.id
        ORDER BY br.id DESC
    ");
    $stmt->execute([':user_id' => $user_id]);
    $raw_fines = $stmt->fetchAll();

    $my_fines              = [];
    $total_outstanding_due = 0.0;
    $total_fines_assessed  = 0.0;
    $total_fines_paid      = 0.0;

    foreach ($raw_fines as $row) {
        $info = calculate_fine_status($row['fine_amount'], $row['total_paid']);
        $row['computed'] = $info;

        $total_fines_assessed  += $info['fine'];
        $total_fines_paid      += $info['paid'];
        $total_outstanding_due += $info['due'];

        $my_fines[] = $row;
    }

} catch (PDOException $e) {
    set_flash('error', 'Error retrieving your fine records.');
    $my_fines              = [];
    $total_outstanding_due = 0.0;
    $total_fines_assessed  = 0.0;
    $total_fines_paid      = 0.0;
}

$page_title = "My Fines";
require_once dirname(__DIR__) . '/includes/header.php';
?>

<!-- Page Header -->
<div class="page-header">
    <div>
        <h1 class="page-title">My Fines & Payments</h1>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb text-muted">
                <li class="breadcrumb-item"><a href="<?php echo BASE_URL; ?>dashboard/index.php" class="text-decoration-none">Dashboard</a></li>
                <li class="breadcrumb-item active" aria-current="page">My Fines</li>
            </ol>
        </nav>
    </div>
    <div>
        <a href="<?php echo BASE_URL; ?>borrow/my_borrowed.php" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-bookmark-check me-1"></i>My Borrowed Books
        </a>
    </div>
</div>

<!-- Summary Metric Cards -->
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card border shadow-sm p-3 border-danger border-opacity-25">
            <div class="d-flex align-items-center gap-3">
                <div class="p-3 rounded-3 bg-light text-danger">
                    <i class="bi bi-exclamation-octagon fs-4"></i>
                </div>
                <div>
                    <div class="small text-muted fw-semibold">Total Outstanding Due</div>
                    <div class="h4 fw-bold mb-0 <?php echo ($total_outstanding_due > 0) ? 'text-danger' : 'text-success'; ?>">
                        $<?php echo number_format($total_outstanding_due, 2); ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card border shadow-sm p-3">
            <div class="d-flex align-items-center gap-3">
                <div class="p-3 rounded-3 bg-light text-dark">
                    <i class="bi bi-receipt fs-4"></i>
                </div>
                <div>
                    <div class="small text-muted fw-semibold">Total Fines Assessed</div>
                    <div class="h4 fw-bold mb-0 text-dark">$<?php echo number_format($total_fines_assessed, 2); ?></div>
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
                    <div class="small text-muted fw-semibold">Total Amount Settled</div>
                    <div class="h4 fw-bold mb-0 text-success">$<?php echo number_format($total_fines_paid, 2); ?></div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php if ($total_outstanding_due > 0): ?>
    <div class="alert alert-warning border border-warning border-opacity-50 d-flex align-items-center shadow-sm mb-4" role="alert">
        <i class="bi bi-info-circle-fill fs-4 me-3 text-warning"></i>
        <div>
            <div class="fw-bold">Outstanding Fine Balance Notice</div>
            <div class="small">You have an outstanding fine balance of <strong>$<?php echo number_format($total_outstanding_due, 2); ?></strong>. Please visit the library circulation desk to settle your balance.</div>
        </div>
    </div>
<?php endif; ?>

<!-- My Fines Table -->
<div class="card border shadow-sm">
    <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
        <h5 class="card-title fw-bold mb-0 text-dark">
            <i class="bi bi-cash-stack me-2 text-muted"></i>Fine Assessment Records
        </h5>
        <span class="badge bg-light text-dark border"><?php echo count($my_fines); ?> Record(s)</span>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light text-secondary small text-uppercase" style="letter-spacing: 0.05em;">
                    <tr>
                        <th class="ps-4" style="min-width: 220px;">Book Title & Author</th>
                        <th style="min-width: 120px;">Borrowed Date</th>
                        <th style="min-width: 120px;">Due Date</th>
                        <th style="min-width: 120px;">Returned Date</th>
                        <th class="text-end" style="width: 110px;">Fine Amount</th>
                        <th class="text-end" style="width: 110px;">Amount Paid</th>
                        <th class="text-end" style="width: 110px;">Balance Due</th>
                        <th class="text-center pe-4" style="width: 120px;">Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($my_fines)): ?>
                        <tr>
                            <td colspan="8" class="text-center py-5 text-muted">
                                <i class="bi bi-shield-check fs-1 d-block mb-2 text-success"></i>
                                Great news! You have no fine records on your library account.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($my_fines as $fine_item): ?>
                            <?php $info = $fine_item['computed']; ?>
                            <tr>
                                <td class="ps-4">
                                    <strong class="text-dark d-block"><?php echo sanitize($fine_item['book_title']); ?></strong>
                                    <span class="text-muted small">By <?php echo sanitize($fine_item['author']); ?></span>
                                    <span class="badge bg-light text-muted border font-monospace ms-1"><?php echo sanitize($fine_item['accession_number']); ?></span>
                                </td>
                                <td class="text-muted small">
                                    <?php echo date('M d, Y', strtotime($fine_item['issue_date'])); ?>
                                </td>
                                <td class="text-muted small">
                                    <?php echo date('M d, Y', strtotime($fine_item['due_date'])); ?>
                                </td>
                                <td class="text-muted small">
                                    <?php echo !empty($fine_item['return_date']) ? date('M d, Y', strtotime($fine_item['return_date'])) : '<span class="text-danger">Not Returned</span>'; ?>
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
                                <td class="text-center pe-4">
                                    <?php echo render_fine_status_badge($info['status']); ?>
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
