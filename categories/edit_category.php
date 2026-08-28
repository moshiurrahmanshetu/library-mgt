<?php
/**
 * Category Management - Edit Category
 * Library Management System - Phase 2
 */

require_once dirname(__DIR__) . '/includes/auth_check.php';

// Only Admin and Librarian can edit categories
require_role(['admin', 'librarian']);

$category_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$errors = [];

if ($category_id <= 0) {
    set_flash('error', 'Invalid category ID provided.');
    header("Location: " . BASE_URL . "categories/list_categories.php");
    exit;
}

$db = getDBConnection();

// Fetch category to edit
try {
    $stmt = $db->prepare("SELECT id, category_name, description FROM categories WHERE id = :id LIMIT 1");
    $stmt->execute([':id' => $category_id]);
    $category = $stmt->fetch();

    if (!$category) {
        set_flash('error', 'Category not found.');
        header("Location: " . BASE_URL . "categories/list_categories.php");
        exit;
    }
} catch (PDOException $e) {
    set_flash('error', 'Database error retrieving category details.');
    header("Location: " . BASE_URL . "categories/list_categories.php");
    exit;
}

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $category_name = isset($_POST['category_name']) ? trim($_POST['category_name']) : '';
    $description   = isset($_POST['description']) ? trim($_POST['description']) : '';

    if (empty($category_name)) {
        $errors[] = 'Category name is required.';
    } elseif (strlen($category_name) < 2 || strlen($category_name) > 100) {
        $errors[] = 'Category name must be between 2 and 100 characters.';
    }

    if (empty($errors)) {
        try {
            // Check duplicate name excluding current record
            $check_stmt = $db->prepare("SELECT id FROM categories WHERE category_name = :name AND id != :id LIMIT 1");
            $check_stmt->execute([':name' => $category_name, ':id' => $category_id]);
            if ($check_stmt->fetch()) {
                $errors[] = 'Another category with this name already exists.';
            } else {
                $update_stmt = $db->prepare("
                    UPDATE categories
                    SET category_name = :name, description = :description
                    WHERE id = :id
                ");
                $update_stmt->execute([
                    ':name'        => $category_name,
                    ':description' => !empty($description) ? $description : null,
                    ':id'          => $category_id
                ]);

                set_flash('success', "Category '" . sanitize($category_name) . "' has been updated successfully.");
                header("Location: " . BASE_URL . "categories/list_categories.php");
                exit;
            }
        } catch (PDOException $e) {
            $errors[] = 'A database error occurred while updating the category.';
        }
    }

    $category['category_name'] = $category_name;
    $category['description']   = $description;
}

$page_title = "Edit Category";
require_once dirname(__DIR__) . '/includes/header.php';
?>

<!-- Page Header -->
<div class="page-header">
    <div>
        <h1 class="page-title">Edit Category</h1>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb text-muted">
                <li class="breadcrumb-item"><a href="<?php echo BASE_URL; ?>dashboard/index.php" class="text-decoration-none">Dashboard</a></li>
                <li class="breadcrumb-item"><a href="<?php echo BASE_URL; ?>categories/list_categories.php" class="text-decoration-none">Categories</a></li>
                <li class="breadcrumb-item active" aria-current="page">Edit Category</li>
            </ol>
        </nav>
    </div>
    <div>
        <a href="<?php echo BASE_URL; ?>categories/list_categories.php" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i>Back to Categories
        </a>
    </div>
</div>

<div class="row justify-content-center">
    <div class="col-lg-6">
        <div class="card border shadow-sm">
            <div class="card-header bg-white py-3">
                <h5 class="card-title fw-bold mb-0 text-dark">
                    <i class="bi bi-pencil-square me-2 text-muted"></i>Modify Category Details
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

                <form action="<?php echo BASE_URL; ?>categories/edit_category.php?id=<?php echo $category_id; ?>" method="POST" class="needs-validation" novalidate>
                    <div class="mb-3">
                        <label for="category_name" class="form-label fw-semibold text-secondary small">Category Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="category_name" name="category_name" value="<?php echo sanitize($category['category_name']); ?>" required minlength="2" maxlength="100" autofocus>
                        <div class="invalid-feedback">Category name is required (2-100 characters).</div>
                    </div>

                    <div class="mb-4">
                        <label for="description" class="form-label fw-semibold text-secondary small">Description (Optional)</label>
                        <textarea class="form-control" id="description" name="description" rows="4"><?php echo sanitize($category['description']); ?></textarea>
                    </div>

                    <div class="d-flex justify-content-end gap-2 pt-3 border-top">
                        <a href="<?php echo BASE_URL; ?>categories/list_categories.php" class="btn btn-outline-secondary">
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
