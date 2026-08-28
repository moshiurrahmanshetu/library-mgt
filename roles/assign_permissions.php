<?php
/**
 * Role & Permission Administration - Assign Permissions Matrix
 * Library Management System - Phase 7
 */

require_once dirname(__DIR__) . '/includes/auth_check.php';

// Strict Admin-Only Access Control
require_role(['admin']);

$db = getDBConnection();
$role_id = isset($_GET['role_id']) ? (int)$_GET['role_id'] : 0;

if ($role_id <= 0) {
    set_flash('error', 'Invalid role specified.');
    header("Location: " . BASE_URL . "roles/list_roles.php");
    exit;
}

// Fetch role details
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

// Fetch all available permissions ordered by module group and ID
try {
    $perm_stmt = $db->query("
        SELECT id, permission_key, permission_label, module_group
        FROM permissions
        ORDER BY module_group ASC, id ASC
    ");
    $all_permissions = $perm_stmt->fetchAll();

    // Group permissions by module_group
    $grouped_permissions = [];
    foreach ($all_permissions as $p) {
        $grouped_permissions[$p['module_group']][] = $p;
    }

    // Fetch current role permissions
    $assigned_stmt = $db->prepare("SELECT permission_id FROM role_permissions WHERE role_id = :role_id");
    $assigned_stmt->execute([':role_id' => $role_id]);
    $current_permission_ids = $assigned_stmt->fetchAll(PDO::FETCH_COLUMN);

} catch (PDOException $e) {
    set_flash('error', 'Database error retrieving permissions catalog: ' . $e->getMessage());
    $grouped_permissions = [];
    $current_permission_ids = [];
}

// Process Permission Save Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $selected_permission_ids = isset($_POST['permissions']) && is_array($_POST['permissions']) 
        ? array_map('intval', $_POST['permissions']) 
        : [];

    try {
        $db->beginTransaction();

        // 1. Clear existing role permissions
        $clear_stmt = $db->prepare("DELETE FROM role_permissions WHERE role_id = :role_id");
        $clear_stmt->execute([':role_id' => $role_id]);

        // 2. Insert newly selected permissions
        if (!empty($selected_permission_ids)) {
            $ins_stmt = $db->prepare("INSERT INTO role_permissions (role_id, permission_id) VALUES (:role_id, :permission_id)");
            foreach ($selected_permission_ids as $pid) {
                if ($pid > 0) {
                    $ins_stmt->execute([
                        ':role_id'       => $role_id,
                        ':permission_id' => $pid
                    ]);
                }
            }
        }

        $db->commit();

        // If the admin is modifying their own active role, reload cached session permissions
        if (isset($_SESSION['role_id']) && (int)$_SESSION['role_id'] === $role_id) {
            $fresh_perm_stmt = $db->prepare("
                SELECT p.permission_key
                FROM permissions p
                INNER JOIN role_permissions rp ON p.id = rp.permission_id
                WHERE rp.role_id = :role_id
            ");
            $fresh_perm_stmt->execute([':role_id' => $role_id]);
            $_SESSION['permissions'] = $fresh_perm_stmt->fetchAll(PDO::FETCH_COLUMN) ?: [];
        }

        set_flash('success', "Permissions for role '" . sanitize($role['role_name']) . "' have been updated successfully (" . count($selected_permission_ids) . " granted).");
        header("Location: " . BASE_URL . "roles/list_roles.php");
        exit;

    } catch (PDOException $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        set_flash('error', 'Error updating role permissions: ' . $e->getMessage());
    }
}

$page_title = "Assign Permissions - " . ucfirst($role['role_name']);
require_once dirname(__DIR__) . '/includes/header.php';
?>

<!-- Page Header -->
<div class="page-header">
    <div>
        <h1 class="page-title">Assign Role Permissions</h1>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb text-muted">
                <li class="breadcrumb-item"><a href="<?php echo BASE_URL; ?>dashboard/index.php" class="text-decoration-none">Dashboard</a></li>
                <li class="breadcrumb-item"><a href="<?php echo BASE_URL; ?>roles/list_roles.php" class="text-decoration-none">Roles</a></li>
                <li class="breadcrumb-item active" aria-current="page">Permissions Matrix</li>
            </ol>
        </nav>
    </div>
    <div>
        <a href="<?php echo BASE_URL; ?>roles/list_roles.php" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i>Back to Roles
        </a>
    </div>
</div>

<!-- Role Summary Banner -->
<div class="card border shadow-sm mb-4">
    <div class="card-body p-4">
        <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
            <div class="d-flex align-items-center gap-3">
                <div class="p-3 rounded-3 bg-dark text-white"><i class="bi bi-shield-lock fs-3"></i></div>
                <div>
                    <div class="d-flex align-items-center gap-2">
                        <h4 class="fw-bold text-dark mb-0 font-monospace text-uppercase">
                            <?php echo sanitize($role['role_name']); ?>
                        </h4>
                        <span class="badge bg-light text-dark border">Role #<?php echo (int)$role['id']; ?></span>
                    </div>
                    <p class="text-muted mb-0 small mt-1">
                        <?php echo !empty($role['description']) ? sanitize($role['description']) : 'No role description available.'; ?>
                    </p>
                </div>
            </div>
            <div class="d-flex gap-2">
                <button type="button" class="btn btn-outline-secondary btn-sm" onclick="toggleAllGlobal(true)">
                    <i class="bi bi-check-all me-1"></i>Select All
                </button>
                <button type="button" class="btn btn-outline-secondary btn-sm" onclick="toggleAllGlobal(false)">
                    <i class="bi bi-dash-square me-1"></i>Deselect All
                </button>
            </div>
        </div>
    </div>
</div>

<form action="<?php echo BASE_URL; ?>roles/assign_permissions.php?role_id=<?php echo $role_id; ?>" method="POST">
    <div class="row g-4 mb-4">
        <?php foreach ($grouped_permissions as $module_name => $permissions): ?>
            <?php 
                $group_slug = preg_replace('/[^a-zA-Z0-9]/', '', strtolower($module_name)); 
                $group_icon = match(strtolower($module_name)) {
                    'books'          => 'bi-book',
                    'categories'     => 'bi-tags',
                    'members'        => 'bi-people',
                    'circulation'    => 'bi-journal-arrow-up',
                    'finances'       => 'bi-cash-coin',
                    'analytics'      => 'bi-graph-up-arrow',
                    'administration' => 'bi-gear-wide-connected',
                    default          => 'bi-shield-check'
                };
            ?>
            <div class="col-md-6 col-lg-4">
                <div class="card border shadow-sm h-100">
                    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                        <h6 class="fw-bold text-dark mb-0">
                            <i class="bi <?php echo $group_icon; ?> me-2 text-muted"></i><?php echo sanitize($module_name); ?>
                        </h6>
                        <button type="button" class="btn btn-link btn-sm text-decoration-none p-0 text-muted small" onclick="toggleGroup('<?php echo $group_slug; ?>')">
                            Toggle Group
                        </button>
                    </div>
                    <div class="card-body p-3">
                        <div class="d-flex flex-column gap-3">
                            <?php foreach ($permissions as $perm): ?>
                                <?php $is_checked = in_array((int)$perm['id'], $current_permission_ids, true); ?>
                                <div class="form-check">
                                    <input class="form-check-input perm-checkbox perm-group-<?php echo $group_slug; ?>" 
                                           type="checkbox" 
                                           name="permissions[]" 
                                           value="<?php echo (int)$perm['id']; ?>" 
                                           id="perm_<?php echo (int)$perm['id']; ?>"
                                           <?php echo $is_checked ? 'checked' : ''; ?>>
                                    <label class="form-check-label d-block cursor-pointer" for="perm_<?php echo (int)$perm['id']; ?>">
                                        <span class="fw-semibold text-dark small d-block"><?php echo sanitize($perm['permission_label']); ?></span>
                                        <code class="text-muted" style="font-size: 0.75rem;"><?php echo sanitize($perm['permission_key']); ?></code>
                                    </label>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <!-- Sticky Save Action Footer -->
    <div class="card border shadow-sm p-3 sticky-bottom bg-white">
        <div class="d-flex justify-content-between align-items-center">
            <div class="text-muted small">
                <i class="bi bi-info-circle me-1"></i>Modifying role permissions takes effect immediately for all associated users.
            </div>
            <div class="d-flex gap-2">
                <a href="<?php echo BASE_URL; ?>roles/list_roles.php" class="btn btn-outline-secondary">
                    Cancel
                </a>
                <button type="submit" class="btn btn-primary px-4">
                    <i class="bi bi-save me-1"></i>Save Role Permissions
                </button>
            </div>
        </div>
    </div>
</form>

<!-- Checkbox Toggle Scripts -->
<script>
function toggleGroup(groupSlug) {
    const checkboxes = document.querySelectorAll('.perm-group-' + groupSlug);
    if (!checkboxes.length) return;
    const allChecked = Array.from(checkboxes).every(cb => cb.checked);
    checkboxes.forEach(cb => cb.checked = !allChecked);
}

function toggleAllGlobal(checkState) {
    const checkboxes = document.querySelectorAll('.perm-checkbox');
    checkboxes.forEach(cb => cb.checked = checkState);
}
</script>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
