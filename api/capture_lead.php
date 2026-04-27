<?php
// This is the Receiver. It catches leads sent from your other websites.
require_once __DIR__ . '/../config/database.php';

// A secret password so hackers can't add fake leads
$SECRET_KEY = "MySecretPassword123";

if (empty($_POST['api_key']) || $_POST['api_key'] !== $SECRET_KEY) {
    die("Wrong Password");
}

$pdo = db();

// Grab the data sent from the website
$name   = $_POST['name'] ?? 'Unknown';
$mobile = $_POST['mobile'] ?? '';
$email  = $_POST['email'] ?? '';
$city   = $_POST['city'] ?? '';
$source = $_POST['source'] ?? 'Website Form'; // Where did this lead come from?

if (empty($mobile)) {
    die("Mobile number is required");
}

// Check if source exists, if not create it
$stmt = $pdo->prepare("SELECT id FROM lead_sources WHERE name = ?");
$stmt->execute([$source]);
$sourceId = $stmt->fetchColumn();

if (!$sourceId) {
    $pdo->prepare("INSERT INTO lead_sources (name, is_active) VALUES (?, 1)")->execute([$source]);
    $sourceId = $pdo->lastInsertId();
}

// Save the lead to the CRM
$pdo->prepare("
    INSERT INTO leads (name, mobile, email, city, source_id, status)
    VALUES (?, ?, ?, ?, ?, 'Generated')
")->execute([$name, $mobile, $email, $city, $sourceId]);

echo "Success! Lead added to CRM.";
?>