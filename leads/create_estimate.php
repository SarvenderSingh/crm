<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth_guard.php';
requireLogin();

$pdo = db();
$leadId = (int)($_GET['lead_id'] ?? $_GET['id'] ?? 0);

// Fetch Lead for Auto-fill
$stmt = $pdo->prepare("SELECT * FROM leads WHERE id = ?");
$stmt->execute([$leadId]);
$lead = $stmt->fetch();

if (!$lead) { die("Invalid Lead ID"); }

$pageTitle = 'Safari Estimate - #' . $leadId;
require_once __DIR__ . '/../includes/header.php';
?>

<!-- Required CSS for Select2 and Summernote (As per reference UI) -->
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<link href="https://cdn.jsdelivr.net/npm/summernote@0.8.18/dist/summernote-bs4.min.css" rel="stylesheet">

<?php require_once __DIR__ . '/../includes/sidebar.php'; ?>

<div class="content-wrapper">
    <!-- Breadcrumb Header -->
    <section class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6"><h1><i class="fab fa-safari"></i> Safari Estimate</h1></div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="index.php">Dashboard</a></li>
                        <li class="breadcrumb-item active">Safari Estimate</li>
                    </ol>
                </div>
            </div>
        </div>
    </section>

    <section class="content">
        <div class="card shadow-sm">
            <div class="card-header">
                <div class="card-tools">
                    <a href="view_lead.php?id=<?= $leadId ?>" class="btn btn-dark">Back</a>
                    <button class="btn btn-success" type="submit" form="safariForm">Submit</button>
                </div>
            </div>

            <form method="POST" action="save_estimate.php" id="safariForm">
                <input type="hidden" name="lead_id" value="<?= $leadId ?>">

                <div class="card-body">
                    <!-- BILLED TO SECTION (Centered as per reference) -->
                    <div class="row">
                        <div class="col-sm-7 mx-auto">
                            <div class="form-group">
                                <label class="col-sm-12 col-form-label">Billed To (Customer details)</label>
                                <div class="col-sm-12"><input type="text" class="form-control" value="<?= htmlspecialchars($lead['name']) ?>" readonly></div>
                            </div>
                        </div>

                        <!-- CUSTOMer DETAIL BOX -->
                        <div class="col-sm-7 mx-auto">
                            <div class="p-3 mb-4 rounded border bg-light shadow-sm">
                                <p class="font-weight-bold text-info border-bottom pb-2">Customer Details</p>
                                <table class="table table-sm table-borderless m-0">
                                    <tbody>
                                        <tr><td>Name</td><td class="text-right"><?= htmlspecialchars($lead['name']) ?></td></tr>
                                        <tr><td>Email</td><td class="text-right"><?= htmlspecialchars($lead['email'] ?: 'N/A') ?></td></tr>
                                        <tr><td>Mobile</td><td class="text-right"><?= htmlspecialchars($lead['mobile']) ?></td></tr>
                                        <tr><td>State</td><td class="text-right"><?= htmlspecialchars($lead['state'] ?: $lead['country'] ?: 'N/A') ?></td></tr>
                                        <tr><td>Address</td><td class="text-right small text-muted"><?= htmlspecialchars($lead['notes'] ?: 'N/A') ?></td></tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <!-- SAFARI DETAILS CARD -->
                    <div class="card card-outline card-brown shadow-sm mb-4" style="border-top: 3px solid #8d6e63;">
                        <div class="card-header"><h3 class="card-title font-weight-bold">Safari Details</h3></div>
                        <div class="card-body">
                            <div class="form-group mb-3">
                                <label>Choose Sanctuary</label>
                                <select id="sanctuary" class="form-control" name="sanctuary" onchange="loadSanctuaryForm(this.value)" required>
                                    <option value="">Select Sanctuary</option>
                                    <option value="gir">Gir</option>
                                    <option value="jim">Jim Corbett</option>
                                    <option value="ranthambore">Ranthambore</option>
                                    <option value="tadoba">Tadoba</option>
                                    <option value="kaziranga">Kaziranga</option>
                                </select>
                            </div>

                            <!-- Dynamic Sanctuary Rows (Same as Reference) -->
                            <div id="sanc_logic_box">
                                <div class="row sanc-row" id="jim_fields" style="display:none;">
                                    <div class="form-group col-sm-4"><label>Mode of Vehicle</label><select name="meta[mode]" class="form-control"><option>Jeep</option><option>Canter</option></select></div>
                                    <div class="form-group col-sm-4"><label>Safari Area</label><select name="meta[area]" class="form-control"><option>Bijrani</option><option>Dhikala</option><option>Jhirna</option></select></div>
                                    <div class="form-group col-sm-4"><label>No of Person</label><input type="number" name="meta[pax]" class="form-control" value="<?= $lead['adults'] ?>"></div>
                                </div>
                                <div class="row sanc-row" id="gir_fields" style="display:none;">
                                    <div class="form-group col-sm-4"><label>Mode of Vehicle</label><select name="meta[mode]" class="form-control"><option>Jeep</option><option>Car</option></select></div>
                                    <div class="form-group col-sm-4"><label>Safari Zone</label><select name="meta[zone]" class="form-control"><option>Gir Jungle Trail</option><option>Devalia</option></select></div>
                                    <div class="form-group col-sm-4"><label>Vehicle Type</label><select name="meta[vehicle]" class="form-control"><option>4 Seater</option><option>6 Seater</option></select></div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- SAFARI OPTIONS TABLE -->
                    <div class="card shadow-sm mb-4">
                        <div class="card-header bg-brown text-white" style="background:#8d6e63;"><h3 class="card-title">Safari Options</h3></div>
                        <div class="card-body p-0">
                            <table class="table table-striped m-0" id="optionsTable">
                                <thead><tr><th>Content</th><th>Amount</th><th>Discount</th><th class="text-right">Action</th></tr></thead>
                                <tbody>
                                    <tr id="row0">
                                        <td style="width:350px"><input type="text" name="option[0][content]" placeholder="Content" class="form-control" required></td>
                                        <td><input type="number" name="option[0][amount]" class="form-control amt" value="0" oninput="calc()"></td>
                                        <td><input type="number" name="option[0][discount]" class="form-control disc" value="0" oninput="calc()"></td>
                                        <td class="text-right"><button type="button" class="btn btn-danger btn-sm" onclick="$(this).closest('tr').remove(); calc();"><i class="fas fa-minus-circle"></i></button></td>
                                    </tr>
                                </tbody>
                                <tfoot><tr><td colspan="4"><button type="button" class="btn btn-secondary btn-sm" onclick="addOption()"><i class="fas fa-plus-circle"></i> Add Option</button></td></tr></tfoot>
                            </table>
                        </div>
                    </div>

                    <!-- GST & PG CHARGES -->
                    <div class="card shadow-sm mb-4">
                        <div class="card-header bg-brown text-white" style="background:#8d6e63;"><h3 class="card-title">GST & PG Charges</h3></div>
                        <div class="card-body row">
                            <div class="form-group col-sm-6">
                                <label>GST Filed</label>
                                <select id="gst_filed" name="gst_filed" class="form-control" onchange="calc()">
                                    <option value="0">GST not required / Included</option>
                                    <option value="5">GST 5%</option>
                                    <option value="12">GST 12%</option>
                                    <option value="18">GST 18%</option>
                                </select>
                            </div>
                            <div class="form-group col-sm-6">
                                <label>PG charges filed</label>
                                <select id="pg_charges" name="pg_charges" class="form-control" onchange="calc()">
                                    <option value="0">PG charges not required</option>
                                    <option value="2">PG charges 2%</option>
                                    <option value="3">PG charges 3%</option>
                                    <option value="5">PG charges 5%</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <!-- PAYMENT TYPE & MODE (Missing in previous version) -->
                    <div class="row">
                        <div class="form-group col-sm-12">
                            <label>Website Selection</label>
                            <select name="website" class="form-control"><option>junglesafaribharat.com</option><option>ranthamborebooking.in</option></select>
                        </div>
                        <div class="form-group col-sm-4">
                            <label>Payment Type</label>
                            <select class="form-control select2" name="payment_type[]" multiple="multiple">
                                <option value="50">50%</option><option value="75">75%</option><option value="100">100%</option>
                            </select>
                        </div>
                        <div class="form-group col-sm-8">
                            <label>Payment Mode</label>
                            <select class="form-control select2" name="payment_mode[]" multiple="multiple">
                                <option>JSI Razorpay</option><option>JSI HDFC UPI</option><option>HDFC Bank</option><option>CashFree</option>
                            </select>
                        </div>
                    </div>

                    <!-- NOTE (Missing in previous version) -->
                    <div class="form-group col-sm-12 mb-4">
                        <label>Internal Note / Special Remarks</label>
                        <textarea name="note" class="summernote"></textarea>
                    </div>

                    <!-- INCLUSIONS / EXCLUSIONS / TERMS -->
                    <div class="row">
                        <?php foreach(['inclusion'=>'Inclusions', 'exclusion'=>'Exclusions', 'term'=>'Terms and conditions'] as $key => $label): ?>
                        <div class="col-sm-12 mb-3">
                            <div class="card card-outline card-brown border-top" style="border-top: 2px solid #8d6e63;">
                                <div class="card-header"><h3 class="card-title font-weight-bold"><?= $label ?></h3></div>
                                <div class="card-body p-0">
                                    <table class="table table-striped m-0" id="<?= $key ?>Table">
                                        <thead><tr><th>Content</th><th class="text-right" style="width:100px;">Action</th></tr></thead>
                                        <tbody></tbody>
                                        <tfoot><tr><td colspan="2"><button type="button" class="btn btn-secondary btn-sm" onclick="addListRow('<?= $key ?>')"><i class="fas fa-plus-circle"></i> Add <?= $label ?></button></td></tr></tfoot>
                                    </table>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>

                    <!-- TOTAL DISPLAY & SUBMIT -->
                    <div class="p-4 border rounded shadow-sm text-right bg-white mt-4 mb-4">
                        <div class="h6 text-muted">Subtotal: <span id="subtotal_disp">₹0</span></div>
                        <div class="h6 text-muted">Tax & PG: <span id="tax_disp">₹0</span></div>
                        <hr>
                        <div class="h3 font-weight-bold text-success">Grand Total: <span id="grand_total_disp">₹0</span></div>
                    </div>
                    <button class="btn btn-success btn-lg btn-block shadow-lg" type="submit">Submit Safari Estimate</button>
                </div>
            </form>
        </div>
    </section>
