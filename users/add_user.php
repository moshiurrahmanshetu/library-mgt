<?php
/**
 * User Administration - Create New User
 * Library Management System - Phase 7
 */

require_once dirname(__DIR__) . '/includes/auth_check.php';

// Strict Admin-Only Access Control
require_role(['admin']);

$db = getDBConnection();
$errors = [];

// Fetch all system roles dynamically
try {
    $roles_stmt = $db->query("SELECT id, role_name, description FROM roles ORDER BY id ASC");
    $all_roles = $roles_stmt->fetchAll();
} catch (PDOException $e) {
    $all_roles = [];
}

$full_name = '';
$email     = '';
$phone     = '';
$role_id   = 0;
$status    = 'active';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name        = isset($_POST['full_name']) ? trim($_POST['full_name']) : '';
    $email            = isset($_POST['email']) ? trim($_POST['email']) : '';
    $phone            = isset($_POST['phone']) ? trim($_POST['phone']) : '';
    $role_id          = isset($_POST['role_id']) ? (int)$_POST['role_id'] : 0;
    $status           = isset($_POST['status']) ? trim($_POST['status']) : 'active';
    $password         = isset($_POST['password']) ? $_POST['password'] : '';
    $confirm_password = isset($_POST['confirm_password']) ? $_POST['confirm_password'] : '';

    // Validation
    if (empty($full_name)) {
        $errors[] = 'Full name is required.';
    }

    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'A valid email address is required.';
    }

    if ($role_id <= 0) {
        $errors[] = 'Please select a system role for the user.';
    }

    if (!in_array($status, ['active', 'inactive', 'blocked'], true)) {
        $errors[] = 'Please select a valid account status.';
    }

    if (strlen($password) < 6) {
        $errors[] = 'Password must be at least 6 characters in length.';
    } elseif ($password !== $confirm_password) {
        $errors[] = 'Password confirmation does not match.';
    }

    // Check email duplicate in `users` table
    if (empty($errors)) {
        try {
            $dup_stmt = $db->prepare("SELECT id FROM users WHERE email = :email LIMIT 1");
            $dup_stmt->execute([':email' => $email]);
            if ($dup_stmt->fetch()) {
                $errors[] = 'An account with this email address is already registered.';
            }
        } catch (PDOException $e) {
            $errors[] = 'Database error verifying email availability: ' . $e->getMessage();
        }
    }

    // Insert user into database
    if (empty($errors)) {
        try {
            $password_hash = password_hash($password, PASSWORD_BCRYPT);
            $default_avatar = 'assets/images/default-avatar.svg';

            $ins_stmt = $db->prepare("
                INSERT INTO users (role_id, full_name, email, password, phone, avatar, status)
                VALUES (:role_id, :full_name, :email, :password, :phone, :avatar, :status)
            ");
            $ins_stmt->execute([
                ':role_id'   => $role_id,
                ':full_name' => $full_name,
                ':email'     => $email,
                ':password'  => $password_hash,
                ':phone'     => $phone,
                ':avatar'    => $default_avatar,
                ':status'    => $status
            ]);

            set_flash('success', "User account '" . sanitize($full_name) . "' created successfully.");
            header("Location: " . BASE_URL . "users/list_users.php");
            exit;

        } catch (PDOException $e) {
            $errors[] = 'Database error creating user account: ' . $e->getMessage();
        }
    }
}

$page_title = "Add New User";
require_once dirname(__DIR__) . '/includes/header.php';
?>

<!-- Page Header -->
<div class="page-header">
    <div>
        <h1 class="page-title">Create User Account</h1>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb text-muted">
                <li class="breadcrumb-item"><a href="<?php echo BASE_URL; ?>dashboard/index.php" class="text-decoration-none">Dashboard</a></li>
                <li class="breadcrumb-item"><a href="<?php echo BASE_URL; ?>users/list_users.php" class="text-decoration-none">Users</a></li>
                <li class="breadcrumb-item active" aria-current="page">Add User</li>
            </ol>
        </nav>
    </div>
    <div>
        <a href="<?php echo BASE_URL; ?>users/list_users.php" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i>Back to Users
        </a>
    </div>
