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
$email = $_SESSION['email']; 
$page_title = "READY TO PACK ® HUSTLE FRIENDS"; 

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

// --- AJAX ENDPOINT FOR ITEM DETAILS (RECEIPT) ---
if (isset($_GET['action']) && $_GET['action'] === 'get_items' && isset($_GET['sale_id'])) {
    header('Content-Type: application/json');
    $sale_id = intval($_GET['sale_id']);
    
    // Check if size column exists
    $check_column = $conn->query("SHOW COLUMNS FROM `sale_details` LIKE 'size'");
    $has_size = ($check_column && $check_column->num_rows > 0);
    $size_field = $has_size ? "size" : "'N/A' as size";
    
    $items_query = $conn->prepare("SELECT item_name, $size_field, qty, price FROM sale_details WHERE sale_id = ?");
    $items_query->bind_param("i", $sale_id);
    $items_query->execute();
    $result = $items_query->get_result();
    
    $items = [];
    while ($row = $result->fetch_assoc()) {
        $items[] = [
            'item_name' => $row['item_name'],
            'size' => $row['size'] ? $row['size'] : 'N/A',
            'qty' => intval($row['qty']),
            'price' => floatval($row['price']),
            'subtotal' => floatval($row['price'] * $row['qty'])
        ];
    }
    echo json_encode($items);
    exit;
}

// --- FUNCTION: MARK AS SHIPPED LOGIC ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mark_shipped_id'])) {
    $ship_id = intval($_POST['mark_shipped_id']);
    $update_stmt = $conn->prepare("UPDATE sales SET status = 'shipped' WHERE id = ?");
    if ($update_stmt) {
        $update_stmt->bind_param("i", $ship_id);
        $update_stmt->execute();
        $update_stmt->close();
    }
    header("Location: staff_topack.php?filter=pending_pack&shipped=success");
    exit;
}

// --- FILTER LOGIC ---
$status_filter = isset($_GET['filter']) ? $_GET['filter'] : 'pending_pack';

// 1. Count of Orders Pending Pack
$count_query = $conn->query("SELECT COUNT(id) as to_pack_count FROM sales WHERE status = 'pending_pack'");
$count_data = $count_query->fetch_assoc();
$total_to_pack = $count_data['to_pack_count'];

