<?php
/**
 * leads/index.php — Main Leads Management Page
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth_guard.php';
requireLogin();

$pageTitle  = 'Leads';
$activePage = 'leads';
$pdo        = db();

// ── NAYA: 40+ Status List from Reference ───────────────────────────
$leadStatuses =[
    'Generated', 'Contacted', 'Interested', 'Only Enquiry', 'Call back required', 'Fake Lead', 'Converted',
    'Booked from other agent', 'Price Issue', 'Wrong Number', 'Booked By GOVT',
    'Plan Not Confirm', 'Pipeline', 'Booking Slot Not Available', 'Zone Not Available',
    'Price Checking', 'Booking done with us', 'Voucher Generate', 'Busy', 'Not Interested',
    'Language Problem', 'Testing module', 'Duplicate Query', 'Duplicate', 'Query', 'Hot Lead', 'Cold Lead',
    'Very Hot Lead', 'Incoming Call not Available', 'Refunded', 'Delete this query',
    'Not responding', 'Plan Cancelled', 'Number Off', 'Plan Changed', 'Other National Park',
    'Just Searching', 'Dicy Guest', 'Website Direct', 'Package Sent', 'Package Operation',
    'CNP', 'Postponed', 'Foreigner', 'Assign to Other', 'Travel Agent Query'
];

$sources   = $pdo->query("SELECT * FROM lead_sources WHERE is_active=1 ORDER BY name")->fetchAll();
$allUsers  = $pdo->query("SELECT id, name, role_id FROM users WHERE status='active' ORDER BY name")->fetchAll();
$assigners = []; $assignees =[];
foreach ($allUsers as $u) {
    if ($u['role_id'] <= 2) { $assigners[] = $u; } 
    if ($u['role_id'] >= 2) { $assignees[] = $u; } 
}

$currUser = currentUserId();
$isManager = isManager();

// FOLLOW-UP LOGIC (Manager vs Employee)
if ($isManager) {
    $fuStmt = $pdo->query("
        SELECT id, name, mobile, follow_up_date 
        FROM leads 
        WHERE is_deleted = 0 
        AND follow_up_date IS NOT NULL 
        AND follow_up_date != '0000-00-00' 
        AND follow_up_date <= CURDATE() 
        AND status NOT IN ('Converted', 'Not Interested', 'Duplicate', 'Duplicate Query', 'Fake Lead') 
        ORDER BY follow_up_date ASC
    ");
    $myFollowUps = $fuStmt->fetchAll();
} else {
    $fuStmt = $pdo->prepare("
        SELECT id, name, mobile, follow_up_date 
        FROM leads 
        WHERE assigned_to = ? 
        AND is_deleted = 0 
        AND follow_up_date IS NOT NULL 
        AND follow_up_date != '0000-00-00' 
        AND follow_up_date <= CURDATE() 
        AND status NOT IN ('Converted', 'Not Interested', 'Duplicate', 'Duplicate Query', 'Fake Lead') 
        ORDER BY follow_up_date ASC
    ");
    $fuStmt->execute([$currUser]);
    $myFollowUps = $fuStmt->fetchAll();
}
$followUpsJson = json_encode($myFollowUps);
$leadStatusesJson = json_encode($leadStatuses);

require_once __DIR__ . '/../includes/header.php';
// DateRangePicker CSS
echo '<link rel="stylesheet" type="text/css" href="https://cdn.jsdelivr.net/npm/daterangepicker/daterangepicker.css" />';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<!-- ── Action Bar ────────────────────────────────────────────────── -->
<div class="action-bar">
  <button class="btn-outline-crm" onclick="downloadTemplate()"><i class="fas fa-download"></i> Template</button>
  <button class="btn-outline-crm" onclick="document.getElementById('csvFileInput').click()"><i class="fas fa-upload"></i> Import CSV</button>
  <input type="file" id="csvFileInput" accept=".csv" style="display:none" onchange="handleCSVUpload(event)">

  <?php if ($isManager): ?>
  <button class="btn-outline-crm" id="btnBulkAssign" onclick="openBulkAssign()" disabled><i class="fas fa-user-plus"></i> Bulk Assign</button>
  <?php endif; ?>

  <button class="btn-outline-crm" onclick="toggleFilters()">
    <i class="fas fa-filter"></i> Filters
    <span id="filterBadge" style="display:none;background:var(--accent);color:var(--primary-dark);border-radius:10px;font-size:10px;font-weight:800;padding:1px 6px;margin-left:4px;"></span>
  </button>
  
  <button class="btn-outline-crm" onclick="filterUnassigned()" style="color:#854d0e; background:#fef08a; border-color:#fde047;" title="Unassigned Leads">N/A</button>
  
  <button class="btn-outline-crm ms-auto" onclick="showReminders(true)" style="color:#b45309; border-color:#fcd34d; background:#fffbeb;">
    <i class="fas fa-bell"></i> Reminders 
    <span id="remBadge" style="background:#ef4444;color:#fff;padding:2px 6px;border-radius:10px;margin-left:5px;font-size:11px;font-weight:bold;display:none;">0</span>
  </button>

  <button class="btn-accent-crm ms-2" onclick="openLeadModal()"><i class="fas fa-plus"></i> Create New Lead</button>
</div>

<!-- ── Filters Panel ─────────────────────────────────────────────── -->
<div id="filtersPanel" class="filters-panel">
  <form id="filterForm" onsubmit="return false;">
    <div class="filters-grid">
      <!-- Added ID Filter while keeping Name/Mobile/Email -->
      <div><label class="crm-label">ID</label><input type="text" name="id" class="crm-input" placeholder="ID..."></div>
      <div><label class="crm-label">Customer Name</label><input type="text" name="name" class="crm-input" placeholder="Search name..."></div>
      <div><label class="crm-label">Mobile Number</label><input type="text" name="mobile" class="crm-input" placeholder="Mobile..."></div>
      <div><label class="crm-label">Email</label><input type="email" name="email" class="crm-input" placeholder="Email..."></div>
      
      <div><label class="crm-label">Lead Source</label>
        <select name="source_id" class="crm-input crm-select">
          <option value="">All Sources</option>
          <?php foreach ($sources as $s): ?><option value="<?= $s['id'] ?>"><?= htmlspecialchars($s['name']) ?></option><?php endforeach; ?>
        </select>
      </div>
      <div><label class="crm-label">Lead Status</label>
        <select name="status" class="crm-input crm-select">
          <option value="">All Status</option>
          <?php foreach ($leadStatuses as $st): ?><option><?= $st ?></option><?php endforeach; ?>
        </select>
      </div>
      <div><label class="crm-label">Assigned To</label>
        <select name="assigned_to" id="filterAssignedTo" class="crm-input crm-select">
          <option value="">All Employees</option>
          <option value="unassigned">Unassigned</option>
          <?php foreach ($assignees as $e): ?><option value="<?= $e['id'] ?>"><?= htmlspecialchars($e['name']) ?></option><?php endforeach; ?>
        </select>
      </div>
      <!-- Daterange Picker -->
      <div style="grid-column: span 2;">
          <label class="crm-label">Date Range</label>
          <input type="text" name="date_range" id="filterDateRange" class="crm-input" placeholder="Select Date Range">
      </div>
      <div style="display:flex;align-items:flex-end;gap:8px;">
        <button type="button" class="btn-primary-crm" onclick="applyFilters()"><i class="fas fa-search"></i> Apply</button>
        <button type="button" class="btn-outline-crm" onclick="clearFilters()"><i class="fas fa-times"></i> Clear</button>
      </div>
    </div>
  </form>
</div>

<!-- ── Leads Table Card ───────────────────────────────────────────── -->
<div class="crm-card">
  <div class="crm-card-header">
    <h3><i class="fas fa-user-tag text-primary-crm me-2"></i>All Leads</h3>
    <span id="totalCount" style="font-size:12px;color:var(--text-muted);background:var(--bg);padding:3px 10px;border-radius:20px;font-weight:600;"></span>
  </div>
  <div class="crm-card-body" style="padding-top:14px;">

    <!-- Export Buttons -->
    <div class="export-bar">
      <button class="export-btn" onclick="exportTableCSV('leadsTable','leads-export.csv')"><i class="fas fa-file-csv"></i> CSV</button>
      <button class="export-btn" onclick="exportTableExcel('leadsTable','leads.xls')"><i class="fas fa-file-excel"></i> Excel</button>
      <button class="export-btn" onclick="window.print()"><i class="fas fa-print"></i> Print</button>
      <button class="export-btn" onclick="copyTableToClipboard('leadsTable')"><i class="fas fa-copy"></i> Copy</button>
      <div style="margin-left:auto;display:flex;align-items:center;gap:8px;font-size:13px;color:var(--text-muted);">
        Show <select class="crm-input" style="width:75px;padding:5px 8px;font-size:13px;" onchange="changePageSize(this.value)">
          <option>10</option><option>25</option><option selected>50</option><option>100</option>
        </select> entries
      </div>
    </div>

    <!-- Table -->
    <div class="crm-table-wrap">
      <table class="crm-table" id="leadsTable">
        <thead>
          <tr>
            <th style="width:36px;"><input type="checkbox" id="checkAll" onchange="toggleAllChecks(this)"></th>
            <th>ID</th>
            <th>Customer Details</th>
            <th>Package/Resort</th>
            <th>Travel Dates</th>
            <th>Mobile</th>
            <th>Source</th>
            <th>Follow-Up</th>
            <th>Status</th>
            <th>Assigned By</th>
            <th>Assign To</th>
            <th>Time(ago)</th> <!-- NAYA COLUMN -->
            <th>Actions</th>
          </tr>
        </thead>
        <tbody id="leadsTableBody">
          <tr><td colspan="13" style="text-align:center;padding:40px;color:var(--text-muted);"><i class="fas fa-spinner fa-spin me-2"></i> Loading leads...</td></tr>
        </tbody>
      </table>
    </div>

    <!-- Pagination -->
    <div style="display:flex;align-items:center;flex-wrap:wrap;gap:12px;margin-top:14px;">
      <div class="crm-pagination" id="pagination"></div>
      <div id="pageInfo" style="font-size:12px;color:var(--text-muted);margin-left:4px;"></div>
    </div>
  </div>
</div>

<!-- ══ MODALS (All exactly as original + View Details Added) ══ -->

<!-- NAYA: VIEW LEAD DETAILS MODAL (Read Only) -->
<div id="viewLeadModal" class="modal-backdrop-crm" style="display:none; z-index: 9999;">
  <div class="modal-box-crm" style="width:600px;">
    <div class="modal-head-crm">
      <h4><i class="fas fa-eye"></i> Lead Details - #<span id="viewLeadId"></span></h4>
      <button class="modal-close-btn" onclick="closeModal('viewLeadModal')"><i class="fas fa-times"></i></button>
    </div>
    <div class="modal-body-crm" style="background:#f9fafb;">
        <table class="table table-bordered" style="width: 100%; font-size: 13px;">
            <tr><th style="width:30%">Full Name:</th><td id="vName"></td></tr>
            <tr><th>Mobile:</th><td id="vMobile"></td></tr>
            <tr><th>Email:</th><td id="vEmail"></td></tr>
            <tr><th>Country/City:</th><td id="vCountry"></td></tr>
            <tr><th>Status:</th><td><strong id="vStatus" style="color:var(--primary);"></strong></td></tr>
            <tr><th>Package/Resort:</th><td id="vPackage"></td></tr>
            <tr><th>Travel Date:</th><td id="vDates"></td></tr>
            <tr><th>Total Pax:</th><td id="vAdults"></td></tr>
            <tr><th>Notes:</th><td id="vNotes"></td></tr>
        </table>
    </div>
  </div>
</div>

<!-- Reminders -->
<div id="followUpReminderModal" class="modal-backdrop-crm" style="display:none; z-index: 9999;">
  <div class="modal-box-crm" style="width:500px;">
    <div class="modal-head-crm" style="background:#fffbeb; border-bottom:1px solid #fef3c7;">
      <h4 style="color:#b45309; margin:0;"><i class="fas fa-bell"></i> Pending Follow-ups</h4>
      <button class="modal-close-btn" onclick="closeModal('followUpReminderModal')"><i class="fas fa-times"></i></button>
    </div>
    <div class="modal-body-crm" style="max-height:60vh; overflow-y:auto; padding:15px; background:#f9fafb;">
      <div id="reminderList"></div>
    </div>
    <div class="modal-foot-crm" style="background:#fff;"><button class="btn-accent-crm" onclick="closeModal('followUpReminderModal')" style="width:100%; border-radius:8px;">I will do them!</button></div>
  </div>
</div>

<!-- Create / Edit Lead Modal -->
<div id="leadModal" class="modal-backdrop-crm" style="display:none;">
  <div class="modal-box-crm">
    <div class="modal-head-crm">
      <h4 id="leadModalTitle">Create New Lead</h4>
      <button class="modal-close-btn" onclick="closeModal('leadModal')"><i class="fas fa-times"></i></button>
    </div>
    <form id="leadForm">
      <div class="modal-body-crm">
        <input type="hidden" id="leadId" name="id" value="">
        <div class="form-grid-2">
          <div><label class="crm-label">Full Name *</label><input type="text" name="name" id="lName" class="crm-input" required></div>
          <div><label class="crm-label">Mobile *</label><input type="text" name="mobile" id="lMobile" class="crm-input" required></div>
          <div><label class="crm-label">Email</label><input type="email" name="email" id="lEmail" class="crm-input"></div>
          <div><label class="crm-label">Country/City</label><input type="text" name="country" id="lCountry" class="crm-input"></div>
          <div><label class="crm-label">Lead Source *</label>
            <select name="source_id" id="lSource" class="crm-input crm-select" required>
              <option value="">Select Source</option>
              <?php foreach ($sources as $s): ?><option value="<?= $s['id'] ?>"><?= htmlspecialchars($s['name']) ?></option><?php endforeach; ?>
            </select>
          </div>
          <div><label class="crm-label">Status</label>
            <select name="status" id="lStatus" class="crm-input crm-select">
              <?php foreach ($leadStatuses as $st): ?><option value="<?= $st ?>"><?= $st ?></option><?php endforeach; ?>
            </select>
          </div>
          <div><label class="crm-label">Assign To</label>
            <select name="assigned_to" id="lAssignTo" class="crm-input crm-select">
              <option value="">Unassigned</option>
              <?php foreach ($assignees as $e): ?><option value="<?= $e['id'] ?>"><?= htmlspecialchars($e['name']) ?></option><?php endforeach; ?>
            </select>
          </div>
          <div><label class="crm-label">Package / Resort</label><input type="text" name="package" id="lPackage" class="crm-input"></div>
          <div><label class="crm-label">Safari Date</label><input type="date" name="travel_date" id="lTravelDate" class="crm-input"></div>
          <div><label class="crm-label">Check-In</label><input type="date" name="check_in" id="lCheckIn" class="crm-input"></div>
          <div><label class="crm-label">Check-Out</label><input type="date" name="check_out" id="lCheckOut" class="crm-input"></div>
          <div><label class="crm-label">Total Pax</label><input type="number" name="adults" id="lAdults" class="crm-input" value="2" min="1" max="50"></div>
          <div><label class="crm-label" style="color:var(--primary);font-weight:600;">Next Follow-Up</label><input type="date" name="follow_up_date" id="lFollowUp" class="crm-input"></div>
          <div class="col-span-2"><label class="crm-label">Notes / Remarks</label><textarea name="notes" id="lNotes" class="crm-input"></textarea></div>
        </div>
      </div>
      <div class="modal-foot-crm">
        <button type="button" class="btn-outline-crm" onclick="closeModal('leadModal')">Cancel</button>
        <button type="submit" class="btn-accent-crm"><i class="fas fa-save"></i> Save Lead</button>
      </div>
    </form>
  </div>
</div>

<!-- History Modal -->
<div id="historyModal" class="modal-backdrop-crm" style="display:none;">
  <div class="modal-box-crm" style="width:560px;">
    <div class="modal-head-crm">
      <h4 id="historyTitle">Lead History</h4>
      <button class="modal-close-btn" onclick="closeModal('historyModal')"><i class="fas fa-times"></i></button>
    </div>
    <div class="modal-body-crm">
      <div id="historyTimeline" class="tl-wrap"></div>
      <div style="border-top:1px solid var(--border);padding-top:16px;margin-top:8px;">
        <label class="crm-label">Add Note</label>
        <textarea id="noteText" class="crm-input" placeholder="Type a note..." style="margin-bottom:10px;"></textarea>
        <button class="btn-primary-crm" onclick="submitNote()"><i class="fas fa-plus"></i> Add Note</button>
      </div>
    </div>
  </div>
</div>

<!-- Bulk Assign Modal -->
<?php if ($isManager): ?>
<div id="assignModal" class="modal-backdrop-crm" style="display:none;">
  <div class="modal-box-crm" style="width:400px;">
    <div class="modal-head-crm">
      <h4>Bulk Assign Leads</h4>
      <button class="modal-close-btn" onclick="closeModal('assignModal')"><i class="fas fa-times"></i></button>
    </div>
    <div class="modal-body-crm">
      <select id="bulkEmployee" class="crm-input crm-select">
        <option value="">Select Employee</option>
        <?php foreach ($assignees as $e): ?><option value="<?= $e['id'] ?>"><?= htmlspecialchars($e['name']) ?></option><?php endforeach; ?>
      </select>
    </div>
    <div class="modal-foot-crm">
      <button class="btn-accent-crm" onclick="submitBulkAssign()">Assign</button>
    </div>
  </div>
</div>
<?php endif; ?>

<!-- Import Modal (Your original logic exactly) -->
<div id="importModal" class="modal-backdrop-crm" style="display:none;">
  <div class="modal-box-crm">
    <div class="modal-head-crm">
      <h4>Import Leads from CSV</h4>
      <button class="modal-close-btn" onclick="closeModal('importModal')"><i class="fas fa-times"></i></button>
    </div>
    <div class="modal-body-crm">
      <div style="background:var(--bg);border-radius:10px;padding:16px;margin-bottom:16px;font-size:13px;">
        <strong>CSV Format:</strong> name, mobile, email, country, source_name, status, notes
      </div>
      <div id="csvPreview"></div>
      <input type="hidden" id="csvDataStore">
    </div>
    <div class="modal-foot-crm">
      <button class="btn-accent-crm" onclick="submitCSVImport()">Import Leads</button>
    </div>
  </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script type="text/javascript" src="https://cdn.jsdelivr.net/momentjs/latest/moment.min.js"></script>
<script type="text/javascript" src="https://cdn.jsdelivr.net/npm/daterangepicker/daterangepicker.min.js"></script>

<?php
$assignersJson = json_encode($assigners);
$assigneesJson = json_encode($assignees);
$isManagerStr = $isManager ? 'true' : 'false';

// ── YAHI WOH TRICK HAI JO FOOTER AUR JQUERY CONFLICT DONO KO FIX KAREGI ──
$extraJS = <<<JS
</script>
<script type="text/javascript" src="https://cdn.jsdelivr.net/momentjs/latest/moment.min.js"></script>
<script type="text/javascript" src="https://cdn.jsdelivr.net/npm/daterangepicker/daterangepicker.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>

window.ASSIGNERS = {$assignersJson};
window.ASSIGNEES = {$assigneesJson};
window.MY_FOLLOWUPS = {$followUpsJson};
window.LEAD_STATUSES = {$leadStatusesJson};
window.IS_MANAGER = {$isManagerStr};

let currentPage = 1, pageSize = 50, totalLeads = 0, currentFilters = {};
let currentHistoryLeadId = null;

// ADVANCE FILTER SLIDE TOGGLE FIX
function toggleFilters() {
    $('#filtersPanel').slideToggle('fast');
}

$(function() {
    if ($.fn.daterangepicker) {
        $('#filterDateRange').daterangepicker({ autoUpdateInput: false, locale: { cancelLabel: 'Clear', format: 'YYYY-MM-DD' } });
        $('#filterDateRange').on('apply.daterangepicker', function(ev, picker) { $(this).val(picker.startDate.format('YYYY-MM-DD') + ' - ' + picker.endDate.format('YYYY-MM-DD')); });
        $('#filterDateRange').on('cancel.daterangepicker', function(ev, picker) { $(this).val(''); });
    }
});

function timeAgo(dateParam) {
    if (!dateParam || dateParam.includes('0000')) return 'Just now';
    const date = new Date(dateParam);
    const seconds = Math.round((new Date() - date) / 1000);
    const minutes = Math.round(seconds / 60);
    const hours = Math.round(minutes / 60);
    const days = Math.round(hours / 24);
    if (seconds < 60) return "Just now"; else if (minutes < 60) return minutes + " mins ago"; else if (hours < 24) return hours + " hours ago"; else return days + " days ago";
}

function showReminders(force = false) {
    if (!window.MY_FOLLOWUPS || window.MY_FOLLOWUPS.length === 0) return;
    if (!force && sessionStorage.getItem('followUpShown_v1')) return;
    let html = ''; let today = new Date(); today.setHours(0,0,0,0);
    window.MY_FOLLOWUPS.forEach(f => {
        let fDate = new Date(f.follow_up_date); fDate.setHours(0,0,0,0);
        let badge = fDate < today ? '<span style="background:#fef2f2;color:#ef4444;padding:2px 6px;border-radius:4px;font-size:10px;font-weight:700;">OVERDUE</span>' : '<span style="background:#eef2ff;color:#3b82f6;padding:2px 6px;border-radius:4px;font-size:10px;font-weight:700;">TODAY</span>';
        html += `<div style="display:flex; justify-content:space-between; align-items:center; padding:12px; background:#fff; border-radius:8px; margin-bottom:10px; border:1px solid #e5e7eb;">
            <div><div style="font-weight:600; font-size:14px;">\${esc(f.name)} \${badge}</div><div style="font-size:12px; margin-top:4px;"><i class="fas fa-phone"></i> \${esc(f.mobile)}</div></div>
            <div style="display:flex; gap:6px;">
                <button class="btn-icon btn-icon-view" onclick="closeModal('followUpReminderModal'); viewHistory(\${f.id});"><i class="fas fa-comment-dots"></i></button>
                <button class="btn-icon btn-icon-edit" onclick="closeModal('followUpReminderModal'); editLead(\${f.id});"><i class="fas fa-edit"></i></button>
            </div>
        </div>`;
    });
    document.getElementById('reminderList').innerHTML = html;
    openModal('followUpReminderModal');
    sessionStorage.setItem('followUpShown_v1', 'true');
}

document.addEventListener('DOMContentLoaded', () => {
    if (window.MY_FOLLOWUPS && window.MY_FOLLOWUPS.length > 0) {
        document.getElementById('remBadge').innerText = window.MY_FOLLOWUPS.length;
        document.getElementById('remBadge').style.display = 'inline-block';
        showReminders();
    }
});

async function loadLeads() {
  const body = new URLSearchParams({ page: currentPage, limit: pageSize, ...currentFilters });
  const res = await crmFetch('fetch_leads.php', { body });
  if (!res.success) return;
  totalLeads = res.total; document.getElementById('totalCount').textContent = res.total + ' leads';
  renderLeadsTable(res.data); renderPagination(res.total, currentPage, pageSize);
}

function renderLeadsTable(leads) {
  const tb = document.getElementById('leadsTableBody');
  if (!leads.length) { tb.innerHTML = '<tr><td colspan="13" style="text-align:center;padding:40px;"><i class="fas fa-inbox me-2"></i>No leads found</td></tr>'; return; }
  
  let html = '';
  leads.forEach(l => {
    let employeeOpts = (window.ASSIGNEES||[]).map(e => '<option value="' + e.id + '" ' + (e.id == l.assigned_to ? 'selected' : '') + '>' + esc(e.name) + '</option>').join('');
    let assignByOpts = (window.ASSIGNERS||[]).map(e => '<option value="' + e.id + '" ' + (e.id == l.assigned_by ? 'selected' : '') + '>' + esc(e.name) + '</option>').join('');
    let statusOpts = window.LEAD_STATUSES.map(s => '<option value="' + s + '" ' + (s === l.status ? 'selected' : '') + '>' + s + '</option>').join('');

    let dateHtml = '<span class="text-muted-crm">—</span>';
    if (l.check_in && l.check_out && l.check_in !== '0000-00-00') { dateHtml = '<span style="color:#059669;font-weight:600;">In:</span> ' + esc(l.check_in) + '<br><span style="color:#dc2626;font-weight:600;">Out:</span> ' + esc(l.check_out); }
    else if (l.travel_date && l.travel_date !== '0000-00-00') { dateHtml = '<i class="fas fa-calendar-alt text-muted-crm"></i> ' + esc(l.travel_date); }

    let followUpHtml = '<span class="text-muted-crm" style="font-size:11px;">No Follow-up</span>';
    if (l.follow_up_date && l.follow_up_date !== '0000-00-00') {
        let fDate = new Date(l.follow_up_date); fDate.setHours(0,0,0,0);
        let today = new Date(); today.setHours(0,0,0,0);
        let fmtDate = fDate.toLocaleDateString('en-IN', {day:'2-digit', month:'short'});
        if (fDate < today) followUpHtml = `<span style="background:#fef2f2;color:#ef4444;padding:3px 8px;border-radius:12px;font-size:11px;font-weight:700;"><i class="fas fa-exclamation-circle"></i> Overdue (\${fmtDate})</span>`;
        else if (fDate.getTime() === today.getTime()) followUpHtml = `<span style="background:#eef2ff;color:#3b82f6;padding:3px 8px;border-radius:12px;font-size:11px;font-weight:700;"><i class="fas fa-clock"></i> Today</span>`;
        else followUpHtml = `<span style="background:#f3f4f6;color:#4b5563;padding:3px 8px;border-radius:12px;font-size:11px;font-weight:600;">\${fmtDate}</span>`;
    }

    let dupBadge = (l.is_duplicate == 1 || l.is_duplicate == true) ? '<br><span style="background:#ef4444;color:#fff;padding:2px 6px;border-radius:4px;font-size:10px;font-weight:600;">DUPLICATE</span>' : '';
    let countryName = l.country || l.city || 'India';
    let emailHtml = l.email ? '<div style="font-size:11px;color:#0277bd;margin-top:2px;"><i class="fas fa-envelope"></i> ' + esc(l.email) + '</div>' : '';
    let cleanMobile = esc(l.mobile).replace(/^\+?(91)?\+?91/, '+91');
    let pkgName = l.package ? esc(l.package) : '<span class="text-muted-crm">—</span>';

    let trStyle = (l.status === 'Hot Lead' || l.status === 'Very Hot Lead') ? 'background-color: #f7fee7;' : ''; 
    let nameStyle = (l.status === 'Hot Lead' || l.status === 'Very Hot Lead') ? 'background-color:#cfeb34 !important; border-radius:6px; padding:4px;' : '';

    let actionBtns = `
        <button class="btn-icon btn-icon-edit" onclick="editLead(\${l.id})" title="Edit"><i class="fas fa-edit"></i></button>
        <button class="btn-icon btn-icon-view" onclick="viewLeadData(\${l.id})" title="View" style="color:#0284c7; background:#e0f2fe;"><i class="fas fa-eye"></i></button>
        <button class="btn-icon btn-icon-view" onclick="viewHistory(\${l.id})" title="History"><i class="fas fa-history"></i></button>
    `;
    if (window.IS_MANAGER) actionBtns += `<button class="btn-icon btn-icon-del" onclick="deleteLead(\${l.id})" title="Delete"><i class="fas fa-trash"></i></button>`;

    html += `
    <tr style="\${trStyle}">
      <td><input type="checkbox" class="lead-cb" value="\${l.id}" onchange="updateBulkBtn()"></td>
      <td class="text-primary-crm fw-700">#\${l.id}</td>
      <td>
        <div class="user-cell" style="align-items:flex-start;">
          \${avatarHtml(l.name, 30)}
          <div style="\${nameStyle}">
            <div style="font-weight:600;font-size:13px;">\${esc(l.name)}</div>
            \${emailHtml}
            <div class="text-muted-crm" style="font-size:11px;margin-top:2px;"><i class="fas fa-globe-asia"></i> \${esc(countryName)}</div>
          </div>
        </div>
      </td>
      <td style="font-size:12px; font-weight:500; max-width:140px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;" title="\${esc(l.package||'')}">\${pkgName}</td>
      <td style="font-size:12px;">\${dateHtml}</td>
      <td>\${cleanMobile} \${dupBadge}</td>
      <td><span style="background:var(--bg);padding:3px 8px;border-radius:6px;font-size:12px;">\${esc(l.source_name||'—')}</span></td>
      <td>\${followUpHtml}</td>
      <td><select class="crm-input crm-select" style="padding:5px 8px;font-size:12px;width:auto;" onchange="quickStatusChange(\${l.id}, this)">\${statusOpts}</select></td>
      <td><select class="crm-input crm-select" style="padding:5px 8px;font-size:12px;width:auto;" onchange="quickAssignBy(\${l.id}, this)"><option value="">System/Admin</option>\${assignByOpts}</select></td>
      <td><select class="crm-input crm-select" style="padding:5px 8px;font-size:12px;width:auto;" onchange="quickAssign(\${l.id}, this)"><option value="">Unassigned</option>\${employeeOpts}</select></td>
      <td style="font-size:12px; font-weight:500; color:var(--text-muted);">\${timeAgo(l.created_at || l.updated_at)}</td>
      <td><div class="action-cell">\${actionBtns}</div></td>
    </tr>`;
  });
  tb.innerHTML = html;
}

function esc(s){ return String(s||'').replace(/</g,'&lt;').replace(/>/g,'&gt;'); }
function avatarHtml(name, sz = 32) {
  name = (name || '').trim(); if (!name) return `<div class='avatar-sm' style='width:\${sz}px;height:\${sz}px;background:#999;'>?</div>`;
  let parts = name.split(' ').filter(p => p.length > 0).slice(0, 2);
  let initials = parts.map(p => p[0].toUpperCase()).join('');
  return `<div class='avatar-sm' style='width:\${sz}px;height:\${sz}px;background:#1a5c3a;'>\${initials}</div>`;
}

function renderPagination(total, page, size) {
  const pages = Math.ceil(total / size); const p = document.getElementById('pagination');
  let html = `<button class="page-btn" onclick="goPage(\${page-1})" \${page<=1?'disabled':''}><i class="fas fa-chevron-left"></i></button>`;
  for (let i = 1; i <= pages; i++) {
    if (i===1||i===pages||Math.abs(i-page)<=1) html += `<button class="page-btn \${i===page?'active':''}" onclick="goPage(\${i})">\${i}</button>`;
    else if (Math.abs(i-page)===2) html += '<span style="padding:0 4px;align-self:center;color:var(--text-muted)">…</span>';
  }
  html += `<button class="page-btn" onclick="goPage(\${page+1})" \${page>=pages?'disabled':''}><i class="fas fa-chevron-right"></i></button>`;
  p.innerHTML = html; document.getElementById('pageInfo').textContent = `Showing \${(page-1)*size+1}–\${Math.min(page*size,total)} of \${total}`;
}

function goPage(p){ currentPage=p; loadLeads(); }
function changePageSize(v){ pageSize=parseInt(v); currentPage=1; loadLeads(); }

function applyFilters() {
  const f = new FormData(document.getElementById('filterForm')); currentFilters = {};
  f.forEach((v,k)=>{ if(v) currentFilters[k]=v; });
  const cnt = Object.keys(currentFilters).length;
  const badge = document.getElementById('filterBadge');
  if (cnt>0){ badge.textContent=cnt; badge.style.display='inline'; } else badge.style.display='none';
  currentPage=1; loadLeads();
}
function clearFilters() {
  document.getElementById('filterForm').reset(); $('#filterDateRange').val('');
  currentFilters={}; document.getElementById('filterBadge').style.display='none';
  currentPage=1; loadLeads();
}
function filterUnassigned() { clearFilters(); document.getElementById('filterAssignedTo').value = 'unassigned'; applyFilters(); }

// async function viewLeadData(id) {
//   var res = await crmFetch('action.php', { body: new URLSearchParams({action:'get', id:id}) });
//   if (!res.success) return; var l = res.data;
//   document.getElementById('viewLeadId').innerText = l.id;
//   document.getElementById('vName').innerText = l.name || 'N/A';
//   document.getElementById('vMobile').innerText = l.mobile || 'N/A';
//   document.getElementById('vEmail').innerText = l.email || 'N/A';
//   document.getElementById('vCountry').innerText = l.country || l.city || 'N/A';
//   document.getElementById('vStatus').innerText = l.status || 'N/A';
//   document.getElementById('vPackage').innerText = l.package || 'N/A';
//   document.getElementById('vAdults').innerText = l.adults || 'N/A';
//   document.getElementById('vNotes').innerText = l.notes || 'N/A';
//   let dates = "N/A";
//   if(l.travel_date && l.travel_date !== '0000-00-00') dates = "Safari: " + l.travel_date;
//   if(l.check_in && l.check_in !== '0000-00-00') dates = "Check In: " + l.check_in + " | Out: " + l.check_out;
//   document.getElementById('vDates').innerText = dates;
//   openModal('viewLeadModal');
// }

// Is function ko replace karein
async function viewLeadData(id) {
    // Ab ye modal nahi kholega, balki naye detail page par le jayega
    window.location.href = 'view_lead.php?id=' + id;
}

function openLeadModal(id) {
  id = id || null;
  document.getElementById('leadModalTitle').textContent = id ? 'Edit Lead' : 'Create New Lead';
  document.getElementById('leadId').value = id || '';
  if (!id) document.getElementById('leadForm').reset(); else loadLeadForEdit(id);
  openModal('leadModal');
}

async function loadLeadForEdit(id) {
  var res = await crmFetch('action.php', { body: new URLSearchParams({action:'get', id:id}) });
  if (!res.success) return; var l = res.data;
  document.getElementById('lName').value = l.name || '';
  document.getElementById('lMobile').value = l.mobile || '';
  document.getElementById('lEmail').value = l.email || '';
  document.getElementById('lCountry').value = l.country || l.city || '';
  document.getElementById('lSource').value = l.source_id || '';
  document.getElementById('lStatus').value = l.status || '';
  document.getElementById('lAssignTo').value = l.assigned_to || '';
  document.getElementById('lPackage').value = l.package || '';
  document.getElementById('lAdults').value = l.adults || 2;
  document.getElementById('lTravelDate').value = l.travel_date || '';
  document.getElementById('lCheckIn').value = l.check_in || '';
  document.getElementById('lCheckOut').value = l.check_out || '';
  document.getElementById('lFollowUp').value = l.follow_up_date || ''; 
  document.getElementById('lNotes').value = l.notes || '';
}

function editLead(id){ openLeadModal(id); }

document.getElementById('leadForm').addEventListener('submit', async function(e) {
  e.preventDefault();
  var fd = new FormData(e.target);
  fd.append('action', document.getElementById('leadId').value ? 'edit' : 'add');
  var res = await crmFetch('action.php', { body: fd });
  if (res.success) { showToast(res.message, 'success'); closeModal('leadModal'); loadLeads(); }
  else { showToast(res.message, 'danger'); }
});

async function quickStatusChange(id, selectEl) { const res = await crmFetch('action.php', { body: new URLSearchParams({action:'status', id, status: selectEl.value}) }); if(res.success){showToast('Status updated!','success'); loadLeads();} }
async function quickAssign(id, selectEl) { const res = await crmFetch('action.php', { body: new URLSearchParams({action:'assign', id, assigned_to: selectEl.value, emp_name: selectEl.options[selectEl.selectedIndex].text}) }); if(res.success){showToast('Assigned!','success'); loadLeads();} }
async function quickAssignBy(id, selectEl) { const res = await crmFetch('action.php', { body: new URLSearchParams({action:'assign_by', id, assigned_by: selectEl.value, emp_name: selectEl.options[selectEl.selectedIndex].text}) }); if(res.success){showToast('Assigned By Updated!','success'); loadLeads();} }
async function deleteLead(id) { if (!window.IS_MANAGER || !crmConfirm('Delete this lead?')) return; const res = await crmFetch('action.php', { body: new URLSearchParams({action:'delete',id}) }); if(res.success) loadLeads(); }

function toggleAllChecks(el) { document.querySelectorAll('.lead-cb').forEach(cb=>cb.checked=el.checked); updateBulkBtn(); }
function updateBulkBtn() { const cnt = document.querySelectorAll('.lead-cb:checked').length; const btn = document.getElementById('btnBulkAssign'); if(btn){ btn.disabled=(cnt===0); btn.innerHTML=`<i class="fas fa-user-plus"></i> Bulk Assign\${cnt?' ('+cnt+')':''}`; } }
function openBulkAssign() { openModal('assignModal'); }
async function submitBulkAssign() {
  const emp = document.getElementById('bulkEmployee').value; const ids =[...document.querySelectorAll('.lead-cb:checked')].map(c=>c.value);
  const res = await crmFetch('action.php', { body: new URLSearchParams({action:'bulk_assign',ids:ids.join(','),assigned_to:emp}) });
  if(res.success){ showToast(res.message,'success'); closeModal('assignModal'); loadLeads(); }
}

async function viewHistory(id) {
  currentHistoryLeadId = id;
  const res = await crmFetch('action.php', { body: new URLSearchParams({action:'history',id}) });
  if (!res.success) return;
  document.getElementById('historyTitle').textContent = 'History — ' + res.lead_name;
  const colors = {'Created':'#1a5c3a','Updated':'#0277bd','Assigned':'#e65100','Status Changed':'#7b1fa2','Note Added':'#6a1b9a','Deleted':'#c62828'};
  document.getElementById('historyTimeline').innerHTML = res.history.length
    ? res.history.map(h=>`
        <div class="tl-item">
          <div class="tl-icon" style="background:#e8f5e9;color:\${colors[h.action]||'#1a5c3a'};"><i class="fas fa-circle-dot"></i></div>
          <div class="tl-body">
            <div class="tl-title">\${esc(h.action)} (Lead #\${h.lead_ref_id})</div>
            <div class="tl-desc">\${esc(h.note||h.new_value||'')}</div>
            <div class="tl-time"><i class="fas fa-clock"></i> \${timeAgo(h.created_at)} · \${esc(h.user_name||'System')}</div>
          </div>
        </div>`).join('')
    : '<p class="text-muted-crm">No history yet.</p>';
  openModal('historyModal');
}
async function submitNote() {
  const note = document.getElementById('noteText').value.trim();
  const res = await crmFetch('action.php', { body: new URLSearchParams({action:'add_note',id:currentHistoryLeadId,note}) });
  if(res.success){ document.getElementById('noteText').value=''; showToast('Note added!','success'); viewHistory(currentHistoryLeadId); }
}

function handleCSVUpload(e) {
  const file = e.target.files[0]; if(!file) return;
  const reader = new FileReader();
  reader.onload = (ev) => { document.getElementById('csvDataStore').value = ev.target.result; previewCSV('csvFileInput','csvPreview'); openModal('importModal'); };
  reader.readAsText(file); e.target.value='';
}
async function submitCSVImport() {
  const csv = document.getElementById('csvDataStore').value; if(!csv) return;
  const fd = new FormData(); fd.append('csv_data', csv);
  const res = await crmFetch('import_csv.php', { body: fd });
  if(res.success){ showToast(res.message,'success'); closeModal('importModal'); loadLeads(); }
}
function downloadTemplate() { downloadBlob('name,mobile,email,country,source_name,status,notes\\nTest,9876543210,test@gmail.com,India,Google,Generated,Notes','leads-template.csv','text/csv'); }

function getCleanTableData(tableId) {
  const table = document.getElementById(tableId); let rows =[];
  for (let i = 0; i < table.rows.length; i++) {
    let row =[], cols = table.rows[i].querySelectorAll('td, th');
    for (let j = 1; j < cols.length - 1; j++) {
      let select = cols[j].querySelector('select');
      if (select) row.push('"' + select.options[select.selectedIndex].text.replace(/"/g, '""') + '"');
      else row.push('"' + cols[j].innerText.replace(/"/g, '""').replace(/\\n/g, ' | ') + '"');
    }
    rows.push(row.join(','));
  }
  return rows.join('\\n');
}
function exportTableCSV(tableId, filename) {
  let csvData = getCleanTableData(tableId); let blob = new Blob([csvData], { type: 'text/csv;charset=utf-8;' });
  let link = document.createElement("a"); link.setAttribute("href", URL.createObjectURL(blob));
  link.setAttribute("download", filename); link.style.visibility = 'hidden';
  document.body.appendChild(link); link.click(); document.body.removeChild(link);
}
function exportTableExcel(tableId, filename) { exportTableCSV(tableId, filename.replace('.xls', '.csv')); }
function copyTableToClipboard(tableId) { navigator.clipboard.writeText(getCleanTableData(tableId).replace(/,/g, '\\t')).then(() => alert('Copied!')); }

loadLeads();
JS;

require_once __DIR__ . '/../includes/footer.php';
?>