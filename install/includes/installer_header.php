<?php
/**
 * Installer Layout Header
 * Library Management System - Phase 8
 */

require_once __DIR__ . '/installer_functions.php';

// Enforce global lock guard
check_install_lock();

$current_step = isset($current_step) ? (int)$current_step : 0;
$installer_base = get_installer_base_url();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($page_title ?? 'Installation Wizard'); ?> - Library Management System</title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <!-- Installer Custom Styles -->
    <link href="<?php echo $installer_base; ?>install/assets/installer.css" rel="stylesheet">
</head>
<body>

<div class="installer-container my-4 my-md-5">
    <div class="installer-card">
        <!-- Brand & Step Indicator Header -->
        <div class="installer-header">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div class="installer-brand">
                    <i class="bi bi-book-half text-dark fs-3"></i>
                    <span>Library Management System</span>
                </div>
                <span class="badge bg-light text-muted border font-monospace">Setup Wizard v1.0</span>
            </div>

            <!-- Steps Pill Progress Bar (Steps 1 to 5) -->
            <?php if ($current_step > 0): ?>
                <div class="step-nav">
                    <div class="step-item <?php echo ($current_step === 1) ? 'active' : ($current_step > 1 ? 'completed' : ''); ?>">
                        <div class="step-bubble"><?php echo ($current_step > 1) ? '<i class="bi bi-check"></i>' : '1'; ?></div>
                        <div class="step-label">Requirements</div>
                    </div>
                    <div class="step-item <?php echo ($current_step === 2) ? 'active' : ($current_step > 2 ? 'completed' : ''); ?>">
                        <div class="step-bubble"><?php echo ($current_step > 2) ? '<i class="bi bi-check"></i>' : '2'; ?></div>
                        <div class="step-label">Database</div>
                    </div>
                    <div class="step-item <?php echo ($current_step === 3) ? 'active' : ($current_step > 3 ? 'completed' : ''); ?>">
                        <div class="step-bubble"><?php echo ($current_step > 3) ? '<i class="bi bi-check"></i>' : '3'; ?></div>
                        <div class="step-label">Import Schema</div>
                    </div>
                    <div class="step-item <?php echo ($current_step === 4) ? 'active' : ($current_step > 4 ? 'completed' : ''); ?>">
                        <div class="step-bubble"><?php echo ($current_step > 4) ? '<i class="bi bi-check"></i>' : '4'; ?></div>
                        <div class="step-label">Admin Account</div>
                    </div>
                    <div class="step-item <?php echo ($current_step === 5) ? 'active' : ''; ?>">
                        <div class="step-bubble"><?php echo ($current_step === 5) ? '<i class="bi bi-check"></i>' : '5'; ?></div>
                        <div class="step-label">Finish</div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Step Body Container -->
        <div class="installer-body">
