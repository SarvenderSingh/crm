<?php
// TEMPORARY DEBUG FILE - DELETE AFTER FIXING
// Visit: https://yourdomain.com/crm/debug.php
header('Content-Type: text/plain');

echo "PHP Version: " . phpversion() . "\n";
echo "Date: " . date('Y-m-d H:i:s') . "\n\n";

require_once __DIR__ . '/config/database.php';

try {
    $pdo = db();
    echo "DB Connection: OK\n\n";
    
    $tables = ['roles','users','lead_sources','leads','lead_history','customers','hotels','bookings','estimates','audit_log'];
    foreach ($tables as $t) {
        try {
            $c = $pdo->query("SELECT COUNT(*) FROM `$t`")->fetchColumn();
            echo "Table $t: OK ($c rows)\n";
        } catch (Throwable $e) {
            echo "Table $t: MISSING or ERROR - " . $e->getMessage() . "\n";
        }
    }
    
    echo "\nHotel columns:\n";
    $cols = $pdo->query("DESCRIBE hotels")->fetchAll(PDO::FETCH_COLUMN);
    foreach ($cols as $c) echo "  - $c\n";
    
    echo "\nBooking columns:\n";
    $cols = $pdo->query("DESCRIBE bookings")->fetchAll(PDO::FETCH_COLUMN);
    foreach ($cols as $c) echo "  - $c\n";
    
} catch (Throwable $e) {
    echo "DB Error: " . $e->getMessage() . "\n";
}

echo "\n\$_SESSION user_id: ";
session_start();
echo (isset($_SESSION['user_id']) ? 'SET (' . $_SESSION['user_id'] . ')' : 'NOT SET (not logged in)') . "\n";

echo "\nDone. DELETE THIS FILE after checking!\n";
