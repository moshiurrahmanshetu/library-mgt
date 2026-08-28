<?php
/**
 * Fine Management - Record Fine Payment
 * Library Management System - Phase 5
 */

require_once dirname(__DIR__) . '/includes/auth_check.php';
require_once dirname(__DIR__) . '/includes/fine_helper.php';

// Only Admin and Librarian can record fine payments
require_role(['admin', 'librarian']);

$db = getDBConnection();
$errors = [];

$borrow_id = isset($_REQUEST['borrow_id']) ? (int)$_REQUEST['borrow_id'] : 0;

if ($borrow_id <= 0) {
    set_flash('error', 'Invalid or missing borrow record ID.');
    header("Location: " . BASE_URL . "fines/list_fines.php");
    exit;
}

// Fetch borrow record and current financial state
try {
    $stmt = $db->prepare("
        SELECT br.id AS borrow_id, br.book_id, br.member_id, br.issue_date, br.due_date, br.return_date,
               br.fine_amount,
               b.title AS book_title, b.accession_number,
               u.full_name AS member_name, u.email AS member_email, mp.member_code,
               COALESCE(SUM(fp.amount_paid), 0) AS total_paid
        FROM borrow_records br
        INNER JOIN books b ON br.book_id = b.id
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

    if ((float)$fine_record['fine_amount'] <= 0.0) {
        set_flash('info', 'This borrow record has no fine assessed ($0.00).');
        header("Location: " . BASE_URL . "fines/list_fines.php");
        exit;
    }

    $current_metrics = calculate_fine_status($fine_record['fine_amount'], $fine_record['total_paid']);

} catch (PDOException $e) {
    set_flash('error', 'Database error retrieving fine details: ' . $e->getMessage());
    header("Location: " . BASE_URL . "fines/list_fines.php");
    exit;
}

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $amount_paid  = isset($_POST['amount_paid']) ? (float)$_POST['amount_paid'] : 0.0;
    $payment_date = !empty($_POST['payment_date']) ? trim($_POST['payment_date']) : date('Y-m-d');
    $notes        = isset($_POST['notes']) ? trim($_POST['notes']) : '';
    $received_by  = (int)$_SESSION['user_id'];

    // Validation
    if ($amount_paid <= 0.0) {
        $errors[] = 'Payment amount must be greater than $0.00.';
    }

    if (empty($payment_date) || !strtotime($payment_date)) {
        $errors[] = 'Please provide a valid payment date.';
    }

    // Live Overpayment Protection Check against current database due balance
    if ($amount_paid > ($current_metrics['due'] + 0.001)) {
        $errors[] = "Submitted payment amount ($" . number_format($amount_paid, 2) . ") exceeds the remaining outstanding balance ($" . number_format($current_metrics['due'], 2) . "). Overpayment is not allowed.";
    }

    if (empty($errors)) {
        try {
            // Insert payment transaction
            $ins_stmt = $db->prepare("
                INSERT INTO fine_payments (borrow_id, amount_paid, payment_date, received_by, notes)
                VALUES (:borrow_id, :amount_paid, :payment_date, :received_by, :notes)
            ");
            $ins_stmt->execute([
                ':borrow_id'    => $borrow_id,
                ':amount_paid'  => $amount_paid,
                ':payment_date' => $payment_date,
                ':received_by'  => $received_by,
                ':notes'        => $notes
            ]);

            // Compute updated balance for confirmation message
            $new_paid = $current_metrics['paid'] + $amount_paid;
            $new_due  = max(0.0, round($current_metrics['fine'] - $new_paid, 2));

            if ($new_due <= 0.001) {
                set_flash('success', "Payment of $" . number_format($amount_paid, 2) . " recorded. Fine is now fully SETTLED (Paid in Full).");
            } else {
                set_flash('success', "Partial payment of $" . number_format($amount_paid, 2) . " recorded. Remaining due balance: $" . number_format($new_due, 2) . ".");
            }

            header("Location: " . BASE_URL . "fines/view_fine.php?borrow_id=" . $borrow_id);
            exit;

        } catch (PDOException $e) {
            $errors[] = 'Database error recording payment: ' . $e->getMessage();
        }
    }
}

$page_title = "Record Payment - Loan #" . $borrow_id;
require_once dirname(__DIR__) . '/includes/header.php';
?>

<!-- Page Header -->
<div class="page-header">
    <div>
        <h1 class="page-title">Record Fine Payment</h1>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb text-muted">
                <li class="breadcrumb-item"><a href="<?php echo BASE_URL; ?>dashboard/index.php" class="text-decoration-none">Dashboard</a></li>
                <li class="breadcrumb-item"><a href="<?php echo BASE_URL; ?>fines/list_fines.php" class="text-decoration-none">Fines</a></li>
                <li class="breadcrumb-item active" aria-current="page">Record Payment</li>
            </ol>
        </nav>
    </div>
    <div>
        <a href="<?php echo BASE_URL; ?>fines/list_fines.php" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i>Back to Fines Ledger
        </a>
    </div>
</div>

<div class="row justify-content-center">
    <div class="col-lg-8">
        <!-- Error Alerts -->
        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger alert-dismissible fade show mb-4" role="alert">
                <div class="fw-bold mb-1"><i class="bi bi-exclamation-octagon-fill me-2"></i>Please resolve the following:</div>
                <ul class="mb-0 ps-3 small">
                    <?php foreach ($errors as $error): ?>
                        <li><?php echo sanitize($error); ?></li>
                    <?php endforeach; ?>
                </ul>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <!-- Fine & Borrower Information Card -->
        <div class="card border shadow-sm mb-4">
            <div class="card-header bg-white py-3">
                <div class="d-flex justify-content-between align-items-center">
                    <h5 class="card-title fw-bold mb-0 text-dark">
                        <i class="bi bi-receipt me-2 text-muted"></i>Fine Assessment Details (Loan #<?php echo $borrow_id; ?>)
                    </h5>
                    <?php echo render_fine_status_badge($current_metrics['status']); ?>
                </div>
            </div>
            <div class="card-body p-4">
                <div class="row g-3 mb-3">
                    <div class="col-sm-6 border-end">
                        <small class="text-muted text-uppercase fw-semibold d-block" style="font-size: 0.7rem;">Member Information</small>
                        <h6 class="fw-bold text-dark mb-1"><?php echo sanitize($fine_record['member_name']); ?></h6>
                        <span class="badge bg-secondary font-monospace"><?php echo sanitize($fine_record['member_code'] ?? 'ID #' . $fine_record['member_id']); ?></span>
                        <small class="text-muted ms-2"><?php echo sanitize($fine_record['member_email']); ?></small>
                    </div>
                    <div class="col-sm-6 ps-sm-3">
                        <small class="text-muted text-uppercase fw-semibold d-block" style="font-size: 0.7rem;">Book Information</small>
                        <h6 class="fw-bold text-dark mb-1"><?php echo sanitize($fine_record['book_title']); ?></h6>
                        <span class="badge bg-dark font-monospace"><?php echo sanitize($fine_record['accession_number']); ?></span>
                    </div>
                </div>

                <hr class="my-3">

                <!-- Financial Metrics Breakdown -->
                <div class="row g-2 text-center">
                    <div class="col-4">
                        <div class="p-2 bg-light rounded border">
                            <small class="text-muted d-block" style="font-size: 0.75rem;">Total Assessed Fine</small>
                            <strong class="text-dark fs-5">$<?php echo number_format($current_metrics['fine'], 2); ?></strong>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="p-2 bg-light rounded border">
                            <small class="text-muted d-block" style="font-size: 0.75rem;">Paid So Far</small>
                            <strong class="text-success fs-5">$<?php echo number_format($current_metrics['paid'], 2); ?></strong>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="p-2 bg-light rounded border border-danger border-opacity-25">
                            <small class="text-muted d-block" style="font-size: 0.75rem;">Current Remaining Due</small>
                            <strong class="text-danger fs-5">$<?php echo number_format($current_metrics['due'], 2); ?></strong>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <?php if ($current_metrics['due'] <= 0.001): ?>
            <!-- Settled State Notice -->
            <div class="alert alert-success d-flex align-items-center shadow-sm" role="alert">
                <i class="bi bi-check-circle-fill fs-3 me-3 text-success"></i>
                <div>
                    <h6 class="fw-bold mb-0">Fine Settled in Full</h6>
                    <p class="small mb-0">This fine has already been completely paid. No additional payments are required.</p>
                </div>
            </div>
            <div class="text-center mt-3">
                <a href="<?php echo BASE_URL; ?>fines/view_fine.php?borrow_id=<?php echo $borrow_id; ?>" class="btn btn-primary">
                    <i class="bi bi-receipt me-1"></i>View Transaction History
                </a>
            </div>
        <?php else: ?>
            <!-- Payment Form Card -->
            <div class="card border shadow-sm">
                <div class="card-header bg-white py-3">
                    <h5 class="card-title fw-bold mb-0 text-dark">
                        <i class="bi bi-cash-coin me-2 text-muted"></i>Record New Payment Transaction
                    </h5>
                </div>
                <div class="card-body p-4">
                    <form action="<?php echo BASE_URL; ?>fines/record_payment.php" method="POST" class="needs-validation" novalidate id="paymentForm">
                        <input type="hidden" name="borrow_id" value="<?php echo $borrow_id; ?>">

                        <div class="row mb-3">
                            <div class="col-md-6 mb-3 mb-md-0">
                                <label for="amount_paid" class="form-label fw-semibold text-secondary small">
                                    Payment Amount ($) <span class="text-danger">*</span>
                                </label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light text-muted">$</span>
                                    <input type="number" step="0.01" min="0.01" max="<?php echo $current_metrics['due']; ?>" class="form-control" id="amount_paid" name="amount_paid" value="<?php echo $current_metrics['due']; ?>" required>
                                </div>
                                <div class="form-text text-muted small">
                                    Max payable: $<?php echo number_format($current_metrics['due'], 2); ?>. (Enter less for partial payment).
                                </div>
                            </div>

                            <div class="col-md-6">
                                <label for="payment_date" class="form-label fw-semibold text-secondary small">
                                    Payment Date <span class="text-danger">*</span>
                                </label>
                                <input type="date" class="form-control" id="payment_date" name="payment_date" value="<?php echo date('Y-m-d'); ?>" required>
                            </div>
                        </div>

                        <div class="mb-4">
                            <label for="notes" class="form-label fw-semibold text-secondary small">Transaction Notes / Payment Method</label>
                            <textarea class="form-control" id="notes" name="notes" rows="2" placeholder="e.g. Cash payment at desk, Bank Transfer Ref #12345, Partial installment"></textarea>
                        </div>

                        <div class="d-flex justify-content-end gap-2 pt-3 border-top">
                            <a href="<?php echo BASE_URL; ?>fines/list_fines.php" class="btn btn-outline-secondary">
                                Cancel
                            </a>
                            <button type="submit" class="btn btn-primary px-4" onclick="return confirm('Confirm recording payment of $' + document.getElementById('amount_paid').value + '?');">
                                <i class="bi bi-check2-circle me-1"></i>Confirm & Record Payment
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
