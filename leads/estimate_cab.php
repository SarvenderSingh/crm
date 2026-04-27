<?php
/**
 * leads/estimate_cab.php — Create Cab/Vehicle Estimate
 * IMPROVED: Better UI, validation on page load, all fields included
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

$pageTitle = 'Create Cab Estimate';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<link href="https://cdn.jsdelivr.net/npm/summernote@0.8.18/dist/summernote-lite.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/css/select2.min.css" rel="stylesheet">

<style>
    .content-wrapper { background: #f8f9fa; padding: 20px; }
    .page-header { background: linear-gradient(135deg, #ffc107 0%, #ff9800 100%); color: white; padding: 20px; border-radius: 8px; margin-bottom: 25px; box-shadow: 0 4px 6px rgba(0,0,0,.1); }
    .page-header h2 { margin: 0; font-weight: 700; }
    .page-header p { margin: 5px 0 0 0; font-size: 13px; opacity: 0.9; }
    
    .form-section { background: white; border-radius: 8px; padding: 20px; margin-bottom: 20px; border-left: 5px solid #ffc107; box-shadow: 0 2px 4px rgba(0,0,0,.08); }
    .form-section h5 { font-weight: 700; color: #333; margin-bottom: 15px; padding-bottom: 10px; border-bottom: 2px solid #ffc107; }
    
    .form-group label { font-weight: 600; color: #555; font-size: 13px; margin-bottom: 6px; }
    .form-control, .form-control:focus { border: 1px solid #dee2e6; border-radius: 5px; padding: 10px; font-size: 13px; }
    .form-control:focus { border-color: #ffc107; box-shadow: 0 0 0 0.2rem rgba(255, 193, 7, 0.25); }
    
    .mandatory::after { content: ' *'; color: #dc3545; font-weight: bold; }
    .optional-field { color: #6c757d; font-size: 11px; }
    
    .customer-card { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 20px; border-radius: 8px; margin-bottom: 20px; }
    .customer-card h6 { margin: 0 0 10px 0; font-weight: 700; }
    .customer-card p { margin: 5px 0; font-size: 13px; }
    .customer-card .edit-btn { position: absolute; top: 10px; right: 10px; }
    
    .table-responsive { margin-bottom: 15px; }
    table { font-size: 13px; }
    table th { background: #f8f9fa; font-weight: 600; border-top: 1px solid #dee2e6; }
    table td { vertical-align: middle; padding: 10px 8px; }
    
    .btn-add-row { background: #28a745; color: white; padding: 6px 12px; border-radius: 4px; font-size: 12px; cursor: pointer; border: none; }
    .btn-add-row:hover { background: #218838; }
    .btn-remove-row { background: #dc3545; color: white; padding: 4px 8px; border-radius: 3px; font-size: 11px; cursor: pointer; border: none; }
    .btn-remove-row:hover { background: #c82333; }
    
    .amount-summary { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 20px; border-radius: 8px; }
    .amount-row { display: flex; justify-content: space-between; margin-bottom: 10px; font-weight: 600; }
    .amount-row small { font-weight: 400; opacity: 0.9; }
    .grand-total { border-top: 2px solid rgba(255,255,255,0.3); padding-top: 10px; font-size: 18px; }
    
    .action-buttons { display: flex; gap: 10px; justify-content: center; padding: 20px 0; }
    .action-buttons button { padding: 12px 30px; font-weight: 600; border-radius: 5px; border: none; cursor: pointer; font-size: 14px; }
    .btn-submit { background: #28a745; color: white; }
    .btn-submit:hover { background: #218838; }
    .btn-cancel {background: #6c757d;
    color: white;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 12px;
    border-radius: 8px;
    gap: 8px; }
    .btn-cancel:hover { background: #5a6268; }
    
    .alert-validation { display: none; margin-bottom: 20px; }
    
    /* Modal Styling */
    .modal-content { border: none; border-radius: 8px; }
    .modal-header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; border: none; }
    .modal-header .close { color: white; opacity: 0.8; }
</style>

