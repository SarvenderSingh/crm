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

function custResp(bool $ok, string $msg, array $x =[]): void {
    ob_end_clean();
    echo json_encode(array_merge(['success'=>$ok,'message'=>$msg], $x));
    exit;
}
function cClean(string $v): string { return trim(strip_tags($v)); }

try {
    $pdo = db();
    $act = cClean($_POST['action'] ?? '');

    if ($act === 'add_customer' || $act === 'edit_customer') {
        $cid    = (int)($_POST['customer_id'] ?? 0);
        $name   = cClean($_POST['name']       ?? '');
        $mobile = cClean($_POST['mobile']     ?? '');
        if (!$name)   custResp(false, 'Customer name is required');
        if (!$mobile) custResp(false, 'Mobile number is required');

        // Check Duplicate
        $dup = $pdo->prepare("SELECT id FROM customers WHERE mobile = ? AND id != ? LIMIT 1");
        $dup->execute([$mobile, $cid]);
        if ($dup->fetch()) custResp(false, 'Customer with mobile ' . $mobile . ' already exists');

        // File Upload Logic for ID Proof
        $docPath = cClean($_POST['existing_doc'] ?? '');
        if (isset($_FILES['id_document']) && $_FILES['id_document']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = __DIR__ . '/../uploads/customers/';
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);
            
            $ext = strtolower(pathinfo($_FILES['id_document']['name'], PATHINFO_EXTENSION));
            $allowed =['jpg', 'jpeg', 'png', 'pdf'];
            if(in_array($ext, $allowed)) {
                $fileName = 'id_' . time() . '_' . rand(100,999) . '.' . $ext;
                if (move_uploaded_file($_FILES['id_document']['tmp_name'], $uploadDir . $fileName)) {
                    $docPath = $fileName;
                }
            } else {
                custResp(false, 'Invalid file type. Only JPG, PNG, PDF allowed.');
            }
        }

        $tag      = cClean($_POST['customer_tag'] ?? 'Regular');
        $email    = cClean($_POST['email'] ?? '');
        $dob      = cClean($_POST['dob'] ?? '') ?: null;
        $anni     = cClean($_POST['anniversary'] ?? '') ?: null;
        $city     = cClean($_POST['city'] ?? '');
        $state    = cClean($_POST['state'] ?? '');
        $address  = cClean($_POST['address'] ?? '');
        $idProof  = cClean($_POST['id_proof'] ?? '');
        $idNum    = cClean($_POST['id_number'] ?? '');
        $leadId   = (int)($_POST['lead_id'] ?? 0) ?: null;

        if ($act === 'add_customer') {
            $pdo->prepare("
                INSERT INTO customers (name, customer_tag, mobile, email, dob, anniversary, city, state, address, id_proof, id_number, id_document, lead_id)
                VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)
            ")->execute([$name, $tag, $mobile, $email, $dob, $anni, $city, $state, $address, $idProof, $idNum, $docPath, $leadId]);
            custResp(true, 'VIP Customer added successfully!',['id' => (int)$pdo->lastInsertId()]);
        } else {
            if (!$cid) custResp(false, 'Invalid customer ID');
            $pdo->prepare("
                UPDATE customers
                SET name=?, customer_tag=?, mobile=?, email=?, dob=?, anniversary=?, city=?, state=?, address=?, id_proof=?, id_number=?, id_document=?
                WHERE id=?
            ")->execute([$name, $tag, $mobile, $email, $dob, $anni, $city, $state, $address, $idProof, $idNum, $docPath, $cid]);
            custResp(true, 'Customer details updated!');
        }

    } elseif ($act === 'delete_customer') {
        requireRole(2);
        $cid = (int)($_POST['customer_id'] ?? 0);
        if (!$cid) custResp(false, 'Invalid ID');
        $pdo->prepare("DELETE FROM customers WHERE id=?")->execute([$cid]);
        custResp(true, 'Customer deleted');

    } elseif ($act === 'get') {
        $id = (int)($_POST['id'] ?? 0);
        $st = $pdo->prepare("SELECT * FROM customers WHERE id=?");
        $st->execute([$id]);
        $c = $st->fetch();
        if (!$c) custResp(false, 'Customer not found');

        $bk = $pdo->prepare("
            SELECT b.*, h.name as hotel_name
            FROM bookings b LEFT JOIN hotels h ON b.hotel_id = h.id
            WHERE b.customer_id = ? ORDER BY b.created_at DESC
        ");
        $bk->execute([$id]);
        custResp(true, 'OK',['data' => $c, 'bookings' => $bk->fetchAll()]);

    } else {
        custResp(false, 'Unknown action: ' . $act);
    }

} catch (Throwable $e) {
    error_log('[Customers] ' . $e->getMessage() . ' at ' . $e->getFile() . ':' . $e->getLine());
    custResp(false, 'DB error: ' . $e->getMessage());
}