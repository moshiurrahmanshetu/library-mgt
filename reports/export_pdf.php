<?php
/**
 * Universal PDF Export Handler via FPDF
 * Library Management System - Phase 6
 */

require_once dirname(__DIR__) . '/includes/auth_check.php';
require_once dirname(__DIR__) . '/libs/fpdf/fpdf.php';
require_once __DIR__ . '/includes/report_data.php';

// Only Admin and Librarian can export reports
require_role(['admin', 'librarian']);

$type      = isset($_GET['type']) ? trim($_GET['type']) : 'book_report';
$from_date = isset($_GET['from_date']) ? trim($_GET['from_date']) : '';
$to_date   = isset($_GET['to_date']) ? trim($_GET['to_date']) : '';

$db = getDBConnection();
$report = get_report_dataset($type, $from_date, $to_date, $db);

/**
 * Custom PDF Layout Class
 */
class PDFReport extends FPDF {
    public $report_title = '';
    public $date_range   = '';

    function Header() {
        // Primary Brand Banner
        $this->SetFont('Arial', 'B', 15);
        $this->SetTextColor(30, 41, 59); // Slate dark
        $this->Cell(0, 8, 'Library Management System', 0, 1, 'L');

        // Subtitle
        $this->SetFont('Arial', 'B', 12);
        $this->SetTextColor(15, 118, 110); // Teal
        $this->Cell(0, 6, $this->report_title, 0, 1, 'L');

        // Generation Metadata
        $this->SetFont('Arial', '', 9);
        $this->SetTextColor(100, 116, 139); // Gray
        $period_text = !empty($this->date_range) ? 'Period: ' . $this->date_range . '  |  ' : '';
        $meta_text = $period_text . 'Generated: ' . date('Y-m-d H:i') . ' by ' . ($_SESSION['full_name'] ?? 'Staff');
        $this->Cell(0, 5, $meta_text, 0, 1, 'L');

        $this->Ln(3);
        $this->SetDrawColor(203, 213, 225);
        $this->Line($this->GetX(), $this->GetY(), 287, $this->GetY());
        $this->Ln(4);
    }

    function Footer() {
        $this->SetY(-15);
        $this->SetFont('Arial', 'I', 8);
        $this->SetTextColor(148, 163, 184);
        $this->Cell(0, 10, 'Page ' . $this->PageNo() . ' / {nb} - Confidential & Proprietary Library Audit Document', 0, 0, 'C');
    }
}

// Instantiate Landscape A4 PDF (297mm width, printable ~277mm)
$pdf = new PDFReport('L', 'mm', 'A4');
$pdf->report_title = $report['title'];
$pdf->date_range   = (!empty($from_date) || !empty($to_date)) ? ($from_date ?: 'Start') . ' to ' . ($to_date ?: 'Present') : 'Full Records Dataset';
$pdf->AliasNbPages();
$pdf->AddPage();
$pdf->SetAutoPageBreak(true, 18);

// Column Width Calculations
$col_count = count($report['headers']);
$total_printable_width = 277; // 297mm - 20mm margins
$default_width = floor($total_printable_width / $col_count);

// Specific column widths per report for optimal readability
$col_widths = [];
if ($type === 'book_report') {
    $col_widths = [26, 68, 48, 32, 22, 22, 24, 20, 25];
} elseif ($type === 'issued_book_report') {
    $col_widths = [18, 75, 58, 44, 28, 28, 26];
} elseif ($type === 'returned_book_report') {
    $col_widths = [18, 70, 52, 28, 28, 28, 25, 28];
} elseif ($type === 'overdue_book_report') {
    $col_widths = [18, 62, 50, 52, 25, 25, 22, 23];
} elseif ($type === 'fine_report') {
    $col_widths = [18, 68, 52, 28, 28, 28, 28, 27];
} elseif ($type === 'member_report') {
    $col_widths = [28, 50, 62, 35, 24, 38, 30];
} else {
    for ($i = 0; $i < $col_count; $i++) {
        $col_widths[] = $default_width;
    }
}

// 1. Table Header
$pdf->SetFillColor(241, 245, 249); // #f1f5f9 soft gray
$pdf->SetTextColor(30, 41, 59);     // #1e293b
$pdf->SetDrawColor(203, 213, 225);
$pdf->SetFont('Arial', 'B', 9);

for ($i = 0; $i < $col_count; $i++) {
    $pdf->Cell($col_widths[$i], 7, iconv('UTF-8', 'ISO-8859-1//TRANSLIT', $report['headers'][$i]), 1, 0, 'L', true);
}
$pdf->Ln();

// 2. Table Rows
$pdf->SetFont('Arial', '', 8.5);
$pdf->SetTextColor(15, 23, 42);

if (empty($report['rows'])) {
    $pdf->Cell($total_printable_width, 12, 'No records found matching the specified report criteria.', 1, 1, 'C');
} else {
    $fill = false;
    foreach ($report['rows'] as $row) {
        $pdf->SetFillColor(248, 250, 252);
        for ($i = 0; $i < $col_count; $i++) {
            $val = (string)($row[$i] ?? '');
            // Convert utf-8 string for standard FPDF
            $cell_text = iconv('UTF-8', 'ISO-8859-1//TRANSLIT', $val);
            $pdf->Cell($col_widths[$i], 6.5, $cell_text, 1, 0, 'L', $fill);
        }
        $pdf->Ln();
        $fill = !$fill; // Alternating zebra striping
    }
}

$filename = preg_replace('/[^a-zA-Z0-9_-]/', '_', $type) . '_' . date('Ymd_His') . '.pdf';
$pdf->Output('D', $filename);
exit;