<div class="content-wrapper">
    <!-- Page Header -->
    <div class="page-header">
        <h2><i class="fas fa-taxi"></i> Create Cab Estimate</h2>
        <p>Lead: <strong><?= htmlspecialchars($lead['name']) ?></strong> | Mobile: <strong><?= htmlspecialchars($lead['mobile']) ?></strong></p>
    </div>

    <!-- Validation Alert -->
    <div id="validationAlert" class="alert alert-danger alert-validation" role="alert">
        <h5><i class="fas fa-exclamation-circle"></i> Please fix the following errors:</h5>
        <ul id="validationList" style="margin-bottom: 0;"></ul>
    </div>

    <form id="cabForm" method="POST" action="estimate_save.php" novalidate>
        <input type="hidden" name="lead_id" value="<?= htmlspecialchars($leadId) ?>">
        <input type="hidden" name="estimate_type" value="Cab">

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

                <!-- Hidden fields for customer data -->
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
                <div class="col-md-6">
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
                <div class="col-md-6">
                    <div class="form-group">
                        <label class="mandatory">Journey Start Date</label>
                        <input type="date" name="service_data[start_date]" class="form-control" value="<?= htmlspecialchars($lead['travel_date'] ?? '') ?>" onchange="calculateDays()" required>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group">
                        <label class="mandatory">Journey End Date</label>
                        <input type="date" name="service_data[end_date]" class="form-control" onchange="calculateDays()" required>
                    </div>
                </div>
                 <div class="col-md-6">
                    <div class="form-group">
                        <label>No. of Days</label>
                        <input type="number" name="service_data[days]" id="noOfDays" class="form-control" value="0" readonly style="background-color: #e9ecef;">
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group">
                        <label class="mandatory">Pickup Point</label>
                        <input type="text" name="service_data[pick_up]" class="form-control" placeholder="e.g. Delhi Airport" required>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group">
                        <label class="mandatory">Drop Point</label>
                        <input type="text" name="service_data[drop]" class="form-control" placeholder="e.g. Jim Corbett Gate" required>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group">
                        <label class="mandatory">Payment Type</label>
                        <select name="payment_type" class="form-control" required>
                            <option value="">Select</option>
                            <option value="Full">Full Payment</option>
                            <option value="50%">50% Advance</option>
                            <option value="75%">75% Advance</option>
                            <option value="100%">100% Advance</option>
                        </select>
                    </div>
                </div>
                 <div class="col-md-6">
                    <div class="form-group">
                        <label>Pickup Time</label>
                        <input type="time" name="service_data[pickup_time]" class="form-control">
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group">
                        <label class="mandatory">No. of Riders</label>
                        <input type="number" name="service_data[total_riders]" class="form-control" value="<?= htmlspecialchars($lead['adults'] ?? 1) ?>" min="1" required>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group">
                        <label>No. of Cabs</label>
                        <input type="number" name="service_data[no_of_cab]" class="form-control" value="1" min="1">
                    </div>
                </div>
            </div>

           
        </div>

        <!-- 3. CAB HALTS -->
        <div class="form-section">
            <h5><i class="fas fa-map-signs"></i> Cab Halts (Route Stops)</h5>
            <div class="table-responsive">
                <table class="table table-bordered table-hover">
                    <thead>
                        <tr>
                            <th style="width: 35%;">Location/City</th>
                            <th style="width: 25%;">From Date</th>
                            <th style="width: 25%;">To Date</th>
                            <th style="width: 15%;">Action</th>
                        </tr>
                    </thead>
                    <tbody id="haltsTableBody">
                        <!-- Rows will be added here -->
                    </tbody>
                </table>
            </div>
            <button type="button" class="btn-add-row" onclick="addHaltRow()"><i class="fas fa-plus-circle"></i> Add Halt</button>
        </div>

        <!-- 4. PRICING OPTIONS -->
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
                        <!-- Rows will be added here -->
                    </tbody>
                </table>
            </div>
            <button type="button" class="btn-add-row" onclick="addPricingRow()"><i class="fas fa-plus-circle"></i> Add Pricing Item</button>
        </div>

        <!-- 5. INCLUSIONS & EXCLUSIONS -->
        <div class="row">
            <div class="col-md-6">
                <div class="form-section">
                    <h5><i class="fas fa-check-circle"></i> Inclusions</h5>
                    <div id="inclusionsTableBody" style="margin-bottom: 10px;"></div>
                    <button type="button" class="btn-add-row" onclick="addInclusionItem()"><i class="fas fa-plus-circle"></i> Add Inclusion</button>
                </div>
            </div>
            <div class="col-md-6">
                <div class="form-section">
                    <h5><i class="fas fa-times-circle"></i> Exclusions</h5>
                    <div id="exclusionsTableBody" style="margin-bottom: 10px;"></div>
                    <button type="button" class="btn-add-row" onclick="addExclusionItem()"><i class="fas fa-plus-circle"></i> Add Exclusion</button>
                </div>
            </div>
        </div>

        <!-- 6. GST & PG CHARGES -->
        <div class="form-section">
            <h5><i class="fas fa-percentage"></i> Taxes & Charges</h5>
            
            <div class="row">
                <div class="col-md-4">
                    <div class="form-group">
                        <label>GST Amount (%)</label>
                        <select name="gst" class="form-control" onchange="calculateTotal()">
                            <option value="0">GST Not Applicable</option>
                            <option value="5">GST 5%</option>
                            <option value="12">GST 12%</option>
                            <option value="18" selected>GST 18%</option>
                        </select>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="form-group">
                        <label class="mandatory">Payment Mode</label>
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
                <div class="col-md-4">
                    <div class="form-group">
                        <label>PG Charges (%)</label>
                        <select name="pg_charges" class="form-control" onchange="calculateTotal()">
                            <option value="0">No PG Charges</option>
                            <option value="2" selected>2%</option>
                            <option value="3">3%</option>
                            <option value="5">5%</option>
                        </select>
                    </div>
                </div>
            </div>
        </div>

        <!-- 7. TERMS & CONDITIONS -->
        <div class="form-section">
            <h5><i class="fas fa-file-contract"></i> Terms & Conditions</h5>
            <div id="termsBody" style="margin-bottom: 10px;"></div>
            <button type="button" class="btn-add-row" onclick="addTermItem()"><i class="fas fa-plus-circle"></i> Add Term</button>
        </div>

        <!-- 8. AMOUNT SUMMARY -->
        <div class="amount-summary">
            <div class="amount-row">
                <span>Subtotal:</span>
                <span id="subtotalDisplay">₹ 0</span>
            </div>
            <div class="amount-row">
                <span>GST (<span id="gstPercentDisplay">18</span>%):</span>
                <span id="gstDisplay">₹ 0</span>
            </div>
            <div class="amount-row">
                <span>PG Charges (<span id="pgPercentDisplay">2</span>%):</span>
                <span id="pgChargesDisplay">₹ 0</span>
            </div>
            <div class="amount-row grand-total">
                <span>GRAND TOTAL:</span>
                <span id="finalAmountDisplay">₹ 0</span>
            </div>
            
            <!-- Hidden inputs added to ensure tax amounts are submitted properly in the backend payload -->
            <input type="hidden" name="subtotal" id="hiddenSubtotal" value="0">
            <input type="hidden" name="gst_amount" id="hiddenGstAmount" value="0">
            <input type="hidden" name="pg_charges_amount" id="hiddenPgAmount" value="0">
            <input type="hidden" name="amount" id="finalAmountHidden" value="0">
        </div>

        <!-- ACTION BUTTONS -->
        <div class="action-buttons">
            <a href="view_lead.php?id=<?= htmlspecialchars($leadId) ?>" class="btn-cancel"><i class="fas fa-times-circle"></i> Cancel</a>
            <button type="submit" class="btn-submit"><i class="fas fa-save"></i> Save & Generate Estimate</button>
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
                        <input type="text" id="m_gstin" class="form-control" pattern="[0-9]{2}[A-Z]{5}[0-9]{4}[A-Z]{1}[1-9]{1}Z5" placeholder="e.g. 27AABCT1234H1Z5" value="<?= htmlspecialchars($lead['gstin'] ?? '') ?>">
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
<script src="https://cdn.jsdelivr.net/npm/summernote@0.8.18/dist/summernote-lite.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>

