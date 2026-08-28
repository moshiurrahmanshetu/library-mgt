<?php
/**
 * Member Management - View Member Profile
 * Library Management System - Phase 3
 */

require_once dirname(__DIR__) . '/includes/auth_check.php';

// Only Admin and Librarian can view member details in this module
require_role(['admin', 'librarian']);

$user_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($user_id <= 0) {
    set_flash('error', 'Invalid member ID specified.');
    header("Location: " . BASE_URL . "members/list_members.php");
    exit;
}

$db = getDBConnection();

try {
    $stmt = $db->prepare("
        SELECT u.id AS user_id, u.full_name, u.email, u.phone, u.avatar, u.status, u.created_at, u.updated_at,
               mp.id AS profile_id, mp.member_code, mp.address, mp.membership_date
        FROM users u
        INNER JOIN roles r ON u.role_id = r.id
        LEFT JOIN member_profiles mp ON u.id = mp.user_id
        WHERE u.id = :id AND r.role_name = 'member'
        LIMIT 1
    ");
    $stmt->execute([':id' => $user_id]);
    $member = $stmt->fetch();

    if (!$member) {
        set_flash('error', 'Member account not found.');
        header("Location: " . BASE_URL . "members/list_members.php");
        exit;
    }
} catch (PDOException $e) {
    set_flash('error', 'Database error retrieving member details.');
    header("Location: " . BASE_URL . "members/list_members.php");
    exit;
}

// Fetch member's currently borrowed active loans (Phase 4)
$active_loans = [];
try {
    $borrow_stmt = $db->prepare("
        SELECT br.id, br.issue_date, br.due_date, br.fine_per_day,
               b.id AS book_id, b.title, b.accession_number
        FROM borrow_records br
        INNER JOIN books b ON br.book_id = b.id
        WHERE br.member_id = :member_id AND br.status = 'borrowed'
        ORDER BY br.due_date ASC
    ");
    $borrow_stmt->execute([':member_id' => $user_id]);
    $active_loans = $borrow_stmt->fetchAll();
} catch (PDOException $e) {
    $active_loans = [];
}

$today = date('Y-m-d');
$page_title = "Member Details: " . sanitize($member['full_name']);
require_once dirname(__DIR__) . '/includes/header.php';
?>

<!-- Page Header -->
<div class="page-header">
    <div>
        <h1 class="page-title">Member Details</h1>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb text-muted">
                <li class="breadcrumb-item"><a href="<?php echo BASE_URL; ?>dashboard/index.php" class="text-decoration-none">Dashboard</a></li>
                <li class="breadcrumb-item"><a href="<?php echo BASE_URL; ?>members/list_members.php" class="text-decoration-none">Members</a></li>
                <li class="breadcrumb-item active" aria-current="page"><?php echo sanitize($member['member_code'] ?? 'Profile'); ?></li>
            </ol>
        </nav>
    </div>
    <div class="d-flex gap-2">
        <a href="<?php echo BASE_URL; ?>members/list_members.php" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i>Back to List
        </a>
        <a href="<?php echo BASE_URL; ?>members/edit_member.php?id=<?php echo (int)$member['user_id']; ?>" class="btn btn-primary btn-sm">
            <i class="bi bi-pencil me-1"></i>Edit Member
        </a>
    </div>
</div>

<div class="row g-4">
    <!-- Left Column: Member Card Summary -->
    <div class="col-lg-4">
        <div class="card border shadow-sm text-center p-4 mb-4">
            <div class="mb-3">
                <img src="<?php echo get_avatar_url($member['avatar']); ?>" alt="Profile Avatar" class="user-avatar-lg shadow-sm">
            </div>
            
            <h4 class="fw-bold mb-1 text-dark"><?php echo sanitize($member['full_name']); ?></h4>
            <div class="font-monospace text-muted mb-2"><?php echo sanitize($member['member_code'] ?? 'MEM-UNKNOWN'); ?></div>

            <div class="d-flex justify-content-center gap-2 mb-3">
                <span class="badge rounded-pill badge-role-member">Member</span>
                <?php
                    $badge_class = match($member['status']) {
                        'active'   => 'bg-success bg-opacity-10 text-success border border-success border-opacity-25',
                        'inactive' => 'bg-secondary bg-opacity-10 text-secondary border border-secondary border-opacity-25',
                        'blocked'  => 'bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25',
                        default    => 'bg-secondary'
                    };
                ?>
                <span class="badge rounded-pill <?php echo $badge_class; ?> px-2 py-1">
                    <?php echo ucfirst(sanitize($member['status'])); ?>
                </span>
            </div>

            <!-- Quick Status Change Form -->
            <div class="border-top pt-3 text-start">
                <label class="form-label fw-semibold text-secondary small mb-2">Update Account Status</label>
                <form action="<?php echo BASE_URL; ?>members/update_status.php" method="POST" class="d-flex gap-2">
                    <input type="hidden" name="user_id" value="<?php echo (int)$member['user_id']; ?>">
                    <input type="hidden" name="return_url" value="members/view_member.php?id=<?php echo (int)$member['user_id']; ?>">
                    <select name="status" class="form-select form-select-sm">
                        <option value="active" <?php echo ($member['status'] === 'active') ? 'selected' : ''; ?>>Active</option>
                        <option value="inactive" <?php echo ($member['status'] === 'inactive') ? 'selected' : ''; ?>>Inactive</option>
                        <option value="blocked" <?php echo ($member['status'] === 'blocked') ? 'selected' : ''; ?>>Blocked</option>
                    </select>
                    <button type="submit" class="btn btn-outline-secondary btn-sm px-3" onclick="return confirm('Confirm updating member status?');">
                        Apply
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Right Column: Member Details + Phase 4/5 Placeholders -->
    <div class="col-lg-8">
        <!-- Profile Information Card -->
        <div class="card border shadow-sm mb-4">
            <div class="card-header bg-white py-3">
                <h5 class="card-title fw-bold mb-0 text-dark">
                    <i class="bi bi-person-lines-fill me-2 text-muted"></i>Membership & Contact Information
                </h5>
            </div>
            <div class="card-body p-4">
                <div class="row mb-3 pb-3 border-bottom">
                    <div class="col-sm-4 text-muted fw-semibold">Email Address</div>
                    <div class="col-sm-8 text-dark">
                        <i class="bi bi-envelope me-1 text-muted"></i><?php echo sanitize($member['email']); ?>
                    </div>
                </div>

                <div class="row mb-3 pb-3 border-bottom">
                    <div class="col-sm-4 text-muted fw-semibold">Phone Number</div>
                    <div class="col-sm-8 text-dark">
                        <?php if (!empty($member['phone'])): ?>
                            <i class="bi bi-telephone me-1 text-muted"></i><?php echo sanitize($member['phone']); ?>
                        <?php else: ?>
                            <span class="text-muted fst-italic">Not provided</span>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="row mb-3 pb-3 border-bottom">
                    <div class="col-sm-4 text-muted fw-semibold">Residential Address</div>
                    <div class="col-sm-8 text-dark">
                        <?php if (!empty($member['address'])): ?>
                            <i class="bi bi-geo-alt me-1 text-muted"></i><?php echo nl2br(sanitize($member['address'])); ?>
                        <?php else: ?>
                            <span class="text-muted fst-italic">No address on file</span>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="row mb-3 pb-3 border-bottom">
                    <div class="col-sm-4 text-muted fw-semibold">Membership Registered</div>
                    <div class="col-sm-8 text-dark">
                        <i class="bi bi-calendar3 me-1 text-muted"></i><?php echo date('F j, Y', strtotime($member['membership_date'] ?? $member['created_at'])); ?>
                    </div>
                </div>

                <div class="row">
                    <div class="col-sm-4 text-muted fw-semibold">Last Updated</div>
                    <div class="col-sm-8 text-dark">
                        <i class="bi bi-clock-history me-1 text-muted"></i><?php echo date('F j, Y, g:i A', strtotime($member['updated_at'])); ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Currently Borrowed Books Section (Phase 4 Live Query) -->
        <div class="card border shadow-sm mb-4">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h6 class="fw-bold mb-0 text-dark">
                    <i class="bi bi-journal-arrow-up me-2 text-muted"></i>Currently Borrowed Books
                </h6>
                <span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25" style="font-size: 0.7rem;">
                    <?php echo count($active_loans); ?> Active Loan(s)
                </span>
            </div>
            <div class="card-body p-0">
                <?php if (empty($active_loans)): ?>
                    <div class="p-4 text-center text-muted">
                        <i class="bi bi-journal-check fs-2 text-secondary d-block mb-1"></i>
                        <p class="mb-0 small">This member currently has no active book loans.</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light text-secondary small text-uppercase" style="font-size: 0.75rem;">
                                <tr>
                                    <th class="ps-3">Book Title</th>
                                    <th>Accession No</th>
                                    <th>Issue Date</th>
                                    <th>Due Date</th>
                                    <th>Status</th>
                                    <th class="text-end pe-3">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($active_loans as $loan): ?>
                                    <?php
                                        $dueDateObj = new DateTime($loan['due_date']);
                                        $todayObj   = new DateTime($today);
                                        $isOverdue  = ($todayObj > $dueDateObj);
                                        $lateDays   = $isOverdue ? $todayObj->diff($dueDateObj)->days : 0;
                                    ?>
                                    <tr>
                                        <td class="ps-3">
                                            <a href="<?php echo BASE_URL; ?>books/view_book.php?id=<?php echo (int)$loan['book_id']; ?>" class="text-decoration-none fw-bold text-dark">
                                                <?php echo sanitize($loan['title']); ?>
                                            </a>
                                        </td>
                                        <td>
                                            <code class="text-dark"><?php echo sanitize($loan['accession_number']); ?></code>
                                        </td>
                                        <td class="text-muted small">
                                            <?php echo date('M d, Y', strtotime($loan['issue_date'])); ?>
                                        </td>
                                        <td class="small <?php echo ($isOverdue) ? 'text-danger fw-bold' : 'text-dark'; ?>">
                                            <?php echo date('M d, Y', strtotime($loan['due_date'])); ?>
                                        </td>
                                        <td>
                                            <?php if ($isOverdue): ?>
                                                <span class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25">
                                                    Overdue (<?php echo $lateDays; ?>d)
                                                </span>
                                            <?php else: ?>
                                                <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25">
                                                    On Time
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-end pe-3">
                                            <a href="<?php echo BASE_URL; ?>borrow/return_book.php?record_id=<?php echo (int)$loan['id']; ?>" class="btn btn-outline-primary btn-sm py-0 px-2" style="font-size: 0.75rem;">
                                                Return
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Placeholder Section 2: Fine Due & Payment History (Phase 5) -->
        <div class="card border shadow-sm">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h6 class="fw-bold mb-0 text-dark">
                    <i class="bi bi-cash-stack me-2 text-muted"></i>Fines & Payment History
                </h6>
                <span class="badge bg-secondary bg-opacity-25 text-secondary border border-secondary border-opacity-25" style="font-size: 0.7rem;">Phase 5 Finances</span>
            </div>
            <div class="card-body p-4 text-center text-muted py-4">
                <i class="bi bi-check-circle fs-2 text-success d-block mb-2"></i>
                <p class="mb-0 small">No fine balance recorded. Automated fine calculations and payment tracking will be available in Phase 5 (Fine Management).</p>
            </div>
        </div>
    </div>
</div>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
