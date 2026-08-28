<?php
/**
 * Shared Collapsible Sidebar Navigation
 * Library Management System - Phase 1
 */

$current_script = basename($_SERVER['SCRIPT_NAME']);
$current_dir = basename(dirname($_SERVER['SCRIPT_NAME']));
$user_role = isset($_SESSION['role']) ? strtolower($_SESSION['role']) : 'member';
$is_admin_or_librarian = in_array($user_role, ['admin', 'librarian'], true);
$is_admin = ($user_role === 'admin');
?>
<aside id="sidebar">
    <!-- Sidebar Header / Brand -->
    <div class="sidebar-header">
        <a href="<?php echo BASE_URL; ?>dashboard/index.php" class="sidebar-brand">
            <i class="bi bi-book-half"></i>
            <span>Library MS</span>
        </a>
    </div>

    <!-- Sidebar Navigation Menu -->
    <ul class="sidebar-menu">
        <!-- Main Core Section -->
        <li class="sidebar-heading">Main Navigation</li>
        
        <li class="nav-item">
            <a href="<?php echo BASE_URL; ?>dashboard/index.php" class="nav-link-custom <?php echo ($current_dir === 'dashboard') ? 'active' : ''; ?>">
                <i class="bi bi-grid-1x2-fill"></i>
                <span>Dashboard</span>
            </a>
        </li>

        <!-- Profile Section -->
        <li class="sidebar-heading">My Account</li>
        
        <li class="nav-item">
            <a href="<?php echo BASE_URL; ?>profile/view_profile.php" class="nav-link-custom <?php echo ($current_script === 'view_profile.php') ? 'active' : ''; ?>">
                <i class="bi bi-person-badge"></i>
                <span>View Profile</span>
            </a>
        </li>

        <li class="nav-item">
            <a href="<?php echo BASE_URL; ?>profile/edit_profile.php" class="nav-link-custom <?php echo ($current_script === 'edit_profile.php') ? 'active' : ''; ?>">
                <i class="bi bi-pencil-square"></i>
                <span>Edit Profile</span>
            </a>
        </li>

        <li class="nav-item">
            <a href="<?php echo BASE_URL; ?>profile/change_avatar.php" class="nav-link-custom <?php echo ($current_script === 'change_avatar.php') ? 'active' : ''; ?>">
                <i class="bi bi-image"></i>
                <span>Change Avatar</span>
            </a>
        </li>

        <li class="nav-item">
            <a href="<?php echo BASE_URL; ?>profile/change_password.php" class="nav-link-custom <?php echo ($current_script === 'change_password.php') ? 'active' : ''; ?>">
                <i class="bi bi-shield-lock"></i>
                <span>Change Password</span>
            </a>
        </li>

        <!-- =============================================================== -->
        <!-- Future Modules Placeholders (Phase 2 to Phase 6)               -->
        <!-- Pre-structured so layout won't require restructuring in later phases -->
        <!-- =============================================================== -->

        <?php if ($is_admin_or_librarian): ?>
        <!-- Books & Categories Management (Phase 2) -->
        <li class="sidebar-heading">Catalog Management</li>
        <li class="nav-item">
            <a href="<?php echo BASE_URL; ?>books/list_books.php" class="nav-link-custom <?php echo ($current_dir === 'books') ? 'active' : ''; ?>">
                <i class="bi bi-journal-bookmark"></i>
                <span>Manage Books</span>
            </a>
        </li>
        <li class="nav-item">
            <a href="<?php echo BASE_URL; ?>categories/list_categories.php" class="nav-link-custom <?php echo ($current_dir === 'categories') ? 'active' : ''; ?>">
                <i class="bi bi-tags"></i>
                <span>Categories</span>
            </a>
        </li>

        <!-- Members Management (Phase 3) -->
        <li class="sidebar-heading">Member Management</li>
        <li class="nav-item">
            <a href="<?php echo BASE_URL; ?>members/list_members.php" class="nav-link-custom <?php echo ($current_dir === 'members') ? 'active' : ''; ?>">
                <i class="bi bi-people"></i>
                <span>Manage Members</span>
            </a>
        </li>

        <!-- Circulation Management (Phase 4) -->
        <li class="sidebar-heading">Circulation</li>
        <li class="nav-item">
            <a href="<?php echo BASE_URL; ?>borrow/issue_book.php" class="nav-link-custom <?php echo ($current_script === 'issue_book.php') ? 'active' : ''; ?>">
                <i class="bi bi-journal-arrow-up"></i>
                <span>Issue Book</span>
            </a>
        </li>
        <li class="nav-item">
            <a href="<?php echo BASE_URL; ?>borrow/return_book.php" class="nav-link-custom <?php echo ($current_script === 'return_book.php') ? 'active' : ''; ?>">
                <i class="bi bi-journal-arrow-down"></i>
                <span>Return Book</span>
            </a>
        </li>
        <li class="nav-item">
            <a href="<?php echo BASE_URL; ?>borrow/list_borrowed.php" class="nav-link-custom <?php echo ($current_script === 'list_borrowed.php') ? 'active' : ''; ?>">
                <i class="bi bi-arrow-left-right"></i>
                <span>Borrow Records</span>
            </a>
        </li>

        <!-- Fines Management (Phase 5) -->
        <li class="sidebar-heading">Finances</li>
        <li class="nav-item">
            <a href="<?php echo BASE_URL; ?>fines/list_fines.php" class="nav-link-custom <?php echo ($current_dir === 'fines') ? 'active' : ''; ?>">
                <i class="bi bi-cash-coin"></i>
                <span>Manage Fines</span>
            </a>
        </li>

        <!-- Reports & Analytics (Phase 6) -->
        <li class="sidebar-heading">Reports & Analytics</li>
        <li class="nav-item">
            <a href="<?php echo BASE_URL; ?>reports/book_report.php" class="nav-link-custom <?php echo ($current_script === 'book_report.php') ? 'active' : ''; ?>">
                <i class="bi bi-book"></i>
                <span>Book Inventory</span>
            </a>
        </li>
        <li class="nav-item">
            <a href="<?php echo BASE_URL; ?>reports/issued_book_report.php" class="nav-link-custom <?php echo ($current_script === 'issued_book_report.php') ? 'active' : ''; ?>">
                <i class="bi bi-journal-arrow-up"></i>
                <span>Issued Loans</span>
            </a>
        </li>
        <li class="nav-item">
            <a href="<?php echo BASE_URL; ?>reports/returned_book_report.php" class="nav-link-custom <?php echo ($current_script === 'returned_book_report.php') ? 'active' : ''; ?>">
                <i class="bi bi-journal-arrow-down"></i>
                <span>Returned Books</span>
            </a>
        </li>
        <li class="nav-item">
            <a href="<?php echo BASE_URL; ?>reports/overdue_book_report.php" class="nav-link-custom <?php echo ($current_script === 'overdue_book_report.php') ? 'active' : ''; ?>">
                <i class="bi bi-exclamation-triangle"></i>
                <span>Overdue Loans</span>
            </a>
        </li>
        <li class="nav-item">
            <a href="<?php echo BASE_URL; ?>reports/fine_report.php" class="nav-link-custom <?php echo ($current_script === 'fine_report.php') ? 'active' : ''; ?>">
                <i class="bi bi-receipt"></i>
                <span>Fines & Payments</span>
            </a>
        </li>
        <li class="nav-item">
            <a href="<?php echo BASE_URL; ?>reports/member_report.php" class="nav-link-custom <?php echo ($current_script === 'member_report.php') ? 'active' : ''; ?>">
                <i class="bi bi-people"></i>
                <span>Member Registry</span>
            </a>
        </li>

        <?php if ($user_role === 'admin'): ?>
        <!-- Access Control (Phase 7 - Admin Only) -->
        <li class="sidebar-heading">Access Control</li>
        <li class="nav-item">
            <a href="<?php echo BASE_URL; ?>users/list_users.php" class="nav-link-custom <?php echo ($current_dir === 'users') ? 'active' : ''; ?>">
                <i class="bi bi-person-gear"></i>
                <span>Manage Users</span>
            </a>
        </li>
        <li class="nav-item">
            <a href="<?php echo BASE_URL; ?>roles/list_roles.php" class="nav-link-custom <?php echo ($current_dir === 'roles') ? 'active' : ''; ?>">
                <i class="bi bi-shield-lock"></i>
                <span>Manage Roles</span>
            </a>
        </li>
        <?php endif; ?>
        <?php else: ?>
        <!-- Member specific modules -->
        <li class="sidebar-heading">My Library</li>
        <li class="nav-item">
            <a href="<?php echo BASE_URL; ?>books/list_books.php" class="nav-link-custom <?php echo ($current_dir === 'books') ? 'active' : ''; ?>">
                <i class="bi bi-journal-text"></i>
                <span>Browse Books</span>
            </a>
        </li>
        <li class="nav-item">
            <a href="<?php echo BASE_URL; ?>borrow/my_borrowed.php" class="nav-link-custom <?php echo ($current_script === 'my_borrowed.php') ? 'active' : ''; ?>">
                <i class="bi bi-bookmark-check"></i>
                <span>My Borrowed Books</span>
            </a>
        </li>
        <li class="nav-item">
            <a href="<?php echo BASE_URL; ?>fines/my_fines.php" class="nav-link-custom <?php echo ($current_script === 'my_fines.php') ? 'active' : ''; ?>">
                <i class="bi bi-receipt"></i>
                <span>My Fines</span>
            </a>
        </li>
        <?php endif; ?>

        <!-- Logout Action -->
        <li class="sidebar-heading">Session</li>
        <li class="nav-item">
            <a href="<?php echo BASE_URL; ?>auth/logout.php" class="nav-link-custom text-danger">
                <i class="bi bi-box-arrow-right"></i>
                <span>Sign Out</span>
            </a>
        </li>
    </ul>

    <!-- Sidebar Footer User Card -->
    <div class="sidebar-footer">
        <div class="d-flex align-items-center gap-2">
            <img src="<?php echo get_avatar_url(isset($_SESSION['avatar']) ? $_SESSION['avatar'] : null); ?>" alt="Avatar" class="user-avatar-sm flex-shrink-0">
            <div class="sidebar-user-details overflow-hidden">
                <div class="text-white text-truncate small fw-bold"><?php echo sanitize(isset($_SESSION['full_name']) ? $_SESSION['full_name'] : 'User'); ?></div>
                <div class="text-muted text-truncate" style="font-size: 0.75rem;"><?php echo sanitize(isset($_SESSION['email']) ? $_SESSION['email'] : ''); ?></div>
            </div>
        </div>
    </div>
</aside>
