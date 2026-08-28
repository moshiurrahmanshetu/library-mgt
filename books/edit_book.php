<?php
/**
 * Book Management - Edit Book
 * Library Management System - Phase 2
 */

require_once dirname(__DIR__) . '/includes/auth_check.php';

// Only Admin and Librarian can edit books
require_role(['admin', 'librarian']);

$book_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$errors = [];

if ($book_id <= 0) {
    set_flash('error', 'Invalid book ID specified.');
    header("Location: " . BASE_URL . "books/list_books.php");
    exit;
}

$db = getDBConnection();

// Fetch categories for select dropdown
try {
    $cat_stmt = $db->query("SELECT id, category_name FROM categories ORDER BY category_name ASC");
    $categories = $cat_stmt->fetchAll();
} catch (PDOException $e) {
    $categories = [];
}

// Fetch existing book record
try {
    $stmt = $db->prepare("SELECT * FROM books WHERE id = :id LIMIT 1");
    $stmt->execute([':id' => $book_id]);
    $book = $stmt->fetch();

    if (!$book) {
        set_flash('error', 'Book not found in the catalog.');
        header("Location: " . BASE_URL . "books/list_books.php");
        exit;
    }
} catch (PDOException $e) {
    set_flash('error', 'Database error retrieving book details.');
    header("Location: " . BASE_URL . "books/list_books.php");
    exit;
}

// Calculate currently issued copies (for Phase 4 borrowing validation)
$current_total     = (int)$book['total_copies'];
$current_available = (int)$book['available_copies'];
$issued_copies     = max(0, $current_total - $current_available);

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accession_number = isset($_POST['accession_number']) ? trim($_POST['accession_number']) : '';
    $isbn             = isset($_POST['isbn']) ? trim($_POST['isbn']) : '';
    $title            = isset($_POST['title']) ? trim($_POST['title']) : '';
    $author           = isset($_POST['author']) ? trim($_POST['author']) : '';
    $category_id      = isset($_POST['category_id']) ? (int)$_POST['category_id'] : 0;
    $publisher        = isset($_POST['publisher']) ? trim($_POST['publisher']) : '';
    $publication_year = !empty($_POST['publication_year']) ? (int)$_POST['publication_year'] : null;
    $shelf_location   = isset($_POST['shelf_location']) ? trim($_POST['shelf_location']) : '';
    $total_copies     = isset($_POST['total_copies']) ? (int)$_POST['total_copies'] : 1;
    $description      = isset($_POST['description']) ? trim($_POST['description']) : '';

    // Validation
    if (empty($accession_number)) {
        $errors[] = 'Accession number is required.';
    } elseif (strlen($accession_number) > 50) {
        $errors[] = 'Accession number cannot exceed 50 characters.';
    }

    if (empty($title)) {
        $errors[] = 'Book title is required.';
    } elseif (strlen($title) > 255) {
        $errors[] = 'Title cannot exceed 255 characters.';
    }

    if (empty($author)) {
        $errors[] = 'Author name is required.';
    } elseif (strlen($author) > 255) {
        $errors[] = 'Author name cannot exceed 255 characters.';
    }

    if ($category_id <= 0) {
        $errors[] = 'Please select a valid book category.';
    }

    if ($total_copies < 1) {
        $errors[] = 'Total copies must be at least 1.';
    } elseif ($total_copies < $issued_copies) {
        // Validation for copies reduction vs active borrowed copies
        $errors[] = "Total copies cannot be reduced below the {$issued_copies} currently borrowed/issued copy(ies).";
    }

    if ($publication_year !== null && ($publication_year < 1000 || $publication_year > ((int)date('Y') + 1))) {
        $errors[] = 'Please enter a valid publication year.';
    }

    if (empty($errors)) {
        try {
            // Check accession number uniqueness excluding current book ID
            $check_acc = $db->prepare("SELECT id FROM books WHERE accession_number = :acc AND id != :id LIMIT 1");
            $check_acc->execute([':acc' => $accession_number, ':id' => $book_id]);
            if ($check_acc->fetch()) {
                $errors[] = 'Another book is already registered with this Accession Number.';
            } else {
                // Compute new available copies and status
                $new_available = $total_copies - $issued_copies;
                $status = ($new_available > 0) ? 'available' : 'unavailable';

                $update_stmt = $db->prepare("
                    UPDATE books SET
                        accession_number = :acc,
                        isbn = :isbn,
                        title = :title,
                        author = :author,
                        category_id = :cat_id,
                        publisher = :publisher,
                        publication_year = :year,
                        shelf_location = :shelf,
                        total_copies = :total,
                        available_copies = :avail,
                        status = :status,
                        description = :desc
                    WHERE id = :id
                ");

                $update_stmt->execute([
                    ':acc'       => $accession_number,
                    ':isbn'      => !empty($isbn) ? $isbn : null,
                    ':title'     => $title,
                    ':author'    => $author,
                    ':cat_id'    => $category_id,
                    ':publisher' => !empty($publisher) ? $publisher : null,
                    ':year'      => $publication_year,
                    ':shelf'     => !empty($shelf_location) ? $shelf_location : null,
                    ':total'     => $total_copies,
                    ':avail'     => $new_available,
                    ':status'    => $status,
                    ':desc'      => !empty($description) ? $description : null,
                    ':id'        => $book_id
                ]);

                set_flash('success', "Book '" . sanitize($title) . "' has been updated successfully.");
                header("Location: " . BASE_URL . "books/list_books.php");
                exit;
            }
        } catch (PDOException $e) {
            $errors[] = 'A database error occurred while updating the book.';
        }
    }

    // Preserve edited fields on validation error
    $book['accession_number'] = $accession_number;
    $book['isbn']             = $isbn;
    $book['title']            = $title;
    $book['author']           = $author;
    $book['category_id']      = $category_id;
    $book['publisher']        = $publisher;
    $book['publication_year'] = $publication_year;
    $book['shelf_location']   = $shelf_location;
    $book['total_copies']     = $total_copies;
    $book['description']      = $description;
}

