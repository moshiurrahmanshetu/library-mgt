<?php
/**
 * Installer Wizard - Step 4: Administrator Account Setup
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
$errors = [];

$admin_name  = isset($_POST['admin_name']) ? trim($_POST['admin_name']) : '';
$admin_email = isset($_POST['admin_email']) ? trim($_POST['admin_email']) : '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $admin_name             = isset($_POST['admin_name']) ? trim($_POST['admin_name']) : '';
    $admin_email            = isset($_POST['admin_email']) ? trim($_POST['admin_email']) : '';
    $admin_password         = isset($_POST['admin_password']) ? $_POST['admin_password'] : '';
    $admin_confirm_password = isset($_POST['admin_confirm_password']) ? $_POST['admin_confirm_password'] : '';

    if (empty($admin_name)) {
        $errors[] = 'Administrator full name is required.';
    }

    if (empty($admin_email) || !filter_var($admin_email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'A valid administrator email address is required.';
    }

    if (strlen($admin_password) < 8) {
        $errors[] = 'Password must be at least 8 characters in length.';
    } elseif ($admin_password !== $admin_confirm_password) {
        $errors[] = 'Password confirmation does not match.';
    }

    if (empty($errors)) {
        try {
            $dsn = "mysql:host={$db_cfg['host']};port={$db_cfg['port']};dbname={$db_cfg['name']};charset=utf8mb4";
            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
            ];
            $pdo = new PDO($dsn, $db_cfg['user'], $db_cfg['pass'], $options);

            // 1. Get Admin Role ID
            $role_stmt = $pdo->query("SELECT id FROM roles WHERE LOWER(role_name) = 'admin' LIMIT 1");
            $role_row = $role_stmt->fetch();
            $admin_role_id = $role_row ? (int)$role_row['id'] : 1;

            $hashed_pass = password_hash($admin_password, PASSWORD_BCRYPT);

            // 2. Check if a seeded admin account exists
            $admin_check = $pdo->prepare("SELECT id FROM users WHERE role_id = :role_id ORDER BY id ASC LIMIT 1");
            $admin_check->execute([':role_id' => $admin_role_id]);
            $existing_admin = $admin_check->fetch();

            if ($existing_admin) {
                $target_admin_id = (int)$existing_admin['id'];
                
                // Ensure email is not duplicate with any OTHER account
                $dup_stmt = $pdo->prepare("SELECT id FROM users WHERE email = :email AND id != :id LIMIT 1");
                $dup_stmt->execute([':email' => $admin_email, ':id' => $target_admin_id]);
                if ($dup_stmt->fetch()) {
                    $errors[] = "The email address '{$admin_email}' is already registered by another account.";
                } else {
                    // Update seeded admin row with buyer's credentials
                    $upd_stmt = $pdo->prepare("
                        UPDATE users 
                        SET full_name = :full_name, email = :email, password = :password, status = 'active'
                        WHERE id = :id
                    ");
                    $upd_stmt->execute([
                        ':full_name' => $admin_name,
                        ':email'     => $admin_email,
                        ':password'  => $hashed_pass,
                        ':id'        => $target_admin_id
                    ]);
                }
            } else {
                // Ensure email uniqueness
                $dup_stmt = $pdo->prepare("SELECT id FROM users WHERE email = :email LIMIT 1");
                $dup_stmt->execute([':email' => $admin_email]);
                if ($dup_stmt->fetch()) {
                    $errors[] = "The email address '{$admin_email}' is already registered.";
                } else {
                    // Insert new admin account
                    $ins_stmt = $pdo->prepare("
                        INSERT INTO users (role_id, full_name, email, password, avatar, status)
                        VALUES (:role_id, :full_name, :email, :password, 'assets/images/default-avatar.svg', 'active')
                    ");
                    $ins_stmt->execute([
                        ':role_id'   => $admin_role_id,
                        ':full_name' => $admin_name,
                        ':email'     => $admin_email,
                        ':password'  => $hashed_pass
                    ]);
                }
            }

            if (empty($errors)) {
                $_SESSION['installed_admin_email'] = $admin_email;
                header("Location: " . get_installer_base_url() . "install/step5_finish.php");
                exit;
            }

        } catch (PDOException $e) {
            $errors[] = 'Database error saving administrator account: ' . $e->getMessage();
        }
    }
}

$page_title = "Step 4: Create Admin Account";
$current_step = 4;
require_once __DIR__ . '/includes/installer_header.php';
?>

<div class="mb-4">
    <h4 class="fw-bold text-dark mb-1">Primary Administrator Account</h4>
    <p class="text-muted small mb-0">Create your primary Super-Administrator account to manage all aspects of the Library Management System.</p>
</div>

<?php if (!empty($errors)): ?>
    <div class="alert alert-danger alert-dismissible fade show mb-4" role="alert">
        <div class="fw-bold mb-1"><i class="bi bi-exclamation-octagon-fill me-2"></i>Please fix the following:</div>
        <ul class="mb-0 ps-3 small">
            <?php foreach ($errors as $err): ?>
                <li><?php echo htmlspecialchars($err); ?></li>
            <?php endforeach; ?>
        </ul>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>

<form method="POST" action="<?php echo get_installer_base_url(); ?>install/step4_admin.php" class="needs-validation" novalidate>
    <div class="card border shadow-sm p-4 mb-4">
        <div class="row g-3">
            <div class="col-md-6">
                <label for="admin_name" class="form-label fw-semibold text-secondary small">Administrator Full Name <span class="text-danger">*</span></label>
                <input type="text" class="form-control" id="admin_name" name="admin_name" value="<?php echo htmlspecialchars($admin_name); ?>" placeholder="e.g. System Admin" required>
            </div>

            <div class="col-md-6">
                <label for="admin_email" class="form-label fw-semibold text-secondary small">Administrator Email Address <span class="text-danger">*</span></label>
                <input type="email" class="form-control" id="admin_email" name="admin_email" value="<?php echo htmlspecialchars($admin_email); ?>" placeholder="e.g. admin@library.com" required>
            </div>

            <div class="col-md-6">
                <label for="admin_password" class="form-label fw-semibold text-secondary small">Password <span class="text-danger">*</span></label>
                <input type="password" class="form-control" id="admin_password" name="admin_password" placeholder="Minimum 8 characters" required>
                <div class="form-text small">Use a strong password with letters, numbers, and symbols.</div>
            </div>

            <div class="col-md-6">
                <label for="admin_confirm_password" class="form-label fw-semibold text-secondary small">Confirm Password <span class="text-danger">*</span></label>
                <input type="password" class="form-control" id="admin_confirm_password" name="admin_confirm_password" placeholder="Re-type password" required>
            </div>
        </div>
    </div>

    <div class="d-flex justify-content-between align-items-center pt-3 border-top">
        <a href="<?php echo get_installer_base_url(); ?>install/step3_import.php" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i>Previous
        </a>
        <button type="submit" class="btn btn-installer-primary px-4">
            Create Admin & Finalize <i class="bi bi-arrow-right ms-1"></i>
        </button>
    </div>
</form>

<?php require_once __DIR__ . '/includes/installer_footer.php'; ?>
