<?php
/**
 * Reports - Returned Books & Late Submissions Report
 * Library Management System - Phase 6
 */

require_once dirname(__DIR__) . '/includes/auth_check.php';
require_once __DIR__ . '/includes/report_data.php';

// Only Admin and Librarian can access system reports
require_role(['admin', 'librarian']);

$report_type = 'returned_book_report';
$from_date   = isset($_GET['from_date']) ? trim($_GET['from_date']) : '';
$to_date     = isset($_GET['to_date']) ? trim($_GET['to_date']) : '';

$db = getDBConnection();
$report = get_report_dataset($report_type, $from_date, $to_date, $db);

$page_title = "Returned Books Report";
require_once dirname(__DIR__) . '/includes/header.php';
?>

<!-- Page Header -->
<div class="page-header">
    <div>
        <h1 class="page-title">Returned Books Report</h1>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb text-muted">
                <li class="breadcrumb-item"><a href="<?php echo BASE_URL; ?>dashboard/index.php" class="text-decoration-none">Dashboard</a></li>
                <li class="breadcrumb-item active" aria-current="page">Returned Books</li>
            </ol>
        </nav>
    </div>
    <div>
        <a href="<?php echo BASE_URL; ?>borrow/list_borrowed.php?status=returned" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i>Returned Records
        </a>
    </div>
</div>

<!-- Shared Filter & Export Toolbar Partial -->
<?php require_once __DIR__ . '/includes/report_filters.php'; ?>

<!-- Report Results Table Card -->
<div class="card border shadow-sm">
    <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
        <h5 class="card-title fw-bold mb-0 text-dark">
            <i class="bi bi-journal-arrow-down me-2 text-muted"></i>Returned Book Submissions & Fines
        </h5>
        <span class="badge bg-light text-dark border"><?php echo count($report['raw']); ?> Return(s) Found</span>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light text-secondary small text-uppercase" style="letter-spacing: 0.05em;">
                    <tr>
                        <th class="ps-4" style="width: 80px;">Loan #</th>
                        <th style="min-width: 220px;">Book Title</th>
                        <th style="min-width: 180px;">Borrower (Member)</th>
                        <th style="min-width: 120px;">Issue Date</th>
                        <th style="min-width: 120px;">Due Date</th>
                        <th style="min-width: 120px;">Returned Date</th>
                        <th class="text-center" style="width: 120px;">Delay</th>
                        <th class="text-end pe-4" style="width: 120px;">Fine Incurred</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($report['raw'])): ?>
                        <tr>
                            <td colspan="8" class="text-center py-5 text-muted">
                                <i class="bi bi-inbox fs-1 d-block mb-2 text-secondary"></i>
                                No book return records found matching the specified date filter.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($report['raw'] as $ret): ?>
                            <?php
                                $dueObj = new DateTime($ret['due_date']);
                                $retObj = new DateTime($ret['return_date']);
                                $late_days = ($retObj > $dueObj) ? $retObj->diff($dueObj)->days : 0;
                            ?>
                            <tr>
                                <td class="ps-4 text-muted fw-semibold">#<?php echo (int)$ret['id']; ?></td>
                                <td>
                                    <strong class="text-dark d-block"><?php echo sanitize($ret['book_title']); ?></strong>
                                    <span class="badge bg-dark font-monospace"><?php echo sanitize($ret['accession_number']); ?></span>
                                </td>
                                <td>
                                    <strong class="text-dark d-block"><?php echo sanitize($ret['member_name']); ?></strong>
                                    <span class="badge bg-light text-muted border font-monospace"><?php echo sanitize($ret['member_code'] ?? 'ID #' . $ret['id']); ?></span>
                                </td>
                                <td class="text-muted small">
                                    <?php echo date('M d, Y', strtotime($ret['issue_date'])); ?>
                                </td>
                                <td class="text-muted small">
                                    <?php echo date('M d, Y', strtotime($ret['due_date'])); ?>
                                </td>
                                <td class="text-dark small fw-semibold">
                                    <?php echo date('M d, Y', strtotime($ret['return_date'])); ?>
                                </td>
                                <td class="text-center">
                                    <?php if ($late_days > 0): ?>
                                        <span class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25 px-2 py-1"><?php echo $late_days; ?> day(s) late</span>
                                    <?php else: ?>
                                        <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 px-2 py-1">On Time</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end pe-4 fw-bold <?php echo ((float)$ret['fine_amount'] > 0) ? 'text-danger' : 'text-muted'; ?>">
                                    $<?php echo number_format((float)$ret['fine_amount'], 2); ?>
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
