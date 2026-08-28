-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Aug 28, 2026 at 03:21 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.1.25

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `library_management_system`
--

-- --------------------------------------------------------

--
-- Table structure for table `books`
--

CREATE TABLE `books` (
  `id` int(11) NOT NULL,
  `accession_number` varchar(50) NOT NULL,
  `isbn` varchar(30) DEFAULT NULL,
  `title` varchar(255) NOT NULL,
  `author` varchar(255) NOT NULL,
  `category_id` int(11) NOT NULL,
  `publisher` varchar(150) DEFAULT NULL,
  `publication_year` int(11) DEFAULT NULL,
  `shelf_location` varchar(50) DEFAULT NULL,
  `total_copies` int(11) NOT NULL DEFAULT 1,
  `available_copies` int(11) NOT NULL DEFAULT 1,
  `status` enum('available','unavailable') NOT NULL DEFAULT 'available',
  `description` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `books`
--

INSERT INTO `books` (`id`, `accession_number`, `isbn`, `title`, `author`, `category_id`, `publisher`, `publication_year`, `shelf_location`, `total_copies`, `available_copies`, `status`, `description`, `created_at`, `updated_at`) VALUES
(1, 'ACC-PROG-001', '978-0132350884', 'Clean Code: A Handbook of Agile Software Craftsmanship', 'Robert C. Martin', 1, 'Prentice Hall', 2008, 'Shelf A-101', 5, 4, 'available', 'Even bad code can function. But if code isn\'t clean, it can bring a development organization to its knees.', '2026-08-28 09:52:52', '2026-08-28 10:08:49'),
(2, 'ACC-PROG-002', '978-0201633610', 'Design Patterns: Elements of Reusable Object-Oriented Software', 'Erich Gamma, Richard Helm, Ralph Johnson, John Vlissides', 1, 'Addison-Wesley', 1994, 'Shelf A-102', 4, 4, 'available', 'Captures a wealth of experience about the design of object-oriented software by four top-notch designers.', '2026-08-28 09:52:52', '2026-08-28 10:11:29'),
(3, 'ACC-PROG-003', '978-0596517748', 'JavaScript: The Good Parts', 'Douglas Crockford', 1, 'O\'Reilly Media', 2008, 'Shelf A-103', 3, 3, 'available', 'Uncovers the reliable, readable, and maintainable subsets of JavaScript.', '2026-08-28 09:52:52', '2026-08-28 09:52:52'),
(4, 'ACC-DB-001', '978-0133970777', 'Fundamentals of Database Systems (7th Edition)', 'Ramez Elmasri, Shamkant B. Navathe', 2, 'Pearson', 2015, 'Shelf B-201', 4, 3, 'available', 'Comprehensive introduction to database modeling, normalization, transaction processing, and query optimization.', '2026-08-28 09:52:52', '2026-08-28 10:08:49'),
(5, 'ACC-DB-002', '978-1492080510', 'High Performance MySQL (4th Edition)', 'Silvia Botros, Jeremy Tinley', 2, 'O\'Reilly Media', 2021, 'Shelf B-202', 3, 3, 'available', 'Covers advanced MySQL performance tuning, replication, clustering, and cloud scalability.', '2026-08-28 09:52:52', '2026-08-28 09:52:52'),
(6, 'ACC-MATH-001', '978-0073383095', 'Discrete Mathematics and Its Applications', 'Kenneth H. Rosen', 3, 'McGraw-Hill', 2018, 'Shelf C-301', 6, 6, 'available', 'A focused introduction to mathematical reasoning, combinatorial analysis, sets, relations, and graphs.', '2026-08-28 09:52:52', '2026-08-28 09:52:52'),
(7, 'ACC-MATH-002', '978-0134437774', 'Calculus: Early Transcendentals', 'James Stewart', 3, 'Cengage Learning', 2015, 'Shelf C-302', 4, 4, 'available', 'Widely acclaimed for mathematical precision, accuracy, and outstanding problem sets.', '2026-08-28 09:52:52', '2026-08-28 09:52:52'),
(8, 'ACC-SCI-001', '978-0553380163', 'A Brief History of Time', 'Stephen Hawking', 4, 'Bantam Books', 1998, 'Shelf D-401', 5, 4, 'available', 'Landmark volume in science writing by one of the greatest minds of our time on black holes and quantum cosmology.', '2026-08-28 09:52:52', '2026-08-28 10:08:49'),
(9, 'ACC-SCI-002', '978-0393609394', 'Astrophysics for People in a Hurry', 'Neil deGrasse Tyson', 4, 'W. W. Norton & Company', 2017, 'Shelf D-402', 3, 3, 'available', 'A quick, mind-expanding guide to the essential cosmos from the Big Bang to quantum mechanics.', '2026-08-28 09:52:52', '2026-08-28 09:52:52'),
(10, 'ACC-LIT-001', '978-0451524935', '1984', 'George Orwell', 5, 'Signet Classic', 1949, 'Shelf E-501', 5, 5, 'available', 'A chilling prophecy about the future and the perils of totalitarianism and psychological manipulation.', '2026-08-28 09:52:52', '2026-08-28 09:52:52'),
(11, 'ACC-LIT-002', '978-0060935467', 'To Kill a Mockingbird', 'Harper Lee', 5, 'Harper Perennial', 1960, 'Shelf E-502', 4, 4, 'available', 'A gripping, heart-wrenching story of racial injustice and the destruction of innocence in the American South.', '2026-08-28 09:52:52', '2026-08-28 09:52:52'),
(12, 'ACC-HIST-001', '978-0062316097', 'Sapiens: A Brief History of Humankind', 'Yuval Noah Harari', 6, 'Harper', 2015, 'Shelf F-601', 6, 6, 'available', 'Explores how biology and history have defined us and enhanced our understanding of what it means to be human.', '2026-08-28 09:52:52', '2026-08-28 09:52:52');

-- --------------------------------------------------------

--
-- Table structure for table `borrow_records`
--

CREATE TABLE `borrow_records` (
  `id` int(11) NOT NULL,
  `book_id` int(11) NOT NULL,
  `member_id` int(11) NOT NULL,
  `issued_by` int(11) NOT NULL,
  `issue_date` date NOT NULL,
  `due_date` date NOT NULL,
  `return_date` date DEFAULT NULL,
  `fine_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `fine_per_day` decimal(10,2) NOT NULL DEFAULT 10.00,
  `status` enum('borrowed','returned') NOT NULL DEFAULT 'borrowed',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `borrow_records`
--

INSERT INTO `borrow_records` (`id`, `book_id`, `member_id`, `issued_by`, `issue_date`, `due_date`, `return_date`, `fine_amount`, `fine_per_day`, `status`, `created_at`, `updated_at`) VALUES
(1, 1, 2, 1, '2026-08-23', '2026-09-06', NULL, 0.00, 10.00, 'borrowed', '2026-08-28 10:08:49', '2026-08-28 10:08:49'),
(2, 4, 3, 1, '2026-08-04', '2026-08-18', NULL, 0.00, 10.00, 'borrowed', '2026-08-28 10:08:49', '2026-08-28 10:08:49'),
(3, 8, 4, 1, '2026-08-26', '2026-09-09', NULL, 0.00, 10.00, 'borrowed', '2026-08-28 10:08:49', '2026-08-28 10:08:49'),
(4, 6, 2, 1, '2026-07-29', '2026-08-12', '2026-08-17', 50.00, 10.00, 'returned', '2026-08-28 10:08:49', '2026-08-28 10:08:49'),
(5, 10, 5, 1, '2026-08-13', '2026-08-27', '2026-08-26', 0.00, 10.00, 'returned', '2026-08-28 10:08:49', '2026-08-28 10:08:49'),
(6, 2, 3, 1, '2026-08-03', '2026-08-17', '2026-08-20', 30.00, 10.00, 'returned', '2026-08-28 10:17:06', '2026-08-28 10:17:06'),
(7, 3, 4, 1, '2026-08-08', '2026-08-22', '2026-08-26', 40.00, 10.00, 'returned', '2026-08-28 10:17:06', '2026-08-28 10:17:06');

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `id` int(11) NOT NULL,
  `category_name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`id`, `category_name`, `description`, `created_at`) VALUES
(1, 'Programming', 'Books on software engineering, algorithms, data structures, and computer programming languages.', '2026-08-28 09:52:52'),
(2, 'Database', 'Relational database architecture, SQL, NoSQL systems, indexing, and data modeling.', '2026-08-28 09:52:52'),
(3, 'Mathematics', 'Discrete mathematics, linear algebra, calculus, probability, and statistics.', '2026-08-28 09:52:52'),
(4, 'Science', 'Physics, chemistry, biology, environmental sciences, and cosmology.', '2026-08-28 09:52:52'),
(5, 'Literature', 'Classic literature, world fiction, drama, poetry, and literary criticism.', '2026-08-28 09:52:52'),
(6, 'History', 'World history, civilizations, archaeological discoveries, and historical biographies.', '2026-08-28 09:52:52');

-- --------------------------------------------------------

--
-- Table structure for table `fine_payments`
--

CREATE TABLE `fine_payments` (
  `id` int(11) NOT NULL,
  `borrow_id` int(11) NOT NULL,
  `amount_paid` decimal(10,2) NOT NULL,
  `payment_date` date NOT NULL DEFAULT curdate(),
  `received_by` int(11) NOT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `fine_payments`
--

INSERT INTO `fine_payments` (`id`, `borrow_id`, `amount_paid`, `payment_date`, `received_by`, `notes`, `created_at`) VALUES
(1, 4, 20.00, '2026-08-23', 1, 'Partial cash payment received at circulation desk.', '2026-08-28 10:17:06'),
(2, 6, 30.00, '2026-08-22', 1, 'Full settlement via debit card transaction.', '2026-08-28 10:17:06');

-- --------------------------------------------------------

--
-- Table structure for table `member_profiles`
--

CREATE TABLE `member_profiles` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `member_code` varchar(50) NOT NULL,
  `address` text DEFAULT NULL,
  `membership_date` date NOT NULL DEFAULT curdate(),
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `member_profiles`
--

INSERT INTO `member_profiles` (`id`, `user_id`, `member_code`, `address`, `membership_date`, `created_at`, `updated_at`) VALUES
(1, 2, 'MEM-0001', '124 Elm Street, Springfield, IL 62701', '2024-01-15', '2026-08-28 10:01:16', '2026-08-28 10:01:16'),
(2, 3, 'MEM-0002', '456 Oak Avenue, Metropolis, NY 10001', '2024-02-20', '2026-08-28 10:01:16', '2026-08-28 10:01:16'),
(3, 4, 'MEM-0003', '789 Pine Road, Gotham, NJ 07001', '2024-03-10', '2026-08-28 10:01:16', '2026-08-28 10:01:16'),
(4, 5, 'MEM-0004', '321 Maple Lane, Star City, CA 90210', '2024-04-05', '2026-08-28 10:01:16', '2026-08-28 10:01:16'),
(5, 6, 'MEM-0005', '654 Birch Court, Central City, MO 64101', '2024-05-12', '2026-08-28 10:01:16', '2026-08-28 10:01:16'),
(6, 7, 'MEM-0006', '987 Cedar Blvd, Coast City, WA 98101', '2024-06-01', '2026-08-28 10:01:16', '2026-08-28 10:01:16');

-- --------------------------------------------------------

--
-- Table structure for table `permissions`
--

CREATE TABLE `permissions` (
  `id` int(11) NOT NULL,
  `permission_key` varchar(60) NOT NULL,
  `permission_label` varchar(100) NOT NULL,
  `module_group` varchar(50) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `permissions`
--

INSERT INTO `permissions` (`id`, `permission_key`, `permission_label`, `module_group`, `created_at`) VALUES
(1, 'books.manage', 'Manage Books (Add, Edit, Delete)', 'Books', '2026-08-28 13:10:33'),
(2, 'books.browse', 'Browse Book Catalog', 'Books', '2026-08-28 13:10:33'),
(3, 'categories.manage', 'Manage Categories (Add, Edit, Delete)', 'Categories', '2026-08-28 13:10:33'),
(4, 'members.manage', 'Manage Member Accounts & Profiles', 'Members', '2026-08-28 13:10:33'),
(5, 'borrow.manage', 'Circulation Desk (Issue & Return Books)', 'Circulation', '2026-08-28 13:10:33'),
(6, 'borrow.view_own', 'View Own Borrowed Books & History', 'Circulation', '2026-08-28 13:10:33'),
(7, 'fines.manage', 'Manage Fines & Record Payments', 'Finances', '2026-08-28 13:10:33'),
(8, 'fines.view_own', 'View Own Fines & Payment History', 'Finances', '2026-08-28 13:10:33'),
(9, 'reports.view', 'View & Export System Reports (CSV/PDF/Print)', 'Analytics', '2026-08-28 13:10:33'),
(10, 'users.manage', 'Manage All System Users (All Roles)', 'Administration', '2026-08-28 13:10:33'),
(11, 'roles.manage', 'Manage Roles & Assign Permissions', 'Administration', '2026-08-28 13:10:33');

-- --------------------------------------------------------

--
-- Table structure for table `roles`
--

CREATE TABLE `roles` (
  `id` int(11) NOT NULL,
  `role_name` varchar(50) NOT NULL,
  `description` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `roles`
--

INSERT INTO `roles` (`id`, `role_name`, `description`) VALUES
(1, 'admin', 'Full administrative system access'),
(2, 'librarian', 'Catalog and circulation staff'),
(3, 'member', 'Registered library member / reader');

-- --------------------------------------------------------

--
-- Table structure for table `role_permissions`
--

CREATE TABLE `role_permissions` (
  `id` int(11) NOT NULL,
  `role_id` int(11) NOT NULL,
  `permission_id` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `role_permissions`
--

INSERT INTO `role_permissions` (`id`, `role_id`, `permission_id`, `created_at`) VALUES
(1, 1, 1, '2026-08-28 13:10:33'),
(2, 1, 2, '2026-08-28 13:10:33'),
(3, 1, 3, '2026-08-28 13:10:33'),
(4, 1, 4, '2026-08-28 13:10:33'),
(5, 1, 5, '2026-08-28 13:10:33'),
(6, 1, 6, '2026-08-28 13:10:33'),
(7, 1, 7, '2026-08-28 13:10:33'),
(8, 1, 8, '2026-08-28 13:10:33'),
(9, 1, 9, '2026-08-28 13:10:33'),
(10, 1, 10, '2026-08-28 13:10:33'),
(11, 1, 11, '2026-08-28 13:10:33'),
(12, 2, 1, '2026-08-28 13:10:33'),
(13, 2, 2, '2026-08-28 13:10:33'),
(14, 2, 3, '2026-08-28 13:10:33'),
(15, 2, 4, '2026-08-28 13:10:33'),
(16, 2, 5, '2026-08-28 13:10:33'),
(17, 2, 7, '2026-08-28 13:10:33'),
(18, 2, 9, '2026-08-28 13:10:33'),
(19, 3, 2, '2026-08-28 13:10:33'),
(20, 3, 6, '2026-08-28 13:10:33'),
(21, 3, 8, '2026-08-28 13:10:33');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `email` varchar(150) NOT NULL,
  `phone` varchar(30) DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `role_id` int(11) NOT NULL,
  `avatar` varchar(255) NOT NULL DEFAULT 'assets/images/default-avatar.svg',
  `status` enum('active','inactive','blocked') NOT NULL DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `full_name`, `email`, `phone`, `password`, `role_id`, `avatar`, `status`, `created_at`, `updated_at`) VALUES
(1, 'System Administrator', 'admin@library.com', '+1 (555) 999-0000', '$2y$10$XXuQrFtGJWZVddEoIRsQcu.0g0UkOBLha60VwCvn1cR8Y2CP5O2PC', 1, 'assets/uploads/avatars/avatar_1_1787911066_04b7f893.png', 'active', '2026-08-28 09:38:06', '2026-08-28 09:57:46'),
(2, 'John Doe', 'john.doe@example.com', '+1 (555) 111-2233', '$2y$10$jO4Z2OiLGmB330LMNbOgnuVELj0sp4U.So.CPxqK6StYCAKKJDdN.', 3, 'assets/images/default-avatar.svg', 'active', '2026-08-28 10:01:16', '2026-08-28 10:01:16'),
(3, 'Jane Smith', 'jane.smith@example.com', '+1 (555) 222-3344', '$2y$10$jO4Z2OiLGmB330LMNbOgnuVELj0sp4U.So.CPxqK6StYCAKKJDdN.', 3, 'assets/images/default-avatar.svg', 'active', '2026-08-28 10:01:16', '2026-08-28 10:01:16'),
(4, 'Michael Brown', 'michael.brown@example.com', '+1 (555) 333-4455', '$2y$10$jO4Z2OiLGmB330LMNbOgnuVELj0sp4U.So.CPxqK6StYCAKKJDdN.', 3, 'assets/images/default-avatar.svg', 'active', '2026-08-28 10:01:16', '2026-08-28 10:01:16'),
(5, 'Emily Davis', 'emily.davis@example.com', '+1 (555) 444-5566', '$2y$10$jO4Z2OiLGmB330LMNbOgnuVELj0sp4U.So.CPxqK6StYCAKKJDdN.', 3, 'assets/images/default-avatar.svg', 'active', '2026-08-28 10:01:16', '2026-08-28 10:01:16'),
(6, 'Robert Wilson', 'robert.wilson@example.com', '+1 (555) 555-6677', '$2y$10$jO4Z2OiLGmB330LMNbOgnuVELj0sp4U.So.CPxqK6StYCAKKJDdN.', 3, 'assets/images/default-avatar.svg', 'inactive', '2026-08-28 10:01:16', '2026-08-28 10:01:16'),
(7, 'Sarah Miller', 'sarah.miller@example.com', '+1 (555) 666-7788', '$2y$10$jO4Z2OiLGmB330LMNbOgnuVELj0sp4U.So.CPxqK6StYCAKKJDdN.', 3, 'assets/images/default-avatar.svg', 'blocked', '2026-08-28 10:01:16', '2026-08-28 10:01:16');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `books`
--
ALTER TABLE `books`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `accession_number` (`accession_number`),
  ADD KEY `fk_books_category` (`category_id`);

--
-- Indexes for table `borrow_records`
--
ALTER TABLE `borrow_records`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_borrow_book` (`book_id`),
  ADD KEY `fk_borrow_member` (`member_id`),
  ADD KEY `fk_borrow_issuer` (`issued_by`);

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `category_name` (`category_name`);

--
-- Indexes for table `fine_payments`
--
ALTER TABLE `fine_payments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_fine_payments_borrow` (`borrow_id`),
  ADD KEY `fk_fine_payments_receiver` (`received_by`);

--
-- Indexes for table `member_profiles`
--
ALTER TABLE `member_profiles`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `user_id` (`user_id`),
  ADD UNIQUE KEY `member_code` (`member_code`);

--
-- Indexes for table `permissions`
--
ALTER TABLE `permissions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `permission_key` (`permission_key`);

--
-- Indexes for table `roles`
--
ALTER TABLE `roles`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `role_name` (`role_name`);

--
-- Indexes for table `role_permissions`
--
ALTER TABLE `role_permissions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_role_permission` (`role_id`,`permission_id`),
  ADD KEY `fk_role_permissions_perm` (`permission_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `fk_users_role` (`role_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `books`
--
ALTER TABLE `books`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `borrow_records`
--
ALTER TABLE `borrow_records`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `fine_payments`
--
ALTER TABLE `fine_payments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `member_profiles`
--
ALTER TABLE `member_profiles`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `permissions`
--
ALTER TABLE `permissions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `roles`
--
ALTER TABLE `roles`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `role_permissions`
--
ALTER TABLE `role_permissions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=24;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `books`
--
ALTER TABLE `books`
  ADD CONSTRAINT `fk_books_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON UPDATE CASCADE;

--
-- Constraints for table `borrow_records`
--
ALTER TABLE `borrow_records`
  ADD CONSTRAINT `fk_borrow_book` FOREIGN KEY (`book_id`) REFERENCES `books` (`id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_borrow_issuer` FOREIGN KEY (`issued_by`) REFERENCES `users` (`id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_borrow_member` FOREIGN KEY (`member_id`) REFERENCES `users` (`id`) ON UPDATE CASCADE;

--
-- Constraints for table `fine_payments`
--
ALTER TABLE `fine_payments`
  ADD CONSTRAINT `fk_fine_payments_borrow` FOREIGN KEY (`borrow_id`) REFERENCES `borrow_records` (`id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_fine_payments_receiver` FOREIGN KEY (`received_by`) REFERENCES `users` (`id`) ON UPDATE CASCADE;

--
-- Constraints for table `member_profiles`
--
ALTER TABLE `member_profiles`
  ADD CONSTRAINT `fk_member_profiles_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `role_permissions`
--
ALTER TABLE `role_permissions`
  ADD CONSTRAINT `fk_role_permissions_perm` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_role_permissions_role` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `users`
--
ALTER TABLE `users`
  ADD CONSTRAINT `fk_users_role` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
