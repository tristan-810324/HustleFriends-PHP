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
$page_title = "TRANSACTIONS ® HUSTLE FRIENDS";

// ================= DATE FILTER LOGIC =================
$date_filter = isset($_GET['date']) ? trim($_GET['date']) : '';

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

// =========================================================
// REAL DATA FOR TRANSACTIONS HISTORY (Mula sa Database)
// =========================================================
$transactions = [];

// Base Query para sa Transactions
$query_sql = "SELECT id, plan_id, plan_name, created_at FROM user_memberships WHERE user_id = ?";

// Kung may piniling date sa kalendaryo, idagdag sa query
if (!empty($date_filter)) {
    $query_sql .= " AND DATE(created_at) = ?";
}

$query_sql .= " ORDER BY created_at DESC";

$txn_query = $conn->prepare($query_sql);

if (!empty($date_filter)) {
    $txn_query->bind_param("is", $user_id, $date_filter);
} else {
    $txn_query->bind_param("i", $user_id);
}

$txn_query->execute();
$txn_result = $txn_query->get_result();

if ($txn_result->num_rows > 0) {
    while ($row = $txn_result->fetch_assoc()) {
        
        // Tukuyin ang presyo base sa ID ng plan na nabili
        $plan_price = 0;
        if ($row['plan_id'] === 'plan_starter') {
            $plan_price = 1500;
        } elseif ($row['plan_id'] === 'plan_premium') {
            $plan_price = 3200;
        } elseif ($row['plan_id'] === 'plan_elite') {
            $plan_price = 6000;
        }

        // I-format ang data para pumasok ng maayos sa design mo
        $transactions[] = [
            "tx_id" => "TXN-VIP-" . str_pad($row['id'], 5, '0', STR_PAD_LEFT), // Gagawing TXN-VIP-00001 format
            "title" => $row['plan_name'] . " Membership",
            "type" => "Membership",
            "icon" => "bx-crown",
            "icon_color" => "text-accent",
            "date" => date('M d, Y', strtotime($row['created_at'])),
            "time" => date('h:i A', strtotime($row['created_at'])),
            "amount" => $plan_price,
            "status" => "Completed" // Kapag nasa database na, automatic completed ito
        ];
    }
}
$txn_query->close();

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

        /* Custom Date Picker Styling mula sa Activity Logs */
        input[type="date"]::-webkit-calendar-picker-indicator {
            background: transparent;
            bottom: 0;
            color: transparent;
            cursor: pointer;
            height: auto;
            left: 0;
            position: absolute;
            right: 0;
            top: 0;
            width: auto;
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
            <a href="client_membershipplan.php" class="nav-link">
                <i class='bx bx-shopping-bag text-xl'></i>
                <span class="text-[11px] uppercase tracking-[0.2em]">Membership Plan</span>
            </a>
            <a href="client_notif.php" class="nav-link">
                <i class='bx bx-bell text-xl'></i>
                <span class="text-[11px] uppercase tracking-[0.2em]">Notifications</span>
            </a>

            <p class="px-8 text-[9px] uppercase tracking-[0.4em] font-bold text-black/20 dark:text-white/10 mb-3 mt-8">Finance & Lifestyle</p>
            <a href="client_transactions.php" class="nav-link active">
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
                    <span class="text-[7px] md:text-[8px] uppercase tracking-[0.4em] text-accent font-bold mb-[-2px]">Finance</span>
                    <h1 class="text-base md:text-xl font-display tracking-wide text-black dark:text-white uppercase">
                        Payment <span class="text-black/40 dark:text-white/40">History</span>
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

        <div class="flex-1 overflow-y-auto p-4 md:p-10 lg:p-12">
            
            <section class="mb-6 md:mb-12 animate-fade-in-up">
                <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-accent/10 border border-accent/20 mb-3 md:mb-4">
                    <i class='bx bx-receipt text-accent'></i>
                    <p class="text-accent text-[8px] md:text-[9px] uppercase tracking-[0.3em] font-bold">Billing Records</p>
                </div>
                <div class="flex flex-col xl:flex-row xl:items-end justify-between gap-3 md:gap-6">
                    <div>
                        <h2 class="text-4xl md:text-6xl font-display leading-[0.9] text-black dark:text-white uppercase tracking-tight">
                            Your <br class="hidden md:block">
                            <span class="text-transparent bg-clip-text bg-gradient-to-r from-black to-black/50 dark:from-white dark:to-white/50 italic">Transactions.</span>
                        </h2>
                    </div>
                    <p class="text-[10px] md:text-sm text-black/40 dark:text-white/40 max-w-md font-medium leading-relaxed xl:text-right">
                        Review your complete billing history including VIP membership subscriptions, product purchases, and service records securely tracked in our system.
                    </p>
                </div>
            </section>

            <div class="glass-panel rounded-[2rem] md:rounded-[2.5rem] overflow-hidden animate-fade-in-up anim-delay-100">
                <div class="p-6 md:p-8 border-b border-black/5 dark:border-white/5 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 bg-black/[0.01] dark:bg-white/[0.01]">
                    <div class="flex items-center gap-3">
                        <div class="h-8 w-2 rounded-full bg-accent"></div>
                        <h3 class="font-display text-2xl md:text-3xl uppercase tracking-tight text-black dark:text-white">Recent <span class="text-black/40 dark:text-white/40">Purchases</span></h3>
                    </div>
                    
                    <div class="flex items-center gap-2 w-full sm:w-auto">
                        <div class="relative w-full sm:w-auto group">
                            <div class="absolute inset-y-0 left-0 flex items-center pl-4 pointer-events-none z-10">
                                <i class='bx bx-calendar text-lg text-black/40 dark:text-white/40 group-hover:text-accent transition-colors'></i>
                            </div>
                            <input type="date" id="dateFilter" value="<?php echo htmlspecialchars($date_filter); ?>" class="bg-white dark:bg-[#1A1A1A] border border-black/10 dark:border-white/10 text-black dark:text-white text-[11px] sm:text-xs font-semibold uppercase tracking-widest rounded-xl focus:ring-accent focus:border-accent block w-full pl-11 pr-4 py-3 sm:py-3.5 shadow-sm transition-all hover:border-accent/50 cursor-pointer relative" onchange="filterByDate(this.value)">
                        </div>
                        
                        <?php if(!empty($date_filter)): ?>
                        <button onclick="clearDateFilter()" class="w-11 h-11 sm:h-12 sm:w-12 rounded-xl bg-red-500/10 text-red-500 flex items-center justify-center shrink-0 hover:bg-red-500 hover:text-white transition-all shadow-sm group" title="Clear Filter">
                            <i class='bx bx-x text-2xl group-hover:rotate-90 transition-transform'></i>
                        </button>
                        <?php endif; ?>
                    </div>
                </div>
                
                <div class="block md:hidden divide-y divide-black/5 dark:divide-white/5 p-4 space-y-3" id="mobileTransactionsList">
                    <?php if(empty($transactions)): ?>
                        <div class="py-12 text-center text-black/30 dark:text-white/30 text-xs font-bold uppercase tracking-widest">
                            <?php echo !empty($date_filter) ? "No transactions for the selected date." : "No transactions recorded yet."; ?>
                        </div>
                    <?php else: ?>
                        <?php foreach($transactions as $txn): ?>
                        <div class="transaction-item-card bg-white/40 dark:bg-panel/40 border border-black/[0.03] dark:border-white/[0.03] rounded-2xl p-4 flex flex-col gap-3 transition-all active:scale-[0.98]" data-timestamp="<?= date('Y-m', strtotime($txn['date'])) ?>">
                            <div class="flex items-center justify-between gap-2">
                                <div class="flex items-center gap-3 min-w-0">
                                    <div class="h-11 w-11 rounded-xl bg-black/[0.03] dark:bg-white/[0.03] border border-black/5 dark:border-white/5 flex items-center justify-center <?= $txn['icon_color'] ?> shrink-0">
                                        <i class='bx <?= $txn['icon'] ?> text-lg'></i>
                                    </div>
                                    <div class="min-w-0">
                                        <p class="font-bold tracking-wide text-sm text-black dark:text-white truncate"><?= $txn['title'] ?></p>
                                        <p class="text-[9px] uppercase tracking-widest text-black/40 dark:text-white/40 mt-0.5 font-medium"><?= $txn['type'] ?></p>
                                    </div>
                                </div>
                                <div class="text-right shrink-0">
                                    <span class="font-display text-xl tracking-tight text-black dark:text-white">₱<?= number_format($txn['amount'], 2) ?></span>
                                </div>
                            </div>
                            
                            <div class="h-[1px] bg-black/5 dark:bg-white/5 my-0.5"></div>
                            
                            <div class="flex items-center justify-between text-[11px]">
                                <div class="flex flex-col gap-0.5">
                                    <span class="font-mono font-bold uppercase text-accent text-[9px] tracking-wider"><?= $txn['tx_id'] ?></span>
                                    <span class="text-black/40 dark:text-white/40 font-medium"><?= $txn['date'] ?> • <?= $txn['time'] ?></span>
                                </div>
                                <div class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-green-500/10 text-green-600 dark:text-green-400 border border-green-500/15">
                                    <div class="w-1.5 h-1.5 rounded-full bg-green-500 animate-pulse"></div>
                                    <span class="text-[8px] font-bold uppercase tracking-wider"><?= $txn['status'] ?></span>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

                <div class="hidden md:block overflow-x-auto pb-3">
                    <table class="w-full text-left border-collapse" id="desktopTransactionsTable">
                        <thead>
                            <tr class="text-[9px] uppercase tracking-[0.3em] text-black/30 dark:text-white/20 border-b border-black/5 dark:border-white/5 bg-black/[0.01] dark:bg-white/[0.01]">
                                <th class="px-8 py-5 font-bold">Transaction Details</th>
                                <th class="px-8 py-5 font-bold">Reference ID</th>
                                <th class="px-8 py-5 font-bold">Date & Time</th>
                                <th class="px-8 py-5 font-bold">Status</th>
                                <th class="px-8 py-5 font-bold text-right">Amount</th>
                            </tr>
                        </thead>
                        <tbody class="text-sm divide-y divide-black/5 dark:divide-white/5">
                            <?php if(empty($transactions)): ?>
                                <tr>
                                    <td colspan="5" class="py-16 text-center text-black/30 dark:text-white/30 text-xs font-bold uppercase tracking-widest">
                                        <?php echo !empty($date_filter) ? "No transactions for the selected date." : "No transactions recorded yet."; ?>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach($transactions as $txn): ?>
                                <tr class="transaction-item-row hover:bg-white dark:hover:bg-white/[0.02] transition-all duration-200 cursor-pointer group" data-timestamp="<?= date('Y-m', strtotime($txn['date'])) ?>">
                                    <td class="px-8 py-5 flex items-center gap-5">
                                        <div class="h-12 w-12 rounded-2xl bg-black/[0.03] dark:bg-white/[0.03] border border-black/5 dark:border-white/5 flex items-center justify-center <?= $txn['icon_color'] ?> group-hover:bg-accent/10 group-hover:text-accent group-hover:border-accent/20 transition-all shrink-0">
                                            <i class='bx <?= $txn['icon'] ?> text-xl'></i>
                                        </div>
                                        <div>
                                            <p class="font-bold tracking-wide text-xs text-black dark:text-white/90"><?= $txn['title'] ?></p>
                                            <p class="text-[9px] uppercase tracking-widest text-black/40 dark:text-white/40 mt-1"><?= $txn['type'] ?></p>
                                        </div>
                                    </td>
                                    <td class="px-8 py-5">
                                        <p class="text-[10px] font-bold font-mono tracking-widest text-black/60 dark:text-white/60"><?= $txn['tx_id'] ?></p>
                                    </td>
                                    <td class="px-8 py-5">
                                        <p class="text-xs font-medium text-black/60 dark:text-white/50"><?= $txn['date'] ?></p>
                                        <p class="text-[10px] text-black/40 dark:text-white/30 mt-0.5"><?= $txn['time'] ?></p>
                                    </td>
                                    <td class="px-8 py-5">
                                        <div class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-green-500/10 text-green-600 dark:text-green-400 border border-green-500/20">
                                            <div class="w-1.5 h-1.5 rounded-full bg-green-500"></div>
                                            <span class="text-[9px] font-bold uppercase tracking-wider"><?= $txn['status'] ?></span>
                                        </div>
                                    </td>
                                    <td class="px-8 py-5 text-right">
                                        <span class="font-display text-3xl tracking-tighter text-black dark:text-white">₱<?= number_format($txn['amount'], 0) ?><span class="text-lg text-black/30 dark:text-white/30">.00</span></span>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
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

        // Tinanggal ang function toggleDarkMode() dito dahil sa Settings na ito gagawin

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
            }).then(response => {
                // Heartbeat / verify handle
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
        setInterval(checkNewNotificationsRealtime, 10000); // 10s intervals

        // ================= CALENDAR FILTER JS ================= //
        function filterByDate(selectedDate) {
            if(selectedDate) {
                window.location.href = "client_transactions.php?date=" + encodeURIComponent(selectedDate);
            }
        }

        function clearDateFilter() {
            window.location.href = "client_transactions.php";
        }

        document.addEventListener('click', function(event) {
            const notifBtn = document.getElementById('notifBtnContainer');
            const notifDropdown = document.getElementById('notifDropdown');
            if (notifBtn && !notifBtn.contains(event.target)) {
                if (notifDropdown && !notifDropdown.classList.contains('hidden')) {
                    notifDropdown.classList.remove('scale-100', 'opacity-100');
                    notifDropdown.classList.add('scale-95', 'opacity-0');
                    setTimeout(() => {
                        notifDropdown.classList.add('hidden');
                    }, 200);
                }
            }
        });
    </script>
</body>
</html>