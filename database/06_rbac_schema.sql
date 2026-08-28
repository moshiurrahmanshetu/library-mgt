-- ==============================================================================
-- Library Management System - Phase 7: RBAC Permissions & Role Mappings Schema
-- Database: library_management_system
-- Engine: InnoDB | Charset: utf8mb4
-- ==============================================================================

USE `library_management_system`;

-- ------------------------------------------------------------------------------
-- Extend `roles` table with description column if not present
-- ------------------------------------------------------------------------------
SET @dbname = DATABASE();
SET @tablename = "roles";
SET @columnname = "description";
SET @preparedStatement = (SELECT IF(
  (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
    WHERE
      (TABLE_SCHEMA = @dbname)
      AND (TABLE_NAME = @tablename)
      AND (COLUMN_NAME = @columnname)
  ) > 0,
  "SELECT 1",
  "ALTER TABLE `roles` ADD COLUMN `description` VARCHAR(255) NULL AFTER `role_name`;"
));
PREPARE alterIfNotExists FROM @preparedStatement;
EXECUTE alterIfNotExists;
DEALLOCATE PREPARE alterIfNotExists;

-- Update descriptions for existing core roles
UPDATE `roles` SET `description` = 'Full administrative system access' WHERE `role_name` = 'admin';
UPDATE `roles` SET `description` = 'Catalog, member, and circulation staff' WHERE `role_name` = 'librarian';
UPDATE `roles` SET `description` = 'Registered library member / reader' WHERE `role_name` = 'member';

-- ------------------------------------------------------------------------------
-- Table structure for table `permissions`
-- ------------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `permissions` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `permission_key` VARCHAR(60) NOT NULL UNIQUE,
    `permission_label` VARCHAR(100) NOT NULL,
    `module_group` VARCHAR(50) NOT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------------------------
-- Table structure for table `role_permissions` (Pivot Table)
-- ------------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `role_permissions` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `role_id` INT NOT NULL,
    `permission_id` INT NOT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_role_permissions_role` 
        FOREIGN KEY (`role_id`) 
        REFERENCES `roles` (`id`) 
        ON DELETE CASCADE 
        ON UPDATE CASCADE,
    CONSTRAINT `fk_role_permissions_perm` 
        FOREIGN KEY (`permission_id`) 
        REFERENCES `permissions` (`id`) 
        ON DELETE CASCADE 
        ON UPDATE CASCADE,
    UNIQUE KEY `unique_role_permission` (`role_id`, `permission_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------------------------
-- Seed Master Permissions Catalog
-- ------------------------------------------------------------------------------
INSERT INTO `permissions` (`id`, `permission_key`, `permission_label`, `module_group`) VALUES
(1,  'books.manage',       'Manage Books (Add, Edit, Delete)',            'Books'),
(2,  'books.browse',       'Browse Book Catalog',                         'Books'),
(3,  'categories.manage',  'Manage Categories (Add, Edit, Delete)',       'Categories'),
(4,  'members.manage',     'Manage Member Accounts & Profiles',           'Members'),
(5,  'borrow.manage',      'Circulation Desk (Issue & Return Books)',     'Circulation'),
(6,  'borrow.view_own',    'View Own Borrowed Books & History',           'Circulation'),
(7,  'fines.manage',       'Manage Fines & Record Payments',              'Finances'),
(8,  'fines.view_own',     'View Own Fines & Payment History',            'Finances'),
(9,  'reports.view',       'View & Export System Reports (CSV/PDF/Print)','Analytics'),
(10, 'users.manage',       'Manage All System Users (All Roles)',         'Administration'),
(11, 'roles.manage',       'Manage Roles & Assign Permissions',           'Administration')
ON DUPLICATE KEY UPDATE
    `permission_label` = VALUES(`permission_label`),
    `module_group`     = VALUES(`module_group`);

-- ------------------------------------------------------------------------------
-- Seed Role Permissions Mapping
-- Assumes Core Roles: admin (1), librarian (2), member (3)
-- ------------------------------------------------------------------------------

-- 1. Admin Role (Full unrestricted access across all 11 permissions)
INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES
(1, 1), (1, 2), (1, 3), (1, 4), (1, 5), (1, 6), (1, 7), (1, 8), (1, 9), (1, 10), (1, 11)
ON DUPLICATE KEY UPDATE `permission_id` = VALUES(`permission_id`);

-- 2. Librarian Role (Catalog, Members, Circulation, Fines, Reports)
INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES
(2, 1), (2, 2), (2, 3), (2, 4), (2, 5), (2, 7), (2, 9)
ON DUPLICATE KEY UPDATE `permission_id` = VALUES(`permission_id`);

-- 3. Member Role (Catalog Browse, Own Loans, Own Fines)
INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES
(3, 2), (3, 6), (3, 8)
ON DUPLICATE KEY UPDATE `permission_id` = VALUES(`permission_id`);
