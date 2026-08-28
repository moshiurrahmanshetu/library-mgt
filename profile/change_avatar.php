<?php
/**
 * Change / Upload Profile Avatar
 * Library Management System - Phase 1
 */

require_once dirname(__DIR__) . '/includes/auth_check.php';

// Enforce authentication
require_login();

$user_id = $_SESSION['user_id'];
$errors = [];

$db = getDBConnection();

// Fetch current avatar from DB
try {
    $stmt = $db->prepare("SELECT id, avatar FROM users WHERE id = :id LIMIT 1");
    $stmt->execute([':id' => $user_id]);
    $user = $stmt->fetch();
    $current_avatar = $user ? $user['avatar'] : 'assets/images/default-avatar.svg';
} catch (PDOException $e) {
    $current_avatar = 'assets/images/default-avatar.svg';
}

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Check if user clicked "Reset to Default"
    if (isset($_POST['reset_default'])) {
        // If current avatar is not default, delete physical file
        if ($current_avatar !== 'assets/images/default-avatar.svg' && !empty($current_avatar)) {
            $old_file_path = ROOT_PATH . str_replace('/', DIRECTORY_SEPARATOR, $current_avatar);
            if (file_exists($old_file_path) && is_file($old_file_path)) {
                @unlink($old_file_path);
            }
        }

        $default_avatar = 'assets/images/default-avatar.svg';
        $update_stmt = $db->prepare("UPDATE users SET avatar = :avatar WHERE id = :id");
        $update_stmt->execute([':avatar' => $default_avatar, ':id' => $user_id]);

        $_SESSION['avatar'] = $default_avatar;
        set_flash('success', 'Profile avatar reset to default image.');
        header("Location: " . BASE_URL . "profile/view_profile.php");
        exit;
    }

    // Handle Image Upload
    if (!isset($_FILES['avatar']) || $_FILES['avatar']['error'] === UPLOAD_ERR_NO_FILE) {
        $errors[] = 'Please select an image file to upload.';
    } else {
        $file = $_FILES['avatar'];

        // Check upload error code
        if ($file['error'] !== UPLOAD_ERR_OK) {
            $errors[] = 'An error occurred during file upload (Error Code: ' . $file['error'] . ').';
        } else {
            // Check file size (2MB max = 2,097,152 bytes)
            $max_size = 2 * 1024 * 1024;
            if ($file['size'] > $max_size) {
                $errors[] = 'The uploaded file exceeds the 2MB size limit. Please choose a smaller image.';
            }

            // Real MIME Type check using finfo
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mime_type = finfo_file($finfo, $file['tmp_name']);
            finfo_close($finfo);

            $allowed_mimes = [
                'image/jpeg' => 'jpg',
                'image/png'  => 'png',
                'image/webp' => 'webp'
            ];

            if (!array_key_exists($mime_type, $allowed_mimes)) {
                $errors[] = 'Invalid file type (' . htmlspecialchars($mime_type) . '). Only JPG, PNG, and WebP images are permitted.';
            }

            // Check extension
            $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
                $errors[] = 'Invalid file extension. Allowed extensions are .jpg, .jpeg, .png, .webp.';
            }

            // If valid, save file
            if (empty($errors)) {
                $target_dir = ROOT_PATH . 'assets' . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'avatars' . DIRECTORY_SEPARATOR;
                
                if (!is_dir($target_dir)) {
                    mkdir($target_dir, 0755, true);
                }

                // Generate secure unique filename
                $clean_ext = $allowed_mimes[$mime_type];
                $new_filename = 'avatar_' . $user_id . '_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $clean_ext;
                $target_path = $target_dir . $new_filename;
                $db_relative_path = 'assets/uploads/avatars/' . $new_filename;

                if (move_uploaded_file($file['tmp_name'], $target_path)) {
                    // Delete previous avatar file if not default
                    if ($current_avatar !== 'assets/images/default-avatar.svg' && !empty($current_avatar)) {
                        $old_file_path = ROOT_PATH . str_replace('/', DIRECTORY_SEPARATOR, $current_avatar);
                        if (file_exists($old_file_path) && is_file($old_file_path)) {
                            @unlink($old_file_path);
                        }
                    }

                    // Update DB
                    $update_stmt = $db->prepare("UPDATE users SET avatar = :avatar WHERE id = :id");
                    $update_stmt->execute([
                        ':avatar' => $db_relative_path,
                        ':id'     => $user_id
                    ]);

                    // Update session
                    $_SESSION['avatar'] = $db_relative_path;

                    set_flash('success', 'Profile avatar updated successfully!');
                    header("Location: " . BASE_URL . "profile/view_profile.php");
                    exit;
                } else {
                    $errors[] = 'Failed to move the uploaded file. Please check folder permissions.';
                }
            }
        }
    }
}

