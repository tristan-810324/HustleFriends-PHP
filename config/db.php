<?php
// config/db.php

require_once __DIR__ . '/env_loader.php';

$servername = $_ENV['DB_HOST'] ?? "localhost";
$username   = $_ENV['DB_USER'] ?? "root";
$password   = $_ENV['DB_PASS'] ?? "admin";
$dbname     = $_ENV['DB_NAME'] ?? "hustle1";

$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    die("
        <div style='padding:20px; background:#fee2e2; color:#991b1b; border:2px solid #ef4444; margin:40px auto; max-width:600px; border-radius:8px;'>
            <h2>Database Connection Failed</h2>
            <p><strong>Error:</strong> " . htmlspecialchars($conn->connect_error) . "</p>
            <p>Possible causes:</p>
            <ul>
                <li>MySQL hindi naka-start sa XAMPP</li>
                <li>Mali ang password ng root user → subukan '' (walang password) o reset mo</li>
                <li>Walang database na 'hustle'</li>
            </ul>
        </div>
    ");
}

$conn->set_charset('utf8mb4');
date_default_timezone_set('Asia/Manila');
?>
