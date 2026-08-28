<?php
/**
 * User Administration - List All System Users
 * Library Management System - Phase 7
 */

require_once dirname(__DIR__) . '/includes/auth_check.php';

// Strict Admin-Only Access Control
require_role(['admin']);

// Search & Filter parameters
$search   = isset($_GET['search']) ? trim($_GET['search']) : '';
$role_id  = isset($_GET['role_id']) ? (int)$_GET['role_id'] : 0;
$status   = isset($_GET['status']) ? trim($_GET['status']) : 'all';
$page     = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$per_page = 10;
$offset   = ($page - 1) * $per_page;

$db = getDBConnection();

// Fetch all available roles dynamically for filter dropdown
try {
    $roles_stmt = $db->query("SELECT id, role_name FROM roles ORDER BY id ASC");
    $all_roles = $roles_stmt->fetchAll();
} catch (PDOException $e) {
    $all_roles = [];
}

// Build Dynamic SQL Query
$where_clauses = ["1=1"];
$params = [];

if (!empty($search)) {
    $where_clauses[] = "(u.full_name LIKE :s1 OR u.email LIKE :s2 OR u.phone LIKE :s3)";
    $term = '%' . $search . '%';
    $params[':s1'] = $term;
    $params[':s2'] = $term;
    $params[':s3'] = $term;
}

if ($role_id > 0) {
    $where_clauses[] = "u.role_id = :role_id";
    $params[':role_id'] = $role_id;
}

if (!empty($status) && in_array($status, ['active', 'inactive', 'blocked'], true)) {
    $where_clauses[] = "u.status = :status";
    $params[':status'] = $status;
}

$where_sql = 'WHERE ' . implode(' AND ', $where_clauses);

try {
    // Count total users matching criteria
    $count_sql = "
        SELECT COUNT(*) AS total
        FROM users u
        INNER JOIN roles r ON u.role_id = r.id
        {$where_sql}
    ";
    $count_stmt = $db->prepare($count_sql);
    $count_stmt->execute($params);
    $total_records = (int)$count_stmt->fetch()['total'];
    $total_pages = ceil($total_records / $per_page);

    // Fetch paginated user records
    $data_sql = "
        SELECT u.id, u.role_id, u.full_name, u.email, u.phone, u.avatar, u.status, u.created_at,
               r.role_name, mp.member_code
        FROM users u
        INNER JOIN roles r ON u.role_id = r.id
        LEFT JOIN member_profiles mp ON u.id = mp.user_id
        {$where_sql}
        ORDER BY u.id DESC
        LIMIT :limit OFFSET :offset
    ";

    $data_stmt = $db->prepare($data_sql);
    foreach ($params as $key => $val) {
        $data_stmt->bindValue($key, $val);
    }
    $data_stmt->bindValue(':limit', (int)$per_page, PDO::PARAM_INT);
    $data_stmt->bindValue(':offset', (int)$offset, PDO::PARAM_INT);
    $data_stmt->execute();
    $users = $data_stmt->fetchAll();

} catch (PDOException $e) {
    set_flash('error', 'Error retrieving user list: ' . $e->getMessage());
    $users = [];
    $total_records = 0;
    $total_pages = 0;
}

$current_user_id = (int)$_SESSION['user_id'];
$page_title = "User Management";
require_once dirname(__DIR__) . '/includes/header.php';
?>

<!-- Page Header -->
<div class="page-header">
    <div>
        <h1 class="page-title">User Management</h1>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb text-muted">
                <li class="breadcrumb-item"><a href="<?php echo BASE_URL; ?>dashboard/index.php" class="text-decoration-none">Dashboard</a></li>
                <li class="breadcrumb-item active" aria-current="page">Users</li>
            </ol>
        </nav>
    </div>
    <div>
        <a href="<?php echo BASE_URL; ?>users/add_user.php" class="btn btn-primary btn-sm px-3">
            <i class="bi bi-person-plus me-1"></i>Create New User
        </a>
    </div>
</div>

