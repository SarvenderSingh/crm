<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth_guard.php';
requireLogin();

$pdo = db();
$leadId = (int)($_GET['lead_id'] ?? 0);

// Fetch Lead Data for Auto-fill
$stmt = $pdo->prepare("SELECT * FROM leads WHERE id = ?");
$stmt->execute([$leadId]);
$lead = $stmt->fetch();

if (!$lead) { die("Error: Lead ID invalid hai."); }

$pageTitle = 'Create Full Package Estimate';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<!-- Summernote for Itinerary -->
<link href="https://cdn.jsdelivr.net/npm/summernote@0.8.18/dist/summernote-bs4.min.css" rel="stylesheet">

<style>
    .bg-package { background-color: #6c757d !important; color: #fff; }
    .crm-card { background: #fff; border-radius: 8px; border: 1px solid #dee2e6; margin-bottom: 20px; box-shadow: 0 2px 4px rgba(0,0,0,.05); }
    .crm-card-header { padding: 12px 15px; font-weight: bold; border-bottom: 1px solid #eee; }
    .crm-card-body { padding: 15px; }
    .section-heading { font-size: 14px; font-weight: 700; text-transform: uppercase; color: #555; margin-bottom: 15px; display: block; border-bottom: 1px solid #f0f0f0; padding-bottom: 5px; }
    .btn-xs { padding: 2px 8px; font-size: 11px; }
</style>

<div class="content-wrapper p-3">
    <form action="estimate_save.php" method="POST" id="packageForm">
        <input type="hidden" name="lead_id" value="<?= $leadId ?>">
        <input type="hidden" name="estimate_type" value="Package">

        <div class="d-flex justify-content-between align-items-center mb-3">
            <h4><i class="fas fa-box-open text-secondary"></i> Create Full Package Estimate</h4>
            <div>
                <a href="view_lead.php?id=<?= $leadId ?>" class="btn btn-dark btn-sm">Cancel</a>
                <button type="submit" class="btn btn-success btn-sm"><i class="fas fa-check"></i> Save Package</button>
            </div>
        </div>

        <!-- 1. Billed To Section -->
        <div class="row">
            <div class="col-md-8 mx-auto">
                <div class="crm-card border-primary">
                    <div class="crm-card-body">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
                            <span class="section-heading text-primary" style="margin-bottom: 0;">Billed To (Customer Details)</span>
                            <button type="button" class="btn btn-primary btn-sm" onclick="openCustomerModal()" style="margin-top: 0;">
                                <i class="fas fa-edit"></i> Edit Details
                            </button>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-2">
                                <label class="small font-weight-bold">Customer Name *</label>
                                <input type="text" name="customer_name" id="customer_name_display" class="form-control" value="<?= htmlspecialchars($lead['name']) ?>" required readonly style="background: #f0f0f0;">
                            </div>
                            <div class="col-md-6 mb-2">
                                <label class="small font-weight-bold">Mobile Number *</label>
                                <input type="text" name="mobile" id="mobile_display" class="form-control" value="<?= htmlspecialchars($lead['mobile']) ?>" required readonly style="background: #f0f0f0;">
                            </div>
                            <div class="col-md-6 mt-2">
                                <label class="small font-weight-bold">Email Address</label>
                                <input type="email" name="email" id="email_display" class="form-control" value="<?= htmlspecialchars($lead['email']) ?>" readonly style="background: #f0f0f0;">
                            </div>
                            <div class="col-md-6 mt-2">
                                <label class="small font-weight-bold">Website / Source</label>
                                <select name="website" class="form-control">
                                    <option value="junglesafaribharat.com">junglesafaribharat.com</option>
                                    <option value="penchsafari.com">penchsafari.com</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- 2. Package Summary -->
        <div class="crm-card">
            <div class="crm-card-header bg-package text-white">Package Overview</div>
            <div class="crm-card-body">
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="small font-weight-bold">Package Name / Title</label>
                        <input type="text" name="package" class="form-control" placeholder="e.g. Wildlife Special: Jim Corbett + Nainital" value="<?= htmlspecialchars($lead['package'] ?? '') ?>">
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="small font-weight-bold">Destination(s)</label>
                        <input type="text" name="destination" class="form-control" placeholder="e.g. Corbett, Nainital" value="<?= htmlspecialchars($lead['city'] ?? '') ?>">
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="small font-weight-bold">Duration</label>
                        <input type="text" name="service_data[duration]" class="form-control" placeholder="e.g. 3N / 4D">
                    </div>

                    <div class="col-md-3 mb-3">
                        <label class="small font-weight-bold">Travel Date</label>
                        <input type="date" name="service_data[travel_date]" class="form-control" value="<?= $lead['travel_date'] ?>">
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="small font-weight-bold">Total Adults</label>
                        <input type="number" name="service_data[adults]" class="form-control" value="<?= $lead['adults'] ?>">
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="small font-weight-bold">Total Children</label>
                        <input type="number" name="service_data[childs]" class="form-control" value="0">
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="small font-weight-bold">Reporting Point</label>
                        <input type="text" name="service_data[reporting]" class="form-control" placeholder="e.g. Delhi Airport">
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="small font-weight-bold">GST %</label>
                        <input type="number" name="gst" class="form-control" value="18" min="0" max="100" step="0.01">
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="small font-weight-bold mandatory-field">Payment Type</label>
                        <select name="payment_type" class="form-control" required>
                            <option value="">Select</option>
                            <option value="Full">Full Payment</option>
                            <option value="50%">50% Advance</option>
                            <option value="75%">75% Advance</option>
                            <option value="100%">100% Advance</option>
                        </select>
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="small font-weight-bold mandatory-field">Payment Mode</label>
                        <select name="payment_mode" class="form-control" required>
                            <option value="">Select</option>
                            <option value="Cash">Cash</option>
                            <option value="Cheque">Cheque</option>
                            <option value="Bank Transfer">Bank Transfer</option>
                            <option value="Credit Card">Credit Card</option>
                            <option value="Debit Card">Debit Card</option>
                            <option value="UPI">UPI</option>
                            <option value="Others">Others</option>
                        </select>
                    </div>
                </div>
            </div>
        </div>

        <!-- 3. Dynamic Pricing Items -->
        <div class="crm-card">
            <div class="crm-card-header bg-secondary text-white">Costing Breakup</div>
            <div class="card-body p-0">
                <table class="table table-sm table-striped mb-0" id="itemsTable">
                    <thead>
                        <tr>
                            <th>Particular / Service Description</th>
                            <th style="width: 150px;">Amount (₹)</th>
                            <th style="width: 100px;">GST %</th>
                            <th style="width: 50px;"></th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td><input type="text" name="items[0][particular]" class="form-control form-control-sm" value="Total Land Package Cost"></td>
                            <td><input type="number" name="items[0][amount]" class="form-control form-control-sm price-input" value="0" oninput="calculateTotal()"></td>
                            <td><input type="number" name="items[0][rate]" class="form-control form-control-sm" value="5"></td>
                            <td></td>
                        </tr>
                    </tbody>
                </table>
                <div class="p-2 border-top">
                    <button type="button" class="btn btn-outline-secondary btn-xs" onclick="addItemRow()">+ Add Line Item</button>
                </div>
            </div>
        </div>

        <!-- 4. Inclusions / Exclusions -->
        <div class="row">
            <div class="col-md-6">
                <div class="crm-card">
                    <div class="crm-card-header bg-light small font-weight-bold text-success">What is Included</div>
                    <div class="crm-card-body p-0">
                        <table class="table table-sm mb-0" id="incTable">
                            <tbody>
                                <tr><td><input type="text" name="inclusions[]" class="form-control form-control-sm" value="Stay in Luxury Resort"></td></tr>
                                <tr><td><input type="text" name="inclusions[]" class="form-control form-control-sm" value="All Meals (Breakfast, Lunch & Dinner)"></td></tr>
                                <tr><td><input type="text" name="inclusions[]" class="form-control form-control-sm" value="1 Exclusive Jeep Safari"></td></tr>
                            </tbody>
                        </table>
                        <button type="button" class="btn btn-link btn-xs" onclick="addListRow('incTable')">+ Add Inclusion</button>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="crm-card">
                    <div class="crm-card-header bg-light small font-weight-bold text-danger">What is Excluded</div>
                    <div class="crm-card-body p-0">
                        <table class="table table-sm mb-0" id="excTable">
                            <tbody>
                                <tr><td><input type="text" name="exclusions[]" class="form-control form-control-sm" value="Any personal expenses"></td></tr>
                                <tr><td><input type="text" name="exclusions[]" class="form-control form-control-sm" value="Tips & Porterage"></td></tr>
                            </tbody>
                        </table>
                        <button type="button" class="btn btn-link btn-xs" onclick="addListRow('excTable')">+ Add Exclusion</button>
                    </div>
                </div>
            </div>
        </div>

        <!-- 5. Detailed Itinerary -->
        <div class="crm-card">
            <div class="crm-card-header bg-light small font-weight-bold">Day-wise Itinerary Details</div>
            <div class="crm-card-body p-0">
                <textarea name="details" class="summernote"></textarea>
            </div>
        </div>

        <!-- Calculation Summary -->
        <div class="row">
            <div class="col-md-4 ml-auto">
                <div class="p-3 bg-light border rounded text-right shadow-sm">
                    <div class="mb-1 text-muted">Subtotal (Excl. Tax): <span id="subtotalDisp">₹ 0</span></div>
                    <hr class="my-1">
                    <div class="h3 text-success font-weight-bold">Grand Total: <span id="grandTotalDisp">₹ 0</span></div>
                    <input type="hidden" name="amount" id="base_amount_hidden" value="0">
                </div>
            </div>
        </div>
    </form>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/summernote@0.8.18/dist/summernote-bs4.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
$(document).ready(function() {
    $('.summernote').summernote({ 
        height: 180,
        placeholder: 'Write Day 1, Day 2, Day 3 plans here...'
    });
});

function addItemRow() {
    let i = $('#itemsTable tbody tr').length;
    let row = `<tr>
        <td><input type="text" name="items[\${i}][particular]" class="form-control form-control-sm"></td>
        <td><input type="number" name="items[\${i}][amount]" class="form-control form-control-sm price-input" oninput="calculateTotal()"></td>
        <td><input type="number" name="items[\${i}][rate]" class="form-control form-control-sm" value="5"></td>
        <td><button type="button" class="btn btn-danger btn-xs" onclick="$(this).closest('tr').remove();calculateTotal();"><i class="fas fa-times"></i></button></td>
    </tr>`;
    $('#itemsTable tbody').append(row);
}

function addListRow(id) {
    let name = (id === 'incTable') ? 'inclusions[]' : 'exclusions[]';
    $(`#\${id} tbody`).append(`<tr><td><input type="text" name="\${name}" class="form-control form-control-sm"></td><td><button type="button" class="btn btn-danger btn-xs" onclick="$(this).closest('tr').remove();"><i class="fas fa-times"></i></button></td></tr>`);
}

function calculateTotal() {
    let total = 0;
    $('.price-input').each(function() {
        total += parseFloat($(this).val()) || 0;
    });
    $('#subtotalDisp').text('₹ ' + total.toLocaleString('en-IN'));
    $('#grandTotalDisp').text('₹ ' + total.toLocaleString('en-IN'));
    $('#base_amount_hidden').val(total);
}

// ===== FORM SUBMISSION WITH AJAX =====
$('#packageForm').on('submit', function(e) {
    e.preventDefault();
    
    let errors = [];
    if(!$('[name="customer_name"]').val()) errors.push('Customer name is required');
    if(!$('[name="mobile"]').val()) errors.push('Mobile number is required');
    if(!$('[name="email"]').val()) errors.push('Email is required');
    if($('#base_amount_hidden').val() <= 0) errors.push('Total amount must be > 0');
    
    if(errors.length > 0) {
        let html = errors.map(er => '<li>' + er + '</li>').join('');
        Swal.fire({
            icon: 'error',
            title: 'Validation Error!',
            html: '<ul style="text-align:left;">' + html + '</ul>'
        });
        return false;
    }
    
    // Submit via AJAX
    const formData = new FormData(this);
    const btn = $(this).find('button[type="submit"]');
    const originalText = btn.html();
    
    btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Processing...');
    
    fetch('estimate_save.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            Swal.fire({
                icon: 'success',
                title: 'Success!',
                text: data.message,
                allowOutsideClick: false,
                didClose: () => {
                    window.location.href = data.redirect;
                }
            });
        } else {
            Swal.fire({
                icon: 'error',
                title: 'Error!',
                text: data.message
            });
            btn.prop('disabled', false).html(originalText);
        }
    })
    .catch(error => {
        Swal.fire({
            icon: 'error',
            title: 'Error!',
            text: 'An unexpected error occurred: ' + error.message
        });
        btn.prop('disabled', false).html(originalText);
    });
});
</script>

