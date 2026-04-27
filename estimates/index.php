<?php
/**
 * estimates/index.php — Estimates & Quotes (SIMPLIFIED - NO DROPDOWN)
 * ✅ Direct actions in table after Assigned column
 * ✅ Fixed view_quote.php path
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth_guard.php';
requireLogin();

$pageTitle  = 'Estimates';
$activePage = 'estimates';
$pdo = db();

// FETCH BANK SETTINGS
$dbSettings =['bank_name'=>'', 'acc_name'=>'', 'acc_no'=>'', 'ifsc'=>'', 'upi'=>''];
try {
    $setQ = $pdo->query("SELECT setting_key, setting_value FROM settings");
    while($row = $setQ->fetch()) { $dbSettings[$row['setting_key']] = $row['setting_value']; }
} catch (Throwable $e) { /* Ignored */ }

$allUsers = $pdo->query("SELECT id, name FROM users WHERE status='active' ORDER BY name")->fetchAll();

// Filters & Pagination
$searchName    = trim($_GET['filter_name'] ?? '');
$searchMobile  = trim($_GET['filter_mobile'] ?? '');
$searchEmail   = trim($_GET['filter_email'] ?? '');
$filterPay     = trim($_GET['filter_payment_status'] ?? '');
$filterType    = trim($_GET['filter_estimate_type'] ?? '');
$statusF       = trim($_GET['filter_estimate_status'] ?? '');
$searchId      = trim($_GET['filter_id'] ?? '');

$perPage = 20; $page = max(1,(int)($_GET['page']??1)); $offset = ($page-1)*$perPage;
$where = '1=1'; $params=[];

if ($searchName)   { $where.=" AND e.customer_name LIKE ?"; $params[]="%$searchName%"; }
if ($searchMobile) { $where.=" AND e.mobile LIKE ?"; $params[]="%$searchMobile%"; }
if ($searchEmail)  { $where.=" AND e.email LIKE ?"; $params[]="%$searchEmail%"; }
if ($filterPay)    { $where.=" AND e.payment_status=?"; $params[]=$filterPay; }
if ($filterType)   { $where.=" AND e.estimate_type=?"; $params[]=$filterType; }
if ($statusF)      { $where.=" AND e.status=?"; $params[]=$statusF; }
if ($searchId)     { $where.=" AND (e.estimate_no LIKE ? OR e.id=?)"; $params[]="%$searchId%"; $params[]=(int)$searchId; }

$tc=$pdo->prepare("SELECT COUNT(*) FROM estimates e WHERE $where"); $tc->execute($params); $totalCount=$tc->fetchColumn();
$totalPages=max(1,ceil($totalCount/$perPage));

