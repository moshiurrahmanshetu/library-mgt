-- ==============================================================================
-- Library Management System - Phase 5: Fine & Payment Management Schema
-- Database: library_management_system
-- Engine: InnoDB | Charset: utf8mb4
-- ==============================================================================

USE `library_management_system`;

-- ------------------------------------------------------------------------------
-- Table structure for table `fine_payments`
-- ------------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `fine_payments` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `borrow_id` INT NOT NULL,
    `amount_paid` DECIMAL(10,2) NOT NULL,
    `payment_date` DATE NOT NULL DEFAULT (CURRENT_DATE),
    `received_by` INT NOT NULL,
    `notes` TEXT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_fine_payments_borrow` 
        FOREIGN KEY (`borrow_id`) 
        REFERENCES `borrow_records` (`id`) 
        ON DELETE RESTRICT 
        ON UPDATE CASCADE,
    CONSTRAINT `fk_fine_payments_receiver` 
        FOREIGN KEY (`received_by`) 
        REFERENCES `users` (`id`) 
        ON DELETE RESTRICT 
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------------------------
-- Ensure sample borrow records with fines exist for testing all payment states
-- Record 4: Fine $50.00 (John Doe) -> will be Partially Paid ($20.00 paid, $30.00 due)
-- Record 6: Fine $30.00 (Jane Smith) -> will be Fully Paid ($30.00 paid, $0.00 due)
-- Record 7: Fine $40.00 (Michael Brown) -> will be Completely Unpaid ($0.00 paid, $40.00 due)
-- ------------------------------------------------------------------------------
INSERT INTO `borrow_records` (`id`, `book_id`, `member_id`, `issued_by`, `issue_date`, `due_date`, `return_date`, `fine_amount`, `fine_per_day`, `status`) VALUES
(6, 2, 3, 1, DATE_SUB(CURRENT_DATE, INTERVAL 25 DAY), DATE_SUB(CURRENT_DATE, INTERVAL 11 DAY), DATE_SUB(CURRENT_DATE, INTERVAL 8 DAY), 30.00, 10.00, 'returned'),
(7, 3, 4, 1, DATE_SUB(CURRENT_DATE, INTERVAL 20 DAY), DATE_SUB(CURRENT_DATE, INTERVAL 6 DAY), DATE_SUB(CURRENT_DATE, INTERVAL 2 DAY), 40.00, 10.00, 'returned')
ON DUPLICATE KEY UPDATE 
    `fine_amount` = VALUES(`fine_amount`),
    `status` = VALUES(`status`),
    `return_date` = VALUES(`return_date`);

-- ------------------------------------------------------------------------------
-- Seed sample payments
-- ------------------------------------------------------------------------------
INSERT INTO `fine_payments` (`id`, `borrow_id`, `amount_paid`, `payment_date`, `received_by`, `notes`) VALUES
-- Partial payment on Record 4 ($20 of $50)
(1, 4, 20.00, DATE_SUB(CURRENT_DATE, INTERVAL 5 DAY), 1, 'Partial cash payment received at circulation desk.'),

-- Full payment on Record 6 ($30 of $30)
(2, 6, 30.00, DATE_SUB(CURRENT_DATE, INTERVAL 6 DAY), 1, 'Full settlement via debit card transaction.')
ON DUPLICATE KEY UPDATE 
    `amount_paid` = VALUES(`amount_paid`),
    `payment_date` = VALUES(`payment_date`),
    `notes` = VALUES(`notes`);
