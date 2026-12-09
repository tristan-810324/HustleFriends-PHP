<?php
// TEMPORARY diagnostic page for the Payment History 500 error. DELETE this file after use.
// Prints server/schema info and the exact SQL error of each payment history query. No passwords or keys.
error_reporting(E_ALL);
ini_set('display_errors', '1');
header('Content-Type: text/plain; charset=utf-8');

require_once __DIR__ . '/config/env_loader.php';

echo "PHP version: " . PHP_VERSION . "\n";

mysqli_report(MYSQLI_REPORT_OFF); // show errors as return values here, so every query can be checked
$conn = @new mysqli($_ENV['DB_HOST'] ?? 'localhost', $_ENV['DB_USER'] ?? '', $_ENV['DB_PASS'] ?? '', $_ENV['DB_NAME'] ?? '');
if ($conn->connect_error) {
    die("DB connect failed: " . $conn->connect_error . "\n");
}
$conn->set_charset('utf8mb4');

echo "Server: " . $conn->server_info . "\n";
$mode = $conn->query("SELECT @@sql_mode AS m");
echo "sql_mode: " . ($mode ? $mode->fetch_assoc()['m'] : 'unknown') . "\n\n";

// Columns of every table the payment history uses
foreach (['sales', 'sale_details', 'user_memberships', 'membership_plans', 'payments', 'users', 'notifications'] as $t) {
    echo "[$t] ";
    $r = $conn->query("SHOW COLUMNS FROM `$t`");
    if (!$r) { echo "MISSING TABLE (" . $conn->error . ")\n"; continue; }
    $cols = [];
    while ($row = $r->fetch_assoc()) $cols[] = $row['Field'];
    echo implode(', ', $cols) . "\n";
}

// Run the same queries as owner_paymenthistory.php (no filters) and show any SQL error
echo "\nQuery checks:\n";
$queries = [
    'sales' => "SELECT CONCAT('S-', s.id) as display_id, s.id as raw_id, s.client_name, s.total_amount, s.cash_received, s.created_at, s.payment_method,
                GROUP_CONCAT(CONCAT(sd.item_name, '::', COALESCE(sd.size, 'N/A'), '::', sd.price) SEPARATOR '|') as items_detailed
                FROM sales s LEFT JOIN sale_details sd ON s.id = sd.sale_id GROUP BY s.id",
    'memberships' => "SELECT CONCAT('M-', um.id) as display_id, um.id as raw_id, COALESCE(u.username, 'Unknown Client') as client_name,
                COALESCE(mp.price, 0) as total_amount, COALESCE(mp.price, 0) as cash_received, um.created_at,
                'VIP Membership' as payment_method, CONCAT(um.plan_name, '::N/A::', COALESCE(mp.price, 0)) as items_detailed
                FROM user_memberships um LEFT JOIN users u ON um.user_id = u.id LEFT JOIN membership_plans mp ON um.plan_id = mp.id",
    'payments' => "SELECT CONCAT('O-', p.id) as display_id, p.id as raw_id, COALESCE(u.username, 'Unknown Client') as client_name, p.amount as total_amount,
                p.amount as cash_received, p.paid_at as created_at, CONCAT('Online (', COALESCE(p.payment_method, 'PayMongo'), ')') COLLATE utf8mb4_unicode_ci as payment_method,
                CONCAT(p.description, '::N/A::', p.amount) COLLATE utf8mb4_unicode_ci as items_detailed FROM payments p LEFT JOIN users u ON p.user_id = u.id",
];
foreach ($queries as $name => $sql) {
    $r = $conn->query($sql);
    echo "  $name: " . ($r ? 'OK (' . $r->num_rows . ' rows)' : 'ERROR -> ' . $conn->errno . ': ' . $conn->error) . "\n";
}

// The combined query the page actually runs (all types, current year, all months)
$year = date('Y');
$where_sales = "WHERE YEAR(s.created_at) = '$year'";
$where_mem   = "WHERE YEAR(um.created_at) = '$year'";
$where_pay   = "WHERE p.status = 'paid' AND YEAR(p.paid_at) = '$year'";
$sales_main = str_replace('WHERE', 'WHERE', $queries['sales']);
$sales_main = preg_replace('/GROUP BY s\.id$/', "$where_sales GROUP BY s.id", $sales_main);
$mem_main   = $queries['memberships'] . " $where_mem";
$pay_main   = $queries['payments'] . " $where_pay";
$union = "$sales_main UNION ALL $mem_main UNION ALL $pay_main ORDER BY created_at DESC";
$r = $conn->query($union);
echo "  combined (page query): " . ($r ? 'OK (' . $r->num_rows . ' rows)' : 'ERROR -> ' . $conn->errno . ': ' . $conn->error) . "\n";

// Other queries that run on the same page
$r = $conn->query("SELECT COUNT(*) AS unread FROM notifications WHERE user_id = 1 AND is_read = 0 AND is_hidden = 0");
echo "  notif count: " . ($r ? 'OK' : 'ERROR -> ' . $conn->error) . "\n";

