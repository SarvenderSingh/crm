-- Migration: Add GST Amount Column to Estimates Table
-- Purpose: Store calculated GST amount (not just percentage) to avoid recalculation in view
-- Date: 2026

ALTER TABLE `estimates` 
ADD COLUMN `gst_amount` DECIMAL(10,2) DEFAULT 0 AFTER `gst`,
ADD COLUMN `payment_type` VARCHAR(50) DEFAULT 'Full' AFTER `gst_amount`,
ADD COLUMN `payment_mode` VARCHAR(50) DEFAULT 'Not Set' AFTER `payment_type`;

-- Update existing records to calculate GST amount
UPDATE `estimates` 
SET `gst_amount` = (amount * gst / 100) 
WHERE `gst_amount` = 0 AND `gst` > 0;

-- Verify the update
SELECT id, estimate_no, amount, gst, gst_amount FROM estimates LIMIT 5;
