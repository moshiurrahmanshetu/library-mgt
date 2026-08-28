<?php
/**
 * Reports - Overdue Books & Delinquency Report
 * Library Management System - Phase 6
 */

require_once dirname(__DIR__) . '/includes/auth_check.php';
require_once __DIR__ . '/includes/report_data.php';

// Only Admin and Librarian can access system reports
require_role(['admin', 'librarian']);

$report_type = 'overdue_book_report';
$from_date   = isset($_GET['from_date']) ? trim($_GET['from_date']) : '';
$to_date     = isset($_GET['to_date']) ? trim($_GET['to_date']) : '';

$db = getDBConnection();
$report = get_report_dataset($report_type, $from_date, $to_date, $db);
$today  = date('Y-m-d');

$page_title = "Overdue Books Report";
require_once dirname(__DIR__) . '/includes/header.php';
?>

<!-- Page Header -->
<div class="page-header">
    <div>
        <h1 class="page-title">Overdue Books Report</h1>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb text-muted">
                <li class="breadcrumb-item"><a href="<?php echo BASE_URL; ?>dashboard/index.php" class="text-decoration-none">Dashboard</a></li>
                <li class="breadcrumb-item active" aria-current="page">Overdue Books</li>
            </ol>
        </nav>
    </div>
    <div>
        <a href="<?php echo BASE_URL; ?>borrow/list_borrowed.php?status=overdue" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i>Overdue Records
        </a>
    </div>
</div>

<!-- Shared Filter & Export Toolbar Partial -->
<?php require_once __DIR__ . '/includes/report_filters.php'; ?>

<!-- Report Results Table Card -->
<div class="card border shadow-sm">
    <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
        <h5 class="card-title fw-bold mb-0 text-dark">
            <i class="bi bi-exclamation-triangle me-2 text-danger"></i>Delinquent Book Loans (Past Due Date)
        </h5>
        <span class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25"><?php echo count($report['raw']); ?> Overdue Loan(s)</span>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light text-secondary small text-uppercase" style="letter-spacing: 0.05em;">
                    <tr>
                        <th class="ps-4" style="width: 80px;">Loan #</th>
                        <th style="min-width: 220px;">Book Title</th>
                        <th style="min-width: 180px;">Borrower (Member)</th>
                        <th style="min-width: 180px;">Contact Information</th>
                        <th style="min-width: 120px;">Issue Date</th>
                        <th style="min-width: 120px;">Due Date</th>
                        <th class="text-center" style="width: 120px;">Days Overdue</th>
                        <th class="text-end pe-4" style="width: 120px;">Estimated Fine</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($report['raw'])): ?>
                        <tr>
                            <td colspan="8" class="text-center py-5 text-muted">
                                <i class="bi bi-check-circle fs-1 d-block mb-2 text-success"></i>
                                Great! There are currently no overdue book loans matching your filter.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($report['raw'] as $od): ?>
                            <?php
                                $dueObj = new DateTime($od['due_date']);
                                $todayObj = new DateTime($today);
                                $late_days = $todayObj->diff($dueObj)->days;
                                $est_fine = $late_days * (float)$od['fine_per_day'];
                            ?>
                            <tr>
                                <td class="ps-4 text-muted fw-semibold">#<?php echo (int)$od['id']; ?></td>
                                <td>
                                    <strong class="text-dark d-block"><?php echo sanitize($od['book_title']); ?></strong>
                                    <span class="badge bg-dark font-monospace"><?php echo sanitize($od['accession_number']); ?></span>
                                </td>
                                <td>
                                    <a href="<?php echo BASE_URL; ?>members/view_member.php?id=<?php echo (int)$od['member_id']; ?>" class="fw-bold text-dark text-decoration-none d-block">
                                        <?php echo sanitize($od['member_name']); ?>
                                    </a>
                                    <span class="badge bg-light text-muted border font-monospace"><?php echo sanitize($od['member_code'] ?? 'ID #' . $od['id']); ?></span>
                                </td>
                                <td class="small text-muted">
                                    <div><i class="bi bi-envelope me-1"></i><?php echo sanitize($od['member_email']); ?></div>
                                    <?php if (!empty($od['member_phone'])): ?>
                                        <div><i class="bi bi-telephone me-1"></i><?php echo sanitize($od['member_phone']); ?></div>
                                    <?php endif; ?>
                                </td>
                                <td class="text-muted small">
                                    <?php echo date('M d, Y', strtotime($od['issue_date'])); ?>
                                </td>
                                <td class="text-danger small fw-bold">
                                    <?php echo date('M d, Y', strtotime($od['due_date'])); ?>
                                </td>
                                <td class="text-center">
                                    <span class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25 px-2 py-1">
                                        <?php echo $late_days; ?> day(s)
                                    </span>
                                </td>
                                <td class="text-end pe-4 fw-bold text-danger">
                                    $<?php echo number_format($est_fine, 2); ?>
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
