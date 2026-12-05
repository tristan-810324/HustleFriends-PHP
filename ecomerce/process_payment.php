<?php
// process_payment.php
date_default_timezone_set('Asia/Manila');
session_start();
require_once('../config/db.php');
require_once('../config/env_loader.php');

header('Content-Type: application/json');

// Load PayMongo Secret Key from environment variables
$paymongo_secret_key = $_ENV['PAYMONGO_SECRET_KEY'] ?? null;

if (!$paymongo_secret_key) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'PayMongo API key not configured.']);
    exit();
}

// I-validate kung POST request
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
    exit();
}

// Kunin ang JSON payload mula sa AJAX
$input = json_decode(file_get_contents('php://input'), true);
if (!$input) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Missing or invalid transaction data.']);
    exit();
}

$payment_method = trim($input['payment_method']);
$total_amount = floatval($input['total_amount']);

// I-save pansamantala ang mga binalidad na input sa Session para sa database conversion mamaya
$_SESSION['pending_order_data'] = [
    'email'       => mysqli_real_escape_string($conn, $input['email']),
    'first_name'  => mysqli_real_escape_string($conn, $input['first_name']),
    'last_name'   => mysqli_real_escape_string($conn, $input['last_name']),
    'address'     => mysqli_real_escape_string($conn, $input['address']),
    'apartment'   => mysqli_real_escape_string($conn, $input['apartment']),
    'postal_code' => mysqli_real_escape_string($conn, $input['postal_code']),
    'city'        => mysqli_real_escape_string($conn, $input['city']),
    'region'      => mysqli_real_escape_string($conn, $input['region']),
    'phone'       => mysqli_real_escape_string($conn, $input['phone']),
    'total_amount'=> $total_amount
];

// --- PAYMONGO CHECKOUT SESSIONS EXECUTION BLOCK ---
if ($payment_method === 'GCash' || $payment_method === 'Card') {
    $amount_in_cents = intval($total_amount * 100); // PayMongo uses centavos
    
    // Dynamic domain redirect tracking protocol
    $domain = "http://" . $_SERVER['HTTP_HOST'] . dirname($_SERVER['SCRIPT_NAME']); 
    
    $line_items = [];
    foreach ($_SESSION['cart'] as $product_id_key => $item) {
        $item_name = isset($item['name']) ? $item['name'] : 'Hustle Premium Gear';
        $item_price = floatval(isset($item['price']) ? $item['price'] : 0);
        $item_qty = intval(isset($item['quantity']) ? $item['quantity'] : 1);
        
        $line_items[] = [
            'name' => $item_name . ' (' . (isset($item['size']) ? $item['size'] : 'N/A') . ')',
            'quantity' => $item_qty,
            'amount' => intval($item_price * 100),
            'currency' => 'PHP'
        ];
    }

    // Tukuyin ang gateway configuration source channel
    $allowed_types = ($payment_method === 'GCash') ? ['gcash'] : ['card'];

    $checkout_data = [
        'data' => [
            'attributes' => [
                'send_email_receipt' => true,
                'show_description' => true,
                'description' => 'Hustle Friends Online Order - ' . $payment_method,
                'billing' => [
                    'name' => $input['first_name'] . ' ' . $input['last_name'],
                    'phone' => $input['phone'],
                    'email' => $input['email']
                ],
                'line_items' => $line_items,
                'payment_method_types' => $allowed_types,
                'success_url' => $domain . '/checkout.php?status=success&method=' . $payment_method,
                'cancel_url'  => $domain . '/checkout.php?status=failed'
            ]
        ]
    ];

    // cURL handling pattern mula sa iyong verified gym script
    $ch = curl_init('https://api.paymongo.com/v1/checkout_sessions');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_USERPWD, $paymongo_secret_key . ':'); // Basic authentication protocol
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
        // Ibalik ang tagumpay na redirect URL sa frontend AJAX call
        echo json_encode([
            'success' => true,
            'redirect_url' => $result['data']['attributes']['checkout_url']
        ]);
        exit();
    } else {
        $error_message = $result['errors'][0]['detail'] ?? 'Unable to initialize checkout session.';
        echo json_encode(['success' => false, 'message' => $error_message]);
        exit();
    }
}

// Kung COD ang pinili, magbabalik ng signal para sa direct form submission loop
echo json_encode(['success' => true, 'is_cod' => true]);
exit();
?>