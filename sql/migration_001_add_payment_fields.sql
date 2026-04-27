-- ============================================================
-- Migration 001: Add Payment Type and Mode fields
-- Date: 2026-04-19
-- ============================================================

-- Add payment_type and payment_mode to estimates table
ALTER TABLE `estimates` 
ADD COLUMN `payment_type` VARCHAR(50) DEFAULT 'Full' COMMENT 'Full, 50%, 75%, 100%' AFTER `gst`,
ADD COLUMN `payment_mode` VARCHAR(100) DEFAULT 'Not Specified' COMMENT 'Cash, Card, Bank Transfer, Cheque, UPI, etc.' AFTER `payment_type`;

-- Add company_logo_url, company_phone, company_email, company_hours, company_gst to a new settings table if not exists
CREATE TABLE IF NOT EXISTS `company_settings` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `key` VARCHAR(100) NOT NULL UNIQUE,
  `value` LONGTEXT,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Insert company details
INSERT INTO `company_settings` (`key`, `value`) VALUES
('company_name', 'Jungle Safari Bharat'),
('company_logo_url', 'https://junglesafaribharat.com/images/junglesafrilogo.jpeg'),
('company_phone_1', '+91-9151815121'),
('company_phone_2', '+91-9151815191'),
('company_email', 'junglesafaribharat@gmail.com'),
('company_hours', 'Sunday Closed, Mon - Sat 9:00 AM - 6:00 PM'),
('company_gst', '18AACCC0000X1Z0'),
('company_website', 'https://junglesafaribharat.com')
ON DUPLICATE KEY UPDATE `value` = VALUES(`value`);

-- Add company_hours and company_gst columns to leads table (optional, for reference)
ALTER TABLE `leads` 
ADD COLUMN `payment_type` VARCHAR(50) DEFAULT 'Not Set' COMMENT 'For booking' AFTER `status`,
ADD COLUMN `payment_mode` VARCHAR(100) DEFAULT 'Not Set' COMMENT 'For booking' AFTER `payment_type`,
ADD COLUMN `payment_status` VARCHAR(50) DEFAULT 'Pending' COMMENT 'Pending, Partial, Completed' AFTER `payment_mode`;

-- Add these columns to bookings if it exists
ALTER TABLE `bookings` 
ADD COLUMN IF NOT EXISTS `payment_type` VARCHAR(50) DEFAULT 'Full' COMMENT 'Full, 50%, 75%, 100%' AFTER `total_amount`,
ADD COLUMN IF NOT EXISTS `payment_mode` VARCHAR(100) DEFAULT 'Not Specified' COMMENT 'Cash, Card, Bank Transfer, Cheque, UPI, etc.' AFTER `payment_type`;

-- Create payment_history table to track payments
CREATE TABLE IF NOT EXISTS `payment_history` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `estimate_id` INT UNSIGNED,
  `booking_id` INT UNSIGNED,
  `lead_id` INT UNSIGNED,
  `amount` DECIMAL(10,2) NOT NULL,
  `payment_type` VARCHAR(50) NOT NULL, -- Full, 50%, 75%, 100%
  `payment_mode` VARCHAR(100) NOT NULL, -- Cash, Card, etc.
  `payment_date` DATE,
  `reference_no` VARCHAR(100), -- Cheque no, Transaction ID, etc.
  `notes` TEXT,
  `recorded_by` INT UNSIGNED,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`estimate_id`) REFERENCES `estimates`(`id`) ON DELETE SET NULL,
  FOREIGN KEY (`booking_id`) REFERENCES `bookings`(`id`) ON DELETE SET NULL,
  FOREIGN KEY (`lead_id`) REFERENCES `leads`(`id`) ON DELETE SET NULL,
  FOREIGN KEY (`recorded_by`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
