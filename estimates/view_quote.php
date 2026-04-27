<?php
/**
 * estimates/view_quote.php — Public quotation view (FIXED PATH)
 * ✅ Correct path: /crm/estimates/view_quote.php
 */

require_once __DIR__ . '/../config/database.php';

$id = (int)($_GET['id'] ?? 0);
$token = $_GET['token'] ?? '';
$secretKey = "JUNGLE_SAFARI_QUOTE_2026";

if (!$id || !$token || md5($id . $secretKey) !== $token) {
    http_response_code(403);
    die("<div style='text-align:center; padding:50px; font-family:sans-serif;'><h2 style='color:red;'>❌ Invalid or Expired Link</h2><p>Please ask for a fresh quotation from your travel agent.</p></div>");
}

$pdo = db();
$stmt = $pdo->prepare("SELECT * FROM estimates WHERE id = ?");
$stmt->execute([$id]);
$e = $stmt->fetch();

if (!$e) {
    http_response_code(404);
    die("<div style='text-align:center; padding:50px; font-family:sans-serif;'><h2>❌ Quotation not found</h2></div>");
}

// Fetch bank settings
$dbSettings =['bank_name'=>'', 'acc_name'=>'', 'acc_no'=>'', 'ifsc'=>'', 'upi'=>''];
try {
    $setQ = $pdo->query("SELECT setting_key, setting_value FROM settings");
    while($row = $setQ->fetch()) { 
        $dbSettings[$row['setting_key']] = $row['setting_value']; 
    }
} catch (Throwable $ex) { }

// Calculate totals
$base = (float)$e['amount'];
$gstRate = (int)$e['gst'];
$gstAmt = ($base * $gstRate) / 100;
$grandTotal = $base + $gstAmt;

$detailsHtml = $e['details'] ? nl2br(htmlspecialchars($e['details'])) : '<em>As discussed on call</em>';
$validHtml = $e['valid_till'] ? date('d M Y', strtotime($e['valid_till'])) : 'N/A';
$dateHtml = date('d M Y', strtotime($e['created_at']));

$bBankName = htmlspecialchars($dbSettings['bank_name'] ?: 'Not Set');
$bAccName  = htmlspecialchars($dbSettings['acc_name'] ?: 'Not Set');
$bAccNo    = htmlspecialchars($dbSettings['acc_no'] ?: 'Not Set');
$bIfsc     = htmlspecialchars($dbSettings['ifsc'] ?: 'Not Set');
$bUpi      = htmlspecialchars($dbSettings['upi'] ?: '');

