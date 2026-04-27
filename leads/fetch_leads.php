<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth_guard.php';

header('Content-Type: application/json');
ob_start();
requireLogin();

if (empty($_SERVER['HTTP_X_REQUESTED_WITH'])) {
    ob_end_clean();
    http_response_code(403);
    echo json_encode(['success'=>false,'message'=>'AJAX only']);
    exit;
}

try {
    $pdo    = db();
    $userId = currentUserId();
    $isMgr  = isManager();

    $page   = max(1, (int)($_POST['page']  ?? 1));
    $limit  = min(200, max(10, (int)($_POST['limit'] ?? 25)));
    $offset = ($page - 1) * $limit;

    $where  = ['l.is_deleted = 0'];
    $params =[];

    if (!$isMgr) { $where[] = 'l.assigned_to = ?'; $params[] = $userId; }

    // Existing + New Filters safely merged
    if (!empty($_POST['id'])) { $where[] = 'l.id = ?'; $params[] = (int)$_POST['id']; }
    if (!empty($_POST['name']))    { $where[] = 'l.name LIKE ?';       $params[] = '%'.$_POST['name'].'%'; }
    if (!empty($_POST['mobile']))  { $where[] = 'l.mobile LIKE ?';     $params[] = '%'.$_POST['mobile'].'%'; }
    if (!empty($_POST['email']))   { $where[] = 'l.email LIKE ?';      $params[] = '%'.$_POST['email'].'%'; }
    if (!empty($_POST['source_id'])) { $where[] = 'l.source_id = ?';  $params[] = (int)$_POST['source_id']; }
    if (!empty($_POST['status']))  { $where[] = 'l.status = ?';        $params[] = $_POST['status']; }
    if (!empty($_POST['assigned_to'])) {
        if ($_POST['assigned_to'] === 'unassigned') { $where[] = 'l.assigned_to IS NULL'; }
        else { $where[] = 'l.assigned_to = ?'; $params[] = (int)$_POST['assigned_to']; }
    }
    
    // Purana date logic support
    if (!empty($_POST['date_from'])) { $where[] = 'DATE(l.created_at) >= ?'; $params[] = $_POST['date_from']; }
    if (!empty($_POST['date_to']))   { $where[] = 'DATE(l.created_at) <= ?'; $params[] = $_POST['date_to']; }
    
    // Naya date_range picker logic
    if (!empty($_POST['date_range'])) {
        $dates = explode(' - ', $_POST['date_range']);
        if (count($dates) === 2) {
            $where[] = 'DATE(l.created_at) >= ? AND DATE(l.created_at) <= ?';
            $params[] = trim($dates[0]);
            $params[] = trim($dates[1]);
        }
    }

    $wSQL  = implode(' AND ', $where);
    $count = $pdo->prepare("SELECT COUNT(*) FROM leads l WHERE {$wSQL}");
    $count->execute($params);
    $total = (int)$count->fetchColumn();

    $stmt = $pdo->prepare("
        SELECT l.id, l.name, l.mobile, l.email, l.city, l.country, l.status, l.source_id, l.assigned_to, l.assigned_by,
       l.package, l.adults, l.travel_date, l.check_in, l.check_out, l.follow_up_date, l.notes, l.created_at, l.updated_at, l.is_duplicate,
       ls.name AS source_name
        FROM leads l
        LEFT JOIN lead_sources ls ON l.source_id  = ls.id
        WHERE {$wSQL}
        ORDER BY l.created_at DESC
        LIMIT {$limit} OFFSET {$offset}
    ");
    $stmt->execute($params);
    $leads = $stmt->fetchAll();

    ob_end_clean();
    echo json_encode(['success'=>true,'total'=>$total,'page'=>$page,'limit'=>$limit,'pages'=>(int)ceil($total/$limit),'data'=>$leads]);

} catch (Throwable $e) {
    ob_end_clean();
    echo json_encode(['success'=>false,'message'=>'Error: '.$e->getMessage(),'total'=>0,'data'=>[]]);
}