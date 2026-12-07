<?php
session_start();
require_once("../config/db.php");

// Security Check - Owner Only (Viewer Mode)
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'owner') {
    header("Location: ../auth/login.php");
    exit;
}

$username = $_SESSION['username'];
$page_title = "APPOINTMENT HISTORY ® HUSTLE FRIENDS";
$current_page = basename($_SERVER['PHP_SELF']);

// --- DATABASE LOGIC (FETCH HISTORY) ---
// Sinama natin ang 'phone' sa query (siguraduhin na may 'phone' column sa users table)
$appointments_sql = "SELECT a.*, u.name as client_name, u.phone as client_phone, s.name as staff_name 
                    FROM appointments a 
                    LEFT JOIN users u ON a.user_id = u.id 
                    LEFT JOIN staff s ON a.staff_id = s.id 
                    ORDER BY a.appointment_date DESC, a.appointment_time DESC";
$appointments_res = $conn->query($appointments_sql);

$appointment_list = [];
if ($appointments_res && $appointments_res->num_rows > 0) {
    while($row = $appointments_res->fetch_assoc()) {
        $appointment_list[] = $row;
    }
}

// --- DUMMY DATA FOR PREVIEW ---
$dummy_data = [
    ['client_name' => 'John Wick', 'client_phone' => '0912-345-6789', 'service_type' => 'Executive Cut', 'payment_method' => 'reservation', 'total_cost' => 500, 'staff_name' => 'Barber Macky', 'appointment_date' => '2026-04-26', 'appointment_time' => '10:00:00', 'status' => 'approved'],
    ['client_name' => 'Arthur Morgan', 'client_phone' => '0999-888-7766', 'service_type' => 'Classic Shave', 'payment_method' => 'walk-in', 'total_cost' => 300, 'staff_name' => 'Barber Ryan', 'appointment_date' => '2026-04-26', 'appointment_time' => '11:30:00', 'status' => 'pending'],
    ['client_name' => 'Tony Stark', 'client_phone' => '0917-000-1122', 'service_type' => 'Full Grooming', 'payment_method' => 'reservation', 'total_cost' => 1200, 'staff_name' => 'Barber Macky', 'appointment_date' => '2026-04-25', 'appointment_time' => '14:00:00', 'status' => 'cancelled']
];

