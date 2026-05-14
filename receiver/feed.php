<?php
// ============================================
//  DASTARKHWAN - Receiver Food Feed
//  File: receiver/feed.php
//  Shows available food listings for verified
//  receivers. Unverified receivers see a
//  "Pending Approval" message.
// ============================================
session_start();
require_once '../includes/db_connect.php';

// ---------- Access Control ----------
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'receiver') {
    header('Location: /dastarkhwan/auth/login.php');
    exit;
}

// Refresh verification status and receiver_type from DB (in case admin just approved)
$stmt = mysqli_prepare($conn, "SELECT is_verified, receiver_type FROM users WHERE id = ?");
mysqli_stmt_bind_param($stmt, 'i', $_SESSION['user_id']);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$user_row = mysqli_fetch_assoc($result);
$_SESSION['is_verified'] = $user_row['is_verified'];
$receiver_type = $user_row['receiver_type'] ?? 'ngo';
mysqli_stmt_close($stmt);

$is_verified = $_SESSION['is_verified'];

// ---------- For individuals, count active claims ----------
$active_claims = 0;
$claim_limit   = ($receiver_type === 'individual') ? 2 : PHP_INT_MAX;

if ($is_verified == 1 && $receiver_type === 'individual') {
    $stmt = mysqli_prepare($conn,
        "SELECT COUNT(*) AS cnt FROM food_listings
         WHERE claimed_by = ? AND status IN ('claimed', 'picked_up')"
    );
    mysqli_stmt_bind_param($stmt, 'i', $_SESSION['user_id']);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $active_claims = mysqli_fetch_assoc($result)['cnt'];
    mysqli_stmt_close($stmt);
}

// ---------- Fetch available listings (only if verified) ----------
$listings = null;
if ($is_verified == 1) {
    $listings = mysqli_query($conn,
        "SELECT fl.*, u.name AS donor_name, u.phone AS donor_phone
         FROM food_listings fl
         JOIN users u ON fl.donor_id = u.id
         WHERE fl.status = 'available' AND fl.expiry_time > NOW()
         ORDER BY fl.expiry_time ASC"
    );
}

// ---------- Fetch this receiver's claimed / active listings ----------
$my_claims = null;
if ($is_verified == 1) {
    $stmt = mysqli_prepare($conn,
        "SELECT fl.*, u.name AS donor_name
         FROM food_listings fl
         JOIN users u ON fl.donor_id = u.id
         WHERE fl.claimed_by = ?
         ORDER BY fl.id DESC"
    );
    mysqli_stmt_bind_param($stmt, 'i', $_SESSION['user_id']);
    mysqli_stmt_execute($stmt);
    $my_claims = mysqli_stmt_get_result($stmt);
}

include '../includes/header.php';
?>

<!-- ===== PAGE HEADER ===== -->
<div class="dtk-page-header">
    <div class="container">
        <div class="d-flex justify-content-between align-items-center flex-wrap">
            <div>
                <h2><i class="bi bi-grid me-2"></i>Food Feed</h2>
                <p class="mb-0 small" style="opacity:0.85;">
                    <?php echo $is_verified ? 'Browse and claim available surplus food' : 'Your account is pending verification'; ?>
                </p>
            </div>
            <?php if ($is_verified && $receiver_type === 'individual'): ?>
                <span class="badge bg-light text-dark px-3 py-2" style="font-size:0.85rem;">
                    <i class="bi bi-info-circle me-1"></i>
                    Claims: <?php echo $active_claims; ?> / <?php echo $claim_limit; ?>
                </span>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="container mb-5">

<?php if ($is_verified == 0): ?>
    <!-- ===== NOT VERIFIED ===== -->
    <div class="dtk-card text-center py-5">
        <div style="font-size:4rem;">⏳</div>
        <h4 class="mt-3" style="color:var(--dtk-orange);">Pending Admin Approval</h4>
        <p class="text-muted" style="max-width:450px; margin:0 auto;">
            Your account is being verified by our admin team. They will review
            your submitted documents and approve your access.
        </p>
        <p class="text-muted small mt-3">
            <i class="bi bi-info-circle me-1"></i>
            This usually takes less than 24 hours. Please check back soon.
        </p>
    </div>

