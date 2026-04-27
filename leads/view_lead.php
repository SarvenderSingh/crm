<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth_guard.php';
requireLogin();

$pdo = db();
$leadId = (int)($_GET['id'] ?? 0);

// Lead Data Fetch
$stmt = $pdo->prepare("SELECT l.*, ls.name as source_name, u.name as assigned_name 
                       FROM leads l 
                       LEFT JOIN lead_sources ls ON l.source_id = ls.id 
                       LEFT JOIN users u ON l.assigned_to = u.id 
                       WHERE l.id = ? AND l.is_deleted = 0");
$stmt->execute([$leadId]);
$lead = $stmt->fetch();

if (!$lead) { die("<div class='alert alert-danger'>Lead Not Found!</div>"); }

// Fetch All Active Users for "Assigned to" dropdown
$users = $pdo->query("SELECT id, name FROM users WHERE status='active' ORDER BY name ASC")->fetchAll();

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

$pageTitle = 'Lead Details - ' . $lead['name'];
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<!-- Custom CSS for clean spacing -->
<style>
    .content-wrapper { background-color: #f4f6f9; padding: 20px; }
    .card { border-radius: 5px; margin-bottom: 20px; border: none; box-shadow: 0 0 1px rgba(0,0,0,.125),0 1px 3px rgba(0,0,0,.2); }
    .col-form-label { font-weight: 600; color: #495057; font-size: 12px; }
    .bottom-card label{font-weight: 600; color: #495057; font-size: 12px;margin-bottom:5px;}
    .bottom-card .form-group{margin-bottom:8px;}
    .form-control{font-size: 13px;}
    .form-control:disabled, .form-control[readonly] { background-color: #fdfdfd; opacity: 1; border: 1px solid #e9ecef; }
    .card-header { font-weight: 700; font-size: 16px; }
    .btn-sm { padding: 4px 10px; font-size: 13px; font-weight: 600;border-radius: 0px !important; }
    /* Dropdown Arrow Fix */
select.form-control {
    background-image: url("data:image/svg+xml;charset=utf-8,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' fill='none' stroke='%23666' stroke-width='3' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='M2 4l4 4 4-4'/%3E%3C/svg%3E");
    background-repeat: no-repeat;
    background-position: right 0.75rem center;
    background-size: 12px 10px;
    appearance: none; /* Default arrow hide karke custom dikhane ke liye */
    -webkit-appearance: none;
    -moz-appearance: none;
    padding-right: 25px !important; /* Arrow ke liye jagah */
    cursor: pointer;
}

/* Jab click karein toh border chamke */
select.form-control:focus {
    border-color: #80bdff;
    outline: 0;
    box-shadow: 0 0 0 0.2rem rgba(0, 123, 255, 0.25);
}

    /* Modal Backdrop Fix */
    .modal-backdrop-crm { 
        position: fixed; top: 0; left: 0; width: 100%; height: 100%; 
        background: rgba(0,0,0,0.5); display: none; align-items: center; 
        justify-content: center; z-index: 9999; 
    }
</style>

<div class="content-wrapper">
    <!-- Main Content Row -->
    <div class="row">
        
        <!-- LEFT COLUMN: PRIMARY INFO -->
        <div class="col-sm-6">
            <div class="card">
                <div class="card-body">
                    <div class="form-group row">
                        <label class="col-sm-3 col-form-label">Name</label>
                        <div class="col-sm-9">
                            <input class="form-control" type="text" value="<?= htmlspecialchars($lead['name']) ?>" disabled>
                        </div>
                    </div>
                    <div class="form-group row mt-2">
                        <label class="col-sm-3 col-form-label">Email</label>
                        <div class="col-sm-9">
                            <input class="form-control" type="email" value="<?= htmlspecialchars($lead['email'] ?: 'N/A') ?>" disabled>
                        </div>
                    </div>
                    <div class="form-group row mt-2">
                        <label class="col-sm-3 col-form-label">Mobile</label>
                        <div class="col-sm-9">
                            <input class="form-control" type="text" value="<?= htmlspecialchars($lead['mobile']) ?>" disabled>
                        </div>
                    </div>
                    <div class="form-group row mt-2">
                        <label class="col-sm-3 col-form-label">Meta</label>
                        <div class="col-sm-9">
                            <textarea class="form-control" rows="2" disabled>Package: <?= $lead['package'] ?: 'N/A' ?>, Travel Date: <?= $lead['travel_date'] ?: 'N/A' ?>, Adults: <?= $lead['adults'] ?></textarea>
                        </div>
                    </div>
                    <div class="form-group row mt-2">
                        <label class="col-sm-3 col-form-label">Status</label>
                        <div class="col-sm-9">
                            <input class="form-control" type="text" value="<?= $lead['status'] ?>" disabled>
                        </div>
                    </div>
                    <div class="form-group row mt-2">
                        <label class="col-sm-3 col-form-label">Assigned to</label>
                        <div class="col-sm-9">
                            <select class="form-control" disabled>
                                <option><?= htmlspecialchars($lead['assigned_name'] ?: 'Unassigned') ?></option>
                            </select>
                        </div>
                    </div>
                    <div class="form-group row mt-2">
                        <label class="col-sm-3 col-form-label">Generated On</label>
                        <div class="col-sm-9">
                            <input type="text" class="form-control" value="<?= date('d-m-Y H:i:s', strtotime($lead['created_at'])) ?>" disabled>
                        </div>
                    </div>
                    <div class="form-group text-right">
                        <!-- Follow Up Button -->
                        <button type="button" class="btn btn-warning btn-sm" onclick="openFollowUpModal()"><i class="fas fa-bell"></i> Follow Up</button>
                        <button type="button" class="btn btn-danger btn-sm" onclick="showHistory()"><i class="fas fa-list"></i> History</button>
                    </div>
                </div>
            </div>
        </div>

        <!-- RIGHT COLUMN: CONVERSION & ACTIONS -->
        <div class="col-sm-6">
            <!-- CONVERT LEAD CARD -->
            <div class="card">
                <div class="card-body">
                    <form id="conversionForm" onsubmit="handleConversion(event)">
                        <div class="form-group row">
                            <label class="col-sm-3 col-form-label">Convert Lead</label>
                            <div class="col-sm-9">
                                <select id="convert_type" class="form-control" name="conversion" required>
                                    <option value="">Select Conversion Type</option>
                                    <option value="booking">Booking</option>
                                    <option value="estimate">Estimate</option>
                                </select>
                            </div>
                        </div>
                        <div class="form-group row mt-2">
                            <label class="col-sm-3 col-form-label"></label>
                            <div class="col-sm-9">
                                <select id="service_type" class="form-control" name="type" required>
                                    <option value="">Select Booking / Estimate Type</option>
                                    <option value="cab">Cab</option>
                                    <option value="hotel">Hotel</option>
                                    <option value="safari">Safari</option>
                                    <option value="tour">Tour</option>
                                    <option value="package">Package</option>
                                    <option value="addon">Add On Service</option>
                                </select>
                            </div>
                        </div>
                        <div class="form-group d-flex justify-content-end mt-3">
                            <button type="submit" class="btn btn-success btn-sm">Convert Now</button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- UPDATE STATUS CARD -->
            <div class="card">
                <div class="card-body">
                    <div class="form-group row">
                        <label class="col-sm-3 col-form-label">Lead Status</label>
                        <div class="col-sm-9">
                            <select id="leadstatus" class="form-control" onchange="updateLeadStatus(this.value)">
                                <?php foreach($leadStatuses as $st): ?>
                                    <option value="<?= $st ?>" <?= ($lead['status'] == $st) ? 'selected' : '' ?>><?= $st ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                </div>
            </div>

            <!-- COMMENT CARD -->
            <div class="card">
                <div class="card-body">
                    <div class="form-group row">
                        <label class="col-sm-3 col-form-label">Comment</label>
                        <div class="col-sm-9">
                            <select id="comment_type" class="form-control mb-2">
                                <option value="">Select Comment Type</option>
                                <option value="payment">About Payment</option>
                                <option value="lead">About Lead</option>
                            </select>
                            <textarea id="comment_text" placeholder="Type your comment here..." class="form-control mt-2" rows="2"></textarea>
                        </div>
                    </div>
                    <div class="form-group text-right d-flex justify-content-end mt-3">
                        <button onclick="saveQuickComment()" class="btn btn-info btn-sm me-2">Save Comment</button>
                        <a href="index.php" class="btn btn-dark btn-sm ml-2">Back to Leads</a>
                    </div>
                </div>
            </div>
        </div>

        <!-- BOTTOM FULL WIDTH: MORE DETAILS -->
        <div class="col-sm-12">
            <div class="card bottom-card">
                <div class="card-header bg-dark text-white">
                    <h6 class="mb-0"><i class="fas fa-info-circle me-2"></i>More Details</h6>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="form-group col-sm-6">
                            <label>Next Follow-up Date</label>
                            <input type="date" id="fu_date_val" class="form-control" value="<?= $lead['follow_up_date'] ?>">
                        </div>
                        <div class="form-group col-sm-6">
                            <label>Country / City</label>
                            <input type="text" class="form-control" value="<?= htmlspecialchars($lead['country'] ?: $lead['city'] ?: 'N/A') ?>" readonly>
                        </div>
                        <div class="form-group col-sm-6">
                            <label>Address</label>
                            <textarea class="form-control" rows="2" readonly><?= htmlspecialchars($lead['address'] ?? 'N/A') ?></textarea>
                        </div>
                        <div class="form-group col-sm-6">
                            <label>Internal Notes</label>
                            <textarea class="form-control" rows="2" readonly><?= htmlspecialchars($lead['notes'] ?? 'N/A') ?></textarea>
                        </div>
                        <div class="form-group col-sm-4">
                            <label>Total Pax</label>
                            <input type="text" class="form-control" value="<?= $lead['adults'] ?> Adults" readonly>
                        </div>
                        <div class="form-group col-sm-4">
                            <label>Travel Date</label>
                            <input type="text" class="form-control" value="<?= $lead['travel_date'] ?: 'N/A' ?>" readonly>
                        </div>
                        <div class="form-group col-sm-4">
                            <label>Source Name</label>
                            <input type="text" class="form-control" value="<?= htmlspecialchars($lead['source_name'] ?: 'Direct') ?>" readonly>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ══ FOLLOW UP MODAL (Same as reference UI) ══ -->
<div id="followUpModal" class="modal-backdrop-crm" style="display:none;">
    <div class="modal-box-crm">
        <div class="modal-header">
            <h4 class="modal-title">Follow Up Reminders</h4>
            <button type="button" class="btn btn-link text-dark" onclick="closeModal('followUpModal')"><i class="fas fa-times"></i></button>
        </div>
        <div class="modal-body">
            <div class="form-group">
                <label>Date & Time to be Notified*</label>
                <input type="datetime-local" id="fu_datetime" class="form-control" required>
            </div>
            <div class="form-group mt-3">
                <label>Note / Reminder Detail</label>
                <textarea id="fu_note" class="form-control" rows="5" placeholder="Write your follow up note here..."></textarea>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-light btn-sm" onclick="closeModal('followUpModal')">Close</button>
            <button type="button" class="btn btn-info btn-sm" onclick="submitFollowUp()">Submit Follow Up</button>
        </div>
    </div>
</div>

<!-- History Modal -->
<div id="historyModal" class="modal-backdrop-crm" style="display:none;">
  <div class="modal-box-crm" style="width: 600px;">
    <div class="modal-header">
        <h4 class="m-0">Timeline History</h4>
        <button class="btn btn-link text-dark" onclick="closeModal('historyModal')"><i class="fas fa-times"></i></button>
    </div>
    <div id="historyContent" class="p-3" style="max-height: 400px; overflow-y: auto; background: #f9fafb;"></div>
  </div>
</div>

<!-- Missing Fields Modal -->
<div class="modal fade" id="missingFieldsModal" tabindex="-1" role="dialog" data-backdrop="static" data-keyboard="false">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header bg-warning text-dark">
                <h5 class="modal-title"><i class="fas fa-exclamation-triangle"></i> Complete Lead Information</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close" onclick="$('#missingFieldsModal').modal('hide');">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body" id="missingFieldsBody">
                <!-- Fields will be populated here dynamically -->
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal" onclick="$('#missingFieldsModal').modal('hide');">Cancel</button>
                <button type="button" class="btn btn-warning" onclick="submitMissingFields()"><i class="fas fa-check"></i> Save & Continue</button>
            </div>
        </div>
    </div>
</div>

<script>
// Standard Modal Controls
function openFollowUpModal() { document.getElementById('followUpModal').style.display = 'flex'; }
function closeModal(id) { document.getElementById(id).style.display = 'none'; }

// Follow Up Submission
async function submitFollowUp() {
    const dt = document.getElementById('fu_datetime').value;
    const note = document.getElementById('fu_note').value.trim();
    if(!dt) return alert('Please select date and time');

    const body = new URLSearchParams({ 
        action: 'edit', 
        id: <?= $leadId ?>, 
        name: '<?= addslashes($lead['name']) ?>', 
        follow_up_date: dt.split('T')[0], 
        notes: '[FOLLOW-UP: ' + dt.replace('T', ' ') + '] ' + note 
    });

    const res = await fetch('action.php', { method: 'POST', body: body });
    const data = await res.json();
    if(data.success) {
        alert('Follow-up scheduled!');
        closeModal('followUpModal');
        location.reload();
    }
}

async function handleConversion(event) {
    event.preventDefault();
    const convertType = document.getElementById('convert_type').value;
    const serviceType = document.getElementById('service_type').value;
    
    if (!convertType || !serviceType) {
        alert('Please select both Conversion Type and Service Type');
        return;
    }
    
    // Direct redirect - validation will happen in the form page
    const targetFile = convertType + '_' + serviceType + '.php';
    window.location.href = targetFile + '?lead_id=<?= $leadId ?>';
}

async function updateLeadStatus(newStatus) {
    const body = new URLSearchParams({ action: 'status', id: <?= $leadId ?>, status: newStatus });
    const res = await fetch('action.php', { method: 'POST', body: body });
    const data = await res.json();
    if(data.success) { alert('Status updated!'); location.reload(); } 
}

async function saveQuickComment() {
    const type = document.getElementById('comment_type').value;
    const note = document.getElementById('comment_text').value.trim();
    if(!note) return alert('Enter comment first');
    const body = new URLSearchParams({ action: 'add_note', id: <?= $leadId ?>, note: (type ? '['+type.toUpperCase()+'] ' : '') + note });
    const res = await fetch('action.php', { method: 'POST', body: body });
    const data = await res.json();
    if(data.success) {
        document.getElementById('comment_text').value = '';
        alert('Comment saved!');
        location.reload();
    }
}

async function showHistory() {
    const res = await fetch('action.php', { method: 'POST', body: new URLSearchParams({action:'history', id: <?= $leadId ?>}) });
    const data = await res.json();
    if (!data.success) return;

    let html = '';
    if(data.history && data.history.length > 0) {
        data.history.forEach(function(h) {
            html += '<div style="background:#fff; padding:10px; margin-bottom:10px; border-radius:6px; border-left:3px solid #007bff; box-shadow: 0 1px 2px rgba(0,0,0,0.1);">';
            html += '<div style="font-weight:700; color:#007bff; font-size:12px;">' + h.action + '</div>';
            html += '<div style="font-size:13px;">' + (h.note || h.new_value || '') + '</div>';
            html += '<div style="font-size:11px; color:#999; margin-top:5px;">' + h.created_at + ' by ' + (h.user_name || 'System') + '</div>';
            html += '</div>';
        });
    } else { html = '<div class="text-center text-muted">No history found.</div>'; }

    document.getElementById('historyContent').innerHTML = html;
    document.getElementById('historyModal').style.display = 'flex';
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>