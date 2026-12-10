<?php
session_start();
date_default_timezone_set('Asia/Manila'); // Siguraduhing tama ang time para sa past time check
require_once("../config/db.php");
require_once("../config/payments.php");

// Security Check
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'client') {
    header("Location: ../auth/login.php");
    exit;
}

$username = $_SESSION['username'];
$email = $_SESSION['email'];
$user_id = $_SESSION['user_id'];
$page_title = "APPOINTMENTS ® HUSTLE FRIENDS";

// ================= FETCH BARBERS =================
$barbers = [];
$barber_query = "SELECT id, username FROM users WHERE role = 'barber' ORDER BY username ASC";
$barber_result = $conn->query($barber_query);
if ($barber_result && $barber_result->num_rows > 0) {
    while ($row = $barber_result->fetch_assoc()) {
        $barbers[] = $row;
    }
}
// =================================================

// ================= FETCH ACTIVE PLAN FROM DATABASE =================

// 1. AUTO-EXPIRE: I-update sa 'Expired' kapag lumagpas na sa expiry date ngayon bago mag-book
$expire_stmt = $conn->prepare("UPDATE user_memberships SET status = 'Expired' WHERE user_id = ? AND status = 'Active' AND expiry_date < CURRENT_DATE()");
$expire_stmt->bind_param("i", $user_id);
$expire_stmt->execute();
$expire_stmt->close();

// 2. KUNIN ANG VALID PLAN
$current_plan = ["active" => false];
$plan_query = $conn->prepare("SELECT plan_name, sessions_left, total_sessions, DATE_FORMAT(expiry_date, '%b %d, %Y') as expiry FROM user_memberships WHERE user_id = ? AND status = 'Active' AND sessions_left > 0 ORDER BY id DESC LIMIT 1");
$plan_query->bind_param("i", $user_id);
$plan_query->execute();
$plan_result = $plan_query->get_result();

if ($plan_result->num_rows > 0) {
    $plan_row = $plan_result->fetch_assoc();
    $current_plan = [
        "active" => true,
        "name" => $plan_row['plan_name'],
        "sessions_left" => $plan_row['sessions_left'],
        "total_sessions" => $plan_row['total_sessions'],
        "expiry" => $plan_row['expiry']
    ];
}
$plan_query->close();

