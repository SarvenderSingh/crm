<?php
/**
 * customers/index.php — Advanced Customer Management (VIP 360°)
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth_guard.php';
requireLogin();

$pageTitle  = 'Customers';
$activePage = 'customers';
$pdo = db();

$search = trim($_GET['search'] ?? '');
$perPage = 25;
$page    = max(1,(int)($_GET['page']??1));
$offset  = ($page-1)*$perPage;

$where = '1=1'; $params =[];
if ($search) {
    $where  = "(c.name LIKE ? OR c.mobile LIKE ? OR c.email LIKE ? OR c.city LIKE ?)";
    $params =["%$search%","%$search%","%$search%","%$search%"];
}

$tc = $pdo->prepare("SELECT COUNT(*) FROM customers c WHERE $where");
$tc->execute($params);
$totalCount = (int)$tc->fetchColumn();
$totalPages = max(1,ceil($totalCount/$perPage));

$stmt = $pdo->prepare("
    SELECT c.*,
           (SELECT COUNT(*) FROM bookings b WHERE b.customer_id=c.id) as booking_count,
           (SELECT COALESCE(SUM(total_amount),0) FROM bookings b WHERE b.customer_id=c.id) as total_spent
    FROM customers c WHERE $where
    ORDER BY c.created_at DESC
    LIMIT $perPage OFFSET $offset
");
$stmt->execute($params);
$customers = $stmt->fetchAll();

// Stats
$totalCust  = $pdo->query("SELECT COUNT(*) FROM customers")->fetchColumn();
$newMonth   = $pdo->query("SELECT COUNT(*) FROM customers WHERE MONTH(created_at)=MONTH(NOW()) AND YEAR(created_at)=YEAR(NOW())")->fetchColumn();
$totalRev   = $pdo->query("SELECT COALESCE(SUM(total_amount),0) FROM bookings")->fetchColumn();

// Check Today's Birthdays
$bdayCount = $pdo->query("SELECT COUNT(*) FROM customers WHERE MONTH(dob)=MONTH(CURDATE()) AND DAY(dob)=DAY(CURDATE())")->fetchColumn();

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<!-- Tabs CSS for 360 View -->
<style>
  .crm-tabs { display: flex; border-bottom: 2px solid var(--border); margin-bottom: 15px; }
  .crm-tab { padding: 10px 20px; cursor: pointer; border-bottom: 3px solid transparent; font-weight: 600; color: var(--text-muted); margin-bottom: -2px; transition: 0.3s; }
  .crm-tab.active { border-bottom-color: var(--primary); color: var(--primary-dark); }
  .crm-tab:hover { color: var(--primary); }
  .crm-tab-content { display: none; }
  .crm-tab-content.active { display: block; }
</style>

<!-- Stats -->
<div class="stat-grid" style="grid-template-columns:repeat(4,1fr);margin-bottom:24px;">
  <div class="stat-card">
    <div class="stat-icon" style="background:#e8f5e9;color:#2e7d32;"><i class="fas fa-users"></i></div>
    <div><div class="stat-val"><?=number_format($totalCust)?></div><div class="stat-label">Total Customers</div></div>
  </div>
  <div class="stat-card">
    <div class="stat-icon" style="background:#e3f2fd;color:#0277bd;"><i class="fas fa-user-plus"></i></div>
    <div><div class="stat-val"><?=$newMonth?></div><div class="stat-label">New This Month</div></div>
  </div>
  <div class="stat-card">
    <div class="stat-icon" style="background:#fff8e1;color:#e65100;"><i class="fas fa-rupee-sign"></i></div>
    <div><div class="stat-val">₹<?=number_format($totalRev)?></div><div class="stat-label">Total Revenue</div></div>
  </div>
  <div class="stat-card">
    <div class="stat-icon" style="background:#fce4ec;color:#c62828;"><i class="fas fa-birthday-cake"></i></div>
    <div><div class="stat-val"><?=$bdayCount?></div><div class="stat-label">Birthdays Today</div></div>
  </div>
</div>

<!-- Action Bar -->
<div class="action-bar">
  <form method="GET" style="display:flex;gap:8px;align-items:center;flex:1;max-width:400px;">
    <div class="topbar-search" style="flex:1;"><i class="fas fa-search"></i><input type="text" name="search" value="<?=htmlspecialchars($search)?>" placeholder="Search name, mobile, city..."></div>
    <button type="submit" class="btn-primary-crm btn-sm">Search</button>
    <?php if($search): ?><a href="index.php" class="btn-outline-crm btn-sm">✕ Clear</a><?php endif; ?>
  </form>
  <button class="btn-outline-crm" onclick="exportTableCSV('custTable','customers.csv')"><i class="fas fa-download"></i> Export</button>
  <button class="btn-accent-crm" onclick="openAddCustomer()"><i class="fas fa-plus"></i> Add Customer</button>
</div>

<!-- Table Card -->
<div class="crm-card">
  <div class="crm-card-header">
    <h3><i class="fas fa-users text-primary-crm me-2"></i>Customer Directory</h3>
    <span style="font-size:12px;color:var(--text-muted);background:var(--bg);padding:3px 10px;border-radius:20px;font-weight:600;"><?=number_format($totalCount)?> customers</span>
  </div>
  <div class="crm-card-body" style="padding-top:10px;">
    <div class="crm-table-wrap">
      <table class="crm-table" id="custTable">
        <thead>
          <tr><th>#</th><th>Customer</th><th>Mobile</th><th>Email</th><th>City / State</th><th>Bookings</th><th>Total Spent</th><th>Joined</th><th>Actions</th></tr>
        </thead>
        <tbody>
          <?php if($customers): foreach($customers as $c):
            $avColors=['#1a5c3a','#0277bd','#e65100','#c62828','#7b1fa2','#00838f','#ad1457'];
            $avColor=$avColors[abs(crc32($c['name']))%count($avColors)];
            $initials=implode('',array_map(fn($n)=>strtoupper($n[0]),array_slice(explode(' ',$c['name']),0,2)));
            
            // Tag Badge Logic
            $tag = $c['customer_tag'] ?? 'Regular';
            $tColors =['VIP'=>'#ca8a04;background:#fef08a','Corporate'=>'#7e22ce;background:#f3e8ff','B2B'=>'#0369a1;background:#e0f2fe','Blacklisted'=>'#b91c1c;background:#fee2e2','Regular'=>'#64748b;background:#f1f5f9'];
            $tColor = $tColors[$tag] ?? $tColors['Regular'];

            // WhatsApp Logic
            $waNum = preg_replace('/\D/', '', $c['mobile']);
            if(strlen($waNum) == 10) $waNum = '91'.$waNum;
            if(strpos($waNum, '9191') === 0) $waNum = substr($waNum, 2);
            $waText = urlencode("Hello ".$c['name'].", ");
          ?>
          <tr>
            <td class="text-primary-crm fw-700">#<?=$c['id']?></td>
            <td>
              <div class="user-cell">
                <div class="avatar-sm" style="background:<?=$avColor?>;font-size:11px;"><?=$initials?></div>
                <div>
                  <div style="font-weight:600;"><?=htmlspecialchars($c['name'])?></div>
                  <span style="font-size:10px; font-weight:700; padding:1px 6px; border-radius:10px; <?=$tColor?>; display:inline-block; margin-top:2px;"><?=$tag?></span>
                </div>
              </div>
            </td>
            <td>
                <?=htmlspecialchars($c['mobile'])?>
                <a href="https://wa.me/<?=$waNum?>?text=<?=$waText?>" target="_blank" style="color:#25D366; font-size:15px; text-decoration:none; margin-left:5px;" title="WhatsApp Customer"><i class="fab fa-whatsapp"></i></a>
            </td>
            <td style="font-size:12px;"><?=htmlspecialchars($c['email']??'—')?></td>
            <td><?=htmlspecialchars(trim(($c['city']??'').', '.($c['state']??''),', '))?:' —'?></td>
            <td><a href="../bookings/index.php?customer_id=<?=$c['id']?>" style="font-weight:700;color:var(--primary);"><?=$c['booking_count']?> booking<?=$c['booking_count']!=1?'s':''?></a></td>
            <td style="font-weight:700; color:var(--success);">₹<?=number_format($c['total_spent'])?></td>
            <td style="font-size:12px;color:var(--text-muted);"><?=date('d M Y',strtotime($c['created_at']))?></td>
            <td>
              <div class="action-cell">
                <button class="btn-icon btn-icon-view" onclick="viewCustomer(<?=$c['id']?>)" title="View 360 Profile"><i class="fas fa-id-card"></i></button>
                <button class="btn-icon btn-icon-edit" onclick='editCustomer(<?=json_encode($c,ENT_QUOTES)?>)' title="Edit"><i class="fas fa-edit"></i></button>
                <?php if(isManager()): ?>
                <button class="btn-icon btn-icon-del" onclick="deleteCustomer(<?=$c['id']?>, this)" title="Delete"><i class="fas fa-trash"></i></button>
                <?php endif; ?>
              </div>
            </td>
          </tr>
          <?php endforeach; else: ?>
          <tr><td colspan="10" style="text-align:center;padding:50px;color:var(--text-muted);">No customers yet.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- ADD / EDIT CUSTOMER MODAL -->
<div id="custModal" class="modal-backdrop-crm" style="display:none;">
  <div class="modal-box-crm" style="width:700px;">
    <div class="modal-head-crm">
      <h4 id="custModalTitle">Add New Customer</h4>
      <button class="modal-close-btn" onclick="closeModal('custModal')"><i class="fas fa-times"></i></button>
    </div>
    <form id="custForm" onsubmit="return false;">
      <div class="modal-body-crm" style="max-height:70vh; overflow-y:auto;">
        <input type="hidden" id="cId" value="">
        <input type="hidden" id="cOldDoc" value="">
        <div class="form-grid-2">
          <!-- Basic Info -->
          <div class="col-span-2"><h5 style="font-size:14px; border-bottom:1px solid #eee; padding-bottom:5px;">Personal Details</h5></div>
          <div><label class="crm-label">Full Name *</label><input type="text" id="cName" class="crm-input" required></div>
          <div><label class="crm-label">Mobile *</label><input type="text" id="cMobile" class="crm-input" required></div>
          <div><label class="crm-label">Email</label><input type="email" id="cEmail" class="crm-input"></div>
          <div><label class="crm-label">Customer Tag</label>
            <select id="cTag" class="crm-input crm-select">
              <option>Regular</option><option>VIP</option><option>Corporate</option><option>B2B</option><option>Blacklisted</option>
            </select>
          </div>
          <div><label class="crm-label">Date of Birth</label><input type="date" id="cDob" class="crm-input"></div>
          <div><label class="crm-label">Anniversary</label><input type="date" id="cAnni" class="crm-input"></div>

          <!-- Location -->
          <div class="col-span-2"><h5 style="font-size:14px; border-bottom:1px solid #eee; padding-bottom:5px; margin-top:10px;">Location Details</h5></div>
          <div><label class="crm-label">City</label><input type="text" id="cCity" class="crm-input"></div>
          <div><label class="crm-label">State</label><input type="text" id="cState" class="crm-input"></div>
          <div class="col-span-2"><label class="crm-label">Full Address</label><textarea id="cAddress" class="crm-input"></textarea></div>

          <!-- KYC / ID Proof -->
          <div class="col-span-2"><h5 style="font-size:14px; border-bottom:1px solid #eee; padding-bottom:5px; margin-top:10px;">KYC / ID Documents</h5></div>
          <div><label class="crm-label">ID Proof Type</label>
            <select id="cIdProof" class="crm-input crm-select">
              <option value="">None</option><option>Aadhaar</option><option>PAN</option><option>Passport</option><option>Driving License</option>
            </select>
          </div>
          <div><label class="crm-label">ID Number</label><input type="text" id="cIdNum" class="crm-input" placeholder="XXXX XXXX XXXX"></div>
          <div class="col-span-2">
            <label class="crm-label">Upload ID Document (JPG, PNG, PDF)</label>
            <input type="file" id="cIdDoc" class="crm-input" accept=".jpg,.jpeg,.png,.pdf">
            <div id="cDocLink" style="font-size:12px; margin-top:5px; font-weight:bold;"></div>
          </div>
        </div>
      </div>
      <div class="modal-foot-crm">
        <button type="button" class="btn-outline-crm" onclick="closeModal('custModal')">Cancel</button>
        <button type="button" class="btn-accent-crm" id="custSaveBtn" onclick="saveCustomer()"><i class="fas fa-save"></i> Save</button>
      </div>
    </form>
  </div>
</div>

<!-- VIEW CUSTOMER 360 MODAL -->
<div id="viewCustModal" class="modal-backdrop-crm" style="display:none;">
  <div class="modal-box-crm" style="width:650px;">
    <div class="modal-head-crm"><h4>Customer 360° Profile</h4><button class="modal-close-btn" onclick="closeModal('viewCustModal')"><i class="fas fa-times"></i></button></div>
    
    <div class="crm-tabs">
        <div class="crm-tab active" onclick="switchTab('tabProfile', this)">Profile & KYC</div>
        <div class="crm-tab" onclick="switchTab('tabBookings', this)">Booking History</div>
    </div>

    <div class="modal-body-crm" style="padding-top:0;">
        <div id="tabProfile" class="crm-tab-content active">
            <div id="profileContent"><div style="text-align:center;padding:30px;"><i class="fas fa-spinner fa-spin fa-2x"></i></div></div>
        </div>
        <div id="tabBookings" class="crm-tab-content">
            <div id="bookingsContent"></div>
        </div>
    </div>
  </div>
</div>

<?php
$extraJS = "
function switchTab(tabId, el) {
    document.querySelectorAll('.crm-tab').forEach(t => t.classList.remove('active'));
    document.querySelectorAll('.crm-tab-content').forEach(c => c.classList.remove('active'));
    el.classList.add('active');
    document.getElementById(tabId).classList.add('active');
}

function openAddCustomer() {
  document.getElementById('custForm').reset();
  document.getElementById('cId').value = '';
  document.getElementById('cOldDoc').value = '';
  document.getElementById('cDocLink').innerHTML = '';
  document.getElementById('custModalTitle').textContent = 'Add New VIP Customer';
  openModal('custModal');
}

function editCustomer(c) {
  document.getElementById('cId').value        = c.id;
  document.getElementById('cName').value      = c.name || '';
  document.getElementById('cMobile').value    = c.mobile || '';
  document.getElementById('cEmail').value     = c.email || '';
  document.getElementById('cTag').value       = c.customer_tag || 'Regular';
  document.getElementById('cDob').value       = c.dob || '';
  document.getElementById('cAnni').value      = c.anniversary || '';
  document.getElementById('cCity').value      = c.city || '';
  document.getElementById('cState').value     = c.state || '';
  document.getElementById('cIdProof').value   = c.id_proof || '';
  document.getElementById('cIdNum').value     = c.id_number || '';
  document.getElementById('cAddress').value   = c.address || '';
  document.getElementById('cOldDoc').value    = c.id_document || '';
  
  if(c.id_document) {
      document.getElementById('cDocLink').innerHTML = '<a href=\"../uploads/customers/' + c.id_document + '\" target=\"_blank\" style=\"color:var(--primary);\"><i class=\"fas fa-paperclip\"></i> View current uploaded Document</a>';
  } else {
      document.getElementById('cDocLink').innerHTML = 'No document uploaded yet.';
  }
  
  document.getElementById('custModalTitle').textContent = 'Edit Customer Profile';
  openModal('custModal');
}

async function saveCustomer() {
  var name = document.getElementById('cName').value.trim();
  var mobile = document.getElementById('cMobile').value.trim();
  if (!name || !mobile) { showToast('Name and Mobile are required', 'danger'); return; }

  var btn = document.getElementById('custSaveBtn');
  btn.disabled = true; btn.innerHTML = '<i class=\"fas fa-spinner fa-spin\"></i> Saving...';

  var fd = new FormData();
  var cid = document.getElementById('cId').value;
  fd.append('action', cid ? 'edit_customer' : 'add_customer');
  if(cid) fd.append('customer_id', cid);
  
  fd.append('name', name);
  fd.append('mobile', mobile);
  fd.append('email', document.getElementById('cEmail').value);
  fd.append('customer_tag', document.getElementById('cTag').value);
  fd.append('dob', document.getElementById('cDob').value);
  fd.append('anniversary', document.getElementById('cAnni').value);
  fd.append('city', document.getElementById('cCity').value);
  fd.append('state', document.getElementById('cState').value);
  fd.append('address', document.getElementById('cAddress').value);
  fd.append('id_proof', document.getElementById('cIdProof').value);
  fd.append('id_number', document.getElementById('cIdNum').value);
  fd.append('existing_doc', document.getElementById('cOldDoc').value);

  // Append File if selected
  var fileInput = document.getElementById('cIdDoc');
  if (fileInput.files.length > 0) {
      fd.append('id_document', fileInput.files[0]);
  }

  var res = await crmFetch('action.php', {body: fd});
  btn.disabled = false; btn.innerHTML = '<i class=\"fas fa-save\"></i> Save';

  if (res.success) {
    showToast(res.message, 'success');
    setTimeout(function() { location.reload(); }, 900);
  } else { showToast(res.message, 'danger'); }
}

async function viewCustomer(id) {
  openModal('viewCustModal');
  
  // Reset tabs
  document.querySelectorAll('.crm-tab')[0].click();

  var fd = new FormData(); fd.append('action','get'); fd.append('id', id);
  var res = await crmFetch('action.php', {body: fd});
  if (!res.success) { document.getElementById('profileContent').innerHTML = '<p class=\"text-danger\">Error loading customer.</p>'; return; }
  
  var c  = res.data;
  var bk = res.bookings;
  
  // Profile HTML
  var pHtml = `
    <div style=\"display:flex;align-items:center;gap:15px;margin-bottom:20px;padding-bottom:15px;border-bottom:1px solid #eee;\">
        <div class=\"avatar-sm\" style=\"width:60px;height:60px;font-size:20px;background:var(--primary);\">
            \${c.name.split(' ').slice(0,2).map(n=>n[0].toUpperCase()).join('')}
        </div>
        <div>
            <div style=\"font-size:20px;font-weight:800;color:var(--primary-dark);\">\${esc(c.name)}</div>
            <div style=\"font-size:13px;color:var(--text-muted);\">\${esc(c.mobile)} | \${esc(c.email||'No email')}</div>
            <div style=\"margin-top:5px; font-weight:bold; color:var(--primary);\"><i class=\"fas fa-tag\"></i> \${esc(c.customer_tag || 'Regular')}</div>
        </div>
    </div>
    <div style=\"display:grid;grid-template-columns:1fr 1fr;gap:15px;font-size:13px;\">
        <div><div class=\"crm-label\">City / State</div><div style=\"font-weight:600;\">\${esc(c.city||'—')}, \${esc(c.state||'—')}</div></div>
        <div><div class=\"crm-label\">Joined Date</div><div style=\"font-weight:600;\">\${new Date(c.created_at).toLocaleDateString('en-IN')}</div></div>
        <div><div class=\"crm-label\">Birthday</div><div style=\"font-weight:600;color:#c62828;\"><i class=\"fas fa-birthday-cake\"></i> \${c.dob ? new Date(c.dob).toLocaleDateString('en-IN') : '—'}</div></div>
        <div><div class=\"crm-label\">Anniversary</div><div style=\"font-weight:600;color:#e65100;\"><i class=\"fas fa-ring\"></i> \${c.anniversary ? new Date(c.anniversary).toLocaleDateString('en-IN') : '—'}</div></div>
    </div>
    <div style=\"margin-top:15px; padding:15px; background:#f8fafc; border-radius:8px; border:1px solid #e2e8f0;\">
        <h5 style=\"margin:0 0 10px 0;font-size:14px;\"><i class=\"fas fa-id-card\"></i> KYC Details</h5>
        <div style=\"display:grid;grid-template-columns:1fr 1fr;gap:10px;font-size:13px;\">
            <div><strong style=\"color:#64748b;\">Doc Type:</strong> <br>\${esc(c.id_proof||'Not Provided')}</div>
            <div><strong style=\"color:#64748b;\">Doc Number:</strong> <br>\${esc(c.id_number||'—')}</div>
        </div>
        \${c.id_document ? `<div style=\"margin-top:10px;\"><a href=\"../uploads/customers/\${c.id_document}\" target=\"_blank\" class=\"btn-outline-crm btn-sm\" style=\"background:#fff;\"><i class=\"fas fa-download\"></i> Download Uploaded Document</a></div>` : '<div style=\"margin-top:10px;font-size:12px;color:red;\">No document file uploaded.</div>'}
    </div>
  `;
  document.getElementById('profileContent').innerHTML = pHtml;

  // Bookings HTML
  var bHtml = '';
  if (bk.length) {
    bk.forEach(function(b) {
      bHtml += `
        <div style=\"background:#fff; border:1px solid #eee; border-left:4px solid var(--primary); border-radius:8px; padding:12px; margin-bottom:10px; font-size:13px; box-shadow:0 1px 3px rgba(0,0,0,0.05);\">
            <div style=\"display:flex; justify-content:space-between; margin-bottom:5px;\">
                <strong style=\"font-size:15px; color:var(--primary-dark);\">\${esc(b.package||'Tour Package')}</strong>
                <span class=\"badge-crm\" style=\"background:#e8f5e9;color:#2e7d32;\">\${esc(b.status)}</span>
            </div>
            <div style=\"color:var(--text-muted); margin-bottom:8px;\">
                <i class=\"fas fa-calendar-alt\"></i> Travel Date: \${b.travel_date ? new Date(b.travel_date).toLocaleDateString('en-IN') : '—'} | 
                Pax: \${(parseInt(b.adults)||0)+(parseInt(b.children)||0)}
            </div>
            <div style=\"display:flex; gap:15px; font-weight:bold;\">
                <span style=\"color:#475569;\">Total: ₹\${Number(b.total_amount||0).toLocaleString('en-IN')}</span>
                <span style=\"color:var(--success);\">Paid: ₹\${Number(b.paid_amount||0).toLocaleString('en-IN')}</span>
            </div>
        </div>`;
    });
  } else {
    bHtml = '<div style=\"text-align:center; padding:30px; color:#94a3b8;\"><i class=\"fas fa-box-open fa-2x mb-2\"></i><br>No bookings yet.</div>';
  }
  document.getElementById('bookingsContent').innerHTML = bHtml;
}

async function deleteCustomer(id, btn) {
  if (!crmConfirm('Delete this customer? Their bookings will remain.')) return;
  var fd = new FormData(); fd.append('action','delete_customer'); fd.append('customer_id',id);
  var res = await crmFetch('action.php',{body:fd});
  if (res.success) {
    showToast('Customer deleted','danger');
    var row = btn.closest('tr');
    if (row) row.remove();
  }
}
";
require_once __DIR__ . '/../includes/footer.php';
?>