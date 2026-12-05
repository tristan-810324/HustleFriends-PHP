<?php
session_start();
date_default_timezone_set('Asia/Manila');
require_once("../config/db.php");

// PHPMailer Integration
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require __DIR__ . '/../PHPMailer/src/Exception.php';
require __DIR__ . '/../PHPMailer/src/PHPMailer.php';
require __DIR__ . '/../PHPMailer/src/SMTP.php';

// Security Check - Staff Only
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'staff') {
    header("Location: ../auth/login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$username = $_SESSION['username'];
$email = $_SESSION['email']; 
$page_title = "REPLY TERMINAL ® HUSTLE FRIENDS";

// ================= FETCH ALL NOTIFICATIONS FOR BELL =================
$all_notifications = [];
$total_unread = 0;

$notif_query = $conn->prepare("SELECT id, type, title, message, is_read, DATE_FORMAT(created_at, '%b %d, %Y') as notif_date, DATE_FORMAT(created_at, '%h:%i %p') as notif_time, DATE_FORMAT(created_at, '%b %d, %Y • %h:%i %p') as time_ago FROM notifications WHERE user_id = ? AND is_hidden = 0 ORDER BY created_at DESC LIMIT 50");

if ($notif_query) {
    $notif_query->bind_param("i", $user_id);
    $notif_query->execute();
    $result = $notif_query->get_result();

    while ($row = $result->fetch_assoc()) {
        $icon = "bx-bell";
        $icon_bg = "bg-black/10 text-black dark:bg-white/10 dark:text-white";
        $icon_color = "text-black/60 dark:text-white/60";

        $type = strtolower($row['type']);
        if (strpos($type, 'sales') !== false || strpos($type, 'booking') !== false || strpos($type, 'order') !== false) {
            $icon = "bx-shopping-bag";
            $icon_bg = "bg-green-500/10";
            $icon_color = "text-green-500";
        } elseif (strpos($type, 'membership') !== false || strpos($type, 'vip') !== false) {
            $icon = "bx-crown";
            $icon_bg = "bg-accent/10";
            $icon_color = "text-accent";
        }

        $is_unread = ($row['is_read'] == 0);
        if ($is_unread) $total_unread++;

        $all_notifications[] = [
            "id" => $row['id'],
            "icon" => $icon,
            "icon_bg" => $icon_bg,
            "icon_color" => $icon_color,
            "title" => $row['title'],
            "message" => $row['message'],
            "time_ago" => $row['time_ago'],
            "is_unread" => $is_unread
        ];
    }
    $notif_query->close();
}

// ================= DYNAMIC PENDING PACKAGES ALERT LOGIC =================
$pending_pack_query_alert = $conn->query("SELECT COUNT(id) as to_pack FROM sales WHERE status = 'pending_pack'");
if ($pending_pack_query_alert) {
    $pending_data_alert = $pending_pack_query_alert->fetch_assoc();
    if ($pending_data_alert['to_pack'] > 0) {
        $to_pack_count_alert = $pending_data_alert['to_pack'];
        
        $dynamic_notif = [
            "id" => 999999999, // Fake ID for dynamic handling
            "icon" => "bx-box bx-tada", 
            "icon_bg" => "bg-red-500/10",
            "icon_color" => "text-red-500",
            "title" => "Action Required: Packing",
            "message" => "There are $to_pack_count_alert pending package(s) ready for shipment. Please proceed to the Fulfillment Hub.",
            "time_ago" => "System Alert",
            "is_unread" => true
        ];
        
        // Push this alert to the very top of notifications
        array_unshift($all_notifications, $dynamic_notif);
        $total_unread++;
    }
}
// ========================================================================

$notif_bell = array_slice($all_notifications, 0, 5);
$unread_count = $total_unread;
// ========================================================================

$msg_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$inquiry = null;

// Fetch unique target message data
$stmt = $conn->prepare("SELECT * FROM contacts WHERE id = ?");
$stmt->bind_param("i", $msg_id);
$stmt->execute();
$res = $stmt->get_result();
if ($res && $res->num_rows > 0) {
    $inquiry = $res->fetch_assoc();
} else {
    header("Location: staff_messages.php");
    exit;
}

$status_msg = "";
$status_type = "";

// Handle Form Submission and Send Email via SMTP
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_reply'])) {
    $reply_body = trim($_POST['reply_message'] ?? '');
    $to_email = $inquiry['email'];
    
    // Translate the subject mapping into a professional English framework
    $display_subject = "Other Matters";
    switch($inquiry['subject']) {
        case 'barber': $display_subject = "Barber Booking / Inquiry (Cut)"; break;
        case 'shop':   $display_subject = "Apparel & Merch Inquiry (Wear)"; break;
        case 'cafe':   $display_subject = "Cafe & Coffee Orders (Brew)"; break;
        case 'collab': $display_subject = "Business Collaboration"; break;
        case 'others': $display_subject = "Other Matters"; break;
        default:       $display_subject = $inquiry['subject']; break;
    }
    
    $reply_subject = "Re: Hustle Friends Inquiry - " . strtoupper($display_subject);

    if (!empty($reply_body)) {
        $mail = new PHPMailer(true);
        try {
            // Gmail SMTP Authentication Setup
            $mail->isSMTP();
            $mail->Host = 'smtp.gmail.com';
            $mail->SMTPAuth = true;
            $mail->Username = 'tristanivanbautista81@gmail.com'; 
            $mail->Password = 'loikpimgzrqoxbkm'; 
            $mail->SMTPSecure = 'tls';
            $mail->Port = 587;

            // Email Layout Routing Settings
            $mail->setFrom('no-reply@hustlefriends.com', 'Hustle Friends Co.');
            $mail->addAddress($to_email, $inquiry['name']);

            // EMBEDDING IMAGE DATA (Saves from Dark Mode invisible rendering issue)
            $logo_path = __DIR__ . '/../public/assets/img/HustleLogoBlack.png';
            if (file_exists($logo_path)) {
                $mail->addEmbeddedImage($logo_path, 'hustle_logo', 'HustleLogoBlack.png');
            }

            $mail->isHTML(true);
            $mail->Subject = $reply_subject;
            
            // Professional English HTML Email Template with Dark-mode safety wrapper
            $mail->Body = "
            <html>
            <body style='font-family: Arial, sans-serif; color: #333333; line-height: 1.6; background-color: #F0F2F5; padding: 30px;'>
                <div style='max-width: 600px; margin: 0 auto; padding: 35px; border: 2px solid #C6A664; border-radius: 28px; background-color: #FFFFFF; box-shadow: 0 4px 20px rgba(0,0,0,0.05);'>
                    
                    <!-- FIXED: Nilakihan ang height ng logo at dinagdagan ang padding at margins -->
                    <div style='background-color: #FFFFFF; padding: 25px 15px; text-align: center; border-radius: 16px; margin-bottom: 30px; border: 1px solid #F0F2F5;'>
                        <img src='cid:hustle_logo' alt='Hustle Friends Co.' style='height: 75px; width: auto; max-width: 100%; display: inline-block; filter: none !important;'>
                    </div>
                    
                    <p style='font-size: 14px;'>Dear <b>{$inquiry['name']}</b>,</p>
                    <p style='font-size: 14px;'>Thank you for reaching out to us. Here is the official response from our Management regarding your inquiry on <b>{$display_subject}</b>:</p>
                    
                    <div style='background-color: #F9F9F9; border-left: 4px solid #C6A664; padding: 20px; margin: 25px 0; font-style: italic; border-radius: 8px; color: #111111; font-size: 14px; min-height: 80px; white-space: pre-line;'>
                        " . htmlspecialchars($reply_body) . "
                    </div>
                    
                    <p style='font-size: 13px; margin-top: 20px;'>If you have any further questions or require additional support, feel free to reply to this message thread.</p>
                    
                    <p style='font-size: 11px; color: #888888; margin-top: 40px; border-top: 1px dashed #E5E7EB; padding-top: 20px; text-align: center; font-weight: bold;'>
                        Hustle Friends Co. ® 2026 • Wear • Cut • Brew
                    </p>
                </div>
            </body>
            </html>";

            // Transmit email packet
            $mail->send();

            // Success configuration management redirections
            $conn->query("UPDATE contacts SET is_read = 1 WHERE id = $msg_id");
            
            // --- INSERT LOG RECORD ---
            $log_action = "Customer Inquiry Reply";
            $log_details = "Sent an email response to " . $to_email . " regarding " . strtoupper($display_subject);
            $log_stmt = $conn->prepare("INSERT INTO activity_logs (user_id, username, role, action_type, details) VALUES (?, ?, ?, ?, ?)");
            $log_stmt->bind_param("issss", $_SESSION['user_id'], $_SESSION['username'], $_SESSION['role'], $log_action, $log_details);
            $log_stmt->execute();
            // --------------------------

            $_SESSION['success'] = "Reply successfully transmitted in English to " . $to_email;
            header("Location: staff_messages.php");
            exit();

        } catch (Exception $e) {
            $status_msg = "Mailer Protocol Error: {$mail->ErrorInfo}";
            $status_type = "error";
        }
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

        .input-field { @apply w-full bg-black/5 dark:bg-white/5 p-4 rounded-xl text-xs font-semibold outline-none border border-black/5 dark:border-white/5 focus:ring-2 ring-accent/30 transition-all text-black dark:text-white; }
        
        /* --- MANIPIS NA SCROLLBAR KAGAYA NG NASA DASHBOARD --- */
        ::-webkit-scrollbar { width: 4px; height: 4px; }
        ::-webkit-scrollbar-track { @apply bg-[#E5E7EB] dark:bg-[#1A1A1A] rounded-full; }
        ::-webkit-scrollbar-thumb { @apply bg-black/20 dark:bg-white/10 rounded-full transition-colors hover:bg-accent dark:hover:bg-accent; }
        * { scrollbar-width: thin; scrollbar-color: rgba(0,0,0,0.2) transparent; }
        .dark * { scrollbar-color: rgba(255,255,255,0.1) transparent; }

        @media (max-width: 1024px) {
            .hide-scroll-mobile::-webkit-scrollbar { display: none; }
            .hide-scroll-mobile { -ms-overflow-style: none; scrollbar-width: none; }
        }

        .anim-delay-100 { animation-delay: 100ms; opacity: 0; }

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
        <div class="p-8 flex justify-between items-center shrink-0">
            <img src="../public/assets/img/HustleLogoBlack.png" alt="Logo" class="h-8 w-auto dark:invert opacity-90">
            <button onclick="toggleSidebar()" class="lg:hidden text-2xl text-accent"><i class='bx bx-x'></i></button>
        </div>

        <nav class="flex-1 mt-4 overflow-y-auto custom-scrollbar">
            <p class="px-8 text-[9px] uppercase tracking-[0.4em] font-bold text-black/20 dark:text-white/10 mb-3">Staff Menu</p>
            <a href="staff_dashboard.php" class="nav-link"><i class='bx bxs-grid-alt text-xl'></i><span class="text-[11px] uppercase tracking-[0.2em]">Staff Home</span></a>
            <a href="staff_managebooking.php" class="nav-link"><i class='bx bx-calendar-event text-xl'></i><span class="text-[11px] uppercase tracking-[0.2em]">Manage Bookings</span></a>
            <a href="staff_pos.php" class="nav-link"><i class='bx bx-wallet text-xl'></i><span class="text-[11px] uppercase tracking-[0.2em]">Walkin Payment</span></a>
            <a href="staff_inventory.php" class="nav-link"><i class='bx bx-package text-xl'></i><span class="text-[11px] uppercase tracking-[0.2em]">Inventory</span></a>

            <p class="px-8 text-[9px] uppercase tracking-[0.4em] font-bold text-black/20 dark:text-white/10 mb-3 mt-8">Sales & Reports</p>
            <a href="staff_paymenthistory.php" class="nav-link"><i class='bx bx-receipt text-xl'></i><span class="text-[11px] uppercase tracking-[0.2em]">Payment History</span></a>
            <a href="staff_topack.php" class="nav-link"><i class='bx bx-box text-xl'></i><span class="text-[11px] uppercase tracking-[0.2em]">Ready to Pack</span></a> 
            <p class="px-8 text-[9px] uppercase tracking-[0.4em] font-bold text-black/20 dark:text-white/10 mb-3 mt-8">System</p>
            <a href="staff_messages.php" class="nav-link active"><i class='bx bx-envelope text-xl'></i><span class="text-[11px] uppercase tracking-[0.2em]">Messages</span></a>
            <a href="staff_profile.php" class="nav-link"><i class='bx bx-user-pin text-xl'></i><span class="text-[11px] uppercase tracking-[0.2em]">Profile</span></a>
        </nav>

        <div class="p-8 border-t border-black/10 dark:border-white/5 shrink-0">
            <a href="../auth/logout.php" class="flex items-center gap-4 text-red-600 hover:text-red-500 transition-colors uppercase tracking-[0.2em] text-[10px] font-bold">
                <i class='bx bx-log-out-circle text-xl'></i> Sign Out
            </a>
        </div>
    </aside>

    <main class="flex-1 flex flex-col min-w-0 h-full relative">
        <header class="h-16 shrink-0 border-b border-black/10 dark:border-white/5 bg-white/90 dark:bg-[#0F0F0F]/80 backdrop-blur-md flex items-center justify-between px-6 md:px-10 z-40">
            <div class="flex items-center gap-4">
                <button onclick="toggleSidebar()" class="lg:hidden text-2xl text-accent"><i class='bx bx-menu-alt-left'></i></button>
                <h1 class="text-xl font-display text-black dark:text-white uppercase tracking-tight">Staff <span class="italic text-stroke">Terminal</span></h1>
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
                            <span id="dropdownCountBadge" class="<?php echo ($unread_count > 0) ? 'text-accent bg-accent/10 border-accent/20' : 'text-black/30 dark:text-white/30 bg-black/5 dark:bg-white/5 border-transparent'; ?> text-[9px] font-bold uppercase tracking-widest px-2.5 py-1 rounded-full border transition-all duration-300"><?php echo $unread_count; ?> New</span>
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
                            <a href="staff_notif.php" class="text-[10px] uppercase tracking-[0.2em] font-bold text-black/40 dark:text-white/40 hover:text-accent dark:hover:text-accent transition-colors block w-full">View All Notifications</a>
                        </div>
                    </div>
                </div>
            </div>
        </header>

        <div class="flex-1 overflow-y-auto p-8 md:p-10 custom-scrollbar">
            <section class="mb-8">
                <p class="text-accent text-[10px] uppercase tracking-[0.4em] font-bold mb-2">Internal Correspondence</p>
                <h2 class="text-5xl md:text-6xl font-display leading-[0.9] text-black dark:text-white uppercase">Compose <br><span class="text-stroke italic text-accent">Reply.</span></h2>
                
                <?php if ($status_msg): ?>
                    <div class="mt-4 p-4 bg-red-500/10 border border-red-500/20 rounded-xl text-xs font-semibold text-red-500">
                        ⚠️ <?php echo $status_msg; ?>
                    </div>
                <?php endif; ?>
            </section>

            <div class="grid grid-cols-1 xl:grid-cols-5 gap-8">
                <!-- SENDER INQUIRY PREVIEW -->
                <div class="xl:col-span-2 space-y-6">
                    <div class="bg-white dark:bg-[#151515] p-8 rounded-[2.5rem] border-2 border-black/[0.08] dark:border-white/10 shadow-xl bg-accent/[0.01]">
                        <h4 class="font-display text-2xl uppercase text-accent tracking-wider mb-4">// Original Inquiry</h4>
                        <div class="space-y-4 text-xs">
                            <div>
                                <span class="block uppercase tracking-widest font-black opacity-30 text-[9px]">Sender Name</span>
                                <p class="text-sm font-bold uppercase text-black dark:text-white"><?= htmlspecialchars($inquiry['name']) ?></p>
                            </div>
                            <div>
                                <span class="block uppercase tracking-widest font-black opacity-30 text-[9px]">Email Destination</span>
                                <p class="text-sm font-mono text-black dark:text-white"><?= htmlspecialchars($inquiry['email']) ?></p>
                            </div>
                            <div>
                                <span class="block uppercase tracking-widest font-black opacity-30 text-[9px]">Topic Subject</span>
                                <p class="text-sm font-bold text-black dark:text-white">
                                    <?php 
                                        switch($inquiry['subject']) {
                                            case 'barber': echo "BARBER BOOKING / INQUIRY (CUT)"; break;
                                            case 'shop':   echo "APPAREL & MERCH INQUIRY (WEAR)"; break;
                                            case 'cafe':   echo "CAFE & COFFEE ORDERS (BREW)"; break;
                                            case 'collab': echo "BUSINESS COLLABORATION"; break;
                                            case 'others': echo "OTHER MATTERS"; break;
                                            default:       echo strtoupper(htmlspecialchars($inquiry['subject'])); break;
                                        }
                                    ?>
                                </p>
                            </div>
                            <div class="pt-4 border-t border-black/5 dark:border-white/5">
                                <span class="block uppercase tracking-widest font-black opacity-30 text-[9px] mb-2">Message Payload</span>
                                <div class="bg-black/5 dark:bg-white/5 p-4 rounded-xl leading-relaxed italic opacity-80 max-h-48 overflow-y-auto custom-scrollbar">
                                    "<?= htmlspecialchars($inquiry['message']) ?>"
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- REPLY FORM EDITOR -->
                <div class="xl:col-span-3">
                    <form method="POST" class="bg-white dark:bg-[#151515] p-8 rounded-[2.5rem] border-2 border-black/[0.08] dark:border-white/10 shadow-xl space-y-6">
                        <div>
                            <h5 class="font-display text-3xl uppercase italic tracking-tight mb-2">Message <span class="text-accent">Console</span></h5>
                            <p class="text-[9px] uppercase tracking-[0.3em] opacity-30 mb-6">Type your answer directly to the client's pipeline</p>
                        </div>

                        <div>
                            <label class="text-[9px] uppercase font-black opacity-40 ml-1 tracking-widest block mb-2">Your Answer</label>
                            <textarea name="reply_message" rows="8" required placeholder="Type your professional response here, Ka-Hustle..." class="input-field resize-none leading-relaxed text-sm custom-scrollbar"></textarea>
                        </div>

                        <div class="flex gap-3 pt-4 border-t border-black/5 dark:border-white/5">
                            <a href="staff_messages.php" class="flex-1 py-4 rounded-xl border border-black/20 dark:border-white/20 font-black uppercase tracking-widest text-[10px] text-center block hover:bg-black/5 dark:hover:bg-white/5 transition-colors">CANCEL</a>
                            <button type="submit" name="send_reply" class="flex-1 py-4 rounded-xl bg-accent text-darker font-black uppercase tracking-widest text-[10px] shadow-xl shadow-accent/10 hover:scale-[1.02] transition-transform">TRANSMIT EMAIL</button>
                        </div>
                    </form>
                </div>
            </div>
            
            <footer class="mt-20 py-10 border-t border-black/5 dark:border-white/5 flex flex-col md:flex-row justify-between items-center opacity-30 gap-6">
                <p class="text-[9px] uppercase tracking-[0.8em] font-black">Hustle Friends Co. ® 2026</p>
                <div class="flex gap-8">
                    <p class="text-[9px] uppercase tracking-[0.2em] font-bold italic text-accent">Staff Portal</p>
                    <p class="text-[9px] uppercase tracking-[0.2em] font-bold italic text-accent">Authorized Personnel</p>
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
        
        // Pinanatili ang dark mode logic para magamit mo kapag nilipat sa Settings
        function toggleDarkMode() {
            if (document.documentElement.classList.contains('dark')) {
                document.documentElement.classList.remove('dark');
                localStorage.setItem('color-theme', 'light');
            } else {
                document.documentElement.classList.add('dark');
                localStorage.setItem('color-theme', 'dark');
            }
        }

        // ================= NOTIFICATION BELL LOGIC (MULA SA staff_dashboard.php) ================= //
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
                    textBadge.className = "text-[9px] font-bold uppercase tracking-widest text-accent bg-accent/10 px-2.5 py-1 rounded-full border border-accent/20 transition-all duration-300";
                }
                if (bellIcon) bellIcon.classList.add('animate-bell');
            } else {
                if (globalBadge) globalBadge.classList.add('hidden');
                if (textBadge) {
                    textBadge.textContent = "0 New";
                    textBadge.className = "text-[9px] font-bold uppercase tracking-widest text-black/30 dark:text-white/30 bg-black/5 dark:bg-white/5 px-2.5 py-1 rounded-full border border-transparent transition-all duration-300";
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

        function checkEmptyState() {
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

        // Pansinin: Ang fetch dito ay naka-turo sa 'staff_notif.php' para ma-update ang DB properly.
        function markItemAsRead(event, buttonElement, id) {
            event.stopPropagation();
            
            // Skip database update if it's the dynamic pending pack alert
            if (id === 999999999) {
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
                return;
            }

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

            // POST request to staff_notif.php na siyang may hawak ng AJAX logic
            fetch('staff_notif.php', { 
                method: 'POST', 
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' }, 
                body: 'mark_read_id=' + id 
            });
        }

        function clearDropdownItem(event, buttonElement, id) {
            event.stopPropagation();
            const item = buttonElement.closest('.group\\/item');
            
            // Skip database update if it's the dynamic pending pack alert
            if (id === 999999999) {
                if (item.querySelector('.unread-dot')) {
                    decreaseUnreadCount();
                }
                item.style.transition = 'all 0.3s';
                item.style.opacity = '0';
                item.style.transform = 'translateX(20px)';
                setTimeout(() => {
                    item.remove();
                    checkEmptyState();
                }, 300);
                return;
            }

            if (item.querySelector('.unread-dot')) {
                decreaseUnreadCount();
            }

            item.style.transition = 'all 0.3s';
            item.style.opacity = '0';
            item.style.transform = 'translateX(20px)';
            
            setTimeout(() => {
                item.remove();
                checkEmptyState();
            }, 300);

            // POST request to staff_notif.php
            fetch('staff_notif.php', { 
                method: 'POST', 
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' }, 
                body: 'clear_id=' + id 
            });
        }

        // Close dropdown when clicked outside
        document.addEventListener('click', function(event) {
            const notifBtn = document.getElementById('notifBtnContainer');
            const notifDropdown = document.getElementById('notifDropdown');
            if (notifBtn && notifDropdown && !notifBtn.contains(event.target)) {
                notifDropdown.classList.remove('scale-100', 'opacity-100');
                notifDropdown.classList.add('scale-95', 'opacity-0');
                setTimeout(() => notifDropdown.classList.add('hidden'), 200);
            }
        });
    </script>
</body>
</html>