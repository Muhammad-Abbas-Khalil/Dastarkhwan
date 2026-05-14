<?php
// ============================================
//  DASTARKHWAN - Donor Dashboard
//  File: donor/dashboard.php
// ============================================
session_start();
require_once '../includes/db_connect.php';

// ---------- Access Control ----------
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'donor') {
    header('Location: /dastarkhwan/auth/login.php');
    exit;
}

$donor_id = $_SESSION['user_id'];

// ---------- Stats ----------
$stats = ['total' => 0, 'available' => 0, 'claimed' => 0, 'picked_up' => 0, 'delivered' => 0];

$stmt = mysqli_prepare($conn, "SELECT status, COUNT(*) AS cnt FROM food_listings WHERE donor_id = ? GROUP BY status");
mysqli_stmt_bind_param($stmt, 'i', $donor_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
while ($row = mysqli_fetch_assoc($result)) {
    $stats[$row['status']] = $row['cnt'];
    $stats['total'] += $row['cnt'];
}
mysqli_stmt_close($stmt);

// ---------- Donation History ----------
$stmt = mysqli_prepare($conn,
    "SELECT fl.*, u.name AS receiver_name
     FROM food_listings fl
     LEFT JOIN users u ON fl.claimed_by = u.id
     WHERE fl.donor_id = ?
     ORDER BY fl.id DESC"
);
mysqli_stmt_bind_param($stmt, 'i', $donor_id);
mysqli_stmt_execute($stmt);
$listings = mysqli_stmt_get_result($stmt);

include '../includes/header.php';
?>

<!-- ===== PAGE HEADER ===== -->
<div class="dtk-page-header">
    <div class="container">
        <h2><i class="bi bi-grid me-2"></i>Donor Dashboard</h2>
        <p class="mb-0 small" style="opacity:0.85;">
            Welcome, <?php echo htmlspecialchars($_SESSION['name']); ?> — manage your food donations
        </p>
    </div>
</div>

<div class="container mb-5">

    <!-- Stats Cards -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <div class="stat-card">
                <div class="stat-number"><?php echo $stats['total']; ?></div>
                <div class="stat-label">Total Donations</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="stat-card" style="border-top-color: var(--dtk-green-light);">
                <div class="stat-number" style="color: var(--dtk-green-light);"><?php echo $stats['available']; ?></div>
                <div class="stat-label">Available</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="stat-card" style="border-top-color: var(--dtk-orange);">
                <div class="stat-number" style="color: var(--dtk-orange);"><?php echo $stats['claimed']; ?></div>
                <div class="stat-label">Claimed</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="stat-card" style="border-top-color: #0077b6;">
                <div class="stat-number" style="color: #0077b6;"><?php echo $stats['delivered']; ?></div>
                <div class="stat-label">Delivered</div>
            </div>
        </div>
    </div>

    <!-- Quick Action -->
    <div class="text-end mb-3">
        <a href="post_food.php" class="dtk-btn-primary">
            <i class="bi bi-plus-circle me-1"></i> Post New Food
        </a>
    </div>

    <!-- Donation History Table -->
    <?php if (mysqli_num_rows($listings) > 0): ?>
        <div class="dtk-table table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Food Title</th>
                        <th>Qty</th>
                        <th>Location</th>
                        <th>Expiry</th>
                        <th>Status</th>
                        <th>Claimed By</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $i = 1; while ($row = mysqli_fetch_assoc($listings)): ?>
                    <tr>
                        <td><?php echo $i++; ?></td>
                        <td class="fw-600"><?php echo htmlspecialchars($row['title']); ?></td>
                        <td><?php echo $row['quantity']; ?></td>
                        <td><?php echo htmlspecialchars($row['location']); ?></td>
                        <td><?php echo date('d M Y, h:i A', strtotime($row['expiry_time'])); ?></td>
                        <td>
                            <span class="status-badge badge-<?php echo $row['status']; ?>">
                                <?php echo ucfirst(str_replace('_', ' ', $row['status'])); ?>
                            </span>
                        </td>
                        <td>
                            <?php echo $row['receiver_name'] ? htmlspecialchars($row['receiver_name']) : '—'; ?>
                        </td>
                        <td>
                            <?php if ($row['status'] === 'claimed'): ?>
                                <a href="verify_otp.php?id=<?php echo $row['id']; ?>" class="btn btn-sm dtk-btn-green">
                                    <i class="bi bi-shield-check"></i> Verify OTP
                                </a>
                            <?php elseif ($row['status'] === 'delivered' && $row['proof_image']): ?>
                                <a href="/dastarkhwan/assets/uploads/<?php echo htmlspecialchars($row['proof_image']); ?>"
                                   target="_blank" class="btn btn-sm btn-outline-secondary">
                                    <i class="bi bi-image"></i> Proof
                                </a>
                            <?php else: ?>
                                <span class="text-muted small">—</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="dtk-card text-center py-5">
            <div style="font-size:3rem;">🍽️</div>
            <h5 class="mt-2">No Donations Yet</h5>
            <p class="text-muted">Start by posting surplus food to feed those in need.</p>
            <a href="post_food.php" class="dtk-btn-primary">Post Your First Meal</a>
        </div>
    <?php endif; ?>

</div>

<?php include '../includes/footer.php'; ?>