<!-- ═══ CUSTOMER MODAL ═══ -->
<div class="modal fade" id="customerModal" tabindex="-1" role="dialog" data-backdrop="static" data-keyboard="false">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <form id="modalCustomerForm" onsubmit="saveCustomerModal(event)">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-user-circle"></i> Customer Information</h5>
                    <button type="button" class="close" data-dismiss="modal" onclick="$('#customerModal').modal('hide');">
                        <span>&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="font-weight-bold">Name *</label>
                                <input type="text" id="m_name" class="form-control" required value="<?= htmlspecialchars($lead['name'] ?? '') ?>">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="font-weight-bold">Phone Number *</label>
                                <input type="text" id="m_phone" class="form-control" required value="<?= htmlspecialchars($lead['mobile'] ?? '') ?>" pattern="[6-9]\d{9}">
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="font-weight-bold">Email *</label>
                                <input type="email" id="m_email" class="form-control" required value="<?= htmlspecialchars($lead['email'] ?? '') ?>">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="font-weight-bold">State *</label>
                                <input type="text" id="m_state" class="form-control" required value="<?= htmlspecialchars($lead['state'] ?? '') ?>">
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-12">
                            <div class="form-group">
                                <label class="font-weight-bold">Address *</label>
                                <textarea id="m_address" class="form-control" required rows="2"><?= htmlspecialchars($lead['address'] ?? '') ?></textarea>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="font-weight-bold">Country *</label>
                                <input type="text" id="m_country" class="form-control" required value="<?= htmlspecialchars($lead['country'] ?? 'India') ?>">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Company</label>
                                <input type="text" id="m_company" class="form-control" value="<?= htmlspecialchars($lead['company'] ?? '') ?>">
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>GSTIN</label>
                        <input type="text" id="m_gstin" class="form-control" placeholder="e.g. 27AABCT1234H1Z5" value="<?= htmlspecialchars($lead['gstin'] ?? '') ?>">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal" onclick="$('#customerModal').modal('hide');">Close</button>
                    <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-check-circle"></i> Save & Continue</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// Open Customer Modal
