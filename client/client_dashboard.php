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
$page_title = "DASHBOARD ® HUSTLE FRIENDS";

// ================= FETCH USER SINCE YEAR =================
$since_year = date("Y");
$user_q = $conn->prepare("SELECT created_at FROM users WHERE id = ?");
$user_q->bind_param("i", $user_id);
$user_q->execute();
$res_u = $user_q->get_result();
if ($r = $res_u->fetch_assoc()) {
    if (!empty($r['created_at'])) {
        $since_year = date('Y', strtotime($r['created_at']));
    }
}
$user_q->close();

// ================= FETCH ACTIVE PLAN =================
$expire_stmt = $conn->prepare("UPDATE user_memberships SET status = 'Expired' WHERE user_id = ? AND status = 'Active' AND expiry_date < CURRENT_DATE()");
$expire_stmt->bind_param("i", $user_id);
$expire_stmt->execute();
$expire_stmt->close();

$current_plan = [
    "active" => false, 
    "name" => "STANDARD", 
    "sessions_left" => 0, 
    "total_sessions" => 0, 
    "expiry" => "N/A"
];

$plan_query = $conn->prepare("SELECT plan_name, sessions_left, total_sessions, DATE_FORMAT(expiry_date, '%b %d, %Y') as expiry FROM user_memberships WHERE user_id = ? AND status = 'Active' AND sessions_left > 0 ORDER BY id DESC LIMIT 1");
$plan_query->bind_param("i", $user_id);
$plan_query->execute();
$plan_result = $plan_query->get_result();

if ($plan_result->num_rows > 0) {
    $plan_row = $plan_result->fetch_assoc();
    $clean_name = str_ireplace('Hustle ', '', $plan_row['plan_name']);
    $clean_name = str_ireplace(' Annual', '', $clean_name);
    
    $current_plan = [
        "active" => true,
        "name" => strtoupper($clean_name),
        "sessions_left" => $plan_row['sessions_left'],
        "total_sessions" => $plan_row['total_sessions'],
        "expiry" => $plan_row['expiry']
    ];
}
$plan_query->close();

// ================= FETCH TOTAL BOOKINGS =================
$total_bookings = "00";
$count_q = $conn->prepare("SELECT COUNT(*) as total FROM appointments WHERE user_id = ?");
$count_q->bind_param("i", $user_id);
$count_q->execute();
$res_c = $count_q->get_result();
if($c = $res_c->fetch_assoc()) {
    $total_bookings = str_pad($c['total'], 2, '0', STR_PAD_LEFT);
}
$count_q->close();

