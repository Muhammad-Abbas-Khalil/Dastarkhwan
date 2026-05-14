<?php
// ============================================
//  DASTARKHWAN - Notification Helper Functions
//  File: includes/notifications_helper.php
//  Include this file wherever notifications
//  need to be created or read.
// ============================================

/**
 * Create a notification for a user.
 *
 * @param mysqli $conn   Database connection
 * @param int    $user_id  Target user ID
 * @param string $message  Notification message
 * @param string $icon     Emoji icon (default 🔔)
 * @param string $link     Optional URL to link to
 */
function create_notification($conn, $user_id, $message, $icon = '🔔', $link = null) {
    $stmt = mysqli_prepare($conn,
        "INSERT INTO notifications (user_id, message, icon, link) VALUES (?, ?, ?, ?)"
    );
    mysqli_stmt_bind_param($stmt, 'isss', $user_id, $message, $icon, $link);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
}

/**
 * Notify ALL admin users.
 */
function notify_admins($conn, $message, $icon = '🔔', $link = null) {
    $result = mysqli_query($conn, "SELECT id FROM users WHERE role = 'admin'");
    while ($admin = mysqli_fetch_assoc($result)) {
        create_notification($conn, $admin['id'], $message, $icon, $link);
    }
}

/**
 * Get unread notification count for a user.
 */
function get_unread_count($conn, $user_id) {
    $stmt = mysqli_prepare($conn,
        "SELECT COUNT(*) AS cnt FROM notifications WHERE user_id = ? AND is_read = 0"
    );
    mysqli_stmt_bind_param($stmt, 'i', $user_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $count  = mysqli_fetch_assoc($result)['cnt'];
    mysqli_stmt_close($stmt);
    return $count;
}

/**
 * Get recent notifications for a user (for the dropdown).
 */
function get_recent_notifications($conn, $user_id, $limit = 5) {
    $stmt = mysqli_prepare($conn,
        "SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT ?"
    );
    mysqli_stmt_bind_param($stmt, 'ii', $user_id, $limit);
    mysqli_stmt_execute($stmt);
    return mysqli_stmt_get_result($stmt);
}

/**
 * Mark a single notification as read.
 */
function mark_notification_read($conn, $notif_id, $user_id) {
    $stmt = mysqli_prepare($conn,
        "UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?"
    );
    mysqli_stmt_bind_param($stmt, 'ii', $notif_id, $user_id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
}

/**
 * Mark ALL notifications as read for a user.
 */
function mark_all_read($conn, $user_id) {
    $stmt = mysqli_prepare($conn,
        "UPDATE notifications SET is_read = 1 WHERE user_id = ? AND is_read = 0"
    );
    mysqli_stmt_bind_param($stmt, 'i', $user_id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
}

/**
 * Get time-ago string (e.g. "2 min ago", "1 hour ago").
 */
function time_ago($datetime) {
    $now  = new DateTime();
    $then = new DateTime($datetime);
    $diff = $now->diff($then);

    if ($diff->y > 0) return $diff->y . ' year' . ($diff->y > 1 ? 's' : '') . ' ago';
    if ($diff->m > 0) return $diff->m . ' month' . ($diff->m > 1 ? 's' : '') . ' ago';
    if ($diff->d > 0) return $diff->d . ' day' . ($diff->d > 1 ? 's' : '') . ' ago';
    if ($diff->h > 0) return $diff->h . ' hr' . ($diff->h > 1 ? 's' : '') . ' ago';
    if ($diff->i > 0) return $diff->i . ' min' . ($diff->i > 1 ? 's' : '') . ' ago';
    return 'Just now';
}
?>
