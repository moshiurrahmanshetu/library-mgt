<?php
/**
 * Reports - Book Inventory & Catalog Report
 * Library Management System - Phase 6
 */

require_once dirname(__DIR__) . '/includes/auth_check.php';
require_once __DIR__ . '/includes/report_data.php';

// Only Admin and Librarian can access system reports
require_role(['admin', 'librarian']);

$report_type = 'book_report';
$from_date   = isset($_GET['from_date']) ? trim($_GET['from_date']) : '';
$to_date     = isset($_GET['to_date']) ? trim($_GET['to_date']) : '';

$db = getDBConnection();
$report = get_report_dataset($report_type, $from_date, $to_date, $db);

$page_title = "Book Inventory Report";
require_once dirname(__DIR__) . '/includes/header.php';
?>

<!-- Page Header -->
<div class="page-header">
    <div>
        <h1 class="page-title">Book Inventory Report</h1>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb text-muted">
                <li class="breadcrumb-item"><a href="<?php echo BASE_URL; ?>dashboard/index.php" class="text-decoration-none">Dashboard</a></li>
                <li class="breadcrumb-item active" aria-current="page">Book Report</li>
            </ol>
        </nav>
    </div>
    <div>
        <a href="<?php echo BASE_URL; ?>books/list_books.php" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i>Manage Books
        </a>
    </div>
</div>

<!-- Shared Filter & Export Toolbar Partial -->
<?php require_once __DIR__ . '/includes/report_filters.php'; ?>

<!-- Report Results Table Card -->
<div class="card border shadow-sm">
    <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
        <h5 class="card-title fw-bold mb-0 text-dark">
            <i class="bi bi-book me-2 text-muted"></i>Book Catalog Inventory Data
        </h5>
        <span class="badge bg-light text-dark border"><?php echo count($report['raw']); ?> Record(s) Found</span>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light text-secondary small text-uppercase" style="letter-spacing: 0.05em;">
                    <tr>
                        <th class="ps-4" style="width: 130px;">Accession No</th>
                        <th style="min-width: 220px;">Book Title</th>
                        <th style="min-width: 160px;">Author</th>
                        <th style="min-width: 140px;">Category</th>
                        <th class="text-center" style="width: 100px;">Total</th>
                        <th class="text-center" style="width: 100px;">Available</th>
                        <th style="width: 120px;">Shelf</th>
                        <th class="text-center" style="width: 110px;">Status</th>
                        <th class="text-end pe-4" style="width: 130px;">Date Added</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($report['raw'])): ?>
                        <tr>
                            <td colspan="9" class="text-center py-5 text-muted">
                                <i class="bi bi-inbox fs-1 d-block mb-2 text-secondary"></i>
                                No book catalog records found matching the specified date filter.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($report['raw'] as $book): ?>
                            <tr>
                                <td class="ps-4">
                                    <span class="badge bg-dark font-monospace"><?php echo sanitize($book['accession_number']); ?></span>
                                </td>
                                <td>
                                    <strong class="text-dark d-block"><?php echo sanitize($book['title']); ?></strong>
                                </td>
                                <td class="text-muted small">
                                    <?php echo sanitize($book['author']); ?>
                                </td>
                                <td>
                                    <span class="badge bg-light text-dark border"><?php echo sanitize($book['category_name']); ?></span>
                                </td>
                                <td class="text-center fw-semibold text-dark">
                                    <?php echo (int)$book['total_copies']; ?>
                                </td>
                                <td class="text-center fw-bold text-success">
                                    <?php echo (int)$book['available_copies']; ?>
                                </td>
                                <td class="text-muted small">
                                    <?php echo !empty($book['shelf_location']) ? sanitize($book['shelf_location']) : '—'; ?>
                                </td>
                                <td class="text-center">
                                    <?php if ($book['status'] === 'available'): ?>
                                        <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 px-2 py-1">Available</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary bg-opacity-10 text-secondary border border-secondary border-opacity-25 px-2 py-1">Unavailable</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end pe-4 text-muted small">
                                    <?php echo date('M d, Y', strtotime($book['date_added'])); ?>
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
