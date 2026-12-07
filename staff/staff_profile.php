<?php
session_start();
date_default_timezone_set('Asia/Manila');
require_once("../config/db.php");

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'staff') {
    header("Location: ../auth/login.php");
    exit;
}

$user_id = (int) $_SESSION['user_id'];
$page_title = "MY PROFILE ® HUSTLE FRIENDS";

function staff_profile_response($success, $message, $extra = [])
{
    header('Content-Type: application/json');
    echo json_encode(array_merge(['success' => $success, 'message' => $message], $extra));
    exit;
}

function log_staff_profile_action($conn, $user_id, $username, $action, $details)
{
    $role = 'staff';
    $log_stmt = $conn->prepare("INSERT INTO activity_logs (user_id, username, role, action_type, details, created_at) VALUES (?, ?, ?, ?, ?, NOW())");
    if (!$log_stmt) {
        error_log("Unable to prepare staff profile activity log: " . $conn->error);
        return;
    }

    $log_stmt->bind_param("issss", $user_id, $username, $role, $action, $details);
    if (!$log_stmt->execute()) {
        error_log("Unable to save staff profile activity log: " . $log_stmt->error);
    }
    $log_stmt->close();
}

$column_checks = [
    'profile_image' => "ALTER TABLE users ADD profile_image VARCHAR(255) DEFAULT 'default.png'",
    'last_username_change' => "ALTER TABLE users ADD last_username_change DATETIME NULL",
    'phone' => "ALTER TABLE users ADD phone VARCHAR(50) NULL",
];

