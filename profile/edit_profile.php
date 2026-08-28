<?php
/**
 * Edit User Profile
 * Library Management System - Phase 1
 */

require_once dirname(__DIR__) . '/includes/auth_check.php';

// Enforce authentication
require_login();

$user_id = $_SESSION['user_id'];
$errors = [];

$db = getDBConnection();

// Fetch current user data from database
try {
    $stmt = $db->prepare("SELECT id, full_name, email, phone FROM users WHERE id = :id LIMIT 1");
    $stmt->execute([':id' => $user_id]);
    $user = $stmt->fetch();

    if (!$user) {
        set_flash('error', 'User not found.');
        header("Location: " . BASE_URL . "auth/logout.php");
        exit;
    }
} catch (PDOException $e) {
    set_flash('error', 'Database error retrieving profile details.');
    header("Location: " . BASE_URL . "profile/view_profile.php");
    exit;
}

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = isset($_POST['full_name']) ? trim($_POST['full_name']) : '';
    $email     = isset($_POST['email']) ? trim($_POST['email']) : '';
    $phone     = isset($_POST['phone']) ? trim($_POST['phone']) : '';

    // Server-side validation
    if (empty($full_name)) {
        $errors[] = 'Full name is required.';
    } elseif (strlen($full_name) < 2 || strlen($full_name) > 100) {
        $errors[] = 'Full name must be between 2 and 100 characters.';
    }

    if (empty($email)) {
        $errors[] = 'Email address is required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }

    if (!empty($phone) && strlen($phone) > 30) {
        $errors[] = 'Phone number must not exceed 30 characters.';
    }

    // Check duplicate email (excluding current user)
    if (empty($errors)) {
        try {
            $email_check = $db->prepare("SELECT id FROM users WHERE email = :email AND id != :id LIMIT 1");
            $email_check->execute([':email' => $email, ':id' => $user_id]);
            if ($email_check->fetch()) {
                $errors[] = 'That email address is already in use by another account.';
            } else {
                // Update user details
                $update_stmt = $db->prepare("
                    UPDATE users 
                    SET full_name = :full_name, email = :email, phone = :phone 
                    WHERE id = :id
                ");

                $update_stmt->execute([
                    ':full_name' => $full_name,
                    ':email'     => $email,
                    ':phone'     => !empty($phone) ? $phone : null,
                    ':id'        => $user_id
                ]);

                // Update session details
                $_SESSION['full_name'] = $full_name;
                $_SESSION['email']     = $email;
                $_SESSION['phone']     = !empty($phone) ? $phone : null;

                set_flash('success', 'Your profile details have been successfully updated.');
                header("Location: " . BASE_URL . "profile/view_profile.php");
                exit;
            }
        } catch (PDOException $e) {
            $errors[] = 'Database error occurred while updating profile. Please try again.';
        }
    }

    // Keep form inputs on error
    $user['full_name'] = $full_name;
    $user['email']     = $email;
    $user['phone']     = $phone;
}

$page_title = "Edit Profile";
require_once dirname(__DIR__) . '/includes/header.php';
?>

<!-- Page Header -->
<div class="page-header">
    <div>
        <h1 class="page-title">Edit Profile</h1>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb text-muted">
                <li class="breadcrumb-item"><a href="<?php echo BASE_URL; ?>dashboard/index.php" class="text-decoration-none">Dashboard</a></li>
                <li class="breadcrumb-item"><a href="<?php echo BASE_URL; ?>profile/view_profile.php" class="text-decoration-none">Profile</a></li>
                <li class="breadcrumb-item active" aria-current="page">Edit Profile</li>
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
    <div class="col-lg-8">
        <div class="card border shadow-sm">
            <div class="card-header bg-white py-3">
                <h5 class="card-title fw-bold mb-0 text-dark">
                    <i class="bi bi-pencil-square me-2 text-muted"></i>Update Personal Details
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

                <form action="<?php echo BASE_URL; ?>profile/edit_profile.php" method="POST" class="needs-validation" novalidate>
                    <div class="mb-3">
                        <label for="full_name" class="form-label fw-semibold text-secondary small">Full Name <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text bg-light text-muted border-end-0">
                                <i class="bi bi-person"></i>
                            </span>
                            <input type="text" class="form-control border-start-0 ps-0" id="full_name" name="full_name" value="<?php echo sanitize($user['full_name']); ?>" required minlength="2" maxlength="100">
                            <div class="invalid-feedback">Full name is required (2 - 100 characters).</div>
                        </div>
                    </div>

                    <div class="row mb-3">
                        <div class="col-md-6 mb-3 mb-md-0">
                            <label for="email" class="form-label fw-semibold text-secondary small">Email Address <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text bg-light text-muted border-end-0">
                                    <i class="bi bi-envelope"></i>
                                </span>
                                <input type="email" class="form-control border-start-0 ps-0" id="email" name="email" value="<?php echo sanitize($user['email']); ?>" required>
                                <div class="invalid-feedback">A valid email address is required.</div>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <label for="phone" class="form-label fw-semibold text-secondary small">Phone Number</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light text-muted border-end-0">
                                    <i class="bi bi-telephone"></i>
                                </span>
                                <input type="tel" class="form-control border-start-0 ps-0" id="phone" name="phone" value="<?php echo sanitize($user['phone']); ?>" maxlength="30" placeholder="+1 234 567 890">
                            </div>
                        </div>
                    </div>

                    <div class="d-flex justify-content-end gap-2 mt-4 pt-3 border-top">
                        <a href="<?php echo BASE_URL; ?>profile/view_profile.php" class="btn btn-outline-secondary">
                            Cancel
                        </a>
                        <button type="submit" class="btn btn-primary px-4">
                            <i class="bi bi-check2-circle me-1"></i>Save Changes
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
