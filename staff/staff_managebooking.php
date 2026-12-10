<?php
session_start();
date_default_timezone_set('Asia/Manila');
require_once("../config/db.php");

// Security Check - Staff Only
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'staff') {
    header("Location: ../auth/login.php");
    exit;
}

$user_id = $_SESSION['user_id']; 
$username = $_SESSION['username'];
$email = $_SESSION['email']; 
$page_title = "MANAGE BOOKINGS ® HUSTLE FRIENDS"; 

// ================= FETCH ALL NOTIFICATIONS FOR BELL =================
$all_notifications = [];
$total_unread = 0;

$notif_query = $conn->prepare("SELECT id, type, title, message, is_read, DATE_FORMAT(created_at, '%b %d, %Y') as notif_date, DATE_FORMAT(created_at, '%h:%i %p') as notif_time, DATE_FORMAT(created_at, '%b %d, %Y • %h:%i %p') as time_ago FROM notifications WHERE user_id = ? AND is_hidden = 0 ORDER BY created_at DESC LIMIT 50");

if ($notif_query) {
    $notif_query->bind_param("i", $user_id);
    $notif_query->execute();
    $result = $notif_query->get_result();

    while ($row = $result->fetch_assoc()) {
        $icon = "bx-bell";
        $icon_bg = "bg-black/10 text-black dark:bg-white/10 dark:text-white";
        $icon_color = "text-black/60 dark:text-white/60";

        $type = strtolower($row['type']);
        if (strpos($type, 'sales') !== false || strpos($type, 'booking') !== false || strpos($type, 'order') !== false) {
            $icon = "bx-shopping-bag";
            $icon_bg = "bg-green-500/10";
            $icon_color = "text-green-500";
        } elseif (strpos($type, 'membership') !== false || strpos($type, 'vip') !== false) {
            $icon = "bx-crown";
            $icon_bg = "bg-accent/10";
            $icon_color = "text-accent";
        }

        $is_unread = ($row['is_read'] == 0);
        if ($is_unread) $total_unread++;

        $all_notifications[] = [
            "id" => $row['id'],
            "icon" => $icon,
            "icon_bg" => $icon_bg,
            "icon_color" => $icon_color,
            "title" => $row['title'],
            "message" => $row['message'],
            "time_ago" => $row['time_ago'],
            "is_unread" => $is_unread
        ];
    }
    $notif_query->close();
}

$notif_bell = array_slice($all_notifications, 0, 5);
$unread_count = $total_unread;
// ==============================================================================================

// ==========================================
// ACTION LOGIC: APPROVE, COMPLETE, CANCEL
// ==========================================
if (isset($_GET['action']) && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $action = $_GET['action'];
    $new_status = '';

    if ($action === 'approve') {
        $new_status = 'Approved';
        $alert_msg = 'Booking successfully approved!';
    } elseif ($action === 'complete') {
        $new_status = 'Completed';
        $alert_msg = 'Booking marked as completed!';
    } elseif ($action === 'cancel') {
        $new_status = 'Cancelled';
        $alert_msg = 'Booking has been cancelled.';
    }

    if ($new_status !== '') {
        $stmt = $conn->prepare("UPDATE appointments SET status = ? WHERE id = ?");
        $stmt->bind_param("si", $new_status, $id);
        
        if ($stmt->execute()) {
            // Activity Log Record
            $log_action = "Appointment " . $new_status;
            $log_details = "Updated appointment status to $new_status for booking internal ID: $id";
            $log_stmt = $conn->prepare("INSERT INTO activity_logs (user_id, username, role, action_type, details) VALUES (?, ?, ?, ?, ?)");
            $log_stmt->bind_param("issss", $_SESSION['user_id'], $_SESSION['username'], $_SESSION['role'], $log_action, $log_details);
            $log_stmt->execute();

            $_SESSION['swal_success'] = $alert_msg;
        } else {
            $_SESSION['swal_error'] = "Failed to update booking status.";
        }
        header("Location: staff_managebooking.php" . (isset($_GET['filter']) ? '?filter='.$_GET['filter'] : ''));
        exit;
    }
}

