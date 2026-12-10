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
$page_title = "SETTINGS ® HUSTLE FRIENDS";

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
// ===============================================================
?>
<!DOCTYPE html>
<html lang="en" class="h-full">

<head>
    <link rel="icon" type="image/png" href="../public/assets/img/favicon.png" />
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
    <link href="../public/assets/css/app.css" rel="stylesheet" />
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
            body { @apply font-body bg-[#F6F3EC] dark:bg-darker text-black dark:text-white antialiased min-h-screen transition-colors duration-500 overflow-x-hidden; }
        }
        

        .glass-panel { @apply bg-white/60 dark:bg-panel/60 backdrop-blur-2xl border border-white/40 dark:border-white/5 shadow-xl; }

        /* --- THIN SCROLLBAR --- */
        ::-webkit-scrollbar { width: 4px; height: 4px; }
        ::-webkit-scrollbar-track { @apply bg-[#E5E7EB] dark:bg-[#1A1A1A] rounded-full; }
        ::-webkit-scrollbar-thumb { @apply bg-black/20 dark:bg-white/10 rounded-full transition-colors hover:bg-accent dark:hover:bg-accent; }
        * { scrollbar-width: thin; scrollbar-color: rgba(0,0,0,0.2) transparent; }
        .dark * { scrollbar-color: rgba(255,255,255,0.1) transparent; }


        /* BELL ANIMATION FROM DASHBOARD */
    </style>
</head>

<body class="flex flex-col lg:flex-row h-screen">

    <?php include __DIR__ . '/partials/sidebar.php'; ?>

    <main class="flex-1 flex flex-col min-w-0 h-full relative">
        <header class="h-20 shrink-0 border-b border-black/5 dark:border-white/5 bg-[#FBF8F1]/80 dark:bg-[#0A0A0A]/70 backdrop-blur-xl flex items-center justify-between px-6 md:px-12 z-40 sticky top-0">
            <div class="flex items-center gap-4">
                <button onclick="toggleSidebar()" class="lg:hidden text-2xl text-accent">
                    <i class='bx bx-menu-alt-left'></i>
                </button>
                <div class="flex flex-col">
                    <span class="text-[8px] uppercase tracking-[0.4em] text-accent font-bold mb-[-2px]">Account</span>
                    <h1 class="text-lg md:text-xl font-display tracking-wide text-black dark:text-white uppercase">
                        System <span class="text-black/40 dark:text-white/40">Settings</span>
                    </h1>
                </div>
            </div>

            <div class="flex items-center gap-4 md:gap-5">

                <?php include __DIR__ . '/partials/profile_chip.php'; ?>
                <?php include __DIR__ . '/partials/notif_bell.php'; ?>
            </div>
        </header>

        <div class="flex-1 overflow-y-auto p-4 md:p-10 lg:p-12 relative">
            
            <div class="absolute top-0 right-0 w-[300px] h-[300px] bg-accent/5 rounded-full blur-[80px] pointer-events-none"></div>

            <section class="mb-8 md:mb-12 animate-fade-in-up">
                <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-accent/10 border border-accent/20 mb-4">
                    <i class='bx bx-slider-alt text-accent'></i>
                    <p class="text-accent text-[8px] md:text-[9px] uppercase tracking-[0.3em] font-bold">Preferences & Security</p>
                </div>
                <div class="flex flex-col xl:flex-row xl:items-end justify-between gap-4 md:gap-6">
                    <div>
                        <h2 class="text-4xl md:text-7xl font-display leading-[0.9] text-black dark:text-white uppercase tracking-tight">
                            Control <br>
                            <span class="text-transparent bg-clip-text bg-gradient-to-r from-black to-black/50 dark:from-white dark:to-white/50 italic">Panel.</span>
                        </h2>
                    </div>
                    <p class="text-[10px] md:text-sm text-black/40 dark:text-white/40 max-w-md font-medium leading-relaxed xl:text-right">
                        Manage your account settings, personalize your Hustle Friends experience, and review your security logs here.
                    </p>
                </div>
            </section>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 lg:gap-6 animate-fade-in-up anim-delay-100 max-w-5xl">
                
                <a href="client_profile.php" class="glass-panel rounded-3xl p-5 sm:p-8 flex items-center gap-4 sm:gap-6 hover:-translate-y-1 hover:border-accent/40 dark:hover:border-accent/40 hover:shadow-[0_15px_40px_-15px_rgba(198,166,100,0.2)] transition-all duration-300 group">
                    <div class="w-14 h-14 sm:w-16 sm:h-16 rounded-2xl bg-black/[0.03] dark:bg-white/[0.03] border border-black/5 dark:border-white/5 flex items-center justify-center shrink-0 group-hover:bg-accent/10 group-hover:text-accent transition-colors">
                        <i class='bx bx-user-circle text-2xl sm:text-3xl text-black/60 dark:text-white/60 group-hover:text-accent transition-colors'></i>
                    </div>
                    <div class="flex-1 min-w-0">
                        <h3 class="font-display tracking-wide text-lg sm:text-xl text-black dark:text-white uppercase mb-1">My Profile</h3>
                        <p class="text-[10px] sm:text-xs text-black/50 dark:text-white/40 leading-relaxed pr-2 truncate sm:whitespace-normal">Update your personal information and contact details.</p>
                    </div>
                    <i class='bx bx-chevron-right text-2xl text-black/20 dark:text-white/20 group-hover:text-accent group-hover:translate-x-1 transition-all'></i>
                </a>

                <button onclick="toggleDarkMode()" class="glass-panel rounded-3xl p-5 sm:p-8 flex items-center text-left gap-4 sm:gap-6 hover:-translate-y-1 hover:border-accent/40 dark:hover:border-accent/40 hover:shadow-[0_15px_40px_-15px_rgba(198,166,100,0.2)] transition-all duration-300 group w-full">
                    <div class="w-14 h-14 sm:w-16 sm:h-16 rounded-2xl bg-black/[0.03] dark:bg-white/[0.03] border border-black/5 dark:border-white/5 flex items-center justify-center shrink-0 group-hover:bg-accent/10 group-hover:text-accent transition-colors">
                        <i class='bx bx-palette text-2xl sm:text-3xl text-black/60 dark:text-white/60 group-hover:text-accent transition-colors'></i>
                    </div>
                    <div class="flex-1 min-w-0">
                        <h3 class="font-display tracking-wide text-lg sm:text-xl text-black dark:text-white uppercase mb-1">Theme Appearance</h3>
                        <p class="text-[10px] sm:text-xs text-black/50 dark:text-white/40 leading-relaxed pr-2 truncate sm:whitespace-normal">Switch between Dark Mode and Light Mode.</p>
                    </div>
                    <div class="w-10 h-6 bg-black/10 dark:bg-accent/20 rounded-full relative transition-colors border border-black/5 dark:border-accent/30 shrink-0">
                        <div class="absolute top-1 left-1 dark:left-5 w-4 h-4 bg-black/40 dark:bg-accent rounded-full transition-all"></div>
                    </div>
                </button>

                <a href="client_activitylogs.php" class="glass-panel rounded-3xl p-5 sm:p-8 flex items-center gap-4 sm:gap-6 hover:-translate-y-1 hover:border-accent/40 dark:hover:border-accent/40 hover:shadow-[0_15px_40px_-15px_rgba(198,166,100,0.2)] transition-all duration-300 group">
                    <div class="w-14 h-14 sm:w-16 sm:h-16 rounded-2xl bg-black/[0.03] dark:bg-white/[0.03] border border-black/5 dark:border-white/5 flex items-center justify-center shrink-0 group-hover:bg-accent/10 group-hover:text-accent transition-colors">
                        <i class='bx bx-history text-2xl sm:text-3xl text-black/60 dark:text-white/60 group-hover:text-accent transition-colors'></i>
                    </div>
                    <div class="flex-1 min-w-0">
                        <h3 class="font-display tracking-wide text-lg sm:text-xl text-black dark:text-white uppercase mb-1">Activity Logs</h3>
                        <p class="text-[10px] sm:text-xs text-black/50 dark:text-white/40 leading-relaxed pr-2 truncate sm:whitespace-normal">Review the history of your logins and account actions.</p>
                    </div>
                    <i class='bx bx-chevron-right text-2xl text-black/20 dark:text-white/20 group-hover:text-accent group-hover:translate-x-1 transition-all'></i>
                </a>

                <a href="client_forgotpassword.php" class="glass-panel rounded-3xl p-5 sm:p-8 flex items-center gap-4 sm:gap-6 hover:-translate-y-1 hover:border-red-500/40 dark:hover:border-red-500/40 hover:shadow-[0_15px_40px_-15px_rgba(239,68,68,0.2)] transition-all duration-300 group">
                    <div class="w-14 h-14 sm:w-16 sm:h-16 rounded-2xl bg-black/[0.03] dark:bg-white/[0.03] border border-black/5 dark:border-white/5 flex items-center justify-center shrink-0 group-hover:bg-red-500/10 group-hover:text-red-500 transition-colors">
                        <i class='bx bx-lock-open-alt text-2xl sm:text-3xl text-black/60 dark:text-white/60 group-hover:text-red-500 transition-colors'></i>
                    </div>
                    <div class="flex-1 min-w-0">
                        <h3 class="font-display tracking-wide text-lg sm:text-xl text-black dark:text-white uppercase mb-1">Forget / Change Password</h3>
                        <p class="text-[10px] sm:text-xs text-black/50 dark:text-white/40 leading-relaxed pr-2 truncate sm:whitespace-normal">Reset or change your password for security purposes.</p>
                    </div>
                    <i class='bx bx-chevron-right text-2xl text-black/20 dark:text-white/20 group-hover:text-red-500 group-hover:translate-x-1 transition-all'></i>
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

        // ================= NOTIFICATION JS LOGIC ================= //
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
                // Background update sent successfully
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
