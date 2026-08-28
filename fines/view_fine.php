<?php
/**
 * Fine Management - View Fine & Payment History Ledger
 * Library Management System - Phase 5
 */

require_once dirname(__DIR__) . '/includes/auth_check.php';
require_once dirname(__DIR__) . '/includes/fine_helper.php';

// Only Admin and Librarian can view detailed fine ledgers
require_role(['admin', 'librarian']);

$db = getDBConnection();
$borrow_id = isset($_GET['borrow_id']) ? (int)$_GET['borrow_id'] : 0;

if ($borrow_id <= 0) {
    set_flash('error', 'Invalid or missing borrow record ID.');
    header("Location: " . BASE_URL . "fines/list_fines.php");
    exit;
}

try {
    // 1. Fetch borrow record details & summary
    $stmt = $db->prepare("
        SELECT br.id AS borrow_id, br.book_id, br.member_id, br.issue_date, br.due_date, br.return_date,
               br.fine_amount, br.fine_per_day, br.status AS loan_status,
               b.title AS book_title, b.author, b.accession_number, c.category_name,
               u.full_name AS member_name, u.email AS member_email, u.phone AS member_phone, mp.member_code,
               COALESCE(SUM(fp.amount_paid), 0) AS total_paid
        FROM borrow_records br
        INNER JOIN books b ON br.book_id = b.id
        INNER JOIN categories c ON b.category_id = c.id
        INNER JOIN users u ON br.member_id = u.id
        LEFT JOIN member_profiles mp ON u.id = mp.user_id
        LEFT JOIN fine_payments fp ON br.id = fp.borrow_id
        WHERE br.id = :id
        GROUP BY br.id
        LIMIT 1
    ");
    $stmt->execute([':id' => $borrow_id]);
    $fine_record = $stmt->fetch();

    if (!$fine_record) {
        set_flash('error', 'Loan record not found.');
        header("Location: " . BASE_URL . "fines/list_fines.php");
        exit;
    }

    $metrics = calculate_fine_status($fine_record['fine_amount'], $fine_record['total_paid']);

    // 2. Fetch all payment history transactions for this borrow record
    $payments_stmt = $db->prepare("
        SELECT fp.id, fp.amount_paid, fp.payment_date, fp.notes, fp.created_at,
               receiver.full_name AS receiver_name
        FROM fine_payments fp
        INNER JOIN users receiver ON fp.received_by = receiver.id
        WHERE fp.borrow_id = :borrow_id
        ORDER BY fp.payment_date DESC, fp.id DESC
    ");
    $payments_stmt->execute([':borrow_id' => $borrow_id]);
    $payments = $payments_stmt->fetchAll();

} catch (PDOException $e) {
    set_flash('error', 'Database error retrieving payment history: ' . $e->getMessage());
    header("Location: " . BASE_URL . "fines/list_fines.php");
    exit;
}

$page_title = "Fine Details - Loan #" . $borrow_id;
require_once dirname(__DIR__) . '/includes/header.php';
?>

<!-- Page Header -->
<div class="page-header">
    <div>
        <h1 class="page-title">Fine & Payment Details</h1>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb text-muted">
                <li class="breadcrumb-item"><a href="<?php echo BASE_URL; ?>dashboard/index.php" class="text-decoration-none">Dashboard</a></li>
                <li class="breadcrumb-item"><a href="<?php echo BASE_URL; ?>fines/list_fines.php" class="text-decoration-none">Fines</a></li>
                <li class="breadcrumb-item active" aria-current="page">Loan #<?php echo $borrow_id; ?></li>
            </ol>
        </nav>
    </div>
    <div class="d-flex gap-2">
        <a href="<?php echo BASE_URL; ?>fines/list_fines.php" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i>Back to Ledger
        </a>
        <?php if ($metrics['due'] > 0): ?>
            <a href="<?php echo BASE_URL; ?>fines/record_payment.php?borrow_id=<?php echo $borrow_id; ?>" class="btn btn-primary btn-sm">
                <i class="bi bi-cash-coin me-1"></i>Record Payment
            </a>
        <?php endif; ?>
    </div>
</div>

<div class="row g-4">
    <!-- Left Column: Borrower & Book Metadata -->
    <div class="col-lg-4">
        <!-- Borrower Info -->
        <div class="card border shadow-sm mb-4">
            <div class="card-header bg-white py-3">
                <h6 class="fw-bold mb-0 text-dark">
                    <i class="bi bi-person me-2 text-muted"></i>Member Information
                </h6>
            </div>
            <div class="card-body p-3">
                <div class="d-flex align-items-center gap-3 mb-3">
                    <div class="p-2 rounded bg-light border">
                        <i class="bi bi-person-circle fs-3 text-secondary"></i>
                    </div>
                    <div>
                        <h6 class="fw-bold mb-0 text-dark">
                            <a href="<?php echo BASE_URL; ?>members/view_member.php?id=<?php echo (int)$fine_record['member_id']; ?>" class="text-decoration-none text-dark">
                                <?php echo sanitize($fine_record['member_name']); ?>
                            </a>
                        </h6>
                        <span class="badge bg-secondary font-monospace"><?php echo sanitize($fine_record['member_code'] ?? 'ID #' . $fine_record['member_id']); ?></span>
                    </div>
                </div>
                <div class="small mb-2 text-muted">
                    <i class="bi bi-envelope me-1"></i><?php echo sanitize($fine_record['member_email']); ?>
                </div>
                <div class="small text-muted">
                    <i class="bi bi-telephone me-1"></i><?php echo !empty($fine_record['member_phone']) ? sanitize($fine_record['member_phone']) : 'No phone provided'; ?>
                </div>
            </div>
        </div>

        <!-- Book Info -->
        <div class="card border shadow-sm mb-4">
            <div class="card-header bg-white py-3">
                <h6 class="fw-bold mb-0 text-dark">
                    <i class="bi bi-book me-2 text-muted"></i>Book Information
                </h6>
            </div>
            <div class="card-body p-3">
                <h6 class="fw-bold mb-1 text-dark">
                    <a href="<?php echo BASE_URL; ?>books/view_book.php?id=<?php echo (int)$fine_record['book_id']; ?>" class="text-decoration-none text-dark">
                        <?php echo sanitize($fine_record['book_title']); ?>
                    </a>
                </h6>
                <div class="text-muted small mb-2">By <?php echo sanitize($fine_record['author']); ?></div>
                <div class="d-flex gap-2">
                    <span class="badge bg-dark font-monospace"><?php echo sanitize($fine_record['accession_number']); ?></span>
                    <span class="badge bg-light text-dark border"><?php echo sanitize($fine_record['category_name']); ?></span>
                </div>
            </div>
        </div>

        <!-- Loan Period Details -->
        <div class="card border shadow-sm">
            <div class="card-header bg-white py-3">
                <h6 class="fw-bold mb-0 text-dark">
                    <i class="bi bi-calendar3 me-2 text-muted"></i>Circulation Timeline
                </h6>
            </div>
            <div class="card-body p-3 small">
                <div class="d-flex justify-content-between mb-2 pb-2 border-bottom">
                    <span class="text-muted">Issue Date:</span>
                    <strong class="text-dark"><?php echo date('M d, Y', strtotime($fine_record['issue_date'])); ?></strong>
                </div>
                <div class="d-flex justify-content-between mb-2 pb-2 border-bottom">
                    <span class="text-muted">Due Date:</span>
                    <strong class="text-dark"><?php echo date('M d, Y', strtotime($fine_record['due_date'])); ?></strong>
                </div>
                <div class="d-flex justify-content-between mb-2 pb-2 border-bottom">
                    <span class="text-muted">Returned Date:</span>
                    <strong class="text-dark"><?php echo !empty($fine_record['return_date']) ? date('M d, Y', strtotime($fine_record['return_date'])) : 'Not Returned'; ?></strong>
                </div>
                <div class="d-flex justify-content-between">
                    <span class="text-muted">Daily Fine Rate:</span>
                    <strong class="text-dark">$<?php echo number_format((float)$fine_record['fine_per_day'], 2); ?>/day</strong>
                </div>
            </div>
        </div>
    </div>

    <!-- Right Column: Financial Overview & Payment Ledger -->
    <div class="col-lg-8">
        <!-- Financial Overview Summary Card -->
        <div class="card border shadow-sm mb-4">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h6 class="fw-bold mb-0 text-dark">
                    <i class="bi bi-cash-stack me-2 text-muted"></i>Financial Settlement Balance
                </h6>
                <?php echo render_fine_status_badge($metrics['status']); ?>
            </div>
            <div class="card-body p-4">
                <div class="row g-3 text-center">
                    <div class="col-md-4">
                        <div class="p-3 bg-light rounded-3 border">
                            <small class="text-muted text-uppercase fw-semibold d-block" style="font-size: 0.7rem;">Assessed Fine</small>
                            <h3 class="fw-bold mb-0 text-dark mt-1">$<?php echo number_format($metrics['fine'], 2); ?></h3>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="p-3 bg-light rounded-3 border">
                            <small class="text-muted text-uppercase fw-semibold d-block" style="font-size: 0.7rem;">Total Paid</small>
                            <h3 class="fw-bold mb-0 text-success mt-1">$<?php echo number_format($metrics['paid'], 2); ?></h3>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="p-3 bg-light rounded-3 border border-danger border-opacity-25">
                            <small class="text-muted text-uppercase fw-semibold d-block" style="font-size: 0.7rem;">Remaining Due</small>
                            <h3 class="fw-bold mb-0 <?php echo ($metrics['due'] > 0) ? 'text-danger' : 'text-muted'; ?> mt-1">
                                $<?php echo number_format($metrics['due'], 2); ?>
                            </h3>
                        </div>
                    </div>
                </div>

                <?php if ($metrics['due'] > 0): ?>
                    <div class="mt-3 pt-3 border-top text-end">
                        <a href="<?php echo BASE_URL; ?>fines/record_payment.php?borrow_id=<?php echo $borrow_id; ?>" class="btn btn-primary btn-sm px-3">
                            <i class="bi bi-cash me-1"></i>Collect Remaining Payment ($<?php echo number_format($metrics['due'], 2); ?>)
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Payment History Transactions Table -->
        <div class="card border shadow-sm">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h6 class="fw-bold mb-0 text-dark">
                    <i class="bi bi-clock-history me-2 text-muted"></i>Payment Transaction History
                </h6>
                <span class="badge bg-light text-dark border"><?php echo count($payments); ?> Transaction(s)</span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light text-secondary small text-uppercase" style="font-size: 0.75rem;">
                            <tr>
                                <th class="ps-4" style="width: 70px;">Tx #</th>
                                <th style="min-width: 120px;">Payment Date</th>
                                <th class="text-end" style="width: 120px;">Amount Paid</th>
                                <th style="min-width: 160px;">Received By</th>
                                <th style="min-width: 180px;">Notes / Method</th>
                                <th class="text-end pe-4" style="min-width: 140px;">Timestamp</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($payments)): ?>
                                <tr>
                                    <td colspan="6" class="text-center py-4 text-muted">
                                        <i class="bi bi-inbox fs-3 d-block mb-1 text-secondary"></i>
                                        No payments recorded yet for this fine.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($payments as $p): ?>
                                    <tr>
                                        <td class="ps-4 text-muted fw-semibold">#<?php echo (int)$p['id']; ?></td>
                                        <td class="fw-semibold text-dark">
                                            <?php echo date('M d, Y', strtotime($p['payment_date'])); ?>
                                        </td>
                                        <td class="text-end fw-bold text-success">
                                            $<?php echo number_format((float)$p['amount_paid'], 2); ?>
                                        </td>
                                        <td class="small text-muted">
                                            <i class="bi bi-person-check me-1"></i><?php echo sanitize($p['receiver_name']); ?>
                                        </td>
                                        <td class="small text-dark">
                                            <?php echo !empty($p['notes']) ? sanitize($p['notes']) : '<span class="text-muted fst-italic">—</span>'; ?>
                                        </td>
                                        <td class="text-end pe-4 text-muted small">
                                            <?php echo date('M d, Y g:i A', strtotime($p['created_at'])); ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        <?php endif; ?>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
