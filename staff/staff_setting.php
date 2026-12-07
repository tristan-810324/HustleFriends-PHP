<?php
session_start();
require_once("../config/db.php");

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'staff') {
    header("Location: ../auth/login.php");
    exit;
}

$username = $_SESSION['username'];
$page_title = "SETTINGS ® HUSTLE FRIENDS";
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
    <link href="https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css" rel="stylesheet">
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

        ::-webkit-scrollbar { width: 4px; height: 4px; }
        ::-webkit-scrollbar-track { @apply bg-[#E5E7EB] dark:bg-[#1A1A1A] rounded-full; }
        ::-webkit-scrollbar-thumb { @apply bg-black/20 dark:bg-white/10 rounded-full transition-colors hover:bg-accent dark:hover:bg-accent; }
        * { scrollbar-width: thin; scrollbar-color: rgba(0,0,0,0.2) transparent; }
        .dark * { scrollbar-color: rgba(255,255,255,0.1) transparent; }

        .anim-delay-100 { animation-delay: 100ms; opacity: 0; }
        .anim-delay-300 { animation-delay: 300ms; opacity: 0; }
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
            <a href="../auth/logout.php" class="flex items-center gap-4 text-red-600 hover:text-red-500 transition-colors uppercase tracking-[0.2em] text-[10px] font-bold group">
                <i class="bx bx-log-out-circle text-xl group-hover:-translate-x-1 transition-transform"></i> Sign Out
            </a>
        </div>
    </aside>

    <main class="flex-1 flex flex-col min-w-0 h-full relative">
        <header class="h-20 shrink-0 border-b border-black/5 dark:border-white/5 bg-white/70 dark:bg-[#0A0A0A]/70 backdrop-blur-xl flex items-center justify-between px-6 md:px-12 z-40 sticky top-0">
            <div class="flex items-center gap-4">
                <button onclick="toggleSidebar()" class="lg:hidden text-2xl text-accent" aria-label="Open navigation"><i class="bx bx-menu-alt-left"></i></button>
                <div class="flex flex-col">
                    <span class="text-[8px] uppercase tracking-[0.4em] text-accent font-bold mb-[-2px]">Account</span>
                    <h1 class="text-lg md:text-xl font-display tracking-wide text-black dark:text-white uppercase">System <span class="text-black/40 dark:text-white/40">Settings</span></h1>
                </div>
            </div>
            <a href="staff_notif.php" aria-label="Open notifications" class="w-10 h-10 rounded-full border border-black/10 dark:border-white/10 flex items-center justify-center text-black/60 hover:text-accent dark:text-white/60 dark:hover:text-accent transition-all bg-white dark:bg-[#121212] shadow-sm">
                <i class="bx bx-bell text-lg"></i>
            </a>
        </header>

        <div class="flex-1 overflow-y-auto p-4 md:p-10 lg:p-12 relative">
            <div class="absolute top-0 right-0 w-[300px] h-[300px] bg-accent/5 rounded-full blur-[80px] pointer-events-none"></div>

            <section class="mb-8 md:mb-12 animate-fade-in-up">
                <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-accent/10 border border-accent/20 mb-4">
                    <i class="bx bx-slider-alt text-accent"></i>
                    <p class="text-accent text-[8px] md:text-[9px] uppercase tracking-[0.3em] font-bold">Preferences &amp; Security</p>
                </div>
                <div class="flex flex-col xl:flex-row xl:items-end justify-between gap-4 md:gap-6">
                    <h2 class="text-4xl md:text-7xl font-display leading-[0.9] text-black dark:text-white uppercase tracking-tight">
                        Control <br>
                        <span class="text-transparent bg-clip-text bg-gradient-to-r from-black to-black/50 dark:from-white dark:to-white/50 italic">Panel.</span>
                    </h2>
                    <p class="text-[10px] md:text-sm text-black/40 dark:text-white/40 max-w-md font-medium leading-relaxed xl:text-right">
                        Manage your account settings, personalize your Hustle Friends experience, and review your security logs here.
                    </p>
                </div>
            </section>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 lg:gap-6 animate-fade-in-up anim-delay-100 max-w-5xl">
                <a href="staff_profile.php#profile-settings" class="glass-panel rounded-3xl p-5 sm:p-8 flex items-center gap-4 sm:gap-6 hover:-translate-y-1 hover:border-accent/40 dark:hover:border-accent/40 hover:shadow-[0_15px_40px_-15px_rgba(198,166,100,0.2)] transition-all duration-300 group">
                    <div class="w-14 h-14 sm:w-16 sm:h-16 rounded-2xl bg-black/[0.03] dark:bg-white/[0.03] border border-black/5 dark:border-white/5 flex items-center justify-center shrink-0 group-hover:bg-accent/10 group-hover:text-accent transition-colors">
                        <i class="bx bx-user-circle text-2xl sm:text-3xl text-black/60 dark:text-white/60 group-hover:text-accent transition-colors"></i>
                    </div>
                    <div class="flex-1 min-w-0">
                        <h3 class="font-display tracking-wide text-lg sm:text-xl text-black dark:text-white uppercase mb-1">My Profile</h3>
                        <p class="text-[10px] sm:text-xs text-black/50 dark:text-white/40 leading-relaxed pr-2 truncate sm:whitespace-normal">Update your personal information and contact details.</p>
                    </div>
                    <i class="bx bx-chevron-right text-2xl text-black/20 dark:text-white/20 group-hover:text-accent group-hover:translate-x-1 transition-all"></i>
                </a>

                <button type="button" onclick="toggleDarkMode()" class="glass-panel rounded-3xl p-5 sm:p-8 flex items-center text-left gap-4 sm:gap-6 hover:-translate-y-1 hover:border-accent/40 dark:hover:border-accent/40 hover:shadow-[0_15px_40px_-15px_rgba(198,166,100,0.2)] transition-all duration-300 group w-full">
                    <div class="w-14 h-14 sm:w-16 sm:h-16 rounded-2xl bg-black/[0.03] dark:bg-white/[0.03] border border-black/5 dark:border-white/5 flex items-center justify-center shrink-0 group-hover:bg-accent/10 group-hover:text-accent transition-colors">
                        <i class="bx bx-palette text-2xl sm:text-3xl text-black/60 dark:text-white/60 group-hover:text-accent transition-colors"></i>
                    </div>
                    <div class="flex-1 min-w-0">
                        <h3 class="font-display tracking-wide text-lg sm:text-xl text-black dark:text-white uppercase mb-1">Theme Appearance</h3>
                        <p class="text-[10px] sm:text-xs text-black/50 dark:text-white/40 leading-relaxed pr-2 truncate sm:whitespace-normal">Switch between Dark Mode and Light Mode.</p>
                    </div>
                    <div class="w-10 h-6 bg-black/10 dark:bg-accent/20 rounded-full relative transition-colors border border-black/5 dark:border-accent/30 shrink-0" aria-hidden="true">
                        <div class="absolute top-1 left-1 dark:left-5 w-4 h-4 bg-black/40 dark:bg-accent rounded-full transition-all"></div>
                    </div>
                </button>

                <a href="staff_activitylogs.php" class="glass-panel rounded-3xl p-5 sm:p-8 flex items-center gap-4 sm:gap-6 hover:-translate-y-1 hover:border-accent/40 dark:hover:border-accent/40 hover:shadow-[0_15px_40px_-15px_rgba(198,166,100,0.2)] transition-all duration-300 group">
                    <div class="w-14 h-14 sm:w-16 sm:h-16 rounded-2xl bg-black/[0.03] dark:bg-white/[0.03] border border-black/5 dark:border-white/5 flex items-center justify-center shrink-0 group-hover:bg-accent/10 group-hover:text-accent transition-colors">
                        <i class="bx bx-history text-2xl sm:text-3xl text-black/60 dark:text-white/60 group-hover:text-accent transition-colors"></i>
                    </div>
                    <div class="flex-1 min-w-0">
                        <h3 class="font-display tracking-wide text-lg sm:text-xl text-black dark:text-white uppercase mb-1">Activity Logs</h3>
                        <p class="text-[10px] sm:text-xs text-black/50 dark:text-white/40 leading-relaxed pr-2 truncate sm:whitespace-normal">Review the history of your logins and account actions.</p>
                    </div>
                    <i class="bx bx-chevron-right text-2xl text-black/20 dark:text-white/20 group-hover:text-accent group-hover:translate-x-1 transition-all"></i>
                </a>

                <a href="../auth/forgot_Password.php" class="glass-panel rounded-3xl p-5 sm:p-8 flex items-center gap-4 sm:gap-6 hover:-translate-y-1 hover:border-red-500/40 dark:hover:border-red-500/40 hover:shadow-[0_15px_40px_-15px_rgba(239,68,68,0.2)] transition-all duration-300 group">
                    <div class="w-14 h-14 sm:w-16 sm:h-16 rounded-2xl bg-black/[0.03] dark:bg-white/[0.03] border border-black/5 dark:border-white/5 flex items-center justify-center shrink-0 group-hover:bg-red-500/10 group-hover:text-red-500 transition-colors">
                        <i class="bx bx-lock-open-alt text-2xl sm:text-3xl text-black/60 dark:text-white/60 group-hover:text-red-500 transition-colors"></i>
                    </div>
                    <div class="flex-1 min-w-0">
                        <h3 class="font-display tracking-wide text-lg sm:text-xl text-black dark:text-white uppercase mb-1">Forget / Change Password</h3>
                        <p class="text-[10px] sm:text-xs text-black/50 dark:text-white/40 leading-relaxed pr-2 truncate sm:whitespace-normal">Reset or change your password for security purposes.</p>
                    </div>
                    <i class="bx bx-chevron-right text-2xl text-black/20 dark:text-white/20 group-hover:text-red-500 group-hover:translate-x-1 transition-all"></i>
                </a>
            </div>

            <footer class="mt-12 md:mt-16 py-6 md:py-8 flex flex-col md:flex-row justify-between items-center gap-4 opacity-40 hover:opacity-100 transition-opacity animate-fade-in-up anim-delay-300">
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
            document.getElementById('sidebar').classList.toggle('-translate-x-full');
            document.getElementById('overlay').classList.toggle('hidden');
        }

        function toggleDarkMode() {
            const isDark = document.documentElement.classList.toggle('dark');
            localStorage.setItem('color-theme', isDark ? 'dark' : 'light');
        }
    </script>
</body>
</html>
