<?php
/**
 * Installer Wizard - Step 3: Database Schema Migration
 * Library Management System - Phase 8
 */

require_once __DIR__ . '/includes/installer_functions.php';

// Enforce global lock guard
check_install_lock();

if (empty($_SESSION['install_db'])) {
    header("Location: " . get_installer_base_url() . "install/step2_database.php");
    exit;
}

$db_cfg = $_SESSION['install_db'];
$has_existing_tables = false;
$existing_table_count = 0;

try {
    $dsn = "mysql:host={$db_cfg['host']};port={$db_cfg['port']};dbname={$db_cfg['name']};charset=utf8mb4";
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ];
    $pdo = new PDO($dsn, $db_cfg['user'], $db_cfg['pass'], $options);

    $tables_stmt = $pdo->query("SHOW TABLES");
    $tables = $tables_stmt->fetchAll(PDO::FETCH_COLUMN);
    $existing_table_count = count($tables);
    $has_existing_tables = ($existing_table_count > 0);

} catch (PDOException $e) {
    $_SESSION['flash_error'] = "Could not connect to database '{$db_cfg['name']}': " . $e->getMessage();
    header("Location: " . get_installer_base_url() . "install/step2_database.php");
    exit;
}

// Discover SQL files in database/
$db_dir = APP_ROOT . DIRECTORY_SEPARATOR . 'database';
$files = scandir($db_dir);
$sql_files = [];
foreach ($files as $file) {
    if (preg_match('/^(\d+)_.*\.sql$/', $file, $matches)) {
        $sql_files[(int)$matches[1]] = $file;
    }
}
ksort($sql_files, SORT_NUMERIC);

$page_title = "Step 3: Import Database Schema";
$current_step = 3;
require_once __DIR__ . '/includes/installer_header.php';
?>

<div class="mb-4">
    <h4 class="fw-bold text-dark mb-1">Database Schema Import</h4>
    <p class="text-muted small mb-0">Initializing core tables, indexes, role catalogs, and permission definitions in <code><?php echo htmlspecialchars($db_cfg['name']); ?></code>.</p>
</div>

<?php if ($has_existing_tables): ?>
    <div class="alert alert-warning border mb-4">
        <div class="d-flex align-items-center gap-2">
            <i class="bi bi-exclamation-triangle-fill fs-4 text-warning"></i>
            <div>
                <strong>Existing Tables Detected:</strong> The target database currently contains <strong><?php echo $existing_table_count; ?></strong> table(s). Please choose how to proceed:
            </div>
        </div>
    </div>

    <div class="card border shadow-sm p-4 mb-4">
        <div class="form-check mb-3">
            <input class="form-check-input" type="radio" name="import_mode" id="mode_skip" value="skip" checked>
            <label class="form-check-label" for="mode_skip">
                <strong class="text-dark">Skip import — Use existing database data as-is</strong>
                <div class="text-muted small">Preserves all existing data, tables, and records without modifications.</div>
            </label>
        </div>

        <div class="form-check">
            <input class="form-check-input" type="radio" name="import_mode" id="mode_drop" value="drop">
            <label class="form-check-label" for="mode_drop">
                <strong class="text-danger">Drop all existing tables and reimport clean schema</strong>
                <div class="text-muted small">Wipes all tables in this database and executes a clean schema import.</div>
            </label>
        </div>

        <div id="dropConfirmContainer" class="mt-3 p-3 bg-light border rounded d-none">
            <div class="form-check">
                <input class="form-check-input" type="checkbox" id="confirm_drop">
                <label class="form-check-label text-danger small fw-semibold" for="confirm_drop">
                    I understand that this action will permanently delete all existing tables and data in '<?php echo htmlspecialchars($db_cfg['name']); ?>'.
                </label>
            </div>
        </div>
    </div>
<?php else: ?>
    <input type="hidden" name="import_mode" id="mode_drop" value="fresh">
<?php endif; ?>