// ==================================================================
// MEMBERSHIP DEDUCTION LOGIC & ADVANCED APPOINTMENT SAVING
// ==================================================================
$booking_alert = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['service'])) {
    
    $date = $_POST['booking_date'];
    $time = $_POST['booking_time'];
    $barber = $_POST['barber'];
    
    // Convert sa timestamp para sa real-time checking
    $booking_datetime = strtotime("$date $time");
    $current_datetime = time();

    // VALIDATION 1: Bawal mag-book sa past time o past date
    if ($booking_datetime < $current_datetime) {
        $booking_alert = "error_past_time";
        
    // VALIDATION 2: Bawal mag-book sa past time o past date
    } elseif ($booking_datetime < $current_datetime) {
        $booking_alert = "error_past_time";
        
    } else {
        // VALIDATION 3: Conflict Check (1 hour interval per barber)
        $conflict = false;
        
        if ($barber !== "Any Available") {
            // I-check kung may appointment na yung SPECIFIC BARBER sa oras na to
            $check_sql = "SELECT time FROM appointments WHERE date = ? AND barber = ? AND status IN ('Pending', 'Approved')";
            $stmt_check = $conn->prepare($check_sql);
            $stmt_check->bind_param("ss", $date, $barber);
            $stmt_check->execute();
            $res_check = $stmt_check->get_result();
            
            while($row = $res_check->fetch_assoc()) {
                $existing_time = strtotime($row['time']);
                $new_time = strtotime($time);
                // 3600 seconds = 1 Hour difference gap
                if (abs($existing_time - $new_time) < 3600) {
                    $conflict = true;
                    break;
                }
            }
            $stmt_check->close();
            
        } else {
            // Kapag "ANY AVAILABLE", i-check kung busy lahat ng barbers
            $check_sql = "SELECT barber, time FROM appointments WHERE date = ? AND status IN ('Pending', 'Approved') AND barber != 'Any Available'";
            $stmt_check = $conn->prepare($check_sql);
            $stmt_check->bind_param("s", $date);
            $stmt_check->execute();
            $res_check = $stmt_check->get_result();
            
            $busy_barbers = [];
            while($row = $res_check->fetch_assoc()) {
                $existing_time = strtotime($row['time']);
                $new_time = strtotime($time);
                if (abs($existing_time - $new_time) < 3600) {
                    $busy_barbers[] = $row['barber'];
                }
            }
            $stmt_check->close();
            
            // Bilangin kung ilan yung busy barbers sa oras na to
            $busy_barbers = array_unique($busy_barbers);
            if (count($busy_barbers) >= count($barbers) && count($barbers) > 0) {
                $conflict = true; // Wala nang libreng barber
            }
        }

        // Members with an active plan use a session. Everyone else pays online first (PayMongo).
        $use_session = ($current_plan['active'] && $current_plan['sessions_left'] > 0);

        if ($conflict) {
            $booking_alert = "error_conflict";
        } elseif (!$use_session) {
            // ===================== ONLINE PAYMENT =====================
            ensure_payments_table($conn);
            $service_name = $_POST['service'];
            $prices = hustle_service_prices();
            $price = $prices[$service_name] ?? 0;

            if ($price <= 0) {
                $booking_alert = "error_payment";
            } else {
                $notes = isset($_POST['notes']) ? $_POST['notes'] : '';
                if (!empty($_POST['specific_style'])) {
                    $notes = "Style Request: " . $_POST['specific_style'] . " | " . $notes;
                }
                $booking_id = "#HF-" . strtoupper(bin2hex(random_bytes(16)));

                // 1. Save the booking as "Awaiting Payment" (not visible to staff until paid)
                $apt_stmt = $conn->prepare("INSERT INTO appointments (booking_id, user_id, service, date, time, barber, notes, payment_status, status) VALUES (?, ?, ?, ?, ?, ?, ?, 'Unpaid', 'Awaiting Payment')");
                $apt_stmt->bind_param("sisssss", $booking_id, $user_id, $service_name, $date, $time, $barber, $notes);
                $apt_stmt->execute();
                $apt_id = $conn->insert_id;
                $apt_stmt->close();

                // 2. Save the pending payment
                $description = "Hustle Friends: " . $service_name . " (" . $booking_id . ")";
                $pay_stmt = $conn->prepare("INSERT INTO payments (user_id, appointment_id, booking_id, description, amount, status) VALUES (?, ?, ?, ?, ?, 'pending')");
                $pay_stmt->bind_param("iissd", $user_id, $apt_id, $booking_id, $description, $price);
                $pay_stmt->execute();
                $pay_id = $conn->insert_id;
                $pay_stmt->close();

                // 3. Create the PayMongo checkout and send the client there
                $base = app_base_url();
                $checkout = paymongo_create_checkout(
                    $description,
                    (float) $price,
                    $booking_id,
                    $base . '/payment_return.php?pid=' . $pay_id,
                    $base . '/payment_cancel.php?pid=' . $pay_id
                );

                if ($checkout) {
                    $ref_stmt = $conn->prepare("UPDATE payments SET provider_ref = ? WHERE id = ?");
                    $ref_stmt->bind_param("si", $checkout['id'], $pay_id);
                    $ref_stmt->execute();
                    $ref_stmt->close();
                    header("Location: " . $checkout['url']);
                    exit;
                }

                // Payment could not start: release the booking so the slot is free again
                $conn->query("UPDATE appointments SET status = 'Cancelled', payment_status = 'Not paid' WHERE id = " . (int) $apt_id);
                $conn->query("UPDATE payments SET status = 'failed' WHERE id = " . (int) $pay_id);
                $booking_alert = "error_payment";
            }
        } else {
            // PROCEED SA PAG-SAVE NG BOOKING KUNG WALANG CONFLICT AT WALANG ERROR
            
            // 1. BAWASAN ANG SESSION SA DATABASE
            $update_stmt = $conn->prepare("UPDATE user_memberships SET sessions_left = sessions_left - 1 WHERE user_id = ? AND status = 'Active' AND sessions_left > 0 ORDER BY id DESC LIMIT 1");
            $update_stmt->bind_param("i", $user_id);
            
            if ($update_stmt->execute()) {
                $booking_alert = "success_member";
                
                // ================== NOTIFICATION FOR BOOKING (CLIENT) ==================
                $notif_stmt = $conn->prepare("INSERT INTO notifications (user_id, type, title, message) VALUES (?, 'booking', ?, ?)");
                $title = "Appointment Requested";
                $service = $_POST['service'];
                $message = "Your " . $service . " appointment on " . $date . " at " . $time . " has been submitted. Waiting for approval.";
                $notif_stmt->bind_param("iss", $user_id, $title, $message);
                $notif_stmt->execute();
                $notif_stmt->close();
                // ========================================================
                
                // ================== NOTIFICATION FOR STAFF & OWNER ==================
                // Hahanapin natin ang lahat ng user na may role na 'staff' o 'owner' para bigyan din ng alert
                $staff_query = $conn->query("SELECT id FROM users WHERE role IN ('staff', 'owner')");
                if ($staff_query && $staff_query->num_rows > 0) {
                    $notif_staff = $conn->prepare("INSERT INTO notifications (user_id, type, title, message) VALUES (?, 'booking', ?, ?)");
                    $staff_title = "New Booking Request";
                    $formatted_date_staff = date('M d, Y', strtotime($date));
                    $formatted_time_staff = date('h:i A', strtotime($time));
                    $staff_msg = strtoupper($username) . " requested a " . $service . " appointment on " . $formatted_date_staff . " at " . $formatted_time_staff . ". Ready for review.";
                    
                    while ($staff = $staff_query->fetch_assoc()) {
                        $staff_id = $staff['id'];
                        $notif_staff->bind_param("iss", $staff_id, $staff_title, $staff_msg);
                        $notif_staff->execute();
                    }
                    $notif_staff->close();
                }
                // ====================================================================

                // 2. I-SAVE ANG APPOINTMENT SA DATABASE
                $booking_id = "#HF-" . strtoupper(bin2hex(random_bytes(16)));
                $service = $_POST['service'];
                $notes = isset($_POST['notes']) ? $_POST['notes'] : '';
                
                if(!empty($_POST['specific_style'])) {
                    $notes = "Style Request: " . $_POST['specific_style'] . " | " . $notes;
                }
                
                $apt_stmt = $conn->prepare("INSERT INTO appointments (booking_id, user_id, service, date, time, barber, notes, payment_status, status) VALUES (?, ?, ?, ?, ?, ?, ?, 'Paid via VIP', 'Pending')");
                $apt_stmt->bind_param("sisssss", $booking_id, $user_id, $service, $date, $time, $barber, $notes);
                $apt_stmt->execute();
                $apt_stmt->close();

                // ================== LOG ACTIVITY ==================
                $action_type = "Book Appointment";
                $log_details = "Booked a " . $service . " appointment with " . $barber . " on " . $date . " at " . $time . " (Booking ID: " . $booking_id . ")";
                $role = $_SESSION['role'];
                
                $log_stmt = $conn->prepare("INSERT INTO activity_logs (user_id, username, role, action_type, details) VALUES (?, ?, ?, ?, ?)");
                if ($log_stmt) {
                    $log_stmt->bind_param("issss", $user_id, $username, $role, $action_type, $log_details);
                    $log_stmt->execute();
                    $log_stmt->close();
                }
                // ==================================================
                
                // 3. I-UPDATE ANG STATUS KUNG UBOS NA ANG SESSION
                $check_zero = $conn->prepare("UPDATE user_memberships SET status = 'Used' WHERE user_id = ? AND sessions_left <= 0");
                $check_zero->bind_param("i", $user_id);
                $check_zero->execute();
                $check_zero->close();
            }
            $update_stmt->close();

            // 4. RE-FETCH PARA UPDATED ANG IDIDISPLAY SA UI
            $current_plan = ["active" => false];
            $plan_query = $conn->prepare("SELECT plan_name, sessions_left, total_sessions, DATE_FORMAT(expiry_date, '%b %d, %Y') as expiry FROM user_memberships WHERE user_id = ? AND status = 'Active' AND sessions_left > 0 ORDER BY id DESC LIMIT 1");
            $plan_query->bind_param("i", $user_id);
            $plan_query->execute();
            $plan_result = $plan_query->get_result();

            if ($plan_result->num_rows > 0) {
                $plan_row = $plan_result->fetch_assoc();
                $current_plan = [
                    "active" => true,
                    "name" => $plan_row['plan_name'],
                    "sessions_left" => $plan_row['sessions_left'],
                    "total_sessions" => $plan_row['total_sessions'],
                    "expiry" => $plan_row['expiry']
                ];
            }
            $plan_query->close();
        }
    }
}

