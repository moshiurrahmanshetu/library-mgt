<?php
/**
 * Shared Report Filter Bar & Export Toolbar Partial
 * Library Management System - Phase 6
 */

$report_type = $report_type ?? 'book_report';
$from_date   = $from_date ?? '';
$to_date     = $to_date ?? '';
?>

<!-- Print-Optimized Stylesheet Override -->
<style>
@media print {
    /* Hide layout chrome, sidebar, navbar, filter tools and buttons when printing */
    .sidebar, .top-navbar, .page-header, .report-toolbar, .btn, .breadcrumb, footer {
        display: none !important;
    }
    .main-content {
        margin: 0 !important;
        padding: 0 !important;
        width: 100% !important;
    }
    .card {
        border: none !important;
        box-shadow: none !important;
    }
    .card-header {
        background-color: transparent !important;
        border-bottom: 2px solid #000 !important;
        padding: 0 0 10px 0 !important;
    }
    .table-responsive {
        overflow: visible !important;
    }
    table {
        width: 100% !important;
        border-collapse: collapse !important;
    }
    th, td {
        border: 1px solid #dee2e6 !important;
        padding: 6px 8px !important;
        font-size: 10pt !important;
    }
    thead th {
        background-color: #f8fafc !important;
        color: #000 !important;
    }
    .print-header {
        display: block !important;
        margin-bottom: 20px;
    }
}
@media screen {
    .print-header {
        display: none !important;
    }
}
</style>

<!-- Printable Document Header (Appears only on printed document / Print Preview) -->
<div class="print-header">
    <div class="d-flex justify-content-between align-items-center border-bottom pb-2 mb-3">
        <div>
            <h3 class="fw-bold mb-0">Library Management System</h3>
            <p class="text-muted mb-0 small"><?php echo sanitize($page_title ?? 'System Report'); ?></p>
        </div>
        <div class="text-end text-muted small">
            <div><strong>Generated:</strong> <?php echo date('Y-m-d H:i'); ?></div>
            <div><strong>By:</strong> <?php echo sanitize($_SESSION['full_name'] ?? 'Staff'); ?></div>
            <?php if (!empty($from_date) || !empty($to_date)): ?>
                <div><strong>Period:</strong> <?php echo sanitize($from_date ?: 'Start'); ?> to <?php echo sanitize($to_date ?: 'Present'); ?></div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Screen Filter Bar & Action Toolbar -->
<div class="card border shadow-sm mb-4 report-toolbar">
    <div class="card-body p-3">
        <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3">
            <!-- Date Filter Form -->
            <form method="GET" action="" class="row g-2 align-items-center">
                <div class="col-auto">
                    <label class="form-label small text-muted mb-0 fw-semibold">From Date:</label>
                </div>
                <div class="col-auto">
                    <input type="date" name="from_date" class="form-control form-control-sm" value="<?php echo sanitize($from_date); ?>">
                </div>

                <div class="col-auto">
                    <label class="form-label small text-muted mb-0 fw-semibold">To Date:</label>
                </div>
                <div class="col-auto">
                    <input type="date" name="to_date" class="form-control form-control-sm" value="<?php echo sanitize($to_date); ?>">
                </div>

                <div class="col-auto">
                    <button type="submit" class="btn btn-secondary btn-sm px-3">
                        <i class="bi bi-funnel me-1"></i>Filter
                    </button>
                    <?php if (!empty($from_date) || !empty($to_date)): ?>
                        <a href="?" class="btn btn-outline-secondary btn-sm ms-1">Reset</a>
                    <?php endif; ?>
                </div>
            </form>

            <!-- Export Actions Toolbar -->
            <div class="d-flex align-items-center gap-2">
                <button type="button" class="btn btn-outline-dark btn-sm px-3" onclick="window.print()" title="Print this report">
                    <i class="bi bi-printer me-1"></i>Print
                </button>
                <a href="<?php echo BASE_URL; ?>reports/export_csv.php?type=<?php echo urlencode($report_type); ?>&from_date=<?php echo urlencode($from_date); ?>&to_date=<?php echo urlencode($to_date); ?>" 
                   class="btn btn-outline-success btn-sm px-3" 
                   title="Download CSV spreadsheet for Excel">
                    <i class="bi bi-file-earmark-excel me-1"></i>Excel (CSV)
                </a>
                <a href="<?php echo BASE_URL; ?>reports/export_pdf.php?type=<?php echo urlencode($report_type); ?>&from_date=<?php echo urlencode($from_date); ?>&to_date=<?php echo urlencode($to_date); ?>" 
                   class="btn btn-outline-danger btn-sm px-3" 
                   title="Download PDF document">
                    <i class="bi bi-file-earmark-pdf me-1"></i>Export PDF
                </a>
            </div>
        </div>
    </div>
</div>
