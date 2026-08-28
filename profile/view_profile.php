<?php
/**
 * View User Profile
 * Library Management System - Phase 1
 */

require_once dirname(__DIR__) . '/includes/auth_check.php';

// Enforce authentication
require_login();

$user_id = $_SESSION['user_id'];

try {
    $db = getDBConnection();
    $stmt = $db->prepare("
        SELECT u.id, u.full_name, u.email, u.phone, u.avatar, u.status, u.created_at, u.updated_at, r.role_name
        FROM users u
        INNER JOIN roles r ON u.role_id = r.id
        WHERE u.id = :id
        LIMIT 1
    ");
    $stmt->execute([':id' => $user_id]);
    $user = $stmt->fetch();

    if (!$user) {
        set_flash('error', 'User profile not found.');
        header("Location: " . BASE_URL . "dashboard/index.php");
        exit;
    }
} catch (PDOException $e) {
    set_flash('error', 'Failed to retrieve profile data.');
    header("Location: " . BASE_URL . "dashboard/index.php");
    exit;
}

$page_title = "My Profile";
require_once dirname(__DIR__) . '/includes/header.php';
?>

<!-- Page Header -->
<div class="page-header">
    <div>
        <h1 class="page-title">User Profile</h1>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb text-muted">
                <li class="breadcrumb-item"><a href="<?php echo BASE_URL; ?>dashboard/index.php" class="text-decoration-none">Dashboard</a></li>
                <li class="breadcrumb-item active" aria-current="page">Profile</li>
            </ol>
        </nav>
    </div>
    <div class="d-flex gap-2">
        <a href="<?php echo BASE_URL; ?>profile/edit_profile.php" class="btn btn-primary btn-sm">
            <i class="bi bi-pencil me-1"></i>Edit Profile
        </a>
        <a href="<?php echo BASE_URL; ?>profile/change_password.php" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-key me-1"></i>Change Password
        </a>
    </div>
</div>

<div class="row g-4">
    <!-- Profile Summary Card -->
    <div class="col-lg-4">
        <div class="card border shadow-sm text-center p-4">
            <div class="position-relative d-inline-block mx-auto mb-3">
                <img src="<?php echo get_avatar_url($user['avatar']); ?>" alt="Profile Avatar" class="user-avatar-lg">
                <a href="<?php echo BASE_URL; ?>profile/change_avatar.php" class="position-absolute bottom-0 end-0 bg-white border rounded-circle p-2 text-dark shadow-sm" title="Change Avatar" style="transform: translate(5px, 5px);">
                    <i class="bi bi-camera-fill small"></i>
                </a>
            </div>
            
            <h4 class="fw-bold mb-1 text-dark"><?php echo sanitize($user['full_name']); ?></h4>
            <p class="text-muted small mb-2"><?php echo sanitize($user['email']); ?></p>

            <div class="d-flex justify-content-center gap-2 mb-3">
                <?php
                    $role_badge_class = match(strtolower($user['role_name'])) {
                        'admin'     => 'badge-role-admin',
                        'librarian' => 'badge-role-librarian',
                        default     => 'badge-role-member'
                    };
                ?>
                <span class="badge rounded-pill <?php echo $role_badge_class; ?>">
                    <?php echo ucfirst(sanitize($user['role_name'])); ?>
                </span>

                <?php
                    $status_badge_class = match($user['status']) {
                        'active'   => 'bg-success',
                        'inactive' => 'bg-warning text-dark',
                        'blocked'  => 'bg-danger',
                        default    => 'bg-secondary'
                    };
                ?>
                <span class="badge rounded-pill <?php echo $status_badge_class; ?>">
                    <?php echo ucfirst(sanitize($user['status'])); ?>
                </span>
            </div>

            <div class="d-grid gap-2 mt-2">
                <a href="<?php echo BASE_URL; ?>profile/change_avatar.php" class="btn btn-outline-primary btn-sm">
                    <i class="bi bi-image me-1"></i>Update Profile Picture
                </a>
            </div>
        </div>
    </div>

    <!-- Detailed Profile Information -->
    <div class="col-lg-8">
        <div class="card border shadow-sm">
            <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
                <h5 class="card-title fw-bold mb-0 text-dark">
                    <i class="bi bi-person-lines-fill me-2 text-muted"></i>Personal Information
                </h5>
                <span class="badge bg-light text-muted border">ID #<?php echo (int)$user['id']; ?></span>
            </div>
            <div class="card-body p-4">
                <div class="row mb-3 pb-3 border-bottom">
                    <div class="col-sm-4 text-muted fw-semibold">Full Name</div>
                    <div class="col-sm-8 text-dark fw-bold"><?php echo sanitize($user['full_name']); ?></div>
                </div>

                <div class="row mb-3 pb-3 border-bottom">
                    <div class="col-sm-4 text-muted fw-semibold">Email Address</div>
                    <div class="col-sm-8 text-dark">
                        <i class="bi bi-envelope me-1 text-muted"></i><?php echo sanitize($user['email']); ?>
                    </div>
                </div>

                <div class="row mb-3 pb-3 border-bottom">
                    <div class="col-sm-4 text-muted fw-semibold">Phone Number</div>
                    <div class="col-sm-8 text-dark">
                        <?php if (!empty($user['phone'])): ?>
                            <i class="bi bi-telephone me-1 text-muted"></i><?php echo sanitize($user['phone']); ?>
                        <?php else: ?>
                            <span class="text-muted fst-italic">Not provided</span>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="row mb-3 pb-3 border-bottom">
                    <div class="col-sm-4 text-muted fw-semibold">Assigned Role</div>
                    <div class="col-sm-8 text-dark">
                        <span class="badge rounded-pill <?php echo $role_badge_class; ?>">
                            <?php echo ucfirst(sanitize($user['role_name'])); ?>
                        </span>
                    </div>
                </div>

                <div class="row mb-3 pb-3 border-bottom">
                    <div class="col-sm-4 text-muted fw-semibold">Member Since</div>
                    <div class="col-sm-8 text-dark">
                        <i class="bi bi-calendar3 me-1 text-muted"></i><?php echo date('F j, Y, g:i A', strtotime($user['created_at'])); ?>
                    </div>
                </div>

                <div class="row">
                    <div class="col-sm-4 text-muted fw-semibold">Last Updated</div>
                    <div class="col-sm-8 text-dark">
                        <i class="bi bi-clock-history me-1 text-muted"></i><?php echo date('F j, Y, g:i A', strtotime($user['updated_at'])); ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
