<?php
require_once 'connection.php';

if (!isset($_SESSION['temp_user_id']) && !isset($_SESSION['temp_auth'])) {
    header("Location: signin.php");
    exit();
}

$user_id = $_SESSION['temp_user_id'] ?? $_SESSION['temp_auth'];
$email = $_SESSION['temp_email'];

// Generate new OTP
$otp = rand(100000, 999999);
$otp_expiry = date('Y-m-d H:i:s', strtotime('+10 minutes'));

$stmt = $pdo->prepare("UPDATE users SET otp_code = ?, otp_expiry = ? WHERE id = ?");
$stmt->execute([$otp, $otp_expiry, $user_id]);

// Send new OTP
$subject = "Your New Verification Code";
$message = "Your new OTP code is: $otp\n\nThis code expires in 10 minutes.";
$headers = "From: noreply@yourapp.com";

if (mail($email, $subject, $message, $headers)) {
    $_SESSION['resend_message'] = "New OTP sent successfully!";
} else {
    $_SESSION['resend_message'] = "Failed to send OTP. Please try again.";
}

// Redirect back
if (isset($_SESSION['temp_user_id'])) {
    header("Location: verify_otp.php");
} else {
    header("Location: login.php");
}
exit();
?>