<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth_guard.php';

header('Content-Type: application/json');
ob_start();
requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    ob_end_clean();
    echo json_encode(['success'=>false,'message'=>'POST only']);
    exit;
}

function leadResp(bool $ok, string $msg, array $extra =[]): void {
    ob_end_clean();
    echo json_encode(array_merge(['success'=>$ok,'message'=>$msg], $extra));
    exit;
}
// action.php mein function ko aise update karein
function lClean(string $v): string { 
    return trim(strip_tags($v)); 
}
$allowedStatuses =[
    'Generated', 'Contacted', 'Interested', 'Only Enquiry', 'Call back required', 'Fake Lead', 'Converted',
    'Booked from other agent', 'Price Issue', 'Wrong Number', 'Booked By GOVT',
    'Plan Not Confirm', 'Pipeline', 'Booking Slot Not Available', 'Zone Not Available',
    'Price Checking', 'Booking done with us', 'Voucher Generate', 'Busy', 'Not Interested',
    'Language Problem', 'Testing module', 'Duplicate Query', 'Duplicate', 'Query', 'Hot Lead', 'Cold Lead',
    'Very Hot Lead', 'Incoming Call not Available', 'Refunded', 'Delete this query',
    'Not responding', 'Plan Cancelled', 'Number Off', 'Plan Changed', 'Other National Park',
    'Just Searching', 'Dicy Guest', 'Website Direct', 'Package Sent', 'Package Operation',
    'CNP', 'Postponed', 'Foreigner', 'Assign to Other', 'Travel Agent Query'
];

try {
    $pdo    = db();
    $act    = lClean($_POST['action'] ?? '');
    $userId = currentUserId();

    $logHist = function(int $lid, string $action, string $old = '', string $new = '', string $note = '') use ($pdo, $userId) {
        try {
            $pdo->prepare("INSERT INTO lead_history (lead_id, user_id, action, old_value, new_value, note) VALUES (?,?,?,?,?,?)")
                ->execute([$lid, $userId, $action, $old, $new, $note]);
        } catch (Throwable $e) {}
    };

    if ($act === 'get') {
        $id   = (int)($_POST['id'] ?? 0);
        $stmt = $pdo->prepare("SELECT * FROM leads WHERE id=? AND is_deleted=0");
        $stmt->execute([$id]);
        $lead = $stmt->fetch();
        if (!$lead) leadResp(false, 'Lead not found');
        leadResp(true, 'OK',['data' => $lead]);

    } elseif ($act === 'add') {
        $name   = lClean($_POST['name']   ?? '');
        $mobile = lClean($_POST['mobile'] ?? '');
        if (!$name)   leadResp(false, 'Name is required');
        if (!$mobile) leadResp(false, 'Mobile is required');

        // SAFE: Aapka Duplicate Check wapas add kar diya
        $dup = $pdo->prepare("SELECT id FROM leads WHERE mobile=? AND is_deleted=0 LIMIT 1");
        $dup->execute([$mobile]);
        if ($dup->fetch()) leadResp(false, "A lead with mobile {$mobile} already exists");

        $pdo->prepare("
            INSERT INTO leads (name, mobile, email, city, country, source_id, status, assigned_by, assigned_to, package, adults, travel_date, check_in, check_out, follow_up_date, notes)
            VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)
        ")->execute([
            $name, $mobile, lClean($_POST['email'] ?? ''), lClean($_POST['city'] ?? ''), lClean($_POST['country'] ?? ''),
            (int)($_POST['source_id'] ?? 0) ?: null, lClean($_POST['status'] ?? 'Generated'), $userId,
            (int)($_POST['assigned_to'] ?? 0) ?: null, lClean($_POST['package'] ?? ''), max(1, (int)($_POST['adults'] ?? 2)),
            lClean($_POST['travel_date'] ?? '') ?: null, lClean($_POST['check_in'] ?? '') ?: null,
            lClean($_POST['check_out'] ?? '') ?: null, lClean($_POST['follow_up_date'] ?? '') ?: null, lClean($_POST['notes'] ?? ''),
        ]);
        $newId = (int)$pdo->lastInsertId();
        $logHist($newId, 'Created', '', $name, 'Lead created');
        leadResp(true, 'Lead created successfully!',['id' => $newId]);

    // ... baki code same rahega ...

    } elseif ($act === 'edit') {
        $id   = (int)($_POST['id'] ?? 0);
        $name = lClean($_POST['name'] ?? '');
        if (!$id || !$name) leadResp(false, 'Invalid data');

        $old = $pdo->prepare("SELECT * FROM leads WHERE id=? AND is_deleted=0");
        $old->execute([$id]);
        $oldData = $old->fetch();
        if (!$oldData) leadResp(false, 'Lead not found');

        // Sabhi possible fields ko capture karein
        $pdo->prepare("
            UPDATE leads SET 
                name=?, mobile=?, email=?, city=?, country=?, 
                source_id=?, status=?, assigned_to=?, package=?, adults=?, 
                travel_date=?, check_in=?, check_out=?, follow_up_date=?, notes=?
            WHERE id=?
        ")->execute([
            $name, 
            lClean($_POST['mobile'] ?? $oldData['mobile']), 
            lClean($_POST['email'] ?? $oldData['email']), 
            lClean($_POST['city'] ?? $oldData['city']),
            lClean($_POST['country'] ?? $oldData['country']), 
            (int)($_POST['source_id'] ?? $oldData['source_id']) ?: null, 
            lClean($_POST['status'] ?? $oldData['status']),
            (int)($_POST['assigned_to'] ?? $oldData['assigned_to']) ?: null, 
            lClean($_POST['package'] ?? $oldData['package']), 
            max(1, (int)($_POST['adults'] ?? $oldData['adults'])),
            lClean($_POST['travel_date'] ?? null) ?: null, 
            lClean($_POST['check_in'] ?? null) ?: null,
            lClean($_POST['check_out'] ?? null) ?: null, 
            lClean($_POST['follow_up_date'] ?? null) ?: null, 
            lClean($_POST['notes'] ?? $oldData['notes']), 
            $id
        ]);
        
        if ($oldData['status'] !== ($_POST['status'] ?? $oldData['status'])) {
            $logHist($id, 'Status Changed', $oldData['status'], $_POST['status']);
        }
        
        $logHist($id, 'Updated', '', $name, 'Lead details updated via View page');
        leadResp(true, 'Lead updated successfully!');