<!-- Search & Dynamic Filters Card -->
<div class="card border shadow-sm mb-4">
    <div class="card-body p-3">
        <form method="GET" action="<?php echo BASE_URL; ?>users/list_users.php" class="row g-2 align-items-center">
            <div class="col-md-4">
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-light text-muted"><i class="bi bi-search"></i></span>
                    <input type="text" name="search" class="form-control" placeholder="Search by name, email, or phone..." value="<?php echo sanitize($search); ?>">
                </div>
            </div>

            <!-- Dynamic Role Filter Dropdown -->
            <div class="col-md-3 col-lg-2">
                <select name="role_id" class="form-select form-select-sm">
                    <option value="0">All System Roles</option>
                    <?php foreach ($all_roles as $r_opt): ?>
                        <option value="<?php echo (int)$r_opt['id']; ?>" <?php echo ($role_id === (int)$r_opt['id']) ? 'selected' : ''; ?>>
                            <?php echo ucfirst(sanitize($r_opt['role_name'])); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <!-- Status Filter -->
            <div class="col-md-3 col-lg-2">
                <select name="status" class="form-select form-select-sm">
                    <option value="all" <?php echo ($status === 'all') ? 'selected' : ''; ?>>All Statuses</option>
                    <option value="active" <?php echo ($status === 'active') ? 'selected' : ''; ?>>Active</option>
                    <option value="inactive" <?php echo ($status === 'inactive') ? 'selected' : ''; ?>>Inactive</option>
                    <option value="blocked" <?php echo ($status === 'blocked') ? 'selected' : ''; ?>>Blocked</option>
                </select>
            </div>

            <div class="col-auto">
                <button type="submit" class="btn btn-secondary btn-sm px-3">Filter</button>
                <?php if (!empty($search) || $role_id > 0 || $status !== 'all'): ?>
                    <a href="<?php echo BASE_URL; ?>users/list_users.php" class="btn btn-outline-secondary btn-sm ms-1">Reset</a>
                <?php endif; ?>
            </div>

            <div class="col text-md-end text-muted small mt-2 mt-md-0">
                Found <strong><?php echo $total_records; ?></strong> account(s)
            </div>
        </form>
    </div>
</div>

