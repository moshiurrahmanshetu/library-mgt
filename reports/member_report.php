<?php
/**
 * Reports - Member Registry & Borrowing Activity Report
 * Library Management System - Phase 6
 */

require_once dirname(__DIR__) . '/includes/auth_check.php';
require_once __DIR__ . '/includes/report_data.php';

// Only Admin and Librarian can access system reports
require_role(['admin', 'librarian']);

$report_type = 'member_report';
$from_date   = isset($_GET['from_date']) ? trim($_GET['from_date']) : '';
$to_date     = isset($_GET['to_date']) ? trim($_GET['to_date']) : '';

$db = getDBConnection();
$report = get_report_dataset($report_type, $from_date, $to_date, $db);

$page_title = "Member Registry Report";
require_once dirname(__DIR__) . '/includes/header.php';
?>

<!-- Page Header -->
<div class="page-header">
    <div>
        <h1 class="page-title">Member Registry Report</h1>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb text-muted">
                <li class="breadcrumb-item"><a href="<?php echo BASE_URL; ?>dashboard/index.php" class="text-decoration-none">Dashboard</a></li>
                <li class="breadcrumb-item active" aria-current="page">Member Report</li>
            </ol>
        </nav>
    </div>
    <div>
        <a href="<?php echo BASE_URL; ?>members/list_members.php" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i>Manage Members
        </a>
    </div>
</div>

<!-- Shared Filter & Export Toolbar Partial -->
<?php require_once __DIR__ . '/includes/report_filters.php'; ?>

<!-- Report Results Table Card -->
<div class="card border shadow-sm">
    <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
        <h5 class="card-title fw-bold mb-0 text-dark">
            <i class="bi bi-people me-2 text-muted"></i>Member Directory & Activity Statistics
        </h5>
        <span class="badge bg-light text-dark border"><?php echo count($report['raw']); ?> Member(s) Found</span>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light text-secondary small text-uppercase" style="letter-spacing: 0.05em;">
                    <tr>
                        <th class="ps-4" style="width: 130px;">Member Code</th>
                        <th style="min-width: 200px;">Full Name</th>
                        <th style="min-width: 200px;">Email Address</th>
                        <th style="min-width: 140px;">Phone Number</th>
                        <th class="text-center" style="width: 110px;">Status</th>
                        <th style="min-width: 130px;">Registered</th>
                        <th class="text-end pe-4" style="width: 130px;">Lifetime Loans</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($report['raw'])): ?>
                        <tr>
                            <td colspan="7" class="text-center py-5 text-muted">
                                <i class="bi bi-inbox fs-1 d-block mb-2 text-secondary"></i>
                                No member registration records found matching the specified date filter.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($report['raw'] as $mem): ?>
                            <tr>
                                <td class="ps-4">
                                    <span class="badge bg-secondary font-monospace"><?php echo sanitize($mem['member_code']); ?></span>
                                </td>
                                <td>
                                    <a href="<?php echo BASE_URL; ?>members/view_member.php?id=<?php echo (int)$mem['id']; ?>" class="fw-bold text-dark text-decoration-none">
                                        <?php echo sanitize($mem['full_name']); ?>
                                    </a>
                                </td>
                                <td class="text-muted small">
                                    <?php echo sanitize($mem['email']); ?>
                                </td>
                                <td class="text-muted small">
                                    <?php echo !empty($mem['phone']) ? sanitize($mem['phone']) : '—'; ?>
                                </td>
                                <td class="text-center">
                                    <?php if ($mem['status'] === 'active'): ?>
                                        <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 px-2 py-1">Active</span>
                                    <?php elseif ($mem['status'] === 'inactive'): ?>
                                        <span class="badge bg-secondary bg-opacity-10 text-secondary border border-secondary border-opacity-25 px-2 py-1">Inactive</span>
                                    <?php else: ?>
                                        <span class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25 px-2 py-1">Blocked</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-muted small">
                                    <?php echo date('M d, Y', strtotime($mem['reg_date'])); ?>
                                </td>
                                <td class="text-end pe-4 fw-bold text-dark">
                                    <?php echo (int)$mem['total_borrows']; ?> book(s)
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