foreach ($column_checks as $column => $alter_sql) {
    $check = $conn->query("SHOW COLUMNS FROM users LIKE '" . $conn->real_escape_string($column) . "'");
    if ($check && $check->num_rows === 0 && !$conn->query($alter_sql)) {
        error_log("Unable to add users.$column: " . $conn->error);
    } elseif (!$check) {
        error_log("Unable to check users.$column: " . $conn->error);
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['profile_pic'])) {
    $file = $_FILES['profile_pic'];
    if (!isset($file['error']) || $file['error'] !== UPLOAD_ERR_OK) {
        staff_profile_response(false, 'Please choose a valid image to upload.');
    }
    if ($file['size'] > 5 * 1024 * 1024) {
        staff_profile_response(false, 'The image must be 5 MB or smaller.');
    }

    $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $allowed_mimes = [
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png' => 'image/png',
        'webp' => 'image/webp',
    ];
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime_type = $finfo ? finfo_file($finfo, $file['tmp_name']) : '';
    unset($finfo);

    if (!isset($allowed_mimes[$extension]) || $allowed_mimes[$extension] !== $mime_type) {
        staff_profile_response(false, 'Only valid JPG, PNG, and WEBP images are allowed.');
    }

    $upload_dir = __DIR__ . '/../public/assets/uploads/profiles/';
    if (!is_dir($upload_dir) && !mkdir($upload_dir, 0775, true) && !is_dir($upload_dir)) {
        error_log("Unable to create staff profile upload directory: " . $upload_dir);
        staff_profile_response(false, 'The profile image could not be saved right now.');
    }

    $new_filename = 'staff_' . $user_id . '_' . bin2hex(random_bytes(8)) . '.' . $extension;
    $target_file = $upload_dir . $new_filename;
    if (!move_uploaded_file($file['tmp_name'], $target_file)) {
        staff_profile_response(false, 'The profile image could not be uploaded. Please try again.');
    }

    $image_stmt = $conn->prepare("UPDATE users SET profile_image = ? WHERE id = ?");
    if (!$image_stmt) {
        unlink($target_file);
        error_log("Unable to prepare staff profile image update: " . $conn->error);
        staff_profile_response(false, 'The profile image could not be saved right now.');
    }

    $image_stmt->bind_param("si", $new_filename, $user_id);
    if (!$image_stmt->execute()) {
        $image_stmt->close();
        unlink($target_file);
        error_log("Unable to update staff profile image: " . $conn->error);
        staff_profile_response(false, 'The profile image could not be saved right now.');
    }
    $image_stmt->close();

    log_staff_profile_action($conn, $user_id, $_SESSION['username'], 'Profile Update', 'Uploaded a new profile picture.');
    staff_profile_response(true, 'Your profile image has been saved.', [
        'new_image_path' => '../public/assets/uploads/profiles/' . rawurlencode($new_filename),
    ]);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_info'])) {
    $new_username = trim(isset($_POST['username']) ? $_POST['username'] : '');
    $new_phone = trim(isset($_POST['phone']) ? $_POST['phone'] : '');
    if ($new_username === '' || strlen($new_username) > 50 || strlen($new_phone) > 50) {
        staff_profile_response(false, 'Enter a username and a phone number no longer than 50 characters.');
    }

    $current_stmt = $conn->prepare("SELECT username, last_username_change FROM users WHERE id = ?");
    if (!$current_stmt) {
        error_log("Unable to prepare staff account lookup: " . $conn->error);
        staff_profile_response(false, 'Your account details could not be updated right now.');
    }
    $current_stmt->bind_param("i", $user_id);
    if (!$current_stmt->execute()) {
        error_log("Unable to load staff account details: " . $current_stmt->error);
        $current_stmt->close();
        staff_profile_response(false, 'Your account details could not be updated right now.');
    }
    $current_user = $current_stmt->get_result()->fetch_assoc();
    $current_stmt->close();

    if (!$current_user) {
        staff_profile_response(false, 'Your account could not be found. Please sign in again.');
    }

    $username_changed = $current_user['username'] !== $new_username;
    if ($username_changed && !empty($current_user['last_username_change'])) {
        $last_change_time = strtotime($current_user['last_username_change']);
        $days_elapsed = (int) floor((time() - $last_change_time) / 86400);
        if ($days_elapsed < 30) {
            staff_profile_response(false, 'You can change your username again in ' . (30 - $days_elapsed) . ' days.');
        }
    }

    if ($username_changed) {
        $duplicate_stmt = $conn->prepare("SELECT id FROM users WHERE username = ? AND id <> ? LIMIT 1");
        if (!$duplicate_stmt) {
            error_log("Unable to prepare staff username check: " . $conn->error);
            staff_profile_response(false, 'Your account details could not be updated right now.');
        }
        $duplicate_stmt->bind_param("si", $new_username, $user_id);
        if (!$duplicate_stmt->execute()) {
            error_log("Unable to check staff username: " . $duplicate_stmt->error);
            $duplicate_stmt->close();
            staff_profile_response(false, 'Your account details could not be updated right now.');
        }
        $username_exists = $duplicate_stmt->get_result()->num_rows > 0;
        $duplicate_stmt->close();
        if ($username_exists) {
            staff_profile_response(false, 'That username is already in use.');
        }

        $update_stmt = $conn->prepare("UPDATE users SET username = ?, phone = ?, last_username_change = NOW() WHERE id = ?");
        if (!$update_stmt) {
            error_log("Unable to prepare staff profile update: " . $conn->error);
            staff_profile_response(false, 'Your account details could not be updated right now.');
        }
        $update_stmt->bind_param("ssi", $new_username, $new_phone, $user_id);
    } else {
        $update_stmt = $conn->prepare("UPDATE users SET phone = ? WHERE id = ?");
        if (!$update_stmt) {
            error_log("Unable to prepare staff phone update: " . $conn->error);
            staff_profile_response(false, 'Your account details could not be updated right now.');
        }
        $update_stmt->bind_param("si", $new_phone, $user_id);
    }

    if (!$update_stmt->execute()) {
        error_log("Unable to update staff profile details: " . $update_stmt->error);
        $update_stmt->close();
        staff_profile_response(false, 'Your account details could not be updated. Please try again.');
    }
    $update_stmt->close();

    if ($username_changed) {
        $_SESSION['username'] = $new_username;
    }
    log_staff_profile_action($conn, $user_id, $new_username, 'Profile Update', 'Updated account profile details.');
    staff_profile_response(true, 'Profile details successfully updated.');
}

