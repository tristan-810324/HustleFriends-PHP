<?php
// Loads the notification list and unread count for the top bar bell (staff).
if (!isset($user_id)) { $user_id = $_SESSION["user_id"]; }
// ================= FETCH ALL NOTIFICATIONS FOR BELL =================
$all_notifications = [];
$total_unread = 0;

$notif_query = $conn->prepare("SELECT id, type, title, message, is_read, DATE_FORMAT(created_at, '%b %d, %Y') as notif_date, DATE_FORMAT(created_at, '%h:%i %p') as notif_time, DATE_FORMAT(created_at, '%b %d, %Y • %h:%i %p') as time_ago FROM notifications WHERE user_id = ? AND is_hidden = 0 ORDER BY created_at DESC LIMIT 50");

if ($notif_query) {
    $notif_query->bind_param("i", $user_id);
    $notif_query->execute();
    $result = $notif_query->get_result();

    while ($row = $result->fetch_assoc()) {
        $icon = "bx-bell";
        $icon_bg = "bg-black/10 text-black dark:bg-white/10 dark:text-white";
        $icon_color = "text-black/60 dark:text-white/60";

        $type = strtolower($row['type']);
        if (strpos($type, 'sales') !== false || strpos($type, 'booking') !== false || strpos($type, 'order') !== false) {
            $icon = "bx-shopping-bag";
            $icon_bg = "bg-green-500/10";
            $icon_color = "text-green-500";
        } elseif (strpos($type, 'membership') !== false || strpos($type, 'vip') !== false) {
            $icon = "bx-crown";
            $icon_bg = "bg-accent/10";
            $icon_color = "text-accent";
        }

        $is_unread = ($row['is_read'] == 0);
        if ($is_unread) $total_unread++;

        $all_notifications[] = [
            "id" => $row['id'],
            "icon" => $icon,
            "icon_bg" => $icon_bg,
            "icon_color" => $icon_color,
            "title" => $row['title'],
            "message" => $row['message'],
            "time_ago" => $row['time_ago'],
            "is_unread" => $is_unread
        ];
    }
    $notif_query->close();
}

$notif_bell = array_slice($all_notifications, 0, 5);
$unread_count = $total_unread;
?>
