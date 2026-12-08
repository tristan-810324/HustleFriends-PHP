<?php
session_start();
require_once __DIR__ . '/partials/flash.php';
require_once("../config/db.php");
require_once("../config/google_oauth.php");

$error = "";

// Error galing sa Google sign-in (google_login.php / google_callback.php)
if (!empty($_SESSION['login_error'])) {
    $error = $_SESSION['login_error'];
    unset($_SESSION['login_error']);
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $identifier = trim($_POST['identifier'] ?? '');
    $password   = $_POST['password'] ?? '';

    if (empty($identifier) || empty($password)) {
        $error = "Please enter your email and password.";
    } else {
        // Kunin ang user data base sa email o username
        $stmt = $conn->prepare("SELECT id, username, email, password, role, is_verified FROM users WHERE (email = ? OR username = ?) AND is_active = 1 LIMIT 1");
        $stmt->bind_param("ss", $identifier, $identifier);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();

            // FALLBACK LOGIC: Check kung Hashed o Plain Text ang password
            $is_password_correct = false;
            if (password_verify($password, $user['password'])) {
                $is_password_correct = true; // Para sa Hashed (Legit Accounts)
            } elseif ($password === $user['password']) {
                $is_password_correct = true; // Para sa Plain Text (Default/Testing Accounts)
            }

            if ($is_password_correct) {

                // LOGIC: Kung hindi pa verified, trigger email OTP at redirect
                if ($user['is_verified'] == 0) {
                    require __DIR__ . '/../PHPMailer/src/Exception.php';
                    require __DIR__ . '/../PHPMailer/src/PHPMailer.php';
                    require __DIR__ . '/../PHPMailer/src/SMTP.php';
                    require_once __DIR__ . '/../config/smtp.php';

                    $otp = (string) random_int(100000, 999999);
                    $otp_expiry = date('Y-m-d H:i:s', strtotime('+10 minutes'));
                    $otp_stmt = $conn->prepare("UPDATE users SET otp = ?, otp_expires_at = ? WHERE id = ? AND is_verified = 0");

                    if ($otp_stmt) {
                        $otp_stmt->bind_param("ssi", $otp, $otp_expiry, $user['id']);
                        if ($otp_stmt->execute() && $otp_stmt->affected_rows === 1) {
                            $mail = new PHPMailer\PHPMailer\PHPMailer(true);
                            try {
                                configure_hustle_smtp($mail);
                                $mail->setFrom($_ENV['SMTP_FROM_EMAIL'], 'Hustle Friends Co.');
                                $mail->addAddress($user['email'], $user['username']);
                                $mail->isHTML(true);
                                $mail->Subject = 'Your Hustle Friends verification code';
                                $mail->Body = "
                                    <div style='font-family: Arial, sans-serif; color: #111111;'>
                                        <h2>Hustle Friends Verification</h2>
                                        <p>You are logging in for the first time. Use this code to verify your account:</p>
                                        <h1 style='color: #111111; letter-spacing: 8px; background: #f4f4f4; padding: 15px; text-align: center;'>" . htmlspecialchars($otp, ENT_QUOTES, 'UTF-8') . "</h1>
                                        <p>This code expires in 10 minutes.</p>
                                    </div>";
                                $mail->AltBody = "Hustle Friends Verification\nYour verification code is: {$otp}\nThis code expires in 10 minutes.";
                                $mail->send();

                                $_SESSION['pending_email'] = $user['email'];
                                auth_flash('info', 'Verify your account', 'We sent a new verification code to your email.');
                                header("Location: verify_otp.php");
                                exit;
                            } catch (Exception $e) {
                                error_log('Login OTP email failed.');
                                $error = "We couldn't send your verification code. Please try again.";
                            }
                        } else {
                            error_log('Login OTP could not be saved.');
                            $error = "We couldn't prepare your verification code. Please try again.";
                        }
                    } else {
                        error_log('Login OTP update could not be prepared.');
                        $error = "We couldn't prepare your verification code. Please try again.";
                    }
                } else {
                    // SUCCESS LOGIN
                    session_regenerate_id(true);
                    $_SESSION['user_id']   = $user['id'];
                    $_SESSION['username']  = $user['username'];
                    $_SESSION['role']      = $user['role'];
                    $_SESSION['email']     = $user['email'];

                    // Redirect base sa role
                    if ($user['role'] === 'owner') {
                        header("Location: ../owner/owner_dashboard.php");
                    } elseif ($user['role'] === 'staff') {
                        header("Location: ../staff/staff_dashboard.php");
                    } elseif ($user['role'] === 'admin') {
                        header("Location: ../admin/admin_dashboard.php");
                    } else {
                        header("Location: ../client/client_dashboard.php");
                    }
                    exit;
                }
            } else {
                $error = "Incorrect password. Tap \"Forgot?\" to reset it.";
            }
        } else {
            $error = "We couldn't find an account with those details. New here? Create an account first.";
        }
    }
}

