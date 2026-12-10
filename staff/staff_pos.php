<?php
session_start();
date_default_timezone_set('Asia/Manila');
require_once("../config/db.php");

// 1. DATABASE SAVING LOGIC 
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_GET['action']) && $_GET['action'] === 'save_hustle') {
    header('Content-Type: application/json');
    $data = json_decode(file_get_contents('php://input'), true);

    if (!$data) {
        echo json_encode(['success' => false, 'message' => 'Empty data']);
        exit;
    }

    $client_name = $conn->real_escape_string($data['client_name']);
    $total_amount = $data['total_amount'];
    $cash_received = $data['cash_given'];
    $staff_id = $_SESSION['user_id'];
    $cart = $data['cart'];

    
        $sql_sale = "INSERT INTO sales (client_name, total_amount, cash_received, staff_id, payment_method, status, created_at) 
                 VALUES ('$client_name', '$total_amount', '$cash_received', '$staff_id', 'Walk-in (Cash)', 'completed', NOW())";

    if ($conn->query($sql_sale)) {
        $sale_id = $conn->insert_id;
        foreach ($cart as $item) {
            $item_name = $conn->real_escape_string($item['name']);
            $price = $item['price'];
            $item_id_raw = $item['id'];
            $selected_size = isset($item['selected_size']) ? trim($item['selected_size']) : 'N/A';

            // Save to sale_details
            $clean_db_size = $conn->real_escape_string($selected_size);
            $conn->query("INSERT INTO sale_details (sale_id, item_name, size, price) VALUES ('$sale_id', '$item_name', '$clean_db_size', '$price')");

            // Deduct stock if it's a product (ID starts with 'P') 
            if (strpos($item_id_raw, 'P') === 0) {
                $p_id = substr($item_id_raw, 1);
                
                $prod_query = $conn->query("SELECT sizes FROM products WHERE id = '$p_id'");
                if ($prod_query && $prod_query->num_rows > 0) {
                    $prod_row = $prod_query->fetch_assoc();
                    $current_sizes_string = $prod_row['sizes']; 
                    
                    $sizes_array = explode(',', $current_sizes_string);
                    $updated_sizes_array = [];
                    
                    foreach ($sizes_array as $pair) {
                        $pair = trim($pair);
                        if (empty($pair)) continue;
                        
                        if (strpos($pair, ':') !== false) {
                            list($s_name, $s_qty) = explode(':', $pair);
                            $s_name = trim($s_name);
                            $s_qty = (int)trim($s_qty);
                            
                            if (strcasecmp($s_name, $selected_size) === 0) {
                                $s_qty = $s_qty - 1;
                                if ($s_qty < 0) $s_qty = 0;
                            }
                            
                            $updated_sizes_array[] = "$s_name:$s_qty";
                        } else {
                            $updated_sizes_array[] = $pair;
                        }
                    }
                    
                    $new_sizes_string = $conn->real_escape_string(implode(', ', $updated_sizes_array));
                    $conn->query("UPDATE products SET stock = stock - 1, sizes = '$new_sizes_string' WHERE id = '$p_id'");
                } else {
                    $conn->query("UPDATE products SET stock = stock - 1 WHERE id = '$p_id'");
                }
            }
        }
        
        // ==========================================
        // IDINAGDAG: ACTIVITY LOG RECORDING
        // ==========================================
        $log_action = "PROCESSED PAYMENT";
        $log_details = "Processed walk-in payment for client: $client_name (Total: ₱" . number_format($total_amount, 2) . ")";
        
        $log_stmt = $conn->prepare("INSERT INTO activity_logs (user_id, username, role, action_type, details) VALUES (?, ?, ?, ?, ?)");
        $log_stmt->bind_param("issss", $_SESSION['user_id'], $_SESSION['username'], $_SESSION['role'], $log_action, $log_details);
        $log_stmt->execute();
        // ==========================================

        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'message' => $conn->error]);
    }
    exit; 
}

