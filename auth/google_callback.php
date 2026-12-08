<?php
// auth/google_callback.php - Google redirects here after the user picks an account.
session_start();
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/google_oauth.php';

function google_login_fail(string $message): void
{
    $_SESSION['login_error'] = $message;
    header("Location: login.php");
    exit;
}

$config = google_oauth_config();
if ($config === null) {
    google_login_fail("Google sign-in is not set up yet.");
}

// User cancelled, or Google returned an error
if (isset($_GET['error'])) {
    google_login_fail("Google sign-in was cancelled.");
}

// CSRF check: the state must match the one we created in google_login.php (one-time use)
$state    = $_GET['state'] ?? '';
$expected = $_SESSION['google_oauth_state'] ?? '';
unset($_SESSION['google_oauth_state']);

if ($state === '' || $expected === '' || !hash_equals($expected, $state)) {
    google_login_fail("Your sign-in session expired. Please try again.");
}

$code = $_GET['code'] ?? '';
if ($code === '') {
    google_login_fail("Google did not return a sign-in code. Please try again.");
}

$accessToken = google_exchange_code($code, $config);
if ($accessToken === null) {
    google_login_fail("We couldn't verify your Google account. Please try again.");
}

$profile = google_fetch_profile($accessToken);
if ($profile === null) {
    google_login_fail("We couldn't read your Google profile. Please try again.");
}

$email = strtolower(trim($profile['email']));
if (empty($profile['email_verified'])) {
    google_login_fail("Please verify your Google email first, then try again.");
}

$googleName = trim($profile['name'] ?? '');

// Look for an existing account with this email
$stmt = $conn->prepare("SELECT id, username, role, is_verified, is_active FROM users WHERE email = ? LIMIT 1");
$stmt->bind_param("s", $email);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

if ($user) {
    if ((int) $user['is_active'] !== 1) {
        google_login_fail("Account not found or is currently inactive.");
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
    // First time with Google: create a client account automatically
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

    $insert = $conn->prepare("INSERT INTO users (username, name, email, password, role, is_verified, is_active) VALUES (?, ?, ?, ?, ?, 1, 1)");
    $insert->bind_param("sssss", $username, $googleName, $email, $passwordHash, $role);

    if (!$insert->execute()) {
        $insert->close();
        error_log('Google sign-up could not create user.');
        google_login_fail("We couldn't create your account. Please try again.");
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
