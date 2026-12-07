<?php
session_start();
date_default_timezone_set('Asia/Manila');
require_once("../config/db.php");

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'staff') {
    header("Location: ../auth/login.php");
    exit;
}

$user_id = (int) $_SESSION['user_id'];
$page_title = "ACTIVITY LOGS ® HUSTLE FRIENDS";
$date_filter = isset($_GET['date']) ? trim($_GET['date']) : '';
$logs = [];
$logs_error = '';

if ($date_filter !== '') {
    $selected_date = DateTime::createFromFormat('!Y-m-d', $date_filter);
    if (!$selected_date || $selected_date->format('Y-m-d') !== $date_filter) {
        $logs_error = "Choose a valid date to filter your activity.";
        $date_filter = '';
    }
}

$query_sql = "SELECT action_type, details, DATE_FORMAT(created_at, '%b %d, %Y') AS log_date, DATE_FORMAT(created_at, '%h:%i %p') AS log_time FROM activity_logs WHERE user_id = ?";
if ($date_filter !== '') {
    $query_sql .= " AND DATE(created_at) = ?";
}
$query_sql .= " ORDER BY created_at DESC LIMIT 50";

$logs_query = $conn->prepare($query_sql);
if ($logs_query) {
    if ($date_filter !== '') {
        $logs_query->bind_param("is", $user_id, $date_filter);
    } else {
        $logs_query->bind_param("i", $user_id);
    }

    if ($logs_query->execute()) {
        $logs_result = $logs_query->get_result();
        while ($row = $logs_result->fetch_assoc()) {
            $icon = "bx-history";
            $icon_color = "text-black/60 dark:text-white/60";
            $icon_bg = "bg-black/[0.03] dark:bg-white/[0.03] group-hover:bg-black/10 dark:group-hover:bg-white/10";
            $action_lower = strtolower($row['action_type']);

            if (strpos($action_lower, 'login') !== false || strpos($action_lower, 'logout') !== false) {
                $icon = "bx-log-in-circle";
                $icon_color = "text-blue-500";
                $icon_bg = "bg-blue-500/10 group-hover:bg-blue-500/20";
            } elseif (strpos($action_lower, 'password') !== false || strpos($action_lower, 'security') !== false) {
                $icon = "bx-shield-quarter";
                $icon_color = "text-red-500";
                $icon_bg = "bg-red-500/10 group-hover:bg-red-500/20";
            } elseif (strpos($action_lower, 'profile') !== false || strpos($action_lower, 'update') !== false) {
                $icon = "bx-user-circle";
                $icon_color = "text-accent";
                $icon_bg = "bg-accent/10 group-hover:bg-accent/20";
            } elseif (strpos($action_lower, 'book') !== false || strpos($action_lower, 'appointment') !== false) {
                $icon = "bx-calendar-check";
                $icon_color = "text-green-500";
                $icon_bg = "bg-green-500/10 group-hover:bg-green-500/20";
            }

            $row['icon'] = $icon;
            $row['icon_color'] = $icon_color;
            $row['icon_bg'] = $icon_bg;
            $logs[] = $row;
        }
    } else {
        error_log("Unable to load staff activity logs: " . $logs_query->error);
        $logs_error = "Activity logs could not be loaded. Please try again later.";
    }
    $logs_query->close();
} else {
    error_log("Unable to prepare staff activity log query: " . $conn->error);
    $logs_error = "Activity logs could not be loaded. Please try again later.";
}
?>
<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="utf-8" />
    <meta content="width=device-width, initial-scale=1.0" name="viewport" />
    <title><?php echo htmlspecialchars($page_title, ENT_QUOTES, 'UTF-8'); ?></title>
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
    <link href="https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            darkMode: "class",
            theme: {
                extend: {
                    colors: { accent: "#C6A664", darker: "#0A0A0A", panel: "#121212" },
                    fontFamily: { display: ["Bebas Neue", "cursive"], body: ["Poppins", "sans-serif"] },
                    animation: { 'fade-in-up': 'fadeInUp 0.8s cubic-bezier(0.16, 1, 0.3, 1) forwards' },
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
        ::-webkit-scrollbar { width: 4px; height: 4px; }
        ::-webkit-scrollbar-track { @apply bg-[#E5E7EB] dark:bg-[#1A1A1A] rounded-full; }
        ::-webkit-scrollbar-thumb { @apply bg-black/20 dark:bg-white/10 rounded-full transition-colors hover:bg-accent dark:hover:bg-accent; }
        * { scrollbar-width: thin; scrollbar-color: rgba(0,0,0,0.2) transparent; }
        .dark * { scrollbar-color: rgba(255,255,255,0.1) transparent; }
        .anim-delay-100 { animation-delay: 100ms; opacity: 0; }
        .anim-delay-300 { animation-delay: 300ms; opacity: 0; }
        .text-stroke { -webkit-text-stroke: 1px rgba(0,0,0,0.15); color: transparent; }
        .dark .text-stroke { -webkit-text-stroke: 1.5px rgba(255,255,255,0.35); color: transparent; }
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
    <aside id="sidebar" class="fixed inset-y-0 left-0 z-50 w-72 lg:relative lg:translate-x-0 transform -translate-x-full transition-transform duration-300 flex flex-col border-r border-black/10 dark:border-white/5 bg-white dark:bg-[#0F0F0F] shrink-0">
        <div class="p-8 flex justify-between items-center shrink-0">
            <img src="../public/assets/img/HustleLogoBlack.png" alt="Logo" class="h-8 w-auto dark:invert opacity-90">
            <button onclick="toggleSidebar()" class="lg:hidden text-2xl text-accent" aria-label="Close navigation"><i class="bx bx-x"></i></button>
        </div>
        <nav class="flex-1 overflow-y-auto pb-10">
            <p class="px-8 text-[9px] uppercase tracking-[0.4em] font-bold text-black/20 dark:text-white/10 mb-3">Staff Menu</p>
            <a href="staff_dashboard.php" class="nav-link"><i class="bx bxs-grid-alt text-xl"></i><span class="text-[11px] uppercase tracking-[0.2em]">Staff Home</span></a>
            <a href="staff_managebooking.php" class="nav-link"><i class="bx bx-calendar-event text-xl"></i><span class="text-[11px] uppercase tracking-[0.2em]">Manage Bookings</span></a>
            <a href="staff_pos.php" class="nav-link"><i class="bx bx-wallet text-xl"></i><span class="text-[11px] uppercase tracking-[0.2em]">Walkin Payment</span></a>
            <a href="staff_inventory.php" class="nav-link"><i class="bx bx-package text-xl"></i><span class="text-[11px] uppercase tracking-[0.2em]">Inventory</span></a>
            <p class="px-8 text-[9px] uppercase tracking-[0.4em] font-bold text-black/20 dark:text-white/10 mb-3 mt-8">Sales &amp; Reports</p>
            <a href="staff_paymenthistory.php" class="nav-link"><i class="bx bx-receipt text-xl"></i><span class="text-[11px] uppercase tracking-[0.2em]">Payment History</span></a>
            <p class="px-8 text-[9px] uppercase tracking-[0.4em] font-bold text-black/20 dark:text-white/10 mb-3 mt-8">System</p>
            <a href="staff_messages.php" class="nav-link"><i class="bx bx-envelope text-xl"></i><span class="text-[11px] uppercase tracking-[0.2em]">Messages</span></a>
            <p class="px-8 text-[9px] uppercase tracking-[0.4em] font-bold text-black/20 dark:text-white/10 mb-3 mt-8">Profile Settings</p>
            <a href="staff_setting.php" class="nav-link active" aria-current="page"><i class="bx bx-cog text-xl"></i><span class="text-[11px] uppercase tracking-[0.2em]">Settings</span></a>
        </nav>
        <div class="p-8 border-t border-black/10 dark:border-white/5 shrink-0">
            <a href="../auth/logout.php" class="flex items-center gap-4 text-red-600 hover:text-red-500 transition-colors uppercase tracking-[0.2em] text-[10px] font-bold">
                <i class="bx bx-log-out-circle text-xl"></i> Sign Out
            </a>
        </div>
    </aside>

    <main class="flex-1 flex flex-col min-w-0 h-full relative">
        <header class="h-20 shrink-0 border-b border-black/5 dark:border-white/5 bg-white/70 dark:bg-[#0A0A0A]/70 backdrop-blur-xl flex items-center justify-between px-6 md:px-12 z-40 sticky top-0">
            <div class="flex items-center gap-4">
                <button onclick="toggleSidebar()" class="lg:hidden text-2xl text-accent" aria-label="Open navigation"><i class="bx bx-menu-alt-left"></i></button>
                <div class="flex flex-col">
                    <span class="text-[8px] uppercase tracking-[0.4em] text-accent font-bold mb-[-2px]">Account</span>
                    <h1 class="text-lg md:text-xl font-display tracking-wide text-black dark:text-white uppercase">Security <span class="text-black/40 dark:text-white/40">Activity Logs</span></h1>
                </div>
            </div>
            <a href="staff_notif.php" aria-label="Open notifications" class="w-10 h-10 rounded-full border border-black/10 dark:border-white/10 flex items-center justify-center text-black/60 hover:text-accent dark:text-white/60 dark:hover:text-accent transition-all bg-white dark:bg-[#121212] shadow-sm"><i class="bx bx-bell text-lg"></i></a>
        </header>

        <div class="flex-1 overflow-y-auto p-4 md:p-10 lg:p-12 relative">
            <div class="absolute top-0 right-0 w-[300px] h-[300px] bg-accent/5 rounded-full blur-[80px] pointer-events-none"></div>
            <div class="mb-4 animate-fade-in-up">
                <a href="staff_setting.php" class="inline-flex items-center gap-2 text-[10px] sm:text-xs font-bold uppercase tracking-widest text-black/50 dark:text-white/50 hover:text-accent dark:hover:text-accent transition-colors"><i class="bx bx-left-arrow-alt text-lg"></i> Back to Settings</a>
            </div>

            <section class="mb-8 md:mb-12 animate-fade-in-up">
                <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-accent/10 border border-accent/20 mb-4">
                    <i class="bx bx-history text-accent"></i>
                    <p class="text-accent text-[8px] md:text-[9px] uppercase tracking-[0.3em] font-bold">Security Timeline</p>
                </div>
                <div class="flex flex-col xl:flex-row xl:items-end justify-between gap-4 md:gap-6">
                    <h2 class="text-4xl md:text-7xl font-display leading-[0.9] text-black dark:text-white uppercase tracking-tight">Activity <span class="text-stroke italic">Logs.</span></h2>
                    <p class="text-[10px] md:text-sm text-black/40 dark:text-white/40 max-w-md font-medium leading-relaxed xl:text-right">Review your recent account actions. If you see unrecognized activity, please secure your account immediately.</p>
                </div>
            </section>

            <section class="glass-panel rounded-[2rem] p-4 sm:p-8 md:p-10 shadow-sm animate-fade-in-up anim-delay-100 max-w-5xl">
                <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 border-b border-black/5 dark:border-white/5 pb-6 mb-8">
                    <div>
                        <h3 class="font-display text-xl sm:text-2xl uppercase tracking-wide text-black dark:text-white">Log Records</h3>
                        <p class="text-[10px] sm:text-[11px] font-medium text-black/40 dark:text-white/40 mt-0.5">Showing latest 50 security events</p>
                    </div>
                    <div class="flex items-center gap-2 w-full sm:w-auto">
                        <div class="relative w-full sm:w-auto group">
                            <div class="absolute inset-y-0 left-0 flex items-center pl-4 pointer-events-none z-10"><i class="bx bx-calendar text-lg text-black/40 dark:text-white/40 group-hover:text-accent transition-colors"></i></div>
                            <input type="date" id="dateFilter" value="<?php echo htmlspecialchars($date_filter, ENT_QUOTES, 'UTF-8'); ?>" aria-label="Filter activity by date" class="bg-white dark:bg-[#1A1A1A] border border-black/10 dark:border-white/10 text-black dark:text-white text-[11px] sm:text-xs font-semibold uppercase tracking-widest rounded-xl focus:ring-accent focus:border-accent block w-full pl-11 pr-4 py-3 sm:py-3.5 shadow-sm transition-all hover:border-accent/50 cursor-pointer relative" onchange="filterByDate(this.value)">
                        </div>
                        <?php if ($date_filter !== ''): ?>
                            <button type="button" onclick="clearDateFilter()" class="w-11 h-11 sm:h-12 sm:w-12 rounded-xl bg-red-500/10 text-red-500 flex items-center justify-center shrink-0 hover:bg-red-500 hover:text-white transition-all shadow-sm group" title="Clear Filter"><i class="bx bx-x text-2xl group-hover:rotate-90 transition-transform"></i></button>
                        <?php endif; ?>
                    </div>
                </div>

                <?php if ($logs_error !== ''): ?>
                    <div role="alert" class="text-center py-12 text-sm text-red-500"><?php echo htmlspecialchars($logs_error, ENT_QUOTES, 'UTF-8'); ?></div>
                <?php elseif (empty($logs)): ?>
                    <div class="text-center py-16">
                        <i class="bx bx-ghost text-6xl text-black/10 dark:text-white/10 mb-4"></i>
                        <h4 class="text-lg font-bold text-black/60 dark:text-white/60 uppercase tracking-widest">No Activity Found</h4>
                        <p class="text-xs text-black/40 dark:text-white/40 mt-2"><?php echo $date_filter !== '' ? 'No logs for the selected date.' : 'Your recent account actions will appear here.'; ?></p>
                        <?php if ($date_filter !== ''): ?><button type="button" onclick="clearDateFilter()" class="mt-6 text-[10px] font-bold uppercase tracking-widest text-accent hover:underline">Show All Logs</button><?php endif; ?>
                    </div>
                <?php else: ?>
                    <div class="space-y-4">
                        <?php foreach ($logs as $log): ?>
                            <article class="group relative bg-white dark:bg-[#121212] border border-black/5 dark:border-white/5 rounded-[1.25rem] p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center gap-4 hover:shadow-[0_8px_30px_rgb(0,0,0,0.04)] dark:hover:shadow-[0_8px_30px_rgb(255,255,255,0.02)] hover:border-accent/40 dark:hover:border-accent/40 transition-all duration-300 transform hover:-translate-y-0.5">
                                <div class="absolute left-0 top-0 bottom-0 w-1.5 bg-gradient-to-b from-accent to-accent/20 rounded-l-[1.25rem] opacity-0 group-hover:opacity-100 transition-opacity"></div>
                                <div class="w-12 h-12 rounded-full <?php echo htmlspecialchars($log['icon_bg'], ENT_QUOTES, 'UTF-8'); ?> border border-black/5 dark:border-white/5 flex items-center justify-center shrink-0 transition-colors">
                                    <i class="bx <?php echo htmlspecialchars($log['icon'], ENT_QUOTES, 'UTF-8'); ?> text-2xl <?php echo htmlspecialchars($log['icon_color'], ENT_QUOTES, 'UTF-8'); ?> group-hover:scale-110 transition-transform"></i>
                                </div>
                                <div class="flex-1 min-w-0">
                                    <div class="flex items-center justify-between gap-2 mb-1.5">
                                        <h4 class="font-bold text-black dark:text-white text-[13px] sm:text-sm uppercase tracking-wider truncate"><?php echo htmlspecialchars($log['action_type'], ENT_QUOTES, 'UTF-8'); ?></h4>
                                        <div class="flex flex-col items-end sm:hidden shrink-0 text-right">
                                            <span class="text-[9px] uppercase tracking-widest text-accent font-bold"><?php echo htmlspecialchars($log['log_date'], ENT_QUOTES, 'UTF-8'); ?></span>
                                            <span class="text-[9px] uppercase tracking-widest text-black/40 dark:text-white/40"><?php echo htmlspecialchars($log['log_time'], ENT_QUOTES, 'UTF-8'); ?></span>
                                        </div>
                                    </div>
                                    <p class="text-[11px] sm:text-xs text-black/50 dark:text-white/40 leading-relaxed pr-2"><?php echo htmlspecialchars($log['details'], ENT_QUOTES, 'UTF-8'); ?></p>
                                </div>
                                <div class="hidden sm:flex flex-col items-end shrink-0 pl-5 border-l border-black/5 dark:border-white/5">
                                    <span class="text-[10px] font-bold uppercase tracking-widest text-accent flex items-center gap-1.5"><i class="bx bx-calendar-alt text-sm"></i> <?php echo htmlspecialchars($log['log_date'], ENT_QUOTES, 'UTF-8'); ?></span>
                                    <span class="text-[9px] uppercase tracking-widest text-black/40 dark:text-white/40 mt-1 flex items-center gap-1.5"><i class="bx bx-time-five text-sm"></i> <?php echo htmlspecialchars($log['log_time'], ENT_QUOTES, 'UTF-8'); ?></span>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>

            <footer class="mt-12 md:mt-16 py-6 md:py-8 flex flex-col md:flex-row justify-between items-center gap-4 opacity-40 hover:opacity-100 transition-opacity animate-fade-in-up anim-delay-300">
                <p class="text-[8px] md:text-[9px] uppercase tracking-[0.5em] font-bold text-center">Hustle Friends Co. ® 2026</p>
                <div class="flex items-center gap-2"><div class="h-[1px] w-6 md:w-8 bg-black dark:bg-white"></div><p class="text-[8px] md:text-[9px] uppercase tracking-[0.5em] font-bold text-accent text-center">Work Hard • Stay Sharp</p><div class="h-[1px] w-6 md:w-8 bg-black dark:bg-white"></div></div>
            </footer>
        </div>
    </main>
    <div id="overlay" onclick="toggleSidebar()" class="fixed inset-0 bg-black/60 backdrop-blur-sm z-40 hidden transition-opacity duration-300"></div>
    <script>
        function toggleSidebar() {
            document.getElementById('sidebar').classList.toggle('-translate-x-full');
            document.getElementById('overlay').classList.toggle('hidden');
        }
        function filterByDate(selectedDate) {
            if (selectedDate) window.location.href = "staff_activitylogs.php?date=" + encodeURIComponent(selectedDate);
        }
        function clearDateFilter() {
            window.location.href = "staff_activitylogs.php";
        }
    </script>
</body>
</html>
