<?php
// config/payments.php
// Online payments for appointments (PayMongo Checkout). Test mode uses the test keys in .env.
// Keys needed in .env: PAYMONGO_SECRET_KEY (sk_test_...). Requires config/db.php to be loaded first.

/**
 * Service prices in PHP. Adjust these to the real prices.
 */
function hustle_service_prices(): array
{
    return [
        'Trending Fade'         => 350,
        'Korean Two-Block'      => 350,
        'Classic Gentlemen'     => 300,
        'Buzz & French Crop'    => 250,
        'Beard Trim & Fading'   => 150,
        'Custom Haircut'        => 400,
    ];
}

/**
 * Creates the payments table if it does not exist yet.
 */
function ensure_payments_table(mysqli $conn): void
{
    $conn->query("CREATE TABLE IF NOT EXISTS payments (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT,
        user_id INT UNSIGNED NOT NULL,
        appointment_id INT UNSIGNED NULL,
        booking_id VARCHAR(50) NULL,
        provider VARCHAR(30) NOT NULL DEFAULT 'paymongo',
        provider_ref VARCHAR(100) NULL,
        description VARCHAR(200) NOT NULL,
        amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
        payment_method VARCHAR(50) NULL,
        status VARCHAR(20) NOT NULL DEFAULT 'pending',
        paid_at DATETIME NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        KEY idx_payments_user (user_id),
        KEY idx_payments_status (status, paid_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
}

/**
 * Base URL of the project, based on the current request (works on localhost and on hosting).
 */
function app_base_url(): string
{
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    return $scheme . '://' . $_SERVER['HTTP_HOST'] . rtrim(dirname($_SERVER['PHP_SELF']), '/');
}

/**
 * Calls the PayMongo API. Returns [httpStatus, decodedJsonOrNull].
 */
function paymongo_request(string $method, string $path, ?array $body = null): array
{
    $secret = trim($_ENV['PAYMONGO_SECRET_KEY'] ?? '');
    if ($secret === '') {
        return [0, null];
    }

    $ch = curl_init('https://api.paymongo.com/v1/' . ltrim($path, '/'));
    $headers = [
        'Accept: application/json',
        'Authorization: Basic ' . base64_encode($secret . ':'),
    ];
    $options = [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER     => $headers,
        CURLOPT_TIMEOUT        => 20,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
        CURLOPT_CUSTOMREQUEST  => $method,
    ];
    if ($body !== null) {
        $headers[] = 'Content-Type: application/json';
        $options[CURLOPT_HTTPHEADER] = $headers;
        $options[CURLOPT_POSTFIELDS] = json_encode($body);
    }
    curl_setopt_array($ch, $options);
    $raw    = curl_exec($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error  = curl_error($ch);
    curl_close($ch);

    if ($raw === false) {
        error_log('PayMongo request failed: ' . $error);
        return [0, null];
    }
    return [$status, json_decode($raw, true)];
}

/**
 * Creates a PayMongo Checkout Session. Returns ['id' => ..., 'url' => ...] or null on failure.
 */
function paymongo_create_checkout(string $description, float $amount, string $reference, string $success_url, string $cancel_url): ?array
{
    [$status, $data] = paymongo_request('POST', 'checkout_sessions', [
        'data' => [
            'attributes' => [
                'send_email_receipt'    => false,
                'show_description'      => true,
                'show_line_items'       => true,
                'description'           => $description,
                'reference_number'      => $reference,
                'line_items'            => [[
                    'currency'    => 'PHP',
                    'amount'      => (int) round($amount * 100), // centavos
                    'name'        => $description,
                    'quantity'    => 1,
                ]],
                'payment_method_types'  => ['gcash', 'card', 'paymaya', 'grab_pay'],
                'success_url'           => $success_url,
                'cancel_url'            => $cancel_url,
            ],
        ],
    ]);

    if ($status !== 200 && $status !== 201) {
        error_log('PayMongo checkout create failed (HTTP ' . $status . ')');
        return null;
    }

    $id  = $data['data']['id'] ?? null;
    $url = $data['data']['attributes']['checkout_url'] ?? null;
    if (!$id || !$url) {
        return null;
    }
    return ['id' => $id, 'url' => $url];
}

/**
 * Checks a Checkout Session. Returns ['paid' => bool, 'method' => string|null].
 */
function paymongo_check_checkout(string $session_id): ?array
{
    [$status, $data] = paymongo_request('GET', 'checkout_sessions/' . rawurlencode($session_id));
    if ($status !== 200 || empty($data['data']['attributes'])) {
        return null;
    }

    $attr  = $data['data']['attributes'];
    $paid  = false;
    $method = $attr['payment_method_used'] ?? null;

    foreach (($attr['payments'] ?? []) as $pay) {
        if (($pay['attributes']['status'] ?? '') === 'paid') {
            $paid = true;
            $method = $method ?: ($pay['attributes']['source']['type'] ?? null);
            break;
        }
    }
    return ['paid' => $paid, 'method' => $method];
}

/**
 * Total of paid online payments that match a SQL condition on the payments table, e.g. "DATE(paid_at) = CURDATE()".
 */
function online_paid_total(mysqli $conn, string $where): float
{
    $res = $conn->query("SELECT IFNULL(SUM(amount), 0) AS total FROM payments WHERE status = 'paid' AND $where");
    return $res ? (float) $res->fetch_assoc()['total'] : 0.0;
}

/**
 * Number of paid online payments that match a SQL condition on the payments table.
 */
function online_paid_count(mysqli $conn, string $where): int
{
    $res = $conn->query("SELECT COUNT(id) AS total FROM payments WHERE status = 'paid' AND $where");
    return $res ? (int) $res->fetch_assoc()['total'] : 0;
}

/**
 * Sends a notification to one user.
 */
function notify_user(mysqli $conn, int $user_id, string $type, string $title, string $message): void
{
    $stmt = $conn->prepare("INSERT INTO notifications (user_id, type, title, message) VALUES (?, ?, ?, ?)");
    if ($stmt) {
        $stmt->bind_param("isss", $user_id, $type, $title, $message);
        $stmt->execute();
        $stmt->close();
    }
}

/**
 * Sends a notification to every staff and owner account.
 */
function notify_staff_and_owner(mysqli $conn, string $type, string $title, string $message): void
{
    $result = $conn->query("SELECT id FROM users WHERE role IN ('staff', 'owner')");
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            notify_user($conn, (int) $row['id'], $type, $title, $message);
        }
    }
}

/**
 * Marks a pending payment as paid and runs everything that follows a successful payment:
 * appointment becomes "Pending" (waiting for staff approval), client + staff + owner notified,
 * activity log written. Safe to call more than once (only acts on pending payments).
 */
function complete_online_payment(mysqli $conn, array $payment, ?string $method): bool
{
    $paid_at = date('Y-m-d H:i:s');
    $upd = $conn->prepare("UPDATE payments SET status = 'paid', paid_at = ?, payment_method = ? WHERE id = ? AND status = 'pending'");
    $upd->bind_param("ssi", $paid_at, $method, $payment['id']);
    $upd->execute();
    $changed = $upd->affected_rows === 1;
    $upd->close();
    if (!$changed) {
        return false;
    }

    $apt_id = (int) ($payment['appointment_id'] ?? 0);
    if ($apt_id > 0) {
        $apt = $conn->prepare("UPDATE appointments SET status = 'Pending', payment_status = 'Paid Online' WHERE id = ? AND status = 'Awaiting Payment'");
        $apt->bind_param("i", $apt_id);
        $apt->execute();
        $apt->close();
    }

    $info = $conn->prepare("SELECT a.booking_id, a.service, a.date, a.time, a.barber, u.username FROM appointments a JOIN users u ON u.id = a.user_id WHERE a.id = ?");
    $info->bind_param("i", $apt_id);
    $info->execute();
    $apt_row = $info->get_result()->fetch_assoc();
    $info->close();

    $amount_text = '₱' . number_format((float) $payment['amount'], 2);
    $when = $apt_row ? date('M d, Y', strtotime($apt_row['date'])) . ' at ' . date('h:i A', strtotime($apt_row['time'])) : '';
    $service = $apt_row['service'] ?? $payment['description'];
    $client_name = $apt_row['username'] ?? 'A client';

    notify_user($conn, (int) $payment['user_id'], 'payment', 'Payment received',
        "We received your payment of $amount_text for $service on $when. Your appointment is waiting for staff approval.");

    notify_staff_and_owner($conn, 'payment', 'Payment received',
        strtoupper($client_name) . " paid $amount_text for $service on $when.");

    notify_staff_and_owner($conn, 'booking', 'New paid booking',
        strtoupper($client_name) . " booked $service on $when. Ready for review.");

    $log = $conn->prepare("INSERT INTO activity_logs (user_id, username, role, action_type, details) VALUES (?, ?, 'client', 'Online Payment', ?)");
    if ($log) {
        $details = "Paid $amount_text for $service (Booking ID: " . ($apt_row['booking_id'] ?? '-') . ")";
        $log->bind_param("iss", $payment['user_id'], $client_name, $details);
        $log->execute();
        $log->close();
    }
    return true;
}
