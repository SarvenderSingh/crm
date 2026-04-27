# 🦁 Safari CRM — Deployment Guide
## junglesafaribharat.com

---

## 📁 STEP 1 — Upload Files to Server

Upload the `crm/` folder to your hosting:

```
public_html/
└── crm/           ← upload entire folder here
    ├── .htaccess
    ├── dashboard.php
    ├── config/
    ├── auth/
    ├── includes/
    ├── leads/
    ├── bookings/
    ├── customers/
    ├── reports/
    ├── users/
    ├── assets/
    └── sql/
```

**Via FTP (FileZilla):**
- Host: your hosting FTP address
- Upload `crm/` to `public_html/crm/`

**Via cPanel File Manager:**
- Open cPanel → File Manager → public_html
- Upload and extract crm.zip

---

## 🗄️ STEP 2 — Create Database

### Option A: phpMyAdmin (Recommended)
1. Login to cPanel → phpMyAdmin
2. Click your database (or create new: `yourdomain_crm`)
3. Click **Import** tab
4. Select file: `crm/sql/schema.sql`
5. Click **Go**

### Option B: If you're using existing DB from dbc.php
1. Open `crm/sql/schema.sql`
2. Import into your **existing** database
3. Tables will be added without touching existing tables

---

## ⚙️ STEP 3 — Configure Database Connection

Open `crm/config/database.php` and update:

```php
define('DB_HOST', 'localhost');           // Usually localhost
define('DB_NAME', 'your_db_name');        // From cPanel > MySQL Databases
define('DB_USER', 'your_db_username');    // DB username you created
define('DB_PASS', 'your_db_password');    // DB password
```

**To find these values:**
- cPanel → MySQL Databases → scroll down to "Current Databases"
- Your existing dbc.php will have `$hostname`, `$username`, `$password`, `$database`

---

## 🔐 STEP 4 — First Login

Default credentials (created by schema.sql):
- **Email:** admin@junglesafaribharat.com
- **Password:** admin@123

⚠️ **CHANGE THIS PASSWORD IMMEDIATELY after first login!**

To change: Login → Top right profile → Change Password

---

## 🌐 STEP 5 — Access the CRM

Your CRM will be available at:
```
https://junglesafaribharat.com/crm/
```

It will automatically redirect to the login page.

---

## ✅ STEP 6 — Post-Setup Checklist

- [ ] Login with admin credentials
- [ ] Change admin password
- [ ] Add your Lead Sources (Settings → Lead Sources)
- [ ] Create team member accounts (Team → Add Member)
- [ ] Import existing leads via CSV if needed
- [ ] Test: Create a lead, assign it, change status

---

## 🔧 Troubleshooting

### "Database connection failed"
→ Check DB_HOST, DB_NAME, DB_USER, DB_PASS in config/database.php

### "Page not found" / 404 errors
→ Make sure .htaccess is uploaded (enable "show hidden files" in FTP)
→ Check that mod_rewrite is enabled on your hosting

### "White page / blank screen"
→ Enable PHP error display temporarily:
```php
// Add to top of dashboard.php temporarily
ini_set('display_errors', 1);
error_reporting(E_ALL);
```

### Session/Login issues
→ Check that your hosting allows session.cookie_httponly
→ Try clearing browser cookies and cache

### CSV import not working
→ Check file permissions: chmod 755 on leads/ folder
→ Check PHP upload_max_filesize in cPanel → PHP Settings

---

## 🚀 Future Upgrades (Already Planned)

1. **WhatsApp Integration** — Twilio/WATI API for auto-messages
2. **Email Automation** — PHPMailer for lead notifications
3. **PDF Invoices** — TCPDF/DOMPDF for estimates/bookings
4. **Payment Tracking** — Razorpay integration
5. **AI Lead Scoring** — Based on engagement patterns
6. **Mobile App** — React Native wrapper

---

## 📞 File Structure Reference

```
crm/
├── .htaccess                  ← Apache config, security rules
├── dashboard.php              ← Main analytics page
├── config/
│   └── database.php           ← DB connection (edit credentials here)
├── auth/
│   ├── login.php              ← Secure login form
│   └── logout.php             ← Session destroy
├── includes/
│   ├── auth_guard.php         ← requireLogin(), requireRole() functions
│   ├── header.php             ← HTML <head>, CSS, topbar
│   ├── sidebar.php            ← Left menu + opens <main>
│   └── footer.php             ← JS scripts, closes </main></body></html>
├── leads/
│   ├── index.php              ← Leads UI (filters, table, modals)
│   ├── fetch_leads.php        ← AJAX: paginated/filtered leads JSON
│   ├── action.php             ← AJAX: add/edit/delete/assign/history
│   └── import_csv.php         ← Bulk CSV import handler
├── bookings/
│   └── index.php              ← Bookings management
├── reports/
│   └── index.php              ← Analytics + Chart.js
├── users/
│   └── index.php              ← Team management
├── assets/
│   ├── css/style.css          ← Complete CRM stylesheet
│   └── js/main.js             ← Sidebar, toasts, modals, AJAX helpers
└── sql/
    └── schema.sql             ← Complete DB schema (import this first!)
```
