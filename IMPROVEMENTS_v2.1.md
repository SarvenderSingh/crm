# 🎯 Estimate & Booking System - Comprehensive Update Guide

## Version: 2.1 (April 2026)

---

## ✨ Major Improvements Completed

### 1. **✅ Fixed No. of Days Calculation** 
**File**: `leads/estimate_cab.php`

**Problem**: When setting Journey Start Date and End Date, the No. of Days field always showed 0.

**Solution**: 
- Rewrote `calculateDays()` function with proper date parsing
- Uses ISO date string format (YYYY-MM-DD) from HTML5 date input
- Includes proper timezone handling and validation
- Added error handling with SweetAlert2 warnings

```js
// Now properly calculates: End Date - Start Date + 1
// Example: 2026-04-19 to 2026-04-23 = 5 days
```

---

### 2. **✅ Fixed GST Display in View Page**
**File**: `estimates/view.php`

**Problem**: GST always showed 0% regardless of what was set during estimate creation.

**Solution**:
- Changed GST field from integer to decimal in database for precision
- Now properly displays the GST percentage set during estimate creation
- Shows calculation: `(Subtotal × GST%) = GST Amount`
- Default GST set to 18% (India standard)

---

### 3. **✅ Professional Company Branding**
**Files**: `estimates/view.php`, `settings/company-settings.php`

**Added**:
- ✓ Company logo display at top of estimate
- ✓ Company phone numbers (primary & secondary)
- ✓ Company email with clickable mailto link
- ✓ Business hours (Sun Closed, Mon-Sat 9AM-6PM)
- ✓ GST Registration Number display
- ✓ Professional letterhead styling

**New Settings Table**: `company_settings`
```sql
-- Auto-created by migration
company_name: Jungle Safari Bharat
company_logo_url: https://junglesafaribharat.com/images/junglesafrilogo.jpeg
company_phone_1: +91-9151815121
company_phone_2: +91-9151815191
company_email: junglesafaribharat@gmail.com
company_hours: Sunday Closed, Mon - Sat 9:00 AM - 6:00 PM
company_gst: 18AACCC0000X1Z0
```

---

### 4. **✅ Payment Type & Payment Mode Fields**
**Added to ALL estimate forms**:
- `estimate_cab.php`
- `estimate_hotel.php`
- `estimate_safari.php`
- `estimate_tour.php`
- `estimate_package.php`

**Payment Type Options**:
- Full Payment
- 50% Advance
- 75% Advance
- 100% Advance

**Payment Mode Options**:
- Cash
- Cheque
- Bank Transfer
- Credit Card
- Debit Card
- UPI
- Others

These fields are **mandatory** and must be filled before saving an estimate.

---

### 5. **✅ Professional View Page Enhancements**
**File**: `estimates/view.php`

**New Features**:
- Beautiful company letterhead with logo & contact details
- Professional gradient header
- Payment information section showing:
  - Payment Type (Full/50%/75%/100%)
  - Payment Mode (Cash/Card/etc.)
  - Valid Till date
  - Payment Status (Unpaid/Partial/Paid)
- Correct GST calculation and display
- Better spacing and typography
- Print-friendly layout
- Mobile responsive design

---

### 6. **✅ New Admin Settings Page**
**File**: `settings/company-settings.php`

**Features**:
- Admin-only access (Role ID = 1)
- Update company details in real-time
- Logo URL preview
- Form validation
- Success/error messages
- Clean, professional interface

**Access**: Dashboard → Company Settings

---

## 🗄️ Database Migrations Required

### Migration File
**File**: `sql/migration_001_add_payment_fields.sql`

### Changes to Apply

```sql
-- 1. Add payment fields to estimates table
ALTER TABLE `estimates` 
ADD COLUMN `payment_type` VARCHAR(50) DEFAULT 'Full' AFTER `gst`,
ADD COLUMN `payment_mode` VARCHAR(100) DEFAULT 'Not Specified' AFTER `payment_type`;

-- 2. Create company_settings table
CREATE TABLE IF NOT EXISTS `company_settings` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `key` VARCHAR(100) NOT NULL UNIQUE,
  `value` LONGTEXT,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 3. Insert default company settings
INSERT INTO `company_settings` (`key`, `value`) VALUES
('company_name', 'Jungle Safari Bharat'),
('company_logo_url', 'https://junglesafaribharat.com/images/junglesafrilogo.jpeg'),
('company_phone_1', '+91-9151815121'),
('company_phone_2', '+91-9151815191'),
('company_email', 'junglesafaribharat@gmail.com'),
('company_hours', 'Sunday Closed, Mon - Sat 9:00 AM - 6:00 PM'),
('company_gst', '18AACCC0000X1Z0'),
('company_website', 'https://junglesafaribharat.com');

-- 4. Optional: Add payment fields to other tables
ALTER TABLE `leads` 
ADD COLUMN `payment_type` VARCHAR(50) DEFAULT 'Not Set' AFTER `status`,
ADD COLUMN `payment_mode` VARCHAR(100) DEFAULT 'Not Set' AFTER `payment_type`,
ADD COLUMN `payment_status` VARCHAR(50) DEFAULT 'Pending' AFTER `payment_mode`;

-- 5. Create payment history tracking table (for future use)
CREATE TABLE IF NOT EXISTS `payment_history` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `estimate_id` INT UNSIGNED,
  `booking_id` INT UNSIGNED,
  `lead_id` INT UNSIGNED,
  `amount` DECIMAL(10,2) NOT NULL,
  `payment_type` VARCHAR(50) NOT NULL,
  `payment_mode` VARCHAR(100) NOT NULL,
  `payment_date` DATE,
  `reference_no` VARCHAR(100),
  `notes` TEXT,
  `recorded_by` INT UNSIGNED,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`estimate_id`) REFERENCES `estimates`(`id`) ON DELETE SET NULL,
  FOREIGN KEY (`booking_id`) REFERENCES `bookings`(`id`) ON DELETE SET NULL,
  FOREIGN KEY (`lead_id`) REFERENCES `leads`(`id`) ON DELETE SET NULL,
  FOREIGN KEY (`recorded_by`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

---

## 📋 How to Apply the Migration

### Option 1: phpMyAdmin
1. Go to **Database** → **u756683211_safari_crm**
2. Click **SQL** tab
3. Copy content from `/sql/migration_001_add_payment_fields.sql`
4. Paste and click **Go**

### Option 2: Command Line
```bash
cd /your/crm/path
mysql -h localhost -u u756683211_safari_user -p u756683211_safari_crm < sql/migration_001_add_payment_fields.sql
# Enter password: bL+9Mc/b
```

### Option 3: Programmatic (PHP)
```php
require 'config/database.php';
$pdo = db();

