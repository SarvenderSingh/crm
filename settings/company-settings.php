<?php
/**
 * settings/company-settings.php - Manage Company Details
 * This page allows admins to update company details shown in estimates
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth_guard.php';
requireLogin();

// Check admin access
$pdo = db();
$userId = currentUserId();
$userStmt = $pdo->prepare("SELECT role_id FROM users WHERE id = ?");
$userStmt->execute([$userId]);
$user = $userStmt->fetch();
if ($user['role_id'] != 1) {
    die("<div class='alert alert-danger m-3'><i class='fas fa-lock'></i> Admin access required!</div>");
}

// Handle form submission
$message = '';
$messageType = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $settings = [
            'company_name' => $_POST['company_name'] ?? '',
            'company_logo_url' => $_POST['company_logo_url'] ?? '',
            'company_phone_1' => $_POST['company_phone_1'] ?? '',
            'company_phone_2' => $_POST['company_phone_2'] ?? '',
            'company_email' => $_POST['company_email'] ?? '',
            'company_hours' => $_POST['company_hours'] ?? '',
            'company_gst' => $_POST['company_gst'] ?? '',
            'company_website' => $_POST['company_website'] ?? ''
        ];

        foreach ($settings as $key => $value) {
            $stmt = $pdo->prepare("
                INSERT INTO company_settings (`key`, value) 
                VALUES (?, ?) 
                ON DUPLICATE KEY UPDATE value = VALUES(value)
            ");
            $stmt->execute([$key, $value]);
        }

        $message = 'Company settings updated successfully!';
        $messageType = 'success';
    } catch (Exception $e) {
        $message = 'Error updating settings: ' . $e->getMessage();
        $messageType = 'danger';
    }
}

// Fetch current settings
$currentSettings = getAllCompanySettings();

$pageTitle = 'Company Settings';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<style>
    .settings-container { max-width: 900px; margin: 30px auto; }
    .settings-card { background: white; border-radius: 8px; padding: 30px; box-shadow: 0 2px 10px rgba(0,0,0,.1); }
    .settings-section { margin-bottom: 30px; padding-bottom: 20px; border-bottom: 2px solid #f0f0f0; }
    .settings-section:last-child { border-bottom: none; }
    .section-title { font-size: 18px; font-weight: 700; color: #333; margin-bottom: 20px; }
    .form-group label { font-weight: 600; color: #555; font-size: 13px; }
    .form-control { border-radius: 5px; padding: 10px; }
    .logo-preview { max-width: 200px; max-height: 100px; margin-top: 10px; border-radius: 5px; border: 1px solid #dee2e6; }
    .alert { border-radius: 5px; }
    .btn-save { background: #28a745; color: white; padding: 12px 30px; border: none; border-radius: 5px; font-weight: 600; cursor: pointer; }
    .btn-save:hover { background: #218838; }
</style>

<div class="content-wrapper" style="background: #f8f9fa; padding: 20px;">
    <div class="settings-container">
        <div class="settings-card">
            <h2><i class="fas fa-cog"></i> Company Settings</h2>
            <p style="color: #666; margin-bottom: 20px;">Update your company details that will appear on all estimates and invoices</p>

            <?php if ($message): ?>
                <div class="alert alert-<?= $messageType ?>" role="alert">
                    <i class="fas fa-<?= $messageType === 'success' ? 'check-circle' : 'exclamation-circle' ?>"></i>
                    <?= htmlspecialchars($message) ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="">
                <!-- BASIC COMPANY INFO -->
                <div class="settings-section">
                    <div class="section-title">Basic Information</div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label>Company Name *</label>
                            <input type="text" name="company_name" class="form-control" value="<?= htmlspecialchars($currentSettings['company_name'] ?? '') ?>" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label>Company Website</label>
                            <input type="url" name="company_website" class="form-control" value="<?= htmlspecialchars($currentSettings['company_website'] ?? '') ?>" placeholder="https://example.com">
                        </div>
                    </div>
                </div>

                <!-- CONTACT INFORMATION -->
                <div class="settings-section">
                    <div class="section-title">Contact Information</div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label>Primary Phone Number *</label>
                            <input type="text" name="company_phone_1" class="form-control" value="<?= htmlspecialchars($currentSettings['company_phone_1'] ?? '') ?>" placeholder="+91-XXXXXXXXXX" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label>Secondary Phone Number</label>
                            <input type="text" name="company_phone_2" class="form-control" value="<?= htmlspecialchars($currentSettings['company_phone_2'] ?? '') ?>" placeholder="+91-XXXXXXXXXX">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label>Email Address *</label>
                            <input type="email" name="company_email" class="form-control" value="<?= htmlspecialchars($currentSettings['company_email'] ?? '') ?>" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label>Business Hours *</label>
                            <input type="text" name="company_hours" class="form-control" value="<?= htmlspecialchars($currentSettings['company_hours'] ?? '') ?>" placeholder="Mon - Fri 9:00 AM - 6:00 PM" required>
                        </div>
                    </div>
                </div>

                <!-- LEGAL & GST -->
                <div class="settings-section">
                    <div class="section-title">Legal Information</div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label>GST Registration Number *</label>
                            <input type="text" name="company_gst" class="form-control" value="<?= htmlspecialchars($currentSettings['company_gst'] ?? '') ?>" placeholder="18AACCC0000X1Z0" required>
                        </div>
                    </div>
                </div>

                <!-- BRANDING -->
                <div class="settings-section">
                    <div class="section-title">Branding</div>
                    <div class="row">
                        <div class="col-md-12 mb-3">
                            <label>Company Logo URL *</label>
                            <input type="url" name="company_logo_url" class="form-control" value="<?= htmlspecialchars($currentSettings['company_logo_url'] ?? '') ?>" placeholder="https://example.com/logo.png" required>
                            <small class="text-muted">Full URL to your company logo (PNG/JPG recommended, max 500x200px)</small>
                            <?php if (!empty($currentSettings['company_logo_url'])): ?>
                                <div>
                                    <img src="<?= htmlspecialchars($currentSettings['company_logo_url']) ?>" alt="Company Logo" class="logo-preview">
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- ACTION BUTTONS -->
                <div style="padding-top: 20px; border-top: 2px solid #f0f0f0;">
                    <button type="submit" class="btn-save"><i class="fas fa-save"></i> Save Settings</button>
                    <a href="../dashboard.php" class="btn btn-secondary" style="margin-left: 10px; padding: 12px 30px;"><i class="fas fa-arrow-left"></i> Back to Dashboard</a>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
