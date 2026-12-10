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
$page_title = "OWNER COMMAND ® HUSTLE FRIENDS";

// --- PHP DELETE LOGIC ---
if (isset($_GET['delete_id'])) {
    $id_to_delete = intval($_GET['delete_id']);
    
    // Kinuha natin pati yung 'name' para isave sa activity log bago burahin
    $stmt_img = $conn->prepare("SELECT name, image_path FROM products WHERE id = ?");
    $stmt_img->bind_param("i", $id_to_delete);
    $stmt_img->execute();
    $res_img = $stmt_img->get_result();
    $deleted_product_name = "Unknown Asset";
    if ($row_img = $res_img->fetch_assoc()) {
        $deleted_product_name = $row_img['name'];
        $full_path = "../" . $row_img['image_path'];
        if (file_exists($full_path)) { unlink($full_path); }
    }

    $stmt = $conn->prepare("DELETE FROM products WHERE id = ?");
    $stmt->bind_param("i", $id_to_delete);
    
    if ($stmt->execute()) {
        // --- INSERT LOG RECORD ---
        $log_action = "Remove Walk-In Product";
        $log_details = "Removed asset: " . $deleted_product_name;
        $log_stmt = $conn->prepare("INSERT INTO activity_logs (user_id, username, role, action_type, details) VALUES (?, ?, ?, ?, ?)");
        $log_stmt->bind_param("issss", $_SESSION['user_id'], $_SESSION['username'], $_SESSION['role'], $log_action, $log_details);
        $log_stmt->execute();
        // --------------------------

        header("Location: owner_viewstocks.php?status=deleted");
        exit;
    }
}

