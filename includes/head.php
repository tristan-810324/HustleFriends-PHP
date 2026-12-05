<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Bilangin ang items sa cart para sa badge
$initial_cart_count = 0;
if (isset($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $item) {
        $initial_cart_count += $item['quantity'];
    }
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

        /* Components */
        .text-stroke { -webkit-text-stroke: 1.5px white; color: transparent; }
        .glass-card { @apply bg-white/5 backdrop-blur-xl border border-white/20 hover:border-accent/50 transition-all duration-500; }

        /* Cart Badge */
        #cartBadge {
            @apply absolute -top-1 -right-1 bg-red-600 text-white text-[10px] font-bold 
                   w-4 h-4 flex items-center justify-center rounded-full transition-transform duration-300;
        }

        /* Scrollbar */
        ::-webkit-scrollbar { width: 6px; }
        ::-webkit-scrollbar-track { background: #0A0A0A; }
        ::-webkit-scrollbar-thumb { background: #C6A664; }

        /* Navbar Scroll States */
        .nav-at-top { @apply bg-transparent text-white border-transparent; }
        .nav-at-top img { @apply invert; }

        .nav-scrolled { 
            @apply bg-white/70 dark:bg-black/60 backdrop-blur-lg 
                   border-b border-black/[0.03] dark:border-white/[0.05] 
                   text-black dark:text-white; 
        }
        .nav-scrolled img { @apply invert-0 dark:invert; }
    </style>
</head>