<?php
/**
 * Member Management - Edit Member
 * Library Management System - Phase 3
 */

require_once dirname(__DIR__) . '/includes/auth_check.php';

// Only Admin and Librarian can edit members
require_role(['admin', 'librarian']);

$user_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$errors = [];

if ($user_id <= 0) {
    set_flash('error', 'Invalid member ID specified.');
    header("Location: " . BASE_URL . "members/list_members.php");
    exit;
}

$db = getDBConnection();

// Fetch existing member details joining users and member_profiles
try {
    $stmt = $db->prepare("
        SELECT u.id AS user_id, u.full_name, u.email, u.phone, u.status, u.role_id,
               mp.id AS profile_id, mp.member_code, mp.address, mp.membership_date,
               r.role_name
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

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = isset($_POST['full_name']) ? trim($_POST['full_name']) : '';
    $email     = isset($_POST['email']) ? trim($_POST['email']) : '';
    $phone     = isset($_POST['phone']) ? trim($_POST['phone']) : '';
    $address   = isset($_POST['address']) ? trim($_POST['address']) : '';
    $status    = isset($_POST['status']) ? trim($_POST['status']) : 'active';

    // Validation
    if (empty($full_name)) {
        $errors[] = 'Full name is required.';
    } elseif (strlen($full_name) < 2 || strlen($full_name) > 100) {
        $errors[] = 'Full name must be between 2 and 100 characters.';
    }

    if (empty($email)) {
        $errors[] = 'Email address is required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please provide a valid email address.';
    }

    if (!empty($phone) && strlen($phone) > 30) {
        $errors[] = 'Phone number cannot exceed 30 characters.';
    }

    if (!in_array($status, ['active', 'inactive', 'blocked'], true)) {
        $errors[] = 'Invalid account status selected.';
    }

    if (empty($errors)) {
        try {
            // Check for duplicate email excluding current user
            $email_check = $db->prepare("SELECT id FROM users WHERE email = :email AND id != :id LIMIT 1");
            $email_check->execute([':email' => $email, ':id' => $user_id]);
            if ($email_check->fetch()) {
                $errors[] = 'Another account is already using this email address.';
            } else {
                $db->beginTransaction();

                // 1. Update `users` table
                $upd_user = $db->prepare("
                    UPDATE users 
                    SET full_name = :full_name, email = :email, phone = :phone, status = :status
                    WHERE id = :id
                ");
                $upd_user->execute([
                    ':full_name' => $full_name,
                    ':email'     => $email,
                    ':phone'     => !empty($phone) ? $phone : null,
                    ':status'    => $status,
                    ':id'        => $user_id
                ]);

                // 2. Update or insert `member_profiles` table
                if (!empty($member['profile_id'])) {
                    $upd_profile = $db->prepare("
                        UPDATE member_profiles 
                        SET address = :address 
                        WHERE user_id = :id
                    ");
                    $upd_profile->execute([
                        ':address' => !empty($address) ? $address : null,
                        ':id'      => $user_id
                    ]);
                } else {
                    // In case a member profile record was missing, create one
                    $code_stmt = $db->query("SELECT member_code FROM member_profiles ORDER BY id DESC LIMIT 1");
                    $last_code = $code_stmt->fetchColumn();
                    $seq_num = 1;
                    if ($last_code && preg_match('/MEM-(\d+)/', $last_code, $m)) {
                        $seq_num = (int)$m[1] + 1;
                    }
                    $gen_code = sprintf("MEM-%04d", $seq_num);

                    $ins_profile = $db->prepare("
                        INSERT INTO member_profiles (user_id, member_code, address, membership_date)
                        VALUES (:user_id, :code, :address, :date)
                    ");
                    $ins_profile->execute([
                        ':user_id' => $user_id,
                        ':code'    => $gen_code,
                        ':address' => !empty($address) ? $address : null,
                        ':date'    => date('Y-m-d')
                    ]);
                }

                $db->commit();

                set_flash('success', "Member details for '" . sanitize($full_name) . "' updated successfully.");
                header("Location: " . BASE_URL . "members/list_members.php");
                exit;
            }
        } catch (Exception $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            $errors[] = 'A database error occurred while updating the member profile.';
        }
    }

    // Preserve updated values on validation error
    $member['full_name'] = $full_name;
    $member['email']     = $email;
    $member['phone']     = $phone;
    $member['address']   = $address;
    $member['status']    = $status;
}

$page_title = "Edit Member";
require_once dirname(__DIR__) . '/includes/header.php';
?>

<!-- Page Header -->
<div class="page-header">
    <div>
        <h1 class="page-title">Edit Member</h1>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb text-muted">
                <li class="breadcrumb-item"><a href="<?php echo BASE_URL; ?>dashboard/index.php" class="text-decoration-none">Dashboard</a></li>
                <li class="breadcrumb-item"><a href="<?php echo BASE_URL; ?>members/list_members.php" class="text-decoration-none">Members</a></li>
                <li class="breadcrumb-item active" aria-current="page">Edit Member</li>
            </ol>
        </nav>
    </div>
    <div>
        <a href="<?php echo BASE_URL; ?>members/list_members.php" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i>Back to Members
        </a>
    </div>
</div>

<div class="row justify-content-center">
    <div class="col-lg-9">
        <div class="card border shadow-sm">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h5 class="card-title fw-bold mb-0 text-dark">
                    <i class="bi bi-person-gear me-2 text-muted"></i>Modify Member Account & Profile
                </h5>
                <span class="badge bg-dark text-white font-monospace"><?php echo sanitize($member['member_code'] ?? 'N/A'); ?></span>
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

                <form action="<?php echo BASE_URL; ?>members/edit_member.php?id=<?php echo $user_id; ?>" method="POST" class="needs-validation" novalidate>
                    <!-- Account Details -->
                    <h6 class="text-secondary fw-bold text-uppercase mb-3" style="font-size: 0.75rem; letter-spacing: 0.05em;">Personal & Account Info</h6>

                    <div class="row mb-3">
                        <div class="col-md-6 mb-3 mb-md-0">
                            <label for="full_name" class="form-label fw-semibold text-secondary small">Full Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="full_name" name="full_name" value="<?php echo sanitize($member['full_name']); ?>" required minlength="2" maxlength="100">
                            <div class="invalid-feedback">Full name is required (2-100 characters).</div>
                        </div>
                        <div class="col-md-6">
                            <label for="email" class="form-label fw-semibold text-secondary small">Email Address <span class="text-danger">*</span></label>
                            <input type="email" class="form-control" id="email" name="email" value="<?php echo sanitize($member['email']); ?>" required>
                            <div class="invalid-feedback">A valid email address is required.</div>
                        </div>
                    </div>

                    <div class="row mb-4">
                        <div class="col-md-6 mb-3 mb-md-0">
                            <label for="phone" class="form-label fw-semibold text-secondary small">Phone Number</label>
                            <input type="tel" class="form-control" id="phone" name="phone" value="<?php echo sanitize($member['phone']); ?>" maxlength="30">
                        </div>
                        <div class="col-md-6">
                            <label for="status" class="form-label fw-semibold text-secondary small">Account Status <span class="text-danger">*</span></label>
                            <select class="form-select" id="status" name="status" required>
                                <option value="active" <?php echo ($member['status'] === 'active') ? 'selected' : ''; ?>>Active (Can log in & borrow)</option>
                                <option value="inactive" <?php echo ($member['status'] === 'inactive') ? 'selected' : ''; ?>>Inactive (Access paused)</option>
                                <option value="blocked" <?php echo ($member['status'] === 'blocked') ? 'selected' : ''; ?>>Blocked / Suspended (Access denied)</option>
                            </select>
                        </div>
                    </div>

                    <!-- Membership Details (Read-only metadata + editable address) -->
                    <h6 class="text-secondary fw-bold text-uppercase mb-3 pt-3 border-top" style="font-size: 0.75rem; letter-spacing: 0.05em;">Membership Metadata</h6>

                    <div class="row mb-3">
                        <div class="col-md-6 mb-3 mb-md-0">
                            <label class="form-label fw-semibold text-secondary small">Member Code (Read-Only)</label>
                            <input type="text" class="form-control bg-light font-monospace text-dark fw-bold" value="<?php echo sanitize($member['member_code'] ?? 'N/A'); ?>" readonly disabled>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold text-secondary small">Membership Date (Read-Only)</label>
                            <input type="text" class="form-control bg-light" value="<?php echo date('F j, Y', strtotime($member['membership_date'] ?? 'now')); ?>" readonly disabled>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label for="address" class="form-label fw-semibold text-secondary small">Residential Address</label>
                        <textarea class="form-control" id="address" name="address" rows="3"><?php echo sanitize($member['address']); ?></textarea>
                    </div>

                    <div class="d-flex justify-content-end gap-2 pt-3 border-top">
                        <a href="<?php echo BASE_URL; ?>members/list_members.php" class="btn btn-outline-secondary">
                            Cancel
                        </a>
                        <button type="submit" class="btn btn-primary px-4">
                            <i class="bi bi-check2-circle me-1"></i>Save Changes
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
