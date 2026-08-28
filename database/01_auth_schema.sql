-- ==============================================================================
-- Library Management System - Phase 1: Authentication & Role Management Schema
-- Database: library_management_system
-- Engine: InnoDB | Charset: utf8mb4
-- ==============================================================================

CREATE DATABASE IF NOT EXISTS `library_management_system`
DEFAULT CHARACTER SET utf8mb4 
COLLATE utf8mb4_unicode_ci;

USE `library_management_system`;

-- Disable foreign key checks for clean recreation
SET FOREIGN_KEY_CHECKS = 0;

-- Drop dependent tables first
DROP TABLE IF EXISTS `users`;
DROP TABLE IF EXISTS `roles`;

-- Re-enable foreign key checks
SET FOREIGN_KEY_CHECKS = 1;

-- ------------------------------------------------------------------------------
-- Table structure for table `roles`
-- ------------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `roles` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `role_name` VARCHAR(50) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------------------------
-- Seed default roles
-- ------------------------------------------------------------------------------
INSERT INTO `roles` (`id`, `role_name`) VALUES
(1, 'admin'),
(2, 'librarian'),
(3, 'member');

-- ------------------------------------------------------------------------------
-- Table structure for table `users`
-- ------------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `users` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `full_name` VARCHAR(100) NOT NULL,
    `email` VARCHAR(150) NOT NULL UNIQUE,
    `phone` VARCHAR(30) NULL,
    `password` VARCHAR(255) NOT NULL,
    `role_id` INT NOT NULL,
    `avatar` VARCHAR(255) NOT NULL DEFAULT 'assets/images/default-avatar.svg',
    `status` ENUM('active', 'inactive', 'blocked') NOT NULL DEFAULT 'active',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT `fk_users_role` 
        FOREIGN KEY (`role_id`) 
        REFERENCES `roles` (`id`) 
        ON DELETE RESTRICT 
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------------------------
-- Seed default Administrator account
-- Plain password for testing: Admin@12345
-- Hash generated using password_hash('Admin@12345', PASSWORD_BCRYPT)
-- ------------------------------------------------------------------------------
INSERT INTO `users` (`id`, `full_name`, `email`, `phone`, `password`, `role_id`, `avatar`, `status`) VALUES
(1, 'System Administrator', 'admin@library.com', '+1 (555) 019-2834', '$2y$10$XXuQrFtGJWZVddEoIRsQcu.0g0UkOBLha60VwCvn1cR8Y2CP5O2PC', 1, 'assets/images/default-avatar.svg', 'active');
