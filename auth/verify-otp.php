<?php
session_start();
require_once __DIR__ . '/../config/database.php';

$error = "";

if($_SERVER['REQUEST_METHOD']=='POST'){
    $otp = $_POST['otp'];

    $stmt = db()->prepare("
        SELECT * FROM users
        WHERE email=? AND otp_code=? AND otp_expiry>NOW()
    ");
    $stmt->execute([$_SESSION['reset_email'],$otp]);
    $user=$stmt->fetch();

    if($user){
        $_SESSION['otp_ok']=1;
        header("Location: reset-password.php");
        exit;
    }
    $error = "Wrong OTP. Please try again.";
}
?>

<!DOCTYPE html>
<html>
<head>
<title>Verify OTP</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

<style>
body{
    background: linear-gradient(135deg,#667eea,#764ba2);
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
            <h3 class="fw-bold">Verify OTP</h3>
            <p class="text-muted">Check your email and enter OTP</p>
        </div>

        <?php if($error): ?>
            <div class="alert alert-danger text-center">
                <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <form method="POST">

            <input 
                name="otp"
                class="form-control form-control-lg text-center mb-3"
                placeholder="Enter 6-digit OTP"
                maxlength="6"
                required
            >

            <button class="btn btn-primary w-100 btn-lg">
                Verify OTP
            </button>

        </form>

        <div class="text-center mt-3">
            <a href="send-reset.php">Resend OTP</a>
        </div>

    </div>

</div>

</body>
</html>