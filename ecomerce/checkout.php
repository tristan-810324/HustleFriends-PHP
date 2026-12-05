<?php
session_start();
require_once('../config/db.php');

// Initialize validation variables for session alert handling layers
$alert_trigger = null;
$alert_message = null;
$transaction_completed = false; // Flag to prevent background HTML code compilation errors

// 1. REDIRECT IF CART IS EMPTY (Only run if no transaction alert is currently pending)
if (!isset($_GET['status'])) {
    if (!isset($_SESSION['cart']) || empty($_SESSION['cart'])) {
        header("Location: products.php");
        exit;
    }
}

// Compute total amount for display vectors safely
$total_amount = 0;
$initial_cart_count = 0;
if (isset($_SESSION['cart']) && is_array($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $item) {
        $item_price = floatval(isset($item['price']) ? $item['price'] : 0);
        $item_qty = intval(isset($item['quantity']) ? $item['quantity'] : 1);
        $total_amount += $item_price * $item_qty;
        $initial_cart_count += $item_qty;
    }
}

// 3. SECURE REDIRECT CALLBACK VERIFICATION HANDLER
if (isset($_GET['status'])) {
    if ($_GET['status'] === 'success' && isset($_SESSION['pending_order_data'])) {
        $p = $_SESSION['pending_order_data'];
        
        $formData = [
            'client_email'     => isset($p['email']) ? trim($p['email']) : '',
            'shipping_address' => isset($p['address']) ? trim($p['address']) : '',
            'city'             => isset($p['city']) ? trim($p['city']) : '',
            'province'         => isset($p['region']) ? trim($p['region']) : '',
            'zip_code'         => isset($p['postal_code']) ? trim($p['postal_code']) : '',
            'contact_number'   => isset($p['phone']) ? trim($p['phone']) : '',
            'payment_method'   => isset($p['payment_method']) ? trim($p['payment_method']) : 'Online Payment'
        ];

        $first_name = isset($p['first_name']) ? trim($p['first_name']) : '';
        $last_name = isset($p['last_name']) ? trim($p['last_name']) : '';
        $client_name = mysqli_real_escape_string($conn, $first_name . ' ' . $last_name);
        
        // Use total from session to prevent rendering manipulation conflicts
        $online_total = floatval($p['total_amount']);
        
        $result = executeDatabaseCommit($conn, $client_name, $online_total, $formData);
        if ($result === true) {
            $alert_trigger = 'success';
            $alert_message = 'Payment transaction verified! Your premium gear has been forwarded to our fulfillment packing hub.';
            $transaction_completed = true;
            $total_amount = $online_total; // Preserve total for the receipt structure screen fallback
        } else {
            $alert_trigger = 'error';
            $alert_message = $result;
        }
    } elseif ($_GET['status'] === 'failed') {
        $alert_trigger = 'failed';
        $alert_message = 'The online transaction could not be completed. Please verify your payment balance and try again.';
    }
}

