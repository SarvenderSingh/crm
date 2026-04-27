-- ============================================================
-- Migration 003: Add Company & GSTIN columns to leads table
-- Purpose: Store company name and GST registration number for billing
-- Date: April 25, 2026
-- ============================================================

-- Add company column
ALTER TABLE leads 
ADD COLUMN company VARCHAR(255) 
COMMENT 'Business/Company name for billing' 
AFTER country;

-- Add gstin column
ALTER TABLE leads 
ADD COLUMN gstin VARCHAR(50) 
COMMENT 'GST Registration Number (15 digit)' 
AFTER company;

-- Verify migration
SELECT COLUMN_NAME, DATA_TYPE, IS_NULLABLE, COLUMN_COMMENT 
FROM INFORMATION_SCHEMA.COLUMNS 
WHERE TABLE_NAME = 'leads' 
AND COLUMN_NAME IN ('company', 'gstin');

-- Success message (optional - for reference)
-- ✅ Migration Complete: company and gstin columns added to leads table
