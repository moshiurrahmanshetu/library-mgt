<?php
/**
 * User Administration - Edit Existing User
 * Library Management System - Phase 7
 */

require_once dirname(__DIR__) . '/includes/auth_check.php';

// Strict Admin-Only Access Control
require_role(['admin']);

$db = getDBConnection();
$user_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($user_id <= 0) {
    set_flash('error', 'Invalid user identifier specified.');
    header("Location: " . BASE_URL . "users/list_users.php");
    exit;
}

// Fetch user data
try {
    $stmt = $db->prepare("SELECT id, role_id, full_name, email, phone, status, avatar FROM users WHERE id = :id LIMIT 1");
    $stmt->execute([':id' => $user_id]);
    $user = $stmt->fetch();

    if (!$user) {
        set_flash('error', 'User account not found.');
        header("Location: " . BASE_URL . "users/list_users.php");
        exit;
    }
} catch (PDOException $e) {
    set_flash('error', 'Database error retrieving user: ' . $e->getMessage());
    header("Location: " . BASE_URL . "users/list_users.php");
    exit;
}

// Fetch all system roles dynamically
try {
    $roles_stmt = $db->query("SELECT id, role_name, description FROM roles ORDER BY id ASC");
    $all_roles = $roles_stmt->fetchAll();
} catch (PDOException $e) {
    $all_roles = [];
}

// Check if this user is an admin and if they are the only remaining admin
$admin_role_id = 1;
foreach ($all_roles as $r_check) {
    if (strtolower($r_check['role_name']) === 'admin') {
        $admin_role_id = (int)$r_check['id'];
        break;
    }
}

$is_current_user_admin = ((int)$user['role_id'] === $admin_role_id);
$is_sole_admin = false;

if ($is_current_user_admin) {
    $admin_count_stmt = $db->prepare("SELECT COUNT(*) AS total FROM users WHERE role_id = :role_id");
    $admin_count_stmt->execute([':role_id' => $admin_role_id]);
    $total_admins = (int)$admin_count_stmt->fetch()['total'];
    $is_sole_admin = ($total_admins <= 1);
}

