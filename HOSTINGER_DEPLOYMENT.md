# HOSTINGER DEPLOYMENT GUIDE - CRM LEADS & ESTIMATES

**Quick Reference for Uploading to Hostinger**

---

## STEP 1: DATABASE CHANGES

### Login to Hostinger cPanel
1. Go to https://hostinger.com → Login
2. Open File Manager → Your Domain
3. Go to phpmyadmin or use the database management tool

### Run SQL Alterations

**Copy & paste this SQL in Query window:**

```sql
-- Add new fields to leads table
ALTER TABLE leads ADD COLUMN follow_up_date DATE AFTER travel_date;
ALTER TABLE leads ADD COLUMN country VARCHAR(100) AFTER state;
ALTER TABLE leads ADD COLUMN address TEXT AFTER country;
ALTER TABLE leads ADD COLUMN check_in DATE AFTER address;
ALTER TABLE leads ADD COLUMN check_out DATE AFTER check_in;
ALTER TABLE leads ADD COLUMN is_duplicate TINYINT(1) DEFAULT 0 AFTER is_deleted;

-- Verify the schema updated
DESCRIBE leads;
DESCRIBE estimates;
```

**If error occurs:** Make sure `follow_up_date` doesn't already exist. Check via phpMyAdmin first.

---

## STEP 2: BACKUP OLD FILES

Using Hostinger File Manager:

1. Navigate to `/public_html/crm/leads/`
2. Right-click each file:
   - `estimate_cab.php` → Rename to `estimate_cab_backup.php`
   - `estimate_hotel.php` → Rename to `estimate_hotel_backup.php`
   - `estimate_safari.php` → Rename to `estimate_safari_backup.php`

---

## STEP 3: UPLOAD NEW FILES

### Via FTP (Recommended for faster upload)
1. Use FileZilla or similar FTP client
2. Connect to Hostinger using FTP credentials from cPanel
3. Navigate to `/public_html/crm/`
4. Upload files:
   ```
   sql/schema.sql
   leads/estimate_save.php
   leads/estimate_cab.php
   leads/estimate_hotel.php
   leads/estimate_safari.php
   ```

### Via Hostinger File Manager
1. Login to Hostinger → File Manager
2. Navigate to `/public_html/crm/leads/`
3. Click "Upload Files"
4. Select and upload:
   - `estimate_save.php`
   - `estimate_cab.php`
   - `estimate_hotel.php`
   - `estimate_safari.php`

---

## STEP 4: VERIFY PERMISSIONS

In Hostinger File Manager:
1. Right-click each new `.php` file
2. Click "Change Permissions"
3. Ensure it's `644` (readable by server)
4. Set to `755` if needed (for execution)

---

## STEP 5: TEST ON HOSTINGER

### Test URL
Visit: `https://yourdomain.com/crm/`

### Test Workflow
1. Login to CRM
2. Create a test lead
3. View lead → Create Estimate → Select Type (Cab/Hotel/Safari)
4. Leave mandatory field blank → Click Save
5. **Expected:** Red error popup appears
6. Fill all fields → Click Save
7. **Expected:** Success message, redirects to estimates list

### Check Database Entry
```sql
-- In phpMyAdmin, run:
SELECT * FROM estimates WHERE estimate_no LIKE 'EST-2026%' ORDER BY id DESC LIMIT 1;

-- Should show the estimate you just created
```

---

## STEP 6: TROUBLESHOOTING ON HOSTINGER

### "404 File Not Found"
- Check that files are in correct directory: `/public_html/crm/leads/`
- Check filename spelling (case sensitive on Linux)
- Verify `.htaccess` doesn't block access

### "500 Internal Server Error"
- Check PHP error logs in Hostinger cPanel → Errors
- Run `php -l estimate_save.php` via SSH to check syntax
- Verify database connection in `config/database.php`

### "Database Connection Failed"
- Check database credentials in `config/database.php`
- Verify database user has permissions on this database
- Test via phpMyAdmin in cPanel

