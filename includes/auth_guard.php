<?php
/**
 * includes/auth_guard.php
 * Include at the TOP of every protected page — before any output.
 *
 * Usage:
 *   require_once __DIR__ . '/../includes/auth_guard.php';
 *   requireRole(1);  // 1=Admin only, 2=Manager+, 3=All
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function requireLogin(): void {
    if (empty($_SESSION['user_id'])) {
        header('Location: ' . (defined('APP_URL') ? APP_URL : '') . '/auth/login.php?redirect=' . urlencode($_SERVER['REQUEST_URI']));
        exit;
    }
}

function requireRole(int $minRole = 3): void {
    requireLogin();
    // role_id: 1=Admin(lowest number = highest power), 3=Employee
    if ((int)$_SESSION['user_role'] > $minRole) {
        http_response_code(403);
        die('<div style="font-family:sans-serif;text-align:center;padding:60px;color:#c62828;"><h2>🚫 Access Denied</h2><p>You do not have permission to view this page.</p><a href="../dashboard.php">← Back to Dashboard</a></div>');
    }
}

function isAdmin():   bool { return (int)($_SESSION['user_role'] ?? 99) === 1; }
function isManager(): bool { return (int)($_SESSION['user_role'] ?? 99) <= 2; }
function currentUserId(): int { return (int)($_SESSION['user_id'] ?? 0); }
function currentUserName(): string { return htmlspecialchars($_SESSION['user_name'] ?? 'User'); }
