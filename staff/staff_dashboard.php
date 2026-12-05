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
$page_title = "STAFF PANEL ® HUSTLE FRIENDS"; 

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
// ========================================================================

// 1. Kabuuang Benta at Transaksyon Ngayong Araw (CURDATE)
$today_kpi_query = $conn->query("SELECT 
                                    IFNULL(SUM(total_amount), 0) as revenue,
                                    COUNT(id) as total_tx
                                 FROM sales 
                                 WHERE DATE(created_at) = CURDATE()");
$kpi = $today_kpi_query->fetch_assoc();

$today_revenue = $kpi['revenue'];
$today_transactions = $kpi['total_tx'];

// [BAGONG FUNCTION] Query para makuha ang count ng orders na kailangan i-pack
$pending_pack_query = $conn->query("SELECT COUNT(id) as to_pack FROM sales WHERE status = 'pending_pack'");
$pending_pack_data = $pending_pack_query->fetch_assoc();
$pending_pack_count = $pending_pack_data['to_pack'];

// 2. Paghihiwalay ng Kita: Products vs Services Ngayong Araw
$breakdown_query = $conn->query("SELECT 
    IFNULL(SUM(CASE WHEN sd.item_name LIKE '%CUT%' OR sd.item_name LIKE '%COLOR%' OR sd.item_name LIKE 'SERVICE%' THEN sd.price ELSE 0 END), 0) as service_sales,
    IFNULL(SUM(CASE WHEN sd.item_name NOT LIKE '%CUT%' AND sd.item_name NOT LIKE '%COLOR%' AND sd.item_name NOT LIKE 'SERVICE%' THEN sd.price ELSE 0 END), 0) as product_sales
 FROM sale_details sd
 INNER JOIN sales s ON sd.sale_id = s.id
 WHERE DATE(s.created_at) = CURDATE()");
$breakdown = $breakdown_query->fetch_assoc();

$service_sales = $breakdown['service_sales'];
$product_sales = $breakdown['product_sales'];

// 3. Hourly Sales Trend Line Matrix Loader
$hourly_trend = [];
for($h = 8; $h <= 20; $h++) { $hourly_trend[$h] = 0; } 

$hourly_query = $conn->query("SELECT HOUR(created_at) as hr, SUM(total_amount) as amnt 
                             FROM sales 
                             WHERE DATE(created_at) = CURDATE() 
                             GROUP BY HOUR(created_at)");
if($hourly_query) {
    while($h_row = $hourly_query->fetch_assoc()) {
        $hour_int = (int)$h_row['hr'];
        if($hour_int >= 8 && $hour_int <= 20) {
            $hourly_trend[$hour_int] = (float)$h_row['amnt'];
        }
    }
}

// 4. Kasalukuyang Listahan ng mga Transaksyon Ngayong Araw
$check_column = $conn->query("SHOW COLUMNS FROM `sale_details` LIKE 'size'");
$has_size_column = ($check_column && $check_column->num_rows > 0);
$size_select = $has_size_column ? "COALESCE(sd.size, 'N/A')" : "'N/A'";

$today_sales_list = $conn->query("SELECT s.id, s.client_name, s.total_amount, s.created_at,
                                     GROUP_CONCAT(CONCAT(sd.item_name, ' [', $size_select, ']') SEPARATOR ', ') as items_summary
                                  FROM sales s
                                  LEFT JOIN sale_details sd ON s.id = sd.sale_id
                                  WHERE DATE(s.created_at) = CURDATE()
                                  GROUP BY s.id
                                  ORDER BY s.created_at DESC");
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
    <link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Poppins:wght@300;400;600;700;800&display=swap" rel="stylesheet" />
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
    
    <script src="https://cdn.tailwindcss.com"></script> 
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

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

        .icon-box {
            @apply p-3 rounded-2xl bg-black/5 dark:bg-accent/5 text-black dark:text-accent border border-black/5 dark:border-accent/10;
        }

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
            <a href="staff_dashboard.php" class="nav-link active"><i class='bx bxs-grid-alt text-xl'></i><span class="text-[11px] uppercase tracking-[0.2em]">Staff Home</span></a>
            <a href="staff_managebooking.php" class="nav-link"><i class='bx bx-calendar-event text-xl'></i><span class="text-[11px] uppercase tracking-[0.2em]">Manage Bookings</span></a>
            <a href="staff_pos.php" class="nav-link"><i class='bx bx-wallet text-xl'></i><span class="text-[11px] uppercase tracking-[0.2em]">Walkin Payment</span></a>
            <a href="staff_inventory.php" class="nav-link"><i class='bx bx-package text-xl'></i><span class="text-[11px] uppercase tracking-[0.2em]">Inventory</span></a>

            <p class="px-8 text-[9px] uppercase tracking-[0.4em] font-bold text-black/20 dark:text-white/10 mb-2 mt-6">Sales & Reports</p>
            <a href="staff_paymenthistory.php" class="nav-link"><i class='bx bx-receipt text-xl'></i><span class="text-[11px] uppercase tracking-[0.2em]">Payment History</span></a>
            <a href="staff_topack.php" class="nav-link"><i class='bx bx-box text-xl'></i><span class="text-[11px] uppercase tracking-[0.2em]">Ready to Pack</span></a> 
            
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
                <h1 class="text-xl font-display text-black dark:text-white uppercase tracking-tight">Staff <span class="italic text-stroke">Terminal</span></h1>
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
                <p class="text-accent text-[10px] uppercase tracking-[0.4em] font-bold mb-2">Internal Access Only</p> 
                <div class="flex flex-col xl:flex-row xl:items-end justify-between gap-4 md:gap-6">
                    <div>
                        <h2 class="text-5xl md:text-7xl font-display leading-[0.9] text-black dark:text-white uppercase">
                            Ready to, <br><span class="text-stroke text-accent italic">Hustle <?php echo $username; ?>?</span>
                        </h2> 
                    </div>
                    <p class="text-[10px] md:text-xs text-black/40 dark:text-white/40 max-w-sm font-medium leading-relaxed xl:text-right">
                        Review your daily transactions, hourly sales velocity, and packaging matrix.
                    </p>
                </div>
            </section>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-8 mb-10 animate-fade-in-up anim-delay-100">
                <div class="saas-card group">
                    <p class="text-[10px] uppercase tracking-[0.2em] text-black/50 dark:text-white/30 font-black mb-4">Today's Revenue</p> <div class="flex items-end justify-between">
                        <span class="text-5xl font-display text-black dark:text-accent leading-none">₱ <?php echo number_format($today_revenue, 2); ?></span>
                        <div class="icon-box group-hover:bg-accent group-hover:text-white transition-colors">
                            <i class='bx bx-trending-up text-2xl'></i> </div>
                    </div>
                </div>

                <div class="saas-card group">
                    <p class="text-[10px] uppercase tracking-[0.2em] text-black/50 dark:text-white/30 font-black mb-4">Transactions Count</p> <div class="flex items-end justify-between">
                        <span class="text-7xl font-display text-black dark:text-accent leading-none"><?php echo str_pad($today_transactions, 2, '0', STR_PAD_LEFT); ?></span>
                        <div class="icon-box group-hover:bg-accent group-hover:text-white transition-colors">
                            <i class='bx bx-task text-2xl'></i> </div>
                    </div>
                </div>

                <a href="staff_topack.php" class="saas-card group block hover:scale-[1.02] transition-transform">
                    <p class="text-[10px] uppercase tracking-[0.2em] text-black/50 dark:text-white/30 font-black mb-4">Orders to Pack</p> 
                    <div class="flex items-end justify-between">
                        <span class="text-7xl font-display <?php echo ($pending_pack_count > 0) ? 'text-red-500' : 'text-black dark:text-accent'; ?> leading-none">
                            <?php echo str_pad($pending_pack_count, 2, '0', STR_PAD_LEFT); ?>
                        </span> 
                        <div class="icon-box group-hover:bg-accent group-hover:text-white transition-colors">
                            <i class='bx bx-bell <?php echo ($pending_pack_count > 0) ? 'bx-tada' : ''; ?> text-2xl'></i> 
                        </div>
                    </div>
                </a>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-8 mb-10 animate-fade-in-up anim-delay-100">
                <div class="saas-card lg:col-span-2">
                    <div class="mb-4">
                        <h4 class="font-display text-xl uppercase tracking-wider text-black dark:text-white">Hourly Sales <span class="text-accent italic">Velocity</span></h4>
                        <p class="text-[10px] text-black/40 dark:text-white/40">Today's collection curve timeline from 8 AM to 8 PM</p>
                    </div>
                    <div class="relative w-full h-64">
                        <canvas id="hourlySalesChart"></canvas>
                    </div>
                </div>

                <div class="saas-card">
                    <div class="mb-4">
                        <h4 class="font-display text-xl uppercase tracking-wider text-black dark:text-white">Category <span class="text-accent italic">Distribution</span></h4>
                        <p class="text-[10px] text-black/40 dark:text-white/40">Comparison ratio between services and products</p>
                    </div>
                    <div class="relative w-full h-56 flex items-center justify-center">
                        <canvas id="categoryShareChart"></canvas>
                    </div>
                    <div class="flex justify-center gap-6 mt-2 text-[10px] uppercase tracking-wider font-bold">
                        <div class="flex items-center gap-2"><span class="w-3 h-3 rounded-full bg-[#C6A664]"></span> Services</div>
                        <div class="flex items-center gap-2"><span class="w-3 h-3 rounded-full bg-[#1A1A1A] dark:bg-white/20"></span> Products</div>
                    </div>
                </div>
            </div>

            <div class="saas-card !p-0 overflow-hidden animate-fade-in-up anim-delay-100">
                <div class="p-8 border-b border-black/[0.08] dark:border-white/5 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
                    <h3 class="font-display text-3xl uppercase tracking-tight">Today's <span class="text-accent italic">Logstream</span></h3> 
                    <span class="text-[10px] uppercase tracking-widest font-black px-4 py-1.5 rounded-full bg-accent/10 text-accent border border-accent/20">REALTIME DISPATCH</span>
                </div>
                
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead class="bg-[#F9FAFB] dark:bg-[#1A1A1A]"> 
                            <tr class="text-[10px] uppercase tracking-widest text-black/40 dark:text-white/20 border-b border-black/10 dark:border-white/5"> 
                                <th class="px-8 py-5 font-bold">Time Frame</th> 
                                <th class="px-8 py-5 font-bold">Client Matrix</th>
                                <th class="px-8 py-5 font-bold">Acquired Inventory / Items</th>
                                <th class="px-8 py-5 font-bold text-right">Grand Total</th>
                            </tr>
                        </thead>
                        <tbody class="text-sm divide-y divide-black/5 dark:divide-white/5"> 
                            <?php if($today_sales_list && $today_sales_list->num_rows > 0): ?>
                                <?php while($row = $today_sales_list->fetch_assoc()): ?>
                                <tr class="hover:bg-black/[0.02] transition-colors">
                                    <td class="px-8 py-6 italic font-mono text-[12px] text-black/50 dark:text-white/40">
                                        <?php echo date('h:i A', strtotime($row['created_at'])); ?>
                                    </td>
                                    <td class="px-8 py-6 font-bold uppercase tracking-wide text-xs">
                                        <?php echo htmlspecialchars($row['client_name']); ?>
                                    </td>
                                    <td class="px-8 py-6 max-w-xs truncate text-[11px] uppercase tracking-wider text-black/60 dark:text-white/50">
                                        <?php echo htmlspecialchars($row['items_summary']); ?>
                                    </td>
                                    <td class="px-8 py-6 font-display text-xl text-accent text-right italic">
                                        ₱<?php echo number_format($row['total_amount'], 2); ?>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                            <tr>
                                <td colspan="4" class="p-24 text-center">
                                    <p class="font-display text-2xl opacity-10 uppercase tracking-[0.4em]">No Invoices Discovered Today</p>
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
    
    <script>
        // Global Chart Instance Holders
        let lineChart, doughnutChart;

        function getChartColors() {
            const isDark = document.documentElement.classList.contains('dark');
            return {
                grid: isDark ? 'rgba(255, 255, 255, 0.04)' : 'rgba(0, 0, 0, 0.03)',
                label: isDark ? '#666' : '#999',
                productBg: isDark ? 'rgba(255, 255, 255, 0.08)' : '#1A1A1A'
            };
        }

        const colors = getChartColors();

        // 1. LINE CHART INITIALIZATION
        const hourlyCtx = document.getElementById('hourlySalesChart').getContext('2d');
        lineChart = new Chart(hourlyCtx, {
            type: 'line',
            data: {
                labels: ['8AM', '9AM', '10AM', '11AM', '12PM', '1PM', '2PM', '3PM', '4PM', '5PM', '6PM', '7PM', '8PM'],
                datasets: [{
                    label: 'Sales Vol (₱)',
                    data: [
                        <?php echo implode(',', [
                            $hourly_trend[8], $hourly_trend[9], $hourly_trend[10], $hourly_trend[11],
                            $hourly_trend[12], $hourly_trend[13], $hourly_trend[14], $hourly_trend[15],
                            $hourly_trend[16], $hourly_trend[17], $hourly_trend[18], $hourly_trend[19], $hourly_trend[20]
                        ]); ?>
                    ],
                    borderColor: '#C6A664',
                    backgroundColor: 'rgba(198, 166, 100, 0.05)',
                    borderWidth: 3,
                    fill: true,
                    tension: 0.35,
                    pointBackgroundColor: '#C6A664',
                    pointRadius: 2,
                    pointHoverRadius: 6
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    x: { grid: { color: 'transparent' }, ticks: { color: colors.label, font: { family: 'Poppins', size: 9 } } },
                    y: { grid: { color: colors.grid }, ticks: { color: colors.label, font: { family: 'Poppins', size: 9 } } }
                }
            }
        });

        // 2. DOUGHNUT CHART INITIALIZATION
        const catCtx = document.getElementById('categoryShareChart').getContext('2d');
        doughnutChart = new Chart(catCtx, {
            type: 'doughnut',
            data: {
                labels: ['Services', 'Products'],
                datasets: [{
                    data: [<?php echo "$service_sales, $product_sales"; ?>],
                    backgroundColor: ['#C6A664', colors.productBg],
                    borderWidth: 0,
                    hoverOffset: 4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                cutout: '76%'
            }
        });

        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            const overlay = document.getElementById('overlay');
            sidebar.classList.toggle('-translate-x-full');
            overlay.classList.toggle('hidden');
        } 

        // Nananatili in case gamitin mo dynamically
        function toggleDarkMode() {
            if (document.documentElement.classList.contains('dark')) {
                document.documentElement.classList.remove('dark');
                localStorage.setItem('color-theme', 'light');
            } else {
                document.documentElement.classList.add('dark');
                localStorage.setItem('color-theme', 'dark');
            }

            const updatedColors = getChartColors();
            
            lineChart.options.scales.x.ticks.color = updatedColors.label;
            lineChart.options.scales.y.ticks.color = updatedColors.label;
            lineChart.options.scales.y.grid.color = updatedColors.grid;
            lineChart.update();

            doughnutChart.data.datasets[0].backgroundColor[1] = updatedColors.productBg;
            doughnutChart.update();
        } 

        // ================= NOTIFICATION BELL LOGIC (MULA SA staff_notif.php) ================= //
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

        // Pansinin: Ang fetch dito ay naka-turo sa 'staff_notif.php' para ma-update ang DB properly.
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

            // POST request to staff_notif.php na siyang may hawak ng AJAX logic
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

            // POST request to staff_notif.php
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