<?php
/**
 * auth/login.php — Secure Login Page
 */
session_start();

require_once __DIR__ . '/../config/database.php';

// ── Already logged in? Redirect ───────────────────────────────────────
if (!empty($_SESSION['user_id'])) {
    header('Location: ../dashboard.php');
    exit;
}

$error = '';

// ── Handle POST login ─────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // CSRF check
    if (empty($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $error = 'Invalid form submission. Please try again.';
    } else {
        $email    = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        if (empty($email) || empty($password)) {
            $error = 'Please enter both email and password.';
        } else {
            // 🌟 NAYA LOGIC: Pehle sirf email se user dhoondo
            $stmt = db()->prepare("SELECT * FROM users WHERE email = ? LIMIT 1");
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if ($user) {
                // Ab check karo ki account active hai ya nahi
                if ($user['status'] !== 'active') {
                    $error = 'Your account is disabled or inactive. Please contact Admin.';
                } else {
                    $loginSuccess = false;

                    // 1. Check Standard Secure Hash (For new employees)
                    if (password_verify($password, $user['password_hash'])) {
                        $loginSuccess = true;
                    } 
                    // 2. Check Legacy Hash/Plaintext (For old Admin accounts)
                    elseif ($user['password_hash'] === $password || $user['password_hash'] === md5($password)) {
                        $loginSuccess = true;
                        
                        // Auto-upgrade the old admin password to the new secure format seamlessly
                        $newSecureHash = password_hash($password, PASSWORD_DEFAULT);
                        db()->prepare("UPDATE users SET password_hash = ? WHERE id = ?")->execute([$newSecureHash, $user['id']]);
                    }

                    if ($loginSuccess) {
                        // ✅ Login success
                        session_regenerate_id(true);
                        $_SESSION['user_id']   = $user['id'];
                        $_SESSION['user_name'] = $user['name'];
                        $_SESSION['user_role'] = $user['role_id'];   // 1=Admin, 2=Manager, 3=Employee
                        $_SESSION['user_email']= $user['email'];

                        // Update last_login
                        db()->prepare("UPDATE users SET last_login = NOW() WHERE id = ?")->execute([$user['id']]);

                        // Audit log
                        db()->prepare("INSERT INTO audit_log (user_id, action, ip_address) VALUES (?,?,?)")
                             ->execute([$user['id'], 'User Login', $_SERVER['REMOTE_ADDR']]);

                        header('Location: ../dashboard.php');
                        exit;
                    } else {
                        $error = 'Incorrect password. Please try again.';
                        sleep(1); // Small delay to prevent brute force
                    }
                }
            } else {
                $error = 'No account found with this email address.';
                sleep(1);
            }
        }
    }
}

// ── Generate CSRF token ───────────────────────────────────────────────
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Login — Safari CRM</title>
<link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.2/css/bootstrap.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@300;400;500;600;700&family=Playfair+Display:wght@700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../assets/css/style.css">
<style>
body {
  background: var(--primary-dark);
  min-height: 100vh;
  display: flex;
  align-items: center;
  justify-content: center;
  /* Subtle forest texture overlay */
  background-image: radial-gradient(ellipse at 20% 50%, rgba(45,122,82,0.3) 0%, transparent 60%),
                    radial-gradient(ellipse at 80% 20%, rgba(232,168,56,0.1) 0%, transparent 50%);
}
.login-card {
  background: #fff;
  border-radius: 24px;
  padding: 30px;
  width: 420px;
  max-width: 95vw;
  box-shadow: 0 32px 80px rgba(0,0,0,0.35);
  animation: slideUp .35s cubic-bezier(.4,0,.2,1);
}
@keyframes slideUp { from { opacity:0; transform:translateY(30px); } to { opacity:1; transform:none; } }
.login-brand { text-align: center; margin-bottom: 38px; }
.login-brand .brand-icon {
  width: 72px; height: 72px; background: var(--primary);
  border-radius: 20px; display: flex; align-items: center; justify-content: center;
  font-size: 32px; margin: 0 auto 16px;
  box-shadow: 0 8px 24px rgba(26,92,58,0.3);
}
.login-brand h1 { font-family: 'Playfair Display', serif; font-size: 26px; color: var(--primary-dark); margin: 0; }
.login-brand p  { font-size: 13px; color: var(--text-muted); margin-top: 6px; }
</style>
</head>
<body>
<div class="login-card">
  <div class="login-brand">
    <div class="brand-icon">🦁</div>
    <h1>Safari CRM</h1>
    <p>Jungle Safari Bharat — Staff Portal</p>
  </div>

  <?php if ($error): ?>
    <div class="alert alert-danger d-flex align-items-center gap-2 mb-3" style="border-radius:10px;font-size:13px;font-weight:500;">
      <i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?>
    </div>
  <?php endif; ?>

  <form method="POST" action="login.php" autocomplete="off">
    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">

    <div class="form-group mb-3">
      <label class="crm-label">Email Address</label>
      <input type="email" name="email" class="crm-input"
             placeholder="admin@junglesafaribharat.com"
             value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
             required autofocus>
    </div>
    <div class="form-group mb-4">
      <label class="crm-label">Password</label>
      <div style="position:relative;">
        <input type="password" name="password" id="passInput" class="crm-input"
               placeholder="Enter your password" required>
        <span onclick="togglePass()" style="position:absolute;right:14px;top:50%;transform:translateY(-50%);cursor:pointer;color:var(--text-muted);font-size:14px;">
          <i class="fas fa-eye" id="eyeIcon"></i>
        </span>
      </div>
    </div>

    <div class="d-flex align-items-center justify-content-between mb-4" style="font-size:13px;">
      <label style="display:flex;align-items:center;gap:7px;cursor:pointer;color:var(--text-muted);">
        <input type="checkbox" name="remember" style="accent-color:var(--primary);">
        Remember Me
      </label>
      <a href="forgot.php" style="color:var(--primary);text-decoration:none;font-weight:600;">Forgot Password?</a>
    </div>

    <button type="submit" class="btn-primary-crm w-100 justify-content-center py-3">
      <i class="fas fa-sign-in-alt"></i> Secure Login
    </button>
  </form>

  <div style="text-align:center;margin-top:24px;font-size:12px;color:var(--text-muted);">
    © <?= date('Y') ?> Jungle Safari Bharat. Secure CRM Portal.
  </div>
</div>

<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
<script>
function togglePass() {
  const inp = document.getElementById('passInput');
  const ico = document.getElementById('eyeIcon');
  if (inp.type === 'password') { inp.type = 'text'; ico.className = 'fas fa-eye-slash'; }
  else { inp.type = 'password'; ico.className = 'fas fa-eye'; }
}
</script>
</body>
</html>