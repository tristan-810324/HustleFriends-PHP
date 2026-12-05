<?php
session_start();
date_default_timezone_set('Asia/Manila');
require_once("../config/db.php");

// Security Check
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'client') {
    header("Location: ../auth/login.php");
    exit;
}

$username = $_SESSION['username'];
$email = $_SESSION['email'];
$user_id = $_SESSION['user_id']; // Dinagdag ang user_id para sa notification query
$page_title = "LOOKBOOK ® HUSTLE FRIENDS";

// ================= FETCH NOTIFICATIONS FOR BELL =================
$notif_bell = [];
$unread_count = 0;

$notif_bell_query = $conn->prepare("SELECT id, type, title, message, is_read, DATE_FORMAT(created_at, '%b %d, %Y • %h:%i %p') as time_ago FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 5");
$notif_bell_query->bind_param("i", $user_id);
$notif_bell_query->execute();
$notif_res = $notif_bell_query->get_result();

while ($row = $notif_res->fetch_assoc()) {
    $icon = "bx-bell";
    $icon_bg = "bg-black/10 text-black dark:bg-white/10 dark:text-white";

    $type = strtolower($row['type']);
    if (strpos($type, 'booking') !== false) {
        $icon = "bx-time-five";
        $icon_bg = "bg-orange-500/10 text-orange-500";
    } elseif (strpos($type, 'membership') !== false || strpos($type, 'vip') !== false) {
        $icon = "bx-crown";
        $icon_bg = "bg-accent/10 text-accent";
    } elseif (strpos($type, 'approve') !== false) {
        $icon = "bx-check-double";
        $icon_bg = "bg-green-500/10 text-green-500";
    }

    $is_unread = ($row['is_read'] == 0);
    if ($is_unread) $unread_count++;

    $notif_bell[] = [
        "id" => $row['id'],
        "icon" => $icon,
        "icon_bg" => $icon_bg,
        "title" => $row['title'],
        "message" => $row['message'],
        "time" => $row['time_ago'],
        "is_unread" => $is_unread
    ];
}
$notif_bell_query->close();
// ===============================================================

// PREMIUM CURATED CATEGORIES DATA (HARDCODED LOCAL IMAGES)
// Please replace the file names (e.g., fade.png) according to the actual file names in your img folder.
$categories = [
    [
        "id" => "01",
        "name" => "Trending Fades",
        "count" => "15k+ Pins",
        "description" => "From low drops to high-contrast skin fades. Check out the most popular and cleanest fade transitions today.",
        "image" => "../public/assets/img/fade.png", 
        "pinterest_query" => "trending+mens+fade+haircuts+2026"
    ],
    [
        "id" => "02",
        "name" => "Korean Two-Block",
        "count" => "12k+ Pins",
        "description" => "K-Pop inspired definitions, soft textured fringes, and modern parted flow layouts perfect for Asian hair texture.",
        "image" => "../public/assets/img/twoblock.png",
        "pinterest_query" => "korean+two+block+haircut+men"
    ],
    [
        "id" => "03",
        "name" => "Classic Gentlemen",
        "count" => "8k+ Pins",
        "description" => "Timeless side-parts, structural pompadours, and razor-sharp slick backs for a formal, professional, and classic look.",
        "image" => "../public/assets/img/classic.png",
        "pinterest_query" => "classic+gentlemen+pompadour+haircut"
    ],
    [
        "id" => "04",
        "name" => "Buzz & French Crop",
        "count" => "10k+ Pins",
        "description" => "Low-maintenance, bold, and fresh. Discover the sharpest crop cuts and engineered skin buzz haircuts.",
        "image" => "../public/assets/img/buzz.png",
        "pinterest_query" => "mens+buzz+cut+french+crop+fade"
    ],
    [
        "id" => "05",
        "name" => "Long & Modern Flow",
        "count" => "9k+ Pins",
        "description" => "The renaissance of style. Textured wolf cuts, modern mullets, and mid-length free-flowing hair movements.",
        "image" => "../public/assets/img/flow.png",
        "pinterest_query" => "mens+medium+length+flow+hair+mullet"
    ],
    [
        "id" => "06",
        "name" => "Beard & Sharp Linings",
        "count" => "6k+ Pins",
        "description" => "Meticulous beard fading, precise facial hair line-ups, goatee sculpting, and premium beard definitions.",
        "image" => "../public/assets/img/beard.png",
        "pinterest_query" => "mens+beard+styles+lineup"
    ]
];
?>
<!DOCTYPE html>
<html lang="en" class="h-full">

