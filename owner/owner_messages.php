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
$page_title = "INQUIRIES & MESSAGES ® HUSTLE FRIENDS";
$current_page = basename($_SERVER['PHP_SELF']);

// ====================== CRUD OPERATIONS (MESSAGES) ======================

// Handle Update Status to Read
if (isset($_GET['mark_read'])) {
    $msg_id = (int)$_GET['mark_read'];
    $stmt = $conn->prepare("UPDATE contacts SET is_read = 1 WHERE id = ?");
    $stmt->bind_param("i", $msg_id);
    $stmt->execute();
    $_SESSION['success'] = "Message marked as read!";
    header("Location: owner_messages.php");
    exit;
}

// Handle Delete Message
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    
    // --- FETCH INFO FOR LOGGING BEFORE DELETION ---
    $fetch_stmt = $conn->prepare("SELECT name, email FROM contacts WHERE id = ?");
    $fetch_stmt->bind_param("i", $id);
    $fetch_stmt->execute();
    $msg_data = $fetch_stmt->get_result()->fetch_assoc();
    $sender_info = $msg_data ? ($msg_data['name'] . " - " . $msg_data['email']) : "Unknown Sender";
    // ----------------------------------------------
    
    $stmt = $conn->prepare("DELETE FROM contacts WHERE id = ?");
    $stmt->bind_param("i", $id);
    if ($stmt->execute()) {
        // --- INSERT LOG RECORD ---
        $log_action = "Delete Customer Message";
        $log_details = "Deleted an inquiry message from: " . $sender_info;
        $log_stmt = $conn->prepare("INSERT INTO activity_logs (user_id, username, role, action_type, details) VALUES (?, ?, ?, ?, ?)");
        $log_stmt->bind_param("issss", $_SESSION['user_id'], $_SESSION['username'], $_SESSION['role'], $log_action, $log_details);
        $log_stmt->execute();
        // --------------------------
        
        $_SESSION['success'] = "Message deleted successfully!";
    } else {
        $_SESSION['error'] = "Failed to delete message.";
    }
    header("Location: owner_messages.php");
    exit;
}

// Fetch All Inquiries
$messages = [];
$result = $conn->query("SELECT id, name, phone, email, subject, message, is_read, created_at FROM contacts ORDER BY is_read ASC, created_at DESC");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $messages[] = $row;
    }
}

// ================= FETCH NOTIFICATIONS FOR BELL =================
$notif_bell = [];
$unread_count = 0;

// Get absolute unread count
$cnt_query = $conn->prepare("SELECT COUNT(*) as unread FROM notifications WHERE user_id = ? AND is_read = 0 AND is_hidden = 0");
if ($cnt_query) {
    $cnt_query->bind_param("i", $user_id);
    $cnt_query->execute();
    $res = $cnt_query->get_result();
    if ($row = $res->fetch_assoc()) {
        $unread_count = $row['unread'];
    }
    $cnt_query->close();
}

// Get top 5 notifications for dropdown
$notif_query = $conn->prepare("SELECT id, type, title, message, is_read, DATE_FORMAT(created_at, '%b %d, %Y • %h:%i %p') as time_ago FROM notifications WHERE user_id = ? AND is_hidden = 0 ORDER BY created_at DESC LIMIT 5");
if ($notif_query) {
    $notif_query->bind_param("i", $user_id);
    $notif_query->execute();
    $result = $notif_query->get_result();

    while ($row = $result->fetch_assoc()) {
        $icon = "bx-bell";
        $icon_bg = "bg-black/10 text-black dark:bg-white/10 dark:text-white";
        $icon_color = "text-black/60 dark:text-white/60";

        $type = strtolower($row['type']);
        if (strpos($type, 'sales') !== false || strpos($type, 'booking') !== false) {
            $icon = "bx-shopping-bag";
            $icon_bg = "bg-green-500/10";
            $icon_color = "text-green-500";
        } elseif (strpos($type, 'membership') !== false || strpos($type, 'vip') !== false) {
            $icon = "bx-crown";
            $icon_bg = "bg-accent/10";
            $icon_color = "text-accent";
        }

        $notif_bell[] = [
            "id" => $row['id'],
            "icon" => $icon,
            "icon_bg" => $icon_bg,
            "icon_color" => $icon_color,
            "title" => $row['title'],
            "message" => $row['message'],
            "time_ago" => $row['time_ago'],
            "is_unread" => ($row['is_read'] == 0)
        ];
    }
    $notif_query->close();
}
// ==============================================================
?>

