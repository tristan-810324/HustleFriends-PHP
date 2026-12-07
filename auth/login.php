<?php
session_start();
require_once("../config/db.php");

$error = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $identifier = trim($_POST['identifier'] ?? '');
    $password   = $_POST['password'] ?? '';

    if (empty($identifier) || empty($password)) {
        $error = "Please fill in all fields.";
    } else {
        // Kunin ang user data base sa email o username
        $stmt = $conn->prepare("SELECT id, username, email, password, role, is_verified FROM users WHERE (email = ? OR username = ?) AND is_active = 1 LIMIT 1");
        $stmt->bind_param("ss", $identifier, $identifier);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();

            // FALLBACK LOGIC: Check kung Hashed o Plain Text ang password
            $is_password_correct = false;
            if (password_verify($password, $user['password'])) {
                $is_password_correct = true; // Para sa Hashed (Legit Accounts)
            } elseif ($password === $user['password']) {
                $is_password_correct = true; // Para sa Plain Text (Default/Testing Accounts)
            }

            if ($is_password_correct) {
                
                // LOGIC: Kung hindi pa verified, trigger email OTP at redirect
                if ($user['is_verified'] == 0) {
                    require __DIR__ . '/../PHPMailer/src/Exception.php';
                    require __DIR__ . '/../PHPMailer/src/PHPMailer.php';
                    require __DIR__ . '/../PHPMailer/src/SMTP.php';
                    require_once __DIR__ . '/../config/smtp.php';
                    
                    $otp = (string) random_int(100000, 999999);
                    $otp_expiry = date('Y-m-d H:i:s', strtotime('+10 minutes'));
                    $otp_stmt = $conn->prepare("UPDATE users SET otp = ?, otp_expires_at = ? WHERE id = ? AND is_verified = 0");

                    if ($otp_stmt) {
                        $otp_stmt->bind_param("ssi", $otp, $otp_expiry, $user['id']);
                        if ($otp_stmt->execute() && $otp_stmt->affected_rows === 1) {
                            $mail = new PHPMailer\PHPMailer\PHPMailer(true);
                            try {
                                configure_hustle_smtp($mail);
                                $mail->setFrom($_ENV['SMTP_FROM_EMAIL'], 'Hustle Friends Co.');
                                $mail->addAddress($user['email'], $user['username']);
                                $mail->isHTML(true);
                                $mail->Subject = 'Verify your Account';
                                $mail->Body = "
                                    <div style='font-family: Arial, sans-serif; color: #111111;'>
                                        <h2>Hustle Friends Verification</h2>
                                        <p>You are logging in for the first time. Use this code to verify your account:</p>
                                        <h1 style='color: #111111; letter-spacing: 8px; background: #f4f4f4; padding: 15px; text-align: center;'>" . htmlspecialchars($otp, ENT_QUOTES, 'UTF-8') . "</h1>
                                        <p>This code expires in 10 minutes.</p>
                                    </div>";
                                $mail->AltBody = "Hustle Friends Verification\nYour verification code is: {$otp}\nThis code expires in 10 minutes.";
                                $mail->send();

                                $_SESSION['pending_email'] = $user['email'];
                                echo "<script>
                                    alert('Account not verified. Please check your email for the verification code.');
                                    window.location.href='verify_otp.php';
                                </script>";
                                exit;
                            } catch (Exception $e) {
                                error_log('Login OTP email failed.');
                                $error = "We couldn't send your verification code. Please try again.";
                            }
                        } else {
                            error_log('Login OTP could not be saved.');
                            $error = "We couldn't prepare your verification code. Please try again.";
                        }
                    } else {
                        error_log('Login OTP update could not be prepared.');
                        $error = "We couldn't prepare your verification code. Please try again.";
                    }
                } else {
                    // SUCCESS LOGIN
                    session_regenerate_id(true);
                    $_SESSION['user_id']   = $user['id'];
                    $_SESSION['username']  = $user['username'];
                    $_SESSION['role']      = $user['role'];
                    $_SESSION['email']     = $user['email'];

                    // Redirect base sa role
                    if ($user['role'] === 'owner') {
                        header("Location: ../owner/owner_dashboard.php");
                    } elseif ($user['role'] === 'staff') {
                        header("Location: ../staff/staff_dashboard.php");
                    } elseif ($user['role'] === 'admin') {
                        header("Location: ../admin/admin_dashboard.php");
                    } else {
                        header("Location: ../client/client_dashboard.php");
                    }
                    exit;
                }
            } else {
                $error = "Incorrect password.";
            }
        } else {
            $error = "Account not found or is currently inactive.";
        }
    }
}

