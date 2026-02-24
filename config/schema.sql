-- Hostel Complaint Management System
-- Run this file once to set up the database

CREATE DATABASE IF NOT EXISTS `lab` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `lab`;

CREATE TABLE IF NOT EXISTS `hosteller` (
    `hosteller_id` INT AUTO_INCREMENT PRIMARY KEY,
    `name`         VARCHAR(100) NOT NULL,
    `email`        VARCHAR(150) NOT NULL UNIQUE,
    `phone`        VARCHAR(20) NOT NULL,
    `password`     VARCHAR(255) NOT NULL,
    `created_at`   DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS `category` (
    `category_id` INT AUTO_INCREMENT PRIMARY KEY,
    `name`        VARCHAR(100) NOT NULL UNIQUE
) ENGINE=InnoDB;

INSERT IGNORE INTO `category` (`name`) VALUES
    ('Electricity'),
    ('Water Supply'),
    ('Internet / WiFi'),
    ('Cleanliness'),
    ('Furniture'),
    ('Food Quality'),
    ('Security'),
    ('Other');

CREATE TABLE IF NOT EXISTS `complaint` (
    `complaint_id`   INT AUTO_INCREMENT PRIMARY KEY,
    `hosteller_id`   INT NOT NULL,
    `category_id`    INT NOT NULL,
    `severity`       ENUM('Low','Medium','High') NOT NULL DEFAULT 'Low',
    `description`    TEXT NOT NULL,
    `created_at`     DATETIME DEFAULT CURRENT_TIMESTAMP,
    `current_status` ENUM('Pending','In Progress','Resolved','Rejected') NOT NULL DEFAULT 'Pending',
    FOREIGN KEY (`hosteller_id`) REFERENCES `hosteller`(`hosteller_id`) ON DELETE CASCADE,
    FOREIGN KEY (`category_id`) REFERENCES `category`(`category_id`) ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS `complaint_status_history` (
    `id`           INT AUTO_INCREMENT PRIMARY KEY,
    `complaint_id` INT NOT NULL,
    `old_status`   VARCHAR(50) NOT NULL,
    `new_status`   VARCHAR(50) NOT NULL,
    `changed_at`   DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`complaint_id`) REFERENCES `complaint`(`complaint_id`) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS `complaint_action` (
    `action_id`    INT AUTO_INCREMENT PRIMARY KEY,
    `complaint_id` INT NOT NULL,
    `action_text`  TEXT NOT NULL,
    `action_time`  DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`complaint_id`) REFERENCES `complaint`(`complaint_id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Admin table (separate from hostelleres)
CREATE TABLE IF NOT EXISTS `admin` (
    `admin_id`   INT AUTO_INCREMENT PRIMARY KEY,
    `username`   VARCHAR(50) NOT NULL UNIQUE,
    `password`   VARCHAR(255) NOT NULL
) ENGINE=InnoDB;

-- Default admin: username=admin, password=admin123 (change in production!)
INSERT IGNORE INTO `admin` (`username`, `password`)
VALUES ('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi');
-- ^ bcrypt hash of "admin123" (password_hash('admin123', PASSWORD_DEFAULT))