$display_list = array_merge($dummy_data, $appointment_list);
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

        .filter-btn { @apply px-6 py-2 rounded-xl text-[10px] font-black uppercase tracking-widest border border-black/10 dark:border-white/10 transition-all duration-300 hover:bg-accent hover:text-black; }
        .filter-btn.active { @apply bg-accent text-black border-accent shadow-lg shadow-accent/20; }

        ::-webkit-scrollbar { width: 4px; height: 4px; }
        ::-webkit-scrollbar-track { @apply bg-[#E5E7EB] dark:bg-[#1A1A1A] rounded-full; }
        ::-webkit-scrollbar-thumb { @apply bg-black/20 dark:bg-white/10 rounded-full transition-colors hover:bg-accent dark:hover:bg-accent; }
        * { scrollbar-width: thin; scrollbar-color: rgba(0,0,0,0.2) transparent; }
        .dark * { scrollbar-color: rgba(255,255,255,0.1) transparent; }
    </style>
</head>

<body class="flex flex-col lg:flex-row h-screen overflow-hidden">

    <aside id="sidebar" class="fixed inset-y-0 left-0 z-50 w-72 lg:relative lg:translate-x-0 transform -translate-x-full transition-transform duration-300 flex flex-col border-r border-black/10 dark:border-white/5 bg-white dark:bg-[#0F0F0F]">
        <div class="p-8 flex justify-between items-center">
            <img src="../public/assets/img/HustleLogoBlack.png" alt="Logo" class="h-8 w-auto dark:invert opacity-90">
            <button onclick="toggleSidebar()" class="lg:hidden text-2xl text-accent"><i class='bx bx-x'></i></button>
        </div>

        <nav class="flex-1 overflow-y-auto pb-10">
            <p class="px-8 text-[9px] uppercase tracking-[0.4em] font-bold text-black/20 dark:text-white/10 mb-2">Main</p>
            <a href="owner_dashboard.php" class="nav-link">
                <i class='bx bxs-home-circle text-xl'></i>
                <span class="text-[11px] uppercase tracking-[0.2em]">Home</span>
            </a>
            <a href="owner_stats.php" class="nav-link">
                <i class='bx bx-line-chart text-xl'></i>
                <span class="text-[11px] uppercase tracking-[0.2em]">Overall Sales</span>
            </a>

            <a href="owner_notif.php" class="nav-link">
                <i class='bx bx-bell text-xl'></i>
                <span class="text-[11px] uppercase tracking-[0.2em]">Notifications</span>
            </a>

            <p class="px-8 text-[9px] uppercase tracking-[0.4em] font-bold text-black/20 dark:text-white/10 mb-2 mt-6">Store Inventory</p>
            <a href="owner_additems.php" class="nav-link">
                <i class='bx bx-plus-circle text-xl'></i>
                <span class="text-[11px] uppercase tracking-[0.2em]">Add Items</span>
            </a>
            <a href="owner_viewstocks.php" class="nav-link">
                <i class='bx bx-package text-xl'></i>
                <span class="text-[11px] uppercase tracking-[0.2em]">Inventory / Stock</span>
            </a>

            <p class="px-8 text-[9px] uppercase tracking-[0.4em] font-bold text-black/20 dark:text-white/10 mb-2 mt-6">Histories</p>
            <a href="owner_paymenthistory.php" class="nav-link">
                <i class='bx bx-receipt text-xl'></i>
                <span class="text-[11px] uppercase tracking-[0.2em]">Payment History</span>
            </a>
            <a href="owner_schedules.php" class="nav-link active">
                <i class='bx bx-history text-xl'></i>
                <span class="text-[11px] uppercase tracking-[0.2em]">Booking History</span>
            </a>

            <p class="px-8 text-[9px] uppercase tracking-[0.4em] font-bold text-black/20 dark:text-white/10 mb-2 mt-6">Management</p>
            <a href="owner_editmembership.php" class="nav-link">
                <i class='bx bx-id-card text-xl'></i>
                <span class="text-[11px] uppercase tracking-[0.2em]">Edit Membership Plan</span>
            </a>
            <a href="owner_management.php" class="nav-link">
                <i class='bx bx-group text-xl'></i>
                <span class="text-[11px] uppercase tracking-[0.2em]">Staff Management</span>
            </a>
            <a href="owner_messages.php" class="nav-link">
                <i class='bx bx-message-square-dots text-xl'></i>
                <span class="text-[11px] uppercase tracking-[0.2em]">Messages</span>
            </a>

            <p class="px-8 text-[9px] uppercase tracking-[0.4em] font-bold text-black/20 dark:text-white/10 mb-3 mt-8">Profile Settings</p>
            <a href="owner_setting.php" class="nav-link">
                <i class='bx bx-cog text-xl'></i>
                <span class="text-[11px] uppercase tracking-[0.2em]">Settings</span>
            </a>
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
                <h1 class="text-xl font-display text-black dark:text-white uppercase">History <span class="italic text-stroke">Archive</span></h1>
            </div>
            <div class="flex items-center gap-4">
                <button onclick="toggleDarkMode()" class="w-9 h-9 rounded-full border border-black/10 dark:border-white/10 flex items-center justify-center hover:text-accent transition-all bg-white dark:bg-transparent">
                    <i class='bx bx-moon dark:hidden'></i><i class='bx bx-sun hidden dark:block'></i>
                </button>
                <div class="h-9 px-4 rounded-lg bg-black dark:bg-accent flex items-center justify-center text-white dark:text-black font-bold text-[10px] uppercase tracking-widest">
                    <?php echo $username; ?>
                </div>
            </div>
        </header>

        <div class="flex-1 overflow-y-auto p-6 md:p-10 lg:p-12">
            <section class="mb-10 flex flex-col md:flex-row md:items-end justify-between gap-6">
                <div>
                    <p class="text-accent text-[10px] uppercase tracking-[0.4em] font-bold mb-2">Operational Intelligence</p>
                    <h2 class="text-5xl md:text-6xl font-display leading-[0.9] text-black dark:text-white uppercase">
                        Master <br><span class="text-stroke italic text-accent">Audit Logs.</span>
                    </h2>
                </div>
            </section>

            <div class="saas-card overflow-hidden">
                <div class="flex flex-col md:flex-row md:items-center justify-between mb-10 gap-6">
                    <div>
                        <h5 class="font-display text-3xl uppercase italic tracking-tight">Audit <span class="text-accent">Trail</span></h5>
                        <p class="text-[9px] uppercase tracking-[0.3em] opacity-30">Manage client information and booking status</p>
                    </div>

                    <div class="flex flex-wrap gap-2">
                        <button onclick="filterTable('all')" id="btn-all" class="filter-btn active">All Logs</button>
                        <button onclick="filterTable('approved')" id="btn-approved" class="filter-btn">Approved</button>
                        <button onclick="filterTable('pending')" id="btn-pending" class="filter-btn">Pending</button>
                        <button onclick="filterTable('cancelled')" id="btn-cancelled" class="filter-btn">Cancelled</button>
                    </div>
                </div>

                <div class="overflow-x-auto px-1">
                    <table class="w-full text-left border-separate border-spacing-y-4" id="auditTable">
                        <thead>
                            <tr class="text-[10px] uppercase tracking-[0.2em] text-black/40 dark:text-white/30 font-black">
                                <th class="px-6 py-2">Client Informations</th>
                                <th class="px-6 py-2">Payment Intel</th>
                                <th class="px-6 py-2">Performance</th>
                                <th class="px-6 py-2 text-right">Activity Status</th>
                            </tr>
                        </thead>
                        <tbody class="text-[11px] font-bold uppercase tracking-wider">
                            <?php if (empty($display_list)): ?>
                                <tr>
                                    <td colspan="4" class="text-center py-24 opacity-20 italic italic tracking-[0.4em]">No logs available.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach($display_list as $app): 
                                    $status = strtolower($app['status']);
                                    $p_method = strtolower($app['payment_method'] ?? 'walk-in');
                                    $cost = number_format($app['total_cost'] ?? 0, 2);
                                    
                                    $status_class = "border-black/10 dark:border-white/10 text-black/40";
                                    if($status == 'completed' || $status == 'approved') $status_class = "border-green-500/20 bg-green-500/5 text-green-500";
                                    if($status == 'cancelled') $status_class = "border-red-500/20 bg-red-500/5 text-red-500";
                                    if($status == 'pending') $status_class = "border-accent/20 bg-accent/5 text-accent";
                                    
                                    $p_bg = ($p_method == 'reservation') ? 'bg-blue-500/10 text-blue-500' : 'bg-orange-500/10 text-orange-500';
                                    $p_icon = ($p_method == 'reservation') ? 'bx-shield-quarter' : 'bx-walk';
                                ?>
                                <tr class="appointment-row bg-black/[0.02] dark:bg-white/[0.02] hover:bg-black/[0.04] dark:hover:bg-white/[0.04] transition-all duration-300" data-status="<?php echo $status; ?>">
                                    <td class="px-6 py-6 rounded-l-[2rem] border-y border-l border-black/5 dark:border-white/5">
                                        <div class="flex items-center gap-4">
                                            <div class="w-10 h-10 rounded-full bg-accent/10 flex items-center justify-center text-accent">
                                                <i class='bx bxs-user-detail text-xl'></i>
                                            </div>
                                            <div class="flex flex-col gap-0.5">
                                                <p class="text-[13px] font-display text-black dark:text-white tracking-wide"><?php echo $app['client_name']; ?></p>
                                                <p class="text-[9px] text-accent font-black opacity-90"><i class='bx bx-phone text-[8px]'></i> <?php echo $app['client_phone'] ?? 'N/A'; ?></p>
                                                <p class="text-[8px] opacity-40 uppercase tracking-tighter italic"><?php echo $app['service_type'] ?? 'Premium Grooming'; ?></p>
                                            </div>
                                        </div>
                                    </td>

                                    <td class="px-6 py-6 border-y border-black/5 dark:border-white/5">
                                        <div class="flex items-center gap-3">
                                            <div class="px-3 py-1.5 rounded-lg <?php echo $p_bg; ?> flex items-center gap-2 border border-current/10">
                                                <i class='bx <?php echo $p_icon; ?> text-xs'></i>
                                                <span class="text-[8px] font-black tracking-widest uppercase"><?php echo $p_method; ?></span>
                                            </div>
                                            <div>
                                                <p class="text-[12px] font-display text-black dark:text-white">₱<?php echo $cost; ?></p>
                                            </div>
                                        </div>
                                    </td>

                                    <td class="px-6 py-6 border-y border-black/5 dark:border-white/5">
                                        <p class="text-[9px] opacity-60 italic">Handle: <?php echo $app['staff_name'] ?? 'System'; ?></p>
                                        <p class="text-[8px] mt-0.5 opacity-30 tracking-widest"><?php echo date('M d, Y | h:i A', strtotime($app['appointment_date'] . ' ' . $app['appointment_time'])); ?></p>
                                    </td>

                                    <td class="px-6 py-6 rounded-r-[2rem] border-y border-r border-black/5 dark:border-white/5">
                                        <div class="flex justify-end">
                                            <span class="px-4 py-1.5 border rounded-full text-[8px] font-black tracking-widest <?php echo $status_class; ?>">
                                                <?php echo strtoupper($status); ?>
                                            </span>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <footer class="mt-20 py-10 border-t border-black/5 dark:border-white/5 flex flex-col md:flex-row justify-between items-center opacity-30 gap-6 text-[9px] font-bold uppercase tracking-widest">
                <p>Hustle Friends Co. ® 2026</p>
                <p class="italic text-accent">Finance Audit: Secured</p>
            </footer>
        </div>
    </main>

    <script>
        function toggleSidebar() { document.getElementById('sidebar').classList.toggle('-translate-x-full'); }
        
        function toggleDarkMode() {
            if (document.documentElement.classList.contains('dark')) {
                document.documentElement.classList.remove('dark');
                localStorage.setItem('color-theme', 'light');
            } else {
                document.documentElement.classList.add('dark');
                localStorage.setItem('color-theme', 'dark');
            }
        }

        function filterTable(status) {
            const rows = document.querySelectorAll('.appointment-row');
            const buttons = document.querySelectorAll('.filter-btn');

            buttons.forEach(btn => btn.classList.remove('active'));
            document.getElementById('btn-' + status).classList.add('active');

            rows.forEach(row => {
                const rowStatus = row.getAttribute('data-status');
                if (status === 'all') {
                    row.style.display = 'table-row';
                } else if (status === 'approved' && (rowStatus === 'approved' || rowStatus === 'completed')) {
                    row.style.display = 'table-row';
                } else if (rowStatus === status) {
                    row.style.display = 'table-row';
                } else {
                    row.style.display = 'none';
                }
            });
        }
    </script>
</body>
</html>