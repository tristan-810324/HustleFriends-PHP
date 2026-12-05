<?php
session_start();
require_once('../config/db.php');

$subtotal = 0;
$cart_items = isset($_SESSION['cart']) ? $_SESSION['cart'] : [];

foreach ($cart_items as $item) {
    $subtotal += $item['price'] * $item['quantity'];
}

$initial_cart_count = 0;
foreach ($cart_items as $item) {
    $initial_cart_count += $item['quantity'];
}

$page_title = "YOUR CART ® HUSTLE FRIENDS";
?>
<!DOCTYPE html>
<html lang="en" class="scroll-smooth">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title><?= $page_title ?></title>

    <script>
        if (localStorage.getItem('color-theme') === 'dark' || 
            (!('color-theme' in localStorage) && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
            document.documentElement.classList.add('dark');
        } else {
            document.documentElement.classList.remove('dark');
        }
    </script>

    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Poppins:wght@300;400;600;700;800&display=swap" rel="stylesheet" />
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght@100..700&display=swap" rel="stylesheet" />
    <link href="https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css" rel="stylesheet">

    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            darkMode: "class",
            theme: {
                extend: {
                    colors: {
                        primary: "#000000",
                        accent: "#C6A664",
                        "background-light": "#F9F8F6",
                        "background-dark": "#0A0A0A",
                    },
                    fontFamily: {
                        display: ["Bebas Neue", "cursive"],
                        body: ["Poppins", "sans-serif"],
                    },
                },
            },
        };
    </script>

    <style type="text/tailwindcss">
        @layer base {
            html { @apply h-full bg-background-light dark:bg-background-dark; }
            body { @apply font-body bg-background-light dark:bg-background-dark text-black dark:text-white antialiased transition-colors duration-300 min-h-screen flex flex-col; }
            h1, h2 { @apply font-display tracking-tight uppercase; }
        }
        
        .nav-link { @apply relative pb-1 overflow-hidden transition-colors duration-300; }
        .nav-link::after {
            content: ''; 
            @apply absolute bottom-0 left-0 w-full h-[1px] bg-accent translate-x-[-105%] transition-transform duration-300 ease-out;
        }
        .nav-link:hover::after { @apply translate-x-0; }

        .nav-scrolled { 
            @apply bg-white/70 dark:bg-black/60 backdrop-blur-lg 
                   border-b border-black/[0.03] dark:border-white/[0.05] shadow-sm; 
        }

        /* BINAGO: Pinaliit ang default size sa mobile, babalik sa normal pag md: */
        .qty-btn { @apply w-6 h-6 md:w-8 md:h-8 flex items-center justify-center border border-black/10 dark:border-white/10 hover:bg-accent hover:text-white transition-all rounded-md md:rounded-lg disabled:opacity-30 text-xs md:text-base; }
        
        #cartBadge {
            @apply absolute -top-1 -right-1 bg-red-600 text-white text-[10px] font-bold 
                   w-4 h-4 flex items-center justify-center rounded-full;
        }
    </style>
</head>