<head>
    <meta charset="utf-8" />
    <meta content="width=device-width, initial-scale=1.0" name="viewport" />
    <title><?php echo $page_title; ?></title>

    <script>
        if (localStorage.getItem('color-theme') === 'dark' || (!('color-theme' in localStorage) && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
            document.documentElement.classList.add('dark');
        } else {
            document.documentElement.classList.remove('dark');
        }
    </script>

    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet" />
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
    <script src="https://cdn.tailwindcss.com"></script>

    <script>
        tailwind.config = {
            darkMode: "class",
            theme: {
                extend: {
                    colors: {
                        accent: "#C6A664",
                        darker: "#0A0A0A",
                        panel: "#121212",
                    },
                    fontFamily: {
                        display: ["Bebas Neue", "cursive"],
                        body: ["Poppins", "sans-serif"],
                    },
                    animation: {
                        'fade-in-up': 'fadeInUp 0.8s cubic-bezier(0.16, 1, 0.3, 1) forwards',
                        'shimmer': 'shimmer 3s linear infinite',
                    },
                    keyframes: {
                        fadeInUp: {
                            '0%': { opacity: '0', transform: 'translateY(20px)' },
                            '100%': { opacity: '1', transform: 'translateY(0)' },
                        },
                        shimmer: {
                            '0%': { backgroundPosition: '200% center' },
                            '100%': { backgroundPosition: '-200% center' },
                        }
                    }
                },
            },
        };
    </script>

    <style type="text/tailwindcss">
        @layer base {
            body { @apply font-body bg-[#F4F5F7] dark:bg-darker text-black dark:text-white antialiased min-h-screen transition-colors duration-500 overflow-x-hidden; }
        }
        
        .text-stroke { -webkit-text-stroke: 1px rgba(0,0,0,0.15); color: transparent; }
        /* INAYOS NA DARK MODE STROKE PARA MAS VISIBLE */
        .dark .text-stroke { -webkit-text-stroke: 1.5px rgba(255,255,255,0.35); color: transparent; }
        
        .nav-link { @apply flex items-center gap-4 px-8 py-3 text-black/50 dark:text-white/40 hover:text-accent dark:hover:text-accent transition-all duration-300 border-l-4 border-transparent hover:border-accent hover:bg-accent/5; }
        .nav-link.active { @apply text-accent border-accent bg-accent/5 font-bold; }

        .glass-panel { @apply bg-white/60 dark:bg-panel/60 backdrop-blur-2xl border border-white/40 dark:border-white/5 shadow-xl; }

        /* --- MANIPIS NA SCROLLBAR --- */
        ::-webkit-scrollbar {
            width: 4px; 
            height: 4px; 
        }

        ::-webkit-scrollbar-track {
            @apply bg-[#E5E7EB] dark:bg-[#1A1A1A] rounded-full;
        }

        ::-webkit-scrollbar-thumb {
            @apply bg-black/20 dark:bg-white/10 rounded-full transition-colors hover:bg-accent dark:hover:bg-accent;
        }

        * { scrollbar-width: thin; scrollbar-color: rgba(0,0,0,0.2) transparent; }
        .dark * { scrollbar-color: rgba(255,255,255,0.1) transparent; }

        .anim-delay-100 { animation-delay: 100ms; opacity: 0; }
        .anim-delay-200 { animation-delay: 200ms; opacity: 0; }
        .anim-delay-300 { animation-delay: 300ms; opacity: 0; }

        /* BELL ANIMATION FROM DASHBOARD */
        @keyframes bellRing {
            0%, 100% { transform: rotate(0); }
            4%, 12%, 20% { transform: rotate(12deg); }
            8%, 16%, 24% { transform: rotate(-12deg); }
            28%, 36% { transform: rotate(4deg); }
            32%, 40% { transform: rotate(-4deg); }
            44% { transform: rotate(0); }
        }
        .animate-bell {
            animation: bellRing 3.5s ease-in-out infinite;
            transform-origin: top center;
        }
    </style>
</head>

<body class="flex flex-col lg:flex-row h-screen">

    <aside id="sidebar" class="fixed inset-y-0 left-0 z-50 w-72 lg:relative lg:translate-x-0 transform -translate-x-full transition-transform duration-300 flex flex-col border-r border-black/5 dark:border-white/5 bg-white dark:bg-[#0A0A0A]">
        <div class="p-10 flex justify-between items-center shrink-0">
            <img src="../public/assets/img/HustleLogoBlack.png" alt="Logo" class="h-8 w-auto dark:invert opacity-90">
            <button onclick="toggleSidebar()" class="lg:hidden text-2xl text-accent"><i class='bx bx-x'></i></button>
        </div>

       <nav class="flex-1 mt-4 overflow-y-auto">
            <p class="px-8 text-[9px] uppercase tracking-[0.4em] font-bold text-black/20 dark:text-white/10 mb-3">Main Menu</p>
            <a href="client_dashboard.php" class="nav-link">
                <i class='bx bxs-dashboard text-xl'></i>
                <span class="text-[11px] uppercase tracking-[0.2em]">Overview</span>
            </a>
            <a href="client_appointments.php" class="nav-link">
                <i class='bx bx-cut text-xl'></i>
                <span class="text-[11px] uppercase tracking-[0.2em]">Appointments</span>
            </a>
            <a href="client_bookinghistory.php" class="nav-link">
                <i class='bx bx-calendar-check text-xl'></i>
                <span class="text-[11px] uppercase tracking-[0.2em]">Booking History</span>
            </a>
            <a href="client_membershipplan.php" class="nav-link">
                <i class='bx bx-shopping-bag text-xl'></i>
                <span class="text-[11px] uppercase tracking-[0.2em]">Membership Plan</span>
            </a>
            <a href="client_notif.php" class="nav-link">
                <i class='bx bx-bell text-xl'></i>
                <span class="text-[11px] uppercase tracking-[0.2em]">Notifications</span>
            </a>

            <p class="px-8 text-[9px] uppercase tracking-[0.4em] font-bold text-black/20 dark:text-white/10 mb-3 mt-8">Finance & Lifestyle</p>
            <a href="client_transactions.php" class="nav-link">
                <i class='bx bx-transfer-alt text-xl'></i>
                <span class="text-[11px] uppercase tracking-[0.2em]">Transactions</span>
            </a>
            
            <a href="client_lookbook.php" class="nav-link active">
                <i class='bx bx-images text-xl'></i>
                <span class="text-[11px] uppercase tracking-[0.2em]">Lookbook</span>
            </a>
            
            <p class="px-8 text-[9px] uppercase tracking-[0.4em] font-bold text-black/20 dark:text-white/10 mb-3 mt-8">Profile Settings</p>
             <a href="client_setting.php" class="nav-link">
                <i class='bx bx-cog text-xl'></i>
                <span class="text-[11px] uppercase tracking-[0.2em]">Settings</span>
            </a>
        </nav>

        <div class="p-8 border-t border-black/5 dark:border-white/5 shrink-0">
            <a href="../auth/logout.php" class="flex items-center gap-4 text-red-600 hover:text-red-500 transition-colors uppercase tracking-[0.2em] text-[10px] font-bold group">
                    <i class='bx bx-log-out-circle text-xl group-hover:-translate-x-1 transition-transform'></i>
                    Sign Out
            </a>
        </div>
    </aside>

    <main class="flex-1 flex flex-col min-w-0 h-full relative">
        <header class="h-20 shrink-0 border-b border-black/5 dark:border-white/5 bg-white/70 dark:bg-[#0A0A0A]/70 backdrop-blur-xl flex items-center justify-between px-6 md:px-12 z-40 sticky top-0">
            <div class="flex items-center gap-4">
                <button onclick="toggleSidebar()" class="lg:hidden text-2xl text-accent">
                    <i class='bx bx-menu-alt-left'></i>
                </button>
                <div class="flex flex-col">
                    <span class="text-[8px] uppercase tracking-[0.4em] text-accent font-bold mb-[-2px]">Lifestyle</span>
                    <h1 class="text-lg md:text-xl font-display tracking-wide text-black dark:text-white uppercase">
                        Style <span class="text-black/40 dark:text-white/40">Inspo</span>
                    </h1>
                </div>
            </div>

            <div class="flex items-center gap-4 md:gap-5">
                <div id="notifBtnContainer" class="relative">
                    <button onclick="toggleNotif()" class="w-10 h-10 rounded-full border border-black/10 dark:border-white/10 flex items-center justify-center text-black/60 hover:text-accent dark:text-white/60 dark:hover:text-accent transition-all bg-white dark:bg-[#121212] shadow-sm hover:shadow-md relative group">
                        <i id="bellIcon" class='bx bx-bell text-lg <?php echo ($unread_count > 0) ? "animate-bell" : ""; ?>'></i>
                        <span id="globalNotifBadge" class="<?php echo ($unread_count > 0) ? '' : 'hidden'; ?> absolute top-0.5 right-0.5 w-2.5 h-2.5 bg-red-500 rounded-full border-[1.5px] border-white dark:border-[#121212]"></span>
                    </button>

                    <div id="notifDropdown" class="hidden absolute right-0 mt-3 w-84 sm:w-96 bg-white/95 dark:bg-[#141414]/95 backdrop-blur-xl border border-black/10 dark:border-white/10 rounded-3xl shadow-2xl overflow-hidden z-50 transition-all transform scale-95 opacity-0 duration-200">
                        <div class="p-5 border-b border-black/5 dark:border-white/5 flex justify-between items-center bg-black/[0.01] dark:bg-white/[0.01]">
                            <h4 class="font-display tracking-wide text-black dark:text-white uppercase text-base md:text-lg">Updates</h4>
                            <span id="dropdownCountBadge" class="text-[9px] font-bold uppercase tracking-widest text-accent bg-accent/10 px-2.5 py-1 rounded-full border border-accent/20 transition-all duration-300"><?php echo $unread_count; ?> New</span>
                        </div>
                        
                        <div id="notifContainer" class="max-h-[340px] overflow-y-auto custom-scrollbar divide-y divide-black/5 dark:divide-white/5 transition-all duration-300">
                            <?php if(empty($notif_bell)): ?>
                            <div id="emptyNotifState" class="p-8 text-center text-black/40 dark:text-white/40">
                                <i class='bx bx-bell-off text-4xl mb-3 text-black/20 dark:text-white/20 animate-pulse'></i>
                                <p class="text-xs uppercase tracking-wider font-medium">No notifications yet</p>
                            </div>
                            <?php else: ?>
                                <?php foreach($notif_bell as $notif): ?>
                                <div data-id="<?php echo $notif['id']; ?>" class="flex items-start justify-between gap-4 p-5 hover:bg-black/[0.02] dark:hover:bg-white/[0.02] transition-all relative group/item <?php echo !$notif['is_unread'] ? 'opacity-60' : ''; ?>">
                                    <div class="flex gap-4 min-w-0 flex-1">
                                        <div class="w-10 h-10 rounded-xl <?php echo $notif['icon_bg']; ?> flex items-center justify-center shrink-0 shadow-sm">
                                            <i class='bx <?php echo $notif['icon']; ?> text-xl'></i>
                                        </div>
                                        <div class="min-w-0 pt-0.5 flex-1">
                                            <div class="flex items-center gap-2 flex-wrap">
                                                <p class="text-sm font-semibold text-black dark:text-white leading-tight truncate max-w-[180px] sm:max-w-[220px]"><?php echo htmlspecialchars($notif['title']); ?></p>
                                                <?php if($notif['is_unread']): ?>
                                                <span class="w-1.5 h-1.5 rounded-full bg-accent shrink-0 unread-dot animate-pulse"></span>
                                                <?php endif; ?>
                                            </div>
                                            <p class="text-[11px] text-black/60 dark:text-white/50 line-clamp-2 leading-relaxed mt-1 break-words"><?php echo htmlspecialchars($notif['message']); ?></p>
                                            <p class="text-[9px] text-accent font-bold uppercase tracking-[0.1em] mt-2 flex items-center gap-1">
                                                <i class='bx bx-time-five text-[10px]'></i> <?php echo $notif['time']; ?>
                                            </p>
                                        </div>
                                    </div>
                                    <?php if($notif['is_unread']): ?>
                                    <button onclick="markItemAsRead(event, this, <?php echo $notif['id']; ?>)" class="w-8 h-8 rounded-xl border border-black/5 dark:border-white/5 bg-black/[0.02] dark:bg-white/[0.02] hover:bg-green-500/10 hover:text-green-500 dark:hover:bg-green-500/20 dark:hover:text-green-400 flex items-center justify-center text-black/30 dark:text-white/30 transition-all shrink-0 group/btn self-center shadow-sm">
                                        <i class='bx bx-check text-base group-hover/btn:scale-125 transition-transform'></i>
                                    </button>
                                    <?php endif; ?>
                                </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>

                        <div class="p-4 bg-black/[0.02] dark:bg-white/[0.02] text-center hover:bg-accent/5 border-t border-black/5 dark:border-white/5 transition-colors">
                            <a href="client_notif.php" class="text-[10px] uppercase tracking-[0.2em] font-bold text-black/40 dark:text-white/40 hover:text-accent dark:hover:text-accent transition-colors block w-full">View All Notifications</a>
                        </div>
                    </div>
                </div>
                </div>
        </header>

        <div class="flex-1 overflow-y-auto p-4 md:p-10 lg:p-12">
            
            <section class="mb-8 md:mb-12 animate-fade-in-up">
                <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-accent/10 border border-accent/20 mb-4">
                    <i class='bx bxl-pinterest text-accent animate-pulse'></i>
                    <p class="text-accent text-[8px] md:text-[9px] uppercase tracking-[0.3em] font-bold">Unlimited Pinterest Inspiration</p>
                </div>
                <div class="flex flex-col xl:flex-row xl:items-end justify-between gap-4 md:gap-6">
                    <div>
                        <h2 class="text-4xl md:text-7xl font-display leading-[0.9] text-black dark:text-white uppercase tracking-tight">
                            Digital <br>
                            <span class="text-transparent bg-clip-text bg-gradient-to-r from-black to-black/50 dark:from-white dark:to-white/50 italic">Style Catalog.</span>
                        </h2>
                    </div>
                    <p class="text-[10px] md:text-sm text-black/40 dark:text-white/40 max-w-md font-medium leading-relaxed xl:text-right">
                        Choose from the refined categories below to unlock an endless stream of haircuts and looks directly from the Pinterest system.
                    </p>
                </div>
            </section>

            <div class="grid grid-cols-2 lg:grid-cols-2 xl:grid-cols-3 gap-3 md:gap-8 animate-fade-in-up anim-delay-100">
                
                <?php foreach($categories as $cat): ?>
                <div class="glass-panel rounded-2xl md:rounded-[2.5rem] p-4 md:p-6 relative overflow-hidden transition-all duration-500 hover:-translate-y-2 hover:border-accent/40 dark:hover:border-accent/40 hover:shadow-[0_30px_60px_-25px_rgba(198,166,100,0.25)] dark:hover:shadow-[0_30px_60px_-25px_rgba(0,0,0,0.8)] group flex flex-col justify-between min-h-[300px] sm:min-h-[340px] md:min-h-[460px]">
                    
                    <div class="absolute top-0 right-0 w-64 h-64 bg-accent/5 rounded-full blur-[60px] translate-x-1/4 -translate-y-1/4 group-hover:bg-accent/15 transition-colors duration-500"></div>
                    
                    <div class="absolute inset-0 opacity-[0.015] dark:opacity-[0.02] mix-blend-overlay pointer-events-none" style="background-image: url('data:image/svg+xml,%3Csvg viewBox=%220 0 200 200%22 xmlns=%22http://www.w3.org/2000/svg%22%3E%3Cfilter id=%22noise%22%3E%3CfeTurbulence type=%22fractalNoise%22 baseFrequency=%220.8%22 numOctaves=%223%22 stitchTiles=%22stitch%22/%3E%3C/filter%3E%3Crect width=%22100%25%22 height=%22100%25%22 filter=%22url(%23noise)%22/%3E%3C/svg%3E');"></div>

                    <div>
                        <div class="flex justify-between items-baseline mb-3 md:mb-4 relative z-10">
                            <span class="text-3xl sm:text-4xl md:text-6xl font-display font-bold tracking-tighter text-stroke leading-none">
                                <?php echo $cat['id']; ?>
                            </span>
                            <span class="text-[7px] md:text-[9px] font-bold uppercase tracking-[0.2em] text-accent bg-accent/10 border border-accent/20 px-2 md:px-2.5 py-0.5 md:py-1 rounded-full group-hover:bg-gradient-to-r group-hover:from-accent/20 group-hover:to-yellow-500/10 transition-colors">
                                <?php echo $cat['count']; ?>
                            </span>
                        </div>

                        <div class="relative aspect-square md:aspect-[16/10] rounded-xl md:rounded-[2rem] overflow-hidden mb-4 md:mb-6 border border-black/5 dark:border-white/5 shadow-inner cache-image-container">
                            <img src="<?php echo $cat['image']; ?>" alt="<?php echo $cat['name']; ?>" class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-700 ease-out">
                            <div class="absolute inset-0 bg-gradient-to-t from-black/60 via-black/10 to-transparent opacity-80 group-hover:opacity-50 transition-opacity duration-500"></div>
                        </div>

                        <div class="relative z-10">
                            <h3 class="font-display text-lg sm:text-xl md:text-3xl uppercase tracking-wide text-black dark:text-white transition-all duration-300 group-hover:text-transparent group-hover:bg-clip-text group-hover:bg-gradient-to-r group-hover:from-accent group-hover:to-yellow-600">
                                <?php echo $cat['name']; ?>
                            </h3>
                            <p class="text-[9px] md:text-[11px] font-light text-black/50 dark:text-white/40 leading-relaxed mt-1 md:mt-2 pr-1 md:pr-2 line-clamp-2 md:line-clamp-none">
                                <?php echo $cat['description']; ?>
                            </p>
                        </div>
                    </div>

                    <div class="mt-4 md:mt-8 relative z-10">
                        <a href="https://www.pinterest.com/search/pins/?q=<?php echo $cat['pinterest_query']; ?>" target="_blank" class="flex flex-col xl:flex-row items-center justify-center xl:justify-between w-full py-2.5 md:py-3.5 px-2 md:px-6 bg-black/[0.03] dark:bg-white/[0.02] hover:bg-gradient-to-r hover:from-red-600 hover:to-red-700 text-black dark:text-white hover:text-white border border-black/5 dark:border-white/5 hover:border-transparent rounded-lg md:rounded-xl transition-all duration-300 group/btn shadow-sm hover:shadow-[0_10px_20px_-10px_rgba(220,38,38,0.5)] gap-1 md:gap-0">
                            <span class="text-[7px] md:text-[9px] font-bold uppercase tracking-[0.1em] md:tracking-[0.2em] flex items-center gap-1 md:gap-2 text-center">
                                <i class='bx bxl-pinterest text-xs md:text-sm text-red-600 dark:text-red-500 group-hover/btn:text-white transition-colors'></i>
                                <span>Pinterest <span class="hidden sm:inline">Board</span></span>
                            </span>
                            <div class="hidden xl:flex items-center gap-1 text-black/40 dark:text-white/30 group-hover/btn:text-white transition-colors">
                                <span class="text-[8px] uppercase tracking-wider font-bold opacity-0 group-hover/btn:opacity-100 transition-opacity duration-300">Explore</span>
                                <i class='bx bx-right-top-arrow-circle text-lg transform group-hover/btn:translate-x-0.5 group-hover/btn:-translate-y-0.5 transition-transform'></i>
                            </div>
                        </a>
                    </div>

                </div>
                <?php endforeach; ?>

            </div>

            <footer class="mt-12 md:mt-16 py-6 md:py-8 flex flex-col md:flex-row justify-between items-center gap-4 opacity-40 hover:opacity-100 transition-opacity animate-fade-in-up anim-delay-300">
                <p class="text-[8px] md:text-[9px] uppercase tracking-[0.5em] font-bold text-center">Hustle Friends Co. ® 2026</p>
                <div class="flex items-center gap-2">
                    <div class="h-[1px] w-6 md:w-8 bg-black dark:bg-white"></div>
                    <p class="text-[8px] md:text-[9px] uppercase tracking-[0.5em] font-bold text-accent text-center">Work Hard • Stay Sharp</p>
                    <div class="h-[1px] w-6 md:w-8 bg-black dark:bg-white"></div>
                </div>
            </footer>
        </div>
    </main>

    <div id="overlay" onclick="toggleSidebar()" class="fixed inset-0 bg-black/60 backdrop-blur-sm z-40 hidden transition-opacity duration-300"></div>

    <script>
        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            const overlay = document.getElementById('overlay');
            sidebar.classList.toggle('-translate-x-full');
            overlay.classList.toggle('hidden');
        }

        // ================= NOTIFICATION JS LOGIC ================= //
        function toggleNotif() {
            const notif = document.getElementById('notifDropdown');
            if (notif.classList.contains('hidden')) {
                notif.classList.remove('hidden');
                setTimeout(() => {
                    notif.classList.remove('scale-95', 'opacity-0');
                    notif.classList.add('scale-100', 'opacity-100');
                }, 10);
            } else {
                notif.classList.remove('scale-100', 'opacity-100');
                notif.classList.add('scale-95', 'opacity-0');
                setTimeout(() => {
                    notif.classList.add('hidden');
                }, 200);
            }
        }

        function updateBadges(newCount) {
            const globalBadge = document.getElementById('globalNotifBadge');
            const textBadge = document.getElementById('dropdownCountBadge');
            const bellIcon = document.getElementById('bellIcon');

            if (newCount > 0) {
                globalBadge.classList.remove('hidden');
                textBadge.textContent = `${newCount} New`;
                textBadge.className = "text-[9px] font-bold uppercase tracking-widest text-accent bg-accent/10 px-2.5 py-1 rounded-full border border-accent/20";
                bellIcon.classList.add('animate-bell');
            } else {
                globalBadge.classList.add('hidden');
                textBadge.textContent = "0 New";
                textBadge.className = "text-[9px] font-bold uppercase tracking-widest text-black/30 dark:text-white/30 bg-black/5 dark:bg-white/5 px-2.5 py-1 rounded-full";
                bellIcon.classList.remove('animate-bell');
            }
        }

        function markItemAsRead(event, buttonElement, id) {
            event.stopPropagation();
            const item = buttonElement.closest('.group\\/item');
            const unreadDot = item.querySelector('.unread-dot');
            
            if (unreadDot) {
                unreadDot.style.transition = 'all 0.3s cubic-bezier(0.4, 0, 0.2, 1)';
                unreadDot.style.opacity = '0';
                unreadDot.style.transform = 'scale(0)';
                setTimeout(() => unreadDot.remove(), 300);
            }
            
            buttonElement.innerHTML = "<i class='bx bx-check-double text-green-500 text-base scale-110 transition-transform animate-pulse'></i>";
            buttonElement.disabled = true;
            buttonElement.className = "w-8 h-8 rounded-xl border border-green-500/20 bg-green-500/5 flex items-center justify-center text-green-500 shrink-0 self-center";
            item.classList.add('opacity-60');

            const textBadge = document.getElementById('dropdownCountBadge');
            let currentCount = parseInt(textBadge.textContent) || 0;
            if (currentCount > 0) {
                currentCount--;
                updateBadges(currentCount);
            }

            fetch('client_notif.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'mark_read_id=' + id
            }).then(response => {
                // Background update sent successfully
            });
        }

        function checkNewNotificationsRealtime() {
            fetch('client_notif.php?action=get_unread_count')
                .then(res => res.json())
                .then(data => {
                    if(data && typeof data.unread_count !== 'undefined') {
                        updateBadges(data.unread_count);
                    }
                })
                .catch(err => console.log("Realtime connection heartbeat active."));
        }
        setInterval(checkNewNotificationsRealtime, 10000); // 10s intervals

        document.addEventListener('click', function(event) {
            const notifBtn = document.getElementById('notifBtnContainer');
            const notifDropdown = document.getElementById('notifDropdown');
            if (notifBtn && !notifBtn.contains(event.target)) {
                notifDropdown.classList.remove('scale-100', 'opacity-100');
                notifDropdown.classList.add('scale-95', 'opacity-0');
                setTimeout(() => {
                    notifDropdown.classList.add('hidden');
                }, 200);
            }
        });
    </script>
</body>
</html>