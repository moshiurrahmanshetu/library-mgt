<?php
/**
 * User Login Page
 * Library Management System - Phase 1
 */

require_once dirname(__DIR__) . '/includes/auth_check.php';

// If already logged in, redirect to dashboard
if (is_logged_in()) {
    header("Location: " . BASE_URL . "dashboard/index.php");
    exit;
}

// Check for logout query param
if (isset($_GET['logout']) && $_GET['logout'] == '1') {
    set_flash('info', 'You have been signed out successfully.');
}

$page_title = "Sign In";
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
        <div class="auth-card">
            <!-- Brand Icon & Header -->
            <div class="auth-brand-icon">
                <i class="bi bi-book-half"></i>
            </div>
            <h1 class="auth-title">Welcome Back</h1>
            <p class="auth-subtitle">Sign in to your Library Management account</p>

            <!-- Flash Messages -->
            <?php echo display_flash_messages(); ?>

            <!-- Login Form -->
            <form action="<?php echo BASE_URL; ?>auth/process_login.php" method="POST" class="needs-validation" novalidate>
                <div class="mb-3">
                    <label for="email" class="form-label fw-semibold text-secondary small">Email Address</label>
                    <div class="input-group">
                        <span class="input-group-text bg-light text-muted border-end-0">
                            <i class="bi bi-envelope"></i>
                        </span>
                        <input type="email" class="form-control border-start-0 ps-0" id="email" name="email" placeholder="name@example.com" required autofocus value="<?php echo isset($_SESSION['old_email']) ? sanitize($_SESSION['old_email']) : ''; unset($_SESSION['old_email']); ?>">
                        <div class="invalid-feedback">Please provide a valid email address.</div>
                    </div>
                </div>

                <div class="mb-4">
                    <div class="d-flex justify-content-between align-items-center">
                        <label for="password" class="form-label fw-semibold text-secondary small mb-1">Password</label>
                    </div>
                    <div class="input-group">
                        <span class="input-group-text bg-light text-muted border-end-0">
                            <i class="bi bi-lock"></i>
                        </span>
                        <input type="password" class="form-control border-start-0 ps-0" id="password" name="password" placeholder="Enter your password" required>
                        <button class="btn btn-outline-secondary border-start-0" type="button" id="togglePassword" tabindex="-1">
                            <i class="bi bi-eye" id="togglePasswordIcon"></i>
                        </button>
                        <div class="invalid-feedback">Password is required.</div>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary w-100 py-2 mb-3 shadow-sm">
                    <i class="bi bi-box-arrow-in-right me-2"></i>Sign In
                </button>

                <div class="text-center mt-3 pt-3 border-top">
                    <span class="text-muted small">Don't have an account?</span>
                    <a href="<?php echo BASE_URL; ?>auth/register.php" class="text-decoration-none fw-semibold small ms-1" style="color: var(--primary-color);">Create Account</a>
                </div>

                <!-- Testing Demo Credentials Hint -->
                <div class="mt-4 p-3 bg-light rounded border small text-muted">
                    <div class="fw-semibold text-dark mb-1"><i class="bi bi-info-circle me-1"></i> Default Admin Credentials:</div>
                    <div>Email: <code class="text-dark">admin@library.com</code></div>
                    <div>Password: <code class="text-dark">Admin@12345</code></div>
                </div>
            </form>
        </div>
    </div>

    <!-- Bootstrap 5 JS Bundle CDN -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="<?php echo BASE_URL; ?>assets/js/script.js"></script>
    <script>
        // Password toggle for login
        const toggleBtn = document.getElementById('togglePassword');
        const passwordInput = document.getElementById('password');
        const toggleIcon = document.getElementById('togglePasswordIcon');
        if (toggleBtn && passwordInput && toggleIcon) {
            toggleBtn.addEventListener('click', function() {
                const isPassword = passwordInput.getAttribute('type') === 'password';
                passwordInput.setAttribute('type', isPassword ? 'text' : 'password');
                toggleIcon.classList.toggle('bi-eye', !isPassword);
                toggleIcon.classList.toggle('bi-eye-slash', isPassword);
            });
        }
    </script>
</body>
</html>
