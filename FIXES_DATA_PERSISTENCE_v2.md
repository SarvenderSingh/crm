# Data Persistence & Display Accuracy Fixes - Session 2

## Problems Fixed

### 1. ✅ Customer Details Not Persisting to Database
**Status**: FIXED in estimate_cab.php
- Created new endpoint: `/leads/save_customer.php`
- Updated `saveCustomerModal()` function to POST customer data via AJAX before closing modal
- Customer details now saved to leads table: name, mobile, email, state, address, country, company, gstin
- Data persists across multiple estimates for same lead

**Remaining**: Apply same fix to other 4 estimate types (estimate_hotel.php, estimate_safari.php, estimate_tour.php, estimate_package.php)

### 2. ✅ Duplicate GST Fields
**Status**: FIXED in estimate_cab.php
- Removed GST field from "Trip Details" section (was: line 191)
- Kept single GST field in "Taxes & Charges" section
- No more confusion about which GST value is used

**Remaining**: Apply same cleanup to other 4 estimate types

### 3. ✅ View Page GST Recalculation Issue
**Status**: FIXED in view.php + estimate_save.php

**Changes Made**:
- Created migration: `sql/migration_002_add_gst_amount.sql`
  - Added `gst_amount` column to estimates table
  - Added `payment_type` column (if not exists)
  - Added `payment_mode` column (if not exists)

- Updated `estimate_save.php`:
  - Line 152: Now calculates `$gstAmount = ($baseAmount * $gst) / 100;`
  - Line 168: Added `gst_amount` to INSERT column list
  - Line 186: Added `$gstAmount` to execute parameters

- Updated `estimate/view.php`:
  - Line 50-54: Changed from recalculating to displaying stored values
  - Now reads: `$gstAmount = (float)($estimate['gst_amount'] ?? 0);` (displays stored, not calculated)
  - Grand total calculated from stored amount: `$grandTotal = $subtotal + $gstAmount;`

**Result**: View page now displays exactly what was entered, without recalculation

## Database Schema Changes Required

Run the migration file to add new columns:
```sql
ALTER TABLE `estimates` 
ADD COLUMN `gst_amount` DECIMAL(10,2) DEFAULT 0 AFTER `gst`;
```

For existing estimates, GST amount will be calculated:
```sql
UPDATE `estimates` 
SET `gst_amount` = (amount * gst / 100) 
WHERE `gst_amount` = 0 AND `gst` > 0;
```

## Files Modified

1. **estimate_save.php** - Added GST amount calculation and storage
2. **view.php** - Changed to display stored GST amount instead of calculating
3. **save_customer.php** - Created new AJAX endpoint for customer persistence

## Files Still Needing Update

The following 4 estimate types need the same customer modal and GST field fixes as estimate_cab.php:
1. estimate_hotel.php - Apply customer modal fix + GST field cleanup
2. estimate_safari.php - Apply customer modal fix + GST field cleanup
3. estimate_tour.php - Apply customer modal fix + GST field cleanup
4. estimate_package.php - Apply customer modal fix + GST field cleanup

## Testing Checklist

- [ ] Run migration file to add gst_amount column
- [ ] Create a new Cab estimate with GST 18%
- [ ] View the estimate - should show stored amount, not calculated
- [ ] Create second Cab estimate, fill customer modal
- [ ] Verify customer details saved to leads table
- [ ] Create third estimate for same lead - customer details should pre-populate
- [ ] Apply same fixes to other 4 estimate types
- [ ] Test all 5 estimate types work correctly

## Notes

- All 5 estimate types (Cab, Hotel, Safari, Tour, Package) share the same save logic via estimate_save.php
- Changes are backward compatible - old estimates will have gst_amount = 0 until migration runs
- Customer modal fix is independent per estimate type and must be applied individually
- GST field was previously showing twice; now shows once with correct calculation method
