<?php
/**
 * bookings/index.php — Bookings Management
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth_guard.php';
requireLogin();

$pageTitle  = 'Bookings';
$activePage = 'bookings';
$pdo = db();
$isMgr = isManager();
$currUser = currentUserId();

// ── ADVANCED FILTERS (Now 100% Bulletproof & Strict-Mode Safe) ──
$search         = trim($_GET['search'] ?? '');
$statusF        = trim($_GET['status'] ?? '');
$filterId       = trim($_GET['filter_id'] ?? '');
$filterSanct    = trim($_GET['filter_sanctuary'] ?? '');
$filterPayment  = trim($_GET['filter_payment_status'] ?? '');
$filterCreated  = trim($_GET['filter_created_date'] ?? '');
$filterBooking  = trim($_GET['filter_booking_date'] ?? '');

$perPage = 25; $page = max(1,(int)($_GET['page']??1)); $offset = ($page-1)*$perPage;

$where = '1=1'; $params =[];

// Strict Employee Ownership Filter
if (!$isMgr) { 
    $where .= " AND b.created_by = ?"; 
    $params[] = $currUser; 
}

// 1. Quick Search Filter
if ($search) { 
    $where .= " AND (c.name LIKE ? OR b.package LIKE ? OR b.booking_code LIKE ?)"; 
    $params = array_merge($params, ["%$search%", "%$search%", "%$search%"]); 
}

// 2. Status Filter
if ($statusF) { 
    $where .= " AND b.status = ?"; 
    $params[] = $statusF; 
}

// 3. ID / Code Filter (Fixed SQL Crash Issue)
if ($filterId) { 
    $numId = (int)preg_replace('/\D/', '', $filterId); // Sirf number nikalo ID ke liye
    $where .= " AND (b.id = ? OR b.booking_code LIKE ?)"; 
    $params[] = $numId; 
    $params[] = "%$filterId%"; 
}

// 4. Sanctuary Filter
if ($filterSanct) { 
    $where .= " AND b.destination LIKE ?"; 
    $params[] = "%$filterSanct%"; 
}

// 5. Payment Status Filter (Fixed NULL math logic)
if ($filterPayment) {
    if ($filterPayment === 'paid') { 
        $where .= " AND COALESCE(b.paid_amount,0) >= (COALESCE(b.total_amount,0) + (COALESCE(b.total_amount,0) * COALESCE(b.gst,0) / 100))"; 
    } 
    elseif ($filterPayment === 'unpaid') { 
        $where .= " AND COALESCE(b.paid_amount,0) <= 0"; 
    } 
    elseif ($filterPayment === 'partial') { 
        $where .= " AND COALESCE(b.paid_amount,0) > 0 AND COALESCE(b.paid_amount,0) < (COALESCE(b.total_amount,0) + (COALESCE(b.total_amount,0) * COALESCE(b.gst,0) / 100))"; 
    }
}

// 6. Date Creation Filter
if ($filterCreated) {
    $dates = explode(' - ', $filterCreated);
    if (count($dates) === 2) { 
        $where .= " AND DATE(b.created_at) >= ? AND DATE(b.created_at) <= ?"; 
        $params[] = trim($dates[0]); 
        $params[] = trim($dates[1]); 
    }
}

// 7. Travel Booking Date Filter
if ($filterBooking) {
    $dates = explode(' - ', $filterBooking);
    if (count($dates) === 2) { 
        $where .= " AND DATE(b.travel_date) >= ? AND DATE(b.travel_date) <= ?"; 
        $params[] = trim($dates[0]); 
        $params[] = trim($dates[1]); 
    }
}

$tc = $pdo->prepare("SELECT COUNT(*) FROM bookings b LEFT JOIN customers c ON b.customer_id=c.id WHERE $where");
$tc->execute($params); $totalCount = $tc->fetchColumn(); $totalPages = max(1,ceil($totalCount/$perPage));

$stmt = $pdo->prepare("
    SELECT b.*, c.name as customer_name, c.mobile as customer_mobile, h.name as hotel_name, u.name as creator_name 
    FROM bookings b 
    LEFT JOIN customers c ON b.customer_id=c.id 
    LEFT JOIN hotels h ON b.hotel_id=h.id 
    LEFT JOIN users u ON b.created_by=u.id 
    WHERE $where ORDER BY b.created_at DESC LIMIT $perPage OFFSET $offset
");
$stmt->execute($params);
$bookings = $stmt->fetchAll();

$hotels = $pdo->query("SELECT id,name,location,rate_double FROM hotels WHERE is_active=1 ORDER BY name")->fetchAll();

$sStats =['Confirmed','Pending','Cancelled','Completed'];
$sRows  = $pdo->query("SELECT status,COUNT(*) as cnt,COALESCE(SUM(total_amount + (total_amount * gst / 100)),0) as rev FROM bookings GROUP BY status")->fetchAll();
$sm =[]; foreach ($sRows as $r) $sm[$r['status']] = $r;

require_once __DIR__ . '/../includes/header.php';
echo '<link rel="stylesheet" type="text/css" href="https://cdn.jsdelivr.net/npm/daterangepicker/daterangepicker.css" />';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<!-- Stats Grid -->
<div class="stat-grid" style="grid-template-columns:repeat(4,1fr);margin-bottom:24px;">
<?php
$sBg=['Confirmed'=>'#e8f5e9;color:#2e7d32','Pending'=>'#fff8e1;color:#e65100','Cancelled'=>'#fce4ec;color:#c62828','Completed'=>'#e3f2fd;color:#0277bd'];
$sIc=['Confirmed'=>'fa-check-circle','Pending'=>'fa-clock','Cancelled'=>'fa-times-circle','Completed'=>'fa-flag-checkered'];
foreach($sStats as $st):
  $cnt=$sm[$st]['cnt']??0; $rev=$sm[$st]['rev']??0;
?>
  <div class="stat-card">
    <div class="stat-icon" style="background:<?=$sBg[$st]?>;"><i class="fas <?=$sIc[$st]?>"></i></div>
    <div><div class="stat-val"><?=$cnt?></div><div class="stat-label"><?=$st?></div><?php if($rev>0 && $isMgr): ?><div class="stat-change up">₹<?=number_format($rev)?></div><?php endif; ?></div>
  </div>
<?php endforeach; ?>
</div>

<form method="GET" action="index.php" id="masterFilterForm" style="margin-bottom:20px;">
    <div class="action-bar" style="flex-wrap: wrap; gap:10px;">
        
        <button class="btn-warning" type="button" onclick="generatePermitLink();" style="border:none; padding:8px 15px; border-radius:6px; color:#000; font-weight:600;">
            <i class="fas fa-link"></i> Generate Permit Link
        </button>

        <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
            <div class="topbar-search" style="min-width:200px;">
                <i class="fas fa-search"></i>
                <input type="text" name="search" value="<?=htmlspecialchars($search)?>" placeholder="Search code, customer...">
            </div>
            
            <select name="status" class="crm-input crm-select" style="width:140px;padding:8px 12px;">
                <option value="">All Status</option>
                <?php foreach($sStats as $st_opt): ?>
                    <option value="<?=$st_opt?>" <?=$statusF===$st_opt?'selected':''?>><?=$st_opt?></option>
                <?php endforeach; ?>
            </select>
            
            <button type="submit" class="btn-primary-crm btn-sm">Filter</button>
        </div>
        
        <button type="button" class="btn-outline-crm btn-sm" onclick="toggleFilters()">
            <i class="fas fa-filter"></i> Advanced Filters
        </button>

        <?php if($search||$statusF||$filterId||$filterSanct||$filterPayment||$filterCreated||$filterBooking): ?>
            <a href="index.php" class="btn-outline-crm btn-sm">✕ Clear All</a>
        <?php endif; ?>

        <button type="button" class="btn-accent-crm ms-auto" onclick="openBookingModal()">
            <i class="fas fa-plus"></i> New Booking
        </button>
    </div>

    <div id="filtersPanel" class="filters-panel" style="display: <?=($filterId||$filterSanct||$filterPayment||$filterCreated||$filterBooking)?'block':'none'?>; margin-top:15px; background: #f9fafb; padding: 15px; border-radius: 8px; border: 1px solid #e5e7eb;">
        <div class="filters-grid" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 15px;">
            
            <div>
                <label class="crm-label">Booking ID / Code</label>
                <input type="text" name="filter_id" value="<?=htmlspecialchars($filterId)?>" class="crm-input" placeholder="e.g. BK-2024-0001">
            </div>
            
            <div>
                <label class="crm-label">Sanctuary / Destination</label>
                <select name="filter_sanctuary" class="crm-input crm-select">
                    <option value="">All Destinations</option>
                    <?php 
                    $destinations =["Ranthambore", "Gir", "Jim Corbett", "Tadoba", "Kaziranga", "Pench", "Kanha"];
                    foreach($destinations as $d): ?>
                        <option value="<?=$d?>" <?=$filterSanct==$d?'selected':''?>><?=$d?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div>
                <label class="crm-label">Payment Status</label>
                <select name="filter_payment_status" class="crm-input crm-select">
                    <option value="">All Payments</option>
                    <option value="paid" <?=$filterPayment=='paid'?'selected':''?>>Fully Paid</option>
                    <option value="unpaid" <?=$filterPayment=='unpaid'?'selected':''?>>Unpaid</option>
                    <option value="partial" <?=$filterPayment=='partial'?'selected':''?>>Partially Paid</option>
                </select>
            </div>
            
            <div>
                <label class="crm-label">Created Date Range</label>
                <input type="text" name="filter_created_date" id="filter_created_date" class="crm-input" value="<?=htmlspecialchars($filterCreated)?>" placeholder="YYYY-MM-DD to YYYY-MM-DD" autocomplete="off">
            </div>
            
            <div>
                <label class="crm-label">Travel Date Range</label>
                <input type="text" name="filter_booking_date" id="filter_booking_date" class="crm-input" value="<?=htmlspecialchars($filterBooking)?>" placeholder="YYYY-MM-DD to YYYY-MM-DD" autocomplete="off">
            </div>
            
            <div style="display:flex;align-items:flex-end;">
                <button type="submit" class="btn-primary-crm w-100">
                    <i class="fas fa-search"></i> Apply All Filters
                </button>
            </div>
            
        </div>
    </div>
</form>

<!-- Table -->
<div class="crm-card">
  <div class="crm-card-header">
    <h3><i class="fas fa-calendar-check text-primary-crm me-2"></i>All Bookings</h3>
    <span style="font-size:12px;color:var(--text-muted);background:var(--bg);padding:3px 10px;border-radius:20px;font-weight:600;"><?=number_format($totalCount)?> bookings</span>
  </div>
  <div class="crm-card-body" style="padding-top:10px;">
    <div class="crm-table-wrap">
      <table class="crm-table" id="bookTable">
        <thead>
          <tr>
            <th style="width:36px;"><input type="checkbox" id="checkAll" onchange="toggleAllChecks(this)"></th>
            <th>Code</th>
            <th>Customer & Contact</th>
            <th>Package / Dest</th>
            <th>Travel Date</th>
            <th>Total</th>
            <th>Paid</th>
            <th>Balance</th>
            <th>Status</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php if($bookings): foreach($bookings as $b):
            $base       = (float)($b['total_amount'] ?? 0);
            $gstPercent = (int)($b['gst'] ?? 0);
            $grandTotal = $base + (($base * $gstPercent) / 100);
            $paid       = (float)($b['paid_amount'] ?? 0);
            $bal        = $grandTotal - $paid;
            
            $payBadge = $bal <= 0 ? '<span class="badge bg-success">Paid</span>' : ($paid > 0 ? '<span class="badge bg-warning text-dark">Partial</span>' : '<span class="badge bg-danger">Unpaid</span>');
          ?>
          <tr>
            <td><input type="checkbox" class="booking-cb" value="<?=$b['id']?>"></td>
            <td>
                <strong style="color:var(--primary);"><?=htmlspecialchars($b['booking_code']??'—')?></strong><br>
                <span style="font-size:11px; color:var(--text-muted);"><?=date('d-m-Y h:i A', strtotime($b['created_at']))?></span>
            </td>
            <td>
              <div style="font-weight:600;"><?=htmlspecialchars($b['customer_name']??'N/A')?></div>
              <div style="font-size:11px;color:var(--text-muted);display:flex;align-items:center;gap:6px;">
                <span><i class="fas fa-phone"></i> <?=htmlspecialchars($b['customer_mobile']??'')?></span>
                <?php 
                  $waNum = preg_replace('/\D/', '', $b['customer_mobile']??'');
                  if(strlen($waNum) == 10) $waNum = '91'.$waNum;
                  if(strpos($waNum, '9191') === 0) $waNum = substr($waNum, 2);
                  $waText = urlencode("Dear ".$b['customer_name'].", this is regarding your Jungle Safari booking (".$b['booking_code'].").");
                ?>
                <a href="https://wa.me/<?=$waNum?>?text=<?=$waText?>" target="_blank" style="color:#25D366; font-size:14px;"><i class="fab fa-whatsapp"></i></a>
              </div>
              <span class="badge bg-secondary" style="font-size:10px; margin-top:2px;">By: <?=htmlspecialchars($b['creator_name']??'System')?></span>
            </td>
            
            <td>
              <div style="font-weight:600;font-size:13px;"><?=htmlspecialchars($b['package']??'—')?></div>
              <div style="font-size:11px;color:var(--text-muted);"><i class="fas fa-paw"></i> <?=htmlspecialchars($b['destination']??'N/A')?></div>
            </td>
            
            <td style="font-size:12px;"><?=$b['travel_date']?date('d M Y',strtotime($b['travel_date'])):'—'?></td>
            <td style="font-weight:700;">₹<?=number_format($grandTotal)?><br><?=$payBadge?></td>
            <td style="color:var(--success);font-weight:600;">₹<?=number_format($paid)?></td>
            <td style="color:<?=$bal>0?'var(--danger)':'var(--success)'?>;font-weight:700;">₹<?=number_format($bal)?></td>
            
            <td>
              <select class="crm-input crm-select" style="padding:4px 8px;font-size:12px;width:auto;" onchange="quickStatusUpdate(<?=$b['id']?>, this.value)">
                <?php foreach($sStats as $st): ?>
                  <option <?=$b['status']===$st?'selected':''?>><?=$st?></option>
                <?php endforeach; ?>
              </select>
            </td>
            
            <td>
              <div class="action-cell">
                <button class="btn-icon btn-icon-view" title="Receipt" onclick="viewBooking(<?=htmlspecialchars(json_encode($b),ENT_QUOTES)?>)" style="color:#fff; background:#17a2b8;"><i class="fas fa-receipt"></i></button>
                <button class="btn-icon btn-icon-edit" title="Edit" onclick="editBooking(<?=htmlspecialchars(json_encode($b),ENT_QUOTES)?>)"><i class="fas fa-edit"></i></button>
                
                <!-- UPLOAD BUTTON -->
                <button class="btn-icon" title="Upload Permit" onclick="openUploadModal(<?=$b['id']?>)" style="color:#fff; background:#6366f1;"><i class="fas fa-file-upload"></i></button>

                <?php if($isMgr): ?>
                <button class="btn-icon btn-icon-del" title="Delete" onclick="deleteBooking(<?=$b['id']?>)"><i class="fas fa-trash"></i></button>
                <?php endif; ?>
              </div>
            </td>
          </tr>
          <?php endforeach; else: ?>
          <tr><td colspan="10" style="text-align:center;padding:50px;color:var(--text-muted);">No bookings found.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>

    <!-- Pagination -->
    <?php if($totalPages > 1): 
        $queryParams = $_GET;
        unset($queryParams['page']);
        $queryString = http_build_query($queryParams);
        $queryString = $queryString ? '&' . $queryString : '';
    ?>
    <div style="display:flex;align-items:center;gap:12px;margin-top:14px;">
      <div class="crm-pagination">
          <?php if($page>1): ?><a class="page-btn" href="?page=<?=$page-1?><?=$queryString?>"><i class="fas fa-chevron-left"></i></a><?php endif; ?>
          <button class="page-btn active"><?=$page?></button>
          <?php if($page<$totalPages): ?><a class="page-btn" href="?page=<?=$page+1?><?=$queryString?>"><i class="fas fa-chevron-right"></i></a><?php endif; ?>
      </div>
    </div>
    <?php endif; ?>
  </div>
</div>

<!-- UPLOAD PERMIT MODAL -->
<div id="uploadPermitModal" class="modal-backdrop-crm" style="display:none;">
  <div class="modal-box-crm" style="width:400px;">
    <div class="modal-head-crm">
      <h4>Upload Govt. Permit</h4>
      <button class="modal-close-btn" onclick="closeModal('uploadPermitModal')"><i class="fas fa-times"></i></button>
    </div>
    <form id="uploadPermitForm" onsubmit="submitPermitUpload(event)">
        <div class="modal-body-crm">
          <input type="hidden" id="uploadBid" name="booking_id" value="">
          <input type="hidden" name="action" value="upload_permit">
          
          <label class="crm-label">Select Document (PDF/JPG/PNG)</label>
          <input type="file" name="permit_file" class="crm-input" required accept=".pdf, .jpg, .jpeg, .png">
          <p style="font-size:11px; color:var(--text-muted); margin-top:5px;">Max file size: 5MB.</p>
        </div>
        <div class="modal-foot-crm">
          <button type="button" class="btn-outline-crm" onclick="closeModal('uploadPermitModal')">Cancel</button>
          <button type="submit" class="btn-accent-crm" id="uploadBtn"><i class="fas fa-upload"></i> Upload File</button>
        </div>
    </form>
  </div>
</div>

<!-- BOOKING MODAL -->
<div id="bookingModal" class="modal-backdrop-crm" style="display:none;">
  <div class="modal-box-crm" style="width:680px;">
    <div class="modal-head-crm">
      <h4 id="bModalTitle">New Booking</h4>
      <button class="modal-close-btn" onclick="closeModal('bookingModal')"><i class="fas fa-times"></i></button>
    </div>
    <div class="modal-body-crm">
      <input type="hidden" id="bId" value="">
      <div class="form-grid-2">
        <div><label class="crm-label">Customer Name *</label><input type="text" id="bCustName" class="crm-input" placeholder="Full name"></div>
        <div><label class="crm-label">Mobile</label><input type="text" id="bMobile" class="crm-input" placeholder="+91 XXXXX XXXXX"></div>
        <div class="col-span-2"><label class="crm-label">Package / Tour Name</label><input type="text" id="bPackage" class="crm-input" placeholder="Jim Corbett 3N4D"></div>
        <div><label class="crm-label">Destination</label><input type="text" id="bDest" class="crm-input" placeholder="Jim Corbett, Ranthambore..."></div>
        <div><label class="crm-label">Hotel</label>
          <select id="bHotel" class="crm-input crm-select">
            <option value="">No hotel / TBD</option>
            <?php foreach($hotels as $h): ?>
              <option value="<?=$h['id']?>"><?=htmlspecialchars($h['name'])?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div><label class="crm-label">Travel Date</label><input type="date" id="bTDate" class="crm-input"></div>
        <div><label class="crm-label">Return Date</label><input type="date" id="bRDate" class="crm-input"></div>
        <div><label class="crm-label">Adults</label><input type="number" id="bAdults" class="crm-input" value="2" min="1"></div>
        <div><label class="crm-label">Children</label><input type="number" id="bChildren" class="crm-input" value="0" min="0"></div>
        <div><label class="crm-label">Vehicle</label><input type="text" id="bVehicle" class="crm-input" placeholder="Innova, Canter..."></div>
        <div><label class="crm-label">Status</label>
          <select id="bStatus" class="crm-input crm-select">
            <option>Pending</option><option>Confirmed</option><option>Cancelled</option><option>Completed</option>
          </select>
        </div>
        <div><label class="crm-label">Base Amount (₹)</label><input type="number" id="bTotal" class="crm-input" placeholder="Excl. GST" oninput="calcTotal()"></div>
        <div><label class="crm-label">Tax / GST (%)</label>
          <select id="bGst" class="crm-input crm-select" onchange="calcTotal()">
            <option value="0">0% (No Tax)</option>
            <option value="5">5% GST</option>
            <option value="12">12% GST</option>
            <option value="18">18% GST</option>
          </select>
        </div>
        
        <div class="col-span-2" style="background:#e8f5e9; border:1px solid #c8e6c9; border-radius:8px; padding:12px 20px; display:flex; justify-content:space-between; align-items:center;">
            <div><div style="font-size:11px; color:#2e7d32; font-weight:600;">GST Amount</div><div id="dispGstAmt" style="font-size:15px; font-weight:700; color:#1a5c3a;">₹0</div></div>
            <div style="text-align:right;"><div style="font-size:11px; color:#2e7d32; font-weight:600;">Grand Total</div><div id="dispGrandTotal" style="font-size:22px; font-weight:800; color:#1a5c3a;">₹0</div></div>
        </div>

        <div><label class="crm-label">Advance Paid (₹)</label><input type="number" id="bPaid" class="crm-input" placeholder="0"></div>
      </div>
    </div>
    <div class="modal-foot-crm">
      <button class="btn-outline-crm" onclick="closeModal('bookingModal')">Cancel</button>
      <button class="btn-accent-crm" id="bSaveBtn" onclick="submitBooking()"><i class="fas fa-save"></i> Save Booking</button>
    </div>
  </div>
</div>

<!-- VIEW / RECEIPT MODAL -->
<div id="viewBookingModal" class="modal-backdrop-crm" style="display:none;">
  <div class="modal-box-crm" style="width:700px; max-height:90vh; overflow-y:auto;">
    <div class="modal-head-crm">
      <h4>Tax Invoice / Receipt</h4>
      <div><button class="btn-outline-crm btn-sm" onclick="printReceipt()"><i class="fas fa-print"></i> Print</button><button class="modal-close-btn" style="margin-left:10px;" onclick="closeModal('viewBookingModal')"><i class="fas fa-times"></i></button></div>
    </div>
    <div class="modal-body-crm">
      <div id="receiptPrintArea"></div>
      <div style="border-top:1px solid var(--border); background:#f9fafb; border-radius:8px; margin-top:20px; padding:15px;">
        <h5 style="margin-bottom:10px; font-size:14px; color:var(--primary-dark);"><i class="fas fa-wallet"></i> Update Payment</h5>
        <div style="display:flex; gap:10px;">
          <input type="hidden" id="payBid">
          <div class="crm-input-group" style="flex:1;"><span class="crm-input-addon">₹</span><input type="number" id="payAmount" class="crm-input"></div>
          <button class="btn-success" onclick="updatePayment()" style="border:none; border-radius:6px; padding:0 20px; color:#fff; font-weight:600; cursor:pointer; background:#10b981;">Save Payment</button>
        </div>
      </div>
    </div>
  </div>
</div>


<!-- ── PEHLE FOOTER LOAD KAREIN (Taki aapki main jQuery 3.7.1 aa jaye) ── -->
<?php require_once __DIR__ . '/../includes/footer.php'; ?>

<!-- ── FOOTER KE BAAD PLUGINS LOAD KAREIN (Taki conflict na ho) ── -->
<script type="text/javascript" src="https://cdn.jsdelivr.net/momentjs/latest/moment.min.js"></script>
<script type="text/javascript" src="https://cdn.jsdelivr.net/npm/daterangepicker/daterangepicker.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
// 1. ADVANCE FILTER FIX (Vanilla JS - 100% Error Free)
function toggleFilters() {
    const p = document.getElementById('filtersPanel');
    if (p.style.display === 'none' || p.style.display === '') {
        p.style.display = 'block';
    } else {
        p.style.display = 'none';
    }
}

// 2. DATERANGEPICKER INITIALIZE (Ab properly jQuery 3.7.1 use karega)
$(document).ready(function() {
    $('#filter_created_date, #filter_booking_date').daterangepicker({ 
        autoUpdateInput: false, 
        locale: { cancelLabel: 'Clear', format: 'YYYY-MM-DD' } 
    });
    
    $('#filter_created_date, #filter_booking_date').on('apply.daterangepicker', function(ev, picker) { 
        $(this).val(picker.startDate.format('YYYY-MM-DD') + ' - ' + picker.endDate.format('YYYY-MM-DD')); 
    });
    
    $('#filter_created_date, #filter_booking_date').on('cancel.daterangepicker', function() { 
        $(this).val(''); 
    });
});

function toggleAllChecks(el) {
    document.querySelectorAll('.booking-cb').forEach(cb => cb.checked = el.checked);
}

// 3. GENERATE PERMIT LINK FIX
async function generatePermitLink() {
    let selected =[];
    document.querySelectorAll('.booking-cb:checked').forEach(cb => selected.push(cb.value));

    if (selected.length === 0) {
        Swal.fire("Warning", "Please select a booking.", "warning");
        return;
    }
    
    if (selected.length > 1) {
        Swal.fire("Warning", "Please select only ONE booking at a time.", "warning");
        return;
    }

    let res = await crmFetch('action.php', {
        body: new URLSearchParams({ action: 'generate_permit_link', booking_ids: selected[0] })
    });

    if (res.success) {
        Swal.fire({
            title: "Success!",
            html: `Permit Link generated successfully:<br><br>
                   <a href="${res.link}" target="_blank" style="color:#0277bd; font-weight:bold; word-break:break-all;">
                   ${res.link}
                   </a><br><br>
                   <small>Copy and send this direct link to your customer.</small>`,
            icon: "success"
        });
    } else {
        Swal.fire("Error", res.message, "error");
    }
}

function openUploadModal(id) {
    document.getElementById('uploadBid').value = id;
    document.getElementById('uploadPermitForm').reset();
    openModal('uploadPermitModal');
}

async function submitPermitUpload(e) {
    e.preventDefault();
    let form = e.target;
    let btn = document.getElementById('uploadBtn');
    
    btn.innerHTML = 'Uploading...'; btn.disabled = true;
    let formData = new FormData(form);
    
    let res = await crmFetch('action.php', { body: formData });
    
    btn.innerHTML = '<i class="fas fa-upload"></i> Upload File'; btn.disabled = false;
    
    if(res.success) {
        showToast('Permit Uploaded!', 'success');
        closeModal('uploadPermitModal');
    } else {
        showToast(res.message, 'danger');
    }
}

function calcTotal() {
  var base = parseFloat(document.getElementById('bTotal').value) || 0;
  var gst = parseInt(document.getElementById('bGst').value) || 0;
  var gstAmt = (base * gst) / 100;
  var grandTotal = base + gstAmt;
  document.getElementById('dispGstAmt').innerText = '₹' + gstAmt.toLocaleString('en-IN', {maximumFractionDigits:0});
  document.getElementById('dispGrandTotal').innerText = '₹' + grandTotal.toLocaleString('en-IN', {maximumFractionDigits:0});
}

function openBookingModal() {
  document.getElementById('bModalTitle').innerText = 'New Booking';
  document.getElementById('bId').value = ''; document.getElementById('bCustName').value = ''; document.getElementById('bMobile').value = ''; document.getElementById('bPackage').value = ''; document.getElementById('bDest').value = ''; document.getElementById('bHotel').value = ''; document.getElementById('bTDate').value = ''; document.getElementById('bRDate').value = ''; document.getElementById('bAdults').value = '2'; document.getElementById('bChildren').value = '0'; document.getElementById('bVehicle').value = ''; document.getElementById('bTotal').value = ''; document.getElementById('bGst').value = '0'; document.getElementById('bPaid').value = '0'; document.getElementById('bStatus').value = 'Pending';
  calcTotal(); openModal('bookingModal');
}

function editBooking(b) {
  document.getElementById('bModalTitle').innerText = 'Edit Booking ' + b.booking_code;
  document.getElementById('bId').value = b.id; document.getElementById('bCustName').value = b.customer_name || ''; document.getElementById('bMobile').value = b.customer_mobile || ''; document.getElementById('bPackage').value = b.package || ''; document.getElementById('bDest').value = b.destination || ''; document.getElementById('bHotel').value = b.hotel_id || ''; document.getElementById('bTDate').value = b.travel_date || ''; document.getElementById('bRDate').value = b.return_date || ''; document.getElementById('bAdults').value = b.adults || 2; document.getElementById('bChildren').value = b.children || 0; document.getElementById('bVehicle').value = b.vehicle || ''; document.getElementById('bTotal').value = b.total_amount || 0; document.getElementById('bGst').value = b.gst || 0; document.getElementById('bPaid').value = b.paid_amount || 0; document.getElementById('bStatus').value = b.status || 'Pending';
  calcTotal(); openModal('bookingModal');
}

async function submitBooking() {
  var custName = document.getElementById("bCustName").value.trim();
  if (!custName) { showToast("Customer name required", "danger"); return; }
  
  var fd = new FormData(); var bid = document.getElementById("bId").value;
  fd.append("action", bid ? "edit_booking" : "add_booking");
  if(bid) fd.append("booking_id", bid);['bMobile','bPackage','bDest','bHotel','bTDate','bRDate','bAdults','bChildren','bVehicle','bTotal','bGst','bPaid','bStatus'].forEach(id => { fd.append(id.replace('b','').toLowerCase(), document.getElementById(id).value); });
  fd.append("customer_name", custName); fd.append("mobile", document.getElementById("bMobile").value); fd.append("hotel_id", document.getElementById("bHotel").value); fd.append("travel_date", document.getElementById("bTDate").value); fd.append("return_date", document.getElementById("bRDate").value); fd.append("total_amount", document.getElementById("bTotal").value); fd.append("paid_amount", document.getElementById("bPaid").value);
  
  var btn = document.getElementById("bSaveBtn"); btn.disabled = true; btn.innerHTML = "Saving...";
  var res = await crmFetch("action.php", {body: fd});
  btn.disabled = false; btn.innerHTML = "Save Booking";
  if (res.success) { showToast(res.message, "success"); setTimeout(() => location.reload(), 800); } else { showToast(res.message, "danger"); }
}

async function quickStatusUpdate(id, status) {
  var fd = new URLSearchParams({action:'update_status', booking_id:id, status:status});
  var res = await crmFetch("action.php", {body: fd});
  if(res.success) showToast("Status updated", "success"); else showToast(res.message, "danger");
}

async function deleteBooking(id) {
  if(!confirm("Permanently delete this booking?")) return;
  var fd = new URLSearchParams({action:'delete_booking', booking_id:id});
  var res = await crmFetch("action.php", {body: fd});
  if(res.success) { showToast("Deleted", "danger"); location.reload(); } else showToast(res.message, "danger");
}

function viewBooking(b) {
  var baseAmount = parseFloat(b.total_amount) || 0; var gstRate = parseInt(b.gst) || 0; var gstAmount = (baseAmount * gstRate) / 100; var grandTotal = baseAmount + gstAmount; var paid = parseFloat(b.paid_amount) || 0; var bal = grandTotal - paid;
  var dateTxt = b.travel_date ? new Date(b.travel_date).toLocaleDateString('en-IN') : 'TBD';
  var statusColor = (b.status === 'Confirmed' || b.status === 'Completed') ? '#16a34a' : (b.status === 'Cancelled' ? '#dc2626' : '#ea580c');
  var balColor = bal > 0 ? '#dc2626' : '#16a34a';

  document.getElementById('receiptPrintArea').innerHTML = `
    <div id="invoiceContent" style="font-family:'Helvetica Neue',Helvetica,Arial,sans-serif; color:#333; padding:10px; background:#fff;">
      <div style="display:flex; justify-content:space-between; border-bottom:3px solid #1a5c3a; padding-bottom:15px; margin-bottom:20px;">
          <div><h2 style="margin:0; color:#1a5c3a; font-size:24px; text-transform:uppercase; font-weight:800;">Jungle Safari Bharat</h2><div style="font-size:13px; color:#555; margin-top:6px;">Your Trusted Wildlife Travel Partner<br>Email: info@junglesafaribharat.com<br>Phone: +91 98765 43210</div></div>
          <div style="text-align:right;"><h1 style="margin:0; color:#333; font-size:28px; font-weight:900;">TAX INVOICE</h1><div style="margin-top:8px; font-size:14px;"><strong>Invoice No:</strong> ${b.booking_code}<br><strong>Date:</strong> ${new Date().toLocaleDateString('en-IN')}<br><strong>Status:</strong> <span style="color:${statusColor}; font-weight:800;">${b.status}</span></div></div>
      </div>
      <div style="margin-bottom:25px; padding:15px; background:#f8fafc; border-radius:8px; border-left:4px solid #1a5c3a;"><div style="font-size:11px; color:#64748b; text-transform:uppercase; font-weight:bold;">Billed To:</div><div style="font-size:18px; font-weight:bold;">${b.customer_name}</div><div style="font-size:14px; color:#475569; margin-top:3px;">Phone: ${b.customer_mobile || 'N/A'}</div></div>
      <table style="width:100%; border-collapse:collapse; margin-bottom:25px;"><thead><tr style="background-color:#1a5c3a; color:#ffffff;"><th style="padding:12px; text-align:left;">Description</th><th style="padding:12px; text-align:right;">Amount</th></tr></thead><tbody><tr style="border-bottom:2px solid #f1f5f9;"><td style="padding:18px 12px;"><div style="font-size:16px; font-weight:bold;">${b.package || 'Tour / Safari Package'}</div><div style="font-size:13px; color:#475569;"><b>Travel Date:</b> ${dateTxt}<br><b>Passengers:</b> ${parseInt(b.adults || 0) + parseInt(b.children || 0)}</div></td><td style="padding:18px 12px; text-align:right; font-weight:bold; font-size:16px;">₹${baseAmount.toLocaleString('en-IN')}</td></tr></tbody></table>
      <div style="display:flex; justify-content:flex-end; margin-bottom:30px;"><div style="width:320px; background:#f8fafc; padding:15px; border-radius:8px;"><div style="display:flex; justify-content:space-between; padding:6px 0; font-size:14px;"><span>Subtotal:</span><strong>₹${baseAmount.toLocaleString('en-IN')}</strong></div><div style="display:flex; justify-content:space-between; padding:6px 0; font-size:14px; border-bottom:1px solid #e2e8f0;"><span>GST (${gstRate}%):</span><strong>+ ₹${gstAmount.toLocaleString('en-IN')}</strong></div><div style="display:flex; justify-content:space-between; padding:10px 0; font-size:16px; border-bottom:2px solid #cbd5e1;"><strong>Grand Total:</strong><span style="font-weight:900; color:#1a5c3a;">₹${grandTotal.toLocaleString('en-IN')}</span></div><div style="display:flex; justify-content:space-between; padding:10px 0 0 0; font-size:14px;"><span>Advance Paid:</span><strong style="color:#16a34a;">- ₹${paid.toLocaleString('en-IN')}</strong></div><div style="display:flex; justify-content:space-between; padding:12px 0 4px 0; font-size:20px;"><strong>Balance Due:</strong><span style="font-weight:900; color:${balColor};">₹${bal.toLocaleString('en-IN')}</span></div></div></div>
    </div>
  `;
  document.getElementById('payBid').value = b.id; document.getElementById('payAmount').value = paid;
  openModal('viewBookingModal');
}

async function updatePayment() {
  var fd = new URLSearchParams({action:'update_payment', booking_id:document.getElementById('payBid').value, paid_amount:document.getElementById('payAmount').value});
  var res = await crmFetch("action.php", {body: fd});
  if(res.success) { showToast("Payment Updated!", "success"); setTimeout(() => location.reload(), 800); } else showToast(res.message, "danger");
}

function printReceipt() {
  var pw = window.open('', '', 'width=900,height=800');
  pw.document.write(`<html><head><style>body{font-family:sans-serif;padding:40px;}</style></head><body>${document.getElementById('receiptPrintArea').innerHTML}</body></html>`);
  pw.document.close(); pw.focus(); setTimeout(() => { pw.print(); pw.close(); }, 250);
}
</script>