$page_title = "Edit Book";
require_once dirname(__DIR__) . '/includes/header.php';
?>

<!-- Page Header -->
<div class="page-header">
    <div>
        <h1 class="page-title">Edit Book</h1>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb text-muted">
                <li class="breadcrumb-item"><a href="<?php echo BASE_URL; ?>dashboard/index.php" class="text-decoration-none">Dashboard</a></li>
                <li class="breadcrumb-item"><a href="<?php echo BASE_URL; ?>books/list_books.php" class="text-decoration-none">Books</a></li>
                <li class="breadcrumb-item active" aria-current="page">Edit Book</li>
            </ol>
        </nav>
    </div>
    <div>
        <a href="<?php echo BASE_URL; ?>books/list_books.php" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i>Back to Books
        </a>
    </div>
</div>

<div class="row justify-content-center">
    <div class="col-lg-10">
        <div class="card border shadow-sm">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h5 class="card-title fw-bold mb-0 text-dark">
                    <i class="bi bi-pencil-square me-2 text-muted"></i>Modify Book Catalog Details
                </h5>
                <span class="badge bg-light text-muted border">ID #<?php echo (int)$book['id']; ?></span>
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

                <form action="<?php echo BASE_URL; ?>books/edit_book.php?id=<?php echo $book_id; ?>" method="POST" class="needs-validation" novalidate>
                    <!-- Row 1: Accession Number & ISBN -->
                    <div class="row mb-3">
                        <div class="col-md-6 mb-3 mb-md-0">
                            <label for="accession_number" class="form-label fw-semibold text-secondary small">Accession Number <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="accession_number" name="accession_number" value="<?php echo sanitize($book['accession_number']); ?>" required maxlength="50">
                            <div class="invalid-feedback">Unique accession number is required.</div>
                        </div>
                        <div class="col-md-6">
                            <label for="isbn" class="form-label fw-semibold text-secondary small">ISBN (Optional)</label>
                            <input type="text" class="form-control" id="isbn" name="isbn" value="<?php echo sanitize($book['isbn']); ?>" maxlength="30">
                        </div>
                    </div>

                    <!-- Row 2: Title & Category -->
                    <div class="row mb-3">
                        <div class="col-md-8 mb-3 mb-md-0">
                            <label for="title" class="form-label fw-semibold text-secondary small">Book Title <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="title" name="title" value="<?php echo sanitize($book['title']); ?>" required maxlength="255">
                            <div class="invalid-feedback">Book title is required.</div>
                        </div>
                        <div class="col-md-4">
                            <label for="category_id" class="form-label fw-semibold text-secondary small">Category <span class="text-danger">*</span></label>
                            <select class="form-select" id="category_id" name="category_id" required>
                                <option value="">Select Category</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?php echo (int)$cat['id']; ?>" <?php echo ((int)$book['category_id'] === (int)$cat['id']) ? 'selected' : ''; ?>>
                                        <?php echo sanitize($cat['category_name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <div class="invalid-feedback">Please select a category.</div>
                        </div>
                    </div>

                    <!-- Row 3: Author & Publisher -->
                    <div class="row mb-3">
                        <div class="col-md-6 mb-3 mb-md-0">
                            <label for="author" class="form-label fw-semibold text-secondary small">Author(s) <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="author" name="author" value="<?php echo sanitize($book['author']); ?>" required maxlength="255">
                            <div class="invalid-feedback">Author name is required.</div>
                        </div>
                        <div class="col-md-6">
                            <label for="publisher" class="form-label fw-semibold text-secondary small">Publisher</label>
                            <input type="text" class="form-control" id="publisher" name="publisher" value="<?php echo sanitize($book['publisher']); ?>" maxlength="150">
                        </div>
                    </div>

                    <!-- Row 4: Year, Shelf Location, Total Copies -->
                    <div class="row mb-3">
                        <div class="col-md-4 mb-3 mb-md-0">
                            <label for="publication_year" class="form-label fw-semibold text-secondary small">Publication Year</label>
                            <input type="number" class="form-control" id="publication_year" name="publication_year" min="1000" max="<?php echo date('Y') + 1; ?>" value="<?php echo sanitize($book['publication_year']); ?>">
                        </div>
                        <div class="col-md-4 mb-3 mb-md-0">
                            <label for="shelf_location" class="form-label fw-semibold text-secondary small">Shelf Location</label>
                            <input type="text" class="form-control" id="shelf_location" name="shelf_location" value="<?php echo sanitize($book['shelf_location']); ?>" maxlength="50">
                        </div>
                        <div class="col-md-4">
                            <label for="total_copies" class="form-label fw-semibold text-secondary small">Total Copies <span class="text-danger">*</span></label>
                            <input type="number" class="form-control" id="total_copies" name="total_copies" min="1" max="1000" value="<?php echo (int)$book['total_copies']; ?>" required>
                            <div class="form-text small text-muted">
                                Currently Available: <strong><?php echo (int)$book['available_copies']; ?></strong> | Currently Issued: <strong><?php echo $issued_copies; ?></strong>
                            </div>
                        </div>
                    </div>

                    <!-- Description -->
                    <div class="mb-4">
                        <label for="description" class="form-label fw-semibold text-secondary small">Book Summary / Description</label>
                        <textarea class="form-control" id="description" name="description" rows="4"><?php echo sanitize($book['description']); ?></textarea>
                    </div>

                    <div class="d-flex justify-content-end gap-2 pt-3 border-top">
                        <a href="<?php echo BASE_URL; ?>books/list_books.php" class="btn btn-outline-secondary">
                            Cancel
                        </a>
                        <button type="submit" class="btn btn-primary px-4">
                            <i class="bi bi-check2-circle me-1"></i>Save Changes
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
