-- ============================================================
-- Safari CRM - Complete Database Schema
-- Site: junglesafaribharat.com
-- Created: 2026
-- Import this file via phpMyAdmin or run: mysql -u user -p db < schema.sql
-- ============================================================

SET NAMES utf8mb4;
SET time_zone = '+05:30';
SET foreign_key_checks = 0;

-- ── Roles ────────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `roles` (
  `id`         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `name`       VARCHAR(50) NOT NULL,          -- Admin, Manager, Employee
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `roles` (`id`, `name`) VALUES
(1, 'Admin'),
(2, 'Manager'),
(3, 'Employee');

-- ── Users (Team Members) ─────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `users` (
  `id`            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `role_id`       INT UNSIGNED NOT NULL DEFAULT 3,
  `name`          VARCHAR(100) NOT NULL,
  `email`         VARCHAR(150) NOT NULL UNIQUE,
  `mobile`        VARCHAR(15),
  `password_hash` VARCHAR(255) NOT NULL,      -- password_hash() bcrypt
  `status`        ENUM('active','inactive') DEFAULT 'active',
  `last_login`    DATETIME,
  `created_at`    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at`    TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`role_id`) REFERENCES `roles`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Default Admin: password = admin@123 (change after first login!)
INSERT INTO `users` (`role_id`,`name`,`email`,`mobile`,`password_hash`) VALUES
(1, 'Admin User', 'admin@junglesafaribharat.com', '9999999999',
 '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi');

-- ── Website / Lead Sources ────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `lead_sources` (
  `id`         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `name`       VARCHAR(100) NOT NULL,          -- Google Ads, Facebook, etc.
  `is_active`  TINYINT(1) DEFAULT 1,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `lead_sources` (`name`) VALUES
('Google Ads'),('Facebook Ads'),('Instagram'),('JustDial'),
('IndiaMART'),('Referral'),('Walk-in'),('WhatsApp'),('Website Form');

-- ── Leads ─────────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `leads` (
  `id`            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `name`          VARCHAR(100) NOT NULL,
  `mobile`        VARCHAR(15) NOT NULL,
  `email`         VARCHAR(150),
  `city`          VARCHAR(100),
  `state`         VARCHAR(100),
  `country`       VARCHAR(100),
  `address`       TEXT,
  `source_id`     INT UNSIGNED,
  `package`       VARCHAR(200),               -- Jim Corbett 3N4D
  `adults`        TINYINT UNSIGNED DEFAULT 2,
  `children`      TINYINT UNSIGNED DEFAULT 0,
  `travel_date`   DATE,
  `check_in`      DATE,
  `check_out`     DATE,
  `follow_up_date`DATE,
  `budget`        DECIMAL(10,2),
  `status`        ENUM('Generated','Contacted','Interested','Not Interested','Duplicate','Query','Converted') DEFAULT 'Generated',
  `assigned_by`   INT UNSIGNED,               -- user id who created/imported
  `assigned_to`   INT UNSIGNED,               -- employee assigned to
  `notes`         TEXT,
  `is_deleted`    TINYINT(1) DEFAULT 0,       -- soft delete
  `is_duplicate`  TINYINT(1) DEFAULT 0,
  `created_at`    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at`    TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`source_id`)   REFERENCES `lead_sources`(`id`) ON DELETE SET NULL,
  FOREIGN KEY (`assigned_by`) REFERENCES `users`(`id`) ON DELETE SET NULL,
  FOREIGN KEY (`assigned_to`) REFERENCES `users`(`id`) ON DELETE SET NULL,
  INDEX `idx_mobile`   (`mobile`),
  INDEX `idx_email`    (`email`),
  INDEX `idx_status`   (`status`),
  INDEX `idx_assigned` (`assigned_to`),
  INDEX `idx_created`  (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── Lead History / Timeline ───────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `lead_history` (
  `id`         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `lead_id`    INT UNSIGNED NOT NULL,
  `user_id`    INT UNSIGNED,                  -- who made this change
  `action`     VARCHAR(100) NOT NULL,         -- 'Status Changed', 'Note Added', etc.
  `old_value`  TEXT,
  `new_value`  TEXT,
  `note`       TEXT,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`lead_id`) REFERENCES `leads`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL,
  INDEX `idx_lead` (`lead_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── Customers ─────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `customers` (
  `id`          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `lead_id`     INT UNSIGNED,                 -- linked lead if converted
  `name`        VARCHAR(100) NOT NULL,
  `mobile`      VARCHAR(15) NOT NULL,
  `email`       VARCHAR(150),
  `city`        VARCHAR(100),
  `state`       VARCHAR(100),
  `address`     TEXT,
  `id_proof`    VARCHAR(50),                  -- Aadhaar, PAN, Passport
  `id_number`   VARCHAR(50),
  `created_at`  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at`  TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`lead_id`) REFERENCES `leads`(`id`) ON DELETE SET NULL,
  INDEX `idx_mobile` (`mobile`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── Hotels / Resorts ─────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `hotels` (
  `id`          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `name`        VARCHAR(200) NOT NULL,
  `location`    VARCHAR(200),
  `category`    ENUM('Budget','2 Star','3 Star','4 Star','5 Star','Luxury') DEFAULT '3 Star',
  `contact`     VARCHAR(15),
  `email`       VARCHAR(150),
  `rate_single` DECIMAL(8,2),
  `rate_double` DECIMAL(8,2),
  `rate_triple` DECIMAL(8,2),
  `is_active`   TINYINT(1) DEFAULT 1,
  `images`      TEXT COMMENT 'JSON array of image filenames',
  `pdf_brochure` VARCHAR(255) COMMENT 'PDF brochure filename',
  `notes`       TEXT,
  `created_at`  TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── Bookings ──────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `bookings` (
  `id`              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `booking_code`    VARCHAR(20) UNIQUE,       -- BK-2026-0001
  `lead_id`         INT UNSIGNED,
  `customer_id`     INT UNSIGNED NOT NULL,
  `hotel_id`        INT UNSIGNED,
  `package`         VARCHAR(200),
  `destination`     VARCHAR(200),
  `travel_date`     DATE,
  `return_date`     DATE,
  `nights`          TINYINT UNSIGNED,
  `adults`          TINYINT UNSIGNED DEFAULT 2,
  `children`        TINYINT UNSIGNED DEFAULT 0,
  `vehicle`         VARCHAR(100),
  `total_amount`    DECIMAL(10,2),
  `paid_amount`     DECIMAL(10,2) DEFAULT 0,
  `balance`         DECIMAL(10,2) DEFAULT 0 COMMENT 'Updated by trigger or app',
  `status`          ENUM('Confirmed','Pending','Cancelled','Completed') DEFAULT 'Pending',
  `created_by`      INT UNSIGNED,
  `notes`           TEXT,
  `created_at`      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at`      TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`lead_id`)     REFERENCES `leads`(`id`) ON DELETE SET NULL,
  FOREIGN KEY (`customer_id`) REFERENCES `customers`(`id`),
  FOREIGN KEY (`hotel_id`)    REFERENCES `hotels`(`id`) ON DELETE SET NULL,
  FOREIGN KEY (`created_by`)  REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── Estimates / Quotes ────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `estimates` (
  `id`              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `estimate_no`     VARCHAR(20) UNIQUE,          -- EST-2026-0001
  `lead_id`         INT UNSIGNED,
  `customer_name`   VARCHAR(100) NOT NULL,
  `mobile`          VARCHAR(15),
  `email`           VARCHAR(150),
  `website`         VARCHAR(100),
  `estimate_type`   VARCHAR(50),                 -- Cab, Hotel, Safari, Tour, Package, Addon
  `destination`     VARCHAR(200),
  `package`         VARCHAR(200),
  `details`         LONGTEXT,                    -- Itinerary and description
  `amount`          DECIMAL(10,2),
  `gst`             DECIMAL(5,2) DEFAULT 0,     -- GST percentage or amount
  `payment_status`  ENUM('Unpaid','Partial','Paid') DEFAULT 'Unpaid',
  `valid_till`      DATE,
  `status`          ENUM('Draft','Sent','Approved','Rejected') DEFAULT 'Draft',
  `service_data`    LONGTEXT COMMENT 'JSON - dynamic data (sanctuary, vehicle, hotel name, etc)',
  `items`           LONGTEXT COMMENT 'JSON - particulars table data',
  `inclusions`      LONGTEXT COMMENT 'JSON - array of inclusions',
  `exclusions`      LONGTEXT COMMENT 'JSON - array of exclusions',
  `terms`           LONGTEXT COMMENT 'JSON - terms and conditions',
  `created_by`      INT UNSIGNED,
  `assigned_to`     INT UNSIGNED,
  `created_at`      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at`      TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`lead_id`)   REFERENCES `leads`(`id`) ON DELETE SET NULL,
  FOREIGN KEY (`created_by`)REFERENCES `users`(`id`) ON DELETE SET NULL,
  FOREIGN KEY (`assigned_to`)REFERENCES `users`(`id`) ON DELETE SET NULL,
  INDEX `idx_estimate_no` (`estimate_no`),
  INDEX `idx_lead`        (`lead_id`),
  INDEX `idx_type`        (`estimate_type`),
  INDEX `idx_status`      (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── Audit Log ─────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `audit_log` (
  `id`         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_id`    INT UNSIGNED,
  `action`     VARCHAR(200) NOT NULL,
  `table_name` VARCHAR(50),
  `record_id`  INT UNSIGNED,
  `ip_address` VARCHAR(45),
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

SET foreign_key_checks = 1;

-- ============================================================
-- END OF SCHEMA
-- Import via: phpMyAdmin > Import > Select this file
-- ============================================================

-- ── Hotel Images & PDFs (added v1.1) ───────────────────────────────────
ALTER TABLE `hotels` ADD COLUMN IF NOT EXISTS `images` TEXT COMMENT 'JSON array of image filenames' AFTER `notes`;
ALTER TABLE `hotels` ADD COLUMN IF NOT EXISTS `pdfs` TEXT COMMENT 'JSON array of PDF filenames' AFTER `images`;

-- ── Hotel Media (images + PDFs) — run this if upgrading existing DB ──
ALTER TABLE `hotels` 
  ADD COLUMN IF NOT EXISTS `images`  TEXT COMMENT 'JSON array of image filenames',
  ADD COLUMN IF NOT EXISTS `pdf_brochure` VARCHAR(255) COMMENT 'PDF filename';

-- ─────────────────────────────────────────────────────────────────────
-- RUN THESE IF UPGRADING FROM OLDER VERSION (already have hotels table)
-- ─────────────────────────────────────────────────────────────────────
-- ALTER TABLE `hotels` ADD COLUMN IF NOT EXISTS `images` TEXT;
-- ALTER TABLE `hotels` ADD COLUMN IF NOT EXISTS `pdf_brochure` VARCHAR(255);