$user_stmt = $conn->prepare("SELECT username, email, phone, last_username_change, COALESCE(profile_image, 'default.png') AS profile_image FROM users WHERE id = ?");
if (!$user_stmt) {
    error_log("Unable to prepare staff profile fetch: " . $conn->error);
    http_response_code(500);
    exit('Profile details could not be loaded.');
}
$user_stmt->bind_param("i", $user_id);
if (!$user_stmt->execute()) {
    error_log("Unable to load staff profile: " . $user_stmt->error);
    $user_stmt->close();
    http_response_code(500);
    exit('Profile details could not be loaded.');
}
$user_data = $user_stmt->get_result()->fetch_assoc();
$user_stmt->close();
if (!$user_data) {
    header("Location: ../auth/logout.php");
    exit;
}

$username = $user_data['username'];
$email = $user_data['email'];
$phone = isset($user_data['phone']) ? $user_data['phone'] : '';
$last_change = $user_data['last_username_change'];
$can_edit_username = true;
$username_msg = "You can change your username once every 30 days.";
if (!empty($last_change)) {
    $days_elapsed = (int) floor((time() - strtotime($last_change)) / 86400);
    if ($days_elapsed < 30) {
        $can_edit_username = false;
        $username_msg = "You can change your username again in " . (30 - $days_elapsed) . " days.";
    }
}

$profile_filename = basename($user_data['profile_image']);
$profile_pic_path = ($profile_filename !== 'default.png' && is_file(__DIR__ . '/../public/assets/uploads/profiles/' . $profile_filename))
    ? '../public/assets/uploads/profiles/' . rawurlencode($profile_filename)
    : '';
