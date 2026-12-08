<?php
session_start();
include(__DIR__ . '/../config/db.php');

// Security check: Dapat galing ka sa OTP verification
if (!isset($_SESSION['reset_email']) || !isset($_SESSION['otp_verified'])) {
    header("Location: forgot_Password.php");
    exit();
}

$error_message = '';
$success_message = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $new_pass = $_POST['new_password'];
    $confirm_pass = $_POST['confirm_new_password'];
    $email = $_SESSION['reset_email'];

    if ($new_pass !== $confirm_pass) {
        $error_message = "Passcodes do not match. Please try again.";
    } elseif (strlen($new_pass) < 6) {
        $error_message = "Passcode must be at least 6 characters.";
    } else {
        // 1. Hash the new password
        $hashed_password = password_hash($new_pass, PASSWORD_BCRYPT);

        // 2. Update database: Clear OTP fields and Update Password
        $stmt = $conn->prepare("UPDATE users SET password = ?, otp = NULL, otp_expires_at = NULL WHERE email = ?");
        $stmt->bind_param("ss", $hashed_password, $email);

        if ($stmt->execute()) {
            // 3. Clear sessions para fresh start ang login
            unset($_SESSION['reset_email']);
            unset($_SESSION['otp_verified']);
            unset($_SESSION['reset_otp_attempts']);
            
            echo "<script>alert('Passcode Updated Successfully! You can now log in.'); window.location.href='login.php';</script>";
            exit();
        } else {
            $error_message = "Something went wrong. Please try again later.";
        }
    }
}

// reset-password.php - New Password Entry after OTP/Email Verification
$page_title = "NEW IDENTITY ® HUSTLE FRIENDS";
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

    <link href="../public/assets/css/app.css" rel="stylesheet" />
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
                },
            },
        };
    </script>

    <style type="text/tailwindcss">
        @layer base {
            body { @apply font-body bg-white dark:bg-darker text-black dark:text-white antialiased min-h-full transition-colors duration-500; }
        }
        
        .text-stroke { -webkit-text-stroke: 1px rgba(0,0,0,0.5); color: transparent; }
        .dark .text-stroke { -webkit-text-stroke: 1px rgba(255,255,255,0.5); color: transparent; }

        .input-focus { 
            @apply transition-all duration-300;
            @apply bg-black/[0.05] border-black/10 shadow-sm;
            @apply dark:bg-white/[0.04] dark:border-white/20 dark:shadow-none;
            @apply focus-within:border-accent focus-within:ring-2 focus-within:ring-accent/20 focus-within:bg-white dark:focus-within:bg-black;
        }
    </style>
</head>

