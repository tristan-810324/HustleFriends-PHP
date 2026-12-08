<?php
session_start();
require_once __DIR__ . '/partials/flash.php';
include(__DIR__ . '/../config/db.php');

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require __DIR__ . '/../PHPMailer/src/Exception.php';
require __DIR__ . '/../PHPMailer/src/PHPMailer.php';
require __DIR__ . '/../PHPMailer/src/SMTP.php';
require_once __DIR__ . '/../config/smtp.php';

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
                configure_hustle_smtp($mail);
                $mail->setFrom($_ENV['SMTP_FROM_EMAIL'], 'Hustle Friends Co.');
                $mail->addAddress($email);
                $mail->isHTML(true);
                
                if ($type === 'register') {
                    $mail->Subject = 'Your new Hustle Friends verification code';
                    $mail->Body = "
                    <div style='font-family: Arial, sans-serif; padding: 20px; border: 1px solid #C6A664;'>
                        <h2 style='color: #111111; font-size: 20px;'>Welcome to Hustle Friends</h2>
                        <p>Here is your new verification code:</p>
                        <h1 style='background: #f4f4f4; padding: 15px; text-align: center; letter-spacing: 5px; color: #000;'>$otp</h1>
                        <p>This code is valid for 10 minutes only.</p>
                    </div>";
                    $mail->send();
                    auth_flash('success', 'New code sent!', 'Check your email for the new code.');
                    header("Location: verify_otp.php");
                } else {
                    $mail->Subject = 'Your new password reset code';
                    $mail->Body = "
                    <div style='font-family: Arial, sans-serif; padding: 20px; border: 1px solid #C6A664;'>
                        <h2 style='color: #111111; font-size: 20px;'>Password reset</h2>
                        <p>Here is your new password reset code:</p>
                        <h1 style='background: #f4f4f4; padding: 15px; text-align: center; letter-spacing: 5px; color: #000;'>$otp</h1>
                        <p>This code is valid for 10 minutes only.</p>
                    </div>";
                    $mail->send();
                    auth_flash('success', 'New code sent!', 'Check your email for the new code.');
                    header("Location: verify_reset_otp.php");
                }
                exit();
            } catch (Exception $e) {
                auth_flash('error', "Couldn't send a new code", 'Please try again.');
                header("Location: " . ($type === 'reset' ? 'verify_reset_otp.php' : 'verify_otp.php'));
                exit();
            }
        }
    }
}
// Kung may error o pinilit i-access ang file
auth_flash('error', 'Session ended', 'Your session has ended. Please start over.');
header("Location: login.php");
exit();
?>