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
$page_title = "STAFF ALERTS ® HUSTLE FRIENDS";

// ================= DYNAMIC DB UPDATE (HINDI MABUBURA ANG DATA) =================
$check_col = $conn->query("SHOW COLUMNS FROM notifications LIKE 'is_hidden'");
if ($check_col && $check_col->num_rows == 0) {
    $conn->query("ALTER TABLE notifications ADD COLUMN is_hidden TINYINT(1) DEFAULT 0 AFTER is_read");
}
// ===============================================================================

// ================= AJAX HANDLERS FOR NOTIFICATIONS =================

// 1. Mark Single Notification as Read
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mark_read_id'])) {
    $notif_id = intval($_POST['mark_read_id']);
    // Skip real DB update if it's the dynamic pending pack alert
    if ($notif_id !== 999999999) {
        $upd = $conn->prepare("UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?");
        if ($upd) {
            $upd->bind_param("ii", $notif_id, $user_id);
            $upd->execute();
            $upd->close();
        }
    }
    exit;
}

// 2. Mark All Notifications as Read
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mark_all_read'])) {
    $upd = $conn->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ? AND is_read = 0");
    if ($upd) {
        $upd->bind_param("i", $user_id);
        $upd->execute();
        $upd->close();
    }
    exit;
}

// 3. Clear Single Notification (Soft Delete)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['clear_id'])) {
    $notif_id = intval($_POST['clear_id']);
    // Skip real DB update if it's the dynamic pending pack alert
    if ($notif_id !== 999999999) {
        $upd = $conn->prepare("UPDATE notifications SET is_hidden = 1 WHERE id = ? AND user_id = ?");
        if ($upd) {
            $upd->bind_param("ii", $notif_id, $user_id);
            $upd->execute();
            $upd->close();
        }
    }
    exit;
}

// 4. Clear All Notifications (Soft Delete)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['clear_all'])) {
    $upd = $conn->prepare("UPDATE notifications SET is_hidden = 1 WHERE user_id = ? AND is_hidden = 0");
    if ($upd) {
        $upd->bind_param("i", $user_id);
        $upd->execute();
        $upd->close();
    }
    exit;
}

// 5. Get Realtime Unread Count
if (isset($_GET['action']) && $_GET['action'] === 'get_unread_count') {
    $count = 0;
    $cnt_query = $conn->prepare("SELECT COUNT(*) as unread FROM notifications WHERE user_id = ? AND is_read = 0 AND is_hidden = 0");
    if ($cnt_query) {
        $cnt_query->bind_param("i", $user_id);
        $cnt_query->execute();
        $res = $cnt_query->get_result();
        if ($row = $res->fetch_assoc()) {
            $count = $row['unread'];
        }
        $cnt_query->close();
    }

    // Add +1 unread count dynamically if there are pending packages
    $pending_pack_query = $conn->query("SELECT COUNT(id) as to_pack FROM sales WHERE status = 'pending_pack'");
    if ($pending_pack_query) {
        $pending_data = $pending_pack_query->fetch_assoc();
        if ($pending_data['to_pack'] > 0) {
            $count++;
        }
    }

    echo json_encode(['unread_count' => $count]);
    exit;
}
// ================= END AJAX HANDLERS =================

// ================= FETCH ALL NOTIFICATIONS FOR PAGE =================
$all_notifications = [];
$total_unread = 0;

$notif_query = $conn->prepare("SELECT id, type, title, message, is_read, DATE_FORMAT(created_at, '%b %d, %Y') as notif_date, DATE_FORMAT(created_at, '%h:%i %p') as notif_time, DATE_FORMAT(created_at, '%b %d, %Y • %h:%i %p') as time_ago FROM notifications WHERE user_id = ? AND is_hidden = 0 ORDER BY created_at DESC LIMIT 100");

