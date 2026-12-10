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
$username = $_SESSION['username'];
$page_title = "USER MANAGEMENT ® HUSTLE FRIENDS";
$current_page = basename($_SERVER['PHP_SELF']);

// ====================== CRUD OPERATIONS ======================

// Handle Add User
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add') {
    $new_username = trim($_POST['username']);
    $role = $_POST['role'];
    $email = trim($_POST['email'] ?? ''); // Gagamitin itong field as Contact Number kapag Barber
    $email = $email === '' ? null : $email;
    
    // DEFAULT PASSWORD LOGIC
    if ($role === 'barber') {
        // Kapag barber, bibigyan ng random at imposibleng password para hindi mai-login
        $raw_password = bin2hex(random_bytes(15));
    } else {
        // Kapag normal user, "Admin123" ang default kung walang nilagay
        $raw_password = !empty($_POST['password']) ? $_POST['password'] : 'Admin123';
    }
    
    $password = password_hash($raw_password, PASSWORD_DEFAULT);
    
    // Generate OTP para sa future verification (pero hindi magse-send ng email dito)
    $otp = rand(100000, 999999);
    $otp_expiry = date('Y-m-d H:i:s', strtotime('+10 minutes'));

    $stmt = $conn->prepare("INSERT INTO users (username, password, role, email, otp, otp_expires_at, is_verified, is_active) VALUES (?, ?, ?, ?, ?, ?, 0, 1)");
    $stmt->bind_param("ssssss", $new_username, $password, $role, $email, $otp, $otp_expiry);
    
    if ($stmt->execute()) {
        if ($role === 'barber') {
            $_SESSION['success'] = "Barber added successfully! Ready for appointments.";
        } else {
            $_SESSION['success'] = "User added successfully! Account needs OTP verification upon first login.";
        }
        
        // --- INSERT LOG RECORD ---
        $log_action = "Add System User";
        $log_details = "Created a new " . strtoupper($role) . " account for user: " . $new_username;
        $log_stmt = $conn->prepare("INSERT INTO activity_logs (user_id, username, role, action_type, details) VALUES (?, ?, ?, ?, ?)");
        $log_stmt->bind_param("issss", $_SESSION['user_id'], $_SESSION['username'], $_SESSION['role'], $log_action, $log_details);
        $log_stmt->execute();
        // --------------------------
        
    } else {
        $_SESSION['error'] = "Failed to add user/barber.";
    }
    header("Location: owner_management.php");
    exit;
}

// Handle Edit User
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'edit') {
    $id = (int)$_POST['user_id'];
    $new_username = trim($_POST['username']);
    $role = $_POST['role'];
    $email = trim($_POST['email'] ?? '');
    $email = $email === '' ? null : $email;

    if (!empty($_POST['password']) && $role !== 'barber') {
        $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
        $stmt = $conn->prepare("UPDATE users SET username=?, password=?, role=?, email=? WHERE id=?");
        $stmt->bind_param("ssssi", $new_username, $password, $role, $email, $id);
    } else {
        $stmt = $conn->prepare("UPDATE users SET username=?, role=?, email=? WHERE id=?");
        $stmt->bind_param("sssi", $new_username, $role, $email, $id);
    }
    
    if ($stmt->execute()) {
        $_SESSION['success'] = strtoupper($role) . " updated successfully!";
        
        // --- INSERT LOG RECORD ---
        $log_action = "Edit System User";
        $log_details = "Updated " . strtoupper($role) . " account for user: " . $new_username;
        $log_stmt = $conn->prepare("INSERT INTO activity_logs (user_id, username, role, action_type, details) VALUES (?, ?, ?, ?, ?)");
        $log_stmt->bind_param("issss", $_SESSION['user_id'], $_SESSION['username'], $_SESSION['role'], $log_action, $log_details);
        $log_stmt->execute();
        // --------------------------
        
    } else {
        $_SESSION['error'] = "Failed to update record.";
    }
    header("Location: owner_management.php");
    exit;
}

