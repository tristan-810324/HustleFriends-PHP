<?php
session_start();
include(__DIR__ . '/../config/db.php');

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require __DIR__ . '/../PHPMailer/src/Exception.php';
require __DIR__ . '/../PHPMailer/src/PHPMailer.php';
require __DIR__ . '/../PHPMailer/src/SMTP.php';

if (isset($_GET['type'])) {
    $type = $_GET['type'];
    $email = '';

    // Kunin ang email sa session base sa kung anong page galing ang user
    if ($type === 'register' && isset($_SESSION['pending_email'])) {
        $email = $_SESSION['pending_email'];
    } elseif ($type === 'reset' && isset($_SESSION['reset_email'])) {
        $email = $_SESSION['reset_email'];
    }

    if (!empty($email)) {
        // Generate bagong OTP at Expiry
        $otp = rand(100000, 999999);
        $otp_expiry = date('Y-m-d H:i:s', strtotime('+10 minutes'));

        // Update ang OTP sa database
        $update = $conn->prepare("UPDATE users SET otp = ?, otp_expires_at = ? WHERE email = ?");
        $update->bind_param("sss", $otp, $otp_expiry, $email);
        
        if ($update->execute()) {
            $mail = new PHPMailer(true);
            try {
                $mail->isSMTP();
                $mail->Host = 'smtp.gmail.com';
                $mail->SMTPAuth = true;
                $mail->Username = 'tristanivanbautista81@gmail.com'; 
                $mail->Password = 'loikpimgzrqoxbkm'; 
                $mail->SMTPSecure = 'tls';
                $mail->Port = 587;
                $mail->setFrom('no-reply@hustlefriends.com', 'Hustle Friends Co.');
                $mail->addAddress($email);
                $mail->isHTML(true);
                
                if ($type === 'register') {
                    $mail->Subject = 'Verify Your Hustle Friends Account (Resend)';
                    $mail->Body = "
                    <div style='font-family: Arial, sans-serif; padding: 20px; border: 1px solid #C6A664;'>
                        <h2 style='color: #C6A664;'>JOIN THE CULTURE ®</h2>
                        <p>Here is your new verification code:</p>
                        <h1 style='background: #f4f4f4; padding: 15px; text-align: center; letter-spacing: 5px; color: #000;'>$otp</h1>
                        <p>This code is valid for 10 minutes only.</p>
                    </div>";
                    $mail->send();
                    echo "<script>alert('A new OTP has been sent to your email.'); window.location.href='verify_otp.php';</script>";
                } else {
                    $mail->Subject = 'Reset Your Hustle Friends Password (Resend)';
                    $mail->Body = "
                    <div style='font-family: Arial, sans-serif; padding: 20px; border: 1px solid #C6A664;'>
                        <h2 style='color: #C6A664;'>RECOVER IDENTITY ®</h2>
                        <p>Here is your new password reset code:</p>
                        <h1 style='background: #f4f4f4; padding: 15px; text-align: center; letter-spacing: 5px; color: #000;'>$otp</h1>
                        <p>This code is valid for 10 minutes only.</p>
                    </div>";
                    $mail->send();
                    echo "<script>alert('A new OTP has been sent to your email.'); window.location.href='verify_reset_otp.php';</script>";
                }
                exit();
            } catch (Exception $e) {
                echo "<script>alert('Failed to send OTP. Please try again.'); window.history.back();</script>";
            }
        }
    }
}
// Kung may error o pinilit i-access ang file
echo "<script>alert('Invalid request.'); window.history.back();</script>";
exit();
?>