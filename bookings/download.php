<?php
// File Path: permits/download.php
require_once __DIR__ . '/../config/database.php';

// URL se details lena
$bid = (int)($_GET['bid'] ?? 0);
$token = $_GET['token'] ?? '';

// Yeh wahi secret key hai jo action.php me use hui hai
$secretKey = "JUNGLE_SAFARI_SECURE_2026";

// Basic URL validation
if (!$bid || !$token) {
    die("<h2 style='color:red; text-align:center; font-family:sans-serif; margin-top:50px;'>Invalid Link.</h2>");
}

// Token Verify karna (Security ke liye)
$expectedToken = md5($bid . $secretKey);
if ($token !== $expectedToken) {
    die("<h2 style='color:red; text-align:center; font-family:sans-serif; margin-top:50px;'>Unauthorized access or expired link.</h2>");
}

// Database se fetch karna
$pdo = db();
$stmt = $pdo->prepare("SELECT permit_file FROM bookings WHERE id = ?");
$stmt->execute([$bid]);
$booking = $stmt->fetch();

// Agar Admin ne abhi tak file upload nahi ki hai
if (!$booking || empty($booking['permit_file'])) {
    die("<div style='text-align:center; padding:50px; font-family:sans-serif;'>
            <h2 style='color:#ea580c;'>Permit Not Ready</h2>
            <p>Your safari permit has not been uploaded yet. Please check back later or contact your agent.</p>
         </div>");
}

// Server pe file dhundna
$filePath = __DIR__ . '/../uploads/permits/' . $booking['permit_file'];

// Agar file server se galti se delete ho gayi ho
if (!file_exists($filePath)) {
    die("<h2 style='color:red; text-align:center; font-family:sans-serif; margin-top:50px;'>File not found on the server. Please contact support.</h2>");
}

// File ko browser mein dikhana (ya download karwana)
$mime = mime_content_type($filePath);
$ext = pathinfo($filePath, PATHINFO_EXTENSION);

header('Content-Type: ' . $mime);
header('Content-Disposition: inline; filename="Safari_Permit_BK' . $bid . '.' . $ext . '"');
header('Content-Length: ' . filesize($filePath));

// Output file contents
readfile($filePath);
exit;
?>