<body class="pt-20 md:pt-24">
    <nav id="mainNav" class="fixed top-0 w-full z-50 transition-all duration-500 nav-scrolled">
        <div class="max-w-[1600px] mx-auto px-4 md:px-16 h-20 md:h-24 flex items-center justify-between relative">
            
            <div class="flex-1 flex items-center gap-2">
                <div class="lg:hidden flex items-center gap-1">
                    <button onclick="toggleMenu()" class="w-10 h-10 flex items-center justify-center material-symbols-outlined text-2xl hover:text-accent">menu</button>
                    <button onclick="toggleDarkMode()" class="w-10 h-10 flex items-center justify-center hover:text-accent transition-colors">
                        <i class='bx bx-moon text-xl dark:hidden'></i>
                        <i class='bx bx-sun text-xl hidden dark:block'></i>
                    </button>
                </div>
                
                <a href="../index.php" class="hidden lg:block group">
                    <img src="../public/assets/img/HustleLogoBlack.png" alt="Hustle" class="h-12 w-auto dark:invert group-hover:scale-105 transition-transform duration-500">
                </a>
            </div>

            <div class="flex items-center justify-center">
                <div class="hidden lg:flex items-center space-x-8">
                    <a href="../index.php" class="nav-link text-[11px] font-bold uppercase tracking-[0.2em]">Home</a>
                    <a href="products.php" class="nav-link text-[11px] font-bold uppercase tracking-[0.2em] hover:text-accent">Shop</a>
                    <a href="../index.php#barber" class="nav-link text-[11px] font-bold uppercase tracking-[0.2em] hover:text-accent">Barber</a>
                    <a href="../index.php#coffee" class="nav-link text-[11px] font-bold uppercase tracking-[0.2em] hover:text-accent">Coffee</a>
                </div>
                <a href="../index.php" class="lg:hidden absolute left-1/2 -translate-x-1/2">
                    <img src="../public/assets/img/HustleLogoBlack.png" alt="Hustle" class="h-8 w-auto dark:invert">
                </a>
            </div>

            <div class="flex-1 flex items-center justify-end space-x-1 md:space-x-4">
                <button onclick="toggleDarkMode()" class="hidden lg:flex w-10 h-10 rounded-full border border-black/10 dark:border-white/10 items-center justify-center hover:border-accent hover:text-accent transition-all">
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
                    <a href="../index.php" class="text-3xl font-display uppercase tracking-widest hover:text-accent" onclick="toggleMenu()">Home</a>
                    <a href="products.php" class="text-3xl font-display uppercase tracking-widest hover:text-accent" onclick="toggleMenu()">Shop</a>
                    <a href="../index.php#barber" class="text-3xl font-display uppercase tracking-widest hover:text-accent" onclick="toggleMenu()">Barber</a>
                    <a href="../index.php#coffee" class="text-3xl font-display uppercase tracking-widest hover:text-accent" onclick="toggleMenu()">Coffee</a>
                </nav>
            </div>
        </div>
    </div>

    <main class="flex-grow max-w-[1200px] w-full mx-auto px-4 md:px-6 py-6 md:py-12 flex flex-col">
        <h1 class="text-4xl md:text-8xl mb-6 md:mb-12">Your Cart</h1>

        <?php if (empty($cart_items)): ?>
            <div class="flex-grow flex items-center justify-center mb-10 md:mb-20">
                <div class="text-center w-full py-16 md:py-24 border border-dashed border-black/10 dark:border-white/10 rounded-[1.5rem] md:rounded-[2.5rem] bg-black/[0.02] dark:bg-white/[0.02]">
                    <p class="text-black/40 dark:text-white/40 uppercase tracking-[0.3em] mb-6 md:mb-8 text-[10px] md:text-sm">Your bag is empty</p>
                    <a href="products.php" class="inline-block px-6 py-4 md:px-10 md:py-5 bg-black dark:bg-accent text-white dark:text-black font-bold uppercase text-[9px] md:text-[11px] tracking-[0.2em] rounded-xl md:rounded-2xl hover:scale-105 transition-all duration-300 shadow-xl">Start Shopping</a>
                </div>
            </div>
        <?php else: ?>
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 md:gap-16">
                <div class="lg:col-span-8 space-y-4 md:space-y-8">
                    <div class="hidden md:grid grid-cols-12 pb-4 border-b border-black/5 dark:border-white/5 text-[10px] uppercase font-bold tracking-widest opacity-40">
                        <div class="col-span-6">Product</div>
                        <div class="col-span-3 text-center">Quantity</div>
                        <div class="col-span-3 text-right">Total</div>
                    </div>

                    <?php foreach ($cart_items as $key => $item): ?>
                    <div class="flex flex-col md:grid md:grid-cols-12 gap-3 md:gap-6 items-start md:items-center pb-5 md:pb-8 border-b border-black/5 dark:border-white/5 group">
                        
                        <div class="md:col-span-6 flex gap-3 md:gap-6 w-full">
                            <div class="w-20 h-20 md:w-24 md:h-32 bg-black/[0.03] dark:bg-white/[0.03] rounded-xl overflow-hidden flex-shrink-0 aspect-square md:aspect-auto">
                                <img src="../<?= $item['image'] ?>" class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-500">
                            </div>
                            <div class="flex flex-col justify-center flex-grow">
                                <div class="flex justify-between items-start w-full">
                                    <h3 class="font-bold text-[12px] md:text-lg uppercase leading-tight line-clamp-2 pr-2"><?= htmlspecialchars($item['name']) ?></h3>
                                    <button onclick="removeItem('<?= $key ?>')" class="md:hidden text-[8px] uppercase tracking-widest font-bold text-red-500 mt-0.5 hover:underline transition-all">Remove</button>
                                </div>
                                <p class="text-accent text-[11px] md:text-sm font-bold mt-1">₱<?= number_format($item['price'], 2) ?></p>
                                <p class="text-[9px] md:text-[10px] uppercase tracking-widest opacity-50 mt-1 md:mt-2">Size: <span class="text-black dark:text-white"><?= $item['size'] ?></span></p>
                            </div>
                        </div>

                        <div class="md:col-span-6 flex justify-between items-center w-full mt-1 md:mt-0 px-1 md:px-0">
                            <div class="flex justify-start md:justify-center w-1/2">
                                <div class="flex items-center gap-2 md:gap-4 bg-black/[0.03] dark:bg-white/[0.03] p-1.5 md:p-2 rounded-lg md:rounded-xl border border-black/5 dark:border-white/5">
                                    <button class="qty-btn" onclick="updateQty('<?= $key ?>', -1)" <?= ($item['quantity'] <= 1) ? 'disabled' : '' ?>>-</button>
                                    <span class="font-bold text-[11px] md:text-sm w-4 md:w-5 text-center"><?= $item['quantity'] ?></span>
                                    <button class="qty-btn" onclick="updateQty('<?= $key ?>', 1)">+</button>
                                </div>
                            </div>

                            <div class="text-right flex flex-col items-end justify-center w-1/2">
                                <p class="font-bold text-[13px] md:text-lg">₱<?= number_format($item['price'] * $item['quantity'], 2) ?></p>
                                <button onclick="removeItem('<?= $key ?>')" class="hidden md:block text-[10px] uppercase tracking-widest font-bold text-red-500 mt-2 hover:underline transition-all">Remove</button>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>

                <div class="lg:col-span-4">
                    <div class="bg-black/[0.03] dark:bg-white/[0.03] rounded-[1.5rem] md:rounded-[2rem] p-5 md:p-8 border border-black/5 dark:border-white/5 sticky top-24 md:top-32">
                        <h2 class="text-2xl md:text-3xl mb-4 md:mb-6">Order Summary</h2>
                        <div class="space-y-3 md:space-y-4 mb-5 md:mb-8">
                            <div class="flex justify-between text-[11px] md:text-sm opacity-60">
                                <span>Subtotal</span>
                                <span>₱<?= number_format($subtotal, 2) ?></span>
                            </div>
                            <div class="flex justify-between text-[11px] md:text-sm opacity-60">
                                <span>Shipping</span>
                                <span class="text-[8px] md:text-[10px] uppercase font-bold text-green-500 tracking-widest">Calculated at checkout</span>
                            </div>
                            <div class="pt-3 md:pt-4 border-t border-black/5 dark:border-white/5 flex justify-between items-end">
                                <span class="text-lg md:text-2xl tracking-tight uppercase font-display">Estimated Total</span>
                                <span class="text-lg md:text-2xl font-bold text-accent">₱<?= number_format($subtotal, 2) ?></span>
                            </div>
                        </div>
                        <button onclick="window.location.href='checkout.php'" class="w-full py-3.5 md:py-5 bg-black dark:bg-accent text-white dark:text-black font-bold uppercase text-[10px] md:text-[11px] tracking-[0.2em] rounded-xl md:rounded-2xl hover:bg-opacity-90 active:scale-[0.98] transition-all shadow-xl">
                            Check Out
                        </button>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </main>

    <script>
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

        async function updateQty(key, delta) {
            try {
                const response = await fetch('add_to_cart.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: `action=update&key=${key}&delta=${delta}`
                });
                const data = await response.json();
                if (data.status === 'success') {
                    location.reload(); 
                } else {
                    alert(data.message);
                }
            } catch (error) {
                console.error('Error updating quantity:', error);
            }
        }

        async function removeItem(key) {
            if (confirm('Are you sure you want to remove this item?')) {
                try {
                    const response = await fetch('add_to_cart.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                        body: `action=remove&key=${key}`
                    });
                    const data = await response.json();
                    if (data.status === 'success') {
                        location.reload(); 
                    }
                } catch (error) {
                    console.error('Error removing item:', error);
                }
            }
        }
    </script>
</body>
</html>