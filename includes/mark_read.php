<?php
// ============================================
//  DASTARKHWAN - Mark Notifications Read
//  File: includes/mark_read.php
//  Called via fetch() from header.php JS.
//  POST body options:
//    id=123      → mark single notification read
//    all=1       → mark all notifications read
// ============================================
session_start();
require_once __DIR__ . '/db_connect.php';
require_once __DIR__ . '/notifications_helper.php';

// Must be logged in
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    exit;
}

$user_id = $_SESSION['user_id'];

if (isset($_POST['all'])) {
    // Mark every notification for this user as read
    mark_all_read($conn, $user_id);
} elseif (isset($_POST['id'])) {
    // Mark a single notification as read
    $notif_id = intval($_POST['id']);
    if ($notif_id > 0) {
        mark_notification_read($conn, $notif_id, $user_id);
    }
}

http_response_code(200);
exit;
?>