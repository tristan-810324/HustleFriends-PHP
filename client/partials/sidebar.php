<?php
// Shared sidebar for all client pages.
// The active link is detected from the current file name, so no per-page setup is needed.
$current_file = basename($_SERVER['PHP_SELF']);
$client_name  = $_SESSION['username'] ?? 'Member';
$client_initial = strtoupper(substr($client_name, 0, 1));

$side_sections = [
    'Menu' => [
        ['client_dashboard.php',      'bx-grid-alt',       'Overview'],
        ['client_appointments.php',   'bx-cut',            'Appointments'],
        ['client_bookinghistory.php', 'bx-calendar-check', 'Booking History'],
        ['client_notif.php',          'bx-bell',           'Notifications'],
    ],
    'Money & Perks' => [
        ['client_transactions.php',   'bx-transfer-alt',   'Transactions'],
        ['client_lookbook.php',       'bx-images',         'Lookbook'],
    ],
    'Account' => [
        ['client_setting.php',        'bx-cog',            'Settings'],
    ],
];
?>
<aside id="sidebar" class="fixed inset-y-0 left-0 z-50 flex w-72 -translate-x-full transform flex-col border-r border-black/[0.06] bg-[#FBF8F1] transition-transform duration-300 dark:border-white/[0.06] dark:bg-[#0D0D0D] lg:relative lg:translate-x-0 shrink-0">

    <!-- Brand -->
    <div class="flex shrink-0 items-center justify-between px-6 pb-3 pt-7">
        <img src="../public/assets/img/HustleLogoBlack.png" alt="Hustle Friends" class="h-14 w-auto dark:invert">
        <button type="button" onclick="toggleSidebar()" aria-label="Close menu"
                class="flex h-9 w-9 items-center justify-center rounded-full text-black/50 transition hover:bg-black/5 dark:text-white/50 dark:hover:bg-white/5 lg:hidden">
            <i class='bx bx-x text-xl'></i>
        </button>
    </div>

    <!-- Navigation -->
    <nav class="flex-1 overflow-y-auto px-4 pb-4" aria-label="Main navigation">
        <?php foreach ($side_sections as $section_title => $links): ?>
        <p class="mb-1.5 mt-5 px-3 text-[10px] font-bold uppercase tracking-[0.22em] text-black/35 first:mt-2 dark:text-white/35"><?php echo $section_title; ?></p>
        <ul class="space-y-1">
            <?php foreach ($links as [$href, $icon, $label]):
                $is_active = ($href === $current_file);
            ?>
            <li>
                <a href="<?php echo $href; ?>"
                   class="group flex items-center gap-3 rounded-2xl px-2.5 py-2 text-[13px] font-medium transition-all duration-200
                          <?php echo $is_active
                              ? 'bg-gradient-to-r from-accent/25 via-accent/10 to-transparent text-black ring-1 ring-accent/30 shadow-[0_10px_24px_-14px_rgba(198,166,100,0.75)] dark:from-accent/20 dark:text-white'
                              : 'text-black/60 hover:bg-black/[0.035] hover:text-black dark:text-white/55 dark:hover:bg-white/[0.04] dark:hover:text-white'; ?>"
                   <?php echo $is_active ? 'aria-current="page"' : ''; ?>>
                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl transition-colors duration-200
                                 <?php echo $is_active
                                     ? 'bg-accent text-black shadow-[0_6px_14px_-6px_rgba(198,166,100,0.9)]'
                                     : 'bg-black/[0.04] text-black/50 group-hover:text-black/70 dark:bg-white/[0.05] dark:text-white/45'; ?>">
                        <i class='bx <?php echo $icon; ?> text-[18px]'></i>
                    </span>
                    <span class="truncate"><?php echo $label; ?></span>
                    <?php if ($is_active): ?>
                    <span class="ml-auto h-1.5 w-1.5 rounded-full bg-accent" aria-hidden="true"></span>
                    <?php endif; ?>
                </a>
            </li>
            <?php endforeach; ?>
        </ul>
        <?php endforeach; ?>
    </nav>

    <!-- Account footer -->
    <div class="shrink-0 border-t border-black/[0.06] p-4 dark:border-white/[0.06]">
        <a href="../auth/logout.php"
           class="group flex items-center justify-center gap-2 rounded-2xl border border-red-500/15 px-4 py-2.5 text-[12px] font-semibold text-red-600 transition hover:bg-red-500/[0.06] dark:text-red-400">
            <i class='bx bx-log-out text-base transition-transform group-hover:-translate-x-0.5'></i>
            Sign out
        </a>
    </div>
</aside>
