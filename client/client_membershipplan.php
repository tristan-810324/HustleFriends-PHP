<?php
session_start();
require_once("../config/db.php");

// Security Check
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'client') {
    header("Location: ../auth/login.php");
    exit;
}

$username = $_SESSION['username'];
$email = $_SESSION['email'];
$user_id = $_SESSION['user_id'];
$page_title = "MEMBERSHIP PLANS ® HUSTLE FRIENDS";

// ==========================================
// DATA FOR MEMBERSHIP PLANS (FETCHED DYNAMICALLY FROM DB)
// ==========================================
$membership_plans = [];
$query_plans = $conn->query("SELECT * FROM membership_plans ORDER BY price ASC");
if ($query_plans) {
    while ($row = $query_plans->fetch_assoc()) {
        // I-convert ang multiline string features papunta sa Array
        $features_array = array_filter(array_map('trim', explode("\n", $row['features'])));
        
        $membership_plans[] = [
            "id" => $row['id'],
            "tab_name" => $row['tab_name'],
            "name" => $row['name'],
            "price" => (float)$row['price'],
            "sessions" => (int)$row['sessions'],
            "duration" => $row['duration'],
            "description" => $row['description'],
            "features" => $features_array,
            "is_popular" => (bool)$row['is_popular'],
            "bg_gradient" => $row['bg_gradient']
        ];
    }
}

// ==========================================
// PAYMONGO SUCCESS REDIRECT LOGIC (SAVING TO DATABASE)
// ==========================================
$alert_trigger = null;
if (isset($_GET['status']) && $_GET['status'] == 'success' && isset($_GET['plan_id'])) {
    $pid = $_GET['plan_id'];
    
    foreach($membership_plans as $p) {
        if($p['id'] == $pid) {
            $plan_name = $p['name'];
            $sessions = $p['sessions'];
            $price = $p['price']; // Kinuha para sa owner notification
            
            // Calculate Expiry Date based sa duration
            if ($p['duration'] === 'Valid for 3 Months') {
                $expiry_date = date('Y-m-d', strtotime('+3 months'));
            } elseif ($p['duration'] === 'Valid for 1 Year') {
                $expiry_date = date('Y-m-d', strtotime('+1 year'));
            } else {
                $expiry_date = date('Y-m-d', strtotime('+2 years'));
            }

            // INSERT SA DATABASE para hindi mawala kapag nag logout
            $stmt = $conn->prepare("INSERT INTO user_memberships (user_id, plan_id, plan_name, sessions_left, total_sessions, expiry_date, status) VALUES (?, ?, ?, ?, ?, ?, 'Active')");
            $stmt->bind_param("issiis", $user_id, $pid, $plan_name, $sessions, $sessions, $expiry_date);
            
            if ($stmt->execute()) {
                $alert_trigger = 'success';
                
                // ================== NOTIFICATION FOR MEMBERSHIP (CLIENT) ==================
                $notif_stmt = $conn->prepare("INSERT INTO notifications (user_id, type, title, message) VALUES (?, 'membership', ?, ?)");
                $title = "VIP Membership Activated";
                $message = "Successfully purchased " . $plan_name . ". You now have " . $sessions . " sessions. Enjoy priority booking!";
                $notif_stmt->bind_param("iss", $user_id, $title, $message);
                $notif_stmt->execute();
                $notif_stmt->close();
                // ========================================================

                // ================== IDINAGDAG: NOTIFICATION FOR OWNER ==================
                $owner_query = $conn->query("SELECT id FROM users WHERE role = 'owner'");
                if ($owner_query && $owner_query->num_rows > 0) {
                    $owner_title = "New VIP Subscriber";
                    $owner_msg = "Client " . strtoupper($username) . " just purchased the " . strtoupper($plan_name) . " (₱" . number_format($price, 2) . ").";
                    
                    $notif_owner = $conn->prepare("INSERT INTO notifications (user_id, type, title, message) VALUES (?, 'sales', ?, ?)");
                    if ($notif_owner) {
                        while ($owner = $owner_query->fetch_assoc()) {
                            $owner_id = $owner['id'];
                            $notif_owner->bind_param("iss", $owner_id, $owner_title, $owner_msg);
                            $notif_owner->execute();
                        }
                        $notif_owner->close();
                    }
                }
                // =======================================================================

                // ================== LOG ACTIVITY ==================
                $action_type = "Membership Purchased";
                $log_details = "Successfully acquired the " . $plan_name . " package containing " . $sessions . " sessions.";
                $role = $_SESSION['role'];
                
                $log_stmt = $conn->prepare("INSERT INTO activity_logs (user_id, username, role, action_type, details) VALUES (?, ?, ?, ?, ?)");
                if ($log_stmt) {
                    $log_stmt->bind_param("issss", $user_id, $username, $role, $action_type, $log_details);
                    $log_stmt->execute();
                    $log_stmt->close();
                }
                // ==================================================
            }
            $stmt->close();
            
            // I-redirect para matanggal yung URL parameters at hindi ma-refresh ang insert
            header("Location: client_membershipplan.php?alert=success");
            exit;
        }
    }
}

