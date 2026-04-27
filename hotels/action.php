<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth_guard.php';
header('Content-Type: application/json');
ob_start();
requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    ob_end_clean(); echo json_encode(['success'=>false,'message'=>'POST only']); exit;
}

function hotelResp(bool $ok, string $msg, array $x =[]) {
    ob_end_clean(); echo json_encode(array_merge(['success'=>$ok,'message'=>$msg], $x)); exit;
}
function hClean(string $v): string { return trim(strip_tags($v)); }

function uploadFiles(string $field, string $dir, array $exts, int $maxBytes = 8000000): array {
    $saved =[];
    if (empty($_FILES[$field]['name'])) return $saved;
    $names  = (array)$_FILES[$field]['name'];
    $tmps   = (array)$_FILES[$field]['tmp_name'];
    $errors = (array)$_FILES[$field]['error'];
    $sizes  = (array)$_FILES[$field]['size'];
    foreach ($names as $i => $orig) {
        if (empty($orig) || ($errors[$i] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) continue;
        if (($sizes[$i] ?? 0) > $maxBytes) continue;
        $ext = strtolower(pathinfo($orig, PATHINFO_EXTENSION));
        if (!in_array($ext, $exts, true)) continue;
        $fname = uniqid('h_', true) . '.' . $ext;
        if (move_uploaded_file($tmps[$i], $dir . $fname)) $saved[] = $fname;
    }
    return $saved;
}

try {
    $pdo       = db();
    $act       = hClean($_POST['action'] ?? '');
    $userId    = currentUserId(); // 🌟 NAYA: Owner tracking ke liye
    $uploadDir = __DIR__ . '/../uploads/hotels/';
    if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

    $hasMediaCols = false;
    try { $pdo->query("SELECT images FROM hotels LIMIT 0"); $hasMediaCols = true; } catch (Throwable $t) {}

    if ($act === 'add_hotel' || $act === 'edit_hotel') {
        $name = hClean($_POST['name'] ?? '');
        if (!$name) hotelResp(false, 'Hotel name is required');

        $newImgs = $hasMediaCols ? uploadFiles('images', $uploadDir,['jpg','jpeg','png','webp','gif']) :[];
        $newPdfs = $hasMediaCols ? uploadFiles('pdf_brochure', $uploadDir, ['pdf'], 5000000) :[];

        // Formatting Amenities
        $amenities = isset($_POST['amenities']) && is_array($_POST['amenities']) ? implode(',', $_POST['amenities']) : '';

        // 🌟 FIEDLS ARRAY MEIN NAYI FIELDS ADD KI GAYI HAIN 🌟
        $fields =[
            hClean($_POST['name']      ?? ''),
            hClean($_POST['location']  ?? ''),
            hClean($_POST['state']     ?? ''),           // NAYA: State from reference
            hClean($_POST['category']  ?? '3 Star'),
            hClean($_POST['contact_person'] ?? ''),      // NAYA: Person Name from reference
            hClean($_POST['contact']   ?? ''),           // Yahan Phone Number aayega
            hClean($_POST['email']     ?? ''),
            (float)($_POST['rate_single'] ?? 0),
            (float)($_POST['rate_double'] ?? 0),
            (float)($_POST['rate_triple'] ?? 0),
            (float)($_POST['rate_ep'] ?? 0),
            (float)($_POST['rate_cp'] ?? 0),
            (float)($_POST['rate_map'] ?? 0),
            (float)($_POST['rate_ap'] ?? 0),
            $amenities,
            hClean($_POST['contract_end'] ?? '') ?: null,
            hClean($_POST['notes']     ?? ''),
            isset($_POST['is_active']) ? 1 : 0,
        ];

        if ($act === 'add_hotel') {
            // NAYA: Insert query mein state, contact_person aur created_by add kiya gaya
            $fields[] = $userId; // Append created_by
            
            if ($hasMediaCols) {
                $sql = "INSERT INTO hotels (name,location,state,category,contact_person,contact,email,rate_single,rate_double,rate_triple,rate_ep,rate_cp,rate_map,rate_ap,amenities,contract_end,notes,is_active,created_by,images,pdf_brochure) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)";
                $fields[] = $newImgs ? json_encode($newImgs) : null;
                $fields[] = $newPdfs ? $newPdfs[0] : null;
            } else {
                $sql = "INSERT INTO hotels (name,location,state,category,contact_person,contact,email,rate_single,rate_double,rate_triple,rate_ep,rate_cp,rate_map,rate_ap,amenities,contract_end,notes,is_active,created_by) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)";
            }
            $pdo->prepare($sql)->execute($fields);
            hotelResp(true, 'Hotel added successfully!',['id' => (int)$pdo->lastInsertId()]);

        } else {
            $hid = (int)($_POST['hotel_id'] ?? 0);
            if (!$hid) hotelResp(false, 'Invalid hotel ID');

            if ($hasMediaCols) {
                $r = $pdo->prepare("SELECT images, pdf_brochure FROM hotels WHERE id=?"); $r->execute([$hid]); $r = $r->fetch();
                $imgs = is_array(json_decode($r['images'] ?? '', true)) ? json_decode($r['images'], true) :[];
                $all  = array_merge($imgs, $newImgs);
                
                // NAYA: Update query mein state aur contact_person add kiya gaya
                $sql  = "UPDATE hotels SET name=?,location=?,state=?,category=?,contact_person=?,contact=?,email=?,rate_single=?,rate_double=?,rate_triple=?,rate_ep=?,rate_cp=?,rate_map=?,rate_ap=?,amenities=?,contract_end=?,notes=?,is_active=?,images=?,pdf_brochure=? WHERE id=?";
                $fields[] = $all ? json_encode($all) : null;
                $fields[] = $newPdfs ? $newPdfs[0] : ($r['pdf_brochure'] ?? null);
                $fields[] = $hid;
            } else {
                $sql = "UPDATE hotels SET name=?,location=?,state=?,category=?,contact_person=?,contact=?,email=?,rate_single=?,rate_double=?,rate_triple=?,rate_ep=?,rate_cp=?,rate_map=?,rate_ap=?,amenities=?,contract_end=?,notes=?,is_active=? WHERE id=?";
                $fields[] = $hid;
            }
            $pdo->prepare($sql)->execute($fields);
            hotelResp(true, 'Hotel updated successfully!');
        }

    } elseif ($act === 'delete_image') {
        requireRole(2);
        $hid  = (int)($_POST['hotel_id'] ?? 0);
        $file = basename(hClean($_POST['filename'] ?? ''));
        if (!$hid || !$file) hotelResp(false, 'Invalid parameters');
        $row  = $pdo->prepare("SELECT images FROM hotels WHERE id=?"); $row->execute([$hid]); $r = $row->fetch();
        $imgs = is_array(json_decode($r['images'] ?? '', true)) ? json_decode($r['images'], true) :[];
        $imgs = array_values(array_filter($imgs, function($f) use ($file) { return $f !== $file; }));
        $pdo->prepare("UPDATE hotels SET images=? WHERE id=?")->execute([$imgs ? json_encode($imgs) : null, $hid]);
        @unlink($uploadDir . $file);
        hotelResp(true, 'Image removed');

    } elseif ($act === 'delete_hotel') {
        requireRole(2);
        $hid = (int)($_POST['hotel_id'] ?? 0);
        try {
            $row = $pdo->prepare("SELECT images, pdf_brochure FROM hotels WHERE id=?"); $row->execute([$hid]); $r = $row->fetch();
            if ($r) {
                $imgs = json_decode($r['images'] ?? '[]', true);
                if (is_array($imgs)) foreach ($imgs as $f) @unlink($uploadDir . $f);
                if (!empty($r['pdf_brochure'])) @unlink($uploadDir . $r['pdf_brochure']);
            }
        } catch (Throwable $t) {}
        $pdo->prepare("DELETE FROM hotels WHERE id=?")->execute([$hid]);
        hotelResp(true, 'Hotel deleted');

    } elseif ($act === 'toggle_hotel') {
        $hid = (int)($_POST['hotel_id'] ?? 0);
        $pdo->prepare("UPDATE hotels SET is_active = IF(is_active=1, 0, 1) WHERE id=?")->execute([$hid]);
        $r = $pdo->prepare("SELECT is_active FROM hotels WHERE id=?"); $r->execute([$hid]);
        hotelResp(true, 'Status toggled',['is_active' => (int)$r->fetchColumn()]);

    } else {
        hotelResp(false, 'Unknown action: ' . $act);
    }
} catch (Throwable $e) {
    hotelResp(false, 'DB error: ' . $e->getMessage());
}