// --- FILTER LOGIC ---
$status_filter = isset($_GET['filter']) ? $_GET['filter'] : 'Pending';

// 1. KPI Counts
$pending_count = $conn->query("SELECT COUNT(*) as cnt FROM appointments WHERE status = 'Pending'")->fetch_assoc()['cnt'];
$approved_count = $conn->query("SELECT COUNT(*) as cnt FROM appointments WHERE status = 'Approved'")->fetch_assoc()['cnt'];
$completed_count = $conn->query("SELECT COUNT(*) as cnt FROM appointments WHERE status = 'Completed' AND DATE(date) = CURDATE()")->fetch_assoc()['cnt'];

// 2. Fetch Appointments Data based on filter
$stmt = $conn->prepare("
    SELECT a.*, u.username as client_name, u.email as client_email 
    FROM appointments a 
    JOIN users u ON a.user_id = u.id 
    WHERE a.status = ? 
    ORDER BY a.date ASC, a.time ASC
");
$stmt->bind_param("s", $status_filter);
$stmt->execute();
$bookings_list = $stmt->get_result();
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
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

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

        .icon-box {
            @apply p-3 rounded-2xl bg-black/5 dark:bg-accent/5 text-black dark:text-accent border border-black/5 dark:border-accent/10;
        }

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
        <?php include __DIR__ . '/partials/topbar.php'; ?>

        <div class="flex-1 overflow-y-auto p-8 md:p-10">
            
            <div class="grid grid-cols-1 md:grid-cols-3 gap-8 mb-10 animate-fade-in-up">
                <div class="saas-card group">
                    <p class="text-[10px] uppercase tracking-[0.2em] text-black/50 dark:text-white/30 font-black mb-4">Pending Approval</p>
                    <div class="flex items-end justify-between">
                        <span class="text-7xl font-display text-orange-500 leading-none"><?php echo str_pad($pending_count, 2, '0', STR_PAD_LEFT); ?></span>
                        <div class="icon-box"><i class='bx bx-time-five text-2xl text-orange-500'></i></div>
                    </div>
                </div>
                
                <div class="saas-card group">
                    <p class="text-[10px] uppercase tracking-[0.2em] text-black/50 dark:text-white/30 font-black mb-4">Approved Upcoming</p>
                    <div class="flex items-end justify-between">
                        <span class="text-7xl font-display text-blue-500 leading-none"><?php echo str_pad($approved_count, 2, '0', STR_PAD_LEFT); ?></span>
                        <div class="icon-box"><i class='bx bx-calendar-check text-2xl text-blue-500'></i></div>
                    </div>
                </div>

                <div class="saas-card group">
                    <p class="text-[10px] uppercase tracking-[0.2em] text-black/50 dark:text-white/30 font-black mb-4">Completed Today</p>
                    <div class="flex items-end justify-between">
                        <span class="text-7xl font-display text-green-500 leading-none"><?php echo str_pad($completed_count, 2, '0', STR_PAD_LEFT); ?></span>
                        <div class="icon-box"><i class='bx bx-check-double text-2xl text-green-500'></i></div>
                    </div>
                </div>
            </div>

            <div class="flex gap-2 mb-6 overflow-x-auto hide-scroll-mobile pb-2 animate-fade-in-up anim-delay-100">
                <a href="?filter=Pending" class="px-5 py-2.5 text-[10px] uppercase font-bold rounded-xl whitespace-nowrap transition-all <?php echo $status_filter == 'Pending' ? 'bg-accent text-black shadow-lg shadow-accent/20' : 'bg-[#FFFCF5] dark:bg-[#151515] border border-black/10 dark:border-white/10 hover:border-accent'; ?>">Awaiting Approval</a>
                <a href="?filter=Approved" class="px-5 py-2.5 text-[10px] uppercase font-bold rounded-xl whitespace-nowrap transition-all <?php echo $status_filter == 'Approved' ? 'bg-accent text-black shadow-lg shadow-accent/20' : 'bg-[#FFFCF5] dark:bg-[#151515] border border-black/10 dark:border-white/10 hover:border-accent'; ?>">Approved Slots</a>
                <a href="?filter=Completed" class="px-5 py-2.5 text-[10px] uppercase font-bold rounded-xl whitespace-nowrap transition-all <?php echo $status_filter == 'Completed' ? 'bg-accent text-black shadow-lg shadow-accent/20' : 'bg-[#FFFCF5] dark:bg-[#151515] border border-black/10 dark:border-white/10 hover:border-accent'; ?>">Completed</a>
                <a href="?filter=Cancelled" class="px-5 py-2.5 text-[10px] uppercase font-bold rounded-xl whitespace-nowrap transition-all <?php echo $status_filter == 'Cancelled' ? 'bg-accent text-black shadow-lg shadow-accent/20' : 'bg-[#FFFCF5] dark:bg-[#151515] border border-black/10 dark:border-white/10 hover:border-accent'; ?>">Cancelled</a>
            </div>

            <div class="saas-card !p-0 overflow-hidden animate-fade-in-up anim-delay-100">
                <div class="p-8 border-b border-black/[0.08] dark:border-white/5 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
                    <h3 class="font-display text-3xl uppercase tracking-tight">Active <span class="text-accent italic">Reservations</span></h3>
                    <span class="text-[10px] uppercase tracking-widest font-black opacity-40">Filter: <?php echo $status_filter; ?></span>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead class="bg-[#F9FAFB] dark:bg-[#1A1A1A]">
                            <tr class="text-[10px] uppercase tracking-widest text-black/40 dark:text-white/20 border-b border-black/10 dark:border-white/5">
                                <th class="px-8 py-5 font-bold">Slot Schedule</th>
                                <th class="px-8 py-5 font-bold">Client / Booking ID</th>
                                <th class="px-8 py-5 font-bold">Service Details</th>
                                <th class="px-8 py-5 font-bold text-center">Assigned Barber</th>
                                <th class="px-8 py-5 font-bold text-center">Action Manager</th>
                            </tr>
                        </thead>
                        <tbody class="text-sm divide-y divide-black/5 dark:divide-white/5">
                            <?php if($bookings_list && $bookings_list->num_rows > 0): ?>
                                <?php while($row = $bookings_list->fetch_assoc()): ?>
                                <tr class="hover:bg-black/[0.02] dark:hover:bg-white/[0.02] transition-colors">
                                    
                                    <td class="px-8 py-6">
                                        <div class="flex items-center gap-3">
                                            <div class="w-10 h-10 rounded-xl bg-accent/10 text-accent flex items-center justify-center font-black text-xs shrink-0">
                                                <?php echo date('d', strtotime($row['date'])); ?>
                                            </div>
                                            <div>
                                                <p class="font-bold uppercase tracking-wide text-xs text-black dark:text-white"><?php echo date('F d, Y', strtotime($row['date'])); ?></p>
                                                <p class="text-[11px] font-mono opacity-60 mt-0.5 text-accent italic">@ <?php echo date('h:i A', strtotime($row['time'])); ?></p>
                                            </div>
                                        </div>
                                    </td>
                                    
                                    <td class="px-8 py-6">
                                        <p class="font-bold uppercase tracking-wide text-xs text-black dark:text-white"><?php echo htmlspecialchars($row['client_name']); ?></p>
                                        <p class="text-[9px] font-mono opacity-40 uppercase tracking-widest mt-1">ID: <?php echo $row['booking_id']; ?></p>
                                    </td>

                                    <td class="px-8 py-6">
                                        <p class="font-bold text-xs uppercase text-black dark:text-white"><?php echo htmlspecialchars($row['service']); ?></p>
                                        <?php if (!empty($row['notes'])): ?>
                                            <p class="text-[9px] mt-2 opacity-40 max-w-[200px] truncate italic">"<?php echo htmlspecialchars($row['notes']); ?>"</p>
                                        <?php endif; ?>
                                    </td>

                                    <td class="px-8 py-6 text-center">
                                        <span class="px-3 py-1.5 bg-black/5 dark:bg-white/5 border border-black/10 dark:border-white/10 rounded-lg text-[10px] font-bold uppercase tracking-widest text-black dark:text-white inline-flex items-center gap-2">
                                            <i class='bx bx-user-circle text-accent text-sm'></i> <?php echo htmlspecialchars($row['barber']); ?>
                                        </span>
                                    </td>

                                    <td class="px-8 py-6">
                                        <div class="flex justify-center items-center gap-2">
                                            <?php if ($status_filter === 'Pending'): ?>
                                                <button onclick="confirmAction('approve', <?php echo $row['id']; ?>)" class="px-4 py-2 rounded-xl bg-blue-500 hover:bg-blue-600 text-white font-bold text-[9px] uppercase tracking-widest transition-colors shadow-lg shadow-blue-500/20 flex items-center gap-1">
                                                    <i class='bx bx-check-shield text-sm'></i> Approve
                                                </button>
                                                <button onclick="confirmAction('cancel', <?php echo $row['id']; ?>)" class="px-3 py-2 rounded-xl bg-red-500/10 hover:bg-red-500 text-red-500 hover:text-white font-bold text-[9px] uppercase tracking-widest transition-colors flex items-center gap-1">
                                                    <i class='bx bx-x text-sm'></i> Cancel
                                                </button>

                                            <?php elseif ($status_filter === 'Approved'): ?>
                                                <button onclick="confirmAction('complete', <?php echo $row['id']; ?>)" class="px-4 py-2 rounded-xl bg-green-500 hover:bg-green-600 text-white font-bold text-[9px] uppercase tracking-widest transition-colors shadow-lg shadow-green-500/20 flex items-center gap-1">
                                                    <i class='bx bx-check-double text-sm'></i> Complete
                                                </button>
                                                <button onclick="confirmAction('cancel', <?php echo $row['id']; ?>)" class="px-3 py-2 rounded-xl bg-red-500/10 hover:bg-red-500 text-red-500 hover:text-white font-bold text-[9px] uppercase tracking-widest transition-colors flex items-center gap-1">
                                                    <i class='bx bx-x text-sm'></i> Cancel
                                                </button>

                                            <?php else: ?>
                                                <span class="text-[9px] uppercase tracking-widest font-bold opacity-30 italic">No further actions</span>
                                            <?php endif; ?>
                                        </div>
                                    </td>

                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" class="p-24 text-center">
                                        <p class="font-display text-2xl opacity-10 uppercase tracking-[0.4em]">No <?php echo $status_filter; ?> Bookings Found</p>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <footer class="mt-20 py-10 border-t border-black/5 dark:border-white/5 flex flex-col md:flex-row justify-between items-center opacity-30 gap-6">
                <p class="text-[9px] uppercase tracking-[0.8em] font-black">Hustle Friends Co. ® 2026</p>
                <div class="flex gap-8">
                    <p class="text-[9px] uppercase tracking-[0.2em] font-bold italic text-accent">Staff Portal</p>
                    <p class="text-[9px] uppercase tracking-[0.2em] font-bold italic text-accent">Security Architecture Terminal</p>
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

        // SWAL THEME GENERATOR
        function getSwalTheme() {
            const isDark = document.documentElement.classList.contains('dark');
            return {
                background: isDark ? '#151515' : '#F9F8F6',
                color: isDark ? '#FFFFFF' : '#000000',
                customClass: {
                    popup: 'rounded-[2.5rem] border border-black/5 dark:border-white/10 p-8 shadow-2xl',
                    confirmButton: 'px-8 py-4 bg-accent text-black font-bold uppercase text-[10px] tracking-widest rounded-xl transition-transform active:scale-95 outline-none',
                    cancelButton: 'px-8 py-4 bg-transparent border border-black/10 dark:border-white/10 text-black dark:text-white font-bold uppercase text-[10px] tracking-widest rounded-xl ml-2'
                }
            };
        }

        // NOTIFICATION CATCHER FROM PHP (SWEETALERT2)
        window.addEventListener('DOMContentLoaded', () => {
            const theme = getSwalTheme();
            
            <?php if(isset($_SESSION['swal_success'])): ?>
                Swal.fire({
                    title: '<span class="font-display text-2xl tracking-wider text-accent">SUCCESS</span>',
                    html: '<p class="text-xs font-semibold opacity-70 leading-relaxed mt-2"><?php echo $_SESSION['swal_success']; ?></p>',
                    icon: 'success',
                    confirmButtonText: 'AWESOME',
                    confirmButtonColor: '#C6A664',
                    ...theme
                });
                <?php unset($_SESSION['swal_success']); ?>
            <?php endif; ?>

            <?php if(isset($_SESSION['swal_error'])): ?>
                Swal.fire({
                    title: '<span class="font-display text-2xl tracking-wider text-red-500">ERROR</span>',
                    html: '<p class="text-xs font-semibold opacity-70 leading-relaxed mt-2"><?php echo $_SESSION['swal_error']; ?></p>',
                    icon: 'error',
                    confirmButtonText: 'DISMISS',
                    confirmButtonColor: '#C6A664',
                    ...theme
                });
                <?php unset($_SESSION['swal_error']); ?>
            <?php endif; ?>
        });

        // CONFIRMATION POPUP BEFORE ACTION
        function confirmAction(action, id) {
            const theme = getSwalTheme();
            let titleText = "";
            let confirmText = "";
            let actionColor = "#C6A664";

            if (action === 'approve') {
                titleText = "APPROVE BOOKING?";
                confirmText = "Yes, Approve it";
                actionColor = "#3B82F6"; // blue
            } else if (action === 'complete') {
                titleText = "MARK AS COMPLETED?";
                confirmText = "Yes, Complete it";
                actionColor = "#10B981"; // green
            } else if (action === 'cancel') {
                titleText = "CANCEL BOOKING?";
                confirmText = "Yes, Cancel it";
                actionColor = "#EF4444"; // red
            }

            Swal.fire({
                title: `<span class="font-display text-2xl tracking-wider">${titleText}</span>`,
                html: '<p class="text-xs font-semibold opacity-70 mt-2">This will update the appointment status in the system.</p>',
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: actionColor,
                confirmButtonText: confirmText,
                cancelButtonText: 'No, Keep it',
                ...theme
            }).then((result) => {
                if (result.isConfirmed) {
                    const currentFilter = "<?php echo $status_filter; ?>";
                    window.location.href = `staff_managebooking.php?action=${action}&id=${id}&filter=${currentFilter}`;
                }
            });
        }

        // ================= NOTIFICATION BELL LOGIC ================= //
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
                    textBadge.className = "text-[9px] font-bold uppercase tracking-widest text-accent bg-accent/10 px-2.5 py-1 rounded-full border border-accent/20 transition-all duration-300";
                }
                if (bellIcon) bellIcon.classList.add('animate-bell');
            } else {
                if (globalBadge) globalBadge.classList.add('hidden');
                if (textBadge) {
                    textBadge.textContent = "0 New";
                    textBadge.className = "text-[9px] font-bold uppercase tracking-widest text-black/30 dark:text-white/30 bg-black/5 dark:bg-white/5 px-2.5 py-1 rounded-full border border-transparent transition-all duration-300";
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

        function checkEmptyState() {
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

            fetch('staff_notif.php', { 
                method: 'POST', 
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' }, 
                body: 'mark_read_id=' + id 
            });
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
                checkEmptyState();
            }, 300);

            fetch('staff_notif.php', { 
                method: 'POST', 
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' }, 
                body: 'clear_id=' + id 
            });
        }

        document.addEventListener('click', function(event) {
            const notifBtn = document.getElementById('notifBtnContainer');
            const notifDropdown = document.getElementById('notifDropdown');
            if (notifBtn && notifDropdown && !notifBtn.contains(event.target)) {
                notifDropdown.classList.remove('scale-100', 'opacity-100');
                notifDropdown.classList.add('scale-95', 'opacity-0');
                setTimeout(() => notifDropdown.classList.add('hidden'), 200);
            }
        });
    </script>
</body>
</html>
