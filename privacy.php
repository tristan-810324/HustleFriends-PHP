<?php
$page_title = "PRIVACY POLICY ® HUSTLE FRIENDS";
$updated = "December 8, 2026";
?>
<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <link rel="icon" type="image/png" href="public/assets/img/favicon.png" />
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title><?php echo htmlspecialchars($page_title, ENT_QUOTES, 'UTF-8'); ?></title>
    <meta name="description" content="How Hustle Friends collects, uses, and protects your personal information." />
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet" />
    <style>
        :root { --gold: #C6A664; --ink: #111111; --bg: #F7F6F3; --paper: #FFFCF5; }
        * { box-sizing: border-box; }
        body { margin: 0; font-family: 'Poppins', system-ui, sans-serif; background: var(--bg); color: var(--ink); line-height: 1.75; }
        header { background: #0A0A0A; color: #fff; padding: 28px 20px; }
        header .brand { font-family: 'Bebas Neue', cursive; font-size: 34px; letter-spacing: .02em; }
        header .brand span { color: var(--gold); }
        main { max-width: 820px; margin: 0 auto; padding: 40px 20px 80px; }
        .card { background: var(--paper); border: 1px solid rgba(0,0,0,.06); border-radius: 20px; padding: 32px 28px; box-shadow: 0 8px 24px -18px rgba(0,0,0,.25); }
        h1 { font-family: 'Bebas Neue', cursive; font-size: 46px; line-height: 1; margin: 0 0 8px; text-transform: uppercase; }
        h1 span { color: var(--gold); }
        h2 { font-size: 17px; margin: 28px 0 8px; text-transform: uppercase; letter-spacing: .08em; color: var(--ink); }
        p, li { font-size: 15px; color: rgba(0,0,0,.75); }
        ul { padding-left: 20px; }
        .meta { font-size: 12px; text-transform: uppercase; letter-spacing: .18em; color: var(--gold); font-weight: 600; margin-bottom: 18px; }
        footer { text-align: center; font-size: 11px; letter-spacing: .2em; text-transform: uppercase; color: rgba(0,0,0,.4); margin-top: 40px; }
        a { color: var(--gold); font-weight: 600; }
    </style>
</head>
<body>
    <header>
        <div class="brand">HUSTLE <span>FRIENDS</span></div>
    </header>

    <main>
        <div class="card">
            <p class="meta">Last updated: <?php echo htmlspecialchars($updated, ENT_QUOTES, 'UTF-8'); ?></p>
            <h1>Privacy <span>Policy</span></h1>
            <p>Hustle Friends Co. ("we", "us") respects your privacy. This page explains what information we collect when you use our website and member portal, how we use it, and the choices you have.</p>

            <h2>1. Information we collect</h2>
            <ul>
                <li><strong>Account details:</strong> username, email address, and phone number or contact information you provide.</li>
                <li><strong>Google sign-in:</strong> if you sign in with Google, we receive your name, email address, and profile picture from Google. We do not receive your Google password.</li>
                <li><strong>Booking details:</strong> the service, date, time, barber, and notes you choose when booking an appointment.</li>
                <li><strong>Payment details:</strong> online payments are processed by PayMongo. We do not store your card numbers. We keep a record of the amount paid, the date, and the payment method used.</li>
                <li><strong>Usage data:</strong> basic logs such as login times and actions in your account, used for security.</li>
            </ul>

            <h2>2. How we use your information</h2>
            <ul>
                <li>To create and manage your account and to sign you in.</li>
                <li>To book, confirm, and manage your appointments and membership sessions.</li>
                <li>To process payments and send receipts and payment notifications.</li>
                <li>To send one-time verification codes for sign-up and password changes.</li>
                <li>To keep our services secure and to prevent fraud and misuse.</li>
            </ul>

            <h2>3. Sharing your information</h2>
            <p>We do not sell your personal information. We share it only with:</p>
            <ul>
                <li><strong>PayMongo</strong>, to process online payments.</li>
                <li><strong>Google</strong>, when you choose to sign in with your Google account.</li>
                <li><strong>Our staff and owner</strong>, to manage your bookings and payments at our shop.</li>
            </ul>

            <h2>4. Data retention</h2>
            <p>We keep your account and booking records for as long as your account is active, and for the period needed for our business and legal records.</p>

            <h2>5. Your choices</h2>
            <ul>
                <li>You can update your profile information from your account settings.</li>
                <li>You can ask us to delete your account by contacting us.</li>
                <li>You can revoke Hustle Friends' access to your Google account at any time from your Google account settings.</li>
            </ul>

            <h2>6. Security</h2>
            <p>Passwords are stored in encrypted (hashed) form. Verification codes expire after 10 minutes. We still recommend using a strong, unique password.</p>

            <h2>7. Contact us</h2>
            <p>For questions about this policy or your data, contact us through the <a href="index.php#contact">Contact</a> section on our website, or visit our shop at KM. 38 National Road, Pulong Buhangin, Santa Maria, Bulacan.</p>

            <h2>8. Changes to this policy</h2>
            <p>We may update this policy from time to time. The "Last updated" date at the top shows when it last changed.</p>
        </div>

        <footer>Hustle Friends Co. &copy; 2026 &middot; Work Hard &middot; Stay Sharp</footer>
    </main>
</body>
</html>
