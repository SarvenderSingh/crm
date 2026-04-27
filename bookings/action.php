<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth_guard.php';
header('Content-Type: application/json');

ob_start();
requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    ob_end_clean(); echo json_encode(['success'=>false,'message'=>'POST only']); exit;
}

function bookingResp(bool $ok, string $msg, array $extra =[]) {
    ob_end_clean(); echo json_encode(array_merge(['success'=>$ok,'message'=>$msg], $extra)); exit;
}
function bClean(string $v): string { return trim(strip_tags($v)); }

try {
    $pdo = db();
    $act = bClean($_POST['action'] ?? '');
    $userId = currentUserId();
    $isMgr = isManager();

    function getOrCreateCustomer($pdo, $name, $mobile) {
        if (!$name) return null;
        if ($mobile) {
            $st = $pdo->prepare("SELECT id FROM customers WHERE mobile = ? LIMIT 1");
            $st->execute([$mobile]);
            if ($row = $st->fetch()) return (int)$row['id'];
        }
        $ins = $pdo->prepare("INSERT INTO customers (name, mobile) VALUES (?, ?)");
        $ins->execute([$name, $mobile]);
        return (int)$pdo->lastInsertId();
    }

    function checkOwnership($pdo, $bid, $userId, $isMgr) {
        if ($isMgr) return true;
        $stmt = $pdo->prepare("SELECT id FROM bookings WHERE id=? AND created_by=?");
        $stmt->execute([$bid, $userId]);
        return $stmt->fetch() ? true : false;
    }

    if ($act === 'add_booking' || $act === 'edit_booking') {
        $bid      = (int)($_POST['booking_id'] ?? 0);
        
        if ($bid && !checkOwnership($pdo, $bid, $userId, $isMgr)) {
            bookingResp(false, 'Unauthorized: You can only edit your own bookings.');
        }

        $custName = bClean($_POST['customer_name'] ?? '');
        $mobile   = bClean($_POST['mobile']        ?? '');
        $total    = (float)($_POST['total_amount'] ?? 0); 
        $gst      = (int)($_POST['gst']            ?? 0); 
        $paid     = (float)($_POST['paid_amount']  ?? 0);
        
        if (!$custName) bookingResp(false, 'Customer name is required');
        $custId = getOrCreateCustomer($pdo, $custName, $mobile);

        $tDate  = bClean($_POST['travel_date'] ?? '') ?: null;
        $rDate  = bClean($_POST['return_date'] ?? '') ?: null;
        $nights = null;
        if ($tDate && $rDate) {
            $nights = max(1, (int)((strtotime($rDate) - strtotime($tDate)) / 86400));
        }

        if ($act === 'add_booking') {
            $seq      = (int)$pdo->query("SELECT COALESCE(MAX(id), 0) + 1 FROM bookings")->fetchColumn();
            $bookCode = 'BK-' . date('Y') . '-' . str_pad($seq, 4, '0', STR_PAD_LEFT);

            $stmt = $pdo->prepare("
                INSERT INTO bookings (booking_code, lead_id, customer_id, hotel_id, package, destination, travel_date, return_date, nights, adults, children, vehicle, total_amount, gst, paid_amount, status, created_by)
                VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)
            ");
            $stmt->execute([$bookCode, (int)($_POST['lead_id']??0)?:null, $custId, (int)($_POST['hotel_id']??0)?:null, bClean($_POST['package']??''), bClean($_POST['destination']??''), $tDate, $rDate, $nights, max(1,(int)($_POST['adults']??2)), max(0,(int)($_POST['children']??0)), bClean($_POST['vehicle']??''), $total, $gst, $paid, bClean($_POST['status']??'Pending'), $userId]);
            $newBid = (int)$pdo->lastInsertId();

            $lid = (int)($_POST['lead_id'] ?? 0);
            if ($lid) $pdo->prepare("UPDATE leads SET status='Converted' WHERE id=?")->execute([$lid]);
            
            bookingResp(true, "Booking $bookCode created!", ['booking_id' => $newBid]);
        } else {
            if (!$bid) bookingResp(false, 'Invalid Booking ID');
            $stmt = $pdo->prepare("
                UPDATE bookings SET customer_id=?, hotel_id=?, package=?, destination=?, travel_date=?, return_date=?, nights=?, adults=?, children=?, vehicle=?, total_amount=?, gst=?, paid_amount=?, status=? WHERE id=?
            ");
            $stmt->execute([$custId, (int)($_POST['hotel_id']??0)?:null, bClean($_POST['package']??''), bClean($_POST['destination']??''), $tDate, $rDate, $nights, max(1,(int)($_POST['adults']??2)), max(0,(int)($_POST['children']??0)), bClean($_POST['vehicle']??''), $total, $gst, $paid, bClean($_POST['status']??'Pending'), $bid]);
            bookingResp(true, "Booking updated!");
        }

    } elseif ($act === 'delete_booking') {
        if (!$isMgr) bookingResp(false, 'Only Admin/Manager can delete bookings.');
        $bid = (int)($_POST['booking_id'] ?? 0);
        $pdo->prepare("DELETE FROM bookings WHERE id=?")->execute([$bid]);
        bookingResp(true, 'Booking deleted permanently');

    } elseif ($act === 'update_status') {
        $bid    = (int)($_POST['booking_id'] ?? 0);
        if (!checkOwnership($pdo, $bid, $userId, $isMgr)) bookingResp(false, 'Unauthorized');
        $status = bClean($_POST['status'] ?? '');
        $pdo->prepare("UPDATE bookings SET status=? WHERE id=?")->execute([$status, $bid]);
        bookingResp(true, 'Status updated');

    } elseif ($act === 'update_payment') {
        $bid  = (int)($_POST['booking_id'] ?? 0);
        if (!checkOwnership($pdo, $bid, $userId, $isMgr)) bookingResp(false, 'Unauthorized');
        $paid = (float)($_POST['paid_amount'] ?? 0);
        $pdo->prepare("UPDATE bookings SET paid_amount=? WHERE id=?")->execute([$paid, $bid]);
        bookingResp(true, 'Payment updated successfully');

    // 🌟 NAYA: GENERATE PERMIT LINK LOGIC (Fixing URL Double Slash Issue)
    } elseif ($act === 'generate_permit_link') {
        $bid = (int)($_POST['booking_ids'] ?? 0);
        if (!$bid) bookingResp(false, 'No booking selected');
        
        $stmt = $pdo->prepare("SELECT permit_file FROM bookings WHERE id = ?");
        $stmt->execute([$bid]);
        $booking = $stmt->fetch();

        if (!$booking || empty($booking['permit_file'])) {
            bookingResp(false, 'Permit file abhi tak upload nahi hui hai. Kripya pehle file upload karein.');
        }
        
        $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || $_SERVER['SERVER_PORT'] == 443) ? "https://" : "http://";
        $host = $_SERVER['HTTP_HOST'];
        
        $scriptPath = dirname(dirname($_SERVER['SCRIPT_NAME'])); 
        $scriptPath = str_replace('\\', '/', $scriptPath); 
        // Ye condition // (double slash) ko hatati hai
        if ($scriptPath === '/' || $scriptPath === '\\') { 
            $scriptPath = ''; 
        }
        
        $generatedLink = $protocol . $host . $scriptPath . "/uploads/permits/" . $booking['permit_file'];
        
        bookingResp(true, 'Link generated successfully',['link' => $generatedLink]);
        
    // 🌟 NAYA: UPLOAD GOVERNMENT PERMIT LOGIC (Absolute Perfect Path Fix)
    } elseif ($act === 'upload_permit') {
        $bid = (int)($_POST['booking_id'] ?? 0);
        if (!$bid) bookingResp(false, 'Invalid booking');
        if (!checkOwnership($pdo, $bid, $userId, $isMgr)) bookingResp(false, 'Unauthorized');

        if (!isset($_FILES['permit_file']) || $_FILES['permit_file']['error'] !== UPLOAD_ERR_OK) {
            bookingResp(false, 'Please select a valid PDF or Image file.');
        }

        $ext = strtolower(pathinfo($_FILES['permit_file']['name'], PATHINFO_EXTENSION));
        $allowed =['pdf', 'jpg', 'jpeg', 'png'];
        if (!in_array($ext, $allowed)) bookingResp(false, 'Only PDF, JPG, and PNG files are allowed.');

        // NAYA: Absolute Path (CRM ke main folder mein 'uploads/permits' banayega)
        // dirname(__DIR__) hume CRM root folder deta hai. Example: /home/user/public_html/
        $baseDir = rtrim(dirname(__DIR__), '/\\'); 
        $uploadDir = $baseDir . '/uploads/permits/';
        
        if (!file_exists($uploadDir)) { 
            mkdir($uploadDir, 0777, true); 
        }

        $fileName = 'permit_' . $bid . '_' . time() . '.' . $ext;
        $targetFile = $uploadDir . $fileName;

        if (move_uploaded_file($_FILES['permit_file']['tmp_name'], $targetFile)) {
            // Permission ko properly set karna taaki browser url read kar sake
            chmod($targetFile, 0644);
            
            $pdo->prepare("UPDATE bookings SET permit_file=? WHERE id=?")->execute([$fileName, $bid]);
            bookingResp(true, 'Permit uploaded successfully!');
        } else {
            bookingResp(false, 'File upload fail ho gaya. Kripya check karein ki uploads folder banaya gaya hai ya nahi.');
        }

    } else {
        bookingResp(false, 'Unknown action');
    }

} catch (Throwable $e) {
    bookingResp(false, 'DB error: ' . $e->getMessage());
}