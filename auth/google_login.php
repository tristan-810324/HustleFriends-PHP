<?php
// auth/google_login.php - Starts the "Sign in with Google" flow by sending the user to Google's consent screen.
session_start();
require_once __DIR__ . '/../config/google_oauth.php';

$config = google_oauth_config();

if ($config === null) {
    $_SESSION['login_error'] = "Google sign-in is not set up yet. Please use your email or username.";
    header("Location: login.php");
    exit;
}

header("Location: " . google_oauth_authorize_url($config));
exit;
