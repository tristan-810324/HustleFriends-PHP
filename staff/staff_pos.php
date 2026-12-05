<?php
session_start();
date_default_timezone_set('Asia/Manila');
require_once("../config/db.php");

// 1. DATABASE SAVING LOGIC 
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_GET['action']) && $_GET['action'] === 'save_hustle') {
    header('Content-Type: application/json');
    $data = json_decode(file_get_contents('php://input'), true);

    if (!$data) {
        echo json_encode(['success' => false, 'message' => 'Empty data']);
        exit;
    }

    $client_name = $conn->real_escape_string($data['client_name']);
    $total_amount = $data['total_amount'];
    $cash_received = $data['cash_given'];
    $staff_id = $_SESSION['user_id'];
    $cart = $data['cart'];

    
        $sql_sale = "INSERT INTO sales (client_name, total_amount, cash_received, staff_id, payment_method, status, created_at) 
                 VALUES ('$client_name', '$total_amount', '$cash_received', '$staff_id', 'Walk-in (Cash)', 'completed', NOW())";

    if ($conn->query($sql_sale)) {
        $sale_id = $conn->insert_id;
        foreach ($cart as $item) {
            $item_name = $conn->real_escape_string($item['name']);
            $price = $item['price'];
            $item_id_raw = $item['id'];
            $selected_size = isset($item['selected_size']) ? trim($item['selected_size']) : 'N/A';

            // Save to sale_details
            $clean_db_size = $conn->real_escape_string($selected_size);
            $conn->query("INSERT INTO sale_details (sale_id, item_name, size, price) VALUES ('$sale_id', '$item_name', '$clean_db_size', '$price')");

            // Deduct stock if it's a product (ID starts with 'P') 
            if (strpos($item_id_raw, 'P') === 0) {
                $p_id = substr($item_id_raw, 1);
                
                $prod_query = $conn->query("SELECT sizes FROM products WHERE id = '$p_id'");
                if ($prod_query && $prod_query->num_rows > 0) {
                    $prod_row = $prod_query->fetch_assoc();
                    $current_sizes_string = $prod_row['sizes']; 
                    
                    $sizes_array = explode(',', $current_sizes_string);
                    $updated_sizes_array = [];
                    
                    foreach ($sizes_array as $pair) {
                        $pair = trim($pair);
                        if (empty($pair)) continue;
                        
                        if (strpos($pair, ':') !== false) {
                            list($s_name, $s_qty) = explode(':', $pair);
                            $s_name = trim($s_name);
                            $s_qty = (int)trim($s_qty);
                            
                            if (strcasecmp($s_name, $selected_size) === 0) {
                                $s_qty = $s_qty - 1;
                                if ($s_qty < 0) $s_qty = 0;
                            }
                            
                            $updated_sizes_array[] = "$s_name:$s_qty";
                        } else {
                            $updated_sizes_array[] = $pair;
                        }
                    }
                    
                    $new_sizes_string = $conn->real_escape_string(implode(', ', $updated_sizes_array));
                    $conn->query("UPDATE products SET stock = stock - 1, sizes = '$new_sizes_string' WHERE id = '$p_id'");
                } else {
                    $conn->query("UPDATE products SET stock = stock - 1 WHERE id = '$p_id'");
                }
            }
        }
        
        // ==========================================
        // IDINAGDAG: ACTIVITY LOG RECORDING
        // ==========================================
        $log_action = "PROCESSED PAYMENT";
        $log_details = "Processed walk-in payment for client: $client_name (Total: ₱" . number_format($total_amount, 2) . ")";
        
        $log_stmt = $conn->prepare("INSERT INTO activity_logs (user_id, username, role, action_type, details) VALUES (?, ?, ?, ?, ?)");
        $log_stmt->bind_param("issss", $_SESSION['user_id'], $_SESSION['username'], $_SESSION['role'], $log_action, $log_details);
        $log_stmt->execute();
        // ==========================================

        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'message' => $conn->error]);
    }
    exit; 
}