// --- PHP EDIT/UPDATE LOGIC ---
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_product'])) {
    $id = intval($_POST['product_id']);
    $name = $_POST['name'];
    $price = $_POST['price'];
    $section = $_POST['section'];
    
    $size_labels = $_POST['size_label'] ?? [];
    $size_qtys = $_POST['size_qty'] ?? [];
    $formatted_sizes = [];
    $total_stock = 0;

    foreach ($size_labels as $index => $label) {
        $label = trim(strtoupper($label));
        $qty = max(0, intval($size_qtys[$index])); 
        
        if ($label !== "") {
            $formatted_sizes[] = $label . ":" . $qty;
            $total_stock += $qty;
        }
    }
    $sizes_string = implode(", ", $formatted_sizes);

    $update_sql = "UPDATE products SET name=?, price=?, stock=?, section=?, sizes=? WHERE id=?";
    $stmt = $conn->prepare($update_sql);
    $stmt->bind_param("sdisss", $name, $price, $total_stock, $section, $sizes_string, $id);
    
    if ($stmt->execute()) {
        // --- INSERT LOG RECORD ---
        $log_action = "Update Walk-In Product";
        $log_details = "Updated asset: " . $name . " (New Price: ₱" . $price . ", Total Stock: " . $total_stock . ")";
        $log_stmt = $conn->prepare("INSERT INTO activity_logs (user_id, username, role, action_type, details) VALUES (?, ?, ?, ?, ?)");
        $log_stmt->bind_param("issss", $_SESSION['user_id'], $_SESSION['username'], $_SESSION['role'], $log_action, $log_details);
        $log_stmt->execute();
        // --------------------------

        header("Location: owner_viewstocks.php?status=updated");
        exit;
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
    $result_notif = $notif_query->get_result();

    while ($row = $result_notif->fetch_assoc()) {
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

$sql = "SELECT * FROM products ORDER BY created_at DESC";
$result = $conn->query($sql);
?>
<!DOCTYPE html>
<html lang="en" class="h-full">

<head>
    <link rel="icon" type="image/png" href="../public/assets/img/favicon.png" />
    <meta charset="utf-8" />
    <meta content="width=device-width, initial-scale=1.0" name="viewport" />
    <title><?php echo $page_title; ?></title>

    <script>
        // Keeps the theme logic based on profile settings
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

        ::-webkit-scrollbar { width: 4px; height: 4px; }
        ::-webkit-scrollbar-track { @apply bg-[#E5E7EB] dark:bg-[#1A1A1A] rounded-full; }
        ::-webkit-scrollbar-thumb { @apply bg-black/20 dark:bg-white/10 rounded-full transition-colors hover:bg-accent dark:hover:bg-accent; }
        * { scrollbar-width: thin; scrollbar-color: rgba(0,0,0,0.2) transparent; }
        .dark * { scrollbar-color: rgba(255,255,255,0.1) transparent; }




        
        /* Modal Animation */
        #imageModal.hidden { display: none; }
        #imageModal { display: flex; animation: modalFadeIn 0.3s ease-out; }
        @keyframes modalFadeIn { from { opacity: 0; } to { opacity: 1; } }
        
        .custom-scrollbar::-webkit-scrollbar { width: 4px; }
        .custom-scrollbar::-webkit-scrollbar-track { background: transparent; }
        .custom-scrollbar::-webkit-scrollbar-thumb { background: rgba(198, 166, 100, 0.2); border-radius: 10px; }
        .animate-fade-in { animation: modalFadeIn 0.3s ease-out; }
    </style>
</head>

<body class="flex flex-col lg:flex-row h-screen">

    <?php include __DIR__ . '/partials/sidebar.php'; ?>

    <main class="flex-1 flex flex-col min-w-0 h-full relative">
        <?php $topbar_title = 'Command'; $topbar_eyebrow = 'Owner portal'; include __DIR__ . '/partials/topbar.php'; ?>

        <div class="flex-1 overflow-y-auto p-8 md:p-10">
            <section class="mb-10 flex flex-col md:flex-row md:items-end justify-between gap-6 animate-fade-in-up">
                <div>
                    <p class="text-accent text-[10px] uppercase tracking-[0.4em] font-bold mb-2">Authenticated: Founder Access</p>
                    <h2 class="text-5xl md:text-7xl font-display leading-[0.9] text-black dark:text-white uppercase italic">
                        Inventory <br><span class="text-stroke text-accent">Control.</span>
                    </h2>
                </div>
                <div class="flex items-center gap-2 px-4 py-2 bg-accent/5 rounded-full border border-accent/10">
                    <span class="w-1.5 h-1.5 bg-accent rounded-full animate-pulse"></span>
                    <p class="text-[8px] uppercase tracking-[0.2em] font-black text-accent">Live Inventory Sync</p>
                </div>
            </section>

            <div class="saas-card overflow-hidden animate-fade-in-up anim-delay-100">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="border-b border-black/5 dark:border-white/5">
                                <th class="pb-6 text-[9px] uppercase tracking-widest font-black opacity-30">Asset</th>
                                <th class="pb-6 text-[9px] uppercase tracking-widest font-black opacity-30 text-center">Unit Price</th>
                                <th class="pb-6 text-[9px] uppercase tracking-widest font-black opacity-30 text-center">Breakdown</th>
                                <th class="pb-6 text-[9px] uppercase tracking-widest font-black opacity-30 text-center uppercase">In-Stock</th>
                                <th class="pb-6 text-[9px] uppercase tracking-widest font-black opacity-30 text-right">Edit</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-black/[0.03] dark:divide-white/[0.03]">
                            <?php if ($result->num_rows > 0): ?>
                                <?php while($row = $result->fetch_assoc()): ?>
                                <tr class="group hover:bg-black/[0.02] dark:hover:bg-white/[0.02] transition-colors">
                                    <td class="py-6">
                                        <div class="flex items-center gap-4">
                                            <div class="w-14 h-14 rounded-2xl bg-black/5 dark:bg-white/5 overflow-hidden border border-black/5 dark:border-white/5 group-hover:border-accent/40 transition-all cursor-pointer relative group" 
                                                 onclick="openModal('../<?php echo $row['image_path']; ?>', '<?php echo $row['name']; ?>')">
                                                <img src="../<?php echo $row['image_path']; ?>" class="w-full h-full object-cover" alt="product">
                                                <div class="absolute inset-0 bg-black/40 flex items-center justify-center opacity-0 group-hover:opacity-100 transition-opacity">
                                                    <i class='bx bx-zoom-in text-white text-lg'></i>
                                                </div>
                                            </div>
                                            <div>
                                                <p class="text-[11px] font-black uppercase tracking-wider"><?php echo $row['name']; ?></p>
                                                <p class="text-[8px] text-accent font-bold italic uppercase tracking-widest"><?php echo $row['section']; ?></p>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="py-6 text-center">
                                        <span class="text-sm font-display text-accent tracking-widest italic">₱<?php echo number_format($row['price'], 2); ?></span>
                                    </td>
                                    <td class="py-6 text-center">
                                        <div class="flex flex-wrap justify-center gap-2 max-w-[220px] mx-auto">
                                            <?php 
                                                $size_list = preg_split('/,\s*/', $row['sizes']);
                                                foreach($size_list as $s) {
                                                    $s = trim($s);
                                                    if(empty($s)) continue;

                                                    $parts = explode(':', $s);
                                                    $label = trim($parts[0]);
                                                    $qty = isset($parts[1]) ? (int)trim($parts[1]) : 0;
                                                    echo "<span class='bg-black/5 dark:bg-white/5 px-3 py-1.5 rounded-xl text-[10px] font-black border border-black/5 dark:border-white/5 uppercase tracking-wider'>$label:$qty</span>";
                                                }
                                            ?>
                                        </div>
                                    </td>
                                    <td class="py-6 text-center">
                                        <?php 
                                        $stock_val = $row['stock'];
                                        if($stock_val <= 0) {
                                            $stock_display = "SOLD OUT";
                                            $color_class = "text-red-600 animate-pulse text-2xl";
                                        } else {
                                            $stock_display = str_pad($stock_val, 2, "0", STR_PAD_LEFT);
                                            $color_class = ($stock_val <= 5) ? 'text-red-500 animate-pulse text-4xl' : 'text-black dark:text-white text-4xl';
                                        }
                                        ?>
                                        <span class="font-display <?php echo $color_class; ?>">
                                            <?php echo $stock_display; ?>
                                        </span>
                                        <p class="text-[7px] font-black uppercase tracking-[0.3em] opacity-40 mt-1">Available Units</p>
                                    </td>
                                    <td class="py-6 text-right">
                                        <div class="flex justify-end gap-2">
                                            <button onclick='openEditModal(<?php echo json_encode($row); ?>)' class="w-9 h-9 rounded-xl border border-black/10 dark:border-white/10 flex items-center justify-center hover:bg-accent hover:text-black transition-all">
                                                <i class='bx bx-edit-alt text-lg'></i>
                                            </button>
                                            <button onclick="confirmDelete(<?php echo $row['id']; ?>)" class="w-9 h-9 rounded-xl border border-black/10 dark:border-white/10 flex items-center justify-center hover:bg-red-500 hover:text-white transition-all text-red-500">
                                                <i class='bx bx-trash text-lg'></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" class="py-20 text-center opacity-30 uppercase text-[10px] font-black tracking-[0.5em]">No assets found in terminal.</td>
                                </tr>
                            <?php endif; ?>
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

    <div id="imageModal" class="fixed inset-0 z-[100] bg-black/90 backdrop-blur-xl hidden items-center justify-center p-6" onclick="closeModal()">
        <button class="absolute top-10 right-10 text-white text-5xl hover:text-accent transition-colors">
            <i class='bx bx-x'></i>
        </button>
        <div class="max-w-4xl w-full flex flex-col items-center gap-6" onclick="event.stopPropagation()">
            <img id="modalImage" src="" alt="Zoomed" class="max-h-[70vh] w-auto rounded-[2rem] shadow-2xl border-4 border-white/10">
            <h3 id="modalTitle" class="text-white font-display text-4xl uppercase tracking-widest italic text-accent"></h3>
            <p class="text-white/40 text-[10px] uppercase tracking-[0.5em]">Click anywhere outside to close</p>
        </div>
    </div>

    <div id="editModal" class="fixed inset-0 z-[100] hidden bg-black/90 backdrop-blur-md flex items-center justify-center p-4">
        <div class="bg-[#FFFCF5] dark:bg-[#111111] w-full max-w-md rounded-[2.5rem] border-2 border-accent/20 shadow-2xl overflow-hidden">
            <div class="p-8 border-b border-black/5 dark:border-white/5 flex justify-between items-center">
                <h3 class="font-display text-4xl uppercase italic leading-none">Edit <span class="text-accent">Asset</span></h3>
                <button onclick="closeEditModal()" class="w-10 h-10 rounded-full bg-red-500/10 text-red-500 flex items-center justify-center text-2xl hover:bg-red-500 hover:text-white transition-all"><i class='bx bx-x'></i></button>
            </div>
            
            <form method="POST" class="p-8 space-y-6">
                <input type="hidden" name="product_id" id="modal_id">
                <div class="space-y-4">
                    <div>
                        <label class="text-[9px] uppercase font-black opacity-40 ml-1 tracking-widest block mb-2">Name</label>
                        <input type="text" name="name" id="modal_name" required class="w-full bg-black/5 dark:bg-white/5 rounded-xl px-4 py-3 text-[10px] font-bold uppercase outline-none border border-black/5 dark:border-white/5 focus:ring-2 ring-accent/30 transition-all">
                    </div>
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="text-[9px] uppercase font-black opacity-40 ml-1 tracking-widest block mb-2">Price</label>
                            <input type="number" step="0.01" name="price" id="modal_price" required class="w-full bg-black/5 dark:bg-white/5 rounded-xl px-4 py-3 text-lg font-display italic text-accent outline-none border border-black/5 dark:border-white/5 focus:ring-2 ring-accent/30 transition-all">
                        </div>
                        <div>
                            <label class="text-[9px] uppercase font-black opacity-40 ml-1 tracking-widest block mb-2">Section</label>
                            <input type="text" name="section" id="modal_section" required class="w-full bg-black/5 dark:bg-white/5 rounded-xl px-4 py-3 text-[10px] font-bold uppercase outline-none border border-black/5 dark:border-white/5 focus:ring-2 ring-accent/30 transition-all">
                        </div>
                    </div>
                </div>

                <div class="bg-black/5 dark:bg-white/[0.02] p-6 rounded-2xl border border-black/5 dark:border-white/5">
                    <div class="flex justify-between items-center mb-4">
                        <p class="text-[8px] uppercase font-black opacity-30 tracking-[0.3em] italic">// Distribution & Restock</p>
                        <button type="button" onclick="addNewSizeInput()" class="bg-accent/10 text-accent text-[9px] px-3 py-1 rounded-lg border border-accent/20 font-black uppercase hover:bg-accent hover:text-black transition-all">+ Add New Size</button>
                    </div>
                    <div id="modal-size-container" class="grid grid-cols-1 gap-3 max-h-[200px] overflow-y-auto pr-2 custom-scrollbar"></div>
                </div>

                <button type="submit" name="update_product" class="w-full bg-accent text-black font-black text-[10px] uppercase tracking-[0.3em] py-5 rounded-2xl shadow-xl shadow-accent/20 hover:brightness-110 active:scale-95 transition-all">Overwrite Asset Data</button>
            </form>
        </div>
    </div>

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

        // Modal Logic
        function openModal(imgSrc, title) {
            const modal = document.getElementById('imageModal');
            document.getElementById('modalImage').src = imgSrc;
            document.getElementById('modalTitle').innerText = title;
            modal.classList.remove('hidden');
            document.body.style.overflow = 'hidden'; 
        }
        function closeModal() {
            const modal = document.getElementById('imageModal');
            modal.classList.add('hidden');
            document.body.style.overflow = 'auto'; 
        }

        function openEditModal(product) {
            document.getElementById('modal_id').value = product.id;
            document.getElementById('modal_name').value = product.name;
            document.getElementById('modal_price').value = product.price;
            document.getElementById('modal_section').value = product.section;
            
            const container = document.getElementById('modal-size-container');
            container.innerHTML = '';
            
            if (product.sizes) {
                const sizes = product.sizes.split(', ');
                sizes.forEach(s => {
                    const parts = s.split(':');
                    const label = parts[0];
                    const qty = parts[1] || 0;
                    createSizeRow(label, qty);
                });
            }
            document.getElementById('editModal').classList.remove('hidden');
        }

        function createSizeRow(label = "", qty = 0) {
            const container = document.getElementById('modal-size-container');
            const div = document.createElement('div');
            div.className = "flex items-center gap-2 bg-[#FFFCF5] dark:bg-black/40 p-2 rounded-xl border border-black/5 dark:border-white/5 animate-fade-in";
            div.innerHTML = `
                <div class="flex-1">
                    <input type="text" name="size_label[]" value="${label}" placeholder="Size (eg. XL)" class="w-full bg-transparent text-[10px] font-black uppercase outline-none text-black dark:text-white px-2">
                </div>
                <div class="w-24">
                    <input type="number" name="size_qty[]" value="${qty}" min="0" class="w-full bg-transparent text-center text-[11px] font-bold outline-none text-accent">
                </div>
                <button type="button" onclick="this.parentElement.remove()" class="text-red-500 px-2 hover:scale-110 transition-transform"><i class='bx bx-trash'></i></button>
            `;
            container.appendChild(div);
        }

        function addNewSizeInput() {
            createSizeRow("", 0);
            const container = document.getElementById('modal-size-container');
            container.scrollTop = container.scrollHeight;
        }

        function closeEditModal() { document.getElementById('editModal').classList.add('hidden'); }

        function confirmDelete(id) {
            if (confirm("CRITICAL: Permanently remove this asset?")) {
                window.location.href = "owner_viewstocks.php?delete_id=" + id;
            }
        }
    </script>
    <?php include __DIR__ . '/partials/portal_scripts.php'; ?>
</body>
</html>
