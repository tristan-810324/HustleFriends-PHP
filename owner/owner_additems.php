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
            $log_action = "Add Walk-In Product";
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

        .input-field { @apply w-full bg-black/5 dark:bg-white/5 p-4 rounded-xl text-[10px] font-bold uppercase tracking-widest outline-none border border-black/5 dark:border-white/5 focus:ring-2 ring-accent/30 transition-all; }
        .mode-btn { @apply px-5 py-2.5 rounded-lg text-[9px] font-black uppercase tracking-[0.2em] border border-black/10 dark:border-white/10 transition-all; }
        .mode-btn.active { @apply bg-accent text-black border-accent shadow-lg shadow-accent/20; }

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
                                        <div class="border-2 border-dashed border-black/10 dark:border-white/10 rounded-[1.5rem] p-10 flex flex-col items-center justify-center gap-3 bg-[#FFFCF5] dark:bg-black/20 group-hover:border-accent/50 transition-all">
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
                    div.className = "bg-[#FFFCF5] dark:bg-white/5 p-4 rounded-xl border border-black/5 dark:border-white/5 hover:border-accent/30 transition-all";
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
    <?php include __DIR__ . '/partials/portal_scripts.php'; ?>
</body>
</html>
