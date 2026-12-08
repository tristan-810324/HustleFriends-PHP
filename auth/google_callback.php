<?php
// auth/google_callback.php - Google redirects here after the user picks an account.
session_start();
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/google_oauth.php';
require_once __DIR__ . '/partials/flash.php';

$mode = $_SESSION['google_mode'] ?? 'login';
unset($_SESSION['google_mode']);

// Send the user back to the page they came from, with a friendly message
function google_back(string $type, string $title, string $message, string $mode): void
{
    auth_flash($type, $title, $message);
    header("Location: " . ($mode === 'register' ? "register.php" : "login.php"));
    exit;
}

$config = google_oauth_config();
if ($config === null) {
    google_back('error', "Google sign-in is unavailable", "Google sign-in is not set up yet. Please use your email and password for now.", $mode);
}

// User cancelled, or Google returned an error
if (isset($_GET['error'])) {
    google_back('info', "Sign-in cancelled", "No problem. You can try again whenever you are ready.", $mode);
}

// CSRF check: the state must match the one we created in google_login.php (one-time use)
$state    = $_GET['state'] ?? '';
$expected = $_SESSION['google_oauth_state'] ?? '';
unset($_SESSION['google_oauth_state']);

if ($state === '' || $expected === '' || !hash_equals($expected, $state)) {
    google_back('error', "Session expired", "Your sign-in session expired. Please try again.", $mode);
}

$code = $_GET['code'] ?? '';
if ($code === '') {
    google_back('error', "Google sign-in failed", "Google did not send a sign-in code. Please try again.", $mode);
}

$accessToken = google_exchange_code($code, $config);
if ($accessToken === null) {
    google_back('error', "Google sign-in failed", "We could not verify your Google account. Please try again.", $mode);
}

$profile = google_fetch_profile($accessToken);
if ($profile === null) {
    google_back('error', "Google sign-in failed", "We could not read your Google profile. Please try again.", $mode);
}

if (empty($profile['email_verified'])) {
    google_back('error', "Email not verified", "Please verify your Google email first, then try again.", $mode);
}

$email      = strtolower(trim($profile['email']));
$googleName = trim($profile['name'] ?? '');

// Look for an existing account with this email
$stmt = $conn->prepare("SELECT id, username, role, is_verified, is_active FROM users WHERE email = ? LIMIT 1");
$stmt->bind_param("s", $email);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

$is_new_account = false;

if ($user) {
    // Already registered
    if ($mode === 'register') {
        google_back('info', "You already have an account", "This Google account is already registered. Please sign in instead.", 'register');
    }

    if ((int) $user['is_active'] !== 1) {
        google_back('error', "Account inactive", "This account is currently inactive. Please contact the shop for help.", $mode);
    }

    // Google has already verified this email, so the account can be marked verified
    if ((int) $user['is_verified'] === 0) {
        $verify = $conn->prepare("UPDATE users SET is_verified = 1, otp = NULL, otp_expires_at = NULL WHERE id = ?");
        $verify->bind_param("i", $user['id']);
        $verify->execute();
        $verify->close();
        $user['is_verified'] = 1;
    }
} else {
    // New email
    if ($mode !== 'register') {
        google_back('info', "No account yet", "We could not find an account for this Google email. Tap \"Create an account\" to sign up first.", 'login');
    }

    $is_new_account = true;

    // Sign-up: create a client account automatically
    $base = preg_replace('/[^a-zA-Z0-9_]/', '', strstr($email, '@', true)) ?: 'hustler';
    $base = substr($base, 0, 40);
    $username = $base;

    $check = $conn->prepare("SELECT id FROM users WHERE username = ? LIMIT 1");
    while (true) {
        $check->bind_param("s", $username);
        $check->execute();
        $taken = $check->get_result()->num_rows > 0;
        if (!$taken) {
            break;
        }
        $username = $base . random_int(100, 9999);
    }
    $check->close();

    // Random password: Google accounts never use it, but the column is NOT NULL
    $passwordHash = password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT);
    $role = 'client';

    // Only columns that exist in the users table (no "name" column in the live database)
    $insert = $conn->prepare("INSERT INTO users (username, email, password, role, is_verified, is_active) VALUES (?, ?, ?, ?, 1, 1)");
    if ($insert === false) {
        error_log('Google sign-up prepare failed: ' . $conn->error);
        google_back('error', "Could not create your account", "Something went wrong while creating your account. Please try again.", 'register');
    }
    $insert->bind_param("ssss", $username, $email, $passwordHash, $role);

    if (!$insert->execute()) {
        error_log('Google sign-up could not create user: ' . $insert->error);
        $insert->close();
        google_back('error', "Could not create your account", "Something went wrong while creating your account. Please try again.", 'register');
    }

    $user = [
        'id'          => $insert->insert_id,
        'username'    => $username,
        'role'        => $role,
        'is_verified' => 1,
        'is_active'   => 1,
    ];
    $insert->close();
}

// New account from Sign up: tell the user it is ready, then let them sign in from the login page
if ($is_new_account) {
    auth_flash('success', "Account ready to use", "Your Hustle Friends account is ready. Sign in with Google to continue.");
    header("Location: login.php");
    exit;
}

// Log in exactly like the normal login does
session_regenerate_id(true);
$_SESSION['user_id']  = $user['id'];
$_SESSION['username'] = $user['username'];
$_SESSION['role']     = $user['role'];
$_SESSION['email']    = $email;

switch ($user['role']) {
    case 'owner':
        header("Location: ../owner/owner_dashboard.php");
        break;
    case 'staff':
        header("Location: ../staff/staff_dashboard.php");
        break;
    case 'admin':
        header("Location: ../admin/admin_dashboard.php");
        break;
    default:
        header("Location: ../client/client_dashboard.php");
}
exit;
