<?php
// ============================================
//  DASTARKHWAN - Verify OTP (Donor Side)
//  File: donor/verify_otp.php
//  The donor enters the 4-digit OTP given by
//  the NGO at pickup to confirm handover.
// ============================================
session_start();
require_once '../includes/db_connect.php';
require_once '../includes/notifications_helper.php';

// ---------- Access Control ----------
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'donor') {
    header('Location: /dastarkhwan/auth/login.php');
    exit;
}

$donor_id   = $_SESSION['user_id'];
$listing_id = intval($_GET['id'] ?? 0);
$errors     = [];
$success    = '';

// ---------- Verify the listing belongs to this donor and is 'claimed' ----------
$listing = null;
if ($listing_id > 0) {
    $stmt = mysqli_prepare($conn,
        "SELECT fl.*, u.name AS receiver_name, u.id AS receiver_id
         FROM food_listings fl
         LEFT JOIN users u ON fl.claimed_by = u.id
         WHERE fl.id = ? AND fl.donor_id = ? AND fl.status = 'claimed'"
    );
    mysqli_stmt_bind_param($stmt, 'ii', $listing_id, $donor_id);
    mysqli_stmt_execute($stmt);
    $result  = mysqli_stmt_get_result($stmt);
    $listing = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);
}

if (!$listing) {
    $_SESSION['flash_error'] = 'Listing not found or not in claimed status.';
    header('Location: dashboard.php');
    exit;
}

// ---------- Handle OTP submission ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $entered_otp = intval($_POST['otp'] ?? 0);

    if ($entered_otp < 1000 || $entered_otp > 9999) {
        $errors[] = 'Please enter a valid 4-digit OTP.';
    } elseif ($entered_otp !== intval($listing['otp_code'])) {
        $errors[] = 'Incorrect OTP. Please ask the NGO representative for the correct code.';
    } else {
        // OTP matches — update status to 'picked_up'
        $stmt = mysqli_prepare($conn,
            "UPDATE food_listings SET status = 'picked_up' WHERE id = ? AND donor_id = ?"
        );
        mysqli_stmt_bind_param($stmt, 'ii', $listing_id, $donor_id);

        if (mysqli_stmt_execute($stmt)) {

            // ===== NOTIFICATIONS =====
            // Notify the receiver to upload delivery proof
            if (!empty($listing['receiver_id'])) {
                create_notification(
                    $conn,
                    $listing['receiver_id'],
                    "Pickup of \"{$listing['title']}\" confirmed by the donor! Please upload your delivery proof photo to complete the process.",
                    '✅',
                    '/dastarkhwan/receiver/feed.php'
                );
            }
            // =========================

            $success = 'OTP verified! Food has been marked as "Picked Up". The NGO will upload delivery proof.';
        } else {
            $errors[] = 'Failed to update status. Please try again.';
        }
        mysqli_stmt_close($stmt);
    }
}

include '../includes/header.php';
?>

<!-- ===== PAGE HEADER ===== -->
<div class="dtk-page-header">
    <div class="container">
        <h2><i class="bi bi-shield-check me-2"></i>Verify Pickup OTP</h2>
        <p class="mb-0 small" style="opacity:0.85;">
            Enter the 4-digit code provided by the NGO to confirm the food handover
        </p>
    </div>
</div>

<div class="container mb-5">
    <div class="row justify-content-center">
        <div class="col-lg-5">
            <div class="dtk-form-card" style="max-width:100%;">

                <!-- Listing Details -->
                <div class="text-center mb-4">
                    <div style="font-size:2.5rem;">🔑</div>
                    <h5 class="mt-2" style="color:var(--dtk-green);">
                        <?php echo htmlspecialchars($listing['title']); ?>
                    </h5>
                    <p class="text-muted small mb-0">
                        Claimed by: <strong><?php echo htmlspecialchars($listing['receiver_name'] ?? 'Unknown'); ?></strong>
                    </p>
                </div>

                <!-- Success -->
                <?php if ($success): ?>
                    <div class="alert alert-success dtk-alert">
                        <i class="bi bi-check-circle-fill me-2"></i><?php echo $success; ?>
                        <div class="mt-2">
                            <a href="dashboard.php" class="btn btn-sm dtk-btn-green">
                                <i class="bi bi-grid me-1"></i>Back to Dashboard
                            </a>
                        </div>
                    </div>
                <?php else: ?>

                    <!-- Errors -->
                    <?php if (!empty($errors)): ?>
                        <div class="alert alert-danger dtk-alert auto-dismiss">
                            <i class="bi bi-exclamation-triangle-fill me-2"></i>
                            <?php echo implode('<br>', $errors); ?>
                        </div>
                    <?php endif; ?>

                    <!-- OTP Form -->
                    <form method="POST" action="">
                        <div class="mb-4">
                            <label for="otp" class="form-label text-center d-block">
                                Enter 4-Digit OTP
                            </label>
                            <input type="text" class="form-control otp-input" id="otp" name="otp"
                                   maxlength="4" placeholder="● ● ● ●"
                                   oninput="otpNumbersOnly(this)" required autofocus>
                        </div>

                        <button type="submit" class="dtk-btn-green w-100 py-2" style="font-size:1rem;">
                            <i class="bi bi-shield-check me-2"></i>Verify OTP
                        </button>
                    </form>

                    <p class="text-muted small text-center mt-3">
                        <i class="bi bi-info-circle me-1"></i>
                        Ask the NGO representative to show you their OTP.
                    </p>

                <?php endif; ?>

                <div class="mt-3 text-center">
                    <a href="dashboard.php" class="text-muted small">
                        <i class="bi bi-arrow-left me-1"></i>Back to Dashboard
                    </a>
                </div>

            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>