if ($notif_query) {
    $notif_query->bind_param("i", $user_id);
    $notif_query->execute();
    $result = $notif_query->get_result();

    while ($row = $result->fetch_assoc()) {
        $icon = "bx-bell";
        $icon_bg = "bg-black/10 text-black dark:bg-white/10 dark:text-white";
        $icon_color = "text-black/60 dark:text-white/60";
        $filter_category = "system"; 

        $type = strtolower($row['type']);
        if (strpos($type, 'sales') !== false || strpos($type, 'booking') !== false || strpos($type, 'order') !== false) {
            $icon = "bx-shopping-bag";
            $icon_bg = "bg-green-500/10";
            $icon_color = "text-green-500";
            $filter_category = "sales";
        } elseif (strpos($type, 'membership') !== false || strpos($type, 'vip') !== false) {
            $icon = "bx-crown";
            $icon_bg = "bg-accent/10";
            $icon_color = "text-accent";
            $filter_category = "system";
        }

        $is_unread = ($row['is_read'] == 0);
        if ($is_unread) $total_unread++;

        $all_notifications[] = [
            "id" => $row['id'],
            "icon" => $icon,
            "icon_bg" => $icon_bg,
            "icon_color" => $icon_color,
            "category" => $filter_category,
            "title" => $row['title'],
            "message" => $row['message'],
            "date" => $row['notif_date'],
            "time" => $row['notif_time'],
            "time_ago" => $row['time_ago'],
            "is_unread" => $is_unread
        ];
    }
    $notif_query->close();
}

