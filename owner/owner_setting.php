<?php
session_start();
date_default_timezone_set('Asia/Manila');
require_once("../config/db.php");

// Security Check - Owner Only
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'owner') {
    header("Location: ../auth/login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$username = $_SESSION['username'];
$email = $_SESSION['email'] ?? ''; 
$page_title = "SYSTEM SETTINGS ® HUSTLE FRIENDS";

$success_msg = "";
$error_msg = "";

// ================= HANDLER: UPDATE PASSWORD =================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];

    if ($new_password !== $confirm_password) {
        $error_msg = "New passwords do not match.";
    } else {
        $stmt = $conn->prepare("SELECT password FROM users WHERE id = ?");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $res = $stmt->get_result();
        
        if ($res && $res->num_rows > 0) {
            $user_data = $res->fetch_assoc();
            if (password_verify($current_password, $user_data['password'])) {
                $hashed_new = password_hash($new_password, PASSWORD_DEFAULT);
                $upd_stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
                $upd_stmt->bind_param("si", $hashed_new, $user_id);
                if ($upd_stmt->execute()) {
                    
                    // --- LOG RECORD ---
                    $log_stmt = $conn->prepare("INSERT INTO activity_logs (user_id, username, role, action_type, details) VALUES (?, ?, ?, 'Password Update', 'Owner changed their access key/password.')");
                    $log_stmt->bind_param("iss", $user_id, $username, $_SESSION['role']);
                    $log_stmt->execute();
                    
                    $success_msg = "Access key updated successfully.";
                } else {
                    $error_msg = "Failed to update password. Please try again.";
                }
            } else {
                $error_msg = "Incorrect current password.";
            }
        }
    }
}

// ================= HANDLER: DELETE ACCOUNT =================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_account'])) {
    $delete_password = $_POST['delete_password'];
    
    $stmt = $conn->prepare("SELECT password FROM users WHERE id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $res = $stmt->get_result();
    
    if ($res && $res->num_rows > 0) {
        $user_data = $res->fetch_assoc();
        if (password_verify($delete_password, $user_data['password'])) {
            $del_stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
            $del_stmt->bind_param("i", $user_id);
            if ($del_stmt->execute()) {
                session_destroy();
                header("Location: ../auth/login.php?msg=terminal_wiped");
                exit;
            } else {
                $error_msg = "Failed to terminate terminal. Contact superadmin.";
            }
        } else {
            $error_msg = "Incorrect authorization key for termination.";
        }
    }
}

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
    if (strpos($type, 'sales') !== false || strpos($type, 'booking') !== false) {
        $icon = "bx-shopping-bag";
        $icon_bg = "bg-green-500/10 text-green-500";
    } elseif (strpos($type, 'membership') !== false || strpos($type, 'vip') !== false) {
        $icon = "bx-crown";
        $icon_bg = "bg-accent/10 text-accent";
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
        

        .glass-panel { @apply bg-[#FFFCF5]/60 dark:bg-panel/60 backdrop-blur-2xl border border-white/40 dark:border-white/5 shadow-xl; }

        .input-field { @apply w-full bg-black/[0.03] dark:bg-white/[0.02] border border-black/10 dark:border-white/10 rounded-xl px-4 py-3.5 text-sm text-black dark:text-white focus:outline-none focus:border-accent dark:focus:border-accent transition-all shadow-inner; }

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
        <?php $topbar_title = 'Settings'; $topbar_eyebrow = 'Account'; include __DIR__ . '/partials/topbar.php'; ?>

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
                            Terminal <br>
                            <span class="text-transparent bg-clip-text bg-gradient-to-r from-black to-black/50 dark:from-white dark:to-white/50 italic">Settings.</span>
                        </h2>
                    </div>
                    <p class="text-[10px] md:text-sm text-black/40 dark:text-white/40 max-w-md font-medium leading-relaxed xl:text-right">
                        Manage your executive access, personalize your terminal appearance, and review critical system logs here.
                    </p>
                </div>
            </section>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 lg:gap-6 animate-fade-in-up anim-delay-100 max-w-5xl">
                
                <a href="owner_profile.php" class="glass-panel rounded-3xl p-5 sm:p-8 flex items-center gap-4 sm:gap-6 hover:-translate-y-1 hover:border-accent/40 dark:hover:border-accent/40 hover:shadow-[0_15px_40px_-15px_rgba(198,166,100,0.2)] transition-all duration-300 group">
                    <div class="w-14 h-14 sm:w-16 sm:h-16 rounded-2xl bg-black/[0.03] dark:bg-white/[0.03] border border-black/5 dark:border-white/5 flex items-center justify-center shrink-0 group-hover:bg-accent/10 group-hover:text-accent transition-colors">
                        <i class='bx bx-id-card text-2xl sm:text-3xl text-black/60 dark:text-white/60 group-hover:text-accent transition-colors'></i>
                    </div>
                    <div class="flex-1 min-w-0">
                        <h3 class="font-display tracking-wide text-lg sm:text-xl text-black dark:text-white uppercase mb-1">Identity Configuration</h3>
                        <p class="text-[10px] sm:text-xs text-black/50 dark:text-white/40 leading-relaxed pr-2 truncate sm:whitespace-normal">Update your profile details and personal credentials.</p>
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

                <a href="activity_log.php" class="glass-panel rounded-3xl p-5 sm:p-8 flex items-center gap-4 sm:gap-6 hover:-translate-y-1 hover:border-emerald-500/40 dark:hover:border-emerald-500/40 hover:shadow-[0_15px_40px_-15px_rgba(16,185,129,0.2)] transition-all duration-300 group">
                    <div class="w-14 h-14 sm:w-16 sm:h-16 rounded-2xl bg-black/[0.03] dark:bg-white/[0.03] border border-black/5 dark:border-white/5 flex items-center justify-center shrink-0 group-hover:bg-emerald-500/10 group-hover:text-emerald-500 transition-colors">
                        <i class='bx bx-radar text-2xl sm:text-3xl text-black/60 dark:text-white/60 group-hover:text-emerald-500 transition-colors'></i>
                    </div>
                    <div class="flex-1 min-w-0">
                        <h3 class="font-display tracking-wide text-lg sm:text-xl text-black dark:text-white uppercase mb-1">Operational Activity</h3>
                        <p class="text-[10px] sm:text-xs text-black/50 dark:text-white/40 leading-relaxed pr-2 truncate sm:whitespace-normal">Review the history of your system actions and logs.</p>
                    </div>
                    <i class='bx bx-chevron-right text-2xl text-black/20 dark:text-white/20 group-hover:text-emerald-500 group-hover:translate-x-1 transition-all'></i>
                </a>

                <button onclick="toggleModal('passwordModal')" class="glass-panel rounded-3xl p-5 sm:p-8 flex items-center text-left gap-4 sm:gap-6 hover:-translate-y-1 hover:border-blue-500/40 dark:hover:border-blue-500/40 hover:shadow-[0_15px_40px_-15px_rgba(59,130,246,0.2)] transition-all duration-300 group w-full">
                    <div class="w-14 h-14 sm:w-16 sm:h-16 rounded-2xl bg-black/[0.03] dark:bg-white/[0.03] border border-black/5 dark:border-white/5 flex items-center justify-center shrink-0 group-hover:bg-blue-500/10 group-hover:text-blue-500 transition-colors">
                        <i class='bx bx-key text-2xl sm:text-3xl text-black/60 dark:text-white/60 group-hover:text-blue-500 transition-colors'></i>
                    </div>
                    <div class="flex-1 min-w-0">
                        <h3 class="font-display tracking-wide text-lg sm:text-xl text-black dark:text-white uppercase mb-1">Access Key Console</h3>
                        <p class="text-[10px] sm:text-xs text-black/50 dark:text-white/40 leading-relaxed pr-2 truncate sm:whitespace-normal">Change your secret key regularly for security purposes.</p>
                    </div>
                    <i class='bx bx-chevron-right text-2xl text-black/20 dark:text-white/20 group-hover:text-blue-500 group-hover:translate-x-1 transition-all'></i>
                </button>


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

    <div id="overlay" onclick="closeAllModals()" class="fixed inset-0 bg-black/60 backdrop-blur-sm z-40 hidden transition-opacity duration-300"></div>

    <div id="passwordModal" class="fixed top-1/2 left-1/2 transform -translate-x-1/2 -translate-y-1/2 w-[90%] max-w-md bg-[#FFFCF5] dark:bg-[#121212] rounded-[2rem] border border-black/10 dark:border-white/10 shadow-2xl z-50 hidden opacity-0 transition-all duration-300 scale-95 p-8">
        <div class="flex justify-between items-center mb-6 border-b border-black/5 dark:border-white/5 pb-4">
            <h3 class="font-display text-2xl uppercase tracking-wider text-black dark:text-white">Change <span class="text-accent italic">Password</span></h3>
            <button onclick="toggleModal('passwordModal')" class="text-black/40 dark:text-white/40 hover:text-accent text-2xl transition-colors"><i class='bx bx-x'></i></button>
        </div>
        <form method="POST">
            <div class="space-y-4 mb-8">
                <div>
                    <label class="text-[10px] font-bold uppercase tracking-widest text-black/50 dark:text-white/50 px-1">Current Password</label>
                    <input type="password" name="current_password" required class="input-field mt-1">
                </div>
                <div>
                    <label class="text-[10px] font-bold uppercase tracking-widest text-black/50 dark:text-white/50 px-1">New Password</label>
                    <input type="password" name="new_password" required class="input-field mt-1">
                </div>
                <div>
                    <label class="text-[10px] font-bold uppercase tracking-widest text-black/50 dark:text-white/50 px-1">Confirm New Password</label>
                    <input type="password" name="confirm_password" required class="input-field mt-1">
                </div>
            </div>
            <button type="submit" name="change_password" class="w-full py-4 bg-accent text-darker font-bold uppercase tracking-widest rounded-xl hover:bg-accent/90 transition-all active:scale-95 text-[11px] flex justify-center items-center gap-2">
                <i class='bx bx-check-shield text-lg'></i> Authorize Change
            </button>
        </form>
    </div>

    <div id="deleteModal" class="fixed top-1/2 left-1/2 transform -translate-x-1/2 -translate-y-1/2 w-[90%] max-w-md bg-[#FFFCF5] dark:bg-[#121212] rounded-[2rem] border border-red-500/20 shadow-[0_20px_50px_-15px_rgba(239,68,68,0.3)] z-50 hidden opacity-0 transition-all duration-300 scale-95 p-8">
        <div class="flex justify-between items-center mb-4 border-b border-black/5 dark:border-white/5 pb-4">
            <h3 class="font-display text-2xl uppercase tracking-wider text-red-500">System <span class="italic">Termination</span></h3>
            <button onclick="toggleModal('deleteModal')" class="text-black/40 dark:text-white/40 hover:text-red-500 text-2xl transition-colors"><i class='bx bx-x'></i></button>
        </div>
        <p class="text-xs text-black/60 dark:text-white/60 mb-6 bg-red-500/10 p-4 rounded-xl border border-red-500/20 leading-relaxed">
            <strong class="text-red-500 block mb-1">CRITICAL WARNING!</strong> 
            This will permanently wipe your terminal access and operational footprint. Input your access key to confirm destruction.
        </p>
        <form method="POST">
            <div class="mb-8">
                <label class="text-[10px] font-bold uppercase tracking-widest text-black/50 dark:text-white/50 px-1">Access Key</label>
                <input type="password" name="delete_password" required placeholder="Verify identity..." class="w-full bg-black/[0.03] dark:bg-white/[0.02] border border-black/10 dark:border-white/10 rounded-xl px-4 py-3.5 text-sm text-black dark:text-white focus:outline-none focus:border-red-500 transition-all mt-1">
            </div>
            <button type="submit" name="delete_account" class="w-full py-4 bg-red-500 text-white font-bold uppercase tracking-widest rounded-xl hover:bg-red-600 transition-all active:scale-95 text-[11px] flex justify-center items-center gap-2">
                <i class='bx bx-trash text-lg'></i> Execute Wipe
            </button>
        </form>
    </div>

    <div id="toastNotification" class="fixed bottom-10 right-10 z-[200] transform translate-y-20 opacity-0 transition-all duration-500 bg-[#FFFCF5] dark:bg-[#1A1A1A] border border-black/10 dark:border-white/10 shadow-2xl rounded-2xl p-4 flex items-center gap-3">
        <div id="toastIconBox" class="w-10 h-10 rounded-full flex items-center justify-center shrink-0">
            <i id="toastIcon" class='bx text-2xl'></i>
        </div>
        <div>
            <h4 class="text-xs font-bold text-black dark:text-white uppercase tracking-wider" id="toastTitle">Notification</h4>
            <p class="text-[10px] text-black/50 dark:text-white/40 font-medium mt-0.5" id="toastMessage"></p>
        </div>
    </div>

    <script>
        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            const overlay = document.getElementById('overlay');
            sidebar.classList.toggle('-translate-x-full');
            
            if(!sidebar.classList.contains('-translate-x-full')) {
                overlay.classList.remove('hidden');
                setTimeout(() => overlay.classList.add('opacity-100'), 10);
            } else {
                overlay.classList.remove('opacity-100');
                setTimeout(() => overlay.classList.add('hidden'), 300);
            }
        }

        // ================= DARK MODE TOGGLE ================= //
        function toggleDarkMode() {
            if (document.documentElement.classList.contains('dark')) {
                document.documentElement.classList.remove('dark');
                localStorage.setItem('color-theme', 'light');
            } else {
                document.documentElement.classList.add('dark');
                localStorage.setItem('color-theme', 'dark');
            }
        }

        // ================= MODAL LOGIC ================= //
        function toggleModal(modalID) {
            const modal = document.getElementById(modalID);
            const overlay = document.getElementById('overlay');
            
            if (modal.classList.contains('hidden')) {
                overlay.classList.remove('hidden');
                modal.classList.remove('hidden');
                setTimeout(() => {
                    overlay.classList.add('opacity-100');
                    modal.classList.remove('opacity-0', 'scale-95');
                    modal.classList.add('opacity-100', 'scale-100');
                }, 10);
            } else {
                modal.classList.remove('opacity-100', 'scale-100');
                modal.classList.add('opacity-0', 'scale-95');
                overlay.classList.remove('opacity-100');
                setTimeout(() => {
                    modal.classList.add('hidden');
                    overlay.classList.add('hidden');
                }, 300);
            }
        }

        function closeAllModals() {
            const passwordModal = document.getElementById('passwordModal');
            const deleteModal = document.getElementById('deleteModal');
            const sidebar = document.getElementById('sidebar');
            
            if (!passwordModal.classList.contains('hidden')) toggleModal('passwordModal');
            if (!deleteModal.classList.contains('hidden')) toggleModal('deleteModal');
            if (!sidebar.classList.contains('-translate-x-full') && window.innerWidth < 1024) toggleSidebar();
        }

        // ================= TOAST LOGIC ================= //
        function showToast(type, message) {
            const toast = document.getElementById('toastNotification');
            const iconBox = document.getElementById('toastIconBox');
            const icon = document.getElementById('toastIcon');
            const title = document.getElementById('toastTitle');
            const msgObj = document.getElementById('toastMessage');

            if (type === 'success') {
                iconBox.className = "w-10 h-10 rounded-full flex items-center justify-center shrink-0 bg-green-500/10 text-green-500";
                icon.className = "bx bx-check text-2xl";
                title.innerText = "Operation Success";
            } else {
                iconBox.className = "w-10 h-10 rounded-full flex items-center justify-center shrink-0 bg-red-500/10 text-red-500";
                icon.className = "bx bx-error text-2xl";
                title.innerText = "Operation Failed";
            }

            msgObj.innerText = message;

            toast.classList.remove('translate-y-20', 'opacity-0');
            toast.classList.add('translate-y-0', 'opacity-100');

            setTimeout(() => {
                toast.classList.remove('translate-y-0', 'opacity-100');
                toast.classList.add('translate-y-20', 'opacity-0');
            }, 5000);
        }

        <?php if (!empty($success_msg)): ?>
            window.onload = () => showToast('success', "<?php echo addslashes($success_msg); ?>");
        <?php elseif (!empty($error_msg)): ?>
            window.onload = () => showToast('error', "<?php echo addslashes($error_msg); ?>");
        <?php endif; ?>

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

            fetch('owner_notif.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'mark_read_id=' + id
            });
        }

        function checkNewNotificationsRealtime() {
            fetch('owner_notif.php?action=get_unread_count')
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
                notifDropdown.classList.remove('scale-100', 'opacity-100');
                notifDropdown.classList.add('scale-95', 'opacity-0');
                setTimeout(() => {
                    notifDropdown.classList.add('hidden');
                }, 200);
            }
        });
    </script>
    <?php include __DIR__ . '/partials/portal_scripts.php'; ?>
</body>
</html>
