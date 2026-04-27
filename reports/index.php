<?php
/**
 * reports/index.php — Reports & Analytics Page (Enterprise Edition)
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth_guard.php';
requireLogin();
if (!isManager()) { header('Location: ../dashboard.php'); exit; }

$pageTitle  = 'Reports';
$activePage = 'reports';
$pdo        = db();

// ── Date Range Filter Logic ───────────────────────────────────────
$dateFrom = trim($_GET['date_from'] ?? '');
$dateTo   = trim($_GET['date_to'] ?? '');

$leadDateFilter = "";
$bookDateFilter = "";
$params =[];

if ($dateFrom && $dateTo) {
    $leadDateFilter = " AND DATE(l.created_at) BETWEEN ? AND ? ";
    $bookDateFilter = " AND DATE(created_at) BETWEEN ? AND ? ";
    $params =[$dateFrom, $dateTo];
} elseif ($dateFrom) {
    $leadDateFilter = " AND DATE(l.created_at) >= ? ";
    $bookDateFilter = " AND DATE(created_at) >= ? ";
    $params = [$dateFrom];
} elseif ($dateTo) {
    $leadDateFilter = " AND DATE(l.created_at) <= ? ";
    $bookDateFilter = " AND DATE(created_at) <= ? ";
    $params = [$dateTo];
}

// ── Master Stats ──────────────────────────────────────────────────
// 1. Total Leads
$qLead = $pdo->prepare("SELECT COUNT(*) FROM leads l WHERE is_deleted=0 $leadDateFilter");
$qLead->execute($params);
$totalLeads = $qLead->fetchColumn();

// 2. Converted Leads
$qConv = $pdo->prepare("SELECT COUNT(*) FROM leads l WHERE status='Converted' AND is_deleted=0 $leadDateFilter");
$qConv->execute($params);
$converted = $qConv->fetchColumn();
$convRate  = $totalLeads > 0 ? round($converted / $totalLeads * 100) : 0;

// 3. Financials (Revenue & Pending Balance)
$qFin = $pdo->prepare("SELECT COALESCE(SUM(paid_amount),0) as revenue, COALESCE(SUM(total_amount + (total_amount*gst/100)),0) as total_billed FROM bookings WHERE 1=1 $bookDateFilter");
$qFin->execute($params);
$fin = $qFin->fetch();
$revenue = $fin['revenue'];
$totalBilled = $fin['total_billed'];
$pendingBalance = $totalBilled - $revenue;

// 4. Average Booking Value
$qAvg = $pdo->prepare("SELECT COALESCE(AVG(total_amount + (total_amount*gst/100)),0) FROM bookings WHERE status='Confirmed' $bookDateFilter");
$qAvg->execute($params);
$avgBooking = $qAvg->fetchColumn();

// ── Charts Data ───────────────────────────────────────────────────

// 1. Lead Funnel (Status Breakdown)
$qFunnel = $pdo->prepare("SELECT status, COUNT(*) as cnt FROM leads l WHERE is_deleted=0 $leadDateFilter GROUP BY status ORDER BY FIELD(status, 'Generated', 'Contacted', 'Interested', 'Query', 'Converted', 'Not Interested', 'Duplicate')");
$qFunnel->execute($params);
$funnelData = $qFunnel->fetchAll();

// 2. Monthly Revenue (Trend) - Usually kept fixed to show historical trend regardless of filter, but applied filter if exists
$qTrend = $pdo->prepare("
    SELECT DATE_FORMAT(created_at,'%b %Y') as month, SUM(paid_amount) as total
    FROM bookings
    WHERE 1=1 $bookDateFilter
    GROUP BY MONTH(created_at), YEAR(created_at)
    ORDER BY created_at ASC LIMIT 6
");
$qTrend->execute($params);
$monthlyRevenue = $qTrend->fetchAll();

// 3. Source-wise leads
$qSrc = $pdo->prepare("
    SELECT ls.name, COUNT(l.id) as total,
           SUM(l.status='Converted') as converted
    FROM leads l JOIN lead_sources ls ON l.source_id=ls.id
    WHERE l.is_deleted=0 $leadDateFilter
    GROUP BY ls.name ORDER BY total DESC
");
$qSrc->execute($params);
$sourcewise = $qSrc->fetchAll();

// 4. Employee performance (With Overdue Follow-ups)
$qEmp = $pdo->prepare("
    SELECT u.name,
           COUNT(l.id) as assigned,
           SUM(l.status='Contacted') as contacted,
           SUM(l.status='Converted') as converted,
           SUM(l.follow_up_date < CURDATE() AND l.status NOT IN ('Converted','Not Interested','Duplicate')) as overdue
    FROM users u
    LEFT JOIN leads l ON l.assigned_to=u.id AND l.is_deleted=0 $leadDateFilter
    WHERE u.status='active' AND u.role_id >= 2
    GROUP BY u.id ORDER BY assigned DESC
");
$qEmp->execute($params);
$employees = $qEmp->fetchAll();

// 5. Top Selling Packages
$qPkg = $pdo->prepare("
    SELECT package, COUNT(*) as bookings, SUM(total_amount + (total_amount*gst/100)) as revenue 
    FROM bookings 
    WHERE package != '' AND package IS NOT NULL $bookDateFilter 
    GROUP BY package 
    ORDER BY revenue DESC LIMIT 5
");
$qPkg->execute($params);
$topPackages = $qPkg->fetchAll();

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<!-- ── Action Bar with Date Filter ────────────────────────────────── -->
<div class="action-bar" style="background:#fdfdfd; border:1px solid #e5e7eb; border-radius:8px; padding:15px 20px; margin-bottom:20px; box-shadow:0 2px 5px rgba(0,0,0,0.02);">
  <form method="GET" style="display:flex;gap:15px;flex-wrap:wrap;align-items:center;width:100%;">
    <div style="font-weight:700;color:var(--primary-dark);"><i class="fas fa-filter"></i> Date Filter:</div>
    <div style="display:flex;align-items:center;gap:8px;">
        <span style="font-size:13px;color:var(--text-muted);">From</span>
        <input type="date" name="date_from" value="<?= htmlspecialchars($dateFrom) ?>" class="crm-input" style="padding:6px 10px;">
    </div>
    <div style="display:flex;align-items:center;gap:8px;">
        <span style="font-size:13px;color:var(--text-muted);">To</span>
        <input type="date" name="date_to" value="<?= htmlspecialchars($dateTo) ?>" class="crm-input" style="padding:6px 10px;">
    </div>
    <button type="submit" class="btn-primary-crm"><i class="fas fa-sync-alt"></i> Apply Filter</button>
    <?php if($dateFrom || $dateTo): ?>
        <a href="index.php" class="btn-outline-crm" style="color:#c62828;border-color:#c62828;"><i class="fas fa-times"></i> Clear</a>
    <?php endif; ?>
  </form>
</div>

<!-- ── Stat Row ──────────────────────────────────────────────────── -->
<div class="stat-grid" style="grid-template-columns:repeat(5,1fr);margin-bottom:24px;">
  <div class="stat-card">
    <div class="stat-icon" style="background:#e3f2fd;color:#0277bd;"><i class="fas fa-rupee-sign"></i></div>
    <div><div class="stat-val">₹<?= number_format($revenue,0) ?></div><div class="stat-label">Total Revenue (Collected)</div></div>
  </div>
  <div class="stat-card">
    <div class="stat-icon" style="background:#fee2e2;color:#b91c1c;"><i class="fas fa-wallet"></i></div>
    <div><div class="stat-val" style="color:#b91c1c;">₹<?= number_format(max(0, $pendingBalance),0) ?></div><div class="stat-label">Pending Balance</div></div>
  </div>
  <div class="stat-card">
    <div class="stat-icon" style="background:#e8f5e9;color:#2e7d32;"><i class="fas fa-user-check"></i></div>
    <div><div class="stat-val"><?= $convRate ?>%</div><div class="stat-label">Conversion Rate</div></div>
  </div>
  <div class="stat-card">
    <div class="stat-icon" style="background:#fff8e1;color:#f57f17;"><i class="fas fa-receipt"></i></div>
    <div><div class="stat-val">₹<?= number_format($avgBooking,0) ?></div><div class="stat-label">Avg Booking Value</div></div>
  </div>
  <div class="stat-card">
    <div class="stat-icon" style="background:#fce4ec;color:#c62828;"><i class="fas fa-users"></i></div>
    <div><div class="stat-val"><?= number_format($totalLeads) ?></div><div class="stat-label">Total Leads</div></div>
  </div>
</div>

<!-- ── Charts Row ────────────────────────────────────────────────── -->
<div class="chart-grid-2" style="grid-template-columns: 1fr 1fr;">
  
  <div class="crm-card">
    <div class="crm-card-header">
      <h3><i class="fas fa-filter text-primary-crm me-2"></i>Lead Status Funnel</h3>
    </div>
    <div class="crm-card-body"><canvas id="funnelChart" class="crm-chart"></canvas></div>
  </div>

  <div class="crm-card">
    <div class="crm-card-header"><h3><i class="fas fa-globe text-accent me-2"></i>Source Performance</h3></div>
    <div class="crm-card-body"><canvas id="sourceChart" class="crm-chart"></canvas></div>
  </div>

</div>

<div class="crm-card">
  <div class="crm-card-header">
    <h3><i class="fas fa-chart-line text-primary-crm me-2"></i>Revenue Trend</h3>
  </div>
  <div class="crm-card-body"><canvas id="revenueChart" style="max-height:220px;"></canvas></div>
</div>

<!-- ── Data Tables Row ───────────────────────────────────────────── -->
<div class="chart-grid-2" style="grid-template-columns: 1fr 1fr; margin-top:24px;">

  <!-- Employee Performance Table -->
  <div class="crm-card">
    <div class="crm-card-header">
      <h3><i class="fas fa-trophy text-accent me-2"></i>Employee Performance</h3>
      <button class="btn-outline-crm btn-sm" onclick="exportTableCSV('empTable','employee-report.csv')">
        <i class="fas fa-download"></i> Export
      </button>
    </div>
    <div class="crm-card-body" style="padding-top:10px;">
      <div class="crm-table-wrap">
        <table class="crm-table" id="empTable">
          <thead>
            <tr><th>Employee</th><th>Assigned</th><th>Converted</th><th>Conv %</th><th>Overdue ⚠️</th></tr>
          </thead>
          <tbody>
            <?php foreach ($employees as $i => $e):
              $rate = $e['assigned'] > 0 ? round($e['converted']/$e['assigned']*100) : 0;
            ?>
            <tr>
              <td>
                <div class="user-cell">
                  <div class="avatar-sm" style="font-size:11px;background:<?=['#1a5c3a','#e8a838','#0277bd','#c62828','#7b1fa2'][$i%5] ?>;">
                    <?= strtoupper(implode('', array_map(fn($n)=>$n[0], array_slice(explode(' ',$e['name']),0,2)))) ?>
                  </div>
                  <?= htmlspecialchars($e['name']) ?>
                </div>
              </td>
              <td style="font-weight:bold;"><?= $e['assigned'] ?></td>
              <td style="color:var(--success); font-weight:bold;"><?= $e['converted'] ?></td>
              <td><span class="badge-crm <?= $rate>=60?'badge-converted':($rate>=30?'badge-interested':'badge-contacted') ?>"><?= $rate ?>%</span></td>
              <td>
                  <?php if($e['overdue'] > 0): ?>
                      <span style="background:#fee2e2; color:#b91c1c; padding:3px 8px; border-radius:12px; font-size:11px; font-weight:bold;"><i class="fas fa-exclamation-circle"></i> <?= $e['overdue'] ?> Missed</span>
                  <?php else: ?>
                      <span style="color:#16a34a; font-size:11px; font-weight:bold;"><i class="fas fa-check"></i> Clear</span>
                  <?php endif; ?>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <!-- Top Packages Table -->
  <div class="crm-card">
    <div class="crm-card-header">
      <h3><i class="fas fa-star text-primary-crm me-2"></i>Top Selling Packages</h3>
      <button class="btn-outline-crm btn-sm" onclick="exportTableCSV('pkgTable','packages-report.csv')">
        <i class="fas fa-download"></i> Export
      </button>
    </div>
    <div class="crm-card-body" style="padding-top:10px;">
      <div class="crm-table-wrap">
        <table class="crm-table" id="pkgTable">
          <thead><tr><th>#</th><th>Package Name</th><th>Total Bookings</th><th>Revenue Generated</th></tr></thead>
          <tbody>
            <?php foreach ($topPackages as $i => $p): ?>
            <tr>
              <td><?= $i+1 ?></td>
              <td style="font-weight:600; color:var(--primary-dark);"><?= htmlspecialchars($p['package']) ?></td>
              <td><span class="badge-crm badge-active"><?= $p['bookings'] ?></span></td>
              <td style="font-weight:700; color:var(--success);">₹<?= number_format($p['revenue']) ?></td>
            </tr>
            <?php endforeach; ?>
            <?php if(empty($topPackages)): ?>
            <tr><td colspan="4" style="text-align:center; padding:20px; color:#999;">No package bookings yet.</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

</div>

<!-- ── Source Details Table ───────────────────────────────────────── -->
<div class="crm-card" style="margin-top:24px;">
  <div class="crm-card-header">
    <h3><i class="fas fa-globe text-primary-crm me-2"></i>Source-wise Detailed Report</h3>
    <button class="btn-outline-crm btn-sm" onclick="exportTableCSV('srcTable','source-report.csv')">
      <i class="fas fa-download"></i> Export
    </button>
  </div>
  <div class="crm-card-body" style="padding-top:10px;">
    <div class="crm-table-wrap">
      <table class="crm-table" id="srcTable">
        <thead><tr><th>#</th><th>Source Channel</th><th>Total Leads</th><th>Converted</th><th>Conversion %</th></tr></thead>
        <tbody>
          <?php foreach ($sourcewise as $i => $s):
            $r = $s['total'] > 0 ? round($s['converted']/$s['total']*100) : 0;
          ?>
          <tr>
            <td><?= $i+1 ?></td>
            <td style="font-weight:600;"><?= htmlspecialchars($s['name']) ?></td>
            <td><?= $s['total'] ?></td>
            <td style="color:var(--success); font-weight:bold;"><?= $s['converted'] ?></td>
            <td><span class="badge-crm <?= $r>=50?'badge-converted':($r>=20?'badge-interested':'badge-contacted') ?>"><?= $r ?>%</span></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php
$revJSON    = json_encode($monthlyRevenue);
$srcJSON    = json_encode($sourcewise);
$funnelJSON = json_encode($funnelData);

$extraJS = "
const REV  = $revJSON;
const SRC  = $srcJSON;
const FUN  = $funnelJSON;

// 🌟 MISSING CHART CONFIGURATIONS ADDED HERE 🌟
const chartFont = { family: \"'Inter', sans-serif\", size: 12 };
const gridOpts = (draw = true) => ({ color: 'rgba(0,0,0,0.04)', drawBorder: false, display: draw });
const chartDefaults = {
  responsive: true,
  maintainAspectRatio: false,
  plugins: { legend: { display: false } }
};

// 1. Revenue Trend Chart
new Chart(document.getElementById('revenueChart'), {
  type: 'line',
  data: { labels: REV.map(r=>r.month), datasets:[{
    label:'Revenue (₹)', data: REV.map(r=>r.total),
    borderColor:'#1a5c3a', backgroundColor:'rgba(26,92,58,0.07)',
    tension:0.4, fill:true, pointRadius:4, pointBackgroundColor:'#1a5c3a'
  }]},
  options: { ...chartDefaults, scales:{ y:{beginAtZero:true, ticks:{callback:v=>'₹'+v.toLocaleString('en-IN')}, grid:gridOpts()}, x:{grid:gridOpts(false)} } }
});

// 2. Source Pie Chart
new Chart(document.getElementById('sourceChart'), {
  type: 'doughnut',
  data: { labels: SRC.map(s=>s.name), datasets:[{
    data: SRC.map(s=>s.total), borderWidth:0,
    backgroundColor:['#1a5c3a','#e8a838','#0277bd','#e53935','#7b1fa2','#43a047','#ff9800','#0097a7']
  }]},
  options: {...chartDefaults, plugins:{...chartDefaults.plugins, legend:{display:true, position:'bottom',labels:{font:{size:11}}}}}
});

// 3. Status Funnel Bar Chart
new Chart(document.getElementById('funnelChart'), {
  type: 'bar',
  data: { labels: FUN.map(f=>f.status), datasets:[{
    label:'Leads', data: FUN.map(f=>f.cnt),
    backgroundColor:['#64748b','#3b82f6','#eab308','#8b5cf6','#22c55e','#ef4444','#9ca3af'], borderRadius:4
  }]},
  options: { ...chartDefaults, indexAxis: 'y', scales:{ x:{beginAtZero:true, grid:gridOpts(false)}, y:{grid:gridOpts(false)} }, plugins: { legend: { display: false } } }
});

// Export Helper Function
function exportTableCSV(tableId, filename) {
  let table = document.getElementById(tableId);
  let rows =[];
  for(let i=0; i<table.rows.length; i++) {
      let row =[], cols = table.rows[i].querySelectorAll('td, th');
      for(let j=0; j<cols.length; j++) row.push('\"' + cols[j].innerText.replace(/\"/g, '\"\"').trim() + '\"');
      rows.push(row.join(','));
  }
  let link = document.createElement('a');
  link.href = URL.createObjectURL(new Blob([rows.join('\\n')], {type:'text/csv'}));
  link.download = filename; link.click();
}
";

require_once __DIR__ . '/../includes/footer.php';
?>