// ════════════════════════════════════════════════════════════════════════
// INITIALIZATION
// ════════════════════════════════════════════════════════════════════════

$(document).ready(function() {
    // Add initial empty rows
    addHaltRow();
    addPricingRow();
    addInclusionItem();
    addInclusionItem();
    addExclusionItem();
    addExclusionItem();
    addTermItem();
    addTermItem();
    
    // Load pre-filled customer data if available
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
        Swal.fire({
            icon: 'warning',
            title: 'Missing Fields',
            text: 'Please fill all mandatory fields (*)'
        });
        return;
    }
    
    // Save to database via AJAX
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

// ════════════════════════════════════════════════════════════════════════
// DATE CALCULATIONS - FIX FOR NO. OF DAYS
// ════════════════════════════════════════════════════════════════════════

function calculateDays() {
    const startDateInput = $('input[name="service_data[start_date]"]').val();
    const endDateInput = $('input[name="service_data[end_date]"]').val();
    
    // Check if both dates are provided
    if (!startDateInput || !endDateInput) {
        $('#noOfDays').val('0');
        return;
    }
    
    try {
        // Parse dates properly - HTML5 input type="date" gives YYYY-MM-DD format
        const startParts = startDateInput.split('-');
        const endParts = endDateInput.split('-');
        
        const startDate = new Date(startParts[0], startParts[1] - 1, startParts[2]);
        const endDate = new Date(endParts[0], endParts[1] - 1, endParts[2]);
        
        // Validate dates
        if (isNaN(startDate.getTime()) || isNaN(endDate.getTime())) {
            $('#noOfDays').val('0');
            console.error('Invalid date format');
            return;
        }
        
        // Check if end date is after start date
        if (endDate < startDate) {
            $('#noOfDays').val('0');
            Swal.fire({
                icon: 'warning',
                title: 'Invalid Date Range',
                text: 'End date must be after start date'
            });
            return;
        }
        
        // Calculate number of days (inclusive of both start and end dates)
        const timeDiff = Math.abs(endDate.getTime() - startDate.getTime());
        const daysDiff = Math.ceil(timeDiff / (1000 * 60 * 60 * 24)) + 1;
        
        $('#noOfDays').val(daysDiff);
        calculateTotal(); // Recalculate pricing
    } catch (e) {
        console.error('Error in calculateDays:', e);
        $('#noOfDays').val('0');
    }
}

// ════════════════════════════════════════════════════════════════════════
// DYNAMIC ROW MANAGEMENT
// ════════════════════════════════════════════════════════════════════════

let haltRowIdx = 0;
function addHaltRow() {
    const rowId = 'halt-row-' + haltRowIdx;
    const html = `
        <tr id="${rowId}">
            <td><input type="text" name="halts[${haltRowIdx}][location]" class="form-control" placeholder="e.g. Jim Corbett National Park"></td>
            <td><input type="date" name="halts[${haltRowIdx}][start_date]" class="form-control"></td>
            <td><input type="date" name="halts[${haltRowIdx}][end_date]" class="form-control"></td>
            <td><button type="button" class="btn-remove-row" onclick="removeRow('${rowId}')"><i class="fas fa-trash"></i></button></td>
        </tr>
    `;
    $('#haltsTableBody').append(html);
    haltRowIdx++;
}

let pricingRowIdx = 1;
function addPricingRow() {
    const rowId = 'pricing-row-' + pricingRowIdx;
    const html = `
        <tr id="${rowId}">
            <td><input type="text" name="items[${pricingRowIdx}][description]" class="form-control" placeholder="e.g. Cab rental for 5 days"></td>
            <!-- Switched to oninput for real-time live typing updates -->
            <td><input type="number" name="items[${pricingRowIdx}][amount]" class="form-control itemAmount" value="0" min="0" oninput="calculateTotal()"></td>
            <td><input type="number" name="items[${pricingRowIdx}][discount]" class="form-control itemDiscount" value="0" min="0" max="100" oninput="calculateTotal()"></td>
            <td><span class="itemNetAmount">₹ 0</span></td>
            <td><button type="button" class="btn-remove-row" onclick="removeRow('${rowId}')"><i class="fas fa-trash"></i></button></td>
        </tr>
    `;
    $('#pricingTableBody').append(html);
    pricingRowIdx++;
}

let inclIdx = 2;
function addInclusionItem() {
    const itemId = 'incl-' + inclIdx;
    const html = `
        <div class="input-group mb-2" id="${itemId}">
            <input type="text" name="inclusions[${inclIdx}]" class="form-control" placeholder="e.g. Fuel charges included">
            <div class="input-group-append">
                <button type="button" class="btn-remove-row" onclick="removeRow('${itemId}')"><i class="fas fa-trash"></i></button>
            </div>
        </div>
    `;
    $('#inclusionsTableBody').append(html);
    inclIdx++;
}

let exclIdx = 2;
function addExclusionItem() {
    const itemId = 'excl-' + exclIdx;
    const html = `
        <div class="input-group mb-2" id="${itemId}">
            <input type="text" name="exclusions[${exclIdx}]" class="form-control" placeholder="e.g. Toll charges extra">
            <div class="input-group-append">
                <button type="button" class="btn-remove-row" onclick="removeRow('${itemId}')"><i class="fas fa-trash"></i></button>
            </div>
        </div>
    `;
    $('#exclusionsTableBody').append(html);
    exclIdx++;
}

let termIdx = 2;
function addTermItem() {
    const itemId = 'term-' + termIdx;
    const html = `
        <div class="input-group mb-2" id="${itemId}">
            <input type="text" name="terms[${termIdx}]" class="form-control" placeholder="e.g. Cancellation Policy...">
            <div class="input-group-append">
                <button type="button" class="btn-remove-row" onclick="removeRow('${itemId}')"><i class="fas fa-trash"></i></button>
            </div>
        </div>
    `;
    $('#termsBody').append(html);
    termIdx++;
}

function removeRow(rowId) {
    $('#' + rowId).remove();
    calculateTotal();
}

// ════════════════════════════════════════════════════════════════════════
// CALCULATIONS
// ════════════════════════════════════════════════════════════════════════

function calculateTotal() {
    let subtotal = 0;
    
    // Sum all items with discount
    $('.itemAmount').each(function(idx) {
        const amount = parseFloat($(this).val()) || 0;
        const discountPercent = parseFloat($('.itemDiscount').eq(idx).val()) || 0;
        const discountAmount = (amount * discountPercent) / 100;
        const net = amount - discountAmount;
        subtotal += net;
        $('.itemNetAmount').eq(idx).text('₹ ' + net.toLocaleString('en-IN', {minimumFractionDigits: 2, maximumFractionDigits: 2}));
    });
    
    // Get tax rates from selects - ensure we get the actual selected values
    const gstSelect = $('select[name="gst"]');
    const pgSelect = $('select[name="pg_charges"]');
    
    const gstPercent = gstSelect.length ? parseFloat(gstSelect.val() || 0) : 18;  // Default 18 if not found
    const pgPercent = pgSelect.length ? parseFloat(pgSelect.val() || 0) : 2;      // Default 2 if not found
    
    // Calculate amounts
    const gstAmount = (subtotal * gstPercent) / 100;
    const pgCharges = ((subtotal + gstAmount) * pgPercent) / 100;
    const finalAmount = subtotal + gstAmount + pgCharges;
    
    // Update visual displays
    $('#subtotalDisplay').text('₹ ' + subtotal.toLocaleString('en-IN', {minimumFractionDigits: 2, maximumFractionDigits: 2}));
    $('#gstDisplay').text('₹ ' + gstAmount.toLocaleString('en-IN', {minimumFractionDigits: 2, maximumFractionDigits: 2}));
    $('#gstPercentDisplay').text(gstPercent);
    $('#pgChargesDisplay').text('₹ ' + pgCharges.toLocaleString('en-IN', {minimumFractionDigits: 2, maximumFractionDigits: 2}));
    $('#pgPercentDisplay').text(pgPercent);
    $('#finalAmountDisplay').text('₹ ' + finalAmount.toLocaleString('en-IN', {minimumFractionDigits: 2, maximumFractionDigits: 2}));
    
    // ★ FIXED: Ensure calculated amounts populate the hidden inputs to properly transmit the charges & taxes in the backend on form submission ★
    $('#hiddenSubtotal').val(subtotal.toFixed(2));
    $('#hiddenGstAmount').val(gstAmount.toFixed(2));
    $('#hiddenPgAmount').val(pgCharges.toFixed(2));
    $('#finalAmountHidden').val(finalAmount.toFixed(2));
}

// ════════════════════════════════════════════════════════════════════════
// FORM VALIDATION & AJAX SUBMISSION
// ════════════════════════════════════════════════════════════════════════

$('#cabForm').on('submit', function(e) {
    e.preventDefault();  // Always prevent default
    
    const errors = [];
    
    if (!$('#in_cust_name').val()) errors.push('Customer details not provided');
    if (!$('select[name="service_data[vehicle_type]"]').val()) errors.push('Vehicle type is required');
    if (!$('input[name="service_data[start_date]"]').val()) errors.push('Journey start date is required');
    if (!$('input[name="service_data[end_date]"]').val()) errors.push('Journey end date is required');
    if (!$('input[name="service_data[pick_up]"]').val()) errors.push('Pickup point is required');
    if (!$('input[name="service_data[drop]"]').val()) errors.push('Drop point is required');
    if (!$('input[name="service_data[total_riders]"]').val() || parseInt($('input[name="service_data[total_riders]"]').val()) <= 0) errors.push('Number of riders must be > 0');
    if ($('#finalAmountHidden').val() <= 0) errors.push('Total amount must be > 0');
    
    if (errors.length > 0) {
        $('#validationList').html(errors.map(err => '<li>' + err + '</li>').join(''));
        $('#validationAlert').show();
        window.scrollTo(0, 0);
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
            // Show success message
            Swal.fire({
                icon: 'success',
                title: 'Success!',
                text: data.message,
                allowOutsideClick: false,
                didClose: () => {
                    // Redirect to estimate view page
                    window.location.href = data.redirect;
                }
            });
        } else {
            // Show error message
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

// Initialize
$(document).ready(function() {
    calculateTotal();
});

</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>