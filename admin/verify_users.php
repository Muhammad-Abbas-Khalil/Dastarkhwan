<?php
// ============================================
//  DASTARKHWAN - Verify Receiver Accounts (Admin)
//  File: admin/verify_users.php
// ============================================
session_start();
require_once '../includes/db_connect.php';
require_once '../includes/notifications_helper.php';

// ---------- Access Control ----------
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: /dastarkhwan/auth/login.php');
    exit;
}

$success = '';
$error   = '';

// ---------- Handle approve action ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['approve_id'])) {

    $approve_id = intval($_POST['approve_id']);

    if ($approve_id > 0) {
        $stmt = mysqli_prepare($conn,
            "UPDATE users SET is_verified = 1 WHERE id = ? AND role = 'receiver' AND is_verified = 0"
        );
        mysqli_stmt_bind_param($stmt, 'i', $approve_id);

        if (mysqli_stmt_execute($stmt) && mysqli_stmt_affected_rows($stmt) > 0) {

            // ===== NOTIFICATION =====
            // Tell the receiver their account is approved
            create_notification(
                $conn,
                $approve_id,
                "Your account has been verified by our admin team! You can now browse and claim available food listings.",
                '✅',
                '/dastarkhwan/receiver/feed.php'
            );
            // ========================

            $success = 'Account approved successfully! The receiver has been notified.';
        } else {
            $error = 'Could not approve this account. It may have already been approved.';
        }
        mysqli_stmt_close($stmt);
    }
}

// ---------- Handle reject action ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reject_id'])) {

    $reject_id = intval($_POST['reject_id']);

    if ($reject_id > 0) {
        $stmt = mysqli_prepare($conn,
            "UPDATE users SET is_verified = -1 WHERE id = ? AND role = 'receiver' AND is_verified = 0"
        );
        mysqli_stmt_bind_param($stmt, 'i', $reject_id);

        if (mysqli_stmt_execute($stmt) && mysqli_stmt_affected_rows($stmt) > 0) {

            // ===== NOTIFICATION =====
            // Tell the receiver their account was rejected
            create_notification(
                $conn,
                $reject_id,
                "Your account verification was not approved. Please contact support@dastarkhwan.pk if you believe this is a mistake.",
                '❌',
                null
            );
            // ========================

            $success = 'Account has been rejected. The user will be notified on their next login.';
        } else {
            $error = 'Could not reject this account.';
        }
        mysqli_stmt_close($stmt);
    }
}

// ---------- Fetch pending receivers ----------
$pending = mysqli_query($conn,
    "SELECT id, name, email, phone, receiver_type, org_name, org_address,
            reg_number, cnic_number, verification_doc, created_at
     FROM users
     WHERE role = 'receiver' AND is_verified = 0
     ORDER BY created_at DESC"
);

// ---------- Fetch already-verified receivers ----------
$verified = mysqli_query($conn,
    "SELECT id, name, email, phone, receiver_type, org_name, cnic_number, created_at
     FROM users
     WHERE role = 'receiver' AND is_verified = 1
     ORDER BY created_at DESC"
);

include '../includes/header.php';
?>

<!-- ===== PAGE HEADER ===== -->
<div class="dtk-page-header">
    <div class="container">
        <h2><i class="bi bi-person-check me-2"></i>Verify Receiver Accounts</h2>
        <p class="mb-0 small" style="opacity:0.85;">
            Review documents and approve or reject pending registrations
        </p>
    </div>
</div>

