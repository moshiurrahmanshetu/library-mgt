<?php
/**
 * Change User Password
 * Library Management System - Phase 1
 */

require_once dirname(__DIR__) . '/includes/auth_check.php';

// Enforce authentication
require_login();

$user_id = $_SESSION['user_id'];
$errors = [];

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $current_password = isset($_POST['current_password']) ? $_POST['current_password'] : '';
    $new_password     = isset($_POST['new_password']) ? $_POST['new_password'] : '';
    $confirm_password = isset($_POST['confirm_password']) ? $_POST['confirm_password'] : '';

    // Basic validation
    if (empty($current_password)) {
        $errors[] = 'Please enter your current password.';
    }

    if (empty($new_password)) {
        $errors[] = 'Please enter a new password.';
    } elseif (strlen($new_password) < 6) {
        $errors[] = 'New password must be at least 6 characters long.';
    }

    if ($new_password !== $confirm_password) {
        $errors[] = 'New password and confirmation password do not match.';
    }

    if ($current_password === $new_password && !empty($new_password)) {
        $errors[] = 'New password cannot be the same as your current password.';
    }

    if (empty($errors)) {
        try {
            $db = getDBConnection();
            
            // Retrieve current password hash
            $stmt = $db->prepare("SELECT password FROM users WHERE id = :id LIMIT 1");
            $stmt->execute([':id' => $user_id]);
            $user = $stmt->fetch();

            if (!$user || !password_verify($current_password, $user['password'])) {
                $errors[] = 'The current password you entered is incorrect.';
            } else {
                // Hash the new password
                $new_hash = password_hash($new_password, PASSWORD_BCRYPT);
                
                $update_stmt = $db->prepare("UPDATE users SET password = :password WHERE id = :id");
                $update_stmt->execute([
                    ':password' => $new_hash,
                    ':id'       => $user_id
                ]);

                set_flash('success', 'Your password has been changed successfully.');
                header("Location: " . BASE_URL . "profile/view_profile.php");
                exit;
            }
        } catch (PDOException $e) {
            $errors[] = 'A database error occurred while changing password. Please try again.';
        }
    }
}

$page_title = "Change Password";
require_once dirname(__DIR__) . '/includes/header.php';
?>

<!-- Page Header -->
<div class="page-header">
    <div>
        <h1 class="page-title">Change Password</h1>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb text-muted">
                <li class="breadcrumb-item"><a href="<?php echo BASE_URL; ?>dashboard/index.php" class="text-decoration-none">Dashboard</a></li>
                <li class="breadcrumb-item"><a href="<?php echo BASE_URL; ?>profile/view_profile.php" class="text-decoration-none">Profile</a></li>
                <li class="breadcrumb-item active" aria-current="page">Change Password</li>
            </ol>
        </nav>
    </div>
    <div>
        <a href="<?php echo BASE_URL; ?>profile/view_profile.php" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i>Back to Profile
        </a>
    </div>
</div>

<div class="row justify-content-center">
    <div class="col-lg-6">
        <div class="card border shadow-sm">
            <div class="card-header bg-white py-3">
                <h5 class="card-title fw-bold mb-0 text-dark">
                    <i class="bi bi-shield-lock me-2 text-muted"></i>Update Security Credentials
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

                <form action="<?php echo BASE_URL; ?>profile/change_password.php" method="POST" class="needs-validation" novalidate>
                    <!-- Current Password -->
                    <div class="mb-3">
                        <label for="current_password" class="form-label fw-semibold text-secondary small">Current Password <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text bg-light text-muted border-end-0">
                                <i class="bi bi-key"></i>
                            </span>
                            <input type="password" class="form-control border-start-0 ps-0" id="current_password" name="current_password" required placeholder="Enter current password">
                            <button class="btn btn-outline-secondary border-start-0 toggle-pass" type="button" data-target="current_password" tabindex="-1">
                                <i class="bi bi-eye"></i>
                            </button>
                            <div class="invalid-feedback">Current password is required.</div>
                        </div>
                    </div>

                    <!-- New Password -->
                    <div class="mb-3">
                        <label for="new_password" class="form-label fw-semibold text-secondary small">New Password <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text bg-light text-muted border-end-0">
                                <i class="bi bi-lock"></i>
                            </span>
                            <input type="password" class="form-control border-start-0 ps-0" id="new_password" name="new_password" required minlength="6" placeholder="At least 6 characters">
                            <button class="btn btn-outline-secondary border-start-0 toggle-pass" type="button" data-target="new_password" tabindex="-1">
                                <i class="bi bi-eye"></i>
                            </button>
                            <div class="invalid-feedback">New password must be at least 6 characters.</div>
                        </div>
                    </div>

                    <!-- Confirm New Password -->
                    <div class="mb-4">
                        <label for="confirm_password" class="form-label fw-semibold text-secondary small">Confirm New Password <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text bg-light text-muted border-end-0">
                                <i class="bi bi-shield-check"></i>
                            </span>
                            <input type="password" class="form-control border-start-0 ps-0" id="confirm_password" name="confirm_password" required minlength="6" placeholder="Repeat new password">
                            <button class="btn btn-outline-secondary border-start-0 toggle-pass" type="button" data-target="confirm_password" tabindex="-1">
                                <i class="bi bi-eye"></i>
                            </button>
                            <div class="invalid-feedback">Passwords must match.</div>
                        </div>
                    </div>

                    <div class="d-flex justify-content-end gap-2 pt-3 border-top">
                        <a href="<?php echo BASE_URL; ?>profile/view_profile.php" class="btn btn-outline-secondary">
                            Cancel
                        </a>
                        <button type="submit" class="btn btn-primary px-4">
                            <i class="bi bi-check2-circle me-1"></i>Update Password
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
    // Password reveal toggles
    document.querySelectorAll('.toggle-pass').forEach(btn => {
        btn.addEventListener('click', function () {
            const targetId = this.getAttribute('data-target');
            const targetInput = document.getElementById(targetId);
            const icon = this.querySelector('i');
            if (targetInput) {
                const isPass = targetInput.type === 'password';
                targetInput.type = isPass ? 'text' : 'password';
                icon.classList.toggle('bi-eye', !isPass);
                icon.classList.toggle('bi-eye-slash', isPass);
            }
        });
    });
</script>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