$page_title = "LOGIN ® HUSTLE FRIENDS";
?>
<!DOCTYPE html>
<html lang="en">
<?php include __DIR__ . '/partials/head.php'; ?>

<body>
<div class="auth-shell">

    <?php
    $brand = [
        'eyebrow' => 'Lifestyle Hub',
        'title'   => 'Work hard.<br><span class="text-accent">Stay sharp.</span>',
        'text'    => 'Book your next cut, track your appointments, and manage your membership sessions, all in one place.',
        'chips'   => ['Wear', 'Cut', 'Brew'],
        'foot'    => 'Est. MMXXIV · Hustle Friends Co.',
    ];
    include __DIR__ . '/partials/brand.php';
    ?>

    <main class="auth-main">
        <?php $show_home = true; include __DIR__ . '/partials/topbar.php'; ?>

        <div class="auth-body">
            <div class="auth-card">

                <header class="auth-head">
                    <p class="auth-eyebrow">Member Access</p>
                    <h2 class="auth-title">Welcome <span class="outline">Back</span></h2>
                    <p class="auth-sub">Sign in to book appointments and manage your account.</p>
                    <a href="forgot_Password.php" class="auth-setpw"><i class='bx bx-key'></i> Signed up with Google? <strong>Set a password</strong></a>
                </header>

                <?php
                $alert = !empty($error) ? ['type' => 'error', 'title' => "Couldn't sign you in", 'message' => $error] : auth_flash_take();
                include __DIR__ . '/partials/alert.php';
                ?>

                <?php $google_label = 'Continue with Google'; include __DIR__ . '/partials/google_button.php'; ?>

                <div class="auth-divider">
                    <span class="divider-line"></span>
                    <span class="divider-text">or sign in with email</span>
                    <span class="divider-line"></span>
                </div>

                <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"], ENT_QUOTES, 'UTF-8'); ?>" method="POST" class="auth-stack">
                    <div>
                        <label for="identifier" class="field-label">Email or username</label>
                        <div class="field">
                            <span class="field-icon"><i class='bx bx-user'></i></span>
                            <input id="identifier" type="text" name="identifier" required autocomplete="username"
                                   class="field-input" placeholder="Enter your email or username">
                        </div>
                    </div>

                    <div>
                        <div class="auth-label-row">
                            <label for="passwordInput" class="field-label">Password</label>
                            <a href="forgot_Password.php" class="auth-link">Forgot?</a>
                        </div>
                        <div class="field">
                            <span class="field-icon"><i class='bx bx-lock-alt'></i></span>
                            <input id="passwordInput" type="password" name="password" required autocomplete="current-password"
                                   class="field-input" placeholder="Enter your password">
                            <button type="button" class="field-toggle" data-toggle-password="passwordInput" aria-label="Show or hide password">
                                <i class='bx bx-hide'></i>
                            </button>
                        </div>
                    </div>

                    <button type="submit" class="btn-submit">Sign in</button>
                </form>

                <p class="auth-foot">
                    New here?
                    <a href="register.php">Create an account</a>
                </p>
            </div>
        </div>

        <p class="auth-copy">Hustle Friends Co. &copy; 2026</p>
    </main>
</div>

<script src="../public/assets/js/auth.js"></script>
</body>
</html>
