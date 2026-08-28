<?php
/**
 * Dashboard Homepage (Phase 1 Placeholder)
 * Library Management System - Phase 1
 */

require_once dirname(__DIR__) . '/includes/auth_check.php';

// Enforce login
require_login();

$page_title = "Dashboard";
require_once dirname(__DIR__) . '/includes/header.php';

$user_role = isset($_SESSION['role']) ? strtolower($_SESSION['role']) : 'member';
$user_name = isset($_SESSION['full_name']) ? $_SESSION['full_name'] : 'User';
$user_email = isset($_SESSION['email']) ? $_SESSION['email'] : '';
?>

<!-- Page Header -->
<div class="page-header">
    <div>
        <h1 class="page-title">Dashboard</h1>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb text-muted">
                <li class="breadcrumb-item"><a href="<?php echo BASE_URL; ?>dashboard/index.php" class="text-decoration-none">Home</a></li>
                <li class="breadcrumb-item active" aria-current="page">Dashboard</li>
            </ol>
        </nav>
    </div>
    <div>
        <a href="<?php echo BASE_URL; ?>profile/view_profile.php" class="btn btn-outline-primary btn-sm">
            <i class="bi bi-person-lines-fill me-1"></i>View Profile
        </a>
    </div>
</div>

<!-- Welcome Banner / Greeting Card -->
<div class="card mb-4 border-0 shadow-sm" style="background-color: #0f172a; color: #f8fafc; border-radius: 0.85rem;">
    <div class="card-body p-4 p-md-5">
        <div class="row align-items-center">
            <div class="col-lg-8">
                <div class="d-inline-flex align-items-center gap-2 mb-2">
                    <span class="badge bg-secondary text-uppercase fw-semibold px-2 py-1" style="letter-spacing: 0.05em; font-size: 0.75rem;">
                        <?php echo htmlspecialchars(ucfirst($user_role)); ?> Account
                    </span>
                    <span class="badge bg-success bg-opacity-25 text-success border border-success border-opacity-25 px-2 py-1" style="font-size: 0.75rem;">
                        <i class="bi bi-circle-fill me-1" style="font-size: 0.5rem;"></i>Active Status
                    </span>
                </div>
                <h2 class="h3 fw-bold text-white mb-2">
                    Welcome back, <?php echo sanitize($user_name); ?>!
                </h2>
                <p class="text-secondary mb-0" style="color: #94a3b8 !important; max-width: 600px;">
                    <?php if ($user_role === 'admin'): ?>
                        You are logged in with full administrative privileges. You can manage user authentication, roles, and security configurations.
                    <?php elseif ($user_role === 'librarian'): ?>
                        You are logged in as a Librarian. You have management access for library circulation and catalog modules.
                    <?php else: ?>
                        Welcome to your library member portal. You can view your profile, manage account credentials, and access upcoming library services.
                    <?php endif; ?>
                </p>
            </div>
            <div class="col-lg-4 text-lg-end mt-4 mt-lg-0">
                <a href="<?php echo BASE_URL; ?>profile/edit_profile.php" class="btn btn-light btn-sm px-3 py-2 fw-semibold me-2">
                    <i class="bi bi-pencil-square me-1"></i>Edit Profile
                </a>
                <a href="<?php echo BASE_URL; ?>profile/change_avatar.php" class="btn btn-outline-light btn-sm px-3 py-2 fw-semibold">
                    <i class="bi bi-image me-1"></i>Update Avatar
                </a>
            </div>
        </div>
    </div>
</div>

<!-- Phase 1 Architecture Overview Card -->
<div class="row g-4 mb-4">
    <div class="col-md-6 col-xl-4">
        <div class="card h-100 shadow-sm border">
            <div class="card-body p-4">
                <div class="d-flex align-items-center gap-3 mb-3">
                    <div class="p-3 rounded-3" style="background-color: #f0fdfa; color: #0f766e;">
                        <i class="bi bi-shield-lock-fill fs-4"></i>
                    </div>
                    <div>
                        <h6 class="fw-bold mb-0 text-dark">Authentication & RBAC</h6>
                        <small class="text-muted">Phase 1 Complete</small>
                    </div>
                </div>
                <p class="card-text text-muted small mb-0">
                    Secure sessions, bcrypt password hashing, input sanitization, and role guards (Admin, Librarian, Member) are active.
                </p>
            </div>
        </div>
    </div>

    <div class="col-md-6 col-xl-4">
        <div class="card h-100 shadow-sm border">
            <div class="card-body p-4">
                <div class="d-flex align-items-center gap-3 mb-3">
                    <div class="p-3 rounded-3" style="background-color: #f8fafc; color: #334155;">
                        <i class="bi bi-person-bounding-box fs-4"></i>
                    </div>
                    <div>
                        <h6 class="fw-bold mb-0 text-dark">Profile Management</h6>
                        <small class="text-muted">Active Module</small>
                    </div>
                </div>
                <p class="card-text text-muted small mb-0">
                    Full personal profile inspection, profile details editing, password modification, and image avatar upload.
                </p>
            </div>
        </div>
    </div>

    <div class="col-md-12 col-xl-4">
        <div class="card h-100 shadow-sm border">
            <div class="card-body p-4">
                <div class="d-flex align-items-center gap-3 mb-3">
                    <div class="p-3 rounded-3" style="background-color: #f1f5f9; color: #64748b;">
                        <i class="bi bi-layers-fill fs-4"></i>
                    </div>
                    <div>
                        <h6 class="fw-bold mb-0 text-dark">Subsequent Modules</h6>
                        <small class="text-muted">Phases 2 - 6 Standby</small>
                    </div>
                </div>
                <p class="card-text text-muted small mb-0">
                    Books, Members, Issue/Return, Fines, and Reporting modules will be integrated progressively in upcoming phases.
                </p>
            </div>
        </div>
    </div>
</div>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
