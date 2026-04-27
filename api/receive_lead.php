<?php
define('API_SECRET', 'kvbaxifsfowfoozoltvksynzqskbubtm'); // Forms wala same password!

require_once __DIR__ . '/../config/database.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405); echo json_encode(['success'=>false,'message'=>'Method Not Allowed']); exit;
}

$provided = $_POST['api_key'] ?? $_SERVER['HTTP_X_API_KEY'] ?? '';
if ($provided !== API_SECRET) {
    http_response_code(401); echo json_encode(['success'=>false,'message'=>'Unauthorized']); exit;
}

$pdo       = db();
$name      = trim($_POST['name'] ?? '');
$mobile    = trim($_POST['mobile'] ?? '');
$email     = trim($_POST['email'] ?? '');
$city      = trim($_POST['city'] ?? '');
$country   = trim($_POST['country'] ?? '');
$note      = trim($_POST['message'] ?? '');
$pkg       = trim($_POST['package'] ?? '');
$t_date    = trim($_POST['travel_date'] ?? '') ?: null;
$chk_in    = trim($_POST['check_in'] ?? '') ?: null;
$chk_out   = trim($_POST['check_out'] ?? '') ?: null;
$ftype     = trim($_POST['form_type'] ?? 'Website Lead');

if (!$name || !$mobile) {
    http_response_code(400); echo json_encode(['success'=>false,'message'=>'name & mobile required']); exit;
}

// Check Duplicate (Lekin reject nahi karenge, sirf mark karenge)
$dup = $pdo->prepare("SELECT id FROM leads WHERE mobile=? AND is_deleted=0 LIMIT 1");
$dup->execute([$mobile]);
$is_duplicate = $dup->fetch() ? 1 : 0;
$status = $is_duplicate ? 'Duplicate' : 'Generated';

// Source Pehchanna ya naya banana
$src = $pdo->prepare("SELECT id FROM lead_sources WHERE name=?");
$src->execute([$ftype]);
$srcRow = $src->fetch();
$sourceId = $srcRow ? (int)$srcRow['id'] : null;
if (!$sourceId) {
    $pdo->prepare("INSERT INTO lead_sources (name) VALUES (?)")->execute([$ftype]);
    $sourceId = (int)$pdo->lastInsertId();
}

// Insert into Leads
$pdo->prepare("
    INSERT INTO leads (name, mobile, email, city, country, source_id, package, travel_date, check_in, check_out, notes, status, is_duplicate)
    VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)
")->execute([$name, $mobile, $email, $city, $country, $sourceId, $pkg, $t_date, $chk_in, $chk_out, $note, $status, $is_duplicate]);

$leadId = (int)$pdo->lastInsertId();

$pdo->prepare("INSERT INTO lead_history (lead_id,action,note) VALUES (?,'Created','Auto-created from website form: ".$ftype."')")->execute([$leadId]);

echo json_encode(['success'=>true,'message'=>'Lead created','lead_id'=>$leadId]);