// 2. DATA FETCHING PARA SA UI 
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'staff') {
    header("Location: ../auth/login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$username = $_SESSION['username'];
$page_title = "POS TERMINAL ® HUSTLE FRIENDS";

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
// ====================================================================

$products = $conn->query("SELECT * FROM products ORDER BY stock DESC, name ASC");
$barbers = $conn->query("SELECT * FROM barbers WHERE status = 'active' ORDER BY name ASC");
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
    <link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Poppins:wght@300;400;600;700;800&family=Courier+Prime:wght@400;700&display=swap" rel="stylesheet" />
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
                    fontFamily: { display: ["Bebas Neue", "cursive"], body: ["Poppins", "sans-serif"], mono: ["Courier Prime", "monospace"] },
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
        @layer base { body { @apply font-body bg-[#F6F3EC] dark:bg-darker text-black dark:text-white antialiased h-screen overflow-hidden transition-colors duration-500; } }
        .text-stroke { -webkit-text-stroke: 1px rgba(0,0,0,0.5); color: transparent; }
        .dark .text-stroke { -webkit-text-stroke: 1px rgba(255,255,255,0.5); color: transparent; }
        
        
        .pos-card { @apply bg-[#FFFCF5] dark:bg-[#151515] rounded-[2.5rem] border-2 border-black/[0.05] dark:border-white/5 shadow-2xl flex flex-col overflow-hidden transition-all duration-300; }
        
        /* --- MANIPIS NA SCROLLBAR --- */
        ::-webkit-scrollbar { width: 4px; height: 4px; }
        ::-webkit-scrollbar-track { @apply bg-[#E5E7EB] dark:bg-[#1A1A1A] rounded-full; }
        ::-webkit-scrollbar-thumb { @apply bg-black/20 dark:bg-white/10 rounded-full transition-colors hover:bg-accent dark:hover:bg-accent; }
        * { scrollbar-width: thin; scrollbar-color: rgba(0,0,0,0.2) transparent; }
        .dark * { scrollbar-color: rgba(255,255,255,0.1) transparent; }





        @media print {
            @page { size: 100mm 148mm; margin: 0; }
            body * { visibility: hidden; }
            #receipt-print-area, #receipt-print-area * { visibility: visible; }
            #receipt-print-area { position: absolute; left: 0; top: 0; width: 100mm; min-height: 148mm; padding: 10mm; background: white; color: black !important; display: block !important; }
            .no-print { display: none !important; }
        }
    </style>
</head>
<body class="flex flex-col lg:flex-row h-screen">

    <?php include __DIR__ . '/partials/sidebar.php'; ?>

    <main class="no-print flex-1 flex flex-col min-w-0 h-full relative">
        <?php include __DIR__ . '/partials/topbar.php'; ?>

        <div class="flex-1 overflow-hidden p-8 md:p-10 flex flex-col lg:flex-row gap-6">
            <div class="flex-[1.6] flex flex-col gap-6 min-h-0 animate-fade-in-up">
                <input type="text" id="cust-name" placeholder="CLIENT NAME..." class="w-full bg-[#FFFCF5] dark:bg-[#151515] border-2 border-black/[0.05] dark:border-white/5 p-6 rounded-[2rem] font-display text-3xl uppercase text-accent outline-none focus:border-accent shadow-lg transition-colors duration-500">

                <div class="pos-card flex-1">
                    <div class="p-6 border-b border-black/5 dark:border-white/5 flex justify-between items-center bg-black/[0.01] dark:bg-white/[0.01]">
                        <h3 class="font-display text-2xl uppercase italic">Item <span class="text-accent">& Service</span></h3>
                        <div class="flex gap-1 bg-black/5 dark:bg-white/5 p-1 rounded-xl">
                            <button onclick="switchMode('products')" id="btn-products" class="px-6 py-2 rounded-lg text-[10px] font-black uppercase transition-all bg-accent text-black">Products</button>
                            <button onclick="switchMode('services')" id="btn-services" class="px-6 py-2 rounded-lg text-[10px] font-black uppercase transition-all opacity-40">Services</button>
                        </div>
                    </div>

                    <div id="panel-products" class="p-6 grid grid-cols-2 md:grid-cols-4 gap-4 overflow-y-auto custom-scrollbar">
                        <?php while($p = $products->fetch_assoc()): 
                            $is_sold_out = ($p['stock'] <= 0);
                        ?>
                        <button onclick="<?php echo $is_sold_out ? 'return' : "addItem({id:'P{$p['id']}', name:'{$p['name']}', price:{$p['price']}, stock:{$p['stock']}, sizes:'{$p['sizes']}'})"; ?>" class="group relative bg-black/5 dark:bg-white/5 p-3 rounded-3xl border-2 border-transparent transition-all text-left <?php echo $is_sold_out ? 'opacity-40 cursor-not-allowed grayscale' : 'hover:border-accent'; ?>">
                            <?php if($is_sold_out): ?><div class="absolute inset-0 z-10 flex items-center justify-center pointer-events-none"><span class="bg-red-600 text-white text-[10px] font-black px-3 py-1 rounded-lg uppercase tracking-widest shadow-xl rotate-12">Sold Out</span></div><?php endif; ?>
                            <img src="../<?php echo $p['image_path']; ?>" class="w-full aspect-square object-cover rounded-2xl mb-3 <?php echo !$is_sold_out ? 'group-hover:scale-105 transition-transform' : ''; ?>">
                            <p class="text-[9px] font-black uppercase truncate opacity-60"><?php echo $p['name']; ?></p>
                            <p class="text-xl font-display text-accent">₱<?php echo number_format($p['price'], 0); ?></p>
                            <p class="text-[8px] font-bold opacity-40 italic">STOCK: <?php echo $p['stock']; ?></p>
                        </button>
                        <?php endwhile; ?>
                    </div>

                    <div id="panel-services" class="hidden p-6 flex flex-col gap-6 overflow-y-auto custom-scrollbar">
                        <div class="bg-accent/5 border-2 border-accent/20 p-8 rounded-[2rem]">
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                                <div class="space-y-2">
                                    <label class="text-[9px] font-black uppercase opacity-40 ml-2">Service / Provider</label>
                                    <input list="service-list" id="custom-service-name" value="FRESH CUT" class="w-full bg-[#FFFCF5] dark:bg-black/40 border-2 border-black/5 dark:border-white/5 p-5 rounded-2xl text-[12px] font-bold uppercase outline-none focus:border-accent transition-colors duration-500">
                                    <datalist id="service-list"><option value="FRESH CUT"><option value="HAIR COLOR"><?php $barbers->data_seek(0); while($b = $barbers->fetch_assoc()): ?><option value="SERVICE BY: <?php echo strtoupper($b['name']); ?>"><?php endwhile; ?></datalist>
                                </div>
                                <div class="space-y-2">
                                    <label class="text-[9px] font-black uppercase opacity-40 ml-2">Amount (₱)</label>
                                    <input list="price-list" id="custom-service-price" value="200" class="w-full bg-[#FFFCF5] dark:bg-black/40 border-2 border-black/5 dark:border-white/5 p-5 rounded-2xl text-2xl font-display text-accent outline-none focus:border-accent transition-colors duration-500">
                                    <datalist id="price-list"><option value="200"><option value="250"><option value="300"><option value="500"></datalist>
                                </div>
                            </div>
                            <button onclick="addCustomService()" class="w-full h-[65px] bg-accent text-black rounded-2xl font-display text-2xl uppercase hover:scale-[1.01] transition-transform shadow-lg shadow-accent/20">Add To Tray</button>
                        </div>
                    </div>
                </div>
            </div>

            <div class="flex-1 flex flex-col min-h-0 animate-fade-in-up anim-delay-100">
                <div class="pos-card flex-1">
                    <div class="p-8 border-b border-black/5 dark:border-white/5 bg-black/[0.02] dark:bg-white/[0.02]">
                        <h3 class="font-display text-4xl uppercase">Order <span class="text-stroke italic">Tray</span></h3>
                    </div>
                    <div id="cart-list" class="flex-1 overflow-y-auto custom-scrollbar p-6 space-y-3"></div>
                    <div class="p-8 bg-[#F9FAFB] dark:bg-[#1A1A1A] border-t-2 border-black/5 dark:border-white/5 space-y-6">
                        <div class="flex justify-between items-end"><span class="font-display text-2xl uppercase">Total Amount</span><span id="grand-total" class="font-display text-5xl text-accent italic">₱0.00</span></div>
                        <div class="space-y-4">
                            <input type="number" id="cash-in" oninput="calcChange()" placeholder="AMOUNT GIVEN..." class="w-full bg-[#FFFCF5] dark:bg-black/40 border-2 border-black/5 dark:border-white/5 p-5 rounded-2xl text-center font-display text-4xl text-accent outline-none shadow-inner transition-colors duration-500">
                            <div class="flex justify-between items-center px-2"><span class="text-[10px] font-black uppercase opacity-40 tracking-widest">Change Due</span><span id="change-due" class="font-display text-3xl text-red-500">₱0.00</span></div>
                        </div>
                        <button onclick="processFinal()" class="w-full bg-black dark:bg-accent text-white dark:text-black font-display text-3xl py-6 rounded-3xl uppercase tracking-widest hover:scale-[1.02] transition-transform shadow-2xl">Complete Hustle</button>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <div id="receipt-print-area" style="display:none;"></div>

    <div id="overlay" onclick="toggleSidebar()" class="fixed inset-0 bg-black/60 backdrop-blur-sm z-40 hidden transition-opacity duration-300"></div>

    <script>
        let cart = [];
        let grandTotal = 0;

        function updateClock() {
            const now = new Date();
            document.getElementById('realtime-clock').innerText = now.toLocaleString('en-US', { hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: true });
        }
        setInterval(updateClock, 1000);

        function toggleSidebar() { 
            document.getElementById('sidebar').classList.toggle('-translate-x-full');
            document.getElementById('overlay').classList.toggle('hidden');
        }

        function switchMode(mode) {
            document.getElementById('panel-products').classList.toggle('hidden', mode !== 'products');
            document.getElementById('panel-services').classList.toggle('hidden', mode !== 'services');
            document.getElementById('btn-products').className = mode === 'products' ? 'px-6 py-2 rounded-lg text-[10px] font-black uppercase bg-accent text-black' : 'px-6 py-2 rounded-lg text-[10px] font-black uppercase opacity-40';
            document.getElementById('btn-services').className = mode === 'services' ? 'px-6 py-2 rounded-lg text-[10px] font-black uppercase bg-accent text-black' : 'px-6 py-2 rounded-lg text-[10px] font-black uppercase opacity-40';
        }

        async function addItem(item) {
            const currentInCart = cart.filter(x => x.id === item.id).length;
            if (item.stock !== undefined && currentInCart >= item.stock) {
                return Swal.fire({ icon: 'error', title: 'OUT OF STOCK', text: `Only ${item.stock} unit(s) available in total.`, background: '#151515', color: '#fff', confirmButtonColor: '#C6A664', customClass: { popup: 'rounded-[2rem]' } });
            }

            if(item.sizes) {
                const sizeArray = item.sizes.split(',').map(s => s.trim()).filter(s => s !== '');
                
                if(sizeArray.length > 0) {
                    let sizeStockMap = {};

                    let htmlOptions = '<div class="flex flex-col gap-3 w-full mt-4">';
                    sizeArray.forEach((size, idx) => {
                        let sizeName = size;
                        let sizeMaxQty = 999;

                        if (size.includes(':')) {
                            const parts = size.split(':');
                            sizeName = parts[0].trim();
                            sizeMaxQty = parseInt(parts[1].trim()) || 0;
                        }

                        sizeStockMap[sizeName] = sizeMaxQty;

                        htmlOptions += `
                            <label class="flex items-center gap-4 text-left font-body text-base font-semibold px-6 py-4 rounded-2xl bg-white/5 border border-white/10 hover:border-accent cursor-pointer transition-all w-full select-none">
                                <input type="radio" name="swal-custom-size" value="${sizeName}" ${idx === 0 ? 'checked' : ''} class="w-5 h-5 accent-[#C6A664] scale-125 cursor-pointer">
                                <span class="tracking-wider text-white uppercase flex-1">${sizeName}</span>
                                <span class="text-xs font-bold opacity-50 italic">STOCK: ${sizeMaxQty}</span>
                            </label>
                        `;
                    });
                    htmlOptions += '</div>';

                    const { value: selectedSize } = await Swal.fire({
                        title: '<span style="font-family:\'Bebas Neue\'; font-size: 28px; letter-spacing: 2px;">SELECT PRODUCT SIZE</span>',
                        html: htmlOptions,
                        preConfirm: () => {
                            const checkedInput = document.querySelector('input[name="swal-custom-size"]:checked');
                            if (!checkedInput) {
                                Swal.showValidationMessage('You must choose a size to continue!');
                                return false;
                            }
                            return checkedInput.value;
                        },
                        background: '#151515',
                        color: '#fff',
                        confirmButtonText: 'CONFIRM SIZE',
                        confirmButtonColor: '#C6A664',
                        showCancelButton: true,
                        cancelButtonText: 'CANCEL',
                        customClass: {
                            popup: 'rounded-[2.5rem] border-2 border-white/10 shadow-2xl p-6',
                            confirmButton: 'w-full py-4 rounded-2xl font-display text-xl uppercase tracking-widest',
                            cancelButton: 'py-4 rounded-2xl font-display text-sm uppercase opacity-50 bg-transparent hover:bg-white/5'
                        }
                    });

                    if (selectedSize) {
                        const sizeCountInCart = cart.filter(x => x.id === item.id && x.selected_size === selectedSize).length;
                        const maxAllowedForSize = sizeStockMap[selectedSize] !== undefined ? sizeStockMap[selectedSize] : 0;

                        if (sizeCountInCart >= maxAllowedForSize) {
                            return Swal.fire({
                                icon: 'error',
                                title: 'SIZE OUT OF STOCK',
                                html: `Ubos na o kulang ang stock para sa size <b class="text-accent">${selectedSize.toUpperCase()}</b>.<br><small class="opacity-50">(${maxAllowedForSize} unit(s) lang ang available sa bodega.)</small>`,
                                background: '#151515',
                                color: '#fff',
                                confirmButtonColor: '#C6A664',
                                customClass: { popup: 'rounded-[2rem]' }
                            });
                        }

                        item.selected_size = selectedSize;
                    } else {
                        return;
                    }
                } else {
                    item.selected_size = 'N/A';
                }
            } else {
                item.selected_size = 'N/A';
            }

            cart.push(item);
            render();
        }

        function addCustomService() {
            const sName = document.getElementById('custom-service-name').value;
            const sPrice = parseFloat(document.getElementById('custom-service-price').value);
            if(!sName || isNaN(sPrice)) return;
            cart.push({ id: 'C-' + Date.now(), name: sName.toUpperCase(), price: sPrice, selected_size: 'N/A' });
            render();
        }

        function render() {
            const list = document.getElementById('cart-list');
            list.innerHTML = ''; grandTotal = 0;
            cart.forEach((x, i) => {
                grandTotal += x.price;
                const sizeBadge = (x.selected_size && x.selected_size !== 'N/A') ? ` <span class="ml-2 px-2 py-0.5 bg-accent/20 text-accent text-[8px] font-black rounded uppercase border border-accent/30">${x.selected_size}</span>` : '';
                
                list.innerHTML += `<div class="flex justify-between items-center bg-black/5 dark:bg-white/5 p-5 rounded-2xl border border-black/5 dark:border-white/5 transition-colors"><div class="min-w-0"><p class="text-[10px] font-black uppercase truncate tracking-widest flex items-center">${x.name}${sizeBadge}</p><p class="text-accent font-display text-lg">₱${x.price.toLocaleString()}</p></div><button onclick="cart.splice(${i},1);render()" class="text-red-500 hover:scale-110 transition-transform"><i class='bx bx-trash text-xl'></i></button></div>`;
            });
            document.getElementById('grand-total').innerText = "₱" + grandTotal.toLocaleString();
            calcChange();
        }

        function calcChange() {
            const cash = parseFloat(document.getElementById('cash-in').value) || 0;
            const changeValue = cash - grandTotal;
            const display = document.getElementById('change-due');
            display.innerText = "₱" + (changeValue > 0 ? changeValue.toLocaleString() : "0.00");
            if(cash > 0 && cash < grandTotal) display.classList.add('animate-pulse'); else display.classList.remove('animate-pulse');
        }

        async function processFinal() {
            const name = document.getElementById('cust-name').value;
            const cash = parseFloat(document.getElementById('cash-in').value) || 0;

            if(!name) return Swal.fire({ icon: 'error', title: 'MISSING CLIENT NAME', text: 'Please enter the client name.', background: '#151515', color: '#fff', confirmButtonColor: '#C6A664' });
            if(cart.length === 0) return Swal.fire({ icon: 'error', title: 'TRAY IS EMPTY', text: 'Add items before checkout.', background: '#151515', color: '#fff', confirmButtonColor: '#C6A664' });
            if(cash < grandTotal) return Swal.fire({ icon: 'warning', title: 'INSUFFICIENT CASH', html: `Payment is short by <b class="text-red-500">₱${(grandTotal - cash).toLocaleString()}</b>.`, background: '#151515', color: '#fff', confirmButtonColor: '#C6A664' });

            const payload = { client_name: name, total_amount: grandTotal, cash_given: cash, cart: cart };
            try {
                const response = await fetch('staff_pos.php?action=save_hustle', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(payload) });
                const res = await response.json();
                if (res.success) {
                    doPrintPreview(name, cash, grandTotal, cart);
                } else { Swal.fire('Error', res.message, 'error'); }
            } catch (err) { Swal.fire('Error', 'Connection Failed', 'error'); }
        }

        function doPrintPreview(name, cash, total, cartItems) {
            let itemsHtml = '';
            cartItems.forEach(item => {
                const sizeReceiptText = (item.selected_size && item.selected_size !== 'N/A') ? ` [${item.selected_size.toUpperCase()}]` : '';
                itemsHtml += `<div style="display:flex; justify-content:space-between; font-size:11px; margin-bottom:4px; font-weight: bold;">
                                <span>${item.name.toUpperCase()}${sizeReceiptText}</span>
                                <span>₱${item.price.toLocaleString()}</span>
                              </div>`;
            });

            const receiptContent = `
                <div id="preview-box" style="text-align:left; font-family:'Courier Prime', monospace; color:#000; padding:15px; background:#fff; border:1px solid #eee; width: 100%;">
                    <div style="text-align:center; margin-bottom:15px;">
                        <h2 style="font-family:'Bebas Neue'; font-size:32px; margin:0; line-height:1;">HUSTLE FRIENDS</h2>
                        <p style="font-size:9px; margin:0; letter-spacing: 2px;">BARBERSHOP & CO.</p>
                        <p style="margin:5px 0;">--------------------------------</p>
                    </div>
                    <div style="font-size:11px; margin-bottom:12px; line-height: 1.4;">
                        <div style="display:flex; justify-content:space-between;"><span>DATE:</span> <span>${new Date().toLocaleString()}</span></div>
                        <div style="display:flex; justify-content:space-between;"><span>CLIENT:</span> <span style="font-weight:700;">${name.toUpperCase()}</span></div>
                        <div style="display:flex; justify-content:space-between;"><span>STAFF:</span> <span><?php echo strtoupper($username); ?></span></div>
                    </div>
                    <div style="border-bottom:1px dashed #000; margin-bottom:10px; padding-bottom:8px;">${itemsHtml}</div>
                    <div style="font-size:14px; font-weight:bold;">
                        <div style="display:flex; justify-content:space-between; font-size: 18px; margin-bottom: 5px;"><span>TOTAL:</span> <span>₱${total.toLocaleString()}</span></div>
                        <div style="display:flex; justify-content:space-between; font-weight:normal; font-size:11px;"><span>CASH:</span> <span>₱${cash.toLocaleString()}</span></div>
                        <div style="display:flex; justify-content:space-between; font-weight:normal; font-size:11px;"><span>CHANGE:</span> <span>₱${(cash - total).toLocaleString()}</span></div>
                    </div>
                    <div style="text-align:center; margin-top:25px; font-size:9px; opacity: 0.7;"><p>THANK YOU PARA SA HUSTLE!</p><p>HUSTLE FRIENDS CO. ® 2026</p></div>
                </div>
            `;

            Swal.fire({
                title: '<span style="font-family:Bebas Neue; font-size:24px;">Hustle Receipt Preview</span>',
                html: receiptContent,
                showCancelButton: true,
                confirmButtonText: '<i class="bx bx-printer"></i> PRINT',
                cancelButtonText: 'FINISH',
                confirmButtonColor: '#C6A664',
                background: document.documentElement.classList.contains('dark') ? '#151515' : '#fff',
                color: document.documentElement.classList.contains('dark') ? '#fff' : '#000',
                width: '420px',
                customClass: { popup: 'rounded-[2rem]' }
            }).then((result) => {
                if (result.isConfirmed) {
                    const printArea = document.getElementById('receipt-print-area');
                    printArea.innerHTML = document.getElementById('preview-box').innerHTML;
                    window.print();
                    showFinalSuccess();
                } else if (result.dismiss === Swal.DismissReason.cancel) {
                    showFinalSuccess();
                }
            });
        }

        function showFinalSuccess() {
            Swal.fire({
                icon: 'success',
                title: 'HUSTLE COMPLETED!',
                text: 'Transaction saved successfully.',
                background: '#151515',
                color: '#fff',
                confirmButtonColor: '#C6A664',  
                timer: 2000,
                timerProgressBar: true,
                showConfirmButton: false,
                customClass: { popup: 'rounded-[2rem]' }
            }).then(() => {
                window.location.reload();
            });
        }

        function toggleDarkMode() {
            document.documentElement.classList.toggle('dark');
            localStorage.setItem('color-theme', document.documentElement.classList.contains('dark') ? 'dark' : 'light');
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

        // Close dropdown when clicked outside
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
