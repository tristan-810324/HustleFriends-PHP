<?php
// Where PayMongo sends the client when they leave the checkout without paying.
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

if ($payment && $payment['status'] === 'pending') {
    // Only cancel if it was not paid in the meantime
    $result = $payment['provider_ref'] ? paymongo_check_checkout($payment['provider_ref']) : null;
    if ($result && $result['paid']) {
        complete_online_payment($conn, $payment, $result['method']);
        header("Location: client_appointments.php?payment=success");
        exit;
    }

    $cancel = $conn->prepare("UPDATE payments SET status = 'cancelled' WHERE id = ? AND status = 'pending'");
    $cancel->bind_param("i", $pid);
    $cancel->execute();
    $cancel->close();

    if (!empty($payment['appointment_id'])) {
        $apt = $conn->prepare("UPDATE appointments SET status = 'Cancelled', payment_status = 'Cancelled' WHERE id = ? AND status = 'Awaiting Payment'");
        $apt->bind_param("i", $payment['appointment_id']);
        $apt->execute();
        $apt->close();
    }
}

header("Location: client_appointments.php?payment=cancelled");
exit;
