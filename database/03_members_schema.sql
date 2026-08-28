-- ==============================================================================
-- Library Management System - Phase 3: Member Profiles Schema
-- Database: library_management_system
-- Engine: InnoDB | Charset: utf8mb4
-- ==============================================================================

USE `library_management_system`;

-- ------------------------------------------------------------------------------
-- Table structure for table `member_profiles`
-- Extends the core `users` table with library member-specific attributes
-- ------------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `member_profiles` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NOT NULL UNIQUE,
    `member_code` VARCHAR(50) NOT NULL UNIQUE,
    `address` TEXT NULL,
    `membership_date` DATE NOT NULL DEFAULT (CURRENT_DATE),
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT `fk_member_profiles_user` 
        FOREIGN KEY (`user_id`) 
        REFERENCES `users` (`id`) 
        ON DELETE CASCADE 
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------------------------
-- Seed sample member users (role_id = 3 / member)
-- Plain password for all seeded sample members: Member@123
-- Hash generated using password_hash('Member@123', PASSWORD_BCRYPT)
-- Statuses varied across: active, inactive, blocked for testing login guards
-- ------------------------------------------------------------------------------
INSERT INTO `users` (`id`, `full_name`, `email`, `phone`, `password`, `role_id`, `avatar`, `status`) VALUES
(2, 'John Doe', 'john.doe@example.com', '+1 (555) 111-2233', '$2y$10$jO4Z2OiLGmB330LMNbOgnuVELj0sp4U.So.CPxqK6StYCAKKJDdN.', 3, 'assets/images/default-avatar.svg', 'active'),
(3, 'Jane Smith', 'jane.smith@example.com', '+1 (555) 222-3344', '$2y$10$jO4Z2OiLGmB330LMNbOgnuVELj0sp4U.So.CPxqK6StYCAKKJDdN.', 3, 'assets/images/default-avatar.svg', 'active'),
(4, 'Michael Brown', 'michael.brown@example.com', '+1 (555) 333-4455', '$2y$10$jO4Z2OiLGmB330LMNbOgnuVELj0sp4U.So.CPxqK6StYCAKKJDdN.', 3, 'assets/images/default-avatar.svg', 'active'),
(5, 'Emily Davis', 'emily.davis@example.com', '+1 (555) 444-5566', '$2y$10$jO4Z2OiLGmB330LMNbOgnuVELj0sp4U.So.CPxqK6StYCAKKJDdN.', 3, 'assets/images/default-avatar.svg', 'active'),
(6, 'Robert Wilson', 'robert.wilson@example.com', '+1 (555) 555-6677', '$2y$10$jO4Z2OiLGmB330LMNbOgnuVELj0sp4U.So.CPxqK6StYCAKKJDdN.', 3, 'assets/images/default-avatar.svg', 'inactive'),
(7, 'Sarah Miller', 'sarah.miller@example.com', '+1 (555) 666-7788', '$2y$10$jO4Z2OiLGmB330LMNbOgnuVELj0sp4U.So.CPxqK6StYCAKKJDdN.', 3, 'assets/images/default-avatar.svg', 'blocked')
ON DUPLICATE KEY UPDATE 
    `full_name` = VALUES(`full_name`),
    `phone` = VALUES(`phone`),
    `password` = VALUES(`password`),
    `status` = VALUES(`status`);

-- ------------------------------------------------------------------------------
-- Seed corresponding member_profiles records
-- ------------------------------------------------------------------------------
INSERT INTO `member_profiles` (`id`, `user_id`, `member_code`, `address`, `membership_date`) VALUES
(1, 2, 'MEM-0001', '124 Elm Street, Springfield, IL 62701', '2024-01-15'),
(2, 3, 'MEM-0002', '456 Oak Avenue, Metropolis, NY 10001', '2024-02-20'),
(3, 4, 'MEM-0003', '789 Pine Road, Gotham, NJ 07001', '2024-03-10'),
(4, 5, 'MEM-0004', '321 Maple Lane, Star City, CA 90210', '2024-04-05'),
(5, 6, 'MEM-0005', '654 Birch Court, Central City, MO 64101', '2024-05-12'),
(6, 7, 'MEM-0006', '987 Cedar Blvd, Coast City, WA 98101', '2024-06-01')
ON DUPLICATE KEY UPDATE 
    `member_code` = VALUES(`member_code`),
    `address` = VALUES(`address`),
    `membership_date` = VALUES(`membership_date`);
