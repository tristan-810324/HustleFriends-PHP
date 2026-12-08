<?php
use PHPMailer\PHPMailer\Exception as MailerException;
use PHPMailer\PHPMailer\PHPMailer;

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/db.php';

$required_role = $password_change_role ?? '';
if (!in_array($required_role, ['client', 'staff'], true)) {
    http_response_code(404);
    exit('Page not found.');
}

if (
    !isset($_SESSION['user_id'], $_SESSION['role']) ||
    $_SESSION['role'] !== $required_role
) {
    header('Location: ../auth/login.php');
    exit;
}

$user_id = (int) $_SESSION['user_id'];
$challenge_key = 'account_password_change';
$error_message = '';
$dashboard_routes = [
    'client' => 'client_dashboard.php',
    'staff' => 'staff_dashboard.php',
];

if (!isset($_SESSION['password_change_csrf'])) {
    $_SESSION['password_change_csrf'] = bin2hex(random_bytes(32));
}

$account_stmt = $conn->prepare(
    'SELECT id, username, email, password FROM users WHERE id = ? AND role = ? AND is_active = 1 LIMIT 1'
);
if (!$account_stmt) {
    error_log('Password change account query could not be prepared.');
    http_response_code(500);
    exit('Unable to load your account. Please try again later.');
}
$account_stmt->bind_param('is', $user_id, $required_role);
if (!$account_stmt->execute()) {
    error_log('Password change account query failed.');
    http_response_code(500);
    exit('Unable to load your account. Please try again later.');
}
$account_result = $account_stmt->get_result();
$account = $account_result ? $account_result->fetch_assoc() : null;
$account_stmt->close();

if (!$account) {
    unset($_SESSION[$challenge_key]);
    session_unset();
    session_destroy();
    header('Location: ../auth/login.php');
    exit;
}

