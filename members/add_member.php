<?php
/**
 * Member Management - Add Member
 * Library Management System - Phase 3
 */

require_once dirname(__DIR__) . '/includes/auth_check.php';

// Only Admin and Librarian can add members
require_role(['admin', 'librarian']);

$db = getDBConnection();
$errors = [];

// Compute next suggested Member Code
try {
    $code_stmt = $db->query("SELECT member_code FROM member_profiles ORDER BY id DESC LIMIT 1");
    $last_code = $code_stmt->fetchColumn();
    $next_num = 1;
    if ($last_code && preg_match('/MEM-(\d+)/', $last_code, $matches)) {
        $next_num = (int)$matches[1] + 1;
    }
    $suggested_code = sprintf("MEM-%04d", $next_num);
} catch (PDOException $e) {
    $suggested_code = "MEM-0001";
}

$form_data = [
    'full_name'       => '',
    'email'           => '',
    'phone'           => '',
    'address'         => '',
    'membership_date' => date('Y-m-d')
];

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name        = isset($_POST['full_name']) ? trim($_POST['full_name']) : '';
    $email            = isset($_POST['email']) ? trim($_POST['email']) : '';
    $phone            = isset($_POST['phone']) ? trim($_POST['phone']) : '';
    $password         = isset($_POST['password']) ? $_POST['password'] : '';
    $address          = isset($_POST['address']) ? trim($_POST['address']) : '';
    $membership_date  = !empty($_POST['membership_date']) ? trim($_POST['membership_date']) : date('Y-m-d');

    $form_data = [
        'full_name'       => $full_name,
        'email'           => $email,
        'phone'           => $phone,
        'address'         => $address,
        'membership_date' => $membership_date
    ];

    // Server-side validation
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
        $errors[] = 'Phone number must not exceed 30 characters.';
    }

    if (empty($password)) {
        $errors[] = 'Password is required.';
    } elseif (strlen($password) < 6) {
        $errors[] = 'Password must be at least 6 characters long.';
    }

    if (empty($errors)) {
        try {
            // Check for duplicate email in users table
            $email_check = $db->prepare("SELECT id FROM users WHERE email = :email LIMIT 1");
            $email_check->execute([':email' => $email]);
            if ($email_check->fetch()) {
                $errors[] = 'An account with this email address already exists.';
            } else {
                // Fetch the 'member' role ID
                $role_stmt = $db->prepare("SELECT id FROM roles WHERE role_name = 'member' LIMIT 1");
                $role_stmt->execute();
                $role = $role_stmt->fetch();
                $member_role_id = $role ? (int)$role['id'] : 3;

                // Secure password hash
                $hashed_password = password_hash($password, PASSWORD_BCRYPT);
                $default_avatar = 'assets/images/default-avatar.svg';

                // =============================================================
                // Atomic Database Transaction (users + member_profiles)
                // =============================================================
                $db->beginTransaction();

                // 1. Insert into `users` table
                $insert_user = $db->prepare("
                    INSERT INTO users (full_name, email, phone, password, role_id, avatar, status)
                    VALUES (:name, :email, :phone, :password, :role_id, :avatar, 'active')
                ");
                $insert_user->execute([
                    ':name'     => $full_name,
                    ':email'    => $email,
                    ':phone'    => !empty($phone) ? $phone : null,
                    ':password' => $hashed_password,
                    ':role_id'  => $member_role_id,
                    ':avatar'   => $default_avatar
                ]);

                $new_user_id = (int)$db->lastInsertId();

                // Re-calculate unique member_code within transaction
                $latest_code_stmt = $db->query("SELECT member_code FROM member_profiles ORDER BY id DESC LIMIT 1");
                $latest_code = $latest_code_stmt->fetchColumn();
                $seq_num = 1;
                if ($latest_code && preg_match('/MEM-(\d+)/', $latest_code, $m)) {
                    $seq_num = (int)$m[1] + 1;
                }
                $final_member_code = sprintf("MEM-%04d", $seq_num);

                // 2. Insert into `member_profiles` table
                $insert_profile = $db->prepare("
                    INSERT INTO member_profiles (user_id, member_code, address, membership_date)
                    VALUES (:user_id, :code, :address, :membership_date)
                ");
                $insert_profile->execute([
                    ':user_id'         => $new_user_id,
                    ':code'            => $final_member_code,
                    ':address'         => !empty($address) ? $address : null,
                    ':membership_date' => $membership_date
                ]);

                // Commit transaction
                $db->commit();

                set_flash('success', "Member '" . sanitize($full_name) . "' ({$final_member_code}) has been created successfully.");
                header("Location: " . BASE_URL . "members/list_members.php");
                exit;
            }
        } catch (Exception $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            $errors[] = 'A database error occurred while creating the member profile: ' . $e->getMessage();
        }
    }
}

$page_title = "Add New Member";
require_once dirname(__DIR__) . '/includes/header.php';
?>

<!-- Page Header -->
<div class="page-header">
    <div>
        <h1 class="page-title">Add New Member</h1>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb text-muted">
                <li class="breadcrumb-item"><a href="<?php echo BASE_URL; ?>dashboard/index.php" class="text-decoration-none">Dashboard</a></li>
                <li class="breadcrumb-item"><a href="<?php echo BASE_URL; ?>members/list_members.php" class="text-decoration-none">Members</a></li>
                <li class="breadcrumb-item active" aria-current="page">Add Member</li>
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
                    <i class="bi bi-person-plus-fill me-2 text-muted"></i>Member Account & Profile Information
                </h5>
                <span class="badge bg-light text-dark border">Suggested Code: <strong><?php echo $suggested_code; ?></strong></span>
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

                <form action="<?php echo BASE_URL; ?>members/add_member.php" method="POST" class="needs-validation" novalidate>
                    <!-- Account Credentials Section -->
                    <h6 class="text-secondary fw-bold text-uppercase mb-3" style="font-size: 0.75rem; letter-spacing: 0.05em;">Account Credentials</h6>
                    
                    <div class="row mb-3">
                        <div class="col-md-6 mb-3 mb-md-0">
                            <label for="full_name" class="form-label fw-semibold text-secondary small">Full Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="full_name" name="full_name" placeholder="e.g. Alexander Hamilton" value="<?php echo sanitize($form_data['full_name']); ?>" required minlength="2" maxlength="100" autofocus>
                            <div class="invalid-feedback">Full name is required (2-100 characters).</div>
                        </div>
                        <div class="col-md-6">
                            <label for="email" class="form-label fw-semibold text-secondary small">Email Address <span class="text-danger">*</span></label>
                            <input type="email" class="form-control" id="email" name="email" placeholder="alexander@example.com" value="<?php echo sanitize($form_data['email']); ?>" required>
                            <div class="invalid-feedback">A valid email address is required.</div>
                        </div>
                    </div>

                    <div class="row mb-4">
                        <div class="col-md-6 mb-3 mb-md-0">
                            <label for="phone" class="form-label fw-semibold text-secondary small">Phone Number</label>
                            <input type="tel" class="form-control" id="phone" name="phone" placeholder="+1 (555) 000-0000" value="<?php echo sanitize($form_data['phone']); ?>" maxlength="30">
                        </div>
                        <div class="col-md-6">
                            <label for="password" class="form-label fw-semibold text-secondary small">Initial Password <span class="text-danger">*</span></label>
                            <input type="password" class="form-control" id="password" name="password" placeholder="Minimum 6 characters" required minlength="6">
                            <div class="invalid-feedback">Password is required (min 6 characters).</div>
                        </div>
                    </div>

                    <!-- Library Membership Details Section -->
                    <h6 class="text-secondary fw-bold text-uppercase mb-3 pt-3 border-top" style="font-size: 0.75rem; letter-spacing: 0.05em;">Membership Information</h6>

                    <div class="row mb-3">
                        <div class="col-md-6 mb-3 mb-md-0">
                            <label for="membership_date" class="form-label fw-semibold text-secondary small">Membership Date <span class="text-danger">*</span></label>
                            <input type="date" class="form-control" id="membership_date" name="membership_date" value="<?php echo sanitize($form_data['membership_date']); ?>" required>
                            <div class="invalid-feedback">Membership date is required.</div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold text-secondary small">Assigned Role</label>
                            <input type="text" class="form-control bg-light" value="Member" readonly disabled>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label for="address" class="form-label fw-semibold text-secondary small">Residential Address</label>
                        <textarea class="form-control" id="address" name="address" rows="3" placeholder="Street address, city, state, zip code..."><?php echo sanitize($form_data['address']); ?></textarea>
                    </div>

                    <div class="d-flex justify-content-end gap-2 pt-3 border-top">
                        <a href="<?php echo BASE_URL; ?>members/list_members.php" class="btn btn-outline-secondary">
                            Cancel
                        </a>
                        <button type="submit" class="btn btn-primary px-4">
                            <i class="bi bi-check2-circle me-1"></i>Register Member
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