if (isset($_GET['alert']) && $_GET['alert'] == 'success') {
    $alert_trigger = 'success';
}

// ==========================================
// KUNIN ANG ACTIVE PLAN MULA SA DATABASE
// ==========================================

// 1. AUTO-EXPIRE: I-update sa 'Expired' kapag lumagpas na sa expiry date ngayon
$expire_stmt = $conn->prepare("UPDATE user_memberships SET status = 'Expired' WHERE user_id = ? AND status = 'Active' AND expiry_date < CURRENT_DATE()");
$expire_stmt->bind_param("i", $user_id);
$expire_stmt->execute();
$expire_stmt->close();

// 2. KUNIN ANG VALID PLAN
$current_plan = ["active" => false];

$plan_query = $conn->prepare("SELECT plan_name, sessions_left, total_sessions, DATE_FORMAT(expiry_date, '%b %d, %Y') as expiry FROM user_memberships WHERE user_id = ? AND status = 'Active' AND sessions_left > 0 ORDER BY id DESC LIMIT 1");
$plan_query->bind_param("i", $user_id);
$plan_query->execute();
$plan_result = $plan_query->get_result();

if ($plan_result->num_rows > 0) {
    $plan_row = $plan_result->fetch_assoc();
    $current_plan = [
        "active" => true,
        "name" => $plan_row['plan_name'],
        "sessions_left" => $plan_row['sessions_left'],
        "total_sessions" => $plan_row['total_sessions'],
        "expiry" => $plan_row['expiry']
    ];
}
$plan_query->close();

// ================= FETCH NOTIFICATIONS FOR BELL =================
$notif_bell = [];
$unread_count = 0;

$notif_bell_query = $conn->prepare("SELECT id, type, title, message, is_read, DATE_FORMAT(created_at, '%b %d, %Y • %h:%i %p') as time_ago FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 5");
$notif_bell_query->bind_param("i", $user_id);
$notif_bell_query->execute();
$notif_res = $notif_bell_query->get_result();

while ($row = $notif_res->fetch_assoc()) {
    $icon = "bx-bell";
    $icon_bg = "bg-black/10 text-black dark:bg-white/10 dark:text-white";

    $type = strtolower($row['type']);
    if (strpos($type, 'booking') !== false) {
        $icon = "bx-time-five";
        $icon_bg = "bg-orange-500/10 text-orange-500";
    } elseif (strpos($type, 'membership') !== false || strpos($type, 'vip') !== false) {
        $icon = "bx-crown";
        $icon_bg = "bg-accent/10 text-accent";
    } elseif (strpos($type, 'approve') !== false) {
        $icon = "bx-check-double";
        $icon_bg = "bg-green-500/10 text-green-500";
    }

    $is_unread = ($row['is_read'] == 0);
    if ($is_unread) $unread_count++;

    $notif_bell[] = [
        "id" => $row['id'],
        "icon" => $icon,
        "icon_bg" => $icon_bg,
        "title" => $row['title'],
        "message" => $row['message'],
        "time" => $row['time_ago'],
        "is_unread" => $is_unread
    ];
}
$notif_bell_query->close();
?>
<!DOCTYPE html>
<html lang="en" class="h-full">

