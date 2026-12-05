<nav id="mainNav" class="fixed top-0 w-full z-50 transition-all duration-500 nav-at-top">
    <div class="max-w-[1600px] mx-auto px-4 md:px-16 h-20 md:h-24 flex items-center justify-between relative">
        
        <div class="flex-1 flex items-center gap-2 md:gap-4">
            <div class="lg:hidden flex items-center gap-1">
                <button onclick="toggleMenu()" class="w-10 h-10 flex items-center justify-center material-symbols-outlined text-2xl hover:text-accent transition-colors">menu</button>
                <button onclick="toggleDarkMode()" class="w-10 h-10 rounded-full flex items-center justify-center hover:text-accent transition-all group">
                    <i class='bx bx-moon text-xl dark:hidden'></i>
                    <i class='bx bx-sun text-xl hidden dark:block'></i>
                </button>
            </div>
            
            <a href="index.php" class="hidden lg:block group">
                <img src="public/assets/img/HustleLogoBlack.png" alt="Hustle Friends" 
                     class="h-10 w-auto object-contain group-hover:scale-105 transition-transform duration-500 dark:invert">
            </a>
        </div>

        <div class="flex items-center justify-center">
            <div class="hidden lg:flex items-center space-x-8">
                <a href="index.php" class="nav-link text-accent text-[11px] font-bold uppercase tracking-[0.2em]">home</a>
                <a href="sections/products.php" class="nav-link hover:text-accent text-[11px] font-bold uppercase tracking-[0.2em] transition-colors">Shop</a>
                <a href="index.php#barber" class="nav-link hover:text-accent text-[11px] font-bold uppercase tracking-[0.2em] transition-colors">Barber</a>
                <a href="index.php#coffee" class="nav-link hover:text-accent text-[11px] font-bold uppercase tracking-[0.2em] transition-colors">Coffee</a>
                <a href="index.php#contact" class="nav-link hover:text-accent text-[11px] font-bold uppercase tracking-[0.2em] transition-colors">Contact</a>
            </div>
            
            <a href="index.php" class="lg:hidden absolute left-1/2 -translate-x-1/2">
                <img src="public/assets/img/HustleLogoBlack.png" alt="Hustle Friends" class="h-7 w-auto object-contain dark:invert">
            </a>
        </div>

        <div class="flex-1 flex items-center justify-end space-x-1 md:space-x-4">
            <button onclick="toggleDarkMode()" 
                    class="hidden lg:flex w-10 h-10 rounded-full border border-black/10 dark:border-white/10 items-center justify-center hover:border-accent hover:text-accent transition-all group">
                <i class='bx bx-moon text-xl dark:hidden group-hover:scale-110'></i>
                <i class='bx bx-sun text-xl hidden dark:block group-hover:rotate-90'></i>
            </button>

            <a href="ecomerce/cart.php" class="relative w-10 h-10 flex items-center justify-center hover:text-accent transition-colors">
                <span class="material-symbols-outlined text-[22px] md:text-[24px]">shopping_bag</span>
                <span id="cartBadge" class="<?= ($initial_cart_count > 0) ? '' : 'hidden' ?>">
                    <?= $initial_cart_count ?>
                </span>
            </a>

            <a href="auth/login.php" class="w-10 h-10 flex items-center justify-center hover:text-accent transition-all transform hover:scale-110">
                <i class="bx bx-user text-xl md:text-2xl"></i>
            </a>
        </div>
    </div>
</nav>