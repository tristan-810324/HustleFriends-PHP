<?php
// Recent bookings card for the dashboard. Expects $recent_hustles (array of appointment rows).
$status_styles = [
    'Completed' => 'bg-sky-500/10 text-sky-700 dark:text-sky-300',
    'Approved'  => 'bg-emerald-500/10 text-emerald-700 dark:text-emerald-300',
    'Pending'   => 'bg-amber-500/10 text-amber-700 dark:text-amber-300',
];
$status_text = [
    'Completed' => 'Completed',
    'Approved'  => 'Confirmed',
    'Pending'   => 'Waiting for approval',
];
?>
<section class="animate-fade-in-up overflow-hidden rounded-[1.75rem] border border-black/[0.06] bg-[#FFFDF8] shadow-[0_1px_2px_rgba(0,0,0,0.04),0_12px_32px_-20px_rgba(0,0,0,0.18)] dark:border-white/[0.07] dark:bg-[#111111] dark:shadow-none"
         aria-labelledby="recent-bookings-title">

    <header class="flex items-center justify-between gap-4 px-5 pb-4 pt-6 sm:px-7">
        <div>
            <p class="text-[10px] font-bold uppercase tracking-[0.25em] text-black/40 dark:text-white/40">Your visits</p>
            <h2 id="recent-bookings-title" class="mt-1 font-display text-2xl uppercase tracking-tight text-black dark:text-white sm:text-3xl">Recent bookings</h2>
        </div>
        <a href="client_bookinghistory.php"
           class="inline-flex shrink-0 items-center gap-1.5 rounded-full border border-black/10 px-4 py-2 text-[11px] font-semibold text-black/70 transition hover:border-accent/50 hover:text-accent dark:border-white/10 dark:text-white/70">
            View all <i class='bx bx-right-arrow-alt text-base'></i>
        </a>
    </header>

    <?php if (empty($recent_hustles)): ?>
    <!-- Empty state -->
    <div class="flex flex-col items-center px-6 pb-10 pt-4 text-center">
        <div class="flex h-14 w-14 items-center justify-center rounded-2xl bg-black/[0.04] text-black/35 dark:bg-white/[0.05] dark:text-white/35">
            <i class='bx bx-calendar-plus text-2xl'></i>
        </div>
        <p class="mt-4 text-sm font-semibold text-black dark:text-white">No bookings yet</p>
        <p class="mt-1 max-w-xs text-xs leading-relaxed text-black/50 dark:text-white/50">Your appointments will show up here after you book your first cut.</p>
        <a href="client_appointments.php"
           class="mt-5 inline-flex items-center gap-2 rounded-full bg-black px-5 py-2.5 text-[11px] font-bold uppercase tracking-[0.16em] text-white transition hover:bg-accent hover:text-black dark:bg-accent dark:text-black dark:hover:bg-white">
            <i class='bx bx-plus text-base'></i> Book an appointment
        </a>
    </div>

    <?php else: ?>
    <ul class="divide-y divide-black/[0.05] border-t border-black/[0.05] dark:divide-white/[0.05] dark:border-white/[0.05]">
        <?php foreach ($recent_hustles as $hustle):
            $is_vip    = strpos(strtolower($hustle['payment_status']), 'vip') !== false;
            $status    = $hustle['status'];
            $pill_cls  = $status_styles[$status] ?? 'bg-rose-500/10 text-rose-700 dark:text-rose-300';
            $pill_text = $status_text[$status] ?? $status;
        ?>
        <li class="group flex items-center gap-4 px-5 py-4 transition hover:bg-black/[0.02] sm:px-7 dark:hover:bg-white/[0.02]">

            <!-- Service icon -->
            <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-black/[0.04] text-black/55 transition group-hover:bg-accent/15 group-hover:text-accent dark:bg-white/[0.05] dark:text-white/55">
                <i class='bx bx-cut text-lg'></i>
            </div>

            <!-- Details -->
            <div class="min-w-0 flex-1">
                <p class="truncate text-sm font-semibold text-black dark:text-white"><?php echo htmlspecialchars($hustle['service']); ?></p>
                <p class="mt-0.5 text-[12px] text-black/50 dark:text-white/50">
                    <?php echo htmlspecialchars($hustle['short_date']); ?> &middot; <?php echo htmlspecialchars($hustle['apt_time']); ?>
                </p>
                <!-- Mobile only: status and plan under the details -->
                <div class="mt-2 flex flex-wrap items-center gap-2 sm:hidden">
                    <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[10px] font-semibold <?php echo $pill_cls; ?>">
                        <span class="h-1.5 w-1.5 rounded-full bg-current"></span><?php echo htmlspecialchars($pill_text); ?>
                    </span>
                    <?php if ($is_vip): ?>
                    <span class="rounded-full bg-accent/10 px-2.5 py-1 text-[10px] font-semibold text-accent">VIP plan</span>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Desktop: status and plan on the right -->
            <div class="hidden shrink-0 flex-col items-end gap-2 sm:flex">
                <span class="inline-flex items-center gap-1.5 rounded-full px-3 py-1.5 text-[11px] font-semibold <?php echo $pill_cls; ?>">
                    <span class="h-1.5 w-1.5 rounded-full bg-current"></span><?php echo htmlspecialchars($pill_text); ?>
                </span>
                <?php if ($is_vip): ?>
                <span class="text-[11px] font-semibold text-accent">VIP plan</span>
                <?php else: ?>
                <span class="text-[11px] text-black/40 dark:text-white/40">Standard</span>
                <?php endif; ?>
            </div>
        </li>
        <?php endforeach; ?>
    </ul>
    <?php endif; ?>
</section>
