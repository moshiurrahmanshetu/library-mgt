<?php
/**
 * Fine & Payment Status Calculation Helpers
 * Library Management System - Phase 5
 */

/**
 * Compute the financial metrics and status for a borrow record fine.
 *
 * @param float|string|null $total_fine
 * @param float|string|null $total_paid
 * @return array
 */
function calculate_fine_status($total_fine, $total_paid) {
    $fine = max(0.0, (float)$total_fine);
    $paid = max(0.0, (float)$total_paid);
    $due  = max(0.0, round($fine - $paid, 2));

    if ($fine <= 0.0) {
        $status = 'no_fine';
        $label  = 'No Fine';
    } elseif ($paid <= 0.0) {
        $status = 'unpaid';
        $label  = 'Unpaid';
    } elseif ($due > 0.001) {
        $status = 'partial';
        $label  = 'Partial';
    } else {
        $status = 'paid';
        $label  = 'Paid';
    }

    return [
        'fine'   => $fine,
        'paid'   => $paid,
        'due'    => $due,
        'status' => $status,
        'label'  => $label
    ];
}

/**
 * Render Bootstrap badge HTML for a fine status.
 *
 * @param string $status ('no_fine', 'unpaid', 'partial', 'paid')
 * @return string HTML badge string
 */
function render_fine_status_badge($status) {
    $status = strtolower((string)$status);

    return match($status) {
        'paid'    => '<span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 px-2 py-1">Paid</span>',
        'partial' => '<span class="badge bg-secondary bg-opacity-25 text-dark border border-secondary border-opacity-50 px-2 py-1">Partial</span>',
        'unpaid'  => '<span class="badge bg-warning bg-opacity-10 text-dark border border-warning border-opacity-50 px-2 py-1">Unpaid</span>',
        default   => '<span class="badge bg-light text-secondary border px-2 py-1">No Fine</span>'
    };
}
