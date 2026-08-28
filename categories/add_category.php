<?php
/**
 * Category Management - Add Category
 * Library Management System - Phase 2
 */

require_once dirname(__DIR__) . '/includes/auth_check.php';

// Only Admin and Librarian can add categories
require_role(['admin', 'librarian']);

$errors = [];
$category_name = '';
$description = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $category_name = isset($_POST['category_name']) ? trim($_POST['category_name']) : '';
    $description   = isset($_POST['description']) ? trim($_POST['description']) : '';

    // Server-side validation
    if (empty($category_name)) {
        $errors[] = 'Category name is required.';
    } elseif (strlen($category_name) < 2 || strlen($category_name) > 100) {
        $errors[] = 'Category name must be between 2 and 100 characters.';
    }

    if (empty($errors)) {
        try {
            $db = getDBConnection();

            // Check duplicate name
            $check_stmt = $db->prepare("SELECT id FROM categories WHERE category_name = :name LIMIT 1");
            $check_stmt->execute([':name' => $category_name]);
            if ($check_stmt->fetch()) {
                $errors[] = 'A category with this name already exists.';
            } else {
                $insert_stmt = $db->prepare("
                    INSERT INTO categories (category_name, description)
                    VALUES (:name, :description)
                ");
                $insert_stmt->execute([
                    ':name'        => $category_name,
                    ':description' => !empty($description) ? $description : null
                ]);

                set_flash('success', "Category '" . sanitize($category_name) . "' has been created successfully.");
                header("Location: " . BASE_URL . "categories/list_categories.php");
                exit;
            }
        } catch (PDOException $e) {
            $errors[] = 'A database error occurred while creating the category.';
        }
    }
}

$page_title = "Add New Category";
require_once dirname(__DIR__) . '/includes/header.php';
?>

<!-- Page Header -->
<div class="page-header">
    <div>
        <h1 class="page-title">Add New Category</h1>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb text-muted">
                <li class="breadcrumb-item"><a href="<?php echo BASE_URL; ?>dashboard/index.php" class="text-decoration-none">Dashboard</a></li>
                <li class="breadcrumb-item"><a href="<?php echo BASE_URL; ?>categories/list_categories.php" class="text-decoration-none">Categories</a></li>
                <li class="breadcrumb-item active" aria-current="page">Add Category</li>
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
                    <i class="bi bi-folder-plus me-2 text-muted"></i>Category Details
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

                <form action="<?php echo BASE_URL; ?>categories/add_category.php" method="POST" class="needs-validation" novalidate>
                    <div class="mb-3">
                        <label for="category_name" class="form-label fw-semibold text-secondary small">Category Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="category_name" name="category_name" placeholder="e.g. Artificial Intelligence" value="<?php echo sanitize($category_name); ?>" required minlength="2" maxlength="100" autofocus>
                        <div class="invalid-feedback">Category name is required (2-100 characters).</div>
                    </div>

                    <div class="mb-4">
                        <label for="description" class="form-label fw-semibold text-secondary small">Description (Optional)</label>
                        <textarea class="form-control" id="description" name="description" rows="4" placeholder="Brief summary of books categorized under this topic..."><?php echo sanitize($description); ?></textarea>
                    </div>

                    <div class="d-flex justify-content-end gap-2 pt-3 border-top">
                        <a href="<?php echo BASE_URL; ?>categories/list_categories.php" class="btn btn-outline-secondary">
                            Cancel
                        </a>
                        <button type="submit" class="btn btn-primary px-4">
                            <i class="bi bi-check2-circle me-1"></i>Create Category
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
