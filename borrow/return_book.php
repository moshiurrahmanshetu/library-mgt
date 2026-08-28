<?php
/**
 * Circulation Management - Return Book & Calculate Fines
 * Library Management System - Phase 4
 */

require_once dirname(__DIR__) . '/includes/auth_check.php';

// Only Admin and Librarian can process returns
require_role(['admin', 'librarian']);

$db = getDBConnection();
$errors = [];

// Pre-fill if a record_id was passed in GET
$prefill_record_id = isset($_GET['record_id']) ? (int)$_GET['record_id'] : 0;
$selected_record   = null;

if ($prefill_record_id > 0) {
    try {
        $stmt = $db->prepare("
            SELECT br.id, br.book_id, br.member_id, br.issue_date, br.due_date, br.fine_per_day, br.status,
                   b.title AS book_title, b.accession_number, b.shelf_location,
                   u.full_name AS member_name, u.email AS member_email, mp.member_code
            FROM borrow_records br
            INNER JOIN books b ON br.book_id = b.id
            INNER JOIN users u ON br.member_id = u.id
            LEFT JOIN member_profiles mp ON u.id = mp.user_id
            WHERE br.id = :id AND br.status = 'borrowed'
            LIMIT 1
        ");
        $stmt->execute([':id' => $prefill_record_id]);
        $selected_record = $stmt->fetch();

        if ($selected_record) {
            $today = new DateTime();
            $dueDate = new DateTime($selected_record['due_date']);
            $isOverdue = ($today > $dueDate);
            $lateDays = $isOverdue ? $today->diff($dueDate)->days : 0;
            $selected_record['is_overdue'] = $isOverdue;
            $selected_record['late_days'] = $lateDays;
            $selected_record['fine_amount'] = number_format($lateDays * (float)$selected_record['fine_per_day'], 2);
        }
    } catch (PDOException $e) {
        $selected_record = null;
    }
}

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $record_id   = isset($_POST['record_id']) ? (int)$_POST['record_id'] : 0;
    $return_date = !empty($_POST['return_date']) ? trim($_POST['return_date']) : date('Y-m-d');

    if ($record_id <= 0) {
        $errors[] = 'Please search and select an active loan record to process return.';
    }

    if (empty($return_date) || !strtotime($return_date)) {
        $errors[] = 'Please provide a valid return date.';
    }

    if (empty($errors)) {
        try {
            // Verify borrow record is still active
            $check_stmt = $db->prepare("
                SELECT br.id, br.book_id, br.member_id, br.issue_date, br.due_date, br.fine_per_day, br.status,
                       b.title AS book_title, u.full_name AS member_name
                FROM borrow_records br
                INNER JOIN books b ON br.book_id = b.id
                INNER JOIN users u ON br.member_id = u.id
                WHERE br.id = :id
                LIMIT 1
            ");
            $check_stmt->execute([':id' => $record_id]);
            $borrow = $check_stmt->fetch();

            if (!$borrow) {
                $errors[] = 'Loan record not found.';
            } elseif ($borrow['status'] !== 'borrowed') {
                $errors[] = 'This loan record has already been returned.';
            } else {
                // Authoritative server-side fine calculation
                $dueDateObj    = new DateTime($borrow['due_date']);
                $returnDateObj = new DateTime($return_date);
                $late_days     = 0;
                $fine_amount   = 0.00;

                if ($returnDateObj > $dueDateObj) {
                    $late_days   = (int)$returnDateObj->diff($dueDateObj)->days;
                    $fine_amount = $late_days * (float)$borrow['fine_per_day'];
                }

                // =============================================================
                // Atomic Database Transaction for Return Operation
                // =============================================================
                $db->beginTransaction();

                // 1. Update `borrow_records`
                $upd_borrow = $db->prepare("
                    UPDATE borrow_records
                    SET return_date = :return_date,
                        fine_amount = :fine_amount,
                        status = 'returned'
                    WHERE id = :id AND status = 'borrowed'
                ");
                $upd_borrow->execute([
                    ':return_date' => $return_date,
                    ':fine_amount' => $fine_amount,
                    ':id'          => $record_id
                ]);

                if ($upd_borrow->rowCount() === 0) {
                    throw new Exception('Loan record was already updated or not found.');
                }

                // 2. Increment `available_copies` on `books`
                $upd_book = $db->prepare("
                    UPDATE books
                    SET available_copies = available_copies + 1,
                        status = 'available'
                    WHERE id = :book_id
                ");
                $upd_book->execute([':book_id' => $borrow['book_id']]);

                // Commit Transaction
                $db->commit();

                if ($fine_amount > 0) {
                    set_flash('warning', "Book '" . sanitize($borrow['book_title']) . "' returned by " . sanitize($borrow['member_name']) . " ({$late_days} days late). Incurred Fine: $" . number_format($fine_amount, 2) . ".");
                } else {
                    set_flash('success', "Book '" . sanitize($borrow['book_title']) . "' successfully returned on time by " . sanitize($borrow['member_name']) . ".");
                }

                header("Location: " . BASE_URL . "borrow/list_borrowed.php");
                exit;
            }

        } catch (Exception $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            $errors[] = 'A database error occurred while processing the book return: ' . $e->getMessage();
        }
    }
}

$page_title = "Return Book";
require_once dirname(__DIR__) . '/includes/header.php';
?>

<!-- Page Header -->
<div class="page-header">
    <div>
        <h1 class="page-title">Return Book</h1>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb text-muted">
                <li class="breadcrumb-item"><a href="<?php echo BASE_URL; ?>dashboard/index.php" class="text-decoration-none">Dashboard</a></li>
                <li class="breadcrumb-item"><a href="<?php echo BASE_URL; ?>borrow/list_borrowed.php" class="text-decoration-none">Circulation</a></li>
                <li class="breadcrumb-item active" aria-current="page">Return Book</li>
            </ol>
        </nav>
    </div>
    <div>
        <a href="<?php echo BASE_URL; ?>borrow/list_borrowed.php" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i>Back to Records
        </a>
    </div>
</div>

<div class="row justify-content-center">
    <div class="col-lg-9">
        <div class="card border shadow-sm">
            <div class="card-header bg-white py-3">
                <h5 class="card-title fw-bold mb-0 text-dark">
                    <i class="bi bi-journal-arrow-down me-2 text-muted"></i>Circulation Desk — Process Book Return
                </h5>
            </div>
            <div class="card-body p-4">
                <!-- Errors Notification -->
                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger alert-dismissible fade show mb-4" role="alert">
                        <div class="fw-bold mb-1"><i class="bi bi-exclamation-octagon-fill me-2"></i>Please fix the following:</div>
                        <ul class="mb-0 ps-3 small">
                            <?php foreach ($errors as $error): ?>
                                <li><?php echo sanitize($error); ?></li>
                            <?php endforeach; ?>
                        </ul>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endif; ?>

                <form action="<?php echo BASE_URL; ?>borrow/return_book.php" method="POST" class="needs-validation" novalidate id="returnBookForm">
                    <!-- Hidden Selected Record ID -->
                    <input type="hidden" name="record_id" id="selected_record_id" value="<?php echo $selected_record ? (int)$selected_record['id'] : ''; ?>" required>

                    <!-- Section 1: Search Active Borrow Record -->
                    <div class="mb-4">
                        <label class="form-label fw-semibold text-secondary small">Find Active Loan Record <span class="text-danger">*</span></label>
                        <div class="position-relative">
                            <div class="input-group">
                                <span class="input-group-text bg-light text-muted"><i class="bi bi-search"></i></span>
                                <input type="text" class="form-control" id="borrow_search_input" placeholder="Type member name, member code, book title, or accession number..." autocomplete="off" value="<?php echo $selected_record ? sanitize($selected_record['book_title']) . ' — ' . sanitize($selected_record['member_name']) . ' (' . sanitize($selected_record['member_code'] ?? 'ID #' . $selected_record['member_id']) . ')' : ''; ?>">
                                <button class="btn btn-outline-secondary" type="button" id="clear_borrow_btn" title="Clear selection">Clear</button>
                            </div>
                            <!-- Live Search Results Dropdown -->
                            <div id="borrow_results" class="list-group position-absolute w-100 shadow-sm mt-1 border-0" style="z-index: 1050; max-height: 250px; overflow-y: auto; display: none;"></div>
                        </div>
                    </div>

                    <!-- Section 2: Selected Record Details Card -->
                    <div id="loan_details_card" class="card border rounded-3 p-3 bg-light mb-4" style="<?php echo $selected_record ? '' : 'display: none !important;'; ?>">
                        <div class="row g-3 align-items-center">
                            <div class="col-md-6 border-end">
                                <small class="text-muted text-uppercase fw-semibold d-block" style="font-size: 0.7rem;">Book Information</small>
                                <h6 class="fw-bold text-dark mb-1" id="disp_book_title"><?php echo $selected_record ? sanitize($selected_record['book_title']) : ''; ?></h6>
                                <span class="badge bg-dark font-monospace" id="disp_accession"><?php echo $selected_record ? sanitize($selected_record['accession_number']) : ''; ?></span>
                            </div>
                            <div class="col-md-6 ps-md-3">
                                <small class="text-muted text-uppercase fw-semibold d-block" style="font-size: 0.7rem;">Borrower Information</small>
                                <h6 class="fw-bold text-dark mb-1" id="disp_member_name"><?php echo $selected_record ? sanitize($selected_record['member_name']) : ''; ?></h6>
                                <span class="badge bg-secondary font-monospace" id="disp_member_code"><?php echo $selected_record ? sanitize($selected_record['member_code'] ?? '') : ''; ?></span>
                                <small class="text-muted ms-2" id="disp_member_email"><?php echo $selected_record ? sanitize($selected_record['member_email']) : ''; ?></small>
                            </div>
                        </div>

                        <hr class="my-3">

                        <!-- Dates & Fine Metrics Summary -->
                        <div class="row g-2 text-center">
                            <div class="col-sm-3">
                                <div class="p-2 bg-white rounded border">
                                    <small class="text-muted d-block" style="font-size: 0.75rem;">Issue Date</small>
                                    <strong class="text-dark" id="disp_issue_date"><?php echo $selected_record ? date('M d, Y', strtotime($selected_record['issue_date'])) : ''; ?></strong>
                                </div>
                            </div>
                            <div class="col-sm-3">
                                <div class="p-2 bg-white rounded border">
                                    <small class="text-muted d-block" style="font-size: 0.75rem;">Due Date</small>
                                    <strong class="text-dark" id="disp_due_date"><?php echo $selected_record ? date('M d, Y', strtotime($selected_record['due_date'])) : ''; ?></strong>
                                </div>
                            </div>
                            <div class="col-sm-3">
                                <div class="p-2 bg-white rounded border">
                                    <small class="text-muted d-block" style="font-size: 0.75rem;">Overdue Days</small>
                                    <strong id="disp_late_days" class="<?php echo ($selected_record && $selected_record['is_overdue']) ? 'text-danger' : 'text-success'; ?>">
                                        <?php echo $selected_record ? $selected_record['late_days'] . ' day(s)' : '0 days'; ?>
                                    </strong>
                                </div>
                            </div>
                            <div class="col-sm-3">
                                <div class="p-2 bg-white rounded border">
                                    <small class="text-muted d-block" style="font-size: 0.75rem;">Calculated Fine</small>
                                    <strong id="disp_fine_amount" class="<?php echo ($selected_record && (float)$selected_record['fine_amount'] > 0) ? 'text-danger' : 'text-success'; ?>">
                                        $<?php echo $selected_record ? $selected_record['fine_amount'] : '0.00'; ?>
                                    </strong>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Section 3: Return Date Input -->
                    <div class="mb-4">
                        <label for="return_date" class="form-label fw-semibold text-secondary small">Return Date <span class="text-danger">*</span></label>
                        <input type="date" class="form-control" id="return_date" name="return_date" value="<?php echo date('Y-m-d'); ?>" required>
                        <div class="form-text text-muted small">Defaults to today's date. Fines will be calculated based on this date.</div>
                    </div>

                    <div class="d-flex justify-content-end gap-2 pt-3 border-top">
                        <a href="<?php echo BASE_URL; ?>borrow/list_borrowed.php" class="btn btn-outline-secondary">
                            Cancel
                        </a>
                        <button type="submit" class="btn btn-primary px-4" id="confirm_return_btn" onclick="return confirm('Confirm returning this book to library inventory?');">
                            <i class="bi bi-check2-circle me-1"></i>Confirm Book Return
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const baseUrl = '<?php echo BASE_URL; ?>';

    const borrowInput = document.getElementById('borrow_search_input');
    const borrowResults = document.getElementById('borrow_results');
    const borrowHidden = document.getElementById('selected_record_id');
    const loanCard = document.getElementById('loan_details_card');
    const clearBorrowBtn = document.getElementById('clear_borrow_btn');
    const returnDateInput = document.getElementById('return_date');

    let currentSelectedDueDate = '<?php echo $selected_record ? $selected_record['due_date'] : ''; ?>';
    let currentFinePerDay = <?php echo $selected_record ? (float)$selected_record['fine_per_day'] : 10.0; ?>;

    let borrowDebounce = null;

    borrowInput.addEventListener('input', function() {
        clearTimeout(borrowDebounce);
        const q = this.value.trim();
        if (q.length < 2) {
            borrowResults.style.display = 'none';
            return;
        }

        borrowDebounce = setTimeout(() => {
            fetch(`${baseUrl}borrow/ajax_search.php?action=search_borrows&q=${encodeURIComponent(q)}`)
                .then(res => res.json())
                .then(data => {
                    if (data.success && data.data.length > 0) {
                        borrowResults.innerHTML = data.data.map(b => `
                            <a href="#" class="list-group-item list-group-item-action borrow-item py-2"
                               data-id="${b.id}"
                               data-title="${b.book_title}"
                               data-acc="${b.accession_number}"
                               data-name="${b.member_name}"
                               data-code="${b.member_code || ''}"
                               data-email="${b.member_email}"
                               data-issuedate="${b.issue_date}"
                               data-duedate="${b.due_date}"
                               data-fineperday="${b.fine_per_day}"
                               data-isoverdue="${b.is_overdue}"
                               data-latedays="${b.late_days}"
                               data-fine="${b.estimated_fine}">
                                <div class="d-flex justify-content-between align-items-center">
                                    <strong class="text-dark">${b.book_title}</strong>
                                    <span class="badge ${b.is_overdue ? 'bg-danger' : 'bg-success'}">${b.is_overdue ? 'Overdue (' + b.late_days + 'd)' : 'On Time'}</span>
                                </div>
                                <div class="d-flex justify-content-between text-muted small">
                                    <span>Borrower: ${b.member_name} (${b.member_code || ''})</span>
                                    <span>Due: ${b.due_date}</span>
                                </div>
                            </a>
                        `).join('');
                        borrowResults.style.display = 'block';
                    } else {
                        borrowResults.innerHTML = `<div class="list-group-item text-muted py-2 small">No active loan records found matching "${q}"</div>`;
                        borrowResults.style.display = 'block';
                    }
                });
        }, 250);
    });

    borrowResults.addEventListener('click', function(e) {
        const item = e.target.closest('.borrow-item');
        if (item) {
            e.preventDefault();
            const id = item.dataset.id;
            const title = item.dataset.title;
            const acc = item.dataset.acc;
            const name = item.dataset.name;
            const code = item.dataset.code;
            const email = item.dataset.email;
            const issueDate = item.dataset.issuedate;
            const dueDate = item.dataset.duedate;
            const fineRate = parseFloat(item.dataset.fineperday);

            currentSelectedDueDate = dueDate;
            currentFinePerDay = fineRate;

            borrowHidden.value = id;
            borrowInput.value = `${title} — ${name} (${code})`;

            document.getElementById('disp_book_title').textContent = title;
            document.getElementById('disp_accession').textContent = acc;
            document.getElementById('disp_member_name').textContent = name;
            document.getElementById('disp_member_code').textContent = code;
            document.getElementById('disp_member_email').textContent = email;
            document.getElementById('disp_issue_date').textContent = issueDate;
            document.getElementById('disp_due_date').textContent = dueDate;

            recomputeFine();

            loanCard.style.display = 'block';
            borrowResults.style.display = 'none';
        }
    });

    function recomputeFine() {
        if (!currentSelectedDueDate) return;
        const returnDateVal = new Date(returnDateInput.value);
        const dueDateVal = new Date(currentSelectedDueDate);

        let lateDays = 0;
        let fine = 0;

        if (returnDateVal > dueDateVal) {
            const diffTime = Math.abs(returnDateVal - dueDateVal);
            lateDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24));
            fine = lateDays * currentFinePerDay;
        }

        const lateDaysElem = document.getElementById('disp_late_days');
        const fineAmountElem = document.getElementById('disp_fine_amount');

        lateDaysElem.textContent = `${lateDays} day(s)`;
        lateDaysElem.className = (lateDays > 0) ? 'text-danger' : 'text-success';

        fineAmountElem.textContent = `$${fine.toFixed(2)}`;
        fineAmountElem.className = (fine > 0) ? 'text-danger' : 'text-success';
    }

    returnDateInput.addEventListener('change', recomputeFine);

    clearBorrowBtn.addEventListener('click', function() {
        borrowHidden.value = '';
        borrowInput.value = '';
        currentSelectedDueDate = '';
        loanCard.style.display = 'none';
        borrowResults.style.display = 'none';
    });

    document.addEventListener('click', function(e) {
        if (!e.target.closest('#borrow_search_input') && !e.target.closest('#borrow_results')) {
            borrowResults.style.display = 'none';
        }
    });
});
</script>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