function executeDatabaseCommit($conn, $client_name, $total_amount, $formData = []) {
    mysqli_begin_transaction($conn);
    try {
        if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
            throw new Exception("Your shopping cart tray session configuration has expired.");
        }

        // --- FIRST PASS: VALIDATION LOOP ---
        foreach ($_SESSION['cart'] as $product_id_key => $item) {
            $product_id = mysqli_real_escape_string($conn, isset($item['id']) ? $item['id'] : $product_id_key);
            $size = isset($item['size']) ? trim($item['size']) : 'N/A';
            $quantity = intval(isset($item['quantity']) ? $item['quantity'] : 1);

            $check_query = "SELECT name, stock, sizes FROM products WHERE id = '$product_id' FOR UPDATE";
            $check_res = mysqli_query($conn, $check_query);

            if ($check_res && mysqli_num_rows($check_res) > 0) {
                $product_data = mysqli_fetch_assoc($check_res);
                $db_global_stock = intval($product_data['stock']);
                $db_sizes_string = trim($product_data['sizes']);

                if ($db_global_stock < $quantity) {
                    throw new Exception("Insufficient stock available for [ " . $product_data['name'] . " ]. Only " . $db_global_stock . " unit(s) remain in our warehouse.");
                }

                if (!empty($db_sizes_string) && $size !== 'N/A') {
                    $size_list = preg_split('/,\s*/', $db_sizes_string);
                    $size_found = false;
                    $available_size_qty = 0;

                    foreach ($size_list as $size_data) {
                        if (strpos($size_data, ':') !== false) {
                            $parts = explode(':', $size_data);
                            $current_size_name = trim($parts[0]);
                            $current_size_qty = (int)trim($parts[1]);

                            if (strcasecmp($current_size_name, $size) === 0) {
                                $size_found = true;
                                $available_size_qty = $current_size_qty;
                                break;
                            }
                        }
                    }

                    if ($size_found && $available_size_qty < $quantity) {
                        throw new Exception("The selected size (Size " . $size . ") for [ " . $product_data['name'] . " ] has only " . $available_size_qty . " unit(s) remaining.");
                    }
                }
            } else {
                throw new Exception("One or more apparel selections inside your cart tray can no longer be found inside our tracking system.");
            }
        }

        // --- SECOND PASS: DATABASE COMMITS ---
        $client_name_clean = mysqli_real_escape_string($conn, $client_name);
        $total_amount_clean = floatval($total_amount);
        $order_status = 'pending_pack'; 

        // I-sanitize at i-ready ang mga karagdagang data field mula sa checkout form matrix
        $client_email_clean     = mysqli_real_escape_string($conn, $formData['client_email'] ?? '');
        $shipping_address_clean = mysqli_real_escape_string($conn, $formData['shipping_address'] ?? '');
        $city_clean             = mysqli_real_escape_string($conn, $formData['city'] ?? '');
        $province_clean         = mysqli_real_escape_string($conn, $formData['province'] ?? '');
        $zip_code_clean         = mysqli_real_escape_string($conn, $formData['zip_code'] ?? '');
        $contact_number_clean   = mysqli_real_escape_string($conn, $formData['contact_number'] ?? '');
        $payment_method_clean   = mysqli_real_escape_string($conn, $formData['payment_method'] ?? 'Online Payment');

        // INAYOS NA QUERY: Kumpleto na ang lahat ng target columns para pumasok ang delivery at contact parameters
        $sales_query = "INSERT INTO sales (client_name, client_email, shipping_address, city, province, zip_code, contact_number, payment_method, total_amount, cash_received, staff_id, status, created_at) 
                        VALUES ('$client_name_clean', '$client_email_clean', '$shipping_address_clean', '$city_clean', '$province_clean', '$zip_code_clean', '$contact_number_clean', '$payment_method_clean', '$total_amount_clean', 0.00, NULL, '$order_status', NOW())";
        
        if (!mysqli_query($conn, $sales_query)) {
            throw new Exception("System initialization error while executing master sales framework insertion: " . mysqli_error($conn));
        }
        
        $sale_id = mysqli_insert_id($conn);
        $generated_order_id = "HSTL-" . str_pad($sale_id, 4, "0", STR_PAD_LEFT);
        $conn->query("UPDATE sales SET order_id = '$generated_order_id' WHERE id = '$sale_id'");

        foreach ($_SESSION['cart'] as $product_id_key => $item) {
            $product_id = mysqli_real_escape_string($conn, isset($item['id']) ? $item['id'] : $product_id_key);
            $size = mysqli_real_escape_string($conn, isset($item['size']) ? $item['size'] : 'N/A');
            $quantity = intval(isset($item['quantity']) ? $item['quantity'] : 1);
            $price = floatval(isset($item['price']) ? $item['price'] : 0.00);
            $item_name = mysqli_real_escape_string($conn, isset($item['name']) ? $item['name'] : 'Hustle Product');

            for ($i = 0; $i < $quantity; $i++) {
                $conn->query("INSERT INTO sale_details (sale_id, item_name, size, price, qty) VALUES ('$sale_id', '$item_name', '$size', '$price', 1)");
            }

            $conn->query("INSERT INTO order_items (product_id, quantity, price_at_purchase, created_at) VALUES ('$product_id', '$quantity', '$price', NOW())");

            $prod_query = "SELECT stock, sizes FROM products WHERE id = '$product_id' FOR UPDATE";
            $prod_res = mysqli_query($conn, $prod_query);
            
            if ($prod_res && mysqli_num_rows($prod_res) > 0) {
                $product = mysqli_fetch_assoc($prod_res);
                $current_stock = intval($product['stock']);
                $sizes_string = trim($product['sizes']);
                
                $new_stock = $current_stock - $quantity;
                if ($new_stock < 0) $new_stock = 0; 

                if (!empty($sizes_string) && $size !== 'N/A') {
                    $size_list = preg_split('/,\s*/', $sizes_string);
                    $updated_sizes_array = [];

                    foreach ($size_list as $size_data) {
                        $size_data = trim($size_data);
                        if (empty($size_data)) continue;

                        if (strpos($size_data, ':') !== false) {
                            $parts = explode(':', $size_data);
                            $display_size_name = trim($parts[0]);
                            $original_qty = (int)trim($parts[1]);

                            if (strcasecmp($display_size_name, $size) === 0) {
                                $original_qty = $original_qty - $quantity;
                                if ($original_qty < 0) $original_qty = 0;
                            }
                            
                            $updated_sizes_array[] = $display_size_name . ":" . $original_qty;
                        } else {
                            $updated_sizes_array[] = $size_data;
                        }
                    }
                    $new_sizes_string = implode(', ', $updated_sizes_array);
                } else {
                    $new_sizes_string = $sizes_string;
                }

                $conn->query("UPDATE products SET stock = '$new_stock', sizes = '" . mysqli_real_escape_string($conn, $new_sizes_string) . "' WHERE id = '$product_id'");
            }
        }

        mysqli_commit($conn);
        unset($_SESSION['cart']);
        unset($_SESSION['pending_order_data']);
        return true;

    } catch (Exception $e) {
        mysqli_rollback($conn);
        return $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="en" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout ® HUSTLE FRIENDS</title>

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
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet" />
    <link href="https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css" rel="stylesheet">

    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <script>
        tailwind.config = {
            darkMode: "class",
            theme: {
                extend: {
                    colors: { 
                        primary: "#000000", 
                        accent: "#C6A664", 
                        "background-light": "#F9F8F6", 
                        "background-dark": "#0A0A0A" 
                    },
                    fontFamily: {
                        display: ["Bebas Neue", "cursive"],
                        sub: ["Poppins", "sans-serif"],
                        body: ["Poppins", "sans-serif"],
                    },
                }
            }
        };
    </script>

    <style type="text/tailwindcss">
        @layer base {
            body { 
                @apply font-body bg-background-light dark:bg-background-dark 
                       text-black dark:text-white transition-colors duration-300 antialiased; 
            }
            h1, h2, h3 { @apply font-display tracking-tight uppercase; }
        }

        .nav-link { @apply relative pb-1 overflow-hidden transition-colors duration-300; }
        .nav-link::after {
            content: ''; 
            @apply absolute bottom-0 left-0 w-full h-[1px] bg-accent translate-x-[-105%] transition-transform duration-300 ease-out;
        }
        .nav-link:hover::after { @apply translate-x-0; }

        .nav-at-top { @apply bg-transparent border-transparent; }
        .nav-scrolled { 
            @apply bg-white/70 dark:bg-black/60 backdrop-blur-lg 
                   border-b border-black/[0.03] dark:border-white/[0.05] shadow-sm; 
        }

        #cartBadge {
            @apply absolute -top-1 -right-1 bg-red-600 text-white text-[10px] font-bold 
                   w-4 h-4 flex items-center justify-center rounded-full transition-transform duration-300;
        }

        ::-webkit-scrollbar { width: 6px; }
        ::-webkit-scrollbar-track { @apply bg-background-dark; }
        ::-webkit-scrollbar-thumb { @apply bg-accent; }

        /* BINAGO: Tighter paddings sa mobile (px-4 py-3) at babalik sa malaki pag tablet (md:px-5 md:py-4) */
        .checkout-input {
            @apply w-full px-4 py-3 md:px-5 md:py-4 rounded-xl md:rounded-2xl border border-black/10 dark:border-white/10 
                   bg-black/[0.02] dark:bg-white/[0.02] focus:border-accent dark:focus:border-accent 
                   outline-none transition-all duration-300 text-[11px] md:text-sm font-medium tracking-wide;
        }
    </style>
