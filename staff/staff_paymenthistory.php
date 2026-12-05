<?php
session_start();
date_default_timezone_set('Asia/Manila');
require_once("../config/db.php");

// Security Check - Staff Only
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'staff') {
    header("Location: ../auth/login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$username = $_SESSION['username'];
$page_title = "PAYMENT HISTORY ® HUSTLE FRIENDS";

// ================= FETCH ALL NOTIFICATIONS FOR BELL =================
$all_notifications = [];
$total_unread = 0;

$notif_query = $conn->prepare("SELECT id, type, title, message, is_read, DATE_FORMAT(created_at, '%b %d, %Y') as notif_date, DATE_FORMAT(created_at, '%h:%i %p') as notif_time, DATE_FORMAT(created_at, '%b %d, %Y • %h:%i %p') as time_ago FROM notifications WHERE user_id = ? AND is_hidden = 0 ORDER BY created_at DESC LIMIT 50");

if ($notif_query) {
    $notif_query->bind_param("i", $user_id);
    $notif_query->execute();
    $result = $notif_query->get_result();

    while ($row = $result->fetch_assoc()) {
        $icon = "bx-bell";
        $icon_bg = "bg-black/10 text-black dark:bg-white/10 dark:text-white";
        $icon_color = "text-black/60 dark:text-white/60";

        $type = strtolower($row['type']);
        if (strpos($type, 'sales') !== false || strpos($type, 'booking') !== false || strpos($type, 'order') !== false) {
            $icon = "bx-shopping-bag";
            $icon_bg = "bg-green-500/10";
            $icon_color = "text-green-500";
        } elseif (strpos($type, 'membership') !== false || strpos($type, 'vip') !== false) {
            $icon = "bx-crown";
            $icon_bg = "bg-accent/10";
            $icon_color = "text-accent";
        }

        $is_unread = ($row['is_read'] == 0);
        if ($is_unread) $total_unread++;

        $all_notifications[] = [
            "id" => $row['id'],
            "icon" => $icon,
            "icon_bg" => $icon_bg,
            "icon_color" => $icon_color,
            "title" => $row['title'],
            "message" => $row['message'],
            "time_ago" => $row['time_ago'],
            "is_unread" => $is_unread
        ];
    }
    $notif_query->close();
}

// ================= DYNAMIC PENDING PACKAGES ALERT LOGIC =================
$pending_pack_query_alert = $conn->query("SELECT COUNT(id) as to_pack FROM sales WHERE status = 'pending_pack'");
if ($pending_pack_query_alert) {
    $pending_data_alert = $pending_pack_query_alert->fetch_assoc();
    if ($pending_data_alert['to_pack'] > 0) {
        $to_pack_count_alert = $pending_data_alert['to_pack'];
        
        $dynamic_notif = [
            "id" => 999999999, // Fake ID for dynamic handling
            "icon" => "bx-box bx-tada", 
            "icon_bg" => "bg-red-500/10",
            "icon_color" => "text-red-500",
            "title" => "Action Required: Packing",
            "message" => "There are $to_pack_count_alert pending package(s) ready for shipment. Please proceed to the Fulfillment Hub.",
            "time_ago" => "System Alert",
            "is_unread" => true
        ];
        
        // Push this alert to the very top of notifications
        array_unshift($all_notifications, $dynamic_notif);
        $total_unread++;
    }
}
// ========================================================================

$notif_bell = array_slice($all_notifications, 0, 5);
$unread_count = $total_unread;
// ====================================================================

// --- FILTER LOGIC ---
$selected_year = isset($_GET['year']) ? $conn->real_escape_string($_GET['year']) : date('Y');
$selected_month = isset($_GET['month']) ? $conn->real_escape_string($_GET['month']) : 'all';
$selected_type = isset($_GET['type']) ? $conn->real_escape_string($_GET['type']) : 'all'; // Transaction Type Filter

// Base where clause for Sales (POS & Online)
$where_sales = "WHERE YEAR(s.created_at) = '$selected_year'";
if ($selected_month !== 'all') {
    $where_sales .= " AND MONTH(s.created_at) = '$selected_month'";
}
if ($selected_type === 'walkin') {
    $where_sales .= " AND s.payment_method = 'Walk-in (Cash)'";
} elseif ($selected_type === 'ecommerce') {
    $where_sales .= " AND s.payment_method != 'Walk-in (Cash)'";
}

// Base where clause for Memberships
$where_mem = "WHERE YEAR(um.created_at) = '$selected_year'";
if ($selected_month !== 'all') {
    $where_mem .= " AND MONTH(um.created_at) = '$selected_month'";
}

// Tingnan muna natin sa runtime kung umiiral na ang 'size' column para maiwasan ang crash
$check_column = $conn->query("SHOW COLUMNS FROM `sale_details` LIKE 'size'");
$has_size_column = ($check_column && $check_column->num_rows > 0);

// Dynamic sub-selectors base sa status ng database schema mo
$size_select_excel = $has_size_column ? "IF(sd.size IS NOT NULL AND sd.size != 'N/A' AND sd.size != '', CONCAT(' [', sd.size, ']'), '')" : "''";
$size_select_detailed = $has_size_column ? "COALESCE(sd.size, 'N/A')" : "'N/A'";

// ---------------------------------------------------------
// [BACKEND EXPORT DATA GENERATION ENGINES]
// ---------------------------------------------------------
// 1. EXPORT TO EXCEL SYSTEM
if (isset($_GET['action']) && $_GET['action'] === 'export_excel') {
    $filename = "Hustle_Sales_Report_" . $selected_year . "_" . $selected_month . "_" . date('Ymd') . ".xls";
    
    header("Content-Type: application/vnd.ms-excel; charset=utf-8");
    header("Content-Disposition: attachment; filename=\"$filename\"");
    header("Pragma: no-cache");
    header("Expires: 0");
    echo "\xEF\xBB\xBF"; // UTF-8 BOM

    $sql_excel_sales = "SELECT CONCAT('S-', s.id) as display_id, s.client_name, s.payment_method, s.total_amount, s.cash_received, s.created_at, GROUP_CONCAT(CONCAT(sd.item_name, $size_select_excel, ' (₱', sd.price, ')') SEPARATOR ' | ') as items_excel_detailed FROM sales s LEFT JOIN sale_details sd ON s.id = sd.sale_id $where_sales GROUP BY s.id";
    
    // UPDATED SQL: Kukunin na ang price nang direkta mula sa membership_plans table imbis na hardcoded
    $sql_excel_mem = "SELECT CONCAT('M-', um.id) as display_id, COALESCE(u.username, 'Unknown Client') as client_name, 'VIP Membership' as payment_method, COALESCE(mp.price, 0) as total_amount, COALESCE(mp.price, 0) as cash_received, um.created_at, CONCAT(um.plan_name, ' (₱', COALESCE(mp.price, 0), ')') as items_excel_detailed FROM user_memberships um LEFT JOIN users u ON um.user_id = u.id LEFT JOIN membership_plans mp ON um.plan_id = mp.id $where_mem";

    if ($selected_type === 'all') {
        $sql_excel = "$sql_excel_sales UNION ALL $sql_excel_mem ORDER BY created_at DESC";
    } elseif ($selected_type === 'membership') {
        $sql_excel = "$sql_excel_mem ORDER BY created_at DESC";
    } else {
        $sql_excel = "$sql_excel_sales ORDER BY created_at DESC";
    }

    $res_excel = $conn->query($sql_excel);

    echo "<table border='1'>";
    echo "<tr><th colspan='7' style='background-color:#C6A664; color:#fff; font-size:16px; font-weight:bold; height:40px;'>HUSTLE FRIENDS BARBERSHOP - SALES EXCEL REPORT</th></tr>";
    echo "<tr><th colspan='7' style='font-size:11px; text-align:left;'>Filtered Period: Year: $selected_year | Month: $selected_month | Type: " . strtoupper($selected_type) . "</th></tr>";
    echo "<tr></tr>";
    echo "<tr style='background-color:#151515; color:#fff; font-weight:bold;'>
            <th>ID</th>
            <th>Date & Time</th>
            <th>Client Name</th>
            <th>Payment Method</th>
            <th>Purchased Items / Services Detailed</th>
            <th>Total Amount</th>
            <th>Cash Received</th>
          </tr>";

    if ($res_excel && $res_excel->num_rows > 0) {
        while ($row = $res_excel->fetch_assoc()) {
            $formatted_date = date('M d, Y h:i A', strtotime($row['created_at']));
            $items = !empty($row['items_excel_detailed']) ? $row['items_excel_detailed'] : 'N/A';
            
            echo "<tr>
                    <td>" . $row['display_id'] . "</td>
                    <td>" . $formatted_date . "</td>
                    <td>" . strtoupper($row['client_name']) . "</td>
                    <td>" . htmlspecialchars($row['payment_method']) . "</td>
                    <td>" . htmlspecialchars($items) . "</td>
                    <td style='text-align:right;'>₱" . number_format($row['total_amount'], 2) . "</td>
                    <td style='text-align:right;'>₱" . number_format($row['cash_received'], 2) . "</td>
                  </tr>";
        }
    } else {
        echo "<tr><td colspan='7' style='text-align:center;'>No transaction records discovered inside this timeline filter.</td></tr>";
    }
    echo "</table>";
    exit;
}

// 2. EXPORT TO WORD SYSTEM
if (isset($_GET['action']) && $_GET['action'] === 'export_word') {
    $filename = "Hustle_Sales_Document_" . $selected_year . "_" . $selected_month . "_" . date('Ymd') . ".doc";
    
    header("Content-Type: application/vnd.ms-word; charset=utf-8");
    header("Content-Disposition: attachment; filename=\"$filename\"");
    header("Pragma: no-cache");
    header("Expires: 0");
    echo "\xEF\xBB\xBF"; 

    $sql_word_sales = "SELECT CONCAT('S-', s.id) as display_id, s.client_name, s.payment_method, s.total_amount, s.cash_received, s.created_at, GROUP_CONCAT(CONCAT(sd.item_name, $size_select_excel, ' (₱', sd.price, ')') SEPARATOR ', ') as items_word_summary FROM sales s LEFT JOIN sale_details sd ON s.id = sd.sale_id $where_sales GROUP BY s.id";
    
    // UPDATED SQL: Kukunin na ang price nang direkta mula sa membership_plans table imbis na hardcoded
    $sql_word_mem = "SELECT CONCAT('M-', um.id) as display_id, COALESCE(u.username, 'Unknown Client') as client_name, 'VIP Membership' as payment_method, COALESCE(mp.price, 0) as total_amount, COALESCE(mp.price, 0) as cash_received, um.created_at, CONCAT(um.plan_name, ' (₱', COALESCE(mp.price, 0), ')') as items_word_summary FROM user_memberships um LEFT JOIN users u ON um.user_id = u.id LEFT JOIN membership_plans mp ON um.plan_id = mp.id $where_mem";

    if ($selected_type === 'all') {
        $sql_word = "$sql_word_sales UNION ALL $sql_word_mem ORDER BY created_at DESC";
    } elseif ($selected_type === 'membership') {
        $sql_word = "$sql_word_mem ORDER BY created_at DESC";
    } else {
        $sql_word = "$sql_word_sales ORDER BY created_at DESC";
    }

    $res_word = $conn->query($sql_word);

    echo "<html>";
    echo "<head>
            <meta http-equiv='Content-Type' content='text/html; charset=utf-8'>
            <style>
                body { font-family: 'Arial', sans-serif; color: #333; line-height: 1.6; }
                .header-title { text-align: center; color: #C6A664; font-size: 26px; font-weight: bold; margin-bottom: 2px; }
                .header-sub { text-align: center; font-size: 10px; letter-spacing: 2px; color: #555; margin-bottom: 20px; }
                .meta-info { font-size: 12px; margin-bottom: 15px; border-bottom: 2px solid #C6A664; padding-bottom: 5px; }
                .doc-table { width: 100%; border-collapse: collapse; margin-top: 15px; }
                .doc-table th { background-color: #151515; color: #ffffff; padding: 10px; font-size: 11px; text-transform: uppercase; text-align: left; border: 1px solid #ddd; }
                .doc-table td { padding: 10px; font-size: 11px; border: 1px solid #ddd; vertical-align: top; }
                .footer { text-align: center; margin-top: 40px; font-size: 10px; color: #888; }
            </style>
          </head>";
    echo "<body>";
    echo "<div class='header-title'>HUSTLE FRIENDS CO.</div>";
    echo "<div class='header-sub'>BARBERSHOP & CLOTHING PIECES SYSTEM REPORT</div>";
    
    echo "<div class='meta-info'>";
    echo "<b>Generated By:</b>  (" . strtoupper($username) . ")<br>";
    echo "<b>Export Date:</b> " . date('F d, Y h:i A') . "<br>";
    echo "<b>Active Filter Scope:</b> Year: $selected_year | Month: $selected_month | Type: " . strtoupper($selected_type) . "<br>";
    echo "</div>";

    echo "<table class='doc-table'>";
    echo "<thead>
            <tr>
                <th>Ref ID</th>
                <th>Date Framework</th>
                <th>Client Framework</th>
                <th>Type</th>
                <th>Acquired Products & Services</th>
                <th>Grand Total</th>
                <th>Cash Given</th>
            </tr>
          </thead><tbody>";

    if ($res_word && $res_word->num_rows > 0) {
        while ($row = $res_word->fetch_assoc()) {
            $formatted_date = date('M d, Y h:i A', strtotime($row['created_at']));
            $items = !empty($row['items_word_summary']) ? $row['items_word_summary'] : 'N/A';

            echo "<tr>
                    <td><b>#" . $row['display_id'] . "</b></td>
                    <td>" . $formatted_date . "</td>
                    <td>" . strtoupper($row['client_name']) . "</td>
                    <td>" . htmlspecialchars($row['payment_method']) . "</td>
                    <td>" . htmlspecialchars($items) . "</td>
                    <td><b>₱" . number_format($row['total_amount'], 2) . "</b></td>
                    <td>₱" . number_format($row['cash_received'], 2) . "</td>
                  </tr>";
        }
    } else {
        echo "<tr><td colspan='7' style='text-align:center; padding: 30px; color: #999;'>No matching records discovered inside this filter timeline.</td></tr>";
    }
    echo "</tbody></table>";
    echo "<div class='footer'>Hustle Friends Official Administrative Document • Confidential Audit File</div>";
    echo "</body></html>";
    exit;
}

// MAIN DASHBOARD GRID SELECTOR (AGGREGATED QUERY: POS/ECOMMERCE + MEMBERSHIPS)
$sql_sales_main = "SELECT CONCAT('S-', s.id) as display_id, s.id as raw_id, s.client_name, s.total_amount, s.cash_received, s.created_at, s.payment_method, 
               GROUP_CONCAT(CONCAT(sd.item_name, '::', $size_select_detailed, '::', sd.price) SEPARATOR '|') as items_detailed
        FROM sales s 
        LEFT JOIN sale_details sd ON s.id = sd.sale_id 
        $where_sales
        GROUP BY s.id";

// UPDATED SQL: Kukunin na ang price nang direkta mula sa membership_plans table imbis na hardcoded
$sql_mem_main = "SELECT CONCAT('M-', um.id) as display_id, um.id as raw_id, COALESCE(u.username, 'Unknown Client') as client_name, 
               COALESCE(mp.price, 0) as total_amount,
               COALESCE(mp.price, 0) as cash_received,
               um.created_at, 
               'VIP Membership' as payment_method,
               CONCAT(um.plan_name, '::N/A::', COALESCE(mp.price, 0)) as items_detailed
        FROM user_memberships um
        LEFT JOIN users u ON um.user_id = u.id
        LEFT JOIN membership_plans mp ON um.plan_id = mp.id
        $where_mem";

if ($selected_type === 'all') {
    $sql = "$sql_sales_main UNION ALL $sql_mem_main ORDER BY created_at DESC";
} elseif ($selected_type === 'membership') {
    $sql = "$sql_mem_main ORDER BY created_at DESC";
} else {
    $sql = "$sql_sales_main ORDER BY created_at DESC";
}

$history = $conn->query($sql);
?>
<!DOCTYPE html>
<html lang="en" class="h-full">

<head>
    <meta charset="utf-8" />
    <meta content="width=device-width, initial-scale=1.0" name="viewport" />
    <title><?php echo $page_title; ?></title>

    <script>
        if (localStorage.getItem('color-theme') === 'dark' || (!('color-theme' in localStorage) && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
            document.documentElement.classList.add('dark');
        } else {
            document.documentElement.classList.remove('dark');
        }
    </script>

    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Poppins:wght@300;400;600;700;800&family=Courier+Prime:wght@400;700&display=swap" rel="stylesheet" />
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
    
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <script>
        tailwind.config = {
            darkMode: "class",
            theme: {
                extend: {
                    colors: { accent: "#C6A664", darker: "#0A0A0A" },
                    fontFamily: { 
                        display: ["Bebas Neue", "cursive"], 
                        body: ["Poppins", "sans-serif"],
                        mono: ["Courier Prime", "monospace"] 
                    },
                    animation: {
                        'fade-in-up': 'fadeInUp 0.6s cubic-bezier(0.16, 1, 0.3, 1) forwards',
                    },
                    keyframes: {
                        fadeInUp: {
                            '0%': { opacity: '0', transform: 'translateY(15px)' },
                            '100%': { opacity: '1', transform: 'translateY(0)' },
                        }
                    }
                },
            },
        };
    </script>

    <style type="text/tailwindcss">
        @layer base {
            body { @apply font-body bg-[#F0F2F5] dark:bg-darker text-black dark:text-white antialiased min-h-screen transition-colors duration-500 overflow-x-hidden; }
        }
        
        .text-stroke { -webkit-text-stroke: 1px rgba(0,0,0,0.5); color: transparent; }
        .dark .text-stroke { -webkit-text-stroke: 1px rgba(255,255,255,0.5); color: transparent; }
        
        .nav-link { @apply flex items-center gap-4 px-8 py-3 text-black/50 dark:text-white/40 hover:text-accent dark:hover:text-accent transition-all duration-300 border-l-4 border-transparent hover:border-accent hover:bg-accent/5; }
        .nav-link.active { @apply text-accent border-accent bg-accent/5 font-bold; }

        ::-webkit-scrollbar { width: 4px; height: 4px; }
        ::-webkit-scrollbar-track { @apply bg-[#E5E7EB] dark:bg-[#1A1A1A] rounded-full; }
        ::-webkit-scrollbar-thumb { @apply bg-black/20 dark:bg-white/10 rounded-full transition-colors hover:bg-accent dark:hover:bg-accent; }
        * { scrollbar-width: thin; scrollbar-color: rgba(0,0,0,0.2) transparent; }
        .dark * { scrollbar-color: rgba(255,255,255,0.1) transparent; }

        @keyframes bellRing {
            0%, 100% { transform: rotate(0); }
            4%, 12%, 20% { transform: rotate(12deg); }
            8%, 16%, 24% { transform: rotate(-12deg); }
            28%, 36% { transform: rotate(4deg); }
            32%, 40% { transform: rotate(-4deg); }
            44% { transform: rotate(0); }
        }
        .animate-bell {
            animation: bellRing 3.5s ease-in-out infinite;
            transform-origin: top center;
        }

        .filter-container { @apply flex items-center bg-white dark:bg-[#151515] px-6 py-3 rounded-full border-2 border-black/[0.08] dark:border-white/10 shadow-lg flex-wrap gap-y-2; }
        .filter-select { @apply bg-transparent font-black text-[10px] uppercase tracking-widest outline-none cursor-pointer px-4 text-black dark:text-white appearance-none; }
        .filter-select option { @apply bg-white dark:bg-[#151515] text-black dark:text-white; }

        .scrollable-table { @apply overflow-y-auto max-h-[600px]; }
        .sticky-head thead { @apply sticky top-0 z-10 bg-[#F9FAFB] dark:bg-[#1A1A1A] shadow-sm; }
        
        .scrollable-table::-webkit-scrollbar-track {
            margin: 20px 0; 
            background: transparent;
        }

        @media print {
            @page { size: 100mm 148mm; margin: 0; }
            body * { visibility: hidden; }
            #receipt-print-area, #receipt-print-area * { visibility: visible; }
            #receipt-print-area { position: absolute; left: 0; top: 0; width: 100mm; padding: 10mm; background: white; color: black; display: block !important; }
        }
    </style>
</head>

<body class="flex flex-col lg:flex-row h-screen">

    <aside id="sidebar" class="fixed inset-y-0 left-0 z-50 w-72 lg:relative lg:translate-x-0 transform -translate-x-full transition-transform duration-300 flex flex-col border-r border-black/10 dark:border-white/5 bg-white dark:bg-[#0F0F0F]">
        <div class="p-8 flex justify-between items-center shrink-0">
            <img src="../public/assets/img/HustleLogoBlack.png" alt="Logo" class="h-8 w-auto dark:invert opacity-90">
            <button onclick="toggleSidebar()" class="lg:hidden text-2xl text-accent"><i class='bx bx-x'></i></button>
        </div>

        <nav class="flex-1 overflow-y-auto pb-10 custom-scrollbar">
            <p class="px-8 text-[9px] uppercase tracking-[0.4em] font-bold text-black/20 dark:text-white/10 mb-2 mt-4">Staff Menu</p>
            <a href="staff_dashboard.php" class="nav-link"><i class='bx bxs-grid-alt text-xl'></i><span class="text-[11px] uppercase tracking-[0.2em]">Staff Home</span></a>
            <a href="staff_managebooking.php" class="nav-link"><i class='bx bx-calendar-event text-xl'></i><span class="text-[11px] uppercase tracking-[0.2em]">Manage Bookings</span></a>
            <a href="staff_pos.php" class="nav-link"><i class='bx bx-wallet text-xl'></i><span class="text-[11px] uppercase tracking-[0.2em]">Walkin Payment</span></a>
            <a href="staff_inventory.php" class="nav-link"><i class='bx bx-package text-xl'></i><span class="text-[11px] uppercase tracking-[0.2em]">Inventory</span></a>

            <p class="px-8 text-[9px] uppercase tracking-[0.4em] font-bold text-black/20 dark:text-white/10 mb-2 mt-6">Sales & Reports</p>
            <a href="staff_paymenthistory.php" class="nav-link active"><i class='bx bx-receipt text-xl'></i><span class="text-[11px] uppercase tracking-[0.2em]">Payment History</span></a>
            <a href="staff_topack.php" class="nav-link"><i class='bx bx-box text-xl'></i><span class="text-[11px] uppercase tracking-[0.2em]">Ready to Pack</span></a> 
            
            <p class="px-8 text-[9px] uppercase tracking-[0.4em] font-bold text-black/20 dark:text-white/10 mb-2 mt-6">System</p>
            <a href="staff_notif.php" class="nav-link"><i class='bx bx-bell text-xl'></i><span class="text-[11px] uppercase tracking-[0.2em]">Notifications</span></a>
            <a href="staff_messages.php" class="nav-link"><i class='bx bx-envelope text-xl'></i><span class="text-[11px] uppercase tracking-[0.2em]">Messages</span></a>
            <a href="staff_profile.php" class="nav-link"><i class='bx bx-user-pin text-xl'></i><span class="text-[11px] uppercase tracking-[0.2em]">Profile</span></a>
        </nav>

        <div class="p-8 border-t border-black/10 dark:border-white/5 shrink-0">
            <a href="../auth/logout.php" class="flex items-center gap-4 text-red-600 hover:text-red-500 transition-colors uppercase tracking-[0.2em] text-[10px] font-bold group">
                <i class='bx bx-power-off text-xl group-hover:-translate-x-1 transition-transform'></i> Log out
            </a>
        </div>
    </aside>

    <main class="flex-1 flex flex-col min-w-0 h-full relative overflow-hidden">
        <header class="h-16 shrink-0 border-b border-black/10 dark:border-white/5 bg-white/90 dark:bg-[#0F0F0F]/80 backdrop-blur-md flex items-center justify-between px-6 md:px-10 z-[60]">
            <div class="flex items-center gap-4">
                <button onclick="toggleSidebar()" class="lg:hidden text-2xl text-accent"><i class='bx bx-menu-alt-left'></i></button>
                <h1 class="text-xl font-display text-black dark:text-white uppercase tracking-tight">Staff <span class="italic text-stroke">Terminal</span></h1>
            </div>
            
            <div class="flex items-center gap-4 md:gap-5">
                <div id="notifBtnContainer" class="relative">
                    <button onclick="toggleNotif()" class="w-9 h-9 md:w-10 md:h-10 rounded-full border border-black/10 dark:border-white/10 flex items-center justify-center text-black/60 hover:text-accent dark:text-white/60 dark:hover:text-accent transition-all bg-white dark:bg-[#121212] shadow-sm hover:shadow-md relative group">
                        <i id="bellIcon" class='bx bx-bell text-base md:text-lg <?php echo ($unread_count > 0) ? "animate-bell" : ""; ?>'></i>
                        <span id="globalNotifBadge" class="<?php echo ($unread_count > 0) ? '' : 'hidden'; ?> absolute top-0.5 right-0.5 w-2.5 h-2.5 bg-red-500 rounded-full border-[1.5px] border-white dark:border-[#121212]"></span>
                    </button>

                    <div id="notifDropdown" class="hidden absolute right-0 mt-3 w-84 sm:w-96 bg-white/95 dark:bg-[#141414]/95 backdrop-blur-xl border border-black/10 dark:border-white/10 rounded-3xl shadow-2xl overflow-hidden z-[60] transition-all transform scale-95 opacity-0 duration-200">
                        <div class="p-5 border-b border-black/5 dark:border-white/5 flex justify-between items-center bg-black/[0.01] dark:bg-white/[0.01]">
                            <h4 class="font-display tracking-wide text-black dark:text-white uppercase text-base md:text-lg">Updates</h4>
                            <span id="dropdownCountBadge" class="<?php echo ($unread_count > 0) ? 'text-accent bg-accent/10 border-accent/20' : 'text-black/30 dark:text-white/30 bg-black/5 dark:bg-white/5 border-transparent'; ?> text-[9px] font-bold uppercase tracking-widest px-2.5 py-1 rounded-full border transition-all duration-300"><?php echo $unread_count; ?> New</span>
                        </div>
                        
                        <div id="notifContainer" class="max-h-[340px] overflow-y-auto custom-scrollbar divide-y divide-black/5 dark:divide-white/5 transition-all duration-300">
                            <?php if(empty($notif_bell)): ?>
                            <div id="emptyNotifState" class="p-8 text-center text-black/40 dark:text-white/40">
                                <i class='bx bx-bell-off text-4xl mb-3 text-black/20 dark:text-white/20 animate-pulse'></i>
                                <p class="text-xs uppercase tracking-wider font-medium">No alerts yet</p>
                            </div>
                            <?php else: ?>
                                <?php foreach($notif_bell as $notif): ?>
                                <div data-id="<?php echo $notif['id']; ?>" class="flex items-start justify-between gap-4 p-5 hover:bg-black/[0.02] dark:hover:bg-white/[0.02] transition-all relative group/item <?php echo !$notif['is_unread'] ? 'opacity-60' : ''; ?>">
                                    <div class="flex gap-4 min-w-0 flex-1">
                                        <div class="w-10 h-10 rounded-xl <?php echo $notif['icon_bg']; ?> flex items-center justify-center shrink-0 shadow-sm <?php echo $notif['icon_color']; ?>">
                                            <i class='bx <?php echo $notif['icon']; ?> text-xl'></i>
                                        </div>
                                        <div class="min-w-0 pt-0.5 flex-1">
                                            <div class="flex items-center gap-2 flex-wrap">
                                                <p class="text-sm font-semibold text-black dark:text-white leading-tight truncate max-w-[180px] sm:max-w-[220px]"><?php echo htmlspecialchars($notif['title']); ?></p>
                                                <?php if($notif['is_unread']): ?>
                                                <span class="w-1.5 h-1.5 rounded-full bg-accent shrink-0 unread-dot animate-pulse"></span>
                                                <?php endif; ?>
                                            </div>
                                            <p class="text-[11px] text-black/60 dark:text-white/50 line-clamp-2 leading-relaxed mt-1 break-words"><?php echo htmlspecialchars($notif['message']); ?></p>
                                            <p class="text-[9px] text-accent font-bold uppercase tracking-[0.1em] mt-2 flex items-center gap-1">
                                                <i class='bx bx-time-five text-[10px]'></i> <?php echo $notif['time_ago']; ?>
                                            </p>
                                        </div>
                                    </div>
                                    <div class="flex flex-col gap-1 items-center shrink-0">
                                        <?php if($notif['is_unread']): ?>
                                        <button onclick="markItemAsRead(event, this, <?php echo $notif['id']; ?>)" class="w-8 h-8 rounded-xl border border-black/5 dark:border-white/5 bg-black/[0.02] dark:bg-white/[0.02] hover:bg-green-500/10 hover:text-green-500 dark:hover:bg-green-500/20 dark:hover:text-green-400 flex items-center justify-center text-black/30 dark:text-white/30 transition-all shadow-sm group/btn tooltip" title="Mark Read">
                                            <i class='bx bx-check text-base group-hover/btn:scale-125 transition-transform'></i>
                                        </button>
                                        <?php endif; ?>
                                        <button onclick="clearDropdownItem(event, this, <?php echo $notif['id']; ?>)" class="w-8 h-8 rounded-xl border border-black/5 dark:border-white/5 bg-black/[0.02] dark:bg-white/[0.02] hover:bg-red-500/10 hover:text-red-500 dark:hover:bg-red-500/20 dark:hover:text-red-400 flex items-center justify-center text-black/30 dark:text-white/30 transition-all shadow-sm tooltip" title="Clear">
                                            <i class='bx bx-x text-base'></i>
                                        </button>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>

                        <div class="p-4 bg-black/[0.02] dark:bg-white/[0.02] text-center hover:bg-accent/5 border-t border-black/5 dark:border-white/5 transition-colors">
                            <a href="staff_notif.php" class="text-[10px] uppercase tracking-[0.2em] font-bold text-black/40 dark:text-white/40 hover:text-accent dark:hover:text-accent transition-colors block w-full">View All Notifications</a>
                        </div>
                    </div>
                </div>
            </div>
        </header>

        <div class="flex-1 overflow-y-auto p-8 md:p-10 custom-scrollbar">
            <section class="mb-12 flex flex-col lg:flex-row justify-between items-start lg:items-end gap-6 relative z-50 animate-fade-in-up">
                <div>
                    <p class="text-accent text-[10px] uppercase tracking-[0.4em] font-bold mb-2">History & Records</p>
                    <h2 class="text-5xl md:text-7xl font-display leading-[0.9] text-black dark:text-white uppercase">
                        Payment <br><span class="text-stroke italic text-accent">Hustle Logs</span>
                    </h2>
                    
                    <div class="flex items-center gap-2 mt-4">
                        <a href="staff_paymenthistory.php?action=export_excel&year=<?php echo $selected_year; ?>&month=<?php echo $selected_month; ?>&type=<?php echo $selected_type; ?>" class="text-[9px] font-black text-white bg-[#107c41] px-4 py-2 rounded-lg hover:scale-105 transition-all shadow-md flex items-center gap-1 uppercase tracking-widest">
                            <i class='bx bxs-file-export'></i> Download Excel
                        </a>
                        <a href="staff_paymenthistory.php?action=export_word&year=<?php echo $selected_year; ?>&month=<?php echo $selected_month; ?>&type=<?php echo $selected_type; ?>" class="text-[9px] font-black text-white bg-[#2b579a] px-4 py-2 rounded-lg hover:scale-105 transition-all shadow-md flex items-center gap-1 uppercase tracking-widest">
                            <i class='bx bxs-file-doc'></i> Download Word
                        </a>
                    </div>
                </div>

                <form method="GET" class="filter-container">
                    <div class="flex items-center">
                        <select name="type" class="filter-select">
                            <option value="all" <?php echo ($selected_type == 'all') ? 'selected' : ''; ?>>All Sources</option>
                            <option value="walkin" <?php echo ($selected_type == 'walkin') ? 'selected' : ''; ?>>Walk-in (POS)</option>
                            <option value="ecommerce" <?php echo ($selected_type == 'ecommerce') ? 'selected' : ''; ?>>eCommerce (Online)</option>
                            <option value="membership" <?php echo ($selected_type == 'membership') ? 'selected' : ''; ?>>VIP Memberships</option>
                        </select>
                        <i class='bx bx-chevron-down text-accent text-xs'></i>
                    </div>
                    <div class="w-[1px] h-4 bg-black/10 dark:bg-white/10 mx-2 hidden sm:block"></div>

                    <div class="flex items-center">
                        <select name="year" class="filter-select">
                            <?php 
                            $curr_y = date('Y');
                            for($y=$curr_y; $y>=$curr_y-5; $y--) {
                                $sel = ($y == $selected_year) ? 'selected' : '';
                                echo "<option value='$y' $sel>$y</option>";
                            }
                            ?>
                        </select>
                        <i class='bx bx-chevron-down text-accent text-xs'></i>
                    </div>
                    <div class="w-[1px] h-4 bg-black/10 dark:bg-white/10 mx-2"></div>
                    <div class="flex items-center">
                        <select name="month" class="filter-select">
                            <option value="all" <?php echo ($selected_month == 'all') ? 'selected' : ''; ?>>Full Year</option>
                            <?php 
                            for($m=1; $m<=12; $m++) {
                                $m_name = date('F', mktime(0, 0, 0, $m, 1));
                                $sel = ($m == $selected_month) ? 'selected' : '';
                                echo "<option value='$m' $sel>$m_name</option>";
                            }
                            ?>
                        </select>
                        <i class='bx bx-chevron-down text-accent text-xs'></i>
                    </div>
                    <button type="submit" class="ml-4 bg-accent text-black font-black text-[10px] uppercase tracking-widest px-6 py-2 rounded-full hover:scale-105 transition-all shadow-lg shadow-accent/20">Filter</button>
                </form>
            </section>

            <div class="bg-white dark:bg-[#151515] rounded-[2.5rem] border-2 border-black/[0.08] dark:border-white/10 overflow-hidden shadow-2xl flex flex-col animate-fade-in-up anim-delay-100">
                <div class="p-8 border-b border-black/[0.08] dark:border-white/5 shrink-0 flex justify-between items-center">
                    <h3 class="font-display text-3xl uppercase tracking-tight text-black dark:text-white italic">Recent <span class="text-accent">Transactions</span></h3>
                </div>
                
                <div class="scrollable-table sticky-head custom-scrollbar">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="text-[10px] uppercase tracking-widest text-black/40 dark:text-white/20 border-b border-black/10 dark:border-white/5">
                                <th class="px-8 py-5 font-black">Date / Time</th>
                                <th class="px-8 py-5 font-black">Client Name</th>
                                <th class="px-8 py-5 font-black text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody class="text-sm divide-y divide-black/5 dark:divide-white/5">
                            <?php if($history && $history->num_rows > 0): ?>
                                <?php while($row = $history->fetch_assoc()): ?>
                                <tr class="hover:bg-black/[0.02] dark:hover:bg-white/[0.02] transition-colors group">
                                    <td class="px-8 py-6">
                                        <p class="font-bold uppercase tracking-wide text-[11px] text-black dark:text-white"><?php echo date('M d, Y', strtotime($row['created_at'])); ?></p>
                                        <p class="text-[10px] opacity-40 italic font-mono"><?php echo date('h:i A', strtotime($row['created_at'])); ?></p>
                                    </td>
                                    <td class="px-8 py-6">
                                        <span class="font-display text-xl text-accent uppercase italic tracking-widest"><?php echo htmlspecialchars($row['client_name']); ?></span>
                                    </td>
                                    <td class="px-8 py-6 text-right">
                                        <button onclick="previewReceipt('<?php echo $row['display_id']; ?>', '<?php echo addslashes($row['client_name']); ?>', '<?php echo $row['total_amount']; ?>', '<?php echo $row['cash_received']; ?>', '<?php echo $row['created_at']; ?>', '<?php echo addslashes($row['items_detailed']); ?>', '<?php echo addslashes($row['payment_method']); ?>')" 
                                                class="text-[10px] font-black text-black dark:text-white bg-black/5 dark:bg-white/5 px-6 py-3 rounded-xl hover:bg-accent hover:text-black transition-all shadow-sm flex items-center gap-2 ml-auto">
                                            <i class='bx bx-printer'></i> PREVIEW
                                        </button>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                            <tr>
                                <td colspan="3" class="p-32 text-center">
                                    <p class="font-display text-3xl opacity-10 uppercase tracking-[0.5em]">No Hustle Records Found</p>
                                </td>
                            </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            
            <footer class="mt-20 py-10 border-t border-black/5 dark:border-white/5 flex flex-col md:flex-row justify-between items-center opacity-30 gap-6">
                <p class="text-[9px] uppercase tracking-[0.8em] font-black">Hustle Friends Co. ® 2026</p>
                <div class="flex gap-8">
                    <p class="text-[9px] uppercase tracking-[0.2em] font-bold italic text-accent">Staff Portal</p>
                    <p class="text-[9px] uppercase tracking-[0.2em] font-bold italic text-accent">Authorized Personnel</p>
                </div>
            </footer>
        </div>
    </main>

    <div id="overlay" onclick="toggleSidebar()" class="fixed inset-0 bg-black/60 backdrop-blur-sm z-40 hidden transition-opacity duration-300"></div>
    <div id="receipt-print-area" style="display:none;"></div>

    <script>
        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            const overlay = document.getElementById('overlay');
            sidebar.classList.toggle('-translate-x-full');
            overlay.classList.toggle('hidden');
        }

        function toggleDarkMode() {
            if (document.documentElement.classList.contains('dark')) {
                document.documentElement.classList.remove('dark');
                localStorage.setItem('color-theme', 'light');
            } else {
                document.documentElement.classList.add('dark');
                localStorage.setItem('color-theme', 'dark');
            }
        }

        // ================= NOTIFICATION BELL LOGIC ================= //
        function toggleNotif() {
            const notif = document.getElementById('notifDropdown');
            if (notif.classList.contains('hidden')) {
                notif.classList.remove('hidden');
                setTimeout(() => {
                    notif.classList.remove('scale-95', 'opacity-0');
                    notif.classList.add('scale-100', 'opacity-100');
                }, 10);
            } else {
                notif.classList.remove('scale-100', 'opacity-100');
                notif.classList.add('scale-95', 'opacity-0');
                setTimeout(() => {
                    notif.classList.add('hidden');
                }, 200);
            }
        }

        function updateBadges(newCount) {
            const globalBadge = document.getElementById('globalNotifBadge');
            const textBadge = document.getElementById('dropdownCountBadge');
            const bellIcon = document.getElementById('bellIcon');

            if (newCount > 0) {
                if (globalBadge) globalBadge.classList.remove('hidden');
                if (textBadge) {
                    textBadge.textContent = `${newCount} New`;
                    textBadge.className = "text-[9px] font-bold uppercase tracking-widest text-accent bg-accent/10 px-2.5 py-1 rounded-full border border-accent/20 transition-all duration-300";
                }
                if (bellIcon) bellIcon.classList.add('animate-bell');
            } else {
                if (globalBadge) globalBadge.classList.add('hidden');
                if (textBadge) {
                    textBadge.textContent = "0 New";
                    textBadge.className = "text-[9px] font-bold uppercase tracking-widest text-black/30 dark:text-white/30 bg-black/5 dark:bg-white/5 px-2.5 py-1 rounded-full border border-transparent transition-all duration-300";
                }
                if (bellIcon) bellIcon.classList.remove('animate-bell');
            }
        }

        function decreaseUnreadCount() {
            const textBadge = document.getElementById('dropdownCountBadge');
            if(textBadge) {
                let currentCount = parseInt(textBadge.textContent) || 0;
                if (currentCount > 0) {
                    currentCount--;
                    updateBadges(currentCount);
                }
            }
        }

        function checkEmptyState() {
            const dropItems = document.querySelectorAll('#notifContainer .group\\/item');
            if(dropItems.length === 0) {
                const container = document.getElementById('notifContainer');
                container.innerHTML = `
                <div class="p-8 text-center text-black/40 dark:text-white/40">
                    <i class='bx bx-bell-off text-4xl mb-3 text-black/20 dark:text-white/20 animate-pulse'></i>
                    <p class="text-xs uppercase tracking-wider font-medium">No alerts yet</p>
                </div>`;
            }
        }

        function markItemAsRead(event, buttonElement, id) {
            event.stopPropagation();
            
            // Skip database update if it's the dynamic pending pack alert
            if (id === 999999999) {
                const item = buttonElement.closest('.group\\/item');
                const unreadDot = item.querySelector('.unread-dot');
                if (unreadDot) {
                    unreadDot.style.transition = 'all 0.3s';
                    unreadDot.style.opacity = '0';
                    unreadDot.style.transform = 'scale(0)';
                    setTimeout(() => unreadDot.remove(), 300);
                }
                buttonElement.remove();
                item.classList.add('opacity-60');
                decreaseUnreadCount();
                return;
            }

            const item = buttonElement.closest('.group\\/item');
            const unreadDot = item.querySelector('.unread-dot');
            
            if (unreadDot) {
                unreadDot.style.transition = 'all 0.3s';
                unreadDot.style.opacity = '0';
                unreadDot.style.transform = 'scale(0)';
                setTimeout(() => unreadDot.remove(), 300);
            }
            
            buttonElement.remove();
            item.classList.add('opacity-60');

            decreaseUnreadCount();

            fetch('staff_notif.php', { 
                method: 'POST', 
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' }, 
                body: 'mark_read_id=' + id 
            });
        }

        function clearDropdownItem(event, buttonElement, id) {
            event.stopPropagation();
            const item = buttonElement.closest('.group\\/item');
            
            // Skip database update if it's the dynamic pending pack alert
            if (id === 999999999) {
                if (item.querySelector('.unread-dot')) {
                    decreaseUnreadCount();
                }
                item.style.transition = 'all 0.3s';
                item.style.opacity = '0';
                item.style.transform = 'translateX(20px)';
                setTimeout(() => {
                    item.remove();
                    checkEmptyState();
                }, 300);
                return;
            }

            if (item.querySelector('.unread-dot')) {
                decreaseUnreadCount();
            }

            item.style.transition = 'all 0.3s';
            item.style.opacity = '0';
            item.style.transform = 'translateX(20px)';
            
            setTimeout(() => {
                item.remove();
                checkEmptyState();
            }, 300);

            fetch('staff_notif.php', { 
                method: 'POST', 
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' }, 
                body: 'clear_id=' + id 
            });
        }

        // Close dropdown when clicked outside
        document.addEventListener('click', function(event) {
            const notifBtn = document.getElementById('notifBtnContainer');
            const notifDropdown = document.getElementById('notifDropdown');
            if (notifBtn && notifDropdown && !notifBtn.contains(event.target)) {
                notifDropdown.classList.remove('scale-100', 'opacity-100');
                notifDropdown.classList.add('scale-95', 'opacity-0');
                setTimeout(() => notifDropdown.classList.add('hidden'), 200);
            }
        });

        // ================= RECEIPT LOGIC ================= //
        function previewReceipt(saleId, name, total, cash, date, itemsRaw, paymentMethod) {
            const items = itemsRaw.split('|');
            let itemsHtml = '';
            
            // DYNAMIC TRANSACTION TYPE TAGGING SA RESIBO
            let transactionType = 'ECOMMERCE / ONLINE';
            if (paymentMethod === 'Walk-in (Cash)') {
                transactionType = 'WALK-IN POS';
            } else if (paymentMethod === 'VIP Membership') {
                transactionType = 'MEMBERSHIP PLAN';
            }
            
            items.forEach(item => {
                if (!item.trim()) return;
                const parts = item.split('::');
                
                if (parts.length >= 3) {
                    const itemName = parts[0].toUpperCase();
                    const itemSize = parts[1];
                    const itemPrice = parseFloat(parts[2]) || 0;
                    
                    const sizeReceiptText = (itemSize && itemSize !== 'N/A' && itemSize !== '') ? ` [${itemSize.toUpperCase()}]` : '';
                    
                    itemsHtml += `<div style="display:flex; justify-content:space-between; font-size:11px; margin-bottom:4px; font-weight: bold;">
                                    <span>${itemName}${sizeReceiptText}</span>
                                    <span>₱${itemPrice.toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2})}</span>
                                  </div>`;
                }
            });

            const receiptContent = `
                <div id="preview-box" style="text-align:left; font-family:'Courier Prime', monospace; color:#000; padding:15px; background:#fff; border:1px solid #eee; width: 100%;">
                    <div style="text-align:center; margin-bottom:15px;">
                        <h2 style="font-family:'Bebas Neue'; font-size:32px; margin:0; line-height:1;">HUSTLE FRIENDS</h2>
                        <p style="font-size:9px; margin:0; letter-spacing: 2px;">BARBERSHOP & CO.</p>
                        <p style="margin:5px 0;">--------------------------------</p>
                    </div>
                    <div style="font-size:11px; margin-bottom:12px; line-height: 1.4;">
                        <div style="display:flex; justify-content:space-between;"><span>INV REF:</span> <span style="font-weight:700;">#${saleId}</span></div>
                        <div style="display:flex; justify-content:space-between;"><span>DATE FRAMEWORK:</span> <span>${new Date(date).toLocaleString()}</span></div>
                        <div style="display:flex; justify-content:space-between;"><span>CLIENT FRAMEWORK:</span> <span style="font-weight:700;">${name.toUpperCase()}</span></div>
                        <div style="display:flex; justify-content:space-between;"><span>TRANSACTION TYPE:</span> <span style="font-weight:700;">${transactionType}</span></div>
                        <div style="display:flex; justify-content:space-between;"><span>PAYMENT METHOD:</span> <span>${paymentMethod.toUpperCase()}</span></div>
                        <div style="display:flex; justify-content:space-between;"><span>AUTHORIZED TERMINAL:</span> <span><?php echo strtoupper($username); ?></span></div>
                    </div>
                    <div style="border-bottom:1px dashed #000; margin-bottom:10px; padding-bottom:8px;">
                        ${itemsHtml}
                    </div>
                    <div style="font-size:14px; font-weight:bold;">
                        <div style="display:flex; justify-content:space-between; font-size: 18px; margin-bottom: 5px;"><span>TOTAL AMOUNT:</span> <span>₱${parseFloat(total).toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2})}</span></div>
                        <div style="display:flex; justify-content:space-between; font-weight:normal; font-size:11px;"><span>CASH RECEIVED:</span> <span>₱${parseFloat(cash).toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2})}</span></div>
                        <div style="display:flex; justify-content:space-between; font-weight:normal; font-size:11px;"><span>CHANGE DUED:</span> <span>₱${(cash - total).toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2})}</span></div>
                    </div>
                    <div style="text-align:center; margin-top:25px; font-size:9px; opacity: 0.7;">
                        <p>THANK YOU PARA SA HUSTLE!</p>
                        <p>HUSTLE FRIENDS CO. ® 2026</p>
                    </div>
                </div>
            `;

            Swal.fire({
                title: '<span style="font-family:Bebas Neue; font-size:24px;">Hustle Receipt Preview</span>',
                html: receiptContent,
                showCancelButton: true,
                confirmButtonText: '<i class="bx bx-printer"></i> PRINT',
                cancelButtonText: 'CLOSE',
                confirmButtonColor: '#C6A664',
                cancelButtonColor: '#4b5563',
                background: document.documentElement.classList.contains('dark') ? '#151515' : '#fff',
                color: document.documentElement.classList.contains('dark') ? '#fff' : '#000',
                width: '420px',
                padding: '20px',
                customClass: { popup: 'rounded-[2rem]' }
            }).then((result) => {
                if (result.isConfirmed) {
                    const printArea = document.getElementById('receipt-print-area');
                    printArea.innerHTML = document.getElementById('preview-box').innerHTML;
                    window.print();
                }
            });
        }
    </script>
</body>
</html>