<div class="container mb-5">

    <!-- Flash messages -->
    <?php if ($success): ?>
        <div class="alert alert-success dtk-alert auto-dismiss">
            <i class="bi bi-check-circle-fill me-2"></i><?php echo $success; ?>
        </div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="alert alert-danger dtk-alert auto-dismiss">
            <i class="bi bi-exclamation-triangle-fill me-2"></i><?php echo $error; ?>
        </div>
    <?php endif; ?>

    <!-- ===== PENDING ACCOUNTS ===== -->
    <h4 class="mb-3">
        <i class="bi bi-hourglass-split me-2"></i>Pending Approval
        <?php $pc = mysqli_num_rows($pending); if ($pc > 0): ?>
            <span class="badge bg-warning text-dark ms-2"><?php echo $pc; ?></span>
        <?php endif; ?>
    </h4>

    <?php if ($pc > 0): ?>
        <div class="row g-4 mb-5">
            <?php while ($row = mysqli_fetch_assoc($pending)): ?>
                <div class="col-lg-6">
                    <div class="dtk-card h-100" style="border-left:4px solid var(--dtk-orange); padding:1.5rem;">

                        <!-- Header: Name + Type Badge -->
                        <div class="d-flex justify-content-between align-items-start mb-3">
                            <div>
                                <h5 class="mb-1" style="color:var(--dtk-dark);">
                                    <?php echo htmlspecialchars($row['name']); ?>
                                </h5>
                                <small class="text-muted">
                                    <i class="bi bi-envelope me-1"></i><?php echo htmlspecialchars($row['email']); ?>
                                    &nbsp;·&nbsp;
                                    <i class="bi bi-telephone me-1"></i><?php echo htmlspecialchars($row['phone']); ?>
                                </small>
                            </div>
                            <span class="status-badge <?php echo ($row['receiver_type'] === 'ngo') ? 'badge-available' : 'badge-claimed'; ?>">
                                <?php echo ($row['receiver_type'] === 'ngo') ? '🏢 NGO' : '👤 Individual'; ?>
                            </span>
                        </div>

                        <!-- Verification Details -->
                        <?php if ($row['receiver_type'] === 'ngo'): ?>
                            <div class="p-3 mb-3" style="background:#f0fdf4; border-radius:8px;">
                                <div class="row">
                                    <div class="col-sm-6 mb-2">
                                        <small class="text-muted d-block">Organization</small>
                                        <strong><?php echo htmlspecialchars($row['org_name'] ?? '—'); ?></strong>
                                    </div>
                                    <div class="col-sm-6 mb-2">
                                        <small class="text-muted d-block">Reg. Number</small>
                                        <strong><?php echo htmlspecialchars($row['reg_number'] ?? '—'); ?></strong>
                                    </div>
                                    <div class="col-12">
                                        <small class="text-muted d-block">Address</small>
                                        <strong><?php echo htmlspecialchars($row['org_address'] ?? '—'); ?></strong>
                                    </div>
                                </div>
                            </div>
                        <?php else: ?>
                            <div class="p-3 mb-3" style="background:#eff6ff; border-radius:8px;">
                                <small class="text-muted d-block">CNIC Number</small>
                                <strong style="font-size:1.1rem; letter-spacing:1px;">
                                    <?php echo htmlspecialchars($row['cnic_number'] ?? '—'); ?>
                                </strong>
                            </div>
                        <?php endif; ?>

                        <!-- Document Preview -->
                        <?php if ($row['verification_doc']): ?>
                            <div class="mb-3">
                                <small class="text-muted d-block mb-1">
                                    <i class="bi bi-file-earmark-check me-1"></i>Uploaded Document:
                                </small>
                                <?php
                                    $doc_ext = strtolower(pathinfo($row['verification_doc'], PATHINFO_EXTENSION));
                                    $doc_url = '/dastarkhwan/assets/uploads/docs/' . htmlspecialchars($row['verification_doc']);
                                ?>
                                <?php if (in_array($doc_ext, ['jpg', 'jpeg', 'png', 'webp'])): ?>
                                    <img src="<?php echo $doc_url; ?>" alt="Verification Document"
                                         style="max-width:100%; max-height:200px; border-radius:8px; border:2px solid #e5e7eb; cursor:pointer;"
                                         onclick="window.open(this.src, '_blank')">
                                    <small class="text-muted d-block mt-1">Click image to view full size</small>
                                <?php else: ?>
                                    <a href="<?php echo $doc_url; ?>" target="_blank" class="btn btn-sm btn-outline-secondary">
                                        <i class="bi bi-file-pdf me-1"></i>View PDF Document
                                    </a>
                                <?php endif; ?>
                            </div>
                        <?php else: ?>
                            <div class="alert alert-warning small py-2 px-3 mb-3">
                                <i class="bi bi-exclamation-triangle me-1"></i>No document uploaded
                            </div>
                        <?php endif; ?>

                        <!-- Registered Date -->
                        <small class="text-muted d-block mb-3">
                            <i class="bi bi-calendar me-1"></i>Registered: <?php echo date('d M Y, h:i A', strtotime($row['created_at'])); ?>
                        </small>

                        <!-- Action Buttons -->
                        <div class="d-flex gap-2">
                            <form method="POST" action="" class="flex-fill"
                                  onsubmit="return confirmAction('Approve', '<?php echo htmlspecialchars(addslashes($row['name'])); ?>')">
                                <input type="hidden" name="approve_id" value="<?php echo $row['id']; ?>">
                                <button type="submit" class="btn dtk-btn-green w-100">
                                    <i class="bi bi-check-circle me-1"></i>Approve
                                </button>
                            </form>
                            <form method="POST" action="" class="flex-fill"
                                  onsubmit="return confirmAction('Reject', '<?php echo htmlspecialchars(addslashes($row['name'])); ?>')">
                                <input type="hidden" name="reject_id" value="<?php echo $row['id']; ?>">
                                <button type="submit" class="btn btn-outline-danger w-100">
                                    <i class="bi bi-x-circle me-1"></i>Reject
                                </button>
                            </form>
                        </div>

                    </div>
                </div>
            <?php endwhile; ?>
        </div>
    <?php else: ?>
        <div class="dtk-card text-center py-4 mb-5">
            <div style="font-size:2.5rem;">✅</div>
            <p class="text-muted mt-2 mb-0">No pending accounts. All clear!</p>
        </div>
    <?php endif; ?>

    <!-- ===== VERIFIED ACCOUNTS ===== -->
    <h4 class="mb-3"><i class="bi bi-patch-check me-2"></i>Verified Receivers</h4>

    <?php if ($verified && mysqli_num_rows($verified) > 0): ?>
        <div class="dtk-table table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Name</th>
                        <th>Type</th>
                        <th>Email</th>
                        <th>Organization / CNIC</th>
                        <th>Registered</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $i = 1; while ($row = mysqli_fetch_assoc($verified)): ?>
                    <tr>
                        <td><?php echo $i++; ?></td>
                        <td class="fw-600"><?php echo htmlspecialchars($row['name']); ?></td>
                        <td>
                            <span class="badge <?php echo ($row['receiver_type'] === 'ngo') ? 'bg-success' : 'bg-primary'; ?>">
                                <?php echo ($row['receiver_type'] === 'ngo') ? 'NGO' : 'Individual'; ?>
                            </span>
                        </td>
                        <td><?php echo htmlspecialchars($row['email']); ?></td>
                        <td>
                            <?php
                                if ($row['receiver_type'] === 'ngo') {
                                    echo htmlspecialchars($row['org_name'] ?? '—');
                                } else {
                                    echo htmlspecialchars($row['cnic_number'] ?? '—');
                                }
                            ?>
                        </td>
                        <td><?php echo date('d M Y', strtotime($row['created_at'])); ?></td>
                        <td>
                            <span class="status-badge badge-available">
                                <i class="bi bi-patch-check-fill me-1"></i>Verified
                            </span>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="dtk-card text-center py-4">
            <p class="text-muted mb-0">No verified receivers yet.</p>
        </div>
    <?php endif; ?>

</div>

<?php include '../includes/footer.php'; ?>