$page_title = "LOGIN ® HUSTLE FRIENDS";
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
        
        input:-webkit-autofill,
        input:-webkit-autofill:hover, 
        input:-webkit-autofill:focus {
            -webkit-text-fill-color: #000 !important;
            -webkit-box-shadow: 0 0 0px 1000px #f4f4f4 inset !important;
            transition: background-color 5000s ease-in-out 0s;
        }
        
        .dark input:-webkit-autofill,
        .dark input:-webkit-autofill:hover, 
        .dark input:-webkit-autofill:focus {
            -webkit-text-fill-color: white !important;
            -webkit-box-shadow: 0 0 0px 1000px #151515 inset !important;
        }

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
                        WORK HARD.<br>STAY <span class="text-accent">SHARP.</span>
                    </h1>
                    <p class="text-white/30 uppercase tracking-[0.5em] text-[10px] font-bold">Wear • Cut • Brew</p>
                </div>
            </div>
            <div class="absolute inset-0 bg-gradient-to-tr from-darker via-transparent to-transparent opacity-90"></div>
        </div>

        <div class="w-full lg:w-1/2 xl:w-2/5 flex flex-col justify-center bg-[#FDFDFD] dark:bg-[#0F0F0F] relative px-6 py-12 md:px-16 lg:px-20 min-h-screen transition-colors duration-500">
            
            <div class="absolute top-6 left-6 lg:left-auto lg:right-10 flex items-center gap-3 z-50">
                <button onclick="toggleDarkMode()" 
                        class="w-10 h-10 md:w-12 md:h-12 rounded-full border border-black/10 dark:border-white/10 flex items-center justify-center hover:border-accent/50 hover:bg-accent/5 transition-all text-black/50 dark:text-white/30 hover:text-accent bg-white dark:bg-transparent shadow-sm">
                    <i class='bx bx-moon text-xl dark:hidden'></i>
                    <i class='bx bx-sun text-xl hidden dark:block'></i>
                </button>

                <a href="../index.php" class="flex items-center gap- group text-black/40 dark:text-white/30 hover:text-accent transition-all duration-500">
                    <div class="w-10 h-10 md:w-12 md:h-12 rounded-full border border-black/10 dark:border-white/10 flex items-center justify-center group-hover:border-accent/50 group-hover:bg-accent/5 transition-all bg-white dark:bg-transparent shadow-sm">
                        <i class='bx bx-left-arrow-alt text-2xl lg:hidden'></i> 
                        <i class='bx bx-right-arrow-alt text-2xl hidden lg:block'></i> 
                    </div>
                    <span class="text-[10px] uppercase tracking-[0.3em] font-bold hidden md:block ml-3">Home</span>
                </a>
            </div>

            <div class="w-full max-w-md mx-auto relative mt-16 lg:mt-0">
                <div class="lg:hidden mb-10 text-center">
                     <img src="../public/assets/img/HustleLogoBlack.png" alt="Logo" class="h-10 w-auto dark:invert mx-auto opacity-80">
                </div>

                <div class="mb-10 text-center lg:text-left">
                    <h2 class="text-4xl md:text-5xl font-display tracking-tight mb-2 uppercase text-black dark:text-white">Welcome <span class="italic text-stroke">Back</span></h2>
                    <p class="text-black/50 dark:text-white/40 text-xs md:text-sm font-light">Secure member access for the community.</p>
                </div>

                <?php if ($error): ?>
                <div class="mb-6 p-4 bg-red-500/10 border border-red-500/20 rounded-2xl flex items-center gap-3 text-red-500 text-xs font-bold uppercase tracking-widest">
                    <i class='bx bx-error-circle text-lg'></i>
                    <?php echo $error; ?>
                </div>
                <?php endif; ?>

                <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="POST" class="space-y-5 md:space-y-6">
                    
                    <div class="space-y-2">
                        <label class="text-[10px] uppercase tracking-[0.2em] font-bold text-accent dark:text-accent/80 ml-1"> Email / Username</label>
                        <div class="flex items-center border rounded-2xl px-5 py-4 md:py-5 input-focus group">
                            <i class='bx bx-user text-xl text-black/20 dark:text-white/20 group-focus-within:text-accent transition-colors mr-4'></i>
                            <input type="text" name="identifier" required
                                class="bg-transparent w-full outline-none text-sm text-black dark:text-white placeholder:text-black/30 dark:placeholder:text-white/20"
                                placeholder="Enter your email or username">
                        </div>
                    </div>

                    <div class="space-y-2">
                        <div class="flex justify-between items-end px-1">
                            <label class="text-[10px] uppercase tracking-[0.2em] font-bold text-accent dark:text-accent/80">Passcode</label>
                            <a href="forgot_Password.php" class="group flex items-center gap-1 text-[9px] uppercase tracking-widest font-bold text-black/40 dark:text-white/30 hover:text-accent transition-all">
                                <span class="w-1 h-1 bg-accent/40 rounded-full group-hover:scale-150 transition-all"></span>
                                Forgot?
                            </a>
                        </div>
                        <div class="flex items-center border rounded-2xl px-5 py-4 md:py-5 input-focus group relative">
                            <i class='bx bx-lock-alt text-xl text-black/20 dark:text-white/20 group-focus-within:text-accent transition-colors mr-4'></i>
                            <input type="password" id="passwordInput" name="password" required
                                class="bg-transparent w-full outline-none text-sm text-black dark:text-white placeholder:text-black/30 dark:placeholder:text-white/20"
                                placeholder="Enter your password">
                            <button type="button" onclick="togglePasswordVisibility()" class="text-black/20 dark:text-white/20 hover:text-accent dark:hover:text-accent transition-colors ml-2">
                                <i id="eyeIcon" class='bx bx-low-vision text-xl'></i>
                            </button>
                        </div>
                    </div>

                    <button type="submit" 
                        class="w-full bg-black dark:bg-accent hover:opacity-90 text-white dark:text-black font-bold py-4 md:py-5 rounded-2xl uppercase tracking-[0.2em] text-[11px] transition-all duration-500 shadow-xl active:scale-[0.97] mt-4">
                        Authorize Access
                    </button>
                </form>

                <div class="mt-10 pt-8 border-t border-black/5 dark:border-white/5 text-center">
                    <p class="text-black/40 dark:text-white/30 text-xs tracking-wide">
                        Not a member yet? 
                        <a href="register.php" class="text-accent font-bold hover:underline underline-offset-8 ml-1 transition-all">Join the Culture</a>
                    </p>
                </div>
            </div>

            <div class="mt-12 lg:absolute lg:bottom-10 left-0 w-full text-center lg:px-20 lg:text-left">
                <p class="text-[9px] text-black/20 dark:text-white/10 uppercase tracking-[0.4em]">Hustle Friends Co. ® 2026</p>
            </div>
        </div>

    </div>

    <script>
        function togglePasswordVisibility() {
            const passwordInput = document.getElementById('passwordInput');
            const eyeIcon = document.getElementById('eyeIcon');
            
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                eyeIcon.classList.replace('bx-low-vision', 'bx-show');
            } else {
                passwordInput.type = 'password';
                eyeIcon.classList.replace('bx-show', 'bx-low-vision');
            }
        }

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