// Check para sa pag-lock ng inputs sa UI
$has_plan = ($current_plan['active'] && isset($current_plan['sessions_left']) && $current_plan['sessions_left'] > 0);
$lock_attr = '';

// Coming back from the payment page
if (isset($_GET['payment']) && in_array($_GET['payment'], ['success', 'cancelled', 'pending'], true)) {
    $booking_alert = 'payment_' . $_GET['payment'];
}

// ================= FETCH MY APPOINTMENTS =================
// Kukuha na tayo ng LIVE data galing sa iyong database!
$my_appointments = [];
$apt_fetch = $conn->prepare("SELECT booking_id as id, service, DATE_FORMAT(date, '%M %d, %Y') as formatted_date, DATE_FORMAT(time, '%h:%i %p') as formatted_time, barber, status FROM appointments WHERE user_id = ? AND status <> 'Awaiting Payment' ORDER BY id DESC LIMIT 5");
$apt_fetch->bind_param("i", $user_id);
$apt_fetch->execute();
$apt_result = $apt_fetch->get_result();
if($apt_result->num_rows > 0) {
    while($r = $apt_result->fetch_assoc()) {
        $my_appointments[] = [
            "id" => $r['id'],
            "service" => $r['service'],
            "date" => $r['formatted_date'],
            "time" => $r['formatted_time'],
            "barber" => $r['barber'],
            "status" => $r['status']
        ];
    }
}
$apt_fetch->close();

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
?>
<!DOCTYPE html>
<html lang="en" class="h-full">

