<?php
// Shared top bar: logo (phones), theme toggle, and optional Home link.
// Optional: $show_home (default true).
$show_home = $show_home ?? true;
?>
<header class="auth-topbar">
    <a href="../index.php" class="inline-flex" aria-label="Hustle Friends home">
        <img class="auth-logo" src="../public/assets/img/HustleLogoBlack.png" alt="Hustle Friends" />
    </a>

    <div class="auth-actions">
        <button type="button" onclick="toggleDarkMode()" class="auth-pill" aria-label="Toggle dark mode">
            <i class='bx bx-moon dark:hidden'></i>
            <i class='bx bx-sun hidden dark:block'></i>
        </button>

        <?php if ($show_home): ?>
        <a href="../index.php" class="auth-pill" aria-label="Back to home">
            <i class='bx bx-left-arrow-alt'></i>
            <span class="hidden sm:inline">Home</span>
        </a>
        <?php endif; ?>
    </div>
</header>
