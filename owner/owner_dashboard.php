<?php
session_start();
date_default_timezone_set('Asia/Manila');
require_once("../config/db.php");

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'owner') {
    header("Location: ../auth/login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$username = $_SESSION['username'];
$page_title = "COMMAND CENTER ® HUSTLE FRIENDS";

// === DYNAMIC KPI DATA ===
$today_revenue = 0;
$pending_bookings = 0;
$low_stock_count = 0;
$unread_messages = 3;

require_once("../config/payments.php");
ensure_payments_table($conn);
// Today's Revenue
$revenue_query = $conn->query("SELECT IFNULL(SUM(total_amount), 0) as revenue FROM sales WHERE DATE(created_at) = CURDATE()");
if ($revenue_query) $today_revenue = $revenue_query->fetch_assoc()['revenue'] + online_paid_total($conn, "DATE(paid_at) = CURDATE()");

// Pending Appointments
$booking_query = $conn->query("SELECT COUNT(id) as pending FROM appointments WHERE status = 'pending'");
if ($booking_query) $pending_bookings = $booking_query->fetch_assoc()['pending'];

// Low Stock
$lowstock_query = $conn->query("SELECT COUNT(id) as low FROM products WHERE stock <= 5");
if ($lowstock_query) $low_stock_count = $lowstock_query->fetch_assoc()['low'];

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
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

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

        /* ===== KPI CARD V2 (minimal + gradient wash) ===== */
        .kpi-card {
            @apply relative overflow-hidden bg-[#FFFCF5] dark:bg-[#151515] p-6 rounded-[1.5rem]
                   border border-black/[0.05] dark:border-white/5
                   shadow-[0_10px_30px_-8px_rgba(0,0,0,0.06)] dark:shadow-none
                   transition-all duration-500 hover:-translate-y-0.5
                   hover:border-black/10 dark:hover:border-white/10;
        }
        .kpi-card .kpi-glow {
            @apply absolute -top-10 -right-10 w-28 h-28 rounded-full blur-2xl opacity-60 dark:opacity-30 pointer-events-none transition-opacity duration-500;
        }
        .kpi-card:hover .kpi-glow { @apply opacity-90 dark:opacity-50; }
        .kpi-label {
            @apply text-[9px] uppercase tracking-[0.3em] font-black text-black/35 dark:text-white/25 mb-3;
        }
        .kpi-divider { @apply h-px w-full bg-black/[0.06] dark:bg-white/[0.06] my-3; }
        .kpi-foot { @apply text-[9px] uppercase tracking-[0.25em] font-bold; }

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
        <?php $topbar_title = 'Command'; $topbar_eyebrow = 'Owner portal'; include __DIR__ . '/partials/topbar.php'; ?>

        <div class="flex-1 overflow-y-auto p-8 md:p-10">
            <section class="mb-10 animate-fade-in-up">
                <p class="text-accent text-[10px] uppercase tracking-[0.4em] font-bold mb-2">Authenticated: Founder Access</p>
                <h2 class="text-5xl md:text-7xl font-display leading-[0.9] text-black dark:text-white uppercase italic">
                    Core <br><span class="text-stroke text-accent">Operations.</span>
                </h2>
            </section>

            <div class="grid grid-cols-1 md:grid-cols-4 lg:grid-cols-5 gap-6 mb-10 animate-fade-in-up anim-delay-100">
                <div class="kpi-card">
                    <div class="kpi-glow bg-accent/30 dark:bg-accent/20"></div>
                    <p class="kpi-label">Today's Sales</p>
                    <span class="text-4xl font-display text-accent tracking-tighter">₱ <?php echo number_format($today_revenue, 2); ?></span>
                    <div class="kpi-divider"></div>
                    <p class="kpi-foot text-black/30 dark:text-white/20">Revenue · Today</p>
                </div>
                <div class="kpi-card">
                    <div class="kpi-glow bg-blue-400/30 dark:bg-blue-400/15"></div>
                    <p class="kpi-label">Appointments</p>
                    <span class="text-4xl font-display tracking-tighter text-black dark:text-white"><?php echo $pending_bookings; ?></span>
                    <div class="kpi-divider"></div>
                    <p class="kpi-foot text-black/30 dark:text-white/20">Pending Bookings</p>
                </div>
                <div class="kpi-card border-red-500/10">
                    <div class="kpi-glow bg-red-500/25 dark:bg-red-500/15"></div>
                    <p class="kpi-label text-red-500/70 dark:text-red-400/60">Low Stock</p>
                    <span class="text-4xl font-display tracking-tighter text-red-500"><?php echo $low_stock_count; ?></span>
                    <div class="kpi-divider"></div>
                    <p class="kpi-foot text-red-500/50">Items Below Threshold</p>
                </div>
                <div class="kpi-card">
                    <div class="kpi-glow bg-purple-400/30 dark:bg-purple-400/15"></div>
                    <p class="kpi-label">Messages</p>
                    <span class="text-4xl font-display tracking-tighter text-black dark:text-white"><?php echo $unread_messages; ?></span>
                    <div class="kpi-divider"></div>
                    <p class="kpi-foot text-black/30 dark:text-white/20">Unread</p>
                </div>
                <div class="kpi-card">
                    <div class="kpi-glow bg-green-400/30 dark:bg-green-400/15"></div>
                    <p class="kpi-label">System</p>
                    <div class="flex items-center justify-between">
                        <span id="statusLabel" class="text-[10px] font-bold uppercase text-green-500">Online</span>
                        <label class="relative inline-flex items-center cursor-pointer">
                            <input type="checkbox" id="shopToggle" class="sr-only peer" checked onchange="toggleShopStatus()">
                            <div class="w-12 h-6 bg-black/20 peer-focus:outline-none rounded-full peer dark:bg-white/10 peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-[#FFFCF5] after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-green-600"></div>
                        </label>
                    </div>
                    <div class="kpi-divider"></div>
                    <p class="kpi-foot text-black/30 dark:text-white/20">Storefront Status</p>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-5 gap-6 animate-fade-in-up anim-delay-100">
                <div class="lg:col-span-3 saas-card">
                    <div class="mb-6 flex items-start justify-between">
                        <div>
                            <h5 class="font-display text-3xl uppercase italic">Monthly <span class="text-accent">Sales Trend</span></h5>
                            <p class="text-[10px] uppercase tracking-[0.2em] opacity-50">Last 6 Months Performance</p>
                        </div>
                        <span class="text-[9px] font-bold uppercase tracking-[0.25em] text-accent bg-accent/10 border border-accent/20 px-3 py-1.5 rounded-full whitespace-nowrap">Live Data</span>
                    </div>
                    <div class="h-80">
                        <canvas id="monthlySalesChart"></canvas>
                    </div>
                </div>

                <div class="lg:col-span-2 saas-card">
                    <div class="flex justify-between items-center mb-6">
                        <div>
                            <h5 class="font-display text-3xl uppercase italic leading-none">Staff <span class="text-accent">Activity</span></h5>
                            <p class="text-[10px] uppercase tracking-[0.2em] opacity-40">Real-time monitoring</p>
                        </div>
                        <a href="activity_log.php" class="text-[10px] font-bold uppercase tracking-widest opacity-40 hover:opacity-100 hover:text-accent transition-all underline decoration-accent underline-offset-4">Full Audit Trail →</a>
                    </div>
                    
                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-separate border-spacing-0">
                            <thead>
                                <tr class="text-[10px] uppercase tracking-[0.2em] text-black/30 dark:text-white/20 border-b border-black/5 dark:border-white/5">
                                    <th class="pb-4 px-2">Time</th>
                                    <th class="pb-4 px-2">Staff</th>
                                    <th class="pb-4 px-2">Event</th>
                                    <th class="pb-4 px-2 text-right">Status</th>
                                </tr>
                            </thead>
                            <tbody class="text-[11px]">
                                <tr class="group border-b border-black/5 dark:border-white/5 hover:bg-accent/[0.04] transition-colors">
                                    <td class="py-4 px-2 opacity-50 font-mono relative">
                                        <span class="absolute left-0 top-0 bottom-0 w-0.5 bg-accent scale-y-0 group-hover:scale-y-100 transition-transform origin-center"></span>
                                        16:20
                                    </td>
                                    <td class="py-4 px-2 font-bold">Staff_Juan</td>
                                    <td class="py-4 px-2 opacity-80">Accepted Booking: Marco Santos</td>
                                    <td class="py-4 px-2 text-right"><span class="px-3 py-1 bg-green-500/10 text-green-500 rounded-full text-[9px] font-black uppercase tracking-wider">Approved</span></td>
                                </tr>
                                <tr class="group border-b border-black/5 dark:border-white/5 hover:bg-accent/[0.04] transition-colors">
                                    <td class="py-4 px-2 opacity-50 font-mono relative">
                                        <span class="absolute left-0 top-0 bottom-0 w-0.5 bg-accent scale-y-0 group-hover:scale-y-100 transition-transform origin-center"></span>
                                        15:45
                                    </td>
                                    <td class="py-4 px-2 font-bold">Staff_Kiko</td>
                                    <td class="py-4 px-2 opacity-80">Walk-in Sale: 2x Classic Tee</td>
                                    <td class="py-4 px-2 text-right"><span class="px-3 py-1 bg-green-500/10 text-green-500 rounded-full text-[9px] font-black uppercase tracking-wider">Paid</span></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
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

            // Sinesend ang request sa owner_notif.php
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

        function toggleShopStatus() {
            const isChecked = document.getElementById('shopToggle').checked;
            const label = document.getElementById('statusLabel');
            if (isChecked) {
                label.innerText = "Online";
                label.classList.replace('text-red-500', 'text-green-500');
            } else {
                if (confirm("Deactivating the system will block all users. Continue?")) {
                    label.innerText = "Offline";
                    label.classList.replace('text-green-500', 'text-red-500');
                } else {
                    document.getElementById('shopToggle').checked = true;
                }
            }
        }

        // FULLY DYNAMIC MONTHLY SALES CHART
        const ctx = document.getElementById('monthlySalesChart').getContext('2d');
        new Chart(ctx, {
            type: 'line',
            data: {
                labels: <?php 
                    $months = [];
                    for($i = 5; $i >= 0; $i--) {
                        $months[] = date('M', strtotime("-$i months"));
                    }
                    echo json_encode($months); 
                ?>,
                datasets: [{
                    label: 'Sales (₱)',
                    data: <?php 
                        $sales_data = [];
                        for($i = 5; $i >= 0; $i--) {
                            $month = date('Y-m', strtotime("-$i months"));
                            $query = $conn->query("SELECT (IFNULL((SELECT SUM(total_amount) FROM sales WHERE DATE_FORMAT(created_at, '%Y-%m') = '$month'), 0) + IFNULL((SELECT SUM(amount) FROM payments WHERE status = 'paid' AND DATE_FORMAT(paid_at, '%Y-%m') = '$month'), 0)) as total");
                            $row = $query ? $query->fetch_assoc() : ['total' => 0];
                            $sales_data[] = (float)$row['total'];
                        }
                        echo json_encode($sales_data); 
                    ?>,
                    borderColor: '#C6A664',
                    backgroundColor: 'rgba(198, 166, 100, 0.08)',
                    borderWidth: 4,
                    tension: 0.4,
                    pointBackgroundColor: '#C6A664',
                    pointRadius: 5,
                    pointHoverRadius: 7
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    y: { grid: { color: 'rgba(0,0,0,0.05)' }, ticks: { color: '#666', font: { size: 11 } } },
                    x: { grid: { color: 'rgba(0,0,0,0.05)' }, ticks: { color: '#666', font: { size: 11 } } }
                }
            }
        });
    </script>
    <?php include __DIR__ . '/partials/portal_scripts.php'; ?>
</body>
</html>