</div>

<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card border shadow-sm">
            <div class="card-header bg-white py-3">
                <h5 class="card-title fw-bold mb-0 text-dark">
                    <i class="bi bi-person-plus me-2 text-muted"></i>New User Registration Form
                </h5>
            </div>
            <div class="card-body p-4">
                <!-- Errors Notification -->
                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger alert-dismissible fade show mb-4" role="alert">
                        <div class="fw-bold mb-1"><i class="bi bi-exclamation-octagon-fill me-2"></i>Please fix the following:</div>
                        <ul class="mb-0 ps-3 small">
                            <?php foreach ($errors as $error): ?>
                                <li><?php echo sanitize($error); ?></li>
                            <?php endforeach; ?>
                        </ul>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endif; ?>

                <form action="<?php echo BASE_URL; ?>users/add_user.php" method="POST" class="needs-validation" novalidate>
                    <div class="row mb-3">
                        <div class="col-md-6 mb-3 mb-md-0">
                            <label for="full_name" class="form-label fw-semibold text-secondary small">Full Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="full_name" name="full_name" value="<?php echo sanitize($full_name); ?>" placeholder="e.g. Eleanor Vance" required>
                        </div>
                        <div class="col-md-6">
                            <label for="email" class="form-label fw-semibold text-secondary small">Email Address <span class="text-danger">*</span></label>
                            <input type="email" class="form-control" id="email" name="email" value="<?php echo sanitize($email); ?>" placeholder="e.g. eleanor@library.com" required>
                        </div>
                    </div>

                    <div class="row mb-3">
                        <div class="col-md-6 mb-3 mb-md-0">
                            <label for="phone" class="form-label fw-semibold text-secondary small">Phone Number</label>
                            <input type="text" class="form-control" id="phone" name="phone" value="<?php echo sanitize($phone); ?>" placeholder="e.g. +1 555-0199">
                        </div>
                        <div class="col-md-6">
                            <label for="role_id" class="form-label fw-semibold text-secondary small">Assigned Role <span class="text-danger">*</span></label>
                            <select class="form-select" id="role_id" name="role_id" required>
                                <option value="">Select Role...</option>
                                <?php foreach ($all_roles as $r): ?>
                                    <option value="<?php echo (int)$r['id']; ?>" <?php echo ($role_id === (int)$r['id']) ? 'selected' : ''; ?>>
                                        <?php echo ucfirst(sanitize($r['role_name'])); ?>
                                        <?php if (!empty($r['description'])): ?>
                                            — <?php echo sanitize($r['description']); ?>
                                        <?php endif; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="status" class="form-label fw-semibold text-secondary small">Account Status <span class="text-danger">*</span></label>
                        <select class="form-select" id="status" name="status" required>
                            <option value="active" <?php echo ($status === 'active') ? 'selected' : ''; ?>>Active (Normal login permitted)</option>
                            <option value="inactive" <?php echo ($status === 'inactive') ? 'selected' : ''; ?>>Inactive (Account disabled)</option>
                            <option value="blocked" <?php echo ($status === 'blocked') ? 'selected' : ''; ?>>Blocked (Suspended)</option>
                        </select>
                    </div>

                    <div class="row mb-4">
                        <div class="col-md-6 mb-3 mb-md-0">
                            <label for="password" class="form-label fw-semibold text-secondary small">Password <span class="text-danger">*</span></label>
                            <input type="password" class="form-control" id="password" name="password" placeholder="Minimum 6 characters" required>
                        </div>
                        <div class="col-md-6">
                            <label for="confirm_password" class="form-label fw-semibold text-secondary small">Confirm Password <span class="text-danger">*</span></label>
                            <input type="password" class="form-control" id="confirm_password" name="confirm_password" placeholder="Re-type password" required>
                        </div>
                    </div>

                    <div class="d-flex justify-content-end gap-2 pt-3 border-top">
                        <a href="<?php echo BASE_URL; ?>users/list_users.php" class="btn btn-outline-secondary">
                            Cancel
                        </a>
                        <button type="submit" class="btn btn-primary px-4">
                            <i class="bi bi-check2-circle me-1"></i>Create User Account
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
