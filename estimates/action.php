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

function estResp(bool $ok, string $msg, array $x =[]): void {
    ob_end_clean();
    echo json_encode(array_merge(['success'=>$ok,'message'=>$msg], $x));
    exit;
}
function eClean(string $v): string { return trim(strip_tags($v)); }

try {
    $pdo = db();
    $act = eClean($_POST['action'] ?? '');
    $userId = currentUserId();
    $isMgr = isManager();

    // 🌟 BANK SETTINGS SAVE
    if ($act === 'save_bank_settings') {
        if (!$isMgr) estResp(false, 'Only Admin/Manager can update bank details.');
        $keys =[
            'bank_name' => eClean($_POST['bank_name'] ?? ''),
            'acc_name'  => eClean($_POST['acc_name'] ?? ''),
            'acc_no'    => eClean($_POST['acc_no'] ?? ''),
            'ifsc'      => eClean($_POST['ifsc'] ?? ''),
            'upi'       => eClean($_POST['upi'] ?? '')
        ];
        $stmt = $pdo->prepare("INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = ?");
        foreach ($keys as $k => $v) { $stmt->execute([$k, $v, $v]); }
        estResp(true, 'Bank details saved to Database!');

    // 🌟 ADD / EDIT ESTIMATE (With Reference Features)
    } elseif ($act === 'add_estimate' || $act === 'edit_estimate') {
        $eid     = (int)($_POST['estimate_id'] ?? 0);
        $cust    = eClean($_POST['customer_name'] ?? '');
        $mobile  = eClean($_POST['mobile'] ?? ''); 
        $email   = eClean($_POST['email'] ?? '');     // NAYA
        $website = eClean($_POST['website'] ?? '');   // NAYA
        $type    = eClean($_POST['estimate_type'] ?? ''); 
        $dest    = eClean($_POST['destination'] ?? '');   
        $amount  = (float)($_POST['amount'] ?? 0);
        $gst     = (int)($_POST['gst'] ?? 0);      
        $payStat = eClean($_POST['payment_status'] ?? 'Unpaid'); // NAYA
        $assign  = (int)($_POST['assigned_to'] ?? 0) ?: null;    // NAYA
        $valid   = eClean($_POST['valid_till'] ?? '') ?: null;
        
        $leadId = (int)($_POST['lead_id'] ?? 0) ?: null;
        if ($leadId) {
            $chk = $pdo->prepare("SELECT id FROM leads WHERE id = ?");
            $chk->execute([$leadId]);
            if (!$chk->fetchColumn()) $leadId = null; 
        }

        if (!$cust)   estResp(false, 'Customer name is required');
        if (!$amount) estResp(false, 'Amount is required');

        if ($act === 'add_estimate') {
            $maxId  = (int)$pdo->query("SELECT COALESCE(MAX(id), 0) FROM estimates")->fetchColumn();
            $estNo  = 'EST-' . date('Y') . '-' . str_pad($maxId + 1, 4, '0', STR_PAD_LEFT);

            $pdo->prepare("
                INSERT INTO estimates (estimate_no, lead_id, customer_name, mobile, email, website, estimate_type, destination, package, details, amount, gst, payment_status, valid_till, status, assigned_to, created_by)
                VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)
            ")->execute([$estNo, $leadId, $cust, $mobile, $email, $website, $type, $dest, eClean($_POST['package'] ?? ''), eClean($_POST['details'] ?? ''), $amount, $gst, $payStat, $valid, eClean($_POST['status']  ?? 'Draft'), $assign, $userId]);
            
            estResp(true, 'Estimate ' . $estNo . ' created!', ['id' => (int)$pdo->lastInsertId()]);
        } else {
            if (!$eid) estResp(false, 'Invalid estimate ID');
            
            $pdo->prepare("
                UPDATE estimates
                SET customer_name=?, mobile=?, email=?, website=?, estimate_type=?, destination=?, package=?, details=?, amount=?, gst=?, payment_status=?, valid_till=?, status=?, lead_id=?, assigned_to=?
                WHERE id=?
            ")->execute([$cust, $mobile, $email, $website, $type, $dest, eClean($_POST['package'] ?? ''), eClean($_POST['details'] ?? ''), $amount, $gst, $payStat, $valid, eClean($_POST['status'] ?? 'Draft'), $leadId, $assign, $eid]);
            estResp(true, 'Estimate updated successfully!');
        }

    } elseif ($act === 'delete_estimate') {
        requireRole(2);
        $eid = (int)($_POST['estimate_id'] ?? 0);
        if (!$eid) estResp(false, 'Invalid ID');
        $pdo->prepare("DELETE FROM estimates WHERE id=?")->execute([$eid]);
        estResp(true, 'Estimate deleted');

    } elseif ($act === 'change_status') {
        $eid = (int)($_POST['estimate_id'] ?? 0);
        $st  = eClean($_POST['status'] ?? '');
        if (!$eid) estResp(false, 'Invalid Request');
        $pdo->prepare("UPDATE estimates SET status=? WHERE id=?")->execute([$st, $eid]);
        estResp(true, 'Status updated to ' . $st);

    } elseif ($act === 'change_payment_status') {
        $eid = (int)($_POST['estimate_id'] ?? 0);
        $pst = eClean($_POST['payment_status'] ?? '');
        if (!$eid) estResp(false, 'Invalid Request');
        $pdo->prepare("UPDATE estimates SET payment_status=? WHERE id=?")->execute([$pst, $eid]);
        estResp(true, 'Payment status updated!');

    } elseif ($act === 'convert_booking') {
        $eid = (int)($_POST['estimate_id'] ?? 0);
        if (!$eid) estResp(false, 'Invalid Estimate ID');

        $estStmt = $pdo->prepare("SELECT * FROM estimates WHERE id=?");
        $estStmt->execute([$eid]);
        $e = $estStmt->fetch();
        if (!$e) estResp(false, 'Estimate not found');

        $custId = null;
        if (!empty($e['mobile'])) {
            $cStmt = $pdo->prepare("SELECT id FROM customers WHERE mobile = ? LIMIT 1");
            $cStmt->execute([$e['mobile']]);
            if ($row = $cStmt->fetch()) $custId = (int)$row['id'];
        }
        if (!$custId) {
            $pdo->prepare("INSERT INTO customers (name, mobile) VALUES (?, ?)")->execute([$e['customer_name'], $e['mobile']]);
            $custId = (int)$pdo->lastInsertId();
        }

        $seq = (int)$pdo->query("SELECT COALESCE(MAX(id), 0) + 1 FROM bookings")->fetchColumn();
        $bookCode = 'BK-' . date('Y') . '-' . str_pad($seq, 4, '0', STR_PAD_LEFT);

        $pdo->prepare("
            INSERT INTO bookings (booking_code, lead_id, customer_id, package, total_amount, gst, paid_amount, status, created_by)
            VALUES (?,?,?,?,?,?,0,'Pending',?)
        ")->execute([$bookCode, $e['lead_id'], $custId, $e['package'], $e['amount'], $e['gst'], $userId]);

        $pdo->prepare("UPDATE estimates SET status='Approved' WHERE id=?")->execute([$eid]);
        estResp(true, "Success! Converted to Booking: $bookCode");

    // 🌟 GENERATE PUBLIC QUOTE LINK 🌟
    } elseif ($act === 'generate_quote_link') {
        $eid = (int)($_POST['estimate_id'] ?? 0);
        if (!$eid) estResp(false, 'Invalid ID');
        
        $secretKey = "JUNGLE_SAFARI_QUOTE_2026";
        $hash = md5($eid . $secretKey);
        
        $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || $_SERVER['SERVER_PORT'] == 443) ? "https://" : "http://";
        $host = $_SERVER['HTTP_HOST'];
        $scriptPath = dirname(dirname($_SERVER['SCRIPT_NAME'])); 
        $scriptPath = str_replace('\\', '/', $scriptPath); 
        if ($scriptPath === '/' || $scriptPath === '\\') { $scriptPath = ''; }
        
        $generatedLink = $protocol . $host . $scriptPath . "/estimates/view_quote.php?id=" . $eid . "&token=" . $hash;
        
        estResp(true, 'Link generated successfully',['link' => $generatedLink]);

    } else {
        estResp(false, 'Unknown action: ' . $act);
    }

} catch (Throwable $e) {
    error_log('[Estimates] ' . $e->getMessage());
    estResp(false, 'DB error: ' . $e->getMessage());
}