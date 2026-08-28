<?php
/**
 * Member Management - List & Search Members
 * Library Management System - Phase 3
 */

require_once dirname(__DIR__) . '/includes/auth_check.php';

// Only Admin and Librarian can access member management
require_role(['admin', 'librarian']);

// Search & Filter parameters
$search    = isset($_GET['search']) ? trim($_GET['search']) : '';
$status    = isset($_GET['status']) ? trim($_GET['status']) : '';
$page      = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$per_page  = 10;
$offset    = ($page - 1) * $per_page;

$db = getDBConnection();

// Build Dynamic SQL Query
$where_clauses = ["u.role_id = (SELECT id FROM roles WHERE role_name = 'member' LIMIT 1)"];
$params = [];

if (!empty($search)) {
    $where_clauses[] = "(u.full_name LIKE :s1 OR u.email LIKE :s2 OR u.phone LIKE :s3 OR mp.member_code LIKE :s4)";
    $term = '%' . $search . '%';
    $params[':s1'] = $term;
    $params[':s2'] = $term;
    $params[':s3'] = $term;
    $params[':s4'] = $term;
}

if (!empty($status) && in_array($status, ['active', 'inactive', 'blocked'], true)) {
    $where_clauses[] = "u.status = :status";
    $params[':status'] = $status;
}

$where_sql = 'WHERE ' . implode(' AND ', $where_clauses);

try {
    // Count total matching members for pagination
    $count_sql = "
        SELECT COUNT(*) AS total 
        FROM users u 
        INNER JOIN member_profiles mp ON u.id = mp.user_id 
        {$where_sql}
    ";
    $count_stmt = $db->prepare($count_sql);
    foreach ($params as $key => $val) {
        $count_stmt->bindValue($key, $val);
    }
    $count_stmt->execute();
    $total_members = (int)$count_stmt->fetch()['total'];
    $total_pages = ceil($total_members / $per_page);

    // Fetch paginated member rows
    $data_sql = "
        SELECT u.id AS user_id, u.full_name, u.email, u.phone, u.avatar, u.status, u.created_at,
               mp.id AS profile_id, mp.member_code, mp.address, mp.membership_date
        FROM users u
        INNER JOIN member_profiles mp ON u.id = mp.user_id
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
    $members = $data_stmt->fetchAll();

} catch (PDOException $e) {
    set_flash('error', 'Error retrieving members list.');
    $members = [];
    $total_members = 0;
    $total_pages = 0;
}

$page_title = "Member Management";
require_once dirname(__DIR__) . '/includes/header.php';
?>

<!-- Page Header -->
<div class="page-header">
    <div>
        <h1 class="page-title">Member Management</h1>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb text-muted">
                <li class="breadcrumb-item"><a href="<?php echo BASE_URL; ?>dashboard/index.php" class="text-decoration-none">Dashboard</a></li>
                <li class="breadcrumb-item active" aria-current="page">Members</li>
            </ol>
        </nav>
    </div>
    <div>
        <a href="<?php echo BASE_URL; ?>members/add_member.php" class="btn btn-primary btn-sm px-3">
            <i class="bi bi-person-plus-fill me-1"></i>Add New Member
        </a>
    </div>
</div>

<!-- Search & Filter Card -->
<div class="card border shadow-sm mb-4">
    <div class="card-body p-3">
        <form method="GET" action="<?php echo BASE_URL; ?>members/list_members.php" class="row g-2 align-items-center">
            <div class="col-md-5">
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-light text-muted"><i class="bi bi-search"></i></span>
                    <input type="text" name="search" class="form-control" placeholder="Search by name, email, phone, or member code..." value="<?php echo sanitize($search); ?>">
                </div>
            </div>
            
            <div class="col-md-3 col-lg-2">
                <select name="status" class="form-select form-select-sm">
                    <option value="">All Statuses</option>
                    <option value="active" <?php echo ($status === 'active') ? 'selected' : ''; ?>>Active</option>
                    <option value="inactive" <?php echo ($status === 'inactive') ? 'selected' : ''; ?>>Inactive</option>
                    <option value="blocked" <?php echo ($status === 'blocked') ? 'selected' : ''; ?>>Blocked</option>
                </select>
            </div>

            <div class="col-auto">
                <button type="submit" class="btn btn-secondary btn-sm px-3">Filter</button>
                <?php if (!empty($search) || !empty($status)): ?>
                    <a href="<?php echo BASE_URL; ?>members/list_members.php" class="btn btn-outline-secondary btn-sm ms-1">Reset</a>
                <?php endif; ?>
            </div>

            <div class="col text-md-end text-muted small mt-2 mt-md-0">
                Found <strong><?php echo $total_members; ?></strong> registered member(s)
            </div>
        </form>
    </div>
