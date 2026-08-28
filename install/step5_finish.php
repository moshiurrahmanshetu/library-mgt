<?php
/**
 * Installer Wizard - Step 5: Finalize & Success
 * Library Management System - Phase 8
 */

require_once __DIR__ . '/includes/installer_functions.php';

$app_base_url = get_installer_base_url();
$admin_email = $_SESSION['installed_admin_email'] ?? 'admin@library.com';

// If installation configuration in session is ready to be written
if (!empty($_SESSION['install_db'])) {
    $db_cfg = $_SESSION['install_db'];

    // 1. Build and write config/installed.config.php
    $config_template = <<<PHP
<?php
/**
 * Generated Installation Configuration
 * Library Management System
 * Installed on: %s
 */

define('DB_HOST', '%s');
define('DB_PORT', '%s');
define('DB_NAME', '%s');
define('DB_USER', '%s');
define('DB_PASS', '%s');
define('APP_BASE_URL', '');

PHP;

    $config_content = sprintf(
        $config_template,
        date('Y-m-d H:i:s'),
        addslashes($db_cfg['host']),
        addslashes($db_cfg['port']),
        addslashes($db_cfg['name']),
        addslashes($db_cfg['user']),
        addslashes($db_cfg['pass'])
    );

    $config_file = APP_ROOT . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'installed.config.php';
    @file_put_contents($config_file, $config_content);

    // 2. Write install/installed.lock
    $lock_file = INSTALL_ROOT . DIRECTORY_SEPARATOR . 'installed.lock';
    $lock_content = "Installation completed successfully on " . date('Y-m-d H:i:s') . "\n";
    @file_put_contents($lock_file, $lock_content);

    // 3. Clear sensitive database session variables
    unset($_SESSION['install_db']);
}

$page_title = "Installation Complete";
$current_step = 5;
require_once __DIR__ . '/includes/installer_header.php';
?>

<div class="text-center py-4">
    <div class="d-inline-flex p-3 rounded-circle bg-success bg-opacity-10 border border-success border-opacity-25 mb-3">
        <i class="bi bi-check-circle-fill fs-1 text-success"></i>
    </div>
    <h2 class="fw-bold text-dark mb-2">Setup Completed Successfully!</h2>
    <p class="text-muted mx-auto mb-4" style="max-width: 520px;">
        The Library Management System is now fully installed, configured, and ready for use.
    </p>

    <!-- Installation Summary Card -->
    <div class="card bg-light border text-start p-4 mb-4 mx-auto" style="max-width: 540px;">
        <h6 class="fw-bold text-dark mb-3">
            <i class="bi bi-card-checklist me-2 text-muted"></i>Deployment Summary
        </h6>
        <div class="d-flex justify-content-between py-2 border-bottom small">
            <span class="text-muted">Administrator Login:</span>
            <strong class="text-dark font-monospace"><?php echo htmlspecialchars($admin_email); ?></strong>
        </div>
        <div class="d-flex justify-content-between py-2 border-bottom small">
            <span class="text-muted">Configuration File:</span>
            <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25">config/installed.config.php</span>
        </div>
        <div class="d-flex justify-content-between py-2 small">
            <span class="text-muted">Security Lock:</span>
            <span class="badge bg-dark font-monospace">install/installed.lock</span>
        </div>
    </div>

    <!-- Security Warning Card -->
    <div class="card border border-warning shadow-sm text-start p-4 mb-4 mx-auto" style="max-width: 540px; background-color: #fffbeb;">
        <div class="d-flex gap-3">
            <i class="bi bi-shield-exclamation fs-3 text-warning"></i>
            <div>
                <h6 class="fw-bold text-dark mb-1">Recommended Security Step</h6>
                <p class="small text-muted mb-0">
                    For maximum security on production servers, please delete the <code>/install</code> directory from your web server. The installer is now permanently locked, but removing the folder entirely is industry best practice.
                </p>
            </div>
        </div>
    </div>

    <!-- Login Button -->
    <div class="d-flex justify-content-center gap-3">
        <a href="<?php echo $app_base_url; ?>auth/login.php" class="btn btn-installer-primary btn-lg px-5 py-2 fs-6">
            <i class="bi bi-box-arrow-in-right me-2"></i>Go to Login Screen
        </a>
    </div>
</div>

<?php require_once __DIR__ . '/includes/installer_footer.php'; ?>
