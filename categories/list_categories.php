<?php
/**
 * Category Management - List Categories
 * Library Management System - Phase 2
 */

require_once dirname(__DIR__) . '/includes/auth_check.php';

// Only Admin and Librarian can manage categories
require_role(['admin', 'librarian']);

$search = isset($_GET['search']) ? trim($_GET['search']) : '';

try {
    $db = getDBConnection();

    if (!empty($search)) {
        $stmt = $db->prepare("
            SELECT c.id, c.category_name, c.description, c.created_at, COUNT(b.id) AS total_books
            FROM categories c
            LEFT JOIN books b ON c.id = b.category_id
            WHERE c.category_name LIKE :search_term OR c.description LIKE :search_term
            GROUP BY c.id
            ORDER BY c.category_name ASC
        ");
        $stmt->execute([':search_term' => '%' . $search . '%']);
    } else {
        $stmt = $db->prepare("
            SELECT c.id, c.category_name, c.description, c.created_at, COUNT(b.id) AS total_books
            FROM categories c
            LEFT JOIN books b ON c.id = b.category_id
            GROUP BY c.id
            ORDER BY c.category_name ASC
        ");
        $stmt->execute();
    }

    $categories = $stmt->fetchAll();
} catch (PDOException $e) {
    set_flash('error', 'Error retrieving categories list.');
    $categories = [];
}

$page_title = "Category Management";
require_once dirname(__DIR__) . '/includes/header.php';
?>

<!-- Page Header -->
<div class="page-header">
    <div>
        <h1 class="page-title">Category Management</h1>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb text-muted">
                <li class="breadcrumb-item"><a href="<?php echo BASE_URL; ?>dashboard/index.php" class="text-decoration-none">Dashboard</a></li>
                <li class="breadcrumb-item active" aria-current="page">Categories</li>
            </ol>
        </nav>
    </div>
    <div>
        <a href="<?php echo BASE_URL; ?>categories/add_category.php" class="btn btn-primary btn-sm px-3">
            <i class="bi bi-plus-lg me-1"></i>Add New Category
        </a>
    </div>
</div>

<!-- Search & Filter Card -->
<div class="card border shadow-sm mb-4">
    <div class="card-body p-3">
        <form method="GET" action="<?php echo BASE_URL; ?>categories/list_categories.php" class="row g-2 align-items-center">
            <div class="col-md-6 col-lg-5">
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-light text-muted"><i class="bi bi-search"></i></span>
                    <input type="text" name="search" class="form-control" placeholder="Search by category name or description..." value="<?php echo sanitize($search); ?>">
                </div>
            </div>
            <div class="col-auto">
                <button type="submit" class="btn btn-secondary btn-sm px-3">Search</button>
                <?php if (!empty($search)): ?>
                    <a href="<?php echo BASE_URL; ?>categories/list_categories.php" class="btn btn-outline-secondary btn-sm ms-1">Reset</a>
                <?php endif; ?>
            </div>
            <div class="col text-md-end text-muted small mt-2 mt-md-0">
                Found <strong><?php echo count($categories); ?></strong> category(ies)
            </div>
        </form>
    </div>
</div>

<!-- Categories Table Card -->
<div class="card border shadow-sm">
    <div class="card-header bg-white py-3">
        <h5 class="card-title fw-bold mb-0 text-dark">
            <i class="bi bi-tags me-2 text-muted"></i>Categories List
        </h5>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light text-secondary small text-uppercase" style="letter-spacing: 0.05em;">
                    <tr>
                        <th class="ps-4" style="width: 70px;">#</th>
                        <th style="min-width: 180px;">Category Name</th>
                        <th style="min-width: 250px;">Description</th>
                        <th class="text-center" style="width: 130px;">Books Count</th>
                        <th style="width: 160px;">Created Date</th>
                        <th class="text-end pe-4" style="width: 140px;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($categories)): ?>
                        <tr>
                            <td colspan="6" class="text-center py-5 text-muted">
                                <i class="bi bi-folder-x fs-1 d-block mb-2 text-secondary"></i>
                                <?php if (!empty($search)): ?>
                                    No categories matched your search criteria.
                                <?php else: ?>
                                    No categories have been created yet.
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($categories as $index => $cat): ?>
                            <tr>
                                <td class="ps-4 text-muted fw-semibold"><?php echo (int)$cat['id']; ?></td>
                                <td>
                                    <strong class="text-dark"><?php echo sanitize($cat['category_name']); ?></strong>
                                </td>
                                <td class="text-muted small">
                                    <?php echo !empty($cat['description']) ? sanitize($cat['description']) : '<span class="fst-italic text-secondary">No description provided</span>'; ?>
                                </td>
                                <td class="text-center">
                                    <span class="badge rounded-pill <?php echo ((int)$cat['total_books'] > 0) ? 'bg-primary' : 'bg-secondary'; ?>">
                                        <?php echo (int)$cat['total_books']; ?> <?php echo ((int)$cat['total_books'] === 1) ? 'Book' : 'Books'; ?>
                                    </span>
                                </td>
                                <td class="text-muted small">
                                    <?php echo date('M d, Y', strtotime($cat['created_at'])); ?>
                                </td>
                                <td class="text-end pe-4">
                                    <div class="btn-group btn-group-sm">
                                        <a href="<?php echo BASE_URL; ?>categories/edit_category.php?id=<?php echo (int)$cat['id']; ?>" class="btn btn-outline-secondary" title="Edit Category">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        <form action="<?php echo BASE_URL; ?>categories/delete_category.php" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete the category \'<?php echo addslashes(sanitize($cat['category_name'])); ?>\'?');">
                                            <input type="hidden" name="id" value="<?php echo (int)$cat['id']; ?>">
                                            <button type="submit" class="btn btn-outline-danger" title="Delete Category">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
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