// Handle Delete User
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    if ($id != $_SESSION['user_id']) {
        
        // Fetch target user info bago i-delete para makuha sa Log details
        $fetch_stmt = $conn->prepare("SELECT username, role FROM users WHERE id = ?");
        $fetch_stmt->bind_param("i", $id);
        $fetch_stmt->execute();
        $del_user = $fetch_stmt->get_result()->fetch_assoc();
        
        // Dagdag na protection sa backend (bawal i-delete ang admin directly sa URL)
        if ($del_user && $del_user['role'] === 'admin') {
             $_SESSION['error'] = "Admin accounts cannot be deleted.";
             header("Location: owner_management.php");
             exit;
        }

        $del_username = $del_user['username'] ?? "ID $id";
        $del_role = $del_user['role'] ?? "user";

        $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
        $stmt->bind_param("i", $id);
        
        if ($stmt->execute()) {
            $_SESSION['success'] = "Record deleted successfully!";
            
            // --- INSERT LOG RECORD ---
            $log_action = "Delete System User";
            $log_details = "Deleted " . strtoupper($del_role) . " account: " . $del_username;
            $log_stmt = $conn->prepare("INSERT INTO activity_logs (user_id, username, role, action_type, details) VALUES (?, ?, ?, ?, ?)");
            $log_stmt->bind_param("issss", $_SESSION['user_id'], $_SESSION['username'], $_SESSION['role'], $log_action, $log_details);
            $log_stmt->execute();
            // --------------------------
            
        } else {
            $_SESSION['error'] = "Failed to delete record.";
        }
    } else {
        $_SESSION['error'] = "You cannot delete your own account!";
    }
    header("Location: owner_management.php");
    exit;
}

// Fetch All Users
$users = [];
$result = $conn->query("SELECT id, username, role, email, created_at FROM users ORDER BY role DESC, username ASC");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $users[] = $row;
    }
}

// ================= FETCH NOTIFICATIONS FOR BELL =================
$notif_bell = [];
$unread_count = 0;

// Get absolute unread count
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