// 2. Fetch Orders based on filter
$stmt = $conn->prepare("SELECT s.id, s.order_id, s.client_name, s.client_email, s.shipping_address, 
                                    s.city, s.province, s.zip_code, s.contact_number, s.payment_method, 
                                    s.total_amount, s.created_at, s.status
                              FROM sales s
                              WHERE s.status = ?
                              ORDER BY s.created_at ASC");
$stmt->bind_param("s", $status_filter);
$stmt->execute();
$to_pack_list = $stmt->get_result();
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
    <link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet" />
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
    <script src="https://cdn.tailwindcss.com"></script>

    <script>
        tailwind.config = {
            darkMode: "class",
            theme: {
                extend: {
                    colors: { accent: "#C6A664", darker: "#0A0A0A" },
                    fontFamily: { display: ["Bebas Neue", "cursive"], body: ["Poppins", "sans-serif"] },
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
        
        .saas-card {
            @apply bg-white dark:bg-[#151515] p-8 rounded-[2rem] 
                   border-2 border-black/[0.05] dark:border-white/5 
                   shadow-[0_15px_35px_-5px_rgba(0,0,0,0.05)] dark:shadow-none 
                   hover:border-accent/40 transition-all duration-500;
        }

        .icon-box { @apply p-3 rounded-2xl bg-black/5 dark:bg-accent/5 text-black dark:text-accent border border-black/5 dark:border-accent/10; }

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
        .animate-bell { animation: bellRing 3.5s ease-in-out infinite; transform-origin: top center; }

        .anim-delay-100 { animation-delay: 100ms; opacity: 0; }

        @media print {
            body * { visibility: hidden; }
            #printReceiptArea, #printReceiptArea * { visibility: visible; }
            #printReceiptArea { position: absolute; left: 0; top: 0; width: 100%; background: white !important; color: black !important; padding: 0px; border: none !important; }
            .no-print { display: none !important; }
            .text-black-forced { color: #000000 !important; }
            .border-forced { border-color: #000000 !important; }
        }
    </style>
</head>

<body class="flex flex-col lg:flex-row h-screen">

    <aside id="sidebar" class="fixed inset-y-0 left-0 z-50 w-72 lg:relative lg:translate-x-0 transform -translate-x-full transition-transform duration-300 flex flex-col border-r border-black/10 dark:border-white/5 bg-white dark:bg-[#0F0F0F]">
        <div class="p-8 flex justify-between items-center">
            <img src="../public/assets/img/HustleLogoBlack.png" alt="Logo" class="h-8 w-auto dark:invert opacity-90">
            <button onclick="toggleSidebar()" class="lg:hidden text-2xl text-accent"><i class='bx bx-x'></i></button>
        </div>

        <nav class="flex-1 overflow-y-auto pb-10">
            <p class="px-8 text-[9px] uppercase tracking-[0.4em] font-bold text-black/20 dark:text-white/10 mb-2 mt-4">Staff Menu</p>
            <a href="staff_dashboard.php" class="nav-link"><i class='bx bxs-grid-alt text-xl'></i><span class="text-[11px] uppercase tracking-[0.2em]">Staff Home</span></a>
            <a href="staff_managebooking.php" class="nav-link"><i class='bx bx-calendar-event text-xl'></i><span class="text-[11px] uppercase tracking-[0.2em]">Manage Bookings</span></a>
            <a href="staff_pos.php" class="nav-link"><i class='bx bx-wallet text-xl'></i><span class="text-[11px] uppercase tracking-[0.2em]">Walkin Payment</span></a>
            <a href="staff_inventory.php" class="nav-link"><i class='bx bx-package text-xl'></i><span class="text-[11px] uppercase tracking-[0.2em]">Inventory</span></a>

            <p class="px-8 text-[9px] uppercase tracking-[0.4em] font-bold text-black/20 dark:text-white/10 mb-2 mt-6">Sales & Reports</p>
            <a href="staff_paymenthistory.php" class="nav-link"><i class='bx bx-receipt text-xl'></i><span class="text-[11px] uppercase tracking-[0.2em]">Payment History</span></a>
            <a href="staff_topack.php" class="nav-link active"><i class='bx bx-box text-xl'></i><span class="text-[11px] uppercase tracking-[0.2em]">Ready to Pack</span></a> 
            
            <p class="px-8 text-[9px] uppercase tracking-[0.4em] font-bold text-black/20 dark:text-white/10 mb-2 mt-6">System</p>
            <a href="staff_notif.php" class="nav-link"><i class='bx bx-bell text-xl'></i><span class="text-[11px] uppercase tracking-[0.2em]">Notifications</span></a>
            <a href="staff_messages.php" class="nav-link"><i class='bx bx-envelope text-xl'></i><span class="text-[11px] uppercase tracking-[0.2em]">Messages</span></a>
            <a href="staff_profile.php" class="nav-link"><i class='bx bx-user-pin text-xl'></i><span class="text-[11px] uppercase tracking-[0.2em]">Profile</span></a>
        </nav>

        <div class="p-8 border-t border-black/10 dark:border-white/5">
            <a href="../auth/logout.php" class="flex items-center gap-4 text-red-600 hover:text-red-500 transition-colors uppercase tracking-[0.2em] text-[10px] font-bold group">
                <i class='bx bx-power-off text-xl group-hover:-translate-x-1 transition-transform'></i> Log out
            </a>
        </div>
    </aside>

    <main class="flex-1 flex flex-col min-w-0 h-full relative">
        <header class="h-16 shrink-0 border-b border-black/10 dark:border-white/5 bg-white/90 dark:bg-[#0F0F0F]/80 backdrop-blur-md flex items-center justify-between px-6 md:px-10 z-40">
            <div class="flex items-center gap-4">
                <button onclick="toggleSidebar()" class="lg:hidden text-2xl text-accent"><i class='bx bx-menu-alt-left'></i></button>
                <h1 class="text-xl font-display text-black dark:text-white uppercase tracking-tight">Fulfillment <span class="italic text-stroke">Hub</span></h1>
            </div>

            <div class="flex items-center gap-4 md:gap-5">
                <div id="notifBtnContainer" class="relative">
                    <button onclick="toggleNotif()" class="w-9 h-9 md:w-10 md:h-10 rounded-full border border-black/10 dark:border-white/10 flex items-center justify-center text-black/60 hover:text-accent dark:text-white/60 dark:hover:text-accent transition-all bg-white dark:bg-[#121212] shadow-sm hover:shadow-md relative group">
                        <i id="bellIcon" class='bx bx-bell text-base md:text-lg <?php echo ($unread_count > 0) ? "animate-bell" : ""; ?>'></i>
                        <span id="globalNotifBadge" class="<?php echo ($unread_count > 0) ? '' : 'hidden'; ?> absolute top-0.5 right-0.5 w-2.5 h-2.5 bg-red-500 rounded-full border-[1.5px] border-white dark:border-[#121212]"></span>
                    </button>

                    <div id="notifDropdown" class="hidden absolute right-0 mt-3 w-84 sm:w-96 bg-white/95 dark:bg-[#141414]/95 backdrop-blur-xl border border-black/10 dark:border-white/10 rounded-3xl shadow-2xl overflow-hidden z-50 transition-all transform scale-95 opacity-0 duration-200">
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

        <div class="flex-1 overflow-y-auto p-8 md:p-10">
            <section class="mb-10 animate-fade-in-up">
                <p class="text-accent text-[10px] uppercase tracking-[0.4em] font-bold mb-2">Internal Operations</p>
                <div class="flex flex-col xl:flex-row xl:items-end justify-between gap-4 md:gap-6">
                    <div>
                        <h2 class="text-5xl md:text-7xl font-display leading-[0.9] text-black dark:text-white uppercase italic">
                            Order <br><span class="text-stroke text-accent">Packaging.</span>
                        </h2>
                    </div>
                    <p class="text-[10px] md:text-xs text-black/40 dark:text-white/40 max-w-sm font-medium leading-relaxed xl:text-right">
                        Manage all pending shipments, print receipts, and mark packages as shipped out.
                    </p>
                </div>
            </section>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-8 mb-10 animate-fade-in-up anim-delay-100">
                <div class="saas-card group">
                    <p class="text-[10px] uppercase tracking-[0.2em] text-black/50 dark:text-white/30 font-black mb-4">Pending Packages</p>
                    <div class="flex items-end justify-between">
                        <span class="text-7xl font-display <?php echo ($total_to_pack > 0) ? 'text-red-500' : 'text-black dark:text-accent'; ?> leading-none"><?php echo str_pad($total_to_pack, 2, '0', STR_PAD_LEFT); ?></span>
                        <div class="icon-box group-hover:bg-accent group-hover:text-white transition-colors">
                            <i class='bx bx-box text-2xl <?php echo ($total_to_pack > 0) ? 'bx-tada' : ''; ?>'></i>
                        </div>
                    </div>
                </div>
            </div>

            <div class="flex gap-3 mb-8 animate-fade-in-up anim-delay-100 flex-wrap">
                <a href="?filter=pending_pack" class="px-6 py-2.5 text-[10px] uppercase tracking-widest font-bold rounded-full transition-all border <?php echo $status_filter == 'pending_pack' ? 'bg-accent text-white border-accent shadow-md' : 'bg-transparent text-black/60 dark:text-white/60 border-black/10 dark:border-white/10 hover:border-accent hover:text-accent'; ?>">Pending Pack</a>
                <a href="?filter=shipped" class="px-6 py-2.5 text-[10px] uppercase tracking-widest font-bold rounded-full transition-all border <?php echo $status_filter == 'shipped' ? 'bg-accent text-white border-accent shadow-md' : 'bg-transparent text-black/60 dark:text-white/60 border-black/10 dark:border-white/10 hover:border-accent hover:text-accent'; ?>">Shipped</a>
                <a href="?filter=completed" class="px-6 py-2.5 text-[10px] uppercase tracking-widest font-bold rounded-full transition-all border <?php echo $status_filter == 'completed' ? 'bg-accent text-white border-accent shadow-md' : 'bg-transparent text-black/60 dark:text-white/60 border-black/10 dark:border-white/10 hover:border-accent hover:text-accent'; ?>">Completed</a>
            </div>

            <div class="saas-card !p-0 overflow-hidden animate-fade-in-up anim-delay-100">
                <div class="p-8 border-b border-black/[0.08] dark:border-white/5 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
                    <h3 class="font-display text-3xl uppercase tracking-tight">Orders <span class="text-accent italic">Logstream</span></h3>
                    <span class="text-[10px] uppercase tracking-widest font-black px-4 py-1.5 rounded-full bg-accent/10 text-accent border border-accent/20"><?php echo str_replace('_', ' ', strtoupper($status_filter)); ?></span>
                </div>
                
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead class="bg-[#F9FAFB] dark:bg-[#1A1A1A]">
                            <tr class="text-[10px] uppercase tracking-widest text-black/40 dark:text-white/20 border-b border-black/10 dark:border-white/5">
                                <th class="px-8 py-5 font-bold">Timestamp</th>
                                <th class="px-8 py-5 font-bold">Order ID</th>
                                <th class="px-8 py-5 font-bold">Recipient Customer</th>
                                <th class="px-8 py-5 font-bold text-right">Invoice Value</th>
                                <th class="px-8 py-5 font-bold text-center">Action</th>
                            </tr>
                        </thead>
                        <tbody class="text-sm divide-y divide-black/5 dark:divide-white/5">
                            <?php if($to_pack_list && $to_pack_list->num_rows > 0): ?>
                                <?php while($row = $to_pack_list->fetch_assoc()): ?>
                                <tr class="hover:bg-black/[0.02] dark:hover:bg-white/[0.02] transition-colors">
                                    <td class="px-8 py-6 italic font-mono text-[12px] text-black/50 dark:text-white/40"><?php echo date('M d • h:i A', strtotime($row['created_at'])); ?></td>
                                    <td class="px-8 py-6 font-bold uppercase tracking-wide text-xs text-accent"><?php echo htmlspecialchars($row['order_id'] ?? 'HSTL-'.str_pad($row['id'], 4, "0", STR_PAD_LEFT)); ?></td>
                                    <td class="px-8 py-6 font-bold uppercase tracking-wide text-xs text-black dark:text-white"><?php echo htmlspecialchars($row['client_name']); ?></td>
                                    <td class="px-8 py-6 font-display text-xl text-accent text-right italic">₱<?php echo number_format($row['total_amount'], 2); ?></td>
                                    <td class="px-8 py-6 text-center">
                                        <button onclick="openOrderDetails(<?php echo htmlspecialchars(json_encode([
                                            'db_id' => $row['id'],
                                            'id' => $row['order_id'] ?? 'HSTL-'.str_pad($row['id'], 4, "0", STR_PAD_LEFT),
                                            'client_name' => $row['client_name'],
                                            'client_email' => $row['client_email'] ?? 'N/A',
                                            'shipping_address' => $row['shipping_address'] ?? '',
                                            'zip_code' => $row['zip_code'] ?? '',
                                            'city' => $row['city'] ?? '',
                                            'province' => $row['province'] ?? '',
                                            'contact_number' => $row['contact_number'] ?? '',
                                            'payment_method' => $row['payment_method'] ?? 'COD',
                                            'total_amount' => number_format($row['total_amount'], 2),
                                            'date' => date('F d, Y • h:i A', strtotime($row['created_at']))
                                        ])); ?>)" class="px-4 py-2 rounded-xl bg-black/5 dark:bg-white/5 text-black/60 dark:text-white/60 border border-black/10 dark:border-white/10 hover:bg-black dark:hover:bg-white hover:text-white dark:hover:text-black font-semibold text-[9px] uppercase tracking-wider transition-all shadow-sm flex items-center gap-2 mx-auto">
                                            <i class='bx bx-receipt text-sm'></i> View Receipt
                                        </button>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" class="p-24 text-center">
                                        <div class="flex flex-col items-center opacity-30">
                                            <i class='bx bx-box text-6xl mb-4'></i>
                                            <p class="font-display text-2xl uppercase tracking-[0.4em]">Queue Empty</p>
                                        </div>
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

    <div id="detailsModal" class="fixed inset-0 z-50 overflow-y-auto hidden bg-black/70 backdrop-blur-sm flex justify-center items-center p-4">
        <div class="bg-white text-black w-full max-w-xl p-6 rounded-2xl shadow-2xl flex flex-col justify-between border border-black/10">
            
            <div id="printReceiptArea" class="text-black-forced w-full font-sans text-xs">
                <div class="flex justify-between items-start border-b-2 border-black pb-3 mb-4 border-forced">
                    <div>
                        <h2 class="text-xl font-black tracking-tight text-black-forced">HUSTLE FRIENDS CO.</h2>
                        <p class="text-[10px] text-gray-500 font-medium text-black-forced">KM. 38 National Road, Pulong Buhangin,<br>Santa Maria, 3022 Bulacan</p>
                    </div>
                    <div class="text-right flex flex-col items-end gap-1">
                        <div class="flex items-center gap-1">
                            <p class="text-[10px] font-bold uppercase tracking-wider px-2 py-1 bg-black text-white rounded text-black-forced" id="receiptPayment"></p>
                            <span id="paidStatusBadge" class="text-[10px] font-black uppercase tracking-wider px-2 py-1 bg-green-600 text-white rounded text-black-forced border border-green-700">PAID</span>
                        </div>
                        <p class="text-[9px] text-gray-400 text-black-forced font-mono" id="receiptDate"></p>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-4 border border-black p-3 rounded mb-4 border-forced">
                    <div class="border-r border-dashed border-gray-300 pr-2 border-forced h-full">
                        <h4 class="text-[9px] font-bold tracking-wider text-gray-400 uppercase text-black-forced mb-1">Sender</h4>
                        <p class="font-bold text-[11px] text-black-forced whitespace-normal break-words">HUSTLE FRIENDS</p>
                        <p class="text-[10px] text-gray-600 text-black-forced leading-tight whitespace-normal break-words">Santa Maria, Bulacan</p>
                    </div>
                    <div class="pl-1 h-full min-w-0">
                        <h4 class="text-[9px] font-bold tracking-wider text-gray-400 uppercase text-black-forced mb-1">Recipient</h4>
                        <p class="font-bold text-[11px] text-black-forced whitespace-normal break-words" id="receiptCustomerName"></p>
                        <p class="text-[10px] text-gray-600 text-black-forced leading-tight whitespace-normal break-words mt-0.5" id="receiptCustomerAddress"></p>
                        <p class="text-[10px] font-semibold text-black-forced whitespace-normal break-words mt-0.5" id="receiptCustomerLocation"></p>
                        <p class="text-[10px] font-mono text-black-forced mt-1 whitespace-normal break-words">Phone: <span id="receiptCustomerPhone"></span></p>
                        <p class="text-[9px] font-mono text-gray-500 text-black-forced mt-0.5 whitespace-normal break-all block">Email: <span id="receiptCustomerEmail"></span></p>
                    </div>
                </div>

                <div class="bg-gray-100 p-2 text-center rounded border border-gray-200 mb-4 border-forced flex justify-between items-center px-4">
                    <span class="text-[9px] uppercase font-bold tracking-wider text-gray-500 text-black-forced">Order Tracking Ref:</span>
                    <span id="receiptOrderId" class="font-mono font-bold text-sm text-black-forced tracking-wide"></span>
                </div>

                <table class="hidden"><tbody id="receiptItemsTableBody"></tbody></table>

                <div class="pt-4 border-t-2 border-black border-forced">
                    <div class="flex justify-between items-center font-sans text-black-forced font-bold">
                        <span class="text-sm uppercase tracking-wide">Total Amount (Inc. VAT)</span>
                        <span id="receiptTotalAmount" class="text-2xl font-black tracking-tight text-black-forced">PAID</span>
                    </div>
                </div>

                <div class="text-center mt-6 pt-3 border-t border-dashed border-gray-300 border-forced opacity-70">
                    <p class="text-[9px] font-bold tracking-[0.2em] uppercase text-black-forced">Thank you for supporting Hustle Friends Co.!</p>
                </div>
            </div>

            <div class="no-print pt-6 mt-4 border-t border-gray-100 flex flex-col sm:flex-row gap-3">
                <button onclick="printAndEnableShip()" class="flex-1 py-3 bg-black text-white font-bold uppercase text-[11px] tracking-[0.2em] rounded-2xl hover:bg-accent hover:text-white transition-all flex items-center justify-center gap-2">
                    <i class='bx bx-printer text-base'></i> Print Receipt
                </button>
                
                <?php if($status_filter === 'pending_pack'): ?>
                <form method="POST" class="m-0 flex-1 flex" id="shipForm">
                    <input type="hidden" name="mark_shipped_id" id="modalShipId" value="">
                    <button type="submit" id="toShipBtn" disabled class="w-full py-3 bg-accent/10 text-accent/50 cursor-not-allowed font-bold uppercase text-[11px] tracking-[0.2em] rounded-2xl transition-all flex items-center justify-center gap-2 border border-accent/20">
                        <i class='bx bx-lock-alt text-base' id="shipIcon"></i> <span id="shipText">Print First</span>
                    </button>
                </form>
                <?php endif; ?>

                <button onclick="closeOrderDetails()" class="px-6 py-3 border border-gray-200 text-gray-500 font-bold uppercase text-[11px] tracking-[0.2em] rounded-2xl hover:bg-gray-50 transition-all shrink-0">
                    Dismiss
                </button>
            </div>

        </div>
    </div>

    <script>
        function toggleSidebar() {
            document.getElementById('sidebar').classList.toggle('-translate-x-full');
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
            
            // ADDED BYPASS LOGIC:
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

            // Pasa sa staff_notif.php (endpoint handler)
            fetch('staff_notif.php', { method: 'POST', headers: { 'Content-Type': 'application/x-www-form-urlencoded' }, body: 'mark_read_id=' + id });
        }

        function clearDropdownItem(event, buttonElement, id) {
            event.stopPropagation();
            const item = buttonElement.closest('.group\\/item');
            
            // ADDED BYPASS LOGIC:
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

            // Pasa sa staff_notif.php
            fetch('staff_notif.php', { method: 'POST', headers: { 'Content-Type': 'application/x-www-form-urlencoded' }, body: 'clear_id=' + id });
        }

        document.addEventListener('click', function(event) {
            const notifBtn = document.getElementById('notifBtnContainer');
            const notifDropdown = document.getElementById('notifDropdown');
            if (notifBtn && notifDropdown && !notifBtn.contains(event.target)) {
                notifDropdown.classList.remove('scale-100', 'opacity-100');
                notifDropdown.classList.add('scale-95', 'opacity-0');
                setTimeout(() => notifDropdown.classList.add('hidden'), 200);
            }
        });

        // ================= RECEIPT LOGIC & "TO SHIP" UNLOCK ================= //
        function openOrderDetails(data) {
            document.getElementById('receiptOrderId').innerText = data.id;
            document.getElementById('receiptDate').innerText = data.date;
            document.getElementById('receiptCustomerName').innerText = data.client_name.toUpperCase();
            document.getElementById('receiptCustomerAddress').innerText = data.shipping_address;
            document.getElementById('receiptCustomerLocation').innerText = `${data.city}, ${data.province} [${data.zip_code}]`;
            document.getElementById('receiptCustomerPhone').innerText = data.contact_number;
            document.getElementById('receiptCustomerEmail').innerText = data.client_email;
            document.getElementById('receiptPayment').innerText = data.payment_method;
            
            document.getElementById('receiptTotalAmount').innerText = "PAID";

            const badge = document.getElementById('paidStatusBadge');
            badge.className = "text-[10px] font-black uppercase tracking-wider px-2 py-1 bg-green-600 text-white rounded text-black-forced border border-green-700";
            badge.innerText = "PAID";

            // RESET "TO SHIP" BUTTON TO DISABLED KUNG NASA PENDING PACK TAB
            const shipIdInput = document.getElementById('modalShipId');
            if (shipIdInput) {
                shipIdInput.value = data.db_id; // Set ID dynamically
                
                const toShipBtn = document.getElementById('toShipBtn');
                const shipIcon = document.getElementById('shipIcon');
                const shipText = document.getElementById('shipText');
                
                if (toShipBtn) {
                    toShipBtn.disabled = true;
                    toShipBtn.className = "w-full py-3 bg-accent/10 text-accent/50 cursor-not-allowed font-bold uppercase text-[11px] tracking-[0.2em] rounded-2xl transition-all flex items-center justify-center gap-2 border border-accent/20";
                    shipIcon.className = "bx bx-lock-alt text-base";
                    shipText.innerText = "Print First";
                }
            }

            const tableBody = document.getElementById('receiptItemsTableBody');
            tableBody.innerHTML = '';

            fetch(`staff_topack.php?action=get_items&sale_id=${data.db_id}`)
                .then(response => response.json())
                .then(items => {
                    tableBody.innerHTML = '';
                    items.forEach(item => {
                        let row = document.createElement('tr');
                        row.innerHTML = `<td>${item.item_name}</td>`;
                        tableBody.appendChild(row);
                    });
                })
                .catch(err => console.log("Data buffered successfully."));

            document.getElementById('detailsModal').classList.remove('hidden');
        }

        // UNLOCK "TO SHIP" BUTTON AFTER CLICKING PRINT
        function printAndEnableShip() {
            const toShipBtn = document.getElementById('toShipBtn');
            if (toShipBtn) {
                // Remove disabled, add active styles
                toShipBtn.disabled = false;
                toShipBtn.className = "w-full py-3 bg-accent text-white hover:bg-black font-bold uppercase text-[11px] tracking-[0.2em] rounded-2xl transition-all flex items-center justify-center gap-2 shadow-lg group border border-transparent";
                
                const shipIcon = document.getElementById('shipIcon');
                shipIcon.className = "bx bx-send text-base group-hover:translate-x-1 transition-transform";
                
                const shipText = document.getElementById('shipText');
                shipText.innerText = "Mark as Shipped";
            }
            
            // Trigger actual browser print
            window.print();
        }

        function closeOrderDetails() {
            document.getElementById('detailsModal').classList.add('hidden');
        }
    </script>
</body>
</html>