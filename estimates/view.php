<?php
/**
 * estimates/view.php — Professional Estimate Display
 * WITH COMPANY DETAILS, PAYMENT INFO & MODERN STYLING
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth_guard.php';
requireLogin();

$pdo = db();
$estimateId = (int)($_GET['id'] ?? 0);

if ($estimateId <= 0) {
    die("<div class='alert alert-danger m-3'><i class='fas fa-exclamation-circle'></i> Invalid Estimate ID!</div>");
}

// Fetch estimate
$stmt = $pdo->prepare("
    SELECT e.*, u.name as created_by_name, l.name as lead_name
    FROM estimates e
    LEFT JOIN users u ON e.created_by = u.id
    LEFT JOIN leads l ON e.lead_id = l.id
    WHERE e.id = ?
");
$stmt->execute([$estimateId]);
$estimate = $stmt->fetch();

if (!$estimate) {
    die("<div class='alert alert-danger m-3'><i class='fas fa-exclamation-circle'></i> Estimate not found!</div>");
}

// Fetch company settings
$companyName = getCompanySetting('company_name', 'Jungle Safari Bharat');
$companyLogo = getCompanySetting('company_logo_url', 'https://junglesafaribharat.com/images/junglesafrilogo.jpeg');
$companyPhone1 = getCompanySetting('company_phone_1', '+91-9151815121');
$companyPhone2 = getCompanySetting('company_phone_2', '+91-9151815191');
$companyEmail = getCompanySetting('company_email', 'junglesafaribharat@gmail.com');
$companyHours = getCompanySetting('company_hours', 'Sunday Closed, Mon - Sat 9:00 AM - 6:00 PM');
$companyGST = getCompanySetting('company_gst', '18AACCC0000X1Z0');

// Parse JSON fields
$items = json_decode($estimate['items'], true) ?? [];
$serviceData = json_decode($estimate['service_data'], true) ?? [];
$inclusions = json_decode($estimate['inclusions'], true) ?? [];
$exclusions = json_decode($estimate['exclusions'], true) ?? [];
$terms = json_decode($estimate['terms'], true) ?? [];

// ─── EXTRACT STORED TAX BREAKDOWN (NO CALCULATIONS HERE) ───
if (isset($serviceData['tax_breakdown'])) {
    // New estimates with exact breakdown saved
    $subtotal   = (float)($serviceData['tax_breakdown']['subtotal'] ?? 0);
    $pgPercent  = (float)($serviceData['tax_breakdown']['pg_charges_percentage'] ?? 0);
    $pgAmount   = (float)($serviceData['tax_breakdown']['pg_charges_amount'] ?? 0);
    $grandTotal = (float)($serviceData['tax_breakdown']['grand_total'] ?? $estimate['amount']);
} else {
    // Fallback for older estimates created before the fix
    $grandTotal = (float)$estimate['amount'];
    $pgPercent  = 0;
    $pgAmount   = 0;
    $subtotal   = $grandTotal - (float)($estimate['gst_amount'] ?? 0);
}

$gstPercent = (float)($estimate['gst'] ?? 0);
$gstAmount  = (float)($estimate['gst_amount'] ?? 0);

$pageTitle = 'Estimate - ' . $estimate['estimate_no'];
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<style>
    .estimate-container { background: white; max-width: 1000px; margin: 20px auto; padding: 0; border-radius: 8px; box-shadow: 0 0 30px rgba(0,0,0,0.15); }
    
    .estimate-letterhead { padding: 25px; border-bottom: 3px solid #ffc107; background: linear-gradient(135deg, #f8f9fa 0%, #ffffff 100%); }
    .estimate-letterhead-top { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 15px; }
    .estimate-logo { max-width: 180px; max-height: 80px; }
    .company-info { text-align: right; font-size: 12px; line-height: 1.8; color: #555; }
    .company-info h5 { margin: 0 0 8px 0; font-weight: 700; color: #222; font-size: 16px; }
    .company-info p { margin: 3px 0; }
    .company-info .phone { color: #0093dd; font-weight: 600; }
    .company-info .email { color: #0093dd; text-decoration: none; }
    .company-info .gst { color: #666; font-size: 11px; }
    
    .estimate-header { background: linear-gradient(135deg, #ffc107 0%, #ff9800 100%); color: white; padding: 20px 25px; }
    .estimate-header h2 { margin: 0 0 8px 0; font-weight: 700; font-size: 24px; }
    .estimate-header p { margin: 3px 0; font-size: 12px; opacity: 0.9; }
    
    .estimate-body { padding: 30px; }
    
    .section-block { margin-bottom: 25px; }
    .section-title { background: #f8f9fa; padding: 12px 15px; border-left: 4px solid #ffc107; font-weight: 700; color: #333; margin-bottom: 15px; font-size: 13px; text-transform: uppercase; }
    
    .detail-row { display: grid; grid-template-columns: 200px 1fr; gap: 15px; margin-bottom: 10px; }
    .detail-label { font-weight: 600; color: #555; font-size: 12px; }
    .detail-value { color: #333; font-size: 12px; }
    
    .customer-info { background: #f8f9fa; padding: 15px; border-radius: 5px; border-left: 4px solid #0093dd; }
    .customer-info-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 15px; }
    .customer-info-item h6 { margin: 0 0 5px 0; font-weight: 700; color: #0093dd; font-size: 12px; }
    .customer-info-item p { margin: 0; color: #555; font-size: 11px; }
    
    .trip-details { background: #f8f9fa; padding: 15px; border-radius: 5px; border-left: 4px solid #17a2b8; }
    .trip-details-grid { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 15px; }
    .trip-details-item h6 { margin: 0 0 5px 0; font-weight: 700; color: #17a2b8; font-size: 12px; }
    .trip-details-item p { margin: 0; color: #555; font-size: 11px; }
    
    .payment-info { background: #e3f2fd; padding: 15px; border-radius: 5px; border-left: 4px solid #2196F3; }
    .payment-info-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 15px; }
    .payment-info-item h6 { margin: 0 0 5px 0; font-weight: 700; color: #2196F3; font-size: 12px; }
    .payment-info-item p { margin: 0; color: #333; font-size: 11px; }
    
    .pricing-table { width: 100%; border-collapse: collapse; font-size: 12px; }
    .pricing-table th { background: #343a40; color: white; padding: 12px; text-align: left; font-weight: 600; }
    .pricing-table td { padding: 10px 12px; border-bottom: 1px solid #dee2e6; }
    .pricing-table tr:hover { background: #f9f9f9; }
    
    .items-list { background: #f8f9fa; padding: 15px; border-radius: 5px; margin-bottom: 15px; }
    .items-list-item { padding: 8px 0; border-bottom: 1px solid #dee2e6; font-size: 12px; }
    .items-list-item:last-child { border-bottom: none; }
    .items-list-label { color: #555; }
    
    .amount-summary { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 20px; border-radius: 5px; text-align: right; }
    .amount-row { display: flex; justify-content: space-between; margin-bottom: 8px; font-size: 12px; }
    .amount-row.total { border-top: 2px solid rgba(255,255,255,0.3); padding-top: 10px; font-weight: 700; font-size: 14px; }
    
    .action-bar { padding: 20px; text-align: center; background: #f8f9fa; border-top: 1px solid #dee2e6; border-radius: 0 0 8px 8px; }
    .action-bar button, .action-bar a { margin: 0 5px; padding: 10px 20px; border-radius: 5px; border: none; cursor: pointer; font-weight: 600; text-decoration: none; display: inline-block; font-size: 12px; }
    .btn-primary { background: #0093dd; color: white; }
    .btn-primary:hover { background: #0074b8; }
    .btn-secondary { background: #6c757d; color: white; }
    .btn-secondary:hover { background: #5a6268; }
    
    .badge { display: inline-block; padding: 5px 10px; border-radius: 20px; font-size: 11px; font-weight: 600; }
    .badge-draft { background: #ffc107; color: #000; }
    .badge-approved { background: #28a745; color: white; }
    .badge-sent { background: #0093dd; color: white; }
    
    @media print {
        .action-bar, body { margin: 0; padding: 0; background: white; }
        .sidebar, .header { display: none; }
        .content-wrapper { padding: 0; background: white; }
        .estimate-container { max-width: 100%; margin: 0; box-shadow: none; border-radius: 0; }
    }
</style>

<div class="content-wrapper" style="background: #f8f9fa; padding: 20px;">
    <div class="estimate-container">
        <!-- COMPANY LETTERHEAD -->
        <div class="estimate-letterhead">
            <div class="estimate-letterhead-top">
                <div>
                    <img src="<?= htmlspecialchars($companyLogo) ?>" alt="<?= htmlspecialchars($companyName) ?>" class="estimate-logo">
                </div>
                <div class="company-info">
                    <h5><?= htmlspecialchars($companyName) ?></h5>
                    <p class="phone">📞 <?= htmlspecialchars($companyPhone1) ?></p>
                    <p class="phone">📞 <?= htmlspecialchars($companyPhone2) ?></p>
                    <p><a href="mailto:<?= htmlspecialchars($companyEmail) ?>" class="email">📧 <?= htmlspecialchars($companyEmail) ?></a></p>
                    <p>🕐 <?= htmlspecialchars($companyHours) ?></p>
                    <p class="gst">GST: <?= htmlspecialchars($companyGST) ?></p>
                </div>
            </div>
        </div>

        <!-- ESTIMATE HEADER -->
        <div class="estimate-header">
            <h2><i class="fas fa-file-invoice-dollar"></i> <?= htmlspecialchars($estimate['estimate_no']) ?></h2>
            <p>
                <i class="fas fa-calendar"></i> <?= date('d M Y', strtotime($estimate['created_at'])) ?> | 
                <span class="badge badge-<?= strtolower($estimate['status']) ?>"><?= htmlspecialchars($estimate['status']) ?></span>
            </p>
        </div>

        <div class="estimate-body">
            <!-- 1. CUSTOMER INFORMATION -->
            <div class="section-block">
                <div class="section-title"><i class="fas fa-user-circle"></i> Customer Information</div>
                <div class="customer-info">
                    <div class="customer-info-grid">
                        <div class="customer-info-item">
                            <h6>Name</h6>
                            <p><?= htmlspecialchars($estimate['customer_name']) ?></p>
                        </div>
                        <div class="customer-info-item">
                            <h6>Mobile</h6>
                            <p><?= htmlspecialchars($estimate['mobile']) ?></p>
                        </div>
                        <div class="customer-info-item">
                            <h6>Email</h6>
                            <p><?= htmlspecialchars($estimate['email']) ?></p>
                        </div>
                        <div class="customer-info-item">
                            <h6>Website</h6>
                            <p><?= htmlspecialchars($estimate['website'] ?? 'N/A') ?></p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 2. PAYMENT INFORMATION -->
            <div class="section-block">
                <div class="section-title"><i class="fas fa-credit-card"></i> Payment Information</div>
                <div class="payment-info">
                    <div class="payment-info-grid">
                        <div class="payment-info-item">
                            <h6>Payment Type</h6>
                            <p><?= htmlspecialchars($estimate['payment_type'] ?? 'Not Set') ?></p>
                        </div>
                        <div class="payment-info-item">
                            <h6>Payment Mode</h6>
                            <p><?= htmlspecialchars($estimate['payment_mode'] ?? 'Not Set') ?></p>
                        </div>
                        <div class="payment-info-item">
                            <h6>Valid Till</h6>
                            <p><?= !empty($estimate['valid_till']) ? date('d M Y', strtotime($estimate['valid_till'])) : 'Not Specified' ?></p>
                        </div>
                        <div class="payment-info-item">
                            <h6>Payment Status</h6>
                            <p><span class="badge badge-<?= strtolower($estimate['payment_status'] ?? 'unpaid') ?>"><?= htmlspecialchars($estimate['payment_status'] ?? 'Unpaid') ?></span></p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 2. TRIP DETAILS (FOR CAB) -->
            <?php if ($estimate['estimate_type'] === 'Cab'): ?>
            <div class="section-block">
                <div class="section-title"><i class="fas fa-road"></i> Trip Details</div>
                <div class="trip-details">
                    <div class="trip-details-grid">
                        <div class="trip-details-item">
                            <h6>Vehicle Type</h6>
                            <p><?= htmlspecialchars($serviceData['vehicle_type'] ?? 'N/A') ?></p>
                        </div>
                        <div class="trip-details-item">
                            <h6>Pickup Point</h6>
                            <p><?= htmlspecialchars($serviceData['pick_up'] ?? 'N/A') ?></p>
                        </div>
                        <div class="trip-details-item">
                            <h6>Drop Point</h6>
                            <p><?= htmlspecialchars($serviceData['drop'] ?? 'N/A') ?></p>
                        </div>
                        <div class="trip-details-item">
                            <h6>No. of Riders</h6>
                            <p><?= htmlspecialchars($serviceData['total_riders'] ?? 'N/A') ?></p>
                        </div>
                        <div class="trip-details-item">
                            <h6>Journey Start Date</h6>
                            <p><?= htmlspecialchars($serviceData['start_date'] ?? 'N/A') ?></p>
                        </div>
                        <div class="trip-details-item">
                            <h6>Journey End Date</h6>
                            <p><?= htmlspecialchars($serviceData['end_date'] ?? 'N/A') ?></p>
                        </div>
                        <div class="trip-details-item">
                            <h6>No. of Cabs</h6>
                            <p><?= htmlspecialchars($serviceData['no_of_cab'] ?? '1') ?></p>
                        </div>
                        <div class="trip-details-item">
                            <h6>Pickup Time</h6>
                            <p><?= htmlspecialchars($serviceData['pickup_time'] ?? 'N/A') ?></p>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <!-- 3. PRICING OPTIONS -->
            <div class="section-block">
                <div class="section-title"><i class="fas fa-list"></i> Pricing Options</div>
                <table class="pricing-table">
                    <thead>
                        <tr>
                            <th style="width: 50%;">Description</th>
                            <th style="width: 15%;" class="text-right">Amount (₹)</th>
                            <th style="width: 15%;" class="text-right">Discount %</th>
                            <th style="width: 20%;" class="text-right">Net Amount (₹)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($items)): ?>
                            <?php foreach ($items as $idx => $item): ?>
                                <?php if (is_array($item) && !empty($item['description'])): ?>
                                    <?php
                                        $amount = (float)($item['amount'] ?? 0);
                                        $discount = (float)($item['discount'] ?? 0);
                                        $discountAmount = ($amount * $discount) / 100;
                                        $net = $amount - $discountAmount;
                                    ?>
                                    <tr>
                                        <td><?= htmlspecialchars($item['description'] ?? '') ?></td>
                                        <td class="text-right">₹ <?= number_format($amount, 2) ?></td>
                                        <td class="text-right"><?= $discount ?>%</td>
                                        <td class="text-right"><strong>₹ <?= number_format($net, 2) ?></strong></td>
                                    </tr>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- 4. INCLUSIONS & EXCLUSIONS -->
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                <div class="section-block">
                    <div class="section-title"><i class="fas fa-check-circle"></i> Inclusions</div>
                    <div class="items-list">
                        <?php if (!empty($inclusions)): ?>
                            <?php foreach ($inclusions as $incl): ?>
                                <?php if (!empty($incl)): ?>
                                    <div class="items-list-item">
                                        <span style="color: #28a745;"><i class="fas fa-check"></i></span>
                                        <span class="items-list-label"><?= htmlspecialchars($incl) ?></span>
                                    </div>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <p style="color: #999; margin: 0;">No inclusions specified</p>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="section-block">
                    <div class="section-title"><i class="fas fa-times-circle"></i> Exclusions</div>
                    <div class="items-list">
                        <?php if (!empty($exclusions)): ?>
                            <?php foreach ($exclusions as $excl): ?>
                                <?php if (!empty($excl)): ?>
                                    <div class="items-list-item">
                                        <span style="color: #dc3545;"><i class="fas fa-times"></i></span>
                                        <span class="items-list-label"><?= htmlspecialchars($excl) ?></span>
                                    </div>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <p style="color: #999; margin: 0;">No exclusions specified</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- 5. TERMS & CONDITIONS -->
            <?php if (!empty($terms)): ?>
            <div class="section-block">
                <div class="section-title"><i class="fas fa-file-contract"></i> Terms & Conditions</div>
                <div class="items-list">
                    <?php foreach ($terms as $term): ?>
                        <?php if (!empty($term)): ?>
                            <div class="items-list-item">
                                <span style="color: #343a40;"><i class="fas fa-circle" style="font-size: 6px;"></i></span>
                                <span><?= htmlspecialchars($term) ?></span>
                            </div>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>

            <!-- 6. AMOUNT SUMMARY -->
            <div class="section-block">
                <div class="amount-summary">
                    <div class="amount-row">
                        <span>Subtotal:</span>
                        <span>₹ <?= number_format($subtotal, 2) ?></span>
                    </div>
                    
                    <div class="amount-row">
                        <span>GST (<?= number_format($gstPercent, 2) ?>%):</span>
                        <span>₹ <?= number_format($gstAmount, 2) ?></span>
                    </div>
                    
                    <?php if ($pgAmount > 0): ?>
                    <div class="amount-row">
                        <span>PG Charges (<?= number_format($pgPercent, 2) ?>%):</span>
                        <span>₹ <?= number_format($pgAmount, 2) ?></span>
                    </div>
                    <?php endif; ?>
                    
                    <div class="amount-row total">
                        <span>GRAND TOTAL:</span>
                        <span>₹ <?= number_format($grandTotal, 2) ?></span>
                    </div>
                </div>
            </div>

            <!-- 7. NOTES/DETAILS -->
            <?php if (!empty($estimate['details'])): ?>
            <div class="section-block">
                <div class="section-title"><i class="fas fa-sticky-note"></i> Notes & Details</div>
                <div style="background: #f8f9fa; padding: 15px; border-radius: 5px; border-left: 4px solid #6c757d;">
                    <?= nl2br(htmlspecialchars($estimate['details'])) ?>
                </div>
            </div>
            <?php endif; ?>
        </div>

        <!-- ACTION BUTTONS -->
        <div class="action-bar">
            <button onclick="window.print()" class="btn-secondary"><i class="fas fa-print"></i> Print Estimate</button>
            <a href="../leads/view_lead.php?id=<?= htmlspecialchars($estimate['lead_id']) ?>" class="btn-secondary"><i class="fas fa-arrow-left"></i> Back to Lead</a>
            <a href="index.php" class="btn-secondary"><i class="fas fa-list"></i> All Estimates</a>
            <button onclick="editEstimate(<?= $estimateId ?>)" class="btn-primary"><i class="fas fa-edit"></i> Edit Estimate</button>
        </div>
    </div>
</div>

<script>
function editEstimate(id) {
    alert('Edit functionality to be implemented');
    // window.location.href = '../leads/estimate_cab.php?id=' + id;
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>