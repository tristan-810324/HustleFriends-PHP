<?php
session_start(); // Dagdag para mabasa ang cart items
require_once('../config/db.php'); 

// 1. Kunin lahat ng UNIQUE sections
$section_query = "SELECT DISTINCT section FROM products WHERE section IS NOT NULL AND section != '' ORDER BY section ASC";
$sections_result = mysqli_query($conn, $section_query);

// 2. Kunin lahat ng UNIQUE types per section
$type_query = "SELECT DISTINCT section, type FROM products WHERE type IS NOT NULL AND type != ''";
$types_result = mysqli_query($conn, $type_query);
$sub_categories = [];
while($t_row = mysqli_fetch_assoc($types_result)) {
    $sub_categories[$t_row['section']][] = $t_row['type'];
}

// 3. Kunin lahat ng products at i-group sila
$query = "SELECT * FROM products ORDER BY section ASC, type ASC, id DESC";
$result = mysqli_query($conn, $query);

$grouped_products = [];
while($product = mysqli_fetch_assoc($result)) {
    $s = $product['section'];
    $t = $product['type'] ?: 'Other';
    $grouped_products[$s][$t][] = $product;
}

// PARA SA CART BADGE COUNT
$initial_cart_count = 0;
if (isset($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $item) {
        $initial_cart_count += $item['quantity'];
    }
}

$page_title = "HUSTLE FRIENDS ® – Collections";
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
            html { @apply bg-background-light dark:bg-background-dark; }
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

        ::-webkit-scrollbar { width: 6px; }
        ::-webkit-scrollbar-track { @apply bg-background-dark; }
        ::-webkit-scrollbar-thumb { @apply bg-accent; }

        .nav-at-top { @apply bg-transparent text-black dark:text-white border-transparent; }
        .nav-scrolled { 
            @apply bg-white/70 dark:bg-black/60 backdrop-blur-lg 
                   border-b border-black/[0.03] dark:border-white/[0.05] 
                   text-black dark:text-white; 
        }

        .dropdown-content {
            @apply absolute right-0 mt-2 w-56 origin-top-right rounded-2xl bg-white dark:bg-[#151515] 
                   shadow-2xl ring-1 ring-black/5 dark:ring-white/5 focus:outline-none z-50 
                   opacity-0 scale-95 pointer-events-none transition-all duration-300;
        }
        .dropdown-content.show { @apply opacity-100 scale-100 pointer-events-auto; }
        
        .dropdown-item {
            @apply block px-6 py-4 text-[10px] font-bold uppercase tracking-widest text-black/60 
                   dark:text-white/40 hover:bg-black/5 dark:hover:bg-white/5 hover:text-accent transition-all;
        }

        /* CUSTOM BADGE STYLE PARA MAGKASING-TULAD SILA */
        #cartBadge {
            @apply absolute -top-1 -right-1 bg-red-600 text-white text-[10px] font-bold 
                   w-4 h-4 flex items-center justify-center rounded-full;
        }
    </style>
</head>

