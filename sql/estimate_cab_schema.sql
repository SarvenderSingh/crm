-- ============================================================
-- ESTIMATE CAB SCHEMA UPDATES
-- Run these queries to add/update estimate-related tables
-- ============================================================

-- ── ESTIMATES TABLE (if not exists from earlier schema) ──
CREATE TABLE IF NOT EXISTS `estimates` (
  `id`              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `estimate_no`     VARCHAR(20) UNIQUE,
  `lead_id`         INT UNSIGNED,
  `customer_name`   VARCHAR(100) NOT NULL,
  `mobile`          VARCHAR(15),
  `email`           VARCHAR(150),
  `state`           VARCHAR(100),
  `address`         TEXT,
  `country`         VARCHAR(100) DEFAULT 'India',
  `company`         VARCHAR(100),
  `gstin`           VARCHAR(20),
  `estimate_type`   VARCHAR(50),
  `vehicle_type`    VARCHAR(100),
  `total_amount`    DECIMAL(10,2),
  `gst_percent`     DECIMAL(5,2) DEFAULT 0,
  `gst_amount`      DECIMAL(10,2) DEFAULT 0,
  `pg_charges`      DECIMAL(10,2) DEFAULT 0,
  `final_amount`    DECIMAL(10,2),
  `status`          ENUM('Draft','Sent','Approved','Rejected','Converted') DEFAULT 'Draft',
  `valid_till`      DATE,
  `service_data`    LONGTEXT COMMENT 'JSON - trip details, halts, etc',
  `items`           LONGTEXT COMMENT 'JSON - pricing items',
  `inclusions`      LONGTEXT COMMENT 'JSON - inclusions array',
  `exclusions`      LONGTEXT COMMENT 'JSON - exclusions array',
  `terms`           LONGTEXT COMMENT 'JSON - terms array',
  `itinerary`       LONGTEXT COMMENT 'JSON - itinerary details',
  `created_by`      INT UNSIGNED,
  `assigned_to`     INT UNSIGNED,
  `created_at`      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at`      TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`lead_id`)    REFERENCES `leads`(`id`) ON DELETE SET NULL,
  FOREIGN KEY (`created_by`) REFERENCES `users`(`id`) ON DELETE SET NULL,
  FOREIGN KEY (`assigned_to`)REFERENCES `users`(`id`) ON DELETE SET NULL,
  INDEX `idx_estimate_no` (`estimate_no`),
  INDEX `idx_lead_id`     (`lead_id`),
  INDEX `idx_type`        (`estimate_type`),
  INDEX `idx_status`      (`status`),
  INDEX `idx_created_at`  (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── ESTIMATE ITEMS (for detailed line items, optional) ──
CREATE TABLE IF NOT EXISTS `estimate_items` (
  `id`          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `estimate_id` INT UNSIGNED NOT NULL,
  `particular`  VARCHAR(255),
  `amount`      DECIMAL(10,2),
  `discount`    DECIMAL(5,2) DEFAULT 0,
  `discount_pct` DECIMAL(5,2) DEFAULT 0,
  `net_amount`  DECIMAL(10,2),
  `sort_order`  INT DEFAULT 0,
  FOREIGN KEY (`estimate_id`) REFERENCES `estimates`(`id`) ON DELETE CASCADE,
  INDEX `idx_estimate_id` (`estimate_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── ESTIMATE ITINERARY (for day-wise details) ──
CREATE TABLE IF NOT EXISTS `estimate_itinerary` (
  `id`          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `estimate_id` INT UNSIGNED NOT NULL,
  `day_number`  TINYINT,
  `title`       VARCHAR(255),
  `description` LONGTEXT,
  `activities`  LONGTEXT COMMENT 'JSON array of activities',
  `meals`       VARCHAR(100) COMMENT 'B,L,D combinations',
  `sort_order`  INT DEFAULT 0,
  FOREIGN KEY (`estimate_id`) REFERENCES `estimates`(`id`) ON DELETE CASCADE,
  INDEX `idx_estimate_id` (`estimate_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── ESTIMATE INCLUSIONS/EXCLUSIONS ──
CREATE TABLE IF NOT EXISTS `estimate_inclusions_exclusions` (
  `id`          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `estimate_id` INT UNSIGNED NOT NULL,
  `type`        ENUM('Inclusion','Exclusion'),
  `description` VARCHAR(255),
  `sort_order`  INT DEFAULT 0,
  FOREIGN KEY (`estimate_id`) REFERENCES `estimates`(`id`) ON DELETE CASCADE,
  INDEX `idx_estimate_id` (`estimate_id`),
  INDEX `idx_type` (`type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── Update LEADS table to add company, gstin fields if needed ──
ALTER TABLE `leads` ADD COLUMN IF NOT EXISTS `company` VARCHAR(100);
ALTER TABLE `leads` ADD COLUMN IF NOT EXISTS `gstin` VARCHAR(20);

-- ============================================================
-- Helper function to generate estimate number
-- ============================================================
DELIMITER //

CREATE PROCEDURE IF NOT EXISTS `sp_generate_estimate_number`(
  IN p_type VARCHAR(50),
  OUT p_estimate_no VARCHAR(20)
)
BEGIN
    DECLARE next_id INT;
    SELECT COALESCE(MAX(CAST(SUBSTRING(estimate_no, -4) AS UNSIGNED)), 0) + 1 INTO next_id
    FROM estimates 
    WHERE estimate_type = p_type 
    AND YEAR(created_at) = YEAR(NOW());
    SET p_estimate_no = CONCAT('EST-', LEFT(p_type, 3), '-', LPAD(next_id, 4, '0'), '-', YEAR(NOW()));
END //

DELIMITER ;

-- ============================================================
-- END OF SCHEMA
-- ============================================================
