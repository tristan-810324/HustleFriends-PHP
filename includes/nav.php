<nav id="mainNav" class="nav-at-top fixed left-1/2 top-4 z-50 w-[calc(100%-2rem)] max-w-[1280px] -translate-x-1/2 rounded-[20px] border border-white/[0.08] bg-black/80 text-white shadow-2xl shadow-black/20 backdrop-blur-xl transition-all duration-300">
    <div class="mx-auto grid h-[68px] grid-cols-[1fr_auto_1fr] items-center gap-2 px-4 sm:px-6 lg:h-[76px] lg:px-7">
        <div class="flex items-center gap-2">
            <button id="menuToggle" type="button" aria-label="Open navigation menu" aria-controls="mobileMenu" aria-expanded="false" class="inline-flex h-10 w-10 items-center justify-center rounded-full text-white/75 transition-colors hover:bg-white/[0.08] hover:text-white focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#C2AA72] lg:hidden">
                <span class="material-symbols-outlined text-[22px]">menu</span>
            </button>

            <a href="#home" aria-label="Hustle Friends home" class="hidden items-center lg:flex">
                <img src="public/assets/img/HustleLogoBlack.png" alt="Hustle Friends" class="h-9 w-auto object-contain brightness-0 invert">
            </a>
        </div>

        <a href="#home" aria-label="Hustle Friends home" class="flex items-center justify-center lg:hidden">
            <img src="public/assets/img/HustleLogoBlack.png" alt="Hustle Friends" class="h-7 w-auto object-contain brightness-0 invert">
        </a>

        <div class="hidden items-center justify-center gap-1 rounded-full border border-white/[0.05] bg-white/[0.035] p-1 lg:flex">
            <a href="#home" data-section-link="home" class="nav-section-link">Home</a>
            <a href="#shop" data-section-link="shop" class="nav-section-link">Products</a>
            <a href="#barber" data-section-link="barber" class="nav-section-link">Barber</a>
            <a href="#coffee" data-section-link="coffee" class="nav-section-link">Coffee</a>
            <a href="#contact" data-section-link="contact" class="nav-section-link">Contact</a>
        </div>

        <div class="flex items-center justify-end gap-2 sm:gap-3">
            <a href="auth/login.php" class="inline-flex min-h-10 items-center justify-center gap-2 rounded-full border border-[#D1B66F]/70 bg-[#BCA568] px-3.5 text-[9px] font-bold uppercase tracking-[0.08em] text-[#171611] shadow-sm transition-colors hover:border-[#D8C080] hover:bg-[#C5AE72] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#D2BD83] sm:px-5 sm:text-[10px]">
                <i class="bx bx-user text-base"></i>
                <span>Login / Register</span>
            </a>
        </div>
    </div>
</nav>

<div id="mobileMenu" class="invisible fixed inset-0 z-[60] opacity-0 transition-opacity duration-300 lg:hidden" aria-hidden="true">
    <button type="button" aria-label="Close navigation menu" onclick="toggleMenu()" class="absolute inset-0 h-full w-full bg-black/35 backdrop-blur-[2px]"></button>

    <aside id="menuContent" class="absolute inset-y-0 left-0 flex w-[min(84vw,340px)] -translate-x-full flex-col bg-[#141413] px-6 pb-6 pt-5 text-[#F3F1EB] shadow-2xl transition-transform duration-300" aria-label="Mobile navigation">
        <div class="flex items-center justify-between border-b border-white/[0.08] pb-5">
            <a href="#home" aria-label="Hustle Friends home">
                <img src="public/assets/img/HustleLogoBlack.png" alt="Hustle Friends" class="h-8 w-auto object-contain brightness-0 invert">
            </a>
            <button type="button" aria-label="Close navigation menu" onclick="toggleMenu()" class="flex h-10 w-10 items-center justify-center rounded-full text-white/70 transition-colors hover:bg-white/[0.08] hover:text-white">
                <span class="material-symbols-outlined text-xl">close</span>
            </button>
        </div>

        <div class="mt-8 flex flex-col">
            <a href="#home" data-section-link="home" onclick="toggleMenu()" class="mobile-section-link">Home</a>
            <a href="#shop" data-section-link="shop" onclick="toggleMenu()" class="mobile-section-link">Products</a>
            <a href="#barber" data-section-link="barber" onclick="toggleMenu()" class="mobile-section-link">Barber</a>
            <a href="#coffee" data-section-link="coffee" onclick="toggleMenu()" class="mobile-section-link">Coffee</a>
            <a href="#contact" data-section-link="contact" onclick="toggleMenu()" class="mobile-section-link">Contact</a>
        </div>

        <div class="mt-auto flex items-center justify-between border-t border-white/[0.08] pt-5">
            <button type="button" onclick="toggleDarkMode()" class="inline-flex items-center gap-2 text-[10px] font-semibold uppercase tracking-widest text-white/65 transition-colors hover:text-white">
                <i class="bx bx-moon text-lg dark:hidden"></i>
                <i class="bx bx-sun hidden text-lg dark:inline-block"></i>
                Theme
            </button>
            <span class="text-[8px] font-medium uppercase tracking-[0.2em] text-white/40">Wear · Cut · Brew</span>
        </div>
    </aside>
</div>
