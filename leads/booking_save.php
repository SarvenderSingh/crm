<?php
/**
 * leads/booking_save.php — Master Processor to save all types of Bookings
 * BASED ON: estimate_save.php but for Bookings
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth_guard.php';
requireLogin();

header('Content-Type: application/json');
ob_start();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    ob_end_clean();
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

$pdo = db();
$userId = currentUserId();

// Helper functions
function cleanInp($v) {
    return trim(strip_tags($v ?? ''));
}

function error($msg) {
    ob_end_clean();
    echo json_encode(['success' => false, 'message' => $msg]);
    exit;
}

function success($msg, $extra = []) {
    ob_end_clean();
    echo json_encode(array_merge(['success' => true, 'message' => $msg], $extra));
    exit;
}

try {
    // ─── MANDATORY FIELD VALIDATIONS ───────────────────────────────────────
    
    // 1. Lead ID
    $leadId = (int)($_POST['lead_id'] ?? 0);
    if ($leadId <= 0) {
        error('Lead ID is required');
    }
    
    // Verify lead exists
    $leadStmt = $pdo->prepare("SELECT id, name, mobile, email FROM leads WHERE id = ? AND is_deleted = 0");
    $leadStmt->execute([$leadId]);
    $leadData = $leadStmt->fetch();
    if (!$leadData) {
        error('Lead not found or deleted');
    }

    // 2. Booking Type
    $bookingType = cleanInp($_POST['booking_type'] ?? '');
    $validTypes = ['Cab', 'Hotel', 'Safari', 'Tour', 'Package', 'Addon'];
    if (!in_array($bookingType, $validTypes)) {
        error('Invalid booking type: ' . $bookingType);
    }

    // 3. Customer Name (MANDATORY)
    $custName = cleanInp($_POST['customer_name'] ?? '');
    if (empty($custName)) {
        error('Customer name is mandatory');
    }
    if (strlen($custName) < 2) {
        error('Customer name must be at least 2 characters');
    }

    // 4. Mobile Number (MANDATORY)
    $mobile = cleanInp($_POST['mobile'] ?? '');
    if (empty($mobile)) {
        error('Mobile number is mandatory');
    }
    if (!preg_match('/^[6-9]\d{9}$/', $mobile)) {
        error('Invalid mobile number format. Must be 10 digits starting with 6-9');
    }

    // 5. Email (MANDATORY)
    $email = cleanInp($_POST['email'] ?? '');
    if (empty($email)) {
        error('Email address is mandatory');
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        error('Invalid email format');
    }

    // 6. Service Data Validation (dynamic by booking type)
    $serviceData = $_POST['service_data'] ?? [];
    
    if ($bookingType === 'Cab') {
        // Cab-specific mandatory fields
        if (empty($serviceData['vehicle_type'])) error('Vehicle type is required for Cab booking');
        if (empty($serviceData['start_date'])) error('Journey start date is required for Cab');
        if (empty($serviceData['end_date'])) error('Journey end date is required for Cab');
        if (empty($serviceData['pick_up'])) error('Pickup point is required for Cab');
        if (empty($serviceData['drop'])) error('Drop point is required for Cab');
        if (empty($serviceData['total_riders']) || $serviceData['total_riders'] <= 0) error('Number of riders must be greater than 0');
        
        // Validate dates
        $startDate = strtotime($serviceData['start_date']);
        $endDate = strtotime($serviceData['end_date']);
        if ($startDate === false) error('Invalid start date format');
        if ($endDate === false) error('Invalid end date format');
        if ($endDate <= $startDate) error('End date must be after start date');
    }
    
    elseif ($bookingType === 'Hotel') {
        // Hotel-specific mandatory fields
        if (empty($serviceData['hotel_name'])) error('Hotel name is required for Hotel booking');
        if (empty($serviceData['check_in'])) error('Check-in date is required for Hotel');
        if (empty($serviceData['check_out'])) error('Check-out date is required for Hotel');
        if (empty($serviceData['adults']) || $serviceData['adults'] <= 0) error('Number of adults must be greater than 0');
        if (empty($serviceData['rooms']) || $serviceData['rooms'] <= 0) error('Number of rooms must be greater than 0');
        
        // Validate dates
        $checkIn = strtotime($serviceData['check_in']);
        $checkOut = strtotime($serviceData['check_out']);
        if ($checkIn === false) error('Invalid check-in date format');
        if ($checkOut === false) error('Invalid check-out date format');
        if ($checkOut <= $checkIn) error('Check-out date must be after check-in date');
    }

    // 7. Payment Amount (MANDATORY)
    $baseAmount = (float)($_POST['amount'] ?? 0);
    if ($baseAmount <= 0) {
        error('Booking amount must be greater than 0. Please add items to calculate total');
    }

    // 8. Payment Method (MANDATORY)
    $paymentMethod = cleanInp($_POST['payment_method'] ?? '');
    $validMethods = ['cash', 'online', 'card', 'partial'];
    if (!in_array($paymentMethod, $validMethods)) {
        error('Invalid payment method');
    }

    // Optional Fields
    $website = cleanInp($_POST['website'] ?? '');
    $package = cleanInp($_POST['package'] ?? '');
    $destination = cleanInp($_POST['destination'] ?? '');
    $details = $_POST['details'] ?? '';  // Summernote - allow HTML
    $advancePercent = (float)($_POST['advance_percent'] ?? 50);

    // JSON columns conversion
    $serviceDataJson = json_encode($serviceData);
    $items = json_encode($_POST['items'] ?? []);

    // Calculate advance amount
    $advanceAmount = ($baseAmount * $advancePercent) / 100;

    // ─── GENERATE UNIQUE BOOKING NUMBER ───────────────────────────────────
    $year = date('Y');
    $countStmt = $pdo->prepare("SELECT MAX(id) FROM bookings");
    $countStmt->execute();
    $lastId = $countStmt->fetchColumn();
    $nextId = ($lastId ? $lastId + 1 : 1);
    $bookNo = "BKG-{$year}-" . str_pad($nextId, 4, '0', STR_PAD_LEFT);

    // ─── BEGIN TRANSACTION ────────────────────────────────────────────────
    $pdo->beginTransaction();

    // Insert booking
    $sql = "INSERT INTO bookings (
                booking_no, lead_id, customer_name, mobile, email, website, 
                booking_type, destination, package, details, total_amount,
                advance_percent, advance_amount, balance_amount,
                payment_method, service_data, items,
                status, created_by, created_at
            ) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,'Confirmed',?,NOW())";

    $stmt = $pdo->prepare($sql);
    $executeResult = $stmt->execute([
        $bookNo, 
        $leadId, 
        $custName, 
        $mobile, 
        $email, 
        $website, 
        $bookingType, 
        $destination, 
        $package, 
        $details, 
        $baseAmount,
        $advancePercent,
        $advanceAmount,
        ($baseAmount - $advanceAmount),
        $paymentMethod,
        $serviceDataJson, 
        $items, 
        $userId
    ]);

    if (!$executeResult) {
        throw new Exception('Failed to insert booking');
    }

    $bookingId = (int)$pdo->lastInsertId();

    // Update lead status to Converted
    $updateLeadStmt = $pdo->prepare("UPDATE leads SET status='Converted' WHERE id=?");
    $updateLeadStmt->execute([$leadId]);

    // Add lead history
    if ($leadId > 0) {
        $histSql = "INSERT INTO lead_history (lead_id, user_id, action, note) 
                    VALUES (?, ?, 'Booking Created', ?)";
        $histStmt = $pdo->prepare($histSql);
        $histStmt->execute([$leadId, $userId, "New $bookingType Booking: $bookNo - Amount: ₹$baseAmount, Advance: ₹$advanceAmount"]);
    }

    $pdo->commit();

    // ─── SUCCESS RESPONSE ─────────────────────────────────────────────────
    success('Booking created successfully!', [
        'booking_id' => $bookingId,
        'booking_no' => $bookNo,
        'advance_amount' => number_format($advanceAmount, 2),
        'balance_amount' => number_format(($baseAmount - $advanceAmount), 2),
        'redirect' => '../bookings/index.php?success=1&booking_id=' . $bookingId
    ]);

} catch (Exception $e) {
    // Rollback if transaction active
    if ($pdo && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    
    // Log error
    error('Error: ' . $e->getMessage());
}
?>