$page_title = "Change Avatar";
require_once dirname(__DIR__) . '/includes/header.php';
?>

<!-- Page Header -->
<div class="page-header">
    <div>
        <h1 class="page-title">Change Avatar</h1>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb text-muted">
                <li class="breadcrumb-item"><a href="<?php echo BASE_URL; ?>dashboard/index.php" class="text-decoration-none">Dashboard</a></li>
                <li class="breadcrumb-item"><a href="<?php echo BASE_URL; ?>profile/view_profile.php" class="text-decoration-none">Profile</a></li>
                <li class="breadcrumb-item active" aria-current="page">Change Avatar</li>
            </ol>
        </nav>
    </div>
    <div>
        <a href="<?php echo BASE_URL; ?>profile/view_profile.php" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i>Back to Profile
        </a>
    </div>
</div>

<div class="row justify-content-center">
    <div class="col-lg-6">
        <div class="card border shadow-sm">
            <div class="card-header bg-white py-3">
                <h5 class="card-title fw-bold mb-0 text-dark">
                    <i class="bi bi-image me-2 text-muted"></i>Update Profile Picture
                </h5>
            </div>
            <div class="card-body p-4">
                <!-- Errors Notification -->
                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger alert-dismissible fade show mb-4" role="alert">
                        <div class="fw-bold mb-1"><i class="bi bi-exclamation-octagon-fill me-2"></i>Upload Error:</div>
                        <ul class="mb-0 ps-3 small">
                            <?php foreach ($errors as $error): ?>
                                <li><?php echo sanitize($error); ?></li>
                            <?php endforeach; ?>
                        </ul>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endif; ?>

                <form action="<?php echo BASE_URL; ?>profile/change_avatar.php" method="POST" enctype="multipart/form-data" class="needs-validation" novalidate>
                    <!-- Current Avatar / Live Preview -->
                    <div class="text-center mb-4">
                        <div class="mb-2">
                            <img id="avatar-preview-img" src="<?php echo get_avatar_url($current_avatar); ?>" alt="Avatar Preview" class="user-avatar-lg shadow-sm">
                        </div>
                        <small class="text-muted d-block">Preview of selected image</small>
                    </div>

                    <div class="mb-4">
                        <label for="avatar-input" class="form-label fw-semibold text-secondary small">Choose Image File <span class="text-danger">*</span></label>
                        <input class="form-control" type="file" id="avatar-input" name="avatar" accept="image/jpeg,image/png,image/webp" required>
                        <div class="form-text text-muted small mt-2">
                            <i class="bi bi-info-circle me-1"></i>Supported formats: <strong>JPG, JPEG, PNG, WebP</strong>. Maximum file size: <strong>2MB</strong>.
                        </div>
                        <div class="invalid-feedback">Please choose an image file.</div>
                    </div>

                    <div class="d-flex justify-content-between align-items-center pt-3 border-top">
                        <?php if ($current_avatar !== 'assets/images/default-avatar.svg'): ?>
                            <button type="submit" name="reset_default" value="1" class="btn btn-outline-danger btn-sm" onclick="return confirm('Are you sure you want to reset your avatar to the default image?');">
                                <i class="bi bi-trash me-1"></i>Reset to Default
                            </button>
                        <?php else: ?>
                            <div></div>
                        <?php endif; ?>

                        <div class="d-flex gap-2">
                            <a href="<?php echo BASE_URL; ?>profile/view_profile.php" class="btn btn-outline-secondary">
                                Cancel
                            </a>
                            <button type="submit" class="btn btn-primary px-4">
                                <i class="bi bi-upload me-1"></i>Upload Avatar
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
