<?php
/**
 * Book Management - Add Book
 * Library Management System - Phase 2
 */

require_once dirname(__DIR__) . '/includes/auth_check.php';

// Only Admin and Librarian can add books
require_role(['admin', 'librarian']);

$db = getDBConnection();
$errors = [];

// Fetch categories for dropdown
try {
    $cat_stmt = $db->query("SELECT id, category_name FROM categories ORDER BY category_name ASC");
    $categories = $cat_stmt->fetchAll();
} catch (PDOException $e) {
    $categories = [];
}

// Form Data Default Values
$form_data = [
    'accession_number' => '',
    'isbn'             => '',
    'title'            => '',
    'author'           => '',
    'category_id'      => '',
    'publisher'        => '',
    'publication_year' => '',
    'shelf_location'   => '',
    'total_copies'     => 1,
    'description'      => ''
];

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

    $form_data = [
        'accession_number' => $accession_number,
        'isbn'             => $isbn,
        'title'            => $title,
        'author'           => $author,
        'category_id'      => $category_id,
        'publisher'        => $publisher,
        'publication_year' => $publication_year,
        'shelf_location'   => $shelf_location,
        'total_copies'     => $total_copies,
        'description'      => $description
    ];

    // Server-side validation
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
    }

    if ($publication_year !== null && ($publication_year < 1000 || $publication_year > ((int)date('Y') + 1))) {
        $errors[] = 'Please enter a valid publication year.';
    }

    // Check duplicate accession number
    if (empty($errors)) {
        try {
            $check_acc = $db->prepare("SELECT id FROM books WHERE accession_number = :acc LIMIT 1");
            $check_acc->execute([':acc' => $accession_number]);
            if ($check_acc->fetch()) {
                $errors[] = 'A book with this Accession Number already exists in the system.';
            } else {
                // Check category existence
                $check_cat = $db->prepare("SELECT id FROM categories WHERE id = :cat_id LIMIT 1");
                $check_cat->execute([':cat_id' => $category_id]);
                if (!$check_cat->fetch()) {
                    $errors[] = 'Selected category does not exist.';
                } else {
                    // On book creation, available_copies is automatically set to total_copies
                    $available_copies = $total_copies;
                    $status = ($available_copies > 0) ? 'available' : 'unavailable';

                    $insert_stmt = $db->prepare("
                        INSERT INTO books (
                            accession_number, isbn, title, author, category_id,
                            publisher, publication_year, shelf_location,
                            total_copies, available_copies, status, description
                        ) VALUES (
                            :acc, :isbn, :title, :author, :cat_id,
                            :publisher, :year, :shelf,
                            :total, :avail, :status, :desc
                        )
                    ");

                    $insert_stmt->execute([
                        ':acc'       => $accession_number,
                        ':isbn'      => !empty($isbn) ? $isbn : null,
                        ':title'     => $title,
                        ':author'    => $author,
                        ':cat_id'    => $category_id,
                        ':publisher' => !empty($publisher) ? $publisher : null,
                        ':year'      => $publication_year,
                        ':shelf'     => !empty($shelf_location) ? $shelf_location : null,
                        ':total'     => $total_copies,
                        ':avail'     => $available_copies,
                        ':status'    => $status,
                        ':desc'      => !empty($description) ? $description : null
                    ]);

                    set_flash('success', "Book '" . sanitize($title) . "' has been added to the library catalog.");
                    header("Location: " . BASE_URL . "books/list_books.php");
                    exit;
                }
            }
        } catch (PDOException $e) {
            $errors[] = 'A database error occurred while adding the book.';
        }
    }
}

$page_title = "Add New Book";
require_once dirname(__DIR__) . '/includes/header.php';
?>

