<?php
session_start();
require_once __DIR__ . '/partials/flash.php';
// Siguraduhin na tama ang path ng db.php mo
include(__DIR__ . '/../config/db.php');

// PHPMailer Integration
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require __DIR__ . '/../PHPMailer/src/Exception.php';
require __DIR__ . '/../PHPMailer/src/PHPMailer.php';
require __DIR__ . '/../PHPMailer/src/SMTP.php';
require_once __DIR__ . '/../config/smtp.php';

$error_message = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = strtolower(mysqli_real_escape_string($conn, $_POST['username']));
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $password = $_POST['password'];
    $confirm = $_POST['confirm_password'];
    $role = 'client';

    // Validation
    if ($password !== $confirm) {
        $error_message = "Passwords don't match.";
    } else {
        // Check if exists
        $check = $conn->prepare("SELECT id FROM users WHERE email = ? OR username = ?");
        $check->bind_param("ss", $email, $username);
        $check->execute();
        $check->store_result();

        if ($check->num_rows > 0) {
            $error_message = "This email or username is already taken.";
        } else {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $otp = rand(100000, 999999);
            // Ginawang date format para sa MySQL DATETIME field
            $otp_expiry = date('Y-m-d H:i:s', strtotime('+10 minutes'));

            // Insert to Database (is_verified = 0, is_active = 1 para makapag-login pero hanggang OTP lang)
            $stmt = $conn->prepare("INSERT INTO users (username, email, password, role, otp, otp_expires_at, is_verified, is_active) VALUES (?, ?, ?, ?, ?, ?, 0, 1)");
            $stmt->bind_param("ssssss", $username, $email, $hashed_password, $role, $otp, $otp_expiry);

            if ($stmt->execute()) {
                $mail = new PHPMailer(true);
                try {
                    configure_hustle_smtp($mail);

                    $mail->setFrom($_ENV['SMTP_FROM_EMAIL'], 'Hustle Friends Sta. Maria.');
                    $mail->addAddress($email, $username);

                    $mail->isHTML(true);
                    $mail->Subject = 'Your Hustle Friends verification code';
                    $mail->Body = "
                        <div style='font-family: Arial, sans-serif; padding: 20px; border: 1px solid #C6A664;'>
                            <h2 style='color: #111111; font-size: 20px;'>Welcome to Hustle Friends</h2>
                            <p>Verify your account using the code below:</p>
                            <h1 style='background: #f4f4f4; padding: 15px; text-align: center; letter-spacing: 5px; color: #000;'>$otp</h1>
                            <p>This code is valid for 10 minutes only.</p>
                            <p>If you didn't create an account, please ignore this email.</p>
                        </div>";
                    
                    $mail->send();

                    // I-save ang email sa session para sa verify page
                    $_SESSION['pending_email'] = $email;
                    header("Location: verify_otp.php");
                    exit();
                } catch (Exception $e) {
                    error_log('Register mailer error: ' . $mail->ErrorInfo);
                    $error_message = "We couldn't send the verification email. Please try again.";
                }
            } else {
                error_log('Register database error: ' . $conn->error);
                $error_message = "Something went wrong. Please try again.";
            }
        }
    }
}

$page_title = "JOIN THE CULTURE ® HUSTLE FRIENDS";
?>
<!DOCTYPE html>
<html lang="en">
<?php include __DIR__ . '/partials/head.php'; ?>

<body>
<div class="auth-shell">

    <?php
    $brand = [
        'eyebrow' => 'Community',
        'title'   => 'Beyond the<br><span class="text-accent">Routine.</span>',
        'text'    => 'Create your account to book appointments, track your visits, and unlock membership perks.',
        'chips'   => ['Bookings', 'Membership', 'Lookbook'],
        'foot'    => 'Join the culture · Hustle Friends Co.',
    ];
    include __DIR__ . '/partials/brand.php';
    ?>

    <main class="auth-main">
        <?php $show_home = true; include __DIR__ . '/partials/topbar.php'; ?>

        <div class="auth-body">
            <div class="auth-card">

                <header class="auth-head">
                    <p class="auth-eyebrow">Create Account</p>
                    <h2 class="auth-title">Join the <span class="outline">Culture</span></h2>
                </header>

                <?php
                $alert = !empty($error_message) ? ['type' => 'error', 'title' => "Couldn't create your account", 'message' => $error_message] : auth_flash_take();
                include __DIR__ . '/partials/alert.php';
                ?>

                <?php $google_label = 'Sign up with Google'; $google_href = 'google_login.php?mode=register'; include __DIR__ . '/partials/google_button.php'; ?>

                <div class="auth-divider">
                    <span class="divider-line"></span>
                    <span class="divider-text">or sign up with email</span>
                    <span class="divider-line"></span>
                </div>

                <form action="register.php" method="POST" class="auth-stack">
                    <div>
                        <label for="reg-username" class="field-label">Username</label>
                        <div class="field">
                            <span class="field-icon"><i class='bx bx-user'></i></span>
                            <input id="reg-username" type="text" name="username" required autocomplete="username"
                                   class="field-input" placeholder="Choose a unique username">
                        </div>
                    </div>

                    <div>
                        <label for="reg-email" class="field-label">Email address</label>
                        <div class="field">
                            <span class="field-icon"><i class='bx bx-envelope'></i></span>
                            <input id="reg-email" type="email" name="email" required autocomplete="email"
                                   class="field-input" placeholder="Enter your email">
                        </div>
                    </div>

                    <div class="auth-pair">
                        <div>
                            <label for="reg-password" class="field-label">Password</label>
                            <div class="field">
                                <span class="field-icon"><i class='bx bx-lock-alt'></i></span>
                                <input id="reg-password" type="password" name="password" required autocomplete="new-password"
                                       class="field-input" placeholder="6+ characters">
                                <button type="button" class="field-toggle" data-toggle-password="reg-password" aria-label="Show or hide password">
                                    <i class='bx bx-hide'></i>
                                </button>
                            </div>
                        </div>

                        <div>
                            <label for="reg-confirm" class="field-label">Confirm password</label>
                            <div class="field">
                                <span class="field-icon"><i class='bx bx-check-shield'></i></span>
                                <input id="reg-confirm" type="password" name="confirm_password" required autocomplete="new-password"
                                       class="field-input" placeholder="Type again">
                                <button type="button" class="field-toggle" data-toggle-password="reg-confirm" aria-label="Show or hide password">
                                    <i class='bx bx-hide'></i>
                                </button>
                            </div>
                        </div>
                    </div>

                    <button type="submit" class="btn-submit">Initialize Membership</button>
                </form>

                <p class="auth-foot">
                    Already a member?
                    <a href="login.php">Access Account</a>
                </p>
            </div>
        </div>

        <p class="auth-copy">Hustle Friends Co. &copy; 2026</p>
    </main>
</div>

<script src="../public/assets/js/auth.js"></script>
</body>
</html>
