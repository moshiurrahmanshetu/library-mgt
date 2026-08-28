-- ==============================================================================
-- Library Management System - Phase 4: Book Issue & Return (Circulation) Schema
-- Database: library_management_system
-- Engine: InnoDB | Charset: utf8mb4
-- ==============================================================================

USE `library_management_system`;

-- ------------------------------------------------------------------------------
-- Table structure for table `borrow_records`
-- ------------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `borrow_records` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `book_id` INT NOT NULL,
    `member_id` INT NOT NULL,
    `issued_by` INT NOT NULL,
    `issue_date` DATE NOT NULL,
    `due_date` DATE NOT NULL,
    `return_date` DATE NULL,
    `fine_amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `fine_per_day` DECIMAL(10,2) NOT NULL DEFAULT 10.00,
    `status` ENUM('borrowed', 'returned') NOT NULL DEFAULT 'borrowed',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT `fk_borrow_book`
        FOREIGN KEY (`book_id`)
        REFERENCES `books` (`id`)
        ON DELETE RESTRICT
        ON UPDATE CASCADE,
    CONSTRAINT `fk_borrow_member`
        FOREIGN KEY (`member_id`)
        REFERENCES `users` (`id`)
        ON DELETE RESTRICT
        ON UPDATE CASCADE,
    CONSTRAINT `fk_borrow_issuer`
        FOREIGN KEY (`issued_by`)
        REFERENCES `users` (`id`)
        ON DELETE RESTRICT
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------------------------
-- Seed sample borrow records (mix of active, overdue, and returned with fine)
-- Assumes: Admin (user_id=1), Members (user_id=2,3,4,5), Books (book_id=1,4,6,8,10)
-- ------------------------------------------------------------------------------
INSERT INTO `borrow_records` (`id`, `book_id`, `member_id`, `issued_by`, `issue_date`, `due_date`, `return_date`, `fine_amount`, `fine_per_day`, `status`) VALUES
-- Active loan (On time: due in 9 days)
(1, 1, 2, 1, DATE_SUB(CURRENT_DATE, INTERVAL 5 DAY), DATE_ADD(CURRENT_DATE, INTERVAL 9 DAY), NULL, 0.00, 10.00, 'borrowed'),

-- Active loan (Overdue: due 10 days ago)
(2, 4, 3, 1, DATE_SUB(CURRENT_DATE, INTERVAL 24 DAY), DATE_SUB(CURRENT_DATE, INTERVAL 10 DAY), NULL, 0.00, 10.00, 'borrowed'),

-- Active loan (On time: due in 12 days)
(3, 8, 4, 1, DATE_SUB(CURRENT_DATE, INTERVAL 2 DAY), DATE_ADD(CURRENT_DATE, INTERVAL 12 DAY), NULL, 0.00, 10.00, 'borrowed'),

-- Returned loan (Returned 5 days late: 5 * 10 = 50.00 fine)
(4, 6, 2, 1, DATE_SUB(CURRENT_DATE, INTERVAL 30 DAY), DATE_SUB(CURRENT_DATE, INTERVAL 16 DAY), DATE_SUB(CURRENT_DATE, INTERVAL 11 DAY), 50.00, 10.00, 'returned'),

-- Returned loan (Returned on time: 0.00 fine)
(5, 10, 5, 1, DATE_SUB(CURRENT_DATE, INTERVAL 15 DAY), DATE_SUB(CURRENT_DATE, INTERVAL 1 DAY), DATE_SUB(CURRENT_DATE, INTERVAL 2 DAY), 0.00, 10.00, 'returned')
ON DUPLICATE KEY UPDATE 
    `book_id` = VALUES(`book_id`),
    `member_id` = VALUES(`member_id`),
    `issued_by` = VALUES(`issued_by`),
    `issue_date` = VALUES(`issue_date`),
    `due_date` = VALUES(`due_date`),
    `return_date` = VALUES(`return_date`),
    `fine_amount` = VALUES(`fine_amount`),
    `status` = VALUES(`status`);

-- ------------------------------------------------------------------------------
-- Synchronize available copies for currently active borrowed books (Books 1, 4, 8)
-- ------------------------------------------------------------------------------
UPDATE `books` SET `available_copies` = `total_copies` - 1 WHERE `id` IN (1, 4, 8) AND `available_copies` = `total_copies`;
