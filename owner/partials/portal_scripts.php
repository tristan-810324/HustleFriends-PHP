<?php
// Shared owner portal scripts: sidebar drawer, notification dropdown, unread badges, and mark-as-read.
// Included at the end of every owner page so these shared versions take over from older inline copies.
?>
<script>
    // Mobile sidebar drawer
    function toggleSidebar() {
        const sidebar = document.getElementById('sidebar');
        const isOpen = !sidebar.classList.contains('-translate-x-full');
        sidebar.classList.toggle('-translate-x-full', isOpen);
        // Some pages have their own #overlay (for modals); show it together with the sidebar overlay
        ['sidebarOverlay', 'overlay'].forEach((id) => {
            const el = document.getElementById(id);
            if (el) el.classList.toggle('hidden', isOpen);
        });
    }

    // Notification dropdown
    function setNotifOpen(open) {
        const notif = document.getElementById('notifDropdown');
        if (!notif) return;
        if (open) {
            notif.classList.remove('hidden');
            setTimeout(() => {
                notif.classList.remove('scale-95', 'opacity-0');
                notif.classList.add('scale-100', 'opacity-100');
            }, 10);
        } else {
            notif.classList.remove('scale-100', 'opacity-100');
            notif.classList.add('scale-95', 'opacity-0');
            setTimeout(() => notif.classList.add('hidden'), 200);
        }
    }

    function toggleNotif() {
        const notif = document.getElementById('notifDropdown');
        if (!notif) return;
        setNotifOpen(notif.classList.contains('hidden'));
    }

    function updateBadges(newCount) {
        const globalBadge = document.getElementById('globalNotifBadge');
        const textBadge = document.getElementById('dropdownCountBadge');
        const bellIcon = document.getElementById('bellIcon');
        if (!globalBadge || !textBadge || !bellIcon) return;

        if (newCount > 0) {
            globalBadge.classList.remove('hidden');
            textBadge.textContent = `${newCount} New`;
            textBadge.className = "shrink-0 rounded-full border border-accent/25 bg-accent/10 px-2.5 py-1 text-[10px] font-bold uppercase tracking-wider text-accent";
            bellIcon.classList.add('animate-bell');
        } else {
            globalBadge.classList.add('hidden');
            textBadge.textContent = "0 New";
            textBadge.className = "shrink-0 rounded-full border border-black/[0.06] bg-black/[0.04] px-2.5 py-1 text-[10px] font-bold uppercase tracking-wider text-black/40 dark:border-white/10 dark:bg-white/[0.05] dark:text-white/40";
            bellIcon.classList.remove('animate-bell');
        }
    }

    function markItemAsRead(event, buttonElement, id) {
        event.stopPropagation();
        const item = buttonElement.closest('.group\\/item');
        const unreadDot = item ? item.querySelector('.unread-dot') : null;

        if (unreadDot) {
            unreadDot.style.transition = 'all 0.3s cubic-bezier(0.4, 0, 0.2, 1)';
            unreadDot.style.opacity = '0';
            unreadDot.style.transform = 'scale(0)';
            setTimeout(() => unreadDot.remove(), 300);
        }

        buttonElement.innerHTML = "<i class='bx bx-check-double text-base'></i>";
        buttonElement.disabled = true;
        buttonElement.className = "flex h-8 w-8 shrink-0 items-center justify-center self-center rounded-xl border border-green-500/20 bg-green-500/10 text-green-600 dark:text-green-400";
        if (item) item.classList.add('opacity-60');

        const textBadge = document.getElementById('dropdownCountBadge');
        let currentCount = parseInt(textBadge ? textBadge.textContent : '0', 10) || 0;
        if (currentCount > 0) {
            updateBadges(currentCount - 1);
        }

        fetch('owner_notif.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: 'mark_read_id=' + id
        });
    }

    function checkNewNotificationsRealtime() {
        fetch('owner_notif.php?action=get_unread_count')
            .then(res => res.json())
            .then(data => {
                if (data && typeof data.unread_count !== 'undefined') {
                    updateBadges(data.unread_count);
                }
            })
            .catch(() => {});
    }
    setInterval(checkNewNotificationsRealtime, 10000);

    // Close the notification dropdown on outside click or Escape
    document.addEventListener('click', function (event) {
        const notifBtn = document.getElementById('notifBtnContainer');
        if (notifBtn && !notifBtn.contains(event.target)) setNotifOpen(false);
    });
    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') setNotifOpen(false);
    });
</script>