if (
    isset($_SESSION[$challenge_key]) &&
    (
        (int) ($_SESSION[$challenge_key]['user_id'] ?? 0) !== $user_id ||
        ($_SESSION[$challenge_key]['role'] ?? '') !== $required_role
    )
) {
    unset($_SESSION[$challenge_key]);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $posted_token = $_POST['csrf_token'] ?? '';
    if (
        !is_string($posted_token) ||
        !hash_equals($_SESSION['password_change_csrf'], $posted_token)
    ) {
        $error_message = 'Your session expired. Refresh the page and try again.';
    } else {
        $action = $_POST['action'] ?? '';

        if ($action === 'cancel') {
            unset($_SESSION[$challenge_key]);
            header('Location: ' . basename($_SERVER['PHP_SELF']));
            exit;
        }

        if ($action === 'start') {
            $current_password = $_POST['current_password'] ?? '';
            $new_password = $_POST['new_password'] ?? '';
            $confirm_password = $_POST['confirm_password'] ?? '';
            $stored_password = (string) $account['password'];

            if (
                !is_string($current_password) ||
                !is_string($new_password) ||
                !is_string($confirm_password)
            ) {
                $error_message = 'Enter valid password values.';
            } elseif ($current_password === '' || $new_password === '' || $confirm_password === '') {
                $error_message = 'Fill in all password fields.';
            } elseif (
                !password_verify($current_password, $stored_password) &&
                !hash_equals($stored_password, $current_password)
            ) {
                $error_message = 'Your current password is incorrect.';
            } elseif ($new_password !== $confirm_password) {
                $error_message = 'The new passwords do not match.';
            } elseif (strlen($new_password) < 8) {
                $error_message = 'Your new password must be at least 8 characters.';
            } elseif (strlen($new_password) > 72) {
                $error_message = 'Your new password cannot be longer than 72 characters.';
            } elseif (
                password_verify($new_password, $stored_password) ||
                hash_equals($stored_password, $new_password)
            ) {
                $error_message = 'Choose a new password that is different from your current one.';
            } elseif (
                isset($_SESSION['password_change_last_sent_at']) &&
                time() - (int) $_SESSION['password_change_last_sent_at'] < 60
            ) {
                $error_message = 'Please wait one minute before requesting another verification code.';
            } else {
                $_SESSION['password_change_last_sent_at'] = time();
                require_once __DIR__ . '/../PHPMailer/src/Exception.php';
                require_once __DIR__ . '/../PHPMailer/src/PHPMailer.php';
                require_once __DIR__ . '/../PHPMailer/src/SMTP.php';
                require_once __DIR__ . '/../config/smtp.php';

                $otp = (string) random_int(100000, 999999);
                $mailer = new PHPMailer(true);

                try {
                    configure_hustle_smtp($mailer);
                    $mailer->setFrom($_ENV['SMTP_FROM_EMAIL'], 'Hustle Friends Co.');
                    $mailer->addAddress($account['email'], $account['username']);
                    $mailer->isHTML(true);
                    $mailer->Subject = 'Verify your password change';
                    $safe_otp = htmlspecialchars($otp, ENT_QUOTES, 'UTF-8');
                    $mailer->Body = "
                        <div style='font-family: Arial, sans-serif; color: #111111;'>
                            <h2>Hustle Friends Security</h2>
                            <p>Use this code to confirm your password change:</p>
                            <h1 style='letter-spacing: 8px; background: #f4f4f4; padding: 15px; text-align: center;'>{$safe_otp}</h1>
                            <p>This code expires in 10 minutes. If you did not request this change, you can ignore this email.</p>
                        </div>";
                    $mailer->AltBody = "Your Hustle Friends password-change code is {$otp}. It expires in 10 minutes.";
                    $mailer->send();

                    $_SESSION[$challenge_key] = [
                        'user_id' => $user_id,
                        'role' => $required_role,
                        'otp_hash' => password_hash($otp, PASSWORD_DEFAULT),
                        'password_hash' => password_hash($new_password, PASSWORD_DEFAULT),
                        'old_password_fingerprint' => password_hash($stored_password, PASSWORD_DEFAULT),
                        'expires_at' => time() + 600,
                        'attempts' => 0,
                    ];
                } catch (MailerException $exception) {
                    error_log('Password change OTP email failed: ' . $mailer->ErrorInfo);
                    $error_message = 'We could not send your verification code. Please try again.';
                }
            }
        } elseif ($action === 'verify') {
            $challenge = $_SESSION[$challenge_key] ?? null;

            if (!is_array($challenge)) {
                $error_message = 'Start the password change again to request a new code.';
            } elseif ((int) ($challenge['expires_at'] ?? 0) <= time()) {
                unset($_SESSION[$challenge_key]);
                $error_message = 'Your verification code expired. Start again to request a new one.';
            } elseif ((int) ($challenge['attempts'] ?? 0) >= 5) {
                unset($_SESSION[$challenge_key]);
                $error_message = 'Too many incorrect codes. Start again to request a new one.';
            } else {
                $otp = $_POST['otp'] ?? '';
                if (!is_string($otp)) {
                    $otp = '';
                }

                $_SESSION[$challenge_key]['attempts']++;
                if (
                    preg_match('/^[0-9]{6}$/', $otp) !== 1 ||
                    !password_verify($otp, $challenge['otp_hash'])
                ) {
                    if ($_SESSION[$challenge_key]['attempts'] >= 5) {
                        unset($_SESSION[$challenge_key]);
                        $error_message = 'Too many incorrect codes. Start again to request a new one.';
                    } else {
                        $remaining = 5 - $_SESSION[$challenge_key]['attempts'];
                        $error_message = "That code is incorrect. You have {$remaining} attempts remaining.";
                    }
                } else {
                    $verify_stmt = $conn->prepare(
                        'SELECT password FROM users WHERE id = ? AND role = ? AND is_active = 1 LIMIT 1'
                    );
                    if (!$verify_stmt) {
                        error_log('Password change verification query could not be prepared.');
                        $error_message = 'Unable to verify your account. Please try again.';
                    } else {
                        $verify_stmt->bind_param('is', $user_id, $required_role);
                        if (!$verify_stmt->execute()) {
                            error_log('Password change verification query failed.');
                            $error_message = 'Unable to verify your account. Please try again.';
                        } else {
                            $current_account = $verify_stmt->get_result()->fetch_assoc();
                            if (
                                !$current_account ||
                                !password_verify(
                                    (string) $current_account['password'],
                                    $challenge['old_password_fingerprint']
                                )
                            ) {
                                unset($_SESSION[$challenge_key]);
                                $error_message = 'Your account password changed during verification. Start again.';
                            } else {
                                $update_stmt = $conn->prepare(
                                    'UPDATE users SET password = ? WHERE id = ? AND role = ? AND is_active = 1 AND password = ?'
                                );
                                if (!$update_stmt) {
                                    error_log('Password change update could not be prepared.');
                                    $error_message = 'Unable to update your password. Please try again.';
                                } else {
                                    $update_stmt->bind_param(
                                        'siss',
                                        $challenge['password_hash'],
                                        $user_id,
                                        $required_role,
                                        $current_account['password']
                                    );
                                    if (!$update_stmt->execute()) {
                                        error_log('Password change update failed.');
                                        $error_message = 'Unable to update your password. Please try again.';
                                    } elseif ($update_stmt->affected_rows !== 1) {
                                        unset($_SESSION[$challenge_key]);
                                        $error_message = 'Your account changed during verification. Start again.';
                                    } else {
                                        unset($_SESSION[$challenge_key]);
                                        session_regenerate_id(true);
                                        header('Location: ' . $dashboard_routes[$required_role]);
                                        exit;
                                    }
                                    $update_stmt->close();
                                }
                            }
                        }
                        $verify_stmt->close();
                    }
                }
            }
        } else {
            $error_message = 'Invalid request. Please try again.';
        }
    }
}