function openCustomerModal() {
    $('#customerModal').modal('show');
}

// Save Customer Modal via AJAX
function saveCustomerModal(e) {
    e.preventDefault();
    
    if(!$('#m_name').val() || !$('#m_phone').val() || !$('#m_email').val() || !$('#m_state').val() || !$('#m_address').val()) {
        Swal.fire({
            icon: 'warning',
            title: 'Missing Fields',
            text: 'Please fill all mandatory fields (*)'
        });
        return;
    }
    
    const leadId = <?= (int)$leadId ?>;
    const formData = new FormData();
    formData.append('lead_id', leadId);
    formData.append('name', $('#m_name').val());
    formData.append('phone', $('#m_phone').val());
    formData.append('email', $('#m_email').val());
    formData.append('state', $('#m_state').val());
    formData.append('address', $('#m_address').val());
    formData.append('country', $('#m_country').val() || 'India');
    
    fetch('save_customer.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            fillCustomerData();
            $('#customerModal').modal('hide');
            Swal.fire({
                icon: 'success',
                title: 'Success!',
                text: 'Customer details saved successfully!'
            });
        } else {
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: data.message || 'Failed to save customer details'
            });
        }
    })
    .catch(error => {
        Swal.fire({
            icon: 'error',
            title: 'Error',
            text: 'An error occurred: ' + error.message
        });
    });
}

// Fill Customer Data into form
function fillCustomerData() {
    document.getElementById('customer_name_display').value = $('#m_name').val();
    document.getElementById('mobile_display').value = $('#m_phone').val();
    document.getElementById('email_display').value = $('#m_email').val();
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>