<?php else: ?>

    <!-- Flash messages -->
    <?php if (isset($_SESSION['flash_success'])): ?>
        <div class="alert alert-success dtk-alert auto-dismiss">
            <i class="bi bi-check-circle-fill me-2"></i>
            <?php echo $_SESSION['flash_success']; unset($_SESSION['flash_success']); ?>
        </div>
    <?php endif; ?>

    <?php if (isset($_SESSION['flash_error'])): ?>
        <div class="alert alert-danger dtk-alert auto-dismiss">
            <i class="bi bi-exclamation-triangle-fill me-2"></i>
            <?php echo $_SESSION['flash_error']; unset($_SESSION['flash_error']); ?>
        </div>
    <?php endif; ?>

    <!-- ===== MY CLAIMS ===== -->
    <?php if ($my_claims && mysqli_num_rows($my_claims) > 0): ?>
        <h4 class="mb-3"><i class="bi bi-bookmark-check me-2"></i>My Claims</h4>
        <div class="row g-3 mb-5">
            <?php while ($claim = mysqli_fetch_assoc($my_claims)): ?>
                <div class="col-md-6 col-lg-4">
                    <div class="food-card h-100" style="border-left-color: var(--dtk-orange);">
                        <div class="food-title"><?php echo htmlspecialchars($claim['title']); ?></div>
                        <div class="food-meta mt-1">
                            <i class="bi bi-person me-1"></i><?php echo htmlspecialchars($claim['donor_name']); ?>
                            &nbsp;·&nbsp;
                            <i class="bi bi-box me-1"></i><?php echo $claim['quantity']; ?> servings
                        </div>
                        <div class="mt-2">
                            <span class="status-badge badge-<?php echo $claim['status']; ?>">
                                <?php echo ucfirst(str_replace('_', ' ', $claim['status'])); ?>
                            </span>
                        </div>

                        <?php if ($claim['status'] === 'claimed'): ?>
                            <div class="mt-2 p-2 text-center" style="background:var(--dtk-cream); border-radius:8px;">
                                <small class="text-muted d-block">Your OTP for Pickup:</small>
                                <strong style="font-size:1.5rem; color:var(--dtk-green); letter-spacing:4px;">
                                    <?php echo $claim['otp_code']; ?>
                                </strong>
                                <small class="text-muted d-block mt-1">
                                    Show this code to the donor at pickup
                                </small>
                            </div>
                        <?php endif; ?>

                        <?php if ($claim['status'] === 'picked_up'): ?>
                            <div class="mt-2">
                                <a href="upload_proof.php?id=<?php echo $claim['id']; ?>"
                                   class="btn btn-sm dtk-btn-primary w-100">
                                    <i class="bi bi-camera me-1"></i>Upload Delivery Proof
                                </a>
                            </div>
                        <?php endif; ?>

                        <?php if ($claim['status'] === 'delivered' && $claim['proof_image']): ?>
                            <div class="mt-2">
                                <a href="/dastarkhwan/assets/uploads/<?php echo htmlspecialchars($claim['proof_image']); ?>"
                                   target="_blank" class="btn btn-sm btn-outline-secondary w-100">
                                    <i class="bi bi-image me-1"></i>View Proof Photo
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endwhile; ?>
        </div>
    <?php endif; ?>

    <!-- ===== AVAILABLE FOOD GRID ===== -->
    <h4 class="mb-3"><i class="bi bi-search me-2"></i>Available Food Listings</h4>

    <?php if ($listings && mysqli_num_rows($listings) > 0): ?>
        <div class="row g-3">
            <?php while ($food = mysqli_fetch_assoc($listings)): ?>
                <div class="col-md-6 col-lg-4">
                    <div class="food-card h-100">
                        <div class="food-title"><?php echo htmlspecialchars($food['title']); ?></div>
                        <div class="food-meta mt-1">
                            <i class="bi bi-person me-1"></i><?php echo htmlspecialchars($food['donor_name']); ?>
                        </div>
                        <div class="food-meta">
                            <i class="bi bi-box me-1"></i><?php echo $food['quantity']; ?> servings
                            &nbsp;·&nbsp;
                            <i class="bi bi-geo-alt me-1"></i><?php echo htmlspecialchars($food['location']); ?>
                        </div>
                        <div class="food-meta">
                            <i class="bi bi-clock me-1"></i>Expires:
                            <?php echo date('d M, h:i A', strtotime($food['expiry_time'])); ?>
                        </div>
                        <div class="food-meta">
                            <i class="bi bi-telephone me-1"></i><?php echo htmlspecialchars($food['donor_phone']); ?>
                        </div>

                        <div class="mt-3">
                            <a href="claim_food.php?id=<?php echo $food['id']; ?>"
                               class="btn dtk-btn-green w-100"
                               onclick="return confirmClaim('<?php echo htmlspecialchars(addslashes($food['title'])); ?>')">
                                <i class="bi bi-hand-index me-1"></i>Claim This Food
                            </a>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
        </div>
    <?php else: ?>
        <div class="dtk-card text-center py-5">
            <div style="font-size:3rem;">📭</div>
            <h5 class="mt-2">No Food Available Right Now</h5>
            <p class="text-muted">New listings appear here when donors post surplus food. Check back soon!</p>
        </div>
    <?php endif; ?>

<?php endif; ?>

</div>

<?php include '../includes/footer.php'; ?>
