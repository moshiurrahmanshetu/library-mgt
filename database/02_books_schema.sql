-- ==============================================================================
-- Library Management System - Phase 2: Books & Categories Schema
-- Database: library_management_system
-- Engine: InnoDB | Charset: utf8mb4
-- ==============================================================================

USE `library_management_system`;

-- ------------------------------------------------------------------------------
-- Table structure for table `categories`
-- ------------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `categories` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `category_name` VARCHAR(100) NOT NULL UNIQUE,
    `description` TEXT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------------------------
-- Table structure for table `books`
-- ------------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `books` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `accession_number` VARCHAR(50) NOT NULL UNIQUE,
    `isbn` VARCHAR(30) NULL,
    `title` VARCHAR(255) NOT NULL,
    `author` VARCHAR(255) NOT NULL,
    `category_id` INT NOT NULL,
    `publisher` VARCHAR(150) NULL,
    `publication_year` INT NULL,
    `shelf_location` VARCHAR(50) NULL,
    `total_copies` INT NOT NULL DEFAULT 1,
    `available_copies` INT NOT NULL DEFAULT 1,
    `status` ENUM('available', 'unavailable') NOT NULL DEFAULT 'available',
    `description` TEXT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT `fk_books_category` 
        FOREIGN KEY (`category_id`) 
        REFERENCES `categories` (`id`) 
        ON DELETE RESTRICT 
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------------------------
-- Seed sample categories (6 categories)
-- ------------------------------------------------------------------------------
INSERT INTO `categories` (`id`, `category_name`, `description`) VALUES
(1, 'Programming', 'Books on software engineering, algorithms, data structures, and computer programming languages.'),
(2, 'Database', 'Relational database architecture, SQL, NoSQL systems, indexing, and data modeling.'),
(3, 'Mathematics', 'Discrete mathematics, linear algebra, calculus, probability, and statistics.'),
(4, 'Science', 'Physics, chemistry, biology, environmental sciences, and cosmology.'),
(5, 'Literature', 'Classic literature, world fiction, drama, poetry, and literary criticism.'),
(6, 'History', 'World history, civilizations, archaeological discoveries, and historical biographies.')
ON DUPLICATE KEY UPDATE `category_name` = VALUES(`category_name`), `description` = VALUES(`description`);

-- ------------------------------------------------------------------------------
-- Seed sample books (12 books across categories)
-- ------------------------------------------------------------------------------
INSERT INTO `books` (`id`, `accession_number`, `isbn`, `title`, `author`, `category_id`, `publisher`, `publication_year`, `shelf_location`, `total_copies`, `available_copies`, `status`, `description`) VALUES
(1, 'ACC-PROG-001', '978-0132350884', 'Clean Code: A Handbook of Agile Software Craftsmanship', 'Robert C. Martin', 1, 'Prentice Hall', 2008, 'Shelf A-101', 5, 5, 'available', 'Even bad code can function. But if code isn\'t clean, it can bring a development organization to its knees.'),
(2, 'ACC-PROG-002', '978-0201633610', 'Design Patterns: Elements of Reusable Object-Oriented Software', 'Erich Gamma, Richard Helm, Ralph Johnson, John Vlissides', 1, 'Addison-Wesley', 1994, 'Shelf A-102', 4, 4, 'available', 'Captures a wealth of experience about the design of object-oriented software by four top-notch designers.'),
(3, 'ACC-PROG-003', '978-0596517748', 'JavaScript: The Good Parts', 'Douglas Crockford', 1, 'O\'Reilly Media', 2008, 'Shelf A-103', 3, 3, 'available', 'Uncovers the reliable, readable, and maintainable subsets of JavaScript.'),
(4, 'ACC-DB-001', '978-0133970777', 'Fundamentals of Database Systems (7th Edition)', 'Ramez Elmasri, Shamkant B. Navathe', 2, 'Pearson', 2015, 'Shelf B-201', 4, 4, 'available', 'Comprehensive introduction to database modeling, normalization, transaction processing, and query optimization.'),
(5, 'ACC-DB-002', '978-1492080510', 'High Performance MySQL (4th Edition)', 'Silvia Botros, Jeremy Tinley', 2, 'O\'Reilly Media', 2021, 'Shelf B-202', 3, 3, 'available', 'Covers advanced MySQL performance tuning, replication, clustering, and cloud scalability.'),
(6, 'ACC-MATH-001', '978-0073383095', 'Discrete Mathematics and Its Applications', 'Kenneth H. Rosen', 3, 'McGraw-Hill', 2018, 'Shelf C-301', 6, 6, 'available', 'A focused introduction to mathematical reasoning, combinatorial analysis, sets, relations, and graphs.'),
(7, 'ACC-MATH-002', '978-0134437774', 'Calculus: Early Transcendentals', 'James Stewart', 3, 'Cengage Learning', 2015, 'Shelf C-302', 4, 4, 'available', 'Widely acclaimed for mathematical precision, accuracy, and outstanding problem sets.'),
(8, 'ACC-SCI-001', '978-0553380163', 'A Brief History of Time', 'Stephen Hawking', 4, 'Bantam Books', 1998, 'Shelf D-401', 5, 5, 'available', 'Landmark volume in science writing by one of the greatest minds of our time on black holes and quantum cosmology.'),
(9, 'ACC-SCI-002', '978-0393609394', 'Astrophysics for People in a Hurry', 'Neil deGrasse Tyson', 4, 'W. W. Norton & Company', 2017, 'Shelf D-402', 3, 3, 'available', 'A quick, mind-expanding guide to the essential cosmos from the Big Bang to quantum mechanics.'),
(10, 'ACC-LIT-001', '978-0451524935', '1984', 'George Orwell', 5, 'Signet Classic', 1949, 'Shelf E-501', 5, 5, 'available', 'A chilling prophecy about the future and the perils of totalitarianism and psychological manipulation.'),
(11, 'ACC-LIT-002', '978-0060935467', 'To Kill a Mockingbird', 'Harper Lee', 5, 'Harper Perennial', 1960, 'Shelf E-502', 4, 4, 'available', 'A gripping, heart-wrenching story of racial injustice and the destruction of innocence in the American South.'),
(12, 'ACC-HIST-001', '978-0062316097', 'Sapiens: A Brief History of Humankind', 'Yuval Noah Harari', 6, 'Harper', 2015, 'Shelf F-601', 6, 6, 'available', 'Explores how biology and history have defined us and enhanced our understanding of what it means to be human.')
ON DUPLICATE KEY UPDATE 
    `isbn` = VALUES(`isbn`), 
    `title` = VALUES(`title`), 
    `author` = VALUES(`author`), 
    `category_id` = VALUES(`category_id`), 
    `publisher` = VALUES(`publisher`), 
    `publication_year` = VALUES(`publication_year`), 
    `shelf_location` = VALUES(`shelf_location`), 
    `total_copies` = VALUES(`total_copies`), 
    `available_copies` = VALUES(`available_copies`), 
    `status` = VALUES(`status`), 
    `description` = VALUES(`description`);
