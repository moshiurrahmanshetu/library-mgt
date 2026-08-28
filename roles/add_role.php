<?php
/**
 * Role Administration - Add Custom Role
 * Library Management System - Phase 7
 */

require_once dirname(__DIR__) . '/includes/auth_check.php';

// Strict Admin-Only Access Control
require_role(['admin']);

$db = getDBConnection();
$errors = [];

$role_name   = '';
$description = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $role_name   = isset($_POST['role_name']) ? strtolower(trim($_POST['role_name'])) : '';
    $description = isset($_POST['description']) ? trim($_POST['description']) : '';

    // Validation
    if (empty($role_name)) {
        $errors[] = 'Role name is required.';
    } elseif (!preg_match('/^[a-z0-9_-]{3,30}$/', $role_name)) {
        $errors[] = 'Role name must be between 3 and 30 characters and contain only lowercase letters, numbers, underscores, or hyphens (e.g. "cataloger", "finance_officer").';
    }

    // Check duplicate role name
    if (empty($errors)) {
        try {
            $dup_stmt = $db->prepare("SELECT id FROM roles WHERE LOWER(role_name) = :role_name LIMIT 1");
            $dup_stmt->execute([':role_name' => $role_name]);
            if ($dup_stmt->fetch()) {
                $errors[] = "A role named '{$role_name}' already exists in the system.";
            }
        } catch (PDOException $e) {
            $errors[] = 'Database error verifying role name: ' . $e->getMessage();
        }
    }

    // Insert new role
    if (empty($errors)) {
        try {
            $ins_stmt = $db->prepare("INSERT INTO roles (role_name, description) VALUES (:role_name, :description)");
            $ins_stmt->execute([
                ':role_name'   => $role_name,
                ':description' => $description
            ]);
            $new_role_id = (int)$db->lastInsertId();

            set_flash('success', "Role '{$role_name}' created successfully. You can now configure its permissions below.");
            header("Location: " . BASE_URL . "roles/assign_permissions.php?role_id=" . $new_role_id);
            exit;

        } catch (PDOException $e) {
            $errors[] = 'Database error creating role: ' . $e->getMessage();
        }
    }
}

$page_title = "Add Role";
require_once dirname(__DIR__) . '/includes/header.php';
?>

<!-- Page Header -->
<div class="page-header">
    <div>
        <h1 class="page-title">Create Custom Role</h1>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb text-muted">
                <li class="breadcrumb-item"><a href="<?php echo BASE_URL; ?>dashboard/index.php" class="text-decoration-none">Dashboard</a></li>
                <li class="breadcrumb-item"><a href="<?php echo BASE_URL; ?>roles/list_roles.php" class="text-decoration-none">Roles</a></li>
                <li class="breadcrumb-item active" aria-current="page">Add Role</li>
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
        <div class="card border shadow-sm">
            <div class="card-header bg-white py-3">
                <h5 class="card-title fw-bold mb-0 text-dark">
                    <i class="bi bi-shield-plus me-2 text-muted"></i>New Role Definition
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

                <form action="<?php echo BASE_URL; ?>roles/add_role.php" method="POST" class="needs-validation" novalidate>
                    <div class="mb-3">
                        <label for="role_name" class="form-label fw-semibold text-secondary small">
                            Role Identifier <span class="text-danger">*</span>
                        </label>
                        <input type="text" class="form-control font-monospace" id="role_name" name="role_name" value="<?php echo sanitize($role_name); ?>" placeholder="e.g. cataloger, supervisor, auditor" required>
                        <div class="form-text small">Lowercase alphanumeric identifier (e.g. <code>cataloger</code>).</div>
                    </div>

                    <div class="mb-4">
                        <label for="description" class="form-label fw-semibold text-secondary small">
                            Role Description
                        </label>
                        <textarea class="form-control" id="description" name="description" rows="3" placeholder="Briefly describe the responsibilities or purpose of this custom role..."><?php echo sanitize($description); ?></textarea>
                    </div>

                    <div class="d-flex justify-content-end gap-2 pt-3 border-top">
                        <a href="<?php echo BASE_URL; ?>roles/list_roles.php" class="btn btn-outline-secondary">
                            Cancel
                        </a>
                        <button type="submit" class="btn btn-primary px-4">
                            <i class="bi bi-check2-circle me-1"></i>Create Role & Next
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
