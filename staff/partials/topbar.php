<?php
// Staff top bar: same design as the client top bar (menu button, page title, notification bell, member chip).
// Loads the notification data if the page has not loaded it yet.
if (!isset($notif_bell) || !isset($unread_count)) {
    include __DIR__ . '/notif_fetch.php';
}
$notif_all_link = 'staff_notif.php';
?>
<header class="h-16 md:h-20 shrink-0 border-b border-black/5 dark:border-white/5 bg-[#FBF8F1]/80 dark:bg-[#0A0A0A]/70 backdrop-blur-xl flex items-center justify-between px-4 sm:px-6 md:px-12 z-40 sticky top-0">
    <div class="flex items-center gap-3 md:gap-4">
        <button type="button" onclick="toggleSidebar()" aria-label="Open menu"
                class="lg:hidden flex h-10 w-10 items-center justify-center rounded-full border border-black/[0.06] bg-white text-black/70 shadow-sm dark:border-white/10 dark:bg-white/[0.04] dark:text-white/70">
            <i class='bx bx-menu-alt-left text-xl'></i>
        </button>
        <div class="flex flex-col">
            <span class="text-[8px] md:text-[9px] uppercase tracking-[0.35em] text-accent font-bold mb-[-2px]">Staff portal</span>
            <h1 class="text-base md:text-xl font-display tracking-wide text-black dark:text-white uppercase">
                Staff <span class="text-black/40 dark:text-white/40">Terminal</span>
            </h1>
        </div>
    </div>

    <div class="flex items-center gap-3 md:gap-4">
        <?php include __DIR__ . '/../../client/partials/notif_bell.php'; ?>
        <?php include __DIR__ . '/profile_chip.php'; ?>
    </div>
</header>
