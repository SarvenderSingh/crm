# 🚀 Complete Estimate (Cab) Creation Flow - Implementation Guide

> **Jungle Safari Bharat CRM**  
> Complete working code for "Estimate (Cab)" creation when converting leads

---

## 📋 Table of Contents

1. [Quick Start](#quick-start)
2. [File Structure](#file-structure)
3. [Database Setup](#database-setup)
4. [Features Implemented](#features-implemented)
5. [Step-by-Step Flow](#step-by-step-flow)
6. [API Endpoints](#api-endpoints)
7. [Code Overview](#code-overview)
8. [Configuration & Customization](#configuration--customization)
9. [Testing & Deployment](#testing--deployment)
10. [Troubleshooting](#troubleshooting)

---

## 🎯 Quick Start

### Prerequisites
- PHP 7.4+
- MySQL 5.7+
- Bootstrap 4.6+
- jQuery 3.6+

### Installation Steps

1. **Import SQL Schema**
   ```bash
   # Run this in phpMyAdmin or MySQL CLI
   mysql -u username -p database_name < sql/estimate_cab_schema.sql
   ```

2. **Verify Database Connection**
   - Check `config/database.php` has correct credentials
   - Database name: `u756683211_safari_crm` (or your database)

3. **Create Required Directories** (if not exist)
   ```
   leads/
   assets/js/
   assets/css/
   sql/
   ```

4. **Verify File Permissions**
   ```bash
   chmod 755 leads/
   chmod 755 assets/
   ```

---

## 📁 File Structure

### Created/Updated Files

```
crm/
├── sql/
│   ├── schema.sql              (Original)
│   └── estimate_cab_schema.sql (NEW - Tables for estimates)
│
├── leads/
│   ├── view_lead.php           (Updated - Added conversion form)
│   ├── estimate_cab.php        (NEW - Main estimate form UI)
│   ├── estimate_save.php       (NEW - Backend save logic)
│   ├── update_lead.php         (NEW - AJAX endpoint)
│   └── action.php              (Original - Lead actions)
│
├── assets/
│   └── js/
│       └── estimate_calc.js    (NEW - JavaScript calculations)
│
├── config/
│   └── database.php            (Original - DB config)
│
├── includes/
│   ├── auth_guard.php          (Original)
│   ├── header.php              (Original)
│   ├── sidebar.php             (Original)
│   └── footer.php              (Original)
│
└── ESTIMATE_IMPLEMENTATION.md  (This file)
```

---

## 🗄️ Database Setup

### New Tables Created

1. **`estimates`** - Main estimate record
   - Stores all estimate details
   - Linked to leads via `lead_id`
   - Stores JSON data in LONGTEXT columns for flexibility

2. **`estimate_items`** - Line items/pricing details
   - One record per pricing option
   - Linked to `estimates` via `estimate_id`

3. **`estimate_itinerary`** - Day-wise itinerary
   - One record per day of trip
   - Linked to `estimates` via `estimate_id`

4. **`estimate_inclusions_exclusions`** - Inclusions & Exclusions
   - Stores both types in one table
   - Differentiated by `type` enum

### Updated Tables

- **`leads`** - Added columns: `company`, `gstin`

### After Import

Verify tables created:
```sql
SHOW TABLES LIKE 'estimate%';
-- Should show: estimates, estimate_items, estimate_itinerary, estimate_inclusions_exclusions
```

---

## ✨ Features Implemented

### ✅ Step 1: Lead Conversion Flow
- View Leads page has 2 dropdowns:
  1. Conversion Type (Booking / Estimate)
  2. Service Type (Cab / Hotel / Safari / Tour / Package / Add-on)
- Clicking "Convert Now" redirects to `estimate_cab.php?lead_id=ID`

### ✅ Step 2: Mandatory Field Validation
- Before showing form, checks for:
  - Name
  - Phone
  - Email
  - State
  - Address
- Shows alert if any field is missing (can be pre-filled from lead)

### ✅ Step 3: Comprehensive Form Structure

#### 1. **Billed To (Customer Details)**
- Name, Phone, Email
- State, Country, Address
- Company, GSTIN
- All auto-filled from lead data

#### 2. **Trip Details**
- Trip Type (One Way / Round Trip / Multi-city)
- Vehicle Type (dropdown with options)
- Journey Start/End Date
- No. of Days (auto-calculated)
- Pickup/Drop Points, Pickup Time
- No. of Riders, No. of Cabs
- Payment Type & Mode
- Additional Notes

#### 3. **Cab Halts (Dynamic)**
- Add/remove stopover locations
- Start & end date for each halt
- Dynamic row management

#### 4. **Pricing Options (Dynamic)**
- Description, Amount, Discount %
- Auto-calculate net amount
- Add/remove rows dynamically
- Subtotal calculation

#### 5. **Inclusions & Exclusions (Dynamic)**
- Add/remove inclusions
- Add/remove exclusions
- Pre-filled with defaults

#### 6. **GST & Payment Gateway Charges**
- GST percentage selector (0%, 5%, 12%, 18%)
- PG Charges percentage (0%, 2%, 3%)
- Auto-calculate and display

#### 7. **Itinerary Section**
- Select state/destination
- Add day-wise itinerary
- Day label (e.g., 1N/2D)
- Activities/description for each day

#### 8. **Terms & Conditions**
- Pre-filled with default terms
- Add/remove terms dynamically
- Textarea for each term

### ✅ Step 4: Automatic Calculations
- **Total Amount**: Sum of all pricing items (after discount)
- **GST Amount**: Total × GST% 
- **PG Charges**: (Total + GST) × PG%
- **Final Amount**: Total + GST + PG Charges
- **Day Calculation**: Auto-calculate from start/end dates

### ✅ Step 5: Save to Database
- Saves to `estimates` table
- Creates entries in `estimate_items`
- Creates itinerary entries
- Stores inclusions/exclusions
- Updates lead status to "Converted"
- Logs action to `lead_history`

### ✅ Step 6: Role-Based Access
- Admin: Full access
- Manager: Full access
- Employee: Based on assignment
- Stored in `created_by` and `assigned_to` fields

### ✅ Step 7: Professional UI/UX
- Bootstrap 5 responsive design
- Card-based layout
- Color-coded sections
- Dynamic field management
- Real-time calculations
- jQuery-powered interactivity

---

## 🔄 Step-by-Step Flow

### Complete User Flow

```
1. USER NAVIGATES TO LEAD LIST
   ↓
2. CLICKS "VIEW LEAD" ON A LEAD
   ↓
3. ON VIEW LEAD PAGE:
   - Select Conversion Type: "Estimate"
   - Select Service Type: "Cab"
   - Click "Convert Now"
   ↓
4. SYSTEM CHECKS MANDATORY FIELDS
   - If missing → Show alert
   - If complete → Proceed
   ↓
5. DISPLAY ESTIMATE_CAB.PHP FORM
   - Load lead data
   - Display all sections
   - Initialize calculations
   ↓
6. USER FILLS FORM
   - Customer details (auto-filled)
   - Trip details
   - Adds cab halts (if needed)
   - Adds pricing options
   - Sets inclusions/exclusions
   - Chooses GST & PG charges
   - Adds itinerary
   - Reviews terms
   ↓
7. USER CLICKS "SAVE & GENERATE ESTIMATE"
   ↓
8. VALIDATION CHECK
   - All mandatory fields filled?
   - At least one pricing item?
   - Valid dates?
   - If errors → Show errors, stay on page
   - If valid → Proceed to save
   ↓
9. AJAX SUBMIT TO estimate_save.php
   - Validate server-side
   - Generate estimate number
   - Insert into estimate tables
   - Update lead status to "Converted"
   - Log to lead_history
   ↓
10. SUCCESS RESPONSE
    - Show success message
    - Redirect to estimate list/view
```

---

## 🔌 API Endpoints

### POST `/leads/estimate_save.php`

**Purpose**: Save cab estimate to database

**Request Body** (JSON):
```json
{
  "action": "save_estimate",
  "lead_id": 123,
  "estimate_type": "Cab",
  "customer_name": "John Doe",
  "customer_phone": "9999999999",
  "customer_email": "john@example.com",
  "customer_state": "Madhya Pradesh",
  "customer_address": "123 Main St",
  "customer_country": "India",
  "customer_company": "ABC Corp",
  "customer_gstin": "27AAGCU9603R1Z5",
  "vehicle_type": "Toyota Innova Crysta",
  "trip_type": "Round Trip",
  "payment_type": "50%",
  "payment_mode": "Razorpay",
  "start_date": "2026-05-01",
  "end_date": "2026-05-05",
  "no_of_days": "5",
  "pickup_point": "Hotel XYZ, Delhi",
  "drop_point": "Airport, Delhi",
  "pickup_time": "08:00",
  "no_of_riders": "4",
  "no_of_cabs": "1",
  "notes": "Special requirements...",
  "gst_percent": "18",
  "pg_charges_percent": "2",
  "final_amount": "50000.00",
  "items": {
    "0": {"description": "Cab Rental", "amount": "40000", "discount": "0"},
    "1": {"description": "Driver Meals", "amount": "2000", "discount": "0"}
  },
  "inclusions": {
    "0": "Expert Driver",
    "1": "24x7 Support"
  },
  "exclusions": {
    "0": "Toll Tax",
    "1": "Parking"
  },
  "terms": {
    "0": "50% advance required",
    "1": "Cancellation: 30 days before - 20% refund"
  },
  "itinerary": {
    "0": {"day_label": "1N/2D", "description": "Arrival and check-in..."},
    "1": {"day_label": "1N/2D", "description": "Safari and activities..."}
  }
}
```

**Response** (Success):
```json
{
  "success": true,
  "message": "Estimate created successfully!",
  "estimate_id": 456,
  "estimate_no": "EST-CAB-0001-2026",
  "redirect": "index.php?tab=estimates&id=456"
}
```

**Response** (Error):
```json
{
  "success": false,
  "message": "Error description here"
}
```

---

### POST `/leads/update_lead.php`

**Purpose**: Update lead customer details via AJAX

**Request Body** (JSON):
```json
{
  "action": "update_customer_details",
  "lead_id": 123,
  "name": "John Doe",
  "phone": "9999999999",
  "email": "john@example.com",
  "state": "Madhya Pradesh",
  "address": "123 Main St, Indore",
  "country": "India",
  "company": "ABC Corp",
  "gstin": "27AAGCU9603R1Z5"
}
```

**Alternative Actions**:
- `get_lead_data` - Fetch lead data
- `check_mandatory_fields` - Check which fields are missing

---

## 💻 Code Overview

### 1. **estimate_cab.php** - Main Form UI

**Key Sections**:
- Lead data fetching & validation
- Customer details section
- Trip details form
- Dynamic halts table
- Pricing options table
- Inclusions/Exclusions boxes
- GST & charging options
- Itinerary builder
- Terms & conditions
- Total calculation display
- JavaScript event handlers

**Key Variables**:
- `$leadId` - Current lead being converted
- `$lead` - Lead data array
- `$userId` - Current user
- `$missingFields` - Array of missing mandatory fields
- `$currentUser` - Current user info

**Key Functions**:
- `calculateDays()` - Auto-calculate days
- `calculateTotal()` - Calculate final amount with taxes
- `addHaltRow()`, `removeHaltRow()` - Manage halts
- `addPricingRow()`, `removePricingRow()` - Manage pricing
- `validateAndSubmit()` - Form validation
- `submitForm()` - AJAX submission

### 2. **estimate_save.php** - Backend Processor

**Process**:
1. Receive JSON data
2. Validate input
3. Generate estimate number
4. Calculate amounts (subtotal, GST, PG charges)
5. Insert into `estimates` table
6. Insert line items into `estimate_items`
7. Insert itinerary into `estimate_itinerary`
8. Insert inclusions/exclusions
9. Update lead status to "Converted"
10. Log to `lead_history`
11. Return success/error response

**Key Classes/Functions**:
- `db()` - Get PDO database connection
- `currentUserId()` - Get current user ID
- Error handling with try-catch
- JSON response formatting

### 3. **update_lead.php** - AJAX Endpoint

**Actions**:
- `update_customer_details` - Update lead fields
- `get_lead_data` - Fetch lead data
- `check_mandatory_fields` - Check for missing fields

**Validation**:
- Phone format validation
- Email format validation
- Required field checks
- Lead existence verification

### 4. **estimate_calc.js** - JavaScript Logic

**Utility Functions**:
- `formatCurrency()` - Format numbers as currency
- `toNumber()` - Safe number conversion
- `showError()` / `hideError()` - Error notifications

**Calculation Functions**:
- `calculateDays()` - Date difference
- `calculateTotal()` - Grand total with taxes
- `calculateNetAmount()` - Per-item net amount

**Dynamic Management**:
- `addHaltRow()` / `removeHaltRow()`
- `addPricingRow()` / `removePricingRow()`
- `addInclusionItem()` / `removeInclusionItem()`
- `addExclusionItem()` / `removeExclusionItem()`
- `addTermItem()` / `removeTermItem()`
- `addItineraryDay()` / `removeItineraryDay()`

**Form Handling**:
- `validateForm()` - Validate all fields
- `validateAndSubmit()` - Form submit handler
- `submitForm()` - AJAX submission

---

## ⚙️ Configuration & Customization

### Customize Vehicle Types

In `estimate_cab.php`, find the Vehicle Type dropdown and modify:
```php
<select name="vehicle_type" class="form-control" required>
    <option value="">-- Select Vehicle --</option>
    <option value="Jeep">Jeep</option>
    <option value="Maruti Swift">Maruti Swift</option>
    <option value="Toyota Innova">Toyota Innova Crysta</option>
    <!-- ADD YOUR VEHICLES HERE -->
</select>
```

### Customize GST Rates

```php
<select name="gst_percent" class="form-control" onchange="calculateTotal()">
    <option value="0">No GST</option>
    <option value="5">GST 5%</option>
    <option value="12">GST 12%</option>
    <option value="18" selected>GST 18%</option>
    <!-- ADD YOUR RATES -->
</select>
```

### Customize Default Inclusions

In `estimate_cab.php`:
```html
<div id="inclusionsTableBody">
    <div class="input-group mb-2" id="incl-item-0">
        <input type="text" name="inclusions[0]" class="form-control" value="Expert Driver" required>
        ...
    </div>
</div>
```

### Customize Default Exclusions

Similarly for exclusions table.

### Customize Terms & Conditions

```html
<div id="termsBody">
    <div class="input-group mb-2" id="term-item-0">
        <input type="text" name="terms[0]" class="form-control" 
               value="Cancellation Policy: 30 days before - 20% refund" required>
        ...
    </div>
</div>
```

---

## 🧪 Testing & Deployment

### Local Testing

1. **Test with Sample Lead**
   - Create a new lead with all mandatory fields
   - Navigate to View Lead page
   - Convert to Cab Estimate
   - Fill form and submit

2. **Test Validation**
   - Try submitting with incomplete fields
   - Verify error messages appear
   - Check field highlighting

3. **Test Calculations**
   - Add multiple pricing items
   - Change GST percentage
   - Verify total calculations
   - Check with various combinations

4. **Test Dynamic Fields**
   - Add/remove halts
   - Add/remove pricing options
   - Add/remove inclusions/exclusions
   - Verify they work correctly

5. **Database Verification**
   ```sql
   SELECT * FROM estimates WHERE estimate_type = 'Cab' ORDER BY created_at DESC LIMIT 1;
   SELECT * FROM estimate_items WHERE estimate_id = 1;
   SELECT * FROM estimate_itinerary WHERE estimate_id = 1;
   ```

### Pre-Deployment Checklist

- [ ] Database imported successfully
- [ ] All files copied to correct directories
- [ ] File permissions set correctly (755)
- [ ] database.php has correct credentials
- [ ] Tested with sample lead
- [ ] Tested all dynamic fields
- [ ] Tested validation
- [ ] Tested calculations
- [ ] Tested database inserts
- [ ] Checked responsive design on mobile

### Production Deployment

1. Upload files via FTP/SFTP
2. Run SQL import on production database
3. Test with production lead
4. Monitor database for errors
5. Check error logs for issues

---

## 🐛 Troubleshooting

### Issue: "Lead not found" Error

**Solution**:
- Verify lead ID in URL
- Check lead hasn't been deleted (soft delete)
- Verify lead ID exists in database

### Issue: Form Not Submitting

**Solution**:
- Check browser console for JavaScript errors
- Verify all required fields are filled
- Check if `estimate_save.php` is accessible
- Verify database connection

### Issue: Calculations Not Updating

**Solution**:
- Open browser developer console (F12)
- Check for JavaScript errors
- Verify `estimate_calc.js` is loaded
- Check jQuery is loaded before estimate_calc.js

### Issue: Data Not Saving to Database

**Solution**:
```bash
# Check database permissions
GRANT ALL PRIVILEGES ON u756683211_safari_crm.* TO 'user'@'localhost';
FLUSH PRIVILEGES;

# Check error logs
tail -f /var/log/apache2/error.log

# Verify tables exist
SHOW TABLES LIKE 'estimate%';
```

### Issue: AJAX Request Failing

**Solution**:
- Check estimate_save.php exists and is readable
- Verify CORS headers if cross-domain
- Check browser console for 404 errors
- Verify authentication session active

### Issue: Missing Mandatory Fields Alert

**Solution**:
- Lead may have incomplete data
- Edit lead and fill all mandatory fields first
- Or fill in estimate form with complete data

### Common JavaScript Errors

```javascript
// Error: "Cannot read property 'value' of null"
// Solution: Verify element exists in HTML
// Check element name/id matches jQuery selector

// Error: "ReferenceError: calculateTotal is not defined"
// Solution: Ensure estimate_calc.js is loaded before form script
```

---

## 📊 Sample Data for Testing

### Sample Lead Data
```sql
INSERT INTO leads (name, mobile, email, city, state, address, status, adults, travel_date)
VALUES ('Rajesh Kumar', '9999999999', 'rajesh@example.com', 'Indore', 'Madhya Pradesh', 
        '123 Main St, Indore', 'Generated', 4, '2026-05-01');
```

### Sample Estimate After Conversion
```sql
SELECT * FROM estimates WHERE customer_name = 'Rajesh Kumar'\G
```

---

## 📱 Responsive Design Notes

- Mobile: Form stacks vertically
- Tablet: 2-column layout
- Desktop: Full 3-4 column layout
- Tables become scrollable on small screens

---

## 🔒 Security Considerations

1. **Input Validation**: All inputs validated server-side
2. **Authentication**: User must be logged in (requireLogin())
3. **Authorization**: Respects user role (Admin/Manager/Employee)
4. **SQL Injection**: All queries use prepared statements (PDO)
5. **XSS Protection**: Use htmlspecialchars() for output
6. **CSRF Protection**: Check for CSRF tokens if implemented
7. **Sensitive Data**: GST numbers, phone numbers properly validated

---

## 📞 Support & Questions

For issues or questions:
1. Check error logs
2. Review troubleshooting section
3. Verify database schema imported
4. Check file permissions
5. Test with fresh lead data
6. Review JavaScript console for errors

---

## 📝 Version History

- **v1.0** (2026-04-19) - Initial implementation
  - Complete Cab Estimate flow
  - Dynamic pricing and calculations
  - Itinerary builder
  - Database schema
  - AJAX handlers

---

**Last Updated**: April 19, 2026  
**Status**: Production Ready  
**Tested On**: PHP 7.4+, MySQL 5.7+, Bootstrap 4.6
