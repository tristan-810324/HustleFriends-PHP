<?php
session_start();
// Siguraduhin na tama ang path ng db.php mo
include(__DIR__ . '/../config/db.php');

// PHPMailer Integration
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require __DIR__ . '/../PHPMailer/src/Exception.php';
require __DIR__ . '/../PHPMailer/src/PHPMailer.php';
require __DIR__ . '/../PHPMailer/src/SMTP.php';

$error_message = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = strtolower(mysqli_real_escape_string($conn, $_POST['username']));
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $password = $_POST['password'];
    $confirm = $_POST['confirm_password'];
    $role = 'client';

    // Validation
    if ($password !== $confirm) {
        $error_message = "Passwords do not match.";
    } else {
        // Check if exists
        $check = $conn->prepare("SELECT id FROM users WHERE email = ? OR username = ?");
        $check->bind_param("ss", $email, $username);
        $check->execute();
        $check->store_result();

        if ($check->num_rows > 0) {
            $error_message = "Email or Username already registered.";
        } else {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $otp = rand(100000, 999999);
            // Ginawang date format para sa MySQL DATETIME field
            $otp_expiry = date('Y-m-d H:i:s', strtotime('+10 minutes'));

            // Insert to Database (is_verified = 0, is_active = 1 para makapag-login pero hanggang OTP lang)
            $stmt = $conn->prepare("INSERT INTO users (username, email, password, role, otp, otp_expires_at, is_verified, is_active) VALUES (?, ?, ?, ?, ?, ?, 0, 1)");
            $stmt->bind_param("ssssss", $username, $email, $hashed_password, $role, $otp, $otp_expiry);

            if ($stmt->execute()) {
                $mail = new PHPMailer(true);
                try {
                    $mail->isSMTP();
                    $mail->Host = 'smtp.gmail.com';
                    $mail->SMTPAuth = true;
                    $mail->Username = 'tristanivanbautista81@gmail.com'; 
                    $mail->Password = 'loikpimgzrqoxbkm'; 
                    $mail->SMTPSecure = 'tls';
                    $mail->Port = 587;

                    $mail->setFrom('no-reply@hustlefriends.com', 'Hustle Friends Sta. Maria.');
                    $mail->addAddress($email, $username);

                    $mail->isHTML(true);
                    $mail->Subject = 'Verify Your Hustle Friends Account';
                    $mail->Body = "
                        <div style='font-family: Arial, sans-serif; padding: 20px; border: 1px solid #C6A664;'>
                            <h2 style='color: #C6A664;'>JOIN THE CULTURE ®</h2>
                            <p>Verify your account using the code below:</p>
                            <h1 style='background: #f4f4f4; padding: 15px; text-align: center; letter-spacing: 5px; color: #000;'>$otp</h1>
                            <p>This code is valid for 10 minutes only.</p>
                            <p>If you didn't create an account, please ignore this email.</p>
                        </div>";
                    
                    $mail->send();

                    // I-save ang email sa session para sa verify page
                    $_SESSION['pending_email'] = $email;
                    header("Location: verify_otp.php");
                    exit();
                } catch (Exception $e) {
                    $error_message = "Mailer Error: {$mail->ErrorInfo}";
                }
            } else {
                $error_message = "Database Error: " . $conn->error;
            }
        }
    }
}

