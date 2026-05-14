<?php
// ============================================
//  DASTARKHWAN - User Login
//  File: auth/login.php
// ============================================
session_start();
require_once '../includes/db_connect.php';

// Redirect if already logged in
if (isset($_SESSION['user_id'])) {
    header('Location: /dastarkhwan/index.php');
    exit;
}

$errors = [];

// ---------- Handle form submission ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $email    = trim($_POST['email']    ?? '');
    $password = $_POST['password']      ?? '';

    // --- Validation ---
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Invalid email address.';
    if (empty($password))                           $errors[] = 'Password is required.';

    // --- Authenticate ---
    if (empty($errors)) {
        $stmt = mysqli_prepare($conn, "SELECT id, name, email, password, role, is_verified FROM users WHERE email = ?");
        mysqli_stmt_bind_param($stmt, 's', $email);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $user   = mysqli_fetch_assoc($result);
        mysqli_stmt_close($stmt);

        if ($user && password_verify($password, $user['password'])) {

            // Check if account was rejected by admin
            if ($user['is_verified'] == -1) {
                $errors[] = '<strong>Account Rejected</strong><br>'
                    . 'Your verification documents were not approved by our admin team. '
                    . 'Please register again with authentic documents.<br>'
                    . '<small class="mt-1 d-block">If you believe this is a mistake, email us at '
                    . '<strong>support@dastarkhwan.pk</strong></small>';
            } else {
                // Set session variables
                $_SESSION['user_id']     = $user['id'];
                $_SESSION['name']        = $user['name'];
                $_SESSION['email']       = $user['email'];
                $_SESSION['role']        = $user['role'];
                $_SESSION['is_verified'] = $user['is_verified'];

                // Redirect based on role
                switch ($user['role']) {
                    case 'donor':
                        header('Location: /dastarkhwan/donor/dashboard.php');
                        break;
                    case 'receiver':
                        header('Location: /dastarkhwan/receiver/feed.php');
                        break;
                    case 'admin':
                        header('Location: /dastarkhwan/admin/dashboard.php');
                        break;
                    default:
                        header('Location: /dastarkhwan/index.php');
                }
                exit;
            }

        } else {
            $errors[] = 'Invalid email or password.';
        }
    }
}

include '../includes/header.php';
?>

<!-- ===== LOGIN PAGE ===== -->
<section class="dtk-auth-page">
    <div class="container">
        <div class="dtk-form-card">

            <div class="text-center mb-4">
                <div style="font-size:2.5rem;">🔐</div>
                <h3 style="color:var(--dtk-green);">Welcome Back</h3>
                <p class="text-muted small">Log in to your Dastarkhwan account</p>
            </div>

            <!-- Errors -->
            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger dtk-alert">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i>
                    <?php echo implode('<br>', $errors); ?>
                </div>
            <?php endif; ?>

            <!-- Login Form -->
            <form method="POST" action="" onsubmit="return validateLoginForm()">

                <div class="mb-3">
                    <label for="email" class="form-label">
                        <i class="bi bi-envelope me-1"></i>Email Address
                    </label>
                    <input type="email" class="form-control" id="email" name="email"
                           placeholder="you@example.com"
                           value="<?php echo htmlspecialchars($email ?? ''); ?>" required>
                </div>

                <div class="mb-4">
                    <label for="password" class="form-label">
                        <i class="bi bi-lock me-1"></i>Password
                    </label>
                    <input type="password" class="form-control" id="password" name="password"
                           placeholder="Enter your password" required>
                </div>

                <button type="submit" class="dtk-btn-primary w-100 py-2" style="font-size:1rem;">
                    <i class="bi bi-box-arrow-in-right me-2"></i>Log In
                </button>
            </form>

            <div class="auth-divider">or</div>
            <p class="text-center mb-0">
                Don't have an account?
                <a href="register.php" style="color:var(--dtk-green); font-weight:600;">Register Now</a>
            </p>

        </div>
    </div>
</section>

<?php include '../includes/footer.php'; ?>
