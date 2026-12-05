<?php
session_start();
date_default_timezone_set('Asia/Manila');
require_once("../config/db.php");

// Security Check - Owner Only
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'owner') {
    header("Location: ../auth/login.php");
    exit;
}

// --- START OF ACTION LOGIC ---
$status_msg = "";
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['deploy_product'])) {
    $name = $_POST['prod_name'];
    $section = $_POST['prod_section'];
    $type = $_POST['prod_type'];
    $price = $_POST['prod_price'];
    $stock = $_POST['prod_stock'];
    $colors = $_POST['prod_colors'];
    
    $size_mode = $_POST['size_mode'];
    $formatted_sizes = [];

    if ($size_mode === 'freesize') {
        $formatted_sizes[] = "FREE SIZE:" . $_POST['prod_stock'];
    } else {
        $size_inputs = $_POST['size_qty'] ?? [];
        foreach ($size_inputs as $label => $qty) {
            if ($qty !== "" && $qty > 0) {
                $formatted_sizes[] = strtoupper($label) . ":" . $qty;
            }
        }
    }
    $sizes = implode(", ", $formatted_sizes);

    $target_dir = "../public/uploads/products/";
    if (!file_exists($target_dir)) {
        mkdir($target_dir, 0777, true);
    }

    $file_extension = pathinfo($_FILES["prod_image"]["name"], PATHINFO_EXTENSION);
    $new_filename = time() . '_' . uniqid() . '.' . $file_extension;
    $target_file = $target_dir . $new_filename;
    
    $db_image_path = "public/uploads/products/" . $new_filename;

    if (move_uploaded_file($_FILES["prod_image"]["tmp_name"], $target_file)) {
        $sql = "INSERT INTO products (name, section, type, price, stock, colors, sizes, image_path) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sssdisss", $name, $section, $type, $price, $stock, $colors, $sizes, $db_image_path);
        
        if ($stmt->execute()) {
            $status_msg = "Product Deployed Successfully!";
            
            // --- INSERT LOG RECORD ---
            $log_action = "Deploy E-Commerce Product";
            $log_details = "Added new item: " . $name . " (Price: ₱" . $price . ", Stock: " . $stock . ")";
            $log_stmt = $conn->prepare("INSERT INTO activity_logs (user_id, username, role, action_type, details) VALUES (?, ?, ?, ?, ?)");
            $log_stmt->bind_param("issss", $_SESSION['user_id'], $_SESSION['username'], $_SESSION['role'], $log_action, $log_details);
            $log_stmt->execute();
            // --------------------------
            
        } else {
            $status_msg = "Error: " . $conn->error;
        }
    } else {
        $status_msg = "Failed to upload image.";
    }
}
// --- END OF ACTION LOGIC ---

