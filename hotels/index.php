<?php
/**
 * hotels/index.php (Premium UI Edition - With State & Contact Person)
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth_guard.php';
requireLogin();

$pageTitle  = 'Hotels';
$activePage = 'hotels';
$pdo        = db();

$hasMedia = false;
try { $pdo->query("SELECT images FROM hotels LIMIT 0"); $hasMedia = true; } catch (Throwable $e) {}

// Filters
$search      = trim($_GET['search']   ?? '');
$catFilter   = trim($_GET['category'] ?? '');
$stateFilter = trim($_GET['state']    ?? ''); // 🌟 NAYA: State Filter

$where  = '1=1'; $params =[];
if ($search)      { $where .= " AND (name LIKE ? OR location LIKE ?)"; $params[] = "%$search%"; $params[] = "%$search%"; }
if ($catFilter)   { $where .= " AND category=?"; $params[] = $catFilter; }
if ($stateFilter) { $where .= " AND state=?"; $params[] = $stateFilter; }

$perPage = 20; $page = max(1, (int)($_GET['page'] ?? 1)); $offset = ($page - 1) * $perPage;

$tc = $pdo->prepare("SELECT COUNT(*) FROM hotels WHERE $where"); $tc->execute($params);
$totalCount = (int)$tc->fetchColumn(); $totalPages = max(1, ceil($totalCount / $perPage));

$stmt = $pdo->prepare("SELECT * FROM hotels WHERE $where ORDER BY is_active DESC, name ASC LIMIT $perPage OFFSET $offset");
$stmt->execute($params); $hotels = $stmt->fetchAll();

// Dynamic States list for Dropdown
$states = $pdo->query("SELECT DISTINCT state FROM hotels WHERE state IS NOT NULL AND state != '' ORDER BY state ASC")->fetchAll(PDO::FETCH_COLUMN);

$totalHotels  = (int)$pdo->query("SELECT COUNT(*) FROM hotels")->fetchColumn();
$activeHotels = (int)$pdo->query("SELECT COUNT(*) FROM hotels WHERE is_active=1")->fetchColumn();
$avgRate      = (float)$pdo->query("SELECT COALESCE(AVG(rate_double),0) FROM hotels WHERE is_active=1 AND rate_double>0")->fetchColumn();
$withPhotos   = 0;
if ($hasMedia) {
    try { $withPhotos = (int)$pdo->query("SELECT COUNT(*) FROM hotels WHERE images IS NOT NULL AND images != 'null' AND images != '[]'")->fetchColumn(); } catch (Throwable $e) {}
}

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';

// HELPER FUNCTIONS FOR UI
function renderStars($cat) {
    preg_match('/(\d)/', $cat, $m);
    $num = $m ? (int)$m[1] : 0;
    if($cat === 'Luxury') $num = 5;
    if($num === 0) return '';
    return '<span style="color:#eab308; letter-spacing:2px; font-size:12px;">' . str_repeat('★', $num) . '</span>';
}

$amIcons =['WiFi'=>'fa-wifi', 'Pool'=>'fa-swimming-pool', 'Restaurant'=>'fa-utensils', 'AC'=>'fa-snowflake', 'Parking'=>'fa-parking', 'Safari Desk'=>'fa-paw'];
?>

<style>
/* Modern Table & Gallery Adjustments */
.rate-box { background:#f8fafc; border:1px solid #e2e8f0; border-radius:6px; padding:6px; font-size:11px; display:grid; grid-template-columns:1fr 1fr; gap:4px; text-align:center; }
.rate-box div { border-right:1px solid #e2e8f0; } .rate-box div:nth-child(even) { border:none; }
.rate-box strong { color:var(--primary-dark); font-size:12px; }
.amenity-badge { background:#e0f2fe; color:#0369a1; padding:2px 6px; border-radius:4px; font-size:10px; margin-right:4px; margin-bottom:4px; display:inline-block; }
.expired-contract { background:#fee2e2; color:#b91c1c; padding:2px 6px; border-radius:4px; font-size:10px; font-weight:bold; }
.valid-contract { color:#16a34a; font-size:11px; font-weight:600; }
table.crm-table td{
    border-color: #8080802e;
    border-width: 0.1px;
}

/* Improved Modal CSS */
.modal-box-crm { border-radius: 12px; box-shadow: 0 10px 25px rgba(0,0,0,0.15); border: none; }
.modal-head-crm { background: #163d29; color: white; border-radius: 12px 12px 0 0; padding: 16px 20px; }
.modal-head-crm h4 { color: white !important; margin: 0; font-weight: 600; }
.modal-close-btn { background: rgba(255,255,255,0.2) !important; color: white !important; border-radius: 50%; width: 30px; height: 30px; display: flex; align-items: center; justify-content: center; transition: 0.2s; }
.modal-close-btn:hover { background: #dc2626 !important; }
.modal-body-crm { padding: 24px; background: #fdfdfd; }
.form-section-title { font-size: 14px; font-weight: 700; color: #1a5c3a; border-bottom: 2px solid #e5e7eb; padding-bottom: 6px; margin-bottom: 16px; margin-top: 20px; display: flex; align-items: center; gap: 8px; }
.form-section-title:first-child { margin-top: 0; }
.crm-input, .crm-select { background-color: #fff; border: 1px solid #d1d5db; border-radius: 6px; padding: 10px 12px; transition: border-color 0.2s, box-shadow 0.2s; }
.crm-input:focus, .crm-select:focus { border-color: #1a5c3a; box-shadow: 0 0 0 3px rgba(26, 92, 58, 0.1); }
.modal-foot-crm { background: #f9fafb; border-top: 1px solid #e5e7eb; border-radius: 0 0 12px 12px; padding: 16px 24px; }
.file-upload-zone { background: #f8fafc; border: 2px dashed #cbd5e1; border-radius: 8px; padding: 20px; text-align: center; cursor: pointer; transition: 0.2s; }
.file-upload-zone:hover { background: #f1f5f9; border-color: #94a3b8; }
</style>

<!-- Stats -->
<div class="stat-grid" style="grid-template-columns:repeat(4,1fr);margin-bottom:24px;">
  <div class="stat-card"><div class="stat-icon" style="background:#e8f5e9;color:#2e7d32;"><i class="fas fa-hotel"></i></div><div><div class="stat-val"><?= $totalHotels ?></div><div class="stat-label">Total Hotels</div></div></div>
  <div class="stat-card"><div class="stat-icon" style="background:#e3f2fd;color:#0277bd;"><i class="fas fa-check-circle"></i></div><div><div class="stat-val"><?= $activeHotels ?></div><div class="stat-label">Active</div></div></div>
  <div class="stat-card"><div class="stat-icon" style="background:#fff8e1;color:#e65100;"><i class="fas fa-images"></i></div><div><div class="stat-val"><?= $withPhotos ?></div><div class="stat-label">With Photos</div></div></div>
  <div class="stat-card"><div class="stat-icon" style="background:#fce4ec;color:#c62828;"><i class="fas fa-rupee-sign"></i></div><div><div class="stat-val">&#8377;<?= number_format($avgRate) ?></div><div class="stat-label">Avg Double Rate</div></div></div>
</div>

<!-- Action Bar -->
<div class="action-bar">
  <form method="GET" style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
    <div class="topbar-search" style="min-width:200px;"><i class="fas fa-search"></i><input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="Search hotel, location..."></div>
    
    <select name="state" class="crm-input crm-select" style="width:150px;padding:8px 12px;">
      <option value="">All States</option>
      <?php foreach ($states as $st): ?><option <?= $stateFilter === $st ? 'selected' : '' ?>><?= htmlspecialchars($st) ?></option><?php endforeach; ?>
    </select>

    <select name="category" class="crm-input crm-select" style="width:150px;padding:8px 12px;">
      <option value="">All Categories</option>
      <?php foreach (['Budget','2 Star','3 Star','4 Star','5 Star','Luxury'] as $cat): ?><option <?= $catFilter === $cat ? 'selected' : '' ?>><?= $cat ?></option><?php endforeach; ?>
    </select>

    <button type="submit" class="btn-primary-crm btn-sm"><i class="fas fa-filter"></i> Filter</button>
    <?php if ($search || $catFilter || $stateFilter): ?><a href="index.php" class="btn-outline-crm btn-sm">&#10005; Clear</a><?php endif; ?>
  </form>
  <button class="btn-outline-crm ms-auto" onclick="exportTableCSV('hotelsTable','hotels.csv')"><i class="fas fa-download"></i> Export</button>
  <button class="btn-accent-crm" onclick="openAddHotel()"><i class="fas fa-plus"></i> Add Hotel</button>
</div>

<?php
$uploadBase = $root . 'uploads/hotels/';
$withImages =[];
if ($hasMedia) {
    foreach ($hotels as $h) {
        if (!empty($h['images']) && $h['images'] !== 'null' && $h['images'] !== '[]') $withImages[] = $h;
    }
}
?>

<?php if ($withImages): ?>
<div class="crm-card" style="margin-bottom:20px; background: transparent; border: none; box-shadow: none;">
  <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:20px;">
    <?php foreach (array_slice($withImages, 0, 4) as $h): 
      $imgs =[]; try { $imgs = json_decode($h['images'], true) ?:[]; } catch (Throwable $e) {}
      $startPrice = 0;
      if ((float)$h['rate_single'] > 0) { $startPrice = (float)$h['rate_single']; } 
      elseif ((float)$h['rate_ep'] > 0) { $startPrice = (float)$h['rate_ep']; } 
      elseif ((float)$h['rate_double'] > 0) { $startPrice = (float)$h['rate_double']; } 
      else {
          $allRates = array_filter([(float)($h['rate_single'] ?? 0), (float)($h['rate_double'] ?? 0), (float)($h['rate_triple'] ?? 0), (float)($h['rate_ep'] ?? 0), (float)($h['rate_cp'] ?? 0), (float)($h['rate_map'] ?? 0), (float)($h['rate_ap'] ?? 0)], fn($v) => $v > 0); 
          $startPrice = !empty($allRates) ? min($allRates) : 0;
      }
    ?>
    <div style="border-radius:12px;overflow:hidden;background:#fff;box-shadow:0 4px 6px rgba(0,0,0,0.05);transition:0.3s;<?= $h['is_active'] ? '' : 'opacity:.6;' ?>">
      <div style="position:relative;height:180px;overflow:hidden;background:#eee;cursor:pointer;" onclick='viewHotelMedia(<?=htmlspecialchars(json_encode($h), ENT_QUOTES)?>)'>
        <img src="<?= $uploadBase . htmlspecialchars($imgs[0]??'') ?>" style="width:100%;height:100%;object-fit:cover;transition:0.4s;" onmouseover="this.style.transform='scale(1.05)'" onmouseout="this.style.transform='scale(1)'">
        <div style="position:absolute;top:10px;left:10px;background:rgba(0,0,0,0.7);color:#fff;padding:4px 8px;border-radius:6px;font-size:12px;font-weight:bold;"><?=renderStars($h['category'])?> <?= $h['category'] ?></div>
        <?php if (count($imgs) > 1): ?><div style="position:absolute;bottom:10px;right:10px;background:rgba(0,0,0,0.6);color:#fff;font-size:11px;padding:4px 8px;border-radius:20px;"><i class="fas fa-images"></i> +<?= count($imgs) - 1 ?></div><?php endif; ?>
      </div>
      <div style="padding:15px;">
        <div style="font-weight:800;font-size:16px;color:var(--primary-dark);margin-bottom:2px;"><?= htmlspecialchars($h['name']) ?></div>
        <div style="font-size:12px;color:var(--text-muted);margin-bottom:12px;"><i class="fas fa-map-marker-alt" style="color:var(--primary);"></i> <?= htmlspecialchars($h['location'] ?? '—') ?></div>
        <div style="display:flex; justify-content:space-between; align-items:center; border-top:1px solid #f1f5f9; padding-top:10px;">
            <div style="font-size:11px; color:#64748b;">Starts from<br><strong style="font-size:16px; color:var(--primary);">&#8377;<?= number_format($startPrice) ?></strong></div>
            <button class="btn-primary-crm btn-sm" onclick='editHotel(<?=htmlspecialchars(json_encode($h), ENT_QUOTES)?>)'>View Details</button>
        </div>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
</div>
<?php endif; ?>

<!-- Main Table -->
<div class="crm-card">
  <div class="crm-card-header">
    <h3><i class="fas fa-list" style="color:var(--primary);margin-right:8px;"></i>Hotel Master List</h3>
  </div>
  <div class="crm-card-body" style="padding-top:10px;">
    <div class="crm-table-wrap">
      <table class="crm-table" id="hotelsTable">
        <thead>
          <tr><th>Hotel Details</th><th>Category</th><th>Room Rates</th><th>Meal Plans (Double)</th><th>Amenities</th><th>Contract</th><th>Status</th><th>Actions</th></tr>
        </thead>
        <tbody>
          <?php if ($hotels): foreach ($hotels as $h):
            $imgs =[]; if ($hasMedia && !empty($h['images'])) { try { $imgs = json_decode($h['images'], true) ?:[]; } catch (Throwable $e) {} }
            
            // Contract Expiry Logic
            $contractHtml = '<span class="text-muted-crm">—</span>';
            if(!empty($h['contract_end']) && $h['contract_end'] !== '0000-00-00') {
                $cDate = strtotime($h['contract_end']);
                if($cDate < time()) {
                    $contractHtml = '<span class="expired-contract"><i class="fas fa-exclamation-triangle"></i> Expired ('.date('M y', $cDate).')</span>';
                } else {
                    $contractHtml = '<span class="valid-contract"><i class="fas fa-file-signature"></i> Till '.date('d M y', $cDate).'</span>';
                }
            }

            // Amenities Badges
            $amHtml = '';
            if(!empty($h['amenities'])) {
                $ams = explode(',', $h['amenities']);
                foreach(array_slice($ams, 0, 4) as $a) {
                    $ic = $amIcons[trim($a)] ?? 'fa-check';
                    $amHtml .= '<span class="amenity-badge"><i class="fas '.$ic.'"></i> '.htmlspecialchars(trim($a)).'</span>';
                }
                if(count($ams) > 4) $amHtml .= '<span class="amenity-badge">+'.(count($ams)-4).'</span>';
            }
          ?>
          <tr<?= $h['is_active'] ? '' : ' style="opacity:.55;"' ?>>
            <td>
              <div style="font-weight:700; color:var(--primary-dark); font-size:14px;"><?= htmlspecialchars($h['name']) ?></div>
              
              <!-- 🌟 NAYA: Location aur State dikhaya gaya hai 🌟 -->
              <div style="font-size:11px;color:var(--text-muted);margin-bottom:4px;">
                  <i class="fas fa-map-marker-alt"></i> <?= htmlspecialchars($h['location'] ?? '—') ?><?= !empty($h['state']) ? ', '.htmlspecialchars($h['state']) : '' ?>
              </div>
              
              <!-- 🌟 NAYA: Contact Person Name aur Phone dono add kiye 🌟 -->
              <div style="font-size:11px;color:var(--primary-dark); font-weight:600;">
                  <i class="fas fa-user-circle"></i> <?= htmlspecialchars($h['contact_person'] ?? '—') ?> &nbsp;|&nbsp; 
                  <i class="fas fa-phone"></i> <?= htmlspecialchars($h['contact'] ?? '—') ?>
              </div>
            </td>
            <td>
                <div style="font-weight:bold; font-size:12px;"><?= $h['category'] ?></div>
                <?= renderStars($h['category']) ?>
            </td>
            <td>
                <div class="rate-box d-flex flex-column">
                    <div>SGL<br><strong><?= $h['rate_single'] > 0 ? '₹'.number_format($h['rate_single']) : '-' ?></strong></div>
                    <div>DBL<br><strong><?= $h['rate_double'] > 0 ? '₹'.number_format($h['rate_double']) : '-' ?></strong></div>
                    <div>TRP<br><strong><?= $h['rate_triple'] > 0 ? '₹'.number_format($h['rate_triple']) : '-' ?></strong></div>
                </div>
            </td>
            <td>
                <div class="rate-box " style="grid-template-columns:1fr 1fr 1fr 1fr;">
                    <div>EP<br><strong><?= $h['rate_ep'] > 0 ? '₹'.number_format($h['rate_ep']) : '-' ?></strong></div>
                    <div>CP<br><strong><?= $h['rate_cp'] > 0 ? '₹'.number_format($h['rate_cp']) : '-' ?></strong></div>
                    <div>MAP<br><strong><?= $h['rate_map'] > 0 ? '₹'.number_format($h['rate_map']) : '-' ?></strong></div>
                    <div>AP<br><strong><?= $h['rate_ap'] > 0 ? '₹'.number_format($h['rate_ap']) : '-' ?></strong></div>
                </div>
            </td>
            <td style="max-width:140px;" class="d-flex flex-column"><?= $amHtml ?: '<span class="text-muted-crm">—</span>' ?></td>
            <td><?= $contractHtml ?></td>
            <td>
              <button onclick="toggleHotel(<?= $h['id'] ?>, this)" class="badge-crm <?= $h['is_active'] ? 'badge-active' : 'badge-inactive' ?>" style="border:none;cursor:pointer;">
                <?= $h['is_active'] ? 'Active' : 'Inactive' ?>
              </button>
            </td>
            <td>
              <div class="action-cell">
                <?php if ($imgs): ?><button class="btn-icon btn-icon-view" onclick='viewHotelMedia(<?=json_encode($h, ENT_QUOTES)?>)' title="Gallery"><i class="fas fa-images"></i></button><?php endif; ?>
                <button class="btn-icon btn-icon-edit" onclick='editHotel(<?= json_encode($h, ENT_QUOTES) ?>)' title="Edit"><i class="fas fa-edit"></i></button>
                <?php if (isManager()): ?><button class="btn-icon btn-icon-del" onclick="deleteHotel(<?= $h['id'] ?>, this)" title="Delete"><i class="fas fa-trash"></i></button><?php endif; ?>
              </div>
            </td>
          </tr>
          <?php endforeach; else: ?>
          <tr><td colspan="8" style="text-align:center;padding:60px;color:var(--text-muted);"><i class="fas fa-hotel fa-3x" style="opacity:.2;display:block;margin-bottom:14px;"></i>No hotels found.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>

    <?php if ($totalPages > 1): ?>
    <div class="crm-pagination" style="margin-top:16px;">
      <?php if ($page > 1): ?><a href="?page=<?= $page-1 ?>&search=<?= urlencode($search) ?>&category=<?= urlencode($catFilter) ?>&state=<?= urlencode($stateFilter) ?>" class="page-btn"><i class="fas fa-chevron-left"></i></a><?php endif; ?>
      <?php for ($i = 1; $i <= $totalPages; $i++): ?>
        <?php if ($i === 1 || $i === $totalPages || abs($i - $page) <= 1): ?>
          <a href="?page=<?= $i ?>&search=<?= urlencode($search) ?>&category=<?= urlencode($catFilter) ?>&state=<?= urlencode($stateFilter) ?>" class="page-btn <?= $i === $page ? 'active' : '' ?>"><?= $i ?></a>
        <?php elseif (abs($i - $page) === 2): ?>
          <span style="padding:0 4px;align-self:center;color:var(--text-muted);">…</span>
        <?php endif; ?>
      <?php endfor; ?>
      <?php if ($page < $totalPages): ?><a href="?page=<?= $page+1 ?>&search=<?= urlencode($search) ?>&category=<?= urlencode($catFilter) ?>&state=<?= urlencode($stateFilter) ?>" class="page-btn"><i class="fas fa-chevron-right"></i></a><?php endif; ?>
    </div>
    <?php endif; ?>
  </div>
</div>

<!-- ADD / EDIT MODAL -->
<div id="hotelModal" class="modal-backdrop-crm" style="display:none; z-index:9999;">
  <div class="modal-box-crm" style="width:850px;max-width:96vw;">
    <div class="modal-head-crm">
      <h4 id="hotelModalTitle">Add Hotel</h4>
      <button class="modal-close-btn" onclick="closeModal('hotelModal')"><i class="fas fa-times"></i></button>
    </div>
    <div class="modal-body-crm" style="max-height:75vh; overflow-y:auto;">
      <div class="form-grid-2">
        <div class="col-span-2">
            <div class="form-section-title"><i class="fas fa-info-circle"></i> Basic Information</div>
        </div>
        <input type="hidden" id="hId">
        <div class="col-span-2"><label class="crm-label">Hotel / Resort Name *</label><input type="text" id="hName" class="crm-input" placeholder="e.g. Corbett Riverside Resort"></div>
        
        <div><label class="crm-label">Location / City</label><input type="text" id="hLoc" class="crm-input" placeholder="e.g. Ranthambore"></div>
        
        <!-- 🌟 NAYA: State Input Field 🌟 -->
        <div><label class="crm-label">State / Province</label><input type="text" id="hState" class="crm-input" placeholder="e.g. Rajasthan, Madhya Pradesh"></div>
        
        <div><label class="crm-label">Category</label>
          <select id="hCat" class="crm-input crm-select">
            <?php foreach (['Budget','2 Star','3 Star','4 Star','5 Star','Luxury'] as $c): ?><option><?= $c ?></option><?php endforeach; ?>
          </select>
        </div>
        <div><label class="crm-label">Contract Valid Till</label><input type="date" id="hContract" class="crm-input"></div>
        
        <!-- 🌟 NAYA: Contact Person Name Input 🌟 -->
        <div><label class="crm-label">Contact Person Name</label><input type="text" id="hContactPerson" class="crm-input" placeholder="e.g. Mr. Sharma (Manager)"></div>
        <div><label class="crm-label">Contact Phone No.</label><input type="text" id="hContact" class="crm-input" placeholder="+91 XXXXX XXXXX"></div>
        <div class="col-span-2"><label class="crm-label">Email Address</label><input type="email" id="hEmail" class="crm-input" placeholder="hotel@example.com"></div>

        <div class="col-span-2">
            <div class="form-section-title"><i class="fas fa-bed"></i> Room Rates (₹)</div>
        </div>
        <div><label class="crm-label">Single Rate</label><input type="number" id="hSingle" class="crm-input" placeholder="0"></div>
        <div><label class="crm-label">Double Rate *</label><input type="number" id="hDouble" class="crm-input" placeholder="0"></div>
        <div><label class="crm-label">Triple Rate</label><input type="number" id="hTriple" class="crm-input" placeholder="0"></div>

        <div class="col-span-2">
            <div class="form-section-title"><i class="fas fa-utensils"></i> Meal Plan Rates (Double Occupancy)</div>
        </div>
        <div><label class="crm-label">EP Rate (Room Only)</label><input type="number" id="hEp" class="crm-input" placeholder="0"></div>
        <div><label class="crm-label">CP Rate (Room + Breakfast)</label><input type="number" id="hCp" class="crm-input" placeholder="0"></div>
        <div><label class="crm-label">MAP Rate (Breakfast + Dinner)</label><input type="number" id="hMap" class="crm-input" placeholder="0"></div>
        <div><label class="crm-label">AP Rate (All Meals)</label><input type="number" id="hAp" class="crm-input" placeholder="0"></div>

        <div class="col-span-2">
            <div class="form-section-title"><i class="fas fa-swimming-pool"></i> Amenities</div>
            <div style="display:flex; gap:15px; flex-wrap:wrap; font-size:13px; background:#f9fafb; padding:12px; border-radius:6px; border:1px solid #e5e7eb;">
                <?php foreach(['WiFi', 'Pool', 'Restaurant', 'AC', 'Parking', 'Safari Desk'] as $am): ?>
                <label style="display:flex; align-items:center; gap:6px; cursor:pointer;">
                    <input type="checkbox" class="am-cb" value="<?=$am?>" style="width:16px;height:16px; accent-color:var(--primary);"> <?=$am?>
                </label>
                <?php endforeach; ?>
            </div>
        </div>

        <div style="display:flex;align-items:center;gap:10px;padding-top:22px;">
          <input type="checkbox" id="hActive" checked style="width:18px;height:18px;accent-color:var(--primary);">
          <label for="hActive" style="font-size:14px;font-weight:600;cursor:pointer;color:var(--primary-dark);">Active / Available for booking</label>
        </div>
        
        <div class="col-span-2">
          <label class="crm-label">Internal Notes (Policies, Warnings, B2B Contacts)</label>
          <textarea id="hNotes" class="crm-input" placeholder="Extra bed policies, child policies, Manager contact details..." style="min-height: 80px;"></textarea>
        </div>

        <?php if ($hasMedia): ?>
        <div class="col-span-2">
            <div class="form-section-title"><i class="fas fa-images"></i> Media & Brochure</div>
        </div>
        <div class="col-span-2">
          <label class="crm-label">Hotel Photos (JPG/PNG, multiple allowed)</label>
          <div id="imgZone" class="file-upload-zone" onclick="document.getElementById('hImages').click()">
            <i class="fas fa-images" style="font-size:28px;color:var(--text-muted);display:block;margin-bottom:8px;"></i>
            <p style="margin:0; font-weight:500;">Click to select photos or drag & drop here</p>
          </div>
          <input type="file" id="hImages" accept="image/*" multiple style="display:none" onchange="previewNewImages(this)">
          <div id="newImagePreviews" class="file-preview-grid" style="margin-top:10px;"></div>
          <div id="existingImagePreviews" style="margin-top:8px;"></div>
        </div>
        <div class="col-span-2">
          <label class="crm-label">PDF Brochure / Rate Card</label>
          <div class="file-upload-zone" onclick="document.getElementById('hPdf').click()" style="padding:14px;">
            <i class="fas fa-file-pdf" style="color:#e53935;font-size:24px;display:block;margin-bottom:6px;"></i>
            <p style="margin:0; font-weight:500; font-size:13px;">Click to select PDF file</p>
          </div>
          <input type="file" id="hPdf" accept=".pdf" style="display:none" onchange="previewPdfFile(this)">
          <div id="pdfPreviewArea" style="margin-top:6px;"></div>
          <div id="existingPdfArea" style="margin-top:4px;"></div>
        </div>
        <?php endif; ?>
      </div>
    </div>
    <div class="modal-foot-crm">
      <button class="btn-outline-crm" onclick="closeModal('hotelModal')">Cancel</button>
      <button class="btn-accent-crm" id="hotelSaveBtn" onclick="saveHotel()"><i class="fas fa-save"></i> Save Hotel</button>
    </div>
  </div>
</div>

<!-- MODERN GALLERY MODAL -->
<div id="galleryModal" class="modal-backdrop-crm" style="display:none; z-index:99999;">
  <div class="modal-box-crm" style="width:800px;max-width:96vw; background:#111; color:#fff; border:none;">
    <div class="modal-head-crm" style="border-bottom:1px solid #333; background:#163d29;">
      <h4 id="galleryTitle" style="color:#fff; margin:0;">Hotel Media</h4>
      <button class="modal-close-btn" style="color:#fff;background:transparent;" onclick="closeModal('galleryModal')"><i class="fas fa-times"></i></button>
    </div>
    <div class="modal-body-crm" id="galleryBody" style="padding:20px;"></div>
  </div>
</div>

<script>
var HAS_MEDIA  = <?= $hasMedia ? 'true' : 'false' ?>;
var UPLOAD_URL = '<?= $uploadBase ?>';

function openAddHotel() {
  document.getElementById('hotelModalTitle').textContent = 'Add New Hotel';
  document.getElementById('hId').value = '';
  
  // 🌟 NAYA: HState aur HContactPerson add kiye array mein 🌟
  var ids =['hName','hLoc','hState','hContactPerson','hContact','hEmail','hSingle','hDouble','hTriple','hEp','hCp','hMap','hAp','hNotes','hContract'];
  for (var i = 0; i < ids.length; i++) {
      let el = document.getElementById(ids[i]);
      if(el) el.value = '';
  }
  document.getElementById('hCat').value = '3 Star';
  document.getElementById('hActive').checked = true;
  document.querySelectorAll('.am-cb').forEach(cb => cb.checked = false);
  
  if (HAS_MEDIA) {
    document.getElementById('newImagePreviews').innerHTML = '';
    document.getElementById('existingImagePreviews').innerHTML = '';
    document.getElementById('pdfPreviewArea').innerHTML = '';
    document.getElementById('existingPdfArea').innerHTML = '';
    document.getElementById('hImages').value = '';
    document.getElementById('hPdf').value = '';
  }
  openModal('hotelModal');
}

function editHotel(h) {
  document.getElementById('hotelModalTitle').textContent = 'Edit Hotel';
  document.getElementById('hId').value      = h.id;
  document.getElementById('hName').value    = h.name || '';
  document.getElementById('hLoc').value     = h.location || '';
  
  // 🌟 NAYA: Edit modal mein State aur Person Name load karega 🌟
  document.getElementById('hState').value   = h.state || '';
  document.getElementById('hContactPerson').value = h.contact_person || '';

  document.getElementById('hCat').value     = h.category || '3 Star';
  document.getElementById('hContact').value = h.contact || '';
  document.getElementById('hEmail').value   = h.email || '';
  
  document.getElementById('hSingle').value  = h.rate_single || '';
  document.getElementById('hDouble').value  = h.rate_double || '';
  document.getElementById('hTriple').value  = h.rate_triple || '';

  document.getElementById('hEp').value      = h.rate_ep || '';
  document.getElementById('hCp').value      = h.rate_cp || '';
  document.getElementById('hMap').value     = h.rate_map || '';
  document.getElementById('hAp').value      = h.rate_ap || '';
  
  document.getElementById('hContract').value = (h.contract_end && h.contract_end !== '0000-00-00') ? h.contract_end : '';
  document.getElementById('hNotes').value   = h.notes || '';
  document.getElementById('hActive').checked = (h.is_active == 1);

  var ams = (h.amenities || '').split(',');
  document.querySelectorAll('.am-cb').forEach(cb => cb.checked = ams.includes(cb.value));

  if (HAS_MEDIA) {
    document.getElementById('newImagePreviews').innerHTML = '';
    document.getElementById('hImages').value = '';
    document.getElementById('hPdf').value    = '';
    document.getElementById('pdfPreviewArea').innerHTML = '';

    var imgs =[];
    try { imgs = JSON.parse(h.images || '[]') ||[]; } catch(e) {}
    var existEl = document.getElementById('existingImagePreviews');
    if (imgs.length) {
      var html = '<div class="crm-label" style="margin-bottom:6px;">Current Photos (' + imgs.length + ')</div><div class="file-preview-grid">';
      for (var i = 0; i < imgs.length; i++) {
        var f = imgs[i];
        html += '<div class="file-preview-item">'
          + '<img src="' + UPLOAD_URL + f + '" onerror="this.style.display=\'none\'">'
          + '<button class="remove-file" type="button" onclick="removeExistingImage(' + h.id + ',\'' + f + '\',this)">&#215;</button>'
          + '</div>';
      }
      html += '</div>';
      existEl.innerHTML = html;
    } else {
      existEl.innerHTML = '';
    }

    var pdfEl = document.getElementById('existingPdfArea');
    pdfEl.innerHTML = h.pdf_brochure
      ? '<div style="font-size:12px;color:#e53935;margin-top:4px;"><i class="fas fa-file-pdf"></i> Current: <a href="' + UPLOAD_URL + h.pdf_brochure + '" target="_blank" style="color:#e53935;">' + h.pdf_brochure + '</a></div>'
      : '';
  }
  openModal('hotelModal');
}

function previewNewImages(input) {
  var grid = document.getElementById('newImagePreviews');
  grid.innerHTML = '';
  var files = Array.from(input.files);
  files.forEach(function(file) {
    if (!file.type.match(/^image\//)) return;
    var reader = new FileReader();
    reader.onload = function(e) {
      var div = document.createElement('div');
      div.className = 'file-preview-item';
      div.innerHTML = '<img src="' + e.target.result + '">';
      grid.appendChild(div);
    };
    reader.readAsDataURL(file);
  });
}

function previewPdfFile(input) {
  var el = document.getElementById('pdfPreviewArea');
  el.innerHTML = input.files[0] ? '<div style="font-size:12px;color:#e53935;margin-top:4px;"><i class="fas fa-file-pdf"></i> Selected: ' + input.files[0].name + '</div>' : '';
}

async function saveHotel() {
  var name = document.getElementById('hName').value.trim();
  if (!name) { showToast('Hotel name is required', 'danger'); return; }

  var btn = document.getElementById('hotelSaveBtn');
  btn.disabled = true; btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Saving...';

  var fd = new FormData();
  var hid = document.getElementById('hId').value;
  fd.append('action', hid ? 'edit_hotel' : 'add_hotel');
  if(hid) fd.append('hotel_id', hid);

  fd.append('name', name);
  fd.append('location', document.getElementById('hLoc').value);
  
  // 🌟 NAYA: JS se backend data bhejna 🌟
  fd.append('state', document.getElementById('hState').value);
  fd.append('contact_person', document.getElementById('hContactPerson').value);
  
  fd.append('category', document.getElementById('hCat').value);
  fd.append('contact', document.getElementById('hContact').value);
  fd.append('email', document.getElementById('hEmail').value);
  
  // Clean commas from rates before saving
  fd.append('rate_single', (document.getElementById('hSingle').value || '0').replace(/,/g, ''));
  fd.append('rate_double', (document.getElementById('hDouble').value || '0').replace(/,/g, ''));
  fd.append('rate_triple', (document.getElementById('hTriple').value || '0').replace(/,/g, ''));
  fd.append('rate_ep', (document.getElementById('hEp').value || '0').replace(/,/g, ''));
  fd.append('rate_cp', (document.getElementById('hCp').value || '0').replace(/,/g, ''));
  fd.append('rate_map', (document.getElementById('hMap').value || '0').replace(/,/g, ''));
  fd.append('rate_ap', (document.getElementById('hAp').value || '0').replace(/,/g, ''));
  
  fd.append('contract_end', document.getElementById('hContract').value);
  fd.append('notes', document.getElementById('hNotes').value);
  if (document.getElementById('hActive').checked) fd.append('is_active', '1');

  document.querySelectorAll('.am-cb:checked').forEach(cb => {
      fd.append('amenities[]', cb.value);
  });

  if (HAS_MEDIA) {
    var imgFiles = document.getElementById('hImages').files;
    for (var i = 0; i < imgFiles.length; i++) fd.append('images[]', imgFiles[i]);
    var pdfFiles = document.getElementById('hPdf').files;
    if (pdfFiles.length) fd.append('pdf_brochure', pdfFiles[0]);
  }

  var res = await crmFetch('action.php', { body: fd });
  btn.disabled = false; btn.innerHTML = '<i class="fas fa-save"></i> Save Hotel';

  if (res.success) {
    showToast(res.message, 'success');
    setTimeout(function() { location.reload(); }, 800);
  } else {
    showToast(res.message || 'Error saving hotel', 'danger');
  }
}

async function toggleHotel(id, btn) {
  var fd = new FormData(); fd.append('action', 'toggle_hotel'); fd.append('hotel_id', id);
  var res = await crmFetch('action.php', { body: fd });
  if (res.success) {
    var active = (res.is_active === 1);
    btn.className = 'badge-crm ' + (active ? 'badge-active' : 'badge-inactive');
    btn.textContent = active ? 'Active' : 'Inactive';
    btn.closest('tr').style.opacity = active ? '1' : '0.55';
    showToast('Status updated', 'success');
  }
}

async function deleteHotel(id, el) {
  if (!crmConfirm('Delete this hotel?')) return;
  var fd = new FormData(); fd.append('action', 'delete_hotel'); fd.append('hotel_id', id);
  var res = await crmFetch('action.php', { body: fd });
  if (res.success) { showToast('Hotel deleted', 'danger'); el.closest('tr').remove(); }
}

async function removeExistingImage(hotelId, filename, btn) {
  if (!crmConfirm('Remove this image?')) return;
  var fd = new FormData(); fd.append('action', 'delete_image'); fd.append('hotel_id', hotelId); fd.append('filename', filename);
  var res = await crmFetch('action.php', { body: fd });
  if (res.success) { btn.closest('.file-preview-item').remove(); }
}

function viewHotelMedia(h) {
  var imgs =[];
  try { imgs = JSON.parse(h.images || '[]') ||[]; } catch(e) {}
  document.getElementById('galleryTitle').textContent = h.name + ' - Media';
  
  var html = '';
  if (imgs.length) {
    // Large Viewer
    html += '<div style="margin-bottom:15px; border-radius:8px; overflow:hidden; background:#000;">' +
            '<img id="galleryMainImg" src="' + UPLOAD_URL + imgs[0] + '" style="width:100%; height:350px; object-fit:contain; display:block;">' +
            '</div>';
    
    // Thumbnail Scroller
    html += '<div style="display:flex; gap:10px; overflow-x:auto; padding-bottom:10px;">';
    for (var i = 0; i < imgs.length; i++) {
        html += '<img src="' + UPLOAD_URL + imgs[i] + '" onclick="document.getElementById(\'galleryMainImg\').src=this.src"' +
                ' style="width:70px; height:70px; object-fit:cover; border-radius:6px; cursor:pointer; border:2px solid transparent; transition:0.2s;"' +
                ' onmouseover="this.style.borderColor=\'var(--accent)\'" onmouseout="this.style.borderColor=\'transparent\'">';
    }
    html += '</div>';
  } else {
    html += '<div style="text-align:center; padding:40px; color:#666;">No photos uploaded.</div>';
  }
  
  if (h.pdf_brochure) {
    html += '<div style="margin-top:20px; text-align:center;">' +
            '<a href="' + UPLOAD_URL + h.pdf_brochure + '" target="_blank" class="btn-accent-crm" style="text-decoration:none;">' +
            '<i class="fas fa-file-pdf"></i> Download PDF Brochure</a></div>';
  }
  
  document.getElementById('galleryBody').innerHTML = html;
  openModal('galleryModal');
}
</script>
<?php
require_once __DIR__ . '/../includes/footer.php';
?>