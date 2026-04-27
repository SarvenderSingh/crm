<?php
/**
 * leads/estimate_safari.php — Create Safari Estimate
 * FIXED: With full validation and error handling
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth_guard.php';
requireLogin();

$pdo = db();
$leadId = (int)($_GET['lead_id'] ?? 0);

// Lead ki basic details fetch karna
if ($leadId > 0) {
    $stmt = $pdo->prepare("SELECT * FROM leads WHERE id = ? AND is_deleted = 0");
    $stmt->execute([$leadId]);
    $lead = $stmt->fetch();
    if (!$lead) {
        die("<div class='alert alert-danger m-3'>Lead not found or deleted!</div>");
    }
} else {
    die("<div class='alert alert-danger m-3'>Invalid lead ID!</div>");
}

$pageTitle = 'Create Safari Estimate';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<!-- Summernote CSS -->
<link href="https://cdn.jsdelivr.net/npm/summernote@0.8.18/dist/summernote-lite.min.css" rel="stylesheet">

<style>
    .bg-brown { background-color: #8d6e63 !important; color: #fff; }
    .crm-card { background: #fff; border-radius: 8px; border: 1px solid #dee2e6; margin-bottom: 20px; box-shadow: 0 2px 4px rgba(0,0,0,.05); }
    .crm-card-header { padding: 12px 15px; font-weight: bold; border-bottom: 1px solid #eee; }
    .crm-card-body { padding: 15px; }
    .alert-validation { display: none; margin-bottom: 15px; }
    .mandatory-field::after { content: ' *'; color: red; font-weight: bold; }
</style>

<div class="content-wrapper p-3">
    <!-- Validation Alert -->
   <div id="validationAlert" class="alert alert-danger alert-validation" role="alert">
        <h5><i class="fas fa-exclamation-circle"></i> Please fix the following errors:</h5>
        <ul id="validationList" style="margin-bottom: 0;"></ul>
    </div>

    <form action="estimate_save.php" method="POST" id="safariForm" novalidate>
        <!-- Hidden inputs for backend -->
        <input type="hidden" name="lead_id" value="<?= $leadId ?>">
        <input type="hidden" name="estimate_type" value="Safari">

        <div class="d-flex justify-content-between align-items-center mb-3">
            <h4><i class="fas fa-paw" style="color: #8d6e63;"></i> Create Safari Estimate</h4>
            <div>
                <a href="view_lead.php?id=<?= $leadId ?>" class="btn btn-dark btn-sm">Cancel</a>
                <button type="submit" class="btn btn-success btn-sm"><i class="fas fa-check"></i> Save Estimate</button>
            </div>
        </div>

        <!-- 1. Billed To Section (MANDATORY) -->
        <div class="row">
            <div class="col-md-8 mx-auto">
                <div class="crm-card border-primary">
                    <div class="crm-card-body">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
                            <span class="text-primary font-weight-bold">Billed To (Customer Details) <span class="text-danger">*</span></span>
                            <button type="button" class="btn btn-primary btn-sm" onclick="openCustomerModal()">
                                <i class="fas fa-edit"></i> Edit Details
                            </button>
                        </div>
                        <div class="row mt-3">
                            <div class="col-md-6 mb-2">
                                <label class="small font-weight-bold mandatory-field">Customer Name</label>
                                <input type="text" name="customer_name" id="customer_name_display" class="form-control" value="<?= htmlspecialchars($lead['name']) ?>" required readonly style="background: #f0f0f0;">
                            </div>
                            <div class="col-md-6 mb-2">
                                <label class="small font-weight-bold mandatory-field">Mobile Number</label>
                                <input type="text" name="mobile" id="mobile_display" class="form-control" value="<?= htmlspecialchars($lead['mobile']) ?>" required readonly style="background: #f0f0f0;">
                            </div>
                            <div class="col-md-6">
                                <label class="small font-weight-bold mandatory-field">Email Address</label>
                                <input type="email" name="email" id="email_display" class="form-control" value="<?= htmlspecialchars($lead['email']) ?>" required readonly style="background: #f0f0f0;">
                            </div>
                            <div class="col-md-6">
                                <label class="small font-weight-bold">Website / Source</label>
                                <select name="website" class="form-control">
                                    <option value="junglesafaribharat.com">junglesafaribharat.com</option>
                                    <option value="penchsafari.com">penchsafari.com</option>
                                    <option value="ranthamborebooking.in">ranthamborebooking.in</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- 2. Safari Details (MANDATORY) -->
        <div class="crm-card">
            <div class="crm-card-header bg-brown text-white">Safari Details <span class="text-danger">*</span></div>
            <div class="crm-card-body">
                <div class="row">
                    <div class="col-md-12 mb-3">
                        <label class="font-weight-bold mandatory-field">Choose National Park / Sanctuary</label>
                        <select id="sanctuary_select" class="form-control" name="service_data[sanctuary]" onchange="showSanctuaryFields(this.value)" required>
                            <option value="">-- Select Sanctuary --</option>
                            <option value="gir">Gir National Park</option>
                            <option value="jim">Jim Corbett</option>
                            <option value="ranthambore">Ranthambore</option>
                        </select>
                    </div>
                </div>

                <!-- Gir Fields -->
                <div id="fields_gir" class="row sanctuary-fields" style="display:none;">
                    <div class="col-md-3 mb-2"><label class="small">Mode</label><select name="service_data[gir_mode]" class="form-control"><option>Jeep</option><option>Bus</option></select></div>
                    <div class="col-md-3 mb-2"><label class="small">Zone</label><select name="service_data[gir_zone]" class="form-control"><option>Gir Jungle Trail</option><option>Devalia Park</option></select></div>
                    <div class="col-md-3 mb-2"><label class="small mandatory-field">Date</label><input type="date" name="service_data[gir_date]" class="form-control" value="<?= $lead['travel_date'] ?>"></div>
                    <div class="col-md-3 mb-2"><label class="small">No. of Jeeps</label><input type="number" name="service_data[gir_jeeps]" class="form-control" value="1" min="1"></div>
                </div>

                <!-- Jim Corbett Fields -->
                <div id="fields_jim" class="row sanctuary-fields" style="display:none;">
                    <div class="col-md-3 mb-2"><label class="small mandatory-field">Area</label><select name="service_data[jim_area]" class="form-control" required><option>Bijrani</option><option>Dhikala</option><option>Jhirna</option></select></div>
                    <div class="col-md-3 mb-2"><label class="small mandatory-field">Time</label><select name="service_data[jim_time]" class="form-control" required><option>Morning</option><option>Evening</option></select></div>
                    <div class="col-md-3 mb-2"><label class="small mandatory-field">Total Persons</label><input type="number" name="service_data[jim_pax]" class="form-control" value="<?= $lead['adults'] ?>" min="1" required></div>
                    <div class="col-md-3 mb-2"><label class="small mandatory-field">Date</label><input type="date" name="service_data[jim_date]" class="form-control" value="<?= $lead['travel_date'] ?>" required></div>
                </div>

                <!-- Ranthambore Fields -->
                <div id="fields_ranthambore" class="row sanctuary-fields" style="display:none;">
                    <div class="col-md-3 mb-2"><label class="small mandatory-field">Vehicle</label><select name="service_data[rt_mode]" class="form-control" required><option>Jeep</option><option>Canter</option></select></div>
                    <div class="col-md-3 mb-2"><label class="small mandatory-field">Zone</label><input type="text" name="service_data[rt_zone]" class="form-control" placeholder="Zone 1-10" required></div>
                    <div class="col-md-3 mb-2"><label class="small mandatory-field">Date</label><input type="date" name="service_data[rt_date]" class="form-control" value="<?= $lead['travel_date'] ?>" required></div>
                    <div class="col-md-3 mb-2"><label class="small mandatory-field">Time</label><select name="service_data[rt_time]" class="form-control" required><option>Morning</option><option>Evening</option></select></div>
                </div>

                <!-- Payment & GST Settings -->
                <div class="row mt-3">
                    <div class="col-md-3 mb-2">
                        <label class="small font-weight-bold">GST %</label>
                        <input type="number" name="gst" class="form-control" value="18" min="0" max="100" step="0.01">
                    </div>
                    <div class="col-md-3 mb-2">
                        <label class="small font-weight-bold mandatory-field">Payment Type</label>
                        <select name="payment_type" class="form-control" required>
                            <option value="">Select Payment Type</option>
                            <option value="Full">Full Payment</option>
                            <option value="50%">50% Advance</option>
                            <option value="75%">75% Advance</option>
                            <option value="100%">100% Advance</option>
                        </select>
                    </div>
                    <div class="col-md-3 mb-2">
                        <label class="small font-weight-bold mandatory-field">Payment Mode</label>
                        <select name="payment_mode" class="form-control" required>
                            <option value="">Select Payment Mode</option>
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

        <!-- 3. Payment Particulars (MANDATORY) -->
        <div class="crm-card">
            <div class="crm-card-header bg-secondary text-white">Payment Particulars <span class="text-danger">*</span></div>
            <div class="crm-card-body p-0">
                <table class="table table-sm table-striped mb-0" id="itemsTable">
                    <thead>
                        <tr>
                            <th>Particular Description</th>
                            <th style="width: 150px;">Amount (₹)</th>
                            <th style="width: 100px;">GST %</th>
                            <th style="width: 50px;"></th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td><input type="text" name="items[0][particular]" class="form-control form-control-sm" value="Safari Permit and Entry Charges" required></td>
                            <td><input type="number" name="items[0][amount]" class="form-control form-control-sm price-input" value="0" min="0" oninput="calculateTotal()" required></td>
                            <td><input type="number" name="items[0][rate]" class="form-control form-control-sm" value="5" min="0" max="100"></td>
                            <td></td>
                        </tr>
                    </tbody>
                </table>
                <div class="p-2 border-top">
                    <button type="button" class="btn btn-outline-secondary btn-sm" onclick="addItemRow()">+ Add Row</button>
                </div>
            </div>
        </div>

        <!-- 4. Inclusions & Exclusions -->
        <div class="row">
            <div class="col-md-6">
                <div class="crm-card">
                    <div class="crm-card-header bg-light small font-weight-bold">Inclusions</div>
                    <div class="crm-card-body p-0">
                        <table class="table table-sm mb-0" id="incTable">
                            <tbody><tr><td><input type="text" name="inclusions[]" class="form-control form-control-sm" value="Safari Permit Charges"></td></tr></tbody>
                        </table>
                        <button type="button" class="btn btn-link btn-sm" onclick="addListRow('incTable')">+ Add Inclusion</button>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="crm-card">
                    <div class="crm-card-header bg-light small font-weight-bold">Exclusions</div>
                    <div class="crm-card-body p-0">
                        <table class="table table-sm mb-0" id="excTable">
                            <tbody><tr><td><input type="text" name="exclusions[]" class="form-control form-control-sm" value="Camera Fees & Personal Expenses"></td></tr></tbody>
                        </table>
                        <button type="button" class="btn btn-link btn-sm" onclick="addListRow('excTable')">+ Add Exclusion</button>
                    </div>
                </div>
            </div>
        </div>

        <!-- 5. Internal Notes -->
        <div class="crm-card">
            <div class="crm-card-header bg-light small font-weight-bold">Itinerary Details & Special Requests</div>
            <div class="crm-card-body p-0">
                <textarea name="details" class="summernote"></textarea>
            </div>
        </div>

        <!-- Final Calculation Card -->
        <div class="row">
            <div class="col-md-4 ml-auto">
                <div class="p-3 bg-light border rounded">
                    <div class="mb-2">Subtotal: <strong id="subtotalDisp">₹ 0</strong></div>
                    <div class="h5 text-success font-weight-bold">Total: <span id="grandTotalDisp">₹ 0</span></div>
                    <input type="hidden" name="amount" id="base_amount_hidden" value="0">
                </div>
            </div>
        </div>

        <!-- Submit Button -->
        <div class="row mt-4 mb-5">
            <div class="col-md-12 text-center">
                <hr>
                <button type="submit" class="btn btn-success btn-lg px-5 shadow"><i class="fas fa-check-circle"></i> Save & Generate Estimate</button>
            </div>
        </div>
    </form>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/summernote@0.8.18/dist/summernote-lite.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
$(document).ready(function() {
    $('.summernote').summernote({ height: 120, toolbar: [['style',['bold','italic']],['para',['ul','ol']]] });
});

function showSanctuaryFields(val) {
    $('.sanctuary-fields').hide();
    if(val) $('#fields_' + val).show();
}

function addItemRow() {
    let i = $('#itemsTable tbody tr').length;
    let row = `<tr>
        <td><input type="text" name="items[${i}][particular]" class="form-control form-control-sm" required></td>
        <td><input type="number" name="items[${i}][amount]" class="form-control form-control-sm price-input" value="0" min="0" oninput="calculateTotal()" required></td>
        <td><input type="number" name="items[${i}][rate]" class="form-control form-control-sm" value="5" min="0" max="100"></td>
        <td><button type="button" class="btn btn-danger btn-sm" onclick="$(this).closest('tr').remove();calculateTotal();"><i class="fas fa-times"></i></button></td>
    </tr>`;
    $('#itemsTable tbody').append(row);
}

function addListRow(id) {
    let name = (id === 'incTable') ? 'inclusions[]' : 'exclusions[]';
    $(`#${id} tbody`).append(`<tr><td><input type="text" name="${name}" class="form-control form-control-sm"></td><td><button type="button" class="btn btn-danger btn-sm" onclick="$(this).closest('tr').remove();"><i class="fas fa-times"></i></button></td></tr>`);
}

function calculateTotal() {
    let total = 0;
    $('.price-input').each(function() {
        total += parseFloat($(this).val()) || 0;
    });
    $('#subtotalDisp').text('₹ ' + total.toLocaleString('en-IN'));
    $('#grandTotalDisp').text('₹ ' + total.toLocaleString('en-IN'));
    $('#base_amount_hidden').val(total.toFixed(2));
}

// ===== FORM VALIDATION & AJAX SUBMISSION =====
$('#safariForm').on('submit', function(e) {
    e.preventDefault();  // Always prevent default
    
    let errors = [];
    if(!$('[name="customer_name"]').val()) errors.push('Customer name is required');
    if(!$('[name="mobile"]').val()) errors.push('Mobile number is required');
    if(!$('[name="email"]').val()) errors.push('Email is required');
    if(!$('[name="service_data[sanctuary]"]').val()) errors.push('Select a sanctuary/national park');
    
    let sanctuary = $('[name="service_data[sanctuary]"]').val();
    if(sanctuary === 'gir' && !$('[name="service_data[gir_date]"]').val()) errors.push('Gir safari date is required');
    if(sanctuary === 'jim' && !$('[name="service_data[jim_date]"]').val()) errors.push('Jim Corbett date is required');
    if(sanctuary === 'jim' && !$('[name="service_data[jim_pax]"]').val() || $('[name="service_data[jim_pax]"]').val() <= 0) errors.push('Jim Corbett persons count must be > 0');
    if(sanctuary === 'ranthambore' && !$('[name="service_data[rt_date]"]').val()) errors.push('Ranthambore date is required');
    if(sanctuary === 'ranthambore' && !$('[name="service_data[rt_zone]"]').val()) errors.push('Ranthambore zone is required');
    
    if($('#base_amount_hidden').val() <= 0) errors.push('Total amount must be > 0');
    
    if(errors.length > 0) {
        let html = errors.map(er => '<li>' + er + '</li>').join('');
        $('#validationList').html(html);
        $('#validationAlert').show();
        $('html, body').animate({scrollTop: 0}, 500);
        return false;
    }
    
    // Hide validation alert
    $('#validationAlert').hide();
    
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

calculateTotal();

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

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
