<?php
// Notification bell + dropdown for the client top bar.
// Uses $notif_bell (list) and $unread_count from the page. Element IDs and data attributes are
// kept so the existing JavaScript (toggleNotif, markItemAsRead, realtime badge updates) keeps working.
$notif_items  = $notif_bell ?? [];
$notif_unread = (int) ($unread_count ?? 0);
?>
<div id="notifBtnContainer" class="static sm:relative">

    <button type="button" onclick="toggleNotif()" aria-label="Open notifications" aria-haspopup="true"
            class="group relative flex h-11 w-11 items-center justify-center rounded-full border border-black/[0.06] bg-[#FFFCF5] text-black/65 shadow-sm transition hover:border-accent/40 hover:text-accent dark:border-white/10 dark:bg-white/[0.04] dark:text-white/65 dark:hover:text-accent">
        <i id="bellIcon" class='bx bx-bell text-xl <?php echo $notif_unread > 0 ? "animate-bell" : ""; ?>'></i>
        <span id="globalNotifBadge"
              class="<?php echo $notif_unread > 0 ? '' : 'hidden'; ?> absolute right-1 top-1 h-2.5 w-2.5 rounded-full border-2 border-white bg-accent dark:border-[#0A0A0A]"></span>
    </button>

    <div id="notifDropdown"
         class="hidden absolute inset-x-4 top-full z-50 mt-3 origin-top scale-95 overflow-hidden rounded-3xl border border-black/[0.06] bg-[#FFFCF5] opacity-0 shadow-[0_24px_60px_-20px_rgba(0,0,0,0.3)] transition-all duration-200 sm:inset-x-auto sm:right-0 sm:w-[24rem] sm:origin-top-right dark:border-white/10 dark:bg-[#141414]">

        <!-- Header -->
        <div class="flex items-center justify-between gap-3 border-b border-black/[0.06] px-5 py-4 dark:border-white/10">
            <div>
                <h4 class="font-display text-xl uppercase tracking-wide text-black dark:text-white">Notifications</h4>
                <p class="text-[11px] text-black/45 dark:text-white/40"><?php echo htmlspecialchars($notif_subtitle ?? 'Updates about your bookings and membership'); ?></p>
            </div>
            <span id="dropdownCountBadge"
                  class="shrink-0 rounded-full border border-accent/25 bg-accent/10 px-2.5 py-1 text-[10px] font-bold uppercase tracking-wider text-accent"><?php echo $notif_unread; ?> New</span>
        </div>

        <!-- List -->
        <div id="notifContainer" class="max-h-[60vh] divide-y divide-black/[0.05] overflow-y-auto sm:max-h-[340px] dark:divide-white/[0.05]">
            <?php if (empty($notif_items)): ?>
            <div id="emptyNotifState" class="flex flex-col items-center px-6 py-10 text-center">
                <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-black/[0.04] text-black/35 dark:bg-white/[0.05] dark:text-white/35">
                    <i class='bx bx-bell-off text-2xl'></i>
                </div>
                <p class="mt-3 text-sm font-semibold text-black dark:text-white">You're all caught up</p>
                <p class="mt-1 text-xs text-black/50 dark:text-white/50">New updates will appear here.</p>
            </div>
            <?php else: ?>
                <?php foreach ($notif_items as $notif):
                    $n_time  = $notif['time'] ?? ($notif['time_ago'] ?? '');
                    $n_color = $notif['icon_color'] ?? '';
                ?>
                <div data-id="<?php echo $notif['id']; ?>"
                     class="group/item relative flex items-start gap-3 px-5 py-4 transition hover:bg-black/[0.02] dark:hover:bg-white/[0.02] <?php echo !$notif['is_unread'] ? 'opacity-60' : ''; ?>">
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-2xl <?php echo $notif['icon_bg']; ?> <?php echo $n_color; ?>">
                        <i class='bx <?php echo $notif['icon']; ?> text-lg'></i>
                    </div>

                    <div class="min-w-0 flex-1">
                        <div class="flex items-center gap-2">
                            <p class="truncate text-[13px] font-semibold leading-tight text-black dark:text-white"><?php echo htmlspecialchars($notif['title']); ?></p>
                            <?php if ($notif['is_unread']): ?>
                            <span class="unread-dot h-1.5 w-1.5 shrink-0 rounded-full bg-accent"></span>
                            <?php endif; ?>
                        </div>
                        <p class="mt-1 line-clamp-2 break-words text-[12px] leading-relaxed text-black/60 dark:text-white/55"><?php echo htmlspecialchars($notif['message']); ?></p>
                        <p class="mt-2 flex items-center gap-1 text-[10px] font-semibold text-black/40 dark:text-white/40">
                            <i class='bx bx-time-five text-[12px]'></i> <?php echo htmlspecialchars($n_time); ?>
                        </p>
                    </div>

                    <?php if ($notif['is_unread']): ?>
                    <button type="button" onclick="markItemAsRead(event, this, <?php echo $notif['id']; ?>)" aria-label="Mark as read"
                            class="flex h-8 w-8 shrink-0 items-center justify-center self-center rounded-xl border border-black/[0.06] bg-black/[0.02] text-black/40 transition hover:border-green-500/30 hover:bg-green-500/10 hover:text-green-600 dark:border-white/10 dark:bg-white/[0.03] dark:text-white/40 dark:hover:text-green-400">
                        <i class='bx bx-check text-base'></i>
                    </button>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <!-- Footer -->
        <a href="<?php echo htmlspecialchars($notif_all_link ?? 'client_notif.php'); ?>"
           class="flex items-center justify-center gap-1.5 border-t border-black/[0.06] px-4 py-3.5 text-[12px] font-semibold text-black/60 transition hover:bg-accent/5 hover:text-accent dark:border-white/10 dark:text-white/60">
            View all notifications <i class='bx bx-right-arrow-alt text-base'></i>
        </a>
    </div>
</div>