</div>

<!-- Members Table Card -->
<div class="card border shadow-sm">
    <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
        <h5 class="card-title fw-bold mb-0 text-dark">
            <i class="bi bi-people me-2 text-muted"></i>Registered Library Members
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
                        <th class="ps-4" style="width: 140px;">Member Code</th>
                        <th style="min-width: 220px;">Member Name & Email</th>
                        <th style="min-width: 140px;">Phone</th>
                        <th style="min-width: 140px;">Membership Date</th>
                        <th class="text-center" style="width: 110px;">Status</th>
                        <th class="text-end pe-4" style="width: 160px;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($members)): ?>
                        <tr>
                            <td colspan="6" class="text-center py-5 text-muted">
                                <i class="bi bi-person-x fs-1 d-block mb-2 text-secondary"></i>
                                <?php if (!empty($search) || !empty($status)): ?>
                                    No members matched your search criteria.
                                <?php else: ?>
                                    No library members registered yet.
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($members as $mem): ?>
                            <tr>
                                <td class="ps-4">
                                    <code class="text-dark fw-bold"><?php echo sanitize($mem['member_code']); ?></code>
                                </td>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <img src="<?php echo get_avatar_url($mem['avatar']); ?>" alt="Avatar" class="user-avatar-sm flex-shrink-0">
                                        <div class="overflow-hidden">
                                            <a href="<?php echo BASE_URL; ?>members/view_member.php?id=<?php echo (int)$mem['user_id']; ?>" class="text-decoration-none fw-bold text-dark d-block text-truncate">
                                                <?php echo sanitize($mem['full_name']); ?>
                                            </a>
                                            <span class="text-muted small"><?php echo sanitize($mem['email']); ?></span>
                                        </div>
                                    </div>
                                </td>
                                <td class="text-muted small">
                                    <?php if (!empty($mem['phone'])): ?>
                                        <i class="bi bi-telephone me-1 text-secondary"></i><?php echo sanitize($mem['phone']); ?>
                                    <?php else: ?>
                                        <span class="fst-italic text-secondary">Not provided</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-muted small">
                                    <i class="bi bi-calendar-event me-1 text-secondary"></i><?php echo date('M d, Y', strtotime($mem['membership_date'])); ?>
                                </td>
                                <td class="text-center">
                                    <?php
                                        $badge_class = match($mem['status']) {
                                            'active'   => 'bg-success bg-opacity-10 text-success border border-success border-opacity-25',
                                            'inactive' => 'bg-secondary bg-opacity-10 text-secondary border border-secondary border-opacity-25',
                                            'blocked'  => 'bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25',
                                            default    => 'bg-secondary'
                                        };
                                    ?>
                                    <span class="badge rounded-pill <?php echo $badge_class; ?> px-2 py-1">
                                        <?php echo ucfirst(sanitize($mem['status'])); ?>
                                    </span>
                                </td>
                                <td class="text-end pe-4">
                                    <div class="btn-group btn-group-sm">
                                        <a href="<?php echo BASE_URL; ?>members/view_member.php?id=<?php echo (int)$mem['user_id']; ?>" class="btn btn-outline-primary" title="View Member Profile">
                                            <i class="bi bi-eye"></i>
                                        </a>
                                        <a href="<?php echo BASE_URL; ?>members/edit_member.php?id=<?php echo (int)$mem['user_id']; ?>" class="btn btn-outline-secondary" title="Edit Member">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        
                                        <!-- Quick Status Dropdown -->
                                        <button type="button" class="btn btn-outline-secondary dropdown-toggle dropdown-toggle-split" data-bs-toggle="dropdown" aria-expanded="false" title="Change Status">
                                            <span class="visually-hidden">Toggle Status</span>
                                        </button>
                                        <ul class="dropdown-menu dropdown-menu-end shadow-sm small">
                                            <li class="dropdown-header text-uppercase" style="font-size: 0.65rem;">Change Status</li>
                                            <?php if ($mem['status'] !== 'active'): ?>
                                                <li>
                                                    <form action="<?php echo BASE_URL; ?>members/update_status.php" method="POST" onsubmit="return confirm('Activate member account \'<?php echo addslashes(sanitize($mem['full_name'])); ?>\'?');">
                                                        <input type="hidden" name="user_id" value="<?php echo (int)$mem['user_id']; ?>">
                                                        <input type="hidden" name="status" value="active">
                                                        <button type="submit" class="dropdown-item text-success py-1">
                                                            <i class="bi bi-check-circle me-1"></i>Set to Active
                                                        </button>
                                                    </form>
                                                </li>
                                            <?php endif; ?>
                                            <?php if ($mem['status'] !== 'inactive'): ?>
                                                <li>
                                                    <form action="<?php echo BASE_URL; ?>members/update_status.php" method="POST" onsubmit="return confirm('Set member account \'<?php echo addslashes(sanitize($mem['full_name'])); ?>\' to Inactive?');">
                                                        <input type="hidden" name="user_id" value="<?php echo (int)$mem['user_id']; ?>">
                                                        <input type="hidden" name="status" value="inactive">
                                                        <button type="submit" class="dropdown-item text-warning py-1">
                                                            <i class="bi bi-pause-circle me-1"></i>Set to Inactive
                                                        </button>
                                                    </form>
                                                </li>
                                            <?php endif; ?>
                                            <?php if ($mem['status'] !== 'blocked'): ?>
                                                <li>
                                                    <form action="<?php echo BASE_URL; ?>members/update_status.php" method="POST" onsubmit="return confirm('Suspend/Block member account \'<?php echo addslashes(sanitize($mem['full_name'])); ?>\'?');">
                                                        <input type="hidden" name="user_id" value="<?php echo (int)$mem['user_id']; ?>">
                                                        <input type="hidden" name="status" value="blocked">
                                                        <button type="submit" class="dropdown-item text-danger py-1">
                                                            <i class="bi bi-slash-circle me-1"></i>Block Account
                                                        </button>
                                                    </form>
                                                </li>
                                            <?php endif; ?>
                                        </ul>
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
                Showing <?php echo min($total_members, $offset + 1); ?> to <?php echo min($total_members, $offset + $per_page); ?> of <?php echo $total_members; ?> members
            </div>
            <nav aria-label="Members pagination">
                <ul class="pagination pagination-sm mb-0">
                    <li class="page-item <?php echo ($page <= 1) ? 'disabled' : ''; ?>">
                        <a class="page-link" href="<?php echo BASE_URL; ?>members/list_members.php?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo urlencode($status); ?>">
                            &laquo; Prev
                        </a>
                    </li>

                    <?php for ($p = 1; $p <= $total_pages; $p++): ?>
                        <li class="page-item <?php echo ($p === $page) ? 'active' : ''; ?>">
                            <a class="page-link" href="<?php echo BASE_URL; ?>members/list_members.php?page=<?php echo $p; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo urlencode($status); ?>">
                                <?php echo $p; ?>
                            </a>
                        </li>
                    <?php endfor; ?>

                    <li class="page-item <?php echo ($page >= $total_pages) ? 'disabled' : ''; ?>">
                        <a class="page-link" href="<?php echo BASE_URL; ?>members/list_members.php?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo urlencode($status); ?>">
                            Next &raquo;
                        </a>
                    </li>
                </ul>
            </nav>
        </div>
    <?php endif; ?>
</div>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