$page_title = 'CHANGE PASSWORD ® HUSTLE FRIENDS';
$settings_url = $required_role . '_setting.php';
$is_verifying = isset($_SESSION[$challenge_key]);
?>
<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title><?= htmlspecialchars($page_title, ENT_QUOTES, 'UTF-8') ?></title>
    <script>
        if (localStorage.getItem('color-theme') === 'dark' ||
            (!('color-theme' in localStorage) && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
            document.documentElement.classList.add('dark');
        } else {
            document.documentElement.classList.remove('dark');
        }
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Poppins:wght@300;400;600;700;800&display=swap" rel="stylesheet" />
    <link href="https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css" rel="stylesheet" />
    <link href="../public/assets/css/app.css" rel="stylesheet" />
    <link href="../public/assets/css/forms.css" rel="stylesheet" />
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
            body { @apply font-body bg-[#F4F5F7] dark:bg-darker text-black dark:text-white antialiased min-h-screen transition-colors duration-500; }
        }
        .text-stroke { -webkit-text-stroke: 1px rgba(0,0,0,0.2); color: transparent; }
        .dark .text-stroke { -webkit-text-stroke: 1.5px rgba(255,255,255,0.35); color: transparent; }
    </style>
</head>
<body class="min-h-screen">
    <main class="flex min-h-screen flex-col lg:flex-row">
        <section class="relative hidden overflow-hidden border-r border-white/10 bg-darker lg:flex lg:w-1/2 xl:w-3/5">
            <img src="../public/assets/img/background.png" alt="" class="absolute inset-0 h-full w-full object-cover opacity-30" />
            <div class="absolute inset-0 bg-gradient-to-tr from-darker via-darker/50 to-transparent"></div>
            <div class="relative z-10 flex min-h-screen w-full flex-col justify-between p-12 xl:p-16">
                <a href="../index.php" aria-label="Hustle Friends home">
                    <img src="../public/assets/img/HustleLogoBlack.png" alt="Hustle Friends" class="h-12 w-auto invert" />
                </a>
                <div>
                    <p class="mb-4 text-[10px] font-bold uppercase tracking-[0.4em] text-accent">Account Security</p>
                    <h1 class="font-display text-7xl uppercase leading-[0.9] text-white xl:text-8xl">
                        Protect<br /><span class="text-accent">Your Access.</span>
                    </h1>
                    <p class="mt-6 max-w-md text-sm leading-relaxed text-white/50">
                        Verify your current password and confirm the change with a one-time code sent to your account email.
                    </p>
                </div>
                <p class="text-[9px] uppercase tracking-[0.4em] text-white/30">Hustle Friends Co. ® 2026</p>
            </div>
        </section>

        <section class="flex min-h-screen w-full items-center justify-center bg-white px-6 py-24 transition-colors duration-500 dark:bg-[#0F0F0F] md:px-12 lg:w-1/2 xl:w-2/5">
            <div class="w-full max-w-md">
                <a href="<?= htmlspecialchars($settings_url, ENT_QUOTES, 'UTF-8') ?>" class="mb-10 inline-flex items-center gap-2 text-xs font-semibold text-black/50 transition-colors hover:text-accent dark:text-white/50">
                    <i class="bx bx-left-arrow-alt text-xl"></i>
                    Back to settings
                </a>

                <div class="mb-8">
                    <div class="mb-5 inline-flex h-12 w-12 items-center justify-center rounded-2xl bg-accent/10 text-accent">
                        <i class="bx bx-lock-alt text-2xl"></i>
                    </div>
                    <h2 class="font-display text-4xl uppercase tracking-tight text-black dark:text-white md:text-5xl">
                        <?= $is_verifying ? 'Verify ' : 'Change ' ?><span class="italic text-stroke">Password</span>
                    </h2>
                    <p class="mt-3 text-sm leading-relaxed text-black/50 dark:text-white/40">
                        <?php if ($is_verifying): ?>
                            Enter the six-digit code sent to your registered email to finish changing your password.
                        <?php else: ?>
                            Confirm your current password and choose a new one. We will email you a code before saving the change.
                        <?php endif; ?>
                    </p>
                </div>

                <?php if ($error_message !== ''): ?>
                    <div role="alert" class="mb-6 rounded-xl border border-red-500/20 bg-red-500/10 p-4 text-sm text-red-600 dark:text-red-400">
                        <?= htmlspecialchars($error_message, ENT_QUOTES, 'UTF-8') ?>
                    </div>
                <?php endif; ?>

                <?php if ($is_verifying): ?>
                    <form method="post" class="space-y-5">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['password_change_csrf'], ENT_QUOTES, 'UTF-8') ?>" />
                        <input type="hidden" name="action" value="verify" />
                        <label for="otp" class="block text-[10px] font-bold uppercase tracking-[0.2em] text-accent">Email verification code</label>
                        <input id="otp" name="otp" type="text" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code" required
                            class="w-full rounded-2xl border border-black/10 bg-black/[0.03] px-5 py-4 text-center text-2xl font-bold tracking-[0.5em] text-black outline-none transition focus:border-accent focus:ring-2 focus:ring-accent/20 dark:border-white/10 dark:bg-white/[0.04] dark:text-white"
                            aria-describedby="otp-help" />
                        <p id="otp-help" class="text-xs text-black/40 dark:text-white/40">The code expires in 10 minutes. You have up to 5 attempts.</p>
                        <button type="submit" class="w-full rounded-2xl bg-black px-5 py-4 text-xs font-bold uppercase tracking-[0.2em] text-white transition hover:opacity-90 dark:bg-accent dark:text-black">
                            Verify &amp; update password
                        </button>
                    </form>
                    <form method="post" class="mt-3">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['password_change_csrf'], ENT_QUOTES, 'UTF-8') ?>" />
                        <input type="hidden" name="action" value="cancel" />
                        <button type="submit" class="w-full rounded-2xl px-5 py-3 text-xs font-semibold text-black/50 transition hover:text-accent dark:text-white/50">
                            Cancel password change
                        </button>
                    </form>
                <?php else: ?>
                    <form method="post" class="space-y-5">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['password_change_csrf'], ENT_QUOTES, 'UTF-8') ?>" />
                        <input type="hidden" name="action" value="start" />
                        <div>
                            <label for="current_password" class="mb-2 block text-[10px] font-bold uppercase tracking-[0.2em] text-accent">Current password</label>
                            <input id="current_password" name="current_password" type="password" autocomplete="current-password" required
                                class="w-full rounded-2xl border border-black/10 bg-black/[0.03] px-5 py-4 text-sm text-black outline-none transition focus:border-accent focus:ring-2 focus:ring-accent/20 dark:border-white/10 dark:bg-white/[0.04] dark:text-white" />
                        </div>
                        <div>
                            <label for="new_password" class="mb-2 block text-[10px] font-bold uppercase tracking-[0.2em] text-accent">New password</label>
                            <input id="new_password" name="new_password" type="password" autocomplete="new-password" minlength="8" maxlength="72" required
                                class="w-full rounded-2xl border border-black/10 bg-black/[0.03] px-5 py-4 text-sm text-black outline-none transition focus:border-accent focus:ring-2 focus:ring-accent/20 dark:border-white/10 dark:bg-white/[0.04] dark:text-white" />
                            <p class="mt-2 text-xs text-black/40 dark:text-white/40">Use 8–72 characters.</p>
                        </div>
                        <div>
                            <label for="confirm_password" class="mb-2 block text-[10px] font-bold uppercase tracking-[0.2em] text-accent">Confirm new password</label>
                            <input id="confirm_password" name="confirm_password" type="password" autocomplete="new-password" minlength="8" maxlength="72" required
                                class="w-full rounded-2xl border border-black/10 bg-black/[0.03] px-5 py-4 text-sm text-black outline-none transition focus:border-accent focus:ring-2 focus:ring-accent/20 dark:border-white/10 dark:bg-white/[0.04] dark:text-white" />
                        </div>
                        <button type="submit" class="w-full rounded-2xl bg-black px-5 py-4 text-xs font-bold uppercase tracking-[0.2em] text-white transition hover:opacity-90 dark:bg-accent dark:text-black">
                            Send verification code
                        </button>
                    </form>
                <?php endif; ?>

                <p class="mt-8 border-t border-black/5 pt-5 text-center text-[10px] uppercase tracking-[0.2em] text-black/30 dark:border-white/10 dark:text-white/30">
                    Hustle Friends Co. ® 2026
                </p>
            </div>
        </section>
    </main>
</body>
</html>