$errors = [];
$full_name = $user['full_name'];
$email     = $user['email'];
$phone     = $user['phone'] ?? '';
$role_id   = (int)$user['role_id'];
$status    = $user['status'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name        = isset($_POST['full_name']) ? trim($_POST['full_name']) : '';
    $email            = isset($_POST['email']) ? trim($_POST['email']) : '';
    $phone            = isset($_POST['phone']) ? trim($_POST['phone']) : '';
    $new_role_id      = isset($_POST['role_id']) ? (int)$_POST['role_id'] : $role_id;
    $new_status       = isset($_POST['status']) ? trim($_POST['status']) : $status;
    $new_password     = isset($_POST['new_password']) ? $_POST['new_password'] : '';
    $confirm_password = isset($_POST['confirm_password']) ? $_POST['confirm_password'] : '';

    // Validation
    if (empty($full_name)) {
        $errors[] = 'Full name is required.';
    }

    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'A valid email address is required.';
    }

    if ($new_role_id <= 0) {
        $errors[] = 'Please select a valid system role.';
    }

    if (!in_array($new_status, ['active', 'inactive', 'blocked'], true)) {
        $errors[] = 'Please select a valid account status.';
    }

    // Safety Rule: If user is the sole remaining admin, prevent demotion or deactivation
    if ($is_sole_admin) {
        if ($new_role_id !== $admin_role_id) {
            $errors[] = 'This user is the sole remaining administrator account. You cannot change their role.';
            $new_role_id = $admin_role_id;
        }
        if ($new_status !== 'active') {
            $errors[] = 'This user is the sole remaining administrator account. Their account status must remain active.';
            $new_status = 'active';
        }
    }

    // Optional password reset validation
    $update_password = false;
    if (!empty($new_password)) {
        if (strlen($new_password) < 6) {
            $errors[] = 'New password must be at least 6 characters in length.';
        } elseif ($new_password !== $confirm_password) {
            $errors[] = 'Password confirmation does not match.';
        } else {
            $update_password = true;
        }
    }

    // Email duplicate check
    if (empty($errors)) {
        try {
            $dup_stmt = $db->prepare("SELECT id FROM users WHERE email = :email AND id != :id LIMIT 1");
            $dup_stmt->execute([':email' => $email, ':id' => $user_id]);
            if ($dup_stmt->fetch()) {
                $errors[] = 'The specified email address is already in use by another account.';
            }
        } catch (PDOException $e) {
            $errors[] = 'Database error verifying email uniqueness: ' . $e->getMessage();
        }
    }

    // Perform Update
    if (empty($errors)) {
        try {
            if ($update_password) {
                $password_hash = password_hash($new_password, PASSWORD_BCRYPT);
                $upd_stmt = $db->prepare("
                    UPDATE users
                    SET full_name = :full_name, email = :email, phone = :phone, 
                        role_id = :role_id, status = :status, password = :password
                    WHERE id = :id
                ");
                $upd_stmt->execute([
                    ':full_name' => $full_name,
                    ':email'     => $email,
                    ':phone'     => $phone,
                    ':role_id'   => $new_role_id,
                    ':status'    => $new_status,
                    ':password'  => $password_hash,
                    ':id'        => $user_id
                ]);
            } else {
                $upd_stmt = $db->prepare("
                    UPDATE users
                    SET full_name = :full_name, email = :email, phone = :phone, 
                        role_id = :role_id, status = :status
                    WHERE id = :id
                ");
                $upd_stmt->execute([
                    ':full_name' => $full_name,
                    ':email'     => $email,
                    ':phone'     => $phone,
                    ':role_id'   => $new_role_id,
                    ':status'    => $new_status,
                    ':id'        => $user_id
                ]);
            }

            // If the admin is editing their own account, update session name/email
            if ($user_id === (int)$_SESSION['user_id']) {
                $_SESSION['full_name'] = $full_name;
                $_SESSION['email']     = $email;
                $_SESSION['phone']     = $phone;
            }

            set_flash('success', "User account '" . sanitize($full_name) . "' updated successfully.");
            header("Location: " . BASE_URL . "users/list_users.php");
            exit;

        } catch (PDOException $e) {
            $errors[] = 'Database error updating user: ' . $e->getMessage();
        }
    }
}

$page_title = "Edit User";
require_once dirname(__DIR__) . '/includes/header.php';
?>

<!-- Page Header -->
<div class="page-header">
    <div>
        <h1 class="page-title">Edit User Account</h1>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb text-muted">
                <li class="breadcrumb-item"><a href="<?php echo BASE_URL; ?>dashboard/index.php" class="text-decoration-none">Dashboard</a></li>
                <li class="breadcrumb-item"><a href="<?php echo BASE_URL; ?>users/list_users.php" class="text-decoration-none">Users</a></li>
                <li class="breadcrumb-item active" aria-current="page">Edit User</li>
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
        <!-- Sole Admin Warning Notice -->
        <?php if ($is_sole_admin): ?>
            <div class="alert alert-warning border shadow-sm mb-4">
                <div class="d-flex align-items-center gap-2">
                    <i class="bi bi-shield-exclamation fs-4"></i>
                    <div>
                        <strong>Sole Administrator Account:</strong> This user is currently the only active administrator in the system. Role demotion and deactivation are locked to prevent administrative lockout.
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <div class="card border shadow-sm">
            <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
                <h5 class="card-title fw-bold mb-0 text-dark">
                    <i class="bi bi-pencil-square me-2 text-muted"></i>Modify Account: <?php echo sanitize($user['full_name']); ?>
                </h5>
                <span class="badge bg-light text-dark border">User #<?php echo (int)$user['id']; ?></span>
            </div>
            <div class="card-body p-4">
                <!-- Errors Notification -->
                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger alert-dismissible fade show mb-4" role="alert">
                        <div class="fw-bold mb-1"><i class="bi bi-exclamation-octagon-fill me-2"></i>Please correct the following:</div>
                        <ul class="mb-0 ps-3 small">
                            <?php foreach ($errors as $error): ?>
                                <li><?php echo sanitize($error); ?></li>
                            <?php endforeach; ?>
                        </ul>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endif; ?>

                <form action="<?php echo BASE_URL; ?>users/edit_user.php?id=<?php echo $user_id; ?>" method="POST" class="needs-validation" novalidate>
                    <div class="row mb-3">
                        <div class="col-md-6 mb-3 mb-md-0">
                            <label for="full_name" class="form-label fw-semibold text-secondary small">Full Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="full_name" name="full_name" value="<?php echo sanitize($full_name); ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label for="email" class="form-label fw-semibold text-secondary small">Email Address <span class="text-danger">*</span></label>
                            <input type="email" class="form-control" id="email" name="email" value="<?php echo sanitize($email); ?>" required>
                        </div>
                    </div>

                    <div class="row mb-3">
                        <div class="col-md-6 mb-3 mb-md-0">
                            <label for="phone" class="form-label fw-semibold text-secondary small">Phone Number</label>
                            <input type="text" class="form-control" id="phone" name="phone" value="<?php echo sanitize($phone); ?>">
                        </div>
                        <div class="col-md-6">
                            <label for="role_id" class="form-label fw-semibold text-secondary small">Assigned Role <span class="text-danger">*</span></label>
                            <select class="form-select" id="role_id" name="role_id" <?php echo $is_sole_admin ? 'disabled' : ''; ?> required>
                                <?php foreach ($all_roles as $r): ?>
                                    <option value="<?php echo (int)$r['id']; ?>" <?php echo ($role_id === (int)$r['id']) ? 'selected' : ''; ?>>
                                        <?php echo ucfirst(sanitize($r['role_name'])); ?>
                                        <?php if (!empty($r['description'])): ?>
                                            — <?php echo sanitize($r['description']); ?>
                                        <?php endif; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <?php if ($is_sole_admin): ?>
                                <input type="hidden" name="role_id" value="<?php echo $admin_role_id; ?>">
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label for="status" class="form-label fw-semibold text-secondary small">Account Status <span class="text-danger">*</span></label>
                        <select class="form-select" id="status" name="status" <?php echo $is_sole_admin ? 'disabled' : ''; ?> required>
                            <option value="active" <?php echo ($status === 'active') ? 'selected' : ''; ?>>Active (Normal login allowed)</option>
                            <option value="inactive" <?php echo ($status === 'inactive') ? 'selected' : ''; ?>>Inactive (Account disabled)</option>
                            <option value="blocked" <?php echo ($status === 'blocked') ? 'selected' : ''; ?>>Blocked (Suspended)</option>
                        </select>
                        <?php if ($is_sole_admin): ?>
                            <input type="hidden" name="status" value="active">
                        <?php endif; ?>
                    </div>

                    <!-- Password Reset Section (Optional) -->
                    <div class="card bg-light border p-3 mb-4">
                        <h6 class="fw-bold text-dark mb-2">
                            <i class="bi bi-key me-1 text-muted"></i>Reset Password <span class="fw-normal text-muted small">(Leave blank to keep existing password)</span>
                        </h6>
                        <div class="row g-2">
                            <div class="col-md-6">
                                <label for="new_password" class="form-label small text-secondary">New Password</label>
                                <input type="password" class="form-control form-control-sm" id="new_password" name="new_password" placeholder="Min 6 characters">
                            </div>
                            <div class="col-md-6">
                                <label for="confirm_password" class="form-label small text-secondary">Confirm New Password</label>
                                <input type="password" class="form-control form-control-sm" id="confirm_password" name="confirm_password" placeholder="Confirm new password">
                            </div>
                        </div>
                    </div>

                    <div class="d-flex justify-content-end gap-2 pt-3 border-top">
                        <a href="<?php echo BASE_URL; ?>users/list_users.php" class="btn btn-outline-secondary">
                            Cancel
                        </a>
                        <button type="submit" class="btn btn-primary px-4">
                            <i class="bi bi-save me-1"></i>Save Changes
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
