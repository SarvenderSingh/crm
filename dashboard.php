<?php
/**
 * dashboard.php — Main Analytics Dashboard
 */
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth_guard.php';
requireLogin();

$pageTitle  = 'Dashboard';
$activePage = 'dashboard';

$pdo    = db();
$userId = currentUserId();
$isMgr  = isManager();

// ── Role-Based Filters ────────────────────────────────────────────
// If manager, see all leads. If employee, see only assigned leads.
$leadFilter = $isMgr ? "is_deleted=0" : "is_deleted=0 AND assigned_to = " . (int)$userId;

// ── Fetch Stats ───────────────────────────────────────────────────
$totalLeads = $pdo->query("SELECT COUNT(*) FROM leads WHERE $leadFilter")->fetchColumn();
$leadsToday = $pdo->query("SELECT COUNT(*) FROM leads WHERE DATE(created_at)=CURDATE() AND $leadFilter")->fetchColumn();

// 🌟 FIXED: Unassigned will look at the whole system, Follow-ups for employee
$unassigned      = $pdo->query("SELECT COUNT(*) FROM leads WHERE assigned_to IS NULL AND is_deleted=0")->fetchColumn();
$todaysFollowups = $pdo->query("SELECT COUNT(*) FROM leads WHERE DATE(follow_up_date) = CURDATE() AND status NOT IN ('Converted', 'Not Interested', 'Duplicate', 'Fake Lead') AND $leadFilter")->fetchColumn();

$converted  = $pdo->query("SELECT COUNT(*) FROM leads WHERE status='Converted' AND $leadFilter")->fetchColumn();
$customers  = $pdo->query("SELECT COUNT(*) FROM customers")->fetchColumn();

// Only managers usually need to see company revenue & overall bookings
$bookings = 0;
$revenue  = 0;
if ($isMgr) {
    $bookings = $pdo->query("SELECT COUNT(*) FROM bookings WHERE MONTH(created_at)=MONTH(NOW()) AND YEAR(created_at)=YEAR(NOW())")->fetchColumn();
    $revenue  = $pdo->query("SELECT COALESCE(SUM(paid_amount),0) FROM bookings WHERE MONTH(created_at)=MONTH(NOW())")->fetchColumn();
}

$convRate = $totalLeads > 0 ? round(($converted / $totalLeads) * 100) : 0;

