<?php
/**
 * File: leads/update_lead.php
 * Purpose: AJAX endpoint to update lead fields (used by modal in estimate_cab.php)
 * 
 * Handles:
 * - Updating mandatory customer fields
 * - Validation
 * - Session-based authentication
 */

header('Content-Type: application/json');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth_guard.php';

// Start output buffering
ob_start();

try {
    // Require login
    requireLogin();
    
    // Only allow POST
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Invalid request method');
    }
    
    $pdo = db();
    $userId = currentUserId();
    
    // ────────────────────────────────────────────────────────────────
    // GET INPUT
    // ────────────────────────────────────────────────────────────────
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!is_array($input)) {
        // Try POST data if not JSON
        $input = $_POST;
    }
    
    $action = trim($input['action'] ?? '');
    
    // ────────────────────────────────────────────────────────────────
    // ACTION: UPDATE CUSTOMER DETAILS
    // ────────────────────────────────────────────────────────────────
    if ($action === 'update_customer_details') {
        $leadId = (int)($input['lead_id'] ?? 0);
        
        if ($leadId <= 0) {
            throw new Exception('Invalid lead ID');
        }
        
        // Verify lead exists
        $checkStmt = $pdo->prepare("SELECT id FROM leads WHERE id = ? AND is_deleted = 0");
        $checkStmt->execute([$leadId]);
        if (!$checkStmt->fetch()) {
            throw new Exception('Lead not found');
        }
        
        // Validate required fields
        $name = trim($input['name'] ?? '');
        $phone = trim($input['phone'] ?? '');
        $email = trim($input['email'] ?? '');
        $state = trim($input['state'] ?? '');
        $address = trim($input['address'] ?? '');
        
        if (empty($name)) throw new Exception('Name cannot be empty');
        if (empty($phone)) throw new Exception('Phone cannot be empty');
        if (empty($email)) throw new Exception('Email cannot be empty');
        if (empty($state)) throw new Exception('State cannot be empty');
        if (empty($address)) throw new Exception('Address cannot be empty');
        
        // Validate phone format
        if (!preg_match('/^[0-9]{10}$/', preg_replace('/[^0-9]/', '', $phone))) {
            throw new Exception('Invalid phone number. Must be 10 digits');
        }
        
        // Validate email
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new Exception('Invalid email address');
        }
        
        // Update lead (with company and gstin for billing)
        $updateStmt = $pdo->prepare("
            UPDATE leads 
            SET name = ?, mobile = ?, email = ?, state = ?, address = ?, country = ?, company = ?, gstin = ?
            WHERE id = ?
        ");
        
        $updateStmt->execute([
            $name,
            $phone,
            $email,
            $state,
            trim($input['address']),
            trim($input['country'] ?? 'India'),
            trim($input['company'] ?? ''),
            trim($input['gstin'] ?? ''),
            $leadId
        ]);
        
        // Log to history
        try {
            $histStmt = $pdo->prepare("
                INSERT INTO lead_history (lead_id, user_id, action, old_value, new_value, note)
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            $histStmt->execute([
                $leadId,
                $userId,
                'Customer Details Updated',
                '',
                $name,
                'Updated during estimate creation'
            ]);
        } catch (Exception $e) {
            // Silently log history failure
        }
        
        ob_end_clean();
        echo json_encode([
            'success' => true,
            'message' => 'Customer details updated successfully!',
            'data' => [
                'name'    => $name,
                'phone'   => $phone,
                'email'   => $email,
                'state'   => $state,
                'address' => $address,
                'country' => trim($input['country'] ?? 'India'),
                'company' => trim($input['company'] ?? ''),
                'gstin'   => trim($input['gstin'] ?? '')
            ]
        ]);
        exit;
    }
    
    // ────────────────────────────────────────────────────────────────
    // ACTION: GET LEAD DATA
    // ────────────────────────────────────────────────────────────────
    elseif ($action === 'get_lead_data') {
        $leadId = (int)($input['lead_id'] ?? 0);
        
        if ($leadId <= 0) {
            throw new Exception('Invalid lead ID');
        }
        
        $stmt = $pdo->prepare("SELECT id, name, mobile, email, state, address, country, company, gstin FROM leads WHERE id = ? AND is_deleted = 0");
        $stmt->execute([$leadId]);
        $lead = $stmt->fetch();
        
        if (!$lead) {
            throw new Exception('Lead not found');
        }
        
        ob_end_clean();
        echo json_encode([
            'success' => true,
            'data' => $lead
        ]);
        exit;
    }
    
    // ────────────────────────────────────────────────────────────────
    // ACTION: CHECK MANDATORY FIELDS
    // ────────────────────────────────────────────────────────────────
    elseif ($action === 'check_mandatory_fields') {
        $leadId = (int)($input['lead_id'] ?? 0);
        
        if ($leadId <= 0) {
            throw new Exception('Invalid lead ID');
        }
        
        $stmt = $pdo->prepare("SELECT id, name, mobile, email, state, address FROM leads WHERE id = ? AND is_deleted = 0");
        $stmt->execute([$leadId]);
        $lead = $stmt->fetch();
        
        if (!$lead) {
            throw new Exception('Lead not found');
        }
        
        $missing = [];
        if (empty($lead['name'])) $missing[] = 'name';
        if (empty($lead['mobile'])) $missing[] = 'mobile';
        if (empty($lead['email'])) $missing[] = 'email';
        if (empty($lead['state'])) $missing[] = 'state';
        if (empty($lead['address'])) $missing[] = 'address';
        
        ob_end_clean();
        echo json_encode([
            'success' => true,
            'has_missing' => !empty($missing),
            'missing_fields' => $missing,
            'data' => $lead
        ]);
        exit;
    }
    
    throw new Exception('Unknown action');
    
} catch (Exception $e) {
    ob_end_clean();
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
    exit;
}
?>
