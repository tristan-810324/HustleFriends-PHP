<?php
session_start();
date_default_timezone_set('Asia/Manila');
require_once("../config/db.php");

// Security Check - Staff or Owner can view
if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit;
}

$user_id = $_SESSION['user_id']; 
$username = $_SESSION['username'];
$page_title = "STAFF STOCK MONITORING ® HUSTLE FRIENDS";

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

// 1. Kunin lahat ng UNIQUE sections para sa dropdown filter
$section_query = "SELECT DISTINCT section FROM products WHERE section IS NOT NULL AND section != '' ORDER BY section ASC";
$sections_result = $conn->query($section_query);

// 2. Kunin lahat ng UNIQUE types per section para sa sub-filter mapping sa JS
$type_query = "SELECT DISTINCT section, type FROM products WHERE type IS NOT NULL AND type != ''";
$types_result = $conn->query($type_query);
$sub_categories = [];
while($t_row = $types_result->fetch_assoc()) {
    $sub_categories[$t_row['section']][] = $t_row['type'];
}

// Fetch all products from ecommerce table
$sql = "SELECT * FROM products ORDER BY id DESC";
$result = $conn->query($sql);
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
            body { @apply font-body bg-[#F0F2F5] dark:bg-darker text-black dark:text-white antialiased min-h-screen transition-colors duration-500 overflow-hidden; }
        }
        
        .text-stroke { -webkit-text-stroke: 1px rgba(0,0,0,0.5); color: transparent; }
        .dark .text-stroke { -webkit-text-stroke: 1px rgba(255,255,255,0.5); color: transparent; }
        
        .nav-link { @apply flex items-center gap-4 px-8 py-3 text-black/50 dark:text-white/40 hover:text-accent dark:hover:text-accent transition-all duration-300 border-l-4 border-transparent hover:border-accent hover:bg-accent/5; }
        .nav-link.active { @apply text-accent border-accent bg-accent/5 font-bold; }

        .inventory-card {
            @apply bg-white dark:bg-[#151515] rounded-[2.5rem] border-2 border-black/[0.05] dark:border-white/5 overflow-hidden shadow-2xl;
        }

        .size-tag {
            @apply px-2 py-1 bg-black/5 dark:bg-white/5 rounded-md text-[9px] font-bold border border-black/5 dark:border-white/10 uppercase;
        }

        /* Dropdown Styling */
        .dropdown-content {
            @apply absolute right-0 mt-2 w-56 origin-top-right rounded-2xl bg-white dark:bg-[#151515] 
                   shadow-2xl ring-1 ring-black/5 dark:ring-white/5 focus:outline-none z-50 
                   opacity-0 scale-95 pointer-events-none transition-all duration-300;
        }
        .dropdown-content.show { @apply opacity-100 scale-100 pointer-events-auto; }
        
        .dropdown-item {
            @apply block px-6 py-4 text-[10px] font-bold uppercase tracking-widest text-black/60 
                   dark:text-white/40 hover:bg-black/5 dark:hover:bg-white/5 hover:text-accent transition-all cursor-pointer;
        }

        /* Modal Animation */
        #imageModal.hidden { display: none; }
        #imageModal { display: flex; animation: fadeIn 0.3s ease-out; }
        @keyframes fadeIn { from { opacity: 0; } to { opacity: 1; } }

        /* --- MANIPIS NA SCROLLBAR --- */
        ::-webkit-scrollbar { width: 4px; height: 4px; }
        ::-webkit-scrollbar-track { @apply bg-[#E5E7EB] dark:bg-[#1A1A1A] rounded-full; }
        ::-webkit-scrollbar-thumb { @apply bg-black/20 dark:bg-white/10 rounded-full transition-colors hover:bg-accent dark:hover:bg-accent; }
        * { scrollbar-width: thin; scrollbar-color: rgba(0,0,0,0.2) transparent; }
        .dark * { scrollbar-color: rgba(255,255,255,0.1) transparent; }

        /* --- TABLE SCROLLBAR & STICKY HEADER --- */
        .scrollable-table { @apply overflow-y-auto max-h-[600px]; }
        .sticky-head thead { @apply sticky top-0 z-10 bg-white dark:bg-[#151515] shadow-sm border-b border-black/5 dark:border-white/5; }
        
        /* FIX PARA HINDI SUMAGASA ANG SCROLLBAR SA ROUNDED CORNERS NG TABLE */
        .scrollable-table::-webkit-scrollbar-track {
            margin: 20px 0; /* Nilalayo ang scrollbar sa top at bottom curved edges */
            background: transparent;
        }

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
        <div class="p-8 flex justify-between items-center shrink-0">
            <img src="../public/assets/img/HustleLogoBlack.png" alt="Logo" class="h-8 w-auto dark:invert opacity-90">
            <button onclick="toggleSidebar()" class="lg:hidden text-2xl text-accent"><i class='bx bx-x'></i></button>
        </div>

        <nav class="flex-1 overflow-y-auto pb-10 custom-scrollbar">
            <p class="px-8 text-[9px] uppercase tracking-[0.4em] font-bold text-black/20 dark:text-white/10 mb-2 mt-4">Staff Menu</p>
            <a href="staff_dashboard.php" class="nav-link"><i class='bx bxs-grid-alt text-xl'></i><span class="text-[11px] uppercase tracking-[0.2em]">Staff Home</span></a>
            <a href="staff_managebooking.php" class="nav-link"><i class='bx bx-calendar-event text-xl'></i><span class="text-[11px] uppercase tracking-[0.2em]">Manage Bookings</span></a>
            <a href="staff_pos.php" class="nav-link"><i class='bx bx-wallet text-xl'></i><span class="text-[11px] uppercase tracking-[0.2em]">Walkin Payment</span></a>
            <a href="staff_inventory.php" class="nav-link active"><i class='bx bx-package text-xl'></i><span class="text-[11px] uppercase tracking-[0.2em]">Inventory</span></a>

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

    <main class="flex-1 flex flex-col min-w-0 h-full relative">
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
            <section class="mb-10 flex flex-col md:flex-row items-start md:items-end justify-between gap-6 animate-fade-in-up relative z-50">
                <div>
                    <p class="text-accent text-[10px] uppercase tracking-[0.4em] font-bold mb-2">Real-time Information</p>
                    <h2 id="catHeader" class="text-5xl md:text-7xl font-display leading-[0.9] text-black dark:text-white uppercase">Product <br><span class="text-stroke italic text-accent">Monitoring.</span></h2>
                </div>

                <div class="flex flex-col sm:flex-row gap-4 w-full md:w-auto relative">
                    <div class="relative inline-block text-left w-full sm:w-auto">
                        <button onclick="toggleDropdown('mainDropdown')" class="w-full sm:w-auto flex items-center justify-between gap-4 border border-black/10 dark:border-white/10 px-8 py-4 bg-white dark:bg-[#151515] rounded-full font-bold uppercase tracking-[0.2em] text-[10px] hover:border-accent transition-all group shadow-sm">
                            <span id="selectedMain">Browse Categories</span>
                            <i class='bx bx-chevron-down text-lg group-hover:text-accent'></i>
                        </button>
                        <div id="mainDropdown" class="dropdown-content left-0 md:right-0 md:left-auto w-full sm:w-56">
                            <div class="py-2">
                                <a onclick="filterMain('all', 'Product Monitoring.')" class="dropdown-item">All Items</a>
                                <?php if($sections_result && $sections_result->num_rows > 0): ?>
                                    <?php mysqli_data_seek($sections_result, 0); while($row = $sections_result->fetch_assoc()): ?>
                                        <a onclick="filterMain('<?= htmlspecialchars($row['section']) ?>', '<?= htmlspecialchars($row['section']) ?>')" class="dropdown-item"><?= htmlspecialchars($row['section']) ?></a>
                                    <?php endwhile; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <div id="subCategoryBar" class="hidden relative inline-block text-left w-full sm:w-auto">
                        <button onclick="toggleDropdown('typeDropdown')" class="w-full sm:w-auto flex items-center justify-between gap-2 border border-black/10 dark:border-white/10 px-6 py-4 bg-white dark:bg-[#151515] rounded-full font-bold uppercase tracking-[0.2em] text-[10px] hover:border-accent transition-all shadow-sm">
                            <span id="selectedType">Filter by Type</span>
                            <i class='bx bx-filter-alt text-accent'></i>
                        </button>
                        <div id="typeDropdown" class="dropdown-content left-0 md:right-0 md:left-auto w-full sm:w-56">
                            <div id="subCategoryContainer" class="py-2"></div>
                        </div>
                    </div>
                </div>
            </section>

            <div class="inventory-card flex flex-col animate-fade-in-up anim-delay-100">
                <div class="scrollable-table sticky-head custom-scrollbar">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="text-[9px] uppercase tracking-[0.3em] font-black opacity-40 bg-black/[0.02] dark:bg-white/[0.02]">
                                <th class="px-8 py-6">Item Image</th>
                                <th class="px-8 py-6">Item Description</th>
                                <th class="px-8 py-6">Category</th>
                                <th class="px-8 py-6">Size Availability</th>
                                <th class="px-8 py-6 text-center">In-Stock</th>
                            </tr>
                        </thead>
                        <tbody id="inventoryTableBody" class="divide-y divide-black/5 dark:divide-white/5">
                            <?php if ($result && $result->num_rows > 0): ?>
                                <?php while($row = $result->fetch_assoc()): ?>
                                <tr class="product-row hover:bg-black/[0.02] transition-colors" 
                                    data-section="<?= htmlspecialchars($row['section']) ?>" 
                                    data-type="<?= htmlspecialchars($row['type'] ?: 'Other') ?>">
                                    
                                    <td class="px-8 py-6">
                                        <div class="relative group cursor-pointer w-20 h-20" onclick="openModal('../<?php echo $row['image_path']; ?>', '<?php echo $row['name']; ?>')">
                                            <img src="../<?php echo $row['image_path']; ?>" alt="product" class="h-full w-full object-cover rounded-2xl border border-black/5 dark:border-white/10 shadow-sm group-hover:scale-105 transition-transform">
                                            <div class="absolute inset-0 bg-black/40 rounded-2xl opacity-0 group-hover:opacity-100 flex items-center justify-center transition-opacity">
                                                <i class='bx bx-zoom-in text-white text-2xl'></i>
                                            </div>
                                        </div>
                                    </td>

                                    <td class="px-8 py-6">
                                        <p class="font-bold text-xs uppercase tracking-wider text-black dark:text-white"><?php echo $row['name']; ?></p>
                                        <p class="text-[9px] opacity-40 uppercase tracking-widest mt-1">Colors: <?php echo $row['colors']; ?></p>
                                        <p class="text-[10px] font-display text-accent mt-2 tracking-widest italic">₱ <?php echo number_format($row['price'], 2); ?></p>
                                    </td>

                                    <td class="px-8 py-6">
                                        <span class="px-3 py-1 bg-black/5 dark:bg-white/5 border border-black/10 dark:border-white/10 text-black dark:text-accent text-[8px] font-black uppercase rounded-full tracking-widest">
                                            <?php echo $row['section']; ?>
                                        </span>
                                    </td>

                                    <td class="px-8 py-6">
                                        <div class="flex flex-wrap gap-2 max-w-[220px]">
                                            <?php 
                                            $current_item_name = $conn->real_escape_string($row['name']);
                                            
                                            // Split gamit ang regex para i-handle ang whitespace structures dynamically
                                            $size_list = preg_split('/,\s*/', $row['sizes']);
                                            
                                            foreach($size_list as $size_data) {
                                                $size_data = trim($size_data);
                                                if(empty($size_data)) continue;

                                                $display_size_name = $size_data;
                                                $original_qty = null;

                                                if (strpos($size_data, ':') !== false) {
                                                    $parts = explode(':', $size_data);
                                                    $display_size_name = trim($parts[0]);
                                                    $original_qty = (int)trim($parts[1]);
                                                }

                                                $clean_size = $conn->real_escape_string($display_size_name);
                                                
                                                // INAYOS NA QUERY: Binibilang na lang ang mga nabawas base sa mismong updated state ng system
                                                $sales_check = $conn->query("SELECT COUNT(*) as sold_qty FROM sale_details WHERE item_name = '$current_item_name' AND size = '$clean_size'");
                                                
                                                $sold_count = 0;
                                                if ($sales_check) {
                                                    $sold_row = $sales_check->fetch_assoc();
                                                    $sold_count = isset($sold_row['sold_qty']) ? (int)$sold_row['sold_qty'] : 0;
                                                }
                                                
                                                if ($original_qty !== null) {
                                                    // Ipapakita ang totoong active count na nakatalaga sa input mo
                                                    $remaining_qty = $original_qty;
                                                    if ($remaining_qty < 0) $remaining_qty = 0;

                                                    // dynamic tag style execution matching the color specification
                                                    if ($remaining_qty == 0) {
                                                        echo "<span class='bg-red-500/5 dark:bg-red-500/5 px-3 py-1.5 rounded-xl text-[10px] font-black border border-red-500/30 text-red-500 uppercase tracking-wider'>$display_size_name:$remaining_qty</span>";
                                                    } else {
                                                        echo "<span class='bg-black/5 dark:bg-white/5 px-3 py-1.5 rounded-xl text-[10px] font-black border border-black/5 dark:border-white/5 uppercase tracking-wider'>$display_size_name:$remaining_qty</span>";
                                                    }
                                                } else {
                                                    echo "<span class='bg-black/5 dark:bg-white/5 px-3 py-1.5 rounded-xl text-[10px] font-black border border-black/5 dark:border-white/5 uppercase tracking-wider'>$display_size_name</span>";
                                                }
                                            }
                                            ?>
                                        </div>
                                    </td>

                                    <td class="px-8 py-6 text-center">
                                        <?php 
                                        $stock_val = $row['stock'];
                                        $is_out = ($stock_val <= 0);
                                        $color_class = ($stock_val <= 5) ? 'text-red-500 animate-pulse' : 'text-black dark:text-white';
                                        ?>
                                        <span class="font-display <?php echo $is_out ? 'text-2xl text-red-600 animate-pulse' : 'text-4xl ' . $color_class; ?>">
                                            <?php echo $is_out ? 'SOLD OUT' : str_pad($stock_val, 2, "0", STR_PAD_LEFT); ?>
                                        </span>
                                        <p class="text-[7px] font-black uppercase tracking-[0.3em] opacity-40">Available Units</p>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr id="noItemsRow">
                                    <td colspan="5" class="px-8 py-20 text-center opacity-30 uppercase tracking-[0.5em] text-xs">No Items Found</td>
                                </tr>
                            <?php endif; ?>
                            <tr id="jsNoItemsRow" class="hidden">
                                <td colspan="5" class="px-8 py-20 text-center opacity-30 uppercase tracking-[0.5em] text-xs">No Items Found matching current filters</td>
                            </tr>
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

    <div id="imageModal" class="fixed inset-0 z-[100] bg-black/90 backdrop-blur-xl hidden items-center justify-center p-6" onclick="closeModal()">
        <button class="absolute top-10 right-10 text-white text-5xl hover:text-accent transition-colors">
            <i class='bx bx-x'></i>
        </button>
        <div class="max-w-4xl w-full flex flex-col items-center gap-6" onclick="event.stopPropagation()">
            <img id="modalImage" src="" alt="Zoomed" class="max-h-[70vh] w-auto rounded-[2rem] shadow-2xl border-4 border-white/10">
            <h3 id="modalTitle" class="text-white font-display text-4xl uppercase tracking-widest italic text-accent"></h3>
            <p class="text-white/40 text-[10px] uppercase tracking-[0.5em]">Click anywhere outside to close</p>
        </div>
    </div>

    <div id="overlay" onclick="toggleSidebar()" class="fixed inset-0 bg-black/60 backdrop-blur-sm z-40 hidden transition-opacity duration-300"></div>

    <script>
        const subData = <?= json_encode($sub_categories) ?>;
        let activeSection = 'all';
        let activeType = 'all';

        function toggleSidebar() { 
            document.getElementById('sidebar').classList.toggle('-translate-x-full');
            document.getElementById('overlay').classList.toggle('hidden');
        }

        // Dropdown toggle system matching products.php
        function toggleDropdown(id) {
            const dropdown = document.getElementById(id);
            const isShowing = dropdown.classList.contains('show');
            document.querySelectorAll('.dropdown-content').forEach(d => d.classList.remove('show'));
            if (!isShowing) dropdown.classList.add('show');
        }

        // Main Dropdown Filter Handler
        function filterMain(section, label) {
            activeSection = section;
            activeType = 'all'; // Reset sub-category type kapag nagpalit ng main section

            document.getElementById('selectedMain').innerText = (section === 'all') ? 'Browse Categories' : label;
            document.getElementById('catHeader').innerHTML = (section === 'all') ? 'Product <br><span class="text-stroke italic text-accent">Monitoring.</span>' : label;
            document.getElementById('mainDropdown').classList.remove('show');
            
            const subBar = document.getElementById('subCategoryBar');
            const subContainer = document.getElementById('subCategoryContainer');
            
            if(section !== 'all' && subData[section]) {
                subBar.classList.remove('hidden');
                document.getElementById('selectedType').innerText = 'Filter by Type';
                subContainer.innerHTML = `<a onclick="filterType('all', 'All ${section}')" class="dropdown-item">All ${section}</a>`;
                subData[section].forEach(type => {
                    subContainer.innerHTML += `<a onclick="filterType('${type}', '${type}')" class="dropdown-item">${type}</a>`;
                });
            } else {
                subBar.classList.add('hidden');
            }

            applyInventoryFilters();
        }

        // Sub Type Dropdown Filter Handler
        function filterType(type, label) {
            activeType = type;
            document.getElementById('selectedType').innerText = label;
            document.getElementById('typeDropdown').classList.remove('show');
            applyInventoryFilters();
        }

        // Combined filtering execution engine for rows
        function applyInventoryFilters() {
            const rows = document.querySelectorAll('.product-row');
            let visibleRowsCount = 0;

            rows.forEach(row => {
                const rowSection = row.getAttribute('data-section');
                const rowType = row.getAttribute('data-type');

                const matchesSection = (activeSection === 'all' || rowSection === activeSection);
                const matchesType = (activeType === 'all' || rowType === activeType);

                if (matchesSection && matchesType) {
                    row.style.display = '';
                    visibleRowsCount++;
                } else {
                    row.style.display = 'none';
                }
            });

            // Display "No Items Found" notice if table becomes completely empty after picking values
            const jsNotice = document.getElementById('jsNoItemsRow');
            if (jsNotice) {
                if (visibleRowsCount === 0) {
                    jsNotice.classList.remove('hidden');
                } else {
                    jsNotice.classList.add('hidden');
                }
            }
        }

        // Modal Functions
        function openModal(imgSrc, title) {
            const modal = document.getElementById('imageModal');
            const modalImg = document.getElementById('modalImage');
            const modalTitle = document.getElementById('modalTitle');
            
            modalImg.src = imgSrc;
            modalTitle.innerText = title;
            modal.classList.remove('hidden');
            document.body.style.overflow = 'hidden'; 
        }

        function closeModal() {
            const modal = document.getElementById('imageModal');
            modal.classList.add('hidden');
            document.body.style.overflow = 'auto'; 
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

        // Close dropdowns when clicked outside
        document.addEventListener('click', function(event) {
            const notifBtn = document.getElementById('notifBtnContainer');
            const notifDropdown = document.getElementById('notifDropdown');
            if (notifBtn && notifDropdown && !notifBtn.contains(event.target)) {
                notifDropdown.classList.remove('scale-100', 'opacity-100');
                notifDropdown.classList.add('scale-95', 'opacity-0');
                setTimeout(() => notifDropdown.classList.add('hidden'), 200);
            }

            if (!event.target.closest('.relative')) {
                document.querySelectorAll('.dropdown-content').forEach(d => d.classList.remove('show'));
            }
        });
    </script>
</body>
</html>