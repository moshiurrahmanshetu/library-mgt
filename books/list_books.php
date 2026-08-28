<?php
/**
 * Book Management - List & Search Books
 * Library Management System - Phase 2
 */

require_once dirname(__DIR__) . '/includes/auth_check.php';

// Enforce login for all users (Admin, Librarian, Member)
require_login();

$user_role = isset($_SESSION['role']) ? strtolower($_SESSION['role']) : 'member';
$is_staff  = in_array($user_role, ['admin', 'librarian'], true);

// Search & Filter Parameters
$search      = isset($_GET['search']) ? trim($_GET['search']) : '';
$category_id = isset($_GET['category_id']) ? (int)$_GET['category_id'] : 0;
$page        = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$per_page    = 10;
$offset      = ($page - 1) * $per_page;

$db = getDBConnection();

// Fetch categories for the filter dropdown
try {
    $cat_stmt = $db->query("SELECT id, category_name FROM categories ORDER BY category_name ASC");
    $all_categories = $cat_stmt->fetchAll();
} catch (PDOException $e) {
    $all_categories = [];
}

// Build Dynamic SQL Query
$where_clauses = [];
$params = [];

if (!empty($search)) {
    $where_clauses[] = "(b.title LIKE :s1 OR b.author LIKE :s2 OR b.isbn LIKE :s3 OR b.accession_number LIKE :s4)";
    $term = '%' . $search . '%';
    $params[':s1'] = $term;
    $params[':s2'] = $term;
    $params[':s3'] = $term;
    $params[':s4'] = $term;
}

if ($category_id > 0) {
    $where_clauses[] = "b.category_id = :category_id";
    $params[':category_id'] = $category_id;
}

$where_sql = !empty($where_clauses) ? 'WHERE ' . implode(' AND ', $where_clauses) : '';

try {
    // Count total rows for pagination
    $count_sql = "SELECT COUNT(*) AS total FROM books b " . $where_sql;
    $count_stmt = $db->prepare($count_sql);
    foreach ($params as $key => $val) {
        $count_stmt->bindValue($key, $val);
    }
    $count_stmt->execute();
    $total_books = (int)$count_stmt->fetch()['total'];
    $total_pages = ceil($total_books / $per_page);

    // Fetch paginated records
    $data_sql = "
        SELECT b.id, b.accession_number, b.isbn, b.title, b.author, b.category_id,
               b.publisher, b.publication_year, b.shelf_location, b.total_copies,
               b.available_copies, b.status, c.category_name
        FROM books b
        INNER JOIN categories c ON b.category_id = c.id
        {$where_sql}
        ORDER BY b.id DESC
        LIMIT :limit OFFSET :offset
    ";

    $data_stmt = $db->prepare($data_sql);
    foreach ($params as $key => $val) {
        $data_stmt->bindValue($key, $val);
    }
    $data_stmt->bindValue(':limit', (int)$per_page, PDO::PARAM_INT);
    $data_stmt->bindValue(':offset', (int)$offset, PDO::PARAM_INT);
    $data_stmt->execute();
    $books = $data_stmt->fetchAll();

} catch (PDOException $e) {
    set_flash('error', 'Error retrieving books list.');
    $books = [];
    $total_books = 0;
    $total_pages = 0;
}

$page_title = $is_staff ? "Book Management" : "Browse Library Books";
require_once dirname(__DIR__) . '/includes/header.php';
?>

<!-- Page Header -->
<div class="page-header">
    <div>
        <h1 class="page-title"><?php echo $page_title; ?></h1>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb text-muted">
                <li class="breadcrumb-item"><a href="<?php echo BASE_URL; ?>dashboard/index.php" class="text-decoration-none">Dashboard</a></li>
                <li class="breadcrumb-item active" aria-current="page"><?php echo $is_staff ? 'Manage Books' : 'Browse Catalog'; ?></li>
            </ol>
        </nav>
    </div>
    <?php if ($is_staff): ?>
        <div>
            <a href="<?php echo BASE_URL; ?>books/add_book.php" class="btn btn-primary btn-sm px-3">
                <i class="bi bi-plus-lg me-1"></i>Add New Book
            </a>
        </div>
    <?php endif; ?>
</div>

