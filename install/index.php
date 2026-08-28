<?php
/**
 * Installer Wizard - Step 0: Welcome Screen
 * Library Management System - Phase 8
 */

require_once __DIR__ . '/includes/installer_functions.php';

// Enforce global lock guard
check_install_lock();

$page_title = "Welcome to Setup";
$current_step = 0;
require_once __DIR__ . '/includes/installer_header.php';
?>

<div class="text-center py-4">
    <div class="d-inline-flex p-3 rounded-circle bg-light border mb-3">
        <i class="bi bi-rocket-takeoff-fill fs-1 text-dark"></i>
    </div>
    <h2 class="fw-bold text-dark mb-2">Welcome to Library Management System</h2>
    <p class="text-muted mx-auto" style="max-width: 540px;">
        Thank you for purchasing and choosing this Library Management System. This automated setup wizard will guide you through verifying server requirements, connecting your MySQL database, importing initial schema tables, and creating your primary Administrator account in just a few clicks.
    </p>

    <div class="card bg-light border text-start p-4 my-4 mx-auto" style="max-width: 580px;">
        <h6 class="fw-bold text-dark mb-3">
            <i class="bi bi-info-circle me-2 text-muted"></i>What You Will Need
        </h6>
        <ul class="list-unstyled mb-0 d-flex flex-column gap-2 small text-muted">
            <li class="d-flex align-items-center gap-2">
                <i class="bi bi-check-circle-fill text-success"></i>
                <span>PHP 8.0+ with PDO, mbstring, and fileinfo extensions enabled</span>
            </li>
            <li class="d-flex align-items-center gap-2">
                <i class="bi bi-check-circle-fill text-success"></i>
                <span>MySQL server database credentials (host, database name, username, password)</span>
            </li>
            <li class="d-flex align-items-center gap-2">
                <i class="bi bi-check-circle-fill text-success"></i>
                <span>Write permissions on the <code>/config</code> and <code>/install</code> directories</span>
            </li>
        </ul>
    </div>

    <div class="d-flex justify-content-center gap-3">
        <a href="<?php echo get_installer_base_url(); ?>install/step1_requirements.php" class="btn btn-installer-primary btn-lg px-4 py-2 fs-6">
            Start Installation <i class="bi bi-arrow-right ms-2"></i>
        </a>
    </div>
</div>

<?php require_once __DIR__ . '/includes/installer_footer.php'; ?>