$qrCodeHtml = '';
if ($bUpi) {
    $upiUrl = "upi://pay?pa=" . $bUpi . "&pn=" . urlencode($bAccName);
    $qrCodeHtml = '
    <div style="text-align:center; border-left:2px dashed #e5e7eb; padding-left:20px;">
        <p style="font-size:12px; margin-bottom:8px; color:#555; font-weight:600;">Scan to Pay</p>
        <img src="https://api.qrserver.com/v1/create-qr-code/?size=120x120&data='.urlencode($upiUrl).'" 
             style="width:100px; height:100px; border-radius:6px; border:1px solid #ddd;">
    </div>';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quotation #<?=htmlspecialchars($e['estimate_no'])?> - Jungle Safari Bharat</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.0.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        html, body {
            width: 100%;
            height: 100%;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #f3f4f6 0%, #e5e7eb 100%);
            padding: 20px;
            color: #334155;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        .page-container {
            max-width: 900px;
            margin: 0 auto;
            background: #ffffff;
            padding: 40px;
            border-radius: 8px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            border-bottom: 3px solid #16a34a;
            padding-bottom: 25px;
            margin-bottom: 30px;
        }

        .company-info h1 {
            color: #16a34a;
            font-size: 28px;
            font-weight: 800;
            margin-bottom: 8px;
        }

        .company-info p {
            color: #64748b;
            font-size: 13px;
            margin: 4px 0;
            font-weight: 500;
        }

        .company-contact {
            color: #475569;
            font-size: 13px;
            margin-top: 8px;
        }

        .quote-header {
            text-align: right;
        }

        .quote-header h2 {
            color: #0f172a;
            font-size: 32px;
            font-weight: 900;
            margin-bottom: 10px;
        }

        .quote-header p {
            font-size: 14px;
            margin: 4px 0;
        }

        .quote-header .valid-till {
            color: #dc2626;
            font-weight: 600;
        }

        .customer-box {
            background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
            padding: 16px 20px;
            border-radius: 6px;
            border-left: 4px solid #3b82f6;
            margin-bottom: 30px;
        }

        .customer-box-label {
            font-size: 11px;
            color: #64748b;
            text-transform: uppercase;
            font-weight: 700;
            margin-bottom: 6px;
        }

        .customer-name {
            font-size: 18px;
            font-weight: 700;
            color: #0f172a;
        }

        .customer-details {
            font-size: 14px;
            color: #475569;
            margin-top: 4px;
        }

        .description-box {
            margin-bottom: 30px;
        }

        .description-header {
            background: linear-gradient(90deg, #1e293b 0%, #0f172a 100%);
            color: #ffffff;
            padding: 12px 16px;
            font-size: 14px;
            font-weight: 600;
            border-radius: 6px 6px 0 0;
        }

        .description-body {
            border: 1px solid #e2e8f0;
            border-top: none;
            padding: 20px;
            border-radius: 0 0 6px 6px;
            line-height: 1.7;
            color: #475569;
            font-size: 14px;
        }

        .description-body h4 {
            color: #0f172a;
            font-size: 16px;
            margin-bottom: 12px;
            font-weight: 600;
        }

        .pricing-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 30px;
        }

        .pricing-table tr {
            border-top: 1px solid #e2e8f0;
        }

        .pricing-table td {
            padding: 12px 16px;
            font-size: 14px;
        }

        .pricing-label {
            text-align: right;
            color: #64748b;
            font-weight: 500;
        }

        .pricing-value {
            text-align: right;
            width: 160px;
            font-weight: 600;
            font-size: 16px;
        }

        .total-row td {
            background: #f0fdf4;
            padding: 14px 16px;
            font-weight: 700;
            border-radius: 6px;
        }

        .total-row .pricing-label {
            color: #166534;
        }

        .total-row .pricing-value {
            color: #16a34a;
            font-size: 22px;
            font-weight: 900;
        }

        .bank-section {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 30px;
            background: #fafafa;
            border: 1px solid #e5e7eb;
            padding: 20px;
            border-radius: 6px;
        }

        .bank-details-left {
            flex: 1;
        }

        .bank-header {
            font-size: 12px;
            color: #64748b;
            text-transform: uppercase;
            font-weight: 700;
            margin-bottom: 12px;
        }

        .bank-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 13px;
        }

        .bank-table tr {
            border: none;
        }

        .bank-table td {
            padding: 6px 0;
            color: #334155;
        }

        .bank-table td:first-child {
            width: 120px;
            font-weight: 600;
            color: #0f172a;
        }

        .bank-table td:last-child {
            font-weight: 600;
            text-align: right;
        }

        .upi-row td:last-child {
            color: #0284c7;
            font-weight: 700;
        }

        .footer {
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid #e2e8f0;
            text-align: center;
            font-size: 12px;
            color: #64748b;
        }

        .footer p {
            margin: 6px 0;
        }

        .action-buttons {
            margin-top: 20px;
            text-align: center;
            display: flex;
            gap: 10px;
            justify-content: center;
        }

        .btn {
            padding: 12px 24px;
            border: none;
            border-radius: 6px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .btn-print {
            background: #16a34a;
            color: white;
        }

        .btn-print:hover {
            background: #15803d;
            box-shadow: 0 4px 12px rgba(22, 163, 74, 0.3);
        }

        .btn-back {
            background: #e5e7eb;
            color: #0f172a;
        }

        .btn-back:hover {
            background: #d1d5db;
        }

        @media print {
            body {
                background: white;
                padding: 0;
            }

            .page-container {
                box-shadow: none;
                border: none;
                padding: 20px 0;
                max-width: 100%;
            }

            .action-buttons {
                display: none;
            }

            @page {
                margin: 0.5cm;
                size: A4;
            }
        }

        @media (max-width: 768px) {
            .page-container {
                padding: 20px;
            }

            .header {
                flex-direction: column;
            }

            .quote-header {
                text-align: left;
                margin-top: 20px;
            }

            .bank-section {
                flex-direction: column;
                align-items: flex-start;
            }

            .pricing-table td {
                padding: 10px 12px;
            }
        }
    </style>
</head>
<body>

    <div class="page-container">
        
        <!-- HEADER -->
        <div class="header">
            <div class="company-info">
                <h1>JUNGLE SAFARI BHARAT</h1>
                <p>Your Trusted Wildlife Travel Partner</p>
                <div class="company-contact">
                    <div><i class="fas fa-phone"></i> +91 98765 43210</div>
                    <div><i class="fas fa-globe"></i> junglesafaribharat.com</div>
                    <div><i class="fas fa-envelope"></i> contact@junglesafaribharat.in</div>
                </div>
            </div>

            <div class="quote-header">
                <h2>QUOTATION</h2>
                <p><strong>Quotation No:</strong> #<?=htmlspecialchars($e['estimate_no'])?></p>
                <p><strong>Date:</strong> <?=$dateHtml?></p>
                <p class="valid-till"><strong>Valid Till:</strong> <?=$validHtml?></p>
            </div>
        </div>

        <!-- CUSTOMER INFO -->
        <div class="customer-box">
            <div class="customer-box-label">👤 Prepared For</div>
            <div class="customer-name"><?=htmlspecialchars($e['customer_name'])?></div>
            <div class="customer-details">
                <div><i class="fas fa-phone"></i> <?=htmlspecialchars($e['mobile'] ?: 'N/A')?></div>
                <?php if($e['email']): ?><div><i class="fas fa-envelope"></i> <?=htmlspecialchars($e['email'])?></div><?php endif; ?>
            </div>
        </div>

        <!-- DESCRIPTION -->
        <div class="description-box">
            <div class="description-header">
                <i class="fas fa-clipboard-list"></i> Package Details & Itinerary
            </div>
            <div class="description-body">
                <h4><?=htmlspecialchars($e['package'] ?: 'Custom Tour Package')?></h4>
                <?=$detailsHtml?>
            </div>
        </div>

        <!-- PRICING -->
        <table class="pricing-table">
            <tr>
                <td class="pricing-label">Subtotal (₹):</td>
                <td class="pricing-value">₹<?=number_format($base, 2)?></td>
            </tr>
            <tr>
                <td class="pricing-label">GST (<?=$gstRate?>%):</td>
                <td class="pricing-value">+ ₹<?=number_format($gstAmt, 2)?></td>
            </tr>
            <tr class="total-row">
                <td class="pricing-label">💰 GRAND TOTAL (₹):</td>
                <td class="pricing-value">₹<?=number_format($grandTotal, 2)?></td>
            </tr>
        </table>

        <!-- BANK DETAILS -->
        <div class="bank-section">
            <div class="bank-details-left">
                <div class="bank-header">💳 Bank Account Details</div>
                <table class="bank-table">
                    <tr><td>Bank Name:</td><td><?=$bBankName?></td></tr>
                    <tr><td>Account Name:</td><td><?=$bAccName?></td></tr>
                    <tr><td>Account No:</td><td><?=$bAccNo?></td></tr>
                    <tr><td>IFSC Code:</td><td><?=$bIfsc?></td></tr>
                    <?php if($bUpi): ?><tr class="upi-row"><td>UPI ID:</td><td><?=$bUpi?></td></tr><?php endif; ?>
                </table>
            </div>
            <?php if($qrCodeHtml): echo $qrCodeHtml; endif; ?>
        </div>

        <!-- FOOTER -->
        <div class="footer">
            <p>✅ Thank you for choosing Jungle Safari Bharat!</p>
            <p>For queries or clarifications, please contact us at contact@junglesafaribharat.in or +91 98765 43210</p>
        </div>

    </div>

    <!-- ACTION BUTTONS -->
    <div class="action-buttons">
        <button class="btn btn-print" onclick="window.print()">
            <i class="fas fa-download"></i> Download / Print PDF
        </button>
        <button class="btn btn-back" onclick="window.history.back()">
            <i class="fas fa-arrow-left"></i> Go Back
        </button>
    </div>

    <script>
        window.addEventListener('beforeprint', () => {
            document.body.style.backgroundColor = 'white';
        });
    </script>

</body>
</html>