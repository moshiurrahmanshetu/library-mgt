<?php
/**
 * Circulation Management - Issue Book to Member
 * Library Management System - Phase 4
 */

require_once dirname(__DIR__) . '/includes/auth_check.php';

// Only Admin and Librarian can issue books
require_role(['admin', 'librarian']);

$db = getDBConnection();
$errors = [];

// Pre-fill parameters if redirected from Member or Book views
$prefill_member_id = isset($_GET['member_id']) ? (int)$_GET['member_id'] : 0;
$prefill_book_id   = isset($_GET['book_id']) ? (int)$_GET['book_id'] : 0;

$selected_member = null;
$selected_book   = null;

if ($prefill_member_id > 0) {
    $m_stmt = $db->prepare("
        SELECT u.id, u.full_name, u.email, mp.member_code, u.status 
        FROM users u 
        LEFT JOIN member_profiles mp ON u.id = mp.user_id 
        WHERE u.id = :id AND u.status = 'active' LIMIT 1
    ");
    $m_stmt->execute([':id' => $prefill_member_id]);
    $selected_member = $m_stmt->fetch();
}

if ($prefill_book_id > 0) {
    $b_stmt = $db->prepare("
        SELECT id, title, accession_number, available_copies, status 
        FROM books 
        WHERE id = :id AND available_copies > 0 LIMIT 1
    ");
    $b_stmt->execute([':id' => $prefill_book_id]);
    $selected_book = $b_stmt->fetch();
}

$issue_date = date('Y-m-d');
$due_date   = date('Y-m-d', strtotime('+14 days'));

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $member_id  = isset($_POST['member_id']) ? (int)$_POST['member_id'] : 0;
    $book_id    = isset($_POST['book_id']) ? (int)$_POST['book_id'] : 0;
    $issue_date = isset($_POST['issue_date']) ? trim($_POST['issue_date']) : date('Y-m-d');
    $due_date   = isset($_POST['due_date']) ? trim($_POST['due_date']) : date('Y-m-d', strtotime('+14 days'));
    $issued_by  = (int)$_SESSION['user_id'];

    // Validation
    if ($member_id <= 0) {
        $errors[] = 'Please search and select an active library member.';
    }

    if ($book_id <= 0) {
        $errors[] = 'Please search and select an available book copy.';
    }

    if (empty($issue_date) || !strtotime($issue_date)) {
        $errors[] = 'Please enter a valid issue date.';
    }

    if (empty($due_date) || !strtotime($due_date)) {
        $errors[] = 'Please enter a valid due date.';
    } elseif ($due_date <= $issue_date) {
        $errors[] = 'Due date must be after the issue date.';
    }

    if (empty($errors)) {
        try {
            // Re-verify Member (Active status and member role)
            $mem_check = $db->prepare("
                SELECT u.id, u.full_name, u.status, r.role_name 
                FROM users u
                INNER JOIN roles r ON u.role_id = r.id
                WHERE u.id = :id
                LIMIT 1
            ");
            $mem_check->execute([':id' => $member_id]);
            $member_row = $mem_check->fetch();

            if (!$member_row || $member_row['role_name'] !== 'member') {
                $errors[] = 'Selected member does not exist.';
            } elseif ($member_row['status'] !== 'active') {
                $errors[] = "Member account is currently '{$member_row['status']}'. Books can only be issued to active members.";
            }

            // Re-verify Book Availability
            $book_check = $db->prepare("
                SELECT id, title, available_copies, status 
                FROM books 
                WHERE id = :id 
                LIMIT 1
            ");
            $book_check->execute([':id' => $book_id]);
            $book_row = $book_check->fetch();

            if (!$book_row) {
                $errors[] = 'Selected book does not exist in the library catalog.';
            } elseif ((int)$book_row['available_copies'] <= 0) {
                $errors[] = "No available copies remaining for '{$book_row['title']}'. All copies are currently issued.";
            }

            if (empty($errors)) {
                // =============================================================
                // Atomic Database Transaction for Issue Operation
                // =============================================================
                $db->beginTransaction();

                // 1. Insert into `borrow_records`
                $insert_borrow = $db->prepare("
                    INSERT INTO borrow_records (book_id, member_id, issued_by, issue_date, due_date, fine_per_day, status)
                    VALUES (:book_id, :member_id, :issued_by, :issue_date, :due_date, 10.00, 'borrowed')
                ");
                $insert_borrow->execute([
                    ':book_id'    => $book_id,
                    ':member_id'  => $member_id,
                    ':issued_by'  => $issued_by,
                    ':issue_date' => $issue_date,
                    ':due_date'   => $due_date
                ]);

                // 2. Decrement `available_copies` on `books`
                $update_book = $db->prepare("
                    UPDATE books
                    SET available_copies = available_copies - 1,
                        status = CASE WHEN (available_copies - 1) <= 0 THEN 'unavailable' ELSE 'available' END
                    WHERE id = :book_id AND available_copies > 0
                ");
                $update_book->execute([':book_id' => $book_id]);

                if ($update_book->rowCount() === 0) {
                    throw new Exception('Could not allocate book copy. It may have just been issued by another librarian.');
                }

                // Commit Transaction
                $db->commit();

                set_flash('success', "Book '" . sanitize($book_row['title']) . "' successfully issued to " . sanitize($member_row['full_name']) . ". Due Date: " . date('M d, Y', strtotime($due_date)));
                header("Location: " . BASE_URL . "borrow/list_borrowed.php");
                exit;
            }

        } catch (Exception $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            $errors[] = 'A database error occurred during book issuance: ' . $e->getMessage();
        }
    }
}

$page_title = "Issue Book";
require_once dirname(__DIR__) . '/includes/header.php';
?>

<!-- Page Header -->
<div class="page-header">
    <div>
        <h1 class="page-title">Issue Book</h1>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb text-muted">
                <li class="breadcrumb-item"><a href="<?php echo BASE_URL; ?>dashboard/index.php" class="text-decoration-none">Dashboard</a></li>
                <li class="breadcrumb-item"><a href="<?php echo BASE_URL; ?>borrow/list_borrowed.php" class="text-decoration-none">Circulation</a></li>
                <li class="breadcrumb-item active" aria-current="page">Issue Book</li>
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
                    <i class="bi bi-journal-arrow-up me-2 text-muted"></i>Circulation Desk — Issue Book Form
                </h5>
            </div>
            <div class="card-body p-4">
                <!-- Errors Notification -->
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

                <form action="<?php echo BASE_URL; ?>borrow/issue_book.php" method="POST" class="needs-validation" novalidate id="issueBookForm">
                    <!-- Hidden IDs -->
                    <input type="hidden" name="member_id" id="selected_member_id" value="<?php echo $selected_member ? (int)$selected_member['id'] : ''; ?>" required>
                    <input type="hidden" name="book_id" id="selected_book_id" value="<?php echo $selected_book ? (int)$selected_book['id'] : ''; ?>" required>

                    <!-- Section 1: Member Selection -->
                    <div class="mb-4">
                        <label class="form-label fw-semibold text-secondary small">Select Member <span class="text-danger">*</span></label>
                        <div class="position-relative">
                            <div class="input-group">
                                <span class="input-group-text bg-light text-muted"><i class="bi bi-person-search"></i></span>
                                <input type="text" class="form-control" id="member_search_input" placeholder="Type member name, email, or member code (e.g. MEM-0001)..." autocomplete="off" value="<?php echo $selected_member ? sanitize($selected_member['full_name']) . ' (' . sanitize($selected_member['member_code'] ?? 'ID #' . $selected_member['id']) . ')' : ''; ?>">
                                <button class="btn btn-outline-secondary" type="button" id="clear_member_btn" title="Clear selection">Clear</button>
                            </div>
                            <!-- Live Search Results Dropdown -->
                            <div id="member_results" class="list-group position-absolute w-100 shadow-sm mt-1 border-0" style="z-index: 1050; max-height: 220px; overflow-y: auto; display: none;"></div>
                        </div>
                        <div id="member_selected_card" class="mt-2 p-2 px-3 rounded bg-light border d-flex align-items-center justify-content-between" style="<?php echo $selected_member ? '' : 'display: none !important;'; ?>">
                            <div class="small">
                                <strong id="member_disp_name" class="text-dark"><?php echo $selected_member ? sanitize($selected_member['full_name']) : ''; ?></strong>
                                <span id="member_disp_code" class="badge bg-secondary ms-2"><?php echo $selected_member ? sanitize($selected_member['member_code'] ?? '') : ''; ?></span>
                                <span id="member_disp_email" class="text-muted ms-2"><?php echo $selected_member ? sanitize($selected_member['email']) : ''; ?></span>
                            </div>
                            <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25">Active Member</span>
                        </div>
                    </div>

                    <!-- Section 2: Book Selection -->
                    <div class="mb-4">
                        <label class="form-label fw-semibold text-secondary small">Select Book <span class="text-danger">*</span></label>
                        <div class="position-relative">
                            <div class="input-group">
                                <span class="input-group-text bg-light text-muted"><i class="bi bi-book"></i></span>
                                <input type="text" class="form-control" id="book_search_input" placeholder="Type book title, author, ISBN, or accession number (e.g. ACC-PROG-001)..." autocomplete="off" value="<?php echo $selected_book ? sanitize($selected_book['title']) . ' [' . sanitize($selected_book['accession_number']) . ']' : ''; ?>">
                                <button class="btn btn-outline-secondary" type="button" id="clear_book_btn" title="Clear selection">Clear</button>
                            </div>
                            <!-- Live Search Results Dropdown -->
                            <div id="book_results" class="list-group position-absolute w-100 shadow-sm mt-1 border-0" style="z-index: 1050; max-height: 220px; overflow-y: auto; display: none;"></div>
                        </div>
                        <div id="book_selected_card" class="mt-2 p-2 px-3 rounded bg-light border d-flex align-items-center justify-content-between" style="<?php echo $selected_book ? '' : 'display: none !important;'; ?>">
                            <div class="small">
                                <strong id="book_disp_title" class="text-dark"><?php echo $selected_book ? sanitize($selected_book['title']) : ''; ?></strong>
                                <span id="book_disp_acc" class="badge bg-dark font-monospace ms-2"><?php echo $selected_book ? sanitize($selected_book['accession_number']) : ''; ?></span>
                            </div>
                            <span id="book_disp_copies" class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25">
                                <?php echo $selected_book ? (int)$selected_book['available_copies'] . ' Available' : ''; ?>
                            </span>
                        </div>
                    </div>

                    <!-- Section 3: Dates -->
                    <div class="row mb-4">
                        <div class="col-md-6 mb-3 mb-md-0">
                            <label for="issue_date" class="form-label fw-semibold text-secondary small">Issue Date <span class="text-danger">*</span></label>
                            <input type="date" class="form-control" id="issue_date" name="issue_date" value="<?php echo sanitize($issue_date); ?>" required>
                            <div class="invalid-feedback">Valid issue date required.</div>
                        </div>
                        <div class="col-md-6">
                            <label for="due_date" class="form-label fw-semibold text-secondary small">Due Date <span class="text-danger">*</span></label>
                            <input type="date" class="form-control" id="due_date" name="due_date" value="<?php echo sanitize($due_date); ?>" required>
                            <div class="form-text text-muted small">Standard borrowing duration: 14 days.</div>
                            <div class="invalid-feedback">Due date must be after issue date.</div>
                        </div>
                    </div>

                    <div class="d-flex justify-content-end gap-2 pt-3 border-top">
                        <a href="<?php echo BASE_URL; ?>borrow/list_borrowed.php" class="btn btn-outline-secondary">
                            Cancel
                        </a>
                        <button type="submit" class="btn btn-primary px-4">
                            <i class="bi bi-check2-circle me-1"></i>Confirm & Issue Book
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

    // Member Search Handling
    const memberInput = document.getElementById('member_search_input');
    const memberResults = document.getElementById('member_results');
    const memberHidden = document.getElementById('selected_member_id');
    const memberCard = document.getElementById('member_selected_card');
    const clearMemberBtn = document.getElementById('clear_member_btn');

    let memberDebounce = null;

    memberInput.addEventListener('input', function() {
        clearTimeout(memberDebounce);
        const q = this.value.trim();
        if (q.length < 2) {
            memberResults.style.display = 'none';
            return;
        }

        memberDebounce = setTimeout(() => {
            fetch(`${baseUrl}borrow/ajax_search.php?action=search_members&q=${encodeURIComponent(q)}`)
                .then(res => res.json())
                .then(data => {
                    if (data.success && data.data.length > 0) {
                        memberResults.innerHTML = data.data.map(m => `
                            <a href="#" class="list-group-item list-group-item-action member-item py-2" data-id="${m.id}" data-name="${m.full_name}" data-code="${m.member_code || ''}" data-email="${m.email}">
                                <div class="d-flex justify-content-between align-items-center">
                                    <strong class="text-dark">${m.full_name}</strong>
                                    <span class="badge bg-secondary font-monospace">${m.member_code || 'ID #' + m.id}</span>
                                </div>
                                <small class="text-muted">${m.email} | ${m.phone || 'No phone'}</small>
                            </a>
                        `).join('');
                        memberResults.style.display = 'block';
                    } else {
                        memberResults.innerHTML = `<div class="list-group-item text-muted py-2 small">No active members found matching "${q}"</div>`;
                        memberResults.style.display = 'block';
                    }
                });
        }, 250);
    });

    memberResults.addEventListener('click', function(e) {
        const item = e.target.closest('.member-item');
        if (item) {
            e.preventDefault();
            const id = item.dataset.id;
            const name = item.dataset.name;
            const code = item.dataset.code;
            const email = item.dataset.email;

            memberHidden.value = id;
            memberInput.value = `${name} (${code})`;
            document.getElementById('member_disp_name').textContent = name;
            document.getElementById('member_disp_code').textContent = code;
            document.getElementById('member_disp_email').textContent = email;
            memberCard.style.display = 'flex';
            memberResults.style.display = 'none';
        }
    });

    clearMemberBtn.addEventListener('click', function() {
        memberHidden.value = '';
        memberInput.value = '';
        memberCard.style.display = 'none';
        memberResults.style.display = 'none';
    });

    // Book Search Handling
    const bookInput = document.getElementById('book_search_input');
    const bookResults = document.getElementById('book_results');
    const bookHidden = document.getElementById('selected_book_id');
    const bookCard = document.getElementById('book_selected_card');
    const clearBookBtn = document.getElementById('clear_book_btn');

    let bookDebounce = null;

    bookInput.addEventListener('input', function() {
        clearTimeout(bookDebounce);
        const q = this.value.trim();
        if (q.length < 2) {
            bookResults.style.display = 'none';
            return;
        }

        bookDebounce = setTimeout(() => {
            fetch(`${baseUrl}borrow/ajax_search.php?action=search_books&q=${encodeURIComponent(q)}`)
                .then(res => res.json())
                .then(data => {
                    if (data.success && data.data.length > 0) {
                        bookResults.innerHTML = data.data.map(b => `
                            <a href="#" class="list-group-item list-group-item-action book-item py-2" data-id="${b.id}" data-title="${b.title}" data-acc="${b.accession_number}" data-avail="${b.available_copies}" data-shelf="${b.shelf_location || ''}">
                                <div class="d-flex justify-content-between align-items-center">
                                    <strong class="text-dark">${b.title}</strong>
                                    <span class="badge bg-dark font-monospace">${b.accession_number}</span>
                                </div>
                                <div class="d-flex justify-content-between text-muted small">
                                    <span>By ${b.author} (${b.category_name})</span>
                                    <span class="text-success fw-semibold">${b.available_copies} available</span>
                                </div>
                            </a>
                        `).join('');
                        bookResults.style.display = 'block';
                    } else {
                        bookResults.innerHTML = `<div class="list-group-item text-muted py-2 small">No available books found matching "${q}"</div>`;
                        bookResults.style.display = 'block';
                    }
                });
        }, 250);
    });

    bookResults.addEventListener('click', function(e) {
        const item = e.target.closest('.book-item');
        if (item) {
            e.preventDefault();
            const id = item.dataset.id;
            const title = item.dataset.title;
            const acc = item.dataset.acc;
            const avail = item.dataset.avail;

            bookHidden.value = id;
            bookInput.value = `${title} [${acc}]`;
            document.getElementById('book_disp_title').textContent = title;
            document.getElementById('book_disp_acc').textContent = acc;
            document.getElementById('book_disp_copies').textContent = `${avail} Available`;
            bookCard.style.display = 'flex';
            bookResults.style.display = 'none';
        }
    });

    clearBookBtn.addEventListener('click', function() {
        bookHidden.value = '';
        bookInput.value = '';
        bookCard.style.display = 'none';
        bookResults.style.display = 'none';
    });

    // Close search lists on outside click
    document.addEventListener('click', function(e) {
        if (!e.target.closest('#member_search_input') && !e.target.closest('#member_results')) {
            memberResults.style.display = 'none';
        }
        if (!e.target.closest('#book_search_input') && !e.target.closest('#book_results')) {
            bookResults.style.display = 'none';
        }
    });
});
</script>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
