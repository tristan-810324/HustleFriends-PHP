<header id="home" class="relative isolate flex min-h-[100dvh] w-full items-center overflow-hidden bg-[#050505] selection:bg-accent selection:text-white">

    <!-- Background: cinematic image, always dark (hero stays dark in both themes) -->
    <div class="absolute inset-0 -z-10">
        <img alt="Hustle Friends aesthetic" class="h-full w-full scale-105 object-cover object-center opacity-40 motion-safe:animate-[pulse_20s_ease-in-out_infinite_alternate]" src="public/assets/img/background.png" />
        <div class="absolute inset-0 bg-[radial-gradient(circle_at_center,transparent_0%,#050505_100%)] opacity-90"></div>
        <div class="absolute inset-0 bg-gradient-to-b from-black/80 via-black/30 to-[#050505]"></div>
        <div class="pointer-events-none absolute inset-0 opacity-[0.04] mix-blend-screen" style="background-image: url('data:image/svg+xml,%3Csvg viewBox=%220 0 200 200%22 xmlns=%22http://www.w3.org/2000/svg%22%3E%3Cfilter id=%22noiseFilter%22%3E%3CfeTurbulence type=%22fractalNoise%22 baseFrequency=%220.8%22 numOctaves=%223%22 stitchTiles=%22stitch%22/%3E%3C/filter%3E%3Crect width=%22100%25%22 height=%22100%25%22 filter=%22url(%23noiseFilter)%22/%3E%3C/svg%3E');"></div>
    </div>

    <div class="mx-auto grid w-full max-w-[1400px] grid-cols-1 items-center gap-12 px-6 pb-24 pt-32 sm:px-10 md:px-16 lg:grid-cols-12 lg:gap-10 lg:pb-16 lg:pt-28">

        <!-- LEFT: headline + intro -->
        <div class="flex flex-col items-start lg:col-span-7">
            <div class="mb-6 inline-flex items-center gap-3 rounded-full border border-white/20 bg-white/10 px-4 py-2 backdrop-blur-md md:mb-8">
                <span class="relative flex h-2 w-2">
                    <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-accent opacity-75"></span>
                    <span class="relative inline-flex h-2 w-2 rounded-full bg-accent shadow-[0_0_10px_#C6A664]"></span>
                </span>
                <span class="text-[11px] font-bold uppercase tracking-[0.25em] text-white/90">Summer '26 Edition</span>
            </div>

            <h1 class="font-display text-[clamp(4.5rem,14vw,10.5rem)] uppercase leading-[0.88] tracking-tight text-white drop-shadow-[0_10px_20px_rgba(0,0,0,0.6)]">
                <span class="block">Wear.</span>
                <span class="block text-accent">Cut.</span>
                <span class="block text-transparent [-webkit-text-stroke:2px_rgba(255,255,255,0.85)]">Brew.</span>
            </h1>

            <p class="mt-6 max-w-xl text-base font-normal leading-relaxed text-white/80 sm:text-lg md:mt-8">
                More than a brand. It’s a lifestyle hub where premium streetwear meets precision grooming and artisanal coffee.
            </p>
        </div>

        <!-- RIGHT: access cards -->
        <div class="flex flex-col gap-4 md:gap-5 lg:col-span-5 lg:pl-6">

            <!-- Primary: walk-in store -->
            <a href="#shop" class="group relative overflow-hidden rounded-3xl border border-white/15 bg-gradient-to-br from-[#2a2a2a] via-[#1c1c1c] to-[#111111] p-6 shadow-2xl shadow-black transition-all duration-500 hover:border-accent/50 hover:shadow-[0_20px_40px_-15px_rgba(198,166,100,0.3)] active:scale-[0.98] md:p-8 lg:p-10">
                <div class="pointer-events-none absolute right-0 top-0 h-64 w-64 -translate-y-1/2 translate-x-1/2 rounded-full bg-accent/10 blur-[60px] transition-all duration-700 group-hover:bg-accent/20"></div>

                <div class="relative flex flex-col gap-8 md:gap-10">
                    <div class="flex items-start justify-between">
                        <div class="flex h-12 w-12 items-center justify-center rounded-full border border-white/20 bg-white/10 transition-all duration-500 group-hover:border-accent group-hover:bg-accent md:h-14 md:w-14">
                            <span class="material-symbols-outlined text-[22px] text-white transition-colors duration-500 group-hover:text-black">storefront</span>
                        </div>
                        <span class="material-symbols-outlined text-3xl text-white/50 transition-all duration-500 group-hover:rotate-45 group-hover:text-accent">arrow_outward</span>
                    </div>

                    <div>
                        <p class="mb-2 text-[11px] font-bold uppercase tracking-[0.25em] text-accent">Walk-in Exclusive</p>
                        <h3 class="font-display text-4xl uppercase leading-none tracking-wide text-white md:text-5xl">Physical Drops</h3>
                        <p class="mt-3 max-w-sm text-sm leading-relaxed text-white/70">Browse, try on, and buy in person at our counter.</p>
                    </div>
                </div>
            </a>

            <!-- Secondary: barber & cafe -->
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 md:gap-5">

                <a href="#barber" class="group flex items-center justify-between gap-4 rounded-3xl border border-white/15 bg-white/[0.06] p-5 backdrop-blur-xl shadow-xl shadow-black/50 transition-all duration-500 hover:border-accent/40 hover:bg-white/10 active:scale-[0.97] sm:flex-col sm:items-start sm:gap-8 md:p-6">
                    <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full border border-white/10 bg-black/50 transition-colors duration-500 group-hover:border-accent/60 md:h-12 md:w-12">
                        <span class="material-symbols-outlined text-[20px] text-white/90 transition-colors duration-500 group-hover:text-accent">content_cut</span>
                    </div>
                    <div class="flex-1 sm:flex-none">
                        <h4 class="font-display text-2xl uppercase tracking-wide text-white">Barber</h4>
                        <p class="mt-1 text-[11px] font-bold uppercase tracking-[0.2em] text-white/70">Book Slot</p>
                    </div>
                    <span class="material-symbols-outlined text-white/50 transition-colors group-hover:text-accent sm:hidden">chevron_right</span>
                </a>

                <a href="#coffee" class="group flex items-center justify-between gap-4 rounded-3xl border border-white/15 bg-white/[0.06] p-5 backdrop-blur-xl shadow-xl shadow-black/50 transition-all duration-500 hover:border-accent/40 hover:bg-white/10 active:scale-[0.97] sm:flex-col sm:items-start sm:gap-8 md:p-6">
                    <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full border border-white/10 bg-black/50 transition-colors duration-500 group-hover:border-accent/60 md:h-12 md:w-12">
                        <span class="material-symbols-outlined text-[20px] text-white/90 transition-colors duration-500 group-hover:text-accent">local_cafe</span>
                    </div>
                    <div class="flex-1 sm:flex-none">
                        <h4 class="font-display text-2xl uppercase tracking-wide text-white">Cafe</h4>
                        <p class="mt-1 text-[11px] font-bold uppercase tracking-[0.2em] text-white/70">View Menu</p>
                    </div>
                    <span class="material-symbols-outlined text-white/50 transition-colors group-hover:text-accent sm:hidden">chevron_right</span>
                </a>

            </div>
        </div>
    </div>

    <!-- Scroll cue (desktop only) -->
    <a href="#shop" class="absolute bottom-8 left-1/2 z-20 hidden -translate-x-1/2 flex-col items-center gap-2 text-white/60 transition-colors hover:text-white lg:flex">
        <span class="text-[11px] font-bold uppercase tracking-[0.3em]">Scroll Down</span>
        <span class="material-symbols-outlined animate-bounce text-lg">keyboard_arrow_down</span>
    </a>

</header>
