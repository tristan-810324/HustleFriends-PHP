<?php
session_start();
include(__DIR__ . '/../config/db.php');

$error_message = '';
$success_message = '';

// Check kung may session ng reset email, kung wala, balik sa forgot-password
if (!isset($_SESSION['reset_email'])) {
    header("Location: forgot_Password.php");
    exit();
}

// I-initialize ang attempts counter kung wala pa
if (!isset($_SESSION['reset_otp_attempts'])) {
    $_SESSION['reset_otp_attempts'] = 0;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['otp'])) {
    // Pagsamahin yung 6 individual inputs para maging isang OTP string
    $user_otp = implode('', $_POST['otp']);
    $email = $_SESSION['reset_email'];

    // 1. Check kung lumagpas na sa attempts (Limit to 4 total)
    if ($_SESSION['reset_otp_attempts'] >= 4) { 
        unset($_SESSION['reset_email']);
        unset($_SESSION['reset_otp_attempts']);
        echo "<script>alert('Too many failed attempts. Please request a new reset link.'); window.location.href='forgot_Password.php';</script>";
        exit();
    }

    // 2. Hanapin ang user base sa email at OTP
    $stmt = $conn->prepare("SELECT id, otp_expires_at FROM users WHERE email = ? AND otp = ?");
    $stmt->bind_param("ss", $email, $user_otp);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $user = $result->fetch_assoc();
        
        // Gamit ang strtotime para sa mas accurate na comparison ng expiration
        $expiry_time = strtotime($user['otp_expires_at']);
        $current_time = time();

        if ($current_time <= $expiry_time) {
            // Success! Proceed to New Password Page
            $_SESSION['otp_verified'] = true; // Security flag para sa next page
            header("Location: new_password.php");
            exit();
        } else {
            $error_message = "The code has expired. Please request a new one.";
        }
    } else {
        // Mali ang code, dagdagan ang attempts
        $_SESSION['reset_otp_attempts']++;
        $remaining = 4 - $_SESSION['reset_otp_attempts'];
        
        if ($remaining > 0) {
            $error_message = "Invalid code. You have $remaining attempts left.";
        } else {
            unset($_SESSION['reset_email']);
            unset($_SESSION['reset_otp_attempts']);
            echo "<script>alert('Security limit reached. Please try again.'); window.location.href='forgot_Password.php';</script>";
            exit();
        }
    }
}

$page_title = "VERIFY ACCESS ® HUSTLE FRIENDS";
?>
<!DOCTYPE html>
<html lang="en">
<?php include __DIR__ . '/partials/head.php'; ?>

<body>
<div class="auth-shell">

    <?php
    $brand = [
        'eyebrow' => 'Verification',
        'title'   => 'Recover<br><span class="text-accent">Identity.</span>',
        'text'    => 'Enter the 6-digit reset code we sent to your email to set a new passcode.',
        'chips'   => ['6-digit code', '10 minutes', 'One time'],
        'foot'    => 'Verification · Security · Hustle Friends Co.',
    ];
    include __DIR__ . '/partials/brand.php';
    ?>

    <main class="auth-main">
        <?php $show_home = false; include __DIR__ . '/partials/topbar.php'; ?>

        <div class="auth-body">
            <div class="auth-card">

                <header class="auth-head">
                    <p class="auth-eyebrow">Password Reset</p>
                    <h2 class="auth-title">Verify <span class="outline">Identity</span></h2>
                    <p class="auth-sub">We sent a reset code to <span class="accent"><?php echo htmlspecialchars($_SESSION['reset_email']); ?></span></p>
                </header>

                <?php if ($error_message): ?>
                <div role="alert" class="auth-alert">
                    <i class='bx bx-error-circle'></i>
                    <span><?php echo htmlspecialchars($error_message, ENT_QUOTES, 'UTF-8'); ?></span>
                </div>
                <?php endif; ?>

                <form action="" method="POST" class="auth-stack">
                    <div class="otp-grid" id="otp-container" role="group" aria-label="6-digit reset code">
                        <input type="text" inputmode="numeric" name="otp[]" maxlength="1" class="otp-field" required autocomplete="one-time-code" aria-label="Digit 1">
                        <input type="text" inputmode="numeric" name="otp[]" maxlength="1" class="otp-field" required autocomplete="off" aria-label="Digit 2">
                        <input type="text" inputmode="numeric" name="otp[]" maxlength="1" class="otp-field" required autocomplete="off" aria-label="Digit 3">
                        <input type="text" inputmode="numeric" name="otp[]" maxlength="1" class="otp-field" required autocomplete="off" aria-label="Digit 4">
                        <input type="text" inputmode="numeric" name="otp[]" maxlength="1" class="otp-field" required autocomplete="off" aria-label="Digit 5">
                        <input type="text" inputmode="numeric" name="otp[]" maxlength="1" class="otp-field" required autocomplete="off" aria-label="Digit 6">
                    </div>

                    <button type="submit" class="btn-submit">Validate Code</button>
                </form>

                <div class="auth-foot">
                    <p class="field-label" style="margin-bottom:6px;">Didn't receive the code?</p>
                    <div id="timer-container" class="auth-resend">
                        Resend available in <span id="timer">60</span>s
                    </div>
                    <a href="resend_otp_action.php?type=reset" id="resend-btn" class="auth-resend hidden">Request New Code</a>
                </div>
            </div>
        </div>

        <p class="auth-copy">Hustle Friends Co. &copy; 2026</p>
    </main>
</div>

<script src="../public/assets/js/auth.js"></script>
</body>
</html>