$stmt=$pdo->prepare("
    SELECT e.*, u.name as created_by_name, a.name as assigned_name 
    FROM estimates e 
    LEFT JOIN users u ON e.created_by=u.id 
    LEFT JOIN users a ON e.assigned_to=a.id 
    WHERE $where ORDER BY e.created_at DESC LIMIT $perPage OFFSET $offset
");
$stmt->execute($params); $estimates=$stmt->fetchAll();

// Stats
$stats=$pdo->query("SELECT status,COUNT(*) as cnt,SUM(amount + (amount*gst/100)) as total FROM estimates GROUP BY status")->fetchAll();
$smap=[]; foreach($stats as $s) $smap[$s['status']]=$s;

require_once __DIR__ . '/../includes/header.php';

// ✅ SIMPLE CSS - No dropdown styling needed
echo '<style>
    /* Action buttons inline */
    .action-link {
        display: inline-block;
        padding: 4px 10px;
        margin: 2px;
        background: #007bff;
        color: white;
        text-decoration: none;
        border-radius: 3px;
        font-size: 11px;
        font-weight: 600;
        cursor: pointer;
        transition: background 0.2s;
    }

    .action-link:hover {
        background: #0056b3;
        color: white;
    }

    .action-link.danger {
        background: #dc3545;
    }

    .action-link.danger:hover {
        background: #c82333;
    }

    .action-link.success {
        background: #28a745;
    }

    .action-link.success:hover {
        background: #218838;
    }

    .action-link.warning {
        background: #ffc107;
        color: #000;
    }

    .action-link.warning:hover {
        background: #e0a800;
    }

    .action-link i {
        margin-right: 4px;
    }
</style>';

require_once __DIR__ . '/../includes/sidebar.php';
?>

<!-- Stats Grid -->
<div class="stat-grid" style="grid-template-columns:repeat(4,1fr);margin-bottom:24px;">
  <?php foreach([['Draft','fa-pencil','#e3f2fd','#0277bd'],['Sent','fa-paper-plane','#fff8e1','#e65100'],['Approved','fa-check-circle','#e8f5e9','#2e7d32'],['Rejected','fa-times-circle','#fce4ec','#c62828']] as[$st,$ic,$bg,$clr]):
    $cnt=$smap[$st]['cnt']??0; $tot=$smap[$st]['total']??0; ?>
  <div class="stat-card">
    <div class="stat-icon" style="background:<?=$bg?>;color:<?=$clr?>;"><i class="fas <?=$ic?>"></i></div>
    <div><div class="stat-val"><?=$cnt?></div><div class="stat-label"><?=$st?></div><?php if($tot>0): ?><div class="stat-change up">₹<?=number_format($tot)?></div><?php endif; ?></div>
  </div>
  <?php endforeach; ?>
</div>

<!-- Action Bar & Filters -->
<div class="crm-card" style="margin-bottom:20px; padding:15px; background:#f9fafb; border:1px solid #e5e7eb;">
  <form method="GET" style="display:flex; flex-wrap:wrap; gap:15px;">
    <div style="flex:1; min-width:150px;"><label style="font-size:12px; font-weight:600;">Search By Name</label><input type="text" name="filter_name" value="<?=htmlspecialchars($searchName)?>" class="crm-input" placeholder="Name"></div>
    <div style="flex:1; min-width:120px;"><label style="font-size:12px; font-weight:600;">Search By Mobile</label><input type="text" name="filter_mobile" value="<?=htmlspecialchars($searchMobile)?>" class="crm-input" placeholder="Mobile"></div>
    <div style="flex:1; min-width:150px;"><label style="font-size:12px; font-weight:600;">Search By Email</label><input type="text" name="filter_email" value="<?=htmlspecialchars($searchEmail)?>" class="crm-input" placeholder="Email"></div>
    <div style="flex:1; min-width:120px;"><label style="font-size:12px; font-weight:600;">Payment Status</label>
        <select name="filter_payment_status" class="crm-input crm-select">
            <option value="">All</option>
            <option value="Paid" <?=$filterPay=='Paid'?'selected':''?>>Paid</option>
            <option value="Unpaid" <?=$filterPay=='Unpaid'?'selected':''?>>Unpaid</option>
            <option value="Partially Paid" <?=$filterPay=='Partially Paid'?'selected':''?>>Partially Paid</option>
        </select>
    </div>
    <div style="flex:1; min-width:120px;"><label style="font-size:12px; font-weight:600;">Estimate Type</label>
        <select name="filter_estimate_type" class="crm-input crm-select">
            <option value="">All</option>
            <?php foreach(['Cab','Hotel','Safari','Tour','Package','Add-on'] as $t): ?><option <?=$filterType==$t?'selected':''?>><?=$t?></option><?php endforeach; ?>
        </select>
    </div>
    <div style="flex:1; min-width:120px;"><label style="font-size:12px; font-weight:600;">Estimate Status</label>
        <select name="filter_estimate_status" class="crm-input crm-select">
            <option value="">All</option>
            <?php foreach(['Draft','Sent','Approved','Rejected'] as $s): ?><option <?=$statusF==$s?'selected':''?>><?=$s?></option><?php endforeach; ?>
        </select>
    </div>
    <div style="flex:1; min-width:100px;"><label style="font-size:12px; font-weight:600;">Search By ID</label><input type="text" name="filter_id" value="<?=htmlspecialchars($searchId)?>" class="crm-input" placeholder="ID"></div>

    <div style="width:100%; display:flex; gap:10px; justify-content:flex-end; align-items:center; margin-top:10px;">
        <button type="submit" class="btn-primary-crm"><i class="fas fa-filter"></i> Filter</button>
        <a href="index.php" class="btn-outline-crm"><i class="fas fa-undo"></i> Reset</a>
        <?php if(isManager()): ?><button type="button" class="btn-outline-crm ms-auto" onclick="openBankSettingsModal()"><i class="fas fa-university"></i> Bank Settings</button><?php endif; ?>
        <button type="button" class="btn-accent-crm ms-2" onclick="openAddEstimate()"><i class="fas fa-plus"></i> Create Quotation</button>
    </div>
  </form>
</div>

<!-- Table Area -->
<div class="crm-card">
  <div class="crm-card-body" style="padding-top:0;">
    <div class="crm-table-wrap" style="overflow-x: auto;">
      <table class="crm-table" id="estTable">
        <thead>
            <tr><th>Id</th><th>Date Time</th><th>Customer</th><th>Mobile</th><th>Email</th><th>Type</th><th>Payment</th><th>Status</th><th>Destination</th><th>Assigned</th><th>Actions</th></tr>
        </thead>
        <tbody>
          <?php if($estimates): foreach($estimates as $e):
            $typeClass = ($e['estimate_type'] == 'Hotel') ? 'bg-warning text-dark' : (($e['estimate_type'] == 'Safari') ? 'bg-success' : 'bg-danger');
            $payClass = ($e['payment_status'] == 'Paid') ? 'bg-success' : (($e['payment_status'] == 'Partially Paid') ? 'bg-warning text-dark' : 'bg-indigo');
          ?>
          <tr>
            <td><strong><?=htmlspecialchars($e['estimate_no']??$e['id'])?></strong></td>
            <td style="font-size:12px; color:#555;"><?=date('d-m-Y', strtotime($e['created_at']))?><br><?=date('h:i A', strtotime($e['created_at']))?></td>
            <td><div style="font-weight:600;"><?=htmlspecialchars($e['customer_name'])?></div><span class="badge" style="background-color:#050505; color:white; font-size:10px;">JSI</span></td>
            <td><?=htmlspecialchars($e['mobile']??'—')?></td>
            <td><?=htmlspecialchars($e['email']??'—')?></td>
            <td>
                <?php if($e['estimate_type']): ?><span class="badge <?=$typeClass?>"><?=htmlspecialchars($e['estimate_type'])?></span><br><?php endif; ?>
                <?php if($e['lead_id']): ?><span class="badge bg-dark">Converted</span><?php endif; ?>
            </td>
            <td>
                <select class="crm-input crm-select badge <?=$payClass?>" style="border:none; outline:none; cursor:pointer;" onchange="quickPaymentUpdate(<?=$e['id']?>, this.value)">
                    <option class="bg-white text-dark" <?=$e['payment_status']=='Unpaid'?'selected':''?>>Unpaid</option>
                    <option class="bg-white text-dark" <?=$e['payment_status']=='Partially Paid'?'selected':''?>>Partially Paid</option>
                    <option class="bg-white text-dark" <?=$e['payment_status']=='Paid'?'selected':''?>>Paid</option>
                </select>
            </td>
            <td style="font-size:14px; font-weight:600; color:<?=($e['status']=='Approved'?'#16a34a':'#ea580c')?>;">
                <select class="crm-input crm-select" style="padding:2px; font-size:12px; border:none; background:transparent; font-weight:bold; cursor:pointer;" onchange="quickStatusUpdate(<?=$e['id']?>, this.value)">
                    <?php foreach(['Draft','Sent','Approved','Rejected'] as $st): ?><option <?=$e['status']===$st?'selected':''?>><?=$st?></option><?php endforeach; ?>
                </select>
            </td>
            <td style="font-size:13px;"><?php if($e['destination']): ?><i class="fas <?=($e['estimate_type']=='Hotel'?'fa-hotel':'fa-paw')?>"></i> <?=htmlspecialchars($e['destination'])?><?php else: ?>—<?php endif; ?></td>
            <td><?=htmlspecialchars($e['assigned_name'] ?? $e['created_by_name'])?></td>
            
            <!-- ✅ DIRECT ACTIONS IN TABLE ROW -->
            <td style="font-size:11px; white-space: nowrap;">
                <a class="action-link" href="javascript:void(0)" onclick='viewEstimate(<?=json_encode($e,ENT_QUOTES)?>)' title="Show"><i class="fas fa-eye"></i>Show</a>
                <a class="action-link success" href="javascript:void(0)" onclick='viewEstimateAndPrint(<?=json_encode($e,ENT_QUOTES)?>)' title="Download"><i class="fas fa-download"></i>Download</a>
                <a class="action-link warning" href="javascript:void(0)" onclick="generateQuoteLink(<?=$e['id']?>)" title="Share"><i class="fas fa-link"></i>Share</a>
                <a class="action-link" href="javascript:void(0)" onclick='editEstimate(<?=json_encode($e,ENT_QUOTES)?>)' title="Edit"><i class="fas fa-edit"></i>Edit</a>
                <?php if($e['status'] !== 'Approved'): ?>
                <a class="action-link" href="javascript:void(0)" onclick="convertToBooking(<?=$e['id']?>)" title="Convert"><i class="fas fa-bolt"></i>Convert</a>
                <?php endif; ?>
                <?php if(isManager()): ?>
                <a class="action-link danger" href="javascript:void(0)" onclick="deleteEstimate(<?=$e['id']?>,this)" title="Delete"><i class="fas fa-trash"></i>Delete</a>
                <?php endif; ?>
            </td>
          </tr>
          <?php endforeach; else: ?>
          <tr><td colspan="12" style="text-align:center;padding:50px;color:var(--text-muted);">No estimates yet.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>

    <!-- Pagination -->
    <?php if($totalPages > 1): 
        $queryParams = $_GET; unset($queryParams['page']);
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

<!-- ══ MODALS ══════════════════════════════════════════════════════ -->

<div id="bankModal" class="modal-backdrop-crm" style="display:none; z-index: 9999;">
  <div class="modal-box-crm" style="width:450px;">
    <div class="modal-head-crm"><h4><i class="fas fa-university"></i> Bank Settings</h4><button class="modal-close-btn" onclick="closeModal('bankModal')"><i class="fas fa-times"></i></button></div>
    <div class="modal-body-crm">
      <div class="form-grid-1">
        <div><label class="crm-label">Bank Name</label><input type="text" id="setBankName" class="crm-input" value="<?=htmlspecialchars($dbSettings['bank_name'])?>"></div>
        <div><label class="crm-label">Account Name</label><input type="text" id="setAccName" class="crm-input" value="<?=htmlspecialchars($dbSettings['acc_name'])?>"></div>
        <div><label class="crm-label">Account Number</label><input type="text" id="setAccNo" class="crm-input" value="<?=htmlspecialchars($dbSettings['acc_no'])?>"></div>
        <div><label class="crm-label">IFSC Code</label><input type="text" id="setIfsc" class="crm-input" value="<?=htmlspecialchars($dbSettings['ifsc'])?>"></div>
        <div><label class="crm-label">UPI ID (For QR Code)</label><input type="text" id="setUpi" class="crm-input" value="<?=htmlspecialchars($dbSettings['upi'])?>"></div>
      </div>
    </div>
    <div class="modal-foot-crm"><button class="btn-outline-crm" onclick="closeModal('bankModal')">Cancel</button><button class="btn-accent-crm" id="btnSaveBank" onclick="saveBankSettings()"><i class="fas fa-save"></i> Save</button></div>
  </div>
</div>

<div id="estModal" class="modal-backdrop-crm" style="display:none; z-index: 9999;">
  <div class="modal-box-crm" style="width:750px;">
    <div class="modal-head-crm"><h4 id="estModalTitle">New Quotation</h4><button class="modal-close-btn" onclick="closeModal('estModal')"><i class="fas fa-times"></i></button></div>
    <div class="modal-body-crm" style="max-height:75vh; overflow-y:auto;">
      <div class="form-grid-2">
        <input type="hidden" id="eId">
        <div><label class="crm-label">Customer Name *</label><input type="text" id="eCust" class="crm-input"></div>
        <div><label class="crm-label">Mobile Number</label><input type="text" id="eMobile" class="crm-input"></div>
        <div><label class="crm-label">Email</label><input type="email" id="eEmail" class="crm-input"></div>
        <div><label class="crm-label">Website</label><input type="text" id="eWebsite" class="crm-input"></div>
        <div><label class="crm-label">Estimate Type</label>
          <select id="eType" class="crm-input crm-select"><option value="">Select Type</option><option value="Package">Package</option><option value="Safari">Safari</option><option value="Hotel">Hotel</option><option value="Cab">Cab</option><option value="Tour">Tour</option><option value="Add-on">Add On</option></select>
        </div>
        <div><label class="crm-label">Destination</label><input type="text" id="eDest" class="crm-input"></div>
        <div><label class="crm-label">Valid Till</label><input type="date" id="eValid" class="crm-input"></div>
        <div><label class="crm-label">Lead ID (optional)</label><input type="number" id="eLeadId" class="crm-input"></div>
        <div class="col-span-2"><label class="crm-label">Package / Tour Name</label><input type="text" id="ePkg" class="crm-input"></div>
        <div><label class="crm-label">Base Amount (₹) *</label><input type="number" id="eAmount" class="crm-input" oninput="calcTotal()"></div>
        <div><label class="crm-label">Tax / GST (%)</label><select id="eGst" class="crm-input crm-select" onchange="calcTotal()"><option value="0">0%</option><option value="5">5%</option><option value="12">12%</option><option value="18">18%</option></select></div>
        <div class="col-span-2" style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; padding:12px 20px; display:flex; justify-content:space-between; align-items:center;">
            <div><div style="font-size:11px; color:#64748b; font-weight:600;">GST Amount</div><div id="dispGstAmt" style="font-size:15px; font-weight:700;">₹0</div></div>
            <div style="text-align:right;"><div style="font-size:11px; color:#0f172a; font-weight:600;">Grand Total</div><div id="dispGrandTotal" style="font-size:22px; font-weight:800; color:#1a5c3a;">₹0</div></div>
        </div>
        <div class="col-span-2"><label class="crm-label">Details / Itinerary</label><textarea id="eDetails" class="crm-input" style="height:90px;"></textarea></div>
        <div><label class="crm-label">Assigned To</label><select id="eAssign" class="crm-input crm-select"><option value="">System/Unassigned</option><?php foreach($allUsers as $u): ?><option value="<?=$u['id']?>"><?=htmlspecialchars($u['name'])?></option><?php endforeach; ?></select></div>
        <div><label class="crm-label">Payment Status</label><select id="ePayStat" class="crm-input crm-select"><option value="Unpaid">Unpaid</option><option value="Partially Paid">Partially Paid</option><option value="Paid">Paid</option></select></div>
        <div><label class="crm-label">Status</label><select id="eStatus" class="crm-input crm-select"><option>Draft</option><option>Sent</option><option>Approved</option><option>Rejected</option></select></div>
      </div>
    </div>
    <div class="modal-foot-crm"><button class="btn-outline-crm" onclick="closeModal('estModal')">Cancel</button><button class="btn-accent-crm" id="estSaveBtn" onclick="saveEstimate()"><i class="fas fa-save"></i> Save</button></div>
  </div>
</div>

<div id="viewEstModal" class="modal-backdrop-crm" style="display:none; z-index: 9999;">
  <div class="modal-box-crm" style="width:900px; max-height:90vh; overflow-y:auto; background:#f3f4f6;">
    <div class="modal-head-crm" style="background:#fff;">
      <h4><i class="fas fa-file-invoice"></i> Quotation Preview</h4>
      <div><button class="btn-outline-crm btn-sm" onclick="printQuote()"><i class="fas fa-print"></i> Print / Download</button><button class="modal-close-btn" style="margin-left:10px;" onclick="closeModal('viewEstModal')"><i class="fas fa-times"></i></button></div>
    </div>
    <div class="modal-body-crm" id="quotePrintArea" style="padding: 20px;"></div>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

<!-- SCRIPTS -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<script>
const BANK_SETTINGS = {
    bankName: `<?=addslashes($dbSettings['bank_name'])?>`, 
    accName: `<?=addslashes($dbSettings['acc_name'])?>`,
    accNo: `<?=addslashes($dbSettings['acc_no'])?>`, 
    ifsc: `<?=addslashes($dbSettings['ifsc'])?>`, 
    upi: `<?=addslashes($dbSettings['upi'])?>`
};

function openBankSettingsModal() { openModal('bankModal'); }

async function saveBankSettings() {
  var btn = document.getElementById('btnSaveBank'); 
  btn.disabled = true; 
  btn.innerHTML = 'Saving...';
  var fd = new FormData();
  fd.append('action', 'save_bank_settings'); 
  fd.append('bank_name', document.getElementById('setBankName').value);
  fd.append('acc_name', document.getElementById('setAccName').value); 
  fd.append('acc_no', document.getElementById('setAccNo').value);
  fd.append('ifsc', document.getElementById('setIfsc').value); 
  fd.append('upi', document.getElementById('setUpi').value);
  var res = await crmFetch('action.php', {body: fd});
  if(res.success) { showToast(res.message, 'success'); setTimeout(() => location.reload(), 800); } 
  else { showToast(res.message, 'danger'); btn.disabled = false; btn.innerHTML = '<i class="fas fa-save"></i> Save'; }
}

async function generateQuoteLink(id) {
    let res = await crmFetch('action.php', { body: new URLSearchParams({ action: 'generate_quote_link', estimate_id: id }) });
    if (res.success) {
        Swal.fire({
            title: "✅ Link Generated!",
            html: `<p style="margin-bottom:15px;">Share this link with customer:</p>
                   <div style="background:#f0f0f0; padding:15px; border-radius:6px; margin-bottom:15px; word-break:break-all;">
                   <small style="color:#0277bd; font-weight:bold;">${res.link}</small></div>`,
            icon: "success",
            confirmButtonText: "Copy Link"
        }).then((result) => {
            if(result.isConfirmed) {
                navigator.clipboard.writeText(res.link);
                showToast("Link copied!", "success");
            }
        });
    } else { Swal.fire("Error", res.message, "error"); }
}

function calcTotal() {
  let base = parseFloat(document.getElementById('eAmount').value) || 0;
  let gst = parseInt(document.getElementById('eGst').value) || 0;
  let gstAmt = (base * gst) / 100;
  let grandTotal = base + gstAmt;
  
  document.getElementById('dispGstAmt').innerText = '₹' + gstAmt.toLocaleString('en-IN');
  document.getElementById('dispGrandTotal').innerText = '₹' + grandTotal.toLocaleString('en-IN');
}

function openAddEstimate() {
  document.getElementById('eId').value=''; 
  document.getElementById('eCust').value=''; 
  document.getElementById('eMobile').value=''; 
  document.getElementById('eEmail').value=''; 
  document.getElementById('eWebsite').value=''; 
  document.getElementById('eType').value=''; 
  document.getElementById('eDest').value=''; 
  document.getElementById('eLeadId').value=''; 
  document.getElementById('eValid').value=''; 
  document.getElementById('ePkg').value=''; 
  document.getElementById('eAmount').value=''; 
  document.getElementById('eGst').value='0'; 
  document.getElementById('eDetails').value=''; 
  document.getElementById('ePayStat').value='Unpaid'; 
  document.getElementById('eAssign').value=''; 
  document.getElementById('eStatus').value='Draft';
  document.getElementById('estModalTitle').innerText='New Quotation';
  calcTotal(); 
  openModal('estModal');
}

function editEstimate(e) {
  document.getElementById('eId').value=e.id; 
  document.getElementById('eCust').value=e.customer_name||''; 
  document.getElementById('eMobile').value=e.mobile||''; 
  document.getElementById('eEmail').value=e.email||''; 
  document.getElementById('eWebsite').value=e.website||''; 
  document.getElementById('eType').value=e.estimate_type||''; 
  document.getElementById('eDest').value=e.destination||''; 
  document.getElementById('eValid').value=e.valid_till||''; 
  document.getElementById('eLeadId').value=e.lead_id||''; 
  document.getElementById('ePkg').value=e.package||''; 
  document.getElementById('eAmount').value=e.amount||''; 
  document.getElementById('eGst').value=e.gst||0; 
  document.getElementById('eDetails').value=e.details||''; 
  document.getElementById('ePayStat').value=e.payment_status||'Unpaid'; 
  document.getElementById('eAssign').value=e.assigned_to||''; 
  document.getElementById('eStatus').value=e.status||'Draft';
  document.getElementById('estModalTitle').innerText='Edit Quotation - #' + e.estimate_no;
  calcTotal(); 
  openModal('estModal');
}

async function saveEstimate() {
  var cust = document.getElementById('eCust').value.trim(), 
      amount = document.getElementById('eAmount').value;
  if (!cust || !amount) { showToast('Customer name and amount required', 'danger'); return; }
  var btn = document.getElementById('estSaveBtn'); 
  btn.disabled = true; 
  btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Saving...';
  var fd = new FormData(); 
  var eid = document.getElementById('eId').value;
  fd.append('action', eid ? 'edit_estimate' : 'add_estimate'); 
  if(eid) fd.append('estimate_id', eid);
  fd.append('customer_name', cust); 
  fd.append('mobile', document.getElementById('eMobile').value); 
  fd.append('email', document.getElementById('eEmail').value); 
  fd.append('website', document.getElementById('eWebsite').value); 
  fd.append('estimate_type', document.getElementById('eType').value); 
  fd.append('destination', document.getElementById('eDest').value); 
  fd.append('lead_id', document.getElementById('eLeadId').value); 
  fd.append('valid_till', document.getElementById('eValid').value); 
  fd.append('package', document.getElementById('ePkg').value); 
  fd.append('amount', amount); 
  fd.append('gst', document.getElementById('eGst').value); 
  fd.append('details', document.getElementById('eDetails').value); 
  fd.append('payment_status', document.getElementById('ePayStat').value); 
  fd.append('assigned_to', document.getElementById('eAssign').value); 
  fd.append('status', document.getElementById('eStatus').value);
  var res = await crmFetch('action.php', {body: fd});
  if (res.success) { showToast(res.message, 'success'); setTimeout(() => location.reload(), 800); } 
  else { showToast(res.message, 'danger'); btn.disabled=false; btn.innerHTML='<i class="fas fa-save"></i> Save'; }
}

async function quickStatusUpdate(id, status) { 
  var fd = new URLSearchParams({action:'change_status', estimate_id:id, status:status}); 
  var res = await crmFetch("action.php", {body: fd}); 
  if(res.success) showToast("Status updated", "success"); 
}

async function quickPaymentUpdate(id, status) { 
  var fd = new URLSearchParams({action:'change_payment_status', estimate_id:id, payment_status:status}); 
  var res = await crmFetch("action.php", {body: fd}); 
  if(res.success) showToast("Payment updated", "success"); 
}

async function convertToBooking(id) { 
  if(!confirm("Convert to Booking?")) return; 
  var res = await crmFetch("action.php", {body: new URLSearchParams({action:'convert_booking', estimate_id:id})}); 
  if(res.success) { showToast(res.message, "success"); setTimeout(() => location.href = '../bookings/index.php', 1000); } 
  else { showToast(res.message, "danger"); } 
}

async function deleteEstimate(id, btn) { 
  if (!crmConfirm('Delete this estimate?')) return; 
  var res = await crmFetch('action.php',{body: new FormData().append('action','delete_estimate').append('estimate_id',id)}); 
  if (res.success) location.reload(); 
}

function esc(s){ return String(s||'').replace(/</g,'&lt;').replace(/>/g,'&gt;'); }

function prepareQuoteHTML(e) {
  var base = parseFloat(e.amount)||0; 
  var gstRate = parseInt(e.gst)||0; 
  var gstAmt = (base * gstRate) / 100;
  var grandTotal = base + gstAmt;
  
  var detailsHtml = e.details ? e.details.replace(/\n/g, '<br>') : 'As discussed on call.';
  var validHtml = e.valid_till ? new Date(e.valid_till).toLocaleDateString('en-IN') : 'N/A';
  var dateHtml = new Date(e.created_at).toLocaleDateString('en-IN');
  var bBankName = BANK_SETTINGS.bankName || 'Not Set'; 
  var bAccName = BANK_SETTINGS.accName || 'Not Set'; 
  var bAccNo = BANK_SETTINGS.accNo || 'Not Set'; 
  var bIfsc = BANK_SETTINGS.ifsc || 'Not Set'; 
  var bUpi = BANK_SETTINGS.upi || '';
  
  var qrCodeHtml = '';
  if (bUpi && bUpi !== '') {
      var upiUrl = "upi://pay?pa=" + bUpi + "&pn=" + encodeURIComponent(bAccName);
      qrCodeHtml = `<div style="text-align:center; border-left:2px dashed #e5e7eb; padding-left:20px;"><strong style="font-size:12px; display:block; margin-bottom:5px; color:#555;">Scan to Pay</strong><img src="https://api.qrserver.com/v1/create-qr-code/?size=100x100&data=${encodeURIComponent(upiUrl)}" style="width:90px; height:90px; border-radius:4px;"></div>`;
  }

  return `
    <div style="font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; color: #334155; padding: 30px; background: #ffffff; border-radius: 8px; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);">
      
      <div style="display: flex; justify-content: space-between; align-items: flex-start; border-bottom: 3px solid #16a34a; padding-bottom: 20px; margin-bottom: 25px;">
        <div>
          <h1 style="margin: 0; color: #16a34a; font-size: 28px; font-weight: 800;">JUNGLE SAFARI BHARAT</h1>
          <div style="font-size: 13px; color: #64748b; margin-top: 4px; font-weight: 500;">Your Trusted Wildlife Travel Partner</div>
          <div style="font-size: 13px; color: #475569; margin-top: 8px;"><i class="fas fa-phone"></i> +91 98765 43210</div>
          <div style="font-size: 13px; color: #475569; margin-top: 2px;"><i class="fas fa-globe"></i> junglesafaribharat.com</div>
        </div>
        <div style="text-align: right;">
          <h2 style="margin: 0; color: #0f172a; font-size: 32px; font-weight: 900;">QUOTATION</h2>
          <div style="margin-top: 10px; font-size: 14px;"><strong>No:</strong> #${esc(e.estimate_no)}</div>
          <div style="margin-top: 4px; font-size: 14px;"><strong>Date:</strong> ${dateHtml}</div>
          <div style="margin-top: 4px; font-size: 14px; color: #dc2626;"><strong>Valid Till:</strong> ${validHtml}</div>
        </div>
      </div>

      <div style="background: #f8fafc; padding: 15px 20px; border-radius: 6px; border-left: 4px solid #3b82f6; margin-bottom: 30px;">
        <div style="font-size: 11px; color: #64748b; text-transform: uppercase; font-weight: 700; margin-bottom: 5px;">Prepared For</div>
        <div style="font-size: 18px; font-weight: 700; color: #0f172a;">${esc(e.customer_name)}</div>
        <div style="font-size: 14px; color: #475569; margin-top: 4px;">Phone: ${esc(e.mobile || 'N/A')}</div>
        ${e.email ? `<div style="font-size: 14px; color: #475569; margin-top: 2px;">Email: ${esc(e.email)}</div>` : ''}
      </div>

      <div style="margin-bottom: 30px;">
        <div style="background: #1e293b; color: #ffffff; padding: 10px 15px; font-size: 14px; font-weight: 600; border-radius: 4px 4px 0 0;">Package Details & Itinerary</div>
        <div style="border: 1px solid #e2e8f0; border-top: none; padding: 20px; border-radius: 0 0 4px 4px;">
          <h4 style="margin: 0 0 10px 0; color: #0f172a; font-size: 16px;">${esc(e.package || 'Custom Tour Package')}</h4>
          <div style="font-size: 14px; line-height: 1.7; color: #475569;">${detailsHtml}</div>
        </div>
      </div>

      <table style="width: 100%; border-collapse: collapse; margin-bottom: 30px;">
        <tr>
            <td style="text-align: right; padding: 10px 15px; color: #64748b; border-top: 1px solid #e2e8f0;">Subtotal:</td>
            <td style="text-align: right; padding: 10px 15px; font-weight: 600; font-size: 16px; width: 150px; border-top: 1px solid #e2e8f0;">₹${base.toLocaleString('en-IN')}</td>
        </tr>
        <tr>
            <td style="text-align: right; padding: 10px 15px; color: #64748b;">GST (${gstRate}%):</td>
            <td style="text-align: right; padding: 10px 15px; font-weight: 600; font-size: 16px;">+ ₹${gstAmt.toLocaleString('en-IN')}</td>
        </tr>
        <tr style="background: #f0fdf4;">
            <td style="text-align: right; padding: 15px; color: #166534; font-size: 16px; font-weight: 700;">GRAND TOTAL:</td>
            <td style="text-align: right; padding: 15px; font-weight: 900; font-size: 22px; color: #16a34a;">₹${grandTotal.toLocaleString('en-IN')}</td>
        </tr>
      </table>

      <div style="display: flex; justify-content: space-between; align-items: center; background: #fafafa; border: 1px solid #e5e7eb; padding: 20px; border-radius: 6px;">
        <div style="flex: 1;">
          <strong style="font-size: 12px; color: #64748b; text-transform: uppercase;">Bank Account Details</strong>
          <table style="width:100%; font-size:13px; color:#334155; margin-top:8px; border-collapse:collapse;">
            <tr><td style="padding:6px 0; width:100px; font-weight:600;">Bank Name:</td><td style="font-weight:600;">${esc(bBankName)}</td></tr>
            <tr><td style="padding:6px 0; font-weight:600;">Account Name:</td><td style="font-weight:600;">${esc(bAccName)}</td></tr>
            <tr><td style="padding:6px 0; font-weight:600;">Account No:</td><td style="font-weight:600;">${esc(bAccNo)}</td></tr>
            <tr><td style="padding:6px 0; font-weight:600;">IFSC Code:</td><td style="font-weight:600;">${esc(bIfsc)}</td></tr>
            ${bUpi ? `<tr><td style="padding:6px 0; font-weight:600;">UPI ID:</td><td style="font-weight:700; color:#0284c7;">${esc(bUpi)}</td></tr>` : ''}
          </table>
        </div>
        ${qrCodeHtml}
      </div>

      <div style="margin-top: 30px; padding-top: 20px; border-top: 1px solid #e2e8f0; text-align: center; font-size: 12px; color: #64748b;">
        <p style="margin: 0;">Thank you for choosing Jungle Safari Bharat!</p>
      </div>
    </div>
  `;
}

function viewEstimate(e) {
  document.getElementById('quotePrintArea').innerHTML = prepareQuoteHTML(e);
  openModal('viewEstModal');
}

function viewEstimateAndPrint(e) {
  document.getElementById('quotePrintArea').innerHTML = prepareQuoteHTML(e);
  setTimeout(() => printQuote(), 300);
}

function printQuote() {
  var printContents = document.getElementById('quotePrintArea').innerHTML;
  var printWin = window.open('', '', 'width=900,height=1000');
  printWin.document.write(`
    <html>
    <head>
      <title>Jungle Safari Quotation</title>
      <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { 
          font-family: 'Segoe UI', Arial, sans-serif; 
          padding: 20px; 
          background: #fff;
          -webkit-print-color-adjust: exact;
          print-color-adjust: exact;
        }
        @media print { 
          @page { margin: 0.5cm; }
          body { padding: 10px; }
        }
      </style>
    </head>
    <body>${printContents}</body>
    </html>
  `);
  printWin.document.close();
  printWin.focus();
  setTimeout(() => { 
    printWin.print(); 
    printWin.close(); 
  }, 500);
}
</script>