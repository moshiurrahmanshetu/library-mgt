<?php
/**
 * Installer Wizard - Step 2: Database Setup Form
 * Library Management System - Phase 8
 */

require_once __DIR__ . '/includes/installer_functions.php';

// Enforce global lock guard
check_install_lock();

// Retrieve previously tested parameters from session or supply defaults
$sess_db = $_SESSION['install_db'] ?? [];
$db_host = $sess_db['host'] ?? 'localhost';
$db_port = $sess_db['port'] ?? '3306';
$db_name = $sess_db['name'] ?? 'library_management_system';
$db_user = $sess_db['user'] ?? 'root';
$db_pass = $sess_db['pass'] ?? '';

// Check if form was submitted
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $db_host = isset($_POST['db_host']) ? trim($_POST['db_host']) : 'localhost';
    $db_port = isset($_POST['db_port']) ? trim($_POST['db_port']) : '3306';
    $db_name = isset($_POST['db_name']) ? trim($_POST['db_name']) : '';
    $db_user = isset($_POST['db_user']) ? trim($_POST['db_user']) : '';
    $db_pass = isset($_POST['db_pass']) ? (string)$_POST['db_pass'] : '';

    $test = test_db_connection($db_host, $db_port, $db_name, $db_user, $db_pass);
    if ($test['success']) {
        $_SESSION['install_db'] = [
            'host' => $db_host,
            'port' => $db_port,
            'name' => $db_name,
            'user' => $db_user,
            'pass' => $db_pass
        ];
        header("Location: " . get_installer_base_url() . "install/step3_import.php");
        exit;
    } else {
        $error_message = $test['message'];
    }
}

$page_title = "Step 2: Database Configuration";
$current_step = 2;
require_once __DIR__ . '/includes/installer_header.php';
?>

<div class="mb-4">
    <h4 class="fw-bold text-dark mb-1">MySQL Database Configuration</h4>
    <p class="text-muted small mb-0">Enter your MySQL database connection credentials. If the database does not exist, the installer will attempt to create it automatically.</p>
</div>

<?php if (!empty($error_message)): ?>
    <div class="alert alert-danger border mb-4">
        <i class="bi bi-exclamation-octagon me-2"></i><?php echo htmlspecialchars($error_message); ?>
    </div>
<?php endif; ?>

<form id="dbForm" method="POST" action="<?php echo get_installer_base_url(); ?>install/step2_database.php" class="needs-validation" novalidate>
    <div class="card border shadow-sm p-4 mb-4">
        <div class="row g-3">
            <div class="col-md-8">
                <label for="db_host" class="form-label fw-semibold text-secondary small">Database Host <span class="text-danger">*</span></label>
                <input type="text" class="form-control font-monospace" id="db_host" name="db_host" value="<?php echo htmlspecialchars($db_host); ?>" placeholder="localhost or 127.0.0.1" required>
            </div>
            <div class="col-md-4">
                <label for="db_port" class="form-label fw-semibold text-secondary small">Port</label>
                <input type="text" class="form-control font-monospace" id="db_port" name="db_port" value="<?php echo htmlspecialchars($db_port); ?>" placeholder="3306" required>
            </div>

            <div class="col-md-12">
                <label for="db_name" class="form-label fw-semibold text-secondary small">Database Name <span class="text-danger">*</span></label>
                <input type="text" class="form-control font-monospace" id="db_name" name="db_name" value="<?php echo htmlspecialchars($db_name); ?>" placeholder="e.g. library_db" required>
                <div class="form-text small">Use letters, numbers, and underscores only.</div>
            </div>

            <div class="col-md-6">
                <label for="db_user" class="form-label fw-semibold text-secondary small">Database Username <span class="text-danger">*</span></label>
                <input type="text" class="form-control font-monospace" id="db_user" name="db_user" value="<?php echo htmlspecialchars($db_user); ?>" placeholder="e.g. root" required>
            </div>
            <div class="col-md-6">
                <label for="db_pass" class="form-label fw-semibold text-secondary small">Database Password</label>
                <input type="password" class="form-control font-monospace" id="db_pass" name="db_pass" value="<?php echo htmlspecialchars($db_pass); ?>" placeholder="Leave blank if no password">
            </div>
        </div>

        <div class="mt-4 pt-3 border-top d-flex justify-content-between align-items-center">
            <button type="button" id="btnTest" class="btn btn-outline-dark btn-sm px-3">
                <i class="bi bi-plug me-1"></i>Test Database Connection
            </button>
            <span id="testFeedback" class="small fw-semibold"></span>
        </div>
    </div>

    <div class="d-flex justify-content-between align-items-center pt-3 border-top">
        <a href="<?php echo get_installer_base_url(); ?>install/step1_requirements.php" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i>Previous
        </a>
        <button type="submit" id="btnNext" class="btn btn-installer-primary px-4">
            Next: Import Database <i class="bi bi-arrow-right ms-1"></i>
        </button>
    </div>
</form>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('dbForm');
    const btnTest = document.getElementById('btnTest');
    const btnNext = document.getElementById('btnNext');
    const feedback = document.getElementById('testFeedback');
    
    const inputs = form.querySelectorAll('input');
    let isTested = <?php echo !empty($sess_db) ? 'true' : 'false'; ?>;

    // Invalidate test state when inputs change
    inputs.forEach(input => {
        input.addEventListener('input', () => {
            isTested = false;
            feedback.innerHTML = '';
        });
    });

    btnTest.addEventListener('click', async function() {
        btnTest.disabled = true;
        btnTest.innerHTML = '<span class="spinner-border spinner-border-sm me-1" role="status"></span>Testing...';
        feedback.className = 'small fw-semibold text-muted';
        feedback.textContent = 'Connecting to database server...';

        const formData = new FormData(form);

        try {
            const response = await fetch('step2_test_connection.php', {
                method: 'POST',
                body: formData
            });
            const data = await response.json();

            if (data.success) {
                isTested = true;
                feedback.className = 'small fw-semibold text-success';
                feedback.innerHTML = '<i class="bi bi-check-circle me-1"></i>' + data.message;
            } else {
                isTested = false;
                feedback.className = 'small fw-semibold text-danger';
                feedback.innerHTML = '<i class="bi bi-x-circle me-1"></i>' + data.message;
            }
        } catch (err) {
            feedback.className = 'small fw-semibold text-danger';
            feedback.innerHTML = '<i class="bi bi-x-circle me-1"></i>AJAX request failed. Please check network console.';
        } finally {
            btnTest.disabled = false;
            btnTest.innerHTML = '<i class="bi bi-plug me-1"></i>Test Database Connection';
        }
    });

    form.addEventListener('submit', function(e) {
        if (!form.checkValidity()) {
            e.preventDefault();
            form.classList.add('was-validated');
        }
    });
});
</script>

<?php require_once __DIR__ . '/includes/installer_footer.php'; ?>