// ... baki code same rahega ...

    } elseif ($act === 'delete') {
        if (!isManager()) leadResp(false, 'No permission to delete');
        $id = (int)($_POST['id'] ?? 0);
        if (!$id) leadResp(false, 'Invalid ID');
        $pdo->prepare("UPDATE leads SET is_deleted=1 WHERE id=?")->execute([$id]);
        $logHist($id, 'Deleted', '', '', 'Lead deleted');
        leadResp(true, 'Lead deleted');

   // action.php ke andar is block ko replace karein
// action.php mein 'status' block ko isse badal dein
} elseif ($act === 'status') {
    $id      = (int)($_POST['id'] ?? 0);
    $status  = trim($_POST['status'] ?? ''); // htmlspecialchars_decode hata dein yahan se

    // Check agar id hai aur status blank nahi hai
    if (!$id || empty($status)) {
        leadResp(false, 'Invalid ID or Empty Status');
    }

    // Purana status fetch karein log history ke liye
    $old = $pdo->prepare("SELECT status FROM leads WHERE id=?");
    $old->execute([$id]);
    $oldStatus = $old->fetchColumn();

    // Update query
    $stmt = $pdo->prepare("UPDATE leads SET status=? WHERE id=? AND is_deleted=0");
    if ($stmt->execute([$status, $id])) {
        $logHist($id, 'Status Changed', $oldStatus ?: '', $status);
        leadResp(true, 'Status updated successfully to: ' . $status);
    } else {
        leadResp(false, 'Database update failed');
    }

    } elseif ($act === 'assign') {
        if (!isManager()) leadResp(false, 'No permission');
        $id  = (int)($_POST['id'] ?? 0);
        $emp = (int)($_POST['assigned_to'] ?? 0) ?: null;
        $emp_name = $emp ? lClean($_POST['emp_name'] ?? '') : null; 
        
        $pdo->prepare("UPDATE leads SET assigned_to=?, assigned_to_name=? WHERE id=? AND is_deleted=0")->execute([$emp, $emp_name, $id]);
        $logName = $emp_name ? $emp_name : 'Unassigned';
        $logHist($id, 'Assigned', '', (string)($emp ?? 0), "Assigned to {$logName}");
        leadResp(true, 'Lead assigned');

    } elseif ($act === 'assign_by') {
        if (!isManager()) leadResp(false, 'No permission');
        $id  = (int)($_POST['id'] ?? 0);
        $emp = (int)($_POST['assigned_by'] ?? 0) ?: null;
        $emp_name = $emp ? lClean($_POST['emp_name'] ?? '') : null;
        
        $pdo->prepare("UPDATE leads SET assigned_by=? WHERE id=? AND is_deleted=0")->execute([$emp, $id]);
        $logName = $emp_name ? $emp_name : 'System/Admin';
        $logHist($id, 'Assigned By', '', (string)($emp ?? 0), "Assigned By updated to {$logName}");
        leadResp(true, 'Lead Assigner updated');

    } elseif ($act === 'bulk_assign') {
        if (!isManager()) leadResp(false, 'No permission');
        $ids = array_filter(array_map('intval', explode(',', $_POST['ids'] ?? '')));
        $emp = (int)($_POST['assigned_to'] ?? 0) ?: null;
        
        $emp_name = null;
        if($emp) {
            $stmtEmp = $pdo->prepare("SELECT name FROM users WHERE id=?");
            $stmtEmp->execute([$emp]);
            $emp_name = $stmtEmp->fetchColumn();
        }

        if (!$ids || !$emp) leadResp(false, 'Invalid data');
        $ph     = implode(',', array_fill(0, count($ids), '?'));
        
        $params = array_merge([$emp, $emp_name], array_values($ids));
        $pdo->prepare("UPDATE leads SET assigned_to=?, assigned_to_name=? WHERE id IN ({$ph})")->execute($params);
        
        foreach ($ids as $lid) {
            $logHist($lid, 'Assigned', '', (string)$emp, "Bulk assigned to {$emp_name}");
        }
        leadResp(true, count($ids) . ' lead(s) assigned');

    } elseif ($act === 'history') {
        // NAYA: History by Mobile number check
        $id = (int)($_POST['id'] ?? 0);
        $stmt = $pdo->prepare("SELECT name, mobile FROM leads WHERE id=?");
        $stmt->execute([$id]);
        $leadData = $stmt->fetch();
        $leadName = $leadData['name'] ?? 'Lead';
        $mobile = $leadData['mobile'] ?? '';

        try {
            $hist = $pdo->prepare("
                SELECT lh.*, u.name as user_name, l.id as lead_ref_id
                FROM lead_history lh 
                LEFT JOIN users u ON lh.user_id=u.id
                JOIN leads l ON lh.lead_id = l.id
                WHERE l.mobile = ?
                ORDER BY lh.created_at DESC
            ");
            $hist->execute([$mobile]);
            $history = $hist->fetchAll();
        } catch (Throwable $e) {
            $history = [];
        }
        leadResp(true, 'OK',['lead_name' => $leadName . " (Mobile: $mobile)", 'history' => $history]);

    } elseif ($act === 'add_note') {
        $id   = (int)($_POST['id']   ?? 0);
        $note = lClean($_POST['note'] ?? '');
        if (!$id || !$note) leadResp(false, 'Invalid data');
        $logHist($id, 'Note Added', '', '', $note);
        leadResp(true, 'Note added');

    // NEW: Check mandatory fields for lead conversion
    } elseif ($act === 'check_mandatory_fields') {
        $leadId = (int)($_POST['lead_id'] ?? 0);
        if (!$leadId) leadResp(false, 'Invalid lead ID');
        
        $stmt = $pdo->prepare("SELECT name, mobile, email, state, country, address FROM leads WHERE id=? AND is_deleted=0");
        $stmt->execute([$leadId]);
        $lead = $stmt->fetch();
        
        if (!$lead) leadResp(false, 'Lead not found');
        
        $mandatoryFields = ['name', 'mobile', 'email', 'state', 'address', 'country'];
        $missingFields = [];
        
        foreach ($mandatoryFields as $field) {
            if (empty(trim($lead[$field] ?? ''))) {
                $missingFields[] = $field;
            }
        }
        
        if (empty($missingFields)) {
            leadResp(true, 'All fields present', ['hasMissingFields' => false, 'missingFields' => []]);
        } else {
            leadResp(true, 'Missing fields found', ['hasMissingFields' => true, 'missingFields' => $missingFields]);
        }

    // NEW: Update lead fields
    } elseif ($act === 'update_lead_fields') {
        $leadId = (int)($_POST['lead_id'] ?? 0);
        if (!$leadId) leadResp(false, 'Invalid lead ID');
        
        $updateFields = [];
        $updateValues = [];
        $allowed = ['name', 'mobile', 'email', 'state', 'country', 'address'];
        
        foreach ($allowed as $field) {
            if (isset($_POST[$field])) {
                $value = lClean($_POST[$field] ?? '');
                if (!empty($value)) {
                    $updateFields[] = "$field = ?";
                    $updateValues[] = $value;
                }
            }
        }
        
        if (empty($updateFields)) {
            leadResp(false, 'No fields to update');
        }
        
        $updateValues[] = $leadId;
        $sql = "UPDATE leads SET " . implode(', ', $updateFields) . " WHERE id=? AND is_deleted=0";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute($updateValues);
        
        $logHist($leadId, 'Fields Updated', '', '', 'Lead mandatory fields updated before conversion');
        leadResp(true, 'Lead fields updated successfully');

    } else {
        leadResp(false, 'Unknown action: ' . $act);
    }

} catch (Throwable $e) {
    leadResp(false, 'Error: ' . $e->getMessage());
}