// Get top 5 notifications for dropdown
$notif_query = $conn->prepare("SELECT id, type, title, message, is_read, DATE_FORMAT(created_at, '%b %d, %Y • %h:%i %p') as time_ago FROM notifications WHERE user_id = ? AND is_hidden = 0 ORDER BY created_at DESC LIMIT 5");
if ($notif_query) {
    $notif_query->bind_param("i", $user_id);
    $notif_query->execute();
    $result_notif = $notif_query->get_result();

    while ($row = $result_notif->fetch_assoc()) {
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
    <link rel="icon" type="image/png" href="../public/assets/img/favicon.png" />
    <meta charset="utf-8" />
    <meta content="width=device-width, initial-scale=1.0" name="viewport" />
    <title><?php echo $page_title; ?></title>

    <script>
        // Keeps the theme logic based on profile settings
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
    <link href="../public/assets/css/app.css" rel="stylesheet" />
    <script src="https://cdn.tailwindcss.com"></script>

    <script>
        tailwind.config = {
            darkMode: "class",
            theme: {
                extend: {
                    colors: { accent: "#C6A664", darker: "#0A0A0A" },
                    fontFamily: { display: ["Bebas Neue", "cursive"], body: ["Poppins", "sans-serif"] },
                    animation: {
                        'fade-in-up': 'fadeInUp 0.6s cubic-bezier(0.16, 1, 0.3, 1) forwards',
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
            body { @apply font-body bg-[#F6F3EC] dark:bg-darker text-black dark:text-white antialiased min-h-screen transition-colors duration-500 overflow-x-hidden; }
        }
        
        .text-stroke { -webkit-text-stroke: 1px rgba(0,0,0,0.5); color: transparent; }
        .dark .text-stroke { -webkit-text-stroke: 1px rgba(255,255,255,0.5); color: transparent; }
        

        .saas-card {
            @apply bg-[#FFFCF5] dark:bg-[#151515] p-8 rounded-[2rem] 
                   border-2 border-black/[0.05] dark:border-white/5 
                   shadow-[0_15px_35px_-5px_rgba(0,0,0,0.05)] dark:shadow-none 
                   hover:border-accent/40 transition-all duration-500;
        }

        ::-webkit-scrollbar { width: 4px; height: 4px; }
        ::-webkit-scrollbar-track { @apply bg-[#E5E7EB] dark:bg-[#1A1A1A] rounded-full; }
        ::-webkit-scrollbar-thumb { @apply bg-black/20 dark:bg-white/10 rounded-full transition-colors hover:bg-accent dark:hover:bg-accent; }
        * { scrollbar-width: thin; scrollbar-color: rgba(0,0,0,0.2) transparent; }
        .dark * { scrollbar-color: rgba(255,255,255,0.1) transparent; }




        
        .custom-scrollbar::-webkit-scrollbar { width: 4px; }
        .custom-scrollbar::-webkit-scrollbar-track { background: transparent; }
        .custom-scrollbar::-webkit-scrollbar-thumb { background: rgba(198, 166, 100, 0.2); border-radius: 10px; }
    </style>
</head>

<body class="flex flex-col lg:flex-row h-screen">

    <?php include __DIR__ . '/partials/sidebar.php'; ?>

    <main class="flex-1 flex flex-col min-w-0 h-full relative">
        <?php $topbar_title = 'Command'; $topbar_eyebrow = 'Owner portal'; include __DIR__ . '/partials/topbar.php'; ?>

        <div class="flex-1 overflow-y-auto p-6 md:p-10 lg:p-12">
            <section class="mb-10 animate-fade-in-up">
                <div class="flex flex-col md:flex-row md:items-end justify-between gap-6">
                    <div>
                        <p class="text-accent text-[10px] uppercase tracking-[0.4em] font-bold mb-2">Management Control</p>
                        <h2 class="text-5xl md:text-7xl font-display leading-[0.9] text-black dark:text-white uppercase italic">
                            User & Barber <br><span class="text-stroke text-accent">Management.</span>
                        </h2>
                    </div>
                    <button onclick="showAddModal()" 
                            class="bg-accent text-darker px-6 py-4 rounded-2xl font-bold uppercase tracking-widest hover:scale-105 transition-transform flex items-center gap-2 shadow-xl shadow-accent/20">
                        <i class='bx bx-plus text-xl'></i>
                        ADD NEW RECORD
                    </button>
                </div>
            </section>

            <?php if (isset($_SESSION['success'])): ?>
                <div class="mb-6 bg-green-100 dark:bg-green-900/30 border border-green-500 text-green-700 dark:text-green-300 px-6 py-4 rounded-2xl animate-fade-in-up">
                    <?= $_SESSION['success']; unset($_SESSION['success']); ?>
                </div>
            <?php endif; ?>
            <?php if (isset($_SESSION['error'])): ?>
                <div class="mb-6 bg-red-100 dark:bg-red-900/30 border border-red-500 text-red-700 dark:text-red-300 px-6 py-4 rounded-2xl animate-fade-in-up">
                    <?= $_SESSION['error']; unset($_SESSION['error']); ?>
                </div>
            <?php endif; ?>

            <div class="saas-card animate-fade-in-up anim-delay-100">
                <h5 class="font-display text-3xl uppercase italic tracking-tight mb-6">All System Records</h5>
                
                <div class="overflow-x-auto">
                    <table class="w-full min-w-full">
                        <thead>
                            <tr class="border-b border-black/10 dark:border-white/10">
                                <th class="text-left py-4 px-6 text-[10px] uppercase font-bold tracking-widest text-black/50 dark:text-white/40">ID</th>
                                <th class="text-left py-4 px-6 text-[10px] uppercase font-bold tracking-widest text-black/50 dark:text-white/40">Name/Username</th>
                                <th class="text-left py-4 px-6 text-[10px] uppercase font-bold tracking-widest text-black/50 dark:text-white/40">Email/Contact</th>
                                <th class="text-left py-4 px-6 text-[10px] uppercase font-bold tracking-widest text-black/50 dark:text-white/40">Role</th>
                                <th class="text-left py-4 px-6 text-[10px] uppercase font-bold tracking-widest text-black/50 dark:text-white/40">Joined</th>
                                <th class="text-center py-4 px-6 text-[10px] uppercase font-bold tracking-widest text-black/50 dark:text-white/40">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-black/5 dark:divide-white/5">
                            <?php foreach ($users as $user): ?>
                            <tr class="hover:bg-black/5 dark:hover:bg-white/5 transition-colors group">
                                <td class="py-5 px-6 font-mono text-sm opacity-60"><?= $user['id'] ?></td>
                                <td class="py-5 px-6 font-bold uppercase tracking-wider text-[11px]"><?= htmlspecialchars($user['username']) ?></td>
                                <td class="py-5 px-6 text-sm opacity-80"><?= htmlspecialchars($user['email'] ?? '—') ?></td>
                                <td class="py-5 px-6">
                                    <span class="inline-block px-4 py-1.5 rounded-full text-[9px] font-black uppercase tracking-widest
                                        <?= $user['role'] === 'owner' ? 'bg-red-500/10 text-red-500 border border-red-500/20' : 
                                           ($user['role'] === 'admin' ? 'bg-blue-500/10 text-blue-500 border border-blue-500/20' : 
                                           ($user['role'] === 'barber' ? 'bg-purple-500/10 text-purple-500 border border-purple-500/20' :
                                           ($user['role'] === 'client' ? 'bg-accent/10 text-accent border border-accent/20' : 
                                           'bg-emerald-500/10 text-emerald-500 border border-emerald-500/20'))) ?>">
                                        <?= strtoupper($user['role']) ?>
                                    </span>
                                </td>
                                <td class="py-5 px-6 text-sm text-black/50 dark:text-white/50 italic">
                                    <?= date('M j, Y', strtotime($user['created_at'])) ?>
                                </td>
                                <td class="py-5 px-6 text-center">
                                    <?php if ($user['role'] === 'admin'): ?>
                                        <button onclick="viewUser(<?= $user['id'] ?>, '<?= htmlspecialchars(addslashes($user['username'])) ?>', '<?= htmlspecialchars(addslashes($user['email'] ?? '')) ?>', '<?= $user['role'] ?>')" 
                                                class="w-9 h-9 rounded-xl border border-black/10 dark:border-white/10 flex items-center justify-center hover:bg-blue-500/10 hover:text-blue-500 transition-all text-black/50 dark:text-white/50 mx-auto" title="View Details">
                                            <i class='bx bx-show text-lg'></i>
                                        </button>
                                    <?php else: ?>
                                        <div class="flex justify-center gap-2 opacity-100 lg:opacity-0 group-hover:opacity-100 transition-opacity">
                                            <button onclick="editUser(<?= $user['id'] ?>, '<?= htmlspecialchars(addslashes($user['username'])) ?>', '<?= htmlspecialchars(addslashes($user['email'] ?? '')) ?>', '<?= $user['role'] ?>')" 
                                                    class="w-9 h-9 rounded-xl border border-black/10 dark:border-white/10 flex items-center justify-center hover:bg-accent hover:text-black transition-all text-black/50 dark:text-white/50" title="Edit Record">
                                                <i class='bx bx-edit-alt text-lg'></i>
                                            </button>
                                            <?php if ($user['id'] != $_SESSION['user_id']): ?>
                                            <button onclick="deleteUser(<?= $user['id'] ?>)" 
                                                    class="w-9 h-9 rounded-xl border border-black/10 dark:border-white/10 flex items-center justify-center hover:bg-red-500 hover:text-white transition-all text-red-500" title="Delete Record">
                                                <i class='bx bx-trash text-lg'></i>
                                            </button>
                                            <?php endif; ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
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

    <div id="userModal" class="fixed inset-0 bg-black/90 backdrop-blur-md hidden items-center justify-center z-[100] p-4">
        <div class="bg-[#FFFCF5] dark:bg-[#111111] rounded-[2.5rem] border-2 border-accent/20 shadow-2xl p-8 w-full max-w-md mx-4 transition-all">
            <h3 id="modalTitle" class="font-display text-4xl uppercase italic leading-none mb-8">Add <span class="text-accent">Record</span></h3>
            <form id="userForm" method="POST">
                <input type="hidden" name="action" id="formAction" value="add">
                <input type="hidden" name="user_id" id="userId">
                <div class="space-y-5">
                    <div>
                        <label class="text-[9px] uppercase font-black opacity-40 ml-1 tracking-widest block mb-2">Role</label>
                        <select name="role" id="role" required class="w-full bg-black/5 dark:bg-white/5 rounded-xl px-4 py-3 text-[10px] font-bold uppercase outline-none border border-black/5 dark:border-white/5 focus:ring-2 ring-accent/30 transition-all">
                            <option value="client">Client</option>
                            <option value="staff">Staff</option>
                            <option value="barber">Barber (No Account)</option>
                            <option value="admin">Admin</option>
                            <option value="owner">Owner</option>
                        </select>
                    </div>

                    <div>
                        <label id="usernameLabel" class="text-[9px] uppercase font-black opacity-40 ml-1 tracking-widest block mb-2">Username</label>
                        <input type="text" name="username" id="username" required class="w-full bg-black/5 dark:bg-white/5 rounded-xl px-4 py-3 text-[10px] font-bold uppercase outline-none border border-black/5 dark:border-white/5 focus:ring-2 ring-accent/30 transition-all">
                    </div>

                    <div>
                        <label id="emailLabel" class="text-[9px] uppercase font-black opacity-40 ml-1 tracking-widest block mb-2">Email</label>
                        <input type="text" name="email" id="email" class="w-full bg-black/5 dark:bg-white/5 rounded-xl px-4 py-3 text-[10px] font-bold uppercase outline-none border border-black/5 dark:border-white/5 focus:ring-2 ring-accent/30 transition-all">
                    </div>
                    
                    <div id="passwordDiv" class="bg-accent/10 border border-accent/20 p-4 rounded-2xl text-accent hidden">
                        <p id="passwordNote" class="text-[10px] uppercase tracking-widest font-black flex items-center">
                            <i class='bx bx-info-circle text-lg mr-2'></i> Default password: Admin123
                        </p>
                    </div>
                </div>
                <div class="flex gap-3 mt-8">
                    <button type="button" onclick="closeModal()" class="flex-1 py-4 rounded-2xl border border-black/10 dark:border-white/10 font-black text-[10px] uppercase tracking-widest hover:bg-black/5 dark:hover:bg-white/5 transition-colors">CANCEL</button>
                    <button type="submit" id="saveBtn" class="flex-1 py-4 rounded-2xl bg-accent text-darker font-black text-[10px] uppercase tracking-widest shadow-xl shadow-accent/20 hover:brightness-110 transition-all">SAVE RECORD</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function toggleSidebar() { document.getElementById('sidebar').classList.toggle('-translate-x-full'); }

        // ================= NOTIFICATION BELL DROPDOWN LOGIC ================= //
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
                if (globalBadge) globalBadge.classList.remove('hidden');
                if (textBadge) {
                    textBadge.textContent = `${newCount} New`;
                    textBadge.className = "text-[9px] font-bold uppercase tracking-widest text-accent bg-accent/10 px-2.5 py-1 rounded-full border border-accent/20";
                }
                if (bellIcon) bellIcon.classList.add('animate-bell');
            } else {
                if (globalBadge) globalBadge.classList.add('hidden');
                if (textBadge) {
                    textBadge.textContent = "0 New";
                    textBadge.className = "text-[9px] font-bold uppercase tracking-widest text-black/30 dark:text-white/30 bg-black/5 dark:bg-white/5 px-2.5 py-1 rounded-full";
                }
                if (bellIcon) bellIcon.classList.remove('animate-bell');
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
                unreadDot.style.transition = 'all 0.3s';
                unreadDot.style.opacity = '0';
                unreadDot.style.transform = 'scale(0)';
                setTimeout(() => unreadDot.remove(), 300);
            }
            
            buttonElement.remove();
            item.classList.add('opacity-60');

            decreaseUnreadCount();

            // Sinesend ang request sa owner_notif.php
            fetch('owner_notif.php', { method: 'POST', headers: { 'Content-Type': 'application/x-www-form-urlencoded' }, body: 'mark_read_id=' + id });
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

            // Sinesend ang request sa owner_notif.php
            fetch('owner_notif.php', { method: 'POST', headers: { 'Content-Type': 'application/x-www-form-urlencoded' }, body: 'clear_id=' + id });
        }

        document.addEventListener('click', function(event) {
            const notifBtn = document.getElementById('notifBtnContainer');
            const notifDropdown = document.getElementById('notifDropdown');
            if (notifBtn && !notifBtn.contains(event.target)) {
                if(notifDropdown && !notifDropdown.classList.contains('hidden')) {
                    notifDropdown.classList.remove('scale-100', 'opacity-100');
                    notifDropdown.classList.add('scale-95', 'opacity-0');
                    setTimeout(() => notifDropdown.classList.add('hidden'), 200);
                }
            }
        });
        // ==================================================================== //

        // Logic para ma-detect kung Barber ang pinili at palitan ang UI texts dynamically
        function handleRoleChange() {
            const roleSelect = document.getElementById('role').value;
            const action = document.getElementById('formAction').value;
            
            if (roleSelect === 'barber') {
                document.getElementById('usernameLabel').textContent = "Barber Name";
                document.getElementById('emailLabel').textContent = "Contact Number";
                document.getElementById('passwordDiv').style.display = 'none'; // Walang password note ang barber
            } else {
                document.getElementById('usernameLabel').textContent = "Username";
                document.getElementById('emailLabel').textContent = "Email";
                if(action === 'add') {
                    document.getElementById('passwordDiv').style.display = 'block'; // Ipakita uli ang default password note
                }
            }
        }

        document.getElementById('role').addEventListener('change', handleRoleChange);
        
        function resetFormState() {
            document.getElementById('username').disabled = false;
            document.getElementById('email').disabled = false;
            document.getElementById('role').disabled = false;
            document.getElementById('saveBtn').style.display = 'block';
        }

        function showAddModal() { 
            resetFormState();
            document.getElementById('modalTitle').innerHTML = "Add <span class='text-accent'>Record</span>"; 
            document.getElementById('formAction').value = "add"; 
            document.getElementById('userForm').reset(); 
            
            handleRoleChange(); // Update labels based on default select
            
            document.getElementById('userModal').classList.remove('hidden'); 
            document.getElementById('userModal').classList.add('flex'); 
        }
        
        function editUser(id, username, email, role) { 
            resetFormState();
            document.getElementById('modalTitle').innerHTML = "Edit <span class='text-accent'>Record</span>"; 
            document.getElementById('formAction').value = "edit"; 
            document.getElementById('userId').value = id; 
            document.getElementById('username').value = username; 
            document.getElementById('email').value = email; 
            document.getElementById('role').value = role; 
            
            document.getElementById('passwordDiv').style.display = 'none'; // Hide password note when editing
            handleRoleChange(); // Update labels
            
            document.getElementById('userModal').classList.remove('hidden'); 
            document.getElementById('userModal').classList.add('flex'); 
        }

        function viewUser(id, username, email, role) {
            document.getElementById('modalTitle').innerHTML = "View <span class='text-accent'>Details</span>"; 
            document.getElementById('userId').value = id; 
            
            document.getElementById('username').value = username; 
            document.getElementById('username').disabled = true; 
            
            document.getElementById('email').value = email; 
            document.getElementById('email').disabled = true; 
            
            document.getElementById('role').value = role; 
            document.getElementById('role').disabled = true; 
            
            document.getElementById('passwordDiv').style.display = 'none';
            document.getElementById('saveBtn').style.display = 'none';
            
            handleRoleChange(); // Update labels
            
            document.getElementById('userModal').classList.remove('hidden'); 
            document.getElementById('userModal').classList.add('flex'); 
        }

        function closeModal() { 
            document.getElementById('userModal').classList.add('hidden'); 
            document.getElementById('userModal').classList.remove('flex'); 
        }
        
        function deleteUser(id) { 
            if (confirm("Are you sure you want to permanently delete this record?")) { 
                window.location.href = `owner_management.php?delete=${id}`; 
            } 
        }
        
        document.getElementById('userModal').addEventListener('click', function(e) { 
            if (e.target === this) closeModal(); 
        });
    </script>
    <?php include __DIR__ . '/partials/portal_scripts.php'; ?>
</body>
</html>
