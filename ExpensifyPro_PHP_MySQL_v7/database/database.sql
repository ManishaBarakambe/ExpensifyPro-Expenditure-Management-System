-- ============================================================================
-- ExpensifyPro: Expenditure Management System — MySQL Database Script
-- Import this file into phpMyAdmin (http://localhost/phpmyadmin)
-- ============================================================================

CREATE DATABASE IF NOT EXISTS `expensify_pro`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `expensify_pro`;

CREATE TABLE IF NOT EXISTS `users` (
    `user_id` INT AUTO_INCREMENT PRIMARY KEY,
    `full_name` VARCHAR(100) NOT NULL,
    `email` VARCHAR(120) NOT NULL UNIQUE,
    `password_hash` VARCHAR(255) NOT NULL,
    `monthly_budget` DECIMAL(12,2) NOT NULL DEFAULT 50000.00,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS `categories` (
    `category_id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NOT NULL,
    `name` VARCHAR(60) NOT NULL,
    `monthly_limit` DECIMAL(12,2) NOT NULL DEFAULT 5000.00,
    `color_hex` VARCHAR(10) DEFAULT '#7c3aed',
    CONSTRAINT `fk_categories_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS `expenses` (
    `expense_id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NOT NULL,
    `category_id` INT NOT NULL,
    `title` VARCHAR(150) NOT NULL,
    `amount` DECIMAL(12,2) NOT NULL,
    `expense_date` DATE NOT NULL,
    `payment_mode` ENUM('UPI','Credit Card','Debit Card','Cash','Net Banking') DEFAULT 'UPI',
    `notes` TEXT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_expenses_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`user_id`) ON DELETE CASCADE,
    CONSTRAINT `fk_expenses_category` FOREIGN KEY (`category_id`) REFERENCES `categories`(`category_id`) ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS `recurring_bills` (
    `recurring_id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NOT NULL,
    `category_id` INT NOT NULL,
    `title` VARCHAR(150) NOT NULL,
    `amount` DECIMAL(12,2) NOT NULL,
    `billing_cycle` ENUM('Monthly','Weekly','Quarterly','Yearly') DEFAULT 'Monthly',
    `next_due_date` DATE NOT NULL,
    `payment_mode` ENUM('UPI','Credit Card','Debit Card','Cash','Net Banking') DEFAULT 'UPI',
    `is_active` TINYINT(1) DEFAULT 1,
    CONSTRAINT `fk_recurring_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`user_id`) ON DELETE CASCADE,
    CONSTRAINT `fk_recurring_category` FOREIGN KEY (`category_id`) REFERENCES `categories`(`category_id`) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- Demo Account (Email: demo@expensifypro.in | Password: password123)
INSERT INTO `users` (`user_id`, `full_name`, `email`, `password_hash`, `monthly_budget`)
VALUES (1, 'Manisha Barakambe', 'demo@expensifypro.in', '$2y$12$BRmh1oONkFlv6ETCg0dMpeJgbd3WMkATurRDq.pON7dIqzJ8qCovG', 60000.00)
ON DUPLICATE KEY UPDATE `email` = `email`, `password_hash` = VALUES(`password_hash`);

INSERT INTO `categories` (`category_id`, `user_id`, `name`, `monthly_limit`, `color_hex`) VALUES
(1, 1, 'Housing & Rent', 20000.00, '#7c3aed'),
(2, 1, 'Food & Dining', 9000.00, '#f59e0b'),
(3, 1, 'Transportation', 6000.00, '#06b6d4'),
(4, 1, 'Utilities & Bills', 6500.00, '#10b981'),
(5, 1, 'Shopping', 7500.00, '#ec4899'),
(6, 1, 'Health & Fitness', 4500.00, '#ef4444'),
(7, 1, 'Entertainment', 4000.00, '#8b5cf6')
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`);

INSERT INTO `expenses` (`user_id`, `category_id`, `title`, `amount`, `expense_date`, `payment_mode`, `notes`) VALUES
(1, 1, 'Monthly Apartment Rent', 16500.00, DATE_FORMAT(CURDATE(), '%Y-%m-02'), 'Net Banking', 'Monthly house rent'),
(1, 4, 'Electricity & Broadband Bill', 2450.00, DATE_FORMAT(CURDATE(), '%Y-%m-05'), 'UPI', 'MSEDCL + Fiber internet'),
(1, 2, 'Weekly Organic Groceries', 2890.00, DATE_FORMAT(CURDATE(), '%Y-%m-07'), 'UPI', 'Fresh vegetables and staples'),
(1, 3, 'EV Charging & Metro Pass', 1420.00, DATE_FORMAT(CURDATE(), '%Y-%m-09'), 'UPI', 'Commute pass'),
(1, 5, 'Technical Books & Desk Lamp', 3250.00, DATE_FORMAT(CURDATE(), '%Y-%m-11'), 'Credit Card', 'Study setup'),
(1, 6, 'Gym Membership Renewal', 1800.00, DATE_FORMAT(CURDATE(), '%Y-%m-12'), 'Debit Card', 'Monthly fitness'),
(1, 2, 'Team Dinner & Coffee', 1640.00, DATE_FORMAT(CURDATE(), '%Y-%m-14'), 'UPI', 'Group project celebration'),
(1, 7, 'Cloud Storage & OTT Bundle', 899.00, DATE_FORMAT(CURDATE(), '%Y-%m-15'), 'Credit Card', 'Monthly subscriptions');

INSERT INTO `recurring_bills` (`user_id`, `category_id`, `title`, `amount`, `billing_cycle`, `next_due_date`, `payment_mode`, `is_active`) VALUES
(1, 1, 'Apartment Rent Auto-Pay', 16500.00, 'Monthly', DATE_FORMAT(DATE_ADD(CURDATE(), INTERVAL 1 MONTH), '%Y-%m-02'), 'Net Banking', 1),
(1, 4, 'Fiber Broadband & Electricity', 2450.00, 'Monthly', DATE_FORMAT(DATE_ADD(CURDATE(), INTERVAL 1 MONTH), '%Y-%m-05'), 'UPI', 1),
(1, 6, 'Gym Membership Plan', 1800.00, 'Monthly', DATE_FORMAT(DATE_ADD(CURDATE(), INTERVAL 1 MONTH), '%Y-%m-12'), 'Debit Card', 1),
(1, 7, 'Cloud & Streaming Bundle', 899.00, 'Monthly', DATE_FORMAT(DATE_ADD(CURDATE(), INTERVAL 1 MONTH), '%Y-%m-15'), 'Credit Card', 1);
