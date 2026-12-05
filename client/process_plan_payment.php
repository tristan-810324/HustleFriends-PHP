<?php
// process_plan_payment.php
date_default_timezone_set('Asia/Manila');
session_start();
require_once('../config/env_loader.php');

header('Content-Type: application/json');

// Load PayMongo Secret Key from environment variables
$paymongo_secret_key = $_ENV['PAYMONGO_SECRET_KEY'] ?? null;

if (!$paymongo_secret_key) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'PayMongo API key not configured.']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
    exit();
}

$input = json_decode(file_get_contents('php://input'), true);
if (!$input) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Missing transaction data.']);
    exit();
}

$plan_id = trim($input['plan_id']);
$plan_name = trim($input['plan_name']);
$price = floatval($input['price']);

// Kunin ang current domain para sa dynamic redirect
$domain = "http://" . $_SERVER['HTTP_HOST'] . dirname($_SERVER['SCRIPT_NAME']); 

$checkout_data = [
    'data' => [
        'attributes' => [
            'send_email_receipt' => true,
            'show_description' => true,
            'description' => 'Hustle Friends VIP Membership: ' . $plan_name,
            'line_items' => [
                [
                    'name' => $plan_name . ' Package',
                    'quantity' => 1,
                    'amount' => intval($price * 100), // PayMongo uses centavos (e.g. 150000 = 1500.00)
                    'currency' => 'PHP'
                ]
            ],
            'payment_method_types' => ['gcash', 'card', 'paymaya'],
            // Redirect pabalik sa membership page na may SUCCESS parameters
            'success_url' => $domain . '/client_membershipplan.php?status=success&plan_id=' . $plan_id,
            'cancel_url'  => $domain . '/client_membershipplan.php?status=failed'
        ]
    ]
];

$ch = curl_init('https://api.paymongo.com/v1/checkout_sessions');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_USERPWD, $paymongo_secret_key . ':'); 
curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($checkout_data));

$response = curl_exec($ch);
if (curl_errno($ch)) {
    echo json_encode(['success' => false, 'message' => 'PayMongo system gateway connection failed.']);
    curl_close($ch);
    exit();
}
curl_close($ch);

$result = json_decode($response, true);

if (isset($result['data']['attributes']['checkout_url'])) {
    echo json_encode([
        'success' => true,
        'redirect_url' => $result['data']['attributes']['checkout_url']
    ]);
} else {
    $error_message = $result['errors'][0]['detail'] ?? 'Unable to initialize checkout session.';
    echo json_encode(['success' => false, 'message' => $error_message]);
}
exit();
?>