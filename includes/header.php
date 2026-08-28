<?php
/**
 * Shared App Header & Top Navigation Bar
 * Library Management System - Phase 1
 */

require_once dirname(__DIR__) . '/includes/auth_check.php';

// Page title fallback
if (!isset($page_title)) {
    $page_title = 'Library Management System';
} else {
    $page_title = htmlspecialchars($page_title) . ' - Library Management System';
}

$current_user_name = isset($_SESSION['full_name']) ? $_SESSION['full_name'] : 'User';
$current_user_role = isset($_SESSION['role']) ? $_SESSION['role'] : 'member';
$current_user_avatar = get_avatar_url(isset($_SESSION['avatar']) ? $_SESSION['avatar'] : null);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?></title>

    <!-- Bootstrap 5 CSS CDN -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    
    <!-- Bootstrap Icons CDN -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    
    <!-- Custom Application Stylesheet -->
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/style.css">
</head>
<body>
    <div class="sidebar-backdrop"></div>
    <div id="app-layout">
        <!-- Sidebar Navigation -->
        <?php require_once dirname(__DIR__) . '/includes/sidebar.php'; ?>

        <!-- Main Content Area -->
        <div id="main-wrapper">
            <!-- Top Sticky Navbar -->
            <header id="top-navbar">
                <div class="d-flex align-items-center gap-3">
                    <button type="button" class="toggle-sidebar-btn" title="Toggle Sidebar" aria-label="Toggle Sidebar">
                        <i class="bi bi-list"></i>
                    </button>
                    <span class="d-none d-md-inline text-muted small fw-semibold">
                        <i class="bi bi-clock me-1"></i><?php echo date('l, F j, Y'); ?>
                    </span>
                </div>

                <div class="d-flex align-items-center gap-3">
                    <!-- Role Badge -->
                    <?php
                        $role_badge_class = match(strtolower($current_user_role)) {
                            'admin'     => 'badge-role-admin',
                            'librarian' => 'badge-role-librarian',
                            default     => 'badge-role-member'
                        };
                    ?>
                    <span class="badge rounded-pill <?php echo $role_badge_class; ?> d-none d-sm-inline-block">
                        <?php echo ucfirst(sanitize($current_user_role)); ?>
                    </span>

                    <!-- Profile Dropdown -->
                    <div class="dropdown">
                        <a href="#" class="d-flex align-items-center text-decoration-none dropdown-toggle text-dark" id="userDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                            <img src="<?php echo $current_user_avatar; ?>" alt="Avatar" class="user-avatar-sm me-2">
                            <span class="fw-semibold d-none d-md-inline text-truncate" style="max-width: 150px;">
                                <?php echo sanitize($current_user_name); ?>
                            </span>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0 mt-2" aria-labelledby="userDropdown">
                            <li class="px-3 py-2 border-bottom">
                                <div class="fw-bold text-dark"><?php echo sanitize($current_user_name); ?></div>
                                <div class="small text-muted"><?php echo sanitize(isset($_SESSION['email']) ? $_SESSION['email'] : ''); ?></div>
                            </li>
                            <li>
                                <a class="dropdown-item py-2" href="<?php echo BASE_URL; ?>profile/view_profile.php">
                                    <i class="bi bi-person me-2 text-muted"></i>My Profile
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item py-2" href="<?php echo BASE_URL; ?>profile/edit_profile.php">
                                    <i class="bi bi-pencil-square me-2 text-muted"></i>Edit Profile
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item py-2" href="<?php echo BASE_URL; ?>profile/change_avatar.php">
                                    <i class="bi bi-image me-2 text-muted"></i>Change Avatar
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item py-2" href="<?php echo BASE_URL; ?>profile/change_password.php">
                                    <i class="bi bi-key me-2 text-muted"></i>Change Password
                                </a>
                            </li>
                            <li><hr class="dropdown-divider my-1"></li>
                            <li>
                                <a class="dropdown-item py-2 text-danger" href="<?php echo BASE_URL; ?>auth/logout.php">
                                    <i class="bi bi-box-arrow-right me-2"></i>Sign Out
                                </a>
                            </li>
                        </ul>
                    </div>
                </div>
            </header>

            <!-- Page Body Content -->
            <main class="page-content">
                <?php echo display_flash_messages(); ?>