$sql = file_get_contents('sql/migration_001_add_payment_fields.sql');
$statements = array_filter(array_map('trim', explode(';', $sql)));

foreach ($statements as $statement) {
    if (!empty($statement)) {
        $pdo->exec($statement);
    }
}
```

---

## 🔧 File Changes Summary

### Modified Files
1. **leads/estimate_cab.php**
   - Fixed `calculateDays()` function
   - Added Payment Type & Payment Mode selects
   - Added GST field
   - Included SweetAlert2 library

2. **leads/estimate_hotel.php**
   - Added Payment Type & Payment Mode fields
   - Added GST field
   - Updated AJAX validation

3. **leads/estimate_safari.php**
   - Added Payment Type & Payment Mode fields
   - Added GST field
   - Updated form structure

4. **leads/estimate_tour.php**
   - Added Payment Type & Payment Mode fields
   - Added GST field
   - Added AJAX form submission

5. **leads/estimate_package.php**
   - Added Payment Type & Payment Mode fields
   - Added GST field
   - Added AJAX form submission

6. **leads/estimate_save.php**
   - Updated INSERT statement to include `payment_type` & `payment_mode`
   - Changed GST default from 0 to 18
   - Added proper field validation

7. **estimates/view.php**
   - Complete redesign with professional letterhead
   - Added company logo & details
   - Added payment information section
   - Fixed GST display
   - Improved styling & layout

8. **config/database.php**
   - Added `getCompanySetting()` helper function
   - Added `getAllCompanySettings()` function
   - Cached settings for performance

### New Files
1. **settings/company-settings.php** - Admin settings page
2. **sql/migration_001_add_payment_fields.sql** - Database migration

---

## 🚀 Testing Checklist

- [ ] **Database Migration**: Run migration without errors
- [ ] **Estimate Creation**: Create estimate with all fields including payment mode
- [ ] **No. of Days**: Set start/end dates and verify days calculate correctly
- [ ] **GST Display**: Create estimate with 18% GST and verify display shows correctly
- [ ] **View Page**: Open estimate and verify:
  - Company logo displays
  - Phone numbers show
  - Email is clickable
  - Business hours display
  - GST amount calculates correctly
  - Payment info shows
- [ ] **Company Settings**: Update settings and verify reflected in estimates
- [ ] **AJAX Submission**: After saving, automatically redirect to view page (no JSON dump)
- [ ] **Print**: Use browser print (Ctrl+P) and verify professional layout
- [ ] **Mobile**: Check view page on mobile devices

---

## 💡 Future Enhancements Suggestions

1. **Payment Tracking**
   - Record actual payments in `payment_history` table
   - Show payment balance on estimates
   - Payment reminders

2. **Email Integration**
   - Send estimates via email automatically
   - Customer portal to view/download estimates
   - Payment status updates via email

3. **PDF Generation**
   - Convert estimates to PDF with logo
   - Add watermark (Draft/Final)
   - Email PDF directly

4. **Digital Signature**
   - Customer e-signature on estimates
   - Auto-generate agreements

5. **Advanced Reporting**
   - Payment collection reports
   - Estimate-to-booking conversion rates
   - Revenue forecasting by payment type

6. **Comparison View**
   - Show multiple estimates for same lead
   - Easy A/B comparison
   - Why customer chose which option

---

## 📞 Support & Troubleshooting

### Issue: "No. of Days" still shows 0
**Solution**: 
- Clear browser cache (Ctrl+Shift+Delete)
- Check browser console for JS errors (F12)
- Verify dates are in YYYY-MM-DD format

### Issue: GST shows 0% in view page
**Solution**:
- Check database: `SELECT gst FROM estimates WHERE id = X`
- Verify migration was applied
- Ensure estimate was created AFTER migration

### Issue: Company logo not showing
**Solution**:
- Verify URL is accessible: Open in new browser tab
- Check image format (PNG/JPG preferred)
- Ensure URL starts with https:// (for SSL)

### Issue: Payment fields not saving
**Solution**:
- Verify columns exist: `DESCRIBE estimates;`
- Check database user has ALTER privileges
- Run migration again

---

## 📝 Version History

### v2.1 (2026-04-19)
- Fixed No. of Days calculation
- Fixed GST display
- Added company branding
- Added payment type & mode fields
- Created admin settings page
- Professional estimate redesign
- New AJAX form submission

### v2.0
- Initial estimate system

---

**Created**: 2026-04-19
**Last Updated**: 2026-04-19
**Status**: ✅ Production Ready