// ── Lead Status Breakdown ─────────────────────────────────────────
$statusBreakdown = $pdo->query("
    SELECT status, COUNT(*) as cnt
    FROM leads WHERE $leadFilter
    GROUP BY status
")->fetchAll();

// ── Last 7 days trend ─────────────────────────────────────────────
$trend = $pdo->query("
    SELECT DATE(created_at) as day, COUNT(*) as cnt
    FROM leads
    WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY) AND $leadFilter
    GROUP BY DATE(created_at)
    ORDER BY day ASC
")->fetchAll();
$trendDays  = array_column($trend, 'day');
$trendCounts= array_column($trend, 'cnt');

// ── Source breakdown ──────────────────────────────────────────────
$sources = $pdo->query("
    SELECT ls.name, COUNT(l.id) as cnt
    FROM leads l
    JOIN lead_sources ls ON l.source_id = ls.id
    WHERE l.$leadFilter
    GROUP BY ls.name ORDER BY cnt DESC LIMIT 8
")->fetchAll();

// ── Top employees (Managers only) ─────────────────────────────────
$topEmployees =[];
if ($isMgr) {
    $topEmployees = $pdo->query("
        SELECT u.name, COUNT(l.id) as total,
               SUM(l.status='Converted') as converted
        FROM leads l JOIN users u ON l.assigned_to = u.id
        WHERE l.is_deleted=0
        GROUP BY u.id ORDER BY total DESC LIMIT 5
    ")->fetchAll();
}

// ── Recent leads (last 10) ────────────────────────────────────────
$recentLeads = $pdo->query("
    SELECT l.*, ls.name as source_name,
           u.name as assigned_name
    FROM leads l
    LEFT JOIN lead_sources ls ON l.source_id = ls.id
    LEFT JOIN users u ON l.assigned_to = u.id
    WHERE l.$leadFilter
    ORDER BY l.created_at DESC LIMIT 10
")->fetchAll();

// JSON for charts
$statusJSON  = json_encode($statusBreakdown);
$trendJSON   = json_encode(['days' => $trendDays, 'counts' => $trendCounts]);
$sourcesJSON = json_encode($sources);

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';

function fmtMoney($v){ return '₹' . number_format($v, 0, '.', ','); }
?>

<!-- ── Page Content ──────────────────────────────────────────────── -->
<div class="stat-grid">
  <div class="stat-card">
    <div class="stat-icon" style="background:#e8f5e9;color:#2e7d32;"><i class="fas fa-user-tag"></i></div>
    <div>
      <div class="stat-val"><?= number_format($totalLeads) ?></div>
      <div class="stat-label"><?= $isMgr ? 'Total Leads' : 'My Leads' ?></div>
      <div class="stat-change up"><i class="fas fa-arrow-up"></i> <?= $leadsToday ?> added today</div>
    </div>
  </div>
  
  <?php if ($isMgr): ?>
  <div class="stat-card">
    <div class="stat-icon" style="background:#e1f5fe;color:#0277bd;"><i class="fas fa-calendar-check"></i></div>
    <div>
      <div class="stat-val"><?= number_format($bookings) ?></div>
      <div class="stat-label">Bookings This Month</div>
      <div class="stat-change up"><i class="fas fa-check-circle"></i> Active</div>
    </div>
  </div>
  <?php else: ?>
  <div class="stat-card">
    <div class="stat-icon" style="background:#e1f5fe;color:#0277bd;"><i class="fas fa-check-circle"></i></div>
    <div>
      <div class="stat-val"><?= number_format($converted) ?></div>
      <div class="stat-label">My Converted Leads</div>
      <div class="stat-change up"><i class="fas fa-trophy"></i> Good Job!</div>
    </div>
  </div>
  <?php endif; ?>

  <div class="stat-card">
    <div class="stat-icon" style="background:#fff3e0;color:#e65100;"><i class="fas fa-users"></i></div>
    <div>
      <div class="stat-val"><?= number_format($customers) ?></div>
      <div class="stat-label">Total Customers</div>
      <div class="stat-change up"><i class="fas fa-user-check"></i> <?= $convRate ?>% conversion</div>
    </div>
  </div>
  
  <?php if ($isMgr): ?>
  <div class="stat-card">
    <div class="stat-icon" style="background:#fce4ec;color:#c62828;"><i class="fas fa-rupee-sign"></i></div>
    <div>
      <div class="stat-val"><?= fmtMoney($revenue) ?></div>
      <div class="stat-label">Revenue This Month</div>
      <div class="stat-change <?= $revenue > 0 ? 'up' : 'down' ?>">
        <i class="fas fa-chart-line"></i> Collected
      </div>
    </div>
  </div>
  <?php endif; ?>
</div>

<!-- 🌟 FIXED: Quick Row with Conditional Unassigned/Followups 🌟 -->
<div style="display:grid;grid-template-columns:repeat(3,1fr);gap:16px;margin-bottom:24px;">
  <div style="background:var(--primary-dark);border-radius:var(--radius);padding:22px;color:#fff;">
    <div style="font-size:34px;font-weight:700;color:var(--accent);"><?= $leadsToday ?></div>
    <div style="font-size:13px;opacity:.65;"><?= $isMgr ? 'New Leads Today (Company)' : 'New Leads Assigned Today' ?></div>
  </div>
  
  <div style="background:var(--primary-dark);border-radius:var(--radius);padding:22px;color:#fff;">
    <div style="font-size:34px;font-weight:700;color:var(--accent);"><?= $convRate ?>%</div>
    <div style="font-size:13px;opacity:.65;">Conversion Rate</div>
  </div>
  
  <?php if($isMgr): ?>
  <!-- MANAGER: UNASSIGNED LEADS -->
  <div style="background:var(--primary-dark);border-radius:var(--radius);padding:22px;color:#fff;">
    <div style="font-size:34px;font-weight:700;color:<?= $unassigned > 0 ? '#ffcc02' : 'var(--accent)' ?>;"><?= $unassigned ?></div>
    <div style="font-size:13px;opacity:.65;">Unassigned Leads <?= $unassigned > 0 ? '⚠' : '' ?></div>
  </div>
  <?php else: ?>
  <!-- EMPLOYEE: TODAY'S FOLLOW-UPS -->
  <div style="background:var(--primary-dark);border-radius:var(--radius);padding:22px;color:#fff;">
    <div style="font-size:34px;font-weight:700;color:<?= $todaysFollowups > 0 ? '#ffcc02' : 'var(--accent)' ?>;"><?= $todaysFollowups ?></div>
    <div style="font-size:13px;opacity:.65;">Today's Pending Follow-ups <?= $todaysFollowups > 0 ? '⚠' : '' ?></div>
  </div>
  <?php endif; ?>
</div>

<!-- Charts Row -->
<div class="chart-grid-2">
  <div class="crm-card">
    <div class="crm-card-header">
      <h3><i class="fas fa-chart-line text-primary-crm me-2"></i>Lead Trend (Last 7 Days)</h3>
    </div>
    <div class="crm-card-body"><canvas id="trendChart" class="crm-chart"></canvas></div>
  </div>
  <div class="crm-card">
    <div class="crm-card-header">
      <h3><i class="fas fa-chart-pie text-accent me-2"></i>Lead Status Split</h3>
    </div>
    <div class="crm-card-body"><canvas id="statusChart" class="crm-chart"></canvas></div>
  </div>
</div>

<div class="chart-grid-eq">
  <div class="crm-card">
    <div class="crm-card-header">
      <h3><i class="fas fa-globe text-primary-crm me-2"></i>Source-wise Leads</h3>
    </div>
    <div class="crm-card-body"><canvas id="sourceChart" class="crm-chart"></canvas></div>
  </div>
  
  <?php if ($isMgr): ?>
  <div class="crm-card">
    <div class="crm-card-header">
      <h3><i class="fas fa-trophy text-accent me-2"></i>Top Performers</h3>
    </div>
    <div class="crm-card-body">
      <?php foreach ($topEmployees as $i => $emp): ?>
        <?php $pct = $topEmployees[0]['total'] > 0 ? round($emp['total']/$topEmployees[0]['total']*100) : 0; ?>
        <div style="margin-bottom:16px;">
          <div style="display:flex;justify-content:space-between;font-size:13px;margin-bottom:4px;">
            <div class="user-cell">
              <div class="avatar-sm" style="background:<?=['#1a5c3a','#e8a838','#0277bd','#c62828','#7b1fa2'][$i % 5] ?>;font-size:11px;">
                <?= strtoupper(substr(explode(' ',$emp['name'])[0],0,1).substr(explode(' ',$emp['name'])[1]??'',0,1)) ?>
              </div>
              <span style="font-weight:600;"><?= htmlspecialchars($emp['name']) ?></span>
            </div>
            <span style="font-weight:700;color:var(--primary);"><?= $emp['total'] ?> leads</span>
          </div>
          <div class="perf-bar-wrap">
            <div class="perf-bar-fill" style="width:<?= $pct ?>%"></div>
          </div>
        </div>
      <?php endforeach; ?>
      <?php if (empty($topEmployees)): ?>
        <p class="text-muted-crm">No data yet. Assign leads to team members.</p>
      <?php endif; ?>
    </div>
  </div>
  <?php endif; ?>
</div>

<!-- Recent Leads -->
<div class="crm-card">
  <div class="crm-card-header">
    <h3><i class="fas fa-clock text-primary-crm me-2"></i>Recent Leads</h3>
    <a href="leads/index.php" class="btn-outline-crm btn-sm">View All</a>
  </div>
  <div class="crm-card-body" style="padding-top:10px;">
    <div class="crm-table-wrap">
      <table class="crm-table">
        <thead>
          <tr><th>#</th><th>Name</th><th>Mobile</th><th>Source</th><th>Status</th><th>Assigned To</th><th>Added</th></tr>
        </thead>
        <tbody>
          <?php foreach ($recentLeads as $l): ?>
          <tr>
            <td class="text-primary-crm fw-700">#<?= $l['id'] ?></td>
            <td>
              <div class="user-cell">
                <?= avatarHtml($l['name'], 30) ?>
                <div>
                  <div style="font-weight:600;"><?= htmlspecialchars($l['name']) ?></div>
                  <div class="text-muted-crm"><?= htmlspecialchars($l['city'] ?? '') ?></div>
                </div>
              </div>
            </td>
            <td><?= htmlspecialchars($l['mobile']) ?></td>
            <td><?= htmlspecialchars($l['source_name'] ?? '—') ?></td>
            <td><?= statusBadge($l['status']) ?></td>
            <td><?= $l['assigned_name'] ? htmlspecialchars($l['assigned_name']) : '<span class="text-muted-crm">Unassigned</span>' ?></td>
            <td class="text-muted-crm"><?= timeAgoPhp($l['created_at']) ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php
// PHP helpers
function statusBadge(string $s): string {
  $map =['Generated'=>'badge-generated','Contacted'=>'badge-contacted','Interested'=>'badge-interested','Not Interested'=>'badge-not-interested','Converted'=>'badge-converted','Duplicate'=>'badge-duplicate','Query'=>'badge-query'];
  return '<span class="badge-crm '.($map[$s]??'badge-generated').'">'.htmlspecialchars($s).'</span>';
}
function avatarHtml(string $name, int $sz=32): string {
  // Safe extraction of initials even if name is blank or weirdly formatted
  $parts = array_filter(explode(' ', trim($name)));
  $initials = '';
  foreach(array_slice($parts, 0, 2) as $p) { $initials .= strtoupper($p[0] ?? ''); }
  if(!$initials) $initials = '?';
  
  $colors =['#1a5c3a','#0277bd','#e65100','#6a1b9a','#c62828'];
  $c = $colors[abs(crc32($name)) % count($colors)];
  return "<div class='avatar-sm' style='width:{$sz}px;height:{$sz}px;background:{$c};font-size:".(int)($sz*.36)."px;'>{$initials}</div>";
}
function timeAgoPhp(string $dt): string {
  $sec = time() - strtotime($dt);
  if($sec < 60)    return 'Just now';
  if($sec < 3600)  return floor($sec/60).'m ago';
  if($sec < 86400) return floor($sec/3600).'h ago';
  return floor($sec/86400).'d ago';
}

// Pass chart data to JS
$extraJS = "
const TREND_DATA   = " . $trendJSON . ";
const STATUS_DATA  = " . $statusJSON . ";
const SOURCE_DATA  = " . $sourcesJSON . ";

// Chart Configuration Defaults
const chartFont = { family: \"'Inter', sans-serif\", size: 12 };
const gridOpts = (draw = true) => ({ color: 'rgba(0,0,0,0.04)', drawBorder: false, display: draw });
const chartDefaults = {
  responsive: true,
  maintainAspectRatio: false,
  plugins: { legend: { display: false } }
};

// Trend Chart
new Chart(document.getElementById('trendChart'), {
  type: 'line',
  data: {
    labels: TREND_DATA.days,
    datasets:[{
      label: 'Leads',
      data: TREND_DATA.counts,
      borderColor: '#1a5c3a', backgroundColor: 'rgba(26,92,58,0.08)',
      tension: 0.4, fill: true, pointBackgroundColor: '#1a5c3a', pointRadius: 5
    }]
  },
  options: { ...chartDefaults, scales: { y: { beginAtZero:true, grid: gridOpts() }, x: { grid: gridOpts(false) } } }
});

// Status Pie
new Chart(document.getElementById('statusChart'), {
  type: 'doughnut',
  data: {
    labels: STATUS_DATA.map(s=>s.status),
    datasets:[{ data: STATUS_DATA.map(s=>s.cnt), borderWidth:0,
      backgroundColor:['#2196f3','#4caf50','#ff9800','#ef5350','#1b5e20','#9c27b0','#0288d1'] }]
  },
  options: { ...chartDefaults, plugins: { ...chartDefaults.plugins, legend: { display: true, position:'bottom', labels:{ font: chartFont, padding:12 } } } }
});

// Source Bar
new Chart(document.getElementById('sourceChart'), {
  type: 'bar',
  data: {
    labels: SOURCE_DATA.map(s=>s.name),
    datasets:[{ label:'Leads', data: SOURCE_DATA.map(s=>s.cnt),
      backgroundColor: 'rgba(26,92,58,0.75)', borderRadius:8, hoverBackgroundColor:'#1a5c3a' }]
  },
  options: { ...chartDefaults, scales: { y: { beginAtZero:true, grid: gridOpts() }, x: { grid: gridOpts(false) } } }
});
";

require_once __DIR__ . '/includes/footer.php';
?>