<head>
    <meta charset="utf-8" />
    <meta content="width=device-width, initial-scale=1.0" name="viewport" />
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="mobile-web-app-capable" content="yes">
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
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <script>
        tailwind.config = {
            darkMode: "class",
            theme: {
                extend: {
                    colors: {
                        accent: "#C6A664",
                        darker: "#0A0A0A",
                        panel: "#121212",
                    },
                    fontFamily: {
                        display: ["Bebas Neue", "cursive"],
                        body: ["Poppins", "sans-serif"],
                    },
                    animation: {
                        'fade-in-up': 'fadeInUp 0.8s cubic-bezier(0.16, 1, 0.3, 1) forwards',
                    },
                    keyframes: {
                        fadeInUp: {
                            '0%': { opacity: '0', transform: 'translateY(20px)' },
                            '100%': { opacity: '1', transform: 'translateY(0)' },
                        }
                    }
                },
            },
        };
    </script>

    <style type="text/tailwindcss">
        @layer base {
            body { @apply font-body bg-[#F4F5F7] dark:bg-darker text-black dark:text-white antialiased min-h-screen transition-colors duration-500 overflow-x-hidden; }
        }
        
        .nav-link { @apply flex items-center gap-4 px-8 py-3 text-black/50 dark:text-white/40 hover:text-accent dark:hover:text-accent transition-all duration-300 border-l-4 border-transparent hover:border-accent hover:bg-accent/5; }
        .nav-link.active { @apply text-accent border-accent bg-accent/5 font-bold; }

        .glass-panel { @apply bg-white/60 dark:bg-panel/60 backdrop-blur-2xl border border-white/40 dark:border-white/5 shadow-xl; }
        
        .text-stroke { -webkit-text-stroke: 1px rgba(0,0,0,0.5); color: transparent; }
        .dark .text-stroke { -webkit-text-stroke: 1px rgba(255,255,255,0.4); color: transparent; }

        /* Custom Scrollbar */
        ::-webkit-scrollbar { width: 4px; height: 4px; }
        ::-webkit-scrollbar-track { @apply bg-[#E5E7EB] dark:bg-[#1A1A1A] rounded-full; }
        ::-webkit-scrollbar-thumb { @apply bg-black/20 dark:bg-white/10 rounded-full transition-colors hover:bg-accent dark:hover:bg-accent; }
        * { scrollbar-width: thin; scrollbar-color: rgba(0,0,0,0.2) transparent; }
        .dark * { scrollbar-color: rgba(255,255,255,0.1) transparent; }

        .anim-delay-100 { animation-delay: 100ms; opacity: 0; }
        .anim-delay-200 { animation-delay: 200ms; opacity: 0; }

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

    <aside id="sidebar" class="fixed inset-y-0 left-0 z-50 w-72 lg:relative lg:translate-x-0 transform -translate-x-full transition-transform duration-300 flex flex-col border-r border-black/5 dark:border-white/5 bg-white dark:bg-[#0A0A0A]">
        <div class="p-10 flex justify-between items-center shrink-0">
            <img src="../public/assets/img/HustleLogoBlack.png" alt="Logo" class="h-8 w-auto dark:invert opacity-90">
            <button onclick="toggleSidebar()" class="lg:hidden text-2xl text-accent"><i class='bx bx-x'></i></button>
        </div>

        <nav class="flex-1 mt-4 overflow-y-auto">
            <p class="px-8 text-[9px] uppercase tracking-[0.4em] font-bold text-black/20 dark:text-white/10 mb-3">Main Menu</p>
            <a href="client_dashboard.php" class="nav-link">
                <i class='bx bxs-dashboard text-xl'></i>
                <span class="text-[11px] uppercase tracking-[0.2em]">Overview</span>
            </a>
            <a href="client_appointments.php" class="nav-link">
                <i class='bx bx-cut text-xl'></i>
                <span class="text-[11px] uppercase tracking-[0.2em]">Appointments</span>
            </a>
            
            <a href="client_bookinghistory.php" class="nav-link">
                <i class='bx bx-calendar-check text-xl'></i>
                <span class="text-[11px] uppercase tracking-[0.2em]">Booking History</span>
            </a>
            <a href="client_membershipplan.php" class="nav-link active">
                <i class='bx bx-shopping-bag text-xl'></i>
                <span class="text-[11px] uppercase tracking-[0.2em]">Membership Plan</span>
            </a>

             <a href="client_notif.php" class="nav-link">
                <i class='bx bx-bell text-xl'></i>
                <span class="text-[11px] uppercase tracking-[0.2em]">Notifications</span>
            </a>

            <p class="px-8 text-[9px] uppercase tracking-[0.4em] font-bold text-black/20 dark:text-white/10 mb-3 mt-8">Finance & Lifestyle</p>
            <a href="client_transactions.php" class="nav-link">
                <i class='bx bx-transfer-alt text-xl'></i>
                <span class="text-[11px] uppercase tracking-[0.2em]">Transactions</span>
            </a>
        
            <a href="client_lookbook.php" class="nav-link">
                <i class='bx bx-images text-xl'></i>
                <span class="text-[11px] uppercase tracking-[0.2em]">Lookbook</span>
            </a>

            <p class="px-8 text-[9px] uppercase tracking-[0.4em] font-bold text-black/20 dark:text-white/10 mb-3 mt-8">Profile Settings</p>
             <a href="client_setting.php" class="nav-link">
                <i class='bx bx-cog text-xl'></i>
                <span class="text-[11px] uppercase tracking-[0.2em]">Settings</span>
            </a>
        </nav>

        <div class="p-8 border-t border-black/5 dark:border-white/5 shrink-0">
            <a href="../auth/logout.php" class="flex items-center gap-4 text-red-600 hover:text-red-500 transition-colors uppercase tracking-[0.2em] text-[10px] font-bold group">
                    <i class='bx bx-log-out-circle text-xl group-hover:-translate-x-1 transition-transform'></i>
                    Sign Out
            </a>
        </div>
    </aside>

    <main class="flex-1 flex flex-col min-w-0 h-full relative">
        <header class="h-16 md:h-20 shrink-0 border-b border-black/5 dark:border-white/5 bg-white/70 dark:bg-[#0A0A0A]/70 backdrop-blur-xl flex items-center justify-between px-4 md:px-12 z-40 sticky top-0">
            <div class="flex items-center gap-3 md:gap-4">
                <button onclick="toggleSidebar()" class="lg:hidden text-2xl text-accent">
                    <i class='bx bx-menu-alt-left'></i>
                </button>
                <div class="flex flex-col">
                    <span class="text-[7px] md:text-[8px] uppercase tracking-[0.4em] text-accent font-bold mb-[-2px]">Main Menu</span>
                    <h1 class="text-base md:text-xl font-display tracking-wide text-black dark:text-white uppercase">
                        Member <span class="text-black/40 dark:text-white/40">Plans</span>
                    </h1>
                </div>
            </div>

            <div class="flex items-center gap-3 md:gap-5">
                <div id="notifBtnContainer" class="relative">
                    <button onclick="toggleNotif()" class="w-8 h-8 md:w-10 md:h-10 rounded-full border border-black/10 dark:border-white/10 flex items-center justify-center text-black/60 hover:text-accent dark:text-white/60 dark:hover:text-accent transition-all bg-white dark:bg-[#121212] shadow-sm hover:shadow-md relative group">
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
                                <p class="text-xs uppercase tracking-wider font-medium">No notifications yet</p>
                            </div>
                            <?php else: ?>
                                <?php foreach($notif_bell as $notif): ?>
                                <div data-id="<?php echo $notif['id']; ?>" class="flex items-start justify-between gap-4 p-5 hover:bg-black/[0.02] dark:hover:bg-white/[0.02] transition-all relative group/item <?php echo !$notif['is_unread'] ? 'opacity-60' : ''; ?>">
                                    <div class="flex gap-4 min-w-0 flex-1">
                                        <div class="w-10 h-10 rounded-xl <?php echo $notif['icon_bg']; ?> flex items-center justify-center shrink-0 shadow-sm">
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
                                                <i class='bx bx-time-five text-[10px]'></i> <?php echo $notif['time']; ?>
                                            </p>
                                        </div>
                                    </div>
                                    <?php if($notif['is_unread']): ?>
                                    <button onclick="markItemAsRead(event, this, <?php echo $notif['id']; ?>)" class="w-8 h-8 rounded-xl border border-black/5 dark:border-white/5 bg-black/[0.02] dark:bg-white/[0.02] hover:bg-green-500/10 hover:text-green-500 dark:hover:bg-green-500/20 dark:hover:text-green-400 flex items-center justify-center text-black/30 dark:text-white/30 transition-all shrink-0 group/btn self-center shadow-sm">
                                        <i class='bx bx-check text-base group-hover/btn:scale-125 transition-transform'></i>
                                    </button>
                                    <?php endif; ?>
                                </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>

                        <div class="p-4 bg-black/[0.02] dark:bg-white/[0.02] text-center hover:bg-accent/5 border-t border-black/5 dark:border-white/5 transition-colors">
                            <a href="client_notif.php" class="text-[10px] uppercase tracking-[0.2em] font-bold text-black/40 dark:text-white/40 hover:text-accent dark:hover:text-accent transition-colors block w-full">View All Notifications</a>
                        </div>
                    </div>
                </div>
            </div>
        </header>

        <div class="flex-1 overflow-y-auto p-4 md:p-10 lg:p-12">
            
            <section class="mb-6 md:mb-10 animate-fade-in-up">
                <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-accent/10 border border-accent/20 mb-3 md:mb-4">
                    <i class='bx bx-crown text-accent'></i>
                    <p class="text-accent text-[8px] md:text-[9px] uppercase tracking-[0.3em] font-bold">Invest In Yourself</p>
                </div>
                <div class="flex flex-col xl:flex-row xl:items-end justify-between gap-3 md:gap-6">
                    <div>
                        <h2 class="text-4xl md:text-6xl font-display leading-[0.9] text-black dark:text-white uppercase tracking-tight">
                            Elevate Your <br class="hidden md:block">
                            <span class="text-transparent bg-clip-text bg-gradient-to-r from-black to-black/50 dark:from-white dark:to-white/50 italic">Hustle Status.</span>
                        </h2>
                    </div>
                    <p class="text-[10px] md:text-sm text-black/40 dark:text-white/40 max-w-md font-medium leading-relaxed xl:text-right">
                        Purchase sessions in bulk to lock in our best rates. Enjoy priority booking, exclusive perks, and seamless cashless visits every time you sit in our chair.
                    </p>
                </div>
            </section>

            <?php if($current_plan['active']): ?>
            <div class="mb-6 md:mb-12 glass-panel rounded-2xl md:rounded-[2rem] p-5 md:p-8 relative overflow-hidden flex flex-wrap md:flex-nowrap items-center justify-between gap-4 md:gap-6 w-full animate-fade-in-up">
                <div class="absolute right-0 top-0 w-64 h-64 bg-accent/10 rounded-full blur-[60px] translate-x-1/3 -translate-y-1/3 pointer-events-none"></div>
                
                <div class="flex items-center gap-4 md:gap-5 w-full md:w-auto relative z-10">
                    <div class="w-12 h-12 md:w-16 md:h-16 rounded-full bg-gradient-to-br from-accent to-yellow-600 flex items-center justify-center text-white shadow-lg shrink-0">
                        <i class='bx bx-check-shield text-2xl md:text-3xl'></i>
                    </div>
                    <div>
                        <p class="text-[8px] md:text-[10px] uppercase tracking-[0.3em] text-black/50 dark:text-white/50 font-bold mb-0.5 md:mb-1">Current Active Plan</p>
                        <h3 class="font-display text-xl md:text-3xl uppercase tracking-wide text-black dark:text-white leading-none"><?php echo $current_plan['name']; ?></h3>
                        <p class="text-[9px] md:text-xs text-black/40 dark:text-white/40 mt-1">Expires on <?php echo $current_plan['expiry']; ?></p>
                    </div>
                </div>

                <div class="w-full md:w-1/3 mt-2 md:mt-0 relative z-10">
                    <div class="flex justify-between items-end mb-2">
                        <span class="text-[9px] md:text-[10px] uppercase tracking-[0.2em] font-bold text-black/60 dark:text-white/60">Sessions Left</span>
                        <span class="font-display text-xl md:text-2xl text-accent leading-none"><?php echo $current_plan['sessions_left']; ?> <span class="text-xs md:text-sm text-black/40 dark:text-white/40">/ <?php echo $current_plan['total_sessions']; ?></span></span>
                    </div>
                    <div class="w-full h-1.5 md:h-2 bg-black/5 dark:bg-white/10 rounded-full overflow-hidden">
                        <?php 
                            $percentage = ($current_plan['sessions_left'] / $current_plan['total_sessions']) * 100;
                        ?>
                        <div class="h-full bg-gradient-to-r from-accent to-yellow-500 rounded-full" style="width: <?php echo $percentage; ?>%;"></div>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <div class="flex md:hidden bg-black/5 dark:bg-white/5 p-1 rounded-xl mb-6 border border-black/5 dark:border-white/5 animate-fade-in-up anim-delay-100">
                <?php foreach($membership_plans as $plan): ?>
                <button onclick="switchMobilePlan('<?php echo $plan['id']; ?>')" id="tab-<?php echo $plan['id']; ?>" class="plan-tab flex-1 py-3 text-[10px] uppercase tracking-widest font-bold rounded-lg transition-all duration-300 <?php echo $plan['is_popular'] ? 'bg-accent text-white shadow-md' : 'text-black/50 dark:text-white/50 hover:bg-black/10 dark:hover:bg-white/10'; ?>">
                    <?php echo $plan['tab_name']; ?>
                </button>
                <?php endforeach; ?>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-6 md:gap-8 animate-fade-in-up anim-delay-200">
                
                <?php foreach($membership_plans as $plan): ?>
                <div id="card-<?php echo $plan['id']; ?>" class="plan-card <?php echo $plan['is_popular'] ? 'flex' : 'hidden'; ?> md:flex flex-col glass-panel rounded-2xl md:rounded-[2.5rem] p-6 md:p-8 relative overflow-hidden transition-all duration-500 hover:-translate-y-2 hover:border-accent/40 dark:hover:border-accent/40 hover:shadow-[0_20px_40px_-15px_rgba(198,166,100,0.2)] group bg-gradient-to-b <?php echo $plan['bg_gradient']; ?> h-auto md:h-full">
                    
                    <?php if($plan['is_popular']): ?>
                        <div class="absolute top-0 inset-x-0 h-1 bg-gradient-to-r from-accent via-yellow-400 to-accent"></div>
                        <div class="absolute top-4 right-4 md:top-6 md:right-6">
                            <span class="px-2.5 py-1 bg-accent text-white text-[7px] md:text-[9px] uppercase tracking-[0.2em] font-bold rounded-full shadow-md">Most Popular</span>
                        </div>
                    <?php endif; ?>

                    <div class="absolute inset-0 opacity-[0.02] mix-blend-overlay pointer-events-none" style="background-image: url('data:image/svg+xml,%3Csvg viewBox=%220 0 200 200%22 xmlns=%22http://www.w3.org/2000/svg%22%3E%3Cfilter id=%22noiseFilter%22%3E%3CfeTurbulence type=%22fractalNoise%22 baseFrequency=%220.65%22 numOctaves=%223%22 stitchTiles=%22stitch%22/%3E%3C/filter%3E%3Crect width=%22100%25%22 height=%22100%25%22 filter=%22url(%23noiseFilter)%22/%3E%3C/svg%3E');"></div>

                    <div class="relative z-10 flex-1">
                        <h3 class="font-display text-2xl md:text-3xl uppercase tracking-wide text-black dark:text-white mb-2 pr-16 md:pr-0">
                            <?php echo $plan['name']; ?>
                        </h3>
                        <p class="text-[10px] md:text-xs text-black/50 dark:text-white/40 min-h-[3rem] mb-4 md:mb-6">
                            <?php echo $plan['description']; ?>
                        </p>

                        <div class="mb-4 md:mb-6 pb-4 md:pb-6 border-b border-black/5 dark:border-white/5">
                            <div class="flex items-baseline gap-1">
                                <span class="font-display text-4xl md:text-5xl text-black dark:text-white tracking-tighter">₱<?php echo number_format($plan['price']); ?></span>
                                <span class="text-[10px] md:text-xs uppercase tracking-widest text-black/40 dark:text-white/40 font-bold">/ <?php echo $plan['sessions']; ?> Sessions</span>
                            </div>
                            <p class="text-[9px] uppercase tracking-[0.2em] text-accent font-bold mt-1 md:mt-2"><i class='bx bx-time-five'></i> <?php echo $plan['duration']; ?></p>
                        </div>

                        <ul class="space-y-3 md:space-y-4 mb-6 md:mb-8">
                            <?php foreach($plan['features'] as $feature): ?>
                            <li class="flex items-start gap-2.5 md:gap-3 text-[11px] md:text-xs text-black/70 dark:text-white/70 font-medium leading-tight">
                                <div class="w-4 h-4 md:w-4 md:h-4 rounded-full bg-accent/10 flex items-center justify-center shrink-0 mt-0.5">
                                    <i class='bx bx-check text-[10px] md:text-[10px] text-accent'></i>
                                </div>
                                <?php echo $feature; ?>
                            </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>

                    <div class="relative z-10 mt-auto pt-2">
                        <button type="button" onclick="checkoutPlan('<?php echo $plan['id']; ?>', '<?php echo $plan['name']; ?>', <?php echo $plan['price']; ?>)" id="btn-<?php echo $plan['id']; ?>" class="w-full py-4 <?php echo $plan['is_popular'] ? 'bg-gradient-to-r from-accent to-yellow-600 text-white border-transparent' : 'bg-transparent text-black dark:text-white border border-black/10 dark:border-white/10 hover:border-accent dark:hover:border-accent'; ?> rounded-xl font-bold uppercase tracking-[0.2em] text-[10px] md:text-xs transition-all shadow-sm hover:shadow-md flex items-center justify-center gap-2 group/btn">
                            <?php echo $plan['is_popular'] ? 'Acquire VIP Plan' : 'Select Package'; ?>
                            <i class='bx bx-right-arrow-alt text-base md:text-lg group-hover/btn:translate-x-1 transition-transform'></i>
                        </button>
                    </div>

                </div>
                <?php endforeach; ?>

            </div>

            <footer class="mt-8 md:mt-16 py-6 md:py-8 flex flex-col md:flex-row justify-between items-center gap-4 opacity-40 hover:opacity-100 transition-opacity animate-fade-in-up anim-delay-200">
                <p class="text-[8px] md:text-[9px] uppercase tracking-[0.5em] font-bold text-center">Hustle Friends Co. ® 2026</p>
                <div class="flex items-center gap-2">
                    <div class="h-[1px] w-6 md:w-8 bg-black dark:bg-white"></div>
                    <p class="text-[8px] md:text-[9px] uppercase tracking-[0.5em] font-bold text-accent text-center">Work Hard • Stay Sharp</p>
                    <div class="h-[1px] w-6 md:w-8 bg-black dark:bg-white"></div>
                </div>
            </footer>
        </div>
    </main>

    <div id="overlay" onclick="toggleSidebar()" class="fixed inset-0 bg-black/60 backdrop-blur-sm z-40 hidden transition-opacity duration-300"></div>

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
                globalBadge.classList.remove('hidden');
                textBadge.textContent = `${newCount} New`;
                textBadge.className = "text-[9px] font-bold uppercase tracking-widest text-accent bg-accent/10 px-2.5 py-1 rounded-full border border-accent/20";
                bellIcon.classList.add('animate-bell');
            } else {
                globalBadge.classList.add('hidden');
                textBadge.textContent = "0 New";
                textBadge.className = "text-[9px] font-bold uppercase tracking-widest text-black/30 dark:text-white/30 bg-black/5 dark:bg-white/5 px-2.5 py-1 rounded-full";
                bellIcon.classList.remove('animate-bell');
            }
        }

        function markItemAsRead(event, buttonElement, id) {
            event.stopPropagation();
            const item = buttonElement.closest('.group\\/item');
            const unreadDot = item.querySelector('.unread-dot');
            
            if (unreadDot) {
                unreadDot.style.transition = 'all 0.3s cubic-bezier(0.4, 0, 0.2, 1)';
                unreadDot.style.opacity = '0';
                unreadDot.style.transform = 'scale(0)';
                setTimeout(() => unreadDot.remove(), 300);
            }
            
            buttonElement.innerHTML = "<i class='bx bx-check-double text-green-500 text-base scale-110 transition-transform animate-pulse'></i>";
            buttonElement.disabled = true;
            buttonElement.className = "w-8 h-8 rounded-xl border border-green-500/20 bg-green-500/5 flex items-center justify-center text-green-500 shrink-0 self-center";
            item.classList.add('opacity-60');

            const textBadge = document.getElementById('dropdownCountBadge');
            let currentCount = parseInt(textBadge.textContent) || 0;
            if (currentCount > 0) {
                currentCount--;
                updateBadges(currentCount);
            }

            fetch('client_notif.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'mark_read_id=' + id
            });
        }

        function checkNewNotificationsRealtime() {
            fetch('client_notif.php?action=get_unread_count')
                .then(res => res.json())
                .then(data => {
                    if(data && typeof data.unread_count !== 'undefined') {
                        updateBadges(data.unread_count);
                    }
                })
                .catch(err => console.log("Realtime connection heartbeat active."));
        }
        setInterval(checkNewNotificationsRealtime, 10000);

        document.addEventListener('click', function(event) {
            const notifBtn = document.getElementById('notifBtnContainer');
            const notifDropdown = document.getElementById('notifDropdown');
            if (notifBtn && !notifBtn.contains(event.target)) {
                if(notifDropdown && !notifDropdown.classList.contains('hidden')) {
                    notifDropdown.classList.remove('scale-100', 'opacity-100');
                    notifDropdown.classList.add('scale-95', 'opacity-0');
                    setTimeout(() => {
                        notifDropdown.classList.add('hidden');
                    }, 200);
                }
            }
        });

        // --- MOBILE TABS LOGIC --- //
        function switchMobilePlan(planId) {
            document.querySelectorAll('.plan-tab').forEach(tab => {
                tab.classList.remove('bg-accent', 'text-white', 'shadow-md');
                tab.classList.add('text-black/50', 'dark:text-white/50', 'hover:bg-black/10', 'dark:hover:bg-white/10');
            });

            const activeTab = document.getElementById('tab-' + planId);
            activeTab.classList.remove('text-black/50', 'dark:text-white/50', 'hover:bg-black/10', 'dark:hover:bg-white/10');
            activeTab.classList.add('bg-accent', 'text-white', 'shadow-md');

            document.querySelectorAll('.plan-card').forEach(card => {
                card.classList.remove('flex');
                card.classList.add('hidden');
            });

            const targetCard = document.getElementById('card-' + planId);
            targetCard.classList.remove('hidden');
            targetCard.classList.add('flex');
        }

        // --- SWEET ALERT THEME --- //
        function getSwalTheme() {
            const isDark = document.documentElement.classList.contains('dark');
            return {
                background: isDark ? '#151515' : '#F9F8F6',
                color: isDark ? '#FFFFFF' : '#000000',
                customClass: { popup: 'rounded-[2.5rem] border border-black/5 dark:border-white/10 p-8 shadow-2xl', confirmButton: 'px-8 py-4 bg-accent text-black font-bold uppercase text-[10px] rounded-xl' }
            };
        }

        // --- PAYMONGO CHECKOUT AJAX FUNCTION --- //
        async function checkoutPlan(planId, planName, price) {
            const btn = document.getElementById('btn-' + planId);
            const originalText = btn.innerHTML;
            btn.innerHTML = "<i class='bx bx-loader-alt bx-spin text-lg'></i> PROCESSING...";
            btn.disabled = true;

            try {
                const response = await fetch('process_plan_payment.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ plan_id: planId, plan_name: planName, price: price })
                });
                const data = await response.json();

                if(data.success && data.redirect_url) {
                    window.location.href = data.redirect_url; // Ipapadala ka sa PayMongo secure page
                } else {
                    Swal.fire({ title: '<span class="font-display text-2xl tracking-wider text-red-500">GATEWAY ERROR</span>', html: `<p class="text-xs font-semibold opacity-70 mt-2">${data.message}</p>`, icon: 'error', confirmButtonText: 'RETRY', confirmButtonColor: '#C6A664', ...getSwalTheme() });
                    btn.innerHTML = originalText; btn.disabled = false;
                }
            } catch (err) {
                Swal.fire({ title: '<span class="font-display text-2xl tracking-wider text-red-500">NETWORK ERROR</span>', html: '<p class="text-xs font-semibold opacity-70 mt-2">Cannot connect to secure gateway.</p>', icon: 'error', confirmButtonText: 'DISMISS', confirmButtonColor: '#C6A664', ...getSwalTheme() });
                btn.innerHTML = originalText; btn.disabled = false;
            }
        }

        // --- ALERT AFTER SUCCESSFUL PAYMENT RETURN --- //
        window.addEventListener('DOMContentLoaded', () => {
            const alertType = "<?= $alert_trigger ?>";
            if (alertType === 'success') {
                Swal.fire({
                    title: '<span class="font-display text-2xl tracking-wider text-accent">MEMBERSHIP SECURED</span>',
                    html: '<p class="text-xs font-semibold opacity-70 mt-2">Tagumpay! Naka-activate na ang iyong VIP Membership Plan. Pwede mo na magamit ang iyong sessions sa bookings space.</p>',
                    icon: 'success',
                    confirmButtonText: 'AWESOME',
                    confirmButtonColor: '#C6A664',
                    ...getSwalTheme()
                });
            }
        });
    </script>
</body>
</html>