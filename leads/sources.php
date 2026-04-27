<?php
/**
 * leads/sources.php — Lead Sources Management
 * Accessible from Sidebar under Admin section
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth_guard.php';
requireLogin();
requireRole(2); // Manager+

$pageTitle  = 'Lead Sources';
$activePage = 'sources';
$pdo = db();

$flash = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = $_POST['action'] ?? '';
    if ($act === 'add') {
        $name = trim($_POST['name'] ?? '');
        if ($name) { $pdo->prepare("INSERT INTO lead_sources (name) VALUES (?)")->execute([$name]); $flash='success:Source added!'; }
        else $flash='error:Name required.';
    }
    if ($act === 'toggle') {
        $id = (int)($_POST['id']??0);
        $pdo->prepare("UPDATE lead_sources SET is_active=IF(is_active=1,0,1) WHERE id=?")->execute([$id]);
        $flash='success:Status updated.';
    }
    if ($act === 'delete') {
        requireRole(1);
        $id = (int)($_POST['id']??0);
        $pdo->prepare("DELETE FROM lead_sources WHERE id=?")->execute([$id]);
        $flash='success:Deleted.';
    }
}

$sources = $pdo->query("
    SELECT ls.*, COUNT(l.id) as lead_count
    FROM lead_sources ls
    LEFT JOIN leads l ON l.source_id=ls.id AND l.is_deleted=0
    GROUP BY ls.id ORDER BY ls.is_active DESC, ls.name
")->fetchAll();

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';

if ($flash) {
    [$t,$m] = explode(':',$flash,2);
    $c=$t==='error'?'danger':'success';
    echo "<div class='alert alert-{$c} d-flex align-items-center gap-2 mb-3' style='border-radius:10px;font-size:13px;'><i class='fas fa-".($t==='error'?'exclamation-circle':'check-circle')."'></i>".htmlspecialchars($m)."</div>";
}
?>

<div class="crm-card" style="max-width:700px;">
  <div class="crm-card-header">
    <h3><i class="fas fa-globe text-primary-crm me-2"></i>Lead Sources</h3>
    <span style="font-size:12px;color:var(--text-muted);background:var(--bg);padding:3px 10px;border-radius:20px;font-weight:600;"><?=count($sources)?> sources</span>
  </div>
  <div class="crm-card-body">
    <div style="margin-bottom:20px;">
      <?php foreach($sources as $s): ?>
      <div style="display:flex;align-items:center;justify-content:space-between;padding:11px 14px;background:var(--bg);border-radius:9px;margin-bottom:8px;border:1.5px solid <?=$s['is_active']?'var(--border)':'rgba(0,0,0,0.05)'?>;">
        <div style="display:flex;align-items:center;gap:12px;">
          <div style="width:10px;height:10px;border-radius:50%;background:<?=$s['is_active']?'var(--success)':'var(--text-muted)'?>;"></div>
          <div>
            <div style="font-weight:600;font-size:14px;<?=$s['is_active']?'':'color:var(--text-muted);'?>"><?=htmlspecialchars($s['name'])?></div>
            <div style="font-size:11px;color:var(--text-muted);"><?=$s['lead_count']?> leads · <?=$s['is_active']?'Active':'Inactive'?></div>
          </div>
        </div>
        <div style="display:flex;gap:8px;">
          <form method="POST" style="display:inline;">
            <input type="hidden" name="action" value="toggle">
            <input type="hidden" name="id" value="<?=$s['id']?>">
            <button type="submit" class="btn-outline-crm btn-sm"><?=$s['is_active']?'Disable':'Enable'?></button>
          </form>
          <?php if(isAdmin()): ?>
          <form method="POST" style="display:inline;" onsubmit="return confirm('Delete source? This won\'t delete leads.');">
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="id" value="<?=$s['id']?>">
            <button type="submit" class="btn-icon btn-icon-del"><i class="fas fa-trash"></i></button>
          </form>
          <?php endif; ?>
        </div>
      </div>
      <?php endforeach; ?>
    </div>

    <form method="POST" style="display:flex;gap:10px;">
      <input type="hidden" name="action" value="add">
      <input type="text" name="name" class="crm-input" placeholder="Add new source (e.g. TripAdvisor, IndiaMart)..." required style="flex:1;">
      <button type="submit" class="btn-accent-crm"><i class="fas fa-plus"></i> Add Source</button>
    </form>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