<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <link rel="icon" type="image/png" href="../public/assets/img/favicon.png" />
    <meta charset="utf-8" />
    <meta content="width=device-width, initial-scale=1.0" name="viewport" />
    <title><?php echo $page_title; ?></title>

    <script>
        // DARK MODE LOGIC RETAINED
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
    <link href="../public/assets/css/app.css" rel="stylesheet" />
    <script src="https://cdn.tailwindcss.com"></script>

    <script>
        tailwind.config = {
            darkMode: "class",
            theme: {
                extend: {
                    colors: { accent: "#C6A664", darker: "#0A0A0A" },
                    fontFamily: { display: ["Bebas Neue", "cursive"], body: ["Poppins", "sans-serif"] },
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
            body { @apply font-body bg-[#F6F3EC] dark:bg-darker text-black dark:text-white antialiased min-h-screen transition-colors duration-500 overflow-x-hidden; }
        }
        
        .text-stroke { -webkit-text-stroke: 1px rgba(0,0,0,0.5); color: transparent; }
        .dark .text-stroke { -webkit-text-stroke: 1px rgba(255,255,255,0.5); color: transparent; }
        

        .saas-card {
            @apply bg-[#FFFCF5] dark:bg-[#151515] p-8 rounded-[2rem] 
                   border-2 border-black/[0.05] dark:border-white/5 
                   shadow-[0_15px_35px_-5px_rgba(0,0,0,0.05)] dark:shadow-none 
                   hover:border-accent/40 transition-all duration-500;
        }

        /* CONSISTENT SCROLLBARS */
        ::-webkit-scrollbar { width: 4px; height: 4px; }
        ::-webkit-scrollbar-track { @apply bg-[#E5E7EB] dark:bg-[#1A1A1A] rounded-full; }
        ::-webkit-scrollbar-thumb { @apply bg-black/20 dark:bg-white/10 rounded-full transition-colors hover:bg-accent dark:hover:bg-accent; }
        * { scrollbar-width: thin; scrollbar-color: rgba(0,0,0,0.2) transparent; }
        .dark * { scrollbar-color: rgba(255,255,255,0.1) transparent; }




    </style>
</head>

<body class="flex flex-col lg:flex-row h-screen">

    <?php include __DIR__ . '/partials/sidebar.php'; ?>

    <main class="flex-1 flex flex-col min-w-0 h-full relative">
        <?php $topbar_title = 'Terminal'; $topbar_eyebrow = 'Owner portal'; include __DIR__ . '/partials/topbar.php'; ?>

        <div class="flex-1 overflow-y-auto p-8 md:p-10">
            <section class="mb-10 animate-fade-in-up">
                <p class="text-accent text-[10px] uppercase tracking-[0.4em] font-bold mb-2">Customer Relations</p>
                <h2 class="text-5xl md:text-7xl font-display leading-[0.9] text-black dark:text-white uppercase tracking-tight">
                    Inbox <span class="italic text-stroke text-accent">Feed</span>
                </h2>
            </section>

            <?php if (isset($_SESSION['success'])): ?>
                <div class="mb-6 animate-fade-in-up anim-delay-100 bg-green-100 dark:bg-green-900/30 border border-green-500 text-green-700 dark:text-green-300 px-6 py-4 rounded-2xl text-sm font-semibold shadow-sm">
                    <?= $_SESSION['success']; unset($_SESSION['success']); ?>
                </div>
            <?php endif; ?>
            <?php if (isset($_SESSION['error'])): ?>
                <div class="mb-6 animate-fade-in-up anim-delay-100 bg-red-100 dark:bg-red-900/30 border border-red-500 text-red-700 dark:text-red-300 px-6 py-4 rounded-2xl text-sm font-semibold shadow-sm">
                    <?= $_SESSION['error']; unset($_SESSION['error']); ?>
                </div>
            <?php endif; ?>

            <div class="saas-card overflow-hidden flex flex-col p-0 bg-[#FFFCF5] dark:bg-[#111111] border border-black/5 dark:border-white/5 animate-fade-in-up anim-delay-100">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="text-[10px] font-bold uppercase tracking-[0.2em] text-black/40 dark:text-white/30 border-b border-black/5 dark:border-white/5">
                                <th class="py-5 px-8 w-24">Status</th>
                                <th class="py-5 px-8">Sender Info</th>
                                <th class="py-5 px-8">Inquiry Topic</th>
                                <th class="py-5 px-8">Received At</th>
                                <th class="py-5 px-8 text-center w-36">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="text-[13px] divide-y divide-black/[0.05] dark:divide-white/[0.05]">
                            <?php if (empty($messages)): ?>
                            <tr>
                                <td colspan="5" class="py-20 text-center opacity-30 uppercase text-[10px] font-bold tracking-[0.5em]">No inquiries found in terminal.</td>
                            </tr>
                            <?php endif; ?>
                            <?php foreach ($messages as $msg): ?>
                            <tr class="hover:bg-black/[0.01] dark:hover:bg-white/[0.01] transition-colors group text-black dark:text-white <?= $msg['is_read'] == 0 ? 'bg-accent/[0.02] font-semibold' : '' ?>">
                                <td class="py-6 px-8">
                                    <?php if ($msg['is_read'] == 0): ?>
                                        <span class="inline-block px-3 py-1 rounded-full text-[9px] font-black bg-accent text-darker animate-pulse shadow-sm">NEW</span>
                                    <?php else: ?>
                                        <span class="inline-block px-3 py-1 rounded-full text-[9px] font-bold bg-black/10 text-black/40 dark:bg-white/10 dark:text-white/40">READ</span>
                                    <?php endif; ?>
                                </td>
                                <td class="py-6 px-8">
                                    <div class="text-sm font-black uppercase tracking-wider text-black dark:text-white"><?= htmlspecialchars($msg['name']) ?></div>
                                    <div class="text-[11px] opacity-40 font-normal mt-0.5"><?= htmlspecialchars($msg['email']) ?></div>
                                </td>
                                <td class="py-6 px-8">
                                    <?php 
                                        $display_subject = "Other Matters";
                                        switch($msg['subject']) {
                                            case 'barber': $display_subject = "Barber Booking / Inquiry (Cut)"; break;
                                            case 'shop':   $display_subject = "Apparel & Merch Inquiry (Wear)"; break;
                                            case 'cafe':   $display_subject = "Cafe & Coffee Orders (Brew)"; break;
                                            case 'collab': $display_subject = "Business Collaboration"; break;
                                            case 'others': $display_subject = "Other Matters"; break;
                                            default:       $display_subject = $msg['subject']; break;
                                        }
                                    ?>
                                    <span class="inline-block px-3 py-0.5 rounded-lg text-[9px] font-black tracking-wider uppercase border border-black/10 dark:border-white/10 mb-1.5 text-accent bg-accent/5">
                                        <?= strtoupper($display_subject) ?>
                                    </span>
                                    <div class="text-[13px] opacity-70 font-normal truncate max-w-xs"><?= htmlspecialchars($msg['message']) ?></div>
                                </td>
                                <td class="py-6 px-8 text-black dark:text-white">
                                    <p class="font-bold text-xs opacity-80"><?= date('M j, Y', strtotime($msg['created_at'])) ?></p>
                                    <p class="opacity-40 text-[10px] mt-0.5 font-mono italic"><?= date('h:i A', strtotime($msg['created_at'])) ?></p>
                                </td>
                                <td class="py-6 px-8 text-center whitespace-nowrap">
                                    <div class="flex justify-center items-center gap-3">
                                        <a href="owner_reply.php?id=<?= $msg['id']; ?>" 
                                           class="w-10 h-10 rounded-xl border border-black/10 dark:border-white/10 flex items-center justify-center text-emerald-500 hover:bg-emerald-500/10 transition-all duration-300 shadow-sm" 
                                           title="Reply via Terminal">
                                            <i class='bx bx-send text-xl'></i>
                                        </a>

                                        <button onclick="confirmDelete(<?= $msg['id'] ?>)" 
                                                class="w-10 h-10 rounded-xl border border-black/10 dark:border-white/10 flex items-center justify-center text-red-500 hover:bg-red-500/10 transition-all duration-300 shadow-sm"
                                                title="Delete Message">
                                            <i class='bx bx-trash text-xl'></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <footer class="mt-20 py-10 border-t border-black/5 dark:border-white/5 flex flex-col md:flex-row justify-between items-center opacity-30 gap-6">
                <p class="text-[9px] uppercase tracking-[0.8em] font-black">Hustle Friends Co. ® 2026</p>
                <div class="flex gap-8">
                    <p class="text-[9px] uppercase tracking-[0.2em] font-bold italic text-accent">Work Hard</p>
                    <p class="text-[9px] uppercase tracking-[0.2em] font-bold italic text-accent">Stay Sharp</p>
                </div>
            </footer>
        </div>
    </main>

    <script>
        function toggleSidebar() { document.getElementById('sidebar').classList.toggle('-translate-x-full'); }
        
        // RETAINED IN JS SO THEME TOGGLING CAN BE TRIGGERED IF CALLED GLOBALLY
        function toggleDarkMode() {
            document.documentElement.classList.toggle('dark');
            localStorage.setItem('color-theme', document.documentElement.classList.contains('dark') ? 'dark' : 'light');
        }

        function confirmDelete(id) {
            if (confirm("CRITICAL AUDIT: Permanently delete this customer inquiry?")) {
                window.location.href = `owner_messages.php?delete=${id}`;
            }
        }

        // ================= NOTIFICATION BELL DROPDOWN LOGIC ================= //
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
                if (globalBadge) globalBadge.classList.remove('hidden');
                if (textBadge) {
                    textBadge.textContent = `${newCount} New`;
                    textBadge.className = "text-[9px] font-bold uppercase tracking-widest text-accent bg-accent/10 px-2.5 py-1 rounded-full border border-accent/20";
                }
                if (bellIcon) bellIcon.classList.add('animate-bell');
            } else {
                if (globalBadge) globalBadge.classList.add('hidden');
                if (textBadge) {
                    textBadge.textContent = "0 New";
                    textBadge.className = "text-[9px] font-bold uppercase tracking-widest text-black/30 dark:text-white/30 bg-black/5 dark:bg-white/5 px-2.5 py-1 rounded-full";
                }
                if (bellIcon) bellIcon.classList.remove('animate-bell');
            }
        }

        function decreaseUnreadCount() {
            const textBadge = document.getElementById('dropdownCountBadge');
            if(textBadge) {
                let currentCount = parseInt(textBadge.textContent) || 0;
                if (currentCount > 0) {
                    currentCount--;
                    updateBadges(currentCount);
                }
            }
        }

        function checkDropdownEmptyState() {
            const dropItems = document.querySelectorAll('#notifContainer .group\\/item');
            if(dropItems.length === 0) {
                const container = document.getElementById('notifContainer');
                container.innerHTML = `
                <div class="p-8 text-center text-black/40 dark:text-white/40">
                    <i class='bx bx-bell-off text-4xl mb-3 text-black/20 dark:text-white/20 animate-pulse'></i>
                    <p class="text-xs uppercase tracking-wider font-medium">No alerts yet</p>
                </div>`;
            }
        }

        function markItemAsRead(event, buttonElement, id) {
            event.stopPropagation();
            const item = buttonElement.closest('.group\\/item');
            const unreadDot = item.querySelector('.unread-dot');
            
            if (unreadDot) {
                unreadDot.style.transition = 'all 0.3s';
                unreadDot.style.opacity = '0';
                unreadDot.style.transform = 'scale(0)';
                setTimeout(() => unreadDot.remove(), 300);
            }
            
            buttonElement.remove();
            item.classList.add('opacity-60');

            decreaseUnreadCount();

            // Sinesend ang request sa owner_notif.php (or your notification endpoint)
            fetch('owner_notif.php', { method: 'POST', headers: { 'Content-Type': 'application/x-www-form-urlencoded' }, body: 'mark_read_id=' + id });
        }

        function clearDropdownItem(event, buttonElement, id) {
            event.stopPropagation();
            const item = buttonElement.closest('.group\\/item');
            
            if (item.querySelector('.unread-dot')) {
                decreaseUnreadCount();
            }

            item.style.transition = 'all 0.3s';
            item.style.opacity = '0';
            item.style.transform = 'translateX(20px)';
            
            setTimeout(() => {
                item.remove();
                checkDropdownEmptyState();
            }, 300);

            // Sinesend ang request sa owner_notif.php
            fetch('owner_notif.php', { method: 'POST', headers: { 'Content-Type': 'application/x-www-form-urlencoded' }, body: 'clear_id=' + id });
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
        });
        // ==================================================================== //
    </script>
    <?php include __DIR__ . '/partials/portal_scripts.php'; ?>
</body>
</html>
