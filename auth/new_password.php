<?php
session_start();
require_once __DIR__ . '/partials/flash.php';
include(__DIR__ . '/../config/db.php');

// Security check: Dapat galing ka sa OTP verification
if (!isset($_SESSION['reset_email']) || !isset($_SESSION['otp_verified'])) {
    header("Location: forgot_Password.php");
    exit();
}

$error_message = '';
$success_message = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $new_pass = $_POST['new_password'];
    $confirm_pass = $_POST['confirm_new_password'];
    $email = $_SESSION['reset_email'];

    if ($new_pass !== $confirm_pass) {
        $error_message = "Passcodes don't match.";
    } elseif (strlen($new_pass) < 6) {
        $error_message = "Passcode must be at least 6 characters.";
    } else {
        // 1. Hash the new password
        $hashed_password = password_hash($new_pass, PASSWORD_BCRYPT);

        // 2. Update database: Clear OTP fields and Update Password
        $stmt = $conn->prepare("UPDATE users SET password = ?, otp = NULL, otp_expires_at = NULL WHERE email = ?");
        $stmt->bind_param("ss", $hashed_password, $email);

        if ($stmt->execute()) {
            // 3. Clear sessions para fresh start ang login
            unset($_SESSION['reset_email']);
            unset($_SESSION['otp_verified']);
            unset($_SESSION['reset_otp_attempts']);
            
            auth_flash('success', 'Passcode updated!', 'You can now sign in with your new passcode.');
            header("Location: login.php");
            exit();
        } else {
            error_log('Passcode update failed: ' . $conn->error);
            $error_message = "We couldn't update your passcode. Please try again.";
        }
    }
}

// reset-password.php - New Password Entry after OTP/Email Verification
$page_title = "NEW IDENTITY ® HUSTLE FRIENDS";
?>
<!DOCTYPE html>
<html lang="en">
<?php include __DIR__ . '/partials/head.php'; ?>

<body>
<div class="auth-shell">

    <?php
    $brand = [
        'eyebrow' => 'New Start',
        'title'   => 'Restore<br><span class="text-accent">Access.</span>',
        'text'    => 'Choose a strong passcode you will remember. You will use it to sign in from now on.',
        'chips'   => ['Min. 6 characters', 'Hashed securely', 'Yours only'],
        'foot'    => 'New start · Security · Hustle Friends Co.',
    ];
    include __DIR__ . '/partials/brand.php';
    ?>

    <main class="auth-main">
        <?php $show_home = false; include __DIR__ . '/partials/topbar.php'; ?>

        <div class="auth-body">
            <div class="auth-card">

                <header class="auth-head">
                    <p class="auth-eyebrow">Set New Passcode</p>
                    <h2 class="auth-title">New <span class="outline">Passcode</span></h2>
                    <p class="auth-sub">Set a strong and memorable passcode to secure your account.</p>
                </header>

                <?php
                $alert = !empty($error_message) ? ['type' => 'error', 'title' => "Couldn't update your passcode", 'message' => $error_message] : auth_flash_take();
                include __DIR__ . '/partials/alert.php';
                ?>

                <form action="" method="POST" class="auth-stack">
                    <div>
                        <label for="new-pass" class="field-label">New Passcode</label>
                        <div class="field">
                            <span class="field-icon"><i class='bx bx-lock-alt'></i></span>
                            <input id="new-pass" type="password" name="new_password" required minlength="6" autocomplete="new-password"
                                   class="field-input" placeholder="At least 6 characters">
                            <button type="button" class="field-toggle" data-toggle-password="new-pass" aria-label="Show or hide passcode">
                                <i class='bx bx-hide'></i>
                            </button>
                        </div>
                    </div>

                    <div>
                        <label for="confirm-pass" class="field-label">Confirm New Passcode</label>
                        <div class="field">
                            <span class="field-icon"><i class='bx bx-check-shield'></i></span>
                            <input id="confirm-pass" type="password" name="confirm_new_password" required minlength="6" autocomplete="new-password"
                                   class="field-input" placeholder="Re-enter your passcode">
                            <button type="button" class="field-toggle" data-toggle-password="confirm-pass" aria-label="Show or hide passcode">
                                <i class='bx bx-hide'></i>
                            </button>
                        </div>
                    </div>

                    <button type="submit" class="btn-submit">Update &amp; Access Account</button>
                </form>

                <p class="auth-note">Securing your account for 2026</p>
            </div>
        </div>

        <p class="auth-copy">Hustle Friends Co. &copy; 2026</p>
    </main>
</div>

<script src="../public/assets/js/auth.js"></script>
</body>
</html>
