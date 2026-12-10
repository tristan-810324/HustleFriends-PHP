<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

?>
<head>
    <link rel="icon" type="image/png" href="../public/assets/img/favicon.png" />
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

        /* Floating navbar: surface follows data-mode (dark over hero, theme after scrolling) */
        #mainNav { background: rgba(255,252,245,0.92); color: #000; border: 1px solid rgba(0,0,0,0.08); box-shadow: 0 10px 30px -14px rgba(0,0,0,0.25); }
        #mainNav[data-mode="dark"] { background: rgba(0,0,0,0.8); color: #fff; border-color: rgba(255,255,255,0.09); box-shadow: 0 10px 30px -14px rgba(0,0,0,0.5); }
        #mainNav[data-scrolled="true"] { box-shadow: 0 14px 34px -14px rgba(0,0,0,0.35); }
        #mainNav .nav-logo { filter: none; }
        #mainNav[data-mode="dark"] .nav-logo { filter: invert(1); }
        #mainNav .nav-icon-btn { color: rgba(0,0,0,0.7); }
        #mainNav .nav-icon-btn:hover { background: rgba(0,0,0,0.06); color: #000; }
        #mainNav[data-mode="dark"] .nav-icon-btn { color: rgba(255,255,255,0.8); }
        #mainNav[data-mode="dark"] .nav-icon-btn:hover { background: rgba(255,255,255,0.08); color: #fff; }
        .nav-pill { border-color: rgba(0,0,0,0.06); background: rgba(0,0,0,0.03); }
        #mainNav[data-mode="dark"] .nav-pill { border-color: rgba(255,255,255,0.06); background: rgba(255,255,255,0.04); }

        /* Desktop nav links */
        .nav-section-link { display: inline-flex; align-items: center; border-radius: 9999px; padding: 0.5rem 1rem; font-size: 10px; font-weight: 700; letter-spacing: 0.14em; text-transform: uppercase; color: rgba(0,0,0,0.62); transition: background-color .2s, color .2s; }
        .nav-section-link:hover { background: rgba(0,0,0,0.05); color: #000; }
        .nav-section-link[aria-current="location"] { background: #C2AA72; color: #181713; box-shadow: 0 1px 2px rgba(0,0,0,0.12); }
        #mainNav[data-mode="dark"] .nav-section-link { color: rgba(255,255,255,0.7); }
        #mainNav[data-mode="dark"] .nav-section-link:hover { background: rgba(255,255,255,0.06); color: #fff; }
        #mainNav[data-mode="dark"] .nav-section-link[aria-current="location"] { color: #181713; }

        /* Side menu links */
        .mobile-section-link { display: flex; align-items: center; justify-content: space-between; border-bottom: 1px solid rgba(0,0,0,0.08); padding: 1rem 0; font-family: "Bebas Neue", cursive; font-size: 1.75rem; letter-spacing: 0.04em; text-transform: uppercase; color: rgba(0,0,0,0.8); transition: color .2s; }
        .mobile-section-link:hover { color: #000; }
        .mobile-section-link[aria-current="location"] { color: #A8905A; }
        .mobile-section-link .mobile-index { font-family: "Poppins", sans-serif; font-size: 10px; letter-spacing: 0.15em; color: rgba(0,0,0,0.35); }
        .dark .mobile-section-link { border-bottom-color: rgba(255,255,255,0.08); color: rgba(255,255,255,0.85); }
        .dark .mobile-section-link:hover { color: #fff; }
        .dark .mobile-section-link[aria-current="location"] { color: #C2AA72; }
        .dark .mobile-section-link .mobile-index { color: rgba(255,255,255,0.35); }

        /* Light / Dark switch in side menu */
        .theme-switch { display: inline-flex; padding: 4px; border-radius: 9999px; background: rgba(0,0,0,0.05); border: 1px solid rgba(0,0,0,0.08); }
        .theme-switch-btn { padding: 0.45rem 0.9rem; border-radius: 9999px; font-size: 10px; font-weight: 700; letter-spacing: 0.14em; text-transform: uppercase; color: rgba(0,0,0,0.55); transition: all .2s; }
        .theme-switch-btn[aria-pressed="true"] { background: #111; color: #fff; box-shadow: 0 1px 3px rgba(0,0,0,0.2); }
        .dark .theme-switch { background: rgba(255,255,255,0.06); border-color: rgba(255,255,255,0.08); }
        .dark .theme-switch-btn { color: rgba(255,255,255,0.6); }
        .dark .theme-switch-btn[aria-pressed="true"] { background: #C2AA72; color: #181713; box-shadow: none; }

        /* Theme icon in navbar: show the icon for the theme you will switch to */
        html:not(.dark) .nav-theme-sun { display: none; }
        html.dark .nav-theme-moon { display: none; }

        /* Components */
        .text-stroke { -webkit-text-stroke: 1.5px white; color: transparent; }
        .glass-card { @apply bg-[#FAF9F6] dark:bg-white/[0.04] backdrop-blur-xl border border-black/[0.06] dark:border-white/10 hover:border-accent/50 transition-all duration-500; }

        /* Scrollbar */
        ::-webkit-scrollbar { width: 6px; }
        ::-webkit-scrollbar-track { background: #0A0A0A; }
        ::-webkit-scrollbar-thumb { background: #C6A664; }

    </style>
</head>