<head>
    <link rel="icon" type="image/png" href="../public/assets/img/favicon.png" />
    <meta charset="utf-8" />
    <meta content="width=device-width, initial-scale=1.0" name="viewport" />
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="mobile-web-app-capable" content="yes">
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
    <link href="../public/assets/css/app.css" rel="stylesheet" />
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script> 

    <script>
        tailwind.config = {
            darkMode: "class",
            theme: {
                extend: {
                    colors: {
                        accent: "#C6A664",
                        darker: "#0A0A0A",
                        panel: "#121212",
                        inputdark: "#1A1A1A",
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
            body { @apply font-body bg-[#F6F3EC] dark:bg-darker text-black dark:text-white antialiased min-h-screen transition-colors duration-500 overflow-x-hidden; }
        }
        

        .glass-panel { @apply bg-white/60 dark:bg-panel/60 backdrop-blur-2xl border border-white/40 dark:border-white/5 shadow-xl; }
        
        /* PRO MOBILE UX FORM STYLES */
        .form-input { 
            @apply w-full bg-white dark:bg-inputdark border border-black/10 dark:border-white/10 rounded-xl px-4 py-3.5 
                   text-base md:text-sm 
                   focus:outline-none focus:ring-2 focus:ring-accent/50 focus:border-accent dark:focus:border-accent 
                   transition-all duration-300 text-black dark:text-white shadow-sm disabled:opacity-50 disabled:cursor-not-allowed; 
        }

        ::placeholder { @apply text-black/30 dark:text-white/30; }
        ::-webkit-datetime-edit-year-field, ::-webkit-datetime-edit-month-field, ::-webkit-datetime-edit-day-field, ::-webkit-datetime-edit-text, ::-webkit-datetime-edit-hour-field, ::-webkit-datetime-edit-minute-field, ::-webkit-datetime-edit-ampm-field { @apply dark:text-white; }
        ::-webkit-calendar-picker-indicator { @apply dark:invert dark:opacity-70; } 
        
        select.form-input {
            -webkit-appearance: none;
            -moz-appearance: none;
            appearance: none;
            text-align: left;
        }

        select option {
            @apply bg-white text-black dark:bg-[#1A1A1A] dark:text-white py-2;
        }

        /* Custom Scrollbar */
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
        <header class="h-16 md:h-20 shrink-0 border-b border-black/5 dark:border-white/5 bg-[#FBF8F1]/80 dark:bg-[#0A0A0A]/70 backdrop-blur-xl flex items-center justify-between px-4 md:px-12 z-40 sticky top-0">
            <div class="flex items-center gap-3 md:gap-4">
                <button onclick="toggleSidebar()" class="lg:hidden text-2xl text-accent">
                    <i class='bx bx-menu-alt-left'></i>
                </button>
                <div class="flex flex-col">
                    <span class="text-[7px] md:text-[8px] uppercase tracking-[0.4em] text-accent font-bold mb-[-2px]">Main Menu</span>
                    <h1 class="text-base md:text-xl font-display tracking-wide text-black dark:text-white uppercase">
                        Book <span class="text-black/40 dark:text-white/40">Appointments</span>
                    </h1>
                </div>
            </div>

            <div class="flex items-center gap-3 md:gap-5">
                <?php include __DIR__ . '/partials/profile_chip.php'; ?>
                <?php include __DIR__ . '/partials/notif_bell.php'; ?>
            </div>
        </header>

        <div class="flex-1 overflow-y-auto p-4 md:p-10 lg:p-12">
            
            <section class="mb-6 md:mb-12 animate-fade-in-up">
                <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-accent/10 border border-accent/20 mb-3 md:mb-4">
                    <i class='bx bx-calendar-star text-accent'></i>
                    <p class="text-accent text-[8px] md:text-[9px] uppercase tracking-[0.3em] font-bold">Secure Your Slot</p>
                </div>
                <div class="flex flex-col xl:flex-row xl:items-end justify-between gap-3 md:gap-6">
                    <div>
                        <h2 class="text-3xl md:text-6xl font-display leading-[0.9] text-black dark:text-white uppercase tracking-tight">
                            Reserve <br class="hidden md:block">
                            <span class="text-transparent bg-clip-text bg-gradient-to-r from-black to-black/50 dark:from-white dark:to-white/50 italic">Your Session.</span>
                        </h2>
                    </div>
                    <p class="text-[10px] md:text-sm text-black/40 dark:text-white/40 max-w-md font-medium leading-relaxed xl:text-right">
                        Select your preferred date, time, and service below. Please note that all bookings are subject to staff approval to avoid conflicts.
                    </p>
                </div>
            </section>

            <div class="grid grid-cols-1 xl:grid-cols-3 gap-5 md:gap-8 animate-fade-in-up anim-delay-100">
                
                <div class="xl:col-span-2 glass-panel rounded-2xl md:rounded-[2.5rem] p-5 sm:p-6 md:p-10 relative overflow-hidden order-2 xl:order-1">
                    <div class="absolute top-0 right-0 w-64 h-64 bg-accent/5 rounded-full blur-[60px] translate-x-1/4 -translate-y-1/4 pointer-events-none"></div>
                    
                    <h3 class="font-display text-xl md:text-2xl uppercase tracking-wide text-black dark:text-white mb-6 md:mb-8 flex items-center gap-3">
                        <i class='bx bx-edit text-accent'></i> Appointment Details
                    </h3>
                    
                    <form action="" method="POST" class="space-y-5 md:space-y-6 relative z-10">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 md:gap-6">
                            
                            <div class="space-y-2">
                                <label class="text-[10px] md:text-xs font-bold uppercase tracking-[0.2em] text-black/60 dark:text-white/60 ml-1">Date</label>
                                <input type="date" name="booking_date" class="form-input" required min="<?php echo date('Y-m-d'); ?>" <?php echo $lock_attr; ?>>
                            </div>

                            <div class="space-y-2">
                                <label class="text-[10px] md:text-xs font-bold uppercase tracking-[0.2em] text-black/60 dark:text-white/60 ml-1">Exact Time</label>
                                <input type="time" name="booking_time" class="form-input" required <?php echo $lock_attr; ?>>
                            </div>

                            <div class="space-y-2">
                                <label class="text-[10px] md:text-xs font-bold uppercase tracking-[0.2em] text-black/60 dark:text-white/60 ml-1">Select Service</label>
                                <div class="relative">
                                    <select name="service" class="form-input" required <?php echo $lock_attr; ?>>
                                        <option value="" disabled selected>Choose a base service</option>
                                        <option value="Trending Fade">Trending Fade</option>
                                        <option value="Korean Two-Block">Korean Two-Block</option>
                                        <option value="Classic Gentlemen">Classic Gentlemen</option>
                                        <option value="Buzz & French Crop">Buzz & French Crop</option>
                                        <option value="Beard Trim & Fading">Beard Trim & Lineup</option>
                                        <option value="Custom Haircut">Other / Custom Haircut</option>
                                    </select>
                                    <i class='bx bx-chevron-down absolute right-4 top-1/2 -translate-y-1/2 text-black/40 dark:text-white/40 pointer-events-none text-xl'></i>
                                </div>
                            </div>

                            <div class="space-y-2">
                                <label class="text-[10px] md:text-xs font-bold uppercase tracking-[0.2em] text-black/60 dark:text-white/60 ml-1">Style / Request (Optional)</label>
                                <input type="text" name="specific_style" class="form-input" placeholder="e.g. Mid fade, textured fringe..." <?php echo $lock_attr; ?>>
                            </div>

                            <div class="space-y-2 md:col-span-2">
                                <label class="text-[10px] md:text-xs font-bold uppercase tracking-[0.2em] text-black/60 dark:text-white/60 ml-1">Preferred Barber</label>
                                <div class="relative">
                                    <select name="barber" class="form-input" required <?php echo $lock_attr; ?>>
                                        <option value="Any Available">Any Available Barber</option>
                                        <?php if (!empty($barbers)): ?>
                                            <?php foreach ($barbers as $barber): ?>
                                                <option value="<?php echo htmlspecialchars($barber['username']); ?>">
                                                    <?php echo htmlspecialchars($barber['username']); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <option value="" disabled>No barbers currently registered</option>
                                        <?php endif; ?>
                                    </select>
                                    <i class='bx bx-chevron-down absolute right-4 top-1/2 -translate-y-1/2 text-black/40 dark:text-white/40 pointer-events-none text-xl'></i>
                                </div>
                            </div>
                        </div>

                        <div class="space-y-2 pt-2">
                            <label class="text-[10px] md:text-xs font-bold uppercase tracking-[0.2em] text-black/60 dark:text-white/60 ml-1">Special Notes (Optional)</label>
                            <textarea name="notes" rows="3" class="form-input resize-none" placeholder="Any additional requests?" <?php echo $lock_attr; ?>></textarea>
                        </div>

                        <?php if($has_plan): ?>
                        <div class="p-4 md:p-5 rounded-xl bg-accent/10 border border-accent/20 flex items-center justify-between mt-4 transition-all">
                            <div class="flex items-center gap-3 md:gap-4">
                                <div class="w-10 h-10 rounded-full bg-accent/20 flex items-center justify-center text-accent shrink-0">
                                    <i class='bx bxs-crown text-xl'></i>
                                </div>
                                <div>
                                    <p class="text-[10px] md:text-[11px] font-bold uppercase tracking-widest text-accent">VIP Member</p>
                                    <p class="text-[10px] md:text-xs font-medium text-black/70 dark:text-white/70 mt-0.5">1 session will be used for this booking.</p>
                                </div>
                            </div>
                            <div class="text-right flex flex-col items-end justify-center pr-2">
                                <p class="font-display text-2xl md:text-3xl text-accent leading-none"><?php echo $current_plan['sessions_left']; ?></p>
                                <p class="text-[8px] uppercase tracking-widest text-black/50 dark:text-white/50 font-bold mt-1">Sessions Left</p>
                            </div>
                        </div>
                        <?php endif; ?>

                        <?php if($has_plan): ?>
                            <button type="submit" class="w-full py-4 bg-gradient-to-r from-accent to-yellow-600 hover:from-yellow-600 hover:to-accent text-white rounded-xl font-bold uppercase tracking-[0.2em] text-xs md:text-sm transition-all shadow-lg hover:shadow-accent/30 flex items-center justify-center gap-2 mt-4">
                                <i class='bx bx-calendar-check text-xl'></i>
                                Request Appointment
                            </button>
                        <?php else: ?>
                            <button type="submit" class="w-full py-4 bg-black dark:bg-white text-white dark:text-black rounded-xl font-bold uppercase tracking-[0.2em] text-xs md:text-sm transition-all hover:bg-accent hover:text-black shadow-lg flex items-center justify-center gap-2 mt-4">
                                <i class='bx bx-credit-card text-xl'></i>
                                Pay Online &amp; Book
                            </button>
                        <?php endif; ?>
                    </form>
                </div>

                <div class="glass-panel rounded-2xl md:rounded-[2.5rem] p-5 sm:p-6 md:p-8 flex flex-col h-auto xl:h-full order-1 xl:order-2">
                    <div class="flex items-center justify-between mb-4 md:mb-6 shrink-0">
                        <h3 class="font-display text-xl md:text-2xl uppercase tracking-wide text-black dark:text-white">My Bookings</h3>
                        <a href="client_bookinghistory.php" class="text-[8px] md:text-[9px] uppercase tracking-[0.2em] text-accent hover:underline font-bold">View All</a>
                    </div>

                    <div class="flex flex-row xl:flex-col overflow-x-auto xl:overflow-y-auto gap-4 pb-2 xl:pb-0 snap-x snap-mandatory hide-scroll-mobile custom-scrollbar md:pr-2">
                        <?php if(empty($my_appointments)): ?>
                            <div class="flex flex-col items-center justify-center h-24 xl:h-40 opacity-50 text-center w-full">
                                <i class='bx bx-receipt text-3xl md:text-4xl mb-2'></i>
                                <p class="text-[10px] md:text-xs font-medium">No recent appointments</p>
                            </div>
                        <?php else: ?>
                            <?php foreach($my_appointments as $apt): ?>
                                <div class="shrink-0 w-[240px] sm:w-[280px] xl:w-full snap-center bg-black/5 dark:bg-white/5 border border-black/5 dark:border-white/5 rounded-xl p-4 transition-all hover:border-accent/30 flex flex-col justify-between">
                                    <div class="flex justify-between items-start mb-2">
                                        <div>
                                            <p class="text-[8px] md:text-[9px] font-bold uppercase tracking-[0.1em] text-black/40 dark:text-white/40"><?php echo $apt['id']; ?></p>
                                            <h4 class="text-xs md:text-sm font-semibold text-black dark:text-white mt-0.5 line-clamp-1"><?php echo $apt['service']; ?></h4>
                                        </div>
                                        
                                        <?php if($apt['status'] === 'Pending'): ?>
                                            <span class="px-2 py-1 bg-orange-500/10 text-orange-600 dark:text-orange-400 border border-orange-500/20 rounded text-[7px] md:text-[8px] uppercase tracking-[0.1em] font-bold">Pending</span>
                                        <?php elseif($apt['status'] === 'Approved'): ?>
                                            <span class="px-2 py-1 bg-green-500/10 text-green-600 dark:text-green-400 border border-green-500/20 rounded text-[7px] md:text-[8px] uppercase tracking-[0.1em] font-bold">Approved</span>
                                        <?php elseif($apt['status'] === 'Completed'): ?>
                                            <span class="px-2 py-1 bg-blue-500/10 text-blue-600 dark:text-blue-400 border border-blue-500/20 rounded text-[7px] md:text-[8px] uppercase tracking-[0.1em] font-bold">Completed</span>
                                        <?php else: ?>
                                            <span class="px-2 py-1 bg-red-500/10 text-red-600 dark:text-red-400 border border-red-500/20 rounded text-[7px] md:text-[8px] uppercase tracking-[0.1em] font-bold"><?php echo $apt['status']; ?></span>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <div class="space-y-1.5 mt-2 md:mt-3">
                                        <div class="flex items-center gap-2 text-[10px] md:text-[11px] text-black/60 dark:text-white/60">
                                            <i class='bx bx-calendar text-accent'></i>
                                            <span><?php echo $apt['date']; ?> at <?php echo $apt['time']; ?></span>
                                        </div>
                                        <div class="flex items-center gap-2 text-[10px] md:text-[11px] text-black/60 dark:text-white/60">
                                            <i class='bx bx-user text-accent'></i>
                                            <span class="truncate"><?php echo $apt['barber']; ?></span>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>

            </div>

            <footer class="mt-8 md:mt-16 py-6 md:py-8 flex flex-col md:flex-row justify-between items-center gap-4 opacity-40 hover:opacity-100 transition-opacity animate-fade-in-up anim-delay-200">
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

            // Bawasan ang live badge numbers nang direkta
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
                // Pwede mag-inject ng verification update dito kung kinakailangan
            });
        }

        // Real-Time Notification Polling/SSE Infrastructure Simulation 
        // Awtomatikong nag-checheck kada 10 segundo para sa bagong notifications nang walang refresh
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

        function getSwalTheme() {
            const isDark = document.documentElement.classList.contains('dark');
            return {
                background: isDark ? '#151515' : '#F9F8F6', color: isDark ? '#FFFFFF' : '#000000',
                customClass: { popup: 'rounded-[2.5rem] border border-black/5 dark:border-white/10 p-8 shadow-2xl', confirmButton: 'px-8 py-4 bg-accent text-black font-bold uppercase text-[10px] rounded-xl' }
            };
        }

        // --- TRIGGER ALERTS AFTER FORM SUBMISSION --- //
        window.addEventListener('DOMContentLoaded', () => {
            const alertType = "<?= $booking_alert ?>";
            
            if (alertType === 'success_member') {
                Swal.fire({
                    title: '<span class="font-display text-2xl tracking-wider text-accent">SESSION USED</span>',
                    html: '<p class="text-xs font-semibold opacity-70 mt-2">Appointment request sent! Nakabawas na ng 1 session sa iyong VIP Plan.</p>',
                    icon: 'success', confirmButtonText: 'AWESOME', confirmButtonColor: '#C6A664', ...getSwalTheme()
                });
            } else if (alertType === 'error_no_plan') {
                Swal.fire({
                    title: '<span class="font-display text-2xl tracking-wider text-red-500">ACCESS DENIED</span>',
                    html: '<p class="text-xs font-semibold opacity-70 mt-2">You need an active VIP membership to book an appointment. Please ask our staff in store.</p>',
                    icon: 'error', confirmButtonText: 'GOT IT', confirmButtonColor: '#C6A664', ...getSwalTheme()
                });
            } else if (alertType === 'payment_success') {
                Swal.fire({
                    title: '<span class="font-display text-2xl tracking-wider text-accent">PAYMENT RECEIVED</span>',
                    html: '<p class="text-xs font-semibold opacity-70 mt-2">Thank you! Your appointment is now waiting for staff approval.</p>',
                    icon: 'success', confirmButtonText: 'GREAT', confirmButtonColor: '#C6A664', ...getSwalTheme()
                });
            } else if (alertType === 'payment_cancelled') {
                Swal.fire({
                    title: '<span class="font-display text-2xl tracking-wider text-black dark:text-white">PAYMENT CANCELLED</span>',
                    html: '<p class="text-xs font-semibold opacity-70 mt-2">No charge was made. You can book again anytime.</p>',
                    icon: 'info', confirmButtonText: 'OKAY', confirmButtonColor: '#C6A664', ...getSwalTheme()
                });
            } else if (alertType === 'payment_pending') {
                Swal.fire({
                    title: '<span class="font-display text-2xl tracking-wider text-black dark:text-white">PAYMENT PENDING</span>',
                    html: '<p class="text-xs font-semibold opacity-70 mt-2">We have not received your payment yet. If you already paid, check your booking history in a few minutes.</p>',
                    icon: 'info', confirmButtonText: 'OKAY', confirmButtonColor: '#C6A664', ...getSwalTheme()
                });
            } else if (alertType === 'error_payment') {
                Swal.fire({
                    title: '<span class="font-display text-2xl tracking-wider text-red-500">PAYMENT UNAVAILABLE</span>',
                    html: '<p class="text-xs font-semibold opacity-70 mt-2">We could not start your payment right now. Please try again in a moment.</p>',
                    icon: 'error', confirmButtonText: 'TRY AGAIN', confirmButtonColor: '#C6A664', ...getSwalTheme()
                });
            } else if (alertType === 'error_past_time') {
                Swal.fire({
                    title: '<span class="font-display text-2xl tracking-wider text-red-500">INVALID TIME</span>',
                    html: '<p class="text-xs font-semibold opacity-70 mt-2">Hindi maaaring mag-book sa nakaraan. Mangyari lamang na pumili ng valid na oras at petsa.</p>',
                    icon: 'warning', confirmButtonText: 'TRY AGAIN', confirmButtonColor: '#C6A664', ...getSwalTheme()
                });
            } else if (alertType === 'error_conflict') {
                Swal.fire({
                    title: '<span class="font-display text-2xl tracking-wider text-red-500">SLOT TAKEN</span>',
                    html: '<p class="text-xs font-semibold opacity-70 mt-2">Mayroong conflict sa oras na pinili mo (kailangan ng 1-hour interval para sa barber na ito). Mangyari lamang na pumili ng ibang oras o barber.</p>',
                    icon: 'warning', confirmButtonText: 'CHANGE TIME', confirmButtonColor: '#C6A664', ...getSwalTheme()
                });
            }
        });
    </script>
</body>
</html>
