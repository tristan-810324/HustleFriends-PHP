<?php
// auth/google_login.php - Starts "Sign in with Google" or "Sign up with Google" by sending the user to Google.
// ?mode=register  -> sign up (creates an account if the Google email is new)
// otherwise       -> sign in (never creates an account)
session_start();
require_once __DIR__ . '/../config/google_oauth.php';
require_once __DIR__ . '/partials/flash.php';

$config = google_oauth_config();

if ($config === null) {
    auth_flash('error', "Google sign-in is unavailable", "Google sign-in is not set up yet. Please use your email and password for now.");
    header("Location: login.php");
    exit;
}

$_SESSION['google_mode'] = (($_GET['mode'] ?? '') === 'register') ? 'register' : 'login';

header("Location: " . google_oauth_authorize_url($config));
exit;
