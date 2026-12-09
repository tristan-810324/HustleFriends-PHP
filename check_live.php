<?php
// TEMPORARY diagnostic page. Delete this file after use.
// Shows only versions, extensions, and whether files exist. No passwords or keys are printed.
error_reporting(E_ALL);
ini_set('display_errors', '1');
header('Content-Type: text/plain; charset=utf-8');

echo "PHP version: " . PHP_VERSION . "\n";
echo "mysqli: " . (extension_loaded('mysqli') ? 'yes' : 'NO') . "\n";
echo "curl: " . (extension_loaded('curl') ? 'yes' : 'NO') . "\n";
echo "openssl: " . (extension_loaded('openssl') ? 'yes' : 'NO') . "\n";
echo ".env file: " . (file_exists(__DIR__ . '/.env') ? 'yes' : 'NO (not uploaded or hidden)') . "\n\n";

$files = [
    'config/db.php', 'config/env_loader.php', 'config/google_oauth.php', 'config/payments.php', 'config/smtp.php',
    'PHPMailer/src/PHPMailer.php', 'PHPMailer/src/SMTP.php', 'PHPMailer/src/Exception.php',
    'auth/login.php', 'auth/partials/head.php', 'auth/partials/brand.php', 'auth/partials/topbar.php',
    'auth/partials/alert.php', 'auth/partials/flash.php', 'auth/partials/google_button.php',
    'public/assets/css/auth.css', 'public/assets/js/auth.js', 'public/assets/img/HustleLogoBlack.png',
];
foreach ($files as $f) {
    echo str_pad($f, 40) . (file_exists(__DIR__ . '/' . $f) ? 'ok' : 'MISSING') . "\n";
}

// Load the same .env the app uses
require_once __DIR__ . '/config/env_loader.php';

echo "\nDatabase connection test:\n";
try {
    $test = @new mysqli(
        $_ENV['DB_HOST'] ?? 'localhost',
        $_ENV['DB_USER'] ?? '',
        $_ENV['DB_PASS'] ?? '',
        $_ENV['DB_NAME'] ?? ''
    );
    echo $test->connect_error ? "  failed: " . $test->connect_error . "\n" : "  ok\n";
} catch (Throwable $e) {
    echo "  error: " . $e->getMessage() . "\n";
}

// Show which database settings the server actually loaded (no password)
echo "\nDB_HOST loaded: " . ($_ENV['DB_HOST'] ?? '(missing)') . "\n";
echo "DB_USER loaded: " . ($_ENV['DB_USER'] ?? '(missing)') . "\n";
echo "DB_NAME loaded: " . ($_ENV['DB_NAME'] ?? '(missing)') . "\n";
