<?php
/**
 * leads/estimate_hotel.php — Create Hotel Estimate
 * FIXED: Renamed JS calculation function to prevent conflicts with external JS files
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

$pageTitle = 'Create Hotel Estimate';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<link href="https://cdn.jsdelivr.net/npm/summernote@0.8.18/dist/summernote-lite.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/css/select2.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/select2-bootstrap4-theme/1.0.4/select2-bootstrap4.min.css" rel="stylesheet">

<style>
    .content-wrapper { background: #f8f9fa; padding: 20px; }
    .page-header { background: linear-gradient(135deg, #ff851b 0%, #ff6b00 100%); color: white; padding: 20px; border-radius: 8px; margin-bottom: 25px; box-shadow: 0 4px 6px rgba(0,0,0,.1); }
    .page-header h2 { margin: 0; font-weight: 700; }
    .page-header p { margin: 5px 0 0 0; font-size: 13px; opacity: 0.9; }
    
    .form-section { background: white; border-radius: 8px; padding: 20px; margin-bottom: 20px; border-top: 4px solid #ff851b; box-shadow: 0 2px 4px rgba(0,0,0,.08); }
    .form-section h5 { font-weight: 700; color: #333; margin-bottom: 15px; padding-bottom: 10px; border-bottom: 1px solid #eee; display: flex; justify-content: space-between; align-items: center;}
    
    .form-group label { font-weight: 600; color: #555; font-size: 13px; margin-bottom: 6px; }
    .form-control, .form-control:focus { border: 1px solid #dee2e6; border-radius: 5px; padding: 8px 12px; font-size: 13px; }
    .form-control:focus { border-color: #ff851b; box-shadow: 0 0 0 0.2rem rgba(255, 133, 27, 0.25); }
    
    .mandatory::after { content: ' *'; color: #dc3545; font-weight: bold; }
    
    .customer-card { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 20px; border-radius: 8px; margin-bottom: 20px; position: relative;}
    .customer-card h6 { margin: 0 0 10px 0; font-weight: 700; }
    .customer-card p { margin: 5px 0; font-size: 13px; }
    
    .table-responsive { margin-bottom: 15px; }
    table { font-size: 13px; }
    table th { background: #f8f9fa; font-weight: 600; border-top: 1px solid #dee2e6; }
    table td { vertical-align: middle; padding: 8px; }
    
    .btn-add-row { background: #6c757d; color: white; padding: 6px 12px; border-radius: 4px; font-size: 12px; cursor: pointer; border: none; }
    .btn-add-row:hover { background: #5a6268; color: white;}
    .btn-remove-row { background: #dc3545; color: white; padding: 4px 8px; border-radius: 3px; font-size: 11px; cursor: pointer; border: none; }
    
    .amount-summary { background: linear-gradient(135deg, #343a40 0%, #1d2124 100%); color: white; padding: 20px; border-radius: 8px; }
    .amount-row { display: flex; justify-content: space-between; margin-bottom: 10px; font-weight: 600; font-size: 15px; }
    .grand-total { border-top: 2px solid rgba(255,255,255,0.3); padding-top: 10px; font-size: 20px; color: #ff851b;}
    
    .action-buttons { display: flex; gap: 10px; justify-content: center; padding: 20px 0; }
    .btn-submit { background: #28a745; color: white; padding: 12px 30px; font-weight: 600; border-radius: 5px; border: none;}
    .btn-submit:hover { background: #218838; }
    
    .select2-container .select2-selection--single { height: 35px; }
    .select2-container--bootstrap4 .select2-selection--multiple .select2-selection__choice { background-color: #ff851b; border-color: #e07314; color: white;}
    .alert-validation { display: none; margin-bottom: 20px; }
</style>

<div class="content-wrapper">
    <!-- Page Header -->
    <div class="page-header">
        <h2><i class="fas fa-hotel"></i> Create Hotel Estimate</h2>
        <p>Lead: <strong><?= htmlspecialchars($lead['name']) ?></strong> | Mobile: <strong><?= htmlspecialchars($lead['mobile']) ?></strong></p>
    </div>

    <div id="validationAlert" class="alert alert-danger alert-validation" role="alert">
        <h5><i class="fas fa-exclamation-circle"></i> Please fix the following errors:</h5>
        <ul id="validationList" style="margin-bottom: 0;"></ul>
    </div>

    <form id="hotelForm" method="POST" action="estimate_save.php" novalidate>
        <input type="hidden" name="lead_id" value="<?= htmlspecialchars($leadId) ?>">
        <input type="hidden" name="estimate_type" value="Hotel">
        
        <!-- Mandatory Field for Backend Save validation -->
        <input type="hidden" name="service_data[hotel_name]" id="hidden_primary_hotel" value="Multiple Hotels Selected">

        <!-- 1. CUSTOMER DETAILS -->
        <div class="form-section">
            <h5><i class="fas fa-user-circle"></i> Billed To (Customer Details)</h5>
            
            <div id="customerEmptyState" style="text-align: center; padding: 30px;">
                <i class="fas fa-user-tie" style="font-size: 48px; color: #ccc; margin-bottom: 15px;"></i>
                <h6>Customer details required</h6>
                <button type="button" class="btn btn-primary btn-sm mt-2" onclick="$('#customerModal').modal('show')">Add Customer Details</button>
            </div>

            <div id="customerFilledState" style="display: none;">
                <div class="customer-card">
                    <button type="button" class="btn btn-outline-light btn-sm" style="position: absolute; top: 10px; right: 10px;" onclick="$('#customerModal').modal('show')"><i class="fas fa-edit"></i> Edit</button>
                    <h6 id="cust_name_display"></h6>
                    <p><i class="fas fa-phone"></i> <span id="cust_phone_display"></span></p>
                    <p><i class="fas fa-envelope"></i> <span id="cust_email_display"></span></p>
                    <p><i class="fas fa-map-marker-alt"></i> <span id="cust_address_display"></span></p>
                </div>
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

        <!-- 2. HOTEL DETAILS FORM -->
        <div class="form-section">
            <h5><i class="fas fa-calendar-alt"></i> Booking & Guest Details</h5>
            <div class="row">
                <div class="col-md-3">
                    <div class="form-group">
                        <label class="mandatory">No of Adults</label>
                        <input type="number" name="service_data[adults]" class="form-control" value="<?= htmlspecialchars($lead['adults'] ?? 2) ?>" min="1" required>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="form-group">
                        <label>No of Children</label>
                        <input type="number" name="service_data[childs]" class="form-control" value="0" min="0">
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="form-group">
                        <label class="mandatory">No of Rooms</label>
                        <input type="number" name="service_data[rooms]" class="form-control" value="1" min="1" required>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="form-group">
                        <label>No of Extra Beds</label>
                        <input type="number" name="service_data[beds]" class="form-control" value="0" min="0">
                    </div>
                </div>
            </div>
            
            <div class="row">
                <div class="col-md-3">
                    <div class="form-group">
                        <label class="mandatory">Check In</label>
                        <input type="date" name="service_data[check_in]" class="form-control" required>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="form-group">
                        <label class="mandatory">Check Out</label>
                        <input type="date" name="service_data[check_out]" class="form-control" required>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group">
                        <label class="mandatory">Destination City</label>
                        <select name="service_data[destination]" class="form-control select2" required>
                            <option value="">Select City</option>
                            <option value="Ranthambore National Park">Ranthambore National Park</option>
                            <option value="Jim Corbett">Jim Corbett</option>
                            <option value="Gir National Park">Gir National Park</option>
                            <option value="Nainital">Nainital</option>
                            <option value="Jaipur">Jaipur</option>
                            <option value="Agra">Agra</option>
                            <option value="Goa">Goa</option>
                            <option value="Tadoba">Tadoba</option>
                            <option value="Bandhavgarh">Bandhavgarh</option>
                            <option value="Pench">Pench</option>
                            <option value="Kaziranga">Kaziranga</option>
                            <option value="Rishikesh">Rishikesh</option>
                            <option value="Manali">Manali</option>
                            <option value="Delhi">Delhi</option>
                            <!-- Add more cities as needed -->
                        </select>
                    </div>
                </div>
            </div>

            <div class="row mt-2">
                <div class="col-md-6">
                    <div class="form-group">
                        <label class="mandatory">Payment Type (Advance %)</label>
                        <select name="payment_type" class="form-control select2" required>
                            <option value="">Select Payment Type</option>
                            <option value="50%">50% Advance</option>
                            <option value="75%">75% Advance</option>
                            <option value="100%">100% Full Payment</option>
                        </select>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group">
                        <label class="mandatory">Payment Mode</label>
                        <select name="payment_mode[]" class="form-control select2-multiple" multiple required>
                            <option value="Razorpay">Razorpay</option>
                            <option value="HDFC UPI">HDFC UPI</option>
                            <option value="HDFC Bank Transfer">HDFC Bank Transfer</option>
                            <option value="PayU">PayU</option>
                            <option value="CashFree">CashFree</option>
                            <option value="Credit Card">Credit Card</option>
                            <option value="Cash">Cash</option>
                        </select>
                    </div>
                </div>
            </div>

            <div class="row mt-2">
                <div class="col-md-12">
                    <div class="form-group">
                        <label>Internal Note / Special Request</label>
                        <textarea class="summernote" name="details"></textarea>
                    </div>
                </div>
            </div>
        </div>

        <!-- 3. HOTEL OPTIONS (PRICING ROW) -->
        <div class="form-section">
            <h5><i class="fas fa-bed"></i> Hotel & Pricing Options</h5>
            <div class="table-responsive">
                <table class="table table-bordered">
                    <thead class="thead-dark">
                        <tr>
                            <th style="width: 30%">Hotel Name</th>
                            <th style="width: 15%">Room Type</th>
                            <th style="width: 15%">Service / Meal</th>
                            <th style="width: 12%">Base Amt (₹)</th>
                            <th style="width: 10%">Discount %</th>
                            <th style="width: 13%">Net Amount</th>
                            <th style="width: 5%"></th>
                        </tr>
                    </thead>
                    <tbody id="hotelOptionsBody">
                        <!-- Rows dynamically added -->
                    </tbody>
                </table>
            </div>
            <button type="button" class="btn-add-row" onclick="addHotelOptionRow()"><i class="fas fa-plus-circle"></i> Add Hotel Option</button>
        </div>

        <!-- 4. TAXES & CHARGES -->
        <div class="form-section">
            <h5><i class="fas fa-percentage"></i> GST & PG Charges</h5>
            <div class="row">
                <div class="col-md-6">
                    <div class="form-group">
                        <label>GST Filed</label>
                        <!-- CHANGED to calculateHotelTotal() -->
                        <select name="gst" class="form-control" onchange="calculateHotelTotal()">
                            <option value="0">GST not required / Included</option>
                            <option value="5">GST 5%</option>
                            <option value="12">GST 12%</option>
                            <option value="18" selected>GST 18%</option>
                        </select>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group">
                        <label>PG Charges Filed</label>
                        <select name="pg_charges" class="form-control" onchange="calculateHotelTotal()">
                            <option value="0">PG charges not required</option>
                            <option value="2" selected>PG charges 2%</option>
                            <option value="3">PG charges 3%</option>
                            <option value="4">PG charges 4%</option>
                            <option value="5">PG charges 5%</option>
                        </select>
                    </div>
                </div>
            </div>
        </div>

        <!-- 5. INCLUSIONS, EXCLUSIONS & TERMS -->
        <div class="row">
            <div class="col-md-6">
                <div class="form-section">
                    <h5>
                        <span><i class="fas fa-check-circle text-success"></i> Inclusions</span>
                        <select class="form-control form-control-sm" style="width: 100px; display:inline-block;">
                            <option>Normal</option><option>Weekend</option><option>Festival</option>
                        </select>
                    </h5>
                    <div id="inclusionsBody">
                        <!-- Standard Inclusions loaded via JS -->
                    </div>
                    <button type="button" class="btn-add-row mt-2" onclick="addInclusionItem()"><i class="fas fa-plus-circle"></i> Add Inclusion</button>
                </div>
            </div>

            <div class="col-md-6">
                <div class="form-section">
                    <h5>
                        <span><i class="fas fa-times-circle text-danger"></i> Exclusions</span>
                        <select class="form-control form-control-sm" style="width: 100px; display:inline-block;">
                            <option>Normal</option><option>Weekend</option><option>Festival</option>
                        </select>
                    </h5>
                    <div id="exclusionsBody">
                        <!-- Exclusions loaded via JS -->
                    </div>
                    <button type="button" class="btn-add-row mt-2" onclick="addExclusionItem()"><i class="fas fa-plus-circle"></i> Add Exclusion</button>
                </div>
            </div>
        </div>

        <div class="form-section">
            <h5>
                <span><i class="fas fa-file-contract text-info"></i> Terms & Conditions</span>
                <select class="form-control form-control-sm" style="width: 100px; display:inline-block;">
                    <option>Normal</option><option>Weekend</option><option>Festival</option>
                </select>
            </h5>
            <div id="termsBody">
                <!-- Terms loaded via JS -->
            </div>
            <button type="button" class="btn-add-row mt-2" onclick="addTermItem()"><i class="fas fa-plus-circle"></i> Add Term</button>
        </div>

        <!-- 6. TOTAL AMOUNT SUMMARY -->
        <div class="amount-summary">
            <div class="amount-row">
                <span>Subtotal (Base Amounts):</span>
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
            
            <!-- Hidden inputs for backend save -->
            <input type="hidden" name="subtotal" id="hiddenSubtotal" value="0">
            <input type="hidden" name="gst_amount" id="hiddenGstAmount" value="0">
            <input type="hidden" name="pg_charges_amount" id="hiddenPgAmount" value="0">
            <input type="hidden" name="amount" id="finalAmountHidden" value="0">
        </div>

        <div class="action-buttons">
            <a href="view_lead.php?id=<?= $leadId ?>" class="btn btn-secondary py-2"><i class="fas fa-times-circle"></i> Cancel</a>
            <button type="submit" class="btn-submit"><i class="fas fa-save"></i> Save & Generate Estimate</button>
        </div>
    </form>
</div>

<!-- Customer Modal -->
<div class="modal fade" id="customerModal" tabindex="-1" role="dialog" data-backdrop="static">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content border-0">
            <form id="modalCustomerForm" onsubmit="saveCustomerModal(event)">
                <div class="modal-header bg-dark text-white">
                    <h5 class="modal-title"><i class="fas fa-user-circle"></i> Customer Information</h5>
                    <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6 form-group">
                            <label class="mandatory">Name</label>
                            <input type="text" id="m_name" class="form-control" required value="<?= htmlspecialchars($lead['name'] ?? '') ?>">
                        </div>
                        <div class="col-md-6 form-group">
                            <label class="mandatory">Mobile</label>
                            <input type="text" id="m_phone" class="form-control" required value="<?= htmlspecialchars($lead['mobile'] ?? '') ?>" pattern="[6-9]\d{9}">
                        </div>
                        <div class="col-md-6 form-group">
                            <label class="mandatory">Email</label>
                            <input type="email" id="m_email" class="form-control" required value="<?= htmlspecialchars($lead['email'] ?? '') ?>">
                        </div>
                        <div class="col-md-6 form-group">
                            <label class="mandatory">State</label>
                            <input type="text" id="m_state" class="form-control" required value="<?= htmlspecialchars($lead['state'] ?? '') ?>">
                        </div>
                        <div class="col-md-12 form-group">
                            <label class="mandatory">Address</label>
                            <textarea id="m_address" class="form-control" required rows="2"><?= htmlspecialchars($lead['address'] ?? '') ?></textarea>
                        </div>
                        <div class="col-md-6 form-group">
                            <label class="mandatory">Country</label>
                            <input type="text" id="m_country" class="form-control" required value="<?= htmlspecialchars($lead['country'] ?? 'India') ?>">
                        </div>
                        <div class="col-md-6 form-group">
                            <label>Company / GSTIN</label>
                            <input type="text" id="m_gstin" class="form-control" placeholder="Company Name or GST Number" value="<?= htmlspecialchars($lead['gstin'] ?? '') ?>">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary">Save Details</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- SCRIPTS -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/js/select2.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/summernote@0.8.18/dist/summernote-lite.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
// ════════════════════════════════════════════════════════════════════════
// INITIALIZATION
// ════════════════════════════════════════════════════════════════════════

$(document).ready(function() {
    // Initialize Select2 for single select
    $('.select2').select2({ theme: 'bootstrap4', width: '100%' });
    // Initialize Select2 for multiple select (payment_mode)
    $('.select2-multiple').select2({ theme: 'bootstrap4', width: '100%' });
    
    // Initialize Summernote
    $('.summernote').summernote({ 
        height: 120, 
        toolbar: [['style',['bold','italic']],['para',['ul','ol']]] 
    });

    // Add initial empty rows
    addHotelOptionRow();
    addInclusionItem();
    addInclusionItem();
    addExclusionItem();
    addExclusionItem();
    addTermItem();
    addTermItem();
    
    // Load pre-filled customer data if available
    checkAndLoadCustomerData();
    
    // Initial calculation
    calculateHotelTotal();
});

// CUSTOMER DATA MANAGEMENT
function checkAndLoadCustomerData() {
    const name = '<?= addslashes($lead['name'] ?? '') ?>'.trim();
    const phone = '<?= addslashes($lead['mobile'] ?? '') ?>'.trim();
    const email = '<?= addslashes($lead['email'] ?? '') ?>'.trim();
    
    if (name && phone && email) {
        fillCustomerData();
    } else {
        $('#customerModal').modal('show');
    }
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
    const gstin = $('#m_gstin').val() || '';
    
    $('#in_cust_name').val(name);
    $('#in_cust_phone').val(phone);
    $('#in_cust_email').val(email);
    $('#in_cust_state').val(state);
    $('#in_cust_address').val(address);
    $('#in_cust_country').val(country);
    $('#in_cust_gstin').val(gstin);
    
    $('#cust_name_display').text(name);
    $('#cust_phone_display').text(phone);
    $('#cust_email_display').text(email);
    $('#cust_address_display').text(address + ', ' + state + ' - ' + country);
    
    $('#customerEmptyState').hide();
    $('#customerFilledState').show();
}

// ════════════════════════════════════════════════════════════════════════
// DYNAMIC ROW MANAGEMENT FOR HOTEL OPTIONS
// ════════════════════════════════════════════════════════════════════════

let optIdx = 0;
function addHotelOptionRow() {
    const rowId = `hotel-opt-${optIdx}`;
    
    const html = `
        <tr id="${rowId}">
            <td>
                <select name="items[${optIdx}][description]" class="form-control select2-dynamic" required onchange="updatePrimaryHotel(this)">
                    <option value="">Select Hotel</option>
                    <option value="Ranthambhore Siddhi Vinayak Resort">Ranthambhore Siddhi Vinayak Resort</option>
                    <option value="Jungle Retreat Ranthambore">Jungle Retreat Ranthambore</option>
                    <option value="Corbett Paradiso Resort">Corbett Paradiso Resort</option>
                    <option value="Taj Sawai Ranthambore">Taj Sawai Ranthambore</option>
                    <option value="The Baagh Ananta Elite">The Baagh Ananta Elite</option>
                    <option value="Gir Jungle Lodge">Gir Jungle Lodge</option>
                </select>
            </td>
            <td>
                <select name="items[${optIdx}][room_type]" class="form-control">
                    <option value="Deluxe">Deluxe Room</option>
                    <option value="Super Deluxe">Super Deluxe</option>
                    <option value="Suite">Suite</option>
                    <option value="Cottage">Cottage</option>
                </select>
            </td>
            <td>
                <select name="items[${optIdx}][meal_plan]" class="form-control">
                    <option value="EP">EP (Room Only)</option>
                    <option value="CP">CP (Breakfast)</option>
                    <option value="MAP">MAP (Breakfast + Dinner)</option>
                    <option value="AP">AP (All Meals)</option>
                </select>
            </td>
            <td><input type="number" name="items[${optIdx}][amount]" class="form-control itemAmount" value="0" min="0" oninput="calculateHotelTotal()" required></td>
            <td><input type="number" name="items[${optIdx}][discount]" class="form-control itemDiscount" value="0" min="0" max="100" oninput="calculateHotelTotal()"></td>
            <td><span class="itemNetAmount font-weight-bold text-success">₹ 0</span></td>
            <td><button type="button" class="btn-remove-row" onclick="removeRow('${rowId}')"><i class="fas fa-trash"></i></button></td>
        </tr>
    `;
    $('#hotelOptionsBody').append(html);
    $('.select2-dynamic').select2({ theme: 'bootstrap4', width: '100%' });
    optIdx++;
    calculateHotelTotal();
}

// Ensure the backend receives a "hotel_name" in service_data to pass validation
function updatePrimaryHotel(selectEl) {
    if($('#hidden_primary_hotel').val() === 'Multiple Hotels Selected' || $('#hidden_primary_hotel').val() === '') {
        $('#hidden_primary_hotel').val($(selectEl).val());
    }
}

// RENAMED from calculateTotal() to calculateHotelTotal()
function calculateHotelTotal() {
    let subtotal = 0;
    
    $('.itemAmount').each(function(idx) {
        const amt = parseFloat($(this).val()) || 0;
        const disc = parseFloat($('.itemDiscount').eq(idx).val()) || 0;
        const net = amt - (amt * disc / 100);
        subtotal += net;
        $('.itemNetAmount').eq(idx).text('₹ ' + net.toLocaleString('en-IN', {minimumFractionDigits: 2}));
    });
    
    const gstPercent = parseFloat($('select[name="gst"]').val()) || 0;
    const pgPercent = parseFloat($('select[name="pg_charges"]').val()) || 0;
    
    const gstAmount = (subtotal * gstPercent) / 100;
    const pgCharges = ((subtotal + gstAmount) * pgPercent) / 100;
    const finalAmount = subtotal + gstAmount + pgCharges;
    
    $('#subtotalDisplay').text('₹ ' + subtotal.toLocaleString('en-IN', {minimumFractionDigits: 2}));
    $('#gstDisplay').text('₹ ' + gstAmount.toLocaleString('en-IN', {minimumFractionDigits: 2}));
    $('#gstPercentDisplay').text(gstPercent);
    $('#pgChargesDisplay').text('₹ ' + pgCharges.toLocaleString('en-IN', {minimumFractionDigits: 2}));
    $('#pgPercentDisplay').text(pgPercent);
    $('#finalAmountDisplay').text('₹ ' + finalAmount.toLocaleString('en-IN', {minimumFractionDigits: 2}));
    
    $('#hiddenSubtotal').val(subtotal.toFixed(2));
    $('#hiddenGstAmount').val(gstAmount.toFixed(2));
    $('#hiddenPgAmount').val(pgCharges.toFixed(2));
    $('#finalAmountHidden').val(finalAmount.toFixed(2));
}

// ════════════════════════════════════════════════════════════════════════
// DYNAMIC ROW MANAGEMENT FOR INCLUSIONS/EXCLUSIONS/TERMS
// ════════════════════════════════════════════════════════════════════════

let inclIdx = 2;
function addInclusionItem() {
    const itemId = 'incl-' + inclIdx;
    const html = `
        <div class="input-group mb-2" id="${itemId}">
            <input type="text" name="inclusions[${inclIdx}]" class="form-control" placeholder="e.g. Welcome drink on arrival">
            <div class="input-group-append">
                <button type="button" class="btn-remove-row" onclick="removeRow('${itemId}')"><i class="fas fa-trash"></i></button>
            </div>
        </div>
    `;
    $('#inclusionsBody').append(html);
    inclIdx++;
}

let exclIdx = 2;
function addExclusionItem() {
    const itemId = 'excl-' + exclIdx;
    const html = `
        <div class="input-group mb-2" id="${itemId}">
            <input type="text" name="exclusions[${exclIdx}]" class="form-control" placeholder="e.g. Any kind of personal expenses">
            <div class="input-group-append">
                <button type="button" class="btn-remove-row" onclick="removeRow('${itemId}')"><i class="fas fa-trash"></i></button>
            </div>
        </div>
    `;
    $('#exclusionsBody').append(html);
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
    calculateHotelTotal();
}

// ════════════════════════════════════════════════════════════════════════
// FORM SUBMISSION
// ════════════════════════════════════════════════════════════════════════

$('#hotelForm').on('submit', function(e) {
    e.preventDefault();
    
    const errors = [];
    if (!$('#in_cust_name').val()) errors.push('Customer details are missing.');
    if (!$('input[name="service_data[check_in]"]').val()) errors.push('Check-in date is required.');
    if (!$('input[name="service_data[check_out]"]').val()) errors.push('Check-out date is required.');
    if (!$('select[name="service_data[destination]"]').val()) errors.push('Destination City is required.');
    if (!$('select[name="payment_type"]').val()) errors.push('Payment Type is required.');
    if (!$('select[name="payment_mode[]"]').val() || $('select[name="payment_mode[]"]').val().length === 0) errors.push('At least one Payment Mode must be selected.');
    if ($('#finalAmountHidden').val() <= 0) errors.push('Grand Total amount must be greater than zero. Please ensure the Amount is correctly entered in Pricing Options.');
    
    if (errors.length > 0) {
        $('#validationList').html(errors.map(err => `<li>${err}</li>`).join(''));
        $('#validationAlert').show();
        window.scrollTo({ top: 0, behavior: 'smooth' });
        return false;
    }
    $('#validationAlert').hide();
    
    const btn = $(this).find('button[type="submit"]');
    const ogHtml = btn.html();
    btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Saving...');
    
    fetch('estimate_save.php', {
        method: 'POST',
        body: new FormData(this)
    })
    .then(r => r.json())
    .then(res => {
        if (res.success) {
            Swal.fire({ icon: 'success', title: 'Saved!', text: res.message, allowOutsideClick: false })
            .then(() => window.location.href = res.redirect);
        } else {
            Swal.fire({ icon: 'error', title: 'Error', text: res.message });
            btn.prop('disabled', false).html(ogHtml);
        }
    })
    .catch(err => {
        Swal.fire({ icon: 'error', title: 'Error', text: err.message });
        btn.prop('disabled', false).html(ogHtml);
    });
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>