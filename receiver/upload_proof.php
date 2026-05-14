<?php
// ============================================
//  DASTARKHWAN - Upload Delivery Proof
//  File: receiver/upload_proof.php
// ============================================
session_start();
require_once '../includes/db_connect.php';
require_once '../includes/notifications_helper.php';

// ---------- Access Control ----------
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'receiver') {
    header('Location: /dastarkhwan/auth/login.php');
    exit;
}

$receiver_id = $_SESSION['user_id'];
$listing_id  = intval($_GET['id'] ?? $_POST['id'] ?? 0);
$errors      = [];
$success     = '';

// ---------- Verify listing belongs to this receiver and is 'picked_up' ----------
$listing = null;
if ($listing_id > 0) {
    $stmt = mysqli_prepare($conn,
        "SELECT fl.*, u.name AS donor_name
         FROM food_listings fl
         JOIN users u ON fl.donor_id = u.id
         WHERE fl.id = ? AND fl.claimed_by = ? AND fl.status = 'picked_up'"
    );
    mysqli_stmt_bind_param($stmt, 'ii', $listing_id, $receiver_id);
    mysqli_stmt_execute($stmt);
    $result  = mysqli_stmt_get_result($stmt);
    $listing = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);
}

if (!$listing) {
    $_SESSION['flash_error'] = 'Listing not found or not ready for proof upload.';
    header('Location: feed.php');
    exit;
}

// ---------- Handle photo upload ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!isset($_FILES['proof']) || $_FILES['proof']['error'] !== UPLOAD_ERR_OK) {
        $errors[] = 'Please select a photo to upload.';
    } else {
        $file     = $_FILES['proof'];
        $max_size = 5 * 1024 * 1024; // 5MB

        $allowed  = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
        $finfo    = finfo_open(FILEINFO_MIME_TYPE);
        $mime     = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);

        if (!in_array($mime, $allowed)) {
            $errors[] = 'Only JPG, PNG, WebP, and GIF images are allowed.';
        } elseif ($file['size'] > $max_size) {
            $errors[] = 'File must be under 5 MB.';
        } else {
            $ext        = pathinfo($file['name'], PATHINFO_EXTENSION);
            $filename   = 'proof_' . $listing_id . '_' . time() . '.' . $ext;
            $upload_dir = __DIR__ . '/../assets/uploads/';
            $dest       = $upload_dir . $filename;

            if (move_uploaded_file($file['tmp_name'], $dest)) {
                $stmt = mysqli_prepare($conn,
                    "UPDATE food_listings SET status = 'delivered', proof_image = ? WHERE id = ? AND claimed_by = ?"
                );
                mysqli_stmt_bind_param($stmt, 'sii', $filename, $listing_id, $receiver_id);

                if (mysqli_stmt_execute($stmt)) {

                    // ===== NOTIFICATIONS =====
                    // 1. Notify the donor — delivery complete
                    create_notification(
                        $conn,
                        $listing['donor_id'],
                        "Delivery proof uploaded for \"{$listing['title']}\"! The food has reached those in need. Thank you for your donation! 🎉",
                        '📸',
                        '/dastarkhwan/donor/dashboard.php'
                    );

                    // 2. Notify admins — delivery complete
                    notify_admins(
                        $conn,
                        "Food listing \"{$listing['title']}\" has been delivered and proof uploaded.",
                        '✅',
                        '/dastarkhwan/admin/dashboard.php'
                    );
                    // =========================

                    $success = 'Delivery proof uploaded! This meal is now counted in our Impact Tracker. Thank you! 🎉';
                } else {
                    $errors[] = 'Database update failed. Please try again.';
                }
                mysqli_stmt_close($stmt);
            } else {
                $errors[] = 'Failed to save the file. Please try again.';
            }
        }
    }
}

include '../includes/header.php';
?>

<!-- ===== PAGE HEADER ===== -->
<div class="dtk-page-header">
    <div class="container">
        <h2><i class="bi bi-camera me-2"></i>Upload Delivery Proof</h2>
        <p class="mb-0 small" style="opacity:0.85;">
            Upload a photo showing the food was distributed to those in need
        </p>
    </div>
</div>

<div class="container mb-5">
    <div class="row justify-content-center">
        <div class="col-lg-5">
            <div class="dtk-form-card" style="max-width:100%;">

                <!-- Listing Details -->
                <div class="text-center mb-4">
                    <div style="font-size:2.5rem;">📸</div>
                    <h5 class="mt-2" style="color:var(--dtk-green);">
                        <?php echo htmlspecialchars($listing['title']); ?>
                    </h5>
                    <p class="text-muted small mb-0">
                        Donated by: <strong><?php echo htmlspecialchars($listing['donor_name']); ?></strong>
                        &nbsp;·&nbsp;<?php echo $listing['quantity']; ?> servings
                    </p>
                </div>

                <!-- Success -->
                <?php if ($success): ?>
                    <div class="alert alert-success dtk-alert">
                        <i class="bi bi-check-circle-fill me-2"></i><?php echo $success; ?>
                        <div class="mt-2">
                            <a href="feed.php" class="btn btn-sm dtk-btn-green">
                                <i class="bi bi-grid me-1"></i>Back to Feed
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

                    <!-- Upload Form -->
                    <form method="POST" action="upload_proof.php?id=<?php echo $listing_id; ?>"
                          enctype="multipart/form-data">
                        <input type="hidden" name="id" value="<?php echo $listing_id; ?>">

                        <div class="mb-4">
                            <label for="proof" class="form-label">
                                <i class="bi bi-image me-1"></i>Delivery Photo
                            </label>
                            <input type="file" class="form-control" id="proof" name="proof"
                                   accept="image/*" required>
                            <small class="text-muted">
                                Max 5 MB. Accepted formats: JPG, PNG, WebP, GIF.
                            </small>
                        </div>

                        <button type="submit" class="dtk-btn-primary w-100 py-2" style="font-size:1rem;">
                            <i class="bi bi-upload me-2"></i>Upload Proof & Mark Delivered
                        </button>
                    </form>

                <?php endif; ?>

                <div class="mt-3 text-center">
                    <a href="feed.php" class="text-muted small">
                        <i class="bi bi-arrow-left me-1"></i>Back to Feed
                    </a>
                </div>

            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>