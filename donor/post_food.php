<?php
// ============================================
//  DASTARKHWAN - Post Food Listing
//  File: donor/post_food.php
// ============================================
session_start();
require_once '../includes/db_connect.php';

// ---------- Access Control ----------
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'donor') {
    header('Location: /dastarkhwan/auth/login.php');
    exit;
}

$errors  = [];
$success = '';

// ---------- Handle form submission ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $title       = trim($_POST['title']       ?? '');
    $quantity    = intval($_POST['quantity']   ?? 0);
    $location    = trim($_POST['location']    ?? '');
    $expiry_time = trim($_POST['expiry_time'] ?? '');
    $donor_id    = $_SESSION['user_id'];

    // --- Validation ---
    if (strlen($title) < 3)       $errors[] = 'Food title must be at least 3 characters.';
    if ($quantity < 1)             $errors[] = 'Quantity must be at least 1.';
    if (strlen($location) < 5)    $errors[] = 'Location must be at least 5 characters.';
    if (empty($expiry_time))       $errors[] = 'Expiry time is required.';

    // Expiry must be in the future
    if (!empty($expiry_time) && strtotime($expiry_time) <= time()) {
        $errors[] = 'Expiry time must be in the future.';
    }

    // --- Insert ---
    if (empty($errors)) {
        $stmt = mysqli_prepare($conn,
            "INSERT INTO food_listings (donor_id, title, quantity, location, expiry_time, status)
             VALUES (?, ?, ?, ?, ?, 'available')"
        );
        mysqli_stmt_bind_param($stmt, 'isiss', $donor_id, $title, $quantity, $location, $expiry_time);

        if (mysqli_stmt_execute($stmt)) {
            $success = 'Food listing posted successfully! It is now visible to NGOs.';
            // Clear form values
            $title = $location = $expiry_time = '';
            $quantity = 0;
        } else {
            $errors[] = 'Failed to post listing. Please try again.';
        }
        mysqli_stmt_close($stmt);
    }
}

include '../includes/header.php';
?>

<!-- ===== PAGE HEADER ===== -->
<div class="dtk-page-header">
    <div class="container">
        <h2><i class="bi bi-plus-circle me-2"></i>Post Surplus Food</h2>
        <p class="mb-0 small" style="opacity:0.85;">
            Share your extra food with those who need it most
        </p>
    </div>
</div>

<div class="container mb-5">
    <div class="row justify-content-center">
        <div class="col-lg-7">
            <div class="dtk-form-card" style="max-width:100%;">

                <!-- Success -->
                <?php if ($success): ?>
                    <div class="alert alert-success dtk-alert">
                        <i class="bi bi-check-circle-fill me-2"></i><?php echo $success; ?>
                        <div class="mt-2">
                            <a href="dashboard.php" class="btn btn-sm dtk-btn-green">
                                <i class="bi bi-grid me-1"></i>Go to Dashboard
                            </a>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Errors -->
                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger dtk-alert auto-dismiss">
                        <i class="bi bi-exclamation-triangle-fill me-2"></i>
                        <?php echo implode('<br>', $errors); ?>
                    </div>
                <?php endif; ?>

                <!-- Post Food Form -->
                <form method="POST" action="" onsubmit="return validatePostFoodForm()">

                    <div class="mb-3">
                        <label for="title" class="form-label">
                            <i class="bi bi-tag me-1"></i>Food Title
                        </label>
                        <input type="text" class="form-control" id="title" name="title"
                               placeholder='e.g. "20kg Biryani from Wedding"'
                               value="<?php echo htmlspecialchars($title ?? ''); ?>" required>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label for="quantity" class="form-label">
                                <i class="bi bi-box me-1"></i>Servings / Quantity
                            </label>
                            <input type="number" class="form-control" id="quantity" name="quantity"
                                   min="1" placeholder="e.g. 50"
                                   value="<?php echo ($quantity ?? 0) > 0 ? $quantity : ''; ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label for="expiry_time" class="form-label">
                                <i class="bi bi-clock me-1"></i>Expiry Time
                            </label>
                            <input type="datetime-local" class="form-control" id="expiry_time" name="expiry_time"
                                   value="<?php echo htmlspecialchars($expiry_time ?? ''); ?>" required>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label for="location" class="form-label">
                            <i class="bi bi-geo-alt me-1"></i>Pickup Location
                        </label>
                        <input type="text" class="form-control" id="location" name="location"
                               placeholder="e.g. Royal Banquet Hall, University Road, Peshawar"
                               value="<?php echo htmlspecialchars($location ?? ''); ?>" required>
                    </div>

                    <button type="submit" class="dtk-btn-primary w-100 py-2" style="font-size:1rem;">
                        <i class="bi bi-check-circle me-2"></i>Post Food Listing
                    </button>
                </form>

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
