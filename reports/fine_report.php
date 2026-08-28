<?php
/**
 * Reports - Fine Assessments & Payments Financial Report
 * Library Management System - Phase 6
 */

require_once dirname(__DIR__) . '/includes/auth_check.php';
require_once __DIR__ . '/includes/report_data.php';

// Only Admin and Librarian can access system reports
require_role(['admin', 'librarian']);

$report_type = 'fine_report';
$from_date   = isset($_GET['from_date']) ? trim($_GET['from_date']) : '';
$to_date     = isset($_GET['to_date']) ? trim($_GET['to_date']) : '';

$db = getDBConnection();
$report = get_report_dataset($report_type, $from_date, $to_date, $db);

$page_title = "Fine & Payment Report";
require_once dirname(__DIR__) . '/includes/header.php';
?>

<!-- Page Header -->
<div class="page-header">
    <div>
        <h1 class="page-title">Fine & Payment Report</h1>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb text-muted">
                <li class="breadcrumb-item"><a href="<?php echo BASE_URL; ?>dashboard/index.php" class="text-decoration-none">Dashboard</a></li>
                <li class="breadcrumb-item active" aria-current="page">Fine Report</li>
            </ol>
        </nav>
    </div>
    <div>
        <a href="<?php echo BASE_URL; ?>fines/list_fines.php" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i>Fines Ledger
        </a>
    </div>
</div>

<!-- Shared Filter & Export Toolbar Partial -->
<?php require_once __DIR__ . '/includes/report_filters.php'; ?>

<!-- Report Results Table Card -->
<div class="card border shadow-sm">
    <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
        <h5 class="card-title fw-bold mb-0 text-dark">
            <i class="bi bi-receipt me-2 text-muted"></i>Fine Assessment & Settlement Ledger Data
        </h5>
        <span class="badge bg-light text-dark border"><?php echo count($report['raw']); ?> Fine Record(s) Found</span>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light text-secondary small text-uppercase" style="letter-spacing: 0.05em;">
                    <tr>
                        <th class="ps-4" style="width: 80px;">Loan #</th>
                        <th style="min-width: 220px;">Book Title</th>
                        <th style="min-width: 180px;">Borrower (Member)</th>
                        <th style="min-width: 120px;">Returned Date</th>
                        <th class="text-end" style="width: 110px;">Total Fine</th>
                        <th class="text-end" style="width: 110px;">Amount Paid</th>
                        <th class="text-end" style="width: 110px;">Balance Due</th>
                        <th class="text-center pe-4" style="width: 120px;">Payment Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($report['raw'])): ?>
                        <tr>
                            <td colspan="8" class="text-center py-5 text-muted">
                                <i class="bi bi-shield-check fs-1 d-block mb-2 text-success"></i>
                                No fine assessment records found matching the specified date filter.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($report['raw'] as $fine_row): ?>
                            <?php $calc = calculate_fine_status($fine_row['fine_amount'], $fine_row['total_paid']); ?>
                            <tr>
                                <td class="ps-4 text-muted fw-semibold">#<?php echo (int)$fine_row['borrow_id']; ?></td>
                                <td>
                                    <strong class="text-dark d-block"><?php echo sanitize($fine_row['book_title']); ?></strong>
                                    <span class="badge bg-dark font-monospace"><?php echo sanitize($fine_row['accession_number']); ?></span>
                                </td>
                                <td>
                                    <strong class="text-dark d-block"><?php echo sanitize($fine_row['member_name']); ?></strong>
                                    <span class="badge bg-light text-muted border font-monospace"><?php echo sanitize($fine_row['member_code'] ?? 'ID #' . $fine_row['borrow_id']); ?></span>
                                </td>
                                <td class="text-muted small">
                                    <?php echo !empty($fine_row['return_date']) ? date('M d, Y', strtotime($fine_row['return_date'])) : '<span class="text-danger">Unreturned</span>'; ?>
                                </td>
                                <td class="text-end fw-bold text-dark">
                                    $<?php echo number_format($calc['fine'], 2); ?>
                                </td>
                                <td class="text-end text-success fw-semibold">
                                    $<?php echo number_format($calc['paid'], 2); ?>
                                </td>
                                <td class="text-end fw-bold <?php echo ($calc['due'] > 0) ? 'text-danger' : 'text-muted'; ?>">
                                    $<?php echo number_format($calc['due'], 2); ?>
                                </td>
                                <td class="text-center pe-4">
                                    <?php echo render_fine_status_badge($calc['status']); ?>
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
