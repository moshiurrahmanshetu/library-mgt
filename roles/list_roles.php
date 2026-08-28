<?php
/**
 * Role & Permission Administration - List All System Roles
 * Library Management System - Phase 7
 */

require_once dirname(__DIR__) . '/includes/auth_check.php';

// Strict Admin-Only Access Control
require_role(['admin']);

$db = getDBConnection();

try {
    // Total master permissions count
    $total_perm_stmt = $db->query("SELECT COUNT(*) AS total FROM permissions");
    $total_master_permissions = (int)$total_perm_stmt->fetch()['total'];

    // Fetch all roles with aggregated user-count and assigned permissions count
    $stmt = $db->query("
        SELECT r.id, r.role_name, r.description,
               COUNT(DISTINCT u.id) AS user_count,
               COUNT(DISTINCT rp.permission_id) AS permission_count
        FROM roles r
        LEFT JOIN users u ON r.id = u.role_id
        LEFT JOIN role_permissions rp ON r.id = rp.role_id
        GROUP BY r.id, r.role_name, r.description
        ORDER BY r.id ASC
    ");
    $roles = $stmt->fetchAll();

} catch (PDOException $e) {
    set_flash('error', 'Error retrieving system roles: ' . $e->getMessage());
    $roles = [];
    $total_master_permissions = 11;
}

$core_roles = ['admin', 'librarian', 'member'];
$page_title = "Role Management";
require_once dirname(__DIR__) . '/includes/header.php';
?>

<!-- Page Header -->
<div class="page-header">
    <div>
        <h1 class="page-title">Role & Permission Management</h1>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb text-muted">
                <li class="breadcrumb-item"><a href="<?php echo BASE_URL; ?>dashboard/index.php" class="text-decoration-none">Dashboard</a></li>
                <li class="breadcrumb-item active" aria-current="page">Roles</li>
            </ol>
        </nav>
    </div>
    <div>
        <a href="<?php echo BASE_URL; ?>roles/add_role.php" class="btn btn-primary btn-sm px-3">
            <i class="bi bi-shield-plus me-1"></i>Create New Role
        </a>
    </div>
</div>

<!-- Info Alert -->
<div class="alert alert-light border shadow-sm mb-4">
    <div class="d-flex align-items-center gap-3">
        <div class="p-2 rounded bg-dark text-white"><i class="bi bi-shield-lock fs-4"></i></div>
        <div class="small">
            <strong>Role-Based Access Control (RBAC):</strong> Manage granular capabilities per role. Core system roles (<code>admin</code>, <code>librarian</code>, <code>member</code>) cannot be deleted or renamed to preserve application security architecture.
        </div>
    </div>
</div>

<!-- Roles Table Card -->
<div class="card border shadow-sm">
    <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
        <h5 class="card-title fw-bold mb-0 text-dark">
            <i class="bi bi-shield-check me-2 text-muted"></i>Configured System Roles
        </h5>
        <span class="badge bg-light text-dark border"><?php echo count($roles); ?> Role(s) Defined</span>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light text-secondary small text-uppercase" style="letter-spacing: 0.05em;">
                    <tr>
                        <th class="ps-4" style="width: 70px;">ID</th>
                        <th style="min-width: 180px;">Role Name</th>
                        <th style="min-width: 260px;">Description</th>
                        <th class="text-center" style="width: 130px;">Assigned Users</th>
                        <th class="text-center" style="width: 160px;">Active Permissions</th>
                        <th class="text-end pe-4" style="width: 220px;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($roles)): ?>
                        <tr>
                            <td colspan="6" class="text-center py-5 text-muted">
                                <i class="bi bi-shield-x fs-1 d-block mb-2 text-secondary"></i>
                                No roles found in the database.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($roles as $r): ?>
                            <?php 
                                $is_core = in_array(strtolower($r['role_name']), $core_roles, true);
                                $perm_percentage = ($total_master_permissions > 0) ? round(($r['permission_count'] / $total_master_permissions) * 100) : 0;
                            ?>
                            <tr>
                                <td class="ps-4 text-muted fw-semibold">#<?php echo (int)$r['id']; ?></td>
                                <td>
                                    <strong class="text-dark font-monospace text-uppercase fs-6">
                                        <?php echo sanitize($r['role_name']); ?>
                                    </strong>
                                    <?php if ($is_core): ?>
                                        <span class="badge bg-secondary bg-opacity-10 text-secondary border border-secondary border-opacity-25 ms-1 small" style="font-size: 0.65rem;">
                                            Core Role
                                        </span>
                                    <?php else: ?>
                                        <span class="badge bg-info bg-opacity-10 text-dark border border-info border-opacity-25 ms-1 small" style="font-size: 0.65rem;">
                                            Custom Role
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-muted small">
                                    <?php echo !empty($r['description']) ? sanitize($r['description']) : '<span class="fst-italic text-muted">No description provided.</span>'; ?>
                                </td>
                                <td class="text-center">
                                    <a href="<?php echo BASE_URL; ?>users/list_users.php?role_id=<?php echo (int)$r['id']; ?>" class="badge bg-light text-dark border text-decoration-none px-2 py-1" title="View users in this role">
                                        <i class="bi bi-people me-1"></i><?php echo (int)$r['user_count']; ?> user(s)
                                    </a>
                                </td>
                                <td class="text-center">
                                    <span class="badge <?php echo ((int)$r['permission_count'] === $total_master_permissions) ? 'bg-success bg-opacity-10 text-success border border-success border-opacity-25' : 'bg-light text-dark border'; ?> px-2 py-1">
                                        <?php echo (int)$r['permission_count']; ?> / <?php echo $total_master_permissions; ?> Granted
                                    </span>
                                </td>
                                <td class="text-end pe-4">
                                    <div class="btn-group btn-group-sm">
                                        <a href="<?php echo BASE_URL; ?>roles/assign_permissions.php?role_id=<?php echo (int)$r['id']; ?>" class="btn btn-outline-dark" title="Assign Module Permissions">
                                            <i class="bi bi-key me-1"></i>Permissions
                                        </a>
                                        <a href="<?php echo BASE_URL; ?>roles/edit_role.php?id=<?php echo (int)$r['id']; ?>" class="btn btn-outline-secondary" title="Edit Role Details">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        <?php if (!$is_core && (int)$r['user_count'] === 0): ?>
                                            <form action="<?php echo BASE_URL; ?>roles/delete_role.php" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to permanently delete custom role \'<?php echo addslashes(sanitize($r['role_name'])); ?>\'?');">
                                                <input type="hidden" name="role_id" value="<?php echo (int)$r['id']; ?>">
                                                <button type="submit" class="btn btn-outline-danger btn-sm" title="Delete Role">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </form>
                                        <?php else: ?>
                                            <button class="btn btn-outline-secondary btn-sm" disabled title="<?php echo $is_core ? 'Cannot delete core system role' : 'Cannot delete role with assigned users'; ?>">
                                                <i class="bi bi-trash text-muted"></i>
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
