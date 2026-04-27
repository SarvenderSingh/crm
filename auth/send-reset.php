<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
require_once __DIR__ . '/../config/database.php';

// PHPMailer
require __DIR__ . '/../../PHPMailer/src/Exception.php';
require __DIR__ . '/../../PHPMailer/src/PHPMailer.php';
require __DIR__ . '/../../PHPMailer/src/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

$email = trim($_POST['email'] ?? '');

$stmt = db()->prepare("SELECT id,email FROM users WHERE email=? AND status='active'");
$stmt->execute([$email]);
$user = $stmt->fetch();

if(!$user){
    die("If email exists OTP sent");
}

// OTP generate
$otp = random_int(100000, 999999);
$expiry = date("Y-m-d H:i:s", strtotime("+10 minutes"));

db()->prepare("UPDATE users SET otp_code=?, otp_expiry=? WHERE id=?")
   ->execute([$otp,$expiry,$user['id']]);

// Send Email
$mail = new PHPMailer(true);

try {
     $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'junglesafaribharat@gmail.com';
        $mail->Password   = 'hkrf clep nzsp azfg'; // Your App Password
        $mail->SMTPSecure = 'tls';
        $mail->Port = 587;

        $mail->setFrom('junglesafaribharat@gmail.com','Safari CRM');
         $mail->addAddress('junglesafaribharat@gmail.com'); // Only Owner

$mail->isHTML(true);
$mail->Subject = "Safari CRM Password Reset OTP";
$mail->Body = "
    <h2>Password Reset Request</h2>
    <p>Requested Email: <b>$email</b></p>
    <h3>OTP: <b>$otp</b></h3>
    <p>Valid for 10 minutes</p>
";

    $mail->send();

    $_SESSION['reset_email']=$email;
    header("Location: verify-otp.php");
    exit;

}catch(Exception $e){
   echo "Mailer Error: " . $mail->ErrorInfo;
    exit;
}