<body class="pt-24">

    <nav id="mainNav" class="fixed top-0 w-full z-50 transition-all duration-500 nav-at-top">
        <div class="max-w-[1600px] mx-auto px-4 md:px-16 h-20 md:h-24 flex items-center justify-between relative">
            <div class="flex-1 flex items-center gap-2 md:gap-4">
                <button onclick="toggleMenu()" class="lg:hidden w-10 h-10 flex items-center justify-center material-symbols-outlined text-2xl hover:text-accent transition-colors">menu</button>
                <a href="../index.php" class="hidden lg:block group">
                    <img src="../public/assets/img/HustleLogoBlack.png" alt="Hustle Friends" 
                         class="h-16 w-auto object-contain group-hover:scale-105 transition-transform duration-500 dark:invert">
                </a>
            </div>

            <div class="flex items-center justify-center">
                <div class="hidden lg:flex items-center space-x-8">
                    <a href="../index.php" class="nav-link text-[11px] font-bold uppercase tracking-[0.2em]">home</a>
                    <a href="#" class="nav-link text-accent text-[11px] font-bold uppercase tracking-[0.2em]">Shop</a>
                    <a href="../index.php#barber" class="nav-link hover:text-accent text-[11px] font-bold uppercase tracking-[0.2em] transition-colors">Barber</a>
                    <a href="../index.php#coffee" class="nav-link hover:text-accent text-[11px] font-bold uppercase tracking-[0.2em] transition-colors">Coffee</a>
                </div>
                <a href="../index.php" class="lg:hidden absolute left-1/2 -translate-x-1/2">
                    <img src="../public/assets/img/HustleLogoBlack.png" alt="Hustle" class="h-10 w-auto object-contain dark:invert">
                </a>
            </div>

            <div class="flex-1 flex items-center justify-end space-x-1 md:space-x-4">
                <button onclick="toggleDarkMode()" 
                        class="hidden lg:flex w-10 h-10 rounded-full border border-black/10 dark:border-white/10 items-center justify-center hover:border-accent hover:text-accent transition-all group">
                    <i class='bx bx-moon text-xl dark:hidden'></i>
                    <i class='bx bx-sun text-xl hidden dark:block'></i>
                </button>
                
                <a href="../ecomerce/cart.php" class="relative w-10 h-10 flex items-center justify-center hover:text-accent transition-colors">
                    <span class="material-symbols-outlined text-[24px]">shopping_bag</span>
                    <span id="cartBadge" class="<?= ($initial_cart_count > 0) ? '' : 'hidden' ?>">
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
                    <a href="../index.php" class="text-3xl font-display uppercase tracking-widest hover:text-accent transition-colors">Home</a>
                    <a href="#" class="text-3xl font-display uppercase tracking-widest text-accent">Shop</a>
                    <a href="../index.php#barber" class="text-3xl font-display uppercase tracking-widest hover:text-accent transition-colors">Barber</a>
                    <a href="../index.php#coffee" class="text-3xl font-display uppercase tracking-widest hover:text-accent transition-colors">Coffee</a>
                </nav>
                <div class="mt-auto pt-10 border-t border-black/10 dark:border-white/10 flex flex-col gap-4">
                    <button onclick="toggleDarkMode(); toggleMenu();" class="flex items-center gap-2 text-sm font-bold uppercase tracking-widest opacity-60">
                        <i class='bx bx-moon dark:hidden'></i>
                        <i class='bx bx-sun hidden dark:block'></i>
                        Switch Theme
                    </button>
                </div>
            </div>
        </div>
    </div>

    <section class="py-8 sm:py-12 md:py-20">
        <div class="max-w-[1400px] mx-auto px-4 sm:px-6 md:px-16">
            
            <div class="flex flex-col md:flex-row items-center md:items-end justify-between mb-10 sm:mb-16 gap-6 sm:gap-8 border-b border-black/5 dark:border-white/5 pb-10 sm:pb-16 text-center md:text-left">
                <div class="space-y-2 sm:space-y-4 w-full md:w-auto">
                    <span class="text-accent font-bold uppercase tracking-[0.4em] text-[8px] sm:text-[10px] block">Premium Curation</span>
                    <h1 id="catHeader" class="text-4xl sm:text-6xl md:text-8xl leading-none tracking-tighter">All Items</h1>
                </div>
                
                <div class="relative inline-block text-left w-full md:w-auto">
                    <button onclick="toggleDropdown('mainDropdown')" class="w-full md:w-auto flex items-center justify-between md:justify-start gap-4 border border-black/10 dark:border-white/10 px-6 sm:px-8 py-3 sm:py-4 rounded-full font-bold uppercase tracking-[0.2em] text-[9px] sm:text-[10px] hover:border-accent transition-all group">
                        <span id="selectedMain">Browse Categories</span>
                        <i class='bx bx-chevron-down text-lg group-hover:text-accent'></i>
                    </button>
                    <div id="mainDropdown" class="dropdown-content left-0 md:right-0 md:left-auto w-full md:w-56">
                        <div class="py-2">
                            <a href="javascript:void(0)" onclick="filterMain('all', 'All Items')" class="dropdown-item active main-opt">All Items</a>
                            <?php mysqli_data_seek($sections_result, 0); while($row = mysqli_fetch_assoc($sections_result)): ?>
                                <a href="javascript:void(0)" onclick="filterMain('<?= $row['section'] ?>', '<?= $row['section'] ?>')" class="dropdown-item main-opt"><?= $row['section'] ?></a>
                            <?php endwhile; ?>
                        </div>
                    </div>
                </div>
            </div>

            <div id="subCategoryBar" class="hidden mb-8 sm:mb-12 flex justify-center md:justify-end">
                <div class="relative inline-block text-left w-full md:w-auto">
                    <button onclick="toggleDropdown('typeDropdown')" class="w-full md:w-auto flex items-center justify-center md:justify-start gap-2 opacity-60 hover:opacity-100 transition-opacity font-bold uppercase tracking-[0.2em] text-[9px] sm:text-[10px]">
                        <span id="selectedType">Filter by Type</span>
                        <i class='bx bx-filter-alt text-accent'></i>
                    </button>
                    <div id="typeDropdown" class="dropdown-content left-0 md:right-0 md:left-auto w-full md:w-56">
                        <div id="subCategoryContainer" class="py-2"></div>
                    </div>
                </div>
            </div>

            <div id="masterProductContainer">
                <?php foreach($grouped_products as $sectionName => $types): ?>
                    <div class="section-group" data-section-name="<?= $sectionName ?>">
                        <?php foreach($types as $typeName => $products): ?>
                            <div class="type-group mb-12 sm:mb-20" data-type-name="<?= $typeName ?>">
                                <h2 class="text-2xl sm:text-3xl lg:text-4xl mb-6 sm:mb-10 border-l-4 border-accent pl-4 sm:pl-6"><?= htmlspecialchars($typeName) ?></h2>
                                
                                <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5 gap-3 sm:gap-6 lg:gap-8">
                                    <?php foreach($products as $product): 
                                        $imagePath = !empty($product['image_path']) ? '../' . $product['image_path'] : '../public/assets/img/placeholder.png';
                                    ?>
                                        <div class="product-item group cursor-pointer relative flex flex-col">
                                            <a href="../ecomerce/product_details.php?id=<?= $product['id'] ?>" class="absolute inset-0 z-20"></a>
                                            
                                            <div class="relative aspect-square sm:aspect-[4/5] overflow-hidden bg-black/5 dark:bg-white/5 mb-3 sm:mb-5 rounded-xl sm:rounded-2xl border border-black/5 dark:border-white/5 flex-shrink-0">
                                                <img src="<?= $imagePath ?>" class="w-full h-full object-cover transition-transform duration-1000 group-hover:scale-105">
                                                <div class="absolute top-2 left-2 sm:top-4 sm:left-4 bg-black text-white text-[6px] sm:text-[8px] font-bold px-1.5 sm:px-2 py-0.5 sm:py-1 uppercase tracking-widest">New Drop</div>
                                            </div>
                                            
                                            <div class="px-1 flex-grow flex flex-col justify-start">
                                                <p class="text-[8px] sm:text-[10px] text-black/40 dark:text-white/30 uppercase tracking-[0.1em] font-bold mb-0.5 sm:mb-1 line-clamp-1">
                                                    <?= htmlspecialchars($sectionName) ?> / <?= htmlspecialchars($typeName) ?>
                                                </p>
                                                <h3 class="text-[12px] sm:text-[16px] font-sub font-bold uppercase tracking-tight group-hover:text-accent transition-colors leading-snug line-clamp-2">
                                                    <?= htmlspecialchars($product['name']) ?>
                                                </h3>
                                                <p class="font-bold text-[11px] sm:text-[14px] text-black/70 dark:text-white/70 mt-1 sm:mt-1.5">₱<?= number_format($product['price'], 2) ?></p>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                                
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <div class="py-8 sm:py-12 border-t border-black/5 dark:border-white/5 text-center">
        <p class="text-[8px] sm:text-[9px] text-black/20 dark:text-white/10 uppercase tracking-[0.4em]">Hustle Friends Co. ® 2026</p>
    </div>

    <script>
        const subData = <?= json_encode($sub_categories) ?>;
        const mobileMenu = document.getElementById('mobileMenu');
        const menuContent = document.getElementById('menuContent');

        function toggleMenu() {
            mobileMenu.classList.toggle('invisible');
            mobileMenu.classList.toggle('opacity-0');
            menuContent.classList.toggle('-translate-x-full');
            document.body.classList.toggle('overflow-hidden');
        }

        function toggleDropdown(id) {
            const dropdown = document.getElementById(id);
            const isShowing = dropdown.classList.contains('show');
            document.querySelectorAll('.dropdown-content').forEach(d => d.classList.remove('show'));
            if (!isShowing) dropdown.classList.add('show');
        }

        window.onclick = function(event) {
            if (!event.target.closest('.relative')) {
                document.querySelectorAll('.dropdown-content').forEach(d => d.classList.remove('show'));
            }
        }

        function filterMain(section, label) {
            document.getElementById('selectedMain').innerText = label;
            document.getElementById('catHeader').innerText = label;
            document.getElementById('mainDropdown').classList.remove('show');
            
            const subBar = document.getElementById('subCategoryBar');
            const subContainer = document.getElementById('subCategoryContainer');
            
            if(section !== 'all' && subData[section]) {
                subBar.classList.remove('hidden');
                document.getElementById('selectedType').innerText = 'Filter by Type';
                subContainer.innerHTML = `<a href="javascript:void(0)" onclick="filterType('all', 'All ${section}')" class="dropdown-item">All ${section}</a>`;
                subData[section].forEach(type => {
                    subContainer.innerHTML += `<a href="javascript:void(0)" onclick="filterType('${type}', '${type}')" class="dropdown-item">${type}</a>`;
                });
            } else {
                subBar.classList.add('hidden');
            }

            document.querySelectorAll('.section-group').forEach(group => {
                if(section === 'all' || group.getAttribute('data-section-name') === section) {
                    group.style.display = 'block';
                    group.querySelectorAll('.type-group').forEach(tg => tg.style.display = 'block');
                } else {
                    group.style.display = 'none';
                }
            });
        }

        function filterType(type, label) {
            document.getElementById('selectedType').innerText = label;
            document.getElementById('typeDropdown').classList.remove('show');
            document.querySelectorAll('.type-group').forEach(group => {
                if(type === 'all' || group.getAttribute('data-type-name') === type) {
                    group.style.display = 'block';
                } else {
                    group.style.display = 'none';
                }
            });
        }

        window.addEventListener('scroll', () => {
            const nav = document.getElementById('mainNav');
            if (window.scrollY > 50) {
                nav.classList.add('nav-scrolled');
                nav.classList.remove('nav-at-top');
            } else {
                nav.classList.remove('nav-scrolled');
                nav.classList.add('nav-at-top');
            }
        });

        function toggleDarkMode() {
            if (document.documentElement.classList.contains('dark')) {
                document.documentElement.classList.remove('dark');
                localStorage.setItem('color-theme', 'light');
            } else {
                document.documentElement.classList.add('dark');
                localStorage.setItem('color-theme', 'dark');
            }
        }
    </script>
</body>
</html>