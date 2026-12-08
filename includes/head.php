<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

?>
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

    <link href="public/assets/css/styles.css" rel="stylesheet" />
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
            body { 
                @apply font-body bg-background-light dark:bg-background-dark 
                       text-black dark:text-white transition-colors duration-300 antialiased; 
            }
            h1, h2, h3 { @apply font-display tracking-tight; }
        }

        /* Navigation Links */
        .nav-link { @apply relative pb-1 overflow-hidden transition-colors duration-300; }
        .nav-link::after {
            content: ''; 
            @apply absolute bottom-0 left-0 w-full h-[1px] bg-accent translate-x-[-105%] transition-transform duration-300 ease-out;
        }
        .nav-link:hover::after { @apply translate-x-0; }

        .nav-section-link { @apply rounded-full px-4 py-2 text-[10px] font-bold uppercase tracking-[0.14em] text-white/70 transition-colors hover:bg-white/[0.06] hover:text-white; }
        .nav-section-link[aria-current="location"] { @apply bg-[#C2AA72] text-[#181713] shadow-sm hover:bg-[#CEB982] hover:text-[#181713]; }
        .mobile-section-link { @apply border-b border-white/[0.07] py-4 font-display text-2xl uppercase tracking-wide text-white/80 transition-colors hover:text-white; }
        .mobile-section-link[aria-current="location"] { @apply text-[#C2AA72]; }

        /* Components */
        .text-stroke { -webkit-text-stroke: 1.5px white; color: transparent; }
        .glass-card { @apply bg-[#FAF9F6] dark:bg-white/[0.04] backdrop-blur-xl border border-black/[0.06] dark:border-white/10 hover:border-accent/50 transition-all duration-500; }

        /* Scrollbar */
        ::-webkit-scrollbar { width: 6px; }
        ::-webkit-scrollbar-track { background: #0A0A0A; }
        ::-webkit-scrollbar-thumb { background: #C6A664; }

        /* Navbar Scroll States */
        .nav-at-top { @apply bg-black/80 text-white border-white/[0.08] backdrop-blur-xl; }
        .nav-at-top img { @apply brightness-0 invert; }

        .nav-scrolled { 
            @apply bg-[#111110]/95 text-white backdrop-blur-xl
                   border-white/[0.08] shadow-2xl shadow-black/20;
        }
        .nav-scrolled img { @apply brightness-0 invert; }
    </style>
</head>