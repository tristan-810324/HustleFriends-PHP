<?php
session_start();
include(__DIR__ . '/../config/db.php');

$error_message = '';
$success_message = '';

// Check kung may session ng email, kung wala, balik sa registration
if (!isset($_SESSION['pending_email'])) {
    header("Location: register.php");
    exit();
}

// I-initialize ang attempts counter kung wala pa
if (!isset($_SESSION['otp_attempts'])) {
    $_SESSION['otp_attempts'] = 0;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Pagsamahin yung 6 individual inputs para maging isang OTP string
    $user_otp = implode('', $_POST['otp']);
    $email = $_SESSION['pending_email'];

    // 1. Check kung lumagpas na sa 4 attempts
    if ($_SESSION['otp_attempts'] >= 3) { // 0, 1, 2, 3 = 4 attempts total
        unset($_SESSION['pending_email']);
        unset($_SESSION['otp_attempts']);
        echo "<script>alert('Too many failed attempts. For security, please register again.'); window.location.href='register.php';</script>";
        exit();
    }

    // 2. Hanapin ang user base sa email at OTP
    $stmt = $conn->prepare("SELECT id, username, otp_expires_at FROM users WHERE email = ? AND otp = ? AND is_verified = 0");
    $stmt->bind_param("ss", $email, $user_otp);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $user = $result->fetch_assoc();
        $now = date('Y-m-d H:i:s');

        // Check kung expired na ang OTP
        if ($now <= $user['otp_expires_at']) {
            // Success! I-verify na ang account
            $update = $conn->prepare("UPDATE users SET is_verified = 1, otp = NULL, otp_expires_at = NULL WHERE email = ?");
            $update->bind_param("s", $email);
            
            if ($update->execute()) {
                // Linisin ang temporary verification sessions
                unset($_SESSION['pending_email']); 
                unset($_SESSION['otp_attempts']);

                // REDIRECT TO LOGIN: Para mag-sign in sila nang maayos
                echo "<script>alert('Account Verified Successfully! You can now log in.'); window.location.href='login.php';</script>";
                exit();
            }
        } else {
            $error_message = "The code has expired. Please request a new one.";
        }
    } else {
        // Mali ang code, dagdagan ang attempts
        $_SESSION['otp_attempts']++;
        $remaining = 4 - $_SESSION['otp_attempts'];
        
        if ($remaining > 0) {
            $error_message = "Invalid code. You have $remaining attempts left.";
        } else {
            unset($_SESSION['pending_email']);
            unset($_SESSION['otp_attempts']);
            echo "<script>alert('Security limit reached. Please register again.'); window.location.href='register.php';</script>";
            exit();
        }
    }
}