<!-- SQL Files Checklist Card -->
<div class="card border shadow-sm p-4 mb-4">
    <h6 class="fw-bold text-dark mb-3">
        <i class="bi bi-folder-check me-2 text-muted"></i>Migration Scripts (<?php echo count($sql_files); ?> Files Discovered)
    </h6>

    <div id="fileListContainer">
        <?php foreach ($sql_files as $idx => $fn): ?>
            <div class="sql-file-item" id="file_<?php echo $idx; ?>">
                <span><i class="bi bi-file-earmark-code me-2 text-secondary"></i><?php echo htmlspecialchars($fn); ?></span>
                <span class="badge bg-light text-muted border file-status">Pending</span>
            </div>
        <?php endforeach; ?>
    </div>

    <!-- Import Trigger Button & Progress Info -->
    <div class="mt-4 pt-3 border-top d-flex justify-content-between align-items-center">
        <button type="button" id="btnStartImport" class="btn btn-installer-accent px-4">
            <i class="bi bi-database-gear me-1"></i>Start Schema Import
        </button>
        <span id="importFeedback" class="small fw-semibold text-muted"></span>
    </div>
</div>

<div class="d-flex justify-content-between align-items-center pt-3 border-top">
    <a href="<?php echo get_installer_base_url(); ?>install/step2_database.php" class="btn btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i>Previous
    </a>
    <a href="<?php echo get_installer_base_url(); ?>install/step4_admin.php" id="btnNext" class="btn btn-installer-primary px-4 <?php echo $has_existing_tables ? '' : 'disabled'; ?>">
        Next: Admin Account <i class="bi bi-arrow-right ms-1"></i>
    </a>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const btnStart = document.getElementById('btnStartImport');
    const btnNext = document.getElementById('btnNext');
    const feedback = document.getElementById('importFeedback');
    const modeSkip = document.getElementById('mode_skip');
    const modeDrop = document.getElementById('mode_drop');
    const dropConfirmContainer = document.getElementById('dropConfirmContainer');
    const confirmDrop = document.getElementById('confirm_drop');

    if (modeSkip && modeDrop) {
        modeSkip.addEventListener('change', () => {
            dropConfirmContainer.classList.add('d-none');
            btnStart.disabled = false;
            btnNext.classList.remove('disabled');
        });

        modeDrop.addEventListener('change', () => {
            dropConfirmContainer.classList.remove('d-none');
            btnStart.disabled = !confirmDrop.checked;
            btnNext.classList.add('disabled');
        });

        if (confirmDrop) {
            confirmDrop.addEventListener('change', () => {
                btnStart.disabled = !confirmDrop.checked;
            });
        }
    }

    btnStart.addEventListener('click', async function() {
        if (modeDrop && modeDrop.checked && confirmDrop && !confirmDrop.checked) {
            alert('Please check the confirmation box to authorize dropping existing tables.');
            return;
        }

        btnStart.disabled = true;
        btnStart.innerHTML = '<span class="spinner-border spinner-border-sm me-1" role="status"></span>Importing Schema...';
        feedback.className = 'small fw-semibold text-primary';
        feedback.textContent = 'Executing database migrations...';

        const formData = new FormData();
        const shouldDrop = (modeDrop && (modeDrop.checked || modeDrop.value === 'fresh')) ? '1' : '0';
        formData.append('drop_existing', shouldDrop);

        try {
            const response = await fetch('step3_run_import.php', {
                method: 'POST',
                body: formData
            });
            const data = await response.json();

            if (data.success) {
                feedback.className = 'small fw-semibold text-success';
                feedback.innerHTML = '<i class="bi bi-check-circle-fill me-1"></i>' + data.message;
                
                // Mark all files as success
                document.querySelectorAll('.file-status').forEach(el => {
                    el.className = 'badge req-badge-pass';
                    el.innerHTML = '<i class="bi bi-check me-1"></i>Imported';
                });

                btnNext.classList.remove('disabled');
                btnStart.innerHTML = '<i class="bi bi-check-all me-1"></i>Import Completed';
            } else {
                feedback.className = 'small fw-semibold text-danger';
                feedback.innerHTML = '<i class="bi bi-x-circle-fill me-1"></i>' + data.message;
                btnStart.disabled = false;
                btnStart.innerHTML = '<i class="bi bi-arrow-clockwise me-1"></i>Retry Import';
            }
        } catch (err) {
            feedback.className = 'small fw-semibold text-danger';
            feedback.innerHTML = '<i class="bi bi-x-circle-fill me-1"></i>Import request failed. Please check network/console.';
            btnStart.disabled = false;
            btnStart.innerHTML = '<i class="bi bi-arrow-clockwise me-1"></i>Retry Import';
        }
    });
});
</script>

<?php require_once __DIR__ . '/includes/installer_footer.php'; ?>
