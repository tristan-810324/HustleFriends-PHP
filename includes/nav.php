<nav id="mainNav" data-mode="dark" data-scrolled="false" class="fixed left-1/2 top-3 z-50 w-[calc(100%-1.5rem)] max-w-[1280px] -translate-x-1/2 rounded-[20px] backdrop-blur-xl transition-[box-shadow,background-color,border-color,color] duration-300 sm:top-4 sm:w-[calc(100%-2rem)]">
    <div class="mx-auto grid h-[62px] grid-cols-[1fr_auto_1fr] items-center gap-2 px-2.5 sm:h-[68px] sm:px-4 lg:h-[72px] lg:px-6">

        <div class="flex items-center gap-1 sm:gap-2">
            <button id="menuToggle" type="button" aria-label="Open navigation menu" aria-controls="mobileMenu" aria-expanded="false" class="nav-icon-btn inline-flex h-10 w-10 items-center justify-center rounded-full transition-colors focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#C2AA72] lg:hidden">
                <span class="material-symbols-outlined text-[22px]">menu</span>
            </button>

            <a href="#home" aria-label="Hustle Friends home" class="hidden items-center lg:flex">
                <img src="public/assets/img/HustleLogoBlack.png" alt="Hustle Friends" class="nav-logo h-12 w-auto object-contain">
            </a>
        </div>

        <a href="#home" aria-label="Hustle Friends home" class="flex items-center justify-center lg:hidden">
            <img src="public/assets/img/HustleLogoBlack.png" alt="Hustle Friends" class="nav-logo h-9 w-auto object-contain sm:h-11">
        </a>

        <div class="nav-pill hidden items-center justify-center gap-1 rounded-full border p-1 lg:flex">
            <a href="#home" data-section-link="home" class="nav-section-link">Home</a>
            <a href="#shop" data-section-link="shop" class="nav-section-link">Products</a>
            <a href="#barber" data-section-link="barber" class="nav-section-link">Barber</a>
            <a href="#coffee" data-section-link="coffee" class="nav-section-link">Coffee</a>
            <a href="#contact" data-section-link="contact" class="nav-section-link">Contact</a>
        </div>

        <div class="flex items-center justify-end gap-1 sm:gap-2">
            <button type="button" onclick="toggleDarkMode()" aria-label="Switch between light and dark theme" title="Switch theme" class="nav-icon-btn inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-full transition-colors focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#C2AA72]">
                <span class="material-symbols-outlined nav-theme-moon text-[20px]">dark_mode</span>
                <span class="material-symbols-outlined nav-theme-sun text-[20px]">light_mode</span>
            </button>

            <a href="auth/login.php" aria-label="Login / Register" class="inline-flex h-10 min-w-10 shrink-0 items-center justify-center gap-2 whitespace-nowrap rounded-full border border-[#D1B66F]/70 bg-[#BCA568] px-2.5 text-[10px] font-bold uppercase tracking-[0.08em] text-[#171611] shadow-sm transition-colors hover:border-[#D8C080] hover:bg-[#C5AE72] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#D2BD83] sm:px-5">
                <i class="bx bx-user text-lg"></i>
                <span class="hidden sm:inline">Login / Register</span>
            </a>
        </div>
    </div>
</nav>

<div id="mobileMenu" class="invisible fixed inset-0 z-[60] opacity-0 transition-opacity duration-300 lg:hidden" aria-hidden="true">
    <button type="button" aria-label="Close navigation menu" onclick="toggleMenu()" class="absolute inset-0 h-full w-full bg-black/40 backdrop-blur-[2px]"></button>

    <aside id="menuContent" class="absolute inset-y-0 left-0 flex h-dvh w-[min(86vw,340px)] -translate-x-full flex-col overflow-y-auto border-r border-black/[0.06] bg-white px-6 pb-[max(1.5rem,env(safe-area-inset-bottom))] pt-[max(1.25rem,env(safe-area-inset-top))] text-black shadow-2xl transition-transform duration-300 dark:border-white/[0.08] dark:bg-black dark:text-white" aria-label="Mobile navigation">
        <div class="flex items-center justify-between border-b border-black/[0.08] pb-5 dark:border-white/[0.08]">
            <a href="#home" aria-label="Hustle Friends home" onclick="toggleMenu()">
                <img src="public/assets/img/HustleLogoBlack.png" alt="Hustle Friends" class="h-11 w-auto object-contain brightness-0 dark:invert">
            </a>
            <button type="button" aria-label="Close navigation menu" onclick="toggleMenu()" class="flex h-10 w-10 items-center justify-center rounded-full text-black/60 transition-colors hover:bg-black/[0.06] hover:text-black dark:text-white/70 dark:hover:bg-white/[0.08] dark:hover:text-white">
                <span class="material-symbols-outlined text-xl">close</span>
            </button>
        </div>

        <p class="mt-6 text-[10px] font-bold uppercase tracking-[0.22em] text-black/40 dark:text-white/40">Menu</p>
        <nav class="mt-2 flex flex-col" aria-label="Sections">
            <a href="#home" data-section-link="home" onclick="toggleMenu()" class="mobile-section-link">Home <span class="mobile-index">01</span></a>
            <a href="#shop" data-section-link="shop" onclick="toggleMenu()" class="mobile-section-link">Products <span class="mobile-index">02</span></a>
            <a href="#barber" data-section-link="barber" onclick="toggleMenu()" class="mobile-section-link">Barber <span class="mobile-index">03</span></a>
            <a href="#coffee" data-section-link="coffee" onclick="toggleMenu()" class="mobile-section-link">Coffee <span class="mobile-index">04</span></a>
            <a href="#contact" data-section-link="contact" onclick="toggleMenu()" class="mobile-section-link">Contact <span class="mobile-index">05</span></a>
        </nav>

        <div class="mt-auto space-y-5 border-t border-black/[0.08] pt-6 dark:border-white/[0.08]">
            <div class="flex items-center justify-between gap-3">
                <span class="text-[10px] font-bold uppercase tracking-[0.22em] text-black/50 dark:text-white/50">Theme</span>
                <div class="theme-switch" role="group" aria-label="Choose theme">
                    <button type="button" data-theme-set="light" onclick="setTheme('light')" aria-pressed="false" class="theme-switch-btn">Light</button>
                    <button type="button" data-theme-set="dark" onclick="setTheme('dark')" aria-pressed="false" class="theme-switch-btn">Dark</button>
                </div>
            </div>

            <a href="auth/login.php" class="inline-flex h-12 w-full items-center justify-center gap-2 rounded-full border border-[#D1B66F]/70 bg-[#BCA568] text-[11px] font-bold uppercase tracking-[0.12em] text-[#171611] shadow-sm transition-colors hover:bg-[#C5AE72]">
                <i class="bx bx-user text-lg"></i>
                Login / Register
            </a>

            <p class="text-center text-[9px] font-medium uppercase tracking-[0.25em] text-black/40 dark:text-white/40">Wear · Cut · Brew</p>
        </div>
    </aside>
</div>
