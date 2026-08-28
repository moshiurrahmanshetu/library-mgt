<?php
/**
 * Book Management - View Book Details
 * Library Management System - Phase 2
 */

require_once dirname(__DIR__) . '/includes/auth_check.php';

// Enforce login for all users
require_login();

$user_role = isset($_SESSION['role']) ? strtolower($_SESSION['role']) : 'member';
$is_staff  = in_array($user_role, ['admin', 'librarian'], true);

$book_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($book_id <= 0) {
    set_flash('error', 'Invalid book ID specified.');
    header("Location: " . BASE_URL . "books/list_books.php");
    exit;
}

$db = getDBConnection();

try {
    $stmt = $db->prepare("
        SELECT b.*, c.category_name
        FROM books b
        INNER JOIN categories c ON b.category_id = c.id
        WHERE b.id = :id
        LIMIT 1
    ");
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

$total_copies     = (int)$book['total_copies'];
$available_copies = (int)$book['available_copies'];
$issued_copies    = max(0, $total_copies - $available_copies);

$page_title = "View Book: " . sanitize($book['title']);
require_once dirname(__DIR__) . '/includes/header.php';
?>

<!-- Page Header -->
<div class="page-header">
    <div>
        <h1 class="page-title">Book Details</h1>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb text-muted">
                <li class="breadcrumb-item"><a href="<?php echo BASE_URL; ?>dashboard/index.php" class="text-decoration-none">Dashboard</a></li>
                <li class="breadcrumb-item"><a href="<?php echo BASE_URL; ?>books/list_books.php" class="text-decoration-none"><?php echo $is_staff ? 'Books' : 'Catalog'; ?></a></li>
                <li class="breadcrumb-item active" aria-current="page"><?php echo sanitize($book['accession_number']); ?></li>
            </ol>
        </nav>
    </div>
    <div class="d-flex gap-2">
        <a href="<?php echo BASE_URL; ?>books/list_books.php" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i>Back to List
        </a>
        <?php if ($is_staff): ?>
            <a href="<?php echo BASE_URL; ?>books/edit_book.php?id=<?php echo (int)$book['id']; ?>" class="btn btn-primary btn-sm">
                <i class="bi bi-pencil me-1"></i>Edit Book
            </a>
            <form action="<?php echo BASE_URL; ?>books/delete_book.php" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete \'<?php echo addslashes(sanitize($book['title'])); ?>\'?');">
                <input type="hidden" name="id" value="<?php echo (int)$book['id']; ?>">
                <button type="submit" class="btn btn-outline-danger btn-sm">
                    <i class="bi bi-trash me-1"></i>Delete Book
                </button>
            </form>
        <?php endif; ?>
    </div>
</div>

<div class="row g-4">
    <!-- Main Book Info Card -->
    <div class="col-lg-8">
        <div class="card border shadow-sm mb-4">
            <div class="card-body p-4">
                <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
                    <span class="badge bg-light text-dark border px-3 py-2 fw-semibold">
                        <i class="bi bi-tag me-1 text-muted"></i><?php echo sanitize($book['category_name']); ?>
                    </span>
                    <?php if ($available_copies > 0 && $book['status'] === 'available'): ?>
                        <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 px-3 py-2 fw-semibold">
                            <i class="bi bi-check-circle-fill me-1"></i>Available for Borrowing
                        </span>
                    <?php else: ?>
                        <span class="badge bg-secondary bg-opacity-10 text-secondary border border-secondary border-opacity-25 px-3 py-2 fw-semibold">
                            <i class="bi bi-x-circle-fill me-1"></i>Currently Unavailable
                        </span>
                    <?php endif; ?>
                </div>

                <h2 class="h3 fw-bold text-dark mb-2"><?php echo sanitize($book['title']); ?></h2>
                <h6 class="text-secondary fw-normal mb-4">By <strong class="text-dark"><?php echo sanitize($book['author']); ?></strong></h6>

                <div class="bg-light p-3 rounded-3 border mb-4">
                    <h6 class="fw-bold text-dark mb-2"><i class="bi bi-card-text me-1 text-muted"></i>Synopsis / Description</h6>
                    <p class="text-muted mb-0" style="line-height: 1.6;">
                        <?php echo !empty($book['description']) ? nl2br(sanitize($book['description'])) : '<span class="fst-italic text-secondary">No summary or description has been provided for this book.</span>'; ?>
                    </p>
                </div>

                <div class="row g-3">
                    <div class="col-sm-6">
                        <div class="border rounded-3 p-3">
                            <small class="text-muted d-block fw-semibold text-uppercase" style="font-size: 0.75rem;">Accession Number</small>
                            <span class="fw-bold text-dark font-monospace"><?php echo sanitize($book['accession_number']); ?></span>
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <div class="border rounded-3 p-3">
                            <small class="text-muted d-block fw-semibold text-uppercase" style="font-size: 0.75rem;">ISBN Code</small>
                            <span class="fw-bold text-dark font-monospace"><?php echo !empty($book['isbn']) ? sanitize($book['isbn']) : 'N/A'; ?></span>
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <div class="border rounded-3 p-3">
                            <small class="text-muted d-block fw-semibold text-uppercase" style="font-size: 0.75rem;">Publisher</small>
                            <span class="fw-semibold text-dark"><?php echo !empty($book['publisher']) ? sanitize($book['publisher']) : 'N/A'; ?></span>
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <div class="border rounded-3 p-3">
                            <small class="text-muted d-block fw-semibold text-uppercase" style="font-size: 0.75rem;">Publication Year</small>
                            <span class="fw-semibold text-dark"><?php echo !empty($book['publication_year']) ? (int)$book['publication_year'] : 'N/A'; ?></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Inventory & Status Sidebar Card -->
    <div class="col-lg-4">
        <div class="card border shadow-sm mb-4">
            <div class="card-header bg-white py-3">
                <h6 class="fw-bold mb-0 text-dark">
                    <i class="bi bi-stack me-2 text-muted"></i>Inventory & Location
                </h6>
            </div>
            <div class="card-body p-4">
                <!-- Shelf Location -->
                <div class="d-flex align-items-center gap-3 p-3 rounded-3 mb-4" style="background-color: #f0fdfa; border: 1px solid #ccfbf1;">
                    <div class="fs-2 text-teal" style="color: #0f766e;">
                        <i class="bi bi-geo-alt-fill"></i>
                    </div>
                    <div>
                        <div class="small text-muted fw-semibold">Shelf Location</div>
                        <div class="h5 fw-bold mb-0 text-dark">
                            <?php echo !empty($book['shelf_location']) ? sanitize($book['shelf_location']) : 'Unassigned'; ?>
                        </div>
                    </div>
                </div>

                <!-- Copies Metrics -->
                <div class="row g-2 text-center mb-4">
                    <div class="col-4">
                        <div class="border rounded-3 p-2 bg-light">
                            <div class="h4 fw-bold mb-0 text-dark"><?php echo $total_copies; ?></div>
                            <small class="text-muted" style="font-size: 0.75rem;">Total</small>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="border rounded-3 p-2 bg-light">
                            <div class="h4 fw-bold mb-0 text-success"><?php echo $available_copies; ?></div>
                            <small class="text-muted" style="font-size: 0.75rem;">Available</small>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="border rounded-3 p-2 bg-light">
                            <div class="h4 fw-bold mb-0 text-secondary"><?php echo $issued_copies; ?></div>
                            <small class="text-muted" style="font-size: 0.75rem;">Issued</small>
                        </div>
                    </div>
                </div>

                <!-- Record Timestamps -->
                <div class="pt-3 border-top text-muted small">
                    <div class="d-flex justify-content-between mb-1">
                        <span>Cataloged:</span>
                        <span><?php echo date('M d, Y', strtotime($book['created_at'])); ?></span>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span>Last Updated:</span>
                        <span><?php echo date('M d, Y', strtotime($book['updated_at'])); ?></span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