$page_title = "VERIFY ACCESS ® HUSTLE FRIENDS";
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

        .otp-field {
            @apply w-full h-14 md:h-16 text-center text-xl font-bold border rounded-2xl transition-all duration-300;
            @apply bg-black/[0.05] border-black/10 text-black;
            @apply dark:bg-white/[0.04] dark:border-white/20 dark:text-white;
            @apply focus:border-accent focus:ring-2 focus:ring-accent/20 focus:bg-white dark:focus:bg-black outline-none;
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
                        CONFIRM<br><span class="text-accent">ACTION.</span>
                    </h1>
                    <p class="text-white/30 uppercase tracking-[0.5em] text-[10px] font-bold">Verification • Security • Culture</p>
                </div>
            </div>
            <div class="absolute inset-0 bg-gradient-to-tr from-darker via-transparent to-transparent opacity-90"></div>
        </div>

        <div class="w-full lg:w-1/2 xl:w-2/5 flex flex-col justify-center bg-[#FDFDFD] dark:bg-[#0F0F0F] relative px-6 py-12 md:px-16 lg:px-20 min-h-screen transition-colors duration-500">
            
            <div class="absolute top-6 left-6 lg:left-auto lg:right-10 z-50">
                <button onclick="toggleDarkMode()" 
                        class="w-10 h-10 md:w-12 md:h-12 rounded-full border border-black/10 dark:border-white/10 flex items-center justify-center hover:border-accent/50 hover:bg-accent/5 transition-all text-black/50 dark:text-white/30 hover:text-accent bg-white dark:bg-transparent shadow-sm">
                    <i class='bx bx-moon text-xl dark:hidden'></i>
                    <i class='bx bx-sun text-xl hidden dark:block'></i>
                </button>
            </div>

            <div class="w-full max-w-md mx-auto relative mt-16 lg:mt-0">
                <div class="mb-10 text-center lg:text-left">
                    <div class="inline-flex items-center justify-center w-12 h-12 rounded-2xl bg-accent/10 text-accent mb-6">
                        <i class='bx bx-shield-quarter text-2xl'></i>
                    </div>
                    <h2 class="text-4xl md:text-5xl font-display tracking-tight mb-2 uppercase text-black dark:text-white">Verify <span class="italic text-stroke">Identity</span></h2>
                    <p class="text-black/50 dark:text-white/40 text-xs md:text-sm font-light">We sent a 6-digit code to <span class="text-accent font-semibold"><?php echo htmlspecialchars($_SESSION['pending_email']); ?></span></p>
                </div>

                <?php if ($error_message): ?>
                    <div class="mb-6 p-4 bg-red-500/10 border border-red-500/20 rounded-xl text-red-500 text-[10px] font-bold uppercase tracking-widest flex items-center gap-2">
                        <i class='bx bx-error-circle text-lg'></i>
                        <?php echo $error_message; ?>
                    </div>
                <?php endif; ?>

                <form action="verify_otp.php" method="POST" class="space-y-8">
                    
                    <div class="grid grid-cols-6 gap-2 md:gap-3" id="otp-container">
                        <input type="text" name="otp[]" maxlength="1" class="otp-field" required autocomplete="off">
                        <input type="text" name="otp[]" maxlength="1" class="otp-field" required autocomplete="off">
                        <input type="text" name="otp[]" maxlength="1" class="otp-field" required autocomplete="off">
                        <input type="text" name="otp[]" maxlength="1" class="otp-field" required autocomplete="off">
                        <input type="text" name="otp[]" maxlength="1" class="otp-field" required autocomplete="off">
                        <input type="text" name="otp[]" maxlength="1" class="otp-field" required autocomplete="off">
                    </div>

                    <button type="submit" 
                        class="w-full bg-black dark:bg-accent hover:opacity-90 text-white dark:text-black font-bold py-4 md:py-5 rounded-2xl uppercase tracking-[0.2em] text-[11px] transition-all duration-500 shadow-xl active:scale-[0.97]">
                        Validate Code
                    </button>
                </form>

                <div class="mt-10 text-center">
                    <p class="text-black/40 dark:text-white/30 text-[10px] uppercase tracking-widest mb-2">Didn't receive the code?</p>
                    <div id="timer-container" class="text-accent font-bold text-xs">
                        Resend available in <span id="timer">60</span>s
                    </div>
                    
                    <a href="resend_otp_action.php?type=register" id="resend-btn" class="hidden text-accent font-bold text-xs hover:underline underline-offset-4">
                    Request New Code
                    </a>
                    
                </div>
            </div>

            <div class="mt-12 lg:absolute lg:bottom-10 left-0 w-full text-center lg:px-20 lg:text-left">
                <p class="text-[9px] text-black/20 dark:text-white/10 uppercase tracking-[0.4em]">Hustle Friends Co. ® 2026</p>
            </div>
        </div>

    </div>

    <script>
        // Auto-focus logic
        const inputs = document.querySelectorAll('#otp-container input');
        inputs.forEach((input, index) => {
            input.addEventListener('input', (e) => {
                if (e.target.value.length === 1 && index < inputs.length - 1) {
                    inputs[index + 1].focus();
                }
            });
            input.addEventListener('keydown', (e) => {
                if (e.key === "Backspace" && index > 0 && e.target.value === "") {
                    inputs[index - 1].focus();
                }
            });
        });

        // Resend Timer Logic
        let timeLeft = 60;
        const timerElement = document.getElementById('timer');
        const timerContainer = document.getElementById('timer-container');
        const resendBtn = document.getElementById('resend-btn');

        const countdown = setInterval(() => {
            timeLeft--;
            if(timerElement) timerElement.innerText = timeLeft;
            if (timeLeft <= 0) {
                clearInterval(countdown);
                if(timerContainer) timerContainer.classList.add('hidden');
                if(resendBtn) resendBtn.classList.remove('hidden');
            }
        }, 1000);

        // Theme Toggle Function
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