<!-- Search & Filter Card -->
<div class="card border shadow-sm mb-4">
    <div class="card-body p-3">
        <form method="GET" action="<?php echo BASE_URL; ?>books/list_books.php" class="row g-2 align-items-center">
            <div class="col-md-5">
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-light text-muted"><i class="bi bi-search"></i></span>
                    <input type="text" name="search" class="form-control" placeholder="Search by title, author, ISBN, or accession no..." value="<?php echo sanitize($search); ?>">
                </div>
            </div>
            
            <div class="col-md-4 col-lg-3">
                <select name="category_id" class="form-select form-select-sm">
                    <option value="0">All Categories</option>
                    <?php foreach ($all_categories as $cat): ?>
                        <option value="<?php echo (int)$cat['id']; ?>" <?php echo ($category_id === (int)$cat['id']) ? 'selected' : ''; ?>>
                            <?php echo sanitize($cat['category_name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-auto">
                <button type="submit" class="btn btn-secondary btn-sm px-3">Filter</button>
                <?php if (!empty($search) || $category_id > 0): ?>
                    <a href="<?php echo BASE_URL; ?>books/list_books.php" class="btn btn-outline-secondary btn-sm ms-1">Reset</a>
                <?php endif; ?>
            </div>

            <div class="col text-md-end text-muted small mt-2 mt-md-0">
                Found <strong><?php echo $total_books; ?></strong> book(s)
            </div>
        </form>
    </div>
</div>

<!-- Books Table Card -->
<div class="card border shadow-sm">
    <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
        <h5 class="card-title fw-bold mb-0 text-dark">
            <i class="bi bi-journal-bookmark me-2 text-muted"></i><?php echo $is_staff ? 'Books Inventory' : 'Library Book Catalog'; ?>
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
                        <th class="ps-4" style="width: 140px;">Accession No</th>
                        <th style="min-width: 220px;">Book Title & Author</th>
                        <th style="min-width: 140px;">Category</th>
                        <th style="min-width: 120px;">Location</th>
                        <th class="text-center" style="width: 130px;">Copies (Avail/Total)</th>
                        <th class="text-center" style="width: 110px;">Status</th>
                        <th class="text-end pe-4" style="width: <?php echo $is_staff ? '150px' : '100px'; ?>;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($books)): ?>
                        <tr>
                            <td colspan="7" class="text-center py-5 text-muted">
                                <i class="bi bi-book fs-1 d-block mb-2 text-secondary"></i>
                                <?php if (!empty($search) || $category_id > 0): ?>
                                    No books matched your search/filter criteria.
                                <?php else: ?>
                                    No books available in the catalog yet.
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($books as $book): ?>
                            <tr>
                                <td class="ps-4">
                                    <code class="text-dark fw-bold"><?php echo sanitize($book['accession_number']); ?></code>
                                </td>
                                <td>
                                    <a href="<?php echo BASE_URL; ?>books/view_book.php?id=<?php echo (int)$book['id']; ?>" class="text-decoration-none fw-bold text-dark d-block">
                                        <?php echo sanitize($book['title']); ?>
                                    </a>
                                    <span class="text-muted small">By <?php echo sanitize($book['author']); ?></span>
                                    <?php if (!empty($book['isbn'])): ?>
                                        <span class="text-muted small d-block">ISBN: <?php echo sanitize($book['isbn']); ?></span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge bg-light text-dark border">
                                        <?php echo sanitize($book['category_name']); ?>
                                    </span>
                                </td>
                                <td class="text-muted small">
                                    <?php if (!empty($book['shelf_location'])): ?>
                                        <i class="bi bi-geo-alt me-1 text-secondary"></i><?php echo sanitize($book['shelf_location']); ?>
                                    <?php else: ?>
                                        <span class="fst-italic text-secondary">Not set</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center">
                                    <span class="fw-semibold <?php echo ($book['available_copies'] > 0) ? 'text-success' : 'text-danger'; ?>">
                                        <?php echo (int)$book['available_copies']; ?>
                                    </span>
                                    <span class="text-muted"> / <?php echo (int)$book['total_copies']; ?></span>
                                </td>
                                <td class="text-center">
                                    <?php if ($book['available_copies'] > 0 && $book['status'] === 'available'): ?>
                                        <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 px-2 py-1">
                                            Available
                                        </span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary bg-opacity-10 text-secondary border border-secondary border-opacity-25 px-2 py-1">
                                            Unavailable
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end pe-4">
                                    <div class="btn-group btn-group-sm">
                                        <a href="<?php echo BASE_URL; ?>books/view_book.php?id=<?php echo (int)$book['id']; ?>" class="btn btn-outline-primary" title="View Book Details">
                                            <i class="bi bi-eye"></i>
                                        </a>
                                        <?php if ($is_staff): ?>
                                            <a href="<?php echo BASE_URL; ?>books/edit_book.php?id=<?php echo (int)$book['id']; ?>" class="btn btn-outline-secondary" title="Edit Book">
                                                <i class="bi bi-pencil"></i>
                                            </a>
                                            <form action="<?php echo BASE_URL; ?>books/delete_book.php" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete \'<?php echo addslashes(sanitize($book['title'])); ?>\'?');">
                                                <input type="hidden" name="id" value="<?php echo (int)$book['id']; ?>">
                                                <button type="submit" class="btn btn-outline-danger" title="Delete Book">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </form>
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
                Showing <?php echo min($total_books, $offset + 1); ?> to <?php echo min($total_books, $offset + $per_page); ?> of <?php echo $total_books; ?> books
            </div>
            <nav aria-label="Books table pagination">
                <ul class="pagination pagination-sm mb-0">
                    <!-- Previous Page -->
                    <li class="page-item <?php echo ($page <= 1) ? 'disabled' : ''; ?>">
                        <a class="page-link" href="<?php echo BASE_URL; ?>books/list_books.php?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>&category_id=<?php echo $category_id; ?>">
                            &laquo; Prev
                        </a>
                    </li>

                    <!-- Page Numbers -->
                    <?php for ($p = 1; $p <= $total_pages; $p++): ?>
                        <li class="page-item <?php echo ($p === $page) ? 'active' : ''; ?>">
                            <a class="page-link" href="<?php echo BASE_URL; ?>books/list_books.php?page=<?php echo $p; ?>&search=<?php echo urlencode($search); ?>&category_id=<?php echo $category_id; ?>">
                                <?php echo $p; ?>
                            </a>
                        </li>
                    <?php endfor; ?>

                    <!-- Next Page -->
                    <li class="page-item <?php echo ($page >= $total_pages) ? 'disabled' : ''; ?>">
                        <a class="page-link" href="<?php echo BASE_URL; ?>books/list_books.php?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>&category_id=<?php echo $category_id; ?>">
                            Next &raquo;
                        </a>
                    </li>
                </ul>
            </nav>
        </div>
    <?php endif; ?>
</div>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
