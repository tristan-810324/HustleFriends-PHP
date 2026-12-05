<?php
session_start();
require_once("../config/db.php");

// Security Check - onwer
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit;
}

$username = $_SESSION['username'];
$email = $_SESSION['email'];
$page_title = "ADMIN CONTROL ® HUSTLE FRIENDS";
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
                    colors: {
                        accent: "#C6A664",
                        darker: "#0A0A0A",
                    },
                    fontFamily: {
                        display: ["Bebas Neue", "cursive"],
                        body: ["Poppins", "sans-serif"],
                    },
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

        .stat-card {
            @apply bg-white dark:bg-[#151515] p-6 md:p-8 rounded-[2rem] 
                   border-2 border-black/[0.08] dark:border-white/10 
                   shadow-[0_10px_30px_-5px_rgba(0,0,0,0.1)] dark:shadow-none 
                   hover:border-accent transition-all duration-300;
        }

        .icon-box {
            @apply p-3 rounded-2xl bg-black/5 dark:bg-accent/5 text-black dark:text-accent border border-black/5 dark:border-accent/10;
        }

        ::-webkit-scrollbar {
            width: 8px;
            height: 8px;
        }

        ::-webkit-scrollbar-track {
            @apply bg-[#E5E7EB] dark:bg-[#1A1A1A] rounded-full;
        }

        ::-webkit-scrollbar-thumb {
            @apply bg-black/20 dark:bg-white/10 rounded-full transition-colors hover:bg-accent dark:hover:bg-accent;
        }
    </style>
</head>

<body class="flex flex-col lg:flex-row h-screen">

    <aside id="sidebar" class="fixed inset-y-0 left-0 z-50 w-72 lg:relative lg:translate-x-0 transform -translate-x-full transition-transform duration-300 flex flex-col border-r border-black/10 dark:border-white/5 bg-white dark:bg-[#0F0F0F]">
        <div class="p-10 flex justify-between items-center shrink-0">
            <img src="../public/assets/img/HustleLogoBlack.png" alt="Logo" class="h-8 w-auto dark:invert opacity-90">
            <button onclick="toggleSidebar()" class="lg:hidden text-2xl text-accent"><i class='bx bx-x'></i></button>
        </div>

        <nav class="flex-1 mt-4 overflow-y-auto custom-scrollbar">
            <p class="px-8 text-[9px] uppercase tracking-[0.4em] font-bold text-black/20 dark:text-white/10 mb-3">Administrator</p>
            <a href="admin_dashboard.php" class="nav-link active">
                <i class='bx bxs-pie-chart-alt-2 text-xl'></i>
                <span class="text-[11px] uppercase tracking-[0.2em]">Overview </span>
            </a>
            <a href="users_management.php" class="nav-link">
                <i class='bx bxs-user-account text-xl'></i>
                <span class="text-[11px] uppercase tracking-[0.2em]">User Control</span>
            </a>
            <a href="analytics.php" class="nav-link">
                <i class='bx bx-stats text-xl'></i>
                <span class="text-[11px] uppercase tracking-[0.2em]">Analytics</span>
            </a>

            <p class="px-8 text-[9px] uppercase tracking-[0.4em] font-bold text-black/20 dark:text-white/10 mb-3 mt-8">Business</p>
            <a href="inventory_admin.php" class="nav-link">
                <i class='bx bx-store-alt text-xl'></i>
                <span class="text-[11px] uppercase tracking-[0.2em]">Services</span>
            </a>
            <a href="revenue.php" class="nav-link">
                <i class='bx bx-money-withdraw text-xl'></i>
                <span class="text-[11px] uppercase tracking-[0.2em]">Revenue</span>
            </a>
            
            <p class="px-8 text-[9px] uppercase tracking-[0.4em] font-bold text-black/20 dark:text-white/10 mb-3 mt-8">System</p>
            <a href="system_settings.php" class="nav-link">
                <i class='bx bx-slider-alt text-xl'></i>
                <span class="text-[11px] uppercase tracking-[0.2em]">Configurations</span>
            </a>
            <a href="security_logs.php" class="nav-link">
                <i class='bx bx-shield-quarter text-xl'></i>
                <span class="text-[11px] uppercase tracking-[0.2em]">Security Logs</span>
            </a>
        </nav>

        <div class="p-8 border-t border-black/10 dark:border-white/5 shrink-0">
            <a href="../auth/logout.php" class="flex items-center gap-4 text-red-600 hover:text-red-500 transition-colors uppercase tracking-[0.2em] text-[10px] font-bold">
                    <i class='bx bx-power-off text-xl'></i>
                   Logout
            </a>
        </div>
    </aside>

    <main class="flex-1 flex flex-col min-w-0 h-full relative">
        <header class="h-20 shrink-0 border-b border-black/10 dark:border-white/5 bg-white/90 dark:bg-[#0F0F0F]/80 backdrop-blur-md flex items-center justify-between px-6 md:px-12 z-40">
            <div class="flex items-center gap-4">
                <button onclick="toggleSidebar()" class="lg:hidden text-2xl text-accent">
                    <i class='bx bx-menu-alt-left'></i>
                </button>
                <h1 class="text-xl md:text-2xl font-display tracking-tight text-black dark:text-white uppercase">
                    Admin <span class="italic text-stroke">Command</span>
                </h1>
            </div>

            <div class="flex items-center gap-4">
                <div class="hidden md:flex flex-col items-end mr-2">
                    <span class="text-[9px] uppercase tracking-widest font-black text-accent leading-none">Status</span>
                    <span class="text-[10px] uppercase font-bold text-green-500">System Online</span>
                </div>
                <button onclick="toggleDarkMode()" class="w-10 h-10 rounded-full border-2 border-black/10 dark:border-white/10 flex items-center justify-center hover:text-accent transition-all bg-white dark:bg-transparent shadow-sm">
                    <i class='bx bx-moon dark:hidden'></i>
                    <i class='bx bx-sun hidden dark:block'></i>
                </button>
                <div class="h-10 w-10 rounded-xl bg-black dark:bg-white flex items-center justify-center text-white dark:text-black font-bold text-xs shadow-lg">
                    AD
                </div>
            </div>
        </header>

        <div class="flex-1 overflow-y-auto p-6 md:p-12">
            <section class="mb-12">
                <p class="text-accent text-[10px] uppercase tracking-[0.4em] font-bold mb-2">Root Administrator</p>
                <h2 class="text-5xl md:text-7xl font-display leading-[0.9] text-black dark:text-white uppercase">
                    Empire, <br><span class="text-stroke italic">Overview.</span>
                </h2>
            </section>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-8 mb-12">
                <div class="stat-card group">
                    <p class="text-[10px] uppercase tracking-[0.2em] text-black/50 dark:text-white/30 font-black mb-4">Gross Revenue</p>
                    <div class="flex items-end justify-between">
                        <span class="text-5xl font-display text-black dark:text-accent leading-none">₱ 142.5K</span>
                        <div class="icon-box group-hover:bg-accent group-hover:text-white transition-colors">
                            <i class='bx bx-trending-up text-2xl'></i>
                        </div>
                    </div>
                </div>

                <div class="stat-card group">
                    <p class="text-[10px] uppercase tracking-[0.2em] text-black/50 dark:text-white/30 font-black mb-4">Total Clients</p>
                    <div class="flex items-end justify-between">
                        <span class="text-7xl font-display text-black dark:text-accent leading-none">842</span>
                        <div class="icon-box group-hover:bg-accent group-hover:text-white transition-colors">
                            <i class='bx bxs-user-detail text-2xl'></i>
                        </div>
                    </div>
                </div>

                <div class="stat-card group">
                    <p class="text-[10px] uppercase tracking-[0.2em] text-black/50 dark:text-white/30 font-black mb-4">System Uptime</p>
                    <div class="flex items-end justify-between">
                        <span class="text-5xl font-display text-black dark:text-accent leading-none uppercase tracking-tighter italic">99.9%</span>
                        <div class="icon-box group-hover:bg-accent group-hover:text-white transition-colors">
                            <i class='bx bx-pulse text-2xl'></i>
                        </div>
                    </div>
                </div>
            </div>

            <div class="bg-white dark:bg-[#151515] rounded-[2.5rem] border-2 border-black/[0.08] dark:border-white/10 overflow-hidden shadow-xl">
                <div class="p-8 border-b border-black/[0.08] dark:border-white/5 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
                    <h3 class="font-display text-3xl uppercase tracking-tight">Recent <span class="text-accent italic">Accounts</span></h3>
                    <button class="text-[10px] uppercase tracking-widest font-black text-accent border-b-2 border-accent hover:text-black dark:hover:text-white transition-colors">Manage All Users</button>
                </div>
                
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead class="hidden md:table-header-group bg-[#F9FAFB] dark:bg-[#1A1A1A]">
                            <tr class="text-[10px] uppercase tracking-widest text-black/40 dark:text-white/20 border-b border-black/10 dark:border-white/5">
                                <th class="px-8 py-5 font-bold">User</th>
                                <th class="px-8 py-5 font-bold">Role</th>
                                <th class="px-8 py-5 font-bold">Last Active</th>
                                <th class="px-8 py-5 font-bold text-right">Access</th>
                            </tr>
                        </thead>
                        <tbody class="text-sm divide-y divide-black/5 dark:divide-white/5">
                            <?php 
                            $demo_users = [['name'=>'Staff_Mark', 'role'=>'Staff'], ['name'=>'Client_Sarah', 'role'=>'Client'], ['name'=>'Hustle_Dev', 'role'=>'Admin']];
                            foreach($demo_users as $user): ?>
                            <tr class="flex flex-col md:table-row hover:bg-black/[0.02] transition-colors p-6 md:p-0">
                                <td class="px-0 md:px-8 py-2 md:py-6 flex justify-between md:table-cell items-center">
                                    <span class="md:hidden text-[9px] uppercase tracking-widest font-bold text-black/30 dark:text-white/20">User</span>
                                    <div>
                                        <p class="font-bold uppercase tracking-wide text-xs"><?php echo $user['name']; ?></p>
                                        <p class="text-[10px] text-black/40 dark:text-white/40 font-mono">ID: HF-2026-<?php echo rand(100,999); ?></p>
                                    </div>
                                </td>
                                <td class="px-0 md:px-8 py-2 md:py-6 flex justify-between md:table-cell items-center">
                                    <span class="md:hidden text-[9px] uppercase tracking-widest font-bold text-black/30 dark:text-white/20">Role</span>
                                    <span class="text-[10px] font-black uppercase italic"><?php echo $user['role']; ?></span>
                                </td>
                                <td class="px-0 md:px-8 py-2 md:py-6 flex justify-between md:table-cell items-center text-black/50 dark:text-white/40 italic">
                                    <span class="md:hidden text-[9px] uppercase tracking-widest font-bold text-black/30 dark:text-white/20">Activity</span>
                                    2 mins ago
                                </td>
                                <td class="px-0 md:px-8 py-2 md:py-6 flex justify-between md:table-cell items-center text-right">
                                    <span class="md:hidden text-[9px] uppercase tracking-widest font-bold text-black/30 dark:text-white/20">Control</span>
                                    <div class="flex gap-2 justify-end">
                                        <button class="w-8 h-8 rounded-lg bg-blue-500/10 text-blue-500 flex items-center justify-center hover:bg-blue-500 hover:text-white transition-all"><i class='bx bx-edit-alt'></i></button>
                                        <button class="w-8 h-8 rounded-lg bg-red-500/10 text-red-500 flex items-center justify-center hover:bg-red-500 hover:text-white transition-all"><i class='bx bx-block'></i></button>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <footer class="mt-16 py-8 border-t border-black/10 dark:border-white/5 flex flex-col md:flex-row justify-between items-center gap-4 opacity-40">
                <p class="text-[9px] uppercase tracking-[0.5em] font-bold">Hustle Friends Co. ® 2026 Management</p>
                <p class="text-[9px] uppercase tracking-[0.5em] font-bold italic text-accent">Security Clearance: LEVEL 10</p>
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
    </script>
</body>
</html>