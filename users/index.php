<?php
/**
 * users/index.php — Team Management (Advanced)
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth_guard.php';
requireLogin();
requireRole(2); // Manager+

$pageTitle  = 'Team & Users';
$activePage = 'users';
$pdo        = db();
$msg        = '';

// ── Handle Actions (Add, Edit, Delete, Toggle Status) ──────────────
if ($_SERVER['REQUEST_METHOD']==='POST' && !empty($_POST['action'])) {
    
    $action = $_POST['action'];

    // 1. ADD NEW USER
    if ($action === 'add_user') {
        $name  = trim($_POST['name']  ?? '');
        $email = trim($_POST['email'] ?? '');
        $pass  = trim($_POST['password'] ?? '');
        $role  = (int)($_POST['role_id'] ?? 3);
        $mob   = trim($_POST['mobile'] ?? '');

        if (!$name || !$email || !$pass) {
            $msg = 'error:Name, email and password are required';
        } else {
            $chk = $pdo->prepare("SELECT id FROM users WHERE email=?");
            $chk->execute([$email]);
            if ($chk->fetch()) {
                $msg = 'error:Email already exists!';
            } else {
                // Correct Password Hashing
                $hash = password_hash($pass, PASSWORD_DEFAULT);
                $pdo->prepare("INSERT INTO users (name, email, mobile, role_id, password_hash, status) VALUES (?,?,?,?,?,'active')")
                    ->execute([$name, $email, $mob, $role, $hash]);
                $msg = 'success:Team member added successfully!';
            }
        }
    }

    // 2. EDIT EXISTING USER
    if ($action === 'edit_user') {
        $uid   = (int)($_POST['user_id'] ?? 0);
        $name  = trim($_POST['name']  ?? '');
        $email = trim($_POST['email'] ?? '');
        $role  = (int)($_POST['role_id'] ?? 3);
        $mob   = trim($_POST['mobile'] ?? '');
        $pass  = trim($_POST['password'] ?? ''); // Optional

        if (!$uid || !$name || !$email) {
            $msg = 'error:Invalid details for update.';
        } else {
            // Check if email belongs to someone else
            $chk = $pdo->prepare("SELECT id FROM users WHERE email=? AND id!=?");
            $chk->execute([$email, $uid]);
            if ($chk->fetch()) {
                $msg = 'error:Email already in use by another member!';
            } else {
                if (!empty($pass)) {
                    // Update EVERYTHING including password
                    $hash = password_hash($pass, PASSWORD_DEFAULT);
                    $pdo->prepare("UPDATE users SET name=?, email=?, mobile=?, role_id=?, password_hash=? WHERE id=?")
                        ->execute([$name, $email, $mob, $role, $hash, $uid]);
                    $msg = 'success:User details and password updated!';
                } else {
                    // Update details without changing password
                    $pdo->prepare("UPDATE users SET name=?, email=?, mobile=?, role_id=? WHERE id=?")
                        ->execute([$name, $email, $mob, $role, $uid]);
                    $msg = 'success:User details updated successfully!';
                }
            }
        }
    }

    // 3. TOGGLE STATUS (BLOCK/UNBLOCK)
    if ($action === 'toggle_status') {
        $uid = (int)($_POST['uid'] ?? 0);
        if ($uid && $uid !== currentUserId()) {
            $pdo->prepare("UPDATE users SET status = IF(status='active','inactive','active') WHERE id=?")
                ->execute([$uid]);
            $msg = 'success:User status changed!';
        }
    }

    // 4. DELETE USER
    if ($action === 'delete_user') {
        $uid = (int)($_POST['uid'] ?? 0);
        if ($uid && $uid !== currentUserId()) {
            // Unassign leads from this user so leads are not lost
            $pdo->prepare("UPDATE leads SET assigned_to=NULL WHERE assigned_to=?")->execute([$uid]);
            
            // Delete user
            $pdo->prepare("DELETE FROM users WHERE id=?")->execute([$uid]);
            $msg = 'success:User deleted permanently.';
        } else {
            $msg = 'error:You cannot delete yourself!';
        }
    }
}

// ── Fetch Users ───────────────────────────────────────────────────
$users = $pdo->query("
    SELECT u.*, r.name as role_name,
           (SELECT COUNT(*) FROM leads WHERE assigned_to=u.id AND is_deleted=0) as lead_count
    FROM users u JOIN roles r ON u.role_id=r.id
    ORDER BY u.role_id, u.name
")->fetchAll();

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';

[$msgType, $msgText] = $msg ? explode(':', $msg, 2) : ['',''];
?>

<?php if ($msgText): ?>
<div class="alert alert-<?= $msgType==='error'?'danger':'success' ?> d-flex align-items-center gap-2 mb-3" style="border-radius:10px;font-size:13px;">
  <i class="fas fa-<?= $msgType==='error'?'exclamation-circle':'check-circle' ?>"></i>
  <?= htmlspecialchars($msgText) ?>
</div>
<?php endif; ?>

<div class="action-bar">
  <button class="btn-accent-crm ms-auto" onclick="openAddUser()">
    <i class="fas fa-plus"></i> Add Team Member
  </button>
</div>

<div class="crm-card">
  <div class="crm-card-header">
    <h3><i class="fas fa-user-cog text-primary-crm me-2"></i>Team Members</h3>
    <span style="font-size:12px;color:var(--text-muted);background:var(--bg);padding:3px 10px;border-radius:20px;font-weight:600;"><?= count($users) ?> members</span>
  </div>
  <div class="crm-card-body" style="padding-top:10px;">
    <div class="crm-table-wrap">
      <table class="crm-table">
        <thead>
          <tr><th>#</th><th>Name</th><th>Email</th><th>Mobile</th><th>Role</th><th>Leads</th><th>Last Login</th><th>Status</th><th>Actions</th></tr>
        </thead>
        <tbody>
          <?php foreach ($users as $i => $u):
            $roleClass = ['Admin'=>'badge-admin','Manager'=>'badge-manager','Employee'=>'badge-employee'][$u['role_name']]??'badge-employee';
            $statusClass = $u['status']==='active' ? 'badge-active' : 'badge-inactive';
            $avColors =['#1a5c3a','#0277bd','#e65100','#c62828','#7b1fa2'];
            $avColor  = $avColors[$i % 5];
            $initials = implode('', array_map(fn($n)=>strtoupper($n[0]), array_slice(explode(' ',$u['name']),0,2)));
          ?>
          <tr <?= $u['status']==='inactive' ? 'style="opacity:0.6;"' : '' ?>>
            <td class="text-primary-crm fw-700"><?= $i+1 ?></td>
            <td>
              <div class="user-cell">
                <div class="avatar-sm" style="background:<?= $avColor ?>;font-size:11px;"><?= $initials ?></div>
                <div>
                  <div style="font-weight:600;"><?= htmlspecialchars($u['name']) ?></div>
                  <?php if ($u['id']===currentUserId()): ?>
                    <div style="font-size:10px;color:var(--accent);font-weight:700;">YOU</div>
                  <?php endif; ?>
                </div>
              </div>
            </td>
            <td style="font-size:12px;"><?= htmlspecialchars($u['email']) ?></td>
            <td><?= htmlspecialchars($u['mobile']??'—') ?></td>
            <td><span class="badge-crm <?= $roleClass ?>"><?= $u['role_name'] ?></span></td>
            <td>
              <a href="../leads/index.php?assigned_to=<?= $u['id'] ?>" style="font-weight:700;color:var(--primary);">
                <?= $u['lead_count'] ?> leads
              </a>
            </td>
            <td style="font-size:12px;color:var(--text-muted);">
              <?= $u['last_login'] ? date('d M, g:ia', strtotime($u['last_login'])) : 'Never' ?>
            </td>
            <td><span class="badge-crm <?= $statusClass ?>"><?= ucfirst($u['status']) ?></span></td>
            <td>
              <div class="action-cell">
                <?php if ($u['id'] !== currentUserId()): ?>
                <!-- Toggle Block / Unblock -->
                <form method="POST" style="display:inline;" onsubmit="return confirm('Change login access for this user?');">
                  <input type="hidden" name="action" value="toggle_status">
                  <input type="hidden" name="uid" value="<?= $u['id'] ?>">
                  <button type="submit" class="btn-icon <?= $u['status']==='active'?'btn-icon-del':'btn-icon-view' ?>" title="<?= $u['status']==='active'?'Block Access':'Allow Access' ?>">
                    <i class="fas fa-<?= $u['status']==='active'?'ban':'check' ?>"></i>
                  </button>
                </form>
                <?php endif; ?>

                <!-- Edit Button -->
                <button class="btn-icon btn-icon-edit" title="Edit" onclick='editUser(<?= json_encode($u, ENT_QUOTES) ?>)'>
                  <i class="fas fa-edit"></i>
                </button>

                <!-- Delete Button -->
                <?php if ($u['id'] !== currentUserId()): ?>
                <form method="POST" style="display:inline;" onsubmit="return confirm('Permanently DELETE this user? (Leads will become unassigned)');">
                  <input type="hidden" name="action" value="delete_user">
                  <input type="hidden" name="uid" value="<?= $u['id'] ?>">
                  <button type="submit" class="btn-icon btn-icon-del" title="Delete User">
                    <i class="fas fa-trash"></i>
                  </button>
                </form>
                <?php endif; ?>
              </div>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- Add / Edit User Modal -->
<div id="userModal" class="modal-backdrop-crm" style="display:none;">
  <div class="modal-box-crm" style="width:500px;">
    <div class="modal-head-crm">
      <h4 id="uModalTitle">Add Team Member</h4>
      <button class="modal-close-btn" onclick="closeModal('userModal')"><i class="fas fa-times"></i></button>
    </div>
    <form method="POST">
      <input type="hidden" name="action" id="uAction" value="add_user">
      <input type="hidden" name="user_id" id="uId" value="">
      <div class="modal-body-crm">
        <div class="form-grid-2">
          <div>
            <label class="crm-label">Full Name *</label>
            <input type="text" name="name" id="uName" class="crm-input" placeholder="John Doe" required>
          </div>
          <div>
            <label class="crm-label">Email *</label>
            <input type="email" name="email" id="uEmail" class="crm-input" placeholder="john@safari.in" required>
          </div>
          <div>
            <label class="crm-label">Mobile</label>
            <input type="text" name="mobile" id="uMobile" class="crm-input" placeholder="+91 XXXXX XXXXX">
          </div>
          <div>
            <label class="crm-label">Role *</label>
            <select name="role_id" id="uRole" class="crm-input crm-select">
              <option value="3">Employee</option>
              <option value="2">Manager</option>
              <?php if (isAdmin()): ?>
              <option value="1">Admin</option>
              <?php endif; ?>
            </select>
          </div>
          <div class="col-span-2">
            <label class="crm-label" id="uPassLabel">Password *</label>
            <input type="text" name="password" id="uPass" class="crm-input" placeholder="Min 8 characters" minlength="8">
            <div style="font-size:11px;color:var(--text-muted);margin-top:4px;" id="uPassHint">For security, avoid weak passwords like 12345678.</div>
          </div>
        </div>
      </div>
      <div class="modal-foot-crm">
        <button type="button" class="btn-outline-crm" onclick="closeModal('userModal')">Cancel</button>
        <button type="submit" class="btn-accent-crm" id="uBtnText"><i class="fas fa-save"></i> Save Member</button>
      </div>
    </form>
  </div>
</div>

<script>
function openAddUser() {
    document.getElementById('uModalTitle').innerText = 'Add Team Member';
    document.getElementById('uAction').value = 'add_user';
    document.getElementById('uId').value = '';
    document.getElementById('uName').value = '';
    document.getElementById('uEmail').value = '';
    document.getElementById('uMobile').value = '';
    document.getElementById('uRole').value = '3';
    
    // Password is required for new users
    var p = document.getElementById('uPass');
    p.value = '';
    p.required = true;
    document.getElementById('uPassLabel').innerText = 'Password *';
    document.getElementById('uPassHint').innerText = 'Create a secure password to let this employee login.';
    document.getElementById('uBtnText').innerHTML = '<i class="fas fa-plus"></i> Create Member';
    
    openModal('userModal');
}

function editUser(u) {
    document.getElementById('uModalTitle').innerText = 'Edit Member - ' + u.name;
    document.getElementById('uAction').value = 'edit_user';
    document.getElementById('uId').value = u.id;
    document.getElementById('uName').value = u.name;
    document.getElementById('uEmail').value = u.email;
    document.getElementById('uMobile').value = u.mobile || '';
    document.getElementById('uRole').value = u.role_id;
    
    // Password is NOT required for edit (only fill if they want to change it)
    var p = document.getElementById('uPass');
    p.value = '';
    p.required = false;
    document.getElementById('uPassLabel').innerText = 'New Password (Optional)';
    document.getElementById('uPassHint').innerText = 'Leave this box blank if you DO NOT want to change the password.';
    document.getElementById('uBtnText').innerHTML = '<i class="fas fa-save"></i> Update Profile';
    
    openModal('userModal');
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>