<!-- Users Table -->
<div class="card border shadow-sm">
    <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
        <h5 class="card-title fw-bold mb-0 text-dark">
            <i class="bi bi-people me-2 text-muted"></i>All System Accounts Directory
        </h5>
        <?php if ($total_pages > 1): ?>
            <span class="text-muted small">Page <?php echo $page; ?> of <?php echo $total_pages; ?></span>
        <?php endif; ?>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light text-secondary small text-uppercase" style="letter-spacing: 0.05em;">
                    <tr>
                        <th class="ps-4" style="width: 70px;">ID</th>
                        <th style="min-width: 240px;">User & Email</th>
                        <th style="min-width: 130px;">Phone</th>
                        <th class="text-center" style="width: 130px;">Assigned Role</th>
                        <th class="text-center" style="width: 110px;">Status</th>
                        <th style="min-width: 120px;">Created Date</th>
                        <th class="text-end pe-4" style="width: 140px;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($users)): ?>
                        <tr>
                            <td colspan="7" class="text-center py-5 text-muted">
                                <i class="bi bi-person-x fs-1 d-block mb-2 text-secondary"></i>
                                No user accounts matched your search/filter criteria.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($users as $u): ?>
                            <?php
                                $role_badge_class = match(strtolower($u['role_name'])) {
                                    'admin'     => 'bg-dark text-white',
                                    'librarian' => 'bg-secondary bg-opacity-25 text-dark border',
                                    'member'    => 'bg-light text-muted border',
                                    default     => 'bg-info bg-opacity-10 text-dark border'
                                };

                                $status_badge = match($u['status']) {
                                    'active'   => '<span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 px-2 py-1">Active</span>',
                                    'inactive' => '<span class="badge bg-secondary bg-opacity-10 text-secondary border border-secondary border-opacity-25 px-2 py-1">Inactive</span>',
                                    'blocked'  => '<span class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25 px-2 py-1">Blocked</span>',
                                    default    => '<span class="badge bg-light text-dark border">Unknown</span>'
                                };
                            ?>
                            <tr>
                                <td class="ps-4 text-muted fw-semibold">#<?php echo (int)$u['id']; ?></td>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <img src="<?php echo get_avatar_url($u['avatar']); ?>" 
                                             alt="Avatar" 
                                             class="rounded-circle border" 
                                             style="width: 36px; height: 36px; object-fit: cover;">
                                        <div>
                                            <strong class="text-dark d-block">
                                                <?php echo sanitize($u['full_name']); ?>
                                                <?php if ((int)$u['id'] === $current_user_id): ?>
                                                    <span class="badge bg-light text-primary border small font-monospace ms-1">You</span>
                                                <?php endif; ?>
                                            </strong>
                                            <span class="text-muted small"><?php echo sanitize($u['email']); ?></span>
                                        </div>
                                    </div>
                                </td>
                                <td class="text-muted small">
                                    <?php echo !empty($u['phone']) ? sanitize($u['phone']) : '<span class="text-muted fst-italic">—</span>'; ?>
                                </td>
                                <td class="text-center">
                                    <span class="badge <?php echo $role_badge_class; ?> font-monospace text-uppercase px-2 py-1">
                                        <?php echo sanitize($u['role_name']); ?>
                                    </span>
                                </td>
                                <td class="text-center">
                                    <?php echo $status_badge; ?>
                                </td>
                                <td class="text-muted small">
                                    <?php echo date('M d, Y', strtotime($u['created_at'])); ?>
                                </td>
                                <td class="text-end pe-4">
                                    <div class="btn-group btn-group-sm">
                                        <a href="<?php echo BASE_URL; ?>users/edit_user.php?id=<?php echo (int)$u['id']; ?>" class="btn btn-outline-secondary" title="Edit User">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        <?php if ((int)$u['id'] !== $current_user_id): ?>
                                            <form action="<?php echo BASE_URL; ?>users/delete_user.php" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to permanently delete user account \'<?php echo addslashes(sanitize($u['full_name'])); ?>\'?');">
                                                <input type="hidden" name="user_id" value="<?php echo (int)$u['id']; ?>">
                                                <button type="submit" class="btn btn-outline-danger btn-sm" title="Delete User">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </form>
                                        <?php else: ?>
                                            <button class="btn btn-outline-secondary btn-sm" disabled title="Cannot delete current session account">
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

    <!-- Pagination Controls -->
    <?php if ($total_pages > 1): ?>
        <div class="card-footer bg-white d-flex justify-content-between align-items-center py-3">
            <div class="text-muted small">
                Showing <?php echo min($total_records, $offset + 1); ?> to <?php echo min($total_records, $offset + $per_page); ?> of <?php echo $total_records; ?> accounts
            </div>
            <nav aria-label="Users pagination">
                <ul class="pagination pagination-sm mb-0">
                    <li class="page-item <?php echo ($page <= 1) ? 'disabled' : ''; ?>">
                        <a class="page-link" href="<?php echo BASE_URL; ?>users/list_users.php?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>&role_id=<?php echo $role_id; ?>&status=<?php echo urlencode($status); ?>">
                            &laquo; Prev
                        </a>
                    </li>

                    <?php for ($p = 1; $p <= $total_pages; $p++): ?>
                        <li class="page-item <?php echo ($p === $page) ? 'active' : ''; ?>">
                            <a class="page-link" href="<?php echo BASE_URL; ?>users/list_users.php?page=<?php echo $p; ?>&search=<?php echo urlencode($search); ?>&role_id=<?php echo $role_id; ?>&status=<?php echo urlencode($status); ?>">
                                <?php echo $p; ?>
                            </a>
                        </li>
                    <?php endfor; ?>

                    <li class="page-item <?php echo ($page >= $total_pages) ? 'disabled' : ''; ?>">
                        <a class="page-link" href="<?php echo BASE_URL; ?>users/list_users.php?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>&role_id=<?php echo $role_id; ?>&status=<?php echo urlencode($status); ?>">
                            Next &raquo;
                        </a>
                    </li>
                </ul>
            </nav>
        </div>
    <?php endif; ?>
</div>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