// ================= DYNAMIC PENDING PACKAGES ALERT LOGIC =================
$pending_pack_query = $conn->query("SELECT COUNT(id) as to_pack FROM sales WHERE status = 'pending_pack'");
if ($pending_pack_query) {
    $pending_data = $pending_pack_query->fetch_assoc();
    if ($pending_data['to_pack'] > 0) {
        $to_pack_count = $pending_data['to_pack'];
        
        $dynamic_notif = [
            "id" => 999999999, // Fake ID for dynamic handling
            "icon" => "bx-box bx-tada", // Adds animation to the box icon
            "icon_bg" => "bg-red-500/10",
            "icon_color" => "text-red-500",
            "category" => "system",
            "title" => "Action Required: Packing",
            "message" => "There are $to_pack_count pending package(s) ready for shipment. Please proceed to the Fulfillment Hub.",
            "date" => date('M d, Y'),
            "time" => date('h:i A'),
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
            <a href="staff_dashboard.php" class="nav-link"><i class='bx bxs-grid-alt text-xl'></i><span class="text-[11px] uppercase tracking-[0.2em]">Staff Home</span></a>
            <a href="staff_managebooking.php" class="nav-link"><i class='bx bx-calendar-event text-xl'></i><span class="text-[11px] uppercase tracking-[0.2em]">Manage Bookings</span></a>
            <a href="staff_pos.php" class="nav-link"><i class='bx bx-wallet text-xl'></i><span class="text-[11px] uppercase tracking-[0.2em]">Walkin Payment</span></a>
            <a href="staff_inventory.php" class="nav-link"><i class='bx bx-package text-xl'></i><span class="text-[11px] uppercase tracking-[0.2em]">Inventory</span></a>

            <p class="px-8 text-[9px] uppercase tracking-[0.4em] font-bold text-black/20 dark:text-white/10 mb-2 mt-6">Sales & Reports</p>
            <a href="staff_paymenthistory.php" class="nav-link"><i class='bx bx-receipt text-xl'></i><span class="text-[11px] uppercase tracking-[0.2em]">Payment History</span></a>
            <a href="staff_topack.php" class="nav-link"><i class='bx bx-box text-xl'></i><span class="text-[11px] uppercase tracking-[0.2em]">Ready to Pack</span></a> 
            
            <p class="px-8 text-[9px] uppercase tracking-[0.4em] font-bold text-black/20 dark:text-white/10 mb-2 mt-6">System</p>
            <a href="staff_notif.php" class="nav-link active"><i class='bx bx-bell text-xl'></i><span class="text-[11px] uppercase tracking-[0.2em]">Notifications</span></a>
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

                    <div id="notifDropdown" class="hidden absolute right-0 mt-3 w-84 sm:w-96 bg-white/95 dark:bg-[#141414]/95 backdrop-blur-xl border border-black/10 dark:border-white/10 rounded-3xl shadow-2xl overflow-hidden z-50 transition-all transform scale-95 opacity-0 duration-200">
                        <div class="p-5 border-b border-black/5 dark:border-white/5 flex justify-between items-center bg-black/[0.01] dark:bg-white/[0.01]">
                            <h4 class="font-display tracking-wide text-black dark:text-white uppercase text-base md:text-lg">Updates</h4>
                            <span id="dropdownCountBadge" class="text-[9px] font-bold uppercase tracking-widest text-accent bg-accent/10 px-2.5 py-1 rounded-full border border-accent/20 transition-all duration-300"><?php echo $unread_count; ?> New</span>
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
                <p class="text-accent text-[10px] uppercase tracking-[0.4em] font-bold mb-2">Authenticated: Staff Access</p>
                <div class="flex flex-col xl:flex-row xl:items-end justify-between gap-4 md:gap-6">
                    <div>
                        <h2 class="text-5xl md:text-7xl font-display leading-[0.9] text-black dark:text-white uppercase italic">
                            System <br><span class="text-stroke text-accent">Alerts.</span>
                        </h2>
                    </div>
                    <p class="text-[10px] md:text-xs text-black/40 dark:text-white/40 max-w-sm font-medium leading-relaxed xl:text-right">
                        Review assigned tasks, orders to pack, new bookings, and other system updates.
                    </p>
                </div>
            </section>

            <div class="saas-card p-4 sm:p-6 md:p-10 animate-fade-in-up anim-delay-100 relative z-50">
                <div class="flex flex-col xl:flex-row xl:items-center justify-between gap-5 border-b border-black/5 dark:border-white/5 pb-5 md:pb-6 mb-5 md:mb-8">
                    <div>
                        <h4 class="font-display text-xl sm:text-2xl uppercase tracking-wide text-black dark:text-white flex items-center gap-2">
                            Inbox
                            <span id="mainPageUnreadBadge" class="<?php echo ($total_unread > 0) ? '' : 'hidden'; ?> text-[10px] font-bold uppercase tracking-widest text-accent bg-accent/10 px-2.5 py-1 rounded-full border border-accent/20"><?php echo $total_unread; ?> New</span>
                        </h4>
                    </div>

                    <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between xl:justify-end gap-4 w-full xl:w-auto">
                        <div class="flex gap-2 w-full sm:w-auto">
                            <button onclick="markAllAsRead()" id="markAllBtn" class="<?php echo ($total_unread > 0) ? 'flex' : 'hidden'; ?> shrink-0 items-center gap-2 px-5 py-2.5 rounded-xl bg-black/5 dark:bg-white/5 text-black/60 dark:text-white/60 hover:bg-green-500/10 hover:text-green-500 border border-black/10 dark:border-white/10 hover:border-green-500/20 transition-all text-[9px] md:text-[10px] font-bold uppercase tracking-widest group shadow-sm flex-1 sm:flex-none justify-center">
                                <i class='bx bx-check-double text-lg group-hover:scale-110 transition-transform'></i> Mark Read
                            </button>
                            <button onclick="clearAllNotifications()" id="clearAllBtn" class="<?php echo (!empty($all_notifications)) ? 'flex' : 'hidden'; ?> shrink-0 items-center gap-2 px-5 py-2.5 rounded-xl bg-black/5 dark:bg-white/5 text-black/60 dark:text-white/60 hover:bg-red-500/10 hover:text-red-500 border border-black/10 dark:border-white/10 hover:border-red-500/20 transition-all text-[9px] md:text-[10px] font-bold uppercase tracking-widest group shadow-sm flex-1 sm:flex-none justify-center">
                                <i class='bx bx-trash text-lg group-hover:scale-110 transition-transform'></i> Clear All
                            </button>
                        </div>
                    </div>
                </div>

                <?php if (empty($all_notifications)): ?>
                    <div class="text-center py-16" id="mainEmptyState">
                        <i class='bx bx-bell-off text-6xl text-black/10 dark:text-white/10 mb-4'></i>
                        <h4 class="text-lg font-bold text-black/60 dark:text-white/60 uppercase tracking-widest">You're All Caught Up</h4>
                        <p class="text-xs text-black/40 dark:text-white/40 mt-2">No new updates or alerts to show at the moment.</p>
                    </div>
                <?php else: ?>
                    
                    <div id="mainEmptyState" class="hidden text-center py-16">
                        <i class='bx bx-bell-off text-6xl text-black/10 dark:text-white/10 mb-4'></i>
                        <h4 class="text-lg font-bold text-black/60 dark:text-white/60 uppercase tracking-widest">Inbox Cleared</h4>
                        <p class="text-xs text-black/40 dark:text-white/40 mt-2">No new updates or alerts to show at the moment.</p>
                    </div>

                    <div id="emptyFilterState" class="hidden text-center py-12 md:py-16">
                        <i class='bx bx-filter text-5xl md:text-6xl text-black/10 dark:text-white/10 mb-4'></i>
                        <h4 class="text-sm md:text-base font-bold text-black/60 dark:text-white/60 uppercase tracking-widest">No matching alerts</h4>
                        <p class="text-[10px] md:text-xs text-black/40 dark:text-white/40 mt-1">Try selecting a different filter above.</p>
                    </div>

                    <div class="space-y-3 md:space-y-4" id="mainNotifList">
                        <?php foreach($all_notifications as $notif): ?>
                            <div data-id="<?php echo $notif['id']; ?>" data-category="<?php echo $notif['category']; ?>" data-unread="<?php echo $notif['is_unread'] ? 'true' : 'false'; ?>" class="notif-card group relative bg-white dark:bg-[#151515] border border-black/5 dark:border-white/5 rounded-xl md:rounded-[1.25rem] p-3.5 sm:p-4 flex flex-col sm:flex-row sm:items-center gap-3 md:gap-4 hover:shadow-[0_8px_30px_rgb(0,0,0,0.04)] dark:hover:shadow-[0_8px_30px_rgb(255,255,255,0.02)] hover:border-accent/40 dark:hover:border-accent/40 transition-all duration-300 transform hover:-translate-y-0.5 <?php echo !$notif['is_unread'] ? 'opacity-70' : ''; ?>">
                                
                                <?php if($notif['is_unread']): ?>
                                    <div class="absolute left-0 top-0 bottom-0 w-1.5 bg-gradient-to-b from-accent to-accent/20 rounded-l-xl md:rounded-l-[1.25rem] main-unread-indicator"></div>
                                <?php else: ?>
                                    <div class="absolute left-0 top-0 bottom-0 w-1.5 bg-gradient-to-b from-accent to-accent/20 rounded-l-xl md:rounded-l-[1.25rem] opacity-0 group-hover:opacity-100 transition-opacity main-unread-indicator"></div>
                                <?php endif; ?>

                                <div class="w-10 h-10 md:w-12 md:h-12 rounded-full <?php echo $notif['icon_bg']; ?> border border-black/5 dark:border-white/5 flex items-center justify-center shrink-0 transition-colors <?php echo $notif['icon_color']; ?>">
                                    <i class='bx <?php echo $notif['icon']; ?> text-xl md:text-2xl group-hover:scale-110 transition-transform'></i>
                                </div>
                                
                                <div class="flex-1 min-w-0">
                                    <div class="flex items-center justify-between gap-2 mb-1">
                                        <div class="flex items-center gap-2">
                                            <h4 class="font-bold text-black dark:text-white text-xs sm:text-[13px] md:text-sm uppercase tracking-wider truncate"><?php echo htmlspecialchars($notif['title']); ?></h4>
                                            <?php if($notif['is_unread']): ?>
                                                <span class="w-1.5 h-1.5 rounded-full bg-accent shrink-0 main-unread-dot animate-pulse"></span>
                                            <?php endif; ?>
                                        </div>
                                        <div class="flex items-center gap-1.5 sm:hidden shrink-0 text-right text-[8px] uppercase tracking-widest font-bold">
                                            <span class="text-accent"><?php echo $notif['date']; ?></span>
                                            <span class="text-black/30 dark:text-white/30">•</span>
                                            <span class="text-black/40 dark:text-white/40"><?php echo $notif['time']; ?></span>
                                        </div>
                                    </div>
                                    <p class="text-[10px] md:text-[11px] text-black/50 dark:text-white/40 leading-relaxed pr-2 line-clamp-2 md:line-clamp-none"><?php echo htmlspecialchars($notif['message']); ?></p>
                                </div>
                                
                                <div class="hidden sm:flex flex-row sm:flex-col items-center sm:items-end shrink-0 pl-5 border-l border-black/5 dark:border-white/5 relative justify-between sm:justify-center w-full sm:w-auto mt-2 sm:mt-0 pt-2 sm:pt-0 border-t sm:border-t-0">
                                    <span class="text-[9px] md:text-[10px] font-bold uppercase tracking-widest text-accent flex items-center gap-1.5">
                                        <i class='bx bx-calendar-alt text-sm'></i> <?php echo $notif['date']; ?>
                                    </span>
                                    <span class="text-[8px] md:text-[9px] uppercase tracking-widest text-black/40 dark:text-white/40 mt-1 flex items-center gap-1.5">
                                        <i class='bx bx-time-five text-sm'></i> <?php echo $notif['time']; ?>
                                    </span>

                                    <div class="sm:absolute sm:-right-3 sm:top-1/2 sm:-translate-y-1/2 flex gap-1 sm:translate-x-6 sm:opacity-0 sm:group-hover:opacity-100 sm:group-hover:translate-x-0 transition-all duration-300">
                                        <?php if($notif['is_unread']): ?>
                                        <button onclick="markMainItemAsRead(event, this, <?php echo $notif['id']; ?>)" class="w-8 h-8 rounded-xl border border-black/5 dark:border-white/5 bg-black/[0.02] dark:bg-white/[0.02] hover:bg-green-500/10 hover:text-green-500 dark:hover:bg-green-500/20 dark:hover:text-green-400 flex items-center justify-center text-black/30 dark:text-white/30 transition-all shrink-0 shadow-sm tooltip" title="Mark Read">
                                            <i class='bx bx-check text-base'></i>
                                        </button>
                                        <?php endif; ?>
                                        <button onclick="clearMainItem(event, this, <?php echo $notif['id']; ?>)" class="w-8 h-8 rounded-xl border border-black/5 dark:border-white/5 bg-black/[0.02] dark:bg-white/[0.02] hover:bg-red-500/10 hover:text-red-500 dark:hover:bg-red-500/20 dark:hover:text-red-400 flex items-center justify-center text-black/30 dark:text-white/30 transition-all shrink-0 shadow-sm tooltip" title="Clear Notification">
                                            <i class='bx bx-x text-base'></i>
                                        </button>
                                    </div>
                                </div>
                                
                                <div class="sm:hidden w-full pt-2 border-t border-black/5 dark:border-white/5 mt-1 flex justify-end gap-2 mobile-actions">
                                    <?php if($notif['is_unread']): ?>
                                     <button onclick="markMainItemAsRead(event, this, <?php echo $notif['id']; ?>)" class="text-[9px] uppercase tracking-widest font-bold text-black/40 dark:text-white/40 flex items-center gap-1 px-3 py-1.5 bg-black/5 dark:bg-white/5 rounded-lg active:bg-green-500/10 active:text-green-500 transition-colors">
                                        <i class='bx bx-check text-sm'></i> Mark Read
                                    </button>
                                    <?php endif; ?>
                                    <button onclick="clearMainItem(event, this, <?php echo $notif['id']; ?>)" class="text-[9px] uppercase tracking-widest font-bold text-black/40 dark:text-white/40 flex items-center gap-1 px-3 py-1.5 bg-black/5 dark:bg-white/5 rounded-lg active:bg-red-500/10 active:text-red-500 transition-colors">
                                        <i class='bx bx-x text-sm'></i> Clear
                                    </button>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <div id="loadMoreContainer" class="hidden mt-6 flex justify-center pb-2">
                        <button onclick="loadMore()" class="group flex items-center gap-3 px-8 py-3 rounded-full border border-black/10 dark:border-white/10 bg-black/5 dark:bg-white/5 text-black/60 dark:text-white/60 hover:text-accent hover:bg-accent/5 hover:border-accent/30 transition-all hover:shadow-md">
                            <span class="text-[10px] uppercase tracking-[0.2em] font-bold">Show More</span>
                            <i class='bx bx-down-arrow-alt text-lg group-hover:translate-y-1 transition-transform'></i>
                        </button>
                    </div>
                <?php endif; ?>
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

    <script>
        function toggleSidebar() { document.getElementById('sidebar').classList.toggle('-translate-x-full'); }
        
        function toggleDarkMode() {
            document.documentElement.classList.toggle('dark');
            localStorage.setItem('color-theme', document.documentElement.classList.contains('dark') ? 'dark' : 'light');
        }

        // ================= NOTIFICATION BELL DROPDOWN ================= //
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

        // ================= BADGE UPDATE & SYNC ================= //
        function updateBadges(newCount) {
            const globalBadge = document.getElementById('globalNotifBadge');
            const textBadge = document.getElementById('dropdownCountBadge');
            const bellIcon = document.getElementById('bellIcon');
            const mainPageBadge = document.getElementById('mainPageUnreadBadge');
            const markAllBtn = document.getElementById('markAllBtn');

            if (newCount > 0) {
                if (globalBadge) globalBadge.classList.remove('hidden');
                if (textBadge) {
                    textBadge.textContent = `${newCount} New`;
                    textBadge.className = "text-[9px] font-bold uppercase tracking-widest text-accent bg-accent/10 px-2.5 py-1 rounded-full border border-accent/20";
                }
                if (bellIcon) bellIcon.classList.add('animate-bell');
                if (mainPageBadge) {
                    mainPageBadge.textContent = `${newCount} New`;
                    mainPageBadge.classList.remove('hidden');
                }
                if (markAllBtn) {
                    markAllBtn.classList.remove('hidden');
                    markAllBtn.classList.add('flex');
                }
            } else {
                if (globalBadge) globalBadge.classList.add('hidden');
                if (textBadge) {
                    textBadge.textContent = "0 New";
                    textBadge.className = "text-[9px] font-bold uppercase tracking-widest text-black/30 dark:text-white/30 bg-black/5 dark:bg-white/5 px-2.5 py-1 rounded-full";
                }
                if (bellIcon) bellIcon.classList.remove('animate-bell');
                if (mainPageBadge) mainPageBadge.classList.add('hidden');
                if (markAllBtn) {
                    markAllBtn.classList.add('hidden');
                    markAllBtn.classList.remove('flex');
                }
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
            const cards = document.querySelectorAll('.notif-card:not(.removed-item)');
            const clearBtn = document.getElementById('clearAllBtn');
            const mainEmpty = document.getElementById('mainEmptyState');
            const listContainer = document.getElementById('mainNotifList');

            if (cards.length === 0) {
                if(clearBtn) clearBtn.classList.replace('flex', 'hidden');
                if(mainEmpty) mainEmpty.classList.remove('hidden');
                if(listContainer) listContainer.classList.add('hidden');
            }
            
            // Check dropdown empty state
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

        // ================= MARK READ LOGIC ================= //
        function markItemAsRead(event, buttonElement, id) {
            event.stopPropagation();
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

            // Sync with main page
            const mainPageItem = document.querySelector(`.notif-card[data-id="${id}"]`);
            if (mainPageItem) {
                mainPageItem.setAttribute('data-unread', 'false');
                syncMainItemAsRead(mainPageItem);
            }

            fetch('staff_notif.php', { method: 'POST', headers: { 'Content-Type': 'application/x-www-form-urlencoded' }, body: 'mark_read_id=' + id });
        }

        function markMainItemAsRead(event, buttonElement, id) {
            event.stopPropagation();
            const item = buttonElement.closest('.notif-card');
            item.setAttribute('data-unread', 'false');
            syncMainItemAsRead(item);
            
            if (buttonElement.parentElement.classList.contains('mobile-actions')) {
                buttonElement.remove();
            } else {
                buttonElement.remove();
            }

            decreaseUnreadCount();

            // Sync with dropdown
            const dropdownItem = document.querySelector(`.group\\/item[data-id="${id}"]`);
            if (dropdownItem) {
                const dropBtn = dropdownItem.querySelector('button[title="Mark Read"]');
                const dropDot = dropdownItem.querySelector('.unread-dot');
                if(dropDot) dropDot.remove();
                if(dropBtn) dropBtn.remove();
                dropdownItem.classList.add('opacity-60');
            }

            fetch('staff_notif.php', { method: 'POST', headers: { 'Content-Type': 'application/x-www-form-urlencoded' }, body: 'mark_read_id=' + id });
            updateList();
        }

        function syncMainItemAsRead(item) {
            const unreadDot = item.querySelector('.main-unread-dot');
            const unreadIndicator = item.querySelector('.main-unread-indicator');
            
            if (unreadDot) {
                unreadDot.style.opacity = '0';
                setTimeout(() => unreadDot.remove(), 300);
            }
            if(unreadIndicator) unreadIndicator.classList.add('opacity-0', 'group-hover:opacity-100');
            item.classList.add('opacity-70');
            
            const desktopBtn = item.querySelector('button[title="Mark Read"]');
            if(desktopBtn) desktopBtn.remove();
            const mobileBtn = item.querySelector('.mobile-actions button:first-child');
            if(mobileBtn && mobileBtn.innerText.includes('Mark Read')) mobileBtn.remove();
        }

        function markAllAsRead() {
            updateBadges(0);
            document.querySelectorAll('.notif-card').forEach(item => {
                item.setAttribute('data-unread', 'false');
                syncMainItemAsRead(item);
            });
            document.querySelectorAll('.group\\/item').forEach(item => {
                const dot = item.querySelector('.unread-dot');
                const btn = item.querySelector('button[title="Mark Read"]');
                if(dot) dot.remove();
                if(btn) btn.remove();
                item.classList.add('opacity-60');
            });
            fetch('staff_notif.php', { method: 'POST', headers: { 'Content-Type': 'application/x-www-form-urlencoded' }, body: 'mark_all_read=1' });
            if(currentFilter === 'unread') updateList();
        }

        // ================= CLEAR (HIDE) LOGIC ================= //
        function clearDropdownItem(event, buttonElement, id) {
            event.stopPropagation();
            const item = buttonElement.closest('.group\\/item');
            
            // Check if unread before clearing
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

            // Sync with main page
            const mainPageItem = document.querySelector(`.notif-card[data-id="${id}"]`);
            if (mainPageItem) {
                removeMainItemVisual(mainPageItem);
            }

            fetch('staff_notif.php', { method: 'POST', headers: { 'Content-Type': 'application/x-www-form-urlencoded' }, body: 'clear_id=' + id });
        }

        function clearMainItem(event, buttonElement, id) {
            event.stopPropagation();
            const item = buttonElement.closest('.notif-card');
            
            if (item.getAttribute('data-unread') === 'true') {
                decreaseUnreadCount();
            }

            removeMainItemVisual(item);

            // Sync with dropdown
            const dropdownItem = document.querySelector(`.group\\/item[data-id="${id}"]`);
            if (dropdownItem) {
                dropdownItem.style.opacity = '0';
                setTimeout(() => {
                    dropdownItem.remove();
                    checkEmptyState();
                }, 300);
            }

            fetch('staff_notif.php', { method: 'POST', headers: { 'Content-Type': 'application/x-www-form-urlencoded' }, body: 'clear_id=' + id });
        }

        function removeMainItemVisual(item) {
            item.classList.add('removed-item');
            item.style.transition = 'all 0.4s cubic-bezier(0.4, 0, 0.2, 1)';
            item.style.opacity = '0';
            item.style.transform = 'scale(0.95)';
            setTimeout(() => {
                item.remove();
                updateList();
                checkEmptyState();
            }, 400);
        }

        function clearAllNotifications() {
            updateBadges(0);

            // Remove all visually from main list
            document.querySelectorAll('.notif-card').forEach(item => {
                removeMainItemVisual(item);
            });

            // Remove all visually from dropdown
            document.querySelectorAll('#notifContainer .group\\/item').forEach(item => {
                item.remove();
            });
            checkEmptyState();

            fetch('staff_notif.php', { method: 'POST', headers: { 'Content-Type': 'application/x-www-form-urlencoded' }, body: 'clear_all=1' });
        }

        // ================= LOAD MORE LOGIC ================= //
        let currentFilter = 'all'; 
        const batchSize = 10; 
        let currentlyShown = batchSize;

        function updateList() {
            const cards = document.querySelectorAll('.notif-card:not(.removed-item)');
            const loadMoreContainer = document.getElementById('loadMoreContainer');
            const emptyFilterState = document.getElementById('emptyFilterState');
            
            let visibleCount = 0;
            let totalMatch = cards.length;

            cards.forEach(card => {
                if (visibleCount < currentlyShown) {
                    card.style.display = 'flex';
                    card.classList.add('animate-fade-in-up'); 
                    visibleCount++;
                } else {
                    card.style.display = 'none';
                    card.classList.remove('animate-fade-in-up');
                }
            });

            if (visibleCount >= totalMatch || totalMatch === 0) {
                if(loadMoreContainer) loadMoreContainer.classList.replace('flex', 'hidden');
            } else {
                if(loadMoreContainer) loadMoreContainer.classList.replace('hidden', 'flex');
            }
        }

        function loadMore() {
            currentlyShown += batchSize; 
            updateList();
        }

        window.addEventListener('DOMContentLoaded', () => {
            if(document.querySelectorAll('.notif-card').length > 0) updateList();
        });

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