<body class="min-h-full">

    <div class="flex flex-col lg:flex-row min-h-screen w-full">
        
        <div class="hidden lg:block lg:w-1/2 xl:w-3/5 relative overflow-hidden border-r border-black/5 dark:border-white/5 bg-darker">
            <img class="absolute inset-0 w-full h-full object-cover grayscale-[20%] brightness-[0.35]" 
                  src="../public/assets/img/background.png" 
                  alt="Hustle Lifestyle">
            
            <div class="absolute inset-0 flex flex-col justify-between p-16 z-10">
                <a href="../index.php">
                    <img src="../public/assets/img/HustleLogoBlack.png" alt="Hustle Friends" 
                          class="h-14 w-auto object-contain invert opacity-90">
                </a>
                
                <div class="max-w-xl">
                    <h1 class="text-8xl font-display leading-[0.85] mb-6 text-white">
                        RESTORE<br><span class="text-accent">ACCESS.</span>
                    </h1>
                    <p class="text-white/30 uppercase tracking-[0.5em] text-[10px] font-bold">New Start • Security • Hustle</p>
                </div>
            </div>
            <div class="absolute inset-0 bg-gradient-to-tr from-darker via-transparent to-transparent opacity-90"></div>
        </div>

        <div class="w-full lg:w-1/2 xl:w-2/5 flex flex-col justify-center bg-[#FDFDFD] dark:bg-[#0F0F0F] relative px-6 py-12 md:px-16 lg:px-20 min-h-screen transition-colors duration-500">
            
            <div class="absolute top-6 right-6 lg:right-10 z-50">
                <button onclick="toggleDarkMode()" 
                        class="w-10 h-10 md:w-12 md:h-12 rounded-full border border-black/10 dark:border-white/10 flex items-center justify-center hover:border-accent/50 hover:bg-accent/5 transition-all text-black/50 dark:text-white/30 hover:text-accent bg-white dark:bg-transparent shadow-sm">
                    <i class='bx bx-moon text-xl dark:hidden'></i>
                    <i class='bx bx-sun text-xl hidden dark:block'></i>
                </button>
            </div>

            <div class="w-full max-w-md mx-auto relative mt-16 lg:mt-0">
                <div class="mb-10 text-center lg:text-left">
                    <div class="inline-flex items-center justify-center w-12 h-12 rounded-2xl bg-accent/10 text-accent mb-6">
                        <i class='bx bx-lock-open-alt text-2xl'></i>
                    </div>
                    <h2 class="text-4xl md:text-5xl font-display tracking-tight mb-2 uppercase text-black dark:text-white">New <span class="italic text-stroke">Passcode</span></h2>
                    <p class="text-black/50 dark:text-white/40 text-xs md:text-sm font-light">Set a strong and memorable passcode to secure your account.</p>
                </div>

                <?php if ($error_message): ?>
                    <div class="mb-6 p-4 bg-red-500/10 border border-red-500/20 rounded-xl text-red-500 text-[10px] font-bold uppercase tracking-widest flex items-center gap-2">
                        <i class='bx bx-error-circle text-lg'></i>
                        <?php echo $error_message; ?>
                    </div>
                <?php endif; ?>

                <form action="" method="POST" class="space-y-5">
                    
                    <div class="space-y-2">
                        <label class="text-[10px] uppercase tracking-[0.2em] font-bold text-accent dark:text-accent/80 ml-1">New Passcode</label>
                        <div class="flex items-center border rounded-2xl px-5 py-4 md:py-5 input-focus group">
                            <i class='bx bx-lock-alt text-xl text-black/20 dark:text-white/20 group-focus-within:text-accent transition-colors mr-4'></i>
                            <input type="password" name="new_password" required
                                class="bg-transparent w-full outline-none text-sm text-black dark:text-white placeholder:text-black/30 dark:placeholder:text-white/20"
                                placeholder="••••••••">
                        </div>
                    </div>

                    <div class="space-y-2">
                        <label class="text-[10px] uppercase tracking-[0.2em] font-bold text-accent dark:text-accent/80 ml-1">Confirm New Passcode</label>
                        <div class="flex items-center border rounded-2xl px-5 py-4 md:py-5 input-focus group">
                            <i class='bx bx-check-shield text-xl text-black/20 dark:text-white/20 group-focus-within:text-accent transition-colors mr-4'></i>
                            <input type="password" name="confirm_new_password" required
                                class="bg-transparent w-full outline-none text-sm text-black dark:text-white placeholder:text-black/30 dark:placeholder:text-white/20"
                                placeholder="••••••••">
                        </div>
                    </div>

                    <button type="submit" 
                        class="w-full bg-black dark:bg-accent hover:opacity-90 text-white dark:text-black font-bold py-4 md:py-5 rounded-2xl uppercase tracking-[0.2em] text-[11px] transition-all duration-500 shadow-xl active:scale-[0.97] mt-4">
                        Update & Access Account
                    </button>
                </form>

                <div class="mt-8 pt-6 border-t border-black/5 dark:border-white/5 text-center">
                    <p class="text-black/40 dark:text-white/30 text-[10px] tracking-wide uppercase">
                        Securing your account for 2026
                    </p>
                </div>
            </div>

            <div class="mt-12 lg:absolute lg:bottom-10 left-0 w-full text-center lg:px-20 lg:text-left">
                <p class="text-[9px] text-black/20 dark:text-white/10 uppercase tracking-[0.4em]">Hustle Friends Co. ® 2026</p>
            </div>
        </div>

    </div>

    <script>
        // Smooth Theme Toggle Function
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