### JavaScript Validation Not Working
- Open browser DevTools (F12)
- Check Console tab for JavaScript errors
- Verify jQuery is loading: `$` should be defined
- Check network tab to see if files are loading

---

## STEP 7: PRODUCTION CHECKLIST

Before going live:

- [ ] Database backups created
- [ ] Old files backed up (.backup.php)
- [ ] All new files uploaded
- [ ] File permissions set correctly (644/755)
- [ ] Tested all 3 estimate types
- [ ] Tested validation errors
- [ ] Tested successful submission
- [ ] Verified database entries
- [ ] Checked for JavaScript errors (F12 console)
- [ ] Tested on mobile device
- [ ] Tested in different browser (Chrome, Firefox, Safari)

---

## DEPLOYMENT COMMANDS (SSH)

If you have SSH access to Hostinger:

```bash
# Login to server
ssh username@yourserver.com

# Navigate to CRM
cd /home/username/public_html/crm

# Backup old files
cp -v leads/estimate_cab.php leads/estimate_cab_backup_$(date +%s).php
cp -v leads/estimate_hotel.php leads/estimate_hotel_backup_$(date +%s).php
cp -v leads/estimate_safari.php leads/estimate_safari_backup_$(date +%s).php

# Check file permissions
ls -la leads/estimate_*.php

# Fix permissions if needed
chmod 644 leads/estimate_cab.php
chmod 644 leads/estimate_hotel.php
chmod 644 leads/estimate_safari.php
chmod 644 leads/estimate_save.php

# Verify via web
curl https://yourdomain.com/crm/leads/estimate_cab.php -I
```

---

## BEFORE GOING ONLINE

### Checklist
- [ ] Database schema fully updated
- [ ] All 5 files uploaded and verified
- [ ] Permissions set to 644
- [ ] No 404 errors when accessing files
- [ ] No 500 internal server errors
- [ ] JavaScript console has no errors
- [ ] Validation popups appear correctly
- [ ] Database saves are working
- [ ] Backup files are safe

### Safety Measures
1. Keep backup files for 30 days minimum
2. Export database before changes
3. Have rollback plan ready
4. Test on staging if available

---

## QUICK ROLLBACK PLAN

If something goes wrong:

**SQL Rollback:**
```sql
-- Restore from backup (if you have one)
-- Or just delete the new fields if they cause issues:

-- Remove changes from leads table
ALTER TABLE leads DROP COLUMN follow_up_date;
ALTER TABLE leads DROP COLUMN country;
ALTER TABLE leads DROP COLUMN address;
ALTER TABLE leads DROP COLUMN check_in;
ALTER TABLE leads DROP COLUMN check_out;
ALTER TABLE leads DROP COLUMN is_duplicate;
```

**File Rollback:**
```
1. Via Hostinger File Manager
2. Delete the new files
3. Rename backup files:
   - estimate_cab_backup.php → estimate_cab.php
   - estimate_hotel_backup.php → estimate_hotel.php
   - estimate_safari_backup.php → estimate_safari.php
   
4. Refresh browser and test
```

---

## SUPPORT CONTACTS

### For Hostinger-Specific Issues
- Hostinger Support: Help menu in your account
- Chat support available 24/7
- Email: support@hostinger.com

### For CRM-Specific Issues
- Check DEPLOYMENT_LEADS_ESTIMATES.md for detailed docs
- Check FIXES_SUMMARY.md for what changed
- Review browser console (F12) for errors

---

## FINAL STATUS CHECK

After deployment, verify:

✅ Leads module works
✅ Can create new leads  
✅ Can view leads
✅ Can create estimates (Cab/Hotel/Safari)
✅ Validation errors show popup
✅ Successful submissions redirect to estimates list
✅ Database shows new estimates
✅ Lead history updated
✅ No errors in browser console
✅ Mobile responsive design still works

---

**Deployment Status: READY ✅**

*Estimated deployment time: 15-20 minutes*

All files are in `/crm/` directory and ready to upload.

Good luck with your deployment! 🚀
