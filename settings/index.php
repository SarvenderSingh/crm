<?php
/**
 * settings/index.php — System Settings
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth_guard.php';
requireLogin();

$pageTitle  = 'Settings';
$activePage = 'settings';
$pdo = db();

$flash = '';

// ── Handle POST ────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['action'])) {
    $act = $_POST['action'];

    if ($act === 'change_password') {
        $old  = $_POST['old_password'] ?? '';
        $new  = $_POST['new_password'] ?? '';
        $conf = $_POST['confirm_password'] ?? '';
        if (!$old || !$new || !$conf) { $flash='error:All password fields are required.'; }
        elseif ($new !== $conf) { $flash='error:New passwords do not match.'; }
        elseif (strlen($new) < 8) { $flash='error:Password must be at least 8 characters.'; }
        else {
            $stmt = $pdo->prepare("SELECT password_hash FROM users WHERE id=?");
            $stmt->execute([$_SESSION['user_id']]);
            $hash = $stmt->fetchColumn();
            if (!password_verify($old, $hash)) { $flash='error:Current password is incorrect.'; }
            else {
                $newHash = password_hash($new, PASSWORD_BCRYPT, ['cost'=>12]);
                $pdo->prepare("UPDATE users SET password_hash=? WHERE id=?")->execute([$newHash,$_SESSION['user_id']]);
                $flash='success:Password changed successfully!';
            }
        }
    }

    if ($act === 'add_source') {
        requireRole(2);
        $name = trim($_POST['source_name']??'');
        if (!$name) { $flash='error:Source name required.'; }
        else {
            $pdo->prepare("INSERT INTO lead_sources (name) VALUES (?)")->execute([$name]);
            $flash='success:Source "'.$name.'" added!';
        }
    }

    if ($act === 'toggle_source') {
        requireRole(2);
        $sid = (int)($_POST['source_id']??0);
        $pdo->prepare("UPDATE lead_sources SET is_active=IF(is_active=1,0,1) WHERE id=?")->execute([$sid]);
        $flash='success:Source status updated.';
    }

    if ($act === 'delete_source') {
        requireRole(1); // Admin only
        $sid = (int)($_POST['source_id']??0);
        $pdo->prepare("DELETE FROM lead_sources WHERE id=?")->execute([$sid]);
        $flash='success:Source deleted.';
    }
}

// ── Fetch Data ─────────────────────────────────────────────────────
$sources  = $pdo->query("SELECT * FROM lead_sources ORDER BY is_active DESC, name ASC")->fetchAll();
$myUser   = $pdo->prepare("SELECT * FROM users WHERE id=?");
$myUser->execute([$_SESSION['user_id']]);
$myUser   = $myUser->fetch();
$auditLog = $pdo->query("SELECT al.*, u.name as user_name FROM audit_log al LEFT JOIN users u ON al.user_id=u.id ORDER BY al.created_at DESC LIMIT 30")->fetchAll();

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';

function flashAlert(string $flash): void {
    if(!$flash) return;
    [$t,$m]=explode(':',$flash,2);
    $c=$t==='error'?'danger':'success'; $i=$t==='error'?'exclamation-circle':'check-circle';
    echo "<div class='alert alert-{$c} d-flex align-items-center gap-2 mb-3' style='border-radius:10px;font-size:13px;'><i class='fas fa-{$i}'></i>".htmlspecialchars($m)."</div>";
}
flashAlert($flash);
?>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:22px;">

  <!-- ── My Profile ─────────────────────────────────────────────── -->
  <div class="crm-card">
    <div class="crm-card-header"><h3><i class="fas fa-user text-primary-crm me-2"></i>My Profile</h3></div>
    <div class="crm-card-body">
      <div style="display:flex;align-items:center;gap:14px;margin-bottom:20px;padding-bottom:16px;border-bottom:1px solid var(--border);">
        <div class="avatar-sm" style="width:56px;height:56px;font-size:20px;background:var(--primary);"><?=strtoupper(substr(currentUserName(),0,2))?></div>
        <div>
          <div style="font-size:18px;font-weight:700;"><?=currentUserName()?></div>
          <div style="font-size:13px;color:var(--text-muted);"><?=$myUser['email']?></div>
          <span class="badge-crm <?=isAdmin()?'badge-admin':(isManager()?'badge-manager':'badge-employee')?>"><?=isAdmin()?'Admin':(isManager()?'Manager':'Employee')?></span>
        </div>
      </div>
      <div style="font-size:13px;color:var(--text-muted);">
        <div style="display:flex;justify-content:space-between;padding:8px 0;border-bottom:1px solid var(--border);">
          <span>Mobile</span><strong><?=$myUser['mobile']?$myUser['mobile']:'Not set'?></strong>
        </div>
        <div style="display:flex;justify-content:space-between;padding:8px 0;border-bottom:1px solid var(--border);">
          <span>Member Since</span><strong><?=date('d M Y',strtotime($myUser['created_at']))?></strong>
        </div>
        <div style="display:flex;justify-content:space-between;padding:8px 0;">
          <span>Last Login</span><strong><?=$myUser['last_login']?date('d M Y, g:ia',strtotime($myUser['last_login'])):'Never'?></strong>
        </div>
      </div>
    </div>
  </div>

  <!-- ── Change Password ────────────────────────────────────────── -->
  <div class="crm-card">
    <div class="crm-card-header"><h3><i class="fas fa-key text-primary-crm me-2"></i>Change Password</h3></div>
    <div class="crm-card-body">
      <form method="POST">
        <input type="hidden" name="action" value="change_password">
        <div style="display:flex;flex-direction:column;gap:14px;">
          <div>
            <label class="crm-label">Current Password</label>
            <input type="password" name="old_password" class="crm-input" placeholder="Enter current password" required>
          </div>
          <div>
            <label class="crm-label">New Password</label>
            <input type="password" name="new_password" class="crm-input" placeholder="Min 8 characters" minlength="8" required>
          </div>
          <div>
            <label class="crm-label">Confirm New Password</label>
            <input type="password" name="confirm_password" class="crm-input" placeholder="Repeat new password" required>
          </div>
          <button type="submit" class="btn-primary-crm"><i class="fas fa-save"></i> Update Password</button>
        </div>
      </form>
    </div>
  </div>

  <!-- ── Lead Sources ───────────────────────────────────────────── -->
  <?php if(isManager()): ?>
  <div class="crm-card">
    <div class="crm-card-header"><h3><i class="fas fa-globe text-primary-crm me-2"></i>Lead Sources</h3></div>
    <div class="crm-card-body">
      <div style="max-height:300px;overflow-y:auto;margin-bottom:16px;">
        <?php foreach($sources as $s): ?>
        <div style="display:flex;align-items:center;justify-content:space-between;padding:9px 12px;background:var(--bg);border-radius:8px;margin-bottom:6px;">
          <div style="display:flex;align-items:center;gap:10px;">
            <i class="fas fa-circle" style="font-size:8px;color:<?=$s['is_active']?'var(--success)':'var(--text-muted)'?>;"></i>
            <span style="font-size:13px;font-weight:600;"><?=htmlspecialchars($s['name'])?></span>
          </div>
          <div style="display:flex;gap:6px;">
            <form method="POST" style="display:inline;">
              <input type="hidden" name="action" value="toggle_source">
              <input type="hidden" name="source_id" value="<?=$s['id']?>">
              <button type="submit" class="btn-icon <?=$s['is_active']?'btn-icon-view':'btn-icon-edit'?>" style="width:26px;height:26px;" title="Toggle">
                <i class="fas fa-<?=$s['is_active']?'eye':'eye-slash'?>"></i>
              </button>
            </form>
            <?php if(isAdmin()): ?>
            <form method="POST" style="display:inline;" onsubmit="return confirm('Delete this source?');">
              <input type="hidden" name="action" value="delete_source">
              <input type="hidden" name="source_id" value="<?=$s['id']?>">
              <button type="submit" class="btn-icon btn-icon-del" style="width:26px;height:26px;" title="Delete"><i class="fas fa-trash"></i></button>
            </form>
            <?php endif; ?>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
      <!-- Add New Source -->
      <form method="POST" style="display:flex;gap:8px;">
        <input type="hidden" name="action" value="add_source">
        <input type="text" name="source_name" class="crm-input" placeholder="New source name..." required style="flex:1;">
        <button type="submit" class="btn-primary-crm btn-sm"><i class="fas fa-plus"></i> Add</button>
      </form>
    </div>
  </div>
  <?php endif; ?>

  <!-- ── System Info ─────────────────────────────────────────────── -->
  <div class="crm-card">
    <div class="crm-card-header"><h3><i class="fas fa-server text-primary-crm me-2"></i>System Info</h3></div>
    <div class="crm-card-body">
      <?php
        $totalUsers = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
        $totalLeads = $pdo->query("SELECT COUNT(*) FROM leads WHERE is_deleted=0")->fetchColumn();
        $totalBk    = $pdo->query("SELECT COUNT(*) FROM bookings")->fetchColumn();
        $totalCust  = $pdo->query("SELECT COUNT(*) FROM customers")->fetchColumn();
        $info = [
          ['PHP Version', PHP_VERSION],
          ['Server', $_SERVER['SERVER_SOFTWARE'] ?? 'Apache'],
          ['Timezone', date_default_timezone_get()],
          ['Total Users', $totalUsers],
          ['Total Leads', number_format($totalLeads)],
          ['Total Bookings', number_format($totalBk)],
          ['Total Customers', number_format($totalCust)],
          ['CRM Version', '1.0.0'],
        ];
      ?>
      <?php foreach($info as [$label,$val]): ?>
      <div style="display:flex;justify-content:space-between;padding:8px 0;border-bottom:1px solid var(--border);font-size:13px;">
        <span style="color:var(--text-muted);"><?=$label?></span>
        <strong><?=htmlspecialchars($val)?></strong>
      </div>
      <?php endforeach; ?>
    </div>
  </div>

</div>

<!-- ── Audit Log ──────────────────────────────────────────────────── -->
<?php if(isAdmin()): ?>
<div class="crm-card" style="margin-top:4px;">
  <div class="crm-card-header"><h3><i class="fas fa-clipboard-list text-primary-crm me-2"></i>Recent Audit Log</h3></div>
  <div class="crm-card-body" style="padding-top:10px;">
    <div class="crm-table-wrap">
      <table class="crm-table">
        <thead><tr><th>#</th><th>User</th><th>Action</th><th>Table</th><th>IP Address</th><th>Date/Time</th></tr></thead>
        <tbody>
          <?php foreach($auditLog as $log): ?>
          <tr>
            <td><?=$log['id']?></td>
            <td><?=htmlspecialchars($log['user_name']??'System')?></td>
            <td><?=htmlspecialchars($log['action'])?></td>
            <td><span class="badge-crm badge-generated"><?=htmlspecialchars($log['table_name']??'—')?></span></td>
            <td style="font-size:12px;color:var(--text-muted);"><?=$log['ip_address']?></td>
            <td style="font-size:12px;color:var(--text-muted);"><?=date('d M Y, H:i',strtotime($log['created_at']))?></td>
          </tr>
          <?php endforeach; ?>
          <?php if(empty($auditLog)): ?>
          <tr><td colspan="6" style="text-align:center;padding:30px;color:var(--text-muted);">No audit logs yet.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
