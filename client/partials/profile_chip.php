<?php
// Member chip in the top bar, next to the notification bell.
// Click it to open a small menu: Profile, Settings, and Sign out.
$chip_name    = $_SESSION['username'] ?? 'Member';
$chip_initial = strtoupper(substr($chip_name, 0, 1));
?>
<div id="profileContainer" class="static order-last sm:relative">
    <button type="button" id="profileBtn" onclick="toggleProfileMenu(event)" aria-haspopup="menu" aria-expanded="false" aria-label="Open account menu"
            class="group flex h-11 items-center gap-2.5 rounded-full border border-black/[0.06] bg-[#FFFCF5] py-1 pl-1 pr-2 shadow-[0_1px_2px_rgba(0,0,0,0.04),0_8px_20px_-14px_rgba(198,166,100,0.5)] transition-all duration-200 hover:-translate-y-px hover:border-accent/40 hover:shadow-[0_10px_24px_-14px_rgba(198,166,100,0.65)] sm:pr-3.5 dark:border-white/10 dark:bg-white/[0.04]">
        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-gradient-to-br from-[#2A2622] to-black font-display text-lg text-accent ring-2 ring-accent/40 ring-offset-2 ring-offset-[#FFFCF5] dark:ring-offset-[#0D0D0D]">
            <?php echo htmlspecialchars($chip_initial); ?>
        </span>
        <span class="hidden min-w-0 flex-col text-left leading-tight sm:flex">
            <span class="max-w-[9rem] truncate text-[13px] font-bold tracking-tight text-black dark:text-white"><?php echo htmlspecialchars($chip_name); ?></span>
            <span class="mt-0.5 flex items-center gap-1 text-[10px] font-semibold uppercase tracking-[0.12em] text-accent">
                <span class="h-1 w-1 rounded-full bg-accent"></span>Member
            </span>
        </span>
        <i class='bx bx-chevron-down hidden text-lg text-accent/70 transition-transform duration-200 group-hover:translate-y-0.5 sm:block'></i>
    </button>

    <div id="profileMenu" role="menu"
         class="invisible absolute right-4 top-full z-50 mt-3 w-64 max-w-[calc(100vw-2rem)] origin-top-right sm:right-0 scale-95 overflow-hidden rounded-2xl border border-black/[0.06] bg-[#FFFCF5] p-2 opacity-0 shadow-[0_20px_50px_-20px_rgba(0,0,0,0.25)] transition-all duration-200 dark:border-white/10 dark:bg-[#141414]">

        <div class="mb-1 px-3 pb-3 pt-2">
            <p class="truncate text-sm font-semibold text-black dark:text-white"><?php echo htmlspecialchars($chip_name); ?></p>
            <p class="text-[11px] text-black/45 dark:text-white/40">Member account</p>
        </div>

        <a href="client_profile.php" role="menuitem"
           class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-[13px] font-medium text-black/75 transition hover:bg-black/[0.04] hover:text-black dark:text-white/75 dark:hover:bg-white/[0.05] dark:hover:text-white">
            <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-black/[0.04] dark:bg-white/[0.05]"><i class='bx bx-user text-base'></i></span>
            My profile
        </a>
        <a href="client_setting.php" role="menuitem"
           class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-[13px] font-medium text-black/75 transition hover:bg-black/[0.04] hover:text-black dark:text-white/75 dark:hover:bg-white/[0.05] dark:hover:text-white">
            <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-black/[0.04] dark:bg-white/[0.05]"><i class='bx bx-cog text-base'></i></span>
            Settings
        </a>

        <div class="my-2 h-px bg-black/[0.06] dark:bg-white/[0.06]"></div>

        <a href="../auth/logout.php" role="menuitem"
           class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-[13px] font-semibold text-red-600 transition hover:bg-red-500/[0.06] dark:text-red-400">
            <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-red-500/10"><i class='bx bx-log-out text-base'></i></span>
            Sign out
        </a>
    </div>
</div>

<script>
    // Profile menu: open/close, close on outside click or Escape
    (function () {
        var btn = document.getElementById('profileBtn');
        var menu = document.getElementById('profileMenu');
        if (!btn || !menu) return;

        function setOpen(open) {
            menu.classList.toggle('invisible', !open);
            menu.classList.toggle('opacity-0', !open);
            menu.classList.toggle('scale-95', !open);
            menu.classList.toggle('scale-100', open);
            btn.setAttribute('aria-expanded', String(open));
        }

        window.toggleProfileMenu = function (event) {
            if (event) event.stopPropagation();
            setOpen(menu.classList.contains('invisible'));
        };

        document.addEventListener('click', function (event) {
            if (!document.getElementById('profileContainer').contains(event.target)) setOpen(false);
        });
        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') setOpen(false);
        });
    })();
</script>