<!-- Page Header -->
<div class="page-header">
    <div>
        <h1 class="page-title">Add New Book</h1>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb text-muted">
                <li class="breadcrumb-item"><a href="<?php echo BASE_URL; ?>dashboard/index.php" class="text-decoration-none">Dashboard</a></li>
                <li class="breadcrumb-item"><a href="<?php echo BASE_URL; ?>books/list_books.php" class="text-decoration-none">Books</a></li>
                <li class="breadcrumb-item active" aria-current="page">Add Book</li>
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
            <div class="card-header bg-white py-3">
                <h5 class="card-title fw-bold mb-0 text-dark">
                    <i class="bi bi-journal-plus me-2 text-muted"></i>Book Catalog Information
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

                <form action="<?php echo BASE_URL; ?>books/add_book.php" method="POST" class="needs-validation" novalidate>
                    <!-- Row 1: Accession Number & ISBN -->
                    <div class="row mb-3">
                        <div class="col-md-6 mb-3 mb-md-0">
                            <label for="accession_number" class="form-label fw-semibold text-secondary small">Accession Number <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="accession_number" name="accession_number" placeholder="e.g. ACC-PROG-101" value="<?php echo sanitize($form_data['accession_number']); ?>" required maxlength="50" autofocus>
                            <div class="invalid-feedback">Unique accession number is required.</div>
                        </div>
                        <div class="col-md-6">
                            <label for="isbn" class="form-label fw-semibold text-secondary small">ISBN (Optional)</label>
                            <input type="text" class="form-control" id="isbn" name="isbn" placeholder="e.g. 978-0132350884" value="<?php echo sanitize($form_data['isbn']); ?>" maxlength="30">
                        </div>
                    </div>

                    <!-- Row 2: Title & Author -->
                    <div class="row mb-3">
                        <div class="col-md-8 mb-3 mb-md-0">
                            <label for="title" class="form-label fw-semibold text-secondary small">Book Title <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="title" name="title" placeholder="e.g. Clean Code" value="<?php echo sanitize($form_data['title']); ?>" required maxlength="255">
                            <div class="invalid-feedback">Book title is required.</div>
                        </div>
                        <div class="col-md-4">
                            <label for="category_id" class="form-label fw-semibold text-secondary small">Category <span class="text-danger">*</span></label>
                            <select class="form-select" id="category_id" name="category_id" required>
                                <option value="">Select Category</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?php echo (int)$cat['id']; ?>" <?php echo ((int)$form_data['category_id'] === (int)$cat['id']) ? 'selected' : ''; ?>>
                                        <?php echo sanitize($cat['category_name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <div class="invalid-feedback">Please select a category.</div>
                        </div>
                    </div>

                    <div class="row mb-3">
                        <div class="col-md-6 mb-3 mb-md-0">
                            <label for="author" class="form-label fw-semibold text-secondary small">Author(s) <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="author" name="author" placeholder="e.g. Robert C. Martin" value="<?php echo sanitize($form_data['author']); ?>" required maxlength="255">
                            <div class="invalid-feedback">Author name is required.</div>
                        </div>
                        <div class="col-md-6">
                            <label for="publisher" class="form-label fw-semibold text-secondary small">Publisher</label>
                            <input type="text" class="form-control" id="publisher" name="publisher" placeholder="e.g. Prentice Hall" value="<?php echo sanitize($form_data['publisher']); ?>" maxlength="150">
                        </div>
                    </div>

                    <!-- Row 3: Year, Shelf Location, Total Copies -->
                    <div class="row mb-3">
                        <div class="col-md-4 mb-3 mb-md-0">
                            <label for="publication_year" class="form-label fw-semibold text-secondary small">Publication Year</label>
                            <input type="number" class="form-control" id="publication_year" name="publication_year" placeholder="e.g. 2022" min="1000" max="<?php echo date('Y') + 1; ?>" value="<?php echo sanitize($form_data['publication_year']); ?>">
                        </div>
                        <div class="col-md-4 mb-3 mb-md-0">
                            <label for="shelf_location" class="form-label fw-semibold text-secondary small">Shelf Location</label>
                            <input type="text" class="form-control" id="shelf_location" name="shelf_location" placeholder="e.g. Shelf B-201" value="<?php echo sanitize($form_data['shelf_location']); ?>" maxlength="50">
                        </div>
                        <div class="col-md-4">
                            <label for="total_copies" class="form-label fw-semibold text-secondary small">Total Copies <span class="text-danger">*</span></label>
                            <input type="number" class="form-control" id="total_copies" name="total_copies" min="1" max="1000" value="<?php echo (int)$form_data['total_copies']; ?>" required>
                            <div class="form-text small text-muted">Available copies will automatically match total copies on add.</div>
                            <div class="invalid-feedback">Minimum 1 copy required.</div>
                        </div>
                    </div>

                    <!-- Description -->
                    <div class="mb-4">
                        <label for="description" class="form-label fw-semibold text-secondary small">Book Summary / Description</label>
                        <textarea class="form-control" id="description" name="description" rows="4" placeholder="Brief overview or synopsis of the book..."><?php echo sanitize($form_data['description']); ?></textarea>
                    </div>

                    <div class="d-flex justify-content-end gap-2 pt-3 border-top">
                        <a href="<?php echo BASE_URL; ?>books/list_books.php" class="btn btn-outline-secondary">
                            Cancel
                        </a>
                        <button type="submit" class="btn btn-primary px-4">
                            <i class="bi bi-check2-circle me-1"></i>Save Book
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
