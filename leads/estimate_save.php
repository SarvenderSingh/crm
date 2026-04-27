<?php
/**
 * leads/estimate_save.php — Master Processor to save all types of Estimates
 * WITH PROPER VALIDATION & ERROR HANDLING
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

    // 2. Estimate Type
    $estType = cleanInp($_POST['estimate_type'] ?? '');
    $validTypes = ['Cab', 'Hotel', 'Safari', 'Tour', 'Package', 'Addon'];
    if (!in_array($estType, $validTypes)) {
        error('Invalid estimate type: ' . $estType);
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

    // 6. Service Data Validation (dynamic by estimate type)
    $serviceData = $_POST['service_data'] ?? [];
    
    if ($estType === 'Cab') {
        // Cab-specific mandatory fields
        if (empty($serviceData['vehicle_type'])) error('Vehicle type is required for Cab estimate');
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
        if ($endDate < $startDate) error('End date cannot be before start date');
    }
    
    elseif ($estType === 'Hotel') {
        // Hotel-specific mandatory fields
        if (empty($serviceData['hotel_name'])) error('Hotel name is required for Hotel estimate');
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
    
    elseif ($estType === 'Safari') {
        // Safari-specific mandatory fields
        if (empty($serviceData['sanctuary'])) error('Sanctuary/National Park selection is required for Safari');
        if (empty($serviceData[$estType === 'Safari' && $serviceData['sanctuary'] === 'jim' ? 'jim_date' : 'gir_date'])) error('Safari date is required');
    }

    // 7. Extract Exact Calculation Fields
    $grandTotal = (float)($_POST['amount'] ?? 0);
    $subtotal   = (float)($_POST['subtotal'] ?? 0);
    $gstAmount  = (float)($_POST['gst_amount'] ?? 0);
    $pgAmount   = (float)($_POST['pg_charges_amount'] ?? 0);
    $gstPercent = (float)($_POST['gst'] ?? 18);
    $pgPercent  = (float)($_POST['pg_charges'] ?? 0);

    if ($grandTotal <= 0) {
        error('Estimate amount must be greater than 0. Please add items to calculate total');
    }

    // Fallback: Just in case JS didn't pass the values properly
    if ($gstAmount == 0 && $gstPercent > 0) {
        $calcBase = ($subtotal > 0) ? $subtotal : $grandTotal;
        $gstAmount = ($calcBase * $gstPercent) / 100;
    }

    // Embed the breakdown into service_data safely (so we don't break database schema columns)
    $serviceData['tax_breakdown'] = [
        'subtotal' => $subtotal,
        'pg_charges_percentage' => $pgPercent,
        'pg_charges_amount' => $pgAmount,
        'grand_total' => $grandTotal
    ];

    // Optional Fields
    $website = cleanInp($_POST['website'] ?? '');
    $package = cleanInp($_POST['package'] ?? '');
    $destination = cleanInp($_POST['destination'] ?? '');
    $details = $_POST['details'] ?? '';  // Summernote - allow HTML

    // JSON columns conversion
    $serviceDataJson = json_encode($serviceData);
    $items = json_encode($_POST['items'] ?? []);
    $inclusions = json_encode($_POST['inclusions'] ?? []);
    $exclusions = json_encode($_POST['exclusions'] ?? []);
    $terms = json_encode($_POST['terms'] ?? []);
    $paymentType = cleanInp($_POST['payment_type'] ?? 'Full');
    $paymentMode = cleanInp($_POST['payment_mode'] ?? 'Not Set');

    // ─── GENERATE UNIQUE ESTIMATE NUMBER ───────────────────────────────────
    $year = date('Y');
    $countStmt = $pdo->prepare("SELECT MAX(id) FROM estimates");
    $countStmt->execute();
    $lastId = $countStmt->fetchColumn();
    $nextId = ($lastId ? $lastId + 1 : 1);
    $estNo = "EST-{$year}-" . str_pad($nextId, 4, '0', STR_PAD_LEFT);

    // ─── BEGIN TRANSACTION ────────────────────────────────────────────────
    $pdo->beginTransaction();

    // Insert estimate
    $sql = "INSERT INTO estimates (
                estimate_no, lead_id, customer_name, mobile, email, website, 
                estimate_type, destination, package, details, amount, gst, gst_amount,
                payment_type, payment_mode,
                service_data, items, inclusions, exclusions, terms, 
                status, created_by
            ) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,'Draft',?)";

    $stmt = $pdo->prepare($sql);
    $executeResult = $stmt->execute([
        $estNo, 
        $leadId, 
        $custName, 
        $mobile, 
        $email, 
        $website, 
        $estType, 
        $destination, 
        $package, 
        $details, 
        $grandTotal,   // Save Grand Total to DB amount column
        $gstPercent,
        $gstAmount,
        $paymentType,
        $paymentMode,
        $serviceDataJson, 
        $items, 
        $inclusions, 
        $exclusions, 
        $terms, 
        $userId
    ]);

    if (!$executeResult) {
        throw new Exception('Failed to insert estimate');
    }

    $estimateId = (int)$pdo->lastInsertId();

    // Add lead history
    if ($leadId > 0) {
        $histSql = "INSERT INTO lead_history (lead_id, user_id, action, note) 
                    VALUES (?, ?, 'Estimate Created', ?)";
        $histStmt = $pdo->prepare($histSql);
        $histStmt->execute([$leadId, $userId, "New $estType Quotation: $estNo"]);
    }

    $pdo->commit();

    // ─── SUCCESS RESPONSE ─────────────────────────────────────────────────
    success('Estimate created successfully!', [
        'estimate_id' => $estimateId,
        'estimate_no' => $estNo,
        'redirect' => '../estimates/view.php?id=' . $estimateId
    ]);

} catch (Exception $e) {
    // Rollback if transaction active
    if ($pdo && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    
    // Log error
    error('Error: ' . $e->getMessage());
}