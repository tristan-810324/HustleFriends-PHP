<?php
session_start();
date_default_timezone_set('Asia/Manila');
require_once("../config/db.php");

// Security Check
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'client') {
    header("Location: ../auth/login.php");
    exit;
}

$username = $_SESSION['username'];
$email = $_SESSION['email'];
$user_id = $_SESSION['user_id'];
$page_title = "BOOKING HISTORY ® HUSTLE FRIENDS";

// ================= FETCH ALL APPOINTMENTS HISTORY =================
$my_history = [];
$history_fetch = $conn->prepare("SELECT booking_id as id, service, DATE_FORMAT(date, '%M %d, %Y') as formatted_date, DATE_FORMAT(time, '%h:%i %p') as formatted_time, barber, status, notes FROM appointments WHERE user_id = ? ORDER BY date DESC, time DESC");
$history_fetch->bind_param("i", $user_id);
$history_fetch->execute();
$history_result = $history_fetch->get_result();
if($history_result->num_rows > 0) {
    while($r = $history_result->fetch_assoc()) {
        $my_history[] = [
            "id" => $r['id'],
            "service" => $r['service'],
            "date" => $r['formatted_date'],
            "time" => $r['formatted_time'],
            "barber" => $r['barber'],
            "status" => $r['status'],
            "notes" => $r['notes']
        ];
    }
}
$history_fetch->close();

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

    <script>
        tailwind.config = {
            darkMode: "class",
            theme: {
                extend: {
                    colors: {
                        accent: "#C6A664",
                        darker: "#0A0A0A",
                        panel: "#121212",
                        inputdark: "#1A1A1A",
                    },
                    fontFamily: {
                        display: ["Bebas Neue", "cursive"],
                        body: ["Poppins", "sans-serif"],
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
            body { @apply font-body bg-[#F4F5F7] dark:bg-darker text-black dark:text-white antialiased min-h-screen transition-colors duration-500 overflow-x-hidden; }
        }
        
        .nav-link { @apply flex items-center gap-4 px-8 py-3 text-black/50 dark:text-white/40 hover:text-accent dark:hover:text-accent transition-all duration-300 border-l-4 border-transparent hover:border-accent hover:bg-accent/5; }
        .nav-link.active { @apply text-accent border-accent bg-accent/5 font-bold; }

        .glass-panel { @apply bg-white/60 dark:bg-panel/60 backdrop-blur-2xl border border-white/40 dark:border-white/5 shadow-xl; }
        
        /* Custom Scrollbar */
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

    <aside id="sidebar" class="fixed inset-y-0 left-0 z-50 w-72 lg:relative lg:translate-x-0 transform -translate-x-full transition-transform duration-300 flex flex-col border-r border-black/5 dark:border-white/5 bg-white dark:bg-[#0A0A0A] shrink-0">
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
            <a href="client_bookinghistory.php" class="nav-link active">
                <i class='bx bx-calendar-check text-xl'></i>
                <span class="text-[11px] uppercase tracking-[0.2em]">Booking History</span>
            </a>
            <a href="client_membershipplan.php" class="nav-link">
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
                        Booking <span class="text-black/40 dark:text-white/40">History</span>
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

        <div class="flex-1 overflow-y-auto p-4 md:p-10 lg:p-12 relative">
            
            <div class="max-w-7xl mx-auto">
                <section class="mb-6 md:mb-10 lg:mb-12 animate-fade-in-up">
                    <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-accent/10 border border-accent/20 mb-3 md:mb-4 lg:mb-5">
                        <i class='bx bx-history text-accent'></i>
                        <p class="text-accent text-[8px] md:text-[9px] lg:text-[10px] uppercase tracking-[0.3em] font-bold">Your Journey</p>
                    </div>
                    <div class="flex flex-col xl:flex-row xl:items-end justify-between gap-3 md:gap-6">
                        <div>
                            <h2 class="text-3xl md:text-5xl lg:text-6xl font-display leading-[0.9] text-black dark:text-white uppercase tracking-tight">
                                Review <br class="hidden md:block">
                                <span class="text-transparent bg-clip-text bg-gradient-to-r from-black to-black/50 dark:from-white dark:to-white/50 italic">Your Sessions.</span>
                            </h2>
                        </div>
                        <p class="text-[10px] md:text-xs lg:text-sm text-black/40 dark:text-white/40 max-w-lg font-medium leading-relaxed xl:text-right">
                            Keep track of your past and upcoming appointments. View status, details, and the barbers who handled your grooming sessions.
                        </p>
                    </div>
                </section>

                <?php if(empty($my_history)): ?>
                    <div class="glass-panel rounded-2xl md:rounded-[2.5rem] p-10 md:p-16 lg:p-24 flex flex-col items-center justify-center text-center opacity-70 border-dashed border-2 animate-fade-in-up anim-delay-100">
                        <i class='bx bx-box text-5xl md:text-6xl lg:text-7xl text-black/20 dark:text-white/20 mb-4 lg:mb-6'></i>
                        <h3 class="font-display text-xl md:text-2xl lg:text-3xl tracking-widest uppercase text-black/60 dark:text-white/60 mb-2">No History Found</h3>
                        <p class="text-[10px] md:text-xs lg:text-sm font-medium text-black/40 dark:text-white/40 max-w-sm lg:max-w-md">You haven't booked any appointments yet. Head over to the appointments page to schedule your first session.</p>
                        <a href="client_appointments.php" class="mt-6 lg:mt-8 px-6 lg:px-8 py-3 lg:py-4 bg-accent text-black font-bold uppercase tracking-[0.2em] text-[10px] lg:text-xs rounded-xl hover:bg-yellow-600 transition-colors shadow-lg hover:shadow-accent/40">Book Now</a>
                    </div>
                <?php else: ?>
                    
                    <div class="relative inline-block mb-6 animate-fade-in-up anim-delay-100 z-30" id="filterDropdownContainer">
                        <button onclick="toggleFilterDropdown()" class="flex items-center justify-between gap-4 px-6 py-3 rounded-xl bg-white dark:bg-[#141414] border border-black/10 dark:border-white/10 text-black dark:text-white shadow-sm hover:shadow-md transition-all font-semibold tracking-wider text-[11px] uppercase min-w-[200px]">
                            <span class="flex items-center gap-2">
                                <i class='bx bx-filter-alt text-accent text-base'></i>
                                <span id="activeFilterLabel">All Bookings</span>
                            </span>
                            <i id="filterCaret" class='bx bx-chevron-down text-base transition-transform duration-300'></i>
                        </button>
                        
                        <div id="filterDropdownMenu" class="hidden absolute left-0 mt-2 w-56 bg-white/95 dark:bg-[#141414]/95 backdrop-blur-xl border border-black/10 dark:border-white/10 rounded-2xl shadow-xl overflow-hidden transform scale-95 opacity-0 transition-all duration-200">
                            <div class="py-1.5 divide-y divide-black/5 dark:divide-white/5">
                                <button onclick="selectFilterOption('All', 'All Bookings', this)" class="filter-option-item w-full text-left px-5 py-3 text-[11px] font-bold uppercase tracking-widest text-accent bg-accent/5 flex items-center justify-between">
                                    <span>All Bookings</span>
                                    <i class='bx bx-check text-base'></i>
                                </button>
                                <button onclick="selectFilterOption('Pending', 'Pending', this)" class="filter-option-item w-full text-left px-5 py-3 text-[11px] font-bold uppercase tracking-widest text-black/60 dark:text-white/60 hover:bg-black/[0.02] dark:hover:bg-white/[0.02] hover:text-accent flex items-center justify-between">
                                    <span>Pending</span>
                                </button>
                                <button onclick="selectFilterOption('Approved', 'Approved', this)" class="filter-option-item w-full text-left px-5 py-3 text-[11px] font-bold uppercase tracking-widest text-black/60 dark:text-white/60 hover:bg-black/[0.02] dark:hover:bg-white/[0.02] hover:text-accent flex items-center justify-between">
                                    <span>Approved</span>
                                </button>
                                <button onclick="selectFilterOption('Completed', 'Completed', this)" class="filter-option-item w-full text-left px-5 py-3 text-[11px] font-bold uppercase tracking-widest text-black/60 dark:text-white/60 hover:bg-black/[0.02] dark:hover:bg-white/[0.02] hover:text-accent flex items-center justify-between">
                                    <span>Completed</span>
                                </button>
                            </div>
                        </div>
                    </div>

                    <div id="emptyFilterState" class="hidden glass-panel rounded-2xl md:rounded-[2rem] p-10 flex flex-col items-center justify-center text-center border-dashed border-2">
                        <i class='bx bx-search-alt text-4xl text-black/20 dark:text-white/20 mb-3'></i>
                        <h3 class="font-display text-xl tracking-widest uppercase text-black/60 dark:text-white/60">No matching records</h3>
                        <p class="text-[10px] font-medium text-black/40 dark:text-white/40 mt-1">Try selecting a different status filter.</p>
                    </div>

                    <div id="historyContainer" class="space-y-4 md:space-y-5 lg:space-y-6 w-full">
                        <?php foreach($my_history as $index => $history): ?>
                            
                            <div data-status="<?php echo $history['status']; ?>" class="history-card hidden glass-panel rounded-2xl md:rounded-[2rem] p-4 sm:p-6 lg:p-8 flex flex-col xl:flex-row justify-between gap-4 md:gap-5 lg:gap-8 transition-all duration-300 hover:border-accent/50 hover:shadow-2xl hover:shadow-accent/5 hover:-translate-y-1 group relative overflow-hidden">
                                
                                <div class="absolute -right-20 -top-20 w-40 h-40 bg-accent/5 rounded-full blur-[40px] pointer-events-none group-hover:bg-accent/10 transition-colors"></div>

                                <div class="flex flex-col md:flex-row gap-4 sm:gap-5 lg:gap-8 items-start md:items-center relative z-10 w-full xl:w-auto xl:flex-1">
                                    
                                    <div class="flex flex-row md:flex-col items-center justify-between w-full md:w-auto shrink-0 md:border-r border-black/5 dark:border-white/5 md:pr-6 lg:pr-8 gap-3 sm:gap-4">
                                        <div class="w-10 h-10 sm:w-12 sm:h-12 md:w-16 md:h-16 lg:w-20 lg:h-20 rounded-full flex items-center justify-center text-lg md:text-2xl lg:text-3xl transition-transform group-hover:scale-110 duration-300
                                            <?php 
                                                if($history['status'] === 'Completed') echo 'bg-blue-500/10 text-blue-500';
                                                elseif($history['status'] === 'Approved') echo 'bg-green-500/10 text-green-500';
                                                elseif($history['status'] === 'Pending') echo 'bg-orange-500/10 text-orange-500';
                                                else echo 'bg-red-500/10 text-red-500';
                                            ?>
                                        ">
                                            <?php 
                                                if($history['status'] === 'Completed') echo "<i class='bx bx-check-double'></i>";
                                                elseif($history['status'] === 'Approved') echo "<i class='bx bx-calendar-check'></i>";
                                                elseif($history['status'] === 'Pending') echo "<i class='bx bx-time-five'></i>";
                                                else echo "<i class='bx bx-x-circle'></i>";
                                            ?>
                                        </div>
                                        
                                        <div>
                                            <?php if($history['status'] === 'Pending'): ?>
                                                <span class="px-2.5 py-1 bg-orange-500/10 text-orange-600 dark:text-orange-400 border border-orange-500/20 rounded-md text-[9px] uppercase tracking-[0.1em] font-bold">Pending</span>
                                            <?php elseif($history['status'] === 'Approved'): ?>
                                                <span class="px-2.5 py-1 bg-green-500/10 text-green-600 dark:text-green-400 border border-green-500/20 rounded-md text-[9px] uppercase tracking-[0.1em] font-bold">Approved</span>
                                            <?php elseif($history['status'] === 'Completed'): ?>
                                                <span class="px-2.5 py-1 bg-blue-500/10 text-blue-600 dark:text-blue-400 border border-blue-500/20 rounded-md text-[9px] uppercase tracking-[0.1em] font-bold">Completed</span>
                                            <?php else: ?>
                                                <span class="px-2.5 py-1 bg-red-500/10 text-red-600 dark:text-red-400 border border-red-500/20 rounded-md text-[9px] uppercase tracking-[0.1em] font-bold"><?php echo $history['status']; ?></span>
                                            <?php endif; ?>
                                        </div>
                                    </div>

                                    <div class="flex-1 w-full grid grid-cols-1 md:grid-cols-2 gap-3 md:gap-4 lg:gap-8">
                                        <div class="space-y-0.5 lg:space-y-2">
                                            <p class="text-[9px] md:text-[10px] lg:text-[11px] font-bold uppercase tracking-[0.2em] text-accent"><?php echo $history['id']; ?></p>
                                            <h4 class="text-sm sm:text-base md:text-lg lg:text-xl font-bold text-black dark:text-white leading-tight"><?php echo $history['service']; ?></h4>
                                            <div class="flex items-center gap-1.5 text-xs lg:text-base text-black/60 dark:text-white/60 font-medium mt-0.5">
                                                <i class='bx bx-user text-accent text-xs sm:text-sm'></i>
                                                <span>Barber: <?php echo $history['barber']; ?></span>
                                            </div>
                                        </div>

                                        <div class="flex flex-row md:flex-col items-center md:items-start justify-between md:justify-center gap-2 border-t border-black/5 dark:border-white/5 pt-2.5 md:pt-0 md:border-0">
                                            <div class="flex items-center gap-2 group/item cursor-default">
                                                <div class="w-7 h-7 sm:w-8 sm:h-8 lg:w-10 lg:h-10 rounded-lg bg-black/5 dark:bg-white/5 flex items-center justify-center shrink-0 group-hover/item:bg-accent/20 group-hover/item:text-accent transition-colors">
                                                    <i class='bx bx-calendar text-black/60 dark:text-white/60 group-hover/item:text-accent transition-colors text-sm lg:text-lg'></i>
                                                </div>
                                                <div>
                                                    <p class="hidden sm:block text-[8px] lg:text-[9px] uppercase tracking-widest text-black/40 dark:text-white/40 font-bold">Date</p>
                                                    <p class="text-xs lg:text-base font-semibold text-black dark:text-white"><?php echo $history['date']; ?></p>
                                                </div>
                                            </div>
                                            
                                            <div class="flex items-center gap-2 group/item cursor-default">
                                                <div class="w-7 h-7 sm:w-8 sm:h-8 lg:w-10 lg:h-10 rounded-lg bg-black/5 dark:bg-white/5 flex items-center justify-center shrink-0 group-hover/item:bg-accent/20 group-hover/item:text-accent transition-colors">
                                                    <i class='bx bx-time-five text-black/60 dark:text-white/60 group-hover/item:text-accent transition-colors text-sm lg:text-lg'></i>
                                                </div>
                                                <div>
                                                    <p class="hidden sm:block text-[8px] lg:text-[9px] uppercase tracking-widest text-black/40 dark:text-white/40 font-bold">Time</p>
                                                    <p class="text-xs lg:text-base font-semibold text-black dark:text-white"><?php echo $history['time']; ?></p>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                </div>
                                
                                <?php if(!empty($history['notes'])): ?>
                                    <div class="mt-2 xl:mt-0 xl:ml-auto w-full xl:w-72 flex items-center bg-black/5 dark:bg-white/5 rounded-xl p-3.5 lg:p-5 border border-black/5 dark:border-white/5 relative z-10 shrink-0">
                                        <div class="text-[10px] md:text-[11px] lg:text-xs text-black/60 dark:text-white/60 leading-relaxed italic w-full">
                                            <div class="flex items-center gap-1.5 mb-1 lg:mb-2">
                                                <i class='bx bx-edit-alt text-accent text-xs lg:text-sm'></i>
                                                <span class="font-bold text-accent not-italic uppercase tracking-widest text-[8px] lg:text-[9px]">Special Request</span>
                                            </div>
                                            "<?php echo htmlspecialchars($history['notes']); ?>"
                                        </div>
                                    </div>
                                <?php endif; ?>

                            </div>
                        <?php endforeach; ?>
                    </div>

                    <div id="loadMoreContainer" class="hidden mt-8 flex justify-center pb-4">
                        <button onclick="loadMore()" class="group flex items-center gap-3 px-8 py-3 rounded-full border border-black/10 dark:border-white/10 bg-white/50 dark:bg-white/5 text-black/60 dark:text-white/60 hover:text-accent hover:border-accent/50 transition-all hover:shadow-lg">
                            <span class="text-[10px] uppercase tracking-[0.2em] font-bold">Load More</span>
                            <i class='bx bx-down-arrow-alt text-lg group-hover:translate-y-1 transition-transform'></i>
                        </button>
                    </div>

                <?php endif; ?>

            </div>

            <footer class="mt-8 md:mt-16 lg:mt-20 py-6 md:py-8 flex flex-col md:flex-row justify-between items-center gap-4 opacity-40 hover:opacity-100 transition-opacity animate-fade-in-up anim-delay-200">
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

        function toggleFilterDropdown() {
            const menu = document.getElementById('filterDropdownMenu');
            const caret = document.getElementById('filterCaret');
            
            if (menu.classList.contains('hidden')) {
                menu.classList.remove('hidden');
                caret.classList.add('rotate-180');
                setTimeout(() => {
                    menu.classList.remove('scale-95', 'opacity-0');
                    menu.classList.add('scale-100', 'opacity-100');
                }, 10);
            } else {
                closeFilterDropdown();
            }
        }

        function closeFilterDropdown() {
            const menu = document.getElementById('filterDropdownMenu');
            const caret = document.getElementById('filterCaret');
            if(menu) {
                menu.classList.remove('scale-100', 'opacity-100');
                menu.classList.add('scale-95', 'opacity-0');
                caret.classList.remove('rotate-180');
                setTimeout(() => {
                    menu.classList.add('hidden');
                }, 200);
            }
        }

        function selectFilterOption(status, labelText, element) {
            currentFilter = status;
            currentlyShown = batchSize; 
            
            document.getElementById('activeFilterLabel').textContent = labelText;
            
            document.querySelectorAll('.filter-option-item').forEach(item => {
                item.className = "filter-option-item w-full text-left px-5 py-3 text-[11px] font-bold uppercase tracking-widest text-black/60 dark:text-white/60 hover:bg-black/[0.02] dark:hover:bg-white/[0.02] hover:text-accent flex items-center justify-between";
                const checkIcon = item.querySelector('i');
                if (checkIcon) checkIcon.remove();
            });
            
            element.className = "filter-option-item w-full text-left px-5 py-3 text-[11px] font-bold uppercase tracking-widest text-accent bg-accent/5 flex items-center justify-between";
            element.insertAdjacentHTML('beforeend', "<i class='bx bx-check text-base'></i>");
            
            closeFilterDropdown();
            updateList();
        }

        document.addEventListener('click', function(event) {
            const notifBtn = document.getElementById('notifBtnContainer');
            const notifDropdown = document.getElementById('notifDropdown');
            if (notifBtn && !notifBtn.contains(event.target)) {
                if(notifDropdown && !notifDropdown.classList.contains('hidden')) {
                    notifDropdown.classList.remove('scale-100', 'opacity-100');
                    notifDropdown.classList.add('scale-95', 'opacity-0');
                    setTimeout(() => notifDropdown.classList.add('hidden'), 200);
                }
            }

            const filterContainer = document.getElementById('filterDropdownContainer');
            if (filterContainer && !filterContainer.contains(event.target)) {
                closeFilterDropdown();
            }
        });

        let currentFilter = 'All';
        const batchSize = 5; 
        let currentlyShown = batchSize;

        function updateList() {
            const cards = document.querySelectorAll('.history-card');
            const loadMoreContainer = document.getElementById('loadMoreContainer');
            const emptyFilterState = document.getElementById('emptyFilterState');
            
            let visibleCount = 0;
            let totalMatch = 0;

            cards.forEach(card => {
                const status = card.getAttribute('data-status');
                
                if (currentFilter === 'All' || status === currentFilter) {
                    totalMatch++;
                    
                    if (visibleCount < currentlyShown) {
                        card.classList.remove('hidden');
                        card.classList.add('animate-fade-in-up'); 
                        visibleCount++;
                    } else {
                        card.classList.add('hidden');
                        card.classList.remove('animate-fade-in-up');
                    }
                } else {
                    card.classList.add('hidden');
                    card.classList.remove('animate-fade-in-up');
                }
            });

            if (visibleCount >= totalMatch || totalMatch === 0) {
                loadMoreContainer.classList.add('hidden');
                loadMoreContainer.classList.remove('flex');
            } else {
                loadMoreContainer.classList.remove('hidden');
                loadMoreContainer.classList.add('flex');
            }
            
            if(totalMatch === 0) {
                emptyFilterState.classList.remove('hidden');
                emptyFilterState.classList.add('flex');
            } else {
                emptyFilterState.classList.add('hidden');
                emptyFilterState.classList.remove('flex');
            }
        }

        function loadMore() {
            currentlyShown += batchSize; 
            updateList();
        }

        window.addEventListener('DOMContentLoaded', () => {
            if(document.querySelectorAll('.history-card').length > 0) {
                updateList();
            }
        });
    </script>
</body>
</html>