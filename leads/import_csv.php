<?php
/**
 * leads/import_csv.php
 * Handles bulk CSV import of leads
 *
 * Expected CSV columns (row 1 = header, skipped):
 * name, mobile, email, city, source_name, status, notes
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth_guard.php';

header('Content-Type: application/json');
ob_start();
requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success'=>false,'message'=>'POST only']);
    exit;
}

$pdo    = db();
$userId = currentUserId();

// Get CSV data (either from file upload or raw text from JS)
$csvData = '';

if (!empty($_FILES['csv_file']['tmp_name'])) {
    // File upload via <input type="file">
    $csvData = file_get_contents($_FILES['csv_file']['tmp_name']);
} elseif (!empty($_POST['csv_data'])) {
    // Raw CSV text sent by JS fetch
    $csvData = $_POST['csv_data'];
}

if (empty($csvData)) {
    echo json_encode(['success'=>false,'message'=>'No CSV data received']);
    exit;
}

// ── Parse CSV ─────────────────────────────────────────────────────
$lines   = explode("\n", str_replace("\r\n", "\n", $csvData));
$imported = 0;
$skipped  = 0;
$errors   = [];

// Build source_name → id map
$sourceMap = [];
foreach ($pdo->query("SELECT id, name FROM lead_sources")->fetchAll() as $s) {
    $sourceMap[strtolower(trim($s['name']))] = $s['id'];
}

$allowedStatuses = ['Generated','Contacted','Interested','Not Interested','Duplicate','Query','Converted'];

// Prepare insert
$insertStmt = $pdo->prepare("
    INSERT INTO leads (name, mobile, email, city, source_id, status, assigned_by, notes)
    VALUES (?,?,?,?,?,?,?,?)
");
$historyStmt = $pdo->prepare("
    INSERT INTO lead_history (lead_id, user_id, action, note) VALUES (?,?,'Created','Imported via CSV')
");
$dupCheck = $pdo->prepare("SELECT id FROM leads WHERE mobile=? AND is_deleted=0");

// Skip header row
foreach (array_slice($lines, 1) as $lineNum => $line) {
    $line = trim($line);
    if (empty($line)) continue;

    // Handle quoted CSV properly
    $cols = str_getcsv($line);
    if (count($cols) < 2) {
        $errors[] = "Row " . ($lineNum+2) . ": Too few columns";
        $skipped++;
        continue;
    }

    $name   = trim($cols[0] ?? '');
    $mobile = preg_replace('/\D/', '', trim($cols[1] ?? '')); // digits only
    $email  = trim($cols[2] ?? '');
    $city   = trim($cols[3] ?? '');
    $srcRaw = strtolower(trim($cols[4] ?? ''));
    $status = trim($cols[5] ?? 'Generated');
    $notes  = trim($cols[6] ?? '');

    if (empty($name) || strlen($mobile) < 10) {
        $errors[] = "Row " . ($lineNum+2) . ": Invalid name or mobile ({$name}, {$mobile})";
        $skipped++;
        continue;
    }

    // Mobile format: store as 10 digits or with +91
    if (strlen($mobile) === 12 && substr($mobile,0,2)==='91') $mobile = substr($mobile,2);
    if (strlen($mobile) !== 10) {
        $errors[] = "Row " . ($lineNum+2) . ": Invalid mobile number ({$mobile})";
        $skipped++;
        continue;
    }

    // Check duplicate
    $dupCheck->execute([$mobile]);
    if ($dupCheck->fetch()) {
        $errors[] = "Row " . ($lineNum+2) . ": Duplicate mobile {$mobile} — skipped";
        $skipped++;
        continue;
    }

    // Resolve source
    $sourceId = $sourceMap[$srcRaw] ?? null;

    // Validate status
    if (!in_array($status, $allowedStatuses)) $status = 'Generated';

    $insertStmt->execute([$name, $mobile, $email, $city, $sourceId, $status, $userId, $notes]);
    $newId = (int)$pdo->lastInsertId();
    $historyStmt->execute([$newId, $userId]);
    $imported++;
}

// Audit log
$pdo->prepare("INSERT INTO audit_log (user_id, action, table_name, ip_address) VALUES (?,?,?,?)")
    ->execute([$userId, "CSV Import: {$imported} leads", 'leads', $_SERVER['REMOTE_ADDR']]);

echo json_encode([
    'success'  => true,
    'message'  => "{$imported} lead(s) imported successfully. {$skipped} skipped.",
    'imported' => $imported,
    'skipped'  => $skipped,
    'errors'   => array_slice($errors, 0, 10), // return max 10 error hints
]);
