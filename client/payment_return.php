<?php
// Where PayMongo sends the client after checkout. Confirms the payment with PayMongo before saving it.
session_start();
require_once("../config/db.php");
require_once("../config/payments.php");

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'client') {
    header("Location: ../auth/login.php");
    exit;
}

$user_id = (int) $_SESSION['user_id'];
$pid     = (int) ($_GET['pid'] ?? 0);

ensure_payments_table($conn);

$stmt = $conn->prepare("SELECT * FROM payments WHERE id = ? AND user_id = ? LIMIT 1");
$stmt->bind_param("ii", $pid, $user_id);
$stmt->execute();
$payment = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$payment) {
    header("Location: client_appointments.php");
    exit;
}

if ($payment['status'] === 'paid') {
    header("Location: client_appointments.php?payment=success");
    exit;
}

// Ask PayMongo if the checkout was really paid
$result = $payment['provider_ref'] ? paymongo_check_checkout($payment['provider_ref']) : null;

if ($result && $result['paid']) {
    complete_online_payment($conn, $payment, $result['method']);
    header("Location: client_appointments.php?payment=success");
    exit;
}

header("Location: client_appointments.php?payment=pending");
exit;