$user_id = $_SESSION['user_id'];
$username = $_SESSION['username'];
$page_title = "OWNER COMMAND ® HUSTLE FRIENDS";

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
            body { @apply font-body bg-[#F0F2F5] dark:bg-darker text-black dark:text-white antialiased min-h-screen transition-colors duration-500 overflow-x-hidden; }
        }
        
        .text-stroke { -webkit-text-stroke: 1px rgba(0,0,0,0.5); color: transparent; }
        .dark .text-stroke { -webkit-text-stroke: 1px rgba(255,255,255,0.5); color: transparent; }
        
        .nav-link { @apply flex items-center gap-4 px-8 py-3 text-black/50 dark:text-white/40 hover:text-accent dark:hover:text-accent transition-all duration-300 border-l-4 border-transparent hover:border-accent hover:bg-accent/5; }
        .nav-link.active { @apply text-accent border-accent bg-accent/5 font-bold; }

        .saas-card {
            @apply bg-white dark:bg-[#151515] p-8 rounded-[2rem] 
                   border-2 border-black/[0.05] dark:border-white/5 
                   shadow-[0_15px_35px_-5px_rgba(0,0,0,0.05)] dark:shadow-none 
                   hover:border-accent/40 transition-all duration-500;
        }

        .input-field { @apply w-full bg-black/5 dark:bg-white/5 p-4 rounded-xl text-[10px] font-bold uppercase tracking-widest outline-none border border-black/5 dark:border-white/5 focus:ring-2 ring-accent/30 transition-all; }
        .mode-btn { @apply px-5 py-2.5 rounded-lg text-[9px] font-black uppercase tracking-[0.2em] border border-black/10 dark:border-white/10 transition-all; }
        .mode-btn.active { @apply bg-accent text-black border-accent shadow-lg shadow-accent/20; }

        ::-webkit-scrollbar { width: 4px; height: 4px; }
        ::-webkit-scrollbar-track { @apply bg-[#E5E7EB] dark:bg-[#1A1A1A] rounded-full; }
        ::-webkit-scrollbar-thumb { @apply bg-black/20 dark:bg-white/10 rounded-full transition-colors hover:bg-accent dark:hover:bg-accent; }
        * { scrollbar-width: thin; scrollbar-color: rgba(0,0,0,0.2) transparent; }
        .dark * { scrollbar-color: rgba(255,255,255,0.1) transparent; }

        @media (max-width: 1024px) {
            .hide-scroll-mobile::-webkit-scrollbar { display: none; }
            .hide-scroll-mobile { -ms-overflow-style: none; scrollbar-width: none; }
        }

        .anim-delay-100 { animation-delay: 100ms; opacity: 0; }

        @keyframes bellRing {
            0%, 100% { transform: rotate(0); }
            4%, 12%, 20% { transform: rotate(12deg); }
            8%, 16%, 24% { transform: rotate(-12deg); }
            28%, 36% { transform: rotate(4deg); }
            32%, 40% { transform: rotate(-4deg); }
            44% { transform: rotate(0); }
        }
        .animate-bell {
            animation: bellRing 3.5s ease-in-out infinite;
            transform-origin: top center;
        }
    </style>
</head>

<body class="flex flex-col lg:flex-row h-screen">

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

            <p class="px-8 text-[9px] uppercase tracking-[0.4em] font-bold text-black/20 dark:text-white/10 mb-2 mt-6">E-Commerce</p>
            <a href="owner_additems.php" class="nav-link active">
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
            <a href="owner_schedules.php" class="nav-link">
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

    <main class="flex-1 flex flex-col min-w-0 h-full relative">
        <header class="h-16 shrink-0 border-b border-black/10 dark:border-white/5 bg-white/90 dark:bg-[#0F0F0F]/80 backdrop-blur-md flex items-center justify-between px-6 md:px-10 z-40">
            <div class="flex items-center gap-4">
                <button onclick="toggleSidebar()" class="lg:hidden text-2xl text-accent"><i class='bx bx-menu-alt-left'></i></button>
                <h1 class="text-xl font-display text-black dark:text-white uppercase tracking-tight">Owner <span class="italic text-stroke">Command</span></h1>
            </div>
            
            <div class="flex items-center gap-4 md:gap-5">
                <div id="notifBtnContainer" class="relative">
                    <button onclick="toggleNotif()" class="w-9 h-9 md:w-10 md:h-10 rounded-full border border-black/10 dark:border-white/10 flex items-center justify-center text-black/60 hover:text-accent dark:text-white/60 dark:hover:text-accent transition-all bg-white dark:bg-[#121212] shadow-sm hover:shadow-md relative group">
                        <i id="bellIcon" class='bx bx-bell text-base md:text-lg <?php echo ($unread_count > 0) ? "animate-bell" : ""; ?>'></i>
                        <span id="globalNotifBadge" class="<?php echo ($unread_count > 0) ? '' : 'hidden'; ?> absolute top-0.5 right-0.5 w-2.5 h-2.5 bg-red-500 rounded-full border-[1.5px] border-white dark:border-[#121212]"></span>
                    </button>

                    <div id="notifDropdown" class="hidden absolute right-0 mt-3 w-84 sm:w-96 bg-white/95 dark:bg-[#141414]/95 backdrop-blur-xl border border-black/10 dark:border-white/10 rounded-3xl shadow-2xl overflow-hidden z-50 transition-all transform scale-95 opacity-0 duration-200">
                        <div class="p-5 border-b border-black/5 dark:border-white/5 flex justify-between items-center bg-black/[0.01] dark:bg-white/[0.01]">
                            <h4 class="font-display tracking-wide text-black dark:text-white uppercase text-base md:text-lg">Updates</h4>
                            <span id="dropdownCountBadge" class="text-[9px] font-bold uppercase tracking-widest text-accent bg-accent/10 px-2.5 py-1 rounded-full border border-accent/20 transition-all duration-300"><?php echo $unread_count; ?> New</span>
                        </div>
                        
                        <div id="notifContainer" class="max-h-[340px] overflow-y-auto custom-scrollbar divide-y divide-black/5 dark:divide-white/5 transition-all duration-300">
                            <?php if(empty($notif_bell)): ?>
                            <div id="emptyNotifState" class="p-8 text-center text-black/40 dark:text-white/40">
                                <i class='bx bx-bell-off text-4xl mb-3 text-black/20 dark:text-white/20 animate-pulse'></i>
                                <p class="text-xs uppercase tracking-wider font-medium">No alerts yet</p>
                            </div>
                            <?php else: ?>
                                <?php foreach($notif_bell as $notif): ?>
                                <div data-id="<?php echo $notif['id']; ?>" class="flex items-start justify-between gap-4 p-5 hover:bg-black/[0.02] dark:hover:bg-white/[0.02] transition-all relative group/item <?php echo !$notif['is_unread'] ? 'opacity-60' : ''; ?>">
                                    <div class="flex gap-4 min-w-0 flex-1">
                                        <div class="w-10 h-10 rounded-xl <?php echo $notif['icon_bg']; ?> flex items-center justify-center shrink-0 shadow-sm <?php echo $notif['icon_color']; ?>">
                                            <i class='bx <?php echo $notif['icon']; ?> text-xl'></i>
                                        </div>
                                        <div class="min-w-0 pt-0.5 flex-1">
                                            <div class="flex items-center gap-2 flex-wrap">
                                                <p class="text-sm font-semibold text-black dark:text-white leading-tight truncate max-w-[180px] sm:max-w-[220px]"><?php echo htmlspecialchars($notif['title']); ?></p>
                                                <?php if($notif['is_unread']): ?>
                                                <span class="w-1.5 h-1.5 rounded-full bg-accent shrink-0 unread-dot animate-pulse"></span>
                                                <?php endif; ?>
                                            </div>
                                            <p class="text-[11px] text-black/60 dark:text-white/50 line-clamp-2 leading-relaxed mt-1 break-words"><?php echo htmlspecialchars($notif['message']); ?></p>
                                            <p class="text-[9px] text-accent font-bold uppercase tracking-[0.1em] mt-2 flex items-center gap-1">
                                                <i class='bx bx-time-five text-[10px]'></i> <?php echo $notif['time_ago']; ?>
                                            </p>
                                        </div>
                                    </div>
                                    <div class="flex flex-col gap-1 items-center shrink-0">
                                        <?php if($notif['is_unread']): ?>
                                        <button onclick="markItemAsRead(event, this, <?php echo $notif['id']; ?>)" class="w-8 h-8 rounded-xl border border-black/5 dark:border-white/5 bg-black/[0.02] dark:bg-white/[0.02] hover:bg-green-500/10 hover:text-green-500 dark:hover:bg-green-500/20 dark:hover:text-green-400 flex items-center justify-center text-black/30 dark:text-white/30 transition-all shadow-sm group/btn tooltip" title="Mark Read">
                                            <i class='bx bx-check text-base group-hover/btn:scale-125 transition-transform'></i>
                                        </button>
                                        <?php endif; ?>
                                        <button onclick="clearDropdownItem(event, this, <?php echo $notif['id']; ?>)" class="w-8 h-8 rounded-xl border border-black/5 dark:border-white/5 bg-black/[0.02] dark:bg-white/[0.02] hover:bg-red-500/10 hover:text-red-500 dark:hover:bg-red-500/20 dark:hover:text-red-400 flex items-center justify-center text-black/30 dark:text-white/30 transition-all shadow-sm tooltip" title="Clear">
                                            <i class='bx bx-x text-base'></i>
                                        </button>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>

                        <div class="p-4 bg-black/[0.02] dark:bg-white/[0.02] text-center hover:bg-accent/5 border-t border-black/5 dark:border-white/5 transition-colors">
                            <a href="owner_notif.php" class="text-[10px] uppercase tracking-[0.2em] font-bold text-black/40 dark:text-white/40 hover:text-accent dark:hover:text-accent transition-colors block w-full">View All Notifications</a>
                        </div>
                    </div>
                </div>
            </div>
        </header>

        <div class="flex-1 overflow-y-auto p-8 md:p-10">
            <section class="mb-10 animate-fade-in-up">
                <p class="text-accent text-[10px] uppercase tracking-[0.4em] font-bold mb-2">Authenticated: Founder Access</p>
                <h2 class="text-5xl md:text-7xl font-display leading-[0.9] text-black dark:text-white uppercase italic">
                    Core <br><span class="text-stroke text-accent">Operations.</span>
                </h2>
                <?php if ($status_msg): ?>
                    <div class="mt-4 p-3 bg-green-500/10 border border-green-500/20 rounded-xl w-full max-w-lg">
                        <p class="text-[9px] text-green-500 font-bold uppercase tracking-widest flex items-center gap-2">
                            <i class='bx bxs-check-circle text-lg'></i> <?php echo $status_msg; ?>
                        </p>
                    </div>
                <?php endif; ?>
            </section>

            <form action="<?php echo $_SERVER['PHP_SELF']; ?>" method="POST" enctype="multipart/form-data" class="space-y-8 animate-fade-in-up anim-delay-100">
                <div class="saas-card">
                    <div class="flex flex-col md:flex-row md:items-center justify-between mb-8 gap-4">
                        <div>
                            <h5 class="font-display text-3xl uppercase italic tracking-tight">Product <span class="text-accent">Deployment</span></h5>
                            <p class="text-[9px] uppercase tracking-[0.3em] opacity-30">Configure new inventory assets</p>
                        </div>
                        <div class="flex items-center gap-2 px-4 py-2 bg-accent/5 rounded-full border border-accent/10">
                            <span class="w-1.5 h-1.5 bg-accent rounded-full animate-pulse"></span>
                            <p class="text-[8px] uppercase tracking-[0.2em] font-black text-accent">Live Inventory Sync Active</p>
                        </div>
                    </div>

                    <div class="space-y-6">
                        <div class="bg-black/[0.02] dark:bg-white/[0.02] p-6 rounded-[1.5rem] border border-black/5 dark:border-white/5">
                            <p class="text-[9px] uppercase tracking-[0.4em] font-black text-accent mb-6 italic">// Step 01: Identification</p>
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                                <div>
                                    <label class="text-[9px] uppercase font-bold opacity-40 mb-2 block tracking-widest">Product Name</label>
                                    <input type="text" name="prod_name" placeholder="E.G. HUSTLE SIGNATURE TEE" class="input-field" required>
                                </div>
                                <div>
                                    <label class="text-[9px] uppercase font-bold opacity-40 mb-2 block tracking-widest">Section</label>
                                    <input list="sections-list" id="sub-category" name="prod_section" class="input-field" placeholder="SELECT CATEGORY..." oninput="handleSubCategoryChange()" required>
                                    <datalist id="sections-list">
                                        <option value="Tops"><option value="Bottoms"><option value="Footwear"><option value="Accessories">
                                    </datalist>
                                </div>
                                <div>
                                    <label class="text-[9px] uppercase font-bold opacity-40 mb-2 block tracking-widest">Model Type</label>
                                    <input list="types-list" id="detailed-type" name="prod_type" class="input-field" placeholder="SELECT SPECIFIC TYPE..." required>
                                    <datalist id="types-list"></datalist>
                                </div>
                            </div>
                        </div>

                        <div class="bg-black/[0.02] dark:bg-white/[0.02] p-6 rounded-[1.5rem] border border-black/5 dark:border-white/5">
                            <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-6 gap-4">
                                <p class="text-[9px] uppercase tracking-[0.4em] font-black text-accent italic">// Step 02: Logistics & Pricing</p>
                                <div class="flex gap-2 bg-black/5 dark:bg-white/5 p-1.5 rounded-xl">
                                    <input type="hidden" name="size_mode" id="size_mode" value="apparel">
                                    <button type="button" onclick="setSizeMode('apparel')" id="btn-apparel" class="mode-btn active">Apparel</button>
                                    <button type="button" onclick="setSizeMode('footwear')" id="btn-footwear" class="mode-btn">Footwear</button>
                                    <button type="button" onclick="setSizeMode('freesize')" id="btn-freesize" class="mode-btn">Free Size</button>
                                </div>
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-6">
                                <div>
                                    <label class="text-[9px] uppercase font-bold opacity-40 mb-2 block tracking-widest">Price Unit (₱)</label>
                                    <input type="number" name="prod_price" step="0.01" placeholder="0.00" class="input-field text-accent font-bold" required>
                                </div>
                                <div>
                                    <label class="text-[9px] uppercase font-bold text-accent mb-2 block tracking-widest">Aggregated Stock</label>
                                    <input type="number" name="prod_stock" id="total-stock-display" placeholder="0" class="input-field bg-accent/10 border-accent/20 font-black" readonly required>
                                </div>
                                <div class="md:col-span-2">
                                    <label class="text-[9px] uppercase font-bold opacity-40 mb-2 block tracking-widest">Available Colorways</label>
                                    <input type="text" name="prod_colors" placeholder="E.G. MIDNIGHT BLACK, ARCTIC WHITE" class="input-field">
                                </div>
                            </div>

                            <div id="size-inputs-grid" class="grid grid-cols-2 md:grid-cols-5 gap-4">
                                </div>
                        </div>

                        <div class="bg-black/[0.02] dark:bg-white/[0.02] p-6 rounded-[1.5rem] border border-black/5 dark:border-white/5">
                            <p class="text-[9px] uppercase tracking-[0.4em] font-black text-accent mb-6 italic">// Step 03: Visual Asset</p>
                            <div class="flex flex-col md:flex-row items-center gap-8">
                                <div class="flex-1 w-full">
                                    <label class="cursor-pointer group block w-full">
                                        <input type="file" name="prod_image" class="hidden" required onchange="updateFileName(this)">
                                        <div class="border-2 border-dashed border-black/10 dark:border-white/10 rounded-[1.5rem] p-10 flex flex-col items-center justify-center gap-3 bg-white dark:bg-black/20 group-hover:border-accent/50 transition-all">
                                            <i class='bx bx-cloud-upload text-4xl opacity-20 group-hover:text-accent group-hover:opacity-100 transition-all'></i>
                                            <span id="file-name-display" class="text-[9px] uppercase font-black tracking-[0.2em] opacity-40">Drop product image or click</span>
                                        </div>
                                    </label>
                                </div>
                                <button type="submit" name="deploy_product" class="w-full md:w-80 bg-black dark:bg-accent text-white dark:text-black font-display text-xl italic py-6 rounded-[1.5rem] uppercase tracking-wider shadow-xl hover:scale-[1.02] active:scale-95 transition-all flex items-center justify-center gap-3">
                                    Deploy Asset <i class='bx bx-right-arrow-alt text-2xl'></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </form>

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

        function updateFileName(input) {
            if (input.files.length > 0) {
                document.getElementById('file-name-display').innerText = "READY: " + input.files[0].name.toUpperCase();
                document.getElementById('file-name-display').classList.add('text-accent');
            }
        }

        const sizeConfigs = {
            apparel: ['S', 'M', 'L', 'XL', '2XL'],
            footwear: ['38', '39', '40', '41', '42', '43', '44', '45'],
            freesize: ['QTY']
        };

        function setSizeMode(mode) {
            document.getElementById('size_mode').value = mode;
            ['apparel', 'footwear', 'freesize'].forEach(m => {
                document.getElementById(`btn-${m}`).classList.remove('active');
            });
            document.getElementById(`btn-${mode}`).classList.add('active');

            const container = document.getElementById('size-inputs-grid');
            container.innerHTML = '';
            
            const totalInput = document.getElementById('total-stock-display');
            if(mode === 'freesize') {
                totalInput.readOnly = false;
                totalInput.classList.remove('bg-accent/10');
                totalInput.value = '';
            } else {
                totalInput.readOnly = true;
                totalInput.classList.add('bg-accent/10');
                totalInput.value = 0;
                
                sizeConfigs[mode].forEach(sz => {
                    const div = document.createElement('div');
                    div.className = "bg-white dark:bg-white/5 p-4 rounded-xl border border-black/5 dark:border-white/5 hover:border-accent/30 transition-all";
                    div.innerHTML = `
                        <label class="text-[8px] uppercase font-black mb-1 block opacity-40 tracking-widest">${sz}</label>
                        <input type="number" name="size_qty[${sz}]" placeholder="0" class="qty-input w-full bg-transparent text-base font-display italic outline-none text-accent" oninput="calculateTotalStock()">
                    `;
                    container.appendChild(div);
                });
            }
        }

        function calculateTotalStock() {
            const inputs = document.querySelectorAll('.qty-input');
            let total = 0;
            inputs.forEach(i => total += (parseInt(i.value) || 0));
            document.getElementById('total-stock-display').value = total;
        }

        const clothingData = {
            "Tops": ["Classic Tee", "Oversized Shirt", "Graphic Tee", "Polo Shirt", "Premium Hoodie", "Tank Top"],
            "Bottoms": ["Cargo Pants", "Chino Trousers", "Sweatpants", "Mesh Shorts", "Denim Jeans"],
            "Footwear": ["Classic Sneakers", "Slides", "Rubber Shoes", "Leather Boots"],
            "Accessories": ["Crew Socks", "Tote Bag", "Snapback Cap", "Beanie", "Belt"]
        };

        function handleSubCategoryChange() {
            const subCat = document.getElementById('sub-category').value;
            const typeList = document.getElementById('types-list');
            typeList.innerHTML = '';
            if (clothingData[subCat]) {
                clothingData[subCat].forEach(item => {
                    const opt = document.createElement('option');
                    opt.value = item;
                    typeList.appendChild(opt);
                });
            }
        }

        setSizeMode('apparel');
    </script>
</body>
</html>