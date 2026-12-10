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
require_once __DIR__ . '/../config/smtp.php';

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
            configure_hustle_smtp($mail);

            // Email Layout Routing Settings
            $mail->setFrom($_ENV['SMTP_FROM_EMAIL'], 'Hustle Friends Co.');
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
    <link rel="icon" type="image/png" href="../public/assets/img/favicon.png" />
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
    <link href="../public/assets/css/app.css" rel="stylesheet" />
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
            body { @apply font-body bg-[#F6F3EC] dark:bg-darker text-black dark:text-white antialiased min-h-screen transition-colors duration-500 overflow-x-hidden; }
        }
        .text-stroke { -webkit-text-stroke: 1px rgba(0,0,0,0.5); color: transparent; }
        .dark .text-stroke { -webkit-text-stroke: 1px rgba(255,255,255,0.5); color: transparent; }
        

        .input-field { @apply w-full bg-black/5 dark:bg-white/5 p-4 rounded-xl text-xs font-semibold outline-none border border-black/5 dark:border-white/5 focus:ring-2 ring-accent/30 transition-all text-black dark:text-white; }
        
        /* --- MANIPIS NA SCROLLBAR KAGAYA NG NASA DASHBOARD --- */
        ::-webkit-scrollbar { width: 4px; height: 4px; }
        ::-webkit-scrollbar-track { @apply bg-[#E5E7EB] dark:bg-[#1A1A1A] rounded-full; }
        ::-webkit-scrollbar-thumb { @apply bg-black/20 dark:bg-white/10 rounded-full transition-colors hover:bg-accent dark:hover:bg-accent; }
        * { scrollbar-width: thin; scrollbar-color: rgba(0,0,0,0.2) transparent; }
        .dark * { scrollbar-color: rgba(255,255,255,0.1) transparent; }




    </style>
</head>

<body class="flex flex-col lg:flex-row h-screen">

    <?php include __DIR__ . '/partials/sidebar.php'; ?>

    <main class="flex-1 flex flex-col min-w-0 h-full relative">
        <?php include __DIR__ . '/partials/topbar.php'; ?>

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
                    <div class="bg-[#FFFCF5] dark:bg-[#151515] p-8 rounded-[2.5rem] border-2 border-black/[0.08] dark:border-white/10 shadow-xl bg-accent/[0.01]">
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
                    <form method="POST" class="bg-[#FFFCF5] dark:bg-[#151515] p-8 rounded-[2.5rem] border-2 border-black/[0.08] dark:border-white/10 shadow-xl space-y-6">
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
