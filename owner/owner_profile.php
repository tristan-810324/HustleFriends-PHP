<?php
session_start();
date_default_timezone_set('Asia/Manila');
require_once("../config/db.php");

// Security Check - Owner Only
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'owner') {
    header("Location: ../auth/login.php");
    exit;
}

$user_id = $_SESSION['user_id']; 
$page_title = "PROFILE SETTINGS ® HUSTLE FRIENDS";

// ==========================================
// AUTO-FIX: Database Columns
// ==========================================
$check_col = $conn->query("SHOW COLUMNS FROM users LIKE 'profile_image'");
if ($check_col && $check_col->num_rows === 0) {
    $conn->query("ALTER TABLE users ADD profile_image VARCHAR(255) DEFAULT 'default.png'");
}
$check_col2 = $conn->query("SHOW COLUMNS FROM users LIKE 'last_username_change'");
if ($check_col2 && $check_col2->num_rows === 0) {
    $conn->query("ALTER TABLE users ADD last_username_change DATETIME NULL");
}
$check_col3 = $conn->query("SHOW COLUMNS FROM users LIKE 'phone'");
if ($check_col3 && $check_col3->num_rows === 0) {
    $conn->query("ALTER TABLE users ADD phone VARCHAR(50) NULL");
}
// ==========================================

// ================= AJAX HANDLER FOR PROFILE IMAGE UPLOAD =================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['profile_pic'])) {
    $response = ['success' => false, 'message' => ''];
    
    $target_dir = "../public/assets/uploads/profiles/";
    if (!file_exists($target_dir)) {
        mkdir($target_dir, 0777, true);
    }

    $file = $_FILES['profile_pic'];
    $fileName = basename($file["name"]);
    $fileType = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
    
    $allowedTypes = array('jpg', 'jpeg', 'png', 'webp');
    if (!in_array($fileType, $allowedTypes)) {
        $response['message'] = 'Only JPG, JPEG, PNG, & WEBP files are allowed.';
        echo json_encode($response);
        exit;
    }

    // Pinalitan ang prefix para sa owner
    $newFileName = "owner_" . $user_id . "_" . time() . "." . $fileType;
    $target_file = $target_dir . $newFileName;

    if (move_uploaded_file($file["tmp_name"], $target_file)) {
        $img_update = $conn->prepare("UPDATE users SET profile_image = ? WHERE id = ?");
        if ($img_update) {
            $img_update->bind_param("si", $newFileName, $user_id);
            $img_update->execute();
            $img_update->close();
        }
        $response['success'] = true;
        $response['message'] = 'Profile image updated successfully.';
        $response['new_image_path'] = $target_file;
    } else {
        $response['message'] = 'Sorry, there was an error uploading your file.';
    }
    
    echo json_encode($response);
    exit;
}

// ================= AJAX HANDLER FOR ACCOUNT INFO UPDATE =================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_info'])) {
    $response = ['success' => false, 'message' => ''];
    $new_username = trim($_POST['username']);
    $new_phone = trim($_POST['phone']);

    $q = $conn->prepare("SELECT username, last_username_change FROM users WHERE id = ?");
    $q->bind_param("i", $user_id);
    $q->execute();
    $curr_user = $q->get_result()->fetch_assoc();
    
    $can_change_username = true;
    $days_left = 0;
    
    if ($curr_user['last_username_change'] && $curr_user['username'] !== $new_username) {
        $last_change = new DateTime($curr_user['last_username_change']);
        $now = new DateTime();
        $diff = $now->diff($last_change)->days;
        if ($diff < 30) {
            $can_change_username = false;
            $days_left = 30 - $diff;
        }
    }

    if (!$can_change_username) {
        $response['message'] = "You must wait $days_left more days to change your username.";
    } else {
        if ($curr_user['username'] !== $new_username) {
            $upd = $conn->prepare("UPDATE users SET username = ?, phone = ?, last_username_change = NOW() WHERE id = ?");
            $upd->bind_param("ssi", $new_username, $new_phone, $user_id);
            $_SESSION['username'] = $new_username; 
        } else {
            $upd = $conn->prepare("UPDATE users SET phone = ? WHERE id = ?");
            $upd->bind_param("si", $new_phone, $user_id);
        }
        
        if ($upd->execute()) {
            $response['success'] = true;
            $response['message'] = "Profile details successfully updated.";
        } else {
            $response['message'] = "Failed to update profile.";
        }
        $upd->close();
    }
    echo json_encode($response);
    exit;
}