</div>

<!-- SCRIPTS -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/summernote@0.8.18/dist/summernote-bs4.min.js"></script>

<script>
$(document).ready(function() {
    $('.select2').select2({ placeholder: "Select options", theme: 'bootstrap4' });
    $('.summernote').summernote({ height: 150 });
});

function loadSanctuaryForm(val) {
    $('.sanc-row').hide();
    if(val) $('#' + val + '_fields').show();
}

let optIdx = 1;
function addOption() {
    let row = `<tr>
        <td><input type="text" name="option[${optIdx}][content]" class="form-control" required></td>
        <td><input type="number" name="option[${optIdx}][amount]" class="form-control amt" value="0" oninput="calc()"></td>
        <td><input type="number" name="option[${optIdx}][discount]" class="form-control disc" value="0" oninput="calc()"></td>
        <td class="text-right"><button type="button" class="btn btn-danger btn-sm" onclick="$(this).closest('tr').remove(); calc();"><i class="fas fa-minus-circle"></i></button></td>
    </tr>`;
    $('#optionsTable tbody').append(row);
    optIdx++;
}

function addListRow(type) {
    let row = `<tr>
        <td><input type="text" name="${type}[]" class="form-control" placeholder="Enter content" required></td>
        <td class="text-right"><button type="button" class="btn btn-danger btn-sm" onclick="$(this).closest('tr').remove();"><i class="fas fa-minus-circle"></i></button></td>
    </tr>`;
    $('#' + type + 'Table tbody').append(row);
}

function calc() {
    let subtotal = 0;
    $('.amt').each(function(i, obj) {
        let val = parseFloat($(obj).val()) || 0;
        let dsc = parseFloat($('.disc').eq(i).val()) || 0;
        subtotal += (val - dsc);
    });

    let gstRate = parseFloat($('#gst_filed').val()) || 0;
    let pgRate = parseFloat($('#pg_charges').val()) || 0;

    let gstAmt = (subtotal * gstRate / 100);
    let afterGst = subtotal + gstAmt;
    let pgAmt = (afterGst * pgRate / 100);
    let grand = afterGst + pgAmt;

    $('#subtotal_disp').text('₹' + subtotal.toLocaleString('en-IN'));
    $('#tax_disp').text('₹' + (gstAmt + pgAmt).toLocaleString('en-IN'));
    $('#grand_total_disp').text('₹' + grand.toLocaleString('en-IN'));
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>