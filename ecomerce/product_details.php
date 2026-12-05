<?php
session_start();
require_once('../config/db.php');

if (!isset($_GET['id'])) {
    header("Location: ../index.php");
    exit;
}

$id = mysqli_real_escape_string($conn, $_GET['id']);
$query = "SELECT * FROM products WHERE id = '$id'";
$result = mysqli_query($conn, $query);
$product = mysqli_fetch_assoc($result);

if (!$product) {
    echo "Product not found.";
    exit;
}

// Compute initial items in cart for navigation badge display vector
$initial_cart_count = 0;
if (isset($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $item) {
        $initial_cart_count += isset($item['quantity']) ? $item['quantity'] : 1;
    }
}

$imagePath = !empty($product['image_path']) ? "../" . $product['image_path'] : '../public/assets/img/placeholder.png';
$category = !empty($product['section']) ? $product['section'] : 'Premium Curation';
$page_title = htmlspecialchars($product['name']) . " ® HUSTLE FRIENDS";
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
                        "background-dark": "#0A0A0A",
                    },
                    fontFamily: {
                        display: ["Bebas Neue", "cursive"],
                        sub: ["Poppins", "sans-serif"],
                        body: ["Poppins", "sans-serif"],
                    },
                },
            },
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

        .text-stroke { -webkit-text-stroke: 1.5px rgba(0,0,0,0.5); color: transparent; }
        .dark .text-stroke { -webkit-text-stroke: 1.5px rgba(255,255,255,0.5); color: transparent; }

        /* Navbar States */
        .nav-at-top { @apply bg-transparent border-transparent; }
        .nav-scrolled { 
            @apply bg-white/70 dark:bg-black/60 backdrop-blur-lg 
                   border-b border-black/[0.03] dark:border-white/[0.05] shadow-sm; 
        }

        /* Cart Badge */
        #cartBadge {
            @apply absolute -top-1 -right-1 bg-red-600 text-white text-[10px] font-bold 
                   w-4 h-4 flex items-center justify-center rounded-full transition-transform duration-300;
        }

        ::-webkit-scrollbar { width: 6px; }
        ::-webkit-scrollbar-track { @apply bg-background-dark; }
        ::-webkit-scrollbar-thumb { @apply bg-accent; }

        /* BINAGO: Pinaliit pa ang size ng buttons sa mobile (45px) para siksik tingnan */
        .size-btn { 
            @apply border border-black/10 dark:border-white/10 bg-black/[0.03] dark:bg-white/[0.03]
                   min-w-[45px] min-h-[45px] sm:min-w-[65px] sm:min-h-[65px] flex items-center justify-center rounded-xl sm:rounded-2xl 
                   text-[10px] sm:text-[13px] font-bold transition-all duration-300 hover:border-accent hover:text-accent; 
        }
        .size-btn.active { @apply bg-black dark:bg-accent text-white dark:text-black border-transparent shadow-lg shadow-accent/20; }
        
        /* PREMIUM APPAREL OVERLAY LAYOUT MATRIX FOR SOLD OUT VARIANTS */
        .size-btn:disabled {
            @apply opacity-20 border-red-500/40 text-red-500 line-through cursor-not-allowed hover:border-red-500/40 hover:text-red-500 bg-red-500/[0.02] dark:bg-red-500/[0.01];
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
                <span id="cartBadge" class="<?= ($initial_cart_count > 0) ? '' : 'hidden' ?> absolute -top-1 -right-1 bg-red-600 text-white text-[10px] font-bold w-4 h-4 flex items-center justify-center rounded-full">
                    <?= $initial_cart_count ?>
                </span>
            </a>

            <a href="../auth/login.php" class="w-10 h-10 flex items-center justify-center hover:text-accent transition-all">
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

    <main class="max-w-[1400px] mx-auto px-4 sm:px-6 md:px-16 py-4 md:py-12">
        <a href="../sections/products.php" class="inline-flex items-center gap-2 sm:gap-3 text-[9px] sm:text-[10px] uppercase font-bold tracking-[0.3em] text-black/40 dark:text-white/30 hover:text-accent mb-4 md:mb-12 transition-all group">
            <div class="w-6 h-6 md:w-8 md:h-8 rounded-full border border-black/10 dark:border-white/10 flex items-center justify-center group-hover:bg-accent/5 transition-all">
                <i class='bx bx-left-arrow-alt text-lg md:text-xl'></i>
            </div>
            Back to Collection
        </a>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 lg:gap-20">
            <div class="lg:col-span-7">
                <div class="relative aspect-square md:aspect-auto bg-black/[0.03] dark:bg-white/[0.03] rounded-2xl md:rounded-[2.5rem] overflow-hidden lg:sticky lg:top-32 border border-black/5 dark:border-white/5">
                    <img src="<?= $imagePath ?>" alt="Product" class="absolute md:relative inset-0 w-full h-full md:h-auto md:min-h-[500px] object-cover hover:scale-105 transition-transform duration-700">
                </div>
            </div>

            <div class="lg:col-span-5 flex flex-col justify-center">
                <div class="mb-4 md:mb-10 text-center lg:text-left">
                    <span class="text-accent text-[9px] sm:text-[12px] font-bold uppercase tracking-[0.5em] block mb-2 sm:mb-4"><?= htmlspecialchars($category) ?></span>
                    <h1 class="text-3xl sm:text-5xl md:text-7xl xl:text-8xl font-display uppercase leading-[0.85] mb-2 md:mb-6 tracking-tight">
                        <?php 
                            $nameParts = explode(' ', $product['name'], 2);
                            echo $nameParts[0]; 
                            if(isset($nameParts[1])) echo ' <span class="italic text-stroke">' . $nameParts[1] . '</span>';
                        ?>
                    </h1>
                    <p class="text-xl sm:text-3xl font-medium tracking-tighter opacity-90">₱<?= number_format($product['price'], 2) ?></p>
                </div>

                <div class="mb-5 md:mb-12">
                    <div class="flex justify-between items-center mb-3 sm:mb-5 px-1">
                        <label class="text-[9px] sm:text-[10px] uppercase tracking-[0.2em] font-bold text-accent">Select Size</label>
                        <a href="#" class="text-[8px] sm:text-[9px] uppercase tracking-widest font-bold opacity-40 hover:opacity-100 underline underline-offset-4">Size Guide</a>
                    </div>
                    <div class="flex flex-wrap justify-center lg:justify-start gap-2 sm:gap-4">
                        <?php 
                        $sizes = explode(',', $product['sizes']);
                        $is_first_valid = true; 

                        foreach($sizes as $size): 
                            $rawSize = trim($size);
                            if(empty($rawSize)) continue;

                            $cleanSize = $rawSize;
                            $size_stock = 999; 

                            if (strpos($rawSize, ':') !== false) {
                                $parts = explode(':', $rawSize);
                                $cleanSize = trim($parts[0]);
                                $size_stock = (int)trim($parts[1]);
                            }

                            $is_disabled = ($size_stock <= 0) ? 'disabled' : '';
                            $active_class = '';
                            
                            if ($size_stock > 0 && $is_first_valid) {
                                $active_class = 'active';
                                $is_first_valid = false;
                            }
                        ?>
                            <button class="size-btn <?= $active_class ?>" <?= $is_disabled ?>>
                                <?= htmlspecialchars($cleanSize) ?>
                            </button>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="space-y-2 sm:space-y-4">
                    <?php if (intval($product['stock']) <= 0): ?>
                        <button disabled class="w-full py-3 sm:py-5 bg-red-600/20 text-red-500 font-bold uppercase text-[10px] sm:text-[11px] tracking-[0.2em] rounded-xl sm:rounded-2xl border border-red-500/30 cursor-not-allowed">
                            SOLD OUT FROM WAREHOUSE
                        </button>
                    <?php else: ?>
                        <button id="buyItNowBtn" class="w-full py-3 sm:py-5 bg-black dark:bg-accent text-white dark:text-black font-bold uppercase text-[10px] sm:text-[11px] tracking-[0.2em] rounded-xl sm:rounded-2xl hover:opacity-90 transition-all duration-500 shadow-xl active:scale-[0.97]">
                            Buy it now
                        </button>
                        <button id="addToCartBtn" class="w-full py-3 sm:py-5 bg-transparent border border-black/10 dark:border-white/10 font-bold uppercase text-[10px] sm:text-[11px] tracking-[0.2em] rounded-xl sm:rounded-2xl hover:border-accent hover:text-accent transition-all duration-500">
                            Add to Cart
                        </button>
                    <?php endif; ?>
                </div>

                <div class="mt-5 md:mt-12 grid grid-cols-2 gap-3 sm:gap-6 border-t border-black/5 dark:border-white/5 pt-4 sm:pt-8">
                    <div class="flex items-center gap-2 sm:gap-4 justify-center lg:justify-start">
                        <i class='bx bx-package text-lg sm:text-2xl opacity-30'></i>
                        <p class="text-[7px] sm:text-[9px] uppercase font-bold leading-tight opacity-50 tracking-[0.2em]">Inspected<br>Packaging</p>
                    </div>
                    <div class="flex items-center gap-2 sm:gap-4 justify-center lg:justify-start">
                        <i class='bx bx-check-shield text-lg sm:text-2xl opacity-30'></i>
                        <p class="text-[7px] sm:text-[9px] uppercase font-bold leading-tight opacity-50 tracking-[0.2em]">Original<br>Hustle Gear</p>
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

        window.addEventListener('scroll', () => {
            const nav = document.getElementById('mainNav');
            if (window.scrollY > 30) {
                nav.classList.add('nav-scrolled');
                nav.classList.remove('nav-at-top');
            } else {
                nav.classList.add('nav-at-top');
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

        const sizeBtns = document.querySelectorAll('.size-btn:not([disabled])');
        sizeBtns.forEach(btn => {
            btn.addEventListener('click', () => {
                sizeBtns.forEach(b => b.classList.remove('active'));
                btn.classList.add('active');
            });
        });

        function submitToCart(selectedSize, callback) {
            const formData = new FormData();
            formData.append('product_id', "<?= $id ?>");
            formData.append('size', selectedSize);

            fetch('add_to_cart.php', { method: 'POST', body: formData })
                .then(res => res.json())
                .then(data => {
                    const theme = getSwalTheme();
                    if(data.status === 'success') {
                        const badge = document.getElementById('cartBadge');
                        badge.innerText = data.cart_count;
                        badge.classList.remove('hidden');
                        badge.classList.add('scale-125');
                        setTimeout(() => badge.classList.remove('scale-125'), 200);
                        if(callback) callback(theme);
                    } else {
                        Swal.fire({
                            title: '<span class="font-display text-2xl tracking-wider text-red-500">WAREHOUSE RESTRICTION</span>',
                            html: `<p class="text-xs font-semibold opacity-70 leading-relaxed mt-2">${data.message}</p>`,
                            icon: 'error',
                            confirmButtonText: 'ACKNOWLEDGE',
                            confirmButtonColor: '#C6A664',
                            ...theme
                        });
                    }
                })
                .catch(err => console.error('Cart communication breakdown:', err));
        }

        document.getElementById('addToCartBtn')?.addEventListener('click', function() {
            const activeSizeBtn = document.querySelector('.size-btn.active');
            if (!activeSizeBtn) {
                const theme = getSwalTheme();
                Swal.fire({
                    title: '<span class="font-display text-2xl tracking-wider">VARIANT SELECTION</span>',
                    html: '<p class="text-xs font-semibold opacity-70 mt-2">Please choose your sizing selection before adding items to tray.</p>',
                    icon: 'warning',
                    confirmButtonText: 'PROCEED',
                    confirmButtonColor: '#C6A664',
                    ...theme
                });
                return;
            }
            const selectedSize = activeSizeBtn.innerText.trim();
            submitToCart(selectedSize, function(theme) {
                Swal.fire({
                    title: '<span class="font-display text-2xl tracking-wider text-accent">ADDED TO BAG</span>',
                    html: '<p class="text-xs font-semibold opacity-70 mt-2">Premium custom piece successfully secured inside your item tray.</p>',
                    icon: 'success',
                    confirmButtonText: 'CONTINUE SHOPPING',
                    confirmButtonColor: '#C6A664',
                    ...theme
                });
            });
        });

        document.getElementById('buyItNowBtn')?.addEventListener('click', function() {
            const activeSizeBtn = document.querySelector('.size-btn.active');
            if (!activeSizeBtn) {
                const theme = getSwalTheme();
                Swal.fire({
                    title: '<span class="font-display text-2xl tracking-wider">VARIANT SELECTION</span>',
                    html: '<p class="text-xs font-semibold opacity-70 mt-2">Please choose your sizing selection before redirecting to checkout page.</p>',
                    icon: 'warning',
                    confirmButtonText: 'PROCEED',
                    confirmButtonColor: '#C6A664',
                    ...theme
                });
                return;
            }
            const selectedSize = activeSizeBtn.innerText.trim();
            submitToCart(selectedSize, function() {
                window.location.href = 'checkout.php';
            });
        });
    </script>
</body>
</html>