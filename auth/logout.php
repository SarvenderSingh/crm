<?php
/**
 * auth/logout.php
 */
session_start();

require_once __DIR__ . '/../config/database.php';

// Log the logout
if (!empty($_SESSION['user_id'])) {
    db()->prepare("INSERT INTO audit_log (user_id, action, ip_address) VALUES (?,?,?)")
         ->execute([$_SESSION['user_id'], 'User Logout', $_SERVER['REMOTE_ADDR']]);
}

// Destroy session completely
$_SESSION = [];
if (ini_get("session.use_cookies")) {
    $p = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $p["path"], $p["domain"], $p["secure"], $p["httponly"]);
}
session_destroy();

header('Location: login.php?msg=logged_out');
exit;