</head>

<body class="pt-20 md:pt-24">

    <nav id="mainNav" class="fixed top-0 w-full z-50 transition-all duration-500 nav-at-top">
        <div class="max-w-[1600px] mx-auto px-4 md:px-16 h-20 md:h-24 flex items-center justify-between relative">
            
            <div class="flex-1 flex items-center gap-2">
                <div class="lg:hidden flex items-center gap-1">
                    <button onclick="toggleMenu()" class="w-10 h-10 flex items-center justify-center material-symbols-outlined text-2xl hover:text-accent transition-colors">menu</button>
                    <button onclick="toggleDarkMode()" class="w-10 h-10 flex items-center justify-center hover:text-accent transition-all group">
                        <i class='bx bx-moon text-xl dark:hidden'></i>
                        <i class='bx bx-sun text-xl hidden dark:block'></i>
                    </button>
                </div>
                
                <a href="../index.php" class="hidden lg:block group">
                    <img src="../public/assets/img/HustleLogoBlack.png" alt="Hustle" class="h-12 w-auto object-contain group-hover:scale-105 transition-transform duration-500 dark:invert">
                </a>
            </div>

            <div class="flex items-center justify-center">
                <div class="hidden lg:flex items-center space-x-8">
                    <a href="../index.php" class="nav-link text-[11px] font-bold uppercase tracking-[0.2em]">Home</a>
                    <a href="products.php" class="nav-link text-accent text-[11px] font-bold uppercase tracking-[0.2em]">Shop</a>
                    <a href="../index.php#barber" class="nav-link hover:text-accent text-[11px] font-bold uppercase tracking-[0.2em] transition-colors">Barber</a>
                    <a href="../index.php#coffee" class="nav-link hover:text-accent text-[11px] font-bold uppercase tracking-[0.2em] transition-colors">Coffee</a>
                </div>
                
                <a href="../index.php" class="lg:hidden absolute left-1/2 -translate-x-1/2">
                    <img src="../public/assets/img/HustleLogoBlack.png" alt="Hustle" class="h-8 w-auto object-contain dark:invert">
                </a>
            </div>

            <div class="flex-1 flex items-center justify-end space-x-1 md:space-x-4">
                <button onclick="toggleDarkMode()" class="hidden lg:flex w-10 h-10 rounded-full border border-black/10 dark:border-white/10 items-center justify-center hover:border-accent hover:text-accent transition-all group">
                    <i class='bx bx-moon text-xl dark:hidden'></i>
                    <i class='bx bx-sun text-xl hidden dark:block'></i>
                </button>

                <a href="cart.php" class="relative w-10 h-10 flex items-center justify-center hover:text-accent transition-colors">
                    <span class="material-symbols-outlined text-[24px]">shopping_bag</span>
                    <span id="cartBadge" class="<?= ($initial_cart_count > 0) ? '' : 'hidden' ?>">
                        <?= $initial_cart_count ?>
                    </span>
                </a>

                <a href="../auth/login.php" class="w-10 h-10 flex items-center justify-center hover:text-accent transition-colors">
                    <i class="bx bx-user text-2xl"></i>
                </a>
            </div>
        </div>
    </nav>

    <div id="mobileMenu" class="fixed inset-0 z-[60] lg:hidden invisible opacity-0 transition-all duration-500">
        <div class="absolute inset-0 bg-black/60 backdrop-blur-sm" onclick="toggleMenu()"></div>
        <div id="menuContent" class="absolute top-0 left-0 w-[80%] max-w-[300px] h-full bg-white dark:bg-background-dark shadow-2xl transition-transform duration-500 -translate-x-full">
            <div class="p-6 flex flex-col h-full">
                <div class="flex items-center justify-between mb-10">
                    <img src="../public/assets/img/HustleLogoBlack.png" alt="Hustle" class="h-10 w-auto dark:invert">
                    <button onclick="toggleMenu()" class="material-symbols-outlined text-2xl hover:text-accent">close</button>
                </div>
                <nav class="flex flex-col space-y-6">
                    <a href="../index.php" class="text-3xl font-display uppercase tracking-widest hover:text-accent transition-colors" onclick="toggleMenu()">Home</a>
                    <a href="products.php" class="text-3xl font-display uppercase tracking-widest text-accent" onclick="toggleMenu()">Shop</a>
                    <a href="../index.php#barber" class="text-3xl font-display uppercase tracking-widest hover:text-accent transition-colors" onclick="toggleMenu()">Barber</a>
                    <a href="../index.php#coffee" class="text-3xl font-display uppercase tracking-widest hover:text-accent transition-colors" onclick="toggleMenu()">Coffee</a>
                </nav>
            </div>
        </div>
    </div>

    <main class="max-w-[1400px] mx-auto px-4 md:px-16 py-6 md:py-12">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 md:gap-10 lg:gap-16 items-start">
            
            <div class="lg:col-span-7 space-y-6 md:space-y-10">
                <div>
                    <span class="text-accent text-[10px] md:text-[12px] font-bold uppercase tracking-[0.5em] block mb-2 md:mb-3">Secure Purchase</span>
                    <h1 class="text-4xl md:text-6xl font-display uppercase tracking-tight mb-1 md:mb-2">Checkout</h1>
                    <p class="text-[9px] md:text-xs uppercase tracking-[0.15em] opacity-40 font-semibold">Lahat ng patlang ay kailangang sagutan.</p>
                </div>

                <form action="checkout.php" method="POST" class="space-y-6 md:space-y-8" id="hustleCheckoutForm">
                    
                    <div class="space-y-3 md:space-y-4">
                        <h2 class="text-xl md:text-2xl font-display uppercase tracking-wider text-accent">Contact Details</h2>
                        <input type="email" id="email" name="email" placeholder="Email Address" required class="checkout-input">
                    </div>

                    <div class="space-y-3 md:space-y-4">
                        <h2 class="text-xl md:text-2xl font-display uppercase tracking-wider text-accent">Delivery Information</h2>
                        
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3 md:gap-4">
                            <input type="text" id="first_name" name="first_name" placeholder="First name" required class="checkout-input">
                            <input type="text" id="last_name" name="last_name" placeholder="Last name" required class="checkout-input">
                        </div>

                        <input type="text" id="address" name="address" placeholder="Address (House No., Building, Street, Brgy.)" required class="checkout-input">
                        <input type="text" id="apartment" name="apartment" placeholder="Apartment, suite, unit, etc." required class="checkout-input">
                        
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3 md:gap-4">
                            <input type="text" id="postal_code" name="postal_code" placeholder="Postal code" required class="checkout-input">
                            <input type="text" id="city" name="city" placeholder="City" required class="checkout-input">
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3 md:gap-4">
                            <input type="text" id="region" name="region" placeholder="Region / Province" required class="checkout-input">
                            <input type="tel" id="phone" name="phone" placeholder="Phone Number" required class="checkout-input">
                        </div>
                    </div>

                    <div class="space-y-3 md:space-y-4">
                        <h2 class="text-xl md:text-2xl font-display uppercase tracking-wider text-accent">Payment Method</h2>
                        
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-3 md:gap-4">
                            <label class="flex items-center justify-between p-3 md:p-4 rounded-xl md:rounded-2xl border border-black/10 dark:border-white/10 bg-black/[0.02] dark:bg-white/[0.02] cursor-pointer hover:border-accent dark:hover:border-accent transition-all duration-300 group">
                                <div class="flex items-center gap-3">
                                    <i class='bx bx-wallet text-xl md:text-2xl text-[#C6A664] group-hover:scale-110 transition-transform'></i>
                                    <div>
                                        <p class="text-[11px] md:text-xs font-bold tracking-wide">GCash E-Wallet</p>
                                        <p class="text-[8px] md:text-[9px] opacity-40 font-semibold uppercase tracking-wider mt-0.5">Secure Gateway</p>
                                    </div>
                                </div>
                                <input type="radio" name="payment_method" value="GCash" checked class="accent-accent w-4 h-4">
                            </label>

                            <label class="flex items-center justify-between p-3 md:p-4 rounded-xl md:rounded-2xl border border-black/10 dark:border-white/10 bg-black/[0.02] dark:bg-white/[0.02] cursor-pointer hover:border-accent dark:hover:border-accent transition-all duration-300 group">
                                <div class="flex items-center gap-3">
                                    <div class="flex flex-col gap-0.5 text-base md:text-lg text-[#C6A664] group-hover:scale-110 transition-transform">
                                        <i class='bx bxl-visa leading-none'></i>
                                        <i class='bx bxl-mastercard leading-none' ></i>
                                    </div>
                                    <div>
                                        <p class="text-[11px] md:text-xs font-bold tracking-wide">Bank Card</p>
                                        <p class="text-[8px] md:text-[9px] opacity-40 font-semibold uppercase tracking-wider mt-0.5">Visa / Master</p>
                                    </div>
                                </div>
                                <input type="radio" name="payment_method" value="Card" class="accent-accent w-4 h-4">
                            </label>
                        </div>
                        
                        <div class="p-3 md:p-4 rounded-xl md:rounded-2xl bg-black/[0.01] dark:bg-white/[0.01] border border-black/5 dark:border-white/5">
                            <p class="text-[10px] md:text-[11px] opacity-50 font-medium leading-relaxed italic">
                                💡 <span class="font-bold">Pro-Tip for User:</span> After clicking "Complete Order", you will be securely redirected to PayMongo authorization channels. No hidden processing fee metrics.
                            </p>
                        </div>
                    </div>

                    <input type="hidden" id="total_amount" name="total_amount" value="<?= $total_amount ?>">

                    <button id="submitBtn" type="submit" class="w-full py-3.5 md:py-5 bg-black dark:bg-accent text-white dark:text-black font-bold uppercase text-[10px] md:text-[11px] tracking-[0.2em] rounded-xl md:rounded-2xl hover:opacity-90 transition-all duration-500 shadow-xl active:scale-[0.97]">
                        Complete Order
                    </button>
                </form>
            </div>

            <div class="lg:col-span-5 bg-black/[0.02] dark:bg-white/[0.02] p-5 md:p-8 rounded-[1.5rem] md:rounded-[2rem] border border-black/5 dark:border-white/5 h-fit lg:sticky lg:top-32 space-y-4 md:space-y-6">
                <h2 class="text-2xl md:text-3xl font-display tracking-wide border-b border-black/5 dark:border-white/5 pb-3 md:pb-4">Order Summary</h2>
                
                <div class="divide-y divide-black/5 dark:divide-white/5 max-h-[200px] md:max-h-[300px] overflow-y-auto pr-2 custom-scrollbar">
                    <?php if (!$transaction_completed && isset($_SESSION['cart']) && is_array($_SESSION['cart'])): ?>
                        <?php foreach ($_SESSION['cart'] as $item): ?>
                            <div class="flex justify-between items-center py-3 md:py-4 first:pt-0">
                                <div>
                                    <p class="font-bold text-[11px] md:text-sm tracking-wide line-clamp-1 pr-2"><?= htmlspecialchars(isset($item['name']) ? $item['name'] : 'Hustle Product') ?></p>
                                    <p class="text-[9px] md:text-[11px] font-semibold uppercase tracking-wider opacity-40 mt-1">Size: <?= htmlspecialchars(isset($item['size']) ? $item['size'] : 'N/A') ?> | Qty: <?= isset($item['quantity']) ? $item['quantity'] : 1 ?></p>
                                </div>
                                <p class="font-bold text-[12px] md:text-sm tracking-tight text-accent">₱<?= number_format((isset($item['price']) ? $item['price'] : 0) * (isset($item['quantity']) ? $item['quantity'] : 1), 2) ?></p>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="py-4 text-center">
                            <p class="text-[10px] md:text-xs font-semibold opacity-40 tracking-wider">Transaction Processing Handshake</p>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="border-t border-black/5 dark:border-white/5 pt-4 md:pt-5 space-y-2 md:space-y-3">
                    <div class="flex justify-between text-[10px] md:text-xs font-semibold uppercase tracking-wider opacity-50">
                        <p>Subtotal</p>
                        <p class="tracking-tight">₱<?= number_format($total_amount, 2) ?></p>
                    </div>
                    <div class="flex justify-between text-[10px] md:text-xs font-semibold uppercase tracking-wider opacity-50">
                        <p>Shipping</p>
                        <p class="text-emerald-500 font-bold tracking-widest">FREE</p>
                    </div>
                    
                    <div class="pt-3 md:pt-4 border-t border-dashed border-black/10 dark:border-white/10 flex justify-between items-baseline">
                        <p class="text-lg md:text-xl font-display tracking-wider">Total Amount</p>
                        <p class="text-2xl md:text-3xl font-bold tracking-tighter text-accent">₱<?= number_format($total_amount, 2) ?></p>
                    </div>
                </div>
            </div>

        </div>
    </main>

    <script>
        function getSwalTheme() {
            const isDark = document.documentElement.classList.contains('dark');
            return {
                background: isDark ? '#151515' : '#F9F8F6',
                color: isDark ? '#FFFFFF' : '#000000',
                customClass: {
                    popup: 'rounded-[2.5rem] border border-black/5 dark:border-white/10 p-8 shadow-2xl',
                    confirmButton: 'px-8 py-4 bg-accent text-black font-bold uppercase text-[10px] tracking-widest rounded-xl transition-transform active:scale-95 outline-none'
                }
            };
        }

        window.addEventListener('DOMContentLoaded', () => {
            const alertType = "<?= $alert_trigger ?>";
            const alertMsg = "<?= addslashes($alert_message) ?>";
            const theme = getSwalTheme();

            if (alertType === 'success') {
                Swal.fire({
                    title: '<span class="font-display text-2xl tracking-wider text-accent">ORDER SECURED</span>',
                    html: `<p class="text-xs font-semibold opacity-70 leading-relaxed mt-2">${alertMsg}</p>`,
                    icon: 'success',
                    confirmButtonText: 'RETURN TO HOME',
                    confirmButtonColor: '#C6A664',
                    ...theme
                }).then(() => {
                    window.location.href = '../index.php';
                });
            } else if (alertType === 'error') {
                Swal.fire({
                    title: '<span class="font-display text-2xl tracking-wider text-red-500">STOCK CONFLICT</span>',
                    html: `<p class="text-xs font-semibold opacity-70 leading-relaxed mt-2">${alertMsg}</p>`,
                    icon: 'error',
                    confirmButtonText: 'REVIEW TRAY',
                    confirmButtonColor: '#C6A664',
                    ...theme
                });
            } else if (alertType === 'failed') {
                Swal.fire({
                    title: '<span class="font-display text-2xl tracking-wider text-red-500">TRANSACTION FAILED</span>',
                    html: `<p class="text-xs font-semibold opacity-70 leading-relaxed mt-2">${alertMsg}</p>`,
                    icon: 'error',
                    confirmButtonText: 'TRY AGAIN',
                    confirmButtonColor: '#C6A664',
                    ...theme
                });
            }
        });

        document.getElementById('hustleCheckoutForm').addEventListener('submit', async function(e) {
            const selectedMethod = document.querySelector('input[name="payment_method"]:checked').value;
            const submitBtn = document.getElementById('submitBtn');
            
            if (selectedMethod === 'GCash' || selectedMethod === 'Card') {
                e.preventDefault();
                
                submitBtn.disabled = true;
                submitBtn.innerText = "PROCESSING TRANSACTION...";

                const payload = {
                    payment_method: selectedMethod,
                    total_amount: document.getElementById('total_amount').value,
                    first_name: document.getElementById('first_name').value,
                    last_name: document.getElementById('last_name').value,
                    email: document.getElementById('email').value,
                    phone: document.getElementById('phone').value,
                    address: document.getElementById('address').value,
                    apartment: document.getElementById('apartment').value,
                    postal_code: document.getElementById('postal_code').value,
                    city: document.getElementById('city').value,
                    region: document.getElementById('region').value
                };

                try {
                    const response = await fetch('process_payment.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify(payload)
                    });
                    
                    const result = await response.json();

                    if (result.success && result.redirect_url) {
                        window.location.href = result.redirect_url;
                    } else {
                        const theme = getSwalTheme();
                        Swal.fire({
                            title: '<span class="font-display text-2xl tracking-wider text-red-500">GATEWAY ERROR</span>',
                            html: `<p class="text-xs font-semibold opacity-70 leading-relaxed mt-2">${result.message || 'Payment initialization failed.'}</p>`,
                            icon: 'error',
                            confirmButtonText: 'RETRY',
                            confirmButtonColor: '#C6A664',
                            ...theme
                        });
                        submitBtn.disabled = false;
                        submitBtn.innerText = "COMPLETE ORDER";
                    }
                } catch (err) {
                    const theme = getSwalTheme();
                    Swal.fire({
                        title: '<span class="font-display text-2xl tracking-wider text-red-500">NETWORK ERROR</span>',
                        html: '<p class="text-xs font-semibold opacity-70 leading-relaxed mt-2">Network error package detected. Please check your connectivity state.</p>',
                        icon: 'error',
                        confirmButtonText: 'DISMISS',
                        confirmButtonColor: '#C6A664',
                        ...theme
                    });
                    submitBtn.disabled = false;
                    submitBtn.innerText = "COMPLETE ORDER";
                }
            }
        });

        window.addEventListener('scroll', () => {
            const nav = document.getElementById('mainNav');
            if (window.scrollY > 30) {
                nav.classList.add('nav-scrolled');
            } else {
                nav.classList.remove('nav-scrolled');
            }
        });

        function toggleMenu() {
            const mobileMenu = document.getElementById('mobileMenu');
            const menuContent = document.getElementById('menuContent');
            mobileMenu.classList.toggle('invisible');
            mobileMenu.classList.toggle('opacity-0');
            menuContent.classList.toggle('-translate-x-full');
            document.body.classList.toggle('overflow-hidden');
        }

        function toggleDarkMode() {
            document.documentElement.classList.toggle('dark');
            localStorage.setItem('color-theme', document.documentElement.classList.contains('dark') ? 'dark' : 'light');
        }
    </script>
</body>
</html>