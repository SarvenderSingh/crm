<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth_guard.php';
requireLogin();

header('Content-Type: application/json');
header('Cache-Control: no-cache, no-store, must-revalidate');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    die(json_encode(['success' => false, 'message' => 'Invalid request']));
}

$leadId = (int)($_POST['lead_id'] ?? 0);
if ($leadId <= 0) {
    die(json_encode(['success' => false, 'message' => 'Invalid Lead ID']));
}

try {
    $pdo = db();
    
    $name = trim($_POST['name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $state = trim($_POST['state'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $country = trim($_POST['country'] ?? 'India');
    $leadId = (int)$_POST['lead_id'];
    
    // DEBUG: Log what we're about to update
    error_log("DEBUG: Updating lead $leadId with: name=$name, phone=$phone, email=$email, state=$state, address=$address, country=$country");
    
    $sql = "UPDATE leads SET name=?, mobile=?, email=?, state=?, address=?, country=? WHERE id=? AND is_deleted=0";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$name, $phone, $email, $state, $address, $country, $leadId]);
    
    echo json_encode(['success' => true, 'message' => 'Customer details saved!']);
} catch (Exception $e) {
    error_log("ERROR in save_customer.php: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
?>