// ================= FETCH CURRENT USER DETAILS =================
$stmt = $conn->prepare("SELECT username, email, phone, last_username_change, COALESCE(profile_image, 'default.png') as profile_image FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user_data = $stmt->get_result()->fetch_assoc();

$username = $user_data['username'];
$email = $user_data['email'];
$phone = $user_data['phone'] ?? '';
$last_change = $user_data['last_username_change'];

// 30-Day Check Logic para sa UI
$can_edit_username = true;
$username_msg = "You can change your username once every 30 days.";

if ($last_change) {
    $last = new DateTime($last_change);
    $now = new DateTime();
    $diff = $now->diff($last)->days;
    if ($diff < 30) {
        $can_edit_username = false;
        $days_left = 30 - $diff;
        $username_msg = "You can change your username again in $days_left days.";
    }
}

// Profile Image Path
$profile_pic_path = ($user_data['profile_image'] !== 'default.png' && file_exists("../public/assets/uploads/profiles/" . $user_data['profile_image'])) 
    ? "../public/assets/uploads/profiles/" . $user_data['profile_image'] 
    : ""; 

// ================= FETCH NOTIFICATIONS FOR BELL =================
$notif_bell = [];
$unread_count = 0;

$cnt_query = $conn->prepare("SELECT COUNT(*) as unread FROM notifications WHERE user_id = ? AND is_read = 0 AND is_hidden = 0");
if ($cnt_query) {
    $cnt_query->bind_param("i", $user_id);
    $cnt_query->execute();
    $res = $cnt_query->get_result();
    if ($row = $res->fetch_assoc()) {
        $unread_count = $row['unread'];
    }
    $cnt_query->close();
}

$notif_query = $conn->prepare("SELECT id, type, title, message, is_read, DATE_FORMAT(created_at, '%b %d, %Y • %h:%i %p') as time_ago FROM notifications WHERE user_id = ? AND is_hidden = 0 ORDER BY created_at DESC LIMIT 5");
if ($notif_query) {
    $notif_query->bind_param("i", $user_id);
    $notif_query->execute();
    $result = $notif_query->get_result();

    while ($row = $result->fetch_assoc()) {
        $icon = "bx-bell";
        $icon_bg = "bg-black/10 text-black dark:bg-white/10 dark:text-white";
        $icon_color = "text-black/60 dark:text-white/60";

        $type = strtolower($row['type']);
        if (strpos($type, 'sales') !== false || strpos($type, 'booking') !== false) {
            $icon = "bx-shopping-bag";
            $icon_bg = "bg-green-500/10";
            $icon_color = "text-green-500";
        } elseif (strpos($type, 'membership') !== false || strpos($type, 'vip') !== false) {
            $icon = "bx-crown";
            $icon_bg = "bg-accent/10";
            $icon_color = "text-accent";
        }

        $notif_bell[] = [
            "id" => $row['id'],
            "icon" => $icon,
            "icon_bg" => $icon_bg,
            "icon_color" => $icon_color,
            "title" => $row['title'],
            "message" => $row['message'],
            "time_ago" => $row['time_ago'],
            "is_unread" => ($row['is_read'] == 0)
        ];
    }
    $notif_query->close();
}
// ==============================================================
?>
<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="utf-8" />
    <meta content="width=device-width, initial-scale=1.0" name="viewport" />
    <title><?php echo $page_title; ?></title>

    <script>
        // RETAIN THEME LOGIC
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
                    },
                    fontFamily: {
                        display: ["Bebas Neue", "cursive"],
                        body: ["Poppins", "sans-serif"],
                    },
                    animation: {
                        'fade-in-up': 'fadeInUp 0.8s cubic-bezier(0.16, 1, 0.3, 1) forwards',
                    },
                    keyframes: {
                        fadeInUp: {
                            '0%': { opacity: '0', transform: 'translateY(15px)' },
                            '100%': { opacity: '1', transform: 'translateY(0)' },
                        }
                    }
                },
            },
        };
    </script>

    <style type="text/tailwindcss">
        @layer base {
            body { @apply font-body bg-[#F0F2F5] dark:bg-darker text-black dark:text-white antialiased min-h-screen transition-colors duration-500 overflow-x-hidden; }
        }
        
        .text-stroke { -webkit-text-stroke: 1px rgba(0,0,0,0.5); color: transparent; }
        .dark .text-stroke { -webkit-text-stroke: 1px rgba(255,255,255,0.5); color: transparent; }
        
        .nav-link { @apply flex items-center gap-4 px-8 py-3 text-black/50 dark:text-white/40 hover:text-accent dark:hover:text-accent transition-all duration-300 border-l-4 border-transparent hover:border-accent hover:bg-accent/5; }
        .nav-link.active { @apply text-accent border-accent bg-accent/5 font-bold; }

        .saas-card {
            @apply bg-white dark:bg-[#151515] p-6 sm:p-10 rounded-[2rem] 
                   border border-black/[0.05] dark:border-white/5 
                   shadow-[0_15px_35px_-5px_rgba(0,0,0,0.05)] dark:shadow-none 
                   transition-all duration-500;
        }

        ::-webkit-scrollbar { width: 4px; height: 4px; }
        ::-webkit-scrollbar-track { @apply bg-[#E5E7EB] dark:bg-[#1A1A1A] rounded-full; }
        ::-webkit-scrollbar-thumb { @apply bg-black/20 dark:bg-white/10 rounded-full transition-colors hover:bg-accent dark:hover:bg-accent; }
        * { scrollbar-width: thin; scrollbar-color: rgba(0,0,0,0.2) transparent; }
        .dark * { scrollbar-color: rgba(255,255,255,0.1) transparent; }

        .anim-delay-100 { animation-delay: 100ms; opacity: 0; }
        .anim-delay-300 { animation-delay: 300ms; opacity: 0; }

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

    <aside id="sidebar" class="fixed inset-y-0 left-0 z-50 w-72 lg:relative lg:translate-x-0 transform -translate-x-full transition-transform duration-300 flex flex-col border-r border-black/10 dark:border-white/5 bg-white dark:bg-[#0F0F0F]">
        <div class="p-8 flex justify-between items-center">
            <img src="../public/assets/img/HustleLogoBlack.png" alt="Logo" class="h-8 w-auto dark:invert opacity-90">
            <button onclick="toggleSidebar()" class="lg:hidden text-2xl text-accent"><i class='bx bx-x'></i></button>
        </div>

        <nav class="flex-1 overflow-y-auto pb-10">
            <p class="px-8 text-[9px] uppercase tracking-[0.4em] font-bold text-black/20 dark:text-white/10 mb-2">Main</p>
            <a href="owner_dashboard.php" class="nav-link">
                <i class='bx bxs-home-circle text-xl'></i>
                <span class="text-[11px] uppercase tracking-[0.2em]">Home</span>
            </a>
            <a href="owner_stats.php" class="nav-link">
                <i class='bx bx-line-chart text-xl'></i>
                <span class="text-[11px] uppercase tracking-[0.2em]">Overall Sales</span>
            </a>
            <a href="owner_notif.php" class="nav-link">
                <i class='bx bx-bell text-xl'></i>
                <span class="text-[11px] uppercase tracking-[0.2em]">Notifications</span>
            </a>

            <p class="px-8 text-[9px] uppercase tracking-[0.4em] font-bold text-black/20 dark:text-white/10 mb-2 mt-6">Store Inventory</p>
            <a href="owner_additems.php" class="nav-link">
                <i class='bx bx-plus-circle text-xl'></i>
                <span class="text-[11px] uppercase tracking-[0.2em]">Add Items</span>
            </a>
            <a href="owner_viewstocks.php" class="nav-link">
                <i class='bx bx-package text-xl'></i>
                <span class="text-[11px] uppercase tracking-[0.2em]">Inventory / Stock</span>
            </a>

            <p class="px-8 text-[9px] uppercase tracking-[0.4em] font-bold text-black/20 dark:text-white/10 mb-2 mt-6">Histories</p>
            <a href="owner_paymenthistory.php" class="nav-link">
                <i class='bx bx-receipt text-xl'></i>
                <span class="text-[11px] uppercase tracking-[0.2em]">Payment History</span>
            </a>
            <a href="owner_schedules.php" class="nav-link">
                <i class='bx bx-history text-xl'></i>
                <span class="text-[11px] uppercase tracking-[0.2em]">Booking History</span>
            </a>

            <p class="px-8 text-[9px] uppercase tracking-[0.4em] font-bold text-black/20 dark:text-white/10 mb-2 mt-6">Management</p>
            <a href="owner_editmembership.php" class="nav-link">
                <i class='bx bx-id-card text-xl'></i>
                <span class="text-[11px] uppercase tracking-[0.2em]">Edit Membership Plan</span>
            </a>
            <a href="owner_management.php" class="nav-link">
                <i class='bx bx-group text-xl'></i>
                <span class="text-[11px] uppercase tracking-[0.2em]">Staff Management</span>
            </a>
            <a href="owner_messages.php" class="nav-link">
                <i class='bx bx-message-square-dots text-xl'></i>
                <span class="text-[11px] uppercase tracking-[0.2em]">Messages</span>
            </a>
    
            <p class="px-8 text-[9px] uppercase tracking-[0.4em] font-bold text-black/20 dark:text-white/10 mb-3 mt-8">Profile Settings</p>
            <a href="owner_profile.php" class="nav-link active">
                 <i class='bx bx-cog text-xl'></i>
                 <span class="text-[11px] uppercase tracking-[0.2em]">Settings</span>
            </a>
        </nav>

        <div class="p-8 border-t border-black/10 dark:border-white/5">
            <a href="../auth/logout.php" class="flex items-center gap-4 text-red-600 hover:text-red-500 transition-colors uppercase tracking-[0.2em] text-[10px] font-bold">
                <i class='bx bx-power-off text-xl'></i> Log out
            </a>
        </div>
    </aside>

    <main class="flex-1 flex flex-col min-w-0 h-full relative">
        <header class="h-16 shrink-0 border-b border-black/10 dark:border-white/5 bg-white/90 dark:bg-[#0F0F0F]/80 backdrop-blur-md flex items-center justify-between px-6 md:px-10 z-40 sticky top-0">
            <div class="flex items-center gap-4">
                <button onclick="toggleSidebar()" class="lg:hidden text-2xl text-accent"><i class='bx bx-menu-alt-left'></i></button>
                <h1 class="text-xl font-display text-black dark:text-white uppercase tracking-tight">Owner <span class="italic text-stroke">Terminal</span></h1>
            </div>

            <div class="flex items-center gap-4 md:gap-5">
                <div id="notifBtnContainer" class="relative">
                    <button onclick="toggleNotif()" class="w-9 h-9 md:w-10 md:h-10 rounded-full border border-black/10 dark:border-white/10 flex items-center justify-center text-black/60 hover:text-accent dark:text-white/60 dark:hover:text-accent transition-all bg-white dark:bg-[#121212] shadow-sm hover:shadow-md relative group">
                        <i id="bellIcon" class='bx bx-bell text-base md:text-lg <?php echo ($unread_count > 0) ? "animate-bell" : ""; ?>'></i>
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
                                <p class="text-xs uppercase tracking-wider font-medium">No alerts yet</p>
                            </div>
                            <?php else: ?>
                                <?php foreach($notif_bell as $notif): ?>
                                <div data-id="<?php echo $notif['id']; ?>" class="flex items-start justify-between gap-4 p-5 hover:bg-black/[0.02] dark:hover:bg-white/[0.02] transition-all relative group/item <?php echo !$notif['is_unread'] ? 'opacity-60' : ''; ?>">
                                    <div class="flex gap-4 min-w-0 flex-1">
                                        <div class="w-10 h-10 rounded-xl <?php echo $notif['icon_bg']; ?> flex items-center justify-center shrink-0 shadow-sm <?php echo $notif['icon_color']; ?>">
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
                                                <i class='bx bx-time-five text-[10px]'></i> <?php echo $notif['time_ago']; ?>
                                            </p>
                                        </div>
                                    </div>
                                    <div class="flex flex-col gap-1 items-center shrink-0">
                                        <?php if($notif['is_unread']): ?>
                                        <button onclick="markItemAsRead(event, this, <?php echo $notif['id']; ?>)" class="w-8 h-8 rounded-xl border border-black/5 dark:border-white/5 bg-black/[0.02] dark:bg-white/[0.02] hover:bg-green-500/10 hover:text-green-500 dark:hover:bg-green-500/20 dark:hover:text-green-400 flex items-center justify-center text-black/30 dark:text-white/30 transition-all shadow-sm group/btn tooltip" title="Mark Read">
                                            <i class='bx bx-check text-base group-hover/btn:scale-125 transition-transform'></i>
                                        </button>
                                        <?php endif; ?>
                                        <button onclick="clearDropdownItem(event, this, <?php echo $notif['id']; ?>)" class="w-8 h-8 rounded-xl border border-black/5 dark:border-white/5 bg-black/[0.02] dark:bg-white/[0.02] hover:bg-red-500/10 hover:text-red-500 dark:hover:bg-red-500/20 dark:hover:text-red-400 flex items-center justify-center text-black/30 dark:text-white/30 transition-all shadow-sm tooltip" title="Clear">
                                            <i class='bx bx-x text-base'></i>
                                        </button>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>

                        <div class="p-4 bg-black/[0.02] dark:bg-white/[0.02] text-center hover:bg-accent/5 border-t border-black/5 dark:border-white/5 transition-colors">
                            <a href="owner_notif.php" class="text-[10px] uppercase tracking-[0.2em] font-bold text-black/40 dark:text-white/40 hover:text-accent dark:hover:text-accent transition-colors block w-full">View All Notifications</a>
                        </div>
                    </div>
                </div>
            </div>
        </header>

        <div class="flex-1 overflow-y-auto p-4 md:p-10 lg:p-12 relative">
            
            <div class="absolute top-0 right-0 w-[300px] h-[300px] bg-accent/5 rounded-full blur-[80px] pointer-events-none"></div>

            <section class="mb-8 md:mb-12 animate-fade-in-up">
                <div class="flex flex-col xl:flex-row xl:items-end justify-between gap-4 md:gap-6">
                    <div>
                        <p class="text-accent text-[10px] uppercase tracking-[0.4em] font-bold mb-2">Identity Configuration</p>
                        <h2 class="text-4xl md:text-7xl font-display leading-[0.9] text-black dark:text-white uppercase tracking-tight">
                            Profile <span class="text-stroke italic">Settings.</span>
                        </h2>
                    </div>
                    <p class="text-[10px] md:text-sm text-black/40 dark:text-white/40 max-w-md font-medium leading-relaxed xl:text-right">
                        View and update your personal details, credentials, and visual appearance to keep your terminal secure.
                    </p>
                </div>
            </section>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 lg:gap-8 animate-fade-in-up anim-delay-100 max-w-7xl">
                
                <div class="lg:col-span-5 relative">
                    <div class="saas-card p-0 overflow-hidden flex flex-col h-full relative">
                        
                        <div class="h-40 w-full bg-gradient-to-b from-[#C6A664] to-[#2a2a2a] relative">
                            <div class="absolute top-5 right-5 bg-white/20 backdrop-blur-md px-4 py-1.5 rounded-full text-[9px] text-white font-bold tracking-widest uppercase border border-white/30 shadow-sm flex items-center gap-1.5">
                                <i class='bx bx-crown text-sm'></i> OWNER ACCESS
                            </div>
                        </div>

                        <div class="flex justify-center -mt-20 relative z-10">
                            <?php if ($profile_pic_path): ?>
                                <img id="profileAvatar" src="<?php echo $profile_pic_path; ?>" alt="Profile Image" onclick="openLightbox()" class="w-36 h-36 rounded-full border-[6px] border-white dark:border-[#121212] object-cover bg-black/10 shadow-lg cursor-pointer transition-transform hover:scale-105">
                            <?php else: ?>
                                <div class="w-36 h-36 rounded-full border-[6px] border-white dark:border-[#121212] bg-[#F0F2F5] dark:bg-[#1A1A1A] flex items-center justify-center shadow-lg cursor-pointer transition-transform hover:scale-105" onclick="openLightbox()">
                                    <i id="avatar-icon" class='bx bx-user text-6xl opacity-30'></i>
                                    <img id="profileAvatar" src="" class="w-full h-full object-cover hidden rounded-full">
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="text-center mt-5 px-6">
                            <h3 id="headerUsername" class="font-display text-3xl uppercase tracking-wider text-black dark:text-white"><?php echo htmlspecialchars($username); ?></h3>
                            <p class="text-[10px] text-black/50 dark:text-white/40 font-semibold tracking-widest uppercase mt-1 flex items-center justify-center gap-1.5">
                                <i class='bx bx-envelope text-xs'></i> <?php echo htmlspecialchars($email); ?>
                            </p>
                        </div>

                        <div class="flex-1"></div> 

                        <div class="mt-8 mx-6">
                            <input type="file" name="profile_image" id="file-upload" accept=".jpg, .jpeg, .png, .webp" class="hidden" required>
                            
                            <label for="file-upload" class="flex items-center gap-4 bg-black/[0.02] dark:bg-white/[0.02] border border-black/10 dark:border-white/10 rounded-2xl p-4 cursor-pointer hover:border-accent dark:hover:border-accent hover:bg-black/5 dark:hover:bg-white/5 transition-all group">
                                <div class="w-12 h-12 rounded-xl bg-black/5 dark:bg-white/5 flex items-center justify-center shrink-0 group-hover:bg-accent/10 transition-colors">
                                    <i class='bx bx-camera text-xl text-black/60 dark:text-white/60 group-hover:text-accent'></i>
                                </div>
                                <div class="flex-1 overflow-hidden">
                                    <p class="text-xs font-bold text-black dark:text-white uppercase tracking-wider">Update Picture</p>
                                    <p id="file-name" class="text-[9px] text-black/40 dark:text-white/40 uppercase tracking-widest mt-0.5 truncate">JPG, PNG, WEBP</p>
                                </div>
                            </label>
                        </div>

                        <button type="button" id="saveImageBtn" class="mt-4 mb-6 mx-6 bg-accent text-darker py-4 rounded-2xl font-bold text-[11px] uppercase tracking-[0.2em] hover:bg-accent/90 transition-colors shadow-md hover:shadow-lg active:scale-95 flex items-center justify-center gap-2 disabled:opacity-50 disabled:cursor-not-allowed">
                            Save Profile Image
                        </button>

                    </div>
                </div>

                <div class="lg:col-span-7 saas-card flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between border-b border-black/5 dark:border-white/5 pb-4 mb-6">
                            <h4 class="font-display text-2xl uppercase tracking-wide text-black dark:text-white">Account Info</h4>
                        </div>

                        <div class="space-y-6">
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                                
                                <div class="space-y-2">
                                    <label class="text-[10px] font-bold uppercase tracking-widest text-black/50 dark:text-white/50 px-1 flex items-center gap-2">
                                        <i class='bx bx-user'></i> Username
                                    </label>
                                    <input type="text" id="usernameInput" value="<?php echo htmlspecialchars($username); ?>" <?php echo $can_edit_username ? '' : 'readonly'; ?> class="w-full <?php echo $can_edit_username ? 'bg-black/[0.03] dark:bg-white/[0.02] border border-black/10 dark:border-white/10 text-black dark:text-white focus:outline-none focus:border-accent dark:focus:border-accent focus:bg-white dark:focus:bg-black/20 cursor-text' : 'bg-black/5 dark:bg-white/5 border border-transparent text-black/50 dark:text-white/50 cursor-not-allowed'; ?> rounded-xl px-4 py-3.5 text-xs sm:text-sm transition-all shadow-inner">
                                    <p class="text-[9px] mt-1 <?php echo $can_edit_username ? 'text-black/40 dark:text-white/40' : 'text-orange-500 font-bold'; ?> uppercase tracking-widest px-1">
                                        <?php echo $username_msg; ?>
                                    </p>
                                </div>
                                
                                <div class="space-y-2">
                                    <label class="text-[10px] font-bold uppercase tracking-widest text-black/50 dark:text-white/50 px-1 flex items-center gap-2">
                                        <i class='bx bx-envelope'></i> Email Address
                                    </label>
                                    <input type="email" value="<?php echo htmlspecialchars($email); ?>" readonly title="Email cannot be changed" class="w-full bg-black/5 dark:bg-white/5 border border-transparent rounded-xl px-4 py-3.5 text-xs sm:text-sm text-black/50 dark:text-white/50 cursor-not-allowed shadow-inner transition-all">
                                </div>
                            </div>

                            <div class="space-y-2">
                                <label class="text-[10px] font-bold uppercase tracking-widest text-black/50 dark:text-white/50 px-1 flex items-center gap-2">
                                    <i class='bx bx-phone'></i> Phone Number
                                </label>
                                <input type="text" id="phoneInput" value="<?php echo htmlspecialchars($phone); ?>" placeholder="+63 9XX XXX XXXX" class="w-full bg-black/[0.03] dark:bg-white/[0.02] border border-black/10 dark:border-white/10 rounded-xl px-4 py-3.5 text-xs sm:text-sm text-black dark:text-white focus:outline-none focus:border-accent dark:focus:border-accent focus:bg-white dark:focus:bg-black/20 transition-all shadow-inner">
                            </div>
                        </div>

                        <div class="border-t border-black/5 dark:border-white/5 pt-6 mt-8">
                            <h5 class="text-[10px] font-bold uppercase tracking-widest text-black/50 dark:text-white/50 px-1 mb-4 flex items-center gap-2"><i class='bx bx-palette'></i> Terminal Appearance</h5>
                            <div class="flex items-center justify-between bg-black/[0.03] dark:bg-white/[0.02] border border-black/10 dark:border-white/10 rounded-xl px-5 py-4">
                                <div>
                                    <span class="text-xs sm:text-sm font-semibold text-black dark:text-white uppercase tracking-wider">Dark Mode</span>
                                    <p class="text-[9px] text-black/40 dark:text-white/40 mt-0.5 tracking-widest uppercase">Adjust system color scheme</p>
                                </div>
                                <label class="relative inline-flex items-center cursor-pointer">
                                    <input type="checkbox" id="darkModeToggle" class="sr-only peer">
                                    <div class="w-12 h-6 bg-black/20 peer-focus:outline-none rounded-full peer dark:bg-white/10 peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-accent"></div>
                                </label>
                            </div>
                        </div>

                    </div>

                    <div class="pt-6 mt-8 border-t border-black/5 dark:border-white/5 flex justify-end">
                        <button type="button" id="saveInfoBtn" class="w-full sm:w-auto bg-black dark:bg-white text-white dark:text-black text-[11px] font-bold uppercase tracking-widest px-8 py-4 rounded-xl shadow-md transition-all hover:-translate-y-0.5 active:scale-95 flex items-center justify-center gap-2">
                            <i class='bx bx-save text-lg'></i> Save Changes
                        </button>
                    </div>
                </div>

            </div>

            <footer class="mt-20 py-10 border-t border-black/5 dark:border-white/5 flex flex-col md:flex-row justify-between items-center opacity-30 gap-6">
                <p class="text-[9px] uppercase tracking-[0.8em] font-black">Hustle Friends Co. ® 2026</p>
                <div class="flex gap-8">
                    <p class="text-[9px] uppercase tracking-[0.2em] font-bold italic text-accent">Work Hard</p>
                    <p class="text-[9px] uppercase tracking-[0.2em] font-bold italic text-accent">Stay Sharp</p>
                </div>
            </footer>
        </div>
    </main>

    <div id="overlay" onclick="toggleSidebar()" class="fixed inset-0 bg-black/60 backdrop-blur-sm z-40 hidden transition-opacity duration-300"></div>

    <div id="imageLightbox" class="fixed inset-0 z-[100] bg-black/90 backdrop-blur-sm hidden flex items-center justify-center opacity-0 transition-opacity duration-300 cursor-pointer" onclick="closeLightbox()">
        <button class="absolute top-6 right-6 text-white hover:text-accent text-4xl transition-colors focus:outline-none">&times;</button>
        <img id="lightboxImage" src="" alt="Zoomed Profile" class="max-w-[90%] max-h-[90%] object-contain rounded-2xl shadow-2xl scale-95 transition-transform duration-300" onclick="event.stopPropagation()">
    </div>

    <div id="toastNotification" class="fixed bottom-10 right-10 z-[200] transform translate-y-20 opacity-0 transition-all duration-300 bg-white dark:bg-[#1A1A1A] border border-black/10 dark:border-white/10 shadow-2xl rounded-2xl p-4 flex items-center gap-3">
        <div class="w-10 h-10 rounded-full bg-green-500/10 flex items-center justify-center text-green-500 shrink-0">
            <i class='bx bx-check text-2xl'></i>
        </div>
        <div>
            <h4 class="text-xs font-bold text-black dark:text-white uppercase tracking-wider" id="toastTitle">Update Successful</h4>
            <p class="text-[10px] text-black/50 dark:text-white/40 font-medium mt-0.5" id="toastMessage">Your changes have been saved.</p>
        </div>
    </div>

    <script>
        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            const overlay = document.getElementById('overlay');
            sidebar.classList.toggle('-translate-x-full');
            overlay.classList.toggle('hidden');
        }

        // ================= DARK MODE TOGGLE (INSIDE CARD) ================= //
        const themeToggleBtn = document.getElementById('darkModeToggle');
        
        // Initialize switch state
        if (document.documentElement.classList.contains('dark')) {
            themeToggleBtn.checked = true;
        }

        themeToggleBtn.addEventListener('change', function() {
            if (this.checked) {
                document.documentElement.classList.add('dark');
                localStorage.setItem('color-theme', 'dark');
            } else {
                document.documentElement.classList.remove('dark');
                localStorage.setItem('color-theme', 'light');
            }
        });

        // ================= IMAGE UPLOAD PREVIEW & AJAX LOGIC ================= //
        const fileInput = document.getElementById('file-upload');
        const profileAvatar = document.getElementById('profileAvatar');
        const saveImageBtn = document.getElementById('saveImageBtn');

        fileInput.addEventListener('change', function(e) {
            var fileName = e.target.files[0] ? e.target.files[0].name : 'JPG, PNG, WEBP';
            document.getElementById('file-name').textContent = fileName;
            
            if(e.target.files[0]) {
                var reader = new FileReader();
                reader.onload = function(event) {
                    profileAvatar.src = event.target.result;
                    profileAvatar.classList.remove('hidden');
                    profileAvatar.classList.add('rounded-full');
                    
                    var icon = document.getElementById('avatar-icon');
                    if(icon) icon.classList.add('hidden');
                }
                reader.readAsDataURL(e.target.files[0]);
            }
        });

        saveImageBtn.addEventListener('click', function() {
            const file = fileInput.files[0];
            
            if (!file) {
                showToastError('Please select a new image first.');
                return;
            }

            const formData = new FormData();
            formData.append('profile_pic', file);

            const originalText = saveImageBtn.innerHTML;
            saveImageBtn.innerHTML = "<i class='bx bx-loader-alt bx-spin text-lg'></i> Saving...";
            saveImageBtn.disabled = true;

            fetch('owner_profile.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                saveImageBtn.innerHTML = originalText;
                saveImageBtn.disabled = false;
                
                if (data.success) {
                    showToastSuccess('Your profile image has been saved.');
                    profileAvatar.src = data.new_image_path; 
                } else {
                    showToastError(data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                saveImageBtn.innerHTML = originalText;
                saveImageBtn.disabled = false;
                showToastError('An error occurred while uploading.');
            });
        });

        // ================= ACCOUNT INFO AJAX SAVE LOGIC ================= //
        const saveInfoBtn = document.getElementById('saveInfoBtn');
        saveInfoBtn.addEventListener('click', function() {
            const usernameInput = document.getElementById('usernameInput').value;
            const phoneInput = document.getElementById('phoneInput').value;
            
            const originalText = saveInfoBtn.innerHTML;
            saveInfoBtn.innerHTML = "<i class='bx bx-loader-alt bx-spin text-lg'></i> Saving...";
            saveInfoBtn.disabled = true;

            const formData = new FormData();
            formData.append('update_info', '1');
            formData.append('username', usernameInput);
            formData.append('phone', phoneInput);

            fetch('owner_profile.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                saveInfoBtn.innerHTML = originalText;
                saveInfoBtn.disabled = false;
                
                if (data.success) {
                    showToastSuccess(data.message);
                    document.getElementById('headerUsername').innerText = usernameInput;
                    setTimeout(() => { location.reload(); }, 2000); // Reload to lock the field if username changed
                } else {
                    showToastError(data.message);
                }
            })
            .catch(error => {
                saveInfoBtn.innerHTML = originalText;
                saveInfoBtn.disabled = false;
                showToastError('An error occurred while saving.');
            });
        });

        // ================= TOAST LOGIC ================= //
        function showToastSuccess(message) {
            const toast = document.getElementById('toastNotification');
            const iconBox = toast.querySelector('.rounded-full');
            const icon = toast.querySelector('.bx');
            
            iconBox.className = "w-10 h-10 rounded-full bg-green-500/10 flex items-center justify-center text-green-500 shrink-0";
            icon.className = "bx bx-check text-2xl";
            
            document.getElementById('toastTitle').innerText = "Update Successful";
            document.getElementById('toastMessage').innerText = message;
            
            displayToast(toast);
        }

        function showToastError(message) {
            const toast = document.getElementById('toastNotification');
            const iconBox = toast.querySelector('.rounded-full');
            const icon = toast.querySelector('.bx');
            
            iconBox.className = "w-10 h-10 rounded-full bg-red-500/10 flex items-center justify-center text-red-500 shrink-0";
            icon.className = "bx bx-x text-2xl";
            
            document.getElementById('toastTitle').innerText = "Update Failed";
            document.getElementById('toastMessage').innerText = message;
            
            displayToast(toast);
        }

        function displayToast(toast) {
            toast.classList.remove('hidden', 'translate-y-20', 'opacity-0');
            toast.classList.add('translate-y-0', 'opacity-100');

            setTimeout(() => {
                toast.classList.remove('translate-y-0', 'opacity-100');
                toast.classList.add('translate-y-20', 'opacity-0');
            }, 4000); 
        }

        // ================= LIGHTBOX LOGIC ================= //
        const lightbox = document.getElementById('imageLightbox');
        const lightboxImg = document.getElementById('lightboxImage');

        function openLightbox() {
            if(!profileAvatar.src || profileAvatar.classList.contains('hidden')) return;
            lightboxImg.src = profileAvatar.src;
            lightbox.classList.remove('hidden');
            void lightbox.offsetWidth; 
            lightbox.classList.remove('opacity-0');
            lightboxImg.classList.remove('scale-95');
            lightboxImg.classList.add('scale-100');
        }

        function closeLightbox() {
            lightbox.classList.add('opacity-0');
            lightboxImg.classList.remove('scale-100');
            lightboxImg.classList.add('scale-95');
            setTimeout(() => {
                lightbox.classList.add('hidden');
            }, 300);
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
        
        function decreaseUnreadCount() {
            const textBadge = document.getElementById('dropdownCountBadge');
            if(textBadge) {
                let currentCount = parseInt(textBadge.textContent) || 0;
                if (currentCount > 0) {
                    currentCount--;
                    updateBadges(currentCount);
                }
            }
        }

        function checkDropdownEmptyState() {
            const dropItems = document.querySelectorAll('#notifContainer .group\\/item');
            if(dropItems.length === 0) {
                const container = document.getElementById('notifContainer');
                container.innerHTML = `
                <div class="p-8 text-center text-black/40 dark:text-white/40">
                    <i class='bx bx-bell-off text-4xl mb-3 text-black/20 dark:text-white/20 animate-pulse'></i>
                    <p class="text-xs uppercase tracking-wider font-medium">No alerts yet</p>
                </div>`;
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
            
            buttonElement.remove();
            item.classList.add('opacity-60');

            decreaseUnreadCount();

            fetch('owner_notif.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'mark_read_id=' + id
            });
        }
        
        function clearDropdownItem(event, buttonElement, id) {
            event.stopPropagation();
            const item = buttonElement.closest('.group\\/item');
            
            if (item.querySelector('.unread-dot')) {
                decreaseUnreadCount();
            }

            item.style.transition = 'all 0.3s';
            item.style.opacity = '0';
            item.style.transform = 'translateX(20px)';
            
            setTimeout(() => {
                item.remove();
                checkDropdownEmptyState();
            }, 300);

            fetch('owner_notif.php', { method: 'POST', headers: { 'Content-Type': 'application/x-www-form-urlencoded' }, body: 'clear_id=' + id });
        }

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