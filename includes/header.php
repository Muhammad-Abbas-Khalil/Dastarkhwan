<?php
// includes/header.php
// Included at the top of every page
// Requires session_start() to already be called on the parent page
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dastarkhwan - Rescue Food, Feed Lives</title>

    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=DM+Sans:wght@400;500;600&display=swap" rel="stylesheet">
    <!-- Custom CSS -->
    <link href="/dastarkhwan/assets/css/style.css" rel="stylesheet">
</head>
<body>

<?php
// Load notification helper and counts if a user is logged in
if (isset($_SESSION['user_id'])) {
    // __DIR__ works from includes/ folder
    require_once __DIR__ . '/notifications_helper.php';
    $dtk_unread_count  = get_unread_count($conn, $_SESSION['user_id']);
    $dtk_notif_results = get_recent_notifications($conn, $_SESSION['user_id'], 5);
}
?>

<nav class="navbar navbar-expand-lg navbar-dark dtk-navbar">
    <div class="container">

        <!-- Brand Logo -->
        <a class="navbar-brand dtk-brand" href="/dastarkhwan/index.php">
            <span class="brand-icon">🍽</span>
            <span class="brand-text">Dastarkhwan</span>
        </a>

        <!-- Mobile Toggle -->
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="mainNav">
            <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-2">

                <!-- Always visible -->
                <li class="nav-item">
                    <a class="nav-link" href="/dastarkhwan/index.php">
                        <i class="bi bi-house-door"></i> Home
                    </a>
                </li>

                <?php if (isset($_SESSION['user_id'])): ?>

                    <!-- DONOR links -->
                    <?php if ($_SESSION['role'] === 'donor'): ?>
                        <li class="nav-item">
                            <a class="nav-link" href="/dastarkhwan/donor/dashboard.php">
                                <i class="bi bi-grid"></i> Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="/dastarkhwan/donor/post_food.php">
                                <i class="bi bi-plus-circle"></i> Post Food
                            </a>
                        </li>
                    <?php endif; ?>

                    <!-- RECEIVER links -->
                    <?php if ($_SESSION['role'] === 'receiver'): ?>
                        <li class="nav-item">
                            <a class="nav-link" href="/dastarkhwan/receiver/feed.php">
                                <i class="bi bi-grid"></i> Food Feed
                            </a>
                        </li>
                    <?php endif; ?>

                    <!-- ADMIN links -->
                    <?php if ($_SESSION['role'] === 'admin'): ?>
                        <li class="nav-item">
                            <a class="nav-link" href="/dastarkhwan/admin/dashboard.php">
                                <i class="bi bi-shield-check"></i> Admin Panel
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="/dastarkhwan/admin/verify_users.php">
                                <i class="bi bi-person-check"></i> Verify NGOs
                            </a>
                        </li>
                    <?php endif; ?>

                    <!-- ===== NOTIFICATION BELL ===== -->
                    <li class="nav-item dropdown">
                        <a class="nav-link position-relative dtk-bell-btn"
                           href="#" role="button"
                           data-bs-toggle="dropdown"
                           data-bs-auto-close="outside"
                           aria-expanded="false">
                            <i class="bi bi-bell" style="font-size:1.1rem;"></i>
                            <?php if (!empty($dtk_unread_count) && $dtk_unread_count > 0): ?>
                                <span class="dtk-notif-badge">
                                    <?php echo $dtk_unread_count > 9 ? '9+' : $dtk_unread_count; ?>
                                </span>
                            <?php endif; ?>
                        </a>

                        <div class="dropdown-menu dropdown-menu-end dtk-notif-dropdown p-0">

                            <!-- Dropdown Header -->
                            <div class="dtk-notif-header d-flex justify-content-between align-items-center">
                                <span>
                                    <i class="bi bi-bell me-1"></i>Notifications
                                    <?php if (!empty($dtk_unread_count) && $dtk_unread_count > 0): ?>
                                        <span class="badge bg-light text-dark ms-1" style="font-size:0.7rem;">
                                            <?php echo $dtk_unread_count; ?> new
                                        </span>
                                    <?php endif; ?>
                                </span>
                                <?php if (!empty($dtk_unread_count) && $dtk_unread_count > 0): ?>
                                    <a href="#" onclick="dtkMarkAllRead(event)"
                                       style="font-size:0.75rem; color:rgba(255,255,255,0.75); text-decoration:none;">
                                        Mark all read
                                    </a>
                                <?php endif; ?>
                            </div>

                            <!-- Notification Items -->
                            <?php if (!empty($dtk_notif_results) && mysqli_num_rows($dtk_notif_results) > 0): ?>
                                <?php while ($notif = mysqli_fetch_assoc($dtk_notif_results)): ?>
                                    <a href="<?php echo $notif['link'] ? htmlspecialchars($notif['link']) : '#'; ?>"
                                       class="dtk-notif-item <?php echo $notif['is_read'] ? '' : 'dtk-notif-unread'; ?>"
                                       onclick="dtkMarkOneRead(<?php echo $notif['id']; ?>, this)">
                                        <div class="dtk-notif-icon"><?php echo htmlspecialchars($notif['icon']); ?></div>
                                        <div class="dtk-notif-body">
                                            <div class="dtk-notif-msg">
                                                <?php echo htmlspecialchars($notif['message']); ?>
                                            </div>
                                            <div class="dtk-notif-time">
                                                <?php echo time_ago($notif['created_at']); ?>
                                            </div>
                                        </div>
                                        <?php if (!$notif['is_read']): ?>
                                            <span class="dtk-notif-dot"></span>
                                        <?php endif; ?>
                                    </a>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <div class="dtk-notif-empty">
                                    <div style="font-size:2rem; margin-bottom:0.5rem;">🔔</div>
                                    <div>No notifications yet</div>
                                </div>
                            <?php endif; ?>

                        </div>
                    </li>
                    <!-- ===== END NOTIFICATION BELL ===== -->

                    <!-- Logged-in user info + Logout -->
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle dtk-user-pill" href="#" data-bs-toggle="dropdown">
                            <i class="bi bi-person-circle"></i>
                            <?php echo htmlspecialchars($_SESSION['name']); ?>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li>
                                <span class="dropdown-item-text text-muted small">
                                    Logged in as <strong><?php echo ucfirst($_SESSION['role']); ?></strong>
                                </span>
                            </li>
                            <li><hr class="dropdown-divider"></li>
                            <li>
                                <a class="dropdown-item text-danger" href="/dastarkhwan/auth/logout.php">
                                    <i class="bi bi-box-arrow-right"></i> Logout
                                </a>
                            </li>
                        </ul>
                    </li>

                <?php else: ?>

                    <!-- Not logged in -->
                    <li class="nav-item">
                        <a class="nav-link" href="/dastarkhwan/auth/login.php">
                            <i class="bi bi-box-arrow-in-right"></i> Login
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="btn dtk-btn-primary ms-2" href="/dastarkhwan/auth/register.php">
                            Join Now
                        </a>
                    </li>

                <?php endif; ?>

            </ul>
        </div>
    </div>
</nav>

<script>
// Mark a single notification as read silently, then follow the link
function dtkMarkOneRead(id, el) {
    fetch('/dastarkhwan/includes/mark_read.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'id=' + id
    });
    // Remove the unread dot immediately so UI responds instantly
    const dot = el.querySelector('.dtk-notif-dot');
    if (dot) dot.remove();
    el.classList.remove('dtk-notif-unread');
}

// Mark ALL notifications as read, then reload to update the badge
function dtkMarkAllRead(e) {
    e.preventDefault();
    fetch('/dastarkhwan/includes/mark_read.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'all=1'
    }).then(() => location.reload());
}
</script>