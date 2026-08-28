<?php
/**
 * Installer Wizard - Step 1: Server Requirements Check
 * Library Management System - Phase 8
 */

require_once __DIR__ . '/includes/installer_functions.php';

// Enforce global lock guard
check_install_lock();

$diag = check_server_requirements();
$all_passed = $diag['all_passed'];
$checks = $diag['checks'];

$page_title = "Step 1: System Requirements";
$current_step = 1;
require_once __DIR__ . '/includes/installer_header.php';
?>

<div class="mb-4">
    <h4 class="fw-bold text-dark mb-1">Server Compatibility & Requirements</h4>
    <p class="text-muted small mb-0">Verifying PHP runtime, essential database extensions, and filesystem write permissions.</p>
</div>

<!-- Status Alert Banner -->
<?php if ($all_passed): ?>
    <div class="alert alert-success border d-flex align-items-center justify-content-between p-3 mb-4" role="alert">
        <div class="d-flex align-items-center gap-2">
            <i class="bi bi-check-circle-fill fs-4 text-success"></i>
            <div>
                <strong>System Ready:</strong> All required PHP extensions and directory permissions are satisfied.
            </div>
        </div>
        <a href="?recheck=1" class="btn btn-outline-success btn-sm"><i class="bi bi-arrow-clockwise me-1"></i>Re-check</a>
    </div>
<?php else: ?>
    <div class="alert alert-danger border d-flex align-items-center justify-content-between p-3 mb-4" role="alert">
        <div class="d-flex align-items-center gap-2">
            <i class="bi bi-exclamation-triangle-fill fs-4 text-danger"></i>
            <div>
                <strong>Action Required:</strong> One or more system checks failed. Please address the marked requirements below and re-check.
            </div>
        </div>
        <a href="?recheck=1" class="btn btn-outline-danger btn-sm"><i class="bi bi-arrow-clockwise me-1"></i>Re-check</a>
    </div>
<?php endif; ?>

<!-- Requirements Diagnostics Table -->
<div class="card border shadow-sm mb-4">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light text-secondary small text-uppercase" style="letter-spacing: 0.05em;">
                <tr>
                    <th class="ps-4">Requirement Category</th>
                    <th>Component</th>
                    <th>Current Value</th>
                    <th class="text-end pe-4">Status</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($checks as $c): ?>
                    <tr>
                        <td class="ps-4 text-muted small fw-semibold"><?php echo htmlspecialchars($c['category']); ?></td>
                        <td>
                            <strong class="text-dark d-block"><?php echo htmlspecialchars($c['item']); ?></strong>
                            <?php if (!$c['passed']): ?>
                                <span class="text-danger small"><i class="bi bi-info-circle me-1"></i><?php echo htmlspecialchars($c['help']); ?></span>
                            <?php endif; ?>
                        </td>
                        <td class="font-monospace small text-muted"><?php echo htmlspecialchars($c['current']); ?></td>
                        <td class="text-end pe-4">
                            <?php if ($c['passed']): ?>
                                <span class="badge req-badge-pass px-2 py-1"><i class="bi bi-check-lg me-1"></i>Passed</span>
                            <?php else: ?>
                                <span class="badge req-badge-fail px-2 py-1"><i class="bi bi-x-lg me-1"></i>Failed</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Navigation Actions -->
<div class="d-flex justify-content-between align-items-center pt-3 border-top">
    <a href="<?php echo get_installer_base_url(); ?>install/index.php" class="btn btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i>Previous
    </a>
    
    <?php if ($all_passed): ?>
        <a href="<?php echo get_installer_base_url(); ?>install/step2_database.php" class="btn btn-installer-primary px-4">
            Next: Database Setup <i class="bi bi-arrow-right ms-1"></i>
        </a>
    <?php else: ?>
        <button type="button" class="btn btn-installer-primary px-4" disabled title="Fix all failed requirements to proceed">
            Next: Database Setup <i class="bi bi-arrow-right ms-1"></i>
        </button>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/installer_footer.php'; ?>