?>
<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="utf-8" />
    <meta content="width=device-width, initial-scale=1.0" name="viewport" />
    <title><?php echo htmlspecialchars($page_title, ENT_QUOTES, 'UTF-8'); ?></title>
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
    <link href="https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            darkMode: "class",
            theme: {
                extend: {
                    colors: { accent: "#C6A664", darker: "#0A0A0A", panel: "#121212" },
                    fontFamily: { display: ["Bebas Neue", "cursive"], body: ["Poppins", "sans-serif"] },
                    animation: { 'fade-in-up': 'fadeInUp 0.8s cubic-bezier(0.16, 1, 0.3, 1) forwards' },
                    keyframes: {
                        fadeInUp: {
                            '0%': { opacity: '0', transform: 'translateY(20px)' },
                            '100%': { opacity: '1', transform: 'translateY(0)' },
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
        .nav-link { @apply flex items-center gap-4 px-8 py-3 text-black/50 dark:text-white/40 hover:text-accent dark:hover:text-accent transition-all duration-300 border-l-4 border-transparent hover:border-accent hover:bg-accent/5; }
        .nav-link.active { @apply text-accent border-accent bg-accent/5 font-bold; }
        .glass-panel { @apply bg-white/60 dark:bg-panel/60 backdrop-blur-2xl border border-white/40 dark:border-white/5 shadow-xl; }
        ::-webkit-scrollbar { width: 4px; height: 4px; }
        ::-webkit-scrollbar-track { @apply bg-[#E5E7EB] dark:bg-[#1A1A1A] rounded-full; }
        ::-webkit-scrollbar-thumb { @apply bg-black/20 dark:bg-white/10 rounded-full transition-colors hover:bg-accent dark:hover:bg-accent; }
        * { scrollbar-width: thin; scrollbar-color: rgba(0,0,0,0.2) transparent; }
        .dark * { scrollbar-color: rgba(255,255,255,0.1) transparent; }
        .anim-delay-100 { animation-delay: 100ms; opacity: 0; }
        .anim-delay-300 { animation-delay: 300ms; opacity: 0; }
        .text-stroke { -webkit-text-stroke: 1px rgba(0,0,0,0.15); color: transparent; }
        .dark .text-stroke { -webkit-text-stroke: 1.5px rgba(255,255,255,0.35); color: transparent; }
    </style>
</head>
<body class="flex flex-col lg:flex-row h-screen">
    <aside id="sidebar" class="fixed inset-y-0 left-0 z-50 w-72 lg:relative lg:translate-x-0 transform -translate-x-full transition-transform duration-300 flex flex-col border-r border-black/10 dark:border-white/5 bg-white dark:bg-[#0F0F0F] shrink-0">
        <div class="p-8 flex justify-between items-center shrink-0">
            <img src="../public/assets/img/HustleLogoBlack.png" alt="Logo" class="h-8 w-auto dark:invert opacity-90">
            <button onclick="toggleSidebar()" class="lg:hidden text-2xl text-accent" aria-label="Close navigation"><i class="bx bx-x"></i></button>
        </div>
        <nav class="flex-1 overflow-y-auto pb-10">
            <p class="px-8 text-[9px] uppercase tracking-[0.4em] font-bold text-black/20 dark:text-white/10 mb-3">Staff Menu</p>
            <a href="staff_dashboard.php" class="nav-link"><i class="bx bxs-grid-alt text-xl"></i><span class="text-[11px] uppercase tracking-[0.2em]">Staff Home</span></a>
            <a href="staff_managebooking.php" class="nav-link"><i class="bx bx-calendar-event text-xl"></i><span class="text-[11px] uppercase tracking-[0.2em]">Manage Bookings</span></a>
            <a href="staff_pos.php" class="nav-link"><i class="bx bx-wallet text-xl"></i><span class="text-[11px] uppercase tracking-[0.2em]">Walkin Payment</span></a>
            <a href="staff_inventory.php" class="nav-link"><i class="bx bx-package text-xl"></i><span class="text-[11px] uppercase tracking-[0.2em]">Inventory</span></a>
            <p class="px-8 text-[9px] uppercase tracking-[0.4em] font-bold text-black/20 dark:text-white/10 mb-3 mt-8">Sales &amp; Reports</p>
            <a href="staff_paymenthistory.php" class="nav-link"><i class="bx bx-receipt text-xl"></i><span class="text-[11px] uppercase tracking-[0.2em]">Payment History</span></a>
            <p class="px-8 text-[9px] uppercase tracking-[0.4em] font-bold text-black/20 dark:text-white/10 mb-3 mt-8">System</p>
            <a href="staff_messages.php" class="nav-link"><i class="bx bx-envelope text-xl"></i><span class="text-[11px] uppercase tracking-[0.2em]">Messages</span></a>
            <p class="px-8 text-[9px] uppercase tracking-[0.4em] font-bold text-black/20 dark:text-white/10 mb-3 mt-8">Profile Settings</p>
            <a href="staff_setting.php" class="nav-link active" aria-current="page"><i class="bx bx-cog text-xl"></i><span class="text-[11px] uppercase tracking-[0.2em]">Settings</span></a>
        </nav>
        <div class="p-8 border-t border-black/10 dark:border-white/5 shrink-0">
            <a href="../auth/logout.php" class="flex items-center gap-4 text-red-600 hover:text-red-500 transition-colors uppercase tracking-[0.2em] text-[10px] font-bold group">
                <i class="bx bx-log-out-circle text-xl group-hover:-translate-x-1 transition-transform"></i> Sign Out
            </a>
        </div>
    </aside>

    <main class="flex-1 flex flex-col min-w-0 h-full relative">
        <header class="h-20 shrink-0 border-b border-black/5 dark:border-white/5 bg-white/70 dark:bg-[#0A0A0A]/70 backdrop-blur-xl flex items-center justify-between px-6 md:px-12 z-40 sticky top-0">
            <div class="flex items-center gap-4">
                <button onclick="toggleSidebar()" class="lg:hidden text-2xl text-accent" aria-label="Open navigation"><i class="bx bx-menu-alt-left"></i></button>
                <div class="flex flex-col">
                    <span class="text-[8px] uppercase tracking-[0.4em] text-accent font-bold mb-[-2px]">Account</span>
                    <h1 class="text-lg md:text-xl font-display tracking-wide text-black dark:text-white uppercase">My <span class="text-black/40 dark:text-white/40">Profile</span></h1>
                </div>
            </div>
            <a href="staff_notif.php" aria-label="Open notifications" class="w-10 h-10 rounded-full border border-black/10 dark:border-white/10 flex items-center justify-center text-black/60 hover:text-accent dark:text-white/60 dark:hover:text-accent transition-all bg-white dark:bg-[#121212] shadow-sm">
                <i class="bx bx-bell text-lg"></i>
            </a>
        </header>

        <div class="flex-1 overflow-y-auto p-4 md:p-10 lg:p-12 relative">
            <div class="absolute top-0 right-0 w-[300px] h-[300px] bg-accent/5 rounded-full blur-[80px] pointer-events-none"></div>
            <div class="mb-4 animate-fade-in-up">
                <a href="staff_setting.php" class="inline-flex items-center gap-2 text-[10px] sm:text-xs font-bold uppercase tracking-widest text-black/50 dark:text-white/50 hover:text-accent dark:hover:text-accent transition-colors">
                    <i class="bx bx-left-arrow-alt text-lg"></i> Back to Settings
                </a>
            </div>

            <section id="profile-settings" class="mb-8 md:mb-12 animate-fade-in-up">
                <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-accent/10 border border-accent/20 mb-4">
                    <i class="bx bx-id-card text-accent"></i>
                    <p class="text-accent text-[8px] md:text-[9px] uppercase tracking-[0.3em] font-bold">Identity Configuration</p>
                </div>
                <div class="flex flex-col xl:flex-row xl:items-end justify-between gap-4 md:gap-6">
                    <h2 class="text-4xl md:text-7xl font-display leading-[0.9] text-black dark:text-white uppercase tracking-tight">Profile <span class="text-stroke italic">Settings.</span></h2>
                    <p class="text-[10px] md:text-sm text-black/40 dark:text-white/40 max-w-md font-medium leading-relaxed xl:text-right">View and update your personal details and image to keep your account secure and up to date.</p>
                </div>
            </section>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 lg:gap-8 animate-fade-in-up anim-delay-100 max-w-7xl">
                <div class="lg:col-span-5 relative">
                    <div class="bg-white dark:bg-[#121212] rounded-[2rem] overflow-hidden shadow-xl border border-black/5 dark:border-white/5 flex flex-col h-full relative">
                        <div class="h-40 w-full bg-gradient-to-b from-[#C6A664] to-[#2a2a2a] relative">
                            <div class="absolute top-5 right-5 bg-white/20 backdrop-blur-md px-4 py-1.5 rounded-full text-[9px] text-white font-bold tracking-widest uppercase border border-white/30 shadow-sm">STAFF MEMBER</div>
                        </div>
                        <div class="flex justify-center -mt-20 relative z-10">
                            <?php if ($profile_pic_path): ?>
                                <img id="profileAvatar" src="<?php echo htmlspecialchars($profile_pic_path, ENT_QUOTES, 'UTF-8'); ?>" alt="Profile Image" onclick="openLightbox()" class="w-36 h-36 rounded-full border-[6px] border-white dark:border-[#121212] object-cover bg-black/10 shadow-lg cursor-pointer transition-transform hover:scale-105">
                            <?php else: ?>
                                <div class="w-36 h-36 rounded-full border-[6px] border-white dark:border-[#121212] bg-[#F0F2F5] dark:bg-[#1A1A1A] flex items-center justify-center shadow-lg cursor-pointer transition-transform hover:scale-105" onclick="openLightbox()">
                                    <i id="avatar-icon" class="bx bx-user text-6xl opacity-30"></i>
                                    <img id="profileAvatar" src="" alt="Profile Image" class="w-full h-full object-cover hidden rounded-full">
                                </div>
                            <?php endif; ?>
                        </div>
                        <div class="text-center mt-5 px-6">
                            <h3 id="headerUsername" class="font-display text-3xl uppercase tracking-wider text-black dark:text-white"><?php echo htmlspecialchars($username, ENT_QUOTES, 'UTF-8'); ?></h3>
                            <p class="text-[10px] text-black/50 dark:text-white/40 font-semibold tracking-widest uppercase mt-1 flex items-center justify-center gap-1.5">
                                <i class="bx bx-envelope text-xs"></i> <?php echo htmlspecialchars($email, ENT_QUOTES, 'UTF-8'); ?>
                            </p>
                        </div>
                        <div class="flex-1"></div>
                        <div class="mt-8 mx-6">
                            <input type="file" id="file-upload" accept=".jpg,.jpeg,.png,.webp" class="hidden">
                            <label for="file-upload" class="flex items-center gap-4 bg-black/[0.02] dark:bg-white/[0.02] border border-black/10 dark:border-white/10 rounded-2xl p-4 cursor-pointer hover:border-accent dark:hover:border-accent hover:bg-black/5 dark:hover:bg-white/5 transition-all group">
                                <div class="w-12 h-12 rounded-xl bg-black/5 dark:bg-white/5 flex items-center justify-center shrink-0 group-hover:bg-accent/10 transition-colors">
                                    <i class="bx bx-camera text-xl text-black/60 dark:text-white/60 group-hover:text-accent"></i>
                                </div>
                                <div class="flex-1 overflow-hidden">
                                    <p class="text-xs font-bold text-black dark:text-white uppercase tracking-wider">Update Picture</p>
                                    <p id="file-name" class="text-[9px] text-black/40 dark:text-white/40 uppercase tracking-widest mt-0.5 truncate">JPG, PNG, WEBP</p>
                                </div>
                            </label>
                        </div>
                        <button type="button" id="saveImageBtn" class="mt-4 mb-6 mx-6 bg-black dark:bg-white text-white dark:text-black py-4 rounded-2xl font-bold text-[11px] uppercase tracking-[0.2em] hover:bg-accent dark:hover:bg-accent hover:text-white transition-colors shadow-md hover:shadow-lg active:scale-95 flex items-center justify-center gap-2 disabled:opacity-50 disabled:cursor-not-allowed">Save Profile Image</button>
                    </div>
                </div>

                <div class="lg:col-span-7 glass-panel rounded-[2rem] p-6 sm:p-10 shadow-sm flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between border-b border-black/5 dark:border-white/5 pb-4 mb-6">
                            <h4 class="font-display text-xl uppercase tracking-wide text-black dark:text-white">Account Info</h4>
                        </div>
                        <div class="space-y-6">
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                                <div class="space-y-2">
                                    <label for="usernameInput" class="text-[10px] font-bold uppercase tracking-widest text-black/50 dark:text-white/50 px-1 flex items-center gap-2"><i class="bx bx-user"></i> Username</label>
                                    <input type="text" id="usernameInput" value="<?php echo htmlspecialchars($username, ENT_QUOTES, 'UTF-8'); ?>" <?php echo $can_edit_username ? '' : 'readonly'; ?> class="w-full <?php echo $can_edit_username ? 'bg-black/[0.03] dark:bg-white/[0.02] border border-black/10 dark:border-white/10 text-black dark:text-white focus:outline-none focus:border-accent dark:focus:border-accent focus:bg-white dark:focus:bg-black/20 cursor-text' : 'bg-black/5 dark:bg-white/5 border border-transparent text-black/50 dark:text-white/50 cursor-not-allowed'; ?> rounded-xl px-4 py-3.5 text-xs sm:text-sm transition-all shadow-inner">
                                    <p class="text-[9px] mt-1 <?php echo $can_edit_username ? 'text-black/40 dark:text-white/40' : 'text-orange-500 font-bold'; ?> uppercase tracking-widest px-1"><?php echo htmlspecialchars($username_msg, ENT_QUOTES, 'UTF-8'); ?></p>
                                </div>
                                <div class="space-y-2">
                                    <label class="text-[10px] font-bold uppercase tracking-widest text-black/50 dark:text-white/50 px-1 flex items-center gap-2"><i class="bx bx-envelope"></i> Email Address</label>
                                    <input type="email" value="<?php echo htmlspecialchars($email, ENT_QUOTES, 'UTF-8'); ?>" readonly title="Email cannot be changed" class="w-full bg-black/5 dark:bg-white/5 border border-transparent rounded-xl px-4 py-3.5 text-xs sm:text-sm text-black/50 dark:text-white/50 cursor-not-allowed shadow-inner transition-all">
                                </div>
                            </div>
                            <div class="space-y-2">
                                <label for="phoneInput" class="text-[10px] font-bold uppercase tracking-widest text-black/50 dark:text-white/50 px-1 flex items-center gap-2"><i class="bx bx-phone"></i> Phone Number</label>
                                <input type="text" id="phoneInput" value="<?php echo htmlspecialchars($phone, ENT_QUOTES, 'UTF-8'); ?>" placeholder="+63 9XX XXX XXXX" class="w-full bg-black/[0.03] dark:bg-white/[0.02] border border-black/10 dark:border-white/10 rounded-xl px-4 py-3.5 text-xs sm:text-sm text-black dark:text-white focus:outline-none focus:border-accent dark:focus:border-accent focus:bg-white dark:focus:bg-black/20 transition-all shadow-inner">
                            </div>
                        </div>
                    </div>
                    <div class="pt-6 mt-8 border-t border-black/5 dark:border-white/5 flex justify-end">
                        <button type="button" id="saveInfoBtn" class="w-full sm:w-auto bg-accent hover:bg-accent/90 text-white text-[11px] font-bold uppercase tracking-widest px-8 py-4 rounded-xl shadow-[0_10px_20px_-10px_rgba(198,166,100,0.5)] transition-all hover:-translate-y-0.5 active:scale-95 flex items-center justify-center gap-2"><i class="bx bx-save text-lg"></i> Save Changes</button>
                    </div>
                </div>
            </div>

            <footer class="mt-12 md:mt-16 py-6 md:py-8 flex flex-col md:flex-row justify-between items-center gap-4 opacity-40 hover:opacity-100 transition-opacity animate-fade-in-up anim-delay-300">
                <p class="text-[8px] md:text-[9px] uppercase tracking-[0.5em] font-bold text-center">Hustle Friends Co. ® 2026</p>
                <div class="flex items-center gap-2"><div class="h-[1px] w-6 md:w-8 bg-black dark:bg-white"></div><p class="text-[8px] md:text-[9px] uppercase tracking-[0.5em] font-bold text-accent text-center">Work Hard • Stay Sharp</p><div class="h-[1px] w-6 md:w-8 bg-black dark:bg-white"></div></div>
            </footer>
        </div>
    </main>

    <div id="overlay" onclick="toggleSidebar()" class="fixed inset-0 bg-black/60 backdrop-blur-sm z-40 hidden transition-opacity duration-300"></div>
    <div id="imageLightbox" class="fixed inset-0 z-[100] bg-black/90 backdrop-blur-sm hidden flex items-center justify-center opacity-0 transition-opacity duration-300 cursor-pointer" onclick="closeLightbox()">
        <button type="button" class="absolute top-6 right-6 text-white hover:text-accent text-4xl transition-colors focus:outline-none" aria-label="Close image">&times;</button>
        <img id="lightboxImage" src="" alt="Zoomed profile" class="max-w-[90%] max-h-[90%] object-contain rounded-2xl shadow-2xl scale-95 transition-transform duration-300" onclick="event.stopPropagation()">
    </div>
    <div id="toastNotification" role="status" aria-live="polite" class="fixed bottom-6 right-6 z-[200] translate-y-20 opacity-0 transition-all duration-300 bg-white dark:bg-[#1A1A1A] border border-black/10 dark:border-white/10 shadow-2xl rounded-2xl p-4 flex items-center gap-3">
        <div class="toast-icon-box w-10 h-10 rounded-full bg-green-500/10 flex items-center justify-center text-green-500 shrink-0"><i class="toast-icon bx bx-check text-2xl"></i></div>
        <div><h4 id="toastTitle" class="text-xs font-bold text-black dark:text-white uppercase tracking-wider">Update Successful</h4><p id="toastMessage" class="text-[10px] text-black/50 dark:text-white/40 font-medium mt-0.5">Your changes have been saved.</p></div>
    </div>

    <script>
        function toggleSidebar() {
            document.getElementById('sidebar').classList.toggle('-translate-x-full');
            document.getElementById('overlay').classList.toggle('hidden');
        }

        const fileInput = document.getElementById('file-upload');
        const profileAvatar = document.getElementById('profileAvatar');
        const saveImageBtn = document.getElementById('saveImageBtn');
        const saveInfoBtn = document.getElementById('saveInfoBtn');
        let toastTimer;

        fileInput.addEventListener('change', function(event) {
            const file = event.target.files[0];
            document.getElementById('file-name').textContent = file ? file.name : 'JPG, PNG, WEBP';
            if (!file) return;

            const reader = new FileReader();
            reader.onload = function(loadEvent) {
                profileAvatar.src = loadEvent.target.result;
                profileAvatar.classList.remove('hidden');
                profileAvatar.classList.add('rounded-full');
                const avatarIcon = document.getElementById('avatar-icon');
                if (avatarIcon) avatarIcon.classList.add('hidden');
            };
            reader.readAsDataURL(file);
        });

        saveImageBtn.addEventListener('click', function() {
            const file = fileInput.files[0];
            if (!file) {
                showToast(false, 'Please select an image first.');
                return;
            }

            const formData = new FormData();
            formData.append('profile_pic', file);
            setButtonLoading(saveImageBtn, true);

            fetch('staff_profile.php', { method: 'POST', body: formData })
                .then(response => response.json())
                .then(data => {
                    if (!data.success) throw new Error(data.message || 'The profile image could not be saved.');
                    profileAvatar.src = data.new_image_path + '?v=' + Date.now();
                    fileInput.value = '';
                    document.getElementById('file-name').textContent = 'JPG, PNG, WEBP';
                    showToast(true, data.message);
                })
                .catch(error => showToast(false, error.message))
                .finally(() => setButtonLoading(saveImageBtn, false));
        });

        saveInfoBtn.addEventListener('click', function() {
            const formData = new FormData();
            formData.append('update_info', '1');
            formData.append('username', document.getElementById('usernameInput').value);
            formData.append('phone', document.getElementById('phoneInput').value);
            setButtonLoading(saveInfoBtn, true);

            fetch('staff_profile.php', { method: 'POST', body: formData })
                .then(response => response.json())
                .then(data => {
                    if (!data.success) throw new Error(data.message || 'Your account details could not be updated.');
                    showToast(true, data.message);
                    document.getElementById('headerUsername').textContent = document.getElementById('usernameInput').value;
                    setTimeout(() => window.location.reload(), 1600);
                })
                .catch(error => showToast(false, error.message))
                .finally(() => setButtonLoading(saveInfoBtn, false));
        });

        function setButtonLoading(button, loading) {
            button.disabled = loading;
            button.classList.toggle('opacity-60', loading);
            button.classList.toggle('cursor-wait', loading);
            if (loading) {
                button.dataset.originalHtml = button.innerHTML;
                button.innerHTML = "<i class='bx bx-loader-alt bx-spin text-lg'></i> Saving...";
            } else if (button.dataset.originalHtml) {
                button.innerHTML = button.dataset.originalHtml;
                delete button.dataset.originalHtml;
            }
        }

        function showToast(success, message) {
            const toast = document.getElementById('toastNotification');
            const iconBox = toast.querySelector('.toast-icon-box');
            const icon = toast.querySelector('.toast-icon');
            iconBox.className = success
                ? 'toast-icon-box w-10 h-10 rounded-full bg-green-500/10 flex items-center justify-center text-green-500 shrink-0'
                : 'toast-icon-box w-10 h-10 rounded-full bg-red-500/10 flex items-center justify-center text-red-500 shrink-0';
            icon.className = success ? 'toast-icon bx bx-check text-2xl' : 'toast-icon bx bx-x text-2xl';
            document.getElementById('toastTitle').textContent = success ? 'Update Successful' : 'Update Failed';
            document.getElementById('toastMessage').textContent = message;
            toast.classList.remove('translate-y-20', 'opacity-0');
            toast.classList.add('translate-y-0', 'opacity-100');
            clearTimeout(toastTimer);
            toastTimer = setTimeout(() => {
                toast.classList.add('translate-y-20', 'opacity-0');
                toast.classList.remove('translate-y-0', 'opacity-100');
            }, 4000);
        }

        function openLightbox() {
            if (!profileAvatar.src || profileAvatar.classList.contains('hidden')) return;
            document.getElementById('lightboxImage').src = profileAvatar.src;
            const lightbox = document.getElementById('imageLightbox');
            lightbox.classList.remove('hidden');
            requestAnimationFrame(() => {
                lightbox.classList.remove('opacity-0');
                document.getElementById('lightboxImage').classList.replace('scale-95', 'scale-100');
            });
        }

        function closeLightbox() {
            const lightbox = document.getElementById('imageLightbox');
            lightbox.classList.add('opacity-0');
            document.getElementById('lightboxImage').classList.replace('scale-100', 'scale-95');
            setTimeout(() => lightbox.classList.add('hidden'), 300);
        }
    </script>
</body>
</html>