// ================= FETCH RECENT HUSTLES (LIMIT 4) =================
$recent_hustles = [];
$apt_fetch = $conn->prepare("SELECT booking_id, service, DATE_FORMAT(date, '%b %d, %Y') as short_date, DATE_FORMAT(time, '%h:%i %p') as apt_time, status, payment_status FROM appointments WHERE user_id = ? ORDER BY date DESC, time DESC LIMIT 4");
$apt_fetch->bind_param("i", $user_id);
$apt_fetch->execute();
$apt_res = $apt_fetch->get_result();
while($row = $apt_res->fetch_assoc()) {
    $recent_hustles[] = $row;
}
$apt_fetch->close();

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
                    },
                    fontFamily: {
                        display: ["Bebas Neue", "cursive"],
                        body: ["Poppins", "sans-serif"],
                    },
                    animation: {
                        'fade-in-up': 'fadeInUp 0.8s cubic-bezier(0.16, 1, 0.3, 1) forwards',
                        'shimmer': 'shimmer 3s linear infinite',
                    },
                    keyframes: {
                        fadeInUp: {
                            '0%': { opacity: '0', transform: 'translateY(20px)' },
                            '100%': { opacity: '1', transform: 'translateY(0)' },
                        },
                        shimmer: {
                            '0%': { backgroundPosition: '200% center' },
                            '100%': { backgroundPosition: '-200% center' },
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
        
        .text-stroke { -webkit-text-stroke: 1px rgba(0,0,0,0.5); color: transparent; }
        .dark .text-stroke { -webkit-text-stroke: 1px rgba(255,255,255,0.4); color: transparent; }
        
        .nav-link { @apply flex items-center gap-4 px-8 py-3 text-black/50 dark:text-white/40 hover:text-accent dark:hover:text-accent transition-all duration-300 border-l-4 border-transparent hover:border-accent hover:bg-accent/5; }
        .nav-link.active { @apply text-accent border-accent bg-accent/5 font-bold; }

        .glass-panel { @apply bg-white/60 dark:bg-panel/60 backdrop-blur-2xl border border-white/40 dark:border-white/5 shadow-xl; }

        ::-webkit-scrollbar { width: 4px; height: 4px; }
        ::-webkit-scrollbar-track { @apply bg-[#E5E7EB] dark:bg-[#1A1A1A] rounded-full; }
        ::-webkit-scrollbar-thumb { @apply bg-black/20 dark:bg-white/10 rounded-full transition-colors hover:bg-accent dark:hover:bg-accent; }
        * { scrollbar-width: thin; scrollbar-color: rgba(0,0,0,0.2) transparent; }
        .dark * { scrollbar-color: rgba(255,255,255,0.1) transparent; }

        .anim-delay-100 { animation-delay: 100ms; opacity: 0; }
        .anim-delay-200 { animation-delay: 200ms; opacity: 0; }
        .anim-delay-300 { animation-delay: 300ms; opacity: 0; }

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
        <div class="p-8 lg:p-10 flex justify-between items-center shrink-0">
            <img src="../public/assets/img/HustleLogoBlack.png" alt="Logo" class="h-8 w-auto dark:invert opacity-90">
            <button onclick="toggleSidebar()" class="lg:hidden text-2xl text-accent"><i class='bx bx-x'></i></button>
        </div>

        <nav class="flex-1 mt-2 lg:mt-4 overflow-y-auto custom-scrollbar">
            <p class="px-8 text-[9px] uppercase tracking-[0.4em] font-bold text-black/20 dark:text-white/10 mb-3">Main Menu</p>
            <a href="client_dashboard.php" class="nav-link active">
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

        <div class="p-6 lg:p-8 border-t border-black/5 dark:border-white/5 shrink-0">
            <a href="../auth/logout.php" class="flex items-center gap-4 text-red-600 hover:text-red-500 transition-colors uppercase tracking-[0.2em] text-[10px] font-bold group">
                    <i class='bx bx-log-out-circle text-xl group-hover:-translate-x-1 transition-transform'></i>
                    Sign Out
            </a>
        </div>
    </aside>

    <main class="flex-1 flex flex-col min-w-0 h-full relative">
        <header class="h-16 md:h-20 shrink-0 border-b border-black/5 dark:border-white/5 bg-white/70 dark:bg-[#0A0A0A]/70 backdrop-blur-xl flex items-center justify-between px-4 sm:px-6 md:px-12 z-40 sticky top-0">
            <div class="flex items-center gap-3 md:gap-4">
                <button onclick="toggleSidebar()" class="lg:hidden text-2xl text-accent">
                    <i class='bx bx-menu-alt-left'></i>
                </button>
                <div class="flex flex-col">
                    <span class="text-[7px] md:text-[8px] uppercase tracking-[0.4em] text-accent font-bold mb-[-2px]">Portal</span>
                    <h1 class="text-base md:text-xl font-display tracking-wide text-black dark:text-white uppercase">
                        Member <span class="text-black/40 dark:text-white/40">Space</span>
                    </h1>
                </div>
            </div>

            <div class="flex items-center gap-4 md:gap-5">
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

        <div class="flex-1 overflow-y-auto p-4 sm:p-6 md:p-10 lg:p-12">
            
            <section class="mb-6 lg:mb-10 animate-fade-in-up">
                <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-accent/10 border border-accent/20 mb-3 lg:mb-4">
                    <div class="w-1.5 h-1.5 rounded-full bg-accent animate-pulse"></div>
                    <p class="text-accent text-[8px] lg:text-[9px] uppercase tracking-[0.3em] font-bold">Session Active</p>
                </div>
                <h2 class="text-4xl sm:text-5xl md:text-6xl lg:text-7xl font-display leading-[0.9] text-black dark:text-white uppercase tracking-tight">
                    Welcome, <br>
                    <span class="text-transparent bg-clip-text bg-gradient-to-r from-black to-black/50 dark:from-white dark:to-white/50 italic"><?php echo htmlspecialchars($username); ?>.</span>
                </h2>
            </section>

            <div class="flex flex-col lg:grid lg:grid-cols-12 gap-4 lg:gap-6 mb-8 lg:mb-12">
                
                <div class="lg:col-span-7 bg-[#0f0f0f] rounded-[1.5rem] lg:rounded-[2.5rem] p-5 sm:p-6 lg:p-10 relative overflow-hidden shadow-2xl group border border-white/10 animate-fade-in-up anim-delay-100 min-h-[160px] sm:min-h-[180px] lg:min-h-[220px] flex flex-col justify-between">
                    <div class="absolute top-0 right-0 w-[300px] lg:w-[400px] h-[300px] lg:h-[400px] bg-accent/10 rounded-full blur-[80px] -translate-y-1/2 translate-x-1/3 group-hover:bg-accent/20 transition-colors duration-700"></div>
                    <div class="absolute bottom-0 left-0 w-[200px] lg:w-[300px] h-[200px] lg:h-[300px] bg-white/5 rounded-full blur-[60px] translate-y-1/3 -translate-x-1/3"></div>
                    
                    <div class="absolute inset-0 opacity-[0.03] mix-blend-overlay" style="background-image: url('data:image/svg+xml,%3Csvg viewBox=%220 0 200 200%22 xmlns=%22http://www.w3.org/2000/svg%22%3E%3Cfilter id=%22noiseFilter%22%3E%3CfeTurbulence type=%22fractalNoise%22 baseFrequency=%220.65%22 numOctaves=%223%22 stitchTiles=%22stitch%22/%3E%3C/filter%3E%3Crect width=%22100%25%22 height=%22100%25%22 filter=%22url(%23noiseFilter)%22/%3E%3C/svg%3E');"></div>
                    
                    <div class="relative z-10 flex justify-between items-start gap-3">
                        <div class="flex-1 min-w-0">
                            <p class="text-[8px] lg:text-[9px] uppercase tracking-[0.4em] text-white/40 font-bold mb-1 lg:mb-2 flex items-center gap-1.5 lg:gap-2">
                                <i class='bx bxs-crown text-accent'></i> Member Status
                            </p>
                            <h3 class="text-3xl sm:text-4xl md:text-5xl lg:text-6xl font-display uppercase italic tracking-tighter leading-none pr-2 py-1 break-words <?php echo $current_plan['active'] ? 'text-transparent bg-clip-text bg-gradient-to-r from-[#C6A664] via-[#FFF8D6] to-[#C6A664] bg-[length:200%_auto] animate-shimmer' : 'text-white/60'; ?>">
                                <?php echo $current_plan['name']; ?>
                            </h3>
                        </div>
                        
                        <div class="h-10 w-14 lg:h-12 lg:w-16 bg-gradient-to-br from-yellow-200/20 to-yellow-600/10 rounded-lg border border-yellow-500/30 flex items-center justify-center backdrop-blur-md relative overflow-hidden shrink-0 mt-1">
                            <div class="absolute inset-0 bg-gradient-to-tr from-white/5 to-transparent"></div>
                            <div class="w-8 h-5 lg:w-10 lg:h-7 border-[1.5px] border-yellow-500/40 rounded-sm lg:rounded-md grid grid-cols-3 gap-0.5 p-0.5">
                                <div class="border-[0.5px] border-yellow-500/30 rounded-[1px]"></div>
                                <div class="border-[0.5px] border-yellow-500/30 rounded-[1px] col-span-2"></div>
                                <div class="border-[0.5px] border-yellow-500/30 rounded-[1px] col-span-2"></div>
                                <div class="border-[0.5px] border-yellow-500/30 rounded-[1px]"></div>
                            </div>
                        </div>
                    </div>

                    <div class="mt-6 sm:mt-8 lg:mt-10 flex justify-between items-end gap-4 w-full relative z-10">
                        <div class="flex-1 min-w-0">
                            <p class="text-[7px] lg:text-[8px] uppercase tracking-[0.3em] text-white/40 mb-0.5 lg:mb-1">Cardholder</p>
                            <p class="font-bold tracking-widest text-white/90 text-[10px] sm:text-xs lg:text-base uppercase drop-shadow-md truncate"><?php echo htmlspecialchars($username); ?></p>
                        </div>
                        <div class="text-right shrink-0">
                            <p class="text-[7px] lg:text-[8px] uppercase tracking-[0.3em] text-white/40 mb-0.5 lg:mb-1">Since</p>
                            <p class="font-bold tracking-widest text-white/90 text-[10px] sm:text-xs lg:text-base uppercase drop-shadow-md"><?php echo $since_year; ?></p>
                        </div>
                    </div>
                </div>

                <div class="lg:col-span-5 grid grid-cols-2 lg:flex lg:flex-col gap-3 lg:gap-6 animate-fade-in-up anim-delay-200">
                    
                    <div class="bg-black/5 dark:bg-white/5 border border-black/5 dark:border-white/5 p-4 lg:p-6 rounded-[1.25rem] lg:rounded-[2rem] flex flex-col lg:flex-row lg:items-center justify-between shadow-sm relative">
                        <div class="flex flex-col h-full justify-between lg:justify-start w-full">
                            <p class="text-[8px] lg:text-[10px] uppercase tracking-[0.3em] font-bold text-black/50 dark:text-white/40 flex items-center gap-1.5 mb-2 lg:mb-2">
                                <i class='bx bx-calendar-check text-sm lg:text-base'></i> <span class="hidden sm:inline">Total</span> Bookings
                            </p>
                            <div class="flex flex-col lg:flex-row lg:items-baseline gap-0 lg:gap-2 mt-auto lg:mt-0">
                                <p class="text-4xl sm:text-5xl lg:text-6xl font-display leading-none text-black dark:text-white tracking-tighter"><?php echo $total_bookings; ?></p>
                                <p class="text-[7px] sm:text-[8px] lg:text-xs font-bold text-black/40 dark:text-white/40 uppercase tracking-widest mt-0.5 lg:mt-0">Appointments</p>
                            </div>
                        </div>
                        
                        <a href="client_appointments.php" class="hidden lg:flex w-14 h-14 bg-black dark:bg-white text-white dark:text-black rounded-full items-center justify-center hover:scale-105 transition-transform shadow-lg group/btn shrink-0">
                            <i class='bx bx-plus text-2xl group-hover/btn:rotate-90 transition-transform duration-300'></i>
                        </a>
                        
                        <a href="client_appointments.php" class="absolute top-4 right-4 lg:hidden w-7 h-7 sm:w-8 sm:h-8 bg-black dark:bg-white text-white dark:text-black rounded-full flex items-center justify-center hover:scale-105 transition-transform shadow-sm">
                            <i class='bx bx-plus text-xs sm:text-sm'></i>
                        </a>
                    </div>

                    <div class="bg-accent p-4 lg:p-6 rounded-[1.25rem] lg:rounded-[2rem] flex flex-col justify-between text-black relative overflow-hidden shadow-[0_10px_20px_-10px_rgba(198,166,100,0.4)] lg:shadow-[0_15px_40px_-15px_rgba(198,166,100,0.4)] h-full min-h-[120px] lg:min-h-0">
                        <div class="absolute right-0 top-0 w-24 h-24 lg:w-32 lg:h-32 bg-white/20 rounded-bl-full translate-x-6 -translate-y-6 lg:translate-x-8 lg:-translate-y-8"></div>
                        
                        <div class="relative z-10 flex flex-col lg:flex-row lg:justify-between lg:items-center w-full mb-1.5 lg:mb-3 gap-1 lg:gap-0">
                            <p class="text-[8px] lg:text-[10px] uppercase tracking-[0.3em] font-bold text-black/60">Sessions</p>
                            <?php if($current_plan['active']): ?>
                                <span class="text-[6px] sm:text-[7px] lg:text-[9px] bg-black/10 px-1.5 lg:px-2 py-0.5 lg:py-1 rounded font-bold tracking-widest uppercase self-start lg:self-auto">VIP ACTIVE</span>
                            <?php else: ?>
                                <span class="text-[6px] sm:text-[7px] lg:text-[9px] bg-black/10 px-1.5 lg:px-2 py-0.5 lg:py-1 rounded font-bold tracking-widest uppercase self-start lg:self-auto">INACTIVE</span>
                            <?php endif; ?>
                        </div>
                        
                        <div class="relative z-10 flex items-baseline gap-1 lg:gap-2 mb-1 lg:mb-2 mt-auto">
                            <p class="text-4xl sm:text-5xl lg:text-5xl font-display leading-none text-black tracking-tighter"><?php echo str_pad($current_plan['sessions_left'], 2, '0', STR_PAD_LEFT); ?></p>
                            <p class="text-[10px] sm:text-xs lg:text-sm font-bold text-black/60">/ <?php echo str_pad($current_plan['total_sessions'], 2, '0', STR_PAD_LEFT); ?></p>
                        </div>

                        <div class="relative z-10 w-full bg-black/10 h-1 lg:h-1.5 rounded-full mt-1 lg:mt-2 overflow-hidden mb-2 lg:mb-3">
                            <?php 
                                $percentage = ($current_plan['total_sessions'] > 0) ? ($current_plan['sessions_left'] / $current_plan['total_sessions']) * 100 : 0;
                            ?>
                            <div class="h-full bg-black rounded-full" style="width: <?php echo $percentage; ?>%;"></div>
                        </div>

                        <div class="relative z-10 flex items-center gap-1 lg:gap-1.5 text-[7px] sm:text-[8px] lg:text-[10px] font-bold text-black/70 tracking-widest uppercase">
                            <i class='bx bx-time-five'></i>
                            <span class="truncate">Exp: <?php echo $current_plan['expiry']; ?></span>
                        </div>
                    </div>

                </div>
            </div>

            <div class="glass-panel rounded-[1.5rem] lg:rounded-[2.5rem] overflow-hidden animate-fade-in-up anim-delay-300">
                <div class="p-5 lg:p-8 border-b border-black/5 dark:border-white/5 flex justify-between items-center bg-black/[0.01] dark:bg-white/[0.01]">
                    <div class="flex items-center gap-2 lg:gap-3">
                        <div class="h-6 lg:h-8 w-1.5 lg:w-2 rounded-full bg-accent"></div>
                        <h3 class="font-display text-xl sm:text-2xl lg:text-3xl uppercase tracking-tight text-black dark:text-white">Recent <span class="text-black/40 dark:text-white/40">Hustles</span></h3>
                    </div>
                    <a href="client_bookinghistory.php" class="text-[8px] lg:text-[10px] uppercase tracking-[0.2em] font-bold text-black/40 dark:text-white/30 hover:text-accent dark:hover:text-accent transition-colors flex items-center gap-1 group shrink-0">
                        View All <i class='bx bx-right-arrow-alt text-sm lg:text-base group-hover:translate-x-1 transition-transform'></i>
                    </a>
                </div>
                
                <div class="overflow-x-auto pb-2 lg:pb-3">
                    <table class="w-full text-left border-collapse block lg:table">
                        <thead class="hidden lg:table-header-group bg-transparent">
                            <tr class="text-[9px] uppercase tracking-[0.3em] text-black/30 dark:text-white/20 border-b border-black/5 dark:border-white/5">
                                <th class="px-8 py-5 font-bold">Service Details</th>
                                <th class="px-8 py-5 font-bold">Date & Time</th>
                                <th class="px-8 py-5 font-bold">Status</th>
                                <th class="px-8 py-5 font-bold text-right">Payment</th>
                            </tr>
                        </thead>
                        <tbody class="text-sm divide-y divide-black/5 dark:divide-white/5 block lg:table-row-group">
                            
                            <?php if (empty($recent_hustles)): ?>
                                <tr class="block lg:table-row">
                                    <td colspan="4" class="py-8 lg:py-12 text-center text-[10px] lg:text-[11px] uppercase tracking-[0.2em] font-bold text-black/40 dark:text-white/40">
                                        <i class='bx bx-box text-2xl lg:text-3xl mb-2 opacity-50 block'></i>
                                        No recent bookings found.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach($recent_hustles as $hustle): ?>
                                <tr class="block lg:table-row hover:bg-white dark:hover:bg-white/[0.02] transition-all duration-200 cursor-pointer p-4 lg:p-0 group">
                                    
                                    <td class="px-0 lg:px-8 py-2 lg:py-6 flex justify-between items-center lg:table-cell">
                                        <div class="flex items-center gap-4 lg:gap-5">
                                            <div class="h-10 w-10 lg:h-12 lg:w-12 rounded-xl lg:rounded-2xl bg-black/[0.03] dark:bg-white/[0.03] border border-black/5 dark:border-white/5 flex items-center justify-center text-black/50 dark:text-white/50 group-hover:bg-accent/10 group-hover:text-accent group-hover:border-accent/20 transition-all shrink-0">
                                                <i class='bx bx-cut text-lg lg:text-xl'></i>
                                            </div>
                                            <div>
                                                <p class="font-bold tracking-wide text-xs lg:text-sm text-black dark:text-white/90 line-clamp-1"><?php echo $hustle['service']; ?></p>
                                                <p class="text-[9px] lg:text-[10px] uppercase font-bold tracking-widest text-black/40 dark:text-white/40 mt-0.5 lg:mt-1"><?php echo $hustle['booking_id']; ?></p>
                                                <p class="lg:hidden text-[9px] sm:text-[10px] text-black/40 dark:text-white/40 mt-0.5"><?php echo $hustle['short_date']; ?> • <?php echo $hustle['apt_time']; ?></p>
                                            </div>
                                        </div>
                                        
                                        <div class="lg:hidden flex flex-col items-end gap-1 shrink-0">
                                            <?php if(strpos(strtolower($hustle['payment_status']), 'vip') !== false): ?>
                                                <span class="inline-flex items-center gap-1 bg-accent/10 text-accent px-1.5 py-0.5 rounded text-[7px] font-bold uppercase tracking-widest border border-accent/20"><i class='bx bxs-crown'></i> VIP PLAN</span>
                                            <?php else: ?>
                                                <span class="inline-flex items-center gap-1 bg-black/5 dark:bg-white/10 px-1.5 py-0.5 rounded text-[7px] font-bold uppercase tracking-widest">STANDARD</span>
                                            <?php endif; ?>
                                            
                                            <?php if($hustle['status'] === 'Completed'): ?>
                                                <span class="text-[8px] font-bold uppercase tracking-wider text-blue-500">Completed</span>
                                            <?php elseif($hustle['status'] === 'Approved'): ?>
                                                <span class="text-[8px] font-bold uppercase tracking-wider text-green-500">Approved</span>
                                            <?php elseif($hustle['status'] === 'Pending'): ?>
                                                <span class="text-[8px] font-bold uppercase tracking-wider text-orange-500">Pending</span>
                                            <?php else: ?>
                                                <span class="text-[8px] font-bold uppercase tracking-wider text-red-500"><?php echo $hustle['status']; ?></span>
                                            <?php endif; ?>
                                        </div>
                                    </td>

                                    <td class="hidden lg:table-cell px-8 py-6">
                                        <p class="text-xs font-medium text-black/60 dark:text-white/50"><?php echo $hustle['short_date']; ?></p>
                                        <p class="text-[10px] text-black/40 dark:text-white/30 mt-0.5"><?php echo $hustle['apt_time']; ?></p>
                                    </td>
                                    
                                    <td class="hidden lg:table-cell px-8 py-6">
                                        <?php if($hustle['status'] === 'Completed'): ?>
                                            <div class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-blue-500/10 text-blue-600 dark:text-blue-400 border border-blue-500/20">
                                                <div class="w-1.5 h-1.5 rounded-full bg-blue-500"></div><span class="text-[9px] font-bold uppercase tracking-wider">Completed</span>
                                            </div>
                                        <?php elseif($hustle['status'] === 'Approved'): ?>
                                            <div class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-green-500/10 text-green-600 dark:text-green-400 border border-green-500/20">
                                                <div class="w-1.5 h-1.5 rounded-full bg-green-500"></div><span class="text-[9px] font-bold uppercase tracking-wider">Approved</span>
                                            </div>
                                        <?php elseif($hustle['status'] === 'Pending'): ?>
                                            <div class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-orange-500/10 text-orange-600 dark:text-orange-400 border border-orange-500/20">
                                                <div class="w-1.5 h-1.5 rounded-full bg-orange-500"></div><span class="text-[9px] font-bold uppercase tracking-wider">Pending</span>
                                            </div>
                                        <?php else: ?>
                                            <div class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-red-500/10 text-red-600 dark:text-red-400 border border-red-500/20">
                                                <div class="w-1.5 h-1.5 rounded-full bg-red-500"></div><span class="text-[9px] font-bold uppercase tracking-wider"><?php echo $hustle['status']; ?></span>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    
                                    <td class="hidden lg:table-cell px-8 py-6 text-right">
                                        <?php if(strpos(strtolower($hustle['payment_status']), 'vip') !== false): ?>
                                            <span class="inline-flex items-center gap-1 bg-accent/10 text-accent px-3 py-1.5 rounded-md text-[9px] font-bold uppercase tracking-widest border border-accent/20">
                                                <i class='bx bxs-crown'></i> VIP PLAN
                                            </span>
                                        <?php else: ?>
                                            <span class="font-display text-2xl tracking-tighter text-black/60 dark:text-white/60">STANDARD</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>

                        </tbody>
                    </table>
                </div>
            </div>

            <footer class="mt-8 lg:mt-12 py-6 lg:py-8 flex flex-col md:flex-row justify-between items-center gap-3 lg:gap-4 opacity-40 hover:opacity-100 transition-opacity">
                <p class="text-[8px] lg:text-[9px] uppercase tracking-[0.5em] font-bold">Hustle Friends Co. ® 2026</p>
                <div class="flex items-center gap-2">
                    <div class="h-[1px] w-6 lg:w-8 bg-black dark:bg-white"></div>
                    <p class="text-[8px] lg:text-[9px] uppercase tracking-[0.5em] font-bold text-accent">Work Hard • Stay Sharp</p>
                    <div class="h-[1px] w-6 lg:w-8 bg-black dark:bg-white"></div>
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

        // Tinanggal na ang toggleDarkMode() function dahil sa Settings page na ito papalitan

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

            // Bawasan ang live badge numbers nang direkta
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
            }).then(response => {
                // Pwede mag-inject ng verification update dito kung kinakailangan
            });
        }

        // Real-Time Notification Polling/SSE Infrastructure Simulation 
        // Awtomatikong nag-checheck kada 10 segundo para sa bagong notifications nang walang refresh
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
        setInterval(checkNewNotificationsRealtime, 10000); // 10s intervals

        document.addEventListener('click', function(event) {
            const notifBtn = document.getElementById('notifBtnContainer');
            const notifDropdown = document.getElementById('notifDropdown');
            if (notifBtn && !notifBtn.contains(event.target)) {
                notifDropdown.classList.remove('scale-100', 'opacity-100');
                notifDropdown.classList.add('scale-95', 'opacity-0');
                setTimeout(() => {
                    notifDropdown.classList.add('hidden');
                }, 200);
            }
        });
    </script>
</body>
</html>