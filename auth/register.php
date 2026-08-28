<?php
/**
 * User Registration Page & Handler
 * Library Management System - Phase 1
 */

require_once dirname(__DIR__) . '/includes/auth_check.php';

// If already logged in, redirect to dashboard
if (is_logged_in()) {
    header("Location: " . BASE_URL . "dashboard/index.php");
    exit;
}

$errors = [];
$form_data = [
    'full_name' => '',
    'email'     => '',
    'phone'     => ''
];

// Handle Registration Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name        = isset($_POST['full_name']) ? trim($_POST['full_name']) : '';
    $email            = isset($_POST['email']) ? trim($_POST['email']) : '';
    $phone            = isset($_POST['phone']) ? trim($_POST['phone']) : '';
    $password         = isset($_POST['password']) ? $_POST['password'] : '';
    $confirm_password = isset($_POST['confirm_password']) ? $_POST['confirm_password'] : '';

    $form_data['full_name'] = $full_name;
    $form_data['email']     = $email;
    $form_data['phone']     = $phone;

    // Server-side validation
    if (empty($full_name)) {
        $errors[] = 'Full name is required.';
    } elseif (strlen($full_name) < 2 || strlen($full_name) > 100) {
        $errors[] = 'Full name must be between 2 and 100 characters.';
    }

    if (empty($email)) {
        $errors[] = 'Email address is required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please provide a valid email address.';
    }

    if (!empty($phone) && strlen($phone) > 30) {
        $errors[] = 'Phone number must not exceed 30 characters.';
    }

    if (empty($password)) {
        $errors[] = 'Password is required.';
    } elseif (strlen($password) < 6) {
        $errors[] = 'Password must be at least 6 characters long.';
    }

    if ($password !== $confirm_password) {
        $errors[] = 'Password and Confirm Password do not match.';
    }

    // Check for duplicate email if no other errors yet
    if (empty($errors)) {
        try {
            $db = getDBConnection();

            $check_stmt = $db->prepare("SELECT id FROM users WHERE email = :email LIMIT 1");
            $check_stmt->execute([':email' => $email]);
            if ($check_stmt->fetch()) {
                $errors[] = 'This email address is already registered. Please sign in or use a different email.';
            } else {
                // Fetch the 'member' role ID
                $role_stmt = $db->prepare("SELECT id FROM roles WHERE role_name = 'member' LIMIT 1");
                $role_stmt->execute();
                $member_role = $role_stmt->fetch();
                $role_id = $member_role ? (int)$member_role['id'] : 3;

                // Hash the password securely
                $hashed_password = password_hash($password, PASSWORD_BCRYPT);
                $default_avatar = 'assets/images/default-avatar.svg';

                // Insert the new user
                $insert_stmt = $db->prepare("
                    INSERT INTO users (full_name, email, phone, password, role_id, avatar, status)
                    VALUES (:full_name, :email, :phone, :password, :role_id, :avatar, 'active')
                ");

                $insert_stmt->execute([
                    ':full_name' => $full_name,
                    ':email'     => $email,
                    ':phone'     => !empty($phone) ? $phone : null,
                    ':password'  => $hashed_password,
                    ':role_id'   => $role_id,
                    ':avatar'    => $default_avatar
                ]);

                set_flash('success', 'Account registered successfully! You can now log in.');
                header("Location: " . BASE_URL . "auth/login.php");
                exit;
            }
        } catch (PDOException $e) {
            $errors[] = 'A database error occurred during registration. Please try again.';
        }
    }
}

$page_title = "Create Account";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?> - Library Management System</title>
    <!-- Bootstrap 5 CSS CDN -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <!-- Bootstrap Icons CDN -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <!-- Custom Stylesheet -->
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/style.css">
</head>
<body class="bg-light">
    <div class="auth-wrapper">
        <div class="auth-card" style="max-width: 520px;">
            <!-- Brand Icon & Header -->
            <div class="auth-brand-icon">
                <i class="bi bi-person-plus"></i>
            </div>
            <h1 class="auth-title">Create Account</h1>
            <p class="auth-subtitle">Register as a member of the Library System</p>

            <!-- Error Alerts -->
            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger alert-dismissible fade show mb-4" role="alert">
                    <div class="fw-bold mb-1"><i class="bi bi-exclamation-octagon-fill me-2"></i>Please resolve the following:</div>
                    <ul class="mb-0 ps-3 small">
                        <?php foreach ($errors as $error): ?>
                            <li><?php echo sanitize($error); ?></li>
                        <?php endforeach; ?>
                    </ul>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <!-- Registration Form -->
            <form action="<?php echo BASE_URL; ?>auth/register.php" method="POST" class="needs-validation" novalidate>
                <div class="mb-3">
                    <label for="full_name" class="form-label fw-semibold text-secondary small">Full Name <span class="text-danger">*</span></label>
                    <div class="input-group">
                        <span class="input-group-text bg-light text-muted border-end-0">
                            <i class="bi bi-person"></i>
                        </span>
                        <input type="text" class="form-control border-start-0 ps-0" id="full_name" name="full_name" placeholder="e.g. Jane Doe" required minlength="2" maxlength="100" value="<?php echo sanitize($form_data['full_name']); ?>">
                        <div class="invalid-feedback">Full name is required (min 2 characters).</div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="email" class="form-label fw-semibold text-secondary small">Email Address <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text bg-light text-muted border-end-0">
                                <i class="bi bi-envelope"></i>
                            </span>
                            <input type="email" class="form-control border-start-0 ps-0" id="email" name="email" placeholder="name@example.com" required value="<?php echo sanitize($form_data['email']); ?>">
                            <div class="invalid-feedback">Valid email is required.</div>
                        </div>
                    </div>

                    <div class="col-md-6 mb-3">
                        <label for="phone" class="form-label fw-semibold text-secondary small">Phone Number</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light text-muted border-end-0">
                                <i class="bi bi-telephone"></i>
                            </span>
                            <input type="tel" class="form-control border-start-0 ps-0" id="phone" name="phone" placeholder="+1 234 567 890" maxlength="30" value="<?php echo sanitize($form_data['phone']); ?>">
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="password" class="form-label fw-semibold text-secondary small">Password <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text bg-light text-muted border-end-0">
                                <i class="bi bi-lock"></i>
                            </span>
                            <input type="password" class="form-control border-start-0 ps-0" id="password" name="password" placeholder="Min. 6 chars" required minlength="6">
                            <div class="invalid-feedback">Password must be at least 6 characters.</div>
                        </div>
                    </div>

                    <div class="col-md-6 mb-4">
                        <label for="confirm_password" class="form-label fw-semibold text-secondary small">Confirm Password <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text bg-light text-muted border-end-0">
                                <i class="bi bi-shield-check"></i>
                            </span>
                            <input type="password" class="form-control border-start-0 ps-0" id="confirm_password" name="confirm_password" placeholder="Repeat password" required minlength="6">
                            <div class="invalid-feedback">Passwords must match.</div>
                        </div>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary w-100 py-2 mb-3 shadow-sm">
                    <i class="bi bi-person-check me-2"></i>Register Account
                </button>

                <div class="text-center mt-3 pt-3 border-top">
                    <span class="text-muted small">Already have an account?</span>
                    <a href="<?php echo BASE_URL; ?>auth/login.php" class="text-decoration-none fw-semibold small ms-1" style="color: var(--primary-color);">Sign In</a>
                </div>
            </form>
        </div>
    </div>

    <!-- Bootstrap 5 JS Bundle CDN -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="<?php echo BASE_URL; ?>assets/js/script.js"></script>
</body>
</html>
