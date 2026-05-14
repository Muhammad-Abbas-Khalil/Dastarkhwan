<?php
// ============================================
//  DASTARKHWAN - Admin Dashboard
//  File: admin/dashboard.php
// ============================================
session_start();
require_once '../includes/db_connect.php';

// ---------- Access Control ----------
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: /dastarkhwan/auth/login.php');
    exit;
}

// ---------- Platform Stats ----------
$stats = [
    'total_users'      => 0,
    'total_donors'     => 0,
    'total_receivers'  => 0,
    'pending_ngo'      => 0,
    'total_listings'   => 0,
    'available'        => 0,
    'claimed'          => 0,
    'picked_up'        => 0,
    'delivered'        => 0,
];

// User counts
$r = mysqli_query($conn, "SELECT role, COUNT(*) AS cnt FROM users WHERE role != 'admin' GROUP BY role");
while ($row = mysqli_fetch_assoc($r)) {
    if ($row['role'] === 'donor')    $stats['total_donors']    = $row['cnt'];
    if ($row['role'] === 'receiver') $stats['total_receivers'] = $row['cnt'];
    $stats['total_users'] += $row['cnt'];
}

// Pending NGOs
$r = mysqli_query($conn, "SELECT COUNT(*) AS cnt FROM users WHERE role = 'receiver' AND is_verified = 0");
if ($r) $stats['pending_ngo'] = mysqli_fetch_assoc($r)['cnt'];

// Food listing counts
$r = mysqli_query($conn, "SELECT status, COUNT(*) AS cnt FROM food_listings GROUP BY status");
while ($row = mysqli_fetch_assoc($r)) {
    $stats[$row['status']] = $row['cnt'];
    $stats['total_listings'] += $row['cnt'];
}

// ---------- Recent Listings ----------
$recent = mysqli_query($conn,
    "SELECT fl.*, d.name AS donor_name, r.name AS receiver_name
     FROM food_listings fl
     JOIN users d ON fl.donor_id = d.id
     LEFT JOIN users r ON fl.claimed_by = r.id
     ORDER BY fl.id DESC
     LIMIT 10"
);

include '../includes/header.php';
?>

<!-- ===== PAGE HEADER ===== -->
<div class="dtk-page-header">
    <div class="container">
        <h2><i class="bi bi-shield-check me-2"></i>Admin Dashboard</h2>
        <p class="mb-0 small" style="opacity:0.85;">
            Platform overview and management
        </p>
    </div>
</div>

<div class="container mb-5">

    <!-- ===== STATS ===== -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <div class="stat-card">
                <div class="stat-number"><?php echo $stats['total_users']; ?></div>
                <div class="stat-label">Total Users</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="stat-card" style="border-top-color:var(--dtk-green-light);">
                <div class="stat-number" style="color:var(--dtk-green-light);"><?php echo $stats['total_donors']; ?></div>
                <div class="stat-label">Donors</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="stat-card" style="border-top-color:#0077b6;">
                <div class="stat-number" style="color:#0077b6;"><?php echo $stats['total_receivers']; ?></div>
                <div class="stat-label">NGOs / Receivers</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="stat-card" style="border-top-color:var(--dtk-orange);">
                <div class="stat-number" style="color:var(--dtk-orange);"><?php echo $stats['pending_ngo']; ?></div>
                <div class="stat-label">Pending NGOs</div>
            </div>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <div class="stat-card">
                <div class="stat-number"><?php echo $stats['total_listings']; ?></div>
                <div class="stat-label">Total Listings</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="stat-card" style="border-top-color:var(--dtk-green-light);">
                <div class="stat-number" style="color:var(--dtk-green-light);"><?php echo $stats['available']; ?></div>
                <div class="stat-label">Available</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="stat-card" style="border-top-color:var(--dtk-orange);">
                <div class="stat-number" style="color:var(--dtk-orange);"><?php echo $stats['claimed']; ?></div>
                <div class="stat-label">Claimed</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="stat-card" style="border-top-color:#198754;">
                <div class="stat-number" style="color:#198754;"><?php echo $stats['delivered']; ?></div>
                <div class="stat-label">Delivered</div>
            </div>
        </div>
    </div>

    <!-- Quick Links -->
    <div class="d-flex gap-3 mb-4">
        <a href="verify_users.php" class="dtk-btn-primary">
            <i class="bi bi-person-check me-1"></i> Verify NGOs
            <?php if ($stats['pending_ngo'] > 0): ?>
                <span class="badge bg-light text-dark ms-1"><?php echo $stats['pending_ngo']; ?></span>
            <?php endif; ?>
        </a>
    </div>

    <!-- ===== RECENT LISTINGS TABLE ===== -->
    <h4 class="mb-3"><i class="bi bi-clock-history me-2"></i>Recent Food Listings</h4>

    <?php if ($recent && mysqli_num_rows($recent) > 0): ?>
        <div class="dtk-table table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Title</th>
                        <th>Donor</th>
                        <th>Qty</th>
                        <th>Status</th>
                        <th>Receiver</th>
                        <th>Expiry</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $i = 1; while ($row = mysqli_fetch_assoc($recent)): ?>
                    <tr>
                        <td><?php echo $i++; ?></td>
                        <td class="fw-600"><?php echo htmlspecialchars($row['title']); ?></td>
                        <td><?php echo htmlspecialchars($row['donor_name']); ?></td>
                        <td><?php echo $row['quantity']; ?></td>
                        <td>
                            <span class="status-badge badge-<?php echo $row['status']; ?>">
                                <?php echo ucfirst(str_replace('_', ' ', $row['status'])); ?>
                            </span>
                        </td>
                        <td><?php echo $row['receiver_name'] ? htmlspecialchars($row['receiver_name']) : '—'; ?></td>
                        <td><?php echo date('d M, h:i A', strtotime($row['expiry_time'])); ?></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="dtk-card text-center py-4">
            <p class="text-muted mb-0">No food listings in the system yet.</p>
        </div>
    <?php endif; ?>

</div>

<?php include '../includes/footer.php'; ?>
