# How Website Leads Auto-Sync to This CRM

## The Situation
Your website contact forms save data to a **different database** (website DB).
This CRM uses its **own database**.

---

## Solution: Webhook Receiver (Recommended)

Create this file on your CRM server: `crm/api/receive_lead.php`

```php
<?php
/**
 * api/receive_lead.php
 * Called by your website whenever a new lead form is submitted.
 * Your website should POST to: https://yourdomain.com/crm/api/receive_lead.php
 * Secure with API key in header or POST.
 */
define('API_SECRET', 'YOUR_SECRET_KEY_HERE_CHANGE_THIS'); // must match website config

require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json');

// Verify API key
$secret = $_POST['api_key'] ?? $_SERVER['HTTP_X_API_KEY'] ?? '';
if ($secret !== API_SECRET) {
    http_response_code(401);
    echo json_encode(['success'=>false,'message'=>'Unauthorized']);
    exit;
}

$pdo = db();

// Accept any field names from your website form
$name      = trim($_POST['name']     ?? $_POST['customer_name'] ?? '');
$mobile    = trim($_POST['mobile']   ?? $_POST['phone']         ?? '');
$email     = trim($_POST['email']    ?? '');
$city      = trim($_POST['city']     ?? '');
$message   = trim($_POST['message']  ?? $_POST['notes']         ?? '');
$package   = trim($_POST['package']  ?? $_POST['interest']      ?? '');
$form_type = trim($_POST['form_type']?? 'Website');  // e.g. "Contact Form", "Package Enquiry"

if (!$name || !$mobile) {
    echo json_encode(['success'=>false,'message'=>'Name and mobile required']);
    exit;
}

// Check duplicate
$dup = $pdo->prepare("SELECT id FROM leads WHERE mobile=? AND is_deleted=0");
$dup->execute([$mobile]);
if ($dup->fetch()) {
    echo json_encode(['success'=>false,'message'=>'Duplicate lead']);
    exit;
}

// Find or create source "Website"
$src = $pdo->prepare("SELECT id FROM lead_sources WHERE name=?");
$src->execute([$form_type]);
$srcRow = $src->fetch();
if (!$srcRow) {
    $pdo->prepare("INSERT INTO lead_sources (name) VALUES (?)")->execute([$form_type]);
    $sourceId = (int)$pdo->lastInsertId();
} else {
    $sourceId = (int)$srcRow['id'];
}

// Insert lead
$pdo->prepare("
    INSERT INTO leads (name,mobile,email,city,source_id,package,notes,status)
    VALUES (?,?,?,?,?,?,?,'Generated')
")->execute([$name,$mobile,$email,$city,$sourceId,$package,$message]);

$leadId = (int)$pdo->lastInsertId();

// Log history
$pdo->prepare("INSERT INTO lead_history (lead_id,action,note,user_id) VALUES (?,'Created','Lead received from website form',NULL)")
    ->execute([$leadId]);

echo json_encode(['success'=>true,'message'=>'Lead created','lead_id'=>$leadId]);
```

---

## On Your Website (send POST to CRM)

Add this after saving to your website DB:

```php
// After saving to website database...
$crmData = [
    'api_key'   => 'YOUR_SECRET_KEY_HERE_CHANGE_THIS',
    'name'      => $customerName,
    'mobile'    => $customerPhone,
    'email'     => $customerEmail,
    'city'      => $customerCity,
    'package'   => $packageInterest,
    'message'   => $customerMessage,
    'form_type' => 'Website Contact Form',  // or 'Package Enquiry', 'Safari Booking', etc.
];
$ch = curl_init('https://yourdomain.com/crm/api/receive_lead.php');
curl_setopt_array($ch, [
    CURLOPT_POST           => true,
    CURLOPT_POSTFIELDS     => http_build_query($crmData),
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT        => 10,
]);
$response = curl_exec($ch);
curl_close($ch);
// Log $response if needed
```

---

## Different Website Form Types

You can send `form_type` as different values:
- `"Contact Form"` → shows as source "Contact Form" in CRM
- `"Package Enquiry"` → shows as source "Package Enquiry"
- `"Safari Booking Request"` → shows as source "Safari Booking Request"
- `"Google Ads Landing"` → shows as source "Google Ads Landing"

Each becomes a separate **Lead Source** in the CRM automatically.

---

## Alternative: Database Polling (if you can't modify website)

Create a cron job that runs every 5 minutes:

```php
// crm/api/sync_leads.php — run via cron: */5 * * * * php /path/to/crm/api/sync_leads.php
<?php
// Connect to BOTH databases
$websiteDB = new PDO('mysql:host=localhost;dbname=website_db', 'user', 'pass');
$crmDB     = new PDO('mysql:host=localhost;dbname=crm_db',     'user', 'pass');

// Get new leads from website (leads added in last 10 minutes)
$newLeads = $websiteDB->query("
    SELECT * FROM contact_forms 
    WHERE created_at > DATE_SUB(NOW(), INTERVAL 10 MINUTE)
    AND synced_to_crm = 0
")->fetchAll();

foreach ($newLeads as $lead) {
    // Insert into CRM
    // ... (same logic as webhook above)
    
    // Mark as synced in website DB
    $websiteDB->prepare("UPDATE contact_forms SET synced_to_crm=1 WHERE id=?")
        ->execute([$lead['id']]);
}
```
