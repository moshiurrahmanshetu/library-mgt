<?php
/**
 * Role Administration - Edit Role Details
 * Library Management System - Phase 7
 */

require_once dirname(__DIR__) . '/includes/auth_check.php';

// Strict Admin-Only Access Control
require_role(['admin']);

$db = getDBConnection();
$role_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($role_id <= 0) {
    set_flash('error', 'Invalid role identifier specified.');
    header("Location: " . BASE_URL . "roles/list_roles.php");
    exit;
}

// Fetch role data
try {
    $stmt = $db->prepare("SELECT id, role_name, description FROM roles WHERE id = :id LIMIT 1");
    $stmt->execute([':id' => $role_id]);
    $role = $stmt->fetch();

    if (!$role) {
        set_flash('error', 'Role record not found.');
        header("Location: " . BASE_URL . "roles/list_roles.php");
        exit;
    }
} catch (PDOException $e) {
    set_flash('error', 'Database error retrieving role: ' . $e->getMessage());
    header("Location: " . BASE_URL . "roles/list_roles.php");
    exit;
}

$core_roles = ['admin', 'librarian', 'member'];
$is_core = in_array(strtolower($role['role_name']), $core_roles, true);

$errors = [];
$role_name   = $role['role_name'];
$description = $role['description'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $description = isset($_POST['description']) ? trim($_POST['description']) : '';

    if (!$is_core) {
        $role_name = isset($_POST['role_name']) ? strtolower(trim($_POST['role_name'])) : '';

        if (empty($role_name)) {
            $errors[] = 'Role name is required.';
        } elseif (!preg_match('/^[a-z0-9_-]{3,30}$/', $role_name)) {
            $errors[] = 'Role name must be between 3 and 30 characters and contain only lowercase letters, numbers, underscores, or hyphens.';
        }

        // Duplicate name check
        if (empty($errors)) {
            try {
                $dup_stmt = $db->prepare("SELECT id FROM roles WHERE LOWER(role_name) = :role_name AND id != :id LIMIT 1");
                $dup_stmt->execute([':role_name' => $role_name, ':id' => $role_id]);
                if ($dup_stmt->fetch()) {
                    $errors[] = "Another role named '{$role_name}' already exists.";
                }
            } catch (PDOException $e) {
                $errors[] = 'Database error verifying role name: ' . $e->getMessage();
            }
        }
    }

    // Execute update
    if (empty($errors)) {
        try {
            if ($is_core) {
                // For core roles, only update description to safeguard app security logic
                $upd_stmt = $db->prepare("UPDATE roles SET description = :description WHERE id = :id");
                $upd_stmt->execute([
                    ':description' => $description,
                    ':id'          => $role_id
                ]);
            } else {
                $upd_stmt = $db->prepare("UPDATE roles SET role_name = :role_name, description = :description WHERE id = :id");
                $upd_stmt->execute([
                    ':role_name'   => $role_name,
                    ':description' => $description,
                    ':id'          => $role_id
                ]);
            }

            set_flash('success', "Role '{$role_name}' updated successfully.");
            header("Location: " . BASE_URL . "roles/list_roles.php");
            exit;

        } catch (PDOException $e) {
            $errors[] = 'Database error updating role: ' . $e->getMessage();
        }
    }
}

$page_title = "Edit Role";
require_once dirname(__DIR__) . '/includes/header.php';
?>

<!-- Page Header -->
<div class="page-header">
    <div>
        <h1 class="page-title">Edit Role</h1>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb text-muted">
                <li class="breadcrumb-item"><a href="<?php echo BASE_URL; ?>dashboard/index.php" class="text-decoration-none">Dashboard</a></li>
                <li class="breadcrumb-item"><a href="<?php echo BASE_URL; ?>roles/list_roles.php" class="text-decoration-none">Roles</a></li>
                <li class="breadcrumb-item active" aria-current="page">Edit Role</li>
            </ol>
        </nav>
    </div>
    <div>
        <a href="<?php echo BASE_URL; ?>roles/list_roles.php" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i>Back to Roles
        </a>
    </div>
</div>

<div class="row justify-content-center">
    <div class="col-lg-6">
        <!-- Core Role Lock Notice -->
        <?php if ($is_core): ?>
            <div class="alert alert-secondary border shadow-sm mb-4">
                <div class="d-flex align-items-center gap-2">
                    <i class="bi bi-lock-fill fs-4 text-dark"></i>
                    <div class="small">
                        <strong>Core System Role:</strong> The identifier for <code><?php echo sanitize($role['role_name']); ?></code> is immutable to protect foundational application guards and role-check mechanisms. Its description can be customized freely.
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <div class="card border shadow-sm">
            <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
                <h5 class="card-title fw-bold mb-0 text-dark">
                    <i class="bi bi-pencil-square me-2 text-muted"></i>Modify Role: <?php echo sanitize($role['role_name']); ?>
                </h5>
                <span class="badge bg-light text-dark border">Role #<?php echo (int)$role['id']; ?></span>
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

                <form action="<?php echo BASE_URL; ?>roles/edit_role.php?id=<?php echo $role_id; ?>" method="POST" class="needs-validation" novalidate>
                    <div class="mb-3">
                        <label for="role_name" class="form-label fw-semibold text-secondary small">
                            Role Identifier <span class="text-danger">*</span>
                        </label>
                        <input type="text" class="form-control font-monospace" id="role_name" name="role_name" value="<?php echo sanitize($role_name); ?>" <?php echo $is_core ? 'disabled' : ''; ?> required>
                        <?php if ($is_core): ?>
                            <div class="form-text small text-muted">Identifier locked for core system role.</div>
                        <?php else: ?>
                            <div class="form-text small">Lowercase alphanumeric identifier (e.g. <code>cataloger</code>).</div>
                        <?php endif; ?>
                    </div>

                    <div class="mb-4">
                        <label for="description" class="form-label fw-semibold text-secondary small">
                            Role Description
                        </label>
                        <textarea class="form-control" id="description" name="description" rows="3"><?php echo sanitize($description); ?></textarea>
                    </div>

                    <div class="d-flex justify-content-between align-items-center pt-3 border-top">
                        <a href="<?php echo BASE_URL; ?>roles/assign_permissions.php?role_id=<?php echo $role_id; ?>" class="btn btn-outline-dark btn-sm">
                            <i class="bi bi-key me-1"></i>Configure Permissions
                        </a>
                        <div class="d-flex gap-2">
                            <a href="<?php echo BASE_URL; ?>roles/list_roles.php" class="btn btn-outline-secondary">
                                Cancel
                            </a>
                            <button type="submit" class="btn btn-primary px-4">
                                <i class="bi bi-save me-1"></i>Save Changes
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
