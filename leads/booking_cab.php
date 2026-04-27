<?php
/**
 * leads/booking_cab.php — Create Cab/Vehicle Booking
 * IMPROVED: Better UI, all fields included, modal on page load
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth_guard.php';
requireLogin();

$pdo = db();
$leadId = (int)($_GET['lead_id'] ?? 0);

// Fetch Lead Data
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

$pageTitle = 'Create Cab Booking';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<link href="https://cdn.jsdelivr.net/npm/summernote@0.8.18/dist/summernote-lite.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/css/select2.min.css" rel="stylesheet">

<style>
    .content-wrapper { background: #f8f9fa; padding: 20px; }
    .page-header { background: linear-gradient(135deg, #17a2b8 0%, #138496 100%); color: white; padding: 20px; border-radius: 8px; margin-bottom: 25px; box-shadow: 0 4px 6px rgba(0,0,0,.1); }
    .page-header h2 { margin: 0; font-weight: 700; }
    .page-header p { margin: 5px 0 0 0; font-size: 13px; opacity: 0.9; }
    
    .form-section { background: white; border-radius: 8px; padding: 20px; margin-bottom: 20px; border-left: 5px solid #17a2b8; box-shadow: 0 2px 4px rgba(0,0,0,.08); }
    .form-section h5 { font-weight: 700; color: #333; margin-bottom: 15px; padding-bottom: 10px; border-bottom: 2px solid #17a2b8; }
    
    .form-group label { font-weight: 600; color: #555; font-size: 13px; margin-bottom: 6px; }
    .form-control, .form-control:focus { border: 1px solid #dee2e6; border-radius: 5px; padding: 10px; font-size: 13px; }
    .form-control:focus { border-color: #17a2b8; box-shadow: 0 0 0 0.2rem rgba(23, 162, 184, 0.25); }
    
    .mandatory::after { content: ' *'; color: #dc3545; font-weight: bold; }
    .optional-field { color: #6c757d; font-size: 11px; }
    
    .customer-card { background: linear-gradient(135deg, #17a2b8 0%, #138496 100%); color: white; padding: 20px; border-radius: 8px; margin-bottom: 20px; }
    .customer-card h6 { margin: 0 0 10px 0; font-weight: 700; }
    .customer-card p { margin: 5px 0; font-size: 13px; }
    
    .table-responsive { margin-bottom: 15px; }
    table { font-size: 13px; }
    table th { background: #f8f9fa; font-weight: 600; border-top: 1px solid #dee2e6; }
    table td { vertical-align: middle; padding: 10px 8px; }
    
    .btn-add-row { background: #28a745; color: white; padding: 6px 12px; border-radius: 4px; font-size: 12px; cursor: pointer; border: none; }
    .btn-add-row:hover { background: #218838; }
    .btn-remove-row { background: #dc3545; color: white; padding: 4px 8px; border-radius: 3px; font-size: 11px; cursor: pointer; border: none; }
    .btn-remove-row:hover { background: #c82333; }
    
    .amount-summary { background: linear-gradient(135deg, #17a2b8 0%, #138496 100%); color: white; padding: 20px; border-radius: 8px; }
    .amount-row { display: flex; justify-content: space-between; margin-bottom: 10px; font-weight: 600; }
    .amount-row small { font-weight: 400; opacity: 0.9; }
    .grand-total { border-top: 2px solid rgba(255,255,255,0.3); padding-top: 10px; font-size: 18px; }
    
    .action-buttons { display: flex; gap: 10px; justify-content: center; padding: 20px 0; }
    .action-buttons button, .action-buttons a { padding: 12px 30px; font-weight: 600; border-radius: 5px; border: none; cursor: pointer; font-size: 14px; text-decoration: none; display: inline-block; }
    .btn-submit { background: #28a745; color: white; }
    .btn-submit:hover { background: #218838; }
    .btn-cancel { background: #6c757d; color: white; }
    .btn-cancel:hover { background: #5a6268; }
    
    .alert-validation { display: none; margin-bottom: 20px; }
    
    .modal-content { border: none; border-radius: 8px; }
    .modal-header { background: linear-gradient(135deg, #17a2b8 0%, #138496 100%); color: white; border: none; }
    .modal-header .close { color: white; opacity: 0.8; }
</style>

<div class="content-wrapper">
    <!-- Page Header -->
    <div class="page-header">
        <h2><i class="fas fa-calendar-check"></i> Create Cab Booking</h2>
        <p>Lead: <strong><?= htmlspecialchars($lead['name']) ?></strong> | Mobile: <strong><?= htmlspecialchars($lead['mobile']) ?></strong></p>
    </div>

    <!-- Validation Alert -->
    <div id="validationAlert" class="alert alert-danger alert-validation" role="alert">
        <h5><i class="fas fa-exclamation-circle"></i> Please fix the following errors:</h5>
        <ul id="validationList" style="margin-bottom: 0;"></ul>
    </div>

    <form id="cabForm" method="POST" action="booking_save.php" novalidate>
        <input type="hidden" name="lead_id" value="<?= htmlspecialchars($leadId) ?>">
        <input type="hidden" name="booking_type" value="Cab">

        <!-- 1. CUSTOMER DETAILS -->
        <div class="form-section">
            <h5><i class="fas fa-user-circle"></i> Billed To (Customer Details)</h5>
            
            <div id="customerEmptyState" style="text-align: center; padding: 30px;">
                <i class="fas fa-user-tie" style="font-size: 48px; color: #ccc; margin-bottom: 15px;"></i>
                <h6>Customer details required</h6>
                <p style="color: #6c757d; font-size: 12px;">Click below to add or edit customer information</p>
                <button type="button" class="btn btn-primary btn-sm" onclick="openCustomerModal()" style="margin-top: 10px;">
                    <i class="fas fa-plus-circle"></i> Add Customer Details
                </button>
            </div>

            <div id="customerFilledState" style="display: none;">
                <div class="customer-card" style="position: relative;">
                    <button type="button" class="btn btn-outline-light btn-sm" style="position: absolute; top: 10px; right: 10px;" onclick="openCustomerModal()">
                        <i class="fas fa-edit"></i> Edit
                    </button>
                    <h6 id="cust_name_display"></h6>
                    <p><i class="fas fa-phone"></i> <span id="cust_phone_display"></span></p>
                    <p><i class="fas fa-envelope"></i> <span id="cust_email_display"></span></p>
                    <p><i class="fas fa-map-marker-alt"></i> <span id="cust_address_display"></span></p>
                    <p><i class="fas fa-building"></i> <span id="cust_state_display"></span>, <span id="cust_country_display"></span></p>
                </div>

                <!-- Hidden fields -->
                <input type="hidden" name="customer_name" id="in_cust_name" required>
                <input type="hidden" name="mobile" id="in_cust_phone" required>
                <input type="hidden" name="email" id="in_cust_email" required>
                <input type="hidden" name="state" id="in_cust_state" required>
                <input type="hidden" name="country" id="in_cust_country" required>
                <input type="hidden" name="address" id="in_cust_address" required>
                <input type="hidden" name="company" id="in_cust_company">
                <input type="hidden" name="gstin" id="in_cust_gstin">
            </div>
        </div>

        <!-- 2. TRIP DETAILS -->
        <div class="form-section">
            <h5><i class="fas fa-road"></i> Trip Details <span class="mandatory"></span></h5>
            
            <div class="row">
                <div class="col-md-4">
                    <div class="form-group">
                        <label class="mandatory">Vehicle Type</label>
                        <select name="service_data[vehicle_type]" class="form-control" required>
                            <option value="">-- Select Vehicle --</option>
                            <option value="Jeep">Jeep</option>
                            <option value="Swift">Maruti Suzuki Swift</option>
                            <option value="Toyota Innova">Toyota Innova Crysta</option>
                            <option value="Force Traveller">Force Traveller</option>
                            <option value="Mini Bus">Mini Bus</option>
                        </select>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="form-group">
                        <label class="mandatory">Journey Start Date</label>
                        <input type="date" name="service_data[start_date]" class="form-control" value="<?= htmlspecialchars($lead['travel_date'] ?? '') ?>" onchange="calculateDays()" required>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="form-group">
                        <label class="mandatory">Journey End Date</label>
                        <input type="date" name="service_data[end_date]" class="form-control" onchange="calculateDays()" required>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-md-3">
                    <div class="form-group">
                        <label>No. of Days</label>
                        <input type="number" name="service_data[days]" id="noOfDays" class="form-control" value="0" readonly>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="form-group">
                        <label class="mandatory">Pickup Point</label>
                        <input type="text" name="service_data[pick_up]" class="form-control" placeholder="e.g. Delhi Airport" required>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="form-group">
                        <label class="mandatory">Drop Point</label>
                        <input type="text" name="service_data[drop]" class="form-control" placeholder="e.g. Jim Corbett Gate" required>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-md-3">
                    <div class="form-group">
                        <label>Pickup Time</label>
                        <input type="time" name="service_data[pickup_time]" class="form-control">
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="form-group">
                        <label class="mandatory">No. of Riders</label>
                        <input type="number" name="service_data[total_riders]" class="form-control" value="<?= htmlspecialchars($lead['adults'] ?? 1) ?>" min="1" required>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="form-group">
                        <label>No. of Cabs</label>
                        <input type="number" name="service_data[no_of_cab]" class="form-control" value="1" min="1">
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="form-group">
                        <label>Driver Instructions</label>
                        <input type="text" name="service_data[driver_notes]" class="form-control" placeholder="Special requests...">
                    </div>
                </div>
            </div>
        </div>

        <!-- 3. PRICING OPTIONS -->
        <div class="form-section">
            <h5><i class="fas fa-list"></i> Pricing Options <span class="mandatory"></span></h5>
            <div class="table-responsive">
                <table class="table table-bordered table-hover">
                    <thead>
                        <tr>
                            <th>Description</th>
                            <th style="width: 120px;">Amount (₹)</th>
                            <th style="width: 100px;">Discount %</th>
                            <th style="width: 100px;">Net Amount</th>
                            <th style="width: 70px;">Action</th>
                        </tr>
                    </thead>
                    <tbody id="pricingTableBody">
                        <!-- Rows added dynamically -->
                    </tbody>
                </table>
            </div>
            <button type="button" class="btn-add-row" onclick="addPricingRow()"><i class="fas fa-plus-circle"></i> Add Pricing Item</button>
        </div>

        <!-- 4. PAYMENT DETAILS -->
        <div class="form-section">
            <h5><i class="fas fa-credit-card"></i> Payment Details <span class="mandatory"></span></h5>
            
            <div class="row">
                <div class="col-md-6">
                    <div class="form-group">
                        <label class="mandatory">Payment Method</label>
                        <select name="payment_method" class="form-control" required>
                            <option value="">-- Select Payment Method --</option>
                            <option value="cash">Cash</option>
                            <option value="online">Online Transfer</option>
                            <option value="card">Credit/Debit Card</option>
                            <option value="partial">Partial Advance + Balance Later</option>
                        </select>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group">
                        <label class="mandatory">Advance Amount (%)</label>
                        <input type="number" name="advance_percent" class="form-control" value="50" min="0" max="100" required>
                    </div>
                </div>
            </div>
        </div>

        <!-- 5. AMOUNT SUMMARY -->
        <div class="amount-summary">
            <div class="amount-row">
                <span>Subtotal:</span>
                <span id="subtotalDisplay">₹ 0</span>
            </div>
            <div class="amount-row grand-total">
                <span>TOTAL BOOKING AMOUNT:</span>
                <span id="finalAmountDisplay">₹ 0</span>
            </div>
            <div class="amount-row" style="font-size: 12px; margin-top: 10px;">
                <span>Advance Payment:</span>
                <span id="advanceDisplay">₹ 0</span>
            </div>
            <div class="amount-row" style="font-size: 12px;">
                <span>Balance Amount:</span>
                <span id="balanceDisplay">₹ 0</span>
            </div>
            <input type="hidden" name="amount" id="finalAmountHidden" value="0">
        </div>

        <!-- ACTION BUTTONS -->
        <div class="action-buttons">
            <a href="view_lead.php?id=<?= htmlspecialchars($leadId) ?>" class="btn-cancel"><i class="fas fa-times-circle"></i> Cancel</a>
            <button type="submit" class="btn-submit"><i class="fas fa-save"></i> Save & Create Booking</button>
        </div>
    </form>
</div>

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
                                <label class="mandatory">Name</label>
                                <input type="text" id="m_name" class="form-control" required value="<?= htmlspecialchars($lead['name'] ?? '') ?>">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="mandatory">Phone Number</label>
                                <input type="text" id="m_phone" class="form-control" required value="<?= htmlspecialchars($lead['mobile'] ?? '') ?>" pattern="[6-9]\d{9}">
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="mandatory">Email</label>
                                <input type="email" id="m_email" class="form-control" required value="<?= htmlspecialchars($lead['email'] ?? '') ?>">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="mandatory">State</label>
                                <input type="text" id="m_state" class="form-control" required value="<?= htmlspecialchars($lead['state'] ?? '') ?>">
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-12">
                            <div class="form-group">
                                <label class="mandatory">Address</label>
                                <textarea id="m_address" class="form-control" required rows="2"><?= htmlspecialchars($lead['address'] ?? '') ?></textarea>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="mandatory">Country</label>
                                <input type="text" id="m_country" class="form-control" required value="<?= htmlspecialchars($lead['country'] ?? 'India') ?>">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="optional-field">Company</label>
                                <input type="text" id="m_company" class="form-control" value="<?= htmlspecialchars($lead['company'] ?? '') ?>">
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="optional-field">GSTIN</label>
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

<!-- SCRIPTS -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.0/dist/js/bootstrap.bundle.min.js"></script>

<script>

$(document).ready(function() {
    // Add initial row
    addPricingRow();
    checkAndLoadCustomerData();
});

function checkAndLoadCustomerData() {
    const hasName = '<?= htmlspecialchars($lead['name'] ?? '') ?>'.trim() !== '';
    const hasMobile = '<?= htmlspecialchars($lead['mobile'] ?? '') ?>'.trim() !== '';
    const hasEmail = '<?= htmlspecialchars($lead['email'] ?? '') ?>'.trim() !== '';
    
    if (hasName && hasMobile && hasEmail) {
        fillCustomerData();
    } else {
        openCustomerModal();
    }
}

function openCustomerModal() {
    $('#customerModal').modal('show');
}

function saveCustomerModal(e) {
    e.preventDefault();
    
    if(!$('#m_name').val() || !$('#m_phone').val() || !$('#m_email').val() || !$('#m_state').val() || !$('#m_address').val()) {
        alert('Please fill all mandatory fields (*)');
        return;
    }
    
    fillCustomerData();
    $('#customerModal').modal('hide');
}

function fillCustomerData() {
    const name = $('#m_name').val();
    const phone = $('#m_phone').val();
    const email = $('#m_email').val();
    const state = $('#m_state').val();
    const address = $('#m_address').val();
    const country = $('#m_country').val() || 'India';
    const company = $('#m_company').val() || '';
    const gstin = $('#m_gstin').val() || '';
    
    // Save to hidden fields
    $('#in_cust_name').val(name);
    $('#in_cust_phone').val(phone);
    $('#in_cust_email').val(email);
    $('#in_cust_state').val(state);
    $('#in_cust_address').val(address);
    $('#in_cust_country').val(country);
    $('#in_cust_company').val(company);
    $('#in_cust_gstin').val(gstin);
    
    // Display to user
    $('#cust_name_display').text(name);
    $('#cust_phone_display').text(phone);
    $('#cust_email_display').text(email);
    $('#cust_state_display').text(state);
    $('#cust_country_display').text(country);
    $('#cust_address_display').text(address);
    
    // Toggle display
    $('#customerEmptyState').hide();
    $('#customerFilledState').show();
}

function calculateDays() {
    const startDate = new Date($('input[name="service_data[start_date]"]').val());
    const endDate = new Date($('input[name="service_data[end_date]"]').val());
    
    if (!$('input[name="service_data[start_date]"]').val() || !$('input[name="service_data[end_date]"]').val()) {
        $('#noOfDays').val('0');
        return;
    }
    
    if (isNaN(startDate) || isNaN(endDate) || endDate < startDate) {
        $('#noOfDays').val('0');
        if (endDate < startDate) alert('End date must be after start date');
        return;
    }
    
    const diffTime = Math.abs(endDate - startDate);
    const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24)) + 1;
    $('#noOfDays').val(diffDays);
    calculateTotal();
}

let pricingRowIdx = 1;
function addPricingRow() {
    const rowId = 'pricing-row-' + pricingRowIdx;
    const html = `
        <tr id="${rowId}">
            <td><input type="text" name="items[${pricingRowIdx}][description]" class="form-control" placeholder="e.g. Cab rental"></td>
            <td><input type="number" name="items[${pricingRowIdx}][amount]" class="form-control itemAmount" value="0" min="0" onchange="calculateTotal()"></td>
            <td><input type="number" name="items[${pricingRowIdx}][discount]" class="form-control itemDiscount" value="0" min="0" max="100" onchange="calculateTotal()"></td>
            <td><span class="itemNetAmount">₹ 0</span></td>
            <td><button type="button" class="btn-remove-row" onclick="removeRow('${rowId}')"><i class="fas fa-trash"></i></button></td>
        </tr>
    `;
    $('#pricingTableBody').append(html);
    pricingRowIdx++;
}

function removeRow(rowId) {
    $('#' + rowId).remove();
    calculateTotal();
}

function calculateTotal() {
    let subtotal = 0;
    
    $('.itemAmount').each(function(idx) {
        const amount = parseFloat($(this).val()) || 0;
        const discountPercent = parseFloat($('.itemDiscount').eq(idx).val()) || 0;
        const discountAmount = (amount * discountPercent) / 100;
        const net = amount - discountAmount;
        subtotal += net;
        $('.itemNetAmount').eq(idx).text('₹ ' + net.toLocaleString('en-IN', {minimumFractionDigits: 2, maximumFractionDigits: 2}));
    });
    
    const advancePercent = parseFloat($('input[name="advance_percent"]').val()) || 50;
    const advanceAmount = (subtotal * advancePercent) / 100;
    const balanceAmount = subtotal - advanceAmount;
    
    $('#subtotalDisplay').text('₹ ' + subtotal.toLocaleString('en-IN', {minimumFractionDigits: 2, maximumFractionDigits: 2}));
    $('#finalAmountDisplay').text('₹ ' + subtotal.toLocaleString('en-IN', {minimumFractionDigits: 2, maximumFractionDigits: 2}));
    $('#advanceDisplay').text('₹ ' + advanceAmount.toLocaleString('en-IN', {minimumFractionDigits: 2, maximumFractionDigits: 2}));
    $('#balanceDisplay').text('₹ ' + balanceAmount.toLocaleString('en-IN', {minimumFractionDigits: 2, maximumFractionDigits: 2}));
    $('#finalAmountHidden').val(subtotal.toFixed(2));
}

$('#cabForm').on('submit', function(e) {
    const errors = [];
    
    if (!$('#in_cust_name').val()) errors.push('Customer details not provided');
    if (!$('select[name="service_data[vehicle_type]"]').val()) errors.push('Vehicle type is required');
    if (!$('input[name="service_data[start_date]"]').val()) errors.push('Journey start date is required');
    if (!$('input[name="service_data[end_date]"]').val()) errors.push('Journey end date is required');
    if (!$('input[name="service_data[pick_up]"]').val()) errors.push('Pickup point is required');
    if (!$('input[name="service_data[drop]"]').val()) errors.push('Drop point is required');
    if (!$('input[name="service_data[total_riders]"]').val() || parseInt($('input[name="service_data[total_riders]"]').val()) <= 0) errors.push('Number of riders must be > 0');
    if (!$('select[name="payment_method"]').val()) errors.push('Payment method is required');
    if ($('#finalAmountHidden').val() <= 0) errors.push('Total amount must be > 0');
    
    if (errors.length > 0) {
        e.preventDefault();
        $('#validationList').html(errors.map(err => '<li>' + err + '</li>').join(''));
        $('#validationAlert').show();
        window.scrollTo(0, 0);
        return false;
    }
});

$(document).ready(function() {
    calculateTotal();
    $('input[name="advance_percent"]').on('change', calculateTotal);
});

</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

<!-- CSS LINKS -->
<link href="https://cdn.jsdelivr.net/npm/summernote@0.8.18/dist/summernote-lite.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/css/select2.min.css" rel="stylesheet">

<style>
    .bg-booking { background-color: #17a2b8 !important; color: #fff; }
    .crm-card { background: #fff; border-radius: 8px; border: 1px solid #dee2e6; margin-bottom: 20px; box-shadow: 0 2px 4px rgba(0,0,0,.05); }
    .crm-card-header { padding: 12px 15px; font-weight: bold; border-bottom: 1px solid #eee; }
    .crm-card-body { padding: 15px; }
    .empty-customer-box { border: 1px solid #ddd; border-radius: 8px; padding: 30px; text-align: center; background: #fff; }
    .empty-customer-box .avatar-placeholder { width: 60px; height: 60px; background: #eef2f7; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; font-size: 24px; color: #a1b0c2; margin-bottom: 15px; }
    .filled-customer-box { background: #f8f9fa; border-left: 4px solid #17a2b8; padding: 15px; border-radius: 4px; }
    .select2-container .select2-selection--multiple { min-height: 38px; border: 1px solid #ced4da; }
    .note-editor.note-frame { border: 1px solid #ced4da; border-radius: 4px; }
    .note-toolbar { background-color: #f8f9fa; border-bottom: 1px solid #dee2e6; }
    .alert-validation { display: none; margin-bottom: 15px; }
    .mandatory-field::after { content: ' *'; color: red; font-weight: bold; }
</style>

<div class="content-wrapper p-3">
    <!-- Validation Alert -->
    <div id="validationAlert" class="alert alert-danger alert-validation" role="alert">
        <h5><i class="fas fa-exclamation-circle"></i> Please fix the following errors:</h5>
        <ul id="validationList" style="margin-bottom: 0;"></ul>
    </div>

    <form action="booking_save.php" method="POST" id="cabForm" novalidate>
        <input type="hidden" name="lead_id" value="<?= htmlspecialchars($leadId) ?>">
        <input type="hidden" name="booking_type" value="Cab">

        <div class="d-flex justify-content-between align-items-center mb-3">
            <h4><i class="fas fa-calendar-check text-info"></i> Create Cab Booking</h4>
            <div>
                <a href="view_lead.php?id=<?= htmlspecialchars($leadId) ?>" class="btn btn-dark btn-sm">Cancel</a>
                <button type="submit" class="btn btn-success btn-sm"><i class="fas fa-check"></i> Save Booking</button>
            </div>
        </div>

        <!-- 1. BILLED TO SECTION -->
        <div class="row">
            <div class="col-md-12 mb-4">
                <h5 class="font-weight-bold">Billed To (Customer Details) <span class="text-danger">*</span></h5>
                
                <!-- EMPTY STATE -->
                <div id="billedToEmptyState" class="empty-customer-box">
                    <div class="avatar-placeholder"><i class="fas fa-user"></i></div>
                    <h6 class="mb-3">Add Customer Details<br><small class="text-muted">(All fields marked * are mandatory)</small></h6>
                    <button type="button" class="btn btn-primary" onclick="openCustomerModal()">Add Customer Details</button>
                </div>

                <!-- FILLED STATE -->
                <div id="billedToFilledState" class="filled-customer-box" style="display: none;">
                    <div class="d-flex justify-content-between">
                        <h5 class="mb-1 text-primary" id="disp_name"></h5>
                        <button type="button" class="btn btn-sm btn-outline-primary" onclick="openCustomerModal()"><i class="fas fa-edit"></i> Edit</button>
                    </div>
                    <p class="mb-1"><i class="fas fa-phone-alt mr-2 text-muted"></i> <span id="disp_phone"></span></p>
                    <p class="mb-1"><i class="fas fa-envelope mr-2 text-muted"></i> <span id="disp_email"></span></p>
                    <p class="mb-1"><i class="fas fa-map-marker-alt mr-2 text-muted"></i> <span id="disp_address"></span></p>
                    <p class="mb-0"><i class="fas fa-building mr-2 text-muted"></i> <span id="disp_state"></span></p>

                    <!-- Hidden inputs for customer data -->
                    <input type="hidden" name="customer_name" id="in_name">
                    <input type="hidden" name="mobile" id="in_phone">
                    <input type="hidden" name="email" id="in_email">
                    <input type="hidden" name="state" id="in_state">
                    <input type="hidden" name="country" id="in_country">
                    <input type="hidden" name="address" id="in_address">
                </div>
            </div>
        </div>

        <!-- 2. TRIP DETAILS (MANDATORY) -->
        <div class="crm-card border-info">
            <div class="crm-card-header bg-booking">Trip Details <span class="text-danger">*</span></div>
            <div class="crm-card-body">
                <div class="row">
                    <div class="form-group col-sm-4">
                        <label class="mandatory-field">Vehicle Type</label>
                        <select class="form-control" name="service_data[vehicle_type]" required>
                            <option value="">-- Select Vehicle Type --</option>
                            <option value="Jeep">Jeep</option>
                            <option value="Maruti Suzuki Swift">Maruti Suzuki Swift</option>
                            <option value="Toyota Innova Crysta">Toyota Innova Crysta</option>
                            <option value="Force Traveller">Force Traveller</option>
                            <option value="Mini Bus">Mini Bus</option>
                        </select>
                    </div>
                    <div class="form-group col-sm-4">
                        <label class="mandatory-field">Journey Start Date</label>
                        <input type="date" class="form-control" name="service_data[start_date]" value="<?= htmlspecialchars($lead['travel_date'] ?? '') ?>" required>
                    </div>
                    <div class="form-group col-sm-4">
                        <label class="mandatory-field">Journey End Date</label>
                        <input type="date" class="form-control" name="service_data[end_date]" required>
                    </div>
                    <div class="form-group col-sm-4">
                        <label>No. of Days</label>
                        <input type="number" class="form-control" name="service_data[days]" value="0" readonly>
                    </div>
                    <div class="form-group col-sm-4">
                        <label class="mandatory-field">Pickup Point</label>
                        <input type="text" class="form-control" name="service_data[pick_up]" placeholder="e.g. Hotel XYZ, New Delhi" required>
                    </div>
                    <div class="form-group col-sm-4">
                        <label class="mandatory-field">Drop Point</label>
                        <input type="text" class="form-control" name="service_data[drop]" placeholder="e.g. Airport, Delhi" required>
                    </div>
                    <div class="form-group col-sm-4">
                        <label>Pickup Time</label>
                        <input type="time" class="form-control" name="service_data[pickup_time]">
                    </div>
                    <div class="form-group col-sm-4">
                        <label class="mandatory-field">No. of Riders</label>
                        <input type="number" class="form-control" name="service_data[total_riders]" value="<?= htmlspecialchars($lead['adults'] ?? 1) ?>" min="1" required>
                    </div>
                    <div class="form-group col-sm-4">
                        <label>No. of Cabs</label>
                        <input type="number" class="form-control" name="service_data[no_of_cab]" value="1" min="1">
                    </div>
                    <div class="form-group col-sm-12">
                        <label>Additional Notes</label>
                        <textarea class="form-control summernote" name="service_data[note]" rows="3"></textarea>
                    </div>
                </div>
            </div>
        </div>

        <!-- 3. PRICING OPTIONS (MANDATORY) -->
        <div class="card card-info mb-4">
            <div class="card-header bg-booking">
                <h3 class="card-title m-0 font-weight-bold" style="font-size: 16px;">Pricing Options <span class="text-danger">*</span></h3>
            </div>
            <div class="card-body p-0">
                <table id="option" class="table table-striped mb-0">
                    <thead>
                        <tr>
                            <th>Description</th>
                            <th style="width: 150px;">Amount (₹)</th>
                            <th style="width: 100px;">Discount %</th>
                            <th style="width: 80px;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr id="cab-option-row0">
                            <td><input type="text" name="items[0][particular]" placeholder="e.g. Cab Rental for 5 days" class="form-control" required></td>
                            <td><input type="number" name="items[0][amount]" placeholder="Amount" class="form-control amount" value="0" min="0" required></td>
                            <td><input type="number" name="items[0][rate]" placeholder="0" class="form-control discount" value="0" min="0" max="100"></td>
                            <td class="text-right"><button type="button" onclick="removeCabOption(0);" class="btn btn-danger btn-sm"><i class="fas fa-minus-circle"></i></button></td>
                        </tr>
                    </tbody>
                    <tfoot>
                        <tr>
                            <td colspan="4" class="text-right"><button type="button" onclick="addCabOption();" class="btn btn-secondary btn-sm"><i class="fas fa-plus-circle"></i> Add Option</button></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        <!-- 4. PAYMENT DETAILS -->
        <div class="crm-card border-info">
            <div class="crm-card-header bg-booking">Payment Details <span class="text-danger">*</span></div>
            <div class="crm-card-body">
                <div class="row">
                    <div class="form-group col-sm-6">
                        <label class="mandatory-field">Payment Method</label>
                        <select class="form-control" name="payment_method" required>
                            <option value="">-- Select Payment Method --</option>
                            <option value="cash">Cash</option>
                            <option value="online">Online Transfer</option>
                            <option value="card">Credit/Debit Card</option>
                            <option value="partial">Partial Advance + Balance Later</option>
                        </select>
                    </div>
                    <div class="form-group col-sm-6">
                        <label class="mandatory-field">Advance Amount (%)</label>
                        <input type="number" class="form-control" name="advance_percent" value="50" min="0" max="100" required>
                    </div>
                </div>
            </div>
        </div>

        <!-- 5. TOTAL CALCULATION -->
        <div class="row mt-4">
            <div class="col-md-8"></div>
            <div class="col-md-4">
                <div class="p-3 bg-light border rounded">
                    <div class="mb-2">Subtotal: <strong id="subtotalDisp">₹ 0</strong></div>
                    <div class="h5 text-success font-weight-bold border-top pt-2">Total: <span id="grandTotalDisp">₹ 0</span></div>
                    <input type="hidden" name="amount" id="base_amount_hidden" value="0">
                </div>
            </div>
        </div>

        <!-- 6. SUBMIT BUTTON -->
        <div class="row mt-4 mb-5">
            <div class="col-md-12 text-center">
                <hr>
                <button type="submit" class="btn btn-success btn-lg px-5 shadow"><i class="fas fa-check-circle"></i> Save & Create Booking</button>
            </div>
        </div>
    </form>
</div>

<!-- CUSTOMER MODAL -->
<div class="modal fade" id="customerModal" tabindex="-1" role="dialog" data-backdrop="static">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <form id="modalCustomerForm" onsubmit="saveCustomer(event)">
                <div class="modal-header" style="background:#17a2b8;color:white">
                    <h4 class="modal-title">Add Customer Details</h4>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label>Name <span class="text-danger">*</span></label>
                            <input type="text" id="m_name" class="form-control" required value="<?= htmlspecialchars($lead['name'] ?? '') ?>">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label>Phone Number <span class="text-danger">*</span></label>
                            <input type="text" id="m_phone" class="form-control" required value="<?= htmlspecialchars($lead['mobile'] ?? '') ?>" pattern="[6-9]\d{9}">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label>Email Id <span class="text-danger">*</span></label>
                            <input type="email" id="m_email" class="form-control" required value="<?= htmlspecialchars($lead['email'] ?? '') ?>">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label>Address <span class="text-danger">*</span></label>
                            <textarea class="form-control" id="m_address" required rows="2"></textarea>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label>State <span class="text-danger">*</span></label>
                            <input type="text" id="m_state" class="form-control" required value="<?= htmlspecialchars($lead['state'] ?? '') ?>">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label>Country <span class="text-danger">*</span></label>
                            <input type="text" id="m_country" class="form-control" required value="<?= htmlspecialchars($lead['country'] ?? 'India') ?>">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal" onclick="$('#customerModal').modal('hide');">Cancel</button>
                    <button type="submit" class="btn btn-info">Save & Continue</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- SCRIPTS -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/summernote@0.8.18/dist/summernote-lite.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/js/select2.min.js"></script>

<script>
$(document).ready(function() {
    $('.summernote').summernote({ height: 120, toolbar: [['style',['bold','italic','underline']],['para',['ul','ol']]] });
    $('#m_name').val() ? fillCustomerData() : openCustomerModal();
});

// ===== CUSTOMER FUNCTIONS =====
function openCustomerModal() { $('#customerModal').modal('show'); }

function saveCustomer(e) {
    e.preventDefault();
    if(!$('#m_name').val() || !$('#m_phone').val() || !$('#m_email').val()) {
        alert('Please fill all mandatory fields');
        return;
    }
    fillCustomerData();
    $('#customerModal').modal('hide');
}

function fillCustomerData() {
    $('#in_name').val($('#m_name').val());
    $('#in_phone').val($('#m_phone').val());
    $('#in_email').val($('#m_email').val());
    $('#in_state').val($('#m_state').val());
    $('#in_country').val($('#m_country').val()); 
    $('#in_address').val($('#m_address').val());
    $('#disp_name').text($('#m_name').val());
    $('#disp_phone').text($('#m_phone').val());
    $('#disp_email').text($('#m_email').val());
    $('#disp_address').text($('#m_address').val());
    $('#disp_state').text($('#m_state').val());
    $('#billedToEmptyState').hide();
    $('#billedToFilledState').show();
}

// ===== DATE CALCULATION =====
$('input[name="service_data[start_date]"], input[name="service_data[end_date]"]').on('change', function() {
    let start = new Date($('input[name="service_data[start_date]"]').val());
    let end = new Date($('input[name="service_data[end_date]"]').val());
    if(start && end && end >= start) {
        let diff = Math.ceil((end - start) / (1000 * 60 * 60 * 24)) + 1;
        $('input[name="service_data[days]"]').val(diff);
    }
});

// ===== OPTIONS MANAGEMENT =====
let cabOptIndex = 1;
function addCabOption() {
    let html = `<tr id="cab-option-row${cabOptIndex}">
        <td><input type="text" name="items[${cabOptIndex}][particular]" class="form-control" required></td>
        <td><input type="number" name="items[${cabOptIndex}][amount]" class="form-control amount" value="0" min="0" onchange="calculateTotal()"></td>
        <td><input type="number" name="items[${cabOptIndex}][rate]" class="form-control discount" value="0" min="0" max="100" onchange="calculateTotal()"></td>
        <td><button type="button" onclick="removeCabOption(${cabOptIndex})" class="btn btn-danger btn-sm">-</button></td>
    </tr>`;
    $('#option tbody').append(html);
    cabOptIndex++;
}
function removeCabOption(i) { $('#cab-option-row' + i).remove(); calculateTotal(); }

// ===== TOTAL CALCULATION =====
function calculateTotal() {
    let total = 0;
    $('.amount').each(function() { total += parseFloat($(this).val()) || 0; });
    $('#subtotalDisp').text('₹ ' + total.toLocaleString('en-IN'));
    $('#grandTotalDisp').text('₹ ' + total.toLocaleString('en-IN'));
    $('#base_amount_hidden').val(total.toFixed(2));
}

// ===== FORM VALIDATION =====
$('#cabForm').on('submit', function(e) {
    let errors = [];
    if(!$('#in_name').val()) errors.push('Customer details not provided');
    if(!$('input[name="service_data[vehicle_type]"]').val()) errors.push('Vehicle type is required');
    if(!$('input[name="service_data[start_date]"]').val()) errors.push('Start date is required');
    if(!$('input[name="service_data[end_date]"]').val()) errors.push('End date is required');
    if(!$('input[name="service_data[pick_up]"]').val()) errors.push('Pickup point is required');
    if(!$('input[name="service_data[drop]"]').val()) errors.push('Drop point is required');
    if(!$('input[name="service_data[total_riders]"]').val() || $('input[name="service_data[total_riders]"]').val() <= 0) errors.push('Number of riders must be > 0');
    if(!$('select[name="payment_method"]').val()) errors.push('Payment method is required');
    if($('#base_amount_hidden').val() <= 0) errors.push('Total amount must be > 0');
    
    if(errors.length > 0) {
        e.preventDefault();
        let html = errors.map(er => '<li>' + er + '</li>').join('');
        $('#validationList').html(html);
        $('#validationAlert').show();
        $('html, body').animate({scrollTop: 0}, 500);
    }
});

$('input, select, textarea').on('change', function() {
    calculateTotal();
});

calculateTotal();
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