// 2. DATA FETCHING PARA SA UI 
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'staff') {
    header("Location: ../auth/login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$username = $_SESSION['username'];
$page_title = "POS TERMINAL ® HUSTLE FRIENDS";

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

$products = $conn->query("SELECT * FROM products ORDER BY stock DESC, name ASC");
$barbers = $conn->query("SELECT * FROM barbers WHERE status = 'active' ORDER BY name ASC");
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
                    fontFamily: { display: ["Bebas Neue", "cursive"], body: ["Poppins", "sans-serif"], mono: ["Courier Prime", "monospace"] },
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
        @layer base { body { @apply font-body bg-[#F0F2F5] dark:bg-darker text-black dark:text-white antialiased h-screen overflow-hidden transition-colors duration-500; } }
        .text-stroke { -webkit-text-stroke: 1px rgba(0,0,0,0.5); color: transparent; }
        .dark .text-stroke { -webkit-text-stroke: 1px rgba(255,255,255,0.5); color: transparent; }
        
        .nav-link { @apply flex items-center gap-4 px-8 py-3 text-black/50 dark:text-white/40 hover:text-accent dark:hover:text-accent transition-all duration-300 border-l-4 border-transparent hover:border-accent hover:bg-accent/5; }
        .nav-link.active { @apply text-accent border-accent bg-accent/5 font-bold; }
        
        .pos-card { @apply bg-white dark:bg-[#151515] rounded-[2.5rem] border-2 border-black/[0.05] dark:border-white/5 shadow-2xl flex flex-col overflow-hidden transition-all duration-300; }
        
        /* --- MANIPIS NA SCROLLBAR --- */
        ::-webkit-scrollbar { width: 4px; height: 4px; }
        ::-webkit-scrollbar-track { @apply bg-[#E5E7EB] dark:bg-[#1A1A1A] rounded-full; }
        ::-webkit-scrollbar-thumb { @apply bg-black/20 dark:bg-white/10 rounded-full transition-colors hover:bg-accent dark:hover:bg-accent; }
        * { scrollbar-width: thin; scrollbar-color: rgba(0,0,0,0.2) transparent; }
        .dark * { scrollbar-color: rgba(255,255,255,0.1) transparent; }

        @media (max-width: 1024px) {
            .hide-scroll-mobile::-webkit-scrollbar { display: none; }
            .hide-scroll-mobile { -ms-overflow-style: none; scrollbar-width: none; }
        }

        .anim-delay-100 { animation-delay: 100ms; opacity: 0; }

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

        @media print {
            @page { size: 100mm 148mm; margin: 0; }
            body * { visibility: hidden; }
            #receipt-print-area, #receipt-print-area * { visibility: visible; }
            #receipt-print-area { position: absolute; left: 0; top: 0; width: 100mm; min-height: 148mm; padding: 10mm; background: white; color: black !important; display: block !important; }
            .no-print { display: none !important; }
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
            <a href="staff_pos.php" class="nav-link active"><i class='bx bx-wallet text-xl'></i><span class="text-[11px] uppercase tracking-[0.2em]">Walkin Payment</span></a>
            <a href="staff_inventory.php" class="nav-link"><i class='bx bx-package text-xl'></i><span class="text-[11px] uppercase tracking-[0.2em]">Inventory</span></a>

            <p class="px-8 text-[9px] uppercase tracking-[0.4em] font-bold text-black/20 dark:text-white/10 mb-2 mt-6">Sales & Reports</p>
            <a href="staff_paymenthistory.php" class="nav-link"><i class='bx bx-receipt text-xl'></i><span class="text-[11px] uppercase tracking-[0.2em]">Payment History</span></a>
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

    <main class="no-print flex-1 flex flex-col min-w-0 h-full relative">
        <header class="h-16 shrink-0 border-b border-black/10 dark:border-white/5 bg-white/90 dark:bg-[#0F0F0F]/80 backdrop-blur-md flex items-center justify-between px-6 md:px-10 z-[60]">
            <div class="flex items-center gap-4">
                <button onclick="toggleSidebar()" class="lg:hidden text-2xl text-accent"><i class='bx bx-menu-alt-left'></i></button>
                <h1 class="text-xl font-display text-black dark:text-white uppercase tracking-tight">POS <span class="italic text-stroke">Terminal</span></h1>
            </div>
            
            <div class="flex items-center gap-4 md:gap-5">
                <div id="realtime-clock" class="hidden md:block font-display text-accent tracking-widest text-xl"></div>
                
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

        <div class="flex-1 overflow-hidden p-8 md:p-10 flex flex-col lg:flex-row gap-6">
            <div class="flex-[1.6] flex flex-col gap-6 min-h-0 animate-fade-in-up">
                <input type="text" id="cust-name" placeholder="CLIENT NAME..." class="w-full bg-white dark:bg-[#151515] border-2 border-black/[0.05] dark:border-white/5 p-6 rounded-[2rem] font-display text-3xl uppercase text-accent outline-none focus:border-accent shadow-lg transition-colors duration-500">

                <div class="pos-card flex-1">
                    <div class="p-6 border-b border-black/5 dark:border-white/5 flex justify-between items-center bg-black/[0.01] dark:bg-white/[0.01]">
                        <h3 class="font-display text-2xl uppercase italic">Item <span class="text-accent">& Service</span></h3>
                        <div class="flex gap-1 bg-black/5 dark:bg-white/5 p-1 rounded-xl">
                            <button onclick="switchMode('products')" id="btn-products" class="px-6 py-2 rounded-lg text-[10px] font-black uppercase transition-all bg-accent text-black">Products</button>
                            <button onclick="switchMode('services')" id="btn-services" class="px-6 py-2 rounded-lg text-[10px] font-black uppercase transition-all opacity-40">Services</button>
                        </div>
                    </div>

                    <div id="panel-products" class="p-6 grid grid-cols-2 md:grid-cols-4 gap-4 overflow-y-auto custom-scrollbar">
                        <?php while($p = $products->fetch_assoc()): 
                            $is_sold_out = ($p['stock'] <= 0);
                        ?>
                        <button onclick="<?php echo $is_sold_out ? 'return' : "addItem({id:'P{$p['id']}', name:'{$p['name']}', price:{$p['price']}, stock:{$p['stock']}, sizes:'{$p['sizes']}'})"; ?>" class="group relative bg-black/5 dark:bg-white/5 p-3 rounded-3xl border-2 border-transparent transition-all text-left <?php echo $is_sold_out ? 'opacity-40 cursor-not-allowed grayscale' : 'hover:border-accent'; ?>">
                            <?php if($is_sold_out): ?><div class="absolute inset-0 z-10 flex items-center justify-center pointer-events-none"><span class="bg-red-600 text-white text-[10px] font-black px-3 py-1 rounded-lg uppercase tracking-widest shadow-xl rotate-12">Sold Out</span></div><?php endif; ?>
                            <img src="../<?php echo $p['image_path']; ?>" class="w-full aspect-square object-cover rounded-2xl mb-3 <?php echo !$is_sold_out ? 'group-hover:scale-105 transition-transform' : ''; ?>">
                            <p class="text-[9px] font-black uppercase truncate opacity-60"><?php echo $p['name']; ?></p>
                            <p class="text-xl font-display text-accent">₱<?php echo number_format($p['price'], 0); ?></p>
                            <p class="text-[8px] font-bold opacity-40 italic">STOCK: <?php echo $p['stock']; ?></p>
                        </button>
                        <?php endwhile; ?>
                    </div>

                    <div id="panel-services" class="hidden p-6 flex flex-col gap-6 overflow-y-auto custom-scrollbar">
                        <div class="bg-accent/5 border-2 border-accent/20 p-8 rounded-[2rem]">
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                                <div class="space-y-2">
                                    <label class="text-[9px] font-black uppercase opacity-40 ml-2">Service / Provider</label>
                                    <input list="service-list" id="custom-service-name" value="FRESH CUT" class="w-full bg-white dark:bg-black/40 border-2 border-black/5 dark:border-white/5 p-5 rounded-2xl text-[12px] font-bold uppercase outline-none focus:border-accent transition-colors duration-500">
                                    <datalist id="service-list"><option value="FRESH CUT"><option value="HAIR COLOR"><?php $barbers->data_seek(0); while($b = $barbers->fetch_assoc()): ?><option value="SERVICE BY: <?php echo strtoupper($b['name']); ?>"><?php endwhile; ?></datalist>
                                </div>
                                <div class="space-y-2">
                                    <label class="text-[9px] font-black uppercase opacity-40 ml-2">Amount (₱)</label>
                                    <input list="price-list" id="custom-service-price" value="200" class="w-full bg-white dark:bg-black/40 border-2 border-black/5 dark:border-white/5 p-5 rounded-2xl text-2xl font-display text-accent outline-none focus:border-accent transition-colors duration-500">
                                    <datalist id="price-list"><option value="200"><option value="250"><option value="300"><option value="500"></datalist>
                                </div>
                            </div>
                            <button onclick="addCustomService()" class="w-full h-[65px] bg-accent text-black rounded-2xl font-display text-2xl uppercase hover:scale-[1.01] transition-transform shadow-lg shadow-accent/20">Add To Tray</button>
                        </div>
                    </div>
                </div>
            </div>

            <div class="flex-1 flex flex-col min-h-0 animate-fade-in-up anim-delay-100">
                <div class="pos-card flex-1">
                    <div class="p-8 border-b border-black/5 dark:border-white/5 bg-black/[0.02] dark:bg-white/[0.02]">
                        <h3 class="font-display text-4xl uppercase">Order <span class="text-stroke italic">Tray</span></h3>
                    </div>
                    <div id="cart-list" class="flex-1 overflow-y-auto custom-scrollbar p-6 space-y-3"></div>
                    <div class="p-8 bg-[#F9FAFB] dark:bg-[#1A1A1A] border-t-2 border-black/5 dark:border-white/5 space-y-6">
                        <div class="flex justify-between items-end"><span class="font-display text-2xl uppercase">Total Amount</span><span id="grand-total" class="font-display text-5xl text-accent italic">₱0.00</span></div>
                        <div class="space-y-4">
                            <input type="number" id="cash-in" oninput="calcChange()" placeholder="AMOUNT GIVEN..." class="w-full bg-white dark:bg-black/40 border-2 border-black/5 dark:border-white/5 p-5 rounded-2xl text-center font-display text-4xl text-accent outline-none shadow-inner transition-colors duration-500">
                            <div class="flex justify-between items-center px-2"><span class="text-[10px] font-black uppercase opacity-40 tracking-widest">Change Due</span><span id="change-due" class="font-display text-3xl text-red-500">₱0.00</span></div>
                        </div>
                        <button onclick="processFinal()" class="w-full bg-black dark:bg-accent text-white dark:text-black font-display text-3xl py-6 rounded-3xl uppercase tracking-widest hover:scale-[1.02] transition-transform shadow-2xl">Complete Hustle</button>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <div id="receipt-print-area" style="display:none;"></div>

    <div id="overlay" onclick="toggleSidebar()" class="fixed inset-0 bg-black/60 backdrop-blur-sm z-40 hidden transition-opacity duration-300"></div>

    <script>
        let cart = [];
        let grandTotal = 0;

        function updateClock() {
            const now = new Date();
            document.getElementById('realtime-clock').innerText = now.toLocaleString('en-US', { hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: true });
        }
        setInterval(updateClock, 1000);

        function toggleSidebar() { 
            document.getElementById('sidebar').classList.toggle('-translate-x-full');
            document.getElementById('overlay').classList.toggle('hidden');
        }

        function switchMode(mode) {
            document.getElementById('panel-products').classList.toggle('hidden', mode !== 'products');
            document.getElementById('panel-services').classList.toggle('hidden', mode !== 'services');
            document.getElementById('btn-products').className = mode === 'products' ? 'px-6 py-2 rounded-lg text-[10px] font-black uppercase bg-accent text-black' : 'px-6 py-2 rounded-lg text-[10px] font-black uppercase opacity-40';
            document.getElementById('btn-services').className = mode === 'services' ? 'px-6 py-2 rounded-lg text-[10px] font-black uppercase bg-accent text-black' : 'px-6 py-2 rounded-lg text-[10px] font-black uppercase opacity-40';
        }

        async function addItem(item) {
            const currentInCart = cart.filter(x => x.id === item.id).length;
            if (item.stock !== undefined && currentInCart >= item.stock) {
                return Swal.fire({ icon: 'error', title: 'OUT OF STOCK', text: `Only ${item.stock} unit(s) available in total.`, background: '#151515', color: '#fff', confirmButtonColor: '#C6A664', customClass: { popup: 'rounded-[2rem]' } });
            }

            if(item.sizes) {
                const sizeArray = item.sizes.split(',').map(s => s.trim()).filter(s => s !== '');
                
                if(sizeArray.length > 0) {
                    let sizeStockMap = {};

                    let htmlOptions = '<div class="flex flex-col gap-3 w-full mt-4">';
                    sizeArray.forEach((size, idx) => {
                        let sizeName = size;
                        let sizeMaxQty = 999;

                        if (size.includes(':')) {
                            const parts = size.split(':');
                            sizeName = parts[0].trim();
                            sizeMaxQty = parseInt(parts[1].trim()) || 0;
                        }

                        sizeStockMap[sizeName] = sizeMaxQty;

                        htmlOptions += `
                            <label class="flex items-center gap-4 text-left font-body text-base font-semibold px-6 py-4 rounded-2xl bg-white/5 border border-white/10 hover:border-accent cursor-pointer transition-all w-full select-none">
                                <input type="radio" name="swal-custom-size" value="${sizeName}" ${idx === 0 ? 'checked' : ''} class="w-5 h-5 accent-[#C6A664] scale-125 cursor-pointer">
                                <span class="tracking-wider text-white uppercase flex-1">${sizeName}</span>
                                <span class="text-xs font-bold opacity-50 italic">STOCK: ${sizeMaxQty}</span>
                            </label>
                        `;
                    });
                    htmlOptions += '</div>';

                    const { value: selectedSize } = await Swal.fire({
                        title: '<span style="font-family:\'Bebas Neue\'; font-size: 28px; letter-spacing: 2px;">SELECT PRODUCT SIZE</span>',
                        html: htmlOptions,
                        preConfirm: () => {
                            const checkedInput = document.querySelector('input[name="swal-custom-size"]:checked');
                            if (!checkedInput) {
                                Swal.showValidationMessage('You must choose a size to continue!');
                                return false;
                            }
                            return checkedInput.value;
                        },
                        background: '#151515',
                        color: '#fff',
                        confirmButtonText: 'CONFIRM SIZE',
                        confirmButtonColor: '#C6A664',
                        showCancelButton: true,
                        cancelButtonText: 'CANCEL',
                        customClass: {
                            popup: 'rounded-[2.5rem] border-2 border-white/10 shadow-2xl p-6',
                            confirmButton: 'w-full py-4 rounded-2xl font-display text-xl uppercase tracking-widest',
                            cancelButton: 'py-4 rounded-2xl font-display text-sm uppercase opacity-50 bg-transparent hover:bg-white/5'
                        }
                    });

                    if (selectedSize) {
                        const sizeCountInCart = cart.filter(x => x.id === item.id && x.selected_size === selectedSize).length;
                        const maxAllowedForSize = sizeStockMap[selectedSize] !== undefined ? sizeStockMap[selectedSize] : 0;

                        if (sizeCountInCart >= maxAllowedForSize) {
                            return Swal.fire({
                                icon: 'error',
                                title: 'SIZE OUT OF STOCK',
                                html: `Ubos na o kulang ang stock para sa size <b class="text-accent">${selectedSize.toUpperCase()}</b>.<br><small class="opacity-50">(${maxAllowedForSize} unit(s) lang ang available sa bodega.)</small>`,
                                background: '#151515',
                                color: '#fff',
                                confirmButtonColor: '#C6A664',
                                customClass: { popup: 'rounded-[2rem]' }
                            });
                        }

                        item.selected_size = selectedSize;
                    } else {
                        return;
                    }
                } else {
                    item.selected_size = 'N/A';
                }
            } else {
                item.selected_size = 'N/A';
            }

            cart.push(item);
            render();
        }

        function addCustomService() {
            const sName = document.getElementById('custom-service-name').value;
            const sPrice = parseFloat(document.getElementById('custom-service-price').value);
            if(!sName || isNaN(sPrice)) return;
            cart.push({ id: 'C-' + Date.now(), name: sName.toUpperCase(), price: sPrice, selected_size: 'N/A' });
            render();
        }

        function render() {
            const list = document.getElementById('cart-list');
            list.innerHTML = ''; grandTotal = 0;
            cart.forEach((x, i) => {
                grandTotal += x.price;
                const sizeBadge = (x.selected_size && x.selected_size !== 'N/A') ? ` <span class="ml-2 px-2 py-0.5 bg-accent/20 text-accent text-[8px] font-black rounded uppercase border border-accent/30">${x.selected_size}</span>` : '';
                
                list.innerHTML += `<div class="flex justify-between items-center bg-black/5 dark:bg-white/5 p-5 rounded-2xl border border-black/5 dark:border-white/5 transition-colors"><div class="min-w-0"><p class="text-[10px] font-black uppercase truncate tracking-widest flex items-center">${x.name}${sizeBadge}</p><p class="text-accent font-display text-lg">₱${x.price.toLocaleString()}</p></div><button onclick="cart.splice(${i},1);render()" class="text-red-500 hover:scale-110 transition-transform"><i class='bx bx-trash text-xl'></i></button></div>`;
            });
            document.getElementById('grand-total').innerText = "₱" + grandTotal.toLocaleString();
            calcChange();
        }

        function calcChange() {
            const cash = parseFloat(document.getElementById('cash-in').value) || 0;
            const changeValue = cash - grandTotal;
            const display = document.getElementById('change-due');
            display.innerText = "₱" + (changeValue > 0 ? changeValue.toLocaleString() : "0.00");
            if(cash > 0 && cash < grandTotal) display.classList.add('animate-pulse'); else display.classList.remove('animate-pulse');
        }

        async function processFinal() {
            const name = document.getElementById('cust-name').value;
            const cash = parseFloat(document.getElementById('cash-in').value) || 0;

            if(!name) return Swal.fire({ icon: 'error', title: 'MISSING CLIENT NAME', text: 'Please enter the client name.', background: '#151515', color: '#fff', confirmButtonColor: '#C6A664' });
            if(cart.length === 0) return Swal.fire({ icon: 'error', title: 'TRAY IS EMPTY', text: 'Add items before checkout.', background: '#151515', color: '#fff', confirmButtonColor: '#C6A664' });
            if(cash < grandTotal) return Swal.fire({ icon: 'warning', title: 'INSUFFICIENT CASH', html: `Payment is short by <b class="text-red-500">₱${(grandTotal - cash).toLocaleString()}</b>.`, background: '#151515', color: '#fff', confirmButtonColor: '#C6A664' });

            const payload = { client_name: name, total_amount: grandTotal, cash_given: cash, cart: cart };
            try {
                const response = await fetch('staff_pos.php?action=save_hustle', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(payload) });
                const res = await response.json();
                if (res.success) {
                    doPrintPreview(name, cash, grandTotal, cart);
                } else { Swal.fire('Error', res.message, 'error'); }
            } catch (err) { Swal.fire('Error', 'Connection Failed', 'error'); }
        }

        function doPrintPreview(name, cash, total, cartItems) {
            let itemsHtml = '';
            cartItems.forEach(item => {
                const sizeReceiptText = (item.selected_size && item.selected_size !== 'N/A') ? ` [${item.selected_size.toUpperCase()}]` : '';
                itemsHtml += `<div style="display:flex; justify-content:space-between; font-size:11px; margin-bottom:4px; font-weight: bold;">
                                <span>${item.name.toUpperCase()}${sizeReceiptText}</span>
                                <span>₱${item.price.toLocaleString()}</span>
                              </div>`;
            });

            const receiptContent = `
                <div id="preview-box" style="text-align:left; font-family:'Courier Prime', monospace; color:#000; padding:15px; background:#fff; border:1px solid #eee; width: 100%;">
                    <div style="text-align:center; margin-bottom:15px;">
                        <h2 style="font-family:'Bebas Neue'; font-size:32px; margin:0; line-height:1;">HUSTLE FRIENDS</h2>
                        <p style="font-size:9px; margin:0; letter-spacing: 2px;">BARBERSHOP & CO.</p>
                        <p style="margin:5px 0;">--------------------------------</p>
                    </div>
                    <div style="font-size:11px; margin-bottom:12px; line-height: 1.4;">
                        <div style="display:flex; justify-content:space-between;"><span>DATE:</span> <span>${new Date().toLocaleString()}</span></div>
                        <div style="display:flex; justify-content:space-between;"><span>CLIENT:</span> <span style="font-weight:700;">${name.toUpperCase()}</span></div>
                        <div style="display:flex; justify-content:space-between;"><span>STAFF:</span> <span><?php echo strtoupper($username); ?></span></div>
                    </div>
                    <div style="border-bottom:1px dashed #000; margin-bottom:10px; padding-bottom:8px;">${itemsHtml}</div>
                    <div style="font-size:14px; font-weight:bold;">
                        <div style="display:flex; justify-content:space-between; font-size: 18px; margin-bottom: 5px;"><span>TOTAL:</span> <span>₱${total.toLocaleString()}</span></div>
                        <div style="display:flex; justify-content:space-between; font-weight:normal; font-size:11px;"><span>CASH:</span> <span>₱${cash.toLocaleString()}</span></div>
                        <div style="display:flex; justify-content:space-between; font-weight:normal; font-size:11px;"><span>CHANGE:</span> <span>₱${(cash - total).toLocaleString()}</span></div>
                    </div>
                    <div style="text-align:center; margin-top:25px; font-size:9px; opacity: 0.7;"><p>THANK YOU PARA SA HUSTLE!</p><p>HUSTLE FRIENDS CO. ® 2026</p></div>
                </div>
            `;

            Swal.fire({
                title: '<span style="font-family:Bebas Neue; font-size:24px;">Hustle Receipt Preview</span>',
                html: receiptContent,
                showCancelButton: true,
                confirmButtonText: '<i class="bx bx-printer"></i> PRINT',
                cancelButtonText: 'FINISH',
                confirmButtonColor: '#C6A664',
                background: document.documentElement.classList.contains('dark') ? '#151515' : '#fff',
                color: document.documentElement.classList.contains('dark') ? '#fff' : '#000',
                width: '420px',
                customClass: { popup: 'rounded-[2rem]' }
            }).then((result) => {
                if (result.isConfirmed) {
                    const printArea = document.getElementById('receipt-print-area');
                    printArea.innerHTML = document.getElementById('preview-box').innerHTML;
                    window.print();
                    showFinalSuccess();
                } else if (result.dismiss === Swal.DismissReason.cancel) {
                    showFinalSuccess();
                }
            });
        }

        function showFinalSuccess() {
            Swal.fire({
                icon: 'success',
                title: 'HUSTLE COMPLETED!',
                text: 'Transaction saved successfully.',
                background: '#151515',
                color: '#fff',
                confirmButtonColor: '#C6A664',  
                timer: 2000,
                timerProgressBar: true,
                showConfirmButton: false,
                customClass: { popup: 'rounded-[2rem]' }
            }).then(() => {
                window.location.reload();
            });
        }

        function toggleDarkMode() {
            document.documentElement.classList.toggle('dark');
            localStorage.setItem('color-theme', document.documentElement.classList.contains('dark') ? 'dark' : 'light');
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
    </script>
</body>
</html>