<?php
/**
 * includes/sidebar.php
 * Uses $root calculated in header.php (already included before this)
 */

// Fetch badge counts safely
$unassigned = 0; $new_leads = 0;
try {
    $unassigned = (int)db()->query("SELECT COUNT(*) FROM leads WHERE assigned_to IS NULL AND is_deleted=0")->fetchColumn();
    $new_leads  = (int)db()->query("SELECT COUNT(*) FROM leads WHERE DATE(created_at)=CURDATE() AND is_deleted=0")->fetchColumn();
} catch(Exception $e){}

function navItem(string $href, string $icon, string $label, string $page, string $activePage, int $badge=0, string $root=''): string {
    $cls = $activePage===$page ? ' active' : '';
    $b   = $badge>0 ? "<span class='badge-nav'>{$badge}</span>" : '';
    return "<a class='nav-item{$cls}' href='{$root}{$href}' title='{$label}'><i class='{$icon}'></i><span class='nav-label'>{$label}</span>{$b}</a>";
}
?>
<!-- SIDEBAR -->
<aside id="sidebar">
  <div class="sidebar-logo">
    <div class="logo-icon">🦁</div>
    <div class="logo-text">
      <span class="logo-name">Safari CRM</span>
      <span class="logo-sub">Jungle Safari Bharat</span>
    </div>
  </div>

  <nav class="sidebar-nav">
    <div class="nav-section-title">MAIN MENU</div>
    <?= navItem('dashboard.php',        'fas fa-tachometer-alt','Dashboard', 'dashboard', $activePage, $new_leads,  $root) ?>
    <?= navItem('leads/index.php',       'fas fa-user-tag',      'Leads',     'leads',     $activePage, $unassigned, $root) ?>
    <?= navItem('bookings/index.php',    'fas fa-calendar-check','Bookings',  'bookings',  $activePage, 0, $root) ?>
    <?= navItem('customers/index.php',   'fas fa-users',         'Customers', 'customers', $activePage, 0, $root) ?>

    <div class="nav-section-title">OPERATIONS</div>
    <?= navItem('estimates/index.php',   'fas fa-file-invoice',  'Estimates', 'estimates', $activePage, 0, $root) ?>
    <?= navItem('hotels/index.php',      'fas fa-hotel',         'Hotels',    'hotels',    $activePage, 0, $root) ?>
    <?= navItem('reports/index.php',     'fas fa-chart-bar',     'Reports',   'reports',   $activePage, 0, $root) ?>

    <?php if(isManager()): ?>
    <div class="nav-section-title">ADMIN</div>
    <?= navItem('users/index.php',       'fas fa-user-cog',      'Team',      'users',     $activePage, 0, $root) ?>
    <?= navItem('leads/sources.php',     'fas fa-globe',         'Sources',   'sources',   $activePage, 0, $root) ?>
    <?php endif; ?>

    <?php if(isAdmin()): ?>
    <?= navItem('settings/index.php',    'fas fa-cog',           'Settings',  'settings',  $activePage, 0, $root) ?>
    <?php endif; ?>
  </nav>

  <div class="sidebar-footer">
    <div class="sf-avatar"><?= strtoupper(substr(currentUserName(),0,2)) ?></div>
    <div class="sf-info">
      <div class="sf-name"><?= currentUserName() ?></div>
      <div class="sf-role"><?= isAdmin()?'Super Admin':(isManager()?'Manager':'Employee') ?></div>
    </div>
    <a href="<?= $root ?>auth/logout.php" class="sf-logout" title="Logout"><i class="fas fa-sign-out-alt"></i></a>
  </div>
</aside>

<!-- MAIN CONTENT WRAPPER OPENS (closed in footer.php) -->
<main id="mainContent">
