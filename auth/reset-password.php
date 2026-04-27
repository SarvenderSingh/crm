<?php
session_start();
require_once __DIR__ . '/../config/database.php';

if(empty($_SESSION['otp_ok'])){
    die("Access denied");
}

$msg = "";
$error = "";

if($_POST){
    if(strlen($_POST['password']) < 6){
        $error = "Password must be at least 6 characters";
    }else{
        $pass = password_hash($_POST['password'], PASSWORD_DEFAULT);

        db()->prepare("UPDATE users
            SET password_hash=?, otp_code=NULL, otp_expiry=NULL
            WHERE email=?")
            ->execute([$pass, $_SESSION['reset_email']]);

        session_destroy();
        $msg = "Password Updated Successfully!";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
<title>Reset Password</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

<style>
body{
    background: linear-gradient(135deg,#4facfe,#00f2fe);
    min-height:100vh;
}
.card{
    border-radius:20px;
    border:none;
}
</style>

</head>
<body>

<div class="container d-flex align-items-center justify-content-center" style="min-height:100vh;">

    <div class="card shadow-lg p-4" style="max-width:420px;width:100%;">

        <div class="text-center mb-3">
            <h3 class="fw-bold">Reset Password</h3>
            <p class="text-muted">Enter your new password</p>
        </div>

        <?php if($msg): ?>
            <div class="alert alert-success text-center">
                <?php echo $msg; ?>
                <br>
                <a href="login.php" class="btn btn-success mt-2">Go to Login</a>
            </div>
        <?php endif; ?>

        <?php if($error): ?>
            <div class="alert alert-danger text-center">
                <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <?php if(!$msg): ?>
        <form method="POST">

            <input 
                type="password"
                name="password"
                class="form-control form-control-lg mb-3"
                placeholder="New Password"
                required
            >

            <input 
                type="password"
                name="confirm"
                class="form-control form-control-lg mb-3"
                placeholder="Confirm Password"
                required
            >

            <button class="btn btn-primary w-100 btn-lg">
                Update Password
            </button>

        </form>
        <?php endif; ?>

    </div>

</div>

</body>
</html>