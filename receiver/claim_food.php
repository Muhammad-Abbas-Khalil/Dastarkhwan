<?php
// ============================================
//  DASTARKHWAN - Claim Food (Receiver)
//  File: receiver/claim_food.php
// ============================================
session_start();
require_once '../includes/db_connect.php';
require_once '../includes/notifications_helper.php';

// ---------- Access Control ----------
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'receiver') {
    header('Location: /dastarkhwan/auth/login.php');
    exit;
}

// Must be verified
if ($_SESSION['is_verified'] != 1) {
    header('Location: feed.php');
    exit;
}

$listing_id  = intval($_GET['id'] ?? 0);
$receiver_id = $_SESSION['user_id'];

if ($listing_id <= 0) {
    $_SESSION['flash_error'] = 'Invalid food listing.';
    header('Location: feed.php');
    exit;
}

// ---------- Check claim limit for individual receivers ----------
$stmt = mysqli_prepare($conn, "SELECT receiver_type FROM users WHERE id = ?");
mysqli_stmt_bind_param($stmt, 'i', $receiver_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$user   = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

if ($user && $user['receiver_type'] === 'individual') {
    $stmt = mysqli_prepare($conn,
        "SELECT COUNT(*) AS active_claims FROM food_listings
         WHERE claimed_by = ? AND status IN ('claimed', 'picked_up')"
    );
    mysqli_stmt_bind_param($stmt, 'i', $receiver_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $count  = mysqli_fetch_assoc($result)['active_claims'];
    mysqli_stmt_close($stmt);

    if ($count >= 2) {
        $_SESSION['flash_error'] = 'As an individual receiver, you can have at most <strong>2 active claims</strong> at a time. '
            . 'Please complete your current pickups before claiming more.';
        header('Location: feed.php');
        exit;
    }
}

// ---------- Verify listing is still available + fetch title & donor ----------
$stmt = mysqli_prepare($conn,
    "SELECT fl.id, fl.status, fl.title, fl.donor_id, u.name AS donor_name
     FROM food_listings fl
     JOIN users u ON fl.donor_id = u.id
     WHERE fl.id = ? AND fl.status = 'available'"
);
mysqli_stmt_bind_param($stmt, 'i', $listing_id);
mysqli_stmt_execute($stmt);
$result  = mysqli_stmt_get_result($stmt);
$listing = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

if (!$listing) {
    $_SESSION['flash_error'] = 'This food listing is no longer available.';
    header('Location: feed.php');
    exit;
}

// ---------- Generate 4-digit OTP ----------
$otp = rand(1000, 9999);

// ---------- Update listing ----------
$stmt = mysqli_prepare($conn,
    "UPDATE food_listings
     SET status = 'claimed', claimed_by = ?, otp_code = ?
     WHERE id = ? AND status = 'available'"
);
mysqli_stmt_bind_param($stmt, 'iii', $receiver_id, $otp, $listing_id);

if (mysqli_stmt_execute($stmt) && mysqli_stmt_affected_rows($stmt) > 0) {

    // ===== NOTIFICATIONS =====
    // 1. Notify the donor their food was claimed
    create_notification(
        $conn,
        $listing['donor_id'],
        "Your food listing \"{$listing['title']}\" has been claimed and is ready for pickup!",
        '🤝',
        '/dastarkhwan/donor/dashboard.php'
    );

    // 2. Notify all admins
    notify_admins(
        $conn,
        "Food listing \"{$listing['title']}\" was claimed by a receiver.",
        '📋',
        '/dastarkhwan/admin/dashboard.php'
    );
    // =========================

    $_SESSION['flash_success'] =
        'Food claimed successfully! Your pickup OTP is: <strong style="font-size:1.3rem; letter-spacing:3px;">'
        . $otp . '</strong><br><small>Show this code to the donor when you pick up the food.</small>';
} else {
    $_SESSION['flash_error'] = 'Could not claim this listing. It may have already been claimed by someone else.';
}
mysqli_stmt_close($stmt);

header('Location: feed.php');
exit;
?>