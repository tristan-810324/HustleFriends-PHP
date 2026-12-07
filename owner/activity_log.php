<?php
session_start();
require_once("../config/db.php");

// Security Check - Owner Only
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'owner') {
    header("Location: ../auth/login.php");
    exit;
}

$username = $_SESSION['username'];
$page_title = "ACTIVITY LOGS ® HUSTLE FRIENDS";

// Fetch exact logs from database
$logs_sql = "SELECT * FROM activity_logs ORDER BY created_at DESC LIMIT 200";
$logs_res = $conn->query($logs_sql);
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
                   shadow-[0_15px_35px_-10px_rgba(0,0,0,0.05)] dark:shadow-none 
                   hover:border-accent/40 transition-all duration-500;
        }

        /* INAYOS ANG FONT SIZE DITO PARA SA BUTTONS */
        .filter-btn { @apply px-6 py-2 rounded-xl text-xs font-bold uppercase tracking-wider border border-black/10 dark:border-white/10 transition-all duration-300 hover:bg-accent hover:text-black; }
        .filter-btn.active { @apply bg-accent text-black border-accent shadow-lg shadow-accent/20; }
        
        ::-webkit-scrollbar { width: 6px; }
        ::-webkit-scrollbar-track { @apply bg-[#E5E7EB] dark:bg-[#1A1A1A]; }
        ::-webkit-scrollbar-thumb { @apply bg-black/20 dark:bg-white/10 rounded-full hover:bg-accent; }

        /* MANIPIS NA SCROLLBAR PARA SA TABLE (4px) */
        .custom-scrollbar::-webkit-scrollbar { width: 4px; height: 4px; }
        .custom-scrollbar::-webkit-scrollbar-track { @apply bg-[#E5E7EB] dark:bg-[#1A1A1A] rounded-full; }
        .custom-scrollbar::-webkit-scrollbar-thumb { @apply bg-black/20 dark:bg-white/10 rounded-full transition-colors hover:bg-accent dark:hover:bg-accent; }
    </style>
</head>

<body class="flex flex-col lg:flex-row h-screen overflow-hidden">

    <aside id="sidebar" class="fixed inset-y-0 left-0 z-50 w-72 lg:relative lg:translate-x-0 transform -translate-x-full transition-transform duration-300 flex flex-col border-r border-black/10 dark:border-white/5 bg-white dark:bg-[#0F0F0F]">
        <div class="p-8 flex justify-between items-center">
            <img src="../public/assets/img/HustleLogoBlack.png" alt="Logo" class="h-8 w-auto dark:invert opacity-90">
            <button onclick="toggleSidebar()" class="lg:hidden text-2xl text-accent"><i class='bx bx-x'></i></button>
        </div>

        <nav class="flex-1 overflow-y-auto pb-10 custom-scrollbar">
            <p class="px-8 text-[9px] uppercase tracking-[0.4em] font-bold text-black/20 dark:text-white/10 mb-2">Main</p>
            <a href="owner_dashboard.php" class="nav-link"><i class='bx bxs-home-circle text-xl'></i><span class="text-[11px] uppercase tracking-[0.2em]">Home</span></a>
            <a href="owner_stats.php" class="nav-link"><i class='bx bx-line-chart text-xl'></i><span class="text-[11px] uppercase tracking-[0.2em]">Overall Sales</span></a>

            <p class="px-8 text-[9px] uppercase tracking-[0.4em] font-bold text-black/20 dark:text-white/10 mb-2 mt-6">Store Inventory</p>
            <a href="owner_additems.php" class="nav-link"><i class='bx bx-plus-circle text-xl'></i><span class="text-[11px] uppercase tracking-[0.2em]">Add Items</span></a>
            <a href="owner_viewstocks.php" class="nav-link"><i class='bx bx-package text-xl'></i><span class="text-[11px] uppercase tracking-[0.2em]">Inventory / Stock</span></a>
            
            <p class="px-8 text-[9px] uppercase tracking-[0.4em] font-bold text-black/20 dark:text-white/10 mb-2 mt-6">Histories</p>
            <a href="owner_paymenthistory.php" class="nav-link"><i class='bx bx-receipt text-xl'></i><span class="text-[11px] uppercase tracking-[0.2em]">Payment History</span></a>
            <a href="owner_schedules.php" class="nav-link"><i class='bx bx-history text-xl'></i><span class="text-[11px] uppercase tracking-[0.2em]">Booking History</span></a>

            <p class="px-8 text-[9px] uppercase tracking-[0.4em] font-bold text-black/20 dark:text-white/10 mb-2 mt-6">Management</p>
            <a href="owner_management.php" class="nav-link"><i class='bx bx-group text-xl'></i><span class="text-[11px] uppercase tracking-[0.2em]">Staff Management</span></a>
            <a href="owner_messages.php" class="nav-link"><i class='bx bx-message-square-dots text-xl'></i><span class="text-[11px] uppercase tracking-[0.2em]">Messages</span></a>
            <a href="activity_log.php" class="nav-link active"><i class='bx bx-list-ul text-xl'></i><span class="text-[11px] uppercase tracking-[0.2em]">Activity Log</span></a>
        </nav>

        <div class="p-8 border-t border-black/10 dark:border-white/5">
            <a href="../auth/logout.php" class="flex items-center gap-4 text-red-600 hover:text-red-500 transition-colors uppercase tracking-[0.2em] text-[10px] font-bold">
                <i class='bx bx-power-off text-xl'></i> Log out
            </a>
        </div>
    </aside>

    <main class="flex-1 flex flex-col min-w-0 h-full overflow-hidden">
        <header class="h-16 shrink-0 border-b border-black/10 dark:border-white/5 bg-white/90 dark:bg-[#0F0F0F]/80 backdrop-blur-md flex items-center justify-between px-6 md:px-10 z-40">
            <div class="flex items-center gap-4">
                <button onclick="toggleSidebar()" class="lg:hidden text-2xl text-accent"><i class='bx bx-menu-alt-left'></i></button>
                <h1 class="text-xl font-display text-black dark:text-white uppercase tracking-tight">Owner <span class="italic text-stroke">Command</span></h1>
            </div>
            <div class="flex items-center gap-4">
                <button onclick="toggleDarkMode()" class="w-9 h-9 rounded-full border border-black/10 dark:border-white/10 flex items-center justify-center hover:text-accent transition-all bg-white dark:bg-transparent">
                    <i class='bx bx-moon dark:hidden'></i><i class='bx bx-sun hidden dark:block'></i>
                </button>
                <div class="h-9 px-4 rounded-lg bg-black dark:bg-accent flex items-center justify-center text-white dark:text-black font-bold text-[9px] uppercase tracking-widest">
                    <?php echo $username; ?>
                </div>
            </div>
        </header>

        <div class="flex-1 overflow-y-auto p-6 md:p-10 lg:p-12 custom-scrollbar">
            <section class="mb-10 flex flex-col md:flex-row md:items-end justify-between gap-6">
                <div>
                    <p class="text-accent text-[10px] uppercase tracking-[0.4em] font-bold mb-2">System Monitoring</p>
                    <h2 class="text-5xl md:text-6xl font-display leading-[0.9] text-black dark:text-white uppercase">
                        Activity <br><span class="text-stroke italic text-accent">Logs.</span>
                    </h2>
                </div>
                <div class="flex items-center gap-2 px-4 py-2 bg-accent/5 rounded-full border border-accent/10">
                    <span class="w-1.5 h-1.5 bg-accent rounded-full animate-pulse"></span>
                    <p class="text-[8px] uppercase tracking-[0.2em] font-black text-accent">Live Database Feed</p>
                </div>
            </section>

            <div class="saas-card overflow-hidden">
                <div class="flex flex-col md:flex-row md:items-center justify-between mb-10 gap-6">
                    <div>
                        <h5 class="font-display text-3xl uppercase italic tracking-tight">Audit <span class="text-accent">Trail</span></h5>
                        <p class="text-[10px] uppercase tracking-widest opacity-40 mt-1">Real-time tracking of staff and owner operations</p>
                    </div>

                    <div class="flex flex-wrap gap-2">
                        <button onclick="filterTable('all')" id="btn-all" class="filter-btn active">All Logs</button>
                        <button onclick="filterTable('owner')" id="btn-owner" class="filter-btn">Owner</button>
                        <button onclick="filterTable('staff')" id="btn-staff" class="filter-btn">Staff</button>                    </div>
                </div>

                <!-- DITO IDINAGDAG ANG OVERFLOW-Y-AUTO, MAX-H-[600px] AT CUSTOM-SCROLLBAR -->
                <div class="overflow-x-auto overflow-y-auto max-h-[600px] px-1 custom-scrollbar">
                    <table class="w-full text-left border-separate border-spacing-y-4" id="logTable">
                        <thead>
                            <tr class="text-xs md:text-sm uppercase tracking-wider text-black/50 dark:text-white/40 font-bold">
                                <th class="px-6 py-2 sticky top-0 bg-white dark:bg-[#151515] z-10 border-b border-black/5 dark:border-white/5">User / Role</th>
                                <th class="px-6 py-2 sticky top-0 bg-white dark:bg-[#151515] z-10 border-b border-black/5 dark:border-white/5">Action Executed</th>
                                <th class="px-6 py-2 sticky top-0 bg-white dark:bg-[#151515] z-10 border-b border-black/5 dark:border-white/5">Timestamp</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($logs_res && $logs_res->num_rows > 0): ?>
                                <?php while($log = $logs_res->fetch_assoc()): 
                                    $role = strtolower($log['role']);
                                    $role_bg = ($role === 'owner') ? 'bg-red-500/10 text-red-500' : (($role === 'admin') ? 'bg-blue-500/10 text-blue-500' : 'bg-emerald-500/10 text-emerald-500');
                                    $role_icon = ($role === 'owner') ? 'bx-crown' : 'bx-user-circle';
                                ?>
                                <tr class="log-row bg-black/[0.02] dark:bg-white/[0.02] hover:bg-black/[0.04] dark:hover:bg-white/[0.04] transition-all duration-300" data-role="<?php echo $role; ?>">
                                    <td class="px-6 py-5 rounded-l-[2rem] border-y border-l border-black/5 dark:border-white/5 w-1/3">
                                        <div class="flex items-center gap-4">
                                            <div class="w-12 h-12 rounded-full <?php echo $role_bg; ?> flex items-center justify-center border border-current/20 shrink-0">
                                                <i class='bx <?php echo $role_icon; ?> text-2xl'></i>
                                            </div>
                                            <div class="flex flex-col">
                                                <p class="text-sm md:text-base font-bold text-black dark:text-white"><?php echo htmlspecialchars($log['username']); ?></p>
                                                <p class="text-[10px] md:text-xs opacity-60 uppercase tracking-widest font-semibold mt-1"><?php echo $role; ?></p>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-6 py-5 border-y border-black/5 dark:border-white/5 w-1/2">
                                        <div class="flex flex-col">
                                            <span class="text-xs md:text-sm font-black text-accent tracking-wider uppercase"><?php echo htmlspecialchars($log['action_type']); ?></span>
                                            <p class="text-xs md:text-sm opacity-80 font-medium normal-case mt-1 text-black dark:text-white">"<?php echo htmlspecialchars($log['details']); ?>"</p>
                                        </div>
                                    </td>
                                    <td class="px-6 py-5 rounded-r-[2rem] border-y border-r border-black/5 dark:border-white/5 whitespace-nowrap">
                                        <p class="text-xs md:text-sm font-bold text-black dark:text-white opacity-90"><?php echo date('M d, Y', strtotime($log['created_at'])); ?></p>
                                        <p class="text-[10px] md:text-xs mt-1 opacity-60 font-mono"><?php echo date('h:i:s A', strtotime($log['created_at'])); ?></p>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="3" class="text-center py-24 opacity-40 font-semibold tracking-wider text-sm md:text-base">No activity logs found in database.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <footer class="mt-20 py-10 border-t border-black/5 dark:border-white/5 flex flex-col md:flex-row justify-between items-center opacity-30 gap-6 text-[10px] font-bold uppercase tracking-widest">
                <p>Hustle Friends Co. ® 2026</p>
                <p class="italic text-accent">Security Audit: Secured</p>
            </footer>
        </div>
    </main>

    <script>
        function toggleSidebar() { document.getElementById('sidebar').classList.toggle('-translate-x-full'); }
        function toggleDarkMode() {
            document.documentElement.classList.toggle('dark');
            localStorage.setItem('color-theme', document.documentElement.classList.contains('dark') ? 'dark' : 'light');
        }

        function filterTable(roleFilter) {
            const rows = document.querySelectorAll('.log-row');
            const buttons = document.querySelectorAll('.filter-btn');

            buttons.forEach(btn => btn.classList.remove('active'));
            document.getElementById('btn-' + roleFilter).classList.add('active');

            rows.forEach(row => {
                const rowRole = row.getAttribute('data-role');
                if (roleFilter === 'all' || rowRole === roleFilter) {
                    row.style.display = 'table-row';
                } else {
                    row.style.display = 'none';
                }
            });
        }
    </script>
</body>
</html>