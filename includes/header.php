<?php
/**
 * includes/header.php
 * Included at top of every page AFTER auth_guard + session start.
 * $pageTitle and $activePage must be set before including.
 */
if (!isset($pageTitle))  $pageTitle  = 'Dashboard';
if (!isset($activePage)) $activePage = 'dashboard';

// ── Calculate path back to CRM root ──────────────────────────────
$crmRoot     = realpath(__DIR__ . '/..');
$currentFile = realpath($_SERVER['SCRIPT_FILENAME']);
$relative    = str_replace($crmRoot, '', $currentFile);
$depth       = max(0, substr_count(ltrim($relative, '/\\'), '/'));
$root        = $depth > 0 ? str_repeat('../', $depth) : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title><?= htmlspecialchars($pageTitle) ?> — Safari CRM</title>
<link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.2/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@300;400;500;600;700&family=Playfair+Display:wght@700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= $root ?>assets/css/style.css">
</head>
<body>

<div id="mobileOverlay" onclick="closeMobileSidebar()"></div>

<!-- TOPBAR -->
<nav id="topbar">
  <button class="toggle-btn" id="sidebarToggle" title="Toggle Sidebar"><i class="fas fa-bars"></i></button>

  <div class="topbar-breadcrumb">
    <div class="page-title"><?= htmlspecialchars($pageTitle) ?></div>
    <div class="page-sub">Welcome, <?= currentUserName() ?> 👋</div>
  </div>

  <div class="topbar-search d-none d-lg-flex">
    <i class="fas fa-search"></i>
    <input type="text" id="globalSearch" placeholder="Search leads, customers...">
  </div>

  <div class="topbar-actions">
    <div class="icon-btn position-relative" title="Notifications">
      <i class="fas fa-bell"></i>
      <span class="notif-dot"></span>
    </div>
    <div class="dropdown">
      <div class="topbar-profile dropdown-toggle" data-bs-toggle="dropdown">
        <div class="t-avatar"><?= strtoupper(substr(currentUserName(),0,2)) ?></div>
        <div class="d-none d-md-block">
          <div class="t-name"><?= currentUserName() ?></div>
          <div class="t-role"><?= isAdmin()?'Admin':(isManager()?'Manager':'Employee') ?></div>
        </div>
        <i class="fas fa-chevron-down t-arrow"></i>
      </div>
      <ul class="dropdown-menu dropdown-menu-end crm-dropdown shadow">
        <li>
          <div class="px-3 py-2" style="border-bottom:1px solid var(--border);margin-bottom:4px;">
            <div style="font-weight:700;font-size:14px;"><?= currentUserName() ?></div>
            <div style="font-size:12px;color:var(--text-muted);"><?= htmlspecialchars($_SESSION['user_email']??'') ?></div>
          </div>
        </li>
        <li><a class="dropdown-item" href="<?= $root ?>settings/index.php"><i class="fas fa-cog"></i> Settings</a></li>
        <li><hr class="dropdown-divider my-1"></li>
        <li><a class="dropdown-item text-danger" href="<?= $root ?>auth/logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
      </ul>
    </div>
  </div>
</nav>
