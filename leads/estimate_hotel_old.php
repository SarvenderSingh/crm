<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth_guard.php';
requireLogin();

$pdo = db();
$leadId = (int)($_GET['lead_id'] ?? 0);

// Lead data fetch for auto-fill
$stmt = $pdo->prepare("SELECT * FROM leads WHERE id = ?");
$stmt->execute([$leadId]);
$lead = $stmt->fetch();

if (!$lead) { die("Error: Lead ID invalid hai."); }

$pageTitle = 'Create Hotel Estimate';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<!-- Summernote -->
<link href="https://cdn.jsdelivr.net/npm/summernote@0.8.18/dist/summernote-bs4.min.css" rel="stylesheet">

<style>
    .bg-orange { background-color: #ff851b !important; color: #fff; }
    .crm-card { background: #fff; border-radius: 8px; border: 1px solid #dee2e6; margin-bottom: 20px; box-shadow: 0 2px 4px rgba(0,0,0,.05); }
    .crm-card-header { padding: 12px 15px; font-weight: bold; border-bottom: 1px solid #eee; }
    .crm-card-body { padding: 15px; }
    .section-heading { font-size: 14px; font-weight: 700; text-transform: uppercase; color: #555; margin-bottom: 15px; display: block; border-bottom: 1px solid #f0f0f0; padding-bottom: 5px; }
</style>

<div class="content-wrapper p-3">
    <form action="estimate_save.php" method="POST" id="hotelForm">
        <input type="hidden" name="lead_id" value="<?= $leadId ?>">
        <input type="hidden" name="estimate_type" value="Hotel">

        <div class="d-flex justify-content-between align-items-center mb-3">
            <h4><i class="fas fa-hotel text-orange"></i> Create Hotel Estimate</h4>
            <div>
                <a href="view_lead.php?id=<?= $leadId ?>" class="btn btn-dark btn-sm">Cancel</a>
                <button type="submit" class="btn btn-success btn-sm"><i class="fas fa-check"></i> Save Estimate</button>
            </div>
        </div>

        <!-- 1. Billed To Section -->
        <div class="row">
            <div class="col-md-8 mx-auto">
                <div class="crm-card border-primary">
                    <div class="crm-card-body">
                        <span class="section-heading text-primary">Billed To (Customer Details)</span>
                        <div class="row">
                            <div class="col-md-6 mb-2">
                                <label class="small font-weight-bold">Customer Name *</label>
                                <input type="text" name="customer_name" class="form-control" value="<?= htmlspecialchars($lead['name']) ?>" required>
                            </div>
                            <div class="col-md-6 mb-2">
                                <label class="small font-weight-bold">Mobile Number *</label>
                                <input type="text" name="mobile" class="form-control" value="<?= htmlspecialchars($lead['mobile']) ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="small font-weight-bold">Email Address</label>
                                <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($lead['email']) ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="small font-weight-bold">Website / Source</label>
                                <select name="website" class="form-control">
                                    <option value="penchsafari.com">penchsafari.com</option>
                                    <option value="junglesafaribharat.com">junglesafaribharat.com</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- 2. Hotel Details -->
        <div class="crm-card">
            <div class="crm-card-header bg-orange text-white">Hotel Details</div>
            <div class="crm-card-body">
                <div class="row">
                    <div class="col-md-3 mb-3">
                        <label class="small font-weight-bold">Destination / City</label>
                        <input type="text" name="service_data[destination]" class="form-control" placeholder="e.g. Jim Corbett" value="<?= htmlspecialchars($lead['city'] ?? '') ?>">
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="small font-weight-bold">Hotel Name</label>
                        <input type="text" name="service_data[hotel_name]" class="form-control" placeholder="Enter Hotel Name">
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="small font-weight-bold">Check-In Date</label>
                        <input type="date" name="service_data[check_in]" class="form-control" value="<?= $lead['check_in'] ?>">
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="small font-weight-bold">Check-Out Date</label>
                        <input type="date" name="service_data[check_out]" class="form-control" value="<?= $lead['check_out'] ?>">
                    </div>

                    <div class="col-md-3 mb-2">
                        <label class="small font-weight-bold">No. of Adults</label>
                        <input type="number" name="service_data[adults]" class="form-control" value="<?= $lead['adults'] ?>">
                    </div>
                    <div class="col-md-3 mb-2">
                        <label class="small font-weight-bold">No. of Children</label>
                        <input type="number" name="service_data[childs]" class="form-control" value="0">
                    </div>
                    <div class="col-md-3 mb-2">
                        <label class="small font-weight-bold">No. of Rooms</label>
                        <input type="number" name="service_data[rooms]" class="form-control" value="1">
                    </div>
                    <div class="col-md-3 mb-2">
                        <label class="small font-weight-bold">Extra Beds</label>
                        <input type="number" name="service_data[beds]" class="form-control" value="0">
                    </div>
                </div>
            </div>
        </div>

        <!-- 3. Payment Particulars -->
        <div class="crm-card">
            <div class="crm-card-header bg-secondary text-white">Payment Particulars</div>
            <div class="card-body p-0">
                <table class="table table-sm table-striped mb-0" id="itemsTable">
                    <thead>
                        <tr>
                            <th>Particular Description</th>
                            <th style="width: 150px;">Amount (₹)</th>
                            <th style="width: 100px;">Rate %</th>
                            <th style="width: 50px;"></th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td><input type="text" name="items[0][particular]" class="form-control form-control-sm" value="Hotel Accommodation Charges"></td>
                            <td><input type="number" name="items[0][amount]" class="form-control form-control-sm price-input" value="0" oninput="calculateTotal()"></td>
                            <td><input type="number" name="items[0][rate]" class="form-control form-control-sm" value="12"></td>
                            <td></td>
                        </tr>
                    </tbody>
                </table>
                <div class="p-2 border-top">
                    <button type="button" class="btn btn-outline-secondary btn-xs" onclick="addItemRow()">+ Add Row</button>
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
                            <tbody>
                                <tr><td><input type="text" name="inclusions[]" class="form-control form-control-sm" value="Welcome drink on arrival"></td></tr>
                                <tr><td><input type="text" name="inclusions[]" class="form-control form-control-sm" value="Breakfast & Dinner (MAP)"></td></tr>
                            </tbody>
                        </table>
                        <button type="button" class="btn btn-link btn-xs" onclick="addListRow('incTable')">+ Add Inclusion</button>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="crm-card">
                    <div class="crm-card-header bg-light small font-weight-bold">Exclusions</div>
                    <div class="crm-card-body p-0">
                        <table class="table table-sm mb-0" id="excTable">
                            <tbody><tr><td><input type="text" name="exclusions[]" class="form-control form-control-sm" value="Laundry & Phone calls"></td></tr></tbody>
                        </table>
                        <button type="button" class="btn btn-link btn-xs" onclick="addListRow('excTable')">+ Add Exclusion</button>
                    </div>
                </div>
            </div>
        </div>

        <!-- 5. Internal Notes -->
        <div class="crm-card">
            <div class="crm-card-header bg-light small font-weight-bold">Room Details & Special Requests</div>
            <div class="crm-card-body p-0">
                <textarea name="details" class="summernote"></textarea>
            </div>
        </div>

        <!-- Final Calculation Card -->
        <div class="row">
            <div class="col-md-4 ml-auto">
                <div class="p-3 bg-light border rounded text-right">
                    <div class="mb-2">Subtotal: <strong id="subtotalDisp">₹ 0</strong></div>
                    <div class="h4 text-success font-weight-bold">Total: <span id="grandTotalDisp">₹ 0</span></div>
                    <input type="hidden" name="amount" id="base_amount_hidden" value="0">
                </div>
            </div>
        </div>
    </form>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/summernote@0.8.18/dist/summernote-bs4.min.js"></script>

<script>
$(document).ready(function() {
    $('.summernote').summernote({ height: 120 });
});

function addItemRow() {
    let i = $('#itemsTable tbody tr').length;
    let row = `<tr>
        <td><input type="text" name="items[\${i}][particular]" class="form-control form-control-sm"></td>
        <td><input type="number" name="items[\${i}][amount]" class="form-control form-control-sm price-input" oninput="calculateTotal()"></td>
        <td><input type="number" name="items[\${i}][rate]" class="form-control form-control-sm" value="12"></td>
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
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>