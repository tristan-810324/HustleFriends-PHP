<?php
session_start();
require_once("../config/db.php");

// Security Check - Staff Only
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'staff') {
    header("Location: ../auth/login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$username = $_SESSION['username'];
$email = $_SESSION['email'];
$page_title = "STAFF PROFILE ® HUSTLE FRIENDS";

$success_msg = '';
$error_msg = '';

// ==========================================
// AUTO-FIX: Idadagdag ang 'profile_image' column kung wala pa sa database
// ==========================================
$check_col = $conn->query("SHOW COLUMNS FROM users LIKE 'profile_image'");
if ($check_col && $check_col->num_rows === 0) {
    $conn->query("ALTER TABLE users ADD profile_image VARCHAR(255) DEFAULT 'default.png'");
}
// ==========================================

// Fetch Current User Details
$stmt = $conn->prepare("SELECT email, password, COALESCE(profile_image, 'default.png') as profile_image FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user_data = $stmt->get_result()->fetch_assoc();

// ==========================================
// LOGIC: UPDATE PASSWORD
// ==========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_password'])) {
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];

    // Fallback password check (tulad ng nasa login.php mo)
    $is_password_correct = false;
    if (password_verify($current_password, $user_data['password'])) {
        $is_password_correct = true;
    } elseif ($current_password === $user_data['password']) {
        $is_password_correct = true;
    }

    if (!$is_password_correct) {
        $error_msg = "Current passcode is incorrect.";
    } elseif ($new_password !== $confirm_password) {
        $error_msg = "New passcodes do not match.";
    } elseif (strlen($new_password) < 6) {
        $error_msg = "Passcode must be at least 6 characters.";
    } else {
        $hashed_password = password_hash($new_password, PASSWORD_BCRYPT);
        $update_stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
        $update_stmt->bind_param("si", $hashed_password, $user_id);
        
        if ($update_stmt->execute()) {
            // Update User Info para sa fallback
            $user_data['password'] = $hashed_password;

            // Activity Log
            $log_action = "Security Update";
            $log_details = "Updated account password.";
            $log_stmt = $conn->prepare("INSERT INTO activity_logs (user_id, username, role, action_type, details, created_at) VALUES (?, ?, ?, ?, ?, NOW())");
            $log_stmt->bind_param("issss", $user_id, $username, $_SESSION['role'], $log_action, $log_details);
            $log_stmt->execute();

            $success_msg = "Passcode successfully updated!";
        } else {
            $error_msg = "Failed to update passcode. Please try again.";
        }
    }
}

// ==========================================
// LOGIC: UPLOAD PROFILE IMAGE
// ==========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['upload_image'])) {
    if (isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] == 0) {
        
        $allowed_types = ['image/jpeg', 'image/png', 'image/jpg', 'image/webp'];
        $file_type = $_FILES['profile_image']['type'];
        
        if (in_array($file_type, $allowed_types)) {
            // Gumawa ng unique filename
            $extension = pathinfo($_FILES['profile_image']['name'], PATHINFO_EXTENSION);
            $new_filename = "staff_" . $user_id . "_" . time() . "." . $extension;
            $upload_dir = "../public/assets/uploads/profiles/";
            
            // Gumawa ng directory kung wala pa
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            $target_file = $upload_dir . $new_filename;
            
            if (move_uploaded_file($_FILES['profile_image']['tmp_name'], $target_file)) {
                $img_update = $conn->prepare("UPDATE users SET profile_image = ? WHERE id = ?");
                $img_update->bind_param("si", $new_filename, $user_id);
                
                if($img_update->execute()) {
                    $user_data['profile_image'] = $new_filename;

                    // Activity Log
                    $log_action = "Profile Update";
                    $log_details = "Uploaded a new profile picture.";
                    $log_stmt = $conn->prepare("INSERT INTO activity_logs (user_id, username, role, action_type, details, created_at) VALUES (?, ?, ?, ?, ?, NOW())");
                    $log_stmt->bind_param("issss", $user_id, $username, $_SESSION['role'], $log_action, $log_details);
                    $log_stmt->execute();

                    $success_msg = "Profile image successfully updated!";
                }
            } else {
                $error_msg = "Failed to upload image to server.";
            }
        } else {
            $error_msg = "Invalid file format. Only JPG, PNG, and WEBP are allowed.";
        }
    } else {
        $error_msg = "Please select a valid image file.";
    }
}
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
    <link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Poppins:wght@300;400;600;700;800&display=swap" rel="stylesheet" />
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
    <script src="https://cdn.tailwindcss.com"></script>

    <script>
        tailwind.config = {
            darkMode: "class",
            theme: {
                extend: {
                    colors: { accent: "#C6A664", darker: "#0A0A0A" },
                    fontFamily: { display: ["Bebas Neue", "cursive"], body: ["Poppins", "sans-serif"] },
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

        /* AUTH INPUT FOCUS STYLES */
        .input-focus { 
            @apply transition-all duration-300;
            @apply bg-black/[0.05] border border-black/10 shadow-sm rounded-2xl;
            @apply dark:bg-white/[0.04] dark:border-white/20 dark:shadow-none;
            @apply focus-within:border-accent focus-within:ring-2 focus-within:ring-accent/20 focus-within:bg-white dark:focus-within:bg-black;
        }

        /* MANIPIS NA SCROLLBAR */
        ::-webkit-scrollbar { width: 4px; height: 4px; }
        ::-webkit-scrollbar-track { @apply bg-[#E5E7EB] dark:bg-[#1A1A1A] rounded-full; }
        ::-webkit-scrollbar-thumb { @apply bg-black/20 dark:bg-white/10 rounded-full transition-colors hover:bg-accent dark:hover:bg-accent; }
        .custom-scrollbar::-webkit-scrollbar { width: 4px; height: 4px; }
        .custom-scrollbar::-webkit-scrollbar-track { @apply bg-[#E5E7EB] dark:bg-[#1A1A1A] rounded-full; }
        .custom-scrollbar::-webkit-scrollbar-thumb { @apply bg-black/20 dark:bg-white/10 rounded-full transition-colors hover:bg-accent dark:hover:bg-accent; }
    </style>
</head>

<body class="flex flex-col lg:flex-row h-screen">

    <aside id="sidebar" class="fixed inset-y-0 left-0 z-50 w-72 lg:relative lg:translate-x-0 transform -translate-x-full transition-transform duration-300 flex flex-col border-r border-black/10 dark:border-white/5 bg-white dark:bg-[#0F0F0F]">
        <div class="p-10 flex justify-between items-center shrink-0">
            <img src="../public/assets/img/HustleLogoBlack.png" alt="Logo" class="h-8 w-auto dark:invert opacity-90">
            <button onclick="toggleSidebar()" class="lg:hidden text-2xl text-accent"><i class='bx bx-x'></i></button>
        </div> 
        
        <nav class="flex-1 mt-4 overflow-y-auto custom-scrollbar">
            <p class="px-8 text-[9px] uppercase tracking-[0.4em] font-bold text-black/20 dark:text-white/10 mb-3">Staff Menu</p> 
            <a href="staff_dashboard.php" class="nav-link">
                <i class='bx bxs-grid-alt text-xl'></i><span class="text-[11px] uppercase tracking-[0.2em]">Staff Home</span>
            </a> 
            <a href="staff_managebooking.php" class="nav-link">
                <i class='bx bx-calendar-event text-xl'></i><span class="text-[11px] uppercase tracking-[0.2em]">Manage Bookings</span>
            </a> 
            <a href="staff_pos.php" class="nav-link">
                <i class='bx bx-wallet text-xl'></i><span class="text-[11px] uppercase tracking-[0.2em]">Walkin Payment</span>
            </a> 
            <a href="staff_inventory.php" class="nav-link">
                <i class='bx bx-package text-xl'></i><span class="text-[11px] uppercase tracking-[0.2em]">Inventory</span>
            </a> 
            
            <p class="px-8 text-[9px] uppercase tracking-[0.4em] font-bold text-black/20 dark:text-white/10 mb-3 mt-8">Sales & Reports</p> 
            <a href="staff_paymenthistory.php" class="nav-link">
                <i class='bx bx-receipt text-xl'></i><span class="text-[11px] uppercase tracking-[0.2em]">Payment History</span>
            </a> 
        
            <a href="staff_topack.php" class="nav-link">
                <i class='bx bx-box text-xl'></i><span class="text-[11px] uppercase tracking-[0.2em]">Ready to Pack</span>
            </a> 
            
            <p class="px-8 text-[9px] uppercase tracking-[0.4em] font-bold text-black/20 dark:text-white/10 mb-3 mt-8">System</p> 
            <a href="staff_messages.php" class="nav-link">
                <i class='bx bx-envelope text-xl'></i><span class="text-[11px] uppercase tracking-[0.2em]">Messages</span>
            </a> 
            <a href="staff_profile.php" class="nav-link active">
                <i class='bx bx-user-pin text-xl'></i><span class="text-[11px] uppercase tracking-[0.2em]">Profile</span>
            </a> 
        </nav>

        <div class="p-8 border-t border-black/10 dark:border-white/5 shrink-0">
            <a href="../auth/logout.php" class="flex items-center gap-4 text-red-600 hover:text-red-500 transition-colors uppercase tracking-[0.2em] text-[10px] font-bold">
                <i class='bx bx-log-out-circle text-xl'></i> Sign Out
            </a>
        </div> 
    </aside>

    <main class="flex-1 flex flex-col min-w-0 h-full relative">
        <header class="h-20 shrink-0 border-b border-black/10 dark:border-white/5 bg-white/90 dark:bg-[#0F0F0F]/80 backdrop-blur-md flex items-center justify-between px-6 md:px-12 z-40">
            <div class="flex items-center gap-4">
                <button onclick="toggleSidebar()" class="lg:hidden text-2xl text-accent">
                    <i class='bx bx-menu-alt-left'></i>
                </button>
                <h1 class="text-xl md:text-2xl font-display tracking-tight text-black dark:text-white uppercase">
                    Staff <span class="italic text-stroke">Terminal</span>
                </h1>
            </div> 
            <div class="flex items-center gap-4">
                <button onclick="toggleDarkMode()" class="w-10 h-10 rounded-full border-2 border-black/10 dark:border-white/10 flex items-center justify-center hover:text-accent transition-all bg-white dark:bg-transparent shadow-sm">
                    <i class='bx bx-moon dark:hidden'></i>
                    <i class='bx bx-sun hidden dark:block'></i>
                </button> 
                <div class="h-10 w-10 rounded-xl bg-accent flex items-center justify-center text-black font-bold text-xs shadow-lg shadow-accent/20 uppercase">
                    <?php echo strtoupper(substr($username, 0, 2)); ?>
                </div> 
            </div>
        </header>

        <div class="flex-1 overflow-y-auto p-6 md:p-12 custom-scrollbar">
            <section class="mb-10">
                <p class="text-accent text-[10px] uppercase tracking-[0.4em] font-bold mb-2">Identity Configuration</p> 
                <h2 class="text-5xl md:text-7xl font-display leading-[0.9] text-black dark:text-white uppercase tracking-tight">
                    Profile <span class="italic text-stroke text-accent">Settings.</span>
                </h2> 
            </section>

            <?php if ($success_msg): ?>
                <div class="mb-8 p-5 bg-green-500/10 border border-green-500/20 rounded-2xl flex items-center gap-3 text-green-500 text-xs font-bold uppercase tracking-widest">
                    <i class='bx bx-check-circle text-xl'></i>
                    <?php echo $success_msg; ?>
                </div>
            <?php endif; ?>

            <?php if ($error_msg): ?>
                <div class="mb-8 p-5 bg-red-500/10 border border-red-500/20 rounded-2xl flex items-center gap-3 text-red-500 text-xs font-bold uppercase tracking-widest">
                    <i class='bx bx-error-circle text-xl'></i>
                    <?php echo $error_msg; ?>
                </div>
            <?php endif; ?>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 mb-12">
                
                <!-- PROFILE & COVER PHOTO (KALIWA) - FACEBOOK STYLE -->
                <div class="lg:col-span-5">
                    <div class="bg-white dark:bg-[#151515] rounded-[2.5rem] border-2 border-black/[0.08] dark:border-white/10 shadow-xl flex flex-col overflow-hidden">
                        
                        <!-- Banner / Cover Photo Area -->
                        <div class="h-32 md:h-40 bg-gradient-to-tr from-[#1a1a1a] to-accent/60 dark:from-black dark:to-accent/30 relative">
                            <div class="absolute inset-0 bg-black/10"></div>
                            <!-- Small accent element sa cover -->
                            <div class="absolute top-4 right-4 bg-white/20 backdrop-blur-md px-3 py-1 rounded-full text-[8px] uppercase tracking-widest text-white font-bold border border-white/20">
                                Staff Member
                            </div>
                        </div>

                        <!-- Profile Info & Avatar (Naka-overlap) -->
                        <div class="px-8 pb-8 flex flex-col items-center relative text-center">
                            <!-- Avatar Overlapping -->
                            <div class="w-32 h-32 md:w-36 md:h-36 rounded-full border-8 border-white dark:border-[#151515] -mt-16 md:-mt-20 mb-4 bg-[#F0F2F5] dark:bg-darker flex items-center justify-center relative overflow-hidden z-10 shadow-lg">
                                <?php if ($user_data['profile_image'] !== 'default.png' && file_exists("../public/assets/uploads/profiles/" . $user_data['profile_image'])): ?>
                                    <img id="avatar-preview" src="../public/assets/uploads/profiles/<?php echo htmlspecialchars($user_data['profile_image']); ?>" class="w-full h-full object-cover">
                                <?php else: ?>
                                    <i id="avatar-icon" class='bx bx-user text-6xl opacity-30'></i>
                                    <img id="avatar-preview" src="" class="w-full h-full object-cover hidden">
                                <?php endif; ?>
                            </div>

                            <h3 class="font-display text-3xl md:text-4xl uppercase tracking-wider text-black dark:text-white"><?php echo htmlspecialchars($username); ?></h3>
                            <p class="text-[10px] md:text-xs uppercase tracking-[0.3em] opacity-40 font-bold mb-8 mt-1 flex items-center gap-2">
                                <i class='bx bx-envelope text-accent'></i> <?php echo htmlspecialchars($email); ?>
                            </p>

                            <!-- Modern File Upload (Settings Style) -->
                            <form action="" method="POST" enctype="multipart/form-data" class="w-full">
                                <div class="w-full bg-black/[0.02] dark:bg-white/[0.02] border border-black/5 dark:border-white/5 p-4 md:p-5 rounded-2xl mb-6 transition-colors hover:border-accent/30 dark:hover:border-accent/30">
                                    <label class="flex items-center gap-4 cursor-pointer group">
                                        <div class="w-10 h-10 rounded-full bg-black/5 dark:bg-white/5 flex items-center justify-center group-hover:bg-accent group-hover:text-black transition-colors shrink-0">
                                            <i class='bx bx-camera text-xl'></i>
                                        </div>
                                        <div class="flex-1 text-left overflow-hidden">
                                            <span class="block text-xs font-bold uppercase tracking-wider text-black dark:text-white group-hover:text-accent transition-colors truncate">Update Picture</span>
                                            <span id="file-name" class="block text-[9px] uppercase tracking-widest opacity-50 mt-0.5 truncate">JPG, PNG, WEBP</span>
                                        </div>
                                        <input type="file" name="profile_image" accept="image/png, image/jpeg, image/webp" class="hidden" required id="file-upload">
                                    </label>
                                </div>
                                
                                <button type="submit" name="upload_image" class="w-full bg-black dark:bg-accent hover:opacity-90 text-white dark:text-black font-bold py-4 rounded-2xl uppercase tracking-[0.2em] text-[10px] transition-all duration-500 shadow-xl active:scale-[0.97]">
                                    Save Profile Image
                                </button>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- SECURITY SETTINGS (KANAN) -->
                <div class="lg:col-span-7">
                    <div class="bg-white dark:bg-[#151515] p-8 md:p-10 rounded-[2.5rem] border-2 border-black/[0.08] dark:border-white/10 shadow-xl h-full flex flex-col">
                        
                        <div class="mb-8 flex items-center gap-4 border-b border-black/5 dark:border-white/5 pb-6">
                            <div class="w-12 h-12 rounded-2xl bg-accent/10 flex items-center justify-center text-accent shrink-0">
                                <i class='bx bx-shield-quarter text-2xl'></i>
                            </div>
                            <div>
                                <h4 class="font-display text-2xl md:text-3xl uppercase tracking-wider text-black dark:text-white">Security <span class="text-accent italic">Credentials</span></h4>
                                <p class="text-[10px] md:text-xs text-black/40 dark:text-white/40 uppercase tracking-widest mt-1">Change your terminal access passcode</p>
                            </div>
                        </div>

                        <form action="" method="POST" class="space-y-6 flex-1 flex flex-col justify-between">
                            <div class="space-y-6">
                                <div class="space-y-2">
                                    <label class="text-[10px] uppercase tracking-[0.2em] font-bold text-accent dark:text-accent/80 ml-1">Current Passcode</label>
                                    <div class="flex items-center px-5 py-4 md:py-5 input-focus group">
                                        <i class='bx bx-lock-open text-xl text-black/20 dark:text-white/20 group-focus-within:text-accent transition-colors mr-4'></i>
                                        <input type="password" name="current_password" required
                                            class="bg-transparent w-full outline-none text-sm text-black dark:text-white placeholder:text-black/30 dark:placeholder:text-white/20"
                                            placeholder="Enter current password">
                                    </div>
                                </div>

                                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                    <div class="space-y-2">
                                        <label class="text-[10px] uppercase tracking-[0.2em] font-bold text-accent dark:text-accent/80 ml-1">New Passcode</label>
                                        <div class="flex items-center px-5 py-4 md:py-5 input-focus group">
                                            <i class='bx bx-lock-alt text-xl text-black/20 dark:text-white/20 group-focus-within:text-accent transition-colors mr-4'></i>
                                            <input type="password" name="new_password" required
                                                class="bg-transparent w-full outline-none text-sm text-black dark:text-white placeholder:text-black/30 dark:placeholder:text-white/20"
                                                placeholder="Minimum 6 characters">
                                        </div>
                                    </div>

                                    <div class="space-y-2">
                                        <label class="text-[10px] uppercase tracking-[0.2em] font-bold text-accent dark:text-accent/80 ml-1">Confirm Passcode</label>
                                        <div class="flex items-center px-5 py-4 md:py-5 input-focus group">
                                            <i class='bx bx-check-shield text-xl text-black/20 dark:text-white/20 group-focus-within:text-accent transition-colors mr-4'></i>
                                            <input type="password" name="confirm_password" required
                                                class="bg-transparent w-full outline-none text-sm text-black dark:text-white placeholder:text-black/30 dark:placeholder:text-white/20"
                                                placeholder="Retype new password">
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="pt-6 mt-6 border-t border-black/5 dark:border-white/5">
                                <button type="submit" name="update_password" 
                                    class="w-full bg-transparent border-2 border-black dark:border-accent hover:bg-black dark:hover:bg-accent text-black hover:text-white dark:text-accent dark:hover:text-black font-bold py-4 md:py-5 rounded-2xl uppercase tracking-[0.2em] text-[10px] md:text-xs transition-all duration-300">
                                    Apply Security Changes
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

            </div>

            <footer class="mt-16 py-8 border-t border-black/10 dark:border-white/5 flex flex-col md:flex-row justify-between items-center gap-4 opacity-40">
                <p class="text-[9px] uppercase tracking-[0.5em] font-bold">Hustle Friends Co. ® 2026</p> 
                <p class="text-[9px] uppercase tracking-[0.5em] font-bold italic text-accent">Staff Portal • Security Architecture Terminal</p> 
            </footer>
        </div>
    </main>

    <div id="overlay" onclick="toggleSidebar()" class="fixed inset-0 bg-black/60 backdrop-blur-sm z-40 hidden transition-opacity duration-300"></div> 
    
    <script>
        // Real-time Preview ng Inupload na Larawan (Local lang bago i-save)
        document.getElementById('file-upload').addEventListener('change', function(e) {
            var fileName = e.target.files[0] ? e.target.files[0].name : 'JPG, PNG, WEBP';
            document.getElementById('file-name').textContent = fileName;
            
            // Para palitan instantly ang bilog na avatar display pag pumili ng file
            if(e.target.files[0]) {
                var reader = new FileReader();
                reader.onload = function(e) {
                    document.getElementById('avatar-preview').src = e.target.result;
                    document.getElementById('avatar-preview').classList.remove('hidden');
                    var icon = document.getElementById('avatar-icon');
                    if(icon) icon.classList.add('hidden');
                }
                reader.readAsDataURL(e.target.files[0]);
            }
        });

        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            const overlay = document.getElementById('overlay');
            sidebar.classList.toggle('-translate-x-full');
            overlay.classList.toggle('hidden');
        }

        // Smooth Theme Toggle
        function toggleDarkMode() {
            if (document.documentElement.classList.contains('dark')) {
                document.documentElement.classList.remove('dark');
                localStorage.setItem('color-theme', 'light');
            } else {
                document.documentElement.classList.add('dark');
                localStorage.setItem('color-theme', 'dark');
            }
        }
    </script>
</body>
</html>