$page_title = "JOIN THE CULTURE ® HUSTLE FRIENDS";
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
                        BEYOND THE<br><span class="text-accent">ROUTINE.</span>
                    </h1>
                    <p class="text-white/30 uppercase tracking-[0.5em] text-[10px] font-bold">Community • Style • Hustle</p>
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
                    <h2 class="text-4xl md:text-5xl font-display tracking-tight mb-2 uppercase text-black dark:text-white">Join the <span class="italic text-stroke">Culture</span></h2>
                    <p class="text-black/50 dark:text-white/40 text-xs md:text-sm font-light">Create your account to unlock premium perks.</p>
                </div>

                <?php if (!empty($error_message)): ?>
                    <div class="mb-6 p-4 bg-red-500/10 border border-red-500/20 rounded-xl text-red-500 text-xs font-bold uppercase tracking-widest flex items-center gap-2">
                        <i class='bx bx-error-circle text-lg'></i>
                        <?php echo $error_message; ?>
                    </div>
                <?php endif; ?>

                <form action="register.php" method="POST" class="space-y-4 md:space-y-5">
                    
                    <div class="space-y-2">
                        <label class="text-[10px] uppercase tracking-[0.2em] font-bold text-accent dark:text-accent/80 ml-1">Username</label>
                        <div class="flex items-center border rounded-2xl px-5 py-4 md:py-5 input-focus group">
                            <i class='bx bx-user text-xl text-black/20 dark:text-white/20 group-focus-within:text-accent transition-colors mr-4'></i>
                            <input type="text" name="username" required
                                class="bg-transparent w-full outline-none text-sm text-black dark:text-white placeholder:text-black/30 dark:placeholder:text-white/20"
                                placeholder="Choose a unique username">
                        </div>
                    </div>

                    <div class="space-y-2">
                        <label class="text-[10px] uppercase tracking-[0.2em] font-bold text-accent dark:text-accent/80 ml-1">Email Address</label>
                        <div class="flex items-center border rounded-2xl px-5 py-4 md:py-5 input-focus group">
                            <i class='bx bx-envelope text-xl text-black/20 dark:text-white/20 group-focus-within:text-accent transition-colors mr-4'></i>
                            <input type="email" name="email" required
                                class="bg-transparent w-full outline-none text-sm text-black dark:text-white placeholder:text-black/30 dark:placeholder:text-white/20"
                                placeholder="you@example.com">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="space-y-2">
                            <label class="text-[10px] uppercase tracking-[0.2em] font-bold text-accent dark:text-accent/80 ml-1">Password</label>
                            <div class="flex items-center border rounded-2xl px-5 py-4 input-focus group">
                                <input type="password" name="password" required
                                    class="bg-transparent w-full outline-none text-sm text-black dark:text-white placeholder:text-black/30 dark:placeholder:text-white/20"
                                    placeholder="••••••••">
                            </div>
                        </div>
                        <div class="space-y-2">
                            <label class="text-[10px] uppercase tracking-[0.2em] font-bold text-accent dark:text-accent/80 ml-1">Confirm Pass</label>
                            <div class="flex items-center border rounded-2xl px-5 py-4 input-focus group">
                                <input type="password" name="confirm_password" required
                                    class="bg-transparent w-full outline-none text-sm text-black dark:text-white placeholder:text-black/30 dark:placeholder:text-white/20"
                                    placeholder="••••••••">
                            </div>
                        </div>
                    </div>

                    <button type="submit" 
                        class="w-full bg-black dark:bg-accent hover:opacity-90 text-white dark:text-black font-bold py-4 md:py-5 rounded-2xl uppercase tracking-[0.2em] text-[11px] transition-all duration-500 shadow-xl active:scale-[0.97] mt-4">
                        Initialize Membership
                    </button>
                </form>

                <div class="mt-8 pt-6 border-t border-black/5 dark:border-white/5 text-center">
                    <p class="text-black/40 dark:text-white/30 text-xs tracking-wide">
                        Already a member? 
                        <a href="login.php" class="text-accent font-bold hover:underline underline-offset-8 ml-1 transition-all">Access Account</a>
                    </p>
                </div>
            </div>

            <div class="mt-12 lg:absolute lg:bottom-10 left-0 w-full text-center lg:px-20 lg:text-left">
                <p class="text-[9px] text-black/20 dark:text-white/10 uppercase tracking-[0.4em]">Hustle Friends Co. ® 2026</p>
            </div>
        </div>

    </div>

    <script>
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