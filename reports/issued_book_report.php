<?php
/**
 * Reports - Issued Book Loans Report
 * Library Management System - Phase 6
 */

require_once dirname(__DIR__) . '/includes/auth_check.php';
require_once __DIR__ . '/includes/report_data.php';

// Only Admin and Librarian can access system reports
require_role(['admin', 'librarian']);

$report_type = 'issued_book_report';
$from_date   = isset($_GET['from_date']) ? trim($_GET['from_date']) : '';
$to_date     = isset($_GET['to_date']) ? trim($_GET['to_date']) : '';

$db = getDBConnection();
$report = get_report_dataset($report_type, $from_date, $to_date, $db);
$today  = date('Y-m-d');

$page_title = "Issued Book Loans Report";
require_once dirname(__DIR__) . '/includes/header.php';
?>

<!-- Page Header -->
<div class="page-header">
    <div>
        <h1 class="page-title">Issued Book Loans Report</h1>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb text-muted">
                <li class="breadcrumb-item"><a href="<?php echo BASE_URL; ?>dashboard/index.php" class="text-decoration-none">Dashboard</a></li>
                <li class="breadcrumb-item active" aria-current="page">Issued Loans</li>
            </ol>
        </nav>
    </div>
    <div>
        <a href="<?php echo BASE_URL; ?>borrow/list_borrowed.php" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i>Circulation Records
        </a>
    </div>
</div>

<!-- Shared Filter & Export Toolbar Partial -->
<?php require_once __DIR__ . '/includes/report_filters.php'; ?>

<!-- Report Results Table Card -->
<div class="card border shadow-sm">
    <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
        <h5 class="card-title fw-bold mb-0 text-dark">
            <i class="bi bi-journal-arrow-up me-2 text-muted"></i>Circulation Issuance History
        </h5>
        <span class="badge bg-light text-dark border"><?php echo count($report['raw']); ?> Loan(s) Found</span>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light text-secondary small text-uppercase" style="letter-spacing: 0.05em;">
                    <tr>
                        <th class="ps-4" style="width: 80px;">Loan #</th>
                        <th style="min-width: 220px;">Book Title</th>
                        <th style="min-width: 180px;">Borrower (Member)</th>
                        <th style="min-width: 140px;">Issued By</th>
                        <th style="min-width: 120px;">Issue Date</th>
                        <th style="min-width: 120px;">Due Date</th>
                        <th class="text-center pe-4" style="width: 120px;">Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($report['raw'])): ?>
                        <tr>
                            <td colspan="7" class="text-center py-5 text-muted">
                                <i class="bi bi-inbox fs-1 d-block mb-2 text-secondary"></i>
                                No book issue records found matching the specified date filter.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($report['raw'] as $loan): ?>
                            <?php
                                $is_returned = ($loan['status'] === 'returned');
                                $is_overdue  = (!$is_returned && $loan['due_date'] < $today);
                            ?>
                            <tr>
                                <td class="ps-4 text-muted fw-semibold">#<?php echo (int)$loan['id']; ?></td>
                                <td>
                                    <strong class="text-dark d-block"><?php echo sanitize($loan['book_title']); ?></strong>
                                    <span class="badge bg-dark font-monospace"><?php echo sanitize($loan['accession_number']); ?></span>
                                </td>
                                <td>
                                    <strong class="text-dark d-block"><?php echo sanitize($loan['member_name']); ?></strong>
                                    <span class="badge bg-light text-muted border font-monospace"><?php echo sanitize($loan['member_code'] ?? 'ID #' . $loan['id']); ?></span>
                                </td>
                                <td class="text-muted small">
                                    <?php echo sanitize($loan['issuer_name']); ?>
                                </td>
                                <td class="text-muted small">
                                    <?php echo date('M d, Y', strtotime($loan['issue_date'])); ?>
                                </td>
                                <td class="small <?php echo ($is_overdue) ? 'text-danger fw-bold' : 'text-dark'; ?>">
                                    <?php echo date('M d, Y', strtotime($loan['due_date'])); ?>
                                </td>
                                <td class="text-center pe-4">
                                    <?php if ($is_returned): ?>
                                        <span class="badge bg-secondary bg-opacity-10 text-secondary border border-secondary border-opacity-25 px-2 py-1">Returned</span>
                                    <?php elseif ($is_overdue): ?>
                                        <span class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25 px-2 py-1">Overdue</span>
                                    <?php else: ?>
                                        <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 px-2 py-1">Borrowed</span>
                                    <?php endif; ?>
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
