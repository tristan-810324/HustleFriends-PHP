<?php
session_start();
require_once __DIR__ . '/partials/flash.php';
include(__DIR__ . '/../config/db.php');

// PHPMailer Integration
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require __DIR__ . '/../PHPMailer/src/Exception.php';
require __DIR__ . '/../PHPMailer/src/PHPMailer.php';
require __DIR__ . '/../PHPMailer/src/SMTP.php';
require_once __DIR__ . '/../config/smtp.php';

$error_message = '';
$success_message = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = mysqli_real_escape_string($conn, $_POST['email']);

    // I-check kung registered ang email
    $check = $conn->prepare("SELECT id, username FROM users WHERE email = ?");
    $check->bind_param("s", $email);
    $check->execute();
    $result = $check->get_result();

    if ($result->num_rows > 0) {
        $user = $result->fetch_assoc();
        $otp = rand(100000, 999999);
        $otp_expiry = date('Y-m-d H:i:s', strtotime('+10 minutes'));

        // I-update ang OTP sa record ng user
        $update = $conn->prepare("UPDATE users SET otp = ?, otp_expires_at = ? WHERE email = ?");
        $update->bind_param("sss", $otp, $otp_expiry, $email);
        
        if ($update->execute()) {
            $mail = new PHPMailer(true);
            try {
                configure_hustle_smtp($mail);

                $mail->setFrom($_ENV['SMTP_FROM_EMAIL'], 'Hustle Friends Co.');
                $mail->addAddress($email, $user['username']);

                $mail->isHTML(true);
                $mail->Subject = 'Your password reset code';
                $mail->Body = "
                    <div style='font-family: Arial, sans-serif; padding: 20px; border: 1px solid #C6A664;'>
                        <h2 style='color: #111111; font-size: 20px;'>Password reset</h2>
                        <p>You requested a password reset. Use the code below to proceed:</p>
                        <h1 style='background: #f4f4f4; padding: 15px; text-align: center; letter-spacing: 5px; color: #000;'>$otp</h1>
                        <p>This code is valid for 10 minutes only. If you didn't request this, please secure your account.</p>
                    </div>";
                
                $mail->send();

                $_SESSION['reset_email'] = $email;
                header("Location: verify_reset_otp.php"); // Lilipat sa OTP verification
                exit();
            } catch (Exception $e) {
                error_log('Reset mailer error: ' . $mail->ErrorInfo);
                $error_message = "We couldn't send the reset code. Please try again.";
            }
        }
    } else {
        $error_message = "No account found with that email.";
    }
}

// forgot-password.php - Aesthetic Reset Request Page
$page_title = "RESET ACCESS ® HUSTLE FRIENDS";
?>
<!DOCTYPE html>
<html lang="en">
<?php include __DIR__ . '/partials/head.php'; ?>

<body>
<div class="auth-shell">

    <?php
    $brand = [
        'eyebrow' => 'Security',
        'title'   => 'Recover<br><span class="text-accent">Identity.</span>',
        'text'    => 'Forgot your passcode? Enter your registered email and we will send you a 6-digit code to reset it.',
        'chips'   => ['Email code', '10 minutes', 'Secure'],
        'foot'    => 'Security · Recovery · Hustle Friends Co.',
    ];
    include __DIR__ . '/partials/brand.php';
    ?>

    <main class="auth-main">
        <?php $show_home = true; include __DIR__ . '/partials/topbar.php'; ?>

        <div class="auth-body">
            <div class="auth-card">

                <header class="auth-head">
                    <p class="auth-eyebrow">Password Reset</p>
                    <h2 class="auth-title">Forgot <span class="outline">Access?</span></h2>
                    <p class="auth-sub">Enter your registered email and we'll send you a secure code to reset your passcode.</p>
                </header>

                <?php
                $alert = !empty($error_message) ? ['type' => 'error', 'title' => "Couldn't send the code", 'message' => $error_message] : auth_flash_take();
                include __DIR__ . '/partials/alert.php';
                ?>

                <form action="" method="POST" class="auth-stack">
                    <div>
                        <label for="reset-email" class="field-label">Registered Email</label>
                        <div class="field">
                            <span class="field-icon"><i class='bx bx-envelope'></i></span>
                            <input id="reset-email" type="email" name="email" required autocomplete="email"
                                   class="field-input" placeholder="Enter your email">
                        </div>
                    </div>

                    <button type="submit" class="btn-submit">Send Reset Code</button>
                </form>

                <p class="auth-foot">
                    Suddenly remembered?
                    <a href="login.php">Go back</a>
                </p>
            </div>
        </div>

        <p class="auth-copy">Hustle Friends Co. &copy; 2026</p>
    </main>
</div>

<script src="../public/assets/js/auth.js"></script>
</body>
</html>
