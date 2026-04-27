<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth_guard.php';
requireLogin();

$pdo = db();
$leadId = (int)($_GET['lead_id'] ?? 0);

// Fetch Lead Data (Error Handling Fixed)
if ($leadId > 0) {
    $stmt = $pdo->prepare("SELECT * FROM leads WHERE id = ?");
    $stmt->execute([$leadId]);
    $lead = $stmt->fetch();
    if (!$lead) {
        $lead = ['name' => '', 'mobile' => '', 'email' => '', 'travel_date' => '', 'adults' => 0]; // Default Fallback
    }
} else {
    $lead = ['name' => '', 'mobile' => '', 'email' => '', 'travel_date' => '', 'adults' => 0]; // Default Fallback
}

$pageTitle = 'Create Cab Estimate';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<!-- ============================================== -->
<!-- CSS INCLUDES (IN CORRECT ORDER)               -->
<!-- ============================================== -->
<link href="https://cdn.jsdelivr.net/npm/summernote@0.8.18/dist/summernote-lite.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/css/select2.min.css" rel="stylesheet">

<style>
    .bg-cab { background-color: #ffc107 !important; color: #000; }
    .crm-card { background: #fff; border-radius: 8px; border: 1px solid #dee2e6; margin-bottom: 20px; box-shadow: 0 2px 4px rgba(0,0,0,.05); }
    .crm-card-header { padding: 12px 15px; font-weight: bold; border-bottom: 1px solid #eee; }
    .crm-card-body { padding: 15px; }
    
    .empty-customer-box { border: 1px solid #ddd; border-radius: 8px; padding: 30px; text-align: center; background: #fff; }
    .empty-customer-box .avatar-placeholder { width: 60px; height: 60px; background: #eef2f7; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; font-size: 24px; color: #a1b0c2; margin-bottom: 15px; }
    .filled-customer-box { background: #f8f9fa; border-left: 4px solid #0093dd; padding: 15px; border-radius: 4px; }
    
    .select2-container .select2-selection--multiple { min-height: 38px; border: 1px solid #ced4da; }
    
    /* Fix Summernote toolbar styling */
    .note-editor.note-frame { border: 1px solid #ced4da; border-radius: 4px; }
    .note-toolbar { background-color: #f8f9fa; border-bottom: 1px solid #dee2e6; }
</style>

<!-- ============================================== -->
<!-- MAIN FORM STARTS HERE                         -->
<!-- ============================================== -->
<div class="content-wrapper p-3">
    <form action="estimate_save.php" method="POST" id="cabForm">
        <input type="hidden" name="lead_id" value="<?= htmlspecialchars($leadId) ?>">
        <input type="hidden" name="estimate_type" value="Cab">

        <div class="d-flex justify-content-between align-items-center mb-3">
            <h4><i class="fas fa-taxi text-warning"></i> Create Cab Estimate</h4>
            <div>
                <a href="view_lead.php?id=<?= htmlspecialchars($leadId) ?>" class="btn btn-dark btn-sm">Cancel</a>
            </div>
        </div>

        <!-- 1. BILLED TO SECTION -->
        <div class="row">
            <div class="col-md-12 mb-4">
                <h5 class="font-weight-bold">Billed To (Customer details)</h5>
                
                <input type="text" class="form-control mb-3" placeholder="Search Customer..." readonly onclick="openCustomerModal()">

                <!-- EMPTY STATE -->
                <div id="billedToEmptyState" class="empty-customer-box">
                    <div class="avatar-placeholder"><i class="fas fa-user"></i></div>
                    <h6 class="mb-3">Select a Customer from list<br><small class="text-muted">or</small></h6>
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
                    <p class="mb-0"><i class="fas fa-building mr-2 text-muted"></i> <span id="disp_company"></span> | <strong>GST:</strong> <span id="disp_gst"></span></p>

                    <!-- Hidden inputs for customer data -->
                    <input type="hidden" name="customer_name" id="in_name">
                    <input type="hidden" name="mobile" id="in_phone">
                    <input type="hidden" name="email" id="in_email">
                    <input type="hidden" name="state" id="in_state">
                    <input type="hidden" name="company" id="in_company">
                    <input type="hidden" name="country" id="in_country">
                    <input type="hidden" name="gstin" id="in_gstin">
                    <input type="hidden" name="address" id="in_address">
                </div>
            </div>
        </div>

        <!-- 2. TRIP DETAILS -->
        <div class="crm-card border-warning">
            <div class="crm-card-header bg-cab">Trip Details</div>
            <div class="crm-card-body">
                <div class="row">
                    <div class="form-group col-sm-4">
                        <label>Trip Type</label>
                        <input type="text" class="form-control" name="service_data[trip_type]" placeholder="Trip Type">
                    </div>
                    <div class="form-group col-sm-4">
                        <label>Vehicle Type</label>
                        <select class="form-control" name="service_data[vehicle_type]">
                            <option value="">Select Vehicle Type</option>
                            <option value="Jeep">Jeep</option>
                            <option value="Maruti Suzuki Swift">Maruti Suzuki Swift</option>
                            <option value="Toyota Innova Crysta">Toyota Innova Crysta</option>
                            <option value="Force Traveller">Force Traveller</option>
                            <option value="Mini Bus">Mini Bus</option>
                        </select>
                    </div>
                    <div class="form-group col-sm-4">
                        <label>Journey Start Date</label>
                        <input type="date" class="form-control" name="service_data[start_date]" value="<?= htmlspecialchars($lead['travel_date'] ?? '') ?>">
                    </div>
                    <div class="form-group col-sm-4">
                        <label>Journey End Date</label>
                        <input type="date" class="form-control" name="service_data[end_date]">
                    </div>
                    <div class="form-group col-sm-4">
                        <label>No of Days</label>
                        <input type="number" class="form-control" name="service_data[days]" value="0">
                    </div>
                    <div class="form-group col-sm-4">
                        <label>Pickup Point</label>
                        <input type="text" class="form-control" name="service_data[pick_up]" placeholder="Pickup Point">
                    </div>
                    <div class="form-group col-sm-4">
                        <label>Drop Point</label>
                        <input type="text" class="form-control" name="service_data[drop]" placeholder="Drop Point">
                    </div>
                    <div class="form-group col-sm-4">
                        <label>Pickup Time</label>
                        <input type="time" class="form-control" name="service_data[pickup_time]">
                    </div>
                    <div class="form-group col-sm-4">
                        <label>No of Riders</label>
                        <input type="number" class="form-control" name="service_data[total_riders]" value="<?= htmlspecialchars($lead['adults'] ?? 0) ?>">
                    </div>
                    <div class="form-group col-sm-12">
                        <label>No. of Cab</label>
                        <input type="number" class="form-control" name="service_data[no_of_cab]" value="1">
                    </div>

                    <!-- Payment Type & Mode (Select2 - Multi Select) -->
                    <div class="form-group col-sm-6">
                        <label>Payment Type</label>
                        <select class="form-control select2-multi" name="service_data[payment_type][]" multiple="multiple">
                            <option value="1">50%</option>
                            <option value="3">75%</option>
                            <option value="2">100%</option>
                        </select>
                    </div>
                    <div class="form-group col-sm-6">
                        <label>Payment Mode</label>
                        <select class="form-control select2-multi" name="service_data[payment_modes][]" multiple="multiple">
                            <option value="4">JSI Razorpay</option>
                            <option value="10">JSI HDFC UPI</option>
                            <option value="12">JSI HDFC Bank</option>
                            <option value="15">PayU</option>
                            <option value="16">CashFree - JSI</option>
                        </select>
                    </div>
                    <div class="form-group col-sm-12">
                        <label>Note</label>
                        <textarea class="form-control summernote" name="service_data[note]"></textarea>
                    </div>
                </div>
            </div>
        </div>

        <!-- 3. CAB OPTIONS -->
        <div class="card card-warning mb-4">
            <div class="card-header bg-cab">
                <h3 class="card-title m-0 font-weight-bold" style="font-size: 16px;">Cab Options</h3>
            </div>
            <div class="card-body p-0">
                <table id="option" class="table table-striped mb-0">
                    <thead>
                        <tr>
                            <th>Content</th>
                            <th>Amount</th>
                            <th>Discount</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr id="cab-option-row0">
                            <td style="width:50%"><input type="text" name="option[0][content]" placeholder="Content" class="form-control" required></td>
                            <td><input type="number" name="option[0][amount]" placeholder="Amount" class="form-control amount" value="0" required></td>
                            <td><input type="number" name="option[0][discount]" placeholder="Discount" class="form-control discount" value="0" required></td>
                            <td class="text-right"><button type="button" onclick="removeCabOption(0);" class="btn btn-danger btn-sm"><i class="fas fa-minus-circle"></i></button></td>
                        </tr>
                    </tbody>
                    <tfoot>
                        <tr>
                            <td class="text-right" colspan="4"><button type="button" onclick="addCabOption();" class="btn btn-secondary btn-sm"><i class="fas fa-plus-circle"></i> Add Option</button></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        <!-- 4. INCLUSIONS & EXCLUSIONS -->
        <div class="row mb-4">
            <div class="col-sm-6">
                <div class="card card-warning">
                    <div class="card-header bg-cab">
                        <h3 class="card-title m-0">Inclusions</h3>
                    </div>
                    <div class="card-body p-0">
                        <table id="inclusion" class="table table-striped mb-0">
                            <tbody>
                                <tr id="inclusion-row0">
                                    <td><input type="text" name="inclusion[0][content]" value="Expert Driver" placeholder="Content" class="form-control" required></td>
                                    <td class="text-right"><button type="button" onclick="removeInclusion(0);" class="btn btn-danger btn-sm"><i class="fas fa-minus-circle"></i></button></td>
                                </tr>
                                <tr id="inclusion-row1">
                                    <td><input type="text" name="inclusion[1][content]" value="24x7 Customer Care" placeholder="Content" class="form-control" required></td>
                                    <td class="text-right"><button type="button" onclick="removeInclusion(1);" class="btn btn-danger btn-sm"><i class="fas fa-minus-circle"></i></button></td>
                                </tr>
                                <tr id="inclusion-row2">
                                    <td><input type="text" name="inclusion[2][content]" value="State Tax" placeholder="Content" class="form-control" required></td>
                                    <td class="text-right"><button type="button" onclick="removeInclusion(2);" class="btn btn-danger btn-sm"><i class="fas fa-minus-circle"></i></button></td>
                                </tr>
                                <tr id="inclusion-row3">
                                    <td><input type="text" name="inclusion[3][content]" value="Road Tax" placeholder="Content" class="form-control" required></td>
                                    <td class="text-right"><button type="button" onclick="removeInclusion(3);" class="btn btn-danger btn-sm"><i class="fas fa-minus-circle"></i></button></td>
                                </tr>
                            </tbody>
                            <tfoot>
                                <tr>
                                    <td colspan="2" class="text-right"><button type="button" onclick="addCabInclusion();" class="btn btn-secondary btn-sm"><i class="fas fa-plus-circle"></i> Add</button></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>

            <div class="col-sm-6">
                <div class="card card-warning">
                    <div class="card-header bg-cab">
                        <h3 class="card-title m-0">Exclusions</h3>
                    </div>
                    <div class="card-body p-0">
                        <table id="exclusion" class="table table-striped mb-0">
                            <tbody>
                                <tr id="exclusion-row0">
                                    <td><input type="text" name="exclusion[0][content]" value="Toll Tax" placeholder="Content" class="form-control" required></td>
                                    <td class="text-right"><button type="button" onclick="removeExclusion(0);" class="btn btn-danger btn-sm"><i class="fas fa-minus-circle"></i></button></td>
                                </tr>
                                <tr id="exclusion-row1">
                                    <td><input type="text" name="exclusion[1][content]" value="Parking" placeholder="Content" class="form-control" required></td>
                                    <td class="text-right"><button type="button" onclick="removeExclusion(1);" class="btn btn-danger btn-sm"><i class="fas fa-minus-circle"></i></button></td>
                                </tr>
                                <tr id="exclusion-row2">
                                    <td><input type="text" name="exclusion[2][content]" value="Night Driver allowance" placeholder="Content" class="form-control" required></td>
                                    <td class="text-right"><button type="button" onclick="removeExclusion(2);" class="btn btn-danger btn-sm"><i class="fas fa-minus-circle"></i></button></td>
                                </tr>
                                <tr id="exclusion-row3">
                                    <td><input type="text" name="exclusion[3][content]" value="State Tax" placeholder="Content" class="form-control" required></td>
                                    <td class="text-right"><button type="button" onclick="removeExclusion(3);" class="btn btn-danger btn-sm"><i class="fas fa-minus-circle"></i></button></td>
                                </tr>
                                <tr id="exclusion-row4">
                                    <td><input type="text" name="exclusion[4][content]" value="Anything which is not mentioned in the package." placeholder="Content" class="form-control" required></td>
                                    <td class="text-right"><button type="button" onclick="removeExclusion(4);" class="btn btn-danger btn-sm"><i class="fas fa-minus-circle"></i></button></td>
                                </tr>
                            </tbody>
                            <tfoot>
                                <tr>
                                    <td colspan="2" class="text-right"><button type="button" onclick="addCabExclusion();" class="btn btn-secondary btn-sm"><i class="fas fa-plus-circle"></i> Add</button></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- 5. GST & PG CHARGES -->
        <div class="card card-warning mb-4">
            <div class="card-header bg-cab">
                <h3 class="card-title m-0 font-weight-bold" style="font-size: 16px;">GST & PG Charges</h3>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="form-group col-sm-6">
                        <label>GST Filed</label>
                        <select class="form-control" name="gst_filed">
                            <option value="">GST not required</option>
                            <option value="0">GST included in the package</option>
                            <option value="5">GST 5%</option>
                            <option value="18">GST 18%</option>
                        </select>
                    </div>
                    <div class="form-group col-sm-6">
                        <label>PG Charges Filed</label>
                        <select class="form-control" name="pg_charges_filed">
                            <option value="">PG charges not required</option>
                            <option value="0">PG charges included in the package</option>
                            <option value="3">PG charges 3%</option>
                            <option value="4">PG charges 4%</option>
                            <option value="5">PG charges 5%</option>
                        </select>
                    </div>
                </div>
            </div>
        </div>

        <!-- 6. ITINERARIES -->
        <div class="card card-warning mb-4">
            <div class="card-header bg-cab">
                <h3 class="card-title m-0 font-weight-bold" style="font-size: 16px;">Itineraries</h3>
            </div>
            <div class="card-body p-0">
                <table id="iternaries_option" class="table table-striped mb-0">
                    <tbody>
                        <tr>
                            <td style="width:35%;">
                                <select class="form-control" name="iternary_state" onchange="getIternaries()">
                                    <option>Please Select Itinerary State</option>
                                    <option value="1">Jim Corbett</option>
                                    <option value="2">Rajasthan</option>
                                    <option value="4">Gir National Park</option>
                                    <option value="5">Himachal</option>
                                    <option value="11">Kaziranga</option>
                                </select>
                            </td>
                            <td style="width:25%;">
                                <select name="duration" class="form-control" onchange="getIternaries()">
                                    <option value="1">1 Night</option>
                                    <option value="2">2 Nights</option>
                                    <option value="3">3 Nights</option>
                                    <option value="4">4 Nights</option>
                                </select>
                            </td>
                            <td>
                                <select class="form-control" name="iternary" id="iternary" onchange="showIternaries(this.value)">
                                    <option>Select Itinerary</option>
                                </select>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- 7. TERMS & CONDITIONS -->
        <div class="card card-warning mb-4">
            <div class="card-header bg-cab">
                <h3 class="card-title m-0 font-weight-bold" style="font-size: 16px;">Terms and Conditions</h3>
            </div>
            <div class="card-body p-0">
                <table id="term" class="table table-striped mb-0">
                    <thead><tr><th>Content</th><th class="text-right">Action</th></tr></thead>
                    <tbody>
                        <tr id="term-row0"><td><input type="text" name="term[0][content]" value="Policy Regarding Cancellation/ No Show / Early Departure" class="form-control" required></td><td class="text-right"><button type="button" onclick="removeTerm(0);" class="btn btn-danger btn-sm"><i class="fas fa-minus-circle"></i></button></td></tr>
                        <tr id="term-row1"><td><input type="text" name="term[1][content]" value="30 days prior to arrival - 20% of the Cab cost." class="form-control" required></td><td class="text-right"><button type="button" onclick="removeTerm(1);" class="btn btn-danger btn-sm"><i class="fas fa-minus-circle"></i></button></td></tr>
                        <tr id="term-row2"><td><input type="text" name="term[2][content]" value="15 days to 29 days prior to arrival - 30% of the Cab cost." class="form-control" required></td><td class="text-right"><button type="button" onclick="removeTerm(2);" class="btn btn-danger btn-sm"><i class="fas fa-minus-circle"></i></button></td></tr>
                        <tr id="term-row3"><td><input type="text" name="term[3][content]" value="07 days to 14 days prior to arrival - 40 % of the cab cost" class="form-control" required></td><td class="text-right"><button type="button" onclick="removeTerm(3);" class="btn btn-danger btn-sm"><i class="fas fa-minus-circle"></i></button></td></tr>
                        <tr id="term-row4"><td><input type="text" name="term[4][content]" value="Less than 48 hours or no show - NO REFUND." class="form-control" required></td><td class="text-right"><button type="button" onclick="removeTerm(4);" class="btn btn-danger btn-sm"><i class="fas fa-minus-circle"></i></button></td></tr>
                    </tbody>
                    <tfoot>
                        <tr><td colspan="2" class="text-right"><button type="button" onclick="addCabTerm();" class="btn btn-secondary btn-sm"><i class="fas fa-plus-circle"></i> Add Term</button></td></tr>
                    </tfoot>
                </table>
            </div>
        </div>

        <!-- 8. SUBMIT BUTTON -->
        <div class="row mt-4 mb-5">
            <div class="col-md-12 text-center">
                <hr>
                <button type="submit" class="btn btn-success btn-lg px-5 shadow"><i class="fas fa-check-circle"></i> Save & Generate Estimate</button>
            </div>
        </div>
    </form>
</div>

<!-- ============================================== -->
<!-- CUSTOMER DETAILS MODAL                        -->
<!-- ============================================== -->
<div class="modal fade" id="customerModal" tabindex="-1" role="dialog" aria-hidden="true" data-backdrop="static">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <form id="modalCustomerForm">
                <div class="modal-header" style="background:#0093dd;color:white">
                    <h4 class="modal-title">Add Customer Details</h4>
                    <button type="button" class="btn-close btn-close-white" data-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label>Name <span class="text-danger">*</span></label>
                            <input type="text" id="m_name" class="form-control" required value="<?= htmlspecialchars($lead['name'] ?? '') ?>">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label>Phone Number <span class="text-danger">*</span></label>
                            <input type="text" id="m_phone" class="form-control" required value="<?= htmlspecialchars($lead['mobile'] ?? '') ?>">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label>Email Id <span class="text-danger">*</span></label>
                            <input type="email" id="m_email" class="form-control" required value="<?= htmlspecialchars($lead['email'] ?? '') ?>">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label>State <span class="text-danger">*</span></label>
                            <select id="m_state" class="form-control" required>
                                <option value="">Select State</option>
                                <option value="Delhi" selected>Delhi</option>
                                <option value="Maharashtra">Maharashtra</option>
                                <option value="Uttar Pradesh">Uttar Pradesh</option>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label>Company</label>
                            <input type="text" id="m_company" class="form-control">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label>Country <span class="text-danger">*</span></label>
                            <select id="m_country" class="form-control" required>
                                <option value="India" selected>India</option>
                                <option value="Other">Other</option>
                            </select>
                        </div>
                        <div class="col-md-12 mb-3">
                            <label>GSTIN</label>
                            <input type="text" id="m_gstin" class="form-control">
                        </div>
                        <div class="col-md-12 mb-3">
                            <label>Address <span class="text-danger">*</span></label>
                            <textarea class="form-control" id="m_address" required></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-info">Save Customer</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ============================================== -->
<!-- SCRIPTS - CRITICAL CORRECT ORDER               -->
<!-- ============================================== -->
<!-- ================= REQUIRED JS LIBRARIES ================= -->






</main><!-- /#mainContent -->

<!-- jQuery -->
<!--<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>-->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

<!-- Bootstrap JS -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.2/js/bootstrap.bundle.min.js"></script>
<!-- Chart.js -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js"></script>
<!-- Custom CRM JS -->
<script src="https://junglesafaribharat.com/crm/assets/js/main.js"></script>
<!-- Summernote JS (depends on jQuery and Bootstrap) -->
<script src="https://cdn.jsdelivr.net/npm/summernote@0.8.18/dist/summernote-lite.min.js"></script>

<!-- Select2 JS (depends on jQuery) -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/js/select2.min.js"></script>

<!-- Toast Container -->
<div id="toastContainer" class="toast-container"></div>

<?php if(!empty($extraJS)): ?>
<script>
<?= $extraJS ?>
</script>
<?php endif; ?>
<script>
$(document).ready(function () {

    // ================= INIT =================
    $('.summernote').summernote({
        height: 120
    });

    $('.select2-multi').select2({
        placeholder: "Select options",
        allowClear: true,
        width: '100%'
    });

    // ================= AUTO CUSTOMER FILL =================
    if ($('#m_name').val() !== '') {

        fillCustomerData();

    } else {
        $('#customerModal').modal('show');
    }

});


// ================= CUSTOMER FUNCTIONS =================
function openCustomerModal() {
    $('#customerModal').modal('show');
}

function fillCustomerData() {

    $('#in_name').val($('#m_name').val());
    $('#in_phone').val($('#m_phone').val());
    $('#in_email').val($('#m_email').val());
    $('#in_state').val($('#m_state').val());
    $('#in_company').val($('#m_company').val());
    $('#in_country').val($('#m_country').val());
    $('#in_gstin').val($('#m_gstin').val());
    $('#in_address').val($('#m_address').val());

    $('#disp_name').text($('#m_name').val());
    $('#disp_phone').text($('#m_phone').val());
    $('#disp_email').text($('#m_email').val());
    $('#disp_address').text($('#m_address').val() + ', ' + $('#m_state').val());
    $('#disp_company').text($('#m_company').val() || 'N/A');
    $('#disp_gst').text($('#m_gstin').val() || 'N/A');

    $('#billedToEmptyState').hide();
    $('#billedToFilledState').show();
}

$('#modalCustomerForm').on('submit', function (e) {
    e.preventDefault();
    fillCustomerData();
    $('#customerModal').modal('hide');
});


// ================= FORM VALIDATION =================
$('#cabForm').on('submit', function (e) {

    if ($('#in_name').val() === '') {
        e.preventDefault();
        alert("Please Add Customer Details first!");
        openCustomerModal();
    }

});


// ================= DAYS AUTO CALC =================
$('input[name="service_data[start_date]"], input[name="service_data[end_date]"]').on('change', function () {

    let start = new Date($('input[name="service_data[start_date]"]').val());
    let end = new Date($('input[name="service_data[end_date]"]').val());

    if (start && end && end >= start) {
        let diff = (end - start) / (1000 * 60 * 60 * 24) + 1;
        $('input[name="service_data[days]"]').val(diff);
    }

});


// ================= CAB OPTIONS =================
let cabOptIndex = 1;

function addCabOption() {
    let html = `<tr id="cab-option-row${cabOptIndex}">
        <td><input type="text" name="option[${cabOptIndex}][content]" class="form-control" required></td>
        <td><input type="number" name="option[${cabOptIndex}][amount]" class="form-control amount" value="0"></td>
        <td><input type="number" name="option[${cabOptIndex}][discount]" class="form-control discount" value="0"></td>
        <td><button type="button" onclick="removeCabOption(${cabOptIndex})" class="btn btn-danger btn-sm">-</button></td>
    </tr>`;
    $('#option tbody').append(html);
    cabOptIndex++;
}

function removeCabOption(index) {
    $('#cab-option-row' + index).remove();
    calculateTotal();
}


// ================= TOTAL CALCULATION =================
function calculateTotal() {
    let total = 0;

    $('.amount').each(function (i) {
        let amt = parseFloat($(this).val()) || 0;
        let disc = parseFloat($('.discount').eq(i).val()) || 0;
        total += (amt - disc);
    });

    console.log("Total Amount:", total);
}

$(document).on('keyup change', '.amount, .discount', function () {
    calculateTotal();
});


// ================= INCLUSIONS =================
let inclusionIndex = 4;

function addCabInclusion() {
    let html = `<tr id="inclusion-row${inclusionIndex}">
        <td><input type="text" name="inclusion[${inclusionIndex}][content]" class="form-control" required></td>
        <td><button onclick="removeInclusion(${inclusionIndex})" class="btn btn-danger btn-sm">-</button></td>
    </tr>`;
    $('#inclusion tbody').append(html);
    inclusionIndex++;
}

function removeInclusion(index) {
    $('#inclusion-row' + index).remove();
}


// ================= EXCLUSIONS =================
let exclusionIndex = 5;

function addCabExclusion() {
    let html = `<tr id="exclusion-row${exclusionIndex}">
        <td><input type="text" name="exclusion[${exclusionIndex}][content]" class="form-control" required></td>
        <td><button onclick="removeExclusion(${exclusionIndex})" class="btn btn-danger btn-sm">-</button></td>
    </tr>`;
    $('#exclusion tbody').append(html);
    exclusionIndex++;
}

function removeExclusion(index) {
    $('#exclusion-row' + index).remove();
}


// ================= TERMS =================
let termIndex = 5;

function addCabTerm() {
    let html = `<tr id="term-row${termIndex}">
        <td><input type="text" name="term[${termIndex}][content]" class="form-control" required></td>
        <td><button onclick="removeTerm(${termIndex})" class="btn btn-danger btn-sm">-</button></td>
    </tr>`;
    $('#term tbody').append(html);
    termIndex++;
}

function removeTerm(index) {
    $('#term-row' + index).remove();
}


// ================= ITINERARY =================
function getIternaries() {
    console.log("Fetch itineraries (AJAX yaha add karo)");
}

function showIternaries(val) {
    console.log("Selected itinerary:", val);
}

</script>

</body>
</html>


